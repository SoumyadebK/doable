<?php $base = $base ?? base_path(); ?>
</main>
<footer class="site-footer">
    <div class="footer-grid">
        <div><img src="v4/assets/images/doable-logo.png" alt="DOable" width="120" class="footer-logo">
            <p><?= e($content['general']['footerTagline']) ?></p>
            <p>Made for small business owners.</p>
        </div>
        <div>
            <h2>Quick Links</h2><a href="<?= $base ?>/index.php#features">Features</a><a href="<?= $base ?>/index.php#industries">Industries</a><a href="<?= $base ?>/index.php#pricing">Pricing</a><a href="<?= $base ?>/blog.php">Blog</a>
        </div>
        <div>
            <h2>Legal</h2><a href="<?= $base ?>/privacy.php">Privacy Policy</a><a href="<?= $base ?>/terms.php">Terms of Use</a>
        </div>
        <div>
            <h2>Contact</h2><a href="mailto:demo@doable.net">demo@doable.net</a><a href="mailto:Info@doable.net">Info@doable.net</a><a href="<?= $base ?>/index.php#contact">Contact us</a>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; <?= date('Y') ?> <?= e($content['general']['companyName']) ?>. All rights reserved.</p><a href="https://calendly.com/robert-doable/30min" class="btn-premium">Schedule a Walkthrough</a>
    </div>
</footer>
<script src="<?= $base ?>/assets/js/main.js?v=3" defer></script>
</body>

</html>