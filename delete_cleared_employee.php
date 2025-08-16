<?php
// ابدأ الجلسة إذا لم تكن قد بدأت
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// تضمين ملف الاتصال بقاعدة البيانات
include 'dbconnect.php'; // تأكد من أن هذا الملف موجود وبه اتصالك بقاعدة البيانات $conn

// التحقق من صلاحيات المستخدم (مثلاً، أن يكون مدير HR أو لديه صلاحية الوصول للحذف)
// يمكنك تخصيص هذا الشرط بناءً على نظام الصلاحيات الخاص بك
// يُنصح بأن يكون لدى المستخدم صلاحيات محددة للحذف لمنع الوصول غير المصرح به
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'HR Manager') { // مثال: فقط مديرو الموارد البشرية يمكنهم الحذف
    $_SESSION['message'] = ['type' => 'danger', 'text' => 'ليس لديك الصلاحية لحذف سجلات الموظفين المصفين.'];
    header('Location: cleared_accounts.php');
    exit();
}

// التحقق مما إذا كان معرّف التصفية (ID) قد تم تمريره
if (isset($_GET['id']) && !empty(trim($_GET['id']))) {
    $clearing_id = filter_var(trim($_GET['id']), FILTER_SANITIZE_NUMBER_INT);

    // التحقق من أن ID هو رقم صحيح
    if (!filter_var($clearing_id, FILTER_VALIDATE_INT)) {
        $_SESSION['message'] = ['type' => 'danger', 'text' => 'معرّف التصفية غير صالح.'];
        header('Location: cleared_accounts.php');
        exit();
    }

    // ابدأ معاملة لمنع التضارب وضمان سلامة البيانات
    $conn->begin_transaction();

    try {
        // أولاً: استرجاع employee_id من جدول cleared_employees قبل الحذف
        $sql_get_employee_id = "SELECT employee_id FROM cleared_employees WHERE id = ?";
        $stmt_get_employee_id = $conn->prepare($sql_get_employee_id);
        if ($stmt_get_employee_id === false) {
            throw new Exception("خطأ في تهيئة استعلام استرجاع معرف الموظف: " . $conn->error);
        }
        $stmt_get_employee_id->bind_param("i", $clearing_id);
        $stmt_get_employee_id->execute();
        $result_employee_id = $stmt_get_employee_id->get_result();
        $cleared_employee_row = $result_employee_id->fetch_assoc();
        $stmt_get_employee_id->close();

        if (!$cleared_employee_row) {
            throw new Exception("سجل التصفية غير موجود.");
        }
        $employee_id = $cleared_employee_row['employee_id'];

        // ثانياً: حذف سجل التصفية من جدول cleared_employees
        $sql_delete_clearing = "DELETE FROM cleared_employees WHERE id = ?";
        $stmt_delete_clearing = $conn->prepare($sql_delete_clearing);
        if ($stmt_delete_clearing === false) {
            throw new Exception("خطأ في تهيئة استعلام الحذف من cleared_employees: " . $conn->error);
        }
        $stmt_delete_clearing->bind_param("i", $clearing_id);

        if ($stmt_delete_clearing->execute()) {
            // ثالثاً: إذا تم الحذف بنجاح، قم بتحديث حالة الموظف في جدول employees
            // هنا، سنعيد تعيين presence_status إلى 'Active' أو 'Terminated' حسب الحاجة،
            // أو إلى حالة افتراضية إذا لم يكن هناك سجل تصفية آخر.
            // لغرض هذا المثال، سنفترض أنه يجب إعادته إلى 'Active' إذا لم يكن هناك سجل تصفية آخر.
            $sql_update_employee_status = "UPDATE employees SET presence_status = 'Active' WHERE id = ?";
            $stmt_update_employee_status = $conn->prepare($sql_update_employee_status);
            if ($stmt_update_employee_status === false) {
                throw new Exception("خطأ في تهيئة استعلام تحديث حالة الموظف: " . $conn->error);
            }
            $stmt_update_employee_status->bind_param("i", $employee_id);
            if ($stmt_update_employee_status->execute()) {
                $conn->commit(); // الالتزام بالمعاملة إذا نجحت كلتا العمليتين
                $_SESSION['message'] = ['type' => 'success', 'text' => 'تم حذف سجل تصفية الموظف وتحديث حالة الموظف بنجاح.'];
            } else {
                throw new Exception("خطأ في تحديث حالة الموظف: " . $stmt_update_employee_status->error);
            }
            $stmt_update_employee_status->close();
        } else {
            throw new Exception("خطأ في حذف سجل التصفية: " . $stmt_delete_clearing->error);
        }
        $stmt_delete_clearing->close();

    } catch (Exception $e) {
        $conn->rollback(); // التراجع عن المعاملة في حالة حدوث أي خطأ
        $_SESSION['message'] = ['type' => 'danger', 'text' => 'فشل عملية الحذف: ' . $e->getMessage()];
    }
} else {
    $_SESSION['message'] = ['type' => 'danger', 'text' => 'لم يتم تحديد معرّف التصفية للحذف.'];
}

// أغلق الاتصال بقاعدة البيانات
$conn->close();

// إعادة التوجيه إلى صفحة الموظفين المصفين
header('Location: cleared_accounts.php');
exit();
?>