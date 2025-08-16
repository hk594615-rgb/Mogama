<?php
// register.php - صفحة عرض نموذج تسجيل حساب جديد
// يجب ألا يحتوي هذا الملف على أي مسافات بيضاء أو أسطر فارغة قبل هذا السطر.
session_start();

// إعدادات عرض الأخطاء (للتطوير فقط)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل حساب جديد</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f0f2f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            direction: rtl;
            text-align: right;
        }
        .register-container {
            background-color: #fff;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 500px;
            text-align: center;
        }
        .register-container h2 {
            color: #2c3e50;
            margin-bottom: 30px;
            font-size: 2.5em;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .register-container h2 .fas {
            color: #28a745; 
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
            border-color: #28a745;
            box-shadow: 0 0 0 4px rgba(40, 167, 69, 0.25);
            outline: none;
        }
        .btn-register {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 8px;
            background-color: #28a745;
            color: white;
            font-size: 1.15em;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.2);
        }
        .btn-register:hover {
            background-color: #218838;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(40, 167, 69, 0.3);
        }
        .login-link {
            margin-top: 20px;
            font-size: 0.95em;
            color: #555;
        }
        .login-link a {
            color: #007bff;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s ease;
        }
        .login-link a:hover {
            color: #0056b3;
            text-decoration: underline;
        }
        .message {
            color: #d9534f; 
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.9em;
            text-align: right;
        }
        .message.success {
            color: #155724; 
            background-color: #d4edda;
            border-color: #c3e6cb;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <h2><i class="fas fa-user-plus"></i> تسجيل حساب جديد</h2>

        <?php 
        if (isset($_SESSION['register_message'])) {
            $class = (strpos($_SESSION['register_message'], 'نجاح') !== false) ? 'success' : '';
            echo '<div class="message ' . $class . '">' . htmlspecialchars($_SESSION['register_message']) . '</div>';
            unset($_SESSION['register_message']);
        }
        ?>

        <form action="auth_register.php" method="POST">
            <div class="form-group">
                <label for="full_name">الاسم الكامل:</label>
                <input type="text" id="full_name" name="full_name" required>
            </div>
            <div class="form-group">
                <label for="email">البريد الإلكتروني:</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="password">كلمة المرور:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">تأكيد كلمة المرور:</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <div class="form-group">
                <label for="role">الدور:</label>
                <select id="role" name="role" required>
                    <option value="">-- اختر دوراً --</option>
                    <option value="المدير العام">المدير العام</option>
                    <option value="مدير المالي">مدير المالي</option>
                    <option value="مدير hr">مدير hr</option>
                    <option value="مدير المشاريع">مدير المشاريع</option>
                    <option value="موظف عادي">موظف عادي</option>
                    <option value="سائق">سائق</option>
                </select>
            </div>
            <button type="submit" class="btn-register">تسجيل</button>
        </form>

        <div class="login-link">
            لديك حساب بالفعل؟ <a href="login.php">سجل الدخول!</a>
        </div>
    </div>
</body>
</html>