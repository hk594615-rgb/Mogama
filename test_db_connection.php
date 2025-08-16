<?php
$servername = "localhost";
$username = "root";     // تأكد أن هذا هو اسم المستخدم الصحيح
$password = "";         // تأكد أن هذا هو كلمة المرور الصحيحة (اتركها فارغة إذا لم تكن هناك كلمة مرور)
$dbname = "cars";       // اسم قاعدة البيانات التي تحاول الاتصال بها

// إنشاء الاتصال
$conn = new mysqli($servername, $username, $password, $dbname);

// التحقق من الاتصال
if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

echo "تم الاتصال بقاعدة البيانات '$dbname' بنجاح!";

// إغلاق الاتصال
$conn->close();
?>