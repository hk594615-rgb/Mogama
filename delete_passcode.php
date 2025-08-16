<?php
// dbconnect.php يجب أن يكون في نفس المجلد
include 'dbconnect.php';

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $passcode_id = $_GET['id'];

    // تحضير وحذف السجل
    $stmt = $conn->prepare("DELETE FROM passcodes WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $passcode_id);
        if ($stmt->execute()) {
            // توجيه المستخدم مرة أخرى إلى صفحة عرض السجلات بعد الحذف بنجاح
            header("Location: view_employee_email_records.php?message=delete_success");
            exit();
        } else {
            // في حالة وجود خطأ في التنفيذ
            error_log("خطأ في حذف الكود الوظيفي: " . $stmt->error . " | ID: " . $passcode_id);
            header("Location: view_employee_email_records.php?message=delete_error");
            exit();
        }
        $stmt->close();
    } else {
        // في حالة وجود خطأ في التحضير
        error_log("خطأ في تحضير استعلام الحذف: " . $conn->error);
        header("Location: view_employee_email_records.php?message=delete_error_prepare");
        exit();
    }
} else {
    // إذا لم يتم توفير معرف الكود الوظيفي
    header("Location: view_employee_email_records.php?message=invalid_id");
    exit();
}

$conn->close();
?>