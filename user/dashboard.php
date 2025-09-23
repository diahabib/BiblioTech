<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Vérifier que l'utilisateur est connecté
if (!is_logged_in()) {
    redirect('../auth/login.php');
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Récupérer les informations de l'utilisateur
try {
    $stmt = $pdo->prepare("
        SELECT first_name, last_name, email, role, created_at 
        FROM users 
        WHERE id = ?
    ");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    error_log("Erreur récupération utilisateur: " . $e->getMessage());
    $user = null;
}

// Récupérer les ressources favorites
try {
    $stmt = $pdo->prepare("
        SELECT r.*, f.created_at as favorited_at
        FROM favorites f
        JOIN resources r ON f.resource_id = r.id
        WHERE f.user_id = ?
        ORDER BY f.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$user_id]);
    $favorites = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erreur récupération favoris: " . $e->getMessage());
    $favorites = [];
}

// Récupérer les ressources récentes
try {
    $stmt = $pdo->prepare("
        SELECT r.*, 
               CASE 
                   WHEN r.filiere = 'fibre' THEN 'Fibre Optique'
                   WHEN r.filiere = 'web' THEN 'Développement Web'
                   WHEN r.filiere = 'design' THEN 'Design'
                   ELSE r.filiere
               END as filiere_name
        FROM resources r
        WHERE r.is_public = 1 OR r.id IN (
            SELECT resource_id FROM resource_access 
            WHERE user_id = ? AND expires_at > NOW()
        )
        ORDER BY r.created_at DESC
        LIMIT 8
    ");
    $stmt->execute([$user_id]);
    $recent_resources = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erreur récupération ressources récentes: " . $e->getMessage());
    $recent_resources = [];
}

// Récupérer les statistiques
try {
    // Nombre de favoris
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM favorites WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $favorites_count = $stmt->fetch()['count'];
    
    // Nombre de ressources consultées
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM resource_views WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $views_count = $stmt->fetch()['count'];
    
    // Dernière connexion
    $stmt = $pdo->prepare("
        SELECT created_at FROM user_logs 
        WHERE user_id = ? AND action = 'login' 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$user_id]);
    $last_login = $stmt->fetch();
    
} catch (PDOException $e) {
    error_log("Erreur récupération statistiques: " . $e->getMessage());
    $favorites_count = 0;
    $views_count = 0;
    $last_login = null;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Espace - BiblioTech</title>
    <meta name="description" content="Votre espace personnel BiblioTech">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .dashboard-container {
            min-height: 100vh;
            background: var(--gray-50);
            padding-top: 80px;
        }
        
        .dashboard-header {
            background: white;
            padding: var(--spacing-xl) 0;
            border-bottom: 1px solid var(--gray-200);
            margin-bottom: var(--spacing-xl);
        }
        
        .dashboard-header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: var(--spacing-lg);
        }
        
        .user-welcome h1 {
            color: var(--gray-800);
            margin-bottom: var(--spacing-sm);
        }
        
        .user-welcome p {
            color: var(--gray-600);
            margin-bottom: 0;
        }
        
        .user-actions {
            display: flex;
            gap: var(--spacing-md);
            flex-wrap: wrap;
        }
        
        .dashboard-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 var(--spacing-md);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: var(--spacing-lg);
            margin-bottom: var(--spacing-3xl);
        }
        
        .stat-card {
            background: white;
            padding: var(--spacing-xl);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-md);
            border: 1px solid var(--gray-200);
            text-align: center;
            transition: all var(--transition-normal);
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto var(--spacing-lg);
            color: white;
            font-size: var(--font-size-xl);
        }
        
        .stat-number {
            font-size: var(--font-size-3xl);
            font-weight: 700;
            color: var(--gray-800);
            margin-bottom: var(--spacing-sm);
        }
        
        .stat-label {
            color: var(--gray-600);
            font-weight: 500;
        }
        
        .dashboard-sections {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--spacing-xl);
            margin-bottom: var(--spacing-3xl);
        }
        
        .dashboard-section {
            background: white;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-md);
            border: 1px solid var(--gray-200);
            overflow: hidden;
        }
        
        .section-header {
            padding: var(--spacing-lg) var(--spacing-xl);
            border-bottom: 1px solid var(--gray-200);
            background: var(--gray-50);
        }
        
        .section-header h2 {
            color: var(--gray-800);
            margin-bottom: 0;
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
        }
        
        .section-content {
            padding: var(--spacing-xl);
        }
        
        .resource-item {
            display: flex;
            align-items: center;
            gap: var(--spacing-md);
            padding: var(--spacing-md);
            border-radius: var(--radius-lg);
            transition: all var(--transition-fast);
            border: 1px solid transparent;
        }
        
        .resource-item:hover {
            background: var(--gray-50);
            border-color: var(--gray-200);
        }
        
        .resource-icon {
            width: 40px;
            height: 40px;
            background: var(--gray-100);
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray-600);
            font-size: var(--font-size-lg);
        }
        
        .resource-info {
            flex: 1;
        }
        
        .resource-title {
            font-weight: 600;
            color: var(--gray-800);
            margin-bottom: var(--spacing-xs);
            text-decoration: none;
        }
        
        .resource-title:hover {
            color: var(--primary-color);
        }
        
        .resource-meta {
            font-size: var(--font-size-sm);
            color: var(--gray-500);
        }
        
        .resource-actions {
            display: flex;
            gap: var(--spacing-sm);
        }
        
        .btn-icon {
            width: 36px;
            height: 36px;
            border: none;
            border-radius: var(--radius-md);
            background: var(--gray-100);
            color: var(--gray-600);
            cursor: pointer;
            transition: all var(--transition-fast);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-icon:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-icon.favorite {
            background: var(--secondary-color);
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: var(--spacing-2xl);
            color: var(--gray-500);
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: var(--spacing-lg);
            color: var(--gray-300);
        }
        
        .quick-actions {
            background: white;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-md);
            border: 1px solid var(--gray-200);
            padding: var(--spacing-xl);
            margin-bottom: var(--spacing-3xl);
        }
        
        .quick-actions h2 {
            color: var(--gray-800);
            margin-bottom: var(--spacing-lg);
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
        }
        
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: var(--spacing-md);
        }
        
        .action-card {
            display: flex;
            align-items: center;
            gap: var(--spacing-md);
            padding: var(--spacing-lg);
            border-radius: var(--radius-lg);
            background: var(--gray-50);
            text-decoration: none;
            color: var(--gray-700);
            transition: all var(--transition-fast);
            border: 1px solid var(--gray-200);
        }
        
        .action-card:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        
        .action-icon {
            width: 50px;
            height: 50px;
            background: var(--primary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: var(--font-size-lg);
        }
        
        .action-card:hover .action-icon {
            background: white;
            color: var(--primary-color);
        }
        
        @media (max-width: 768px) {
            .dashboard-sections {
                grid-template-columns: 1fr;
            }
            
            .dashboard-header-content {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .user-actions {
                width: 100%;
                justify-content: center;
            }
            
            .actions-grid {
                grid-template-columns: 1fr;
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
                    <li><a href="../index.php" class="nav-link">Accueil</a></li>
                    <li><a href="../resources.php" class="nav-link">Ressources</a></li>
                    <li><a href="profile.php" class="nav-link">Mon Profil</a></li>
                    <li><a href="../auth/logout.php" class="nav-link">Déconnexion</a></li>
                </ul>
                <div class="hamburger">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </div>
        </nav>
    </header>

    <div class="dashboard-container">
        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <div class="dashboard-content">
                <div class="dashboard-header-content">
                    <div class="user-welcome">
                        <h1>Bonjour, <?php echo htmlspecialchars($user['first_name']); ?> !</h1>
                        <p>Bienvenue dans votre espace personnel BiblioTech</p>
                    </div>
                    <div class="user-actions">
                        <a href="../resources.php" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                            Explorer les ressources
                        </a>
                        <a href="profile.php" class="btn btn-outline">
                            <i class="fas fa-user"></i>
                            Mon Profil
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="dashboard-content">
            <!-- Statistiques -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-heart"></i>
                    </div>
                    <div class="stat-number"><?php echo $favorites_count; ?></div>
                    <div class="stat-label">Ressources favorites</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-eye"></i>
                    </div>
                    <div class="stat-number"><?php echo $views_count; ?></div>
                    <div class="stat-label">Ressources consultées</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar"></i>
                    </div>
                    <div class="stat-number"><?php echo $user_role === 'admin' ? 'Admin' : ucfirst($user_role); ?></div>
                    <div class="stat-label">Votre rôle</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo $user ? format_date_fr($user['created_at']) : 'N/A'; ?></div>
                    <div class="stat-label">Membre depuis</div>
                </div>
            </div>

            <!-- Actions rapides -->
            <div class="quick-actions">
                <h2>
                    <i class="fas fa-bolt"></i>
                    Actions rapides
                </h2>
                <div class="actions-grid">
                    <a href="../resources.php" class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-search"></i>
                        </div>
                        <div>
                            <h4>Rechercher</h4>
                            <p>Trouver des ressources</p>
                        </div>
                    </a>
                    
                    <a href="favorites.php" class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-heart"></i>
                        </div>
                        <div>
                            <h4>Mes Favoris</h4>
                            <p>Ressources sauvegardées</p>
                        </div>
                    </a>
                    
                    <a href="profile.php" class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-user-edit"></i>
                        </div>
                        <div>
                            <h4>Mon Profil</h4>
                            <p>Gérer mes informations</p>
                        </div>
                    </a>
                    
                    <?php if ($user_role === 'teacher'): ?>
                    <a href="upload.php" class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-upload"></i>
                        </div>
                        <div>
                            <h4>Partager</h4>
                            <p>Partager une ressource</p>
                        </div>
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sections principales -->
            <div class="dashboard-sections">
                <!-- Ressources favorites -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h2>
                            <i class="fas fa-heart"></i>
                            Mes Favoris
                        </h2>
                    </div>
                    <div class="section-content">
                        <?php if (empty($favorites)): ?>
                            <div class="empty-state">
                                <i class="fas fa-heart-broken"></i>
                                <h3>Aucun favori</h3>
                                <p>Vous n'avez pas encore ajouté de ressources à vos favoris.</p>
                                <a href="../resources.php" class="btn btn-primary">
                                    Découvrir des ressources
                                </a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($favorites as $resource): ?>
                                <div class="resource-item">
                                    <div class="resource-icon">
                                        <i class="fas fa-file-alt"></i>
                                    </div>
                                    <div class="resource-info">
                                        <a href="../resources_details.php?id=<?php echo $resource['id']; ?>" class="resource-title">
                                            <?php echo htmlspecialchars($resource['title']); ?>
                                        </a>
                                        <div class="resource-meta">
                                            <?php echo htmlspecialchars($resource['filiere']); ?> • 
                                            Ajouté le <?php echo format_date_fr($resource['favorited_at']); ?>
                                        </div>
                                    </div>
                                    <div class="resource-actions">
                                        <button class="btn-icon favorite" title="Retirer des favoris" 
                                                onclick="removeFavorite(<?php echo $resource['id']; ?>)">
                                            <i class="fas fa-heart"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <?php if (count($favorites) >= 10): ?>
                                <div class="text-center" style="margin-top: var(--spacing-lg);">
                                    <a href="favorites.php" class="btn btn-outline">
                                        Voir tous mes favoris
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Ressources récentes -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h2>
                            <i class="fas fa-clock"></i>
                            Ressources récentes
                        </h2>
                    </div>
                    <div class="section-content">
                        <?php if (empty($recent_resources)): ?>
                            <div class="empty-state">
                                <i class="fas fa-inbox"></i>
                                <h3>Aucune ressource</h3>
                                <p>Aucune ressource récente disponible.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recent_resources as $resource): ?>
                                <div class="resource-item">
                                    <div class="resource-icon">
                                        <i class="fas fa-file-alt"></i>
                                    </div>
                                    <div class="resource-info">
                                        <a href="../resources_details.php?id=<?php echo $resource['id']; ?>" class="resource-title">
                                            <?php echo htmlspecialchars($resource['title']); ?>
                                        </a>
                                        <div class="resource-meta">
                                            <?php echo htmlspecialchars($resource['filiere_name']); ?> • 
                                            <?php echo format_date_fr($resource['created_at']); ?>
                                        </div>
                                    </div>
                                    <div class="resource-actions">
                                        <button class="btn-icon" title="Ajouter aux favoris" 
                                                onclick="addFavorite(<?php echo $resource['id']; ?>)">
                                            <i class="fas fa-heart"></i>
                                        </button>
                                        <a href="../resources_details.php?id=<?php echo $resource['id']; ?>" 
                                           class="btn-icon" title="Voir la ressource">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <div class="text-center" style="margin-top: var(--spacing-lg);">
                                <a href="../resources.php" class="btn btn-outline">
                                    Voir toutes les ressources
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
    <script>
        // Fonctions pour les favoris
        function addFavorite(resourceId) {
            fetch('../api/favorites.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'add',
                    resource_id: resourceId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Erreur: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur lors de l\'ajout aux favoris');
            });
        }

        function removeFavorite(resourceId) {
            if (confirm('Voulez-vous vraiment retirer cette ressource de vos favoris ?')) {
                fetch('../api/favorites.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'remove',
                        resource_id: resourceId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    alert('Erreur lors de la suppression des favoris');
                });
            }
        }
    </script>
</body>
</html>
