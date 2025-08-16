<?php
session_start();

// تضمين ملف الاتصال بقاعدة البيانات
// تأكد أن ملف dbconnect.php موجود في نفس المجلد ويحتوي على كود الاتصال بقاعدة البيانات
include 'dbconnect.php'; 

// تعريف ثوابت لفئات العمال لتجنب الأخطاء الإملائية
define('CATEGORY_A', 'الفئة أ');
define('CATEGORY_B', 'الفئة ب'); // احتفظ بها إذا كنت تستخدمها في مكان آخر

$user_full_name = 'مستخدم'; // القيمة الافتراضية
$iqama_confirmed = isset($_SESSION['iqama_confirmed']) ? $_SESSION['iqama_confirmed'] : false;

// متغيرات لحساب استحقاق الإجازة السنوية
$annual_leave_eligibility_status = false; // هل الموظف مستحق إجازة سنوية؟ (نعم/لا)
$remaining_time_to_eligibility_message = ''; // رسالة توضح الوقت المتبقي للاستحقاق
$leave_balance_display = '0 أيام'; // رصيد الإجازات السنوية المستحق (30 أو 60 يومًا)
$eligibility_message_class = 'info'; // لتلوين الرسالة (success/error/info)

// متغير لتخزين فئة الموظف لتحديد مسار لوحة التحكم
$employee_labor_category = null; // القيمة الافتراضية

// التأكد من أن المستخدم مسجل الدخول قبل عرض النموذج
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: auth_login.php');
    exit();
}

// يمكننا جلب اسم المستخدم والكود الوظيفي لعرضه في الصفحة وللاستخدام في التحقق
$user_full_name = htmlspecialchars($_SESSION['full_name'] ?? 'مستخدم');
// افتراض أن الكود الوظيفي يتم تخزينه في الجلسة عند تسجيل الدخول
$session_employee_access_code = $_SESSION['employee_access_code'] ?? null; 

// معالجة طلب تأكيد رقم الإقامة


// جلب اسم المستخدم وفئة الموظف إذا كان مؤكداً في الجلسة
if (isset($_SESSION['full_name']) && isset($_SESSION['iqama_confirmed']) && $_SESSION['iqama_confirmed']) {
    $user_full_name = htmlspecialchars($_SESSION['full_name']);
    $employee_labor_category = $_SESSION['labor_category'] ?? null; // **جلب فئة الموظف من الجلسة**

    // --- منطق حساب استحقاق الإجازة السنوية ---
    if (isset($_SESSION['iqama_number'])) {
        $iqama_number_for_lookup = $_SESSION['iqama_number'];

        // تم إضافة labor_category إلى الاستعلام لضمان أننا نحصل على أحدث البيانات إذا لم تكن في الجلسة
        // ولكن بما أننا نخزنها في الجلسة عند التأكيد، يمكننا استخدام $_SESSION['labor_category'] مباشرة
        $sql_employee_details = "SELECT labor_category, last_vacation_date, hire_date FROM employees WHERE iqama_number = ?";
        $stmt_employee_details = $conn->prepare($sql_employee_details);
        
        if ($stmt_employee_details) {
            $stmt_employee_details->bind_param("s", $iqama_number_for_lookup);
            $stmt_employee_details->execute();
            $result_employee_details = $stmt_employee_details->get_result();

            if ($result_employee_details->num_rows > 0) {
                $employee_details = $result_employee_details->fetch_assoc();
                $employee_category_for_leave_calc = $employee_details['labor_category']; // استخدم هذه لحساب الإجازة
                $last_vacation_date_str = $employee_details['last_vacation_date'];
                $hire_date_str = $employee_details['hire_date'];

                $current_date = new DateTime();
                $start_date_for_calculation = null;

                // تحديد تاريخ البدء لحساب الاستحقاق (آخر إجازة أو تاريخ التعيين)
                if (!empty($last_vacation_date_str) && $last_vacation_date_str != '0000-00-00') {
                    $start_date_for_calculation = new DateTime($last_vacation_date_str);
                } elseif (!empty($hire_date_str) && $hire_date_str != '0000-00-00') {
                    $start_date_for_calculation = new DateTime($hire_date_str);
                }

                if ($start_date_for_calculation) {
                    if ($employee_category_for_leave_calc == CATEGORY_A) { // الفئة أ: شهر (30 يوم) كل سنة
                        $next_eligibility_date = clone $start_date_for_calculation;
                        $next_eligibility_date->modify('+1 year');

                        if ($current_date >= $next_eligibility_date) {
                            $annual_leave_eligibility_status = true;
                            $leave_balance_display = '30 يوماً';
                            $remaining_time_to_eligibility_message = 'نعم، أنت مستحق للإجازة السنوية.';
                            $eligibility_message_class = 'success';
                        } else {
                            $interval = $current_date->diff($next_eligibility_date);
                            $remaining_years = $interval->y;
                            $remaining_months = $interval->m;
                            $remaining_days = $interval->d;
                            $remaining_time_to_eligibility_message = "لا، لست مستحقًا بعد. متبقي على الاستحقاق: ";
                            if ($remaining_years > 0) $remaining_time_to_eligibility_message .= "$remaining_years سنة و";
                            if ($remaining_months > 0) $remaining_time_to_eligibility_message .= "$remaining_months شهر و";
                            $remaining_time_to_eligibility_message .= "$remaining_days يوم.";
                            $eligibility_message_class = 'error';
                        }
                    } elseif ($employee_category_for_leave_calc == CATEGORY_B) { // الفئة ب: شهرين (60 يوم) كل سنتين
                        $next_eligibility_date = clone $start_date_for_calculation;
                        $next_eligibility_date->modify('+2 years');

                        if ($current_date >= $next_eligibility_date) {
                            $annual_leave_eligibility_status = true;
                            $leave_balance_display = '60 يوماً';
                            $remaining_time_to_eligibility_message = 'نعم، أنت مستحق للإجازة السنوية.';
                            $eligibility_message_class = 'success';
                        } else {
                            $interval = $current_date->diff($next_eligibility_date);
                            $remaining_years = $interval->y;
                            $remaining_months = $interval->m;
                            $remaining_days = $interval->d;
                            $remaining_time_to_eligibility_message = "لا، لست مستحقًا بعد. متبقي على الاستحقاق: ";
                            if ($remaining_years > 0) $remaining_time_to_eligibility_message .= "$remaining_years سنة و";
                            if ($remaining_months > 0) $remaining_time_to_eligibility_message .= "$remaining_months شهر و";
                            $remaining_time_to_eligibility_message .= "$remaining_days يوم.";
                            $eligibility_message_class = 'error';
                        }
                    } else {
                        $annual_leave_eligibility_status = false;
                        $remaining_time_to_eligibility_message = "لا يمكن حساب استحقاق الإجازة السنوية لفئة الموظف هذه.";
                        $eligibility_message_class = 'info';
                    }
                } else {
                    $annual_leave_eligibility_status = false;
                    $remaining_time_to_eligibility_message = "تاريخ التعيين أو آخر إجازة غير متوفر لحساب استحقاق الإجازة السنوية.";
                    $eligibility_message_class = 'info';
                }
            } else {
                $annual_leave_eligibility_status = false;
                $remaining_time_to_eligibility_message = "تعذر العثور على تفاصيل الموظف لحساب استحقاق الإجازة السنوية.";
                $eligibility_message_class = 'error';
            }
            $stmt_employee_details->close();
        } else {
             // تسجيل الخطأ في السجلات (للمطور)
            error_log("خطأ في تحضير الاستعلام (employee_details): " . $conn->error);
            $annual_leave_eligibility_status = false;
            $remaining_time_to_eligibility_message = "حدث خطأ في النظام أثناء جلب تفاصيل الموظف.";
            $eligibility_message_class = 'error';
        }
    }
}

// عرض رسائل النجاح أو الخطأ إذا كانت موجودة في session
$message = '';
$message_class = '';
if (isset($_SESSION['message'])) {
    $message = htmlspecialchars($_SESSION['message']);
    // تحديد فئة الرسالة بناءً على محتواها (يمكن تحسين هذا ليكون أكثر دقة)
    $message_class = (strpos($_SESSION['message'], 'تم') !== false || strpos($_SESSION['message'], 'مرحباً بك') !== false) ? 'success' : 'error';
    unset($_SESSION['message']); // مسح الرسالة بعد عرضها
}

// أغلق الاتصال بقاعدة البيانات في نهاية الملف
// تأكد من أن $conn موجود قبل محاولة إغلاقه
if (isset($conn) && $conn->ping()) {
    $conn->close();
}

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقديم طلب جديد</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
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
            --header-shadow-dark: 0 44px 15px rgba(0, 86, 179, 0.4);
            --footer-bg-light: #333;
            --footer-bg-dark: #222;
            --footer-shadow-light: 0 -4px 15px rgba(0,0,0,0.2);
            --footer-shadow-dark: 0 -4px 15px rgba(0,0,0,0.4);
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
            margin-right: auto; /* Push user info to the right */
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
        
        /* Style for the dashboard link in header */
        .header-controls .dashboard-link-header {
            display: inline-block;
            padding: 10px 15px;
            margin-left: 20px; /* Add margin to separate from user info */
            background-color: #0056b3; /* Slightly darker blue */
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s ease;
        }
        .header-controls .dashboard-link-header:hover {
            background-color: #004085;
        }


        .main-content {
            flex-grow: 1;
            padding: 40px 20px;
            max-width: 800px;
            margin: 30px auto;
            background-color: var(--card-bg-light);
            border-radius: 15px;
            box-shadow: var(--shadow-light);
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
        }

        .main-content h2 {
            text-align: center;
            color: var(--text-color-light);
            margin-bottom: 30px;
            font-size: 2em;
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
            width: 80px;
            height: 4px;
            background-color: var(--primary-color);
            border-radius: 2px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: var(--text-color-light);
        }

        .form-group input[type="text"],
        .form-group textarea,
        .form-group select,
        .form-group input[type="date"],
        .form-group input[type="number"] { /* Added number type */
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border-light);
            border-radius: 8px;
            font-size: 1em;
            color: var(--text-color-light);
            background-color: var(--white);
            box-sizing: border-box; /* Ensures padding doesn't affect total width */
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-group input[type="submit"],
        .form-group button {
            display: block;
            width: 100%;
            padding: 15px;
            background-color: var(--primary-color);
            color: var(--white);
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease;
            margin-top: 30px;
        }

        .form-group input[type="submit"]:hover,
        .form-group button:hover {
            background-color: #0056b3;
            transform: translateY(-2px);
        }

        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-weight: bold;
            text-align: center;
        }

        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .message.info { /* New style for info messages */
            background-color: #e2e3e5;
            color: #383d41;
            border: 1px solid #d6d8db;
        }
        .message.warning { /* New style for warning messages */
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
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
        body.dark-mode .form-group label { color: var(--text-color-dark); }
        body.dark-mode .form-group input[type="text"],
        body.dark-mode .form-group textarea,
        body.dark-mode .form-group select,
        body.dark-mode .form-group input[type="date"],
        body.dark-mode .form-group input[type="number"] { /* Added number type */
            border-color: var(--border-dark);
            background-color: var(--card-bg-dark);
            color: var(--text-color-dark);
        }
        body.dark-mode .form-group input[type="submit"] { background-color: #0056b3; }
        body.dark-mode .form-group input[type="submit"]:hover { background-color: #004085; }
        body.dark-mode footer { background-color: var(--footer-bg-dark); box-shadow: var(--footer-shadow-dark); }
        body.dark-mode .btn-theme-toggle { background-color: #f0ad4e; }
        body.dark-mode .btn-theme-toggle:hover { background-color: #eea236; }
        body.dark-mode .btn-theme-toggle .fa-moon { display: none; }
        body.dark-mode .btn-theme-toggle .fa-sun { display: inline-block; }
        body.dark-mode .header-controls .dashboard-link-header { background-color: #007bff; }
        body.dark-mode .header-controls .dashboard-link-header:hover { background-color: #0056b3; }
    </style>
</head>
<body>

     <header>
    <h1>نظام إدارة الموظفين</h1>
    <div class="header-controls">
        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            <a href="profile.php" style="color: inherit; text-decoration: none;">
                <span>مرحباً، <?php echo $user_full_name; ?></span>
            </a>
        </div>
        <a href="dashboard_actions.php" class="dashboard-link-header">العودة للوحة التحكم</a>
    </div>
</header>

    <main class="main-content">
        <h2>تقديم طلب جديد</h2>

        <?php if ($message): ?>
            <div class="message <?php echo $message_class; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        
            <form action="process_request.php" method="POST">
                <div class="form-group">
                    <label for="form_type">نوع الطلب:</label>
                    <select id="form_type" name="form_type" required>
                        <option value="">اختر نوع الطلب</option>
                        <option value="طلب إجازة">طلب إجازة</option>
                        <option value="طلب سلفة">طلب سلفة</option>
                        <option value="طلب استلام عهدة">طلب استلام عهدة</option>
                        <option value="طلب ترصيد حساب">طلب ترصيد حساب</option>
                       
                        <option value="أخرى">أخرى (اذكر التفاصيل)</option>
                    </select>
                </div>

                <div class="form-group" id="loanAmountGroup" style="display: none;">
                    <label for="loan_amount">المبلغ المطلوب (ر.س):</label>
                    <input type="number" id="loan_amount" name="loan_amount" min="1" step="any" placeholder="أدخل المبلغ المطلوب">
                </div>

                <div class="form-group" id="loanDateGroup" style="display: none;">
                    <label for="loan_request_date">تاريخ طلب السلفة:</label>
                    <input type="date" id="loan_request_date" name="loan_request_date">
                </div>
                <div class="form-group" id="recipientNameGroup" style="display: none;">
                    <label for="recipient_name">اسم المستلم:</label>
                    <input type="text" id="recipient_name" name="recipient_name" placeholder="أدخل اسم المستلم">
                </div>

                <div class="form-group" id="delivererNameGroup" style="display: none;">
                    <label for="deliverer_name">اسم مسئول التسليم:</label>
                    <input type="text" id="deliverer_name" name="deliverer_name" placeholder="أدخل اسم مسئول التسليم">
                </div>

                <div class="form-group" id="deliveryDateGroup" style="display: none;">
                    <label for="delivery_date">تاريخ التسليم:</label>
                    <input type="date" id="delivery_date" name="delivery_date">
                </div>

                <div class="form-group" id="assetDetailsGroup" style="display: none;">
                    <label for="asset_details">تفاصيل العهدة:</label>
                    <textarea id="asset_details" name="asset_details" rows="4" placeholder="اذكر تفاصيل العهدة (مثل نوعها، موديلها، حالتها، رقمها التسلسلي إن وجد)"></textarea>
                </div>
                <div class="form-group" id="resignationDateGroup" style="display: none;">
                    <label for="resignation_date">تاريخ تقديم طلب الاستقالة:</label>
                    <input type="date" id="resignation_date" name="resignation_date">
                </div>

                <div class="form-group" id="settlementAmountGroup" style="display: none;">
                    <label for="settlement_amount">مبلغ التسوية المستحق (ر.س):</label>
                    <input type="number" id="settlement_amount" name="settlement_amount" min="0" step="any" placeholder="أدخل مبلغ التسوية">
                </div>

                <div class="form-group" id="resignationReasonGroup" style="display: none;">
                    <label for="resignation_reason">سبب الاستقالة:</label>
                    <textarea id="resignation_reason" name="resignation_reason" rows="4" placeholder="اذكر سبب الاستقالة بوضوح"></textarea>
                </div>
                <div class="form-group" id="leaveTypeGroup" style="display: none;">
                    <label for="leave_type">نوع الإجازة:</label>
                    <select id="leave_type" name="leave_type">
                        <option value="">اختر نوع الإجازة</option>
                        <option value="سنوية">سنوية</option>
                        <option value="داخلية">داخلية</option>
                        <option value="مرضية">مرضية</option>
                        <option value="طارئة">طارئة</option>
                    </select>
                </div>

                <div class="form-group leave-date-fields" style="display: none;">
                    <label for="start_date">بداية الإجازة:</label>
                    <input type="date" id="start_date" name="start_date">
                </div>

                <div class="form-group leave-date-fields" style="display: none;">
                    <label for="end_date">نهاية الإجازة:</label>
                    <input type="date" id="end_date" name="end_date">
                </div>

                <div class="form-group leave-date-fields" style="display: none;">
                    <label for="leave_duration">مدة الإجازة (بالأيام):</label>
                    <input type="text" id="leave_duration" name="leave_duration" readonly placeholder="سيتم الحساب تلقائياً">
                    <span id="date_validation_message" style="color: red; font-size: 0.9em;"></span>
                    <p id="company_paid_days" class="message info" style="display: none;"></p>
                    <p id="employee_paid_days" class="message warning" style="display: none;"></p>
                </div>
                
                <div class="form-group" id="annualLeaveDetails" style="display: none;">
                    <label>تفاصيل الإجازة السنوية:</label>
                    <p id="leaveBalanceDisplay" class="message"></p>
                    <p id="eligibilityStatusMessage" class="message"></p>
                    <input type="hidden" id="phpAnnualLeaveEligibilityStatus" value="<?php echo $annual_leave_eligibility_status ? 'true' : 'false'; ?>">
                    <input type="hidden" id="phpRemainingTimeToEligibilityMessage" value="<?php echo htmlspecialchars($remaining_time_to_eligibility_message); ?>">
                    <input type="hidden" id="phpLeaveBalanceDisplay" value="<?php echo htmlspecialchars($leave_balance_display); ?>">
                    <input type="hidden" id="phpEligibilityMessageClass" value="<?php echo htmlspecialchars($eligibility_message_class); ?>">
                </div>

                <div class="form-group">
                    <label for="details">التفاصيل (الرجاء الشرح بوضوح):</label>
                    <textarea id="details" name="details" rows="6" placeholder="مثال: أود طلب إجازة سنوية لمدة 10 أيام تبدأ من 15/07/2025." required></textarea>
                </div>

                <div class="form-group">
                    <label for="issue_date">تاريخ الطلب (اختياري - سيتم تعيين التاريخ الحالي تلقائياً إذا لم تحدده):</label>
                    <input type="date" id="issue_date" name="issue_date">
                </div>

                <div class="form-group">
                    <input type="submit" value="إرسال الطلب">
                </div>
            </form>
        
        </main>

    <footer>
        <p class="footer-datetime">الوقت الحالي على الخادم: <?php date_default_timezone_set('Asia/Riyadh'); echo date('Y-m-d H:i:s'); ?></p>
        <p>&copy; 2025 نظام إدارة الموظفين. جميع الحقوق محفوظة.</p>
    </footer>

    <button id="themeToggle" class="btn-theme-toggle" title="تبديل الوضع الفاتح/الداكن">
        <i class="fas fa-moon"></i>
        <i class="fas fa-sun"></i>
    </button>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Theme Toggle Logic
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
                applyTheme('light'); // Default to light mode
            }

            themeToggleBtn.addEventListener('click', function() {
                if (body.classList.contains('dark-mode')) {
                    applyTheme('light');
                } else {
                    applyTheme('dark');
                }
            });

            // --- Dynamic Form Logic ---
            const formTypeSelect = document.getElementById('form_type');
            
            // Leave Request Elements
            const leaveTypeGroup = document.getElementById('leaveTypeGroup');
            const leaveTypeSelect = document.getElementById('leave_type');
            const annualLeaveDetails = document.getElementById('annualLeaveDetails');
            const leaveBalanceDisplay = document.getElementById('leaveBalanceDisplay');
            const eligibilityStatusMessage = document.getElementById('eligibilityStatusMessage');
            const leaveDateFields = document.querySelectorAll('.leave-date-fields');
            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');
            const leaveDurationInput = document.getElementById('leave_duration');
            const dateValidationMessage = document.getElementById('date_validation_message');
            const companyPaidDaysMessage = document.getElementById('company_paid_days');
            const employeePaidDaysMessage = document.getElementById('employee_paid_days');

            // Loan Request Elements
            const loanAmountGroup = document.getElementById('loanAmountGroup');
            const loanAmountInput = document.getElementById('loan_amount');
            const loanDateGroup = document.getElementById('loanDateGroup');
            const loanDateInput = document.getElementById('loan_request_date');

            // Asset Receipt Elements
            const recipientNameGroup = document.getElementById('recipientNameGroup');
            const recipientNameInput = document.getElementById('recipient_name');
            const delivererNameGroup = document.getElementById('delivererNameGroup');
            const delivererNameInput = document.getElementById('deliverer_name');
            const deliveryDateGroup = document.getElementById('deliveryDateGroup');
            const deliveryDateInput = document.getElementById('delivery_date');
            const assetDetailsGroup = document.getElementById('assetDetailsGroup');
            const assetDetailsTextarea = document.getElementById('asset_details');

            // Account Settlement Elements
            const resignationDateGroup = document.getElementById('resignationDateGroup');
            const resignationDateInput = document.getElementById('resignation_date');
            const settlementAmountGroup = document.getElementById('settlementAmountGroup');
            const settlementAmountInput = document.getElementById('settlement_amount');
            const resignationReasonGroup = document.getElementById('resignationReasonGroup');
            const resignationReasonTextarea = document.getElementById('resignation_reason');


            // Hidden PHP calculated values
            const phpAnnualLeaveEligibilityStatus = document.getElementById('phpAnnualLeaveEligibilityStatus').value === 'true';
            const phpRemainingTimeToEligibilityMessage = document.getElementById('phpRemainingTimeToEligibilityMessage').value;
            const phpLeaveBalanceDisplay = document.getElementById('phpLeaveBalanceDisplay').value;
            const phpEligibilityMessageClass = document.getElementById('phpEligibilityMessageClass').value;

            // Function to update annual leave display (from PHP data)
            function updateAnnualLeaveDisplay() {
                if (leaveTypeSelect.value === 'سنوية') {
                    annualLeaveDetails.style.display = 'block';
                    
                    leaveBalanceDisplay.textContent = 'رصيد الإجازة: ' + phpLeaveBalanceDisplay;
                    leaveBalanceDisplay.className = 'message ' + phpEligibilityMessageClass; // Apply appropriate class

                    eligibilityStatusMessage.textContent = phpRemainingTimeToEligibilityMessage;
                    eligibilityStatusMessage.className = 'message ' + phpEligibilityMessageClass; // Apply appropriate class

                } else {
                    annualLeaveDetails.style.display = 'none';
                    // Clear messages when not "سنوية"
                    leaveBalanceDisplay.textContent = '';
                    eligibilityStatusMessage.textContent = '';
                }
            }

            // Function to toggle visibility of fields based on form type
            function toggleFormFieldsVisibility() {
                const selectedFormType = formTypeSelect.value;

                // Hide all specific fields first
                leaveTypeGroup.style.display = 'none';
                leaveDateFields.forEach(field => field.style.display = 'none');
                annualLeaveDetails.style.display = 'none';
                companyPaidDaysMessage.style.display = 'none';
                employeePaidDaysMessage.style.display = 'none';
                loanAmountGroup.style.display = 'none';
                loanDateGroup.style.display = 'none';
                recipientNameGroup.style.display = 'none';
                delivererNameGroup.style.display = 'none';
                deliveryDateGroup.style.display = 'none';
                assetDetailsGroup.style.display = 'none';
                resignationDateGroup.style.display = 'none';
                settlementAmountGroup.style.display = 'none';
                resignationReasonGroup.style.display = 'none';


                // Reset required attributes and values for all specific fields
                startDateInput.removeAttribute('required');
                endDateInput.removeAttribute('required');
                loanAmountInput.removeAttribute('required');
                loanDateInput.removeAttribute('required');
                recipientNameInput.removeAttribute('required');
                delivererNameInput.removeAttribute('required');
                deliveryDateInput.removeAttribute('required');
                assetDetailsTextarea.removeAttribute('required');
                resignationDateInput.removeAttribute('required');
                settlementAmountInput.removeAttribute('required');
                resignationReasonTextarea.removeAttribute('required');


                startDateInput.value = '';
                endDateInput.value = '';
                leaveDurationInput.value = '';
                dateValidationMessage.textContent = '';
                leaveTypeSelect.value = '';
                loanAmountInput.value = '';
                loanDateInput.value = '';
                recipientNameInput.value = '';
                delivererNameInput.value = '';
                deliveryDateInput.value = '';
                assetDetailsTextarea.value = '';
                resignationDateInput.value = '';
                settlementAmountInput.value = '';
                resignationReasonTextarea.value = '';


                if (selectedFormType === 'طلب إجازة') {
                    leaveTypeGroup.style.display = 'block'; // Show leave type dropdown
                    leaveDateFields.forEach(field => field.style.display = 'block'); // Show date fields
                    startDateInput.setAttribute('required', 'true');
                    endDateInput.setAttribute('required', 'true');
                    updateAnnualLeaveDisplay(); // Show annual leave details if "سنوية" is default/selected
                    calculateLeaveDuration(); // Calculate duration on initial load if dates exist
                } else if (selectedFormType === 'طلب سلفة') {
                    loanAmountGroup.style.display = 'block';
                    loanDateGroup.style.display = 'block';
                    loanAmountInput.setAttribute('required', 'true');
                    loanDateInput.setAttribute('required', 'true');
                } else if (selectedFormType === 'طلب استلام عهدة') {
                    recipientNameGroup.style.display = 'block';
                    delivererNameGroup.style.display = 'block';
                    deliveryDateGroup.style.display = 'block';
                    assetDetailsGroup.style.display = 'block';
                    recipientNameInput.setAttribute('required', 'true');
                    delivererNameInput.setAttribute('required', 'true');
                    deliveryDateInput.setAttribute('required', 'true');
                    assetDetailsTextarea.setAttribute('required', 'true');
                } else if (selectedFormType === 'طلب ترصيد حساب') {
                    resignationDateGroup.style.display = 'block';
                    settlementAmountGroup.style.display = 'block';
                    resignationReasonGroup.style.display = 'block';
                    resignationDateInput.setAttribute('required', 'true');
                    settlementAmountInput.setAttribute('required', 'true');
                    resignationReasonTextarea.setAttribute('required', 'true');
                }
            }

            // Function to calculate leave duration and company/employee paid days
            function calculateLeaveDuration() {
                const startDate = new Date(startDateInput.value);
                const endDate = new Date(endDateInput.value);
                
                companyPaidDaysMessage.style.display = 'none'; // Hide messages initially
                employeePaidDaysMessage.style.display = 'none';
                companyPaidDaysMessage.textContent = '';
                employeePaidDaysMessage.textContent = '';


                if (startDateInput.value && endDateInput.value) {
                    if (endDate < startDate) {
                        dateValidationMessage.textContent = 'تاريخ نهاية الإجازة يجب أن يكون بعد تاريخ البداية.';
                        leaveDurationInput.value = '';
                        return; // Stop further calculation if dates are invalid
                    } else {
                        dateValidationMessage.textContent = '';
                        // Calculate days difference, including both start and end day
                        const timeDiff = endDate.getTime() - startDate.getTime();
                        const totalDays = Math.round(timeDiff / (1000 * 3600 * 24)) + 1; 
                        leaveDurationInput.value = totalDays + ' يوم';

                        // --- Logic for company vs. employee paid days ---
                        if (leaveTypeSelect.value === 'سنوية') {
                            let companyResponsibleDays = 0;
                            let employeeResponsibleDays = 0;
                            let annualLeaveEntitlement = 0; // Default entitlement based on category

                            // Parse the numerical part from phpLeaveBalanceDisplay (e.g., "30 يوماً" -> 30)
                            const match = phpLeaveBalanceDisplay.match(/(\d+)\s*يوم/);
                            if (match && match[1]) {
                                annualLeaveEntitlement = parseInt(match[1]);
                            }

                            if (totalDays <= annualLeaveEntitlement) {
                                companyResponsibleDays = totalDays;
                                employeeResponsibleDays = 0;
                            } else {
                                companyResponsibleDays = annualLeaveEntitlement;
                                employeeResponsibleDays = totalDays - annualLeaveEntitlement;
                            }

                            companyPaidDaysMessage.textContent = `الشركة تتحمل: ${companyResponsibleDays} يوم`;
                            companyPaidDaysMessage.style.display = 'block';
                            if (employeeResponsibleDays > 0) {
                                employeePaidDaysMessage.textContent = `الموظف يتحمل: ${employeeResponsibleDays} يوم`;
                                employeePaidDaysMessage.style.display = 'block';
                            }
                        }
                    }
                } else {
                    leaveDurationInput.value = '';
                    dateValidationMessage.textContent = '';
                }
            }

            // Event Listeners
            formTypeSelect.addEventListener('change', toggleFormFieldsVisibility);
            leaveTypeSelect.addEventListener('change', function() {
                updateAnnualLeaveDisplay(); // Update annual leave display first
                calculateLeaveDuration();    // Then recalculate duration and paid days
            });
            startDateInput.addEventListener('change', calculateLeaveDuration);
            endDateInput.addEventListener('change', calculateLeaveDuration);

            // Initial calls to set correct state based on PHP values (if iqama is already confirmed)
            // This ensures the form displays correctly on page load if the user is already confirmed
            toggleFormFieldsVisibility(); // Initial call to set correct visibility
        });
    </script>
</body>
</html>