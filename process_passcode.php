<?php
// dbconnect.php يجب أن يكون في نفس المجلد
include 'dbconnect.php';

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $entered_code = $_POST['employee_code'] ?? '';
    $entered_password = $_POST['employee_password'] ?? '';

    if (empty($entered_code) || empty($entered_password)) {
        $message = "الرجاء إدخال الكود الوظيفي وكلمة السر.";
        $message_type = "error";
    } else {
        // التحقق من الكود الوظيفي وكلمة السر من جدول employees
        // نقوم بجلب employee_access_code (الكود) و employee_password_hash (الهاش) من جدول employees
        $stmt = $conn->prepare("SELECT id, full_name, employee_password_hash FROM employees WHERE employee_access_code = ?");
        
        if ($stmt) {
            $stmt->bind_param("s", $entered_code);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                // وجدنا موظفاً بهذا الكود الوظيفي، الآن نتحقق من كلمة السر
                $employee_data = $result->fetch_assoc();
                $employee_id = $employee_data['id'];
                $employee_name = $employee_data['full_name'];
                $stored_password_hash = $employee_data['employee_password_hash'];

                // التحقق من كلمة السر المدخلة مقابل الهاش المخزن
                if (password_verify($entered_password, $stored_password_hash)) {
                    // الكود الوظيفي وكلمة السر صحيحة
                    $message = "تم التحقق بنجاح! مرحباً بك يا " . htmlspecialchars($employee_name) . " (ID: " . htmlspecialchars($employee_id) . ").";
                    $message_type = "success";

                    // هنا يمكنك إضافة منطق تسجيل الدخول الفعلي للموظف
                    // مثل إنشاء جلسة (session) للمستخدم:
                    // session_start();
                    // $_SESSION['employee_id'] = $employee_id;
                    // $_SESSION['employee_name'] = $employee_name;
                    // header("Location: employee_dashboard.php"); // توجيه الموظف لصفحة خاصة به
                    // exit();

                } else {
                    $message = "الكود الوظيفي أو كلمة السر غير صحيحة.";
                    $message_type = "error";
                }

            } else {
                $message = "الكود الوظيفي أو كلمة السر غير صحيحة.";
                $message_type = "error";
            }
            $stmt->close();
        } else {
            $message = "خطأ في تحضير الاستعلام: " . $conn->error;
            $message_type = "error";
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التحقق من الكود الوظيفي</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f7f6;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            direction: rtl;
            text-align: right;
        }
        .container {
            background-color: #ffffff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 450px;
            box-sizing: border-box;
            border: 1px solid #e0e0e0;
        }
        h2 {
            color: #2c3e50;
            text-align: center;
            margin-bottom: 30px;
            font-size: 2em;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        h2 .fas {
            color: #007bff;
        }
        .form-group {
            margin-bottom: 25px;
        }
        label {
            display: block;
            margin-bottom: 10px;
            color: #555;
            font-weight: 600;
            font-size: 1.05em;
        }
        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 1em;
            box-sizing: border-box;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        input[type="text"]:focus, input[type="password"]:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.2);
            outline: none;
        }
        .btn {
            display: block;
            width: 100%;
            padding: 15px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .btn:hover {
            background-color: #0056b3;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
        }
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-size: 1em;
            text-align: center;
            border: 1px solid transparent;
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
        .back-button {
            display: block;
            width: 100%;
            padding: 12px;
            margin-top: 20px;
            background-color: #6c757d;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            text-align: center;
            text-decoration: none;
            transition: background-color 0.3s ease;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
        .back-button:hover {
            background-color: #5a6268;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2><i class="fas fa-check-circle"></i> التحقق من الكود الوظيفي</h2>

        <?php if (!empty($message)): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
            <div class="form-group">
                <label for="employee_code">الكود الوظيفي:</label>
                <input type="text" id="employee_code" name="employee_code" required>
            </div>
            <div class="form-group">
                <label for="employee_password">كلمة السر:</label>
                <input type="password" id="employee_password" name="employee_password" required>
            </div>
            <button type="submit" class="btn"><i class="fas fa-sign-in-alt"></i> تحقق</button>
        </form>

        <a href="dashboard.php" class="back-button"><i class="fas fa-arrow-right-from-bracket"></i> العودة للوحة التحكم</a>
    </div>
</body>
</html>