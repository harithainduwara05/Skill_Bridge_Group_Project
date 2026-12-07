<?php
include "../../Config/db.php";
include "../../Session/Session.php";
require_once "../../Backend/Company/CompanyBackend.php";
require_role('company');
$user = current_user();
$companyEmail = $user['email'] ?? $user['Email'] ?? '';
$companyManager = new CompanyManager($conn);
$company = $companyManager->getDashboardCompanyProfile($companyEmail);

if (!$company) {
    die('Company profile not found.');
}

$companyName = $company['Name'];
$dashboardCounts = $companyManager->getDashboardCounts($companyEmail, $companyName);
$recentApplications = $companyManager->getRecentApplications($companyEmail, $companyName, 4);
$recentInternships = $companyManager->getRecentInternships($companyEmail, $companyName, 6);
$upcomingInterviews = $companyManager->getUpcomingDashboardInterviews($companyEmail, $companyName, 4);

function companyDashboardApplicationStatus(array $application)
{
    $status = strtolower(trim((string) ($application['status'] ?? '')));
    if (in_array($status, ['disqualified', 'rejected'], true)) return 'Disqualified';
    $hireDate = trim((string) ($application['hire_start_date'] ?? ''));
    $hireDateObject = $hireDate !== '' ? DateTime::createFromFormat('!Y-m-d', $hireDate) : false;
    $hireDateErrors = DateTime::getLastErrors();
    $validHireDate = $hireDateObject && (!$hireDateErrors || (!$hireDateErrors['warning_count'] && !$hireDateErrors['error_count'])) && $hireDateObject->format('Y-m-d') === $hireDate;
    if ($validHireDate || in_array($status, ['hired', 'selected'], true)) return 'Hired';
    $interviewDate = trim((string) ($application['interview_date'] ?? ''));
    $interviewDateObject = $interviewDate !== '' ? DateTime::createFromFormat('!Y-m-d', $interviewDate) : false;
    $interviewDateErrors = DateTime::getLastErrors();
    $validInterviewDate = $interviewDateObject && (!$interviewDateErrors || (!$interviewDateErrors['warning_count'] && !$interviewDateErrors['error_count'])) && $interviewDateObject->format('Y-m-d') === $interviewDate;
    $hasValidInterview = !empty($application['interview_id']) && $validInterviewDate
        && trim((string) ($application['interview_time'] ?? '')) !== ''
        && trim((string) ($application['interview_type'] ?? '')) !== '';
    if ($hasValidInterview && in_array($status, ['accepted', 'shortlisted', 'interviewing', 'interview scheduled'], true)) return 'Interviewing';
    return 'Applied';
}

function companyDashboardInternshipStatus(array $internship)
{
    $deadlineValue = $internship['deadline_date'] ?? $internship['deadline'] ?? '';
    $deadline = $deadlineValue !== '' ? strtotime($deadlineValue) : false;
    $deadlineExpired = $deadline !== false && $deadline < strtotime('today');
    $companyStatus = strtolower(trim((string) ($internship['stored_status'] ?? $internship['company_status'] ?? '')));
    $moderationStatus = strtolower(trim((string) ($internship['moderation_status'] ?? '')));

    if (in_array($moderationStatus, ['suspended', 'terminated'], true)) {
        $status = ucfirst($moderationStatus);
    } elseif ($moderationStatus === 'active' && in_array($companyStatus, ['suspended', 'terminated'], true)) {
        $status = $deadlineExpired ? 'Expired' : 'Active';
    } elseif ($companyStatus === 'active') {
        $status = $deadlineExpired ? 'Expired' : 'Active';
    } elseif (in_array($companyStatus, ['closed', 'suspended', 'terminated'], true)) {
        $status = ucfirst($companyStatus);
    } elseif ($deadline !== false) {
        $status = $deadlineExpired ? 'Expired' : 'Active';
    } else {
        $status = 'Closed';
    }

    return $status === 'Terminated' ? 'Revoked' : $status;
}

foreach ($recentApplications as &$application) $application['display_status'] = companyDashboardApplicationStatus($application);
unset($application);
foreach ($recentInternships as &$internship) $internship['display_status'] = companyDashboardInternshipStatus($internship);
unset($internship);

$company_display_name = trim((string) $company['Name']);
$companyLogo = basename((string) ($company['profile_img'] ?? ''));
$companyLogoPath = __DIR__ . '/../../Assets/Images/Company/' . $companyLogo;
$companyLogoExists = $companyLogo !== '' && is_file($companyLogoPath);
$companyLogoUrl = $companyLogoExists ? '../../Assets/Images/Company/' . rawurlencode($companyLogo) : '';

// Company dashboard styles are isolated from the student and organization dashboards.
$extra_css = '<link rel="stylesheet" href="../../Assets/CSS/Company/dashboard.css?v=' . filemtime(__DIR__ . '/../../Assets/CSS/Company/dashboard.css') . '">';
include "../../Includes/actor_sidebar/company_sidebar.php";
include "../../Includes/actor_layout/actor_header.php";
?>

<style>
    body.company-boost-modal-open { overflow: hidden; }
    .company-boost-modal[hidden] { display: none; }
    .company-boost-modal { position: fixed; z-index: 1300; inset: 0; display: flex; align-items: center; justify-content: center; padding: 24px; }
    .company-boost-modal__backdrop { position: absolute; inset: 0; background: rgba(15, 30, 55, 0.52); backdrop-filter: blur(4px); }
    .company-boost-modal__panel { position: relative; z-index: 1; width: min(430px, 100%); padding: 32px; text-align: center; background: #ffffff; border: 1px solid #dfe6f0; border-radius: 16px; box-shadow: 0 24px 60px rgba(10, 31, 60, 0.25); }
    .company-boost-modal__close { position: absolute; top: 16px; right: 16px; width: 34px; height: 34px; padding: 0; border: 1px solid #dfe5ed; border-radius: 8px; background: #ffffff; color: #526176; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; }
    .company-boost-modal__close:hover { background: #f4f7fb; color: #18345f; }
    .company-boost-modal__icon { width: 56px; height: 56px; margin: 0 auto 18px; border-radius: 50%; background: #fff3df; color: #c77c23; display: flex; align-items: center; justify-content: center; }
    .company-boost-modal__icon .material-symbols-outlined { font-size: 28px; }
    .company-boost-modal h2 { margin: 0; color: #102d58; font-size: 22px; font-weight: 800; }
    .company-boost-modal p { margin: 10px 0 24px; color: #6b7280; font-size: 14px; line-height: 1.55; }
    .company-boost-modal__button { width: 100%; min-height: 46px; border: 1px solid #244274; border-radius: 8px; background: #244274; color: #ffffff; font-family: "Inter", sans-serif; font-size: 13px; font-weight: 700; cursor: pointer; }
    .company-boost-modal__button:hover { background: #18345f; }
    @media (max-width: 560px) { .company-boost-modal { padding: 18px; } .company-boost-modal__panel { padding: 30px 20px 22px; } }
</style>

<main class="content">
    <div class="company-dashboard-container">
        <div class="company-dashboard-header">
            <div class="company-welcome-text">
                <h1>Welcome back, <?php echo htmlspecialchars($company_display_name); ?></h1>
                <p>Here is an overview of your recruitment momentum today.</p>
            </div>

            <div class="company-badge-card">
                <div class="company-logo-badge">
                    <?php if ($companyLogoExists): ?>
                        <img src="<?= htmlspecialchars($companyLogoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($company_display_name, ENT_QUOTES, 'UTF-8') ?> logo" style="width:100%;height:100%;border-radius:12px;object-fit:cover;">
                    <?php else: ?>
                        <span class="material-symbols-outlined">corporate_fare</span>
                    <?php endif; ?>
                </div>
                <div class="company-badge-info">
                    <div class="company-badge-name">
                        <h3><?php echo htmlspecialchars($company_display_name); ?></h3>
                        <?php if (strtolower(trim((string) ($company['Status'] ?? ''))) === 'verified'): ?><span class="verified-icon material-symbols-outlined" title="Verified employer">verified</span><?php endif; ?>
                    </div>
                    <div class="company-badge-meta">
                        <?php if (!empty($company['location'])): ?><span class="meta-tag"><span class="material-symbols-outlined">location_on</span><?= htmlspecialchars($company['location']) ?></span><?php endif; ?>
                        <?php if (!empty($company['companytype'])): ?><span class="meta-tag"><span class="material-symbols-outlined">business</span><?= htmlspecialchars($company['companytype']) ?></span><?php endif; ?>
                        <?php if (!empty($company['website'])): ?><span class="meta-tag"><span class="material-symbols-outlined">language</span><?= htmlspecialchars($company['website']) ?></span><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="company-stats-grid">
            <!-- Active Internships -->
            <div class="company-stat-card accent-navy">
                <div class="stat-top-row">
                    <div class="stat-icon-box navy">
                        <span class="material-symbols-outlined">work</span>
                    </div>
                    <span class="stat-meta-text">Currently open</span>
                </div>
                <div class="stat-label">Active Internships</div>
                <div class="stat-value"><?= $dashboardCounts['active_internships'] ?></div>
            </div>

            <!--Total Applications -->
            <div class="company-stat-card accent-amber">
                <div class="stat-top-row">
                    <div class="stat-icon-box amber">
                        <span class="material-symbols-outlined">description</span>
                    </div>
                    <span class="stat-meta-text">Across all internships</span>
                </div>
                <div class="stat-label">Total Applications</div>
                <div class="stat-value"><?= $dashboardCounts['total_applications'] ?></div>
            </div>

            <div class="company-stat-card accent-blue">
                <div class="stat-top-row">
                    <div class="stat-icon-box blue">
                        <span class="material-symbols-outlined">how_to_reg</span>
                    </div>
                    <span class="stat-meta-text">Active interview records</span>
                </div>
                <div class="stat-label">Interviewing Candidates</div>
                <div class="stat-value"><?= $dashboardCounts['interviewing_candidates'] ?></div>
            </div>

            <!--Interviews -->
            <div class="company-stat-card accent-brown">
                <div class="stat-top-row">
                    <div class="stat-icon-box brown">
                        <span class="material-symbols-outlined">calendar_today</span>
                    </div>
                    <span class="stat-meta-text">Final hiring decisions</span>
                </div>
                <div class="stat-label">Hired Candidates</div>
                <div class="stat-value"><?= $dashboardCounts['hired_candidates'] ?></div>
            </div>
        </div>

        <div class="company-dashboard-body">

            <!--LEFT COLUMN-->
            <div class="company-main-col">

                <!-- Recent Applications Card -->
                <div class="company-card applications-card">
                    <div class="company-card-header">
                        <h2>Recent Applications</h2>
                        <a href="applications.php" class="view-all-link">View All</a>
                    </div>
                    <div class="table-responsive">
                        <table class="company-table">
                            <colgroup>
                                <col class="candidate-column">
                                <col class="university-column">
                                <col class="position-column">
                                <col class="applied-date-column">
                                <col class="status-column">
                            </colgroup>
                            <thead>
                                <tr>
                                    <th>Candidate</th>
                                    <th>University</th>
                                    <th>Position</th>
                                    <th>Applied Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!$recentApplications): ?>
                                    <tr><td colspan="5" class="dashboard-empty-row">No applications have been submitted to your internships yet.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($recentApplications as $application): ?>
                                    <?php
                                        $candidateName = trim($application['student_name'] ?? 'Candidate');
                                        $nameParts = preg_split('/\s+/', $candidateName, -1, PREG_SPLIT_NO_EMPTY);
                                        $firstInitial = function_exists('mb_substr') ? mb_substr($nameParts[0] ?? 'C', 0, 1, 'UTF-8') : substr($nameParts[0] ?? 'C', 0, 1);
                                        $lastInitial = function_exists('mb_substr') ? mb_substr($nameParts[count($nameParts) - 1] ?? '', 0, 1, 'UTF-8') : substr($nameParts[count($nameParts) - 1] ?? '', 0, 1);
                                        $initials = strtoupper($firstInitial . $lastInitial);
                                        $statusClass = strtolower($application['display_status']);
                                        $profileImage = basename($application['profile_image'] ?? '');
                                        $profileImagePath = __DIR__ . '/../../Assets/Images/Student/' . $profileImage;
                                    ?>
                                    <tr>
                                        <td><div class="candidate-cell"><?php if ($profileImage !== '' && is_file($profileImagePath)): ?><img class="candidate-avatar" src="../../Assets/Images/Student/<?= rawurlencode($profileImage) ?>" alt="<?= htmlspecialchars($candidateName, ENT_QUOTES, 'UTF-8') ?>"><?php else: ?><div class="candidate-avatar-placeholder"><?= htmlspecialchars($initials) ?></div><?php endif; ?><a class="candidate-name" href="candidates.php?application_id=<?= (int) $application['application_id'] ?>"><?= htmlspecialchars($candidateName) ?></a></div></td>
                                        <td class="univ-cell"><?= htmlspecialchars($application['University'] ?? '-') ?></td>
                                        <td class="position-cell"><?= htmlspecialchars($application['title'] ?? '-') ?></td>
                                        <td><?= !empty($application['applied_date']) ? htmlspecialchars(date('M j, Y', strtotime($application['applied_date']))) : '—' ?></td>
                                        <td><span class="status-pill status-<?= htmlspecialchars($statusClass) ?>"><?= htmlspecialchars($application['display_status']) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            <!-- RIGHT COLUMN-->
            <div class="company-side-col">

                <!-- Upcoming Interviews Card -->
                <div class="company-card upcoming-interviews-card">
                    <div class="company-card-header">
                        <h2>
                            Upcoming Interviews
                            <span class="material-symbols-outlined">calendar_month</span>
                        </h2>
                    </div>

                    <div class="interviews-list">
                        <?php if (!$upcomingInterviews): ?>
                            <div class="dashboard-empty-state"><span class="material-symbols-outlined" aria-hidden="true">event_busy</span><p>No upcoming interviews are scheduled.</p></div>
                        <?php endif; ?>
                        <?php foreach ($upcomingInterviews as $interview): ?>
                            <?php $interviewDate = DateTime::createFromFormat('!Y-m-d', (string) $interview['interview_date']); ?>
                            <a class="interview-item" href="interviews.php" aria-label="Manage interview with <?= htmlspecialchars($interview['student_name'], ENT_QUOTES, 'UTF-8') ?>">
                                <div class="interview-date-box">
                                    <span class="date-day"><?= $interviewDate ? $interviewDate->format('d') : '--' ?></span>
                                    <span class="date-month"><?= $interviewDate ? strtoupper($interviewDate->format('M')) : 'TBA' ?></span>
                                </div>
                                <div class="interview-info">
                                    <h4><?= htmlspecialchars($interview['student_name']) ?></h4>
                                    <div class="interview-time"><?= htmlspecialchars($interview['internship_title']) ?></div>
                                    <div class="interview-time"><?= htmlspecialchars($interview['interview_time']) ?> · <?= htmlspecialchars($interview['interview_type']) ?></div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <a href="interviews.php" class="view-all-schedule-btn">View All Interviews</a>
                </div>

            </div>

        </div>

        <!-- Recent Internships Section -->
        <div class="recent-internships-section">
            <div class="section-header-row">
                <h2>Recent Internships</h2>
                <div class="slider-controls">
                    <button class="slider-btn prev" type="button" aria-label="Previous internships">
                        <span class="material-symbols-outlined">chevron_left</span>
                    </button>
                    <button class="slider-btn next" type="button" aria-label="Next internships">
                        <span class="material-symbols-outlined">chevron_right</span>
                    </button>
                </div>
            </div>

            <div class="internships-grid" id="dashboardInternshipsGrid">
                <?php if (!$recentInternships): ?>
                    <div class="dashboard-empty-state internship-empty-state"><span class="material-symbols-outlined" aria-hidden="true">work_off</span><p>You have not posted any internships yet.</p><a href="internships.php">Manage internships</a></div>
                <?php endif; ?>
                <?php foreach ($recentInternships as $index => $internship): ?>
                    <?php
                        $internshipStatusClass = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $internship['display_status']));
                        $deadlineRaw = trim((string) ($internship['deadline_date'] ?? ''));
                        $deadlineTimestamp = $deadlineRaw !== '' ? strtotime($deadlineRaw) : false;
                        $deadlineLabel = $deadlineTimestamp !== false ? date('M j, Y', $deadlineTimestamp) : 'No deadline set';
                    ?>
                    <a class="internship-card-link" href="internships.php" aria-label="Manage internship <?= htmlspecialchars($internship['title'], ENT_QUOTES, 'UTF-8') ?>">
                        <article class="internship-card">
                            <div class="internship-card-top">
                                <div class="internship-icon-box <?= $index % 2 === 0 ? 'navy' : 'orange' ?>"><span class="material-symbols-outlined" aria-hidden="true"><?= $index % 2 === 0 ? 'work' : 'business_center' ?></span></div>
                                <span class="status-pill internship-status-<?= htmlspecialchars($internshipStatusClass, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($internship['display_status']) ?></span>
                            </div>
                            <div class="internship-card-info">
                                <h3><?= htmlspecialchars($internship['title']) ?></h3>
                                <p><?= htmlspecialchars(trim((string) ($internship['description'] ?? '')) ?: 'No description provided.') ?></p>
                            </div>
                            <div class="internship-card-footer">
                                <span class="internship-meta-item"><span class="material-symbols-outlined" aria-hidden="true">group</span><?= (int) $internship['applicant_count'] ?> applicants</span>
                                <span class="internship-meta-item"><span class="material-symbols-outlined" aria-hidden="true">schedule</span>Deadline <?= htmlspecialchars($deadlineLabel) ?></span>
                            </div>
                        </article>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>


    </div>
</main>

<div class="company-boost-modal" id="boostListingModal" role="dialog" aria-modal="true" aria-labelledby="boostListingModalTitle" aria-hidden="true" hidden>
    <div class="company-boost-modal__backdrop" data-boost-modal-close></div>
    <section class="company-boost-modal__panel" role="document">
        <button type="button" class="company-boost-modal__close" data-boost-modal-close aria-label="Close boost listing information">
            <span class="material-symbols-outlined" aria-hidden="true">close</span>
        </button>
        <div class="company-boost-modal__icon" aria-hidden="true">
            <span class="material-symbols-outlined">campaign</span>
        </div>
        <h2 id="boostListingModalTitle">Boost Listings</h2>
        <p>Boosting listings is not available yet. This feature is being prepared to help your internships reach more candidates.</p>
        <button type="button" class="company-boost-modal__button" data-boost-modal-close>Close</button>
    </section>
</div>

<script>
    (function () {
        const modal = document.getElementById('boostListingModal');
        const openButton = document.getElementById('openBoostListingModal');
        if (!modal || !openButton) return;

        let lastFocusedElement = null;
        function closeModal() {
            modal.hidden = true;
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('company-boost-modal-open');
            if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') lastFocusedElement.focus();
        }
        openButton.addEventListener('click', function () {
            lastFocusedElement = document.activeElement;
            modal.hidden = false;
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('company-boost-modal-open');
            modal.querySelector('.company-boost-modal__button').focus();
        });
        modal.querySelectorAll('[data-boost-modal-close]').forEach(function (closeButton) {
            closeButton.addEventListener('click', closeModal);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !modal.hidden) closeModal();
        });
    })();
</script>

<script src="../../Assets/JS/Company/dashboard.js?v=<?php echo time(); ?>"></script>

<?php include "../../Includes/actor_layout/actor_footer.php"; ?>
