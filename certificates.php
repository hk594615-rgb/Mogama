<?php
session_start();
require_once 'dbconnect.php';

// Export to Excel Logic - هذا الجزء يجب أن يكون في بداية الملف قبل أي مخرجات HTML
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $where_clauses = [];
    $order_by_clause = "ORDER BY id DESC";

    $search_query = $_GET['search_query'] ?? '';
    if (!empty($search_query)) {
        $search_query_safe = "%" . $conn->real_escape_string($search_query) . "%";
        $where_clauses[] = "(certificate_name LIKE '$search_query_safe' OR certificate_number LIKE '$search_query_safe' OR branch LIKE '$search_query_safe')";
    }

    $sort_by = $_GET['sort_by'] ?? '';
    $sort_order = strtoupper($_GET['sort_order'] ?? 'ASC');

    $allowed_sort_columns = ['expiry_date', 'branch', 'certificate_name', 'certificate_number', 'id']; // أضف 'id' لخيارات الفرز
    if (in_array($sort_by, $allowed_sort_columns)) {
        if ($sort_order !== 'ASC' && $sort_order !== 'DESC') {
            $sort_order = 'ASC';
        }
        $order_by_clause = "ORDER BY " . $sort_by . " " . $sort_order;
    }

    // استعلام لجلب البيانات للتصدير (لا نحتاج لعمود الـ id هنا)
    $sql_export = "SELECT certificate_name, certificate_number, expiry_date, branch FROM certificates";

    if (!empty($where_clauses)) {
        $sql_export .= " WHERE " . implode(" AND ", $where_clauses);
    }
    $sql_export .= " " . $order_by_clause;

    $result_export = $conn->query($sql_export);

    if ($result_export && $result_export->num_rows > 0) {
        // تعيين رؤوس HTTP لتنزيل ملف CSV (Excel)
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=certificates_export_' . date('Ymd_His') . '.csv');

        $output = fopen('php://output', 'w'); // فتح مسار الإخراج

        // إضافة UTF-8 BOM لضمان عرض الحروف العربية بشكل صحيح في Excel
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        // إضافة رؤوس الأعمدة إلى ملف CSV
        fputcsv($output, ['اسم الشهادة', 'رقم الشهادة', 'تاريخ الانتهاء', 'الفرع']);

        // إضافة صفوف البيانات
        while ($row = $result_export->fetch_assoc()) {
            fputcsv($output, $row);
        }

        fclose($output); // إغلاق مسار الإخراج
        exit(); // إيقاف تنفيذ السكريبت بعد التنزيل
    } else {
        $_SESSION['error_message'] = "لا توجد شهادات لتصديرها بالمعايير المحددة.";
        // إعادة توجيه لتجنب مشاكل الرؤوس بعد محاولة التصدير الفاشلة
        header('Location: certificates.php');
        exit();
    }
}

// التحقق من تسجيل الدخول
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: auth_login.php');
    exit();
}

// جلب دور المستخدم للاستخدام في التحقق من الصلاحيات
$user_role = $_SESSION['role'] ?? 'غير محدد';

// مثال: فقط المدير العام ومدير HR يمكنهما الوصول لهذه الصفحة
if ($user_role !== 'المدير العام' && $user_role !== 'مدير hr') {
    $_SESSION['error_message'] = "ليس لديك الصلاحية للوصول إلى صفحة الشهادات.";
    header('Location: dashboard.php');
    exit();
}

$certificates = [];
$message = '';
$message_type = '';

if ($conn) {
    $where_clauses = [];
    $order_by_clause = "ORDER BY id DESC"; // الترتيب الافتراضي

    // معالجة استعلام البحث للعرض
    $search_query = $_GET['search_query'] ?? '';
    if (!empty($search_query)) {
        $search_query_safe = "%" . $conn->real_escape_string($search_query) . "%";
        $where_clauses[] = "(certificate_name LIKE '$search_query_safe' OR certificate_number LIKE '$search_query_safe' OR branch LIKE '$search_query_safe')";
    }

    // معالجة الفرز للعرض
    $sort_by = $_GET['sort_by'] ?? '';
    $sort_order = strtoupper($_GET['sort_order'] ?? 'ASC');

    $allowed_sort_columns = ['expiry_date', 'branch', 'certificate_name', 'certificate_number', 'id'];
    if (in_array($sort_by, $allowed_sort_columns)) {
        if ($sort_order !== 'ASC' && $sort_order !== 'DESC') {
            $sort_order = 'ASC';
        }
        $order_by_clause = "ORDER BY " . $sort_by . " " . $sort_order;
    }

    // بناء استعلام SQL
    $sql = "SELECT id, certificate_name, certificate_number, expiry_date, branch FROM certificates";

    if (!empty($where_clauses)) {
        $sql .= " WHERE " . implode(" AND ", $where_clauses);
    }
    $sql .= " " . $order_by_clause;

    $result = $conn->query($sql);

    if ($result) {
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $certificates[] = $row;
            }
        } else {
            $message = "لا توجد شهادات مطابقة لمعايير البحث.";
            $message_type = "info";
        }
    } else {
        $message = "خطأ في جلب الشهادات: " . $conn->error;
        $message_type = "error";
    }
} else {
    $message = "خطأ في الاتصال بقاعدة البيانات.";
    $message_type = "error";
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الشهادات - لوحة التحكم</title>
       <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Tajawal', sans-serif;
            background-color: #f4f7f6;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        .container {
            max-width: 1200px;
            margin: 20px auto;
            background-color: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        h2 {
            color: #0056b3;
            text-align: center;
            margin-bottom: 25px;
            border-bottom: 2px solid #eee;
            padding-bottom: 15px;
        }
        .message {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
            text-align: center;
        }
        .message.info {
            background-color: #e7f3fe;
            color: #0056b3;
            border: 1px solid #cce5ff;
        }
        .message.error {
            background-color: #fdeded;
            color: #d8000c;
            border: 1px solid #f5c6cb;
        }
        .add-button-container {
            text-align: left;
            margin-bottom: 20px;
        }
        .add-button {
            display: inline-block;
            background-color: #28a745;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }
        .add-button:hover {
            background-color: #218838;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: right;
        }
        th {
            background-color: #f2f2f2;
            color: #555;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        tr:hover {
            background-color: #f1f1f1;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
            justify-content: center;
            white-space: nowrap; /* منع الأزرار من الالتفاف */
        }
        .action-btn {
            display: inline-flex;
            align-items: center;
            padding: 6px 10px;
            border-radius: 4px;
            text-decoration: none;
            color: white;
            font-size: 0.9em;
            transition: background-color 0.3s ease;
        }
        .action-btn i {
            margin-left: 5px;
        }
        .action-btn.edit {
            background-color: #007bff;
        }
        .action-btn.edit:hover {
            background-color: #0056b3;
        }
        .action-btn.delete {
            background-color: #dc3545;
        }
        .action-btn.delete:hover {
            background-color: #c82333;
        }
        .back-button-container {
            text-align: center;
            margin-top: 30px;
        }
        .back-button {
            display: inline-block;
            background-color: #6c757d;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }
        .back-button:hover {
            background-color: #5a6268;
        }

        /* أنماط شريط البحث والفرز */
        .search-sort-container {
            margin-bottom: 20px;
            padding: 15px;
            background-color: #e9ecef;
            border-radius: 8px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            justify-content: space-between; /* توزيع العناصر بالتساوي */
        }
        .filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            flex-grow: 1; /* السماح للنموذج بأخذ المساحة المتاحة */
        }
        .search-sort-container input[type="text"],
        .search-sort-container select {
            padding: 10px;
            border: 1px solid #ced4da;
            border-radius: 5px;
            font-size: 1em;
            flex-grow: 1; /* السماح للمدخلات بالنمو */
            min-width: 150px; /* عرض أدنى للمدخلات */
        }
        .search-sort-container .btn {
            padding: 10px 15px;
            border-radius: 5px;
            border: none;
            color: white;
            font-size: 1em;
            cursor: pointer;
            transition: background-color 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .search-sort-container .btn-primary {
            background-color: #007bff;
        }
        .search-sort-container .btn-primary:hover {
            background-color: #0056b3;
        }
        .search-sort-container .btn-secondary {
            background-color: #6c757d;
        }
        .search-sort-container .btn-secondary:hover {
            background-color: #5a6268;
        }
        .search-sort-container .btn-success {
            background-color: #28a745;
        }
        .search-sort-container .btn-success:hover {
            background-color: #218838;
        }
        /* ضبط المسافات لزر التصدير */
        .export-form {
            margin-left: 10px; /* ضبط المسافة من زر البحث */
        }

        /* تعديلات على الاستجابة (Responsive) */
        @media (max-width: 768px) {
            .search-sort-container {
                flex-direction: column;
                align-items: stretch;
            }
            .filter-form {
                flex-direction: column;
                align-items: stretch;
            }
            .search-sort-container input[type="text"],
            .search-sort-container select,
            .search-sort-container .btn {
                width: 100%; /* عرض كامل على الشاشات الصغيرة */
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>إدارة الشهادات</h2>

        <?php if (!empty($message)): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="add-button-container">
            <a href="add_certificate.php" class="add-button">
                <i class="fas fa-plus-circle"></i> إضافة شهادة جديدة
            </a>
        </div>

        <div class="search-sort-container">
            <form action="certificates.php" method="GET" class="filter-form">
                <input type="text" name="search_query" placeholder="البحث بالاسم أو الرقم أو الفرع..." value="<?php echo htmlspecialchars($_GET['search_query'] ?? ''); ?>">
                <select name="sort_by">
                    <option value="">فرز حسب...</option>
                    <option value="expiry_date" <?php echo (($_GET['sort_by'] ?? '') === 'expiry_date') ? 'selected' : ''; ?>>تاريخ الانتهاء</option>
                    <option value="branch" <?php echo (($_GET['sort_by'] ?? '') === 'branch') ? 'selected' : ''; ?>>الفرع</option>
                    <option value="certificate_name" <?php echo (($_GET['sort_by'] ?? '') === 'certificate_name') ? 'selected' : ''; ?>>اسم الشهادة</option>
                    <option value="certificate_number" <?php echo (($_GET['sort_by'] ?? '') === 'certificate_number') ? 'selected' : ''; ?>>رقم الشهادة</option>
                </select>
                <select name="sort_order">
                    <option value="ASC" <?php echo (($_GET['sort_order'] ?? '') === 'ASC') ? 'selected' : ''; ?>>تصاعدي</option>
                    <option value="DESC" <?php echo (($_GET['sort_order'] ?? '') === 'DESC') ? 'selected' : ''; ?>>تنازلي</option>
                </select>
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> بحث وفرز</button>
               
            </form>
            <form action="certificates.php" method="GET" class="export-form">
                <?php
                // الحفاظ على معايير البحث والفرز الحالية عند التصدير
                foreach ($_GET as $key => $value) {
                    if ($key !== 'export') { // استبعد بارامتر 'export' لتجنب التكرار
                        echo '<input type="hidden" name="' . htmlspecialchars($key) . '" value="' . htmlspecialchars($value) . '">';
                    }
                }
                ?>
               
            </form>
        </div>
        <?php if (empty($certificates) && empty($message)): ?>
        <p style="text-align: center; color: #777;">لا توجد شهادات لعرضها حالياً.</p>
        <?php elseif (!empty($certificates)): ?>
        <table>
            <thead>
                <tr>
                    <th>اسم الشهادة</th>
                    <th>رقم الشهادة</th>
                    <th>تاريخ الانتهاء</th>
                    <th>الفرع</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($certificates as $cert): ?>
                <tr>
                    <td><?php echo htmlspecialchars($cert['certificate_name']); ?></td>
                    <td><?php echo htmlspecialchars($cert['certificate_number']); ?></td>
                    <td><?php echo htmlspecialchars($cert['expiry_date'] ?? 'لا يوجد'); ?></td>
                    <td><?php echo htmlspecialchars($cert['branch'] ?? 'غير محدد'); ?></td>
                    <td class="action-buttons">
                        <a href="edit_certificate.php?id=<?php echo htmlspecialchars($cert['id']); ?>" class="action-btn edit">
                            <i class="fas fa-edit"></i> تعديل
                        </a>
                        <a href="delete_certificate.php?id=<?php echo htmlspecialchars($cert['id']); ?>" class="action-btn delete" onclick="return confirm('هل أنت متأكد من حذف هذه الشهادة؟');">
                            <i class="fas fa-trash-alt"></i> حذف
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>

        <div class="back-button-container">
            <a href="dashboard.php" class="back-button">
                <i class="fas fa-arrow-right-from-bracket"></i> العودة للوحة التحكم
            </a>
        </div>

    </div>
</body>
</html>
<?php $conn->close(); ?>