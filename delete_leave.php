<?php
require_once 'dbconnect.php';

$leave_id = null;
$leave_request = null;
$message = '';
$message_type = '';

// Check if an ID is provided in the URL (for initial display of confirmation page)
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $leave_id = $_GET['id'];

    // Fetch leave request details to display to the user
    // Join with employees table to get employee name
    $stmt = $conn->prepare("SELECT lr.*, e.full_name as employee_name 
                            FROM leave_requests lr
                            JOIN employees e ON lr.employee_id = e.id
                            WHERE lr.id = ?");
    $stmt->bind_param("i", $leave_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $leave_request = $result->fetch_assoc();
        
        // Calculate duration for display
        $start_date = new DateTime($leave_request['start_date']);
        $end_date = new DateTime($leave_request['end_date']);
        $interval = $start_date->diff($end_date);
        $leave_request['duration_days'] = $interval->days + 1; 

    } else {
        $message = "طلب الإجازة غير موجود.";
        $message_type = "error";
    }
    $stmt->close();
} 
// Handle the actual deletion if confirmed
elseif (isset($_POST['confirm_delete']) && isset($_POST['leave_id']) && !empty($_POST['leave_id'])) {
    $leave_id = $_POST['leave_id'];

    $stmt = $conn->prepare("DELETE FROM leave_requests WHERE id = ?");
    $stmt->bind_param("i", $leave_id);

    if ($stmt->execute()) {
        $message = "تم حذف طلب الإجازة بنجاح!";
        $message_type = "success";
        header("Location: leave_archive.php?status=deleted_success");
        exit();
    } else {
        $message = "حدث خطأ أثناء حذف طلب الإجازة: " . $stmt->error;
        $message_type = "error";
        error_log("Error deleting record: " . $stmt->error);
        header("Location: leave_archive.php?status=deleted_error");
        exit();
    }
    $stmt->close();
} else {
    // No ID provided or direct access without confirmation
    $message = "معرف طلب الإجازة غير متوفر أو وصول غير صحيح للصفحة.";
    $message_type = "error";
    header("Location: leave_archive.php?status=no_id_provided");
    exit();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تأكيد حذف طلب الإجازة</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: #007bff;
            --primary-dark: #0056b3;
            --secondary-color: #6c757d;
            --background-light: #f0f2f5;
            --background-dark: #2c2c2c;
            --card-background-light: #ffffff;
            --card-background-dark: #3a3a3a;
            --text-color-light: #333;
            --text-color-dark: #f0f0f0;
            --border-color-light: #e0e0e0;
            --border-color-dark: #555;
            --shadow-light: 0 4px 12px rgba(0, 0, 0, 0.08);
            --shadow-dark: 0 4px 12px rgba(0, 0, 0, 0.3);
            --success-color: #28a745;
            --error-color: #dc3545;
            --warning-color: #ffc107;

            --confirm-button-bg: #dc3545;
            --confirm-button-hover-bg: #c82333;
            --cancel-button-bg: #6c757d;
            --cancel-button-hover-bg: #5a6268;
        }

        body {
            font-family: 'Inter', sans-serif, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: var(--background-light);
            color: var(--text-color-light);
            direction: rtl;
            text-align: right;
            transition: background-color 0.3s, color 0.3s;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .container {
            max-width: 600px;
            margin: 20px auto;
            padding: 30px;
            background-color: var(--card-background-light);
            border-radius: 15px;
            box-shadow: var(--shadow-light);
            text-align: center;
            transition: background-color 0.3s, box-shadow 0.3s;
        }

        h1 {
            color: var(--error-color);
            margin-bottom: 25px;
            font-size: 2.2em;
            font-weight: 700;
        }

        p {
            font-size: 1.1em;
            color: var(--text-color-light);
            line-height: 1.6;
            margin-bottom: 15px;
        }

        strong {
            color: var(--primary-dark);
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 1.1em;
            font-weight: 500;
        }
        .alert.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .alert.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert.info {
            background-color: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        .leave-details {
            background-color: #f8f9fa;
            border: 1px solid var(--border-color-light);
            border-radius: 10px;
            padding: 20px;
            margin-top: 25px;
            margin-bottom: 30px;
            text-align: right;
        }
        .leave-details p {
            margin: 8px 0;
            font-size: 1em;
        }

        .countdown-timer {
            font-size: 1.8em;
            font-weight: 700;
            color: var(--warning-color);
            margin-top: 20px;
            margin-bottom: 30px;
        }

        .button-group {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 30px;
        }

        .btn {
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            font-size: 1.1em;
        }

        .btn.confirm {
            background-color: var(--confirm-button-bg);
            color: white;
        }
        .btn.confirm:hover {
            background-color: var(--confirm-button-hover-bg);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .btn.cancel {
            background-color: var(--cancel-button-bg);
            color: white;
        }
        .btn.cancel:hover {
            background-color: var(--cancel-button-hover-bg);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        /* Dark Mode Styles */
        body.dark-mode {
            background-color: var(--background-dark);
            color: var(--text-color-dark);
        }
        body.dark-mode .container {
            background-color: var(--card-background-dark);
            box-shadow: var(--shadow-dark);
        }
        body.dark-mode h1 {
            color: var(--error-color); 
        }
        body.dark-mode p {
            color: var(--text-color-dark);
        }
        body.dark-mode strong {
            color: var(--primary-color); 
        }
        body.dark-mode .alert.error {
            background-color: #58151c;
            color: #f8d7da;
            border-color: #dc3545;
        }
        body.dark-mode .alert.success {
            background-color: #194f28;
            color: #d4edda;
            border-color: #28a745;
        }
        body.dark-mode .alert.info {
            background-color: #1a4d56;
            color: #d1ecf1;
            border-color: #0c5460;
        }
        body.dark-mode .leave-details {
            background-color: #4a4a4a;
            border-color: var(--border-color-dark);
            color: #eee;
        }
        body.dark-mode .leave-details p {
            color: #eee;
        }
        body.dark-mode .countdown-timer {
            color: var(--warning-color);
        }
        body.dark-mode .btn.confirm {
            background-color: #bb2d3b;
        }
        body.dark-mode .btn.confirm:hover {
            background-color: #a71e2b;
        }
        body.dark-mode .btn.cancel {
            background-color: #5a6268;
        }
        body.dark-mode .btn.cancel:hover {
            background-color: #495057;
        }

    </style>
</head>
<body>
    <div class="container">
        <?php if ($message): ?>
            <div class="alert <?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if ($leave_request): ?>
            <h1><i class="fas fa-exclamation-triangle"></i> تأكيد حذف طلب الإجازة</h1>
            <p>أنت على وشك حذف طلب الإجازة التالي. هذا الإجراء لا يمكن التراجع عنه.</p>
            <p>سيتم حذف الطلب تلقائيًا خلال <span id="countdown" class="countdown-timer">10</span> ثوانٍ.</p>

            <div class="leave-details">
                <p><strong>الرقم التعريفي للطلب:</strong> <?php echo htmlspecialchars($leave_request['id']); ?></p>
                <p><strong>اسم الموظف:</strong> <?php echo htmlspecialchars($leave_request['employee_name']); ?></p>
                <p><strong>نوع الإجازة:</strong> <?php echo htmlspecialchars($leave_request['leave_type']); ?></p>
                <p><strong>تاريخ البدء:</strong> <?php echo htmlspecialchars($leave_request['start_date']); ?></p>
                <p><strong>تاريخ الانتهاء:</strong> <?php echo htmlspecialchars($leave_request['end_date']); ?></p>
                <p><strong>مدة الإجازة:</strong> <?php echo htmlspecialchars($leave_request['duration_days']); ?> أيام</p>
                <?php if (!empty($leave_request['reason'])): ?>
                    <p><strong>السبب:</strong> <?php echo nl2br(htmlspecialchars($leave_request['reason'])); ?></p>
                <?php endif; ?>
            </div>

            <div class="button-group">
                <form id="deleteForm" action="delete_leave.php" method="POST" style="display:inline;">
                    <input type="hidden" name="leave_id" value="<?php echo htmlspecialchars($leave_request['id']); ?>">
                    <button type="submit" name="confirm_delete" class="btn confirm" id="confirmButton">
                        <i class="fas fa-check-circle"></i> تأكيد الحذف الآن
                    </button>
                </form>
                <a href="leave_archive.php" class="btn cancel"><i class="fas fa-times-circle"></i> إلغاء</a>
            </div>

        <?php else: ?>
            <p class="alert info">جاري إعادة توجيهك إلى صفحة الأرشيف...</p>
            <script>
                // Redirect if no request found or already processed
                setTimeout(function() {
                    window.location.href = 'leave_archive.php';
                }, 3000); // Redirect after 3 seconds if there's no request to confirm
            </script>
        <?php endif; ?>
    </div>

    <?php if ($leave_request): // Only run script if a request is being confirmed ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const countdownElement = document.getElementById('countdown');
            const deleteForm = document.getElementById('deleteForm');
            const confirmButton = document.getElementById('confirmButton');
            let timeLeft = 10; // Start with 10 seconds

            function updateCountdown() {
                countdownElement.textContent = timeLeft;
                if (timeLeft <= 0) {
                    clearInterval(timerInterval);
                    // Disable the confirm button to prevent double submission
                    confirmButton.disabled = true; 
                    confirmButton.textContent = 'جاري الحذف التلقائي...';
                    deleteForm.submit(); // Submit the form automatically
                }
                timeLeft--;
            }

            const timerInterval = setInterval(updateCountdown, 1000); // Update every second

            // Stop countdown if user manually clicks confirm
            confirmButton.addEventListener('click', function() {
                clearInterval(timerInterval);
                // No need to change text here as form will be submitted
            });

            // Prevent form resubmission on back button or refresh
            if (window.history.replaceState) {
                window.history.replaceState(null, null, window.location.href);
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>