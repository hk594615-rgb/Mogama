<?php
session_start();
include 'dbconnect.php';

// تسجيل دخول HR مؤقت
if (!isset($_SESSION['hr_logged_in'])) {
    $_SESSION['hr_logged_in'] = true;
}

$selected_employee_id = isset($_GET['employee_id']) ? intval($_GET['employee_id']) : 0;

// ارسال رسالة HR
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_id = intval($_POST['employee_id']);
    $message = $_POST['message'];
    $attachment = '';

    if (!empty($_FILES['attachment']['name'])) {
        $targetDir = "uploads/";
        $fileName = basename($_FILES["attachment"]["name"]);
        $targetFilePath = $targetDir . time() . "_" . $fileName;
        if (move_uploaded_file($_FILES["attachment"]["tmp_name"], $targetFilePath)) {
            $attachment = $targetFilePath;
        }
    }

  $stmt = $conn->prepare("INSERT INTO messages (sender_type, employee_id, employee_code, employee_name, message, attachment) VALUES ('hr مدير', ?, ?, ?, ?, ?)");

    $stmt->bind_param("iss", $employee_id, $message, $attachment);
    $stmt->execute();
    $stmt->close();
    exit;
}

// تحميل الرسائل بين HR والموظف المحدد فقط
if (isset($_GET['load']) && $selected_employee_id > 0) {
    $stmt = $conn->prepare("SELECT m.*, e.full_name FROM messages m JOIN employees e ON m.employee_id = e.id WHERE m.employee_id = ? ORDER BY m.created_at ASC");
    $stmt->bind_param("i", $selected_employee_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $class = ($row['sender_type'] === 'employee') ? 'employee' : 'hr';
        echo '<div class="message ' . $class . '">';
        echo '<strong>' . htmlspecialchars($row['full_name']) . '</strong><br>';
        if (!empty($row['message'])) echo '<p>' . htmlspecialchars($row['message']) . '</p>';
        if (!empty($row['attachment'])) {
            $file = $row['attachment'];
            $ext = pathinfo($file, PATHINFO_EXTENSION);
            if (in_array(strtolower($ext), ['jpg','jpeg','png','gif'])) {
                echo "<img src='$file' style='max-width:200px; margin-top:5px;'>";
            } else {
                echo "<a href='$file' target='_blank'>تحميل المرفق</a>";
            }
        }
        echo '<span>' . $row['created_at'] . '</span>';
        echo '</div>';
    }
    exit;
}

// جلب قائمة الموظفين
$employees_result = $conn->query("SELECT id, full_name FROM employees ORDER BY full_name");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8" />
<title>شات إدارة شؤون الموظفين</title>
<style>
body { font-family: Arial; background: #eef2f3; margin: 0; padding: 0; }
.chat-container { max-width: 900px; margin: 30px auto; background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 0 10px #ccc; display: flex; gap: 20px; }
.sidebar { width: 250px; border: 1px solid #ddd; border-radius: 5px; background: #f9f9f9; overflow-y: auto; max-height: 500px; }
.sidebar ul { list-style: none; padding: 0; margin: 0; }
.sidebar li { padding: 10px; border-bottom: 1px solid #ddd; cursor: pointer; }
.sidebar li.active, .sidebar li:hover { background: #007BFF; color: white; }
.chat-main { flex-grow: 1; display: flex; flex-direction: column; }
.message { padding: 10px; margin: 10px 0; border-radius: 10px; max-width: 80%; }
.employee { background: #D1F2EB; margin-right: auto; text-align: left; }
.hr { background: #FDEDEC; margin-left: auto; text-align: right; }
.message img { max-width: 100%; border-radius: 8px; margin-top: 5px; }
.message span { font-size: 10px; color: #666; margin-top: 5px; display: block; }
.message strong { font-size: 13px; color: #333; margin-bottom: 5px; display: block; }
form { margin-top: auto; display: flex; flex-direction: column; gap: 10px; }
textarea, input[type="file"] { padding: 10px; border-radius: 5px; border: 1px solid #ccc; resize: none; }
button { background: #007BFF; color: white; border: none; padding: 10px; border-radius: 5px; cursor: pointer; }
button:hover { background: #0056b3; }
</style>
</head>
<body>
<div class="chat-container">
    <div class="sidebar">
        <ul id="employee-list">
            <?php while ($emp = $employees_result->fetch_assoc()) : ?>
                <li data-id="<?= $emp['id'] ?>" class="<?= ($emp['id'] == $selected_employee_id) ? 'active' : '' ?>">
                    <?= htmlspecialchars($emp['full_name']) ?>
                </li>
            <?php endwhile; ?>
        </ul>
    </div>
    <div class="chat-main">
        <h2>محادثة مع الموظف: <span id="employee-name"><?= $selected_employee_id ? htmlspecialchars(getEmployeeName($conn, $selected_employee_id)) : 'اختر موظف' ?></span></h2>
        <div id="chat-box" style="flex-grow:1; overflow-y:auto; border:1px solid #ddd; padding:10px; border-radius:5px; height:400px;"></div>
        <form id="chat-form" enctype="multipart/form-data" style="display:none;">
            <textarea name="message" rows="3" placeholder="اكتب ردك..." required></textarea>
            <input type="file" name="attachment" accept="image/*,.pdf" />
            <button type="submit">إرسال</button>
            <input type="hidden" name="employee_id" id="employee_id" value="">
        </form>
    </div>
</div>
<script>
const employeeList = document.getElementById('employee-list');
const chatBox = document.getElementById('chat-box');
const chatForm = document.getElementById('chat-form');
const employeeNameSpan = document.getElementById('employee-name');
const employeeIdInput = document.getElementById('employee_id');

let selectedEmployeeId = <?= $selected_employee_id ?>;

function loadMessages() {
    if (!selectedEmployeeId) return;
    fetch(`hr_chat.php?load=1&employee_id=${selectedEmployeeId}`)
    .then(res => res.text())
    .then(data => {
        chatBox.innerHTML = data;
        chatBox.scrollTop = chatBox.scrollHeight;
    });
}

employeeList.addEventListener('click', e => {
    if (e.target.tagName === 'LI') {
        selectedEmployeeId = e.target.getAttribute('data-id');
        employeeIdInput.value = selectedEmployeeId;
        employeeNameSpan.textContent = e.target.textContent;

        chatForm.style.display = 'flex';

        for (const li of employeeList.querySelectorAll('li')) {
            li.classList.remove('active');
        }
        e.target.classList.add('active');

        loadMessages();
    }
});

chatForm.addEventListener('submit', e => {
    e.preventDefault();
    const formData = new FormData(chatForm);
    fetch('hr_chat.php', { method: 'POST', body: formData })
    .then(() => {
        chatForm.reset();
        loadMessages();
    }).catch(console.error);
});

setInterval(loadMessages, 3000);

if (selectedEmployeeId) {
    employeeIdInput.value = selectedEmployeeId;
    chatForm.style.display = 'flex';
    loadMessages();
} else {
    chatForm.style.display = 'none';
}
</script>
</body>
</html>
