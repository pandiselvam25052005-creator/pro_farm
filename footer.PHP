<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FarmCare - Footer</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    body {
        background: #1a2e1a;
    }

    i, .fas, .far, .fab, .bi {
        display: inline-block;
        min-width: 1.25em;
        text-align: center;
    }

    /* ========== ANIMATIONS (exact same as original) ========== */
    @keyframes float {
        0% { transform: translateY(0px); }
        50% { transform: translateY(-20px); }
        100% { transform: translateY(0px); }
    }

    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.05); }
        100% { transform: scale(1); }
    }

    @keyframes slideInUp {
        from { transform: translateY(100px); opacity: 0; }
        to   { transform: translateY(0);    opacity: 1; }
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to   { opacity: 1; }
    }

    @keyframes rotate {
        from { transform: rotate(0deg); }
        to   { transform: rotate(360deg); }
    }

    @keyframes shimmer {
        0%   { background-position: -1000px 0; }
        100% { background-position:  1000px 0; }
    }

    /* ========== FOOTER (exact same as original) ========== */
    .footer {
        background: linear-gradient(135deg, #1a2e1a, #2e7d32);
        color: white;
        padding: 60px 0 20px;
        position: relative;
        overflow: hidden;
        animation: fadeIn 1.5s ease;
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

    /* Social icons - exact same */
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
        color: white;
        text-decoration: none;
    }

    .social a::before {
        display: none;
    }

    .social a:hover {
        background: #ff9800;
        transform: translateY(-5px) scale(1.1);
        box-shadow: 0 5px 15px rgba(255,152,0,0.4);
    }

    .social a:hover i {
        transform: scale(1.2);
        color: white;
    }

    /* Footer bottom - exact same */
    .footer-bottom {
        text-align: center;
        padding-top: 40px;
        margin-top: 40px;
        border-top: 1px solid rgba(255,255,255,0.1);
        color: #aaa;
        font-size: 14px;
        position: relative;
        z-index: 1;
        animation: fadeIn 2s ease;
    }

    .footer-bottom p {
        position: relative;
        display: inline-block;
    }

    .footer-bottom p::before,
    .footer-bottom p::after {
        content: '•';
        margin: 0 10px;
        color: #ff9800;
        animation: pulse 2s ease infinite;
    }

    /* ========== RESPONSIVE (exact same as original) ========== */
    @media (max-width: 1024px) {
        .footer-container {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 768px) {
        .footer-container {
            grid-template-columns: 1fr;
            text-align: center;
        }

        .footer-box h3::after {
            left: 50%;
            transform: translateX(-50%);
        }

        .footer-box a {
            text-align: center;
        }

        .footer-box a:hover {
            padding-left: 0;
            transform: scale(1.05);
        }

        .footer-box a::before {
            display: none;
        }

        .social {
            justify-content: center;
        }
    }

    @media (max-width: 480px) {
        .footer-bottom p::before,
        .footer-bottom p::after {
            display: none;
        }

        .footer-container {
            padding: 0 15px;
            gap: 30px;
        }

        .footer-box h3 {
            font-size: 18px;
        }
    }
</style>
</head>
<body>

<!-- ===== FOOTER ===== -->
<footer class="footer">
    <div class="footer-container">

        <!-- Box 1: FarmCare About + Social -->
        <div class="footer-box">
            <h3>FarmCare</h3>
            <p>Smart farming management system connecting farmers, workers, and customers for a sustainable future.</p>
            <div class="social">
                <a href="#" aria-label="Facebook">
                    <i class="fab fa-facebook-f"></i>
                </a>
                <a href="#" aria-label="Instagram">
                    <i class="fab fa-instagram"></i>
                </a>
                <a href="#" aria-label="Twitter">
                    <i class="fab fa-twitter"></i>
                </a>
                <a href="#" aria-label="WhatsApp">
                    <i class="fab fa-whatsapp"></i>
                </a>
            </div>
        </div>

        <!-- Box 2: Quick Links -->
        <div class="footer-box">
            <h3>Quick Links</h3>
            <a href="#home">
                <i class="fas fa-home" aria-hidden="true"></i> Home
            </a>
            <a href="shop/about.php">
                <i class="fas fa-info-circle" aria-hidden="true"></i> About
            </a>
            <a href="#news">
                <i class="fas fa-newspaper" aria-hidden="true"></i> News
            </a>
            <a href="shop/contact.php">
                <i class="fas fa-envelope" aria-hidden="true"></i> Contact
            </a>
        </div>

        <!-- Box 3: Our Services -->
        <div class="footer-box">
            <h3>Our Services</h3>
            <a href="shop/index.php">
                <i class="fas fa-shopping-cart" aria-hidden="true"></i> Shopping
            </a>
            <a href="#product">
                <i class="fas fa-apple-alt" aria-hidden="true"></i> Farmer Products
            </a>
            <a href="#">
                <i class="fas fa-tractor" aria-hidden="true"></i> Farmer Support
            </a>
            <a href="#">
                <i class="fas fa-truck" aria-hidden="true"></i> Delivery Service
            </a>
        </div>

        <!-- Box 4: Contact Info -->
        <div class="footer-box">
            <h3>Contact Info</h3>
            <p><i class="fas fa-map-marker-alt" aria-hidden="true"></i> Coimbatore, Tamil Nadu</p>
            <p><i class="fas fa-phone" aria-hidden="true"></i> +91 98765 43210</p>
            <p><i class="fas fa-envelope" aria-hidden="true"></i> support@farmcare.com</p>
            <p><i class="fas fa-clock" aria-hidden="true"></i> Mon-Sat: 9AM - 6PM</p>
        </div>

    </div>

    <!-- Footer Bottom -->
    <div class="footer-bottom">
        <p>© 2026 FarmCare. All rights reserved. | Designed with <i class="fas fa-heart" style="color: #ff4444;" aria-hidden="true"></i> for farmers</p>
    </div>
</footer>

</body>
</html>