<?php
session_start();
require_once 'dbconnect.php'; // تأكد من وجود ملف الاتصال بقاعدة البيانات

header('Content-Type: application/json');
$response = ['success' => false, 'message' => ''];

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'غير مصرح لك.';
    echo json_encode($response);
    exit();
}

$circularId = filter_input(INPUT_POST, 'circular_id', FILTER_VALIDATE_INT);

if (!$circularId) {
    $response['message'] = 'معرف التعميم غير صالح.';
    echo json_encode($response);
    exit();
}

// تهيئة مصفوفة لتتبع التعاميم التي تمت مشاهدتها في هذه الجلسة إذا لم تكن موجودة
if (!isset($_SESSION['viewed_circulars'])) {
    $_SESSION['viewed_circulars'] = [];
}

// التحقق مما إذا كان هذا التعميم قد تمت مشاهدته بالفعل في الجلسة الحالية
if (!in_array($circularId, $_SESSION['viewed_circulars'])) {
    // تحديث عمود views_count في قاعدة البيانات
    $stmt = $conn->prepare("UPDATE administrative_circulars SET views_count = views_count + 1 WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $circularId);
        if ($stmt->execute()) {
            $_SESSION['viewed_circulars'][] = $circularId; // إضافة التعميم إلى الجلسة
            $response['success'] = true;
            $response['message'] = 'تم تحديث عدد المشاهدات بنجاح.';
        } else {
            $response['message'] = 'خطأ في تحديث قاعدة البيانات: ' . $stmt->error;
        }
        $stmt->close();
    } else {
        $response['message'] = 'خطأ في إعداد الاستعلام: ' . $conn->error;
    }
} else {
    $response['success'] = true; // يعتبر نجاحًا من جانب العميل حتى لو لم يتم التحديث (لأنه تمت مشاهدته بالفعل)
    $response['message'] = 'تمت مشاهدة هذا التعميم بالفعل في هذه الجلسة.';
}

$conn->close();
echo json_encode($response);
?>
