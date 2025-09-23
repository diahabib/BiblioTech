<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Vérifier que l'utilisateur est connecté et est admin
if (!is_logged_in() || !is_admin()) {
    redirect('auth/login.php');
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Traitement des actions sur les filières
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_filiere'])) {
        $name = clean_input($_POST['name']);
        $slug = clean_input($_POST['slug']);
        $description = clean_input($_POST['description']);
        $color = clean_input($_POST['color']);
        
        if (empty($name) || empty($slug)) {
            $error = 'Le nom et le slug sont obligatoires';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO filieres (name, slug, description, color) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$name, $slug, $description, $color])) {
                    $success = "Filière ajoutée avec succès";
                }
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    $error = "Une filière avec ce slug existe déjà";
                } else {
                    $error = "Erreur lors de l'ajout: " . $e->getMessage();
                }
            }
        }
    } elseif (isset($_POST['edit_filiere'])) {
        $id = intval($_POST['filiere_id']);
        $name = clean_input($_POST['name']);
        $slug = clean_input($_POST['slug']);
        $description = clean_input($_POST['description']);
        $color = clean_input($_POST['color']);
        
        try {
            $stmt = $pdo->prepare("UPDATE filieres SET name = ?, slug = ?, description = ?, color = ? WHERE id = ?");
            if ($stmt->execute([$name, $slug, $description, $color, $id])) {
                $success = "Filière modifiée avec succès";
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = "Une filière avec ce slug existe déjà";
            } else {
                $error = "Erreur lors de la modification: " . $e->getMessage();
            }
        }
    } elseif (isset($_POST['delete_filiere'])) {
        $id = intval($_POST['filiere_id']);
        
        try {
            // Vérifier s'il y a des ressources associées
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM resources WHERE filiere = (SELECT slug FROM filieres WHERE id = ?)");
            $stmt->execute([$id]);
            $result = $stmt->fetch();
            
            if ($result['count'] > 0) {
                $error = "Impossible de supprimer cette filière car des ressources y sont associées";
            } else {
                $stmt = $pdo->prepare("DELETE FROM filieres WHERE id = ?");
                if ($stmt->execute([$id])) {
                    $success = "Filière supprimée avec succès";
                }
            }
        } catch (PDOException $e) {
            $error = "Erreur lors de la suppression: " . $e->getMessage();
        }
    } elseif (isset($_POST['toggle_filiere'])) {
        $id = intval($_POST['filiere_id']);
        
        try {
            $stmt = $pdo->prepare("UPDATE filieres SET is_active = NOT is_active WHERE id = ?");
            if ($stmt->execute([$id])) {
                $success = "Statut de la filière modifié avec succès";
            }
        } catch (PDOException $e) {
            $error = "Erreur lors de la modification: " . $e->getMessage();
        }
    }
}

// Récupérer toutes les filières
try {
    $stmt = $pdo->prepare("SELECT * FROM filieres ORDER BY name");
    $stmt->execute();
    $filieres = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Erreur lors du chargement des filières: " . $e->getMessage();
    $filieres = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Filières - BiblioTech</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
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
        
        .filiere-form {
            background: white;
            padding: var(--spacing-xl);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-md);
            margin-bottom: var(--spacing-xl);
        }
        
        .filiere-form h2 {
            color: var(--gray-200);
            margin-bottom: var(--spacing-lg);
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: var(--spacing-lg);
        }
        
        .form-group {
            margin-bottom: var(--spacing-lg);
        }
        
        .form-group label {
            display: block;
            margin-bottom: var(--spacing-sm);
            font-weight: 600;
            color: var(--gray-300);
        }
        
        .form-group input,
        .form-group textarea {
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
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        .form-group small {
            color: var(--gray-400);
            font-size: var(--font-size-sm);
            margin-top: var(--spacing-xs);
        }
        
        .filieres-table {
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
            color: var(--gray-500);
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
        
        .badge-active {
            background: var(--success-color);
            color: white;
        }
        
        .badge-inactive {
            background: var(--gray-400);
            color: white;
        }
        
        .text-muted {
            color: var(--gray-400);
            font-style: italic;
        }
        
        .color-badge {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: inline-block;
            margin-right: var(--spacing-sm);
            border: 2px solid var(--gray-200);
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
        
        .modal-header h3 {
            color: var(--gray-500);
            margin: 0;
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: var(--font-size-xl);
            cursor: pointer;
            color: var(--gray-500);
        }
        
        .form-actions {
            display: flex;
            gap: var(--spacing-md);
            margin-top: var(--spacing-lg);
        }
        
        .form-actions .btn {
            display: inline-flex;
            align-items: center;
            gap: var(--spacing-sm);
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
                    <li><a href="./admin/users.php" class="nav-link">Utilisateurs</a></li>
                    <li><a href="./admin/resources.php" class="nav-link">Ressources</a></li>
                    <li><a href="filieres.php" class="nav-link active">Filières</a></li>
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
                <h1>Gestion des Filières</h1>
                <p>Administrez les filières de formation</p>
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

            <!-- Formulaire d'ajout/modification -->
            <div class="filiere-form">
                <h2>
                    <i class="fas fa-plus"></i>
                    <?php echo isset($_GET['edit']) ? 'Modifier une filière' : 'Ajouter une filière'; ?>
                </h2>
                
                <form method="POST">
                    <?php
                    $edit_filiere = null;
                    if (isset($_GET['edit'])) {
                        $edit_id = intval($_GET['edit']);
                        foreach ($filieres as $f) {
                            if ($f['id'] == $edit_id) {
                                $edit_filiere = $f;
                                break;
                            }
                        }
                    }
                    ?>
                    
                    <?php if ($edit_filiere): ?>
                        <input type="hidden" name="filiere_id" value="<?php echo $edit_filiere['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Nom de la filière *</label>
                            <input type="text" name="name" class="form-input" 
                                   value="<?php echo $edit_filiere ? htmlspecialchars($edit_filiere['name']) : ''; ?>" 
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label>Slug *</label>
                            <input type="text" name="slug" class="form-input" 
                                   value="<?php echo $edit_filiere ? htmlspecialchars($edit_filiere['slug']) : ''; ?>" 
                                   required>
                            <small>Identifiant unique (minuscules, sans espaces)</small>
                        </div>
                        
                        <div class="form-group">
                            <label>Couleur</label>
                            <input type="color" name="color" class="form-input" 
                                   value="<?php echo $edit_filiere ? htmlspecialchars($edit_filiere['color']) : '#2563eb'; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-input" rows="3"><?php echo $edit_filiere ? htmlspecialchars($edit_filiere['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <?php if ($edit_filiere): ?>
                            <button type="submit" name="edit_filiere" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                Modifier la filière
                            </button>
                            <a href="filieres.php" class="btn btn-outline">Annuler</a>
                        <?php else: ?>
                            <button type="submit" name="add_filiere" class="btn btn-primary">
                                <i class="fas fa-plus"></i>
                                Ajouter la filière
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Tableau des filières -->
            <div class="filieres-table">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Slug</th>
                                <th>Couleur</th>
                                <th>Description</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($filieres)): ?>
                                <tr>
                                    <td colspan="6" class="empty-state">
                                        <i class="fas fa-graduation-cap"></i>
                                        <h3>Aucune filière</h3>
                                        <p>Commencez par ajouter une filière de formation</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($filieres as $filiere): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($filiere['name']); ?></strong>
                                        </td>
                                        <td><?php echo htmlspecialchars($filiere['slug']); ?></td>
                                        <td>
                                            <span class="color-badge" style="background: <?php echo $filiere['color']; ?>"></span>
                                            <?php echo $filiere['color']; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($filiere['description'])): ?>
                                                <?php echo substr(htmlspecialchars($filiere['description']), 0, 50); ?>
                                                <?php if (strlen($filiere['description']) > 50): ?>...<?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">Aucune description</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $filiere['is_active'] ? 'badge-active' : 'badge-inactive'; ?>">
                                                <?php echo $filiere['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="filieres.php?edit=<?php echo $filiere['id']; ?>" 
                                                   class="btn-icon edit" title="Modifier">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="filiere_id" value="<?php echo $filiere['id']; ?>">
                                                    <button type="submit" name="toggle_filiere" class="btn-icon" title="<?php echo $filiere['is_active'] ? 'Désactiver' : 'Activer'; ?>">
                                                        <i class="fas fa-power-off"></i>
                                                    </button>
                                                </form>
                                                
                                                <form method="POST" style="display: inline;" 
                                                      onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette filière ?');">
                                                    <input type="hidden" name="filiere_id" value="<?php echo $filiere['id']; ?>">
                                                    <button type="submit" name="delete_filiere" class="btn-icon delete" title="Supprimer">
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
            </div>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>