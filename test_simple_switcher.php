<?php
// Test avec sélecteur de langue simplifié
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/language.php';

// Gérer le changement de langue
if (isset($_GET['lang'])) {
    change_language($_GET['lang']);
    header('Location: test_simple_switcher.php');
    exit;
}

$current_lang = LanguageManager::getInstance()->getCurrentLanguage();
?>

<!DOCTYPE html>
<html <?php echo get_dir_attribute(); ?> lang="<?php echo $current_lang; ?>" class="<?php echo get_rtl_class(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('site.name'); ?> - Test Sélecteur Simple</title>
    <style>
        body {
            font-family: <?php echo is_rtl() ? "'Noto Sans Arabic', sans-serif" : "'Inter', sans-serif"; ?>;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .test-section {
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        .rtl-test {
            direction: rtl;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><?php echo __('site.name'); ?> - Test Sélecteur Simple</h1>
        
        <!-- Sélecteur de langue simplifié -->
        <div class="test-section">
            <h3>Sélecteur de Langue</h3>
            <?php include 'includes/language_switcher_simple.php'; ?>
        </div>
        
        <div class="test-section">
            <h3>Informations</h3>
            <p><strong>Langue actuelle:</strong> <?php echo $current_lang; ?></p>
            <p><strong>Direction:</strong> <?php echo get_text_direction(); ?></p>
            <p><strong>RTL:</strong> <?php echo is_rtl() ? 'Oui' : 'Non'; ?></p>
        </div>
        
        <div class="test-section">
            <h3>Traductions</h3>
            <p><strong>Nom du site:</strong> <?php echo __('site.name'); ?></p>
            <p><strong>Accueil:</strong> <?php echo __('navigation.home'); ?></p>
            <p><strong>Ressources:</strong> <?php echo __('navigation.resources'); ?></p>
            <p><strong>Connexion:</strong> <?php echo __('navigation.login'); ?></p>
        </div>
        
        <?php if (is_rtl()): ?>
        <div class="test-section rtl-test">
            <h3>اختبار النص العربي</h3>
            <p>هذا نص تجريبي للاختبار</p>
            <p>الأرقام: ١٢٣٤٥٦٧٨٩٠</p>
        </div>
        <?php endif; ?>
        
        <div class="test-section">
            <h3>Test de Navigation</h3>
            <p><a href="index.php"><?php echo __('navigation.home'); ?></a></p>
            <p><a href="resources.php"><?php echo __('navigation.resources'); ?></a></p>
            <p><a href="auth/login.php"><?php echo __('navigation.login'); ?></a></p>
        </div>
    </div>
</body>
</html>
