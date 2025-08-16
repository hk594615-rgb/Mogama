<?php
session_start();
require_once 'dbconnect.php'; // تأكد من أن المسار صحيح ويوفر الاتصال بقاعدة البيانات

// التحقق من تسجيل الدخول
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: auth_login.php');
    exit();
}

// جلب دور المستخدم واسمه من الجلسة
$manager_role = $_SESSION['role'] ?? 'موظف';
$user_full_name = htmlspecialchars($_SESSION['full_name'] ?? 'مدير');

// تحديد عمود الموافقة والرد الذي يخص هذا المدير بناءً على الدور
$approval_column = '';
$response_column = '';
$response_date_column = '';

switch ($manager_role) {
    case 'المدير العام':
        $approval_column = 'general_manager_approval';
        $response_column = 'general_manager_response';
        $response_date_column = 'general_manager_response_date';
        break;
    case 'مدير المالي':
        $approval_column = 'finance_manager_approval';
        $response_column = 'finance_manager_response';
        $response_date_column = 'finance_manager_response_date';
        break;
    case 'مدير hr':
        $approval_column = 'hr_manager_approval';
        $response_column = 'hr_manager_response';
        $response_date_column = 'hr_manager_response_date';
        break;
    case 'مدير المشاريع':
        $approval_column = 'project_manager_approval';
        $response_column = 'project_manager_response';
        $response_date_column = 'project_manager_response_date';
        break;
    default:
        $_SESSION['error_message'] = "ليس لديك الصلاحية لتعديل الردود.";
        header('Location: dashboard.php');
        exit();
}

$request_id = $_GET['id'] ?? null;
$request_type = $_GET['type'] ?? null; // 'worker_forms' أو 'cleared_employees'
$employee_name = $_GET['employee_name'] ?? 'الموظف'; // لغرض العرض فقط

$request_data = null;
$message = '';
$message_type = '';

// معالجة طلب POST (عند إرسال النموذج للتعديل)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $request_id = $_POST['request_id'] ?? null;
    $request_type = $_POST['request_type'] ?? null;
    $new_status = $_POST['new_status'] ?? null;
    $new_response_text = trim($_POST['new_response_text'] ?? '');

    if ($request_id && is_numeric($request_id) && $request_type && $new_status !== null && $conn) {
        $table_name = ($request_type === 'worker_forms') ? 'worker_forms' : 'cleared_employees';
        
        // تحديث حالة الموافقة ورد المدير وتاريخ الرد
        $sql_update = "UPDATE `$table_name` SET `$approval_column` = ?, `$response_column` = ?, `$response_date_column` = NOW() WHERE id = ?";
        $stmt_update = $conn->prepare($sql_update);

        if ($stmt_update) {
            $stmt_update->bind_param("ssi", $new_status, $new_response_text, $request_id);
            if ($stmt_update->execute()) {
                $_SESSION['success_message'] = "تم تحديث ردك وحالة الطلب بنجاح.";
                header('Location: current_requests.php');
                exit();
            } else {
                $message = "خطأ في تحديث الطلب: " . $stmt_update->error;
                $message_type = "error";
            }
            $stmt_update->close();
        } else {
            $message = "خطأ في تهيئة استعلام التحديث: " . $conn->error;
            $message_type = "error";
        }
    } else {
        $message = "بيانات غير كافية لتحديث الطلب.";
        $message_type = "error";
    }
}

// جلب بيانات الطلب لعرضها في النموذج (سواء كان GET أو بعد POST فاشل)
if ($request_id && is_numeric($request_id) && $request_type && $conn) {
    if ($request_type === 'worker_forms') {
        $sql_fetch = "
            SELECT
                wf.*,
                u.full_name AS requester_full_name,
                wf.`$approval_column` AS current_manager_approval,
                wf.`$response_column` AS current_manager_response
            FROM `worker_forms` wf
            INNER JOIN `users` u ON wf.user_id = u.id
            WHERE wf.id = ?
        ";
        $stmt_fetch = $conn->prepare($sql_fetch);
        if ($stmt_fetch) {
            $stmt_fetch->bind_param("i", $request_id);
            $stmt_fetch->execute();
            $result_fetch = $stmt_fetch->get_result();
            if ($result_fetch->num_rows > 0) {
                $request_data = $result_fetch->fetch_assoc();
                $employee_name = htmlspecialchars($request_data['requester_full_name'] ?? $employee_name);
            } else {
                $message = "لم يتم العثور على الطلب المحدد في نماذج الموظفين.";
                $message_type = "error";
            }
            $stmt_fetch->close();
        } else {
            $message = "خطأ في تهيئة استعلام جلب بيانات نماذج الموظفين: " . $conn->error;
            $message_type = "error";
        }
    } elseif ($request_type === 'cleared_employees') {
        $sql_fetch = "
            SELECT
                ce.*,
                e.full_name AS requester_full_name,
                ce.`$approval_column` AS current_manager_approval,
                ce.`$response_column` AS current_manager_response
            FROM `cleared_employees` ce
            INNER JOIN `employees` e ON ce.employee_id = e.id
            WHERE ce.id = ?
        ";
        $stmt_fetch = $conn->prepare($sql_fetch);
        if ($stmt_fetch) {
            $stmt_fetch->bind_param("i", $request_id);
            $stmt_fetch->execute();
            $result_fetch = $stmt_fetch->get_result();
            if ($result_fetch->num_rows > 0) {
                $request_data = $result_fetch->fetch_assoc();
                $employee_name = htmlspecialchars($request_data['requester_full_name'] ?? $employee_name);
            } else {
                $message = "لم يتم العثور على الطلب المحدد في تصفية الموظفين.";
                $message_type = "error";
            }
            $stmt_fetch->close();
        } else {
            $message = "خطأ في تهيئة استعلام جلب بيانات تصفية الموظفين: " . $conn->error;
            $message_type = "error";
        }
    } else {
        $message = "نوع الطلب غير صالح.";
        $message_type = "error";
    }
} else {
    $message = "معرف الطلب أو نوعه غير محدد.";
    $message_type = "error";
}

$conn->close();

// دالة لتنسيق حالة الموافقة (لتسهيل العرض في الجدول)
function getApprovalStatusFormatted($status_text) {
    switch ($status_text) {
        case 'Approved':
            return '<span style="color: green; font-weight: bold;">موافق عليه</span>';
        case 'Rejected':
            return '<span style="color: red; font-weight: bold;">مرفوض</span>';
        case 'Pending':
            return '<span style="color: orange; font-weight: bold;">بانتظار المراجعة</span>';
        case 'In Review':
            return '<span style="color: blue; font-weight: bold;">قيد المراجعة</span>';
        default:
            return htmlspecialchars($status_text);
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل رد المدير</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f4f7f6;
            direction: rtl;
            text-align: right;
            color: #333;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        .container {
            max-width: 800px;
            margin: 30px auto;
            background-color: #ffffff;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            flex-grow: 1;
        }
        h2 {
            color: #007bff;
            text-align: center;
            margin-bottom: 30px;
            font-size: 2.2em;
            font-weight: 700;
            position: relative;
            padding-bottom: 10px;
        }
        h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background-color: #007bff;
            border-radius: 2px;
        }
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-size: 1.0em;
            text-align: center;
        }
        .message.error {
            background-color: #ffebe6;
            color: #cc0000;
            border: 1px solid #ff9999;
        }
        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .detail-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px dashed #eee;
            align-items: flex-start;
        }
        .detail-item:last-child {
            border-bottom: none;
        }
        .detail-label {
            font-weight: 600;
            color: #555;
            flex-basis: 35%;
            text-align: right;
            padding-left: 10px;
        }
        .detail-value {
            flex-basis: 65%;
            text-align: right;
            word-wrap: break-word;
        }
        .detail-value.status {
            font-weight: bold;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 1em;
            box-sizing: border-box;
            resize: vertical;
            min-height: 100px;
        }
        .button-group {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 30px;
        }
        .button-group button,
        .button-group a {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.1em;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            color: white;
        }
        .button-group button[type="submit"] {
            background-color: #28a745; /* Save/Update button */
        }
        .button-group button[type="submit"]:hover {
            background-color: #218838;
            transform: translateY(-2px);
        }
        .button-group .back-link {
            background-color: #6c757d;
        }
        .button-group .back-link:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .detail-item {
                flex-direction: column;
                align-items: flex-end;
            }
            .detail-label, .detail-value {
                flex-basis: 100%;
                text-align: right;
                padding-left: 0;
            }
            .detail-label {
                margin-bottom: 5px;
            }
            .button-group {
                flex-direction: column;
            }
            .button-group button,
            .button-group a {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>تعديل رد المدير على طلب <br> (<?php echo $employee_name; ?>)</h2>

        <?php if ($message): ?>
            <div class="message <?php echo htmlspecialchars($message_type); ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php elseif ($request_data): ?>
            <div class="details-section">
                <div class="detail-item">
                    <span class="detail-label">رقم الطلب:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($request_data['id']); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">مقدم الطلب:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($request_data['requester_full_name']); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">نوع الطلب:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($request_data['form_type'] ?? 'غير محدد'); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">تاريخ الطلب:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($request_data['submission_date'] ?? $request_data['clearing_date']); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">التفاصيل/الملاحظات:</span>
                    <span class="detail-value"><?php echo nl2br(htmlspecialchars($request_data['details'] ?? $request_data['clearing_notes'])); ?></span>
                </div>
            </div>

            <hr style="margin: 20px 0; border-color: #f0f0f0;">

            <h3>تعديل ردك:</h3>
            <form action="edit_manager_response.php" method="POST">
                <input type="hidden" name="request_id" value="<?php echo htmlspecialchars($request_data['id']); ?>">
                <input type="hidden" name="request_type" value="<?php echo htmlspecialchars($request_type); ?>">

                <div class="form-group">
                    <label for="new_status">حالة موافقتك:</label>
                    <select id="new_status" name="new_status" required>
                        <option value="Pending" <?php echo ($request_data['current_manager_approval'] === 'Pending') ? 'selected' : ''; ?>>بانتظار المراجعة</option>
                        <option value="Approved" <?php echo ($request_data['current_manager_approval'] === 'Approved') ? 'selected' : ''; ?>>موافق عليه</option>
                        <option value="Rejected" <?php echo ($request_data['current_manager_approval'] === 'Rejected') ? 'selected' : ''; ?>>مرفوض</option>
                    </select>
                </div>

              

                <div class="button-group">
                    <button type="submit"><i class="fas fa-save"></i> حفظ التعديلات</button>
                    <a href="current_requests.php" class="back-link"><i class="fas fa-arrow-left"></i> العودة لطلبات المراجعة</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>