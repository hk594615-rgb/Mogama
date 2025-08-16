<?php
// update_employee_statuses.php
require_once 'dbconnect.php'; // تأكد أن المسار صحيح

// احصل على تاريخ اليوم
$today = date('Y-m-d');

// جلب جميع الموظفين الذين حالتهم 'في إجازة' وانتهت إجازاتهم
// ويجب أن تكون إجازتهم الأخيرة هي التي انتهت
$stmt = $conn->prepare("
    SELECT e.id AS employee_id
    FROM employees e
    JOIN leave_requests lr ON e.id = lr.employee_id
    WHERE e.presence_status = 'في إجازة'
      AND lr.end_date < ?
      AND lr.status = 'approved' -- تأكد من أن الإجازة كانت معتمدة
      -- هذا الشرط لضمان أننا نحدث الحالة فقط إذا لم يكن هناك طلب إجازة آخر نشط
      AND NOT EXISTS (
          SELECT 1 FROM leave_requests lr2
          WHERE lr2.employee_id = e.id
            AND lr2.start_date <= ?
            AND lr2.end_date >= ?
            AND lr2.status = 'approved'
      )
    GROUP BY e.id
");
$stmt->bind_param("sss", $today, $today, $today);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $employee_id = $row['employee_id'];

        // تحديث حالة الموظف إلى 'موجود على رأس العمل'
        $update_stmt = $conn->prepare("UPDATE employees SET presence_status = 'موجود على رأس العمل' WHERE id = ?");
        $update_stmt->bind_param("i", $employee_id);
        $update_stmt->execute();
        $update_stmt->close();
        echo "تم تحديث حالة الموظف ID: $employee_id إلى 'موجود على رأس العمل'.\n";
    }
} else {
    echo "لا توجد إجازات منتهية لتحديثها اليوم.\n";
}

$stmt->close();
$conn->close();
?>