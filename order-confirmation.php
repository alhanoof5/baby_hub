<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$order_id = $_GET['order_id'] ?? 0;

// جلب تفاصيل الطلب
$order_sql = "
    SELECT 
        c.*,
        p.title as product_title,
        p.price as product_price,
        u.first_name as seller_first_name,
        u.last_name as seller_last_name,
        u.phone as seller_phone
    FROM conversations c
    JOIN products p ON c.product_id = p.id
    JOIN users u ON c.seller_id = u.id
    WHERE c.id = ? AND c.buyer_id = ?
";

$order_stmt = $pdo->prepare($order_sql);
$order_stmt->execute([$order_id, $user_id]);
$order = $order_stmt->fetch();

if (!$order) {
    $_SESSION['error'] = "الطلب غير موجود";
    header('Location: index.php');
    exit;
}

// جلب بيانات المستخدم
$user_sql = "SELECT first_name, last_name, phone FROM users WHERE id = ?";
$user_stmt = $pdo->prepare($user_sql);
$user_stmt->execute([$user_id]);
$user = $user_stmt->fetch();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تأكيد الطلب - بيبي هب</title>
    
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
            max-width: 1200px;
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
        }
        
        nav ul li a:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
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
        
        .btn-outline {
            border: 2px solid var(--primary);
            color: var(--primary);
            background: transparent;
        }
        
        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }
        
        .btn-large {
            padding: 18px 35px;
            font-size: 1.2rem;
            font-weight: 700;
        }
        
        /* Confirmation Styles */
        .confirmation-container {
            text-align: center;
            padding: 80px 40px;
            background: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin: 40px 0;
            border: 1px solid var(--gray-light);
            position: relative;
            overflow: hidden;
        }
        
        .confirmation-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: linear-gradient(135deg, var(--primary), var(--dark));
        }
        
        .confirmation-icon {
            font-size: 6rem;
            color: var(--success);
            margin-bottom: 30px;
            animation: bounce 2s infinite;
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-10px);
            }
            60% {
                transform: translateY(-5px);
            }
        }
        
        .confirmation-container h1 {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 20px;
            background: linear-gradient(135deg, var(--primary), var(--dark));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .confirmation-container p {
            font-size: 1.2rem;
            color: var(--gray);
            margin-bottom: 15px;
            line-height: 1.8;
        }
        
        .order-details {
            background: var(--light);
            border-radius: var(--border-radius);
            padding: 30px;
            margin: 40px auto;
            max-width: 600px;
            border: 2px solid var(--gray-light);
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid var(--gray-light);
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            font-weight: 600;
            color: var(--dark);
        }
        
        .detail-value {
            color: var(--gray);
            font-weight: 500;
        }
        
        .order-number {
            background: linear-gradient(135deg, var(--primary), var(--dark));
            color: white;
            padding: 10px 25px;
            border-radius: 25px;
            font-weight: 700;
            font-size: 1.3rem;
            display: inline-block;
            margin: 20px 0;
            box-shadow: 0 4px 15px rgba(78, 205, 196, 0.3);
        }
        
        .action-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin: 40px 0 20px;
            flex-wrap: wrap;
        }
        
        .next-steps {
            background: #E8F5E8;
            border: 2px solid var(--success);
            border-radius: var(--border-radius);
            padding: 30px;
            margin: 40px auto;
            max-width: 800px;
            text-align: right;
        }
        
        .next-steps h3 {
            color: #2E7D32;
            margin-bottom: 20px;
            font-size: 1.4rem;
            display: flex;
            align-items: center;
            gap: 12px;
            justify-content: center;
        }
        
        .steps-list {
            list-style: none;
            text-align: right;
        }
        
        .steps-list li {
            padding: 15px 0;
            border-bottom: 1px solid rgba(46, 125, 50, 0.2);
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 1.1rem;
        }
        
        .steps-list li:last-child {
            border-bottom: none;
        }
        
        .step-number {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: var(--success);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            flex-shrink: 0;
        }
        
        /* Footer */
        footer {
            background: linear-gradient(135deg, var(--dark) 0%, #14444c 100%);
            color: white;
            padding: 60px 0 20px;
            margin-top: 80px;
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
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 20px;
            }
            
            nav ul {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .confirmation-container {
                padding: 40px 20px;
            }
            
            .confirmation-container h1 {
                font-size: 2rem;
            }
            
            .action-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .btn {
                width: 100%;
                max-width: 300px;
            }
            
            .order-details {
                padding: 20px;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 0 15px;
            }
            
            .confirmation-icon {
                font-size: 4rem;
            }
            
            .confirmation-container h1 {
                font-size: 1.8rem;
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
                        <li><a href="profile.php"><i class="fas fa-user"></i> حسابي</a></li>
                        <li><a href="purchases.php"><i class="fas fa-shopping-bag"></i> مشترياتي</a></li>
                    </ul>
                </nav>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container">
        <div class="confirmation-container">
            <div class="confirmation-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            
            <h1>تم تأكيد طلبك بنجاح! 🎉</h1>
            
            <div class="order-number">
                رقم الطلب: #<?php echo $order_id; ?>
            </div>
            
            <p>شكراً لثقتك بمنصة بيبي هب</p>
            <p>سيتم التواصل معك من قبل البائع لتأكيد موعد التسليم</p>
            
            <!-- Order Details -->
            <div class="order-details">
                <div class="detail-row">
                    <span class="detail-label">المنتج:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['product_title']); ?></span>
                </div>
                
                <div class="detail-row">
                    <span class="detail-label">البائع:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['seller_first_name'] . ' ' . $order['seller_last_name']); ?></span>
                </div>
                
                <div class="detail-row">
                    <span class="detail-label">السعر:</span>
                    <span class="detail-value"><?php echo number_format($order['product_price'], 0); ?> ر.س</span>
                </div>
                
                <div class="detail-row">
                    <span class="detail-label">حالة الطلب:</span>
                    <span class="detail-value" style="color: var(--success); font-weight: 700;">في انتظار التأكيد</span>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="action-buttons">
                <a href="chat.php?conversation_id=<?php echo $order_id; ?>" class="btn btn-primary btn-large">
                    <i class="fas fa-comments"></i> التواصل مع البائع
                </a>
                <a href="profile.php" class="btn btn-outline btn-large">
                    <i class="fas fa-user"></i> الانتقال إلى الملف الشخصي
                </a>
                <a href="purchases.php" class="btn btn-outline btn-large">
                    <i class="fas fa-shopping-bag"></i> عرض جميع الطلبات
                </a>
            </div>
            
            <!-- Next Steps -->
            <div class="next-steps">
                <h3><i class="fas fa-list-alt"></i> الخطوات القادمة</h3>
                <ul class="steps-list">
                    <li>
                        <span class="step-number">1</span>
                        <span>سيقوم البائع بالتواصل معك خلال 24 ساعة</span>
                    </li>
                    <li>
                        <span class="step-number">2</span>
                        <span>تأكيد موعد ومكان التسليم</span>
                    </li>
                    <li>
                        <span class="step-number">3</span>
                        <span>تسليم المنتج والدفع عند الاستلام</span>
                    </li>
                    <li>
                        <span class="step-number">4</span>
                        <span>تقييم البائع وتجربة الشراء</span>
                    </li>
                </ul>
            </div>
            
            <div style="margin-top: 30px; padding: 20px; background: #FFF3E0; border-radius: var(--border-radius); border: 2px solid var(--warning);">
                <h4 style="color: var(--warning); margin-bottom: 10px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-shield-alt"></i> نصائح مهمة للأمان
                </h4>
                <p style="color: var(--gray-dark); font-size: 0.95rem;">
                    • اختر مكاناً عاماً وآمناً للتسليم<br>
                    • تأكد من مطابقة المنتج للوصف قبل الدفع<br>
                    • احتفظ برقم الطلب للرجوع إليه عند الحاجة
                </p>
            </div>
        </div>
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
                
            </div>
            
            <div class="copyright">
                <p>© 2025 منصة بيبي هب. جميع الحقوق محفوظة.</p>
            </div>
        </div>
    </footer>

    <script>
        // تأثيرات بسيطة عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', function() {
            // تأثير ظهور العناصر تدريجياً
            const elements = document.querySelectorAll('.confirmation-container > *');
            elements.forEach((element, index) => {
                element.style.opacity = '0';
                element.style.transform = 'translateY(20px)';
                element.style.transition = 'all 0.6s ease';
                
                setTimeout(() => {
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }, index * 200);
            });
            
            // إضافة تأثير عند التمرير
            window.addEventListener('scroll', function() {
                const scrolled = window.pageYOffset;
                const parallax = document.querySelector('.confirmation-container');
                parallax.style.transform = `translateY(${scrolled * 0.1}px)`;
            });
        });
    </script>
</body>
</html>