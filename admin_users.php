<?php
// EMOP/admin_users.php
$page_title = "إدارة المستخدمين";
require_once 'config/dbconnect.php'; // تضمين ملف الاتصال بقاعدة البيانات

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: auth_login.php");
    exit();
}

$message = '';
$message_type = '';

// معالجة إضافة/تعديل المستخدم
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $user_id = isset($_POST['user_id']) ? $_POST['user_id'] : '';

    if (empty($full_name) || empty($email)) {
        $message = "الرجاء تعبئة جميع الحقول المطلوبة (الاسم الكامل، البريد الإلكتروني).";
        $message_type = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "تنسيق البريد الإلكتروني غير صحيح.";
        $message_type = 'error';
    } else {
        if ($user_id) {
            // تحديث مستخدم حالي
            $sql = "UPDATE users SET full_name=?, email=? WHERE id=?";
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $sql = "UPDATE users SET full_name=?, email=?, password_hash=? WHERE id=?";
            }
            $stmt = $conn->prepare($sql);

            if (!empty($password)) {
                $stmt->bind_param("sssi", $full_name, $email, $hashed_password, $user_id);
            } else {
                $stmt->bind_param("ssi", $full_name, $email, $user_id);
            }

        } else {
            // إضافة مستخدم جديد - يجب أن تكون كلمة المرور موجودة
            if (empty($password)) {
                $message = "الرجاء إدخال كلمة المرور للمستخدم الجديد.";
                $message_type = 'error';
            } else {
                // التحقق مما إذا كان البريد الإلكتروني موجوداً بالفعل للمستخدم الجديد
                $stmt_check = $conn->prepare("SELECT id FROM users WHERE email = ?");
                $stmt_check->bind_param("s", $email);
                $stmt_check->execute();
                $result_check = $stmt_check->get_result();
                if ($result_check->num_rows > 0) {
                    $message = "هذا البريد الإلكتروني مسجل بالفعل.";
                    $message_type = 'error';
                    $stmt_check->close();
                } else {
                    $stmt_check->close();
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)");
                    $stmt->bind_param("sss", $full_name, $email, $hashed_password);
                }
            }
        }

        if (isset($stmt) && $stmt->execute()) {
            $message = $user_id ? "تم تحديث المستخدم بنجاح." : "تمت إضافة المستخدم بنجاح.";
            $message_type = 'success';
            header("Location: admin_users.php?message=" . urlencode($message) . "&type=" . $message_type);
            exit();
        } elseif (isset($stmt)) {
            $message = "خطأ: " . $stmt->error;
            $message_type = 'error';
        }
        if (isset($stmt)) {
            $stmt->close();
        }
    }
}

// معالجة حذف المستخدم
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = $_GET['id'];
    // منع المستخدم من حذف حسابه الخاص
    if ($id == $_SESSION['user_id']) {
        $message = "لا يمكنك حذف حسابك الخاص.";
        $message_type = 'error';
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $message = "تم حذف المستخدم بنجاح.";
            $message_type = 'success';
        } else {
            $message = "خطأ في حذف المستخدم: " . $stmt->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
    header("Location: admin_users.php?message=" . urlencode($message) . "&type=" . $message_type);
    exit();
}

// جلب الرسائل من إعادة التوجيه في URL
if (isset($_GET['message']) && isset($_GET['type'])) {
    $message = htmlspecialchars($_GET['message']);
    $message_type = htmlspecialchars($_GET['type']);
}

// جلب المستخدمين للعرض
$users = [];
$result = $conn->query("SELECT id, full_name, email, created_at FROM users ORDER BY id DESC");
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}

$full_name = htmlspecialchars($_SESSION['full_name'] ?? 'مستخدم');
$gregorian_date_time = date('Y-m-d H:i:s');
$current_page = 'admin_users.php'; // لتحديد العنصر النشط في القائمة الجانبية

// Umalqura Calendar - يتطلب Composer
$ummalqura_loaded = false;
$full_hijri_date = 'التاريخ الهجري غير متاح';
if (file_exists('vendor/autoload.php')) {
    require_once 'vendor/autoload.php';
    try {
        use Smaragd\UmalquraCalendar\UmalquraCalendar;
        $ummalqura_loaded = true;
        $ummalqura = new UmalquraCalendar();
        $gregorian_year = date('Y');
        $gregorian_month = date('m');
        $gregorian_day = date('d');
        $hijri_date_ummalqura = $ummalqura->gregorianToHijri($gregorian_year, $gregorian_month, $gregorian_day);
        $hijri_months_arabic = [
            1 => "محرم", 2 => "صفر", 3 => "ربيع الأول", 4 => "ربيع الثاني",
            5 => "جمادى الأولى", 6 => "جمادى الآخرة", 7 => "رجب", 8 => "شعبان",
            9 => "رمضان", 10 => "شوال", 11 => "ذو القعدة", 12 => "ذو الحجة"
        ];
        $full_hijri_date = $hijri_date_ummalqura['day'] . ' ' . $hijri_months_arabic[$hijri_date_ummalqura['month']] . ' ' . $hijri_date_ummalqura['year'] . ' هـ';
    } catch (Exception $e) {
        // يمكنك تسجيل الخطأ هنا (اختياري)
    }
}

$conn->close(); // أغلق الاتصال هنا بعد جلب البيانات
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - لوحة تحكم EMOP</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="admin-layout">
        <div class="admin-sidebar">
            <h2>لوحة تحكم EMOP</h2>
            <ul>
                <li><a href="admin_index.php" class="<?php echo ($current_page == 'admin_index.php') ? 'active' : ''; ?>">لوحة التحكم الرئيسية</a></li>
                <li><a href="admin_users.php" class="<?php echo ($current_page == 'admin_users.php') ? 'active' : ''; ?>">إدارة المستخدمين</a></li>
                <li><a href="auth_logout.php">تسجيل الخروج</a></li>
            </ul>
        </div>
        <div class="admin-content">
            <div class="admin-header">
                <div class="user-info">
                    مرحباً بك، <?php echo $full_name; ?>
                </div>
                <div class="date-info">
                    التاريخ الميلادي: <span id="gregorian-date-time"><?php echo $gregorian_date_time; ?></span><br>
                    التاريخ الهجري: <span id="hijri-date"><?php echo $full_hijri_date; ?></span>
                </div>
            </div>
            <script>
                // JavaScript مدمج لتحديث الوقت
                function updateGregorianDateTime() {
                    const now = new Date();
                    const options = {
                        year: 'numeric', month: '2-digit', day: '2-digit',
                        hour: '2-digit', minute: '2-digit', second: '2-digit',
                        hour12: false
                    };
                    document.getElementById('gregorian-date-time').textContent = now.toLocaleString('sv-SE', options);
                }
                setInterval(updateGregorianDateTime, 1000);
                updateGregorianDateTime();

                // JavaScript لإظهار/إخفاء نموذج الإضافة/التعديل
                function showAddForm() {
                    document.getElementById('addEditForm').style.display = 'block';
                    // Scroll to the form
                    document.getElementById('addEditForm').scrollIntoView({ behavior: 'smooth' });
                }

                function hideAddForm() {
                    document.getElementById('addEditForm').style.display = 'none';
                    window.location.href = 'admin_users.php'; // لإعادة تحميل الصفحة وإزالة أي معلمات تعديل من URL
                }

                <?php if (isset($_GET['edit'])): // إظهار النموذج تلقائياً إذا كان في وضع التعديل ?>
                    showAddForm();
                <?php endif; ?>
            </script>

            <div class="container">
                <h1>إدارة المستخدمين</h1>

                <?php if ($message): ?>
                    <div class="message-container message-<?php echo $message_type; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <div class="mb-20" style="text-align: left;">
                    <button type="button" class="btn-success" onclick="showAddForm()">إضافة مستخدم جديد</button>
                </div>

                <div id="addEditForm" style="display: none;" class="form-container">
                    <h2><?php echo isset($_GET['edit']) ? 'تعديل مستخدم' : 'إضافة مستخدم جديد'; ?></h2>
                    <form action="admin_users.php" method="POST">
                        <?php
                        $edit_user = null;
                        if (isset($_GET['edit']) && isset($_GET['id'])) {
                            $edit_id = $_GET['id'];
                            // إعادة فتح الاتصال إذا تم إغلاقه سابقاً لجلب بيانات المستخدم للتعديل
                            if ($conn->connect_error) {
                                $conn = new mysqli($servername, $username, $password, $dbname); // إعادة الاتصال
                                $conn->set_charset("utf8mb4");
                            }

                            $stmt_edit = $conn->prepare("SELECT id, full_name, email FROM users WHERE id = ?");
                            $stmt_edit->bind_param("i", $edit_id);
                            $stmt_edit->execute();
                            $result_edit = $stmt_edit->get_result();
                            if ($result_edit->num_rows == 1) {
                                $edit_user = $result_edit->fetch_assoc();
                                echo '<input type="hidden" name="user_id" value="' . $edit_user['id'] . '">';
                            }
                            $stmt_edit->close();
                        }
                        ?>
                        <div class="form-group">
                            <label for="full_name">الاسم الكامل:</label>
                            <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($edit_user['full_name'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">البريد الإلكتروني:</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($edit_user['email'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="password">كلمة المرور: (اتركها فارغة للتعديل بدون تغيير)</label>
                            <input type="password" id="password" name="password" <?php echo isset($_GET['edit']) ? '' : 'required'; ?>>
                        </div>
                        <button type="submit" class="btn-primary"><?php echo isset($_GET['edit']) ? 'تعديل' : 'إضافة'; ?></button>
                        <button type="button" class="btn-warning" onclick="hideAddForm()">إلغاء</button>
                    </form>
                </div>

                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>المعرف</th>
                                <th>الاسم الكامل</th>
                                <th>البريد الإلكتروني</th>
                                <th>تاريخ التسجيل</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($users)): ?>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['id']); ?></td>
                                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><?php echo htmlspecialchars($user['created_at']); ?></td>
                                        <td class="table-actions">
                                            <a href="admin_users.php?edit=true&id=<?php echo $user['id']; ?>" class="btn btn-warning">تعديل</a>
                                            <a href="admin_users.php?action=delete&id=<?php echo $user['id']; ?>" class="btn btn-danger" onclick="return confirm('هل أنت متأكد من حذف هذا المستخدم؟');">حذف</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5">لا توجد مستخدمون لعرضهم.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div> </div> </body>
</html>