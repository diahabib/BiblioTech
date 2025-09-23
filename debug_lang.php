<?php
// Debug du système de langue
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/language.php';

echo "<h1>Debug du Système de Langue</h1>";

echo "<h2>1. Informations de session</h2>";
echo "<pre>";
echo "Session ID: " . session_id() . "\n";
echo "Session status: " . session_status() . "\n";
echo "Session data: ";
print_r($_SESSION);
echo "</pre>";

echo "<h2>2. Paramètres GET</h2>";
echo "<pre>";
print_r($_GET);
echo "</pre>";

echo "<h2>3. Test du LanguageManager</h2>";
$lang_manager = LanguageManager::getInstance();
echo "Langue actuelle: " . $lang_manager->getCurrentLanguage() . "<br>";
echo "Langues disponibles: " . implode(', ', $lang_manager->getAvailableLanguages()) . "<br>";

echo "<h2>4. Test de traduction</h2>";
echo "site.name: " . __('site.name') . "<br>";
echo "navigation.home: " . __('navigation.home') . "<br>";

echo "<h2>5. Test de changement de langue</h2>";
if (isset($_GET['lang'])) {
    echo "Tentative de changement vers: " . $_GET['lang'] . "<br>";
    $result = change_language($_GET['lang']);
    echo "Résultat: " . ($result ? 'Succès' : 'Échec') . "<br>";
    echo "Nouvelle langue: " . $lang_manager->getCurrentLanguage() . "<br>";
    echo "Nouvelle traduction: " . __('site.name') . "<br>";
}

echo "<h2>6. Test des fichiers de langue</h2>";
$fr_file = __DIR__ . '/languages/fr.json';
$ar_file = __DIR__ . '/languages/ar.json';
echo "Fichier FR existe: " . (file_exists($fr_file) ? 'Oui' : 'Non') . "<br>";
echo "Fichier AR existe: " . (file_exists($ar_file) ? 'Oui' : 'Non') . "<br>";

if (file_exists($fr_file)) {
    $fr_content = file_get_contents($fr_file);
    $fr_data = json_decode($fr_content, true);
    echo "JSON FR valide: " . (json_last_error() === JSON_ERROR_NONE ? 'Oui' : 'Non') . "<br>";
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo "Erreur JSON FR: " . json_last_error_msg() . "<br>";
    }
}

if (file_exists($ar_file)) {
    $ar_content = file_get_contents($ar_file);
    $ar_data = json_decode($ar_content, true);
    echo "JSON AR valide: " . (json_last_error() === JSON_ERROR_NONE ? 'Oui' : 'Non') . "<br>";
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo "Erreur JSON AR: " . json_last_error_msg() . "<br>";
    }
}

echo "<h2>7. Test de redirection</h2>";
echo "<a href='?lang=fr'>Changer vers Français</a><br>";
echo "<a href='?lang=ar'>Changer vers Arabe</a><br>";
echo "<a href='debug_lang.php'>Recharger sans paramètres</a><br>";

echo "<h2>8. Test de l'URL actuelle</h2>";
echo "REQUEST_URI: " . $_SERVER['REQUEST_URI'] . "<br>";
echo "QUERY_STRING: " . ($_SERVER['QUERY_STRING'] ?? 'Aucun') . "<br>";
?>
