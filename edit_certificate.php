<?php
session_start();
require_once 'dbconnect.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: auth_login.php');
    exit();
}

// جلب دور المستخدم للاستخدام في التحقق من الصلاحيات (اختياري)
$user_role = $_SESSION['role'] ?? 'غير محدد';

// مثال: فقط المدير العام ومدير HR يمكنهما الوصول لهذه الصفحة
if ($user_role !== 'المدير العام' && $user_role !== 'مدير hr') {
    $_SESSION['error_message'] = "ليس لديك الصلاحية لتعديل الشهادات.";
    header('Location: dashboard.php');
    exit();
}

$certificate_data = null;
$message = '';
$message_type = '';

// معالجة طلبات POST (عند إرسال النموذج للتعديل)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST['id'] ?? '';
    $certificate_name = trim($_POST['certificate_name'] ?? '');
    $certificate_number = trim($_POST['certificate_number'] ?? ''); // تم السماح بقيمة فارغة هنا
    $expiry_date = trim($_POST['expiry_date'] ?? '');
    $branch = trim($_POST['branch'] ?? '');

    // تم تعديل التحقق من الحقول المطلوبة:
    // تم إزالة التحقق من empty($certificate_number) للسماح بالقيم الفارغة
    if (empty($id) || empty($certificate_name)) {
        $message = "الرجاء تعبئة جميع الحقول المطلوبة (اسم الشهادة).";
        $message_type = "error";
    } else {
        $expiry_date_val = !empty($expiry_date) ? $expiry_date : NULL;

        if ($conn) {
            // *** تم حذف التحقق من تكرار رقم الشهادة للسماح بالتكرار ***

            // إعداد وتجهيز استعلام التحديث
            $stmt = $conn->prepare("UPDATE certificates SET certificate_name = ?, certificate_number = ?, expiry_date = ?, branch = ? WHERE id = ?");
            
            if ($stmt === false) {
                $message = "خطأ في تهيئة استعلام التحديث: " . $conn->error;
                $message_type = "error";
            } else {
                $stmt->bind_param("ssssi", $certificate_name, $certificate_number, $expiry_date_val, $branch, $id);
                
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "تم تحديث بيانات الشهادة بنجاح.";
                    header('Location: certificates.php'); // إعادة توجيه بعد النجاح
                    exit();
                } else {
                    $message = "خطأ في تحديث الشهادة: " . $stmt->error;
                    $message_type = "error";
                }
                $stmt->close();
            }
        } else {
            $message = "خطأ: لا يوجد اتصال بقاعدة البيانات.";
            $message_type = "error";
        }
    }
    
    // لإعادة عرض البيانات بعد POST إذا كان هناك خطأ، نحتاج إلى جلب البيانات من DB مرة أخرى
    if (isset($id) && is_numeric($id) && $conn) {
        $stmt_fetch_after_post = $conn->prepare("SELECT id, certificate_name, certificate_number, expiry_date, branch FROM certificates WHERE id = ?");
        $stmt_fetch_after_post->bind_param("i", $id);
        $stmt_fetch_after_post->execute();
        $result_fetch_after_post = $stmt_fetch_after_post->get_result();
        if ($result_fetch_after_post->num_rows > 0) {
            $certificate_data = $result_fetch_after_post->fetch_assoc();
        }
        $stmt_fetch_after_post->close();
    }

} else { // جلب بيانات الشهادة عند تحميل الصفحة لأول مرة (GET Request)
    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $id = $_GET['id'];
        if ($conn) {
            $stmt = $conn->prepare("SELECT id, certificate_name, certificate_number, expiry_date, branch FROM certificates WHERE id = ?");
            if ($stmt === false) {
                $message = "خطأ في تهيئة الاستعلام: " . $conn->error;
                $message_type = "error";
            } else {
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    $certificate_data = $result->fetch_assoc();
                } else {
                    $message = "لم يتم العثور على الشهادة المطلوبة.";
                    $message_type = "error";
                }
                $stmt->close();
            }
        } else {
            $message = "خطأ: لا يوجد اتصال بقاعدة البيانات.";
            $message_type = "error";
        }
    } else {
        $message = "لم يتم تحديد شهادة للتعديل.";
        $message_type = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
       <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <title>تعديل الشهادة</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f0f2f5;
            direction: rtl;
            text-align: right;
            color: #333;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .container {
            background-color: #ffffff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 600px;
            text-align: center;
        }
        h2 {
            color: #2c3e50;
            margin-bottom: 30px;
            font-size: 2.2em;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        h2 .fas {
            color: #ffc107; /* Orange for edit */
        }
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-size: 1.0em;
            text-align: center;
        }
        .success-message {
            background-color: #e6ffed;
            color: #28a745;
            border: 1px solid #73e699;
        }
        .error-message {
            background-color: #ffebe6;
            color: #cc0000;
            border: 1px solid #ff9999;
        }
        .info-message {
            background-color: #e0f2f7;
            color: #007bff;
            border: 1px solid #90caf9;
        }
        .form-group {
            margin-bottom: 20px;
            text-align: right;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
            font-size: 1.05em;
        }
        .form-group input[type="text"],
        .form-group input[type="date"],
        .form-group select {
            width: calc(100% - 22px);
            padding: 12px 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1.0em;
            box-sizing: border-box;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .form-group input[type="text"]:focus,
        .form-group input[type="date"]:focus,
        .form-group select:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 4px rgba(0, 123, 255, 0.25);
            outline: none;
        }
        /* أنماط خاصة بالقائمة المنسدلة */
        .form-group select {
            background-color: #fff;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
            background-image: url('data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%3E%3Cpath%20fill%3D%22%23000%22%20d%3D%22M287%2C197.38c-3.61%2C3.61-7.85%2C5.41-12.72%2C5.41s-9.11-1.8-12.72-5.41L146.2%2C71.93L30.84%2C197.38c-3.61%2C3.61-7.85%2C5.41-12.72%2C5.41s-9.11-1.8-12.72-5.41c-7.23-7.23-7.23-18.91%2C0-26.14L133.48%2C38.62c7.23-7.23%2C18.91-7.23%2C26.14%2C0l116.62%2C116.62C294.23%2C178.47%2C294.23%2C190.15%2C287%2C197.38z%22%2F%3E%3C%2Fsvg%3E');
            background-repeat: no-repeat;
            background-position: left 10px top 50%;
            background-size: 12px auto;
            padding-left: 30px;
        }
        
        .button-group {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 30px;
        }
        button[type="submit"] {
            background-color: #007bff;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.1em;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 123, 255, 0.2);
        }
        button[type="submit"]:hover {
            background-color: #0056b3;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 123, 255, 0.3);
        }
        .back-link {
            background-color: #6c757d;
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 1.1em;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .back-link:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container">
        <h2><i class="fas fa-edit"></i> تعديل الشهادة</h2>

        <?php if ($message): ?>
            <div class="message <?php echo htmlspecialchars($message_type); ?>-message">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($certificate_data): ?>
        <form action="edit_certificate.php" method="POST">
            <input type="hidden" name="id" value="<?php echo htmlspecialchars($certificate_data['id']); ?>">
            <div class="form-group">
                <label for="certificate_name">اسم الشهادة:</label>
                <input type="text" id="certificate_name" name="certificate_name" value="<?php echo htmlspecialchars($certificate_data['certificate_name']); ?>" >
            </div>
            <div class="form-group">
                <label for="certificate_number">رقم الشهادة:</label>
                <input type="text" id="certificate_number" name="certificate_number" value="<?php echo htmlspecialchars($certificate_data['certificate_number']); ?>" >
            </div>
            <div class="form-group">
                <label for="expiry_date">تاريخ الانتهاء (اختياري):</label>
                <input type="date" id="expiry_date" name="expiry_date" value="<?php echo htmlspecialchars($certificate_data['expiry_date']); ?>">
            </div>
            <div class="form-group">
                <label for="branch">الفرع:</label>
                <select id="branch" name="branch">
                    <option value="">اختر الفرع</option> <?php
                    $branches = ["شركة اسناد المدن", "مصنع", "فواز البلوي", "مؤسسة خلف"];
                    foreach ($branches as $option) {
                        $selected = ($certificate_data['branch'] == $option) ? 'selected' : '';
                        echo "<option value=\"" . htmlspecialchars($option) . "\" " . $selected . ">" . htmlspecialchars($option) . "</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="button-group">
                <button type="submit"><i class="fas fa-sync-alt"></i> تحديث الشهادة</button>
                <a href="certificates.php" class="back-link"><i class="fas fa-arrow-left"></i> العودة لقائمة الشهادات</a>
            </div>
        </form>
        <?php else: ?>
            <div class="message info-message">
                <p>الرجاء تحديد شهادة للتعديل، أو حدث خطأ في جلب البيانات.</p>
                <a href="certificates.php" class="back-link" style="margin-top: 20px;"><i class="fas fa-arrow-left"></i> العودة لقائمة الشهادات</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
<?php $conn->close(); ?>
