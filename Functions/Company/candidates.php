<?php
require_once '../../Config/db.php';
require_once '../../Session/Session.php';
require_role('company');

$user = current_user();
$companyEmail = $user['email'] ?? $user['Email'] ?? '';
$companyStmt = $conn->prepare('SELECT Name FROM company WHERE Email = ? LIMIT 1');
$companyStmt->bind_param('s', $companyEmail);
$companyStmt->execute();
$company = $companyStmt->get_result()->fetch_assoc();
$applicationId = (int) ($_GET['application_id'] ?? 0);
$candidate = null;

function companyCandidateApplicationStatus(array $candidate)
{
    $status = strtolower(trim((string) ($candidate['application_status'] ?? '')));
    if (in_array($status, ['disqualified', 'rejected'], true)) return 'Disqualified';
    if ((int) ($candidate['hire_decision_count'] ?? 0) > 0 || in_array($status, ['hired', 'selected'], true)) return 'Hired';
    if ((int) ($candidate['active_interview_count'] ?? 0) > 0 && in_array($status, ['accepted', 'shortlisted', 'interviewing', 'interview scheduled'], true)) return 'Interviewing';
    return 'Applied';
}

function companyCandidateResumeFilePath($storedPath)
{
    $relativePath = str_replace('\\', '/', trim((string) $storedPath));
    if ($relativePath === '' || strpos($relativePath, '://') !== false
        || preg_match('/^(?:[A-Za-z]:|\/)/', $relativePath)
        || preg_match('~(?:^|/)\.\.(?:/|$)~', $relativePath)
        || preg_match('/[\x00-\x1F\x7F]/', $relativePath)) {
        return false;
    }

    $extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
    if (!in_array($extension, ['pdf', 'doc', 'docx'], true)) return false;

    $projectRoot = realpath(__DIR__ . '/../../');
    $uploadRoot = realpath(__DIR__ . '/../../Assets/Uploads/internship_resumes');
    if (!$projectRoot || !$uploadRoot) return false;

    $filePath = realpath($projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
    if (!$filePath || !is_file($filePath) || strpos($filePath, $uploadRoot . DIRECTORY_SEPARATOR) !== 0) return false;

    return $filePath;
}

if ($company && $applicationId > 0) {
    $companyColumnCheck = $conn->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internships' AND COLUMN_NAME = 'company_email' LIMIT 1");
    $hasNormalizedCompanySchema = $companyColumnCheck && $companyColumnCheck->num_rows > 0;
    $internshipDeadlineColumns = [];
    $internshipDeadlineColumnResult = $conn->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internships' AND COLUMN_NAME IN ('deadline_date', 'deadline')");
    if ($internshipDeadlineColumnResult) while ($columnRow = $internshipDeadlineColumnResult->fetch_assoc()) $internshipDeadlineColumns[$columnRow['COLUMN_NAME']] = true;
    $internshipDeadlineSelect = isset($internshipDeadlineColumns['deadline_date'])
        ? 'i.deadline_date'
        : (isset($internshipDeadlineColumns['deadline']) ? 'i.deadline' : 'NULL');
    $applicationColumns = [];
    $applicationColumnResult = $conn->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internship_applications'");
    if ($applicationColumnResult) while ($columnRow = $applicationColumnResult->fetch_assoc()) $applicationColumns[$columnRow['COLUMN_NAME']] = true;
    $applicationSelect = function ($column) use (&$applicationColumns) { return isset($applicationColumns[$column]) ? 'ia.' . $column : 'NULL'; };
    $interviewColumns = [];
    $interviewColumnResult = $conn->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internship_interviews'");
    if ($interviewColumnResult) while ($columnRow = $interviewColumnResult->fetch_assoc()) $interviewColumns[$columnRow['COLUMN_NAME']] = true;
    $hasScheduledInterviewColumns = isset($interviewColumns['application_id'], $interviewColumns['interview_id'], $interviewColumns['interview_date'], $interviewColumns['interview_time'], $interviewColumns['interview_type']);
    $activeInterviewSelect = $hasScheduledInterviewColumns
        ? "(SELECT COUNT(*) FROM internship_interviews iv WHERE iv.application_id = ia.application_id AND iv.interview_id IS NOT NULL AND iv.interview_date IS NOT NULL AND CAST(iv.interview_date AS CHAR) <> '0000-00-00' AND TRIM(COALESCE(iv.interview_time, '')) <> '' AND TRIM(COALESCE(iv.interview_type, '')) <> '')"
        : '0';
    $hireDecisionSelect = isset($interviewColumns['application_id'], $interviewColumns['hire_start_date'])
        ? "(SELECT COUNT(*) FROM internship_interviews ih WHERE ih.application_id = ia.application_id AND ih.hire_start_date IS NOT NULL AND CAST(ih.hire_start_date AS CHAR) NOT IN ('', '0000-00-00'))"
        : '0';
    $applicationSql = "SELECT s.Email, s.Name, s.University, s.degree, s.year, s.bio, s.profile_image, s.github, s.linkedin, s.website,
                              ia.status AS application_status, ia.applied_date, {$activeInterviewSelect} AS active_interview_count, {$hireDecisionSelect} AS hire_decision_count,
                              " . $applicationSelect('application_title') . " AS application_title, " . $applicationSelect('cover_note') . " AS cover_note,
                              " . $applicationSelect('relevant_experience') . " AS relevant_experience, " . $applicationSelect('selection_rationale') . " AS selection_rationale,
                              " . $applicationSelect('resume_file') . " AS resume_file, i.title AS internship_title, {$internshipDeadlineSelect} AS internship_deadline
                       FROM internship_applications ia
                       INNER JOIN internships i ON i.id = ia.internship_id
                       INNER JOIN student s ON s.Email = ia.Email";
    if ($hasNormalizedCompanySchema) {
        $applicationSql .= " WHERE ia.application_id = ? AND TRIM(i.company_email) = TRIM(?)";
    } else {
        $applicationSql .= " WHERE ia.application_id = ? AND TRIM(i.company) = TRIM(?)";
    }
    $applicationSql .= " LIMIT 1";
    $applicationStmt = $conn->prepare($applicationSql);
    $candidateApplicationOwner = $hasNormalizedCompanySchema ? $companyEmail : $company['Name'];
    $applicationStmt->bind_param('is', $applicationId, $candidateApplicationOwner);
    $applicationStmt->execute();
    $candidate = $applicationStmt->get_result()->fetch_assoc();
}
$candidateEmail = $candidate ? (string) $candidate['Email'] : '';
if ($candidate) $candidate['display_status'] = companyCandidateApplicationStatus($candidate);
$candidateResumePath = $candidate ? companyCandidateResumeFilePath($candidate['resume_file'] ?? '') : false;

// Applicant file access is available only after the application ownership query succeeds.
if (isset($_GET['download']) && $_GET['download'] === 'resume') {
    if (!$candidate || !$candidateResumePath) {
        http_response_code(404);
        exit('Resume unavailable.');
    }

    $storedPath = trim((string) ($candidate['resume_file'] ?? ''));
    $relativePath = str_replace('\\', '/', $storedPath);
    $extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
    $filePath = $candidateResumePath;
    $mime = 'application/octet-stream';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) { $mime = finfo_file($finfo, $filePath) ?: $mime; finfo_close($finfo); }
    }
    $forceDownload = ($_GET['resume_action'] ?? '') === 'download';
    if ($forceDownload) {
        $downloadName = preg_replace('/[\x00-\x1F\x7F"]/', '_', basename($relativePath));
        $fallbackName = preg_replace('/[^A-Za-z0-9._-]/', '_', $downloadName);
        if ($fallbackName === '') $fallbackName = 'candidate-resume.' . $extension;
        $downloadMime = [
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ][$extension];
        header('Content-Type: ' . $downloadMime);
        header('Content-Disposition: attachment; filename="' . $fallbackName . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, max-age=0');
        readfile($filePath);
        exit;
    }

    $isPdf = $extension === 'pdf' && $mime === 'application/pdf';
    header('Content-Type: ' . ($isPdf ? 'application/pdf' : 'application/octet-stream'));
    header('Content-Disposition: ' . ($isPdf ? 'inline' : 'attachment') . '; filename="candidate-resume.' . $extension . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, max-age=0');
    readfile($filePath);
    exit;
}
if ($candidate && isset($_GET['download']) && $_GET['download'] === 'certificate') {
    $certificateId = (int) ($_GET['certificate_id'] ?? 0);
    $certificateStmt = $conn->prepare('SELECT certificate_file FROM certificates WHERE certificate_id = ? AND Email = ? LIMIT 1');
    $certificateStmt->bind_param('is', $certificateId, $candidateEmail);
    $certificateStmt->execute();
    $certificateRow = $certificateStmt->get_result()->fetch_assoc();
    $storedPath = trim((string) ($certificateRow['certificate_file'] ?? ''));
    $relativePath = str_replace('\\', '/', $storedPath);
    $certificateRoot = realpath(__DIR__ . '/../../Assets/Images/Student/Certificate');
    $filePath = $certificateRoot && $relativePath !== '' && strpos($relativePath, '://') === false && !preg_match('/^(?:[A-Za-z]:|\/)/', $relativePath)
        ? realpath(__DIR__ . '/../../' . ltrim($relativePath, '/')) : false;
    $extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
    if (!$certificateRow || !$certificateRoot || !$filePath || strpos($filePath, $certificateRoot . DIRECTORY_SEPARATOR) !== 0 || !in_array($extension, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true)) {
        http_response_code(404);
        exit('Certificate unavailable.');
    }
    $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
    $mime = $finfo ? finfo_file($finfo, $filePath) : '';
    if ($finfo) finfo_close($finfo);
    $allowedMimes = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    if (!isset($allowedMimes[$extension]) || $mime !== $allowedMimes[$extension]) { http_response_code(404); exit('Certificate unavailable.'); }
    header('Content-Type: ' . $mime);
    header('Content-Disposition: inline; filename="certificate.' . $extension . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, max-age=0');
    readfile($filePath);
    exit;
}

$skills = $projects = $certificates = [];
if ($candidate) {
    $email = $candidateEmail;
    $stmt = $conn->prepare('SELECT skill_name, level FROM skills WHERE Email = ? ORDER BY skill_name');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $skills = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $projectColumns = [];
    $projectColumnResult = $conn->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'projects'");
    if ($projectColumnResult) while ($columnRow = $projectColumnResult->fetch_assoc()) $projectColumns[$columnRow['COLUMN_NAME']] = true;
    $categorySelect = isset($projectColumns['category']) ? 'p.category' : (isset($projectColumns['category_id']) ? '(SELECT pc.category_name FROM project_categories pc WHERE pc.category_id = p.category_id)' : 'NULL');
    $skillTableResult = $conn->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'project_skills' LIMIT 1");
    $techSelect = isset($projectColumns['tech_stack']) ? 'p.tech_stack' : ($skillTableResult && $skillTableResult->num_rows > 0 ? "(SELECT GROUP_CONCAT(ps.skill_name ORDER BY ps.skill_name SEPARATOR ', ') FROM project_skills ps WHERE ps.project_id = p.id)" : 'NULL');
    $stmt = $conn->prepare("SELECT p.title, p.description, {$categorySelect} AS category, {$techSelect} AS tech_stack, sp.role, sp.progress, sp.status FROM student_projects sp INNER JOIN projects p ON p.id = sp.project_id WHERE sp.Email = ? ORDER BY sp.student_project_id DESC");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $projects = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $certificateStatusCheck = $conn->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'certificates' AND COLUMN_NAME = 'status' LIMIT 1");
    $certificateStatusSelect = $certificateStatusCheck && $certificateStatusCheck->num_rows > 0 ? 'status' : 'NULL';
    $stmt = $conn->prepare("SELECT certificate_id, certificate_name, issuer, certificate_file, {$certificateStatusSelect} AS status FROM certificates WHERE Email = ? ORDER BY certificate_id DESC");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $certificates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function companyCandidateExternalUrl($value)
{
    $value = trim((string) $value);
    if ($value === '') return '';
    if (!preg_match('/^https?:\/\//i', $value)) $value = 'https://' . $value;
    $parts = parse_url($value);
    if (!$parts || empty($parts['host']) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || !filter_var($parts['host'], FILTER_VALIDATE_IP) && strpos($parts['host'], '.') === false) return '';
    return $value;
}

$pageTitle = 'Candidate Details';
include '../../Includes/actor_sidebar/company_sidebar.php';
include '../../Includes/actor_layout/actor_header.php';
?>
<link rel="stylesheet" href="<?= $GLOBALS['BASE_URL'] ?>/Assets/CSS/Company/candidates.css?v=<?= filemtime(__DIR__ . '/../../Assets/CSS/Company/candidates.css') ?>">

<main class="company-candidates-page">
    <a class="back-applications-btn" href="applications.php"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>Back to Applications</a>

    <?php if (!$candidate): ?>
        <section class="candidate-card candidate-not-found"><h1>Candidate details unavailable</h1><p>This application could not be found for your company.</p></section>
    <?php else: ?>
        <?php
            $candidateName = trim($candidate['Name'] ?? 'Candidate');
            $nameParts = preg_split('/\s+/', $candidateName, -1, PREG_SPLIT_NO_EMPTY);
            $firstInitial = function_exists('mb_substr') ? mb_substr($nameParts[0] ?? 'C', 0, 1, 'UTF-8') : substr($nameParts[0] ?? 'C', 0, 1);
            $lastInitial = function_exists('mb_substr') ? mb_substr($nameParts[count($nameParts) - 1] ?? '', 0, 1, 'UTF-8') : substr($nameParts[count($nameParts) - 1] ?? '', 0, 1);
            $initials = strtoupper($firstInitial . $lastInitial);
            $academicYear = trim((string) ($candidate['year'] ?? ''));
            $degree = trim((string) ($candidate['degree'] ?? ''));
            $university = trim((string) ($candidate['University'] ?? ''));
            $university = preg_replace('/\s+/u', ' ', $university) ?? '';
            $applicationTitle = trim((string) ($candidate['application_title'] ?? ''));
            $internshipTitle = trim((string) ($candidate['internship_title'] ?? ''));
            $appliedDate = trim((string) ($candidate['applied_date'] ?? ''));
            $appliedDateTimestamp = $appliedDate !== '' ? strtotime($appliedDate) : false;
            $formattedAppliedDate = $appliedDateTimestamp !== false ? date('M j, Y', $appliedDateTimestamp) : 'Not recorded';
            $deadlineValue = trim((string) ($candidate['internship_deadline'] ?? ''));
            $deadlineTimestamp = !in_array($deadlineValue, ['', '0000-00-00', '0000-00-00 00:00:00'], true) ? strtotime($deadlineValue) : false;
            $formattedDeadline = $deadlineTimestamp !== false ? date('M j, Y', $deadlineTimestamp) : 'Not specified';
            $deadlineExpired = $deadlineTimestamp !== false && $deadlineTimestamp < strtotime('today');
            $profileImage = basename(str_replace('\\', '/', (string) ($candidate['profile_image'] ?? '')));
            $profileImageSrc = '';
            if ($profileImage !== '') {
                $profileImageFolder = __DIR__ . '/../../Assets/Images/Student/Profile/';
                $legacyProfileImageFolder = __DIR__ . '/../../Assets/Images/Student/';
                if (is_file($profileImageFolder . $profileImage)) {
                    $profileImageSrc = '../../Assets/Images/Student/Profile/' . rawurlencode($profileImage);
                } elseif (is_file($legacyProfileImageFolder . $profileImage)) {
                    $profileImageSrc = '../../Assets/Images/Student/' . rawurlencode($profileImage);
                }
            }
        ?>
        <section class="candidate-profile-card">
            <div class="candidate-avatar">
                <?php if ($profileImageSrc !== ''): ?>
                    <img src="<?= htmlspecialchars($profileImageSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($candidateName, ENT_QUOTES, 'UTF-8') ?>">
                <?php else: ?>
                    <span><?= htmlspecialchars($initials) ?></span>
                <?php endif; ?>
            </div>
            <div class="candidate-info">
                <div class="candidate-profile-heading">
                    <div>
                        <p class="candidate-eyebrow">Candidate profile</p>
                        <h1><?= htmlspecialchars($candidateName) ?></h1>
                    </div>
                    <span class="candidate-status status-<?= htmlspecialchars(strtolower($candidate['display_status']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($candidate['display_status']) ?></span>
                </div>
                <p class="candidate-university"><?= htmlspecialchars($university !== '' ? $university : 'University not provided') ?></p>
                <p class="candidate-degree"><?= htmlspecialchars($degree !== '' ? $degree : 'Degree not provided') ?><?= $academicYear !== '' ? ' · ' . htmlspecialchars($academicYear) : '' ?></p>
                <div class="candidate-contact">
                    <span><span class="material-symbols-outlined" aria-hidden="true">mail</span><?= htmlspecialchars($candidate['Email']) ?></span>
                    <div class="candidate-profile-links">
                        <?php foreach (['github' => 'GitHub', 'linkedin' => 'LinkedIn', 'website' => 'Website'] as $field => $label): ?>
                            <?php $externalUrl = companyCandidateExternalUrl($candidate[$field] ?? ''); if ($externalUrl !== ''): ?><a href="<?= htmlspecialchars($externalUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($label) ?><span class="material-symbols-outlined" aria-hidden="true">open_in_new</span></a><?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>

        <section class="candidate-card application-details-card">
            <div class="section-title">
                <span class="section-icon blue"><span class="material-symbols-outlined" aria-hidden="true">description</span></span>
                <div><p class="candidate-eyebrow">Application</p><h2>Application Details</h2></div>
            </div>
            <div class="application-details-grid">
                <div class="application-detail-item"><span>Internship title</span><strong><?= htmlspecialchars($internshipTitle !== '' ? $internshipTitle : 'Internship title unavailable') ?></strong></div>
                <div class="application-detail-item"><span>Application title</span><strong><?= htmlspecialchars($applicationTitle !== '' ? $applicationTitle : 'No application title provided') ?></strong></div>
                <div class="application-detail-item"><span>Applied date</span><strong class="application-applied-date"><?= htmlspecialchars($formattedAppliedDate) ?></strong></div>
                <div class="application-detail-item"><span>Application deadline</span><strong class="internship-deadline-value<?= $deadlineExpired ? ' is-expired' : '' ?>"><?= htmlspecialchars($formattedDeadline) ?></strong><?php if ($deadlineExpired): ?><span class="deadline-expired-badge">Expired</span><?php endif; ?></div>
                <div class="application-detail-item"><span>Current status</span><strong><span class="candidate-status status-<?= htmlspecialchars(strtolower($candidate['display_status']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($candidate['display_status']) ?></span></strong></div>
            </div>
        </section>

        <div class="candidate-layout">
            <div class="candidate-main-column">
                <?php if (!empty($candidate['bio'])): ?>
                    <section class="candidate-card profile-summary-card">
                        <div class="section-title"><span class="section-icon blue"><span class="material-symbols-outlined" aria-hidden="true">person</span></span><h2>Profile Summary</h2></div>
                        <p class="candidate-prose"><?= nl2br(htmlspecialchars($candidate['bio'])) ?></p>
                    </section>
                <?php endif; ?>

                <section class="candidate-card application-response-card">
                    <div class="section-title"><span class="section-icon blue"><span class="material-symbols-outlined" aria-hidden="true">edit_note</span></span><h2>Cover Note</h2></div>
                    <?php if (trim((string) ($candidate['cover_note'] ?? '')) !== ''): ?>
                        <p class="candidate-prose"><?= nl2br(htmlspecialchars($candidate['cover_note'])) ?></p>
                    <?php else: ?>
                        <p class="candidate-empty">No cover note was included with this application.</p>
                    <?php endif; ?>
                </section>
                <section class="candidate-card application-response-card">
                    <div class="section-title"><span class="section-icon blue"><span class="material-symbols-outlined" aria-hidden="true">work_history</span></span><h2>Relevant Experience</h2></div>
                    <?php if (trim((string) ($candidate['relevant_experience'] ?? '')) !== ''): ?>
                        <p class="candidate-prose"><?= nl2br(htmlspecialchars($candidate['relevant_experience'])) ?></p>
                    <?php else: ?>
                        <p class="candidate-empty">No relevant experience was provided with this application.</p>
                    <?php endif; ?>
                </section>
                <section class="candidate-card application-response-card">
                    <div class="section-title"><span class="section-icon blue"><span class="material-symbols-outlined" aria-hidden="true">fact_check</span></span><h2>Selection Rationale</h2></div>
                    <?php if (trim((string) ($candidate['selection_rationale'] ?? '')) !== ''): ?>
                        <p class="candidate-prose"><?= nl2br(htmlspecialchars($candidate['selection_rationale'])) ?></p>
                    <?php else: ?>
                        <p class="candidate-empty">No selection rationale was recorded for this application.</p>
                    <?php endif; ?>
                </section>

                <div class="candidate-overview-grid">
                    <section class="candidate-card skills-card">
                        <div class="section-title"><span class="section-icon orange"><span class="material-symbols-outlined">bolt</span></span><h2>Skills &amp; Expertise</h2></div>
                        <div class="skills-list">
                            <?php foreach ($skills as $skill): ?><span><?= htmlspecialchars($skill['skill_name']) ?><?= !empty($skill['level']) ? ' · ' . htmlspecialchars($skill['level']) : '' ?></span><?php endforeach; ?>
                            <?php if (!$skills): ?><span>No skills listed</span><?php endif; ?>
                        </div>
                    </section>
                    <section class="academic-card">
                        <h2>Academic Snapshot</h2>
                        <div class="academic-grid">
                            <div class="academic-item"><span>Academic Year</span><strong><?= htmlspecialchars($academicYear ?: 'Not provided') ?></strong></div>
                            <div class="academic-item"><span>Projects</span><strong><?= count($projects) ?></strong></div>
                            <div class="academic-item"><span>Certificates</span><strong><?= count($certificates) ?></strong></div>
                            <div class="academic-item"><span>Degree</span><strong><?= htmlspecialchars($degree ?: 'Not provided') ?></strong></div>
                        </div>
                    </section>
                </div>

                <section class="portfolio-section">
                    <div class="portfolio-heading"><h2>Portfolio Projects</h2></div>
                    <?php if ($projects): ?>
                        <div class="portfolio-grid">
                            <?php foreach ($projects as $project): ?>
                                <article class="portfolio-card">
                                    <div class="portfolio-content">
                                        <?php if (!empty($project['category'])): ?><span class="project-category"><?= htmlspecialchars($project['category']) ?></span><?php endif; ?>
                                        <h3><?= htmlspecialchars($project['title']) ?></h3>
                                        <?php if (!empty($project['description'])): ?><p><?= nl2br(htmlspecialchars($project['description'])) ?></p><?php endif; ?>
                                        <?php if (!empty($project['role']) || $project['progress'] !== null || !empty($project['status'])): ?>
                                            <div class="project-meta">
                                                <?php if (!empty($project['role'])): ?><span>Role: <?= htmlspecialchars($project['role']) ?></span><?php endif; ?>
                                                <?php if ($project['progress'] !== null): ?><span>Progress: <?= (int) $project['progress'] ?>%</span><?php endif; ?>
                                                <?php if (!empty($project['status'])): ?><span><?= htmlspecialchars($project['status']) ?></span><?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($project['tech_stack'])): ?><div class="tech-stack"><?php foreach (array_slice(array_map('trim', explode(',', $project['tech_stack'])), 0, 5) as $tech): ?><span><?= htmlspecialchars($tech) ?></span><?php endforeach; ?></div><?php endif; ?>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?><p class="candidate-empty">No projects listed.</p><?php endif; ?>
                </section>
            </div>

            <aside class="candidate-side-column">
                <section class="candidate-card submitted-resume-card">
                    <div class="section-title"><span class="section-icon blue"><span class="material-symbols-outlined" aria-hidden="true">upload_file</span></span><div><p class="candidate-eyebrow">Student-submitted file</p><h2>Submitted Resume / CV</h2></div></div>
                    <?php if ($candidateResumePath): ?>
                        <p class="resume-description">The resume attached to this specific internship application.</p>
                        <div class="submitted-resume-actions">
                            <a class="candidate-btn candidate-btn-outline submitted-resume-btn" href="candidates.php?application_id=<?= $applicationId ?>&amp;download=resume" target="_blank" rel="noopener noreferrer"><span class="material-symbols-outlined" aria-hidden="true">visibility</span>View CV</a>
                            <a class="candidate-btn candidate-btn-primary submitted-resume-btn" href="candidates.php?application_id=<?= $applicationId ?>&amp;download=resume&amp;resume_action=download"><span class="material-symbols-outlined" aria-hidden="true">download</span>Download CV</a>
                        </div>
                    <?php else: ?>
                        <p class="candidate-empty">No submitted CV is available for this application.</p>
                    <?php endif; ?>
                </section>

                <section class="resume-card" id="resumePreview">
                    <div class="resume-header">
                        <div class="resume-heading"><p class="candidate-eyebrow">Generated from profile</p><strong>Profile-generated CV</strong></div>
                        <button type="button" class="candidate-btn candidate-btn-outline resume-download-btn" id="downloadCvBtn">
                            <span class="material-symbols-outlined" aria-hidden="true">download</span>Download
                        </button>
                    </div>
                    <div class="resume-preview"><div class="resume-paper">
                        <h2><?= htmlspecialchars($candidateName) ?></h2>
                        <p class="resume-contact"><?= htmlspecialchars($candidate['Email']) ?><?= $university !== '' ? ' · ' . htmlspecialchars($university) : '' ?></p>
                        <?php
                            $resumeProfileLinks = [];
                            foreach (['github' => 'GitHub', 'linkedin' => 'LinkedIn', 'website' => 'Website'] as $field => $label) {
                                $externalUrl = companyCandidateExternalUrl($candidate[$field] ?? '');
                                if ($externalUrl !== '') $resumeProfileLinks[] = $label . ': ' . $externalUrl;
                            }
                        ?>
                        <?php if ($resumeProfileLinks): ?><p class="resume-contact"><?= htmlspecialchars(implode(' · ', $resumeProfileLinks)) ?></p><?php endif; ?>
                        <?php if ($university !== '' || $degree !== '' || $academicYear !== '' || !empty($candidate['bio']) || $skills || $projects || $certificates): ?><div class="resume-divider"></div><?php endif; ?>
                        <?php if ($university !== '' || $degree !== '' || $academicYear !== ''): ?><div class="resume-section"><h4>EDUCATION</h4><?php if ($university !== ''): ?><strong><?= htmlspecialchars($university) ?></strong><?php endif; ?><?php if ($degree !== '' || $academicYear !== ''): ?><p><?= htmlspecialchars($degree) ?><?= $degree !== '' && $academicYear !== '' ? ' · ' : '' ?><?= htmlspecialchars($academicYear) ?></p><?php endif; ?></div><?php endif; ?>
                        <?php if (!empty($candidate['bio'])): ?><div class="resume-section"><h4>PROFILE</h4><p><?= nl2br(htmlspecialchars($candidate['bio'])) ?></p></div><?php endif; ?>
                        <?php if ($skills): ?><div class="resume-section"><h4>SKILLS</h4><p><?= htmlspecialchars(implode(', ', array_column($skills, 'skill_name'))) ?></p></div><?php endif; ?>
                        <?php if ($projects): ?><div class="resume-section"><h4>PROJECTS</h4><?php foreach ($projects as $project): ?><strong><?= htmlspecialchars($project['title']) ?></strong><?php if (!empty($project['description'])): ?><p><?= htmlspecialchars($project['description']) ?></p><?php endif; ?><?php endforeach; ?></div><?php endif; ?>
                        <?php if ($certificates): ?><div class="resume-section"><h4>CERTIFICATES</h4><?php foreach ($certificates as $certificate): ?><strong><?= htmlspecialchars($certificate['certificate_name'] ?? 'Certificate') ?></strong><?php if (!empty($certificate['issuer'])): ?><p><?= htmlspecialchars($certificate['issuer']) ?></p><?php endif; ?><?php endforeach; ?></div><?php endif; ?>
                    </div></div>
                </section>

                <section class="candidate-card certificates-card">
                    <div class="section-title"><span class="section-icon orange"><span class="material-symbols-outlined">verified</span></span><h2>Certificates</h2></div>
                    <div class="certificate-list">
                        <?php foreach ($certificates as $certificate): ?>
                            <div class="certificate-item"><div class="certificate-icon"><span class="material-symbols-outlined">workspace_premium</span></div><div class="certificate-info"><strong><?= htmlspecialchars($certificate['certificate_name'] ?? 'Certificate') ?></strong><span><?= htmlspecialchars($certificate['issuer'] ?? 'Issuer not provided') ?><?= !empty($certificate['status']) ? ' · ' . htmlspecialchars($certificate['status']) : '' ?></span></div>
                                <?php if (!empty($certificate['certificate_file'])): ?><a href="candidates.php?application_id=<?= $applicationId ?>&amp;download=certificate&amp;certificate_id=<?= (int) $certificate['certificate_id'] ?>" target="_blank" rel="noopener noreferrer" aria-label="Open certificate"><span class="material-symbols-outlined">open_in_new</span></a><?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$certificates): ?><p class="candidate-empty">No certificates listed.</p><?php endif; ?>
                    </div>
                </section>
            </aside>
        </div>
    <?php endif; ?>

</main>
<script src="<?= $GLOBALS['BASE_URL'] ?>/Assets/JS/Company/candidates.js?v=<?= filemtime(__DIR__ . '/../../Assets/JS/Company/candidates.js') ?>"></script>
<?php include '../../Includes/actor_layout/actor_footer.php'; ?>
