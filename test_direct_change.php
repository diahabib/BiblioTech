<?php
// Test direct du changement de langue
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/language.php';

echo "<h1>Test Direct du Changement de Langue</h1>";

// Test 1: Créer une nouvelle instance
echo "<h2>Test 1: Nouvelle instance</h2>";
$lang_manager = new LanguageManager();
echo "Langue actuelle: " . $lang_manager->getCurrentLanguage() . "<br>";

// Test 2: Changer la langue directement
echo "<h2>Test 2: Changement direct</h2>";
if (isset($_GET['lang'])) {
    $lang = $_GET['lang'];
    echo "Langue demandée: $lang<br>";
    
    // Test avec setLanguage
    $result = $lang_manager->setLanguage($lang);
    echo "Résultat setLanguage: " . ($result ? 'Succès' : 'Échec') . "<br>";
    echo "Nouvelle langue: " . $lang_manager->getCurrentLanguage() . "<br>";
    
    // Test avec change_language
    $result2 = change_language($lang);
    echo "Résultat change_language: " . ($result2 ? 'Succès' : 'Échec') . "<br>";
    
    // Vérifier la session
    echo "Session language: " . ($_SESSION['language'] ?? 'Non défini') . "<br>";
}

// Test 3: Vérifier les traductions
echo "<h2>Test 3: Traductions</h2>";
echo "site.name: " . __('site.name') . "<br>";
echo "navigation.home: " . __('navigation.home') . "<br>";

// Test 4: Vérifier les fichiers
echo "<h2>Test 4: Fichiers de langue</h2>";
$fr_file = __DIR__ . '/languages/fr.json';
$ar_file = __DIR__ . '/languages/ar.json';
echo "Fichier FR: " . (file_exists($fr_file) ? 'Existe' : 'N\'existe pas') . "<br>";
echo "Fichier AR: " . (file_exists($ar_file) ? 'Existe' : 'N\'existe pas') . "<br>";

if (file_exists($fr_file)) {
    $fr_content = file_get_contents($fr_file);
    $fr_data = json_decode($fr_content, true);
    echo "JSON FR valide: " . (json_last_error() === JSON_ERROR_NONE ? 'Oui' : 'Non') . "<br>";
    if (isset($fr_data['site']['name'])) {
        echo "site.name en FR: " . $fr_data['site']['name'] . "<br>";
    }
}

if (file_exists($ar_file)) {
    $ar_content = file_get_contents($ar_file);
    $ar_data = json_decode($ar_content, true);
    echo "JSON AR valide: " . (json_last_error() === JSON_ERROR_NONE ? 'Oui' : 'Non') . "<br>";
    if (isset($ar_data['site']['name'])) {
        echo "site.name en AR: " . $ar_data['site']['name'] . "<br>";
    }
}

// Test 5: Interface de test
echo "<h2>Test 5: Interface</h2>";
echo "<a href='?lang=fr'>Changer vers Français</a><br>";
echo "<a href='?lang=ar'>Changer vers Arabe</a><br>";
echo "<a href='test_direct_change.php'>Recharger</a><br>";

// Test 6: Debug complet
echo "<h2>Test 6: Debug Complet</h2>";
echo "<pre>";
echo "Session data:\n";
print_r($_SESSION);
echo "\nGET data:\n";
print_r($_GET);
echo "\nServer data:\n";
echo "REQUEST_URI: " . $_SERVER['REQUEST_URI'] . "\n";
echo "QUERY_STRING: " . ($_SERVER['QUERY_STRING'] ?? 'Aucun') . "\n";
echo "</pre>";
?>
