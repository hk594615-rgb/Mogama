<?php
// EMOP/auth_logout.php
session_start();
$_SESSION = array(); // تفريغ جميع بيانات الجلسة
session_destroy(); // تدمير الجلسة

// إعادة التوجيه إلى صفحة تسجيل الدخول (login.php)
// تم تصحيح مسار التوجيه من auth_login.php إلى login.php
header("Location: login.php");
exit();
?>
