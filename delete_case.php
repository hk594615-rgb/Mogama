<?php
include 'dbconnect.php';

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $id = $conn->real_escape_string($_GET['id']);

    $sql = "DELETE FROM cases WHERE id = $id";

    if ($conn->query($sql) === TRUE) {
        // يمكنك إضافة رسالة نجاح في cases.php عند إعادة التوجيه
        header("Location: cases.php?status=deleted");
        exit();
    } else {
        header("Location: cases.php?status=error&message=" . urlencode($conn->error));
        exit();
    }
} else {
    header("Location: cases.php?status=error&message=" . urlencode("لم يتم تحديد القضية المراد حذفها."));
    exit();
}
?>