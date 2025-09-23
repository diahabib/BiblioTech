<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Vérifier si l'utilisateur a accès à la ressource
if (!isset($_GET['id'])) {
    header('HTTP/1.0 404 Not Found');
    die('Ressource non trouvée');
}

$resource_id = intval($_GET['id']);
$user_id = is_logged_in() ? $_SESSION['user_id'] : null;

// Récupérer les informations de la ressource
try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.first_name, u.last_name,
               CONCAT(u.first_name, ' ', u.last_name) as author_name
        FROM resources r
        LEFT JOIN users u ON r.author_id = u.id
        WHERE r.id = ?
    ");
    $stmt->execute([$resource_id]);
    $resource = $stmt->fetch();
    
    if (!$resource) {
        header('HTTP/1.0 404 Not Found');
        die('Ressource non trouvée');
    }
    
    // Vérifier les droits d'accès
    if (!$resource['is_public']) {
        if (!is_logged_in()) {
            redirect('auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        }
        
        if (!can_access_resource($user_id, $resource_id)) {
            header('HTTP/1.0 403 Forbidden');
            die('Accès refusé à cette ressource');
        }
    }
    
} catch (PDOException $e) {
    header('HTTP/1.0 500 Internal Server Error');
    die('Erreur serveur');
}

// Enregistrer le téléchargement
if (is_logged_in()) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO resource_downloads (user_id, resource_id, ip_address, user_agent) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $user_id,
            $resource_id,
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    } catch (PDOException $e) {
        // On continue même si l'enregistrement échoue
        error_log("Erreur enregistrement téléchargement: " . $e->getMessage());
    }
}

// Servir le fichier ou rediriger
if ($resource['type'] === 'link' && !empty($resource['external_url'])) {
    // Redirection pour les liens externes
    header('Location: ' . $resource['external_url']);
    exit;
} else if (!empty($resource['file_path'])) {
    // Normaliser et restreindre au dossier uploads
    $uploadsRoot = realpath(__DIR__ . '/uploads');
    $requestedPath = realpath($resource['file_path']);

    if ($uploadsRoot && $requestedPath && strpos($requestedPath, $uploadsRoot) === 0 && file_exists($requestedPath)) {
        $filename = $resource['file_name'] ?: basename($requestedPath);
        $filesize = $resource['file_size'] ?: filesize($requestedPath);

        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . $filesize);
        header('Cache-Control: must-revalidate');
        header('Pragma: public');

        readfile($requestedPath);
        exit;
    } else {
        header('HTTP/1.0 403 Forbidden');
        die('Accès au fichier refusé');
    }
} else {
    header('HTTP/1.0 404 Not Found');
    die('Fichier non disponible');
}
?>