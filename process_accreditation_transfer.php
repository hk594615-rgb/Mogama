<?php
session_start();
require_once 'dbconnect.php'; // تأكد من أن المسار صحيح ويوفر الاتصال بقاعدة البيانات

// التحقق من تسجيل الدخول
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: auth_login.php');
    exit();
}

// تأكد أن المستخدم هو مدير HR فقط
if ($_SESSION['role'] !== 'مدير hr') {
    header('Location: current_requests.php?message=' . urlencode('غير مصرح لك بإجراء هذا الإجراء.') . '&type=error');
    exit();
}

// جلب معرف الطلب ونوع الجدول من معلمات URL
$request_id = $_GET['request_id'] ?? 0;
$source_table_type = $_GET['source_table_type'] ?? '';
$hr_manager_id = $_SESSION['user_id'] ?? null; // معرف مدير الموارد البشرية الحالي

if ($request_id == 0 || empty($source_table_type) || is_null($hr_manager_id)) {
    header('Location: current_requests.php?message=' . urlencode('معرف الطلب أو نوعه غير صالح، أو معرف المدير غير متوفر.') . '&type=error');
    exit();
}

// تحديد اسم الجدول الأصلي للطلب وشروط التحقق من الموافقات الكاملة
$original_table_name = '';
$approval_check_sql = ''; // متغير لتخزين شروط الموافقات لكل نوع طلب

switch ($source_table_type) {
    case 'worker_form_request':
        $original_table_name = 'worker_form_requests';
        // تم التعديل هنا: إضافة شرط موافقة مدير HR
        $approval_check_sql = "AND general_manager_approval = 'Accepted' AND finance_manager_approval = 'Accepted' AND hr_manager_approval = 'Accepted'";
        break;
    case 'leave_request':
        $original_table_name = 'leave_requests';
        // هذا الشرط صحيح بالفعل بناءً على مخططك
        $approval_check_sql = "AND general_manager_approval = 'Accepted' AND hr_manager_approval = 'Accepted'";
        break;
    // أضف المزيد من الحالات لأنواع الطلبات الأخرى هنا إذا لزم الأمر
    default:
        header('Location: current_requests.php?message=' . urlencode('نوع الطلب غير مدعوم للإرسال كاعتماد.') . '&type=error');
        exit();
}

if (empty($original_table_name)) {
    header('Location: current_requests.php?message=' . urlencode('نوع الجدول الأصلي غير صالح.') . '&type=error');
    exit();
}

if ($conn) {
    // 1. التحقق مما إذا كان الطلب قد تم إرساله بالفعل كاعتماد
    $sql_check_duplicate = "SELECT id FROM accreditation_requests WHERE original_request_id = ? AND original_request_type = ?";
    $stmt_check_duplicate = $conn->prepare($sql_check_duplicate);
    if ($stmt_check_duplicate) {
        $stmt_check_duplicate->bind_param('is', $request_id, $source_table_type);
        $stmt_check_duplicate->execute();
        $stmt_check_duplicate->store_result();
        if ($stmt_check_duplicate->num_rows > 0) {
            header('Location: current_requests.php?message=' . urlencode('هذا الطلب تم إرساله كاعتماد مسبقاً.') . '&type=warning');
            $stmt_check_duplicate->close();
            $conn->close();
            exit();
        }
        $stmt_check_duplicate->close();
    } else {
        error_log("Error preparing duplicate check statement: " . $conn->error);
        header('Location: current_requests.php?message=' . urlencode('خطأ في إعداد فحص تكرار الطلب.') . '&type=error');
        $conn->close();
        exit();
    }

    // 2. جلب تفاصيل الطلب الأصلي من الجدول المحدد مع التحقق من الموافقات الكاملة
    $sql_fetch_original = "SELECT * FROM `" . $original_table_name . "` WHERE id = ? " . $approval_check_sql;
    $stmt_fetch_original = $conn->prepare($sql_fetch_original);

    if ($stmt_fetch_original) {
        $stmt_fetch_original->bind_param('i', $request_id);
        $stmt_fetch_original->execute();
        $result_original = $stmt_fetch_original->get_result();
        $original_request_data = $result_original->fetch_assoc();
        $stmt_fetch_original->close();

        if ($original_request_data) {
            // جلب اسم الموظف من جدول المستخدمين (يفترض وجود جدول 'users' فيه user_id و full_name)
            $employee_name = 'غير معروف';
            if (isset($original_request_data['employee_id'])) {
                $sql_employee_name = "SELECT full_name FROM users WHERE user_id = ?";
                $stmt_employee_name = $conn->prepare($sql_employee_name);
                if ($stmt_employee_name) {
                    $stmt_employee_name->bind_param('i', $original_request_data['employee_id']);
                    $stmt_employee_name->execute();
                    $stmt_employee_name->bind_result($fetched_employee_name);
                    $stmt_employee_name->fetch();
                    if ($fetched_employee_name) {
                        $employee_name = $fetched_employee_name;
                    }
                    $stmt_employee_name->close();
                }
            } else {
                // في حال عدم وجود employee_id أو عدم الحاجة لجلب الاسم من جدول users
                // يمكنك استخدام حقل آخر إذا كان اسم الموظف موجودًا مباشرة في جدول الطلب
                // مثال: $employee_name = $original_request_data['employee_name'] ?? 'غير معروف';
            }


            // بناء تفاصيل الاعتماد بناءً على نوع الطلب الأصلي
            $accreditation_details = '';
            if ($source_table_type === 'worker_form_request') {
                $accreditation_details = "نوع الطلب: " . htmlspecialchars($original_request_data['request_type'] ?? 'نموذج موظف') . "\n";
                $accreditation_details .= "التفاصيل: " . htmlspecialchars($original_request_data['request_details'] ?? 'لا توجد تفاصيل') . "\n";
                $accreditation_details .= "موافقة المدير العام: " . htmlspecialchars($original_request_data['general_manager_approval'] ?? 'غير مطبق') . "\n";
                $accreditation_details .= "موافقة المدير المالي: " . htmlspecialchars($original_request_data['finance_manager_approval'] ?? 'غير مطبق') . "\n";
                $accreditation_details .= "موافقة مدير HR: " . htmlspecialchars($original_request_data['hr_manager_approval'] ?? 'غير مطبق');
                // يمكنك إضافة المزيد من التفاصيل هنا
            } elseif ($source_table_type === 'leave_request') {
                $accreditation_details = "نوع الإجازة: " . htmlspecialchars($original_request_data['leave_type'] ?? 'غير محدد') . "\n";
                $accreditation_details .= "من تاريخ: " . htmlspecialchars($original_request_data['start_date'] ?? 'غير محدد') . "\n";
                $accreditation_details .= "إلى تاريخ: " . htmlspecialchars($original_request_data['end_date'] ?? 'غير محدد') . "\n";
                $accreditation_details .= "السبب: " . htmlspecialchars($original_request_data['reason'] ?? 'لا يوجد سبب') . "\n";
                $accreditation_details .= "موافقة المدير العام: " . htmlspecialchars($original_request_data['general_manager_approval'] ?? 'غير مطبق') . "\n";
                $accreditation_details .= "موافقة مدير HR: " . htmlspecialchars($original_request_data['hr_manager_approval'] ?? 'غير مطبق');
                // يمكنك إضافة المزيد من التفاصيل هنا
            }

            // 3. إدراج الاعتماد الجديد في جدول accreditation_requests
            $sql_insert_accreditation = "INSERT INTO `accreditation_requests`
                                         (original_request_id, original_request_type, hr_manager_id, employee_name, accreditation_type, details)
                                         VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_insert_accreditation = $conn->prepare($sql_insert_accreditation);

            if ($stmt_insert_accreditation) {
                // نوع الاعتماد يمكن أن يكون هو نفسه نوع الطلب الأصلي أو أي تسمية أخرى مناسبة
                $accreditation_type_for_db = str_replace('_', ' ', $source_table_type); // تحويل worker_form_request إلى worker form request
                $accreditation_type_for_db = ucwords($accreditation_type_for_db); // لتحويلها إلى تنسيق أفضل مثل "Worker Form Request"


                $stmt_insert_accreditation->bind_param('iissss',
                    $request_id,
                    $source_table_type,
                    $hr_manager_id,
                    $employee_name,
                    $accreditation_type_for_db,
                    $accreditation_details
                );

                if ($stmt_insert_accreditation->execute()) {
                    header('Location: current_requests.php?message=' . urlencode('تم إرسال الطلب بنجاح كاعتماد.') . '&type=success');
                } else {
                    error_log("Error inserting accreditation: " . $stmt_insert_accreditation->error);
                    header('Location: current_requests.php?message=' . urlencode('حدث خطأ أثناء إرسال الطلب كاعتماد.') . '&type=error');
                }
                $stmt_insert_accreditation->close();
            } else {
                error_log("Error preparing insert statement: " . $conn->error);
                header('Location: current_requests.php?message=' . urlencode('خطأ في إعداد استعلام الإدراج للاعتماد.') . '&type=error');
            }
        } else {
            // رسالة خطأ إذا لم يتم العثور على الطلب أو لم يتم الموافقة عليه بالكامل
            header('Location: current_requests.php?message=' . urlencode('لم يتم العثور على الطلب الأصلي أو لم يتم الموافقة عليه بالكامل من المديرين المعنيين.') . '&type=error');
        }
    } else {
        error_log("Error preparing fetch original statement: " . $conn->error);
        header('Location: current_requests.php?message=' . urlencode('خطأ في إعداد استعلام جلب الطلب الأصلي.') . '&type=error');
    }

    $conn->close();
} else {
    header('Location: current_requests.php?message=' . urlencode('خطأ في الاتصال بقاعدة البيانات.') . '&type=error');
    exit();
}
?>