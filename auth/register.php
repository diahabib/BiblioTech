<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Rediriger si déjà connecté
if (is_logged_in()) {
    redirect('../index.php');
}

$error = '';
$success = '';

// Traitement du formulaire d'inscription
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = clean_input($_POST['first_name']);
    $last_name = clean_input($_POST['last_name']);
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = clean_input($_POST['role']);
    
    // Validation des champs
    if (empty($first_name) || empty($last_name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Veuillez remplir tous les champs';
    } elseif (!validate_email($email)) {
        $error = 'Veuillez entrer une adresse email valide';
    } elseif (!validate_password($password)) {
        $error = 'Le mot de passe doit contenir au moins 8 caractères, une lettre et un chiffre';
    } elseif ($password !== $confirm_password) {
        $error = 'Les mots de passe ne correspondent pas';
    } elseif (!in_array($role, ['student', 'teacher'])) {
        $error = 'Rôle invalide';
    } else {
        try {
            // Vérifier si l'email existe déjà
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                $error = 'Cette adresse email est déjà utilisée';
            } else {
                // Créer le compte
                $hashed_password = hash_password($password);
                
                $stmt = $pdo->prepare("
                    INSERT INTO users (first_name, last_name, email, password, role, is_active, created_at) 
                    VALUES (?, ?, ?, ?, ?, 1, NOW())
                ");
                
                if ($stmt->execute([$first_name, $last_name, $email, $hashed_password, $role])) {
                    $user_id = $pdo->lastInsertId();
                    
                    // Logger l'action
                    log_user_action($user_id, 'register', 'Nouveau compte créé');
                    
                    $success = 'Compte créé avec succès ! Vous pouvez maintenant vous connecter.';
                    
                    // Vider le formulaire
                    $_POST = array();
                } else {
                    $error = 'Erreur lors de la création du compte. Veuillez réessayer.';
                }
            }
        } catch (PDOException $e) {
            $error = 'Erreur lors de la création du compte. Veuillez réessayer.';
            error_log("Erreur d'inscription: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - BiblioTech</title>
    <meta name="description" content="Créez votre compte BiblioTech">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--gray-100) 100%);
            padding: var(--spacing-md);
        }
        
        .auth-card {
            background: white;
            padding: var(--spacing-3xl);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-xl);
            width: 100%;
            max-width: 500px;
            position: relative;
            overflow: hidden;
        }
        
        .auth-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
        }
        
        .auth-header {
            text-align: center;
            margin-bottom: var(--spacing-2xl);
        }
        
        .auth-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: var(--spacing-sm);
            font-size: var(--font-size-2xl);
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: var(--spacing-lg);
        }
        
        .auth-title {
            font-size: var(--font-size-2xl);
            color: var(--gray-800);
            margin-bottom: var(--spacing-sm);
        }
        
        .auth-subtitle {
            color: var(--gray-600);
            font-size: var(--font-size-base);
        }
        
        .auth-form {
            margin-bottom: var(--spacing-xl);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--spacing-md);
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
        
        .form-input,
        .form-select {
            width: 100%;
            padding: var(--spacing-md);
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            font-family: inherit;
            font-size: var(--font-size-base);
            transition: all var(--transition-fast);
            background: white;
        }
        
        .form-input:focus,
        .form-select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        .form-input.error {
            border-color: var(--error-color);
        }
        
        .form-error {
            color: var(--error-color);
            font-size: var(--font-size-sm);
            margin-top: var(--spacing-xs);
            display: flex;
            align-items: center;
            gap: var(--spacing-xs);
        }
        
        .form-success {
            color: var(--success-color);
            font-size: var(--font-size-sm);
            margin-top: var(--spacing-xs);
            display: flex;
            align-items: center;
            gap: var(--spacing-xs);
        }
        
        .password-strength {
            margin-top: var(--spacing-xs);
            font-size: var(--font-size-sm);
        }
        
        .strength-bar {
            height: 4px;
            background: var(--gray-200);
            border-radius: var(--radius-sm);
            margin-top: var(--spacing-xs);
            overflow: hidden;
        }
        
        .strength-fill {
            height: 100%;
            transition: all var(--transition-normal);
            border-radius: var(--radius-sm);
        }
        
        .strength-weak .strength-fill {
            background: var(--error-color);
            width: 25%;
        }
        
        .strength-medium .strength-fill {
            background: var(--warning-color);
            width: 50%;
        }
        
        .strength-strong .strength-fill {
            background: var(--success-color);
            width: 75%;
        }
        
        .strength-very-strong .strength-fill {
            background: var(--success-color);
            width: 100%;
        }
        
        .auth-submit {
            width: 100%;
            padding: var(--spacing-md);
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border: none;
            border-radius: var(--radius-lg);
            font-family: inherit;
            font-size: var(--font-size-base);
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition-fast);
            margin-bottom: var(--spacing-lg);
        }
        
        .auth-submit:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .auth-submit:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        
        .auth-divider {
            text-align: center;
            margin: var(--spacing-xl) 0;
            position: relative;
        }
        
        .auth-divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: var(--gray-200);
        }
        
        .auth-divider span {
            background: white;
            padding: 0 var(--spacing-md);
            color: var(--gray-500);
            font-size: var(--font-size-sm);
        }
        
        .auth-footer {
            text-align: center;
            font-size: var(--font-size-sm);
            color: var(--gray-600);
        }
        
        .auth-footer a {
            color: var(--primary-color);
            font-weight: 500;
        }
        
        .back-home {
            position: absolute;
            top: var(--spacing-lg);
            left: var(--spacing-lg);
            color: var(--gray-600);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: var(--spacing-xs);
            font-size: var(--font-size-sm);
            transition: color var(--transition-fast);
        }
        
        .back-home:hover {
            color: var(--primary-color);
        }
        
        @media (max-width: 480px) {
            .auth-card {
                padding: var(--spacing-xl);
                margin: var(--spacing-md);
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .back-home {
                position: relative;
                top: auto;
                left: auto;
                margin-bottom: var(--spacing-lg);
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <a href="../index.php" class="back-home">
            <i class="fas fa-arrow-left"></i>
            Retour à l'accueil
        </a>
        
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-logo">
                    <i class="fas fa-book-open"></i>
                    <span>BiblioTech</span>
                </div>
                <h1 class="auth-title">Créer un compte</h1>
                <p class="auth-subtitle">Rejoignez la communauté BiblioTech</p>
            </div>
            
            <?php if ($error): ?>
                <div class="form-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="form-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <form class="auth-form" method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name" class="form-label">Prénom</label>
                        <input 
                            type="text" 
                            id="first_name" 
                            name="first_name" 
                            class="form-input <?php echo $error && empty($_POST['first_name']) ? 'error' : ''; ?>"
                            value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>"
                            placeholder="Votre prénom"
                            required
                            autocomplete="given-name"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name" class="form-label">Nom</label>
                        <input 
                            type="text" 
                            id="last_name" 
                            name="last_name" 
                            class="form-input <?php echo $error && empty($_POST['last_name']) ? 'error' : ''; ?>"
                            value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>"
                            placeholder="Votre nom"
                            required
                            autocomplete="family-name"
                        >
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email" class="form-label">Adresse email</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        class="form-input <?php echo $error && empty($_POST['email']) ? 'error' : ''; ?>"
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                        placeholder="votre@email.com"
                        required
                        autocomplete="email"
                    >
                </div>
                
                <div class="form-group">
                    <label for="role" class="form-label">Rôle</label>
                    <select id="role" name="role" class="form-select" required>
                        <option value="">Sélectionnez votre rôle</option>
                        <option value="student" <?php echo (isset($_POST['role']) && $_POST['role'] === 'student') ? 'selected' : ''; ?>>Apprenant</option>
                        <option value="teacher" <?php echo (isset($_POST['role']) && $_POST['role'] === 'teacher') ? 'selected' : ''; ?>>Enseignant</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="password" class="form-label">Mot de passe</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="form-input <?php echo $error && empty($_POST['password']) ? 'error' : ''; ?>"
                        placeholder="Votre mot de passe"
                        required
                        autocomplete="new-password"
                    >
                    <div class="password-strength">
                        <div class="strength-bar">
                            <div class="strength-fill"></div>
                        </div>
                        <small class="strength-text">Force du mot de passe</small>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password" class="form-label">Confirmer le mot de passe</label>
                    <input 
                        type="password" 
                        id="confirm_password" 
                        name="confirm_password" 
                        class="form-input <?php echo $error && empty($_POST['confirm_password']) ? 'error' : ''; ?>"
                        placeholder="Confirmez votre mot de passe"
                        required
                        autocomplete="new-password"
                    >
                </div>
                
                <button type="submit" class="auth-submit">
                    <i class="fas fa-user-plus"></i>
                    Créer mon compte
                </button>
            </form>
            
            <div class="auth-divider">
                <span>ou</span>
            </div>
            
            <div class="auth-footer">
                <p>Vous avez déjà un compte ? 
                    <a href="login.php">Se connecter</a>
                </p>
            </div>
        </div>
    </div>
    
    <script>
        // Validation en temps réel
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('.auth-form');
            const passwordInput = document.getElementById('password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            const strengthBar = document.querySelector('.password-strength');
            const strengthFill = document.querySelector('.strength-fill');
            const strengthText = document.querySelector('.strength-text');
            const submitBtn = document.querySelector('.auth-submit');
            
            // Vérification de la force du mot de passe
            function checkPasswordStrength(password) {
                let strength = 0;
                let feedback = '';
                
                if (password.length >= 8) strength += 25;
                if (/[a-z]/.test(password)) strength += 25;
                if (/[A-Z]/.test(password)) strength += 25;
                if (/[0-9]/.test(password)) strength += 25;
                
                // Supprimer les anciennes classes
                strengthBar.className = 'password-strength';
                
                if (strength <= 25) {
                    strengthBar.classList.add('strength-weak');
                    feedback = 'Faible';
                } else if (strength <= 50) {
                    strengthBar.classList.add('strength-medium');
                    feedback = 'Moyen';
                } else if (strength <= 75) {
                    strengthBar.classList.add('strength-strong');
                    feedback = 'Fort';
                } else {
                    strengthBar.classList.add('strength-very-strong');
                    feedback = 'Très fort';
                }
                
                strengthText.textContent = `Force du mot de passe: ${feedback}`;
            }
            
            // Validation du formulaire
            function validateForm() {
                let isValid = true;
                const inputs = form.querySelectorAll('input[required], select[required]');
                
                inputs.forEach(input => {
                    if (!input.value) {
                        input.classList.add('error');
                        isValid = false;
                    } else {
                        input.classList.remove('error');
                    }
                });
                
                // Validation spéciale pour le mot de passe
                if (passwordInput.value && !validatePassword(passwordInput.value)) {
                    passwordInput.classList.add('error');
                    isValid = false;
                }
                
                // Validation de la confirmation du mot de passe
                if (passwordInput.value && confirmPasswordInput.value && 
                    passwordInput.value !== confirmPasswordInput.value) {
                    confirmPasswordInput.classList.add('error');
                    isValid = false;
                }
                
                submitBtn.disabled = !isValid;
                return isValid;
            }
            
            // Validation du mot de passe
            function validatePassword(password) {
                return password.length >= 8 && 
                       /[A-Za-z]/.test(password) && 
                       /[0-9]/.test(password);
            }
            
            // Event listeners
            passwordInput.addEventListener('input', function() {
                checkPasswordStrength(this.value);
                validateForm();
            });
            
            confirmPasswordInput.addEventListener('input', validateForm);
            
            form.querySelectorAll('input, select').forEach(input => {
                input.addEventListener('input', validateForm);
            });
            
            // Validation au submit
            form.addEventListener('submit', function(e) {
                if (!validateForm()) {
                    e.preventDefault();
                }
            });
            
            // Validation initiale
            validateForm();
        });
    </script>
</body>
</html>
