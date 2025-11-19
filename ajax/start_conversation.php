<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'يجب تسجيل الدخول']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$seller_id = $input['seller_id'] ?? null;
$product_id = $input['product_id'] ?? null;

if (!$seller_id || !$product_id) {
    echo json_encode(['success' => false, 'message' => 'بيانات غير مكتملة']);
    exit;
}

// التحقق من أن المستخدم لا يتحدث مع نفسه
if ($_SESSION['user_id'] == $seller_id) {
    echo json_encode(['success' => false, 'message' => 'لا يمكنك التواصل مع نفسك']);
    exit;
}

try {
    // التحقق من وجود محادثة موجودة
    $stmt = $pdo->prepare("
        SELECT id FROM conversations 
        WHERE product_id = ? AND buyer_id = ? AND seller_id = ?
    ");
    $stmt->execute([$product_id, $_SESSION['user_id'], $seller_id]);
    $existing_conversation = $stmt->fetch();

    if ($existing_conversation) {
        // استخدام المحادثة الموجودة
        $conversation_id = $existing_conversation['id'];
    } else {
        // إنشاء محادثة جديدة
        $stmt = $pdo->prepare("
            INSERT INTO conversations (product_id, buyer_id, seller_id, created_at) 
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$product_id, $_SESSION['user_id'], $seller_id]);
        $conversation_id = $pdo->lastInsertId();
    }

    echo json_encode([
        'success' => true, 
        'conversation_id' => $conversation_id,
        'message' => 'تم بدء المحادثة'
    ]);

} catch (PDOException $e) {
    error_log("Conversation error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'حدث خطأ في النظام']);
}
?>