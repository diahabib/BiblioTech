<?php
// Système de langue simplifié qui fonctionne
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Gérer le changement de langue
if (isset($_GET['lang']) && in_array($_GET['lang'], ['fr', 'ar'])) {
    $_SESSION['language'] = $_GET['lang'];
    // Rediriger pour éviter la resoumission
    $current_url = strtok($_SERVER['REQUEST_URI'], '?');
    header('Location: ' . $current_url);
    exit;
}

// Déterminer la langue actuelle
$current_lang = $_SESSION['language'] ?? 'fr';

// Charger les traductions
$translations = [];
$lang_file = __DIR__ . "/../languages/{$current_lang}.json";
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
