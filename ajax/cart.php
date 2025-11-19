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
$action = $input['action'] ?? 'add';
$quantity = $input['quantity'] ?? 1;

if (!$product_id && $action !== 'get') {
    echo json_encode(['success' => false, 'message' => 'معرف المنتج مطلوب']);
    exit;
}

try {
    if ($action === 'add') {
        // التحقق من وجود المنتج
        $stmt = $pdo->prepare("SELECT id, seller_id, price, status FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        
        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'المنتج غير موجود']);
            exit;
        }
        
        if ($product['status'] !== 'متوفر') {
            echo json_encode(['success' => false, 'message' => 'المنتج غير متوفر للبيع']);
            exit;
        }
        
        // منع المستخدم من إضافة منتجاته إلى السلة
        if ($product['seller_id'] == $_SESSION['user_id']) {
            echo json_encode(['success' => false, 'message' => 'لا يمكن إضافة منتجاتك إلى السلة']);
            exit;
        }
        
        // التحقق من وجود المنتج في السلة
        $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$_SESSION['user_id'], $product_id]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            // تحديث الكمية
            $new_quantity = $existing['quantity'] + $quantity;
            $stmt = $pdo->prepare("UPDATE cart SET quantity = ?, updated_at = NOW() WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$new_quantity, $_SESSION['user_id'], $product_id]);
        } else {
            // إضافة جديد
            $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $product_id, $quantity]);
        }
        
        updateCartCount();
        
        echo json_encode([
            'success' => true, 
            'message' => 'تمت الإضافة إلى السلة',
            'cart_count' => $_SESSION['cart_count'] ?? 0
        ]);
        
    } elseif ($action === 'remove') {
        // إزالة من السلة
        $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$_SESSION['user_id'], $product_id]);
        
        updateCartCount();
        
        echo json_encode([
            'success' => true, 
            'message' => 'تمت الإزالة من السلة',
            'cart_count' => $_SESSION['cart_count'] ?? 0
        ]);
        
    } elseif ($action === 'update') {
        // تحديث الكمية
        $stmt = $pdo->prepare("UPDATE cart SET quantity = ?, updated_at = NOW() WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$quantity, $_SESSION['user_id'], $product_id]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'تم تحديث الكمية'
        ]);
        
    } elseif ($action === 'get') {
        // جلب محتويات السلة
        $cart_items = getCartItems($_SESSION['user_id']);
        $total = calculateCartTotal($cart_items);
        
        echo json_encode([
            'success' => true,
            'cart_items' => $cart_items,
            'total' => $total,
            'cart_count' => $_SESSION['cart_count'] ?? 0
        ]);
        
    } elseif ($action === 'clear') {
        // تفريغ السلة
        $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        
        updateCartCount();
        
        echo json_encode([
            'success' => true, 
            'message' => 'تم تفريغ السلة',
            'cart_count' => 0
        ]);
    }
    
} catch (PDOException $e) {
    error_log("Cart error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'حدث خطأ في النظام']);
}

// دالة لتحديث عدد العناصر في السلة
function updateCartCount() {
    global $pdo;
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM cart WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $result = $stmt->fetch();
        $_SESSION['cart_count'] = $result['count'];
    }
}

// دالة لجلب عناصر السلة
function getCartItems($user_id) {
    global $pdo;
    $sql = "
        SELECT 
            c.*,
            p.title,
            p.price,
            p.seller_id,
            p.condition,
            p.city,
            p.neighborhood,
            u.first_name as seller_first_name,
            u.last_name as seller_last_name,
            (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = TRUE LIMIT 1) as product_image
        FROM cart c
        JOIN products p ON c.product_id = p.id
        JOIN users u ON p.seller_id = u.id
        WHERE c.user_id = ? AND p.status = 'متوفر'
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

// دالة لحساب الإجمالي
function calculateCartTotal($cart_items) {
    $total = 0;
    foreach ($cart_items as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    return $total;
}
?>