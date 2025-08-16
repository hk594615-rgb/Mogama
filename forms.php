<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: auth_login.php');
    exit();
}
$user_full_name = $_SESSION['full_name'] ?? 'مستخدم';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الاستمارات والنماذج - لوحة التحكم</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* التنسيقات العامة متطابقة مع dashboard.php للحفاظ على التناسق */
        body { font-family: 'Cairo', sans-serif; margin: 0; padding: 0; background: linear-gradient(to right, #ece9e6, #ffffff); display: flex; flex-direction: column; min-height: 100vh; color: #333; direction: rtl; text-align: right; }
        header { background-color: #007bff; color: white; padding: 20px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3); }
        header h1 { margin: 0; font-size: 1.8em; font-weight: 700; }
        .user-info { display: flex; align-items: center; }
        .user-info i { margin-left: 10px; font-size: 1.5em; }
        .user-info span { font-size: 1.1em; }
        main { flex-grow: 1; padding: 40px 20px; max-width: 1200px; margin: 30px auto; background-color: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); }
        main h2 { text-align: center; color: #333; margin-bottom: 30px; font-size: 2em; font-weight: 700; }
        footer { background-color: #333; color: white; text-align: center; padding: 15px 0; margin-top: auto; box-shadow: 0 -4px 15px rgba(0,0,0,0.2); }
        .content-section {
            background-color: #f8f9fa;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 25px;
            line-height: 1.6;
            color: #555;
        }
        .content-section h3 {
            color: #007bff;
            margin-top: 0;
            margin-bottom: 15px;
            font-size: 1.5em;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s ease;
        }
        .back-link:hover {
            background-color: #5a6268;
        }
        /* Media Queries */
        @media (max-width: 600px) {
            header { flex-direction: column; padding: 15px; }
            header h1 { font-size: 1.5em; margin-bottom: 10px; }
            main { padding: 20px 15px; margin: 20px auto; }
            main h2 { font-size: 1.8em; }
        }
    </style>
</head>
<body>
    <header>
        <h1>الاستمارات والنماذج</h1>
        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            <span>مرحباً، <?php echo htmlspecialchars($user_full_name); ?></span>
        </div>
    </header>

    <main>
        <h2>إدارة الاستمارات والنماذج</h2>
        <div class="content-section">
            <h3>محتوى الاستمارات والنماذج</h3>
            <p>
                هنا يمكنك عرض وإدارة الاستمارات والنماذج المختلفة المستخدمة في النظام،
                مثل استمارات التوظيف، طلبات الإجازة، تقارير الأداء، وغيرها.
                <br>
                على سبيل المثال:
            </p>
            <ul>
                <li>قائمة بالاستمارات المتوفرة</li>
                <li>إنشاء استمارة جديدة</li>
                <li>تعديل استمارة موجودة</li>
                <li>عرض الاستمارات المقدمة</li>
            </ul>
            </div>
        <a href="dashboard.php" class="back-link"><i class="fas fa-arrow-right"></i> العودة للوحة الرئيسية</a>
    </main>

    <footer>
        <p>&copy; 2025 نظام إدارة الموظفين. جميع الحقوق محفوظة.</p>
    </footer>
</body>
</html>