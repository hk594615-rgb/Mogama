<?php
// تضمين ملف autoload.php الخاص بـ Composer لتحميل مكتبة Dompdf
// تأكد أن المسار صحيح (عادةً يكون في جذر مشروعك داخل مجلد vendor)
require_once 'vendor/autoload.php';
require_once 'dbconnect.php'; // تضمين ملف الاتصال بقاعدة البيانات

use Dompdf\Dompdf;
use Dompdf\Options;

// التحقق مما إذا كان الطلب قد جاء بمعرف الإجازة
if (!isset($_GET['id']) || empty($_GET['id'])) {
    // إعادة توجيه إلى صفحة الأرشيف مع رسالة خطأ إذا لم يتم توفير ID
    header("Location: leave_archive.php?status=pdf_error_no_id");
    exit();
}

$leave_id = $_GET['id'];
$leave_request = null;

// جلب تفاصيل طلب الإجازة مع اسم الموظف
$stmt = $conn->prepare("SELECT lr.*, e.full_name as employee_name
                         FROM leave_requests lr
                         JOIN employees e ON lr.employee_id = e.id
                         WHERE lr.id = ?");
$stmt->bind_param("i", $leave_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $leave_request = $result->fetch_assoc();

    // حساب مدة الإجازة
    $start_date = new DateTime($leave_request['start_date']);
    $end_date = new DateTime($leave_request['end_date']);
    // +1 لتضمين يوم البدء ويوم الانتهاء في حساب المدة
    $interval = $start_date->diff($end_date);
    $leave_request['duration_days'] = $interval->days + 1;

    // التحقق من أن الطلب مقبول بالكامل قبل إنشاء PDF
    $is_fully_approved = ($leave_request['approval_gm'] == 1 &&
                          $leave_request['approval_hr'] == 1 &&
                          $leave_request['approval_finance'] == 1 &&
                          $leave_request['approval_project'] == 1);

    if (!$is_fully_approved) {
        // إذا لم يكن الطلب مقبولاً بالكامل، لا تسمح بإنشاء PDF
        header("Location: leave_archive.php?status=pdf_not_approved");
        exit();
    }

} else {
    // الطلب غير موجود
    header("Location: leave_archive.php?status=pdf_not_found");
    exit();
}

// إغلاق الاتصال بقاعدة البيانات
$conn->close();

// ----------------------------------------------------
// بناء محتوى HTML الذي سيتم تحويله إلى PDF
// ----------------------------------------------------

$html = '
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تقرير إجازة الموظف</title>
    <style>
        body {
            font-family: sans-serif; /* استخدام خط بدون زوائد (أو الخط الافتراضي) */
            direction: rtl;
            text-align: right;
            font-size: 12pt;
            margin: 40px;
            color: #333;
        }
        .container {
            width: 100%;
            margin: 0 auto;
            border: 1px solid #eee;
            padding: 20px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h1 {
            text-align: center;
            color: #007bff;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
            margin-bottom: 30px;
            font-size: 24pt;
        }
        .section-title {
            color: #0056b3;
            font-size: 16pt;
            margin-top: 25px;
            margin-bottom: 15px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 5px;
        }
        .info-item {
            margin-bottom: 10px;
            line-height: 1.6;
        }
        .info-item strong {
            color: #555;
            display: inline-block;
            width: 150px; /* لتنسيق أفضل */
        }
        .approvals-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 20px;
        }
        .approval-item {
            background-color: #f9f9f9;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 12px;
            display: flex;
            align-items: center;
            font-size: 11pt;
            flex: 1 1 calc(50% - 15px); /* لجعل كل عنصر يأخذ نصف العرض مع مراعاة الـ gap */
            box-sizing: border-box; /* لتضمين الحشوة والحدود في العرض */
        }
        /* إزالة أيقونات Font Awesome لأنها تتطلب تضمين الخطوط */
        /* .approval-icon و .approved-icon تم إزالتهما */

        .reason-box {
            background-color: #f0f8ff;
            border: 1px solid #b0d8ff;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
            font-style: italic;
            color: #444;
        }
        .footer {
            text-align: center;
            margin-top: 50px;
            font-size: 10pt;
            color: #777;
        }
        /* تم حذف جميع قواعد @font-face */
    </style>
</head>
<body>
    <div class="container">
        <h1>تقرير إجازة الموظف</h1>

        <div class="section-title">بيانات الموظف وطلب الإجازة</div>
        <div class="info-item"><strong>اسم الموظف:</strong> ' . htmlspecialchars($leave_request['employee_name']) . '</div>
        <div class="info-item"><strong>نوع الإجازة:</strong> ' . htmlspecialchars($leave_request['leave_type']) . '</div>
        <div class="info-item"><strong>تاريخ البدء:</strong> ' . htmlspecialchars($leave_request['start_date']) . '</div>
        <div class="info-item"><strong>تاريخ الانتهاء:</strong> ' . htmlspecialchars($leave_request['end_date']) . '</div>
        <div class="info-item"><strong>مدة الإجازة:</strong> ' . htmlspecialchars($leave_request['duration_days']) . ' أيام</div>
        <div class="info-item"><strong>تاريخ الطلب:</strong> ' . htmlspecialchars($leave_request['request_date']) . '</div>
        <div class="info-item"><strong>حالة الطلب:</strong> طلب مقبول</div>'; // دائماً "طلب مقبول" لأننا ننشئ PDF فقط للحالات المقبولة

        if (!empty($leave_request['reason'])) {
            $html .= '<div class="section-title">السبب</div>';
            $html .= '<div class="reason-box">' . nl2br(htmlspecialchars($leave_request['reason'])) . '</div>';
        }

$html .= '
        <div class="section-title">الموافقات</div>
        <div class="approvals-grid">
            <div class="approval-item">
                موافقة المدير العام
            </div>
            <div class="approval-item">
                موافقة الموارد البشرية
            </div>
            <div class="approval-item">
                موافقة المالية
            </div>
            <div class="approval-item">
                موافقة مدير المشروع
            </div>
        </div>

        <div class="footer">
            تم إنشاء هذا التقرير بتاريخ ' . date('Y-m-d H:i:s') . '
        </div>
    </div>
</body>
</html>';

// ----------------------------------------------------
// إعداد Dompdf وإنشاء PDF
// ----------------------------------------------------
$options = new Options();
// إزالة تعيين الخط الافتراضي DejaVu Sans للتبسيط
// $options->set('defaultFont', 'DejaVu Sans');
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);
$options->set('enable_css_filter', true);
// إزالة تضمين الخطوط الفرعية لتقليل الاعتماد على الخطوط الخارجية
$options->set('isFontSubsettingEnabled', false); // تم التغيير إلى false

$dompdf = new Dompdf($options);

$dompdf->loadHtml($html);

// (اختياري) إعداد حجم الورقة واتجاهها
// A4 هو الحجم الشائع، portrait هو الاتجاه العمودي
$dompdf->setPaper('A4', 'portrait');

// إنشاء PDF
$dompdf->render();

// إخراج PDF إلى المتصفح أو تنزيله
// المعلمة الأولى هي اسم الملف
// المعلمة الثانية هي مصفوفة خيارات، 'Attachment' => false تعني العرض في المتصفح
// 'Attachment' => true تعني تنزيل الملف مباشرة
$dompdf->stream("Leave_Request_ID_" . $leave_request['id'] . ".pdf", ["Attachment" => false]);
exit();

?>