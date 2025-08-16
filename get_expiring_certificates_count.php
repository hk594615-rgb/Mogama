<?php
session_start();
require_once 'dbconnect.php'; // تأكد من أن المسار صحيح

header('Content-Type: application/json'); // يخبر المتصفح بأن الاستجابة JSON

$expiring_soon_count = 0;
$expired_total_count = 0;

// التحقق مما إذا كان الاتصال بقاعدة البيانات ناجحاً
if ($conn) {
    $today = date('Y-m-d');
    $ten_days_from_now = date('Y-m-d', strtotime('+10 days'));

    // 1. جلب عدد الشهادات التي تنتهي خلال الـ 10 أيام القادمة
    $stmt_expiring_soon = $conn->prepare("SELECT COUNT(*) FROM certificates WHERE expiry_date BETWEEN ? AND ?");
    if ($stmt_expiring_soon === false) {
        echo json_encode(['error' => 'خطأ في تهيئة استعلام الشهادات القريبة: ' . $conn->error]);
        exit();
    }
    $stmt_expiring_soon->bind_param("ss", $today, $ten_days_from_now);
    $stmt_expiring_soon->execute();
    $stmt_expiring_soon->bind_result($expiring_soon_count_result);
    $stmt_expiring_soon->fetch();
    $stmt_expiring_soon->close();
    $expiring_soon_count = $expiring_soon_count_result;

    // 2. جلب العدد الإجمالي للشهادات المنتهية بالفعل
    $stmt_expired_total = $conn->prepare("SELECT COUNT(*) FROM certificates WHERE expiry_date < ?");
    if ($stmt_expired_total === false) {
        echo json_encode(['error' => 'خطأ في تهيئة استعلام الشهادات المنتهية: ' . $conn->error]);
        exit();
    }
    $stmt_expired_total->bind_param("s", $today);
    $stmt_expired_total->execute();
    $stmt_expired_total->bind_result($expired_total_count_result);
    $stmt_expired_total->fetch();
    $stmt_expired_total->close();
    $expired_total_count = $expired_total_count_result;

} else {
    // إذا فشل الاتصال بقاعدة البيانات في dbconnect.php
    echo json_encode(['error' => 'خطأ: لم يتم الاتصال بقاعدة البيانات.']);
    exit();
}

// إرجاع كلا العددين كاستجابة JSON
echo json_encode([
    'expiring_soon_count' => $expiring_soon_count,
    'expired_total_count' => $expired_total_count
]);

$conn->close();
// لا يوجد وسم إغلاق ?> 