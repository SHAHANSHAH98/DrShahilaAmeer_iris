<?php
/**
 * DOCTOR CMS - MASTER DB SETUP (PHASES 1-4)
 * Aligned with frontend and backend application requirements.
 */
require_once 'config.php';

try {
    echo "<h2>Starting Final System Alignment...</h2>";

    // --- PHASE 1: Advanced SEO Foundation ---
    $pdo->exec("CREATE TABLE IF NOT EXISTS `contents` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `location_id` int(11) DEFAULT NULL,
        `title` varchar(255) NOT NULL,
        `description` text,
        `category` varchar(50) DEFAULT 'general',
        `media_type` enum('image','video','none') DEFAULT 'none',
        `media_path` varchar(255) DEFAULT NULL,
        `seo_title` varchar(60) DEFAULT NULL,
        `meta_description` varchar(160) DEFAULT NULL,
        `focus_keyword` varchar(100) DEFAULT NULL,
        `slug` varchar(255) DEFAULT NULL UNIQUE,
        `canonical_url` varchar(255) DEFAULT NULL,
        `robots` enum('index','noindex') DEFAULT 'index',
        `og_image` varchar(255) DEFAULT NULL,
        `published_at` datetime DEFAULT CURRENT_TIMESTAMP,
        `status` enum('draft','scheduled','published','archived') DEFAULT 'published',
        `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        INDEX `idx_slug` (`slug`),
        INDEX `idx_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Column Alignment for Contents
    $contents_cols = [
        "location_id" => "INT(11) NULL",
        "seo_title" => "VARCHAR(60) NULL",
        "meta_description" => "VARCHAR(160) NULL",
        "focus_keyword" => "VARCHAR(100) NULL",
        "slug" => "VARCHAR(255) NULL UNIQUE",
        "canonical_url" => "VARCHAR(255) NULL",
        "og_image" => "VARCHAR(255) NULL"
    ];
    foreach ($contents_cols as $col => $def) {
        $check = $pdo->query("SHOW COLUMNS FROM contents LIKE '$col'");
        if ($check->rowCount() == 0) {
            $pdo->exec("ALTER TABLE contents ADD $col $def");
            echo "Added column '$col' to contents.<br>";
        }
    }

    // --- PHASE 2: Engagement & AEO Layer ---
    $pdo->exec("CREATE TABLE IF NOT EXISTS `blog_sections` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `blog_id` INT NOT NULL,
        `section_type` ENUM('text', 'image', 'video', 'tip', 'faq') NOT NULL,
        `section_title` VARCHAR(255) NULL,
        `section_content` LONGTEXT NULL,
        `media_path` VARCHAR(255) NULL,
        `sort_order` INT DEFAULT 0,
        `status` ENUM('active', 'inactive') DEFAULT 'active',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_blog_id` (`blog_id`),
        FOREIGN KEY (`blog_id`) REFERENCES `contents`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `faqs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `blog_id` INT NULL,
        `question` VARCHAR(255) NOT NULL,
        `answer` TEXT NOT NULL,
        `sort_order` INT DEFAULT 0,
        `status` ENUM('active', 'inactive') DEFAULT 'active',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `comments` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `blog_id` INT NOT NULL,
        `parent_id` INT DEFAULT NULL,
        `name` VARCHAR(100) NOT NULL,
        `email` VARCHAR(100) NOT NULL,
        `comment` TEXT NOT NULL,
        `status` ENUM('pending', 'approved', 'rejected', 'spam') DEFAULT 'pending',
        `is_doctor` TINYINT(1) DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`blog_id`) REFERENCES `contents`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Align comments
    $comment_cols = [
        "status" => "ENUM('pending', 'approved', 'rejected', 'spam') DEFAULT 'pending'",
        "is_doctor" => "TINYINT(1) DEFAULT 0",
        "parent_id" => "INT DEFAULT NULL"
    ];
    foreach ($comment_cols as $cc => $cd) {
        $check_c = $pdo->query("SHOW COLUMNS FROM comments LIKE '$cc'");
        if ($check_c->rowCount() == 0) {
            $pdo->exec("ALTER TABLE comments ADD $cc $cd");
            echo "Added column '$cc' to comments.<br>";
        } else if ($cc == "status") {
            $pdo->exec("ALTER TABLE comments MODIFY $cc $cd");
        }
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS `blog_reactions` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `blog_id` INT NOT NULL,
        `ip_address` VARCHAR(45) NOT NULL,
        `reaction_type` ENUM('helpful', 'informative', 'like') NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY `unique_reaction` (`blog_id`, `ip_address`, `reaction_type`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `blog_views` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `blog_id` INT NOT NULL,
        `ip_address` VARCHAR(45) NOT NULL,
        `user_agent` TEXT,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `engagement_metrics` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `blog_id` INT NOT NULL UNIQUE,
        `avg_read_time` INT DEFAULT 0,
        `scroll_depth` INT DEFAULT 0,
        `reaction_count` INT DEFAULT 0,
        `comment_count` INT DEFAULT 0,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Align engagement metrics
    $engagement_cols = [
        "reaction_count" => "INT DEFAULT 0",
        "comment_count" => "INT DEFAULT 0"
    ];
    foreach ($engagement_cols as $ec => $ed) {
        $check_e = $pdo->query("SHOW COLUMNS FROM engagement_metrics LIKE '$ec'");
        if ($check_e->rowCount() == 0) {
            $pdo->exec("ALTER TABLE engagement_metrics ADD $ec $ed");
            echo "Added column '$ec' to engagement_metrics.<br>";
        }
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS `subscribers` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `email` VARCHAR(100) UNIQUE NOT NULL,
        `status` ENUM('active', 'inactive', 'unsubscribed') DEFAULT 'active',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Align subscribers
    $check_sub_status = $pdo->query("SHOW COLUMNS FROM subscribers LIKE 'status'");
    if ($check_sub_status->rowCount() == 0) {
        $pdo->exec("ALTER TABLE subscribers ADD `status` ENUM('active', 'inactive', 'unsubscribed') DEFAULT 'active'");
        echo "Added column 'status' to subscribers.<br>";
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS `chat_logs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_message` TEXT,
        `bot_response` TEXT,
        `intent_type` VARCHAR(50),
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");


    // --- PHASE 3: GEO & Local SEO Domination ---
    $pdo->exec("CREATE TABLE IF NOT EXISTS `locations` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `city` VARCHAR(100) NOT NULL,
        `state` VARCHAR(100) DEFAULT 'Kerala',
        `postal_code` VARCHAR(20),
        `clinic_name` VARCHAR(255) NOT NULL,
        `address` TEXT,
        `phone` VARCHAR(20),
        `whatsapp_number` VARCHAR(20),
        `email` VARCHAR(100) NULL,
        `emergency_contact` VARCHAR(100) NULL,
        `map_embed_code` TEXT,
        `working_hours` VARCHAR(255) DEFAULT '10:00 AM - 08:00 PM',
        `latitude` VARCHAR(50),
        `longitude` VARCHAR(50),
        `status` ENUM('active', 'inactive') DEFAULT 'active',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $loc_cols = ["email" => "VARCHAR(100) NULL", "emergency_contact" => "VARCHAR(100) NULL"];
    foreach ($loc_cols as $lc => $ld) {
        $check_l = $pdo->query("SHOW COLUMNS FROM locations LIKE '$lc'");
        if ($check_l->rowCount() == 0) {
            $pdo->exec("ALTER TABLE locations ADD $lc $ld");
        }
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS `location_pages` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `location_id` INT NOT NULL,
        `page_title` VARCHAR(255),
        `slug` VARCHAR(255) UNIQUE,
        `content` LONGTEXT,
        `meta_title` VARCHAR(60),
        `meta_description` VARCHAR(160),
        `status` ENUM('draft', 'published') DEFAULT 'published',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`location_id`) REFERENCES `locations`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");


    // --- PHASE 4: AI Automation & Intelligence Layer ---
    $pdo->exec("CREATE TABLE IF NOT EXISTS `blog_reviews` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `blog_id` INT NOT NULL,
        `parent_id` INT NULL DEFAULT NULL,
        `name` VARCHAR(150) NOT NULL,
        `email` VARCHAR(150) NOT NULL,
        `rating` INT(1) NULL,
        `review_title` VARCHAR(255) NULL,
        `review_message` TEXT NOT NULL,
        `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_blog_review` (`blog_id`),
        INDEX `idx_parent_review` (`parent_id`),
        FOREIGN KEY (`blog_id`) REFERENCES `contents`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `ai_logs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `admin_id` INT NULL,
        `tool_type` VARCHAR(100),
        `input_prompt` TEXT,
        `output_response` LONGTEXT,
        `tokens_used` INT DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `automation_logs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `event_type` VARCHAR(100),
        `action_taken` TEXT,
        `status` VARCHAR(50) DEFAULT 'success',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Fix Appointments Table for AI Triage
    $appt_cols = [
        "symptoms" => "TEXT NULL",
        "priority_level" => "ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'low'",
        "risk_score" => "INT DEFAULT 0",
        "ai_flag" => "TINYINT(1) DEFAULT 0"
    ];
    foreach ($appt_cols as $col => $def) {
        $check = $pdo->query("SHOW COLUMNS FROM appointments LIKE '$col'");
        if ($check->rowCount() == 0) {
            $pdo->exec("ALTER TABLE appointments ADD $col $def");
            echo "Added column '$col' to appointments.<br>";
        }
    }

    echo "✅ <strong>All Systems Aligned and Ready!</strong>";

} catch (PDOException $e) {
    die("❌ Error during alignment: " . $e->getMessage());
}