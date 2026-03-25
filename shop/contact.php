<?php
session_start();
include "../database/db.php";

$success = '';
$error = '';

// Handle contact form submission
if(isset($_POST['send_message'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $subject = mysqli_real_escape_string($conn, $_POST['subject']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    
    $query = "INSERT INTO contact_messages (name, email, phone, subject, message) 
              VALUES ('$name', '$email', '$phone', '$subject', '$message')";
    
    if(mysqli_query($conn, $query)) {
        $success = "Thank you for contacting us! We'll respond within 24 hours.";
    } else {
        $error = "Failed to send message. Please try again.";
    }
}

// Fetch contact info
$contact = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM contact_info LIMIT 1"));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - FarmCare</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            background: #f5f7fa;
        }

        /* Header */
        .header {
            background: #2e7d32;
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 24px;
            font-weight: bold;
            color: white;
            text-decoration: none;
        }

        .nav a {
            color: white;
            text-decoration: none;
            margin: 0 15px;
            padding: 5px 0;
            border-bottom: 2px solid transparent;
            transition: 0.3s;
        }

        .nav a:hover,
        .nav a.active {
            border-bottom-color: #ff9800;
        }

        .user-cart a {
            color: white;
            text-decoration: none;
            margin-left: 15px;
        }

        /* Hero */
        .contact-hero {
            background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), url('../uploads/contact/contact-bg.jpg');
            background-size: cover;
            background-position: center;
            height: 300px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-align: center;
        }

        .contact-hero h1 {
            font-size: 48px;
            margin-bottom: 15px;
        }

        .contact-hero p {
            font-size: 18px;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Contact Section */
        .contact-section {
            max-width: 1200px;
            margin: 50px auto;
            padding: 0 20px;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid #2e7d32;
        }

        .alert-error {
            background: #ffebee;
            color: #c62828;
            border-left: 4px solid #c62828;
        }

        /* Contact Info Cards */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
            margin-bottom: 50px;
        }

        .info-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: 0.3s;
            border: 1px solid #e0e0e0;
        }

        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(46,125,50,0.1);
        }

        .info-card i {
            font-size: 40px;
            color: #2e7d32;
            margin-bottom: 20px;
        }

        .info-card h3 {
            color: #333;
            margin-bottom: 10px;
        }

        .info-card p {
            color: #666;
            line-height: 1.6;
        }

        /* Contact Form & Map */
        .contact-wrapper {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .contact-form {
            padding: 40px;
        }

        .contact-form h2 {
            color: #2e7d32;
            margin-bottom: 30px;
            font-size: 28px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e8f5e9;
            border-radius: 8px;
            font-size: 15px;
            transition: 0.3s;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            border-color: #2e7d32;
            outline: none;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .btn-submit {
            background: #2e7d32;
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            width: 100%;
        }

        .btn-submit:hover {
            background: #1b5e20;
            transform: translateY(-2px);
        }

        .map-container {
            height: 100%;
            min-height: 500px;
        }

        .map-container iframe {
            width: 100%;
            height: 100%;
            border: none;
        }

        /* FAQ Section */
        .faq-section {
            margin-top: 50px;
        }

        .faq-section h2 {
            color: #2e7d32;
            text-align: center;
            font-size: 32px;
            margin-bottom: 40px;
        }

        .faq-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
        }

        .faq-item {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .faq-item h3 {
            color: #333;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .faq-item h3 i {
            color: #ff9800;
        }

        .faq-item p {
            color: #666;
            line-height: 1.6;
            margin-left: 30px;
        }

        @media (max-width: 768px) {
            .info-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .contact-wrapper {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .faq-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
   <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/pro_farm/header.php';
?>

    <!-- Hero -->
    <section class="contact-hero">
        <div>
            <h1>Contact Us</h1>
            <p>We're here to help! Reach out to us anytime.</p>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="contact-section">
        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Contact Info Cards -->
        <div class="info-grid">
            <div class="info-card">
                <i class="fas fa-map-marker-alt"></i>
                <h3>Visit Us</h3>
                <p><?php echo htmlspecialchars($contact['address'] ?? 'Coimbatore, Tamil Nadu, India'); ?></p>
            </div>

            <div class="info-card">
                <i class="fas fa-phone"></i>
                <h3>Call Us</h3>
                <p><?php echo htmlspecialchars($contact['phone'] ?? '+91 98765 43210'); ?></p>
                <?php if(!empty($contact['whatsapp'])): ?>
                    <p style="color: #25D366;">WhatsApp: <?php echo $contact['whatsapp']; ?></p>
                <?php endif; ?>
            </div>

            <div class="info-card">
                <i class="fas fa-envelope"></i>
                <h3>Email Us</h3>
                <p><?php echo htmlspecialchars($contact['email'] ?? 'support@farmcare.com'); ?></p>
            </div>

            <div class="info-card">
                <i class="fas fa-clock"></i>
                <h3>Working Hours</h3>
                <p><?php echo htmlspecialchars($contact['working_hours'] ?? 'Mon-Sat: 9:00 AM - 6:00 PM'); ?></p>
            </div>
        </div>

        <!-- Contact Form and Map -->
        <div class="contact-wrapper">
            <!-- Form -->
            <div class="contact-form">
                <h2>Send us a Message</h2>
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <input type="text" name="name" placeholder="Your Name *" required>
                        </div>
                        <div class="form-group">
                            <input type="email" name="email" placeholder="Your Email *" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <input type="tel" name="phone" placeholder="Phone Number">
                        </div>
                        <div class="form-group">
                            <input type="text" name="subject" placeholder="Subject">
                        </div>
                    </div>

                    <div class="form-group">
                        <textarea name="message" rows="6" placeholder="Your Message *" required></textarea>
                    </div>

                    <button type="submit" name="send_message" class="btn-submit">
                        <i class="fas fa-paper-plane"></i> Send Message
                    </button>
                </form>
            </div>

            <!-- Map -->
            <div class="map-container">
                <?php if(!empty($contact['map_embed'])): ?>
                    <?php echo $contact['map_embed']; ?>
                <?php else: ?>
                    <iframe 
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3916.364877208866!2d76.955791!3d11.016844!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ba859af2f971cb5%3A0x2fc1c81d18378c0!2sCoimbatore%2C%20Tamil%20Nadu!5e0!3m2!1sen!2sin!4v1698765432100!5m2!1sen!2sin" 
                        allowfullscreen="" 
                        loading="lazy">
                    </iframe>
                <?php endif; ?>
            </div>
        </div>

        <!-- FAQ Section -->
        <div class="faq-section">
            <h2>Frequently Asked Questions</h2>
            <div class="faq-grid">
                <div class="faq-item">
                    <h3><i class="fas fa-question-circle"></i> How do I place an order?</h3>
                    <p>Simply browse our products, add items to cart, and proceed to checkout. You'll need to create an account or login first.</p>
                </div>

                <div class="faq-item">
                    <h3><i class="fas fa-truck"></i> What are delivery charges?</h3>
                    <p>Delivery charges are ₹50 for orders below ₹500. Free delivery on orders above ₹500.</p>
                </div>

                <div class="faq-item">
                    <h3><i class="fas fa-credit-card"></i> What payment methods do you accept?</h3>
                    <p>We accept Cash on Delivery, Credit/Debit Cards, and UPI payments.</p>
                </div>

                <div class="faq-item">
                    <h3><i class="fas fa-clock"></i> What are your delivery hours?</h3>
                    <p>We deliver between 9 AM to 7 PM, Monday to Saturday.</p>
                </div>

                <div class="faq-item">
                    <h3><i class="fas fa-undo"></i> What is your return policy?</h3>
                    <p>If you receive damaged or poor quality products, contact us within 24 hours for replacement.</p>
                </div>

                <div class="faq-item">
                    <h3><i class="fas fa-user"></i> How do I become a farmer partner?</h3>
                    <p>Contact us through this form with your details, and our team will reach out to you.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/pro_farm/footer.php';
?> 

    <script>
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(a => a.remove());
        }, 5000);
    </script>
</body>
</html>