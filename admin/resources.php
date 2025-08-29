<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Vérifier que l'utilisateur est connecté et est admin
if (!is_logged_in() || !is_admin()) {
    redirect('../auth/login.php');
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_resource'])) {
        // Supprimer une ressource
        $resource_id = intval($_POST['resource_id']);
        try {
            $stmt = $pdo->prepare("DELETE FROM resources WHERE id = ?");
            if ($stmt->execute([$resource_id])) {
                $success = "Ressource supprimée avec succès";
            }
        } catch (PDOException $e) {
            $error = "Erreur lors de la suppression: " . $e->getMessage();
        }
    } elseif (isset($_POST['toggle_visibility'])) {
        // Changer la visibilité
        $resource_id = intval($_POST['resource_id']);
        try {
            $stmt = $pdo->prepare("UPDATE resources SET is_public = NOT is_public WHERE id = ?");
            if ($stmt->execute([$resource_id])) {
                $success = "Visibilité modifiée avec succès";
            }
        } catch (PDOException $e) {
            $error = "Erreur lors de la modification: " . $e->getMessage();
        }
    }
}

// Récupérer les ressources avec pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$items_per_page = 10;
$offset = ($page - 1) * $items_per_page;

// Filtres
$filiere_filter = isset($_GET['filiere']) ? clean_input($_GET['filiere']) : '';
$type_filter = isset($_GET['type']) ? clean_input($_GET['type']) : '';
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';

// Construction de la requête
$where_conditions = [];
$params = [];

if (!empty($filiere_filter)) {
    $where_conditions[] = "r.filiere = ?";
    $params[] = $filiere_filter;
}

if (!empty($type_filter)) {
    $where_conditions[] = "r.type = ?";
    $params[] = $type_filter;
}

if (!empty($search)) {
    $where_conditions[] = "(r.title LIKE ? OR r.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_sql = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Compter le total
$count_sql = "SELECT COUNT(*) FROM resources r $where_sql";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_resources = $stmt->fetchColumn();

// Récupérer les ressources
$resources_sql = "
    SELECT r.*, u.first_name, u.last_name, 
           CONCAT(u.first_name, ' ', u.last_name) as author_name,
           f.name as filiere_name
    FROM resources r
    LEFT JOIN users u ON r.author_id = u.id
    LEFT JOIN filieres f ON r.filiere = f.slug
    $where_sql
    ORDER BY r.created_at DESC
    LIMIT ? OFFSET ?
";

$params[] = $items_per_page;
$params[] = $offset;

$stmt = $pdo->prepare($resources_sql);
$stmt->execute($params);
$resources = $stmt->fetchAll();

// Pagination
$total_pages = ceil($total_resources / $items_per_page);
$pagination = paginate($total_resources, $items_per_page, $page);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Ressources - BiblioTech</title>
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
        
        .admin-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 var(--spacing-md);
        }
        
        .filters-card {
            background: white;
            padding: var(--spacing-xl);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-md);
            margin-bottom: var(--spacing-xl);
        }
        
        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: var(--spacing-lg);
        }
        
        .resources-table {
            background: white;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-md);
            overflow: hidden;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: var(--spacing-md);
            text-align: left;
            border-bottom: 1px solid var(--gray-200);
        }
        
        th {
            background: var(--gray-50);
            font-weight: 600;
            color: var(--gray-700);
        }
        
        .badge {
            padding: var(--spacing-xs) var(--spacing-sm);
            border-radius: var(--radius-sm);
            font-size: var(--font-size-xs);
            font-weight: 500;
        }
        
        .badge-public {
            background: var(--success-color);
            color: white;
        }
        
        .badge-private {
            background: var(--gray-400);
            color: white;
        }
        
        .action-buttons {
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
        }
        
        .btn-icon:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-icon.delete:hover {
            background: var(--error-color);
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: var(--spacing-sm);
            padding: var(--spacing-xl);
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
                    <li><a href="users.php" class="nav-link">Utilisateurs</a></li>
                    <li><a href="resources.php" class="nav-link active">Ressources</a></li>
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
                <h1>Gestion des Ressources</h1>
                <p>Administrez les ressources de la plateforme</p>
            </div>
        </div>

        <div class="admin-content">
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

            <!-- Filtres -->
            <div class="filters-card">
                <form method="GET" class="filters-grid">
                    <div>
                        <label>Recherche</label>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Titre ou description..." class="form-input">
                    </div>
                    
                    <div>
                        <label>Filière</label>
                        <select name="filiere" class="form-select">
                            <option value="">Toutes les filières</option>
                            <option value="fibre" <?php echo $filiere_filter === 'fibre' ? 'selected' : ''; ?>>Fibre Optique</option>
                            <option value="web" <?php echo $filiere_filter === 'web' ? 'selected' : ''; ?>>Développement Web</option>
                            <option value="design" <?php echo $filiere_filter === 'design' ? 'selected' : ''; ?>>Design</option>
                        </select>
                    </div>
                    
                    <div>
                        <label>Type</label>
                        <select name="type" class="form-select">
                            <option value="">Tous les types</option>
                            <option value="pdf" <?php echo $type_filter === 'pdf' ? 'selected' : ''; ?>>PDF</option>
                            <option value="doc" <?php echo $type_filter === 'doc' ? 'selected' : ''; ?>>DOC</option>
                            <option value="docx" <?php echo $type_filter === 'docx' ? 'selected' : ''; ?>>DOCX</option>
                            <option value="mp4" <?php echo $type_filter === 'mp4' ? 'selected' : ''; ?>>MP4</option>
                            <option value="link" <?php echo $type_filter === 'link' ? 'selected' : ''; ?>>Lien</option>
                        </select>
                    </div>
                    
                    <div style="display: flex; align-items: end;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i>
                            Filtrer
                        </button>
                        <a href="resources.php" class="btn btn-outline" style="margin-left: 10px;">
                            <i class="fas fa-times"></i>
                            Réinitialiser
                        </a>
                    </div>
                </form>
            </div>

            <!-- Tableau des ressources -->
            <div class="resources-table">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Titre</th>
                                <th>Filière</th>
                                <th>Type</th>
                                <th>Auteur</th>
                                <th>Date</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($resources)): ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: var(--spacing-xl);">
                                        <i class="fas fa-inbox" style="font-size: 3rem; color: var(--gray-300); margin-bottom: var(--spacing-md); display: block;"></i>
                                        <p>Aucune ressource trouvée</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($resources as $resource): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($resource['title']); ?></strong>
                                            <?php if (!empty($resource['description'])): ?>
                                                <br><small><?php echo substr(htmlspecialchars($resource['description']), 0, 50); ?>...</small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($resource['filiere_name']); ?></td>
                                        <td>
                                            <span class="badge"><?php echo strtoupper($resource['type']); ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars($resource['author_name']); ?></td>
                                        <td><?php echo format_date_fr($resource['created_at']); ?></td>
                                        <td>
                                            <span class="badge <?php echo $resource['is_public'] ? 'badge-public' : 'badge-private'; ?>">
                                                <?php echo $resource['is_public'] ? 'Public' : 'Privé'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="../ressources.php?id=<?php echo $resource['id']; ?>" 
                                                   class="btn-icon" title="Voir">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="edit_resource.php?id=<?php echo $resource['id']; ?>" 
                                                   class="btn-icon" title="Modifier">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="resource_id" value="<?php echo $resource['id']; ?>">
                                                    <button type="submit" name="toggle_visibility" class="btn-icon" title="Changer la visibilité">
                                                        <i class="fas fa-eye<?php echo $resource['is_public'] ? '' : '-slash'; ?>"></i>
                                                    </button>
                                                </form>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette ressource ?');">
                                                    <input type="hidden" name="resource_id" value="<?php echo $resource['id']; ?>">
                                                    <button type="submit" name="delete_resource" class="btn-icon delete" title="Supprimer">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($pagination['has_previous']): ?>
                            <a href="?page=<?php echo $pagination['previous_page']; ?><?php echo !empty($filiere_filter) ? '&filiere=' . $filiere_filter : ''; ?><?php echo !empty($type_filter) ? '&type=' . $type_filter : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" class="page-link">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="?page=<?php echo $i; ?><?php echo !empty($filiere_filter) ? '&filiere=' . $filiere_filter : ''; ?><?php echo !empty($type_filter) ? '&type=' . $type_filter : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                               class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($pagination['has_next']): ?>
                            <a href="?page=<?php echo $pagination['next_page']; ?><?php echo !empty($filiere_filter) ? '&filiere=' . $filiere_filter : ''; ?><?php echo !empty($type_filter) ? '&type=' . $type_filter : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" class="page-link">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>