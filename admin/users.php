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
    if (isset($_POST['delete_user'])) {
        // Supprimer un utilisateur (sauf soi-même)
        $target_user_id = intval($_POST['user_id']);
        
        if ($target_user_id !== $user_id) {
            try {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                if ($stmt->execute([$target_user_id])) {
                    $success = "Utilisateur supprimé avec succès";
                }
            } catch (PDOException $e) {
                $error = "Erreur lors de la suppression: " . $e->getMessage();
            }
        } else {
            $error = "Vous ne pouvez pas supprimer votre propre compte";
        }
        
    } elseif (isset($_POST['toggle_status'])) {
        // Activer/désactiver un utilisateur
        $target_user_id = intval($_POST['user_id']);
        
        if ($target_user_id !== $user_id) {
            try {
                $stmt = $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
                if ($stmt->execute([$target_user_id])) {
                    $success = "Statut utilisateur modifié avec succès";
                }
            } catch (PDOException $e) {
                $error = "Erreur lors de la modification: " . $e->getMessage();
            }
        } else {
            $error = "Vous ne pouvez pas désactiver votre propre compte";
        }
        
    } elseif (isset($_POST['update_role'])) {
        // Modifier le rôle d'un utilisateur
        $target_user_id = intval($_POST['user_id']);
        $new_role = clean_input($_POST['role']);
        
        if ($target_user_id !== $user_id) {
            if (in_array($new_role, ['admin', 'teacher', 'student'])) {
                try {
                    $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
                    if ($stmt->execute([$new_role, $target_user_id])) {
                        $success = "Rôle utilisateur modifié avec succès";
                    }
                } catch (PDOException $e) {
                    $error = "Erreur lors de la modification du rôle: " . $e->getMessage();
                }
            } else {
                $error = "Rôle invalide";
            }
        } else {
            $error = "Vous ne pouvez pas modifier votre propre rôle";
        }
    }
}

// Récupérer les utilisateurs avec pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$items_per_page = 15;
$offset = ($page - 1) * $items_per_page;

// Filtres
$role_filter = isset($_GET['role']) ? clean_input($_GET['role']) : '';
$status_filter = isset($_GET['status']) ? clean_input($_GET['status']) : '';
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';

// Construction de la requête
$where_conditions = [];
$params = [];

if (!empty($role_filter)) {
    $where_conditions[] = "u.role = ?";
    $params[] = $role_filter;
}

if (!empty($status_filter)) {
    if ($status_filter === 'active') {
        $where_conditions[] = "u.is_active = 1";
    } elseif ($status_filter === 'inactive') {
        $where_conditions[] = "u.is_active = 0";
    }
}

if (!empty($search)) {
    $where_conditions[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_sql = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Compter le total
$count_sql = "SELECT COUNT(*) FROM users u $where_sql";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_users = $stmt->fetchColumn();

// Récupérer les utilisateurs avec statistiques
$users_sql = "
    SELECT u.*,
           (SELECT COUNT(*) FROM resources WHERE author_id = u.id) as resources_count,
           (SELECT COUNT(*) FROM favorites WHERE user_id = u.id) as favorites_count,
           (SELECT COUNT(*) FROM resource_views WHERE user_id = u.id) as views_count,
           (SELECT COUNT(*) FROM resource_downloads WHERE user_id = u.id) as downloads_count,
           (SELECT MAX(created_at) FROM user_logs WHERE user_id = u.id AND action = 'login') as last_login
    FROM users u
    $where_sql
    ORDER BY u.created_at DESC
    LIMIT ? OFFSET ?
";

$params[] = $items_per_page;
$params[] = $offset;

$stmt = $pdo->prepare($users_sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Pagination
$total_pages = ceil($total_users / $items_per_page);
$pagination = paginate($total_users, $items_per_page, $page);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs - BiblioTech</title>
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
        
        .users-table {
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
        
        .badge-admin {
            background: var(--error-color);
            color: white;
        }
        
        .badge-teacher {
            background: var(--info-color);
            color: white;
        }
        
        .badge-student {
            background: var(--success-color);
            color: white;
        }
        
        .badge-active {
            background: var(--success-color);
            color: white;
        }
        
        .badge-inactive {
            background: var(--gray-400);
            color: white;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: var(--font-size-lg);
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: var(--spacing-md);
        }
        
        .user-details {
            line-height: 1.4;
        }
        
        .user-name {
            font-weight: 600;
            color: var(--gray-800);
        }
        
        .user-email {
            font-size: var(--font-size-sm);
            color: var(--gray-600);
        }
        
        .user-stats {
            display: flex;
            gap: var(--spacing-md);
            margin-top: var(--spacing-xs);
        }
        
        .stat {
            display: flex;
            align-items: center;
            gap: var(--spacing-xs);
            font-size: var(--font-size-xs);
            color: var(--gray-500);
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
        
        .btn-icon.warning:hover {
            background: var(--warning-color);
        }
        
        .role-select {
            padding: var(--spacing-xs);
            border: 1px solid var(--gray-300);
            border-radius: var(--radius-sm);
            font-size: var(--font-size-sm);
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
        
        .empty-state {
            text-align: center;
            padding: var(--spacing-3xl);
        }
        
        .empty-state i {
            font-size: 4rem;
            color: var(--gray-300);
            margin-bottom: var(--spacing-lg);
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: white;
            padding: var(--spacing-xl);
            border-radius: var(--radius-xl);
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: var(--spacing-lg);
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: var(--font-size-xl);
            cursor: pointer;
            color: var(--gray-600);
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
                    <li><a href="users.php" class="nav-link active">Utilisateurs</a></li>
                    <li><a href="resources.php" class="nav-link">Ressources</a></li>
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
                <h1>Gestion des Utilisateurs</h1>
                <p>Administrez les utilisateurs de la plateforme</p>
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
                               placeholder="Nom, prénom ou email..." class="form-input">
                    </div>
                    
                    <div>
                        <label>Rôle</label>
                        <select name="role" class="form-select">
                            <option value="">Tous les rôles</option>
                            <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Administrateur</option>
                            <option value="teacher" <?php echo $role_filter === 'teacher' ? 'selected' : ''; ?>>Enseignant</option>
                            <option value="student" <?php echo $role_filter === 'student' ? 'selected' : ''; ?>>Apprenant</option>
                        </select>
                    </div>
                    
                    <div>
                        <label>Statut</label>
                        <select name="status" class="form-select">
                            <option value="">Tous les statuts</option>
                            <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Actif</option>
                            <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactif</option>
                        </select>
                    </div>
                    
                    <div style="display: flex; align-items: end;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i>
                            Filtrer
                        </button>
                        <a href="users.php" class="btn btn-outline" style="margin-left: 10px;">
                            <i class="fas fa-times"></i>
                            Réinitialiser
                        </a>
                    </div>
                </form>
            </div>

            <!-- Tableau des utilisateurs -->
            <div class="users-table">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Utilisateur</th>
                                <th>Rôle</th>
                                <th>Statut</th>
                                <th>Inscrit le</th>
                                <th>Dernière connexion</th>
                                <th>Statistiques</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="7" class="empty-state">
                                        <i class="fas fa-users"></i>
                                        <h3>Aucun utilisateur trouvé</h3>
                                        <p>Essayez de modifier vos filtres ou votre recherche</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td>
                                            <div class="user-info">
                                                <div class="user-avatar">
                                                    <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                                                </div>
                                                <div class="user-details">
                                                    <div class="user-name">
                                                        <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                                    </div>
                                                    <div class="user-email">
                                                        <?php echo htmlspecialchars($user['email']); ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php echo $user['role']; ?>">
                                                <?php echo ucfirst($user['role']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $user['is_active'] ? 'badge-active' : 'badge-inactive'; ?>">
                                                <?php echo $user['is_active'] ? 'Actif' : 'Inactif'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo format_date_fr($user['created_at']); ?>
                                        </td>
                                        <td>
                                            <?php echo $user['last_login'] ? format_date_fr($user['last_login']) : 'Jamais'; ?>
                                        </td>
                                        <td>
                                            <div class="user-stats">
                                                <div class="stat" title="Ressources">
                                                    <i class="fas fa-file"></i>
                                                    <?php echo $user['resources_count']; ?>
                                                </div>
                                                <div class="stat" title="Favoris">
                                                    <i class="fas fa-heart"></i>
                                                    <?php echo $user['favorites_count']; ?>
                                                </div>
                                                <div class="stat" title="Vues">
                                                    <i class="fas fa-eye"></i>
                                                    <?php echo $user['views_count']; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <!-- Modification rôle -->
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <select name="role" class="role-select" onchange="this.form.submit()" 
                                                            <?php echo $user['id'] === $user_id ? 'disabled' : ''; ?>>
                                                        <option value="student" <?php echo $user['role'] === 'student' ? 'selected' : ''; ?>>Étudiant</option>
                                                        <option value="teacher" <?php echo $user['role'] === 'teacher' ? 'selected' : ''; ?>>Enseignant</option>
                                                        <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                                    </select>
                                                    <input type="hidden" name="update_role" value="1">
                                                </form>

                                                <!-- Activation/désactivation -->
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <button type="submit" name="toggle_status" class="btn-icon warning" 
                                                            <?php echo $user['id'] === $user_id ? 'disabled' : ''; ?>
                                                            title="<?php echo $user['is_active'] ? 'Désactiver' : 'Activer'; ?>">
                                                        <i class="fas fa-power-off"></i>
                                                    </button>
                                                </form>

                                                <!-- Suppression -->
                                                <form method="POST" style="display: inline;" 
                                                      onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ? Cette action est irréversible.');">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <button type="submit" name="delete_user" class="btn-icon delete" 
                                                            <?php echo $user['id'] === $user_id ? 'disabled' : ''; ?>
                                                            title="Supprimer">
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
                            <a href="?page=<?php echo $pagination['previous_page']; ?><?php echo !empty($role_filter) ? '&role=' . $role_filter : ''; ?><?php echo !empty($status_filter) ? '&status=' . $status_filter : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" class="page-link">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="?page=<?php echo $i; ?><?php echo !empty($role_filter) ? '&role=' . $role_filter : ''; ?><?php echo !empty($status_filter) ? '&status=' . $status_filter : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                               class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($pagination['has_next']): ?>
                            <a href="?page=<?php echo $pagination['next_page']; ?><?php echo !empty($role_filter) ? '&role=' . $role_filter : ''; ?><?php echo !empty($status_filter) ? '&status=' . $status_filter : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" class="page-link">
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