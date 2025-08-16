<?php
session_start();
require_once 'dbconnect.php'; // تأكد من وجود ملف الاتصال بقاعدة البيانات

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header('Location: auth_login.php');
    exit();
}

// التحقق من صلاحية الوصول (المدير العام فقط)
$user_role = $_SESSION['role'] ?? '';
if ($user_role !== 'المدير العام') {
    $_SESSION['error_message'] = "ليس لديك الصلاحية للوصول إلى هذه الصفحة.";
    header('Location: dashboard.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// -------------------------------------------------------------------
// معالجة طلبات الاعتماد/الرفض
// -------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && isset($_POST['circular_id'])) {
    $circular_id = $_POST['circular_id'];
    $action = $_POST['action'];

    if ($action === 'approve') {
        $new_status = 'تمت الموافقة';
        $manager_notes = 'تم اعتماد التعميم من قبل المدير العام.';
    } elseif ($action === 'reject') {
        $new_status = 'تم الرفض';
        $manager_notes = 'تم رفض التعميم من قبل المدير العام.';
    } else {
        $message = 'إجراء غير صالح.';
        $message_type = 'error';
    }

    if (isset($new_status)) {
        // ابدأ معاملة (Transaction) لضمان تنفيذ كلا الاستعلامين بنجاح أو فشلهما معاً
        $conn->begin_transaction();

        try {
            // تحديث حالة التعميم في جدول `administrative_circulars`
            $stmt_update_circular = $conn->prepare("UPDATE administrative_circulars SET approval_status = ?, last_updated_at = NOW() WHERE id = ?");
            if (!$stmt_update_circular) {
                throw new Exception('خطأ في تهيئة استعلام التحديث: ' . htmlspecialchars($conn->error));
            }
            $stmt_update_circular->bind_param("si", $new_status, $circular_id);
            if (!$stmt_update_circular->execute()) {
                throw new Exception('خطأ في تحديث حالة التعميم: ' . htmlspecialchars($stmt_update_circular->error));
            }
            $stmt_update_circular->close();

            // إدراج سجل في جدول `approvals`
            $stmt_insert_approval = $conn->prepare("INSERT INTO approvals (circular_id, status, approved_by_id, approval_date, manager_notes) VALUES (?, ?, ?, NOW(), ?)");
            if (!$stmt_insert_approval) {
                throw new Exception('خطأ في إدراج سجل الاعتماد: ' . htmlspecialchars($conn->error));
            }
            $stmt_insert_approval->bind_param("siss", $circular_id, $new_status, $user_id, $manager_notes);
            if (!$stmt_insert_approval->execute()) {
                throw new Exception('خطأ في إدراج سجل الاعتماد: ' . htmlspecialchars($stmt_insert_approval->error));
            }
            $stmt_insert_approval->close();

            // إذا نجحت جميع العمليات، قم بتأكيد المعاملة
            $conn->commit();
            $message = 'تم تحديث حالة التعميم بنجاح.';
            $message_type = 'success';

        } catch (Exception $e) {
            // في حالة حدوث خطأ، قم بالتراجع عن المعاملة
            $conn->rollback();
            $message = $e->getMessage();
            $message_type = 'error';
        }
    }
}

// جلب التعاميم التي بانتظار الموافقة
$pending_circulars = [];
$sql = "SELECT id, circular_name, circular_number, created_at, created_by_role FROM administrative_circulars WHERE approval_status = 'قيد الانتظار' ORDER BY created_at DESC";
$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $pending_circulars[] = $row;
    }
    $result->free();
} else {
    $message = 'خطأ في جلب التعاميم: ' . $conn->error;
    $message_type = 'error';
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طلبات الاعتماد - لوحة التحكم</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Cairo', sans-serif; background-color: #f3f4f6; color: #1f2937; }
        .dark-mode { background-color: #1f2937; color: #f3f4f6; }
        .container { max-width: 1000px; }
        .alert { padding: 1rem; margin-bottom: 1rem; border-radius: 0.5rem; text-align: center; }
        .success { background-color: #d1fae5; color: #065f46; }
        .error { background-color: #fee2e2; color: #991b1b; }
        .card { background-color: #ffffff; border-radius: 0.75rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); }
        .btn { padding: 0.75rem 1.5rem; border-radius: 0.5rem; font-weight: 600; transition: all 0.3s; display: inline-flex; align-items: center; justify-content: center; }
        .btn-approve { background-color: #28a745; color: white; }
        .btn-approve:hover { background-color: #218838; }
        .btn-reject { background-color: #dc3545; color: white; }
        .btn-reject:hover { background-color: #c82333; }
    </style>
</head>
<body class="p-6">
    <div class="container mx-auto">
        <h1 class="text-3xl font-bold mb-8 text-center">طلبات الاعتماد</h1>

        <?php if ($message): ?>
            <div class="alert <?= $message_type ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if (empty($pending_circulars)): ?>
            <div class="bg-yellow-100 text-yellow-800 p-4 rounded-xl text-center">
                لا توجد تعاميم إدارية بانتظار الموافقة حالياً.
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($pending_circulars as $circular): ?>
                    <div class="card p-6">
                        <h2 class="text-xl font-semibold mb-2"><?= htmlspecialchars($circular['circular_name']) ?></h2>
                        <p class="text-gray-600 text-sm mb-4">
                            <span class="font-bold">رقم التعميم:</span> <?= htmlspecialchars($circular['circular_number']) ?>
                        </p>
                        <p class="text-gray-500 text-xs mb-4">
                            <span class="font-bold">تاريخ الإنشاء:</span> <?= htmlspecialchars($circular['created_at']) ?>
                        </p>
                        <p class="text-gray-500 text-xs mb-6">
                            <span class="font-bold">أنشأه:</span> <?= htmlspecialchars($circular['created_by_role']) ?>
                        </p>
                        <div class="flex justify-around space-x-4">
                            <!-- نموذج الاعتماد -->
                            <form method="POST" class="inline-block">
                                <input type="hidden" name="circular_id" value="<?= $circular['id'] ?>">
                                <input type="hidden" name="action" value="approve">
                                <button type="submit" class="btn btn-approve">
                                    <i class="fas fa-check-circle ml-2"></i> اعتماد
                                </button>
                            </form>
                            <!-- نموذج الرفض -->
                            <form method="POST" class="inline-block">
                                <input type="hidden" name="circular_id" value="<?= $circular['id'] ?>">
                                <input type="hidden" name="action" value="reject">
                                <button type="submit" class="btn btn-reject">
                                    <i class="fas fa-times-circle ml-2"></i> رفض
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <a href="dashboard.php" class="mt-8 inline-block text-blue-600 hover:text-blue-800 transition duration-300">
            <i class="fas fa-arrow-right-from-bracket mr-1"></i> العودة إلى لوحة التحكم
        </a>
    </div>
</body>
</html>
