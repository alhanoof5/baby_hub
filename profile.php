<?php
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

// جلب إحصائيات المستخدم - محدث حسب متطلبات SRS
$stats_sql = "
    SELECT 
        (SELECT COUNT(*) FROM products WHERE seller_id = ?) as total_products,
        (SELECT COUNT(*) FROM sales WHERE seller_id = ? AND status = 'مكتمل') as completed_sales,
        (SELECT COUNT(*) FROM sales WHERE buyer_id = ? AND status = 'مكتمل') as completed_purchases,
        (SELECT AVG(rating) FROM reviews WHERE reviewed_user_id = ?) as avg_rating,
        (SELECT COUNT(*) FROM reviews WHERE reviewed_user_id = ?) as total_reviews
";

$stats_stmt = $pdo->prepare($stats_sql);
$stats_stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id]);
$stats = $stats_stmt->fetch();

// جلب منتجات المستخدم - محدث حسب متطلبات SRS
$products_sql = "
    SELECT 
        p.*,
        c.name as category_name,
        (SELECT COUNT(*) FROM favorites WHERE product_id = p.id) as favorite_count,
        (SELECT COUNT(*) FROM conversations WHERE product_id = p.id) as inquiry_count,
        (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = TRUE LIMIT 1) as product_image
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.seller_id = ?
    ORDER BY p.created_at DESC
    LIMIT 8
";

$products_stmt = $pdo->prepare($products_sql);
$products_stmt->execute([$user_id]);
$user_products = $products_stmt->fetchAll();

// جلب الفئات الرئيسية فقط حسب متطلبات SRS
$categories_sql = "SELECT id, name FROM categories WHERE parent_id IS NULL";
$categories_stmt = $pdo->query($categories_sql);
$categories = $categories_stmt->fetchAll();

// جلب سجل المشتريات للمستخدم مع معلومات التقييم
$purchases_sql = "
    SELECT 
        s.*,
        p.title as product_title,
        p.description as product_description,
        u.first_name as seller_first_name,
        u.last_name as seller_last_name,
        (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = TRUE LIMIT 1) as product_image,
        r.id as review_id,
        r.rating as user_rating
    FROM sales s
    JOIN products p ON s.product_id = p.id
    JOIN users u ON s.seller_id = u.id
    LEFT JOIN reviews r ON s.id = r.sale_id AND r.reviewer_id = ?
    WHERE s.buyer_id = ?
    ORDER BY s.created_at DESC
    LIMIT 5
";

$purchases_stmt = $pdo->prepare($purchases_sql);
$purchases_stmt->execute([$user_id, $user_id]);
$user_purchases = $purchases_stmt->fetchAll();

// جلب المبيعات للمستخدم (البائع)
$sales_sql = "
    SELECT 
        s.*,
        p.title as product_title,
        u.first_name as buyer_first_name,
        u.last_name as buyer_last_name,
        (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = TRUE LIMIT 1) as product_image
    FROM sales s
    JOIN products p ON s.product_id = p.id
    JOIN users u ON s.buyer_id = u.id
    WHERE s.seller_id = ?
    ORDER BY s.created_at DESC
    LIMIT 5
";

$sales_stmt = $pdo->prepare($sales_sql);
$sales_stmt->execute([$user_id]);
$user_sales = $sales_stmt->fetchAll();

// جلب المحادثات الحديثة
$conversations_sql = "
    SELECT 
        c.*,
        p.title as product_title,
        u.first_name as other_user_first_name,
        u.last_name as other_user_last_name,
        (SELECT COUNT(*) FROM messages WHERE conversation_id = c.id AND is_read = FALSE AND sender_id != ?) as unread_count
    FROM conversations c
    JOIN products p ON c.product_id = p.id
    JOIN users u ON (c.buyer_id = ? AND u.id = c.seller_id) OR (c.seller_id = ? AND u.id = c.buyer_id)
    WHERE ? IN (c.buyer_id, c.seller_id)
    ORDER BY c.last_message_at DESC
    LIMIT 5
";

$conversations_stmt = $pdo->prepare($conversations_sql);
$conversations_stmt->execute([$user_id, $user_id, $user_id, $user_id]);
$conversations = $conversations_stmt->fetchAll();

// جلب عناوين المستخدم
$addresses_sql = "SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC";
$addresses_stmt = $pdo->prepare($addresses_sql);
$addresses_stmt->execute([$user_id]);
$user_addresses = $addresses_stmt->fetchAll();

// معالجة إضافة عنوان جديد - متطلب جديد من SRS
if (isset($_POST['add_address'])) {
    $phone_number = trim($_POST['phone_number'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $street = trim($_POST['street'] ?? '');
    $is_default = isset($_POST['is_default']) ? 1 : 0;

    // التحقق من البيانات
    $errors = [];
    
    if (empty($phone_number)) {
        $errors[] = "رقم الهاتف مطلوب";
    }
    
    if (empty($district)) {
        $errors[] = "اسم الحي مطلوب";
    }
    
    if (empty($street)) {
        $errors[] = "اسم الشارع مطلوب";
    }
    
    if (empty($errors)) {
        try {
            // إذا تم تحديد العنوان كافتراضي، إلغاء التعيين من العناوين الأخرى
            if ($is_default) {
                $reset_default_sql = "UPDATE addresses SET is_default = FALSE WHERE user_id = ?";
                $reset_stmt = $pdo->prepare($reset_default_sql);
                $reset_stmt->execute([$user_id]);
            }
            
            // إضافة العنوان الجديد
            $insert_sql = "
                INSERT INTO addresses (user_id, phone_number, district, street, is_default, created_at, updated_at) 
                VALUES (?, ?, ?, ?, ?, NOW(), NOW())
            ";
            $insert_stmt = $pdo->prepare($insert_sql);
            $insert_stmt->execute([$user_id, $phone_number, $district, $street, $is_default]);
            
            $_SESSION['success'] = "تم إضافة العنوان بنجاح";
            header('Location: profile.php');
            exit;
            
        } catch (PDOException $e) {
            $error = "حدث خطأ في إضافة العنوان: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

// معالجة تعديل العنوان - متطلب جديد من SRS
if (isset($_POST['edit_address'])) {
    $address_id = intval($_POST['address_id']);
    $phone_number = trim($_POST['phone_number'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $street = trim($_POST['street'] ?? '');
    $is_default = isset($_POST['is_default']) ? 1 : 0;

    // التحقق من البيانات
    $errors = [];
    
    if (empty($phone_number)) {
        $errors[] = "رقم الهاتف مطلوب";
    }
    
    if (empty($district)) {
        $errors[] = "اسم الحي مطلوب";
    }
    
    if (empty($street)) {
        $errors[] = "اسم الشارع مطلوب";
    }
    
    if (empty($errors)) {
        try {
            // إذا تم تحديد العنوان كافتراضي، إلغاء التعيين من العناوين الأخرى
            if ($is_default) {
                $reset_default_sql = "UPDATE addresses SET is_default = FALSE WHERE user_id = ?";
                $reset_stmt = $pdo->prepare($reset_default_sql);
                $reset_stmt->execute([$user_id]);
            }
            
            // تحديث العنوان
            $update_sql = "
                UPDATE addresses 
                SET phone_number = ?, district = ?, street = ?, is_default = ?, updated_at = NOW()
                WHERE id = ? AND user_id = ?
            ";
            $update_stmt = $pdo->prepare($update_sql);
            $update_stmt->execute([$phone_number, $district, $street, $is_default, $address_id, $user_id]);
            
            $_SESSION['success'] = "تم تحديث العنوان بنجاح";
            header('Location: profile.php');
            exit;
            
        } catch (PDOException $e) {
            $error = "حدث خطأ في تحديث العنوان: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

// معالجة حذف العنوان
if (isset($_GET['delete_address'])) {
    $address_id = intval($_GET['delete_address']);
    
    // التحقق من ملكية العنوان
    $check_sql = "SELECT id FROM addresses WHERE id = ? AND user_id = ?";
    $check_stmt = $pdo->prepare($check_sql);
    $check_stmt->execute([$address_id, $user_id]);
    $address = $check_stmt->fetch();
    
    if ($address) {
        try {
            $delete_sql = "DELETE FROM addresses WHERE id = ?";
            $delete_stmt = $pdo->prepare($delete_sql);
            $delete_stmt->execute([$address_id]);
            
            $_SESSION['success'] = "تم حذف العنوان بنجاح";
            header('Location: profile.php');
            exit;
            
        } catch (PDOException $e) {
            $error = "حدث خطأ في حذف العنوان";
        }
    } else {
        $error = "العنوان غير موجود أو ليس لديك صلاحية لحذفه";
    }
}

// معالجة إضافة منتج جديد - محدث حسب متطلبات SRS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $title = trim($_POST['title'] ?? '');
    $category_id = $_POST['category_id'] ?? '';
    $price = $_POST['price'] ?? '';
    $original_price = $_POST['original_price'] ?? '';
    $condition = $_POST['condition'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $city = $_POST['city'] ?? 'الرياض';
    $neighborhood = trim($_POST['neighborhood'] ?? '');
    $is_negotiable = isset($_POST['is_negotiable']) ? 1 : 0;

    // التحقق من البيانات حسب متطلبات SRS
    $errors = [];
    
    if (empty($title) || strlen($title) < 3) {
        $errors[] = "اسم المنتج يجب أن يكون على الأقل 3 أحرف";
    }
    
    if (empty($category_id)) {
        $errors[] = "يجب اختيار فئة المنتج";
    }
    
    if (empty($price) || $price <= 0) {
        $errors[] = "السعر يجب أن يكون أكبر من الصفر";
    }
    
    if (!empty($original_price) && $original_price <= $price) {
        $errors[] = "السعر الأصلي يجب أن يكون أكبر من سعر البيع";
    }
    
    if (empty($condition)) {
        $errors[] = "يجب اختيار حالة المنتج";
    }
    
    if (empty($description) || strlen($description) < 10) {
        $errors[] = "وصف المنتج يجب أن يكون على الأقل 10 أحرف";
    }
    
    if (empty($neighborhood)) {
        $errors[] = "يجب تحديد الحي";
    }
    
    if (empty($_FILES['product_images']['name'][0])) {
        $errors[] = "يجب رفع صورة واحدة على الأقل للمنتج";
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // إضافة المنتج - باستخدام backticks حول condition
            $insert_sql = "
                INSERT INTO products (seller_id, category_id, title, description, price, original_price, `condition`, city, neighborhood, is_negotiable, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'متوفر')
            ";
            $insert_stmt = $pdo->prepare($insert_sql);
            $insert_stmt->execute([
                $user_id, 
                $category_id, 
                $title, 
                $description, 
                $price, 
                $original_price ?: null, 
                $condition, 
                $city, 
                $neighborhood, 
                $is_negotiable
            ]);
            
            $product_id = $pdo->lastInsertId();
            
            // معالجة رفع الصور مع تحسينات الأمان
            $uploaded_images = 0;
            $max_images = 5; // حسب متطلبات SRS - حد أقصى للصور
            
            foreach ($_FILES['product_images']['tmp_name'] as $key => $tmp_name) {
                if ($uploaded_images >= $max_images) break;
                
                if ($_FILES['product_images']['error'][$key] === UPLOAD_ERR_OK) {
                    // التحقق من نوع الملف
                    $file_type = $_FILES['product_images']['type'][$key];
                    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                    
                    if (!in_array($file_type, $allowed_types)) {
                        continue;
                    }
                    
                    // التحقق من حجم الملف (2MB كحد أقصى)
                    if ($_FILES['product_images']['size'][$key] > 2 * 1024 * 1024) {
                        continue;
                    }
                    
                    $file_extension = pathinfo($_FILES['product_images']['name'][$key], PATHINFO_EXTENSION);
                    $file_name = uniqid() . '_product_' . $product_id . '.' . $file_extension;
                    $upload_dir = 'uploads/products/';
                    
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $file_path = $upload_dir . $file_name;
                    
                    if (move_uploaded_file($tmp_name, $file_path)) {
                        $is_primary = ($uploaded_images === 0) ? 1 : 0;
                        $image_sql = "INSERT INTO product_images (product_id, image_url, is_primary) VALUES (?, ?, ?)";
                        $image_stmt = $pdo->prepare($image_sql);
                        $image_stmt->execute([$product_id, $file_path, $is_primary]);
                        $uploaded_images++;
                    }
                }
            }
            
            $pdo->commit();
            
            // إشعار بنجاح الإضافة
            $_SESSION['success'] = "تم إضافة المنتج بنجاح وسيكون مرئياً للمشترين";
            header('Location: profile.php');
            exit;
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "حدث خطأ في إضافة المنتج: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

// معالجة حذف المنتج - محدث حسب متطلبات SRS
if (isset($_GET['delete_product'])) {
    $product_id = intval($_GET['delete_product']);
    
    // التحقق من ملكية المنتج وعدم وجود مبيعات مرتبطة
    $check_sql = "
        SELECT p.id 
        FROM products p 
        LEFT JOIN sales s ON p.id = s.product_id AND s.status != 'ملغي'
        WHERE p.id = ? AND p.seller_id = ? AND s.id IS NULL
    ";
    $check_stmt = $pdo->prepare($check_sql);
    $check_stmt->execute([$product_id, $user_id]);
    $product = $check_stmt->fetch();
    
    if ($product) {
        try {
            $pdo->beginTransaction();
            
            // حذف الصور أولاً
            $delete_images_sql = "DELETE FROM product_images WHERE product_id = ?";
            $delete_images_stmt = $pdo->prepare($delete_images_sql);
            $delete_images_stmt->execute([$product_id]);
            
            // حذف من المفضلة
            $delete_favorites_sql = "DELETE FROM favorites WHERE product_id = ?";
            $delete_favorites_stmt = $pdo->prepare($delete_favorites_sql);
            $delete_favorites_stmt->execute([$product_id]);
            
            // حذف المحادثات المرتبطة
            $delete_conversations_sql = "DELETE FROM conversations WHERE product_id = ?";
            $delete_conversations_stmt = $pdo->prepare($delete_conversations_sql);
            $delete_conversations_stmt->execute([$product_id]);
            
            // حذف المنتج
            $delete_sql = "DELETE FROM products WHERE id = ?";
            $delete_stmt = $pdo->prepare($delete_sql);
            $delete_stmt->execute([$product_id]);
            
            $pdo->commit();
            
            $_SESSION['success'] = "تم حذف المنتج بنجاح";
            header('Location: profile.php');
            exit;
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "لا يمكن حذف المنتج لأنه مرتبط بعمليات بيع نشطة";
        }
    } else {
        $error = "المنتج غير موجود أو ليس لديك صلاحية لحذفه أو مرتبط بطلبات شراء";
    }
}

// معالجة طلب إرجاع منتج - محدث للتحقق من الوقت
if (isset($_POST['request_return'])) {
    $sale_id = intval($_POST['sale_id']);
    $return_reason = trim($_POST['return_reason']);
    
    // التحقق من أن الطلب مكتمل وفي فترة الإرجاع (3 أيام)
    $check_sale_sql = "
        SELECT s.*, 
               DATEDIFF(NOW(), s.completed_at) as days_since_completion,
               TIMESTAMPDIFF(HOUR, s.completed_at, NOW()) as hours_since_completion
        FROM sales s 
        WHERE s.id = ? AND s.buyer_id = ? AND s.status = 'مكتمل'
    ";
    $check_sale_stmt = $pdo->prepare($check_sale_sql);
    $check_sale_stmt->execute([$sale_id, $user_id]);
    $sale = $check_sale_stmt->fetch();
    
    // التحقق من وجود طلب إرجاع مسبق
    $check_return_sql = "SELECT id FROM return_requests WHERE sale_id = ?";
    $check_return_stmt = $pdo->prepare($check_return_sql);
    $check_return_stmt->execute([$sale_id]);
    $existing_return = $check_return_stmt->fetch();
    
    if ($existing_return) {
        $error = "لقد قدمت طلب إرجاع لهذا المنتج مسبقاً";
    } elseif ($sale && $sale['hours_since_completion'] <= 72) { // 72 ساعة = 3 أيام
        try {
            $return_sql = "
                INSERT INTO return_requests (sale_id, reason, status, requested_at) 
                VALUES (?, ?, 'معلق', NOW())
            ";
            $return_stmt = $pdo->prepare($return_sql);
            $return_stmt->execute([$sale_id, $return_reason]);
            
            // تحديث حالة البيع
            $update_sale_sql = "UPDATE sales SET status = 'قيد الإرجاع' WHERE id = ?";
            $update_stmt = $pdo->prepare($update_sale_sql);
            $update_stmt->execute([$sale_id]);
            
            $_SESSION['success'] = "تم تقديم طلب الإرجاع بنجاح وسيتم مراجعته من قبل البائع";
            header('Location: profile.php');
            exit;
            
        } catch (PDOException $e) {
            $error = "حدث خطأ في تقديم طلب الإرجاع";
        }
    } else {
        $error = "لا يمكن إرجاع هذا المنتج إما لأنه غير مكتمل أو انتهت فترة الإرجاع (3 أيام)";
    }
}

// معالجة تغيير حالة الطلب من البائع (من انتظار إلى مرتجع)
if (isset($_POST['update_order_status'])) {
    $sale_id = intval($_POST['sale_id']);
    $new_status = $_POST['new_status'];
    
    // التحقق من أن المستخدم هو البائع
    $check_sale_sql = "SELECT id FROM sales WHERE id = ? AND seller_id = ?";
    $check_sale_stmt = $pdo->prepare($check_sale_sql);
    $check_sale_stmt->execute([$sale_id, $user_id]);
    $sale = $check_sale_stmt->fetch();
    
    if ($sale) {
        try {
            $update_sql = "UPDATE sales SET status = ? WHERE id = ?";
            $update_stmt = $pdo->prepare($update_sql);
            $update_stmt->execute([$new_status, $sale_id]);
            
            $_SESSION['success'] = "تم تحديث حالة الطلب بنجاح";
            header('Location: profile.php');
            exit;
            
        } catch (PDOException $e) {
            $error = "حدث خطأ في تحديث حالة الطلب";
        }
    } else {
        $error = "الطلب غير موجود أو ليس لديك صلاحية لتعديله";
    }
}

// معالجة تقييم البائع من المشتري
if (isset($_POST['submit_review'])) {
    $sale_id = intval($_POST['sale_id']);
    $rating = intval($_POST['rating']);
    $comment = trim($_POST['comment'] ?? '');
    
    // التحقق من أن المستخدم هو المشتري وأن الطلب مكتمل
    $check_sale_sql = "
        SELECT s.*, p.seller_id as reviewed_user_id 
        FROM sales s 
        JOIN products p ON s.product_id = p.id 
        WHERE s.id = ? AND s.buyer_id = ? AND s.status = 'مكتمل'
    ";
    $check_sale_stmt = $pdo->prepare($check_sale_sql);
    $check_sale_stmt->execute([$sale_id, $user_id]);
    $sale = $check_sale_stmt->fetch();
    
    if ($sale) {
        // التحقق من عدم وجود تقييم سابق
        $check_review_sql = "SELECT id FROM reviews WHERE sale_id = ? AND reviewer_id = ?";
        $check_review_stmt = $pdo->prepare($check_review_sql);
        $check_review_stmt->execute([$sale_id, $user_id]);
        $existing_review = $check_review_stmt->fetch();
        
        if (!$existing_review) {
            try {
                $insert_sql = "
                    INSERT INTO reviews (sale_id, reviewer_id, reviewed_user_id, rating, comment, created_at) 
                    VALUES (?, ?, ?, ?, ?, NOW())
                ";
                $insert_stmt = $pdo->prepare($insert_sql);
                $insert_stmt->execute([$sale_id, $user_id, $sale['reviewed_user_id'], $rating, $comment]);
                
                $_SESSION['success'] = "تم إضافة التقييم بنجاح";
                header('Location: profile.php');
                exit;
                
            } catch (PDOException $e) {
                $error = "حدث خطأ في إضافة التقييم";
            }
        } else {
            $error = "لقد قمت بتقييم هذا البائع مسبقاً";
        }
    } else {
        $error = "الطلب غير موجود أو ليس لديك صلاحية لتقييمه";
    }
}

// معالجة حذف الحساب
if (isset($_POST['delete_account'])) {
    $password = $_POST['password'] ?? '';
    
    // التحقق من كلمة المرور
    if (password_verify($password, $user['password_hash'])) {
        try {
            $pdo->beginTransaction();
            
            // حذف جميع بيانات المستخدم من الجداول المرتبطة
            // (سيتم حذفها تلقائياً بسبب ON DELETE CASCADE في معظم الجداول)
            
            // حذف المستخدم
            $delete_sql = "DELETE FROM users WHERE id = ?";
            $delete_stmt = $pdo->prepare($delete_sql);
            $delete_stmt->execute([$user_id]);
            
            $pdo->commit();
            
            // تسجيل الخروج وتوجيه إلى الصفحة الرئيسية
            session_destroy();
            $_SESSION['success'] = "تم حذف حسابك بنجاح. نأسف لرحيلك!";
            header('Location: index.php');
            exit;
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "حدث خطأ في حذف الحساب: " . $e->getMessage();
        }
    } else {
        $error = "كلمة المرور غير صحيحة";
    }
}

// دالة مساعدة للتحقق من إمكانية الإرجاع
function canReturnProduct($sale) {
    if ($sale['status'] !== 'مكتمل') {
        return false;
    }
    
    // التحقق من أن الوقت لم يتجاوز 72 ساعة (3 أيام)
    $hours_since_completion = $sale['hours_since_completion'] ?? 0;
    return $hours_since_completion <= 72;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - بيبي هب</title>
    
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
            --light: #F7FFF7;
            --white: #FFFFFF;
            --gray: #6B7A8A;
            --success: #4CAF50;
            --warning: #FF9800;
            --info: #2196F3;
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
        }
        
        .container {
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Header Styles - محدث حسب هوية Baby Hub */
        header {
            background: linear-gradient(135deg, var(--primary) 0%, #1A535C 100%);
            color: white;
            box-shadow: 0 4px 20px rgba(26, 83, 92, 0.3);
            position: sticky;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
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
            color: white;
            font-weight: 800;
            font-size: 1.5rem;
        }
        
        .logo img {
            width: 120px;
            height: auto;
        }
        
        nav ul {
            display: flex;
            list-style: none;
            gap: 25px;
        }
        
        nav ul li a {
            color: white;
            text-decoration: none;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 20px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        nav ul li a:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }
        
        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
            color: white;
        }
        
        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            border: 2px solid rgba(255, 255, 255, 0.3);
        }
        
        .btn {
            padding: 12px 25px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 0.95rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), #3bbab3);
            color: white;
            box-shadow: 0 4px 15px rgba(78, 205, 196, 0.4);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(78, 205, 196, 0.6);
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
        
        .btn-success {
            background: var(--success);
            color: white;
        }
        
        .btn-warning {
            background: var(--warning);
            color: white;
        }
        
        .btn-info {
            background: var(--info);
            color: white;
        }
        
        .btn-danger {
            background: var(--secondary);
            color: white;
        }
        
        .btn-disabled {
            background: #cccccc;
            color: #666666;
            cursor: not-allowed;
        }
        
        /* Notifications */
        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 12px;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .alert-success {
            background: linear-gradient(135deg, #4CAF50, #45a049);
            color: white;
        }
        
        .alert-error {
            background: linear-gradient(135deg, #ff6b6b, #ff5252);
            color: white;
        }
        
        /* Dashboard Layout */
        .dashboard {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 30px;
            margin: 40px 0;
            min-height: 80vh;
        }
        
        /* Sidebar - محدث */
        .sidebar {
            background: var(--white);
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            padding: 25px;
            height: fit-content;
            position: sticky;
            top: 100px;
            border: 1px solid #e8f4f3;
        }
        
        .user-profile {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 25px;
            border-bottom: 2px solid var(--light);
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--dark));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
            margin: 0 auto 15px;
            border: 4px solid var(--light);
            box-shadow: 0 8px 25px rgba(78, 205, 196, 0.3);
        }
        
        .user-profile h2 {
            margin-bottom: 8px;
            color: var(--dark);
            font-size: 1.4rem;
        }
        
        .user-profile p {
            color: var(--gray);
            margin-bottom: 15px;
            font-size: 0.9rem;
        }
        
        .user-rating {
            color: #FFD700;
            margin-bottom: 20px;
            font-size: 1.1rem;
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .sidebar-menu li {
            margin-bottom: 8px;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: var(--dark);
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            font-weight: 600;
            border: 1px solid transparent;
        }
        
        .sidebar-menu a i {
            margin-left: 12px;
            width: 20px;
            color: var(--primary);
            font-size: 1.1rem;
        }
        
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: linear-gradient(135deg, var(--light), #e8f4f3);
            color: var(--primary);
            border-color: var(--primary);
            transform: translateX(-5px);
        }
        
        .sidebar-menu a.active {
            background: linear-gradient(135deg, var(--primary), #3bbab3);
            color: white;
        }
        
        .sidebar-menu a.active i {
            color: white;
        }
        
        /* Dashboard Content - محدث */
        .dashboard-content {
            background: var(--white);
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            padding: 35px;
            border: 1px solid #e8f4f3;
        }
        
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 35px;
            padding-bottom: 25px;
            border-bottom: 2px solid var(--light);
        }
        
        .dashboard-header h1 {
            color: var(--dark);
            font-size: 2rem;
            background: linear-gradient(135deg, var(--primary), var(--dark));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        /* Stats Cards - محدث حسب متطلبات SRS */
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, var(--white), #f8fdfc);
            border-radius: 16px;
            padding: 25px;
            text-align: center;
            transition: all 0.3s ease;
            border: 1px solid #e8f4f3;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, var(--primary), var(--dark));
        }
        
        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--dark));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            margin: 0 auto 20px;
            box-shadow: 0 8px 20px rgba(78, 205, 196, 0.3);
        }
        
        .stat-number {
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 8px;
            background: linear-gradient(135deg, var(--primary), var(--dark));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .stat-label {
            color: var(--gray);
            font-size: 0.95rem;
            font-weight: 600;
        }
        
        /* Sections Styling */
        .section {
            margin-bottom: 40px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light);
        }
        
        .section-header h2 {
            color: var(--dark);
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .section-header h2 i {
            color: var(--primary);
        }
        
        /* Products Grid - محدث */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .product-card {
            background: var(--white);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 1px solid #e8f4f3;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }
        
        .product-image {
            width: 100%;
            height: 180px;
            object-fit: cover;
        }
        
        .product-info {
            padding: 20px;
        }
        
        .product-title {
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 8px;
            font-size: 1.1rem;
        }
        
        .product-price {
            color: var(--primary);
            font-weight: 800;
            font-size: 1.2rem;
            margin-bottom: 8px;
        }
        
        .product-meta {
            display: flex;
            justify-content: space-between;
            color: var(--gray);
            font-size: 0.85rem;
            margin-bottom: 15px;
        }
        
        .product-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .action-btn {
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .action-btn:disabled {
            background: #cccccc;
            color: #666666;
            cursor: not-allowed;
            transform: none;
        }
        
        /* Tables Styling */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: var(--white);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }
        
        .data-table th, .data-table td {
            padding: 15px;
            text-align: right;
            border-bottom: 1px solid #e8f4f3;
        }
        
        .data-table th {
            background: linear-gradient(135deg, var(--light), #e8f4f3);
            color: var(--dark);
            font-weight: 700;
            font-size: 0.95rem;
        }
        
        .data-table tr:hover {
            background: #f8fdfc;
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-available { background: #e6f7ee; color: var(--success); }
        .status-reserved { background: #fff8e6; color: var(--warning); }
        .status-sold { background: #ffe6e6; color: var(--secondary); }
        .status-completed { background: #e6f7ee; color: var(--success); }
        .status-pending { background: #fff8e6; color: var(--warning); }
        .status-returned { background: #ffe6e6; color: var(--secondary); }
        .status-in-progress { background: #e6f0ff; color: var(--info); }
        .status-return-requested { background: #fff0e6; color: #ff8c00; }
        
        /* Add Product Form - محدث */
        .add-product-form {
            background: linear-gradient(135deg, var(--light), #f8fdfc);
            border-radius: 20px;
            padding: 30px;
            margin-top: 30px;
            border: 2px dashed var(--primary);
        }
        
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
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: var(--white);
        }
        
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(78, 205, 196, 0.1);
        }
        
        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .image-upload {
            border: 2px dashed #ddd;
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: var(--white);
        }
        
        .image-upload:hover {
            border-color: var(--primary);
            background: #f8fdfc;
        }
        
        .image-upload i {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 15px;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .checkbox-group input {
            width: auto;
            transform: scale(1.2);
        }
        
        /* Star Rating */
        .star-rating {
            direction: ltr;
            display: inline-block;
        }
        
        .star-rating input {
            display: none;
        }
        
        .star-rating label {
            float: right;
            padding: 5px;
            font-size: 1.5rem;
            color: #ddd;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input:checked ~ label {
            color: #FFD700;
        }
        
        /* Footer - محدث */
        footer {
            background: linear-gradient(135deg, var(--dark), #14444c);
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
        
        .footer-column ul {
            list-style: none;
        }
        
        .footer-column ul li {
            margin-bottom: 15px;
        }
        
        .footer-column ul li a {
            color: #ddd;
            text-decoration: none;
            transition: all 0.3s ease;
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
            transition: all 0.3s ease;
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
        
        /* Responsive Design - محسن */
        @media (max-width: 1200px) {
            .dashboard {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                position: static;
                order: 2;
            }
            
            .dashboard-content {
                order: 1;
            }
        }
        
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
            }
            
            nav ul {
                flex-wrap: wrap;
                justify-content: center;
                gap: 10px;
            }
            
            .stats-cards {
                grid-template-columns: 1fr;
            }
            
            .products-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .dashboard-header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }
        
        /* Time Info */
        .time-info {
            font-size: 0.8rem;
            color: var(--gray);
            margin-top: 5px;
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
                
                <div class="user-menu">
                    <div class="user-avatar">
                        <?php echo mb_substr($user['first_name'], 0, 1); ?>
                    </div>
                    <span>مرحباً، <?php echo $user['first_name']; ?></span>
                </div>
            </div>
        </div>
    </header>

    <!-- User Dashboard -->
    <main class="container">
        <div class="dashboard">
            <!-- Sidebar -->
            <aside class="sidebar fade-in-up">
                <div class="user-profile">
                    <div class="profile-avatar">
                        <?php echo mb_substr($user['first_name'], 0, 1); ?>
                    </div>
                    <h2><?php echo $user['first_name'] . ' ' . $user['last_name']; ?></h2>
                    <p><?php echo $user['city'] . '، ' . ($user['neighborhood'] ?? 'لم يتم التحديد'); ?></p>
                    <div class="user-rating">
                        <?php
                        $rating = $stats['avg_rating'] ?? 0;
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
                        
                        <span style="color: var(--gray); font-size: 0.9rem; margin-right: 8px;">
                            (<?php echo number_format($rating, 1); ?>)
                        </span>
                    </div>
                    <a href="edit-profile.php" class="btn btn-outline" style="margin-top: 10px;">
                        <i class="fas fa-edit"></i> تعديل الملف
                    </a>
                </div>
                
                <ul class="sidebar-menu">
                    <li><a href="profile.php" class="active"><i class="fas fa-tachometer-alt"></i> لوحة التحكم</a></li>
                    <li><a href="#my_product"><i class="fas fa-box-open"></i> منتجاتي</a></li>
                    <li><a href="#sales"><i class="fas fa-shopping-cart"></i> المبيعات</a></li>
                    <li><a href="#orders"><i class="fas fa-shopping-bag"></i> مشترياتي</a></li>
                    <li><a href="messages.php"><i class="fas fa-comments"></i> الرسائل</a></li>
                    <li><a href="#" id="deleteAccountBtn"><i class="fas fa-trash-alt"></i> حذف الحساب</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> تسجيل الخروج</a></li>
                </ul>
            </aside>
            
            <!-- Dashboard Content -->
            <div class="dashboard-content fade-in-up">
                <div class="dashboard-header">
                    <h1>لوحة تحكم بيبي هب</h1>
                    <button class="btn btn-primary" id="showAddProductForm">
                        <i class="fas fa-plus-circle"></i> إضافة منتج جديد
                    </button>
                </div>
                
                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>
                
                <?php if(isset($error)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Statistics Cards -->
                <div class="stats-cards">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-box"></i>
                        </div>
                        <div class="stat-number"><?php echo $stats['total_products'] ?? 0; ?></div>
                        <div class="stat-label">إجمالي المنتجات</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-store"></i>
                        </div>
                        <div class="stat-number"><?php echo $stats['completed_sales'] ?? 0; ?></div>
                        <div class="stat-label">مبيعات مكتملة</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <div class="stat-number"><?php echo $stats['completed_purchases'] ?? 0; ?></div>
                        <div class="stat-label">مشتريات مكتملة</div>
                    </div>
                </div>

                <!-- Recent Products Section -->
                <div class="section" id="my_product">
                    <div class="section-header">
                        <h2><i class="fas fa-box-open"></i> أحدث منتجاتي</h2>
                        <a href="my-products.php" class="btn btn-outline">عرض الكل</a>
                    </div>
                    
                    <?php if(count($user_products) > 0): ?>
                    <div class="products-grid">
                        <?php foreach($user_products as $product): ?>
                        <div class="product-card">
                            <img src="uploads/products/<?php echo $product['product_image'] ?: 'https://images.unsplash.com/photo-1549465220-1a8b9238cd48?w=400&h=300&fit=crop'; ?>" 
                                 alt="<?php echo htmlspecialchars($product['title']); ?>" 
                                 class="product-image">
                            <div class="product-info">
                                <div class="product-title"><?php echo htmlspecialchars($product['title']); ?></div>
                                <div class="product-price"><?php echo number_format($product['price'], 0); ?> ر.س</div>
                                <div class="product-meta">
                                    <span><?php echo $product['category_name']; ?></span>
                                </div>
                                <div class="product-actions">
                                    <span class="status-badge status-<?php echo strtolower($product['status']); ?>">
                                        <?php echo $product['status']; ?>
                                    </span>
                                    <a href="edit-product.php?id=<?php echo $product['id']; ?>" class="action-btn btn-primary">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="profile.php?delete_product=<?php echo $product['id']; ?>" 
                                       class="action-btn btn-warning"
                                       onclick="return confirm('هل أنت متأكد من حذف هذا المنتج؟')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 40px; color: var(--gray);">
                            <i class="fas fa-box-open" style="font-size: 4rem; margin-bottom: 20px; display: block; color: #ddd;"></i>
                            <h3 style="margin-bottom: 15px; color: var(--dark);">لا توجد منتجات</h3>
                            <p>لم تقم بإضافة أي منتجات بعد. ابدأ ببيع منتجاتك الآن!</p>
                            <button class="btn btn-primary" id="showAddProductForm2" style="margin-top: 20px;">
                                <i class="fas fa-plus"></i> إضافة أول منتج
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Recent Sales Section (for sellers) -->
                <?php if(count($user_sales) > 0): ?>
                <div class="section" id="sales">
                    <div class="section-header">
                        <h2><i class="fas fa-shopping-cart"></i> آخر المبيعات</h2>
                    </div>
                    
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>المنتج</th>
                                <th>المشتري</th>
                                <th>السعر</th>
                                <th>الحالة</th>
                                <th>التاريخ</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($user_sales as $sale): ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <img src="uploads/products/<?php echo $sale['product_image'] ?: 'https://via.placeholder.com/40'; ?>" 
                                             alt="<?php echo htmlspecialchars($sale['product_title']); ?>" 
                                             style="width: 40px; height: 40px; border-radius: 8px; object-fit: cover;">
                                        <span><?php echo htmlspecialchars($sale['product_title']); ?></span>
                                    </div>
                                </td>
                                <td><?php echo $sale['buyer_first_name'] . ' ' . $sale['buyer_last_name']; ?></td>
                                <td><?php echo number_format($sale['sale_price'], 0); ?> ر.س</td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower($sale['status']); ?>">
                                        <?php echo $sale['status']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('Y-m-d', strtotime($sale['created_at'])); ?></td>
                                <td>
                                    <?php if($sale['status'] === 'في الانتظار'): ?>
                                        <button class="action-btn btn-info" onclick="showUpdateStatusForm(<?php echo $sale['id']; ?>)">
                                            <i class="fas fa-edit"></i> تغيير الحالة
                                        </button>
                                    <?php endif; ?>
                                    <a href="messages.php?user_id=<?php echo $sale['buyer_id']; ?>" class="action-btn btn-primary">
                                        <i class="fas fa-comment"></i> تواصل
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <!-- Recent Purchases Section -->
                <?php if(count($user_purchases) > 0): ?>
                <div class="section" id="orders">
                    <div class="section-header">
                        <h2><i class="fas fa-shopping-bag"></i> آخر المشتريات</h2>
                    </div>
                    
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>المنتج</th>
                                <th>البائع</th>
                                <th>السعر</th>
                                <th>الحالة</th>
                                <th>التاريخ</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($user_purchases as $purchase): 
                                // حساب الوقت المتبقي للإرجاع
                                $hours_since_completion = $purchase['hours_since_completion'] ?? 0;
                                $can_return = canReturnProduct($purchase);
                                $remaining_hours = 72 - $hours_since_completion;
                                $remaining_days = floor($remaining_hours / 24);
                                $remaining_hours = $remaining_hours % 24;
                            ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <img src="uploads/products/<?php echo $purchase['product_image'] ?: 'https://via.placeholder.com/40'; ?>" 
                                             alt="<?php echo htmlspecialchars($purchase['product_title']); ?>" 
                                             style="width: 40px; height: 40px; border-radius: 8px; object-fit: cover;">
                                        <span><?php echo htmlspecialchars($purchase['product_title']); ?></span>
                                    </div>
                                </td>
                                <td><?php echo $purchase['seller_first_name'] . ' ' . $purchase['seller_last_name']; ?></td>
                                <td><?php echo number_format($purchase['sale_price'], 0); ?> ر.س</td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower($purchase['status']); ?>">
                                        <?php echo $purchase['status']; ?>
                                    </span>
                                    <?php if($purchase['status'] === 'مكتمل' && $can_return): ?>
                                        <div class="time-info">
                                            <i class="fas fa-clock"></i> متبقي للإرجاع: 
                                            <?php echo $remaining_days > 0 ? $remaining_days . ' يوم و ' : ''; ?>
                                            <?php echo $remaining_hours ?> ساعة
                                        </div>
                                    <?php elseif($purchase['status'] === 'مكتمل' && !$can_return): ?>
                                        <div class="time-info">
                                            <i class="fas fa-clock"></i> انتهت فترة الإرجاع
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('Y-m-d', strtotime($purchase['created_at'])); ?></td>
                                <td>
                                    <div class="product-actions">
                                        <?php if($purchase['status'] === 'مكتمل'): ?>
                                            <?php if($purchase['review_id']): ?>
                                                <button class="action-btn btn-success" disabled>
                                                    <i class="fas fa-check"></i> تم التقييم
                                                </button>
                                            <?php else: ?>
                                                <button class="action-btn btn-info" onclick="showReviewForm(<?php echo $purchase['id']; ?>, <?php echo $purchase['seller_id']; ?>)">
                                                    <i class="fas fa-star"></i> تقييم البائع
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        
                                        <?php if($purchase['status'] === 'مكتمل' && $can_return): ?>
                                            <button class="action-btn btn-warning" onclick="showReturnForm(<?php echo $purchase['id']; ?>)">
                                                <i class="fas fa-undo"></i> طلب إرجاع
                                            </button>
                                        <?php elseif($purchase['status'] === 'مكتمل' && !$can_return): ?>
                                            <button class="action-btn btn-disabled" disabled title="انتهت فترة الإرجاع (3 أيام)">
                                                <i class="fas fa-undo"></i> طلب إرجاع
                                            </button>
                                        <?php endif; ?>
                                        
                                        <a href="messages.php?user_id=<?php echo $purchase['seller_id']; ?>" class="action-btn btn-primary">
                                            <i class="fas fa-comment"></i> تواصل
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <!-- Recent Conversations Section -->
                <?php if(count($conversations) > 0): ?>
                <div class="section">
                    <div class="section-header">
                        <h2><i class="fas fa-comments"></i> المحادثات الأخيرة</h2>
                    </div>
                    
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>المنتج</th>
                                <th>المستخدم</th>
                                <th>آخر رسالة</th>
                                <th>الوقت</th>
                                <th>غير مقروء</th>
                                <th>الإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($conversations as $conv): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($conv['product_title']); ?></td>
                                <td><?php echo $conv['other_user_first_name'] . ' ' . $conv['other_user_last_name']; ?></td>
                                <td><?php echo htmlspecialchars(mb_substr($conv['last_message'], 0, 50)) . '...'; ?></td>
                                <td><?php echo date('H:i - Y/m/d', strtotime($conv['last_message_at'])); ?></td>
                                <td>
                                    <?php if($conv['unread_count'] > 0): ?>
                                        <span class="status-badge" style="background: var(--secondary); color: white;">
                                            <?php echo $conv['unread_count']; ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: var(--gray);">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="messages.php?conversation_id=<?php echo $conv['id']; ?>" class="action-btn btn-primary">
                                        <i class="fas fa-eye"></i> عرض
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <!-- Addresses Section -->
                <div class="section">
                    <div class="section-header">
                        <h2><i class="fas fa-map-marker-alt"></i> عناوين التسليم</h2>
                        <button class="btn btn-primary" id="showAddAddressForm">
                            <i class="fas fa-plus-circle"></i> إضافة عنوان جديد
                        </button>
                    </div>
                    
                    <?php if(count($user_addresses) > 0): ?>
                    <div class="products-grid">
                        <?php foreach($user_addresses as $address): ?>
                        <div class="product-card">
                            <div class="product-info">
                                <div class="product-title">
                                    <?php if($address['is_default']): ?>
                                        <i class="fas fa-star" style="color: #FFD700;"></i> العنوان الافتراضي
                                    <?php else: ?>
                                        عنوان التسليم
                                    <?php endif; ?>
                                </div>
                                <div class="product-price">
                                    <i class="fas fa-phone"></i> <?php echo htmlspecialchars($address['phone_number']); ?>
                                </div>
                                <div class="product-meta">
                                    <span><i class="fas fa-map-marker"></i> <?php echo htmlspecialchars($address['district']); ?></span>
                                    <span><?php echo date('Y-m-d', strtotime($address['created_at'])); ?></span>
                                </div>
                                <div class="product-description" style="margin-bottom: 15px; color: var(--gray);">
                                    <?php echo htmlspecialchars($address['street']); ?>
                                </div>
                                <div class="product-actions">
                                    <button class="action-btn btn-primary" onclick="showEditAddressForm(
                                        <?php echo $address['id']; ?>, 
                                        '<?php echo htmlspecialchars($address['phone_number']); ?>',
                                        '<?php echo htmlspecialchars($address['district']); ?>',
                                        '<?php echo htmlspecialchars($address['street']); ?>',
                                        <?php echo $address['is_default'] ? 'true' : 'false'; ?>
                                    )">
                                        <i class="fas fa-edit"></i> تعديل
                                    </button>
                                    <?php if(!$address['is_default']): ?>
                                    <a href="profile.php?delete_address=<?php echo $address['id']; ?>" 
                                       class="action-btn btn-warning"
                                       onclick="return confirm('هل أنت متأكد من حذف هذا العنوان؟')">
                                        <i class="fas fa-trash"></i> حذف
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 40px; color: var(--gray);">
                            <i class="fas fa-map-marker-alt" style="font-size: 4rem; margin-bottom: 20px; display: block; color: #ddd;"></i>
                            <h3 style="margin-bottom: 15px; color: var(--dark);">لا توجد عناوين</h3>
                            <p>لم تقم بإضافة أي عناوين تسليم بعد. أضف عنوانك لتسهيل عملية الشراء!</p>
                            <button class="btn btn-primary" id="showAddAddressForm2" style="margin-top: 20px;">
                                <i class="fas fa-plus"></i> إضافة أول عنوان
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Add/Edit Address Form -->
                <div class="add-product-form" id="addressForm" style="display: none;">
                    <h3 style="color: var(--dark); margin-bottom: 25px; text-align: center;">
                        <i class="fas fa-map-marker-alt"></i> <span id="addressFormTitle">إضافة عنوان جديد</span>
                    </h3>
                    
                    <form method="POST" id="addressFormElement">
                        <input type="hidden" name="add_address" value="1" id="addressActionType">
                        <input type="hidden" name="address_id" id="addressId">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="phoneNumber">رقم الهاتف *</label>
                                <input type="text" id="phoneNumber" name="phone_number" required 
                                       placeholder="أدخل رقم الهاتف للتواصل">
                            </div>
                            
                            <div class="form-group">
                                <label for="addressDistrict">الحي *</label>
                                <input type="text" id="addressDistrict" name="district" required 
                                       placeholder="أدخل اسم الحي">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="addressStreet">الشارع والتفاصيل *</label>
                            <textarea id="addressStreet" name="street" required 
                                      placeholder="أدخل اسم الشارع والتفاصيل الأخرى مثل رقم المبنى والشقة"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <div class="checkbox-group">
                                <input type="checkbox" id="isDefault" name="is_default" value="1">
                                <label for="isDefault">تعيين كعنوان افتراضي</label>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 15px; margin-top: 30px;">
                            <button type="submit" class="btn btn-primary" style="flex: 1;">
                                <i class="fas fa-check"></i> <span id="addressSubmitText">إضافة العنوان</span>
                            </button>
                            <button type="button" class="btn btn-outline" id="cancelAddressForm" style="flex: 0.5;">
                                <i class="fas fa-times"></i> إلغاء
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Add Product Form -->
                <div class="add-product-form" id="addProductForm" style="display: none;">
                    <h3 style="color: var(--dark); margin-bottom: 25px; text-align: center;">
                        <i class="fas fa-plus-circle"></i> إضافة منتج جديد
                    </h3>
                    
                    <form method="POST" enctype="multipart/form-data" id="productForm">
                        <input type="hidden" name="add_product" value="1">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="productName">اسم المنتج *</label>
                                <input type="text" id="productName" name="title" required 
                                       placeholder="أدخل اسم المنتج (3 أحرف على الأقل)">
                            </div>
                            
                            <div class="form-group">
                                <label for="productCategory">الفئة *</label>
                                <select id="productCategory" name="category_id" required>
                                    <option value="">اختر الفئة</option>
                                    <?php foreach($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>"><?php echo $category['name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="productPrice">سعر البيع (ر.س) *</label>
                                <input type="number" id="productPrice" name="price" min="1" required 
                                       placeholder="أدخل سعر البيع">
                            </div>
                            
                            <div class="form-group">
                                <label for="originalPrice">السعر الأصلي (ر.س)</label>
                                <input type="number" id="originalPrice" name="original_price" min="1" 
                                       placeholder="السعر الأصلي (اختياري)">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="productCondition">حالة المنتج *</label>
                                <select id="productCondition" name="condition" required>
                                    <option value="">اختر الحالة</option>
                                    <option value="جديد">جديد</option>
                                    <option value="شبه جديد">شبه جديد</option>
                                    <option value="مستعمل">مستعمل</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="productLocation">الحي *</label>
                                <input type="text" id="productLocation" name="neighborhood" 
                                       value="<?php echo $user['neighborhood'] ?? ''; ?>" required 
                                       placeholder="أدخل اسم الحي">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="productDescription">وصف المنتج *</label>
                            <textarea id="productDescription" name="description" required 
                                      placeholder="أدخل وصفاً مفصلاً للمنتج (10 أحرف على الأقل)"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>صور المنتج * (حد أقصى 5 صور)</label>
                            <div class="image-upload" onclick="document.getElementById('productImages').click()">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>انقر لرفع الصور أو اسحبها هنا</p>
                                <small style="color: var(--gray);">المسموح: JPG, PNG, GIF, WebP - الحد الأقصى 2MB للصورة</small>
                                <input type="file" id="productImages" name="product_images[]" style="display: none;" 
                                       multiple accept="image/*" required>
                            </div>
                            <div id="imagePreview" style="margin-top: 15px; display: flex; gap: 10px; flex-wrap: wrap;"></div>
                        </div>
                        
                        <div class="form-group">
                            <div class="checkbox-group">
                                <input type="checkbox" id="isNegotiable" name="is_negotiable" value="1">
                                <label for="isNegotiable">السعر قابل للتفاوض</label>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 15px; margin-top: 30px;">
                            <button type="submit" class="btn btn-primary" style="flex: 1;">
                                <i class="fas fa-check"></i> نشر المنتج
                            </button>
                            <button type="button" class="btn btn-outline" id="cancelAddProduct" style="flex: 0.5;">
                                <i class="fas fa-times"></i> إلغاء
                            </button>
                        </div>
                    </form>
                </div>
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
                
                <div class="footer-column">
                    <h3>التصنيفات</h3>
                    <ul>
                        <?php
                        $footer_categories_sql = "SELECT name FROM categories WHERE parent_id IS NULL LIMIT 4";
                        $footer_categories_stmt = $pdo->query($footer_categories_sql);
                        $footer_categories = $footer_categories_stmt->fetchAll();
                        foreach($footer_categories as $cat): ?>
                            <li><a href="products.php?category=<?php echo urlencode($cat['name']); ?>">
                                <i class="fas fa-angle-left"></i> <?php echo $cat['name']; ?>
                            </a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
            </div>
            
            <div class="copyright">
                <p>© 2025 منصة بيبي هب. جميع الحقوق محفوظة.</p>
            </div>
        </div>
    </footer>

    <!-- Return Request Modal -->
    <div id="returnModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center;">
        <div style="background: white; padding: 30px; border-radius: 20px; width: 90%; max-width: 500px;">
            <h3 style="margin-bottom: 20px; color: var(--dark);">طلب إرجاع المنتج</h3>
            <form method="POST" id="returnForm">
                <input type="hidden" name="request_return" value="1">
                <input type="hidden" name="sale_id" id="returnSaleId">
                <div class="form-group">
                    <label>سبب الإرجاع *</label>
                    <textarea name="return_reason" required placeholder="اذكر سبب طلب الإرجاع..."></textarea>
                </div>
                <div style="display: flex; gap: 15px; margin-top: 20px;">
                    <button type="submit" class="btn btn-primary">تأكيد طلب الإرجاع</button>
                    <button type="button" class="btn btn-outline" onclick="hideReturnForm()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Update Order Status Modal -->
    <div id="updateStatusModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center;">
        <div style="background: white; padding: 30px; border-radius: 20px; width: 90%; max-width: 500px;">
            <h3 style="margin-bottom: 20px; color: var(--dark);">تحديث حالة الطلب</h3>
            <form method="POST" id="updateStatusForm">
                <input type="hidden" name="update_order_status" value="1">
                <input type="hidden" name="sale_id" id="updateSaleId">
                <div class="form-group">
                    <label>الحالة الجديدة *</label>
                    <select name="new_status" required>
                        <option value="مكتمل">مكتمل</option>
                        <option value="مرتجع">مرتجع</option>
                        <option value="ملغي">ملغي</option>
                    </select>
                </div>
                <div style="display: flex; gap: 15px; margin-top: 20px;">
                    <button type="submit" class="btn btn-primary">تحديث الحالة</button>
                    <button type="button" class="btn btn-outline" onclick="hideUpdateStatusForm()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Review Seller Modal -->
    <div id="reviewModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center;">
        <div style="background: white; padding: 30px; border-radius: 20px; width: 90%; max-width: 500px;">
            <h3 style="margin-bottom: 20px; color: var(--dark);">تقييم البائع</h3>
            <form method="POST" id="reviewForm">
                <input type="hidden" name="submit_review" value="1">
                <input type="hidden" name="sale_id" id="reviewSaleId">
                <div class="form-group">
                    <label>التقييم *</label>
                    <div class="star-rating">
                        <input id="star5" name="rating" type="radio" value="5" required>
                        <label for="star5" title="5 نجوم">★</label>
                        <input id="star4" name="rating" type="radio" value="4">
                        <label for="star4" title="4 نجوم">★</label>
                        <input id="star3" name="rating" type="radio" value="3">
                        <label for="star3" title="3 نجوم">★</label>
                        <input id="star2" name="rating" type="radio" value="2">
                        <label for="star2" title="2 نجوم">★</label>
                        <input id="star1" name="rating" type="radio" value="1">
                        <label for="star1" title="1 نجمة">★</label>
                    </div>
                </div>
                <div class="form-group">
                    <label>تعليق (اختياري)</label>
                    <textarea name="comment" placeholder="اكتب تعليقك عن البائع..."></textarea>
                </div>
                <div style="display: flex; gap: 15px; margin-top: 20px;">
                    <button type="submit" class="btn btn-primary">إرسال التقييم</button>
                    <button type="button" class="btn btn-outline" onclick="hideReviewForm()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Account Modal -->
    <div id="deleteAccountModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center;">
        <div style="background: white; padding: 30px; border-radius: 20px; width: 90%; max-width: 500px;">
            <h3 style="margin-bottom: 20px; color: var(--dark);">حذف الحساب</h3>
            <p style="margin-bottom: 20px; color: var(--gray);">
                <i class="fas fa-exclamation-triangle" style="color: var(--warning);"></i>
                هل أنت متأكد من رغبتك في حذف حسابك؟ هذا الإجراء لا يمكن التراجع عنه وسيؤدي إلى حذف جميع بياناتك بشكل نهائي.
            </p>
            <form method="POST" id="deleteAccountForm">
                <input type="hidden" name="delete_account" value="1">
                <div class="form-group">
                    <label>كلمة المرور *</label>
                    <input type="password" name="password" required placeholder="أدخل كلمة المرور للتأكيد">
                </div>
                <div style="display: flex; gap: 15px; margin-top: 20px;">
                    <button type="submit" class="btn btn-danger">نعم، احذف حسابي</button>
                    <button type="button" class="btn btn-outline" onclick="hideDeleteAccountForm()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // إظهار وإخفاء نموذج إضافة المنتج
        const showAddProductForm = document.getElementById('showAddProductForm');
        const showAddProductForm2 = document.getElementById('showAddProductForm2');
        const cancelAddProduct = document.getElementById('cancelAddProduct');
        
        if (showAddProductForm) {
            showAddProductForm.addEventListener('click', function() {
                document.getElementById('addProductForm').style.display = 'block';
            });
        }
        
        if (showAddProductForm2) {
            showAddProductForm2.addEventListener('click', function() {
                document.getElementById('addProductForm').style.display = 'block';
            });
        }
        
        if (cancelAddProduct) {
            cancelAddProduct.addEventListener('click', function() {
                document.getElementById('addProductForm').style.display = 'none';
            });
        }
        
        // إظهار وإخفاء نموذج العنوان
        const showAddAddressForm = document.getElementById('showAddAddressForm');
        const showAddAddressForm2 = document.getElementById('showAddAddressForm2');
        const cancelAddressForm = document.getElementById('cancelAddressForm');
        
        if (showAddAddressForm) {
            showAddAddressForm.addEventListener('click', function() {
                showAddressForm('add');
            });
        }

        if (showAddAddressForm2) {
            showAddAddressForm2.addEventListener('click', function() {
                showAddressForm('add');
            });
        }

        if (cancelAddressForm) {
            cancelAddressForm.addEventListener('click', function() {
                document.getElementById('addressForm').style.display = 'none';
            });
        }

        // عرض نموذج العنوان
        function showAddressForm(action, addressId = '', phoneNumber = '', district = '', street = '', isDefault = false) {
            const addressForm = document.getElementById('addressForm');
            const addressFormTitle = document.getElementById('addressFormTitle');
            const addressActionType = document.getElementById('addressActionType');
            const addressIdInput = document.getElementById('addressId');
            const addressSubmitText = document.getElementById('addressSubmitText');
            
            addressForm.style.display = 'block';
            
            if (action === 'add') {
                addressFormTitle.textContent = 'إضافة عنوان جديد';
                addressActionType.name = 'add_address';
                addressActionType.value = '1';
                addressIdInput.value = '';
                addressSubmitText.textContent = 'إضافة العنوان';
                
                // تفريغ الحقول
                document.getElementById('phoneNumber').value = '';
                document.getElementById('addressDistrict').value = '';
                document.getElementById('addressStreet').value = '';
                document.getElementById('isDefault').checked = false;
            } else {
                addressFormTitle.textContent = 'تعديل العنوان';
                addressActionType.name = 'edit_address';
                addressActionType.value = '1';
                addressIdInput.value = addressId;
                addressSubmitText.textContent = 'تحديث العنوان';
                
                // تعبئة الحقول بالبيانات الحالية
                document.getElementById('phoneNumber').value = phoneNumber;
                document.getElementById('addressDistrict').value = district;
                document.getElementById('addressStreet').value = street;
                document.getElementById('isDefault').checked = isDefault;
            }
        }

        // عرض نموذج تعديل العنوان
        function showEditAddressForm(addressId, phoneNumber, district, street, isDefault) {
            showAddressForm('edit', addressId, phoneNumber, district, street, isDefault);
        }
        
        // معالجة عرض معاينة الصور
        const productImages = document.getElementById('productImages');
        if (productImages) {
            productImages.addEventListener('change', function(e) {
                const preview = document.getElementById('imagePreview');
                preview.innerHTML = '';
                
                const files = Array.from(e.target.files).slice(0, 5); // حد أقصى 5 صور
                
                files.forEach((file, index) => {
                    if (file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            const imgContainer = document.createElement('div');
                            imgContainer.style.position = 'relative';
                            imgContainer.style.display = 'inline-block';
                            
                            const img = document.createElement('img');
                            img.src = e.target.result;
                            img.style.width = '100px';
                            img.style.height = '100px';
                            img.style.objectFit = 'cover';
                            img.style.borderRadius = '8px';
                            img.style.border = '2px solid var(--primary)';
                            
                            const removeBtn = document.createElement('button');
                            removeBtn.innerHTML = '×';
                            removeBtn.style.position = 'absolute';
                            removeBtn.style.top = '-5px';
                            removeBtn.style.left = '-5px';
                            removeBtn.style.background = 'var(--secondary)';
                            removeBtn.style.color = 'white';
                            removeBtn.style.border = 'none';
                            removeBtn.style.borderRadius = '50%';
                            removeBtn.style.width = '20px';
                            removeBtn.style.height = '20px';
                            removeBtn.style.cursor = 'pointer';
                            removeBtn.onclick = function() {
                                imgContainer.remove();
                                // إزالة الملف من input
                                const dt = new DataTransfer();
                                const files = Array.from(document.getElementById('productImages').files);
                                files.splice(index, 1);
                                files.forEach(file => dt.items.add(file));
                                document.getElementById('productImages').files = dt.files;
                            };
                            
                            imgContainer.appendChild(img);
                            imgContainer.appendChild(removeBtn);
                            preview.appendChild(imgContainer);
                        }
                        reader.readAsDataURL(file);
                    }
                });
            });
        }
        
        // إدارة طلبات الإرجاع
        function showReturnForm(saleId) {
            document.getElementById('returnSaleId').value = saleId;
            document.getElementById('returnModal').style.display = 'flex';
        }
        
        function hideReturnForm() {
            document.getElementById('returnModal').style.display = 'none';
        }
        
        // إدارة تحديث حالة الطلب
        function showUpdateStatusForm(saleId) {
            document.getElementById('updateSaleId').value = saleId;
            document.getElementById('updateStatusModal').style.display = 'flex';
        }
        
        function hideUpdateStatusForm() {
            document.getElementById('updateStatusModal').style.display = 'none';
        }
        
        // إدارة تقييم البائع
        function showReviewForm(saleId, sellerId) {
            document.getElementById('reviewSaleId').value = saleId;
            document.getElementById('reviewModal').style.display = 'flex';
        }
        
        function hideReviewForm() {
            document.getElementById('reviewModal').style.display = 'none';
        }
        
        // إدارة حذف الحساب
        const deleteAccountBtn = document.getElementById('deleteAccountBtn');
        if (deleteAccountBtn) {
            deleteAccountBtn.addEventListener('click', function(e) {
                e.preventDefault();
                document.getElementById('deleteAccountModal').style.display = 'flex';
            });
        }
        
        function hideDeleteAccountForm() {
            document.getElementById('deleteAccountModal').style.display = 'none';
        }
        
        // تأثيرات عند التمرير
        document.addEventListener('DOMContentLoaded', function() {
            const elements = document.querySelectorAll('.fade-in-up');
            
            elements.forEach((element, index) => {
                element.style.opacity = '0';
                element.style.transform = 'translateY(30px)';
                element.style.transition = 'all 0.6s ease';
                
                setTimeout(() => {
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }, index * 200);
            });
        });
        
        // التحقق من النموذج قبل الإرسال
        const productForm = document.getElementById('productForm');
        if (productForm) {
            productForm.addEventListener('submit', function(e) {
                const title = document.getElementById('productName').value;
                const description = document.getElementById('productDescription').value;
                const images = document.getElementById('productImages').files;
                
                if (title.length < 3) {
                    e.preventDefault();
                    alert('اسم المنتج يجب أن يكون على الأقل 3 أحرف');
                    return;
                }
                
                if (description.length < 10) {
                    e.preventDefault();
                    alert('وصف المنتج يجب أن يكون على الأقل 10 أحرف');
                    return;
                }
                
                if (images.length === 0) {
                    e.preventDefault();
                    alert('يجب رفع صورة واحدة على الأقل للمنتج');
                    return;
                }
            });
        }

        // التحقق من نموذج العنوان قبل الإرسال
        const addressFormElement = document.getElementById('addressFormElement');
        if (addressFormElement) {
            addressFormElement.addEventListener('submit', function(e) {
                const phoneNumber = document.getElementById('phoneNumber').value;
                const district = document.getElementById('addressDistrict').value;
                const street = document.getElementById('addressStreet').value;
                
                if (phoneNumber.trim() === '') {
                    e.preventDefault();
                    alert('رقم الهاتف مطلوب');
                    return;
                }
                
                if (district.trim() === '') {
                    e.preventDefault();
                    alert('اسم الحي مطلوب');
                    return;
                }
                
                if (street.trim() === '') {
                    e.preventDefault();
                    alert('اسم الشارع مطلوب');
                    return;
                }
            });
        }
    </script>
</body>
</html>