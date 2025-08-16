<?php
session_start();
require_once 'dbconnect.php'; // تأكد من أن المسار صحيح

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: auth_login.php');
    exit();
}

$user_full_name = htmlspecialchars($_SESSION['full_name'] ?? 'مستخدم');
$user_role = htmlspecialchars($_SESSION['role'] ?? 'غير محدد');

$accredited_requests = [];

if ($conn) {
    // جلب الطلبات المعتمدة من جدول worker_forms
    $sql_worker_forms = "
        SELECT
            wf.id,
            u.full_name AS requester_full_name,
            wf.form_type,
            wf.details,
            wf.submission_date AS request_date,
            wf.status AS overall_status,
            'worker_forms' AS source_table_type
        FROM `worker_forms` wf
        INNER JOIN `users` u ON wf.user_id = u.id
        WHERE wf.status = 'Accredited'
    ";
    $result_worker_forms = $conn->query($sql_worker_forms);
    if ($result_worker_forms && $result_worker_forms->num_rows > 0) {
        while ($row = $result_worker_forms->fetch_assoc()) {
            $accredited_requests[] = $row;
        }
    }

    // جلب الطلبات المعتمدة من جدول cleared_employees
    $sql_cleared_employees = "
        SELECT
            ce.id,
            e.full_name AS requester_full_name,
            'تصفية موظف' AS form_type,
            ce.clearing_notes AS details,
            ce.clearing_date AS request_date,
            ce.clearance_status AS overall_status, -- استخدام clearance_status هنا
            'cleared_employees' AS source_table_type
        FROM `cleared_employees` ce
        INNER JOIN `users` e ON ce.employee_id = e.id -- تأكد أن جدول الموظفين (users أو employees) هو الذي يحتوي على full_name
        WHERE ce.clearance_status = 'Accredited'
    ";
    $result_cleared_employees = $conn->query($sql_cleared_employees);
    if ($result_cleared_employees && $result_cleared_employees->num_rows > 0) {
        while ($row = $result_cleared_employees->fetch_assoc()) {
            $accredited_requests[] = $row;
        }
    }

} else {
    // التعامل مع خطأ الاتصال بقاعدة البيانات
    error_log("Database connection failed in view_accredited_requests.php");
}

date_default_timezone_set('Asia/Riyadh');
$current_datetime = date('Y-m-d H:i:s');

$conn->close();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الطلبات المعتمدة</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* استخدم نفس الأنماط من current_requests.php للحفاظ على التناسق */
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
            --status-pending: #ffc107;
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
            max-width: 1200px; /* يمكن زيادتها لاستيعاب الجدول */
            margin: 30px auto;
            background-color: var(--card-bg-light);
            border-radius: 15px;
            box-shadow: var(--shadow-light);
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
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

        .requests-table-container {
            overflow-x: auto;
            margin-top: 20px;
            border-radius: 10px;
            border: 1px solid var(--border-light);
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .requests-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.95em;
            text-align: right;
        }

        .requests-table th, .requests-table td {
            padding: 10px 12px; /* Adjusted padding for buttons */
            border-bottom: 1px solid var(--border-light);
        }

        .requests-table th {
            background-color: var(--primary-color);
            color: var(--white);
            font-weight: 700;
            text-transform: uppercase;
        }

        .requests-table tbody tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        .requests-table tbody tr:hover {
            background-color: #f1f1f1;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.85em;
            color: var(--white);
            text-align: center;
            min-width: 80px;
        }

        .status-badge.Accredited {
            background-color: var(--status-accepted); /* أخضر */
        }
        .no-requests {
            text-align: center;
            font-size: 1.3em;
            color: var(--secondary-color);
            padding: 30px;
            background-color: #f0f0f0;
            border-radius: 10px;
            margin: 20px 0;
        }

        .actions {
            white-space: nowrap;
        }
        .action-button {
            padding: 8px 15px;
            margin: 0 5px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }
        .approve-btn {
            background-color: var(--accent-color); /* Green */
            color: white;
        }
        .approve-btn:hover {
            background-color: #218838;
        }
        .reject-btn {
            background-color: var(--status-rejected); /* Red */
            color: white;
        }
        .reject-btn:hover {
            background-color: #c82333;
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
        body.dark-mode .requests-table-container { border-color: var(--border-dark); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        body.dark-mode .requests-table th { background-color: #0056b3; }
        body.dark-mode .requests-table td { border-bottom-color: var(--border-dark); }
        body.dark-mode .requests-table tbody tr:nth-child(even) { background-color: #3a3a3a; }
        body.dark-mode .requests-table tbody tr:hover { background-color: #555; }
        body.dark-mode .no-requests { background-color: #3a3a3a; color: var(--text-color-dark); }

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
            .requests-table th, .requests-table td { padding: 8px 10px; font-size: 0.9em; }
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
        <h1>الطلبات المعتمدة</h1>
        <div class="header-controls">
            <div class="user-info">
                <i class="fas fa-user-circle"></i>
                <span>مرحباً، <?php echo $user_full_name; ?> (<?php echo $user_role; ?>)</span>
            </div>
            <div class="nav-links">
                <a href="current_requests.php">العودة للطلبات الحالية</a>
                <a href="dashboard.php">العودة للوحة التحكم</a>
            </div>
        </div>
    </header>

    <main class="main-content">
        <h2>سجل الطلبات المعتمدة النهائية</h2>

        <?php if (!empty($accredited_requests)): ?>
            <div class="requests-table-container">
                <table class="requests-table">
                    <thead>
                        <tr>
                            <th>الرقم التعريفي (ID)</th>
                            <th>مقدم الطلب</th>
                            <th>نوع الطلب</th>
                            <th>التفاصيل</th>
                            <th>تاريخ الطلب</th>
                            <th>الحالة الكلية</th>
                            <th>مصدر الجدول</th>
                            <th>الإجراءات</th> </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($accredited_requests as $request): ?>
                            <tr data-id="<?php echo htmlspecialchars($request['id']); ?>" data-source-table-type="<?php echo htmlspecialchars($request['source_table_type']); ?>">
                                <td><?php echo htmlspecialchars($request['id']); ?></td>
                                <td><?php echo htmlspecialchars($request['requester_full_name']); ?></td>
                                <td><?php echo htmlspecialchars($request['form_type']); ?></td>
                                <td><?php echo htmlspecialchars($request['details']); ?></td>
                                <td><?php echo htmlspecialchars($request['request_date']); ?></td>
                                <td>
                                    <span class="status-badge Accredited">
                                        <?php echo htmlspecialchars($request['overall_status']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($request['source_table_type']); ?></td>
                                <td class="actions">
                                    <button class="action-button approve-btn" data-action="approve">اعتماد</button>
                                    <button class="action-button reject-btn" data-action="reject">عدم الاعتماد</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="no-requests">
                <p>لا توجد طلبات معتمدة حالياً لعرضها.</p>
            </div>
        <?php endif; ?>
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
            // Theme Toggle Logic (الكود الموجود لديك)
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
                applyTheme('light'); // الوضع الفاتح افتراضياً
            }

            themeToggleBtn.addEventListener('click', function() {
                if (body.classList.contains('dark-mode')) {
                    applyTheme('light');
                } else {
                    applyTheme('dark');
                }
            });

            // منطق أزرار الإجراءات الجديدة
            const tableBody = document.querySelector('.requests-table tbody');
            if (tableBody) {
                tableBody.addEventListener('click', function(event) {
                    const target = event.target;
                    // التحقق مما إذا كان الزر المعتمد عليه هو زر اعتماد أو عدم اعتماد
                    if (target.classList.contains('approve-btn') || target.classList.contains('reject-btn')) {
                        const rowElement = target.closest('tr'); // الحصول على الصف الأب
                        const requestId = rowElement.dataset.id; // الرقم التعريفي للطلب من سمة البيانات
                        const sourceTableType = rowElement.dataset.sourceTableType; // نوع الجدول من سمة البيانات
                        const action = target.dataset.action; // الإجراء: 'approve' أو 'reject'

                        let confirmationMessage = '';
                        if (action === 'approve') {
                            confirmationMessage = 'هل أنت متأكد من إعادة تأكيد اعتماد هذا الطلب؟';
                        } else { // action === 'reject'
                            confirmationMessage = 'هل أنت متأكد من إلغاء اعتماد هذا الطلب ورفضه؟';
                        }

                        if (confirm(confirmationMessage)) {
                            sendAccreditationAction(requestId, action, sourceTableType, rowElement);
                        }
                    }
                });
            }

            // دالة لإرسال الإجراء عبر AJAX
            function sendAccreditationAction(id, action, sourceTableType, rowElement) {
                const formData = new FormData();
                formData.append('id', id);
                formData.append('action', action); // 'approve' أو 'reject'
                formData.append('source_table_type', sourceTableType);

                fetch('send_accreditations.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    // يجب أن تقوم صفحة send_accreditations.php بالرد بصيغة JSON
                    if (response.ok) {
                        return response.json(); // توقع استجابة JSON
                    }
                    throw new Error('فشل استجابة الشبكة أو الخادم ليس OK');
                })
                .then(data => {
                    if (data.success) {
                        alert('تم تحديث حالة الطلب بنجاح: ' + data.message);
                        // يمكنك تحديث الصف المرئي أو إزالته من الجدول
                        // مثال: إزالة الصف بعد المعالجة الناجحة
                        rowElement.remove();
                    } else {
                        alert('فشل تحديث حالة الطلب: ' + (data.message || 'خطأ غير معروف.'));
                        console.error('Server error:', data.error);
                    }
                })
                .catch(error => {
                    console.error('خطأ في إرسال الطلب:', error);
                    alert('حدث خطأ أثناء الاتصال بالخادم أو معالجة الاستجابة. يرجى مراجعة الكونسول.');
                });
            }
        });
    </script>
</body>
</html>