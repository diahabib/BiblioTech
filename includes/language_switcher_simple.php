<?php
// Sélecteur de langue simplifié
$current_lang = LanguageManager::getInstance()->getCurrentLanguage();
$available_langs = LanguageManager::getInstance()->getAvailableLanguages();
?>

<div class="language-switcher-simple">
    <?php foreach ($available_langs as $lang): ?>
        <a href="?lang=<?php echo $lang; ?>" 
           class="lang-link <?php echo $lang === $current_lang ? 'active' : ''; ?>">
            <?php if ($lang === 'fr'): ?>
                🇫🇷 Français
            <?php elseif ($lang === 'ar'): ?>
                🇸🇦 العربية
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>

<style>
.language-switcher-simple {
    display: flex;
    gap: 10px;
    align-items: center;
}

.lang-link {
    display: inline-block;
    padding: 8px 16px;
    background: #f8f9fa;
    color: #495057;
    text-decoration: none;
    border-radius: 4px;
    border: 1px solid #dee2e6;
    transition: all 0.2s;
}

.lang-link:hover {
    background: #e9ecef;
    color: #007bff;
}

.lang-link.active {
    background: #007bff;
    color: white;
    border-color: #007bff;
}

/* RTL Support */
.rtl .language-switcher-simple {
    flex-direction: row-reverse;
}
</style>
