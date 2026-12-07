<?php
ob_start();

include "../../Config/db.php";
include "../../Session/Session.php";
require_once "../../Backend/Company/CompanyBackend.php";

require_role('company');

$user = current_user();
$companyEmail = $user['email'] ?? $user['Email'] ?? '';

$companyManager = new CompanyManager($conn);
$company = $companyManager->getCompany($companyEmail);

if (!$company) {
    die('Company profile not found.');
}

$interviewTypes = ['Video Interview (Google Meet / Zoom)', 'In-Person Interview', 'Phone Interview'];
$disqualificationCategories = [
    'Technical skills insufficient',
    'Qualifications / GPA mismatch',
    'Schedule / Availability mismatch',
    'Position already filled',
    'Interview performance',
    'Not suitable for role requirements',
    'Other',
];
if (empty($_SESSION['interviews_csrf'])) {
    $_SESSION['interviews_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['interviews_csrf'];
$interviewToday = new DateTimeImmutable('today', new DateTimeZone('Asia/Colombo'));
$interviewTodayString = $interviewToday->format('Y-m-d');
$interviewLatestDate = $interviewToday->modify('+1 year')->format('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['interview_action'])) {
    $action = (string) $_POST['interview_action'];
    $interviewId = isset($_POST['interview_id']) ? (int) $_POST['interview_id'] : 0;
    $postToken = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
    $flash = ['type' => 'error', 'message' => 'The requested interview action could not be completed.'];

    if (!hash_equals($csrfToken, $postToken)) {
        $flash['message'] = 'Your session expired. Refresh the page and try again.';
    } elseif ($interviewId < 1) {
        $flash['message'] = 'Interview record not found.';
    } else {
        try {
            if ($action === 'reschedule') {
                $details = [
                    'interview_date' => trim((string) ($_POST['interview_date'] ?? '')),
                    'interview_time' => trim((string) ($_POST['interview_time'] ?? '')),
                    'interview_type' => trim((string) ($_POST['interview_type'] ?? '')),
                    'interview_link' => trim((string) ($_POST['interview_link'] ?? '')),
                    'interview_notes' => trim((string) ($_POST['interview_notes'] ?? '')),
                ];
                $date = DateTime::createFromFormat('!Y-m-d', $details['interview_date']);
                $dateErrors = DateTime::getLastErrors();
                $validDate = $date && (!$dateErrors || (!$dateErrors['warning_count'] && !$dateErrors['error_count']))
                    && $date->format('Y-m-d') === $details['interview_date'];
                $timePattern = '/^(?:0?[1-9]|1[0-2]):[0-5][0-9]\s?(?:AM|PM)(?:\s*-\s*(?:0?[1-9]|1[0-2]):[0-5][0-9]\s?(?:AM|PM))?$/i';
                $validTime = preg_match($timePattern, $details['interview_time']) === 1;
                $validLocation = preg_match('/\p{L}/u', $details['interview_link']) === 1;
                $validMeetingLink = preg_match('/^(https?:\/\/)?[A-Za-z0-9][A-Za-z0-9.\-]*\.[A-Za-z]{2,}(\/\S*)?$/', $details['interview_link']) === 1;
                if (!$validDate || $details['interview_date'] < $interviewTodayString || $details['interview_date'] > $interviewLatestDate) {
                    $flash['message'] = 'Choose a valid interview date within the next year.';
                } elseif (!$validTime) {
                    $flash['message'] = 'Enter the interview time, for example 10:30 AM - 11:30 AM.';
                } elseif (!in_array($details['interview_type'], $interviewTypes, true)) {
                    $flash['message'] = 'Choose a valid interview type.';
                } elseif (strlen($details['interview_link']) < 3 || strlen($details['interview_link']) > 255) {
                    $flash['message'] = 'Enter a meeting link or location between 3 and 255 characters.';
                } elseif (($details['interview_type'] === 'Video Interview (Google Meet / Zoom)' && !$validMeetingLink)
                    || ($details['interview_type'] !== 'Video Interview (Google Meet / Zoom)' && !$validLocation)) {
                    $flash['message'] = $details['interview_type'] === 'Video Interview (Google Meet / Zoom)'
                        ? 'Enter a valid meeting link.'
                        : 'Enter a valid interview location.';
                } elseif (strlen($details['interview_notes']) > 5000) {
                    $flash['message'] = 'Interview notes must be 5000 characters or fewer.';
                } elseif ($companyManager->rescheduleCompanyInterview($companyEmail, $interviewId, $details)) {
                    $flash = ['type' => 'success', 'message' => 'Interview rescheduled and the student has been notified.'];
                } else {
                    $flash['message'] = 'This interview is no longer active or could not be updated. Refresh and try again.';
                }
            } elseif ($action === 'decision') {
                $decision = trim((string) ($_POST['decision_choice'] ?? ''));
                $details = [];
                if ($decision === 'Hired') {
                    $details = [
                        'hire_start_date' => trim((string) ($_POST['hire_start_date'] ?? '')),
                        'hire_stipend' => trim((string) ($_POST['hire_stipend'] ?? '')),
                        'hire_note' => trim((string) ($_POST['hire_note'] ?? '')),
                    ];
                    $startDate = DateTime::createFromFormat('!Y-m-d', $details['hire_start_date']);
                    $dateErrors = DateTime::getLastErrors();
                    $validStartDate = $startDate && (!$dateErrors || (!$dateErrors['warning_count'] && !$dateErrors['error_count']))
                        && $startDate->format('Y-m-d') === $details['hire_start_date'];
                    if (!$validStartDate || $details['hire_start_date'] < $interviewTodayString) {
                        $flash['message'] = 'Choose a valid proposed start date that is today or later.';
                    } elseif (strlen($details['hire_stipend']) > 100 || strlen($details['hire_note']) > 5000) {
                        $flash['message'] = 'The stipend or welcome note is too long.';
                    } elseif ($companyManager->decideCompanyInterview($companyEmail, $interviewId, $decision, $details)) {
                        $flash = ['type' => 'success', 'message' => 'Candidate hired and the student has been notified.'];
                    } else {
                        $flash['message'] = 'This interview is no longer active or could not be updated. Refresh and try again.';
                    }
                } elseif ($decision === 'Disqualified') {
                    $details = [
                        'disqualification_category' => trim((string) ($_POST['disqualification_category'] ?? '')),
                        'disqualification_feedback' => trim((string) ($_POST['disqualification_feedback'] ?? '')),
                    ];
                    if (!in_array($details['disqualification_category'], $disqualificationCategories, true)) {
                        $flash['message'] = 'Choose a valid rejection category.';
                    } elseif ($details['disqualification_feedback'] === '' || strlen($details['disqualification_feedback']) > 2000) {
                        $flash['message'] = 'Provide detailed feedback of up to 2000 characters.';
                    } elseif ($companyManager->decideCompanyInterview($companyEmail, $interviewId, $decision, $details)) {
                        $flash = ['type' => 'success', 'message' => 'Candidate rejected and the student has been notified.'];
                    } else {
                        $flash['message'] = 'This interview is no longer active or could not be updated. Refresh and try again.';
                    }
                } else {
                    $flash['message'] = 'Choose a valid interview decision.';
                }
            } elseif ($action === 'reopen') {
                if ($companyManager->reopenCompanyInterview($companyEmail, $interviewId)) {
                    $flash = ['type' => 'success', 'message' => 'Interview reopened and the student has been notified.'];
                } else {
                    $flash['message'] = 'This interview cannot be reopened or no longer belongs to your company.';
                }
            } else {
                $flash['message'] = 'Unknown interview action.';
            }
        } catch (Throwable $exception) {
            error_log('Interview action failed: ' . $exception->getMessage());
            $flash['message'] = 'The interview could not be saved. Please try again.';
        }
    }

    $_SESSION['interviews_flash'] = $flash;
    if ($flash['type'] === 'success') {
        $_SESSION['interviews_csrf'] = bin2hex(random_bytes(32));
        if (ob_get_level()) ob_end_clean();
        header('Location: interviews.php');
        exit;
    }
}

$pageFlash = isset($_SESSION['interviews_flash']) ? $_SESSION['interviews_flash'] : null;
unset($_SESSION['interviews_flash']);

// Load the signed-in company's scheduled interviews.
$interviews = [];
$interviewLoadError = false;
try {
    $records = $companyManager->getCompanyInterviews($companyEmail);
    foreach ($records as $record) {
        $status = strtolower(trim((string) ($record['application_status'] ?? '')));
        if (!empty($record['hire_start_date']) || in_array($status, ['hired', 'selected'], true)) {
            $record['display_status'] = 'Hired';
        } elseif (in_array($status, ['disqualified', 'rejected'], true)) {
            $record['display_status'] = 'Disqualified';
        } elseif (in_array($status, ['accepted', 'interviewing', 'interview scheduled'], true)) {
            $record['display_status'] = 'Interviewing';
        } else {
            continue;
        }
        $interviews[] = $record;
    }
} catch (Throwable $exception) {
    error_log('Interview loading failed: ' . $exception->getMessage());
    $interviewLoadError = true;
}

function interviewEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$counts = ['Interviewing' => 0, 'Hired' => 0, 'Disqualified' => 0];
$today = $interviewToday;
$yesterday = $today->modify('-1 day')->format('Y-m-d');
$todayCount = 0;
$yesterdayCount = 0;
foreach ($interviews as $interview) {
    $counts[$interview['display_status']]++;
    $todayCount += (int) (($interview['interview_date'] ?? '') === $today->format('Y-m-d'));
    $yesterdayCount += (int) (($interview['interview_date'] ?? '') === $yesterday);
}
$scheduleDifference = $todayCount - $yesterdayCount;
$pageSize = 10;
$interviewTotal = count($interviews);


/*
|--------------------------------------------------------------------------
| PAGE CSS
|--------------------------------------------------------------------------
*/
$extra_css =
    '<link rel="stylesheet" href="../../Assets/CSS/Company/interviews.css?v=' . time() . '">';

/*
|--------------------------------------------------------------------------
| EXISTING SHARED COMPANY LAYOUT
|--------------------------------------------------------------------------
| Do not recreate the header/search bar/sidebar here.
*/
include "../../Includes/actor_sidebar/company_sidebar.php";
include "../../Includes/actor_layout/actor_header.php";
?>

<main class="content">

    <div class="company-interviews-page">

        <!-- =====================================================
             PAGE HEADER
        ====================================================== -->

        <section class="interviews-page-header">

            <div class="interviews-title">

                <h1>Interview Management</h1>

                <p>
                    Track and coordinate your upcoming talent assessment pipelines.
                </p>

            </div>

        </section>

        <?php if ($pageFlash): ?>
            <div class="interview-flash-message <?= $pageFlash['type'] === 'success' ? 'success' : 'error' ?>" role="<?= $pageFlash['type'] === 'success' ? 'status' : 'alert' ?>" aria-live="<?= $pageFlash['type'] === 'success' ? 'polite' : 'assertive' ?>" tabindex="-1">
                <span><?= interviewEscape($pageFlash['message']) ?></span>
                <button type="button" class="interview-toast-close" id="dismissInterviewToast" aria-label="Dismiss message">
                    <span class="material-symbols-outlined" aria-hidden="true">close</span>
                </button>
            </div>
        <?php endif; ?>


        <!-- =====================================================
             SUMMARY CARDS
        ====================================================== -->

        <section class="interview-summary-grid">

            <!-- TODAY -->
            <article class="interview-summary-card today-card">
                <span class="summary-label">Today's Schedule</span>
                <strong class="summary-number"><?= (int) $todayCount ?></strong>
                <p class="summary-note">
                    <span class="<?= $scheduleDifference >= 0 ? 'summary-positive' : 'summary-negative' ?>"><?= $scheduleDifference >= 0 ? "+" . (int) $scheduleDifference : (int) $scheduleDifference ?></span> from yesterday
                </p>
            </article>

            <!-- TOTAL INTERVIEWING -->
            <article class="interview-summary-card interviewing-card">
                <span class="summary-label">Total Interviewing</span>
                <strong class="summary-number" id="totalInterviewingCount"><?= (int) $counts['Interviewing'] ?></strong>
                <p class="summary-note">
                    <span class="summary-warning">Active</span> in pipeline
                </p>
            </article>

            <!-- HIRED -->
            <article class="interview-summary-card hired-card">
                <span class="summary-label">Hired</span>
                <strong class="summary-number" id="hiredInterviewCount"><?= (int) $counts['Hired'] ?></strong>
                <p class="summary-note">
                    <span class="summary-positive">Selected</span> offered
                </p>
            </article>

            <!-- REJECTED / DISQUALIFIED -->
            <article class="interview-summary-card rejected-card">
                <span class="summary-label">Rejected</span>
                <strong class="summary-number" id="rejectedInterviewCount"><?= (int) $counts['Disqualified'] ?></strong>
                <p class="summary-note">
                    <span class="summary-negative">Disqualified</span> candidates
                </p>
            </article>

        </section>


        <!-- =====================================================
             STANDALONE SEARCH & FILTER TOOLBAR (MATCHING INTERNSHIPS)
        ====================================================== -->
        <section class="interviews-toolbar">
            <div class="interviews-search">
                <span class="material-symbols-outlined">search</span>
                <input
                    type="text"
                    id="interviewSearchInput"
                    placeholder="Search interviews..."
                    autocomplete="off">
            </div>

            <div class="interviews-filters">
                <select id="interviewStatusFilter" aria-label="Filter by Status">
                    <option value="all">All Status</option>
                    <option value="Interviewing">Interviewing</option>
                    <option value="Hired">Hired</option>
                    <option value="Disqualified">Disqualified</option>
                </select>
                <select id="interviewTypeFilter" aria-label="Filter by Interview Mode">
                    <option value="all">All Modes</option>
                    <option value="video">Online / Video</option>
                    <option value="in-person">In-Person</option>
                </select>
                <button type="button" class="interviews-reset-btn" id="resetInterviewToolbarBtn" title="Reset filters">
                    <span class="material-symbols-outlined" aria-hidden="true">restart_alt</span>
                    <span>Reset</span>
                </button>
            </div>
        </section>

        <!-- =====================================================
             UPCOMING INTERVIEWS (SEPARATE TABLE CARD)
        ====================================================== -->
        <section class="interviews-table-card">
            <div class="interviews-table-heading">
                <h2>Upcoming Interviews</h2>
                <p>Manage all candidate interviews scheduled by your company.</p>
            </div>


            <div class="interviews-table-wrapper">

                <table class="interviews-table">

                    <thead>

                        <tr>
                            <th>STUDENT</th>
                            <th>INTERNSHIP</th>
                            <th>DATE &amp; TIME</th>
                            <th>STATUS</th>
                            <th>ACTIONS</th>
                        </tr>

                    </thead>

                    <tbody>
<?php if ($interviewLoadError): ?>
    <tr><td colspan="5" class="empty-results-cell"><div class="empty-results-content"><span class="material-symbols-outlined">error</span><p>Interview records could not be loaded. Please try again later.</p></div></td></tr>
<?php elseif (!$interviews): ?>
    <tr><td colspan="5" class="empty-results-cell"><div class="empty-results-content"><span class="material-symbols-outlined">event_busy</span><p>No interviews have been scheduled yet.</p></div></td></tr>
<?php else: ?>
    <?php foreach ($interviews as $index => $interview):
        $student = $interview['student_name'] ?? 'Candidate';
        $course = $interview['student_degree'] ?? '';
        $internship = $interview['internship_title'] ?? 'Internship';
        $team = $interview['student_university'] ?? '';
        $dateValue = $interview['interview_date'] ?? '';
        $dateLabel = $dateValue ? date('M j, Y', strtotime($dateValue)) : 'Date not set';
        $timeLabel = $interview['interview_time'] ?? 'Time not set';
        $statusLabel = $interview['display_status'];
        $nameParts = preg_split('/\s+/u', trim($student), -1, PREG_SPLIT_NO_EMPTY);
        if (!$nameParts) $nameParts = preg_split('/\s+/', trim($student), -1, PREG_SPLIT_NO_EMPTY);
        $initials = '';
        foreach (array_slice($nameParts, 0, 2) as $namePart) {
            $initials .= function_exists('mb_substr') ? mb_substr($namePart, 0, 1, 'UTF-8') : substr($namePart, 0, 1);
        }
        $initials = function_exists('mb_strtoupper') ? mb_strtoupper($initials, 'UTF-8') : strtoupper($initials);
        $avatarClass = ['avatar-one', 'avatar-two', 'avatar-three'][$index % 3];
        $badgeClass = strtolower($statusLabel);
    ?>
    <tr class="interview-row"
        data-interview-id="<?= (int) $interview['interview_id'] ?>"
        data-student="<?= interviewEscape($student) ?>"
        data-course="<?= interviewEscape($course) ?>"
        data-university="<?= interviewEscape($team) ?>"
        data-internship="<?= interviewEscape($internship) ?>"
        data-team="<?= interviewEscape($team) ?>"
        data-date="<?= interviewEscape($dateLabel) ?>"
        data-date-iso="<?= interviewEscape($dateValue) ?>"
        data-time="<?= interviewEscape($timeLabel) ?>"
        data-status="<?= interviewEscape($statusLabel) ?>"
        data-type="<?= interviewEscape($interview['interview_type'] ?? '') ?>"
        data-link="<?= interviewEscape($interview['interview_link'] ?? '') ?>"
        data-notes="<?= interviewEscape($interview['interview_notes'] ?? '') ?>"
        data-hire-start-date="<?= interviewEscape($interview['hire_start_date'] ?? '') ?>"
        data-hire-stipend="<?= interviewEscape($interview['hire_stipend'] ?? '') ?>"
        data-hire-note="<?= interviewEscape($interview['hire_note'] ?? '') ?>"
        data-disqualification-reason="<?= interviewEscape($interview['disqualification_reason'] ?? '') ?>"
        data-disqualification-category="<?= interviewEscape($interview['disqualification_category'] ?? '') ?>"
        data-disqualification-feedback="<?= interviewEscape($interview['disqualification_feedback'] ?? '') ?>">
        <td><div class="student-info"><div class="student-avatar <?= $avatarClass ?>"><?= interviewEscape($initials) ?></div><div><strong><?= interviewEscape($student) ?></strong><small><?= interviewEscape($course ?: 'Student') ?></small></div></div></td>
        <td><div class="internship-info"><strong><?= interviewEscape($internship) ?></strong><small><?= interviewEscape($team ?: '—') ?></small></div></td>
        <td><div class="date-info"><strong><?= interviewEscape($dateLabel) ?></strong><small><span class="material-symbols-outlined">schedule</span><?= interviewEscape($timeLabel) ?></small></div></td>
        <td><span class="interview-status <?= interviewEscape($badgeClass) ?>"><?= interviewEscape($statusLabel) ?></span></td>
        <td><div class="interview-actions"><button type="button" class="interview-action-btn view-interview-btn" title="View Interview" aria-label="View interview"><span class="material-symbols-outlined">visibility</span></button></div></td>
    </tr>
    <?php endforeach; ?>
<?php endif; ?>
<tr id="noInterviewResultsRow" hidden><td colspan="5" class="empty-results-cell"><div class="empty-results-content"><span class="material-symbols-outlined">search_off</span><p>No interviews match your search or filters.</p><button type="button" class="reset-filter-btn" id="resetInterviewFiltersBtn"><span class="material-symbols-outlined">restart_alt</span>Reset filters</button></div></td></tr>
</tbody>

                </table>

            </div>


            <!-- =================================================
                 PAGINATION
            ================================================== -->

            <div class="interviews-pagination">

                <p id="interviewsCountText">
                    Showing <span id="visibleInterviewCount"><?= min($pageSize, $interviewTotal) ?></span> of <span id="totalInterviewCount"><?= $interviewTotal ?></span> interviews
                </p>

                <div>

                    <button
                        type="button"
                        class="pagination-btn"
                        id="previousInterviewPage">
                        Previous
                    </button>

                    <button
                        type="button"
                        class="pagination-btn"
                        id="nextInterviewPage">
                        Next
                    </button>

                </div>

            </div>

        </section>

    </div>

</main>



<!-- =========================================================
     SCHEDULE INTERVIEW MODAL
========================================================= -->

<div class="interview-modal-overlay" id="scheduleInterviewModal">

    <div class="interview-modal">

        <div class="interview-modal-header">

            <div>

                <span class="modal-label">
                    INTERVIEW MANAGEMENT
                </span>

                <h2>
                    Schedule Interview
                </h2>

                <p>
                    Add a new interview to your recruitment schedule.
                </p>

            </div>

            <button
                type="button"
                class="modal-close-btn"
                data-close-modal>

                <span class="material-symbols-outlined">
                    close
                </span>

            </button>

        </div>


        <form id="scheduleInterviewForm">

            <div class="modal-form-grid">

                <div class="form-group full-width">

                    <label for="scheduleCandidate">
                        Candidate
                    </label>

                    <input type="text" id="scheduleCandidate" readonly>

                </div>

                <div class="form-group full-width">

                    <label for="scheduleInternship">
                        Internship
                    </label>

                    <input type="text" id="scheduleInternship" readonly>

                </div>


                <div class="form-group">

                    <label for="scheduleDate">
                        Date
                    </label>

                    <input
                        type="date"
                        id="scheduleDate"
                        required>

                </div>


                <div class="form-group">

                    <label for="scheduleTime">
                        Time
                    </label>

                    <input
                        type="time"
                        id="scheduleTime"
                        required>

                </div>


                <div class="form-group full-width">

                    <label for="scheduleType">
                        Interview Type
                    </label>

                    <select id="scheduleType">

                        <option>
                            Video Interview
                        </option>

                        <option>
                            In-Person Interview
                        </option>

                        <option>
                            Phone Interview
                        </option>

                    </select>

                </div>


                <div class="form-group full-width">

                    <label for="scheduleNotes">
                        Notes
                    </label>

                    <textarea
                        id="scheduleNotes"
                        rows="4"
                        placeholder="Add interview notes..."></textarea>

                </div>

            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="modal-cancel-btn"
                    data-close-modal>

                    Cancel

                </button>

                <button
                    type="submit"
                    class="modal-primary-btn">

                    Schedule Interview

                </button>

            </div>

        </form>

    </div>

</div>



<!-- =========================================================
     VIEW INTERVIEW MODAL
========================================================= -->

<div class="interview-modal-overlay" id="viewInterviewModal">

    <div class="interview-modal small-modal">

        <div class="interview-modal-header">

            <div>

                <span class="modal-label">
                    INTERVIEW DETAILS
                </span>

                <h2 id="viewStudentName">
                    Candidate
                </h2>

            </div>

            <button
                type="button"
                class="modal-close-btn"
                data-close-modal>

                <span class="material-symbols-outlined">
                    close
                </span>

            </button>

        </div>


        <div class="interview-details">

            <div class="detail-item">

                <span>
                    Internship
                </span>

                <strong id="viewInternship">
                    -
                </strong>

            </div>


            <div class="detail-item">

                <span>
                    Degree
                </span>

                <strong id="viewDegree">
                    -
                </strong>

            </div>

            <div class="detail-item"><span>University</span><strong id="viewUniversity">-</strong></div>


            <div class="detail-item">

                <span>
                    Date
                </span>

                <strong id="viewDate">
                    -
                </strong>

            </div>


            <div class="detail-item">

                <span>
                    Time
                </span>

                <strong id="viewTime">
                    -
                </strong>

            </div>

            <div class="detail-item"><span>Interview Type</span><strong id="viewInterviewType">-</strong></div>
            <div class="detail-item"><span>Meeting Link / Location</span><strong id="viewInterviewLink">-</strong></div>
            <div class="detail-item"><span>Notes</span><strong id="viewInterviewNotes">-</strong></div>
            <div class="detail-item" id="viewOfferDetails" hidden><span>Offer</span><strong id="viewOfferText">-</strong></div>


            <div class="detail-item">

                <span>
                    Status
                </span>

                <strong id="viewStatus">
                    -
                </strong>

            </div>

            <div class="detail-item" id="viewDisqualificationReasonItem" hidden>
                <span>Rejection Feedback</span>
                <strong id="viewDisqualificationReason">-</strong>
            </div>

        </div>


        <div class="modal-footer">

            <button
                type="button"
                class="modal-primary-btn"
                data-close-modal>

                Close

            </button>

        </div>

    </div>

</div>



<!-- =========================================================
     EDIT INTERVIEW MODAL
========================================================= -->

<div class="interview-modal-overlay" id="editInterviewModal">

    <div class="interview-modal">

        <div class="interview-modal-header">

            <div>

                <span class="modal-label">
                    INTERVIEW MANAGEMENT
                </span>

                <h2>
                    Edit Interview
                </h2>

                <p>
                    Update the selected interview details.
                </p>

            </div>

            <button
                type="button"
                class="modal-close-btn"
                data-close-modal>

                <span class="material-symbols-outlined">
                    close
                </span>

            </button>

        </div>


        <form id="editInterviewForm" method="post">
            <input type="hidden" name="interview_action" value="reschedule">
            <input type="hidden" name="interview_id" id="rescheduleInterviewId" value="">
            <input type="hidden" name="csrf_token" value="<?= interviewEscape($csrfToken) ?>">

            <div class="modal-form-grid">

                <div class="form-group full-width">

                    <label for="editCandidate">
                        Candidate
                    </label>

                    <input
                        type="text"
                        id="editCandidate"
                        readonly>

                </div>


                <div class="form-group full-width">

                    <label for="editInternship">
                        Internship
                    </label>

                    <input
                        type="text"
                        id="editInternship"
                        readonly>

                </div>


                <div class="form-group">

                    <label for="editDate">
                        Date
                    </label>

                    <input
                        type="date"
                        name="interview_date"
                        id="editDate"
                        required>

                </div>


                <div class="form-group">

                    <label for="editTime">
                        Time
                    </label>

                    <input
                        type="text"
                        name="interview_time"
                        id="editTime"
                        maxlength="50"
                        placeholder="10:30 AM - 11:30 AM"
                        required>

                </div>


                <div class="form-group full-width">

                    <label for="editType">Interview Type</label>
                    <select id="editType" name="interview_type" required>
                        <?php foreach ($interviewTypes as $type): ?>
                            <option value="<?= interviewEscape($type) ?>"><?= interviewEscape($type) ?></option>
                        <?php endforeach; ?>
                    </select>

                </div>

                <div class="form-group full-width"><label for="editLink">Meeting Link / Location</label><input type="text" id="editLink" name="interview_link" maxlength="255" required></div>
                <div class="form-group full-width"><label for="editNotes">Notes</label><textarea id="editNotes" name="interview_notes" rows="4" maxlength="5000"></textarea></div>

            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="modal-cancel-btn"
                    data-close-modal>

                    Cancel

                </button>

                <button
                    type="submit"
                    class="modal-primary-btn">

                    Save Changes

                </button>

            </div>

        </form>

    </div>

</div>

<div class="interview-modal-overlay" id="interviewDecisionModal">
    <div class="interview-modal" style="max-width: 540px;">
        <div class="interview-modal-header">
            <div>
                <span class="modal-label" style="color: #16854a;">INTERVIEW OUTCOME DECISION</span>
                <h2 id="decisionModalCandidate">Candidate Decision</h2>
                <p id="decisionModalInternship">Record the final interview result for this candidate.</p>
            </div>
            <button type="button" class="modal-close-btn" data-close-modal aria-label="Close">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <form id="interviewDecisionForm" method="post">
            <input type="hidden" name="interview_action" value="decision">
            <input type="hidden" name="interview_id" id="decisionInterviewId" value="">
            <input type="hidden" name="csrf_token" value="<?= interviewEscape($csrfToken) ?>">
            <div style="padding: 20px 24px; display: flex; flex-direction: column; gap: 16px;">
                <!-- DECISION SELECTION CARDS -->
                <div>
                    <label style="font-size: 12px; font-weight: 700; color: #213a55; display: block; margin-bottom: 8px;">
                        Select Interview Result <span style="color: #e53e3e;">*</span>
                    </label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <!-- HIRE CARD -->
                        <label class="decision-choice-card active" id="cardHireChoice" style="border: 2px solid #16854a; background: #f0fdf4; border-radius: 10px; padding: 12px; cursor: pointer; display: flex; align-items: center; gap: 10px; transition: all 0.2s ease;">
                            <input type="radio" name="decision_choice" value="Hired" id="choiceHired" checked style="accent-color: #16854a; width: 16px; height: 16px;">
                            <div style="display: flex; flex-direction: column;">
                                <strong style="color: #15803d; font-size: 13.5px; display: flex; align-items: center; gap: 4px;">
                                    <span class="material-symbols-outlined" style="font-size: 18px;">how_to_reg</span> Hire
                                </strong>
                                <small style="color: #475569; font-size: 11px;">Offer role to student</small>
                            </div>
                        </label>

                        <!-- DISQUALIFY CARD -->
                        <label class="decision-choice-card" id="cardDisqualifyChoice" style="border: 2px solid #e2e8f0; background: #ffffff; border-radius: 10px; padding: 12px; cursor: pointer; display: flex; align-items: center; gap: 10px; transition: all 0.2s ease;">
                            <input type="radio" name="decision_choice" value="Disqualified" id="choiceDisqualified" style="accent-color: #dc2626; width: 16px; height: 16px;">
                            <div style="display: flex; flex-direction: column;">
                                <strong style="color: #dc2626; font-size: 13.5px; display: flex; align-items: center; gap: 4px;">
                                    <span class="material-symbols-outlined" style="font-size: 18px;">person_off</span> Disqualify
                                </strong>
                                <small style="color: #64748b; font-size: 11px;">Candidate not selected</small>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- HIRE SECTION -->
                <div id="hireFieldsSection" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px; display: flex; flex-direction: column; gap: 12px;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <div class="form-group">
                            <label for="hireStartDate" style="color: #213a55; font-size: 12px; font-weight: 700;">Proposed Start Date</label>
                            <input type="date" id="hireStartDate" name="hire_start_date" min="<?= date('Y-m-d') ?>" required style="border: 1px solid #d4dbe5; border-radius: 7px; padding: 8px 10px; font-size: 13px;">
                        </div>
                        <div class="form-group">
                            <label for="hireStipend" style="color: #213a55; font-size: 12px; font-weight: 700;">Monthly Allowance / Stipend (Optional)</label>
                            <input type="text" id="hireStipend" name="hire_stipend" maxlength="100" placeholder="e.g. LKR 45,000" style="border: 1px solid #d4dbe5; border-radius: 7px; padding: 8px 10px; font-size: 13px;">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="hireNote" style="color: #213a55; font-size: 12px; font-weight: 700;">Offer Instructions / Welcome Note (Optional)</label>
                        <textarea id="hireNote" name="hire_note" rows="2" maxlength="5000" placeholder="e.g. Congratulations! Please submit your university clearance documents..." style="border: 1px solid #d4dbe5; border-radius: 7px; padding: 8px 10px; font-size: 13px;"></textarea>
                    </div>
                </div>

                <!-- DISQUALIFY SECTION -->
                <div id="disqualifyFieldsSection" hidden style="display: none; background: #fff5f5; border: 1px solid #fed7d7; border-radius: 10px; padding: 14px; flex-direction: column; gap: 12px;">
                    <div class="form-group">
                        <label for="disqualificationCategory" style="color: #9b2c2c; font-size: 12px; font-weight: 700;">
                            Primary Reason <span style="color: #e53e3e;">*</span>
                        </label>
                        <select id="disqualificationCategory" name="disqualification_category" style="border: 1px solid #feb2b2; border-radius: 7px; padding: 8px 10px; font-size: 13px;">
                            <option value="">Select a reason</option>
                            <?php foreach ($disqualificationCategories as $category): ?>
                                <option value="<?= interviewEscape($category) ?>"><?= interviewEscape($category) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="disqualificationFeedback" style="color: #9b2c2c; font-size: 12px; font-weight: 700;">
                            Detailed Disqualification Reason <span style="color: #e53e3e;">* (Mandatory)</span>
                        </label>
                        <textarea id="disqualificationFeedback" name="disqualification_feedback" rows="3" maxlength="2000" placeholder="Provide the exact reason why candidate was disqualified..." style="border: 1px solid #feb2b2; border-radius: 7px; padding: 8px 10px; font-size: 13px;"></textarea>
                        <small style="color: #c53030; font-size: 11px;">A specific justification must be documented when disqualifying.</small>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="modal-cancel-btn" data-close-modal>Cancel</button>
                <button type="submit" class="modal-primary-btn" id="btnSubmitDecision" style="background: #16854a; border-color: #16854a; color: #ffffff; display: inline-flex; align-items: center; gap: 6px;">
                    <span class="material-symbols-outlined" style="font-size: 17px;">check_circle</span>
                    <span id="decisionSubmitText">Confirm Hire</span>
                </button>
            </div>
        </form>
    </div>
</div>

<div class="interview-modal-overlay" id="reopenInterviewModal" role="presentation">
    <section class="interview-modal small-modal reopen-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="reopenInterviewTitle" aria-describedby="reopenInterviewExplanation" tabindex="-1">
        <div class="interview-modal-header">
            <div>
                <span class="modal-label">INTERVIEW MANAGEMENT</span>
                <h2 id="reopenInterviewTitle">Reopen Interview?</h2>
                <p>Confirm that you want to undo this candidate's decision.</p>
            </div>
            <button type="button" class="modal-close-btn" data-close-modal aria-label="Close reopen confirmation">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </div>
        <div class="reopen-confirm-content">
            <div class="reopen-confirm-icon" aria-hidden="true"><span class="material-symbols-outlined">restart_alt</span></div>
            <p class="reopen-candidate-line">Candidate: <strong id="reopenCandidateName">Candidate</strong></p>
            <div class="reopen-status-change">
                <span id="reopenCurrentStatus">Hired</span>
                <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                <strong>Interviewing</strong>
            </div>
            <p id="reopenInterviewExplanation">Reopening restores the active interview actions so you can reschedule the interview or record a new decision. The student will be notified.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="modal-cancel-btn" data-close-modal id="cancelReopenInterviewBtn">Cancel</button>
            <button type="button" class="modal-primary-btn" id="confirmReopenInterviewBtn">
                <span class="material-symbols-outlined" aria-hidden="true">restart_alt</span>
                <span>Reopen Interview</span>
            </button>
        </div>
    </section>
</div>

<script src="../../Assets/JS/Company/interviews.js?v=<?php echo time(); ?>"></script>

<?php
include "../../Includes/actor_layout/actor_footer.php";
?>
