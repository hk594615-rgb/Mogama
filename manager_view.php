<?php
// manager_view.php - صفحة المدير لعرض سجلات الحضور والانصراف
session_start();
require_once 'dbconnect.php';

// التحقق من تسجيل الدخول ودور المستخدم
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// متغيرات البحث والفرز والتصفية
$employee_ids_filter = $_GET['employee_ids'] ?? [];
$start_date_filter = $_GET['start_date'] ?? '';
$end_date_filter = $_GET['end_date'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'submission_date';
$sort_order = $_GET['sort_order'] ?? 'DESC';

// تحويل employee_ids_filter إلى مصفوفة إذا كان قيمة واحدة
if (!is_array($employee_ids_filter) && !empty($employee_ids_filter)) {
    $employee_ids_filter = [$employee_ids_filter];
}

// قائمة الأعمدة المسموح بها للفرز لمنع حقن SQL
$allowed_sort_columns = ['submission_date', 'start_time', 'end_time', 'full_name'];
if (!in_array($sort_by, $allowed_sort_columns)) {
    $sort_by = 'submission_date';
}
$sort_order = strtoupper($sort_order) === 'ASC' ? 'ASC' : 'DESC';

// جلب قائمة بجميع الموظفين لعرضها في القائمة المنسدلة
$employees = [];
$sql_employees = "SELECT id, full_name FROM employees ORDER BY full_name ASC";
$result_employees = $conn->query($sql_employees);
if ($result_employees) {
    while ($row = $result_employees->fetch_assoc()) {
        $employees[] = $row;
    }
}

// بناء استعلام SQL بشكل ديناميكي
$sql = "
    SELECT
        ar.submission_date,
        ar.start_time,
        ar.end_time,
        ar.start_latitude,
        ar.start_longitude,
        ar.end_latitude,
        ar.end_longitude,
        e.full_name
    FROM attendance_records ar
    JOIN employees e ON ar.employee_id = e.id
    WHERE 1=1
";

$params = [];
$types = '';

if (!empty($employee_ids_filter)) {
    $placeholders = implode(',', array_fill(0, count($employee_ids_filter), '?'));
    $sql .= " AND ar.employee_id IN ($placeholders)";
    $params = array_merge($params, $employee_ids_filter);
    $types .= str_repeat('i', count($employee_ids_filter));
}

if (!empty($start_date_filter)) {
    $sql .= " AND ar.submission_date >= ?";
    $params[] = $start_date_filter;
    $types .= 's';
}

if (!empty($end_date_filter)) {
    $sql .= " AND ar.submission_date <= ?";
    $params[] = $end_date_filter;
    $types .= 's';
}

$sql .= " ORDER BY $sort_by $sort_order";

$attendance_records = [];

// تنفيذ الاستعلام
if ($conn) {
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $attendance_records[] = $row;
            }
        }
        $stmt->close();
    }
    // إغلاق الاتصال بقاعدة البيانات في نهاية السكربت
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>عرض سجلات الحضور والانصراف للمدير</title>
    <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>

    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #f3f4f6;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        .shadow-lg {
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        /* تنسيقات التلميح */
        .tooltip {
            position: absolute;
            background-color: #333;
            color: #fff;
            padding: 8px;
            border-radius: 4px;
            font-size: 12px;
            z-index: 100;
            display: none;
            max-width: 300px;
            text-align: right;
            direction: rtl;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="text-3xl font-bold text-gray-800 mb-6 text-center">عرض سجلات الحضور والانصراف</h1>
        <div class="bg-white p-6 rounded-lg shadow-md mb-8">
            <form action="manager_view.php" method="GET" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="employee_ids" class="block text-sm font-medium text-gray-700">الموظفين:</label>
                        <select name="employee_ids[]" id="employee_ids" multiple class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                            <option value="">جميع الموظفين</option>
                            <?php foreach ($employees as $employee): ?>
                                <option value="<?= htmlspecialchars($employee['id']) ?>"
                                    <?= in_array($employee['id'], $employee_ids_filter) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($employee['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="start_date" class="block text-sm font-medium text-gray-700">تاريخ البداية:</label>
                        <input type="date" name="start_date" id="start_date" value="<?= htmlspecialchars($start_date_filter) ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="end_date" class="block text-sm font-medium text-gray-700">تاريخ النهاية:</label>
                        <input type="date" name="end_date" id="end_date" value="<?= htmlspecialchars($end_date_filter) ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                </div>
                <div class="flex items-center justify-end space-x-2 space-x-reverse">
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white font-semibold rounded-md shadow-md hover:bg-blue-700 transition-colors duration-300">
                        <i class="fas fa-filter ml-2"></i> تصفية
                    </button>
                    <a href="manager_view.php" class="inline-flex items-center px-4 py-2 bg-gray-300 text-gray-800 font-semibold rounded-md shadow-md hover:bg-gray-400 transition-colors duration-300">
                        <i class="fas fa-sync-alt ml-2"></i> إعادة تعيين
                    </a>
                </div>
            </form>
        </div>

        <?php if (empty($attendance_records)): ?>
            <div class="bg-yellow-100 text-yellow-700 p-4 rounded-lg text-center font-semibold">
                لا توجد سجلات حضور مطابقة للمعايير المحددة.
            </div>
        <?php else: ?>
            <div class="overflow-x-auto bg-white rounded-lg shadow-md">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                اسم الموظف
                            </th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                التاريخ
                            </th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                وقت بداية الدوام
                            </th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                وقت نهاية الدوام
                            </th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                موقع بداية الدوام
                            </th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                موقع نهاية الدوام
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($attendance_records as $record): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= htmlspecialchars($record['full_name']) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($record['submission_date']) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= $record['start_time'] ? htmlspecialchars(date('h:i A', strtotime($record['start_time']))) : 'لم يسجل' ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= $record['end_time'] ? htmlspecialchars(date('h:i A', strtotime($record['end_time']))) : 'لم يسجل' ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php if ($record['start_latitude'] && $record['start_longitude']): ?>
                                        <a href="http://maps.google.com/?q=<?= htmlspecialchars($record['start_latitude']) ?>,<?= htmlspecialchars($record['start_longitude']) ?>" target="_blank"
                                           class="map-link text-blue-600 hover:underline"
                                           data-latitude="<?= htmlspecialchars($record['start_latitude']) ?>"
                                           data-longitude="<?= htmlspecialchars($record['start_longitude']) ?>">
                                            عرض على الخريطة
                                        </a>
                                    <?php else: ?>
                                        غير متوفر
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php if ($record['end_latitude'] && $record['end_longitude']): ?>
                                        <a href="http://maps.google.com/?q=<?= htmlspecialchars($record['end_latitude']) ?>,<?= htmlspecialchars($record['end_longitude']) ?>" target="_blank"
                                           class="map-link text-blue-600 hover:underline"
                                           data-latitude="<?= htmlspecialchars($record['end_latitude']) ?>"
                                           data-longitude="<?= htmlspecialchars($record['end_longitude']) ?>">
                                            عرض على الخريطة
                                        </a>
                                    <?php else: ?>
                                        غير متوفر
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <div class="mt-8 text-center">
            <a href="dashboard.php" class="inline-flex items-center px-6 py-3 bg-blue-600 text-white font-semibold rounded-full shadow-lg hover:bg-blue-700 transition-colors duration-300">
                <i class="fas fa-arrow-right-from-bracket ml-2"></i> العودة إلى لوحة التحكم
            </a>
        </div>
    </div>
    
    <div id="location-tooltip" class="tooltip"></div>

    <script>
        // تهيئة Tom-select للقائمة المنسدلة للموظفين
        new TomSelect("#employee_ids", {
            plugins: ['remove_button'],
            placeholder: 'اختر موظفًا أو أكثر...',
            maxOptions: null
        });

        // كود JavaScript لإظهار العنوان عند تمرير الماوس
        document.addEventListener('DOMContentLoaded', function() {
            const mapLinks = document.querySelectorAll('.map-link');
            const tooltip = document.getElementById('location-tooltip');
            let fetchTimeout;

            mapLinks.forEach(link => {
                link.addEventListener('mouseenter', function(e) {
                    const lat = this.dataset.latitude;
                    const lng = this.dataset.longitude;
                    
                    // إظهار رسالة "جاري التحميل..." مؤقتًا
                    tooltip.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري تحميل العنوان...';
                    tooltip.style.display = 'block';
                    tooltip.style.left = `${e.pageX + 15}px`;
                    tooltip.style.top = `${e.pageY + 15}px`;

                    // استخدام تأخير بسيط لتجنب الطلبات المتكررة عند تحريك الماوس بسرعة
                    clearTimeout(fetchTimeout);
                    fetchTimeout = setTimeout(() => {
                        // استخدام خدمة Geocoding API (يمكن استبدالها بـ Google Maps Geocoding API)
                        // Note: A real API key would be needed for a production environment.
                        fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
                            .then(response => response.json())
                            .then(data => {
                                if (data.display_name) {
                                    tooltip.textContent = data.display_name;
                                } else {
                                    tooltip.textContent = 'تعذر العثور على العنوان لهذا الموقع.';
                                }
                            })
                            .catch(error => {
                                console.error('Error fetching address:', error);
                                tooltip.textContent = 'حدث خطأ أثناء تحميل العنوان.';
                            });
                    }, 500); // تأخير 500ms
                });

                link.addEventListener('mouseleave', function() {
                    clearTimeout(fetchTimeout);
                    tooltip.style.display = 'none';
                });
            });
        });
    </script>
</body>
</html>