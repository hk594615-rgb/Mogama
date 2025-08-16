<?php
session_start();
require_once 'dbconnect.php'; // تأكد من أن المسار صحيح ويوفر الاتصال بقاعدة البيانات

// التحقق من تسجيل الدخول
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: auth_login.php');
    exit();
}

$user_full_name = htmlspecialchars($_SESSION['full_name'] ?? 'مستخدم');
$user_role = htmlspecialchars($_SESSION['role'] ?? 'غير محدد');

// التحقق من أن المستخدم هو مدير الموارد البشرية
if ($user_role !== 'مدير hr') {
    $_SESSION['message'] = '<div class="alert error">ليس لديك صلاحية الوصول لهذه الصفحة.</div>';
    header('Location: dashboard.php'); // أو صفحة أخرى حيث يمكن عرض الرسالة
    exit();
}

$circular_id = $_GET['id'] ?? null;
$circular_data = null;
$message = '';

if ($conn) {
    // جلب بيانات التعميم الحالية إذا كان هناك ID في الرابط
    if ($circular_id) {
        $stmt = $conn->prepare("SELECT circular_name, circular_number, circular_content FROM administrative_circulars WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $circular_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $circular_data = $result->fetch_assoc();
            } else {
                $message = '<div class="alert error">التعميم المطلوب غير موجود.</div>';
                $circular_id = null; // تعطيل نموذج التعديل إذا لم يتم العثور على التعميم
            }
            $stmt->close();
        } else {
            $message = '<div class="alert error">خطأ في تحضير استعلام الجلب: ' . $conn->error . '</div>';
        }
    } else {
        $message = '<div class="alert error">لم يتم تحديد معرف التعميم للتعديل.</div>';
    }

    // معالجة طلب التحديث عند إرسال النموذج
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $circular_id) {
        $new_circular_name = $_POST['circular_name'] ?? '';
        $new_circular_number = $_POST['circular_number'] ?? '';
        $new_circular_content = $_POST['circular_content'] ?? '';

        if (empty($new_circular_name) || empty($new_circular_number) || empty($new_circular_content)) {
            $message = '<div class="alert error">الرجاء إدخال جميع الحقول المطلوبة.</div>';
        } else {
            $stmt = $conn->prepare("UPDATE administrative_circulars SET circular_name = ?, circular_number = ?, circular_content = ?, last_updated_at = NOW() WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("sssi", $new_circular_name, $new_circular_number, $new_circular_content, $circular_id);
                if ($stmt->execute()) {
                    $message = '<div class="alert success">تم تحديث التعميم بنجاح!</div>';
                    // تحديث البيانات المعروضة في النموذج بعد التحديث الناجح
                    $circular_data['circular_name'] = $new_circular_name;
                    $circular_data['circular_number'] = $new_circular_number;
                    $circular_data['circular_content'] = $new_circular_content;
                } else {
                    // تحقق من خطأ تكرار رقم التعميم
                    if ($conn->errno == 1062) { // 1062 هو رمز خطأ MySQL لـ "Duplicate entry"
                        $message = '<div class="alert error">رقم التعميم الإداري هذا موجود بالفعل. الرجاء إدخال رقم فريد.</div>';
                    } else {
                        $message = '<div class="alert error">خطأ في تحديث التعميم: ' . $stmt->error . '</div>';
                    }
                }
                $stmt->close();
            } else {
                $message = '<div class="alert error">خطأ في تحضير استعلام التحديث: ' . $conn->error . '</div>';
            }
        }
    }
    $conn->close();
} else {
    $message = '<div class="alert error">خطأ في الاتصال بقاعدة البيانات.</div>';
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل تعميم إداري</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.tiny.cloud/1/jb6gur3bqzxnt993epig8st6qgecj1ah1ftb06tglmynk6xe/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
    <style>
        /* جميع الأنماط (CSS) من administrative_circular.php يمكن نسخها هنا */
        /* تأكد من تحديث الألوان في الوضع الداكن كما في view_administrative_circular.php */
        :root {
            --primary-color: #4A90E2;
            --primary-dark: #357ABD;
            --secondary-color: #5C677C;
            --accent-color: #4CAF50;
            --light-bg: #F0F2F5;
            --white: #FFFFFF;
            --dark-bg: #2C3E50; /* خلفية داكنة رئيسية */
            --darker-bg: #1A242F; /* خلفية أغمق جداً للعناصر الداخلية في الوضع الداكن */
            --text-color-light: #333333;
            --text-color-dark: #E0E0E0; /* لون نص فاتح للوضع الداكن */
            --card-bg-light: #FFFFFF;
            --card-bg-dark: #2F4050; /* خلفية البطاقات في الوضع الداكن */
            --border-light: #E0E0E0;
            --border-dark: #5C677C;
            --shadow-light: 0 8px 20px rgba(0, 0, 0, 0.08);
            --shadow-dark: 0 8px 20px rgba(0, 0, 0, 0.4);
            --border-radius-large: 18px;
            --border-radius-small: 10px;
            --logout-btn-bg: #E74C3C;
            --logout-btn-hover: #C0392B;
            --form-bg: #FFFFFF;
            --form-border: #D1D8E0;
            --input-bg: #F8F9FA;
            --input-border: #CED4DA;
            --button-bg: #4A90E2;
            --button-hover: #357ABD;
            --cancel-button-bg: #6C757D;
            --cancel-button-hover: #5A6268;
        }

        body {
            font-family: 'Cairo', sans-serif;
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
        }

        header {
            background-color: var(--primary-color);
            color: var(--white);
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 5px 20px rgba(0, 123, 255, 0.2);
            flex-wrap: wrap;
            gap: 15px;
        }

        header h1 {
            margin: 0;
            font-size: 2.2em;
            font-weight: 700;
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

        main {
            flex-grow: 1;
            padding: 40px 20px;
            max-width: 1200px;
            margin: 30px auto;
            background-color: var(--card-bg-light);
            border-radius: var(--border-radius-large);
            box-shadow: var(--shadow-light);
            transition: background-color 0.4s ease, box-shadow 0.4s ease;
            text-align: right;
        }

        main h2 {
            text-align: center;
            color: var(--primary-color);
            margin-bottom: 30px;
            font-size: 2.5em;
            font-weight: 700;
        }

        .form-container {
            background-color: var(--form-bg);
            padding: 30px;
            border-radius: var(--border-radius-large);
            box-shadow: var(--shadow-light);
            border: 1px solid var(--form-border);
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: var(--text-color-light);
            font-size: 1.1em;
        }

        .form-group input[type="text"],
        .form-group textarea {
            width: calc(100% - 22px); /* Adjust for padding and border */
            padding: 12px 10px;
            border: 1px solid var(--input-border);
            border-radius: var(--border-radius-small);
            font-family: 'Cairo', sans-serif;
            font-size: 1em;
            color: var(--text-color-light);
            background-color: var(--input-bg);
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .form-group input[type="text"]:focus,
        .form-group textarea:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.2);
            outline: none;
        }

        /* TinyMCE specific styling adjustments for a professional look */
        .tox .tox-editor-container {
            border-radius: var(--border-radius-small);
            border: 1px solid var(--input-border) !important;
            box-shadow: none !important;
        }

        .tox:not([dir=rtl]) .tox-toolbar__group:not(:last-of-type) {
             border-right: none; /* Disable default TinyMCE right border */
             border-left-width: 1px; /* Add left border for RTL consistency */
             border-left-style: solid;
             border-left-color: var(--input-border);
        }
        .tox .tox-toolbar-group {
            padding: 0;
            margin: 0;
            border: none;
            background: transparent;
        }
        .tox .tox-toolbar, .tox .tox-menubar {
            background-color: var(--input-bg);
            border-bottom: 1px solid var(--input-border);
            box-shadow: 0 1px 3px rgba(0,0,0,0.05); /* Soft shadow for toolbars */
        }
        .tox .tox-edit-area__iframe {
            background-color: var(--white); /* Ensures white background for content */
            color: var(--text-color-light);
        }
        .tox .tox-statusbar {
            background-color: var(--input-bg);
            border-top: 1px solid var(--input-border);
            color: var(--text-color-light);
            font-size: 0.9em;
        }
        .tox .tox-tbtn, .tox .tox-icon, .tox .tox-collection__item-label {
            color: var(--text-color-light);
        }
        .tox .tox-tbtn:hover, .tox .tox-tbtn--enabled, .tox .tox-collection__item:hover, .tox .tox-collection__item--active {
            background-color: rgba(74, 144, 226, 0.1); /* Light hover/active for light mode */
            color: var(--primary-color);
        }

       /* الأنماط الحالية */
.form-actions {
    display: flex;
    justify-content: flex-end; /* Align buttons to the right */
    gap: 15px;
    margin-top: 30px;
    flex-wrap: wrap; /* للسماح للأزرار بالنزول لسطر جديد في الشاشات الصغيرة */
}

.form-actions button,
.form-actions .cancel-btn { /* تطبيق الأنماط الأساسية على كلا الزرين */
    padding: 12px 28px; /* زيادة عرض التباعد قليلاً */
    border: none;
    border-radius: 12px; /* جعل الحواف أكثر استدارة */
    cursor: pointer;
    font-size: 1.1em;
    font-weight: 600;
    transition: all 0.3s ease; /* تطبيق الانتقال على جميع الخصائص */
    position: relative; /* لإعداد الظل المحسن */
    overflow: hidden; /* لإخفاء أي تداخل للظل عند الانتقال */
    isolation: isolate; /* لتحسين دقة الظل */
    letter-spacing: 0.5px; /* تباعد بسيط بين الحروف */
    min-width: 150px; /* ضمان حجم أدنى للأزرار */
    text-align: center; /* للتأكد من توسيط النص */
}

.form-actions button[type="submit"] {
    background-color: var(--button-bg);
    color: var(--white);
    box-shadow: 0 6px 15px rgba(74, 144, 226, 0.25); /* ظل أكثر بروزاً لكن ناعم */
}

.form-actions button[type="submit"]:hover {
    background-color: var(--button-hover);
    transform: translateY(-4px); /* زيادة تأثير الارتفاع عند التحويم */
    box-shadow: 0 12px 25px rgba(74, 144, 226, 0.4); /* ظل أكبر وأغمق عند التحويم */
}

.form-actions .cancel-btn {
    background-color: var(--cancel-button-bg);
    color: var(--white);
    text-decoration: none;
    display: flex; /* لضمان توسيط الأيقونة والنص */
    align-items: center;
    justify-content: center;
    box-shadow: 0 6px 15px rgba(108, 117, 125, 0.25); /* ظل مشابه لزر الإرسال */
}

.form-actions .cancel-btn:hover {
    background-color: var(--cancel-button-hover);
    transform: translateY(-4px); /* زيادة تأثير الارتفاع عند التحويم */
    box-shadow: 0 12px 25px rgba(108, 117, 125, 0.4); /* ظل أكبر وأغمق عند التحويم */
}

/* تحسينات للوضع الداكن */
body.dark-mode .form-actions button[type="submit"] {
    background-color: var(--primary-dark);
    box-shadow: 0 6px 15px rgba(53, 123, 189, 0.35); /* ظل أغمق للوضع الداكن */
}
body.dark-mode .form-actions button[type="submit"]:hover {
    background-color: #2a6bbd;
    box-shadow: 0 12px 25px rgba(53, 123, 189, 0.5); /* ظل أكثر بروزاً في الوضع الداكن */
}
body.dark-mode .form-actions .cancel-btn {
    background-color: #5C677C; /* لون داكن أكثر تناسقاً */
    box-shadow: 0 6px 15px rgba(92, 103, 124, 0.35);
}
body.dark-mode .form-actions .cancel-btn:hover {
    background-color: #4A5266;
    box-shadow: 0 12px 25px rgba(92, 103, 124, 0.5);
}

/* لجعل الأزرار تتكيف بشكل أفضل على الشاشات الصغيرة */
@media (max-width: 768px) {
    .form-actions {
        flex-direction: column; /* جعل الأزرار تتكدس عمودياً */
        gap: 10px;
    }
    .form-actions button,
    .form-actions .cancel-btn {
        width: 100%; /* جعل الأزرار تمتد على عرض الشاشة الكامل */
        min-width: unset; /* إزالة الحد الأدنى للعرض */
    }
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

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: var(--border-radius-small);
            font-weight: 600;
            text-align: center;
        }

        .alert.success {
            background-color: #D4EDDA;
            color: #155724;
            border: 1px solid #C3E6CB;
        }

        .alert.error {
            background-color: #F8D7DA;
            color: #721C24;
            border: 1px solid #F5C6CB;
        }

        /* Dark Mode */
        body.dark-mode {
            background: linear-gradient(to bottom right, var(--dark-bg), var(--darker-bg));
            color: var(--text-color-dark);
        }
        body.dark-mode header {
            background-color: var(--darker-bg);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.4);
        }
        body.dark-mode main {
            background-color: var(--card-bg-dark);
            box-shadow: var(--shadow-dark);
        }
        body.dark-mode main h2 {
            color: var(--primary-dark);
        }
        body.dark-mode .form-container {
            background-color: var(--card-bg-dark);
            border: 1px solid var(--border-dark);
            box-shadow: var(--shadow-dark);
        }
        body.dark-mode .form-group label {
            color: var(--text-color-dark);
        }
        body.dark-mode .form-group input[type="text"] {
            background-color: var(--darker-bg);
            border-color: var(--border-dark);
            color: var(--text-color-dark);
        }
        body.dark-mode .form-group input[type="text"]:focus {
            border-color: var(--primary-dark);
            box-shadow: 0 0 0 3px rgba(53, 123, 189, 0.3);
        }
        body.dark-mode .form-actions button[type="submit"] {
            background-color: var(--primary-dark);
            box-shadow: 0 4px 10px rgba(53, 123, 189, 0.2);
        }
        body.dark-mode .form-actions button[type="submit"]:hover {
            background-color: #2a6bbd;
            box-shadow: 0 8px 15px rgba(53, 123, 189, 0.4);
        }
        body.dark-mode .form-actions .cancel-btn {
            background-color: #5C677C;
            box-shadow: 0 4px 10px rgba(92, 103, 124, 0.2);
        }
        body.dark-mode .form-actions .cancel-btn:hover {
            background-color: #4A5266;
            box_shadow: 0 8px 15px rgba(92, 103, 124, 0.4);
        }
        body.dark-mode footer {
            background-color: var(--darker-bg);
            box-shadow: 0 -5px 20px rgba(0,0,0,0.4);
        }
        body.dark-mode .alert.success {
            background-color: #28a74533;
            color: #4CAF50;
            border-color: #4CAF50;
        }
        body.dark-mode .alert.error {
            background-color: #dc354533;
            color: #E74C3C;
            border-color: #E74C3C;
        }

        /* Dark Mode for TinyMCE elements */
        body.dark-mode .tox .tox-editor-container {
            border-color: var(--border-dark) !important;
        }
        body.dark-mode .tox .tox-toolbar,
        body.dark-mode .tox .tox-menubar,
        body.dark-mode .tox .tox-statusbar {
            background-color: var(--darker-bg) !important;
            border-color: var(--border-dark) !important;
        }
        body.dark-mode .tox .tox-edit-area__iframe {
            background-color: var(--darker-bg) !important; /* Content area in dark mode */
            color: var(--text-color-dark) !important;
        }
        body.dark-mode .tox .tox-tbtn,
        body.dark-mode .tox .tox-icon,
        body.dark-mode .tox .tox-collection__item-label,
        body.dark-mode .tox .tox-label {
            color: var(--text-color-dark) !important; /* Text/icons in toolbars */
        }
        body.dark-mode .tox .tox-tbtn:hover,
        body.dark-mode .tox .tox-tbtn--enabled,
        body.dark-mode .tox .tox-collection__item:hover,
        body.dark-mode .tox .tox-collection__item--active {
            background-color: var(--primary-dark) !important; /* Hover/active state */
            color: var(--white) !important;
        }
        body.dark-mode .tox .tox-menu {
            background-color: var(--darker-bg); /* Dropdown menus */
            border-color: var(--border-dark);
        }
        body.dark-mode .tox .tox-collection__item {
            color: var(--text-color-dark) !important;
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


        /* Responsive */
        @media (max-width: 768px) {
            header {
                flex-direction: column;
                padding: 15px;
                text-align: center;
            }
            .header-controls {
                width: 100%;
                justify-content: center;
                margin-right: 0;
                gap: 15px;
            }
            header h1 {
                font-size: 1.8em;
            }
            main {
                padding: 20px 15px;
                margin: 20px auto;
                max-width: 95%;
            }
            main h2 {
                font-size: 2em;
            }
            .form-container {
                padding: 20px;
            }
            .form-group input[type="text"] {
                width: calc(100% - 20px);
            }
            .form-actions {
                flex-direction: column;
                gap: 10px;
            }
            .form-actions button,
            .form-actions .cancel-btn {
                width: 100%;
                padding: 10px 15px;
                font-size: 1em;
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
        <h1>نظام إدارة الموظفين</h1>
        <div class="header-controls">
            <div class="user-info">
                <i class="fas fa-user-circle"></i>
                <span>مرحباً، <?php echo $user_full_name; ?> (<?php echo $user_role; ?>)</span>
            </div>
            <a href="auth_logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> تسجيل الخروج
            </a>
        </div>
    </header>

    <main>
        <h2>تعديل تعميم إداري</h2>

        <?php echo $message; // عرض رسائل النجاح أو الخطأ ?>

        <?php if ($circular_data): ?>
            <div class="form-container">
                <form action="edit_circular.php?id=<?php echo htmlspecialchars($circular_id); ?>" method="POST">
                    <div class="form-group">
                        <label for="circular_name">اسم التعميم الإداري:</label>
                        <input type="text" id="circular_name" name="circular_name" value="<?php echo htmlspecialchars($circular_data['circular_name']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="circular_number">رقم التعميم الإداري:</label>
                        <input type="text" id="circular_number" name="circular_number" value="<?php echo htmlspecialchars($circular_data['circular_number']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="circular_content">محتوى التعميم الإداري:</label>
                        <textarea id="circular_content" name="circular_content" style="height: 400px;"><?php echo htmlspecialchars($circular_data['circular_content']); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit">تحديث التعميم</button>
                        <a href="view_administrative_circular.php" class="cancel-btn">إلغاء والعودة للتعميمات</a>
                    </div>
                </form>
            </div>
        <?php elseif (!$message): ?>
            <div class="alert info">الرجاء تحديد تعميم صالح للتعديل.</div>
        <?php endif; ?>
    </main>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> نظام إدارة الموظفين. جميع الحقوق محفوظة.</p>
    </footer>

    <button id="themeToggle" class="btn-theme-toggle" title="تبديل الوضع الفاتح/الداكن">
        <i class="fas fa-moon"></i> 
        <i class="fas fa-sun"></i>
    </button>

    <script>
        // تهيئة TinyMCE
        tinymce.init({
            selector: '#circular_content',
            language: 'ar',
            plugins: 'advlist autolink lists link image charmap preview anchor searchreplace visualblocks code fullscreen insertdatetime media table powerpaste help wordcount',
            toolbar: 'undo redo | formatselect | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | help',
            menubar: 'file edit view insert format tools table help',
            height: 500,
            directionality : 'rtl',
            content_style: 'body { font-family:"Cairo",sans-serif; font-size:16px; direction:rtl; text-align:right; line-height:1.6; }',
            skin: 'oxide',
            content_css: 'default',
            setup: function (editor) {
                editor.on('init', function () {
                    const savedTheme = localStorage.getItem('theme');
                    if (savedTheme === 'dark') {
                        editor.dom.addStyle('body { background-color: var(--darker-bg); color: var(--text-color-dark); }');
                        editor.dom.addStyle('.mce-content-body[data-mce-placeholder]:not(.mce-empty)::before { color: #888; }');
                        editor.setParam('skin', 'oxide-dark');
                        editor.setParam('content_css', 'dark');
                    }
                });
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            const body = document.body;
            const themeToggleBtn = document.getElementById('themeToggle');

            function applyTheme(theme) {
                if (theme === 'dark') {
                    body.classList.add('dark-mode');
                    if (typeof tinymce !== 'undefined' && tinymce.activeEditor) {
                        tinymce.activeEditor.dom.addStyle('body { background-color: var(--darker-bg); color: var(--text-color-dark); }');
                        tinymce.activeEditor.setParam('skin', 'oxide-dark');
                        tinymce.activeEditor.setParam('content_css', 'dark');
                    }
                } else {
                    body.classList.remove('dark-mode');
                    if (typeof tinymce !== 'undefined' && tinymce.activeEditor) {
                        tinymce.activeEditor.dom.addStyle('body { background-color: var(--white); color: var(--text-color-light); }');
                        tinymce.activeEditor.setParam('skin', 'oxide');
                        tinymce.activeEditor.setParam('content_css', 'default');
                    }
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