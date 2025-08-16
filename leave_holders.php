<?php
// PHP جزء: يمكنك إضافة أي منطق PHP هنا حسب حاجتك، مثل التحقق من تسجيل الدخول.
// على سبيل المثال، مسار لوحة التحكم للعودة إليها.
$dashboard_url = 'dashboard.php';

// *******************************************************************
// جزء PHP لجلب عدد طلبات الإجازات المؤرشفة (العدد الحقيقي)
// *******************************************************************
// تضمين ملف الاتصال بقاعدة البيانات
require_once 'dbconnect.php'; // تأكد أن هذا المسار صحيح لملف dbconnect.php

$archived_requests_count = 0; // قيمة افتراضية في حال عدم وجود بيانات أو خطأ

// استعلام لجلب العدد الإجمالي لجميع الطلبات في جدول leave_requests
// هذا الاستعلام سيعد جميع الصفوف في الجدول، بغض النظر عن حالة 'archived'
// إذا كنت تريد عدد طلبات بحالة معينة فقط (مثل 'pending' أو 'approved')،
// يجب تعديل WHERE clause في الاستعلام.
$sql = "SELECT COUNT(*) AS count FROM leave_requests";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $archived_requests_count = $row['count'];
}

// إغلاق الاتصال بقاعدة البيانات
$conn->close();

// *******************************************************************
// نهاية جزء PHP لجلب العدد
// *******************************************************************
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة طلبات الإجازات</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        /* أنماط CSS العامة */
        body {
            font-family: 'Inter', sans-serif, 'Segoe UI', Tahoma, Geneva, Verdana;
            margin: 0;
            padding: 20px;
            background-color: #f0f2f5; /* لون خلفية فاتح */
            color: #333; /* لون نص داكن */
            direction: rtl;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: flex-start; /* ابدأ من الأعلى بدلاً من المنتصف */
            align-items: center;
            min-height: 100vh;
            transition: background-color 0.4s ease, color 0.4s ease;
        }

        .container {
            max-width: 900px;
            margin: 20px auto;
            background-color: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
            width: 100%; /* لتأكد أنها تملأ الكونتينر */
        }

        h1 {
            font-size: 2.8em;
            color: #2c3e50;
            margin-bottom: 40px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.05);
        }

        /* --------------------------------------------------- */
        /* أنماط بطاقات الأيقونات الجديدة */
        /* --------------------------------------------------- */
        .icon-cards-container {
            display: flex;
            flex-wrap: wrap; /* للسماح للبطاقات بالنزول لسطر جديد */
            justify-content: center; /* لتركيز البطاقات في المنتصف */
            gap: 30px; /* المسافة بين البطاقات */
            margin-bottom: 50px;
        }

        .icon-card {
            background-color: #ffffff;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            padding: 35px 25px;
            width: 250px; /* عرض ثابت للبطاقة */
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-decoration: none; /* إزالة خط تحت الرابط */
            color: #333; /* لون نص افتراضي */
            transition: all 0.3s ease; /* انتقال سلس لجميع الخصائص */
            text-align: center;
        }

        .icon-card:hover {
            transform: translateY(-8px); /* رفع البطاقة قليلاً عند التحويم */
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2); /* زيادة الظل عند التحويم */
            background-color: #e8f0ff; /* تغيير لون الخلفية عند التحويم */
            color: #007bff; /* تغيير لون النص عند التحويم */
        }

        .icon-card .icon {
            font-size: 4em; /* حجم الأيقونة */
            color: #007bff; /* لون الأيقونة */
            margin-bottom: 20px;
            transition: color 0.3s ease;
        }
        .icon-card:hover .icon {
            color: #0056b3; /* لون أغمق للأيقونة عند التحويم */
        }

        .icon-card .card-title {
            font-size: 1.6em; /* حجم عنوان البطاقة */
            font-weight: 700;
            margin-bottom: 10px;
            color: #2c3e50; /* لون العنوان */
            transition: color 0.3s ease;
        }
        .icon-card:hover .card-title {
            color: #0056b3; /* لون أغمق للعنوان عند التحويم */
        }

        /* أنماط خاصة للعدد في بطاقة الأرشيف */
        .icon-card .archive-count {
            font-size: 2.5em; /* حجم كبير للعدد */
            font-weight: 800; /* سميك جداً */
            color: #007bff; /* لون مميز للعدد */
            margin-top: 10px; /* مسافة من العنوان */
            margin-bottom: 5px; /* مسافة من الوصف */
            transition: color 0.3s ease;
        }
        .icon-card:hover .archive-count {
            color: #0056b3; /* لون أغمق للعدد عند التحويم */
        }

        .icon-card .card-description {
            font-size: 1em;
            color: #7f8c8d;
            line-height: 1.5;
            transition: color 0.3s ease;
        }
        .icon-card:hover .card-description {
            color: #5a6268; /* لون أغمق للوصف عند التحويم */
        }

        /* --------------------------------------------------- */
        /* أنماط زر "العودة للوحة التحكم" (مكررة من الصفحات الأخرى) */
        /* --------------------------------------------------- */
        .btn-dashboard {
            background-color: #28a745;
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
            text-decoration: none; /* لإزالة خط تحت الرابط */
            margin-top: 30px; /* مسافة من الأسفل */
        }

        .btn-dashboard:hover {
            background-color: #218838;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(40, 167, 69, 0.3);
        }

        .btn-dashboard .fas {
            font-size: 1.2em;
        }

        /* --------------------------------------------------- */
        /* أنماط زر تبديل الوضع (Dark Mode Toggle Button) */
        /* --------------------------------------------------- */
        .btn-theme-toggle {
            background-color: #6c757d; /* لون رمادي للزر */
            color: white;
            border: none;
            border-radius: 50%; /* زر دائري */
            width: 48px; /* حجم الزر */
            height: 48px;
            display: flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
            font-size: 1.4em;
            position: fixed; /* تثبيت الزر في مكان معين */
            bottom: 25px; /* المسافة من الأسفل */
            left: 25px; /* المسافة من اليسار (مناسب للغة العربية) */
            z-index: 1000; /* لضمان ظهوره فوق المحتوى */
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .btn-theme-toggle:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
        }

        /* إخفاء وإظهار الأيقونات */
        .btn-theme-toggle .fa-moon { display: inline-block; }
        .btn-theme-toggle .fa-sun { display: none; }

        /* --------------------------------------------------- */
        /* أنماط الوضع الداكن (Dark Mode) - يتم تطبيقها عندما يكون لـ body الفئة dark-mode */
        /* --------------------------------------------------- */
        body.dark-mode {
            background-color: #2c2c2c; /* خلفية داكنة جداً */
            color: #f0f0f0; /* نص فاتح جداً */
        }

        body.dark-mode h1 {
            color: #ecf0f1; /* لون الرأس في الوضع الداكن */
        }

        body.dark-mode .icon-card {
            background-color: #3a3a3a; /* خلفية البطاقة في الوضع الداكن */
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.4);
            color: #f0f0f0; /* لون نص البطاقة في الوضع الداكن */
        }

        body.dark-mode .icon-card:hover {
            background-color: #4a4a4a; /* خلفية البطاقة عند التحويم في الوضع الداكن */
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
            color: #82caff; /* لون نص البطاقة عند التحويم في الوضع الداكن */
        }

        body.dark-mode .icon-card .icon {
            color: #82caff; /* لون الأيقونة في الوضع الداكن */
        }
        body.dark-mode .icon-card:hover .icon {
            color: #b0dfff; /* لون الأيقونة عند التحويم في الوضع الداكن */
        }

        body.dark-mode .icon-card .card-title {
            color: #ecf0f1; /* لون العنوان في الوضع الداكن */
        }
        body.dark-mode .icon-card:hover .card-title {
            color: #b0dfff; /* لون العنوان عند التحويم في الوضع الداكن */
        }

        body.dark-mode .icon-card .archive-count {
            color: #b0dfff; /* لون العدد في الوضع الداكن */
        }
        body.dark-mode .icon-card:hover .archive-count {
            color: #d0eaff; /* لون العدد عند التحويم في الوضع الداكن */
        }

        body.dark-mode .icon-card .card-description {
            color: #a0a0a0; /* لون الوصف في الوضع الداكن */
        }
        body.dark-mode .icon-card:hover .card-description {
            color: #c0c0c0; /* لون الوصف عند التحويم في الوضع الداكن */
        }

        /* زر تبديل الوضع في الوضع الداكن */
        body.dark-mode .btn-theme-toggle {
            background-color: #f0ad4e; /* لون مختلف في الوضع الداكن (برتقالي فاتح) */
        }
        body.dark-mode .btn-theme-toggle:hover {
            background-color: #eea236;
        }
        /* تبديل أيقونات زر الوضع الداكن */
        body.dark-mode .btn-theme-toggle .fa-moon { display: none; }
        body.dark-mode .btn-theme-toggle .fa-sun { display: inline-block; }


        body.dark-mode .btn-dashboard {
            background-color: #1e8449;
            box-shadow: 0 6px 15px rgba(30, 132, 73, 0.3);
        }
        body.dark-mode .btn-dashboard:hover {
            background-color: #196f3d;
        }

        /* --------------------------------------------------- */
        /* أنماط متجاوبة (Responsive) */
        /* --------------------------------------------------- */
        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            h1 {
                font-size: 2.2em;
                margin-bottom: 30px;
            }
            .icon-cards-container {
                flex-direction: column; /* جعل البطاقات مكدسة رأسياً على الشاشات الصغيرة */
                align-items: center; /* لتركيزها في المنتصف */
                gap: 20px;
            }
            .icon-card {
                width: 90%; /* جعل البطاقة تملأ معظم عرض الشاشة */
                max-width: 300px; /* تحديد أقصى عرض لمنعها من أن تكون كبيرة جداً */
                padding: 25px 20px;
            }
            .icon-card .icon {
                font-size: 3.5em;
                margin-bottom: 15px;
            }
            .icon-card .card-title {
                font-size: 1.4em;
            }
            .icon-card .archive-count {
                font-size: 2em; /* تصغير حجم العدد على الشاشات الصغيرة */
            }
            .icon-card .card-description {
                font-size: 0.9em;
            }
            .btn-dashboard {
                width: 90%;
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
        }
    </style>
</head>
<body>
    <h1><i class="fas fa-file-alt"></i> إدارة طلبات الإجازات</h1>

    <div class="icon-cards-container">
        <a href="create_leave_request.php" class="icon-card">
            <i class="fas fa-plus-circle icon"></i>
            <h2 class="card-title">إنشاء طلب إجازة جديد</h2>
            <p class="card-description">ابدأ بتقديم طلب إجازة جديد ومراجعته.</p>
        </a>

        <a href="leave_archive.php" class="icon-card">
            <i class="fas fa-archive icon"></i>
            <h2 class="card-title">أرشيف طلبات الإجازات</h2>
            <p class="archive-count"><?php echo $archived_requests_count; ?></p>
            <p class="card-description">العدد الإجمالي لطلبات الإجازات في الأرشيف.</p>
        </a>
    </div>

    <a href="<?php echo $dashboard_url; ?>" class="btn-dashboard">
        <i class="fas fa-tachometer-alt"></i> العودة للوحة التحكم
    </a>

    <button id="themeToggle" class="btn-theme-toggle" title="تبديل الوضع الفاتح/الداكن">
        <i class="fas fa-moon"></i> 
        <i class="fas fa-sun"></i>
    </button>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const body = document.body;
            const themeToggleBtn = document.getElementById('themeToggle');

            // وظيفة لتطبيق المظهر
            function applyTheme(theme) {
                if (theme === 'dark') {
                    body.classList.add('dark-mode');
                } else {
                    body.classList.remove('dark-mode');
                }
                // حفظ اختيار المستخدم في التخزين المحلي
                localStorage.setItem('theme', theme);
            }

            // عند تحميل الصفحة: تحقق من اختيار المستخدم في التخزين المحلي
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme) {
                applyTheme(savedTheme);
            } else {
                // إذا لم يكن هناك اختيار محفوظ، استخدم الوضع الافتراضي (فاتح)
                applyTheme('light');
            }

            // عند النقر على زر التبديل: غير المظهر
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