<?php
// Test de index.php avec le système simplifié
session_start();

// Gérer le changement de langue
if (isset($_GET['lang']) && in_array($_GET['lang'], ['fr', 'ar'])) {
    $_SESSION['language'] = $_GET['lang'];
    header('Location: test_index_fixed.php');
    exit;
}

$current_lang = $_SESSION['language'] ?? 'fr';

// Charger les traductions
$translations = [];
$lang_file = __DIR__ . "/languages/{$current_lang}.json";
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

<!DOCTYPE html>
<html <?php echo get_dir_attribute(); ?> lang="<?php echo get_current_language(); ?>" class="<?php echo get_rtl_class(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('site.name'); ?> - <?php echo __('site.tagline'); ?></title>
    <meta name="description" content="<?php echo __('site.description'); ?>">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <link rel="stylesheet" href="assets/css/rtl.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: <?php echo is_rtl() ? "'Noto Sans Arabic', 'Inter', sans-serif" : "'Inter', sans-serif"; ?>;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <nav class="navbar">
            <div class="nav-container">
                <div class="nav-brand">
                    <i class="fas fa-book-open"></i>
                    <span><?php echo __('site.name'); ?></span>
                </div>
                <ul class="nav-menu">
                    <li><a href="#accueil" class="nav-link"><?php echo __('navigation.home'); ?></a></li>
                    <li><a href="./resources.php" class="nav-link"><?php echo __('navigation.resources'); ?></a></li>
                    <li><a href="./resources.php" class="nav-link"><?php echo __('navigation.filieres'); ?></a></li>
                    <li><a href="#contact" class="nav-link"><?php echo __('navigation.contact'); ?></a></li>
                    <li><a href="auth/login.php" class="nav-link btn-login"><?php echo __('navigation.login'); ?></a></li>
                </ul>
                <?php include 'includes/language_switcher_ultra_simple.php'; ?>
                <div class="hamburger">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </div>
        </nav>
    </header>

    <!-- Hero Section -->
    <section id="accueil" class="hero">
        <div class="hero-container">
            <div class="hero-content">
                <h1 class="hero-title">
                    <?php echo __('home.hero_title'); ?>
                </h1>
                <p class="hero-description">
                    <?php echo __('home.hero_description'); ?>
                </p>
                <div class="hero-buttons">
                    <a href="./resources.php" class="btn btn-primary"><?php echo __('home.explore_resources'); ?></a>
                    <a href="auth/register.php" class="btn btn-secondary"><?php echo __('home.create_account'); ?></a>
                </div>
            </div>
            <div class="hero-image">
                <div class="hero-illustration">
                    <i class="fas fa-graduation-cap"></i>
                    <i class="fas fa-laptop-code"></i>
                    <i class="fas fa-lightbulb"></i>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <div class="container">
            <h2 class="section-title"><?php echo __('home.why_choose'); ?></h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <h3><?php echo __('home.advanced_search'); ?></h3>
                    <p><?php echo __('home.advanced_search_desc'); ?></p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <h3><?php echo __('home.responsive'); ?></h3>
                    <p><?php echo __('home.responsive_desc'); ?></p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3><?php echo __('home.collaborative'); ?></h3>
                    <p><?php echo __('home.collaborative_desc'); ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- Test Section -->
    <section class="test-section" style="background: #f8f9fa; padding: 40px 0;">
        <div class="container">
            <h2 style="text-align: center; margin-bottom: 30px;">Test du Système Multilingue</h2>
            <div style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                <p><strong>Langue actuelle:</strong> <?php echo $current_lang; ?></p>
                <p><strong>Direction:</strong> <?php echo get_text_direction(); ?></p>
                <p><strong>RTL:</strong> <?php echo is_rtl() ? 'Oui' : 'Non'; ?></p>
                <p><strong>Session:</strong> <?php echo $_SESSION['language'] ?? 'Non définie'; ?></p>
                
                <?php if (is_rtl()): ?>
                <div style="direction: rtl; text-align: right; margin-top: 20px; padding: 15px; background: #fff3cd; border-radius: 5px;">
                    <h3>اختبار النص العربي</h3>
                    <p>هذا نص تجريبي للاختبار</p>
                    <p>الأرقام: ١٢٣٤٥٦٧٨٩٠</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3><?php echo __('site.name'); ?></h3>
                    <p><?php echo __('site.description'); ?></p>
                </div>
                <div class="footer-section">
                    <h4><?php echo __('navigation.resources'); ?></h4>
                    <ul>
                        <li><a href="resources.php"><?php echo __('navigation.resources'); ?></a></li>
                        <li><a href="search.php"><?php echo __('navigation.search'); ?></a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4><?php echo __('navigation.contact'); ?></h4>
                    <p><?php echo __('common.email'); ?>: contact@bibliotech.com</p>
                    <p><?php echo __('common.phone'); ?>: +33 1 23 45 67 89</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> <?php echo __('site.name'); ?>. <?php echo __('common.all_rights_reserved'); ?></p>
            </div>
        </div>
    </footer>

    <script src="assets/js/main.js"></script>
</body>
</html>
