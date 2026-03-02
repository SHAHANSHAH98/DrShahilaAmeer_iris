<?php
require 'admin/config.php';

$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';
if (!$slug) {
    include '404.php';
    exit;
}

// Fetch Landing Page Data
$stmt = $pdo->prepare("SELECT p.*, l.* FROM location_pages p JOIN locations l ON p.location_id = l.id WHERE p.slug = ? AND p.status = 'published'");
$stmt->execute([$slug]);
$page = $stmt->fetch();

if (!$page) {
    include '404.php';
    exit;
}

// Fetch Location Reviews
$rev_stmt = $pdo->prepare("SELECT * FROM reviews WHERE location_id = ? AND status = 'active' ORDER BY created_at DESC");
$rev_stmt->execute([$page['location_id']]);
$location_reviews = $rev_stmt->fetchAll();

// Calculate Aggregate Rating
$avg_rating = 5.0;
$rev_count = count($location_reviews);
if ($rev_count > 0) {
    $sum = 0;
    foreach ($location_reviews as $r) $sum += $r['rating'];
    $avg_rating = round($sum / $rev_count, 1);
}

// SEO Meta
$meta_title = $page['meta_title'] ?: $page['page_title'];
$meta_desc = $page['meta_description'];
$canonical = "https://{$_SERVER['HTTP_HOST']}/doctor/{$page['slug']}";

// Dynamic NAP Data
$clinic_name = $page['clinic_name'];
$full_address = "{$page['address']}, {$page['city']}, {$page['state']} {$page['postal_code']}";
$phone = $page['phone'];
$wa_link = "https://wa.me/" . preg_replace('/[^0-9]/', '', $page['whatsapp_number']);
$maps_link = "https://www.google.com/maps/search/?api=1&query=" . urlencode($full_address);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($meta_title) ?></title>
    <meta name="description" content="<?= htmlspecialchars($meta_desc) ?>">
    <link rel="canonical" href="<?= $canonical ?>">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <script src="/doctor/navbar.js" defer></script>

    <!-- JSON-LD Local Business Schema -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@graph": [
            {
                "@type": "MedicalBusiness",
                "@id": "<?= $canonical ?>#clinic",
                "name": "<?= htmlspecialchars($clinic_name) ?>",
                "address": {
                    "@type": "PostalAddress",
                    "streetAddress": "<?= htmlspecialchars($page['address']) ?>",
                    "addressLocality": "<?= htmlspecialchars($page['city']) ?>",
                    "addressRegion": "<?= htmlspecialchars($page['state']) ?>",
                    "postalCode": "<?= htmlspecialchars($page['postal_code']) ?>",
                    "addressCountry": "IN"
                },
                "telephone": "<?= htmlspecialchars($phone) ?>",
                "geo": {
                    "@type": "GeoCoordinates",
                    "latitude": "<?= $page['latitude'] ?>",
                    "longitude": "<?= $page['longitude'] ?>"
                },
                "openingHoursSpecification": {
                    "@type": "OpeningHoursSpecification",
                    "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"],
                    "opens": "10:00",
                    "closes": "20:00"
                },
                <?php if ($rev_count > 0): ?>
                "aggregateRating": {
                    "@type": "AggregateRating",
                    "ratingValue": "<?= $avg_rating ?>",
                    "reviewCount": "<?= $rev_count ?>"
                },
                <?php endif; ?>
                "url": "<?= $canonical ?>"
            },
            {
                "@type": "Physician",
                "name": "Dr. Shahila Ameer",
                "image": "https://<?= $_SERVER['HTTP_HOST'] ?>/doctor/images/doctor.jpg",
                "medicalSpecialty": "Obstetrics and Gynecology",
                "memberOf": { "@id": "<?= $canonical ?>#clinic" }
            }
        ]
    }
    </script>

    <style>
        .loc-hero { background: linear-gradient(rgba(16, 128, 162, 0.9), rgba(16, 128, 162, 0.9)), url('images/home/clinic-bg.jpg'); background-size: cover; padding: 100px 0; color: #fff; text-align: center; }
        .nap-card { border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.1); margin-top: -50px; background: #fff; }
        .loc-content h2, .loc-content h3 { color: #1080a2; font-weight: 700; margin-top: 40px; }
        .loc-content p { color: #4a5568; line-height: 1.8; font-size: 1.1rem; }
        .action-btn { padding: 15px 30px; border-radius: 50px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 10px; transition: transform 0.2s; }
        .action-btn:hover { transform: translateY(-3px); color: #fff; }
    </style>
</head>
<body>
    <div id="navbar-placeholder"></div>

    <header class="loc-hero">
        <div class="container">
            <h1 class="display-4 fw-bold mb-3"><?= htmlspecialchars($page['page_title']) ?></h1>
            <div class="d-flex justify-content-center gap-3 align-items-center">
                <div class="text-warning">
                    <?php for($i=1; $i<=5; $i++): ?>
                        <i class="<?= $i <= floor($avg_rating) ? 'fas' : 'far' ?> fa-star"></i>
                    <?php endfor; ?>
                    <span class="ms-2 text-white fw-bold"><?= $avg_rating ?>/5 (<?= $rev_count ?> Reviews)</span>
                </div>
            </div>
        </div>
    </header>

    <main class="container my-5">
        <div class="row">
            <div class="col-lg-8">
                <div class="loc-content mb-5">
                    <?= $page['content'] ?>
                </div>

                <div class="card p-4 border-0 shadow-sm rounded-4 mb-5" style="background: #f0f9ff;">
                    <h4 class="fw-bold mb-3 text-primary">Why Choose Dr. Shahila Ameer in <?= htmlspecialchars($page['city']) ?>?</h4>
                    <p class="mb-0">With over 15 years of clinical excellence, Dr. Shahila provides compassionate gynecological care and pregnancy support. Our <?= htmlspecialchars($page['city']) ?> facility is equipped with modern diagnostic tools to ensure the best outcomes for our patients.</p>
                </div>

                <?php if ($page['map_embed_code']): ?>
                <div class="rounded-4 overflow-hidden mb-5 border shadow-sm">
                    <?= $page['map_embed_code'] ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-4">
                <div class="card nap-card p-4 sticky-top" style="top: 100px;">
                    <h5 class="fw-bold mb-4 border-bottom pb-2">Clinic Information</h5>
                    <div class="mb-4">
                        <small class="text-muted d-block uppercase mb-1">Clinic Name</small>
                        <h6 class="fw-bold"><?= htmlspecialchars($clinic_name) ?></h6>
                    </div>
                    <div class="mb-4">
                        <small class="text-muted d-block uppercase mb-1">Address</small>
                        <p class="mb-0 small fw-medium"><?= htmlspecialchars($full_address) ?></p>
                    </div>
                    <div class="mb-4">
                        <small class="text-muted d-block uppercase mb-1">Contact Details</small>
                        <div class="d-grid gap-2 mt-2">
                            <a href="tel:<?= $phone ?>" class="action-btn bg-primary text-white btn-sm">
                                <i class="fas fa-phone"></i> <?= $phone ?>
                            </a>
                            <a href="<?= $wa_link ?>" target="_blank" class="action-btn bg-success text-white btn-sm">
                                <i class="fab fa-whatsapp"></i> Chat on WhatsApp
                            </a>
                        </div>
                    </div>
                    <div class="mb-4">
                        <small class="text-muted d-block uppercase mb-1">Clinic Hours</small>
                        <p class="mb-0 small"><i class="far fa-clock me-1"></i> <?= htmlspecialchars($page['working_hours']) ?></p>
                    </div>
                    <a href="<?= $maps_link ?>" target="_blank" class="btn btn-outline-primary w-100 rounded-pill fw-bold">
                        <i class="fas fa-directions me-2"></i> Get Directions
                    </a>
                </div>
            </div>
        </div>
    </main>

    <div id="footer-placeholder"></div>
    <script>fetch('/doctor/footer.html').then(r => r.text()).then(html => document.getElementById('footer-placeholder').innerHTML = html);</script>
</body>
</html>
