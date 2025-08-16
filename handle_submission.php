<?php
session_start();
require_once 'dbconnect.php'; // تأكد من أن المسار صحيح لملف الاتصال بقاعدة البيانات

if (!isset($_SESSION['user_id'])) {
    header('Location: auth_login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$submission_message = ''; // رسالة لتخزين نتيجة الإرسال

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // جلب البيانات من النموذج
    $form_type = $_POST['form_type'] ?? '';
    $details = $_POST['details'] ?? '';
    $location = $_POST['location'] ?? '';
    $required_tools = $_POST['required_tools'] ?? '';
    $issue_date = $_POST['issue_date'] ?? null; // قد تكون فارغة، ستُخزن كـ NULL في DB

    // التحقق من الحقول الإلزامية
    if (empty($form_type) || empty($details)) {
        $submission_message = '<p class="error-message">الرجاء تعبئة جميع الحقول الإلزامية: نوع النموذج والتفاصيل.</p>';
    } else {
        // تعيين القيم الافتراضية لأعمدة الحالة والموافقة عند الإنشاء
        $status = 'Pending'; // الحالة الأولية للنموذج
        $general_manager_approval = 'Pending';
        $finance_manager_approval = 'Pending';
        $hr_manager_approval = 'Pending';
        $project_manager_approval = 'Pending';

        // تهيئة جملة SQL لإدخال البيانات إلى جدول worker_forms
        $stmt = $conn->prepare("INSERT INTO `worker_forms` (user_id, form_type, details, location, required_tools, issue_date, status, general_manager_approval, finance_manager_approval, hr_manager_approval, project_manager_approval) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        // ربط البارامترات بالجملة المُعدة
        // 'issssssssss' تعني: i=integer, s=string (11 بارامترات إجمالاً)
        $stmt->bind_param("issssssssss", 
            $user_id, 
            $form_type, 
            $details, 
            $location, 
            $required_tools, 
            $issue_date, 
            $status, 
            $general_manager_approval, 
            $finance_manager_approval, 
            $hr_manager_approval, 
            $project_manager_approval
        );

        // تنفيذ الجملة المُعدة
        if ($stmt->execute()) {
            $submission_message = '<p class="success-message">تم إرسال النموذج بنجاح. سيتم مراجعته قريباً.</p>';
        } else {
            $submission_message = '<p class="error-message">حدث خطأ أثناء إرسال النموذج: ' . $stmt->error . '</p>';
        }

        $stmt->close();
    }
} else {
    // إذا لم يتم الوصول إلى الصفحة عبر POST، يمكن توجيه المستخدم
    $submission_message = '<p class="error-message">طريقة طلب غير صالحة.</p>';
}

$conn->close(); // إغلاق اتصال قاعدة البيانات

// إعادة التوجيه إلى صفحة submit_worker_form.php لعرض الرسالة
$_SESSION['submission_message'] = $submission_message;
header('Location: submit_worker_form.php');
exit();
?>