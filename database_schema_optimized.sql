-- ESTRUCTURA DE BASE DE DATOS OPTIMIZADA PARA SPHORIA
-- Incluye todos los índices necesarios para máximo rendimiento

-- ================================
-- TABLA: users
-- ================================
CREATE TABLE IF NOT EXISTS `users` (
  `id` varchar(36) NOT NULL,
  `username` varchar(50) NOT NULL,
  `wallet_address` varchar(128) NOT NULL,
  `pin_hash` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `avatar` varchar(500) DEFAULT NULL,
  `bio` text,
  `links_json` text,
  `role` enum('user','admin') DEFAULT 'user',
  `membership` enum('free','gold','diamond','platinum') DEFAULT 'free',
  `membership_ends_at` timestamp NULL DEFAULT NULL,
  `creator` tinyint(1) DEFAULT 0,
  `verified` tinyint(1) DEFAULT 0,
  `strikes_count` int DEFAULT 0,
  `last_post_at` timestamp NULL DEFAULT NULL,
  `last_msg_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_username` (`username`),
  UNIQUE KEY `idx_wallet_address` (`wallet_address`),
  KEY `idx_email` (`email`),
  KEY `idx_role` (`role`),
  KEY `idx_membership` (`membership`),
  KEY `idx_creator` (`creator`),
  KEY `idx_verified` (`verified`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_last_post_at` (`last_post_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================
-- TABLA: communities
-- ================================
CREATE TABLE IF NOT EXISTS `communities` (
  `id` int NOT NULL AUTO_INCREMENT,
  `owner_id` varchar(36) NOT NULL,
  `title_es` varchar(100) NOT NULL,
  `title_en` varchar(100) DEFAULT NULL,
  `desc_es` text,
  `desc_en` text,
  `category` enum('ETH','SOL','MATIC','XRP','DOT','BTC','OTRO') NOT NULL,
  `slug` varchar(120) NOT NULL,
  `image` varchar(500) DEFAULT NULL,
  `is_promoted` tinyint(1) DEFAULT 0,
  `promoted_until` timestamp NULL DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_slug` (`slug`),
  KEY `idx_owner_id` (`owner_id`),
  KEY `idx_category` (`category`),
  KEY `idx_is_promoted` (`is_promoted`),
  KEY `idx_promoted_until` (`promoted_until`),
  KEY `idx_created_at` (`created_at`),
  
  FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================
-- TABLA: posts
-- ================================
CREATE TABLE IF NOT EXISTS `posts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `community_id` int DEFAULT NULL,
  `user_id` varchar(36) NOT NULL,
  `title` varchar(200) NOT NULL,
  `body` text,
  `images_json` text,
  `hashtags_json` text,
  `views` int DEFAULT 0,
  `likes` int DEFAULT 0,
  `dislikes` int DEFAULT 0,
  `is_promoted` tinyint(1) DEFAULT 0,
  `promoted_until` timestamp NULL DEFAULT NULL,
  `status` enum('active','removed','pending') DEFAULT 'active',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_community_id` (`community_id`),
  KEY `idx_status` (`status`),
  KEY `idx_is_promoted` (`is_promoted`),
  KEY `idx_promoted_until` (`promoted_until`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_likes` (`likes`),
  KEY `idx_views` (`views`),
  KEY `idx_user_status_created` (`user_id`, `status`, `created_at`),
  KEY `idx_community_status_created` (`community_id`, `status`, `created_at`),
  
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`community_id`) REFERENCES `communities` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================
-- TABLA: polls
-- ================================
CREATE TABLE IF NOT EXISTS `polls` (
  `id` int NOT NULL AUTO_INCREMENT,
  `creator_id` varchar(36) NOT NULL,
  `community_id` int DEFAULT NULL,
  `question` varchar(500) NOT NULL,
  `opt_a` varchar(200) NOT NULL,
  `opt_b` varchar(200) NOT NULL,
  `type` enum('free','paid') DEFAULT 'free',
  `entry_cost` decimal(10,6) DEFAULT 0.000000,
  `entry_window_ends_at` timestamp NOT NULL,
  `result_due_at` timestamp NOT NULL,
  `winner` enum('A','B') DEFAULT NULL,
  `status` enum('open','closed','cancelled') DEFAULT 'open',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  KEY `idx_creator_id` (`creator_id`),
  KEY `idx_community_id` (`community_id`),
  KEY `idx_type` (`type`),
  KEY `idx_status` (`status`),
  KEY `idx_entry_window_ends_at` (`entry_window_ends_at`),
  KEY `idx_result_due_at` (`result_due_at`),
  KEY `idx_created_at` (`created_at`),
  
  FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`community_id`) REFERENCES `communities` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================
-- TABLA: messages_threads
-- ================================
CREATE TABLE IF NOT EXISTS `messages_threads` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_a` varchar(36) NOT NULL,
  `user_b` varchar(36) NOT NULL,
  `last_msg_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_users` (`user_a`, `user_b`),
  KEY `idx_user_a` (`user_a`),
  KEY `idx_user_b` (`user_b`),
  KEY `idx_last_msg_at` (`last_msg_at`),
  
  FOREIGN KEY (`user_a`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_b`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================
-- TABLA: messages
-- ================================
CREATE TABLE IF NOT EXISTS `messages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `thread_id` int NOT NULL,
  `sender_id` varchar(36) NOT NULL,
  `body` text NOT NULL,
  `is_instant` tinyint(1) DEFAULT 0,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  KEY `idx_thread_id` (`thread_id`),
  KEY `idx_sender_id` (`sender_id`),
  KEY `idx_is_instant` (`is_instant`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_thread_created` (`thread_id`, `created_at`),
  
  FOREIGN KEY (`thread_id`) REFERENCES `messages_threads` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================
-- TABLA: post_reactions
-- ================================
CREATE TABLE IF NOT EXISTS `post_reactions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `post_id` int NOT NULL,
  `user_id` varchar(36) NOT NULL,
  `type` enum('like','dislike') NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_post_user` (`post_id`, `user_id`),
  KEY `idx_post_id` (`post_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_type` (`type`),
  
  FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================
-- TABLA: follows
-- ================================
CREATE TABLE IF NOT EXISTS `follows` (
  `id` int NOT NULL AUTO_INCREMENT,
  `follower_id` varchar(36) NOT NULL,
  `followed_id` varchar(36) NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_follower_followed` (`follower_id`, `followed_id`),
  KEY `idx_follower_id` (`follower_id`),
  KEY `idx_followed_id` (`followed_id`),
  
  FOREIGN KEY (`follower_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`followed_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================
-- TABLA: community_admins
-- ================================
CREATE TABLE IF NOT EXISTS `community_admins` (
  `id` int NOT NULL AUTO_INCREMENT,
  `community_id` int NOT NULL,
  `user_id` varchar(36) NOT NULL,
  `role` enum('owner','moderator') NOT NULL,
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_community_user` (`community_id`, `user_id`),
  KEY `idx_community_id` (`community_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_role` (`role`),
  
  FOREIGN KEY (`community_id`) REFERENCES `communities` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================
-- ÍNDICES ADICIONALES PARA OPTIMIZACIÓN
-- ================================

-- Índices compuestos para consultas frecuentes
ALTER TABLE posts ADD KEY `idx_status_promoted_created` (`status`, `is_promoted`, `created_at`);
ALTER TABLE posts ADD KEY `idx_community_status_promoted` (`community_id`, `status`, `is_promoted`);

-- Índices para búsquedas de texto
ALTER TABLE posts ADD FULLTEXT KEY `idx_title_body` (`title`, `body`);
ALTER TABLE communities ADD FULLTEXT KEY `idx_title_desc` (`title_es`, `desc_es`);

-- Índices para ordenamientos frecuentes
ALTER TABLE users ADD KEY `idx_membership_created` (`membership`, `created_at`);
ALTER TABLE polls ADD KEY `idx_status_created` (`status`, `created_at`);

-- ================================
-- CONFIGURACIONES DE RENDIMIENTO
-- ================================

-- Configurar el motor de almacenamiento
SET default_storage_engine = InnoDB;

-- Configurar charset por defecto
SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;
SET collation_connection = utf8mb4_unicode_ci;
