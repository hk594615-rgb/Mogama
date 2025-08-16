<?php
session_start();
require_once 'dbconnect.php'; // تأكد من أن المسار صحيح ويوفر الاتصال بقاعدة البيانات

// التحقق من تسجيل الدخول
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: auth_login.php');
    exit();
}

// جلب دور المستخدم واسمه من الجلسة
$manager_role = $_SESSION['role'] ?? 'موظف';
$user_full_name = htmlspecialchars($_SESSION['full_name'] ?? 'مدير');

$forms_data = []; // لتخزين النماذج التي سيتم عرضها
$can_approve_column = ''; // العمود الذي يمكن لهذا المدير الموافقة عليه
$can_respond_column = ''; // العمود الذي يمكن لهذا المدير كتابة الرد فيه
$can_respond_date_column = ''; // عمود تاريخ الرد

// تحديد عمود الموافقة والرد الذي يخص هذا المدير بناءً على الدور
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
        $can_approve_column = 'none'; // الأدوار الأخرى (مثل الموظف العادي أو المراقب) لا تظهر لها الطلبات في هذه الصفحة
        break;
}

// فقط إذا كان لدى المدير عمود موافقة محدد
if ($can_approve_column !== 'none') {
    // استعلام لجلب الطلبات من جدول worker_forms
    $sql_worker_forms = "
        SELECT
            'worker_forms' AS source_table,
            wf.id,
            wf.user_id,
            u.full_name COLLATE utf8mb4_unicode_ci AS requester_full_name,
            wf.form_type COLLATE utf8mb4_unicode_ci AS form_type,
            wf.details COLLATE utf8mb4_unicode_ci AS details,
            wf.submission_date AS request_date,
            wf.status COLLATE utf8mb4_unicode_ci AS overall_status,
            wf.general_manager_approval COLLATE utf8mb4_unicode_ci AS general_manager_approval,
            wf.finance_manager_approval COLLATE utf8mb4_unicode_ci AS finance_manager_approval,
            wf.hr_manager_approval COLLATE utf8mb4_unicode_ci AS hr_manager_approval,
            wf.project_manager_approval COLLATE utf8mb4_unicode_ci AS project_manager_approval,
            wf.admin_response COLLATE utf8mb4_unicode_ci AS admin_response,
            NULL AS clearing_reason -- لإعداد عمود مطابق لـ cleared_employees
        FROM `worker_forms` wf
        INNER JOIN `users` u ON wf.user_id = u.id
        -- الشرط هنا لضمان عرض الطلبات التي تحتاج مراجعة هذا المدير أو التي راجعها بالفعل
        WHERE (wf.general_manager_approval = 'Pending' OR wf.finance_manager_approval = 'Pending' OR wf.hr_manager_approval = 'Pending' OR wf.project_manager_approval = 'Pending'
               OR wf.general_manager_approval = 'Approved' OR wf.finance_manager_approval = 'Approved' OR wf.hr_manager_approval = 'Approved' OR wf.project_manager_approval = 'Approved'
               OR wf.general_manager_approval = 'Rejected' OR wf.finance_manager_approval = 'Rejected' OR wf.hr_manager_approval = 'Rejected' OR wf.project_manager_approval = 'Rejected')
    ";

    // استعلام لجلب الطلبات من جدول cleared_employees
    $sql_cleared_employees = "
        SELECT
            'cleared_employees' AS source_table,
            ce.id,
            ce.employee_id AS user_id, -- استخدام employee_id كمماثل لـ user_id
            e.full_name COLLATE utf8mb4_unicode_ci AS requester_full_name, -- جلب اسم الموظف من جدول employees
            'تصفية موظف' COLLATE utf8mb4_unicode_ci AS form_type,
            ce.clearing_notes COLLATE utf8mb4_unicode_ci AS details, -- استخدام ملاحظات التصفية كبديل للتفاصيل
            ce.clearing_date AS request_date, -- تاريخ التصفية هو تاريخ الطلب
            'In Review' COLLATE utf8mb4_unicode_ci AS overall_status, -- حالة عامة لتصفية الموظف إذا كانت قيد المراجعة (هذا سيتم استبداله بالـ calculated status)
            ce.general_manager_approval COLLATE utf8mb4_unicode_ci AS general_manager_approval,
            ce.finance_manager_approval COLLATE utf8mb4_unicode_ci AS finance_manager_approval,
            ce.hr_manager_approval COLLATE utf8mb4_unicode_ci AS hr_manager_approval,
            ce.project_manager_approval COLLATE utf8mb4_unicode_ci AS project_manager_approval,
            ce.clearing_reason COLLATE utf8mb4_unicode_ci AS admin_response, -- استخدام سبب التصفية كبديل لرد المدير
            ce.clearing_reason COLLATE utf8mb4_unicode_ci AS clearing_reason -- إضافة عمود reason لتظهر تفاصيل سبب التصفية
        FROM `cleared_employees` ce
        INNER JOIN `employees` e ON ce.employee_id = e.id -- الربط مع جدول employees لجلب اسم الموظف
        -- الشرط هنا لضمان عرض الطلبات التي تحتاج مراجعة هذا المدير أو التي راجعها بالفعل
        WHERE (ce.general_manager_approval = 'Pending' OR ce.finance_manager_approval = 'Pending' OR ce.hr_manager_approval = 'Pending' OR ce.project_manager_approval = 'Pending'
               OR ce.general_manager_approval = 'Approved' OR ce.finance_manager_approval = 'Approved' OR ce.hr_manager_approval = 'Approved' OR ce.project_manager_approval = 'Approved'
               OR ce.general_manager_approval = 'Rejected' OR ce.finance_manager_approval = 'Rejected' OR ce.hr_manager_approval = 'Rejected' OR ce.project_manager_approval = 'Rejected')
    ";

    // دمج الاستعلامين باستخدام UNION ALL
    $sql = "
        " . $sql_worker_forms . "
        UNION ALL
        " . $sql_cleared_employees . "
        ORDER BY request_date DESC
    ";

    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        error_log("Failed to prepare statement for current_requests.php: " . $conn->error);
        die("حدث خطأ في إعداد الاستعلام. يرجى المحاولة لاحقًا.");
    } else {
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $forms_data[] = $row;
            }
        }
        $stmt->close();
    }
}
$conn->close();

date_default_timezone_set('Asia/Riyadh');
$current_datetime = date('Y-m-d H:i:s');

// دالة لتنسيق حالة الموافقة (لتسهيل العرض في الجدول)
function getApprovalStatusFormatted($status_text) {
    switch ($status_text) {
        case 'Approved':
            return '<span style="color: green; font-weight: bold;">موافق عليه</span>';
        case 'Rejected':
            return '<span style="color: red; font-weight: bold;">مرفوض</span>';
        case 'Pending':
            return '<span style="color: orange; font-weight: bold;">بانتظار المراجعة</span>';
        case 'In Review':
            return '<span style="color: blue; font-weight: bold;">قيد المراجعة</span>';
        default:
            return htmlspecialchars($status_text);
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طلبات النماذج للمراجعة</title>
       <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* CSS Variables for theming */
        :root {
            --primary-color: #007bff;
            --secondary-color: #6c757d;
            --accent-color: #28a745;
            --light-bg-gradient-start: #ece9e6;
            --light-bg-gradient-end: #ffffff;
            --dark-bg-gradient-start: #343a40;
            --dark-bg-gradient-end: #212529;
            --white: #fff;
            --text-color-light: #333;
            --text-color-dark: #f8f9fa;
            --card-bg-light: #ffffff;
            --card-bg-dark: #4a4a4a;
            --border-light: #e0e0e0;
            --border-dark: #666;
            --shadow-light: 0 10px 30px rgba(0, 0, 0, 0.1);
            --shadow-dark: 0 10px 30px rgba(0, 0, 0, 0.4);
            --header-shadow-light: 0 4px 15px rgba(0, 123, 255, 0.3);
            --header-shadow-dark: 0 4px 15px rgba(0, 86, 179, 0.4);
            --footer-bg-light: #333;
            --footer-bg-dark: #222;
            --footer-shadow-light: 0 -4px 15px rgba(0,0,0,0.2);
            --footer-shadow-dark: 0 -4px 15px rgba(0,0,0,0.4);
            --table-header-bg-light: #f2f2f2;
            --table-header-bg-dark: #3a3a3a;
            --table-row-hover-light: #e6e6e6;
            --table-row-hover-dark: #5a5a5a;
            --status-pending: #ffc107;
            --status-accepted: #28a745;
            --status-rejected: #dc3545;
            --status-in-review: #007bff;
        }

        body {
            font-family: 'Cairo', sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(to right, var(--light-bg-gradient-start), var(--light-bg-gradient-end));
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            color: var(--text-color-light);
            direction: rtl;
            text-align: right;
            transition: background-color 0.4s ease, color 0.4s ease;
        }

        header {
            background-color: var(--primary-color);
            color: var(--white);
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--header-shadow-light);
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
            flex-wrap: wrap;
        }

        header h1 {
            margin: 0;
            font-size: 1.8em;
            font-weight: 700;
        }

        .header-controls {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
        }

        .user-info {
            display: flex;
            align-items: center;
            margin-left: 20px;
            white-space: nowrap;
        }

        .user-info i {
            margin-left: 10px;
            font-size: 1.5em;
        }

        .user-info span {
            font-size: 1.1em;
        }

        .main-content {
            flex-grow: 1;
            padding: 40px 20px;
            max-width: 1200px;
            margin: 30px auto;
            background-color: var(--card-bg-light);
            border-radius: 15px;
            box-shadow: var(--shadow-light);
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
        }

        .main-content h2 {
            text-align: center;
            color: var(--text-color-light);
            margin-bottom: 40px;
            font-size: 2.2em;
            font-weight: 700;
            position: relative;
            padding-bottom: 10px;
        }
        .main-content h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background-color: var(--primary-color);
            border-radius: 2px;
        }

        .forms-table-container {
            overflow-x: auto;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .forms-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background-color: var(--white);
            border-radius: 10px;
            overflow: hidden;
        }

        .forms-table th,
        .forms-table td {
            padding: 15px;
            text-align: right;
            border-bottom: 1px solid var(--border-light);
            vertical-align: top;
        }

        /* تحسين عرض النصوص الطويلة */
        .forms-table td.details-cell {
            max-width: 250px; /* أو أي عرض مناسب */
            word-wrap: break-word; /* يضمن التفاف الكلمات الطويلة */
        }


        .forms-table th {
            background-color: var(--table-header-bg-light);
            color: var(--text-color-light);
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.9em;
        }

        .forms-table tbody tr:last-child td {
            border-bottom: none;
        }

        .forms-table tbody tr:hover {
            background-color: var(--table-row-hover-light);
            transition: background-color 0.2s ease;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
            color: var(--white);
            text-align: center;
            min-width: 90px;
        }

        .status-badge.pending { background-color: var(--status-pending); }
        .status-badge.in-review { background-color: var(--status-in-review); }
        .status-badge.approved { background-color: var(--status-accepted); }
        .status-badge.rejected { background-color: var(--status-rejected); }
        .status-badge.mixed { background-color: #ff8c00; } /* A new color for mixed - though we're removing mixed logic, keeping the class for safety */


        .approval-status {
            font-size: 0.85em;
            color: #555;
            margin-top: 5px;
            display: block;
        }
        .action-buttons button {
            padding: 8px 15px;
            margin: 5px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.2s ease, transform 0.1s ease;
            white-space: nowrap; /* لمنع تكسير النص */
        }
        .action-buttons button.accept { background-color: #28a745; color: white; }
        .action-buttons button.accept:hover { background-color: #218838; transform: translateY(-1px); }
        .action-buttons button.reject { background-color: #dc3545; color: white; }
        .action-buttons button.reject:hover { background-color: #c82333; transform: translateY(-1px); }
        .action-buttons button.edit-response { background-color: #007bff; color: white; }
        .action-buttons button.edit-response:hover { background-color: #0056b3; transform: translateY(-1px); }
        /* Style for the new View Details button */
        .action-buttons button.view-details {
            background-color: #6c757d; /* A neutral color */
            color: white;
        }
        .action-buttons button.view-details:hover {
            background-color: #5a6268;
            transform: translateY(-1px);
        }


        footer {
            background-color: var(--footer-bg-light);
            color: var(--white);
            text-align: center;
            padding: 15px 0;
            margin-top: auto;
            box-shadow: var(--footer-shadow-light);
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
        }

        .footer-datetime {
            font-size: 0.9em;
            opacity: 0.8;
            margin-bottom: 5px;
        }

        .btn-theme-toggle {
            background-color: var(--secondary-color);
            color: white;
            border: none;
            border-radius: 50%;
            width: 48px;
            height: 48px;
            display: flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
            font-size: 1.4em;
            position: fixed;
            bottom: 25px;
            left: 25px;
            z-index: 1000;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .btn-theme-toggle:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
        }

        .btn-theme-toggle .fa-moon { display: inline-block; }
        .btn-theme-toggle .fa-sun { display: none; }

        /* Dark Mode Styles */
        body.dark-mode {
            background: linear-gradient(to right, var(--dark-bg-gradient-start), var(--dark-bg-gradient-end));
            color: var(--text-color-dark);
        }

        body.dark-mode header { background-color: #0056b3; box-shadow: var(--header-shadow-dark); }
        body.dark-mode .main-content { background-color: var(--card-bg-dark); box-shadow: var(--shadow-dark); }
        body.dark-mode .main-content h2 { color: var(--text-color-dark); }
        body.dark-mode .main-content h2::after { background-color: #0099ff; }
        body.dark-mode .forms-table { background-color: #3f4042; }
        body.dark-mode .forms-table th { background-color: var(--table-header-bg-dark); color: var(--text-color-dark); }
        body.dark-mode .forms-table td { border-bottom-color: var(--border-dark); }
        body.dark-mode .forms-table tbody tr:hover { background-color: var(--table-row-hover-dark); }
        body.dark-mode footer { background-color: var(--footer-bg-dark); box-shadow: var(--footer-shadow-dark); }
        body.dark-mode .btn-theme-toggle { background-color: #f0ad4e; }
        body.dark-mode .btn-theme-toggle:hover { background-color: #eea236; }
        body.dark-mode .btn-theme-toggle .fa-moon { display: none; }
        body.dark-mode .btn-theme-toggle .fa-sun { display: inline-block; }
        body.dark-mode .approval-status { color: #ccc; }
        body.dark-mode .action-buttons button.accept { background-color: #218838; }
        body.dark-mode .action-buttons button.accept:hover { background-color: #1e7e34; }
        body.dark-mode .action-buttons button.reject { background-color: #c82333; }
        body.dark-mode .action-buttons button.reject:hover { background-color: #bd2130; }
        body.dark-mode .action-buttons button.edit-response { background-color: #0056b3; }
        body.dark-mode .action-buttons button.edit-response:hover { background-color: #004085; }


        @media (max-width: 992px) {
            .main-content { padding: 30px 15px; }
        }

        @media (max-width: 768px) {
            header { flex-direction: column; align-items: flex-end; padding: 15px; }
            header h1 { width: 100%; text-align: right; margin-bottom: 15px; }
            .header-controls { flex-direction: column; width: 100%; align-items: flex-end; }
            .user-info { margin-left: 0; margin-bottom: 15px; width: 100%; justify-content: flex-end; }
            .main-content h2 { font-size: 1.8em; }
            .forms-table th, .forms-table td { padding: 10px; font-size: 0.9em; }
            .btn-theme-toggle { width: 40px; height: 40px; font-size: 1.2em; bottom: 15px; left: 15px; }
        }
        .nav-links {
            text-align: center;
            margin-top: 20px;
        }
        .nav-links a {
            display: inline-block;
            padding: 10px 15px;
            margin: 0 5px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s ease;
        }
        .nav-links a:hover {
            background-color: #0056b3;
        }
        .filter-buttons {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.filter-button {
    padding: 10px 20px;
    border-radius: 8px;
    border: 2px solid transparent;
    font-size: 1em;
    font-weight: 600;
    color: var(--white);
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    background-color: green;
    gap: 8px;
}

.filter-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(0,0,0,0.15);
}

/* تصميم الزر عند تفعيله */
.filter-button.active {
border-color: #708c64;
  transform: translateY(-2px);
  box-shadow: 0 6px 15px rgba(0,0,0,0.2);
  background-color: green;
}


/* ألوان مختلفة لأنواع الطلبات */
.filter-button.leave {
    background-color: #3498db; /* أزرق */
}

.filter-button.clearing {
    background-color: #e74c3c; /* أحمر */
}

#clear-filter-btn {
    background-color: var(--secondary-color);
    color: var(--white);
    border: 2px solid transparent;
    display: none; /* إخفاؤه مبدئياً */
}

#clear-filter-btn:hover {
    background-color: #5a6268;
}

    </style>
</head>
<body>

 <header>
    <h1>
        <img src="images/logotn.png" alt="شعار الشركة" style="height: 85px; vertical-align: middle; margin-left: 10px;">
        طلبات قيد النظر
    </h1>
    <div class="header-controls">
        <div class="user-info">
            <i class="fas fa-user-circle"></i>
        </div>
    </div>
</header>

<main class="main-content">
    <?php if ($can_approve_column === 'none'): ?>
        <p style="text-align: center; font-size: 1.2em; color: #dc3545;">ليس لديك الصلاحية لمراجعة الطلبات أو تعديلها.</p>
    <?php else: ?>
        <h2>طلبات قيد الرد: </h2>
        <div class="filter-buttons">
            <?php
            // حساب عدد الطلبات لكل نوع
            $form_counts = array_count_values(array_column($forms_data, 'form_type'));

            // عرض زر لكل نوع طلب إذا كان العدد أكبر من صفر
            foreach ($form_counts as $type => $count) {
                // التأكد من أن نوع الطلب هو أحد الأنواع المدعومة
                if ($count > 0 && ($type === 'طلب إجازة' || $type === 'تصفية موظف' || $type === 'طلب ترصيد حساب' || $type === 'طلب استلام عهدة' || $type === 'طلب سلفة')) {
                    $class = '';
                    switch ($type) {
                        case 'طلب إجازة':
                            $class = 'leave';
                            break;
                        case 'تصفية موظف':
                            $class = 'clearing';
                            break;
                        case 'ترصيد حساب':
                            $class = 'balance';
                            break;
                        case 'استلام عهدة':
                            $class = 'custody';
                            break;
                        case 'سلفة':
                            $class = 'advance';
                            break;
                    }
                    // استخدام trim() هنا أيضًا للتأكد من عدم وجود مسافات زائدة في الـ data-form-type
                    echo '<button class="filter-button ' . $class . '" data-form-type="' . htmlspecialchars(trim($type)) . '">' . htmlspecialchars($type) . ' (' . $count . ')</button>';
                }
            }
            ?>
            <button id="clear-filter-btn" class="filter-button"><i class="fas fa-times"></i> إلغاء التصفية</button>
        </div>
        <div class="forms-table-container">
            <table class="forms-table">
                <thead>
                    <tr>
                        <th>رقم الطلب</th>
                        <th>مقدم الطلب</th>
                        <th>نوع الطلب</th>
                        <th>التفاصيل/السبب</th>
                        <th>تاريخ الطلب</th>
                        <th>حالة الطلب لديك</th>
                        <th>الحالة النهائية</th>
                        <th>موافقة المدير العام</th>
                        <th>موافقة المالية</th>
                        <th>موافقة الموارد البشرية</th>
                        <th>موافقة المشاريع</th>
                        <th>الإجراء</th>
                    </tr>
                </thead>
                <tbody id="formsTableBody">
                    <?php if (!empty($forms_data)): ?>
                        <?php $counter = 1; ?>
                        <?php foreach ($forms_data as $form):
                            // Calculate overall status based on new rules
                            $gm_status = $form['general_manager_approval'];
                            $finance_status = $form['finance_manager_approval'];
                            $hr_status = $form['hr_manager_approval'];
                            $project_status = $form['project_manager_approval'];

                            $approved_count = 0;
                            $rejected_count = 0;

                            $statuses = [$gm_status, $finance_status, $hr_status, $project_status];

                            foreach ($statuses as $status) {
                                if ($status === 'Approved') {
                                    $approved_count++;
                                } elseif ($status === 'Rejected') {
                                    $rejected_count++;
                                }
                            }

                            $calculated_overall_status_text = '';
                            $calculated_overall_status_class = '';

                            if ($approved_count === 4) { // All managers have approved
                                $calculated_overall_status_text = 'مقبول';
                                $calculated_overall_status_class = 'approved';
                            } elseif ($rejected_count > 0) { // Any manager has rejected
                                $calculated_overall_status_text = 'مرفوض';
                                $calculated_overall_status_class = 'rejected';
                            } else { // Any mix of Approved/Rejected or any Pending
                                $calculated_overall_status_text = 'قيد المراجعة';
                                $calculated_overall_status_class = 'in-review';
                            }
                        ?>
                            <tr data-request-id="<?php echo $form['id']; ?>" data-approval-column="<?php echo htmlspecialchars($can_approve_column); ?>" data-source-table-type="<?php echo htmlspecialchars($form['source_table']); ?>" data-full-name="<?php echo htmlspecialchars($form['requester_full_name']); ?>" data-form-type="<?php echo htmlspecialchars(trim($form['form_type'])); ?>">
                                <td><?php echo $counter; ?></td>
                                <td><?php echo htmlspecialchars($form['requester_full_name']); ?></td>
                                <td><?php echo htmlspecialchars($form['form_type']); ?></td>
                                <td class="details-cell"><?php echo nl2br(htmlspecialchars($form['details'])); ?></td>
                                <td><?php echo htmlspecialchars($form['request_date']); ?></td>
                                <td class="current-manager-status">
                                    <?php echo getApprovalStatusFormatted($form[$can_approve_column]); ?>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $calculated_overall_status_class; ?>">
                                        <?php echo htmlspecialchars($calculated_overall_status_text); ?>
                                    </span>
                                </td>
                                <td><?php echo getApprovalStatusFormatted($form['general_manager_approval']); ?></td>
                                <td><?php echo getApprovalStatusFormatted($form['finance_manager_approval']); ?></td>
                                <td><?php echo getApprovalStatusFormatted($form['hr_manager_approval']); ?></td>
                                <td><?php echo getApprovalStatusFormatted($form['project_manager_approval']); ?></td>
                                <td class="action-buttons">
                                    <!-- زر عرض التفاصيل الجديد -->
                                    <button class="view-details"
                                            data-id="<?php echo $form['id']; ?>"
                                            data-source-table-type="<?php echo htmlspecialchars($form['source_table']); ?>">
                                        عرض التفاصيل
                                    </button>
                                    <?php if ($form[$can_approve_column] === 'Pending'): ?>
                                        <button class="accept" data-id="<?php echo $form['id']; ?>">قبول</button>
                                        <button class="reject" data-id="<?php echo $form['id']; ?>">رفض</button>
                                    <?php else: ?>
                                        <button class="edit-response" data-id="<?php echo $form['id']; ?>">تعديل الرد</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php $counter++; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="12" style="text-align: center; padding: 20px;">لا توجد طلبات حالياً تتطلب مراجعتك أو قمت بمراجعتها.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
  <div class="nav-links">
        <a href="dashboard.php">العودة للوحة التحكم</a>
        <!-- الزر الجديد لحذف جميع الطلبات -->
        
    </div>
</main>

<footer>

    <p>&copy;جميع الطلبات محفوظة وتخضع لحقوق النشر - منصة مُجمع</p>
</footer>



<button id="themeToggle" class="btn-theme-toggle" title="تبديل الوضع الفاتح/الداكن">
    <i class="fas fa-moon"></i>
    <i class="fas fa-sun"></i>
</button>
   
<script>
    document.addEventListener('DOMContentLoaded', function() {
    // منطق تبديل المظهر (Theme Toggle)
    const body = document.body;
    const themeToggleBtn = document.getElementById('themeToggle');

    function applyTheme(theme) {
        if (theme === 'dark') {
            body.classList.add('dark-mode');
        } else {
            body.classList.remove('dark-mode');
        }
        localStorage.setItem('theme', theme);
    }

    const savedTheme = localStorage.getItem('theme');
    if (savedTheme) {
        applyTheme(savedTheme);
    } else {
        applyTheme('light'); // الوضع الافتراضي هو الفاتح
    }

    themeToggleBtn.addEventListener('click', function() {
        if (body.classList.contains('dark-mode')) {
            applyTheme('light');
        } else {
            applyTheme('dark');
        }
    });

    // معالجة أزرار القبول/الرفض (التي تتفاعل مع handle_request_action.php)
    const formsTableBody = document.getElementById('formsTableBody');

    // دالة لإرسال الإجراء إلى الخادم (للقبول والرفض الأولي)
    function sendAction(requestId, action, rowElement, sourceTableType, approvalColumn) {
        fetch('handle_request_action.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                request_id: requestId,
                action: action,
                is_edit: false, // هذا يشير إلى أننا لسنا في وضع التعديل
                approval_column: approvalColumn,
                source_table_type: sourceTableType // إرسال نوع الجدول لتحديد أي جدول يتم تحديثه
            }),
        })
        .then(response => {
            if (!response.ok) {
                return response.text().then(text => {
                    try {
                        const errorData = JSON.parse(text);
                        throw new Error(errorData.message || 'خطأ في استجابة الخادم.');
                    } catch (e) {
                        throw new Error('خطأ في الاتصال بالخادم أو تنسيق استجابة غير صالح. الاستجابة الخام: ' + text);
                    }
                });
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                alert(data.message);
                // تحديث خلية حالة المدير الحالي
                const currentManagerStatusCell = rowElement.querySelector('.current-manager-status');
                if (currentManagerStatusCell) {
                    currentManagerStatusCell.innerHTML = getApprovalStatusFormattedJS(action === 'accept' ? 'Approved' : 'Rejected');
                }

                // تحديث أزرار الإجراء: إزالة القبول/الرفض، وإظهار التعديل
                const actionButtonsCell = rowElement.querySelector('.action-buttons');
                if (actionButtonsCell) {
                    actionButtonsCell.innerHTML = `
                        <button class="view-details"
                                data-id="${requestId}"
                                data-source-table-type="${sourceTableType}">
                            عرض التفاصيل
                        </button>
                        <button class="edit-response" data-id="${requestId}">تعديل الرد</button>
                    `;
                }

                // إعادة تحميل الصفحة لضمان تحديث الحالة الإجمالية (يتم حسابها على الخادم)
                window.location.reload();


            } else {
                alert('خطأ: ' + (data.message || 'حدث خطأ غير معروف.'));
            }
        })
        .catch((error) => {
            console.error('Error:', error);
            alert('حدث خطأ في الاتصال بالخادم: ' + error.message);
        });
    }

    // دالة لتنسيق حالة الموافقة في JavaScript (تحاكي دالة getApprovalStatusFormatted في PHP)
    function getApprovalStatusFormattedJS(status_text) {
        switch (status_text) {
            case 'Approved':
                return '<span style="color: green; font-weight: bold;">موافق عليه</span>';
            case 'Rejected':
                return '<span style="color: red; font-weight: bold;">مرفوض</span>';
            case 'Pending':
                return '<span style="color: orange; font-weight: bold;">بانتظار المراجعة</span>';
            case 'In Review':
                return '<span style="color: blue; font-weight: bold;">قيد المراجعة</span>';
            default:
                return status_text; // قيمة احتياطية لأي حالة أخرى
        }
    }

    // دالة جديدة للتعامل مع زر "عرض التفاصيل"
    function viewRequestDetails(requestId, sourceTableType) {
        window.location.href = `view_request_details.php?id=${requestId}&type=${sourceTableType}`;
    }

    formsTableBody.addEventListener('click', function(event) {
        const target = event.target;
        if (target.classList.contains('accept') || target.classList.contains('reject')) {
            const requestId = target.dataset.id;
            const action = target.classList.contains('accept') ? 'accept' : 'reject';
            const rowElement = target.closest('tr');
            const sourceTableType = rowElement.dataset.sourceTableType;
            const approvalColumn = rowElement.dataset.approvalColumn; // جلب عمود الموافقة المحدد

            if (confirm('هل أنت متأكد من ' + (action === 'accept' ? 'قبول' : 'رفض') + ' هذا الطلب؟')) {
                sendAction(requestId, action, rowElement, sourceTableType, approvalColumn);
            }
        } else if (target.classList.contains('edit-response')) {
            const requestId = target.dataset.id;
            const rowElement = target.closest('tr');
            const sourceTableType = rowElement.dataset.sourceTableType;
            const employeeName = rowElement.dataset.fullName;
            // التوجيه إلى صفحة التعديل
            // تم تعديل هذا السطر لإضافة id الطلب
            window.location.href = 'edit_manager_response.php?id=' + requestId + '&employee_name=' + encodeURIComponent(employeeName) + '&type=' + sourceTableType;
        } else if (target.classList.contains('view-details')) { // معالجة زر عرض التفاصيل الجديد
            const requestId = target.dataset.id;
            const sourceTableType = target.dataset.sourceTableType;
            viewRequestDetails(requestId, sourceTableType);
        }
    });

    // الكود الجديد لأزرار التصفية
    const tableBody = document.querySelector('.forms-table tbody');
    const filterButtonsContainer = document.querySelector('.filter-buttons');
    const clearFilterBtn = document.getElementById('clear-filter-btn');

    let activeFilter = null;

    // معالجة حدث الضغط على أزرار التصفية
    filterButtonsContainer.addEventListener('click', (event) => {
        const target = event.target.closest('.filter-button');
        if (!target) return;

        if (target.id === 'clear-filter-btn') {
            clearFilter();
            return;
        }

        const formType = target.dataset.formType;

        if (activeFilter === formType) {
            clearFilter();
        } else {
            applyFilter(formType);
        }
    });

    // دالة لتطبيق التصفية
    function applyFilter(formType) {
        const rows = tableBody.querySelectorAll('tr');
        rows.forEach(row => {
            // استخدام .trim() لإزالة المسافات الزائدة
            if (row.dataset.formType.trim() === formType.trim()) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });

        // تحديث حالة الأزرار
        document.querySelectorAll('.filter-button').forEach(btn => btn.classList.remove('active'));
        const activeButton = document.querySelector(`.filter-button[data-form-type="${formType}"]`);
        if (activeButton) {
            activeButton.classList.add('active');
        }

        // إظهار زر "إلغاء التصفية"
        clearFilterBtn.style.display = 'block';
        activeFilter = formType;
    }

    // دالة لإلغاء التصفية
    function clearFilter() {
        const rows = tableBody.querySelectorAll('tr');
        rows.forEach(row => {
            row.style.display = ''; // إظهار جميع الصفوف
        });

        // إعادة الأزرار إلى حالتها الطبيعية
        document.querySelectorAll('.filter-button').forEach(btn => btn.classList.remove('active'));
        clearFilterBtn.style.display = 'none';
        activeFilter = null;
    }
});
    </script>
</body>
</html>
