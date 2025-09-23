    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3><?php echo __('site.name'); ?></h3>
                    <p><?php echo __('site.description'); ?></p>
                </div>
                <div class="footer-section">
                    <h4><?php echo __('navigation.resources'); ?></h4>
                    <ul>
                        <li><a href="resources.php"><?php echo __('navigation.resources'); ?></a></li>
                        <li><a href="search.php"><?php echo __('navigation.search'); ?></a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4><?php echo __('navigation.contact'); ?></h4>
                    <p><?php echo __('common.email'); ?>: contact@bibliotech.com</p>
                    <p><?php echo __('common.phone'); ?>: +33 1 23 45 67 89</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> <?php echo __('site.name'); ?>. <?php echo __('common.all_rights_reserved'); ?></p>
            </div>
        </div>
    </footer>

    <script src="assets/js/main.js"></script>
    <?php if (isset($additional_js)): ?>
        <?php foreach ($additional_js as $js): ?>
            <script src="<?php echo $js; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
