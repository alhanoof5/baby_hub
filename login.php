<?php
// login.php
session_start();
require_once 'config.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // التحقق من صحة البيانات
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'البريد الإلكتروني غير صحيح';
    }

    if (empty($password)) {
        $errors[] = 'كلمة المرور مطلوبة';
    }

    // إذا لم توجد أخطاء، قم بالتحقق من بيانات المستخدم
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                // تخزين بيانات المستخدم في الجلسة
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                $_SESSION['user_email'] = $user['email'];
                
                // توجيه المستخدم إلى الصفحة الرئيسية
                header('Location: index.php');
                exit();
            } else {
                $errors[] = 'البريد الإلكتروني أو كلمة المرور غير صحيحة';
            }
        } catch (PDOException $e) {
            $errors[] = 'حدث خطأ في النظام: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - بيبي هب</title>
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
            --light: #F7F7F7;
            --white: #FFFFFF;
            --gray: #8A8A8A;
            --success: #4CAF50;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Cairo', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #4ECDC4 0%, #FF6B6B 50%, #FFE66D 100%);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            color: #333;
            line-height: 1.6;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        
        @keyframes gradientShift {
            0% {
                background-position: 0% 50%;
            }
            50% {
                background-position: 100% 50%;
            }
            100% {
                background-position: 0% 50%;
            }
        }
        
        .container {
            width: 100%;
            max-width: 800px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin-top: 20px;
            margin-bottom: 10px;
        }
        
        .header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            padding: 10px 20px;
            text-align: center;
            color: white;
        }
        
        .header h2 {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .header p {
            opacity: 0.9;
        }
        
        .form-container {
            padding: 30px;
        }
        
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 10px;
        }
        
        .form-group {
            flex: 1;
            margin-bottom: 0;
        }
        
        .form-group-full {
            width: 100%;
            margin-bottom: 10px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: var(--dark);
        }
        
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        input:focus {
            border-color: var(--primary);
            outline: none;
        }
        
        /* تنسيق لحقل الإدخال الخاطئ */
        .input-error {
            border-color: var(--secondary) !important;
            background-color: #fff5f5;
        }
        
        .error-message {
            color: var(--secondary);
            font-size: 14px;
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .error-message i {
            font-size: 12px;
        }
        
        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
            font-weight: bold;
            border: none;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
            box-shadow: 0 4px 15px rgba(78, 205, 196, 0.3);
        }
        
        .btn-primary:hover {
            background-color: #3bbab3;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(78, 205, 196, 0.4);
        }
        
        .error {
            color: #FF6B6B;
            margin-bottom: 15px;
            padding: 12px;
            background-color: #ffe6e6;
            border-radius: 8px;
            border-right: 4px solid #FF6B6B;
        }
        
        .success {
            color: #4CAF50;
            margin-bottom: 15px;
            padding: 12px;
            background-color: #e6ffe6;
            border-radius: 8px;
            border-right: 4px solid #4CAF50;
        }
        
        .register-link {
            text-align: center;
            margin-top: 20px;
            color: var(--gray);
        }
        
        .register-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }
        
        .register-link a:hover {
            text-decoration: underline;
        }
        
        .password-toggle {
            position: relative;
        }
        
        .password-toggle i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--gray);
        }
        
        .form-actions {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-top: 20px;
        }
        
        .btn-container {
            flex: 2;
        }
        
        .register-link-container {
            flex: 1;
            text-align: center;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 8px;
        }
        
        .forgot-password {
            text-align: center;
            margin-top: 15px;
        }
        
        .forgot-password a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }
        
        .forgot-password a:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 768px) {
            .container {
                max-width: 100%;
            }
            
            .form-container {
                padding: 20px;
            }
            
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .form-group {
                margin-bottom: 20px;
            }
            
            .form-actions {
                flex-direction: column;
                gap: 10px;
            }
            
            .btn-container, .register-link-container {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2> <i class="fas fa-user-circle login-icon"></i> تسجيل الدخول</h2>
            <p>مرحباً بعودتك إلى مجتمع بيبي هب</p>
        </div>
        
        <div class="form-container">
            <form method="POST" action="" id="loginForm">
                <div class="form-row">
                    <div class="form-group">
                        <label for="email">البريد الإلكتروني</label>
                        <input type="email" id="email" name="email" required 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                               class="<?php echo (in_array('البريد الإلكتروني غير صحيح', $errors) || in_array('البريد الإلكتروني أو كلمة المرور غير صحيحة', $errors)) ? 'input-error' : ''; ?>">
                        
                        <?php if (in_array('البريد الإلكتروني غير صحيح', $errors)): ?>
                            <div class="error-message">
                                <i class="fas fa-exclamation-circle"></i> البريد الإلكتروني غير صحيح
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group password-toggle">
                        <label for="password">كلمة المرور</label>
                        <input type="password" id="password" name="password" required 
                               class="<?php echo (in_array('كلمة المرور مطلوبة', $errors) || in_array('البريد الإلكتروني أو كلمة المرور غير صحيحة', $errors)) ? 'input-error' : ''; ?>">
                        <i class="fas fa-eye" id="togglePassword"></i>
                        
                        <?php if (in_array('كلمة المرور مطلوبة', $errors)): ?>
                            <div class="error-message">
                                <i class="fas fa-exclamation-circle"></i> كلمة المرور مطلوبة
                            </div>
                        <?php endif; ?>
                        
                        <?php if (in_array('البريد الإلكتروني أو كلمة المرور غير صحيحة', $errors) && !in_array('البريد الإلكتروني غير صحيح', $errors) && !in_array('كلمة المرور مطلوبة', $errors)): ?>
                            <div class="error-message">
                                <i class="fas fa-exclamation-circle"></i> البريد الإلكتروني أو كلمة المرور غير صحيحة
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- عرض الأخطاء العامة -->
                <?php 
                $general_errors = array_diff($errors, [
                    'البريد الإلكتروني غير صحيح',
                    'كلمة المرور مطلوبة',
                    'البريد الإلكتروني أو كلمة المرور غير صحيحة'
                ]);
                ?>
                
                <?php if (!empty($general_errors)): ?>
                    <?php foreach ($general_errors as $error): ?>
                        <div class="error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <!-- التعديل الجديد: زر تسجيل الدخول ورابط إنشاء الحساب في نفس الصف -->
                <div class="form-actions">
                    <div class="btn-container">
                        <button type="submit" class="btn btn-primary">تسجيل الدخول <i class="fas fa-sign-in-alt"></i></button>
                    </div>
                    <div class="register-link-container">
                        <div class="register-link">
                            ليس لديك حساب؟ <a href="register.php">إنشاء حساب جديد</a>
                        </div>
                    </div>
                </div>
            </form>

            <div class="forgot-password">
                <a href="reset_password.php">
                    <i class="fas fa-key"></i> نسيت كلمة المرور؟
                </a>
            </div>
        </div>
    </div>

    <script>
        // إظهار وإخفاء كلمة المرور
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#password');
        
        togglePassword.addEventListener('click', function () {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });

        // إضافة التحقق من الصحة في الوقت الحقيقي
        document.addEventListener('DOMContentLoaded', function() {
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            const form = document.getElementById('loginForm');

            // إزالة تنسيق الخطأ عند الكتابة
            emailInput.addEventListener('input', function() {
                if (this.classList.contains('input-error')) {
                    this.classList.remove('input-error');
                    const errorMessage = this.parentNode.querySelector('.error-message');
                    if (errorMessage) {
                        errorMessage.style.display = 'none';
                    }
                }
            });

            passwordInput.addEventListener('input', function() {
                if (this.classList.contains('input-error')) {
                    this.classList.remove('input-error');
                    const errorMessage = this.parentNode.querySelector('.error-message');
                    if (errorMessage) {
                        errorMessage.style.display = 'none';
                    }
                }
            });

            // التحقق من الصحة قبل الإرسال (اختياري)
            form.addEventListener('submit', function(e) {
                let isValid = true;
                
                // التحقق من البريد الإلكتروني
                if (!emailInput.value || !isValidEmail(emailInput.value)) {
                    emailInput.classList.add('input-error');
                    isValid = false;
                }
                
                // التحقق من كلمة المرور
                if (!passwordInput.value) {
                    passwordInput.classList.add('input-error');
                    isValid = false;
                }
                
                if (!isValid) {
                    e.preventDefault();
                }
            });

            // دالة للتحقق من صحة البريد الإلكتروني
            function isValidEmail(email) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return emailRegex.test(email);
            }
        });
    </script>
</body>
</html>