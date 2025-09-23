<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/language.php';
?>
<!DOCTYPE html>
<html <?php echo get_dir_attribute(); ?> lang="<?php echo LanguageManager::getInstance()->getCurrentLanguage(); ?>" class="<?php echo get_rtl_class(); ?>">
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
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li><a href="user/dashboard.php" class="nav-link"><?php echo __('navigation.dashboard'); ?></a></li>
                        <li><a href="auth/logout.php" class="nav-link"><?php echo __('navigation.logout'); ?></a></li>
                    <?php else: ?>
                        <li><a href="auth/login.php" class="nav-link btn-login"><?php echo __('navigation.login'); ?></a></li>
                    <?php endif; ?>
                </ul>
                <?php include 'includes/language_switcher.php'; ?>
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
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Sécurisé</h3>
                    <p>Vos données et ressources sont protégées par des standards de sécurité élevés.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Filières Section -->
    <section id="filières" class="filieres">
        <div class="container">
            <h2 class="section-title">Nos Filières de Formation</h2>
            <div class="filieres-grid">
                <div class="filiere-card">
                    <div class="filiere-icon">
                        <i class="fas fa-fiber-optic"></i>
                    </div>
                    <h3>Fibre Optique</h3>
                    <p>Ressources spécialisées en télécommunications, réseaux et technologies optiques.</p>
                    <a href="resources.php?filiere=fibre" class="btn btn-outline">Explorer</a>
                </div>
                <div class="filiere-card">
                    <div class="filiere-icon">
                        <i class="fas fa-code"></i>
                    </div>
                    <h3>Développement Web</h3>
                    <p>Formation complète en programmation web, frontend et backend.</p>
                    <a href="resources.php?filiere=web" class="btn btn-outline">Explorer</a>
                </div>
                <div class="filiere-card">
                    <div class="filiere-icon">
                        <i class="fas fa-palette"></i>
                    </div>
                    <h3>Design</h3>
                    <p>Créativité numérique, UX/UI, graphisme et design d'interface.</p>
                    <a href="resources.php?filiere=design" class="btn btn-outline">Explorer</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number">500+</div>
                    <div class="stat-label">Ressources</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">1000+</div>
                    <div class="stat-label">Utilisateurs</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">50+</div>
                    <div class="stat-label">Formateurs</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">24/7</div>
                    <div class="stat-label">Disponible</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="contact">
        <div class="container">
            <h2 class="section-title">Contactez-nous</h2>
            <div class="contact-content">
                <div class="contact-info">
                    <div class="contact-item">
                        <i class="fas fa-envelope"></i>
                        <div>
                            <h4>Email</h4>
                            <p>contact@bibliotech.com</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-phone"></i>
                        <div>
                            <h4>Téléphone</h4>
                            <p>+222 35 22 23 46</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <h4>Adresse</h4>
                            <p>123 Rue de la Formation, Nouakchott</p>
                        </div>
                    </div>
                </div>
                <form class="contact-form">
                    <div class="form-group">
                        <input type="text" placeholder="Votre nom" required>
                    </div>
                    <div class="form-group">
                        <input type="email" placeholder="Votre email" required>
                    </div>
                    <div class="form-group">
                        <textarea placeholder="Votre message" rows="5" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Envoyer le message</button>
                </form>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>BiblioTech</h3>
                    <p>La bibliothèque numérique moderne pour vos formations et ressources pédagogiques.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
                <div class="footer-section">
                    <h4>Liens rapides</h4>
                    <ul>
                        <li><a href="#accueil">Accueil</a></li>
                        <li><a href="#ressources">Ressources</a></li>
                        <li><a href="#filières">Filières</a></li>
                        <li><a href="#contact">Contact</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Support</h4>
                    <ul>
                        <li><a href="#">Aide</a></li>
                        <li><a href="#">FAQ</a></li>
                        <li><a href="#">Documentation</a></li>
                        <li><a href="#">Contact support</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Légal</h4>
                    <ul>
                        <li><a href="#">Mentions légales</a></li>
                        <li><a href="#">Politique de confidentialité</a></li>
                        <li><a href="#">Conditions d'utilisation</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2025 BiblioTech. Tous droits réservés.</p>
            </div>
        </div>
    </footer>

    <script src="assets/js/main.js"></script>
</body>
</html>
