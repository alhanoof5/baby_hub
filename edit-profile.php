<?php
// يجب أن يكون session_start() في بداية الملف قبل أي محتوى
session_start();
require_once 'config.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// جلب بيانات المستخدم
$user_sql = "SELECT * FROM users WHERE id = ?";
$user_stmt = $pdo->prepare($user_sql);
$user_stmt->execute([$user_id]);
$user = $user_stmt->fetch();

if (!$user) {
    header('Location: logout.php');
    exit;
}

// معالجة تحديث الملف الشخصي
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $city = $_POST['city'] ?? '';
    $neighborhood = $_POST['neighborhood'] ?? '';
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // التحقق من البيانات الأساسية
    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone)) {
        $error = "الحقول الأساسية مطلوبة";
    } else {
        try {
            // التحقق من البريد الإلكتروني إذا تم تغييره
            if ($email !== $user['email']) {
                $check_email_sql = "SELECT id FROM users WHERE email = ? AND id != ?";
                $check_email_stmt = $pdo->prepare($check_email_sql);
                $check_email_stmt->execute([$email, $user_id]);
                if ($check_email_stmt->fetch()) {
                    $error = "البريد الإلكتروني مستخدم بالفعل";
                }
            }

            // إذا لم يكن هناك خطأ، تابع التحديث
            if (!isset($error)) {
                $update_data = [
                    'first_name' => $first_name,
                    'last_name' => $last_name,
                    'email' => $email,
                    'phone' => $phone,
                    'city' => $city,
                    'neighborhood' => $neighborhood,
                    'user_id' => $user_id
                ];

                $update_sql = "
                    UPDATE users 
                    SET first_name = ?, last_name = ?, email = ?, phone = ?, 
                        city = ?, neighborhood = ?, updated_at = NOW()
                    WHERE id = ?
                ";

                // إذا كان المستخدم يريد تغيير كلمة المرور
                if (!empty($current_password) || !empty($new_password) || !empty($confirm_password)) {
                    if (empty($current_password)) {
                        $error = "كلمة المرور الحالية مطلوبة لتغيير كلمة المرور";
                    } elseif (empty($new_password)) {
                        $error = "كلمة المرور الجديدة مطلوبة";
                    } elseif (empty($confirm_password)) {
                        $error = "تأكيد كلمة المرور مطلوب";
                    } elseif ($new_password !== $confirm_password) {
                        $error = "كلمة المرور الجديدة وتأكيدها غير متطابقين";
                    } elseif (strlen($new_password) < 6) {
                        $error = "كلمة المرور يجب أن تكون 6 أحرف على الأقل";
                    } else {
                        // التحقق من كلمة المرور الحالية
                        if (password_verify($current_password, $user['password_hash'])) {
                            $update_sql = "
                                UPDATE users 
                                SET first_name = ?, last_name = ?, email = ?, phone = ?, 
                                    city = ?, neighborhood = ?, password_hash = ?, updated_at = NOW()
                                WHERE id = ?
                            ";
                            $update_data['password_hash'] = password_hash($new_password, PASSWORD_DEFAULT);
                        } else {
                            $error = "كلمة المرور الحالية غير صحيحة";
                        }
                    }
                }

                // إذا لم يكن هناك خطأ، قم بالتحديث
                if (!isset($error)) {
                    $update_stmt = $pdo->prepare($update_sql);
                    $update_stmt->execute(array_values($update_data));
                    
                    $success = "تم تحديث الملف الشخصي بنجاح";
                    
                    // إعادة جلب بيانات المستخدم بعد التحديث
                    $user_stmt->execute([$user_id]);
                    $user = $user_stmt->fetch();
                }
            }
            
        } catch (PDOException $e) {
            $error = "حدث خطأ في تحديث الملف الشخصي: " . $e->getMessage();
            error_log("Profile update error: " . $e->getMessage());
        }
    }
}

// معالجة رفع صورة الملف الشخصي
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_avatar'])) {
    if (!empty($_FILES['avatar']['name'])) {
        if ($_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 2 * 1024 * 1024; // 2MB
            
            if (in_array($_FILES['avatar']['type'], $allowed_types) && $_FILES['avatar']['size'] <= $max_size) {
                $upload_dir = 'uploads/avatars/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
                $file_name = 'avatar_' . $user_id . '_' . time() . '.' . $file_extension;
                $file_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $file_path)) {
                    // تحديث صورة الملف الشخصي في قاعدة البيانات
                    $update_avatar_sql = "UPDATE users SET avatar_url = ? WHERE id = ?";
                    $update_avatar_stmt = $pdo->prepare($update_avatar_sql);
                    $update_avatar_stmt->execute([$file_path, $user_id]);
                    
                    $success = "تم تحديث صورة الملف الشخصي بنجاح";
                    
                    // إعادة جلب بيانات المستخدم
                    $user_stmt->execute([$user_id]);
                    $user = $user_stmt->fetch();
                } else {
                    $error = "حدث خطأ في رفع الصورة";
                }
            } else {
                $error = "نوع الملف غير مدعوم أو حجم الصورة كبير جداً (الحد الأقصى 2MB)";
            }
        } else {
            $error = "حدث خطأ في رفع الملف";
        }
    } else {
        $error = "لم تقم باختيار صورة";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل الملف الشخصي - بيبي هب</title>
    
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
        
        /* Edit Profile Container */
        .edit-profile-container {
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
        
        /* Profile Avatar Section */
        .avatar-section {
            text-align: center;
            margin-bottom: 50px;
            padding: 40px;
            background: var(--light);
            border-radius: var(--border-radius);
            border: 2px dashed var(--gray-light);
        }
        
        .avatar-container {
            position: relative;
            display: inline-block;
            margin-bottom: 25px;
        }
        
        .profile-avatar {
            width: 180px;
            height: 180px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--dark));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 4rem;
            font-weight: 700;
            margin: 0 auto;
            overflow: hidden;
            border: 6px solid var(--white);
            box-shadow: var(--shadow);
            transition: var(--transition);
        }
        
        .profile-avatar:hover {
            transform: scale(1.05);
        }
        
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .avatar-upload-btn {
            position: absolute;
            bottom: 15px;
            left: 15px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(78, 205, 196, 0.3);
        }
        
        .avatar-upload-btn:hover {
            background: var(--primary-dark);
            transform: scale(1.1);
        }
        
        .avatar-form {
            display: none;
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
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .password-section {
            background: var(--light);
            padding: 35px;
            border-radius: var(--border-radius);
            margin: 40px 0;
            border: 2px solid var(--gray-light);
        }
        
        .password-section h3 {
            margin-bottom: 25px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1.4rem;
        }
        
        .password-section h3 i {
            color: var(--primary);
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
            
            .profile-avatar {
                width: 140px;
                height: 140px;
                font-size: 3rem;
            }
            
            .avatar-upload-btn {
                width: 40px;
                height: 40px;
                bottom: 10px;
                left: 10px;
            }
            
            .edit-profile-container {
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
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 0 15px;
            }
            
            .avatar-section {
                padding: 25px;
            }
            
            .password-section {
                padding: 25px;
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

    <!-- Edit Profile Form -->
    <main class="container">
        <div class="edit-profile-container">
            <div class="page-header">
                <h1><i class="fas fa-user-edit"></i> تعديل الملف الشخصي</h1>
            </div>
            
            <?php if(isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Avatar Section -->
            <div class="avatar-section">
                <div class="avatar-container">
                    <div class="profile-avatar">
                        <?php if(!empty($user['avatar_url'])): ?>
                            <img src="<?php echo $user['avatar_url']; ?>" alt="صورة الملف الشخصي">
                        <?php else: ?>
                            <?php echo mb_substr($user['first_name'], 0, 1); ?>
                        <?php endif; ?>
                    </div>
                    <button class="avatar-upload-btn" onclick="document.getElementById('avatarInput').click()">
                        <i class="fas fa-camera"></i>
                    </button>
                </div>
                
                <form method="POST" enctype="multipart/form-data" class="avatar-form" id="avatarForm">
                    <input type="hidden" name="update_avatar" value="1">
                    <input type="file" id="avatarInput" name="avatar" accept="image/*" style="display: none;" 
                           onchange="document.getElementById('avatarForm').submit()">
                </form>
                
                <p>انقر على أيقونة الكاميرا لتغيير صورة الملف الشخصي</p>
                <small>الحد الأقصى لحجم الصورة: 2MB - الأنواع المدعومة: JPG, PNG, GIF</small>
            </div>
            
            <!-- Profile Information Form -->
            <form method="POST" id="profileForm">
                <input type="hidden" name="update_profile" value="1">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="firstName">الاسم الأول</label>
                        <input type="text" id="firstName" name="first_name" 
                               value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="lastName">اسم العائلة</label>
                        <input type="text" id="lastName" name="last_name" 
                               value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="email">البريد الإلكتروني</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">رقم الجوال</label>
                        <input type="tel" id="phone" name="phone" 
                               value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="city">المدينة</label>
                        <select id="city" name="city" required>
                            <option value="الرياض" <?php echo $user['city'] == 'الرياض' ? 'selected' : ''; ?>>الرياض</option>
                            <option value="جدة" <?php echo $user['city'] == 'جدة' ? 'selected' : ''; ?>>جدة</option>
                            <option value="الدمام" <?php echo $user['city'] == 'الدمام' ? 'selected' : ''; ?>>الدمام</option>
                            <option value="مكة" <?php echo $user['city'] == 'مكة' ? 'selected' : ''; ?>>مكة</option>
                            <option value="المدينة" <?php echo $user['city'] == 'المدينة' ? 'selected' : ''; ?>>المدينة</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="neighborhood">الحي</label>
                        <input type="text" id="neighborhood" name="neighborhood" 
                               value="<?php echo htmlspecialchars($user['neighborhood']); ?>" 
                               placeholder="اكتب اسم الحي" required>
                    </div>
                </div>
                
                <!-- Password Change Section -->
                <div class="password-section">
                    <h3><i class="fas fa-lock"></i> تغيير كلمة المرور</h3>
                    <p style="color: var(--gray); margin-bottom: 20px; font-size: 0.95rem;">
                        اترك الحقول التالية فارغة إذا كنت لا تريد تغيير كلمة المرور
                    </p>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="currentPassword">كلمة المرور الحالية</label>
                            <input type="password" id="currentPassword" name="current_password">
                        </div>
                        
                        <div class="form-group">
                            <label for="newPassword">كلمة المرور الجديدة</label>
                            <input type="password" id="newPassword" name="new_password" 
                                   placeholder="6 أحرف على الأقل">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirmPassword">تأكيد كلمة المرور الجديدة</label>
                        <input type="password" id="confirmPassword" name="confirm_password">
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
                
                <!-- <div class="footer-column">
                    <h3>اتصل بنا</h3>
                    <ul>
                        <li><a href="mailto:info@babyhub.com"><i class="fas fa-envelope"></i> info@babyhub.com</a></li>
                        <li><a href="tel:+966123456789"><i class="fas fa-phone"></i> +966 12 345 6789</a></li>
                        <li><a href="#"><i class="fas fa-map-marker-alt"></i> الرياض، السعودية</a></li>
                    </ul>
                </div> -->
            </div>
            
            <div class="copyright">
                <p>© 2025 منصة بيبي هب. جميع الحقوق محفوظة.</p>
            </div>
        </div>
    </footer>

    <script>
        // التحقق من تطابق كلمة المرور
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('كلمة المرور الجديدة وتأكيدها غير متطابقين');
                return false;
            }
            
            if (newPassword && newPassword.length < 6) {
                e.preventDefault();
                alert('كلمة المرور يجب أن تكون 6 أحرف على الأقل');
                return false;
            }
        });

        // عرض معاينة الصورة قبل الرفع
        document.getElementById('avatarInput').addEventListener('change', function(e) {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const avatar = document.querySelector('.profile-avatar');
                    avatar.innerHTML = `<img src="${e.target.result}" alt="صورة الملف الشخصي">`;
                }
                reader.readAsDataURL(this.files[0]);
            }
        });

        // تأكيد قبل مغادرة الصفحة إذا كانت هناك تغييرات غير محفوظة
        let formChanged = false;
        const form = document.getElementById('profileForm');
        const inputs = form.querySelectorAll('input, select');
        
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
    </script>
</body>
</html>