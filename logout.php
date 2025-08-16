<?php
session_start();
require_once 'dbconnect.php'; // تأكد من أن هذا الملف موجود وبه الاتصال بقاعدة البيانات ($conn)

// التحقق مما إذا كان المستخدم مسجلاً الدخول
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];

    // ----------------------------------------------------------------
    // تحديث حالة is_online إلى 0 (غير متصل) في قاعدة البيانات لعمود المستخدم
    $update_online_stmt = $conn->prepare("UPDATE users SET is_online = 0 WHERE id = ?");
    if ($update_online_stmt === false) {
        error_log("خطأ في تهيئة استعلام تحديث حالة الاتصال عند تسجيل الخروج: " . htmlspecialchars($conn->error));
    } else {
        $update_online_stmt->bind_param("i", $user_id);
        $update_online_stmt->execute();
        $update_online_stmt->close();
    }
    // ----------------------------------------------------------------
}

// تدمير جميع متغيرات الجلسة
$_SESSION = array();

// إذا كان سيتم استخدام ملف تعريف الارتباط الخاص بالجلسة، فقم بحذفه أيضًا.
// ملاحظة: سيؤدي هذا إلى تدمير الجلسة، وليس فقط بيانات الجلسة!
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// تدمير الجلسة
session_destroy();

// إعادة التوجيه إلى صفحة تسجيل الدخول بعد تسجيل الخروج بنجاح
header("Location: login.php");
exit();
?>