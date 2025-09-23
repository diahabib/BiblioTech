<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/language_simple.php';

// Rediriger si déjà connecté
if (is_logged_in()) {
    redirect('../index.php');
}

$error = '';
$success = '';

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];
    
    // Validation des champs
    if (empty($email) || empty($password)) {
        $error = __('messages.error.required_fields');
    } elseif (!validate_email($email)) {
        $error = __('messages.error.invalid_email');
    } else {
        try {
            // Vérifier les identifiants
            $stmt = $pdo->prepare("
                SELECT id, email, password, role, first_name, last_name, is_active 
                FROM users 
                WHERE email = ? AND is_active = 1
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && (verify_password($password, $user['password']) || $password == $user['password'])) {
                // Connexion réussie
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                
                // Logger l'action
                log_user_action($user['id'], 'login', __('messages.success.login_success'));
                
                // Redirection selon le rôle
                if ($user['role'] === 'admin') {
                    redirect('../admin/dashboard.php');
                } else {
                    redirect('../user/dashboard.php');
                }
            } else {
                $error = __('messages.error.login_failed');
            }
        } catch (PDOException $e) {
            $error = 'Erreur lors de la connexion. Veuillez réessayer.';
            error_log("Erreur de connexion: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html <?php echo get_dir_attribute(); ?> lang="<?php echo get_current_language(); ?>" class="<?php echo get_rtl_class(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('auth.login_title'); ?> - <?php echo __('site.name'); ?></title>
    <meta name="description" content="<?php echo __('auth.login_subtitle'); ?>">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/responsive.css">
    <link rel="stylesheet" href="../assets/css/auth.css">
    <link rel="stylesheet" href="../assets/css/rtl.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: <?php echo is_rtl() ? "'Noto Sans Arabic', 'Inter', sans-serif" : "'Inter', sans-serif"; ?>;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <a href="../index.php" class="back-home">
            <i class="fas fa-arrow-left"></i>
            <?php echo __('common.back'); ?> <?php echo __('navigation.home'); ?>
        </a>
        
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-logo">
                    <i class="fas fa-book-open"></i>
                    <span><?php echo __('site.name'); ?></span>
                </div>
                <h1 class="auth-title"><?php echo __('auth.login_title'); ?></h1>
                <p class="auth-subtitle"><?php echo __('auth.login_subtitle'); ?></p>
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
                <div class="form-group">
                    <label for="email" class="form-label"><?php echo __('auth.email'); ?></label>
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
                    <label for="password" class="form-label"><?php echo __('auth.password'); ?></label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="form-input <?php echo $error && empty($_POST['password']) ? 'error' : ''; ?>"
                        placeholder="Votre mot de passe"
                        required
                        autocomplete="current-password"
                    >
                </div>
                
                <div class="form-actions">
                    <label class="form-checkbox">
                        <input type="checkbox" name="remember" value="1">
                        <span><?php echo __('auth.remember_me'); ?></span>
                    </label>
                    <a href="#" class="forgot-password"><?php echo __('auth.forgot_password'); ?></a>
                </div>
                
                <button type="submit" class="auth-submit">
                    <i class="fas fa-sign-in-alt"></i>
                    <?php echo __('auth.login_button'); ?>
                </button>
            </form>
            
            <div class="auth-divider">
                <span>ou</span>
            </div>
            
            <div class="auth-footer">
                <p><?php echo __('auth.no_account'); ?> 
                    <a href="register.php"><?php echo __('auth.register_button'); ?></a>
                </p>
            </div>
        </div>
    </div>
    
    <script>
        // Validation en temps réel
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('.auth-form');
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            const submitBtn = document.querySelector('.auth-submit');
            
            function validateForm() {
                let isValid = true;
                
                // Validation email
                if (!emailInput.value || !emailInput.checkValidity()) {
                    emailInput.classList.add('error');
                    isValid = false;
                } else {
                    emailInput.classList.remove('error');
                }
                
                // Validation mot de passe
                if (!passwordInput.value) {
                    passwordInput.classList.add('error');
                    isValid = false;
                } else {
                    passwordInput.classList.remove('error');
                }
                
                submitBtn.disabled = !isValid;
                return isValid;
            }
            
            // Validation en temps réel
            emailInput.addEventListener('input', validateForm);
            passwordInput.addEventListener('input', validateForm);
            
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
