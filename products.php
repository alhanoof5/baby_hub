<?php
session_start();
require_once 'config.php';


// معالجة البحث والتصفية
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';
$condition = isset($_GET['condition']) ? $_GET['condition'] : '';
$location = isset($_GET['location']) ? $_GET['location'] : '';
$min_price = isset($_GET['min_price']) ? floatval($_GET['min_price']) : 0;
$max_price = isset($_GET['max_price']) ? floatval($_GET['max_price']) : 999999;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$items_per_page = isset($_GET['items_per_page']) ? intval($_GET['items_per_page']) : 12;

// بناء استعلام SQL الأساسي
$base_sql = "SELECT 
            p.*, 
            u.first_name, 
            u.last_name,
            u.rating as seller_rating,
            c.name as category_name,
            (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = TRUE LIMIT 1) as primary_image,
            COUNT(DISTINCT f.id) as favorite_count
        FROM products p
        LEFT JOIN users u ON p.seller_id = u.id
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN favorites f ON p.id = f.product_id
        WHERE p.status = 'متوفر'";

$count_sql = "SELECT COUNT(*) as total FROM products p
              LEFT JOIN categories c ON p.category_id = c.id
              WHERE p.status = 'متوفر'";

$params = [];
$count_params = [];
$types = '';

// إضافة عوامل التصفية للاستعلام الرئيسي والعد
function addFilter(&$sql, &$params, $condition, $param, $type) {
    $sql .= $condition;
    $params[] = $param;
    return $type;
}

// تطبيق الفلاتر على الاستعلام الرئيسي
if (!empty($search)) {
    $base_sql .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $count_sql .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $count_params[] = $search_term;
    $count_params[] = $search_term;
    $types .= 'ss';
}

if (!empty($category)) {
    $base_sql .= " AND c.name = ?";
    $count_sql .= " AND c.name = ?";
    $params[] = $category;
    $count_params[] = $category;
    $types .= 's';
}

if (!empty($condition)) {
    $base_sql .= " AND p.`condition` = ?";
    $count_sql .= " AND p.`condition` = ?";
    $params[] = $condition;
    $count_params[] = $condition;
    $types .= 's';
}

if (!empty($location)) {
    $base_sql .= " AND p.neighborhood LIKE ?";
    $count_sql .= " AND p.neighborhood LIKE ?";
    $location_term = "%$location%";
    $params[] = $location_term;
    $count_params[] = $location_term;
    $types .= 's';
}

if ($min_price > 0) {
    $base_sql .= " AND p.price >= ?";
    $count_sql .= " AND p.price >= ?";
    $params[] = $min_price;
    $count_params[] = $min_price;
    $types .= 'd';
}

if ($max_price < 999999) {
    $base_sql .= " AND p.price <= ?";
    $count_sql .= " AND p.price <= ?";
    $params[] = $max_price;
    $count_params[] = $max_price;
    $types .= 'd';
}

// إضافة GROUP BY للاستعلام الرئيسي
$base_sql .= " GROUP BY p.id";

// العد الإجمالي للنتائج - طريقة مبسطة وأكثر أماناً
try {
    $stmt = $pdo->prepare($count_sql);
    if (!empty($count_params)) {
        $stmt->execute($count_params);
    } else {
        $stmt->execute();
    }
    $total_products = $stmt->fetchColumn();
} catch (PDOException $e) {
    // في حالة الخطأ، نستخدم استعلام بديل
    error_log("Count query error: " . $e->getMessage());
    $total_products = 0;
}

// إضافة الترتيب
switch ($sort) {
    case 'price_low':
        $base_sql .= " ORDER BY p.price ASC";
        break;
    case 'price_high':
        $base_sql .= " ORDER BY p.price DESC";
        break;
    case 'popular':
        $base_sql .= " ORDER BY p.view_count DESC";
        break;
    default:
        $base_sql .= " ORDER BY p.created_at DESC";
        break;
}

// إضافة الترقيم
$offset = ($page - 1) * $items_per_page;
$base_sql .= " LIMIT ? OFFSET ?";

// تنفيذ الاستعلام الرئيسي
try {
    $stmt = $pdo->prepare($base_sql);
    
    // Bind all parameters
    $param_index = 1;
    foreach ($params as $param) {
        if (is_float($param)) {
            $stmt->bindValue($param_index, $param, PDO::PARAM_STR);
        } else {
            $stmt->bindValue($param_index, $param, PDO::PARAM_STR);
        }
        $param_index++;
    }

    // Bind LIMIT and OFFSET as integers
    $stmt->bindValue($param_index++, $items_per_page, PDO::PARAM_INT);
    $stmt->bindValue($param_index, $offset, PDO::PARAM_INT);

    $stmt->execute();
    $products = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Main query error: " . $e->getMessage());
    $products = [];
    
    // محاولة استعلام أبسط في حالة الخطأ
    try {
        $fallback_sql = "SELECT p.*, u.first_name, u.last_name, u.rating as seller_rating, 
                         c.name as category_name,
                         (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = TRUE LIMIT 1) as primary_image
                         FROM products p
                         LEFT JOIN users u ON p.seller_id = u.id
                         LEFT JOIN categories c ON p.category_id = c.id
                         WHERE p.status = 'متوفر'
                         ORDER BY p.created_at DESC 
                         LIMIT ? OFFSET ?";
        
        $stmt = $pdo->prepare($fallback_sql);
        $stmt->bindValue(1, $items_per_page, PDO::PARAM_INT);
        $stmt->bindValue(2, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $products = $stmt->fetchAll();
    } catch (PDOException $e2) {
        error_log("Fallback query error: " . $e2->getMessage());
        $products = [];
    }
}

// جلب الفئات المتاحة
$categories_stmt = $pdo->query("SELECT DISTINCT name FROM categories WHERE parent_id IS NULL");
$categories = $categories_stmt->fetchAll();

// جلب المواقع المتاحة
$locations_stmt = $pdo->query("SELECT DISTINCT neighborhood FROM products WHERE neighborhood IS NOT NULL AND neighborhood != ''");
$locations = $locations_stmt->fetchAll();

// حساب عدد الصفحات
$total_pages = ceil($total_products / $items_per_page);

// تصحيح: إذا لم يكن هناك منتجات، تأكد من أن المتغير ليس null
if ($products === null) {
    $products = [];
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تصفح المنتجات - بيبي هب</title>
    
    <!-- Schema.org markup for Product Collection -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "ItemList",
      "name": "منتجات مستلزمات الأطفال المستعملة",
      "description": "منتجات مستلزمات الأطفال المستعملة عالية الجودة بأسعار مناسبة في الرياض",
      "numberOfItems": "<?php echo $total_products; ?>",
      "itemListOrder": "Descending"
    }
    </script>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- AOS CSS -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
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
        
        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, var(--dark) 0%, #14444c 100%);
            color: white;
            padding: 80px 0 60px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" fill="%23ffffff" opacity="0.05"><polygon points="1000,100 1000,0 0,100"/></svg>');
            background-size: cover;
        }
        
        .page-header h1 {
            font-size: 3.5rem;
            margin-bottom: 20px;
            font-weight: 800;
            position: relative;
            background: linear-gradient(135deg, #fff, #e8f4f3);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .page-header p {
            font-size: 1.3rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
            position: relative;
        }
        
        /* Main Content */
        .products-section {
            padding: 40px 0 80px;
        }
        
        /* Filters Container */
        .filters-container {
            background: var(--white);
            border-radius: var(--border-radius);
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: var(--shadow);
            border: 1px solid var(--gray-light);
        }
        
        .search-box {
            position: relative;
            margin-bottom: 25px;
        }
        
        .search-box input {
            width: 100%;
            padding: 18px 60px 18px 20px;
            border: 2px solid var(--gray-light);
            border-radius: 50px;
            font-size: 1.1rem;
            background: var(--light);
            transition: var(--transition);
            font-weight: 500;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(78, 205, 196, 0.1);
            background: var(--white);
        }
        
        .search-box i {
            position: absolute;
            left: 25px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
            font-size: 1.2rem;
        }
        
        .filters-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-group label {
            margin-bottom: 8px;
            font-weight: 700;
            color: var(--dark);
            font-size: 0.95rem;
        }
        
        .filter-group select,
        .filter-group input {
            padding: 14px 16px;
            border: 2px solid var(--gray-light);
            border-radius: 12px;
            font-size: 1rem;
            background: var(--white);
            transition: var(--transition);
            font-weight: 500;
        }
        
        .filter-group select:focus,
        .filter-group input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(78, 205, 196, 0.1);
        }
        
        .price-range {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .price-range input {
            flex: 1;
        }
        
        .price-range span {
            color: var(--gray);
            font-weight: 600;
            white-space: nowrap;
        }
        
        .filter-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            flex-wrap: wrap;
        }
        
        /* Results Header */
        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 20px;
            background: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
        }
        
        .results-count {
            font-weight: 700;
            color: var(--dark);
            font-size: 1.1rem;
        }
        
        .sort-options {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .sort-options label {
            font-weight: 600;
            color: var(--dark);
        }
        
        .sort-options select {
            padding: 10px 15px;
            border: 2px solid var(--gray-light);
            border-radius: 10px;
            background: var(--white);
            font-weight: 500;
        }
        
        /* Products Grid */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
            margin-bottom: 50px;
        }
        
        .product-card {
            background: var(--white);
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid var(--gray-light);
            position: relative;
        }
        
        .product-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
            border-color: var(--primary);
        }
        
        .product-image {
            position: relative;
            height: 240px;
            overflow: hidden;
        }
        
        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }
        
        .product-card:hover .product-image img {
            transform: scale(1.05);
        }
        
        .product-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--primary);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 700;
            box-shadow: 0 4px 15px rgba(78, 205, 196, 0.3);
        }
        
        .product-actions {
            position: absolute;
            top: 15px;
            left: 15px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            opacity: 0;
            transform: translateX(-10px);
            transition: var(--transition);
        }
        
        .product-card:hover .product-actions {
            opacity: 1;
            transform: translateX(0);
        }
        
        .action-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: none;
            background: var(--white);
            color: var(--dark);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .action-btn:hover {
            background: var(--primary);
            color: white;
            transform: scale(1.1);
        }
        
        .product-content {
            padding: 25px;
        }
        
        .product-category {
            display: inline-block;
            background: var(--gray-light);
            color: var(--primary);
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 700;
            margin-bottom: 12px;
        }
        
        .product-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 10px;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .product-description {
            color: var(--gray);
            margin-bottom: 15px;
            line-height: 1.6;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .product-price {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 15px;
            background: linear-gradient(135deg, var(--primary), var(--dark));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .product-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--gray-light);
        }
        
        .product-location {
            display: flex;
            align-items: center;
            gap: 6px;
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .product-condition {
            background: var(--light);
            color: var(--dark);
            padding: 4px 10px;
            border-radius: 10px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .product-seller {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }
        
        .seller-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--dark));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.1rem;
        }
        
        .seller-info h4 {
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 4px;
        }
        
        .seller-rating {
            display: flex;
            align-items: center;
            gap: 5px;
            color: var(--gray);
            font-size: 0.85rem;
        }
        
        .seller-rating i {
            color: #FFD700;
        }
        
        /* Empty State */
        .empty-state {
            grid-column: 1 / -1;
            text-align: center;
            padding: 80px 20px;
            color: var(--gray);
        }
        
        .empty-state i {
            font-size: 5rem;
            margin-bottom: 25px;
            color: var(--gray-light);
        }
        
        .empty-state h3 {
            font-size: 1.8rem;
            margin-bottom: 15px;
            color: var(--dark);
        }
        
        .empty-state p {
            font-size: 1.1rem;
            max-width: 400px;
            margin: 0 auto;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-top: 50px;
        }
        
        .pagination-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 45px;
            height: 45px;
            border-radius: 12px;
            border: 2px solid var(--gray-light);
            background: var(--white);
            color: var(--dark);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }
        
        .pagination-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
            transform: translateY(-2px);
        }
        
        .pagination-btn.active {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }
        
        .pagination-btn.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        /* Footer */
        footer {
            background: linear-gradient(135deg, var(--dark) 0%, #14444c 100%);
            color: white;
            padding: 70px 0 30px;
            margin-top: 80px;
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 40px;
            margin-bottom: 50px;
        }
        
        .footer-column h3 {
            margin-bottom: 25px;
            position: relative;
            padding-bottom: 15px;
            font-size: 1.4rem;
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
        
        .footer-column p {
            line-height: 1.8;
            opacity: 0.9;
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
            transition: var(--transition);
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
            transition: var(--transition);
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
        
        /* Responsive Design */
        @media (max-width: 1200px) {
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            }
        }
        
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 20px;
            }
            
            nav ul {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .page-header h1 {
                font-size: 2.5rem;
            }
            
            .page-header p {
                font-size: 1.1rem;
            }
            
            .filters-row {
                grid-template-columns: 1fr;
            }
            
            .filter-actions {
                justify-content: center;
            }
            
            .results-header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .products-grid {
                grid-template-columns: 1fr;
            }
            
            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
            }
            
            .footer-column h3:after {
                right: 50%;
                transform: translateX(50%);
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 0 15px;
            }
            
            .page-header {
                padding: 60px 0 40px;
            }
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .filters-container {
                padding: 20px;
            }
            
            .product-content {
                padding: 20px;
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

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1 data-aos="fade-down">اكتشف منتجات الأطفال المستعملة</h1>
            <p data-aos="fade-down" data-aos-delay="200">أفضل المنتجات المستعملة عالية الجودة بأسعار مناسبة في الرياض</p>
        </div>
    </section>

    <!-- Products Section -->
    <main class="container">
        <section class="products-section">
            <!-- Filters and Search -->
            <div class="filters-container" data-aos="fade-up">
                <form method="GET" action="products.php" id="filterForm">
                    <div class="search-box">
                        <input type="text" name="search" placeholder="ابحث عن منتج معين..." value="<?php echo htmlspecialchars($search); ?>">
                        <i class="fas fa-search"></i>
                    </div>
                    
                    <div class="filters-row">
                        <div class="filter-group">
                            <label for="category">الفئة</label>
                            <select id="category" name="category">
                                <option value="">جميع الفئات</option>
                                <?php foreach($categories as $cat): ?>
                                    <option value="<?php echo $cat['name']; ?>" <?php echo $category == $cat['name'] ? 'selected' : ''; ?>>
                                        <?php echo $cat['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="condition">الحالة</label>
                            <select id="condition" name="condition">
                                <option value="">جميع الحالات</option>
                                <option value="جديد" <?php echo $condition == 'جديد' ? 'selected' : ''; ?>>جديد</option>
                                <option value="شبه جديد" <?php echo $condition == 'شبه جديد' ? 'selected' : ''; ?>>شبه جديد</option>
                                <option value="مستعمل" <?php echo $condition == 'مستعمل' ? 'selected' : ''; ?>>مستعمل</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="location">الموقع</label>
                            <select id="location" name="location">
                                <option value="">جميع المواقع</option>
                                <?php foreach($locations as $loc): ?>
                                    <option value="<?php echo $loc['neighborhood']; ?>" <?php echo $location == $loc['neighborhood'] ? 'selected' : ''; ?>>
                                        <?php echo $loc['neighborhood']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="sort">ترتيب حسب</label>
                            <select id="sort" name="sort">
                                <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>الأحدث أولاً</option>
                                <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>السعر: من الأقل للأعلى</option>
                                <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>السعر: من الأعلى للأقل</option>
                                <option value="popular" <?php echo $sort == 'popular' ? 'selected' : ''; ?>>الأكثر شيوعاً</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="filter-group">
                        <label>نطاق السعر (ر.س)</label>
                        <div class="price-range">
                            <input type="number" id="min_price" name="min_price" placeholder="الحد الأدنى" min="0" value="<?php echo $min_price > 0 ? $min_price : ''; ?>">
                            <span>إلى</span>
                            <input type="number" id="max_price" name="max_price" placeholder="الحد الأقصى" min="0" value="<?php echo $max_price < 999999 ? $max_price : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> تطبيق الفلاتر
                        </button>
                        <a href="products.php" class="btn btn-outline">
                            <i class="fas fa-redo"></i> إعادة التعيين
                        </a>
                    </div>
                </form>
            </div>

            <!-- Results Header -->
            <div class="results-header" data-aos="fade-up">
                <div class="results-count">
                    <i class="fas fa-box"></i>
                    عرض <?php echo count($products); ?> منتج من أصل <?php echo $total_products; ?>
                </div>
                <div class="sort-options">
                    <form method="GET" action="products.php" id="itemsPerPageForm" style="display: inline;">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                        <input type="hidden" name="condition" value="<?php echo htmlspecialchars($condition); ?>">
                        <input type="hidden" name="location" value="<?php echo htmlspecialchars($location); ?>">
                        <input type="hidden" name="min_price" value="<?php echo $min_price; ?>">
                        <input type="hidden" name="max_price" value="<?php echo $max_price; ?>">
                        <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
                        <label for="items_per_page">عدد العناصر:</label>
                        <select id="items_per_page" name="items_per_page" onchange="this.form.submit()">
                            <option value="12" <?php echo $items_per_page == 12 ? 'selected' : ''; ?>>12</option>
                            <option value="24" <?php echo $items_per_page == 24 ? 'selected' : ''; ?>>24</option>
                            <option value="36" <?php echo $items_per_page == 36 ? 'selected' : ''; ?>>36</option>
                            <option value="48" <?php echo $items_per_page == 48 ? 'selected' : ''; ?>>48</option>
                        </select>
                    </form>
                </div>
            </div>

            <!-- Products Grid -->
            <div class="products-grid" id="productsGrid">
                <?php if(count($products) > 0): ?>
                    <?php foreach($products as $product): ?>
                        <div class="product-card" data-aos="fade-up" data-category="<?php echo $product['category_name']; ?>" data-condition="<?php echo $product['condition']; ?>" data-price="<?php echo $product['price']; ?>">
                            <div class="product-image">
                                <img src=".//uploads/products/<?php echo $product['primary_image']; ?>">
                                <span class="product-badge"><?php echo $product['condition']; ?></span>
                                
                            </div>
                            <div class="product-content">
                                <span class="product-category"><?php echo $product['category_name']; ?></span>
                                <h3 class="product-title"><?php echo htmlspecialchars($product['title']); ?></h3>
                                <p class="product-description"><?php echo htmlspecialchars(mb_substr($product['description'], 0, 100)) . '...'; ?></p>
                                <div class="product-price"><?php echo number_format($product['price'], 0); ?> ر.س</div>
                                <div class="product-meta">
                                    <div class="product-location">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <span><?php echo $product['neighborhood'] ?: 'الرياض'; ?></span>
                                    </div>
                                    <span class="product-condition"><?php echo $product['condition']; ?></span>
                                </div>
                                <div class="product-seller">
                                    <div class="seller-avatar"><?php echo mb_substr($product['first_name'], 0, 1); ?></div>
                                    <div class="seller-info">
                                        <h4><?php echo $product['first_name'] . ' ' . $product['last_name']; ?></h4>
                                        <div class="seller-rating">
                                            <i class="fas fa-star"></i>
                                            <span><?php echo number_format($product['seller_rating'], 1); ?></span>
                                        </div>
                                    </div>
                                </div>
                                <a href="product-details.php?id=<?php echo $product['id']; ?>" class="btn btn-primary" style="width: 100%; margin-top: 15px;">
                                    <i class="fas fa-eye"></i> عرض التفاصيل
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-search"></i>
                        <h3>لم نعثر على منتجات</h3>
                        <p>جرب تعديل عوامل التصفية أو البحث عن شيء آخر</p>
                        <a href="products.php" class="btn btn-primary" style="margin-top: 20px;">
                            <i class="fas fa-redo"></i> عرض جميع المنتجات
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
            <div class="pagination" data-aos="fade-up">
                <?php if($page > 1): ?>
                    <a href="<?php echo buildPaginationUrl($page - 1); ?>" class="pagination-btn">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php else: ?>
                    <span class="pagination-btn disabled">
                        <i class="fas fa-chevron-right"></i>
                    </span>
                <?php endif; ?>

                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if($i == $page): ?>
                        <span class="pagination-btn active"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="<?php echo buildPaginationUrl($i); ?>" class="pagination-btn"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if($page < $total_pages): ?>
                    <a href="<?php echo buildPaginationUrl($page + 1); ?>" class="pagination-btn">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php else: ?>
                    <span class="pagination-btn disabled">
                        <i class="fas fa-chevron-left"></i>
                    </span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </section>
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
                        <li><a href="faqs.php"><i class="fas fa-angle-left"></i> الأسئلة الشائعة</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>التصنيفات</h3>
                    <ul>
                        <?php foreach($categories as $cat): ?>
                            <li><a href="products.php?category=<?php echo urlencode($cat['name']); ?>"><i class="fas fa-angle-left"></i> <?php echo $cat['name']; ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            
            <div class="copyright">
                <p>© 2025 منصة بيبي هب. جميع الحقوق محفوظة.</p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    
    <script>
        // Initialize AOS
        AOS.init({
            duration: 1000,
            once: true,
            offset: 100
        });

        // Auto-submit form when filters change
        document.addEventListener('DOMContentLoaded', function() {
            const filterForm = document.getElementById('filterForm');
            const filterSelects = filterForm.querySelectorAll('select');
            
            filterSelects.forEach(select => {
                select.addEventListener('change', function() {
                    filterForm.submit();
                });
            });
        });

        // باقي الـ JavaScript يبقى كما هو
        function toggleFavorite(productId) {
            // تنفيذ إضافة/إزالة من المفضلة
            console.log('Toggle favorite:', productId);
        }

        function quickView(productId) {
            // تنفيذ العرض السريع
            console.log('Quick view:', productId);
        }
    </script>
</body>
</html>

<?php
// دالة مساعدة لبناء روابط الترقيم
function buildPaginationUrl($page) {
    $params = $_GET;
    $params['page'] = $page;
    return 'products.php?' . http_build_query($params);
}
?>