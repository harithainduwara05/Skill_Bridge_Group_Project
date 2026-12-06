<?php
$currentPage = basename($_SERVER['PHP_SELF']);

// unread notifications -> red number next to "Notifications" (same as the Student sidebar)
$orgUnreadNotifications = 0;
if (isset($conn) && function_exists('current_user') && !empty(current_user()['email'])) {
    try {
        $unreadStmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE Email = ? AND status = 'Unread'");
        $sidebarEmail = current_user()['email'];
        $unreadStmt->bind_param('s', $sidebarEmail);
        $unreadStmt->execute();
        $orgUnreadNotifications = (int)($unreadStmt->get_result()->fetch_row()[0] ?? 0);
        $unreadStmt->close();
    } catch (Throwable $e) {
        $orgUnreadNotifications = 0;   // the sidebar still shows without the number
    }
}

// new proposals (status pending = the organization has not accepted / rejected them yet)
// -> number next to "Proposals", so the organization sees them without opening the page
$orgPendingProposals = 0;
if (isset($conn) && function_exists('current_user') && !empty(current_user()['email'])) {
    try {
        $pendStmt = $conn->prepare("SELECT COUNT(*) FROM project_proposals pp
                                    JOIN projects p ON p.id = pp.project_id
                                    WHERE p.organization_email = ? AND pp.status = 'pending'");
        $sidebarEmail = current_user()['email'];
        $pendStmt->bind_param('s', $sidebarEmail);
        $pendStmt->execute();
        $orgPendingProposals = (int)($pendStmt->get_result()->fetch_row()[0] ?? 0);
        $pendStmt->close();
    } catch (Throwable $e) {
        $orgPendingProposals = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Organization Dashboard | SkillBridge</title>
<link rel="icon" type="image/png" href="../../Assets/Images/logo.png">

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
<link rel="stylesheet" href="../../Assets/CSS/index.css?v=11">
<link rel="stylesheet" href="../../Assets/CSS/Organization/organization.css">
<link rel="stylesheet" href="../../Assets/CSS/flash-toast.css">
<?= $extra_css ?? '' ?>
</head>

<body>

<aside class="sidebar">

    <div class="logo">
        <img src="../../Assets/Images/logo.png" alt="SkillBridge">
    </div>

    <nav>

        <a href="dashboard.php"
        class="<?= $currentPage == 'dashboard.php' ? 'active' : '' ?>" title="Dashboard">
            <span class="icon">
                <span class="material-symbols-outlined">dashboard</span>
            </span>
            <span class="nav-text">Dashboard</span>
        </a>

        <a href="post.php"
        class="<?= $currentPage == 'post.php' ? 'active' : '' ?>" title="Post Project">
            <span class="icon">
                <span class="material-symbols-outlined">post_add</span>
            </span>
            <span class="nav-text">Post Project</span>
        </a>

        <a href="manage_projects.php"
        class="<?= $currentPage == 'manage_projects.php' ? 'active' : '' ?>" title="Manage Projects">
            <span class="icon">
                <span class="material-symbols-outlined">folder_open</span>
            </span>
            <span class="nav-text">Manage Projects</span>
        </a>

        <a href="proposal.php"
        class="<?= $currentPage == 'proposal.php' ? 'active' : '' ?>" title="Proposals">
            <span class="icon">
                <span class="material-symbols-outlined">description</span>
            </span>
            <span class="nav-text">Proposals</span>
            <?php if ($orgPendingProposals > 0): ?>
                <span class="org-nav-unread" aria-label="<?= $orgPendingProposals ?> new proposals to review"><?= $orgPendingProposals > 99 ? '99+' : $orgPendingProposals ?></span>
            <?php endif; ?>
        </a>

        <a href="teams.php"
        class="<?= $currentPage == 'teams.php' ? 'active' : '' ?>" title="Teams">
            <span class="icon">
                <span class="material-symbols-outlined">group</span>
            </span>
            <span class="nav-text">Teams</span>
        </a>

        <a href="feedback.php"
        class="<?= $currentPage == 'feedback.php' ? 'active' : '' ?>" title="Feedback">
            <span class="icon">
                <span class="material-symbols-outlined">feedback</span>
            </span>
            <span class="nav-text">Feedback</span>
        </a>

        <a href="reports.php"
        class="<?= $currentPage == 'reports.php' ? 'active' : '' ?>" title="Reports & Analytics">
            <span class="icon">
                <span class="material-symbols-outlined">bar_chart</span>
            </span>
            <span class="nav-text">Reports & Analytics</span>
        </a>

        <a href="notifications.php"
        class="<?= $currentPage == 'notifications.php' ? 'active' : '' ?>" title="Notifications">
            <span class="icon">
                <span class="material-symbols-outlined">notifications</span>
            </span>
            <span class="nav-text">Notifications</span>
            <?php if ($orgUnreadNotifications > 0): ?>
                <span class="org-nav-unread" aria-label="<?= $orgUnreadNotifications ?> unread notifications"><?= $orgUnreadNotifications > 99 ? '99+' : $orgUnreadNotifications ?></span>
            <?php endif; ?>
        </a>

        <a href="settings.php"
        class="<?= in_array($currentPage, ['settings.php', 'profile.php']) ? 'active' : '' ?>" title="Profile & Settings">
            <span class="icon">
                <span class="material-symbols-outlined">settings</span>
            </span>
            <span class="nav-text">Profile & Settings</span>
        </a>

    </nav>

    <a href="post.php" class="post-new-btn" title="Post New Project">
        <span class="material-symbols-outlined" style="font-size:18px;">add</span>
        <span class="btn-text">Post New Project</span>
    </a>

    <button class="logout" onclick="window.location.href='../../Session/Logout.php'" title="Logout">
        <span class="material-symbols-outlined" style="font-size:18px;">logout</span>
        <span class="btn-text">Logout</span>
    </button>

</aside>

<div class="main-wrapper">

<script>
    // Header search box (Organization pages): press Enter or click the search icon
    // to search your projects by title, category or skills/keywords.
    document.addEventListener('DOMContentLoaded', function () {
        var input = document.getElementById('globalDashboardSearch');
        if (!input) return;

        var params = new URLSearchParams(window.location.search);
        var onManage = /manage_projects\.php$/.test(window.location.pathname);
        if (onManage && params.get('search')) input.value = params.get('search');

        function runSearch() {
            var q = input.value.trim();
            if (!q && !(onManage && params.get('search'))) return;   // nothing to search / clear
            window.location.href = 'manage_projects.php' + (q ? '?search=' + encodeURIComponent(q) : '');
        }

        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); runSearch(); }
        });

        var icon = input.parentElement && input.parentElement.querySelector('.material-symbols-outlined');
        if (icon) {
            icon.style.cursor = 'pointer';
            icon.addEventListener('click', runSearch);
        }
    });
</script>