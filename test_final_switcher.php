<?php
// Test final du sélecteur de langue
session_start();

// Gérer le changement de langue
if (isset($_GET['lang']) && in_array($_GET['lang'], ['fr', 'ar'])) {
    $_SESSION['language'] = $_GET['lang'];
    header('Location: test_final_switcher.php');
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
function t($key, $default = null) {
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
?>

<!DOCTYPE html>
<html dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>" lang="<?php echo $current_lang; ?>" class="<?php echo is_rtl() ? 'rtl' : ''; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('site.name'); ?> - Test Final Sélecteur</title>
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
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><?php echo t('site.name'); ?></h1>
            <?php include 'includes/language_switcher_ultra_simple.php'; ?>
        </div>
        
        <div class="test-section">
            <h3>Informations</h3>
            <p><strong>Langue actuelle:</strong> <?php echo $current_lang; ?></p>
            <p><strong>Direction:</strong> <?php echo is_rtl() ? 'RTL' : 'LTR'; ?></p>
            <p><strong>Session:</strong> <?php echo $_SESSION['language'] ?? 'Non définie'; ?></p>
        </div>
        
        <div class="test-section">
            <h3>Traductions</h3>
            <p><strong>Nom du site:</strong> <?php echo t('site.name'); ?></p>
            <p><strong>Slogan:</strong> <?php echo t('site.tagline'); ?></p>
            <p><strong>Description:</strong> <?php echo t('site.description'); ?></p>
        </div>
        
        <div class="test-section">
            <h3>Navigation</h3>
            <p><strong>Accueil:</strong> <?php echo t('navigation.home'); ?></p>
            <p><strong>Ressources:</strong> <?php echo t('navigation.resources'); ?></p>
            <p><strong>Connexion:</strong> <?php echo t('navigation.login'); ?></p>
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
            <p><strong>Clé existante:</strong> <?php echo t('site.name'); ?></p>
            <p><strong>Clé manquante:</strong> <?php echo t('test.missing.key', 'Valeur par défaut'); ?></p>
        </div>
        
        <div class="test-section">
            <h3>Liens de Test</h3>
            <p><a href="index.php"><?php echo t('navigation.home'); ?></a></p>
            <p><a href="resources.php"><?php echo t('navigation.resources'); ?></a></p>
            <p><a href="auth/login.php"><?php echo t('navigation.login'); ?></a></p>
        </div>
    </div>
</body>
</html>
