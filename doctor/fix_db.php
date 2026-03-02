<?php
require 'admin/config.php';

echo "<h2>Verifying Blog System Tables...</h2>";

$tables = [
    "blog_views" => "CREATE TABLE IF NOT EXISTS blog_views (
        id INT AUTO_INCREMENT PRIMARY KEY,
        blog_id INT,
        ip_address VARCHAR(45),
        user_agent TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "blog_reactions" => "CREATE TABLE IF NOT EXISTS blog_reactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        blog_id INT,
        reaction_type ENUM('helpful', 'informative', 'like'),
        ip_address VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_react (blog_id, reaction_type, ip_address)
    )",
    "subscribers" => "CREATE TABLE IF NOT EXISTS subscribers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(100) UNIQUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "comments" => "CREATE TABLE IF NOT EXISTS comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        blog_id INT,
        name VARCHAR(100),
        email VARCHAR(100),
        comment TEXT,
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        parent_id INT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "faqs" => "CREATE TABLE IF NOT EXISTS faqs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        blog_id INT,
        question TEXT,
        answer TEXT,
        sort_order INT DEFAULT 0,
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "engagement_metrics" => "CREATE TABLE IF NOT EXISTS engagement_metrics (
        id INT AUTO_INCREMENT PRIMARY KEY,
        blog_id INT UNIQUE,
        avg_read_time INT DEFAULT 0,
        scroll_depth INT DEFAULT 0,
        reaction_count INT DEFAULT 0,
        comment_count INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "chat_logs" => "CREATE TABLE IF NOT EXISTS chat_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_message TEXT,
        bot_response TEXT,
        intent_type VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "automation_logs" => "CREATE TABLE IF NOT EXISTS automation_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_type VARCHAR(100),
        action_taken TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )"
];

foreach ($tables as $name => $sql) {
    try {
        $pdo->exec($sql);
        echo "✅ Table '$name' is ready.<br>";
    } catch (PDOException $e) {
        echo "❌ Error creating table '$name': " . $e->getMessage() . "<br>";
    }
}

echo "<br><b>Database check complete. Please refresh the blog page.</b>";
?>
