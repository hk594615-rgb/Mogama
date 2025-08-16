<?php
session_start();
include 'dbconnect.php';

// تحقق من وجود بيانات الجلسة المطلوبة
if (!isset($_SESSION['user_id']) || !isset($_SESSION['full_name']) || !isset($_SESSION['employee_access_code'])) {
    header("Location: login.php");
    exit;
}

// اجلب بيانات الموظف من الجلسة
$employee_id = $_SESSION['user_id'];
$employee_name = $_SESSION['full_name'];
$employee_code = $_SESSION['employee_access_code'];

// تعامل مع POST لإرسال رسالة
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = $_POST['message'] ?? '';
    $attachment = '';

    if (!empty($_FILES['attachment']['name'])) {
        $targetDir = "uploads/";
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }
        $fileName = basename($_FILES["attachment"]["name"]);
        $targetFilePath = $targetDir . time() . "_" . $fileName;
        if (move_uploaded_file($_FILES["attachment"]["tmp_name"], $targetFilePath)) {
            $attachment = $targetFilePath;
        }
    }

   $stmt = $conn->prepare("INSERT INTO messages (sender_type, employee_id, employee_code, employee_name, message, attachment) VALUES ('employee', ?, ?, ?, ?, ?)");
 $stmt->bind_param("issss", $employee_id, $employee_code, $employee_name, $message, $attachment);
    $stmt->execute();
    $stmt->close();
    exit;
}

// تحميل الرسائل الخاصة بهذا الموظف
if (isset($_GET['load'])) {
    $stmt = $conn->prepare("SELECT * FROM messages WHERE employee_id = ? ORDER BY created_at ASC");
    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $isEmployee = $row['sender_type'] === 'employee';
        echo '<div class="message ' . ($isEmployee ? 'employee' : 'hr') . '">';
        if (!empty($row['message'])) echo '<p>' . htmlspecialchars($row['message']) . '</p>';
        if (!empty($row['attachment'])) {
            $file = $row['attachment'];
            $ext = pathinfo($file, PATHINFO_EXTENSION);
            if (in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'gif'])) {
                echo "<img src='$file' style='max-width: 200px;'>";
            } else {
                echo "<a href='$file' target='_blank'>Download File</a>";
            }
        }
        echo '<span>' . $row['created_at'] . '</span>';
        echo '</div>';
    }
    $stmt->close();
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <title>محادثة الموظف</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f0f0f0; margin:0; padding:20px; }
        .chat-container { max-width: 600px; margin: auto; background: #fff; padding: 15px; border-radius: 10px; box-shadow: 0 0 10px #ccc; }
        .message { margin: 10px 0; padding: 10px; border-radius: 10px; max-width: 75%; position: relative; }
        .employee { background: #dcf8c6; margin-left: auto; text-align: right; }
        .hr { background: #eee; margin-right: auto; text-align: left; }
        .message img { max-width: 100%; border-radius: 8px; margin-top: 5px; }
        .message span { display: block; font-size: 10px; color: #666; margin-top: 5px; }
        form { display: flex; flex-direction: column; gap: 10px; margin-top: 10px; }
        textarea { resize: none; padding: 10px; border-radius: 5px; border: 1px solid #ccc; }
        input[type="file"] { border: none; }
        button { padding: 10px; border: none; background: #4caf50; color: white; border-radius: 5px; cursor: pointer; }
        button:hover { background: #45a049; }
    </style>
</head>
<body>
<div class="chat-container">
    <h2>مرحبًا <?php echo htmlspecialchars($employee_name); ?> 👋</h2>
    <div id="chat-box" style="height: 400px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; background: #fafafa; border-radius: 10px;"></div>
    <form id="chat-form" enctype="multipart/form-data">
        <textarea name="message" rows="3" placeholder="اكتب رسالتك هنا..." required></textarea>
        <input type="file" name="attachment" accept="image/*,.pdf">
        <button type="submit">إرسال</button>
    </form>
</div>
<script>
    async function loadMessages() {
        const res = await fetch("employee_chat.php?load=1");
        const data = await res.text();
        const chatBox = document.getElementById("chat-box");
        chatBox.innerHTML = data;
        chatBox.scrollTop = chatBox.scrollHeight;
    }

    document.getElementById("chat-form").addEventListener("submit", async function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        await fetch("employee_chat.php", { method: "POST", body: formData });
        this.reset();
        loadMessages();
    });

    setInterval(loadMessages, 3000);
    window.onload = loadMessages;
</script>
</body>
</html>
