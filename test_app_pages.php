<?php
// Test des pages de l'application
session_start();

// Gérer le changement de langue
if (isset($_GET['lang']) && in_array($_GET['lang'], ['fr', 'ar'])) {
    $_SESSION['language'] = $_GET['lang'];
    header('Location: test_app_pages.php');
    exit;
}

$current_lang = $_SESSION['language'] ?? 'fr';

// Charger les traductions
$translations = [];
$lang_file = __DIR__ . "/languages/{$current_lang}.json";
if (file_exists($lang_file)) {
    $content = file_get_contents($lang_file);
    $translations = json_decode($content, true) ?? [];
}

// Fonction de traduction
function __($key, $default = null) {
    global $translations;
    $keys = explode('.', $key);
    $value = $translations;
    
    foreach ($keys as $k) {
        if (isset($value[$k])) {
            $value = $value[$k];
        } else {
            return $default !== null ? $default : $key;
        }
    }
    
    return is_string($value) ? $value : ($default !== null ? $default : $key);
}

// Fonction RTL
function is_rtl() {
    global $current_lang;
    return $current_lang === 'ar';
}

// Fonction pour obtenir la direction du texte
function get_text_direction() {
    return is_rtl() ? 'rtl' : 'ltr';
}

// Fonction pour obtenir l'attribut dir
function get_dir_attribute() {
    return 'dir="' . get_text_direction() . '"';
}

// Fonction pour obtenir la classe RTL
function get_rtl_class() {
    return is_rtl() ? 'rtl' : '';
}

// Fonction pour obtenir la langue actuelle
function get_current_language() {
    global $current_lang;
    return $current_lang;
}
?>

<!DOCTYPE html>
<html <?php echo get_dir_attribute(); ?> lang="<?php echo get_current_language(); ?>" class="<?php echo get_rtl_class(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('site.name'); ?> - Test Pages App</title>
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
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #dee2e6;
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
        .page-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin: 20px 0;
        }
        .page-link {
            display: block;
            padding: 15px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            text-align: center;
            transition: background 0.2s;
        }
        .page-link:hover {
            background: #0056b3;
            color: white;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><?php echo __('site.name'); ?> - Test Pages App</h1>
            <?php include 'includes/language_switcher_ultra_simple.php'; ?>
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
            <h3>Pages de l'Application</h3>
            <div class="page-links">
                <a href="index.php" class="page-link"><?php echo __('navigation.home'); ?></a>
                <a href="resources.php" class="page-link"><?php echo __('navigation.resources'); ?></a>
                <a href="auth/login.php" class="page-link"><?php echo __('navigation.login'); ?></a>
                <a href="auth/register.php" class="page-link"><?php echo __('navigation.register'); ?></a>
            </div>
        </div>
        
        <div class="test-section">
            <h3>Test de Clés</h3>
            <p><strong>Clé existante:</strong> <?php echo __('site.name'); ?></p>
            <p><strong>Clé manquante:</strong> <?php echo __('test.missing.key', 'Valeur par défaut'); ?></p>
        </div>
    </div>
</body>
</html>
