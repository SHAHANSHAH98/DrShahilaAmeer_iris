<?php
require 'admin/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $blog_id = (int)($_POST['blog_id'] ?? 0);
    $ip = $_SERVER['REMOTE_ADDR'];

    if ($action == 'react') {
        $type = $_POST['type'] ?? '';
        if (!in_array($type, ['helpful', 'informative', 'like'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid reaction type']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO blog_reactions (blog_id, reaction_type, ip_address) VALUES (?, ?, ?)");
            $stmt->execute([$blog_id, $type, $ip]);
            
            // Fetch new count
            $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM blog_reactions WHERE blog_id = ? AND reaction_type = ?");
            $count_stmt->execute([$blog_id, $type]);
            $count = $count_stmt->fetchColumn();

            echo json_encode(['success' => true, 'count' => $count]);
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicate
                echo json_encode(['success' => false, 'message' => 'You have already reacted this way to this post.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error saving reaction']);
            }
        }
        exit;
    }

    if ($action == 'subscribe') {
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        if (!$email) {
            echo json_encode(['success' => false, 'message' => 'Invalid email address']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO subscribers (email) VALUES (?)");
            $stmt->execute([$email]);
            echo json_encode(['success' => true, 'message' => 'Thank you for subscribing! Professional health updates are on their way.']);
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                echo json_encode(['success' => false, 'message' => 'You are already subscribed!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Subscription failed. Please try again.']);
            }
        }
        exit;
    }

    if ($action == 'comment') {
        if (!empty($_POST['honeypot'])) {
            echo json_encode(['success' => false, 'message' => 'Spam detected.']);
            exit;
        }
        $name = trim($_POST['name'] ?? '');

        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $comment = trim($_POST['comment'] ?? '');
        
        if (empty($name) || !$email || empty($comment)) {
            echo json_encode(['success' => false, 'message' => 'Please fill all fields with valid information.']);
            exit;
        }

        // Basic spam protection (Rate limiting by IP could be added here)
        $stmt = $pdo->prepare("INSERT INTO comments (blog_id, name, email, comment, status) VALUES (?, ?, ?, ?, 'pending')");
        $stmt->execute([$blog_id, $name, $email, $comment]);

        echo json_encode(['success' => true, 'message' => 'Your comment has been submitted for review. It will be visible once approved by Dr. Shahila.']);
        exit;
    }

    if ($action == 'appointment') {
        require 'admin/ai_handler.php';
        
        $name = trim($_POST['pName'] ?? '');
        $email = filter_var($_POST['pEmail'] ?? '', FILTER_VALIDATE_EMAIL);
        $phone = trim($_POST['pPhone'] ?? '');
        $appDate = $_POST['appDate'] ?? '';
        $service = $_POST['service'] ?? '';
        $notes = trim($_POST['notes'] ?? '');

        if (empty($name) || !$email || empty($phone) || empty($appDate)) {
            echo json_encode(['success' => false, 'message' => 'Please fill all required fields.']);
            exit;
        }

        // AI Triage
        $triage = \App\AI\AIHelper::performTriage($notes . ' ' . $service);

        try {
            $stmt = $pdo->prepare("INSERT INTO appointments (name, email, phone, appointment_date, symptoms, priority_level, risk_score, ai_flag, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([$name, $email, $phone, $appDate, $notes, $triage['priority'], $triage['score'], $triage['flag']]);
            
            // Log automation trigger
            if ($triage['priority'] == 'urgent') {
                $pdo->prepare("INSERT INTO automation_logs (event_type, action_taken) VALUES (?, ?)")
                    ->execute(['Urgent Appointment', "Urgent triage flag raised for patient: $name"]);
            }

            echo json_encode(['success' => true, 'message' => 'Appointment request sent! Our team will contact you shortly.', 'priority' => $triage['priority']]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
        }
        exit;
    }

    if ($action == 'chat') {
        $msg = trim($_POST['message'] ?? '');
        if (empty($msg)) exit;

        // Simulated AI logic (In production, call GeminiAPI via AIHandler)
        $response = "Thank you for asking. Dr. Shahila's team will review your query. In the meantime, you can explore our 'Healthy Pregnancy' section.";
        $intent = 'general';
        
        if (stripos($msg, 'appointment') !== false || stripos($msg, 'book') !== false) {
            $response = "You can book an appointment easily via our online booking form! Would you like me to show you the link?";
            $intent = 'booking';
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO chat_logs (user_message, bot_response, intent_type) VALUES (?, ?, ?)");
            $stmt->execute([$msg, $response, $intent]);
            echo json_encode(['success' => true, 'response' => $response]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false]);
        }
        exit;
    }

    if ($action == 'engagement_update') {
        $read_time = (int)($_POST['read_time'] ?? 0);
        $scroll = (int)($_POST['scroll_depth'] ?? 0);
        
        if (!$blog_id) exit;

        try {
            // Get current counts for Reactions and Comments to calculate weighted score
            $reactions = $pdo->prepare("SELECT COUNT(*) FROM blog_reactions WHERE blog_id = ?");
            $reactions->execute([$blog_id]);
            $react_count = $reactions->fetchColumn();

            $comments = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE blog_id = ? AND status='approved'");
            $comments->execute([$blog_id]);
            $comm_count = $comments->fetchColumn();

            // Simple Engagement Score: (Views + Reactions * 5 + Comments * 10) / normalized
            // For now, just store raw metrics
            $stmt = $pdo->prepare("INSERT INTO engagement_metrics (blog_id, avg_read_time, scroll_depth, reaction_count, comment_count) 
                                   VALUES (?, ?, ?, ?, ?) 
                                   ON DUPLICATE KEY UPDATE 
                                   avg_read_time = (avg_read_time + VALUES(avg_read_time)) / 2,
                                   scroll_depth = GREATEST(scroll_depth, VALUES(scroll_depth)),
                                   reaction_count = ?, comment_count = ?");
            $stmt->execute([$blog_id, $read_time, $scroll, $react_count, $comm_count, $react_count, $comm_count]);
        } catch (PDOException $e) {
            // Silently fail for background analytics
        }
        exit;
    }
}
?>



