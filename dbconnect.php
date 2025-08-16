<?php
// config/db.php
$db_host = 'localhost';
$db_user = 'root';
$db_pass = ''; // كلمة مرور قاعدة البيانات الخاصة بك
$db_name = 'baseo'; // اسم قاعدة البيانات الجديدة

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>