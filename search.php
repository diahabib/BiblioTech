<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

$is_logged_in = is_logged_in();
$user_id = $is_logged_in ? $_SESSION['user_id'] : null;

// Paramètres de recherche
$query = isset($_GET['q']) ? clean_input($_GET['q']) : '';
$filiere = isset($_GET['filiere']) ? clean_input($_GET['filiere']) : '';
$type = isset($_GET['type']) ? clean_input($_GET['type']) : '';
$category = isset($_GET['category']) ? intval($_GET['category']) : '';
$sort = isset($_GET['sort']) ? clean_input($_GET['sort']) : 'recent';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;

// Pagination
$items_per_page = 12;
$offset = ($page - 1) * $items_per_page;

// Construction de la requête
$where_conditions = ["(r.is_public = 1 OR ra.user_id = ? OR r.author_id = ?)"];
$params = [$user_id ?: 0, $user_id ?: 0];

if (!empty($query)) {
    $where_conditions[] = "(r.title LIKE ? OR r.description LIKE ? OR r.tags LIKE ?)";
    $params[] = "%$query%";
    $params[] = "%$query%";
    $params[] = "%$query%";
}

if (!empty($filiere)) {
    $where_conditions[] = "r.filiere = ?";
    $params[] = $filiere;
}

if (!empty($type)) {
    $where_conditions[] = "r.type = ?";
    $params[] = $type;
}

if (!empty($category)) {
    $where_conditions[] = "rc.category_id = ?";
    $params[] = $category;
}

$where_sql = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Ordre de tri
$order_sql = "ORDER BY ";
switch ($sort) {
    case 'popular':
        $order_sql .= "r.download_count DESC, r.view_count DESC";
        break;
    case 'title':
        $order_sql .= "r.title ASC";
        break;
    case 'oldest':
        $order_sql .= "r.created_at ASC";
        break;
    default: // recent
        $order_sql .= "r.created_at DESC";
        break;
}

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
$total_results = $stmt->fetchColumn();

// Récupérer les résultats
$search_sql = "
    SELECT DISTINCT r.*, 
           u.first_name, u.last_name,
           CONCAT(u.first_name, ' ', u.last_name) as author_name,
           f.name as filiere_name,
           f.color as filiere_color,
           (SELECT COUNT(*) FROM favorites WHERE resource_id = r.id) as favorites_count,
           (SELECT COUNT(*) FROM resource_views WHERE resource_id = r.id) as views_count,
           (SELECT COUNT(*) FROM resource_downloads WHERE resource_id = r.id) as downloads_count
    FROM resources r
    LEFT JOIN users u ON r.author_id = u.id
    LEFT JOIN filieres f ON r.filiere = f.slug
    LEFT JOIN resource_access ra ON r.id = ra.resource_id AND ra.expires_at > NOW()
    LEFT JOIN resource_categories rc ON r.id = rc.resource_id
    $where_sql
    $order_sql
    LIMIT ? OFFSET ?
";

$params[] = $items_per_page;
$params[] = $offset;

$stmt = $pdo->prepare($search_sql);
$stmt->execute($params);
$results = $stmt->fetchAll();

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
$total_pages = ceil($total_results / $items_per_page);
$pagination = paginate($total_results, $items_per_page, $page);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recherche - BiblioTech</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <link rel="stylesheet" href="assets/css/search.css">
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
                    <li><a href="resources.php" class="nav-link">Ressources</a></li>
                    <li><a href="search.php" class="nav-link active">Recherche</a></li>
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

    <div class="search-container">
        <!-- Header -->
        <div class="search-header">
            <div class="container">
                <h1>Recherche Avancée</h1>
                <p>Trouvez les ressources dont vous avez besoin</p>
            </div>
        </div>

        <div class="search-content">
            <!-- Formulaire de recherche -->
            <form method="GET" class="search-form">
                <div class="search-grid">
                    <div class="main-search">
                        <input type="text" name="q" value="<?php echo htmlspecialchars($query); ?>" 
                               placeholder="Rechercher une ressource..." class="form-input">
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                    
                    <div>
                        <label>Filière</label>
                        <select name="filiere" class="form-select">
                            <option value="">Toutes</option>
                            <option value="fibre" <?php echo $filiere === 'fibre' ? 'selected' : ''; ?>>Fibre</option>
                            <option value="web" <?php echo $filiere === 'web' ? 'selected' : ''; ?>>Web</option>
                            <option value="design" <?php echo $filiere === 'design' ? 'selected' : ''; ?>>Design</option>
                        </select>
                    </div>
                    
                    <div>
                        <label>Type</label>
                        <select name="type" class="form-select">
                            <option value="">Tous</option>
                            <option value="pdf" <?php echo $type === 'pdf' ? 'selected' : ''; ?>>PDF</option>
                            <option value="doc" <?php echo $type === 'doc' ? 'selected' : ''; ?>>DOC</option>
                            <option value="docx" <?php echo $type === 'docx' ? 'selected' : ''; ?>>DOCX</option>
                            <option value="mp4" <?php echo $type === 'mp4' ? 'selected' : ''; ?>>MP4</option>
                        </select>
                    </div>
                    
                    <div>
                        <label>Catégorie</label>
                        <select name="category" class="form-select">
                            <option value="">Toutes</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i>
                            Filtrer
                        </button>
                    </div>
                </div>
            </form>

            <!-- Résultats -->
            <?php if (!empty($query) || !empty($filiere) || !empty($type) || !empty($category)): ?>
            <div class="results-header">
                <div class="results-count">
                    <?php echo $total_results; ?> résultat(s) trouvé(s)
                    <?php if (!empty($query)): ?> pour "<?php echo htmlspecialchars($query); ?>"<?php endif; ?>
                </div>
                
                <div>
                    <label>Trier par :</label>
                    <select name="sort" class="sort-select" onchange="this.form.submit()">
                        <option value="recent" <?php echo $sort === 'recent' ? 'selected' : ''; ?>>Plus récent</option>
                        <option value="popular" <?php echo $sort === 'popular' ? 'selected' : ''; ?>>Plus populaire</option>
                        <option value="title" <?php echo $sort === 'title' ? 'selected' : ''; ?>>Titre (A-Z)</option>
                        <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Plus ancien</option>
                    </select>
                </div>
            </div>

            <div class="results-grid">
                <?php if (empty($results)): ?>
                    <div class="empty-state">
                        <i class="fas fa-search"></i>
                        <h3>Aucun résultat trouvé</h3>
                        <p>Essayez de modifier vos critères de recherche</p>
                        <a href="search.php" class="btn btn-primary">
                            Réinitialiser la recherche
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($results as $result): ?>
                        <div class="result-card">
                            <div class="result-header">
                                <span class="result-filiere" style="background: <?php echo $result['filiere_color']; ?>">
                                    <?php echo htmlspecialchars($result['filiere_name']); ?>
                                </span>
                                <h3 class="result-title">
                                    <a href="resources.php?id=<?php echo $result['id']; ?>" style="color: inherit; text-decoration: none;">
                                        <?php echo highlight_search_term(htmlspecialchars($result['title']), $query); ?>
                                    </a>
                                </h3>
                                <?php if (!empty($result['description'])): ?>
                                    <p class="result-description">
                                        <?php echo highlight_search_term(substr(htmlspecialchars($result['description']), 0, 150), $query); ?>
                                        <?php if (strlen($result['description']) > 150): ?>...<?php endif; ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                            
                            <div class="result-body">
                                <div class="result-meta">
                                    <div class="result-author">
                                        <i class="fas fa-user"></i>
                                        <?php echo htmlspecialchars($result['author_name']); ?>
                                    </div>
                                    <div class="result-stats">
                                        <div class="stat">
                                            <i class="fas fa-eye"></i>
                                            <?php echo $result['views_count']; ?>
                                        </div>
                                        <div class="stat">
                                            <i class="fas fa-download"></i>
                                            <?php echo $result['downloads_count']; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="result-footer">
                                <span class="result-type">
                                    <?php echo strtoupper($result['type']); ?>
                                </span>
                                
                                <a href="download.php?id=<?php echo $result['id']; ?>" class="btn btn-primary">
                                    <i class="fas fa-<?php echo $result['type'] === 'link' ? 'external-link-alt' : 'download'; ?>"></i>
                                    <?php echo $result['type'] === 'link' ? 'Voir' : 'Télécharger'; ?>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($pagination['has_previous']): ?>
                        <a href="?page=<?php echo $pagination['previous_page']; ?>&q=<?php echo urlencode($query); ?>&filiere=<?php echo $filiere; ?>&type=<?php echo $type; ?>&category=<?php echo $category; ?>&sort=<?php echo $sort; ?>" class="page-link">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>&q=<?php echo urlencode($query); ?>&filiere=<?php echo $filiere; ?>&type=<?php echo $type; ?>&category=<?php echo $category; ?>&sort=<?php echo $sort; ?>" 
                           class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($pagination['has_next']): ?>
                        <a href="?page=<?php echo $pagination['next_page']; ?>&q=<?php echo urlencode($query); ?>&filiere=<?php echo $filiere; ?>&type=<?php echo $type; ?>&category=<?php echo $category; ?>&sort=<?php echo $sort; ?>" class="page-link">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-search"></i>
                    <h3>Recherchez des ressources</h3>
                    <p>Utilisez les filtres pour trouver ce dont vous avez besoin</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>