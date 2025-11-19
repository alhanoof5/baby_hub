<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// جلب عناصر السلة - تم التحديث بناءً على مخطط قاعدة البيانات
$cart_sql = "
    SELECT 
        c.id as cart_id,
        c.product_id,
        c.quantity,
        p.id,
        p.title,
        p.description,
        p.price,
        p.original_price,
        p.condition,
        p.status,
        p.city,
        p.neighborhood,
        p.seller_id,
        p.view_count,
        u.first_name as seller_first_name,
        u.last_name as seller_last_name,
        u.rating as seller_rating,
        (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = TRUE LIMIT 1) as product_image
    FROM cart c
    JOIN products p ON c.product_id = p.id
    JOIN users u ON p.seller_id = u.id
    WHERE c.user_id = ? AND p.status = 'متوفر'
";

$cart_stmt = $pdo->prepare($cart_sql);
$cart_stmt->execute([$user_id]);
$cart_items = $cart_stmt->fetchAll();

// تجميع المنتجات حسب البائع (للتأكد من أن الطلب من بائع واحد فقط)
$sellers = [];
$total = 0;
$items_count = 0;

foreach ($cart_items as $item) {
    $seller_id = $item['seller_id'];
    if (!isset($sellers[$seller_id])) {
        $sellers[$seller_id] = [
            'seller_name' => $item['seller_first_name'] . ' ' . $item['seller_last_name'],
            'seller_rating' => $item['seller_rating'],
            'items' => [],
            'subtotal' => 0
        ];
    }
    
    $item_total = $item['price'] * $item['quantity'];
    $sellers[$seller_id]['items'][] = $item;
    $sellers[$seller_id]['subtotal'] += $item_total;
    $total += $item_total;
    $items_count += $item['quantity'];
}

// التحقق من أن جميع المنتجات من بائع واحد (متطلب النظام)
$seller_count = count($sellers);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سلة التسوق - بيبي هب</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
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
            --border-radius: 16px;
            --shadow: 0 10px 30px rgba(0,0,0,0.08);
            --shadow-hover: 0 20px 50px rgba(0,0,0,0.15);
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
        
        .cart-count {
            background: var(--secondary);
            color: white;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: 700;
            margin-right: 5px;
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
        
        .btn-primary:disabled {
            background: var(--gray);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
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
        
        .btn-danger {
            background: linear-gradient(135deg, var(--secondary), #ff5252);
            color: var(--white);
            box-shadow: 0 6px 20px rgba(255, 107, 107, 0.3);
        }
        
        .btn-danger:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(255, 107, 107, 0.4);
        }
        
        .btn-large {
            padding: 15px 30px;
            font-size: 1.1rem;
        }
        
        /* Breadcrumb */
        .breadcrumb {
            padding: 25px 0;
            color: var(--gray);
            font-size: 0.95rem;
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
            margin: 0 10px;
            color: var(--gray-light);
        }
        
        /* Alert Styles */
        .alert {
            padding: 20px 25px;
            border-radius: var(--border-radius);
            margin: 25px 0;
            display: flex;
            align-items: center;
            gap: 15px;
            border: 2px solid transparent;
            font-weight: 600;
        }
        
        .alert-warning {
            background: #FFF3E0;
            border-color: var(--warning);
            color: #E65100;
        }
        
        .alert-info {
            background: #E3F2FD;
            border-color: #2196F3;
            color: #1565C0;
        }
        
        /* Cart Styles */
        .cart-container {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 30px;
            margin: 30px 0;
        }
        
        .cart-items {
            background: var(--white);
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--shadow);
            border: 1px solid var(--gray-light);
        }
        
        .cart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--gray-light);
        }
        
        .cart-header h1 {
            color: var(--dark);
            font-size: 2rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .clear-cart {
            color: var(--secondary);
            background: none;
            border: none;
            cursor: pointer;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 15px;
            border-radius: 20px;
            transition: var(--transition);
            font-weight: 600;
        }
        
        .clear-cart:hover {
            background: var(--secondary);
            color: white;
            transform: translateY(-2px);
        }
        
        /* Seller Section */
        .seller-section {
            background: var(--light);
            border-radius: var(--border-radius);
            padding: 25px;
            margin-bottom: 25px;
            border: 2px solid var(--primary);
            box-shadow: var(--shadow);
        }
        
        .seller-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .seller-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .seller-name {
            font-weight: 700;
            color: var(--dark);
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .seller-rating {
            color: var(--warning);
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .seller-subtotal {
            font-weight: 700;
            color: var(--primary);
            font-size: 1.2rem;
            background: linear-gradient(135deg, var(--primary), var(--dark));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .cart-item {
            display: flex;
            gap: 25px;
            padding: 25px 0;
            border-bottom: 2px solid var(--gray-light);
            transition: var(--transition);
        }
        
        .cart-item:hover {
            background: var(--light);
            margin: 0 -15px;
            padding: 25px 15px;
            border-radius: 12px;
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        .cart-item-image {
            width: 140px;
            height: 140px;
            border-radius: 12px;
            overflow: hidden;
            flex-shrink: 0;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }
        
        .cart-item:hover .cart-item-image {
            transform: scale(1.05);
        }
        
        .cart-item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .cart-item-details {
            flex: 1;
        }
        
        .cart-item-title {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--dark);
        }
        
        .cart-item-description {
            color: var(--gray);
            font-size: 0.95rem;
            margin-bottom: 12px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            line-height: 1.6;
        }
        
        .cart-item-meta {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            font-size: 0.9rem;
            color: var(--gray);
        }
        
        .condition-badge {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 700;
        }
        
        .condition-new { 
            background: #E8F5E8; 
            color: #2E7D32; 
        }
        .condition-used { 
            background: #FFF3E0; 
            color: #EF6C00; 
        }
        
        .cart-item-price {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }
        
        .current-price {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--primary);
            background: linear-gradient(135deg, var(--primary), var(--dark));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .original-price {
            font-size: 1.1rem;
            color: var(--gray);
            text-decoration: line-through;
        }
        
        .stock-info {
            font-size: 0.9rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .stock-available {
            color: var(--success);
            font-weight: 600;
        }
        
        .stock-low {
            color: var(--warning);
            font-weight: 600;
        }
        
        .stock-out {
            color: var(--secondary);
            font-weight: 600;
        }
        
        .cart-item-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 12px;
            background: var(--light);
            border-radius: 25px;
            padding: 8px 20px;
            border: 2px solid var(--gray-light);
        }
        
        .quantity-btn {
            background: none;
            border: none;
            cursor: pointer;
            color: var(--primary);
            font-size: 1.3rem;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }
        
        .quantity-btn:hover:not(:disabled) {
            background: var(--primary);
            color: white;
            transform: scale(1.1);
        }
        
        .quantity-btn:disabled {
            color: var(--gray);
            cursor: not-allowed;
            opacity: 0.5;
        }
        
        .quantity-input {
            width: 50px;
            text-align: center;
            border: none;
            background: none;
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--dark);
        }
        
        .remove-btn {
            color: var(--secondary);
            background: none;
            border: 2px solid var(--secondary);
            cursor: pointer;
            padding: 10px 20px;
            border-radius: 25px;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
        }
        
        .remove-btn:hover {
            background: var(--secondary);
            color: white;
            transform: translateY(-2px);
        }
        
        /* Order Summary */
        .order-summary {
            background: var(--white);
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--shadow);
            height: fit-content;
            position: sticky;
            top: 120px;
            border: 1px solid var(--gray-light);
        }
        
        .order-summary h2 {
            color: var(--dark);
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--gray-light);
            font-size: 1.5rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--gray-light);
            font-size: 1.05rem;
        }
        
        .summary-row.total {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--primary);
            border-bottom: none;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 2px solid var(--gray-light);
            background: linear-gradient(135deg, var(--primary), var(--dark));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .return-policy {
            background: #E8F5E8;
            border: 2px solid var(--success);
            border-radius: var(--border-radius);
            padding: 20px;
            margin: 25px 0;
            text-align: center;
            font-size: 0.95rem;
            color: #2E7D32;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 600;
        }
        
        .checkout-btn {
            width: 100%;
            margin-top: 20px;
            padding: 18px;
            font-size: 1.2rem;
            font-weight: 700;
        }
        
        .empty-cart {
            text-align: center;
            padding: 80px 20px;
            color: var(--gray);
            background: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin: 40px 0;
        }
        
        .empty-cart i {
            font-size: 5rem;
            color: var(--gray-light);
            margin-bottom: 25px;
        }
        
        .empty-cart h3 {
            margin-bottom: 15px;
            color: var(--dark);
            font-size: 1.8rem;
            font-weight: 700;
        }
        
        .empty-cart p {
            font-size: 1.1rem;
            margin-bottom: 25px;
        }
        
        /* Responsive */
        @media (max-width: 1200px) {
            .cart-container {
                grid-template-columns: 1fr;
                gap: 25px;
            }
            
            .order-summary {
                position: static;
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
            
            .cart-item {
                flex-direction: column;
                text-align: center;
            }
            
            .cart-item-image {
                width: 100%;
                height: 200px;
                margin: 0 auto;
            }
            
            .seller-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .cart-item-actions {
                justify-content: center;
            }
            
            .cart-items {
                padding: 20px;
            }
            
            .order-summary {
                padding: 25px;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 0 15px;
            }
            
            .cart-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .cart-header h1 {
                font-size: 1.6rem;
            }
            
            .seller-section {
                padding: 20px;
            }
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
                        <li>
                            <a href="cart.php" class="cart-link">
                                <span class="cart-count"><?php echo $items_count; ?></span>
                                <i class="fas fa-shopping-cart"></i> السلة
                            </a>
                        </li>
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
        <div class="breadcrumb">
            <a href="index.php"><i class="fas fa-home"></i> الرئيسية</a>
            <span>/</span>
            <span>سلة التسوق</span>
        </div>
        
        <?php if(count($cart_items) > 0): ?>
            
            <!-- تحذير إذا كان هناك أكثر من بائع -->
            <?php if($seller_count > 1): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>ملاحظة مهمة:</strong> تحتوي سلة التسوق على منتجات من عدة بائعين. 
                    يجب أن يكون الطلب من بائع واحد فقط. يرجى إزالة المنتجات من البائعين الآخرين للمتابعة.
                </div>
            </div>
            <?php endif; ?>
            
            <div class="cart-container">
                <!-- Cart Items -->
                <div class="cart-items">
                    <div class="cart-header">
                        <h1><i class="fas fa-shopping-cart"></i> سلة التسوق</h1>
                        <button class="clear-cart" onclick="clearCart()">
                            <i class="fas fa-trash"></i> تفريغ السلة
                        </button>
                    </div>
                    
                    <?php foreach($sellers as $seller_id => $seller): ?>
                    <div class="seller-section">
                        <div class="seller-header">
                            <div class="seller-info">
                                <span class="seller-name">
                                    <i class="fas fa-store"></i> <?php echo $seller['seller_name']; ?>
                                </span>
                                <span class="seller-rating">
                                    <i class="fas fa-star"></i> <?php echo number_format($seller['seller_rating'], 1); ?>
                                </span>
                            </div>
                            <div class="seller-subtotal">
                                المجموع: <?php echo number_format($seller['subtotal'], 0); ?> ر.س
                            </div>
                        </div>
                        
                        <?php foreach($seller['items'] as $item): 
                            $stock_quantity = $item['view_count'];
                            $current_quantity = $item['quantity'];
                            $can_increase = $current_quantity < $stock_quantity;
                            $stock_class = '';
                            $stock_text = '';
                            
                            if ($stock_quantity == 0) {
                                $stock_class = 'stock-out';
                                $stock_text = 'غير متوفر';
                            } elseif ($stock_quantity <= 3) {
                                $stock_class = 'stock-low';
                                $stock_text = 'آخر ' . $stock_quantity . ' قطع';
                            } else {
                                $stock_class = 'stock-available';
                                $stock_text = $stock_quantity . ' قطع متوفرة';
                            }
                        ?>
                        <div class="cart-item" id="cart-item-<?php echo $item['product_id']; ?>">
                            <div class="cart-item-image">
                                <img src="<?php echo $item['product_image'] ?: 'https://images.unsplash.com/photo-1534452203293-494d7ddbf7e0?ixlib=rb-4.0.3&ixid=MnwxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8&auto=format&fit=crop&w=800&q=80'; ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                            </div>
                            <div class="cart-item-details">
                                <h3 class="cart-item-title"><?php echo htmlspecialchars($item['title']); ?></h3>
                                <div class="cart-item-description">
                                    <?php echo htmlspecialchars(mb_substr($item['description'], 0, 100)) . '...'; ?>
                                </div>
                                <div class="cart-item-meta">
                                    <span><i class="fas fa-map-marker-alt"></i> <?php echo $item['city'] . '، ' . $item['neighborhood']; ?></span>
                                    <span class="condition-badge condition-<?php echo $item['condition'] === 'جديد' ? 'new' : 'used'; ?>">
                                        <?php echo $item['condition']; ?>
                                    </span>
                                </div>
                                <div class="stock-info <?php echo $stock_class; ?>">
                                    <i class="fas fa-box"></i>
                                    <span><?php echo $stock_text; ?></span>
                                </div>
                                <div class="cart-item-price">
                                    <span class="current-price"><?php echo number_format($item['price'], 0); ?> ر.س</span>
                                    <?php if($item['original_price'] && $item['original_price'] > $item['price']): ?>
                                    <span class="original-price"><?php echo number_format($item['original_price'], 0); ?> ر.س</span>
                                    <?php endif; ?>
                                </div>
                                <div class="cart-item-actions">
                                    <div class="quantity-controls">
                                        <button class="quantity-btn" onclick="updateQuantity(<?php echo $item['product_id']; ?>, <?php echo $current_quantity - 1; ?>)" <?php echo $current_quantity <= 1 ? 'disabled' : ''; ?>>
                                            -
                                        </button>
                                        <input type="text" class="quantity-input" value="<?php echo $current_quantity; ?>" readonly>
                                        <button class="quantity-btn" onclick="updateQuantity(<?php echo $item['product_id']; ?>, <?php echo $current_quantity + 1; ?>)" <?php echo !$can_increase ? 'disabled' : ''; ?>>
                                            +
                                        </button>
                                    </div>
                                    <button class="remove-btn" onclick="removeFromCart(<?php echo $item['product_id']; ?>)">
                                        <i class="fas fa-times"></i> إزالة
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Order Summary -->
                <div class="order-summary">
                    <h2><i class="fas fa-receipt"></i> ملخص الطلب</h2>
                    
                    <div class="summary-row">
                        <span>عدد المنتجات:</span>
                        <span><?php echo $items_count; ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span>عدد البائعين:</span>
                        <span><?php echo $seller_count; ?></span>
                    </div>
                    
                    <div class="summary-row total">
                        <span>المبلغ الإجمالي:</span>
                        <span><?php echo number_format($total, 0); ?> ر.س</span>
                    </div>
                    
                    <div class="return-policy">
                        <i class="fas fa-shield-alt"></i>
                        <div>
                            <strong>ضمان الإرجاع:</strong> يمكنك إرجاع المنتج خلال 3 أيام إذا لم يتطابق مع الوصف
                        </div>
                    </div>
                    
                    <button class="btn btn-primary checkout-btn" 
                            onclick="proceedToCheckout()" 
                            <?php echo $seller_count > 1 ? 'disabled' : ''; ?>>
                        <i class="fas fa-credit-card"></i> 
                        <?php echo $seller_count > 1 ? 'يجب أن يكون الطلب من بائع واحد' : 'إتمام الشراء'; ?>
                    </button>
                    
                    <a href="products.php" class="btn btn-outline" style="width: 100%; margin-top: 15px; text-align: center; display: flex; align-items: center; justify-content: center; gap: 8px;">
                        <i class="fas fa-arrow-right"></i> مواصلة التسوق
                    </a>
                </div>
            </div>
        <?php else: ?>
        <div class="empty-cart">
            <i class="fas fa-shopping-cart"></i>
            <h3>سلة التسوق فارغة</h3>
            <p>لم تقم بإضافة أي منتجات إلى سلة التسوق بعد</p>
            <a href="products.php" class="btn btn-primary" style="margin-top: 20px;">
                <i class="fas fa-shopping-bag"></i> تصفح المنتجات
            </a>
        </div>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer style="background: linear-gradient(135deg, var(--dark) 0%, #14444c 100%); color: white; padding: 70px 0 30px; margin-top: 80px;">
        <div class="container">
            <div class="footer-content" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 40px; margin-bottom: 50px;">
                <div class="footer-column">
                    <h3 style="margin-bottom: 25px; position: relative; padding-bottom: 15px; font-size: 1.4rem;">عن بيبي هب</h3>
                    <p style="line-height: 1.8; opacity: 0.9;">منصة بيبي هب هي سوق إلكتروني متخصص في مستلزمات الأطفال المستعملة في الرياض، نسعى لتوفير منتجات عالية الجودة بأسعار مناسبة مع تعزيز ثقافة إعادة الاستخدام.</p>
                    <div class="social-links" style="display: flex; margin-top: 25px; gap: 12px;">
                        <a href="#" style="width: 45px; height: 45px; border-radius: 50%; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; transition: var(--transition); color: white; text-decoration: none;"><i class="fab fa-twitter"></i></a>
                        <a href="#" style="width: 45px; height: 45px; border-radius: 50%; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; transition: var(--transition); color: white; text-decoration: none;"><i class="fab fa-instagram"></i></a>
                        <a href="#" style="width: 45px; height: 45px; border-radius: 50%; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; transition: var(--transition); color: white; text-decoration: none;"><i class="fab fa-snapchat-ghost"></i></a>
                        <a href="#" style="width: 45px; height: 45px; border-radius: 50%; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; transition: var(--transition); color: white; text-decoration: none;"><i class="fab fa-tiktok"></i></a>
                    </div>
                </div>
                
                <div class="footer-column">
                    <h3 style="margin-bottom: 25px; position: relative; padding-bottom: 15px; font-size: 1.4rem;">روابط سريعة</h3>
                    <ul style="list-style: none;">
                        <li style="margin-bottom: 15px;"><a href="index.php" style="color: #ddd; text-decoration: none; transition: var(--transition); display: flex; align-items: center; gap: 10px;"><i class="fas fa-angle-left"></i> الرئيسية</a></li>
                        <li style="margin-bottom: 15px;"><a href="products.php" style="color: #ddd; text-decoration: none; transition: var(--transition); display: flex; align-items: center; gap: 10px;"><i class="fas fa-angle-left"></i> جميع المنتجات</a></li>
                        <li style="margin-bottom: 15px;"><a href="faq.php" style="color: #ddd; text-decoration: none; transition: var(--transition); display: flex; align-items: center; gap: 10px;"><i class="fas fa-angle-left"></i> الأسئلة الشائعة</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3 style="margin-bottom: 25px; position: relative; padding-bottom: 15px; font-size: 1.4rem;">التصنيفات</h3>
                    <ul style="list-style: none;">
                        <?php
                        $footer_categories_sql = "SELECT name FROM categories WHERE parent_id IS NULL LIMIT 4";
                        $footer_categories_stmt = $pdo->query($footer_categories_sql);
                        $footer_categories = $footer_categories_stmt->fetchAll();
                        foreach($footer_categories as $cat): ?>
                            <li style="margin-bottom: 15px;"><a href="products.php?category=<?php echo urlencode($cat['name']); ?>" style="color: #ddd; text-decoration: none; transition: var(--transition); display: flex; align-items: center; gap: 10px;"><i class="fas fa-angle-left"></i> <?php echo $cat['name']; ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            
            <div class="copyright" style="text-align: center; padding-top: 30px; border-top: 1px solid rgba(255,255,255,0.1); font-size: 0.9rem; color: #aaa;">
                <p>© 2025 منصة بيبي هب. جميع الحقوق محفوظة.</p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    
    <script>
        // تحديث الكمية
        function updateQuantity(productId, newQuantity) {
            if (newQuantity < 1) {
                removeFromCart(productId);
                return;
            }
            
            fetch('ajax/cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    product_id: productId,
                    action: 'update',
                    quantity: newQuantity
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('حدث خطأ: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('حدث خطأ في الإتصال');
            });
        }
        
        // إزالة من السلة
        function removeFromCart(productId) {
            if (!confirm('هل أنت متأكد من إزالة هذا المنتج من السلة؟')) {
                return;
            }
            
            fetch('ajax/cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    product_id: productId,
                    action: 'remove'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById(`cart-item-${productId}`).remove();
                    updateCartCount(data.cart_count);
                    
                    // إذا كانت السلة فارغة، إعادة تحميل الصفحة
                    if (data.cart_count === 0) {
                        location.reload();
                    } else {
                        // تحديث الإجمالي
                        location.reload();
                    }
                } else {
                    alert('حدث خطأ: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('حدث خطأ في الإتصال');
            });
        }
        
        // تفريغ السلة
        function clearCart() {
            if (!confirm('هل أنت متأكد من تفريغ السلة بالكامل؟')) {
                return;
            }
            
            fetch('ajax/cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'clear'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateCartCount(0);
                    location.reload();
                } else {
                    alert('حدث خطأ: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('حدث خطأ في الإتصال');
            });
        }
        
        // تحديث عداد السلة
        function updateCartCount(count) {
            const cartCount = document.querySelector('.cart-count');
            if (cartCount) {
                cartCount.textContent = count;
            }
        }
        
        // إتمام الشراء
        function proceedToCheckout() {
            window.location.href = 'checkout.php';
        }
    </script>
</body>
</html>