<footer class="site-footer" id="contact">

    <div class="footer-main">

        <!-- Footer Brand -->
        <div class="footer-brand">
            <a href="<?php echo $base_url; ?>index.php">
                <img src="<?php echo $base_url; ?>Assets/Images/logo.png" alt="SkillBridge Logo">
            </a>
            <p>
                Empowering the next generation of
                software engineers through project-based
                learning and industry connection.
            </p>
        </div>

        <!-- Platform Links -->
        <div class="footer-column">
            <h4>
                PLATFORM
            </h4>
            <a href="<?php echo $base_url; ?>landingPage%20content/projects.php">
                Projects Marketplace
            </a>
            <a href="<?php echo $base_url; ?>index.php#how-it-works">
                Skills Tracker
            </a>
            <a href="<?php echo $base_url; ?>landingPage%20content/internships.php">
                Internship Board
            </a>
            <a href="<?php echo $base_url; ?>index.php">
                CV Generator
            </a>
        </div>

        <!-- Quick Links -->
        <div class="footer-column">
            <h4>
                QUICK LINKS
            </h4>
            <a href="<?php echo $base_url; ?>index.php">
                Home
            </a>
            <a href="<?php echo $base_url; ?>landingPage%20content/about.php">
                About
            </a>
            <a href="<?php echo $base_url; ?>landingPage%20content/projects.php">
                Projects
            </a>
            <a href="<?php echo $base_url; ?>landingPage%20content/contact.php">
                Contact Us
            </a>
        </div>

        <!-- Newsletter -->
        <div class="footer-newsletter">
            <h4>
                NEWSLETTER
            </h4>
            <p>
                Get the latest internships
                delivered to your inbox.
            </p>
            <form class="newsletter-form">
                <input type="email" placeholder="Email" required>
                <button type="submit">
                    ➤
                </button>
            </form>
        </div>

    </div>

    <!-- Footer Bottom -->
    <div class="footer-bottom">
        <p>
            &copy; <?php echo date("Y"); ?> SkillBridge. All rights reserved.
        </p>
        <div>
            <a href="javascript:void(0)" onclick="openFooterPolicyModal('privacy')">
                Privacy Policy
            </a>
            <a href="javascript:void(0)" onclick="openFooterPolicyModal('terms')">
                Terms of Service
            </a>
            <a href="<?php echo $base_url; ?>help_center.php">
                Help Center
            </a>
        </div>
    </div>

</footer>

<?php include __DIR__ . '/../policy_modal.php'; ?>
<script src="<?php echo $base_url; ?>Assets/JS/landing.js"></script>
</body>
</html>

