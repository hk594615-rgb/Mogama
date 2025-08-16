<?php
// ملف الاتصال بقاعدة البيانات
include 'dbconnect.php'; // تأكد من وجود هذا الملف وإعداداته صحيحة

$employee_id = null;
$employee_name = "الموظف المحدد"; // اسم افتراضي
$message = '';
$is_delete_confirmed = false; // لتتبع ما إذا كان الحذف مؤكداً عبر POST

// التحقق من ID الموظف
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $employee_id = (int)$_GET['id'];

    // جلب اسم الموظف للعرض في رسالة التأكيد
    $stmt_name = $conn->prepare("SELECT full_name FROM employees WHERE id = ?");
    $stmt_name->bind_param("i", $employee_id);
    $stmt_name->execute();
    $result_name = $stmt_name->get_result();
    if ($result_name->num_rows > 0) {
        $row_name = $result_name->fetch_assoc();
        $employee_name = htmlspecialchars($row_name['full_name']);
    } else {
        $message = "<div class='alert error-alert'>الموظف غير موجود أو تم حذفه مسبقاً.</div>";
        $employee_id = null; // تعطيل عملية الحذف
    }
    $stmt_name->close();

} elseif (isset($_POST['confirm_delete']) && is_numeric($_POST['confirm_delete'])) {
    // هذا الجزء يُنفّذ عند تأكيد الحذف عبر النموذج (POST)
    $employee_id = (int)$_POST['confirm_delete'];
    $is_delete_confirmed = true;

    // جلب الاسم مرة أخرى للعرض في رسالة التأكيد بعد الحذف
    $stmt_name = $conn->prepare("SELECT full_name FROM employees WHERE id = ?");
    $stmt_name->bind_param("i", $employee_id);
    $stmt_name->execute();
    $result_name = $stmt_name->get_result();
    if ($result_name->num_rows > 0) {
        $row_name = $result_name->fetch_assoc();
        $employee_name = htmlspecialchars($row_name['full_name']);
    }
    $stmt_name->close();

    // تنفيذ عملية الحذف
    $stmt_delete = $conn->prepare("DELETE FROM employees WHERE id = ?");
    $stmt_delete->bind_param("i", $employee_id);

    if ($stmt_delete->execute()) {
        if ($stmt_delete->affected_rows > 0) {
            $message = "<div class='alert success-alert'><i class='fas fa-check-circle'></i> تم حذف الموظف <strong>" . $employee_name . "</strong> بنجاح!</div>";
        } else {
            $message = "<div class='alert warning-alert'><i class='fas fa-exclamation-triangle'></i> الموظف <strong>" . $employee_name . "</strong> غير موجود أو تم حذفه مسبقاً.</div>";
        }
        // إعادة توجيه بعد فترة قصيرة
        header("refresh:3; url=employees_db.php");
    } else {
        $message = "<div class='alert error-alert'><i class='fas fa-times-circle'></i> خطأ في حذف الموظف <strong>" . $employee_name . "</strong>: " . $stmt_delete->error . "</div>";
    }
    $stmt_delete->close();
} else {
    // إذا لم يتم تمرير ID صحيح في GET أو POST
    $message = "<div class='alert error-alert'>لم يتم تحديد موظف للحذف.</div>";
    // إعادة توجيه مباشرة لقائمة الموظفين
    header("refresh:3; url=employees_db.php");
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تأكيد حذف موظف</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* General Body Styles */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f4f7f6;
            color: #333;
            direction: rtl;
            text-align: right;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh; /* Make sure the container is centered vertically */
        }

        .container {
            max-width: 600px;
            background-color: #ffffff;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            text-align: center;
        }

        .confirmation-header {
            margin-bottom: 30px;
        }

        .confirmation-header i {
            font-size: 4em;
            color: #e74c3c; /* Red for delete icon */
            margin-bottom: 20px;
        }

        .confirmation-header h1 {
            color: #2c3e50;
            font-size: 2.2em;
            margin-bottom: 10px;
        }

        .confirmation-message {
            font-size: 1.2em;
            color: #555;
            margin-bottom: 25px;
            line-height: 1.6;
        }

        .confirmation-message strong {
            color: #e74c3c; /* Highlight employee name in red */
        }

        .countdown {
            font-size: 1.8em;
            font-weight: bold;
            color: #3498db; /* Blue for countdown */
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .countdown i {
            font-size: 1.2em;
            color: #2c3e50;
        }

        .buttons-group {
            display: flex;
            justify-content: center;
            gap: 20px;
        }

        /* Button Styles (Adapted from previous styles) */
        .btn {
            padding: 14px 30px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.1em;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.2);
        }

        .btn-confirm {
            background-color: #e74c3c; /* Red for Confirm Delete */
            color: white;
        }

        .btn-confirm:hover {
            background-color: #c0392b;
        }

        .btn-cancel {
            background-color: #95a5a6; /* Gray for Cancel/Go Back */
            color: white;
        }

        .btn-cancel:hover {
            background-color: #7f8c8d;
        }

        /* Alert Messages (from previous styles) */
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-weight: bold;
            text-align: center;
        }

        .success-alert {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .error-alert {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .warning-alert {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }

        @media (max-width: 600px) {
            .container {
                padding: 30px 20px;
                margin: 10px;
                border-radius: 10px;
            }
            .confirmation-header h1 {
                font-size: 1.8em;
            }
            .confirmation-message {
                font-size: 1em;
            }
            .countdown {
                font-size: 1.5em;
            }
            .buttons-group {
                flex-direction: column;
                gap: 15px;
            }
            .btn {
                width: 100%; /* Full width buttons on small screens */
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if ($message): // عرض الرسائل إذا كانت موجودة ?>
            <?php echo $message; ?>
        <?php elseif ($employee_id !== null && !$is_delete_confirmed): // عرض نموذج التأكيد فقط إذا كان هناك ID ولم يتم التأكيد بعد ?>
            <div class="confirmation-header">
                <i class="fas fa-exclamation-triangle"></i>
                <h1>تأكيد عملية الحذف</h1>
            </div>
            <p class="confirmation-message">
                أنت على وشك حذف الموظف <strong><?php echo $employee_name; ?></strong> بشكل دائم.
                <br>
                هل أنت متأكد من هذا الإجراء؟
            </p>
            <div class="countdown">
                <i class="fas fa-hourglass-half"></i>
                تبقى <span id="countdown_timer">15</span> ثانية للتراجع.
            </div>
            <div class="buttons-group">
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" style="display:inline;">
                    <input type="hidden" name="confirm_delete" value="<?php echo $employee_id; ?>">
                    <button type="submit" class="btn btn-confirm"><i class="fas fa-check-circle"></i> تأكيد الحذف</button>
                </form>
                <button type="button" class="btn btn-cancel" onclick="window.location.href='employees_db.php'"><i class="fas fa-times-circle"></i> تراجع / إلغاء</button>
            </div>

            <script>
                let countdown = 15;
                const countdownTimerElement = document.getElementById('countdown_timer');
                let timerId;

                function startCountdown() {
                    timerId = setInterval(() => {
                        countdown--;
                        countdownTimerElement.textContent = countdown;
                        if (countdown <= 0) {
                            clearInterval(timerId);
                            // Submit the form automatically if countdown reaches 0
                            document.querySelector('form').submit();
                        }
                    }, 1000); // Update every 1 second
                }

                // Start countdown when the page loads
                document.addEventListener('DOMContentLoaded', startCountdown);

                // Stop countdown if user clicks cancel/back button
                document.querySelector('.btn-cancel').addEventListener('click', function() {
                    clearInterval(timerId);
                });
            </script>
        <?php endif; ?>
    </div>
</body>
</html>