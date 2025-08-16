<?php
// submit_attendance.php - معالجة إرسال الحضور/الانصراف الآمنة

session_start();
require_once 'dbconnect.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    if (!isset($_SESSION['employee_access_code'])) {
        throw new Exception('غير مصرح لك بالوصول. يرجى تسجيل الدخول باستخدام الكود الوظيفي.');
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('طريقة طلب غير صالحة.');
    }

    $employee_access_code = $_SESSION['employee_access_code'];
    $latitude = $_POST['latitude'] ?? null; // <-- استقبال خط العرض
    $longitude = $_POST['longitude'] ?? null; // <-- استقبال خط الطول
    $action = $_POST['action'] ?? '';
    $submission_time = $_POST['submission_time'] ?? null;

    if (empty($latitude) || empty($longitude) || empty($action) || empty($submission_time)) {
        throw new Exception('لم يتم تحديد الموقع الجغرافي أو نوع العملية أو الوقت.');
    }

    $stmt_employee_id = $conn->prepare("SELECT id FROM employees WHERE employee_access_code = ?");
    if (!$stmt_employee_id) {
        throw new Exception('خطأ في إعداد استعلام قاعدة البيانات (البحث عن الموظف).');
    }
    $stmt_employee_id->bind_param("s", $employee_access_code);
    $stmt_employee_id->execute();
    $result_employee_id = $stmt_employee_id->get_result();
    $employee_data = $result_employee_id->fetch_assoc();
    $stmt_employee_id->close();

    if (!$employee_data) {
        throw new Exception('الموظف المرتبط بالكود الوظيفي غير موجود في قاعدة البيانات.');
    }
    
    $employee_id = $employee_data['id'];

    $today_date = date('Y-m-d');
    
    $stmt_check = $conn->prepare("SELECT id, start_time, end_time FROM attendance_records WHERE employee_id = ? AND submission_date = ?");
    if (!$stmt_check) {
        throw new Exception('خطأ في إعداد استعلام قاعدة البيانات (التحقق).');
    }
    $stmt_check->bind_param("is", $employee_id, $today_date);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $record = $result_check->fetch_assoc();
    $stmt_check->close();

    if ($action === 'start') {
        if ($record) {
            throw new Exception('لقد تم تسجيل بداية دوامك لهذا اليوم بالفعل.');
        }

        $stmt_insert = $conn->prepare("INSERT INTO attendance_records (employee_id, submission_date, start_time, start_latitude, start_longitude) VALUES (?, ?, ?, ?, ?)");
        if (!$stmt_insert) {
            throw new Exception('خطأ في إعداد استعلام قاعدة البيانات (الإدراج).');
        }
        $stmt_insert->bind_param("issss", $employee_id, $today_date, $submission_time, $latitude, $longitude); // <-- استخدام الإحداثيات المرسلة من المتصفح
        if (!$stmt_insert->execute()) {
            throw new Exception('فشل تسجيل بداية الدوام: ' . $stmt_insert->error);
        }
        $stmt_insert->close();
        $response['success'] = true;
        $response['message'] = 'تم تسجيل بداية دوامك بنجاح.';

    } elseif ($action === 'end') {
        if (!$record) {
            throw new Exception('يجب عليك تسجيل بداية الدوام أولاً.');
        } elseif ($record['end_time'] !== null) {
            throw new Exception('لقد تم تسجيل نهاية دوامك لهذا اليوم بالفعل.');
        }

        $stmt_update = $conn->prepare("UPDATE attendance_records SET end_time = ?, end_latitude = ?, end_longitude = ? WHERE id = ?");
        if (!$stmt_update) {
            throw new Exception('خطأ في إعداد استعلام قاعدة البيانات (التحديث).');
        }
        $record_id = $record['id'];
        $stmt_update->bind_param("sssi", $submission_time, $latitude, $longitude, $record_id); // <-- استخدام الإحداثيات المرسلة من المتصفح
        if (!$stmt_update->execute()) {
            throw new Exception('فشل تسجيل نهاية الدوام: ' . $stmt_update->error);
        }
        $stmt_update->close();
        $response['success'] = true;
        $response['message'] = 'تم تسجيل نهاية دوامك بنجاح.';

    } else {
        throw new Exception('نوع عملية غير صالح.');
    }

} catch (Exception $e) {
    $response['message'] = 'خطأ: ' . $e->getMessage();
}

if (isset($conn) && $conn->ping()) {
    $conn->close();
}

echo json_encode($response);
?>