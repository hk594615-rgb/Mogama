<?php
include 'dbconnect.php'; // تأكد من أن هذا الملف موجود وبه اتصالك بقاعدة البيانات $conn

$employee_id_param = null;
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $employee_id_param = $_GET['id']; // هذا هو الـ employee_id من جدول employees
} else {
    header("Location: cleared_accounts.php?error=لم+يتم+تحديد+معرف+الموظف.");
    exit();
}

// جلب بيانات الموظف المحدد من جدول cleared_employees
$sql = "SELECT 
            id, employee_id, full_name, nationality, phone_number, religion, salary, 
            iqama_number, iqama_expiry_date, passport_number, passport_expiry_date, 
            work_permit_expiry_date, labor_category, current_profession, 
            hire_date, bank_account_number, clearing_date, clearing_reason, final_settlement_amount
        FROM cleared_employees
        WHERE employee_id = ?"; // نستخدم employee_id هنا لأن هذا هو الربط بالموظف الأصلي

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    error_log("خطأ في تحضير استعلام عرض الموظف المصفى المفصل: " . $conn->error);
    die("حدث خطأ في النظام. الرجاء المحاولة لاحقًا.");
}

$stmt->bind_param("i", $employee_id_param);
$stmt->execute();
$result = $stmt->get_result();
$employee = $result->fetch_assoc();

if (!$employee) {
    header("Location: cleared_accounts.php?error=الموظف+المصفى+غير+موجود.");
    exit();
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
         <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <title>استمارة الموظف المصفى: <?php echo htmlspecialchars($employee['full_name']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f7f6;
            color: #333;
            direction: rtl;
            text-align: right;
            line-height: 1.6;
        }
        .container {
            max-width: 900px;
            margin: 30px auto;
            background-color: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
        }
        h1 {
            color: #2c3e50;
            font-size: 2.2em;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e0e0e0;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        h1 .fas {
            color: #e74c3c; /* لون أحمر لأيقونة المصفى */
        }
        h2 {
            color: #34495e;
            font-size: 1.6em;
            margin-top: 30px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px dashed #ccc;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        h2 .fas {
            color: #3498db;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .info-item {
            background-color: #f9f9f9;
            padding: 15px 20px;
            border-radius: 8px;
            border: 1px solid #eee;
            box-shadow: 0 2px 5px rgba(0,0,0,0.02);
        }
        .info-item label {
            display: block;
            font-weight: 600;
            color: #555;
            margin-bottom: 5px;
            font-size: 0.9em;
        }
        .info-item span {
            font-size: 1.1em;
            color: #2c3e50;
            display: block;
            word-wrap: break-word;
        }
        .info-item.clearing-detail {
            background-color: #ffebee; /* لون أحمر فاتح جداً */
            border-color: #ef9a9a; /* حدود حمراء خفيفة */
            color: #c0392b; /* لون نص أحمر داكن */
            box-shadow: 0 2px 8px rgba(231, 76, 60, 0.1);
        }
        .text-area-info {
            background-color: #fcfcfc;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin-top: 10px;
            line-height: 1.8;
            color: #444;
            min-height: 80px;
        }
        /* لا حاجة لـ status-badge إذا لم يعد لديك is_cleared كعمود في cleared_employees */
        /* .status-badge {
            padding: 5px 10px;
            border-radius: 5px;
            font-weight: bold;
            color: white;
            font-size: 0.9em;
            display: inline-block;
        }
        .status-cleared { background-color: #27ae60; }
        .status-not-cleared { background-color: #e67e22; } */

        .back-button {
            margin-top: 30px;
            text-align: center;
        }
        .btn-back {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.05em;
            font-weight: 500;
            transition: background-color 0.3s ease, transform 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            color: white;
            background-color: #6c757d;
        }
        .btn-back:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                margin: 20px;
                padding: 20px;
            }
            .info-grid {
                grid-template-columns: 1fr;
            }
            h1 {
                font-size: 1.8em;
            }
            h2 {
                font-size: 1.4em;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-file-invoice"></i> استمارة بيانات الموظف المصفى</h1>

        <h2><i class="fas fa-user-circle"></i> معلومات الموظف الأساسية</h2>
        <div class="info-grid">
           
            <div class="info-item">
                <label>الاسم الكامل:</label>
                <span><?php echo htmlspecialchars($employee['full_name']); ?></span>
            </div>
            <div class="info-item">
                <label>الجنسية:</label>
                <span><?php echo htmlspecialchars($employee['nationality']); ?></span>
            </div>
            <div class="info-item">
                <label>رقم الهاتف:</label>
                <span><?php echo htmlspecialchars($employee['phone_number']); ?></span>
            </div>
            <div class="info-item">
                <label>الديانة:</label>
                <span><?php echo htmlspecialchars($employee['religion']); ?></span>
            </div>
            <div class="info-item">
                <label>الراتب:</label>
                <span><?php echo htmlspecialchars($employee['salary']); ?></span>
            </div>
            <div class="info-item">
                <label>تاريخ التعيين:</label>
                <span><?php echo htmlspecialchars($employee['hire_date']); ?></span>
            </div>
            <div class="info-item">
                <label>المهنة الحالية:</label>
                <span><?php echo htmlspecialchars($employee['current_profession']); ?></span>
            </div>
       
            <div class="info-item">
                <label>رقم الحساب البنكي:</label>
                <span><?php echo htmlspecialchars($employee['bank_account_number']); ?></span>
            </div>
        </div>

        <h2><i class="fas fa-id-card"></i> وثائق ومعلومات الإقامة</h2>
        <div class="info-grid">
            <div class="info-item">
                <label>رقم الإقامة:</label>
                <span><?php echo htmlspecialchars($employee['iqama_number']); ?></span>
            </div>
            <div class="info-item">
                <label>تاريخ انتهاء الإقامة:</label>
                <span><?php echo htmlspecialchars($employee['iqama_expiry_date']); ?></span>
            </div>
            <div class="info-item">
                <label>رقم الجواز:</label>
                <span><?php echo htmlspecialchars($employee['passport_number']); ?></span>
            </div>
            <div class="info-item">
                <label>تاريخ انتهاء الجواز:</label>
                <span><?php echo htmlspecialchars($employee['passport_expiry_date']); ?></span>
            </div>
            <div class="info-item">
                <label>تاريخ انتهاء تصريح العمل:</label>
                <span><?php echo htmlspecialchars($employee['work_permit_expiry_date']); ?></span>
            </div>
            <div class="info-item">
                <label>فئة العمل:</label>
                <span><?php echo htmlspecialchars($employee['labor_category']); ?></span>
            </div>
        </div>

        <h2><i class="fas fa-user-times"></i> بيانات التصفية</h2>
        <div class="info-grid">
            <div class="info-item clearing-detail">
                <label>تاريخ التصفية:</label>
                <span><?php echo htmlspecialchars($employee['clearing_date'] ?: 'لم يحدد'); ?></span>
            </div>
            <div class="info-item clearing-detail">
                <label>مبلغ التسوية النهائية:</label>
                <span><?php echo htmlspecialchars($employee['final_settlement_amount'] ?: 'لم يحدد'); ?></span>
            </div>
            </div>

        <div class="info-item clearing-detail" style="grid-column: 1 / -1;">
            <label>سبب التصفية:</label>
            <div class="text-area-info"><?php echo nl2br(htmlspecialchars($employee['clearing_reason'] ?: 'لا يوجد سبب محدد')); ?></div>
        </div>
        
        <div class="back-button">
            <a href="cleared_accounts.php" class="btn-back"><i class="fas fa-arrow-right-from-bracket"></i> العودة إلى الموظفين المصفين</a>
       
</div>
    </div>
</body>
</html>