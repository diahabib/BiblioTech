<?php
// Système de traduction multilingue corrigé pour BiblioTech

class LanguageManager {
    private static $instance = null;
    private $current_language = 'fr';
    private $translations = [];
    private $available_languages = ['fr', 'ar'];
    private $rtl_languages = ['ar'];
    
    private function __construct() {
        $this->loadLanguage();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Charge la langue actuelle
     */
    private function loadLanguage() {
        // S'assurer que la session est démarrée
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Déterminer la langue actuelle
        if (isset($_SESSION['language'])) {
            $this->current_language = $_SESSION['language'];
        } elseif (isset($_GET['lang']) && in_array($_GET['lang'], $this->available_languages)) {
            $this->current_language = $_GET['lang'];
            $_SESSION['language'] = $this->current_language;
        } else {
            // Détection automatique de la langue du navigateur
            $browser_lang = $this->detectBrowserLanguage();
            if ($browser_lang && in_array($browser_lang, $this->available_languages)) {
                $this->current_language = $browser_lang;
                $_SESSION['language'] = $this->current_language;
            }
        }
        
        // Charger les traductions
        $this->loadTranslations();
    }
    
    /**
     * Détecte la langue du navigateur
     */
    private function detectBrowserLanguage() {
        if (!isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            return null;
        }
        
        $languages = explode(',', $_SERVER['HTTP_ACCEPT_LANGUAGE']);
        foreach ($languages as $lang) {
            $lang = strtolower(trim(explode(';', $lang)[0]));
            if (in_array($lang, $this->available_languages)) {
                return $lang;
            }
            // Vérifier les codes de langue courts (fr-FR -> fr)
            $short_lang = explode('-', $lang)[0];
            if (in_array($short_lang, $this->available_languages)) {
                return $short_lang;
            }
        }
        
        return null;
    }
    
    /**
     * Charge les traductions depuis le fichier JSON
     */
    private function loadTranslations() {
        $file_path = __DIR__ . "/../languages/{$this->current_language}.json";
        
        if (file_exists($file_path)) {
            $json_content = file_get_contents($file_path);
            $this->translations = json_decode($json_content, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                error_log("Erreur de décodage JSON pour la langue {$this->current_language}: " . json_last_error_msg());
                $this->translations = [];
            }
        } else {
            error_log("Fichier de langue non trouvé: {$file_path}");
            $this->translations = [];
        }
    }
    
    /**
     * Traduit une clé
     */
    public function translate($key, $default = null) {
        $keys = explode('.', $key);
        $value = $this->translations;
        
        foreach ($keys as $k) {
            if (isset($value[$k])) {
                $value = $value[$k];
            } else {
                return $default !== null ? $default : $key;
            }
        }
        
        return is_string($value) ? $value : ($default !== null ? $default : $key);
    }
    
    /**
     * Alias pour translate
     */
    public function t($key, $default = null) {
        return $this->translate($key, $default);
    }
    
    /**
     * Retourne la langue actuelle
     */
    public function getCurrentLanguage() {
        return $this->current_language;
    }
    
    /**
     * Retourne les langues disponibles
     */
    public function getAvailableLanguages() {
        return $this->available_languages;
    }
    
    /**
     * Change la langue
     */
    public function setLanguage($lang) {
        if (in_array($lang, $this->available_languages)) {
            $this->current_language = $lang;
            $_SESSION['language'] = $lang;
            $this->loadTranslations();
            return true;
        }
        return false;
    }
    
    /**
     * Vérifie si la langue actuelle est RTL
     */
    public function isRTL() {
        return in_array($this->current_language, $this->rtl_languages);
    }
    
    /**
     * Retourne la direction du texte
     */
    public function getTextDirection() {
        return $this->isRTL() ? 'rtl' : 'ltr';
    }
    
    /**
     * Retourne l'attribut dir pour HTML
     */
    public function getDirAttribute() {
        return 'dir="' . $this->getTextDirection() . '"';
    }
    
    /**
     * Retourne la classe CSS pour RTL
     */
    public function getRTLClass() {
        return $this->isRTL() ? 'rtl' : '';
    }
    
    /**
     * Génère l'URL avec le paramètre de langue
     */
    public function getLanguageUrl($url = null) {
        if ($url === null) {
            $url = $_SERVER['REQUEST_URI'];
        }
        
        $parsed_url = parse_url($url);
        $query_params = [];
        
        if (isset($parsed_url['query'])) {
            parse_str($parsed_url['query'], $query_params);
        }
        
        $query_params['lang'] = $this->current_language;
        
        $new_query = http_build_query($query_params);
        $new_url = $parsed_url['path'];
        
        if ($new_query) {
            $new_url .= '?' . $new_query;
        }
        
        return $new_url;
    }
    
    /**
     * Retourne le nom de la langue
     */
    public function getLanguageName($lang = null) {
        if ($lang === null) {
            $lang = $this->current_language;
        }
        
        $names = [
            'fr' => 'Français',
            'ar' => 'العربية'
        ];
        
        return isset($names[$lang]) ? $names[$lang] : $lang;
    }
}

// Fonction globale pour faciliter l'utilisation
function __($key, $default = null) {
    return LanguageManager::getInstance()->translate($key, $default);
}

// Fonction pour obtenir la direction du texte
function get_text_direction() {
    return LanguageManager::getInstance()->getTextDirection();
}

// Fonction pour vérifier si RTL
function is_rtl() {
    return LanguageManager::getInstance()->isRTL();
}

// Fonction pour obtenir l'attribut dir
function get_dir_attribute() {
    return LanguageManager::getInstance()->getDirAttribute();
}

// Fonction pour obtenir la classe RTL
function get_rtl_class() {
    return LanguageManager::getInstance()->getRTLClass();
}

// Fonction pour changer de langue
function change_language($lang) {
    return LanguageManager::getInstance()->setLanguage($lang);
}

// Fonction pour obtenir l'URL avec la langue
function get_language_url($url = null) {
    return LanguageManager::getInstance()->getLanguageUrl($url);
}

// Fonction pour obtenir le nom de la langue
function get_language_name($lang = null) {
    return LanguageManager::getInstance()->getLanguageName($lang);
}
?>
