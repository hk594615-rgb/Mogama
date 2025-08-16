<?php
session_start();
require_once 'dbconnect.php'; // تأكد من أن المسار صحيح ويوفر الاتصال بقاعدة البيانات

header('Content-Type: application/json');

// التحقق من تسجيل الدخول ودور المستخدم
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'مدير hr') {
    echo json_encode(['success' => false, 'message' => 'غير مصرح لك بالقيام بهذا الإجراء.']);
    exit();
}

// قراءة البيانات المرسلة من الطلب (JSON)
$input = json_decode(file_get_contents('php://input'), true);

$requestId = $input['request_id'] ?? null;
$sourceTableType = $input['source_table_type'] ?? null;

if (!$requestId || !$sourceTableType) {
    echo json_encode(['success' => false, 'message' => 'بيانات الطلب غير مكتملة.']);
    exit();
}

$tableName = '';
if ($sourceTableType === 'worker_forms') {
    $tableName = 'worker_forms';
} elseif ($sourceTableType === 'cleared_employees') {
    $tableName = 'cleared_employees';
} else {
    echo json_encode(['success' => false, 'message' => 'نوع الجدول غير صالح.']);
    exit();
}

// البدء في عملية الحذف
$conn->begin_transaction();

try {
    $sql = "DELETE FROM `$tableName` WHERE id = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        throw new Exception("خطأ في إعداد الاستعلام للحذف: " . $conn->error);
    }

    $stmt->bind_param('i', $requestId); // 'i' for integer

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'تم حذف الطلب بنجاح.']);
        } else {
            throw new Exception("لم يتم العثور على الطلب للحذف، أو لا يوجد تغيير.");
        }
    } else {
        throw new Exception("خطأ في تنفيذ استعلام الحذف: " . $stmt->error);
    }
    $stmt->close();
} catch (Exception $e) {
    $conn->rollback();
    error_log("Delete Request Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>