<?php
include 'dbconnect.php';

$message = "";
$case_data = []; // لتخزين بيانات القضية الحالية

// استرجاع بيانات القضية إذا تم إرسال ID في الرابط (GET)
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $id = intval($_GET['id']); // استخدام intval لضمان أن ID رقم صحيح
    
    // استخدام Prepared Statement لجلب البيانات بشكل آمن
    $stmt = $conn->prepare("SELECT * FROM cases WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $case_data = $result->fetch_assoc();
        } else {
            $message = "<div class='message error'>القضية غير موجودة.</div>";
        }
        $stmt->close();
    } else {
        $message = "<div class='message error'>خطأ في تهيئة استعلام جلب البيانات: " . htmlspecialchars($conn->error) . "</div>";
    }
} else if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // معالجة تحديث البيانات عند إرسال النموذج (POST)
    // التحقق من وجود جميع حقول POST المطلوبة لتجنب Undefined array key
    if (isset($_POST['id'], $_POST['plaintiff_name'], $_POST['defendant_name'], $_POST['case_number'], $_POST['case_type'], $_POST['session_date'], $_POST['session_time'])) {
        $id = intval($_POST['id']);
        $plaintiff_name = trim($_POST['plaintiff_name']);
        $defendant_name = trim($_POST['defendant_name']);
        $case_number = trim($_POST['case_number']);
        $case_type = trim($_POST['case_type']);
        $session_date = $_POST['session_date'];
        $session_time = $_POST['session_time'];
        $judgment_status = trim($_POST['judgment_status'] ?? ''); // جلب قيمة الحكم الصادر

        // التحقق مما إذا كان رقم القضية موجوداً بالفعل لقضية أخرى
        // استخدام Prepared Statement للتحقق من التكرار بشكل آمن
        $check_stmt = $conn->prepare("SELECT id FROM cases WHERE case_number = ? AND id != ?");
        if ($check_stmt) {
            $check_stmt->bind_param("si", $case_number, $id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();

            if ($check_result->num_rows > 0) {
                $message = "<div class='message error'>خطأ: رقم القضية هذا موجود بالفعل لقضية أخرى.</div>";
                // إعادة تحميل بيانات القضية الأصلية لملء النموذج إذا كان هناك خطأ
                $sql_repopulate = "SELECT * FROM cases WHERE id = ?";
                $repopulate_stmt = $conn->prepare($sql_repopulate);
                if ($repopulate_stmt) {
                    $repopulate_stmt->bind_param("i", $id);
                    $repopulate_stmt->execute();
                    $result_repopulate = $repopulate_stmt->get_result();
                    if ($result_repopulate->num_rows > 0) {
                        $case_data = $result_repopulate->fetch_assoc();
                    }
                    $repopulate_stmt->close();
                } else {
                    $message .= "<div class='message error'>خطأ في تهيئة استعلام إعادة ملء البيانات: " . htmlspecialchars($conn->error) . "</div>";
                }
            } else {
                // تحديث البيانات في قاعدة البيانات
                // استخدام Prepared Statement للتحديث بشكل آمن
                $update_stmt = $conn->prepare("UPDATE cases SET
                                                    plaintiff_name = ?,
                                                    defendant_name = ?,
                                                    case_number = ?,
                                                    case_type = ?,
                                                    session_date = ?,
                                                    session_time = ?,
                                                    judgment_status = ?
                                                WHERE id = ?");

                if ($update_stmt) {
                    $update_stmt->bind_param("sssssssi", // ssssssi لـ judgment_status و id
                        $plaintiff_name,
                        $defendant_name,
                        $case_number,
                        $case_type,
                        $session_date,
                        $session_time,
                        $judgment_status, // إضافة judgment_status
                        $id
                    );

                    if ($update_stmt->execute()) {
                        $message = "<div class='message success'>تم تحديث بيانات القضية بنجاح!</div>";
                        // تحديث البيانات في case_data لعرضها بعد التحديث
                        $case_data['id'] = $id; // تأكيد الـ ID
                        $case_data['plaintiff_name'] = $plaintiff_name;
                        $case_data['defendant_name'] = $defendant_name;
                        $case_data['case_number'] = $case_number;
                        $case_data['case_type'] = $case_type;
                        $case_data['session_date'] = $session_date;
                        $case_data['session_time'] = $session_time;
                        $case_data['judgment_status'] = $judgment_status; // تحديث judgment_status
                    } else {
                        $message = "<div class='message error'>خطأ في التحديث: " . htmlspecialchars($update_stmt->error) . "</div>";
                    }
                    $update_stmt->close();
                } else {
                    $message = "<div class='message error'>خطأ في تهيئة استعلام التحديث: " . htmlspecialchars($conn->error) . "</div>";
                }
            }
            $check_stmt->close();
        } else {
            $message = "<div class='message error'>خطأ في تهيئة استعلام التحقق من التكرار: " . htmlspecialchars($conn->error) . "</div>";
        }
    } else {
        $message = "<div class='message error'>خطأ: بيانات النموذج غير مكتملة. الرجاء التأكد من ملء جميع الحقول.</div>";
        // إذا كانت بيانات POST غير مكتملة، حاول جلب بيانات القضية الأصلية بناءً على الـ ID الموجود (إن وجد)
        if (isset($_POST['id']) && !empty($_POST['id'])) {
            $id = intval($_POST['id']);
            $stmt = $conn->prepare("SELECT * FROM cases WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    $case_data = $result->fetch_assoc();
                }
                $stmt->close();
            }
        }
    }
} else {
    $message = "<div class='message error'>لم يتم تحديد ID القضية المراد تعديلها.</div>";
}

// حساب الأيام المتبقية لعرضها في حقل الحكم الصادر
$days_remaining_status = "قيد النظر"; // القيمة الافتراضية
if (!empty($case_data['session_date'])) {
    $current_date = new DateTime();
    $current_date->setTime(0, 0, 0);

    $session_date_obj = new DateTime($case_data['session_date']);
    $session_date_obj->setTime(0, 0, 0);

    $interval = $current_date->diff($session_date_obj);
    $days_remaining_val = (int)$interval->format('%r%a');

    if ($days_remaining_val < 0) {
        $days_remaining_status = "انتهت";
    }
}

// إغلاق الاتصال بقاعدة البيانات
$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>تعديل بيانات القضية</title>
         <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" />
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f4f7f6;
            color: #333;
            direction: rtl;
            text-align: right;
        }
        .container {
            max-width: 700px;
            margin: 30px auto;
            background-color: #ffffff;
            padding: 30px 40px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
        }
        h1 {
            color: #2c3e50;
            text-align: center;
            margin-bottom: 30px;
            font-size: 2.2em;
            font-weight: 600;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
            font-size: 1em;
        }
        .form-group input[type="text"],
        .form-group input[type="date"],
        .form-group input[type="time"],
        .form-group select {
            width: calc(100% - 20px); /* Adjusting for padding */
            padding: 12px 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
            box-sizing: border-box; /* Ensures padding is included in width */
        }
        .form-group input:focus,
        .form-group select:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
            outline: none;
        }
        .buttons-container {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            gap: 15px;
            flex-wrap: wrap; /* Allow buttons to wrap on smaller screens */
        }
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.05em;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
        }
        .btn-submit {
            background-color: #3498db;
            color: white;
            flex-grow: 1; /* Allow button to grow and fill space */
            justify-content: center; /* Center content in button */
        }
        .btn-submit:hover {
            background-color: #2980b9;
        }
        .btn-back {
            background-color: #95a5a6;
            color: white;
            flex-grow: 1; /* Allow button to grow and fill space */
            justify-content: center; /* Center content in button */
        }
        .btn-back:hover {
            background-color: #7f8c8d;
        }
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-size: 1.05em;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Responsive adjustments */
        @media (max-width: 600px) {
            .container {
                margin: 20px;
                padding: 20px;
            }
            .form-group input[type="text"],
            .form-group input[type="date"],
            .form-group input[type="time"],
            .form-group select {
                width: 100%; /* Full width on small screens */
            }
            .buttons-container {
                flex-direction: column; /* Stack buttons vertically */
                align-items: center; /* Center stacked buttons */
            }
            .btn {
                width: 100%; /* Full width buttons */
                max-width: 300px; /* Max width for stacked buttons */
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>تعديل بيانات القضية</h1>
        <?php echo $message; ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
            <input type="hidden" name="id" value="<?php echo htmlspecialchars($case_data['id'] ?? ''); ?>" />
            <div class="form-group">
                <label for="plaintiff_name"><i class="fas fa-user"></i> اسم المدعي:</label>
                <input type="text" id="plaintiff_name" name="plaintiff_name" value="<?php echo htmlspecialchars($case_data['plaintiff_name'] ?? ''); ?>" required />
            </div>
            <div class="form-group">
                <label for="defendant_name"><i class="fas fa-user-tie"></i> اسم المدعي عليه:</label>
                <input type="text" id="defendant_name" name="defendant_name" value="<?php echo htmlspecialchars($case_data['defendant_name'] ?? ''); ?>" required />
            </div>
            <div class="form-group">
                <label for="case_number"><i class="fas fa-hashtag"></i> رقم القضية:</label>
                <input type="text" id="case_number" name="case_number" value="<?php echo htmlspecialchars($case_data['case_number'] ?? ''); ?>" required />
            </div>
            <div class="form-group">
                <label for="case_type"><i class="fas fa-tags"></i> تصنيف القضية:</label>
                <select id="case_type" name="case_type">
                    <?php
                    $case_types = [
                      "مالية", "بيع وتوريد", "أحوال شخصية", "تجاري", "جنائي", "عمالي", "عقاري", "مروري", "آخر"
                    ];
                    foreach ($case_types as $type) {
                        $selected = (($case_data['case_type'] ?? '') == $type) ? 'selected' : '';
                        echo "<option value=\"$type\" $selected>$type</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="form-group">
                <label for="session_date"><i class="fas fa-calendar-alt"></i> تاريخ الجلسة:</label>
                <input type="date" id="session_date" name="session_date" value="<?php echo htmlspecialchars($case_data['session_date'] ?? ''); ?>" />
            </div>
            <div class="form-group">
                <label for="session_time"><i class="fas fa-clock"></i> توقيت الجلسة:</label>
                <input type="time" id="session_time" name="session_time" value="<?php echo htmlspecialchars($case_data['session_time'] ?? ''); ?>" />
            </div>

            <!-- حقل الحكم الصادر الجديد -->
            <div class="form-group">
                <label for="judgment_status"><i class="fas fa-balance-scale"></i> الحكم الصادر:</label>
                <?php if ($days_remaining_status == "انتهت"): ?>
                    <select id="judgment_status" name="judgment_status">
                        <option value="">اختر الحكم</option>
                        <?php
                        $judgment_options = [
                            "محكوم بحكم قطعي",
                            "لها استئناف",
                            "حكم كأن لم تكن",
                            "مشطوبة",
                            "منتهية"
                        ];
                        foreach ($judgment_options as $option) {
                            $selected = (($case_data['judgment_status'] ?? '') == $option) ? 'selected' : '';
                            echo "<option value=\"" . htmlspecialchars($option) . "\" " . $selected . ">" . htmlspecialchars($option) . "</option>";
                        }
                        ?>
                    </select>
                <?php else: ?>
                    <input type="text" id="judgment_status_display" value="قيد النظر" disabled style="background-color: #e9ecef; cursor: not-allowed;" />
                    <input type="hidden" name="judgment_status" value="<?php echo htmlspecialchars($case_data['judgment_status'] ?? 'قيد النظر'); ?>">
                <?php endif; ?>
            </div>

            <div class="buttons-container">
                <button type="submit" class="btn btn-submit"><i class="fas fa-sync-alt"></i> تحديث القضية</button>
                <button type="button" class="btn btn-back" onclick="location.href='cases.php'"><i class="fas fa-arrow-right-from-bracket"></i> العودة للقضايا</button>
            </div>
        </form>
    </div>
</body>
</html>