<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'يجب تسجيل الدخول']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$conversation_id = $input['conversation_id'] ?? null;
$message_text = $input['message'] ?? null;

if (!$conversation_id || !$message_text) {
    echo json_encode(['success' => false, 'message' => 'بيانات غير مكتملة']);
    exit;
}

try {
    // التحقق من أن المستخدم مشارك في المحادثة
    $check_sql = "SELECT * FROM conversations WHERE id = ? AND (buyer_id = ? OR seller_id = ?)";
    $check_stmt = $pdo->prepare($check_sql);
    $check_stmt->execute([$conversation_id, $_SESSION['user_id'], $_SESSION['user_id']]);
    $conversation = $check_stmt->fetch();

    if (!$conversation) {
        echo json_encode(['success' => false, 'message' => 'المحادثة غير موجودة']);
        exit;
    }

    // إرسال الرسالة
    $stmt = $pdo->prepare("
        INSERT INTO messages (conversation_id, sender_id, message, created_at) 
        VALUES (?, ?, ?, NOW())
    ");
    $stmt->execute([$conversation_id, $_SESSION['user_id'], $message_text]);

    // تحديث وقت آخر رسالة في المحادثة
    $update_sql = "UPDATE conversations SET last_message_at = NOW() WHERE id = ?";
    $update_stmt = $pdo->prepare($update_sql);
    $update_stmt->execute([$conversation_id]);

    echo json_encode([
        'success' => true,
        'message' => 'تم إرسال الرسالة'
    ]);

} catch (PDOException $e) {
    error_log("Send message error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'حدث خطأ في النظام']);
}
?>