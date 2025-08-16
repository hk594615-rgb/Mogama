<?php
// auth_login.php - معالجة بيانات تسجيل الدخول الآمنة باستخدام employee_access_code و password_hash فقط

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// تأكد من أن هذا الملف موجود وبه الاتصال بقاعدة البيانات ($conn)
require_once 'dbconnect.php'; 

header('Content-Type: application/json'); // تحديد نوع المحتوى كـ JSON

$response = ['success' => false, 'message' => 'حدث خطأ غير متوقع.', 'redirect_to' => 'login.php']; // استجابة افتراضية

// إضافة فحص للاتصال بقاعدة البيانات
if ($conn->connect_error) {
    $response['message'] = "فشل الاتصال بقاعدة البيانات. يرجى التحقق من dbconnect.php.";
    echo json_encode($response);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $employee_access_code = trim(htmlspecialchars($_POST['employee_code'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (empty($employee_access_code) || empty($password)) {
        $response['message'] = "الرجاء إدخال الكود الوظيفي وكلمة المرور.";
        echo json_encode($response);
        exit();
    }

    // الاستعلام عن المستخدم من جدول 'users'
    $stmt = $conn->prepare("SELECT id, employee_access_code, password_hash, role, full_name FROM users WHERE employee_access_code = ?");

    if ($stmt === false) {
        $response['message'] = "خطأ في تهيئة الاستعلام: " . htmlspecialchars($conn->error);
        echo json_encode($response);
        exit();
    }

    $stmt->bind_param("s", $employee_access_code);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // التحقق من كلمة المرور باستخدام password_verify
        if (password_verify($password, $user['password_hash'])) {
            // كلمة المرور صحيحة
            $_SESSION['loggedin'] = true;
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['employee_access_code'] = $user['employee_access_code'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];

            $admin_roles = ['المدير العام', 'مدير المالي', 'مدير hr', 'مدير المشاريع'];
            
            if (in_array($user['role'], $admin_roles)) {
                $target_page = "dashboard.php";
            } else {
                $target_page = "dashboard_actions.php";
            }
            
            $response['success'] = true;
            $response['message'] = "تم تسجيل الدخول بنجاح.";
            $response['redirect_to'] = $target_page;

        } else {
            // كلمة المرور غير صحيحة
            $response['message'] = "الكود الوظيفي أو كلمة المرور غير صحيحة.";
        }
    } else {
        // لم يتم العثور على الكود الوظيفي
        $response['message'] = "الكود الوظيفي أو كلمة المرور غير صحيحة.";
    }
    $stmt->close();
}
$conn->close(); // إغلاق الاتصال بقاعدة البيانات

echo json_encode($response); // إرجاع الاستجابة كـ JSON
