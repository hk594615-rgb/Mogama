<?php
session_start();
require_once 'dbconnect.php'; // تأكد من أن هذا المسار صحيح

// التحقق مما إذا كان المستخدم مسجلاً للدخول
if (!isset($_SESSION['user_id'])) {
    header('Location: auth_login.php');
    exit();
}
$current_hour = date('H'); // الساعة بصيغة 24 ساعة
$greeting = '';
if ($current_hour >= 0 && $current_hour < 12) {
    $greeting = 'صباح الخير';
} else {
    $greeting = 'مساء الخير';
}

$user_id = $_SESSION['user_id'];
$user_full_name = htmlspecialchars($_SESSION['full_name'] ?? 'مستخدم');
$user_role = htmlspecialchars($_SESSION['role'] ?? 'غير محدد');

$conn->close();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الموظف</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: #007bff;
            --secondary-color: #6c757d;
            --accent-color: #28a745;
            --light-bg: #f8f9fa;
            --dark-bg: #343a40;
            --white: #fff;
            --text-color-light: #333;
            --text-color-dark: #f8f9fa;
            --card-bg-light: #ffffff;
            --card-bg-dark: #4a4a4a;
            --border-light: #e0e0e0;
            --border-dark: #666;
            --shadow-light: 0 5px 15px rgba(0, 0, 0, 0.08);
            --shadow-dark: 0 5px 15px rgba(0, 0, 0, 0.3);
            --border-radius: 12px;
            --logout-btn-bg: #dc3545; /* لون أحمر لتسجيل الخروج */
            --logout-btn-hover: #c82333;
        }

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

        header {
            background-color: var(--primary-color);
            color: var(--white);
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
            flex-wrap: wrap; /* Allow elements to wrap on smaller screens */
        }

        header h1 {
            margin: 0;
            font-size: 2.2em;
            font-weight: 700;
              font-family: Arial, Verdana, sans-serif;
        }

        .header-content {
            display: flex;
            align-items: center;
            flex-grow: 1;
            justify-content: space-between; /* Push logout to the far left (right in RTL) */
        }

        .user-info {
            display: flex;
            align-items: center;
            margin-right: 60px; /* Space from h1 */
            margin-left: auto; /* Push to the right in RTL */
        }

        .user-info i {
            margin-left: 10px;
            font-size: 1.5em;
        }

        .user-info span {
            font-size: 1.1em;
            margin-left:30px;
        }

        .logout-btn {
            background-color: var(--logout-btn-bg);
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

        .logout-btn:hover {
            background-color: var(--logout-btn-hover);
            transform: translateY(-2px);
            box-shadow: 0 5px 10px rgba(220, 53, 69, 0.3);
        }

        .logout-btn i {
            margin-left: 8px; /* Space between icon and text */
        }

        main {
            flex-grow: 1;
            padding: 40px 20px;
            max-width: 900px;
            margin: 30px auto;
            background-color: var(--card-bg-light);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-light);
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
            text-align: center; /* Center content within main */
        }

        main h2 {
            color: var(--primary-color);
            margin-bottom: 30px;
            font-size: 2.2em;
            font-weight: 700;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            justify-content: center;
            margin-top: 40px;
        }

        .action-card {
            background-color: var(--light-bg);
            border: 1px solid var(--border-light);
            border-radius: var(--border-radius);
            padding: 25px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s ease, box-shadow 0.3s ease, background-color 0.3s ease;
            text-decoration: none; /* Remove underline from links */
            color: var(--text-color-light); /* Inherit text color */
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            background-color: var(--white);
        }

        .action-card i {
            font-size: 3.5em;
            color: var(--primary-color);
            margin-bottom: 20px;
        }

        .action-card h3 {
            margin: 0;
            font-size: 1.5em;
            font-weight: 600;
            color: var(--text-color-light);
        }

        footer {
            background-color: var(--dark-bg);
            color: var(--white);
            text-align: center;
            padding: 15px 0;
            margin-top: auto;
            box-shadow: 0 -4px 15px rgba(0,0,0,0.2);
        }

        /* Dark Mode styles */
        body.dark-mode {
            background: linear-gradient(to right, #212529, #343a40);
            color: var(--text-color-dark);
        }
        body.dark-mode header {
            background-color: #0056b3;
            box-shadow: 0 4px 15px rgba(0, 86, 179, 0.4);
        }
        body.dark-mode .logout-btn {
            background-color: #b3394c;
        }
        body.dark-mode .logout-btn:hover {
            background-color: #8f2b3b;
        }
        body.dark-mode main {
            background-color: #3f4042;
            box-shadow: var(--shadow-dark);
        }
        body.dark-mode main h2 {
            color: #79c9ff;
        }
        body.dark-mode .action-card {
            background-color: #5a5a5a;
            border-color: var(--border-dark);
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.2);
            color: var(--text-color-dark);
        }
        body.dark-mode .action-card:hover {
            background-color: #6a6a6a;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
        }
        body.dark-mode .action-card i {
            color: #0099ff;
        }
        body.dark-mode .action-card h3 {
            color: var(--text-color-dark);
        }
        body.dark-mode footer {
            background-color: #222;
            box-shadow: 0 -4px 15px rgba(0,0,0,0.4);
        }

        /* Dark Mode Toggle Button */
        .btn-theme-toggle {
            background-color: #6c757d;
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

        body.dark-mode .btn-theme-toggle {
            background-color: #f0ad4e;
        }
        body.dark-mode .btn-theme-toggle:hover {
            background-color: #eea236;
        }
        body.dark-mode .btn-theme-toggle .fa-moon { display: none; }
        body.dark-mode .btn-theme-toggle .fa-sun { display: inline-block; }
 body.dark-mode .logout-btn {
            background-color: #C0392B;
            box-shadow: 0 4px 10px rgba(192, 57, 43, 0.3);
            margin-left:30px;
        }
        body.dark-mode .logout-btn:hover {
            background-color: #A93226;
            box-shadow: 0 8px 18px rgba(192, 57, 43, 0.5);
        }
        /* Responsive adjustments */
        @media (max-width: 768px) {
            header {
                flex-direction: column;
                padding: 15px;
            }
            .header-content {
                flex-direction: column;
                align-items: center;
                width: 100%;
                margin-top: 10px;
            }
            .user-info {
                margin-right: 0;
                margin-bottom: 15px; /* Space between user info and logout button */
            }
            .logout-btn {
                width: 100%;
                justify-content: center;
            }
            main {
                padding: 20px 15px;
                margin: 20px auto;
            }
            main h2 {
                font-size: 2em;
            }
            .actions-grid {
                grid-template-columns: 1fr; /* Stack cards on small screens */
                gap: 20px;
            }
            .action-card i {
                font-size: 3em;
            }
            .action-card h3 {
                font-size: 1.3em;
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
    <h1>منصة مُجمع</h1>
    <div class="header-controls">
        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            <a href="profile.php" style="color: inherit; text-decoration: none;">
                <span>مرحباً، <?php echo $user_full_name; ?></span>
            </a>
            <a href="auth_logout.php" class="header-btn logout-btn">
                <i class="fas fa-sign-out-alt"></i> تسجيل الخروج
            </a>
        </div>
    </div>
</header>

    <main>
           <h2><?php echo $greeting . '<p></p>' ."السيد / ". $user_full_name; ?> </h2>
   

        <div class="actions-grid">
            <a href="submit_worker_form.php" class="action-card">
                <i class="fas fa-file-alt"></i>
                <h3>تقديم استمارة عامل</h3>
            </a>

            <a href="track_status.php" class="action-card">
                <i class="fas fa-search"></i>
                <h3>تتبع حالة الطلبات</h3>
            </a>

            <a href="view_admin_circular_cat.php" class="action-card">
                <i class="fas fa-bullhorn"></i>
                <h3>عرض التعميم الإداري</h3>
            </a>
 <a href="employee_dashboard.php" class="action-card">
            <i class="fa-solid fa-fingerprint"></i>
                <h3>تسجيل الحضور اليومي</h3>
            </a>
 <a href="employee_delegations.php" class="action-card">
    <i class="fa-solid fa-car"></i>
                <h3>تفاويض</h3>
            </a>

 <a href="general_manager.php" class="action-card">
              <i class="fa-solid fa-user-tie"></i>
                <span>نبذة عن المدير العام للشركة</span>
            </a>
            </div>
    </main>

    <footer>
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