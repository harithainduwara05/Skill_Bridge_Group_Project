<?php if (!defined('COMPANY_DASHBOARD_FOOTER_INCLUDED')): ?>
    <footer class="footer">
        <div>&copy; 2026 SkillBridge. All rights reserved.</div>
        <div class="footer-links">
            <a href="<?= htmlspecialchars($GLOBALS['BASE_URL'] ?? '') ?>/help_center.php">Help Center</a>
            <a href="javascript:void(0)" onclick="openFooterPolicyModal('privacy')">Privacy Policy</a>
            <a href="javascript:void(0)" onclick="openFooterPolicyModal('terms')">Terms of Service</a>
        </div>
    </footer>
<?php endif; ?>
</div><!-- end main-wrapper -->

<?php include __DIR__ . '/../policy_modal.php'; ?>
</body>
</html>
