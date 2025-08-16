<?php
session_start();
require_once 'dbconnect.php'; // تأكد من أن المسار صحيح

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'User not logged in.';
    echo json_encode($response);
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // لذا سنحافظ على قراءة الـ body لتكون متوافقة
    $input = json_decode(file_get_contents('php://input'), true);
    $received_user_id = $input['userId'] ?? null;

    if ($received_user_id !== null && (int)$received_user_id === (int)$user_id) {
        // تحديث جميع الإشعارات غير المقروءة للمستخدم الحالي إلى مقروءة
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
        if ($stmt) {
            $stmt->bind_param("i", $user_id);
            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'Notifications marked as read.';
            } else {
                $response['message'] = 'Database error: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $response['message'] = 'Failed to prepare statement: ' . $conn->error;
        }
    } else {
        $response['message'] = 'Invalid user ID received.';
    }
} else {
    $response['message'] = 'Invalid request method.';
}

$conn->close();
echo json_encode($response);
?>