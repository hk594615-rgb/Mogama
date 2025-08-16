<?php
include 'dbconnect.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $plaintiff_name = $_POST['plaintiff_name'];
    $defendant_name = $_POST['defendant_name'];
    $case_number = $_POST['case_number'];
    $case_type = $_POST['case_type'];
    $session_date = $_POST['session_date'];
    $session_time = $_POST['session_time'];

    // التحقق مما إذا كان رقم القضية موجوداً بالفعل باستخدام العبارات المُجهّزة
    $check_sql = "SELECT id FROM cases WHERE case_number = ?";
    $stmt_check = $conn->prepare($check_sql);
    if ($stmt_check) {
        $stmt_check->bind_param("s", $case_number);
        $stmt_check->execute();
        $check_result = $stmt_check->get_result();

        if ($check_result->num_rows > 0) {
            $message = "<div class='message error'>خطأ: رقم القضية هذا موجود بالفعل.</div>";
        } else {
            // إدراج القضية الجديدة باستخدام العبارات المُجهّزة
            $sql = "INSERT INTO cases (plaintiff_name, defendant_name, case_number, case_type, session_date, session_time)
                    VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_insert = $conn->prepare($sql);

            if ($stmt_insert) {
                $stmt_insert->bind_param("ssssss", $plaintiff_name, $defendant_name, $case_number, $case_type, $session_date, $session_time);

                if ($stmt_insert->execute()) {
                    $message = "<div class='message success'>تمت إضافة القضية بنجاح!</div>";
                } else {
                    $message = "<div class='message error'>خطأ في الإدراج: " . $stmt_insert->error . "</div>";
                }
                $stmt_insert->close();
            } else {
                $message = "<div class='message error'>خطأ في تجهيز استعلام الإدراج: " . $conn->error . "</div>";
            }
        }
        $stmt_check->close();
    } else {
        $message = "<div class='message error'>خطأ في تجهيز استعلام التحقق: " . $conn->error . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إضافة قضية جديدة</title>
         <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* تعريف المتغيرات للألوان */
        :root {
            --bg-color-light: #f4f7f6;
            --text-color-light: #333;
            --container-bg-light: #ffffff;
            --header-color-light: #2c3e50;
            --label-color-light: #555;
            --border-color-light: #ddd;
            --input-focus-border-light: #3498db;
            --input-focus-shadow-light: rgba(52, 152, 219, 0.2);
            --shadow-color-light: rgba(0, 0, 0, 0.1);
            --message-success-bg-light: #d4edda;
            --message-success-text-light: #155724;
            --message-success-border-light: #c3e6cb;
            --message-error-bg-light: #f8d7da;
            --message-error-text-light: #721c24;
            --message-error-border-light: #f5c6cb;
        }

        /* الوضع الداكن */
        body.dark-mode {
            --bg-color: #2c3e50;
            --text-color: #ecf0f1;
            --container-bg: #34495e;
            --header-color: #ecf0f1;
            --label-color: #bdc3c7;
            --border-color: #555;
            --input-focus-border: #8e44ad;
            --input-focus-shadow: rgba(142, 68, 173, 0.3);
            --shadow-color: rgba(0, 0, 0, 0.3);
            --message-success-bg: #4CAF50;
            --message-success-text: #fff;
            --message-success-border: #388E3C;
            --message-error-bg: #F44336;
            --message-error-text: #fff;
            --message-error-border: #D32F2F;
        }

        /* الوضع الفاتح */
        body.light-mode {
            --bg-color: var(--bg-color-light);
            --text-color: var(--text-color-light);
            --container-bg: var(--container-bg-light);
            --header-color: var(--header-color-light);
            --label-color: var(--label-color-light);
            --border-color: var(--border-color-light);
            --input-focus-border: var(--input-focus-border-light);
            --input-focus-shadow: var(--input-focus-shadow-light);
            --shadow-color: var(--shadow-color-light);
            --message-success-bg: var(--message-success-bg-light);
            --message-success-text: var(--message-success-text-light);
            --message-success-border: var(--message-success-border-light);
            --message-error-bg: var(--message-error-bg-light);
            --message-error-text: var(--message-error-text-light);
            --message-error-border: var(--message-error-border-light);
        }


        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: var(--bg-color);
            color: var(--text-color);
            direction: rtl;
            text-align: right;
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        .container {
            max-width: 700px;
            margin: 30px auto;
            background-color: var(--container-bg);
            padding: 30px 40px;
            border-radius: 12px;
            box-shadow: 0 8px 24px var(--shadow-color);
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
        }
        h1 {
            color: var(--header-color);
            text-align: center;
            margin-bottom: 30px;
            font-size: 2.2em;
            font-weight: 600;
            transition: color 0.3s ease;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--label-color);
            font-size: 1em;
            transition: color 0.3s ease;
        }
        .form-group input[type="text"],
        .form-group input[type="date"],
        .form-group input[type="time"],
        .form-group select {
            width: calc(100% - 20px); /* لتعويض البادينج */
            padding: 12px 10px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.3s ease, box-shadow 0.3s ease, background-color 0.3s ease, color 0.3s ease;
            box-sizing: border-box; /* لضمان أن العرض يشمل البادينج */
            background-color: var(--container-bg); /* لجعل لون خلفية الإدخال يتبع وضع الثيم */
            color: var(--text-color); /* لجعل لون النص في الإدخال يتبع وضع الثيم */
        }
        .form-group input:focus,
        .form-group select:focus {
            border-color: var(--input-focus-border);
            box-shadow: 0 0 0 3px var(--input-focus-shadow);
            outline: none;
        }
        .buttons-container {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            gap: 15px;
            flex-wrap: wrap;
        }
        .btn {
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
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px var(--shadow-color);
        }
        .btn-submit {
            background-color: #2ecc71; /* أخضر للإرسال */
            color: white;
            flex-grow: 1;
            justify-content: center;
        }
        .btn-submit:hover {
            background-color: #27ae60;
        }
        .btn-back {
            background-color: #95a5a6; /* رمادي للعودة */
            color: white;
            flex-grow: 1;
            justify-content: center;
        }
        .btn-back:hover {
            background-color: #7f8c8d;
        }
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-size: 1.05em;
            text-align: center;
            box-shadow: 0 2px 8px var(--shadow-color);
            transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .message.success {
            background-color: var(--message-success-bg);
            color: var(--message-success-text);
            border: 1px solid var(--message-success-border);
        }
        .message.error {
            background-color: var(--message-error-bg);
            color: var(--message-error-text);
            border: 1px solid var(--message-error-border);
        }

        /* زر تبديل الوضع */
        .theme-switcher {
            position: fixed;
            bottom: 20px; /* لجعله في الأسفل */
            left: 20px;  /* لجعله على اليسار */
            z-index: 1000;
        }
        .theme-switcher button {
            background-color: #3498db;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 50%; /* لجعل الزر دائريًا */
            cursor: pointer;
            font-size: 1.2em;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            width: 50px; /* لضمان الدائرية */
            height: 50px; /* لضمان الدائرية */
        }
        .theme-switcher button:hover {
            background-color: #2980b9;
            transform: scale(1.05);
        }
    </style>
</head>
<body class="light-mode"> 

    <div class="container">
        <h1>إضافة قضية جديدة</h1>
        <?php echo $message; ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
            <div class="form-group">
                <label for="plaintiff_name"><i class="fas fa-user"></i> اسم المدعي:</label>
                <input type="text" id="plaintiff_name" name="plaintiff_name" required>
            </div>
            <div class="form-group">
                <label for="defendant_name"><i class="fas fa-user-tie"></i> اسم المدعي عليه:</label>
                <input type="text" id="defendant_name" name="defendant_name" required>
            </div>
            <div class="form-group">
                <label for="case_number"><i class="fas fa-hashtag"></i> رقم القضية:</label>
                <input type="text" id="case_number" name="case_number" required>
            </div>
            <div class="form-group">
                <label for="case_type"><i class="fas fa-tags"></i> تصنيف القضية:</label>
                <select id="case_type" name="case_type">
                    <option value="أحوال شخصية">أحوال شخصية</option>
                    <option value="تجاري">تجاري</option>
                    <option value="جنائي">جنائي</option>
                    <option value="عمالي">عمالي</option>
                    <option value="عقاري">عقاري</option>
                    <option value="مروري">مروري</option>
                    <option value="بيع وتوريد">بيع وتوريد</option>
                    <option value="مالية">مالية</option>
                </select>
            </div>
            <div class="form-group">
                <label for="session_date"><i class="fas fa-calendar-alt"></i> تاريخ الجلسة:</label>
                <input type="date" id="session_date" name="session_date">
            </div>
            <div class="form-group">
                <label for="session_time"><i class="fas fa-clock"></i> توقيت الجلسة:</label>
                <input type="time" id="session_time" name="session_time">
            </div>
            <div class="buttons-container">
                <button type="submit" class="btn btn-submit"><i class="fas fa-save"></i> حفظ القضية</button>
                <button type="button" class="btn btn-back" onclick="location.href='cases.php'"><i class="fas fa-arrow-right-from-bracket"></i> العودة للقضايا</button>
            </div>
        </form>
    </div>
<div class="theme-switcher">
        <button id="theme-toggle-btn">
            <i class="fas fa-moon"></i> </button>
    </div>
    <script>
        const themeToggleBtn = document.getElementById('theme-toggle-btn');
        const body = document.body;
        const icon = themeToggleBtn.querySelector('i');

        // التحقق من التفضيل المحفوظ في localStorage عند تحميل الصفحة
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme) {
            body.className = savedTheme;
            updateButtonIcon(savedTheme);
        } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            // تحقق من تفضيل النظام الافتراضي إذا لم يكن هناك تفضيل محفوظ
            body.className = 'dark-mode';
            updateButtonIcon('dark-mode');
        } else {
            body.className = 'light-mode';
            updateButtonIcon('light-mode');
        }


        function updateButtonIcon(currentTheme) {
            if (currentTheme === 'dark-mode') {
                icon.classList.remove('fa-moon');
                icon.classList.add('fa-sun'); // أيقونة الشمس لوضع النهار
            } else {
                icon.classList.remove('fa-sun');
                icon.classList.add('fa-moon'); // أيقونة القمر لوضع الليل
            }
        }

        themeToggleBtn.addEventListener('click', () => {
            if (body.classList.contains('light-mode')) {
                body.classList.remove('light-mode');
                body.classList.add('dark-mode');
                localStorage.setItem('theme', 'dark-mode');
                updateButtonIcon('dark-mode');
            } else {
                body.classList.remove('dark-mode');
                body.classList.add('light-mode');
                localStorage.setItem('theme', 'light-mode');
                updateButtonIcon('light-mode');
            }
        });
    </script>
</body>
</html>