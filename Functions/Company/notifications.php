<?php
require_once __DIR__ . '/../../Session/Session.php';
require_role('company');
require_once __DIR__ . '/../../Config/db.php';
require_once __DIR__ . '/../../Backend/Company/CompanyBackend.php';

$companyNotificationUser = current_user();
$companyNotificationEmail = trim((string) ($companyNotificationUser['email'] ?? $companyNotificationUser['Email'] ?? ''));
if ($companyNotificationEmail === '') {
    http_response_code(403);
    exit('A company account is required.');
}

if (empty($_SESSION['company_notifications_csrf'])) {
    $_SESSION['company_notifications_csrf'] = bin2hex(random_bytes(32));
}
$companyNotificationsCsrf = $_SESSION['company_notifications_csrf'];
$companyNotificationManager = new CompanyManager($conn);
$companyNotificationBaseUrl = $GLOBALS['BASE_URL'] ?? '/Skill_Bridge_Group_Project';
$companyNotificationPageSize = 10;

function companyNotificationCategory($type)
{
    $type = strtolower(trim((string) $type));
    if (in_array($type, ['candidate', 'application', 'applications'], true)) return 'applications';
    if (in_array($type, ['interview', 'interviews'], true)) return 'interviews';
    if (in_array($type, ['internship', 'internships'], true)) return 'internships';
    if (in_array($type, ['admin', 'system'], true)) return 'admin';
    return 'other';
}

function companyNotificationDisplayMessage(array $item)
{
    $message = (string) ($item['message'] ?? '');
    if (companyNotificationCategory($item['type'] ?? '') === 'applications') {
        $message = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', 'A candidate', $message);
    }
    return $message;
}

function companyNotificationDisplayDate($value)
{
    $timestamp = strtotime((string) $value);
    return $timestamp === false ? '' : date('M j, Y · g:i A', $timestamp);
}

function companyNotificationAction(array $item, $baseUrl)
{
    switch (companyNotificationCategory($item['type'] ?? '')) {
        case 'applications': return ['Applications', $baseUrl . '/Functions/Company/applications.php'];
        case 'interviews': return ['View Interviews', $baseUrl . '/Functions/Company/interviews.php'];
        case 'internships': return ['Manage Internships', $baseUrl . '/Functions/Company/internships.php'];
        default: return null;
    }
}

function companyNotificationCard(array $item, $baseUrl)
{
    $category = companyNotificationCategory($item['type'] ?? '');
    $categoryLabels = ['applications' => 'Applications', 'interviews' => 'Interviews', 'internships' => 'Internships', 'admin' => 'Admin / System', 'other' => 'Other'];
    $iconNames = ['applications' => 'person_add', 'interviews' => 'event', 'internships' => 'work_history', 'admin' => 'admin_panel_settings', 'other' => 'notifications'];
    $status = strtolower(trim((string) ($item['status'] ?? ''))) === 'unread' ? 'Unread' : 'Read';
    $action = companyNotificationAction($item, $baseUrl);
    $id = (int) ($item['notification_id'] ?? 0);
    ?>
    <article class="company-notification-card <?= $status === 'Unread' ? 'is-unread' : 'is-read' ?> category-<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>" data-notification-id="<?= $id ?>" data-category="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>" data-status="<?= strtolower($status) ?>">
        <span class="notification-unread-dot" aria-hidden="true"></span>
        <div class="notification-category-icon" aria-hidden="true"><span class="material-symbols-outlined"><?= $iconNames[$category] ?></span></div>
        <div class="notification-card-body">
            <div class="notification-card-heading">
                <div><span class="notification-category-label"><?= $categoryLabels[$category] ?></span><h2><?= htmlspecialchars((string) ($item['title'] ?? 'Notification'), ENT_QUOTES, 'UTF-8') ?></h2></div>
                <time datetime="<?= htmlspecialchars((string) ($item['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(companyNotificationDisplayDate($item['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></time>
            </div>
            <p class="notification-message"><?= nl2br(htmlspecialchars(companyNotificationDisplayMessage($item), ENT_QUOTES, 'UTF-8')) ?></p>
            <div class="notification-card-actions">
                <?php if ($action): ?><a class="notification-action-link" href="<?= htmlspecialchars($action[1], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($action[0], ENT_QUOTES, 'UTF-8') ?><span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a><?php endif; ?>
                <button type="button" class="notification-status-action" data-status-action="<?= $status === 'Unread' ? 'read' : 'unread' ?>" aria-label="Mark notification as <?= $status === 'Unread' ? 'read' : 'unread' ?>"><?= $status === 'Unread' ? 'Mark as read' : 'Mark as unread' ?></button>
            </div>
        </div>
    </article>
    <?php
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $postedToken = (string) ($_POST['csrf_token'] ?? '');
    if ($postedToken === '' || !hash_equals($companyNotificationsCsrf, $postedToken)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Your session security check failed. Reload the page and try again.']);
        exit;
    }
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'set_status') {
            $notificationId = filter_var($_POST['notification_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $status = ($_POST['status'] ?? '') === 'read' ? 'Read' : (($_POST['status'] ?? '') === 'unread' ? 'Unread' : '');
            if (!$notificationId || $status === '' || !$companyNotificationManager->setCompanyNotificationStatus($companyNotificationEmail, $notificationId, $status)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'message' => 'That notification could not be updated.']);
                exit;
            }
        } elseif ($action === 'mark_all_read') {
            if (!$companyNotificationManager->markAllCompanyNotificationsRead($companyNotificationEmail)) {
                throw new RuntimeException('Unable to update your notifications. Please try again.');
            }
        } else {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'Invalid notification action.']);
            exit;
        }
        echo json_encode(['ok' => true, 'counts' => $companyNotificationManager->getCompanyNotificationCounts($companyNotificationEmail)]);
    } catch (Throwable $exception) {
        error_log('Company notification action failed: ' . $exception->getMessage());
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'Your notification change could not be saved. Please try again.']);
    }
    exit;
}

if (($_GET['ajax'] ?? '') === 'list') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $category = (string) ($_GET['category'] ?? 'all');
        $state = (string) ($_GET['state'] ?? 'all');
        $search = trim((string) ($_GET['search'] ?? ''));
        $offset = filter_var($_GET['offset'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $page = $companyNotificationManager->getCompanyNotificationsPage($companyNotificationEmail, $category, $state, $search, $companyNotificationPageSize, (int) ($offset ?: 0));
        $items = array_map(function ($item) {
            $item['message'] = companyNotificationDisplayMessage($item);
            $item['created_at_display'] = companyNotificationDisplayDate($item['created_at'] ?? '');
            $item['category'] = companyNotificationCategory($item['type'] ?? '');
            return $item;
        }, $page['items']);
        echo json_encode(['ok' => true, 'items' => $items, 'total' => $page['total'], 'counts' => $companyNotificationManager->getCompanyNotificationCounts($companyNotificationEmail)]);
    } catch (Throwable $exception) {
        error_log('Company notification list load failed: ' . $exception->getMessage());
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'Notifications could not be loaded. Please try again.']);
    }
    exit;
}

$companyNotificationLoadError = '';
try {
    $companyNotificationCounts = $companyNotificationManager->getCompanyNotificationCounts($companyNotificationEmail);
    $companyNotificationPage = $companyNotificationManager->getCompanyNotificationsPage($companyNotificationEmail, 'all', 'all', '', $companyNotificationPageSize, 0);
    $companyNotificationReminders = $companyNotificationManager->getCompanyNotificationReminders($companyNotificationEmail);
} catch (Throwable $exception) {
    error_log('Company notification page load failed: ' . $exception->getMessage());
    $companyNotificationCounts = ['total' => 0, 'unread' => 0, 'read' => 0];
    $companyNotificationPage = ['items' => [], 'total' => 0];
    $companyNotificationReminders = ['interviews' => [], 'deadlines' => []];
    $companyNotificationLoadError = 'Notifications are temporarily unavailable. Please refresh the page to try again.';
}
$pageTitle = 'Notifications';
$extra_css = '<meta name="company-notifications-csrf" content="' . htmlspecialchars($companyNotificationsCsrf, ENT_QUOTES, 'UTF-8') . '">'
    . '<meta name="company-notifications-endpoint" content="' . htmlspecialchars(basename(__FILE__), ENT_QUOTES, 'UTF-8') . '">'
    . '<link rel="stylesheet" href="../../Assets/CSS/Company/notifications.css?v=' . filemtime(__DIR__ . '/../../Assets/CSS/Company/notifications.css') . '">';
include __DIR__ . '/../../Includes/actor_sidebar/company_sidebar.php';
include __DIR__ . '/../../Includes/actor_layout/actor_header.php';
?>
<main class="content company-notifications-page">
    <section class="notifications-hero">
        <div><p class="notifications-eyebrow">RECRUITMENT UPDATES</p><h1>Notifications</h1><p>Stay on top of applications, interviews, and internship updates.</p></div>
        <button type="button" class="mark-all-button" id="markAllNotifications" <?= $companyNotificationLoadError !== '' || $companyNotificationCounts['unread'] === 0 ? 'disabled' : '' ?>><span class="material-symbols-outlined" aria-hidden="true">done_all</span>Mark all as read</button>
    </section>

    <section class="notification-summary" aria-label="Notification totals">
        <article class="summary-card summary-total"><span class="summary-icon material-symbols-outlined" aria-hidden="true">notifications</span><div><span>Total notifications</span><strong id="totalNotificationCount"><?= $companyNotificationLoadError !== '' ? '—' : $companyNotificationCounts['total'] ?></strong></div></article>
        <article class="summary-card summary-unread"><span class="summary-icon material-symbols-outlined" aria-hidden="true">mark_email_unread</span><div><span>Unread</span><strong id="unreadNotificationCount"><?= $companyNotificationLoadError !== '' ? '—' : $companyNotificationCounts['unread'] ?></strong></div></article>
        <article class="summary-card summary-read"><span class="summary-icon material-symbols-outlined" aria-hidden="true">drafts</span><div><span>Read</span><strong id="readNotificationCount"><?= $companyNotificationLoadError !== '' ? '—' : $companyNotificationCounts['read'] ?></strong></div></article>
    </section>

    <?php if ($companyNotificationLoadError !== ''): ?><div class="notifications-load-error" role="alert"><?= htmlspecialchars($companyNotificationLoadError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <section class="notifications-panel" aria-labelledby="notificationListTitle">
        <div class="notifications-list-header"><div><h2 id="notificationListTitle">Your notifications</h2><p>Filter by category or status, or search notification text.</p></div><label class="notification-search"><span class="material-symbols-outlined" aria-hidden="true">search</span><input type="search" id="notificationSearch" placeholder="Search notifications" autocomplete="off" aria-label="Search notifications"></label></div>
        <div class="notification-filters" role="group" aria-label="Filter notifications">
            <button type="button" class="notification-filter is-active" data-category="all" data-state="all" aria-pressed="true">All</button>
            <button type="button" class="notification-filter" data-category="all" data-state="unread" aria-pressed="false">Unread</button>
            <button type="button" class="notification-filter" data-category="all" data-state="read" aria-pressed="false">Read</button>
            <button type="button" class="notification-filter" data-category="applications" data-state="all" aria-pressed="false">Applications</button>
            <button type="button" class="notification-filter" data-category="interviews" data-state="all" aria-pressed="false">Interviews</button>
            <button type="button" class="notification-filter" data-category="internships" data-state="all" aria-pressed="false">Internships</button>
            <button type="button" class="notification-filter" data-category="admin" data-state="all" aria-pressed="false">Admin / System</button>
        </div>
        <div class="notification-list" id="notificationList" aria-live="polite" data-initial-count="<?= count($companyNotificationPage['items']) ?>" data-total="<?= (int) $companyNotificationPage['total'] ?>">
            <?php foreach ($companyNotificationPage['items'] as $companyNotificationItem) companyNotificationCard($companyNotificationItem, $companyNotificationBaseUrl); ?>
            <div class="notification-empty" id="notificationEmpty" <?= count($companyNotificationPage['items']) > 0 ? 'hidden' : '' ?>><span class="material-symbols-outlined" aria-hidden="true">notifications_off</span><h3><?= $companyNotificationLoadError !== '' ? 'Notifications unavailable' : ($companyNotificationCounts['total'] === 0 ? 'No notifications yet' : 'No notifications found') ?></h3><p><?= $companyNotificationLoadError !== '' ? htmlspecialchars($companyNotificationLoadError, ENT_QUOTES, 'UTF-8') : ($companyNotificationCounts['total'] === 0 ? 'New company updates will appear here when they happen.' : 'There are no notifications matching your search and filters.') ?></p></div>
        </div>
        <button type="button" class="load-more-button" id="loadMoreNotifications" <?= $companyNotificationPage['total'] <= count($companyNotificationPage['items']) ? 'hidden' : '' ?>>Load more notifications</button>
    </section>

    <section class="upcoming-reminders" aria-labelledby="upcomingRemindersTitle">
        <div class="reminders-heading"><div><p class="notifications-eyebrow">BASED ON YOUR CURRENT RECORDS</p><h2 id="upcomingRemindersTitle">Recruitment Reminders</h2></div></div>
        <?php $companyReminderCount = count($companyNotificationReminders['interviews']) + count($companyNotificationReminders['deadlines']); ?>
        <?php if ($companyNotificationLoadError !== ''): ?><div class="reminders-empty"><span class="material-symbols-outlined" aria-hidden="true">event_busy</span><p>Recruitment reminders are unavailable until notification data can be loaded.</p></div><?php elseif ($companyReminderCount === 0): ?><div class="reminders-empty"><span class="material-symbols-outlined" aria-hidden="true">event_available</span><p>No upcoming interviews or near-term internship deadlines.</p></div><?php else: ?>
            <div class="reminder-grid">
                <?php foreach ($companyNotificationReminders['interviews'] as $companyInterviewReminder): ?>
                    <?php $companyInterviewDate = strtotime((string) ($companyInterviewReminder['interview_date'] ?? '')); $companyInterviewLink = trim((string) ($companyInterviewReminder['interview_link'] ?? '')); $companyInterviewUrl = filter_var($companyInterviewLink, FILTER_VALIDATE_URL) && in_array(strtolower((string) parse_url($companyInterviewLink, PHP_URL_SCHEME)), ['https', 'http'], true) && parse_url($companyInterviewLink, PHP_URL_HOST) ? $companyInterviewLink : ''; $companyIsOnlineInterview = stripos((string) ($companyInterviewReminder['interview_type'] ?? ''), 'video') !== false; ?>
                    <article class="reminder-card reminder-interview"><span class="material-symbols-outlined" aria-hidden="true">event</span><div><span class="reminder-kind">Interview</span><h3><?= htmlspecialchars((string) ($companyInterviewReminder['internship_title'] ?? 'Internship'), ENT_QUOTES, 'UTF-8') ?></h3><p><?= htmlspecialchars($companyInterviewDate === false ? '' : date('M j, Y', $companyInterviewDate), ENT_QUOTES, 'UTF-8') ?><?= !empty($companyInterviewReminder['interview_time']) ? ' · ' . htmlspecialchars((string) $companyInterviewReminder['interview_time'], ENT_QUOTES, 'UTF-8') : '' ?></p><div class="reminder-actions"><a href="interviews.php">View interview</a><?php if ($companyIsOnlineInterview && $companyInterviewUrl !== ''): ?><a class="join-meeting-link" href="<?= htmlspecialchars($companyInterviewUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Join meeting</a><?php endif; ?></div></div></article>
                <?php endforeach; ?>
                <?php foreach ($companyNotificationReminders['deadlines'] as $companyDeadlineReminder): ?>
                    <?php $companyDeadlineDate = strtotime((string) ($companyDeadlineReminder['deadline_date'] ?? '')); $companyDeadlineExpired = ($companyDeadlineReminder['reminder_kind'] ?? '') === 'expired'; ?>
                    <article class="reminder-card <?= $companyDeadlineExpired ? 'reminder-expired' : 'reminder-deadline' ?>"><span class="material-symbols-outlined" aria-hidden="true"><?= $companyDeadlineExpired ? 'event_busy' : 'schedule' ?></span><div><span class="reminder-kind"><?= $companyDeadlineExpired ? 'Expired posting' : 'Application deadline' ?></span><h3><?= htmlspecialchars((string) ($companyDeadlineReminder['title'] ?? 'Internship'), ENT_QUOTES, 'UTF-8') ?></h3><p><?= $companyDeadlineDate === false ? '' : ($companyDeadlineExpired ? 'Expired ' : 'Deadline ') . htmlspecialchars(date('M j, Y', $companyDeadlineDate), ENT_QUOTES, 'UTF-8') ?></p><div class="reminder-actions"><a href="internships.php">Manage internship</a></div></div></article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <div class="notification-toast" id="notificationToast" role="status" aria-live="polite" hidden></div>
</main>
<script src="../../Assets/JS/Company/notifications.js?v=<?= filemtime(__DIR__ . '/../../Assets/JS/Company/notifications.js') ?>" defer></script>
<?php include __DIR__ . '/../../Includes/actor_layout/actor_footer.php'; ?>
