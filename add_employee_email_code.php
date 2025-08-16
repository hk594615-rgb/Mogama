<?php
// تفعيل عرض الأخطاء للمساعدة في التصحيح أثناء التطوير
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// dbconnect.php يجب أن يكون في نفس المجلد
include 'dbconnect.php';

session_start();

// التحقق مما إذا كان المستخدم مسجلاً الدخول
// تم تغيير التحقق إلى 'user_code' ليطابق auth_login.php الجديد
if (!isset($_SESSION['employee_access_code'])) {
    header('Location: auth_login.php');
    exit();
}

// جلب الدور من الجلسة
$user_role = $_SESSION['role'] ?? 'غير محدد';

// التحقق من صلاحية الوصول: فقط للمدير أو مدير HR
// يمكنك تعديل الأدوار المسموح لها بالوصول هنا
if ($user_role !== 'المدير العام' && $user_role !== 'مدير hr') { // تأكد من مطابقة الأدوار
    $_SESSION['error_message'] = "ليس لديك الصلاحية للوصول إلى هذه الصفحة.";
    header('Location: dashboard.php'); // أو صفحة أخرى مناسبة
    exit();
}

// وظيفة لتوليد كود وظيفي (2 حرف و 3 أرقام)
function generateEmployeeCode() {
    $letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $numbers = '0123456789';
    $code = '';

    // 2 حروف عشوائية
    for ($i = 0; $i < 2; $i++) {
        $code .= $letters[rand(0, strlen($letters) - 1)];
    }
    // 3 أرقام عشوائية
    for ($i = 0; $i < 3; $i++) {
        $code .= $numbers[rand(0, strlen($numbers) - 1)];
    }
    return $code;
}

// وظيفة لتوليد كلمة مرور عشوائية (6 أرقام)
function generateRandomPassword() {
    $numbers = '0123456789';
    $password = '';

    // 6 أرقام عشوائية
    for ($i = 0; $i < 6; $i++) {
        $password .= $numbers[rand(0, strlen($numbers) - 1)];
    }
    return $password;
}

// متغيرات لتخزين الكود وكلمة المرور للعرض
$generated_code_display = '';
$generated_password_display = '';

// ----------------------------------------------------
// جزء معالجة بيانات النموذج (POST Request)
// ----------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // التحقق من وجود الحقول المطلوبة (employee_selected_id و employee_name)
    if (isset($_POST['employee_selected_id'], $_POST['employee_name'])) {
        $employee_id = $_POST['employee_selected_id'];
        $employee_name = $_POST['employee_name'];

        // بدء المعاملة لضمان سلامة البيانات
        $conn->begin_transaction();

        try {
            // 1. تحقق من وجود الموظف في جدول employees وجلب دوره (current_profession)
            $stmt_check_employee = $conn->prepare("SELECT current_profession FROM employees WHERE id = ? AND full_name = ?");
            if ($stmt_check_employee === false) {
                throw new Exception("خطأ في تحضير استعلام التحقق من الموظف: " . $conn->error);
            }
            $stmt_check_employee->bind_param("is", $employee_id, $employee_name);
            $stmt_check_employee->execute();
            $stmt_check_employee->bind_result($employee_profession);
            $stmt_check_employee->fetch();
            $stmt_check_employee->close();

            if (empty($employee_profession)) { // إذا لم يتم العثور على الموظف أو دوره
                throw new Exception("الموظف بالهوية والاسم المدخلين غير موجود أو دوره غير محدد في قاعدة بيانات الموظفين.");
            }

            // 2. تحقق مما إذا كان الكود قد تم إنشاؤه بالفعل لهذا الموظف في جدول passcodes
            $stmt_check_passcode_exists = $conn->prepare("SELECT COUNT(*) FROM passcodes WHERE employee_id = ?");
            if ($stmt_check_passcode_exists === false) {
                throw new Exception("خطأ في تحضير استعلام التحقق من الكود في passcodes: " . $conn->error);
            }
            $stmt_check_passcode_exists->bind_param("i", $employee_id);
            $stmt_check_passcode_exists->execute();
            $stmt_check_passcode_exists->bind_result($passcode_already_generated);
            $stmt_check_passcode_exists->fetch();
            $stmt_check_passcode_exists->close();

            if ($passcode_already_generated > 0) {
                throw new Exception("تم إنشاء كود مرور وكلمة مرور لهذا الموظف بالفعل. لا يمكن إنشاء بيانات دخول إضافية.");
            }

            // 3. توليد الكود الوظيفي والباسورد والتأكد من عدم تكرارهما
            $unique_code_found = false;
            $generated_code = '';
            $max_attempts = 10; // محاولات لتوليد كود فريد
            for ($i = 0; $i < $max_attempts; $i++) {
                $temp_code = generateEmployeeCode();
                // تحقق من فرادة الكود في جدول passcodes وجدول users (employee_access_code)
                $stmt_check_code = $conn->prepare("SELECT (SELECT COUNT(*) FROM passcodes WHERE generated_code = ?) + (SELECT COUNT(*) FROM users WHERE employee_access_code = ?) AS total_count");
                if ($stmt_check_code === false) {
                    throw new Exception("خطأ في تحضير استعلام التحقق من فرادة الكود: " . $conn->error);
                }
                $stmt_check_code->bind_param("ss", $temp_code, $temp_code);
                $stmt_check_code->execute();
                $stmt_check_code->bind_result($code_count);
                $stmt_check_code->fetch();
                $stmt_check_code->close();

                if ($code_count == 0) {
                    $generated_code = $temp_code;
                    $unique_code_found = true;
                    break;
                }
            }

            if (!$unique_code_found) {
                throw new Exception("فشل في توليد كود وظيفي فريد بعد عدة محاولات. يرجى المحاولة مرة أخرى.");
            }

            $unique_password_found = false;
            $generated_password = '';
            for ($i = 0; $i < $max_attempts; $i++) {
                $temp_password = generateRandomPassword(); // استخدام الوظيفة الجديدة لـ 6 أرقام
                // لا نحتاج للتحقق من فرادة كلمة المرور في أي جدول لأنها ستكون مشفرة في users و passcodes
                $generated_password = $temp_password;
                $unique_password_found = true; // دائماً تعتبر فريدة للاستخدام
                break;
            }

            if (!$unique_password_found) { // في حالة وجود منطق أعقد لتوليد كلمة المرور
                    throw new Exception("فشل في توليد كلمة مرور فريدة بعد عدة محاولات. يرجى المحاولة مرة أخرى.");
            }


            // ----------------------------------------------------
            // تخزين الكود وكلمة المرور (النصية) في جدول passcodes
            // ----------------------------------------------------
            $stmt_passcode = $conn->prepare("INSERT INTO passcodes (employee_id, employee_name, generated_code, generated_password) VALUES (?, ?, ?, ?)");
            if ($stmt_passcode === false) {
                throw new Exception("خطأ في تحضير استعلام إضافة الكود إلى passcodes: " . $conn->error);
            }
            $stmt_passcode->bind_param("isss", $employee_id, $employee_name, $generated_code, $generated_password);
            
            if (!$stmt_passcode->execute()) {
                throw new Exception("خطأ في حفظ الكود وكلمة المرور في جدول passcodes: " . $stmt_passcode->error);
            }
            $stmt_passcode->close();

            // ----------------------------------------------------
            // تحديث جدول employees بالكود الوظيفي وكلمة المرور النصية
            // ----------------------------------------------------
            $stmt_update_employee = $conn->prepare("UPDATE employees SET employee_access_code = ?, employee_password_hash = ? WHERE id = ?");
            if ($stmt_update_employee === false) {
                throw new Exception("خطأ في تحضير استعلام تحديث الموظف: " . $conn->error);
            }
            $stmt_update_employee->bind_param("ssi", $generated_code, $generated_password, $employee_id); // تخزينها نصية هنا
            
            if (!$stmt_update_employee->execute()) {
                throw new Exception("خطأ في تحديث بيانات الموظف (employee_access_code / employee_password_hash): " . $stmt_update_employee->error);
            }
            $stmt_update_employee->close();

            // ----------------------------------------------------
            // إضافة / تحديث بيانات الدخول في جدول users (الجدول الرئيسي للدخول)
            // ----------------------------------------------------
            $password_hash = password_hash($generated_password, PASSWORD_DEFAULT); // تشفير كلمة المرور

            // التحقق مما إذا كان هناك سجل موجود لهذا الموظف في جدول users
            // هنا هو المكان الأكثر احتمالاً لخطأ "Unknown column 'employee_id'" إذا لم يكن العمود موجوداً في جدول 'users'
            $stmt_check_user = $conn->prepare("SELECT id FROM users WHERE employee_id = ?");
            if ($stmt_check_user === false) {
                throw new Exception("خطأ في تحضير استعلام التحقق من المستخدم في users: " . $conn->error);
            }
            $stmt_check_user->bind_param("i", $employee_id);
            $stmt_check_user->execute();
            $user_in_users = $stmt_check_user->get_result();
            $stmt_check_user->close(); // أغلق stmt_check_user هنا بعد الحصول على النتائج

            if ($user_in_users->num_rows > 0) {
                // إذا كان هناك سجل موجود، قم بتحديثه
                $stmt_update_user = $conn->prepare("UPDATE users SET employee_access_code = ?, password_hash = ?, role = ? WHERE employee_id = ?");
                if ($stmt_update_user === false) {
                    throw new Exception("خطأ في تحضير استعلام تحديث المستخدم في users: " . $conn->error);
                }
                $stmt_update_user->bind_param("sssi", $generated_code, $password_hash, $employee_profession, $employee_id);
                if (!$stmt_update_user->execute()) {
                    throw new Exception("خطأ في تحديث بيانات المستخدم في جدول users: " . $stmt_update_user->error);
                }
                $stmt_update_user->close();
            } else {
                // إذا لم يكن هناك سجل، قم بإضافة سجل جديد
                $stmt_insert_user = $conn->prepare("INSERT INTO users (employee_id, full_name, employee_access_code, password_hash, role) VALUES (?, ?, ?, ?, ?)");
                if ($stmt_insert_user === false) {
                    throw new Exception("خطأ في تحضير استعلام إضافة المستخدم في users: " . $conn->error);
                }
                $stmt_insert_user->bind_param("issss", $employee_id, $employee_name, $generated_code, $password_hash, $employee_profession);
                if (!$stmt_insert_user->execute()) {
                    throw new Exception("خطأ في إضافة بيانات المستخدم إلى جدول users: " . $stmt_insert_user->error);
                }
                $stmt_insert_user->close();
            }


            // ----------------------------------------------------
            // رسالة النجاح وتخزين الكود وكلمة المرور للعرض
            // ----------------------------------------------------
            $conn->commit(); // تأكيد جميع العمليات في المعاملة
            $_SESSION['success_message'] = "تم إنشاء الكود وكلمة المرور بنجاح للموظف: " . $employee_name . ". وتم تحديث بيانات الدخول.";
            // تخزين القيم في الجلسة للعرض بعد إعادة التوجيه
            $_SESSION['generated_code_display'] = $generated_code;
            $_SESSION['generated_password_display'] = $generated_password;
            
        } catch (Exception $e) {
            $conn->rollback(); // التراجع عن جميع العمليات في حال حدوث أي خطأ
            $_SESSION['error_message'] = "فشل عملية الإنشاء: " . $e->getMessage();
        } finally {
            // لا تغلق الاتصال هنا لأنه قد يكون هناك استعلامات لاحقة (مثل جلب الموظفين)
            // سيتم إغلاق الاتصال في نهاية الملف.
        }
    } else {
        $_SESSION['error_message'] = "الرجاء اختيار موظف.";
    }
    header("Location: add_employee_email_code.php"); // إعادة التوجيه للصفحة نفسها لعرض الرسالة والكود
    exit();
}

// ----------------------------------------------------
// جزء جلب بيانات الموظفين (للقائمة المنسدلة - GET Request)
// ----------------------------------------------------
$employees = [];
// جلب الموظفين الذين ليس لديهم كود في passcodes بعد
// هذا يمنع إنشاء أكواد مكررة لنفس الموظف
$stmt_get_employees = $conn->prepare("SELECT e.id, e.full_name FROM employees e LEFT JOIN passcodes p ON e.id = p.employee_id WHERE p.employee_id IS NULL ORDER BY e.full_name ASC");
if ($stmt_get_employees === false) {
    $_SESSION['error_message'] = "خطأ في تحضير استعلام جلب الموظفين: " . $conn->error;
} else {
    $stmt_get_employees->execute();
    $result = $stmt_get_employees->get_result();
    while ($row = $result->fetch_assoc()) {
        $employees[] = $row;
    }
    $stmt_get_employees->close();
}

// إغلاق الاتصال بقاعدة البيانات في نهاية الملف بعد كل العمليات
$conn->close();

// جلب الكود وكلمة المرور من الجلسة للعرض بعد إعادة التوجيه
if (isset($_SESSION['generated_code_display'])) {
    $generated_code_display = $_SESSION['generated_code_display'];
    unset($_SESSION['generated_code_display']); // إزالتها بعد العرض
}
if (isset($_SESSION['generated_password_display'])) {
    $generated_password_display = $_SESSION['generated_password_display'];
    unset($_SESSION['generated_password_display']); // إزالتها بعد العرض
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء بيانات دخول الموظف</title>
       <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f0f2f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            direction: rtl;
            text-align: right;
        }
        .container {
            background-color: #ffffff;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 600px;
            text-align: center;
        }
        .container h2 {
            color: #2c3e50;
            margin-bottom: 30px;
            font-size: 2.2em;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .container h2 .fas {
            color: #007bff;
        }
        .form-group {
            margin-bottom: 25px;
            text-align: right;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
            font-size: 1.05em;
        }
        .form-group input, .form-group select {
            width: calc(100% - 20px);
            padding: 12px 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1.0em;
            box-sizing: border-box;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .form-group input:focus, .form-group select:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 4px rgba(0, 123, 255, 0.25);
            outline: none;
        }
        .btn-submit {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 8px;
            background-color: #28a745; /* لون أخضر */
            color: white;
            font-size: 1.15em;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.2);
        }
        .btn-submit:hover {
            background-color: #218838;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(40, 167, 69, 0.3);
        }
        .message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.95em;
            text-align: right;
        }
        .success-message {
            background-color: #e6ffed;
            color: #28a745;
            border: 1px solid #73e699;
        }
        .error-message {
            background-color: #ffebe6;
            color: #cc0000;
            border: 1px solid #ff9999;
        }
        .generated-credentials {
            background-color: #eaf6ff;
            border: 1px solid #b3d9ff;
            padding: 20px;
            border-radius: 10px;
            margin-top: 30px;
            text-align: right;
        }
        .generated-credentials p {
            margin: 8px 0;
            font-size: 1.1em;
            color: #333;
        }
        .generated-credentials strong {
            color: #0056b3;
            font-size: 1.2em;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2><i class="fas fa-user-plus"></i> إنشاء بيانات دخول الموظف</h2>

        <?php
        // عرض رسائل الجلسة
        if (isset($_SESSION['success_message'])) {
            echo '<div class="message success-message">' . $_SESSION['success_message'] . '</div>';
            unset($_SESSION['success_message']);
        }
        if (isset($_SESSION['error_message'])) {
            echo '<div class="message error-message">' . $_SESSION['error_message'] . '</div>';
            unset($_SESSION['error_message']);
        }
        ?>

        <form action="add_employee_email_code.php" method="POST">
            <div class="form-group">
                <label for="employee_select">اختيار الموظف:</label>
                <select id="employee_select" name="employee_select" required>
                    <option value="">-- اختر موظفاً --</option>
                    <?php foreach ($employees as $emp): ?>
                        <option
                            value="<?php echo htmlspecialchars($emp['id']); ?>"
                            data-fullname="<?php echo htmlspecialchars($emp['full_name']); ?>"
                        >
                            <?php echo htmlspecialchars($emp['full_name'] . ' (' . $emp['id'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="hidden" id="employee_selected_id" name="employee_selected_id">
                <input type="hidden" id="employee_name" name="employee_name">
            </div>

            <button type="submit" class="btn-submit">إنشاء بيانات الدخول</button>
        </form>

        <?php
        // عرض الكود وكلمة المرور المولدة إذا كانت موجودة
        if (!empty($generated_code_display) && !empty($generated_password_display)):
        ?>
            <div class="generated-credentials">
                <h3>بيانات الدخول التي تم إنشاؤها:</h3>
                <p>الكود الوظيفي: <strong><?php echo htmlspecialchars($generated_code_display); ?></strong></p>
                <p>كلمة المرور: <strong><?php echo htmlspecialchars($generated_password_display); ?></strong></p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const employeeSelect = document.getElementById('employee_select');
            const employeeIdField = document.getElementById('employee_selected_id');
            const employeeNameField = document.getElementById('employee_name');

            employeeSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                if (selectedOption.value) {
                    employeeIdField.value = selectedOption.value;
                    employeeNameField.value = selectedOption.dataset.fullname;
                } else {
                    // إذا لم يتم اختيار أي موظف، قم بإفراغ الحقول المخفية
                    employeeIdField.value = '';
                    employeeNameField.value = '';
                }
            });
        });
    </script>
</body>
</html>