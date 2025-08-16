<?php
session_start();
require_once 'dbconnect.php'; // ملف الاتصال بقاعدة البيانات

// التأكد من أن المستخدم مسجل الدخول
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: auth_login.php');
    exit();
}

// التأكد من أن الطلب أُرسل بطريقة POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // الحصول على user_id من الجلسة (المستخدم المسجل دخوله)
    $user_id = $_SESSION['user_id'] ?? null;
    if (!$user_id) {
        $_SESSION['message'] = "خطأ: معرف المستخدم غير متاح. يرجى تسجيل الدخول مرة أخرى.";
        header('Location: submit_request.php');
        exit();
    }

    // استلام البيانات من النموذج وتصفيتها
    $form_type = trim($_POST['form_type'] ?? '');
    $details = trim($_POST['details'] ?? '');
    $issue_date = trim($_POST['issue_date'] ?? '');

    // التحقق من أن الحقول المطلوبة ليست فارغة
    if (empty($form_type) || empty($details)) {
        $_SESSION['message'] = "خطأ: نوع الطلب والتفاصيل حقلان مطلوبان.";
        header('Location: submit_request.php');
        exit();
    }

    // تعيين تاريخ الإرسال الحالي (submission_date)
    date_default_timezone_set('Asia/Riyadh');
    $submission_date = date('Y-m-d H:i:s');

    // تعيين issue_date إذا لم يتم تحديده من النموذج
    if (empty($issue_date)) {
        $issue_date = date('Y-m-d'); // تاريخ اليوم الحالي
    }

    // تعيين القيم الافتراضية لأعمدة الموافقة و status و admin_response
    $status = 'Pending'; // الحالة الأولية للطلب
    $general_manager_approval = 'Pending';
    $finance_manager_approval = 'Pending';
    $hr_manager_approval = 'Pending';
    $project_manager_approval = 'Pending';
    $admin_response = null; // لا يوجد رد من المسؤول في البداية
    $last_updated = date('Y-m-d H:i:s'); // تاريخ آخر تحديث

    // تحضير استعلام SQL لإدخال البيانات في جدول worker_forms
    $sql = "INSERT INTO `worker_forms` (
                user_id, 
                form_type, 
                details, 
                issue_date, 
                status, 
                admin_response, 
                submission_date, 
                last_updated, 
                general_manager_approval, 
                finance_manager_approval, 
                hr_manager_approval, 
                project_manager_approval
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    // استخدام PreparedStatement لتجنب SQL Injection
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param(
            "isssssssssss", // i for integer (user_id), s for string (باقي الحقول)
            $user_id,
            $form_type,
            $details,
            $issue_date,
            $status,
            $admin_response,
            $submission_date,
            $last_updated,
            $general_manager_approval,
            $finance_manager_approval,
            $hr_manager_approval,
            $project_manager_approval
        );

        if ($stmt->execute()) {
            $_SESSION['message'] = "تم إرسال طلبك بنجاح وسيتم مراجعته.";
            header('Location: submit_request.php'); // إعادة التوجيه إلى صفحة تقديم الطلب مع رسالة نجاح
            exit();
        } else {
            $_SESSION['message'] = "خطأ في تنفيذ الاستعلام: " . $stmt->error;
            error_log("SQL Error (process_request.php): " . $stmt->error); // تسجيل الخطأ للمراجعة
            header('Location: submit_request.php');
            exit();
        }
        $stmt->close();
    } else {
        $_SESSION['message'] = "خطأ في تحضير الاستعلام: " . $conn->error;
        error_log("Prepare Error (process_request.php): " . $conn->error); // تسجيل الخطأ للمراجعة
        header('Location: submit_request.php');
        exit();
    }

    $conn->close();
} else {
    // إذا لم يتم الوصول للصفحة بطريقة POST، أعد التوجيه لصفحة النموذج
    header('Location: submit_request.php');
    exit();
}
?>