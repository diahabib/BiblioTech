-- ===== BIBLIOTECH - SCRIPT DE CRÉATION DE LA BASE DE DONNÉES =====
-- Base de données pour la plateforme de gestion de bibliothèque numérique

-- Création de la base de données
CREATE DATABASE IF NOT EXISTS `bibliotech` 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `bibliotech`;

-- ===== TABLE DES UTILISATEURS =====
CREATE TABLE `users` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `first_name` VARCHAR(100) NOT NULL,
    `last_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'teacher', 'student') NOT NULL DEFAULT 'student',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `email_verified_at` TIMESTAMP NULL,
    `remember_token` VARCHAR(100) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_email` (`email`),
    INDEX `idx_role` (`role`),
    INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== TABLE DES FILIÈRES =====
CREATE TABLE `filieres` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL UNIQUE,
    `description` TEXT NULL,
    `color` VARCHAR(7) DEFAULT '#2563eb',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_slug` (`slug`),
    INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== TABLE DES RESSOURCES =====
CREATE TABLE `resources` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT NULL,
    `filiere` ENUM('fibre', 'web', 'design') NOT NULL,
    `type` ENUM('pdf', 'doc', 'docx', 'ppt', 'pptx', 'mp4', 'avi', 'mov', 'link') NOT NULL,
    `file_path` VARCHAR(500) NULL,
    `file_size` BIGINT UNSIGNED NULL,
    `file_name` VARCHAR(255) NULL,
    `external_url` VARCHAR(500) NULL,
    `author_id` INT(11) UNSIGNED NULL,
    `is_public` TINYINT(1) NOT NULL DEFAULT 1,
    `download_count` INT(11) UNSIGNED DEFAULT 0,
    `view_count` INT(11) UNSIGNED DEFAULT 0,
    `tags` JSON NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_filiere` (`filiere`),
    INDEX `idx_type` (`type`),
    INDEX `idx_public` (`is_public`),
    INDEX `idx_author` (`author_id`),
    INDEX `idx_created` (`created_at`),
    FOREIGN KEY (`author_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== TABLE DES FAVORIS =====
CREATE TABLE `favorites` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NOT NULL,
    `resource_id` INT(11) UNSIGNED NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_user_resource` (`user_id`, `resource_id`),
    INDEX `idx_user` (`user_id`),
    INDEX `idx_resource` (`resource_id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`resource_id`) REFERENCES `resources`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== TABLE DES VUES DE RESSOURCES =====
CREATE TABLE `resource_views` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NULL,
    `resource_id` INT(11) UNSIGNED NOT NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` TEXT NULL,
    `viewed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_user` (`user_id`),
    INDEX `idx_resource` (`resource_id`),
    INDEX `idx_viewed` (`viewed_at`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`resource_id`) REFERENCES `resources`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== TABLE DES TÉLÉCHARGEMENTS =====
CREATE TABLE `resource_downloads` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NULL,
    `resource_id` INT(11) UNSIGNED NOT NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` TEXT NULL,
    `downloaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_user` (`user_id`),
    INDEX `idx_resource` (`resource_id`),
    INDEX `idx_downloaded` (`downloaded_at`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`resource_id`) REFERENCES `resources`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== TABLE DES ACCÈS AUX RESSOURCES =====
CREATE TABLE `resource_access` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NOT NULL,
    `resource_id` INT(11) UNSIGNED NOT NULL,
    `granted_by` INT(11) UNSIGNED NULL,
    `expires_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_user_resource_access` (`user_id`, `resource_id`),
    INDEX `idx_user` (`user_id`),
    INDEX `idx_resource` (`resource_id`),
    INDEX `idx_expires` (`expires_at`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`resource_id`) REFERENCES `resources`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`granted_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== TABLE DES LOGS UTILISATEURS =====
CREATE TABLE `user_logs` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NULL,
    `action` VARCHAR(100) NOT NULL,
    `details` TEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_user` (`user_id`),
    INDEX `idx_action` (`action`),
    INDEX `idx_created` (`created_at`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== TABLE DES CATÉGORIES =====
CREATE TABLE `categories` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL UNIQUE,
    `description` TEXT NULL,
    `filiere` ENUM('fibre', 'web', 'design') NOT NULL,
    `parent_id` INT(11) UNSIGNED NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_slug` (`slug`),
    INDEX `idx_filiere` (`filiere`),
    INDEX `idx_parent` (`parent_id`),
    INDEX `idx_active` (`is_active`),
    FOREIGN KEY (`parent_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== TABLE DE LIAISON RESSOURCES-CATÉGORIES =====
CREATE TABLE `resource_categories` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `resource_id` INT(11) UNSIGNED NOT NULL,
    `category_id` INT(11) UNSIGNED NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_resource_category` (`resource_id`, `category_id`),
    INDEX `idx_resource` (`resource_id`),
    INDEX `idx_category` (`category_id`),
    FOREIGN KEY (`resource_id`) REFERENCES `resources`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== TABLE DES COMMENTAIRES =====
CREATE TABLE `comments` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NOT NULL,
    `resource_id` INT(11) UNSIGNED NOT NULL,
    `parent_id` INT(11) UNSIGNED NULL,
    `content` TEXT NOT NULL,
    `is_approved` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_user` (`user_id`),
    INDEX `idx_resource` (`resource_id`),
    INDEX `idx_parent` (`parent_id`),
    INDEX `idx_approved` (`is_approved`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`resource_id`) REFERENCES `resources`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`parent_id`) REFERENCES `comments`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== TABLE DES NOTIFICATIONS =====
CREATE TABLE `notifications` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NOT NULL,
    `type` VARCHAR(50) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `data` JSON NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `read_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_user` (`user_id`),
    INDEX `idx_type` (`type`),
    INDEX `idx_read` (`is_read`),
    INDEX `idx_created` (`created_at`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== TABLE DES PARAMÈTRES =====
CREATE TABLE `settings` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `key` VARCHAR(100) NOT NULL UNIQUE,
    `value` TEXT NULL,
    `type` ENUM('string', 'integer', 'boolean', 'json') NOT NULL DEFAULT 'string',
    `description` TEXT NULL,
    `is_public` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_key` (`key`),
    INDEX `idx_public` (`is_public`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== INSERTION DES DONNÉES INITIALES =====

-- Insertion des filières
INSERT INTO `filieres` (`name`, `slug`, `description`, `color`) VALUES
('Fibre Optique', 'fibre', 'Ressources spécialisées en télécommunications, réseaux et technologies optiques', '#3b82f6'),
('Développement Web', 'web', 'Formation complète en programmation web, frontend et backend', '#10b981'),
('Design', 'design', 'Créativité numérique, UX/UI, graphisme et design d\'interface', '#f59e0b');

-- Insertion des catégories principales
INSERT INTO `categories` (`name`, `slug`, `description`, `filiere`) VALUES
-- Fibre Optique
('Réseaux', 'reseaux', 'Cours et ressources sur les réseaux de télécommunications', 'fibre'),
('Technologies optiques', 'technologies-optiques', 'Ressources sur les technologies de fibre optique', 'fibre'),
('Installation', 'installation', 'Guides d\'installation et de maintenance', 'fibre'),

-- Développement Web
('Frontend', 'frontend', 'HTML, CSS, JavaScript et frameworks frontend', 'web'),
('Backend', 'backend', 'PHP, bases de données, architecture web', 'web'),
('Frameworks', 'frameworks', 'React, Vue.js, Laravel, etc.', 'web'),

-- Design
('UX/UI', 'ux-ui', 'Expérience utilisateur et interface utilisateur', 'design'),
('Graphisme', 'graphisme', 'Design graphique et création visuelle', 'design'),
('Prototypage', 'prototypage', 'Outils et techniques de prototypage', 'design');

-- Insertion des paramètres par défaut
INSERT INTO `settings` (`key`, `value`, `type`, `description`, `is_public`) VALUES
('site_name', 'BiblioTech', 'string', 'Nom du site', 1),
('site_description', 'Plateforme de gestion de bibliothèque numérique', 'string', 'Description du site', 1),
('max_file_size', '10485760', 'integer', 'Taille maximale des fichiers (en bytes)', 0),
('allowed_file_types', '["pdf","doc","docx","ppt","pptx","mp4","avi","mov"]', 'json', 'Types de fichiers autorisés', 0),
('default_user_role', 'student', 'string', 'Rôle par défaut des nouveaux utilisateurs', 0),
('maintenance_mode', '0', 'boolean', 'Mode maintenance', 0),
('contact_email', 'contact@bibliotech.com', 'string', 'Email de contact', 1),
('max_resources_per_user', '100', 'integer', 'Nombre maximum de ressources par utilisateur', 0);

-- Insertion d'un utilisateur administrateur par défaut
-- Mot de passe: admin123 (hashé avec password_hash)
INSERT INTO `users` (`first_name`, `last_name`, `email`, `password`, `role`, `is_active`) VALUES
('Admin', 'BiblioTech', 'admin@bibliotech.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1);

-- Insertion de quelques ressources d'exemple
INSERT INTO `resources` (`title`, `description`, `filiere`, `type`, `is_public`, `author_id`) VALUES
('Introduction aux réseaux de télécommunications', 'Cours de base sur les réseaux de télécommunications modernes', 'fibre', 'pdf', 1, 1),
('HTML5 et CSS3 pour débutants', 'Formation complète sur le développement frontend', 'web', 'pdf', 1, 1),
('Principes de design UX/UI', 'Guide des bonnes pratiques en design d\'interface', 'design', 'pdf', 1, 1),
('Architecture des réseaux optiques', 'Cours avancé sur la conception de réseaux optiques', 'fibre', 'pdf', 1, 1),
('JavaScript moderne ES6+', 'Formation sur les nouvelles fonctionnalités JavaScript', 'web', 'pdf', 1, 1),
('Design thinking et innovation', 'Méthodologie de design thinking appliquée', 'design', 'pdf', 1, 1);

-- ===== CRÉATION DES TRIGGERS =====

-- Trigger pour mettre à jour le compteur de vues
DELIMITER //
CREATE TRIGGER `update_resource_view_count` 
AFTER INSERT ON `resource_views`
FOR EACH ROW
BEGIN
    UPDATE `resources` 
    SET `view_count` = `view_count` + 1 
    WHERE `id` = NEW.resource_id;
END//

-- Trigger pour mettre à jour le compteur de téléchargements
CREATE TRIGGER `update_resource_download_count` 
AFTER INSERT ON `resource_downloads`
FOR EACH ROW
BEGIN
    UPDATE `resources` 
    SET `download_count` = `download_count` + 1 
    WHERE `id` = NEW.resource_id;
END//

DELIMITER ;

-- ===== CRÉATION DES VUES =====

-- Vue des ressources avec informations complètes
CREATE VIEW `v_resources_complete` AS
SELECT 
    r.*,
    u.first_name as author_first_name,
    u.last_name as author_last_name,
    CONCAT(u.first_name, ' ', u.last_name) as author_full_name,
    f.name as filiere_name,
    f.color as filiere_color,
    COUNT(DISTINCT fav.id) as favorites_count,
    COUNT(DISTINCT rv.id) as views_count,
    COUNT(DISTINCT rd.id) as downloads_count
FROM `resources` r
LEFT JOIN `users` u ON r.author_id = u.id
LEFT JOIN `filieres` f ON r.filiere = f.slug
LEFT JOIN `favorites` fav ON r.id = fav.resource_id
LEFT JOIN `resource_views` rv ON r.id = rv.resource_id
LEFT JOIN `resource_downloads` rd ON r.id = rd.resource_id
GROUP BY r.id;

-- Vue des statistiques utilisateur
CREATE VIEW `v_user_stats` AS
SELECT 
    u.id,
    u.first_name,
    u.last_name,
    u.email,
    u.role,
    u.created_at,
    COUNT(DISTINCT f.id) as favorites_count,
    COUNT(DISTINCT rv.id) as views_count,
    COUNT(DISTINCT rd.id) as downloads_count,
    COUNT(DISTINCT r.id) as resources_uploaded
FROM `users` u
LEFT JOIN `favorites` f ON u.id = f.user_id
LEFT JOIN `resource_views` rv ON u.id = rv.user_id
LEFT JOIN `resource_downloads` rd ON u.id = rd.user_id
LEFT JOIN `resources` r ON u.id = r.author_id
GROUP BY u.id;

-- ===== CRÉATION DES INDEX SUPPLÉMENTAIRES =====

-- Index pour améliorer les performances de recherche
CREATE FULLTEXT INDEX `idx_resources_search` ON `resources` (`title`, `description`);
CREATE INDEX `idx_resources_filiere_type` ON `resources` (`filiere`, `type`);
CREATE INDEX `idx_users_name` ON `users` (`first_name`, `last_name`);
CREATE INDEX `idx_logs_user_action` ON `user_logs` (`user_id`, `action`);

-- ===== COMMENTAIRES SUR LES TABLES =====

ALTER TABLE `users` COMMENT = 'Table des utilisateurs de la plateforme';
ALTER TABLE `filieres` COMMENT = 'Table des filières de formation';
ALTER TABLE `resources` COMMENT = 'Table des ressources pédagogiques';
ALTER TABLE `favorites` COMMENT = 'Table des ressources favorites des utilisateurs';
ALTER TABLE `resource_views` COMMENT = 'Table des vues de ressources';
ALTER TABLE `resource_downloads` COMMENT = 'Table des téléchargements de ressources';
ALTER TABLE `resource_access` COMMENT = 'Table des accès spéciaux aux ressources';
ALTER TABLE `user_logs` COMMENT = 'Table des logs d\'actions utilisateurs';
ALTER TABLE `categories` COMMENT = 'Table des catégories de ressources';
ALTER TABLE `resource_categories` COMMENT = 'Table de liaison ressources-catégories';
ALTER TABLE `comments` COMMENT = 'Table des commentaires sur les ressources';
ALTER TABLE `notifications` COMMENT = 'Table des notifications utilisateurs';
ALTER TABLE `settings` COMMENT = 'Table des paramètres de la plateforme';

-- ===== FIN DU SCRIPT =====
