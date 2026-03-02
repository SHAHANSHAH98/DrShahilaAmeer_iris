<?php
require 'admin/config.php';

// Detect if we are viewing a single post or the listing
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$is_single = ($slug || $id);

$post = null;
$faqs = [];
$comments = [];
$all_comments = [];
$reaction_counts = ['helpful' => 0, 'informative' => 0, 'like' => 0];
$target_location = null;
$post_id = 0;


if ($is_single) {
    if ($slug) {
        $stmt = $pdo->prepare("SELECT c.*, l.city as target_city, l.clinic_name as target_clinic FROM contents c LEFT JOIN locations l ON c.location_id = l.id WHERE c.slug = ? AND c.status = 'published' AND c.published_at <= NOW()");
        $stmt->execute([$slug]);
    } else {
        $stmt = $pdo->prepare("SELECT c.*, l.city as target_city, l.clinic_name as target_clinic FROM contents c LEFT JOIN locations l ON c.location_id = l.id WHERE c.id = ? AND c.status = 'published' AND c.published_at <= NOW()");
        $stmt->execute([$id]);
    }
    $post = $stmt->fetch();

    if (!$post) {
        include '404.php';
        exit;
    }

    $post_id = $post['id'];
    $target_location = null;
    if ($post['location_id']) {
        $l_stmt = $pdo->prepare("SELECT * FROM locations WHERE id = ?");
        $l_stmt->execute([$post['location_id']]);
        $target_location = $l_stmt->fetch();
    }


    // 1. Analytics: Track View (Simple session-based prevention)
    if (!isset($_SESSION['viewed_post_' . $post_id])) {
        $stmt = $pdo->prepare("INSERT INTO blog_views (blog_id, ip_address, user_agent) VALUES (?, ?, ?)");
        $stmt->execute([$post_id, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
        $_SESSION['viewed_post_' . $post_id] = true;
    }

    // Get total views
    $stmtViews = $pdo->prepare("SELECT COUNT(*) FROM blog_views WHERE blog_id = ?");
    $stmtViews->execute([$post_id]);
    $total_views = $stmtViews->fetchColumn();

    // 2. Fetch FAQs
    $stmtFaq = $pdo->prepare("SELECT * FROM faqs WHERE blog_id = ? AND status = 'active' ORDER BY sort_order ASC");
    $stmtFaq->execute([$post_id]);
    $faqs = $stmtFaq->fetchAll();

    // 3. Fetch Comments (Approved only, nested)
    $stmtComm = $pdo->prepare("SELECT * FROM comments WHERE blog_id = ? AND status = 'approved' ORDER BY created_at ASC");
    $stmtComm->execute([$post_id]);
    $all_comments = $stmtComm->fetchAll();

    // Group comments by parent_id
    $comments = [];
    foreach ($all_comments as $c) {
        if (!$c['parent_id'])
            $comments[$c['id']] = $c;
    }
    foreach ($all_comments as $c) {
        if ($c['parent_id'] && isset($comments[$c['parent_id']])) {
            $comments[$c['parent_id']]['replies'][] = $c;
        }
    }

    // 4. Fetch Reactions
    $stmtReact = $pdo->prepare("SELECT reaction_type, COUNT(*) as count FROM blog_reactions WHERE blog_id = ? GROUP BY reaction_type");
    $stmtReact->execute([$post_id]);
    while ($r = $stmtReact->fetch()) {
        $reaction_counts[$r['reaction_type']] = $r['count'];
    }

    // 5. Reading Time Calculation
    $word_count = str_word_count(strip_tags($post['description']));
    $reading_time = ceil($word_count / 200); // Average 200 wpm
}

// Listing logic
$category_filter = $_GET['category'] ?? 'all';
$search_query = trim($_GET['search'] ?? '');
$listing_query = "FROM contents WHERE status = 'published' AND published_at <= NOW()";
$params = [];

if ($category_filter !== 'all') {
    $listing_query .= " AND category = ?";
    $params[] = $category_filter;
}
if ($search_query !== '') {
    $listing_query .= " AND (title LIKE ? OR description LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

$stmtTotal = $pdo->prepare("SELECT COUNT(*) " . $listing_query);
$stmtTotal->execute($params);
$totalBlogsCount = $stmtTotal->fetchColumn();

$blogs = [];
if (!$is_single) {
    $stmt = $pdo->prepare("SELECT * " . $listing_query . " ORDER BY published_at DESC LIMIT 6");
    $stmt->execute($params);
    $blogs = $stmt->fetchAll();
}

// Doctor Details
$dr_stmt = $pdo->query("SELECT username, education FROM admins LIMIT 1");
$dr = $dr_stmt->fetch();
$dr_name = $dr['username'] ?? 'Shahila Ameer';
$dr_qual = $dr['education'] ?? 'MBBS, DGO, DNB (Obstetrics & Gynecology)';

// SEO Meta
$site_name = "Dr. Shahila Ameer";
if ($is_single) {
    $meta_title = $post['seo_title'] ?: $post['title'];
    $meta_desc = $post['meta_description'] ?: substr(strip_tags($post['description']), 0, 160);
    $meta_keywords = $post['focus_keyword'];
    $meta_robots = $post['robots'];
    $canonical = $post['canonical_url'] ?: "https://{$_SERVER['HTTP_HOST']}/doctor/blog/{$post['slug']}";
    $og_image = $post['og_image'] ? "https://{$_SERVER['HTTP_HOST']}/doctor/admin/{$post['og_image']}" : "https://{$_SERVER['HTTP_HOST']}/doctor/images/og-default.jpg";
} else {
    $meta_title = "Health Blog & Medical Insights | Dr. Shahila Ameer";
    $meta_desc = "Expert health advice, pregnancy care tips, and gynecological insights from Dr. Shahila Ameer.";
    $meta_keywords = "women's health, pregnancy care, gynecology, health tips, dr shahila ameer";
    $meta_robots = "index, follow";
    $canonical = "https://{$_SERVER['HTTP_HOST']}/doctor/blog.php";
    $og_image = "https://{$_SERVER['HTTP_HOST']}/doctor/images/og-default.jpg";
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($meta_title) ?></title>
    <meta name="description" content="<?= htmlspecialchars($meta_desc) ?>">
    <meta name="robots" content="<?= $meta_robots ?>">
    <link rel="canonical" href="<?= $canonical ?>">

    <!-- OG/Twitter (Existing) -->
    <meta property="og:type" content="<?= $is_single ? 'article' : 'website' ?>">
    <meta property="og:title" content="<?= htmlspecialchars($meta_title) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($meta_desc) ?>">
    <meta property="og:image" content="<?= $og_image ?>">

    <!-- JSON-LD Logic (Enhanced) -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@graph": [
            {
                "@type": "Physician",
                "name": "Dr. Shahila Ameer",
                "medicalSpecialty": "Obstetrics and Gynecology"
            }
            <?php if ($target_location): ?>,
                                                {
                                                    "@type": "MedicalBusiness",
                                                    "name": "<?= htmlspecialchars($target_location['clinic_name']) ?>",
                                                    "address": {
                                                        "@type": "PostalAddress",
                                                        "addressLocality": "<?= htmlspecialchars($target_location['city']) ?>",
                                                        "addressCountry": "IN"
                                                    }
                                                }
            <?php endif; ?>
            <?php if ($is_single): ?>,
                                                {
                                                    "@type": "Article",
                                                    "headline": "<?= htmlspecialchars($post['title']) ?>",
                                                    "datePublished": "<?= date('c', strtotime($post['published_at'])) ?>",
                                                    "author": { "@type": "Person", "name": "Dr. Shahila Ameer" }
                                                }
                                            <?php if ($faqs): ?>,
                                                                                    {
                                                                                        "@type": "FAQPage",
                                                                                        "mainEntity": [
                                                                                            <?php
                                                                                            $faq_items = [];
                                                                                            foreach ($faqs as $f) {
                                                                                                $faq_items[] = '{
                            "@type": "Question",
                            "name": ' . json_encode($f['question']) . ',
                            "acceptedAnswer": { "@type": "Answer", "text": ' . json_encode(strip_tags($f['answer'])) . ' }
                        }';
                                                                                            }
                                                                                            echo implode(',', $faq_items);
                                                                                            ?>
                                                                                        ]
                                                                                    }
                                                <?php endif; ?>
            <?php endif; ?>
        ]
    }
    </script>


    <link rel="stylesheet" href="/doctor/blogs.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="/doctor/navbar.js" defer></script>
    <script src="/doctor/chat_widget.js" defer></script>

    <!-- Engagement Optimizer Script -->
    <?php if ($is_single): ?>
        <script>                 let activeT        ime = 0;
            setInterval(() => activeTime++, 1000);
            window.addEventListener('beforeunload', () => {
                const formData = new FormData();
                formData.append('action', 'engagement_update');
                formData.append('blog_id', '<?= $post_id ?>');
                formData.append('read_time', activeTime);
                formData.append('scroll_depth', Math.round((window.scrollY + window.innerHeight) / document.documentElement.scrollHeight * 100));
                navigator.sendBeacon('/doctor/ajax_engagement.php', formData);
            });
        </script>
    <?php endif; ?>



    <style>
        :root {
            --primary: #1080a2;
            --text-dark: #2d3748;
            --text-muted: #718096;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            background: #fbfcfd;
            overflow-x: hidden;
        }

        .progress-bar-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            z-index: 9999;
        }

        #readingProgress {
            height: 100%;
            background: var(--primary);
            width: 0%;
            transition: width 0.1s;
        }

        .article-layout {
            display: grid;
            grid-template-columns: 250px 1fr 280px;
            gap: 40px;
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 20px;
        }

        @media (max-width: 1200px) {
            .article-layout {
                grid-template-columns: 1fr 300px;
            }

            .toc-column {
                display: none;
            }
        }

        @media (max-width: 992px) {
            .article-layout {
                grid-template-columns: 1fr;
            }

            .sidebar-column {
                display: none;
            }
        }

        .toc-card {
            position: sticky;
            top: 100px;
            padding: 20px;
            background: #fff;
            border-radius: 12px;
            border: 1px solid #edf2f7;
        }

        .toc-list {
            list-style: none;
            padding: 0;
            margin-top: 15px;
            font-size: 14px;
        }

        .toc-list li {
            margin-bottom: 12px;
        }

        .toc-list a {
            text-decoration: none;
            color: var(--text-muted);
            transition: color 0.2s;
            border-left: 2px solid transparent;
            padding-left: 10px;
        }

        .toc-list a.active {
            color: var(--primary);
            font-weight: 600;
            border-left-color: var(--primary);
        }

        .single-post-card {
            background: #fff;
            border-radius: 20px;
            border: 1px solid #edf2f7;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.02);
        }

        .post-title {
            font-size: 2.8rem;
            font-weight: 800;
            color: var(--text-dark);
            line-height: 1.2;
            margin-bottom: 20px;
        }

        .reaction-bar {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding: 20px;
            background: #f8fafc;
            border-radius: 12px;
        }

        .reaction-btn {
            border: 1px solid #e2e8f0;
            background: #fff;
            padding: 8px 15px;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .reaction-btn:hover {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
        }

        .reaction-btn.active {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
        }

        .faq-section {
            margin-top: 50px;
        }

        .faq-item {
            border-bottom: 1px solid #edf2f7;
            padding: 20px 0;
        }

        .faq-question {
            font-weight: 700;
            color: var(--text-dark);
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .faq-answer {
            margin-top: 15px;
            color: var(--text-muted);
            line-height: 1.6;
            display: none;
        }

        .comment-item {
            padding: 20px 0;
            border-bottom: 1px solid #edf2f7;
        }

        .doctor-reply {
            background: #f0f9ff;
            border-left: 4px solid var(--primary);
            margin-left: 40px;
            margin-top: 15px;
            border-radius: 0 8px 8px 0;
        }

        .medical-tip-box {
            background: #fff5f5;
            border: 1px dashed #feb2b2;
            padding: 25px;
            border-radius: 15px;
            margin: 40px 0;
            position: relative;
        }

        .medical-tip-box::before {
            content: '\f0f1';
            font-family: 'Font Awesome 5 Free';
            font-weight: 900;
            position: absolute;
            top: -15px;
            left: 20px;
            width: 30px;
            height: 30px;
            background: #c53030;
            color: #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
        }

        .newsletter-box {
            background: linear-gradient(135deg, #1080a2 0%, #0a4f63 100%);
            color: #fff;
            padding: 30px;
            border-radius: 15px;
            margin-top: 30px;
        }

        .modular-image img {
            max-width: 100%;
            height: auto;
            transition: transform 0.3s ease;
        }

        .modular-image img:hover {
            transform: scale(1.02);
        }

        .modular-video video {
            border: 1px solid #edf2f7;
        }

        .faq-inline-box {
            border-left: 4px solid var(--primary) !important;
            background: #f8fafc;
        }

        .content-block h2 {
            font-size: 1.8rem;
            margin-top: 40px;
            margin-bottom: 20px;
            color: var(--text-dark);
        }

        .text-content {
            font-size: 1.15rem;
            line-height: 1.8;
            color: #4a5568;
        }

        /* Review System Styles */
        .review-card {
            background: #fff;
            border-radius: 15px;
            border: 1px solid #edf2f7;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .review-card:hover {
            border-color: #1080a2;
            box-shadow: 0 5px 15px rgba(16, 128, 162, 0.05);
        }

        .star-rating {
            color: #f6ad55;
            font-size: 14px;
        }

        .star-rating .far {
            opacity: 0.5;
        }

        .rating-input {
            font-size: 24px;
            color: #cbd5e0;
            cursor: pointer;
            transition: color 0.2s;
        }

        .rating-input i:hover,
        .rating-input i.active {
            color: #f6ad55;
        }

        .nested-reply {
            margin-left: 50px;
            border-left: 3px solid #e2e8f0;
            padding-left: 20px;
            margin-top: 15px;
        }

        .avatar-initial {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #1080a2;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .avg-rating-box {
            background: #f0f9ff;
            border-radius: 20px;
            padding: 25px;
            text-align: center;
            border: 1px solid #bae6fd;
        }

        .avg-score {
            font-size: 48px;
            font-weight: 800;
            color: #0369a1;
            line-height: 1;
        }

        .review-form-container {
            background: #f8fafc;
            border-radius: 20px;
            padding: 30px;
            border: 1px solid #e2e8f0;
        }

        .btn-reply {
            font-size: 12px;
            font-weight: 700;
            color: #1080a2;
            text-decoration: none;
            text-transform: uppercase;
            cursor: pointer;
        }

        .reply-form-inline {
            display: none;
            margin-top: 15px;
            padding: 15px;
            background: #fff;
            border-radius: 10px;
            border: 1px solid #edf2f7;
        }

        #reviewMsg {
            transition: all 0.3s ease;
        }
    </style>
</head>

<body>
    <div class="progress-bar-container">
        <div id="readingProgress"></div>
    </div>
    <div id="navbar-placeholder"></div>

    <?php if ($is_single): ?>
        <div class="article-layout">
            <!-- Table of Contents (Sticky Guide Index) -->
            <aside class="toc-column">
                <div class="toc-card shadow-sm">
                    <h6 class="fw-bold mb-3"><i class="fas fa-list-ul me-2 text-primary"></i> Guide Index</h6>
                    <ul class="toc-list" id="postTOC"></ul>
                </div>

                <?php if ($target_location): ?>
                    <div class="card border-0 shadow-sm mt-4 p-3 rounded-4 bg-primary text-white">
                        <h6 class="fw-bold small mb-2"><i class="fas fa-map-marker-alt me-2"></i> Local Availability</h6>
                        <p class="x-small opacity-75 mb-0">Visit Dr. Shahila at
                            <?= htmlspecialchars($target_location['clinic_name']) ?> in
                            <?= htmlspecialchars($target_location['city']) ?>.
                        </p>
                    </div>
                <?php endif; ?>
            </aside>

            <!-- Main Content Area -->
            <main class="content-column">
                <article class="single-post-card">
                    <nav class="breadcrumb x-small mb-3">
                        <a href="/doctor/blog.php" class="text-muted">Health Blog</a>
                        <span class="mx-2">/</span>
                        <a href="?category=<?= $post['category'] ?>"
                            class="text-muted"><?= ucfirst($post['category']) ?></a>
                        <span class="mx-2">/</span>
                        <span class="text-primary fw-bold"><?= htmlspecialchars($post['title']) ?></span>
                    </nav>

                    <div class="d-flex align-items-center gap-3 mb-4 text-muted x-small">
                        <span><i class="far fa-calendar-alt me-1"></i> Updated:
                            <?= date('M d, Y', strtotime($post['published_at'])) ?></span>
                        <span><i class="far fa-clock me-1"></i> <?= $reading_time ?> min read</span>
                        <span class="badge bg-primary-subtle text-primary border-0"><?= ucfirst($post['category']) ?></span>
                    </div>

                    <h1 class="post-title mb-4"><?= htmlspecialchars($post['title']) ?></h1>

                    <!-- Featured Media Highlight -->
                    <?php if ($post['media_path']): ?>
                        <div class="featured-media-container mb-5 rounded-4 overflow-hidden border shadow-sm">
                            <?php if ($post['media_type'] == 'image'): ?>
                                <img src="/doctor/admin/<?= htmlspecialchars($post['media_path']) ?>" class="w-100"
                                    alt="<?= htmlspecialchars($post['title']) ?>">
                            <?php else: ?>
                                <video controls class="w-100">
                                    <source src="/doctor/admin/<?= htmlspecialchars($post['media_path']) ?>" type="video/mp4">
                                </video>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Dynamic Modular Section Rendering Engine -->
                    <div class="article-body" id="articleBody">
                        <?php
                        try {
                            $stmt_secs = $pdo->prepare("SELECT * FROM blog_sections WHERE blog_id = ? AND status = 'active' ORDER BY sort_order ASC");
                            $stmt_secs->execute([$post_id]);
                            $sections = $stmt_secs->fetchAll();
                        } catch (PDOException $e) {
                            error_log("Database Error (blog_sections): " . $e->getMessage());
                            $sections = [];
                        }

                        if (!empty($sections)):
                            foreach ($sections as $sec): ?>
                                <div class="content-block mb-4">
                                    <?php if (!empty($sec['section_title'])): ?>
                                        <h2 class="fw-bold text-dark mb-3"><?= htmlspecialchars($sec['section_title']) ?></h2>
                                    <?php endif; ?>

                                    <?php if ($sec['section_type'] == 'text'): ?>
                                        <div class="text-content leading-relaxed text-muted">
                                            <?= nl2br(htmlspecialchars($sec['section_content'])) ?>
                                        </div>
                                    <?php elseif ($sec['section_type'] == 'tip'): ?>
                                        <div class="medical-tip-box shadow-sm">
                                            <h6 class="fw-bold text-danger mb-2"><i class="fas fa-stethoscope me-2"></i> Clinical Advice
                                            </h6>
                                            <p class="mb-0 small text-dark"><?= nl2br(htmlspecialchars($sec['section_content'])) ?></p>
                                        </div>
                                    <?php elseif ($sec['section_type'] == 'faq'): ?>
                                        <div class="faq-inline-box p-4 border rounded-4 bg-light mb-3">
                                            <h6 class="fw-bold text-primary mb-2"><i class="fas fa-comment-dots me-2"></i> Common
                                                Question</h6>
                                            <div class="small text-muted"><?= nl2br(htmlspecialchars($sec['section_content'])) ?></div>
                                        </div>
                                    <?php elseif ($sec['section_type'] == 'image' && !empty($sec['media_path'])): ?>
                                        <div class="modular-image text-center my-4">
                                            <img src="/doctor/admin/<?= htmlspecialchars($sec['media_path']) ?>"
                                                class="img-fluid rounded-4 shadow-sm"
                                                alt="<?= htmlspecialchars($sec['section_title'] ?? '') ?>">
                                        </div>
                                    <?php elseif ($sec['section_type'] == 'video' && !empty($sec['media_path'])): ?>
                                        <div class="modular-video my-4">
                                            <video controls class="w-100 rounded-4 shadow-sm">
                                                <source src="/doctor/admin/<?= htmlspecialchars($sec['media_path']) ?>"
                                                    type="video/mp4">
                                            </video>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach;
                        else: ?>
                            <div class="text-content leading-relaxed text-muted">
                                <?= nl2br(htmlspecialchars($post['description'])) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Medical Expert Trust Bar -->
                    <div class="post-footer-trust mt-5 pt-5 border-top">
                        <div class="row align-items-center">
                            <div class="col-md-2 text-center">
                                <div class="dr-profile-mini mx-auto"
                                    style="width:60px;height:60px;background:var(--primary);color:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:24px;">
                                    <?= substr($dr_name, 0, 1) ?>
                                </div>
                            </div>
                            <div class="col-md-7">
                                <h6 class="fw-bold mb-1">Medically Verified by Dr. <?= htmlspecialchars($dr_name) ?></h6>
                                <p class="x-small text-muted mb-0"><?= htmlspecialchars($dr_qual) ?>. Clinical lead
                                    dedicated to evidence-based women's health and empowerment.</p>
                            </div>
                            <div class="col-md-3 text-end">
                                <a href="/doctor/appointment.html"
                                    class="btn btn-outline-primary btn-sm rounded-pill px-4">Book Clinical Consultation</a>
                            </div>
                        </div>
                    </div>
                </article>

                <!-- Engagement Tools -->
                <div class="interaction-container mt-4">
                    <div class="reaction-bar shadow-none border bg-white rounded-4 p-4 d-flex gap-3 justify-content-center">
                        <span class="fw-bold align-self-center x-small text-muted me-3">HELPFUL?</span>
                        <button class="reaction-btn" onclick="react('helpful', this)">👍 <span
                                class="count"><?= $reaction_counts['helpful'] ?></span></button>
                        <button class="reaction-btn" onclick="react('informative', this)">🧠 <span
                                class="count"><?= $reaction_counts['informative'] ?></span></button>
                        <button class="reaction-btn" onclick="react('like', this)">❤️ <span
                                class="count"><?= $reaction_counts['like'] ?></span></button>
                    </div>
                </div>

                <!-- AI Recommendations Hub -->
                <?php
                $recs = [];
                if (class_exists('\App\AI\AIHelper')) {
                    try {
                        $recs = \App\AI\AIHelper::getRecommendations($pdo, $post_id, $post['focus_keyword'], $post['category']);
                    } catch (Exception $e) {
                        error_log("AI Recommendation Error: " . $e->getMessage());
                    }
                }
                if ($recs): ?>
                    <div class="mt-5 mb-5">
                        <h5 class="fw-bold mb-4"><i class="fas fa-magic text-primary me-2"></i> Further Clinical Reading</h5>
                        <div class="row g-4">
                            <?php foreach ($recs as $rec): ?>
                                <div class="col-md-6">
                                    <a href="/doctor/blog/<?= $rec['slug'] ?>" class="text-decoration-none">
                                        <div class="card h-100 border-0 shadow-sm p-4 rounded-4 bg-white"
                                            style="transition:transform 0.3s ease;">
                                            <span class="x-small text-primary fw-bold mb-2 d-block">RELATED TOPIC</span>
                                            <h6 class="fw-bold text-dark mb-1 h5"><?= htmlspecialchars($rec['title']) ?></h6>
                                            <p class="text-muted x-small mb-0 mt-2">
                                                <?= substr(strip_tags($rec['meta_description']), 0, 100) ?>...
                                            </p>
                                        </div>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- FAQ Section -->
                <?php if ($faqs): ?>
                    <section class="faq-section" id="faq-sec">
                        <h3 class="fw-bold mb-4"><i class="fas fa-question-circle text-primary me-2"></i> Frequently Asked
                            Questions</h3>
                        <div class="accordion accordion-flush" id="faqAccordion">
                            <?php foreach ($faqs as $i => $f): ?>
                                <div class="accordion-item border-bottom">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed fw-bold text-dark py-3" type="button"
                                            data-bs-toggle="collapse" data-bs-target="#faq<?= $i ?>">
                                            <?= htmlspecialchars($f['question']) ?>
                                        </button>
                                    </h2>
                                    <div id="faq<?= $i ?>" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                        <div class="accordion-body text-muted leading-relaxed">
                                            <?= nl2br(htmlspecialchars($f['answer'])) ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <!-- Professional Review & Rating System -->
                <section class="mt-5 pt-4 border-top" id="reviews-section">
                    <?php
                    // Fetch Average Rating
                    $avg_stmt = $pdo->prepare("SELECT AVG(rating) as avg, COUNT(*) as total FROM blog_reviews WHERE blog_id = ? AND status = 'approved' AND parent_id IS NULL");
                    $avg_stmt->execute([$post_id]);
                    $rating_stats = $avg_stmt->fetch();
                    $avg_score = round($rating_stats['avg'] ?? 0, 1);
                    $total_reviews = $rating_stats['total'] ?? 0;

                    // Fetch Approved Reviews (Standard nested system)
                    $review_stmt = $pdo->prepare("SELECT * FROM blog_reviews WHERE blog_id = ? AND status = 'approved' ORDER BY created_at DESC");
                    $review_stmt->execute([$post_id]);
                    $all_reviews = $review_stmt->fetchAll();

                    $reviews_by_parent = [];
                    foreach ($all_reviews as $r) {
                        $pid = $r['parent_id'] ?: 0;
                        $reviews_by_parent[$pid][] = $r;
                    }
                    ?>

                    <div class="row g-4 mb-5">
                        <div class="col-md-4">
                            <div class="avg-rating-box h-100 d-flex flex-column justify-content-center">
                                <div class="avg-score"><?= $avg_score ?></div>
                                <div class="star-rating my-2 fs-5">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i
                                            class="<?= $i <= $avg_score ? 'fas' : ($i - 0.5 <= $avg_score ? 'fas fa-star-half-alt' : 'far') ?> fa-star"></i>
                                    <?php endfor; ?>
                                </div>
                                <div class="text-muted small fw-bold uppercase"><?= $total_reviews ?> PATIENT REVIEWS</div>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="review-form-container">
                                <h5 class="fw-bold mb-3">Leave a Clinical Review</h5>
                                <form id="reviewForm">
                                    <input type="hidden" name="blog_id" value="<?= $post_id ?>">
                                    <input type="hidden" name="rating" id="selectedRating" value="5">

                                    <div class="mb-3">
                                        <label class="small fw-bold text-muted mb-2">YOUR RATING</label>
                                        <div class="rating-input d-flex gap-2">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star" data-value="<?= $i ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <input type="text" name="name" class="form-control" placeholder="Full Name"
                                                required>
                                        </div>
                                        <div class="col-md-6">
                                            <input type="email" name="email" class="form-control"
                                                placeholder="Email Address" required>
                                        </div>
                                        <div class="col-12">
                                            <input type="text" name="review_title" class="form-control"
                                                placeholder="Review Title (e.g. Grateful for the advice)">
                                        </div>
                                        <div class="col-12">
                                            <textarea name="review_message" class="form-control" rows="3"
                                                placeholder="Share your thoughts or questions..." required></textarea>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-primary px-4 fw-bold">Submit
                                                Review</button>
                                        </div>
                                    </div>
                                    <div id="reviewMsg" class="mt-3 small"></div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="reviews-list">
                        <h5 class="fw-bold mb-4">Patient Experiences (<?= $total_reviews ?>)</h5>
                        <?php
                        function renderReviews($parentId, $data, $pdo)
                        {
                            if (!isset($data[$parentId]))
                                return;
                            foreach ($data[$parentId] as $row):
                                ?>
                                <div class="review-card p-4 <?= $parentId > 0 ? 'nested-reply' : '' ?>">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div class="d-flex gap-3 align-items-center">
                                            <div class="avatar-initial"><?= strtoupper(substr($row['name'], 0, 1)) ?></div>
                                            <div>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($row['name']) ?></div>
                                                <div class="text-muted" style="font-size: 11px;">
                                                    <?= date('M d, Y', strtotime($row['created_at'])) ?></div>
                                            </div>
                                        </div>
                                        <?php if ($row['rating']): ?>
                                            <div class="star-rating">
                                                <?php for ($i = 1; $i <= 5; $i++)
                                                    echo ($i <= $row['rating'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>'); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($row['review_title']): ?>
                                        <h6 class="fw-bold text-dark mb-2"><?= htmlspecialchars($row['review_title']) ?></h6>
                                    <?php endif; ?>

                                    <p class="text-muted small mb-3"><?= nl2br(htmlspecialchars($row['review_message'])) ?></p>

                                    <div class="d-flex gap-3 align-items-center">
                                        <span class="btn-reply" onclick="toggleReplyForm(<?= $row['id'] ?>)"><i
                                                class="fas fa-reply me-1"></i> Reply</span>
                                    </div>

                                    <!-- Inline Reply Form -->
                                    <div class="reply-form-inline" id="reply-form-<?= $row['id'] ?>">
                                        <form onsubmit="submitReply(event, <?= $row['id'] ?>)">
                                            <input type="hidden" name="blog_id" value="<?= $row['blog_id'] ?>">
                                            <input type="hidden" name="parent_id" value="<?= $row['id'] ?>">
                                            <div class="row g-2">
                                                <div class="col-md-6"><input type="text" name="name"
                                                        class="form-control form-control-sm" placeholder="Name" required></div>
                                                <div class="col-md-6"><input type="email" name="email"
                                                        class="form-control form-control-sm" placeholder="Email" required></div>
                                                <div class="col-12"><textarea name="review_message"
                                                        class="form-control form-control-sm" rows="2" placeholder="Write a reply..."
                                                        required></textarea></div>
                                                <div class="col-12 text-end">
                                                    <button type="submit" class="btn btn-primary btn-sm">Post Reply</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>

                                    <?php renderReviews($row['id'], $data, $pdo); ?>
                                </div>
                                <?php
                            endforeach;
                        }
                        renderReviews(0, $reviews_by_parent, $pdo);
                        ?>
                    </div>
                </section>
                </article>
            </main>

            <!-- Sidebar -->
            <aside class="sidebar-column">
                <div class="sticky-top" style="top: 100px;">
                    <div class="card border-0 shadow-sm p-4 rounded-4 text-center mb-4">
                        <div class="dr-avatar bg-primary text-white mx-auto mb-3"><?= substr($dr_name, 0, 1) ?></div>
                        <h6 class="fw-bold mb-1">Dr. <?= htmlspecialchars($dr_name) ?></h6>
                        <p class="x-small text-muted mb-3"><?= htmlspecialchars($dr_qual) ?></p>
                        <a href="/doctor/appointment.html" class="btn btn-primary btn-sm w-100 rounded-pill">Book
                            Consultation</a>
                    </div>

                    <div class="newsletter-box shadow-sm">
                        <h6 class="fw-bold mb-2"><i class="fas fa-envelope-open-text me-2"></i> Stay Updated</h6>
                        <p class="x-small opacity-75 mb-3">Join 500+ readers getting clinical health tips weekly.</p>
                        <form id="subscribeForm">
                            <input type="hidden" name="action" value="subscribe">
                            <input type="email" name="email" class="form-control form-control-sm mb-2"
                                placeholder="Your Email" required>
                            <button type="submit" class="btn btn-light btn-sm w-100 fw-bold">Subscribe</button>
                        </form>
                        <div id="subMsg" class="mt-2 x-small"></div>
                    </div>
                </div>
            </aside>
        </div>

    <?php else: ?>
        <!-- Premium Blog Directory Header -->
        <section class="blog-hero py-5" style="background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);">
            <div class="container text-center py-4">
                <span
                    class="badge bg-primary-subtle text-primary border-0 rounded-pill px-3 py-2 mb-3 fw-bold x-small shadow-sm">CLINICAL
                    EXCELLENCE</span>
                <h1 class="fw-bold text-dark display-5 mb-3">Healthcare & Wellness Hub</h1>
                <p class="text-muted lead max-w-2xl mx-auto mb-4" style="max-width: 600px;">Evidence-based health insights
                    and expert clinical guidance curated by Dr. Shahila Ameer.</p>

                <!-- Search & Filters -->
                <div class="row justify-content-center">
                    <div class="col-md-8 mx-auto">
                        <form method="GET" action="/doctor/blog.php"
                            class="bg-white p-2 rounded-pill shadow-sm d-flex gap-2 border">
                            <select name="category"
                                class="form-select border-0 shadow-none bg-light rounded-pill w-auto px-4 fw-bold text-muted small"
                                onchange="this.form.submit()">
                                <option value="">All Categories</option>
                                <option value="general" <?= (isset($_GET['category']) && $_GET['category'] == 'general') ? 'selected' : '' ?>>General</option>
                                <option value="pregnancy" <?= (isset($_GET['category']) && $_GET['category'] == 'pregnancy') ? 'selected' : '' ?>>Pregnancy</option>
                                <option value="gynecology" <?= (isset($_GET['category']) && $_GET['category'] == 'gynecology') ? 'selected' : '' ?>>Gynecology</option>
                                <option value="nutrition" <?= (isset($_GET['category']) && $_GET['category'] == 'nutrition') ? 'selected' : '' ?>>Nutrition</option>
                            </select>
                            <input type="text" name="q" class="form-control border-0 shadow-none px-3"
                                placeholder="Search conditions, tips, treatments..."
                                value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                            <button class="btn btn-primary rounded-pill px-4" type="submit"><i
                                    class="fas fa-search"></i></button>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        <!-- Dynamic Blog Listing -->
        <section class="container my-5 py-4">
            <div class="row g-4">
                <?php foreach ($blogs as $row):
                    $reading_mins = max(1, ceil(str_word_count(strip_tags($row['description'])) / 200));
                    ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden"
                            style="transition: transform 0.3s ease, box-shadow 0.3s ease; cursor:pointer;"
                            onmouseover="this.style.transform='translateY(-5px)';this.style.boxShadow='0 10px 20px rgba(0,0,0,0.1)';"
                            onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 2px 5px rgba(0,0,0,0.05)';">
                            <!-- Media Container -->
                            <div class="position-relative">
                                <?php if ($row['media_path']): ?>
                                    <?php if ($row['media_type'] == 'image'): ?>
                                        <img src="/doctor/admin/<?= htmlspecialchars($row['media_path']) ?>" class="card-img-top w-100"
                                            alt="<?= htmlspecialchars($row['title']) ?>" style="height:220px; object-fit:cover;">
                                    <?php else: ?>
                                        <video class="w-100" style="height:220px; object-fit:cover;" muted>
                                            <source src="/doctor/admin/<?= htmlspecialchars($row['media_path']) ?>">
                                        </video>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="bg-light d-flex align-items-center justify-content-center text-primary"
                                        style="height:220px; font-size: 3rem; opacity: 0.1;"><i class="fas fa-heartbeat"></i></div>
                                <?php endif; ?>
                                <!-- floating category badge -->
                                <div class="position-absolute top-0 end-0 m-3">
                                    <span
                                        class="badge bg-white text-primary shadow-sm rounded-pill px-3 py-2 fw-bold x-small uppercase"><?= htmlspecialchars($row['category']) ?></span>
                                </div>
                            </div>

                            <!-- Card Body -->
                            <div class="card-body p-4 d-flex flex-column">
                                <div class="d-flex align-items-center mb-3 text-muted x-small gap-3 fw-bold">
                                    <span><i class="far fa-calendar-alt text-primary me-1"></i>
                                        <?= date('M d, Y', strtotime($row['published_at'])) ?></span>
                                    <span><i class="far fa-clock text-primary me-1"></i> <?= $reading_mins ?> min read</span>
                                </div>

                                <h5 class="card-title fw-bold mb-3 h5 text-dark" style="line-height:1.4;">
                                    <a href="/doctor/blog/<?= htmlspecialchars($row['slug']) ?>"
                                        class="text-dark text-decoration-none stretched-link"><?= htmlspecialchars($row['title']) ?></a>
                                </h5>

                                <p class="card-text text-muted small mb-4" style="line-height: 1.6;">
                                    <?= substr(strip_tags($row['description']), 0, 110) ?>...
                                </p>

                                <!-- Trust Footer -->
                                <div class="mt-auto d-flex justify-content-between align-items-center pt-3 border-top">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm"
                                            style="width: 32px; height: 32px; font-size: 14px;">
                                            <?= substr($dr_name, 0, 1) ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold x-small text-dark mb-0 leading-none">Dr.
                                                <?= htmlspecialchars($dr_name) ?>
                                            </div>
                                            <div class="text-muted text-nowrap" style="font-size: 10px;">Clinical Expert</div>
                                        </div>
                                    </div>
                                    <div class="text-primary x-small fw-bold">READ <i class="fas fa-arrow-right ms-1"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if (empty($blogs)): ?>
                    <div class="col-12 text-center py-5">
                        <div class="text-muted display-1 mb-3"><i class="far fa-folder-open"></i></div>
                        <h3 class="fw-bold text-dark">No contents found.</h3>
                        <p class="text-muted">Try adjusting your filters or search keywords.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <div id="footer-placeholder"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // 1. Reading Progress & TOC
        window.onscroll = function () {
            let winScroll = document.body.scrollTop || document.documentElement.scrollTop;
            let height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            let scrolled = (winScroll / height) * 100;
            document.getElementById("readingProgress").style.width = scrolled + "%";
        };

        document.addEventListener('DOMContentLoaded', () => {
            const article = document.getElementById('articleBody');
            const tocList = document.getElementById('postTOC');

            if (article && tocList) {
                const headings = article.querySelectorAll('h2, h3');
                if (headings.length === 0) {
                    const tocCard = document.querySelector('.toc-card');
                    if (tocCard) tocCard.style.display = 'none';
                    return;
                }

                headings.forEach((h, i) => {
                    const id = 'guide-sec-' + i;
                    h.id = id;
                    const li = document.createElement('li');
                    const level = h.tagName.toLowerCase() === 'h3' ? 'ms-3 small' : 'fw-bold';
                    li.className = 'mb-2';
                    li.innerHTML = `<a href="#${id}" class="toc-link text-decoration-none text-muted ${level}" style="transition:0.3s; display:block; border-left:2px solid transparent; padding-left:10px;">${h.innerText}</a>`;
                    tocList.appendChild(li);
                });

                // Scrollspy implementation
                const tocLinks = document.querySelectorAll('.toc-link');
                const observerOptions = {
                    root: null,
                    rootMargin: '0px 0px -80% 0px',
                    threshold: 0
                };

                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            tocLinks.forEach(link => {
                                link.classList.remove('active', 'text-primary', 'fw-bold');
                                link.style.borderLeftColor = 'transparent';
                                if (link.getAttribute('href') === '#' + entry.target.id) {
                                    link.classList.add('active', 'text-primary', 'fw-bold');
                                    link.style.borderLeftColor = '#1080a2';
                                }
                            });
                        }
                    });
                }, observerOptions);

                headings.forEach(h => observer.observe(h));
            }
        });

        // 2. Engagement AJAX (Reactions, Comments, Subscriptions)
        async function apiCall(formData) {
            const response = await fetch('/doctor/ajax_engagement.php', {
                method: 'POST',
                body: formData
            });
            return await response.json();
        }

        async function react(type, btn) {
            if (btn.classList.contains('active')) return;
            const formData = new FormData();
            formData.append('action', 'react');
            formData.append('type', type);
            formData.append('blog_id', '<?= $post_id ?? 0 ?>');

            const res = await apiCall(formData);
            if (res.success) {
                btn.classList.add('active');
                btn.querySelector('.count').innerText = res.count;
            } else {
                alert(res.message);
            }
        }

        document.getElementById('subscribeForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            const res = await apiCall(new FormData(this));
            const msg = document.getElementById('subMsg');
            msg.innerText = res.message;
            msg.className = 'mt-2 x-small ' + (res.success ? 'text-white' : 'text-warning');
            if (res.success) this.reset();
        });

        // 3. Review System Logic
        const starBtns = document.querySelectorAll('.rating-input i');
        const starInput = document.getElementById('selectedRating');

        starBtns.forEach(btn => {
            btn.addEventListener('click', function () {
                const val = this.dataset.value;
                starInput.value = val;
                starBtns.forEach(b => b.classList.toggle('active', b.dataset.value <= val));
            });
            // Init default
            if (btn.dataset.value <= starInput.value) btn.classList.add('active');
        });

        function toggleReplyForm(id) {
            const form = document.getElementById('reply-form-' + id);
            form.style.display = form.style.display === 'block' ? 'none' : 'block';
        }

        async function submitReview(formData) {
            const res = await fetch('/doctor/submit_review.php', {
                method: 'POST',
                body: formData
            });
            return await res.json();
        }

        document.getElementById('reviewForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            const res = await submitReview(new FormData(this));
            const msg = document.getElementById('reviewMsg');
            msg.innerText = res.message;
            msg.className = 'mt-3 small ' + (res.success ? 'text-success' : 'text-danger');
            if (res.success) this.reset();
        });

        async function submitReply(e, parentId) {
            e.preventDefault();
            const res = await submitReview(new FormData(e.target));
            alert(res.message);
            if (res.success) e.target.reset();
            toggleReplyForm(parentId);
        }

        fetch('/doctor/footer.html').then(r => r.text()).then(html => document.getElementById('footer-placeholder').innerHTML = html);
    </script>
</body>

</html>