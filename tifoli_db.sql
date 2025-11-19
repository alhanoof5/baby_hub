-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 17, 2025 at 11:19 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `tifoli_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `addresses`
--

CREATE TABLE `addresses` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `district` varchar(100) NOT NULL,
  `street` text NOT NULL,
  `is_default` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `addresses`
--

INSERT INTO `addresses` (`id`, `user_id`, `phone_number`, `district`, `street`, `is_default`, `created_at`, `updated_at`) VALUES
(1, 6, '0569874365', 'الملز', 'شقة 14', 0, '2025-11-11 13:13:00', '2025-11-11 13:13:22');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`id`, `user_id`, `product_id`, `quantity`, `created_at`, `updated_at`) VALUES
(3, 2, 12, 4, '2025-10-26 18:54:30', '2025-10-26 18:55:48'),
(12, 1, 3, 6, '2025-11-17 07:54:26', '2025-11-17 08:00:04');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `icon`, `parent_id`, `created_at`) VALUES
(1, 'ملابس الأطفال', 'ملابس للأطفال بجميع الأعمار', 'fas fa-tshirt', NULL, '2025-09-21 18:17:43'),
(2, 'أحذية الأطفال', 'أحذية للأطفال بمختلف المقاسات', 'fas fa-shoe-prints', NULL, '2025-09-21 18:17:43'),
(3, 'ألعاب الأطفال', 'ألعاب تعليمية وترفيهية', 'fas fa-gamepad', NULL, '2025-09-21 18:17:43'),
(4, 'عربات الأطفال', 'عربات ومقاعد سيارات', 'fas fa-baby-carriage', NULL, '2025-09-21 18:17:43'),
(5, 'أثاث الأطفال', 'أسرة وخزانات وأثاث غرف الأطفال', 'fas fa-bed', NULL, '2025-09-21 18:17:43'),
(6, 'مستلزمات الرضاعة', 'كل ما يخص الرضاعة والأطفال الرضع', 'fas fa-baby', NULL, '2025-09-21 18:17:43'),
(7, 'ملابس بنات', 'ملابس خاصة بالبنات', 'fas fa-female', NULL, '2025-09-21 18:17:43'),
(8, 'ملابس أولاد', 'ملابس خاصة بالأولاد', 'fas fa-male', 1, '2025-09-21 18:17:43'),
(9, 'ألعاب تعليمية', 'ألعاب تنمي مهارات الأطفال', 'fas fa-puzzle-piece', 3, '2025-09-21 18:17:43'),
(10, 'ألعاب إلكترونية', 'ألعاب إلكترونية وأجهزة تعليمية', 'fas fa-tablet-alt', 3, '2025-09-21 18:17:43');

-- --------------------------------------------------------

--
-- Table structure for table `conversations`
--

CREATE TABLE `conversations` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `last_message` text DEFAULT NULL,
  `last_message_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `conversations`
--

INSERT INTO `conversations` (`id`, `product_id`, `buyer_id`, `seller_id`, `last_message`, `last_message_at`, `created_at`) VALUES
(1, 1, 2, 1, NULL, '2025-10-21 12:22:08', '2025-10-21 12:10:23'),
(2, 12, 2, 4, NULL, '2025-10-26 18:54:56', '2025-10-26 18:54:44'),
(3, 1, 6, 1, 'تم إنشاء طلب جديد. تفاصيل التسليم: الرياض-الملز - 2025-11-18 12:00', '2025-11-08 23:58:15', '2025-11-08 23:35:45'),
(4, 2, 6, 2, 'تم إنشاء طلب جديد. تفاصيل التسليم: الرياض-الملز - 2025-11-18 12:00', '2025-11-09 00:15:28', '2025-11-09 00:11:29'),
(5, 3, 6, 3, 'تم إنشاء طلب جديد. تفاصيل التسليم: الرياض-الملز - 2025-11-13 12:00', '2025-11-11 10:05:08', '2025-11-11 10:05:08'),
(6, 4, 6, 4, 'تم إنشاء طلب جديد. تفاصيل التسليم: الملز - شقة 14 - 2025-11-13 12:00', '2025-11-11 17:30:38', '2025-11-11 17:30:38'),
(7, 15, 6, 3, 'تم إنشاء طلب جديد. تفاصيل التسليم: الملز - شقة 14 - 2025-11-19 12:05', '2025-11-11 18:44:59', '2025-11-11 18:44:59');

-- --------------------------------------------------------

--
-- Table structure for table `faqs`
--

CREATE TABLE `faqs` (
  `id` int(11) NOT NULL,
  `question` text NOT NULL,
  `answer` text NOT NULL,
  `category` varchar(100) NOT NULL,
  `order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `faqs`
--

INSERT INTO `faqs` (`id`, `question`, `answer`, `category`, `order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'كيف يمكنني التسجيل في المنصة؟', 'يمكنك التسجيل في المنصة عن طريق النقر على زر \"إنشاء حساب\" وملء المعلومات المطلوبة مثل الاسم والبريد الإلكتروني وكلمة المرور.', 'الحساب', 1, 1, '2025-11-09 06:01:19', '2025-11-09 06:01:19'),
(2, 'كيف يمكنني إضافة منتج للبيع؟', 'بعد تسجيل الدخول، انقر على زر \"إضافة منتج جديد\" في لوحة التحكم واملأ معلومات المنتج مع رفع الصور.', 'البيع', 1, 1, '2025-11-09 06:01:19', '2025-11-09 06:01:19'),
(3, 'ما هي سياسة الإرجاع في المنصة؟', 'يمكنك إرجاع المنتج خلال 3 أيام من استلامه إذا كان لا يتطابق مع الوصف المذكور في الإعلان.', 'المشتريات', 1, 1, '2025-11-09 06:01:19', '2025-11-09 06:01:19'),
(4, 'كيف أتواصل مع البائع؟', 'يمكنك التواصل مع البائع من خلال نظام الدردشة المباشر بعد النقر على زر \"التواصل مع البائع\" في صفحة المنتج.', 'التواصل', 1, 1, '2025-11-09 06:01:19', '2025-11-09 06:01:19'),
(5, 'هل يمكنني التفاوض على السعر؟', 'نعم، بعض المنتجات تكون قابلة للتفاوض. يمكنك معرفة ذلك من خلال وجود علامة \"السعر قابل للتفاوض\" في صفحة المنتج.', 'البيع', 2, 1, '2025-11-09 06:01:19', '2025-11-09 06:01:19'),
(6, 'ما هي طرق الدفع المتاحة؟', 'نحن نقدم حالياً نظام الدفع عند الاستلام (كاش) فقط لجميع المعاملات.', 'المدفوعات', 1, 1, '2025-11-09 06:01:19', '2025-11-09 06:01:19'),
(7, 'كيف يمكنني حذف حسابي؟', 'يمكنك حذف حسابك من خلال صفحة الإعدادات في لوحة التحكم، مع العلم أن هذه العملية غير reversible.', 'الحساب', 2, 1, '2025-11-09 06:01:19', '2025-11-09 06:01:19'),
(8, 'هل توجد رسوم على البيع في المنصة؟', 'لا، المنصة مجانية تماماً للبائعين والمشترين ولا توجد أي رسوم خفية.', 'البيع', 3, 1, '2025-11-09 06:01:19', '2025-11-09 06:01:19'),
(9, 'كيف أضمن جودة المنتجات؟', 'نحن نشجع المستخدمين على تقييم بعضهم البعض بعد كل عملية بيع، كما يمكنك طلب صور إضافية قبل الشراء.', 'الجودة', 1, 1, '2025-11-09 06:01:19', '2025-11-09 06:01:19'),
(10, 'ماذا أفعل إذا لم أستلم المنتج؟', 'يمكنك التواصل مع البائع عبر نظام الدردشة، وإذا لم تحصل على رد يمكنك التواصل مع دعم العملاء.', 'المشتريات', 2, 1, '2025-11-09 06:01:19', '2025-11-09 06:01:19');

-- --------------------------------------------------------

--
-- Table structure for table `favorites`
--

CREATE TABLE `favorites` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `conversation_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `conversation_id`, `sender_id`, `message`, `is_read`, `created_at`) VALUES
(1, 1, 2, 'fjfhuyf', 0, '2025-10-21 12:11:59'),
(2, 1, 1, 'hello world', 1, '2025-10-21 12:18:40'),
(3, 1, 2, 'hello world', 0, '2025-10-21 12:22:08'),
(4, 2, 2, 'hello world', 0, '2025-10-26 18:54:56'),
(5, 3, 6, 'تم إنشاء طلب جديد. تفاصيل التسليم: الرياض-الملز - 2025-11-18 12:00', 0, '2025-11-08 23:35:45'),
(6, 3, 6, 'حسنا', 0, '2025-11-08 23:58:14'),
(7, 4, 6, 'تم إنشاء طلب جديد. تفاصيل التسليم: الرياض-الملز - 2025-11-18 12:00', 1, '2025-11-09 00:11:30'),
(8, 4, 2, 'حسنا', 1, '2025-11-09 00:15:28'),
(9, 5, 6, 'تم إنشاء طلب جديد. تفاصيل التسليم: الرياض-الملز - 2025-11-13 12:00', 1, '2025-11-11 10:05:08'),
(10, 6, 6, 'تم إنشاء طلب جديد. تفاصيل التسليم: الملز - شقة 14 - 2025-11-13 12:00', 0, '2025-11-11 17:30:38'),
(11, 7, 6, 'تم إنشاء طلب جديد. تفاصيل التسليم: الملز - شقة 14 - 2025-11-19 12:05', 0, '2025-11-11 18:44:59');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('message','sale','favorite','system') NOT NULL,
  `related_id` int(11) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `token` varchar(10) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(4) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `user_id`, `email`, `token`, `expires_at`, `used`, `created_at`) VALUES
(9, 1, 'qasemabdullah97@gmail.com', '980783', '2025-11-17 00:39:50', 1, '2025-11-16 22:39:50');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `original_price` decimal(10,2) DEFAULT NULL,
  `condition` enum('جديد','شبه جديد','مستعمل') NOT NULL,
  `status` enum('متوفر','محجوز','مباع') DEFAULT 'متوفر',
  `city` varchar(50) DEFAULT 'الرياض',
  `neighborhood` varchar(100) DEFAULT NULL,
  `view_count` int(11) DEFAULT 0,
  `is_negotiable` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `seller_id`, `category_id`, `title`, `description`, `price`, `original_price`, `condition`, `status`, `city`, `neighborhood`, `view_count`, `is_negotiable`, `created_at`, `updated_at`) VALUES
(1, 1, 7, 'بدلة بنات شتوية ماركة ZARA', 'بدلة شتوية جميلة للبنات مقاس 4 سنوات، ماركة ZARA أصلية، حالة ممتازة', 85.00, 200.00, 'شبه جديد', 'متوفر', 'الرياض', 'الملز', 35, 1, '2025-10-20 11:26:04', '2025-11-17 08:01:36'),
(2, 2, 1, 'ملابس أولاد كاملة مقاس 6 سنوات', 'مجموعة ملابس أولاد شتوية كاملة (بنطلون + بلوزة + جاكيت)، مقاس 6 سنوات', 120.00, 300.00, 'شبه جديد', 'متوفر', 'الرياض', 'النخيل', 3, 1, '2025-10-20 11:26:04', '2025-11-17 07:48:12'),
(3, 3, 9, 'لعبة ليغو تعليمية للأطفال', 'مجموعة ليغو تعليمية للأطفال من عمر 3-6 سنوات، كاملة القطع بدون نقص', 65.00, 150.00, 'شبه جديد', 'متوفر', 'الرياض', 'اليرموك', 7, 0, '2025-10-20 11:26:04', '2025-11-17 07:54:20'),
(4, 4, 10, 'تابلت تعليمي للأطفال بالعربية', 'تابلت تعليمي للأطفال مع 50 نشاط تعليمي باللغة العربية، شاشة 7 بوصة', 90.00, 250.00, 'جديد', 'متوفر', 'الرياض', 'الشفا', 3, 1, '2025-10-20 11:26:04', '2025-11-16 23:12:38'),
(5, 1, 4, 'عربة أطفال ماركة Chicco', 'عربة أطفال ماركة Chicco موديل 2022، قابلة للطي، حالة ممتازة', 400.00, 900.00, 'شبه جديد', 'متوفر', 'الرياض', 'الملز', 1, 1, '2025-10-20 11:26:04', '2025-11-11 18:40:23'),
(6, 2, 4, 'كرسي سيارة للأطفال', 'كرسي أطفال للسيارة مناسب من عمر 1-4 سنوات، مضمون وأمن', 180.00, 400.00, 'مستعمل', 'متوفر', 'الرياض', 'النخيل', 0, 0, '2025-10-20 11:26:04', '2025-10-20 11:26:04'),
(7, 3, 5, 'سرير أطفال خشبي مع مرتبة', 'سرير أطفال خشبي عالي الجودة مع مرتبة صحية، مناسب من 2-6 سنوات', 350.00, 700.00, 'شبه جديد', 'متوفر', 'الرياض', 'اليرموك', 2, 1, '2025-10-20 11:26:04', '2025-11-17 10:05:29'),
(8, 4, 5, 'خزانة ملابس أطفال', 'خزانة ملابس أطفال 3 أدراج، لون أبيض، حالة جيدة جدا', 220.00, 500.00, 'مستعمل', 'متوفر', 'الرياض', 'الشفا', 0, 1, '2025-10-20 11:26:04', '2025-10-20 11:26:04'),
(9, 1, 6, 'مضخة حليب كهربائية', 'مضخة حليب كهربائية ماركة Medela، مع جميع الملحقات، شبه جديدة', 250.00, 600.00, 'شبه جديد', 'متوفر', 'الرياض', 'الملز', 0, 0, '2025-10-20 11:26:04', '2025-10-20 11:26:04'),
(10, 2, 6, 'عربة مشي للأطفال', 'عربة مشي للأطفال مع ألعاب موسيقية، مناسبة من 6-18 شهر', 95.00, 200.00, 'مستعمل', 'متوفر', 'الرياض', 'النخيل', 0, 1, '2025-10-20 11:26:04', '2025-10-20 11:26:04'),
(11, 3, 2, 'حذاء أولاد رياضي مقاس 28', 'حذاء أولاد رياضي ماركة Nike، مقاس 28، لون أزرق، جديد بالكرتون', 60.00, 120.00, 'جديد', 'متوفر', 'الرياض', 'اليرموك', 0, 0, '2025-10-20 11:26:04', '2025-10-20 11:26:04'),
(12, 4, 2, 'صنادل بنات مع بريق', 'صنادل بنات جميلة مع بريق لامع، مقاس 26، مناسبة للصيف', 35.00, 80.00, 'شبه جديد', 'متوفر', 'الرياض', 'الشفا', 2, 1, '2025-10-20 11:26:04', '2025-10-26 18:55:24'),
(13, 1, 7, 'فساتين بنات لحفلات', '3 فساتين بنات لحفلات وأعياد، مقاسات مختلفة (3-5 سنوات)', 150.00, 350.00, 'شبه جديد', 'متوفر', 'الرياض', 'الملز', 0, 1, '2025-10-20 11:26:04', '2025-10-20 11:26:04'),
(14, 2, 8, 'بدلة أولاد رسمية', 'بدلة أولاد رسمية للمناسبات، مقاس 5 سنوات، لون أسود', 75.00, 180.00, 'مستعمل', 'متوفر', 'الرياض', 'النخيل', 0, 0, '2025-10-20 11:26:04', '2025-10-20 11:26:04'),
(15, 3, 9, 'مكعبات بناء خشبية', 'مجموعة مكعبات بناء خشبية تعليمية، 100 قطعة، ألوان متنوعة', 45.00, 100.00, 'شبه جديد', 'محجوز', 'الرياض', 'اليرموك', 9, 1, '2025-10-20 11:26:04', '2025-11-11 18:44:59'),
(16, 4, 10, 'ساعة ذكية للأطفال', 'ساعة ذكية للأطفال مع نظام تتبع واتصال، لون وردي', 120.00, 300.00, 'جديد', 'متوفر', 'الرياض', 'الشفا', 0, 0, '2025-10-20 11:26:04', '2025-10-20 11:26:04');

-- --------------------------------------------------------

--
-- Table structure for table `product_images`
--

CREATE TABLE `product_images` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `image_url` varchar(255) NOT NULL,
  `is_primary` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_images`
--

INSERT INTO `product_images` (`id`, `product_id`, `image_url`, `is_primary`, `created_at`) VALUES
(1, 1, 'a1.png', 1, '2025-10-20 11:49:14'),
(2, 1, 'a2.png', 0, '2025-10-20 11:49:14'),
(3, 2, 'b1.png', 1, '2025-10-20 11:49:14'),
(5, 3, 'c1.png', 1, '2025-10-20 11:49:14'),
(6, 3, 'c2.png', 0, '2025-10-20 11:49:14'),
(7, 4, 'd1.png', 1, '2025-10-20 11:49:14'),
(8, 5, 'e1.png', 1, '2025-10-20 11:49:14'),
(9, 5, 'e2.png', 0, '2025-10-20 11:49:14'),
(10, 6, 'f1.png', 1, '2025-10-20 11:49:14'),
(11, 7, 'g1.png', 1, '2025-10-20 11:49:14'),
(12, 7, 'g2.png', 0, '2025-10-20 11:49:14'),
(13, 8, 'h1.png', 1, '2025-10-20 11:49:14'),
(14, 9, 'i1.png', 1, '2025-10-20 11:49:14'),
(15, 10, 'j1.png', 1, '2025-10-20 11:49:14'),
(16, 11, 'k1.png', 1, '2025-10-20 11:49:14'),
(17, 12, 'l1.png', 1, '2025-10-20 11:49:14'),
(18, 13, 'm1.png', 1, '2025-10-20 11:49:14'),
(19, 14, 'n1.png', 1, '2025-10-20 11:49:14'),
(20, 15, 'o1.png', 1, '2025-10-20 11:49:14'),
(21, 16, 'p1.png', 1, '2025-10-20 11:49:14'),
(30, 2, 'b2.png', 0, '2025-11-11 09:39:34');

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` int(11) NOT NULL,
  `reporter_id` int(11) NOT NULL,
  `reported_user_id` int(11) DEFAULT NULL,
  `reported_product_id` int(11) DEFAULT NULL,
  `type` enum('user','product','message') NOT NULL,
  `reason` text NOT NULL,
  `status` enum('pending','resolved','dismissed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `resolved_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `sale_id` int(11) NOT NULL,
  `reviewer_id` int(11) NOT NULL,
  `reviewed_user_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `sale_id`, `reviewer_id`, `reviewed_user_id`, `rating`, `comment`, `created_at`) VALUES
(1, 3, 6, 3, 4, '', '2025-11-11 18:06:57');

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `sale_price` decimal(10,2) NOT NULL,
  `status` enum('مكتمل','ملغي','في الانتظار') DEFAULT 'في الانتظار',
  `meeting_location` varchar(255) DEFAULT NULL,
  `meeting_time` datetime DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `payment_method` enum('نقدي','تحويل بنكي','بطاقة ائتمان') DEFAULT 'نقدي',
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `product_id`, `seller_id`, `buyer_id`, `sale_price`, `status`, `meeting_location`, `meeting_time`, `completed_at`, `created_at`, `payment_method`, `notes`) VALUES
(1, 1, 1, 6, 85.00, 'في الانتظار', 'الرياض-الملز', '2025-11-18 12:00:00', NULL, '2025-11-08 23:35:45', 'نقدي', NULL),
(2, 2, 2, 6, 120.00, 'في الانتظار', 'الرياض-الملز', '2025-11-18 12:00:00', NULL, '2025-11-09 00:11:29', 'نقدي', NULL),
(3, 3, 3, 6, 65.00, 'مكتمل', 'الرياض-الملز', '2025-11-13 12:00:00', NULL, '2025-11-11 10:05:08', 'نقدي', NULL),
(4, 4, 4, 6, 180.00, 'في الانتظار', 'الملز - شقة 14', '2025-11-13 12:00:00', NULL, '2025-11-11 17:30:38', 'نقدي', NULL),
(5, 15, 3, 6, 45.00, 'في الانتظار', 'الملز - شقة 14', '2025-11-19 12:05:00', NULL, '2025-11-11 18:44:59', 'نقدي', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `avatar_url` varchar(255) DEFAULT NULL,
  `city` varchar(50) DEFAULT 'الرياض',
  `neighborhood` varchar(100) DEFAULT NULL,
  `is_verified` tinyint(1) DEFAULT 0,
  `verification_code` varchar(10) DEFAULT NULL,
  `rating` decimal(3,2) DEFAULT 5.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `first_name`, `last_name`, `email`, `phone`, `password_hash`, `avatar_url`, `city`, `neighborhood`, `is_verified`, `verification_code`, `rating`, `created_at`, `updated_at`) VALUES
(1, 'يوسف', 'احمد', 'qasemabdullah97@gmail.com', '09661234567', '$2y$10$aAbImtf914ou2uZpHJY3Puck4nhCWrkmgkBfrtrYE.bopmiz/0FQm', NULL, 'الرياض', 'sjhsis', 1, '560326', 5.00, '2025-09-21 18:28:30', '2025-11-16 22:43:31'),
(2, 'أحمد', 'الغامدي', 'ahmed@example.com', '0551234567', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'uploads/avatars/avatar_2_1761490668.jpeg', 'جدة', 'الملز', 1, NULL, 4.80, '2025-10-20 11:23:31', '2025-10-26 14:58:08'),
(3, 'فاطمة', 'العتيبي', 'fatima@example.com', '0557654321', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 'الرياض', 'النخيل', 1, NULL, 4.90, '2025-10-20 11:23:31', '2025-10-20 11:23:31'),
(4, 'محمد', 'السليم', 'mohammed@example.com', '0551112233', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 'الرياض', 'اليرموك', 1, NULL, 4.70, '2025-10-20 11:23:31', '2025-10-20 11:23:31'),
(5, 'نورة', 'الفهيد', 'nora@example.com', '0554445566', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 'الرياض', 'الشفا', 1, NULL, 5.00, '2025-10-20 11:23:31', '2025-10-20 11:23:31'),
(6, 'يوسف', 'احمد', 'qa@gmail.com', '966511234567', '$2y$10$kXAeuoQrynaW93bdIUxv.Ok7ImVxIfx2gFIoCNL9FuSFXL1D0tB8.', NULL, 'الرياض', 'الملز', 0, '430847', 5.00, '2025-10-26 09:38:25', '2025-11-11 09:32:10');

-- --------------------------------------------------------

--
-- Table structure for table `user_addresses`
--

CREATE TABLE `user_addresses` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `recipient_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `city` varchar(50) DEFAULT 'الرياض',
  `neighborhood` varchar(100) NOT NULL,
  `street` varchar(255) DEFAULT NULL,
  `building_number` varchar(50) DEFAULT NULL,
  `additional_info` text DEFAULT NULL,
  `is_default` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_addresses`
--

INSERT INTO `user_addresses` (`id`, `user_id`, `title`, `recipient_name`, `phone`, `city`, `neighborhood`, `street`, `building_number`, `additional_info`, `is_default`, `created_at`, `updated_at`) VALUES
(1, 1, 'المنزل', 'أحمد محمد', '0551234567', 'الرياض', 'الملز', 'شارع الملك فهد', 'مبنى 123', NULL, 1, '2025-11-08 23:34:32', '2025-11-08 23:34:32'),
(2, 1, 'العمل', 'أحمد محمد', '0557654321', 'الرياض', 'الرياض', 'شارع العليا', 'مبنى 456', NULL, 0, '2025-11-08 23:34:32', '2025-11-08 23:34:32');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `addresses`
--
ALTER TABLE `addresses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_cart_item` (`user_id`,`product_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_parent_id` (`parent_id`);

--
-- Indexes for table `conversations`
--
ALTER TABLE `conversations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_product_id` (`product_id`),
  ADD KEY `idx_buyer_id` (`buyer_id`),
  ADD KEY `idx_seller_id` (`seller_id`);

--
-- Indexes for table `faqs`
--
ALTER TABLE `faqs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_order` (`order`),
  ADD KEY `idx_active` (`is_active`);

--
-- Indexes for table `favorites`
--
ALTER TABLE `favorites`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_favorite` (`user_id`,`product_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_product_id` (`product_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_conversation_id` (`conversation_id`),
  ADD KEY `idx_sender_id` (`sender_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_is_read` (`is_read`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_email_token` (`email`,`token`),
  ADD KEY `idx_expires` (`expires_at`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_seller_id` (`seller_id`),
  ADD KEY `idx_category_id` (`category_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_city` (`city`);
ALTER TABLE `products` ADD FULLTEXT KEY `ft_title_description` (`title`,`description`);

--
-- Indexes for table `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_product_id` (`product_id`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reporter_id` (`reporter_id`),
  ADD KEY `reported_user_id` (`reported_user_id`),
  ADD KEY `reported_product_id` (`reported_product_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_review` (`sale_id`,`reviewer_id`),
  ADD KEY `reviewer_id` (`reviewer_id`),
  ADD KEY `idx_reviewed_user_id` (`reviewed_user_id`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `idx_seller_id` (`seller_id`),
  ADD KEY `idx_buyer_id` (`buyer_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_city` (`city`);

--
-- Indexes for table `user_addresses`
--
ALTER TABLE `user_addresses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `addresses`
--
ALTER TABLE `addresses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `conversations`
--
ALTER TABLE `conversations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `faqs`
--
ALTER TABLE `faqs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `favorites`
--
ALTER TABLE `favorites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `user_addresses`
--
ALTER TABLE `user_addresses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `addresses`
--
ALTER TABLE `addresses`
  ADD CONSTRAINT `addresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `categories_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `conversations`
--
ALTER TABLE `conversations`
  ADD CONSTRAINT `conversations_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `conversations_ibfk_2` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `conversations_ibfk_3` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `favorites`
--
ALTER TABLE `favorites`
  ADD CONSTRAINT `favorites_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `favorites_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `products_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `product_images_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reports_ibfk_2` FOREIGN KEY (`reported_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reports_ibfk_3` FOREIGN KEY (`reported_product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`reviewed_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sales_ibfk_2` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sales_ibfk_3` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_addresses`
--
ALTER TABLE `user_addresses`
  ADD CONSTRAINT `user_addresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
