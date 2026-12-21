<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "../../Config/db.php";

function pubEsc($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function pubUrl($url): string {
    $clean = trim((string) ($url ?? ''));
    if ($clean === '') {
        return '';
    }
    if (!preg_match('#^https?://#i', $clean)) {
        $clean = 'https://' . $clean;
    }
    return filter_var($clean, FILTER_VALIDATE_URL) ? $clean : '';
}

function pubSafeFile($path): string {
    $clean = basename(str_replace('\\', '/', (string) ($path ?? '')));
    return ($clean === '' || $clean === '.' || $clean === '..') ? '' : $clean;
}

$email = trim((string) ($_GET['email'] ?? ''));
if ($email === '') {
    die("Invalid profile link");
}

$stmt = $conn->prepare("SELECT * FROM student WHERE Email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    die("Student not found");
}

// Fetch skills
$skills = [];
$q = $conn->prepare("SELECT * FROM skills WHERE Email=? ORDER BY percentage DESC");
$q->bind_param("s", $email);
$q->execute();
$res = $q->get_result();
while ($row = $res->fetch_assoc()) {
    $skills[] = $row;
}
$q->close();

// Fetch portfolios (with deduplication by portfolio_project_id or title)
$portfolios = [];
$seenPortfolioIds = [];
$q = $conn->prepare("SELECT * FROM student_portfolio_projects WHERE student_email=? ORDER BY start_date DESC");
$q->bind_param("s", $email);
$q->execute();
$res = $q->get_result();
while ($row = $res->fetch_assoc()) {
    $pid = $row['portfolio_project_id'] ?? null;
    $pkey = $pid ? 'id_' . $pid : 'title_' . strtolower(trim($row['title'] ?? ''));
    if (!isset($seenPortfolioIds[$pkey])) {
        $seenPortfolioIds[$pkey] = true;
        $portfolios[] = $row;
    }
}
$q->close();

// Fetch Internal Projects (Completed, with deduplication)
$internal_projects = [];
$seenInternalIds = [];
$q = $conn->prepare("
    SELECT sp.student_project_id, p.title, p.description, org.Name AS company, sp.role, p.icon, sp.progress, p.status,
           (SELECT GROUP_CONCAT(ps.skill_name ORDER BY ps.skill_name SEPARATOR ', ') FROM project_skills ps WHERE ps.project_id = p.id) AS tech_stack
    FROM student_projects sp
    JOIN projects p ON p.id = sp.project_id
    LEFT JOIN organization org ON org.Email = p.organization_email
    WHERE sp.Email = ?
    AND (LOWER(sp.status) IN ('completed', 'complete', 'done') OR LOWER(p.status) IN ('completed', 'complete', 'done'))
");
$q->bind_param("s", $email);
$q->execute();
$res = $q->get_result();
while ($row = $res->fetch_assoc()) {
    $spId = $row['student_project_id'] ?? null;
    $skey = $spId ? 'id_' . $spId : 'title_' . strtolower(trim($row['title'] ?? ''));
    if (!isset($seenInternalIds[$skey])) {
        $seenInternalIds[$skey] = true;
        $internal_projects[] = $row;
    }
}
$q->close();

// Fetch Certificates (with deduplication)
$certificates = [];
$seenCertIds = [];
$q = $conn->prepare("SELECT * FROM certificates WHERE Email=? ORDER BY issue_date DESC");
$q->bind_param("s", $email);
$q->execute();
$res = $q->get_result();
while ($row = $res->fetch_assoc()) {
    $cid = $row['certificate_id'] ?? null;
    $ckey = $cid ? 'id_' . $cid : 'name_' . strtolower(trim($row['certificate_name'] ?? ''));
    if (!isset($seenCertIds[$ckey])) {
        $seenCertIds[$ckey] = true;
        $certificates[] = $row;
    }
}
$q->close();

// Fetch Feedback & Recommendations from project_feedback schema (with deduplication by feedback id)
$feedbacks = [];
$seenFbIds = [];
$avg_rating = 0.0;
$total_rating = 0.0;

try {
    $sql = "SELECT pf.id, pf.rating, pf.summary AS feedback_text, pf.created_at,
                   COALESCE(tm.role, 'Team Member') AS role,
                   COALESCE(org.Name, 'Organization') AS company,
                   COALESCE(p.title, 'SkillBridge Project') AS project_title,
                   org.logo AS company_logo
            FROM project_feedback pf
            INNER JOIN org_teams t ON t.id = pf.team_id
            INNER JOIN org_team_members tm ON tm.team_id = t.id
            INNER JOIN projects p ON p.id = t.project_id
            LEFT JOIN organization org ON org.Email = p.organization_email
            WHERE LOWER(TRIM(tm.Email)) = LOWER(TRIM(?))
            ORDER BY pf.created_at DESC, pf.id DESC";

    $q = $conn->prepare($sql);
    if ($q) {
        $q->bind_param("s", $email);
        $q->execute();
        $res = $q->get_result();
        while ($row = $res->fetch_assoc()) {
            $fbid = $row['id'] ?? null;
            $fbkey = $fbid ? 'id_' . $fbid : 'text_' . md5($row['feedback_text'] ?? '');
            if (!isset($seenFbIds[$fbkey])) {
                $seenFbIds[$fbkey] = true;
                $feedbacks[] = $row;
                $total_rating += (float) $row['rating'];
            }
        }
        $q->close();
    }
} catch (Throwable $e) {
    error_log('Public profile feedback load error: ' . $e->getMessage());
}

if (count($feedbacks) > 0) {
    $avg_rating = round($total_rating / count($feedbacks), 1);
}

// Record Profile View (skip if it's the student themselves viewing it)
if (session_status() === PHP_SESSION_NONE) {
    session_name('skill_bridge_sess');
    session_start();
}
$sessionEmail = '';
if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
    $sessionEmail = trim((string) ($_SESSION['user']['Email'] ?? $_SESSION['user']['email'] ?? ''));
}
if ($sessionEmail === '' || strcasecmp($sessionEmail, $email) !== 0) {
    $q = $conn->prepare("INSERT INTO student_profile_views (student_email) VALUES (?)");
    if ($q) {
        $q->bind_param("s", $email);
        $q->execute();
        $q->close();
    }
}

$rawName = (string) ($student['Name'] ?? 'Unknown');
$name = pubEsc($rawName);
$nameParts = preg_split('/\s+/', trim($rawName)) ?: ['S'];
$initials = strtoupper(mb_substr($nameParts[0] ?? 'S', 0, 1) . mb_substr($nameParts[1] ?? '', 0, 1));
if (strlen($initials) < 2 && mb_strlen($rawName) >= 2) {
    $initials = strtoupper(mb_substr($rawName, 0, 2));
}

$photoUrl = '';
$cleanPhoto = pubSafeFile($student['profile_image'] ?? '');
if ($cleanPhoto !== '') {
    if (is_file(__DIR__ . '/../../Assets/Images/Student/Profile/' . $cleanPhoto)) {
        $photoUrl = '../../Assets/Images/Student/Profile/' . rawurlencode($cleanPhoto);
    } elseif (is_file(__DIR__ . '/../../Assets/Images/Student/' . $cleanPhoto)) {
        $photoUrl = '../../Assets/Images/Student/' . rawurlencode($cleanPhoto);
    }
}

$githubUrl   = pubUrl($student['github'] ?? '');
$linkedinUrl = pubUrl($student['linkedin'] ?? '');
$websiteUrl  = pubUrl($student['website'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $name ?> | SkillBridge Public Profile</title>
    <link rel="icon" type="image/png" href="../../Assets/Images/logo.png">
    <link rel="stylesheet" href="../../Assets/CSS/Student/public_profile.css?v=<?= time() ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <div class="public-profile-container">

        <div class="card profile-header-card" style="position: relative;">
            <button type="button" class="share-header-btn" onclick="sharePublicProfile()">
                <i class="fa-solid fa-share-nodes"></i> Share Profile
            </button>

            <div class="avatar-container">
                <?php if ($photoUrl !== ''): ?>
                    <img src="<?= pubEsc($photoUrl) ?>" alt="<?= $name ?>">
                <?php else: ?>
                    <div class="avatar-initials"><?= pubEsc($initials) ?></div>
                <?php endif; ?>
            </div>
            <div class="profile-info" style="flex: 1;">
                <div class="profile-name-row">
                    <h1><?= $name ?></h1>
                </div>
                <p class="subtitle" style="margin-bottom: 12px;">
                    <?php if (!empty($student['degree'])): ?>
                        <?= pubEsc($student['degree']) ?>
                        <?= !empty($student['year']) ? '&bull; Year ' . pubEsc($student['year']) : '' ?>
                        <br>
                    <?php endif; ?>
                    <?= pubEsc($student['University'] ?? 'University not specified') ?>
                </p>

                <!-- Prominent Rating Badge -->
                <div class="public-rating-banner">
                    <span class="rating-stars">
                        <?php
                        $display_rating = count($feedbacks) > 0 ? $avg_rating : 0.0;
                        $full_stars = (int) floor($display_rating);
                        $half_star = ($display_rating - $full_stars) >= 0.5 ? 1 : 0;
                        $empty_stars = 5 - $full_stars - $half_star;

                        echo str_repeat('<i class="fa-solid fa-star"></i>', $full_stars);
                        if ($half_star) echo '<i class="fa-solid fa-star-half-stroke"></i>';
                        echo str_repeat('<i class="fa-regular fa-star"></i>', $empty_stars);
                        ?>
                    </span>
                    <?php if (count($feedbacks) > 0): ?>
                        <strong class="rating-score-text"><?= number_format($avg_rating, 1) ?> out of 5</strong>
                    <?php else: ?>
                        <strong class="rating-score-text">No ratings yet</strong>
                        <span class="rating-count-text">(0 out of 5)</span>
                    <?php endif; ?>
                </div>

                <div class="social-links">
                    <?php if ($githubUrl !== ''): ?>
                        <a href="<?= pubEsc($githubUrl) ?>" target="_blank" rel="noopener noreferrer" class="social-btn"><i class="fa-brands fa-github"></i> GitHub</a>
                    <?php endif; ?>
                    <?php if ($linkedinUrl !== ''): ?>
                        <a href="<?= pubEsc($linkedinUrl) ?>" target="_blank" rel="noopener noreferrer" class="social-btn"><i class="fa-brands fa-linkedin"></i> LinkedIn</a>
                    <?php endif; ?>
                    <?php if ($websiteUrl !== ''): ?>
                        <a href="<?= pubEsc($websiteUrl) ?>" target="_blank" rel="noopener noreferrer" class="social-btn"><i class="fa-solid fa-globe"></i> Website</a>
                    <?php endif; ?>
                    <a href="mailto:<?= pubEsc($student['Email']) ?>" class="social-btn"><i class="fa-regular fa-envelope"></i> Email</a>
                </div>
            </div>
        </div>

        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fa-solid fa-bolt"></i></div>
                <div class="stat-text">
                    <span class="stat-label">SKILLS</span>
                    <span class="stat-value"><?= count($skills) ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="fa-regular fa-window-maximize"></i></div>
                <div class="stat-text">
                    <span class="stat-label">PORTFOLIO</span>
                    <span class="stat-value"><?= count($portfolios) ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon grey"><i class="fa-solid fa-briefcase"></i></div>
                <div class="stat-text">
                    <span class="stat-label">PROJECTS</span>
                    <span class="stat-value"><?= count($internal_projects) ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange"><i class="fa-solid fa-award"></i></div>
                <div class="stat-text">
                    <span class="stat-label">CERTIFICATES</span>
                    <span class="stat-value"><?= count($certificates) ?></span>
                </div>
            </div>
        </div>

        <div class="card about-card">
            <h3 class="card-title"><i class="fa-regular fa-user"></i> ABOUT</h3>
            <p class="about-text"><?= nl2br(pubEsc($student['bio'] ?? 'No information provided yet.')) ?></p>
        </div>

        <div class="card skills-card">
            <h3 class="card-title"><i class="fa-solid fa-bolt"></i> SKILLS</h3>
            <?php if (empty($skills)): ?>
                <p class="empty-text">No skills added yet.</p>
            <?php else: ?>
                <div class="skills-list">
                    <?php foreach ($skills as $skill): ?>
                        <div class="skill-item">
                            <span class="skill-name"><?= pubEsc($skill['skill_name']) ?></span>
                            <span class="skill-level"><?= pubEsc($skill['level']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php
        $all_projects = [];
        foreach ($internal_projects as $proj) {
            $proj['type'] = 'internal';
            $all_projects[] = $proj;
        }
        foreach ($portfolios as $proj) {
            $proj['type'] = 'portfolio';
            $all_projects[] = $proj;
        }
        ?>

        <?php if (!empty($all_projects)): ?>
        <div class="card projects-card">
            <div class="card-header-flex">
                <h2>Projects (<?= count($all_projects) ?>)</h2>
            </div>

            <div class="linkedin-projects-list">
                <?php foreach ($all_projects as $idx => $proj):
                    $projHiddenClass = $idx >= 5 ? 'pub-is-hidden extra-pub-project' : '';
                ?>
                    <?php if ($proj['type'] === 'internal'):
                        $techs = array_values(array_filter(array_map('trim', explode(',', (string) ($proj['tech_stack'] ?? '')))));
                        $projData = [
                            'title' => $proj['title'],
                            'description' => $proj['description'],
                            'organization' => $proj['company'],
                            'role' => $proj['role'],
                            'status' => 'Completed',
                            'progress' => (int) ($proj['progress'] ?? 0),
                            'technologies' => $techs
                        ];

                        $displayTech = "";
                        if (count($techs) > 0) {
                            if (count($techs) > 2) {
                                $displayTech = pubEsc($techs[0]) . ", " . pubEsc($techs[1]) . " and " . (count($techs) - 2) . " skill" . ((count($techs) - 2) > 1 ? "s" : "");
                            } else {
                                $displayTech = pubEsc(implode(', ', $techs));
                            }
                        }
                        $iconFile = pubSafeFile($proj['icon'] ?? '');
                    ?>
                        <div class="linkedin-project-item <?= $projHiddenClass ?>">
                            <div class="project-thumb">
                                <div class="linkedin-project-image-placeholder">
                                    <?php if ($iconFile !== ''): ?>
                                        <img src="../../Assets/Images/Projects/<?= pubEsc(rawurlencode($iconFile)) ?>" alt="Project Cover" onerror="this.style.display='none'">
                                    <?php else: ?>
                                        <div style="background:#f1f5f9;width:100%;height:100%;"></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="project-content">
                                <h3><?= pubEsc($proj['title']) ?></h3>
                                <p class="project-date">SkillBridge Internal Project</p>
                                <p class="project-desc">
                                    <?= pubEsc(mb_strimwidth((string) ($proj['description'] ?? ''), 0, 160, '...')) ?>
                                    <button type="button" class="view-internal-btn" data-project="<?= pubEsc(json_encode($projData, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>">... more</button>
                                </p>

                                <?php if ($displayTech !== ''): ?>
                                <p class="project-skills-list">
                                    <i class="fa-regular fa-gem"></i> <strong><?= $displayTech ?></strong>
                                </p>
                                <?php endif; ?>

                                <?php if (!empty($proj['company'])): ?>
                                <p class="project-association">
                                    <img src="../../Assets/Images/logo.png" alt="Icon" onerror="this.style.display='none'"> Associated with <?= pubEsc($proj['company']) ?>
                                </p>
                                <?php endif; ?>
                            </div>
                        </div>

                    <?php else:
                        $techQ = $conn->prepare("SELECT t.technology_name FROM student_technologies t JOIN student_portfolio_project_technologies pt ON pt.technology_id = t.technology_id WHERE pt.portfolio_project_id = ?");
                        $techQ->bind_param("i", $proj['portfolio_project_id']);
                        $techQ->execute();
                        $techRes = $techQ->get_result();
                        $techs = [];
                        while ($tr = $techRes->fetch_assoc()) {
                            $techs[] = $tr['technology_name'];
                        }
                        $techQ->close();

                        $displayTech = "";
                        if (count($techs) > 0) {
                            if (count($techs) > 2) {
                                $displayTech = pubEsc($techs[0]) . ", " . pubEsc($techs[1]) . " and " . (count($techs) - 2) . " skill" . ((count($techs) - 2) > 1 ? "s" : "");
                            } else {
                                $displayTech = pubEsc(implode(', ', $techs));
                            }
                        }

                        $startFormat = '';
                        if (!empty($proj['start_date'])) {
                            $startFormat = date('M Y', strtotime($proj['start_date']));
                            if (!empty($proj['end_date'])) {
                                $startFormat .= ' - ' . date('M Y', strtotime($proj['end_date']));
                            } else {
                                $startFormat .= ' - Present';
                            }
                        }
                        $repoUrl = pubUrl($proj['repository_url'] ?? '');
                        $projImg = pubSafeFile($proj['project_image'] ?? '');
                    ?>
                        <div class="linkedin-project-item <?= $projHiddenClass ?>">
                            <div class="project-thumb">
                                <div class="linkedin-project-image-placeholder">
                                    <?php if ($projImg !== ''): ?>
                                        <img src="../../Assets/Images/Student/Portfolio/<?= pubEsc(rawurlencode($projImg)) ?>" alt="Project Cover" onerror="this.style.display='none'">
                                    <?php else: ?>
                                        <div style="background:#f1f5f9;width:100%;height:100%;"></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="project-content">
                                <h3><?= pubEsc($proj['title']) ?></h3>
                                <?php if ($startFormat !== ''): ?>
                                    <p class="project-date"><?= pubEsc($startFormat) ?></p>
                                <?php endif; ?>
                                <p class="project-desc">
                                    <?= pubEsc(mb_strimwidth((string) ($proj['description'] ?? ''), 0, 160, '...')) ?>
                                </p>

                                <?php if ($displayTech !== ''): ?>
                                <p class="project-skills-list">
                                    <i class="fa-regular fa-gem"></i> <strong><?= $displayTech ?></strong>
                                </p>
                                <?php endif; ?>

                                <?php if ($repoUrl !== ''): ?>
                                <div style="margin-top: 12px;">
                                    <a href="<?= pubEsc($repoUrl) ?>" target="_blank" rel="noopener noreferrer" class="linkedin-outline-btn">
                                        Show project <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                    </a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php if (count($all_projects) > 5): ?>
                    <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #e2e8f0; text-align: center;">
                        <button type="button" class="view-internal-btn" id="pubToggleProjBtn" onclick="togglePublicItems('extra-pub-project', 'pubToggleProjBtn', 'Show all <?= count($all_projects) ?> projects', 'Show less projects')" style="font-size: 15px; color: #64748b; margin: 0;">
                            <span>Show all <?= count($all_projects) ?> projects</span> <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($certificates)): ?>
        <div class="card certificates-card">
            <div class="card-header-flex">
                <h2>Licenses &amp; certifications</h2>
            </div>
            <div class="linkedin-projects-list">
                <?php foreach ($certificates as $cert):
                    $cleanCert = pubSafeFile($cert['certificate_file'] ?? '');
                    $fileUrl = $cleanCert !== '' ? '../../Assets/Images/Student/Certificate/' . rawurlencode($cleanCert) : '';
                    $credUrl = pubUrl($cert['credential_url'] ?? '');
                ?>
                    <div class="linkedin-project-item">
                        <div class="project-thumb">
                            <div class="linkedin-project-image-placeholder cert-placeholder" style="background:#ffffff; border: 1px solid #e2e8f0; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                                <i class="fa-solid fa-building-columns" style="color:#94a3b8;font-size:26px;"></i>
                            </div>
                        </div>
                        <div class="project-content">
                            <h3><?= pubEsc($cert['certificate_name']) ?></h3>
                            <p class="project-date" style="color:#000;font-weight:400;margin-bottom:4px;"><?= pubEsc($cert['issuer']) ?></p>
                            <p class="project-date">Issued <?= pubEsc($cert['issue_date']) ?></p>

                            <?php if (!empty($cert['credential_id'])): ?>
                                <p class="project-date" style="margin-top:4px;">Credential ID <?= pubEsc($cert['credential_id']) ?></p>
                            <?php endif; ?>

                            <div style="display:flex; gap: 10px; margin-top: 12px; flex-wrap:wrap;">
                                <?php if ($credUrl !== ''): ?>
                                    <a href="<?= pubEsc($credUrl) ?>" target="_blank" rel="noopener noreferrer" class="linkedin-outline-btn">
                                        Show credential <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                    </a>
                                <?php endif; ?>

                                <?php if ($fileUrl !== ''): ?>
                                    <?php $isPdf = strtolower(pathinfo($cleanCert, PATHINFO_EXTENSION)) === 'pdf'; ?>
                                    <button type="button" class="linkedin-outline-btn view-cert-btn" data-url="<?= pubEsc($fileUrl) ?>" data-type="<?= $isPdf ? 'pdf' : 'image' ?>">
                                        View Certificate
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- REVIEWS & FEEDBACK SECTION -->
        <div class="card feedback-card">
            <div class="card-header-flex">
                <h2>Reviews &amp; Feedback (<?= count($feedbacks) ?>)</h2>
                <?php if (count($feedbacks) > 0): ?>
                    <span class="public-rating-pill">
                        <i class="fa-solid fa-star" style="color:#f59e0b;"></i> <?= number_format($avg_rating, 1) ?> out of 5
                    </span>
                <?php endif; ?>
            </div>
            <?php if (!empty($feedbacks)): ?>
                <div class="linkedin-projects-list">
                    <?php foreach ($feedbacks as $idx => $fb):
                        $fbHiddenClass = $idx >= 3 ? 'pub-is-hidden extra-pub-feedback' : '';

                        $compName = trim((string) ($fb['company'] ?? 'Organization'));
                        $nameParts = preg_split('/\s+/', $compName) ?: ['O'];
                        $compInitials = strtoupper(mb_substr($nameParts[0], 0, 1));
                        if (count($nameParts) > 1 && !empty($nameParts[1])) {
                            $compInitials .= strtoupper(mb_substr($nameParts[1], 0, 1));
                        } elseif (mb_strlen($compName) > 1) {
                            $compInitials = strtoupper(mb_substr($compName, 0, 2));
                        }
                        $logoFile = pubSafeFile($fb['company_logo'] ?? '');
                    ?>
                        <div class="linkedin-project-item <?= $fbHiddenClass ?>">
                            <div class="project-thumb" style="width: 50px;">
                                <div class="linkedin-project-image-placeholder cert-placeholder" style="background:transparent; border:none; width:50px; height:50px; border-radius:10px; box-shadow:none; overflow:hidden;">
                                    <?php if ($logoFile !== ''): ?>
                                        <img src="../../Assets/Uploads/org_logos/<?= pubEsc(rawurlencode($logoFile)) ?>" alt="Logo" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.style.display='none'">
                                    <?php else: ?>
                                        <div style="width:100%; height:100%; background:#0f766e; color:white; display:flex; align-items:center; justify-content:center; font-weight:bold; font-size:18px; border-radius:10px;">
                                            <?= pubEsc($compInitials) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="project-content">
                                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:8px;">
                                    <div>
                                        <h3 style="display:flex; align-items:center; gap:8px;">
                                            <?= pubEsc($fb['company']) ?>
                                            <span style="font-size:12px; font-weight:500; color:#64748b; background:#f1f5f9; padding:2px 8px; border-radius:12px;">Organization</span>
                                        </h3>
                                        <p class="project-date" style="margin-bottom:6px;">
                                            Project: <strong><?= pubEsc($fb['project_title']) ?></strong>
                                            <?php if (!empty($fb['role'])): ?> &bull; Role: <?= pubEsc($fb['role']) ?><?php endif; ?>
                                            &bull; <?= date('M d, Y', strtotime($fb['created_at'])) ?>
                                        </p>
                                    </div>
                                    <div style="display:inline-flex; align-items:center; gap:6px; background:#fffbeb; border:1px solid #fde68a; padding:4px 10px; border-radius:999px; font-size:13px; font-weight:700; color:#92400e;">
                                        <span style="color:#f59e0b;">
                                            <?php
                                            $r = (float) $fb['rating'];
                                            $full = (int) floor($r);
                                            $half = ($r - $full) >= 0.5 ? 1 : 0;
                                            $empty = 5 - $full - $half;
                                            echo str_repeat('<i class="fa-solid fa-star"></i>', $full);
                                            if ($half) echo '<i class="fa-solid fa-star-half-stroke"></i>';
                                            echo str_repeat('<i class="fa-regular fa-star"></i>', $empty);
                                            ?>
                                        </span>
                                        <span><?= number_format($r, 1) ?> / 5</span>
                                    </div>
                                </div>

                                <p class="project-desc" style="font-style:italic; margin-top:8px; background:#f8fafc; padding:12px 14px; border-left:3px solid #0f766e; border-radius:0 8px 8px 0;">
                                    "<?= nl2br(pubEsc($fb['feedback_text'])) ?>"
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <?php if (count($feedbacks) > 3): ?>
                        <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #e2e8f0; text-align: center;">
                            <button type="button" class="view-internal-btn" id="pubToggleFbBtn" onclick="togglePublicItems('extra-pub-feedback', 'pubToggleFbBtn', 'Show all <?= count($feedbacks) ?> reviews', 'Show less reviews')" style="font-size: 15px; color: #64748b; margin: 0;">
                                <span>Show all <?= count($feedbacks) ?> reviews</span> <i class="fa-solid fa-arrow-right"></i>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <p class="empty-text">No organization feedback or reviews yet.</p>
            <?php endif; ?>
        </div>

    </div>

    <!-- Internal Project Details Modal -->
    <div class="modal-overlay" id="publicProjectModal" style="display:none;">
        <div class="modal-card">
            <div class="modal-header">
                <h2 id="pubModalTitle">Project Title</h2>
                <button type="button" class="modal-close" id="pubModalClose"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="modal-body">
                <h3>About this project</h3>
                <p id="pubModalDesc" class="modal-desc"></p>

                <h3>Project information</h3>
                <div class="modal-info-grid">
                    <div class="info-box">
                        <span class="info-label">Status</span>
                        <strong id="pubModalStatus"></strong>
                    </div>
                    <div class="info-box">
                        <span class="info-label">Organization</span>
                        <strong id="pubModalOrg"></strong>
                    </div>
                    <div class="info-box">
                        <span class="info-label">Role</span>
                        <strong id="pubModalRole"></strong>
                    </div>
                    <div class="info-box">
                        <span class="info-label">Progress</span>
                        <strong id="pubModalProgress"></strong>
                    </div>
                </div>

                <h3>Technologies used</h3>
                <div class="modal-tags" id="pubModalTags"></div>

                <div class="modal-note">
                    This is an organization-managed project. Your edits affect only how it appears in your portfolio.
                </div>
            </div>
        </div>
    </div>

    <!-- Certificate File Modal -->
    <div class="modal-overlay" id="publicCertModal" style="display:none;">
        <div class="modal-card" style="width: min(800px, 100%);">
            <div class="modal-header">
                <h2 style="font-size:20px;">Certificate Preview</h2>
                <button type="button" class="modal-close" id="pubCertModalClose"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="modal-body" id="pubCertModalBody" style="padding: 0; display:flex; justify-content:center; align-items:center; background:#f1f5f9; min-height:400px;">
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div id="publicToast" style="position:fixed; top:20px; right:20px; background:#fff; border-left:4px solid #10b981; padding:12px 20px; border-radius:8px; box-shadow:0 10px 25px rgba(0,0,0,0.1); display:flex; align-items:center; gap:12px; transform:translateX(150%); opacity:0; transition:0.3s cubic-bezier(0.4, 0, 0.2, 1); z-index:9999;">
        <i class="fa-solid fa-circle-check" style="color:#10b981; font-size:20px;"></i>
        <span id="publicToastMsg" style="color:#0f172a; font-weight:600; font-size:14px;"></span>
    </div>

    <script>
        function togglePublicItems(itemClass, btnId, expandText, collapseText) {
            const items = document.querySelectorAll('.' + itemClass);
            const btn = document.getElementById(btnId);
            if (!items.length || !btn) return;
            const isHidden = items[0].classList.contains('pub-is-hidden');
            items.forEach(el => el.classList.toggle('pub-is-hidden', !isHidden));
            btn.innerHTML = isHidden
                ? `<span>${collapseText}</span> <i class="fa-solid fa-arrow-up"></i>`
                : `<span>${expandText}</span> <i class="fa-solid fa-arrow-right"></i>`;
        }

        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('publicProjectModal');
            const closeBtn = document.getElementById('pubModalClose');

            const certModal = document.getElementById('publicCertModal');
            const certClose = document.getElementById('pubCertModalClose');
            const certBody = document.getElementById('pubCertModalBody');

            document.querySelectorAll('.view-cert-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const url = this.getAttribute('data-url');
                    const type = this.getAttribute('data-type');
                    certBody.innerHTML = '';

                    if (type === 'pdf') {
                        const frame = document.createElement('iframe');
                        frame.src = url + '#toolbar=0&view=FitH';
                        frame.width = '100%';
                        frame.height = '600px';
                        frame.style.border = 'none';
                        certBody.appendChild(frame);
                    } else {
                        const img = document.createElement('img');
                        img.src = url;
                        img.style.maxWidth = '100%';
                        img.style.maxHeight = '75vh';
                        img.style.objectFit = 'contain';
                        img.style.padding = '20px';
                        certBody.appendChild(img);
                    }
                    certModal.style.display = 'flex';
                });
            });

            if (certClose) certClose.addEventListener('click', () => { certModal.style.display = 'none'; certBody.innerHTML = ''; });
            if (certModal) certModal.addEventListener('click', e => { if (e.target === certModal) { certModal.style.display = 'none'; certBody.innerHTML = ''; } });

            document.querySelectorAll('.view-internal-btn[data-project]').forEach(btn => {
                btn.addEventListener('click', function() {
                    const data = JSON.parse(this.getAttribute('data-project'));

                    document.getElementById('pubModalTitle').textContent = data.title;
                    document.getElementById('pubModalDesc').textContent = data.description;
                    document.getElementById('pubModalStatus').textContent = data.status;
                    document.getElementById('pubModalOrg').textContent = data.organization || 'Not specified';
                    document.getElementById('pubModalRole').textContent = data.role || 'Member';
                    document.getElementById('pubModalProgress').textContent = data.progress + '%';

                    const tagsDiv = document.getElementById('pubModalTags');
                    tagsDiv.innerHTML = '';
                    if (data.technologies && data.technologies.length > 0) {
                        data.technologies.forEach(tech => {
                            const span = document.createElement('span');
                            span.textContent = tech;
                            tagsDiv.appendChild(span);
                        });
                    } else {
                        tagsDiv.textContent = 'None listed';
                    }

                    modal.style.display = 'flex';
                });
            });

            closeBtn.addEventListener('click', () => { modal.style.display = 'none'; });
            modal.addEventListener('click', e => { if (e.target === modal) modal.style.display = 'none'; });
        });

        function sharePublicProfile() {
            const url = window.location.href;
            const toast = document.getElementById('publicToast');
            const msg = document.getElementById('publicToastMsg');

            if (navigator.clipboard) {
                navigator.clipboard.writeText(url).then(() => {
                    msg.textContent = 'Profile link copied to clipboard!';
                    toast.style.transform = 'translateX(0)';
                    toast.style.opacity = '1';
                    setTimeout(() => {
                        toast.style.transform = 'translateX(150%)';
                        toast.style.opacity = '0';
                    }, 3000);
                }).catch(err => {
                    console.error('Failed to copy', err);
                });
            }
        }

        window.sharePublicProfile = sharePublicProfile;
    </script>
</body>
</html>