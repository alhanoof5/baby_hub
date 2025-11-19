<?php
session_start();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بيبي هب - سوق مستلزمات الأطفال المستعملة في الرياض</title>
    <meta name="description" content="منصة متخصصة لبيع وشراء مستلزمات الأطفال المستعملة في الرياض. منتجات عالية الجودة بأسعار مناسبة.">
    
    <!-- Schema.org markup -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "LocalBusiness",
      "name": "بيبي هب - سوق مستلزمات الأطفال",
      "description": "منصة متخصصة لبيع وشراء مستلزمات الأطفال المستعملة في الرياض",
      "address": {
        "@type": "PostalAddress",
        "addressLocality": "الرياض",
        "addressCountry": "SA"
      }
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
            transition: var(--transition);
        }
        
        header.scrolled {
            background: rgba(26, 83, 92, 0.95);
            backdrop-filter: blur(20px);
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
            background: linear-gradient(135deg, var(--accent), #ffd93d);
            color: var(--dark);
            box-shadow: 0 6px 20px rgba(255, 230, 109, 0.3);
        }
        
        .btn-accent:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(255, 230, 109, 0.4);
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

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, var(--dark) 0%, #14444c 100%);
            color: white;
            padding: 140px 0 100px;
            position: relative;
            overflow: hidden;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" fill="%23ffffff" opacity="0.05"><polygon points="1000,100 1000,0 0,100"/></svg>');
            background-size: cover;
        }
        
        .hero-content {
            text-align: center;
            max-width: 800px;
            margin: 0 auto;
            position: relative;
            z-index: 2;
        }
        
        .hero h1 {
            font-size: 3.5rem;
            margin-bottom: 25px;
            font-weight: 800;
            background: linear-gradient(135deg, #fff, #e8f4f3);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .hero p {
            font-size: 1.3rem;
            opacity: 0.9;
            margin-bottom: 40px;
            line-height: 1.8;
        }
        
        .hero-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        /* Floating Elements */
        .floating-elements {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 1;
        }
        
        .floating-element {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }
        
        .floating-element:nth-child(1) {
            width: 80px;
            height: 80px;
            top: 20%;
            left: 10%;
            animation-delay: 0s;
        }
        
        .floating-element:nth-child(2) {
            width: 120px;
            height: 120px;
            top: 60%;
            right: 15%;
            animation-delay: 2s;
        }
        
        .floating-element:nth-child(3) {
            width: 60px;
            height: 60px;
            bottom: 20%;
            left: 20%;
            animation-delay: 4s;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }
        
        /* Stats Section */
        .stats {
            padding: 80px 0;
            background: var(--white);
        }
        
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 40px;
            text-align: center;
        }
        
        .stat-item {
            padding: 30px 20px;
            background: var(--light);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            transition: var(--transition);
        }
        
        .stat-item:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 10px;
            background: linear-gradient(135deg, var(--primary), var(--dark));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .stat-text {
            font-size: 1.1rem;
            color: var(--gray-dark);
            font-weight: 600;
        }
        
        /* Section Titles */
        .section-title {
            text-align: center;
            margin-bottom: 60px;
        }
        
        .section-title h2 {
            font-size: 2.5rem;
            color: var(--dark);
            margin-bottom: 15px;
            font-weight: 800;
        }
        
        .section-title p {
            font-size: 1.2rem;
            color: var(--gray);
            max-width: 600px;
            margin: 0 auto;
        }
        
        /* Categories Section */
        .categories {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 80px;
        }
        
        .category-card {
            background: var(--white);
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid var(--gray-light);
        }
        
        .category-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
            border-color: var(--primary);
        }
        
        .category-img {
            height: 200px;
            background: linear-gradient(135deg, var(--primary), var(--dark));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 4rem;
        }
        
        .category-content {
            padding: 30px;
            text-align: center;
        }
        
        .category-content h3 {
            font-size: 1.5rem;
            color: var(--dark);
            margin-bottom: 15px;
            font-weight: 700;
        }
        
        .category-content p {
            color: var(--gray);
            margin-bottom: 20px;
            line-height: 1.6;
        }
        
        /* Products Section */
        .products {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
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
        }
        
        .product-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
            border-color: var(--primary);
        }
        
        .product-img {
            position: relative;
            height: 220px;
            overflow: hidden;
        }
        
        .product-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }
        
        .product-card:hover .product-img img {
            transform: scale(1.05);
        }
        
        .product-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--primary);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 700;
            box-shadow: 0 4px 15px rgba(78, 205, 196, 0.3);
        }
        
        .product-content {
            padding: 25px;
        }
        
        .product-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 10px;
            line-height: 1.4;
        }
        
        .product-price {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 15px;
            background: linear-gradient(135deg, var(--primary), var(--dark));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .product-location {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--gray);
            margin-bottom: 20px;
            font-size: 0.95rem;
        }
        
        /* How it Works Section */
        .how-it-works {
            background: linear-gradient(135deg, var(--light) 0%, #e8f4f3 100%);
            padding: 80px 0;
        }
        
        .steps {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
        }
        
        .step {
            text-align: center;
            padding: 40px 30px;
            background: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            transition: var(--transition);
        }
        
        .step:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
        }
        
        .step-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary), var(--dark));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            color: white;
            font-size: 2rem;
        }
        
        .step h3 {
            font-size: 1.4rem;
            color: var(--dark);
            margin-bottom: 15px;
            font-weight: 700;
        }
        
        .step p {
            color: var(--gray);
            line-height: 1.6;
        }
        
        /* Testimonials Section */
        .testimonials {
            padding: 80px 0;
            background: var(--white);
        }
        
        .testimonial-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .testimonial {
            background: var(--light);
            padding: 40px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            text-align: center;
        }
        
        .testimonial-text {
            font-size: 1.2rem;
            color: var(--gray-dark);
            line-height: 1.8;
            margin-bottom: 30px;
            font-style: italic;
        }
        
        .testimonial-author {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
        }
        
        .author-img {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary), var(--dark));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }
        
        .author-info h4 {
            font-size: 1.2rem;
            color: var(--dark);
            margin-bottom: 5px;
            font-weight: 700;
        }
        
        .author-info p {
            color: var(--gray);
        }
        
        /* CTA Section */
        .cta {
            background: linear-gradient(135deg, var(--primary) 0%, var(--dark) 100%);
            color: white;
            padding: 80px 0;
            text-align: center;
        }
        
        .cta-content h2 {
            font-size: 2.5rem;
            margin-bottom: 20px;
            font-weight: 800;
        }
        
        .cta-content p {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 30px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* Footer */
        footer {
            background: linear-gradient(135deg, var(--dark) 0%, #14444c 100%);
            color: white;
            padding: 70px 0 30px;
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
        
        /* Back to Top Button */
        .back-to-top {
            position: fixed;
            bottom: 30px;
            left: 30px;
            width: 50px;
            height: 50px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
            z-index: 1000;
            box-shadow: 0 4px 15px rgba(78, 205, 196, 0.3);
        }
        
        .back-to-top.active {
            opacity: 1;
            visibility: visible;
        }
        
        .back-to-top:hover {
            background: var(--primary-dark);
            transform: translateY(-3px);
        }
        
        /* Responsive Design */
        @media (max-width: 1200px) {
            .products {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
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
            
            .hero h1 {
                font-size: 2.5rem;
            }
            
            .hero p {
                font-size: 1.1rem;
            }
            
            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .section-title h2 {
                font-size: 2rem;
            }
            
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
                gap: 20px;
            }
            
            .categories {
                grid-template-columns: 1fr;
            }
            
            .products {
                grid-template-columns: 1fr;
            }
            
            .steps {
                grid-template-columns: 1fr;
            }
            
            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
            }
            
            .footer-column h3:after {
                right: 50%;
                transform: translateX(50%);
            }
            
            .back-to-top {
                bottom: 20px;
                left: 20px;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 0 15px;
            }
            
            .hero {
                padding: 100px 0 60px;
            }
            
            .hero h1 {
                font-size: 2rem;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
            }
            
            .stat-number {
                font-size: 2.5rem;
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

    <!-- Hero Section -->
    <section class="hero">
        <div class="floating-elements">
            <div class="floating-element"></div>
            <div class="floating-element"></div>
            <div class="floating-element"></div>
        </div>
        <div class="container">
            <div class="hero-content">
                <h1 data-aos="fade-down" data-aos-duration="1000">السوق الأفضل لمستلزمات الأطفال في الرياض</h1>
                <p data-aos="fade-down" data-aos-duration="1000" data-aos-delay="200">منصة متخصصة لبيع وشراء مستلزمات الأطفال المستعملة بجودة عالية وأسعار مناسبة. انضم إلى مجتمعنا وساهم في تقليل الهدر وتعزيز الاستدامة.</p>
                <div class="hero-buttons" data-aos="fade-up" data-aos-duration="1000" data-aos-delay="400">
                    <a href="./products.php" class="btn btn-accent">اكتشف المنتجات <i class="fas fa-arrow-left"></i></a>
                    <a href="#" class="btn btn-outline">كيفية البيع <i class="fas fa-info-circle"></i></a>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats">
        <div class="container">
            <div class="stats-container">
                <div class="stat-item" data-aos="fade-up" data-aos-duration="800">
                    <div class="stat-number" data-count="5000">0</div>
                    <div class="stat-text">منتج متاح</div>
                </div>
                <div class="stat-item" data-aos="fade-up" data-aos-duration="800" data-aos-delay="200">
                    <div class="stat-number" data-count="2500">0</div>
                    <div class="stat-text">مستخدم نشط</div>
                </div>
                <div class="stat-item" data-aos="fade-up" data-aos-duration="800" data-aos-delay="400">
                    <div class="stat-number" data-count="1200">0</div>
                    <div class="stat-text">عملية بيع ناجحة</div>
                </div>
                <div class="stat-item" data-aos="fade-up" data-aos-duration="800" data-aos-delay="600">
                    <div class="stat-number" data-count="95">0</div>
                    <div class="stat-text">%رضى العملاء</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Categories Section -->
    <section class="container">
        <div class="section-title" data-aos="fade-up" data-aos-duration="800">
            <h2>تصفح حسب التصنيف</h2>
            <p>اكتشف مجموعة واسعة من مستلزمات الأطفال المتوفرة في منصتنا</p>
        </div>
        <div class="categories">
            <div class="category-card" data-aos="fade-up" data-aos-duration="800">
                <div class="category-img">
                    <i class="fas fa-tshirt"></i>
                </div>
                <div class="category-content">
                    <h3>ملابس الأطفال</h3>
                    <p>ملابس بأحجام وأعمار مختلفة وبأفضل الجودات</p>
                    <a href="./products.php?category=ملابس الأطفال" class="btn btn-outline">استعرض الآن</a>
                </div>
            </div>
            
            <div class="category-card" data-aos="fade-up" data-aos-duration="800" data-aos-delay="200">
                <div class="category-img">
                    <i class="fas fa-baby-carriage"></i>
                </div>
                <div class="category-content">
                    <h3>عربات الأطفال</h3>
                    <p>عربات بحالات ممتازة وماركات عالمية</p>
                    <a href="./products.php?category=عربات الأطفال" class="btn btn-outline">استعرض الآن</a>
                </div>
            </div>
            
            <div class="category-card" data-aos="fade-up" data-aos-duration="800" data-aos-delay="400">
                <div class="category-img">
                    <i class="fas fa-cube"></i>
                </div>
                <div class="category-content">
                    <h3>ألعاب الأطفال</h3>
                    <p>ألعاب تعليمية وترفيهية لجميع الأعمار</p>
                    <a href="./products.php?category=ألعاب الأطفال" class="btn btn-outline">استعرض الآن</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Products -->
    <!-- <section class="container">
        <div class="section-title" data-aos="fade-up" data-aos-duration="800">
            <h2>منتجات مميزة</h2>
            <p>أحدث المنتجات المضافة إلى المنصة</p>
        </div>
        <div class="products">
            <div class="product-card" data-aos="fade-up" data-aos-duration="800">
                <div class="product-img">
                    <span class="product-badge">جديد</span>
                    <img src="download.jfif" alt="عربة أطفال">
                </div>
                <div class="product-content">
                    <h3 class="product-title">عربة أطفال ماركة عالمية</h3>
                    <div class="product-price">250 ر.س</div>
                    <div class="product-location">
                        <i class="fas fa-map-marker-alt"></i> حي النخيل، الرياض
                    </div>
                    <a href="product-details.php?id=1" class="btn btn-primary">عرض التفاصيل</a>
                </div>
            </div>
            
            <div class="product-card" data-aos="fade-up" data-aos-duration="800" data-aos-delay="200">
                <div class="product-img">
                    <span class="product-badge">شبه جديد</span>
                    <img src="download (1).jfif" alt="سرير أطفال">
                </div>
                <div class="product-content">
                    <h3 class="product-title">سرير أطفال مع مرتبة</h3>
                    <div class="product-price">400 ر.س</div>
                    <div class="product-location">
                        <i class="fas fa-map-marker-alt"></i> حي السليمانية، الرياض
                    </div>
                    <a href="product-details.php?id=2" class="btn btn-primary">عرض التفاصيل</a>
                </div>
            </div>
            
            <div class="product-card" data-aos="fade-up" data-aos-duration="800" data-aos-delay="400">
                <div class="product-img">
                    <span class="product-badge">مستعمل</span>
                    <img src="images.jfif" alt="ملابس مواليد">
                </div>
                <div class="product-content">
                    <h3 class="product-title">مجموعة ملابس مواليد</h3>
                    <div class="product-price">120 ر.س</div>
                    <div class="product-location">
                        <i class="fas fa-map-marker-alt"></i> حي اليرموك، الرياض
                    </div>
                    <a href="product-details.php?id=3" class="btn btn-primary">عرض التفاصيل</a>
                </div>
            </div>
        </div>
    </section> -->

    <!-- How it Works Section -->
    <section class="how-it-works">
        <div class="container">
            <div class="section-title" data-aos="fade-up" data-aos-duration="800">
                <h2>كيف تعمل المنصة</h2>
                <p>4 خطوات بسيطة لبيع أو شراء مستلزمات الأطفال</p>
            </div>
            <div class="steps">
                <div class="step" data-aos="fade-up" data-aos-duration="800">
                    <div class="step-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <h3>أنشئ حسابك</h3>
                    <p>سجل في المنصة بخطوات بسيطة عبر البريد الإلكتروني أو رقم الجوال</p>
                </div>
                
                <div class="step" data-aos="fade-up" data-aos-duration="800" data-aos-delay="200">
                    <div class="step-icon">
                        <i class="fas fa-plus-circle"></i>
                    </div>
                    <h3>أضف منتجاتك</h3>
                    <p>انشر منتجاتك مع صور واضحة ووصف مفيد لتسريع عملية البيع</p>
                </div>
                
                <div class="step" data-aos="fade-up" data-aos-duration="800" data-aos-delay="400">
                    <div class="step-icon">
                        <i class="fas fa-comments"></i>
                    </div>
                    <h3>تواصل مع المشترين</h3>
                    <p>استقبل العروض وتواصل بسهولة عبر نظام المراسلة الداخلي</p>
                </div>
                
                <div class="step" data-aos="fade-up" data-aos-duration="800" data-aos-delay="600">
                    <div class="step-icon">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <h3>أنجز عملية البيع</h3>
                    <p>التقاط في مكان آمن أو شحن المنتج مع متابعة حتى اكتمال العملية</p>
                </div>
            </div>
        </div>
    </section>


    <!-- CTA Section -->
    <section class="cta">
        <div class="container">
            <div class="cta-content" data-aos="fade-up" data-aos-duration="800">
                <h2>انضم إلى مجتمعنا الآن</h2>
                <p>سجّل في منصة بيبي هب وابدأ رحلتك في بيع وشراء مستلزمات الأطفال بكل سهولة وأمان</p>
                <a href="register.php" class="btn btn-accent">إنشاء حساب جديد <i class="fas fa-arrow-left"></i></a>
            </div>
        </div>
    </section>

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
                        <li><a href="#"><i class="fas fa-angle-left"></i> الرئيسية</a></li>
                        <li><a href="./products.php"><i class="fas fa-angle-left"></i> جميع المنتجات</a></li>
                        <li><a href="#"><i class="fas fa-angle-left"></i> الأسئلة الشائعة</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>التصنيفات</h3>
                    <ul>
                        <li><a href="./products.php?category=ملابس الأطفال"><i class="fas fa-angle-left"></i> ملابس الأطفال</a></li>
                        <li><a href="./products.php?category=عربات الأطفال"><i class="fas fa-angle-left"></i> عربات الأطفال</a></li>
                        <li><a href="./products.php?category=ألعاب الأطفال"><i class="fas fa-angle-left"></i> الألعاب</a></li>
                        <li><a href="./products.php?category=مستلزمات الرضاعة"><i class="fas fa-angle-left"></i> مستلزمات الرضاعة</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="copyright">
                <p>© 2025 منصة بيبي هب. جميع الحقوق محفوظة.</p>
            </div>
        </div>
    </footer>

    <!-- Back to Top Button -->
    <a href="#" class="back-to-top">
        <i class="fas fa-arrow-up"></i>
    </a>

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
        
        // Header scroll effect
        $(window).scroll(function() {
            if ($(this).scrollTop() > 100) {
                $('#header').addClass('scrolled');
            } else {
                $('#header').removeClass('scrolled');
            }
            
            // Back to top button
            if ($(this).scrollTop() > 300) {
                $('.back-to-top').addClass('active');
            } else {
                $('.back-to-top').removeClass('active');
            }
        });
        
        // Back to top
        $('.back-to-top').click(function(e) {
            e.preventDefault();
            $('html, body').animate({scrollTop:0}, 800);
        });
        
        // Counter animation
        function animateCounter() {
            $('.stat-number').each(function() {
                var $this = $(this);
                var countTo = $this.attr('data-count');
                
                $({ countNum: 0 }).animate({
                    countNum: countTo
                }, {
                    duration: 2000,
                    easing: 'swing',
                    step: function() {
                        var num = Math.floor(this.countNum);
                        $this.text(num.toLocaleString());
                    },
                    complete: function() {
                        $this.text(this.countNum.toLocaleString());
                    }
                });
            });
        }
        
        // Check if counter element is in viewport
        function isElementInViewport(el) {
            var rect = el.getBoundingClientRect();
            return (
                rect.top >= 0 &&
                rect.left >= 0 &&
                rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
                rect.right <= (window.innerWidth || document.documentElement.clientWidth)
            );
        }
        
        // Check if counters have been animated
        var countersAnimated = false;
        
        $(window).scroll(function() {
            if (!countersAnimated && isElementInViewport(document.querySelector('.stat-number'))) {
                animateCounter();
                countersAnimated = true;
            }
        });
        
        // Trigger counter animation on page load if already in viewport
        $(document).ready(function() {
            if (isElementInViewport(document.querySelector('.stat-number'))) {
                animateCounter();
                countersAnimated = true;
            }
        });
    </script>
</body>
</html>