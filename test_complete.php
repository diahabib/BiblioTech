<?php
// Test complet du système multilingue
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/language.php';

// Test de changement de langue
if (isset($_GET['lang'])) {
    change_language($_GET['lang']);
    header('Location: test_complete.php');
    exit;
}

$current_lang = LanguageManager::getInstance()->getCurrentLanguage();
$page_title = 'Test Complet';
$page_description = 'Test du système multilingue complet';
$additional_css = ['assets/css/resources.css'];
?>

<?php include 'includes/header.php'; ?>

<div class="container" style="padding: 2rem; max-width: 800px; margin: 0 auto;">
    <h1><?php echo __('site.name'); ?> - Test Complet</h1>
    
    <div class="lang-switcher" style="text-align: center; margin: 2rem 0;">
        <a href="?lang=fr" style="display: inline-block; margin: 0 10px; padding: 10px 20px; background: <?php echo $current_lang === 'fr' ? '#28a745' : '#007bff'; ?>; color: white; text-decoration: none; border-radius: 5px;">
            🇫🇷 Français
        </a>
        <a href="?lang=ar" style="display: inline-block; margin: 0 10px; padding: 10px 20px; background: <?php echo $current_lang === 'ar' ? '#28a745' : '#007bff'; ?>; color: white; text-decoration: none; border-radius: 5px;">
            🇸🇦 العربية
        </a>
    </div>
    
    <div class="test-section" style="background: #f8f9fa; padding: 1rem; margin: 1rem 0; border-radius: 8px;">
        <h3><?php echo __('site.name'); ?></h3>
        <p><strong><?php echo __('site.tagline'); ?></strong></p>
        <p><?php echo __('site.description'); ?></p>
    </div>
    
    <div class="test-section" style="background: #e9ecef; padding: 1rem; margin: 1rem 0; border-radius: 8px;">
        <h3><?php echo __('navigation.title'); ?></h3>
        <ul>
            <li><?php echo __('navigation.home'); ?></li>
            <li><?php echo __('navigation.resources'); ?></li>
            <li><?php echo __('navigation.search'); ?></li>
            <li><?php echo __('navigation.login'); ?></li>
            <li><?php echo __('navigation.register'); ?></li>
        </ul>
    </div>
    
    <div class="test-section" style="background: #d1ecf1; padding: 1rem; margin: 1rem 0; border-radius: 8px;">
        <h3><?php echo __('auth.title'); ?></h3>
        <p><?php echo __('auth.login_title'); ?></p>
        <p><?php echo __('auth.register_title'); ?></p>
        <p><?php echo __('auth.email'); ?>: test@example.com</p>
        <p><?php echo __('auth.password'); ?>: ********</p>
    </div>
    
    <div class="test-section" style="background: #d4edda; padding: 1rem; margin: 1rem 0; border-radius: 8px;">
        <h3><?php echo __('resources.title'); ?></h3>
        <p><?php echo __('resources.subtitle'); ?></p>
        <p><?php echo __('resources.search_placeholder'); ?></p>
    </div>
    
    <div class="test-section" style="background: #f8d7da; padding: 1rem; margin: 1rem 0; border-radius: 8px;">
        <h3><?php echo __('messages.title'); ?></h3>
        <p style="color: green;"><?php echo __('messages.success.resource_added'); ?></p>
        <p style="color: red;"><?php echo __('messages.error.required_fields'); ?></p>
    </div>
    
    <?php if (is_rtl()): ?>
    <div class="test-section rtl-test" style="background: #fff3cd; padding: 1rem; margin: 1rem 0; border-radius: 8px; direction: rtl; text-align: right;">
        <h3>اختبار النص العربي</h3>
        <p>هذا نص تجريبي للاختبار</p>
        <p>الأرقام: ١٢٣٤٥٦٧٨٩٠</p>
        <p>التاريخ: ٢٠٢٤/٠١/١٥</p>
    </div>
    <?php endif; ?>
    
    <div class="test-section" style="background: #e2e3e5; padding: 1rem; margin: 1rem 0; border-radius: 8px;">
        <h3>Informations Techniques</h3>
        <p><strong>Langue actuelle:</strong> <?php echo $current_lang; ?></p>
        <p><strong>Direction:</strong> <?php echo get_text_direction(); ?></p>
        <p><strong>RTL:</strong> <?php echo is_rtl() ? 'Oui' : 'Non'; ?></p>
        <p><strong>Classe RTL:</strong> "<?php echo get_rtl_class(); ?>"</p>
        <p><strong>Attribut dir:</strong> <?php echo get_dir_attribute(); ?></p>
    </div>
    
    <div class="test-section" style="background: #f8f9fa; padding: 1rem; margin: 1rem 0; border-radius: 8px;">
        <h3>Test de Navigation</h3>
        <p><a href="index.php"><?php echo __('navigation.home'); ?></a></p>
        <p><a href="resources.php"><?php echo __('navigation.resources'); ?></a></p>
        <p><a href="auth/login.php"><?php echo __('navigation.login'); ?></a></p>
        <p><a href="auth/register.php"><?php echo __('navigation.register'); ?></a></p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
