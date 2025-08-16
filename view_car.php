<?php
session_start();
require_once 'dbconnect.php'; // تأكد من أن هذا المسار صحيح

// التحقق من وجود معرف السيارة (ID) في الرابط
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: cars_dashboard.php"); // العودة إلى لوحة القيادة إذا لم يتم توفير معرف صالح
    exit();
}

$car_id = $_GET['id'];
$car_data = null;
$message = "";

// التحقق من أن الاتصال بقاعدة البيانات ناجح
if (!$conn) {
    $message = "<div class='alert error'><i class='fas fa-times-circle'></i> خطأ في الاتصال بقاعدة البيانات. الرجاء المحاولة لاحقاً.</div>";
} else {
    // استعلام لجلب بيانات السيارة بالاعتماد على الـ ID
    $stmt = $conn->prepare("SELECT
                                id, owner_id_number, owner_name, car_type, car_model, car_color,
                                vehicle_category, serial_number, chassis_number, vehicle_trim,
                                plate_number, plate_letters_ar, plate_letters_en,
                                license_expiry_date, insurance_expiry_date, inspection_expiry_date,
                                license_file, insurance_file, inspection_file, operation_card_file, other_file,
                                created_at
                            FROM car_db
                            WHERE id = ?");

    if ($stmt === false) {
        $message = "<div class='alert error'><i class='fas fa-times-circle'></i> خطأ في تهيئة الاستعلام: " . $conn->error . "</div>";
    } else {
        $stmt->bind_param("i", $car_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $car_data = $result->fetch_assoc();
        } else {
            $message = "<div class='alert error'><i class='fas fa-exclamation-triangle'></i> لم يتم العثور على السيارة المطلوبة.</div>";
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>عرض تفاصيل السيارة</title>
          <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #f0f2f5;
            color: #333;
        }
        .container {
            max-width: 1000px;
        }
        .card {
            background-color: #fff;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .info-label {
            font-weight: bold;
            color: #555;
        }
        .info-value {
            color: #333;
        }
        .btn {
            padding: 12px 24px;
            border-radius: 9999px;
            font-weight: 700;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
        }
        .btn-primary {
            background-color: #1f2937;
            color: white;
        }
        .btn-primary:hover {
            background-color: #374151;
        }
        .btn-cancel {
            background-color: #ef4444;
            color: white;
        }
        .btn-cancel:hover {
            background-color: #dc2626;
        }
        .alert {
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            font-weight: 700;
        }
        .alert.error {
            background-color: #fecaca;
            color: #b91c1c;
        }
        .alert.success {
            background-color: #d1fae5;
            color: #065f46;
        }
        .alert i {
            margin-left: 0.5rem;
        }
        .dark-mode {
            background-color: #1a202c;
            color: #e2e8f0;
        }
        .dark-mode .card {
            background-color: #2d3748;
            box-shadow: 0 4px 12px rgba(0,0,0,0.4);
        }
        .dark-mode .info-label {
            color: #cbd5e0;
        }
        .dark-mode .info-value {
            color: #e2e8f0;
        }
        .toggle-switch-container {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 100;
        }
        .toggle-switch-container label {
            width: 60px;
            height: 34px;
            display: block;
            position: relative;
            cursor: pointer;
        }
        .toggle-switch-container input[type="checkbox"] {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .slider {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }
        .slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            -webkit-transition: .4s;
            transition: .4s;
            border-radius: 50%;
        }
        input:checked + .slider {
            background-color: #2196F3;
        }
        input:checked + .slider:before {
            transform: translateX(26px);
        }
    </style>
</head>
<body class="p-8">
    <div class="toggle-switch-container">
        <label>
            <input type="checkbox" id="checkbox">
            <span class="slider"></span>
        </label>
    </div>
    <div class="container mx-auto p-6">
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-white-800">تفاصيل السيارة</h1>
        </div>

        <?php echo $message; ?>

        <?php if ($car_data): ?>
            <div class="card rounded-2xl p-8 mb-8">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <!-- تفاصيل السيارة -->
                   
                    <div class="p-4 rounded-xl">
                        <p class="info-label">اسم المالك:</p>
                        <span class="info-value"><?php echo htmlspecialchars($car_data['owner_name'] ?? 'غير محدد'); ?></span>
                    </div>
                    <div class="p-4 rounded-xl">
                        <p class="info-label">رقم هوية/إقامة المالك:</p>
                        <span class="info-value"><?php echo htmlspecialchars($car_data['owner_id_number'] ?? 'غير محدد'); ?></span>
                    </div>
                    <div class="p-4 rounded-xl">
                        <p class="info-label">نوع السيارة:</p>
                        <span class="info-value"><?php echo htmlspecialchars($car_data['car_type'] ?? 'غير محدد'); ?></span>
                    </div>
                    <div class="p-4 rounded-xl">
                        <p class="info-label">موديل السيارة:</p>
                        <span class="info-value"><?php echo htmlspecialchars($car_data['car_model'] ?? 'غير محدد'); ?></span>
                    </div>
                    <div class="p-4 rounded-xl">
                        <p class="info-label">لون السيارة:</p>
                        <span class="info-value"><?php echo htmlspecialchars($car_data['car_color'] ?? 'غير محدد'); ?></span>
                    </div>
                    <div class="p-4 rounded-xl">
                        <p class="info-label">فئة المركبة:</p>
                        <span class="info-value"><?php echo htmlspecialchars($car_data['vehicle_category'] ?? 'غير محدد'); ?></span>
                    </div>
                    <div class="p-4 rounded-xl">
                        <p class="info-label">الرقم التسلسلي:</p>
                        <span class="info-value"><?php echo htmlspecialchars($car_data['serial_number'] ?? 'غير محدد'); ?></span>
                    </div>
                    <div class="p-4 rounded-xl">
                        <p class="info-label">رقم الهيكل (الشاسيه):</p>
                        <span class="info-value"><?php echo htmlspecialchars($car_data['chassis_number'] ?? 'غير محدد'); ?></span>
                    </div>
                  
                    <div class="p-4 rounded-xl">
                        <p class="info-label">رقم اللوحة:</p>
                        <span class="info-value"><?php echo htmlspecialchars($car_data['plate_number'] ?? 'غير محدد'); ?></span>
                    </div>
                    <div class="p-4 rounded-xl">
                        <p class="info-label">حروف اللوحة (عربي):</p>
                        <span class="info-value"><?php echo htmlspecialchars($car_data['plate_letters_ar'] ?? 'غير محدد'); ?></span>
                    </div>
                    <div class="p-4 rounded-xl">
                        <p class="info-label">حروف اللوحة (إنجليزي):</p>
                        <span class="info-value"><?php echo htmlspecialchars($car_data['plate_letters_en'] ?? 'غير محدد'); ?></span>
                    </div>
                    <div class="p-4 rounded-xl">
                        <p class="info-label">تاريخ انتهاء الرخصة:</p>
                        <span class="info-value"><?php echo htmlspecialchars($car_data['license_expiry_date'] ?? 'غير محدد'); ?></span>
                    </div>
                    <div class="p-4 rounded-xl">
                        <p class="info-label">تاريخ انتهاء التأمين:</p>
                        <span class="info-value"><?php echo htmlspecialchars($car_data['insurance_expiry_date'] ?? 'غير محدد'); ?></span>
                    </div>
                    <div class="p-4 rounded-xl">
                        <p class="info-label">تاريخ انتهاء الفحص:</p>
                        <span class="info-value"><?php echo htmlspecialchars($car_data['inspection_expiry_date'] ?? 'غير محدد'); ?></span>
                    </div>
                    <div class="p-4 rounded-xl">
                        <p class="info-label">تاريخ الإضافة:</p>
                        <span class="info-value"><?php echo htmlspecialchars($car_data['created_at'] ?? 'غير محدد'); ?></span>
                    </div>
                </div>
            </div>

            <!-- قسم المرفقات -->
            <div class="card rounded-2xl p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-4">المرفقات</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- مرفق رخصة السير -->
                    <div class="flex items-center space-x-4 space-x-reverse">
                        <i class="fas fa-file-pdf text-red-500 text-2xl"></i>
                        <p class="info-label">رخصة السير:</p>
                        <?php if (!empty($car_data['license_file'])): ?>
                            <a href="uploads/car_attachments/<?php echo htmlspecialchars($car_data['license_file']); ?>" target="_blank" class="text-blue-600 hover:underline">
                                عرض المرفق
                            </a>
                        <?php else: ?>
                            <span class="info-value text-gray-500">غير متوفر</span>
                        <?php endif; ?>
                    </div>
                    <!-- مرفق التأمين -->
                    <div class="flex items-center space-x-4 space-x-reverse">
                        <i class="fas fa-file-pdf text-red-500 text-2xl"></i>
                        <p class="info-label">تأمين السيارة:</p>
                        <?php if (!empty($car_data['insurance_file'])): ?>
                            <a href="uploads/car_attachments/<?php echo htmlspecialchars($car_data['insurance_file']); ?>" target="_blank" class="text-blue-600 hover:underline">
                                عرض المرفق
                            </a>
                        <?php else: ?>
                            <span class="info-value text-gray-500">غير متوفر</span>
                        <?php endif; ?>
                    </div>
                    <!-- مرفق نموذج الفحص -->
                    <div class="flex items-center space-x-4 space-x-reverse">
                        <i class="fas fa-file-pdf text-red-500 text-2xl"></i>
                        <p class="info-label">نموذج الفحص:</p>
                        <?php if (!empty($car_data['inspection_file'])): ?>
                            <a href="uploads/car_attachments/<?php echo htmlspecialchars($car_data['inspection_file']); ?>" target="_blank" class="text-blue-600 hover:underline">
                                عرض المرفق
                            </a>
                        <?php else: ?>
                            <span class="info-value text-gray-500">غير متوفر</span>
                        <?php endif; ?>
                    </div>
                    <!-- مرفق بطاقة التشغيل -->
                    <div class="flex items-center space-x-4 space-x-reverse">
                        <i class="fas fa-file-pdf text-red-500 text-2xl"></i>
                        <p class="info-label">بطاقة التشغيل:</p>
                        <?php if (!empty($car_data['operation_card_file'])): ?>
                            <a href="uploads/car_attachments/<?php echo htmlspecialchars($car_data['operation_card_file']); ?>" target="_blank" class="text-blue-600 hover:underline">
                                عرض المرفق
                            </a>
                        <?php else: ?>
                            <span class="info-value text-gray-500">غير متوفر</span>
                        <?php endif; ?>
                    </div>
                    <!-- مرفق أخرى -->
                    <div class="flex items-center space-x-4 space-x-reverse">
                        <i class="fas fa-file-pdf text-red-500 text-2xl"></i>
                        <p class="info-label">مرفق أخرى:</p>
                        <?php if (!empty($car_data['other_file'])): ?>
                            <a href="uploads/car_attachments/<?php echo htmlspecialchars($car_data['other_file']); ?>" target="_blank" class="text-blue-600 hover:underline">
                                عرض المرفق
                            </a>
                        <?php else: ?>
                            <span class="info-value text-gray-500">غير متوفر</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="mt-8 text-center">
            <a href="cars_dashboard.php" class="inline-flex items-center px-6 py-3 bg-blue-600 text-white font-semibold rounded-full shadow-lg hover:bg-blue-700 transition-colors duration-300">
                <i class="fas fa-arrow-right-from-bracket ml-2"></i> العودة إلى لوحة تحكم السيارات
            </a>
        </div>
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
    </script>
</body>
</html>
