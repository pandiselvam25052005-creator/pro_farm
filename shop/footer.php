<footer class="footer">
    <div class="footer-container">

        <!-- Brand Info -->
        <div class="footer-box">
            <h3>FarmCare</h3>
            <p>
                A smart digital platform connecting farmers,
                workers and customers for transparent farming.
            </p>
        </div>

        <!-- Quick Links -->
        <div class="footer-box">
            <h3>Quick Links</h3>
            <a href="http://localhost/pro_farm/">🏠 Home</a>
            <a href="#about">📖 About</a>
            <a href="#products">🌾 Products</a>
            <a href="#news">📰 News</a>
        </div>

        <!-- Services & Shopping -->
        <div class="footer-box">
            <h3>Our Services</h3>
            <a href="shop/index.php">🛒 Shopping Page</a>
            <a href="#">👨‍🌾 Farmer Kit</a>
            <a href="#">💰 Market Price</a>
            <a href="#">🚚 Direct Sales</a>
            <a href="http://localhost/pro_farm/admin/admin_login.php">⚙️ Admin Panel</a>
        </div>

        <!-- Contact Info -->
        <div class="footer-box">
            <h3>Contact Us</h3>
            <p><i class="fa-solid fa-envelope"></i> pandiselvampoopani@gmail.com</p>
            <p><i class="fa-solid fa-phone"></i> +91 63741 26391</p>
            <p><i class="fa-solid fa-location-dot"></i> Ramanathapuram, India</p>
            <div class="social">
                <a href="#"><i class="fa-brands fa-facebook"></i></a>
                <a href="#"><i class="fa-brands fa-instagram"></i></a>
                <a href="#"><i class="fa-brands fa-x-twitter"></i></a>
                <a href="#"><i class="fa-brands fa-whatsapp"></i></a>
            </div>
        </div>

    </div>

    <div class="footer-bottom">
        <p>© 2026 FarmCare | All Rights Reserved | Designed for Smart Farming</p>
    </div>
</footer>

<style>
/* ================= FOOTER STYLES ================= */
.footer {
    background: #1a3b2e;  /* Dark green background */
    color: white;
    padding: 50px 0 20px;
    margin-top: 50px;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

.footer-container {
    max-width: 1200px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 30px;
    padding: 0 20px;
}

/* Footer Box Headings */
.footer-box h3 {
    color: #ff9800;  /* Orange color for headings */
    margin-bottom: 20px;
    font-size: 18px;
    font-weight: 600;
    position: relative;
    padding-bottom: 10px;
}

.footer-box h3::after {
    content: '';
    position: absolute;
    left: 0;
    bottom: 0;
    width: 40px;
    height: 2px;
    background: #ff9800;
}

/* Footer Box Paragraphs */
.footer-box p {
    line-height: 1.8;
    color: #ddd;
    margin-bottom: 15px;
    font-size: 14px;
}

/* Footer Links */
.footer-box a {
    display: block;
    color: #ddd;
    text-decoration: none;
    margin-bottom: 12px;
    transition: all 0.3s ease;
    font-size: 14px;
}

.footer-box a:hover {
    color: #ff9800;
    padding-left: 8px;
}

/* Footer Icons */
.footer-box i {
    margin-right: 10px;
    color: #ff9800;
    width: 20px;
    text-align: center;
}

/* Social Media Icons */
.social {
    display: flex;
    gap: 12px;
    margin-top: 15px;
    flex-wrap: wrap;
}

.social a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
    transition: all 0.3s ease;
    margin: 0;
    padding: 0;
}

.social a:hover {
    background: #ff9800;
    transform: translateY(-3px);
    padding-left: 0;
}

.social i {
    margin: 0;
    color: white;
    font-size: 16px;
    transition: all 0.3s ease;
}

.social a:hover i {
    color: white;
}

/* Contact Info Paragraphs with Icons */
.footer-box p i {
    width: 20px;
    margin-right: 8px;
}

/* Footer Bottom Section */
.footer-bottom {
    text-align: center;
    padding: 25px 20px 0;
    margin-top: 40px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.footer-bottom p {
    color: #aaa;
    font-size: 13px;
    letter-spacing: 0.5px;
    margin: 0;
}

/* Hover effect for footer bottom */
.footer-bottom p:hover {
    color: #ff9800;
    transition: 0.3s ease;
}

/* ================= RESPONSIVE FOOTER ================= */

/* Tablet View (768px to 1024px) */
@media screen and (max-width: 1024px) {
    .footer-container {
        gap: 25px;
        padding: 0 15px;
    }
    
    .footer-box h3 {
        font-size: 17px;
    }
}

/* Tablet View (768px and below) */
@media screen and (max-width: 768px) {
    .footer-container {
        grid-template-columns: repeat(2, 1fr);
        gap: 30px 20px;
    }
    
    .footer-box h3 {
        margin-bottom: 15px;
        font-size: 16px;
    }
    
    .footer-box p,
    .footer-box a {
        font-size: 13px;
    }
    
    .social {
        gap: 8px;
    }
    
    .social a {
        width: 32px;
        height: 32px;
    }
}

/* Mobile View (480px and below) */
@media screen and (max-width: 480px) {
    .footer {
        padding: 40px 0 15px;
    }
    
    .footer-container {
        grid-template-columns: 1fr;
        gap: 25px;
        padding: 0 15px;
    }
    
    .footer-box {
        text-align: center;
    }
    
    .footer-box h3::after {
        left: 50%;
        transform: translateX(-50%);
        width: 50px;
    }
    
    .footer-box p {
        text-align: center;
    }
    
    .footer-box a {
        text-align: center;
    }
    
    .footer-box a:hover {
        padding-left: 0;
        transform: scale(1.05);
    }
    
    .social {
        justify-content: center;
    }
    
    .footer-bottom {
        margin-top: 30px;
        padding: 20px 15px 0;
    }
    
    .footer-bottom p {
        font-size: 12px;
        line-height: 1.5;
    }
}

/* Small Mobile View (320px and below) */
@media screen and (max-width: 320px) {
    .footer-container {
        padding: 0 10px;
    }
    
    .social a {
        width: 30px;
        height: 30px;
    }
    
    .social i {
        font-size: 14px;
    }
    
    .footer-bottom p {
        font-size: 11px;
    }
}

/* Print Styles */
@media print {
    .footer {
        display: none;
    }
}
</style>