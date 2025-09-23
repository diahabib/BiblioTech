<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Vérifier si l'utilisateur est connecté (optionnel - certaines ressources peuvent être publiques)
$is_logged_in = is_logged_in();
$user_id = $is_logged_in ? $_SESSION['user_id'] : null;

// Récupérer les ressources avec pagination et filtres
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$items_per_page = 12;
$offset = ($page - 1) * $items_per_page;

// Filtres
$filiere_filter = isset($_GET['filiere']) ? clean_input($_GET['filiere']) : '';
$type_filter = isset($_GET['type']) ? clean_input($_GET['type']) : '';
$category_filter = isset($_GET['category']) ? intval($_GET['category']) : '';
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';

// Construction de la requête
$where_conditions = ["(r.is_public = 1 OR ra.user_id = ? OR r.author_id = ?)"];
$params = [$user_id ?: 0, $user_id ?: 0];

if (!empty($filiere_filter)) {
    $where_conditions[] = "r.filiere = ?";
    $params[] = $filiere_filter;
}

if (!empty($type_filter)) {
    $where_conditions[] = "r.type = ?";
    $params[] = $type_filter;
}

if (!empty($category_filter)) {
    $where_conditions[] = "rc.category_id = ?";
    $params[] = $category_filter;
}

if (!empty($search)) {
    $where_conditions[] = "(r.title LIKE ? OR r.description LIKE ? OR r.tags LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_sql = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Compter le total
$count_sql = "
    SELECT COUNT(DISTINCT r.id)
    FROM resources r
    LEFT JOIN resource_access ra ON r.id = ra.resource_id AND ra.expires_at > NOW()
    LEFT JOIN resource_categories rc ON r.id = rc.resource_id
    $where_sql
";

$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_resources = $stmt->fetchColumn();

// Récupérer les ressources
$resources_sql = "
    SELECT DISTINCT r.*, 
           u.first_name, u.last_name,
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
    LEFT JOIN resource_access ra ON r.id = ra.resource_id AND ra.expires_at > NOW()
    LEFT JOIN resource_categories rc ON r.id = rc.resource_id
    $where_sql
    ORDER BY r.created_at DESC
    LIMIT ? OFFSET ?
";

array_unshift($params, $user_id ?: 0);
$params[] = $items_per_page;
$params[] = $offset;

$stmt = $pdo->prepare($resources_sql);
$stmt->execute($params);
$resources = $stmt->fetchAll();

// Récupérer les catégories pour les filtres
try {
    $categories_stmt = $pdo->query("
        SELECT c.*, f.name as filiere_name 
        FROM categories c 
        LEFT JOIN filieres f ON c.filiere = f.slug 
        WHERE c.is_active = 1 
        ORDER BY c.filiere, c.name
    ");
    $categories = $categories_stmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// Pagination
$total_pages = ceil($total_resources / $items_per_page);
$pagination = paginate($total_resources, $items_per_page, $page);

// Enregistrer la vue si une ressource spécifique est consultée
if (isset($_GET['id'])) {
    $resource_id = intval($_GET['id']);
    try {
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
    } catch (PDOException $e) {
        error_log("Erreur enregistrement vue: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ressources - BiblioTech</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .resources-container {
            min-height: 100vh;
            background: var(--gray-50);
            padding-top: 100px;
        }
        
        .resources-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: var(--spacing-3xl) 0;
            text-align: center;
        }
        
        .resources-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: var(--spacing-xl) var(--spacing-md);
        }
        
        .filters-section {
            background: white;
            padding: var(--spacing-xl);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-md);
            margin-bottom: var(--spacing-xl);
        }
        
        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: var(--spacing-lg);
        }
        
        .resources-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: var(--spacing-xl);
            margin-bottom: var(--spacing-3xl);
        }
        
        .resource-card {
            background: white;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-md);
            overflow: hidden;
            transition: all var(--transition-normal);
            border: 1px solid var(--gray-200);
        }
        
        .resource-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-xl);
        }
        
        .resource-header {
            padding: var(--spacing-lg);
            border-bottom: 1px solid var(--gray-200);
            position: relative;
        }
        
        .resource-filiere {
            position: absolute;
            top: var(--spacing-lg);
            right: var(--spacing-lg);
            padding: var(--spacing-xs) var(--spacing-sm);
            border-radius: var(--radius-sm);
            font-size: var(--font-size-xs);
            font-weight: 600;
            color: white;
        }
        
        .resource-title {
            font-size: var(--font-size-lg);
            font-weight: 600;
            color: var(--gray-800);
            margin-bottom: var(--spacing-sm);
            line-height: 1.4;
        }
        
        .resource-description {
            color: var(--gray-600);
            line-height: 1.6;
            margin-bottom: var(--spacing-md);
        }
        
        .resource-body {
            padding: var(--spacing-lg);
        }
        
        .resource-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: var(--spacing-lg);
        }
        
        .resource-author {
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
            color: var(--gray-600);
            font-size: var(--font-size-sm);
        }
        
        .resource-stats {
            display: flex;
            gap: var(--spacing-md);
        }
        
        .stat {
            display: flex;
            align-items: center;
            gap: var(--spacing-xs);
            color: var(--gray-500);
            font-size: var(--font-size-sm);
        }
        
        .resource-footer {
            padding: var(--spacing-lg);
            border-top: 1px solid var(--gray-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .resource-actions {
            display: flex;
            gap: var(--spacing-sm);
        }
        
        .btn-favorite {
            background: none;
            border: none;
            color: var(--gray-400);
            cursor: pointer;
            transition: all var(--transition-fast);
            font-size: var(--font-size-lg);
        }
        
        .btn-favorite.active {
            color: var(--error-color);
        }
        
        .btn-favorite:hover {
            color: var(--error-color);
            transform: scale(1.1);
        }
        
        .resource-type {
            padding: var(--spacing-xs) var(--spacing-sm);
            background: var(--gray-100);
            border-radius: var(--radius-sm);
            font-size: var(--font-size-xs);
            font-weight: 600;
            color: var(--gray-600);
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: var(--spacing-sm);
            margin-top: var(--spacing-2xl);
        }
        
        .page-link {
            padding: var(--spacing-sm) var(--spacing-md);
            border: 1px solid var(--gray-300);
            border-radius: var(--radius-md);
            color: var(--gray-700);
            text-decoration: none;
            transition: all var(--transition-fast);
        }
        
        .page-link:hover,
        .page-link.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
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
        
        .search-box {
            position: relative;
        }
        
        .search-box input {
            padding-right: 50px;
        }
        
        .search-btn {
            position: absolute;
            right: var(--spacing-sm);
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--gray-500);
            cursor: pointer;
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
                    <li><a href="filieres.php" class="nav-link">Filières</a></li>
                    <li><a href="#contact" class="nav-link">Contact</a></li>
                    <?php if ($is_logged_in): ?>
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

    <div class="resources-container">
        <!-- Header -->
        <div class="resources-header">
            <div class="container">
                <h1>Ressources Pédagogiques</h1>
                <p>Découvrez toutes les ressources disponibles pour votre formation</p>
            </div>
        </div>

        <div class="resources-content">
            <!-- Filtres -->
            <div class="filters-section">
                <form method="GET" class="filters-grid">
                    <div class="search-box">
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Rechercher une ressource..." class="form-input">
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                    
                    <div>
                        <select name="filiere" class="form-select">
                            <option value="">Toutes les filières</option>
                            <option value="fibre" <?php echo $filiere_filter === 'fibre' ? 'selected' : ''; ?>>Fibre Optique</option>
                            <option value="web" <?php echo $filiere_filter === 'web' ? 'selected' : ''; ?>>Développement Web</option>
                            <option value="design" <?php echo $filiere_filter === 'design' ? 'selected' : ''; ?>>Design</option>
                        </select>
                    </div>
                    
                    <div>
                        <select name="type" class="form-select">
                            <option value="">Tous les types</option>
                            <option value="pdf" <?php echo $type_filter === 'pdf' ? 'selected' : ''; ?>>PDF</option>
                            <option value="doc" <?php echo $type_filter === 'doc' ? 'selected' : ''; ?>>DOC</option>
                            <option value="docx" <?php echo $type_filter === 'docx' ? 'selected' : ''; ?>>DOCX</option>
                            <option value="mp4" <?php echo $type_filter === 'mp4' ? 'selected' : ''; ?>>MP4</option>
                            <option value="link" <?php echo $type_filter === 'link' ? 'selected' : ''; ?>>Lien</option>
                        </select>
                    </div>
                    
                    <div>
                        <select name="category" class="form-select">
                            <option value="">Toutes les catégories</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>" <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['filiere_name']); ?> - <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div style="display: flex; align-items: end; gap: var(--spacing-sm);">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i>
                            Appliquer
                        </button>
                        <a href="resources.php" class="btn btn-outline">
                            <i class="fas fa-times"></i>
                            Réinitialiser
                        </a>
                    </div>
                </form>
            </div>

            <!-- Ressources -->
            <div class="resources-grid">
                <?php if (empty($resources)): ?>
                    <div class="empty-state">
                        <i class="fas fa-search"></i>
                        <h3>Aucune ressource trouvée</h3>
                        <p>Essayez de modifier vos filtres ou votre recherche</p>
                        <a href="resources.php" class="btn btn-primary">
                            Voir toutes les ressources
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($resources as $resource): ?>
                        <div class="resource-card">
                            <div class="resource-header">
                                <span class="resource-filiere" style="background: <?php echo $resource['filiere_color']; ?>">
                                    <?php echo htmlspecialchars($resource['filiere_name']); ?>
                                </span>
                                <h3 class="resource-title">
                                    <a href="resources.php?id=<?php echo $resource['id']; ?>" style="color: black; text-decoration: none;">
                                        <?php echo htmlspecialchars($resource['title']); ?>
                                    </a>
                                </h3>
                                <?php if (!empty($resource['description'])): ?>
                                    <p class="resource-description" style="color: black;">
                                        <?php echo substr(htmlspecialchars($resource['description']), 0, 100); ?>
                                        <?php if (strlen($resource['description']) > 100): ?>...<?php endif; ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                            
                            <div class="resource-body">
                                <div class="resource-meta">
                                    <div class="resource-author">
                                        <i class="fas fa-user"></i>
                                        <?php echo htmlspecialchars($resource['author_name']); ?>
                                    </div>
                                    <span class="resource-type">
                                        <?php echo strtoupper($resource['type']); ?>
                                    </span>
                                </div>
                                
                                <div class="resource-stats">
                                    <div class="stat">
                                        <i class="fas fa-eye"></i>
                                        <?php echo $resource['views_count']; ?>
                                    </div>
                                    <div class="stat">
                                        <i class="fas fa-download"></i>
                                        <?php echo $resource['downloads_count']; ?>
                                    </div>
                                    <div class="stat">
                                        <i class="fas fa-heart"></i>
                                        <?php echo $resource['favorites_count']; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="resource-footer">
                                <a href="<?php echo $resource['type'] === 'link' ? $resource['external_url'] : 'download.php?id=' . $resource['id']; ?>" 
                                   class="btn btn-primary" 
                                   <?php echo $resource['type'] === 'link' ? 'target="_blank"' : ''; ?>>
                                    <i class="fas fa-<?php echo $resource['type'] === 'link' ? 'external-link-alt' : 'download'; ?>"></i>
                                    <?php echo $resource['type'] === 'link' ? 'Voir le lien' : 'Télécharger'; ?>
                                </a>
                                
                                <div class="resource-actions">
                                    <?php if ($is_logged_in): ?>
                                        <button class="btn-favorite <?php echo $resource['is_favorite'] ? 'active' : ''; ?>" 
                                                data-resource-id="<?php echo $resource['id']; ?>">
                                            <i class="fas fa-heart"></i>
                                        </button>
                                    <?php endif; ?>
                                    <a href="resources_details.php?id=<?php echo $resource['id']; ?>" class="btn-icon">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($pagination['has_previous']): ?>
                        <a href="?page=<?php echo $pagination['previous_page']; ?><?php echo !empty($filiere_filter) ? '&filiere=' . $filiere_filter : ''; ?><?php echo !empty($type_filter) ? '&type=' . $type_filter : ''; ?><?php echo !empty($category_filter) ? '&category=' . $category_filter : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" class="page-link">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?><?php echo !empty($filiere_filter) ? '&filiere=' . $filiere_filter : ''; ?><?php echo !empty($type_filter) ? '&type=' . $type_filter : ''; ?><?php echo !empty($category_filter) ? '&category=' . $category_filter : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                           class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($pagination['has_next']): ?>
                        <a href="?page=<?php echo $pagination['next_page']; ?><?php echo !empty($filiere_filter) ? '&filiere=' . $filiere_filter : ''; ?><?php echo !empty($type_filter) ? '&type=' . $type_filter : ''; ?><?php echo !empty($category_filter) ? '&category=' . $category_filter : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" class="page-link">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
    <?php if ($is_logged_in): ?>
    <form method="POST" action="favorites.php" style="display: inline;">
        <input type="hidden" name="resource_id" value="<?php echo $resource['id']; ?>">
        <?php if ($resource['is_favorite']): ?>
            <button type="submit" name="remove_favorite" class="btn-favorite active" title="Retirer des favoris">
                <i class="fas fa-heart"></i>
            </button>
        <?php else: ?>
            <button type="submit" name="add_favorite" class="btn-favorite" title="Ajouter aux favoris">
                <i class="fas fa-heart"></i>
            </button>
        <?php endif; ?>
    </form>
<?php endif; ?>
</body>
</html>