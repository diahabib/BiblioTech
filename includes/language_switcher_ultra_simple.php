<?php
// Sélecteur de langue ultra simple qui fonctionne
$current_lang = $_SESSION['language'] ?? 'fr';
?>

<div class="language-switcher-ultra-simple">
    <a href="?lang=fr" class="lang-link <?php echo $current_lang === 'fr' ? 'active' : ''; ?>">
        🇫🇷 Français
    </a>
    <a href="?lang=ar" class="lang-link <?php echo $current_lang === 'ar' ? 'active' : ''; ?>">
        🇸🇦 العربية
    </a>
</div>

<style>
.language-switcher-ultra-simple {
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
    font-size: 14px;
}

.lang-link:hover {
    background: #e9ecef;
    color: #007bff;
    text-decoration: none;
}

.lang-link.active {
    background: #007bff;
    color: white;
    border-color: #007bff;
}

/* RTL Support */
.rtl .language-switcher-ultra-simple {
    flex-direction: row-reverse;
}

/* Responsive */
@media (max-width: 767px) {
    .language-switcher-ultra-simple {
        flex-direction: column;
        gap: 5px;
    }
    
    .lang-link {
        padding: 6px 12px;
        font-size: 12px;
    }
}
</style>
