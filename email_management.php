<?php
// بدء الجلسة
session_start();

// تفعيل عرض الأخطاء للمساعدة في التصحيح أثناء التطوير
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// التحقق من تسجيل الدخول (باستخدام user_id كما اتفقنا سابقًا)
// وإذا كان المستخدم ليس 'مدير hr' أو 'المدير العام'، يتم إعادة توجيهه
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'مدير hr' && $_SESSION['role'] !== 'المدير العام')) {
    // يمكنك تعديل المسار هنا ليناسب صفحة وصول غير مصرح به إذا أردت
    header('Location: dashboard.php'); 
    exit();
}

// === للتحقق من قيم الجلسة (يمكنك حذف هذه الأسطر بعد التأكد من عمل الكود) ===
// echo "User ID: " . ($_SESSION['user_id'] ?? 'غير موجود') . "<br>";
// echo "Email: " . ($_SESSION['email'] ?? 'غير موجود') . "<br>";
// echo "Full Name: " . ($_SESSION['full_name'] ?? 'غير موجود') . "<br>";
// echo "Role: " . ($_SESSION['role'] ?? 'غير موجود') . "<br>";
// ======================================================================

// جلب معلومات المستخدم لعرضها في الرأس (إذا كانت موجودة في الجلسة)
$user_full_name = htmlspecialchars($_SESSION['full_name'] ?? 'مدير الموارد البشرية');
$user_role = htmlspecialchars($_SESSION['role'] ?? 'غير محدد');

// الحصول على التاريخ والوقت الحاليين لعرضهما في الفوتر
date_default_timezone_set('Asia/Riyadh');
$current_datetime = date('Y-m-d H:i:s');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الإيميلات - نظام إدارة الموظفين</title>
       <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* تعريف متغيرات CSS لسهولة التعديل وتوحيد الألوان */
        :root {
            --primary-color: #007bff;
            --secondary-color: #6c757d;
            --accent-color: #28a745;
            --light-bg: #ece9e6;
            --white: #ffffff;
            --dark-bg-light: #343a40;
            --dark-bg-dark: #212529;
            --text-color-light: #333;
            --text-color-dark: #f8f9fa;
            --card-bg-light: #f8f9fa;
            --card-bg-dark: #555;
            --border-light: #e0e0e0;
            --border-dark: #666;
            --shadow-light: 0 10px 30px rgba(0, 0, 0, 0.1);
            --shadow-dark: 0 10px 30px rgba(0, 0, 0, 0.4);
            --border-radius: 15px;
            --icon-color-light: rgb(48, 147, 160);
            --icon-hover-color-light: rgb(0, 179, 45);
            --icon-color-dark: rgb(70, 180, 190);
            --icon-hover-color-dark: rgb(0, 200, 50);
            --return-btn-bg: #6c757d;
            --return-btn-hover: #5a6268;
        }

        /* التنسيقات الأساسية للجسم والخطوط */
        body {
            font-family: 'Cairo', sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(to right, var(--light-bg), var(--white));
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            color: var(--text-color-light);
            direction: rtl;
            text-align: right;
            transition: background-color 0.4s ease, color 0.4s ease;
        }

        /* شريط الرأس (Header) */
        header {
            background-color: var(--primary-color);
            color: var(--white);
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
            flex-wrap: wrap; /* للسماح بالعناصر بالالتفاف على الشاشات الصغيرة */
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
            margin-right: auto; /* يدفع العناصر الأخرى إلى اليسار في RTL */
        }

        .user-info {
            display: flex;
            align-items: center;
            margin-left: 20px; /* مسافة بين معلومات المستخدم والأزرار */
        }

        .user-info i {
            margin-left: 10px;
            font-size: 1.5em;
        }

        .user-info span {
            font-size: 1.1em;
        }

        .return-btn {
            background-color: var(--return-btn-bg);
            color: var(--white);
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            cursor: pointer;
            font-size: 1em;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
        }

        .return-btn:hover {
            background-color: var(--return-btn-hover);
            transform: translateY(-2px);
            box-shadow: 0 5px 10px rgba(108, 117, 125, 0.3);
        }

        .return-btn i {
            margin-left: 8px;
        }

        /* المحتوى الرئيسي للصفحة */
        .content-main {
            flex-grow: 1;
            padding: 40px 20px;
            max-width: 1200px;
            margin: 30px auto;
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-light);
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
        }

        .content-main h2 {
            text-align: center;
            color: var(--text-color-light);
            margin-bottom: 40px;
            font-size: 2em;
            font-weight: 700;
            transition: color 0.3s ease;
        }

        /* حاوية الأيقونات */
        .icons-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            justify-content: center;
            margin-top: 50px;
        }

        /* تصميم أيقونة المستطيل */
        .icon-rectangle {
            background-color: var(--card-bg-light);
            border: 1px solid var(--border-light);
            border-radius: 12px;
            padding: 25px;
            text-decoration: none;
            color: var(--text-color-light);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .icon-rectangle:hover {
            background-color: #e9ecef;
            border-color: rgb(157, 255, 0);
            transform: translateY(-8px);
            box-shadow: 0 12px 25px rgba(0, 123, 255, 0.2);
        }

        .icon-rectangle i {
            font-size: 3.5em;
            margin-bottom: 15px;
            color: var(--icon-color-light);
            transition: color 0.3s ease;
        }

        .icon-rectangle:hover i {
            color: var(--icon-hover-color-light);
        }

        .icon-rectangle span {
            font-size: 1.2em;
            font-weight: 600;
            color: #555;
            transition: color 0.3s ease;
        }

        .icon-rectangle:hover span {
            color: #333;
        }

        /* تذييل الصفحة (Footer) */
        footer {
            background-color: var(--dark-bg-light);
            color: var(--white);
            text-align: center;
            padding: 15px 0;
            margin-top: auto;
            box-shadow: 0 -4px 15px rgba(0,0,0,0.2);
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
        }

        .footer-datetime {
            font-size: 0.9em;
            opacity: 0.8;
            margin-bottom: 5px;
        }

        /* أنماط زر تبديل الوضع (Dark Mode Toggle Button) */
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

        /* أنماط الوضع الداكن (Dark Mode) */
        body.dark-mode {
            background: linear-gradient(to right, var(--dark-bg-light), var(--dark-bg-dark));
            color: var(--text-color-dark);
        }

        body.dark-mode header {
            background-color: #0056b3;
            box-shadow: 0 4px 15px rgba(0, 86, 179, 0.4);
        }

        body.dark-mode .content-main {
            background-color: #4a4a4a;
            box-shadow: var(--shadow-dark);
        }

        body.dark-mode .content-main h2 {
            color: var(--text-color-dark);
        }

        body.dark-mode .icon-rectangle {
            background-color: var(--card-bg-dark);
            border-color: var(--border-dark);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        body.dark-mode .icon-rectangle:hover {
            background-color: #6a6a6a;
            border-color: rgb(120, 200, 0);
            box-shadow: 0 12px 25px rgba(0, 0, 0, 0.4);
        }

        body.dark-mode .icon-rectangle i {
            color: var(--icon-color-dark);
        }

        body.dark-mode .icon-rectangle:hover i {
            color: var(--icon-hover-color-dark);
        }

        body.dark-mode .icon-rectangle span {
            color: #e0e0e0;
        }

        body.dark-mode .icon-rectangle:hover span {
            color: #fff;
        }

        body.dark-mode footer {
            background-color: #222;
            box-shadow: 0 -4px 15px rgba(0,0,0,0.4);
        }

        body.dark-mode .btn-theme-toggle {
            background-color: #f0ad4e;
        }
        body.dark-mode .btn-theme-toggle:hover {
            background-color: #eea236;
        }
        body.dark-mode .btn-theme-toggle .fa-moon { display: none; }
        body.dark-mode .btn-theme-toggle .fa-sun { display: inline-block; }


        /* استجابة التصميم للشاشات الأصغر */
        @media (max-width: 900px) {
            .icons-grid {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            }
        }

        @media (max-width: 768px) {
            header {
                flex-direction: column;
                padding: 15px;
            }
            header h1 {
                font-size: 1.5em;
                margin-bottom: 10px;
            }
            .header-controls {
                flex-direction: column;
                align-items: center;
                width: 100%;
                margin-top: 10px;
            }
            .user-info {
                margin-left: 0;
                margin-bottom: 15px;
            }
            .return-btn {
                width: 100%;
                justify-content: center;
            }
            .content-main {
                padding: 20px 15px;
                margin: 20px auto;
            }
            .icons-grid {
                grid-template-columns: 1fr;
            }
            .icon-rectangle {
                padding: 20px;
            }
            .icon-rectangle i {
                font-size: 3em;
            }
            .icon-rectangle span {
                font-size: 1.1em;
            }
            .btn-theme-toggle {
                width: 40px;
                height: 40px;
                font-size: 1.2em;
                bottom: 15px;
                left: 15px;
            }
        }
    </style>
</head>
<body>

    <header>
        <h1>إدارة الإيميلات</h1>
        <div class="header-controls">
            <div class="user-info">
                <i class="fas fa-user-circle"></i>
                <span>مرحباً، <?php echo $user_full_name; ?> (الدور: <?php echo $user_role; ?>)</span>
            </div>
            <a href="dashboard.php" class="return-btn">
                <i class="fas fa-arrow-right"></i> العودة إلى لوحة التحكم
            </a>
        </div>
    </header>

    <main class="content-main">
        <h2>أدوات الموارد البشرية للإيميلات</h2>

        <div class="icons-grid">
            <a href="add_employee_email_code.php" class="icon-rectangle">
                <i class="fas fa-user-plus"></i> <span>إضافة تكويد جديد لموظف</span>
            </a>

            <a href="view_employee_email_records.php" class="icon-rectangle">
                <i class="fas fa-address-book"></i> <span>عرض سجلات الموظفين</span>
            </a>
        </div>
    </main>

    <footer>
        <p class="footer-datetime">الوقت الحالي على الخادم: <?php echo $current_datetime; ?></p>
        <p>&copy; 2025 نظام إدارة الموظفين. جميع الحقوق محفوظة.</p>
    </footer>

    <button id="themeToggle" class="btn-theme-toggle" title="تبديل الوضع الفاتح/الداكن">
        <i class="fas fa-moon"></i> 
        <i class="fas fa-sun"></i>
    </button>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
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
                applyTheme('light'); 
            }

            themeToggleBtn.addEventListener('click', function() {
                if (body.classList.contains('dark-mode')) {
                    applyTheme('light');
                } else {
                    applyTheme('dark');
                }
            });
        });
    </script>
</body>
</html>