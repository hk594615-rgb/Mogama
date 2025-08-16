<?php
// هذا الجزء خاص بكود PHP
// لا يوجد منطق PHP معقد هنا لهذه الصفحة بالتحديد.
// إذا أردت إضافة تفاعلات مع قاعدة بيانات أو معالجة FORM، فستضعها هنا.
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعدادات الموقع</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <style>
        /* الأنماط العامة الأساسية لجميع الصفحات */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f4f7f6; /* لون الخلفية الافتراضي (فاتح) */
            color: #333; /* لون النص الافتراضي (داكن) */
            direction: rtl;
            text-align: right;
            transition: background-color 0.3s ease, color 0.3s ease; /* انتقال سلس بين الألوان */
        }

        /* أنماط الكونتينر العام (للمحتوى الرئيسي في صفحاتك) */
        .container { /* هذا الكلاس يستخدم لصفحاتك الأخرى */
            max-width: 900px;
            margin: 20px auto;
            background-color: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
        }

        /* أنماط خاصة بـ "كونتينر" صفحة الإعدادات لتمييزها */
        .settings-container {
            max-width: 800px; /* أصغر قليلاً من الكونتينر العام */
            margin: 50px auto;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
            background-color: #ffffff;
            transition: background-color 0.3s, box-shadow 0.3s;
        }

        .settings-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #eee;
        }

        .settings-header h1 {
            color: #2c3e50;
            font-size: 2.2em;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .theme-switcher {
            text-align: center;
            margin-top: 40px;
            padding: 25px;
            border: 1px solid #eee;
            border-radius: 10px;
            background-color: #f9f9f9;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.05);
        }

        .theme-switcher p {
            font-size: 1.1em;
            color: #555;
            margin-bottom: 25px;
            font-weight: 600;
        }

        .theme-button {
            background-color: #3498db;
            color: white;
            border: none;
            padding: 14px 30px;
            margin: 0 10px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.05em;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            min-width: 200px; /* لضمان حجم ثابت للأزرار */
            justify-content: center;
        }

        .theme-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.18);
        }

        .theme-button .fas {
            font-size: 1.3em;
        }

        .light-mode-button {
            background-color: #f39c12; /* لون ذهبي/برتقالي مشرق */
        }

        .light-mode-button:hover {
            background-color: #e67e22;
        }

        .dark-mode-button {
            background-color: #2c3e50; /* لون أزرق داكن/رمادي عميق */
        }

        .dark-mode-button:hover {
            background-color: #1a242f;
        }

        /* --------------------------------------------------- */
        /* أنماط زر "العودة للوحة التحكم" الاحترافي */
        /* --------------------------------------------------- */
        .btn-dashboard {
            background-color: #28a745; /* أخضر جميل */
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1em;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none; /* إذا كان رابطًا وليس زرًا */
        }

        .btn-dashboard:hover {
            background-color: #218838; /* أخضر أغمق عند التحويم */
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(40, 167, 69, 0.3); /* ظل مع تأثير اللون */
        }

        .btn-dashboard .fas {
            font-size: 1.1em;
        }

        /* --------------------------------------------------- */
        /* أنماط الوضع الداكن - يتم تطبيقها عندما يكون لـ body الفئة dark-mode */
        /* --------------------------------------------------- */
        body.dark-mode {
            background-color: #2c2c2c; /* خلفية داكنة للجسم */
            color: #f0f0f0; /* نص فاتح للجسم */
        }

        body.dark-mode .container { /* للكونتينر الرئيسي في الصفحات الأخرى */
            background-color: #3a3a3a;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
        }
        body.dark-mode .settings-container { /* للكونتينر في صفحة الإعدادات */
            background-color: #3a3a3a;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
        }

        body.dark-mode .settings-header h1 {
            color: #ecf0f1;
        }
        body.dark-mode .settings-header {
            border-bottom-color: #4a4a4a;
        }

        body.dark-mode .theme-switcher {
            background-color: #4a4a4a;
            border-color: #555;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.2);
        }

        body.dark-mode .theme-switcher p {
            color: #ddd;
        }

        /* تغيير لون العناوين في الوضع الداكن */
        body.dark-mode h1,
        body.dark-mode h2,
        body.dark-mode h3,
        body.dark-mode h4,
        body.dark-mode h5,
        body.dark-mode h6 {
            color: #ecf0f1;
        }

        /* تغيير ألوان عناصر النموذج في الوضع الداكن */
        body.dark-mode .form-group label {
            color: #ddd; /* لون أفتح لتسميات الحقول */
        }

        body.dark-mode input[type="text"],
        body.dark-mode input[type="email"],
        body.dark-mode input[type="number"],
        body.dark-mode input[type="date"],
        body.dark-mode select,
        body.dark-mode textarea {
            background-color: #4a4a4a; /* خلفية المدخلات داكنة */
            color: #f0f0f0; /* نص المدخلات فاتح */
            border-color: #555; /* حدود المدخلات داكنة */
        }

        body.dark-mode input:focus,
        body.dark-mode select:focus,
        body.dark-mode textarea:focus {
            border-color: #5dade2; /* لون التركيز مختلف قليلاً */
            box-shadow: 0 0 0 3px rgba(93, 173, 226, 0.3);
        }

        /* تغيير ألوان أزرار التنبيه (Alerts) في الوضع الداكن */
        .alert { /* أنماط عامة للرسائل */
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-weight: bold;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .alert .fas {
            font-size: 1.2em;
        }
        .success-alert {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error-alert {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        body.dark-mode .alert.success-alert {
            background-color: #4CAF50; /* أخضر داكن */
            color: #fff;
            border-color: #388E3C;
        }

        body.dark-mode .alert.error-alert {
            background-color: #f44336; /* أحمر داكن */
            color: #fff;
            border-color: #D32F2F;
        }

        /* تغيير ألوان الأزرار العامة في الوضع الداكن (إن وجدت) */
        .btn { /* أنماط عامة للأزرار */
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.05em;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 20px;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
        }

        .btn-submit {
            background-color: #f39c12; /* برتقالي للتعديل */
            color: white;
        }
        .btn-submit:hover {
            background-color: #e67e22;
        }

        .btn-cancel {
            background-color: #e74c3c; /* أحمر للإلغاء */
            color: white;
            margin-right: 10px;
        }
        .btn-cancel:hover {
            background-color: #c0392b;
        }

        body.dark-mode .btn-submit {
            background-color: #e67e22;
        }
        body.dark-mode .btn-submit:hover {
            background-color: #d35400;
        }

        body.dark-mode .btn-cancel {
            background-color: #c0392b;
        }
        body.dark-mode .btn-cancel:hover {
            background-color: #a02d24;
        }

        /* زر لوحة التحكم في الوضع الداكن */
        body.dark-mode .btn-dashboard {
            background-color: #1e8449; /* أخضر أغمق ليتناسب مع الداكن */
            box-shadow: 0 6px 15px rgba(30, 132, 73, 0.3);
        }
        body.dark-mode .btn-dashboard:hover {
            background-color: #196f3d;
        }


        /* أنماط الجداول (مهم لصفحات مثل employees_db.php) */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            background-color: #fff;
            border-radius: 8px;
            overflow: hidden; /* للحفاظ على الحدود المستديرة مع الظلال */
        }

        th, td {
            padding: 12px 15px;
            text-align: right;
            border-bottom: 1px solid #ddd;
        }

        thead th {
            background-color: #f2f2f2;
            color: #555;
            font-weight: 700;
            text-transform: uppercase;
        }

        tbody tr:nth-child(odd) {
            background-color: #f9f9f9;
        }

        tbody tr:hover {
            background-color: #f1f1f1;
            transition: background-color 0.2s ease;
        }

        body.dark-mode table {
            background-color: #3a3a3a; /* خلفية الجدول */
            border-color: #555; /* حدود الجدول */
            color: #f0f0f0; /* نص الجدول */
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }

        body.dark-mode th,
        body.dark-mode td {
            border-color: #555; /* حدود الخلايا */
        }

        body.dark-mode thead th {
            background-color: #4a4a4a; /* خلفية رأس الجدول */
            color: #ecf0f1; /* نص رأس الجدول */
        }

        body.dark-mode tbody tr:nth-child(odd) {
            background-color: #424242; /* لون الصفوف الفردية */
        }

        body.dark-mode tbody tr:nth-child(even) {
            background-color: #3a3a3a; /* لون الصفوف الزوجية */
        }

        body.dark-mode tbody tr:hover {
            background-color: #505050;
        }


        /* Responsive adjustments */
        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            .container, .settings-container {
                margin: 10px auto;
                padding: 15px;
            }
            .settings-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            .settings-header h1 {
                font-size: 1.8em;
            }
            .theme-button, .btn-dashboard {
                width: 100%;
                margin: 10px 0;
            }
            /* responsive table (if needed for other pages) */
            table, thead, tbody, th, td, tr {
                display: block;
            }
            thead tr {
                position: absolute;
                top: -9999px;
                left: -9999px;
            }
            tr {
                margin-bottom: 15px;
                border: 1px solid #ddd;
                border-radius: 8px;
                overflow: hidden;
            }
            td {
                border: none;
                position: relative;
                padding-left: 50%;
                text-align: right;
            }
            td:before {
                content: attr(data-label);
                position: absolute;
                right: 10px;
                width: 45%;
                padding-left: 10px;
                white-space: nowrap;
                font-weight: bold;
                text-align: right;
            }
            body.dark-mode tr {
                border: 1px solid #555;
            }
        }
    </style>
</head>
<body>
    <div class="settings-container">
        <header class="settings-header">
            <h1><i class="fas fa-cog"></i> إعدادات الموقع</h1>
            <button class="btn-dashboard" onclick="location.href='dashboard.php'">
                <i class="fas fa-tachometer-alt"></i> العودة للوحة التحكم
            </button>
        </header>

        <div class="theme-switcher">
            <p>تخصيص مظهر الموقع:</p>
            <button id="lightModeBtn" class="theme-button light-mode-button">
                <i class="fas fa-sun"></i> الوضع الفاتح
            </button>
            <button id="darkModeBtn" class="theme-button dark-mode-button">
                <i class="fas fa-moon"></i> الوضع الداكن
            </button>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const body = document.body;
            
            // الأزرار الخاصة بصفحة الإعدادات
            const lightModeBtn = document.getElementById('lightModeBtn');
            const darkModeBtn = document.getElementById('darkModeBtn');

            // دالة لتطبيق الوضع (إضافة/إزالة الفئة dark-mode من body)
            function applyTheme(theme) {
                if (theme === 'dark') {
                    body.classList.add('dark-mode');
                } else {
                    body.classList.remove('dark-mode');
                }
            }

            // عند تحميل هذه الصفحة، تحقق من الوضع المخزن في localStorage
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme) {
                // إذا وجد وضع مخزن، قم بتطبيقه
                applyTheme(savedTheme);
            } else {
                // إذا لم يكن هناك وضع مخزن، طبق الوضع الفاتح كافتراضي
                applyTheme('light'); 
            }

            // إضافة مستمعي الأحداث للأزرار
            // (هذه الأزرار موجودة فقط في ملف settings_all_in_one.php هذا)
            if (lightModeBtn && darkModeBtn) {
                lightModeBtn.addEventListener('click', function() {
                    applyTheme('light');
                    localStorage.setItem('theme', 'light'); // حفظ الاختيار
                });

                darkModeBtn.addEventListener('click', function() {
                    applyTheme('dark');
                    localStorage.setItem('theme', 'dark'); // حفظ الاختيار
                });
            }
        });
    </script>
</body>
</html>