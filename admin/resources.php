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
    if (isset($_POST['add_resource'])) {
        // Ajouter une nouvelle ressource
        $title = clean_input($_POST['title']);
        $description = clean_input($_POST['description']);
        $filiere = clean_input($_POST['filiere']);
        $type = clean_input($_POST['type']);
        $is_public = isset($_POST['is_public']) ? 1 : 0;
        $tags = clean_input($_POST['tags']);
        
        // Validation des champs obligatoires
        if (empty($title) || empty($filiere) || empty($type)) {
            $error = 'Le titre, la filière et le type sont obligatoires';
        } else {
            try {
                // Gestion de l'upload de fichier
                $file_path = '';
                $file_size = 0;
                
                if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
                    $upload_dir = '../uploads/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $file_info = pathinfo($_FILES['file']['name']);
                    $extension = strtolower($file_info['extension']);
                    $allowed_types = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'mp4', 'avi', 'mov', 'txt'];
                    
                    if (!in_array($extension, $allowed_types)) {
                        $error = 'Type de fichier non autorisé. Types acceptés: ' . implode(', ', $allowed_types);
                    } else {
                        $file_name = generate_unique_filename($_FILES['file']['name'], $extension);
                        $file_path = $upload_dir . $file_name;
                        $file_size = $_FILES['file']['size'];
                        
                        if (!move_uploaded_file($_FILES['file']['tmp_name'], $file_path)) {
                            $error = 'Erreur lors de l\'upload du fichier';
                        }
                    }
                } elseif ($type === 'link') {
                    $file_path = clean_input($_POST['link_url']);
                    if (empty($file_path)) {
                        $error = 'L\'URL est obligatoire pour les liens';
                    }
                } else {
                    $error = 'Un fichier est obligatoire pour ce type de ressource';
                }
                
                if (empty($error)) {
                    // Convertir les tags en JSON
                    $tags_array = [];
                    if (!empty($tags)) {
                        $tags_array = array_map('trim', explode(',', $tags));
                        $tags_array = array_filter($tags_array); // Supprimer les éléments vides
                        $tags_array = array_unique($tags_array); // Supprimer les doublons
                    }
                    $tags_json = json_encode($tags_array, JSON_UNESCAPED_UNICODE);
                    
                    // Insérer la ressource en base
                    $stmt = $pdo->prepare("
                        INSERT INTO resources (title, description, filiere, type, file_path, file_size, is_public, tags, author_id, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                    ");
                    
                    if ($stmt->execute([$title, $description, $filiere, $type, $file_path, $file_size, $is_public, $tags_json, $user_id])) {
                        $success = "Ressource ajoutée avec succès";
                        
                        // Logger l'action
                        log_user_action($user_id, 'add_resource', "Nouvelle ressource: $title");
                    } else {
                        $error = "Erreur lors de l'ajout de la ressource";
                    }
                }
            } catch (PDOException $e) {
                $error = "Erreur lors de l'ajout: " . $e->getMessage();
            }
        }
    } elseif (isset($_POST['delete_resource'])) {
        // Supprimer une ressource
        $resource_id = intval($_POST['resource_id']);
        try {
            // Récupérer le chemin du fichier pour le supprimer
            $stmt = $pdo->prepare("SELECT file_path FROM resources WHERE id = ?");
            $stmt->execute([$resource_id]);
            $resource = $stmt->fetch();
            
            if ($resource && !empty($resource['file_path']) && file_exists($resource['file_path'])) {
                unlink($resource['file_path']);
            }
            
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

// Récupérer les filières pour le formulaire
try {
    $filieres_stmt = $pdo->query("SELECT * FROM filieres WHERE is_active = 1 ORDER BY name");
    $filieres = $filieres_stmt->fetchAll();
} catch (PDOException $e) {
    $filieres = [];
}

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
    <link rel="stylesheet" href="../assets/css/admin.css">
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
        
        .admin-header h1 {
            color: var(--gray-100);
            margin-bottom: var(--spacing-sm);
        }
        
        .admin-header p {
            color: var(--gray-200);
            margin: 0;
        }
        
        .admin-content {
            max-width: 1200px;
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
            align-items: end;
        }
        
        .filters-card label {
            display: block;
            margin-bottom: var(--spacing-sm);
            font-weight: 600;
            color: var(--gray-300);
        }
        
        .form-input,
        .form-select {
            width: 100%;
            padding: var(--spacing-md);
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-md);
            font-family: inherit;
            font-size: var(--font-size-base);
            transition: all var(--transition-fast);
            background: white;
            color: var(--gray-500);
        }
        
        .form-input:focus,
        .form-select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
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
            color: var(--gray-300);
        }
        
        th {
            background: var(--gray-50);
            font-weight: 600;
            color: var(--gray-500);
        }
        
        .badge {
            padding: var(--spacing-xs) var(--spacing-sm);
            border-radius: var(--radius-sm);
            font-size: var(--font-size-xs);
            font-weight: 500;
            color: white;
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
            color: var(--gray-500);
            cursor: pointer;
            transition: all var(--transition-fast);
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
        }
        
        .btn-icon:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-icon.delete:hover {
            background: var(--error-color);
        }
        
        .empty-state {
            text-align: center;
            padding: var(--spacing-3xl);
        }
        
        .empty-state i {
            font-size: 4rem;
            color: var(--gray-300);
            margin-bottom: var(--spacing-lg);
        }
        
        .empty-state h3 {
            color: var(--gray-500);
            margin-bottom: var(--spacing-md);
        }
        
        .empty-state p {
            color: var(--gray-400);
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: var(--spacing-sm);
            padding: var(--spacing-lg);
        }
        
        .page-link {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-md);
            color: var(--gray-500);
            text-decoration: none;
            transition: all var(--transition-fast);
        }
        
        .page-link:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }
        
        .page-link.active {
            background: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: var(--spacing-sm);
            padding: var(--spacing-md) var(--spacing-lg);
            border: none;
            border-radius: var(--radius-md);
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all var(--transition-fast);
        }
        
        .btn-primary {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
        }
        
        .btn-outline {
            background: transparent;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
        }
        
        .btn-outline:hover {
            background: var(--primary-color);
            color: white;
        }
        
        small {
            color: var(--gray-400);
            font-size: var(--font-size-sm);
        }
        
        .filter-actions {
            display: flex;
            gap: var(--spacing-md);
            align-items: end;
        }
        
        .add-resource-card {
            background: white;
            padding: var(--spacing-xl);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-md);
            margin-bottom: var(--spacing-xl);
        }
        
        .add-resource-card h2 {
            color: var(--gray-100);
            margin-bottom: var(--spacing-lg);
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
        }
        
        .add-resource-form {
            display: flex;
            flex-direction: column;
            gap: var(--spacing-lg);
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
        }
        
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
            cursor: pointer;
            color: var(--gray-300);
        }
        
        .checkbox-label input[type="checkbox"] {
            display: none;
        }
        
        .checkmark {
            width: 20px;
            height: 20px;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-sm);
            position: relative;
            transition: all var(--transition-fast);
        }
        
        .checkbox-label input[type="checkbox"]:checked + .checkmark {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .checkbox-label input[type="checkbox"]:checked + .checkmark::after {
            content: '✓';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-size: 12px;
            font-weight: bold;
        }
        
        .tag {
            display: inline-block;
            background: var(--gray-100);
            color: var(--gray-500);
            padding: 2px 8px;
            border-radius: var(--radius-sm);
            font-size: var(--font-size-xs);
            margin-right: 4px;
            margin-bottom: 2px;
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

            <!-- Formulaire d'ajout de ressource -->
            <div class="add-resource-card">
                <h2>
                    <i class="fas fa-plus"></i>
                    Ajouter une ressource
                </h2>
                
                <form method="POST" enctype="multipart/form-data" class="add-resource-form">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Titre *</label>
                            <input type="text" name="title" class="form-input" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Filière *</label>
                            <select name="filiere" class="form-select" required>
                                <option value="">Sélectionner une filière</option>
                                <?php foreach ($filieres as $filiere): ?>
                                    <option value="<?php echo htmlspecialchars($filiere['slug']); ?>">
                                        <?php echo htmlspecialchars($filiere['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Type *</label>
                            <select name="type" class="form-select" required onchange="toggleFileInput(this.value)">
                                <option value="">Sélectionner un type</option>
                                <option value="pdf">PDF</option>
                                <option value="doc">DOC</option>
                                <option value="docx">DOCX</option>
                                <option value="ppt">PPT</option>
                                <option value="pptx">PPTX</option>
                                <option value="mp4">MP4</option>
                                <option value="avi">AVI</option>
                                <option value="mov">MOV</option>
                                <option value="txt">TXT</option>
                                <option value="link">Lien externe</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Visibilité</label>
                            <div class="checkbox-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="is_public" checked>
                                    <span class="checkmark"></span>
                                    Ressource publique
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-input" rows="3" placeholder="Description de la ressource..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Tags</label>
                        <input type="text" name="tags" class="form-input" placeholder="tag1, tag2, tag3...">
                        <small>Séparez les tags par des virgules</small>
                    </div>
                    
                    <div class="form-group" id="file-group">
                        <label>Fichier *</label>
                        <input type="file" name="file" class="form-input" id="file-input" accept=".pdf,.doc,.docx,.ppt,.pptx,.mp4,.avi,.mov,.txt">
                        <small>Types acceptés: PDF, DOC, DOCX, PPT, PPTX, MP4, AVI, MOV, TXT (Max: 50MB)</small>
                    </div>
                    
                    <div class="form-group" id="link-group" style="display: none;">
                        <label>URL *</label>
                        <input type="url" name="link_url" class="form-input" placeholder="https://exemple.com">
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="add_resource" class="btn btn-primary">
                            <i class="fas fa-plus"></i>
                            Ajouter la ressource
                        </button>
                    </div>
                </form>
            </div>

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
                            <?php foreach ($filieres as $filiere): ?>
                                <option value="<?php echo htmlspecialchars($filiere['slug']); ?>" 
                                        <?php echo $filiere_filter === $filiere['slug'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($filiere['name']); ?>
                                </option>
                            <?php endforeach; ?>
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
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i>
                            Filtrer
                        </button>
                        <a href="resources.php" class="btn btn-outline">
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
                                <th>Tags</th>
                                <th>Auteur</th>
                                <th>Date</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($resources)): ?>
                                <tr>
                                    <td colspan="8" class="empty-state">
                                        <i class="fas fa-inbox"></i>
                                        <h3>Aucune ressource trouvée</h3>
                                        <p>Commencez par ajouter une ressource</p>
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
                                        <td>
                                            <?php 
                                            $tags = json_decode($resource['tags'], true);
                                            if ($tags && is_array($tags)) {
                                                foreach ($tags as $tag) {
                                                    echo '<span class="tag">' . htmlspecialchars($tag) . '</span> ';
                                                }
                                            } else {
                                                echo '<span class="text-muted">Aucun tag</span>';
                                            }
                                            ?>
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
                                                <a href="../resources_details.php?id=<?php echo $resource['id']; ?>" 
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
    <script>
        // Fonction pour basculer entre fichier et URL
        function toggleFileInput(type) {
            const fileGroup = document.getElementById('file-group');
            const linkGroup = document.getElementById('link-group');
            const fileInput = document.getElementById('file-input');
            
            if (type === 'link') {
                fileGroup.style.display = 'none';
                linkGroup.style.display = 'block';
                fileInput.required = false;
            } else {
                fileGroup.style.display = 'block';
                linkGroup.style.display = 'none';
                fileInput.required = true;
            }
        }
        
        // Validation du formulaire
        document.querySelector('.add-resource-form').addEventListener('submit', function(e) {
            const type = document.querySelector('select[name="type"]').value;
            const fileInput = document.getElementById('file-input');
            const linkInput = document.querySelector('input[name="link_url"]');
            
            if (type === 'link') {
                if (!linkInput.value) {
                    e.preventDefault();
                    alert('Veuillez saisir une URL pour les liens externes');
                    return;
                }
            } else {
                if (!fileInput.files[0]) {
                    e.preventDefault();
                    alert('Veuillez sélectionner un fichier');
                    return;
                }
                
                // Vérifier la taille du fichier (50MB max)
                if (fileInput.files[0].size > 50 * 1024 * 1024) {
                    e.preventDefault();
                    alert('Le fichier ne doit pas dépasser 50MB');
                    return;
                }
            }
        });
        
        // Afficher la taille du fichier sélectionné
        document.getElementById('file-input').addEventListener('change', function(e) {
            if (e.target.files[0]) {
                const size = (e.target.files[0].size / (1024 * 1024)).toFixed(2);
                const small = e.target.nextElementSibling;
                small.textContent = `Types acceptés: PDF, DOC, DOCX, PPT, PPTX, MP4, AVI, MOV, TXT (Taille: ${size}MB)`;
            }
        });
    </script>
</body>
</html>