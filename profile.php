<?php
session_start();
include("dbconnect.php");

// التحقق مما إذا كان المستخدم مسجلاً الدخول (عبر employee_access_code)
if (!isset($_SESSION['employee_access_code'])) {
    header("Location: login.php"); // إعادة التوجيه لصفحة تسجيل الدخول إذا لم يكن مسجلاً الدخول
    exit();
}

$access_code = $_SESSION['employee_access_code'];

// استخدام Prepared Statement لجلب بيانات الموظف بناءً على رمز الوصول
$stmt = $conn->prepare("SELECT * FROM employees WHERE employee_access_code = ?");
if ($stmt === false) {
    echo "خطأ في تهيئة الاستعلام: " . htmlspecialchars($conn->error);
    exit();
}
$stmt->bind_param("s", $access_code);
$stmt->execute();
$result = $stmt->get_result();

// التحقق مما إذا تم العثور على بيانات الموظف
if ($result->num_rows === 0) {
    echo "لم يتم العثور على بيانات الموظف.";
    exit();
}

$row = $result->fetch_assoc();
$stmt->close(); // إغلاق الـ statement

// بناء مسار الصورة الشخصية
// إذا كان حقل 'employee_photo' غير فارغ، استخدم المسار الكامل للصورة المحملة
// وإلا، استخدم صورة افتراضية
// تم تعديل المسار هنا ليصبح 'uploads/profile_pictures/'
// وتأكدنا من إزالة أي شرطة مائلة بادئة من اسم الملف المخزن في قاعدة البيانات
$employee_photo_filename = ltrim($row['employee_photo'] ?? '', '/');
$profile_picture = !empty($employee_photo_filename) ? "uploads/profile_pictures/" . $employee_photo_filename : "uploads/profile_pictures/no_image.png";

// إغلاق الاتصال بقاعدة البيانات
$conn->close();
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ملف الموظف - عرض إسلامي</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Scheherazade+New:wght@400;700&family=Noto+Naskh+Arabic:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4CAF50; /* أخضر إسلامي */
            --secondary-color: #00796B; /* تركواز داكن */
            --background-light: #fdfdfd;
            --background-dark: #eee;
            --text-color-dark: #333;
            --text-color-light: #555;
            --border-color: #e0e0e0;
            --card-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            --header-bg: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            --button-hover-bg: #43A047;
            --font-amiri: 'Amiri', serif;
            --font-scheherazade: 'Scheherazade New', serif;
            --font-noto-naskh: 'Noto Naskh Arabic', serif;
            --font-cairo: 'Cairo', sans-serif; /* Fallback for general text */
        }

        body {
            font-family: var(--font-cairo), sans-serif;
            background: var(--background-dark);
            margin: 0;
            padding: 0;
            direction: rtl;
            text-align: right;
            line-height: 1.6;
            color: var(--text-color-dark);
        }

        .profile-container {
            width: 90%;
            max-width: 950px;
            margin: 40px auto;
            background: var(--background-light);
            padding: 35px 45px;
            border-radius: 18px;
            box-shadow: var(--card-shadow);
            overflow: hidden; /* For any internal floats or margins */
        }

        .profile-header {
            text-align: center;
            margin-bottom: 35px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--border-color);
            position: relative;
        }

        .profile-header::after {
            content: '';
            position: absolute;
            bottom: -2px;
            right: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: var(--primary-color);
            border-radius: 2px;
        }

        .profile-header img {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            border: 5px solid var(--primary-color);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            transition: transform 0.3s ease-in-out;
        }
        .profile-header img:hover {
            transform: scale(1.05) rotate(2deg);
        }

        .profile-header h2 {
            font-family: var(--font-noto-naskh), serif; /* خط للأسماء */
            font-size: 3em; /* حجم أكبر لاسم الموظف */
            color: var(--secondary-color);
            margin: 10px 0 10px;
            line-height: 1.3;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.05);
        }

        .profile-header p {
            font-size: 1.1em;
            color: var(--text-color-light);
            margin-top: 10px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .info-card {
            background: #ffffff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 15px;
            border: 1px solid var(--border-color);
        }

        .info-card i {
            font-size: 1.8em;
            color: var(--primary-color);
            min-width: 40px; /* Ensure icon has consistent space */
            text-align: center;
        }

        .info-card .info-details {
            flex-grow: 1;
        }

        .info-card .label {
            display: block;
            font-weight: 600;
            color: var(--text-color-dark);
            margin-bottom: 5px;
            font-size: 0.95em;
        }

        .info-card .value {
            font-size: 1.1em;
            color: var(--text-color-light);
        }

        .back-button {
            display: block; /* Make it a block element to center */
            width: fit-content;
            margin: 30px auto 0; /* Center horizontally */
            padding: 14px 30px;
            background: var(--header-bg);
            color: white;
            border-radius: 50px; /* Pill shape */
            text-decoration: none;
            font-size: 1.1em;
            font-weight: 600;
            transition: background 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .back-button:hover {
            background: var(--button-hover-bg);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .profile-container {
                margin: 20px auto;
                padding: 25px 30px;
            }
            .info-grid {
                grid-template-columns: 1fr; /* Stack cards on smaller screens */
            }
            .profile-header h2 {
                font-size: 2.2em;
            }
            .profile-header img {
                width: 120px;
                height: 120px;
            }
        }

        @media (max-width: 480px) {
            .profile-container {
                padding: 20px;
            }
            .profile-header h2 {
                font-size: 1.8em;
            }
            .info-card {
                flex-direction: column; /* Stack icon and text */
                text-align: center;
            }
            .info-card i {
                margin-bottom: 10px;
            }
        }
    </style>
</head>
<body>

<div class="profile-container">
    <div class="profile-header">
        <!-- Image of employee profile picture -->
  
        <h2><?php echo htmlspecialchars($row['full_name']); ?></h2>
        <p>الوظيفة: <?php echo htmlspecialchars($row['current_profession']); ?></p>
    </div>

    <div class="info-grid">
        <div class="info-card">
            <i class="fas fa-flag"></i>
            <div class="info-details">
                <span class="label">الجنسية:</span>
                <span class="value"><?php echo htmlspecialchars($row['nationality']); ?></span>
            </div>
        </div>

        <div class="info-card">
            <i class="fas fa-id-card"></i>
            <div class="info-details">
                <span class="label">رقم الإقامة:</span>
                <span class="value"><?php echo htmlspecialchars($row['iqama_number']); ?></span>
            </div>
        </div>

        <div class="info-card">
            <i class="fas fa-calendar-alt"></i>
            <div class="info-details">
                <span class="label">تاريخ انتهاء الإقامة:</span>
                <span class="value"><?php echo htmlspecialchars($row['iqama_expiry_date']); ?></span>
            </div>
        </div>

        <div class="info-card">
            <i class="fas fa-passport"></i>
            <div class="info-details">
                <span class="label">رقم الجواز:</span>
                <span class="value"><?php echo htmlspecialchars($row['passport_number']); ?></span>
            </div>
        </div>

        <div class="info-card">
            <i class="fas fa-calendar-check"></i>
            <div class="info-details">
                <span class="label">تاريخ انتهاء الجواز:</span>
                <span class="value"><?php echo htmlspecialchars($row['passport_expiry_date']); ?></span>
            </div>
        </div>
        
        <!-- New info card for Employee Category -->
        <div class="info-card">
            <i class="fas fa-briefcase"></i>
            <div class="info-details">
                <span class="label">فئة الموظف:</span>
                <span class="value"><?php echo htmlspecialchars($row['labor_category'] ?? 'غير محدد'); ?></span>
            </div>
        </div>

        <div class="info-card">
            <i class="fas fa-hand-holding-heart"></i>
            <div class="info-details">
                <span class="label">الديانة:</span>
                <span class="value"><?php echo htmlspecialchars($row['religion']); ?></span>
            </div>
        </div>

    

        <div class="info-card">
            <i class="fas fa-user-plus"></i>
            <div class="info-details">
                <span class="label">تاريخ التعيين:</span>
                <span class="value"><?php echo htmlspecialchars($row['hire_date']); ?></span>
            </div>
        </div>

        <div class="info-card">
            <i class="fas fa-map-marker-alt"></i>
            <div class="info-details">
                <span class="label">الموقع الحالي:</span>
                <span class="value"><?php echo htmlspecialchars($row['presence_location']); ?></span>
            </div>
        </div>

        <div class="info-card">
            <i class="fas fa-building"></i>
            <div class="info-details">
                <span class="label">الكفالة:</span>
                <span class="value"><?php echo htmlspecialchars($row['branch_affiliation']); ?></span>
            </div>
        </div>
    </div>

    <a href="dashboard_actions.php" class="back-button">
        <i class="fas fa-arrow-right"></i> رجوع للوحة التحكم
    </a>
</div>

</body>
</html>