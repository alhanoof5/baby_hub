<?php
session_start();
require_once 'config.php';

// التحقق من وجود معرف المنتج في الرابط
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: products.php');
    exit();
}

$product_id = intval($_GET['id']);

// جلب بيانات المنتج
$sql = "SELECT 
            p.*, 
            u.id as seller_id,
            u.first_name, 
            u.last_name,
            u.phone,
            u.rating as seller_rating,
            u.city as seller_city,
            u.neighborhood as seller_neighborhood,
            c.name as category_name,
            COUNT(DISTINCT f.id) as favorite_count,
            COUNT(DISTINCT s.id) as sales_count,
            (SELECT COUNT(*) FROM products WHERE seller_id = u.id AND status = 'متوفر') as seller_products_count
        FROM products p
        LEFT JOIN users u ON p.seller_id = u.id
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN favorites f ON p.id = f.product_id
        LEFT JOIN sales s ON p.id = s.product_id AND s.status = 'مكتمل'
        WHERE p.id = ? AND p.status = 'متوفر'
        GROUP BY p.id";

$stmt = $pdo->prepare($sql);
$stmt->execute([$product_id]);
$product = $stmt->fetch();

// إذا لم يتم العثور على المنتج
if (!$product) {
    header('Location: products.php');
    exit();
}

// جلب صور المنتج
$images_sql = "SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC";
$images_stmt = $pdo->prepare($images_sql);
$images_stmt->execute([$product_id]);
$product_images = $images_stmt->fetchAll();

// زيادة عدد المشاهدات
$view_sql = "UPDATE products SET view_count = view_count + 1 WHERE id = ?";
$view_stmt = $pdo->prepare($view_sql);
$view_stmt->execute([$product_id]);

// جلب المنتجات المشابهة (نفس الفئة)
$similar_sql = "SELECT 
                    p.*, 
                    u.first_name, 
                    u.last_name,
                    (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = TRUE LIMIT 1) as primary_image
                FROM products p
                LEFT JOIN users u ON p.seller_id = u.id
                WHERE p.category_id = ? AND p.id != ? AND p.status = 'متوفر'
                ORDER BY p.created_at DESC
                LIMIT 3";

$similar_stmt = $pdo->prepare($similar_sql);
$similar_stmt->execute([$product['category_id'], $product_id]);
$similar_products = $similar_stmt->fetchAll();

// جلب تقييمات البائع
$reviews_sql = "SELECT 
                    r.rating, 
                    r.comment, 
                    r.created_at,
                    CONCAT(u.first_name, ' ', u.last_name) as reviewer_name
                FROM reviews r
                LEFT JOIN users u ON r.reviewer_id = u.id
                WHERE r.reviewed_user_id = ?
                ORDER BY r.created_at DESC
                LIMIT 5";

$reviews_stmt = $pdo->prepare($reviews_sql);
$reviews_stmt->execute([$product['seller_id']]);
$seller_reviews = $reviews_stmt->fetchAll();

// حساب متوسط وقت الرد (يمكن تطويره لاحقاً)
$avg_response_time = "24 ساعة";
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['title']); ?> - بيبي هب</title>
    <meta name="description" content="<?php echo htmlspecialchars($product['description']); ?>">
    
    <!-- Schema.org markup for Product -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org/",
      "@type": "Product",
      "name": "<?php echo htmlspecialchars($product['title']); ?>",
      "description": "<?php echo htmlspecialchars($product['description']); ?>",
      "condition": "<?php echo $product['condition']; ?>",
      "price": "<?php echo $product['price']; ?> SAR",
      "seller": {
        "@type": "Person",
        "name": "<?php echo $product['first_name'] . ' ' . $product['last_name']; ?>"
      },
      "areaServed": "<?php echo $product['city'] . '، ' . $product['neighborhood']; ?>"
    }
    </script>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- AOS CSS -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --primary: #4ECDC4;
            --primary-dark: #3bbab3;
            --secondary: #FF6B6B;
            --accent: #FFE66D;
            --dark: #1A535C;
            --light: #F7FFF7;
            --white: #FFFFFF;
            --gray: #6B7A8A;
            --gray-light: #E8F4F3;
            --gray-dark: #4A5568;
            --success: #48BB78;
            --warning: #ED8936;
            --border-radius: 20px;
            --shadow: 0 10px 40px rgba(0,0,0,0.08);
            --shadow-hover: 0 20px 60px rgba(0,0,0,0.15);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Cairo', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f8fdfc 0%, #e8f4f3 100%);
            color: var(--gray-dark);
            line-height: 1.7;
            min-height: 100vh;
        }
        
        .container {
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Header Styles */
        header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--dark) 100%);
            color: white;
            box-shadow: 0 4px 30px rgba(26, 83, 92, 0.3);
            position: sticky;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            backdrop-filter: blur(10px);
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
            transition: var(--transition);
        }
        
        .logo:hover {
            transform: translateY(-2px);
        }
        
        .logo img {
            width: 120px;
            height: auto;
        }
        
        nav ul {
            display: flex;
            list-style: none;
            gap: 10px;
        }
        
        nav ul li a {
            color: white;
            text-decoration: none;
            font-weight: 600;
            padding: 12px 20px;
            border-radius: 25px;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.95rem;
            position: relative;
            overflow: hidden;
        }
        
        nav ul li a::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }
        
        nav ul li a:hover::before {
            left: 100%;
        }
        
        nav ul li a:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
        }
        
        .auth-buttons {
            display: flex;
            gap: 12px;
        }
        
        .btn {
            padding: 12px 28px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            cursor: pointer;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 0.95rem;
            position: relative;
            overflow: hidden;
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }
        
        .btn:hover::before {
            left: 100%;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--white), #f8fdfc);
            color: var(--primary);
            box-shadow: 0 6px 20px rgba(255,255,255,0.2);
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(255,255,255,0.3);
        }
        
        .btn-outline {
            border: 2px solid rgba(255,255,255,0.3);
            color: var(--white);
            background: transparent;
        }
        
        .btn-outline:hover {
            background: var(--white);
            color: var(--primary);
            border-color: var(--white);
        }
        
        .btn-accent {
            background: linear-gradient(135deg, var(--accent), #FFD93D);
            color: var(--dark);
            box-shadow: 0 6px 20px rgba(255,230,109,0.3);
        }
        
        .btn-accent:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(255,230,109,0.4);
        }
        
        .btn-large {
            padding: 16px 35px;
            font-size: 1.1rem;
        }
        
        /* Breadcrumb */
        .breadcrumb {
            padding: 25px 0;
            color: var(--gray);
            font-size: 0.95rem;
            background: var(--white);
            border-radius: var(--border-radius);
            margin: 20px 0;
            padding: 20px 25px;
            box-shadow: var(--shadow);
        }
        
        .breadcrumb a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }
        
        .breadcrumb a:hover {
            color: var(--dark);
        }
        
        .breadcrumb span {
            margin: 0 12px;
            color: var(--gray-light);
        }
        
        /* Product Detail */
        .product-detail {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-bottom: 80px;
        }
        
        .product-gallery {
            position: relative;
        }
        
        .product-gallery-main {
            background: var(--white);
            border-radius: var(--border-radius);
            overflow: hidden;
            margin-bottom: 20px;
            box-shadow: var(--shadow);
            border: 1px solid var(--gray-light);
        }
        
        .product-gallery-main img {
            width: 100%;
            height: 500px;
            object-fit: cover;
            transition: var(--transition);
        }
        
        .product-gallery-thumbs {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }
        
        .product-gallery-thumb {
            background: var(--white);
            border-radius: 12px;
            overflow: hidden;
            cursor: pointer;
            border: 3px solid transparent;
            transition: var(--transition);
            box-shadow: var(--shadow);
        }
        
        .product-gallery-thumb:hover,
        .product-gallery-thumb.active {
            border-color: var(--primary);
            transform: translateY(-3px);
        }
        
        .product-gallery-thumb img {
            width: 100%;
            height: 100px;
            object-fit: cover;
        }
        
        .product-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background: linear-gradient(135deg, var(--secondary), #ff5252);
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 700;
            z-index: 2;
            box-shadow: 0 6px 20px rgba(255,107,107,0.3);
            font-size: 0.9rem;
        }
        
        .product-info {
            background: var(--white);
            padding: 35px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            border: 1px solid var(--gray-light);
        }
        
        .product-info h1 {
            font-size: 2.2rem;
            margin-bottom: 20px;
            color: var(--dark);
            line-height: 1.3;
            background: linear-gradient(135deg, var(--dark), #14444c);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .product-price {
            font-size: 3rem;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 25px;
            background: linear-gradient(135deg, var(--primary), var(--dark));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .product-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
            padding-bottom: 30px;
            border-bottom: 2px solid var(--gray-light);
        }
        
        .product-meta-item {
            display: flex;
            align-items: center;
            color: var(--gray);
            background: var(--light);
            padding: 12px 15px;
            border-radius: 12px;
            font-weight: 600;
        }
        
        .product-meta-item i {
            margin-left: 10px;
            color: var(--primary);
            font-size: 1.1rem;
        }
        
        .product-description {
            margin-bottom: 35px;
            line-height: 1.8;
        }
        
        .product-description p {
            margin-bottom: 15px;
            font-size: 1.05rem;
        }
        
        .product-actions {
            display: flex;
            gap: 15px;
            margin-bottom: 35px;
            flex-wrap: wrap;
        }
        
        .product-actions .btn {
            flex: 1;
            min-width: 200px;
        }
        
        /* Seller Card */
        .seller-card {
            background: linear-gradient(135deg, var(--light), #f0f9f8);
            padding: 25px;
            border-radius: var(--border-radius);
            border: 2px solid var(--gray-light);
            box-shadow: var(--shadow);
        }
        
        .seller-header {
            display: flex;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .seller-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--dark));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.8rem;
            margin-left: 20px;
            box-shadow: 0 8px 25px rgba(78, 205, 196, 0.3);
            border: 3px solid var(--white);
        }
        
        .seller-info h3 {
            margin-bottom: 8px;
            color: var(--dark);
            font-size: 1.3rem;
        }
        
        .seller-rating {
            color: #FFD700;
            font-size: 1.1rem;
        }
        
        .seller-rating span {
            color: var(--gray);
            margin-right: 8px;
            font-weight: 600;
        }
        
        .seller-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .seller-stat {
            text-align: center;
            padding: 15px 10px;
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: var(--transition);
        }
        
        .seller-stat:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .seller-stat-number {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .seller-stat-label {
            font-size: 0.85rem;
            color: var(--gray);
            font-weight: 600;
        }
        
        /* Similar Products */
        .section-title {
            font-size: 2.2rem;
            margin-bottom: 40px;
            color: var(--dark);
            text-align: center;
            background: linear-gradient(135deg, var(--dark), #14444c);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            position: relative;
            padding-bottom: 15px;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            right: 50%;
            transform: translateX(50%);
            width: 80px;
            height: 4px;
            background: linear-gradient(135deg, var(--primary), var(--dark));
            border-radius: 2px;
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 80px;
        }
        
        .product-card {
            background: var(--white);
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid var(--gray-light);
            position: relative;
        }
        
        .product-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
            border-color: var(--primary);
        }
        
        .product-card-img {
            height: 220px;
            overflow: hidden;
            position: relative;
        }
        
        .product-card-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .product-card:hover .product-card-img img {
            transform: scale(1.1);
        }
        
        .product-card-content {
            padding: 25px;
        }
        
        .product-card-title {
            font-size: 1.2rem;
            margin-bottom: 12px;
            color: var(--dark);
            line-height: 1.4;
            font-weight: 700;
        }
        
        .product-card-price {
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 20px;
            font-size: 1.4rem;
        }
        
        /* Footer */
        footer {
            background: linear-gradient(135deg, var(--dark) 0%, #14444c 100%);
            color: white;
            padding: 70px 0 30px;
            margin-top: 80px;
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 40px;
            margin-bottom: 50px;
        }
        
        .footer-column h3 {
            margin-bottom: 25px;
            position: relative;
            padding-bottom: 15px;
            font-size: 1.4rem;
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
        
        .footer-column p {
            line-height: 1.8;
            opacity: 0.9;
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
            transition: var(--transition);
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
            transition: var(--transition);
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
        
        /* Custom Notification */
        .custom-notification {
            position: fixed;
            top: 20px;
            left: 20px;
            background: var(--primary);
            color: white;
            padding: 18px 28px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            z-index: 3000;
            font-weight: 600;
            transform: translateX(-100%);
            transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            max-width: 350px;
            border-left: 4px solid var(--white);
        }
        
        .custom-notification.success {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        }
        
        .custom-notification.error {
            background: linear-gradient(135deg, var(--secondary), #ff5252);
        }
        
        /* Responsive Design */
        @media (max-width: 1200px) {
            .product-detail {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            
            .seller-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 20px;
            }
            
            nav ul {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .product-meta {
                grid-template-columns: 1fr;
            }
            
            .product-actions {
                flex-direction: column;
            }
            
            .product-actions .btn {
                min-width: auto;
            }
            
            .seller-header {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            
            .seller-avatar {
                margin-left: 0;
            }
            
            .products-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 0 15px;
            }
            
            .product-info {
                padding: 25px 20px;
            }
            
            .product-info h1 {
                font-size: 1.8rem;
            }
            
            .product-price {
                font-size: 2.5rem;
            }
            
            .section-title {
                font-size: 1.8rem;
            }
        }
        
        /* Animation Classes */
        .fade-in-up {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.6s ease;
        }
        
        .fade-in-up.visible {
            opacity: 1;
            transform: translateY(0);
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
                        <li><a href="faqs.php"><i class="fas fa-question-circle"></i> الأسئلة الشائعة</a></li>
                        <li><a href="cart.php"><i class="fas fa-shopping-cart"></i> سلة التسوق</a></li>
                    </ul>
                </nav>
                
                <div class="auth-buttons">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <a href="profile.php" class="btn btn-outline">لوحة التحكم</a>
                        <a href="logout.php" class="btn btn-primary">تسجيل الخروج</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline">تسجيل الدخول</a>
                        <a href="register.php" class="btn btn-primary">إنشاء حساب</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container">
        <!-- Breadcrumb -->
        <div class="breadcrumb fade-in-up">
            <a href="index.php">الرئيسية</a>
            <span>/</span>
            <a href="products.php"><?php echo htmlspecialchars($product['category_name']); ?></a>
            <span>/</span>
            <span><?php echo htmlspecialchars($product['title']); ?></span>
        </div>
        
        <!-- Product Detail -->
        <section class="product-detail">
            <!-- Product Gallery -->
            <div class="product-gallery fade-in-up">
                <div class="product-gallery-main">
                    <?php if(!empty($product_images)): ?>
                        <img src="uploads/products/<?php echo $product_images[0]['image_url']; ?>" alt="<?php echo htmlspecialchars($product['title']); ?>" id="mainProductImage">
                    <?php else: ?>
                        <img src="https://images.unsplash.com/photo-1534452203293-494d7ddbf7e0?ixlib=rb-4.0.3&ixid=MnwxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8&auto=format&fit=crop&w=800&q=80" alt="صورة المنتج" id="mainProductImage">
                    <?php endif; ?>
                </div>
                <?php if(count($product_images) > 1): ?>
                <div class="product-gallery-thumbs">
                    <?php foreach($product_images as $index => $image): ?>
                        <div class="product-gallery-thumb <?php echo $index === 0 ? 'active' : ''; ?>" onclick="changeMainImage('uploads/products/<?php echo $image['image_url']; ?>', this)">
                            <img src="uploads/products/<?php echo $image['image_url']; ?>" alt="<?php echo htmlspecialchars($product['title']); ?> - صورة <?php echo $index + 1; ?>">
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <div class="product-badge"><?php echo $product['condition']; ?></div>
            </div>
            
            <!-- Product Info -->
            <div class="product-info fade-in-up">
                <h1><?php echo htmlspecialchars($product['title']); ?></h1>
                <div class="product-price"><?php echo number_format($product['price'], 0); ?> ر.س</div>
                
                <?php if($product['original_price'] > $product['price']): ?>
                    <div style="color: var(--gray); text-decoration: line-through; margin-bottom: 15px; font-size: 1.3rem; font-weight: 600;">
                        <?php echo number_format($product['original_price'], 0); ?> ر.س
                    </div>
                <?php endif; ?>
                
                <div class="product-meta">
                    <div class="product-meta-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span><?php echo $product['city'] . '، ' . $product['neighborhood']; ?></span>
                    </div>
                    <div class="product-meta-item">
                        <i class="fas fa-tag"></i>
                        <span><?php echo $product['category_name']; ?></span>
                    </div>
                    <div class="product-meta-item">
                        <i class="fas fa-archive"></i>
                        <span>الحالة: <?php echo $product['condition']; ?></span>
                    </div>
                    <?php if($product['is_negotiable']): ?>
                    <div class="product-meta-item">
                        <i class="fas fa-handshake"></i>
                        <span>السعر قابل للتفاوض</span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="product-description">
                    <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                </div>
                
                <div class="product-actions">
                    <button class="btn btn-accent btn-large" onclick="contactSeller(<?php echo $product['seller_id']; ?>, <?php echo $product['id']; ?>)">
                        <i class="fas fa-comments"></i> التواصل مع البائع
                    </button>
                    <button class="btn btn-primary btn-large" onclick="addToCart(<?php echo $product['id']; ?>)">
                        <i class="fas fa-shopping-cart"></i> إضافة إلى السلة
                    </button>
                </div>
                
                <!-- Seller Info -->
                <div class="seller-card">
                    <div class="seller-header">
                        <div class="seller-avatar">
                            <?php echo mb_substr($product['first_name'], 0, 1); ?>
                        </div>
                        <div class="seller-info">
                            <h3><?php echo $product['first_name'] . ' ' . $product['last_name']; ?></h3>
                            <div class="seller-rating">
                                <?php
                                $rating = $product['seller_rating'];
                                $full_stars = floor($rating);
                                $has_half_star = ($rating - $full_stars) >= 0.5;
                                
                                for($i = 0; $i < $full_stars; $i++): ?>
                                    <i class="fas fa-star"></i>
                                <?php endfor; ?>
                                
                                <?php if($has_half_star): ?>
                                    <i class="fas fa-star-half-alt"></i>
                                <?php endif; ?>
                                
                                <?php 
                                $empty_stars = 5 - $full_stars - ($has_half_star ? 1 : 0);
                                for($i = 0; $i < $empty_stars; $i++): ?>
                                    <i class="far fa-star"></i>
                                <?php endfor; ?>
                                
                                <span>(<?php echo number_format($rating, 1); ?>)</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="seller-stats">
                        <div class="seller-stat">
                            <div class="seller-stat-number"><?php echo $product['seller_products_count']; ?></div>
                            <div class="seller-stat-label">منتج معروض</div>
                        </div>
                        <div class="seller-stat">
                            <div class="seller-stat-number"><?php echo $product['sales_count']; ?></div>
                            <div class="seller-stat-label">عملية بيع</div>
                        </div>
                    </div>
                    
                    <button class="btn btn-outline" style="width: 100%; margin-top: 20px;" onclick="contactSeller(<?php echo $product['seller_id']; ?>, <?php echo $product['id']; ?>)">
                        <i class="fas fa-comments"></i> التواصل مع البائع
                    </button>
                </div>
            </div>
        </section>
        
        <!-- Similar Products -->
        <?php if(count($similar_products) > 0): ?>
        <section>
            <h2 class="section-title fade-in-up">منتجات مشابهة</h2>
            <div class="products-grid">
                <?php foreach($similar_products as $similar): ?>
                    <div class="product-card fade-in-up">
                        <div class="product-card-img">
                            <img src="uploads/products/<?php echo $similar['primary_image']; ?>" alt="<?php echo htmlspecialchars($similar['title']); ?>">
                        </div>
                        <div class="product-card-content">
                            <h3 class="product-card-title"><?php echo htmlspecialchars($similar['title']); ?></h3>
                            <div class="product-card-price"><?php echo number_format($similar['price'], 0); ?> ر.س</div>
                            <a href="product-details.php?id=<?php echo $similar['id']; ?>" class="btn btn-primary" style="width: 100%;">
                                <i class="fas fa-eye"></i> عرض التفاصيل
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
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
                        $categories_stmt = $pdo->query("SELECT DISTINCT name FROM categories WHERE parent_id IS NULL LIMIT 4");
                        $footer_categories = $categories_stmt->fetchAll();
                        foreach($footer_categories as $cat): ?>
                            <li><a href="products.php?category=<?php echo urlencode($cat['name']); ?>"><i class="fas fa-angle-left"></i> <?php echo $cat['name']; ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
            </div>
            
            <div class="copyright">
                <p>© 2025 منصة بيبي هب. جميع الحقوق محفوظة.</p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    
    <script>
        // Initialize AOS
        AOS.init({
            duration: 1000,
            once: true,
            offset: 100
        });

        // تغيير الصورة الرئيسية
        function changeMainImage(src, element) {
            const mainImage = document.getElementById('mainProductImage');
            
            // تأثير التلاشي
            mainImage.style.opacity = '0';
            
            setTimeout(() => {
                mainImage.src = src;
                mainImage.style.opacity = '1';
                
                // إزالة النشاط من جميع الصور المصغرة وإضافته للصورة المختارة
                document.querySelectorAll('.product-gallery-thumb').forEach(thumb => {
                    thumb.classList.remove('active');
                });
                element.classList.add('active');
            }, 200);
        }
        
        // التواصل مع البائع
        function contactSeller(sellerId, productId) {
            <?php if(isset($_SESSION['user_id'])): ?>
                showNotification('جاري فتح المحادثة...', 'success');
                
                setTimeout(() => {
                    window.location.href = `messages.php?seller_id=${sellerId}&product_id=${productId}`;
                }, 1000);
            <?php else: ?>
                showNotification('يجب تسجيل الدخول للتواصل مع البائع', 'error');
                setTimeout(() => {
                    window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.href);
                }, 2000);
            <?php endif; ?>
        }
        
        // إضافة/إزالة من المفضلة
        function toggleFavorite(productId, button) {
            <?php if(isset($_SESSION['user_id'])): ?>
                const heartIcon = button.querySelector('i');
                const buttonText = button.querySelector('span') || button;
                
                fetch('ajax/favorite.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        product_id: productId,
                        action: 'toggle'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        if(data.is_favorite) {
                            heartIcon.classList.replace('far', 'fas');
                            heartIcon.style.color = 'var(--secondary)';
                            buttonText.textContent = 'في المفضلة';
                            showNotification('تمت الإضافة إلى المفضلة', 'success');
                        } else {
                            heartIcon.classList.replace('fas', 'far');
                            heartIcon.style.color = '';
                            buttonText.textContent = 'حفظ في المفضلة';
                            showNotification('تمت الإزالة من المفضلة', 'success');
                        }
                    } else {
                        showNotification('حدث خطأ: ' + data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('حدث خطأ في الإتصال', 'error');
                });
            <?php else: ?>
                showNotification('يجب تسجيل الدخول لإضافة المنتجات إلى المفضلة', 'error');
                setTimeout(() => {
                    window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.href);
                }, 2000);
            <?php endif; ?>
        }

        // دالة الإشعارات المحسنة
        function showNotification(message, type = 'success') {
            // إزالة أي إشعارات سابقة
            const existingNotifications = document.querySelectorAll('.custom-notification');
            existingNotifications.forEach(notification => notification.remove());
            
            // إنشاء عنصر الإشعار
            const notification = document.createElement('div');
            notification.className = `custom-notification ${type}`;
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}" style="margin-left: 10px;"></i>
                ${message}
            `;
            
            document.body.appendChild(notification);
            
            // إظهار الإشعار
            setTimeout(() => {
                notification.style.transform = 'translateX(0)';
            }, 100);
            
            // إخفاء الإشعار بعد 4 ثوانٍ
            setTimeout(() => {
                notification.style.transform = 'translateX(-100%)';
                setTimeout(() => {
                    if (notification.parentNode) {
                        document.body.removeChild(notification);
                    }
                }, 400);
            }, 4000);
        }
        
        // إضافة إلى السلة
        function addToCart(productId) {
            <?php if(isset($_SESSION['user_id'])): ?>
                fetch('ajax/cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        product_id: productId,
                        action: 'add'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        showNotification('تمت الإضافة إلى السلة', 'success');
                        // تحديث عداد السلة في الهيدر
                        updateCartCount(data.cart_count);
                    } else {
                        showNotification('حدث خطأ: ' + data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('حدث خطأ في الإتصال', 'error');
                });
            <?php else: ?>
                showNotification('يجب تسجيل الدخول لإضافة المنتجات إلى السلة', 'error');
                setTimeout(() => {
                    window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.href);
                }, 2000);
            <?php endif; ?>
        }

        // تحديث عداد السلة
        function updateCartCount(count) {
            const cartCount = document.querySelector('.cart-count');
            if (cartCount) {
                cartCount.textContent = count;
                // تأثير اهتزاز للعداد
                cartCount.style.transform = 'scale(1.3)';
                setTimeout(() => {
                    cartCount.style.transform = 'scale(1)';
                }, 300);
            }
        }

        // تأثيرات التمرير
        document.addEventListener('DOMContentLoaded', function() {
            const fadeElements = document.querySelectorAll('.fade-in-up');
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('visible');
                    }
                });
            }, { threshold: 0.1 });
            
            fadeElements.forEach(el => {
                observer.observe(el);
            });

            // تأثير تحميل الصور
            const images = document.querySelectorAll('img');
            images.forEach(img => {
                img.addEventListener('load', function() {
                    this.style.opacity = '1';
                });
                img.style.opacity = '0';
                img.style.transition = 'opacity 0.3s ease';
            });
        });

        // منع النقر المزدوج السريع على الأزرار
        const buttons = document.querySelectorAll('.btn');
        buttons.forEach(button => {
            button.addEventListener('click', function(e) {
                if (this.classList.contains('loading')) {
                    e.preventDefault();
                    return;
                }
                
                this.classList.add('loading');
                setTimeout(() => {
                    this.classList.remove('loading');
                }, 1000);
            });
        });
    </script>
</body>
</html>