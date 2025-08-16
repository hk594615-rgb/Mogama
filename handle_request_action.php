<?php
// handle_request_action.php
// تأكد تماماً أنه لا توجد أي مسافات أو أسطر جديدة قبل هذا الوسم
session_start();
require_once 'dbconnect.php';

header('Content-Type: application/json'); // إرسال استجابة JSON

$response = ['success' => false, 'message' => ''];

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    $response['message'] = 'غير مصرح لك بالوصول.';
    echo json_encode($response);
    exit();
}

$manager_id = $_SESSION['user_id'];
$manager_role = $_SESSION['role'];

// تحديد عمود الموافقة وعمود الرد وتاريخ الرد لهذا المدير
$can_approve_column = '';
$can_respond_column = '';
$can_respond_date_column = '';

switch ($manager_role) {
    case 'المدير العام':
        $can_approve_column = 'general_manager_approval';
        $can_respond_column = 'general_manager_response';
        $can_respond_date_column = 'general_manager_response_date';
        break;
    case 'مدير المالي':
        $can_approve_column = 'finance_manager_approval';
        $can_respond_column = 'finance_manager_response';
        $can_respond_date_column = 'finance_manager_response_date';
        break;
    case 'مدير hr':
        $can_approve_column = 'hr_manager_approval';
        $can_respond_column = 'hr_manager_response';
        $can_respond_date_column = 'hr_manager_response_date';
        break;
    case 'مدير المشاريع':
        $can_approve_column = 'project_manager_approval';
        $can_respond_column = 'project_manager_response';
        $can_respond_date_column = 'project_manager_response_date';
        break;
    default:
        $response['message'] = 'دورك لا يملك صلاحية الموافقة.';
        echo json_encode($response);
        exit();
}

// قراءة البيانات المرسلة كـ JSON
$input = json_decode(file_get_contents('php://input'), true);
$request_id = $input['request_id'] ?? null;
$action = $input['action'] ?? null; // 'accept' أو 'reject'
$admin_response = $input['admin_response'] ?? null; // إذا تم إرسال رد إداري (لصفحة التعديل)
$is_edit = $input['is_edit'] ?? false; // لتحديد ما إذا كان الطلب من زر "تعديل الرد"
$source_table_type = $input['source_table_type'] ?? null; // 'worker_forms' أو 'cleared_employees'

if (empty($request_id) || empty($action) || empty($source_table_type)) {
    $response['message'] = 'بيانات غير مكتملة.';
    echo json_encode($response);
    exit();
}

// تحديد اسم الجدول بناءً على source_table_type
$table_name = '';
if ($source_table_type === 'worker_forms') {
    $table_name = 'worker_forms';
} elseif ($source_table_type === 'cleared_employees') {
    $table_name = 'cleared_employees';
} else {
    $response['message'] = 'نوع جدول غير صالح.';
    echo json_encode($response);
    exit();
}

// بدء معاملة (transaction) لضمان اتساق البيانات
$conn->begin_transaction();

try {
    $new_status_for_manager = '';
    if ($action === 'accept') {
        $new_status_for_manager = 'Approved';
    } elseif ($action === 'reject') {
        $new_status_for_manager = 'Rejected';
    } else {
        throw new Exception('إجراء غير صالح.');
    }

    // 1. تحديث حالة الموافقة الخاصة بالمدير في الجدول الصحيح
    // استخدام backticks ` حول اسم الجدول والأعمدة لمنع مشاكل الكلمات المحجوزة
    $update_manager_sql = "UPDATE `$table_name` SET `$can_approve_column` = ? WHERE id = ?";
    $stmt_manager = $conn->prepare($update_manager_sql);
    if ($stmt_manager === false) {
        throw new Exception("فشل إعداد استعلام تحديث حالة موافقة المدير: " . $conn->error);
    }
    $stmt_manager->bind_param("si", $new_status_for_manager, $request_id);
    if (!$stmt_manager->execute()) {
        throw new Exception("فشل تحديث حالة موافقة المدير.");
    }
    $stmt_manager->close();

    // 2. تحديث عمود الرد وتاريخ الرد إذا تم توفيره (خاصة عند التعديل)
    if ($admin_response !== null) {
        if ($table_name === 'worker_forms') {
            $update_response_sql = "UPDATE `$table_name` SET admin_response = ?, last_updated = NOW() WHERE id = ?";
            $stmt_response = $conn->prepare($update_response_sql);
            if ($stmt_response === false) {
                throw new Exception("فشل إعداد استعلام تحديث رد المسؤول (worker_forms): " . $conn->error);
            }
            $stmt_response->bind_param("si", $admin_response, $request_id);
        } elseif ($table_name === 'cleared_employees') {
            // تحديث عمود الرد الخاص بالمدير المحدد وتاريخ رده
            $update_response_sql = "UPDATE `$table_name` SET `$can_respond_column` = ?, `$can_respond_date_column` = NOW() WHERE id = ?";
            $stmt_response = $conn->prepare($update_response_sql);
            if ($stmt_response === false) {
                throw new Exception("فشل إعداد استعلام تحديث رد المسؤول (cleared_employees): " . $conn->error);
            }
            $stmt_response->bind_param("si", $admin_response, $request_id);
        }

        if (!$stmt_response->execute()) {
            throw new Exception("فشل تحديث رد المسؤول.");
        }
        $stmt_response->close();
    }

    // 3. التحقق من جميع الموافقات لتحديد الحالة النهائية للنموذج (فقط لـ worker_forms)
    $final_status = 'Pending'; // الحالة الافتراضية للرسالة
    if ($table_name === 'worker_forms') {
        // جلب جميع حالات الموافقات للنموذج
        $select_approvals_sql = "SELECT general_manager_approval, finance_manager_approval, hr_manager_approval, project_manager_approval FROM `$table_name` WHERE id = ?";
        $stmt_approvals = $conn->prepare($select_approvals_sql);
        if ($stmt_approvals === false) {
            throw new Exception("فشل إعداد استعلام جلب الموافقات: " . $conn->error);
        }
        $stmt_approvals->bind_param("i", $request_id);
        $stmt_approvals->execute();
        $form_approvals = $stmt_approvals->get_result()->fetch_assoc();
        $stmt_approvals->close();

        $all_approved = true;
        $any_rejected = false;

        $approval_columns = [
            'general_manager_approval',
            'finance_manager_approval',
            'hr_manager_approval',
            'project_manager_approval'
        ];

        foreach ($approval_columns as $col) {
            if (!isset($form_approvals[$col])) {
                continue;
            }
            $current_col_status = $form_approvals[$col];

            if ($current_col_status === 'Rejected') {
                $any_rejected = true;
                break;
            }
            if ($current_col_status === 'Pending') {
                $all_approved = false;
            }
        }

        if ($any_rejected) {
            $final_status = 'Rejected';
        } elseif ($all_approved) {
            $final_status = 'Approved';
        } else {
            $final_status = 'Pending';
        }

        // 4. تحديث الحالة النهائية للنموذج وعمود last_updated
        $update_final_status_sql = "UPDATE `$table_name` SET status = ?, last_updated = NOW() WHERE id = ?";
        $stmt_final_status = $conn->prepare($update_final_status_sql);
        if ($stmt_final_status === false) {
            throw new Exception("فشل إعداد استعلام تحديث الحالة النهائية للنموذج: " . $conn->error);
        }
        $stmt_final_status->bind_param("si", $final_status, $request_id);
        if (!$stmt_final_status->execute()) {
            throw new Exception("فشل تحديث الحالة النهائية للنموذج.");
        }
        $stmt_final_status->close();
    } else { // If cleared_employees, determine logical final_status for the message
        $select_approvals_sql = "SELECT general_manager_approval, finance_manager_approval, hr_manager_approval, project_manager_approval FROM `$table_name` WHERE id = ?";
        $stmt_approvals = $conn->prepare($select_approvals_sql);
        if ($stmt_approvals === false) {
            throw new Exception("فشل إعداد استعلام جلب الموافقات (cleared_employees): " . $conn->error);
        }
        $stmt_approvals->bind_param("i", $request_id);
        $stmt_approvals->execute();
        $form_approvals = $stmt_approvals->get_result()->fetch_assoc();
        $stmt_approvals->close();

        $all_approved = true;
        $any_rejected = false;

        $approval_columns = [
            'general_manager_approval',
            'finance_manager_approval',
            'hr_manager_approval',
            'project_manager_approval'
        ];

        foreach ($approval_columns as $col) {
            if (!isset($form_approvals[$col])) {
                continue;
            }
            $current_col_status = $form_approvals[$col];

            if ($current_col_status === 'Rejected') {
                $any_rejected = true;
                break;
            }
            if ($current_col_status === 'Pending') {
                $all_approved = false;
            }
        }

        if ($any_rejected) {
            $final_status = 'Rejected';
        } elseif ($all_approved) {
            $final_status = 'Approved';
        } else {
            $final_status = 'Pending';
        }
    }

    $conn->commit();
    $response['success'] = true;
    $response['message'] = "تم تحديث الطلب بنجاح. الحالة النهائية: " . $final_status;

} catch (Exception $e) {
    $conn->rollback();
    $response['message'] = 'حدث خطأ: ' . $e->getMessage();
}

$conn->close();
echo json_encode($response);
// تأكد تماماً أنه لا توجد أي مسافات أو أسطر جديدة بعد هذا الوسم
// لا تستخدم علامة إغلاق PHP ?>