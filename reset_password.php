<?php
session_start();
require_once 'config.php';
require_once 'vendor/autoload.php'; // استخدم autoload بدلاً من التضمين المباشر

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$errors = [];
$success = '';
$step = isset($_GET['step']) ? intval($_GET['step']) : 1;

// الخطوة 1: طلب إعادة تعيين كلمة المرور
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 1) {
    $email = trim($_POST['email']);
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'البريد الإلكتروني غير صحيح';
    } else {
        try {
            // التحقق من وجود المستخدم
            $stmt = $pdo->prepare("SELECT id, first_name FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // إنشاء رمز تحقق
                $verification_code = rand(100000, 999999);
                $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // حفظ الرمز في قاعدة البيانات
                $stmt = $pdo->prepare("INSERT INTO password_resets (user_id, email, token, expires_at) VALUES (?, ?, ?, ?)");
                $stmt->execute([$user['id'], $email, $verification_code, $expires_at]);
                
                // إرسال البريد الإلكتروني باستخدام PHPMailer
                if (sendResetEmail($email, $user['first_name'], $verification_code)) {
                    $_SESSION['reset_email'] = $email;
                    $_SESSION['reset_code'] = $verification_code;
                    header('Location: reset_password.php?step=2');
                    exit();
                } else {
                    $errors[] = 'حدث خطأ في إرسال البريد الإلكتروني';
                }
            } else {
                $errors[] = 'لا يوجد حساب مرتبط بهذا البريد الإلكتروني';
            }
        } catch (PDOException $e) {
            $errors[] = 'حدث خطأ في النظام: ' . $e->getMessage();
        }
    }
}

// الخطوة 2: التحقق من الرمز
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 2) {
    // جمع الأرقام من الحقول المنفصلة
    $code_parts = $_POST['verification_code'] ?? [];
    $entered_code = implode('', $code_parts);
    $email = $_SESSION['reset_email'] ?? '';
    
    if (empty($entered_code) || strlen($entered_code) !== 6) {
        $errors[] = 'الرجاء إدخال رمز التحقق المكون من 6 أرقام';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE email = ? AND token = ? AND used = 0 ORDER BY created_at DESC LIMIT 1");
            $stmt->execute([$email, $entered_code]);
            $reset_request = $stmt->fetch();
            
            if ($reset_request) {
                $_SESSION['reset_verified'] = true;
                header('Location: reset_password.php?step=3');
                exit();
            } else {
                $errors[] = 'رمز التحقق غير صحيح أو منتهي الصلاحية';
            }
        } catch (PDOException $e) {
            $errors[] = 'حدث خطأ في النظام: ' . $e->getMessage();
        }
    }
}

// الخطوة 3: تعيين كلمة المرور الجديدة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 3) {
    if (!isset($_SESSION['reset_verified']) || !$_SESSION['reset_verified']) {
        header('Location: reset_password.php?step=1');
        exit();
    }
    
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    $email = $_SESSION['reset_email'] ?? '';
    
    if (strlen($new_password) < 6) {
        $errors[] = 'كلمة المرور يجب أن تكون على الأقل 6 أحرف';
    }
    
    if ($new_password !== $confirm_password) {
        $errors[] = 'كلمتا المرور غير متطابقتين';
    }
    
    if (empty($errors)) {
        try {
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            
            // تحديث كلمة المرور
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
            $stmt->execute([$password_hash, $email]);
            
            // تعيين طلب إعادة التعيين كمستخدم
            $stmt = $pdo->prepare("UPDATE password_resets SET used = 1 WHERE email = ?");
            $stmt->execute([$email]);
            
            // تنظيف الجلسة
            unset($_SESSION['reset_email']);
            unset($_SESSION['reset_code']);
            unset($_SESSION['reset_verified']);
            
            $success = 'تم تعيين كلمة المرور الجديدة بنجاح! يمكنك الآن تسجيل الدخول.';
            
        } catch (PDOException $e) {
            $errors[] = 'حدث خطأ في تحديث كلمة المرور: ' . $e->getMessage();
        }
    }
}

// دالة إرسال البريد الإلكتروني باستخدام PHPMailer
function sendResetEmail($email, $name, $code) {
    $mail = new PHPMailer(true);
    
    try {
        // إعدادات الخادم
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'yousef1.1997.yousef@gmail.com';
        $mail->Password = 'cjgd rgyq vfft kfez';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->CharSet = 'UTF-8';
        
        // إعدادات المرسل والمستلم
        $mail->setFrom('yousef1.1997.yousef@gmail.com', 'بيبي هب');
        $mail->addAddress($email, $name);
        $mail->addReplyTo('yousef1.1997.yousef@gmail.com', 'دعم بيبي هب');
        
        // محتوى البريد
        $mail->isHTML(true);
        $mail->Subject = 'إعادة تعيين كلمة المرور - بيبي هب';
        $mail->Body = createEmailTemplate($name, $code);
        
        // نص بديل للمستلمين الذين لا يدعمون HTML
        $mail->AltBody = "مرحباً {$name}،\n\nلقد طلبت إعادة تعيين كلمة المرور لحسابك في منصة بيبي هب.\n\nاستخدم الرمز التالي لإكمال عملية إعادة التعيين:\n{$code}\n\nهذا الرمز صالح لمدة ساعة واحدة فقط.\n\nإذا لم تطلب إعادة تعيين كلمة المرور، يمكنك تجاهل هذا البريد.\n\nمع تحيات فريق بيبي هب";
        
        // إرسال البريد
        if ($mail->send()) {
            error_log("Reset email sent successfully to: $email");
            return true;
        } else {
            error_log("PHPMailer Error: Failed to send email to $email");
            return false;
        }
        
    } catch (Exception $e) {
        // تسجيل الخطأ
        error_log("PHPMailer Exception: {$mail->ErrorInfo}");
        return false;
    }
}

// دالة إنشاء قالب البريد الإلكتروني
function createEmailTemplate($name, $code) {
    return "
    <!DOCTYPE html>
    <html dir='rtl' lang='ar'>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { 
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                direction: rtl;
                text-align: right;
                background: #f7f7f7;
                margin: 0;
                padding: 20px;
                line-height: 1.6;
            }
            .container {
                max-width: 600px;
                margin: 0 auto;
                background: white;
                border-radius: 15px;
                overflow: hidden;
                box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            }
            .header {
                background: linear-gradient(135deg, #4ECDC4 0%, #FF6B6B 100%);
                color: white;
                padding: 30px 20px;
                text-align: center;
            }
            .header h1 {
                margin: 0;
                font-size: 24px;
            }
            .content {
                padding: 30px;
            }
            .code {
                background: #f0f9f8;
                border: 2px dashed #4ECDC4;
                border-radius: 10px;
                padding: 20px;
                text-align: center;
                margin: 20px 0;
                font-size: 32px;
                font-weight: bold;
                color: #1A535C;
                font-family: 'Courier New', monospace;
            }
            .footer {
                text-align: center;
                padding: 20px;
                background: #f7f7f7;
                color: #666;
                font-size: 14px;
                border-top: 1px solid #eee;
            }
            .note {
                background: #fff8e6;
                border-right: 4px solid #FFB800;
                padding: 15px;
                border-radius: 5px;
                margin: 20px 0;
            }
            .support {
                margin-top: 30px;
                padding-top: 20px;
                border-top: 1px solid #eee;
                color: #666;
            }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>بيبي هب</h1>
                <p>إعادة تعيين كلمة المرور</p>
            </div>
            <div class='content'>
                <h2>مرحباً {$name},</h2>
                <p>لقد طلبت إعادة تعيين كلمة المرور لحسابك في منصة بيبي هب.</p>
                <p>استخدم الرمز التالي لإكمال عملية إعادة التعيين:</p>
                
                <div class='code'>{$code}</div>
                
                <div class='note'>
                    <strong>ملاحظة:</strong> هذا الرمز صالح لمدة ساعة واحدة فقط.
                </div>
                
                <p>إذا لم تطلب إعادة تعيين كلمة المرور، يمكنك تجاهل هذا البريد بأمان.</p>
                
                <div class='support'>
                    <p>إذا كنت بحاجة إلى مساعدة، لا تتردد في التواصل مع فريق الدعم لدينا.</p>
                </div>
            </div>
            <div class='footer'>
                <p>مع تحيات فريق بيبي هب</p>
                <p>© " . date('Y') . " بيبي هب. جميع الحقوق محفوظة.</p>
            </div>
        </div>
    </body>
    </html>
    ";
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعادة تعيين كلمة المرور - بيبي هب</title>
    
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
            background-color: var(--light);
            color: #333;
            line-height: 1.6;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        
        .reset-container {
            width: 100%;
            max-width: 500px;
            background: var(--white);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .reset-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            padding: 30px 20px;
            text-align: center;
            color: white;
        }
        
        .reset-header h2 {
            font-size: 1.8rem;
            margin-bottom: 10px;
        }
        
        .reset-header p {
            opacity: 0.9;
        }
        
        .reset-content {
            padding: 30px;
        }
        
        /* خطوات التقدم */
        .reset-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            position: relative;
        }
        
        .reset-steps:before {
            content: '';
            position: absolute;
            top: 20px;
            right: 0;
            left: 0;
            height: 2px;
            background: #eee;
            z-index: 1;
        }
        
        .step {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #eee;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: var(--gray);
            position: relative;
            z-index: 2;
            transition: all 0.3s;
        }
        
        .step.active {
            background: var(--primary);
            color: white;
        }
        
        .step.completed {
            background: var(--success);
            color: white;
        }
        
        .step-label {
            position: absolute;
            top: 45px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 0.8rem;
            white-space: nowrap;
            color: var(--gray);
        }
        
        .step.active .step-label {
            color: var(--primary);
            font-weight: 600;
        }
        
        .step.completed .step-label {
            color: var(--success);
        }
        
        /* النماذج */
        .reset-form {
            display: none;
        }
        
        .reset-form.active {
            display: block;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
        }
        
        input[type="email"],
        input[type="password"],
        input[type="text"] {
            width: 100%;
            padding: 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        input:focus {
            border-color: var(--primary);
            outline: none;
        }
        
        .btn {
            padding: 14px 20px;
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
        
        .btn-outline {
            border: 2px solid var(--primary);
            color: var(--primary);
            background: transparent;
            margin-top: 10px;
        }
        
        .btn-outline:hover {
            background-color: var(--primary);
            color: white;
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
        
        /* إدخال رمز التحقق */
        .verification-inputs {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        
        .verification-inputs input {
            width: 50px;
            height: 50px;
            text-align: center;
            font-size: 1.5rem;
            border: 2px solid #ddd;
            border-radius: 8px;
            transition: border-color 0.3s;
        }
        
        .verification-inputs input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 5px rgba(78, 205, 196, 0.3);
        }
        
        .resend-code {
            text-align: center;
            margin-top: 20px;
        }
        
        .resend-code a {
            color: var(--primary);
            text-decoration: none;
            cursor: pointer;
            font-weight: 600;
        }
        
        .resend-code a:hover {
            text-decoration: underline;
        }
        
        /* قوة كلمة المرور */
        .password-strength {
            height: 5px;
            background: #eee;
            border-radius: 3px;
            margin-top: 5px;
            margin-bottom: 15px;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0%;
            transition: width 0.3s;
        }
        
        .password-strength-weak .password-strength-bar {
            background: #FF6B6B;
            width: 33%;
        }
        
        .password-strength-medium .password-strength-bar {
            background: #FFB800;
            width: 66%;
        }
        
        .password-strength-strong .password-strength-bar {
            background: var(--success);
            width: 100%;
        }
        
        .password-requirements {
            font-size: 0.85rem;
            color: var(--gray);
            margin-bottom: 15px;
        }
        
        .requirement {
            display: flex;
            align-items: center;
            margin-bottom: 5px;
        }
        
        .requirement i {
            margin-left: 5px;
            width: 16px;
        }
        
        .requirement.met {
            color: var(--success);
        }
        
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }
        
        .back-link a:hover {
            text-decoration: underline;
        }
        
        .countdown {
            font-size: 0.9rem;
            color: var(--gray);
            margin-top: 10px;
        }
        
        @media (max-width: 768px) {
            .reset-container {
                max-width: 100%;
            }
            
            .reset-content {
                padding: 20px;
            }
            
            .verification-inputs input {
                width: 40px;
                height: 40px;
                font-size: 1.2rem;
            }
            
            .reset-steps {
                margin-bottom: 20px;
            }
            
            .step-label {
                font-size: 0.7rem;
            }
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="reset-header">
            <h2><i class="fas fa-lock"></i> إعادة تعيين كلمة المرور</h2>
            <p>استعد الوصول إلى حسابك في بيبي هب</p>
        </div>
        
        <div class="reset-content">
            <!-- خطوات التقدم -->
            <div class="reset-steps">
                <div class="step <?php echo $step >= 1 ? 'completed' : ($step == 1 ? 'active' : ''); ?>" id="step1">
                    <span>1</span>
                    <span class="step-label">البريد الإلكتروني</span>
                </div>
                <div class="step <?php echo $step >= 2 ? 'completed' : ($step == 2 ? 'active' : ''); ?>" id="step2">
                    <span>2</span>
                    <span class="step-label">التحقق</span>
                </div>
                <div class="step <?php echo $step >= 3 ? 'completed' : ($step == 3 ? 'active' : ''); ?>" id="step3">
                    <span>3</span>
                    <span class="step-label">كلمة مرور جديدة</span>
                </div>
            </div>
            
            <?php if (!empty($errors)): ?>
                <?php foreach ($errors as $error): ?>
                    <div class="error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
                <div class="back-link">
                    <a href="login.php"><i class="fas fa-sign-in-alt"></i> العودة إلى تسجيل الدخول</a>
                </div>
            <?php endif; ?>
            
            <!-- الخطوة 1: إدخال البريد الإلكتروني -->
            <form method="POST" class="reset-form <?php echo $step == 1 && !$success ? 'active' : ''; ?>" id="formStep1">
                <div class="form-group">
                    <label for="email">البريد الإلكتروني</label>
                    <input type="email" id="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    <p style="font-size: 0.9rem; color: var(--gray); margin-top: 5px;">أدخل البريد الإلكتروني المرتبط بحسابك</p>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-paper-plane"></i> إرسال رمز التحقق
                </button>
                
                <div class="back-link">
                    <a href="login.php"><i class="fas fa-arrow-right"></i> العودة إلى تسجيل الدخول</a>
                </div>
            </form>
            
            <!-- الخطوة 2: التحقق من الرمز -->
            <form method="POST" class="reset-form <?php echo $step == 2 ? 'active' : ''; ?>" id="formStep2">
                <div class="form-group">
                    <label>أدخل رمز التحقق</label>
                    <p style="font-size: 0.9rem; color: var(--gray); margin-bottom: 15px;">
                        تم إرسال رمز مكون من 6 أرقام إلى بريدك الإلكتروني
                        <?php if (isset($_SESSION['reset_email'])): ?>
                            <br><strong><?php echo $_SESSION['reset_email']; ?></strong>
                        <?php endif; ?>
                    </p>
                    
                    <div class="verification-inputs">
                        <input type="text" name="verification_code[]" maxlength="1" oninput="moveToNext(this, 1)" required pattern="[0-9]">
                        <input type="text" name="verification_code[]" maxlength="1" oninput="moveToNext(this, 2)" required pattern="[0-9]">
                        <input type="text" name="verification_code[]" maxlength="1" oninput="moveToNext(this, 3)" required pattern="[0-9]">
                        <input type="text" name="verification_code[]" maxlength="1" oninput="moveToNext(this, 4)" required pattern="[0-9]">
                        <input type="text" name="verification_code[]" maxlength="1" oninput="moveToNext(this, 5)" required pattern="[0-9]">
                        <input type="text" name="verification_code[]" maxlength="1" oninput="moveToNext(this, 6)" required pattern="[0-9]">
                    </div>
                    
                    <div class="resend-code">
                        <p>لم تستلم الرمز؟ <a href="#" onclick="resendCode()">إعادة إرسال</a></p>
                        <p id="countdown" class="countdown" style="display: none;">
                            يمكنك إعادة الإرسال خلال <span id="timer">60</span> ثانية
                        </p>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-check-circle"></i> تحقق من الرمز
                </button>
                
                <div class="back-link">
                    <a href="reset_password.php?step=1"><i class="fas fa-envelope"></i> استخدام بريد إلكتروني مختلف</a>
                </div>
            </form>
            
            <!-- الخطوة 3: كلمة المرور الجديدة -->
            <form method="POST" class="reset-form <?php echo $step == 3 ? 'active' : ''; ?>" id="formStep3">
                <div class="form-group">
                    <label for="new_password">كلمة المرور الجديدة</label>
                    <input type="password" id="new_password" name="new_password" required onkeyup="checkPasswordStrength()" minlength="6">
                    <div class="password-strength">
                        <div class="password-strength-bar"></div>
                    </div>
                    
                    <div class="password-requirements">
                        <p>يجب أن تحتوي كلمة المرور على:</p>
                        <div class="requirement" id="reqLength">
                            <i class="fas fa-times"></i>
                            <span>6 أحرف على الأقل</span>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">تأكيد كلمة المرور الجديدة</label>
                    <input type="password" id="confirm_password" name="confirm_password" required onkeyup="checkPasswordMatch()" minlength="6">
                    <p id="passwordMatchMessage" style="font-size: 0.85rem; margin-top: 5px;"></p>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-key"></i> تعيين كلمة المرور الجديدة
                </button>
            </form>
        </div>
    </div>

    <script>
        // الانتقال بين حقول رمز التحقق
        function moveToNext(input, nextIndex) {
            // السماح فقط بالأرقام
            input.value = input.value.replace(/[^0-9]/g, '');
            
            if(input.value.length === 1) {
                if(nextIndex <= 6) {
                    const inputs = input.parentElement.querySelectorAll('input');
                    if(inputs[nextIndex]) {
                        inputs[nextIndex].focus();
                        inputs[nextIndex].select();
                    }
                }
            } else if(input.value.length === 0 && input.previousElementSibling) {
                input.previousElementSibling.focus();
            }
        }
        
        // السماح فقط بالأرقام في حقول رمز التحقق
        document.addEventListener('DOMContentLoaded', function() {
            const codeInputs = document.querySelectorAll('.verification-inputs input');
            codeInputs.forEach(input => {
                input.addEventListener('keydown', function(e) {
                    // السماح فقط بالأرقام ومفاتيح التحكم
                    if(!/[\d]|Backspace|Delete|ArrowLeft|ArrowRight|Tab/.test(e.key)) {
                        e.preventDefault();
                    }
                });
                
                input.addEventListener('paste', function(e) {
                    e.preventDefault();
                    const pasteData = e.clipboardData.getData('text').replace(/[^0-9]/g, '');
                    if(pasteData.length === 6) {
                        const inputs = this.parentElement.querySelectorAll('input');
                        inputs.forEach((input, index) => {
                            if(index < 6) input.value = pasteData[index] || '';
                        });
                        inputs[5].focus();
                    }
                });
            });
            
            // التركيز على أول حقل في رمز التحقق عند تحميل الصفحة
            const firstCodeInput = document.querySelector('.verification-inputs input');
            if (firstCodeInput) {
                setTimeout(() => firstCodeInput.focus(), 100);
            }
        });
        
        // إعادة إرسال رمز التحقق
        function resendCode() {
            // هنا يمكنك إضافة طلب AJAX لإعادة إرسال الرمز
            alert('تم إعادة إرسال رمز التحقق إلى بريدك الإلكتروني');
            
            // بدء عد تنازلي لإعادة الإرسال
            const countdown = document.getElementById('countdown');
            const timer = document.getElementById('timer');
            const resendLink = document.querySelector('.resend-code a');
            
            countdown.style.display = 'block';
            resendLink.style.pointerEvents = 'none';
            resendLink.style.opacity = '0.5';
            
            let timeLeft = 60;
            const interval = setInterval(() => {
                timeLeft--;
                timer.textContent = timeLeft;
                
                if(timeLeft <= 0) {
                    clearInterval(interval);
                    countdown.style.display = 'none';
                    resendLink.style.pointerEvents = 'auto';
                    resendLink.style.opacity = '1';
                }
            }, 1000);
        }
        
        // التحقق من قوة كلمة المرور
        function checkPasswordStrength() {
            const password = document.getElementById('new_password').value;
            const strengthBar = document.querySelector('.password-strength');
            const strengthBarInner = document.querySelector('.password-strength-bar');
            
            // إعادة تعيين الفئات
            strengthBar.classList.remove('password-strength-weak', 'password-strength-medium', 'password-strength-strong');
            
            // التحقق من متطلبات كلمة المرور
            const hasMinLength = password.length >= 6;
            
            // تحديث أيقونات المتطلبات
            document.getElementById('reqLength').classList.toggle('met', hasMinLength);
            document.getElementById('reqLength').querySelector('i').className = hasMinLength ? 'fas fa-check' : 'fas fa-times';
            
            // تحديد قوة كلمة المرور
            if (password.length === 0) {
                // لا توجد قوة
            } else if (password.length < 6) {
                strengthBar.classList.add('password-strength-weak');
            } else if (password.length < 8) {
                strengthBar.classList.add('password-strength-medium');
            } else {
                strengthBar.classList.add('password-strength-strong');
            }
        }
        
        // التحقق من تطابق كلمة المرور
        function checkPasswordMatch() {
            const password = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchMessage = document.getElementById('passwordMatchMessage');
            
            if (confirmPassword) {
                if (password === confirmPassword) {
                    matchMessage.textContent = '✓ كلمة المرور متطابقة';
                    matchMessage.style.color = 'var(--success)';
                } else {
                    matchMessage.textContent = '✗ كلمة المرور غير متطابقة';
                    matchMessage.style.color = 'var(--secondary)';
                }
            } else {
                matchMessage.textContent = '';
            }
        }
        
        // منع إرسال النموذج إذا كانت كلمة المرور غير متطابقة
        document.addEventListener('DOMContentLoaded', function() {
            const formStep3 = document.getElementById('formStep3');
            if (formStep3) {
                formStep3.addEventListener('submit', function(e) {
                    const password = document.getElementById('new_password').value;
                    const confirmPassword = document.getElementById('confirm_password').value;
                    
                    if (password !== confirmPassword) {
                        e.preventDefault();
                        alert('كلمة المرور غير متطابقة. يرجى التأكد من تطابق كلمتي المرور.');
                        document.getElementById('new_password').focus();
                    }
                });
            }
        });
    </script>
</body>
</html>