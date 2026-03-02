<?php
/**
 * ARCHITECTURAL UPGRADE - PHASE 5 (SaaS + Modular Content)
 * This script migrates the database to a modular, SaaS-ready structure.
 */
require 'admin/config.php';

$sql = "
-- 1. SaaS / Multi-tenant Support
ALTER TABLE admins ADD COLUMN IF NOT EXISTS tenant_id VARCHAR(50) DEFAULT 'default' AFTER id;
ALTER TABLE contents ADD COLUMN IF NOT EXISTS tenant_id VARCHAR(50) DEFAULT 'default' AFTER id;

-- 2. Modular Content Sections
CREATE TABLE IF NOT EXISTS blog_sections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    blog_id INT NOT NULL,
    section_type ENUM('text', 'image', 'video', 'callout', 'faq_item', 'gallery') DEFAULT 'text',
    heading VARCHAR(255) DEFAULT NULL,
    content TEXT,
    media_path VARCHAR(255) DEFAULT NULL,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (blog_id)
) ENGINE=InnoDB;

-- 3. Enhanced Analytics
CREATE TABLE IF NOT EXISTS blog_analytics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    blog_id INT NOT NULL,
    event_type VARCHAR(50), -- 'view', 'scroll_25', 'scroll_50', 'scroll_100', 'click_cta'
    user_session VARCHAR(100),
    ip_address VARCHAR(45),
    metadata JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (blog_id),
    INDEX (event_type)
) ENGINE=InnoDB;

-- 4. AI Internal Link Suggestions
CREATE TABLE IF NOT EXISTS ai_link_suggestions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    source_blog_id INT,
    target_blog_id INT,
    relevance_score FLOAT,
    anchor_text VARCHAR(255),
    status ENUM('suggested', 'accepted', 'ignored') DEFAULT 'suggested',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 5. Expand Contents table for Advanced Metrics
ALTER TABLE contents 
ADD COLUMN IF NOT EXISTS seo_score INT DEFAULT 0,
ADD COLUMN IF NOT EXISTS engagement_score FLOAT DEFAULT 0,
ADD COLUMN IF NOT EXISTS ai_summary TEXT DEFAULT NULL,
ADD COLUMN IF NOT EXISTS primary_topic VARCHAR(100) DEFAULT NULL;

-- 6. Location Geodata
ALTER TABLE locations
ADD COLUMN IF NOT EXISTS lat DECIMAL(10, 8),
ADD COLUMN IF NOT EXISTS lng DECIMAL(11, 8),
ADD COLUMN IF NOT EXISTS featured_image VARCHAR(255);
";

try {
    $pdo->exec($sql);
    echo "<h1>System Architecture Ammendments Successful</h1>";
    echo "<p>Modular Content and SaaS layers have been injected.</p>";
} catch (PDOException $e) {
    die("Migration Failed: " . $e->getMessage());
}
?>
