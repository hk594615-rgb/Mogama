<?php
session_start();
require_once 'dbconnect.php';

header('Content-Type: application/json');
$response = ['success' => false, 'message' => ''];

// التحقق من تسجيل الدخول
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    $response['message'] = 'Unauthorized access.';
    echo json_encode($response);
    exit();
}

// التحقق من أن المستخدم مدير موارد بشرية
if (($_SESSION['role'] ?? '') !== 'مدير الموارد البشرية') {
    $response['message'] = 'غير مصرح لك بحذف التعميمات.';
    echo json_encode($response);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $circular_id = filter_var($_POST['id'], FILTER_VALIDATE_INT);

    if ($circular_id === false || $circular_id <= 0) {
        $response['message'] = 'معرف تعميم غير صالح.';
        echo json_encode($response);
        exit();
    }

    if ($conn) {
        $stmt = $conn->prepare("DELETE FROM administrative_circulars WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $circular_id);
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $response['success'] = true;
                    $response['message'] = 'تم حذف التعميم بنجاح.';
                } else {
                    $response['message'] = 'لم يتم العثور على التعميم للحذف.';
                }
            } else {
                $response['message'] = 'خطأ في تنفيذ الحذف: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $response['message'] = 'خطأ في تحضير الاستعلام: ' . $conn->error;
        }
        $conn->close(); // أغلق الاتصال هنا بعد الانتهاء
    } else {
        $response['message'] = 'خطأ في الاتصال بقاعدة البيانات.';
    }
} else {
    $response['message'] = 'طلب غير صالح.';
}

echo json_encode($response);
?>