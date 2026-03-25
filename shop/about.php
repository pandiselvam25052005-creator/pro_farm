<?php
session_start();
include "../database/db.php";

// Set header variables
$page_title = "About Us - FarmCare";
$active_nav = "about";
$search_val = isset($_GET['search']) ? $_GET['search'] : '';

// Calculate cart count for header
$cart_count = 0;
if(isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach($_SESSION['cart'] as $item) {
        $cart_count += isset($item['quantity']) ? $item['quantity'] : 1;
    }
}

// Fetch about us data
$about = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM about_us LIMIT 1"));

// Fetch team members
$team = mysqli_query($conn, "SELECT * FROM team_members WHERE status='Active' ORDER BY display_order ASC");

// Include the header
include_once $_SERVER['DOCUMENT_ROOT'] . '/pro_farm/header.php';
?>

<style>
    /* ========== ABOUT HERO ========== */
    .about-hero {
        height: 500px;
        background: linear-gradient(135deg, rgba(0,0,0,0.7), rgba(0,0,0,0.5)), 
                    url('https://images.unsplash.com/photo-1523741543316-beb7fc7023d8?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');
        background-size: cover;
        background-position: center;
        background-attachment: fixed;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        text-align: center;
        position: relative;
        overflow: hidden;
        animation: fadeIn 1.5s ease;
        margin-top: 0;
    }

    .about-hero::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 50%);
        animation: rotate 30s linear infinite;
    }

    .about-hero div {
        max-width: 800px;
        padding: 40px;
        background: rgba(0,0,0,0.5);
        backdrop-filter: blur(10px);
        border-radius: 20px;
        border: 1px solid rgba(255,255,255,0.2);
        animation: glow 3s ease-in-out infinite;
        z-index: 1;
    }

    .about-hero h1 {
        font-size: 56px;
        margin-bottom: 20px;
        animation: slideInLeft 1s ease;
        text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
    }

    .about-hero p {
        font-size: 20px;
        opacity: 0.9;
        animation: slideInRight 1s ease 0.3s both;
    }

    /* ========== ABOUT SECTION ========== */
    .about-section {
        max-width: 1200px;
        margin: 0 auto;
        padding: 80px 20px;
    }

    .about-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 60px;
        align-items: center;
        margin-bottom: 80px;
    }

    .about-content {
        animation: slideInLeft 1s ease;
    }

    .about-content h2 {
        color: #2e7d32;
        font-size: 42px;
        margin-bottom: 25px;
        position: relative;
        display: inline-block;
    }

    .about-content h2::after {
        content: '';
        position: absolute;
        bottom: -10px;
        left: 0;
        width: 80px;
        height: 3px;
        background: linear-gradient(90deg, #ff9800, transparent);
        animation: shimmer 2s linear infinite;
    }

    .about-content p {
        color: #555;
        line-height: 1.8;
        margin-bottom: 20px;
        font-size: 16px;
    }

    .about-image {
        animation: slideInRight 1s ease;
        position: relative;
    }

    .about-image::before {
        content: '';
        position: absolute;
        top: -20px;
        left: -20px;
        width: 100%;
        height: 100%;
        border: 3px solid #ff9800;
        border-radius: 15px;
        z-index: -1;
        animation: float 6s ease-in-out infinite;
    }

    .about-image img {
        width: 100%;
        border-radius: 15px;
        box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        transition: 0.5s;
    }

    .about-image:hover img {
        transform: scale(1.02);
    }

    /* ========== MISSION & VISION ========== */
    .mission-vision {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 40px;
        margin-bottom: 80px;
    }

    .mission-box, .vision-box {
        background: white;
        padding: 40px;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        transition: all 0.5s ease;
        animation: slideInUp 1s ease;
        position: relative;
        overflow: hidden;
    }

    .mission-box { animation-delay: 0.1s; }
    .vision-box { animation-delay: 0.2s; }

    .mission-box::before, .vision-box::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(46,125,50,0.1) 0%, transparent 70%);
        transform: rotate(45deg);
        transition: 0.5s;
    }

    .mission-box:hover, .vision-box:hover {
        transform: translateY(-15px);
        box-shadow: 0 20px 40px rgba(46,125,50,0.2);
    }

    .mission-box:hover::before, .vision-box:hover::before {
        transform: rotate(90deg) scale(1.2);
    }

    .mission-box h3, .vision-box h3 {
        color: #2e7d32;
        font-size: 28px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .mission-box i, .vision-box i {
        font-size: 40px;
        color: #ff9800;
        transition: 0.5s;
    }

    .mission-box:hover i, .vision-box:hover i {
        transform: rotate(360deg) scale(1.2);
    }

    .mission-box p, .vision-box p {
        color: #666;
        line-height: 1.8;
        font-size: 16px;
    }

    /* ========== TEAM SECTION ========== */
    .team-section {
        margin-bottom: 80px;
    }

    .team-section h2 {
        text-align: center;
        color: #2e7d32;
        font-size: 42px;
        margin-bottom: 50px;
        position: relative;
        display: inline-block;
        left: 50%;
        transform: translateX(-50%);
    }

    .team-section h2::after {
        content: '';
        position: absolute;
        bottom: -10px;
        left: 0;
        width: 100%;
        height: 3px;
        background: linear-gradient(90deg, transparent, #ff9800, transparent);
        animation: shimmer 2s linear infinite;
    }

    .team-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 30px;
    }

    .team-card {
        background: white;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        transition: all 0.5s ease;
        animation: slideInUp 1s ease;
        animation-fill-mode: both;
    }

    .team-card:nth-child(1) { animation-delay: 0.1s; }
    .team-card:nth-child(2) { animation-delay: 0.2s; }
    .team-card:nth-child(3) { animation-delay: 0.3s; }
    .team-card:nth-child(4) { animation-delay: 0.4s; }

    .team-card:hover {
        transform: translateY(-15px) scale(1.02);
        box-shadow: 0 20px 40px rgba(46,125,50,0.3);
    }

    .team-image {
        width: 100%;
        height: 300px;
        object-fit: cover;
        transition: 0.5s;
    }

    .team-card:hover .team-image {
        transform: scale(1.1);
    }

    .team-info {
        padding: 25px;
        text-align: center;
        position: relative;
    }

    .team-info h3 {
        color: #333;
        font-size: 22px;
        margin-bottom: 5px;
    }

    .team-info .position {
        color: #ff9800;
        font-weight: 600;
        margin-bottom: 15px;
        font-size: 14px;
    }

    .team-info p {
        color: #666;
        line-height: 1.6;
        margin-bottom: 20px;
        font-size: 14px;
    }

    .team-social {
        display: flex;
        gap: 15px;
        justify-content: center;
    }

    .team-social a {
        width: 35px;
        height: 35px;
        background: #f5f5f5;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #555;
        text-decoration: none;
        transition: all 0.3s ease;
    }

    .team-social a:hover {
        background: #2e7d32;
        color: white;
        transform: translateY(-3px) rotate(360deg);
    }

    /* ========== STATS SECTION ========== */
    .stats-section {
        background: linear-gradient(135deg, #1a472a, #2e7d32);
        padding: 80px 20px;
        border-radius: 30px;
        margin-top: 40px;
        position: relative;
        overflow: hidden;
    }

    .stats-section::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 60%);
        animation: rotate 60s linear infinite;
    }

    .stats-grid {
        max-width: 1200px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 30px;
        text-align: center;
        position: relative;
        z-index: 1;
    }

    .stat-item {
        animation: slideInUp 1s ease;
        animation-fill-mode: both;
    }

    .stat-item:nth-child(1) { animation-delay: 0.1s; }
    .stat-item:nth-child(2) { animation-delay: 0.2s; }
    .stat-item:nth-child(3) { animation-delay: 0.3s; }
    .stat-item:nth-child(4) { animation-delay: 0.4s; }

    .stat-item h3 {
        font-size: 56px;
        margin-bottom: 10px;
        color: #ff9800;
        animation: pulse 2s ease-in-out infinite;
    }

    .stat-item p {
        font-size: 18px;
        opacity: 0.9;
        color: white;
    }

    /* ========== FOOTER ========== */
    .footer {
        background: linear-gradient(135deg, #1a2e1a, #2e7d32);
        color: white;
        padding: 60px 0 20px;
        position: relative;
        overflow: hidden;
        margin-top: 80px;
    }

    .footer::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 60%);
        animation: rotate 60s linear infinite;
    }

    .footer-container {
        max-width: 1200px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 40px;
        padding: 0 20px;
        position: relative;
        z-index: 1;
    }

    .footer-box {
        animation: slideInUp 1s ease;
        animation-fill-mode: both;
    }

    .footer-box:nth-child(1) { animation-delay: 0.1s; }
    .footer-box:nth-child(2) { animation-delay: 0.2s; }
    .footer-box:nth-child(3) { animation-delay: 0.3s; }
    .footer-box:nth-child(4) { animation-delay: 0.4s; }

    .footer-box h3 {
        color: #ff9800;
        font-size: 20px;
        margin-bottom: 25px;
        position: relative;
        padding-bottom: 10px;
    }

    .footer-box h3::after {
        content: '';
        position: absolute;
        left: 0;
        bottom: 0;
        width: 50px;
        height: 2px;
        background: linear-gradient(90deg, #ff9800, transparent);
        animation: shimmer 2s linear infinite;
    }

    .footer-box p {
        color: #ddd;
        line-height: 1.8;
        margin-bottom: 15px;
        font-size: 14px;
    }

    .footer-box a {
        display: block;
        color: #ddd;
        text-decoration: none;
        margin-bottom: 12px;
        transition: all 0.3s ease;
        position: relative;
        padding-left: 0;
    }

    .footer-box a::before {
        content: '→';
        position: absolute;
        left: -20px;
        opacity: 0;
        transition: 0.3s;
    }

    .footer-box a:hover {
        color: #ff9800;
        padding-left: 20px;
    }

    .footer-box a:hover::before {
        left: 0;
        opacity: 1;
    }

    .footer-box i {
        margin-right: 10px;
        color: #ff9800;
        transition: 0.3s;
    }

    .footer-box a:hover i {
        transform: scale(1.2) rotate(360deg);
    }

    .social {
        display: flex;
        gap: 15px;
        margin-top: 20px;
    }

    .social a {
        width: 40px;
        height: 40px;
        background: rgba(255,255,255,0.1);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
        padding-left: 0;
    }

    .social a::before {
        display: none;
    }

    .social a:hover {
        background: #ff9800;
        transform: translateY(-5px) scale(1.1);
    }

    .footer-bottom {
        text-align: center;
        padding-top: 40px;
        margin-top: 40px;
        border-top: 1px solid rgba(255,255,255,0.1);
        color: #aaa;
        font-size: 14px;
        position: relative;
        z-index: 1;
    }

    /* ========== RESPONSIVE ========== */
    @media (max-width: 1024px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .footer-container {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 768px) {
        .about-grid {
            grid-template-columns: 1fr;
        }
        
        .mission-vision {
            grid-template-columns: 1fr;
        }
        
        .about-hero h1 {
            font-size: 36px;
        }
        
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .footer-container {
            grid-template-columns: 1fr;
            text-align: center;
        }
        
        .footer-box h3::after {
            left: 50%;
            transform: translateX(-50%);
        }
        
        .footer-box a:hover {
            padding-left: 0;
        }
        
        .footer-box a::before {
            display: none;
        }
        
        .social {
            justify-content: center;
        }
    }
</style>

<!-- HERO SECTION -->
<section class="about-hero">
    <div>
        <h1><?php echo htmlspecialchars($about['title'] ?? 'About FarmCare'); ?></h1>
        <p>Connecting farmers, workers, and customers for a sustainable agricultural future</p>
    </div>
</section>

<!-- ABOUT CONTENT -->
<section class="about-section">
    <div class="about-grid">
        <div class="about-content">
            <h2>Our Story</h2>
            <p><?php echo nl2br(htmlspecialchars($about['description'] ?? 'FarmCare started with a simple mission: to bridge the gap between farmers and consumers. We believe in fair pricing, quality products, and sustainable farming practices.')); ?></p>
            
            <?php if(!empty($about['history'])): ?>
                <p><?php echo nl2br(htmlspecialchars($about['history'])); ?></p>
            <?php endif; ?>
        </div>
        
        <div class="about-image">
            <?php if(!empty($about['image'])): ?>
                <img src="../<?php echo $about['image']; ?>" alt="About Us">
            <?php else: ?>
                <img src="https://images.unsplash.com/photo-1523741543316-beb7fc7023d8?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80" alt="About Us">
            <?php endif; ?>
        </div>
    </div>

    <!-- MISSION & VISION -->
    <div class="mission-vision">
        <div class="mission-box">
            <h3><i class="fas fa-bullseye"></i> Our Mission</h3>
            <p><?php echo nl2br(htmlspecialchars($about['mission'] ?? 'To empower farmers with technology and fair market access while providing customers with fresh, quality farm products.')); ?></p>
        </div>
        
        <div class="vision-box">
            <h3><i class="fas fa-eye"></i> Our Vision</h3>
            <p><?php echo nl2br(htmlspecialchars($about['vision'] ?? 'To create a transparent, sustainable agricultural ecosystem that benefits farmers, workers, and consumers alike.')); ?></p>
        </div>
    </div>

    <!-- TEAM MEMBERS -->
    <?php if($team && $team->num_rows > 0): ?>
        <div class="team-section">
            <h2>Meet Our Team</h2>
            <div class="team-grid">
                <?php while($member = $team->fetch_assoc()): ?>
                    <div class="team-card">
                        <?php if(!empty($member['image'])): ?>
                            <img src="../<?php echo $member['image']; ?>" alt="<?php echo $member['name']; ?>" class="team-image">
                        <?php else: ?>
                            <div style="height:300px; background: linear-gradient(135deg, #2e7d32, #1a472a); display:flex; align-items:center; justify-content:center;">
                                <i class="fas fa-user" style="font-size:80px; color:rgba(255,255,255,0.5);"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="team-info">
                            <h3><?php echo htmlspecialchars($member['name']); ?></h3>
                            <div class="position"><?php echo htmlspecialchars($member['position']); ?></div>
                            <p><?php echo htmlspecialchars($member['bio']); ?></p>
                            
                            <div class="team-social">
                                <?php if($member['facebook']): ?>
                                    <a href="<?php echo $member['facebook']; ?>" target="_blank"><i class="fab fa-facebook-f"></i></a>
                                <?php endif; ?>
                                <?php if($member['instagram']): ?>
                                    <a href="<?php echo $member['instagram']; ?>" target="_blank"><i class="fab fa-instagram"></i></a>
                                <?php endif; ?>
                                <?php if($member['linkedin']): ?>
                                    <a href="<?php echo $member['linkedin']; ?>" target="_blank"><i class="fab fa-linkedin-in"></i></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- STATS -->
    <div class="stats-section">
        <div class="stats-grid">
            <div class="stat-item">
                <h3>500+</h3>
                <p>Happy Farmers</p>
            </div>
            <div class="stat-item">
                <h3>1000+</h3>
                <p>Products Sold</p>
            </div>
            <div class="stat-item">
                <h3>50+</h3>
                <p>Cities Covered</p>
            </div>
            <div class="stat-item">
                <h3>24/7</h3>
                <p>Customer Support</p>
            </div>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer class="footer">
    <div class="footer-container">
        <div class="footer-box">
            <h3>FarmCare</h3>
            <p>Smart farming management system connecting farmers, workers, and customers for a sustainable future.</p>
            <div class="social">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-whatsapp"></i></a>
            </div>
        </div>
        
        <div class="footer-box">
            <h3>Quick Links</h3>
            <a href="/pro_farm/index.php"><i class="fas fa-home"></i> Home</a>
            <a href="/pro_farm/shop/about.php"><i class="fas fa-info-circle"></i> About</a>
            <a href="/pro_farm/shop/index.php"><i class="fas fa-store"></i> Shop</a>
            <a href="/pro_farm/shop/contact.php"><i class="fas fa-envelope"></i> Contact</a>
        </div>
        
        <div class="footer-box">
            <h3>Our Services</h3>
            <a href="/pro_farm/shop/index.php"><i class="fas fa-shopping-cart"></i> Farmer Kit</a>
            <a href="/pro_farm/shop/farmer-products.php"><i class="fas fa-apple-alt"></i> Farm Products</a>
            <a href="#"><i class="fas fa-tractor"></i> Farmer Support</a>
            <a href="#"><i class="fas fa-truck"></i> Delivery Service</a>
        </div>
        
        <div class="footer-box">
            <h3>Contact Info</h3>
            <p><i class="fas fa-map-marker-alt"></i> Coimbatore, Tamil Nadu</p>
            <p><i class="fas fa-phone"></i> +91 98765 43210</p>
            <p><i class="fas fa-envelope"></i> support@farmcare.com</p>
            <p><i class="fas fa-clock"></i> Mon-Sat: 9AM - 6PM</p>
        </div>
    </div>
    
    <div class="footer-bottom">
        <p>&copy; 2026 FarmCare. All rights reserved. | Designed with <i class="fas fa-heart" style="color: #ff4444;"></i> for farmers</p>
    </div>
</footer>

<script>
    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if(target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // Scroll animations
    function checkScroll() {
        const elements = document.querySelectorAll('.about-content, .about-image, .mission-box, .vision-box, .team-card, .stat-item');
        
        elements.forEach(element => {
            const elementTop = element.getBoundingClientRect().top;
            const windowHeight = window.innerHeight;
            
            if(elementTop < windowHeight - 100) {
                element.style.opacity = '1';
                element.style.transform = 'translateY(0)';
            }
        });
    }

    window.addEventListener('scroll', checkScroll);
    window.addEventListener('load', checkScroll);
</script>

</body>
</html>