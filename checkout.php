<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// جلب بيانات المستخدم
$user_sql = "SELECT first_name, last_name, email, phone, city, neighborhood FROM users WHERE id = ?";
$user_stmt = $pdo->prepare($user_sql);
$user_stmt->execute([$user_id]);
$user = $user_stmt->fetch();

// جلب عناصر السلة والتأكد من أنها من بائع واحد فقط
$cart_sql = "
    SELECT 
        c.product_id,
        c.quantity,
        p.id,
        p.title,
        p.price,
        p.seller_id,
        u.first_name as seller_first_name,
        u.last_name as seller_last_name,
        u.phone as seller_phone
    FROM cart c
    JOIN products p ON c.product_id = p.id
    JOIN users u ON p.seller_id = u.id
    WHERE c.user_id = ? AND p.status = 'متوفر'
";

$cart_stmt = $pdo->prepare($cart_sql);
$cart_stmt->execute([$user_id]);
$cart_items = $cart_stmt->fetchAll();

// التحقق من أن جميع المنتجات من بائع واحد
$seller_ids = array_unique(array_column($cart_items, 'seller_id'));
if (count($seller_ids) > 1) {
    $_SESSION['error'] = "يجب أن يكون الطلب من بائع واحد فقط. يرجى تعديل سلة التسوق.";
    header('Location: cart.php');
    exit;
}

if (count($cart_items) === 0) {
    $_SESSION['error'] = "سلة التسوق فارغة";
    header('Location: cart.php');
    exit;
}

$seller_id = $seller_ids[0];
$seller = [
    'name' => $cart_items[0]['seller_first_name'] . ' ' . $cart_items[0]['seller_last_name'],
    'phone' => $cart_items[0]['seller_phone']
];

// حساب الإجمالي
$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}

// جلب العناوين المسجلة للمستخدم
$address_sql = "SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC";
$address_stmt = $pdo->prepare($address_sql);
$address_stmt->execute([$user_id]);
$addresses = $address_stmt->fetchAll();

// معالجة إرسال الطلب
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        // 1. إنشاء الطلب
        $order_sql = "
            INSERT INTO sales (product_id, seller_id, buyer_id, sale_price, status, meeting_location, meeting_time) 
            VALUES (?, ?, ?, ?, 'في الانتظار', ?, ?)
        ";
        
        // تحديد العنوان بناءً على الاختيار
        if (!empty($_POST['custom_location'])) {
            $meeting_location = $_POST['custom_location'];
        } else {
            $meeting_location = $_POST['meeting_location'];
        }
        
        $meeting_time = $_POST['meeting_date'] . ' ' . $_POST['meeting_time'];
        $notes = $_POST['notes'] ?? '';
        
        foreach ($cart_items as $item) {
            $order_stmt = $pdo->prepare($order_sql);
            $order_stmt->execute([
                $item['product_id'],
                $seller_id,
                $user_id,
                $item['price'] * $item['quantity'],
                $meeting_location,
                $meeting_time
            ]);
            
            // 2. تحديث حالة المنتج إلى "محجوز"
            $update_product_sql = "UPDATE products SET status = 'محجوز' WHERE id = ?";
            $update_stmt = $pdo->prepare($update_product_sql);
            $update_stmt->execute([$item['product_id']]);
        }
        
        // 3. تفريغ السلة
        $clear_cart_sql = "DELETE FROM cart WHERE user_id = ?";
        $clear_stmt = $pdo->prepare($clear_cart_sql);
        $clear_stmt->execute([$user_id]);
        
        // 4. إنشاء محادثة بين المشتري والبائع
        $conversation_sql = "
            INSERT INTO conversations (product_id, buyer_id, seller_id, last_message, last_message_at) 
            VALUES (?, ?, ?, ?, NOW())
        ";
        
        $first_product_id = $cart_items[0]['product_id'];
        $welcome_message = "تم إنشاء طلب جديد. تفاصيل التسليم: " . $meeting_location . " - " . $meeting_time;
        
        $conv_stmt = $pdo->prepare($conversation_sql);
        $conv_stmt->execute([
            $first_product_id,
            $user_id,
            $seller_id,
            $welcome_message
        ]);
        
        $conversation_id = $pdo->lastInsertId();
        
        // 5. إضافة الرسالة الأولى
        $message_sql = "
            INSERT INTO messages (conversation_id, sender_id, message, created_at) 
            VALUES (?, ?, ?, NOW())
        ";
        
        $msg_stmt = $pdo->prepare($message_sql);
        $msg_stmt->execute([
            $conversation_id,
            $user_id,
            $welcome_message . ($notes ? "\nملاحظات إضافية: " . $notes : '')
        ]);
        
        $pdo->commit();
        
        $_SESSION['success'] = "تم إنشاء الطلب بنجاح! يمكنك التواصل مع البائع من خلال نظام الدردشة.";
        header('Location: order-confirmation.php?order_id=' . $conversation_id);
        exit;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "حدث خطأ أثناء إنشاء الطلب: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إتمام الطلب - بيبي هب</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Flatpickr for Date/Time Picker -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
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
        
        .alert-error {
            background: #ffe6e6;
            border-color: var(--secondary);
            color: var(--secondary);
        }
        
        .alert-success {
            background: #e6f7ee;
            border-color: var(--success);
            color: var(--success);
        }
        
        /* Checkout Styles */
        .checkout-container {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 30px;
            margin: 30px 0;
        }
        
        .checkout-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
            background: var(--white);
            padding: 30px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            border: 1px solid var(--gray-light);
        }
        
        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            flex: 1;
            position: relative;
        }
        
        .step:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 20px;
            left: -50%;
            width: 100%;
            height: 3px;
            background: var(--gray-light);
            z-index: 1;
        }
        
        .step-number {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--light);
            color: var(--gray);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            margin-bottom: 15px;
            transition: var(--transition);
            border: 3px solid var(--gray-light);
            position: relative;
            z-index: 2;
        }
        
        .step.active .step-number {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            transform: scale(1.1);
        }
        
        .step.completed .step-number {
            background: var(--success);
            color: white;
            border-color: var(--success);
        }
        
        .step-title {
            font-size: 1rem;
            font-weight: 700;
            color: var(--dark);
        }
        
        .checkout-form {
            background: var(--white);
            border-radius: var(--border-radius);
            padding: 40px;
            box-shadow: var(--shadow);
            border: 1px solid var(--gray-light);
        }
        
        .form-section {
            margin-bottom: 40px;
        }
        
        .section-title {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--gray-light);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 10px;
            font-weight: 700;
            color: var(--dark);
            font-size: 1rem;
        }
        
        .form-control {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid var(--gray-light);
            border-radius: 12px;
            font-size: 1rem;
            background: var(--white);
            transition: var(--transition);
            font-weight: 500;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(78, 205, 196, 0.1);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .btn {
            padding: 15px 30px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            cursor: pointer;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 1.1rem;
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
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: var(--white);
            box-shadow: 0 6px 20px rgba(78, 205, 196, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(78, 205, 196, 0.4);
        }
        
        .btn-large {
            padding: 18px 35px;
            font-size: 1.2rem;
            font-weight: 700;
            width: 100%;
        }
        
        .btn-outline {
            border: 2px solid var(--primary);
            color: var(--primary);
            background: transparent;
        }
        
        .btn-outline:hover {
            background: var(--primary);
            color: white;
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
        
        .order-items {
            max-height: 300px;
            overflow-y: auto;
            margin-bottom: 25px;
            padding-right: 10px;
        }
        
        .order-items::-webkit-scrollbar {
            width: 6px;
        }
        
        .order-items::-webkit-scrollbar-track {
            background: var(--light);
            border-radius: 10px;
        }
        
        .order-items::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 10px;
        }
        
        .order-item {
            display: flex;
            gap: 15px;
            padding: 20px 0;
            border-bottom: 2px solid var(--gray-light);
            transition: var(--transition);
        }
        
        .order-item:hover {
            background: var(--light);
            margin: 0 -10px;
            padding: 20px 10px;
            border-radius: 12px;
        }
        
        .order-item:last-child {
            border-bottom: none;
        }
        
        .order-item-image {
            width: 80px;
            height: 80px;
            border-radius: 12px;
            overflow: hidden;
            flex-shrink: 0;
            box-shadow: var(--shadow);
        }
        
        .order-item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .order-item-details {
            flex: 1;
        }
        
        .order-item-title {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--dark);
            line-height: 1.4;
        }
        
        .order-item-price {
            font-size: 1.1rem;
            color: var(--primary);
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary), var(--dark));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .order-item-quantity {
            font-size: 0.9rem;
            color: var(--gray);
            margin-top: 5px;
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
        
        .seller-info {
            background: var(--light);
            border-radius: var(--border-radius);
            padding: 20px;
            margin: 25px 0;
            border: 2px solid var(--primary);
        }
        
        .seller-name {
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 8px;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .seller-contact {
            color: var(--gray);
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .payment-method {
            background: var(--light);
            border-radius: var(--border-radius);
            padding: 25px;
            text-align: center;
            margin: 25px 0;
            border: 2px solid var(--gray-light);
        }
        
        .payment-icon {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 15px;
        }
        
        .payment-method h3 {
            color: var(--dark);
            margin-bottom: 10px;
            font-size: 1.2rem;
        }
        
        .payment-method p {
            color: var(--gray);
            font-size: 0.95rem;
        }
        
        .return-policy {
            background: #E8F5E8;
            border: 2px solid var(--success);
            border-radius: var(--border-radius);
            padding: 20px;
            text-align: center;
            font-size: 0.95rem;
            color: #2E7D32;
            margin-top: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 600;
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
        
        /* Responsive */
        @media (max-width: 1200px) {
            .checkout-container {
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
            
            .checkout-steps {
                flex-direction: column;
                gap: 25px;
                padding: 25px;
            }
            
            .step:not(:last-child)::after {
                display: none;
            }
            
            .step {
                flex-direction: row;
                text-align: right;
                gap: 20px;
            }
            
            .step-number {
                margin-bottom: 0;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .checkout-form {
                padding: 25px;
            }
            
            .order-summary {
                padding: 25px;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 0 15px;
            }
            
            .section-title {
                font-size: 1.3rem;
            }
            
            .checkout-steps {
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
                        <li><a href="cart.php"><i class="fas fa-arrow-right"></i> العودة إلى السلة</a></li>
                    </ul>
                </nav>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container">
        <!-- Checkout Steps -->
        <div class="checkout-steps">
            <div class="step completed">
                <div class="step-number">1</div>
                <div class="step-title">سلة التسوق</div>
            </div>
            <div class="step active">
                <div class="step-number">2</div>
                <div class="step-title">تفاصيل التسليم</div>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <div class="step-title">تأكيد الطلب</div>
            </div>
        </div>
        
        <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="checkout.php">
            <div class="checkout-container">
                <!-- Checkout Form -->
                <div class="checkout-form">
                    <!-- Delivery Information -->
                    <div class="form-section">
                        <h2 class="section-title">
                            <i class="fas fa-truck"></i>
                            معلومات التسليم
                        </h2>
                        
                        <div class="form-group">
                            <label class="form-label">اسم المستلم *</label>
                            <input type="text" class="form-control" name="recipient_name" 
                                   value="<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">رقم الجوال *</label>
                                <input type="tel" class="form-control" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">البريد الإلكتروني</label>
                                <input type="email" class="form-control" name="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Meeting Arrangements -->
                    <div class="form-section">
                        <h2 class="section-title">
                            <i class="fas fa-handshake"></i>
                            ترتيبات التسليم
                        </h2>
                        
                        <div class="form-group">
                            <label class="form-label">اختر عنوان التسليم *</label>
                            
                            <?php if(count($addresses) > 0): ?>
                                <select class="form-control" name="meeting_location" id="address_select" required>
                                    <option value="">اختر عنوان التسليم</option>
                                    <?php foreach($addresses as $address): ?>
                                        <option value="<?php echo htmlspecialchars($address['district'] . ' - ' . $address['street']); ?>">
                                            <?php echo htmlspecialchars($address['district'] . ' - ' . $address['street'] . ' (' . $address['phone_number'] . ')'); ?>
                                            <?php if($address['is_default']): ?>
                                                ⭐ (افتراضي)
                                            <?php endif; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                
                                <div style="margin-top: 10px; display: flex; gap: 10px; align-items: center;">
                                    <small style="color: var(--gray); font-size: 0.9rem;">
                                        <i class="fas fa-info-circle"></i> اختر عنواناً مسجلاً مسبقاً
                                    </small>
                                    <button type="button" class="btn btn-outline" id="show_custom_address" style="padding: 8px 15px; font-size: 0.9rem;">
                                        <i class="fas fa-plus"></i> استخدام عنوان جديد
                                    </button>
                                </div>
                            <?php else: ?>
                                <div style="text-align: center; padding: 20px; background: var(--light); border-radius: 12px; margin-bottom: 15px;">
                                    <i class="fas fa-map-marker-alt" style="font-size: 2rem; color: var(--gray); margin-bottom: 10px; display: block;"></i>
                                    <p style="color: var(--gray); margin-bottom: 15px;">لا توجد عناوين مسجلة</p>
                                    <a href="profile.php" class="btn btn-primary" style="padding: 10px 20px;">
                                        <i class="fas fa-plus"></i> إضافة عنوان جديد
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- العنوان المخصص (مخفي بشكل افتراضي) -->
                        <div id="custom_address_section" style="display: none;">
                            <div class="form-group">
                                <label class="form-label">العنوان المخصص *</label>
                                <input type="text" class="form-control" name="custom_location" 
                                       id="custom_location" placeholder="مثال: مركز commercial، حي الملز، الرياض">
                                <small style="color: var(--gray); margin-top: 8px; display: block; font-size: 0.9rem;">
                                    <i class="fas fa-info-circle"></i> اختر مكانًا عامًا وآمنًا للتسليم
                                </small>
                            </div>
                            
                            <div style="display: flex; gap: 10px; align-items: center; margin-top: 10px;">
                                <button type="button" class="btn btn-outline" id="show_saved_addresses" style="padding: 8px 15px; font-size: 0.9rem;">
                                    <i class="fas fa-arrow-right"></i> العودة إلى العناوين المسجلة
                                </button>
                                <a href="profile.php" class="btn btn-primary" style="padding: 8px 15px; font-size: 0.9rem;">
                                    <i class="fas fa-cog"></i> إدارة العناوين
                                </a>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">تاريخ التسليم *</label>
                                <input type="text" class="form-control" name="meeting_date" 
                                       id="meeting_date" placeholder="اختر التاريخ" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">وقت التسليم *</label>
                                <input type="text" class="form-control" name="meeting_time" 
                                       id="meeting_time" placeholder="اختر الوقت" required>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Additional Notes -->
                    <div class="form-section">
                        <h2 class="section-title">
                            <i class="fas fa-sticky-note"></i>
                            ملاحظات إضافية
                        </h2>
                        
                        <div class="form-group">
                            <textarea class="form-control" name="notes" rows="4" 
                                      placeholder="أي ملاحظات إضافية للبائع..."></textarea>
                        </div>
                    </div>
                    
                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-primary btn-large">
                        <i class="fas fa-check-circle"></i>
                        تأكيد الطلب وإنهاء الشراء
                    </button>
                </div>
                
                <!-- Order Summary -->
                <div class="order-summary">
                    <h2><i class="fas fa-receipt"></i> ملخص الطلب</h2>
                    
                    <div class="order-items">
                        <?php foreach($cart_items as $item): ?>
                        <div class="order-item">
                            <div class="order-item-image">
                                <img src="https://images.unsplash.com/photo-1534452203293-494d7ddbf7e0?ixlib=rb-4.0.3&ixid=MnwxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8&auto=format&fit=crop&w=200&q=80" 
                                     alt="<?php echo htmlspecialchars($item['title']); ?>">
                            </div>
                            <div class="order-item-details">
                                <div class="order-item-title"><?php echo htmlspecialchars($item['title']); ?></div>
                                <div class="order-item-price"><?php echo number_format($item['price'], 0); ?> ر.س</div>
                                <div class="order-item-quantity">الكمية: <?php echo $item['quantity']; ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="summary-row">
                        <span>عدد المنتجات:</span>
                        <span><?php echo count($cart_items); ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span>الإجمالي:</span>
                        <span><?php echo number_format($total, 0); ?> ر.س</span>
                    </div>
                    
                    <div class="summary-row total">
                        <span>المبلغ الإجمالي:</span>
                        <span><?php echo number_format($total, 0); ?> ر.س</span>
                    </div>
                    
                    <!-- Seller Information -->
                    <div class="seller-info">
                        <div class="seller-name">
                            <i class="fas fa-store"></i>
                            البائع: <?php echo htmlspecialchars($seller['name']); ?>
                        </div>
                        <div class="seller-contact">
                            <i class="fas fa-phone"></i>
                            <?php echo htmlspecialchars($seller['phone']); ?>
                        </div>
                    </div>
                    
                    <!-- Payment Method -->
                    <div class="payment-method">
                        <div class="payment-icon">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <h3>الدفع عند الاستلام</h3>
                        <p>ستقوم بدفع المبلغ عند استلام المنتج</p>
                    </div>
                    
                    <!-- Return Policy -->
                    <div class="return-policy">
                        <i class="fas fa-shield-alt"></i>
                        <div>
                            <strong>ضمان الإرجاع:</strong> يمكنك إرجاع المنتج خلال 3 أيام إذا لم يتطابق مع الوصف
                        </div>
                    </div>
                </div>
            </div>
        </form>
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
                        <li><a href="faq.php"><i class="fas fa-angle-left"></i> الأسئلة الشائعة</a></li>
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
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://npmcdn.com/flatpickr/dist/l10n/ar.js"></script>
    
    <script>
        // إدارة العناوين
        document.addEventListener('DOMContentLoaded', function() {
            const addressSelect = document.getElementById('address_select');
            const customAddressSection = document.getElementById('custom_address_section');
            const showCustomAddressBtn = document.getElementById('show_custom_address');
            const showSavedAddressesBtn = document.getElementById('show_saved_addresses');
            const customLocationInput = document.getElementById('custom_location');
            
            if (showCustomAddressBtn) {
                showCustomAddressBtn.addEventListener('click', function() {
                    // إخفاء قائمة العناوين وإظهار العنوان المخصص
                    if (addressSelect) addressSelect.style.display = 'none';
                    if (showCustomAddressBtn) showCustomAddressBtn.style.display = 'none';
                    customAddressSection.style.display = 'block';
                    
                    // تعطيل الحقل القديم وتمكين الجديد
                    if (addressSelect) addressSelect.removeAttribute('required');
                    customLocationInput.setAttribute('required', 'required');
                });
            }
            
            if (showSavedAddressesBtn) {
                showSavedAddressesBtn.addEventListener('click', function() {
                    // إظهار قائمة العناوين وإخفاء العنوان المخصص
                    if (addressSelect) addressSelect.style.display = 'block';
                    if (showCustomAddressBtn) showCustomAddressBtn.style.display = 'inline-flex';
                    customAddressSection.style.display = 'none';
                    
                    // تمكين الحقل القديم وتعطيل الجديد
                    if (addressSelect) addressSelect.setAttribute('required', 'required');
                    customLocationInput.removeAttribute('required');
                    customLocationInput.value = '';
                });
            }
            
            // تهيئة منتقي التاريخ
            flatpickr("#meeting_date", {
                locale: "ar",
                minDate: "today",
                dateFormat: "Y-m-d",
                disableMobile: true
            });
            
            // تهيئة منتقي الوقت
            flatpickr("#meeting_time", {
                locale: "ar",
                enableTime: true,
                noCalendar: true,
                dateFormat: "H:i",
                time_24hr: false,
                disableMobile: true,
                minTime: "08:00",
                maxTime: "22:00"
            });
            
            // التحقق من النموذج قبل الإرسال
            document.querySelector('form').addEventListener('submit', function(e) {
                const meetingDate = document.querySelector('#meeting_date').value;
                const meetingTime = document.querySelector('#meeting_time').value;
                
                // التحقق من العنوان
                let meetingLocation = '';
                if (customAddressSection.style.display === 'block') {
                    meetingLocation = customLocationInput.value;
                } else if (addressSelect) {
                    meetingLocation = addressSelect.value;
                }
                
                if (!meetingDate || !meetingTime || !meetingLocation) {
                    e.preventDefault();
                    alert('يرجى ملء جميع الحقول المطلوبة');
                    return;
                }
                
                // تعيين قيمة العنوان النهائية
                if (customAddressSection.style.display === 'block') {
                    // إنشاء حقل مخفي لنقل العنوان المخصص
                    const hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'meeting_location';
                    hiddenInput.value = meetingLocation;
                    this.appendChild(hiddenInput);
                }
                
                // التأكيد النهائي
                if (!confirm('هل أنت متأكد من تأكيد الطلب؟')) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>