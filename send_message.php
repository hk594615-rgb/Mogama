<?php
include 'dbconnect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // تحديد المرسل: موظف أو HR
    $sender_type = '';
    if (isset($_POST['sender_type']) && in_array($_POST['sender_type'], ['employee', 'hr'])) {
        $sender_type = $_POST['sender_type'];
    } else {
        // افتراضياً موظف
        $sender_type = 'employee';
    }

    $employee_id = intval($_POST['employee_id']);
    $message = trim($_POST['message']);
    $attachment = '';

    if (!empty($_FILES['attachment']['name'])) {
        $uploadDir = 'uploads/';
        $fileName = time() . '_' . basename($_FILES['attachment']['name']);
        $targetFilePath = $uploadDir . $fileName;
        if (move_uploaded_file($_FILES['attachment']['tmp_name'], $targetFilePath)) {
            $attachment = $targetFilePath;
        }
    }

    // منع إدخال رسالة فارغة
    if ($message === '' && $attachment === '') {
        exit('الرسالة فارغة');
    }

    $stmt = $conn->prepare("INSERT INTO messages (sender_type, employee_id, message, attachment) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("siss", $sender_type, $employee_id, $message, $attachment);
    $stmt->execute();
    $stmt->close();

    echo 'تم الإرسال بنجاح';
} else {
    echo 'طريقة الطلب غير صحيحة';
}
?>
