<?php
session_start();
require_once 'dbconnect.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: auth_login.php');
    exit();
}

// جلب دور المستخدم للاستخدام في التحقق من الصلاحيات (اختياري)
$user_role = $_SESSION['role'] ?? 'غير محدد';

// مثال: فقط المدير العام ومدير HR يمكنهما حذف الشهادات
if ($user_role !== 'المدير العام' && $user_role !== 'مدير hr') {
    $_SESSION['error_message'] = "ليس لديك الصلاحية لحذف الشهادات.";
    header('Location: dashboard.php');
    exit();
}

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = $_GET['id'];

    if ($conn) {
        $stmt = $conn->prepare("DELETE FROM certificates WHERE id = ?");
        
        if ($stmt === false) {
            $_SESSION['error_message'] = "خطأ في تهيئة استعلام الحذف: " . $conn->error;
        } else {
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "تم حذف الشهادة بنجاح.";
            } else {
                $_SESSION['error_message'] = "خطأ في حذف الشهادة: " . $stmt->error;
            }
            $stmt->close();
        }
    } else {
        $_SESSION['error_message'] = "خطأ: لا يوجد اتصال بقاعدة البيانات.";
    }
} else {
    $_SESSION['error_message'] = "لم يتم تحديد شهادة للحذف.";
}

header('Location: certificates.php'); // إعادة التوجيه إلى صفحة عرض الشهادات
exit();
?>