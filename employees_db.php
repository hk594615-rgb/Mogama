<?php
session_start(); // يجب أن تكون في بداية كل صفحة تستخدم الجلسات
include 'dbconnect.php';

// التحقق مما إذا كان المستخدم مسجلاً الدخول
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    // إذا لم يكن مسجلاً الدخول، أعد التوجيه إلى صفحة تسجيل الدخول
    header("Location: login.php");
    exit();
}

$current_logged_in_user_id = $_SESSION['user_id'] ?? null; // استخدام user_id من الجلسة
$current_user_full_name = $_SESSION['full_name'] ?? 'مستخدم';
$current_employee_access_code = $_SESSION['employee_access_code'] ?? null; // لتحديد المستخدم الحالي

// ----------------------------------------------------
// دالة لحساب حالة الانتهاء بالتفصيل
// ----------------------------------------------------
function getExpiryStatus($expiry_date_str) {
    if (empty($expiry_date_str) || $expiry_date_str === '0000-00-00') {
        return ['status' => 'غير محدد', 'class' => 'status-unknown', 'remaining_days' => null];
    }

    $today = new DateTime();
    $expiry_date = new DateTime($expiry_date_str);

    $interval = $today->diff($expiry_date);

    $status_text = '';
    $status_class = '';
    $remaining_days = null;

    // إذا كانت سارية أو ستنتهي في المستقبل
    if ($expiry_date >= $today) {
        $remaining_days = $interval->days;

        // حالة "أوشكت على الانتهاء" (أقل من أو تساوي 10 أيام)
        if ($remaining_days <= 10) {
            $status_text = "أوشكت على الانتهاء - متبقي: " . $remaining_days . " يوم";
            $status_class = 'status-warning-blink'; // وميض أصفر
        } else {
            // حالة "سارية" (أكثر من 10 أيام متبقية)
            $status_text = "سارية  - متبقي: ";
            if ($interval->y > 0) $status_text .= $interval->y . " سنة ";
            if ($interval->m > 0) $status_text .= $interval->m . " شهر ";
            if ($interval->d > 0) $status_text .= $interval->d . " يوم";
            $status_class = 'status-valid-blink'; // وميض أخضر
        }
    } else {
        // حالة "منتهية"
        $status_text = "منتهية  منذ: ";
        if ($interval->y > 0) $status_text .= $interval->y . " سنة ";
        if ($interval->m > 0) $status_text .= $interval->m . " شهر ";
        if ($interval->d > 0) $status_text .= $interval->d . " يوم";
        $status_class = 'status-expired-blink'; // وميض أحمر
    }

    return ['status' => trim($status_text), 'class' => $status_class, 'remaining_days' => $remaining_days];
}


// ----------------------------------------------------
// زر تأكيد العودة
// ----------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] == 'confirm_return' && isset($_GET['id'])) {
    $employee_id_to_update = intval($_GET['id']);
    if ($employee_id_to_update > 0) {
        $update_stmt = $conn->prepare("UPDATE employees SET presence_status = 'موجود على رأس العمل' WHERE id = ?");
        $update_stmt->bind_param("i", $employee_id_to_update);
        $update_stmt->execute();
        $update_stmt->close();
        header("Location: employees_db.php");
        exit();
    }
}

// ----------------------------------------------------
// بحث وفرز
// ----------------------------------------------------
$search_query = "";
$sort_by = "full_name";
$sort_order = "ASC";

$sql_conditions = [];
$bind_params_types = "";
$bind_params_values = [];

// متغير لتخزين عدد نتائج البحث
$search_results_count = null;
$is_search_performed = false; // علم لتحديد ما إذا تم إجراء بحث

if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_input = trim($_GET['search']);
    $search_terms = explode(' ', $search_input);
    $fields_to_search = [
        'full_name',
        'iqama_number', 'labor_category', 'nationality',
        'phone_number', 'current_profession', 'employee_access_code',
        'religion', 'branch_affiliation', 'presence_location', 'presence_status'
    ];

    $term_conditions = [];
    foreach ($search_terms as $term) {
        $term_like = '%' . $term . '%';
        if (!empty(trim($term_like))) {
            $individual_field_conditions = [];
            foreach ($fields_to_search as $field) {
                $individual_field_conditions[] = "$field LIKE ?";
                $bind_params_types .= "s";
                $bind_params_values[] = $term_like;
            }
            $term_conditions[] = "(" . implode(" OR ", $individual_field_conditions) . ")";
        }
    }
    if (!empty($term_conditions)) {
        $sql_conditions[] = "(" . implode(" AND ", $term_conditions) . ")";
    }
    $search_query = htmlspecialchars($search_input);
    $is_search_performed = true; // تم إجراء البحث
}

if (isset($_GET['sort_by'])) {
    $allowed_sort_fields = [
        'id', 'full_name',
        'iqama_number', 'labor_category', 'nationality',
        'hire_date', 'salary', 'phone_number', 'current_profession',
        'employee_access_code', 'branch_affiliation', 'visa_issue_date',
        'visa_expiry_date', 'presence_location', 'presence_status'
    ];
    if (in_array($_GET['sort_by'], $allowed_sort_fields)) {
        $sort_by = $_GET['sort_by'];
    }
}
if (isset($_GET['sort_order']) && in_array(strtoupper($_GET['sort_order']), ['ASC', 'DESC'])) {
    $sort_order = strtoupper($_GET['sort_order']);
}

// ----------------------------------------------------
// تنفيذ الاستعلام الرئيسي لجدول الموظفين
// ----------------------------------------------------
$sql = "SELECT id, full_name, nationality, phone_number, religion, salary, last_vacation_date,
               iqama_number, passport_number, iqama_expiry_date, passport_expiry_date,
               work_permit_expiry_date, labor_category, employee_access_code,
               presence_status, current_profession, hire_date, bank_account_number,
               visa_issue_date, visa_expiry_date, presence_location, branch_affiliation
        FROM employees"; 

if (!empty($sql_conditions)) {
    $sql .= " WHERE " . implode(" AND ", $sql_conditions);
}
$sql .= " ORDER BY $sort_by $sort_order";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    error_log("خطأ في تحضير الاستعلام: " . $conn->error . " | الاستعلام: " . $sql);
    die("حدث خطأ غير متوقع في قاعدة البيانات.");
}

if (!empty($bind_params_values)) {
    $stmt->bind_param($bind_params_types, ...$bind_params_values);
}

$stmt->execute();
$result = $stmt->get_result();
if ($result === false) {
    error_log("خطأ في تنفيذ الاستعلام: " . $stmt->error);
    die("حدث خطأ أثناء جلب بيانات الموظفين.");
}

// تعيين عدد نتائج البحث بعد تنفيذ الاستعلام
if ($is_search_performed) {
    $search_results_count = $result->num_rows;
}


// ----------------------------------------------------
// جلب الإقامات التي أوشكت على الانتهاء للإشعارات
// ----------------------------------------------------
$near_expiry_iqamas = [];
$notification_sql = "SELECT id, full_name, iqama_expiry_date FROM employees";
$notification_stmt = $conn->prepare($notification_sql);
if ($notification_stmt) {
    $notification_stmt->execute();
    $notification_result = $notification_stmt->get_result();
    while ($notif_row = $notification_result->fetch_assoc()) {
        $expiry_status = getExpiryStatus($notif_row['iqama_expiry_date']);
        // Only add if it's "أوشكت على الانتهاء" (status-warning-blink)
        // Also ensure it's not expired (remaining_days is not null and >= 0)
        if ($expiry_status['class'] === 'status-warning-blink' && $expiry_status['remaining_days'] !== null && $expiry_status['remaining_days'] >= 0) {
            $near_expiry_iqamas[] = [
                'id' => $notif_row['id'],
                'full_name' => $notif_row['full_name'],
                'status_text' => $expiry_status['status']
            ];
        }
    }
    $notification_stmt->close();
}
$near_expiry_count = count($near_expiry_iqamas);

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة بيانات الموظفين</title>
    <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <style>
        /* تعريف متغيرات CSS للألوان - الوضع الفاتح الافتراضي */
        :root {
            --body-bg: #f0f2f5;
            --container-bg: #ffffff;
            --text-color: #333;
            --heading-color: #2c3e50;
            --border-color: #e0e0e0;
            --table-header-bg: #34495e;
            --table-header-color: #ffffff;
            --table-row-bg: #fcfcfc;
            --table-row-border: #e0e0e0; /* حدود أكثر وضوحاً */
            --table-row-hover-bg: #e6f7ff;
            --search-sort-bg: #fcfcfc;
            --search-input-border: #ddd;
            --search-input-focus-border: #007bff;
            --search-icon-color: #888;
            --label-color: #555;
            --btn-add-bg: #2ecc71;
            --btn-add-hover-bg: #27ae60;
            --btn-search-bg: #6c757d;
            --btn-search-hover-bg: #5a6268;
            --action-btn-edit-bg: #007bff;
            --action-btn-edit-hover-bg: #0056b3;
            --action-btn-delete-bg: #dc3545;
            --action-btn-delete-hover-bg: #c82333;
            --amazing-btn-bg-start: #007bff;
            --amazing-btn-bg-end: #0056b3;
            --amazing-btn-hover-bg-start: #0056b3;
            --amazing-btn-hover-bg-end: #007bff;
            --status-valid-color: #28a745; /* أخضر */
            --status-expired-color: #dc3545; /* أحمر */
            --status-warning-color: #ffc107; /* أصفر للتحذير */
            --status-unknown-color: #6c757d; /* رمادي */
            --switch-slider-bg: #ccc;
            --switch-slider-checked-bg: #2196F3;
            --switch-slider-before-bg: #fff;
            --btn-view-form-bg: #ffc107; /* لون جديد لزر عرض الاستمارة */
            --btn-view-form-hover-bg: #e0a800;
        }

        /* متغيرات الوضع الداكن */
        body.dark-mode {
            --body-bg: #2c2c2c;
            --container-bg: #3c3c3c;
            --text-color: #e0e0e0;
            --heading-color: #f5f5f5;
            --border-color: #555;
            --table-header-bg: #4a4a4a;
            --table-header-color: #f5f5f5;
            --table-row-bg: #4a4a4a;
            --table-row-border: #666;
            --table-row-hover-bg: #5a5a5a;
            --search-sort-bg: #444;
            --search-input-border: #666;
            --search-input-focus-border: #2196F3;
            --search-icon-color: #bbb;
            --label-color: #bbb;
            --btn-add-bg: #1e8449;
            --btn-add-hover-bg: #1a743a;
            --btn-search-bg: #555;
            --btn-search-hover-bg: #666;
            --action-btn-edit-bg: #0b7dda;
            --action-btn-edit-hover-bg: #0056b3;
            --action-btn-delete-bg: #c82333;
            --action-btn-delete-hover-bg: #b81c2d;
            --amazing-btn-bg-start: #0056b3;
            --amazing-btn-bg-end: #007bff;
            --amazing-btn-hover-bg-start: #007bff;
            --amazing-btn-hover-bg-end: #0056b3;
            --status-valid-color: #2ecc71;
            --status-expired-color: #dc3545;
            --status-warning-color: #ffc107;
            --status-unknown-color: #95a5a6;
            --switch-slider-bg: #555;
            --switch-slider-checked-bg: #0b7dda;
            --switch-slider-before-bg: #fff;
            --btn-view-form-bg: #d69f00; /* لون جديد لزر عرض الاستمارة في الوضع الداكن */
            --btn-view-form-hover-bg: #a67c00;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: var(--body-bg);
            color: var(--text-color);
            direction: rtl;
            text-align: right;
            line-height: 1.6;
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        .container {
            max-width: 1800px; /* تم زيادة العرض لاستيعاب الأعمدة الجديدة */
            margin: 40px auto;
            background-color: var(--container-bg);
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-color);
            transition: background-color 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            padding-bottom: 25px;
            border-bottom: 2px solid var(--border-color);
            flex-wrap: wrap;
            gap: 20px;
            transition: border-color 0.3s ease;
            
        }
        .page-header h1 {
            color: var(--heading-color);
            font-size: 2.5em;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 15px;
            flex-grow: 1;
            font-weight: 700;
            transition: color 0.3s ease;
        }
        .page-header h1 .fas {
            color: var(--search-input-focus-border); /* لون الأيقونة */
            font-size: 1.2em;
        }
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.05em;
            font-weight: 500;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            color: white;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }
        .btn-add {
            background-color: var(--btn-add-bg);
        }
        .btn-add:hover {
            background-color: var(--btn-add-hover-bg);
        }
        .search-sort-section {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 20px; /* تم تقليل المسافة لترك مساحة لنتائج البحث */
            flex-wrap: wrap;
            gap: 20px;
            padding: 20px;
            background-color: var(--search-sort-bg);
            border-radius: 12px;
            box-shadow: inset 0 2px 5px rgba(0,0,0,0.07);
            border: 1px solid var(--border-color);
            transition: background-color 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .search-form {
            display: flex;
            flex-grow: 1;
            flex-wrap: wrap;
            gap: 15px;
            justify-content: flex-start;
            align-items: flex-end;
        }
        .search-form-group {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-grow: 1;
            max-width: 600px;
        }
        .search-input-group {
            position: relative;
            flex-grow: 1;
        }
        .search-input-group input {
            width: 100%;
            padding: 12px 40px 12px 15px; /* Adjust padding for icon */
            border: 1px solid var(--search-input-border);
            border-radius: 8px;
            font-size: 1em;
            box-sizing: border-box;
            transition: border-color 0.3s ease, box-shadow 0.3s ease, background-color 0.3s ease, color 0.3s ease;
            background-color: var(--container-bg);
            color: var(--text-color);
        }
        .search-input-group input:focus {
            border-color: var(--search-input-focus-border);
            box-shadow: 0 0 0 4px rgba(0, 123, 255, 0.25);
            outline: none;
        }
        .search-input-group .search-icon {
            position: absolute;
            left: 15px; /* Position icon to the left for RTL */
            top: 50%;
            transform: translateY(-50%);
            color: var(--search-icon-color);
            transition: color 0.3s ease;
        }
        .btn-search {
            background-color: var(--btn-search-bg);
            padding: 12px 20px;
        }
        .btn-search:hover {
            background-color: var(--btn-search-hover-bg);
        }
        .filter-control-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
            align-items: flex-start;
        }
        .filter-control-group label {
            font-weight: 600;
            color: var(--label-color);
            font-size: 1em;
            transition: color 0.3s ease;
        }
        .sort-controls {
            display: flex;
            gap: 10px;
            align-items: flex-end;
        }
        .sort-controls select {
            padding: 10px 15px;
            border: 1px solid var(--search-input-border);
            border-radius: 8px;
            font-size: 0.95em;
            cursor: pointer;
            background-color: var(--container-bg);
            color: var(--text-color);
            transition: border-color 0.3s ease, background-color 0.3s ease, color 0.3s ease;
            min-width: 150px;
            appearance: none; /* Remove default arrow */
            background-image: url('data:image/svg+xml;charset=UTF-8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2020%2020%22%3E%3Cpath%20fill%3D%22%23666%22%20d%3D%22M9.293%2012.95l.707.707L15.657%208l-1.414-1.414L10%2010.828%206.757%207.586%205.343%209z%22%2F%3E%3C%2Fsvg%3E'); /* Custom arrow */
            background-repeat: no-repeat;
            background-position: left 10px center; /* Position arrow to the left for RTL */
            background-size: 12px;
        }
        .sort-controls select:focus {
            border-color: var(--search-input-focus-border);
            outline: none;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.2);
        }
        .sort-controls button {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.3em;
            color: var(--search-input-focus-border);
            transition: color 0.2s ease, transform 0.2s ease;
            padding: 0;
            line-height: 1;
        }
        .sort-controls button:hover {
            color: var(--btn-add-hover-bg); /* Use a common hover color */
            transform: translateY(-1px);
        }
      .table-responsive {
    overflow-x: auto;
    overflow-y: auto;         /* أضفنا التمرير الرأسي */
    max-height: 600px;        /* تحدد الارتفاع */
    position: relative;       /* مهم للـ sticky */
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
    background-color: var(--container-bg);
    border: 1px solid var(--border-color);
    margin-bottom: 30px;
    transition: background-color 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
}
        .employees-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 12px; /* Space between rows */
            background-color: var(--container-bg);
            min-width: 1900px; /* تم تعديل الحد الأدنى للعرض ليتناسب مع الأعمدة الجديدة */
        }
        .employees-table thead th {
            background-color: var(--table-header-bg);
            color: var(--table-header-color);
            font-weight: 600;
            padding: 18px 15px;
            text-align: center;
            border: none;
            position: sticky; /* Keep header visible on scroll */
            top: 0;
            z-index: 10;
            font-size: 1.05em;
            text-transform: capitalize;
        }
        .employees-table thead tr:first-child th:first-child {
            border-top-right-radius: 10px;
        }
        .employees-table thead tr:first-child th:last-child {
            border-top-left-radius: 10px;
        }
        .employees-table tbody td {
            padding: 15px;
            text-align: center;
            background-color: var(--table-row-bg);
            border: 1px solid var(--table-row-border);
            border-top: none;
            border-bottom: none;
            font-size: 0.95em;
            color: var(--text-color);
            white-space: nowrap; /* Prevent text wrapping */
            overflow: hidden;
            text-overflow: ellipsis; /* Add ellipsis for overflowed text */
            transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease;
        }
        .employees-table tbody td:first-child {
            border-right: 1px solid var(--table-row-border);
            border-top-right-radius: 8px;
            border-bottom-right-radius: 8px;
        }
        .employees-table tbody td:last-child {
            border-left: 1px solid var(--table-row-border);
            border-top-left-radius: 8px;
            border-bottom-left-radius: 8px;
        }
        .employees-table tbody tr {
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out, background-color 0.2s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            margin-bottom: 12px;
            display: table-row; /* Ensure rows stack correctly */
        }
        .employees-table tbody tr:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 25px rgba(0, 0, 0, 0.15);
            background-color: var(--table-row-hover-bg);
        }
        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 10px;
        }
        .action-btn {
            padding: 8px 14px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9em;
            transition: background-color 0.3s ease, transform 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            color: white;
            white-space: nowrap;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
        }
        .action-btn.edit {
            background-color: var(--action-btn-edit-bg);
        }
        .action-btn.edit:hover {
            background-color: var(--action-btn-edit-hover-bg);
        }
        .action-btn.delete {
            background-color: var(--action-btn-delete-bg);
        }
        .action-btn.delete:hover {
            background-color: var(--action-btn-delete-hover-bg);
        }
        /* Style for the new View Form button */
        .action-btn.view-form {
            background-color: var(--btn-view-form-bg);
        }
        .action-btn.view-form:hover {
            background-color: var(--btn-view-form-hover-bg);
        }
        /* Style for the new Confirm Return button */
        .action-btn.confirm-return {
            background-color: #17a2b8; /* لون أزرق سماوي */
        }
        .action-btn.confirm-return:hover {
            background-color: #138496;
        }

        .post-table-buttons {
            margin-top: 35px;
            display: flex;
            justify-content: center;
            padding: 0 15px;
        }
        .amazing-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 18px 35px;
            border: none;
            border-radius: 50px;
            background: linear-gradient(135deg, var(--amazing-btn-bg-start), var(--amazing-btn-bg-end));
            color: white;
            font-size: 1.2em;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            z-index: 1;
        }
        .amazing-button:hover {
            background: linear-gradient(135deg, var(--amazing-btn-hover-bg-start), var(--amazing-btn-hover-bg-end));
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
            transform: translateY(-5px);
        }
        .amazing-button i {
            margin-left: 10px; /* Space between icon and text for RTL */
            font-size: 1.3em;
        }
        .amazing-button span {
            position: relative;
            z-index: 2;
        }

        /* Keyframes for the blinking red effect */
        @keyframes blink-red {
            0%, 100% { background-color: var(--status-expired-color); color: white; }
            50% { background-color: rgba(220, 53, 69, 0.5); color: white; } /* لون أحمر باهت */
        }

        /* Class for expired status with blinking effect */
        .status-expired-blink {
            animation: blink-red 1.5s infinite alternate; /* 1.5 ثانية، تكرار لا نهائي، ذهابًا وإيابًا */
            font-weight: bold;
            padding: 5px 10px;
            border-radius: 5px;
        }

        /* Keyframes for the blinking green effect */
        @keyframes blink-green {
            0%, 100% { background-color: var(--status-valid-color); color: black; }
            50% { background-color: rgba(40, 167, 69, 0.5); color: black; } /* لون أخضر باهت */
        }

        /* Class for valid status with blinking effect */
        .status-valid-blink {
            animation: blink-green 1.5s infinite alternate; /* 1.5 ثانية، تكرار لا نهائي، ذهابًا وإيابًا */
            font-weight: bold;
            padding: 5px 10px;
            border-radius: 5px;
        }

        /* Keyframes for the blinking yellow effect */
        @keyframes blink-yellow {
            0%, 100% { background-color: var(--status-warning-color); color: black; }
            50% { background-color: rgba(255, 193, 7, 0.5); color: black; } /* لون أصفر باهت */
        }

        /* Class for warning status with blinking effect */
        .status-warning-blink {
            animation: blink-yellow 1.5s infinite alternate; /* 1.5 ثانية، تكرار لا نهائي، ذهابًا وإيابًا */
            font-weight: bold;
            padding: 5px 10px;
            border-radius: 5px;
        }

        .status-unknown {
            color: var(--text-color);
            background-color: #f0f0f0; /* رمادي */
            font-style: italic;
            padding: 5px 10px;
            border-radius: 5px;
        }
        body.dark-mode .status-unknown {
            background-color: #555;
            color: var(--text-light);
        }

        /* زر تبديل الوضع */
        .theme-switch-wrapper {
            position: absolute;
            top: 25px;
            left: 25px; /* وضع زر التبديل على اليسار في RTL */
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-weight: 600;
            color: var(--text-color);
            transition: color 0.3s ease;
        }

        .theme-switch {
            display: inline-block;
            height: 34px;
            position: relative;
            width: 60px;
        }

        .theme-switch input {
            display: none;
        }

        .slider {
            background-color: var(--switch-slider-bg);
            bottom: 0;
            cursor: pointer;
            left: 0;
            position: absolute;
            right: 0;
            top: 0;
            transition: .4s;
            border-radius: 34px;
        }

        .slider:before {
            background-color: var(--switch-slider-before-bg);
            bottom: 4px;
            content: "";
            height: 26px;
            left: 4px;
            position: absolute;
            transition: .4s;
            width: 26px;
            border-radius: 50%;
        }

        input:checked + .slider {
            background-color: var(--switch-slider-checked-bg);
        }

        input:checked + .slider:before {
            transform: translateX(26px);
        }

        /* أيقونات الوضع */
        .theme-switch-wrapper .fa-sun,
        .theme-switch-wrapper .fa-moon {
            font-size: 1.5em;
            cursor: pointer;
            transition: color 0.3s ease;
        }
        body.dark-mode .theme-switch-wrapper .fa-sun {
            color: var(--search-input-focus-border);
        }
        body:not(.dark-mode) .theme-switch-wrapper .fa-moon {
            color: var(--search-input-focus-border);
        }

        /* تنسيق رابط اسم الموظف */
        .employee-name-link {
            color: inherit; /* ليرث لون النص الحالي */
            text-decoration: none; /* لإزالة الخط تحت الرابط */
            cursor: pointer; /* لإظهار مؤشر اليد عند المرور فوقه */
            font-weight: bold;
            transition: color 0.2s ease;
        }
        .employee-name-link:hover {
            color: var(--search-input-focus-border); /* تغيير اللون عند التحويم */
        }

        /* Notification Bell and Dropdown Styles */
        .notification-area {
            position: relative;
            margin-right: auto; /* Push to the left in RTL */
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .notification-bell {
            font-size: 1.8em;
            color: var(--heading-color);
            cursor: pointer;
            position: relative;
            transition: color 0.3s ease, transform 0.2s ease;
            margin-left: 1020px;
        }

        .notification-bell:hover {
            color: var(--search-input-focus-border);
            transform: scale(1.1);
        }

        .notification-count {
            position: absolute;
            top: -8px;
            right: -8px; /* Position to the right for RTL */
            background-color: var(--action-btn-delete-bg); /* Red for alerts */
            color: white;
            font-size: 0.6em;
            padding: 3px 7px;
            border-radius: 50%;
            font-weight: bold;
            border: 2px solid var(--container-bg); /* Border to stand out */
            transition: background-color 0.3s ease, border-color 0.3s ease;
        }
        body.dark-mode .notification-count {
            border-color: var(--body-bg);
        }

        .notifications-dropdown {
            position: absolute;
            top: 60px; /* Adjust based on header height */
            right: 0; /* Align to the right of the bell for RTL */
            background-color: var(--container-bg);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            width: 350px;
            max-height: 400px;
            overflow-y: auto;
            z-index: 100;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: opacity 0.3s ease, transform 0.3s ease, visibility 0.3s ease;
            padding: 15px;
        }

        .notifications-dropdown.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 10px;
            margin-bottom: 15px;
            border-bottom: 1px solid var(--border-color);
        }

        .dropdown-header h3 {
            margin: 0;
            font-size: 1.2em;
            color: var(--heading-color);
        }

        .close-dropdown {
            font-size: 1.5em;
            cursor: pointer;
            color: var(--search-icon-color);
            transition: color 0.2s ease;
        }

        .close-dropdown:hover {
            color: var(--action-btn-delete-bg);
        }

        #notificationList {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        #notificationList li {
            padding: 10px 0;
            border-bottom: 1px dashed var(--border-color);
        }

        #notificationList li:last-child {
            border-bottom: none;
        }

        #notificationList li a {
            text-decoration: none;
            color: var(--text-color);
            display: block;
            transition: background-color 0.2s ease;
            padding: 5px;
            border-radius: 5px;
        }

        #notificationList li a:hover {
            background-color: var(--table-row-hover-bg);
        }

        #notificationList li strong {
            color: var(--search-input-focus-border);
        }

        #notificationList li span {
            font-size: 0.9em;
            color: var(--label-color);
        }

        /* Search Results Count Styling */
        .search-results-info {
            text-align: center;
            margin-bottom: 20px;
            font-size: 1.1em;
            color: var(--text-color);
            background-color: var(--search-sort-bg);
            padding: 15px;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease;
        }
        .search-results-info strong {
            color: var(--search-input-focus-border);
            font-weight: 700;
        }


        /* Responsive adjustments */
        @media (max-width: 1700px) {
             .employees-table {
                min-width: 1600px; /* تم تعديل الحد الأدنى للعرض */
            }
        }
        @media (max-width: 1400px) {
            .container {
                margin: 20px;
                padding: 25px;
            }
            .employees-table {
                min-width: 1400px; /* لا تزال تحتاج إلى الحد الأدنى للعرض */
            }
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .search-sort-section {
                flex-direction: column;
                align-items: stretch;
            }
            .search-form {
                flex-direction: column;
                align-items: stretch;
            }
            .sort-controls {
                width: 100%;
                justify-content: space-between;
            }
            .notification-area {
                width: 100%;
                justify-content: flex-end; /* Align bell to right in column layout */
            }
            .notifications-dropdown {
                right: 0;
                left: auto; /* Ensure it doesn't go off screen on small devices */
                width: 95%; /* Make it fill more width */
                max-width: 350px; /* But not too wide */
            }
        }
        @media (max-width: 992px) {
            .employees-table {
                min-width: 1200px; /* تقليل الحد الأدنى للعرض بشكل أكبر */
            }
            .employees-table thead th, .employees-table tbody td {
                padding: 12px 8px;
                font-size: 0.9em;
            }
            .btn, .amazing-button {
                padding: 10px 20px;
                font-size: 1em;
            }
            .action-btn {
                padding: 6px 10px;
                font-size: 0.8em;
            }
            .page-header h1 {
                font-size: 2.2em; /* أصغر قليلاً للعناوين الرئيسية */
            }
            .search-input-group input {
                padding: 10px 35px 10px 10px; /* تعديل البادينغ لحقل البحث */
            }
            .search-input-group .search-icon {
                left: 10px; /* تعديل موضع أيقونة البحث */
            }
        }
        @media (max-width: 768px) {
            .employees-table {
                min-width: 900px; /* تقليل الحد الأدنى للعرض بشكل أكبر */
            }
            .employees-table thead th, .employees-table tbody td {
                padding: 8px 5px;
                font-size: 0.8em;
            }
            .page-header h1 {
                font-size: 1.8em; /* أصغر للعناوين على الجوال */
                text-align: center;
                width: 100%;
            }
            .page-header .btn-add {
                width: 100%;
                text-align: center;
            }
            .theme-switch-wrapper {
                position: static;
                margin-bottom: 20px;
            }
        }
        @media (max-width: 480px) {
            .employees-table {
                min-width: 700px; /* تقليل الحد الأدنى للعرض بشكل أكبر */
            }
            .employees-table thead th, .employees-table tbody td {
                font-size: 0.75em; /* خط أصغر جداً */
                padding: 6px 3px; /* بادينغ أقل */
            }
            .btn, .amazing-button {
                padding: 8px 15px;
                font-size: 0.9em;
            }
            .action-btn {
                padding: 4px 8px;
                font-size: 0.7em;
            }
            .page-header h1 {
                font-size: 1.5em; /* أصغر عنوان ممكن */
            }
            .search-sort-section {
                padding: 15px; /* تقليل البادينغ */
            }
        }
    </style>
</head>
<body>

    <div class="container">
        <header class="page-header">
            <h1> <img src="images/logotn.png" alt="  " style="height: 85px; vertical-align: middle; margin-left: 10px;">
             قاعدة بيانات الموظفين</h1>
            <a href="add_employee.php" class="btn btn-add"><i class="fas fa-user-plus"></i> إضافة موظف جديد</a>
            <a href="dashboard.php" class="btn btn-add"><i class="fas fa-arrow-right-from-bracket"></i>العودة للوحة التحكم</a>

            <!-- Notification Bell and Dropdown -->
            <div class="notification-area">
                <div class="notification-bell" id="notificationBell">
                    <i class="fas fa-bell"></i>
                    <span class="notification-count" id="notificationCount"><?php echo $near_expiry_count; ?></span>
                </div>
                <div class="notifications-dropdown" id="notificationsDropdown">
                    <div class="dropdown-header">
                        <h4>إشعارات بالإقامات التي أوشكت على الإنتهاء</h4>
                        <span class="close-dropdown" id="closeDropdown">&times;</span>
                    </div>
                    <ul id="notificationList">
                        <?php if ($near_expiry_count > 0): ?>
                            <?php foreach ($near_expiry_iqamas as $iqama): ?>
                                <li>
                                    <a href="view_employee_form.php?id=<?php echo htmlspecialchars($iqama['id']); ?>">
                                        <strong><?php echo htmlspecialchars($iqama['full_name']); ?>:</strong>
                                        <span><?php echo htmlspecialchars($iqama['status_text']); ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li>لا توجد إقامات أوشكت على الانتهاء حالياً.</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            <!-- End Notification Bell and Dropdown -->

        </header>

        <div class="theme-switch-wrapper">
            <i class="fas fa-sun"></i>
            <label class="theme-switch" for="checkbox">
                <input type="checkbox" id="checkbox" />
                <div class="slider round"></div>
            </label>
            <i class="fas fa-moon"></i>
        </div>

        <section class="search-sort-section">
            <form action="employees_db.php" method="GET" class="search-form">
                <div class="search-form-group">
                    <div class="search-input-group">
                        <input type="text" name="search" placeholder="ابحث بالاسم، الإقامة، الكود الوظيفي، الفئة، كفالة..." value="<?php echo htmlspecialchars($search_query); ?>">
                        <i class="fas fa-search search-icon"></i>
                    </div>
                    <button type="submit" class="btn btn-search"><i class="fas fa-search"></i> بحث</button>
                </div>
                <div class="filter-control-group">
                    <label for="sort_by">الفرز حسب:</label>
                    <div class="sort-controls">
                        <select name="sort_by" id="sort_by" onchange="this.form.submit()">
                            <option value="full_name" <?php echo ($sort_by == 'full_name') ? 'selected' : ''; ?>>الاسم الكامل</option>
                            <option value="iqama_number" <?php echo ($sort_by == 'iqama_number') ? 'selected' : ''; ?>>رقم الإقامة</option>
                            <option value="employee_access_code" <?php echo ($sort_by == 'employee_access_code') ? 'selected' : ''; ?>>الكود الوظيفي</option>
                            <option value="nationality" <?php echo ($sort_by == 'nationality') ? 'selected' : ''; ?>>الجنسية</option>
                            <option value="hire_date" <?php echo ($sort_by == 'hire_date') ? 'selected' : ''; ?>>تاريخ التعيين</option>
                            <option value="salary" <?php echo ($sort_by == 'salary') ? 'selected' : ''; ?>>الراتب</option>
                            <option value="current_profession" <?php echo ($sort_by == 'current_profession') ? 'selected' : ''; ?>>المهنة الحالية</option>
                            <option value="branch_affiliation" <?php echo ($sort_by == 'branch_affiliation') ? 'selected' : ''; ?>>كفالة</option>
                            <option value="visa_issue_date" <?php echo ($sort_by == 'visa_issue_date') ? 'selected' : ''; ?>>تاريخ صدور التأشيرة</option>
                            <option value="visa_expiry_date" <?php echo ($sort_by == 'visa_expiry_date') ? 'selected' : ''; ?>>تاريخ انتهاء التأشيرة</option>
                            <option value="presence_status" <?php echo ($sort_by == 'presence_status') ? 'selected' : ''; ?>>حالة التواجد</option>
                            <option value="presence_location" <?php echo ($sort_by == 'presence_location') ? 'selected' : ''; ?>>مكان التواجد</option>
                        </select>
                        <button type="submit" name="sort_order" value="<?php echo ($sort_order == 'ASC') ? 'DESC' : 'ASC'; ?>">
                            <i class="fas fa-sort-alpha-<?php echo ($sort_order == 'ASC') ? 'down' : 'up'; ?>"></i>
                        </button>
                    </div>
                </div>
            </form>
        </section>

        <?php if ($is_search_performed): ?>
            <div class="search-results-info">
                نتائج البحث عن "<strong><?php echo htmlspecialchars($search_query); ?></strong>": <strong><?php echo $search_results_count; ?></strong> نتيجة.
            </div>
        <?php endif; ?>

<div class="table-responsive">
    <table class="employees-table" id="ownersTable">
        <thead>
            <tr>
                <th>م</th> <!-- عمود الرقم التسلسلي -->
                <th>الاسم الكامل</th>
                <th>الجنسية</th>
                <th>رقم الإقامة</th>
                <th>تاريخ انتهاء الإقامة</th>
                <th>حالة الإقامة</th>
                <th>رقم الجواز</th>
                <th>تاريخ انتهاء الجواز</th>
                <th>المهنة الحالية</th> <!-- تمت إضافة هذا العمود -->
                <th>آخر تاريخ إجازة</th>
                <th>تاريخ صدور التأشيرة</th>
                <th>تاريخ انتهاء التأشيرة</th>
                <th>حالة التأشيرة</th>
                <th>كفالة</th>
                <th>تاريخ التعيين</th>
                <th>رقم الهاتف</th>
                <th>الديانة</th>
                <th>الراتب</th>
                <th>مكان التواجد</th>
                <th>حالة التواجد</th>
                <th>الإجراءات</th>
            </tr>
        </thead>
        <tbody>
            <?php
          $serial_number = 1;

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        
        $current_presence_status = $row["presence_status"]; // القيمة الأصلية من DB
        $current_presence_location = $row["presence_location"]; // القيمة الأصلية من DB

        $visa_issue_date_str = $row["visa_issue_date"];
        $visa_expiry_date_str = $row["visa_expiry_date"];

        if (!empty($visa_issue_date_str) && $visa_issue_date_str !== '0000-00-00' &&
            !empty($visa_expiry_date_str) && $visa_expiry_date_str !== '0000-00-00') {

            try {
                $today_obj = new DateTime();
                $visa_issue_obj = new DateTime($visa_issue_date_str);
                $visa_expiry_obj = new DateTime($visa_expiry_date_str);

                if ($today_obj >= $visa_issue_obj && $today_obj <= $visa_expiry_obj) {
                    // التأشيرة سارية
                    $current_presence_location = "خارج المملكة";
                    $current_presence_status = "في إجازة";
                } elseif ($today_obj > $visa_expiry_obj) {
                    // التأشيرة منتهية
                    $current_presence_status = "الرجاء تحديث البيانات لهذا الموظف إذا كان قد عاد على رأس العمل";
                    // إذا كان مكان التواجد "خارج المملكة" وكان الموظف في إجازة بناءً على التأشيرة، نجعله "غير محدد"
                    // لأنه لم يعد في إجازة بسبب التأشيرة السارية
                    if ($current_presence_location === "خارج المملكة" && $row["presence_status"] === "في إجازة") {
                        $current_presence_location = "غير محدد"; 
                    }
                }
            } catch (Exception $e) {
                // في حالة فشل تحليل التاريخ، نستخدم القيم الأصلية من قاعدة البيانات
                error_log("Date parsing error for employee ID " . $row["id"] . ": " . $e->getMessage());
            }
        }

                    $iqama_status = getExpiryStatus($row["iqama_expiry_date"]);
                    $visa_status = getExpiryStatus($row["visa_expiry_date"]);

                    echo "<tr data-employee-access-code=\"" . htmlspecialchars($row["employee_access_code"]) . "\">"; // Added data attribute
                    echo "<td>" . $serial_number++ . "</td>";
                    echo "<td><a href='view_employee_form.php?id=" . htmlspecialchars($row["id"]) . "' class='employee-name-link'>" . htmlspecialchars($row["full_name"]) . "</a></td>";
                    echo "<td>" . htmlspecialchars($row["nationality"]) . "</td>";
                    echo "<td>" . htmlspecialchars($row["iqama_number"]) . "</td>";
                    echo "<td>" . (!empty($row["iqama_expiry_date"]) && $row["iqama_expiry_date"] !== '0000-00-00' ? htmlspecialchars($row["iqama_expiry_date"]) : 'غير محدد') . "</td>";
                    echo "<td class='" . $iqama_status['class'] . "'>" . $iqama_status['status'] . "</td>";
                    echo "<td>" . htmlspecialchars($row["passport_number"]) . "</td>";
                    echo "<td>" . (!empty($row["passport_expiry_date"]) && $row["passport_expiry_date"] !== '0000-00-00' ? htmlspecialchars($row["passport_expiry_date"]) : 'غير محدد') . "</td>";
                    echo "<td>" . htmlspecialchars($row["current_profession"] ?? 'غير محدد') . "</td>";
                    echo "<td>" . (!empty($row["last_vacation_date"]) && $row["last_vacation_date"] !== '0000-00-00' ? htmlspecialchars($row["last_vacation_date"]) : 'غير محدد') . "</td>";
                    echo "<td>" . (!empty($row["visa_issue_date"]) && $row["visa_issue_date"] !== '0000-00-00' ? htmlspecialchars($row["visa_issue_date"]) : 'غير محدد') . "</td>";
                    echo "<td>" . (!empty($row["visa_expiry_date"]) && $row["visa_expiry_date"] !== '0000-00-00' ? htmlspecialchars($row["visa_expiry_date"]) : 'غير محدد') . "</td>";
                    echo "<td class='" . $visa_status['class'] . "'>" . $visa_status['status'] . "</td>";
                    echo "<td>" . htmlspecialchars($row["branch_affiliation"] ?? 'غير محدد') . "</td>";
                    echo "<td>" . (!empty($row["hire_date"]) && $row["hire_date"] !== '0000-00-00' ? htmlspecialchars($row["hire_date"]) : 'غير محدد') . "</td>";
                    echo "<td>" . htmlspecialchars($row["phone_number"]) . "</td>";
                    echo "<td>" . htmlspecialchars($row["religion"]) . "</td>";
                    echo "<td>" . number_format($row["salary"], 2) . "</td>";
                    echo "<td>" . htmlspecialchars($current_presence_location ?? 'غير محدد') . "</td>";
                    echo "<td>" . htmlspecialchars($current_presence_status ?? 'غير محدد') . "</td>";
                    echo "<td class='action-buttons'>";
                    echo "<a href='view_employee_form.php?id=" . htmlspecialchars($row["id"]) . "' class='action-btn view-form'>عرض الاستمارة</a>";
                    echo "<a href='edit_employee.php?id=" . htmlspecialchars($row["id"]) . "' class='action-btn edit'>تعديل</a>";
                    echo "<a href='delete_employee.php?id=" . htmlspecialchars($row["id"]) . "' class='action-btn delete' onclick='return confirm(\"هل أنت متأكد من حذف هذا الموظف؟\");'>حذف</a>";
                    echo "</td>";

                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='21'>لا توجد بيانات موظفين مطابقة لبحثك أو لا توجد سجلات حالياً.</td></tr>"; // تم تعديل colspan
            }
            ?>
        </tbody>
    </table>
</div>

        <div class="post-table-buttons">
            <button class="amazing-button" onclick="location.href='dashboard.php'">
                <i class="fas fa-arrow-right-from-bracket"></i> <span>العودة للوحة التحكم</span>
            </button>
        </div>

    </div>

    <script>
        // كود JavaScript لوظيفة الوضع الداكن/الفاتح
        const themeToggle = document.getElementById('checkbox');
        const body = document.body;

        function applyTheme(theme) {
            if (theme === 'dark') {
                body.classList.add('dark-mode');
                themeToggle.checked = true;
            } else {
                body.classList.remove('dark-mode');
                themeToggle.checked = false;
            }
        }

        const savedTheme = localStorage.getItem('theme');
        if (savedTheme) {
            applyTheme(savedTheme);
        } else {
            if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                applyTheme('dark');
                localStorage.setItem('theme', 'dark'); // حفظ الوضع الداكن كافتراضي إذا كان يفضله المستخدم
            } else {
                applyTheme('light');
                localStorage.setItem('theme', 'light'); // حفظ الوضع الفاتح كافتراضي
            }
        }

        themeToggle.addEventListener('change', () => {
            if (themeToggle.checked) {
                applyTheme('dark');
                localStorage.setItem('theme', 'dark');
            } else {
                applyTheme('light');
                localStorage.setItem('theme', 'light');
            }
        });

        // ----------------------------------------------------
        // وظيفة تصدير الجدول إلى Excel (لم يتم تغييرها)
        // ----------------------------------------------------
        function exportStyledTableToExcel() {
            const table = document.getElementById('ownersTable');
            const wb = XLSX.utils.book_new();
            const ws = XLSX.utils.table_to_sheet(table);

            const range = XLSX.utils.decode_range(ws['!ref']);
            ws['!sheetPr'] = { rtl: true };
            for(let R = range.s.r; R <= range.e.r; ++R) {
                for(let C = range.s.c; C <= range.e.c; ++C) {
                    const cell_address = {c:C, r:R};
                    const cell_ref = XLSX.utils.encode_cell(cell_address);
                    if(!ws[cell_ref]) continue;
                    ws[cell_ref].s = {
                        font: { name: "Arial", sz: 12, bold: R === 0 },
                        alignment: { horizontal: "center" },
                        fill: R === 0 ? { fgColor: { rgb: "D9E1F2" } } : {},
                        border: {
                            top: { style: "thin", color: { rgb: "000000" } },
                            bottom: { style: "thin", color: { rgb: "000000" } },
                            left: { style: "thin", color: { rgb: "000000" } },
                            right: { style: "thin", color: { rgb: "000000" } }
                        }
                    };
                }
            }

            wb.SheetNames.push("بيانات الملاك");
            wb.Sheets["بيانات الملاك"] = ws;

            XLSX.writeFile(wb, "owners-data.xlsx");
        }

        // Notification Dropdown Logic
        document.addEventListener('DOMContentLoaded', () => {
            const notificationBell = document.getElementById('notificationBell');
            const notificationsDropdown = document.getElementById('notificationsDropdown');
            const closeDropdown = document.getElementById('closeDropdown');

            // Toggle dropdown visibility
            notificationBell.addEventListener('click', function(event) {
                notificationsDropdown.classList.toggle('show');
                event.stopPropagation(); // Prevent document click from closing immediately
            });

            // Close dropdown when close button is clicked
            closeDropdown.addEventListener('click', function() {
                notificationsDropdown.classList.remove('show');
            });

            // Close dropdown if clicked outside
            document.addEventListener('click', function(event) {
                if (!notificationBell.contains(event.target) && !notificationsDropdown.contains(event.target)) {
                    notificationsDropdown.classList.remove('show');
                }
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
