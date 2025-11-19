<?php
// register.php
session_start();
require_once 'config.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $city = trim($_POST['city']);
    $neighborhood = trim($_POST['neighborhood']);

    // التحقق من صحة البيانات
    if (empty($first_name)) {
        $errors[] = 'الاسم الأول مطلوب';
    }

    if (empty($last_name)) {
        $errors[] = 'الاسم الأخير مطلوب';
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'البريد الإلكتروني غير صحيح';
    }

    if (empty($phone)) {
        $errors[] = 'رقم الهاتف مطلوب';
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = 'رقم الهاتف يجب أن يكون 10 أرقام';
    }

    if (strlen($password) < 6) {
        $errors[] = 'كلمة المرور يجب أن تكون على الأقل 6 أحرف';
    }

    if ($password !== $confirm_password) {
        $errors[] = 'كلمتا المرور غير متطابقتين';
    }

    // التحقق إذا كان البريد الإلكتروني مستخدم مسبقاً
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->rowCount() > 0) {
                $errors[] = 'البريد الإلكتروني مستخدم مسبقاً';
            }
        } catch (PDOException $e) {
            $errors[] = 'حدث خطأ في النظام: ' . $e->getMessage();
        }
    }

    // إذا لم توجد أخطاء، قم بإدخال المستخدم في قاعدة البيانات
    if (empty($errors)) {
        try {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $verification_code = rand(100000, 999999); // كود تحقق عشوائي

            $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, phone, password_hash, city, neighborhood, verification_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$first_name, $last_name, $email, $phone, $password_hash, $city, $neighborhood, $verification_code]);

            $success = 'تم إنشاء الحساب بنجاح! يمكنك الآن تسجيل الدخول.';
            
            // هنا يمكنك إرسال كود التحقق عبر البريد الإلكتروني
            // mail($email, 'كود التحقق', "كود التحقق الخاص بك هو: $verification_code");
            
        } catch (PDOException $e) {
            $errors[] = 'حدث خطأ في إنشاء الحساب: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء حساب - بيبي هب</title>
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
            max-width: 1200px;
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
        
        input[type="text"],
        input[type="email"],
        input[type="password"],
        input[type="tel"],
        select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        input:focus, select:focus {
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
        
        .login-link {
            text-align: center;
            margin-top: 20px;
            color: var(--gray);
        }
        
        .login-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }
        
        .login-link a:hover {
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
        
        .phone-hint {
            font-size: 12px;
            color: var(--gray);
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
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
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2> <i class="fas fa-user-circle login-icon"></i> إنشاء حساب جديد</h2>
            <p>انضم إلى مجتمع بيبي هب وابدأ رحلتك في بيع وشراء مستلزمات الأطفال</p>
        </div>
        
        <div class="form-container">
            <?php if ($success): ?>
                <div class="success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" id="registerForm">
                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">الاسم الأول</label>
                        <input type="text" id="first_name" name="first_name" required 
                               value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>"
                               class="<?php echo in_array('الاسم الأول مطلوب', $errors) ? 'input-error' : ''; ?>">
                        <?php if (in_array('الاسم الأول مطلوب', $errors)): ?>
                            <div class="error-message">
                                <i class="fas fa-exclamation-circle"></i> الاسم الأول مطلوب
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name">الاسم الأخير</label>
                        <input type="text" id="last_name" name="last_name" required 
                               value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>"
                               class="<?php echo in_array('الاسم الأخير مطلوب', $errors) ? 'input-error' : ''; ?>">
                        <?php if (in_array('الاسم الأخير مطلوب', $errors)): ?>
                            <div class="error-message">
                                <i class="fas fa-exclamation-circle"></i> الاسم الأخير مطلوب
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="email">البريد الإلكتروني</label>
                        <input type="email" id="email" name="email" required 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                               class="<?php echo (in_array('البريد الإلكتروني غير صحيح', $errors) || in_array('البريد الإلكتروني مستخدم مسبقاً', $errors)) ? 'input-error' : ''; ?>">
                        <?php if (in_array('البريد الإلكتروني غير صحيح', $errors)): ?>
                            <div class="error-message">
                                <i class="fas fa-exclamation-circle"></i> البريد الإلكتروني غير صحيح
                            </div>
                        <?php elseif (in_array('البريد الإلكتروني مستخدم مسبقاً', $errors)): ?>
                            <div class="error-message">
                                <i class="fas fa-exclamation-circle"></i> البريد الإلكتروني مستخدم مسبقاً
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">رقم الهاتف</label>
                        <input type="tel" id="phone" name="phone" required 
                               value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                               maxlength="10"
                               pattern="[0-9]{10}"
                               class="<?php echo (in_array('رقم الهاتف مطلوب', $errors) || in_array('رقم الهاتف يجب أن يكون 10 أرقام', $errors)) ? 'input-error' : ''; ?>"
                               placeholder="مثال: 0501234567">
                        <div class="phone-hint">
                            <i class="fas fa-info-circle"></i>
                            <span>يجب أن يكون رقم الهاتف 10 أرقام</span>
                        </div>
                        <?php if (in_array('رقم الهاتف مطلوب', $errors)): ?>
                            <div class="error-message">
                                <i class="fas fa-exclamation-circle"></i> رقم الهاتف مطلوب
                            </div>
                        <?php elseif (in_array('رقم الهاتف يجب أن يكون 10 أرقام', $errors)): ?>
                            <div class="error-message">
                                <i class="fas fa-exclamation-circle"></i> رقم الهاتف يجب أن يكون 10 أرقام
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group password-toggle">
                        <label for="password">كلمة المرور</label>
                        <input type="password" id="password" name="password" required 
                               class="<?php echo in_array('كلمة المرور يجب أن تكون على الأقل 6 أحرف', $errors) ? 'input-error' : ''; ?>">
                        <i class="fas fa-eye" id="togglePassword"></i>
                        <?php if (in_array('كلمة المرور يجب أن تكون على الأقل 6 أحرف', $errors)): ?>
                            <div class="error-message">
                                <i class="fas fa-exclamation-circle"></i> كلمة المرور يجب أن تكون على الأقل 6 أحرف
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group password-toggle">
                        <label for="confirm_password">تأكيد كلمة المرور</label>
                        <input type="password" id="confirm_password" name="confirm_password" required 
                               class="<?php echo in_array('كلمتا المرور غير متطابقتين', $errors) ? 'input-error' : ''; ?>">
                        <i class="fas fa-eye" id="toggleConfirmPassword"></i>
                        <?php if (in_array('كلمتا المرور غير متطابقتين', $errors)): ?>
                            <div class="error-message">
                                <i class="fas fa-exclamation-circle"></i> كلمتا المرور غير متطابقتين
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="city">المدينة</label>
                        <select id="city" name="city" required>
                            <option value="الرياض" <?php echo (isset($_POST['city']) && $_POST['city'] == 'الرياض') ? 'selected' : ''; ?>>الرياض</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="neighborhood">الحي</label>
                        <input type="text" id="neighborhood" name="neighborhood" value="<?php echo isset($_POST['neighborhood']) ? htmlspecialchars($_POST['neighborhood']) : ''; ?>">
                    </div>
                </div>
                
                <!-- عرض الأخطاء العامة -->
                <?php 
                $general_errors = array_diff($errors, [
                    'الاسم الأول مطلوب',
                    'الاسم الأخير مطلوب',
                    'البريد الإلكتروني غير صحيح',
                    'البريد الإلكتروني مستخدم مسبقاً',
                    'رقم الهاتف مطلوب',
                    'رقم الهاتف يجب أن يكون 10 أرقام',
                    'كلمة المرور يجب أن تكون على الأقل 6 أحرف',
                    'كلمتا المرور غير متطابقتين'
                ]);
                ?>
                
                <?php if (!empty($general_errors)): ?>
                    <?php foreach ($general_errors as $error): ?>
                        <div class="error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <div class="form-group-full">
                    <button type="submit" class="btn btn-primary">إنشاء حساب <i class="fas fa-user-plus"></i></button>
                </div>
            </form>
            
            <div class="login-link">
                لديك حساب بالفعل؟ <a href="login.php">تسجيل الدخول</a>
            </div>
        </div>
    </div>

    <script>
        // إظهار وإخفاء كلمة المرور
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#password');
        
        const toggleConfirmPassword = document.querySelector('#toggleConfirmPassword');
        const confirmPassword = document.querySelector('#confirm_password');
        
        togglePassword.addEventListener('click', function () {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
        
        toggleConfirmPassword.addEventListener('click', function () {
            const type = confirmPassword.getAttribute('type') === 'password' ? 'text' : 'password';
            confirmPassword.setAttribute('type', type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });

        // إزالة تنسيق الخطأ عند الكتابة
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('registerForm');
            const inputs = form.querySelectorAll('input, select');

            inputs.forEach(input => {
                input.addEventListener('input', function() {
                    if (this.classList.contains('input-error')) {
                        this.classList.remove('input-error');
                        const errorMessage = this.parentNode.querySelector('.error-message');
                        if (errorMessage) {
                            errorMessage.style.display = 'none';
                        }
                    }
                });
            });

            // التحقق من رقم الهاتف أثناء الكتابة
            const phoneInput = document.getElementById('phone');
            phoneInput.addEventListener('input', function() {
                // إزالة أي أحرف غير رقمية
                this.value = this.value.replace(/[^0-9]/g, '');
                
                // تقييد الطول إلى 10 أرقام
                if (this.value.length > 10) {
                    this.value = this.value.slice(0, 10);
                }
                
                // إظهار تحذير إذا كان الرقم غير صحيح
                const phoneHint = this.parentNode.querySelector('.phone-hint');
                if (this.value.length > 0 && this.value.length !== 10) {
                    phoneHint.style.color = 'var(--secondary)';
                    phoneHint.innerHTML = '<i class="fas fa-exclamation-circle"></i> يجب إدخال 10 أرقام';
                } else {
                    phoneHint.style.color = 'var(--gray)';
                    phoneHint.innerHTML = '<i class="fas fa-info-circle"></i> يجب أن يكون رقم الهاتف 10 أرقام';
                }
            });

            // التحقق من رقم الهاتف قبل الإرسال
            form.addEventListener('submit', function(e) {
                const phoneValue = phoneInput.value.trim();
                if (phoneValue.length !== 10) {
                    e.preventDefault();
                    phoneInput.classList.add('input-error');
                    const errorDiv = document.createElement('div');
                    errorDiv.className = 'error-message';
                    errorDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> رقم الهاتف يجب أن يكون 10 أرقام';
                    
                    // إزالة أي رسالة خطأ سابقة
                    const existingError = phoneInput.parentNode.querySelector('.error-message');
                    if (existingError) {
                        existingError.remove();
                    }
                    
                    phoneInput.parentNode.appendChild(errorDiv);
                    phoneInput.focus();
                }
            });
        });
    </script>
</body>
</html>