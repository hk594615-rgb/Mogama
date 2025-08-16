<?php
session_start();
require_once 'dbconnect.php'; // تأكد من أن المسار صحيح ويوفر الاتصال بقاعدة البيانات

// التحقق من تسجيل الدخول
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: auth_login.php');
    exit();
}

$message = '';
$processed_requests_details = [];
$display_message_from_session = false;

// --------------------------------------------------------------------------
// الجزء الأول: معالجة طلبات POST لإرسال الاعتمادات
// --------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approved_requests'])) {
    $approved_requests_json = $_POST['approved_requests'];
    $requests = json_decode($approved_requests_json, true);

    $processed_count = 0;
    $failed_count = 0;
    $current_processed_details = []; // تفاصيل للمعالجة الحالية فقط

    if (json_last_error() !== JSON_ERROR_NONE) {
        $_SESSION['accreditation_message'] = "خطأ في معالجة البيانات المرسلة: " . json_last_error_msg();
        $_SESSION['accreditation_details'] = [];
        $_SESSION['accreditation_status_error'] = true;
    } elseif (empty($requests)) {
        $_SESSION['accreditation_message'] = "لا توجد طلبات معتمدة تم إرسالها للمعالجة.";
        $_SESSION['accreditation_details'] = [];
        $_SESSION['accreditation_status_error'] = false;
    } else {
        foreach ($requests as $request) {
            $id = $conn->real_escape_string($request['id']);
            $source_table_type = $conn->real_escape_string($request['source_table_type']);

            $update_sql = '';
            if ($source_table_type === 'worker_forms') {
                $update_sql = "UPDATE `worker_forms` SET `status` = 'Accredited' WHERE `id` = '$id'";
            } elseif ($source_table_type === 'cleared_employees') {
                $update_sql = "UPDATE `cleared_employees` SET `clearance_status` = 'Accredited' WHERE `id` = '$id'";
            } else {
                $failed_count++;
                error_log("Unknown source_table_type: " . $source_table_type . " for ID: " . $id);
                continue;
            }

            if (!empty($update_sql)) {
                if ($conn->query($update_sql)) {
                    $processed_count++;
                    $current_processed_details[] = [
                        'id' => $id,
                        'source_table' => $source_table_type,
                        'status_updated_to' => 'Accredited'
                    ];
                } else {
                    $failed_count++;
                    error_log("Failed to update " . $source_table_type . " ID: " . $id . ". Error: " . $conn->error);
                }
            }
        }

        // تخزين نتائج المعالجة في الجلسة للعرض بعد إعادة التوجيه
        if ($processed_count > 0) {
            $session_message = "تم إرسال " . $processed_count . " طلب(طلبات) للاعتماد النهائي بنجاح.";
            if ($failed_count > 0) {
                $session_message .= " فشل معالجة " . $failed_count . " طلب(طلبات).";
            }
            $_SESSION['accreditation_status_error'] = ($failed_count > 0); // لتمييز الرسالة كخطأ إذا كان هناك فشل
        } else {
            $session_message = "لم يتم إرسال أي طلبات للاعتماد النهائي.";
            if ($failed_count > 0) {
                $session_message .= " فشل معالجة " . $failed_count . " طلب(طلبات).";
            }
            $_SESSION['accreditation_status_error'] = ($failed_count > 0 || empty($current_processed_details));
        }

        $_SESSION['accreditation_message'] = $session_message;
        $_SESSION['accreditation_details'] = $current_processed_details;
    }

    // إعادة التوجيه إلى نفس الصفحة ولكن كطلب GET لمنع إعادة إرسال النموذج
    header('Location: send_accreditations.php');
    exit();
}

// --------------------------------------------------------------------------
// الجزء الثاني: عرض الرسائل والتفاصيل عند تحميل الصفحة (GET أو بعد إعادة التوجيه)
// --------------------------------------------------------------------------
if (isset($_SESSION['accreditation_message'])) {
    $message = $_SESSION['accreditation_message'];
    $processed_requests_details = $_SESSION['accreditation_details'];
    $display_message_from_session = true; // لتمييز أن الرسالة جاءت من الجلسة
    $is_error_message = $_SESSION['accreditation_status_error'] ?? false;


    // مسح البيانات من الجلسة بعد عرضها لتجنب تكرارها
    unset($_SESSION['accreditation_message']);
    unset($_SESSION['accreditation_details']);
    unset($_SESSION['accreditation_status_error']);
} else {
    // رسالة افتراضية عند الوصول للصفحة لأول مرة كـ GET
    $message = "هذه الصفحة تعرض حالة إرسال الطلبات للاعتمادات النهائية.";
    $is_error_message = false;
}


// ضبط المنطقة الزمنية والوقت الحالي للعرض في التذييل
date_default_timezone_set('Asia/Riyadh');
$current_datetime = date('Y-m-d H:i:s');

$conn->close();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إرسال للاعتمادات النهائية</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* أنماط CSS مشابهة لـ current_requests.php لتوفير تجربة متناسقة */
        :root {
            --primary-color: #007bff;
            --secondary-color: #6c757d;
            --accent-color: #28a745;
            --light-bg-gradient-start: #ece9e6;
            --light-bg-gradient-end: #ffffff;
            --dark-bg-gradient-start: #343a40;
            --dark-bg-gradient-end: #212529;
            --white: #fff;
            --text-color-light: #333;
            --text-color-dark: #f8f9fa;
            --card-bg-light: #ffffff;
            --card-bg-dark: #4a4a4a;
            --border-light: #e0e0e0;
            --border-dark: #666;
            --shadow-light: 0 10px 30px rgba(0, 0, 0, 0.1);
            --shadow-dark: 0 10px 30px rgba(0, 0, 0, 0.4);
            --header-shadow-light: 0 4px 15px rgba(0, 123, 255, 0.3);
            --header-shadow-dark: 0 4px 15px rgba(0, 86, 179, 0.4);
            --footer-bg-light: #333;
            --footer-bg-dark: #222;
            --footer-shadow-light: 0 -4px 15px rgba(0,0,0,0.2);
            --footer-shadow-dark: 0 -4px 15px rgba(0,0,0,0.4);
            --status-accepted: #28a745;
            --status-rejected: #dc3545;
        }

        body {
            font-family: 'Cairo', sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(to right, var(--light-bg-gradient-start), var(--light-bg-gradient-end));
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            color: var(--text-color-light);
            direction: rtl;
            text-align: right;
            transition: background-color 0.4s ease, color 0.4s ease;
        }

        header {
            background-color: var(--primary-color);
            color: var(--white);
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--header-shadow-light);
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
            flex-wrap: wrap;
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
        }

        .user-info {
            display: flex;
            align-items: center;
            margin-left: 20px;
            white-space: nowrap;
        }

        .user-info i {
            margin-left: 10px;
            font-size: 1.5em;
        }

        .user-info span {
            font-size: 1.1em;
        }

        .main-content {
            flex-grow: 1;
            padding: 40px 20px;
            max-width: 900px;
            margin: 30px auto;
            background-color: var(--card-bg-light);
            border-radius: 15px;
            box-shadow: var(--shadow-light);
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
            text-align: center; /* توسيط المحتوى داخل main-content */
        }

        .main-content h2 {
            text-align: center;
            color: var(--text-color-light);
            margin-bottom: 40px;
            font-size: 2.2em;
            font-weight: 700;
            position: relative;
            padding-bottom: 10px;
        }
        .main-content h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background-color: var(--primary-color);
            border-radius: 2px;
        }

        .message {
            font-size: 1.5em;
            margin-bottom: 20px;
            padding: 15px;
            border-radius: 10px;
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            text-align: center;
        }
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .processed-details {
            margin-top: 30px;
            text-align: right;
        }
        .processed-details h3 {
            font-size: 1.6em;
            color: var(--primary-color);
            margin-bottom: 15px;
        }
        .processed-details ul {
            list-style: none;
            padding: 0;
            border: 1px solid var(--border-light);
            border-radius: 8px;
            max-height: 300px;
            overflow-y: auto;
        }
        .processed-details ul li {
            padding: 10px 15px;
            border-bottom: 1px solid var(--border-light);
            font-size: 1.1em;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .processed-details ul li:last-child {
            border-bottom: none;
        }
        .processed-details ul li span.status-badge {
            font-size: 0.9em;
            padding: 5px 10px;
        }
        .processed-details ul li .request-info {
            flex-grow: 1;
            margin-right: 15px;
        }


        .back-button {
            display: inline-block;
            margin-top: 30px;
            padding: 12px 25px;
            background-color: var(--primary-color);
            color: var(--white);
            text-decoration: none;
            border-radius: 8px;
            font-size: 1.1em;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .back-button:hover {
            background-color: #0056b3;
            transform: translateY(-2px);
        }

        footer {
            background-color: var(--footer-bg-light);
            color: var(--white);
            text-align: center;
            padding: 15px 0;
            margin-top: auto;
            box-shadow: var(--footer-shadow-light);
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
        }

        .footer-datetime {
            font-size: 0.9em;
            opacity: 0.8;
            margin-bottom: 5px;
        }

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

        /* Dark Mode Styles */
        body.dark-mode {
            background: linear-gradient(to right, var(--dark-bg-gradient-start), var(--dark-bg-gradient-end));
            color: var(--text-color-dark);
        }

        body.dark-mode header { background-color: #0056b3; box-shadow: var(--header-shadow-dark); }
        body.dark-mode .main-content { background-color: var(--card-bg-dark); box-shadow: var(--shadow-dark); }
        body.dark-mode .main-content h2 { color: var(--text-color-dark); }
        body.dark-mode .main-content h2::after { background-color: #0099ff; }
        body.dark-mode .message { background-color: #1d4d2b; color: #d4edda; border-color: #2c6e3b; }
        body.dark-mode .error-message { background-color: #5d252a; color: #f8d7da; border-color: #742a30; }
        body.dark-mode .processed-details h3 { color: #0099ff; }
        body.dark-mode .processed-details ul { border-color: var(--border-dark); }
        body.dark-mode .processed-details ul li { border-bottom-color: var(--border-dark); }
        body.dark-mode .back-button { background-color: #0056b3; }
        body.dark-mode .back-button:hover { background-color: #003d80; }
        body.dark-mode footer { background-color: var(--footer-bg-dark); box-shadow: var(--footer-shadow-dark); }
        body.dark-mode .btn-theme-toggle { background-color: #f0ad4e; }
        body.dark-mode .btn-theme-toggle:hover { background-color: #eea236; }
        body.dark-mode .btn-theme-toggle .fa-moon { display: none; }
        body.dark-mode .btn-theme-toggle .fa-sun { display: inline-block; }

        @media (max-width: 768px) {
            header { flex-direction: column; align-items: flex-end; padding: 15px; }
            header h1 { width: 100%; text-align: right; margin-bottom: 15px; }
            .header-controls { flex-direction: column; width: 100%; align-items: flex-end; }
            .user-info { margin-left: 0; margin-bottom: 15px; width: 100%; justify-content: flex-end; }
            .main-content h2 { font-size: 1.8em; }
            .message { font-size: 1.2em; padding: 10px; }
            .back-button { padding: 10px 20px; font-size: 1em; }
            .btn-theme-toggle { width: 40px; height: 40px; font-size: 1.2em; bottom: 15px; left: 15px; }
        }
        .nav-links {
            text-align: center;
            margin-top: 20px;
        }
        .nav-links a {
            display: inline-block;
            padding: 10px 15px;
            margin: 0 5px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s ease;
        }
        .nav-links a:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>

    <header>
        <h1>إرسال للاعتمادات النهائية</h1>
        <div class="header-controls">
            <div class="user-info">
                <i class="fas fa-user-circle"></i>
                <span>مرحباً، <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'مستخدم'); ?> (<?php echo htmlspecialchars($_SESSION['role'] ?? 'غير محدد'); ?>)</span>
            </div>
            <div class="nav-links">
                <a href="current_requests.php">العودة للطلبات الحالية</a>
                <a href="dashboard.php">العودة للوحة التحكم</a>
            </div>
        </div>
    </header>

    <main class="main-content">
        <h2>حالة إرسال الطلبات</h2>

        <div class="message <?php echo ($is_error_message) ? 'error-message' : ''; ?>">
            <?php echo $message; ?>
        </div>

        <?php if (!empty($processed_requests_details)): ?>
            <div class="processed-details">
                <h3>تفاصيل الطلبات التي تم إرسالها:</h3>
                <ul>
                    <?php foreach ($processed_requests_details as $detail): ?>
                        <li>
                            <div class="request-info">
                                **الرقم التعريفي (ID):** <?php echo htmlspecialchars($detail['id']); ?><br>
                                **النوع:** <?php echo htmlspecialchars($detail['source_table']); ?>
                            </div>
                            <span class="status-badge approved"><?php echo htmlspecialchars($detail['status_updated_to']); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <a href="current_requests.php" class="back-button">العودة إلى الطلبات الحالية</a>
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
            // Theme Toggle Logic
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
                applyTheme('light'); // Default to light mode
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