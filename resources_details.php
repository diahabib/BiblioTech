<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Vérifier si l'utilisateur a accès à la ressource
if (!isset($_GET['id'])) {
    header('HTTP/1.0 404 Not Found');
    die('Ressource non trouvée');
}

$resource_id = intval($_GET['id']);
$user_id = is_logged_in() ? $_SESSION['user_id'] : null;

// Récupérer les informations de la ressource
try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.first_name, u.last_name,
               CONCAT(u.first_name, ' ', u.last_name) as author_name,
               f.name as filiere_name,
               f.color as filiere_color,
               (SELECT COUNT(*) FROM favorites WHERE resource_id = r.id) as favorites_count,
               (SELECT COUNT(*) FROM resource_views WHERE resource_id = r.id) as views_count,
               (SELECT COUNT(*) FROM resource_downloads WHERE resource_id = r.id) as downloads_count,
               (SELECT 1 FROM favorites WHERE resource_id = r.id AND user_id = ?) as is_favorite
        FROM resources r
        LEFT JOIN users u ON r.author_id = u.id
        LEFT JOIN filieres f ON r.filiere = f.slug
        WHERE r.id = ?
    ");
    $stmt->execute([$user_id, $resource_id]);
    $resource = $stmt->fetch();
    
    if (!$resource) {
        header('HTTP/1.0 404 Not Found');
        die('Ressource non trouvée');
    }
    
    // Vérifier les droits d'accès
    if (!$resource['is_public']) {
        if (!is_logged_in()) {
            redirect('auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        }
        
        if (!can_access_resource($user_id, $resource_id)) {
            header('HTTP/1.0 403 Forbidden');
            die('Accès refusé à cette ressource');
        }
    }
    
    // Enregistrer la vue
    if (is_logged_in()) {
        $view_stmt = $pdo->prepare("
            INSERT INTO resource_views (user_id, resource_id, ip_address, user_agent) 
            VALUES (?, ?, ?, ?)
        ");
        $view_stmt->execute([
            $user_id,
            $resource_id,
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    }
    
} catch (PDOException $e) {
    error_log("Erreur récupération ressource: " . $e->getMessage());
    header('HTTP/1.0 500 Internal Server Error');
    die('Erreur serveur');
}

// Gestion des favoris
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_logged_in()) {
    if (isset($_POST['add_favorite'])) {
        try {
            $stmt = $pdo->prepare("INSERT INTO favorites (user_id, resource_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $resource_id]);
            header("Location: " . $_SERVER['REQUEST_URI']);
            exit;
        } catch (PDOException $e) {
            $error = "Cette ressource est déjà dans vos favoris";
        }
    } elseif (isset($_POST['remove_favorite'])) {
        try {
            $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND resource_id = ?");
            $stmt->execute([$user_id, $resource_id]);
            header("Location: " . $_SERVER['REQUEST_URI']);
            exit;
        } catch (PDOException $e) {
            $error = "Erreur lors de la suppression des favoris";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($resource['title']); ?> - BiblioTech</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            /* Couleurs améliorées pour la lisibilité */
            --text-primary: #1a1a1a;
            --text-secondary: #4a5568;
            --text-muted: #718096;
            --text-light: #a0aec0;
            --bg-primary: #ffffff;
            --bg-secondary: #f8f9fa;
            --border-light: #e2e8f0;
            --border-medium: #cbd5e0;
            --primary-color: #3182ce;
            --primary-hover: #2c5aa0;
            --success-color: #38a169;
            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.1);
            --shadow-md: 0 4px 6px rgba(0, 0, 0, 0.07);
            --shadow-lg: 0 10px 15px rgba(0, 0, 0, 0.1);
        }

        .resource-detail-container {
            min-height: 100vh;
            background: var(--bg-secondary);
            padding-top: 100px;
        }
        
        .resource-header {
            background: var(--bg-primary);
            padding: 2rem 0;
            border-bottom: 1px solid var(--border-light);
            box-shadow: var(--shadow-sm);
        }
        
        .resource-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }
        
        .resource-breadcrumb {
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
            color: var(--text-muted);
        }
        
        .resource-breadcrumb a {
            color: var(--primary-color);
            text-decoration: none;
            transition: color 0.2s ease;
        }
        
        .resource-breadcrumb a:hover {
            color: var(--primary-hover);
        }
        
        .resource-breadcrumb span {
            color: var(--text-primary);
            font-weight: 500;
        }
        
        .resource-main {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .resource-card {
            background: var(--bg-primary);
            border-radius: 12px;
            box-shadow: var(--shadow-md);
            overflow: hidden;
            border: 1px solid var(--border-light);
        }
        
        .resource-card-header {
            padding: 2rem;
            border-bottom: 1px solid var(--border-light);
            position: relative;
        }
        
        .resource-filiere {
            position: absolute;
            top: 2rem;
            right: 2rem;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            color: white;
            background: <?php echo $resource['filiere_color'] ?? '#3182ce'; ?>;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .resource-title {
            font-size: 1.875rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 1rem;
            line-height: 1.3;
            padding-right: 8rem; /* Espace pour la filière */
        }
        
        .resource-meta {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        
        .resource-author {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-secondary);
            font-weight: 500;
        }
        
        .resource-author i {
            color: var(--text-muted);
        }
        
        .resource-date {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-muted);
            font-size: 0.875rem;
        }
        
        .resource-stats {
            display: flex;
            gap: 2rem;
            flex-wrap: wrap;
        }
        
        .stat {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-secondary);
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .stat i {
            color: var(--primary-color);
            width: 16px;
        }
        
        .resource-card-body {
            padding: 2rem;
        }
        
        .resource-description {
            color: var(--text-secondary);
            line-height: 1.7;
            margin-bottom: 2rem;
            font-size: 1rem;
        }
        
        .resource-actions {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 0.875rem;
        }
        
        .btn-primary {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-hover);
        }
        
        .btn-outline {
            background: transparent;
            color: var(--text-secondary);
            border: 1px solid var(--border-medium);
        }
        
        .btn-outline:hover {
            background: var(--bg-secondary);
            color: var(--text-primary);
        }
        
        .resource-sidebar {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .sidebar-card {
            background: var(--bg-primary);
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-light);
        }
        
        .sidebar-card h3 {
            color: var(--text-primary);
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--border-light);
            font-size: 1.125rem;
            font-weight: 600;
        }
        
        .file-info {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--border-light);
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-label {
            color: var(--text-muted);
            font-weight: 500;
            font-size: 0.875rem;
        }
        
        .info-value {
            color: var(--text-primary);
            font-weight: 600;
        }
        
        .related-resources {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .related-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem;
            border-radius: 8px;
            background: var(--bg-secondary);
            text-decoration: none;
            color: var(--text-secondary);
            transition: all 0.2s ease;
            border: 1px solid var(--border-light);
        }
        
        .related-item:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        
        .related-icon {
            width: 40px;
            height: 40px;
            background: var(--bg-primary);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-color);
            font-size: 1rem;
        }
        
        .related-item:hover .related-icon {
            background: white;
            color: var(--primary-color);
        }
        
        .related-title {
            font-weight: 500;
            font-size: 0.875rem;
            line-height: 1.4;
        }
        
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .alert-error {
            background: #fed7d7;
            color: #c53030;
            border: 1px solid #feb2b2;
        }
        
        /* Navigation améliorée */
        .header {
            background: var(--bg-primary);
            box-shadow: var(--shadow-md);
            border-bottom: 1px solid var(--border-light);
        }
        
        .nav-link {
            color: var(--text-secondary) !important;
            font-weight: 500;
        }
        
        .nav-link:hover,
        .nav-link.active {
            color: var(--primary-color) !important;
        }
        
        .nav-brand {
            color: var(--text-primary) !important;
            font-weight: 700;
        }
        
        @media (max-width: 768px) {
            .resource-main {
                grid-template-columns: 1fr;
            }
            
            .resource-actions {
                flex-direction: column;
            }
            
            .resource-title {
                font-size: 1.5rem;
                padding-right: 0;
            }
            
            .resource-filiere {
                position: static;
                display: inline-block;
                margin-bottom: 1rem;
            }
            
            .resource-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.75rem;
            }
            
            .resource-stats {
                gap: 1rem;
            }
        }
        
        @media (max-width: 480px) {
            .resource-content {
                padding: 1rem 0.75rem;
            }
            
            .resource-card-header,
            .resource-card-body,
            .sidebar-card {
                padding: 1.5rem;
            }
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
                    <span>BiblioTech</span>
                </div>
                <ul class="nav-menu">
                    <li><a href="index.php" class="nav-link">Accueil</a></li>
                    <li><a href="resources.php" class="nav-link active">Ressources</a></li>
                    <li><a href="#filières" class="nav-link">Filières</a></li>
                    <li><a href="#contact" class="nav-link">Contact</a></li>
                    <?php if (is_logged_in()): ?>
                        <li><a href="user/dashboard.php" class="nav-link">Mon Espace</a></li>
                        <li><a href="auth/logout.php" class="nav-link">Déconnexion</a></li>
                    <?php else: ?>
                        <li><a href="auth/login.php" class="nav-link btn-login">Connexion</a></li>
                    <?php endif; ?>
                </ul>
                <div class="hamburger">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </div>
        </nav>
    </header>

    <div class="resource-detail-container">
        <!-- Header -->
        <div class="resource-header">
            <div class="resource-content">
                <div class="resource-breadcrumb">
                    <a href="index.php">Accueil</a> > 
                    <a href="resources.php">Ressources</a> > 
                    <span><?php echo htmlspecialchars($resource['title']); ?></span>
                </div>
            </div>
        </div>

        <div class="resource-content">
            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="resource-main">
                <!-- Contenu principal -->
                <div class="resource-card">
                    <div class="resource-card-header">
                        <span class="resource-filiere"><?php echo htmlspecialchars($resource['filiere_name']); ?></span>
                        <h1 class="resource-title"><?php echo htmlspecialchars($resource['title']); ?></h1>
                        
                        <div class="resource-meta">
                            <div class="resource-author">
                                <i class="fas fa-user"></i>
                                <?php echo htmlspecialchars($resource['author_name']); ?>
                            </div>
                            <div class="resource-date">
                                <i class="fas fa-calendar"></i>
                                <?php echo format_date_fr($resource['created_at']); ?>
                            </div>
                        </div>
                        
                        <div class="resource-stats">
                            <div class="stat">
                                <i class="fas fa-eye"></i>
                                <?php echo $resource['views_count']; ?> vues
                            </div>
                            <div class="stat">
                                <i class="fas fa-download"></i>
                                <?php echo $resource['downloads_count']; ?> téléchargements
                            </div>
                            <div class="stat">
                                <i class="fas fa-heart"></i>
                                <?php echo $resource['favorites_count']; ?> favoris
                            </div>
                        </div>
                    </div>
                    
                    <div class="resource-card-body">
                        <?php if (!empty($resource['description'])): ?>
                            <div class="resource-description">
                                <?php echo nl2br(htmlspecialchars($resource['description'])); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="resource-actions">
                            <?php if ($resource['type'] === 'link' && !empty($resource['external_url'])): ?>
                                <a href="<?php echo htmlspecialchars($resource['external_url']); ?>" 
                                   class="btn btn-primary" target="_blank">
                                    <i class="fas fa-external-link-alt"></i>
                                    Accéder au lien
                                </a>
                            <?php elseif (!empty($resource['file_path'])): ?>
                                <a href="download.php?id=<?php echo $resource['id']; ?>" class="btn btn-primary">
                                    <i class="fas fa-download"></i>
                                    Télécharger
                                </a>
                            <?php endif; ?>
                            
                            <?php if (is_logged_in()): ?>
                                <?php if ($resource['is_favorite']): ?>
                                    <form method="POST" style="display: inline;">
                                        <button type="submit" name="remove_favorite" class="btn btn-outline">
                                            <i class="fas fa-heart"></i>
                                            Retirer des favoris
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" style="display: inline;">
                                        <button type="submit" name="add_favorite" class="btn btn-outline">
                                            <i class="fas fa-heart"></i>
                                            Ajouter aux favoris
                                        </button>
                                    </form>
                                <?php endif; ?>
                            <?php else: ?>
                                <a href="auth/login.php" class="btn btn-outline">
                                    <i class="fas fa-heart"></i>
                                    Connectez-vous pour ajouter aux favoris
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Sidebar -->
                <div class="resource-sidebar">
                    <div class="sidebar-card">
                        <h3>Informations</h3>
                        <div class="file-info">
                            <div class="info-item">
                                <span class="info-label">Type:</span>
                                <span class="info-value"><?php echo strtoupper($resource['type']); ?></span>
                            </div>
                            
                            <?php if (!empty($resource['file_size'])): ?>
                            <div class="info-item">
                                <span class="info-label">Taille:</span>
                                <span class="info-value"><?php echo format_file_size($resource['file_size']); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <div class="info-item">
                                <span class="info-label">Filière:</span>
                                <span class="info-value"><?php echo htmlspecialchars($resource['filiere_name']); ?></span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">Visibilité:</span>
                                <span class="info-value"><?php echo $resource['is_public'] ? 'Publique' : 'Privée'; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Ressources similaires -->
                    <div class="sidebar-card">
                        <h3>Ressources similaires</h3>
                        <div class="related-resources">
                            <?php
                            try {
                                $stmt = $pdo->prepare("
                                    SELECT id, title, type 
                                    FROM resources 
                                    WHERE filiere = ? AND id != ? AND is_public = 1 
                                    ORDER BY created_at DESC 
                                    LIMIT 5
                                ");
                                $stmt->execute([$resource['filiere'], $resource_id]);
                                $related = $stmt->fetchAll();
                                
                                if (empty($related)): ?>
                                    <p style="color: var(--text-muted); font-style: italic; text-align: center; padding: 1rem;">
                                        Aucune ressource similaire trouvée
                                    </p>
                                <?php else:
                                    foreach ($related as $related_resource):
                            ?>
                                <a href="ressource_detail.php?id=<?php echo $related_resource['id']; ?>" class="related-item">
                                    <div class="related-icon">
                                        <i class="fas fa-file-<?php echo $related_resource['type'] === 'pdf' ? 'pdf' : 'alt'; ?>"></i>
                                    </div>
                                    <div class="related-title">
                                        <?php echo htmlspecialchars($related_resource['title']); ?>
                                    </div>
                                </a>
                            <?php 
                                    endforeach;
                                endif;
                            } catch (PDOException $e) {
                                echo '<p style="color: var(--text-muted); font-style: italic; text-align: center; padding: 1rem;">Erreur lors du chargement des ressources similaires</p>';
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>