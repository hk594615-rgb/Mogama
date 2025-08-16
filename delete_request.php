<?php
session_start();
require_once 'dbconnect.php'; // تأكد من أن المسار صحيح لملف الاتصال بقاعدة البيانات

// التحقق من أن المستخدم مسجل الدخول
if (!isset($_SESSION['user_id'])) {
    $_SESSION['delete_message'] = 'الرجاء تسجيل الدخول أولاً.';
    $_SESSION['delete_message_type'] = 'error-message';
    header('Location: auth_login.php');
    exit();
}

$user_id = $_SESSION['user_id']; // المستخدم الذي يحاول الحذف

// التحقق من أن الطلب أُرسل بطريقة POST وأن request_id موجود
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'])) {
    $request_id = filter_var($_POST['request_id'], FILTER_SANITIZE_NUMBER_INT);

    if (!is_numeric($request_id) || $request_id <= 0) {
        $_SESSION['delete_message'] = 'معرف الطلب غير صالح.';
        $_SESSION['delete_message_type'] = 'error-message';
        header('Location: track_status.php');
        exit();
    }

    // الخطوة الأمنية الهامة: التحقق من أن المستخدم الحالي هو صاحب الطلب
    // أو يمكن إضافة شرط إذا كان الدور 'admin' أو 'مدير عام' يمكنه الحذف
    $stmt = $conn->prepare("SELECT user_id FROM `worker_forms` WHERE id = ?");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $form_owner_data = $result->fetch_assoc();
    $stmt->close();

    if (!$form_owner_data) {
        $_SESSION['delete_message'] = 'الطلب غير موجود.';
        $_SESSION['delete_message_type'] = 'error-message';
    } elseif ($form_owner_data['user_id'] != $user_id) {
        // إذا كان المستخدم ليس صاحب الطلب، نمنعه من الحذف
        $_SESSION['delete_message'] = 'ليس لديك الصلاحية لحذف هذا الطلب.';
        $_SESSION['delete_message_type'] = 'error-message';
    } else {
        // الطلب موجود والمستخدم لديه الصلاحية للحذف
        $stmt = $conn->prepare("DELETE FROM `worker_forms` WHERE id = ?");
        $stmt->bind_param("i", $request_id);

        if ($stmt->execute()) {
            $_SESSION['delete_message'] = 'تم حذف الطلب بنجاح.';
            $_SESSION['delete_message_type'] = 'success-message';
        } else {
            $_SESSION['delete_message'] = 'حدث خطأ أثناء حذف الطلب: ' . $conn->error;
            $_SESSION['delete_message_type'] = 'error-message';
        }
        $stmt->close();
    }
} else {
    $_SESSION['delete_message'] = 'طلب غير صالح للحذف.';
    $_SESSION['delete_message_type'] = 'error-message';
}

$conn->close();
header('Location: track_status.php'); // إعادة التوجيه إلى صفحة تتبع الحالة
exit();
?>