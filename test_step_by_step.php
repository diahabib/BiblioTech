<?php
// Test étape par étape
session_start();

echo "<h1>Test Étape par Étape</h1>";

echo "<h2>Étape 1: Session</h2>";
echo "Session ID: " . session_id() . "<br>";
echo "Session status: " . session_status() . "<br>";
echo "Session data: ";
print_r($_SESSION);
echo "<br>";

echo "<h2>Étape 2: GET Parameters</h2>";
echo "GET data: ";
print_r($_GET);
echo "<br>";

echo "<h2>Étape 3: Changement de langue</h2>";
if (isset($_GET['lang'])) {
    $lang = $_GET['lang'];
    echo "Langue demandée: $lang<br>";
    
    if (in_array($lang, ['fr', 'ar'])) {
        $_SESSION['language'] = $lang;
        echo "✅ Langue mise en session: $lang<br>";
    } else {
        echo "❌ Langue non valide: $lang<br>";
    }
} else {
    echo "Aucun paramètre lang dans GET<br>";
}

echo "<h2>Étape 4: Inclure le système de langue</h2>";
require_once 'includes/language.php';

echo "<h2>Étape 5: Tester le LanguageManager</h2>";
$lang_manager = LanguageManager::getInstance();
echo "Langue actuelle: " . $lang_manager->getCurrentLanguage() . "<br>";
echo "Langues disponibles: " . implode(', ', $lang_manager->getAvailableLanguages()) . "<br>";

echo "<h2>Étape 6: Tester les traductions</h2>";
echo "site.name: " . __('site.name') . "<br>";
echo "navigation.home: " . __('navigation.home') . "<br>";

echo "<h2>Étape 7: Interface de test</h2>";
echo "<a href='?lang=fr'>Changer vers Français</a><br>";
echo "<a href='?lang=ar'>Changer vers Arabe</a><br>";
echo "<a href='test_step_by_step.php'>Recharger</a><br>";

echo "<h2>Étape 8: Debug complet</h2>";
echo "<pre>";
echo "Session après changement:\n";
print_r($_SESSION);
echo "\nGET après changement:\n";
print_r($_GET);
echo "\nServer info:\n";
echo "REQUEST_URI: " . $_SERVER['REQUEST_URI'] . "\n";
echo "QUERY_STRING: " . ($_SERVER['QUERY_STRING'] ?? 'Aucun') . "\n";
echo "</pre>";
?>
