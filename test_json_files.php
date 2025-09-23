<?php
// Test des fichiers JSON
echo "<h1>Test des Fichiers JSON</h1>";

$fr_file = __DIR__ . '/languages/fr.json';
$ar_file = __DIR__ . '/languages/ar.json';

echo "<h2>Fichier Français</h2>";
if (file_exists($fr_file)) {
    echo "✅ Fichier existe<br>";
    $content = file_get_contents($fr_file);
    echo "Taille: " . strlen($content) . " caractères<br>";
    
    $data = json_decode($content, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        echo "✅ JSON valide<br>";
        echo "Clés principales: " . implode(', ', array_keys($data)) . "<br>";
        
        if (isset($data['site']['name'])) {
            echo "site.name: " . $data['site']['name'] . "<br>";
        }
        if (isset($data['navigation']['home'])) {
            echo "navigation.home: " . $data['navigation']['home'] . "<br>";
        }
    } else {
        echo "❌ Erreur JSON: " . json_last_error_msg() . "<br>";
    }
} else {
    echo "❌ Fichier n'existe pas<br>";
}

echo "<h2>Fichier Arabe</h2>";
if (file_exists($ar_file)) {
    echo "✅ Fichier existe<br>";
    $content = file_get_contents($ar_file);
    echo "Taille: " . strlen($content) . " caractères<br>";
    
    $data = json_decode($content, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        echo "✅ JSON valide<br>";
        echo "Clés principales: " . implode(', ', array_keys($data)) . "<br>";
        
        if (isset($data['site']['name'])) {
            echo "site.name: " . $data['site']['name'] . "<br>";
        }
        if (isset($data['navigation']['home'])) {
            echo "navigation.home: " . $data['navigation']['home'] . "<br>";
        }
    } else {
        echo "❌ Erreur JSON: " . json_last_error_msg() . "<br>";
    }
} else {
    echo "❌ Fichier n'existe pas<br>";
}

echo "<h2>Test de Lecture</h2>";
echo "<pre>";
echo "Contenu FR (premiers 500 caractères):\n";
echo substr(file_get_contents($fr_file), 0, 500) . "...\n\n";
echo "Contenu AR (premiers 500 caractères):\n";
echo substr(file_get_contents($ar_file), 0, 500) . "...\n";
echo "</pre>";
?>
