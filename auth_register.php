<?php
// process_register.php (or auth_register.php) - معالجة تسجيل المستخدمين الجدد
// تأكد تماماً أنه لا توجد أي مسافات بيضاء أو أسطر فارغة قبل هذا السطر.

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

include 'dbconnect.php'; // تضمين ملف الاتصال بقاعدة البيانات

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim(htmlspecialchars($_POST['full_name']));
    $email = trim(htmlspecialchars($_POST['email']));
    $password = $_POST['password']; 
    
    // تصحيح: تغيير password_confirm إلى confirm_password
    $confirm_password = $_POST['confirm_password']; 
    
    // تم حذف هذا السطر لأنه لم يعد لدينا حقل employee_access_code
    // $employee_code = trim(htmlspecialchars($_POST['employee_access_code'])); 
    $role = trim(htmlspecialchars($_POST['role']));

    // التحقق من أن جميع الحقول مملوءة
    if (empty($full_name) || empty($email) || empty($password) || empty($confirm_password) || empty($role)) {
        $_SESSION['register_message'] = "الرجاء ملء جميع الحقول.";
        header("Location: register.php");
        exit();
    }

    // التحقق من صحة تنسيق البريد الإلكتروني
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['register_message'] = "صيغة البريد الإلكتروني غير صحيحة.";
        header("Location: register.php");
        exit();
    }

    // التحقق من تطابق كلمات المرور
    if ($password !== $confirm_password) {
        $_SESSION['register_message'] = "كلمتا المرور غير متطابقتين.";
        header("Location: register.php");
        exit();
    }

    // التحقق من تعقيد كلمة المرور (مثال: 8 أحرف على الأقل)
    if (strlen($password) < 8) {
        $_SESSION['register_message'] = "يجب أن تكون كلمة المرور 8 أحرف على الأقل.";
        header("Location: register.php");
        exit();
    }

    // التحقق مما إذا كان البريد الإلكتروني موجوداً بالفعل 
    $stmt_check = $conn->prepare("SELECT id FROM users WHERE email = ?"); 
    if ($stmt_check === false) {
        error_log("خطأ في تحضير استعلام التحقق من البريد الإلكتروني: " . $conn->error . " في الملف " . __FILE__ . " السطر " . __LINE__);
        $_SESSION['register_message'] = "حدث خطأ غير متوقع. الرجاء المحاولة لاحقاً.";
        header("Location: register.php");
        exit();
    }
    $stmt_check->bind_param("s", $email); 
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    if ($result_check->num_rows > 0) {
        $_SESSION['register_message'] = "هذا البريد الإلكتروني مسجل بالفعل.";
        header("Location: register.php");
        exit();
    }
    $stmt_check->close();

    // تشفير كلمة المرور قبل التخزين
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // إدخال بيانات المستخدم الجديد في جدول users
    // تم حذف 'employee_access_code' من استعلام INSERT
    $stmt_insert = $conn->prepare("INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)"); 
    if ($stmt_insert === false) {
        error_log("خطأ في تحضير استعلام الإدخال: " . $conn->error . " في الملف " . __FILE__ . " السطر " . __LINE__);
        $_SESSION['register_message'] = "حدث خطأ أثناء التسجيل. الرجاء المحاولة مرة أخرى.";
        header("Location: register.php");
        exit();
    }
    
    // ربط المتغيرات: 'ssss' لأربع قيم نصية
    $stmt_insert->bind_param("ssss", $full_name, $email, $hashed_password, $role);
    
    if ($stmt_insert->execute()) {
        $_SESSION['register_message'] = "تم التسجيل بنجاح! يمكنك الآن تسجيل الدخول.";
        header("Location: login.php"); // التوجيه لصفحة تسجيل الدخول بعد النجاح
        exit();
    } else {
        error_log("فشل التسجيل: " . $stmt_insert->error . " في الملف " . __FILE__ . " السطر " . __LINE__);
        $_SESSION['register_message'] = "فشل التسجيل. الرجاء المحاولة مرة أخرى. (تفاصيل الخطأ في السجلات)";
        header("Location: register.php");
        exit();
    }
    $stmt_insert->close();
} else {
    // إذا لم يتم الوصول إلى الصفحة بطريقة POST
    $_SESSION['register_message'] = "الرجاء استخدام نموذج التسجيل.";
    header("Location: register.php");
    exit();
}

$conn->close();
// لا تضع علامة إغلاق ?> هنا