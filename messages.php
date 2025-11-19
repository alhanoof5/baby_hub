<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$conversation_id = isset($_GET['conversation']) ? intval($_GET['conversation']) : null;

// جلب المحادثات الخاصة بالمستخدم - الاستعلام المصحح
$conversations_sql = "
    SELECT 
        c.*,
        p.title as product_title,
        p.price as product_price,
        (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = TRUE LIMIT 1) as product_image,
        CASE 
            WHEN c.buyer_id = ? THEN CONCAT(seller.first_name, ' ', seller.last_name)
            ELSE CONCAT(buyer.first_name, ' ', buyer.last_name)
        END as other_user_name,
        CASE 
            WHEN c.buyer_id = ? THEN seller.id 
            ELSE buyer.id 
        END as other_user_id,
        (SELECT message FROM messages WHERE conversation_id = c.id ORDER BY created_at DESC LIMIT 1) as last_message,
        (SELECT created_at FROM messages WHERE conversation_id = c.id ORDER BY created_at DESC LIMIT 1) as last_message_time,
        (SELECT COUNT(*) FROM messages WHERE conversation_id = c.id AND is_read = FALSE AND sender_id != ?) as unread_count
    FROM conversations c
    JOIN products p ON c.product_id = p.id
    JOIN users buyer ON c.buyer_id = buyer.id
    JOIN users seller ON c.seller_id = seller.id
    WHERE c.buyer_id = ? OR c.seller_id = ?
    ORDER BY COALESCE(c.last_message_at, c.created_at) DESC
";

$conversations_stmt = $pdo->prepare($conversations_sql);
$conversations_stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id]);
$conversations = $conversations_stmt->fetchAll();

// إذا كان هناك محادثة محددة، جلب رسائلها
$messages = [];
$current_conversation = null;

if ($conversation_id) {
    // التحقق من أن المستخدم مشارك في المحادثة - الاستعلام المصحح
    $check_sql = "
        SELECT 
            c.*,
            p.title as product_title,
            p.price as product_price,
            (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = TRUE LIMIT 1) as product_image,
            CASE 
                WHEN c.buyer_id = ? THEN CONCAT(seller.first_name, ' ', seller.last_name)
                ELSE CONCAT(buyer.first_name, ' ', buyer.last_name)
            END as other_user_name,
            CASE 
                WHEN c.buyer_id = ? THEN seller.id 
                ELSE buyer.id 
            END as other_user_id
        FROM conversations c
        JOIN products p ON c.product_id = p.id
        JOIN users buyer ON c.buyer_id = buyer.id
        JOIN users seller ON c.seller_id = seller.id
        WHERE c.id = ? AND (c.buyer_id = ? OR c.seller_id = ?)
    ";
    $check_stmt = $pdo->prepare($check_sql);
    $check_stmt->execute([$user_id, $user_id, $conversation_id, $user_id, $user_id]);
    $current_conversation = $check_stmt->fetch();

    if ($current_conversation) {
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

        // تحديث الرسائل كمقروءة
        $update_sql = "UPDATE messages SET is_read = TRUE WHERE conversation_id = ? AND sender_id != ? AND is_read = FALSE";
        $update_stmt = $pdo->prepare($update_sql);
        $update_stmt->execute([$conversation_id, $user_id]);
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الرسائل - بيبي هب</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    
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
            max-width: 1400px;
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
        
        .logo:hover {
            transform: translateY(-2px);
        }
        
        .logo img {
            width: 120px;
            height: auto;
        }
        
        nav ul {
            display: flex;
            list-style: none;
            gap: 10px;
        }
        
        nav ul li a {
            color: white;
            text-decoration: none;
            font-weight: 600;
            padding: 12px 20px;
            border-radius: 25px;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.95rem;
            position: relative;
            overflow: hidden;
        }
        
        nav ul li a::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }
        
        nav ul li a:hover::before {
            left: 100%;
        }
        
        nav ul li a:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
        }
        
        .auth-buttons {
            display: flex;
            gap: 12px;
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
        
        /* Messages Layout */
        .messages-container {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 20px;
            height: calc(100vh - 200px);
            margin: 20px 0;
        }
        
        /* Conversations List */
        .conversations-sidebar {
            background: var(--white);
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .conversations-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            background: var(--primary);
            color: white;
        }
        
        .conversations-header h2 {
            margin: 0;
            font-size: 1.5rem;
        }
        
        .conversations-list {
            max-height: calc(100vh - 300px);
            overflow-y: auto;
        }
        
        .conversation-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: background-color 0.3s;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .conversation-item:hover {
            background-color: var(--light);
        }
        
        .conversation-item.active {
            background-color: #e8f7f6;
            border-right: 3px solid var(--primary);
        }
        
        .conversation-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        .conversation-info {
            flex: 1;
        }
        
        .conversation-user {
            font-weight: 700;
            margin-bottom: 5px;
            color: var(--dark);
        }
        
        .conversation-product {
            font-size: 0.9rem;
            color: var(--gray);
            margin-bottom: 5px;
        }
        
        .conversation-preview {
            font-size: 0.85rem;
            color: var(--gray);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .conversation-meta {
            text-align: left;
            min-width: 60px;
        }
        
        .conversation-time {
            font-size: 0.8rem;
            color: var(--gray);
            margin-bottom: 5px;
        }
        
        .unread-badge {
            background: var(--secondary);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            margin: 0 auto;
        }
        
        /* Chat Area */
        .chat-area {
            background: var(--white);
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        
        .chat-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            background: var(--light);
        }
        
        .chat-header h3 {
            margin: 0;
            color: var(--dark);
        }
        
        .chat-product-info {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-top: 10px;
        }
        
        .chat-product-image {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .chat-product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .chat-product-details h4 {
            margin: 0 0 5px 0;
            color: var(--dark);
        }
        
        .chat-product-price {
            color: var(--primary);
            font-weight: 700;
        }
        
        .messages-area {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 15px;
            max-height: 400px;
        }
        
        .message {
            max-width: 70%;
            padding: 12px 16px;
            border-radius: 18px;
            position: relative;
            word-wrap: break-word;
        }
        
        .message.sent {
            align-self: flex-end;
            background: var(--primary);
            color: white;
            border-bottom-right-radius: 5px;
        }
        
        .message.received {
            align-self: flex-start;
            background: var(--light);
            color: var(--dark);
            border-bottom-left-radius: 5px;
        }
        
        .message-time {
            font-size: 0.7rem;
            opacity: 0.8;
            margin-top: 5px;
            text-align: left;
        }
        
        .message.sent .message-time {
            text-align: right;
        }
        
        .message-input-area {
            padding: 20px;
            border-top: 1px solid #eee;
            background: var(--light);
        }
        
        .message-form {
            display: flex;
            gap: 10px;
        }
        
        .message-input {
            flex: 1;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 25px;
            outline: none;
            transition: border-color 0.3s;
        }
        
        .message-input:focus {
            border-color: var(--primary);
        }
        
        .send-btn {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .send-btn:hover {
            background: #3bbab3;
        }
        
        .send-btn:disabled {
            background: var(--gray);
            cursor: not-allowed;
        }
        
        .no-conversation {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            height: 100%;
            color: var(--gray);
            text-align: center;
        }
        
        .no-conversation i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #ddd;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .messages-container {
                grid-template-columns: 1fr;
            }
            
            .conversations-sidebar {
                display: none;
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
                
                <nav>
                    <ul>
                        <li><a href="index.php"><i class="fas fa-home"></i> الرئيسية</a></li>
                        <li><a href="products.php"><i class="fas fa-th-large"></i> التصنيفات</a></li>
                        <li><a href="faqs.php"><i class="fas fa-question-circle"></i> الأسئلة الشائعة</a></li>
                        <li><a href="cart.php"><i class="fas fa-shopping-cart"></i> سلة التسوق</a></li>
                    </ul>
                </nav>
                
                <div class="auth-buttons">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <a href="profile.php" class="btn btn-outline">لوحة التحكم</a>
                        <a href="logout.php" class="btn btn-primary">تسجيل الخروج</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline">تسجيل الدخول</a>
                        <a href="register.php" class="btn btn-primary">إنشاء حساب</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container">
        <div class="messages-container">
            <!-- Conversations List -->
            <div class="conversations-sidebar">
                <div class="conversations-header">
                    <h2><i class="fas fa-comments"></i> المحادثات</h2>
                </div>
                <div class="conversations-list">
                    <?php if(count($conversations) > 0): ?>
                        <?php foreach($conversations as $conv): ?>
                            <div class="conversation-item <?php echo ($conversation_id == $conv['id']) ? 'active' : ''; ?>" 
                                 onclick="location.href='messages.php?conversation=<?php echo $conv['id']; ?>'">
                                <div class="conversation-avatar">
                                    <?php 
                                    $other_user_name = $conv['other_user_name'] ?? 'مستخدم';
                                    echo mb_substr($other_user_name, 0, 1); 
                                    ?>
                                </div>
                                <div class="conversation-info">
                                    <div class="conversation-user">
                                        <?php echo htmlspecialchars($other_user_name); ?>
                                    </div>
                                    <div class="conversation-product">
                                        <?php echo htmlspecialchars($conv['product_title'] ?? 'منتج'); ?>
                                    </div>
                                    <div class="conversation-preview">
                                        <?php echo ($conv['last_message'] ? htmlspecialchars(substr($conv['last_message'], 0, 30)) . '...' : 'بدء محادثة جديدة'); ?>
                                    </div>
                                </div>
                                <div class="conversation-meta">
                                    <div class="conversation-time">
                                        <?php 
                                        if ($conv['last_message_time']) {
                                            echo time_elapsed_string($conv['last_message_time']);
                                        }
                                        ?>
                                    </div>
                                    <?php if(($conv['unread_count'] ?? 0) > 0): ?>
                                        <div class="unread-badge"><?php echo $conv['unread_count']; ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="padding: 20px; text-align: center; color: var(--gray);">
                            <i class="fas fa-comments" style="font-size: 3rem; margin-bottom: 15px;"></i>
                            <p>لا توجد محادثات بعد</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Chat Area -->
            <div class="chat-area">
                <?php if($current_conversation): ?>
                    <div class="chat-header">
                        <h3>المحادثة مع 
                            <?php 
                            $other_user_name = $current_conversation['other_user_name'] ?? 'مستخدم';
                            echo htmlspecialchars($other_user_name);
                            ?>
                        </h3>
                        <div class="chat-product-info">
                            <div class="chat-product-image">
                                <img src="uploads/products/<?php echo $current_conversation['product_image'] ?: 'https://images.unsplash.com/photo-1534452203293-494d7ddbf7e0?ixlib=rb-4.0.3&ixid=MnwxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8&auto=format&fit=crop&w=800&q=80'; ?>" alt="صورة المنتج">
                            </div>
                            <div class="chat-product-details">
                                <h4><?php echo htmlspecialchars($current_conversation['product_title'] ?? 'منتج'); ?></h4>
                                <div class="chat-product-price"><?php echo number_format($current_conversation['product_price'] ?? 0, 0); ?> ر.س</div>
                            </div>
                        </div>
                    </div>

                    <div class="messages-area" id="messagesArea">
                        <?php foreach($messages as $message): ?>
                            <div class="message <?php echo ($message['sender_id'] == $user_id) ? 'sent' : 'received'; ?>">
                                <div class="message-text"><?php echo htmlspecialchars($message['message']); ?></div>
                                <div class="message-time">
                                    <?php echo date('H:i', strtotime($message['created_at'])); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="message-input-area">
                        <form class="message-form" id="messageForm">
                            <input type="hidden" name="conversation_id" value="<?php echo $conversation_id; ?>">
                            <input type="text" name="message" class="message-input" placeholder="اكتب رسالتك هنا..." required>
                            <button type="submit" class="send-btn">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="no-conversation">
                        <i class="fas fa-comments"></i>
                        <h3>اختر محادثة لبدء الدردشة</h3>
                        <p>يمكنك التواصل مع البائعين والمشترين هنا</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    
    <script>
        // إرسال الرسالة
        document.getElementById('messageForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const message = formData.get('message').trim();
            
            if (!message) return;
            
            const conversationId = formData.get('conversation_id');
            
            fetch('ajax/send_message.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    conversation_id: conversationId,
                    message: message
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // إضافة الرسالة إلى الشاشة
                    addMessageToChat(message, true);
                    // مسح حقل الإدخال
                    this.reset();
                    // التمرير للأسفل
                    scrollToBottom();
                    
                    // تحديث قائمة المحادثات
                    updateConversationsList();
                } else {
                    alert('حدث خطأ: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('حدث خطأ في الإتصال');
            });
        });

        // إضافة رسالة إلى الشاشة
        function addMessageToChat(message, isSent = true) {
            const messagesArea = document.getElementById('messagesArea');
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${isSent ? 'sent' : 'received'}`;
            
            const now = new Date();
            const timeString = now.getHours().toString().padStart(2, '0') + ':' + 
                             now.getMinutes().toString().padStart(2, '0');
            
            messageDiv.innerHTML = `
                <div class="message-text">${message}</div>
                <div class="message-time">${timeString}</div>
            `;
            
            messagesArea.appendChild(messageDiv);
            scrollToBottom();
        }

        // التمرير للأسفل
        function scrollToBottom() {
            const messagesArea = document.getElementById('messagesArea');
            if (messagesArea) {
                messagesArea.scrollTop = messagesArea.scrollHeight;
            }
        }

        // تحديث قائمة المحادثات
        function updateConversationsList() {
            // يمكن إضافة منطق لتحديث قائمة المحادثات هنا
            console.log('Updating conversations list...');
        }

        // التمرير للأسفل عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', function() {
            scrollToBottom();
        });

        // تحديث تلقائي للرسائل كل 5 ثوانٍ
        <?php if($current_conversation): ?>
        setInterval(function() {
            fetch(`ajax/get_messages.php?conversation_id=<?php echo $conversation_id; ?>&t=${new Date().getTime()}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // يمكن إضافة منطق لتحديث الرسائل الجديدة هنا
                        console.log('Messages updated');
                    }
                })
                .catch(error => console.error('Error:', error));
        }, 5000);
        <?php endif; ?>
    </script>
</body>
</html>

<?php
// دالة مساعدة لعرض الوقت المنقضي
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'سنة',
        'm' => 'شهر',
        'w' => 'أسبوع',
        'd' => 'يوم',
        'h' => 'ساعة',
        'i' => 'دقيقة',
        's' => 'ثانية',
    );
    
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v;
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? 'منذ ' . implode(', ', $string) : 'الآن';
}
?>