-- =====================================================
-- SPHORIA - COMANDOS SQL PARA BASE DE DATOS
-- =====================================================
-- Este archivo contiene todos los comandos SQL necesarios
-- para configurar la base de datos de Sphoria correctamente.
-- 
-- INSTRUCCIONES:
-- 1. Abre tu panel de hosting (cPanel, Plesk, etc.)
-- 2. Ve a phpMyAdmin o la sección de Bases de Datos
-- 3. Selecciona tu base de datos: u910345901_sphoria
-- 4. Ve a la pestaña "SQL" o "Importar"
-- 5. Copia y pega TODO el contenido de este archivo
-- 6. Ejecuta el SQL
-- 7. ¡Listo! Tu base de datos estará configurada
-- =====================================================

-- Eliminar tablas existentes si existen (CUIDADO: Esto borrará datos existentes)
DROP TABLE IF EXISTS `analytics`;
DROP TABLE IF EXISTS `blockchain_transactions`;
DROP TABLE IF EXISTS `promotions`;
DROP TABLE IF EXISTS `memberships`;
DROP TABLE IF EXISTS `follows`;
DROP TABLE IF EXISTS `reports`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `user_tokens`;
DROP TABLE IF EXISTS `poll_distributions`;
DROP TABLE IF EXISTS `poll_votes`;
DROP TABLE IF EXISTS `polls`;
DROP TABLE IF EXISTS `post_reactions`;
DROP TABLE IF EXISTS `posts`;
DROP TABLE IF EXISTS `community_members`;
DROP TABLE IF EXISTS `communities`;
DROP TABLE IF EXISTS `users`;

-- =====================================================
-- TABLA DE USUARIOS (MEJORADA)
-- =====================================================
CREATE TABLE `users` (
  `id` varchar(32) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `wallet_address` varchar(42) DEFAULT NULL,
  `pin_hash` varchar(255) NOT NULL,
  `avatar` varchar(500) DEFAULT NULL,
  `cover_image` varchar(500) DEFAULT NULL,
  `bio` text,
  `location` varchar(100) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `twitter` varchar(50) DEFAULT NULL,
  `membership` enum('free','gold','diamond','platinum') DEFAULT 'free',
  `verified` tinyint(1) DEFAULT 0,
  `status` enum('active','suspended','banned') DEFAULT 'active',
  `last_seen` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_users_username` (`username`),
  UNIQUE KEY `idx_users_email` (`email`),
  UNIQUE KEY `idx_users_wallet_address` (`wallet_address`),
  KEY `idx_users_membership` (`membership`),
  KEY `idx_users_status` (`status`),
  KEY `idx_users_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA DE COMUNIDADES (MEJORADA)
-- =====================================================
CREATE TABLE `communities` (
  `id` varchar(32) NOT NULL,
  `title` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text,
  `image` varchar(500) DEFAULT NULL,
  `cover_image` varchar(500) DEFAULT NULL,
  `category` varchar(50) DEFAULT NULL,
  `membership_required` tinyint(1) DEFAULT 0,
  `membership_type` enum('free','gold','diamond','platinum') DEFAULT 'free',
  `rules` text,
  `status` enum('active','suspended','private') DEFAULT 'active',
  `created_by` varchar(32) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_communities_slug` (`slug`),
  KEY `idx_communities_status` (`status`),
  KEY `idx_communities_category` (`category`),
  KEY `idx_communities_created_by` (`created_by`),
  KEY `idx_communities_created_at` (`created_at`),
  FULLTEXT KEY `ft_communities_title_description` (`title`,`description`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA DE MIEMBROS DE COMUNIDADES
-- =====================================================
CREATE TABLE `community_members` (
  `id` varchar(32) NOT NULL,
  `community_id` varchar(32) NOT NULL,
  `user_id` varchar(32) NOT NULL,
  `role` enum('member','moderator','admin') DEFAULT 'member',
  `joined_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_community_members_unique` (`community_id`,`user_id`),
  KEY `idx_community_members_user_id` (`user_id`),
  KEY `idx_community_members_role` (`role`),
  KEY `idx_community_members_joined_at` (`joined_at`),
  FOREIGN KEY (`community_id`) REFERENCES `communities`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA DE POSTS (MEJORADA CON PROMOCIÓN)
-- =====================================================
CREATE TABLE `posts` (
  `id` varchar(32) NOT NULL,
  `user_id` varchar(32) NOT NULL,
  `community_id` varchar(32) NOT NULL,
  `title` varchar(200) NOT NULL,
  `body` text NOT NULL,
  `images_json` json DEFAULT NULL,
  `hashtags_json` json DEFAULT NULL,
  `views` int(11) DEFAULT 0,
  `likes` int(11) DEFAULT 0,
  `dislikes` int(11) DEFAULT 0,
  `comments` int(11) DEFAULT 0,
  `shares` int(11) DEFAULT 0,
  `is_promoted` tinyint(1) DEFAULT 0,
  `promoted_until` timestamp NULL DEFAULT NULL,
  `promotion_type` enum('boost','featured') DEFAULT NULL,
  `promotion_budget` decimal(10,2) DEFAULT NULL,
  `promotion_tx` varchar(66) DEFAULT NULL,
  `status` enum('active','hidden','deleted') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_posts_user_id` (`user_id`),
  KEY `idx_posts_community_id` (`community_id`),
  KEY `idx_posts_status` (`status`),
  KEY `idx_posts_created_at` (`created_at`),
  KEY `idx_posts_promoted` (`is_promoted`,`promoted_until`),
  KEY `idx_posts_views` (`views`),
  KEY `idx_posts_likes` (`likes`),
  FULLTEXT KEY `ft_posts_title_body` (`title`,`body`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`community_id`) REFERENCES `communities`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA DE REACCIONES A POSTS
-- =====================================================
CREATE TABLE `post_reactions` (
  `id` varchar(32) NOT NULL,
  `post_id` varchar(32) NOT NULL,
  `user_id` varchar(32) NOT NULL,
  `type` enum('like','dislike','love','laugh','angry') DEFAULT 'like',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_post_reactions_unique` (`post_id`,`user_id`),
  KEY `idx_post_reactions_user_id` (`user_id`),
  KEY `idx_post_reactions_type` (`type`),
  KEY `idx_post_reactions_created_at` (`created_at`),
  FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA DE ENCUESTAS
-- =====================================================
CREATE TABLE `polls` (
  `id` varchar(32) NOT NULL,
  `post_id` varchar(32) NOT NULL,
  `question` varchar(500) NOT NULL,
  `option_a` varchar(200) NOT NULL,
  `option_b` varchar(200) NOT NULL,
  `type` enum('free','paid') DEFAULT 'free',
  `votes_a` int(11) DEFAULT 0,
  `votes_b` int(11) DEFAULT 0,
  `total_bets` decimal(10,2) DEFAULT 0.00,
  `ends_at` timestamp NULL DEFAULT NULL,
  `status` enum('active','ended','cancelled') DEFAULT 'active',
  `ended_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_polls_post_id` (`post_id`),
  KEY `idx_polls_type` (`type`),
  KEY `idx_polls_status` (`status`),
  KEY `idx_polls_ends_at` (`ends_at`),
  KEY `idx_polls_created_at` (`created_at`),
  FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA DE VOTOS EN ENCUESTAS
-- =====================================================
CREATE TABLE `poll_votes` (
  `id` varchar(32) NOT NULL,
  `poll_id` varchar(32) NOT NULL,
  `user_id` varchar(32) NOT NULL,
  `option` enum('A','B') NOT NULL,
  `bet_amount` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_poll_votes_unique` (`poll_id`,`user_id`),
  KEY `idx_poll_votes_user_id` (`user_id`),
  KEY `idx_poll_votes_option` (`option`),
  KEY `idx_poll_votes_created_at` (`created_at`),
  FOREIGN KEY (`poll_id`) REFERENCES `polls`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA DE DISTRIBUCIÓN DE RECOMPENSAS DE ENCUESTAS
-- =====================================================
CREATE TABLE `poll_distributions` (
  `id` varchar(32) NOT NULL,
  `poll_id` varchar(32) NOT NULL,
  `winning_option` enum('A','B') NOT NULL,
  `total_pool` decimal(10,2) NOT NULL,
  `winner_pool` decimal(10,2) NOT NULL,
  `loser_pool` decimal(10,2) NOT NULL,
  `distributions_json` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_poll_distributions_poll_id` (`poll_id`),
  KEY `idx_poll_distributions_created_at` (`created_at`),
  FOREIGN KEY (`poll_id`) REFERENCES `polls`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA DE SISTEMA DE TOKENS
-- =====================================================
CREATE TABLE `user_tokens` (
  `id` varchar(32) NOT NULL,
  `user_id` varchar(32) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `type` enum('reward','transfer_in','transfer_out','locked','poll_reward','poll_refund','welcome','activity') NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `reference_id` varchar(32) DEFAULT NULL,
  `status` enum('active','cancelled','expired') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_tokens_user_id` (`user_id`),
  KEY `idx_user_tokens_type` (`type`),
  KEY `idx_user_tokens_status` (`status`),
  KEY `idx_user_tokens_reference_id` (`reference_id`),
  KEY `idx_user_tokens_created_at` (`created_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA DE MENSAJES
-- =====================================================
CREATE TABLE `messages` (
  `id` varchar(32) NOT NULL,
  `sender_id` varchar(32) NOT NULL,
  `recipient_id` varchar(32) NOT NULL,
  `content` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_messages_sender_id` (`sender_id`),
  KEY `idx_messages_recipient_id` (`recipient_id`),
  KEY `idx_messages_is_read` (`is_read`),
  KEY `idx_messages_created_at` (`created_at`),
  FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`recipient_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA DE NOTIFICACIONES
-- =====================================================
CREATE TABLE `notifications` (
  `id` varchar(32) NOT NULL,
  `user_id` varchar(32) NOT NULL,
  `type` enum('like','comment','follow','poll_ended','reward','system') NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `data_json` json DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user_id` (`user_id`),
  KEY `idx_notifications_type` (`type`),
  KEY `idx_notifications_is_read` (`is_read`),
  KEY `idx_notifications_created_at` (`created_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA DE REPORTES
-- =====================================================
CREATE TABLE `reports` (
  `id` varchar(32) NOT NULL,
  `reporter_id` varchar(32) NOT NULL,
  `reported_type` enum('user','post','community','poll') NOT NULL,
  `reported_id` varchar(32) NOT NULL,
  `reason` enum('spam','harassment','inappropriate','fake','other') NOT NULL,
  `description` text,
  `status` enum('pending','reviewed','resolved','dismissed') DEFAULT 'pending',
  `moderator_id` varchar(32) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reports_reporter_id` (`reporter_id`),
  KEY `idx_reports_reported_type` (`reported_type`),
  KEY `idx_reports_reported_id` (`reported_id`),
  KEY `idx_reports_status` (`status`),
  KEY `idx_reports_created_at` (`created_at`),
  FOREIGN KEY (`reporter_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA DE SEGUIMIENTO DE USUARIOS
-- =====================================================
CREATE TABLE `follows` (
  `id` varchar(32) NOT NULL,
  `follower_id` varchar(32) NOT NULL,
  `following_id` varchar(32) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_follows_unique` (`follower_id`,`following_id`),
  KEY `idx_follows_following_id` (`following_id`),
  KEY `idx_follows_created_at` (`created_at`),
  FOREIGN KEY (`follower_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`following_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA DE MEMBRESÍAS
-- =====================================================
CREATE TABLE `memberships` (
  `id` varchar(32) NOT NULL,
  `user_id` varchar(32) NOT NULL,
  `plan` enum('free','gold','diamond','platinum') NOT NULL,
  `status` enum('active','cancelled','expired') DEFAULT 'active',
  `starts_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ends_at` timestamp NULL DEFAULT NULL,
  `payment_tx` varchar(66) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_memberships_user_id` (`user_id`),
  KEY `idx_memberships_plan` (`plan`),
  KEY `idx_memberships_status` (`status`),
  KEY `idx_memberships_ends_at` (`ends_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA DE PROMOCIONES
-- =====================================================
CREATE TABLE `promotions` (
  `id` varchar(32) NOT NULL,
  `user_id` varchar(32) NOT NULL,
  `target_type` enum('post','community') NOT NULL,
  `target_id` varchar(32) NOT NULL,
  `type` enum('boost','featured','sponsored') NOT NULL,
  `budget` decimal(10,2) NOT NULL,
  `duration_days` int(11) NOT NULL,
  `starts_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ends_at` timestamp NOT NULL,
  `payment_tx` varchar(66) NOT NULL,
  `status` enum('active','completed','cancelled') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_promotions_user_id` (`user_id`),
  KEY `idx_promotions_target` (`target_type`,`target_id`),
  KEY `idx_promotions_status` (`status`),
  KEY `idx_promotions_ends_at` (`ends_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA DE TRANSACCIONES BLOCKCHAIN
-- =====================================================
CREATE TABLE `blockchain_transactions` (
  `id` varchar(32) NOT NULL,
  `user_id` varchar(32) NOT NULL,
  `tx_hash` varchar(66) NOT NULL,
  `type` enum('promotion','membership','poll_bet','token_transfer') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `token` enum('MATIC','ETH','USDC') DEFAULT 'MATIC',
  `status` enum('pending','confirmed','failed') DEFAULT 'pending',
  `block_number` bigint(20) DEFAULT NULL,
  `gas_used` bigint(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_blockchain_tx_hash` (`tx_hash`),
  KEY `idx_blockchain_user_id` (`user_id`),
  KEY `idx_blockchain_type` (`type`),
  KEY `idx_blockchain_status` (`status`),
  KEY `idx_blockchain_created_at` (`created_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA DE ANALYTICS
-- =====================================================
CREATE TABLE `analytics` (
  `id` varchar(32) NOT NULL,
  `user_id` varchar(32) DEFAULT NULL,
  `event_type` varchar(50) NOT NULL,
  `event_data` json DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_analytics_user_id` (`user_id`),
  KEY `idx_analytics_event_type` (`event_type`),
  KEY `idx_analytics_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ÍNDICES ADICIONALES PARA OPTIMIZACIÓN
-- =====================================================
CREATE INDEX `idx_posts_community_created` ON `posts` (`community_id`, `created_at` DESC);
CREATE INDEX `idx_posts_promoted_created` ON `posts` (`is_promoted`, `created_at` DESC);
CREATE INDEX `idx_polls_active_ends` ON `polls` (`status`, `ends_at`);
CREATE INDEX `idx_user_tokens_user_created` ON `user_tokens` (`user_id`, `created_at` DESC);
CREATE INDEX `idx_messages_participants` ON `messages` (`sender_id`, `recipient_id`, `created_at` DESC);
CREATE INDEX `idx_notifications_user_unread` ON `notifications` (`user_id`, `is_read`, `created_at` DESC);

-- =====================================================
-- TRIGGERS PARA MANTENER CONTADORES ACTUALIZADOS
-- =====================================================
DELIMITER $$

CREATE TRIGGER `tr_posts_likes_update` 
AFTER INSERT ON `post_reactions` 
FOR EACH ROW 
BEGIN
    IF NEW.type = 'like' THEN
        UPDATE posts SET likes = likes + 1 WHERE id = NEW.post_id;
    ELSEIF NEW.type = 'dislike' THEN
        UPDATE posts SET dislikes = dislikes + 1 WHERE id = NEW.post_id;
    END IF;
END$$

CREATE TRIGGER `tr_posts_likes_delete` 
AFTER DELETE ON `post_reactions` 
FOR EACH ROW 
BEGIN
    IF OLD.type = 'like' THEN
        UPDATE posts SET likes = likes - 1 WHERE id = OLD.post_id;
    ELSEIF OLD.type = 'dislike' THEN
        UPDATE posts SET dislikes = dislikes - 1 WHERE id = OLD.post_id;
    END IF;
END$$

CREATE TRIGGER `tr_polls_votes_update` 
AFTER INSERT ON `poll_votes` 
FOR EACH ROW 
BEGIN
    IF NEW.option = 'A' THEN
        UPDATE polls SET votes_a = votes_a + 1, total_bets = total_bets + NEW.bet_amount WHERE id = NEW.poll_id;
    ELSE
        UPDATE polls SET votes_b = votes_b + 1, total_bets = total_bets + NEW.bet_amount WHERE id = NEW.poll_id;
    END IF;
END$$

DELIMITER ;

-- =====================================================
-- DATOS INICIALES
-- =====================================================

-- Usuario administrador
INSERT INTO `users` (`id`, `username`, `wallet_address`, `pin_hash`, `membership`, `verified`, `created_at`) VALUES
('admin', 'admin', '0x0000000000000000000000000000000000000000', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'platinum', 1, NOW());

-- Tokens iniciales para el administrador
INSERT INTO `user_tokens` (`id`, `user_id`, `amount`, `type`, `description`, `created_at`) VALUES
('admin_tokens', 'admin', 10000.00, 'welcome', 'Tokens iniciales del administrador', NOW());

-- Comunidad de ejemplo
INSERT INTO `communities` (`id`, `title`, `slug`, `description`, `category`, `created_by`, `created_at`) VALUES
('general', 'General', 'general', 'Discusiones generales de Sphoria', 'general', 'admin', NOW()),
('crypto', 'Crypto', 'crypto', 'Todo sobre criptomonedas y blockchain', 'crypto', 'admin', NOW()),
('tech', 'Tecnología', 'tech', 'Noticias y discusiones de tecnología', 'technology', 'admin', NOW());

-- Hacer al admin miembro de todas las comunidades
INSERT INTO `community_members` (`id`, `community_id`, `user_id`, `role`, `joined_at`) VALUES
('admin_general', 'general', 'admin', 'admin', NOW()),
('admin_crypto', 'crypto', 'admin', 'admin', NOW()),
('admin_tech', 'tech', 'admin', 'admin', NOW());

-- =====================================================
-- MENSAJE DE CONFIRMACIÓN
-- =====================================================
SELECT 'Base de datos de Sphoria configurada exitosamente!' as message;
SELECT 'Todas las tablas, índices y triggers han sido creados.' as status;
SELECT 'El sistema está listo para usar.' as ready;
