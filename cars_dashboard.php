<?php
// dbconnect.php يجب أن يكون في نفس المجلد
include 'dbconnect.php';

// متغيرات البحث والفرز والفلترة
$search_query = "";
$sort_by = "owner_name"; // الفرز الافتراضي باسم المالك
$sort_order = "ASC";
$sql_conditions = [];

// معالجة البحث
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_input = trim($_GET['search']);
    $search_terms = explode(' ', $search_input);
    // الحقول التي سيتم البحث فيها في جدول 'cars'
    $fields_to_search = [
        'owner_name', 'owner_id_number', 'car_type', 'car_model',
        'vehicle_category', 'serial_number', 'plate_number',
        'plate_letters_ar', 'plate_letters_en', 'chassis_number', 'car_color' // تم حذف 'vehicle_trim'
    ];

    $term_conditions = [];
    foreach ($search_terms as $term) {
        $term = $conn->real_escape_string($term);
        if (!empty($term)) {
            $individual_field_conditions = [];
            foreach ($fields_to_search as $field) {
                $individual_field_conditions[] = "$field LIKE '%$term%'";
            }
            $term_conditions[] = "(" . implode(" OR ", $individual_field_conditions) . ")";
        }
    }
    if (!empty($term_conditions)) {
        $sql_conditions[] = "(" . implode(" AND ", $term_conditions) . ")";
    }
    $search_query = htmlspecialchars($search_input);
}

// معالجة الفرز
if (isset($_GET['sort_by']) && in_array($_GET['sort_by'], ['id', 'owner_name', 'car_model', 'plate_number', 'serial_number', 'chassis_number', 'created_at', 'license_expiry_date', 'insurance_expiry_date', 'inspection_expiry_date'])) {
    $sort_by = $_GET['sort_by'];
}
if (isset($_GET['sort_order']) && in_array(strtoupper($_GET['sort_order']), ['ASC', 'DESC'])) {
    $sort_order = strtoupper($_GET['sort_order']);
}

// بناء استعلام SQL لجلب جميع البيانات المطلوبة من جدول 'car_db'
// تم حذف 'vehicle_trim' من الاستعلام
$sql = "SELECT id, owner_name, owner_id_number, car_type, car_model, vehicle_category, serial_number, plate_number, plate_letters_ar, plate_letters_en, chassis_number, car_color, license_expiry_date, insurance_expiry_date, inspection_expiry_date FROM car_db";
if (!empty($sql_conditions)) {
    $sql .= " WHERE " . implode(" AND ", $sql_conditions);
}
$sql .= " ORDER BY $sort_by $sort_order";

$result = $conn->query($sql);

if (!$result) {
    die("خطأ في استعلام قاعدة البيانات: " . $conn->error . " | الاستعلام: " . $sql);
}

// Export to Excel Logic - هذا الجزء يجب أن يكون في بداية الملف قبل أي مخرجات HTML
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $where_clauses_export = [];
    $order_by_clause_export = "ORDER BY id DESC";

    $search_query_export = $_GET['search'] ?? '';
    if (!empty($search_query_export)) {
        $search_terms_export = explode(' ', $search_query_export);
        $fields_to_search_export = [
            'owner_name', 'owner_id_number', 'car_type', 'car_model',
            'vehicle_category', 'serial_number', 'plate_number',
            'plate_letters_ar', 'plate_letters_en', 'chassis_number', 'car_color'
        ];
        $term_conditions_export = [];
        foreach ($search_terms_export as $term) {
            $term = $conn->real_escape_string($term);
            if (!empty($term)) {
                $individual_field_conditions_export = [];
                foreach ($fields_to_search_export as $field) {
                    $individual_field_conditions_export[] = "$field LIKE '%$term%'";
                }
                $term_conditions_export[] = "(" . implode(" OR ", $individual_field_conditions_export) . ")";
            }
        }
        if (!empty($term_conditions_export)) {
            $where_clauses_export[] = "(" . implode(" AND ", $term_conditions_export) . ")";
        }
    }

    $sort_by_export = $_GET['sort_by'] ?? 'owner_name';
    $sort_order_export = strtoupper($_GET['sort_order'] ?? 'ASC');
    $allowed_sort_columns_export = ['id', 'owner_name', 'car_model', 'plate_number', 'serial_number', 'chassis_number', 'created_at', 'license_expiry_date', 'insurance_expiry_date', 'inspection_expiry_date'];
    if (in_array($sort_by_export, $allowed_sort_columns_export)) {
        if ($sort_order_export !== 'ASC' && $sort_order_export !== 'DESC') {
            $sort_order_export = 'ASC';
        }
        $order_by_clause_export = "ORDER BY " . $sort_by_export . " " . $sort_order_export;
    }

    // استعلام لجلب البيانات للتصدير
    $sql_export = "SELECT id, owner_name, owner_id_number, car_type, car_model, vehicle_category, serial_number, plate_number, plate_letters_ar, plate_letters_en, chassis_number, car_color, license_expiry_date, insurance_expiry_date, inspection_expiry_date FROM car_db";

    if (!empty($where_clauses_export)) {
        $sql_export .= " WHERE " . implode(" AND ", $where_clauses_export);
    }
    $sql_export .= " " . $order_by_clause_export;

    $result_export = $conn->query($sql_export);

    if ($result_export && $result_export->num_rows > 0) {
        // تعيين رؤوس HTTP لتنزيل ملف CSV (Excel)
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=بيانات-المركبات_' . date('Ymd_His') . '.csv');

        $output = fopen('php://output', 'w'); // فتح مسار الإخراج

        // إضافة UTF-8 BOM لضمان عرض الحروف العربية بشكل صحيح في Excel
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        // رؤوس الأعمدة بالترتيب الجديد
        fputcsv($output, [
            'الرقم',
            'موديل السيارة',
            'رقم اللوحة',
            'أحرف اللوحة (عربي)',
            'أحرف اللوحة (إنجليزي)',
            'اسم المالك',
            'رقم هوية المالك',
            'نوع السيارة',
            'فئة المركبة',
            'الرقم التسلسلي',
            'رقم الشاسيه',
            'لون السيارة',
            'تاريخ انتهاء الترخيص',
            'تاريخ انتهاء التأمين',
            'حالة التأمين',
            'تاريخ انتهاء الفحص',
            'المتبقي على انتهاء الفحص',
            'حالة الفحص'
        ]);

        $row_index_export = 1; // لترقيم الصفوف في Excel
        while ($row_export = $result_export->fetch_assoc()) {
            $current_date_export = new DateTime();

            // حساب حالة التأمين للفحص
            $insurance_status_export = "غير معروف";
            if (!empty($row_export['insurance_expiry_date'])) {
                try {
                    $insurance_date_export = new DateTime($row_export['insurance_expiry_date']);
                    $interval_export = $current_date_export->diff($insurance_date_export);
                    if ($interval_export->invert) {
                        $insurance_status_export = "منتهي";
                    } else {
                        $insurance_status_export = "صالح";
                    }
                } catch (Exception $e) {
                    $insurance_status_export = "خطأ في التاريخ";
                }
            }

            // حساب حالة الفحص والمتبقي للفحص
            $inspection_remaining_days_export = "غير محدد";
            $inspection_status_export = "غير محدد";
            if (empty($row_export['inspection_expiry_date']) || $row_export['inspection_expiry_date'] === '0000-00-00') {
                $row_export['inspection_expiry_date'] = "لا يوجد حتى الآن فحص لتلك السيارة";
                $inspection_remaining_days_export = "غير محدد";
                $inspection_status_export = "غير محدد";
            } else {
                try {
                    $inspection_date_export = new DateTime($row_export['inspection_expiry_date']);
                    $interval_export = $current_date_export->diff($inspection_date_export);
                    $remaining_days_export = $interval_export->days;

                    if ($interval_export->invert) {
                        $inspection_remaining_days_export = "منتهي (" . abs($remaining_days_export) . " يوم)";
                        $inspection_status_export = "منتهي";
                    } else {
                        $inspection_remaining_days_export = $remaining_days_export . " يوم";
                        if ($remaining_days_export <= 30) {
                            $inspection_status_export = "قرب الانتهاء";
                        } else {
                            $inspection_status_export = "صالح";
                        }
                    }
                } catch (Exception $e) {
                    $inspection_remaining_days_export = "خطأ في التاريخ";
                    $inspection_status_export = "خطأ";
                }
            }

            // إضافة صف البيانات بالترتيب الجديد
            fputcsv($output, [
                $row_index_export++, // الرقم التسلسلي للصف
                $row_export['car_model'],
                $row_export['plate_number'],
                $row_export['plate_letters_ar'],
                $row_export['plate_letters_en'],
                $row_export['owner_name'],
                $row_export['owner_id_number'],
                $row_export['car_type'],
                $row_export['vehicle_category'],
                $row_export['serial_number'],
                $row_export['chassis_number'],
                $row_export['car_color'],
                $row_export['license_expiry_date'],
                $row_export['insurance_expiry_date'],
                $insurance_status_export,
                $row_export['inspection_expiry_date'],
                $inspection_remaining_days_export,
                $inspection_status_export
            ]);
        }

        fclose($output); // إغلاق مسار الإخراج
        exit(); // إيقاف تنفيذ السكريبت بعد التنزيل
    } else {
        $_SESSION['error_message'] = "لا توجد بيانات مركبات لتصديرها بالمعايير المحددة.";
        // إعادة توجيه لتجنب مشاكل الرؤوس بعد محاولة التصدير الفاشلة
        header('Location: cars_dashboard.php');
        exit();
    }
}

// الحصول على التاريخ الحالي
$current_date = new DateTime();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المركبات</title>
     <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=IBM+Plex+Sans+Arabic:wght@400;600&display=swap" rel="stylesheet">

    <style>
  /* تعريف المتغيرات للألوان */
:root {
    --primary-color: #007bff; /* أزرق أساسي جديد */
    --secondary-color: #6c757d; /* رمادي ثانوي */
    --accent-color: #28a745; /* أخضر للإضافة/النجاح */
    --danger-color: #dc3545; /* أحمر للخطر */
    --info-color: #17a2b8; /* أزرق معلومات */
    --warning-color: #ffc107; /* أصفر تحذير */

    --bg-color-light: #f4f7f6; /* خلفية فاتحة جداً */
    --text-color-light: #343a40; /* نص داكن */
    --container-bg-light: #ffffff; /* خلفية الحاويات بيضاء */
    --header-color-light: #212529; /* لون الهيدر داكن جداً */
    --border-color-light: #e0e6e9; /* حدود فاتحة وناعمة */
    --input-border-light: #ced4da;
    --input-focus-border-light: var(--primary-color);
    --input-focus-shadow-light: rgba(0, 123, 255, 0.25);
    --shadow-color-light: rgba(0, 0, 0, 0.08); /* ظل خفيف */
    --table-header-bg-light: var(--primary-color); /* أزرق أساسي لرؤوس الجداول */
    --table-header-text-light: #ffffff;
    --table-row-bg-light: #ffffff;
    --table-row-border-light: #f0f3f5; /* حدود الصفوف أخف */
    --table-row-hover-bg-light: #e6f7ff; /* أزرق فاتح جداً عند التحويم */
    --highlight-bg-light: #d4edda; /* أخضر فاتح للتمييز */
    --highlight-border-light: #28a745;
    --highlight-shadow-light: rgba(40, 167, 69, 0.3);

    /* ألوان الأزرار الجديدة */
    --btn-primary-bg-light: var(--accent-color); /* أخضر للإضافة */
    --btn-primary-hover-light: #218838;
    --btn-driver-forms-bg-light: var(--warning-color); /* أصفر / برتقالي للاستمارات */
    --btn-driver-forms-hover-light: #e0a800;
    --btn-export-bg-light: var(--info-color); /* أزرق سماوي للتصدير */
    --btn-export-hover-light: #138496;
    --btn-search-bg-light: var(--primary-color); /* أزرق للبحث */
    --btn-search-hover-light: #0056b3;
    --action-edit-bg-light: var(--info-color); /* أزرق سماوي للتعديل */
    --action-edit-hover-light: #138496;
    --action-delete-bg-light: var(--danger-color); /* أحمر للحذف */
    --action-delete-hover-light: #c82333;
    --action-view-bg-light: var(--secondary-color); /* رمادي للعرض */
    --action-view-hover-light: #5a6268;
    --amazing-button-gradient-start-light: var(--primary-color);
    --amazing-button-gradient-end-light: #00bcd4; /* لون مكمل للأزرق */
    --amazing-button-hover-gradient-start-light: #0056b3;
    --amazing-button-hover-gradient-end-light: #0097a7;
    --search-section-bg-light: #ffffff; /* خلفية قسم البحث بيضاء */
    --sort-select-bg-light: #ffffff;
    --sort-btn-color-light: var(--primary-color);
    --sort-btn-hover-color-light: #0056b3;
    --label-color-light: #6c757d; /* لون لافتات البحث والفرز */
    --btn-back-to-dashboard-bg-light: #52528c; /* لون بنفسجي/أزرق داكن */
    --btn-back-to-dashboard-hover-light: #41416B;
}

/* الوضع الداكن */
body.dark-mode {
    --primary-color: #64b5f6; /* أزرق فاتح للوضع الداكن */
    --secondary-color: #adb5bd; /* رمادي فاتح */
    --accent-color: #66bb6a; /* أخضر فاتح */
    --danger-color: #ef5350; /* أحمر فاتح */
    --info-color: #4dd0e1; /* أزرق سماوي فاتح */
    --warning-color: #ffeb3b; /* أصفر فاتح */

    --bg-color: #2c3e50; /* خلفية داكنة جداً */
    --text-color: #ecf0f1; /* نص فاتح */
    --container-bg: #34495e; /* خلفية الحاويات داكنة */
    --header-color: #ecf0f1;
    --border-color: #4a627a;
    --input-border: #5e738c;
    --input-focus-border: var(--primary-color);
    --input-focus-shadow: rgba(100, 181, 246, 0.3);
    --shadow-color: rgba(0, 0, 0, 0.3);
    --table-header-bg: #2980b9; /* أزرق داكن لرؤوس الجداول */
    --table-header-text: #ffffff;
    --table-row-bg: #3c546c;
    --table-row-border: #4a627a;
    --table-row-hover-bg: #4a627a; /* أزرق داكن عند التحويم */
    --highlight-bg: #388e3c;
    --highlight-border: #2e7d32;
    --highlight-shadow: rgba(56, 142, 60, 0.4);

    --btn-primary-bg: #4CAF50;
    --btn-primary-hover: #43A047;
    --btn-driver-forms-bg: #FFC107;
    --btn-driver-forms-hover: #FFB300;
    --btn-export-bg: #00BCD4;
    --btn-export-hover: #00ACC1;
    --btn-search-bg: #2196F3;
    --btn-search-hover: #1976D2;
    --action-edit-bg: #00BCD4;
    --action-edit-hover: #00ACC1;
    --action-delete-bg: #F44336;
    --action-delete-hover: #D32F2F;
    --action-view-bg: #9E9E9E;
    --action-view-hover: #757575;
    --amazing-button-gradient-start: #2196F3;
    --amazing-button-gradient-end: #00BCD4;
    --amazing-button-hover-gradient-start: #1976D2;
    --amazing-button-hover-gradient-end: #00ACC1;
    --search-section-bg: #34495e;
    --sort-select-bg: #4a627a;
    --sort-btn-color: var(--primary-color);
    --sort-btn-hover-color: #1976D2;
    --label-color: #bdc3c7;
    --btn-back-to-dashboard-bg: #8c8cd9; /* لون بنفسجي/أزرق فاتح للوضع الداكن */
    --btn-back-to-dashboard-hover: #7a7acf;
}

/* الوضع الفاتح - القيم الافتراضية */
body.light-mode {
    --bg-color: var(--bg-color-light);
    --text-color: var(--text-color-light);
    --container-bg: var(--container-bg-light);
    --header-color: var(--header-color-light);
    --border-color: var(--border-color-light);
    --input-border: var(--input-border-light);
    --input-focus-border: var(--input-focus-border-light);
    --input-focus-shadow: var(--input-focus-shadow-light);
    --shadow-color: var(--shadow-color-light);
    --table-header-bg: var(--table-header-bg-light);
    --table-header-text: var(--table-header-text-light);
    --table-row-bg: var(--table-row-bg-light);
    --table-row-border: var(--table-row-border-light);
    --table-row-hover-bg: var(--table-row-hover-bg-light);
    --highlight-bg: var(--highlight-bg-light);
    --highlight-border: var(--highlight-border-light);
    --highlight-shadow: var(--highlight-shadow-light);
    --btn-primary-bg: var(--btn-primary-bg-light);
    --btn-primary-hover: var(--btn-primary-hover-light);
    --btn-driver-forms-bg: var(--btn-driver-forms-bg-light);
    --btn-driver-forms-hover: var(--btn-driver-forms-hover-light);
    --btn-export-bg: var(--btn-export-bg-light);
    --btn-export-hover: var(--btn-export-hover-light);
    --btn-search-bg: var(--btn-search-bg-light);
    --btn-search-hover: var(--btn-search-hover-light);
    --action-edit-bg: var(--action-edit-bg-light);
    --action-edit-hover: var(--action-edit-hover-light);
    --action-delete-bg: var(--action-delete-bg-light);
    --action-delete-hover: var(--action-delete-hover-light);
    --action-view-bg: var(--action-view-bg-light);
    --action-view-hover: var(--action-view-hover-light);
    --amazing-button-gradient-start: var(--amazing-button-gradient-start-light);
    --amazing-button-gradient-end: var(--amazing-button-gradient-end-light);
    --amazing-button-hover-gradient-start: var(--amazing-button-hover-gradient-start-light);
    --amazing-button-hover-gradient-end: var(--amazing-button-hover-gradient-end-light);
    --search-section-bg: var(--search-section-bg-light);
    --sort-select-bg: var(--sort-select-bg-light);
    --sort-btn-color: var(--sort-btn-color-light);
    --sort-btn-hover-color: var(--sort-btn-hover-color-light);
    --label-color: var(--label-color-light);
    --btn-back-to-dashboard-bg: var(--btn-back-to-dashboard-bg-light);
    --btn-back-to-dashboard-hover: var(--btn-back-to-dashboard-hover-light);
}

/* الأنماط العامة */
body {
    font-family: 'Cairo', 'IBM Plex Sans Arabic', sans-serif;
    margin: 0;
    padding: 0;
    background-color: var(--bg-color);
    color: var(--text-color);
    direction: rtl;
    text-align: right;
    line-height: 1.6;
    transition: background-color 0.3s ease, color 0.3s ease;
}

.container {
    max-width: 1700px; /* زيادة العرض لاستيعاب الأعمدة الجديدة بجمالية */
    margin: 30px auto;
    background-color: var(--container-bg);
    padding: 30px;
    border-radius: 15px; /* زوايا أكثر دائرية */
    box-shadow: 0 12px 40px var(--shadow-color); /* ظل أكبر وأعمق */
    transition: background-color 0.3s ease, box-shadow 0.3s ease;
}

/* رأس الصفحة والأزرار */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 35px; /* زيادة المسافة */
    padding-bottom: 25px; /* زيادة البادينغ */
    border-bottom: 2px solid var(--border-color);
    flex-wrap: wrap;
    gap: 20px; /* زيادة التباعد بين العناصر */
    transition: border-color 0.3s ease;
}

.page-header h1 {
    color: var(--header-color);
    font-size: 2.8em; /* حجم أكبر للعنوان */
    margin: 0;
    display: flex;
    align-items: center;
    gap: 15px;
    flex-grow: 1;
    font-weight: 700; /* خط سميك */
    transition: color 0.3s ease;
}

.page-header h1 .fas {
    color: var(--primary-color); /* لون أيقونة مطابق لرأس الجدول الجديد */
    font-size: 1.1em;
    transition: color 0.3s ease;
}

.header-buttons {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    margin-top: 10px;
    justify-content: flex-end; /* لمحاذاة الأزرار لليمين */
}

.btn {
    padding: 14px 28px; /* زيادة حجم الأزرار */
    border: none;
    border-radius: 10px; /* زوايا أكثر دائرية للأزرار */
    cursor: pointer;
    font-size: 1.1em;
    font-weight: 600; /* خط سميك للأزرار */
    transition: all 0.3s ease; /* انتقال سلس لجميع الخصائص */
    display: inline-flex;
    align-items: center;
    gap: 10px; /* تباعد أكبر بين النص والأيقونة */
    text-decoration: none;
    color: white;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.15); /* ظل أنيق */
    position: relative;
    overflow: hidden;
    z-index: 1;
}

.btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(120deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.0) 50%, rgba(255,255,255,0.1) 100%);
    transform: skewX(-30deg) translateX(-100%);
    transition: transform 0.6s ease;
    z-index: -1;
}

.btn:hover::before {
    transform: skewX(-30deg) translateX(100%);
}

.btn:hover {
    transform: translateY(-5px); /* تأثير رفع لطيف ومميز */
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
    filter: brightness(1.1); /* إضاءة خفيفة عند التحويم */
}

.btn-primary {
    background-color: var(--btn-primary-bg);
}
.btn-driver-forms {
    background-color: var(--btn-driver-forms-bg);
}
.btn-export {
    background-color: var(--btn-export-bg);
}
.btn-search {
    background-color: var(--btn-search-bg);
    padding: 14px 25px; /* ليتناسق مع حجم أزرار الهيدر */
}

/* نمط زر العودة للوحة التحكم */
.btn-back-to-dashboard {
    background-color: var(--btn-back-to-dashboard-bg);
}
.btn-back-to-dashboard:hover {
    background-color: var(--btn-back-to-dashboard-hover);
}


/* قسم البحث والفرز */
.search-sort-section {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-bottom: 35px;
    flex-wrap: wrap;
    gap: 25px; /* زيادة التباعد */
    padding: 25px;
    background-color: var(--search-section-bg);
    border-radius: 15px;
    box-shadow: inset 0 2px 8px var(--shadow-color); /* ظل داخلي أكثر بروزاً */
    transition: background-color 0.3s ease, box-shadow 0.3s ease;
    border: 1px solid var(--border-color); /* حدود خفيفة */
}

.search-form {
    display: flex;
    flex-grow: 1;
    flex-wrap: wrap;
    gap: 20px;
    justify-content: space-between;
    align-items: flex-end;
}

.search-form-group {
    display: flex;
    align-items: center;
    gap: 15px;
    flex-grow: 1;
    max-width: 600px; /* لضمان عدم تمدد حقل البحث كثيراً */
}

.search-input-group {
    position: relative;
    flex-grow: 1;
}

.search-input-group input {
    width: 100%;
    padding: 15px 50px 15px 20px; /* زيادة حجم البادينغ وإضافة مساحة للأيقونة */
    border: 1px solid var(--input-border);
    border-radius: 12px;
    font-size: 1.05em;
    box-sizing: border-box;
    background-color: var(--container-bg);
    color: var(--text-color);
    transition: border-color 0.3s ease, box-shadow 0.3s ease, background-color 0.3s ease, color 0.3s ease;
}

.search-input-group input:focus {
    border-color: var(--input-focus-border);
    box-shadow: 0 0 0 5px var(--input-focus-shadow); /* ظل تركيز أجمل وأوسع */
    outline: none;
}

.search-input-group .search-icon {
    position: absolute;
    left: 20px; /* الأيقونة على اليسار ليتناسب مع RTL */
    top: 50%;
    transform: translateY(-50%);
    color: var(--label-color);
    transition: color 0.3s ease;
    font-size: 1.2em;
}

.filter-control-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
    align-items: flex-start;
}

.filter-control-group label {
    font-weight: 600;
    color: var(--label-color);
    font-size: 1em;
    transition: color 0.3s ease;
}

.sort-controls {
    display: flex;
    gap: 15px;
    align-items: flex-end;
}
.sort-controls select {
    padding: 12px 20px; /* بادينغ أفضل للقائمة المنسدلة */
    border: 1px solid var(--input-border);
    border-radius: 12px;
    font-size: 1.0em;
    cursor: pointer;
    background-color: var(--sort-select-bg);
    color: var(--text-color);
    transition: border-color 0.3s ease, background-color 0.3s ease, color 0.3s ease;
    min-width: 180px;
    appearance: none; /* إزالة مظهر المتصفح الافتراضي */
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%236c757d'%3E%3Cpath d='M7 10l5 5 5-5z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: left 15px center; /* أيقونة السهم لليسار */
    background-size: 1em;
}
.sort-controls select:focus {
    border-color: var(--input-focus-border);
    box-shadow: 0 0 0 4px var(--input-focus-shadow);
    outline: none;
}
.sort-controls button {
    background: none;
    border: none;
    cursor: pointer;
    font-size: 1.5em; /* أيقونة أكبر قليلاً */
    color: var(--sort-btn-color);
    transition: color 0.2s ease, transform 0.2s ease;
    padding: 0;
    line-height: 1;
}
.sort-controls button:hover {
    color: var(--sort-btn-hover-color);
    transform: scale(1.15);
}

/* أنماط الجدول */
.table-responsive {
    overflow-x: auto;
    border-radius: 18px; /* زوايا مستديرة أكثر وضوحاً */
    box-shadow: 0 15px 45px var(--shadow-color); /* ظل أكبر وأجمل */
    background-color: var(--container-bg);
    border: 1px solid var(--border-color);
    transition: background-color 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
    height: 607px;
}
.owners-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0 15px; /* زيادة المسافة بين الصفوف */
    background-color: var(--container-bg);
    min-width: 2000px; /* زيادة الحد الأدنى للعرض لاستيعاب الأعمدة الجديدة بوضوح */
    transition: background-color 0.3s ease;
}
.owners-table thead th {
    background-color: var(--table-header-bg);
    color: var(--table-header-text);
    font-weight: 700; /* خط سميك لرؤوس الأعمدة */
    padding: 22px 18px; /* بادينغ أكبر */
    text-align: center;
    border: none;
    position: sticky; /* جعل رأس الجدول ثابتًا */
    top: 0; /* تثبيته في الأعلى */
    z-index: 10;
    font-size: 1.15em;
    transition: background-color 0.3s ease, color 0.3s ease;
    letter-spacing: 0.5px; /* تباعد خفيف بين الحروف */
}
.owners-table thead tr:first-child th:first-child {
    border-top-right-radius: 15px;
}
.owners-table thead tr:first-child th:last-child {
    border-top-left-radius: 15px;
}
.owners-table tbody td {
    padding: 20px 18px; /* بادينغ أكبر لخلايا البيانات */
    text-align: center;
    background-color: var(--table-row-bg);
    border: 1px solid var(--table-row-border);
    border-top: none;
    border-bottom: none;
    font-size: 1em;
    color: var(--text-color);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease;
}
.owners-table tbody td:first-child {
    border-right: 1px solid var(--table-row-border);
    border-top-right-radius: 12px;
    border-bottom-right-radius: 12px;
}
.owners-table tbody td:last-child {
    border-left: 1px solid var(--table-row-border);
    border-top-left-radius: 12px;
    border-bottom-left-radius: 12px;
}
.owners-table tbody tr {
    transition: transform 0.25s ease-in-out, box-shadow 0.25s ease-in-out, background-color 0.25s ease;
    box-shadow: 0 4px 12px var(--shadow-color); /* ظل للصفوف */
    margin-bottom: 15px; /* مسافة بين الصفوف المرئية */
    display: table-row;
    opacity: 0; /* للبدء بتأثير الظهور */
    animation: fadeInRow 0.5s ease-out forwards;
    cursor: pointer; /* لإظهار أن الصف قابل للنقر */
}
.owners-table tbody tr:hover {
    transform: translateY(-3px); /* تأثير رفع لطيف عند التحويم */
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
    background-color: var(--table-row-hover-bg);
}
.owners-table tbody tr:nth-child(even) {
    /* يمكنك إضافة نمط للصفوف الزوجية هنا إذا أردت */
}

/* تأثير ظهور الصفوف */
@keyframes fadeInRow {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
.owners-table tbody tr {
    animation-delay: calc(var(--animation-order) * 0.05s); /* تأخير بسيط لكل صف */
}


/* أزرار الإجراءات داخل الجدول */
.action-buttons {
    display: flex;
    gap: 8px; /* تقليل التباعد بين الأزرار */
    justify-content: center;
}

.action-buttons .btn {
    padding: 10px 15px; /* تقليل حجم أزرار الإجراءات */
    font-size: 0.9em;
    border-radius: 8px;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
}

.action-buttons .btn .fas {
    font-size: 1.1em;
}

.btn-edit {
    background-color: var(--action-edit-bg);
}
.btn-delete {
    background-color: var(--action-delete-bg);
}
.btn-view {
    background-color: var(--action-view-bg);
}

.btn-edit:hover { background-color: var(--action-edit-hover); }
.btn-delete:hover { background-color: var(--action-delete-hover); }
.btn-view:hover { background-color: var(--action-view-hover); }

/* الرسائل (مثل لا توجد بيانات) */
.no-data-message {
    text-align: center;
    padding: 30px;
    font-size: 1.3em;
    color: var(--secondary-color);
    background-color: var(--container-bg);
    border-radius: 15px;
    box-shadow: 0 8px 25px var(--shadow-color);
    margin-top: 30px;
    transition: background-color 0.3s ease, color 0.3s ease, box-shadow 0.3s ease;
}
.no-data-message .fas {
    color: var(--warning-color);
    margin-left: 10px;
    font-size: 1.2em;
}

/* تبديل الوضع الداكن/الفاتح */
.theme-toggle-button {
    background: none;
    border: none;
    font-size: 2em;
    cursor: pointer;
    color: var(--text-color);
    transition: color 0.3s ease, transform 0.2s ease;
    margin-right: 15px;
}

.theme-toggle-button:hover {
    transform: scale(1.1);
    color: var(--primary-color);
}

.status-valid {
    color: var(--accent-color); /* أخضر */
    font-weight: bold;
}

.status-expired {
    color: var(--danger-color); /* أحمر */
    font-weight: bold;
}
    </style>
</head>
<body class="light-mode">
    <div class="container">
        <div class="page-header">
            <h1>
            <img src="images/logotn.png" alt="  " style="height: 85px; vertical-align: middle; margin-left: 10px;">    
             قسم المركبات</h1>
            <div class="header-buttons">
                <button class="theme-toggle-button" onclick="toggleTheme()">
                    <i class="fas fa-moon" id="theme-icon"></i>
                </button>
                <a href="add_car.php" class="btn btn-primary">
                    <i class="fas fa-plus-circle"></i> إضافة مركبة جديدة
                </a>
                <a href="driver_forms.php" class="btn btn-driver-forms">
                    <i class="fas fa-file-alt"></i> استمارات السائقين
                </a>
               
                 <a href="dashboard.php" class="btn btn-back-to-dashboard">
        <i class="fas fa-arrow-right"></i> العودة للوحة التحكم
    </a>
             <!--   <button class="btn btn-export" id="exportToExcelCars"><i class="fas fa-file-excel"></i> تصدير لتقرير Excel</button>
-->  </div>
        </div>

        <div class="search-sort-section">
            <form method="GET" action="" class="search-form">
                <div class="search-form-group">
                    <label for="search_input">بحث:</label>
                    <div class="search-input-group">
                        <input type="text" id="search_input" name="search" placeholder="ابحث باسم المالك، رقم اللوحة، الشاسيه..." value="<?php echo $search_query; ?>">
                        <i class="fas fa-search search-icon"></i>
                    </div>
                    <button type="submit" class="btn btn-search">بحث</button>
                </div>
                <div class="sort-controls">
                    <div class="filter-control-group">
                        <label for="sort_by">الفرز حسب:</label>
                        <select name="sort_by" id="sort_by" onchange="this.form.submit()">
                            <option value="owner_name" <?php if ($sort_by == 'owner_name') echo 'selected'; ?>>اسم المالك</option>
                            <option value="car_model" <?php if ($sort_by == 'car_model') echo 'selected'; ?>>موديل السيارة</option>
                            <option value="plate_number" <?php if ($sort_by == 'plate_number') echo 'selected'; ?>>رقم اللوحة</option>
                            <option value="serial_number" <?php if ($sort_by == 'serial_number') echo 'selected'; ?>>الرقم التسلسلي</option>
                            <option value="chassis_number" <?php if ($sort_by == 'chassis_number') echo 'selected'; ?>>رقم الشاسيه</option>
                            <option value="license_expiry_date" <?php if ($sort_by == 'license_expiry_date') echo 'selected'; ?>>تاريخ انتهاء الترخيص</option>
                            <option value="insurance_expiry_date" <?php if ($sort_by == 'insurance_expiry_date') echo 'selected'; ?>>تاريخ انتهاء التأمين</option>
                            <option value="inspection_expiry_date" <?php if ($sort_by == 'inspection_expiry_date') echo 'selected'; ?>>تاريخ انتهاء الفحص</option>
                            <option value="created_at" <?php if ($sort_by == 'created_at') echo 'selected'; ?>>تاريخ الإضافة</option>
                        </select>
                    </div>
                    <div class="filter-control-group">
                        <label for="sort_order">الترتيب:</label>
                        <button type="submit" name="sort_order" value="<?php echo ($sort_order == 'ASC') ? 'DESC' : 'ASC'; ?>" title="تغيير ترتيب الفرز">
                            <?php if ($sort_order == 'ASC') : ?>
                                <i class="fas fa-sort-alpha-up"></i>
                            <?php else : ?>
                                <i class="fas fa-sort-alpha-down-alt"></i>
                            <?php endif; ?>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <?php if ($result->num_rows > 0) : ?>
            <div class="table-responsive">
                <table class="owners-table" id="ownersTable">
                    <thead>
                        <tr>
                            <th>الرقم</th>
                            <th>موديل السيارة</th>
                            <th>رقم اللوحة</th>
                            <th>أحرف اللوحة (عربي)</th>
                            <th>أحرف اللوحة (إنجليزي)</th>
                            <th>اسم المالك</th>
                            <th>رقم هوية المالك</th>
                            <th>نوع السيارة</th>
                            <th>فئة المركبة</th>
                            <th>الرقم التسلسلي</th>
                            <th>رقم الشاسيه</th>
                            <th>لون السيارة</th>
                            <th>تاريخ انتهاء الترخيص</th>
                            <th>تاريخ انتهاء التأمين</th>
                            <th>حالة التأمين</th>
                            <th>تاريخ انتهاء الفحص</th>
                            <th>المتبقي على انتهاء الفحص</th>
                            <th>حالة الفحص</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $row_index = 1; // بدأ الترقيم من 1 ?>
                        <?php while ($row = $result->fetch_assoc()) : ?>
                            <tr style="--animation-order: <?php echo $row_index; ?>;" onclick="viewCarDetails(<?php echo $row['id']; ?>, event);">
                                <td><?php echo $row_index++; ?></td> <!-- عرض رقم الصف المتسلسل -->
                                <td><?php echo htmlspecialchars($row['car_model']); ?></td>
                                <td><?php echo htmlspecialchars($row['plate_number']); ?></td>
                                <td><?php echo htmlspecialchars($row['plate_letters_ar']); ?></td>
                                <td><?php echo htmlspecialchars($row['plate_letters_en']); ?></td>
                                <td><?php echo htmlspecialchars($row['owner_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['owner_id_number']); ?></td>
                                <td><?php echo htmlspecialchars($row['car_type']); ?></td>
                                <td><?php echo htmlspecialchars($row['vehicle_category']); ?></td>
                                <td><?php echo htmlspecialchars($row['serial_number']); ?></td>
                                <td><?php echo htmlspecialchars($row['chassis_number']); ?></td>
                                <td><?php echo htmlspecialchars($row['car_color']); ?></td>
                                <td><?php echo htmlspecialchars($row['license_expiry_date']); ?></td>
                                <td><?php echo htmlspecialchars($row['insurance_expiry_date']); ?></td>
                                <?php
                                $insurance_status = "غير معروف";
                                if (!empty($row['insurance_expiry_date'])) {
                                    try {
                                        $insurance_date = new DateTime($row['insurance_expiry_date']);
                                        $interval = $current_date->diff($insurance_date);
                                        if ($interval->invert) { // التاريخ في الماضي
                                            $insurance_status = "<span class='status-expired'>منتهي</span>";
                                        } else {
                                            $insurance_status = "<span class='status-valid'>صالح</span>";
                                        }
                                    } catch (Exception $e) {
                                        $insurance_status = "خطأ في التاريخ";
                                    }
                                }
                                ?>
                                <td><?php echo $insurance_status; ?></td>
                                <?php
                                $inspection_expiry_display = htmlspecialchars($row['inspection_expiry_date']);
                                $inspection_remaining_days = "غير محدد";
                                $inspection_status = "غير محدد";

                                if (empty($row['inspection_expiry_date']) || $row['inspection_expiry_date'] === '0000-00-00') {
                                    $inspection_expiry_display = "لا يوجد حتى الآن فحص لتلك السيارة";
                                    $inspection_remaining_days = "غير محدد";
                                    $inspection_status = "غير محدد";
                                } else {
                                    try {
                                        $inspection_date = new DateTime($row['inspection_expiry_date']);
                                        $interval = $current_date->diff($inspection_date);
                                        $remaining_days = $interval->days;

                                        if ($interval->invert) { // التاريخ في الماضي
                                            $inspection_remaining_days = "منتهي (" . abs($remaining_days) . " يوم)";
                                            $inspection_status = "<span class='status-expired'>منتهي</span>";
                                        } else {
                                            $inspection_remaining_days = $remaining_days . " يوم";
                                            if ($remaining_days <= 30) {
                                                $inspection_status = "<span class='status-expired'>قرب الانتهاء</span>";
                                            } else {
                                                $inspection_status = "<span class='status-valid'>صالح</span>";
                                            }
                                        }
                                    } catch (Exception $e) {
                                        $inspection_remaining_days = "خطأ في التاريخ";
                                        $inspection_status = "خطأ";
                                    }
                                }
                                ?>
                                <td><?php echo $inspection_expiry_display; ?></td>
                                <td><?php echo $inspection_remaining_days; ?></td>
                                <td><?php echo $inspection_status; ?></td>
                                <td class="action-buttons">
                                    <a href="view_car.php?id=<?php echo $row['id']; ?>" class="btn btn-view" title="عرض التفاصيل" onclick="event.stopPropagation();">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="edit_car.php?id=<?php echo $row['id']; ?>" class="btn btn-edit" title="تعديل" onclick="event.stopPropagation();">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="delete_car.php?id=<?php echo $row['id']; ?>" class="btn btn-delete" onclick="event.stopPropagation(); return confirm('هل أنت متأكد أنك تريد حذف هذه المركبة؟');" title="حذف">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else : ?>
            <p class="no-data-message"><i class="fas fa-info-circle"></i> لا توجد بيانات مركبات لعرضها.</p>
        <?php endif; ?>

    </div>

    <script>
        // دالة لتوجيه المستخدم لصفحة تفاصيل السيارة عند النقر على الصف
        function viewCarDetails(carId, event) {
            // التحقق مما إذا كان النقر قد حدث على أحد أزرار الإجراءات
            // إذا كان كذلك، فإن event.stopPropagation() في الأزرار سيمنع هذا الجزء من الكود من التنفيذ
            if (event.target.closest('.action-buttons')) {
                return; // لا تفعل شيئًا إذا تم النقر على زر الإجراءات
            }
            window.location.href = 'view_car.php?id=' + carId;
        }

        // Excel Export Logic
        const exportButton = document.getElementById('exportToExcelCars');
        if (exportButton) {
            exportButton.addEventListener('click', function() {
                // إعادة توجيه مع إضافة معلمة export=excel
                window.location.href = 'cars_dashboard.php?export=excel' + 
                                       '&search=<?php echo urlencode($search_query); ?>' +
                                       '&sort_by=<?php echo urlencode($sort_by); ?>' +
                                       '&sort_order=<?php echo urlencode($sort_order); ?>';
            });
        }

        // Dark/Light Mode Toggle
        const themeToggleButton = document.getElementById('theme-icon');

        function setTheme(theme) {
            document.body.className = theme + '-mode';
            localStorage.setItem('theme', theme);
            if (theme === 'dark') {
                themeToggleButton.classList.remove('fa-moon');
                themeToggleButton.classList.add('fa-sun');
                themeToggleButton.title = 'الوضع الفاتح';
            } else {
                themeToggleButton.classList.remove('fa-sun');
                themeToggleButton.classList.add('fa-moon');
                themeToggleButton.title = 'الوضع الداكن';
            }
        }

        function toggleTheme() {
            const currentTheme = localStorage.getItem('theme') || 'light';
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            setTheme(newTheme);
        }

        // Apply theme on load
        document.addEventListener('DOMContentLoaded', () => {
            const savedTheme = localStorage.getItem('theme') || 'light';
            setTheme(savedTheme);
        });
    </script>
</body>
</html>
