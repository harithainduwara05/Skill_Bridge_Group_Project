<?php
include '../../Config/db.php';
require_once '../../Session/Session.php';
require_once '../../Backend/Company/CompanyBackend.php';
require_role('company');

$user = current_user();
$companyEmail = $user['email'] ?? $user['Email'] ?? '';
$companyManager = new CompanyManager($conn);
$company = $companyManager->getCompany($companyEmail);
if (!$company) {
    die('Company profile not found.');
}
$companyName = $company['Name'];

$interviewTypes = ['Video Interview (Google Meet / Zoom)', 'In-Person Interview'];
$disqualifyReasons = [
    'Technical skills insufficient', 'Qualifications / GPA mismatch', 'Schedule / Availability mismatch',
    'Position already filled', 'Interview performance', 'Other',
];

if (empty($_SESSION['applications_csrf'])) {
    $_SESSION['applications_csrf'] = bin2hex(random_bytes(16));
}
$csrfToken = $_SESSION['applications_csrf'];

/** Returns an error message, or '' when the decision details are valid. */
function validateApplicationDecision($decision, array $details, array $types, array $reasons)
{
    if ($decision === 'Accepted') {
        $date = $details['interview_date'];
        $dateObj = $date === '' ? false : DateTime::createFromFormat('Y-m-d', $date);
        if (!$dateObj || $dateObj->format('Y-m-d') !== $date) {
            return 'Please choose a valid interview date.';
        }
        $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Colombo'));
        if ($date < $today->format('Y-m-d')) return 'The interview date cannot be in the past.';
        if ($date > $today->modify('+1 year')->format('Y-m-d')) return 'The interview date must be within the next year.';
        $startTime = DateTime::createFromFormat('!H:i', $details['interview_start_time']);
        $startErrors = DateTime::getLastErrors();
        $endTime = DateTime::createFromFormat('!H:i', $details['interview_end_time']);
        $endErrors = DateTime::getLastErrors();
        if (!$startTime || ($startErrors && ($startErrors['warning_count'] || $startErrors['error_count'])) || $startTime->format('H:i') !== $details['interview_start_time']
            || !$endTime || ($endErrors && ($endErrors['warning_count'] || $endErrors['error_count'])) || $endTime->format('H:i') !== $details['interview_end_time']) {
            return 'Please choose valid interview start and end times.';
        }
        if ($details['interview_start_time'] >= $details['interview_end_time']) return 'The interview end time must be after its start time.';
        if (!in_array($details['interview_type'], $types, true)) return 'Please choose a valid interview format.';

        $link = $details['interview_link'];
        if (mb_strlen($link) > 255) return 'The meeting link / location is too long (maximum 255 characters).';
        if ($details['interview_type'] === $types[0]) {
            if ($link === '' || preg_match('/^(https?:\/\/)?[A-Za-z0-9][A-Za-z0-9.\-]*\.[A-Za-z]{2,}(\/\S*)?$/', $link) !== 1) {
                return 'Please enter a valid meeting link, e.g. https://meet.google.com/abc-defg-hij.';
            }
        } elseif (mb_strlen($link) < 3 || preg_match('/\p{L}/u', $link) !== 1) {
            return 'Please enter the interview location, e.g. Room 302, Head Office.';
        }
        if (mb_strlen($details['interview_notes']) > 1000) return 'Interview notes must be under 1000 characters.';
        return '';
    }

    if ($decision === 'Disqualified') {
        if (!in_array($details['disqualification_reason'], $reasons, true)) return 'Please select a reason for disqualification.';
        $notes = $details['disqualification_notes'];
        if ($details['disqualification_reason'] === 'Other' && mb_strlen($notes) < 5) {
            return 'Please add a short explanation when the reason is "Other".';
        }
        if (mb_strlen($notes) > 500) return 'Additional feedback must be under 500 characters.';
        return '';
    }

    return 'Please choose a decision.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['application_decision'])) {
    $applicationId = (int) ($_POST['application_id'] ?? 0);
    $submittedDecision = ucfirst(strtolower(trim($_POST['application_decision'] ?? '')));
    $decision = $submittedDecision === 'Interviewing' ? 'Accepted' : $submittedDecision;
    $details = [
        'interview_date' => trim($_POST['interview_date'] ?? ''),
        'interview_start_time' => trim($_POST['interview_start_time'] ?? ''),
        'interview_end_time' => trim($_POST['interview_end_time'] ?? ''),
        'interview_type' => trim($_POST['interview_type'] ?? ''),
        'interview_link' => trim($_POST['interview_link'] ?? ''),
        'interview_notes' => trim($_POST['interview_notes'] ?? ''),
        'disqualification_reason' => trim($_POST['disqualification_reason'] ?? ''),
        'disqualification_notes' => trim($_POST['disqualification_notes'] ?? ''),
    ];
    $startTime = DateTime::createFromFormat('!H:i', $details['interview_start_time']);
    $endTime = DateTime::createFromFormat('!H:i', $details['interview_end_time']);
    $details['interview_time'] = $startTime && $endTime
        ? $startTime->format('h:i A') . ' - ' . $endTime->format('h:i A')
        : '';

    $flashType = 'error';
    $flashMessage = '';
    if (!hash_equals($csrfToken, (string) ($_POST['csrf_token'] ?? ''))) {
        $flashMessage = 'Your session expired. Please try again.';
    } elseif ($applicationId < 1) {
        $flashMessage = 'Application not found.';
    } elseif ($decision === 'Applied') {
        if (($_POST['confirm_application_reset'] ?? '') !== '1') {
            $flashMessage = 'Confirm the disqualification reversal before continuing.';
        } elseif ($companyManager->resetCompanyApplication($applicationId, $companyName, $companyEmail)) {
            $flashType = 'success';
            $flashMessage = 'Decision undone. The application is back to Applied.';
        } else {
            $flashMessage = 'Unable to undo this decision. Please refresh and try again.';
        }
    } else {
        $flashMessage = validateApplicationDecision($decision, $details, $interviewTypes, $disqualifyReasons);
        if ($flashMessage === '') {
            if ($companyManager->updateCompanyApplicationDecision($applicationId, $companyName, $decision, $details, $companyEmail)) {
                $flashType = 'success';
                $flashMessage = $decision === 'Accepted'
                    ? 'Interview scheduled successfully.'
                    : 'Application status updated to Disqualified.';
            } else {
                $flashMessage = 'Unable to update this application. Please refresh and try again.';
            }
        }
    }

    $_SESSION['applications_flash'] = ['type' => $flashType, 'message' => $flashMessage];
    header('Location: applications.php');
    exit;
}

$applications = [];

$companyTableCheck = $conn->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internships' AND COLUMN_NAME = 'company_email' LIMIT 1");
$hasNormalizedCompanySchema = $companyTableCheck && $companyTableCheck->num_rows > 0;
$internshipDeadlineColumns = [];
$internshipDeadlineColumnResult = $conn->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internships' AND COLUMN_NAME IN ('deadline_date', 'deadline')");
if ($internshipDeadlineColumnResult) while ($columnRow = $internshipDeadlineColumnResult->fetch_assoc()) $internshipDeadlineColumns[$columnRow['COLUMN_NAME']] = true;
$internshipDeadlineSelect = isset($internshipDeadlineColumns['deadline_date'])
    ? 'i.deadline_date'
    : (isset($internshipDeadlineColumns['deadline']) ? 'i.deadline' : 'NULL');
$applicationColumns = [];
$applicationColumnResult = $conn->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internship_applications'");
if ($applicationColumnResult) while ($columnRow = $applicationColumnResult->fetch_assoc()) $applicationColumns[$columnRow['COLUMN_NAME']] = true;
$interviewColumns = [];
$interviewColumnResult = $conn->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internship_interviews'");
if ($interviewColumnResult) while ($columnRow = $interviewColumnResult->fetch_assoc()) $interviewColumns[$columnRow['COLUMN_NAME']] = true;
$applicationSelect = function ($column) use (&$applicationColumns) { return isset($applicationColumns[$column]) ? 'ia.' . $column : 'NULL'; };
$interviewSelect = function ($column) use (&$interviewColumns) { return isset($interviewColumns[$column]) ? 'ii.' . $column : 'NULL'; };
$legacyInterviewId = isset($applicationColumns['interview_date'], $applicationColumns['interview_time'], $applicationColumns['interview_type'])
    ? "CASE WHEN ia.interview_date IS NOT NULL AND TRIM(CAST(ia.interview_date AS CHAR)) <> '' AND TRIM(COALESCE(ia.interview_time, '')) <> '' AND TRIM(COALESCE(ia.interview_type, '')) <> '' THEN ia.application_id ELSE NULL END"
    : 'NULL';

if ($hasNormalizedCompanySchema) {
    $sql = "SELECT ia.application_id, ia.Email AS email, ia.status, ia.applied_date,
                   " . (isset($interviewColumns['interview_id']) ? $interviewSelect('interview_id') : $legacyInterviewId) . " AS interview_id, " . $interviewSelect('hire_start_date') . " AS hire_start_date,
                   " . $applicationSelect('application_title') . " AS application_title, " . $applicationSelect('cover_note') . " AS cover_note,
                   " . $applicationSelect('relevant_experience') . " AS relevant_experience, " . $applicationSelect('selection_rationale') . " AS selection_rationale,
                   " . $interviewSelect('interview_date') . " AS interview_date, " . $interviewSelect('interview_time') . " AS interview_time,
                   " . $interviewSelect('interview_type') . " AS interview_type, " . $interviewSelect('interview_link') . " AS interview_link,
                   " . $interviewSelect('interview_notes') . " AS interview_notes,
                   " . $applicationSelect('disqualification_reason') . " AS disqualification_reason,
                   s.Name AS student_name, s.University, i.title AS internship_title, {$internshipDeadlineSelect} AS internship_deadline,
                   (SELECT GROUP_CONCAT(DISTINCT sk.skill_name ORDER BY sk.skill_name SEPARATOR ', ') FROM skills sk WHERE sk.Email = ia.Email) AS skills
            FROM internship_applications ia
            INNER JOIN internships i ON i.id = ia.internship_id
            LEFT JOIN company c ON c.Email = i.company_email
            " . (isset($interviewColumns['application_id']) ? 'LEFT JOIN internship_interviews ii ON ii.application_id = ia.application_id' : '') . "
            INNER JOIN student s ON s.Email = ia.Email
            WHERE TRIM(i.company_email) = TRIM(?)
            ORDER BY ia.applied_date DESC, ia.application_id DESC";
} else {
    $sql = "SELECT ia.application_id, ia.Email AS email, ia.status, ia.applied_date,
                   {$legacyInterviewId} AS interview_id, NULL AS hire_start_date,
                   " . $applicationSelect('application_title') . " AS application_title, " . $applicationSelect('cover_note') . " AS cover_note,
                   " . $applicationSelect('relevant_experience') . " AS relevant_experience, " . $applicationSelect('selection_rationale') . " AS selection_rationale,
                   " . $applicationSelect('interview_date') . " AS interview_date, " . $applicationSelect('interview_time') . " AS interview_time,
                   " . $applicationSelect('interview_type') . " AS interview_type, " . $applicationSelect('interview_link') . " AS interview_link,
                   " . $applicationSelect('interview_notes') . " AS interview_notes, " . $applicationSelect('disqualification_reason') . " AS disqualification_reason,
                   s.Name AS student_name, s.University, i.title AS internship_title, {$internshipDeadlineSelect} AS internship_deadline,
                   (SELECT GROUP_CONCAT(DISTINCT sk.skill_name ORDER BY sk.skill_name SEPARATOR ', ') FROM skills sk WHERE sk.Email = ia.Email) AS skills
            FROM internship_applications ia
            INNER JOIN internships i ON i.id = ia.internship_id
            INNER JOIN student s ON s.Email = ia.Email
            WHERE TRIM(i.company) = TRIM(?)
            ORDER BY ia.applied_date DESC, ia.application_id DESC";
}
$stmt = $conn->prepare($sql);
if ($stmt) {
    $companyApplicationOwner = $hasNormalizedCompanySchema ? $companyEmail : $companyName;
    $stmt->bind_param('s', $companyApplicationOwner);
    if ($stmt->execute()) {
        $applications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

function companyApplicationDisplayStatus(array $application)
{
    $status = strtolower(trim((string) ($application['status'] ?? '')));
    if (in_array($status, ['disqualified', 'rejected'], true)) return 'Disqualified';
    $hireDate = trim((string) ($application['hire_start_date'] ?? ''));
    $hireDateObject = $hireDate !== '' ? DateTime::createFromFormat('!Y-m-d', $hireDate) : false;
    $hireDateErrors = DateTime::getLastErrors();
    $validHireDecision = $hireDateObject && (!$hireDateErrors || (!$hireDateErrors['warning_count'] && !$hireDateErrors['error_count'])) && $hireDateObject->format('Y-m-d') === $hireDate;
    if ($validHireDecision || in_array($status, ['hired', 'selected'], true)) return 'Hired';

    $interviewDate = trim((string) ($application['interview_date'] ?? ''));
    $interviewTime = trim((string) ($application['interview_time'] ?? ''));
    $interviewType = trim((string) ($application['interview_type'] ?? ''));
    $date = $interviewDate !== '' ? DateTime::createFromFormat('!Y-m-d', $interviewDate) : false;
    $dateErrors = DateTime::getLastErrors();
    $validDate = $date && (!$dateErrors || (!$dateErrors['warning_count'] && !$dateErrors['error_count'])) && $date->format('Y-m-d') === $interviewDate;
    $validInterview = !empty($application['interview_id']) && $validDate && $interviewTime !== '' && $interviewType !== '';
    if ($validInterview && in_array($status, ['accepted', 'shortlisted', 'interviewing', 'interview scheduled'], true)) return 'Interviewing';

    // The live database's remaining nonterminal status, Under Review, is counted as pending in Reports.
    // Every nonterminal application without an active interview belongs in the Applied bucket.
    return 'Applied';
}

$counts = ['Applied' => 0, 'Interviewing' => 0, 'Hired' => 0, 'Disqualified' => 0];
foreach ($applications as &$application) {
    $application['display_status'] = companyApplicationDisplayStatus($application);
    $counts[$application['display_status']]++;
    $application['skills'] = $application['skills'] ?? '';
}
unset($application);

$universityMap = [];
$universityResult = $conn->query("SELECT University FROM universityemails WHERE TRIM(COALESCE(University, '')) <> ''");
if ($universityResult) {
    while ($universityRow = $universityResult->fetch_assoc()) {
        $value = preg_replace('/\s+/u', ' ', trim((string) $universityRow['University']));
        if ($value !== '') $universityMap[mb_strtolower($value, 'UTF-8')] = $value;
    }
}
foreach ($applications as $application) {
    $value = preg_replace('/\s+/u', ' ', trim((string) ($application['University'] ?? '')));
    if ($value !== '') $universityMap[mb_strtolower($value, 'UTF-8')] = $value;
}
$universities = array_values($universityMap);
natcasesort($universities);
$universities = array_values($universities);

$successMessage = '';
$errorMessage = '';
if (!empty($_SESSION['applications_flash'])) {
    $flash = $_SESSION['applications_flash'];
    unset($_SESSION['applications_flash']);
    if (($flash['type'] ?? '') === 'success') {
        $successMessage = (string) ($flash['message'] ?? '');
    } else {
        $errorMessage = (string) ($flash['message'] ?? '');
    }
}

$internshipTitles = array_values(array_unique(array_filter(array_map(function ($row) {
    return trim($row['internship_title'] ?? '');
}, $applications))));
sort($internshipTitles);
$page_title = 'Applications';
$extra_css = '<link rel="stylesheet" href="../../Assets/CSS/Company/applications.css?v=' . filemtime(__DIR__ . '/../../Assets/CSS/Company/applications.css') . '">';

include '../../Includes/actor_sidebar/company_sidebar.php';
include '../../Includes/actor_layout/actor_header.php';
?>

<main class="content applications-page">
    <div class="applications-heading">
        <div>
            <p class="page-label">APPLICATIONS</p>
            <h1>Internship Applications</h1>
            <p class="page-description">Review applicants and make application decisions for your internships.</p>
        </div>
        <div class="applications-heading-actions">
            <button type="button" class="export-btn" id="exportCsvBtn">
                <span class="material-symbols-outlined" aria-hidden="true">download</span>
                Export CSV
            </button>
        </div>
    </div>

    <?php if ($successMessage !== ''): ?>
        <div class="applications-notice success" role="status"><?= htmlspecialchars($successMessage) ?></div>
    <?php endif; ?>
    <?php if ($errorMessage !== ''): ?>
        <div class="applications-notice error" role="alert"><?= htmlspecialchars($errorMessage) ?></div>
    <?php endif; ?>

    <section class="application-summary-grid" aria-label="Application totals">
        <div class="application-summary-card">
            <div class="summary-icon applicants"><span class="material-symbols-outlined">group</span></div>
            <div><span class="summary-label">TOTAL APPLICANTS</span><strong><?= count($applications) ?></strong></div>
        </div>
        <div class="application-summary-card">
            <div class="summary-icon review"><span class="material-symbols-outlined">hourglass_empty</span></div>
            <div><span class="summary-label">APPLIED</span><strong class="blue-number"><?= $counts['Applied'] ?></strong></div>
        </div>
        <div class="application-summary-card">
            <div class="summary-icon interviewing"><span class="material-symbols-outlined">event</span></div>
            <div><span class="summary-label">INTERVIEWING</span><strong class="green-number"><?= $counts['Interviewing'] ?></strong></div>
        </div>
        <div class="application-summary-card"><div class="summary-icon hired"><span class="material-symbols-outlined">workspace_premium</span></div><div><span class="summary-label">HIRED</span><strong class="green-number"><?= $counts['Hired'] ?></strong></div></div>
        <div class="application-summary-card">
            <div class="summary-icon disqualified"><span class="material-symbols-outlined">cancel</span></div>
            <div><span class="summary-label">DISQUALIFIED</span><strong class="red-number"><?= $counts['Disqualified'] ?></strong></div>
        </div>
    </section>

    <section class="applications-filter-card">
        <div class="filter-group filter-search-group">
            <label for="applicationSearch">Search</label>
            <div class="app-search-wrap">
                <span class="material-symbols-outlined" aria-hidden="true">search</span>
                <input type="search" id="applicationSearch" placeholder="Search by student, email or skill..." autocomplete="off">
            </div>
        </div>
        <div class="filter-group">
            <label for="internshipFilter">Internship</label>
            <select id="internshipFilter" aria-label="Filter by Internship">
                <option value="all">All Internships</option>
                <?php foreach ($internshipTitles as $internshipOption): ?>
                    <option value="<?= htmlspecialchars($internshipOption, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($internshipOption) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label for="statusFilter">Application Status</label>
            <select id="statusFilter" aria-label="Filter by Application Status">
                <option value="all">All Statuses</option>
                <option value="Applied">Applied</option>
                <option value="Interviewing">Interviewing</option>
                <option value="Hired">Hired</option>
                <option value="Disqualified">Disqualified</option>
            </select>
        </div>
        <div class="filter-group filter-action-group">
            <button type="button" class="app-clear-btn" id="clearFiltersBtn" title="Reset all filters">
                <span class="material-symbols-outlined" aria-hidden="true">restart_alt</span>
                <span>Reset</span>
            </button>
        </div>
    </section>

    <section class="applications-table-card">
        <div class="applications-table-wrapper">
            <table id="applicationsTable">
                <thead>
                    <tr><th>STUDENT NAME</th><th>UNIVERSITY</th><th>INTERNSHIP TITLE</th><th>APPLIED DATE</th><th>APPLICATION DEADLINE</th><th>STATUS</th><th>ACTIONS</th></tr>
                </thead>
                <tbody>
                    <?php if (!$applications): ?>
                        <tr><td colspan="7" class="applications-empty">No applications found.</td></tr>
                    <?php endif; ?>
                    <tr id="noMatchRow" hidden><td colspan="7" class="applications-empty">No applications match your filters.</td></tr>
                    <?php foreach ($applications as $application): ?>
                        <?php
                            $name = trim($application['student_name'] ?? 'Student');
                            $universityName = trim((string) ($application['University'] ?? ''));
                            $universityName = preg_replace('/\s+/u', ' ', $universityName) ?? '';
                            $nameParts = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY);
                            $initials = strtoupper(substr($nameParts[0] ?? 'S', 0, 1) . substr($nameParts[count($nameParts) - 1] ?? '', 0, 1));
                            $status = $application['display_status'];
                            $date = !empty($application['applied_date']) ? date('M j, Y', strtotime($application['applied_date'])) : '—';
                            $appId = (int) $application['application_id'];
                            $internshipTitle = trim($application['internship_title'] ?? '');
                            $deadlineValue = trim((string) ($application['internship_deadline'] ?? ''));
                            $deadlineTimestamp = !in_array($deadlineValue, ['', '0000-00-00', '0000-00-00 00:00:00'], true) ? strtotime($deadlineValue) : false;
                            $deadlineLabel = $deadlineTimestamp !== false ? date('M j, Y', $deadlineTimestamp) : 'Not specified';
                            $deadlineExpired = $deadlineTimestamp !== false && $deadlineTimestamp < strtotime('today');
                            $interviewDate = trim($application['interview_date'] ?? '');
                            $interviewTime = trim($application['interview_time'] ?? '');
                            $interviewType = trim($application['interview_type'] ?? '');
                            $interviewLink = trim($application['interview_link'] ?? '');
                            $interviewNotes = trim($application['interview_notes'] ?? '');
                            $disqualifyReason = trim($application['disqualification_reason'] ?? '');
                        ?>
                        <tr class="application-row"
                            data-id="<?= $appId ?>"
                            data-candidate="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"
                            data-internship="<?= htmlspecialchars($internshipTitle, ENT_QUOTES, 'UTF-8') ?>"
                            data-skills="<?= htmlspecialchars((string) ($application['skills'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            data-deadline="<?= htmlspecialchars($deadlineLabel, ENT_QUOTES, 'UTF-8') ?>"
                            data-deadline-expired="<?= $deadlineExpired ? '1' : '0' ?>"
                            data-status="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"
                            data-search="<?= htmlspecialchars(mb_strtolower($name . ' ' . ($application['email'] ?? '') . ' ' . ($application['skills'] ?? '') . ' ' . $internshipTitle, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>"
                            data-university="<?= htmlspecialchars($universityName, ENT_QUOTES, 'UTF-8') ?>"
                            data-interview-date="<?= htmlspecialchars($interviewDate, ENT_QUOTES, 'UTF-8') ?>"
                            data-interview-time="<?= htmlspecialchars($interviewTime, ENT_QUOTES, 'UTF-8') ?>"
                            data-interview-type="<?= htmlspecialchars($interviewType, ENT_QUOTES, 'UTF-8') ?>"
                            data-interview-link="<?= htmlspecialchars($interviewLink, ENT_QUOTES, 'UTF-8') ?>"
                            data-interview-notes="<?= htmlspecialchars($interviewNotes, ENT_QUOTES, 'UTF-8') ?>"
                            data-disqualification-reason="<?= htmlspecialchars($disqualifyReason, ENT_QUOTES, 'UTF-8') ?>">
                            <td><div class="student-cell"><div class="student-avatar avatar-blue"><?= htmlspecialchars($initials) ?></div><div><strong><?= htmlspecialchars($name) ?></strong><span><?= htmlspecialchars($application['email']) ?></span></div></div></td>
                            <td class="university-cell"><?= htmlspecialchars($universityName !== '' ? $universityName : '—') ?></td>
                            <td class="internship-title-cell"><?= htmlspecialchars($internshipTitle !== '' ? $internshipTitle : '—') ?></td>
                            <td class="applied-date"><?= htmlspecialchars($date) ?></td>
                            <td class="application-deadline<?= $deadlineExpired ? ' is-expired' : '' ?>">
                                <span><?= htmlspecialchars($deadlineLabel) ?></span>
                                <?php if ($deadlineExpired): ?><span class="deadline-expired-badge">Expired</span><?php endif; ?>
                            </td>
                            <td>
                                <div class="status-cell-container">
                                    <span class="status <?= htmlspecialchars(strtolower(preg_replace('/[^a-z0-9]+/i', '-', $status)), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($status) ?></span>
                                    <?php if ($status === 'Interviewing' && $interviewDate !== ''): ?>
                                        <div class="interview-slot-tag" title="Interview Scheduled: <?= htmlspecialchars($interviewDate) ?> <?= htmlspecialchars($interviewTime) ?>">
                                            <span class="material-symbols-outlined">event</span>
                                            <span><?= date('M j', strtotime($interviewDate)) ?><?= $interviewTime !== '' ? ' &bull; ' . htmlspecialchars($interviewTime) : '' ?></span>
                                        </div>
                                    <?php elseif ($status === 'Disqualified' && $disqualifyReason !== ''): ?>
                                        <div class="disqualify-reason-tag" title="Reason: <?= htmlspecialchars($disqualifyReason) ?>">
                                            <span class="material-symbols-outlined">info</span>
                                            <span><?= htmlspecialchars(mb_strimwidth($disqualifyReason, 0, 24, '...')) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a class="action-btn view-btn" href="candidates.php?application_id=<?= $appId ?>" title="View Candidate Details" aria-label="View Candidate Details">
                                        <span class="material-symbols-outlined">visibility</span>
                                    </a>
                                    <?php if ($status === 'Applied'): ?>
                                        <button type="button" class="action-btn status-change-btn" data-trigger-modal="<?= $appId ?>" data-mode="switch" title="Application Decision" aria-label="Application Decision"><span class="material-symbols-outlined">published_with_changes</span></button>
                                    <?php elseif ($status === 'Interviewing' || $status === 'Hired'): ?>
                                        <a class="action-btn view-btn" href="interviews.php" title="<?= $status === 'Hired' ? 'View hiring decision in Interview Management' : 'Manage Interview' ?>" aria-label="<?= $status === 'Hired' ? 'View in Interview Management' : 'Manage Interview' ?>"><span class="material-symbols-outlined">event</span></a>
                                    <?php elseif ($status === 'Disqualified' && empty($application['hire_start_date'])): ?>
                                        <button type="button" class="action-btn status-change-btn" data-trigger-modal="<?= $appId ?>" data-mode="switch" data-can-undo="1" title="Review decision" aria-label="Review decision"><span class="material-symbols-outlined">published_with_changes</span></button>
                                    <?php else: ?>
                                        <a class="action-btn view-btn" href="interviews.php" title="Manage in Interview Management" aria-label="Manage in Interview Management"><span class="material-symbols-outlined">event</span></a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="applications-pagination"><p>Showing <span id="visibleApplicationCount"><?= count($applications) ?></span> matching applications</p><div><button type="button" id="applicationsPrevious" disabled>Previous</button><span id="applicationsPageLabel">Page 1</span><button type="button" id="applicationsNext" disabled>Next</button></div></div>
    </section>

    <!-- =========================================================
         DECISION & INTERVIEW SCHEDULING MODAL
    ========================================================== -->
    <div class="application-modal-overlay" id="decisionModal" hidden>
        <div class="application-modal-panel">
            <div class="application-modal-header">
                <div>
                    <span class="modal-badge-label">STATUS &amp; INTERVIEW MANAGEMENT</span>
                    <h2 id="modalCandidateTitle">Update Application Status</h2>
                    <p id="modalInternshipSubtitle">Manage candidate status, interview slot, or disqualification reason.</p>
                </div>
                <button type="button" class="modal-close-icon-btn" id="closeDecisionModalBtn" aria-label="Close modal">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <form method="POST" id="decisionModalForm">
                <input type="hidden" name="application_id" id="modalApplicationId" value="0">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="confirm_application_reset" id="confirmApplicationReset" value="0">

                <div class="modal-body-content">
                    <!-- STATUS TOGGLE CARDS -->
                    <div class="status-toggle-container">
                        <label class="status-toggle-card" id="cardOptInterviewing">
                            <input type="radio" name="application_decision" value="Interviewing" id="radioDecisionInterviewing" required>
                            <div class="card-inner">
                                <div class="card-icon-box accept-box">
                                    <span class="material-symbols-outlined">event_available</span>
                                </div>
                                <div class="card-texts">
                            <strong>Schedule Interview</strong>
                                    <span>Schedule interview time slot</span>
                                </div>
                            </div>
                        </label>

                        <label class="status-toggle-card" id="cardOptDisqualified">
                            <input type="radio" name="application_decision" value="Disqualified" id="radioDecisionDisqualified" required>
                            <div class="card-inner">
                                <div class="card-icon-box disqualify-box">
                                    <span class="material-symbols-outlined">person_off</span>
                                </div>
                                <div class="card-texts">
                                    <strong>Disqualify</strong>
                                    <span>Provide rejection reason</span>
                                </div>
                            </div>
                        </label>
                        <label class="status-toggle-card" id="cardOptApplied" hidden>
                            <input type="radio" name="application_decision" value="Applied" id="radioDecisionApplied" required>
                            <div class="card-inner">
                                <div class="card-icon-box">
                                    <span class="material-symbols-outlined">undo</span>
                                </div>
                                <div class="card-texts">
                                    <strong>Undo decision</strong>
                                    <span>Return to Applied</span>
                                </div>
                            </div>
                        </label>
                    </div>

                    <!-- ACCEPT: INTERVIEW DETAILS -->
                    <div class="decision-conditional-section" id="acceptInterviewSection">
                        <div class="section-heading-mini">
                            <span class="material-symbols-outlined">calendar_month</span>
                            <h4>Interview Booking Information</h4>
                        </div>

                        <div class="form-row-2">
                            <div class="form-group-custom">
                                <label for="modalInterviewDate">Interview Date <span class="req">*</span></label>
                                <input type="date" id="modalInterviewDate" name="interview_date" min="<?= date('Y-m-d') ?>">
                            </div>

                            <div class="form-group-custom">
                                <label for="modalInterviewStartTime">Start Time <span class="req">*</span></label>
                                <input type="time" id="modalInterviewStartTime" name="interview_start_time" step="900">
                            </div>
                        </div>

                        <div class="form-row-2">
                            <div class="form-group-custom">
                                <label for="modalInterviewEndTime">End Time <span class="req">*</span></label>
                                <input type="time" id="modalInterviewEndTime" name="interview_end_time" step="900">
                            </div>
                            <div class="form-group-custom">
                                <label for="modalInterviewType">Interview Method</label>
                                <select id="modalInterviewType" name="interview_type">
                                    <option value="Video Interview (Google Meet / Zoom)">Video Interview (Google Meet / Zoom)</option>
                                    <option value="In-Person Interview">In-Person Interview</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row-2">
                            <div class="form-group-custom">
                                <label for="modalInterviewLink" id="modalInterviewLinkLabel">Meeting Link (Required)</label>
                                <input type="text" id="modalInterviewLink" name="interview_link" placeholder="e.g. meet.google.com/xyz">
                                <small id="modalInterviewLinkHint">Enter a valid meeting link for your online interview.</small>
                            </div>
                        </div>

                        <div class="form-group-custom">
                            <label for="modalInterviewNotes">Instructions / Notes for Candidate (Optional)</label>
                            <textarea id="modalInterviewNotes" name="interview_notes" rows="2" placeholder="e.g. Please bring your portfolio and be prepared to discuss your project work..."></textarea>
                        </div>
                    </div>

                    <!-- DISQUALIFY: REASON DETAILS -->
                    <div class="decision-conditional-section" id="disqualifySection" hidden>
                        <div class="section-heading-mini">
                            <span class="material-symbols-outlined">report_problem</span>
                            <h4>Reason for Disqualification</h4>
                        </div>

                        <div class="form-group-custom">
                            <label for="modalDisqualificationReason">Primary Reason <span class="req">*</span></label>
                            <select id="modalDisqualificationReason" name="disqualification_reason">
                                <option value="">Select a reason</option>
                                <?php foreach ($disqualifyReasons as $reasonOption): ?>
                                    <option value="<?= htmlspecialchars($reasonOption) ?>"><?= htmlspecialchars($reasonOption) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group-custom">
                            <label for="modalDisqualificationNotes">Additional Feedback / Note (Optional)</label>
                            <textarea id="modalDisqualificationNotes" name="disqualification_notes" rows="3" placeholder="Provide additional feedback or internal reason..."></textarea>
                        </div>
                    </div>
                </div>

                <div class="application-modal-footer">
                    <button type="button" class="btn-modal-cancel" id="cancelDecisionModalBtn">Cancel</button>
                    <button type="submit" class="btn-modal-save" id="saveDecisionModalBtn">
                        <span class="material-symbols-outlined">check_circle</span>
                        Save Decision
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="application-modal-overlay" id="undoConfirmationModal" hidden>
        <section class="application-modal-panel undo-confirmation-panel" role="alertdialog" aria-modal="true" aria-labelledby="undoConfirmationTitle" aria-describedby="undoConfirmationMessage">
            <div class="application-modal-header">
                <div>
                    <span class="modal-badge-label">CONFIRM DECISION CHANGE</span>
                    <h2 id="undoConfirmationTitle">Undo disqualification?</h2>
                    <p id="undoConfirmationMessage">Return this application to Applied so you can reconsider the candidate and schedule another interview.</p>
                </div>
            </div>
            <div class="application-modal-footer">
                <button type="button" class="btn-modal-cancel" id="cancelUndoConfirmation">Keep disqualification</button>
                <button type="button" class="btn-modal-save" id="confirmUndoApplication">Confirm &amp; Save Decision</button>
            </div>
        </section>
    </div>

</main>
<script src="../../Assets/JS/Company/applications.js?v=<?= filemtime(__DIR__ . '/../../Assets/JS/Company/applications.js') ?>"></script>
<?php include '../../Includes/actor_layout/actor_footer.php'; ?>
