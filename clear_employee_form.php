<?php
// تأكد من بدء الجلسة في هذه الصفحة إذا كان سيتم استخدامها من قبل مدير مسجل الدخول
// لكن بناءً على الكود المرسل، هذه الصفحة تبدو كواجهة مستخدم لجلب البيانات وعرضها،
// وليست صفحة تتطلب مصادقة مباشرة. إذا كنت تريد حمايتها، فستحتاج لإضافة تحقق الجلسة هنا.
// إذا كانت هذه الصفحة محمية بالفعل بواسطة ملف آخر يقوم بتضمينها أو عبر هيكل توجيه، فلا داعي لـ session_start هنا.
// ومع ذلك، إذا كانت قائمة بذاتها وتتطلب تسجيل دخول، فيجب إضافة:
// session_start();
// if (!isset($_SESSION['user_id'])) { // أو المتغير الذي تستخدمه لتأكيد تسجيل الدخول
//     header('Location: login.php');
//     exit();
// }

include 'dbconnect.php'; // تأكد من أن هذا الملف موجود وبه اتصالك بقاعدة البيانات $conn

$employee_id = null;
$employee_data = []; // بيانات الموظف المختار (إذا تم اختيار واحد)
$clearing_data = []; // بيانات التصفية إذا كان الموظف قد تم تصفيته بالفعل (لأغراض التعديل)
$message = '';
$message_type = '';
$all_employees = []; // قائمة لتخزين جميع الموظفين لعرضهم في القائمة المنسدلة

// جلب جميع الموظفين لعرضهم في القائمة المنسدلة
$sql_all_employees = "SELECT id, full_name FROM employees ORDER BY full_name ASC";
$result_all_employees = $conn->query($sql_all_employees);
if ($result_all_employees) {
    while ($row = $result_all_employees->fetch_assoc()) {
        $all_employees[] = $row;
    }
} else {
    error_log("خطأ في جلب قائمة الموظفين: " . $conn->error);
}


// جلب بيانات الموظف المحدد إذا تم تمرير ID (لتعديل تصفية موجودة أو بدء تصفية لموظف نشط)
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $employee_id = $_GET['id'];

    // أولاً: نحاول جلب بيانات الموظف من جدول 'employees' (الموظفين النشطين)
    $sql_select_employee = "SELECT id, full_name FROM employees WHERE id = ?";
    $stmt_select_employee = $conn->prepare($sql_select_employee);
    if ($stmt_select_employee === false) {
        $message = "خطأ في تحضير استعلام جلب بيانات الموظف النشط: " . $conn->error;
        $message_type = 'error';
    } else {
        $stmt_select_employee->bind_param("i", $employee_id);
        $stmt_select_employee->execute();
        $result_select_employee = $stmt_select_employee->get_result();
        $employee_data = $result_select_employee->fetch_assoc();
        $stmt_select_employee->close();

        // إذا لم يتم العثور على الموظف بهذا ID في جدول employees (ربما تم تصفيته بالفعل)
        if (!$employee_data) {
            // نحاول جلبه من جدول cleared_employees لتعديل بيانات التصفية الخاصة به
            $sql_select_clearing = "SELECT employee_id, full_name, clearing_date, final_settlement_amount, clearing_reason FROM cleared_employees WHERE employee_id = ?";
            $stmt_select_clearing = $conn->prepare($sql_select_clearing);
            if ($stmt_select_clearing === false) {
                   error_log("خطأ في تحضير استعلام جلب بيانات التصفية: " . $conn->error);
            } else {
                $stmt_select_clearing->bind_param("i", $employee_id);
                $stmt_select_clearing->execute();
                $result_select_clearing = $stmt_select_clearing->get_result();
                $clearing_data = $result_select_clearing->fetch_assoc();
                $stmt_select_clearing->close();

                // إذا وجد الموظف في جدول cleared_employees، استخدم بياناته الأساسية لملء النموذج
                if ($clearing_data) {
                    $employee_data = [
                        'id' => $clearing_data['employee_id'],
                        'full_name' => $clearing_data['full_name'],
                    ];
                } else {
                    // إذا لم يتم العثور على الموظف في أي من الجدولين
                    header("Location: employees_db.php?error=الموظف+المراد+تصفيته+غير+موجود.");
                    exit();
                }
            }
        }
        // إذا وجد الموظف في جدول employees، حاول جلب بيانات التصفية إذا كان قد تم تصفيته سابقا
        if ($employee_data) { // تأكد من أن $employee_data ليست فارغة قبل محاولة جلب التصفية
            $sql_select_clearing = "SELECT clearing_date, final_settlement_amount, clearing_reason FROM cleared_employees WHERE employee_id = ?";
            $stmt_select_clearing = $conn->prepare($sql_select_clearing);
            if ($stmt_select_clearing === false) {
                error_log("خطأ في تحضير استعلام جلب بيانات التصفية (بعد جلب الموظف النشط): " . $conn->error);
            } else {
                $stmt_select_clearing->bind_param("i", $employee_id);
                $stmt_select_clearing->execute();
                $result_select_clearing = $stmt_select_clearing->get_result();
                $clearing_data = $result_select_clearing->fetch_assoc();
                $stmt_select_clearing->close();
            }
        }
    }
} else {
    // إذا لم يتم تمرير ID، لا تفعل شيئًا سوى السماح للصفحة بالتحميل وعرض الاستمارة الفارغة
    // مع قائمة منسدلة لاختيار الموظف.
    $employee_data = []; // تأكد من أنها فارغة لبدء جديد
    $clearing_data = []; // تأكد من أنها فارغة لبدء جديد
}

// معالجة الرسائل العائدة من process_clearance.php
if (isset($_GET['msg'])) {
    $message = htmlspecialchars($_GET['msg']);
    $message_type = 'success';
} elseif (isset($_GET['error'])) {
    $message = htmlspecialchars($_GET['error']);
    $message_type = 'error';
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
         <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <title>استمارة تصفية الموظف</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4A90E2; /* أزرق عصري */
            --secondary-color: #50C878; /* أخضر ناعم */
            --accent-color: #F0A763; /* برتقالي دافئ */
            --text-color: #333;
            --light-bg: #F9F9F9;
            --dark-bg: #FFFFFF;
            --border-color: #E0E0E0;
            --input-bg: #fdfdfd;
            --shadow-light: 0 4px 10px rgba(0, 0, 0, 0.05);
            --shadow-medium: 0 8px 20px rgba(0, 0, 0, 0.1);
            --success-bg: #d4edda;
            --success-text: #155724;
            --error-bg: #f8d7da;
            --error-text: #721c24;
        }

        body {
            font-family: 'Cairo', sans-serif;
            margin: 0;
            padding: 0;
            background-color: var(--light-bg);
            color: var(--text-color);
            direction: rtl;
            text-align: right;
            line-height: 1.7;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
        }
        .container {
            max-width: 700px; /* تعديل العرض ليكون أكثر توازناً مع الحقول الأقل */
            margin: 30px auto;
            background-color: var(--dark-bg);
            padding: 40px;
            border-radius: 15px;
            box-shadow: var(--shadow-medium);
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        h1 {
            color: var(--primary-color);
            font-size: 2.2em; /* حجم مناسب أكثر */
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
            text-align: center; /* توسيط العنوان */
            justify-content: center; /* توسيط المحتوى الأفقي */
        }
        h1::after {
            content: '';
            position: absolute;
            right: 50%; /* توسيط الخط الزخرفي */
            transform: translateX(50%); /* توسيط الخط الزخرفي */
            bottom: -2px;
            width: 80px;
            height: 4px;
            background-color: var(--accent-color);
            border-radius: 2px;
        }
        h1 .fas {
            color: var(--accent-color);
            font-size: 0.9em;
        }
        .message-box {
            padding: 18px;
            margin-bottom: 25px;
            border-radius: 10px;
            font-size: 1.05em; /* حجم خط مناسب */
            text-align: center;
            font-weight: 600;
            box-shadow: var(--shadow-light);
            animation: slideIn 0.5s ease-out;
            line-height: 1.5;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .message-box.success {
            background-color: var(--success-bg);
            color: var(--success-text);
            border: 1px solid var(--success-text);
        }
        .message-box.error {
            background-color: var(--error-bg);
            color: var(--error-text);
            border: 1px solid var(--error-text);
        }
        .form-group {
            margin-bottom: 25px;
        }
        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 700;
            color: var(--primary-color);
            font-size: 1em; /* حجم خط مناسب */
        }
        .form-group input[type="text"],
        .form-group input[type="date"],
        .form-group input[type="number"],
        .form-group textarea,
        .form-group select {
            width: calc(100% - 24px); /* تعديل بسيط لحساب التباعد */
            padding: 14px;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            font-size: 1em;
            box-sizing: border-box;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
            background-color: var(--input-bg); /* خلفية مدخلات خفيفة */
        }
        .form-group input[type="text"]:focus,
        .form-group input[type="date"]:focus,
        .form-group input[type="number"]:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(74, 144, 226, 0.2); /* ظل أزرق عند التركيز */
            outline: none;
        }
        .form-group textarea {
            min-height: 120px; /* ارتفاع مناسب */
            resize: vertical;
        }
        .btn-submit {
            background-color: var(--secondary-color);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1.1em;
            font-weight: 700;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            box-shadow: var(--shadow-light);
            margin-top: 30px; /* تباعد علوي */
        }
        .btn-submit:hover {
            background-color: #3FA65F; /* درجة أغمق عند التحويم */
            transform: translateY(-3px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15);
        }
        .back-button {
            margin-top: 40px;
            text-align: center;
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
        }
        .btn-back {
            padding: 12px 25px; /* حجم مناسب لأزرار العودة */
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1em;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: white;
            background-color: #6c757d; /* لون رمادي */
            box-shadow: var(--shadow-light);
        }
        .btn-back:hover {
            background-color: #5a6268;
            transform: translateY(-3px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15);
        }
        small {
            color: var(--accent-color);
            font-weight: 600;
            display: block;
            margin-top: 5px;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .container {
                margin: 20px;
                padding: 25px;
            }
            h1 {
                font-size: 1.8em;
            }
            .form-group input, .form-group textarea, .form-group select {
                width: 100%;
            }
            .btn-submit, .btn-back {
                font-size: 0.95em;
                padding: 12px 20px;
            }
            .back-button {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>
            <i class="fas fa-file-alt"></i> استمارة تصفية الموظف
            <?php echo isset($employee_data['full_name']) ? ': ' . htmlspecialchars($employee_data['full_name']) : ''; ?>
        </h1>

        <?php if (!empty($message)): ?>
            <div class="message-box <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form action="process_clearance.php" method="POST">
            <input type="hidden" name="employee_id" id="hidden_employee_id" value="<?php echo htmlspecialchars($employee_id ?? ''); ?>">

            <div class="form-group">
                <label for="employee_select">اسم الموظف:</label>
                <select id="employee_select" name="employee_id_selected" required>
                    <option value="">اختر موظفاً...</option>
                    <?php foreach ($all_employees as $emp): ?>
                        <option value="<?php echo htmlspecialchars($emp['id']); ?>"
                            <?php echo ($employee_id == $emp['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($emp['full_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="clearing_date">تاريخ التصفية:</label>
                <input type="date" id="clearing_date" name="clearing_date" value="<?php echo htmlspecialchars($clearing_data['clearing_date'] ?? date('Y-m-d')); ?>" required>
            </div>
            
            <button type="submit" class="btn-submit"><i class="fas fa-save"></i> حفظ بيانات التصفية</button>
        </form>

        <div class="back-button">
            <a href="employees_db.php" class="btn-back"><i class="fas fa-arrow-right-from-bracket"></i> العودة إلى قائمة الموظفين النشطين</a>
            <a href="cleared_accounts.php" class="btn-back"><i class="fas fa-users-slash"></i> عرض الموظفين المصفين</a>
        </div>
    </div>

    <script>
        // JavaScript لتحديث قيمة حقل employee_id المخفي عند اختيار موظف من القائمة المنسدلة
        document.getElementById('employee_select').addEventListener('change', function() {
            document.getElementById('hidden_employee_id').value = this.value;
        });

        // إذا تم تحميل الصفحة بمعرف موظف (لتعديل)، تأكد من تحديد الموظف في القائمة المنسدلة
        window.onload = function() {
            var hiddenId = document.getElementById('hidden_employee_id').value;
            if (hiddenId) {
                document.getElementById('employee_select').value = hiddenId;
            }
        };
    </script>
</body>
</html>