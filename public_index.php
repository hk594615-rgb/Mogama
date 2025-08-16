<?php
// بدء الجلسة إذا كنت تخطط لاستخدامها في هذه الصفحة (مثل التحقق مما إذا كان المستخدم مسجلاً بالفعل)
session_start();

// يمكنك هنا إضافة منطق للتحقق مما إذا كان المستخدم مسجلاً للدخول بالفعل
// وإعادة توجيهه إلى لوحة التحكم مباشرةً لتجربة مستخدم أفضل
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مرحباً بك - نظام إدارة الموظفين</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* التنسيقات الأساسية للجسم والخطوط */
        body {
            font-family: 'Cairo', sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(to right, #4facfe, #00f2fe); /* تدرج لوني جذاب */
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            color: #333;
            direction: rtl; /* من اليمين لليسار للعربية */
            text-align: right;
        }

        /* حاوية الصفحة الرئيسية */
        .welcome-container {
            background-color: #ffffff;
            padding: 40px 50px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2); /* ظل ناعم وجميل */
            text-align: center;
            max-width: 500px;
            width: 90%;
        }

        .welcome-container h1 {
            color: #333;
            margin-bottom: 25px;
            font-size: 2.5em;
            font-weight: 700;
        }

        .welcome-container p {
            color: #666;
            font-size: 1.1em;
            line-height: 1.6;
            margin-bottom: 40px;
        }

        /* حاوية الأزرار/الأيقونات */
        .buttons-container {
            display: flex;
            justify-content: center;
            gap: 30px; /* مسافة بين الأزرار */
            flex-wrap: wrap; /* للسماح للأزرار بالانتقال إلى سطر جديد في الشاشات الصغيرة */
        }

        /* تصميم كل زر/أيقونة */
        .action-button {
            background-color: #fff;
            border: 2px solid #007bff; /* حدود بلون مميز */
            border-radius: 12px;
            padding: 25px 35px;
            text-decoration: none;
            color: #007bff;
            font-size: 1.2em;
            font-weight: 600;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease; /* تأثير انتقال ناعم عند التحويم */
            box-shadow: 0 4px 15px rgba(0, 123, 255, 0.1); /* ظل خفيف على الأزرار */
            min-width: 180px; /* لضمان حجم متناسق */
        }

        .action-button:hover {
            background-color: #007bff;
            color: white;
            transform: translateY(-5px); /* تأثير رفع بسيط */
            box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3); /* ظل أكثر وضوحًا */
        }

        .action-button i {
            font-size: 3em; /* حجم الأيقونة */
            margin-bottom: 15px;
            color: #007bff; /* لون الأيقونة */
            transition: color 0.3s ease;
        }

        .action-button:hover i {
            color: white; /* تغيير لون الأيقونة عند التحويم */
        }

        /* استجابة التصميم للشاشات الأصغر */
        @media (max-width: 600px) {
            .welcome-container {
                padding: 30px;
            }
            .buttons-container {
                flex-direction: column;
                gap: 20px;
            }
            .action-button {
                width: 100%;
                max-width: 250px;
                margin: 0 auto;
            }
        }
    </style>
</head>
<body>
    <div class="welcome-container">
        <h1>مرحباً بك في نظام إدارة الموظفين</h1>
        <p>
            يرجى اختيار أحد الخيارات أدناه للمتابعة:
        </p>
        <div class="buttons-container">
            <a href="auth_login.php" class="action-button">
                <i class="fas fa-sign-in-alt"></i> تسجيل الدخول
            </a>

            <a href="auth_register.php" class="action-button">
                <i class="fas fa-user-plus"></i> تسجيل جديد
            </a>
        </div>
    </div>
</body>
</html>