<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'يجب تسجيل الدخول']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$product_id = $input['product_id'] ?? null;
$action = $input['action'] ?? 'toggle';

if (!$product_id) {
    echo json_encode(['success' => false, 'message' => 'معرف المنتج مطلوب']);
    exit;
}

try {
    // التحقق من وجود المنتج
    $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ? AND status = 'متوفر'");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'المنتج غير موجود أو غير متوفر']);
        exit;
    }

    if ($action === 'toggle') {
        // التحقق إذا كان المنتج موجود في المفضلة
        $stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$_SESSION['user_id'], $product_id]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            // إزالة من المفضلة
            $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$_SESSION['user_id'], $product_id]);
            
            // تحديث عدد المفضلات في الجلسة
            updateFavoriteCount();
            
            echo json_encode([
                'success' => true, 
                'is_favorite' => false, 
                'message' => 'تمت الإزالة من المفضلة',
                'favorite_count' => getFavoriteCount($product_id)
            ]);
        } else {
            // إضافة إلى المفضلة
            $stmt = $pdo->prepare("INSERT INTO favorites (user_id, product_id) VALUES (?, ?)");
            $stmt->execute([$_SESSION['user_id'], $product_id]);
            
            // تحديث عدد المفضلات في الجلسة
            updateFavoriteCount();
            
            echo json_encode([
                'success' => true, 
                'is_favorite' => true, 
                'message' => 'تمت الإضافة إلى المفضلة',
                'favorite_count' => getFavoriteCount($product_id)
            ]);
        }
    } elseif ($action === 'add') {
        // إضافة إلى المفضلة فقط إذا لم تكن موجودة
        $stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$_SESSION['user_id'], $product_id]);
        $existing = $stmt->fetch();
        
        if (!$existing) {
            $stmt = $pdo->prepare("INSERT INTO favorites (user_id, product_id) VALUES (?, ?)");
            $stmt->execute([$_SESSION['user_id'], $product_id]);
            
            updateFavoriteCount();
            
            echo json_encode([
                'success' => true, 
                'is_favorite' => true, 
                'message' => 'تمت الإضافة إلى المفضلة',
                'favorite_count' => getFavoriteCount($product_id)
            ]);
        } else {
            echo json_encode([
                'success' => true, 
                'is_favorite' => true, 
                'message' => 'المنتج موجود بالفعل في المفضلة',
                'favorite_count' => getFavoriteCount($product_id)
            ]);
        }
    } elseif ($action === 'remove') {
        // إزالة من المفضلة
        $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$_SESSION['user_id'], $product_id]);
        
        updateFavoriteCount();
        
        echo json_encode([
            'success' => true, 
            'is_favorite' => false, 
            'message' => 'تمت الإزالة من المفضلة',
            'favorite_count' => getFavoriteCount($product_id)
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'إجراء غير معروف']);
    }
} catch (PDOException $e) {
    error_log("Favorite error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'حدث خطأ في النظام']);
}

// دالة للحصول على عدد المفضلات لمنتج معين
function getFavoriteCount($product_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM favorites WHERE product_id = ?");
    $stmt->execute([$product_id]);
    $result = $stmt->fetch();
    return $result['count'];
}

// دالة لتحديث عدد المفضلات في الجلسة
function updateFavoriteCount() {
    global $pdo;
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM favorites WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $result = $stmt->fetch();
        $_SESSION['favorite_count'] = $result['count'];
    }
}
?>