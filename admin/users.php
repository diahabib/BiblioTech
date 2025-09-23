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
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        /* Renforcement des couleurs (lisibilité) spécifiques à cette page */
        .admin-container,
        .admin-content {
            color: var(--gray-300);
        }

        .users-table td {
            color: var(--gray-200);
        }

        .user-name {
            color: var(--gray-100);
        }

        .user-email {
            color: var(--gray-300);
        }

        .user-stats .stat {
            color: var(--gray-400);
        }

        .page-link {
            color: var(--gray-500);
        }

        /* Améliorations de style pour les formulaires (filtres et lignes) */
        .filters-card label {
            display: block;
            margin-bottom: var(--spacing-xs);
            font-weight: 500;
            color: var(--gray-100);
        }

        .filters-card .form-input,
        .filters-card .form-select,
        .role-select {
            width: 100%;
            padding: var(--spacing-sm) var(--spacing-md);
            border: 2px solid var(--gray-300);
            border-radius: var(--radius-md);
            background: #ffffff;
            color: var(--gray-500);
            font-family: inherit;
            font-size: var(--font-size-base);
            transition: all var(--transition-fast);
        }

        .filters-card .form-input::placeholder {
            color: var(--gray-500);
        }

        .filters-card .form-input:focus,
        .filters-card .form-select:focus,
        .role-select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
            background: #ffffff;
        }

        /* Selecteur de rôle dans le tableau */
        .role-select {
            min-width: 140px;
            color: var(--gray-400);
            background: #ffffff;
        }

        .role-select:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            background: var(--gray-100);
        }

        /* Boutons icône d'action */
        .btn-icon {
            border: 1px solid var(--gray-200);
            background: #ffffff;
        }

        .btn-icon.edit { color: var(--gray-500); }
        .btn-icon.delete { color: var(--gray-500); }
        .btn-icon.warning { color: var(--gray-500); }

        .btn-icon:hover {
            border-color: transparent;
        }

        /* Boutons de la barre de filtres */
        .filters-card .btn.btn-primary {
            min-height: 42px;
        }

        .filters-card .btn.btn-outline {
            min-height: 42px;
        }

        /* Espacements fins */
        .filters-grid > div { align-self: end; }
        .users-table select.role-select { margin-right: var(--spacing-sm); }
    </style>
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