<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Vérifier que l'utilisateur est connecté et est admin
if (!is_logged_in() || !is_admin()) {
    redirect('../auth/login.php');
}

$user_id = $_SESSION['user_id'];

// Récupérer les statistiques globales
try {
    // Nombre total d'utilisateurs
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users");
    $stmt->execute();
    $total_users = $stmt->fetch()['count'];
    
    // Nombre total de ressources
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM resources");
    $stmt->execute();
    $total_resources = $stmt->fetch()['count'];
    
    // Nombre de nouveaux utilisateurs ce mois
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM users 
        WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())
    ");
    $stmt->execute();
    $new_users_month = $stmt->fetch()['count'];
    
    // Nombre de nouvelles ressources ce mois
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM resources 
        WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())
    ");
    $stmt->execute();
    $new_resources_month = $stmt->fetch()['count'];
    
    // Utilisateurs par rôle
    $stmt = $pdo->prepare("
        SELECT role, COUNT(*) as count 
        FROM users 
        GROUP BY role
    ");
    $stmt->execute();
    $users_by_role = $stmt->fetchAll();
    
    // Ressources par filière
    $stmt = $pdo->prepare("
        SELECT filiere, COUNT(*) as count 
        FROM resources 
        GROUP BY filiere
    ");
    $stmt->execute();
    $resources_by_filiere = $stmt->fetchAll();
    
    // Derniers utilisateurs inscrits
    $stmt = $pdo->prepare("
        SELECT id, first_name, last_name, email, role, created_at, is_active
        FROM users 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $stmt->execute();
    $recent_users = $stmt->fetchAll();
    
    // Dernières ressources ajoutées
    $stmt = $pdo->prepare("
        SELECT id, title, filiere, created_at, is_public
        FROM resources 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $stmt->execute();
    $recent_resources = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Erreur récupération statistiques admin: " . $e->getMessage());
    $total_users = 0;
    $total_resources = 0;
    $new_users_month = 0;
    $new_resources_month = 0;
    $users_by_role = [];
    $resources_by_filiere = [];
    $recent_users = [];
    $recent_resources = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - BiblioTech</title>
    <meta name="description" content="Administration BiblioTech">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/responsive.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .admin-container {
            min-height: 100vh;
            background: var(--gray-50);
            padding-top: 80px;
        }
        
        .admin-header {
            background: white;
            padding: var(--spacing-xl) 0;
            border-bottom: 1px solid var(--gray-200);
            margin-bottom: var(--spacing-xl);
        }
        
        .admin-header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: var(--spacing-lg);
        }
        
        .admin-welcome h1 {
            color: var(--gray-300);
            margin-bottom: var(--spacing-sm);
        }
        
        .admin-welcome p {
            color: var(--gray-100);
            margin-bottom: 0;
        }
        
        .admin-actions {
            display: flex;
            gap: var(--spacing-md);
            flex-wrap: wrap;
        }
        
        .admin-content {
            max-width: 1400px;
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
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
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
            color: var(--gray-600);
            margin-bottom: var(--spacing-sm);
        }
        
        .stat-label {
            color: var(--gray-400);
            font-weight: 500;
        }
        
        .stat-change {
            font-size: var(--font-size-sm);
            color: var(--success-color);
            font-weight: 500;
        }
        
        .admin-sections {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: var(--spacing-xl);
            margin-bottom: var(--spacing-3xl);
        }
        
        .admin-section {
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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .section-header h2 {
            color: var(--gray-800);
            margin-bottom: 0;
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
        }
        
        .section-header .btn {
            font-size: var(--font-size-sm);
            padding: var(--spacing-sm) var(--spacing-md);
        }
        
        .section-content {
            padding: var(--spacing-xl);
        }
        
        .data-item {
            display: flex;
            align-items: center;
            gap: var(--spacing-md);
            padding: var(--spacing-md);
            border-radius: var(--radius-lg);
            transition: all var(--transition-fast);
            border: 1px solid transparent;
            margin-bottom: var(--spacing-sm);
        }
        
        .data-item:hover {
            background: var(--gray-50);
            border-color: var(--gray-200);
        }
        
        .data-item:last-child {
            margin-bottom: 0;
        }
        
        .data-icon {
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
        
        .data-info {
            flex: 1;
        }
        
        .data-title {
            font-weight: 600;
            color: var(--gray-400);
            margin-bottom: var(--spacing-xs);
        }
        
        .data-meta {
            font-size: var(--font-size-sm);
            color: var(--gray-500);
        }
        
        .data-actions {
            display: flex;
            gap: var(--spacing-sm);
        }
        
        .btn-icon {
            width: 32px;
            height: 32px;
            border: none;
            border-radius: var(--radius-md);
            background: var(--gray-100);
            color: var(--gray-600);
            cursor: pointer;
            transition: all var(--transition-fast);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--font-size-sm);
        }
        
        .btn-icon:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-icon.edit:hover {
            background: var(--info-color);
        }
        
        .btn-icon.delete:hover {
            background: var(--error-color);
        }
        
        .status-badge {
            padding: var(--spacing-xs) var(--spacing-sm);
            border-radius: var(--radius-sm);
            font-size: var(--font-size-xs);
            font-weight: 500;
            text-transform: uppercase;
        }
        
        .status-active {
            background: var(--success-color);
            color: white;
        }
        
        .status-inactive {
            background: var(--gray-400);
            color: white;
        }
        
        .status-public {
            background: var(--info-color);
            color: white;
        }
        
        .status-private {
            background: var(--warning-color);
            color: white;
        }
        
        .charts-section {
            background: white;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-md);
            border: 1px solid var(--gray-200);
            padding: var(--spacing-xl);
            margin-bottom: var(--spacing-3xl);
        }
        
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: var(--spacing-xl);
        }
        
        .chart-container {
            text-align: center;
        }
        
        .chart-title {
            color: var(--gray-800);
            margin-bottom: var(--spacing-lg);
            font-size: var(--font-size-lg);
        }
        
        .chart-placeholder {
            width: 100%;
            height: 200px;
            background: var(--gray-100);
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray-500);
            font-size: var(--font-size-sm);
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
        
        @media (max-width: 1024px) {
            .admin-sections {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .admin-header-content {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .admin-actions {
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
                    <li><a href="resources.php" class="nav-link">Ressources</a></li>
                    <li><a href="users.php" class="nav-link">Utilisateurs</a></li>
                    <li><a href="resources.php" class="nav-link">Gestion</a></li>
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

    <div class="admin-container">
        <!-- Admin Header -->
        <div class="admin-header">
            <div class="admin-content">
                <div class="admin-header-content">
                    <div class="admin-welcome">
                        <h1>Dashboard Administrateur</h1>
                        <p>Gérez votre plateforme BiblioTech</p>
                    </div>
                    <div class="admin-actions">
                        <a href="users.php" class="btn btn-primary">
                            <i class="fas fa-users"></i>
                            Gérer les utilisateurs
                        </a>
                        <a href="resources.php" class="btn btn-primary">
                            <i class="fas fa-file-alt"></i>
                            Gérer les ressources
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="admin-content">
            <!-- Statistiques -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_users; ?></div>
                    <div class="stat-label">Utilisateurs totaux</div>
                    <div class="stat-change">+<?php echo $new_users_month; ?> ce mois</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_resources; ?></div>
                    <div class="stat-label">Ressources totales</div>
                    <div class="stat-change">+<?php echo $new_resources_month; ?> ce mois</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_users > 0 ? round(($total_resources / $total_users) * 100, 1) : 0; ?>%</div>
                    <div class="stat-label">Taux d'engagement</div>
                    <div class="stat-change">Ressources/Utilisateur</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="stat-number">Admin</div>
                    <div class="stat-label">Votre rôle</div>
                    <div class="stat-change">Accès complet</div>
                </div>
            </div>

            <!-- Actions rapides -->
            <div class="quick-actions">
                <h2>
                    <i class="fas fa-bolt"></i>
                    Actions rapides
                </h2>
                <div class="actions-grid">
                    <a href="users.php" class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <div>
                            <h4>Ajouter un utilisateur</h4>
                            <p>Créer un nouveau compte</p>
                        </div>
                    </a>
                    
                    <a href="./resources.php" class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-upload"></i>
                        </div>
                        <div>
                            <h4>Ajouter une ressource</h4>
                            <p>Partager du contenu</p>
                        </div>
                    
                    <!--<a href="reports.php" class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-chart-bar"></i>
                        </div>
                        <div>
                            <h4>Rapports</h4>
                            <p>Analyser les données</p>
                        </div>
                    </a>
                    </a>!-->
                    
                    <a href="settings.php" class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-cog"></i>
                        </div>
                        <div>
                            <h4>Paramètres</h4>
                            <p>Configurer la plateforme</p>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Sections principales -->
            <div class="admin-sections">
                <!-- Dernières activités -->
                <div class="admin-section">
                    <div class="section-header">
                        <h2>
                            <i class="fas fa-clock"></i>
                            Dernières activités
                        </h2>
                        <!--<a href="activity.php" class="btn btn-outline">Voir tout</a>-->
                    </div>
                    <div class="section-content">
                        <div class="data-item">
                            <div class="data-icon">
                                <i class="fas fa-user-plus"></i>
                            </div>
                            <div class="data-info">
                                <div class="data-title">Nouveaux utilisateurs</div>
                                <div class="data-meta"><?php echo $new_users_month; ?> inscrits ce mois</div>
                            </div>
                        </div>
                        
                        <div class="data-item">
                            <div class="data-icon">
                                <i class="fas fa-file-plus"></i>
                            </div>
                            <div class="data-info">
                                <div class="data-title">Nouvelles ressources</div>
                                <div class="data-meta"><?php echo $new_resources_month; ?> ajoutées ce mois</div>
                            </div>
                        </div>
                        
                        <div class="data-item">
                            <div class="data-icon">
                                <i class="fas fa-heart"></i>
                            </div>
                            <div class="data-info">
                                <div class="data-title">Favoris</div>
                                <div class="data-meta">Gestion des ressources favorites</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Derniers utilisateurs -->
                <div class="admin-section">
                    <div class="section-header">
                        <h2>
                            <i class="fas fa-users"></i>
                            Derniers utilisateurs
                        </h2>
                        <a href="users.php" class="btn btn-outline">Gérer</a>
                    </div>
                    <div class="section-content">
                        <?php if (empty($recent_users)): ?>
                            <p class="text-center text-muted">Aucun utilisateur récent</p>
                        <?php else: ?>
                            <?php foreach ($recent_users as $user): ?>
                                <div class="data-item">
                                    <div class="data-icon">
                                        <i class="fas fa-user"></i>
                                    </div>
                                    <div class="data-info">
                                        <div class="data-title">
                                            <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                        </div>
                                        <div class="data-meta">
                                            <?php echo htmlspecialchars($user['email']); ?> • 
                                            <?php echo ucfirst($user['role']); ?>
                                        </div>
                                    </div>
                                    <div class="data-actions">
                                        <span class="status-badge <?php echo $user['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                            <?php echo $user['is_active'] ? 'Actif' : 'Inactif'; ?>
                                        </span>
                                        <a href="users.php?edit=<?php echo $user['id']; ?>" 
                                           class="btn-icon edit" title="Modifier">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Graphiques -->
            <div class="charts-section">
                <h2 style="margin-bottom: var(--spacing-xl); text-align: center;">
                    <i class="fas fa-chart-pie"></i>
                    Statistiques détaillées
                </h2>
                <div class="charts-grid">
                    <div class="chart-container">
                        <h3 class="chart-title">Utilisateurs par rôle</h3>
                        <div class="chart-placeholder">
                            <div>
                                <?php foreach ($users_by_role as $role): ?>
                                    <div style="margin-bottom: var(--spacing-sm);">
                                        <strong><?php echo ucfirst($role['role']); ?>:</strong> 
                                        <?php echo $role['count']; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="chart-container">
                        <h3 class="chart-title">Ressources par filière</h3>
                        <div class="chart-placeholder">
                            <div>
                                <?php foreach ($resources_by_filiere as $filiere): ?>
                                    <div style="margin-bottom: var(--spacing-sm);">
                                        <strong><?php echo ucfirst($filiere['filiere']); ?>:</strong> 
                                        <?php echo $filiere['count']; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>
