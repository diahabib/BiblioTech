<?php
// Test du système corrigé
session_start();

// Gérer le changement de langue AVANT d'inclure le système
if (isset($_GET['lang']) && in_array($_GET['lang'], ['fr', 'ar'])) {
    $_SESSION['language'] = $_GET['lang'];
    header('Location: test_fixed_system.php');
    exit;
}

// Inclure le système corrigé
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/language_fixed.php';

$current_lang = LanguageManager::getInstance()->getCurrentLanguage();
?>

<!DOCTYPE html>
<html <?php echo get_dir_attribute(); ?> lang="<?php echo $current_lang; ?>" class="<?php echo get_rtl_class(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('site.name'); ?> - Test Système Corrigé</title>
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
        .lang-switcher {
            text-align: center;
            margin: 20px 0;
        }
        .lang-switcher a {
            display: inline-block;
            margin: 0 10px;
            padding: 10px 20px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
        .lang-switcher a.active {
            background: #28a745;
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
        <h1><?php echo __('site.name'); ?> - Test Système Corrigé</h1>
        
        <div class="lang-switcher">
            <a href="?lang=fr" class="<?php echo $current_lang === 'fr' ? 'active' : ''; ?>">
                🇫🇷 Français
            </a>
            <a href="?lang=ar" class="<?php echo $current_lang === 'ar' ? 'active' : ''; ?>">
                🇸🇦 العربية
            </a>
        </div>
        
        <div class="test-section">
            <h3>Informations</h3>
            <p><strong>Langue actuelle:</strong> <?php echo $current_lang; ?></p>
            <p><strong>Direction:</strong> <?php echo get_text_direction(); ?></p>
            <p><strong>RTL:</strong> <?php echo is_rtl() ? 'Oui' : 'Non'; ?></p>
            <p><strong>Session:</strong> <?php echo $_SESSION['language'] ?? 'Non définie'; ?></p>
        </div>
        
        <div class="test-section">
            <h3>Traductions</h3>
            <p><strong>Nom du site:</strong> <?php echo __('site.name'); ?></p>
            <p><strong>Slogan:</strong> <?php echo __('site.tagline'); ?></p>
            <p><strong>Description:</strong> <?php echo __('site.description'); ?></p>
        </div>
        
        <div class="test-section">
            <h3>Navigation</h3>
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
            <h3>Test de Clés</h3>
            <p><strong>Clé existante:</strong> <?php echo __('site.name'); ?></p>
            <p><strong>Clé manquante:</strong> <?php echo __('test.missing.key', 'Valeur par défaut'); ?></p>
        </div>
    </div>
</body>
</html>
