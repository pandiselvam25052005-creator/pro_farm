<?php
session_start();
include_once "../database/db.php";

// Check database connection
if (!isset($conn) || !$conn) {
    die("Database connection failed");
}

// Set header variables
$page_title = "Market News & Prices - FarmCare";
$active_nav = "news";
$search_val = isset($_GET['search']) ? $_GET['search'] : '';

// Calculate cart count for header
$cart_count = 0;
if(isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach($_SESSION['cart'] as $item) {
        $cart_count += isset($item['quantity']) ? $item['quantity'] : 1;
    }
}

// Get filter parameters
$news_category = isset($_GET['news_category']) ? mysqli_real_escape_string($conn, $_GET['news_category']) : '';
$commodity_filter = isset($_GET['commodity']) ? mysqli_real_escape_string($conn, $_GET['commodity']) : '';
$date_filter = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Pagination for news
$news_page = isset($_GET['news_page']) ? (int)$_GET['news_page'] : 1;
$news_limit = 9;
$news_offset = ($news_page - 1) * $news_limit;

// Get featured news
$featured_query = "SELECT * FROM market_news 
                   WHERE status = 'published' AND is_featured = 1 
                   ORDER BY published_date DESC LIMIT 1";
$featured_news = mysqli_query($conn, $featured_query);
$featured = mysqli_fetch_assoc($featured_news);

// Build news query
$news_query = "SELECT * FROM market_news WHERE status = 'published'";
$news_count_query = "SELECT COUNT(*) as total FROM market_news WHERE status = 'published'";

if($news_category) {
    $news_query .= " AND category = '$news_category'";
    $news_count_query .= " AND category = '$news_category'";
}

$news_query .= " ORDER BY published_date DESC LIMIT $news_offset, $news_limit";
$news_result = mysqli_query($conn, $news_query);

// Get total news count for pagination
$news_count_result = mysqli_query($conn, $news_count_query);
$news_total = mysqli_fetch_assoc($news_count_result)['total'];
$news_total_pages = ceil($news_total / $news_limit);

// Get market prices for today
$prices_query = "SELECT * FROM market_prices WHERE price_date = '$date_filter'";
if($commodity_filter) {
    $prices_query .= " AND commodity LIKE '%$commodity_filter%'";
}
$prices_query .= " ORDER BY commodity ASC";
$prices_result = mysqli_query($conn, $prices_query);

// Get distinct commodities for filter
$commodities = mysqli_query($conn, "SELECT DISTINCT commodity FROM market_prices ORDER BY commodity");

// Get news categories for filter
$categories = mysqli_query($conn, "SELECT DISTINCT category FROM market_news WHERE status = 'published'");

// Get price summary statistics
$summary_query = "SELECT 
                    COUNT(DISTINCT commodity) as total_commodities,
                    AVG(modal_price) as avg_price,
                    MIN(modal_price) as min_price,
                    MAX(modal_price) as max_price
                  FROM market_prices WHERE price_date = '$date_filter'";
$summary_result = mysqli_query($conn, $summary_query);
$summary = mysqli_fetch_assoc($summary_result);

// Get top gaining commodities
$gaining_query = "SELECT commodity, modal_price, 
                         (modal_price - LAG(modal_price) OVER (PARTITION BY commodity ORDER BY price_date)) as price_change
                  FROM market_prices 
                  WHERE price_date >= DATE_SUB('$date_filter', INTERVAL 1 DAY)
                  ORDER BY price_change DESC LIMIT 5";
$gaining_result = mysqli_query($conn, $gaining_query);

// Get user info if logged in
$user = null;
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
if($user_id) {
    $user_query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id");
    $user = mysqli_fetch_assoc($user_query);
}

// Include the header
include_once $_SERVER['DOCUMENT_ROOT'] . '/pro_farm/header.php';
?>

<style>
    /* ========== MARKET NEWS STYLES ========== */
    .main-container {
        max-width: 1400px;
        margin: 30px auto;
        padding: 0 20px;
    }

    /* Hero Section */
    .hero-section {
        background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), 
                    url('https://images.unsplash.com/photo-1532012197267-da84d127e765?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');
        background-size: cover;
        background-position: center;
        border-radius: 15px;
        padding: 60px 40px;
        color: white;
        margin-bottom: 30px;
    }

    .hero-content h1 {
        font-size: 42px;
        margin-bottom: 15px;
        animation: slideInLeft 1s ease;
    }

    .hero-content p {
        font-size: 18px;
        opacity: 0.9;
        max-width: 600px;
        animation: slideInRight 1s ease 0.3s both;
    }

    /* Stats Cards */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        border-radius: 10px;
        padding: 25px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        text-align: center;
        transition: all 0.3s ease;
        animation: slideInUp 0.8s ease;
        animation-fill-mode: both;
    }

    .stat-card:nth-child(1) { animation-delay: 0.1s; }
    .stat-card:nth-child(2) { animation-delay: 0.2s; }
    .stat-card:nth-child(3) { animation-delay: 0.3s; }
    .stat-card:nth-child(4) { animation-delay: 0.4s; }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 20px rgba(0,0,0,0.15);
    }

    .stat-card i {
        font-size: 30px;
        color: var(--fc-green);
        margin-bottom: 10px;
    }

    .stat-card h3 {
        font-size: 28px;
        color: var(--fc-dark);
        margin-bottom: 5px;
    }

    .stat-card p {
        color: var(--fc-text-light);
    }

    /* Market Section */
    .market-section {
        background: white;
        border-radius: 15px;
        padding: 30px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        margin-bottom: 40px;
    }

    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        flex-wrap: wrap;
        gap: 15px;
    }

    .section-header h2 {
        color: var(--fc-green);
        font-size: 24px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .date-picker {
        padding: 10px 15px;
        border: 2px solid #e0e0e0;
        border-radius: 8px;
        outline: none;
        font-size: 14px;
        transition: 0.3s;
    }

    .date-picker:focus {
        border-color: var(--fc-green);
    }

    .filter-group {
        display: flex;
        gap: 15px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }

    .filter-select {
        padding: 10px 15px;
        border: 2px solid #e0e0e0;
        border-radius: 8px;
        min-width: 200px;
        outline: none;
        font-size: 14px;
        transition: 0.3s;
    }

    .filter-select:focus {
        border-color: var(--fc-green);
    }

    /* Price Table */
    .price-table-container {
        overflow-x: auto;
        border-radius: 10px;
        border: 1px solid #eee;
    }

    .price-table {
        width: 100%;
        border-collapse: collapse;
    }

    .price-table th {
        background: var(--fc-green);
        color: white;
        padding: 15px;
        text-align: left;
        font-weight: 600;
    }

    .price-table td {
        padding: 12px 15px;
        border-bottom: 1px solid #eee;
    }

    .price-table tbody tr:hover {
        background: var(--fc-lite);
    }

    .trend-badge {
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        display: inline-block;
    }

    .trend-badge.up {
        background: #ffebee;
        color: var(--fc-red);
    }

    .trend-badge.down {
        background: #e8f5e9;
        color: var(--fc-green);
    }

    .trend-badge.stable {
        background: #fff3e0;
        color: var(--fc-org);
    }

    /* Featured News */
    .featured-news {
        margin-bottom: 40px;
    }

    .featured-card {
        background: white;
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 30px;
        transition: 0.3s;
    }

    .featured-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 20px rgba(0,0,0,0.15);
    }

    .featured-image {
        height: 400px;
        overflow: hidden;
    }

    .featured-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: 0.5s;
    }

    .featured-card:hover .featured-image img {
        transform: scale(1.05);
    }

    .featured-content {
        padding: 40px 40px 40px 0;
    }

    .featured-badge {
        background: var(--fc-org);
        color: white;
        padding: 5px 15px;
        border-radius: 25px;
        font-size: 12px;
        display: inline-block;
        margin-bottom: 15px;
    }

    .featured-content h2 {
        font-size: 28px;
        margin-bottom: 15px;
        color: var(--fc-dark);
    }

    .featured-meta {
        color: #999;
        font-size: 14px;
        margin-bottom: 15px;
    }

    .featured-meta i {
        margin-right: 5px;
    }

    .featured-excerpt {
        color: var(--fc-text-light);
        margin-bottom: 20px;
        line-height: 1.8;
    }

    .read-more {
        color: var(--fc-green);
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: 0.3s;
    }

    .read-more:hover {
        gap: 10px;
        color: var(--fc-org);
    }

    /* Category Filter */
    .category-filter {
        display: flex;
        gap: 10px;
        margin-bottom: 25px;
        flex-wrap: wrap;
    }

    .category-btn {
        padding: 8px 20px;
        background: white;
        border: 2px solid #e0e0e0;
        border-radius: 25px;
        cursor: pointer;
        transition: 0.3s;
        font-weight: 500;
    }

    .category-btn:hover,
    .category-btn.active {
        background: var(--fc-green);
        border-color: var(--fc-green);
        color: white;
    }

    /* News Grid */
    .news-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 25px;
        margin-bottom: 40px;
    }

    .news-card {
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        transition: 0.3s;
        animation: slideInUp 0.8s ease;
        animation-fill-mode: both;
    }

    .news-card:nth-child(1) { animation-delay: 0.1s; }
    .news-card:nth-child(2) { animation-delay: 0.2s; }
    .news-card:nth-child(3) { animation-delay: 0.3s; }
    .news-card:nth-child(4) { animation-delay: 0.4s; }
    .news-card:nth-child(5) { animation-delay: 0.5s; }
    .news-card:nth-child(6) { animation-delay: 0.6s; }

    .news-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 20px rgba(0,0,0,0.15);
    }

    .news-image {
        height: 200px;
        overflow: hidden;
    }

    .news-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: 0.5s;
    }

    .news-card:hover .news-image img {
        transform: scale(1.1);
    }

    .news-content {
        padding: 20px;
    }

    .news-category {
        display: inline-block;
        padding: 4px 12px;
        background: var(--fc-lite);
        color: var(--fc-green);
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 12px;
    }

    .news-title {
        font-size: 18px;
        font-weight: 600;
        margin-bottom: 10px;
        line-height: 1.4;
    }

    .news-title a {
        color: var(--fc-text);
        text-decoration: none;
        transition: 0.3s;
    }

    .news-title a:hover {
        color: var(--fc-green);
    }

    .news-meta {
        color: #999;
        font-size: 13px;
        margin-bottom: 12px;
    }

    .news-meta i {
        margin-right: 5px;
    }

    .news-excerpt {
        color: var(--fc-text-light);
        font-size: 14px;
        line-height: 1.6;
        margin-bottom: 15px;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .news-stats {
        display: flex;
        gap: 15px;
        color: #999;
        font-size: 13px;
    }

    /* Pagination */
    .pagination {
        display: flex;
        justify-content: center;
        gap: 10px;
        margin-top: 30px;
    }

    .page-link {
        padding: 10px 15px;
        background: white;
        border-radius: 8px;
        text-decoration: none;
        color: var(--fc-text);
        transition: 0.3s;
        border: 1px solid #eee;
    }

    .page-link:hover,
    .page-link.active {
        background: var(--fc-green);
        color: white;
        border-color: var(--fc-green);
    }

    /* Footer */
    .footer {
        background: linear-gradient(135deg, #1a2e1a, #2e7d32);
        color: white;
        padding: 60px 0 20px;
        margin-top: 50px;
    }

    .footer-container {
        max-width: 1200px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 40px;
        padding: 0 20px;
    }

    .footer-box h3 {
        color: #ff9800;
        margin-bottom: 20px;
    }

    .footer-box a {
        display: block;
        color: #ddd;
        text-decoration: none;
        margin-bottom: 10px;
        transition: 0.3s;
    }

    .footer-box a:hover {
        color: #ff9800;
        padding-left: 10px;
    }

    .footer-bottom {
        text-align: center;
        padding-top: 20px;
        margin-top: 20px;
        border-top: 1px solid rgba(255,255,255,0.1);
    }

    /* Responsive */
    @media (max-width: 1024px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .news-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 768px) {
        .featured-card {
            grid-template-columns: 1fr;
        }
        
        .featured-content {
            padding: 30px;
        }
        
        .news-grid {
            grid-template-columns: 1fr;
        }
        
        .footer-container {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .hero-content h1 {
            font-size: 28px;
        }
    }

    @media (max-width: 480px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .footer-container {
            grid-template-columns: 1fr;
        }
    }
</style>

<!-- Main Content -->
<div class="main-container">
    <!-- Hero Section -->
    <div class="hero-section">
        <div class="hero-content">
            <h1>Market News & Prices</h1>
            <p>Stay updated with the latest market trends, commodity prices, and agricultural news. Get real-time information to make informed decisions for your farm.</p>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <i class="fas fa-chart-line"></i>
            <h3><?php echo $summary['total_commodities'] ?: 0; ?></h3>
            <p>Commodities Tracked</p>
        </div>
        <div class="stat-card">
            <i class="fas fa-rupee-sign"></i>
            <h3>₹<?php echo number_format($summary['avg_price'] ?: 0, 2); ?></h3>
            <p>Average Price</p>
        </div>
        <div class="stat-card">
            <i class="fas fa-arrow-up"></i>
            <h3>₹<?php echo number_format($summary['max_price'] ?: 0, 2); ?></h3>
            <p>Highest Price</p>
        </div>
        <div class="stat-card">
            <i class="fas fa-arrow-down"></i>
            <h3>₹<?php echo number_format($summary['min_price'] ?: 0, 2); ?></h3>
            <p>Lowest Price</p>
        </div>
    </div>

    <!-- Market Prices Section -->
    <section class="market-section">
        <div class="section-header">
            <h2><i class="fas fa-chart-line"></i> Today's Market Prices (<?php echo date('d M Y', strtotime($date_filter)); ?>)</h2>
            <input type="date" class="date-picker" value="<?php echo $date_filter; ?>" onchange="changeDate(this.value)">
        </div>

        <!-- Filters -->
        <div class="filter-group">
            <select class="filter-select" onchange="filterCommodity(this.value)">
                <option value="">All Commodities</option>
                <?php while($com = mysqli_fetch_assoc($commodities)): ?>
                    <option value="<?php echo $com['commodity']; ?>" <?php echo $commodity_filter == $com['commodity'] ? 'selected' : ''; ?>>
                        <?php echo $com['commodity']; ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <!-- Price Table -->
        <div class="price-table-container">
            <table class="price-table">
                <thead>
                    <tr>
                        <th>Commodity</th>
                        <th>Variety</th>
                        <th>Market</th>
                        <th>Min Price (₹)</th>
                        <th>Max Price (₹)</th>
                        <th>Modal Price (₹)</th>
                        <th>Unit</th>
                        <th>Trend</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($prices_result) > 0): ?>
                        <?php while($price = mysqli_fetch_assoc($prices_result)): ?>
                            <tr>
                                <td><strong><?php echo $price['commodity']; ?></strong></td>
                                <td><?php echo $price['variety'] ?: 'General'; ?></td>
                                <td><?php echo $price['market_name'] ?: 'All Markets'; ?></td>
                                <td>₹<?php echo number_format($price['min_price'], 2); ?></td>
                                <td>₹<?php echo number_format($price['max_price'], 2); ?></td>
                                <td><strong>₹<?php echo number_format($price['modal_price'], 2); ?></strong></td>
                                <td>/<?php echo $price['unit']; ?></td>
                                <td>
                                    <?php if($price['trend'] == 'up'): ?>
                                        <span class="trend-badge up"><i class="fas fa-arrow-up"></i> Up</span>
                                    <?php elseif($price['trend'] == 'down'): ?>
                                        <span class="trend-badge down"><i class="fas fa-arrow-down"></i> Down</span>
                                    <?php else: ?>
                                        <span class="trend-badge stable"><i class="fas fa-minus"></i> Stable</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 40px;">
                                <i class="fas fa-chart-line" style="font-size: 48px; color: #ccc; margin-bottom: 15px;"></i>
                                <p>No price data available for selected date</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Featured News -->
    <?php if($featured): ?>
    <section class="featured-news">
        <div class="section-header">
            <h2><i class="fas fa-star"></i> Featured News</h2>
        </div>
        <div class="featured-card">
            <div class="featured-image">
                <img src="<?php echo $featured['image'] ?: 'https://images.unsplash.com/photo-1532012197267-da84d127e765?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80'; ?>" 
                     alt="<?php echo $featured['title']; ?>">
            </div>
            <div class="featured-content">
                <span class="featured-badge"><?php echo $featured['category']; ?></span>
                <h2><?php echo $featured['title']; ?></h2>
                <div class="featured-meta">
                    <span><i class="fas fa-calendar"></i> <?php echo date('d M Y', strtotime($featured['published_date'])); ?></span>
                    <span style="margin-left: 15px;"><i class="fas fa-eye"></i> <?php echo number_format($featured['views']); ?> views</span>
                </div>
                <div class="featured-excerpt">
                    <?php echo substr(strip_tags($featured['content']), 0, 300); ?>...
                </div>
                <a href="news_detail.php?id=<?php echo $featured['news_id']; ?>" class="read-more">
                    Read Full Article <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- News Section -->
    <section class="market-section">
        <div class="section-header">
            <h2><i class="fas fa-newspaper"></i> Latest Agricultural News</h2>
            <div class="category-filter">
                <button class="category-btn <?php echo !$news_category ? 'active' : ''; ?>" onclick="filterNews('')">All</button>
                <?php while($cat = mysqli_fetch_assoc($categories)): ?>
                    <button class="category-btn <?php echo $news_category == $cat['category'] ? 'active' : ''; ?>" 
                            onclick="filterNews('<?php echo $cat['category']; ?>')">
                        <?php echo $cat['category']; ?>
                    </button>
                <?php endwhile; ?>
            </div>
        </div>

        <div class="news-grid">
            <?php if(mysqli_num_rows($news_result) > 0): ?>
                <?php while($news = mysqli_fetch_assoc($news_result)): ?>
                    <div class="news-card">
                        <div class="news-image">
                            <img src="<?php echo $news['image'] ?: 'https://images.unsplash.com/photo-1532012197267-da84d127e765?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80'; ?>" 
                                 alt="<?php echo $news['title']; ?>">
                        </div>
                        <div class="news-content">
                            <span class="news-category"><?php echo $news['category']; ?></span>
                            <h3 class="news-title">
                                <a href="news_detail.php?id=<?php echo $news['news_id']; ?>">
                                    <?php echo $news['title']; ?>
                                </a>
                            </h3>
                            <div class="news-meta">
                                <span><i class="fas fa-calendar"></i> <?php echo date('d M Y', strtotime($news['published_date'])); ?></span>
                                <span style="margin-left: 10px;"><i class="fas fa-user"></i> <?php echo $news['author'] ?: 'FarmCare'; ?></span>
                            </div>
                            <div class="news-excerpt">
                                <?php echo substr(strip_tags($news['content']), 0, 120); ?>...
                            </div>
                            <div class="news-stats">
                                <span><i class="fas fa-eye"></i> <?php echo number_format($news['views']); ?></span>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 60px;">
                    <i class="fas fa-newspaper" style="font-size: 60px; color: #ccc; margin-bottom: 20px;"></i>
                    <h3>No news articles found</h3>
                    <p>Check back later for updates</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if($news_total_pages > 1): ?>
        <div class="pagination">
            <?php if($news_page > 1): ?>
                <a href="?news_page=<?php echo $news_page-1; ?>&news_category=<?php echo $news_category; ?>" class="page-link">
                    <i class="fas fa-chevron-left"></i>
                </a>
            <?php endif; ?>
            
            <?php for($i = 1; $i <= $news_total_pages; $i++): ?>
                <a href="?news_page=<?php echo $i; ?>&news_category=<?php echo $news_category; ?>" 
                   class="page-link <?php echo $i == $news_page ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
            
            <?php if($news_page < $news_total_pages): ?>
                <a href="?news_page=<?php echo $news_page+1; ?>&news_category=<?php echo $news_category; ?>" class="page-link">
                    <i class="fas fa-chevron-right"></i>
                </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </section>
</div>

<!-- Footer -->
<?php include_once $_SERVER['DOCUMENT_ROOT'] . '/pro_farm/footer.php'; ?>

<script>
    function filterNews(category) {
        window.location.href = '?news_page=1&news_category=' + encodeURIComponent(category);
    }

    function filterCommodity(commodity) {
        let url = new URL(window.location.href);
        if(commodity) {
            url.searchParams.set('commodity', commodity);
        } else {
            url.searchParams.delete('commodity');
        }
        window.location.href = url.toString();
    }

    function changeDate(date) {
        let url = new URL(window.location.href);
        url.searchParams.set('date', date);
        window.location.href = url.toString();
    }
</script>

</body>
</html>