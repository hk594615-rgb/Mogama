<?php
// تفعيل عرض جميع الأخطاء مؤقتًا لأغراض التصحيح
// قم بإيقاف تشغيل هذا السطر (اجعله تعليقاً //) في بيئة الإنتاج
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'dbconnect.php'; // تأكد من أن المسار صحيح

header('Content-Type: application/json');
$response = ['success' => false, 'message' => '', 'data' => null];

// التحقق من تسجيل الدخول ووجود employee_access_code في الجلسة
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || !isset($_SESSION['employee_access_code'])) {
    $response['message'] = 'غير مصرح بالوصول. لم يتم تسجيل الدخول أو الكود الوظيفي مفقود في الجلسة.';
    echo json_encode($response);
    exit();
}

$employee_access_code = $_SESSION['employee_access_code']; // جلب الكود الوظيفي من الجلسة

// التحقق من أن الاتصال بقاعدة البيانات قد تم بنجاح
if ($conn === false) {
    $response['message'] = 'خطأ في الاتصال بقاعدة البيانات: ' . mysqli_connect_error();
    echo json_encode($response);
    exit();
}

// جلب بيانات الموظف بناءً على employee_access_code
// تم تعديل الاستعلام ليشمل 'iqama_number'
$sql = "SELECT labor_category, last_leave_date, hire_date, iqama_number FROM employees WHERE employee_access_code = ?";
$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param("s", $employee_access_code);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result) {
        if ($result->num_rows > 0) {
            $employee_data = $result->fetch_assoc();
            $response['success'] = true;
            $response['data'] = $employee_data;
        } else {
            $response['message'] = 'لم يتم العثور على بيانات الموظف للكود الوظيفي: ' . $employee_access_code . '. قد يكون الكود غير موجود أو خاطئ.';
        }
    } else {
        $response['message'] = 'خطأ في جلب النتائج: ' . $stmt->error;
    }
    $stmt->close();
} else {
    $response['message'] = 'خطأ في إعداد الاستعلام (Prepare Statement): ' . $conn->error;
}
$conn->close();

echo json_encode($response);
exit();
?>  