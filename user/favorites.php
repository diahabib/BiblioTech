<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Vérifier que l'utilisateur est connecté
if (!is_logged_in()) {
    redirect('../auth/login.php');
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Traitement des actions favoris
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_favorite'])) {
        $resource_id = intval($_POST['resource_id']);
        
        try {
            $stmt = $pdo->prepare("INSERT INTO favorites (user_id, resource_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $resource_id]);
            $success = "Ressource ajoutée aux favoris";
        } catch (PDOException $e) {
            $error = "Cette ressource est déjà dans vos favoris";
        }
        
    } elseif (isset($_POST['remove_favorite'])) {
        $resource_id = intval($_POST['resource_id']);
        
        try {
            $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND resource_id = ?");
            $stmt->execute([$user_id, $resource_id]);
            $success = "Ressource retirée des favoris";
        } catch (PDOException $e) {
            $error = "Erreur lors de la suppression";
        }
    }
}

// Récupérer les favoris de l'utilisateur
try {
    $stmt = $pdo->prepare("
        SELECT r.*, f.created_at as favorited_at, 
               u.first_name, u.last_name,
               CONCAT(u.first_name, ' ', u.last_name) as author_name
        FROM favorites f
        JOIN resources r ON f.resource_id = r.id
        LEFT JOIN users u ON r.author_id = u.id
        WHERE f.user_id = ?
        ORDER BY f.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $favorites = $stmt->fetchAll();
} catch (PDOException $e) {
    $favorites = [];
    $error = "Erreur lors du chargement des favoris";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Favoris - BiblioTech</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/responsive.css">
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
        
        .dashboard-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 var(--spacing-md);
        }
        
        .favorites-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: var(--spacing-xl);
            margin-bottom: var(--spacing-3xl);
        }
        
        .favorite-card {
            background: white;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-md);
            overflow: hidden;
            transition: all var(--transition-normal);
            border: 1px solid var(--gray-200);
            position: relative;
        }
        
        .favorite-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }
        
        .favorite-header {
            padding: var(--spacing-lg);
            border-bottom: 1px solid var(--gray-200);
        }
        
        .favorite-title {
            font-size: var(--font-size-lg);
            font-weight: 600;
            color: var(--gray-800);
            margin-bottom: var(--spacing-sm);
        }
        
        .favorite-description {
            color: var(--gray-600);
            line-height: 1.6;
        }
        
        .favorite-body {
            padding: var(--spacing-lg);
        }
        
        .favorite-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: var(--spacing-lg);
        }
        
        .favorite-author {
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
            color: var(--gray-600);
            font-size: var(--font-size-sm);
        }
        
        .favorite-type {
            padding: var(--spacing-xs) var(--spacing-sm);
            background: var(--gray-100);
            border-radius: var(--radius-sm);
            font-size: var(--font-size-xs);
            font-weight: 600;
            color: var(--gray-600);
        }
        
        .favorite-footer {
            padding: var(--spacing-lg);
            border-top: 1px solid var(--gray-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .favorite-date {
            font-size: var(--font-size-sm);
            color: var(--gray-500);
        }
        
        .empty-state {
            text-align: center;
            padding: var(--spacing-3xl);
            grid-column: 1 / -1;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: var(--gray-300);
            margin-bottom: var(--spacing-lg);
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
                    <li><a href="../ressources.php" class="nav-link">Ressources</a></li>
                    <li><a href="dashboard.php" class="nav-link">Tableau de bord</a></li>
                    <li><a href="favorites.php" class="nav-link active">Mes Favoris</a></li>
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
        <!-- Header -->
        <div class="dashboard-header">
            <div class="dashboard-content">
                <h1>Mes Favoris</h1>
                <p>Vos ressources préférées</p>
            </div>
        </div>

        <div class="dashboard-content">
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="favorites-grid">
                <?php if (empty($favorites)): ?>
                    <div class="empty-state">
                        <i class="fas fa-heart"></i>
                        <h3>Aucun favori</h3>
                        <p>Vous n'avez pas encore ajouté de ressources à vos favoris.</p>
                        <a href="../ressources.php" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                            Explorer les ressources
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($favorites as $favorite): ?>
                        <div class="favorite-card">
                            <div class="favorite-header">
                                <h3 class="favorite-title">
                                    <a href="../ressources.php?id=<?php echo $favorite['id']; ?>" 
                                       style="color: inherit; text-decoration: none;">
                                        <?php echo htmlspecialchars($favorite['title']); ?>
                                    </a>
                                </h3>
                                <?php if (!empty($favorite['description'])): ?>
                                    <p class="favorite-description">
                                        <?php echo substr(htmlspecialchars($favorite['description']), 0, 100); ?>
                                        <?php if (strlen($favorite['description']) > 100): ?>...<?php endif; ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                            
                            <div class="favorite-body">
                                <div class="favorite-meta">
                                    <div class="favorite-author">
                                        <i class="fas fa-user"></i>
                                        <?php echo htmlspecialchars($favorite['author_name']); ?>
                                    </div>
                                    <span class="favorite-type">
                                        <?php echo strtoupper($favorite['type']); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="favorite-footer">
                                <div class="favorite-date">
                                    Ajouté le <?php echo format_date_fr($favorite['favorited_at']); ?>
                                </div>
                                
                                <div class="action-buttons">
                                    <a href="../ressources.php?id=<?php echo $favorite['id']; ?>" 
                                       class="btn btn-primary btn-sm">
                                        <i class="fas fa-eye"></i>
                                        Voir
                                    </a>
                                    
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="resource_id" value="<?php echo $favorite['id']; ?>">
                                        <button type="submit" name="remove_favorite" class="btn btn-outline btn-sm">
                                            <i class="fas fa-trash"></i>
                                            Retirer
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>