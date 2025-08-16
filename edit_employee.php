<?php
require_once 'dbconnect.php';

$employee_data = null;
$message = '';
$message_type = '';

// مسار مجلد رفع الصور
$upload_dir = 'uploads/profile_pictures/';
// تأكد من وجود المجلد
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// 1. جلب بيانات الموظف عند تحميل الصفحة
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $employee_id = $_GET['id'];

    // تم تحديث استعلام SELECT ليشمل الأعمدة الجديدة ومن ضمنها profile_picture
    $stmt = $conn->prepare("SELECT id, full_name, nationality, phone_number, religion, salary, last_vacation_date, iqama_number, iqama_expiry_date, passport_number, passport_expiry_date, work_permit_expiry_date, labor_category, presence_status, current_profession, hire_date, bank_account_number, branch_affiliation, visa_issue_date, visa_expiry_date, presence_location, profile_picture FROM employees WHERE id = ?");

    if ($stmt === false) {
        $message = "خطأ في تهيئة الاستعلام: " . htmlspecialchars($conn->error);
        $message_type = "error";
    } else {
        $stmt->bind_param("i", $employee_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $employee_data = $result->fetch_assoc();
        } else {
            $message = "لم يتم العثور على الموظف.";
            $message_type = "error";
        }
        $stmt->close();
    }
} elseif ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 2. معالجة تحديث البيانات عند إرسال النموذج
    $employee_id = $_POST['employee_id'] ?? null;
    $full_name = trim($_POST['full_name']);
    $nationality = trim($_POST['nationality']);
    $phone_number = trim($_POST['phone_number']);
    $religion = trim($_POST['religion']);
    // تحويل الراتب إلى NULL إذا كان فارغًا أو غير رقمي
    $salary = !empty($_POST['salary']) && is_numeric($_POST['salary']) ? (double)$_POST['salary'] : NULL;
    $last_vacation_date = !empty($_POST['last_vacation_date']) && $_POST['last_vacation_date'] !== '0000-00-00' ? $_POST['last_vacation_date'] : NULL;
    $iqama_number = !empty($_POST['iqama_number']) ? trim($_POST['iqama_number']) : NULL;
    $passport_number = !empty($_POST['passport_number']) ? trim($_POST['passport_number']) : NULL;
    $iqama_expiry_date = !empty($_POST['iqama_expiry_date']) && $_POST['iqama_expiry_date'] !== '0000-00-00' ? $_POST['iqama_expiry_date'] : NULL;
    $passport_expiry_date = !empty($_POST['passport_expiry_date']) && $_POST['passport_expiry_date'] !== '0000-00-00' ? $_POST['passport_expiry_date'] : NULL;
    $work_permit_expiry_date = !empty($_POST['work_permit_expiry_date']) && $_POST['work_permit_expiry_date'] !== '0000-00-00' ? $_POST['work_permit_expiry_date'] : NULL;
    $labor_category = !empty($_POST['labor_category']) ? trim($_POST['labor_category']) : NULL;
    $presence_status = !empty($_POST['presence_status']) ? trim($_POST['presence_status']) : 'موجود على رأس العمل';
    $current_profession = !empty($_POST['current_profession']) ? trim($_POST['current_profession']) : NULL;
    $hire_date = !empty($_POST['hire_date']) && $_POST['hire_date'] !== '0000-00-00' ? $_POST['hire_date'] : NULL;
    $bank_account_number = !empty($_POST['bank_account_number']) ? trim($_POST['bank_account_number']) : NULL;
    $branch_affiliation = !empty($_POST['branch_affiliation']) ? trim($_POST['branch_affiliation']) : NULL;

    // الأعمدة الجديدة
    $visa_issue_date = !empty($_POST['visa_issue_date']) && $_POST['visa_issue_date'] !== '0000-00-00' ? $_POST['visa_issue_date'] : NULL;
    $visa_expiry_date = !empty($_POST['visa_expiry_date']) && $_POST['visa_expiry_date'] !== '0000-00-00' ? $_POST['visa_expiry_date'] : NULL;
    $presence_location = !empty($_POST['presence_location']) ? trim($_POST['presence_location']) : NULL;

    // 3. معالجة رفع الصورة الجديدة
    $profile_picture_name = ''; // ستحتوي على اسم ملف الصورة الجديد أو القديم

    // أولاً، جلب اسم الصورة الحالي من قاعدة البيانات في حال عدم رفع صورة جديدة
    if ($employee_id) {
        $stmt_current_pic = $conn->prepare("SELECT profile_picture FROM employees WHERE id = ?");
        $stmt_current_pic->bind_param("i", $employee_id);
        $stmt_current_pic->execute();
        $result_current_pic = $stmt_current_pic->get_result();
        if ($result_current_pic->num_rows > 0) {
            $current_pic_data = $result_current_pic->fetch_assoc();
            $profile_picture_name = $current_pic_data['profile_picture'];
        }
        $stmt_current_pic->close();
    }

    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == UPLOAD_ERR_OK) {
        $file_tmp_name = $_FILES['profile_picture']['tmp_name'];
        $file_name = basename($_FILES['profile_picture']['name']);
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
        $max_file_size = 5 * 1024 * 1024; // 5MB

        if (in_array($file_ext, $allowed_ext)) {
            if ($_FILES['profile_picture']['size'] <= $max_file_size) {
                // توليد اسم فريد للملف لتجنب التكرار
                $new_file_name = uniqid('profile_', true) . '.' . $file_ext;
                $upload_path = $upload_dir . $new_file_name;

                if (move_uploaded_file($file_tmp_name, $upload_path)) {
                    // إذا كان هناك صورة قديمة بخلاف الصورة الافتراضية، احذفها
                    if ($profile_picture_name && $profile_picture_name !== 'no_image.png' && file_exists($upload_dir . $profile_picture_name)) {
                        unlink($upload_dir . $profile_picture_name);
                    }
                    $profile_picture_name = $new_file_name;
                } else {
                    $message = "خطأ في نقل ملف الصورة. قد تكون الأذونات غير صحيحة.";
                    $message_type = "error";
                }
            } else {
                $message = "حجم الصورة يتجاوز الحد المسموح به (5MB).";
                $message_type = "error";
            }
        } else {
            $message = "نوع الملف غير مسموح به. يرجى رفع صورة (jpg, jpeg, png, gif).";
            $message_type = "error";
        }
    }
    // إذا لم يتم رفع صورة جديدة ولم تكن هناك رسالة خطأ سابقة، احتفظ بالصورة الحالية (التي تم جلبها في البداية)

    // تم تعديل الشرط هنا: الآن يتحقق فقط من employee_id و full_name
    if ($employee_id === null || empty($full_name)) {
        $message = "خطأ: بيانات غير مكتملة للتحديث. (الاسم الكامل مطلوب)";
        $message_type = "error";
    } else {
        // استعلام UPDATE: يجب أن يتضمن profile_picture
        $stmt = $conn->prepare("UPDATE employees SET
            full_name = ?, nationality = ?, phone_number = ?, religion = ?, salary = ?,
            last_vacation_date = ?, iqama_number = ?, passport_number = ?, iqama_expiry_date = ?,
            passport_expiry_date = ?, work_permit_expiry_date = ?, labor_category = ?,
            presence_status = ?, current_profession = ?, hire_date = ?, bank_account_number = ?,
            branch_affiliation = ?, visa_issue_date = ?, visa_expiry_date = ?, presence_location = ?,
            profile_picture = ?, updated_at = NOW()
            WHERE id = ?");

        if ($stmt === false) {
            $message = "خطأ في تهيئة استعلام التحديث: " . htmlspecialchars($conn->error);
            $message_type = "error";
        } else {
            // تحديث سلسلة تعريف أنواع البيانات: 20 's' (نص)، 1 'd' (عشري)، 1 's' (نص للصورة)، 1 'i' (صحيح) = 23 حرفًا.
            // (20 متغيرًا من النموذج + profile_picture + employee_id)
            // تم تغيير الـ 20 s الى 21 s (لاحتواء profile_picture) و الـ d الى s (لاحتواء Salary)
            // ثم الـ i في النهاية
            $bind_types = "ssssdsssssssssssssssss"; // <--- تم تحديثها! 20 s + 1 d + 1 s + 1 i
            // ترتيب المتغيرات يجب أن يتطابق مع ترتيب علامات الاستفهام وأنواع البيانات
            $stmt->bind_param($bind_types,
                $full_name, $nationality, $phone_number, $religion, $salary, $last_vacation_date,
                $iqama_number, $passport_number, $iqama_expiry_date, $passport_expiry_date, $work_permit_expiry_date,
                $labor_category, $presence_status, $current_profession, $hire_date, $bank_account_number,
                $branch_affiliation, $visa_issue_date, $visa_expiry_date, $presence_location,
                $profile_picture_name, // المتغير الجديد للصورة
                $employee_id
            );

            if ($stmt->execute()) {
                $message = "تم تحديث بيانات الموظف بنجاح!";
                $message_type = "success";
                // إعادة جلب البيانات بعد التحديث لعرض أحدث المعلومات في النموذج
                // تأكد من أن استعلام الجلب هنا يتضمن profile_picture أيضاً
                $employee_data_fetch_stmt = $conn->prepare("SELECT id, full_name, nationality, phone_number, religion, salary, last_vacation_date, iqama_number, iqama_expiry_date, passport_number, passport_expiry_date, work_permit_expiry_date, labor_category, presence_status, current_profession, hire_date, bank_account_number, branch_affiliation, visa_issue_date, visa_expiry_date, presence_location, profile_picture FROM employees WHERE id = ?");
                $employee_data_fetch_stmt->bind_param("i", $employee_id);
                $employee_data_fetch_stmt->execute();
                $employee_data = $employee_data_fetch_stmt->get_result()->fetch_assoc();
                $employee_data_fetch_stmt->close();
            } else {
                $message = "خطأ في تحديث بيانات الموظف: " . htmlspecialchars($stmt->error);
                $message_type = "error";
            }
            $stmt->close();
        }
    }
} else {
    $message = "الرجاء تحديد موظف للتعديل.";
    $message_type = "error";
}
$conn->close();

// تحديد مسار الصورة للعرض
$display_profile_image_path = 'images/no_image.png'; // الصورة الافتراضية
if ($employee_data && !empty($employee_data['profile_picture'])) {
    $image_full_path = $upload_dir . $employee_data['profile_picture'];
    if (file_exists($image_full_path) && !is_dir($image_full_path)) {
        $display_profile_image_path = $image_full_path;
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
         <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <title>تعديل بيانات الموظف</title>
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

        /* زر تبديل الوضع */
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

        /* عرض الصورة الحالية */
        .profile-picture-edit-container {
            text-align: center;
            margin-bottom: 25px;
        }
        .profile-picture-edit-container img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--profile-border);
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .profile-picture-edit-container p {
            margin-top: 10px;
            font-size: 0.9em;
            color: var(--label-color);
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
        <div class="theme-switch-wrapper">
            <i class="fas fa-sun"></i>
            <label class="theme-switch" for="checkbox">
                <input type="checkbox" id="checkbox" />
                <div class="slider round"></div>
            </label>
            <i class="fas fa-moon"></i>
        </div>

        <h1><i class="fas fa-user-edit"></i> تعديل بيانات الموظف</h1>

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

        <?php if ($employee_data): ?>
        <form action="edit_employee.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="employee_id" value="<?php echo htmlspecialchars($employee_data['id']); ?>">

            <div class="profile-picture-edit-container">
                <img src="<?php echo htmlspecialchars($display_profile_image_path); ?>" alt="صورة الموظف الحالية">
                <p>الصورة الحالية للموظف</p>
            </div>

            <div class="form-grid">
              
                <div class="form-group">
                    <label for="full_name">الاسم الكامل:</label>
                    <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($employee_data['full_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="nationality">الجنسية:</label>
                    <input type="text" id="nationality" name="nationality" value="<?php echo htmlspecialchars($employee_data['nationality']); ?>">
                </div>
                <div class="form-group">
                    <label for="phone_number">رقم الهاتف:</label>
                    <input type="text" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($employee_data['phone_number']); ?>">
                </div>
                <div class="form-group">
                    <label for="religion">الديانة:</label>
                    <input type="text" id="religion" name="religion" value="<?php echo htmlspecialchars($employee_data['religion']); ?>">
                </div>
                <div class="form-group">
                    <label for="salary">الراتب:</label>
                    <input type="number" id="salary" name="salary" step="0.01" value="<?php echo htmlspecialchars($employee_data['salary']); ?>" >
                </div>
                <div class="form-group">
                    <label for="iqama_number">رقم الإقامة:</label>
                    <input type="text" id="iqama_number" name="iqama_number" value="<?php echo htmlspecialchars($employee_data['iqama_number']); ?>">
                </div>
                <div class="form-group">
                    <label for="iqama_expiry_date">تاريخ انتهاء الإقامة:</label>
                    <input type="date" id="iqama_expiry_date" name="iqama_expiry_date" value="<?php echo htmlspecialchars($employee_data['iqama_expiry_date'] && $employee_data['iqama_expiry_date'] !== '0000-00-00' ? $employee_data['iqama_expiry_date'] : ''); ?>">
                </div>
                <div class="form-group">
                    <label for="passport_number">رقم جواز السفر:</label>
                    <input type="text" id="passport_number" name="passport_number" value="<?php echo htmlspecialchars($employee_data['passport_number']); ?>">
                </div>
                <div class="form-group">
                    <label for="passport_expiry_date">تاريخ انتهاء جواز السفر:</label>
                    <input type="date" id="passport_expiry_date" name="passport_expiry_date" value="<?php echo htmlspecialchars($employee_data['passport_expiry_date'] && $employee_data['passport_expiry_date'] !== '0000-00-00' ? $employee_data['passport_expiry_date'] : ''); ?>">
                </div>
              
  <div class="form-group">
                    <label for="profile_picture">تغيير صورة الموظف:</label>
                    <input type="file" id="profile_picture" name="profile_picture" accept="image/*" class="form-control">
                    <small>الحد الأقصى لحجم الملف: 5MB (jpg, jpeg, png, gif)</small>
                </div>
                <div class="form-group">
                    <label for="visa_issue_date">تاريخ صدور التأشيرة:</label>
                    <input type="date" id="visa_issue_date" name="visa_issue_date" value="<?php echo htmlspecialchars($employee_data['visa_issue_date'] && $employee_data['visa_issue_date'] !== '0000-00-00' ? $employee_data['visa_issue_date'] : ''); ?>">
                </div>
                <div class="form-group">
                    <label for="visa_expiry_date">تاريخ انتهاء التأشيرة:</label>
                    <input type="date" id="visa_expiry_date" name="visa_expiry_date" value="<?php echo htmlspecialchars($employee_data['visa_expiry_date'] && $employee_data['visa_expiry_date'] !== '0000-00-00' ? $employee_data['visa_expiry_date'] : ''); ?>">
                </div>

                <div class="form-group">
                    <label for="current_profession">المهنة الحالية:</label>
                    <select id="current_profession" name="current_profession" required>
                        <option value="" disabled <?php echo empty($employee_data['current_profession']) ? 'selected' : ''; ?>>الرجاء اختيار المهنة</option>
                        <option value="المدير العام" <?php echo ($employee_data['current_profession'] == 'المدير العام') ? 'selected' : ''; ?>>المدير العام</option>
                        <option value="مدير hr" <?php echo ($employee_data['current_profession'] == 'مدير hr') ? 'selected' : ''; ?>>مدير hr</option>
                        <option value="مدير المشاريع" <?php echo ($employee_data['current_profession'] == 'مدير المشاريع') ? 'selected' : ''; ?>>مدير المشاريع</option>
                        <option value="مدير المالي" <?php echo ($employee_data['current_profession'] == 'مدير المالي') ? 'selected' : ''; ?>>مدير المالي</option>
                        <option value="سائق" <?php echo ($employee_data['current_profession'] == 'سائق') ? 'selected' : ''; ?>>سائق</option>
                       
                        <option value="مدير مشروع" <?php echo ($employee_data['current_profession'] == 'مدير مشروع') ? 'selected' : ''; ?>>مدير مشروع</option>
                        <option value="مراقب" <?php echo ($employee_data['current_profession'] == 'مراقب') ? 'selected' : ''; ?>>مراقب</option>
                        <option value="محاسب" <?php echo ($employee_data['current_profession'] == 'محاسب') ? 'selected' : ''; ?>>محاسب</option>
                        <option value="مساح" <?php echo ($employee_data['current_profession'] == 'مساح') ? 'selected' : ''; ?>>مساح</option>
                        <option value="مهندس" <?php echo($employee_data['current_profession'] == 'مهندس') ? 'selected' : ''; ?>> مهندس </option>
                         <option value="عامل" <?php echo ($employee_data['current_profession'] == 'عامل') ? 'selected' : ''; ?>>عامل</option>
                        <option value="سباك" <?php echo (isset($_POST['current_profession']) && $_POST['current_profession'] == 'سباك') ? 'selected' : ''; ?>>سباك</option>
                 <option value="مندوب مشتريات" <?php echo (isset($_POST['current_profession']) && $_POST['current_profession'] == 'مندوب مشتريات') ? 'selected' : ''; ?>>مندوب مشتريات</option>
                 <option value="فني مختبر" <?php echo (isset($_POST['current_profession']) && $_POST['current_profession'] == 'فني مختبر') ? 'selected' : ''; ?>>فني مختبر</option>   
                   <option value="نجار" <?php echo (isset($_POST['current_profession']) && $_POST['current_profession'] == 'نجار') ? 'selected' : ''; ?>>نجار</option>   
                     <option value="حداد" <?php echo (isset($_POST['current_profession']) && $_POST['current_profession'] == 'حداد') ? 'selected' : ''; ?>>حداد</option>   
                
                
                </select>
                </div>
                <div class="form-group">
                    <label for="labor_category">الفئة العمالية:</label>
                    <input type="text" id="labor_category" name="labor_category" value="<?php echo htmlspecialchars($employee_data['labor_category']); ?>" readonly>
                </div>
                <div class="form-group">
                    <label for="hire_date">تاريخ التعيين:</label>
                    <input type="date" id="hire_date" name="hire_date" value="<?php echo htmlspecialchars($employee_data['hire_date'] && $employee_data['hire_date'] !== '0000-00-00' ? $employee_data['hire_date'] : ''); ?>">
                </div>
                <div class="form-group">
                    <label for="bank_account_number">رقم الحساب البنكي:</label>
                    <input type="text" id="bank_account_number" name="bank_account_number" value="<?php echo htmlspecialchars($employee_data['bank_account_number']); ?>">
                </div>

                <div class="form-group">
                    <label for="branch_affiliation">الكفالة</label>
                    <select id="branch_affiliation" name="branch_affiliation">
                        <option value="">الكفالة</option>
                        <option value="شركة اسناد المدن" <?php echo (isset($employee_data['branch_affiliation']) && $employee_data['branch_affiliation'] == 'شركة اسناد المدن') ? 'selected' : ''; ?>>شركة إسناد المدن</option>
                        <option value="مصنع فواز البلوي" <?php echo (isset($employee_data['branch_affiliation']) && $employee_data['branch_affiliation'] == 'مصنع فواز البلوي') ? 'selected' : ''; ?>>مصنع فواز البلوي</option>
                        <option value="مؤسسة خلف" <?php echo (isset($employee_data['branch_affiliation']) && $employee_data['branch_affiliation'] == 'مؤسسة خلف') ? 'selected' : ''; ?>>مؤسسة خلف</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="presence_status">حالة التواجد:</label>
                    <input type="text" id="presence_status" name="presence_status" value="<?php echo htmlspecialchars($employee_data['presence_status']); ?>" readonly>
                    <small>يتم تحديث هذه الحالة تلقائيًا بناءً على طلبات الإجازات.</small>
                </div>

                <div class="form-group">
                    <label for="presence_location">مكان التواجد:</label>
                    <select id="presence_location" name="presence_location">
                        <option value="">الرجاء اختيار مكان التواجد</option>
                        <option value="داخل المملكة العربية السعودية" <?php echo (isset($employee_data['presence_location']) && $employee_data['presence_location'] == 'داخل المملكة العربية السعودية') ? 'selected' : ''; ?>>داخل المملكة العربية السعودية</option>
                        <option value="خارج المملكة العربية السعودية" <?php echo (isset($employee_data['presence_location']) && $employee_data['presence_location'] == 'خارج المملكة العربية السعودية') ? 'selected' : ''; ?>>خارج المملكة العربية السعودية</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="last_vacation_date">تاريخ آخر إجازة:</label>
                    <input type="date" id="last_vacation_date" name="last_vacation_date"
                                value="<?php echo htmlspecialchars($employee_data['last_vacation_date'] && $employee_data['last_vacation_date'] !== '0000-00-00' ? $employee_data['last_vacation_date'] : ''); ?>"
                                <?php
                                if ($employee_data['presence_status'] == 'في إجازة') {
                                    echo 'readonly'; // تم تغيير "disabled" إلى "readonly" للسماح بإرسال القيمة لكن منع التعديل اليدوي
                                }
                                ?>
                    >
                    <?php if ($employee_data['presence_status'] == 'في إجازة'): ?>
                        <small>
                            لا يمكن تعديل هذا التاريخ يدويًا؛ يتم تحديثه تلقائيًا من طلبات الإجازات.
                        </small>
                    <?php endif; ?>
                </div>
            </div>

            <div class="button-group">
                <button type="submit" class="btn btn-submit"><i class="fas fa-save"></i> تحديث بيانات الموظف</button>
                <a href="employees_db.php" class="btn btn-cancel"><i class="fas fa-arrow-right"></i> العودة إلى قائمة الموظفين</a>
            </div>
        </form>
        <?php elseif (!$message): ?>
            <p style="text-align: center; color: var(--text-color);">الرجاء تحديد موظف للتعديل.</p>
        <?php endif; ?>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const professionSelect = document.getElementById('current_profession');
            const laborCategoryInput = document.getElementById('labor_category');
            const lastVacationDateInput = document.getElementById('last_vacation_date');
            const presenceStatusInput = document.getElementById('presence_status');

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
                        case 'نجار':
                        case 'حداد':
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

            // قم بتحديث الفئة العمالية عند تحميل الصفحة لأول مرة
            updateLaborCategory();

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
                } else {
                    applyTheme('light');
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
        });
    </script>
</body>
</html>
