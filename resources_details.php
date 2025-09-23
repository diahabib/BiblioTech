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
    <link rel="stylesheet" href="assets/css/resource-details.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
                    <li><a href="resources.php" class="nav-link">Filières</a></li>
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
                                <a href="resources_details.php?id=<?php echo $related_resource['id']; ?>" class="related-item">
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