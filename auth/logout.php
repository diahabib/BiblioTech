<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Logger la déconnexion si l'utilisateur était connecté
if (isset($_SESSION['user_id'])) {
    log_user_action($_SESSION['user_id'], 'logout', 'Déconnexion');
}

// Détruire toutes les variables de session
$_SESSION = array();

// Détruire le cookie de session si il existe
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Détruire la session
session_destroy();

// Rediriger vers la page d'accueil
redirect('../index.php');
?>
