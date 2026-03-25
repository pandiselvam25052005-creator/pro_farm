<?php
// index.php - Main landing page
session_start();

// Set page title and active nav for header
$page_title = "Farming Management System";
$active_nav = "home";

// Include header
include 'header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FarmCare - Smart Farming Management System</title>

<!-- Multiple Font Awesome CDN fallbacks -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<!-- Bootstrap Icons as additional fallback -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    body {
        background: linear-gradient(135deg, #f5f7fa 0%, #e9f0e9 100%);
        overflow-x: hidden;
    }

    /* ========== FALLBACK ICON STYLES ========== */
    .fallback-icon {
        font-family: 'Segoe UI', 'Arial', sans-serif;
        font-weight: normal;
    }
    
    /* Ensure icons have minimum width */
    i, .fas, .far, .fab, .bi {
        display: inline-block;
        min-width: 1.25em;
        text-align: center;
    }

    /* ========== ANIMATIONS ========== */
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

    @keyframes slideInLeft {
        from { transform: translateX(-100px); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }

    @keyframes slideInRight {
        from { transform: translateX(100px); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }

    @keyframes slideInUp {
        from { transform: translateY(100px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    @keyframes rotate {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }

    @keyframes bounce {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-10px); }
    }

    @keyframes shimmer {
        0% { background-position: -1000px 0; }
        100% { background-position: 1000px 0; }
    }

    @keyframes glow {
        0% { box-shadow: 0 0 5px rgba(46, 125, 50, 0.3); }
        50% { box-shadow: 0 0 30px rgba(46, 125, 50, 0.8); }
        100% { box-shadow: 0 0 5px rgba(46, 125, 50, 0.3); }
    }

    @keyframes zoomIn {
        from { transform: scale(1.1); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }

    @keyframes counter {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* ========== HERO SECTION WITH FARMING BACKGROUND ========== */
    .hero {
        height: 90vh;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        color: white;
        overflow: hidden;
        animation: fadeIn 1.5s ease;
        background: linear-gradient(135deg, rgba(0,0,0,0.5), rgba(0,0,0,0.3));
    }

    .hero-video {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        z-index: -2;
    }

    .hero::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: url('https://images.unsplash.com/photo-1500382017468-9049fed747ef?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80') center/cover;
        z-index: -2;
        opacity: 0;
        transition: opacity 0.5s;
    }

    .hero-video-error + .hero::before { opacity: 1; }
    .hero-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, rgba(0,0,0,0.6), rgba(0,0,0,0.4));
        z-index: -1;
    }

    .hero-text {
        max-width: 900px;
        padding: 50px;
        background: rgba(0,0,0,0.4);
        backdrop-filter: blur(12px);
        border-radius: 30px;
        border: 1px solid rgba(255,255,255,0.3);
        animation: zoomIn 1s ease;
        z-index: 1;
        box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
    }

    .hero-text h1 {
        font-size: 56px;
        margin-bottom: 20px;
        animation: slideInLeft 1s ease;
        text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        font-weight: 800;
        letter-spacing: -0.5px;
    }

    .hero-text h1 span { color: #ffd700; }
    .hero-text p {
        font-size: 22px;
        opacity: 0.95;
        animation: slideInRight 1s ease 0.3s both;
        line-height: 1.6;
    }

    .hero-buttons {
        margin-top: 35px;
        animation: slideInUp 1s ease 0.6s both;
    }

    .hero-btn {
        display: inline-block;
        padding: 14px 35px;
        margin: 0 10px;
        border-radius: 50px;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s ease;
        font-size: 16px;
    }

    .hero-btn-primary {
        background: linear-gradient(135deg, #ff9800, #f57c00);
        color: white;
        box-shadow: 0 4px 15px rgba(255,152,0,0.3);
    }

    .hero-btn-primary:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(255,152,0,0.5);
    }

    .hero-btn-secondary {
        background: rgba(255,255,255,0.2);
        border: 2px solid white;
        color: white;
        backdrop-filter: blur(5px);
    }

    .hero-btn-secondary:hover {
        background: white;
        color: #2e7d32;
        transform: translateY(-3px);
    }

    /* ========== INTEGRATED FARMING MODEL SECTION ========== */
    .integrated-farming {
        padding: 80px 40px;
        background: linear-gradient(135deg, #f0f9f0 0%, #e8f5e9 100%);
        position: relative;
        overflow: hidden;
    }

    .integrated-farming::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(46,125,50,0.05) 0%, transparent 70%);
        animation: rotate 30s linear infinite;
    }

    .section-header {
        text-align: center;
        margin-bottom: 60px;
        position: relative;
        z-index: 1;
    }

    .section-header h2 {
        font-size: 42px;
        color: #2e7d32;
        margin-bottom: 15px;
        position: relative;
        display: inline-block;
    }

    .section-header h2::after {
        content: '';
        position: absolute;
        bottom: -10px;
        left: 0;
        width: 100%;
        height: 3px;
        background: linear-gradient(90deg, transparent, #ff9800, transparent);
        animation: shimmer 2s linear infinite;
    }

    .section-header p {
        font-size: 18px;
        color: #666;
        max-width: 700px;
        margin: 20px auto 0;
    }

    .farming-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 30px;
        max-width: 1400px;
        margin: 0 auto;
        position: relative;
        z-index: 1;
    }

    .farming-card {
        background: white;
        border-radius: 24px;
        padding: 35px 25px;
        text-align: center;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
        cursor: pointer;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        border: 1px solid rgba(46,125,50,0.1);
        animation: slideInUp 0.6s ease;
        animation-fill-mode: both;
    }

    .farming-card:nth-child(1) { animation-delay: 0.1s; }
    .farming-card:nth-child(2) { animation-delay: 0.2s; }
    .farming-card:nth-child(3) { animation-delay: 0.3s; }
    .farming-card:nth-child(4) { animation-delay: 0.4s; }

    .farming-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 5px;
        background: linear-gradient(90deg, #2e7d32, #ff9800, #2e7d32);
        transform: scaleX(0);
        transition: transform 0.4s ease;
    }

    .farming-card:hover::before {
        transform: scaleX(1);
    }

    .farming-card:hover {
        transform: translateY(-15px) scale(1.02);
        box-shadow: 0 25px 50px rgba(46,125,50,0.2);
        border-color: rgba(46,125,50,0.3);
    }

    .card-icon {
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 25px;
        transition: all 0.4s ease;
    }

    .farming-card:hover .card-icon {
        transform: scale(1.1) rotate(360deg);
        background: linear-gradient(135deg, #ff9800, #f57c00);
    }

    .card-icon i {
        font-size: 40px;
        color: #2e7d32;
        transition: all 0.4s ease;
    }

    .farming-card:hover .card-icon i {
        color: white;
        transform: scale(1.1);
    }

    .farming-card h3 {
        font-size: 24px;
        color: #333;
        margin-bottom: 15px;
        transition: color 0.3s;
    }

    .farming-card:hover h3 {
        color: #2e7d32;
    }

    .farming-card p {
        color: #666;
        line-height: 1.7;
        margin-bottom: 20px;
        font-size: 14px;
    }

    .stats {
        display: flex;
        justify-content: space-around;
        margin-top: 20px;
        padding-top: 15px;
        border-top: 1px solid #e0e0e0;
    }

    .stat-item {
        text-align: center;
    }

    .stat-number {
        font-size: 24px;
        font-weight: 700;
        color: #ff9800;
        display: block;
        animation: counter 0.5s ease;
    }

    .stat-label {
        font-size: 11px;
        color: #999;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* Resource Recycling Section */
    .recycling-section {
        background: linear-gradient(135deg, #ffffff, #f8f9fa);
        border-radius: 30px;
        padding: 40px;
        margin-top: 50px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    }

    .recycling-section::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -30%;
        width: 300px;
        height: 300px;
        background: radial-gradient(circle, rgba(46,125,50,0.03) 0%, transparent 70%);
        border-radius: 50%;
        animation: float 8s ease-in-out infinite;
    }

    .recycling-header {
        text-align: center;
        margin-bottom: 40px;
    }

    .recycling-header h3 {
        font-size: 32px;
        color: #2e7d32;
        margin-bottom: 15px;
    }

    .recycling-header p {
        color: #666;
        font-size: 16px;
    }

    .recycling-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 25px;
        position: relative;
        z-index: 1;
    }

    .recycle-card {
        text-align: center;
        padding: 25px;
        background: white;
        border-radius: 20px;
        transition: all 0.3s ease;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    }

    .recycle-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 15px 30px rgba(0,0,0,0.1);
    }

    .recycle-card i {
        font-size: 45px;
        color: #ff9800;
        margin-bottom: 15px;
        transition: transform 0.3s;
    }

    .recycle-card:hover i {
        transform: scale(1.1) rotate(360deg);
        color: #2e7d32;
    }

    .recycle-card h4 {
        font-size: 18px;
        color: #333;
        margin-bottom: 10px;
    }

    .recycle-card p {
        font-size: 13px;
        color: #666;
        line-height: 1.6;
    }

    /* Live Data Display */
    .live-data {
        background: linear-gradient(135deg, #2e7d32, #1b5e20);
        border-radius: 20px;
        padding: 30px;
        margin-top: 50px;
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    .live-data::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        animation: rotate 20s linear infinite;
    }

    .live-data h3 {
        color: white;
        font-size: 24px;
        margin-bottom: 20px;
        position: relative;
        z-index: 1;
    }

    .live-data h3 i {
        margin-right: 10px;
        animation: pulse 1s infinite;
    }

    .data-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 25px;
        position: relative;
        z-index: 1;
    }

    .data-card {
        background: rgba(255,255,255,0.15);
        backdrop-filter: blur(10px);
        border-radius: 15px;
        padding: 20px;
        transition: all 0.3s ease;
        border: 1px solid rgba(255,255,255,0.2);
    }

    .data-card:hover {
        transform: translateY(-5px);
        background: rgba(255,255,255,0.25);
    }

    .data-card i {
        font-size: 35px;
        color: #ffd700;
        margin-bottom: 10px;
        display: block;
    }

    .data-value {
        font-size: 28px;
        font-weight: 700;
        color: white;
        display: block;
    }

    .data-label {
        font-size: 12px;
        color: rgba(255,255,255,0.8);
        margin-top: 5px;
        display: block;
    }

    .trend-up {
        color: #4caf50;
        font-size: 12px;
        margin-left: 5px;
    }

    .trend-down {
        color: #ff9800;
        font-size: 12px;
        margin-left: 5px;
    }

    /* ========== ROLES SECTION ========== */
    .roles {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 30px;
        padding: 80px 40px;
        max-width: 1400px;
        margin: 0 auto;
    }

    .role-card {
        background: white;
        padding: 40px 30px;
        border-radius: 20px;
        text-align: center;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        transition: all 0.5s ease;
        cursor: pointer;
        position: relative;
        overflow: hidden;
        animation: slideInUp 1s ease;
        animation-fill-mode: both;
        text-decoration: none;
        display: block;
        color: inherit;
        border: 1px solid rgba(46,125,50,0.1);
    }

    .role-card:nth-child(1) { animation-delay: 0.1s; }
    .role-card:nth-child(2) { animation-delay: 0.2s; }
    .role-card:nth-child(3) { animation-delay: 0.3s; }
    .role-card:nth-child(4) { animation-delay: 0.4s; }

    .role-card::before {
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

    .role-card:hover {
        transform: translateY(-20px) scale(1.02);
        box-shadow: 0 20px 40px rgba(46,125,50,0.3);
        border-color: rgba(46,125,50,0.3);
    }

    .role-card:hover::before {
        transform: rotate(90deg) scale(1.2);
    }

    .role-card i {
        font-size: 60px;
        color: #2e7d32;
        margin-bottom: 20px;
        transition: 0.5s;
    }

    .role-card:hover i {
        transform: scale(1.2) rotate(360deg);
        color: #ff9800;
    }

    .role-card h3 {
        font-size: 24px;
        color: #333;
        margin-bottom: 15px;
        transition: 0.3s;
    }

    .role-card:hover h3 {
        color: #2e7d32;
    }

    .role-card p {
        color: #666;
        margin-bottom: 20px;
        font-size: 14px;
    }

    .role-card .btn-role {
        display: inline-block;
        padding: 10px 25px;
        background: linear-gradient(135deg, #2e7d32, #1b5e20);
        color: white;
        text-decoration: none;
        border-radius: 25px;
        font-size: 14px;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
        border: none;
        cursor: pointer;
    }

    .role-card .btn-role::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
        transition: 0.5s;
    }

    .role-card .btn-role:hover::before {
        left: 100%;
    }

    .role-card .btn-role:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(46,125,50,0.4);
    }

    /* ========== WHY FARMCARE SECTION ========== */
    .why-farmcare {
        padding: 80px 40px;
        background: linear-gradient(135deg, #f8f9fa 0%, #e9f0e9 100%);
        position: relative;
        overflow: hidden;
    }

    .why-farmcare::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 100%;
        height: 100%;
        background: radial-gradient(circle, rgba(46,125,50,0.05) 0%, transparent 70%);
        animation: float 10s ease-in-out infinite;
    }

    .why-farmcare h2 {
        text-align: center;
        font-size: 42px;
        color: #2e7d32;
        margin-bottom: 50px;
        animation: slideInUp 1s ease;
        position: relative;
        display: inline-block;
        left: 50%;
        transform: translateX(-50%);
    }

    .why-farmcare h2::after {
        content: '';
        position: absolute;
        bottom: -10px;
        left: 0;
        width: 100%;
        height: 3px;
        background: linear-gradient(90deg, transparent, #ff9800, transparent);
        animation: shimmer 2s linear infinite;
    }

    .why-container {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 30px;
        max-width: 1400px;
        margin: 0 auto;
        position: relative;
        z-index: 1;
    }

    .why-card {
        background: white;
        padding: 40px 30px;
        border-radius: 20px;
        text-align: center;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        transition: all 0.5s ease;
        animation: slideInUp 1s ease;
        animation-fill-mode: both;
        position: relative;
        overflow: hidden;
        border: 1px solid rgba(46,125,50,0.1);
    }

    .why-card:nth-child(1) { animation-delay: 0.1s; }
    .why-card:nth-child(2) { animation-delay: 0.2s; }
    .why-card:nth-child(3) { animation-delay: 0.3s; }
    .why-card:nth-child(4) { animation-delay: 0.4s; }

    .why-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, rgba(46,125,50,0.1) 0%, transparent 50%);
        transform: translateY(100%);
        transition: 0.5s;
    }

    .why-card:hover::before {
        transform: translateY(0);
    }

    .why-card:hover {
        transform: translateY(-15px) scale(1.02);
        box-shadow: 0 20px 40px rgba(46,125,50,0.2);
        border-color: rgba(46,125,50,0.3);
    }

    .why-card i {
        font-size: 50px;
        color: #ff9800;
        margin-bottom: 20px;
        transition: 0.5s;
        display: inline-block;
    }

    .why-card:hover i {
        transform: scale(1.2) rotateY(180deg);
        color: #2e7d32;
    }

    .why-card h3 {
        font-size: 22px;
        color: #333;
        margin-bottom: 15px;
        transition: 0.3s;
    }

    .why-card:hover h3 {
        color: #2e7d32;
    }

    .why-card p {
        color: #666;
        line-height: 1.8;
        font-size: 15px;
        transition: 0.3s;
    }

    .why-card:hover p {
        color: #333;
    }

    /* ========== FARMER FEATURES SECTION ========== */
    .features-section {
        padding: 80px 40px;
        background: linear-gradient(135deg, #ffffff 0%, #f5f7fa 100%);
        position: relative;
    }

    .features-section h2 {
        text-align: center;
        font-size: 42px;
        color: #2e7d32;
        margin-bottom: 20px;
    }

    .features-section > p {
        text-align: center;
        color: #666;
        margin-bottom: 50px;
        font-size: 18px;
    }

    .features-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 30px;
        max-width: 1200px;
        margin: 0 auto;
    }

    .feature-item {
        text-align: center;
        padding: 30px;
        background: white;
        border-radius: 20px;
        transition: all 0.3s ease;
        box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    }

    .feature-item:hover {
        transform: translateY(-10px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    }

    .feature-item i {
        font-size: 50px;
        color: #ff9800;
        margin-bottom: 20px;
        transition: 0.3s;
    }

    .feature-item:hover i {
        transform: scale(1.1);
        color: #2e7d32;
    }

    .feature-item h4 {
        font-size: 20px;
        color: #333;
        margin-bottom: 15px;
    }

    .feature-item p {
        color: #666;
        line-height: 1.6;
    }

    /* ========== QUICK LINKS SECTION ========== */
    .quick-links {
        padding: 60px 40px;
        background: linear-gradient(135deg, #2e7d32, #1b5e20);
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    .quick-links::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        animation: rotate 20s linear infinite;
    }

    .quick-links h3 {
        color: white;
        font-size: 28px;
        margin-bottom: 30px;
        position: relative;
        z-index: 1;
    }

    .quick-links-buttons {
        display: flex;
        justify-content: center;
        gap: 20px;
        flex-wrap: wrap;
        position: relative;
        z-index: 1;
    }

    .quick-links-buttons a {
        padding: 14px 35px;
        background: rgba(255,255,255,0.2);
        color: white;
        text-decoration: none;
        border-radius: 50px;
        transition: all 0.3s ease;
        font-weight: 600;
        backdrop-filter: blur(5px);
        border: 1px solid rgba(255,255,255,0.3);
    }

    .quick-links-buttons a:hover {
        background: white;
        color: #2e7d32;
        transform: translateY(-3px);
        box-shadow: 0 5px 20px rgba(0,0,0,0.2);
    }

    .quick-links-buttons a i {
        margin-right: 8px;
    }

    /* ========== RESPONSIVE DESIGN ========== */
    @media (max-width: 1200px) {
        .farming-grid, .recycling-grid, .data-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 1024px) {
        .roles, .why-container {
            grid-template-columns: repeat(2, 1fr);
            padding: 60px 20px;
        }
        .hero-text h1 { font-size: 42px; }
    }

    @media (max-width: 768px) {
        .hero-text h1 { font-size: 32px; }
        .hero-text p { font-size: 18px; }
        .hero-buttons .hero-btn {
            display: block;
            margin: 15px auto;
            width: 200px;
        }
        .roles, .why-container, .farming-grid, .recycling-grid, .data-grid {
            grid-template-columns: 1fr;
        }
        .section-header h2, .why-farmcare h2, .features-section h2 {
            font-size: 32px;
        }
        .recycling-section {
            padding: 25px;
        }
    }

    @media (max-width: 480px) {
        .hero-text { padding: 30px 20px; }
        .hero-text h1 { font-size: 24px; }
        .hero-text p { font-size: 16px; }
        .role-card, .why-card, .farming-card { padding: 30px 20px; }
    }

    /* ========== SCROLL ANIMATIONS ========== */
    .fade-in {
        opacity: 0;
        transform: translateY(30px);
        transition: all 0.8s ease;
    }
    .fade-in.active {
        opacity: 1;
        transform: translateY(0);
    }
</style>
</head>
<body>

<!-- HERO SECTION WITH FARMING VIDEO BACKGROUND -->
<section class="hero" id="home">
    <video class="hero-video" autoplay muted loop playsinline poster="https://images.unsplash.com/photo-1500382017468-9049fed747ef?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80">
        <source src="https://cdn.pixabay.com/video/2022/05/10/117812-714262160_large.mp4" type="video/mp4">
        <source src="https://assets.mixkit.co/videos/preview/mixkit-farmer-working-in-a-green-field-19953-large.mp4" type="video/mp4">
    </video>
    <div class="hero-overlay"></div>
    <div class="hero-text">
        <h1>Welcome to <span>FarmCare</span></h1>
        <p>Smart Farming Management System - Connecting Farmers, Workers, and Customers</p>
        <div class="hero-buttons">
            <a href="#roles" class="hero-btn hero-btn-primary">Get Started</a>
            <a href="#why-farmcare" class="hero-btn hero-btn-secondary">Learn More</a>
        </div>
    </div>
</section>

<!-- INTEGRATED FARMING MODEL SECTION -->
<section class="integrated-farming" id="integrated-farming">
    <div class="section-header">
        <h2>🌾 Integrated Farming Model</h2>
        <p>A sustainable approach combining crop production, livestock, aquaculture, and resource recycling for maximum efficiency</p>
    </div>

    <div class="farming-grid">
        <!-- Crop Production Card -->
        <div class="farming-card" onclick="location.href='farmer/products.php'">
            <div class="card-icon">
                <i class="fas fa-seedling"></i>
            </div>
            <h3>Crop Production</h3>
            <p>High-yield organic crops, precision farming techniques, and seasonal crop planning for maximum productivity.</p>
            <div class="stats">
                <div class="stat-item">
                    <span class="stat-number" data-count="1250">1,250+</span>
                    <span class="stat-label">Acres Cultivated</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number" data-count="45">45+</span>
                    <span class="stat-label">Crop Varieties</span>
                </div>
            </div>
        </div>

        <!-- Livestock Management Card -->
        <div class="farming-card" onclick="location.href='farmer/livestock.php'">
            <div class="card-icon">
                <i class="fas fa-cow"></i>
            </div>
            <h3>Livestock Management</h3>
            <p>Integrated cattle, poultry, and goat farming with health monitoring and breeding management systems.</p>
            <div class="stats">
                <div class="stat-item">
                    <span class="stat-number" data-count="850">850+</span>
                    <span class="stat-label">Cattle Units</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number" data-count="3200">3,200+</span>
                    <span class="stat-label">Poultry Birds</span>
                </div>
            </div>
        </div>

        <!-- Fish Farming Card -->
        <div class="farming-card" onclick="location.href='farmer/fish-farming.php'">
            <div class="card-icon">
                <i class="fas fa-fish"></i>
            </div>
            <h3>Fish Farming</h3>
            <p>Aquaculture integrated with crop irrigation, polyculture systems, and sustainable pond management.</p>
            <div class="stats">
                <div class="stat-item">
                    <span class="stat-number" data-count="75">75+</span>
                    <span class="stat-label">Fish Ponds</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number" data-count="25000">25,000+</span>
                    <span class="stat-label">Fish Produced</span>
                </div>
            </div>
        </div>

        <!-- Resource Recycling Card -->
        <div class="farming-card" onclick="location.href='farmer/recycling.php'">
            <div class="card-icon">
                <i class="fas fa-recycle"></i>
            </div>
            <h3>Resource Recycling</h3>
            <p>Zero-waste farming with compost production, biogas generation, and water recycling systems.</p>
            <div class="stats">
                <div class="stat-item">
                    <span class="stat-number" data-count="500">500+</span>
                    <span class="stat-label">Tons Compost</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number" data-count="150">150+</span>
                    <span class="stat-label">Biogas Units</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Resource Recycling Detailed Section -->
    <div class="recycling-section">
        <div class="recycling-header">
            <h3><i class="fas fa-arrows-spin"></i> Circular Economy in Action</h3>
            <p>How our integrated system creates a sustainable farming ecosystem</p>
        </div>
        <div class="recycling-grid">
            <div class="recycle-card">
                <i class="fas fa-leaf"></i>
                <h4>Crop Residue</h4>
                <p>Converted into organic compost and animal feed</p>
            </div>
            <div class="recycle-card">
                <i class="fas fa-droplet"></i>
                <h4>Water Recycling</h4>
                <p>Aquaculture water used for crop irrigation</p>
            </div>
            <div class="recycle-card">
                <i class="fas fa-gas-pump"></i>
                <h4>Biogas Production</h4>
                <p>Animal waste converted to renewable energy</p>
            </div>
            <div class="recycle-card">
                <i class="fas fa-apple-alt"></i>
                <h4>Food Waste</h4>
                <p>Processed into organic fertilizers</p>
            </div>
        </div>
    </div>

    <!-- Live Real-Time Data Display -->
    <div class="live-data">
        <h3><i class="fas fa-chart-line"></i> Real-Time Farming Dashboard</h3>
        <div class="data-grid" id="liveDataGrid">
            <div class="data-card">
                <i class="fas fa-temperature-high"></i>
                <span class="data-value" id="tempValue">28.5</span>
                <span class="data-label">Temperature (°C)</span>
                <span class="trend-up">↑ 0.5</span>
            </div>
            <div class="data-card">
                <i class="fas fa-tint"></i>
                <span class="data-value" id="humidityValue">65</span>
                <span class="data-label">Humidity (%)</span>
                <span class="trend-down">↓ 2</span>
            </div>
            <div class="data-card">
                <i class="fas fa-hand-holding-usd"></i>
                <span class="data-value" id="yieldValue">2,450</span>
                <span class="data-label">Today's Yield (kg)</span>
                <span class="trend-up">↑ 120</span>
            </div>
            <div class="data-card">
                <i class="fas fa-charging-station"></i>
                <span class="data-value" id="biogasValue">320</span>
                <span class="data-label">Biogas (m³)</span>
                <span class="trend-up">↑ 15</span>
            </div>
        </div>
    </div>
</section>

<!-- USER ROLES SECTION -->
<section class="roles" id="roles">
    <?php if(!isset($_SESSION['user_id'])): ?>
        <a href="shop/login.php" class="role-card">
            <i class="fa-solid fa-user"></i>
            <h3>Customer</h3>
            <p>Shop fresh farm products directly from farmers</p>
            <span class="btn-role"><i class="fa-solid fa-right-to-bracket"></i> Customer Login</span>
        </a>
        <a href="farmer/login.php" class="role-card">
            <i class="fa-solid fa-tractor"></i>
            <h3>Farmer</h3>
            <p>Manage your farm, products, orders and earnings</p>
            <span class="btn-role"><i class="fa-solid fa-right-to-bracket"></i> Farmer Login</span>
        </a>
        <a href="worker/worker_login.php" class="role-card">
            <i class="fa-solid fa-user-gear"></i>
            <h3>Worker</h3>
            <p>Find farming jobs and manage your work</p>
            <span class="btn-role"><i class="fa-solid fa-right-to-bracket"></i> Worker Login</span>
        </a>
        <a href="admin/admin_login.php" class="role-card">
            <i class="fa-solid fa-user-shield"></i>
            <h3>Admin</h3>
            <p>Manage farmers, workers, and system settings</p>
            <span class="btn-role"><i class="fa-solid fa-right-to-bracket"></i> Admin Login</span>
        </a>
        
    <?php elseif($_SESSION['user_type'] == 'customer'): ?>
        <div class="role-card">
            <i class="fa-solid fa-store"></i>
            <h3>Welcome Back, <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?>!</h3>
            <p>Continue shopping for fresh farm products</p>
            <a href="shop/index.php" class="btn-role">Go to Shop</a>
        </div>
        <div class="role-card">
            <i class="fa-solid fa-shopping-cart"></i>
            <h3>My Orders</h3>
            <p>View your order history and tracking</p>
            <a href="shop/orders.php" class="btn-role">View Orders</a>
        </div>
        <div class="role-card">
            <i class="fa-solid fa-heart"></i>
            <h3>Wishlist</h3>
            <p>Your saved favorite products</p>
            <a href="shop/wishlist.php" class="btn-role">View Wishlist</a>
        </div>
        <div class="role-card">
            <i class="fa-solid fa-user"></i>
            <h3>My Profile</h3>
            <p>Update your account information</p>
            <a href="shop/profile.php" class="btn-role">Edit Profile</a>
        </div>
        
    <?php elseif($_SESSION['user_type'] == 'farmer'): ?>
        <div class="role-card">
            <i class="fa-solid fa-tractor"></i>
            <h3>Welcome Back, <?php echo htmlspecialchars($_SESSION['farm_name'] ?? $_SESSION['full_name'] ?? $_SESSION['username']); ?>!</h3>
            <p>Manage your farm products and orders</p>
            <a href="farmer/dashboard.php" class="btn-role">Go to Dashboard</a>
        </div>
        <div class="role-card">
            <i class="fa-solid fa-box"></i>
            <h3>Manage Products</h3>
            <p>Add, edit or remove your products</p>
            <a href="farmer/products.php" class="btn-role">Manage Products</a>
        </div>
        <div class="role-card">
            <i class="fa-solid fa-shopping-cart"></i>
            <h3>Orders</h3>
            <p>View and manage customer orders</p>
            <a href="farmer/orders.php" class="btn-role">View Orders</a>
        </div>
        <div class="role-card">
            <i class="fa-solid fa-chart-line"></i>
            <h3>Earnings</h3>
            <p>Track your sales and earnings</p>
            <a href="farmer/earnings.php" class="btn-role">View Reports</a>
        </div>
        
    <?php elseif($_SESSION['user_type'] == 'worker'): ?>
        <div class="role-card">
            <i class="fa-solid fa-user-gear"></i>
            <h3>Welcome Back, <?php echo htmlspecialchars($_SESSION['worker_name'] ?? $_SESSION['full_name'] ?? $_SESSION['username']); ?>!</h3>
            <p>Find and manage your farming jobs</p>
            <a href="worker/dashboard.php" class="btn-role">Go to Dashboard</a>
        </div>
        <div class="role-card">
            <i class="fa-solid fa-briefcase"></i>
            <h3>Available Jobs</h3>
            <p>Browse and apply for new jobs</p>
            <a href="worker/jobs.php" class="btn-role">Find Jobs</a>
        </div>
        <div class="role-card">
            <i class="fa-solid fa-clock"></i>
            <h3>My Jobs</h3>
            <p>Track your current and past jobs</p>
            <a href="worker/my-jobs.php" class="btn-role">View Jobs</a>
        </div>
        <div class="role-card">
            <i class="fa-solid fa-user"></i>
            <h3>My Profile</h3>
            <p>Update your work profile</p>
            <a href="worker/profile.php" class="btn-role">Edit Profile</a>
        </div>
        
    <?php elseif($_SESSION['user_type'] == 'admin'): ?>
        <div class="role-card">
            <i class="fa-solid fa-user-shield"></i>
            <h3>Welcome Admin, <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?>!</h3>
            <p>Manage the entire farming system</p>
            <a href="admin/dashboard.php" class="btn-role">Go to Dashboard</a>
        </div>
        <div class="role-card">
            <i class="fa-solid fa-users"></i>
            <h3>Manage Users</h3>
            <p>Manage farmers, workers, and customers</p>
            <a href="admin/users.php" class="btn-role">Manage Users</a>
        </div>
        <div class="role-card">
            <i class="fa-solid fa-box"></i>
            <h3>All Products</h3>
            <p>Manage all products in the system</p>
            <a href="admin/products.php" class="btn-role">Manage Products</a>
        </div>
        <div class="role-card">
            <i class="fa-solid fa-chart-line"></i>
            <h3>Reports</h3>
            <p>View system analytics and reports</p>
            <a href="admin/reports.php" class="btn-role">View Reports</a>
        </div>
    <?php endif; ?>
</section>

<!-- QUICK LINKS FOR FARMERS -->
<?php if(!isset($_SESSION['user_id'])): ?>
<section class="quick-links">
    <h3><i class="fa-solid fa-tractor"></i> Quick Access for Farmers</h3>
    <div class="quick-links-buttons">
        <a href="farmer/register.php"><i class="fa-solid fa-user-plus"></i> New Farmer? Register Here</a>
        <a href="farmer/login.php"><i class="fa-solid fa-right-to-bracket"></i> Farmer Login</a>
    </div>
</section>
<?php endif; ?>

<!-- WHY FARMCARE SECTION -->
<section class="why-farmcare" id="why-farmcare">
    <h2>Why Choose FarmCare?</h2>
    <div class="why-container">
        <div class="why-card">
            <i class="fa-solid fa-seedling"></i>
            <h3>Fresh From Farm</h3>
            <p>Directly sourced fresh vegetables and fruits directly from local farmers.</p>
        </div>
        <div class="why-card">
            <i class="fa-solid fa-handshake"></i>
            <h3>Fair Pricing</h3>
            <p>Transparent and fair pricing for farmers and customers with no middlemen.</p>
        </div>
        <div class="why-card">
            <i class="fa-solid fa-truck-fast"></i>
            <h3>Fast Delivery</h3>
            <p>Quick delivery with proper quality check and real-time tracking.</p>
        </div>
        <div class="why-card">
            <i class="fa-solid fa-shield-halved"></i>
            <h3>Trusted System</h3>
            <p>Secure and admin verified farming platform with 100% satisfaction.</p>
        </div>
    </div>
</section>

<!-- FARMER FEATURES SECTION -->
<section class="features-section">
    <h2>Farmer Features</h2>
    <p>Powerful tools to help you manage your farming business efficiently</p>
    <div class="features-grid">
        <div class="feature-item">
            <i class="fa-solid fa-chart-line"></i>
            <h4>Dashboard Analytics</h4>
            <p>Track your sales, orders, and earnings in real-time with detailed analytics</p>
        </div>
        <div class="feature-item">
            <i class="fa-solid fa-camera"></i>
            <h4>Product Management</h4>
            <p>Add products with images, categories, and stock management system</p>
        </div>
        <div class="feature-item">
            <i class="fa-solid fa-truck"></i>
            <h4>Order Tracking</h4>
            <p>Manage orders, update status, and print professional invoices</p>
        </div>
        <div class="feature-item">
            <i class="fa-solid fa-file-invoice"></i>
            <h4>Generate Reports</h4>
            <p>Sales reports, product performance, and detailed analytics</p>
        </div>
    </div>
</section>

<script>
    // Video fallback handling
    const video = document.querySelector('.hero-video');
    if(video) {
        video.addEventListener('error', function() {
            this.style.display = 'none';
            document.querySelector('.hero').classList.add('video-error');
        });
    }

    // Animated counter for statistics
    function animateNumbers() {
        const statNumbers = document.querySelectorAll('.stat-number');
        statNumbers.forEach(stat => {
            const target = parseInt(stat.getAttribute('data-count'));
            let current = 0;
            const increment = target / 50;
            const updateNumber = () => {
                current += increment;
                if(current < target) {
                    stat.textContent = Math.ceil(current).toLocaleString() + '+';
                    requestAnimationFrame(updateNumber);
                } else {
                    stat.textContent = target.toLocaleString() + '+';
                }
            };
            updateNumber();
        });
    }

    // Live data simulation
    function updateLiveData() {
        const tempElement = document.getElementById('tempValue');
        const humidityElement = document.getElementById('humidityValue');
        const yieldElement = document.getElementById('yieldValue');
        const biogasElement = document.getElementById('biogasValue');
        
        if(tempElement) {
            let temp = parseFloat(tempElement.textContent);
            let newTemp = (temp + (Math.random() - 0.5) * 0.8).toFixed(1);
            tempElement.textContent = newTemp;
        }
        
        if(humidityElement) {
            let humidity = parseInt(humidityElement.textContent);
            let newHumidity = humidity + Math.floor((Math.random() - 0.5) * 6);
            newHumidity = Math.min(100, Math.max(20, newHumidity));
            humidityElement.textContent = newHumidity;
        }
        
        if(yieldElement) {
            let yieldVal = parseInt(yieldElement.textContent);
            let newYield = yieldVal + Math.floor((Math.random() - 0.5) * 30);
            newYield = Math.max(0, newYield);
            yieldElement.textContent = newYield.toLocaleString();
        }
        
        if(biogasElement) {
            let biogas = parseInt(biogasElement.textContent);
            let newBiogas = biogas + Math.floor((Math.random() - 0.5) * 10);
            newBiogas = Math.max(0, newBiogas);
            biogasElement.textContent = newBiogas;
        }
    }

    // Scroll animations
    function checkScroll() {
        const elements = document.querySelectorAll('.role-card, .why-card, .feature-item, .farming-card, .recycle-card, .data-card');
        elements.forEach(element => {
            const elementTop = element.getBoundingClientRect().top;
            const windowHeight = window.innerHeight;
            if(elementTop < windowHeight - 100) {
                element.style.opacity = '1';
                element.style.transform = 'translateY(0)';
            }
        });
    }

    // Initialize fade-in elements
    document.querySelectorAll('.role-card, .why-card, .feature-item, .farming-card, .recycle-card, .data-card').forEach(el => {
        el.classList.add('fade-in');
    });

    // Run animations on load
    window.addEventListener('load', () => {
        checkScroll();
        animateNumbers();
        // Update live data every 5 seconds
        setInterval(updateLiveData, 5000);
    });
    
    window.addEventListener('scroll', checkScroll);

    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if(target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });
</script>

<?php include 'footer.php'; ?>
</body>
</html>