<?php
session_start(); // تأكد من بدء الجلسة إذا كنت تستخدمها

// ملف الاتصال بقاعدة البيانات
// تأكد من أن هذا الملف موجود في نفس المسار أو أن المسار إليه صحيح
// وتأكد أن $conn يتم تهيئته بشكل صحيح داخل dbconnect.php
include 'dbconnect.php';

// التحقق من أن $conn تم تعريفه بنجاح بواسطة dbconnect.php
// هذا سيمنع الخطأ "Undefined variable $conn"
if (!isset($conn) || $conn->connect_error) {
    die("خطأ حرج: لم يتم الاتصال بقاعدة البيانات. يرجى التحقق من ملف dbconnect.php");
}

$message = ''; // رسالة لعرضها للمستخدم (نجاح/خطأ)
$message_type = ''; // لتحديد نوع الرسالة (success/error)

// التحقق مما إذا كان النموذج قد تم إرساله
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // جمع البيانات من النموذج
    $full_name = trim($_POST['full_name']);
    $nationality = trim($_POST['nationality']);
    $phone_number = trim($_POST['phone_number']);
    $religion = trim($_POST['religion']);
    
    // تعديل معالجة الراتب للسماح بقيمة فارغة (NULL)
    $salary = !empty($_POST['salary']) ? (double)$_POST['salary'] : NULL; 

    $last_vacation_date = !empty($_POST['last_vacation_date']) ? $_POST['last_vacation_date'] : NULL;
    $iqama_number = !empty($_POST['iqama_number']) ? trim($_POST['iqama_number']) : NULL;
    $passport_number = !empty($_POST['passport_number']) ? trim($_POST['passport_number']) : NULL;
    $iqama_expiry_date = !empty($_POST['iqama_expiry_date']) ? $_POST['iqama_expiry_date'] : NULL;
    $passport_expiry_date = !empty($_POST['passport_expiry_date']) ? $_POST['passport_expiry_date'] : NULL;
    $work_permit_expiry_date = !empty($_POST['work_permit_expiry_date']) ? $_POST['work_permit_expiry_date'] : NULL;
    $labor_category = !empty($_POST['labor_category']) ? trim($_POST['labor_category']) : NULL;
    $presence_status = !empty($_POST['presence_status']) ? trim($_POST['presence_status']) : 'موجود على رأس العمل';
    $current_profession = !empty($_POST['current_profession']) ? trim($_POST['current_profession']) : NULL;
    $hire_date = !empty($_POST['hire_date']) ? $_POST['hire_date'] : NULL;
    $bank_account_number = !empty($_POST['bank_account_number']) ? trim($_POST['bank_account_number']) : NULL;
    // الحقول الجديدة
    $branch_affiliation = !empty($_POST['branch_affiliation']) ? trim($_POST['branch_affiliation']) : NULL;
    $presence_location = !empty($_POST['presence_location']) ? trim($_POST['presence_location']) : NULL;


    // *****************************************************************
    // ** معالجة رفع الصورة **
    $employee_photo_path = NULL; // قيمة افتراضية في حال عدم رفع صورة
    if (isset($_FILES['employee_photo']) && $_FILES['employee_photo']['error'] == UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/'; // المجلد الذي سيتم حفظ الصور فيه

        // التأكد من وجود المجلد، وإنشائه إذا لم يكن موجودًا
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true); // 0755 أذونات مناسبة للمجلد
        }

        $file_name = $_FILES['employee_photo']['name'];
        $file_tmp_name = $_FILES['employee_photo']['tmp_name'];
        $file_type = $_FILES['employee_photo']['type'];
        $file_size = $_FILES['employee_photo']['size'];

        // الحصول على امتداد الملف
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        // توليد اسم ملف فريد لمنع التداخل
        $new_file_name = uniqid('emp_photo_', true) . '.' . $file_ext;
        $target_file = $upload_dir . $new_file_name;

        // التحقق من نوع الملف (يمكنك إضافة المزيد من الأنواع إذا لزم الأمر)
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($file_ext, $allowed_types)) {
            // التحقق من حجم الملف (مثال: لا يزيد عن 5MB)
            if ($file_size < 5 * 1024 * 1024) {
                if (move_uploaded_file($file_tmp_name, $target_file)) {
                    $employee_photo_path = $target_file; // حفظ المسار النسبي في قاعدة البيانات
                } else {
                    $message = "خطأ في نقل ملف الصورة.";
                    $message_type = "error";
                }
            } else {
                $message = "حجم الصورة كبير جداً (الحد الأقصى 5MB).";
                $message_type = "error";
            }
        } else {
            $message = "نوع ملف الصورة غير مسموح به. (الأنواع المسموحة: JPG, JPEG, PNG, GIF)";
            $message_type = "error";
        }
    }
    // *****************************************************************

    // تم تعديل التحقق من الحقول المطلوبة:
    // - تم إزالة 'salary' من الحقول المطلوبة للسماح بقيمة فارغة.
    // - تم إزالة التحقق من تكرار رقم الإقامة.
    if (empty($full_name) || empty($current_profession)) {
        $message = "الرجاء ملء الحقول المطلوبة: الاسم الكامل، والمهنة الحالية.";
        $message_type = "error";
    } else {
        // ** تم إزالة التحقق من تكرار رقم الإقامة (IQAMA NUMBER) **
        // if (!empty($iqama_number)) {
        //     $check_iqama_stmt = $conn->prepare("SELECT id FROM employees WHERE iqama_number = ?");
        //     if ($check_iqama_stmt === false) {
        //         $message = "خطأ في تهيئة استعلام التحقق من الإقامة: " . htmlspecialchars($conn->error);
        //         $message_type = "error";
        //     } else {
        //         $check_iqama_stmt->bind_param("s", $iqama_number);
        //         $check_iqama_stmt->execute();
        //         $check_iqama_result = $check_iqama_stmt->get_result();

        //         if ($check_iqama_result->num_rows > 0) {
        //             $message = "رقم الإقامة هذا مسجل بالفعل لموظف آخر. الرجاء التحقق من البيانات.";
        //             $message_type = "error";
        //         }
        //         $check_iqama_stmt->close();
        //     }
        // }

        // إذا لم تكن هناك رسائل خطأ حتى الآن، قم بإجراء عملية الإدخال
        if (empty($message)) { // تأكد من عدم وجود رسالة خطأ سابقة
            // استخدام PreparedStatement لمنع SQL Injection
            // تم تحديث الاستعلام ليشمل 'employee_photo', 'branch_affiliation', 'presence_location'
            $stmt = $conn->prepare("INSERT INTO employees (
                full_name, nationality, phone_number, religion, salary, last_vacation_date,
                iqama_number, passport_number, iqama_expiry_date, passport_expiry_date, work_permit_expiry_date,
                labor_category, presence_status, current_profession, hire_date, bank_account_number, employee_photo,
                branch_affiliation, presence_location
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"); // 19 علامة استفهام الآن


            if ($stmt === false) {
                $message = "خطأ في تهيئة الاستعلام: " . htmlspecialchars($conn->error);
                $message_type = "error";
            } else {
                // ربط المتغيرات بالاستعلام
                // 's' = string, 'd' = double
                // يجب أن يتطابق عدد وأنواع الأحرف مع عدد ونوع المتغيرات
                // 18 's' لـ string و 1 'd' لـ salary (double)
                // تم تعديل هذا السطر ليتناسب مع الراتب كـ NULL
                $bind_types = "ssssdssssssssssssss"; 
                // إذا كان الراتب NULL، يجب أن يكون نوع الربط 's' (string) أو 'i' (integer) إذا كان يمكن أن يكون 0
                // ولكن بما أنه رقمي، 'd' مناسب مع السماح بـ NULL في قاعدة البيانات
                // تأكد أن عمود الراتب في قاعدة البيانات يسمح بقيم NULL
                
                // لربط NULL بشكل صحيح، يجب استخدام bind_param مع 's' إذا كان NULL، أو 'd' إذا كان رقمًا
                // الطريقة الأكثر أمانًا هي تحويل NULL إلى قيمة مناسبة للربط
                $bound_salary = $salary; // سيتم ربطها كـ double أو NULL
                
                $stmt->bind_param($bind_types,
                    $full_name, $nationality, $phone_number, $religion, $bound_salary, $last_vacation_date,
                    $iqama_number, $passport_number, $iqama_expiry_date, $passport_expiry_date, $work_permit_expiry_date,
                    $labor_category, $presence_status, $current_profession, $hire_date, $bank_account_number, $employee_photo_path,
                    $branch_affiliation, $presence_location // المتغيرات الجديدة
                );

                // تنفيذ الاستعلام
                if ($stmt->execute()) {
                    $message = "تم إضافة الموظف بنجاح!";
                    $message_type = "success";
                    // إعادة توجيه إلى صفحة عرض الموظفين بعد 2 ثانية مثلاً
                    header("refresh:2; url=employees_db.php");
                    // مسح قيم النموذج بعد النجاح (اختياري، خاصة مع إعادة التوجيه)
                    $_POST = array(); // يمسح بيانات POST لمنع إعادة الإدخال عند التحديث
                } else {
                    $message = "خطأ: " . htmlspecialchars($stmt->error);
                    $message_type = "error";
                }
                $stmt->close();
            }
        }
    }
}
$conn->close(); // إغلاق الاتصال بقاعدة البيانات
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
         <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <title>إضافة موظف جديد</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* تعريف متغيرات CSS للألوان - الوضع الفاتح الافتراضي */
        :root {
            --body-bg: #f0f2f5;
            --container-bg: #ffffff;
            --text-color: #333;
            --heading-color: #2c3e50;
            --border-color: #eee;
            --input-border: #ccc;
            --input-focus-border: #3498db;
            --input-icon-color: #888;
            --label-color: #555;
            --button-submit-bg: linear-gradient(45deg, #2ecc71, #27ae60);
            --button-submit-hover-bg: linear-gradient(45deg, #27ae60, #2ecc71);
            --button-cancel-bg: linear-gradient(45deg, #6c757d, #5a6268);
            --button-cancel-hover-bg: linear-gradient(45deg, #5a6268, #6c757d);
            --alert-success-bg: #d4edda;
            --alert-success-color: #155724;
            --alert-success-border: #c3e6cb;
            --alert-error-bg: #f8d7da;
            --alert-error-color: #721c24;
            --alert-error-border: #f5c6cb;
            --switch-slider-bg: #ccc;
            --switch-slider-checked-bg: #2196F3;
            --switch-slider-before-bg: #fff;
            --profile-border: #007bff; /* لون جديد لبرواز الصورة */
        }

        /* متغيرات الوضع الداكن */
        body.dark-mode {
            --body-bg: #2c2c2c;
            --container-bg: #3c3c3c;
            --text-color: #e0e0e0;
            --heading-color: #f5f5f5;
            --border-color: #555;
            --input-border: #666;
            --input-focus-border: #2196F3;
            --input-icon-color: #bbb;
            --label-color: #bbb;
            --button-submit-bg: linear-gradient(45deg, #1e8449, #1a743a);
            --button-submit-hover-bg: linear-gradient(45deg, #1a743a, #1e8449);
            --button-cancel-bg: linear-gradient(45deg, #555, #666);
            --button-cancel-hover-bg: linear-gradient(45deg, #666, #555);
            --alert-success-bg: #28a745;
            --alert-success-color: #fff;
            --alert-success-border: #218838;
            --alert-error-bg: #dc3545;
            --alert-error-color: #fff;
            --alert-error-border: #bd2130;
            --switch-slider-bg: #555;
            --switch-slider-checked-bg: #0b7dda;
            --switch-slider-before-bg: #fff;
            --profile-border: #2196F3; /* لون جديد لبرواز الصورة */
        }

        /* الأنماط العامة */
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
            max-width: 900px;
            margin: 40px auto;
            background-color: var(--container-bg);
            padding: 35px 45px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            position: relative;
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
        }

        h1 {
            color: var(--heading-color);
            text-align: center;
            margin-bottom: 30px;
            font-size: 2.5em;
            font-weight: 600;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            transition: color 0.3s ease;
        }

        h1::after {
            content: '';
            position: absolute;
            bottom: -10px;
            right: 50%;
            transform: translateX(50%);
            width: 80px;
            height: 4px;
            background-color: #3498db;
            border-radius: 2px;
        }
        h1 .fas {
            color: #3498db;
        }

        /* رسائل التنبيه */
        .alert {
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 8px;
            font-weight: bold;
            text-align: center;
            animation: fadeIn 0.5s ease-out;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease;
        }
        .alert.success-alert {
            background-color: var(--alert-success-bg);
            color: var(--alert-success-color);
            border: 1px solid var(--alert-success-border);
        }
        .alert.error-alert {
            background-color: var(--alert-error-bg);
            color: var(--alert-error-color);
            border: 1px solid var(--alert-error-border);
        }

        /* تنسيق النموذج */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .form-group {
            position: relative;
            margin-bottom: 0;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--label-color);
            font-weight: 600;
            font-size: 0.95em;
            transition: color 0.3s ease;
        }

        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group input[type="number"],
        .form-group input[type="date"],
        .form-group input[type="file"], /* تنسيق جديد لحقل الملف */
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--input-border);
            border-radius: 8px;
            font-size: 1em;
            color: var(--text-color);
            background-color: var(--container-bg);
            transition: border-color 0.3s ease, box-shadow 0.3s ease, background-color 0.3s ease;
            box-sizing: border-box;
        }

        .form-group input[type="file"] {
            padding: 10px; /* تعديل بسيط لحقل الملف */
            cursor: pointer;
        }

        .form-group input[type="text"]:focus,
        .form-group input[type="email"]:focus,
        .form-group input[type="number"]:focus,
        .form-group input[type="date"]:focus,
        .form-group input[type="file"]:focus, /* إضافة تركيز لحقل الملف */
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: var(--input-focus-border);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.25);
            outline: none;
        }

        .form-group input[readonly],
        .form-group select[readonly],
        .form-group textarea[readonly] {
            background-color: var(--body-bg);
            cursor: not-allowed;
            opacity: 0.8;
        }

        .form-group small {
            display: block;
            margin-top: 5px;
            color: var(--label-color);
            font-size: 0.85em;
            transition: color 0.3s ease;
        }

        /* الأزرار */
        .button-group {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 14px 30px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-size: 1.1em;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
            color: white;
            min-width: 180px;
        }

        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        .btn-submit {
            background: var(--button-submit-bg);
        }
        .btn-submit:hover {
            background: var(--button-submit-hover-bg);
        }

        .btn-cancel {
            background: var(--button-cancel-bg);
        }
        .btn-cancel:hover {
            background: var(--button-cancel-hover-bg);
        }

        /* زر تبديل الوضع (إذا تم إضافته لهذه الصفحة) */
        .theme-switch-wrapper {
            position: absolute;
            top: 25px;
            left: 25px;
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
            color: var(--input-focus-border);
        }
        body:not(.dark-mode) .theme-switch-wrapper .fa-moon {
            color: var(--input-focus-border);
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .container {
                margin: 20px;
                padding: 25px;
            }
            .form-grid {
                grid-template-columns: 1fr;
            }
            .button-group {
                flex-direction: column;
                align-items: center;
            }
            .btn {
                width: 90%;
            }
            h1 {
                font-size: 2em;
            }
            .theme-switch-wrapper {
                position: static;
                margin-bottom: 20px;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header class="page-header">
            <h1><i class="fas fa-user-plus"></i> إضافة موظف جديد</h1>
            <div class="header-buttons">
                <button class="btn btn-secondary" onclick="location.href='employees_db.php'"><i class="fas fa-arrow-alt-circle-left"></i> العودة لقائمة الموظفين</button>
            </div>
        </header>

        <?php if (!empty($message)): ?>
            <div class="alert <?php echo $message_type; ?>-alert">
                <?php if ($message_type == 'success'): ?>
                    <i class="fas fa-check-circle"></i>
                <?php else: ?>
                    <i class="fas fa-times-circle"></i>
                <?php endif; ?>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="form-group">
                    <label for="full_name">الاسم الكامل: <span style="color: red;">*</span></label>
                    <input type="text" id="full_name" name="full_name" required value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="nationality">الجنسية:</label>
                    <input type="text" id="nationality" name="nationality" value="<?php echo isset($_POST['nationality']) ? htmlspecialchars($_POST['nationality']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="phone_number">رقم الهاتف:</label>
                    <input type="text" id="phone_number" name="phone_number" value="<?php echo isset($_POST['phone_number']) ? htmlspecialchars($_POST['phone_number']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="religion">الديانة:</label>
                    <input type="text" id="religion" name="religion" value="<?php echo isset($_POST['religion']) ? htmlspecialchars($_POST['religion']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="salary">الراتب:</label> <!-- تم إزالة * للدلالة على أنه ليس إلزاميًا -->
                    <input type="number" id="salary" name="salary" step="0.01" value="<?php echo isset($_POST['salary']) ? htmlspecialchars($_POST['salary']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="last_vacation_date">تاريخ آخر إجازة:</label>
                    <input type="date" id="last_vacation_date" name="last_vacation_date" value="<?php echo isset($_POST['last_vacation_date']) ? htmlspecialchars($_POST['last_vacation_date']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="iqama_number">رقم الإقامة:</label>
                    <input type="text" id="iqama_number" name="iqama_number" value="<?php echo isset($_POST['iqama_number']) ? htmlspecialchars($_POST['iqama_number']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="iqama_expiry_date">تاريخ انتهاء الإقامة:</label>
                    <input type="date" id="iqama_expiry_date" name="iqama_expiry_date" value="<?php echo isset($_POST['iqama_expiry_date']) ? htmlspecialchars($_POST['iqama_expiry_date']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="passport_number">رقم جواز السفر:</label>
                    <input type="text" id="passport_number" name="passport_number" value="<?php echo isset($_POST['passport_number']) ? htmlspecialchars($_POST['passport_number']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="passport_expiry_date">تاريخ انتهاء جواز السفر:</label>
                    <input type="date" id="passport_expiry_date" name="passport_expiry_date" value="<?php echo isset($_POST['passport_expiry_date']) ? htmlspecialchars($_POST['passport_expiry_date']) : ''; ?>">
                </div>
               
                <div class="form-group">
                    <label for="hire_date">تاريخ التعيين:</label>
                    <input type="date" id="hire_date" name="hire_date" value="<?php echo isset($_POST['hire_date']) ? htmlspecialchars($_POST['hire_date']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="current_profession">المهنة الحالية:</label>
                    <select id="current_profession" name="current_profession" required>
                        <option value="" selected disabled hidden>الرجاء اختيار المهنة</option>
                        <option value="المدير العام" <?php echo (isset($_POST['current_profession']) && $_POST['current_profession'] == 'المدير العام') ? 'selected' : ''; ?>>المدير العام</option>
                        <option value="مدير hr" <?php echo (isset($_POST['current_profession']) && $_POST['current_profession'] == 'مدير hr') ? 'selected' : ''; ?>>مدير hr</option>
                        <option value="مدير المشاريع" <?php echo (isset($_POST['current_profession']) && $_POST['current_profession'] == 'مدير المشاريع') ? 'selected' : ''; ?>>مدير المشاريع</option>
                        <option value="مدير المالي" <?php echo (isset($_POST['current_profession']) && $_POST['current_profession'] == 'مدير المالي') ? 'selected' : ''; ?>>مدير المالي</option>
                        <option value="سائق" <?php echo (isset($_POST['current_profession']) && $_POST['current_profession'] == 'سائق') ? 'selected' : ''; ?>>سائق</option>
                        <option value="عامل" <?php echo (isset($_POST['current_profession']) && $_POST['current_profession'] == 'عامل') ? 'selected' : ''; ?>>عامل</option>
                        <option value="مدير مشروع" <?php echo (isset($_POST['current_profession']) && $_POST['current_profession'] == 'مدير مشروع') ? 'selected' : ''; ?>>مدير مشروع</option>
                        <option value="مراقب" <?php echo (isset($_POST['current_profession']) && $_POST['current_profession'] == 'مراقب') ? 'selected' : ''; ?>>مراقب</option>
                        <option value="سباك" <?php echo (isset($_POST['current_profession']) && $_POST['current_profession'] == 'سباك') ? 'selected' : ''; ?>>سباك</option>
                        <option value="مهندس" <?php echo (isset($_POST['current_profession']) && $_POST['current_profession'] == 'مهندس') ? 'selected' : ''; ?>>مهندس</option>
                        <option value="مندوب مشتريات" <?php echo (isset($_POST['current_profession']) && $_POST['current_profession'] == 'مندوب مشتريات') ? 'selected' : ''; ?>>مندوب مشتريات</option>
                        <option value="فني مختبر" <?php echo (isset($_POST['current_profession']) && $_POST['current_profession'] == 'فني مختبر') ? 'selected' : ''; ?>>فني مختبر</option>
                        </select>
                </div>

                <div class="form-group">
                    <label for="labor_category">الفئة العمالية:</label>
                    <input type="text" id="labor_category" name="labor_category" value="<?php echo isset($_POST['labor_category']) ? htmlspecialchars($_POST['labor_category']) : 'لم يتم التحديد'; ?>" readonly class="form-control">
                </div>

                <div class="form-group">
                    <label for="presence_status">حالة التواجد:</label>
                    <select id="presence_status" name="presence_status">
                        <option value="موجود على رأس العمل" <?php echo (isset($_POST['presence_status']) && $_POST['presence_status'] == 'موجود على رأس العمل') ? 'selected' : ''; ?>>موجود على رأس العمل</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="bank_account_number">رقم الحساب البنكي:</label>
                    <input type="text" id="bank_account_number" name="bank_account_number" value="<?php echo isset($_POST['bank_account_number']) ? htmlspecialchars($_POST['bank_account_number']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="branch_affiliation">الكفالة</label>
                    <select id="branch_affiliation" name="branch_affiliation">
                        <option value="">الرجاء اختيار الكفالة</option>
                        <option value="شركة اسناد المدن" <?php echo (isset($_POST['branch_affiliation']) && $_POST['branch_affiliation'] == 'شركة اسناد المدن') ? 'selected' : ''; ?>>شركة إسناد المدن</option>
                        <option value="مصنع فواز البلوي" <?php echo (isset($_POST['branch_affiliation']) && $_POST['branch_affiliation'] == 'مصنع فواز البلوي') ? 'selected' : ''; ?>>مصنع فواز البلوي</option>
                        <option value="مؤسسة خلف" <?php echo (isset($_POST['branch_affiliation']) && $_POST['branch_affiliation'] == 'مؤسسة خلف') ? 'selected' : ''; ?>>مؤسسة خلف</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="presence_location">مكان التواجد:</label>
                    <select id="presence_location" name="presence_location">
                        <option value="">الرجاء اختيار مكان التواجد</option>
                        <option value="داخل المملكة العربية السعودية" <?php echo (isset($_POST['presence_location']) && $_POST['presence_location'] == 'داخل المملكة العربية السعودية') ? 'selected' : ''; ?>>داخل المملكة العربية السعودية</option>
                        <option value="خارج المملكة العربية السعودية" <?php echo (isset($_POST['presence_location']) && $_POST['presence_location'] == 'خارج المملكة العربية السعودية') ? 'selected' : ''; ?>>خارج المملكة العربية السعودية</option>
                    </select>
                </div>

              
            </div>
            <button type="submit" class="btn btn-submit"><i class="fas fa-save"></i> حفظ الموظف</button>
            <button type="button" class="btn btn-cancel" onclick="location.href='employees_db.php'"><i class="fas fa-times-circle"></i> إلغاء</button>
        </form>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const professionSelect = document.getElementById('current_profession');
            const laborCategoryInput = document.getElementById('labor_category');

            // دالة لتحديث الفئة العمالية بناءً على المهنة
            function updateLaborCategory() {
                const selectedProfession = professionSelect.value;
                let laborCategory = '';

             switch (selectedProfession) {
                        case 'مدير hr':
                        case 'المدير العام':
                        case 'مدير المالي':
                        case 'مدير المشاريع':
                        case 'مهندس':
                        case 'محاسب':
                        case 'مراقب':
                        case 'مدير مشروع':
                        case 'مساح':
                            laborCategory = 'الفئة أ';
                            break;
                        case 'سائق':
                        case 'عامل':
                        case 'فني مختبر':
                        case 'سباك':
                        case 'مندوب مشتريات':
                            laborCategory = 'الفئة ب';
                            break;
                        default:
                            laborCategory = '';
                            break;
                    }
                laborCategoryInput.value = laborCategory;
            }

            // استمع لحدث التغيير على قائمة المهنة المنسدلة
            professionSelect.addEventListener('change', updateLaborCategory);

            // قم بتحديث الفئة العمالية عند تحميل الصفحة لأول مرة،
            // في حال كانت هناك قيمة افتراضية أو إذا تم تحميل الصفحة مع قيمة من PHP
            updateLaborCategory();
        });
    </script>
</body>
</html>
