<?php
session_start();
require_once 'config.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// جلب بيانات المنتج والتحقق من الملكية
$product_sql = "
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.id = ? AND p.seller_id = ?
";
$product_stmt = $pdo->prepare($product_sql);
$product_stmt->execute([$product_id, $user_id]);
$product = $product_stmt->fetch();

if (!$product) {
    header('Location: profile.php');
    exit;
}

// جلب صور المنتج
$images_sql = "SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC";
$images_stmt = $pdo->prepare($images_sql);
$images_stmt->execute([$product_id]);
$product_images = $images_stmt->fetchAll();

// جلب الفئات
$categories_sql = "SELECT id, name FROM categories WHERE parent_id IS NULL";
$categories_stmt = $pdo->query($categories_sql);
$categories = $categories_stmt->fetchAll();

// معالجة تحديث المنتج
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    $title = $_POST['title'] ?? '';
    $category_id = $_POST['category_id'] ?? '';
    $price = $_POST['price'] ?? '';
    $condition = $_POST['condition'] ?? '';
    $description = $_POST['description'] ?? '';
    $neighborhood = $_POST['neighborhood'] ?? '';
    $is_negotiable = isset($_POST['is_negotiable']) ? 1 : 0;
    $status = $_POST['status'] ?? 'متوفر';

    // التحقق من البيانات
    if (empty($title) || empty($category_id) || empty($price) || empty($condition) || empty($description)) {
        $error = "جميع الحقول مطلوبة";
    } else {
        try {
            // تحديث المنتج
            $update_sql = "
                UPDATE products 
                SET title = ?, category_id = ?, description = ?, price = ?, 
                    `condition` = ?, neighborhood = ?, is_negotiable = ?, status = ?, updated_at = NOW()
                WHERE id = ? AND seller_id = ?
            ";
            $update_stmt = $pdo->prepare($update_sql);
            $update_stmt->execute([$title, $category_id, $description, $price, $condition, $neighborhood, $is_negotiable, $status, $product_id, $user_id]);
            
            // معالجة رفع الصور الجديدة
            if (!empty($_FILES['product_images']['name'][0])) {
                $upload_dir = 'uploads/products/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                foreach ($_FILES['product_images']['tmp_name'] as $key => $tmp_name) {
                    if ($_FILES['product_images']['error'][$key] === UPLOAD_ERR_OK) {
                        $file_name = uniqid() . '_' . basename($_FILES['product_images']['name'][$key]);
                        $file_path = $upload_dir . $file_name;
                        
                        if (move_uploaded_file($tmp_name, $file_path)) {
                            $is_primary = (count($product_images) === 0 && $key === 0) ? 1 : 0;
                            $image_sql = "INSERT INTO product_images (product_id, image_url, is_primary) VALUES (?, ?, ?)";
                            $image_stmt = $pdo->prepare($image_sql);
                            $image_stmt->execute([$product_id, $file_path, $is_primary]);
                        }
                    }
                }
            }
            
            // معالجة حذف الصور المحددة
            if (!empty($_POST['delete_images'])) {
                foreach ($_POST['delete_images'] as $image_id) {
                    $delete_image_sql = "DELETE FROM product_images WHERE id = ? AND product_id = ?";
                    $delete_image_stmt = $pdo->prepare($delete_image_sql);
                    $delete_image_stmt->execute([$image_id, $product_id]);
                }
            }
            
            // تحديث الصورة الأساسية
            if (!empty($_POST['primary_image'])) {
                // إلغاء تعيين جميع الصور كغير أساسية
                $reset_primary_sql = "UPDATE product_images SET is_primary = 0 WHERE product_id = ?";
                $reset_primary_stmt = $pdo->prepare($reset_primary_sql);
                $reset_primary_stmt->execute([$product_id]);
                
                // تعيين الصورة المحددة كأساسية
                $set_primary_sql = "UPDATE product_images SET is_primary = 1 WHERE id = ? AND product_id = ?";
                $set_primary_stmt = $pdo->prepare($set_primary_sql);
                $set_primary_stmt->execute([$_POST['primary_image'], $product_id]);
            }
            
            $success = "تم تحديث المنتج بنجاح";
            
            // إعادة جلب بيانات المنتج بعد التحديث
            $product_stmt->execute([$product_id, $user_id]);
            $product = $product_stmt->fetch();
            
            // إعادة جلب الصور
            $images_stmt->execute([$product_id]);
            $product_images = $images_stmt->fetchAll();
            
        } catch (PDOException $e) {
            $error = "حدث خطأ في تحديث المنتج: " . $e->getMessage();
            error_log("Product update error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل المنتج - بيبي هب</title>
    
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
        
        .btn-danger {
            background: linear-gradient(135deg, var(--secondary), #ff5252);
            color: var(--white);
            box-shadow: 0 6px 20px rgba(255, 107, 107, 0.3);
        }
        
        .btn-danger:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(255, 107, 107, 0.4);
        }
        
        /* Notifications */
        .alert {
            padding: 15px 20px;
            border-radius: var(--border-radius);
            margin-bottom: 25px;
            font-weight: 600;
            border: 2px solid transparent;
        }
        
        .alert-success {
            background: #e6f7ee;
            color: var(--success);
            border-color: #b8e6c9;
        }
        
        .alert-error {
            background: #ffe6e6;
            color: var(--secondary);
            border-color: #ffb8b8;
        }
        
        /* Edit Product Container */
        .edit-product-container {
            background: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 40px;
            margin: 40px 0;
            border: 1px solid var(--gray-light);
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            padding-bottom: 25px;
            border-bottom: 2px solid var(--gray-light);
        }
        
        .page-header h1 {
            color: var(--dark);
            font-size: 2.2rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        /* Form Styles */
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 700;
            color: var(--dark);
            font-size: 1rem;
        }
        
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid var(--gray-light);
            border-radius: 12px;
            font-size: 1rem;
            background: var(--white);
            transition: var(--transition);
            font-weight: 500;
        }
        
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 4px rgba(78, 205, 196, 0.1);
        }
        
        .form-group textarea {
            min-height: 150px;
            resize: vertical;
            line-height: 1.6;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 15px;
            background: var(--light);
            border-radius: 12px;
            border: 2px solid var(--gray-light);
        }
        
        .checkbox-group input {
            width: auto;
            transform: scale(1.2);
        }
        
        .checkbox-group label {
            margin: 0;
            font-weight: 600;
            color: var(--dark);
        }
        
        /* Image Management */
        .image-management {
            margin: 40px 0;
            padding: 30px;
            background: var(--light);
            border-radius: var(--border-radius);
            border: 2px solid var(--gray-light);
        }
        
        .image-management h3 {
            color: var(--dark);
            margin-bottom: 25px;
            font-size: 1.4rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .image-management h3 i {
            color: var(--primary);
        }
        
        .current-images {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .image-item {
            position: relative;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }
        
        .image-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }
        
        .image-item img {
            width: 100%;
            height: 180px;
            object-fit: cover;
        }
        
        .image-actions {
            position: absolute;
            top: 10px;
            left: 10px;
            display: flex;
            gap: 8px;
            opacity: 0;
            transition: var(--transition);
        }
        
        .image-item:hover .image-actions {
            opacity: 1;
        }
        
        .image-action-btn {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        .primary-btn {
            background: var(--primary);
            color: white;
        }
        
        .primary-btn:hover {
            background: var(--primary-dark);
            transform: scale(1.1);
        }
        
        .delete-btn {
            background: var(--secondary);
            color: white;
        }
        
        .delete-btn:hover {
            background: #e55c5c;
            transform: scale(1.1);
        }
        
        .primary-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--primary);
            color: white;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 700;
            box-shadow: 0 4px 15px rgba(78, 205, 196, 0.3);
        }
        
        .image-upload {
            border: 3px dashed var(--gray-light);
            border-radius: 12px;
            padding: 40px 20px;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            margin-bottom: 20px;
            background: var(--white);
        }
        
        .image-upload:hover {
            border-color: var(--primary);
            background: var(--light);
        }
        
        .image-upload i {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 15px;
        }
        
        .image-upload p {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 5px;
        }
        
        .image-upload small {
            color: var(--gray);
        }
        
        #imagePreview {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 20px;
        }
        
        #imagePreview img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 12px;
            box-shadow: var(--shadow);
            border: 2px solid var(--primary);
        }
        
        .form-actions {
            display: flex;
            gap: 20px;
            margin-top: 40px;
            padding-top: 30px;
            border-top: 2px solid var(--gray-light);
        }
        
        .form-actions .btn {
            flex: 1;
            padding: 15px 30px;
            font-size: 1.1rem;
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
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .current-images {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            }
            
            .image-item img {
                height: 140px;
            }
            
            .edit-product-container {
                padding: 25px;
                margin: 20px 0;
            }
            
            .page-header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .page-header h1 {
                font-size: 1.8rem;
            }
            
            .image-management {
                padding: 20px;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 0 15px;
            }
            
            .current-images {
                grid-template-columns: 1fr 1fr;
            }
            
            #imagePreview img {
                width: 100px;
                height: 100px;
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
                
                <a href="profile.php" class="btn btn-outline">
                    <i class="fas fa-arrow-right"></i> العودة للوحة التحكم
                </a>
            </div>
        </div>
    </header>

    <!-- Edit Product Form -->
    <main class="container">
        <div class="edit-product-container">
            <div class="page-header">
                <h1><i class="fas fa-edit"></i> تعديل المنتج</h1>
            </div>
            
            <?php if(isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data" id="editProductForm">
                <input type="hidden" name="update_product" value="1">
                
                <div class="form-group">
                    <label for="productName"><i class="fas fa-tag"></i> اسم المنتج</label>
                    <input type="text" id="productName" name="title" value="<?php echo htmlspecialchars($product['title']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="productCategory"><i class="fas fa-folder"></i> الفئة</label>
                    <select id="productCategory" name="category_id" required>
                        <option value="">اختر الفئة</option>
                        <?php foreach($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>" 
                                <?php echo $category['id'] == $product['category_id'] ? 'selected' : ''; ?>>
                                <?php echo $category['name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="productPrice"><i class="fas fa-money-bill-wave"></i> السعر (ر.س)</label>
                        <input type="number" id="productPrice" name="price" min="1" 
                               value="<?php echo $product['price']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="productCondition"><i class="fas fa-star"></i> الحالة</label>
                        <select id="productCondition" name="condition" required>
                            <option value="جديد" <?php echo $product['condition'] == 'جديد' ? 'selected' : ''; ?>>جديد</option>
                            <option value="شبه جديد" <?php echo $product['condition'] == 'شبه جديد' ? 'selected' : ''; ?>>شبه جديد</option>
                            <option value="مستعمل" <?php echo $product['condition'] == 'مستعمل' ? 'selected' : ''; ?>>مستعمل</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="productStatus"><i class="fas fa-info-circle"></i> حالة المنتج</label>
                        <select id="productStatus" name="status" required>
                            <option value="متوفر" <?php echo $product['status'] == 'متوفر' ? 'selected' : ''; ?>>متوفر</option>
                            <option value="محجوز" <?php echo $product['status'] == 'محجوز' ? 'selected' : ''; ?>>محجوز</option>
                            <option value="مباع" <?php echo $product['status'] == 'مباع' ? 'selected' : ''; ?>>مباع</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="productLocation"><i class="fas fa-map-marker-alt"></i> موقع المنتج</label>
                        <input type="text" id="productLocation" name="neighborhood" 
                               value="<?php echo htmlspecialchars($product['neighborhood']); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="productDescription"><i class="fas fa-file-alt"></i> وصف المنتج</label>
                    <textarea id="productDescription" name="description" required><?php echo htmlspecialchars($product['description']); ?></textarea>
                </div>
                
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="isNegotiable" name="is_negotiable" value="1" 
                               <?php echo $product['is_negotiable'] ? 'checked' : ''; ?>>
                        <label for="isNegotiable">السعر قابل للتفاوض</label>
                    </div>
                </div>
                
                <!-- Image Management -->
                <div class="image-management">
                    <h3><i class="fas fa-images"></i> إدارة الصور</h3>
                    
                    <!-- الصور الحالية -->
                    <?php if(count($product_images) > 0): ?>
                    <div class="current-images">
                        <?php foreach($product_images as $image): ?>
                        <div class="image-item">
                            <img src="<?php echo $image['image_url']; ?>" alt="صورة المنتج">
                            <?php if($image['is_primary']): ?>
                                <span class="primary-badge">أساسية</span>
                            <?php endif; ?>
                            <div class="image-actions">
                                <?php if(!$image['is_primary']): ?>
                                    <button type="button" class="image-action-btn primary-btn" 
                                            onclick="setPrimaryImage(<?php echo $image['id']; ?>)">
                                        <i class="fas fa-star"></i>
                                    </button>
                                <?php endif; ?>
                                <button type="button" class="image-action-btn delete-btn" 
                                        onclick="deleteImage(<?php echo $image['id']; ?>)">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            <input type="checkbox" name="delete_images[]" value="<?php echo $image['id']; ?>" 
                                   style="display: none;" id="delete_<?php echo $image['id']; ?>">
                            <input type="radio" name="primary_image" value="<?php echo $image['id']; ?>" 
                                   <?php echo $image['is_primary'] ? 'checked' : ''; ?> style="display: none;">
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- رفع صور جديدة -->
                    <div class="form-group">
                        <label>إضافة صور جديدة</label>
                        <div class="image-upload" onclick="document.getElementById('newProductImages').click()">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <p>انقر أو اسحب الصور هنا للرفع</p>
                            <small>يمكنك رفع عدة صور مرة واحدة</small>
                            <input type="file" id="newProductImages" name="product_images[]" 
                                   style="display: none;" multiple accept="image/*">
                        </div>
                        <div id="imagePreview"></div>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> حفظ التغييرات
                    </button>
                    <a href="profile.php" class="btn btn-outline">إلغاء</a>
                </div>
            </form>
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

    <script>
        // معاينة الصور الجديدة
        document.getElementById('newProductImages').addEventListener('change', function(e) {
            const preview = document.getElementById('imagePreview');
            preview.innerHTML = '';
            
            for (let file of e.target.files) {
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.style.width = '120px';
                        img.style.height = '120px';
                        img.style.objectFit = 'cover';
                        img.style.borderRadius = '12px';
                        img.style.margin = '5px';
                        img.style.boxShadow = '0 4px 15px rgba(0,0,0,0.1)';
                        img.style.border = '2px solid var(--primary)';
                        preview.appendChild(img);
                    }
                    reader.readAsDataURL(file);
                }
            }
        });

        // تعيين صورة كأساسية
        function setPrimaryImage(imageId) {
            document.querySelectorAll('input[name="primary_image"]').forEach(radio => {
                radio.checked = false;
            });
            document.querySelector(`input[value="${imageId}"]`).checked = true;
            
            // تحديث الواجهة
            document.querySelectorAll('.primary-badge').forEach(badge => {
                badge.remove();
            });
            document.querySelectorAll('.image-item').forEach(item => {
                const radio = item.querySelector('input[name="primary_image"]');
                if (radio && radio.value == imageId) {
                    const badge = document.createElement('span');
                    badge.className = 'primary-badge';
                    badge.textContent = 'أساسية';
                    item.appendChild(badge);
                }
            });
            
            alert('تم تعيين الصورة كأساسية');
        }

        // حذف صورة
        function deleteImage(imageId) {
            if (confirm('هل أنت متأكد من حذف هذه الصورة؟')) {
                document.getElementById(`delete_${imageId}`).checked = true;
                document.querySelector(`.image-item input[value="${imageId}"]`).closest('.image-item').remove();
            }
        }

        // تأكيد قبل مغادرة الصفحة إذا كانت هناك تغييرات غير محفوظة
        let formChanged = false;
        const form = document.getElementById('editProductForm');
        const inputs = form.querySelectorAll('input, select, textarea');
        
        inputs.forEach(input => {
            input.addEventListener('input', () => {
                formChanged = true;
            });
        });

        window.addEventListener('beforeunload', (e) => {
            if (formChanged) {
                e.preventDefault();
                e.returnValue = 'لديك تغييرات غير محفوظة. هل تريد المغادرة دون حفظ؟';
            }
        });

        form.addEventListener('submit', () => {
            formChanged = false;
        });

        // سحب وإفلات الصور
        const imageUpload = document.querySelector('.image-upload');
        imageUpload.addEventListener('dragover', (e) => {
            e.preventDefault();
            imageUpload.style.borderColor = 'var(--primary)';
            imageUpload.style.background = 'var(--light)';
        });

        imageUpload.addEventListener('dragleave', (e) => {
            e.preventDefault();
            imageUpload.style.borderColor = 'var(--gray-light)';
            imageUpload.style.background = 'var(--white)';
        });

        imageUpload.addEventListener('drop', (e) => {
            e.preventDefault();
            imageUpload.style.borderColor = 'var(--gray-light)';
            imageUpload.style.background = 'var(--white)';
            
            const files = e.dataTransfer.files;
            document.getElementById('newProductImages').files = files;
            
            // تشغيل حدث change يدوياً
            const event = new Event('change');
            document.getElementById('newProductImages').dispatchEvent(event);
        });
    </script>
</body>
</html>