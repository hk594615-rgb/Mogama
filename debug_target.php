<?php
// debug_target.php
session_start();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>صفحة الهدف</title>
</head>
<body>
    <h1>وصلت إلى صفحة الهدف!</h1>
    <?php
    if (isset($_SESSION['debug_message'])) {
        echo '<p>' . htmlspecialchars($_SESSION['debug_message']) . '</p>';
        unset($_SESSION['debug_message']);
    } else {
        echo '<p>لا توجد رسالة تصحيح من الجلسة.</p>';
    }
    ?>
    <p>هذا يعني أن التوجيه يعمل بشكل صحيح.</p>
</body>
</html>