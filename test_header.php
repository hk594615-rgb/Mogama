<?php
// test_header.php
// هذا الملف لا يجب أن يحتوي على أي مسافات بيضاء أو أسطر فارغة قبل هذا السطر.

// تفعيل عرض الأخطاء لضمان رؤية أي مشاكل
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
$_SESSION['debug_message'] = "تم التوجيه بنجاح من test_header.php!";

header("Location: debug_target.php");
exit();

// لا تضع علامة إغلاق ?> هنا على الإطلاق.