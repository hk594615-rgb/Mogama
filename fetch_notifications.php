<?php
session_start();
require_once 'dbconnect.php'; // تأكد من المسار الصحيح

header('Content-Type: application/json');

$response = [
    'success' => false,
    'message' => 'حدث خطأ غير معروف.',
    'unread_count' => 0,
    'notifications' => [],
    'new_notifications' => [] // إشعارات جديدة للعرض كـ Toast
];

if (!isset($_SESSION['user_id']) || !isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    $response['message'] = 'غير مصرح لك بالوصول.';
    echo json_encode($response);
    exit();
}

$user_id = $_SESSION['user_id'];
$last_notification_id = isset($_GET['last_id']) ? (int)$_GET['last_id'] : 0; // لتعقب الإشعارات الجديدة


// جلب جميع الإشعارات للمستخدم
$sql_all = "SELECT id, message, link, is_read, created_at
            FROM notifications
            WHERE user_id = ?
            ORDER BY created_at DESC, id DESC"; // ترتيب حسب الأحدث

if ($stmt_all = $conn->prepare($sql_all)) {
    $stmt_all->bind_param("i", $user_id);
    $stmt_all->execute();
    $result_all = $stmt_all->get_result();
    while ($row = $result_all->fetch_assoc()) {
        $row['is_read'] = (bool)$row['is_read']; // تحويل إلى boolean
        $response['notifications'][] = $row;

        // تحديد الإشعارات الجديدة التي لم يتم عرضها كـ toast بعد
        if ($row['id'] > $last_notification_id && !$row['is_read']) { // فقط الإشعارات الجديدة وغير المقروءة
            $response['new_notifications'][] = $row;
        }
    }
    $stmt_all->close();
} else {
    $response['message'] = 'خطأ في إعداد استعلام جلب الإشعارات: ' . $conn->error;
    echo json_encode($response);
    $conn->close();
    exit();
}

// جلب عدد الإشعارات غير المقروءة
$sql_unread_count = "SELECT COUNT(*) AS unread_count
                    FROM notifications
                    WHERE user_id = ? AND is_read = FALSE";

if ($stmt_count = $conn->prepare($sql_unread_count)) {
    $stmt_count->bind_param("i", $user_id);
    $stmt_count->execute();
    $result_count = $stmt_count->get_result();
    $row_count = $result_count->fetch_assoc();
    $response['unread_count'] = $row_count['unread_count'];
    $stmt_count->close();
} else {
    $response['message'] = 'خطأ في إعداد استعلام جلب عدد الإشعارات غير المقروءة: ' . $conn->error;
    echo json_encode($response);
    $conn->close();
    exit();
}

$response['success'] = true;
echo json_encode($response);

$conn->close();
?>