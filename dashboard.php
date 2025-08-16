<?php
// بدء الجلسة
session_start();
require_once 'dbconnect.php'; // تأكد من أن هذا المسار صحيح ويتصل بقاعدة البيانات

// التحقق مما إذا كان المستخدم مسجلاً للدخول باستخدام 'user_id'
// إذا لم يكن كذلك، قم بإعادة توجيهه إلى صفحة تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header('Location: auth_login.php');
    exit();
}
$expired_and_expiring_count = 0;

if ($conn) {
    // الحصول على التاريخ الحالي
    $current_date = date('Y-m-d');
    // الحصول على التاريخ بعد 10 أيام
    $ten_days_from_now = date('Y-m-d', strtotime('+10 days'));

    // استعلام لجلب عدد الشهادات المنتهية (expiry_date <= اليوم)
    // والشهادات التي ستنتهي خلال 10 أيام (expiry_date > اليوم و expiry_date <= اليوم + 10 أيام)
    $sql_count = "SELECT COUNT(*) AS total_count FROM certificates WHERE expiry_date <= ? OR (expiry_date > ? AND expiry_date <= ?)";

    if ($stmt = $conn->prepare($sql_count)) {
        $stmt->bind_param("sss", $current_date, $current_date, $ten_days_from_now);
        $stmt->execute();
        $result_count = $stmt->get_result();
        $row_count = $result_count->fetch_assoc();
        $expired_and_expiring_count = $row_count['total_count'];
        $stmt->close();
    } else {
        // يمكنك إضافة معالجة للأخطاء هنا، مثلاً:
        // error_log("Error preparing statement for certificate count: " . $conn->error);
    }
}
// جلب معلومات المستخدم من الجلسة
$user_id = $_SESSION['user_id']; // لا يزال مستخدماً لجلب إشعارات المستخدم الخاصة
$user_full_name = htmlspecialchars($_SESSION['full_name'] ?? 'مستخدم');
$user_role = htmlspecialchars($_SESSION['role'] ?? 'غير محدد');

// الحصول على التاريخ والوقت الحاليين لعرضهما
date_default_timezone_set('Asia/Riyadh'); // تعيين المنطقة الزمنية إلى الرياض
$current_datetime = date('Y-m-d H:i:s'); // صيغة السنة-الشهر-اليوم الساعة:الدقيقة:الثانية

// تحديد التحية بناءً على الوقت
$current_hour = date('H'); // الساعة بصيغة 24 ساعة
$greeting = '';
if ($current_hour >= 0 && $current_hour < 12) {
    $greeting = 'صباح الخير';
} else {
    $greeting = 'مساء الخير';
}


// ----------------------------------------------------
// منطق جلب الإشعارات
// ----------------------------------------------------
$unread_notifications_count = 0;
$notifications = [];
// متغير جديد لعدد القضايا القريبة
$upcoming_cases_count = 0; 
$upcoming_cases_details = []; // مصفوفة لتخزين تفاصيل القضايا القريبة

if ($conn) { // تحقق من أن الاتصال بقاعدة البيانات ناجح
    // استعلام لجلب عدد الإشعارات غير المقروءة للمستخدم الحالي
    $stmt_unread_count = $conn->prepare("SELECT COUNT(*) AS unread_count FROM notifications WHERE user_id = ? AND is_read = 0");
    if ($stmt_unread_count) {
        $stmt_unread_count->bind_param("i", $user_id);
        $stmt_unread_count->execute();
        $result_unread_count = $stmt_unread_count->get_result();
        $row_unread_count = $result_unread_count->fetch_assoc();
        $unread_notifications_count = $row_unread_count['unread_count'];
        $stmt_unread_count->close();
    } else {
        error_log("خطأ في تحضير استعلام عدد الإشعارات غير المقروءة: " . $conn->error);
    }

    // ----------------------------------------------------
    // منطق جلب عدد القضايا المتبقي عليها يومان أو أقل (للمدير فقط كما هو موجود)
    // ----------------------------------------------------
    $today = date('Y-m-d');
    $two_days_from_now = date('Y-m-d', strtotime('+2 days'));

    $stmt_cases_nearby = $conn->prepare("SELECT COUNT(*) AS upcoming_count 
                                        FROM cases 
                                        WHERE session_date >= ? AND session_date <= ? 
                                        AND (? = 'مدير')"); 
    
    if ($stmt_cases_nearby) {
        $stmt_cases_nearby->bind_param("sss", $today, $two_days_from_now, $user_role); 
        $stmt_cases_nearby->execute();
        $result_cases_nearby = $stmt_cases_nearby->get_result();
        $row_cases_nearby = $result_cases_nearby->fetch_assoc();
        $upcoming_cases_count = $row_cases_nearby['upcoming_count'];
        $stmt_cases_nearby->close();
    } else {
        error_log("خطأ في تحضير استعلام القضايا القريبة (عدد): " . $conn->error);
    }
    // ----------------------------------------------------
    // نهاية منطق جلب عدد القضايا القريبة
    // ----------------------------------------------------

    // ----------------------------------------------------
    // منطق جلب تفاصيل القضايا القريبة للعرض في شريط الإشعارات (لأي مستخدم)
    // ----------------------------------------------------

    
    $stmt_upcoming_cases_details = $conn->prepare("
        SELECT 
            case_number, 
            plaintiff_name, 
            session_date, 
            session_time
        FROM 
            cases 
        WHERE 
            session_date >= ? AND session_date <= ?
        ORDER BY 
            session_date ASC, session_time ASC
        LIMIT 5"); // يمكنك تعديل الحد الأقصى للقضايا المعروضة

    if ($stmt_upcoming_cases_details) {
        $stmt_upcoming_cases_details->bind_param("ss", $today, $two_days_from_now);
        $stmt_upcoming_cases_details->execute();
        $result_upcoming_cases_details = $stmt_upcoming_cases_details->get_result();
        while ($row = $result_upcoming_cases_details->fetch_assoc()) {
            $upcoming_cases_details[] = $row;
        }
        $stmt_upcoming_cases_details->close();
    } else {
        error_log("خطأ في تحضير استعلام تفاصيل القضايا القريبة: " . $conn->error);
    }
    // ----------------------------------------------------
    // نهاية منطق جلب تفاصيل القضايا القريبة
    // ----------------------------------------------------

    // استعلام لجلب آخر 5 إشعارات مع تفاصيل القضية المرتبطة بها
    // تم إضافة LEFT JOIN لجلب تفاصيل القضية
    // ملاحظة هامة: نعتمد هنا على أن notifications.link يحتوي على cases.case_number
    // إذا كان link يحتوي على case_id بدلاً من case_number، فستحتاج لتعديل ON n.link = c.case_id
    $sql_notifications_with_cases = "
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
            n.created_at DESC 
        LIMIT 5";

    $stmt_notifications_details = $conn->prepare($sql_notifications_with_cases);
    if ($stmt_notifications_details) {
        $stmt_notifications_details->bind_param("i", $user_id);
        $stmt_notifications_details->execute();
        $result_notifications_details = $stmt_notifications_details->get_result();
        while ($row = $result_notifications_details->fetch_assoc()) {
            $notifications[] = $row;
        }
        $stmt_notifications_details->close();
    } else {
        error_log("خطأ في تحضير استعلام تفاصيل الإشعارات: " . $conn->error);
    }

    // إغلاق الاتصال بقاعدة البيانات في نهاية ملف PHP
    $conn->close(); 
} else {
    error_log("فشل الاتصال بقاعدة البيانات في لوحة التحكم.");
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة منصة مُجمع</title>
      <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* التنسيقات الأساسية للجسم والخطوط */
        :root {
            /* الألوان الأساسية */
            --primary-color: #4A90E2; /* أزرق سماوي عصري */
            --primary-dark: #357ABD; /* أزرق أغمق للوضع الداكن */
            --secondary-color: #5C677C; /* رمادي دافئ */
            --accent-color: #4CAF50; /* أخضر ناعم */
            --accent-hover: #388E3C;
            --light-bg: #F0F2F5; /* خلفية فاتحة جداً */
            --white: #FFFFFF;
            --dark-bg: #2C3E50; /* خلفية داكنة جداً (أزرق غامق) */
            --darker-bg: #233140; /* أغمق قليلاً للوضع الداكن */
            --text-color-light: #333333;
            --text-color-dark: #E0E0E0;
            --card-bg-light: #FFFFFF;
            --card-bg-dark: #3F5266; /* لون بطاقة داكن */
            --border-light: #E0E0E0;
            --border-dark: #5C677C;
            --shadow-light: 0 8px 20px rgba(0, 0, 0, 0.08); /* ظل خفيف وناعم */
            --shadow-hover-light: 0 15px 30px rgba(0, 0, 0, 0.15); /* ظل أعمق عند التحويم */
            --shadow-dark: 0 8px 20px rgba(0, 0, 0, 0.4);
            --shadow-hover-dark: 0 15px 30px rgba(0, 0, 0, 0.6);
            --border-radius-large: 18px; /* حواف أكثر دائرية */
            --border-radius-small: 10px;
            --logout-btn-bg: #E74C3C; /* أحمر جذاب */
            --logout-btn-hover: #C0392B;

            /* الخطوط */
            --font-primary: 'Cairo', sans-serif;
            --font-secondary: 'IBM Plex Sans Arabic', sans-serif;
        }

        body {
            font-family: var(--font-primary);
            margin: 0;
            padding: 0;
            background: linear-gradient(to bottom right, var(--light-bg), var(--white)); /* تدرج لوني جديد */
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            color: var(--text-color-light);
            direction: rtl; /* من اليمين لليسار للعربية */
            text-align: right;
            transition: background-color 0.5s ease, color 0.5s ease;
            overflow-x: hidden; /* منع التمرير الأفقي */
        }

        /* شريط الرأس (Header) */
        header {
            background-color: var(--primary-color);
            color: var(--white);
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 5px 20px rgba(0, 123, 255, 0.2); /* ظل أزرق خفيف */
            transition: background-color 0.4s ease, box-shadow 0.4s ease;
            flex-wrap: wrap;
            gap: 15px; /* مسافة بين العناصر في الهيدر */
            position: relative; /* لإحتواء زر الإشعارات المنسدل */
        }

        header h1 {
           margin: 0;

  font-size: 2.6em;
  font-weight: 700;
  letter-spacing: 0.5px;
  font-family: Arial, Verdana, sans-serif;
        }

        .header-controls {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            margin-right: auto;
            gap: 25px; /* مسافة أكبر بين عناصر التحكم */
        }

        .user-info {
            display: flex;
            align-items: center;
            color: rgba(255, 255, 255, 0.9); /* نص أفتح قليلاً */
            font-size: 1.1em;
        }

        .user-info i {
            margin-left: 12px;
            font-size: 1.6em;
            color: rgba(255, 255, 255, 0.7); /* لون أيقونة أفتح */
        }

        .user-info span {
            font-weight: 600;
        }

        .logout-btn {
            background-color: var(--logout-btn-bg);
            color: var(--white);
            border: none;
            border-radius: var(--border-radius-small); /* حواف دائرية للزر */
            padding: 12px 25px;
            cursor: pointer;
            font-size: 1em;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center; /* توسيط المحتوى */
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            box-shadow: 0 4px 10px rgba(231, 76, 60, 0.2); /* ظل أحمر خفيف */
        }

        .logout-btn:hover {
            background-color: var(--logout-btn-hover);
            transform: translateY(-3px); /* تأثير رفع أوضح */
            box-shadow: 0 8px 18px rgba(231, 76, 60, 0.4);
        }

        .logout-btn i {
            margin-left: 10px; /* مسافة بين الأيقونة والنص */
            font-size: 1.1em;
        }

        /* ---------------------------------------------------- */
        /* أنماط زر الإشعارات والعداد والقائمة المنسدلة */
        /* ---------------------------------------------------- */
        .notifications-dropdown-container {
            position: relative;
            display: inline-block;
            margin-left: 20px; /* مسافة عن باقي عناصر الهيدر */
        }

        .notifications-button {
            background-color: transparent;
            border: none;
            color: var(--white);
            font-size: 1.6em;
            cursor: pointer;
            position: relative;
            padding: 5px; /* لتوفير مساحة للنقر */
            transition: color 0.3s ease;
        }

        .notifications-button:hover {
            color: rgba(255, 255, 255, 0.8);
        }

        .notification-badge {
            position: absolute;
            top: 11px;
            right: 20px;
            background-color: #FF5722; /* لون برتقالي للإشعارات الجديدة */
            color: white;
            border-radius: 50%;
            padding: 2px 14px;
            font-size: 0.7em;
            font-weight: bold;
            min-width: 1px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            animation: pulse 1.5s infinite; /* تأثير نبض للإشعارات الجديدة */
            display: <?php echo ($unread_notifications_count > 0) ? 'block' : 'none'; ?>; /* إظهار/إخفاء بناءً على العدد */
        }

        /* إضافة بادج جديد للقضايا القريبة */
        .upcoming-cases-badge {
            position: absolute;
            bottom: -5px; /* ضعها أسفل الجرس أو بجانبه */
            right: -5px; /* أو أزحها لليسار إذا كانت فوق الجرس */
            background-color: var(--accent-color); /* لون أخضر للقضايا القريبة */
            color: white;
            border-radius: 50%;
            padding: 2px 7px;
            font-size: 0.7em;
            font-weight: bold;
            min-width: 20px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            animation: bounce 2s infinite; /* تأثير آخر لجذب الانتباه */
            display: <?php echo ($upcoming_cases_count > 0) ? 'block' : 'none'; ?>; /* إظهار/إخفاء بناءً على العدد */
            /* جعلها تظهر أعلى العداد الرئيسي إذا تداخلت */
            z-index: 1002; 
        }

        @keyframes pulse {
            0% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.1); opacity: 0.8; }
            100% { transform: scale(1); opacity: 1; }
        }

        /* Keyframes لتأثير الـ bounce للبادج الجديد */
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-5px);
            }
            60% {
                transform: translateY(-2px);
            }
        }


        .notifications-dropdown-content {
            display: none;
            position: absolute;
            background-color: var(--card-bg-light);
            min-width: 350px; /* تم زيادة العرض ليتسع للمعلومات الجديدة */
            box-shadow: var(--shadow-light);
            z-index: 1001;
            border-radius: var(--border-radius-small);
            right: 0; /* لتظهر القائمة من اليمين إلى اليسار */
            margin-top: 10px; /* مسافة أسفل الزر */
            border: 1px solid var(--border-light);
            max-height: 400px; /* ارتفاع أقصى */
            overflow-y: auto; /* تمكين التمرير إذا زادت الإشعارات */
        }

        .notifications-dropdown-content.show {
            display: block;
        }

        .notification-item {
            display: block; /* لضمان أن كل عنصر إشعار يأخذ سطرًا جديدًا */
            color: var(--text-color-light);
            padding: 12px 16px;
            text-decoration: none;
            border-bottom: 1px solid var(--border-light);
            font-size: 0.95em;
            transition: background-color 0.2s ease;
            position: relative; /* للمساعدة في تحديد موقع زر "مقروء" */
        }

        .notification-item:last-child {
            border-bottom: none;
        }

        .notification-item:hover {
            background-color: var(--light-bg);
        }

        .notification-item.unread {
            font-weight: 600;
            background-color: rgba(var(--primary-color), 0.05); /* خلفية خفيفة لغير المقروءة */
        }
        
        /* تفاصيل الإشعارات داخل كل عنصر */
        .notification-item .message-text {
            font-weight: bold;
            color: #333; /* لون الرسالة الأساسية */
            margin-bottom: 5px;
            display: block; /* لجعلها تأخذ سطرًا خاصًا */
        }

        .notification-item .details-text {
            font-size: 0.85em;
            color: #666; /* لون تفاصيل أفتح */
            line-height: 1.5;
        }

        .notification-item .detail-label {
            font-weight: bold;
            color: #555;
            margin-left: 5px; /* مسافة بين التسمية والقيمة */
        }
        .notification-item .created-at-time {
            display: block;
            font-size: 0.75em;
            color: #888;
            margin-top: 5px;
        }

        .no-notifications {
            padding: 15px;
            text-align: center;
            color: var(--secondary-color);
        }

        .notifications-dropdown-content .view-all-link {
            text-align: center;
            font-weight: bold;
            border-top: 1px solid var(--border-light);
            padding: 10px 16px;
            display: block;
            color: var(--primary-color);
            transition: background-color 0.2s ease;
        }
        .notifications-dropdown-content .view-all-link:hover {
            background-color: var(--light-bg);
        }

        /* زر وضع علامة كمقروء داخل كل إشعار */
        .mark-as-read-btn {
            background: none;
            border: none;
            color: #007bff; /* لون أزرق لزر القراءة */
            cursor: pointer;
            font-size: 0.75em;
            position: absolute;
            top: 5px;
            left: 5px; /* ضع الزر في الزاوية اليسرى العلوية */
            padding: 3px 8px;
            border-radius: 5px;
            background-color: rgba(0, 123, 255, 0.1);
            transition: background-color 0.2s ease, color 0.2s ease;
        }
        .mark-as-read-btn:hover {
            background-color: #007bff;
            color: white;
            text-decoration: none;
        }

        /* ---------------------------------------------------- */
        /* نهاية أنماط الإشعارات */
        /* ---------------------------------------------------- */


        /* المحتوى الرئيسي للوحة التحكم */
        .dashboard-main {
            flex-grow: 1;
            padding: 50px 30px; /* مسافة داخلية أكبر */
            max-width: 1300px; /* عرض أقصى أوسع قليلاً */
            margin: 40px auto; /* مسافة أكبر من الأعلى والأسفل */
            background-color: var(--card-bg-light);
            border-radius: var(--border-radius-large); /* حواف أكثر دائرية */
            box-shadow: var(--shadow-light);
            transition: background-color 0.4s ease, box-shadow 0.4s ease;
        }

        .dashboard-main h2 {
            text-align: center;
            color: var(--text-color-light);
            margin-bottom: 50px; /* مسافة أكبر بعد العنوان */
            font-family: var(--font-secondary);
            font-size: 2.5em; /* حجم أكبر للعنوان */
            font-weight: 700;
            position: relative; /* لتحديد خط سفلي */
            padding-bottom: 15px;
        }

        .dashboard-main h2::after { /* خط تزييني أسفل العنوان */
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background-color: var(--primary-color);
            border-radius: 2px;
        }

        /* حاوية صفوف الأيقونات */
        .icons-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr); /* 4 أعمدة ثابتة */
            gap: 35px; /* مسافة أكبر بين البطاقات */
            justify-content: center;
        }

        /* تصميم أيقونة المستطيل (البطاقة) */
        .icon-rectangle {
            background-color: var(--card-bg-light);
            border: 1px solid var(--border-light);
            border-radius: var(--border-radius-large); /* حواف أكثر دائرية */
            padding: 30px; /* مسافة داخلية أكبر */
            text-decoration: none;
            color: white;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-light);
            position: relative;
            overflow: hidden; /* لإخفاء أي شيء يتجاوز الحدود الدائرية */
            will-change: transform, box-shadow; /* تحسين الأداء */
        }

        .icon-rectangle::before { /* تأثير خلفي عند التحويم */
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, var(--primary-color), var(--accent-color));
            opacity: 0;
            transition: opacity 0.4s ease;
            z-index: 0;
            border-radius: var(--border-radius-large);
            color: black;
        }

        .icon-rectangle:hover::before {
            opacity: 0.1; /* شفافية خفيفة للون التدرج */
        }

        .icon-rectangle:hover {
            border-color: var(--primary-color); /* لون الحدود عند التحويم */
            transform: translateY(-10px); /* تأثير رفع أوضح */
            box-shadow: var(--shadow-hover-light); /* ظل أعمق وأكثر انتشاراً */
        }

        .icon-rectangle i {
            font-size: 4.5em; /* حجم أيقونة أكبر */
            margin-bottom: 20px;
            color: var(--primary-color); /* لون أيقونة مطابق للأساسي */
            transition: color 0.3s ease, transform 0.3s ease;
            z-index: 1; /* لجعل الأيقونة فوق التأثير الخلفي */
        }

        .icon-rectangle:hover i {
            color: var(--accent-color); /* لون الأيقونة يتغير عند التحويم */
            transform: scale(1.1); /* تكبير الأيقونة قليلاً */
        }

        .icon-rectangle span {
            font-size: 1.35em; /* حجم نص أكبر */
            font-weight: 600;
            color: black;
            transition: color 0.3s ease;
            z-index: 1; /* لجعل النص فوق التأثير الخلفي */
        }

        .icon-rectangle:hover span {
            color: var(--text-color-light); /* يمكن أن يتغير ليتناسق مع اللون الخلفي إذا أردت */
        }

        /* تذييل الصفحة (Footer) */
        footer {
            background-color: var(--dark-bg);
            color: var(--white);
            text-align: center;
            padding: 20px 0; /* مسافة داخلية أكبر */
            margin-top: auto;
            box-shadow: 0 -5px 20px rgba(0,0,0,0.25);
            transition: background-color 0.4s ease, box-shadow 0.4s ease;
        }
/* أضف هذا إلى ملف الـ CSS الخاص بك */

.certificates-button {
    background-color: #17a2b8; /* لون أزرق سماوي، يمكنك تغييره */
    color: black;
    padding: 12px 25px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 1.1em;
    transition: background-color 0.3s ease, transform 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none; /* لإزالة التسطير تحت الرابط */
    box-shadow: 0 4px 10px rgba(23, 162, 184, 0.2);
    margin: 10px; /* لترك مسافة حول الزر إذا كان هناك أزرار أخرى */
}

.certificates-button:hover {
    background-color: #138496; /* لون أغمق عند المرور بالفأرة */
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(23, 162, 184, 0.3);
}
.badge {
    position: absolute;
    top: 9px; /* لتحريك الشارة للأعلى فوق الزر */
    right: 13px; /* لتحريك الشارة لليمين فوق الزر */
background-color: #007bff; /* أزرق */
color: white; /* أبيض */
    font-size: 0.7em;
    font-weight: bold;
    padding: 3px 7px;
    border-radius: 50%; /* لجعلها دائرية */
    min-width: 20px; /* لضمان حجم كافٍ للرقم */
    text-align: center;
    line-height: 1;
    box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    display: flex;
    align-items: center;
    justify-content: center;
}
/* إذا كان لديك بالفعل .add-button-container من الكود السابق، تأكد من تعديل الـ margin إذا لزم الأمر */
.action-button-container {
    text-align: center;
    margin-bottom: 30px; /* أو حسب الحاجة */
}
        .footer-datetime {
            font-size: 0.9em;
            opacity: 0.8;
            margin-bottom: 8px;
            font-family: var(--font-secondary);
        }

        /* --------------------------------------------------- */
        /* أنماط زر تبديل الوضع (Dark Mode Toggle Button) */
        /* --------------------------------------------------- */
        .btn-theme-toggle {
            background-color: var(--secondary-color); /* رمادي للزر */
            color: white;
            border: none;
            border-radius: 50%;
            width: 55px; /* حجم أكبر للزر */
            height: 55px;
            display: flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
            font-size: 1.6em; /* حجم أيقونة أكبر */
            position: fixed;
            bottom: 30px; /* مسافة أكبر */
            left: 30px; /* مسافة أكبر (مناسب للغة العربية) */
            z-index: 1000;
            box-shadow: 0 6px 15px rgba(0,0,0,0.25);
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
        }

        .btn-theme-toggle:hover {
            background-color: #7B879B; /* رمادي أفتح عند التحويم */
            transform: translateY(-3px) scale(1.05); /* تأثير رفع وتكبير خفيف */
            box-shadow: 0 10px 20px rgba(0,0,0,0.35);
        }

        /* إخفاء وإظهار الأيقونات */
        .btn-theme-toggle .fa-moon { display: inline-block; }
        .btn-theme-toggle .fa-sun { display: none; }

        /* --------------------------------------------------- */
        /* أنماط الوضع الداكن (Dark Mode) - يتم تطبيقها عندما يكون لـ body الفئة dark-mode */
        /* --------------------------------------------------- */
        body.dark-mode {
            background: linear-gradient(to bottom right, var(--dark-bg), var(--darker-bg));
            color: var(--text-color-dark);
        }

        body.dark-mode header {
            background-color: var(--primary-dark);
            box-shadow: 0 5px 20px rgba(53, 123, 189, 0.4);
        }

        body.dark-mode .dashboard-main {
            background-color: var(--card-bg-dark);
            box-shadow: var(--shadow-dark);
        }

        body.dark-mode .dashboard-main h2 {
            color: var(--text-color-dark);
        }

        body.dark-mode .dashboard-main h2::after {
            background-color: var(--accent-color); /* لون مختلف للخط في الوضع الداكن */
        }

        body.dark-mode .icon-rectangle {
            background-color: var(--card-bg-dark);
            border-color: var(--border-dark);
            box-shadow: var(--shadow-dark);
        }

        body.dark-mode .icon-rectangle::before {
            background: linear-gradient(45deg, var(--primary-dark), var(--accent-hover));
        }

        body.dark-mode .icon-rectangle:hover {
            border-color: var(--primary-dark);
            box-shadow: var(--shadow-hover-dark);
        }

        body.dark-mode .icon-rectangle i {
            color: var(--accent-color); /* لون أيقونة مختلف في الوضع الداكن */
        }

        body.dark-mode .icon-rectangle:hover i {
            color: var(--primary-color); /* لون أيقونة مختلف للتحويم في الوضع الداكن */
        }

        body.dark-mode .icon-rectangle span {
            color: var(--text-color-dark);
        }

        body.dark-mode .icon-rectangle:hover span {
            color: var(--white);
        }

        body.dark-mode footer {
            background-color: #1A242F; /* خلفية أغمق للفوتر */
            box-shadow: 0 -5px 20px rgba(0,0,0,0.5);
        }

        /* زر تبديل الوضع في الوضع الداكن */
        body.dark-mode .btn-theme-toggle {
            background-color: #F39C12; /* لون برتقالي للزر */
        }
        body.dark-mode .btn-theme-toggle:hover {
            background-color: #E67E22;
        }
        /* تبديل أيقونات زر الوضع الداكن */
        body.dark-mode .btn-theme-toggle .fa-moon { display: none; }
        body.dark-mode .btn-theme-toggle .fa-sun { display: inline-block; }

        /* أنماط الوضع الداكن للإشعارات */
        body.dark-mode .notifications-button {
            color: var(--text-color-dark);
        }
        body.dark-mode .notifications-button:hover {
            color: rgba(255, 255, 255, 0.7);
        }
        body.dark-mode .notifications-dropdown-content {
            background-color: var(--card-bg-dark);
            box-shadow: var(--shadow-dark);
            border: 1px solid var(--border-dark);
        }
        body.dark-mode .notifications-dropdown-content .notification-item {
            color: var(--text-color-dark);
            border-bottom: 1px solid var(--border-dark);
        }
        body.dark-mode .notifications-dropdown-content .notification-item:hover {
            background-color: var(--darker-bg);
        }
        body.dark-mode .notifications-dropdown-content .notification-item.unread {
            background-color: rgba(var(--accent-color), 0.1);
        }
        body.dark-mode .notifications-dropdown-content .no-notifications {
            color: var(--secondary-color);
        }
        body.dark-mode .notifications-dropdown-content .notification-item .message-text {
            color: var(--text-color-dark);
        }
        body.dark-mode .notifications-dropdown-content .notification-item .details-text {
            color: #ccc; /* لون أفتح في الوضع الداكن */
        }
        body.dark-mode .notifications-dropdown-content .notification-item .detail-label {
            color: #aaa;
        }
        body.dark-mode .notifications-dropdown-content .mark-as-read-btn {
            background-color: rgba(100, 149, 237, 0.2); /* CornflowerBlue */
            color: #87CEEB; /* SkyBlue */
        }
        body.dark-mode .notifications-dropdown-content .mark-as-read-btn:hover {
            background-color: #87CEEB;
            color: var(--dark-bg);
        }


        /* استجابة التصميم للشاشات الأصغر */
        @media (max-width: 1300px) { /* تم تعديل هذه النقطة لتعرض 3 أعمدة على شاشات أوسع قليلاً */
            .icons-grid {
                grid-template-columns: repeat(3, 1fr); /* 3 أعمدة */
                gap: 30px;
            }
        }

        @media (max-width: 1024px) { /* تم تعديل هذه النقطة لتعرض عمودين على شاشات متوسطة */
            .icons-grid {
                grid-template-columns: repeat(2, 1fr); /* 2 عمود */
                gap: 25px;
            }
            .dashboard-main {
                padding: 40px 25px;
            }
        }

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
                width: 80%; /* تصغير قليلاً ليناسب الشاشات الصغيرة */
                max-width: 250px;
                justify-content: center;
            }
            .dashboard-main {
                padding: 30px 20px;
                margin: 30px auto;
            }
            .dashboard-main h2 {
                font-size: 2em;
                margin-bottom: 30px;
            }
            .icons-grid {
                grid-template-columns: 1fr; /* عمود واحد على الشاشات الصغيرة جداً */
                gap: 20px;
            }
            .icon-rectangle {
                padding: 25px;
            }
            .icon-rectangle i {
                font-size: 4em;
            }
            .icon-rectangle span {
                font-size: 1.2em;
            }
            .btn-theme-toggle {
                width: 50px;
                height: 50px;
                font-size: 1.4em;
                bottom: 20px;
                left: 20px;
            }
            .notifications-dropdown-container {
                margin-left: 0; /* إزالة الهامش على الشاشات الصغيرة */
                margin-bottom: 10px; /* مسافة عن باقي العناصر في وضع العمود */
            }
            .notifications-dropdown-content {
                right: auto; /* إعادة تعيين اليمين لتجنب الخروج عن الشاشة */
                left: 50%; /* توسيط القائمة */
                transform: translateX(-50%);
                min-width: 90%; /* عرض أكبر على شاشات الجوال */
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
            .dashboard-main {
                padding: 20px 15px;
            }
            .dashboard-main h2 {
                font-size: 1.8em;
            }
            .icon-rectangle i {
                font-size: 3.5em;
            }
            .icon-rectangle span {
                font-size: 1.1em;
            }
        }
    </style>
</head>
<body>
<header>
       <h1>
 <img src="images/logotn.png" alt="  " style="height: 85px; vertical-align: middle; margin-left: 10px;">
 منصة مُجمع
 </h1>
 <div class="header-controls">
 <div class="notifications-dropdown-container" id="notificationsContainer">
 <button id="notificationsButton" class="notifications-button" title="الإشعارات">
 <i class="fas fa-bell" style="margin-left: 266px;"></i>
 <span class="notification-badge" id="notificationBadge"><?php echo $unread_notifications_count; ?></span>
 <span class="upcoming-cases-badge" id="upcomingCasesBadge" title="قضايا قادمة قريبًا"><?php echo $upcoming_cases_count; ?></span>
 </button>
 <div id="notificationsDropdown" class="notifications-dropdown-content">
 <?php if (!empty($notifications) || !empty($upcoming_cases_details)): ?>
 <?php foreach ($notifications as $notification): ?>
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
 <button class="mark-as-read-btn" data-notification-id="<?php echo htmlspecialchars($notification['notification_id']); ?>">
 وضع علامة كمقروء
 </button>
 </div>
 <?php endforeach; ?>
 <?php if (!empty($upcoming_cases_details)): ?>
 <div style="padding: 10px 16px; font-weight: bold; border-bottom: 1px solid var(--border-light); background-color: var(--light-bg); color: var(--primary-color);">
 قضايا قادمة قريبًا:
 </div>
 <?php foreach ($upcoming_cases_details as $case): ?>
 <div class="notification-item">
 <span class="message-text">تذكير بقضية قريبة!</span>
 <div class="details-text">
<span class="detail-label">رقم القضية:</span> <?php echo htmlspecialchars($case['case_number']); ?><br>
<span class="detail-label">المدعي:</span> <?php echo htmlspecialchars($case['plaintiff_name']); ?><br>
<?php
// حساب المدة المتبقية حتى تاريخ الجلسة
if (!empty($case['session_date'])) {
$sessionDateTimeStr = $case['session_date'] . ' ' . $case['session_time'];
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
error_log("خطأ في تحليل تاريخ الجلسة للقضية رقم: " . $case['case_number'] . " - " . $e->getMessage());
}
}
?>
 </div>
 <small class="created-at-time">تاريخ الجلسة: <?php echo date('Y-m-d H:i', strtotime($case['session_date'] . ' ' . $case['session_time'])); ?></small>
 </div>
 <?php endforeach; ?>
 <?php endif; ?>
 <?php else: ?>
 <div class="no-notifications">لا توجد إشعارات حالياً.</div>
 <?php endif; ?>
 
 </div>
 </div>
 <a href="logout.php" class="logout-btn"> <i class="fas fa-sign-out-alt"></i> تسجيل الخروج
 </a>
 </div>
 </header>

    <main class="dashboard-main">
        <h2><?php echo $greeting . '، ' ."السيد / ". $user_full_name; ?> </h2>

        <div class="icons-grid">
            <a href="cars_dashboard.php" class="icon-rectangle">
                <i class="fas fa-car"></i>
                <span>إدارة السيارات</span>
            </a>

            <a href="employees_db.php" class="icon-rectangle">
                <i class="fas fa-users-cog"></i>
                <span>قاعدة بيانات الموظفين</span>
            </a>

            <a href="cases.php" class="icon-rectangle">
                <i class="fas fa-gavel"></i>
                <span>إدارة القضايا</span>
            </a>

            <a href="general_manager.php" class="icon-rectangle">
              <i class="fa-solid fa-user-tie"></i>
                <span>نبذة عن المدير العام للشركة</span>
            </a>

           

       
            <a href="cleared_accounts.php" class="icon-rectangle">
                <i class="fas fa-money-check-alt"></i>
                <span>اصحاب رخص الخروج النهائي</span>
            </a>
             <?php if ($user_role === 'مدير hr'): ?>
                <a href="administrative_circular.php" class="icon-rectangle">
                    <i class="fas fa-bullhorn"></i> <span>إضافة تعميم إداري</span>
                </a>
            <?php endif; ?>
             <!--صممت هذه اليقونة ليتم عرضها على جميع الفئة ب والإدارة كلها فيما عدا مدير hr فهو الناشىء لمحتوى التعميم يرجى الملاحظة للمبرمج التالي ان الصفحة لها شروط معينة يجب ملاحظتها ولا يجب التفادي عنها -->
       
            <a href="view_administrative_circular.php" class="icon-rectangle">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>عرض التعميم الإداري</span>
            </a>
              <?php if ($user_role === 'المدير العام'): ?>
                  <a href="approvals.php" class="icon-rectangle">
                    <i class="fas fa-envelope-open-text"></i> <span>الإعتمادات</span>
                </a>
                <?php endif; ?>
            <a href="current_requests.php" class="icon-rectangle">
                <i class="fas fa-clipboard-list"></i> 
                <span>عرض الطلبات الحالية</span>
            </a>
      
           <a href="certificates.php" class="icon-rectangle">
        <i class="fas fa-certificate"></i>
        <?php if ($expired_and_expiring_count > 0): ?>
            <span class="badge"><?php echo $expired_and_expiring_count; ?></span>
            <h3 style="color: black;">إدارة الشهادات</h3>
        <?php endif; ?>
    </a>
    
               <a href="manager_view.php" class="icon-rectangle">
            <i class="fa-solid fa-fingerprint"></i>
                <span>حضور وانصراف للموظفين</span>
            </a>
                        <a href="create_delegation.php" class="icon-rectangle">
                              <i class="fa-solid fa-handshake"></i>
                                        <span>إنشاء تفاويض</span>
                                    </a>
                                      <a href="delegation_records.php" class="icon-rectangle">
                                   <i class="fa-solid fa-table-cells"></i>
                                        <span>سجل عمليات التفويض</span>
                                    </a>

            <?php if ($user_role === 'مدير hr'): ?> 
                <a href="email_management.php" class="icon-rectangle">
                    <i class="fas fa-envelope-open-text"></i> <span>إدارة الإيميلات</span>
                </a>
            <?php endif; ?>

           
       <!--     <?php if ($user_role === 'مدير hr'): ?> 
                <a href="hr_chat.php" class="icon-rectangle">
                    <i class="fas fa-envelope-open-text"></i> <span>خدمة الدعم</span>
                </a>
            <?php endif; ?>سوف يتوقف المبرمج لحد هذا المكان والتحديث القادم سوف يتم  النظر إلى هذا الجزء بعناية شديدة-->
           
        </div>
    </main>

    <footer>
       
        <p>&copy; حقوق النشر محفوظة لمطوري شركة اسناد المدن</p>
    </footer>

    <button id="themeToggle" class="btn-theme-toggle" title="تبديل الوضع الفاتح/الداكن">
        <i class="fas fa-moon"></i> 
        <i class="fas fa-sun"></i>
    </button>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // عناصر التحكم بالوضع الليلي/النهاري
        const body = document.body;
        const themeToggleBtn = document.getElementById('themeToggle');

        // عناصر الإشعارات
        const notificationsButton = document.getElementById('notificationsButton');
        const notificationsDropdown = document.getElementById('notificationsDropdown');
        const notificationBadge = document.getElementById('notificationBadge'); // بادج الإشعارات العامة
        const upcomingCasesBadge = document.getElementById('upcomingCasesBadge'); // بادج القضايا القريبة

        // دالة لحفظ الوضع المختار (ليلي/نهاري)
        function saveThemePreference(theme) {
            localStorage.setItem('theme', theme);
        }

        // دالة لتحميل وتطبيق الوضع المختار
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

        // تبديل الوضع عند النقر على الزر
        if (themeToggleBtn) { 
            themeToggleBtn.addEventListener('click', function() {
                body.classList.toggle('dark-mode');
                if (body.classList.contains('dark-mode')) {
                    saveThemePreference('dark');
                } else {
                    saveThemePreference('light');
                }
            });
        }

        // تبديل ظهور قائمة الإشعارات
        if (notificationsButton && notificationsDropdown) { 
            notificationsButton.addEventListener('click', function(event) {
                event.stopPropagation(); 
                notificationsDropdown.classList.toggle('show');

                // إذا كانت القائمة ستظهر، قم بتصفير العداد وتحديثه في DB
                if (notificationsDropdown.classList.contains('show')) {
                    // تحديث العداد في الواجهة إلى صفر وإخفائه
                    notificationBadge.textContent = '0';
                    notificationBadge.style.display = 'none';
                    // حفظ حالة التصفير في localStorage
                    localStorage.setItem('notificationsCleared', 'true');

                    // إرسال طلب لتحديث حالة الإشعارات في قاعدة البيانات
                    fetch('mark_notifications_as_read.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ action: 'mark_all_as_read' }), // يمكن أن يكون هذا الجسم فارغًا أو يحتوي على بيانات حسب الحاجة
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            console.log('تم تحديث الإشعارات في قاعدة البيانات كمقروءة.');
                            // إزالة جميع عناصر الإشعارات غير المقروءة من القائمة المنسدلة
                            document.querySelectorAll('.notification-item.unread').forEach(item => {
                                item.classList.remove('unread'); // إزالة فئة unread
                                // يمكنك إزالة زر "وضع علامة كمقروء" إذا أردت
                                const markReadBtn = item.querySelector('.mark-as-read-btn');
                                if (markReadBtn) markReadBtn.remove();
                            });
                             // إذا لم تعد هناك إشعارات بعد التصفير، أظهر رسالة "لا توجد إشعارات"
                            if (document.querySelectorAll('.notification-item').length === 0 && document.querySelectorAll('.upcoming-case-item').length === 0) {
                                notificationsDropdown.innerHTML = '<div class="no-notifications">لا توجد إشعارات حالياً.</div>';
                            }
                        } else {
                            console.error('خطأ في تحديث الإشعارات في قاعدة البيانات:', data.message);
                        }
                    })
                    .catch(error => {
                        console.error('خطأ في الاتصال لتحديث الإشعارات:', error);
                    });
                }
            });
        }

        // إغلاق قائمة الإشعارات عند النقر خارجها
        document.addEventListener('click', function(event) {
            if (notificationsDropdown && notificationsButton) { 
                if (!notificationsDropdown.contains(event.target) && !notificationsButton.contains(event.target)) {
                    notificationsDropdown.classList.remove('show');
                }
            }
        });

        // معالج حدث لزر "وضع علامة كمقروء" (يعتمد على jQuery)
        if (typeof jQuery != 'undefined') {
            $(document).on('click', '.mark-as-read-btn', function(e) {
                e.stopPropagation(); 
                var notificationId = $(this).data('notification-id');
                var $notificationItem = $('#notification-' + notificationId);

                $.ajax({
                    url: 'update_notification_status.php', // تأكد أن هذا المسار صحيح
                    type: 'POST',
                    data: { id: notificationId, is_read: 1 },
                    success: function(response) {
                        if (response.trim() === 'success') { 
                            $notificationItem.fadeOut(500, function() {
                                $(this).remove();
                                // لا نعتمد على هذا العداد بعد الآن لتصفير الكل، ولكن يمكن استخدامه لتحديث فردي
                                // var currentCount = parseInt(notificationBadge.textContent);
                                // if (currentCount > 0) {
                                //     notificationBadge.textContent = currentCount - 1;
                                //     if (currentCount - 1 === 0) {
                                //         notificationBadge.style.display = 'none';
                                //     }
                                // }
                                // بعد إزالة إشعار فردي، تحقق مما إذا كانت القائمة فارغة
                                if ($('.notifications-dropdown-content .notification-item').length === 0 && $('#notificationsDropdown .upcoming-case-item').length === 0) {
                                    $('#notificationsDropdown').append('<div class="no-notifications">لا توجد إشعارات حالياً.</div>');
                                }
                            });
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
        }

        // تحديث عرض بادج الإشعارات العامة بعد التحميل الأولي
        // يتم الآن التحكم في هذا بواسطة localStorage
        if (notificationBadge) {
            const notificationsCleared = localStorage.getItem('notificationsCleared');
            if (notificationsCleared === 'true') {
                notificationBadge.textContent = '0';
                notificationBadge.style.display = 'none';
            } else {
                // إذا لم يتم تصفيره يدويًا، استخدم العدد من PHP
                if (parseInt(notificationBadge.textContent) === 0) {
                    notificationBadge.style.display = 'none';
                } else {
                    notificationBadge.style.display = 'block';
                }
            }
        }

        // تحديث عرض بادج القضايا القريبة بعد التحميل الأولي
        if (upcomingCasesBadge && parseInt(upcomingCasesBadge.textContent) === 0) {
            upcomingCasesBadge.style.display = 'none';
        }

        // دالة لجلب أعداد الشهادات وتحديث الـ badge الخاص بها
        function updateCertificatesCounts() {
            // تعريف المتغير هنا داخل الدالة لضمان الوصول إليه
            const expiringCertificatesBadge = document.getElementById('expiringCertificatesBadge');

            fetch('get_expiring_certificates_count.php')
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok ' + response.statusText);
                    }
                    return response.json();
                })
                .then(data => {
                    if (expiringCertificatesBadge) {
                        if (data.expired_total_count !== undefined) {
                            expiringCertificatesBadge.textContent = data.expired_total_count;
                            if (data.expired_total_count === 0) {
                                expiringCertificatesBadge.style.display = 'none';
                            } else {
                                expiringCertificatesBadge.style.display = 'flex';
                            }
                        } else {
                            console.error('expired_total_count is undefined in response:', data);
                            expiringCertificatesBadge.style.display = 'none';
                        }
                    } else {
                        console.error('Element with ID "expiringCertificatesBadge" not found.');
                    }
                })
                .catch(error => {
                    console.error('There was a problem with the fetch operation for certificates:', error);
                    if (expiringCertificatesBadge) {
                        expiringCertificatesBadge.textContent = 'خطأ';
                        expiringCertificatesBadge.style.display = 'none';
                    }
                });
        }

        // استدعاء دالة تحديث أعداد الشهادات عند تحميل الصفحة
        updateCertificatesCounts();

        // الكود الخاص بزر إدارة الشهادات
        const certificatesButton = document.querySelector('.certificates-button');

        if (certificatesButton) {
            certificatesButton.addEventListener('click', function(event) {
                // إذا كنت تريد منع الانتقال الافتراضي للصفحة مؤقتًا لأي سبب
                // event.preventDefault();

                console.log('تم النقر على زر إدارة الشهادات!');
                // يمكنك إضافة أي منطق JavaScript هنا، مثلاً:
                // window.location.href = 'certificates.php'; // هذا ما يفعله الرابط تلقائيًا
            });
        }
    }); // هذا القوس يغلق الدالة التي بدأت عند DOMContentLoaded
</script>
</body>
</html>
