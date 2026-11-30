<?php
if (!defined('COMPANY_DASHBOARD_FOOTER_INCLUDED')) {
    define('COMPANY_DASHBOARD_FOOTER_INCLUDED', true);
}
?>
<link rel="stylesheet" href="../../Assets/CSS/Company/company-dashboard-footer.css?v=<?php echo filemtime(__DIR__ . '/../Assets/CSS/Company/company-dashboard-footer.css'); ?>">

<div class="company-dashboard-footer">
    <div>&copy; 2026 SkillBridge. All rights reserved.</div>
    <div class="company-footer-links">
        <a href="/Skill_Bridge_Group_Project/help_center.php">Help Center</a>
        <a href="javascript:void(0)" onclick="openFooterPolicyModal('privacy')">Privacy Policy</a>
        <a href="javascript:void(0)" onclick="openFooterPolicyModal('terms')">Terms of Service</a>
    </div>
</div>
