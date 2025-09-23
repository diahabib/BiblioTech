<?php
// Test simple du changement de langue
session_start();

// Inclure le système de langue
require_once 'includes/language.php';

// Gérer le changement de langue
if (isset($_GET['lang'])) {
    $lang = $_GET['lang'];
    echo "<p>Changement de langue demandé: $lang</p>";
    
    // Changer la langue
    $result = change_language($lang);
    echo "<p>Résultat du changement: " . ($result ? 'Succès' : 'Échec') . "</p>";
    
    // Rediriger pour éviter la resoumission
    header('Location: test_lang_fix.php');
    exit;
}

// Obtenir la langue actuelle
$current_lang = LanguageManager::getInstance()->getCurrentLanguage();
?>

<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <title>Test Changement de Langue</title>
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
    </style>
</head>
<body>
    <h1>Test du Changement de Langue</h1>
    
    <div class="lang-switcher">
        <a href="?lang=fr" class="<?php echo $current_lang === 'fr' ? 'active' : ''; ?>">
            🇫🇷 Français
        </a>
        <a href="?lang=ar" class="<?php echo $current_lang === 'ar' ? 'active' : ''; ?>">
            🇸🇦 العربية
        </a>
    </div>
    
    <div class="test-item">
        <strong>Langue actuelle:</strong> <?php echo $current_lang; ?>
    </div>
    
    <div class="test-item">
        <strong>Session language:</strong> <?php echo $_SESSION['language'] ?? 'Non défini'; ?>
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
    
    <h2>Debug Info</h2>
    <div class="test-item">
        <strong>GET params:</strong> <?php echo print_r($_GET, true); ?>
    </div>
    
    <div class="test-item">
        <strong>Session data:</strong> <?php echo print_r($_SESSION, true); ?>
    </div>
</body>
</html>
