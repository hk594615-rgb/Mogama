<?php
// تضمين ملف الاتصال بقاعدة البيانات
include 'dbconnect.php';

// دالة لحساب حالة الانتهاء (تم نقلها هنا لضمان توفرها في هذه الصفحة)
// يمكنك وضعها في ملف common_functions.php وتضمينه هنا
if (!function_exists('getExpiryStatus')) {
    function getExpiryStatus($expiry_date) {
        if (empty($expiry_date) || $expiry_date === '0000-00-00') {
            return ['status' => 'غير محدد', 'class' => 'status-unknown'];
        }
        $today = new DateTime();
        $exp_date = new DateTime($expiry_date);

        $two_months_from_now = (new DateTime())->modify('+2 months');

        if ($exp_date < $today) {
            return ['status' => 'منتهية', 'class' => 'status-expired'];
        } elseif ($exp_date <= $two_months_from_now) {
            return ['status' => 'متبقي شهرين أو أقل', 'class' => 'status-warning']; // فئة جديدة للتنبيه
        } else {
            return ['status' => 'سارية', 'class' => 'status-valid'];
        }
    }
}

$employee = null;
$employee_id = null;

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $employee_id = $_GET['id'];

    // استعلام لجلب جميع بيانات الموظف، بما في ذلك حقل الصورة الجديد
    $sql = "SELECT id, full_name, nationality, phone_number, religion, salary, last_vacation_date,
                    iqama_number, passport_number, iqama_expiry_date, passport_expiry_date,
                    work_permit_expiry_date, labor_category, employee_access_code,
                    presence_status, current_profession, hire_date, bank_account_number,
                    created_at, updated_at, employee_status, branch_affiliation,
                    visa_issue_date, visa_expiry_date, presence_location, profile_picture
             FROM employees
             WHERE id = ?";

    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        error_log("خطأ في تحضير الاستعلام: " . $conn->error);
        die("حدث خطأ في قاعدة البيانات. الرجاء المحاولة مرة أخرى.");
    }

    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $employee = $result->fetch_assoc();
    } else {
        echo "<p style='text-align: center; margin-top: 50px; font-size: 1.2em; color: #dc3545;'>الموظف غير موجود.</p>";
        // يمكنك توجيه المستخدم لصفحة أخرى إذا لم يتم العثور على الموظف
        // header("Location: employees_db.php");
        // exit();
    }
    $stmt->close();
} else {
    echo "<p style='text-align: center; margin-top: 50px; font-size: 1.2em; color: #dc3545;'>معرف الموظف غير صالح.</p>";
    // header("Location: employees_db.php");
    // exit();
}

$conn->close();

// تحديد مسار الصورة الافتراضية إذا لم تكن هناك صورة أو كانت القيمة فارغة
$profile_image_path = '';
if ($employee && !empty($employee['profile_picture'])) {
    // تحقق مما إذا كانت الصورة موجودة في المسار المحدد
    $image_full_path = 'uploads/profile_pictures/' . $employee['profile_picture'];
    if (file_exists($image_full_path) && !is_dir($image_full_path)) {
        $profile_image_path = $image_full_path;
    } else {
        $profile_image_path = 'images/no_image.png'; // الصورة الافتراضية
    }
} else {
    $profile_image_path = 'images/no_image.png'; // الصورة الافتراضية
}

// تحديد ما إذا كان الموظف هو "المدير العام"
$is_general_manager = ($employee && $employee['current_profession'] === 'المدير العام');

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل الموظف: <?php echo $employee ? htmlspecialchars($employee['full_name']) : 'غير معروف'; ?></title>
         <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* تعريف متغيرات CSS للألوان - الوضع الفاتح الافتراضي */
        :root {
            --body-bg: #f0f2f5;
            --container-bg: #ffffff;
            --text-color: #333;
            --heading-color: #2c3e50;
            --border-color: #e0e0e0;
            --card-bg: #fdfdfd;
            --card-border: #eee;
            --label-color: #666;
            --value-color: #333;
            --profile-border: #007bff;
            --amazing-btn-bg-start: #007bff;
            --amazing-btn-bg-end: #0056b3;
            --amazing-btn-hover-bg-start: #0056b3;
            --amazing-btn-hover-bg-end: #007bff;
            --status-valid-color: #28a745;
            --status-expired-color: #dc3545;
            --status-warning-color: #ffc107; /* لون جديد للحالة التحذيرية */
            --switch-slider-bg: #ccc;
            --switch-slider-checked-bg: #2196F3;
            --switch-slider-before-bg: #fff;
        }

        /* متغيرات الوضع الداكن */
        body.dark-mode {
            --body-bg: #2c2c2c;
            --container-bg: #3c3c3c;
            --text-color: #e0e0e0;
            --heading-color: #f5f5f5;
            --border-color: #555;
            --card-bg: #4a4a4a;
            --card-border: #666;
            --label-color: #bbb;
            --value-color: #e0e0e0;
            --profile-border: #2196F3;
            --amazing-btn-bg-start: #0056b3;
            --amazing-btn-bg-end: #007bff;
            --amazing-btn-hover-bg-start: #007bff;
            --amazing-btn-hover-bg-end: #0056b3;
            --status-valid-color: #2ecc71;
            --status-expired-color: #dc3545;
            --status-warning-color: #e0a800;
            --switch-slider-bg: #555;
            --switch-slider-checked-bg: #0b7dda;
            --switch-slider-before-bg: #fff;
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
            max-width: 900px;
            margin: 40px auto;
            background-color: var(--container-bg);
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-color);
            transition: background-color 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
            position: relative; /* لتحديد موقع زر تبديل الوضع */
        }
        .page-header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 25px;
            border-bottom: 2px solid var(--border-color);
            transition: border-color 0.3s ease;
        }
        .page-header h1 {
            color: var(--heading-color);
            font-size: 2.8em;
            margin: 0;
            font-weight: 700;
            transition: color 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }
        .page-header h1 .fas {
            color: var(--profile-border);
            font-size: 1.2em;
        }

        /* صورة الموظف */
        .profile-picture-container {
            text-align: center;
            margin-bottom: 30px;
            position: relative;
        }
        .profile-picture {
            width: 180px;
            height: 180px;
            border-radius: 50%;
            object-fit: cover;
            border: 6px solid var(--profile-border);
            box-shadow: 0 0 0 10px rgba(0, 123, 255, 0.1), 0 8px 20px rgba(0, 0, 0, 0.2);
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .profile-picture:hover {
            transform: scale(1.03);
        }
        /* تأثيرات الإضاءة على الصورة عند التحويم */
        .profile-picture-container::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 200px;
            height: 200px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(0, 123, 255, 0.3) 0%, transparent 70%);
            opacity: 0;
            transition: opacity 0.3s ease-in-out;
            z-index: 0;
        }
        .profile-picture-container:hover::before {
            opacity: 1;
        }
        .profile-picture {
            position: relative;
            z-index: 1;
        }

        /* تفاصيل الموظف */
        .employee-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        .detail-card {
            background-color: var(--card-bg);
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--card-border);
            transition: background-color 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .detail-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }
        .detail-card label {
            font-weight: 600;
            color: var(--label-color);
            font-size: 0.95em;
            display: block;
            margin-bottom: 5px;
            transition: color 0.3s ease;
        }
        .detail-card p {
            margin: 0;
            font-size: 1.1em;
            color: var(--value-color);
            transition: color 0.3s ease;
        }
        .detail-card p.status-valid { color: var(--status-valid-color); font-weight: bold; }
        .detail-card p.status-expired { color: var(--status-expired-color); font-weight: bold; }
        .detail-card p.status-unknown { color: var(--status-unknown-color); font-style: italic; }
        .detail-card p.status-warning { color: var(--status-warning-color); font-weight: bold; } /* لون جديد */


        /* أزرار الإجراءات */
        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 30px;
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
        .btn-edit {
            background: linear-gradient(135deg, #2ecc71, #27ae60); /* أخضر للتعديل */
        }
        .btn-edit:hover {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
        }
        .btn-back {
            background: linear-gradient(135deg, #6c757d, #5a6268); /* رمادي للعودة */
        }
        .btn-back:hover {
            background: linear-gradient(135deg, #5a6268, #6c757d);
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
            color: var(--profile-border);
        }
        body:not(.dark-mode) .theme-switch-wrapper .fa-moon {
            color: var(--profile-border);
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .container {
                margin: 20px;
                padding: 20px;
            }
            .page-header h1 {
                font-size: 2.2em;
            }
            .employee-details {
                grid-template-columns: 1fr;
            }
            .action-buttons {
                flex-direction: column;
                gap: 15px;
            }
            .amazing-button {
                width: 100%;
                padding: 15px 25px;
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
            <h1><i class="fas fa-id-card-alt"></i> استمارة بيانات الموظف</h1>
        </header>

        <div class="theme-switch-wrapper">
            <i class="fas fa-sun"></i>
            <label class="theme-switch" for="checkbox">
                <input type="checkbox" id="checkbox" />
                <div class="slider round"></div>
            </label>
            <i class="fas fa-moon"></i>
        </div>

        <?php if ($employee) : ?>
            <div class="profile-picture-container">
                <img src="<?php echo htmlspecialchars($profile_image_path); ?>" alt=" الموظف" class="profile-picture">
            </div>

            <div class="employee-details">
                <div class="detail-card">
                    <label>الاسم الكامل:</label>
                    <p><?php echo htmlspecialchars($employee['full_name']); ?></p>
                </div>
                <div class="detail-card">
                    <label>الجنسية:</label>
                    <p><?php echo htmlspecialchars($employee['nationality']); ?></p>
                </div>
                <div class="detail-card">
                    <label>رقم الهاتف:</label>
                    <p><?php echo htmlspecialchars($employee['phone_number']); ?></p>
                </div>
                <div class="detail-card">
                    <label>الديانة:</label>
                    <p><?php echo htmlspecialchars($employee['religion']); ?></p>
                </div>
                
                <?php if (!$is_general_manager): // إخفاء هذه الحقول إذا كان المدير العام ?>
                    <div class="detail-card">
                        <label>الراتب:</label>
                        <p><?php echo number_format($employee['salary'], 2); ?> ريال</p>
                    </div>
                    <div class="detail-card">
                        <label>آخر تاريخ إجازة:</label>
                        <p><?php echo htmlspecialchars($employee['last_vacation_date'] && $employee['last_vacation_date'] !== '0000-00-00' ? $employee['last_vacation_date'] : 'غير محدد'); ?></p>
                    </div>
                    <div class="detail-card">
                        <label>رقم الإقامة:</label>
                        <p><?php echo htmlspecialchars($employee['iqama_number']); ?></p>
                    </div>
                    <div class="detail-card">
                        <label>تاريخ انتهاء الإقامة:</label>
                        <p><?php echo htmlspecialchars($employee['iqama_expiry_date'] && $employee['iqama_expiry_date'] !== '0000-00-00' ? $employee['iqama_expiry_date'] : 'غير محدد'); ?></p>
                    </div>
                    <div class="detail-card">
                        <label>حالة الإقامة:</label>
                        <?php $iqama_status = getExpiryStatus($employee["iqama_expiry_date"]); ?>
                        <p class="<?php echo $iqama_status['class']; ?>"><?php echo $iqama_status['status']; ?></p>
                    </div>
                    <div class="detail-card">
                        <label>تاريخ صدور التأشيرة:</label>
                        <p><?php echo htmlspecialchars($employee['visa_issue_date'] && $employee['visa_issue_date'] !== '0000-00-00' ? $employee['visa_issue_date'] : 'غير محدد'); ?></p>
                    </div>
                    <div class="detail-card">
                        <label>تاريخ انتهاء التأشيرة:</label>
                        <p><?php echo htmlspecialchars($employee['visa_expiry_date'] && $employee['visa_expiry_date'] !== '0000-00-00' ? $employee['visa_expiry_date'] : 'غير محدد'); ?></p>
                    </div>
                    <div class="detail-card">
                        <label>حالة التأشيرة:</label>
                        <?php $visa_status = getExpiryStatus($employee["visa_expiry_date"]); ?>
                        <p class="<?php echo $visa_status['class']; ?>"><?php echo $visa_status['status']; ?></p>
                    </div>
                    <div class="detail-card">
                        <label>فئة العمل:</label>
                        <p><?php echo htmlspecialchars($employee['labor_category']); ?></p>
                    </div>
                    <div class="detail-card">
                        <label>مكان التواجد:</label>
                        <p><?php echo htmlspecialchars($employee['presence_location'] ?? 'غير محدد'); ?></p>
                    </div>
                    <div class="detail-card">
                        <label>حالة التواجد:</label>
                        <p><?php echo htmlspecialchars($employee['presence_status']); ?></p>
                    </div>
                    <div class="detail-card">
                        <label>تاريخ التعيين:</label>
                        <p><?php echo htmlspecialchars($employee['hire_date'] && $employee['hire_date'] !== '0000-00-00' ? $employee['hire_date'] : 'غير محدد'); ?></p>
                    </div>
                    <div class="detail-card">
                        <label>رقم الحساب البنكي:</label>
                        <p><?php echo htmlspecialchars($employee['bank_account_number']); ?></p>
                    </div>
                    <div class="detail-card">
                        <label>الكفالة</label>
                        <p><?php echo htmlspecialchars($employee['branch_affiliation'] ?? 'غير محدد'); ?></p>
                    </div>
                <?php endif; ?>

                <div class="detail-card">
                    <label>رقم الجواز:</label>
                    <p><?php echo htmlspecialchars($employee['passport_number']); ?></p>
                </div>
                <div class="detail-card">
                    <label>تاريخ انتهاء الجواز:</label>
                    <p><?php echo htmlspecialchars($employee['passport_expiry_date'] && $employee['passport_expiry_date'] !== '0000-00-00' ? $employee['passport_expiry_date'] : 'غير محدد'); ?></p>
                </div>
                <div class="detail-card">
                    <label>الكود الوظيفي:</label>
                    <p><?php echo htmlspecialchars($employee['employee_access_code'] ?? 'لا يوجد'); ?></p>
                </div>
            </div>

            <div class="action-buttons">
                <a href="edit_employee.php?id=<?php echo htmlspecialchars($employee['id']); ?>" class="amazing-button btn-edit">
                    <i class="fas fa-edit"></i> <span>تعديل بيانات الموظف</span>
                </a>
                <button class="amazing-button btn-back" onclick="location.href='employees_db.php'">
                    <i class="fas fa-arrow-right-from-bracket"></i> <span>العودة لقائمة الموظفين</span>
                </button>
            </div>
        <?php endif; ?>

    </div>

    <script>
        // كود JavaScript لوظيفة الوضع الداكن/الفاتح (تم تضمينه ليعمل في هذه الصفحة أيضًا)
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
    </script>
</body>
</html>
