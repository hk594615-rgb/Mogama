<?php
// تضمين ملف الاتصال بقاعدة البيانات
require_once 'dbconnect.php';

// الحصول على التاريخ الحالي بتنسيق YYYY-MM-DD
// سيتم استخدام هذا لإخفاء الطلبات التي انتهى تاريخها من العرض
$current_date = date("Y-m-d"); 

// استعلام لجلب جميع طلبات الإجازة مع اسم الموظف من جدول الموظفين
// وعرض فقط الطلبات التي لم ينتهي تاريخها بعد (أو التي لا تزال قيد الانتظار/موافق عليها)
// **ملاحظة:** إذا كنت تريد إخفاء الطلبات بشكل صارم بعد تاريخ الانتهاء بغض النظر عن حالتها، 
// قم بإزالة الجزء "OR lr.status IN ('pending', 'approved')" من جملة WHERE.
$sql = "SELECT lr.*, e.full_name as employee_name 
        FROM leave_requests lr
        JOIN employees e ON lr.employee_id = e.id
        WHERE lr.end_date >= '$current_date' OR lr.status IN ('pending', 'approved', 'rejected')
        ORDER BY lr.request_date DESC";
$result = $conn->query($sql);

$leave_requests = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        // حساب مدة الإجازة
        $start_date = new DateTime($row['start_date']);
        $end_date = new DateTime($row['end_date']);
        // +1 لتضمين يوم البدء في حساب المدة
        $interval = $start_date->diff($end_date);
        $row['duration_days'] = $interval->days + 1; 

        // تحديد ما إذا كانت الإجازة مستحقة أم لا (مثال افتراضي)
        // **هام: هنا تحتاج إلى منطقك الخاص لتحديد الاستحقاق.**
        // هذا مجرد مثال بسيط. قد تحتاج إلى جلب رصيد إجازات الموظف من قاعدة البيانات
        // ومقارنته بمدة الإجازة المطلوبة، أو قواعد أخرى.
        $row['is_entitled'] = ($row['duration_days'] <= 10) ? true : false; // مثال: مستحق إذا كانت المدة <= 10 أيام

        $leave_requests[] = $row;
    }
}

// إغلاق الاتصال بقاعدة البيانات
$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>أرشيف طلبات الإجازة</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* CSS لصفحة أرشيف طلبات الإجازة */
        :root {
            --primary-color: #007bff;
            --primary-dark: #0056b3;
            --secondary-color: #6c757d;
            --background-light: #f0f2f5;
            --background-dark: #2c2c2c;
            --card-background-light: #ffffff;
            --card-background-dark: #3a3a3a;
            --text-color-light: #333;
            --text-color-dark: #f0f0f0;
            --border-color-light: #e0e0e0;
            --border-color-dark: #555;
            --shadow-light: 0 4px 12px rgba(0, 0, 0, 0.08);
            --shadow-dark: 0 4px 12px rgba(0, 0, 0, 0.3);
            --success-color: #28a745;
            --pending-color: #ffc107;
            --approved-color: #007bff; 
            --rejected-color: #dc3545;
            --entitled-color: #28a745; /* لون للمستحق */
            --not-entitled-color: #dc3545; /* لون لغير المستحق */
            --delete-button-bg: #dc3545;
            --delete-button-hover-bg: #c82333;
            --print-button-bg: #21a81e; /* لون أخضر لزر الطباعة */
            --print-button-hover-bg: #1c8c19;
        }

        body {
            font-family: 'Inter', sans-serif, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: var(--background-light);
            color: var(--text-color-light);
            direction: rtl;
            text-align: right;
            transition: background-color 0.3s, color 0.3s;
        }

        .container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            background-color: var(--card-background-light);
            border-radius: 12px;
            box-shadow: var(--shadow-light);
            transition: background-color 0.3s, box-shadow 0.3s;
        }

        h1 {
            text-align: center;
            color: var(--primary-color);
            margin-bottom: 40px;
            font-size: 2.5em;
            font-weight: 700;
        }

        .leave-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            padding: 10px;
        }

        .leave-card {
            background-color: var(--card-background-light);
            border: 1px solid var(--border-color-light);
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out, background-color 0.3s, border-color 0.3s;
            display: flex;
            flex-direction: column;
            justify-content: space-between; 
        }

        .leave-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border-color-light);
        }

        .card-header h3 {
            margin: 0;
            color: var(--primary-color);
            font-size: 1.5em;
            font-weight: 600;
        }

        .status-badge {
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9em;
            color: white;
            text-transform: capitalize;
        }

        .status-badge.pending { background-color: var(--pending-color); }
        .status-badge.approved { background-color: var(--success-color); } /* Used for "طلب مقبول" */
        .status-badge.rejected { background-color: var(--rejected-color); }
        .status-badge.draft { background-color: var(--secondary-color); } 

        .entitlement-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-weight: 500;
            font-size: 0.85em;
            color: white;
            margin-right: 10px; 
        }

        .entitlement-badge.entitled { background-color: var(--entitled-color); }
        .entitlement-badge.not-entitled { background-color: var(--not-entitled-color); }


        .card-body p {
            margin-bottom: 10px;
            color: var(--text-color-light);
            font-size: 1em;
            line-height: 1.6;
        }

        .card-body strong {
            color: var(--primary-dark);
            margin-left: 5px; 
        }
        
        /* نمط للسبب إذا كان موجودًا */
        .card-body .reason-text {
            background-color: #f8f9fa; 
            border-radius: 8px;
            padding: 12px;
            margin-top: 15px;
            border: 1px solid var(--border-color-light);
            font-style: italic;
            color: #555;
            word-break: break-word; 
        }

        .approvals {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid var(--border-color-light);
            display: flex;
            flex-wrap: wrap; 
            gap: 15px; 
            justify-content: flex-end; 
        }

        .approval-item {
            display: flex;
            align-items: center;
            font-size: 0.9em;
            color: var(--secondary-color);
            flex: 1 1 auto; 
            min-width: 120px; 
            justify-content: flex-end; 
        }

        .approval-icon {
            margin-right: 8px;
            font-size: 1.2em;
        }

        .approval-icon.approved { color: var(--success-color); }
        .approval-icon.pending { color: var(--pending-color); }
        .approval-icon.rejected { color: var(--rejected-color); }

        /* No results message */
        .no-results {
            text-align: center;
            font-size: 1.2em;
            color: var(--secondary-color);
            padding: 50px;
            background-color: var(--card-background-light);
            border-radius: 12px;
            box-shadow: var(--shadow-light);
        }

        /* زر العودة للرئيسية */
        .back-button-container {
            text-align: center;
            margin-top: 40px;
            margin-bottom: 20px;
        }
        .back-button {
            display: inline-block;
            background-color: var(--primary-color);
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
        }
        .back-button:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 123, 255, 0.2);
        }

        /* زر تبديل الوضع (Dark Mode Toggle) */
        .theme-toggle-button {
            position: fixed;
            bottom: 30px;
            left: 30px; 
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
            box-shadow: var(--shadow-light);
            transition: background-color 0.3s, transform 0.2s, box-shadow 0.3s;
            z-index: 1000;
        }

        .theme-toggle-button:hover {
            background-color: var(--primary-dark);
            transform: scale(1.05);
        }

        /* أزرار الإجراءات في التذييل */
        .card-footer {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid var(--border-color-light);
            text-align: left; /* للحفاظ على زر الحذف على اليسار */
            display: flex; /* لجعل الأزرار بجانب بعضها */
            justify-content: flex-start; /* الأزرار تبدأ من اليسار */
            align-items: center;
            gap: 10px; /* مسافة بين الأزرار */
        }

        .delete-button {
            display: inline-block;
            background-color: var(--delete-button-bg);
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 500;
            transition: background-color 0.3s ease, transform 0.2s ease;
            font-size: 0.9em;
        }

        .delete-button:hover {
            background-color: var(--delete-button-hover-bg);
            transform: translateY(-1px);
        }

        /* نمط زر طباعة PDF */
        .print-pdf-button {
            display: inline-block;
            background-color: var(--print-button-bg);
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 500;
            transition: background-color 0.3s ease, transform 0.2s ease;
            font-size: 0.9em;
        }

        .print-pdf-button:hover {
            background-color: var(--print-button-hover-bg);
            transform: translateY(-1px);
        }

        /* Dark Mode Styles */
        body.dark-mode {
            background-color: var(--background-dark);
            color: var(--text-color-dark);
        }
        body.dark-mode .container {
            background-color: var(--card-background-dark);
            box-shadow: var(--shadow-dark);
        }
        body.dark-mode h1 {
            color: var(--primary-color); 
        }
        body.dark-mode .leave-card {
            background-color: var(--card-background-dark);
            border-color: var(--border-color-dark);
            box-shadow: var(--shadow-dark);
        }
        body.dark-mode .card-header {
            border-bottom-color: var(--border-color-dark);
        }
        body.dark-mode .card-header h3 {
            color: var(--primary-color);
        }
        body.dark-mode .card-body p {
            color: var(--text-color-dark);
        }
        body.dark-mode .card-body strong {
            color: var(--primary-color); 
        }
        body.dark-mode .card-body .reason-text {
            background-color: #4a4a4a;
            border-color: var(--border-color-dark);
            color: #ccc;
        }
        body.dark-mode .approvals {
            border-top-color: var(--border-color-dark);
        }
        body.dark-mode .approval-item {
            color: #bbb;
        }
        body.dark-mode .no-results {
            background-color: var(--card-background-dark);
            box-shadow: var(--shadow-dark);
        }
        body.dark-mode .back-button {
            background-color: #1a5ca6; 
        }
        body.dark-mode .back-button:hover {
            background-color: #144988;
        }
        body.dark-mode .theme-toggle-button {
            background-color: #1a5ca6;
        }
        body.dark-mode .theme-toggle-button:hover {
            background-color: #144988;
        }
        body.dark-mode .card-footer {
            border-top-color: var(--border-color-dark);
        }
        body.dark-mode .delete-button {
            background-color: #bb2d3b; 
        }
        body.dark-mode .delete-button:hover {
            background-color: #a71e2b;
        }
        /* Dark Mode for print button */
        body.dark-mode .print-pdf-button {
            background-color: #1a7a18; 
        }
        body.dark-mode .print-pdf-button:hover {
            background-color: #146112;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="container">
        <h1>أرشيف طلبات الإجازة</h1>

        <?php if (!empty($leave_requests)): ?>
            <div class="leave-cards-grid">
                <?php foreach ($leave_requests as $request): ?>
                    <div class="leave-card">
                        <div class="card-header">
                            <h3>طلب إجازة: <?php echo htmlspecialchars($request['employee_name']); ?></h3>
                            <span class="status-badge 
                                <?php 
                                    // تحديد ما إذا كان الطلب مقبولاً بالكامل
                                    $is_fully_approved = ($request['approval_gm'] == 1 && 
                                                          $request['approval_hr'] == 1 && 
                                                          $request['approval_finance'] == 1 && 
                                                          $request['approval_project'] == 1);

                                    if ($is_fully_approved) {
                                        echo 'approved'; // لتطبيق نمط CSS للون الأخضر (الموافق عليه)
                                    } elseif (strtolower($request['status']) == 'rejected') {
                                        echo 'rejected'; // لتطبيق نمط CSS للون الأحمر (المرفوض)
                                    } else {
                                        echo 'pending'; // لتطبيق نمط CSS للون الأصفر (قيد الانتظار)
                                    }
                                ?>
                            ">
                                <?php
                                    if ($is_fully_approved) {
                                        echo 'طلب مقبول';
                                    } elseif (strtolower($request['status']) == 'rejected') {
                                        echo 'مرفوض';
                                    } else {
                                        echo 'قيد الانتظار';
                                    }
                                ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <p><strong>اسم الموظف:</strong> <?php echo htmlspecialchars($request['employee_name']); ?></p>
                            <p><strong>نوع الإجازة:</strong> <?php echo htmlspecialchars($request['leave_type']); ?></p>
                            <p><strong>تاريخ البدء:</strong> <?php echo htmlspecialchars($request['start_date']); ?></p>
                            <p><strong>تاريخ الانتهاء:</strong> <?php echo htmlspecialchars($request['end_date']); ?></p>
                            <p><strong>مدة الإجازة:</strong> <?php echo htmlspecialchars($request['duration_days']); ?> أيام</p>
                            <p>
                                <strong>الاستحقاق:</strong> 
                                <span class="entitlement-badge <?php echo $request['is_entitled'] ? 'entitled' : 'not-entitled'; ?>">
                                    <?php echo $request['is_entitled'] ? 'مستحق' : 'غير مستحق'; ?>
                                </span>
                            </p>
                            <p><strong>تاريخ الطلب:</strong> <?php echo htmlspecialchars($request['request_date']); ?></p>
                            <?php if (!empty($request['reason'])): ?>
                                <p><strong>السبب:</strong></p>
                                <div class="reason-text"><?php echo nl2br(htmlspecialchars($request['reason'])); ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="approvals">
                            <div class="approval-item">
                                <i class="approval-icon fas <?php echo ($request['approval_gm'] == 1) ? 'fa-check-circle approved' : 'fa-clock pending'; ?>"></i>
                                موافقة المدير العام
                            </div>
                            <div class="approval-item">
                                <i class="approval-icon fas <?php echo ($request['approval_hr'] == 1) ? 'fa-check-circle approved' : 'fa-clock pending'; ?>"></i>
                                موافقة الموارد البشرية
                            </div>
                            <div class="approval-item">
                                <i class="approval-icon fas <?php echo ($request['approval_finance'] == 1) ? 'fa-check-circle approved' : 'fa-clock pending'; ?>"></i>
                                موافقة المالية
                            </div>
                            <div class="approval-item">
                                <i class="approval-icon fas <?php echo ($request['approval_project'] == 1) ? 'fa-check-circle approved' : 'fa-clock pending'; ?>"></i>
                                موافقة مدير المشروع
                            </div>
                        </div>
                        <div class="card-footer">
                            <?php
                                // نفس المنطق المستخدم لتحديد ما إذا كان الطلب مقبولاً بالكامل
                                $is_fully_approved = ($request['approval_gm'] == 1 && 
                                                      $request['approval_hr'] == 1 && 
                                                      $request['approval_finance'] == 1 && 
                                                      $request['approval_project'] == 1);

                                if ($is_fully_approved) {
                            ?>
                                    <a href="generate_pdf.php?id=<?php echo htmlspecialchars($request['id']); ?>" 
                                       class="print-pdf-button" target="_blank">
                                        <i class="fas fa-file-pdf"></i> طباعة PDF
                                    </a>
                            <?php
                                }
                            ?>
                            <a href="delete_leave.php?id=<?php echo htmlspecialchars($request['id']); ?>" 
                               class="delete-button">
                                <i class="fas fa-trash-alt"></i> حذف
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-results">
                <p>لا توجد طلبات إجازة لعرضها حاليًا.</p>
            </div>
        <?php endif; ?>

        <div class="back-button-container">
            <a href="create_leave_request.php" class="back-button">العودة إلى صفحة طلب الإجازة</a>
        </div>
    </div>
    <div class="back-button-container">
        <a href="dashboard.php" class="back-button">العودة إلى لوحة التحكم</a>
    </div>

    <button class="theme-toggle-button" id="themeToggleButton">
        <i class="fas fa-moon"></i>
    </button>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const themeToggleButton = document.getElementById('themeToggleButton');
            const body = document.body;

            // التحقق من حالة الوضع (داكن/فاتح) المحفوظة في localStorage
            const savedTheme = localStorage.getItem('darkMode');
            if (savedTheme === 'true') {
                body.classList.add('dark-mode');
                themeToggleButton.innerHTML = '<i class="fas fa-sun"></i>'; // أيقونة الشمس للوضع الفاتح
            } else {
                themeToggleButton.innerHTML = '<i class="fas fa-moon"></i>'; // أيقونة القمر للوضع الداكن
            }

            // تبديل الوضع عند النقر على الزر
            themeToggleButton.addEventListener('click', function() {
                body.classList.toggle('dark-mode');
                const isDarkMode = body.classList.contains('dark-mode');
                localStorage.setItem('darkMode', isDarkMode); // حفظ التفضيل

                // تغيير الأيقونة بناءً على الوضع الجديد
                if (isDarkMode) {
                    themeToggleButton.innerHTML = '<i class="fas fa-sun"></i>';
                } else {
                    themeToggleButton.innerHTML = '<i class="fas fa-moon"></i>';
                }
            });
        });
    </script>
</body>
</html>