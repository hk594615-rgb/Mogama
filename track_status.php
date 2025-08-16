<?php
session_start();
require_once 'dbconnect.php'; // تأكد من أن المسار صحيح لملف الاتصال بقاعدة البيانات

// التحقق مما إذا كان المستخدم مسجلاً للدخول
if (!isset($_SESSION['user_id'])) {
    header('Location: auth_login.php');
    exit();
}

$user_id = $_SESSION['user_id']; // معرف المستخدم الحالي
$user_full_name = htmlspecialchars($_SESSION['full_name'] ?? 'موظف'); // اسم المستخدم لعرضه

$forms_data = []; // مصفوفة لتخزين بيانات النماذج

// جلب جميع النماذج التي قدمها هذا المستخدم، بالإضافة إلى حالات الموافقات من جدول worker_forms
$sql = "SELECT id, user_id, form_type, details, location, required_tools, issue_date, status, submission_date,
               general_manager_approval, finance_manager_approval, hr_manager_approval, project_manager_approval,
               admin_response
        FROM `worker_forms`
        WHERE user_id = ?
        ORDER BY submission_date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id); // i لـ integer (user_id)
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $forms_data[] = $row;
    }
}
$stmt->close();
$conn->close();

// تعيين المنطقة الزمنية لعرض الوقت والتاريخ الصحيحين
date_default_timezone_set('Asia/Riyadh');
$current_datetime = date('Y-m-d H:i:s');

// دالة مساعدة لترجمة حالة الموافقة النصية إلى نص مع تنسيق لوني وأيقونة
function getApprovalStatusFormatted($status_text) {
    $icon = '';
    $color_style = '';
    $text = '';

    switch ($status_text) {
        case 'Approved':
            $icon = '<i class="fas fa-check-circle"></i> ';
            $color_style = 'color: #28a745;'; // أخضر
            $text = 'موافق عليه';
            break;
        case 'Rejected':
            $icon = '<i class="fas fa-times-circle"></i> ';
            $color_style = 'color: #dc3545;'; // أحمر
            $text = 'مرفوض';
            break;
        case 'Pending':
            $icon = '<i class="fas fa-clock"></i> ';
            $color_style = 'color: #ffc107;'; // برتقالي
            $text = 'بانتظار المراجعة';
            break;
        case 'In Review':
            $icon = '<i class="fas fa-spinner fa-spin"></i> '; // أيقونة تحميل
            $color_style = 'color: #007bff;'; // أزرق
            $text = 'قيد المراجعة';
            break;
        default:
            $icon = '<i class="fas fa-question-circle"></i> ';
            $color_style = 'color: #6c757d;';
            $text = htmlspecialchars($status_text);
    }
    return '<span style="' . $color_style . ' font-weight: bold;">' . $icon . $text . '</span>';
}

// دالة لجلب أيقونة بناءً على نوع النموذج
function getFormTypeIcon($form_type) {
    switch ($form_type) {
        case 'طلب صيانة':
            return '<i class="fas fa-tools"></i>';
        case 'طلب شراء':
            return '<i class="fas fa-shopping-cart"></i>';
        case 'طلب إجازة':
            return '<i class="fas fa-calendar-alt"></i>';
        case 'اقتراح':
            return '<i class="fas fa-lightbulb"></i>';
        default:
            return '<i class="fas fa-file-alt"></i>'; // أيقونة عامة
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تتبع حالة النماذج</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* المتغيرات الأساسية للألوان والثيمات */
        :root {
            --primary-color: #007bff;
            --primary-dark-color: #0056b3;
            --secondary-color: #6c757d;
            --accent-color: #28a745;
            --light-bg: #f8f9fa;
            --dark-bg: #2c3e50;
            --card-bg-light: #ffffff;
            --card-bg-dark: #34495e;
            --text-color-light: #343a40;
            --text-color-dark: #ecf0f1;
            --border-light: #e9ecef;
            --border-dark: #4a627a;
            --shadow-light: 0 4px 15px rgba(0, 0, 0, 0.08);
            --shadow-dark: 0 6px 20px rgba(0, 0, 0, 0.4);
            --header-bg-light: linear-gradient(to right, #007bff, #0056b3);
            --header-bg-dark: linear-gradient(to right, #1a2a3a, #0d1a2a);
            --footer-bg: #343a40;
            --button-hover-scale: 1.05;
            --delete-button-bg: #dc3545;
            --delete-button-hover-bg: #c82333;
        }

        /* الأنماط الأساسية للجسم والخطوط */
        body {
            font-family: 'Cairo', sans-serif;
            margin: 0;
            padding: 0;
            background-color: var(--light-bg);
            color: var(--text-color-light);
            direction: rtl;
            text-align: right;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            transition: background-color 0.4s ease, color 0.4s ease;
        }

        /* وضعية الليل */
        body.dark-mode {
            background-color: var(--dark-bg);
            color: var(--text-color-dark);
        }
        body.dark-mode header { background: var(--header-bg-dark); box-shadow: var(--shadow-dark); }
        body.dark-mode .container { background-color: var(--card-bg-dark); box-shadow: var(--shadow-dark); border-color: var(--border-dark); }
        body.dark-mode h1, body.dark-mode h2 { color: var(--text-color-dark); }
        body.dark-mode .form-card { background-color: #3f5872; border-color: #4a627a; box-shadow: 0 4px 10px rgba(0,0,0,0.3); }
        body.dark-mode .form-card:hover { transform: translateY(-3px) scale(1.01); box-shadow: 0 8px 25px rgba(0,0,0,0.5); }
        body.dark-mode .form-card p { color: #ccc; }
        body.dark-mode .form-card strong { color: #e0e0e0; }
        body.dark-mode .status-badge { color: var(--text-color-dark); } /* يجب أن تحتفظ الألوان بالتباين */
        body.dark-mode .nav-links a { background-color: var(--primary-dark-color); color: var(--text-color-dark); }
        body.dark-mode .nav-links a:hover { background-color: #004085; }
        body.dark-mode .btn-theme-toggle { background-color: #f0ad4e; color: #333; }
        body.dark-mode .btn-theme-toggle:hover { background-color: #eea236; }
        body.dark-mode .btn-theme-toggle .fa-moon { display: none; }
        body.dark-mode .fa-sun { display: inline-block; } /* تصحيح لضمان ظهور أيقونة الشمس */
        body.dark-mode footer { background-color: #222; color: #aaa; }
        body.dark-mode .action-buttons .delete-btn { background-color: var(--delete-button-hover-bg); } /* لون أغمق لزر الحذف في الوضع الداكن */
        body.dark-mode .action-buttons .delete-btn:hover { background-color: #a71d2a; }


        /* الهيدر (Header) */
        header {
            background: var(--header-bg-light);
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow-light);
            flex-wrap: wrap;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        header h1 {
            margin: 0;
            font-size: 2em;
            font-weight: 700;
        }
        .user-info {
            display: flex;
            align-items: center;
            white-space: nowrap;
            font-size: 1.1em;
        }
        .user-info i {
            margin-left: 10px;
            font-size: 1.5em;
            color: rgba(255, 255, 255, 0.8);
        }

        /* المحتوى الرئيسي (Main Content) */
        .container {
            flex-grow: 1;
            max-width: 1200px;
            margin: 40px auto;
            padding: 30px;
            background-color: var(--card-bg-light);
            border-radius: 15px;
            box-shadow: var(--shadow-light);
            transition: background-color 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
            border: 1px solid var(--border-light);
        }
        h2 {
            text-align: center;
            color: var(--primary-color);
            margin-bottom: 40px;
            font-size: 2.5em;
            font-weight: 700;
            position: relative;
            padding-bottom: 15px;
        }
        h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 120px;
            height: 4px;
            background-color: var(--primary-color);
            border-radius: 2px;
        }

        /* Grid للبطاقات (Forms Grid) */
        .forms-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        /* بطاقة النموذج (Form Card) */
        .form-card {
            background-color: var(--card-bg-light);
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.06);
            border: 1px solid var(--border-light);
            transition: transform 0.3s ease, box-shadow 0.3s ease, background-color 0.3s ease;
            display: flex;
            flex-direction: column;
        }
        .form-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
        }
        .form-card h3 {
            margin-top: 0;
            margin-bottom: 15px;
            color: var(--primary-color);
            font-size: 1.6em;
            display: flex;
            align-items: center;
        }
        .form-card h3 i {
            margin-left: 10px;
            font-size: 1.2em;
            color: var(--secondary-color);
        }
        .form-card p {
            margin-bottom: 10px;
            line-height: 1.6;
            color: var(--text-color-light);
            font-size: 0.95em;
        }
        .form-card p strong {
            color: var(--text-color-light);
            font-weight: 600;
        }
        .form-card .detail-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 8px;
        }
        .form-card .detail-item i {
            margin-left: 8px;
            color: var(--primary-color);
            font-size: 1.1em;
            flex-shrink: 0;
            margin-top: 2px;
        }
        .form-card .detail-item strong {
            margin-left: 5px;
        }

        /* شارات الحالة (Status Badges) */
        .status-badge {
            display: inline-block;
            padding: 8px 15px;
            border-radius: 25px;
            font-weight: 600;
            font-size: 0.9em;
            text-align: center;
            margin-top: 15px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            color: white; /* النص أبيض افتراضياً للشارات الملونة */
            min-width: 120px;
        }
        .status-badge.pending { background-color: #ffc107; color: #333; }
        .status-badge.in-review { background-color: #007bff; }
        .status-badge.approved { background-color: #28a745; }
        .status-badge.rejected { background-color: #dc3545; }

        /* منطقة الموافقات (Approvals Section) */
        .approvals-section {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px dashed var(--border-light);
        }
        .approvals-section h4 {
            margin-top: 0;
            margin-bottom: 15px;
            color: #fff;
            font-size: 1.1em;
            font-weight: 600;
            text-align: center;
        }
        .approval-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
            padding: 5px 0;
            border-bottom: 1px dotted rgba(0,0,0,0.05);
            font-size: 0.9em;
        }
        .approval-item:last-child {
            border-bottom: none;
        }

        /* رسالة لا توجد نماذج */
        .no-forms-message {
            text-align: center;
            font-size: 1.3em;
            color: var(--secondary-color);
            padding: 50px;
            background-color: var(--card-bg-light);
            border-radius: 10px;
            border: 1px dashed var(--border-light);
            box-shadow: var(--shadow-light);
        }
        .no-forms-message i {
            font-size: 2em;
            margin-bottom: 20px;
            color: var(--primary-color);
        }

        /* روابط التنقل (Navigation Links) */
        .nav-links {
            text-align: center;
            margin-top: 30px;
        }
        .nav-links a {
            display: inline-block;
            padding: 12px 25px;
            margin: 0 10px;
            background-color: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            box-shadow: 0 3px 8px rgba(0, 123, 255, 0.3);
        }
        .nav-links a:hover {
            background-color: var(--primary-dark-color);
            transform: translateY(-2px) scale(var(--button-hover-scale));
            box-shadow: 0 5px 12px rgba(0, 123, 255, 0.4);
        }

        /* الفوتر (Footer) */
        footer {
            background-color: var(--footer-bg);
            color: white;
            text-align: center;
            padding: 20px 0;
            margin-top: auto;
            box-shadow: 0 -4px 15px rgba(0,0,0,0.1);
            font-size: 0.9em;
            opacity: 0.9;
        }
        .footer-datetime {
            margin-bottom: 8px;
            opacity: 0.8;
        }

        /* زر تبديل الوضع (Theme Toggle Button) */
        .btn-theme-toggle {
            background-color: var(--secondary-color);
            color: white;
            border: none;
            border-radius: 50%;
            width: 55px;
            height: 55px;
            display: flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
            font-size: 1.6em;
            position: fixed;
            bottom: 30px;
            left: 30px;
            z-index: 1000;
            box-shadow: 0 5px 15px rgba(0,0,0,0.25);
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
        }
        .btn-theme-toggle:hover {
            background-color: #5a6268;
            transform: scale(var(--button-hover-scale));
            box-shadow: 0 8px 20px rgba(0,0,0,0.35);
        }
        .btn-theme-toggle .fa-sun { display: none; } /* مخفية افتراضياً في الوضع الفاتح */

        /* زر الحذف الجديد */
        .action-buttons {
            margin-top: 20px;
            text-align: center; /* لوسطنة الزر */
        }
        .action-buttons .delete-btn {
            background-color: var(--delete-button-bg);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 1em;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: inline-flex; /* لجعل الأيقونة والنص متجاورين */
            align-items: center;
        }
        .action-buttons .delete-btn i {
            margin-left: 8px; /* مسافة بين الأيقونة والنص */
        }
        .action-buttons .delete-btn:hover {
            background-color: var(--delete-button-hover-bg);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        /* الاستجابة (Responsive Adjustments) */
        @media (max-width: 992px) {
            .container { margin: 30px auto; padding: 25px; }
            header { padding: 15px 20px; }
            header h1 { font-size: 1.6em; }
            .user-info { font-size: 1em; }
            h2 { font-size: 2em; margin-bottom: 30px; padding-bottom: 10px; }
            h2::after { width: 90px; height: 3px; }
            .forms-grid { grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; }
            .form-card { padding: 20px; }
            .form-card h3 { font-size: 1.4em; }
            .status-badge { padding: 6px 12px; font-size: 0.8em; min-width: 100px; }
            .nav-links a { padding: 10px 20px; margin: 0 8px; font-size: 0.95em; }
            .btn-theme-toggle { width: 50px; height: 50px; font-size: 1.4em; bottom: 20px; left: 20px; }
            .action-buttons .delete-btn { padding: 8px 15px; font-size: 0.9em; }
        }

        @media (max-width: 768px) {
            header { flex-direction: column; align-items: flex-end; text-align: right; }
            header h1 { width: 100%; margin-bottom: 15px; }
            .user-info { width: 100%; justify-content: flex-end; margin-left: 0; }
            .container { margin: 20px 15px; padding: 20px; }
            h2 { font-size: 1.8em; }
            .forms-grid { grid-template-columns: 1fr; gap: 18px; }
            .form-card { padding: 18px; }
            .form-card h3 { font-size: 1.3em; }
            .nav-links { display: flex; flex-direction: column; align-items: center; }
            .nav-links a { width: 80%; margin-bottom: 10px; }
            .btn-theme-toggle { width: 45px; height: 45px; font-size: 1.3em; bottom: 15px; left: 15px; }
            .action-buttons .delete-btn { width: 80%; } /* جعل زر الحذف يملأ العرض تقريباً على الجوال */
        }
        @media (max-width: 480px) {
            header h1 { font-size: 1.4em; }
            .user-info { font-size: 0.9em; }
            h2 { font-size: 1.6em; }
            .form-card h3 { font-size: 1.2em; }
            .form-card p { font-size: 0.9em; }
            .status-badge { font-size: 0.75em; min-width: 80px; }
            .nav-links a { font-size: 0.9em; }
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
        </div>
    </div>
</header>

    <main class="container">
        <h2>حالة النماذج التي قمت بتقديمها</h2>

        <?php if (isset($_SESSION['delete_message'])): ?>
            <div class="message <?php echo $_SESSION['delete_message_type']; ?>">
                <?php echo $_SESSION['delete_message']; ?>
            </div>
            <?php
                unset($_SESSION['delete_message']);
                unset($_SESSION['delete_message_type']);
            ?>
        <?php endif; ?>

        <?php if (!empty($forms_data)): ?>
            <div class="forms-grid">
                <?php foreach ($forms_data as $form): ?>
                    <div class="form-card">
                        <h3><?php echo getFormTypeIcon($form['form_type']); ?> نموذج: <?php echo htmlspecialchars($form['form_type']); ?> <span style="font-size: 0.7em; opacity: 0.7; margin-right: 10px;">#<?php echo htmlspecialchars($form['id']); ?></span></h3>
                        <p class="detail-item"><i class="fas fa-info-circle"></i> <strong>التفاصيل:</strong> <?php echo nl2br(htmlspecialchars($form['details'])); ?></p>
                        <p class="detail-item"><i class="fas fa-map-marker-alt"></i> <strong>الموقع:</strong> <?php echo htmlspecialchars($form['location'] ?: 'غير محدد'); ?></p>
                        <p class="detail-item"><i class="fas fa-tools"></i> <strong>الموارد المطلوبة:</strong> <?php echo nl2br(htmlspecialchars($form['required_tools'] ?: 'لا يوجد')); ?></p>
                        <p class="detail-item"><i class="fas fa-calendar-check"></i> <strong>تاريخ الإرسال:</strong> <?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($form['submission_date']))); ?></p>
                        <?php if ($form['issue_date']): ?>
                            <p class="detail-item"><i class="fas fa-calendar-alt"></i> <strong>تاريخ حدوث المشكلة:</strong> <?php echo htmlspecialchars($form['issue_date']); ?></p>
                        <?php endif; ?>

                        <div style="flex-grow: 1;"></div> <div class="status-section">
                            <p><strong>الحالة النهائية:</strong></p>
                            <?php
                                $statusClass = '';
                                if ($form['status'] == 'Pending') {
                                    $statusClass = 'pending';
                                } elseif ($form['status'] == 'Approved') {
                                    $statusClass = 'approved';
                                } elseif ($form['status'] == 'Rejected') {
                                    $statusClass = 'rejected';
                                } elseif ($form['status'] == 'In Review') {
                                    $statusClass = 'in-review';
                                }
                            ?>
                            <span class="status-badge <?php echo $statusClass; ?>">
                                <?php
                                    if ($form['status'] == 'Pending') echo '<i class="fas fa-clock"></i> معلق';
                                    elseif ($form['status'] == 'Approved') echo '<i class="fas fa-check-circle"></i> مقبول';
                                    elseif ($form['status'] == 'Rejected') echo '<i class="fas fa-times-circle"></i> مرفوض';
                                    elseif ($form['status'] == 'In Review') echo '<i class="fas fa-spinner fa-spin"></i> قيد المراجعة';
                                    else echo htmlspecialchars($form['status']);
                                ?>
                            </span>
                        </div>

                        <div class="approvals-section">
                            <h4>حالة الموافقات من جميع جهات الإدارة:</h4>
                            <div class="approval-item">
                                <span>المدير العام:</span>
                                <span><?php echo getApprovalStatusFormatted($form['general_manager_approval']); ?></span>
                            </div>
                            <div class="approval-item">
                                <span>المدير المالي:</span>
                                <span><?php echo getApprovalStatusFormatted($form['finance_manager_approval']); ?></span>
                            </div>
                            <div class="approval-item">
                                <span>مدير الموارد البشرية:</span>
                                <span><?php echo getApprovalStatusFormatted($form['hr_manager_approval']); ?></span>
                            </div>
                            <div class="approval-item">
                                <span>مدير المشاريع:</span>
                                <span><?php echo getApprovalStatusFormatted($form['project_manager_approval']); ?></span>
                            </div>
                            <?php if (!empty($form['admin_response'])): ?>
                                <p class="detail-item" style="margin-top: 15px; border-top: 1px solid var(--border-light); padding-top: 10px;">
                                    <i class="fas fa-comment-dots"></i> <strong>ملاحظات الإدارة:</strong> <?php echo nl2br(htmlspecialchars($form['admin_response'])); ?>
                                </p>
                            <?php endif; ?>
                        </div>

                        <div class="action-buttons">
                            <form action="delete_request.php" method="POST" onsubmit="return confirmDelete(this);">
                                <input type="hidden" name="request_id" value="<?php echo htmlspecialchars($form['id']); ?>">
                                <button type="submit" class="delete-btn">
                                    <i class="fas fa-trash-alt"></i> حذف الطلب
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-forms-message">
                <i class="fas fa-box-open"></i>
                <p>لا توجد نماذج مقدمة حالياً من قبلك.</p>
                <p>ابدأ بتقديم طلب جديد لترى حالته هنا!</p>
            </div>
        <?php endif; ?>

        <div class="nav-links">
            <a href="submit_worker_form.php">تقديم نموذج جديد <i class="fas fa-plus-circle"></i></a>
            <a href="dashboard_actions.php">العودة للوحة التحكم <i class="fas fa-tachometer-alt"></i></a>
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
                // Check user's system preference if no theme saved
                if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    applyTheme('dark');
                } else {
                    applyTheme('light'); // Default to light mode
                }
            }

            themeToggleBtn.addEventListener('click', function() {
                if (body.classList.contains('dark-mode')) {
                    applyTheme('light');
                } else {
                    applyTheme('dark');
                }
            });
        });

        // دالة تأكيد الحذف
        function confirmDelete(form) {
            return confirm('هل أنت متأكد تماماً من رغبتك في حذف هذا الطلب؟ لا يمكن التراجع عن هذا الإجراء.');
        }
    </script>
</body>
</html>