<?php
session_start();
require_once 'dbconnect.php'; // تأكد من أن هذا المسار صحيح وأن dbconnect.php يستخدم 'car_db'

// التحقق مما إذا كان المستخدم مسجلاً الدخول أو لديه صلاحيات لإضافة سيارة
// (افترض وجود صفحة login.php ونظام إدارة جلسات)
if (!isset($_SESSION['user_id'])) {
    // يمكنك تعديل هذا التوجيه ليتناسب مع هيكل مشروعك
    // header("Location: login.php");
    // exit();
}

$message = ""; // رسالة لعرض حالة الإرسال (نجاح/فشل)

// معالجة بيانات النموذج عند الإرسال
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // التحقق من أن الاتصال بقاعدة البيانات ناجح
    if (!$conn) {
        $message = "<div class='alert error'><i class='fas fa-times-circle'></i> خطأ في الاتصال بقاعدة البيانات. الرجاء المحاولة لاحقاً.</div>";
    } else {
        // جلب البيانات من النموذج
        // استخدام isset() مع عامل الدمج null (??) للتعامل مع الحقول غير الموجودة
        $owner_id_number = $_POST['owner_id_number'] ?? '';
         $owner_name = $_POST['owner_name'] ?? ''; 
        $car_type = $_POST['car_type'] ?? '';
        $car_model = $_POST['car_model'] ?? '';
        $car_color = $_POST['car_color'] ?? ''; // اللون الجديد
        $vehicle_category = $_POST['vehicle_category'] ?? '';
        $serial_number = $_POST['serial_number'] ?? '';
        $chassis_number = $_POST['chassis_number'] ?? '';
        $vehicle_trim = $_POST['vehicle_trim'] ?? ''; // مستوى التجهيز
        $plate_number = $_POST['plate_number'] ?? '';
        $plate_letters_ar = $_POST['plate_letters_ar'] ?? ''; // حروف اللوحة عربي
        $plate_letters_en = $_POST['plate_letters_en'] ?? ''; // حروف اللوحة إنجليزي
        $license_expiry_date = $_POST['license_expiry_date'] ?? ''; // تاريخ انتهاء رخصة السير
        $insurance_expiry_date = $_POST['insurance_expiry_date'] ?? '';
        $inspection_expiry_date = $_POST['inspection_expiry_date'] ?? ''; // تاريخ انتهاء الفحص

        // *** تم إزالة التحقق من أن جميع الحقول المطلوبة ليست فارغة هنا ***

        // استخدام المعاملات المجهزة (Prepared Statements) لمنع حقن SQL
        // هذه هي الطريقة الأكثر أمانًا
        $stmt = $conn->prepare("INSERT INTO car_db (
                                        owner_id_number,owner_name, car_type, car_model, car_color, vehicle_category,
                                        serial_number, chassis_number, vehicle_trim, plate_number,
                                        plate_letters_ar, plate_letters_en, license_expiry_date,
                                        insurance_expiry_date, inspection_expiry_date, created_at
                                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");

        if ($stmt === false) {
            $message = "<div class='alert error'><i class='fas fa-times-circle'></i> خطأ في تهيئة الاستعلام: " . $conn->error . "</div>";
        } else {
            // "isssssssssssss" -> i لـ owner_id_number، والباقي s للنصوص والتواريخ
            $stmt->bind_param("issssssssssssss",
                $owner_id_number,
                 $owner_name,
                $car_type,
                $car_model,
                $car_color,
                $vehicle_category,
                $serial_number,
                $chassis_number,
                $vehicle_trim,
                $plate_number,
                $plate_letters_ar,
                $plate_letters_en,
                $license_expiry_date,
                $insurance_expiry_date,
                $inspection_expiry_date
            );

            if ($stmt->execute()) {
                $message = "<div class='alert success'><i class='fas fa-check-circle'></i> تم إدخال بيانات السيارة بنجاح!</div>";
                // يمكنك مسح حقول النموذج بعد الإرسال الناجح إذا أردت
                // echo "<script>document.getElementById('carDataForm').reset();</script>";
            } else {
                $message = "<div class='alert error'><i class='fas fa-times-circle'></i> خطأ في إدخال البيانات: " . $stmt->error . "</div>";
            }
            $stmt->close();
        }
    }
}

// إغلاق الاتصال بقاعدة البيانات (فقط إذا لم يكن الاتصال قد فشل)
if ($conn && $conn->ping()) { // التحقق من أن الاتصال لا يزال مفتوحاً ونشطاً
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
         <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <title>إدخال بيانات سيارة جديدة</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* تعريف متغيرات CSS للألوان - الوضع الفاتح الافتراضي */
        :root {
            --body-bg: #f0f2f5;
            --container-bg: #ffffff;
            --text-color: #333;
            --heading-color: #2c3e50;
            --border-color: #ccc;
            --input-bg: #fff;
            --input-focus-shadow: rgba(52, 152, 219, 0.25);
            --icon-color: #888;
            --button-back-bg: #95a5a6;
            --button-back-hover-bg: #7f8c8d;
            --btn-submit-bg: linear-gradient(45deg, #2ecc71, #27ae60);
            --btn-submit-hover-bg: linear-gradient(45deg, #27ae60, #2ecc71);
            --btn-reset-bg: linear-gradient(45deg, #e74c3c, #c0392b);
            --btn-reset-hover-bg: linear-gradient(45deg, #c0392b, #e74c3c);
            --alert-success-bg: #d4edda;
            --alert-success-color: #155724;
            --alert-success-border: #c3e6cb;
            --alert-error-bg: #f8d7da;
            --alert-error-color: #721c24;
            --alert-error-border: #f5c6cb;
            --switch-slider-bg: #ccc;
            --switch-slider-checked-bg: #2196F3;
            --switch-slider-before-bg: #fff;
            --disabled-bg: #e9ecef;
            --disabled-color: #6c757d;
            --disabled-border: #ced4da;
        }

        /* متغيرات الوضع الداكن */
        body.dark-mode {
            --body-bg: #2c2c2c;
            --container-bg: #3c3c3c;
            --text-color: #e0e0e0;
            --heading-color: #f5f5f5;
            --border-color: #555;
            --input-bg: #4a4a4a;
            --input-focus-shadow: rgba(52, 152, 219, 0.4);
            --icon-color: #bbb;
            --button-back-bg: #555;
            --button-back-hover-bg: #666;
            --btn-submit-bg: linear-gradient(45deg, #27ae60, #2ecc71);
            --btn-submit-hover-bg: linear-gradient(45deg, #2ecc71, #27ae60);
            --btn-reset-bg: linear-gradient(45deg, #c0392b, #e74c3c);
            --btn-reset-hover-bg: linear-gradient(45deg, #e74c3c, #c0392b);
            --alert-success-bg: #28a745;
            --alert-success-color: #fff;
            --alert-success-border: #218838;
            --alert-error-bg: #dc3545;
            --alert-error-color: #fff;
            --alert-error-border: #bd2130;
            --switch-slider-bg: #555;
            --switch-slider-checked-bg: #0b7dda;
            --switch-slider-before-bg: #fff;
            --disabled-bg: #5a5a5a;
            --disabled-color: #a0a0a0;
            --disabled-border: #777;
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

        h2 {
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

        h2::after {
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
        h2 .fas {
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
        .alert.success {
            background-color: var(--alert-success-bg);
            color: var(--alert-success-color);
            border: 1px solid var(--alert-success-border);
        }
        .alert.error {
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
            color: var(--text-color);
            font-weight: 600;
            font-size: 0.95em;
            transition: color 0.3s ease;
        }

        .form-group input[type="text"],
        .form-group input[type="number"],
        .form-group input[type="date"], /* إضافة type="date" هنا */
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px 12px 45px; /* مساحة للأيقونة */
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 1em;
            color: var(--text-color);
            background-color: var(--input-bg);
            transition: border-color 0.3s ease, box-shadow 0.3s ease, background-color 0.3s ease, color 0.3s ease;
            box-sizing: border-box;
        }
        .form-group input[type="text"]:focus,
        .form-group input[type="number"]:focus,
        .form-group input[type="date"]:focus, /* إضافة type="date" هنا */
        .form-group textarea:focus,
        .form-group select:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 3px var(--input-focus-shadow);
            outline: none;
        }

        /* أنماط الحقول المعطلة */
        .form-group input:disabled,
        .form-group select:disabled,
        .form-group textarea:disabled {
            background-color: var(--disabled-bg);
            color: var(--disabled-color);
            border-color: var(--disabled-border);
            cursor: not-allowed;
            opacity: 0.8;
        }

        .form-group .icon {
            position: absolute;
            left: 15px;
            top: 50%; /* ضبط الموضع الرأسي للأيقونة */
            transform: translateY(-50%);
            color: var(--icon-color);
            font-size: 1.1em;
            pointer-events: none;
            transition: color 0.3s ease;
        }
        /* تعديل لموضع الأيقونة في textarea */
        .form-group textarea + .icon {
            top: 15px; /* موضع الأيقونة في مربع النص */
            transform: none;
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
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease, opacity 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
            color: white;
            min-width: 180px;
        }

        .btn:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            box-shadow: none;
        }

        .btn-submit {
            background: var(--btn-submit-bg);
        }
        .btn-submit:hover {
            background: var(--btn-submit-hover-bg);
        }

        .btn-reset {
            background: var(--btn-reset-bg);
        }
        .btn-reset:hover {
            background: var(--btn-reset-hover-bg);
        }

        /* زر الرجوع للخلف */
        .back-button {
            position: absolute;
            top: 25px;
            right: 25px;
            background-color: var(--button-back-bg);
            color: white;
            padding: 10px 18px;
            border-radius: 50px;
            text-decoration: none;
            font-size: 1em;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.3s ease, transform 0.2s ease;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .back-button:hover {
            background-color: var(--button-back-hover-bg);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.15);
        }
        .back-button i {
            font-size: 1.1em;
        }

        /* زر تبديل الوضع */
        .theme-switch-wrapper {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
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
            color: var(--icon-color);
        }
        body:not(.dark-mode) .theme-switch-wrapper .fa-moon {
            color: var(--icon-color);
        }

        /* التجاوبية (Responsive Design) */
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
            h2 {
                font-size: 2em;
            }
        }
    </style>
</head>
<body>

    <div class="container">
        <a href="cars_dashboard.php" class="back-button">
            <i class="fas fa-arrow-right"></i>
            <span>العودة</span>
        </a>

        <div class="theme-switch-wrapper">
            <i class="fas fa-sun"></i>
            <label class="theme-switch" for="checkbox">
                <input type="checkbox" id="checkbox" />
                <div class="slider round"></div>
            </label>
            <i class="fas fa-moon"></i>
        </div>

        <h2>إدخال بيانات سيارة <i class="fas fa-car"></i></h2>

        <?php echo $message; // عرض رسالة النجاح أو الفشل ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" id="carDataForm">
            <div class="form-grid">
                     <div class="form-group">
                    <label for="owner_name">اسم المالك:</label>
                    <input type="text" id="owner_name" name="owner_name" placeholder="أدخل اسم المالك" value="<?php echo htmlspecialchars($_POST['owner_name'] ?? ''); ?>">
                    <i class="fas fa-user icon"></i>
                         </div>
                <div class="form-group">
                    <label for="owner_id_number">رقم هوية المالك:</label>
                    <input type="text" id="owner_id_number" name="owner_id_number" placeholder="أدخل رقم هوية المالك">
                    <i class="fas fa-id-card icon"></i>
                </div>

                <div class="form-group">
                    <label for="car_type">نوع السيارة:</label>
                    <input type="text" id="car_type" name="car_type" placeholder="مثال: تويوتا، فورد">
                    <i class="fas fa-car-side icon"></i>
                </div>

                <div class="form-group">
                    <label for="car_model">طراز السيارة:</label>
                    <input type="text" id="car_model" name="car_model" placeholder="مثال: كامري، فورد إف-150">
                    <i class="fas fa-grip-horizontal icon"></i>
                </div>
                
                <div class="form-group">
                    <label for="car_color">لون السيارة:</label>
                    <select id="car_color" name="car_color">
                        <option value="">اختر لونًا</option>
                        <option value="أبيض">أبيض</option>
                        <option value="أسود">أسود</option>
                        <option value="فضي">فضي</option>
                        <option value="رمادي">رمادي</option>
                        <option value="أحمر">أحمر</option>
                        <option value="أزرق">أزرق</option>
                        <option value="أخضر">أخضر</option>
                        <option value="ذهبي">ذهبي</option>
                        <option value="بني">بني</option>
                        <option value="أصفر">أصفر</option>
                        <option value="برتقالي">برتقالي</option>
                        <option value="بيج">بيج</option>
                        <option value="آخر">آخر</option>
                    </select>
                    <i class="fas fa-palette icon"></i> </div>

                <div class="form-group">
                    <label for="vehicle_category">نوع التسجيل</label>
                    <input type="text" id="vehicle_category" name="vehicle_category" placeholder="مثال: سيدان، SUV، شاحنة">
                    <i class="fas fa-car-alt icon"></i>
                </div>

                <div class="form-group">
                    <label for="serial_number">رقم التسلسل:</label>
                    <input type="text" id="serial_number" name="serial_number" placeholder="أدخل رقم التسلسل الفريد">
                    <i class="fas fa-barcode icon"></i>
                </div>
                
                <div class="form-group">
                    <label for="chassis_number">رقم الشاسيه (VIN):</label>
                    <input type="text" id="chassis_number" name="chassis_number" placeholder="أدخل رقم الشاسيه كاملاً">
                    <i class="fas fa-truck-monster icon"></i>
                </div>

                <div class="form-group">
                    <label for="plate_number">رقم اللوحة:</label>
                    <input type="text" id="plate_number" name="plate_number" placeholder="مثال: 1234">
                    <i class="fas fa-registered icon"></i>
                </div>

                <div class="form-group">
                    <label for="plate_letters_ar">حروف اللوحة (عربي):</label>
                    <input type="text" id="plate_letters_ar" name="plate_letters_ar" placeholder="مثال: أ ب ج">
                    <i class="fas fa-font icon"></i>
                </div>

                <div class="form-group">
                    <label for="plate_letters_en">حروف اللوحة (إنجليزي):</label>
                    <input type="text" id="plate_letters_en" name="plate_letters_en" placeholder="مثال: ABC">
                    <i class="fas fa-text-width icon"></i>
                </div>

                <div class="form-group">
                    <label for="license_expiry_date">تاريخ انتهاء رخصة السير:</label>
                    <input type="date" id="license_expiry_date" name="license_expiry_date">
                    <i class="fas fa-calendar-alt icon"></i>
                </div>

                <div class="form-group">
                    <label for="insurance_expiry_date">تاريخ انتهاء التأمين:</label>
                    <input type="date" id="insurance_expiry_date" name="insurance_expiry_date">
                    <i class="fas fa-file-invoice-dollar icon"></i>
                </div>

                <div class="form-group">
                    <label for="inspection_expiry_date">تاريخ انتهاء الفحص:</label>
                    <input type="date" id="inspection_expiry_date" name="inspection_expiry_date">
                    <i class="fas fa-clipboard-list icon"></i>
                </div>
                
            </div>

            <div class="button-group">
                <button type="submit" class="btn btn-submit" id="submitBtn"><i class="fas fa-save"></i> حفظ البيانات</button>
                <button type="reset" class="btn btn-reset"><i class="fas fa-eraser"></i> مسح الحقول</button>
            </div>
        </form>
    </div>

    <script>
        // كود JavaScript لوظيفة الوضع الداكن/الفاتح (تم نقله بالكامل كما كان)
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

        // ==========================================================
        // كود JavaScript للتحقق من صحة النموذج وتمكين/تعطيل زر الإرسال
        const submitBtn = document.getElementById('submitBtn');

        // *** تم تعديل هذه الدالة لتمكين زر الإرسال دائمًا ***
        function checkFormValidity() {
            submitBtn.disabled = false; // دائمًا تمكين زر الإرسال
        }

        // تفعيل حالة الزر عند تحميل الصفحة
        window.addEventListener('DOMContentLoaded', () => {
            checkFormValidity();
        });

        // لا داعي لمراقبة التغييرات في الحقول لتمكين الزر، لأنه سيبقى ممكناً دائمًا
    </script>
</body>
</html>