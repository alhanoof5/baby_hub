<?php
session_start();
require_once 'config.php';

// جلب الفئات المختلفة للأسئلة
$categories_sql = "SELECT DISTINCT category FROM faqs WHERE is_active = TRUE ORDER BY category";
$categories_stmt = $pdo->query($categories_sql);
$categories = $categories_stmt->fetchAll();

// جلب جميع الأسئلة النشطة
$faqs_sql = "SELECT * FROM faqs WHERE is_active = TRUE ORDER BY category, `order`";
$faqs_stmt = $pdo->query($faqs_sql);
$all_faqs = $faqs_stmt->fetchAll();

// تجميع الأسئلة حسب الفئة
$faqs_by_category = [];
foreach ($all_faqs as $faq) {
    $faqs_by_category[$faq['category']][] = $faq;
}

// معالجة البحث
$search_results = [];
$search_query = '';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['search'])) {
    $search_query = trim($_GET['search']);
    if (!empty($search_query)) {
        $search_sql = "
            SELECT * FROM faqs 
            WHERE is_active = TRUE 
            AND (question LIKE ? OR answer LIKE ? OR category LIKE ?)
            ORDER BY category, `order`
        ";
        $search_stmt = $pdo->prepare($search_sql);
        $search_term = "%$search_query%";
        $search_stmt->execute([$search_term, $search_term, $search_term]);
        $search_results = $search_stmt->fetchAll();
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الأسئلة الشائعة - بيبي هب</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #4ECDC4;
            --secondary: #FF6B6B;
            --accent: #FFE66D;
            --dark: #1A535C;
            --light: #F7FFF7;
            --white: #FFFFFF;
            --gray: #6B7A8A;
            --success: #4CAF50;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Cairo', sans-serif;
        }
        
        body {
            background-color: var(--light);
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Header Styles */
        header {
            background: linear-gradient(135deg, var(--primary) 0%, #1A535C 100%);
            color: white;
            box-shadow: 0 4px 20px rgba(26, 83, 92, 0.3);
            position: sticky;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
        }
        
        .logo {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: white;
            font-weight: 800;
            font-size: 1.5rem;
        }
        
        .logo img {
            width: 120px;
            height: auto;
        }
        
        nav ul {
            display: flex;
            list-style: none;
            gap: 25px;
        }
        
        nav ul li a {
            color: white;
            text-decoration: none;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 20px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        nav ul li a:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }
        
        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
            color: white;
        }
        
        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            border: 2px solid rgba(255, 255, 255, 0.3);
        }
        
        /* Hero Section */
        .hero-section {
            background: linear-gradient(135deg, var(--primary), var(--dark));
            color: white;
            padding: 80px 0;
            text-align: center;
            margin-bottom: 50px;
            border-radius: 0 0 30px 30px;
        }
        
        .hero-section h1 {
            font-size: 3rem;
            margin-bottom: 20px;
            font-weight: 800;
        }
        
        .hero-section p {
            font-size: 1.2rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }
        
        /* Search Section */
        .search-section {
            background: var(--white);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 40px;
            text-align: center;
        }
        
        .search-box {
            max-width: 600px;
            margin: 0 auto;
            position: relative;
        }
        
        .search-box input {
            width: 100%;
            padding: 18px 60px 18px 20px;
            border: 3px solid var(--primary);
            border-radius: 50px;
            font-size: 1.1rem;
            background: var(--light);
            transition: all 0.3s ease;
        }
        
        .search-box input:focus {
            outline: none;
            box-shadow: 0 0 0 4px rgba(78, 205, 196, 0.2);
        }
        
        .search-box button {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: var(--primary);
            border: none;
            color: white;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .search-box button:hover {
            background: var(--dark);
            transform: translateY(-50%) scale(1.1);
        }
        
        /* FAQs Section */
        .faqs-container {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
            margin-bottom: 60px;
        }
        
        .categories-sidebar {
            background: var(--white);
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            height: fit-content;
            position: sticky;
            top: 100px;
        }
        
        .categories-sidebar h3 {
            color: var(--dark);
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light);
            font-size: 1.3rem;
        }
        
        .category-list {
            list-style: none;
        }
        
        .category-list li {
            margin-bottom: 10px;
        }
        
        .category-list a {
            display: block;
            padding: 12px 15px;
            color: var(--dark);
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s ease;
            font-weight: 600;
            border: 2px solid transparent;
        }
        
        .category-list a:hover, .category-list a.active {
            background: linear-gradient(135deg, var(--light), #e8f4f3);
            color: var(--primary);
            border-color: var(--primary);
            transform: translateX(-5px);
        }
        
        .faqs-content {
            background: var(--white);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .category-section {
            margin-bottom: 40px;
        }
        
        .category-section:last-child {
            margin-bottom: 0;
        }
        
        .category-title {
            color: var(--dark);
            font-size: 1.8rem;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 3px solid var(--primary);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .faq-item {
            background: var(--light);
            border-radius: 15px;
            margin-bottom: 15px;
            border: 2px solid #e8f4f3;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        
        .faq-item:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .faq-question {
            padding: 20px 25px;
            background: var(--white);
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 700;
            color: var(--dark);
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }
        
        .faq-question:hover {
            background: #f8fdfc;
        }
        
        .faq-question i {
            color: var(--primary);
            transition: transform 0.3s ease;
        }
        
        .faq-answer {
            padding: 0 25px;
            max-height: 0;
            overflow: hidden;
            transition: all 0.3s ease;
            background: var(--white);
            color: var(--gray);
            line-height: 1.8;
        }
        
        .faq-item.active .faq-answer {
            padding: 0 25px 25px;
            max-height: 500px;
        }
        
        .faq-item.active .faq-question i {
            transform: rotate(180deg);
        }
        
        /* Search Results */
        .search-results {
            background: var(--white);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 40px;
        }
        
        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light);
        }
        
        .results-count {
            color: var(--gray);
            font-size: 1rem;
        }
        
        .no-results {
            text-align: center;
            padding: 40px;
            color: var(--gray);
        }
        
        .no-results i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #ddd;
        }
        
        /* Contact Section */
        .contact-section {
            background: linear-gradient(135deg, var(--primary), var(--dark));
            color: white;
            padding: 60px 0;
            border-radius: 30px;
            text-align: center;
            margin-bottom: 60px;
        }
        
        .contact-section h2 {
            font-size: 2.5rem;
            margin-bottom: 20px;
        }
        
        .contact-section p {
            font-size: 1.1rem;
            margin-bottom: 30px;
            opacity: 0.9;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .btn {
            padding: 15px 35px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 1.1rem;
        }
        
        .btn-primary {
            background: var(--white);
            color: var(--primary);
            box-shadow: 0 6px 20px rgba(0,0,0,0.2);
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        
        .btn-outline {
            border: 2px solid var(--white);
            color: var(--white);
            background: transparent;
        }
        
        .btn-outline:hover {
            background: var(--white);
            color: var(--primary);
        }
        
        /* Footer */
        footer {
            background: linear-gradient(135deg, var(--dark), #14444c);
            color: white;
            padding: 60px 0 20px;
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }
        
        .footer-column h3 {
            margin-bottom: 25px;
            position: relative;
            padding-bottom: 15px;
            font-size: 1.3rem;
        }
        
        .footer-column h3:after {
            content: '';
            position: absolute;
            bottom: 0;
            right: 0;
            width: 50px;
            height: 3px;
            background: var(--primary);
            border-radius: 2px;
        }
        
        .footer-column ul {
            list-style: none;
        }
        
        .footer-column ul li {
            margin-bottom: 15px;
        }
        
        .footer-column ul li a {
            color: #ddd;
            text-decoration: none;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .footer-column ul li a:hover {
            color: var(--primary);
            transform: translateX(-5px);
        }
        
        .social-links {
            display: flex;
            margin-top: 25px;
            gap: 12px;
        }
        
        .social-links a {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            color: white;
            text-decoration: none;
        }
        
        .social-links a:hover {
            background: var(--primary);
            transform: translateY(-5px);
        }
        
        .copyright {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid rgba(255,255,255,0.1);
            font-size: 0.9rem;
            color: #aaa;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .faqs-container {
                grid-template-columns: 1fr;
            }
            
            .categories-sidebar {
                position: static;
                order: 2;
            }
            
            .faqs-content {
                order: 1;
            }
            
            .hero-section h1 {
                font-size: 2.2rem;
            }
            
            .header-content {
                flex-direction: column;
                gap: 15px;
            }
            
            nav ul {
                flex-wrap: wrap;
                justify-content: center;
                gap: 10px;
            }
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container">
            <div class="header-content">
                <a href="index.php" class="logo">
                    <img src="./logo-removebg-preview (2).png" alt="Baby Hub">
                </a>
                
                <nav>
                    <ul>
                        <li><a href="index.php"><i class="fas fa-home"></i> الرئيسية</a></li>
                        <li><a href="products.php"><i class="fas fa-th-large"></i> التصنيفات</a></li>
                        <li><a href="how-to-sell.php"><i class="fas fa-store"></i> كيف أبيع</a></li>
                        <li><a href="faqs.php"><i class="fas fa-question-circle"></i> الأسئلة الشائعة</a></li>
                        <li><a href="cart.php"><i class="fas fa-shopping-cart"></i> سلة التسوق</a></li>
                    </ul>
                </nav>
                
                <div class="user-menu">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <div class="user-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <a href="profile.php" style="color: white; text-decoration: none;">لوحة التحكم</a>
                    <?php else: ?>
                        <a href="login.php" style="color: white; text-decoration: none;">تسجيل الدخول</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero-section fade-in-up">
        <div class="container">
            <h1><i class="fas fa-question-circle"></i> الأسئلة الشائعة</h1>
            <p>ابحث عن إجابات للأسئلة الأكثر شيوعاً حول استخدام منصة بيبي هب</p>
        </div>
    </section>

    <!-- Main Content -->
    <main class="container">
        <!-- Search Section -->
        <section class="search-section fade-in-up">
            <h2 style="color: var(--dark); margin-bottom: 20px;">ابحث في الأسئلة الشائعة</h2>
            <form method="GET" class="search-box">
                <input type="text" name="search" placeholder="اكتب كلمة البحث هنا..." value="<?php echo htmlspecialchars($search_query); ?>">
                <button type="submit">
                    <i class="fas fa-search"></i>
                </button>
            </form>
        </section>

        <?php if (!empty($search_query) && !empty($search_results)): ?>
        <!-- Search Results -->
        <section class="search-results fade-in-up">
            <div class="results-header">
                <h2 style="color: var(--dark);">نتائج البحث عن "<?php echo htmlspecialchars($search_query); ?>"</h2>
                <span class="results-count"><?php echo count($search_results); ?> نتيجة</span>
            </div>
            
            <div class="faqs-content">
                <?php foreach($search_results as $faq): ?>
                <div class="faq-item">
                    <div class="faq-question">
                        <span><?php echo htmlspecialchars($faq['question']); ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p><?php echo nl2br(htmlspecialchars($faq['answer'])); ?></p>
                        <div style="margin-top: 15px; padding: 10px; background: #f8f9fa; border-radius: 8px; font-size: 0.9rem; color: var(--gray);">
                            <i class="fas fa-tag"></i> الفئة: <?php echo htmlspecialchars($faq['category']); ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php elseif (!empty($search_query)): ?>
        <!-- No Results -->
        <section class="search-results fade-in-up">
            <div class="no-results">
                <i class="fas fa-search"></i>
                <h3 style="color: var(--dark); margin-bottom: 15px;">لم نعثر على نتائج</h3>
                <p>لم نتمكن من العثور على أسئلة تطابق بحثك "<?php echo htmlspecialchars($search_query); ?>"</p>
                <a href="faqs.php" class="btn btn-primary" style="margin-top: 20px;">
                    <i class="fas fa-list"></i> عرض جميع الأسئلة
                </a>
            </div>
        </section>
        <?php endif; ?>

        <?php if (empty($search_query) || (!empty($search_query) && empty($search_results))): ?>
        <!-- FAQs Content -->
        <div class="faqs-container">
            <!-- Categories Sidebar -->
            <aside class="categories-sidebar fade-in-up">
                <h3><i class="fas fa-tags"></i> التصنيفات</h3>
                <ul class="category-list">
                    <li><a href="#all" class="active" data-category="all">جميع الأسئلة</a></li>
                    <?php foreach($categories as $category): ?>
                    <li>
                        <a href="#<?php echo urlencode($category['category']); ?>" data-category="<?php echo htmlspecialchars($category['category']); ?>">
                            <?php echo htmlspecialchars($category['category']); ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </aside>
            
            <!-- FAQs Content -->
            <div class="faqs-content fade-in-up">
                <?php if (empty($search_query)): ?>
                    <?php foreach($faqs_by_category as $category => $faqs): ?>
                    <section class="category-section" id="<?php echo urlencode($category); ?>">
                        <h2 class="category-title">
                            <i class="fas fa-folder"></i>
                            <?php echo htmlspecialchars($category); ?>
                        </h2>
                        
                        <?php foreach($faqs as $faq): ?>
                        <div class="faq-item">
                            <div class="faq-question">
                                <span><?php echo htmlspecialchars($faq['question']); ?></span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="faq-answer">
                                <p><?php echo nl2br(htmlspecialchars($faq['answer'])); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </section>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

    </main>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-column">
                    <h3>عن بيبي هب</h3>
                    <p>منصة بيبي هب هي سوق إلكتروني متخصص في مستلزمات الأطفال المستعملة في الرياض، نسعى لتوفير منتجات عالية الجودة بأسعار مناسبة مع تعزيز ثقافة إعادة الاستخدام.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-snapchat-ghost"></i></a>
                        <a href="#"><i class="fab fa-tiktok"></i></a>
                    </div>
                </div>
                
                <div class="footer-column">
                    <h3>روابط سريعة</h3>
                    <ul>
                        <li><a href="index.php"><i class="fas fa-angle-left"></i> الرئيسية</a></li>
                        <li><a href="products.php"><i class="fas fa-angle-left"></i> جميع المنتجات</a></li>
                        <li><a href="faqs.php"><i class="fas fa-angle-left"></i> الأسئلة الشائعة</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>التصنيفات</h3>
                    <ul>
                        <?php
                        $footer_categories_sql = "SELECT name FROM categories WHERE parent_id IS NULL LIMIT 4";
                        $footer_categories_stmt = $pdo->query($footer_categories_sql);
                        $footer_categories = $footer_categories_stmt->fetchAll();
                        foreach($footer_categories as $cat): ?>
                            <li><a href="products.php?category=<?php echo urlencode($cat['name']); ?>">
                                <i class="fas fa-angle-left"></i> <?php echo $cat['name']; ?>
                            </a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
            </div>
            
            <div class="copyright">
                <p>© 2025 منصة بيبي هب. جميع الحقوق محفوظة.</p>
            </div>
        </div>
    </footer>

    <script>
        // تفعيل نظام الأسئلة الشائعة
        document.addEventListener('DOMContentLoaded', function() {
            // تفعيل/إلغاء تفعيل الأسئلة
            const faqItems = document.querySelectorAll('.faq-item');
            
            faqItems.forEach(item => {
                const question = item.querySelector('.faq-question');
                
                question.addEventListener('click', () => {
                    // إغلاق جميع الأسئلة الأخرى
                    faqItems.forEach(otherItem => {
                        if (otherItem !== item) {
                            otherItem.classList.remove('active');
                        }
                    });
                    
                    // تفعيل/إلغاء تفعيل السؤال الحالي
                    item.classList.toggle('active');
                });
            });
            
            // تصفية الأسئلة حسب الفئة
            const categoryLinks = document.querySelectorAll('.category-list a');
            const categorySections = document.querySelectorAll('.category-section');
            
            categoryLinks.forEach(link => {
                link.addEventListener('click', (e) => {
                    e.preventDefault();
                    
                    // إزالة النشاط من جميع الروابط
                    categoryLinks.forEach(l => l.classList.remove('active'));
                    // إضافة النشاط للرابط المحدد
                    link.classList.add('active');
                    
                    const category = link.getAttribute('data-category');
                    
                    if (category === 'all') {
                        // إظهار جميع الأقسام
                        categorySections.forEach(section => {
                            section.style.display = 'block';
                        });
                    } else {
                        // إظهار القسم المحدد فقط
                        categorySections.forEach(section => {
                            if (section.id === category) {
                                section.style.display = 'block';
                            } else {
                                section.style.display = 'none';
                            }
                        });
                    }
                    
                    // إغلاق جميع الأسئلة المفتوحة
                    faqItems.forEach(item => {
                        item.classList.remove('active');
                    });
                });
            });
            
            // فتح السؤال إذا كان هناك هاش في الرابط
            const hash = window.location.hash;
            if (hash) {
                const targetSection = document.querySelector(hash);
                if (targetSection) {
                    // تصفية حسب الفئة
                    const category = hash.replace('#', '');
                    const categoryLink = document.querySelector(`[data-category="${category}"]`);
                    if (categoryLink) {
                        categoryLink.click();
                    }
                }
            }
            
            // تأثيرات الظهور
            const fadeElements = document.querySelectorAll('.fade-in-up');
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, { threshold: 0.1 });
            
            fadeElements.forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(30px)';
                el.style.transition = 'all 0.6s ease';
                observer.observe(el);
            });
        });
    </script>
</body>
</html>