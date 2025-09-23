<?php
// Test qui devrait fonctionner
session_start();

// Gérer le changement de langue
if (isset($_GET['lang']) && in_array($_GET['lang'], ['fr', 'ar'])) {
    $_SESSION['language'] = $_GET['lang'];
    // Rediriger pour éviter la resoumission
    header('Location: test_working_lang.php');
    exit;
}

// Déterminer la langue actuelle
$current_lang = $_SESSION['language'] ?? 'fr';

// Charger les traductions
$translations = [];
$lang_file = __DIR__ . "/languages/{$current_lang}.json";
if (file_exists($lang_file)) {
    $content = file_get_contents($lang_file);
    $translations = json_decode($content, true) ?? [];
}

// Fonction de traduction simple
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
    <title><?php echo t('site.name'); ?> - Test Fonctionnel</title>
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
        <h1><?php echo t('site.name'); ?> - Test Fonctionnel</h1>
        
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
            Direction: <?php echo is_rtl() ? 'RTL' : 'LTR'; ?><br>
            Fichier de langue: <?php echo $lang_file; ?><br>
            Fichier existe: <?php echo file_exists($lang_file) ? 'Oui' : 'Non'; ?><br>
        </div>
        
        <div class="test-section">
            <h3><?php echo t('site.name'); ?></h3>
            <p><strong><?php echo t('site.tagline'); ?></strong></p>
            <p><?php echo t('site.description'); ?></p>
        </div>
        
        <div class="test-section">
            <h3>Navigation</h3>
            <p><strong><?php echo t('navigation.home'); ?>:</strong> <?php echo t('navigation.home'); ?></p>
            <p><strong><?php echo t('navigation.resources'); ?>:</strong> <?php echo t('navigation.resources'); ?></p>
            <p><strong><?php echo t('navigation.search'); ?>:</strong> <?php echo t('navigation.search'); ?></p>
            <p><strong><?php echo t('navigation.login'); ?>:</strong> <?php echo t('navigation.login'); ?></p>
        </div>
        
        <div class="test-section">
            <h3>Authentification</h3>
            <p><strong><?php echo t('auth.login_title'); ?>:</strong> <?php echo t('auth.login_title'); ?></p>
            <p><strong><?php echo t('auth.email'); ?>:</strong> <?php echo t('auth.email'); ?></p>
            <p><strong><?php echo t('auth.password'); ?>:</strong> <?php echo t('auth.password'); ?></p>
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
            <h3>Test de Clés</h3>
            <p><strong>Clé existante:</strong> <?php echo t('site.name'); ?></p>
            <p><strong>Clé manquante:</strong> <?php echo t('test.missing.key', 'Valeur par défaut'); ?></p>
        </div>
        
        <div class="test-section">
            <h3>Données de Session</h3>
            <pre><?php print_r($_SESSION); ?></pre>
        </div>
    </div>
</body>
</html>
