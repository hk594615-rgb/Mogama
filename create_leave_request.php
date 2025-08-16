<?php
// ملف dbconnect.php يجب أن يكون موجودًا في نفس المجلد أو مسار صحيح
require_once 'dbconnect.php'; 

// تهيئة المتغيرات
$employees = []; 

// جلب جميع أسماء الموظفين من قاعدة البيانات
$sql_employees = "SELECT id, full_name AS name, labor_category AS category, last_vacation_date AS last_leave_date, iqama_expiry_date, work_permit_expiry_date FROM employees ORDER BY full_name ASC";
$result_employees = $conn->query($sql_employees);

if ($result_employees && $result_employees->num_rows > 0) {
    while ($row = $result_employees->fetch_assoc()) {
        $employees[] = $row;
    }
}

// إغلاق الاتصال بعد جلب البيانات
$conn->close();

// تحويل بيانات الموظفين إلى JSON لاستخدامها في JavaScript
$employees_json = json_encode($employees);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء طلب إجازة جديد</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <style>
        /* أنماط CSS العامة للمشروع */
        body {
            font-family: 'Inter', sans-serif, 'Segoe UI', Tahoma, Geneva, Verdana;
            margin: 0;
            padding: 20px;
            background-color: #f0f2f5;
            color: #333;
            direction: rtl;
            text-align: right;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            align-items: center;
            min-height: 100vh;
            transition: background-color 0.4s ease, color 0.4s ease;
        }

        .container {
            max-width: 700px;
            margin: 20px auto;
            background-color: #ffffff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
            width: 100%;
        }

        h1 {
            font-size: 2.5em;
            color: #2c3e50;
            margin-bottom: 30px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.05);
        }

        /* أنماط الاستمارة */
        .form-group {
            margin-bottom: 25px;
            text-align: right;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: #555;
            font-size: 1.1em;
        }

        .form-control,
        select.form-control,
        input[type="date"].form-control {
            width: calc(100% - 22px);
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 1em;
            color: #333;
            background-color: #f9f9f9;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.05);
            transition: border-color 0.3s ease, box-shadow 0.3s ease, background-color 0.3s ease;
        }

        .form-control:focus,
        select.form-control:focus,
        input[type="date"].form-control:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25);
            outline: none;
            background-color: #fff;
        }

        /* حقول العرض فقط */
        .read-only-field {
            width: calc(100% - 22px);
            padding: 12px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            background-color: #f0f0f0;
            color: #555;
            font-size: 1em;
            pointer-events: none;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.02);
        }

        /* أنماط خاصة لنتيجة الاستحقاق */
        .eligibility-status {
            display: inline-block;
            font-weight: 700;
            padding: 8px 15px;
            border-radius: 6px;
            margin-right: 10px;
            font-size: 1.1em;
        }
        .eligibility-status.yes {
            background-color: #d4edda;
            color: #155724;
        }
        .eligibility-status.no {
            background-color: #f8d7da;
            color: #721c24;
        }

        .eligibility-note {
            display: inline-block;
            font-size: 0.95em;
            color: #888;
            margin-top: 5px;
            line-height: 1.5;
        }
        .eligibility-note span {
            font-weight: 600;
            color: #555;
        }

        /* أنماط خاصة لحالة الإقامة ورخصة العمل */
        .iqama-status, .work-permit-status {
            display: inline-block;
            font-weight: 700;
            padding: 8px 15px;
            border-radius: 6px;
            margin-right: 10px;
            font-size: 1.1em;
        }
        .iqama-status.valid, .work-permit-status.valid {
            background-color: #d4edda;
            color: #155724;
        }
        .iqama-status.expired, .work-permit-status.expired {
            background-color: #f8d7da;
            color: #721c24;
        }
        .iqama-status.unknown, .work-permit-status.unknown {
            background-color: #fff3cd;
            color: #856404;
        }

        .iqama-note, .work-permit-note {
            display: inline-block;
            font-size: 0.95em;
            color: #888;
            margin-top: 5px;
            line-height: 1.5;
        }
        .iqama-note span, .work-permit-note span {
            font-weight: 600;
            color: #555;
        }

        /* أنماط Checkbox Group */
        .checkbox-group {
            margin-top: 25px;
            margin-bottom: 25px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 20px;
            background-color: #fcfcfc;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .checkbox-group label {
            display: flex;
            align-items: center;
            font-weight: 500;
            color: #444;
            margin-bottom: 15px;
            cursor: pointer;
            font-size: 1.05em;
        }

        .checkbox-group input[type="checkbox"] {
            margin-left: 10px;
            transform: scale(1.3);
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
            width: 22px;
            height: 22px;
            border: 2px solid #007bff;
            border-radius: 4px;
            outline: none;
            cursor: pointer;
            transition: background-color 0.2s, border-color 0.2s, transform 0.2s;
            position: relative;
        }

        .checkbox-group input[type="checkbox"]:checked {
            background-color: #007bff;
            border-color: #007bff;
        }

        .checkbox-group input[type="checkbox"]:checked::after {
            content: '\2713';
            font-size: 16px;
            color: white;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        .checkbox-group input[type="checkbox"]:focus {
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.3);
        }

        /* أزرار الإرسال */
        .button-group {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-top: 20px;
        }

        .submit-button, .accept-button, .save-button {
            flex: 1;
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.2em;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            opacity: 0.6;
            pointer-events: none;
        }

        .submit-button {
            background-color: #28a745; /* أخضر للإرسال */
        }
        .submit-button:hover {
            background-color: #218838;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(40, 167, 69, 0.3);
        }

        .accept-button {
            background-color: #007bff; /* أزرق للقبول */
        }
        .accept-button:hover {
            background-color: #0056b3;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0, 123, 255, 0.3);
        }

        .save-button {
            background-color: #ffc107; /* أصفر للحفظ كمسودة */
            color: #333; /* لون نص مختلف لزر الحفظ */
        }
        .save-button:hover {
            background-color: #e0a800;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(255, 193, 7, 0.3);
        }

        .submit-button:enabled, .accept-button:enabled, .save-button:enabled {
            opacity: 1;
            pointer-events: auto;
        }

        /* زر العودة للوحة التحكم */
        .btn-dashboard {
            background-color: #6c757d;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.1em;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            margin-top: 30px;
        }

        .btn-dashboard:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(108, 117, 125, 0.3);
        }

        .btn-dashboard .fas {
            font-size: 1.2em;
        }

        /* زر تبديل الوضع (Dark Mode Toggle Button) */
        .btn-theme-toggle {
            background-color: #6c757d;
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

        /* أنماط الوضع الداكن (Dark Mode) */
        body.dark-mode {
            background-color: #2c2c2c;
            color: #f0f0f0;
        }

        body.dark-mode .container {
            background-color: #3a3a3a;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
        }

        body.dark-mode h1 {
            color: #ecf0f1;
        }

        body.dark-mode .form-group label {
            color: #ccc;
        }

        body.dark-mode .form-control,
        body.dark-mode select.form-control,
        body.dark-mode input[type="date"].form-control {
            background-color: #4a4a4a;
            border-color: #666;
            color: #eee;
        }
        body.dark-mode .form-control:focus,
        body.dark-mode select.form-control:focus,
        body.dark-mode input[type="date"].form-control:focus {
            border-color: #82caff;
            box-shadow: 0 0 0 3px rgba(130, 202, 255, 0.25);
            background-color: #5a5a5a;
        }

        body.dark-mode .read-only-field {
            background-color: #4a4a4a;
            border-color: #666;
            color: #aaa;
        }

        body.dark-mode .eligibility-status.yes {
            background-color: #366c3f;
            color: #d4edda;
        }
        body.dark-mode .eligibility-status.no {
            background-color: #9b2e35;
            color: #f8d7da;
        }

        body.dark-mode .eligibility-note {
            color: #aaa;
        }
        body.dark-mode .eligibility-note span {
            color: #ccc;
        }

        body.dark-mode .iqama-status.valid, body.dark-mode .work-permit-status.valid {
            background-color: #366c3f;
            color: #d4edda;
        }
        body.dark-mode .iqama-status.expired, body.dark-mode .work-permit-status.expired {
            background-color: #9b2e35;
            color: #f8d7da;
        }
        body.dark-mode .iqama-status.unknown, body.dark-mode .work-permit-status.unknown {
            background-color: #856404;
            color: #fff3cd;
        }
        body.dark-mode .iqama-note, body.dark-mode .work-permit-note {
            color: #aaa;
        }
        body.dark-mode .iqama-note span, body.dark-mode .work-permit-note span {
            color: #ccc;
        }

        body.dark-mode .checkbox-group {
            background-color: #4a4a4a;
            border-color: #666;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }

        body.dark-mode .checkbox-group label {
            color: #eee;
        }

        body.dark-mode .checkbox-group input[type="checkbox"] {
            border-color: #82caff;
        }

        body.dark-mode .checkbox-group input[type="checkbox"]:checked {
            background-color: #82caff;
            border-color: #82caff;
        }

        body.dark-mode .submit-button {
            background-color: #1e8449;
            box-shadow: 0 6px 15px rgba(30, 132, 73, 0.3);
        }
        body.dark-mode .submit-button:hover {
            background-color: #196f3d;
        }

        body.dark-mode .accept-button {
            background-color: #1f6cc9;
        }
        body.dark-mode .accept-button:hover {
            background-color: #1a5ca6;
        }

        body.dark-mode .save-button {
            background-color: #d89f00;
            color: #f0f0f0;
            box-shadow: 0 6px 15px rgba(216, 159, 0, 0.3);
        }
        body.dark-mode .save-button:hover {
            background-color: #af8100;
        }

        body.dark-mode .btn-dashboard {
            background-color: #4a4a4a;
            box-shadow: 0 6px 15px rgba(74, 74, 74, 0.3);
        }
        body.dark-mode .btn-dashboard:hover {
            background-color: #3a3a3a;
        }

        body.dark-mode .btn-theme-toggle {
            background-color: #f0ad4e;
        }
        body.dark-mode .btn-theme-toggle:hover {
            background-color: #eea236;
        }
        body.dark-mode .btn-theme-toggle .fa-moon { display: none; }
        body.dark-mode .btn-theme-toggle .fa-sun { display: inline-block; }

        /* أنماط متجاوبة (Responsive) */
        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            .container {
                padding: 25px;
            }
            h1 {
                font-size: 2em;
                margin-bottom: 25px;
            }
            .form-group {
                margin-bottom: 20px;
            }
            .form-group label {
                font-size: 1em;
            }
            .form-control, .read-only-field {
                padding: 10px;
            }
            .eligibility-status, .iqama-status, .work-permit-status {
                font-size: 1em;
                padding: 6px 12px;
            }
            .eligibility-note, .iqama-note, .work-permit-note {
                font-size: 0.85em;
            }
            .submit-button, .accept-button, .save-button {
                padding: 12px 25px;
                font-size: 1.1em;
            }
            .btn-dashboard {
                font-size: 1em;
                padding: 10px 20px;
            }
            .btn-theme-toggle {
                width: 40px;
                height: 40px;
                font-size: 1.2em;
                bottom: 15px;
                left: 15px;
            }
            .button-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <h1><i class="fas fa-plus-circle"></i> إنشاء طلب إجازة جديد</h1>

    <div class="container">
        <form id="leaveRequestForm" action="process_leave_request.php" method="POST">
            
            <div class="form-group">
                <label for="employeeName">اسم الموظف:</label>
                <select id="employeeName" name="employee_id" class="form-control" required>
                    <option value="">اختر الموظف</option>
                    <?php foreach ($employees as $employee): ?>
                        <option value="<?php echo $employee['id']; ?>"
                                data-category="<?php echo htmlspecialchars($employee['category']); ?>"
                                data-last-leave="<?php echo htmlspecialchars($employee['last_leave_date']); ?>"
                                data-iqama-expiry="<?php echo htmlspecialchars($employee['iqama_expiry_date']); ?>"
                                data-work-permit-expiry="<?php echo htmlspecialchars($employee['work_permit_expiry_date']); ?>">
                            <?php echo htmlspecialchars($employee['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="employeeCategory">الفئة:</label>
                <input type="text" id="employeeCategory" class="read-only-field" readonly>
            </div>

            <div class="form-group">
                <label for="lastLeaveDate">تاريخ آخر إجازة:</label>
                <input type="text" id="lastLeaveDate" class="read-only-field" readonly>
            </div>

            <div class="form-group">
                <label>الاستحقاق:</label>
                <span id="eligibilityStatus" class="eligibility-status"></span>
                <span id="eligibilityNote" class="eligibility-note" style="display: none;"></span>
            </div>

            <div class="form-group">
                <label>حالة الإقامة:</label>
                <span id="iqamaStatus" class="iqama-status"></span>
                <span id="iqamaNote" class="iqama-note" style="display: none;"></span>
            </div>

            <div class="form-group">
                <label>حالة رخصة العمل:</label>
                <span id="workPermitStatus" class="work-permit-status"></span>
                <span id="workPermitNote" class="work-permit-note" style="display: none;"></span>
            </div>

            <div class="form-group">
                <label for="leaveType">نوع الإجازة:</label>
                <select id="leaveType" name="leave_type" class="form-control" required>
                    <option value="">اختر نوع الإجازة</option>
                    <option value="annual">إجازة سنوية</option>
                    <option value="sick">إجازة مرضية</option>
                    <option value="emergency">إجازة طارئة</option>
                </select>
            </div>

            <div class="form-group">
                <label for="startDate">تاريخ البدء:</label>
                <input type="text" id="startDate" name="start_date" class="form-control flatpickr-input" required>
            </div>

            <div class="form-group">
                <label for="endDate">تاريخ الانتهاء:</label>
                <input type="text" id="endDate" name="end_date" class="form-control flatpickr-input" required>
            </div>

            <div class="form-group">
                <label for="leaveDuration">مدة الإجازة (أيام وشهور):</label>
                <input type="text" id="leaveDuration" class="read-only-field" readonly>
            </div>

            <div class="checkbox-group">
                <label>
                    <input type="checkbox" name="approval_gm" value="1">
                    قبول المدير العام
                </label>
                <label>
                    <input type="checkbox" name="approval_hr" value="1">
                    قبول مدير شؤون الموظفين
                </label>
                <label>
                    <input type="checkbox" name="approval_finance" value="1">
                    قبول المدير المالي
                </label>
                <label>
                    <input type="checkbox" name="approval_project" value="1">
                    قبول مدير المشروع
                </label>
            </div>

            <input type="hidden" name="request_status" id="requestStatus" value="pending"> 

            <div class="button-group">
                <button type="submit" class="save-button" id="saveButton">حفظ طلب الإجازة كمسودة</button>
              
                </div>
        </form>
    </div>

    <a href="leave_holders.php" class="btn-dashboard">
        <i class="fas fa-arrow-right"></i> العودة لإدارة الإجازات
    </a>

    <button id="themeToggle" class="btn-theme-toggle" title="تبديل الوضع الفاتح/الداكن">
        <i class="fas fa-moon"></i> 
        <i class="fas fa-sun"></i>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/ar.js"></script> 
    <script>
        // بيانات الموظفين من PHP
        const employeesData = <?php echo $employees_json; ?>;

        document.addEventListener('DOMContentLoaded', function() {
            const employeeNameSelect = document.getElementById('employeeName');
            const employeeCategoryInput = document.getElementById('employeeCategory');
            const lastLeaveDateInput = document.getElementById('lastLeaveDate');
            const eligibilityStatusSpan = document.getElementById('eligibilityStatus');
            const eligibilityNoteSpan = document.getElementById('eligibilityNote');
            const iqamaStatusSpan = document.getElementById('iqamaStatus');
            const iqamaNoteSpan = document.getElementById('iqamaNote');
            const workPermitStatusSpan = document.getElementById('workPermitStatus');
            const workPermitNoteSpan = document.getElementById('workPermitNote');
            
            // عناصر حاسبة مدة الإجازة
            const startDateInput = document.getElementById('startDate');
            const endDateInput = document.getElementById('endDate');
            const leaveDurationInput = document.getElementById('leaveDuration');
            const leaveTypeSelect = document.getElementById('leaveType'); // تم إضافة هذا المتغير

            // أزرار الإرسال
            const leaveRequestForm = document.getElementById('leaveRequestForm');
            const submitButton = document.getElementById('submitButton');
            const saveButton = document.getElementById('saveButton'); 
            const requestStatusInput = document.getElementById('requestStatus'); 

            // تهيئة Flatpickr لحقول التاريخ
            const fpStartDate = flatpickr("#startDate", {
                locale: "ar", // تعيين اللغة العربية
                dateFormat: "Y-m-d", // تنسيق التاريخ
                onChange: function(selectedDates, dateStr, instance) {
                    updateLeaveDuration(); 
                    checkFormValidity(); 
                }
            });
            const fpEndDate = flatpickr("#endDate", {
                locale: "ar",
                dateFormat: "Y-m-d",
                onChange: function(selectedDates, dateStr, instance) {
                    updateLeaveDuration();
                    checkFormValidity();
                }
            });

            // دالة لحساب الفرق بين تاريخين بالسنوات، الشهور، والأيام
            function getDateDifference(date1, date2) {
                const d1 = new Date(date1);
                const d2 = new Date(date2);

                let years = d2.getFullYear() - d1.getFullYear();
                let months = d2.getMonth() - d1.getMonth();
                let days = d2.getDate() - d1.getDate();

                if (days < 0) {
                    months--;
                    // Get the number of days in the previous month relative to d2
                    const prevMonthLastDay = new Date(d2.getFullYear(), d2.getMonth(), 0).getDate();
                    days += prevMonthLastDay;
                }
                if (months < 0) {
                    years--;
                    months += 12;
                }
                return { years, months, days };
            }

            // دالة لحساب الفرق بين تاريخين بالأيام والشهور فقط
            function calculateDurationInDaysAndMonths(startDateStr, endDateStr) {
                if (!startDateStr || !endDateStr) {
                    return '';
                }

                const startDate = new Date(startDateStr);
                const endDate = new Date(endDateStr);

                if (startDate > endDate) {
                    return 'تاريخ انتهاء غير صحيح';
                }

                const oneDay = 1000 * 60 * 60 * 24;
                // +1 to include the end date itself
                let totalDays = Math.round(Math.abs(endDate.getTime() - startDate.getTime()) / oneDay) + 1; 
                
                let months = 0;
                let days = 0;

                // Calculate full months
                let tempStartDate = new Date(startDate);
                let tempEndDate = new Date(endDate);
                
                // Adjust tempEndDate to count full months up to but not exceeding the original endDate
                if (tempStartDate.getDate() > tempEndDate.getDate()) {
                    tempEndDate.setDate(tempEndDate.getDate() + 30); // Approximate for month calculation
                }

                months = (tempEndDate.getFullYear() - tempStartDate.getFullYear()) * 12;
                months -= tempStartDate.getMonth();
                months += tempEndDate.getMonth();
                
                // Adjust for cases where starting day is after ending day in a month
                if (startDate.getDate() > endDate.getDate()) {
                    months--; 
                }
                
                if (months < 0) months = 0; // Ensure months don't go negative

                // Calculate remaining days after full months
                let daysAfterMonths = new Date(startDate);
                daysAfterMonths.setMonth(daysAfterMonths.getMonth() + months);

                // If daysAfterMonths is greater than endDate, reduce months by 1
                if (daysAfterMonths > endDate) {
                    months--;
                    daysAfterMonths = new Date(startDate);
                    daysAfterMonths.setMonth(daysAfterMonths.getMonth() + months);
                }

                days = Math.round(Math.abs(endDate.getTime() - daysAfterMonths.getTime()) / oneDay);
                
                // If start and end date are the same, it's 1 day.
                if (totalDays === 1 && months === 0 && days === 0) {
                    days = 1;
                }

                let result = '';
                if (months > 0) {
                    result += `${months} شهر`;
                }
                if (days > 0) {
                    if (result !== '') {
                        result += ' و ';
                    }
                    result += `${days} يوم`;
                }
                if (result === '') {
                    result = '0 يوم'; 
                }

                return result;
            }


            // دالة لتحديث قيمة حاسبة مدة الإجازة
            function updateLeaveDuration() {
                const startDateStr = startDateInput.value;
                const endDateStr = endDateInput.value;
                leaveDurationInput.value = calculateDurationInDaysAndMonths(startDateStr, endDateStr);
            }

            // دالة لتحديث جميع حقول المعلومات بناءً على الموظف المختار
            function updateEmployeeInfo() {
                const selectedEmployeeId = employeeNameSelect.value;
                
                // إعادة تعيين الحقول عند عدم اختيار موظف
                if (!selectedEmployeeId) {
                    employeeCategoryInput.value = '';
                    lastLeaveDateInput.value = '';
                    
                    eligibilityStatusSpan.textContent = '';
                    eligibilityStatusSpan.className = 'eligibility-status'; 
                    eligibilityNoteSpan.style.display = 'none'; 

                    iqamaStatusSpan.textContent = '';
                    iqamaStatusSpan.className = 'iqama-status';
                    iqamaNoteSpan.style.display = 'none';     

                    workPermitStatusSpan.textContent = '';
                    workPermitStatusSpan.className = 'work-permit-status';
                    workPermitNoteSpan.style.display = 'none';     
                    
                    startDateInput.value = ''; // مسح تواريخ الإجازة
                    endDateInput.value = '';   // مسح تواريخ الإجازة
                    leaveDurationInput.value = ''; // مسح مدة الإجازة
                    leaveTypeSelect.value = ''; // مسح نوع الإجازة

                    checkFormValidity();
                    return;
                }

                const selectedEmployee = employeesData.find(emp => emp.id == selectedEmployeeId);

                if (selectedEmployee) {
                    employeeCategoryInput.value = selectedEmployee.category;
                    
                    const lastLeaveDate = selectedEmployee.last_leave_date;
                    if (lastLeaveDate && lastLeaveDate !== '0000-00-00') {
                        const dateObj = new Date(lastLeaveDate);
                        lastLeaveDateInput.value = dateObj.toLocaleDateString('ar-EG', { year: 'numeric', month: 'long', day: 'numeric' });
                    } else {
                        lastLeaveDateInput.value = 'لا توجد إجازة سابقة';
                    }
                    
                    checkEligibility(selectedEmployee.category, lastLeaveDate);
                    checkIqamaStatus(selectedEmployee.iqama_expiry_date);
                    checkWorkPermitStatus(selectedEmployee.work_permit_expiry_date);
                    checkFormValidity(); // إعادة التحقق من صلاحية النموذج
                }
            }

            // دالة حساب الاستحقاق
            function checkEligibility(category, lastLeaveDateString) {
                let isEligible = false;
                let remainingDuration = { years: 0, months: 0, days: 0 };

                if (!lastLeaveDateString || lastLeaveDateString === '0000-00-00') {
                    isEligible = true; 
                } else {
                    const lastLeaveDate = new Date(lastLeaveDateString);
                    const now = new Date();
                    now.setHours(0,0,0,0); // لضمان المقارنة على أساس اليوم فقط
                    let requiredYears = 0;

                    if (category === 'أ') {
                        requiredYears = 1;
                    } else if (category === 'ب') {
                        requiredYears = 2;
                    }

                    const eligibilityDate = new Date(lastLeaveDate);
                    eligibilityDate.setFullYear(lastLeaveDate.getFullYear() + requiredYears);
                    eligibilityDate.setHours(0,0,0,0); // لضمان المقارنة على أساس اليوم فقط

                    if (now >= eligibilityDate) {
                        isEligible = true;
                    } else {
                        // حساب المدة المتبقية حتى الاستحقاق
                        remainingDuration = getDateDifference(now, eligibilityDate);
                    }
                }

                if (isEligible) {
                    eligibilityStatusSpan.textContent = 'نعم';
                    eligibilityStatusSpan.className = 'eligibility-status yes';
                    eligibilityNoteSpan.style.display = 'none';
                } else {
                    eligibilityStatusSpan.textContent = 'لا';
                    eligibilityStatusSpan.className = 'eligibility-status no';
                    eligibilityNoteSpan.innerHTML = `باقي على الاستحقاق: <span>${remainingDuration.years} سنة، ${remainingDuration.months} شهر، ${remainingDuration.days} يوم</span>`;
                    eligibilityNoteSpan.style.display = 'inline-block';
                }
            }

            // دالة حساب حالة الإقامة
            function checkIqamaStatus(iqamaExpiryDateString) {
                const now = new Date();
                now.setHours(0, 0, 0, 0); 
                
                iqamaNoteSpan.style.display = 'none'; 

                if (!iqamaExpiryDateString || iqamaExpiryDateString === '0000-00-00') {
                    iqamaStatusSpan.textContent = 'غير معروف';
                    iqamaStatusSpan.className = 'iqama-status unknown';
                } else {
                    const expiryDate = new Date(iqamaExpiryDateString);
                    expiryDate.setHours(0, 0, 0, 0); 

                    if (now <= expiryDate) {
                        iqamaStatusSpan.textContent = 'سارية';
                        iqamaStatusSpan.className = 'iqama-status valid';
                    } else {
                        iqamaStatusSpan.textContent = 'منتهية';
                        iqamaStatusSpan.className = 'iqama-status expired';
                        
                        const elapsedDuration = getDateDifference(expiryDate, now);
                        iqamaNoteSpan.innerHTML = `منتهية منذ: <span>${elapsedDuration.years} سنة، ${elapsedDuration.months} شهر، ${elapsedDuration.days} يوم</span>`;
                        iqamaNoteSpan.style.display = 'inline-block';
                    }
                }
            }

            // دالة حساب حالة رخصة العمل
            function checkWorkPermitStatus(workPermitExpiryDateString) {
                const now = new Date();
                now.setHours(0, 0, 0, 0); 
                
                workPermitNoteSpan.style.display = 'none'; 

                if (!workPermitExpiryDateString || workPermitExpiryDateString === '0000-00-00') {
                    workPermitStatusSpan.textContent = 'غير معروف';
                    workPermitStatusSpan.className = 'work-permit-status unknown';
                } else {
                    const expiryDate = new Date(workPermitExpiryDateString);
                    expiryDate.setHours(0, 0, 0, 0); 

                    if (now <= expiryDate) {
                        workPermitStatusSpan.textContent = 'سارية';
                        workPermitStatusSpan.className = 'work-permit-status valid';
                    } else {
                        workPermitStatusSpan.textContent = 'منتهية';
                        workPermitStatusSpan.className = 'work-permit-status expired';
                        
                        const elapsedDuration = getDateDifference(expiryDate, now);
                        workPermitNoteSpan.innerHTML = `منتهية منذ: <span>${elapsedDuration.years} سنة، ${elapsedDuration.months} شهر، ${elapsedDuration.days} يوم</span>`;
                        workPermitNoteSpan.style.display = 'inline-block';
                    }
                }
            }

            // دالة للتحقق من صلاحية جميع الحقول المطلوبة وتمكين/تعطيل زر الإرسال
            function checkFormValidity() {
                const isEmployeeSelected = employeeNameSelect.value !== '';
                const isLeaveTypeSelected = leaveTypeSelect.value !== ''; // تم استخدام leaveTypeSelect هنا
                const isStartDateSet = startDateInput.value !== '';
                const isEndDateSet = endDateInput.value !== '';

                const allRequiredFieldsFilled = isEmployeeSelected && isLeaveTypeSelected && isStartDateSet && isEndDateSet;

                // تمكين/تعطيل زر "إرسال الطلب" فقط
                if (allRequiredFieldsFilled) {
                    submitButton.disabled = false;
                    submitButton.style.opacity = 1;
                    submitButton.style.pointerEvents = 'auto';
                } else {
                    submitButton.disabled = true;
                    submitButton.style.opacity = 0.6;
                    submitButton.style.pointerEvents = 'none';
                }
                
                // زر "حفظ كمسودة" يجب أن يكون متاحاً دائماً (أو على الأقل بمجرد اختيار الموظف)
                if (isEmployeeSelected) {
                    saveButton.disabled = false;
                    saveButton.style.opacity = 1;
                    saveButton.style.pointerEvents = 'auto';
                } else {
                    saveButton.disabled = true;
                    saveButton.style.opacity = 0.6;
                    saveButton.style.pointerEvents = 'none';
                }
            }

            // المستمعات للأحداث
            employeeNameSelect.addEventListener('change', updateEmployeeInfo);
            leaveTypeSelect.addEventListener('change', checkFormValidity); // إضافة مستمع لتغير نوع الإجازة

            // معالجة الضغط على زر "إرسال الطلب"
            submitButton.addEventListener('click', function(event) {
                // تعيين حالة الطلب إلى 'pending' قبل الإرسال
                requestStatusInput.value = 'pending'; 
                // النموذج سيتم إرساله تلقائياً بما أن الزر من نوع submit
            });

            // معالجة الضغط على زر "حفظ كمسودة"
            saveButton.addEventListener('click', function(event) {
                // تعيين حالة الطلب إلى 'draft' قبل الإرسال
                requestStatusInput.value = 'draft';
                // النموذج سيتم إرساله تلقائياً بما أن الزر من نوع submit
            });


            // وظيفة للتحقق من الوضع الليلي عند تحميل الصفحة
            function checkDarkMode() {
                const isDarkMode = localStorage.getItem('darkMode') === 'true';
                if (isDarkMode) {
                    document.body.classList.add('dark-mode');
                }
            }

            // تبديل الوضع الليلي
            const themeToggleBtn = document.getElementById('themeToggle');
            themeToggleBtn.addEventListener('click', function() {
                document.body.classList.toggle('dark-mode');
                const isDarkMode = document.body.classList.contains('dark-mode');
                localStorage.setItem('darkMode', isDarkMode);
            });

            // تحديث المعلومات عند تحميل الصفحة لأول مرة إذا كان هناك موظف محدد مسبقاً
            // (في حال كان هناك قيمة افتراضية أو إعادة تحميل الصفحة بنفس القيمة)
            updateEmployeeInfo();
            updateLeaveDuration(); // تحديث مدة الإجازة عند التحميل الأولي
            checkDarkMode(); // تطبيق الوضع الليلي عند تحميل الصفحة
        });
    </script>
</body>
</html>