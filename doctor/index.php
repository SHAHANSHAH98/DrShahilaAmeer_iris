<?php
require 'admin/config.php';

// Fetch dynamic blog contents for home page (limit 2)
$stmt = $pdo->query("SELECT * FROM contents WHERE status = 'published' AND published_at <= NOW() ORDER BY published_at DESC LIMIT 2");
$homeBlogs = $stmt->fetchAll();


// Fetch dynamic reviews for home page (limit 3)
$stmtReviews = $pdo->query("SELECT * FROM reviews ORDER BY created_at DESC LIMIT 3");
$homeReviews = $stmtReviews->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dr. Shahila Ameer - MedicalPress</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="index.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <script src="navbar.js" defer></script>
</head>
<body>

    <div id="navbar-placeholder"></div>

    <!-- hero section -->
    <section class="hero-section">
        <div class="hero-content">
            <h1>Dr. <span></span><br><span>Shahila Ameer</span> <div class="plus-icon">+</div></h1>
            <p>Specialist Obstetrics & Gynaecology
                <br> Dubai <br> <br> Language: English, Urdu, Hindi
            </p>
            <a href="#" class="read-more-btn">Read More</a>
        </div>

        <img src="images/home/hero.png" alt="Doctor" class="doctor-image">
    </section>

    <section>
        <div class="appointment-bar">
            <div class="appointment-tab">Make an Appointment</div>
            
            <div class="form-row">
                <div class="form-group"><input type="text" placeholder="Name"></div>
                <div class="form-group"><input type="text" placeholder="Phone Number"></div>
                <div class="form-group"><input type="email" placeholder="Email Address"></div>
                <div class="form-group"><input type="text" placeholder="Appointment Date"></div>
            </div>

            <div class="message-row">
                <input type="text" placeholder="Message" style="background:none; border:none; color:white; flex:1; outline:none;">
                <button class="send-btn">SEND</button>
            </div>
        </div>
    </section>

    <!-- about section -->

<section class="about-section">
    <div class="about-container">
        
        <div class="about-content">
            <span class="sub-label">About</span>
            <h2 class="main-heading">Doctor <br> Shahila Ameer</h2>
            
            <div class="description">
                <p>Dr Shahila is a Specialist Obstetrics and Gynaecology, delivering quality care to all women.
She has over 20 years of experience in her field, including 10 years in UAE. She has extensive experience in management of all types of pregnancies, labor and delivery, and both surgical and medical management of gynecological disorders. She completed her MBBS from LUMHS Pakistan and started postgraduate training in Obstetrics and Gynaecology. She obtained the membership of the Royal College of Obstetrics and Gynaecology from London (UK) .She has been actively involved in training the postgraduate trainees and is certified examiner of MRCOG – UK.</p>
            </div>

            <div class="stats-row">
                <div class="stat-item">
                    <span class="stat-number">208+</span>
                    <span class="stat-label">Digital Laboratory</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">35M</span>
                    <span class="stat-label">Happy Customer</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">100%</span>
                    <span class="stat-label">Satisfaction Rate</span>
                </div>
            </div>

            <div class="action-row">
                <a href="#" class="more-btn">More About Us</a>
                <div class="phone-info">
                    <span class="phone-icon">📞</span>
                    <span class="phone-number">+098 (652) 2365</span>
                </div>
            </div>
        </div>

        <div class="about-images">
            <div class="left-stack">
                <img style="height: 210px;" src="images/home/9.jpeg" alt="Doctor Consultation" class="img-small">
                
                <div class="img-wrapper-video">
                    <img style="height: 210px;" src="images/home/1.jpeg" alt="Laboratory" class="img-small">
                    <!-- <div class="play-overlay">▶</div> -->
                </div>

                <!-- <img src="images/1.jpeg" alt="Medical Team" class="img-small"> -->
            </div>
            <div class="right-stack">
                <img src="images/home/main.webp" alt="Patient Care" class="img-tall">
            </div>
        </div>

    </div>
</section>

    <!-- services -->

    <section class="services-section">
    <div class="services-header">
        <div class="plus-icon">+</div>
        <h2>Our Medical Services</h2>
        <p>Lorem ipsum dolor sit amet, consectetuer adipiscing elit sed diam nonummy nibh euismod tincidunt ut laoreet dolore magna aliquam erat volutpat.</p>
    </div>

    <div class="services-grid">
        <div class="service-card">
            <div class="card-image">
                <img src="images/home/pregnancy care.png" alt="Dental Care">
            </div>
            <div class="card-content">
                <h3>Pregnancy Care & Antenatal</h3>
                <p>Care of pregnant women including high risk cases from early pregnancy until delivery.</p>
                <a href="#" class="read-more-link">Read More</a>
            </div>
        </div>

        <div class="service-card">
            <div class="card-image">
                <img src="https://images.unsplash.com/photo-1579684385127-1ef15d508118?auto=format&fit=crop&q=80&w=800" alt="Blood Bank">
            </div>
            <div class="card-content">
                <h3>High-Risk Pregnancy Management</h3>
                <p>Management of labour including Normal vaginal delivery, Vaginal delivery after cesarean section, instrumental deliveries and cesarean sections.</p>
                <a href="#" class="read-more-link">Read More</a>
            </div>
        </div>

        <div class="service-card">
            <div class="card-image">
                <img src="images/home/post delievery.png" alt="Health Checkup">
            </div>
            <div class="card-content">
                <h3>Post-Delivery Care</h3>
                <p>Post delivery care, Mother recovery monitoring, Breastfeeding support, Postnatal checkups, Family planning guidance</p>
                <a href="#" class="read-more-link">Read More</a>
            </div>
        </div>

        <div class="service-card">
            <div class="card-image">
                <img src="images/home/treatment.png" alt="Health Checkup">
            </div>
            <div class="card-content">
                <h3>Infertility Evaluation & Treatment</h3>
                <p>Post delivery care, Mother recovery monitoring, Breastfeeding support, Postnatal checkups, Family planning guidance</p>
                <a href="#" class="read-more-link">Read More</a>
            </div>
        </div>

        <div class="service-card">
            <div class="card-image">
                <img src="images/home/disorder.png" alt="Health Checkup">
            </div>
            <div class="card-content">
                <h3>Menstrual & Hormonal Disorders</h3>
                <p>Irregular periods, Heavy bleeding, PCOS management, Hormonal imbalance treatment</p>
                <a href="#" class="read-more-link">Read More</a>
            </div>
        </div>

        <div class="service-card">
            <div class="card-image">
                <img src="images/home/surgery.png" alt="Health Checkup">
            </div>
            <div class="card-content">
                <h3>Gynecological Surgeries</h3>
                <p>Laparoscopic surgeries, Hysteroscopy procedures, Minimally invasive surgeries, Surgical treatment of gynecological problems</p>
                <a href="#" class="read-more-link">Read More</a>
            </div>
        </div>

        <div class="service-card">
            <div class="card-image">
                <img src="https://images.unsplash.com/photo-1581091226825-a6a2a5aee158?auto=format&fit=crop&q=80&w=800" alt="Health Checkup">
            </div>
            <div class="card-content">
                <h3>Cancer Screening & Prevention</h3>
                <p>Pap smear testing, Colposcopy, Early detection of gynecological cancers, Preventive counseling</p>
                <a href="#" class="read-more-link">Read More</a>
            </div>
        </div>

        <div class="service-card">
            <div class="card-image">
                <img src="images/home/Repair.png" alt="Health Checkup">
            </div>
            <div class="card-content">
                <h3>Vaginal Repair Procedures</h3>
                <p>Pelvic floor repair, Vaginal prolapse treatment, Post-delivery repair surgeries, Reconstructive procedures</p>
                <a href="#" class="read-more-link">Read More</a>
            </div>
        </div>

        <div class="service-card">
            <div class="card-image">
                <img src="images/home/gynee.png" alt="Health Checkup">
            </div>
            <div class="card-content">
                <h3>Adolescent Gynecology</h3>
                <p>Puberty-related problems, Irregular cycles in teenagers, Health education, Counseling and treatment</p>
                <a href="#" class="read-more-link">Read More</a>
            </div>
        </div>

    </div>
</section>

<!-- why choose us -->

<section class="why-choose-us">
    <div class="container">
        <div class="section-header">
            <span class="subtitle">Why Choose Us</span>
            <h2>WHY PATIENTS TRUST DR. SHAHILA AMEER</h2>
            <p>Providing expert, compassionate, and personalized women’s healthcare with a focus on safe motherhood and advanced gynecological treatment.</p>
        </div>

        <div class="content-wrapper">
            <div class="features-column">
                
                <div class="feature-block">
                    <div class="feature-icon">+</div>
                    <div class="feature-info">
                        <h3>EXPERIENCED OBSTETRICIAN & GYNECOLOGIST</h3>
                        <p>Dr. Shahila Ameer is a highly qualified Consultant Obstetrician & Gynecologist with extensive clinical experience in managing routine and high-risk pregnancies as well as complex gynecological conditions.</p>
                    </div>
                </div>

                <div class="feature-block">
                    <div class="feature-icon">+</div>
                    <div class="feature-info">
                        <h3>EXPERT IN HIGH-RISK PREGNANCY CARE</h3>
                        <p>Specialized care for complicated pregnancies including diabetes, hypertension, previous cesarean cases, and other maternal-fetal conditions with close monitoring and expert guidance.</p>
                    </div>
                </div>

                <div class="feature-block">
                    <div class="feature-icon">+</div>
                    <div class="feature-info">
                        <h3>COMPREHENSIVE WOMEN’S HEALTH SERVICES</h3>
                        <p>From menstrual disorders and infertility treatment to menopause care and cancer screening, a full range of gynecological services is provided under one roof.</p>
                    </div>
                </div>

                <div class="feature-block">
                    <div class="feature-icon">+</div>
                    <div class="feature-info">
                        <h3>ADVANCED SURGICAL EXPERTISE</h3>
                        <p>Skilled in modern gynecological procedures including laparoscopic surgeries, hysteroscopy, cesarean sections, and vaginal repair surgeries using safe and effective techniques.</p>
                    </div>
                </div>

            </div>

            <div class="image-column">
                <img src="images/home/why.jpeg" alt="Medical Office Corridor" class="feature-img">
            </div>
        </div>
    </div>
</section>

<!-- blogs section -->

<section class="blog-reviews-section">
    <div class="container">
        <div class="section-header">
            <span class="subtitle">Blogs & Reviews</span>
            <h2>Latest Health Articles & Patient Feedback</h2>
            <p>Stay informed with our latest medical insights and see what our patients have to say about their experience.</p>
        </div>

        <div class="split-layout">
            <div class="blog-column">
                <h3 class="column-title">Medical Blogs</h3>
                
                <?php foreach ($homeBlogs as $blog): ?>
                <article class="blog-card">
                    <div class="blog-img">
                        <?php if ($blog['media_type'] == 'image'): ?>
                            <img src="admin/<?= htmlspecialchars($blog['media_path']) ?>" alt="<?= htmlspecialchars($blog['title']) ?>">
                        <?php else: ?>
                            <div style="background:#eee; height:100px; display:flex; align-items:center; justify-content:center; color:#999;"><i class="fas fa-video"></i></div>
                        <?php endif; ?>
                    </div>
                    <div class="blog-info">
                        <span class="blog-date"><?= date('M d, Y', strtotime($blog['published_at'])) ?></span>
                        <h4><?= htmlspecialchars($blog['title']) ?></h4>
                        <p><?= htmlspecialchars(substr(strip_tags($blog['description']), 0, 80)) ?>...</p>
                        <a href="blog/<?= $blog['slug'] ?>" class="read-more">Read More</a>
                    </div>
                </article>
                <?php endforeach; ?>
                <?php if (empty($homeBlogs)): ?>
                    <p>No blogs published yet.</p>
                <?php endif; ?>
            </div>

            <div class="review-column">
                <h3 class="column-title">Patient Testimonials</h3>
                
                <?php foreach ($homeReviews as $review): ?>
                <div class="review-card">
                    <div class="review-header">
                        <div class="patient-meta">
                            <strong><?= htmlspecialchars($review['reviewer_name']) ?></strong>
                            <div class="star-rating">
                                <?php for($i=1; $i<=5; $i++) echo ($i <= $review['rating']) ? '★' : '☆'; ?>
                            </div>
                        </div>
                    </div>
                    <p class="review-text">"<?= htmlspecialchars($review['review_text']) ?>"</p>
                </div>
                <?php endforeach; ?>
                <?php if (empty($homeReviews)): ?>
                    <p>No reviews yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>


<div id="cta-container"></div>


<div id="footer-placeholder"></div>


    <script>
    document.addEventListener('DOMContentLoaded', function() {
        
        // --- 1. Form Submission & Feedback ---
        const sendBtn = document.querySelector('.send-btn');
        const appointmentForm = document.querySelector('.appointment-bar');

        if (sendBtn) {
            sendBtn.addEventListener('click', function(e) {
                e.preventDefault();

                // Select all inputs within the appointment bar
                const inputs = appointmentForm.querySelectorAll('input');
                let isFormValid = true;
                let formData = {};

                // Basic Validation & Data Collection
                inputs.forEach(input => {
                    formData[input.placeholder] = input.value;
                    
                    if (!input.value.trim()) {
                        isFormValid = false;
                        input.style.borderBottom = "1px solid #ff4b4b"; // Highlight empty fields in red
                    } else {
                        input.style.borderBottom = "1px solid rgba(255, 255, 255, 0.8)"; // Reset
                    }
                });

                if (!isFormValid) {
                    alert("Please fill in all fields to book your appointment.");
                    return;
                }

                // Visual Feedback for Sending
                const originalBtnText = sendBtn.innerText;
                sendBtn.innerText = "SENDING...";
                sendBtn.style.opacity = "0.7";
                sendBtn.disabled = true;

                // Simulate an API call/Server response
                setTimeout(() => {
                    alert(`Thank you, ${formData['Name']}! Your appointment request for ${formData['Appointment Date']} has been sent.`);
                    
                    // Reset Form
                    inputs.forEach(input => input.value = "");
                    sendBtn.innerText = originalBtnText;
                    sendBtn.style.opacity = "1";
                    sendBtn.disabled = false;
                }, 1500);
            });
        }

        // --- 2. Interactive "Make an Appointment" Tab (Optional Toggle) ---
        // This adds a small "bounce" effect or toggle if you wanted to hide/show the form
        const tab = document.querySelector('.appointment-tab');
        if (tab) {
            tab.style.cursor = "pointer";
            tab.addEventListener('mouseover', () => {
                tab.style.backgroundColor = "#444";
            });
            tab.addEventListener('mouseout', () => {
                tab.style.backgroundColor = "#333";
            });
        }

        // --- 3. Date Input Enhancement ---
        // Converts the "Appointment Date" text input to a real date picker on focus
        const dateInput = document.querySelector('input[placeholder="Appointment Date"]');
        if (dateInput) {
            dateInput.addEventListener('focus', function() {
                this.type = 'date';
            });
            dateInput.addEventListener('blur', function() {
                if (!this.value) this.type = 'text';
            });
        }
    });

    fetch('cta.html')
  .then(response => response.text())
  .then(data => {
    document.getElementById('cta-container').innerHTML = data;
  })
  .catch(error => console.error('Error loading CTA:', error));

    fetch('footer.html')
    .then(response => response.text())
    .then(data => {
      document.getElementById('footer-placeholder').innerHTML = data;
    });

    </script>

</body>
</html>