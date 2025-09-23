<?php
// Test sans redirection
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/language.php';

// Gérer le changement de langue SANS redirection
if (isset($_GET['lang'])) {
    $lang = $_GET['lang'];
    echo "<p style='color: green;'>Changement de langue demandé: $lang</p>";
    
    $result = change_language($lang);
    echo "<p style='color: " . ($result ? 'green' : 'red') . ";'>Résultat: " . ($result ? 'Succès' : 'Échec') . "</p>";
    
    // Recharger la page sans redirection
    echo "<script>setTimeout(function(){ window.location.href = 'test_no_redirect.php'; }, 1000);</script>";
}

$current_lang = LanguageManager::getInstance()->getCurrentLanguage();
?>

<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <title>Test Sans Redirection</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .lang-switcher { margin: 20px 0; }
        .lang-switcher a { 
            display: inline-block; 
            margin: 0 10px; 
            padding: 10px 20px; 
            background: #007bff; 
            color: white; 
            text-decoration: none; 
            border-radius: 5px; 
        }
        .lang-switcher a.active { background: #28a745; }
        .test-item { 
            margin: 10px 0; 
            padding: 10px; 
            background: #f8f9fa; 
            border-radius: 5px; 
        }
        .debug { 
            background: #fff3cd; 
            border: 1px solid #ffeaa7; 
            padding: 10px; 
            margin: 10px 0; 
        }
    </style>
</head>
<body>
    <h1>Test Sans Redirection</h1>
    
    <div class="debug">
        <strong>Debug Info:</strong><br>
        Langue actuelle: <?php echo $current_lang; ?><br>
        Session language: <?php echo $_SESSION['language'] ?? 'Non défini'; ?><br>
        GET lang: <?php echo $_GET['lang'] ?? 'Non défini'; ?><br>
    </div>
    
    <div class="lang-switcher">
        <a href="?lang=fr" class="<?php echo $current_lang === 'fr' ? 'active' : ''; ?>">
            🇫🇷 Français
        </a>
        <a href="?lang=ar" class="<?php echo $current_lang === 'ar' ? 'active' : ''; ?>">
            🇸🇦 العربية
        </a>
    </div>
    
    <div class="test-item">
        <strong>Nom du site:</strong> <?php echo __('site.name'); ?>
    </div>
    
    <div class="test-item">
        <strong>Accueil:</strong> <?php echo __('navigation.home'); ?>
    </div>
    
    <div class="test-item">
        <strong>Ressources:</strong> <?php echo __('navigation.resources'); ?>
    </div>
    
    <div class="test-item">
        <strong>Connexion:</strong> <?php echo __('navigation.login'); ?>
    </div>
    
    <div class="test-item">
        <strong>Test clé manquante:</strong> <?php echo __('test.missing.key', 'Valeur par défaut'); ?>
    </div>
    
    <h2>Session Data</h2>
    <div class="test-item">
        <pre><?php print_r($_SESSION); ?></pre>
    </div>
    
    <h2>GET Data</h2>
    <div class="test-item">
        <pre><?php print_r($_GET); ?></pre>
    </div>
</body>
</html>
