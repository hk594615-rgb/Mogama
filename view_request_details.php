<?php
session_start();
require_once 'dbconnect.php'; // تأكد من أن المسار صحيح ويوفر الاتصال بقاعدة البيانات

// التحقق من تسجيل الدخول
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: auth_login.php');
    exit();
}

// جلب دور المستخدم للتحقق من الصلاحيات
$user_role = $_SESSION['role'] ?? 'موظف';

// مثال: فقط المدراء يمكنهم الوصول لهذه الصفحة
if (!in_array($user_role, ['المدير العام', 'مدير المالي', 'مدير hr', 'مدير المشاريع'])) {
    $_SESSION['error_message'] = "ليس لديك الصلاحية لعرض تفاصيل الطلبات.";
    header('Location: dashboard.php');
    exit();
}

$request_id = $_GET['id'] ?? null;
$request_type = $_GET['type'] ?? null; // 'worker_forms' أو 'cleared_employees'
$request_data = null;
$message = '';
$message_type = '';

if ($request_id && is_numeric($request_id) && $request_type && $conn) {
    if ($request_type === 'worker_forms') {
        $sql = "
            SELECT
                wf.*,
                u.full_name AS requester_full_name
            FROM `worker_forms` wf
            INNER JOIN `users` u ON wf.user_id = u.id
            WHERE wf.id = ?
        ";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("i", $request_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $request_data = $result->fetch_assoc();
            } else {
                $message = "لم يتم العثور على طلب النموذج المحدد.";
                $message_type = "error";
            }
            $stmt->close();
        } else {
            $message = "خطأ في تهيئة الاستعلام لنموذج الموظف: " . $conn->error;
            $message_type = "error";
        }
    } elseif ($request_type === 'cleared_employees') {
        $sql = "
            SELECT
                ce.*,
                e.full_name AS requester_full_name
            FROM `cleared_employees` ce
            INNER JOIN `employees` e ON ce.employee_id = e.id
            WHERE ce.id = ?
        ";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("i", $request_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $request_data = $result->fetch_assoc();
            } else {
                $message = "لم يتم العثور على طلب تصفية الموظف المحدد.";
                $message_type = "error";
            }
            $stmt->close();
        } else {
            $message = "خطأ في تهيئة الاستعلام لتصفية الموظف: " . $conn->error;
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
         <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <title>تفاصيل الطلب</title>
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
            max-width: 900px;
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
            flex-basis: 35%; /* Adjust as needed */
            text-align: right;
            padding-left: 10px;
        }
        .detail-value {
            flex-basis: 65%; /* Adjust as needed */
            text-align: right;
            word-wrap: break-word; /* For long text */
        }
        .detail-value.status {
            font-weight: bold;
        }
        .back-button-container {
            text-align: center;
            margin-top: 30px;
        }
        .back-button {
            display: inline-block;
            background-color: #6c757d;
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .back-button:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
        }

        /* Specific styles for statuses */
        .status-approved { color: green; }
        .status-rejected { color: red; }
        .status-pending { color: orange; }
        .status-in-review { color: blue; }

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
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>تفاصيل الطلب</h2>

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

                <?php if ($request_type === 'cleared_employees' && isset($request_data['clearing_reason'])): ?>
                <div class="detail-item">
                    <span class="detail-label">سبب التصفية:</span>
                    <span class="detail-value"><?php echo nl2br(htmlspecialchars($request_data['clearing_reason'])); ?></span>
                </div>
                <?php endif; ?>

                <hr style="margin: 20px 0; border-color: #f0f0f0;">

                <h3>حالة الموافقات:</h3>
                <div class="detail-item">
                    <span class="detail-label">موافقة المدير العام:</span>
                    <span class="detail-value status"><?php echo getApprovalStatusFormatted($request_data['general_manager_approval']); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">موافقة المدير المالي:</span>
                    <span class="detail-value status"><?php echo getApprovalStatusFormatted($request_data['finance_manager_approval']); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">موافقة الموارد البشرية:</span>
                    <span class="detail-value status"><?php echo getApprovalStatusFormatted($request_data['hr_manager_approval']); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">موافقة مدير المشاريع:</span>
                    <span class="detail-value status"><?php echo getApprovalStatusFormatted($request_data['project_manager_approval']); ?></span>
                </div>

                <?php if (isset($request_data['admin_response']) && !empty($request_data['admin_response'])): ?>
                <div class="detail-item">
                    <span class="detail-label">رد الإدارة:</span>
                    <span class="detail-value"><?php echo nl2br(htmlspecialchars($request_data['admin_response'])); ?></span>
                </div>
                <?php endif; ?>

            </div>
        <?php endif; ?>

        <div class="back-button-container">
            <a href="current_requests.php" class="back-button">
                <i class="fas fa-arrow-right-from-bracket"></i> العودة لطلبات المراجعة
            </a>
        </div>
    </div>
</body>
</html>