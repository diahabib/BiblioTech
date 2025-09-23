<?php
// Composant de navigation réutilisable
require_once 'language.php';

$is_logged_in = is_logged_in();
$user_id = $is_logged_in ? $_SESSION['user_id'] : null;
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>

<header class="header">
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <i class="fas fa-book-open"></i>
                <span><?php echo __('site.name'); ?></span>
            </div>
            <ul class="nav-menu">
                <li><a href="index.php" class="nav-link <?php echo $current_page === 'index' ? 'active' : ''; ?>"><?php echo __('navigation.home'); ?></a></li>
                <li><a href="resources.php" class="nav-link <?php echo $current_page === 'resources' ? 'active' : ''; ?>"><?php echo __('navigation.resources'); ?></a></li>
                <li><a href="resources.php" class="nav-link"><?php echo __('navigation.filieres'); ?></a></li>
                <li><a href="#contact" class="nav-link"><?php echo __('navigation.contact'); ?></a></li>
                <?php if ($is_logged_in): ?>
                    <?php if ($_SESSION['user_role'] === 'admin'): ?>
                        <li><a href="admin/dashboard.php" class="nav-link"><?php echo __('navigation.admin'); ?></a></li>
                    <?php else: ?>
                        <li><a href="user/dashboard.php" class="nav-link"><?php echo __('navigation.dashboard'); ?></a></li>
                    <?php endif; ?>
                    <li><a href="auth/logout.php" class="nav-link"><?php echo __('navigation.logout'); ?></a></li>
                <?php else: ?>
                    <li><a href="auth/login.php" class="nav-link btn-login"><?php echo __('navigation.login'); ?></a></li>
                <?php endif; ?>
            </ul>
            <?php include 'language_switcher.php'; ?>
            <div class="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>
</header>

<style>
/* Styles pour le sélecteur de langue dans la navigation */
.nav-container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: relative;
}

.language-switcher {
    margin-left: auto;
    margin-right: var(--spacing-md);
}

/* RTL Support pour la navigation */
.rtl .nav-container {
    flex-direction: row-reverse;
}

.rtl .language-switcher {
    margin-left: var(--spacing-md);
    margin-right: auto;
}

.rtl .nav-menu {
    flex-direction: row-reverse;
}

.rtl .nav-brand {
    flex-direction: row-reverse;
}

.rtl .nav-brand i {
    margin-left: var(--spacing-sm);
    margin-right: 0;
}
</style>
