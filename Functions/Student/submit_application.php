<?php
declare(strict_types=1);

require_once __DIR__ . '/../../Config/db.php';
require_once __DIR__ . '/../../Session/Session.php';
require_once __DIR__ . '/../../Backend/Student/StudentInternshipRepository.php';
require_once __DIR__ . '/check_student_access.php';

require_role('student');
$user = current_user();
$email = trim((string) ($user['Email'] ?? $user['email'] ?? ''));
if ($email === '') {
    http_response_code(403);
    exit('Student email not found in session.');
}

if (!canApplyInternship($email)) {
    http_response_code(403);
    exit('Only Year 3 and Year 4 students can submit internship applications.');
}

if (empty($_SESSION['student_internship_csrf'])) {
    $_SESSION['student_internship_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['student_internship_csrf'];

$id = filter_var($_GET['id'] ?? $_POST['internship_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    http_response_code(400);
    exit('Invalid internship ID.');
}

$repo = new StudentInternshipRepository($conn);
$internship = $repo->findInternship((int) $id);
if (!$internship) {
    http_response_code(404);
    exit('Internship not found.');
}

function appRequireText(string $value, string $label, int $min, int $max): string
{
    $v = trim($value);
    if (mb_strlen($v) < $min || mb_strlen($v) > $max) {
        throw new InvalidArgumentException("{$label} must be between {$min} and {$max} characters.");
    }
    if (!preg_match('/[[:alpha:]]/u', $v)) {
        throw new InvalidArgumentException("{$label} must include letters.");
    }
    return $v;
}

function appEsc(?string $v): string
{
    return htmlspecialchars($v ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$errorMsg = null;
$formData = [
    'application_title'   => (string) ($internship['title'] ?? '') . ' Application',
    'cover_note'          => '',
    'relevant_experience' => '',
    'selection_rationale' => '',
];

if ($repo->hasApplied($email, (int) $id)) {
    header('Location: applications.php', true, 303);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $uploadedPath = null;
    try {
        $formData['application_title']   = appRequireText((string) ($_POST['application_title'] ?? ''), 'Application title', 3, 255);
        $formData['cover_note']          = appRequireText((string) ($_POST['cover_note'] ?? ''), 'Cover note', 15, 3000);
        $formData['relevant_experience'] = appRequireText((string) ($_POST['relevant_experience'] ?? ''), 'Relevant experience', 10, 3000);
        $formData['selection_rationale'] = appRequireText((string) ($_POST['selection_rationale'] ?? ''), 'Selection rationale', 10, 3000);

        if (!isset($_FILES['resume_file']) || (int) ($_FILES['resume_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new InvalidArgumentException('Please attach your Resume / CV (PDF, DOC, or DOCX) before submitting your internship application.');
        }

        $file = $_FILES['resume_file'];
        if ((int) ($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Resume upload failed.');
        }
        if ((int) ($file['size'] ?? 0) <= 0) {
            throw new InvalidArgumentException('Uploaded resume file is empty.');
        }
        if ((int) ($file['size'] ?? 0) > 10 * 1024 * 1024) {
            throw new InvalidArgumentException('Resume file must be 10MB or smaller.');
        }

        $ext = strtolower((string) pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $allowedExts = ['pdf', 'doc', 'docx'];
        if (!in_array($ext, $allowedExts, true)) {
            throw new InvalidArgumentException('Resume must be a PDF, DOC, or DOCX file.');
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new InvalidArgumentException('Invalid resume upload.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpName);
        $allowedMimes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/octet-stream',
        ];
        if (!is_string($mime) || !in_array($mime, $allowedMimes, true)) {
            throw new InvalidArgumentException('Invalid resume file type.');
        }

        $projectRoot = dirname(__DIR__, 2);
        $uploadsBase = $projectRoot . DIRECTORY_SEPARATOR . 'Assets' . DIRECTORY_SEPARATOR . 'Uploads';
        $uploadDir = $uploadsBase . DIRECTORY_SEPARATOR . 'internship_resumes';

        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new RuntimeException('Unable to create resume upload directory. Check permissions on Assets/Uploads.');
        }
        if (!is_writable($uploadDir)) {
            throw new RuntimeException('Resume upload directory is not writable by the web server.');
        }

        $storedName = 'resume_' . (int) $id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $targetFile = $uploadDir . DIRECTORY_SEPARATOR . $storedName;
        if (!move_uploaded_file($tmpName, $targetFile)) {
            throw new RuntimeException('Failed to store uploaded resume.');
        }
        $uploadedPath = 'Assets/Uploads/internship_resumes/' . $storedName;

        $repo->submitApplication($email, (int) $id, $formData + ['resume_file' => $uploadedPath]);
        header('Location: applications.php?applied=1', true, 303);
        exit;
    } catch (Throwable $e) {
        if ($uploadedPath) {
            $diskPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $uploadedPath);
            if (is_file($diskPath)) {
                @unlink($diskPath);
            }
        }
        error_log('Submit internship application error: ' . $e->getMessage());
        $errorMsg = $e->getMessage();
    }
}

$cssPath = __DIR__ . '/../../Assets/CSS/Student/submit_application.css';
$cssVer = is_file($cssPath) ? (string) filemtime($cssPath) : '1';
$pageTitle = 'Submit Application | SkillBridge';
$extra_css = '<link rel="stylesheet" href="../../Assets/CSS/Student/dashboard.css">'
    . '<link rel="stylesheet" href="../../Assets/CSS/Student/submit_application.css?v=' . $cssVer . '">'
    . '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">';

include __DIR__ . '/../../Includes/actor_sidebar/student_sidebar.php';
include __DIR__ . '/../../Includes/actor_layout/actor_header.php';
?>

<main class="application-page">
    <div class="application-header">
        <div class="breadcrumb">
            <a href="internships.php">Internships</a>
            <span>&gt;</span>
            <a href="view_internship.php?id=<?= (int) $id ?>">View Internship</a>
            <span>&gt;</span>
            <strong>Apply Now</strong>
        </div>

        <h1>Internship Application</h1>
        <p>Complete your application and submit your professional profile to <?= appEsc((string) ($internship['company_name'] ?? 'Company')) ?>.</p>
    </div>

    <?php if ($errorMsg): ?>
        <div style="margin-bottom: 20px; padding: 14px 18px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px; color: #991b1b;">
            <?= appEsc($errorMsg) ?>
        </div>
    <?php endif; ?>

    <form class="application-layout" action="submit_application.php?id=<?= (int) $id ?>" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= appEsc($csrf) ?>">
        <input type="hidden" name="internship_id" value="<?= (int) $id ?>">

        <div class="application-left">
            <section class="application-card">
                <h2><i class="fa-solid fa-user"></i> Personal Introduction</h2>

                <label for="application_title">Application Title *</label>
                <input id="application_title" name="application_title" type="text" maxlength="255" value="<?= appEsc($formData['application_title']) ?>" required>

                <label for="cover_note">Introduction / Cover Note *</label>
                <textarea id="cover_note" name="cover_note" rows="5" maxlength="3000" placeholder="Introduce yourself and explain why you are interested in this internship." required><?= appEsc($formData['cover_note']) ?></textarea>
            </section>

            <section class="application-card">
                <h2><i class="fa-solid fa-briefcase"></i> Professional Information</h2>

                <label for="relevant_experience">Relevant Experience *</label>
                <textarea id="relevant_experience" name="relevant_experience" rows="5" maxlength="3000" placeholder="Describe your previous projects, internships, or coursework." required><?= appEsc($formData['relevant_experience']) ?></textarea>

                <label for="selection_rationale">Why should we select you? *</label>
                <textarea id="selection_rationale" name="selection_rationale" rows="5" maxlength="3000" placeholder="Explain your strengths and what you will bring to the team." required><?= appEsc($formData['selection_rationale']) ?></textarea>
            </section>

            <section class="application-card">
                <h2><i class="fa-solid fa-code"></i> Required Skills</h2>
                <div class="skill-tags">
                    <?php foreach ($internship['skills'] ?? [] as $skill): ?>
                        <span><?= appEsc((string) $skill) ?></span>
                    <?php endforeach; ?>
                    <?php if (empty($internship['skills'])): ?>
                        <span><?= appEsc((string) ($internship['industry_name'] ?? 'General')) ?></span>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <div class="application-right">
            <section class="upload-card">
                <h2><i class="fa-solid fa-paperclip"></i> Resume / CV *</h2>
                <p>Attach your resume (PDF, DOC, or DOCX, max 10MB). Required to submit.</p>
                <div class="upload-box" id="resumeDropBox">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                    <strong id="resumeUploadLabel">Choose Resume File *</strong>
                    <small id="resumeUploadHint">PDF, DOC, DOCX up to 10MB (Required)</small>
                    <input type="file" id="resumeFileInput" name="resume_file" accept=".pdf,.doc,.docx,application/pdf" required>
                </div>
            </section>

            <section class="summary-card">
                <h2>Application Summary</h2>
                <div class="summary-item">
                    <span>Company</span>
                    <strong><?= appEsc((string) ($internship['company_name'] ?? 'Company')) ?></strong>
                </div>
                <div class="summary-item">
                    <span>Position</span>
                    <strong><?= appEsc((string) ($internship['title'] ?? 'Internship')) ?></strong>
                </div>
                <div class="summary-item">
                    <span>Deadline</span>
                    <strong><?= appEsc((string) ($internship['formatted_deadline'] ?? 'Open')) ?></strong>
                </div>

                <button type="submit" class="submit-btn">
                    Submit Application <i class="fa-solid fa-paper-plane"></i>
                </button>
            </section>
        </div>
    </form>
</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const fileInput = document.getElementById("resumeFileInput");
    const labelEl = document.getElementById("resumeUploadLabel");
    const hintEl = document.getElementById("resumeUploadHint");
    if (fileInput && labelEl && hintEl) {
        fileInput.addEventListener("change", function () {
            if (this.files && this.files.length > 0) {
                const f = this.files[0];
                const mb = (f.size / (1024 * 1024)).toFixed(2);
                labelEl.textContent = f.name;
                hintEl.textContent = mb + " MB selected";
            } else {
                labelEl.textContent = "Choose Resume File *";
                hintEl.textContent = "PDF, DOC, DOCX up to 10MB (Required)";
            }
        });
    }
});
</script>

<?php include __DIR__ . '/../../Includes/actor_layout/actor_footer.php'; ?>