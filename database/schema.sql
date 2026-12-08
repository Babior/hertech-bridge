-- HerTech Bridge v1.0, master guide sections 08–10.
-- Select a fresh, empty database before importing. No destructive reset.
SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(254) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `birth_date` DATE NULL DEFAULT NULL,
    `account_type` ENUM('adult','youth') NOT NULL DEFAULT 'adult',
    `role` ENUM('member','moderator','admin','super_admin') NOT NULL DEFAULT 'member',
    `status` ENUM('active','suspended') NOT NULL DEFAULT 'active',
    `headline` VARCHAR(120) NOT NULL DEFAULT '',
    `bio` TEXT NULL DEFAULT NULL,
    `skills` VARCHAR(255) NOT NULL DEFAULT '',
    `affiliation` VARCHAR(120) NOT NULL DEFAULT '',
    `location` VARCHAR(100) NOT NULL DEFAULT '',
    `terms_accepted_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `organizations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `owner_user_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `type` ENUM('school','university','ngo','club','company','community') NOT NULL,
    `description` TEXT NOT NULL,
    `location` VARCHAR(100) NOT NULL,
    `status` ENUM('pending','verified','rejected','suspended') NOT NULL DEFAULT 'pending',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX (owner_user_id),
    INDEX (status),
    FOREIGN KEY (owner_user_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `follows` (
    `follower_id` INT UNSIGNED NOT NULL,
    `followed_id` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (follower_id, followed_id),
    INDEX (followed_id),
    CHECK (follower_id <> followed_id),
    FOREIGN KEY (follower_id) REFERENCES users (id) ON DELETE RESTRICT,
    FOREIGN KEY (followed_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `organization_follows` (
    `user_id` INT UNSIGNED NOT NULL,
    `organization_id` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, organization_id),
    INDEX (organization_id),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT,
    FOREIGN KEY (organization_id) REFERENCES organizations (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blocks` (
    `blocker_id` INT UNSIGNED NOT NULL,
    `blocked_id` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (blocker_id, blocked_id),
    INDEX (blocked_id),
    CHECK (blocker_id <> blocked_id),
    FOREIGN KEY (blocker_id) REFERENCES users (id) ON DELETE RESTRICT,
    FOREIGN KEY (blocked_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `posts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `author_user_id` INT UNSIGNED NOT NULL,
    `organization_id` INT UNSIGNED NULL DEFAULT NULL,
    `body` TEXT NOT NULL,
    `image_key` VARCHAR(80) NULL DEFAULT NULL,
    `audience` ENUM('adult','youth_safe') NOT NULL DEFAULT 'adult',
    `status` ENUM('pending','published','rejected','removed') NOT NULL DEFAULT 'published',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX (status, created_at, id),
    INDEX (author_user_id),
    INDEX (organization_id),
    FOREIGN KEY (author_user_id) REFERENCES users (id) ON DELETE RESTRICT,
    FOREIGN KEY (organization_id) REFERENCES organizations (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `comments` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `post_id` INT UNSIGNED NOT NULL,
    `author_user_id` INT UNSIGNED NOT NULL,
    `body` VARCHAR(1000) NOT NULL,
    `status` ENUM('published','removed') NOT NULL DEFAULT 'published',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (post_id, status, created_at),
    INDEX (author_user_id),
    FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE RESTRICT,
    FOREIGN KEY (author_user_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `post_likes` (
    `post_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (post_id, user_id),
    INDEX (user_id),
    FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `opportunities` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `organization_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(120) NOT NULL,
    `description` TEXT NOT NULL,
    `category` ENUM('stem','education','mentorship','community','other') NOT NULL,
    `location` VARCHAR(120) NOT NULL,
    `mode` ENUM('in_person','remote') NOT NULL,
    `starts_at` DATETIME NOT NULL,
    `ends_at` DATETIME NOT NULL,
    `capacity` SMALLINT UNSIGNED NOT NULL,
    `status` ENUM('draft','open','closed','completed','cancelled') NOT NULL DEFAULT 'draft',
    `child_facing` TINYINT(1) NOT NULL DEFAULT 0,
    `actual_participants` INT UNSIGNED NULL DEFAULT NULL,
    `actual_girls` INT UNSIGNED NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX (organization_id, status),
    INDEX (status, starts_at),
    CHECK (capacity BETWEEN 1 AND 100),
    CHECK (ends_at > starts_at),
    FOREIGN KEY (organization_id) REFERENCES organizations (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `applications` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `opportunity_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `status` ENUM('pending','accepted','rejected','withdrawn','attended','no_show') NOT NULL DEFAULT 'pending',
    `claimed_minutes` SMALLINT UNSIGNED NULL DEFAULT NULL,
    `verified_minutes` SMALLINT UNSIGNED NULL DEFAULT NULL,
    `hours_status` ENUM('none','submitted','verified','rejected') NOT NULL DEFAULT 'none',
    `verified_by` INT UNSIGNED NULL DEFAULT NULL,
    `verified_at` DATETIME NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE (opportunity_id, user_id),
    INDEX (opportunity_id, status),
    INDEX (user_id, hours_status),
    FOREIGN KEY (opportunity_id) REFERENCES opportunities (id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT,
    FOREIGN KEY (verified_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `survey_rounds` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `opportunity_id` INT UNSIGNED NOT NULL,
    `phase` ENUM('baseline','followup') NOT NULL,
    `code_hash` CHAR(64) NOT NULL,
    `opens_at` DATETIME NOT NULL,
    `closes_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (opportunity_id, phase),
    UNIQUE (code_hash),
    CHECK (opens_at < closes_at),
    FOREIGN KEY (opportunity_id) REFERENCES opportunities (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `survey_responses` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `survey_round_id` INT UNSIGNED NOT NULL,
    `q1` TINYINT UNSIGNED NOT NULL,
    `q2` TINYINT UNSIGNED NOT NULL,
    `q3` TINYINT UNSIGNED NOT NULL,
    `q4` TINYINT UNSIGNED NOT NULL,
    `q5` TINYINT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (survey_round_id),
    CHECK (q1 BETWEEN 1 AND 5),
    CHECK (q2 BETWEEN 1 AND 5),
    CHECK (q3 BETWEEN 1 AND 5),
    CHECK (q4 BETWEEN 1 AND 5),
    CHECK (q5 BETWEEN 1 AND 5),
    FOREIGN KEY (survey_round_id) REFERENCES survey_rounds (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reports` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `reporter_user_id` INT UNSIGNED NOT NULL,
    `target_type` ENUM('post','comment','user') NOT NULL,
    `target_id` INT UNSIGNED NOT NULL,
    `reason` ENUM('harassment','unsafe_contact','privacy','spam','other') NOT NULL,
    `details` VARCHAR(500) NOT NULL DEFAULT '',
    `status` ENUM('open','escalated','dismissed','resolved') NOT NULL DEFAULT 'open',
    `resolved_by` INT UNSIGNED NULL DEFAULT NULL,
    `resolved_at` DATETIME NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX (status, created_at),
    INDEX (target_type, target_id),
    UNIQUE (reporter_user_id, target_type, target_id),
    FOREIGN KEY (reporter_user_id) REFERENCES users (id) ON DELETE RESTRICT,
    FOREIGN KEY (resolved_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `audit_logs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `actor_user_id` INT UNSIGNED NOT NULL,
    `action` VARCHAR(50) NOT NULL,
    `target_type` VARCHAR(30) NOT NULL,
    `target_id` INT UNSIGNED NOT NULL,
    `details` VARCHAR(500) NOT NULL DEFAULT '',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (actor_user_id, created_at),
    INDEX (target_type, target_id),
    FOREIGN KEY (actor_user_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
