<?php
session_start();
require_once 'dbconnect.php'; // تأكد من وجود ملف الاتصال بقاعدة البيانات

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header('Location: auth_login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$message = '';
$message_type = '';

// معالجة إرسال النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $circular_name = $_POST['circular_name'] ?? '';
    $circular_number = $_POST['circular_number'] ?? '';
    $circular_content = $_POST['circular_content'] ?? '';

    if (empty($circular_name) || empty($circular_number) || empty($circular_content)) {
        $message = 'الرجاء إدخال جميع الحقول المطلوبة.';
        $message_type = 'error';
    } else {
        // إعداد وحفظ التعميم في قاعدة البيانات بحالة 'قيد الانتظار'
        $stmt = $conn->prepare("INSERT INTO administrative_circulars (circular_name, circular_number, circular_content, created_by_user_id, created_by_role, approval_status) VALUES (?, ?, ?, ?, ?, 'قيد الانتظار')");
        if ($stmt) {
            $stmt->bind_param("sssis", $circular_name, $circular_number, $circular_content, $user_id, $user_role);
            if ($stmt->execute()) {
                $message = 'تم إرسال التعميم للموافقة بنجاح.';
                $message_type = 'success';
            } else {
                $message = 'حدث خطأ أثناء حفظ التعميم: ' . htmlspecialchars($stmt->error);
                $message_type = 'error';
            }
            $stmt->close();
        } else {
            $message = 'خطأ في تهيئة الاستعلام: ' . htmlspecialchars($conn->error);
            $message_type = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إضافة تعميم إداري </title>
  <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Cairo', sans-serif; background-color: #f3f4f6; color: #1f2937; }
        .dark-mode { background-color: #1f2937; color: #f3f4f6; }
        .container { max-width: 900px; }
        .alert { padding: 1rem; margin-bottom: 1rem; border-radius: 0.5rem; text-align: center; }
        .success { background-color: #d1fae5; color: #065f46; }
        .error { background-color: #fee2e2; color: #991b1b; }
        .form-input { padding: 0.75rem; border: 1px solid #d1d5db; border-radius: 0.5rem; width: 100%; transition: border-color 0.3s; }
        .form-input:focus { border-color: #2563eb; outline: none; }
    </style>
</head>
<body class="p-6">
    <div class="container mx-auto bg-white dark-mode:bg-gray-800 p-8 rounded-xl shadow-lg">
        <h1 class="text-3xl font-bold mb-6 text-center">
            
        <img src="images/logotn.png" alt="  " style="height: 85px; vertical-align: middle; margin-left: 10px;">
        إضافة تعميم إداري جديد</h1>
        
        <?php if ($message): ?>
            <div class="alert <?= $message_type ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-6">
            <div>
                <label for="circular_name" class="block text-sm font-medium mb-1">اسم التعميم:</label>
                <input type="text" id="circular_name" name="circular_name" class="form-input" required>
            </div>
            <div>
                <label for="circular_number" class="block text-sm font-medium mb-1">رقم التعميم:</label>
                <input type="text" id="circular_number" name="circular_number" class="form-input" required>
            </div>
            <div>
                <label for="circular_content" class="block text-sm font-medium mb-1">محتوى التعميم:</label>
                <textarea id="circular_content" name="circular_content" rows="10" class="form-input"></textarea>
            </div>
            
            <button type="submit" class="w-full bg-blue-600 text-white font-bold py-3 px-4 rounded-xl hover:bg-blue-700 transition duration-300">
                <i class="fas fa-paper-plane mr-2"></i> إرسال للموافقة
            </button>
        </form>

        <a href="dashboard.php" class="mt-6 inline-block text-blue-600 hover:text-blue-800 transition duration-300">
            <i class="fas fa-arrow-right-from-bracket mr-1"></i> العودة إلى لوحة التحكم
        </a>
    </div>
</body>
</html>
