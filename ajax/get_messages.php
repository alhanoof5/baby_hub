<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'يجب تسجيل الدخول']);
    exit;
}

$conversation_id = isset($_GET['conversation_id']) ? intval($_GET['conversation_id']) : null;

if (!$conversation_id) {
    echo json_encode(['success' => false, 'message' => 'معرف المحادثة مطلوب']);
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

    // جلب الرسائل
    $messages_sql = "
        SELECT 
            m.*,
            u.first_name,
            u.last_name
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.conversation_id = ?
        ORDER BY m.created_at ASC
    ";
    $messages_stmt = $pdo->prepare($messages_sql);
    $messages_stmt->execute([$conversation_id]);
    $messages = $messages_stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'messages' => $messages
    ]);

} catch (PDOException $e) {
    error_log("Get messages error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'حدث خطأ في النظام']);
}
?>