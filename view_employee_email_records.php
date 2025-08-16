<?php
// dbconnect.php يجب أن يكون في نفس المجلد
include 'dbconnect.php';

session_start();

// التحقق مما إذا كان المستخدم مسجلاً الدخول
// تم تغيير التحقق إلى 'user_code' ليطابق auth_login.php الجديد
if (!isset($_SESSION['employee_access_code'])) {
    header('Location: auth_login.php');
    exit();
}

// جلب الدور من الجلسة
$user_role = $_SESSION['role'] ?? 'غير محدد';

// التحقق من صلاحية الوصول: فقط للمدير أو مدير HR
// يمكنك تعديل الأدوار المسموح لها بالوصول هنا
if ($user_role !== 'المدير العام' && $user_role !== 'مدير hr') { // تأكد من مطابقة الأدوار
    $_SESSION['error_message'] = "ليس لديك الصلاحية للوصول إلى هذه الصفحة.";
    header('Location: dashboard.php'); // أو صفحة أخرى مناسبة
    exit();
}

// ----------------------------------------------------
// جزء معالجة طلب الحذف (GET Request مع id)
// ----------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $record_id_to_delete = $_GET['id'];

    // بدء المعاملة لضمان سلامة البيانات
    $conn->begin_transaction();

    try {
        // 1. جلب employee_id والكود الوظيفي (generated_code) من passcodes قبل الحذف
        // لأننا سنحتاجهما لتحديث وحذف من الجداول الأخرى
        $stmt_get_passcode_info = $conn->prepare("SELECT employee_id, generated_code FROM passcodes WHERE id = ?");
        if ($stmt_get_passcode_info === false) {
            throw new Exception("خطأ في تحضير استعلام جلب معلومات الكود: " . $conn->error);
        }
        $stmt_get_passcode_info->bind_param("i", $record_id_to_delete);
        $stmt_get_passcode_info->execute();
        $stmt_get_passcode_info->bind_result($employee_id_for_delete, $generated_code_for_delete);
        $stmt_get_passcode_info->fetch();
        $stmt_get_passcode_info->close();

        if (empty($employee_id_for_delete) || empty($generated_code_for_delete)) {
            throw new Exception("السجل غير موجود أو معلوماته غير متوفرة لحذفه.");
        }

        // 2. حذف السجل من جدول passcodes
        $stmt_delete_passcode = $conn->prepare("DELETE FROM passcodes WHERE id = ?");
        if ($stmt_delete_passcode === false) {
            throw new Exception("خطأ في تحضير استعلام حذف الكود من passcodes: " . $conn->error);
        }
        $stmt_delete_passcode->bind_param("i", $record_id_to_delete);
        if (!$stmt_delete_passcode->execute()) {
            throw new Exception("خطأ في حذف الكود من passcodes: " . $stmt_delete_passcode->error);
        }
        $stmt_delete_passcode->close();

        // 3. تحديث جدول employees (مسح الكود وكلمة المرور المشفرة) باستخدام employee_id
        $stmt_update_employee = $conn->prepare("UPDATE employees SET employee_access_code = NULL, employee_password_hash = NULL WHERE id = ?");
        if ($stmt_update_employee === false) {
            throw new Exception("خطأ في تحضير استعلام تحديث الموظف في employees: " . $conn->error);
        }
        $stmt_update_employee->bind_param("i", $employee_id_for_delete);
        if (!$stmt_update_employee->execute()) {
            throw new Exception("خطأ في تحديث بيانات الموظف في employees: " . $stmt_update_employee->error);
        }
        $stmt_update_employee->close();

        // 4. حذف المستخدم من جدول users باستخدام الكود الوظيفي الذي تم جلبه
        // هذا يتوافق مع أن جدول users هو جدول تسجيل الدخول الفعلي
        $stmt_delete_user_from_users = $conn->prepare("DELETE FROM users WHERE employee_access_code = ?");
        if ($stmt_delete_user_from_users === false) {
            throw new Exception("خطأ في تحضير استعلام حذف المستخدم من users: " . $conn->error);
        }
        $stmt_delete_user_from_users->bind_param("s", $generated_code_for_delete);
        if (!$stmt_delete_user_from_users->execute()) {
            throw new Exception("خطأ في حذف المستخدم من users: " . $stmt_delete_user_from_users->error);
        }
        $stmt_delete_user_from_users->close();
        
        $conn->commit();
        $_SESSION['success_message'] = "تم حذف سجل بيانات دخول الموظف بنجاح من جميع الجداول المرتبطة.";

    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error_message'] = "فشل الحذف: " . $e->getMessage();
    }
    header('Location: view_employee_email_records.php'); // إعادة التوجيه لتحديث القائمة
    exit();
}

$passcode_records = [];
$error_message = '';

// جلب البيانات من جدول passcodes
$stmt_get_passcodes = $conn->prepare("SELECT id, employee_id, employee_name, generated_code, generated_password, created_at FROM passcodes ORDER BY created_at DESC");

if ($stmt_get_passcodes === false) {
    $error_message = "خطأ في تحضير استعلام جلب السجلات: " . $conn->error;
} else {
    $stmt_get_passcodes->execute();
    $result = $stmt_get_passcodes->get_result();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $passcode_records[] = $row;
        }
    } else {
        $error_message = "خطأ في جلب البيانات: " . $stmt_get_passcodes->error;
    }
    $stmt_get_passcodes->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سجلات أكواد وكلمات مرور الموظفين</title>
       <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script> <!-- تضمين مكتبة XLSX -->
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f0f2f5;
            direction: rtl;
            text-align: right;
            color: #333;
        }
        .container {
            background-color: #ffffff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            max-width: 90%;
            margin: 30px auto;
        }
        h2 {
            color: #2c3e50;
            margin-bottom: 25px;
            font-size: 2.2em;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        h2 .fas {
            color: #007bff;
        }
        .message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.95em;
            text-align: right;
        }
        .error-message {
            background-color: #ffebe6;
            color: #cc0000;
            border: 1px solid #ff9999;
        }
        .success-message {
            background-color: #e6ffed;
            color: #28a745;
            border: 1px solid #73e699;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #e0e0e0;
            padding: 12px 15px;
            text-align: right;
        }
        th {
            background-color: #007bff;
            color: white;
            font-weight: 600;
            font-size: 1.05em;
        }
        tr:nth-child(even) {
            background-color: #f8f8f8;
        }
        tr:hover {
            background-color: #f0f0f0;
        }
        .no-records {
            text-align: center;
            padding: 30px;
            font-size: 1.1em;
            color: #777;
        }
        .back-button {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: background-color 0.3s ease;
        }
        .back-button:hover {
            background-color: #5a6268;
        }
        .delete-btn {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            text-decoration: none; /* لزر الحذف الذي هو رابط */
            display: inline-block;
        }
        .delete-btn:hover {
            background-color: #c82333;
        }
        /* Style for the export button */
        .export-btn {
            background-color: #28a745; /* Green color for export */
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1em;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            margin-right: 15px; /* Add some margin to the right */
        }
        .export-btn:hover {
            background-color: #218838;
            transform: translateY(-2px);
        }
        .header-buttons {
            display: flex;
            justify-content: flex-end; /* Align buttons to the right */
            align-items: center;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-buttons">
            <button class="export-btn" onclick="exportTableToExcel('passcodesTable', 'سجلات_الموظفين')">
                <i class="fas fa-file-excel"></i> تصدير إلى Excel
            </button>
        </div>
        <h2><i class="fas fa-list-alt"></i> سجلات أكواد وكلمات مرور الموظفين</h2>

        <?php
        if (!empty($error_message)) {
            echo '<div class="message error-message">' . htmlspecialchars($error_message) . '</div>';
        }
        if (isset($_SESSION['success_message'])) {
            echo '<div class="message success-message">' . $_SESSION['success_message'] . '</div>';
            unset($_SESSION['success_message']);
        }
        if (isset($_SESSION['error_message'])) {
            echo '<div class="message error-message">' . $_SESSION['error_message'] . '</div>';
            unset($_SESSION['error_message']);
        }
        ?>

        <?php if (empty($passcode_records)): ?>
            <div class="no-records">لا توجد سجلات أكواد وكلمات مرور للموظفين حتى الآن.</div>
        <?php else: ?>
            <table id="passcodesTable">
                <thead>
                    <tr>
                        <th>رقم تسلسلي</th>
                        <th>اسم الموظف</th>
                        <th>الكود الوظيفي</th>
                        <th>كلمة المرور</th>
                        <th>تاريخ الإنشاء</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $serial_number = 1; // تهيئة العداد التسلسلي
                    foreach ($passcode_records as $record): ?>
                        <tr>
                            <td><?php echo $serial_number++; ?></td> <!-- عرض العداد وزيادته -->
                            <td><?php echo htmlspecialchars($record['employee_name']); ?></td>
                            <td><?php echo htmlspecialchars($record['generated_code']); ?></td>
                            <td><?php echo htmlspecialchars($record['generated_password']); ?></td>
                            <td><?php echo htmlspecialchars($record['created_at']); ?></td>
                            <td>
                                <a href="view_employee_email_records.php?action=delete&id=<?php echo htmlspecialchars($record['id']); ?>"
                                   class="delete-btn"
                                   onclick="return confirm('هل أنت متأكد من حذف بيانات دخول هذا الموظف؟ سيتم حذفها نهائياً من passcodes و users، وسيتم تصفيرها في employees.')">
                                    <i class="fas fa-trash-alt"></i> حذف
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <a href="dashboard.php" class="back-button">العودة إلى لوحة التحكم</a>
    </div>

    <script>
        function exportTableToExcel(tableID, filename = '') {
            var downloadLink;
            var dataType = 'application/vnd.ms-excel';
            var tableSelect = document.getElementById(tableID);
            
            // Clone the table to manipulate it without affecting the displayed table
            var clonedTable = tableSelect.cloneNode(true); 

            // Remove the "إجراءات" column from the cloned table
            var headers = clonedTable.querySelector('thead tr');
            var actionHeaderIndex = -1;
            for (var i = 0; i < headers.children.length; i++) {
                if (headers.children[i].textContent.trim() === 'إجراءات') {
                    actionHeaderIndex = i;
                    break;
                }
            }
            if (actionHeaderIndex > -1) {
                headers.children[actionHeaderIndex].remove(); // Remove the header cell
                var rows = clonedTable.querySelectorAll('tbody tr');
                rows.forEach(function(row) {
                    if (row.children[actionHeaderIndex]) {
                        row.children[actionHeaderIndex].remove(); // Remove the cell from each row
                    }
                });
            }

            // Convert the cloned table to a worksheet
            const ws = XLSX.utils.table_to_sheet(clonedTable);

            // Set RTL property for the worksheet
            ws['!sheetRTL'] = true;

            // Apply styling to headers and cells
            const range = XLSX.utils.decode_range(ws['!ref']);
            for (let R = range.s.r; R <= range.e.r; ++R) {
                for (let C = range.s.c; C <= range.e.c; ++C) {
                    const cell_address = {c:C, r:R};
                    const cell_ref = XLSX.utils.encode_cell(cell_address);
                    if (!ws[cell_ref]) ws[cell_ref] = { v: '' }; // Ensure cell exists

                    if (R === 0) { // Header row
                        ws[cell_ref].s = {
                            font: { name: "Cairo", sz: 12, bold: true, color: { rgb: "FFFFFF" } },
                            alignment: { horizontal: "center", vertical: "center", wrapText: true },
                            fill: { fgColor: { rgb: "007bff" } }, // Blue background for headers
                            border: {
                                top: { style: "thin", color: { rgb: "A0A0A0" } },
                                bottom: { style: "thin", color: { rgb: "A0A0A0" } },
                                left: { style: "thin", color: { rgb: "A0A0A0" } },
                                right: { style: "thin", color: { rgb: "A0A0A0" } }
                            }
                        };
                    } else { // Data rows
                        ws[cell_ref].s = {
                            font: { name: "Cairo", sz: 11, color: { rgb: "333333" } },
                            alignment: { horizontal: "center", vertical: "center", wrapText: false },
                            border: {
                                top: { style: "thin", color: { rgb: "D0D0D0" } },
                                bottom: { style: "thin", color: { rgb: "D0D0D0" } },
                                left: { style: "thin", color: { rgb: "D0D0D0" } },
                                right: { style: "thin", color: { rgb: "D0D0D0" } }
                            }
                        };
                        // Alternating row colors for better readability
                        if (R % 2 === 1) { // Odd rows (0-indexed, so 1st, 3rd, etc. data rows)
                            ws[cell_ref].s.fill = { fgColor: { rgb: "F8F8F8" } }; // Light gray
                        } else { // Even rows
                            ws[cell_ref].s.fill = { fgColor: { rgb: "FFFFFF" } }; // White
                        }
                    }
                }
            }

            // Adjust column widths
            const cols = [];
            const headerCells = clonedTable.querySelector('thead tr').children;
            for (let C = 0; C < headerCells.length; ++C) {
                let maxLength = 0;
                const headerText = headerCells[C] ? headerCells[C].innerText : '';
                maxLength = Math.max(maxLength, headerText.length);

                for (let R = range.s.r + 1; R <= range.e.r; ++R) {
                    const cellAddress = XLSX.utils.encode_cell({ r: R, c: C });
                    const cell = ws[cellAddress];
                    if (cell && cell.v) {
                        const cellText = String(cell.v);
                        maxLength = Math.max(maxLength, cellText.length);
                    }
                }
                // Set a reasonable min/max width
                const width = Math.max(15, Math.min(60, maxLength + 5)); 
                cols.push({ wch: width });
            }
            ws['!cols'] = cols;

            // Create a new workbook and append the worksheet
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, "سجلات الموظفين");

            // Generate filename with timestamp
            const date = new Date();
            const dateStr = date.getFullYear() + "-" +
                            String(date.getMonth() + 1).padStart(2, '0') + "-" +
                            String(date.getDate()).padStart(2, '0') + "_" +
                            String(date.getHours()).padStart(2, '0') + "-" +
                            String(date.getMinutes()).padStart(2, '0');
            filename = filename ? filename + '_' + dateStr + '.xlsx' : 'excel_data_' + dateStr + '.xlsx';

            // Initiate download
            XLSX.writeFile(wb, filename);
        }
    </script>
</body>
</html>
