<?php

declare(strict_types=1);
require_once __DIR__ . '/../../Config/db.php';
require_once __DIR__ . '/../../Session/Session.php';
require_once __DIR__ . '/../../Backend/Student/StudentPortfolioRepository.php';

require_role('student');

$user = current_user();
$email = $user['Email'] ?? $user['email'] ?? null;

if (!is_string($email) || $email === '') {
    http_response_code(403);
    exit('Student email not found.');
}

$repo = new StudentPortfolioRepository($conn);

if (empty($_SESSION['student_portfolio_csrf'])) {
    $_SESSION['student_portfolio_csrf'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['student_portfolio_csrf'];

function portfolioJson(array $data): string {
    return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
}

function portfolioEsc(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** 
 * Save a validated certificate or project upload and return its relative storage path.
 */
function portfolioUpload(string $field, string $type): ?string
{
    if (!isset($_FILES[$field])) {
        return null;
    }

    $file = $_FILES[$field];
    if (!is_array($file) || is_array($file['error'] ?? null)) {
        throw new InvalidArgumentException('Please select one file only.');
    }

    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $errors = [
        UPLOAD_ERR_INI_SIZE   => 'The file exceeds the server upload_max_filesize setting.',
        UPLOAD_ERR_FORM_SIZE  => 'The file exceeds the form upload size limit.',
        UPLOAD_ERR_PARTIAL    => 'The file was only partially uploaded. Please try again.',
        UPLOAD_ERR_NO_TMP_DIR => 'The server upload temporary directory is missing.',
        UPLOAD_ERR_CANT_WRITE => 'The server could not write the uploaded file.',
        UPLOAD_ERR_EXTENSION  => 'A PHP extension stopped the file upload.'
    ];
    if ($error !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException($errors[$error] ?? 'File upload failed.');
    }

    $maxBytes = 5 * 1024 * 1024; // 5 MB limit
    $size = (int) ($file['size'] ?? 0);
    if ($size < 1 || $size > $maxBytes) {
        throw new InvalidArgumentException('Choose a file larger than 0 bytes and no more than 5 MB.');
    }

    $temp = (string) ($file['tmp_name'] ?? '');
    if ($temp === '' || !is_uploaded_file($temp)) {
        throw new InvalidArgumentException('The selected file was not uploaded correctly.');
    }

    $allowed = ($type === 'certificate')
        ? ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp']
        : ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temp);
    if (!is_string($mime) || !isset($allowed[$mime])) {
        throw new InvalidArgumentException('Select a PDF, JPG, PNG or WebP file.');
    }

    $folderName = ($type === 'certificate') ? 'Certificate/' : 'Portfolio/';
    $folder = __DIR__ . '/../../Assets/Images/Student/' . $folderName;

    if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
        throw new RuntimeException('Unable to create the portfolio upload folder: ' . $folder);
    }
    if (!is_writable($folder)) {
        throw new RuntimeException('The portfolio upload folder is not writable: ' . $folder);
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($temp, $folder . $filename)) {
        throw new RuntimeException('The server could not save the uploaded file.');
    }

    return 'Assets/Images/Student/' . $folderName . $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Invalid form token. Refresh the page and try again.');
    }

    $newUpload = null;
    try {
        $action = (string) ($_POST['action'] ?? '');
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($action === 'save_project') {
            $data = $_POST;
            $data['project_image'] = portfolioUpload('project_image', 'project');
            $newUpload = $data['project_image'];
            $data['technologies'] = array_filter(array_map('trim', explode(',', (string) ($_POST['technologies'] ?? ''))));
            $repo->saveProject($email, $data, $id ?: null);

            $_SESSION['portfolio_notice'] = 'Project saved successfully.';
        } elseif ($action === 'delete_project' && $id) {
            $repo->deleteProject($email, $id);

            $_SESSION['portfolio_notice'] = 'Project deleted.';
        } elseif ($action === 'save_internal' && $id) {
            $repo->editInternalPresentation($email, $id, (string) ($_POST['title'] ?? ''), (string) ($_POST['description'] ?? ''));

            $_SESSION['portfolio_notice'] = 'Portfolio display updated. The original organization project was not changed.';
        } elseif ($action === 'hide_internal' && $id) {
            $repo->hideInternalProject($email, $id);

            $_SESSION['portfolio_notice'] = 'Organization project removed from your portfolio only.';
        } elseif ($action === 'save_certificate') {
            $data = $_POST;
            $data['certificate_file'] = portfolioUpload('certificate_file', 'certificate');
            $newUpload = $data['certificate_file'];

            $repo->saveCertificate($email, $data, $id ?: null);

            $_SESSION['portfolio_notice'] = 'Certificate saved successfully.';
        } elseif ($action === 'delete_certificate' && $id) {
            $repo->deleteCertificate($email, $id);

            $_SESSION['portfolio_notice'] = 'Certificate deleted.';
        } else {
            throw new InvalidArgumentException('Unknown action or invalid record ID.');
        }
    } catch (Throwable $exception) {
        if ($newUpload !== null) {
            $path = __DIR__ . '/../../' . $newUpload;
            if (is_file($path)) {
                @unlink($path);
            }
        }

        $_SESSION['portfolio_error'] = $exception->getMessage();
        error_log('Portfolio Error: ' . $exception->getMessage());
    }

    header('Location: portfolio.php', true, 303);
    exit;
}

$databaseError = null;
$summary = ['projects' => 0, 'certificates' => 0, 'views' => 0];
$internalProjects = [];
$projects = [];
$certificates = [];
$feedbacks = [];

try {
    $summary = $repo->summary($email);
    
    // FETCH & DEDUPLICATE INTERNAL PROJECTS
    $rawInternal = $repo->internalProjects($email);
    $seenInt = [];
    foreach ($rawInternal as $proj) {
        $key = ($proj['student_project_id'] ?? null) ? 'id_' . $proj['student_project_id'] : 'title_' . strtolower(trim($proj['title'] ?? ''));
        if (!isset($seenInt[$key])) {
            $seenInt[$key] = true;
            $internalProjects[] = $proj;
        }
    }

    $summary['projects'] += count($internalProjects);
    
    // FETCH & DEDUPLICATE EXTERNAL PROJECTS
    $rawProjects = $repo->projects($email, 1, 50);
    $seenExt = [];
    foreach ($rawProjects as $proj) {
        $key = ($proj['portfolio_project_id'] ?? null) ? 'id_' . $proj['portfolio_project_id'] : 'title_' . strtolower(trim($proj['title'] ?? ''));
        if (!isset($seenExt[$key])) {
            $seenExt[$key] = true;
            $projects[] = $proj;
        }
    }

    // FETCH & DEDUPLICATE CERTIFICATES
    $rawCerts = $repo->certificates($email);
    $seenCerts = [];
    foreach ($rawCerts as $cert) {
        $key = ($cert['certificate_id'] ?? null) ? 'id_' . $cert['certificate_id'] : 'name_' . strtolower(trim($cert['certificate_name'] ?? ''));
        if (!isset($seenCerts[$key])) {
            $seenCerts[$key] = true;
            $certificates[] = $cert;
        }
    }

    // FETCH & DEDUPLICATE FEEDBACK
    $rawFb = method_exists($repo, 'feedbacks') ? $repo->feedbacks($email) : [];
    $seenFb = [];
    foreach ($rawFb as $fb) {
        $key = ($fb['id'] ?? null) ? 'id_' . $fb['id'] : 'text_' . md5($fb['feedback_text'] ?? '');
        if (!isset($seenFb[$key])) {
            $seenFb[$key] = true;
            $feedbacks[] = $fb;
        }
    }

} catch (Throwable $exception) {
    error_log('SkillBridge Portfolio database read failed: ' . $exception->getMessage());
    $databaseError = 'Portfolio data could not be loaded: ' . $exception->getMessage();
}

// Combine all projects into a unified array so we can display the first 3 and toggle the rest
$allPortfolioProjects = [];
foreach ($internalProjects as $proj) {
    $proj['_card_type'] = 'internal';
    $allPortfolioProjects[] = $proj;
}
foreach ($projects as $proj) {
    $proj['_card_type'] = 'external';
    $allPortfolioProjects[] = $proj;
}
$totalProjectsCount = count($allPortfolioProjects);
$totalCertificatesCount = count($certificates);
$totalFeedbacksCount = count($feedbacks);

$avgRating = 0.0;
if ($totalFeedbacksCount > 0) {
    $sumRating = 0.0;
    foreach ($feedbacks as $fb) {
        $sumRating += (float) ($fb['rating'] ?? 0);
    }
    $avgRating = round($sumRating / $totalFeedbacksCount, 1);
}

$notice = $_SESSION['portfolio_notice'] ?? null;
$error = $_SESSION['portfolio_error'] ?? null;
unset($_SESSION['portfolio_notice'], $_SESSION['portfolio_error']);
$pageTitle = 'My Portfolio | SkillBridge';
$extra_css = '<link rel="stylesheet" href="../../Assets/CSS/Student/portfolio.css?v=' . time() . '">'
    . '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">';

include __DIR__ . '/../../Includes/actor_sidebar/student_sidebar.php';
include __DIR__ . '/../../Includes/actor_layout/actor_header.php';

?>

<main class="content portfolio-page">
    <section class="portfolio-header">
        <div>
            <h1>My Portfolio</h1>
            <p>Showcase your projects, certificates, and organization reviews.</p>
        </div>
        <div class="portfolio-buttons">
            <button type="button" class="btn-project" onclick="portfolioOpen('projectModal')">+ Add Project</button>
            <button type="button" class="btn-certificate" onclick="portfolioOpen('certificateModal')">+ Add Certificate</button>
        </div>
    </section>

    <?php if ($notice || $error || $databaseError): ?>
        <div class="portfolio-toast-stack" aria-live="polite" aria-atomic="false">
            <?php foreach (array_filter([
                $notice ? ['message' => $notice, 'error' => false] : null,
                $error ? ['message' => $error, 'error' => true] : null,
                $databaseError ? ['message' => $databaseError, 'error' => true] : null
            ]) as $toast): ?>
                <div class="portfolio-toast <?= $toast['error'] ? 'is-error' : 'is-success' ?>"
                     role="<?= $toast['error'] ? 'alert' : 'status' ?>" data-timeout="<?= $toast['error'] ? 8000 : 4500 ?>">
                    <i class="fa-solid <?= $toast['error'] ? 'fa-circle-exclamation' : 'fa-circle-check' ?>" aria-hidden="true"></i>
                    <span><?= portfolioEsc($toast['message']) ?></span>
                    <button type="button" class="portfolio-toast-close" aria-label="Dismiss notification">&times;</button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <section class="portfolio-stats" aria-label="Portfolio statistics">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fa-solid fa-folder-open"></i></div>
            <div><span>Projects</span><h2><?= count($allPortfolioProjects) ?></h2><p>Portfolio projects</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon orange"><i class="fa-solid fa-certificate"></i></div>
            <div><span>Certificates</span><h2><?= $totalCertificatesCount ?></h2><p>Professional credentials</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><i class="fa-solid fa-eye"></i></div>
            <div><span>Profile Views</span><h2><?= $summary['views'] ?></h2><p>Recorded public views</p></div>
        </div>
    </section>

    <!-- ALL PROJECTS SECTION (3 Columns, Initial 3 Shown) -->
    <section class="portfolio-section">
        <div class="section-title"><h2>All Projects</h2></div>
        <div class="project-grid" id="portfolioProjectsGrid">
            <?php foreach ($allPortfolioProjects as $idx => $project): ?>
                <?php $hiddenClass = $idx >= 3 ? 'portfolio-is-hidden extra-project-card' : ''; ?>
                <?php if ($project['_card_type'] === 'internal'): ?>
                    <article class="project-card <?= $hiddenClass ?>">
                        <button type="button" class="portfolio-card-open" onclick='portfolioViewProject(<?= portfolioJson($project) ?>)' aria-label="View <?= portfolioEsc($project['title']) ?> details">
                            <div class="project-image">
                                <div class="portfolio-empty-image"><i class="fa-solid fa-people-group"></i></div>
                            </div>
                            <div class="project-content">
                                <span class="portfolio-source">SkillBridge organization project</span>
                                <h3><?= portfolioEsc($project['title']) ?></h3>
                                <p class="portfolio-description-preview"><?= portfolioEsc($project['description']) ?></p>
                                <span class="portfolio-see-more">See more <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
                                <div class="tags">
                                    <?php foreach ($project['technologies'] as $technology): ?>
                                        <span><?= portfolioEsc($technology) ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <p class="portfolio-small"><?= portfolioEsc($project['company']) ?> · <?= portfolioEsc($project['project_status']) ?></p>
                            </div>
                        </button>
                        <div class="project-links portfolio-card-actions">
                            <button type="button" class="edit-btn" title="Edit portfolio display" onclick='portfolioEditInternal(<?= portfolioJson($project) ?>)'>
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <form method="post" onsubmit="return confirm('Remove this project from your portfolio? The original project will remain unchanged.')">
                                <input type="hidden" name="csrf" value="<?= portfolioEsc($csrf) ?>">
                                <input type="hidden" name="action" value="hide_internal">
                                <input type="hidden" name="id" value="<?= (int) $project['student_project_id'] ?>">
                                <button class="delete-btn" title="Remove from my portfolio" type="submit">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </article>
                <?php else: ?>
                    <?php
                    $filename = basename((string) ($project['project_image'] ?? ''));
                    $image = '';
                    if ($filename !== '') {
                        $image = '../../' . portfolioEsc($project['project_image']);
                    }
                    ?>
                    <article class="project-card <?= $hiddenClass ?>">
                        <button type="button" class="portfolio-card-open" onclick='portfolioViewProject(<?= portfolioJson($project + ['source' => 'external', 'id' => $project['portfolio_project_id']]) ?>)' aria-label="View <?= portfolioEsc($project['title']) ?> details">
                            <div class="project-image">
                                <?php if ($image): ?>
                                    <img src="<?= portfolioEsc($image) ?>" alt="Project cover" loading="lazy">
                                <?php else: ?>
                                    <div class="portfolio-empty-image"><i class="fa-solid fa-folder-open"></i></div>
                                <?php endif; ?>
                            </div>
                            <div class="project-content">
                                <span class="portfolio-source">Personal project</span>
                                <h3><?= portfolioEsc($project['title']) ?></h3>
                                <p class="portfolio-description-preview"><?= portfolioEsc($project['description']) ?></p>
                                <span class="portfolio-see-more">See more <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
                                <div class="tags">
                                    <?php foreach ($project['technologies'] as $technology): ?>
                                        <span><?= portfolioEsc($technology) ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <p class="portfolio-small"><?= portfolioEsc($project['project_status']) ?></p>
                            </div>
                        </button>

                        <div class="project-content portfolio-card-actions">
                            <div class="project-links">
                                <button type="button" class="edit-btn" title="Edit project" onclick='portfolioEditProject(<?= json_encode($project, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <form method="post" onsubmit="return confirm('Delete this project? The associated image will also be removed.')">
                                    <input type="hidden" name="csrf" value="<?= portfolioEsc($csrf) ?>">
                                    <input type="hidden" name="action" value="delete_project">
                                    <input type="hidden" name="id" value="<?= (int) $project['portfolio_project_id'] ?>">
                                    <button type="submit" class="delete-btn" title="Delete project">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <?php if (!$allPortfolioProjects): ?>
            <p class="portfolio-empty">No portfolio projects yet. Add your first project.</p>
        <?php endif; ?>

        <?php if ($totalProjectsCount > 3): ?>
            <div class="portfolio-show-all-wrap">
                <button type="button" class="portfolio-show-all-btn" id="toggleProjectsBtn" onclick="togglePortfolioSection('extra-project-card', 'toggleProjectsBtn', 'See All Projects (<?= $totalProjectsCount ?>)', 'Show Less Projects')">
                    <span>See All Projects (<?= $totalProjectsCount ?>)</span>
                    <i class="fa-solid fa-arrow-down"></i>
                </button>
            </div>
        <?php endif; ?>
    </section>

    <!-- LICENSES & CERTIFICATIONS SECTION (3 Columns, Initial 3 Shown) -->
    <section class="portfolio-section">
        <div class="section-title"><h2>Licenses & Certifications</h2></div>
        <div class="certificate-grid" id="portfolioCertificatesGrid">
            <?php foreach ($certificates as $idx => $certificate): ?>
                <?php 
                $certHiddenClass = $idx >= 3 ? 'portfolio-is-hidden extra-certificate-card' : '';
                $fileUrl = '';
                if (!empty($certificate['certificate_file'])) {
                    $fileUrl = '../../' . portfolioEsc($certificate['certificate_file']);
                } 
                $certificate['preview_url'] = $fileUrl ?: null; 
                ?>
                <article class="certificate-card <?= $certHiddenClass ?>">
                    <button type="button" class="portfolio-card-open" onclick='portfolioViewCertificate(<?= portfolioJson($certificate) ?>)' aria-label="View <?= portfolioEsc($certificate['certificate_name']) ?> certificate">
                        <div class="certificate-image">
                            <?php if ($fileUrl && str_ends_with(strtolower(parse_url($fileUrl, PHP_URL_PATH) ?? ''), '.pdf')): ?>
                                <div class="certificate-pdf-thumb">
                                    <iframe src="<?= portfolioEsc($fileUrl) ?>#page=1&toolbar=0&navpanes=0&scrollbar=0&view=FitH"
                                            title="Certificate first-page PDF preview"
                                            loading="lazy" tabindex="-1" aria-hidden="true"></iframe>
                                    <span class="certificate-pdf-label"><i class="fa-solid fa-file-pdf"></i> PDF certificate</span>
                                </div>
                            <?php elseif ($fileUrl): ?>
                                <img src="<?= portfolioEsc($fileUrl) ?>" alt="Certificate preview" loading="lazy">
                            <?php else: ?>
                                <div class="certificate-placeholder">
                                    <i class="fa-solid fa-certificate" aria-hidden="true"></i>
                                    <span>No file preview</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="certificate-content">
                            <h3><?= portfolioEsc($certificate['certificate_name']) ?></h3>
                            <p class="certificate-issuer"><?= portfolioEsc($certificate['issuer']) ?></p>
                            <div class="certificate-info">
                                <span><i class="fa-regular fa-calendar"></i> <?= portfolioEsc($certificate['issue_date'] ?: 'Date not specified') ?></span>
                                <?php if (!empty($certificate['credential_id'])): ?>
                                    <span class="certificate-credential-id" title="Credential ID">ID: <?= portfolioEsc($certificate['credential_id']) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($certificate['skills'])): ?>
                                <div class="certificate-skills" aria-label="Certificate skills">
                                    <?php foreach (array_slice($certificate['skills'], 0, 3) as $skill): ?>
                                        <span><?= portfolioEsc($skill) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </button>
                    <div class="certificate-actions">
                        <button type="button" class="edit-btn" title="Edit certificate" aria-label="Edit certificate"
                                onclick='portfolioEditCertificate(<?= portfolioJson($certificate) ?>)'>
                            <i class="fa-solid fa-pen"></i>
                        </button>
                        <form method="post" onsubmit="return confirm('Delete this certificate? The associated file will also be removed.')">
                            <input type="hidden" name="csrf" value="<?= portfolioEsc($csrf) ?>">
                            <input type="hidden" name="action" value="delete_certificate">
                            <input type="hidden" name="id" value="<?= (int) $certificate['certificate_id'] ?>">
                            <button type="submit" class="delete-btn" title="Delete certificate" aria-label="Delete certificate">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if (!$certificates): ?>
            <p class="portfolio-empty">No certificates uploaded yet.</p>
        <?php endif; ?>

        <?php if ($totalCertificatesCount > 3): ?>
            <div class="portfolio-show-all-wrap">
                <button type="button" class="portfolio-show-all-btn" id="toggleCertificatesBtn" onclick="togglePortfolioSection('extra-certificate-card', 'toggleCertificatesBtn', 'Show All Certificates (<?= $totalCertificatesCount ?>)', 'Show Less Certificates')">
                    <span>Show All Certificates (<?= $totalCertificatesCount ?>)</span>
                    <i class="fa-solid fa-arrow-down"></i>
                </button>
            </div>
        <?php endif; ?>
    </section>

    <!-- REVIEWS & FEEDBACK SECTION (3 Columns, Initial 3 Shown) -->
    <section class="portfolio-section">
        <div class="section-header-with-meta">
            <div class="section-title" style="margin-bottom:0;"><h2>Reviews & Feedback</h2></div>
            <?php if ($totalFeedbacksCount > 0): ?>
                <div class="section-rating-summary">
                    <span class="stars">
                        <?php
                        $full = (int) floor($avgRating);
                        $half = ($avgRating - $full) >= 0.5 ? 1 : 0;
                        $empty = 5 - $full - $half;
                        echo str_repeat('<i class="fa-solid fa-star"></i>', $full);
                        if ($half) echo '<i class="fa-solid fa-star-half-stroke"></i>';
                        echo str_repeat('<i class="fa-regular fa-star"></i>', $empty);
                        ?>
                    </span>
                    <span><?= number_format($avgRating, 1) ?> out of 5</span>
                    <span style="color:#b45309;font-weight:500;">(<?= $totalFeedbacksCount ?> <?= $totalFeedbacksCount === 1 ? 'review' : 'reviews' ?>)</span>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($feedbacks): ?>
            <div class="feedback-grid" id="portfolioFeedbacksGrid">
                <?php foreach ($feedbacks as $idx => $fb): ?>
                    <?php
                    $fbHiddenClass = $idx >= 3 ? 'portfolio-is-hidden extra-feedback-card' : '';
                    $compName = trim((string) ($fb['company'] ?? 'Organization'));
                    $compInitials = strtoupper(substr($compName, 0, 2));
                    $ratingVal = (float) ($fb['rating'] ?? 5.0);
                    $fStars = (int) floor($ratingVal);
                    $hStar = ($ratingVal - $fStars) >= 0.5 ? 1 : 0;
                    $eStars = 5 - $fStars - $hStar;
                    
                    // Truncate text for brief preview card
                    $briefText = mb_strimwidth((string) ($fb['feedback_text'] ?? ''), 0, 130, '...');
                    ?>
                    <article class="feedback-card <?= $fbHiddenClass ?>" onclick='portfolioViewFeedback(<?= portfolioJson($fb) ?>)' style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; display: flex; flex-direction: column; justify-content: space-between; gap: 16px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02); cursor: pointer; transition: transform 0.2s ease, box-shadow 0.2s ease;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 10px 20px rgba(0,0,0,0.06)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 6px -1px rgba(0, 0, 0, 0.02)'">
                        <div style="display: flex; flex-direction: column; gap: 12px;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;">
                                <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                                    <div style="width: 44px; height: 44px; border-radius: 10px; background: #0f766e; color: #ffffff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 16px; flex-shrink: 0; overflow: hidden;">
                                        <?php if (!empty($fb['company_logo'])): ?>
                                            <img src="../../<?= portfolioEsc($fb['company_logo']) ?>" alt="Logo" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.style.display='none'">
                                        <?php else: ?>
                                            <?= portfolioEsc($compInitials) ?>
                                        <?php endif; ?>
                                    </div>
                                    <div style="min-width: 0;">
                                        <h3 style="margin: 0 0 2px; font-size: 16px; color: #0f172a; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= portfolioEsc($compName) ?>"><?= portfolioEsc($compName) ?></h3>
                                        <p style="margin: 0; font-size: 13px; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= portfolioEsc((string) ($fb['project_title'] ?? 'SkillBridge Project')) ?>"><?= portfolioEsc((string) ($fb['project_title'] ?? 'SkillBridge Project')) ?></p>
                                    </div>
                                </div>
                                <div style="display: inline-flex; align-items: center; gap: 4px; background: #fffbeb; border: 1px solid #fde68a; color: #b45309; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; flex-shrink: 0;">
                                    <i class="fa-solid fa-star" style="color: #f59e0b;"></i> <?= number_format($ratingVal, 1) ?> / 5
                                </div>
                            </div>

                            <div style="color: #f59e0b; font-size: 13px; display: flex; align-items: center; gap: 3px;">
                                <?= str_repeat('<i class="fa-solid fa-star"></i>', $fStars) ?>
                                <?= $hStar ? '<i class="fa-solid fa-star-half-stroke"></i>' : '' ?>
                                <?= str_repeat('<i class="fa-regular fa-star"></i>', $eStars) ?>
                            </div>

                            <p style="margin: 0; color: #334155; font-size: 14px; line-height: 1.6; background: #f8fafc; padding: 14px; border-radius: 10px; border-left: 3px solid #ff8a00; font-style: italic;">
                                "<?= portfolioEsc($briefText) ?>"
                            </p>
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 12.5px; color: #64748b; border-top: 1px solid #f1f5f9; padding-top: 12px;">
                            <span><i class="fa-regular fa-user" style="margin-right: 4px;"></i> Role: <strong><?= portfolioEsc((string) ($fb['role'] ?? 'Team Member')) ?></strong></span>
                            <span><i class="fa-regular fa-calendar" style="margin-right: 4px;"></i> <?= !empty($fb['created_at']) ? date('M d, Y', strtotime((string) $fb['created_at'])) : 'Completed' ?></span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($totalFeedbacksCount > 3): ?>
                <div class="portfolio-show-all-wrap">
                    <button type="button" class="portfolio-show-all-btn" id="toggleFeedbacksBtn" onclick="togglePortfolioSection('extra-feedback-card', 'toggleFeedbacksBtn', 'Show All Reviews (<?= $totalFeedbacksCount ?>)', 'Show Less Reviews')">
                        <span>Show All Reviews (<?= $totalFeedbacksCount ?>)</span>
                        <i class="fa-solid fa-arrow-down"></i>
                    </button>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <p class="portfolio-empty">No organization reviews or feedback received yet. Complete organization projects to earn ratings.</p>
        <?php endif; ?>
    </section>
</main>

<!-- Project Modal -->
<div class="modal" id="projectModal" role="dialog" aria-modal="true" aria-labelledby="projectModalTitle">
    <form class="modal-box" method="post" id="projectForm" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= portfolioEsc($csrf) ?>">
        <input type="hidden" name="action" value="save_project">
        <input type="hidden" name="id" value="">
        <div class="modal-header">
            <h2 id="projectModalTitle">Add Project</h2>
            <button type="button" class="close" onclick="portfolioClose('projectModal')" aria-label="Close">×</button>
        </div>
        <div class="modal-content">
            <label>Project Name <span style="color:red; font-weight:bold;">*</span><input name="title" type="text" maxlength="150" placeholder="e.g., Smart Campus Energy Monitor" required></label>
            <label>Description <span style="color:red; font-weight:bold;">*</span><textarea name="description" maxlength="10000" placeholder="Describe what you built, your role, and key outcomes (min 10 characters)" required></textarea></label>
            <label>Skills Used (comma-separated) <span style="color:red; font-weight:bold;">*</span><input name="technologies" type="text" maxlength="600" placeholder="PHP, React, MySQL" required></label>
            <label>Project URL<input name="repository_url" type="url" maxlength="500" placeholder="https://github.com/..."></label>
            <label>Project Image<input name="project_image" type="file" accept="image/jpeg,image/png,image/webp"></label>
            <label>Project Status
                <select name="project_status" id="projectStatusSelect">
                    <option value="Completed">Completed</option>
                    <option value="Currently Working" selected>Currently Working</option>
                </select>
            </label>
            <label>Start Date <span style="color:red; font-weight:bold;">*</span>
                <input name="start_date" id="projectStartDate" type="date" required>
            </label>
            <label id="projectEndDateLabel" style="display:none;">End Date <span style="color:red; font-weight:bold;">*</span>
                <input name="end_date" id="projectEndDate" type="date">
            </label>
        </div>
        <div class="modal-footer"><button type="submit" class="save-btn" id="saveProjectBtn">Save Project</button></div>
    </form>
</div>

<!-- Certificate Modal -->
<div class="modal" id="certificateModal" role="dialog" aria-modal="true" aria-labelledby="certificateModalTitle">
    <form class="modal-box" method="post" id="certificateForm" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= portfolioEsc($csrf) ?>">
        <input type="hidden" name="action" value="save_certificate">
        <input type="hidden" name="id" value="">
        <div class="modal-header">
            <h2 id="certificateModalTitle">Add Certificate</h2>
            <button type="button" class="close" onclick="portfolioClose('certificateModal')" aria-label="Close">×</button>
        </div>
        <div class="modal-content">
            <label>Certificate Name <span style="color:red; font-weight:bold;">*</span><input name="certificate_name" maxlength="150" placeholder="e.g., Google AI Essentials" required></label>
            <label>Issuing Organization <span style="color:red; font-weight:bold;">*</span><input name="issuer" maxlength="150" placeholder="e.g., Google, Coursera, AWS" required></label>
            <label>Issue Date <span style="color:red; font-weight:bold;">*</span><input name="issue_date" id="certIssueDate" type="date" required></label>
            <label>Expiration Date<input name="expiration_date" id="certExpDate" type="date"></label>
            <label>Skills Used (comma-separated)
                <input name="skills" maxlength="1500" placeholder="Python, TensorFlow, Machine Learning">
            </label>
            <label>Credential ID<input name="credential_id" maxlength="150" placeholder="e.g., AWS-12345"></label>
            <label>Credential URL<input name="credential_url" type="url" maxlength="500" placeholder="https://..."></label>
            <label>Certificate File (PDF or image)<input name="certificate_file" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp"></label>
            <p class="portfolio-field-hint">Maximum 5 MB. Supported: PDF, JPG, PNG, WebP. When editing, leave empty to keep the existing file.</p>
        </div>
        <div class="modal-footer"><button type="submit" class="save-btn">Save Certificate</button></div>
    </form>
</div>

<!-- Project View Modal -->
<div class="modal" id="projectViewModal" role="dialog" aria-modal="true" aria-labelledby="projectViewTitle">
    <div class="modal-box portfolio-detail">
        <div class="modal-header">
            <h2 id="projectViewTitle">Project Details</h2>
            <button class="close" type="button" onclick="portfolioClose('projectViewModal')">×</button>
        </div>
        <div class="modal-content" id="projectViewContent"></div>
    </div>
</div>

<!-- Certificate View Modal -->
<div class="modal" id="certificateViewModal" role="dialog" aria-modal="true" aria-labelledby="certificateViewTitle">
    <div class="modal-box portfolio-detail">
        <div class="modal-header">
            <h2 id="certificateViewTitle">Certificate Details</h2>
            <button class="close" type="button" onclick="portfolioClose('certificateViewModal')">×</button>
        </div>
        <div class="modal-content" id="certificateViewContent"></div>
    </div>
</div>

<!-- Internal Project Edit Modal -->
<div class="modal" id="internalEditModal" role="dialog" aria-modal="true" aria-labelledby="internalEditTitle">
    <form class="modal-box" method="post" id="internalEditForm">
        <input type="hidden" name="csrf" value="<?= portfolioEsc($csrf) ?>">
        <input type="hidden" name="action" value="save_internal">
        <input type="hidden" name="id" value="">
        <div class="modal-header">
            <h2 id="internalEditTitle">Edit Portfolio Display</h2>
            <button class="close" type="button" onclick="portfolioClose('internalEditModal')">×</button>
        </div>
        <div class="modal-content">
            <p>These edits affect your portfolio only, not the organization's project.</p>
            <label>Portfolio title <span style="color:red; font-weight:bold;">*</span><input name="title" maxlength="150" required></label>
            <label>Portfolio description <span style="color:red; font-weight:bold;">*</span><textarea name="description" maxlength="10000" required></textarea></label>
        </div>
        <div class="modal-footer"><button class="save-btn" type="submit">Save Changes</button></div>
    </form>
</div>

<script>
// --- Validation Helpers ---
const PORTFOLIO_HAS_LETTERS = /[A-Za-z]/;
const PORTFOLIO_MAX_BYTES = 5 * 1024 * 1024; // 5 MB

function failPortfolioField(el, message) {
    if (!el) return false;
    el.setCustomValidity(message);
    el.reportValidity();
    el.focus();
    return false;
}

function validatePortfolioTextInput(el, label, minLen, maxLen) {
    if (!el) return true;
    const val = (el.value || '').trim();
    if (val.length < minLen || val.length > maxLen) {
        return failPortfolioField(el, `${label} must be between ${minLen} and ${maxLen} characters.`);
    }
    if (!PORTFOLIO_HAS_LETTERS.test(val)) {
        return failPortfolioField(el, `${label} cannot contain only numbers or symbols; please include letters.`);
    }
    el.setCustomValidity('');
    return true;
}

function validatePortfolioTagsInput(el, label, required) {
    if (!el) return true;
    const raw = (el.value || '').trim();
    if (!raw) {
        if (required) {
            return failPortfolioField(el, `Please enter at least one ${label.toLowerCase()}.`);
        }
        el.setCustomValidity('');
        return true;
    }
    const items = raw.split(',').map(s => s.trim()).filter(Boolean);
    if (required && items.length === 0) {
        return failPortfolioField(el, `Please enter at least one valid ${label.toLowerCase()}.`);
    }
    for (const item of items) {
        if (item.length < 2 || item.length > 100 || !PORTFOLIO_HAS_LETTERS.test(item)) {
            return failPortfolioField(el, `${label} "${item}" must be 2–100 characters and include letters (not numbers only).`);
        }
    }
    el.setCustomValidity('');
    return true;
}

function validatePortfolioUrlInput(el, label) {
    if (!el) return true;
    const val = (el.value || '').trim();
    if (!val) {
        el.setCustomValidity('');
        return true;
    }
    try {
        const parsed = new URL(val);
        if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') {
            return failPortfolioField(el, `${label} must start with http:// or https://`);
        }
    } catch (err) {
        return failPortfolioField(el, `${label} must be a valid URL (e.g., https://...).`);
    }
    el.setCustomValidity('');
    return true;
}

function validatePortfolioFileInput(el, allowedExts, label) {
    if (!el || !el.files || el.files.length === 0) {
        if (el) el.setCustomValidity('');
        return true;
    }
    const file = el.files[0];
    if (file.size < 1 || file.size > PORTFOLIO_MAX_BYTES) {
        return failPortfolioField(el, `${label} must be greater than 0 bytes and no more than 5 MB.`);
    }
    const ext = (file.name.split('.').pop() || '').toLowerCase();
    if (!allowedExts.includes(ext)) {
        return failPortfolioField(el, `${label} must be one of: ${allowedExts.join(', ').toUpperCase()}.`);
    }
    el.setCustomValidity('');
    return true;
}

document.querySelectorAll('.modal input, .modal textarea, .modal select').forEach(el => {
    el.addEventListener('input', () => el.setCustomValidity(''));
    el.addEventListener('change', () => el.setCustomValidity(''));
});

// --- Dynamic Date & Field Rules for Projects ---
const pForm = document.getElementById('projectForm');
const pStatus = document.getElementById('projectStatusSelect');
const pStart = document.getElementById('projectStartDate');
const pEnd = document.getElementById('projectEndDate');
const pEndLabel = document.getElementById('projectEndDateLabel');

function updateProjectDateRules() {
    if (!pStatus || !pStart || !pEnd) return;
    
    if (pStatus.value === 'Completed') {
        pStart.required = true;
        pEnd.required = true;
        pEndLabel.style.display = 'block';
    } else {
        pStart.required = true;
        pEnd.required = false;
        pEnd.value = '';
        pEndLabel.style.display = 'none';
    }
}

if (pStatus) pStatus.addEventListener('change', updateProjectDateRules);
if (pStart) {
    pStart.addEventListener('change', function() {
        if (this.value) {
            pEnd.min = this.value;
            if (pEnd.value && pEnd.value < this.value) {
                pEnd.value = '';
            }
        } else {
            pEnd.min = '';
        }
    });
}

if (pForm) {
    pForm.addEventListener('submit', function(e) {
        if (!validatePortfolioTextInput(pForm.elements.title, 'Project Name', 2, 150) ||
            !validatePortfolioTextInput(pForm.elements.description, 'Description', 10, 10000) ||
            !validatePortfolioTagsInput(pForm.elements.technologies, 'Skill', true) ||
            !validatePortfolioUrlInput(pForm.elements.repository_url, 'Project URL') ||
            !validatePortfolioFileInput(pForm.elements.project_image, ['jpg', 'jpeg', 'png', 'webp'], 'Project Image')) {
            e.preventDefault();
            return;
        }
        if (!pStart.value) {
            failPortfolioField(pStart, 'Start Date is required.');
            e.preventDefault();
            return;
        }
        if (pStatus.value === 'Completed') {
            if (!pEnd.value) {
                failPortfolioField(pEnd, 'End Date is required when project status is Completed.');
                e.preventDefault();
                return;
            }
            if (pEnd.value < pStart.value) {
                failPortfolioField(pEnd, 'The End Date cannot be earlier than the Start Date.');
                e.preventDefault();
                return;
            }
        }
    });
}

// --- Dynamic Date & Field Rules for Certificates ---
const cForm = document.getElementById('certificateForm');
const cIssue = document.getElementById('certIssueDate');
const cExp = document.getElementById('certExpDate');

if (cIssue && cExp) {
    cIssue.addEventListener('change', function() {
        if (this.value) {
            cExp.min = this.value;
            if (cExp.value && cExp.value < this.value) {
                cExp.value = '';
            }
        } else {
            cExp.min = '';
        }
    });
}

if (cForm) {
    cForm.addEventListener('submit', function(e) {
        if (!validatePortfolioTextInput(cForm.elements.certificate_name, 'Certificate Name', 2, 150) ||
            !validatePortfolioTextInput(cForm.elements.issuer, 'Issuing Organization', 2, 150)) {
            e.preventDefault();
            return;
        }
        if (!cIssue.value) {
            failPortfolioField(cIssue, 'Issue Date is required.');
            e.preventDefault();
            return;
        }
        if (cExp.value && cExp.value < cIssue.value) {
            failPortfolioField(cExp, 'Expiration Date cannot be earlier than Issue Date.');
            e.preventDefault();
            return;
        }
        if (!validatePortfolioTagsInput(cForm.elements.skills, 'Skill', false)) {
            e.preventDefault();
            return;
        }
        const credIdEl = cForm.elements.credential_id;
        const credIdVal = (credIdEl.value || '').trim();
        if (credIdVal !== '' && (credIdVal.length < 2 || !PORTFOLIO_HAS_LETTERS.test(credIdVal))) {
            failPortfolioField(credIdEl, 'Credential ID must be at least 2 characters and include letters (not numbers only).');
            e.preventDefault();
            return;
        }
        if (!validatePortfolioUrlInput(cForm.elements.credential_url, 'Credential URL') ||
            !validatePortfolioFileInput(cForm.elements.certificate_file, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], 'Certificate File')) {
            e.preventDefault();
            return;
        }
    });
}

// --- Validation for Internal Project Display Modal ---
const iForm = document.getElementById('internalEditForm');
if (iForm) {
    iForm.addEventListener('submit', function(e) {
        if (!validatePortfolioTextInput(iForm.elements.title, 'Portfolio title', 2, 150) ||
            !validatePortfolioTextInput(iForm.elements.description, 'Portfolio description', 10, 10000)) {
            e.preventDefault();
        }
    });
}
// ----------------------------------------

function togglePortfolioSection(cardClass, btnId, expandText, collapseText) {
    const cards = document.querySelectorAll('.' + cardClass);
    const btn = document.getElementById(btnId);
    if (!cards.length || !btn) return;
    const isHidden = cards[0].classList.contains('portfolio-is-hidden');
    cards.forEach(card => card.classList.toggle('portfolio-is-hidden', !isHidden));
    btn.innerHTML = isHidden
        ? `<span>${collapseText}</span> <i class="fa-solid fa-arrow-up"></i>`
        : `<span>${expandText}</span> <i class="fa-solid fa-arrow-down"></i>`;
}

function portfolioText(value) { return document.createTextNode(String(value ?? '')); }

function portfolioDetailRow(label, value) {
    const row = document.createElement('div');
    row.className = 'portfolio-detail-row';
    const key = document.createElement('span');
    key.className = 'portfolio-detail-label';
    key.textContent = label;
    const content = document.createElement('span');
    content.className = 'portfolio-detail-value';
    content.textContent = String(value ?? 'Not specified');
    row.append(key, content);
    return row;
}

function portfolioViewProject(project) {
    const area = document.getElementById('projectViewContent');
    const isInternal = project.source === 'internal';
    area.replaceChildren();

    const source = document.createElement('span');
    source.className = 'portfolio-detail-source';
    source.textContent = isInternal ? 'SkillBridge organization project' : 'Personal project';
    area.append(source);

    const descriptionHeading = document.createElement('h3');
    descriptionHeading.className = 'portfolio-detail-heading';
    descriptionHeading.textContent = 'About this project';
    const description = document.createElement('p');
    description.className = 'portfolio-detail-description';
    description.textContent = project.description || 'No description provided.';
    area.append(descriptionHeading, description);

    const infoHeading = document.createElement('h3');
    infoHeading.className = 'portfolio-detail-heading';
    infoHeading.textContent = 'Project information';
    const info = document.createElement('div');
    info.className = 'portfolio-detail-info';
    info.append(portfolioDetailRow('Status', project.project_status));
    if (project.company) info.append(portfolioDetailRow('Organization', project.company));
    if (project.role) info.append(portfolioDetailRow('Role', project.role));
    if (project.progress !== undefined && project.progress !== null) {
        info.append(portfolioDetailRow('Progress', project.progress + '%'));
    }
    if (project.start_date) info.append(portfolioDetailRow('Started', project.start_date));
    if (project.end_date) info.append(portfolioDetailRow('Ended', project.end_date));
    area.append(infoHeading, info);

    if (project.technologies?.length) {
        const heading = document.createElement('h3');
        heading.className = 'portfolio-detail-heading';
        heading.textContent = 'Technologies used';
        const tags = document.createElement('div');
        tags.className = 'portfolio-detail-tags';
        project.technologies.forEach(technology => {
            const tag = document.createElement('span');
            tag.textContent = technology;
            tags.append(tag);
        });
        area.append(heading, tags);
    }

    if (project.repository_url && /^https?:\/\//i.test(project.repository_url)) {
        const link = document.createElement('a');
        link.className = 'portfolio-detail-link';
        link.href = project.repository_url;
        link.rel = 'noopener noreferrer';
        link.target = '_blank';
        link.textContent = 'View project repository ↗';
        area.append(link);
    }

    if (isInternal) {
        const viewLink = project.team_id ? 'view_team.php?id=' + project.team_id : 'view_project.php?id=' + project.organization_project_id;
        
        const internalBtn = document.createElement('a');
        internalBtn.className = 'btn-project';
        internalBtn.style.display = 'inline-flex';
        internalBtn.style.alignItems = 'center';
        internalBtn.style.justifyContent = 'center';
        internalBtn.style.gap = '8px';
        internalBtn.style.marginTop = '20px';
        internalBtn.style.padding = '12px 25px';
        internalBtn.style.backgroundColor = '#ff8a00';
        internalBtn.style.color = '#ffffff';
        internalBtn.style.borderRadius = '8px';
        internalBtn.style.fontWeight = '600';
        internalBtn.style.fontSize = '14px';
        internalBtn.style.textDecoration = 'none';
        internalBtn.href = viewLink;
        internalBtn.innerHTML = '<i class="fa-solid fa-eye"></i> View Project';
        area.append(internalBtn);
        
        const note = document.createElement('p');
        note.className = 'portfolio-detail-note';
        note.textContent = 'This is an organization-managed project. Your edits affect only how it appears in your portfolio.';
        area.append(note);
    }
    
    document.getElementById('projectViewTitle').textContent = project.title || 'Project details';
    const modal = document.getElementById('projectViewModal');
    modal.style.display = 'flex';
    area.scrollTop = 0;
}

function portfolioEditInternal(project) {
    const modal = document.getElementById('internalEditModal');
    const form = modal.querySelector('form');
    form.querySelectorAll('input, textarea').forEach(el => el.setCustomValidity(''));
    form.elements.id.value = project.id;
    form.elements.title.value = project.title || '';
    form.elements.description.value = project.description || '';
    modal.style.display = 'flex';
}

function portfolioViewCertificate(certificate) {
    const area = document.getElementById('certificateViewContent');
    area.replaceChildren();

    const details = document.createElement('div');
    details.className = 'portfolio-certificate-details';
    details.append(portfolioDetailRow('Issued by', certificate.issuer));
    details.append(portfolioDetailRow('Issue date', certificate.issue_date));
    if (certificate.expiration_date) {
        details.append(portfolioDetailRow('Expires', certificate.expiration_date));
    }
    if (certificate.credential_id) {
        details.append(portfolioDetailRow('Credential ID', certificate.credential_id));
    }
    if (certificate.skills?.length) {
        details.append(portfolioDetailRow('Skills used', certificate.skills.join(', ')));
    }
    area.append(details);

    const actions = document.createElement('div');
    actions.className = 'portfolio-certificate-links';

    function addCertificateLink(href, title, iconClass, secondary = false) {
        if (!/^https?:\/\//i.test(href)) return;
        const link = document.createElement('a');
        link.href = href;
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        link.className = 'portfolio-certificate-link' + (secondary ? ' is-secondary' : '');
        const icon = document.createElement('i');
        icon.className = 'fa-solid ' + iconClass;
        icon.setAttribute('aria-hidden', 'true');
        link.append(icon, document.createTextNode(title));
        actions.append(link);
    }

    if (certificate.credential_url) {
        addCertificateLink(certificate.credential_url, 'Verify credential', 'fa-arrow-up-right-from-square');
    }

    if (certificate.preview_url) {
        const url = certificate.preview_url;
        const isPdf = url.toLowerCase().split('?')[0].endsWith('.pdf');
        const preview = document.createElement('section');
        preview.className = 'portfolio-certificate-document';
        const heading = document.createElement('h3');
        heading.textContent = 'Certificate preview';
        preview.append(heading);

        if (isPdf) {
            const frame = document.createElement('iframe');
            frame.src = url + (url.includes('#') ? '' : '#page=1&toolbar=1&navpanes=0');
            frame.title = 'PDF preview of ' + (certificate.certificate_name || 'certificate');
            frame.className = 'portfolio-certificate-preview is-pdf';
            frame.loading = 'lazy';
            preview.append(frame);
        } else {
            const img = document.createElement('img');
            img.src = url;
            img.alt = 'Certificate preview';
            img.className = 'portfolio-certificate-preview is-image';
            img.loading = 'lazy';
            preview.append(img);
        }
        area.append(preview);
        addCertificateLink(url, isPdf ? 'Open full PDF' : 'Open full image', 'fa-arrow-up-right-from-square', true);
    } else {
        const missing = document.createElement('p');
        missing.className = 'portfolio-preview-notice';
        missing.textContent = 'No preview file is available for this certificate. You can upload a new one by editing it.';
        area.append(missing);
    }

    if (actions.childElementCount) area.append(actions);
    document.getElementById('certificateViewTitle').textContent = certificate.certificate_name || 'Certificate details';
    const modal = document.getElementById('certificateViewModal');
    modal.style.display = 'flex';
    area.scrollTop = 0;
}

function portfolioOpen(id) {
    const modal = document.getElementById(id);
    const form = modal.querySelector('form');
    form.reset();
    form.querySelectorAll('input, textarea, select').forEach(el => el.setCustomValidity(''));
    modal.querySelector('[name="id"]').value = '';
    modal.querySelector('h2').textContent = id === 'projectModal' ? 'Add Project' : 'Add Certificate';
    modal.style.display = 'flex';
    
    if (id === 'projectModal') {
        updateProjectDateRules();
    }
    if (id === 'certificateModal' && cExp) {
        cExp.min = '';
    }
}

function portfolioClose(id) {
    document.getElementById(id).style.display = 'none';
}

function portfolioEditProject(project) {
    portfolioOpen('projectModal');
    const modal = document.getElementById('projectModal');
    modal.querySelector('h2').textContent = 'Edit Project';
    const form = modal.querySelector('form');
    for (const name of ['title', 'description', 'repository_url', 'project_status', 'start_date', 'end_date']) {
        if (form.elements[name]) {
            form.elements[name].value = project[name] || '';
        }
    }
    form.elements.id.value = project.portfolio_project_id;
    form.elements.technologies.value = (project.technologies || []).join(', ');
    
    updateProjectDateRules();
    
    if (project.start_date) {
        document.getElementById('projectEndDate').min = project.start_date;
    }
}

function portfolioEditCertificate(certificate) {
    portfolioOpen('certificateModal');
    const modal = document.getElementById('certificateModal');
    modal.querySelector('h2').textContent = 'Edit Certificate';
    const form = modal.querySelector('form');
    for (const name of ['certificate_name', 'issuer', 'issue_date', 'expiration_date', 'credential_id', 'credential_url']) {
        form.elements[name].value = certificate[name] || '';
    }
    form.elements.skills.value = (certificate.skills || []).join(', ');
    form.elements.id.value = certificate.certificate_id;
    if (certificate.issue_date && cExp) {
        cExp.min = certificate.issue_date;
    }
}

function portfolioViewFeedback(fb) {
    const area = document.getElementById('feedbackViewContent');
    area.replaceChildren();

    const info = document.createElement('div');
    info.className = 'portfolio-detail-info';
    info.style.marginBottom = '20px';
    
    if (fb.company_logo) {
        const logoImg = document.createElement('img');
        logoImg.src = '../../' + fb.company_logo;
        logoImg.style.width = '60px';
        logoImg.style.height = '60px';
        logoImg.style.borderRadius = '8px';
        logoImg.style.objectFit = 'cover';
        logoImg.style.marginBottom = '10px';
        area.append(logoImg);
    }
    
    info.append(portfolioDetailRow('Organization', fb.company));
    info.append(portfolioDetailRow('Project', fb.project_title));
    info.append(portfolioDetailRow('Role', fb.role || 'Team Member'));
    info.append(portfolioDetailRow('Rating', Number(fb.rating || 5).toFixed(1) + ' / 5.0'));
    if (fb.created_at) {
        info.append(portfolioDetailRow('Date', new Date(fb.created_at).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' })));
    }
    area.append(info);

    const heading = document.createElement('h3');
    heading.className = 'portfolio-detail-heading';
    heading.textContent = 'Written feedback';
    
    const text = document.createElement('blockquote');
    text.style.margin = '0';
    text.style.color = '#334155';
    text.style.fontSize = '15px';
    text.style.lineHeight = '1.7';
    text.style.background = '#f8fafc';
    text.style.padding = '18px';
    text.style.borderRadius = '10px';
    text.style.borderLeft = '4px solid #ff8a00';
    text.style.fontStyle = 'italic';
    text.textContent = '"' + (fb.feedback_text || '') + '"';

    area.append(heading, text);

    document.getElementById('feedbackViewTitle').textContent = 'Feedback from ' + (fb.company || 'Organization');
    const modal = document.getElementById('feedbackViewModal');
    modal.style.display = 'flex';
    area.scrollTop = 0;
}

document.querySelectorAll('.portfolio-toast').forEach(toast => {
    let timer;
    function dismiss() {
        clearTimeout(timer);
        if (toast.classList.contains('is-hiding')) return;
        toast.classList.add('is-hiding');
        toast.addEventListener('transitionend', () => toast.remove(), { once: true });
        setTimeout(() => toast.remove(), 350);
    }
    toast.querySelector('.portfolio-toast-close').addEventListener('click', dismiss);
    timer = setTimeout(dismiss, Number(toast.dataset.timeout) || 4500);
});

for (const modal of document.querySelectorAll('.modal')) {
    modal.addEventListener('click', event => {
        if (event.target === modal) modal.style.display = 'none';
    });
}

document.addEventListener('keydown', event => {
    if (event.key === 'Escape') document.querySelectorAll('.modal').forEach(modal => modal.style.display = 'none');
});
</script>

<!-- Feedback View Modal -->
<div class="modal" id="feedbackViewModal" role="dialog" aria-modal="true" aria-labelledby="feedbackViewTitle">
    <div class="modal-box portfolio-detail" style="max-width: 600px;">
        <div class="modal-header">
            <h2 id="feedbackViewTitle">Organization Feedback</h2>
            <button class="close" type="button" onclick="portfolioClose('feedbackViewModal')">×</button>
        </div>
        <div class="modal-content" id="feedbackViewContent"></div>
    </div>
</div>

<?php include __DIR__ . '/../../Includes/actor_layout/actor_footer.php'; ?>