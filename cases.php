<?php
// dbconnect.php يجب أن يكون في نفس المجلد
// تم تضمين كود الاتصال هنا مباشرة لتسهيل المراجعة وتصحيح الخطأ
// في التطبيق الفعلي، يفضل أن يكون في ملف منفصل مثل dbconnect.php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "baseo"; // استبدل باسم قاعدة البيانات الخاصة بك

// قم بتمكين تقارير الأخطاء لـ MySQLi (مفيدة للتصحيح)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    $conn->set_charset("utf8mb4"); // تأكد من UTF-8 لدعم اللغة العربية
} catch (mysqli_sql_exception $e) {
    die("فشل الاتصال بقاعدة البيانات: " . $e->getMessage());
}

// متغيرات البحث والفرز والفلترة
$search_query = $_GET['search'] ?? '';
$case_type_filter = $_GET['case_type'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'id';
$sort_order = $_GET['sort_order'] ?? 'ASC';

// قائمة الأعمدة المسموح بها للفرز لمنع حقن SQL
$allowed_sort_columns = ['id', 'plaintiff_name', 'defendant_name', 'case_number', 'session_date'];
if (!in_array($sort_by, $allowed_sort_columns)) {
    $sort_by = 'id'; // قيمة افتراضية آمنة
}
if (!in_array(strtoupper($sort_order), ['ASC', 'DESC'])) {
    $sort_order = 'ASC'; // قيمة افتراضية آمنة
}

// بناء الاستعلام
// تم إضافة عمود 'judgment_status' هنا
$sql = "SELECT id, plaintiff_name, defendant_name, case_number, case_type, session_date, session_time, judgment_status FROM cases WHERE 1=1";
$params = [];
$types = "";

if (!empty($search_query)) {
    $sql .= " AND (plaintiff_name LIKE ? OR defendant_name LIKE ? OR case_number LIKE ?)";
    $search_param = '%' . $search_query . '%';
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

if (!empty($case_type_filter)) {
    $sql .= " AND case_type = ?";
    $params[] = $case_type_filter;
    $types .= "s";
}

$sql .= " ORDER BY " . $sort_by . " " . $sort_order;

// 4. تنفيذ الاستعلام باستخدام PreparedStatement
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    // إذا فشل prepare، لا يمكننا استدعاء close() على $stmt
    // يجب التعامل مع الخطأ هنا ومنع استمرار الكود
    die('Failed to prepare statement: ' . htmlspecialchars($conn->error));
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

// نهاية الكود PHP الرئيسي
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة القضايا</title>
    <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
/*
========================================
التصميم الاحترافي والمذهل لصفحات الويب
========================================
تم التصميم لتوفير واجهة مستخدم نظيفة، حديثة، وتفاعلية.
يرجى التأكد من ربط هذا الملف بصفحات HTML/PHP الخاصة بك.
*/

/* ---------------------------------------------------- */
/* الأنماط الأساسية العامة (Global Base Styles) */
/* ---------------------------------------------------- */
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    margin: 0;
    padding: 0;
    background-color: #f4f7f6; /* خلفية ناعمة للصفحة */
    color: #333; /* لون نص أساسي داكن */
    direction: rtl; /* اتجاه النص من اليمين لليسار (اللغة العربية) */
    text-align: right; /* محاذاة النص لليمين */
    line-height: 1.6; /* تباعد الأسطر لسهولة القراءة */
    transition: background-color 0.4s ease, color 0.4s ease; /* إضافة انتقال سلس للوضع الداكن */
}

/* حاوية المحتوى الرئيسية للصفحة */
.container {
    max-width: 1200px; /* أقصى عرض للحاوية */
    margin: 30px auto; /* توسيط الحاوية مع هامش علوي وسفلي */
    background-color: #ffffff; /* خلفية بيضاء نقية للحاوية */
    padding: 30px;
    border-radius: 12px; /* حواف مستديرة للمظهر العصري */
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1); /* ظل ناعم وعميق */
    transition: background-color 0.3s ease, box-shadow 0.3s ease; /* إضافة انتقال */
}

/* ---------------------------------------------------- */
/* أنماط رأس الصفحة (Page Header Styles)*/
/* ---------------------------------------------------- */
.page-header {
    display: flex;
    justify-content: space-between; /* توزيع العناصر على الأطراف */
    align-items: center; /* محاذاة رأسية للعناصر */
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 2px solid #e0e0e0; /* خط فاصل أسفل الرأس */
    flex-wrap: wrap; /* للسماح للعناصر بالالتفاف في الشاشات الصغيرة */
    gap: 15px; /* مسافة بين العناصر */
}

.page-header h1 {
    color: #2c3e50; /* لون أزرق داكن لعنوان الصفحة */
    font-size: 2.2em; /* حجم خط كبير للعنوان */
    margin: 0;
    display: flex;
    align-items: center;
    gap: 15px; /* مسافة بين الأيقونة والنص */
    flex-grow: 1; /* للسماح للعنوان بأخذ المساحة المتاحة */
    font-weight: 600; /* سمك خط متوسط إلى سميك */
    transition: color 0.3s ease; /* انتقال اللون */
}

.page-header h1 .fas {
    color: #e67e22; /* لون برتقالي دافئ للأيقونة */
    font-size: 1.1em;
}

.header-buttons {
    display: flex;
    gap: 15px; /* مسافة بين الأزرار */
    flex-wrap: wrap;
    margin-top: 10px; /* هامش علوي للأزرار في حالة الالتفاف */
}

/* ---------------------------------------------------- */
/* أنماط الأزرار العامة (General Button Styles) */
/* ---------------------------------------------------- */
.btn {
    padding: 12px 25px;
    border: none;
    border-radius: 8px; /* حواف مستديرة للأزرار */
    cursor: pointer;
    font-size: 1.05em;
    font-weight: 500;
    transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease; /* تأثيرات انتقال ناعمة */
    display: inline-flex;
    align-items: center;
    gap: 8px; /* مسافة بين الأيقونة والنص داخل الزر */
}

.btn:hover {
    transform: translateY(-2px); /* رفع الزر قليلاً عند التحويم */
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15); /* ظل أكبر عند التحويم */
}

/* أزرار أساسية (إضافة، تعديل) */
.btn-primary {
    background-color: #2ecc71; /* أخضر للإجراءات الإيجابية */
    color: white;
}
.btn-primary:hover {
    background-color: #27ae60;
}

/* أزرار التصدير */
.btn-export {
    background-color: #28a745; /* أخضر داكن للتصدير */
    color: white;
}
.btn-export:hover {
    background-color: #218838;
}

/* زر البحث */
.btn-search {
    background-color: #3498db; /* أزرق للبحث */
    color: white;
    padding: 12px 20px;
}
.btn-search:hover {
    background-color: #2980b9;
}

/* زر العودة للوحة التحكم - تصميم مذهل */
.amazing-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 15px 30px;
    border: none;
    border-radius: 50px; /* زر مستدير الشكل */
    background: linear-gradient(135deg, #6dd5ed, #2193b0); /* تدرج لوني جذاب */
    color: white;
    font-size: 1.1em;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden; /* لإخفاء تأثير اللمعان الزائد */
    z-index: 1;
}

.amazing-button:hover {
    background: linear-gradient(135deg, #2193b0, #6dd5ed); /* عكس التدرج عند التحويم */
    box-shadow: 0 12px 20px rgba(0, 0, 0, 0.3);
    transform: translateY(-3px);
}

.amazing-button:active {
    transform: translateY(0);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
}

.amazing-button::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(255, 255, 255, 0.1); /* طبقة شفافة لتأثير اللمعان */
    transition: transform 0.6s ease;
    transform: translateX(-100%) skewX(-30deg); /* تأثير ميلان ولمعان */
    z-index: -1;
}

.amazing-button:hover::after {
    transform: translateX(100%) skewX(-30deg); /* تحريك اللمعان عند التحويم */
}

.amazing-button i {
    margin-left: 10px;
    font-size: 1.2em;
}

.amazing-button span {
    position: relative;
    z-index: 2; /* لضمان ظهور النص فوق تأثير اللمعان */
}

/* ---------------------------------------------------- */
/* أنماط قسم البحث والفرز (Search & Sort Section Styles) */
/* ---------------------------------------------------- */
.search-sort-section {
    display: flex;
    justify-content: space-between;
    align-items: flex-end; /* محاذاة عناصر التحكم للأسفل */
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 15px;
    padding: 15px;
    background-color: #fcfcfc; /* خلفية فاتحة لقسم البحث */
    border-radius: 10px;
    box-shadow: inset 0 1px 3px rgba(0,0,0,0.05); /* ظل داخلي خفيف */
    transition: background-color 0.3s ease, box-shadow 0.3s ease; /* انتقال */
}

.search-form-group {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-grow: 1;
    max-width: 500px;
}

.search-input-group {
    position: relative;
    flex-grow: 1;
}

.search-input-group input {
    width: 100%;
    padding: 12px 40px 12px 15px; /* حشو لترك مساحة للأيقونة */
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 1em;
    box-sizing: border-box;
    transition: border-color 0.3s ease, box-shadow 0.3s ease, background-color 0.3s ease, color 0.3s ease;
}

.search-input-group input:focus {
    border-color: #3498db;
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2); /* توهج أزرق عند التركيز */
    outline: none;
}

.search-input-group .search-icon {
    position: absolute;
    left: 15px; /* أيقونة البحث على اليسار */
    top: 50%;
    transform: translateY(-50%);
    color: #888;
    transition: color 0.3s ease;
}

.filter-control-group {
    display: flex;
    flex-direction: column;
    gap: 5px;
    align-items: flex-start;
}

.filter-control-group label {
    font-weight: 500;
    color: #555;
    font-size: 0.95em;
    transition: color 0.3s ease;
}

.sort-controls {
    display: flex;
    gap: 10px;
    align-items: flex-end;
}

.sort-controls select {
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 0.95em;
    cursor: pointer;
    background-color: white;
    transition: border-color 0.3s ease, background-color 0.3s ease, color 0.3s ease;
    min-width: 120px;
}

.sort-controls select:focus {
    border-color: #3498db;
    outline: none;
}

.sort-controls button {
    background: none;
    border: none;
    cursor: pointer;
    font-size: 1.2em;
    color: #3498db;
    transition: color 0.2s ease;
    padding: 0;
    line-height: 1;
}

.sort-controls button:hover {
    color: #2980b9;
}

/* ---------------------------------------------------- */
/* أنماط الجدول (Table Styles)  */
/* ---------------------------------------------------- */
.table-responsive {
    overflow-x: auto; /* لتمكين التمرير الأفقي في الشاشات الصغيرة */
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
    background-color: #ffffff;
    border: 1px solid #e0e0e0;
    transition: background-color 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
}

.cases-table { /* فئة الجدول */
    width: 100%;
    border-collapse: separate; /* للسماح بـ border-spacing */
    border-spacing: 0 10px; /* مسافة رأسية بين الصفوف لجعلها تبدو كـ "بطاقات" */
    background-color: #ffffff;
    min-width: 950px; /* عرض أدنى لمنع تداخل الأعمدة */
    transition: background-color 0.3s ease;
}

/* رؤوس الجدول (Headers) */
.cases-table thead th {
    background-color: #34495e; /* لون داكن أنيق لرأس الجدول */
    color: #ffffff;
    font-weight: 600;
    padding: 18px 15px;
    text-align: center;
    border: none; /* إزالة الحدود الداخلية لرؤوس الجدول */
    position: sticky; /* لتثبيت الرأس عند التمرير */
    top: 0;
    z-index: 10;
    font-size: 1.05em;
    transition: background-color 0.3s ease, color 0.3s ease;
}

/* حواف مستديرة لرؤوس الجدول العلوية */
.cases-table thead tr:first-child th:first-child {
    border-top-right-radius: 10px;
}
.cases-table thead tr:first-child th:last-child {
    border-top-left-radius: 10px;
}

/* خلايا جسم الجدول (Table Body Cells) */
.cases-table tbody td {
    padding: 15px;
    text-align: center;
    background-color: #fcfcfc; /* خلفية فاتحة جداً للخلايا */
    border: 1px solid #f0f0f0; /* حد رفيع جداً بين الخلايا */
    border-top: none;
    border-bottom: none;
    font-size: 0.95em;
    color: #555;
    white-space: nowrap; /* منع التفاف النص في الخلايا */
    overflow: hidden;
    text-overflow: ellipsis; /* إضافة نقاط (...) إذا كان النص طويلاً */
    transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease; /* للانتقال الناعم للألوان */
}

/* حدود الخلايا اليسرى واليمنى */
.cases-table tbody td:first-child {
    border-right: 1px solid #f0f0f0;
    border-top-right-radius: 8px;
    border-bottom-right-radius: 8px;
}
.cases-table tbody td:last-child {
    border-left: 1px solid #f0f0f0;
    border-top-left-radius: 8px;
    border-bottom-left-radius: 8px;
}

/* صفوف الجدول (Table Rows) */
.cases-table tbody tr {
    transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out, background-color 0.2s ease;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.03); /* ظل خفيف للصفوف */
    margin-bottom: 10px; /* مسافة بين الصفوف (مهم مع border-spacing) */
    display: table-row; /* لضمان أن الصف يعمل بشكل صحيح مع الظل والمسافة */
}

.cases-table tbody tr:hover {
    transform: translateY(-3px); /* رفع الصف قليلاً عند التحويم */
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1); /* ظل أكبر عند التحويم */
    background-color: #e8f5e9; /* لون خلفية خفيف (أخضر فاتح) عند التحويم */
}

/* إزالة الحدود السفلية من آخر صف */
.cases-table tbody tr:last-child td {
    border-bottom: none;
}

/* ---------------------------------------------------- */
/* أنماط أزرار العمليات داخل الجدول (Action Buttons)     */
/* ---------------------------------------------------- */
.action-btns {
    display: flex;
    gap: 6px; /* مسافة بين أزرار العمليات */
    justify-content: center;
    align-items: center;
}

.action-btn {
    padding: 7px 10px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 0.85em;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    transition: background-color 0.2s ease, transform 0.1s ease, box-shadow 0.2s ease;
    color: white;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
}

.action-btn i {
    font-size: 1.1em;
}

.action-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
}

.edit-btn {
    background-color: #3498db; /* أزرق للتعديل */
}
.edit-btn:hover {
    background-color: #2980b9;
}

.delete-btn {
    background-color: #e74c3c; /* أحمر للحذف */
}
.delete-btn:hover {
    background-color: #c0392b;
}

/* ---------------------------------------------------- */
/* أنماط عمود "الأيام المتبقية" (Days Remaining Column)  */
/* ---------------------------------------------------- */
/* هذه الفئات ستطبق مباشرة على عنصر <td> */
.day-status-soon {
    background-color: #ffe0b2; /* برتقالي فاتح جداً */
    color: #e65100; /* نص برتقالي داكن */
    font-weight: 600;
}
.day-status-danger {
    background-color: #ffcdd2; /* أحمر فاتح جداً */
    color: #c62828; /* نص أحمر داكن */
    font-weight: 600;
}
.day-status-ok {
    background-color: #c8e6c9; /* أخضر فاتح جداً */
    color: #2e7d32; /* نص أخضر داكن */
    font-weight: 600;
}
.day-status-passed {
    background-color: #cfd8dc; /* رمادي فاتح جداً */
    color: #455a64; /* نص رمادي داكن */
    font-weight: 600;
}

/* لضمان أن النص داخل الخلية الملونة يظهر بشكل جيد */
.cases-table tbody td span.days-remaining-text {
    /* هذه الفئة تُستخدم فقط لحماية النص من أي تداخلات */
    display: inline-block; /* لضمان محاذاة جيدة */
    padding: 0;
    background-color: transparent;
    color: inherit; /* ليرث اللون من الـ TD الملونة */
    font-weight: inherit; /* ليرث سمك الخط من الـ TD الملونة */
}

/* ---------------------------------------------------- */
/* أنماط صفوف البحث المميزة (Highlight Search Rows)     */
/* ---------------------------------------------------- */
.highlight-row {
    background-color: #dcedc8 !important; /* أخضر فاتح جداً للخلفية */
    transform: scale(1.01); /* تكبير طفيف للصف */
    box-shadow: 0 0 15px rgba(144, 238, 144, 0.7) !important; /* ظل أخضر متوهج */
    border: 1px solid #90ee90 !important; /* حد أخضر خفيف */
}
.cases-table tbody tr {
    transition: all 0.3s ease; /* انتقال سلس لجميع الخصائص */
}

/* ---------------------------------------------------- */
/* أنماط الأزرار بعد الجدول (Post-Table Buttons)*/
/* ---------------------------------------------------- */
.post-table-buttons {
    margin-top: 25px;
    display: flex;
    justify-content: center;
    padding: 0 15px;
}

/* ---------------------------------------------------- */
/* أنماط الحقول والرسائل (Form Elements & Messages)    */
/* ---------------------------------------------------- */
.form-group {
    margin-bottom: 20px;
}
.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #555;
    font-size: 1em;
    transition: color 0.3s ease;
}
.form-group input[type="text"],
.form-group input[type="date"],
.form-group input[type="time"],
.form-group select {
    width: calc(100% - 20px);
    padding: 12px 10px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 1em;
    transition: border-color 0.3s ease, box-shadow 0.3s ease, background-color 0.3s ease, color 0.3s ease;
    box-sizing: border-box;
}
.form-group input:focus,
.form-group select:focus {
    border-color: #3498db;
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
    outline: none;
}
.buttons-container { /* لحاويات الأزرار في صفحات الإضافة/التعديل */
    display: flex;
    justify-content: space-between;
    margin-top: 30px;
    gap: 15px;
    flex-wrap: wrap;
}
.btn-submit { /* زر الإرسال في النماذج */
    background-color: #2ecc71;
    color: white;
    flex-grow: 1;
    justify-content: center;
}
.btn-submit:hover {
    background-color: #27ae60;
}
.btn-back { /* زر العودة في النماذج */
    background-color: #95a5a6;
    color: white;
    flex-grow: 1;
    justify-content: center;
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

/* ---------------------------------------------------- */
/* أنماط مودال التأكيد (Confirmation Modal Styles)      */
/* ---------------------------------------------------- */
.modal {
    display: none; /* مخفي افتراضياً */
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0, 0, 0, 0.6); /* خلفية معتمة */
    backdrop-filter: blur(5px); /* تأثير ضبابي على الخلفية */
    display: flex;
    justify-content: center;
    align-items: center;
    opacity: 0; /* للتحكم في ظهور المودال بانتقال ناعم */
    visibility: hidden;
    transition: opacity 0.3s ease, visibility 0.3s ease;
}

.modal.show {
    opacity: 1;
    visibility: visible;
}

.modal-content {
    background-color: #ffffff;
    border-radius: 15px;
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.25); /* ظل أعمق */
    padding: 40px;
    max-width: 500px;
    width: 90%;
    text-align: center;
    position: relative;
    transform: scale(0.9); /* تأثير تصغير عند الظهور */
    transition: transform 0.3s ease-out, background-color 0.3s ease, color 0.3s ease, box-shadow 0.3s ease;
}

.modal.show .modal-content {
    transform: scale(1); /* تكبير المودال عند الظهور */
}

.modal-icon {
    font-size: 4em;
    color: #e74c3c; /* أحمر للتنبيه */
    margin-bottom: 20px;
    animation: bounceIn 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55) both; /* تأثير قفزة */
}

.modal-content h3 {
    color: #2c3e50;
    font-size: 1.8em;
    margin-bottom: 15px;
    font-weight: 700;
    transition: color 0.3s ease;
}

.modal-content p {
    color: #666;
    font-size: 1.1em;
    line-height: 1.6;
    margin-bottom: 25px;
    transition: color 0.3s ease;
}

.countdown-timer {
    font-size: 1.8em;
    font-weight: 700;
    color: #e74c3c;
    margin-top: 20px;
    margin-bottom: 25px;
    background-color: #ffebee; /* خلفية حمراء فاتحة للمؤقت */
    padding: 10px 20px;
    border-radius: 10px;
    display: inline-block;
    min-width: 80px; /* لضمان عدم اهتزاز الرقم */
    transition: background-color 0.3s ease, color 0.3s ease;
}

.modal-buttons {
    display: flex;
    justify-content: center;
    gap: 15px;
    flex-wrap: wrap;
}

.modal-btn {
    padding: 12px 28px;
    border: none;
    border-radius: 50px; /* أزرار مستديرة */
    cursor: pointer;
    font-size: 1.0em;
    font-weight: 600;
    transition: all 0.3s ease;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
}

.modal-btn.confirm-btn {
    background-color: #e74c3c; /* أحمر للحذف */
    color: white;
}

.modal-btn.confirm-btn:hover:not(:disabled) {
    background-color: #c0392b;
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(0, 0, 0, 0.2);
}
.modal-btn.confirm-btn:disabled {
    background-color: #cccccc; /* لون رمادي عند التعطيل */
    cursor: not-allowed;
    opacity: 0.7;
    box-shadow: none;
}

.modal-btn.cancel-btn {
    background-color: #95a5a6; /* رمادي للإلغاء */
    color: white;
}
.modal-btn.cancel-btn:hover {
    background-color: #7f8c8d;
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(0, 0, 0, 0.2);
}

/* Keyframe لتأثير القفزة (BounceIn animation) */
@keyframes bounceIn {
    0% {
opacity: 0;
transform: scale(0.3);
    }
    50% {
opacity: 1;
transform: scale(1.05);
    }
    70% {
transform: scale(0.9);
    }
    100% {
transform: scale(1);
    }
}

/* --------------------------------------------------- */
/* أنماط زر تبديل الوضع (Dark Mode Toggle Button) */
/* --------------------------------------------------- */
.btn-theme-toggle {
    background-color: #6c757d; /* لون رمادي للزر */
    color: white;
    border: none;
    border-radius: 50%; /* زر دائري */
    width: 48px; /* حجم الزر */
    height: 48px;
    display: flex;
    justify-content: center;
    align-items: center;
    cursor: pointer;
    font-size: 1.4em;
    position: fixed; /* تثبيت الزر في مكان معين */
    bottom: 25px; /* المسافة من الأسفل */
    left: 25px; /* المسافة من اليسار (مناسب للغة العربية) */
    z-index: 1000; /* لضمان ظهوره فوق المحتوى */
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    transition: background-color 0.3s ease, transform 0.2s ease;
}

.btn-theme-toggle:hover {
    background-color: #5a6268;
    transform: translateY(-2px);
}

/* إخفاء وإظهار الأيقونات */
.btn-theme-toggle .fa-moon { display: inline-block; }
.btn-theme-toggle .fa-sun { display: none; }

/* --------------------------------------------------- */
/* أنماط الوضع الداكن (Dark Mode) - يتم تطبيقها عندما يكون لـ body الفئة dark-mode */
/* --------------------------------------------------- */
body.dark-mode {
    background-color: #2c3e50; /* خلفية داكنة للصفحة */
    color: #f8f9fa; /* نص فاتح */
}

body.dark-mode .container {
    background-color: #3b4d61; /* خلفية داكنة للحاوية الرئيسية */
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
}

body.dark-mode .page-header h1 {
    color: #ecf0f1; /* لون عنوان فاتح */
}

body.dark-mode .page-header {
    border-bottom-color: #555;
}

body.dark-mode .search-sort-section {
    background-color: #4a5a6b; /* خلفية داكنة لقسم البحث */
    box-shadow: inset 0 1px 3px rgba(0,0,0,0.2);
}

body.dark-mode .search-input-group input {
    background-color: #5a6a7b;
    border-color: #6a7a8b;
    color: #ecf0f1;
}

body.dark-mode .search-input-group input::placeholder {
    color: #c0c7d1;
}

body.dark-mode .search-input-group input:focus {
    border-color: #6dd5ed;
    box-shadow: 0 0 0 3px rgba(109, 213, 237, 0.3);
}

body.dark-mode .search-input-group .search-icon {
    color: #b0bec5;
}

body.dark-mode .filter-control-group label {
    color: #ecf0f1;
}

body.dark-mode .sort-controls select {
    background-color: #5a6a7b;
    border-color: #6a7a8b;
    color: #ecf0f1;
}

body.dark-mode .table-responsive {
    background-color: #3b4d61;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    border-color: #555;
}

body.dark-mode .cases-table {
    background-color: #3b4d61;
}

body.dark-mode .cases-table thead th {
    background-color: #212d3b; /* رأس جدول أغمق */
    color: #f8f9fa;
}

body.dark-mode .cases-table tbody td {
    background-color: #4a5a6b; /* خلايا جدول داكنة */
    border-color: #555;
    color: #e0e0e0;
}

body.dark-mode .cases-table tbody tr:hover {
    background-color: #5a6a7b; /* لون تحويم للصفوف في الوضع الداكن */
}

/* Dark mode for Day Status classes */
body.dark-mode .day-status-soon {
    background-color: #8c5a00; /* Darker orange */
    color: #fff3e0;
}
body.dark-mode .day-status-danger {
    background-color: #9b2828; /* Darker red */
    color: #ffebee;
}
body.dark-mode .day-status-ok {
    background-color: #1b5e20; /* Darker green */
    color: #e8f5e9;
}
body.dark-mode .day-status-passed {
    background-color: #37474f; /* Darker gray */
    color: #eceff1;
}

body.dark-mode .form-group label {
    color: #f8f9fa;
}

body.dark-mode .form-group input,
body.dark-mode .form-group select {
    background-color: #5a6a7b;
    border-color: #6a7a8b;
    color: #ecf0f1;
}

body.dark-mode .modal-content {
    background-color: #4a5a6b;
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.5);
}

body.dark-mode .modal-content h3 {
    color: #ecf0f1;
}

body.dark-mode .modal-content p {
    color: #c0c7d1;
}

body.dark-mode .countdown-timer {
    background-color: #7f2a2a; /* Darker background for timer */
    color: #ffebee;
}

/* زر تبديل الوضع في الوضع الداكن */
body.dark-mode .btn-theme-toggle {
    background-color: #f0ad4e; /* لون برتقالي/ذهبي للزر */
}
body.dark-mode .btn-theme-toggle:hover {
    background-color: #eea236;
}
/* تبديل أيقونات زر الوضع الداكن */
body.dark-mode .btn-theme-toggle .fa-moon { display: none; }
body.dark-mode .btn-theme-toggle .fa-sun { display: inline-block; }


/* استجابة التصميم للشاشات الأصغر */
@media (max-width: 900px) {
    .icons-grid {
grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); /* عمودين أو أقل على الشاشات المتوسطة */
    }
}

@media (max-width: 600px) {
    .page-header {
flex-direction: column;
align-items: flex-start;
    }
    .page-header h1 {
font-size: 1.8em;
    }
    .header-buttons {
width: 100%;
justify-content: center;
    }
    .btn {
width: 100%;
justify-content: center;
margin-bottom: 10px;
    }
    .search-sort-section {
flex-direction: column;
align-items: stretch;
    }
    .search-form-group {
flex-direction: column;
align-items: stretch;
max-width: 100%;
    }
    .search-input-group input {
width: 100%;
    }
    .sort-controls {
flex-direction: column;
align-items: stretch;
    }
    .sort-controls select {
width: 100%;
margin-bottom: 10px;
    }
    .table-responsive {
border-radius: 8px;
    }
    .cases-table {
min-width: unset; /* إلغاء الحد الأدنى للعرض للسماح بالتمرير الكامل */
    }
    .cases-table thead th, .cases-table tbody td {
padding: 10px;
font-size: 0.9em;
    }
    .action-btn {
font-size: 0.75em;
padding: 6px 8px;
    }
    .modal-content {
padding: 25px;
    }
    .modal-content h3 {
font-size: 1.5em;
    }
    .modal-content p {
font-size: 1em;
    }
    .btn-theme-toggle {
width: 40px;
height: 40px;
font-size: 1.2em;
bottom: 15px;
left: 15px;
    }
}
    </style>
</head>
<body>
    <div class="container">
<header class="page-header">
    <h1>
        <img src="images/logotn.png" alt="  " style="height: 85px; vertical-align: middle; margin-left: 10px;">    
   الجلسات الخاصة بالشركة</h1>
    <div class="header-buttons">
<button class="btn btn-primary" onclick="location.href='add_case.php'"><i class="fas fa-plus-circle"></i> إضافة قضية جديدة</button>
<button class="btn btn-export" id="exportToExcelCases"><i class="fas fa-file-excel"></i> تصدير لتقرير Excel</button>
    </div>
</header>

<main>
    <section class="search-sort-section">
<form action="cases.php" method="GET" class="search-form" style="width: 100%;">
    <div class="search-form-group">
<div class="search-input-group">
    <input type="text" name="search" placeholder="ابحث باسم المدعي، المدعي عليه، رقم القضية..." value="<?php echo htmlspecialchars($search_query); ?>">
    <i class="fas fa-search search-icon"></i>
</div>
<button type="submit" class="btn btn-search"><i class="fas fa-search"></i> بحث</button>
    </div>

    <div class="filter-control-group">
<label for="case_type_filter">تصفية حسب نوع القضية:</label>
<select name="case_type" id="case_type_filter" onchange="this.form.submit()">
    <option value="">كل الأنواع</option>
    <option value="جزائية" <?php echo ($case_type_filter == 'جزائية') ? 'selected' : ''; ?>>جزائية</option>
    <option value="حقوقية" <?php echo ($case_type_filter == 'حقوقية') ? 'selected' : ''; ?>>حقوقية</option>
    <option value="إدارية" <?php echo ($case_type_filter == 'إدارية') ? 'selected' : ''; ?>>إدارية</option>
    <option value="أحوال شخصية" <?php echo ($case_type_filter == 'أحوال شخصية') ? 'selected' : ''; ?>>أحوال شخصية</option>
</select>
    </div>
    <div class="sort-controls">
<div class="filter-control-group">
    <label for="sort_by">الفرز حسب:</label>
    <select name="sort_by" id="sort_by" onchange="this.form.submit()">
<option value="id" <?php echo ($sort_by == 'id') ? 'selected' : ''; ?>>الرقم التعريفي</option>
<option value="plaintiff_name" <?php echo ($sort_by == 'plaintiff_name') ? 'selected' : ''; ?>>اسم المدعي</option>
<option value="defendant_name" <?php echo ($sort_by == 'defendant_name') ? 'selected' : ''; ?>>اسم المدعي عليه</option>
<option value="case_number" <?php echo ($sort_by == 'case_number') ? 'selected' : ''; ?>>رقم القضية</option>
<option value="session_date" <?php echo ($sort_by == 'session_date') ? 'selected' : ''; ?>>تاريخ الجلسة</option>
    </select>
</div>
<div class="filter-control-group">
    <label for="sort_order">الترتيب:</label>
    <select name="sort_order" id="sort_order" onchange="this.form.submit()">
<option value="ASC" <?php echo ($sort_order == 'ASC') ? 'selected' : ''; ?>>تصاعدي</option>
<option value="DESC" <?php echo ($sort_order == 'DESC') ? 'selected' : ''; ?>>تنازلي</option>
    </select>
</div>
    </div>
</form>
    </section>

   <div class="table-responsive">
<table class="cases-table" id="casesTable">
    <thead>
<tr>
    <th>#</th>     
    <th>اسم المدعي</th>
    <th>اسم المدعي عليه</th>
    <th>رقم القضية</th>
    <th>تصنيف القضية</th>
    <th>تاريخ الجلسة</th>
    <th>توقيت الجلسة</th>
    <th>الأيام المتبقية</th>
    <th>الحكم الصادر</th>
    <th>العمليات</th>
</tr>
    </thead>
    <tbody>
<?php
$serial_number = 1; // تهيئة العداد للترقيم التسلسلي
$current_datetime = new DateTime();
$current_date = $current_datetime->format('Y-m-d');
$current_time = $current_datetime->format('H:i:s');

if ($result->num_rows > 0) {
while ($row = $result->fetch_assoc())  {
$days_remaining = "غير محدد";
$status_class = "day-status-passed";
if (!empty($row['session_date'])) {
$session_date_obj = new DateTime($row['session_date']);
$session_date_obj->setTime(0, 0, 0);
$current_date_obj = new DateTime($current_date);
$current_date_obj->setTime(0, 0, 0);
$interval = $current_date_obj->diff($session_date_obj);
$days_remaining_val = (int)$interval->format('%r%a');

if ($days_remaining_val > 0) {
if ($days_remaining_val <= 7) {
$status_class = "day-status-soon";} else {
$status_class = "day-status-ok";
}
$days_remaining = $days_remaining_val . " يوم";
} elseif ($days_remaining_val < 0) {$days_remaining = "انتهت";$status_class = "day-status-passed";} else {
    // اليوم
    $days_remaining = "اليوم";
    $status_class = "day-status-danger";
}
}
echo "<tr>";
echo "<td>" . $serial_number++ . "</td>";

echo "<td>" . htmlspecialchars($row['plaintiff_name']) . "</td>";
echo "<td>" . htmlspecialchars($row['defendant_name']) . "</td>";
echo "<td>" . htmlspecialchars($row['case_number']) . "</td>";
echo "<td>" . htmlspecialchars($row['case_type'] ?? 'غير محدد') . "</td>";
echo "<td class='date-time'>" . htmlspecialchars($row['session_date'] ?? 'غير محدد') . "</td>";
echo "<td class='date-time'>" . htmlspecialchars(substr($row['session_time'], 0, 5) ?? 'غير محدد') . "</td>";
echo "<td class='days-remaining-status " . $status_class . "'>" . htmlspecialchars($days_remaining) . "</td>";

// عمود الحكم الصادر الجديد
echo "<td>";
// تم تعديل منطق هذه الخانة
if (!empty($row['session_date']) && $row['session_date'] < $current_date) {
    if (!empty($row['judgment_status'])) {
        echo htmlspecialchars($row['judgment_status']);
    } else {
        echo "الرجاء تحديث منطوق الحكم";
    }
} elseif (!empty($row['session_date']) && $row['session_date'] === $current_date && !empty($row['session_time']) && $row['session_time'] < $current_time) {
    // الجلسة اليوم وقد مر وقتها
    if (!empty($row['judgment_status'])) {
        echo htmlspecialchars($row['judgment_status']);
    } else {
        echo "الرجاء تحديث منطوق الحكم";
    }
} else {
    echo "قيد النظر";
}
echo "</td>";

echo "<td class='action-btns'>";
echo "<a href='edit_case.php?id=" . htmlspecialchars($row['id']) . "' class='action-btn edit-btn' title='تعديل'><i class='fas fa-edit'></i></a>";
echo "<button class='action-btn delete-btn' title='حذف' data-id='" . htmlspecialchars($row['id']) . "' data-case-number='" . htmlspecialchars($row['case_number']) . "'>
<i class='fas fa-trash-alt'></i>
      </button>";
echo "</td>";
echo "</tr>";
}
} else {
echo "<tr><td colspan='11'>لا توجد قضايا لعرضها.</td></tr>";
}
?>

    <div class="post-table-buttons">
<button class="amazing-button" onclick="location.href='dashboard.php'">
    <i class="fas fa-arrow-right-from-bracket"></i> <span>العودة للوحة التحكم</span>
</button>
    </div>
</main>

    </div>

    <div id="confirmDeleteModal" class="modal">
<div class="modal-content">
    <i class="fas fa-exclamation-triangle modal-icon"></i>
    <h3>تأكيد الحذف</h3>
    <p>هل أنت متأكد أنك تريد حذف القضية رقم: <strong id="caseNumberToDelete"></strong>؟</p>
    <p>ستتم عملية الحذف تلقائياً بعد <span class="countdown-timer" id="countdownTimer">15</span> ثانية.</p>
    <div class="modal-buttons">
<button class="modal-btn confirm-btn" id="confirmDeleteBtn" disabled>
    <i class="fas fa-trash-alt"></i> <span style="color: black;">حذف</span> الآن
</button>

<button class="modal-btn cancel-btn" id="cancelDeleteBtn">
    <i class="fas fa-times-circle"></i> إلغاء
</button>
    </div>
</div>
    </div>


    <button id="themeToggle" class="btn-theme-toggle" title="تبديل الوضع الفاتح/الداكن">
<i class="fas fa-moon moon-icon"></i> 
<i class="fas fa-sun sun-icon"></i>
    </button>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js"></script>
    <script>
document.addEventListener('DOMContentLoaded', function() {
    // Dark Mode Toggle Logic
    const body = document.body;
    const themeToggleBtn = document.getElementById('themeToggle');

    function applyTheme(theme) {
if (theme === 'dark') {
    body.classList.add('dark-mode');
} else {
    body.classList.remove('dark-mode');
}
localStorage.setItem('theme', theme);
    }

    const savedTheme = localStorage.getItem('theme');
    if (savedTheme) {
applyTheme(savedTheme);
    } else {
if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
    applyTheme('dark');
} else {
    applyTheme('light');
}
    }

    themeToggleBtn.addEventListener('click', function() {
const currentTheme = body.classList.contains('dark-mode') ? 'dark' : 'light';
const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
applyTheme(newTheme);
    });

    // Excel Export Logic
    const exportButton = document.getElementById('exportToExcelCases');
    if (exportButton) {
exportButton.addEventListener('click', function() {
    const table = document.getElementById('casesTable');
    const clonedTable = table.cloneNode(true);
    const headerRow = clonedTable.querySelector('thead tr');
    const bodyRows = clonedTable.querySelectorAll('tbody tr');

    // Adjusting for the new "الحكم الصادر" column
    if (headerRow && headerRow.children.length >= 3) { // الآن 10 أعمدة، إزالة آخر 2
headerRow.removeChild(headerRow.lastElementChild); // إزالة 'العمليات'
headerRow.removeChild(headerRow.lastElementChild); // إزالة 'الحكم الصادر'
    }

    bodyRows.forEach(row => {
if (row.children.length >= 3) { // الآن 10 أعمدة، إزالة آخر 2
    row.removeChild(row.lastElementChild); // إزالة 'العمليات' td
    row.removeChild(row.lastElementChild); // إزالة 'الحكم الصادر' td
}
    });

    const ws = XLSX.utils.table_to_sheet(clonedTable);

    const headerStyle = {
font: { bold: true, sz: 12, color: { rgb: "FFFFFF" } },
fill: { fgColor: { rgb: "34495E" } },
alignment: { horizontal: "center", vertical: "center", wrapText: true },
border: {
    top: { style: "thin", color: { rgb: "A0A0A0" } },
    bottom: { style: "thin", color: { rgb: "A0A0A0" } },
    left: { style: "thin", color: { rgb: "A0A0A0" } },
    right: { style: "thin", color: { rgb: "A0A0A0" } }
}
    };

    const cellStyle = {
border: {
    top: { style: "thin", color: { rgb: "D0D0D0" } },
    bottom: { style: "thin", color: { rgb: "D0D0D0" } },
    left: { style: "thin", color: { rgb: "D0D0D0" } },
    right: { style: "thin", color: { rgb: "D0D0D0" } }
},
alignment: { horizontal: "center", vertical: "center", wrapText: false }
    };

    const range = XLSX.utils.decode_range(ws['!ref']);

    for (let R = range.s.r; R <= range.e.r; ++R) {
for (let C = range.s.c; C <= range.e.c; ++C) {
    const cellAddress = XLSX.utils.encode_cell({ r: R, c: C });
    if (!ws[cellAddress]) ws[cellAddress] = { v: '' };

    if (R === 0) {
ws[cellAddress].s = headerStyle;
    } else {
ws[cellAddress].s = cellStyle;
    }
}
    }

    ws['!freeze'] = { xSplit: 0, ySplit: 1, topLeftCell: 'A2', activePane: 'bottomLeft', state: 'frozen' };

    const cols = [];
    const newHeaderCells = clonedTable.querySelector('thead tr').children;

    for (let C = 0; C < newHeaderCells.length; ++C) {
let maxLength = 0;
const headerText = newHeaderCells[C] ? newHeaderCells[C].innerText : '';
maxLength = Math.max(maxLength, headerText.length);

for (let R = range.s.r + 1; R <= range.e.r; ++R) {
    const cellAddress = XLSX.utils.encode_cell({ r: R, c: C });
    const cell = ws[cellAddress];
    if (cell && cell.v) {
const cellText = String(cell.v);
maxLength = Math.max(maxLength, cellText.length);
    }
}
const width = Math.max(10, Math.min(60, maxLength + 8));
cols.push({ wch: width });
    }
    ws['!cols'] = cols;

    ws['!view'] = { rightToLeft: true };

    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "بيانات القضايا");

    const date = new Date();
    const dateStr = date.getFullYear() + "-" +
    String(date.getMonth() + 1).padStart(2, '0') + "-" +
    String(date.getDate()).padStart(2, '0') + "_" +
    String(date.getHours()).padStart(2, '0') + "-" +
    String(date.getMinutes()).padStart(2, '0');
    XLSX.writeFile(wb, `تقرير_القضايا_${dateStr}.xlsx`);
});
    }

    // Modal & Delete Logic
    let deleteCaseId = null;
    let countdownInterval;
    const modal = document.getElementById('confirmDeleteModal');
    const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
    const cancelDeleteBtn = document.getElementById('cancelDeleteBtn');
    const countdownTimerSpan = document.getElementById('countdownTimer');
    const caseNumberToDeleteSpan = document.getElementById('caseNumberToDelete');

    document.querySelectorAll('.delete-btn').forEach(button => {
button.addEventListener('click', function() {
    deleteCaseId = this.dataset.id;
    const caseNumber = this.dataset.caseNumber;
    caseNumberToDeleteSpan.textContent = caseNumber;
    
    modal.classList.add('show');
    
    let timeLeft = 15;
    countdownTimerSpan.textContent = timeLeft;
    confirmDeleteBtn.disabled = true;

    clearInterval(countdownInterval); 

    countdownInterval = setInterval(() => {
timeLeft--;
countdownTimerSpan.textContent = timeLeft;
if (timeLeft <= 0) {
    clearInterval(countdownInterval);
    confirmDeleteBtn.disabled = false;
}
    }, 1000);
});
    });

    cancelDeleteBtn.addEventListener('click', function() {
modal.classList.remove('show');
clearInterval(countdownInterval);
deleteCaseId = null;
    });

    confirmDeleteBtn.addEventListener('click', function() {
if (deleteCaseId) {
    window.location.href = 'delete_case.php?id=' + deleteCaseId;
}
    });

    // JavaScript لعمود "الحكم الصادر"
    // تم إزالة هذا الجزء لأنه لم يعد هناك قائمة منسدلة في cases.php
    /*
    document.querySelectorAll('.judgment-status-select').forEach(selectElement => {
selectElement.addEventListener('change', function() {
    const selectedValue = this.value;
    const caseId = this.dataset.caseId;
    const parentCell = this.parentElement;

    if (selectedValue !== '') {
// استبدال القائمة المنسدلة بنص القيمة المختارة
parentCell.innerHTML = htmlspecialchars(selectedValue);
// هنا يمكنك إضافة كود AJAX لإرسال القيمة إلى قاعدة البيانات
// مثال (يتطلب ملف PHP لمعالجة التحديث):

fetch('update_judgment_status.php', {
    method: 'POST',
    headers: {
'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: `case_id=${caseId}&status=${encodeURIComponent(selectedValue)}`
})
.then(response => response.text())
.then(data => {
    console.log('تم تحديث الحكم:', data);
    // يمكنك عرض رسالة نجاح هنا
})
.catch(error => {
    console.error('خطأ في تحديث الحكم:', error);
    // يمكنك عرض رسالة خطأ هنا
});

    }
});
    });
    */

    // دالة htmlspecialchars بسيطة للاستخدام في JavaScript
    function htmlspecialchars(str) {
var map = {
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;'
};
return str.replace(/[&<>"']/g, function(m) { return map[m]; });
    }

});
    </script>
</body>
</html>

<?php
// cases.php - نهاية الكود PHP (إغلاق الاتصال بقاعدة البيانات)
// تم إضافة تحقق للتأكد من أن $stmt و $conn هما كائنان قبل محاولة إغلاقهما
if (isset($stmt) && $stmt instanceof mysqli_stmt) {
    $stmt->close();
}
if (isset($conn) && $conn->ping()) {
    $conn->close();
}
?>