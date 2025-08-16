<?php
session_start();
// التأكد من أن المستخدم مسجل الدخول قبل عرض النموذج
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: auth_login.php'); // إعادة التوجيه لصفحة تسجيل الدخول إذا لم يكن مسجلاً
    exit();
}

// يمكننا جلب اسم المستخدم لعرضه في الصفحة
$user_full_name = htmlspecialchars($_SESSION['full_name'] ?? 'مستخدم');
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقديم طلب جديد</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: #007bff;
            --secondary-color: #6c757d;
            --accent-color: #28a745;
            --light-bg-gradient-start: #ece9e6;
            --light-bg-gradient-end: #ffffff;
            --dark-bg-gradient-start: #343a40;
            --dark-bg-gradient-end: #495057;
            --text-color-light: #333;
            --text-color-dark: #f8f9fa;
            --card-bg-light: #fff;
            --card-bg-dark: #2c2c2c;
            --input-bg-light: #f8f9fa;
            --input-bg-dark: #495057;
            --border-color-light: #dee2e6;
            --border-color-dark: #6c757d;
            --button-hover-light: #0056b3;
            --button-hover-dark: #0056b3; /* Keep blue for consistency */
        }

        body {
            font-family: 'Cairo', sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(to right, var(--light-bg-gradient-start), var(--light-bg-gradient-end));
            color: var(--text-color-light);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            direction: rtl; /* For RTL support */
            text-align: right; /* For RTL support */
        }

        body.dark-mode {
            background: linear-gradient(to right, var(--dark-bg-gradient-start), var(--dark-bg-gradient-end));
            color: var(--text-color-dark);
        }

        .container {
            flex: 1;
            max-width: 800px;
            margin: 30px auto;
            padding: 25px;
            background-color: var(--card-bg-light);
            border-radius: 12px;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
            animation: fadeIn 0.5s ease-out;
        }

        body.dark-mode .container {
            background-color: var(--card-bg-dark);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.3);
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        header {
            background-color: var(--primary-color);
            color: #fff;
            padding: 15px 0;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        header h1 {
            margin: 0;
            font-size: 2em;
        }

        nav {
            background-color: var(--secondary-color);
            padding: 10px 0;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        nav ul {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            justify-content: center;
        }

        nav ul li {
            margin: 0 15px;
        }

        nav ul li a {
            color: #fff;
            text-decoration: none;
            font-weight: bold;
            padding: 8px 15px;
            border-radius: 5px;
            transition: background-color 0.3s ease;
        }

        nav ul li a:hover {
            background-color: rgba(255, 255, 255, 0.2);
        }

        h2 {
            color: var(--primary-color);
            text-align: center;
            margin-bottom: 25px;
            font-size: 1.8em;
            position: relative;
            padding-bottom: 10px;
        }

        h2::after {
            content: '';
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            bottom: 0;
            width: 60px;
            height: 3px;
            background-color: var(--accent-color);
            border-radius: 2px;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: right;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: var(--primary-color);
        }

        .form-group input[type="text"],
        .form-group input[type="date"],
        .form-group select,
        .form-group textarea {
            width: calc(100% - 20px);
            padding: 12px;
            border: 1px solid var(--border-color-light);
            border-radius: 8px;
            font-size: 1em;
            color: var(--text-color-light);
            background-color: var(--input-bg-light);
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        body.dark-mode .form-group input[type="text"],
        body.dark-mode .form-group input[type="date"],
        body.dark-mode .form-group select,
        body.dark-mode .form-group textarea {
            background-color: var(--input-bg-dark);
            color: var(--text-color-dark);
            border-color: var(--border-color-dark);
        }

        .form-group input[type="text"]:focus,
        .form-group input[type="date"]:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25);
            outline: none;
        }

        textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-group button {
            display: block;
            width: 100%;
            padding: 12px 20px;
            background-color: var(--accent-color);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease;
            margin-top: 20px;
        }

        .form-group button:hover {
            background-color: #218838;
            transform: translateY(-2px);
        }

        .message {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
            text-align: center;
        }

        .message.success {
            background-color: #d4edda;
            color: #155724;
            border-color: #c3e6cb;
        }

        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border-color: #f5c6cb;
        }

        footer {
            margin-top: 30px;
            padding: 15px;
            background-color: var(--secondary-color);
            color: #fff;
            text-align: center;
            font-size: 0.9em;
            box-shadow: 0 -2px 5px rgba(0, 0, 0, 0.1);
        }

        .footer-datetime {
            margin-top: 10px;
            font-size: 0.8em;
            color: rgba(255, 255, 255, 0.7);
        }

        /* Theme Toggle Button */
        .btn-theme-toggle {
            position: fixed;
            bottom: 20px;
            left: 20px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            font-size: 1.5em;
            display: flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .btn-theme-toggle:hover {
            background-color: var(--button-hover-light);
            transform: scale(1.1);
        }

        .btn-theme-toggle .fa-sun {
            display: none; /* Hide sun icon by default */
        }

        body.dark-mode .btn-theme-toggle .fa-moon {
            display: none; /* Hide moon icon in dark mode */
        }

        body.dark-mode .btn-theme-toggle .fa-sun {
            display: inline-block; /* Show sun icon in dark mode */
        }
    </style>
</head>
<body>
    <header>
        <h1>نظام إدارة الموظفين</h1>
    </header>
    <nav>
        <ul>
            <li><a href="dashboard_actions.php">الرئيسية</a></li>
            <li><a href="submit_worker_form.php">تقديم طلب</a></li>
            <li><a href="request_status.php">حالة الطلبات</a></li>
            <li><a href="logout.php">تسجيل الخروج (<?php echo $user_full_name; ?>)</a></li>
        </ul>
    </nav>
    <div class="container">
        <h2>تقديم طلب جديد</h2>

        <form id="submissionForm">
            <div class="form-group">
                <label for="employeeLaborCategory">الفئة الوظيفية:</label>
                <input type="text" id="employeeLaborCategory" name="employeeLaborCategory" readonly>
            </div>

            <div class="form-group">
                <label for="employeeHireDate">تاريخ التعيين:</label>
                <input type="date" id="employeeHireDate" name="employeeHireDate" readonly>
            </div>

            <div class="form-group">
                <label for="employeeLastLeaveDate">تاريخ آخر إجازة:</label>
                <input type="date" id="employeeLastLeaveDate" name="employeeLastLeaveDate" readonly>
            </div>

            <div class="form-group">
                <label for="employeeIqamaNumber">رقم الإقامة:</label>
                <input type="text" id="employeeIqamaNumber" name="employeeIqamaNumber" readonly>
            </div>
            <div class="form-group">
                <label for="leave_balance">رصيد الإجازات المتبقي:</label>
                <input type="text" id="leave_balance" name="leave_balance" readonly>
            </div>

            <div class="form-group">
                <label for="total_leaves_earned">إجمالي الإجازات المستحقة (بالأيام):</label>
                <input type="text" id="total_leaves_earned" name="total_leaves_earned" readonly>
            </div>

            <div class="form-group">
                <label for="request_type">نوع الطلب:</label>
                <select id="request_type" name="request_type" required>
                    <option value="">اختر نوع الطلب</option>
                    <option value="اجازة سنوية">اجازة سنوية</option>
                    <option value="اجازة مرضية">اجازة مرضية</option>
                    <option value="اجازة طارئة">اجازة طارئة</option>
                    <option value="سلفة">سلفة</option>
                    <option value="اخرى">أخرى</option>
                </select>
            </div>

            <div class="form-group">
                <label for="start_date">تاريخ البدء:</label>
                <input type="date" id="start_date" name="start_date">
            </div>

            <div class="form-group">
                <label for="end_date">تاريخ الانتهاء:</label>
                <input type="date" id="end_date" name="end_date">
            </div>

            <div class="form-group">
                <label for="request_details">تفاصيل الطلب:</label>
                <textarea id="request_details" name="request_details" rows="4" required></textarea>
            </div>

            <button type="submit">إرسال الطلب</button>
        </form>
    </div>

    <footer>
        <p class="footer-datetime">الوقت الحالي على الخادم: <?php date_default_timezone_set('Asia/Riyadh'); echo date('Y-m-d H:i:s'); ?></p>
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

            // Fetch Employee Data on Load
            function fetchEmployeeData() {
                fetch('fetch_employee_details.php')
                    .then(response => {
                        // يجب أن يكون التحقق من استجابة الشبكة هنا أولاً
                        if (!response.ok) {
                            throw new Error('خطأ في استجابة الشبكة: ' + response.statusText);
                        }
                        return response.json(); // محاولة تحليل الاستجابة كـ JSON
                    })
                    .then(data => {
                        if (data.success) {
                            document.getElementById('employeeLaborCategory').value = data.data.labor_category;
                            document.getElementById('employeeHireDate').value = data.data.hire_date;
                            document.getElementById('employeeLastLeaveDate').value = data.data.last_leave_date;
                            document.getElementById('employeeIqamaNumber').value = data.data.iqama_number; // تحديث حقل رقم الإقامة

                            // حساب رصيد الإجازات المستحقة
                            const hireDate = new Date(data.data.hire_date);
                            const today = new Date();
                            const diffTime = Math.abs(today - hireDate);
                            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                            const yearsWorked = diffDays / 365; // تقريبي للسنوات

                            // افتراض 21 يوم إجازة سنوياً
                            const totalLeavesEarned = Math.floor(yearsWorked * 21);
                            document.getElementById('total_leaves_earned').value = totalLeavesEarned;

                            // هنا ستحتاج إلى ربط هذه القيمة برصيد الإجازات الفعلي للموظف من قاعدة البيانات
                            // حاليا، سيتم تعيينها إلى قيمة افتراضية أو يمكن تركها فارغة ليتم جلبها لاحقًا
                            // أو إذا كان لديك عمود لرصيد الإجازات الحالي في جدول الموظفين، يمكنك استخدامه هنا.
                            // على سبيل المثال: document.getElementById('leave_balance').value = data.data.current_leave_balance;
                            document.getElementById('leave_balance').value = 'غير معروف (يحتاج لجلب من DB)'; // قيمة مؤقتة
                        } else {
                            alert('خطأ في جلب بيانات الموظف: ' + data.message);
                            console.error('API Error:', data.message);
                        }
                    })
                    .catch(error => {
                        alert('خطأ في الاتصال بجلب بيانات الموظف: ' + error.message);
                        console.error('Fetch Error:', error);
                    });
            }

            // استدعاء الدالة عند تحميل الصفحة
            fetchEmployeeData();

            // Submission Form Logic (as provided previously)
            document.getElementById('submissionForm').addEventListener('submit', function(event) {
                event.preventDefault(); // Prevent default form submission

                const formData = new FormData(this);

                fetch('submit_request.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('تم إرسال الطلب بنجاح!');
                        this.reset(); // Clear form fields
                        // Optionally, refresh employee data or redirect
                    } else {
                        alert('حدث خطأ: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('حدث خطأ في الاتصال: ' + error);
                    console.error('Error:', error);
                });
            });
        });
    </script>
</body>
</html>