<?php
// Fonctions utilitaires pour BiblioTech

/**
 * Vérifie si l'utilisateur est connecté
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Vérifie si l'utilisateur est administrateur
 */
function is_admin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Vérifie si l'utilisateur est enseignant
 */
function is_teacher() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'teacher';
}

/**
 * Vérifie si l'utilisateur est apprenant
 */
function is_student() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'student';
}

/**
 * Redirige vers une URL
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Affiche un message flash
 */
function set_flash_message($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Récupère et supprime le message flash
 */
function get_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

/**
 * Formate la date en français
 */
function format_date_fr($date) {
    $timestamp = strtotime($date);
    $months = [
        1 => 'janvier', 2 => 'février', 3 => 'mars', 4 => 'avril',
        5 => 'mai', 6 => 'juin', 7 => 'juillet', 8 => 'août',
        9 => 'septembre', 10 => 'octobre', 11 => 'novembre', 12 => 'décembre'
    ];
    
    $day = date('j', $timestamp);
    $month = $months[date('n', $timestamp)];
    $year = date('Y', $timestamp);
    
    return "$day $month $year";
}

/**
 * Formate la taille d'un fichier
 */
function format_file_size($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}

/**
 * Génère un nom de fichier unique
 */
function generate_unique_filename($original_name, $extension) {
    $timestamp = time();
    $random = bin2hex(random_bytes(8));
    return $timestamp . '_' . $random . '.' . $extension;
}

/**
 * Vérifie l'extension d'un fichier
 */
function is_allowed_file_type($filename, $allowed_types = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'mp4', 'avi', 'mov']) {
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($extension, $allowed_types);
}

/**
 * Nettoie le nom d'un fichier
 */
function clean_filename($filename) {
    // Supprime les caractères spéciaux
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '', $filename);
    // Remplace les espaces par des underscores
    $filename = str_replace(' ', '_', $filename);
    return $filename;
}

/**
 * Pagination simple
 */
function paginate($total_items, $items_per_page, $current_page) {
    $total_pages = ceil($total_items / $items_per_page);
    $current_page = max(1, min($current_page, $total_pages));
    
    return [
        'current_page' => $current_page,
        'total_pages' => $total_pages,
        'items_per_page' => $items_per_page,
        'offset' => ($current_page - 1) * $items_per_page,
        'has_previous' => $current_page > 1,
        'has_next' => $current_page < $total_pages,
        'previous_page' => $current_page - 1,
        'next_page' => $current_page + 1
    ];
}

/**
 * Recherche dans le texte avec mise en surbrillance
 */
function highlight_search_term($text, $search_term) {
    if (empty($search_term)) {
        return $text;
    }
    
    $highlighted = preg_replace(
        '/(' . preg_quote($search_term, '/') . ')/i',
        '<mark>$1</mark>',
        $text
    );
    
    return $highlighted;
}

/**
 * Valide une adresse email
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Valide un mot de passe (minimum 8 caractères, au moins une lettre et un chiffre)
 */
function validate_password($password) {
    return strlen($password) >= 8 && 
           preg_match('/[A-Za-z]/', $password) && 
           preg_match('/[0-9]/', $password);
}

/**
 * Hash un mot de passe
 */
function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Vérifie un mot de passe
 */
function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Génère un token de réinitialisation
 */
function generate_reset_token() {
    return bin2hex(random_bytes(32));
}

/**
 * Log une action utilisateur
 */
function log_user_action($user_id, $action, $details = '') {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO user_logs (user_id, action, details, ip_address, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $user_id,
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
        
        return true;
    } catch (PDOException $e) {
        error_log("Erreur lors de l'enregistrement du log: " . $e->getMessage());
        return false;
    }
}

/**
 * Vérifie si un utilisateur a accès à une ressource
 */
function can_access_resource($user_id, $resource_id) {
    global $pdo;
    
    try {
        // Vérifie si l'utilisateur est admin
        if (is_admin()) {
            return true;
        }
        
        // Vérifie si la ressource est publique
        $stmt = $pdo->prepare("SELECT is_public FROM resources WHERE id = ?");
        $stmt->execute([$resource_id]);
        $resource = $stmt->fetch();
        
        if ($resource && $resource['is_public']) {
            return true;
        }
        
        // Vérifie si l'utilisateur a accès spécifique
        $stmt = $pdo->prepare("
            SELECT 1 FROM resource_access 
            WHERE user_id = ? AND resource_id = ? AND expires_at > NOW()
        ");
        $stmt->execute([$user_id, $resource_id]);
        
        return $stmt->fetch() !== false;
        
    } catch (PDOException $e) {
        error_log("Erreur lors de la vérification d'accès: " . $e->getMessage());
        return false;
    }
}
?>
