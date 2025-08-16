<?php
// ملف dbconnect.php يجب أن يكون موجودًا في نفس المجلد أو مسار صحيح
require_once 'dbconnect.php'; 

// التحقق من أن الطلب تم إرساله بطريقة POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // استلام وتصفية البيانات من النموذج
    $employee_id = filter_input(INPUT_POST, 'employee_id', FILTER_VALIDATE_INT);
    $leave_type = htmlspecialchars($_POST['leave_type']);
    $start_date = htmlspecialchars($_POST['start_date']);
    $end_date = htmlspecialchars($_POST['end_date']);
    
    // القيم المنطقية للحقول المعتمدة على الـ checkbox
    $approval_gm = isset($_POST['approval_gm']) ? 1 : 0;
    $approval_hr = isset($_POST['approval_hr']) ? 1 : 0;
    $approval_finance = isset($_POST['approval_finance']) ? 1 : 0;
    $approval_project = isset($_POST['approval_project']) ? 1 : 0;
    
    $errors = []; // مصفوفة لتخزين رسائل الأخطاء

    // التحقق من صحة البيانات الأساسية
    if (!$employee_id) {
        $errors[] = "اسم الموظف مطلوب.";
    }
    if (empty($leave_type)) {
        $errors[] = "نوع الإجازة مطلوب.";
    }
    if (empty($start_date)) {
        $errors[] = "تاريخ البدء مطلوب.";
    }
    if (empty($end_date)) {
        $errors[] = "تاريخ الانتهاء مطلوب.";
    }

    // التحقق من أن تاريخ الانتهاء ليس قبل تاريخ البدء
    if (!empty($start_date) && !empty($end_date)) {
        if (strtotime($end_date) < strtotime($start_date)) {
            $errors[] = "تاريخ الانتهاء لا يمكن أن يكون قبل تاريخ البدء.";
        }
    }

    // ----------------------------------------------------
    // المنطق الجديد: التحقق من تداخل الإجازات
    // ----------------------------------------------------
    if (empty($errors)) { // لا داعي للتحقق من التداخل إذا كانت هناك أخطاء أساسية
        try {
            // استعلام للبحث عن أي إجازات قائمة (معتمدة أو معلقة) لهذا الموظف
            // تتداخل مع تواريخ الإجازة الجديدة المطلوبة.
            // نتحقق من الحالات 'approved' و 'pending' كلاهما.
            $check_overlap_stmt = $conn->prepare("
                SELECT id 
                FROM leave_requests 
                WHERE employee_id = ? 
                AND (status = 'approved' OR status = 'pending')
                AND (
                    (? BETWEEN start_date AND end_date) OR -- تاريخ بدء الإجازة الجديدة يقع ضمن إجازة قائمة
                    (? BETWEEN start_date AND end_date) OR -- تاريخ انتهاء الإجازة الجديدة يقع ضمن إجازة قائمة
                    (start_date BETWEEN ? AND ?) OR       -- إجازة قائمة تقع بالكامل ضمن الإجازة الجديدة
                    (end_date BETWEEN ? AND ?)            -- إجازة قائمة تقع بالكامل ضمن الإجازة الجديدة
                )
            ");

            if ($check_overlap_stmt === false) {
                throw new Exception("خطأ في تهيئة استعلام التحقق من تداخل الإجازات: " . $conn->error);
            }

            $check_overlap_stmt->bind_param("issssss", 
                $employee_id, 
                $start_date, $end_date, // للمقارنة مع تداخل التواريخ الجديدة
                $start_date, $end_date, // للمقارنة مع تداخل الإجازة القائمة بالكامل
                $start_date, $end_date  // للمقارنة مع تداخل الإجازة القائمة بالكامل
            );
            
            $check_overlap_stmt->execute();
            $overlap_result = $check_overlap_stmt->get_result();

            if ($overlap_result->num_rows > 0) {
                $errors[] = "هذا الموظف لديه بالفعل طلب إجازة (معتمد أو معلق) يتداخل مع التواريخ المطلوبة.";
            }

            $check_overlap_stmt->close();

        } catch (Exception $e) {
            // في حالة حدوث خطأ في استعلام التداخل، يمكن التعامل معه هنا
            $errors[] = "حدث خطأ داخلي أثناء التحقق من تداخل الإجازات. الرجاء المحاولة مرة أخرى لاحقاً.";
            // يمكنك تسجيل الخطأ: error_log($e->getMessage());
        }
    }
    // ----------------------------------------------------
    // نهاية المنطق الجديد
    // ----------------------------------------------------

    // تحديد الحالة الأولية لطلب الإجازة
    $request_status = 'pending';
    if ($approval_gm == 1 && $approval_hr == 1 && $approval_finance == 1 && $approval_project == 1) {
        $request_status = 'approved';
    }

    // إذا لم تكن هناك أخطاء (بما في ذلك أخطاء التداخل)، قم بإدراج البيانات في قاعدة البيانات
    if (empty($errors)) {
        // Prepare SQL statement for insertion
        $stmt = $conn->prepare("INSERT INTO leave_requests (
            employee_id, leave_type, start_date, end_date, 
            request_date, approval_gm, approval_hr, 
            approval_finance, approval_project, status
        ) VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?)");

        if ($stmt === false) {
            die("خطأ في تهيئة الاستعلام: " . $conn->error);
        }

        // Bind parameters
        $stmt->bind_param("isssiiiis", 
            $employee_id, 
            $leave_type, 
            $start_date, 
            $end_date, 
            $approval_gm, 
            $approval_hr, 
            $approval_finance, 
            $approval_project,
            $request_status
        );

        // Execute the statement
        if ($stmt->execute()) {
            // تم حفظ طلب الإجازة بنجاح

            // ----------------------------------------------------
            // المنطق: تحديث حالة الموظف في جدول employees
            // ----------------------------------------------------
            if ($request_status === 'approved') {
                $update_employee_stmt = $conn->prepare("UPDATE employees SET presence_status = 'في إجازة', last_vacation_date = ? WHERE id = ?");
                $update_employee_stmt->bind_param("si", $end_date, $employee_id);
                
                if ($update_employee_stmt->execute()) {
                    $message_type = 'success';
                    $message_text = "تم إرسال طلب الإجازة وتحديث حالة الموظف بنجاح!";
                    $details_text = "الموظف الآن في إجازة حتى تاريخ " . date('Y-m-d', strtotime($end_date));
                } else {
                    $message_type = 'warning';
                    $message_text = "تم إرسال طلب الإجازة، ولكن فشل تحديث حالة الموظف.";
                    $details_text = "الخطأ في تحديث حالة الموظف: " . $update_employee_stmt->error;
                }
                $update_employee_stmt->close();
            } else {
                $message_type = 'success';
                $message_text = "تم إرسال طلب الإجازة بنجاح!";
                $details_text = "طلبك قيد المراجعة.";
            }

        } else {
            $message_type = 'error';
            $message_text = "حدث خطأ عند إرسال طلب الإجازة.";
            $details_text = "الخطأ: " . $stmt->error;
        }

        // إغلاق الاستعلام
        $stmt->close();

    } else {
        // إذا كانت هناك أخطاء في التحقق من صحة البيانات أو تداخل الإجازات
        $message_type = 'error';
        $message_text = "الرجاء تصحيح الأخطاء التالية:";
        $details_text = "<ul>";
        foreach ($errors as $error) {
            $details_text .= "<li>" . $error . "</li>";
        }
        $details_text .= "</ul>";
    }

    // إغلاق الاتصال بقاعدة البيانات
    $conn->close();

    // عرض صفحة النتيجة (نجاح أو خطأ)
    ?>
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo ($message_type == 'success') ? 'نجاح!' : 'خطأ!'; ?></title>
        <style>
            body {
                font-family: 'Inter', sans-serif, 'Segoe UI', Tahoma, Geneva, Verdana;
                background-color: #f0f2f5;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                margin: 0;
                direction: rtl;
                text-align: right;
            }
            .container {
                background-color: #ffffff;
                padding: 40px;
                border-radius: 12px;
                box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
                width: 500px;
                max-width: 90%;
                text-align: center;
            }
            h2 {
                font-size: 2em;
                color: <?php echo ($message_type == 'success') ? '#28a745' : (($message_type == 'warning') ? '#ffc107' : '#dc3545'); ?>;
                margin-bottom: 25px;
                font-weight: 700;
            }
            p {
                color: #555;
                margin-bottom: 30px;
                font-size: 1.1em;
                line-height: 1.6;
            }
            ul {
                list-style-type: none;
                padding: 0;
                color: #dc3545;
                text-align: right;
                margin-bottom: 30px;
                font-size: 1em;
            }
            ul li {
                margin-bottom: 10px;
                padding-right: 20px;
                position: relative;
            }
            ul li::before {
                content: "\2022";
                color: #dc3545;
                font-weight: bold;
                display: inline-block;
                width: 1em;
                margin-right: 5px;
                position: absolute;
                right: 0;
            }
            .back-link {
                display: inline-block;
                background-color: #007bff;
                color: white;
                padding: 12px 25px;
                border-radius: 8px;
                text-decoration: none;
                font-weight: 600;
                transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            }
            .back-link:hover {
                background-color: #0056b3;
                transform: translateY(-2px);
                box-shadow: 0 4px 10px rgba(0, 123, 255, 0.2);
            }
            /* Dark Mode Styles for the result page */
            body.dark-mode {
                background-color: #2c2c2c;
                color: #f0f0f0;
            }
            body.dark-mode .container {
                background-color: #3a3a3a;
                box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
            }
            body.dark-mode h2 {
                color: <?php echo ($message_type == 'success') ? '#4CAF50' : (($message_type == 'warning') ? '#FFD700' : '#FF6347'); ?>;
            }
            body.dark-mode p {
                color: #ccc;
            }
            body.dark-mode ul {
                color: #FF6347;
            }
            body.dark-mode ul li::before {
                color: #FF6347;
            }
            body.dark-mode .back-link {
                background-color: #1f6cc9;
            }
            body.dark-mode .back-link:hover {
                background-color: #1a5ca6;
                box-shadow: 0 4px 10px rgba(31, 108, 201, 0.2);
            }
        </style>
        <script>
            // Dark mode logic for the result page
            document.addEventListener('DOMContentLoaded', function() {
                const isDarkMode = localStorage.getItem('darkMode') === 'true';
                if (isDarkMode) {
                    document.body.classList.add('dark-mode');
                }
            });
        </script>
    </head>
    <body>
        <div class="container">
            <h2><?php echo $message_text; ?></h2>
            <p><?php echo $details_text; ?></p>
            <a href="create_leave_request.php" class="back-link">العودة إلى نموذج طلب الإجازة</a>
        </div>
    </body>
    </html>
    <?php

} else {
    // إذا تم الوصول إلى هذه الصفحة مباشرة (وليس عن طريق إرسال النموذج)، أعد التوجيه
    header("Location: create_leave_request.php");
    exit();
}
?>