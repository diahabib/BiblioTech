<?php
// Composant de sélection de langue
require_once 'language.php';

$lang_manager = LanguageManager::getInstance();
$current_lang = $lang_manager->getCurrentLanguage();
$available_langs = $lang_manager->getAvailableLanguages();
?>

<div class="language-switcher">
    <div class="language-dropdown">
        <button class="language-toggle" onclick="toggleLanguageDropdown()">
            <i class="fas fa-globe"></i>
            <span><?php echo $lang_manager->getLanguageName($current_lang); ?></span>
            <i class="fas fa-chevron-down"></i>
        </button>
        
        <div class="language-menu" id="languageMenu">
            <?php foreach ($available_langs as $lang): ?>
                <a href="?lang=<?php echo $lang; ?>" 
                   class="language-option <?php echo $lang === $current_lang ? 'active' : ''; ?>"
                   data-lang="<?php echo $lang; ?>">
                    <span class="language-flag">
                        <?php if ($lang === 'fr'): ?>
                            🇫🇷
                        <?php elseif ($lang === 'ar'): ?>
                            🇸🇦
                        <?php endif; ?>
                    </span>
                    <span class="language-name"><?php echo $lang_manager->getLanguageName($lang); ?></span>
                    <?php if ($lang === $current_lang): ?>
                        <i class="fas fa-check"></i>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<style>
.language-switcher {
    position: relative;
    display: inline-block;
}

.language-dropdown {
    position: relative;
}

.language-toggle {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
    padding: var(--spacing-sm) var(--spacing-md);
    background: var(--gray-100);
    border: 2px solid var(--gray-200);
    border-radius: var(--radius-md);
    color: var(--gray-500);
    cursor: pointer;
    transition: all var(--transition-fast);
    font-size: var(--font-size-sm);
    font-weight: 500;
}

.language-toggle:hover {
    background: var(--gray-200);
    border-color: var(--gray-300);
}

.language-toggle i:last-child {
    font-size: var(--font-size-xs);
    transition: transform var(--transition-fast);
}

.language-toggle.active i:last-child {
    transform: rotate(180deg);
}

.language-menu {
    position: absolute;
    top: 100%;
    right: 0;
    background: white;
    border: 2px solid var(--gray-200);
    border-radius: var(--radius-md);
    box-shadow: var(--shadow-lg);
    min-width: 150px;
    z-index: 1000;
    opacity: 0;
    visibility: hidden;
    transform: translateY(-10px);
    transition: all var(--transition-fast);
}

.language-menu.show {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

.language-option {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
    padding: var(--spacing-sm) var(--spacing-md);
    color: var(--gray-500);
    text-decoration: none;
    transition: all var(--transition-fast);
    border-bottom: 1px solid var(--gray-100);
}

.language-option:last-child {
    border-bottom: none;
}

.language-option:hover {
    background: var(--gray-50);
    color: var(--primary-color);
}

.language-option.active {
    background: var(--primary-color);
    color: white;
}

.language-option.active:hover {
    background: var(--primary-dark);
}

.language-flag {
    font-size: var(--font-size-lg);
}

.language-name {
    flex: 1;
    font-weight: 500;
}

.language-option i {
    font-size: var(--font-size-xs);
}

/* RTL Support */
.rtl .language-menu {
    right: auto;
    left: 0;
}

.rtl .language-toggle {
    flex-direction: row-reverse;
}

.rtl .language-option {
    flex-direction: row-reverse;
}

.rtl .language-option i {
    margin-left: var(--spacing-sm);
    margin-right: 0;
}

/* Mobile */
@media (max-width: 767px) {
    .language-toggle {
        padding: var(--spacing-xs) var(--spacing-sm);
        font-size: var(--font-size-xs);
    }
    
    .language-menu {
        min-width: 120px;
    }
    
    .language-option {
        padding: var(--spacing-xs) var(--spacing-sm);
        font-size: var(--font-size-sm);
    }
}
</style>

<script>
function toggleLanguageDropdown() {
    const menu = document.getElementById('languageMenu');
    const toggle = document.querySelector('.language-toggle');
    
    menu.classList.toggle('show');
    toggle.classList.toggle('active');
}

// Fermer le menu en cliquant à l'extérieur
document.addEventListener('click', function(event) {
    const switcher = document.querySelector('.language-switcher');
    const menu = document.getElementById('languageMenu');
    const toggle = document.querySelector('.language-toggle');
    
    if (!switcher.contains(event.target)) {
        menu.classList.remove('show');
        toggle.classList.remove('active');
    }
});

// Animation de l'icône
document.querySelector('.language-toggle').addEventListener('click', function() {
    const icon = this.querySelector('i:last-child');
    icon.style.transform = menu.classList.contains('show') ? 'rotate(180deg)' : 'rotate(0deg)';
});
</script>
