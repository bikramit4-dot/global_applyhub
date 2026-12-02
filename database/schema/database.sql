-- =====================================================================
--  APPLY HUB EDUCATIONAL NETWORK
--  Complete database schema + seed data
-- =====================================================================
--
-- HOW TO INSTALL (XAMPP / phpMyAdmin)
-- -----------------------------------
-- For local XAMPP, the commands below create and select the `applyhub`
-- database, so importing from phpMyAdmin's server-level Import page works.
--
-- For cPanel/shared hosting, remove the CREATE DATABASE and USE commands
-- below, create the database in cPanel, then select it before importing.
--
-- If you use phpMyAdmin's server-level SQL tab or import before selecting a
-- database, MySQL returns "#1046 - No database selected". Select the target
-- database first, or run `USE your_database_name;` in that database's SQL tab
-- before running this script. Replace the name with your actual database.
--
-- Shared-hosting MySQL users may not have permission to create databases,
-- which can cause "#1044 Access denied for user".
--
--  Requirements: MySQL 5.7+ / MariaDB 10.3+
--  Charset:      utf8mb4 / utf8mb4_unicode_ci
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `applyhub` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `applyhub`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- ---------------------------------------------------------------------
-- 1. ACCESS CONTROL
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `roles` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(80)  NOT NULL,
  `slug`        VARCHAR(60)  NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `is_system`   TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permissions` (
  `id`     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`   VARCHAR(100) NOT NULL,
  `slug`   VARCHAR(80)  NOT NULL,
  `module` VARCHAR(50)  NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_permissions_slug` (`slug`),
  KEY `idx_permissions_module` (`module`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_id`       INT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `idx_rp_permission` (`permission_id`),
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rp_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admin_users` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id`             INT UNSIGNED NOT NULL,
  `name`                VARCHAR(120) NOT NULL,
  `email`               VARCHAR(190) NOT NULL,
  `password_hash`       VARCHAR(255) NOT NULL,
  `phone`               VARCHAR(40)  DEFAULT NULL,
  `avatar`              VARCHAR(255) DEFAULT NULL,
  `is_active`           TINYINT(1)   NOT NULL DEFAULT 1,
  `must_change_password` TINYINT(1)  NOT NULL DEFAULT 0,
  `last_login_at`       DATETIME     DEFAULT NULL,
  `last_login_ip`       VARCHAR(45)  DEFAULT NULL,
  `remember_token_hash` CHAR(64)     DEFAULT NULL,
  `remember_expires_at` DATETIME     DEFAULT NULL,
  `password_changed_at` DATETIME     DEFAULT NULL,
  `deleted_at`          DATETIME     DEFAULT NULL,
  `created_at`          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_email` (`email`),
  KEY `idx_admin_role` (`role_id`),
  CONSTRAINT `fk_admin_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admin_password_resets` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id`   INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64)     NOT NULL,
  `expires_at` DATETIME     NOT NULL,
  `used_at`    DATETIME     DEFAULT NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reset_admin` (`admin_id`),
  KEY `idx_reset_token` (`token_hash`),
  CONSTRAINT `fk_reset_admin` FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admin_login_attempts` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email`        VARCHAR(190) NOT NULL,
  `ip_address`   VARCHAR(45)  NOT NULL,
  `successful`   TINYINT(1)   NOT NULL DEFAULT 0,
  `attempted_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_attempt_email` (`email`),
  KEY `idx_attempt_ip` (`ip_address`),
  KEY `idx_attempt_time` (`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admin_activity_logs` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id`     INT UNSIGNED DEFAULT NULL,
  `action`       VARCHAR(60)  NOT NULL,
  `subject_type` VARCHAR(60)  DEFAULT NULL,
  `subject_id`   INT UNSIGNED DEFAULT NULL,
  `description`  VARCHAR(255) DEFAULT NULL,
  `ip_address`   VARCHAR(45)  DEFAULT NULL,
  `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_log_admin` (`admin_id`),
  KEY `idx_log_action` (`action`),
  KEY `idx_log_time` (`created_at`),
  CONSTRAINT `fk_log_admin` FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. GLOBAL SETTINGS / MEDIA
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `website_settings` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key`   VARCHAR(80)  NOT NULL,
  `setting_value` LONGTEXT     DEFAULT NULL,
  `setting_group` VARCHAR(40)  NOT NULL DEFAULT 'general',
  `input_type`    VARCHAR(20)  NOT NULL DEFAULT 'text',
  `label`         VARCHAR(120) DEFAULT NULL,
  `help_text`     VARCHAR(255) DEFAULT NULL,
  `sort_order`    INT          NOT NULL DEFAULT 0,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_setting_key` (`setting_key`),
  KEY `idx_setting_group` (`setting_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `media` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `filename`      VARCHAR(255) NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `path`          VARCHAR(255) NOT NULL,
  `mime_type`     VARCHAR(100) NOT NULL,
  `size_bytes`    INT UNSIGNED NOT NULL DEFAULT 0,
  `width`         INT UNSIGNED DEFAULT NULL,
  `height`        INT UNSIGNED DEFAULT NULL,
  `alt_text`      VARCHAR(255) DEFAULT NULL,
  `title`         VARCHAR(255) DEFAULT NULL,
  `folder`        VARCHAR(60)  NOT NULL DEFAULT 'media',
  `uploaded_by`   INT UNSIGNED DEFAULT NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_media_folder` (`folder`),
  KEY `idx_media_mime` (`mime_type`),
  CONSTRAINT `fk_media_admin` FOREIGN KEY (`uploaded_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. NAVIGATION AND FOOTER
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `navigation_items` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id`   INT UNSIGNED DEFAULT NULL,
  `label`       VARCHAR(80)  NOT NULL,
  `url`         VARCHAR(255) NOT NULL,
  `target`      ENUM('self','blank') NOT NULL DEFAULT 'self',
  `is_cta`      TINYINT(1)   NOT NULL DEFAULT 0,
  `is_enabled`  TINYINT(1)   NOT NULL DEFAULT 1,
  `sort_order`  INT          NOT NULL DEFAULT 0,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_nav_parent` (`parent_id`),
  KEY `idx_nav_order` (`sort_order`),
  CONSTRAINT `fk_nav_parent` FOREIGN KEY (`parent_id`) REFERENCES `navigation_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `footer_columns` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`      VARCHAR(80) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `footer_links` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `column_id`  INT UNSIGNED NOT NULL,
  `label`      VARCHAR(80)  NOT NULL,
  `url`        VARCHAR(255) NOT NULL,
  `target`     ENUM('self','blank') NOT NULL DEFAULT 'self',
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_footer_link_column` (`column_id`),
  CONSTRAINT `fk_footer_link_column` FOREIGN KEY (`column_id`) REFERENCES `footer_columns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. PAGES AND HOMEPAGE BUILDER
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `pages` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`            VARCHAR(160) NOT NULL,
  `slug`             VARCHAR(160) NOT NULL,
  `subtitle`         VARCHAR(255) DEFAULT NULL,
  `hero_image`       VARCHAR(255) DEFAULT NULL,
  `content`          LONGTEXT     DEFAULT NULL,
  `template`         VARCHAR(40)  NOT NULL DEFAULT 'default',
  `meta_title`       VARCHAR(190) DEFAULT NULL,
  `meta_description` VARCHAR(320) DEFAULT NULL,
  `og_image`         VARCHAR(255) DEFAULT NULL,
  `robots`           VARCHAR(40)  NOT NULL DEFAULT 'index,follow',
  `is_published`     TINYINT(1)   NOT NULL DEFAULT 1,
  `sort_order`       INT          NOT NULL DEFAULT 0,
  `created_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pages_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `page_sections` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `page_id`        INT UNSIGNED NOT NULL,
  `section_key`    VARCHAR(60)  NOT NULL,
  `title`          VARCHAR(160) DEFAULT NULL,
  `subtitle`       VARCHAR(255) DEFAULT NULL,
  `content`        LONGTEXT     DEFAULT NULL,
  `image`          VARCHAR(255) DEFAULT NULL,
  `image_alt`      VARCHAR(255) DEFAULT NULL,
  `image_position` ENUM('left','right','none') NOT NULL DEFAULT 'right',
  `sort_order`     INT      NOT NULL DEFAULT 0,
  `is_enabled`     TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ps_page` (`page_id`),
  CONSTRAINT `fk_ps_page` FOREIGN KEY (`page_id`) REFERENCES `pages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `homepage_sections` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `section_key`    VARCHAR(60)  NOT NULL,
  `layout`         VARCHAR(40)  NOT NULL DEFAULT 'default',
  `title`          VARCHAR(190) DEFAULT NULL,
  `subtitle`       VARCHAR(255) DEFAULT NULL,
  `description`    TEXT         DEFAULT NULL,
  `image`          VARCHAR(255) DEFAULT NULL,
  `background_image` VARCHAR(255) DEFAULT NULL,
  `overlay_opacity` TINYINT UNSIGNED NOT NULL DEFAULT 55,
  `text_alignment` ENUM('left','center','right') NOT NULL DEFAULT 'center',
  `button_text`    VARCHAR(60)  DEFAULT NULL,
  `button_url`     VARCHAR(255) DEFAULT NULL,
  `button2_text`   VARCHAR(60)  DEFAULT NULL,
  `button2_url`    VARCHAR(255) DEFAULT NULL,
  `button3_text`   VARCHAR(60)  DEFAULT NULL,
  `button3_url`    VARCHAR(255) DEFAULT NULL,
  `item_limit`     INT NOT NULL DEFAULT 6,
  `settings`       TEXT         DEFAULT NULL,
  `sort_order`     INT          NOT NULL DEFAULT 0,
  `is_enabled`     TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_home_section_key` (`section_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `features` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`       VARCHAR(120) NOT NULL,
  `description` TEXT         DEFAULT NULL,
  `icon`        VARCHAR(60)  DEFAULT NULL,
  `image`       VARCHAR(255) DEFAULT NULL,
  `sort_order`  INT      NOT NULL DEFAULT 0,
  `is_enabled`  TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `content_revisions` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `entity_type` VARCHAR(60)  NOT NULL,
  `entity_id`   INT UNSIGNED NOT NULL,
  `data`        LONGTEXT     NOT NULL,
  `created_by`  INT UNSIGNED DEFAULT NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rev_entity` (`entity_type`,`entity_id`),
  CONSTRAINT `fk_rev_admin` FOREIGN KEY (`created_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. SERVICES
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `services` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`            VARCHAR(160) NOT NULL,
  `slug`             VARCHAR(160) NOT NULL,
  `icon`             VARCHAR(60)  DEFAULT NULL,
  `short_description` VARCHAR(500) DEFAULT NULL,
  `description`      LONGTEXT     DEFAULT NULL,
  `benefits`         TEXT         DEFAULT NULL,
  `image`            VARCHAR(255) DEFAULT NULL,
  `banner_image`     VARCHAR(255) DEFAULT NULL,
  `meta_title`       VARCHAR(190) DEFAULT NULL,
  `meta_description` VARCHAR(320) DEFAULT NULL,
  `sort_order`       INT      NOT NULL DEFAULT 0,
  `is_featured`      TINYINT(1) NOT NULL DEFAULT 0,
  `is_published`     TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_services_slug` (`slug`),
  KEY `idx_services_published` (`is_published`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. STUDY DESTINATIONS AND UNIVERSITIES
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `countries` (
  `id`                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`                 VARCHAR(100) NOT NULL,
  `slug`                 VARCHAR(100) NOT NULL,
  `short_description`    VARCHAR(500) DEFAULT NULL,
  `description`          LONGTEXT     DEFAULT NULL,
  `image`                VARCHAR(255) DEFAULT NULL,
  `hero_image`           VARCHAR(255) DEFAULT NULL,
  `education_system`     TEXT DEFAULT NULL,
  `popular_programs`     TEXT DEFAULT NULL,
  `entry_requirements`   TEXT DEFAULT NULL,
  `english_requirements` TEXT DEFAULT NULL,
  `tuition_info`         TEXT DEFAULT NULL,
  `living_cost_info`     TEXT DEFAULT NULL,
  `scholarship_info`     TEXT DEFAULT NULL,
  `visa_info`            TEXT DEFAULT NULL,
  `application_process`  TEXT DEFAULT NULL,
  `meta_title`           VARCHAR(190) DEFAULT NULL,
  `meta_description`     VARCHAR(320) DEFAULT NULL,
  `content_reviewed_at`  DATE DEFAULT NULL,
  `sort_order`           INT      NOT NULL DEFAULT 0,
  `is_featured`          TINYINT(1) NOT NULL DEFAULT 1,
  `is_published`         TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_countries_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `universities` (
  `id`                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `country_id`           INT UNSIGNED NOT NULL,
  `name`                 VARCHAR(190) NOT NULL,
  `slug`                 VARCHAR(190) NOT NULL,
  `logo`                 VARCHAR(255) DEFAULT NULL,
  `cover_image`          VARCHAR(255) DEFAULT NULL,
  `city`                 VARCHAR(120) DEFAULT NULL,
  `website`              VARCHAR(255) DEFAULT NULL,
  `description`          LONGTEXT     DEFAULT NULL,
  `study_levels`         VARCHAR(255) DEFAULT NULL,
  `course_categories`    VARCHAR(255) DEFAULT NULL,
  `admission_requirements` TEXT DEFAULT NULL,
  `english_requirements`   TEXT DEFAULT NULL,
  `tuition_info`           TEXT DEFAULT NULL,
  `application_info`       TEXT DEFAULT NULL,
  `meta_title`           VARCHAR(190) DEFAULT NULL,
  `meta_description`     VARCHAR(320) DEFAULT NULL,
  `is_featured`          TINYINT(1) NOT NULL DEFAULT 0,
  `is_verified`          TINYINT(1) NOT NULL DEFAULT 0,
  `is_published`         TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order`           INT      NOT NULL DEFAULT 0,
  `created_at`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_universities_slug` (`slug`),
  KEY `idx_univ_country` (`country_id`),
  KEY `idx_univ_filter` (`is_published`,`is_featured`),
  CONSTRAINT `fk_univ_country` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `university_programs` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `university_id` INT UNSIGNED NOT NULL,
  `name`          VARCHAR(190) NOT NULL,
  `level`         VARCHAR(60)  DEFAULT NULL,
  `category`      VARCHAR(80)  DEFAULT NULL,
  `duration`      VARCHAR(60)  DEFAULT NULL,
  `tuition_fee`   VARCHAR(80)  DEFAULT NULL,
  `is_published`  TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_program_university` (`university_id`),
  CONSTRAINT `fk_program_university` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. PEOPLE: TESTIMONIALS, TEAM, DIRECTOR
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `testimonials` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_name`   VARCHAR(120) NOT NULL,
  `photo`          VARCHAR(255) DEFAULT NULL,
  `country_id`     INT UNSIGNED DEFAULT NULL,
  `university_name` VARCHAR(190) DEFAULT NULL,
  `course_name`    VARCHAR(190) DEFAULT NULL,
  `feedback`       TEXT NOT NULL,
  `video_url`      VARCHAR(255) DEFAULT NULL,
  `rating`         TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `consent_given`  TINYINT(1) NOT NULL DEFAULT 0,
  `is_featured`    TINYINT(1) NOT NULL DEFAULT 0,
  `is_approved`    TINYINT(1) NOT NULL DEFAULT 0,
  `is_published`   TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order`     INT NOT NULL DEFAULT 0,
  `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_testimonial_pub` (`is_published`,`is_approved`),
  CONSTRAINT `fk_testimonial_country` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `team_members` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name`    VARCHAR(120) NOT NULL,
  `designation`  VARCHAR(120) DEFAULT NULL,
  `photo`        VARCHAR(255) DEFAULT NULL,
  `short_bio`    VARCHAR(500) DEFAULT NULL,
  `experience`   TEXT DEFAULT NULL,
  `email`        VARCHAR(190) DEFAULT NULL,
  `phone`        VARCHAR(40)  DEFAULT NULL,
  `facebook`     VARCHAR(255) DEFAULT NULL,
  `linkedin`     VARCHAR(255) DEFAULT NULL,
  `instagram`    VARCHAR(255) DEFAULT NULL,
  `sort_order`   INT      NOT NULL DEFAULT 0,
  `is_featured`  TINYINT(1) NOT NULL DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `director_messages` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`           VARCHAR(120) NOT NULL,
  `designation`    VARCHAR(120) DEFAULT NULL,
  `photo`          VARCHAR(255) DEFAULT NULL,
  `signature_image` VARCHAR(255) DEFAULT NULL,
  `heading`        VARCHAR(190) DEFAULT NULL,
  `message`        LONGTEXT DEFAULT NULL,
  `facebook`       VARCHAR(255) DEFAULT NULL,
  `linkedin`       VARCHAR(255) DEFAULT NULL,
  `display_position` INT NOT NULL DEFAULT 0,
  `is_published`   TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. BLOG
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `blog_categories` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(100) NOT NULL,
  `slug`        VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `sort_order`  INT NOT NULL DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_blogcat_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `blog_posts` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id`      INT UNSIGNED DEFAULT NULL,
  `author_id`        INT UNSIGNED DEFAULT NULL,
  `title`            VARCHAR(190) NOT NULL,
  `slug`             VARCHAR(190) NOT NULL,
  `featured_image`   VARCHAR(255) DEFAULT NULL,
  `excerpt`          VARCHAR(500) DEFAULT NULL,
  `content`          LONGTEXT     DEFAULT NULL,
  `status`           ENUM('draft','scheduled','published','archived') NOT NULL DEFAULT 'draft',
  `published_at`     DATETIME     DEFAULT NULL,
  `is_featured`      TINYINT(1)   NOT NULL DEFAULT 0,
  `views`            INT UNSIGNED NOT NULL DEFAULT 0,
  `meta_title`       VARCHAR(190) DEFAULT NULL,
  `meta_description` VARCHAR(320) DEFAULT NULL,
  `canonical_url`    VARCHAR(255) DEFAULT NULL,
  `og_image`         VARCHAR(255) DEFAULT NULL,
  `robots`           VARCHAR(40)  NOT NULL DEFAULT 'index,follow',
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_post_slug` (`slug`),
  KEY `idx_post_status` (`status`,`published_at`),
  KEY `idx_post_category` (`category_id`),
  CONSTRAINT `fk_post_category` FOREIGN KEY (`category_id`) REFERENCES `blog_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_post_author` FOREIGN KEY (`author_id`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `blog_tags` (
  `id`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `slug` VARCHAR(80) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tag_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `blog_post_tags` (
  `post_id` INT UNSIGNED NOT NULL,
  `tag_id`  INT UNSIGNED NOT NULL,
  PRIMARY KEY (`post_id`,`tag_id`),
  KEY `idx_bt_tag` (`tag_id`),
  CONSTRAINT `fk_bt_post` FOREIGN KEY (`post_id`) REFERENCES `blog_posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bt_tag` FOREIGN KEY (`tag_id`) REFERENCES `blog_tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. EVENTS
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `events` (
  `id`                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`                VARCHAR(190) NOT NULL,
  `slug`                 VARCHAR(190) NOT NULL,
  `banner`               VARCHAR(255) DEFAULT NULL,
  `excerpt`              VARCHAR(500) DEFAULT NULL,
  `description`          LONGTEXT DEFAULT NULL,
  `start_date`           DATE NOT NULL,
  `end_date`             DATE DEFAULT NULL,
  `start_time`           TIME DEFAULT NULL,
  `end_time`             TIME DEFAULT NULL,
  `location`             VARCHAR(255) DEFAULT NULL,
  `meeting_link`         VARCHAR(255) DEFAULT NULL,
  `registration_deadline` DATE DEFAULT NULL,
  `capacity`             INT UNSIGNED DEFAULT NULL,
  `status`               ENUM('upcoming','ongoing','completed','cancelled') NOT NULL DEFAULT 'upcoming',
  `meta_title`           VARCHAR(190) DEFAULT NULL,
  `meta_description`     VARCHAR(320) DEFAULT NULL,
  `is_published`         TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_event_slug` (`slug`),
  KEY `idx_event_date` (`start_date`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `event_registrations` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_id`   INT UNSIGNED NOT NULL,
  `full_name`  VARCHAR(120) NOT NULL,
  `email`      VARCHAR(190) NOT NULL,
  `phone`      VARCHAR(40)  DEFAULT NULL,
  `message`    TEXT DEFAULT NULL,
  `status`     ENUM('new','confirmed','cancelled') NOT NULL DEFAULT 'new',
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reg_event` (`event_id`),
  CONSTRAINT `fk_reg_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 10. GALLERY
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `gallery_albums` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`        VARCHAR(160) NOT NULL,
  `slug`         VARCHAR(160) NOT NULL,
  `description`  VARCHAR(500) DEFAULT NULL,
  `cover_image`  VARCHAR(255) DEFAULT NULL,
  `category`     VARCHAR(80)  NOT NULL DEFAULT 'Student Activities',
  `sort_order`   INT      NOT NULL DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_album_slug` (`slug`),
  KEY `idx_album_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gallery_images` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `album_id`     INT UNSIGNED DEFAULT NULL,
  `media_id`     INT UNSIGNED DEFAULT NULL,
  `image`        VARCHAR(255) NOT NULL,
  `caption`      VARCHAR(255) DEFAULT NULL,
  `alt_text`     VARCHAR(255) DEFAULT NULL,
  `description`  TEXT DEFAULT NULL,
  `category`     VARCHAR(80) NOT NULL DEFAULT 'Student Activities',
  `is_featured`  TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order`   INT      NOT NULL DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gimg_album` (`album_id`),
  KEY `idx_gimg_category` (`category`),
  CONSTRAINT `fk_gimg_album` FOREIGN KEY (`album_id`) REFERENCES `gallery_albums` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_gimg_media` FOREIGN KEY (`media_id`) REFERENCES `media` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 11. FAQ
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `faq_categories` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(120) NOT NULL,
  `slug`       VARCHAR(120) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_faqcat_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `faqs` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id`  INT UNSIGNED DEFAULT NULL,
  `country_id`   INT UNSIGNED DEFAULT NULL,
  `question`     VARCHAR(255) NOT NULL,
  `answer`       TEXT NOT NULL,
  `sort_order`   INT      NOT NULL DEFAULT 0,
  `is_featured`  TINYINT(1) NOT NULL DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_faq_category` (`category_id`),
  CONSTRAINT `fk_faq_category` FOREIGN KEY (`category_id`) REFERENCES `faq_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_faq_country` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 12. APPLICATIONS
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `applications` (
  `id`                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference`             VARCHAR(24) NOT NULL,
  `first_name`            VARCHAR(100) NOT NULL,
  `last_name`             VARCHAR(100) NOT NULL,
  `date_of_birth`         DATE DEFAULT NULL,
  `gender`                ENUM('male','female','other','prefer_not_to_say') DEFAULT NULL,
  `email`                 VARCHAR(190) NOT NULL,
  `phone`                 VARCHAR(40)  NOT NULL,
  `current_address`       VARCHAR(255) DEFAULT NULL,
  `nationality`           VARCHAR(80)  DEFAULT NULL,
  `highest_qualification` VARCHAR(120) DEFAULT NULL,
  `institution_name`      VARCHAR(190) DEFAULT NULL,
  `graduation_year`       SMALLINT UNSIGNED DEFAULT NULL,
  `academic_score`        VARCHAR(40)  DEFAULT NULL,
  `english_test`          VARCHAR(60)  DEFAULT NULL,
  `english_score`         VARCHAR(40)  DEFAULT NULL,
  `preferred_country_id`  INT UNSIGNED DEFAULT NULL,
  `preferred_university`  VARCHAR(190) DEFAULT NULL,
  `preferred_course`      VARCHAR(190) DEFAULT NULL,
  `preferred_level`       VARCHAR(60)  DEFAULT NULL,
  `preferred_intake`      VARCHAR(60)  DEFAULT NULL,
  `estimated_budget`      VARCHAR(60)  DEFAULT NULL,
  `message`               TEXT DEFAULT NULL,
  `consent`               TINYINT(1) NOT NULL DEFAULT 0,
  `status`                ENUM('new','under_review','documents_required','submitted','offer_received','rejected','completed') NOT NULL DEFAULT 'new',
  `assigned_to`           INT UNSIGNED DEFAULT NULL,
  `internal_notes`        TEXT DEFAULT NULL,
  `follow_up_on`          DATE DEFAULT NULL,
  `ip_address`            VARCHAR(45) DEFAULT NULL,
  `user_agent`            VARCHAR(255) DEFAULT NULL,
  `created_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_application_ref` (`reference`),
  KEY `idx_app_status` (`status`),
  KEY `idx_app_email` (`email`),
  KEY `idx_app_created` (`created_at`),
  KEY `idx_app_assigned` (`assigned_to`),
  CONSTRAINT `fk_app_country` FOREIGN KEY (`preferred_country_id`) REFERENCES `countries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_app_staff` FOREIGN KEY (`assigned_to`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `application_documents` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `application_id` INT UNSIGNED NOT NULL,
  `document_type` VARCHAR(60)  NOT NULL DEFAULT 'other',
  `original_name` VARCHAR(255) NOT NULL,
  `stored_name`   VARCHAR(255) NOT NULL,
  `mime_type`     VARCHAR(100) NOT NULL,
  `size_bytes`    INT UNSIGNED NOT NULL DEFAULT 0,
  `uploaded_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_doc_application` (`application_id`),
  CONSTRAINT `fk_doc_application` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `application_status_history` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `application_id` INT UNSIGNED NOT NULL,
  `from_status`    VARCHAR(40) DEFAULT NULL,
  `to_status`      VARCHAR(40) NOT NULL,
  `note`           VARCHAR(255) DEFAULT NULL,
  `changed_by`     INT UNSIGNED DEFAULT NULL,
  `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ash_application` (`application_id`),
  CONSTRAINT `fk_ash_application` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ash_admin` FOREIGN KEY (`changed_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 13. INQUIRIES
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `inquiries` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name`     VARCHAR(120) NOT NULL,
  `email`         VARCHAR(190) NOT NULL,
  `phone`         VARCHAR(40)  DEFAULT NULL,
  `subject`       VARCHAR(190) DEFAULT NULL,
  `message`       TEXT NOT NULL,
  `source`        VARCHAR(40) NOT NULL DEFAULT 'contact',
  `status`        ENUM('new','contacted','follow_up','converted','closed') NOT NULL DEFAULT 'new',
  `assigned_to`   INT UNSIGNED DEFAULT NULL,
  `is_read`       TINYINT(1) NOT NULL DEFAULT 0,
  `follow_up_on`  DATE DEFAULT NULL,
  `ip_address`    VARCHAR(45) DEFAULT NULL,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_inq_status` (`status`),
  KEY `idx_inq_created` (`created_at`),
  CONSTRAINT `fk_inq_staff` FOREIGN KEY (`assigned_to`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inquiry_notes` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `inquiry_id`  INT UNSIGNED NOT NULL,
  `admin_id`    INT UNSIGNED DEFAULT NULL,
  `note`        TEXT NOT NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_note_inquiry` (`inquiry_id`),
  CONSTRAINT `fk_note_inquiry` FOREIGN KEY (`inquiry_id`) REFERENCES `inquiries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_note_admin` FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 14. EMAIL / SEO / NEWSLETTER
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `email_templates` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `template_key` VARCHAR(60)  NOT NULL,
  `name`         VARCHAR(120) NOT NULL,
  `subject`      VARCHAR(190) NOT NULL,
  `body`         LONGTEXT NOT NULL,
  `is_enabled`   TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_template_key` (`template_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `seo_metadata` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `page_key`         VARCHAR(80)  NOT NULL,
  `seo_title`        VARCHAR(190) DEFAULT NULL,
  `meta_description` VARCHAR(320) DEFAULT NULL,
  `focus_keyword`    VARCHAR(120) DEFAULT NULL,
  `canonical_url`    VARCHAR(255) DEFAULT NULL,
  `og_title`         VARCHAR(190) DEFAULT NULL,
  `og_description`   VARCHAR(320) DEFAULT NULL,
  `og_image`         VARCHAR(255) DEFAULT NULL,
  `robots`           VARCHAR(40)  NOT NULL DEFAULT 'index,follow',
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_seo_page_key` (`page_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email`           VARCHAR(190) NOT NULL,
  `name`            VARCHAR(120) DEFAULT NULL,
  `token`           CHAR(64) DEFAULT NULL,
  `is_confirmed`    TINYINT(1) NOT NULL DEFAULT 0,
  `subscribed_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `unsubscribed_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_newsletter_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
--  SEED DATA
-- =====================================================================

-- ---- Roles ----------------------------------------------------------
INSERT INTO `roles` (`id`,`name`,`slug`,`description`,`is_system`) VALUES
(1,'Super Admin','super_admin','Full control over every module and setting',1),
(2,'Administrator','administrator','Manages content, applications and inquiries',1),
(3,'Content Editor','content_editor','Manages pages, blogs, events, gallery and FAQs',1);

-- ---- Permissions ----------------------------------------------------
INSERT INTO `permissions` (`id`,`name`,`slug`,`module`) VALUES
(1,'View dashboard','dashboard.view','dashboard'),
(2,'View content','content.view','content'),
(3,'Create content','content.create','content'),
(4,'Edit content','content.edit','content'),
(5,'Delete content','content.delete','content'),
(6,'Publish content','content.publish','content'),
(7,'View applications','applications.view','applications'),
(8,'Edit applications','applications.edit','applications'),
(9,'Export applications','applications.export','applications'),
(10,'View inquiries','inquiries.view','inquiries'),
(11,'Edit inquiries','inquiries.edit','inquiries'),
(12,'Export inquiries','inquiries.export','inquiries'),
(13,'View media','media.view','media'),
(14,'Upload media','media.create','media'),
(15,'Delete media','media.delete','media'),
(16,'Manage SEO','seo.manage','seo'),
(17,'Manage settings','settings.manage','settings'),
(18,'Manage admin users','users.manage','users'),
(19,'View activity logs','logs.view','logs');

INSERT INTO `role_permissions` (`role_id`,`permission_id`)
SELECT 1, id FROM `permissions`;

INSERT INTO `role_permissions` (`role_id`,`permission_id`)
SELECT 2, id FROM `permissions` WHERE `slug` <> 'users.manage';

INSERT INTO `role_permissions` (`role_id`,`permission_id`)
SELECT 3, id FROM `permissions`
WHERE `slug` IN ('dashboard.view','content.view','content.create','content.edit','content.delete','content.publish','media.view','media.create','seo.manage');

-- ---- Admin user -----------------------------------------------------
-- Login: admin@applyhub.com   Password: ApplyHub@2026  (change on first login)
INSERT INTO `admin_users` (`id`,`role_id`,`name`,`email`,`password_hash`,`phone`,`is_active`,`must_change_password`,`password_changed_at`) VALUES
(1,1,'Super Administrator','admin@applyhub.com','$2y$12$nQw4fCRg5DOqQ.p4xrhgN.JtJiLBVAOhk2o/Q3gifVEiWZiiXcgdq','+977 9800000000',1,1,NOW());

-- ---- Website settings ----------------------------------------------
INSERT INTO `website_settings` (`setting_key`,`setting_value`,`setting_group`,`input_type`,`label`,`sort_order`) VALUES
('company_name','Apply Hub Educational Network','general','text','Company name',1),
('company_tagline','Explore the World. Achieve Your Dreams.','general','text','Tagline',2),
('company_logo','/images/logo.png','general','image','Logo',3),
('favicon','/images/favicon.png','general','image','Favicon',4),
('address','Kathmandu, Nepal','contact','textarea','Office address',10),
('phone','+977 9800000000','contact','text','Phone number',11),
('phone_secondary','','contact','text','Alternative phone',12),
('whatsapp','9779800000000','contact','text','WhatsApp number',13),
('email','info@applyhub.com','contact','text','Email address',14),
('email_alt','admissions@applyhub.com','contact','text','Alternative email',15),
('office_hours','Sunday - Friday, 9:00 AM - 6:00 PM','contact','text','Office opening hours',16),
('map_embed','https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3532.0!2d85.3240!3d27.7172','contact','textarea','Google Maps embed URL',17),
('facebook','https://www.facebook.com/','social','text','Facebook URL',20),
('instagram','https://www.instagram.com/','social','text','Instagram URL',21),
('linkedin','https://www.linkedin.com/','social','text','LinkedIn URL',22),
('youtube','','social','text','YouTube URL',23),
('tiktok','','social','text','TikTok URL',24),
('footer_about','Apply Hub Educational Network helps students find, apply to and prepare for quality study-abroad opportunities with honest, student-first guidance.','footer','textarea','Footer description',30),
('copyright_text','© 2026 Apply Hub Educational Network. All rights reserved.','footer','text','Copyright text',31),
('maintenance_mode','0','system','toggle','Maintenance mode',40),
('announcement_text','','system','text','Announcement bar text',41),
('announcement_enabled','0','system','toggle','Show announcement bar',42),
('announcement_url','','system','text','Announcement link',43),
('cookie_notice','1','system','toggle','Show cookie notice',44),
('admin_notification_email','info@applyhub.com','email','text','Receives admin notifications',50),
('mail_from_name','Apply Hub Educational Network','email','text','Sender name',51),
('mail_from_email','no-reply@applyhub.com','email','text','Sender email',52),
('smtp_host','','email','text','SMTP host',53),
('smtp_port','587','email','text','SMTP port',54),
('smtp_username','','email','text','SMTP username',55),
('smtp_password','','email','password','SMTP password',56),
('smtp_encryption','tls','email','select','SMTP encryption',57),
('site_seo_title','Apply Hub Educational Network | Study Abroad Consultancy in Nepal','seo','text','Default SEO title',60),
('site_seo_description','Apply Hub Educational Network is an international education consultancy helping students study in the UK, Australia, Canada, the USA, New Zealand and Europe.','seo','textarea','Default meta description',61),
('google_analytics_id','','seo','text','Google Analytics ID',62);

-- ---- Navigation (8 header items, Apply Now as CTA) ------------------
INSERT INTO `navigation_items` (`id`,`parent_id`,`label`,`url`,`target`,`is_cta`,`is_enabled`,`sort_order`) VALUES
(1,NULL,'Home','/','self',0,1,1),
(2,NULL,'About Us','/about','self',0,1,2),
(3,NULL,'Services','/services','self',0,1,3),
(4,NULL,'Blog & Events','/blog','self',0,1,4),
(5,NULL,'FAQ','/faq','self',0,1,5),
(6,NULL,'Gallery','/gallery','self',0,1,6),
(7,NULL,'Contact','/contact','self',0,1,7),
(8,NULL,'Apply Now','/apply','self',1,1,8);

-- ---- Footer ---------------------------------------------------------
INSERT INTO `footer_columns` (`id`,`title`,`sort_order`,`is_enabled`) VALUES
(1,'Quick Links',1,1),
(2,'Our Services',2,1);

INSERT INTO `footer_links` (`column_id`,`label`,`url`,`target`,`sort_order`,`is_enabled`) VALUES
(1,'About Us','/about','self',1,1),
(1,'Blog & Events','/blog','self',2,1),
(1,'FAQ','/faq','self',3,1),
(1,'Gallery','/gallery','self',4,1),
(1,'Contact','/contact','self',5,1),
(2,'Career Counselling','/services/career-and-academic-counselling','self',1,1),
(2,'University Selection','/services/university-and-course-selection','self',2,1),
(2,'Application Assistance','/services/university-application-assistance','self',3,1),
(2,'Scholarship Guidance','/services/scholarship-guidance','self',4,1),
(2,'Visa Guidance','/services/student-visa-application-guidance','self',5,1);

-- ---- Pages ----------------------------------------------------------
INSERT INTO `pages` (`id`,`title`,`slug`,`subtitle`,`content`,`template`,`meta_title`,`meta_description`,`is_published`) VALUES
(1,'About Us','about','Helping students reach global classrooms','',  'about','About Apply Hub Educational Network','Learn who we are, our mission, vision and the student-first approach behind Apply Hub Educational Network.',1),
(2,'Services','services','Guidance at every step of your journey','','default','Study Abroad Services','Explore counselling, university selection, application, scholarship, IELTS, visa and pre-departure services.',1),
(3,'FAQ','faq','Answers to the questions students ask most','','default','Frequently Asked Questions','Find answers about admissions, English tests, scholarships and student visas.',1),
(4,'Contact','contact','Talk to a counsellor today','','contact','Contact Apply Hub Educational Network','Visit, call or email our office, or send us an inquiry and a counsellor will reply.',1),
(5,'Apply Now','apply','Start your application','','apply','Apply Now','Begin your study-abroad application with Apply Hub Educational Network.',1),
(6,'Gallery','gallery','Moments from our office and student journeys','','default','Gallery','Photos from student activities, university events, seminars and workshops.',1),
(7,'Study Destinations','destinations','Compare countries before you decide','','default','Study Destinations','Compare education systems, costs, work rights and visa pathways across popular study destinations.',1),
(8,'Universities','universities','Build a shortlist that fits your profile','','default','University Directory','Browse universities abroad by country, study level and subject area.',1),
(9,'Blog & Events','blog','Guides, funding advice and what is coming up','','default','Blog & Events','Study-abroad guides, scholarship advice, visa explainers and upcoming events.',1);

-- ---- About page sections -------------------------------------------
INSERT INTO `page_sections` (`page_id`,`section_key`,`title`,`subtitle`,`content`,`image_position`,`sort_order`,`is_enabled`) VALUES
(1,'who_we_are','Who We Are',NULL,'Apply Hub Educational Network is an education consultancy dedicated to helping students access international education opportunities.\n\nWe understand that choosing to study abroad is an important life decision. Students need reliable information, proper guidance, and continuous support throughout the process.\n\nOur team works closely with students to understand their academic backgrounds, career interests, financial considerations, and future ambitions.','right',1,1),
(1,'mission','Our Mission',NULL,'To empower students through quality educational guidance and international learning opportunities. We aim to simplify the study abroad process by providing transparent information, personalized support, and professional assistance.','none',2,1),
(1,'approach','Our Approach',NULL,'1. Understand the student.\n2. Guide the student.\n3. Prepare application documents.\n4. Support admission and visa processes.\n5. Provide pre-departure guidance.','none',3,1),
(1,'vision','Our Vision',NULL,'To become a trusted international education consultancy that connects ambitious students with quality educational opportunities around the world.','none',4,1),
(1,'values','Core Values',NULL,'Student Success\nHonesty and Transparency\nProfessional Integrity\nQuality Guidance\nGlobal Opportunities\nContinuous Support','none',5,1);

-- ---- Homepage sections ---------------------------------------------
INSERT INTO `homepage_sections` (`section_key`,`layout`,`title`,`subtitle`,`description`,`background_image`,`overlay_opacity`,`text_alignment`,`button_text`,`button_url`,`button2_text`,`button2_url`,`button3_text`,`button3_url`,`item_limit`,`sort_order`,`is_enabled`) VALUES
('hero','hero','Explore the World. Achieve Your Dreams.','Your journey towards international education begins with the right guidance.','At Apply Hub Educational Network, we help students discover global opportunities, choose the right universities, and take confident steps towards a successful future.','/images/hero.jpg',55,'center','Apply Now','/apply','Explore Universities','/universities','Book a Free Consultation','/contact',3,1,1),
('intro','split','Welcome to Apply Hub Educational Network',NULL,'At Apply Hub Educational Network, we believe education has the power to transform lives. Our goal is to make international education accessible, understandable, and achievable for students who dream of studying abroad.\n\nFrom selecting the right destination and university to preparing applications and understanding visa requirements, we provide guidance and support throughout your educational journey.',NULL,0,'left','Learn More About Us','/about',NULL,NULL,NULL,NULL,0,2,1),
('why_us','features','Why Choose Us','Guidance you can rely on','We combine honest advice, deep knowledge of international admissions and genuine care for each student.','',0,'center',NULL,NULL,NULL,NULL,NULL,NULL,6,3,1),
('services','cards','Our Services','What we help you with','Practical support from your first question to your first day on campus.','',0,'center','View All Services','/services',NULL,NULL,NULL,NULL,6,4,1),
('destinations','cards','Study Destinations','Where will you study?','Compare education systems, costs and visa pathways across popular study destinations.','',0,'center','Explore Destinations','/destinations',NULL,NULL,NULL,NULL,6,5,1),
('universities','cards','Featured Universities','A starting point for your shortlist','These are sample entries in the demo dataset. Replace them with verified institutions from the admin panel.','',0,'center','Browse Universities','/universities',NULL,NULL,NULL,NULL,6,6,1),
('testimonials','testimonials','Student Stories','Real guidance, real journeys','Every testimonial published here has been added by our team with the student''s permission.','',0,'center',NULL,NULL,NULL,NULL,NULL,NULL,6,7,1),
('cta','cta','Your Future Starts with One Step.','Let us help you turn your international education dream into reality.',NULL,'',60,'center','Apply Now','/apply',NULL,NULL,NULL,NULL,0,8,1),
('latest','latest','Latest News & Events','Stay up to date','News, guides and events from the Apply Hub team.','',0,'center','Read the Blog','/blog',NULL,NULL,NULL,NULL,3,9,1);

-- ---- Why-choose-us features ----------------------------------------
INSERT INTO `features` (`title`,`description`,`icon`,`sort_order`,`is_enabled`) VALUES
('Expert Educational Guidance','Counsellors who understand international admissions and take time to know your goals.','compass',1,1),
('Global University Opportunities','Access to institutions across the UK, Australia, Canada, the USA, New Zealand and Europe.','globe',2,1),
('Application Assistance','Help preparing, checking and submitting complete, accurate applications.','document',3,1),
('Student-Focused Services','Advice built around your background, budget and career plans - not targets.','users',4,1),
('Scholarship Guidance','Find and apply for scholarships you are genuinely eligible for.','award',5,1),
('Personalized Support','One counsellor, one plan, and support right through to departure.','heart',6,1);

-- ---- Services -------------------------------------------------------
INSERT INTO `services` (`title`,`slug`,`icon`,`short_description`,`description`,`benefits`,`sort_order`,`is_featured`,`is_published`) VALUES
('Career and Academic Counselling','career-and-academic-counselling','compass','Understand your strengths, choose a direction, and build a realistic study-abroad plan.','Our counselling sessions start with you. We review your academic history, interests, strengths and career goals, then map out study options that genuinely fit.\n\nYou leave with a clear plan: which subjects suit you, which countries make financial sense, and what you need to do next.','A clear study plan\nCourse and career matching\nHonest assessment of your options\nA realistic timeline',1,1,1),
('Study Destination Guidance','study-destination-guidance','globe','Compare countries on education quality, cost of living, work rights and visa pathways.','Choosing a country is more than choosing a university. We compare education systems, tuition ranges, living costs, part-time work rules and post-study options so you can decide with facts rather than rumours.','Side-by-side country comparisons\nCost of living breakdowns\nVisa pathway explanations\nUpdated information reviewed regularly',2,1,1),
('University and Course Selection','university-and-course-selection','building','Build a shortlist of universities and courses matched to your profile and budget.','We help you balance ambition with reality. Your shortlist includes reach, match and safe options, with attention to entry requirements, tuition, location and graduate outcomes.','Personalised shortlist\nEntry requirement check\nTuition and scholarship comparison\nGuidance on ranking versus fit',3,1,1),
('University Application Assistance','university-application-assistance','document','Complete, accurate applications submitted on time and to the right standard.','We prepare and review your application documents, check every requirement, and submit before deadlines. You get a checklist, document review and status updates at each stage.','Document checklist\nPersonal statement guidance\nApplication review before submission\nProgress updates',4,1,1),
('Scholarship Guidance','scholarship-guidance','award','Find scholarships you are eligible for and learn how to present a strong application.','There is a lot of scholarship information online, and much of it is wrong or out of date. We focus on schemes that match your profile and explain honestly what your chances look like.','Eligibility matching\nApplication and essay guidance\nDeadline tracking\nNo guaranteed-award claims',5,1,1),
('IELTS and English Language Guidance','ielts-and-english-language-guidance','book','Understand which English test you need and how to reach the required score.','We explain the English requirements for your target institutions, help you choose between IELTS, PTE, TOEFL and alternatives, and point you to preparation support.','Requirement clarity\nTest comparison\nPreparation resources\nScore planning',6,1,1),
('Student Visa Application Guidance','student-visa-application-guidance','passport','Prepare a complete, honest visa application with the right supporting documents.','Visa decisions rest with the relevant authority. What we do is make sure your application is complete, consistent and properly documented, so avoidable refusals are avoided.','Document checklist\nFinancial evidence guidance\nForm review\nInterview preparation',7,1,1),
('Pre-Departure Guidance','pre-departure-guidance','plane','Arrive prepared: accommodation, insurance, banking, travel and settling in.','The weeks before departure are busy. We help with accommodation options, travel booking, insurance, currency and what to pack, plus what to do in your first week abroad.','Accommodation guidance\nTravel and insurance checklist\nBanking and SIM advice\nFirst-week orientation',8,1,1);

-- ---- Countries ------------------------------------------------------
INSERT INTO `countries` (`name`,`slug`,`short_description`,`description`,`education_system`,`popular_programs`,`entry_requirements`,`english_requirements`,`tuition_info`,`living_cost_info`,`scholarship_info`,`visa_info`,`application_process`,`content_reviewed_at`,`sort_order`,`is_featured`,`is_published`) VALUES
('United Kingdom','united-kingdom','World-ranked universities and one-year master''s degrees.','The UK offers a wide range of universities and a long tradition of international education. Degrees are typically shorter, which can reduce overall cost.','Undergraduate degrees usually take three years in England, Wales and Northern Ireland, and four in Scotland. Taught master''s degrees are commonly one year.','Business and management\nComputer science\nEngineering\nHealth and life sciences','Academic transcripts, certificates, references and a personal statement. Requirements vary by institution and course.','Usually IELTS 6.0-6.5 overall, or an accepted equivalent. Some courses require higher scores.','Tuition varies widely by institution and course. Check each university''s official prospectus for current figures.','Living costs vary significantly by city. London is generally the most expensive.','Many universities offer merit and need-based awards. Eligibility and deadlines differ by institution.','Student route visa requires an offer, proof of funds and English evidence. Decisions are made by UK Visas and Immigration.','Choose a course, apply, receive an offer, accept and pay a deposit, receive a Confirmation of Acceptance for Studies, then apply for the visa.',NULL,1,1,1),
('Australia','australia','Strong research institutions and clear post-study work options.','Australia combines high-ranked universities with a straightforward application process and well-defined student visa requirements.','Bachelor degrees usually take three to four years; master''s degrees one to two years.','Business\nInformation technology\nEngineering\nNursing and health','Academic transcripts, English test results and supporting documents. Some courses have additional requirements.','Usually IELTS 6.5 overall with no band below 6.0, or an accepted equivalent.','Tuition varies by university and program. Check official course pages for current fees.','Living costs vary by city, with Sydney and Melbourne generally higher.','Institutions offer a range of scholarships, often based on academic merit.','The student visa requires confirmation of enrolment, financial capacity evidence and health insurance.','Select a course, apply, receive an offer, accept and pay, receive confirmation of enrolment, then apply for the visa.',NULL,2,1,1),
('Canada','canada','Quality public education and a welcoming environment for students.','Canada is known for publicly funded institutions, reasonable tuition by comparison with some destinations, and a multicultural society.','College diplomas typically take one to two years; bachelor degrees three to four; master''s one to two.','Business\nComputer science\nEngineering\nHealth sciences','Transcripts, certificates, references and, for some programs, supplementary documents.','Usually IELTS 6.5 overall, or an accepted equivalent. Requirements vary by institution.','Tuition differs between provinces and institutions. Verify current fees on official websites.','Living costs vary by province and city.','Entrance scholarships are often automatic based on grades; other awards require separate applications.','A study permit requires an acceptance letter, proof of funds and, in some cases, additional documents.','Choose a designated learning institution, apply, accept an offer, then apply for a study permit.',NULL,3,1,1),
('United States','united-states','Huge choice of institutions and flexible study paths.','The US has a very large and varied higher education sector, from community colleges to research universities.','Bachelor degrees usually take four years; master''s degrees one to two years.','Business administration\nComputer science\nEngineering\nLiberal arts','Transcripts, standardised tests where required, essays and recommendation letters.','Institutions set their own requirements; TOEFL or IELTS are commonly accepted.','Tuition and fees vary enormously between public and private institutions.','Living costs depend heavily on location and housing choice.','Scholarships and assistantships are often available, particularly at graduate level.','The F-1 visa requires an I-20 form from the institution, SEVIS fee payment and a visa interview.','Shortlist institutions, prepare applications and essays, apply, receive offers, then complete the visa process.',NULL,4,1,1),
('New Zealand','new-zealand','Safe, practical education with strong support for international students.','New Zealand offers a range of universities, polytechnics and private providers in a relatively compact and safe environment.','Bachelor degrees usually take three years; postgraduate study one to two years.','Agriculture and environment\nBusiness\nInformation technology\nTourism and hospitality','Academic records, English evidence and supporting documents depending on the program.','Usually IELTS 6.0-6.5 overall, or an accepted equivalent.','Tuition varies by provider and program. Check official pages for current figures.','Living costs are moderate by regional standards but vary by city.','Several institutions offer international student scholarships based on merit.','A student visa requires an offer of place, funds evidence and health insurance.','Choose a program, apply, accept the offer, then apply for the student visa.',NULL,5,1,1),
('European Countries','europe','Diverse systems, with low or no tuition in some public universities.','European countries differ greatly in tuition, language of instruction and application systems. Some public universities charge low fees; others are private and fee-based.','Program structures vary by country and follow the Bologna three-cycle model in most cases.','Engineering\nBusiness\nComputer science\nSocial sciences','Requirements vary widely by country and institution, including document legalisation in some cases.','Many programs are taught in English; others require the local language. Check each program individually.','Some public universities charge modest fees; private institutions charge more.','Living costs vary by country and city.','Scholarship options vary by country, often through government or Erasmus+ schemes.','Visa rules depend on the Schengen area or the specific country. Requirements differ significantly.','Identify the country and program, check language and document requirements, apply, then follow the national visa process.',NULL,6,1,1);

-- ---- Sample universities (demo data - replace with verified entries) --
INSERT INTO `universities` (`country_id`,`name`,`slug`,`city`,`website`,`description`,`study_levels`,`course_categories`,`admission_requirements`,`english_requirements`,`tuition_info`,`application_info`,`is_featured`,`is_verified`,`is_published`,`sort_order`) VALUES
(1,'[Sample] Northbridge University','sample-northbridge-university','Manchester','https://example.com','This is demo content supplied with the CMS so the university directory is not empty. Replace it with verified information for institutions you genuinely work with.','Bachelor, Master','Business, Computing','Academic transcripts and certificates. Confirm exact requirements with the institution.','IELTS 6.5 overall, or equivalent.','Sample figure only - confirm current fees with the institution.','Apply directly or through an authorised representative.',1,0,1,1),
(2,'[Sample] Southern Cross Institute','sample-southern-cross-institute','Melbourne','https://example.com','This is demo content supplied with the CMS. Replace it with verified information before publishing.','Bachelor, Master, Diploma','Business, IT, Health','Academic transcripts and English evidence.','IELTS 6.5 overall, or equivalent.','Sample figure only - confirm current fees with the institution.','Apply online with supporting documents.',1,0,1,2),
(3,'[Sample] Maple Ridge College','sample-maple-ridge-college','Toronto','https://example.com','This is demo content supplied with the CMS. Replace it with verified information before publishing.','Diploma, Bachelor','Business, Engineering','Transcripts, references and program-specific documents.','IELTS 6.5 overall, or equivalent.','Sample figure only - confirm current fees with the institution.','Apply through the institution portal.',1,0,1,3),
(4,'[Sample] Pacific State University','sample-pacific-state-university','California','https://example.com','This is demo content supplied with the CMS. Replace it with verified information before publishing.','Bachelor, Master','Business, Computer Science','Transcripts, essays and recommendation letters.','TOEFL or IELTS accepted; confirm scores with the institution.','Sample figure only - confirm current fees with the institution.','Apply directly to the institution.',0,0,1,4),
(5,'[Sample] Harbour View Polytechnic','sample-harbour-view-polytechnic','Auckland','https://example.com','This is demo content supplied with the CMS. Replace it with verified information before publishing.','Diploma, Bachelor','IT, Hospitality','Academic records and English evidence.','IELTS 6.0-6.5, or equivalent.','Sample figure only - confirm current fees with the institution.','Apply online with documents.',0,0,1,5),
(6,'[Sample] Continental Institute of Technology','sample-continental-institute-of-technology','Berlin','https://example.com','This is demo content supplied with the CMS. Replace it with verified information before publishing.','Bachelor, Master','Engineering, Computing','Academic records, and in some cases document legalisation.','English-taught programs require IELTS or equivalent.','Sample figure only - confirm current fees with the institution.','Apply through the institution admission office.',0,0,1,6);

-- ---- Blog categories ------------------------------------------------
INSERT INTO `blog_categories` (`id`,`name`,`slug`,`description`,`sort_order`,`is_published`) VALUES
(1,'Study Abroad Guides','study-abroad-guides','Practical guides for each stage of the journey',1,1),
(2,'Scholarships','scholarships','Funding opportunities and how to apply',2,1),
(3,'Visa and Immigration','visa-and-immigration','Visa process explainers',3,1),
(4,'Student Life','student-life','Living, working and settling in abroad',4,1),
(5,'News','news','Announcements from Apply Hub',5,1);

-- ---- Blog posts -----------------------------------------------------
INSERT INTO `blog_posts` (`category_id`,`author_id`,`title`,`slug`,`featured_image`,`excerpt`,`content`,`status`,`published_at`,`is_featured`,`meta_title`,`meta_description`) VALUES
(1,1,'How to Choose the Right Country for Your Studies','how-to-choose-the-right-country',NULL,'Tuition, living costs, work rights and long-term plans all matter. Here is a simple framework for comparing destinations.','<p>Choosing a country is the first big decision, and it shapes everything that follows. Rather than starting with rankings, start with four questions.</p><h2>1. What can you realistically afford?</h2><p>Add tuition and living costs, then compare that total against your funding. A cheaper degree in an expensive city can cost more overall than the reverse.</p><h2>2. What are your work options during and after study?</h2><p>Part-time work rules and post-study work rights differ significantly between countries. Check the official immigration website for current rules rather than relying on forums.</p><h2>3. Which language will you study in?</h2><p>If you are considering a non-English-speaking country, check whether your program is taught in English and what language support is available.</p><h2>4. Where do you want to be in five years?</h2><p>If you plan to return home, recognition of the qualification matters most. If you hope to work abroad, post-study pathways matter more.</p><p>Bring your answers to a counselling session and we will help you narrow the list.</p>','published',NOW(),1,'How to Choose the Right Country for Your Studies','A practical framework for comparing study destinations on cost, work rights, language and long-term plans.'),
(2,1,'Understanding Scholarship Eligibility Before You Apply','understanding-scholarship-eligibility',NULL,'Most rejected scholarship applications fail on eligibility, not quality. Check these points first.','<p>Scholarships reward strong applications, but they are decided on eligibility first. Before you spend weeks on an essay, confirm you actually qualify.</p><h2>Read the eligibility criteria line by line</h2><p>Look for nationality requirements, minimum grades, course restrictions and deadlines. A single missed condition usually means automatic rejection.</p><h2>Check whether the award is automatic or competitive</h2><p>Many universities automatically consider all applicants for merit awards. Others require a separate application form with its own deadline.</p><h2>Be honest about your chances</h2><p>No consultancy can guarantee a scholarship. What good guidance does is help you apply where your profile is genuinely competitive.</p>','published',NOW(),0,'Understanding Scholarship Eligibility','Check eligibility, deadlines and award type before investing time in a scholarship application.'),
(3,1,'Student Visa Documents: A Practical Checklist','student-visa-documents-checklist',NULL,'A complete, consistent application is the best protection against avoidable delays.','<p>Visa decisions are made by the relevant immigration authority, not by a consultancy. What you can control is the quality and completeness of your application.</p><h2>Core documents</h2><ul><li>Valid passport</li><li>Offer or confirmation of enrolment</li><li>Proof of funds</li><li>Academic documents</li><li>English language evidence</li></ul><h2>Consistency matters</h2><p>Names, dates and figures should match across every document. Most avoidable problems come from small inconsistencies, not missing qualifications.</p><p>Requirements change. Always confirm the current list on the official government website for your destination.</p>','published',NOW(),0,'Student Visa Documents Checklist','The core documents most student visa applications require, and why consistency matters.'),
(4,1,'Your First Month Abroad: What to Sort Out First','first-month-abroad-checklist',NULL,'Accommodation, banking, registration and health cover - in the right order.','<p>The first month sets the tone for your whole experience. Work through this list in order.</p><h2>Week one</h2><ul><li>Complete institutional registration</li><li>Collect your student card</li><li>Set up a local SIM</li><li>Confirm your accommodation contract</li></ul><h2>Week two</h2><ul><li>Open a local bank account if you need one</li><li>Register with a doctor or health service</li><li>Learn your transport routes</li></ul><h2>Week three and beyond</h2><ul><li>Join a student society</li><li>Understand your work rights before taking a job</li><li>Keep copies of every official document</li></ul>','published',NOW(),0,'Your First Month Abroad','A week-by-week checklist for registration, banking, health cover and settling in.'),
(5,1,'Apply Hub Information Session: Plan Your 2027 Intake','apply-hub-information-session',NULL,'Join our counsellors for a free session on choosing courses, funding and timelines for the next intake.','<p>Our counsellors will walk through the application timeline for the next intake, explain document requirements and answer questions in person.</p><p>Seats are limited. Register through the events page to reserve a place.</p>','published',NOW(),0,'Apply Hub Information Session','A free information session on courses, funding and application timelines.');

INSERT INTO `blog_tags` (`name`,`slug`) VALUES
('Study Abroad','study-abroad'),('Scholarships','scholarships'),('Visa','visa'),('Student Life','student-life');

INSERT INTO `blog_post_tags` (`post_id`,`tag_id`) VALUES (1,1),(2,2),(3,3),(4,4),(5,1);

-- ---- Events ---------------------------------------------------------
INSERT INTO `events` (`title`,`slug`,`banner`,`excerpt`,`description`,`start_date`,`start_time`,`end_time`,`location`,`registration_deadline`,`capacity`,`status`,`is_published`) VALUES
('Apply Hub Information Session','apply-hub-information-session',NULL,'A free session on courses, funding and application timelines.','<p>Meet our counsellors, understand the application timeline and get your questions answered. Registration is required as seats are limited.</p>','2027-01-15','11:00:00','13:00:00','Apply Hub Office, Kathmandu','2027-01-12',40,'upcoming',1),
('UK University Application Workshop','uk-university-application-workshop',NULL,'Bring your documents and leave with a completed application draft.','<p>A hands-on workshop covering personal statements, document checklists and submission timelines for UK universities.</p>','2027-02-05','10:00:00','14:00:00','Apply Hub Office, Kathmandu','2027-02-01',25,'upcoming',1);

-- ---- Gallery --------------------------------------------------------
INSERT INTO `gallery_albums` (`id`,`title`,`slug`,`description`,`category`,`sort_order`,`is_published`) VALUES
(1,'Student Orientation 2026','student-orientation-2026','Orientation day for students departing this intake.','Student Activities',1,1),
(2,'University Visit','university-visit','A visiting university delegation meeting our students.','University Events',2,1);

-- ---- FAQ ------------------------------------------------------------
INSERT INTO `faq_categories` (`id`,`name`,`slug`,`sort_order`,`is_published`) VALUES
(1,'General Questions','general-questions',1,1),
(2,'University Admissions','university-admissions',2,1),
(3,'English Language Requirements','english-language-requirements',3,1),
(4,'Scholarships','scholarships',4,1),
(5,'Visa Process','visa-process',5,1);

INSERT INTO `faqs` (`category_id`,`question`,`answer`,`sort_order`,`is_featured`,`is_published`) VALUES
(1,'What does Apply Hub Educational Network do?','We provide education consultancy services for students who want to study abroad. This includes career and academic counselling, destination and university selection, application assistance, scholarship guidance, English language guidance, visa application guidance and pre-departure support.',1,1,1),
(1,'How can I start my study-abroad journey?','Start by booking a free consultation, or by submitting an application through the Apply Now page. We will review your academic background and goals, then suggest a practical next step.',2,1,1),
(1,'Do you provide free consultations?','Your first consultation is free. It is a conversation about your background, interests and budget, with no obligation to continue.',3,1,1),
(2,'How do I select the right university?','Look beyond rankings. Consider entry requirements, course structure, tuition, location, support services and graduate outcomes. We help you build a shortlist with reach, match and safe options.',1,1,1),
(2,'What documents are required?','Typically academic transcripts and certificates, English test results, a passport copy, a personal statement and references. Exact requirements depend on the institution and course.',2,1,1),
(2,'Can I apply to multiple universities?','Yes. Applying to several institutions is normal and sensible, as long as you can meet the deadlines and any application fees.',3,1,1),
(3,'Is IELTS compulsory?','Not always. Many institutions accept alternatives such as PTE Academic, TOEFL iBT or evidence of previous English-medium study. Requirements vary, so check each institution.',1,1,1),
(3,'Which other English tests are accepted?','Commonly accepted tests include PTE Academic and TOEFL iBT, alongside institution-specific options. Some universities also accept their own internal English assessment.',2,1,1),
(4,'Are scholarships available?','Yes, many institutions offer scholarships. Eligibility depends on your academic record, the course and the country. We help you identify awards you are genuinely eligible for.',1,1,1),
(4,'How can I find scholarship opportunities?','Start with the official scholarship pages of your target institutions, then check government and external funding bodies. We maintain a shortlist for students we work with.',2,1,1),
(5,'What documents are required for a student visa?','Requirements differ by country, but usually include a valid passport, an offer or confirmation of enrolment, proof of funds, academic documents and English language evidence.',1,1,1),
(5,'How long does the visa process take?','Processing times vary by country and season. Some applications are decided in a few weeks, others take longer. Apply as early as your offer allows and never book travel before a decision.',2,1,1);

-- ---- Director message ----------------------------------------------
INSERT INTO `director_messages` (`name`,`designation`,`heading`,`message`,`display_position`,`is_published`) VALUES
('[Director Name]','Managing Director','A message from our Director','Education has the power to change a life, and choosing to study abroad is one of the biggest decisions a student will make.\n\nOur promise is simple: honest advice, clear information and support that does not stop at the offer letter. We will tell you what is realistic, what a course really costs, and what you need to do next.\n\nWhatever stage you are at, you are welcome to sit down with us and talk it through.','1',1);

-- ---- Email templates -----------------------------------------------
INSERT INTO `email_templates` (`template_key`,`name`,`subject`,`body`,`is_enabled`) VALUES
('application_received','New application (admin)','New application received: {{reference}}','<p>A new application has been submitted.</p><p><strong>Reference:</strong> {{reference}}<br><strong>Name:</strong> {{name}}<br><strong>Email:</strong> {{email}}<br><strong>Phone:</strong> {{phone}}</p><p>Sign in to the admin panel to review it.</p>',1),
('application_confirmation','Application confirmation (student)','We received your application - {{reference}}','<p>Dear {{name}},</p><p>Thank you for applying through Apply Hub Educational Network. Your application has been received.</p><p><strong>Your reference number is {{reference}}.</strong> Please keep it for future correspondence.</p><p>A counsellor will review your details and contact you shortly.</p><p>Kind regards,<br>Apply Hub Educational Network</p>',1),
('inquiry_received','New inquiry (admin)','New website inquiry from {{name}}','<p>A new inquiry has been submitted.</p><p><strong>Name:</strong> {{name}}<br><strong>Email:</strong> {{email}}<br><strong>Phone:</strong> {{phone}}<br><strong>Subject:</strong> {{subject}}</p><p>{{message}}</p>',1),
('event_registration','Event registration confirmation','You are registered for {{event}}','<p>Dear {{name}},</p><p>Your registration for <strong>{{event}}</strong> has been received.</p><p><strong>Date:</strong> {{date}}<br><strong>Location:</strong> {{location}}</p><p>We look forward to seeing you.</p>',1),
('status_update','Application status update','Application {{reference}} - status update','<p>Dear {{name}},</p><p>The status of your application <strong>{{reference}}</strong> has changed to: <strong>{{status}}</strong>.</p><p>Please contact our office if you have any questions.</p>',1);

-- ---- SEO metadata --------------------------------------------------
INSERT INTO `seo_metadata` (`page_key`,`seo_title`,`meta_description`,`focus_keyword`,`robots`) VALUES
('home','Apply Hub Educational Network | Study Abroad Consultancy in Nepal','Study abroad consultancy in Nepal helping students apply to universities in the UK, Australia, Canada, the USA, New Zealand and Europe.','study abroad consultancy',  'index,follow'),
('about','About Apply Hub Educational Network','Learn about our mission, vision and student-first approach to international education consultancy.','international education consultancy','index,follow'),
('services','Study Abroad Services | Apply Hub','Counselling, university selection, application assistance, scholarships, IELTS, visa and pre-departure guidance.','study abroad services','index,follow'),
('blog','Blog & Events | Apply Hub','Study-abroad guides, scholarship advice, visa explainers and upcoming events from Apply Hub.','study abroad blog','index,follow'),
('faq','Frequently Asked Questions | Apply Hub','Answers about admissions, English requirements, scholarships and student visas.','study abroad faq','index,follow'),
('gallery','Gallery | Apply Hub','Photos from student activities, university events, seminars and workshops.','study abroad gallery','index,follow'),
('contact','Contact Apply Hub Educational Network','Contact our Kathmandu office by phone, email or the online inquiry form.','contact study abroad consultancy','index,follow'),
('apply','Apply Now | Apply Hub','Start your study-abroad application with Apply Hub Educational Network.','apply study abroad','index,follow');

-- =====================================================================
--  End of schema
-- =====================================================================
