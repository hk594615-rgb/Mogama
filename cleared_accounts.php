<?php
// ابدأ الجلسة إذا لم تكن قد بدأت
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// تضمين ملف الاتصال بقاعدة البيانات
include 'dbconnect.php'; // تأكد من أن هذا الملف موجود وبه اتصالك بقاعدة البيانات $conn

// التحقق من صلاحيات المستخدم (مثلاً، أن يكون مدير HR أو لديه صلاحية الوصول لهذه الصفحة)
// يمكنك تخصيص هذا الشرط بناءً على نظام الصلاحيات الخاص بك
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: auth_login.php'); // إعادة التوجيه لصفحة تسجيل الدخول إذا لم يكن مسجلاً
    exit();
}

// تحديد متغيرات الفرز الافتراضية
$sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'full_name';
$sort_order = isset($_GET['sort_order']) ? $_GET['sort_order'] : 'ASC';

// قائمة الأعمدة المسموح بها للفرز لتجنب حقن SQL
$allowed_sort_columns = [
    'id', 'employee_id', 'full_name', 'nationality', 'phone_number', 'religion', 'salary',
    'iqama_number', 'iqama_expiry_date', 'passport_number', 'passport_expiry_date',
    'work_permit_expiry_date', 'labor_category',
    'current_profession', 'hire_date', 'bank_account_number',
    'clearing_date', 'clearing_reason', 'final_settlement_amount'
];

if (!in_array($sort_by, $allowed_sort_columns)) {
    $sort_by = 'full_name'; // قيمة افتراضية آمنة
}
if (!in_array(strtoupper($sort_order), ['ASC', 'DESC'])) {
    $sort_order = 'ASC'; // قيمة افتراضية آمنة
}

// بناء استعلام SQL لجلب الموظفين المصفين من جدول cleared_employees
// مع جلب حالات موافقة المديرين
$sql = "
    SELECT
        ce.id,
        ce.employee_id,
        e.full_name,
        e.nationality,
        e.phone_number,
        e.religion,
        e.salary,
        e.iqama_number,
        e.iqama_expiry_date,
        e.passport_number,
        e.passport_expiry_date,
        e.work_permit_expiry_date,
        e.labor_category,
        e.current_profession,
        e.hire_date,
        e.bank_account_number,
        ce.clearing_date,
        ce.clearing_reason,
        ce.final_settlement_amount,
        ce.general_manager_approval,
        ce.finance_manager_approval,
        ce.hr_manager_approval,
        ce.project_manager_approval
    FROM cleared_employees ce
    JOIN employees e ON ce.employee_id = e.id
    ORDER BY {$sort_by} {$sort_order}
";

$result = $conn->query($sql);
$cleared_employees_data = [];

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $cleared_employees_data[] = $row;
    }
}

date_default_timezone_set('Asia/Riyadh');
$current_datetime = date('Y-m-d H:i:s');

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الموظفون المصفون</title>
    <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* CSS Variables for theming */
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
            --table-header-bg-light: #f2f2f2;
            --table-header-bg-dark: #3a3a3a;
            --table-row-hover-light: #e6e6e6;
            --table-row-hover-dark: #5a5a5a;
            --status-pending: #ffc107;
            --status-accepted: #28a745;
            --status-rejected: #dc3545;
            --status-in-review: #007bff;
            --status-mixed: #ff8c00;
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
            max-width: 1400px; /* زيادة عرض المحتوى الرئيسي */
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

        .forms-table-container {
            overflow-x: auto;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .forms-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background-color: var(--white);
            border-radius: 10px;
            overflow: hidden;
        }

        .forms-table th,
        .forms-table td {
            padding: 15px;
            text-align: right;
            border-bottom: 1px solid var(--border-light);
            vertical-align: top;
            white-space: nowrap; /* Keep text on one line */
        }
        .forms-table td.details-cell {
            white-space: normal; /* Allow text to wrap for details */
            max-width: 250px;
            word-wrap: break-word;
        }


        .forms-table th {
            background-color: var(--table-header-bg-light);
            color: var(--text-color-light);
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.9em;
        }

        .forms-table tbody tr:last-child td {
            border-bottom: none;
        }

        .forms-table tbody tr:hover {
            background-color: var(--table-row-hover-light);
            transition: background-color 0.2s ease;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
            color: var(--white);
            text-align: center;
            min-width: 90px;
        }

        .status-badge.pending { background-color: var(--status-pending); }
        .status-badge.in-review { background-color: var(--status-in-review); }
        .status-badge.approved { background-color: var(--status-accepted); }
        .status-badge.rejected { background-color: var(--status-rejected); }
        .status-badge.mixed { background-color: var(--status-mixed); }


        .action-buttons button, .action-btn {
            padding: 8px 15px;
            margin: 5px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.2s ease, transform 0.1s ease;
            white-space: nowrap;
            text-decoration: none; /* For anchor tags */
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        .action-btn.view { background-color: #007bff; }
        .action-btn.view:hover { background-color: #0056b3; transform: translateY(-1px); }
        .action-btn.delete { background-color: #dc3545; } /* New: Delete button style */
        .action-btn.delete:hover { background-color: #c82333; transform: translateY(-1px); } /* New: Delete button hover style */


        /* New button styling for "Create Clearing Form" */
        .create-form-button {
            display: block;
            width: fit-content;
            margin: 20px auto 40px auto; /* Center the button and provide spacing */
            padding: 12px 25px;
            background-color: var(--accent-color);
            color: var(--white);
            text-decoration: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.2s ease;
            box-shadow: 0 4px 10px rgba(40, 167, 69, 0.3); /* Shadow for green button */
        }

        .create-form-button:hover {
            background-color: #218838;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(40, 167, 69, 0.4);
        }
        .create-form-button i {
            margin-left: 10px; /* Space between icon and text */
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
        body.dark-mode .forms-table { background-color: #3f4042; }
        body.dark-mode .forms-table th { background-color: var(--table-header-bg-dark); color: var(--text-color-dark); }
        body.dark-mode .forms-table td { border-bottom-color: var(--border-dark); }
        body.dark-mode .forms-table tbody tr:hover { background-color: var(--table-row-hover-dark); }
        body.dark-mode footer { background-color: var(--footer-bg-dark); box-shadow: var(--footer-shadow-dark); }
        body.dark-mode .btn-theme-toggle { background-color: #f0ad4e; }
        body.dark-mode .btn-theme-toggle:hover { background-color: #eea236; }
        body.dark-mode .btn-theme-toggle .fa-moon { display: none; }
        body.dark-mode .btn-theme-toggle .fa-sun { display: inline-block; }
        body.dark-mode .action-btn.view { background-color: #0056b3; }
        body.dark-mode .action-btn.view:hover { background-color: #004085; }
        body.dark-mode .create-form-button {
            background-color: #218838;
            box-shadow: 0 4px 10px rgba(40, 167, 69, 0.4);
        }
        body.dark-mode .create-form-button:hover {
            background-color: #1e7e34;
            box-shadow: 0 6px 15px rgba(40, 167, 69, 0.5);
        }
        body.dark-mode .action-btn.delete { background-color: #c82333; } /* Dark mode delete button */
        body.dark-mode .action-btn.delete:hover { background-color: #a71d2a; } /* Dark mode delete button hover */


        .back-button {
            text-align: center;
            margin-top: 30px;
        }
        .btn-back {
            display: inline-block;
            padding: 12px 25px;
            background-color: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 1.1em;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }
        .btn-back:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
        }
        .btn-back i {
            margin-left: 8px;
        }

        @media (max-width: 992px) {
            .main-content { padding: 30px 15px; }
        }

        @media (max-width: 768px) {
            header { flex-direction: column; align-items: flex-end; padding: 15px; }
            header h1 { width: 100%; text-align: right; margin-bottom: 15px; }
            .header-controls { flex-direction: column; width: 100%; align-items: flex-end; }
            .user-info { margin-left: 0; margin-bottom: 15px; width: 100%; justify-content: flex-end; }
            .main-content h2 { font-size: 1.8em; }
            .forms-table th, .forms-table td { padding: 10px; font-size: 0.9em; }
            .btn-theme-toggle { width: 40px; height: 40px; font-size: 1.2em; bottom: 15px; left: 15px; }
            .forms-table td { white-space: normal; /* Allow wrapping on small screens */ }
            .create-form-button { width: 90%; } /* Make button wider on small screens */
        }
    </style>
</head>
<body>

    <header>
        <h1>
        <img src="images/logotn.png" alt="  " style="height: 85px; vertical-align: middle; margin-left: 10px;">    
        قائمة الخروج النهائي</h1>
        <div class="header-controls">
            <div class="user-info">
                <i class="fas fa-user-circle"></i>
                 </div>
        </div>
    </header>

    <main class="main-content">
        <h2>قائمة حاملي رخص الخروج النهائي</h2>

        <a href="clear_employee_form.php" class="create-form-button">
            <i class="fas fa-plus-circle"></i> إنشاء رخصة خروج نهائي للموظف
        </a>

        <div class="forms-table-container">
            <table class="forms-table">
                <thead>
                    <tr>
                        <th>الاسم الكامل <a href="?sort_by=full_name&sort_order=<?php echo ($sort_by == 'full_name' && $sort_order == 'ASC') ? 'DESC' : 'ASC'; ?>"><i class="fas fa-sort"></i></a></th>
                        <th>المهنة الحالية <a href="?sort_by=current_profession&sort_order=<?php echo ($sort_by == 'current_profession' && $sort_order == 'ASC') ? 'DESC' : 'ASC'; ?>"><i class="fas fa-sort"></i></a></th>
                        <th>تاريخ التصفية <a href="?sort_by=clearing_date&sort_order=<?php echo ($sort_by == 'clearing_date' && $sort_order == 'ASC') ? 'DESC' : 'ASC'; ?>"><i class="fas fa-sort"></i></a></th>
                        <th>المبلغ النهائي للتسوية <a href="?sort_by=final_settlement_amount&sort_order=<?php echo ($sort_by == 'final_settlement_amount' && $sort_order == 'ASC') ? 'DESC' : 'ASC'; ?>"><i class="fas fa-sort"></i></a></th>
                        <th>سبب التصفية</th>
                        <th>الحالة النهائية</th>
                        <th>الإجراء</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($cleared_employees_data)): ?>
                        <?php foreach ($cleared_employees_data as $row):
                            // حساب الحالة النهائية بناءً على منطق الإجماع
                            $gm_status = $row['general_manager_approval'];
                            $finance_status = $row['finance_manager_approval'];
                            $hr_status = $row['hr_manager_approval'];
                            $project_status = $row['project_manager_approval'];

                            $approved_count = 0;
                            $rejected_count = 0;

                            $statuses = [$gm_status, $finance_status, $hr_status, $project_status];

                            foreach ($statuses as $status) {
                                if ($status === 'Approved') {
                                    $approved_count++;
                                } elseif ($status === 'Rejected') {
                                    $rejected_count++;
                                }
                            }

                            $calculated_overall_status_text = '';
                            $calculated_overall_status_class = '';

                            if ($approved_count === 4) { // الجميع وافق
                                $calculated_overall_status_text = 'مقبول';
                                $calculated_overall_status_class = 'approved';
                            } elseif ($rejected_count >= 1) { // أي رفض يجعلها مرفوضة
                                $calculated_overall_status_text = 'مرفوض';
                                $calculated_overall_status_class = 'rejected';
                            } else { // أي مزيج أو أي حالة معلقة
                                $calculated_overall_status_text = 'قيد المراجعة';
                                $calculated_overall_status_class = 'in-review';
                            }

                            // تحديث حضور الموظف إذا أصبحت حالته "مقبول"
                            if ($calculated_overall_status_text === 'مقبول') {
                                $employee_id_to_update = $row['employee_id'];
                                $update_sql = "UPDATE employees SET presence_status = 'تم ترصيد الحساب' WHERE id = ? AND presence_status != 'تم ترصيد الحساب'";
                                $stmt_update = $conn->prepare($update_sql);
                                if ($stmt_update) {
                                    $stmt_update->bind_param("i", $employee_id_to_update);
                                    $stmt_update->execute();
                                    $stmt_update->close();
                                }
                            }
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['current_profession']); ?></td>
                                <td><?php echo htmlspecialchars($row['clearing_date'] ?: 'غير محدد'); ?></td>
                                <td><?php echo htmlspecialchars($row['final_settlement_amount'] ?: 'غير محدد'); ?></td>
                                <td class="details-cell"><?php echo htmlspecialchars(mb_substr($row['clearing_reason'] ?: 'لا يوجد', 0, 100, 'UTF-8') . (mb_strlen($row['clearing_reason'] ?: '') > 100 ? '...' : '')); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $calculated_overall_status_class; ?>">
                                        <?php echo htmlspecialchars($calculated_overall_status_text); ?>
                                    </span>
                                </td>
                                <td class="action-buttons">
                                    <a href="view_terminated_employee.php?id=<?php echo htmlspecialchars($row['employee_id']); ?>" class="action-btn view"><i class="fas fa-eye"></i> عرض</a>
                                    <a href="delete_cleared_employee.php?id=<?php echo htmlspecialchars($row['id']); ?>" class="action-btn delete" onclick="return confirm('هل أنت متأكد من حذف سجل تصفية هذا الموظف نهائياً؟ هذا الإجراء لا يمكن التراجع عنه.');"><i class="fas fa-trash-alt"></i> حذف</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 20px;">لا يوجد موظفون مصَفون حاليًا.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="back-button">
            <a href="employees_db.php" class="btn-back"><i class="fas fa-arrow-right-from-bracket"></i> العودة إلى قائمة الموظفين النشطين</a>
        </div>
    </main>

    <footer>
       
        <p>جميع الحقوق محفوظة لمطوري شركة اسناد المدن</p>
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
<?php
// أغلق الاتصال بقاعدة البيانات في نهاية السكريبت
$conn->close();
?>