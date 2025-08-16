<?php
// EMOP/admin_index.php

// 1. تعريف المتغيرات الأولية
$page_title = "لوحة التحكم الرئيسية";

// 2. تضمين ملف الاتصال بقاعدة البيانات
require_once 'config/dbconnect.php';

// 3. بدء الجلسة (إذا لم تكن قد بدأت بالفعل)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 4. التحقق من تسجيل الدخول وإعادة التوجيه إذا لم يكن المستخدم مسجلاً
if (!isset($_SESSION['user_id'])) {
    header("Location: auth_login.php");
    exit();
}

// 5. *** المكان الصحيح لعبارة 'use' ***
// يجب أن تكون هنا في النطاق العام للملف.
// تأكد أن هذا الجزء موجود فقط إذا كنت قد قمت بتثبيت Composer ومكتبة UmalquraCalendar.
// إذا لم تكن تستخدمها، يمكنك حذف هذا السطر بالكامل مع كتلة الـ if الشرطية الخاصة بالتاريخ الهجري.
if (file_exists('vendor/autoload.php')) {
    require_once 'vendor/autoload.php';
    use Smaragd\UmalquraCalendar\UmalquraCalendar; // <--- هذا هو السطر المهم الذي يسبب الخطأ إذا كان في غير مكانه
    $ummalqura_loaded = true; // نضع هذا المتغير هنا ليكون متاحاً في try-catch
} else {
    $ummalqura_loaded = false;
}
// **********************************

// 6. استرجاع معلومات المستخدم والتاريخ الميلادي
$full_name = htmlspecialchars($_SESSION['full_name'] ?? 'مستخدم');
$gregorian_date_time = date('Y-m-d H:i:s');

// 7. منطق جلب التاريخ الهجري (يعتمد على وجود المكتبة)
$full_hijri_date = 'التاريخ الهجري غير متاح';
if ($ummalqura_loaded) { // نستخدم المتغير ummalqura_loaded للتحقق
    try {
        $ummalqura = new UmalquraCalendar();
        $gregorian_year = date('Y');
        $gregorian_month = date('m');
        $gregorian_day = date('d');
        $hijri_date_ummalqura = $ummalqura->gregorianToHijri($gregorian_year, $gregorian_month, $gregorian_day);
        $hijri_months_arabic = [
            1 => "محرم", 2 => "صفر", 3 => "ربيع الأول", 4 => "ربيع الثاني",
            5 => "جمادى الأولى", 6 => "جمادى الآخرة", 7 => "رجب", 8 => "شعبان",
            9 => "رمضان", 10 => "شوال", 11 => "ذو القعدة", 12 => "ذو الحجة"
        ];
        $full_hijri_date = $hijri_date_ummalqura['day'] . ' ' . $hijri_months_arabic[$hijri_date_ummalqura['month']] . ' ' . $hijri_date_ummalqura['year'] . ' هـ';
    } catch (Exception $e) {
        // يمكنك تسجيل الخطأ هنا (اختياري)
        $full_hijri_date = 'خطأ في جلب التاريخ الهجري: ' . $e->getMessage();
    }
}

// 8. جلب عدد المستخدمين
$total_users = 0;
$result_users = $conn->query("SELECT COUNT(*) AS total_users FROM users");
if ($result_users) {
    $data_users = $result_users->fetch_assoc();
    $total_users = $data_users['total_users'];
}
$conn->close(); // أغلق الاتصال هنا بعد جلب البيانات

// 9. تحديد الصفحة الحالية للقائمة الجانبية
$current_page = 'admin_index.php';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - لوحة تحكم EMOP</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="admin-layout">
        <div class="admin-sidebar">
            <h2>لوحة تحكم EMOP</h2>
            <ul>
                <li><a href="admin_index.php" class="<?php echo ($current_page == 'admin_index.php') ? 'active' : ''; ?>">لوحة التحكم الرئيسية</a></li>
                <li><a href="admin_users.php" class="<?php echo ($current_page == 'admin_users.php') ? 'active' : ''; ?>">إدارة المستخدمين</a></li>
                <li><a href="auth_logout.php">تسجيل الخروج</a></li>
            </ul>
        </div>
        <div class="admin-content">
            <div class="admin-header">
                <div class="user-info">
                    مرحباً بك، <?php echo $full_name; ?>
                </div>
                <div class="date-info">
                    التاريخ الميلادي: <span id="gregorian-date-time"><?php echo $gregorian_date_time; ?></span><br>
                    التاريخ الهجري: <span id="hijri-date"><?php echo $full_hijri_date; ?></span>
                </div>
            </div>
            <script>
                function updateGregorianDateTime() {
                    const now = new Date();
                    const options = {
                        year: 'numeric', month: '2-digit', day: '2-digit',
                        hour: '2-digit', minute: '2-digit', second: '2-digit',
                        hour12: false
                    };
                    document.getElementById('gregorian-date-time').textContent = now.toLocaleString('sv-SE', options);
                }
                setInterval(updateGregorianDateTime, 1000);
                updateGregorianDateTime();
            </script>

            <div class="container">
                <h1>لوحة التحكم</h1>
                <p>مرحباً بك في لوحة تحكم نظام إدارة المحتوى.</p>

                <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-top: 20px;">
                    <div class="stat-box" style="background-color: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 0 8px rgba(0,0,0,0.05); text-align: center;">
                        <h3>إجمالي المستخدمين</h3>
                        <p style="font-size: 2em; font-weight: bold; margin-bottom: 0; color: #333;"><?php echo $total_users; ?></p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</body>
</html>