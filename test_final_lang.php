<?php
// Test final du système de langue avec approche différente
session_start();

// Inclure les fichiers nécessaires
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Gérer le changement de langue AVANT d'inclure le système de langue
if (isset($_GET['lang']) && in_array($_GET['lang'], ['fr', 'ar'])) {
    $_SESSION['language'] = $_GET['lang'];
    // Rediriger immédiatement sans output
    header('Location: test_final_lang.php');
    exit;
}

// Maintenant inclure le système de langue
require_once 'includes/language.php';

$current_lang = LanguageManager::getInstance()->getCurrentLanguage();
?>

<!DOCTYPE html>
<html <?php echo get_dir_attribute(); ?> lang="<?php echo $current_lang; ?>" class="<?php echo get_rtl_class(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('site.name'); ?> - Test Final</title>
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
            transition: background 0.2s;
        }
        .lang-switcher a:hover {
            background: #0056b3;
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
        .debug {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            padding: 10px;
            margin: 10px 0;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><?php echo __('site.name'); ?> - Test Final</h1>
        
        <div class="lang-switcher">
            <a href="?lang=fr" class="<?php echo $current_lang === 'fr' ? 'active' : ''; ?>">
                🇫🇷 Français
            </a>
            <a href="?lang=ar" class="<?php echo $current_lang === 'ar' ? 'active' : ''; ?>">
                🇸🇦 العربية
            </a>
        </div>
        
        <div class="debug">
            <strong>Debug Info:</strong><br>
            Langue actuelle: <?php echo $current_lang; ?><br>
            Session language: <?php echo $_SESSION['language'] ?? 'Non défini'; ?><br>
            Direction: <?php echo get_text_direction(); ?><br>
            RTL: <?php echo is_rtl() ? 'Oui' : 'Non'; ?><br>
        </div>
        
        <div class="test-section">
            <h3>Traductions de Base</h3>
            <p><strong>Nom du site:</strong> <?php echo __('site.name'); ?></p>
            <p><strong>Slogan:</strong> <?php echo __('site.tagline'); ?></p>
            <p><strong>Description:</strong> <?php echo __('site.description'); ?></p>
        </div>
        
        <div class="test-section">
            <h3>Navigation</h3>
            <p><strong>Accueil:</strong> <?php echo __('navigation.home'); ?></p>
            <p><strong>Ressources:</strong> <?php echo __('navigation.resources'); ?></p>
            <p><strong>Recherche:</strong> <?php echo __('navigation.search'); ?></p>
            <p><strong>Connexion:</strong> <?php echo __('navigation.login'); ?></p>
            <p><strong>Inscription:</strong> <?php echo __('navigation.register'); ?></p>
        </div>
        
        <div class="test-section">
            <h3>Authentification</h3>
            <p><strong>Titre connexion:</strong> <?php echo __('auth.login_title'); ?></p>
            <p><strong>Titre inscription:</strong> <?php echo __('auth.register_title'); ?></p>
            <p><strong>Email:</strong> <?php echo __('auth.email'); ?></p>
            <p><strong>Mot de passe:</strong> <?php echo __('auth.password'); ?></p>
        </div>
        
        <div class="test-section">
            <h3>Ressources</h3>
            <p><strong>Titre:</strong> <?php echo __('resources.title'); ?></p>
            <p><strong>Sous-titre:</strong> <?php echo __('resources.subtitle'); ?></p>
            <p><strong>Recherche:</strong> <?php echo __('resources.search_placeholder'); ?></p>
        </div>
        
        <?php if (is_rtl()): ?>
        <div class="test-section rtl-test">
            <h3>اختبار النص العربي</h3>
            <p>هذا نص تجريبي للاختبار</p>
            <p>الأرقام: ١٢٣٤٥٦٧٨٩٠</p>
            <p>التاريخ: ٢٠٢٤/٠١/١٥</p>
        </div>
        <?php endif; ?>
        
        <div class="test-section">
            <h3>Test de Clés Manquantes</h3>
            <p><strong>Clé existante:</strong> <?php echo __('site.name'); ?></p>
            <p><strong>Clé manquante:</strong> <?php echo __('nonexistent.key', 'Valeur par défaut'); ?></p>
        </div>
        
        <div class="test-section">
            <h3>Liens de Test</h3>
            <p><a href="index.php"><?php echo __('navigation.home'); ?></a></p>
            <p><a href="resources.php"><?php echo __('navigation.resources'); ?></a></p>
            <p><a href="auth/login.php"><?php echo __('navigation.login'); ?></a></p>
            <p><a href="auth/register.php"><?php echo __('navigation.register'); ?></a></p>
        </div>
    </div>
</body>
</html>
