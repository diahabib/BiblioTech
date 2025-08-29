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

// Récupérer les informations de l'utilisateur
try {
    $stmt = $pdo->prepare("
        SELECT u.*, 
               (SELECT COUNT(*) FROM resources WHERE author_id = u.id) as resources_count,
               (SELECT COUNT(*) FROM favorites WHERE user_id = u.id) as favorites_count,
               (SELECT COUNT(*) FROM resource_views WHERE user_id = u.id) as views_count,
               (SELECT COUNT(*) FROM resource_downloads WHERE user_id = u.id) as downloads_count,
               (SELECT MAX(created_at) FROM user_logs WHERE user_id = u.id AND action = 'login') as last_login
        FROM users u 
        WHERE u.id = ?
    ");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $error = "Utilisateur non trouvé";
    }
} catch (PDOException $e) {
    $error = "Erreur lors du chargement du profil";
    $user = null;
}

// Traitement de la mise à jour du profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name = clean_input($_POST['first_name']);
    $last_name = clean_input($_POST['last_name']);
    $email = clean_input($_POST['email']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation des champs obligatoires
    if (empty($first_name) || empty($last_name) || empty($email)) {
        $error = "Veuillez remplir tous les champs obligatoires";
    } elseif (!validate_email($email)) {
        $error = "Veuillez entrer une adresse email valide";
    } else {
        try {
            // Vérifier si l'email est déjà utilisé par un autre utilisateur
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user_id]);
            
            if ($stmt->fetch()) {
                $error = "Cette adresse email est déjà utilisée";
            } else {
                // Mise à jour des informations de base
                $update_sql = "UPDATE users SET first_name = ?, last_name = ?, email = ?";
                $params = [$first_name, $last_name, $email];
                
                // Gestion du mot de passe si fourni
                if (!empty($current_password) && !empty($new_password)) {
                    if (!verify_password($current_password, $user['password'])) {
                        $error = "Mot de passe actuel incorrect";
                    } elseif ($new_password !== $confirm_password) {
                        $error = "Les nouveaux mots de passe ne correspondent pas";
                    } elseif (!validate_password($new_password)) {
                        $error = "Le nouveau mot de passe doit contenir au moins 8 caractères avec des lettres et des chiffres";
                    } else {
                        $update_sql .= ", password = ?";
                        $params[] = hash_password($new_password);
                    }
                }
                
                if (empty($error)) {
                    $update_sql .= " WHERE id = ?";
                    $params[] = $user_id;
                    
                    $stmt = $pdo->prepare($update_sql);
                    if ($stmt->execute($params)) {
                        $success = "Profil mis à jour avec succès";
                        
                        // Rafraîchir les données utilisateur
                        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                        $stmt->execute([$user_id]);
                        $user = $stmt->fetch();
                        
                        // Mettre à jour la session
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                    } else {
                        $error = "Erreur lors de la mise à jour du profil";
                    }
                }
            }
        } catch (PDOException $e) {
            $error = "Erreur lors de la mise à jour: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - BiblioTech</title>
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
            max-width: 1000px;
            margin: 0 auto;
            padding: 0 var(--spacing-md);
        }
        
        .profile-container {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: var(--spacing-xl);
            margin-bottom: var(--spacing-3xl);
        }
        
        .profile-sidebar {
            background: white;
            padding: var(--spacing-xl);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-md);
            text-align: center;
            height: fit-content;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto var(--spacing-lg);
            color: white;
            font-size: var(--font-size-2xl);
            font-weight: 600;
        }
        
        .profile-name {
            font-size: var(--font-size-xl);
            font-weight: 600;
            color: var(--gray-800);
            margin-bottom: var(--spacing-xs);
        }
        
        .profile-email {
            color: var(--gray-600);
            margin-bottom: var(--spacing-lg);
        }
        
        .profile-role {
            display: inline-block;
            padding: var(--spacing-xs) var(--spacing-md);
            background: var(--gray-100);
            border-radius: var(--radius-lg);
            color: var(--gray-700);
            font-weight: 500;
            margin-bottom: var(--spacing-lg);
        }
        
        .profile-stats {
            margin-top: var(--spacing-xl);
        }
        
        .stat-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--spacing-sm) 0;
            border-bottom: 1px solid var(--gray-200);
        }
        
        .stat-item:last-child {
            border-bottom: none;
        }
        
        .stat-label {
            color: var(--gray-600);
        }
        
        .stat-value {
            font-weight: 600;
            color: var(--gray-800);
        }
        
        .profile-main {
            background: white;
            padding: var(--spacing-xl);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-md);
        }
        
        .profile-section {
            margin-bottom: var(--spacing-xl);
        }
        
        .profile-section:last-child {
            margin-bottom: 0;
        }
        
        .section-title {
            font-size: var(--font-size-lg);
            font-weight: 600;
            color: var(--gray-800);
            margin-bottom: var(--spacing-lg);
            padding-bottom: var(--spacing-sm);
            border-bottom: 2px solid var(--gray-200);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--spacing-lg);
        }
        
        .form-group {
            margin-bottom: var(--spacing-lg);
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .form-label {
            display: block;
            margin-bottom: var(--spacing-sm);
            font-weight: 500;
            color: var(--gray-700);
        }
        
        .form-input {
            width: 100%;
            padding: var(--spacing-md);
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            font-family: inherit;
            font-size: var(--font-size-base);
            transition: all var(--transition-fast);
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        .form-input:disabled {
            background: var(--gray-100);
            color: var(--gray-500);
        }
        
        .password-toggle {
            position: relative;
        }
        
        .password-toggle .toggle-btn {
            position: absolute;
            right: var(--spacing-md);
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--gray-500);
            cursor: pointer;
        }
        
        @media (max-width: 768px) {
            .profile-container {
                grid-template-columns: 1fr;
            }
            
            .form-grid {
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
                    <li><a href="../ressources.php" class="nav-link">Ressources</a></li>
                    <li><a href="dashboard.php" class="nav-link">Tableau de bord</a></li>
                    <li><a href="favorites.php" class="nav-link">Favoris</a></li>
                    <li><a href="profile.php" class="nav-link active">Mon Profil</a></li>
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
                <h1>Mon Profil</h1>
                <p>Gérez vos informations personnelles</p>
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

            <?php if ($user): ?>
            <div class="profile-container">
                <!-- Sidebar -->
                <div class="profile-sidebar">
                    <div class="profile-avatar">
                        <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                    </div>
                    
                    <h2 class="profile-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h2>
                    <p class="profile-email"><?php echo htmlspecialchars($user['email']); ?></p>
                    
                    <div class="profile-role">
                        <?php echo ucfirst($user['role']); ?>
                    </div>
                    
                    <p class="profile-join-date">
                        Membre depuis <?php echo format_date_fr($user['created_at']); ?>
                    </p>
                    
                    <div class="profile-stats">
                        <div class="stat-item">
                            <span class="stat-label">Ressources</span>
                            <span class="stat-value"><?php echo $user['resources_count']; ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Favoris</span>
                            <span class="stat-value"><?php echo $user['favorites_count']; ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Vues</span>
                            <span class="stat-value"><?php echo $user['views_count']; ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Téléchargements</span>
                            <span class="stat-value"><?php echo $user['downloads_count']; ?></span>
                        </div>
                    </div>
                </div>

                <!-- Main Content -->
                <div class="profile-main">
                    <!-- Informations personnelles -->
                    <div class="profile-section">
                        <h3 class="section-title">Informations personnelles</h3>
                        
                        <form method="POST">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">Prénom *</label>
                                    <input type="text" name="first_name" class="form-input" 
                                           value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Nom *</label>
                                    <input type="text" name="last_name" class="form-input" 
                                           value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                                </div>
                                
                                <div class="form-group full-width">
                                    <label class="form-label">Email *</label>
                                    <input type="email" name="email" class="form-input" 
                                           value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Rôle</label>
                                    <input type="text" class="form-input" 
                                           value="<?php echo ucfirst($user['role']); ?>" disabled>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Date d'inscription</label>
                                    <input type="text" class="form-input" 
                                           value="<?php echo format_date_fr($user['created_at']); ?>" disabled>
                                </div>
                            </div>
                            
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                Enregistrer les modifications
                            </button>
                        </form>
                    </div>

                    <!-- Modification du mot de passe -->
                    <div class="profile-section">
                        <h3 class="section-title">Modifier le mot de passe</h3>
                        
                        <form method="POST">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">Mot de passe actuel</label>
                                    <div class="password-toggle">
                                        <input type="password" name="current_password" class="form-input">
                                        <button type="button" class="toggle-btn" onclick="togglePassword(this)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Nouveau mot de passe</label>
                                    <div class="password-toggle">
                                        <input type="password" name="new_password" class="form-input">
                                        <button type="button" class="toggle-btn" onclick="togglePassword(this)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Confirmer le mot de passe</label>
                                    <div class="password-toggle">
                                        <input type="password" name="confirm_password" class="form-input">
                                        <button type="button" class="toggle-btn" onclick="togglePassword(this)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                <i class="fas fa-key"></i>
                                Changer le mot de passe
                            </button>
                        </form>
                    </div>

                    <!-- Dernières activités -->
                    <div class="profile-section">
                        <h3 class="section-title">Dernière connexion</h3>
                        <p>
                            <?php if ($user['last_login']): ?>
                                Vous vous êtes connecté pour la dernière fois le 
                                <strong><?php echo format_date_fr($user['last_login']); ?></strong>
                            <?php else: ?>
                                Aucune connexion enregistrée
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
            <?php else: ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    Impossible de charger les informations du profil
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
    <script>
        // Fonction pour afficher/masquer les mots de passe
        function togglePassword(btn) {
            const input = btn.previousElementSibling;
            const icon = btn.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fas fa-eye-slash';
            } else {
                input.type = 'password';
                icon.className = 'fas fa-eye';
            }
        }
        
        // Validation basique du formulaire
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const passwordInputs = form.querySelectorAll('input[type="password"]');
                    let isValid = true;
                    
                    // Validation des mots de passe si remplis
                    passwordInputs.forEach(input => {
                        if (input.value && input.name === 'new_password') {
                            if (input.value.length < 8) {
                                alert('Le mot de passe doit contenir au moins 8 caractères');
                                isValid = false;
                            }
                        }
                    });
                    
                    if (!isValid) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>