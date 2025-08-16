<?php
// تضمين ملف الاتصال بقاعدة البيانات
require_once 'dbconnect.php';

$employee_to_display = null;
$message = '';
$message_type = ''; // 'error' أو 'info'

// التحقق مما إذا تم تمرير معرف موظف في الرابط
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $employee_id = $_GET['id'];

    // جلب بيانات الموظف لعرضها في الاستمارة
    $stmt = $conn->prepare("SELECT id, full_name, current_profession, hire_date, salary FROM employees WHERE id = ?");
    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $employee_to_display = $result->fetch_assoc();
    } else {
        $message = "الموظف المطلوب تصفيته غير موجود.";
        $message_type = 'error';
    }
    $stmt->close();
} else {
    $message = "لم يتم تحديد معرف الموظف لتصفيته.";
    $message_type = 'error';
}

$conn->close(); // إغلاق الاتصال بعد جلب البيانات
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>استمارة تصفية حساب موظف</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* General Styles */
        body {
            font-family: 'Inter', sans-serif, 'Segoe UI', Tahoma, Geneva, Verdana;
            background-color: #eef2f5; /* Light greyish blue background */
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            direction: rtl;
            text-align: right;
            line-height: 1.6;
            padding: 30px; /* Increased padding */
            box-sizing: border-box;
        }
        .container {
            background-color: #ffffff;
            padding: 45px; /* Increased padding */
            border-radius: 16px; /* More rounded corners */
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08); /* Softer, larger shadow */
            width: 90%;
            max-width: 650px; /* Slightly wider */
            box-sizing: border-box;
            margin-bottom: 30px;
            border: 1px solid #e0e0e0; /* Subtle border */
        }
        h2 {
            text-align: center;
            color: #2c3e50; /* Darker, professional blue/grey */
            margin-bottom: 35px;
            font-weight: 700;
            letter-spacing: -0.5px; /* Tighter letter spacing */
            font-size: 2.2em; /* Larger title */
        }

        /* Message styles */
        .message {
            padding: 18px; /* Larger padding */
            margin-bottom: 25px; /* More space */
            border-radius: 10px; /* More rounded */
            text-align: center;
            font-weight: 500;
            box-shadow: 0 3px 8px rgba(0,0,0,0.08); /* Softer shadow */
        }
        .message.error {
            background-color: #ffe6e6; /* Lighter red tint */
            color: #cc0000; /* Darker red */
            border: 1px solid #ffb3b3;
        }
        .message.info {
            background-color: #e6f7ff; /* Lighter blue tint */
            color: #006699; /* Darker blue */
            border: 1px solid #b3e0ff;
        }

        .employee-info {
            background-color: #f8fbfd; /* Very light blue background */
            padding: 25px; /* More padding */
            border-radius: 12px; /* Rounded corners */
            border: 1px solid #e9eff5; /* Subtle border */
            margin-bottom: 35px; /* More space below */
            display: grid; /* Use grid for better layout */
            grid-template-columns: 1fr 1fr; /* Two columns */
            gap: 15px 30px; /* Gap between rows and columns */
        }
        .employee-info p {
            margin: 0; /* Remove default margin */
            font-size: 1.05em; /* Slightly larger font */
            color: #556070; /* Muted grey */
        }
        .employee-info span {
            font-weight: 600;
            color: #333d4d; /* Darker text for labels */
        }

        form {
            margin-top: 30px;
            display: flex;
            flex-direction: column;
            gap: 20px; /* Increased gap between form elements */
        }
        form label {
            font-weight: 600;
            color: #333d4d;
            margin-bottom: 8px; /* More space below label */
            display: block;
            font-size: 1.05em;
        }
        form input[type="text"],
        form input[type="number"],
        form textarea {
            width: 100%;
            padding: 14px; /* Increased padding */
            border: 1px solid #d8e2ed; /* Softer border */
            border-radius: 10px; /* More rounded */
            box-sizing: border-box;
            font-size: 1.0em; /* Clearer font size */
            color: #333;
            background-color: #fefefe; /* Slightly off-white background */
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        form input[type="text"]:focus,
        form input[type="number"]:focus,
        form textarea:focus {
            outline: none;
            border-color: #6a9eff; /* Highlight on focus */
            box-shadow: 0 0 0 3px rgba(106, 158, 255, 0.2); /* Soft blue shadow */
        }
        form textarea {
            resize: vertical;
            min-height: 100px; /* Taller textarea */
        }

        .button-group {
            display: flex;
            justify-content: space-between;
            gap: 20px; /* Increased gap */
            margin-top: 30px; /* More space above buttons */
            width: 100%;
        }
        .button-group button,
        .button-group a {
            flex: 1;
            padding: 15px 25px; /* Larger padding for buttons */
            border-radius: 10px; /* More rounded */
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            display: inline-block;
            white-space: nowrap;
            font-size: 1.05em;
        }
        .button-group .submit-button {
            background-color: #2ecc71; /* Vibrant green */
            color: white;
            border: none;
        }
        .button-group .submit-button:hover {
            background-color: #27ae60;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
        }
        .button-group .cancel-button {
            background-color: #95a5a6; /* Muted grey */
            color: white;
            border: none;
        }
        .button-group .cancel-button:hover {
            background-color: #7f8c8d;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(149, 165, 166, 0.3);
        }

        /* Dark Mode Styles */
        body.dark-mode {
            background-color: #222d38; /* Darker blue-grey background */
            color: #e0e0e0;
        }
        body.dark-mode .container {
            background-color: #2b3a4a; /* Darker container */
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            border-color: #3b4d60;
        }
        body.dark-mode h2 {
            color: #f0f0f0;
        }
        body.dark-mode .message.error {
            background-color: #4a1a1a;
            color: #ffcccc;
            border-color: #6a2a2a;
        }
        body.dark-mode .message.info {
            background-color: #1a3a4a;
            color: #b3e0ff;
            border-color: #2a4a5a;
        }
        body.dark-mode .employee-info {
            background-color: #354454; /* Darker employee info box */
            border-color: #455a6a;
        }
        body.dark-mode .employee-info p {
            color: #d0d0d0;
        }
        body.dark-mode .employee-info span {
            color: #f0f0f0;
        }
        body.dark-mode form label {
            color: #e0e0e0;
        }
        body.dark-mode form input[type="text"],
        body.dark-mode form input[type="number"],
        body.dark-mode form textarea {
            background-color: #3f5166; /* Darker input fields */
            border-color: #4f6478;
            color: #e0e0e0;
        }
        body.dark-mode form input[type="text"]:focus,
        body.dark-mode form input[type="number"]:focus,
        body.dark-mode form textarea:focus {
            border-color: #9bbff9;
            box-shadow: 0 0 0 3px rgba(155, 191, 249, 0.2);
        }
        body.dark-mode .button-group .submit-button {
            background-color: #25a75b;
        }
        body.dark-mode .button-group .submit-button:hover {
            background-color: #1f8e4d;
            box-shadow: 0 5px 15px rgba(37, 167, 91, 0.3);
        }
        body.dark-mode .button-group .cancel-button {
            background-color: #607d8b;
        }
        body.dark-mode .button-group .cancel-button:hover {
            background-color: #546a77;
            box-shadow: 0 5px 15px rgba(96, 125, 139, 0.3);
        }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const isDarkMode = localStorage.getItem('darkMode') === 'true';
            if (isDarkMode) {
                document.body.classList.add('dark-mode');
            }
        });
    </script>
</head>
<body>
    <div class="container">
        <h2>استمارة تصفية حساب موظف</h2>

        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($employee_to_display): ?>
            <p style="text-align: center; color: #4a5a6a; font-weight: 600; font-size: 1.1em; margin-bottom: 25px;">
                الرجاء تأكيد وتعبئة تفاصيل التصفية للموظف:
            </p>
            
            <div class="employee-info">
                <p><span>الاسم الكامل:</span> <?php echo htmlspecialchars($employee_to_display['full_name']); ?></p>
                <p><span>المهنة الحالية:</span> <?php echo htmlspecialchars($employee_to_display['current_profession']); ?></p>
                <p><span>تاريخ التوظيف:</span> <?php echo htmlspecialchars($employee_to_display['hire_date']); ?></p>
                <p><span>الراتب:</span> <?php echo htmlspecialchars(number_format($employee_to_display['salary'], 2)); ?></p>
            </div>

            <form action="process_clearance.php?id=<?php echo $employee_id; ?>" method="POST">
                <label for="clearing_reason">سبب التصفية:</label>
                <input type="text" id="clearing_reason" name="clearing_reason" required placeholder="مثال: استقالة، انتهاء عقد، فصل..." autocomplete="off">

                <label for="final_settlement_amount">المبلغ النهائي للتسوية:</label>
                <input type="number" id="final_settlement_amount" name="final_settlement_amount" step="0.01" value="0.00" required placeholder="0.00">

                <label for="clearing_notes">ملاحظات إضافية (اختياري):</label>
                <textarea id="clearing_notes" name="clearing_notes" rows="4" placeholder="أي تفاصيل أخرى بخصوص التصفية..."></textarea>

                <div class="button-group">
                    <button type="submit" name="submit_clearance" class="submit-button">تأكيد التصفية والترحيل</button>
                    <a href="index.php" class="cancel-button">إلغاء والعودة</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>