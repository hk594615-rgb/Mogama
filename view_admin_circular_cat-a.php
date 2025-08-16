<?php
session_start();
require_once 'dbconnect.php'; // تأكد من وجود ملف الاتصال بقاعدة البيانات

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header('Location: auth_login.php');
    exit();
}

$employee_access_code = $_SESSION['user_id']; // استخدام user_id من الجلسة ككود وظيفي
$user_job_title = ''; // تهيئة متغير الوظيفة
$dashboard_link = 'dashboard_actions.php'; // الرابط الافتراضي للوحة التحكم (dashboard_actions.php)

$message = '';
$approved_circulars = [];

// استعلام قاعدة البيانات لجلب وظيفة الموظف بناءً على الكود الوظيفي من عمود 'current_profession'
if ($conn) {
    // تم تحديث الاستعلام لجلب عمود 'current_profession'
    $stmt = $conn->prepare("SELECT current_profession FROM employees WHERE employee_access_code = ?");
    if ($stmt) {
        // إذا كان الكود الوظيفي سلسلة نصية، قم بتغيير "i" إلى "s"
        $stmt->bind_param("s", $employee_access_code);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            // استخدام الوظيفة من قاعدة البيانات مباشرة
            $user_job_title = $row['current_profession'];
        }
        $stmt->close();
    }

    // تحديد مسار العودة بناءً على وظيفة الموظف المخزنة في قاعدة البيانات
    // تم تحديث قائمة الوظائف الأربعة التي تذهب إلى dashboard.php
    $jobs_with_full_access = ['مدير hr', 'مدير المالي', 'مدير المشاريع', 'محاسب'];

    if (in_array($user_job_title, $jobs_with_full_access)) {
        $dashboard_link = 'dashboard.php';
    } else {
        // جميع الوظائف الأخرى
        $dashboard_link = 'dashboard_actions.php';
    }
}

// جلب التعاميم التي تمت الموافقة عليها فقط
if ($conn) {
    $sql = "SELECT id, circular_name, circular_number, circular_content, created_at, created_by_role FROM administrative_circulars WHERE approval_status = 'تمت الموافقة' ORDER BY created_at DESC";
    $result = $conn->query($sql);

    if ($result) {
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $approved_circulars[] = $row;
            }
            $result->free();
        } else {
            $message = 'لا توجد تعاميم إدارية معتمدة لعرضها حالياً.';
        }
    } else {
        $message = 'خطأ في جلب التعاميم: ' . $conn->error;
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التعاميم الإدارية - لوحة التحكم</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #f0f2f5;
            color: #1a202c;
        }
        .circular-card {
            background-color: #ffffff;
            border-radius: 1rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease-in-out, box-shadow 0.3s ease-in-out;
        }
        .circular-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .circular-content h1, .circular-content h2, .circular-content h3 {
            font-weight: 700;
            margin-top: 1rem;
            margin-bottom: 0.5rem;
        }
        .circular-content p {
            margin-bottom: 1rem;
            line-height: 1.6;
        }
        .circular-content ul, .circular-content ol {
            margin-bottom: 1rem;
            padding-right: 1.5rem;
        }
    </style>
</head>
<body class="p-8">
    <div class="container mx-auto max-w-4xl">
        <h1 class="text-4xl font-bold mb-8 text-center text-gray-800">التعاميم الإدارية المعتمدة</h1>

        <?php if ($message): ?>
            <div class="bg-blue-100 text-blue-800 p-4 rounded-xl text-center shadow-md">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php else: ?>
            <div class="space-y-8">
                <?php foreach ($approved_circulars as $circular): ?>
                    <div class="circular-card p-8 border border-gray-200">
                        <div class="flex justify-between items-start mb-4 border-b pb-4 border-gray-200">
                            <div>
                                <h2 class="text-2xl font-bold text-blue-700"><?= htmlspecialchars($circular['circular_name']) ?></h2>
                                <p class="text-gray-500 text-sm mt-1">رقم التعميم: <span class="font-semibold"><?= htmlspecialchars($circular['circular_number']) ?></span></p>
                            </div>
                            <div class="text-left text-sm text-gray-500">
                                <p>تاريخ الإنشاء: <span class="font-semibold"><?= htmlspecialchars($circular['created_at']) ?></span></p>
                                <p>أنشأه: <span class="font-semibold"><?= htmlspecialchars($circular['created_by_role']) ?></span></p>
                            </div>
                        </div>
                        <div class="circular-content leading-relaxed text-gray-700">
                            <?= $circular['circular_content'] ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="mt-10 text-center">
            <a href="dashboard.php" class="inline-flex items-center px-6 py-3 bg-blue-600 text-white font-semibold rounded-full shadow-lg hover:bg-blue-700 transition-colors duration-300">
                <i class="fas fa-arrow-right-from-bracket ml-2"></i> العودة إلى لوحة التحكم
            </a>
        </div>
    </div>
</body>
</html>
