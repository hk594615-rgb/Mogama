<?php
require_once 'dbconnect.php';

// هذا الملف سيُرجع جزءاً من HTML ليتم وضعه مباشرة في الـ modal-body
// لذلك لا نرسل header('Content-Type: application/json');

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $cleared_employee_id = $_GET['id'];

    // جلب جميع بيانات الموظف المصفى من جدول cleared_employees
    // تأكد من أن أسماء الأعمدة هنا تتطابق تماماً مع قاعدة بياناتك
    $stmt = $conn->prepare("SELECT id, employee_id, full_name, nationality, phone_number, religion, salary, iqama_number, iqama_expiry_date, passport_number, passport_expiry_date, work_permit_expiry_date, labor_category, current_profession, hire_date, bank_account_number, clearing_date, clearing_reason, final_settlement_amount, clearing_notes FROM cleared_employees WHERE id = ?");
    $stmt->bind_param("i", $cleared_employee_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $employee = $result->fetch_assoc();

        // حساب حالة الإقامة للموظف المصفى
        $iqama_status_text = 'غير معروف';
        $iqama_expiry_note = '';
        if (!empty($employee['iqama_expiry_date'])) {
            $today = new DateTime();
            $expiry_date_obj = new DateTime($employee['iqama_expiry_date']);

            if ($expiry_date_obj >= $today) {
                $iqama_status_text = 'سارية';
            } else {
                $iqama_status_text = 'منتهية';
                $iqama_expiry_note = ' (انتهت بتاريخ: ' . (new DateTime($employee['iqama_expiry_date']))->format('Y-m-d') . ')';
            }
        }

        // عرض التفاصيل في HTML أنيق
        // استخدم htmlspecialchars() لجميع البيانات المعروضة لمنع XSS
        echo '<p><span>الرقم الوظيفي:</span> ' . htmlspecialchars($employee['employee_id']) . '</p>';
        echo '<p><span>الاسم الكامل:</span> ' . htmlspecialchars($employee['full_name']) . '</p>';
        echo '<p><span>الجنسية:</span> ' . htmlspecialchars($employee['nationality']) . '</p>';
        echo '<p><span>رقم الهاتف:</span> ' . htmlspecialchars($employee['phone_number']) . '</p>';
        echo '<p><span>الديانة:</span> ' . htmlspecialchars($employee['religion']) . '</p>';
        echo '<p><span>الراتب:</span> ' . htmlspecialchars(number_format($employee['salary'], 2)) . '</p>';
        echo '<p><span>المهنة الحالية:</span> ' . htmlspecialchars($employee['current_profession']) . '</p>';
        echo '<p><span>تاريخ التوظيف:</span> ' . htmlspecialchars($employee['hire_date']) . '</p>';
        echo '<p><span>تاريخ التصفية:</span> ' . htmlspecialchars($employee['clearing_date']) . '</p>';
        echo '<p><span>رقم الإقامة:</span> ' . htmlspecialchars($employee['iqama_number'] ?: 'لا يوجد') . '</p>';
        echo '<p><span>حالة الإقامة:</span> ' . $iqama_status_text . $iqama_expiry_note . '</p>';
        echo '<p><span>رقم الجواز:</span> ' . htmlspecialchars($employee['passport_number'] ?: 'لا يوجد') . '</p>';
        echo '<p><span>تاريخ انتهاء الجواز:</span> ' . htmlspecialchars($employee['passport_expiry_date'] ?: 'لا يوجد') . '</p>';
        echo '<p><span>تاريخ انتهاء تصريح العمل:</span> ' . htmlspecialchars($employee['work_permit_expiry_date'] ?: 'لا يوجد') . '</p>';
        echo '<p><span>فئة العمالة:</span> ' . htmlspecialchars($employee['labor_category'] ?: 'غير محدد') . '</p>';
        echo '<p><span>رقم الحساب البنكي:</span> ' . htmlspecialchars($employee['bank_account_number'] ?: 'لا يوجد') . '</p>';
        echo '<p><span>المبلغ النهائي للتسوية:</span> ' . htmlspecialchars(number_format($employee['final_settlement_amount'], 2)) . '</p>';
        // استخدم nl2br للحفاظ على تنسيق الأسطر الجديدة في الملاحظات والسبب
        echo '<p class="full-width-item"><span>سبب التصفية:</span> ' . nl2br(htmlspecialchars($employee['clearing_reason'] ?: 'غير محدد')) . '</p>';
        echo '<p class="full-width-item"><span>ملاحظات التصفية:</span> ' . nl2br(htmlspecialchars($employee['clearing_notes'] ?: 'لا يوجد')) . '</p>';

    } else {
        echo '<p style="color:red; text-align:center;">لم يتم العثور على تفاصيل لهذا الموظف المصفى.</p>';
    }
    $stmt->close();
} else {
    echo '<p style="color:red; text-align:center;">معرف موظف مصفى غير صالح.</p>';
}

$conn->close();
?>