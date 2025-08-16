<?php
include 'dbconnect.php';

// لو في طلب لتحميل الرسائل
if (isset($_GET['employee_id'])) {
    $employee_id = intval($_GET['employee_id']);

    // جلب الرسائل الخاصة بالموظف بترتيب زمني
    $stmt = $conn->prepare("SELECT * FROM messages WHERE employee_id = ? ORDER BY created_at ASC");
    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $isEmployee = ($row['sender_type'] === 'employee');
        echo '<div class="message ' . ($isEmployee ? 'employee' : 'hr') . '">';
        if (!empty($row['message'])) {
            echo '<p>' . htmlspecialchars($row['message']) . '</p>';
        }
        if (!empty($row['attachment'])) {
            $file = $row['attachment'];
            $ext = pathinfo($file, PATHINFO_EXTENSION);
            if (in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'gif'])) {
                echo "<img src='$file' style='max-width: 200px; margin-top:5px;'>";
            } else {
                echo "<a href='$file' target='_blank'>تحميل المرفق</a>";
            }
        }
        echo '<span>' . $row['created_at'] . '</span>';
        echo '</div>';
    }
    $stmt->close();
    exit;
}
?>
