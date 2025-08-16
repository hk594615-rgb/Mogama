<?php
// بدء الجلسة
session_start();
require_once 'dbconnect.php'; // تأكد من أن هذا المسار صحيح ويتصل بقاعدة البيانات

// التحقق مما إذا كان المستخدم مسجلاً للدخول
if (!isset($_SESSION['user_id'])) {
    header('Location: auth_login.php');
    exit();
}

// جلب معلومات المستخدم من الجلسة
$user_id = $_SESSION['user_id'];
$user_full_name = htmlspecialchars($_SESSION['full_name'] ?? 'مستخدم');
$user_role = htmlspecialchars($_SESSION['role'] ?? 'غير محدد');

// الحصول على التاريخ والوقت الحاليين لعرضهما
date_default_timezone_set('Asia/Riyadh'); // تعيين المنطقة الزمنية إلى الرياض
$current_datetime = date('Y-m-d H:i:s');

// ----------------------------------------------------
// منطق جلب جميع الإشعارات للمستخدم
// ----------------------------------------------------
$all_notifications = [];

if ($conn) { // تحقق من أن الاتصال بقاعدة البيانات ناجح
    // استعلام لجلب جميع الإشعارات للمستخدم الحالي مع تفاصيل القضية المرتبطة
    $sql_all_notifications = "
        SELECT 
            n.id AS notification_id, 
            n.message, 
            n.is_read, 
            n.created_at, 
            n.link,
            c.case_number, 
            c.plaintiff_name,
            c.session_date,
            c.session_time
        FROM 
            notifications n
        LEFT JOIN 
            cases c ON n.link = c.case_number -- تأكد من أن هذا الشرط صحيح لربط الإشعارات بالقضايا
        WHERE 
            n.user_id = ? 
        ORDER BY 
            n.created_at DESC";

    $stmt_all_notifications = $conn->prepare($sql_all_notifications);
    if ($stmt_all_notifications) {
        $stmt_all_notifications->bind_param("i", $user_id);
        $stmt_all_notifications->execute();
        $result_all_notifications = $stmt_all_notifications->get_result();
        while ($row = $result_all_notifications->fetch_assoc()) {
            $all_notifications[] = $row;
        }
        $stmt_all_notifications->close();
    } else {
        error_log("خطأ في تحضير استعلام جميع الإشعارات: " . $conn->error);
    }

    // إغلاق الاتصال بقاعدة البيانات في نهاية ملف PHP
    $conn->close();
} else {
    error_log("فشل الاتصال بقاعدة البيانات في صفحة عرض كل الإشعارات.");
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>جميع الإشعارات - نظام إدارة الموظفين</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* التنسيقات الأساسية المستوحاة من dashboard.php */
        :root {
            --primary-color: #4A90E2;
            --primary-dark: #357ABD;
            --secondary-color: #5C677C;
            --accent-color: #4CAF50;
            --accent-hover: #388E3C;
            --light-bg: #F0F2F5;
            --white: #FFFFFF;
            --dark-bg: #2C3E50;
            --darker-bg: #233140;
            --text-color-light: #333333;
            --text-color-dark: #E0E0E0;
            --card-bg-light: #FFFFFF;
            --card-bg-dark: #3F5266;
            --border-light: #E0E0E0;
            --border-dark: #5C677C;
            --shadow-light: 0 8px 20px rgba(0, 0, 0, 0.08);
            --shadow-dark: 0 8px 20px rgba(0, 0, 0, 0.4);
            --border-radius-large: 18px;
            --border-radius-small: 10px;
            --logout-btn-bg: #E74C3C;
            --logout-btn-hover: #C0392B;
            --font-primary: 'Cairo', sans-serif;
            --font-secondary: 'IBM Plex Sans Arabic', sans-serif;
        }

        body {
            font-family: var(--font-primary);
            margin: 0;
            padding: 0;
            background: linear-gradient(to bottom right, var(--light-bg), var(--white));
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            color: var(--text-color-light);
            direction: rtl;
            text-align: right;
            transition: background-color 0.5s ease, color 0.5s ease;
            overflow-x: hidden;
        }

        header {
            background-color: var(--primary-color);
            color: var(--white);
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 5px 20px rgba(0, 123, 255, 0.2);
            transition: background-color 0.4s ease, box-shadow 0.4s ease;
            flex-wrap: wrap;
            gap: 15px;
        }

        header h1 {
            margin: 0;
            font-family: var(--font-secondary);
            font-size: 2.2em;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .header-controls {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            margin-right: auto;
            gap: 25px;
        }

        .user-info {
            display: flex;
            align-items: center;
            color: rgba(255, 255, 255, 0.9);
            font-size: 1.1em;
        }

        .user-info i {
            margin-left: 12px;
            font-size: 1.6em;
            color: rgba(255, 255, 255, 0.7);
        }

        .user-info span {
            font-weight: 600;
        }

        .logout-btn {
            background-color: var(--logout-btn-bg);
            color: var(--white);
            border: none;
            border-radius: var(--border-radius-small);
            padding: 12px 25px;
            cursor: pointer;
            font-size: 1em;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            box-shadow: 0 4px 10px rgba(231, 76, 60, 0.2);
        }

        .logout-btn:hover {
            background-color: var(--logout-btn-hover);
            transform: translateY(-3px);
            box-shadow: 0 8px 18px rgba(231, 76, 60, 0.4);
        }

        .logout-btn i {
            margin-left: 10px;
            font-size: 1.1em;
        }

        /* ---------------------------------------------------- */
        /* أنماط المحتوى الرئيسي لجميع الإشعارات */
        /* ---------------------------------------------------- */
        .all-notifications-container {
            flex-grow: 1;
            padding: 50px 30px;
            max-width: 900px; /* عرض مناسب لعرض الإشعارات */
            margin: 40px auto;
            background-color: var(--card-bg-light);
            border-radius: var(--border-radius-large);
            box-shadow: var(--shadow-light);
            transition: background-color 0.4s ease, box-shadow 0.4s ease;
        }

        .all-notifications-container h2 {
            text-align: center;
            color: var(--text-color-light);
            margin-bottom: 40px;
            font-family: var(--font-secondary);
            font-size: 2.5em;
            font-weight: 700;
            position: relative;
            padding-bottom: 15px;
        }

        .all-notifications-container h2::after {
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

        .notifications-list {
            display: flex;
            flex-direction: column;
            gap: 20px; /* مسافة بين الإشعارات */
        }

        .notification-item {
            background-color: var(--white);
            border: 1px solid var(--border-light);
            border-radius: var(--border-radius-small);
            padding: 20px;
            position: relative;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .notification-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }

        .notification-item.unread {
            border-right: 5px solid var(--accent-color); /* شريط جانبي لغير المقروء */
            background-color: rgba(var(--accent-color), 0.05);
            font-weight: 600;
        }
        
        .notification-item .message-text {
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
            display: block;
            font-size: 1.1em;
        }

        .notification-item .details-text {
            font-size: 0.95em;
            color: #666;
            line-height: 1.6;
            margin-bottom: 10px;
        }

        .notification-item .detail-label {
            font-weight: bold;
            color: #555;
            margin-left: 5px;
        }
        .notification-item .created-at-time {
            display: block;
            font-size: 0.8em;
            color: #888;
            margin-top: 5px;
            text-align: left; /* تاريخ الإنشاء على اليسار */
        }

        .mark-as-read-btn {
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: var(--border-radius-small);
            padding: 8px 15px;
            cursor: pointer;
            font-size: 0.9em;
            transition: background-color 0.3s ease, transform 0.2s ease;
            position: absolute;
            bottom: 15px;
            left: 15px; /* زر "مقروء" على اليسار */
        }

        .mark-as-read-btn:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
        }

        .no-notifications {
            padding: 30px;
            text-align: center;
            color: var(--secondary-color);
            font-size: 1.2em;
            background-color: var(--white);
            border-radius: var(--border-radius-small);
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .back-to-dashboard {
            display: inline-block;
            margin-top: 30px;
            text-align: center;
            color: var(--primary-color);
            font-weight: 600;
            text-decoration: none;
            padding: 10px 20px;
            border: 2px solid var(--primary-color);
            border-radius: var(--border-radius-small);
            transition: all 0.3s ease;
        }

        .back-to-dashboard:hover {
            background-color: var(--primary-color);
            color: var(--white);
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }

        footer {
            background-color: var(--dark-bg);
            color: var(--white);
            text-align: center;
            padding: 20px 0;
            margin-top: auto;
            box-shadow: 0 -5px 20px rgba(0,0,0,0.25);
            transition: background-color 0.4s ease, box-shadow 0.4s ease;
        }

        .footer-datetime {
            font-size: 0.9em;
            opacity: 0.8;
            margin-bottom: 8px;
            font-family: var(--font-secondary);
        }

        /* Dark Mode styles */
        body.dark-mode {
            background: linear-gradient(to bottom right, var(--dark-bg), var(--darker-bg));
            color: var(--text-color-dark);
        }
        body.dark-mode header {
            background-color: var(--primary-dark);
            box-shadow: 0 5px 20px rgba(53, 123, 189, 0.4);
        }
        body.dark-mode .all-notifications-container {
            background-color: var(--card-bg-dark);
            box-shadow: var(--shadow-dark);
        }
        body.dark-mode .all-notifications-container h2 {
            color: var(--text-color-dark);
        }
        body.dark-mode .all-notifications-container h2::after {
            background-color: var(--accent-color);
        }
        body.dark-mode .notification-item {
            background-color: var(--card-bg-dark);
            border-color: var(--border-dark);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
        }
        body.dark-mode .notification-item.unread {
            border-right-color: var(--accent-hover);
            background-color: rgba(var(--accent-hover), 0.1);
        }
        body.dark-mode .notification-item .message-text {
            color: var(--text-color-dark);
        }
        body.dark-mode .notification-item .details-text {
            color: #ccc;
        }
        body.dark-mode .notification-item .detail-label {
            color: #aaa;
        }
        body.dark-mode .notification-item .created-at-time {
            color: #bbb;
        }
        body.dark-mode .mark-as-read-btn {
            background-color: var(--primary-dark);
            color: var(--text-color-dark);
        }
        body.dark-mode .mark-as-read-btn:hover {
            background-color: var(--primary-color);
        }
        body.dark-mode .no-notifications {
            background-color: var(--card-bg-dark);
            box-shadow: 0 2px 8px rgba(0,0,0,0.3);
        }
        body.dark-mode .back-to-dashboard {
            color: var(--primary-dark);
            border-color: var(--primary-dark);
        }
        body.dark-mode .back-to-dashboard:hover {
            background-color: var(--primary-dark);
            color: var(--white);
        }
        body.dark-mode footer {
            background-color: #1A242F;
            box-shadow: 0 -5px 20px rgba(0,0,0,0.5);
        }

        /* Responsive design */
        @media (max-width: 768px) {
            header {
                flex-direction: column;
                padding: 20px;
                text-align: center;
            }
            header h1 {
                font-size: 1.8em;
                margin-bottom: 15px;
            }
            .header-controls {
                flex-direction: column;
                align-items: center;
                width: 100%;
                margin-top: 15px;
                gap: 15px;
            }
            .user-info {
                margin-left: 0;
                margin-bottom: 10px;
            }
            .logout-btn {
                width: 80%;
                max-width: 250px;
            }
            .all-notifications-container {
                padding: 30px 20px;
                margin: 30px auto;
            }
            .all-notifications-container h2 {
                font-size: 2em;
                margin-bottom: 30px;
            }
            .notification-item {
                padding: 15px;
            }
            .mark-as-read-btn {
                position: static; /* زر "مقروء" أسفل النص في الجوال */
                margin-top: 10px;
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            header {
                padding: 15px;
            }
            header h1 {
                font-size: 1.6em;
            }
            .user-info span {
                font-size: 1em;
            }
            .logout-btn {
                padding: 10px 20px;
                font-size: 0.9em;
            }
            .all-notifications-container {
                padding: 20px 15px;
            }
            .all-notifications-container h2 {
                font-size: 1.8em;
            }
            .notification-item .message-text {
                font-size: 1em;
            }
            .notification-item .details-text {
                font-size: 0.85em;
            }
        }
    </style>
</head>
<body>

    <header>
        <h1>جميع الإشعارات</h1>
        <div class="header-controls">
            <div class="user-info">
                <i class="fas fa-user-circle"></i>
                <span>مرحباً، <?php echo htmlspecialchars($user_full_name); ?> (الدور: <?php echo htmlspecialchars($user_role); ?>)</span>
            </div>
            <a href="logout.php" class="logout-btn"> <i class="fas fa-sign-out-alt"></i> تسجيل الخروج</a>
        </div>
    </header>

    <main class="all-notifications-container">
        <h2>كل إشعاراتك</h2>

        <div class="notifications-list">
            <?php if (!empty($all_notifications)): ?>
                <?php foreach ($all_notifications as $notification): ?>
                    <div class="notification-item <?php echo $notification['is_read'] ? '' : 'unread'; ?>" id="notification-<?php echo htmlspecialchars($notification['notification_id']); ?>">
                        <span class="message-text"><?php echo htmlspecialchars($notification['message']); ?></span>
                        <div class="details-text">
                            <?php if (!empty($notification['case_number'])): ?>
                                <span class="detail-label">رقم القضية:</span> <?php echo htmlspecialchars($notification['case_number']); ?><br>
                            <?php endif; ?>
                            <?php if (!empty($notification['plaintiff_name'])): ?>
                                <span class="detail-label">المدعي:</span> <?php echo htmlspecialchars($notification['plaintiff_name']); ?><br>
                            <?php endif; ?>
                            <?php 
                            // حساب المدة المتبقية حتى تاريخ الجلسة
                            if (!empty($notification['session_date'])) {
                                $sessionDateTimeStr = $notification['session_date'] . ' ' . $notification['session_time'];
                                try {
                                    $sessionDateTime = new DateTime($sessionDateTimeStr);
                                    $now = new DateTime();
                                    $interval = $now->diff($sessionDateTime);
                                    $remainingTime = '';

                                    if ($interval->invert == 1) { // إذا كان التاريخ في الماضي
                                        $remainingTime = 'انتهت';
                                    } else {
                                        if ($interval->y > 0) $remainingTime .= $interval->y . ' سنة ';
                                        if ($interval->m > 0) $remainingTime .= $interval->m . ' شهر ';
                                        if ($interval->d > 0) $remainingTime .= $interval->d . ' يوم ';
                                        if ($interval->h > 0) $remainingTime .= $interval->h . ' ساعة ';
                                        if ($interval->i > 0) $remainingTime .= $interval->i . ' دقيقة ';
                                        
                                        if (empty($remainingTime)) {
                                            $remainingTime = 'قريبا جداً';
                                        } else {
                                            $remainingTime = 'متبقي: ' . trim($remainingTime);
                                        }
                                    }
                                    echo '<span class="detail-label">الوقت المتبقي للجلسة:</span> ' . htmlspecialchars($remainingTime);
                                } catch (Exception $e) {
                                    echo '<span class="detail-label">الوقت المتبقي للجلسة:</span> تاريخ غير صالح';
                                    error_log("خطأ في تحليل تاريخ الجلسة للإشعار ID: " . $notification['notification_id'] . " - " . $e->getMessage());
                                }
                            }
                            ?>
                        </div>
                        <small class="created-at-time">تم الإنشاء: <?php echo date('Y-m-d H:i', strtotime($notification['created_at'])); ?></small>
                        <?php if (!$notification['is_read']): // عرض زر "مقروء" فقط إذا لم يكن مقروءاً ?>
                            <button class="mark-as-read-btn" data-notification-id="<?php echo htmlspecialchars($notification['notification_id']); ?>">
                                وضع علامة كمقروء
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-notifications">لا توجد إشعارات لعرضها حالياً.</div>
            <?php endif; ?>
        </div>

        <div style="text-align: center; margin-top: 30px;">
            <a href="dashboard.php" class="back-to-dashboard">العودة إلى لوحة التحكم</a>
        </div>
    </main>

    <footer>
        <p class="footer-datetime">الوقت الحالي على الخادم: <?php echo $current_datetime; ?></p>
        <p>&copy; 2025 نظام إدارة الموظفين. جميع الحقوق محفوظة.</p>
    </footer>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const body = document.body;

            // دالة لحفظ الوضع المختار
            function saveThemePreference(theme) {
                localStorage.setItem('theme', theme);
            }

            // دالة لتحميل الوضع المختار
            function loadThemePreference() {
                const savedTheme = localStorage.getItem('theme');
                if (savedTheme === 'dark') {
                    body.classList.add('dark-mode');
                } else {
                    body.classList.remove('dark-mode');
                }
            }

            // تطبيق الوضع المختار عند تحميل الصفحة
            loadThemePreference();

            // معالج حدث لزر "وضع علامة كمقروء"
            $(document).on('click', '.mark-as-read-btn', function(e) {
                e.stopPropagation();
                var notificationId = $(this).data('notification-id');
                var $notificationItem = $('#notification-' + notificationId);
                var $thisButton = $(this); // حفظ مرجع للزر

                $.ajax({
                    url: 'update_notification_status.php', // نفس الملف المستخدم في dashboard.php
                    type: 'POST',
                    data: { id: notificationId, is_read: 1 },
                    success: function(response) {
                        if (response.trim() === 'success') {
                            $notificationItem.removeClass('unread').addClass('read'); // إزالة فئة "غير مقروء"
                            $thisButton.remove(); // إزالة زر "وضع علامة كمقروء"
                            // يمكنك إضافة أي تحديثات أخرى لواجهة المستخدم هنا
                            // مثل تغيير لون أو شكل الإشعار ليعكس أنه مقروء
                            // إذا كانت جميع الإشعارات قد أصبحت مقروءة، يمكنك عرض رسالة "لا توجد إشعارات جديدة"
                        } else {
                            alert('حدث خطأ أثناء تحديث الإشعار: ' + response);
                        }
                    },
                    error: function(xhr, status, error) {
                        alert('حدث خطأ في الاتصال بالخادم: ' + error);
                        console.error('AJAX error:', status, error, xhr.responseText);
                    }
                });
            });
        });
    </script>
</body>
</html>