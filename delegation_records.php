<?php
// delegation_records.php
// صفحة عرض سجلات التفويض مع خيارات البحث
session_start();
require_once 'dbconnect.php';

$search_results = [];
$employees = [];

// جلب قائمة الموظفين لاستخدامها في قائمة البحث المنسدلة
$sql_employees = "SELECT id, full_name FROM employees ORDER BY full_name ASC";
$result_employees = $conn->query($sql_employees);
if ($result_employees->num_rows > 0) {
    while ($row = $result_employees->fetch_assoc()) {
        $employees[] = $row;
    }
}

// بناء استعلام SQL بناءً على معايير البحث
$where_clauses = [];
$params = [];
$param_types = '';

// البحث برقم الإقامة
if (!empty($_GET['iqama_number'])) {
    $where_clauses[] = "(e1.iqama_number LIKE ? OR e2.iqama_number LIKE ?)";
    $params[] = '%' . $_GET['iqama_number'] . '%';
    $params[] = '%' . $_GET['iqama_number'] . '%';
    $param_types .= 'ss';
}

// البحث باسم الموظف
if (!empty($_GET['employee_id'])) {
    $where_clauses[] = "(d.delegator_employee_id = ? OR d.delegate_employee_id = ?)";
    $params[] = $_GET['employee_id'];
    $params[] = $_GET['employee_id'];
    $param_types .= 'ii';
}

// البحث برقم لوحة السيارة
if (!empty($_GET['car_plate_number'])) {
    $where_clauses[] = "d.car_plate_number LIKE ?";
    $params[] = '%' . $_GET['car_plate_number'] . '%';
    $param_types .= 's';
}

// البحث بحروف لوحة السيارة
if (!empty($_GET['car_plate_letters'])) {
    $where_clauses[] = "d.car_plate_letters_ar LIKE ?";
    $params[] = '%' . $_GET['car_plate_letters'] . '%';
    $param_types .= 's';
}

// تجميع الاستعلام
$sql_search = "SELECT
                d.id,
                d.car_plate_number,
                d.car_plate_letters_ar,
                d.car_condition_rating,
                d.created_at,
                e1.full_name AS delegator_name,
                e2.full_name AS delegate_name
            FROM delegations d
            LEFT JOIN employees e1 ON d.delegator_employee_id = e1.id
            LEFT JOIN employees e2 ON d.delegate_employee_id = e2.id";

if (count($where_clauses) > 0) {
    $sql_search .= " WHERE " . implode(" AND ", $where_clauses);
}

$sql_search .= " ORDER BY d.created_at DESC";

// تنفيذ الاستعلام
$stmt_search = $conn->prepare($sql_search);
if ($stmt_search) {
    if (count($params) > 0) {
        $stmt_search->bind_param($param_types, ...$params);
    }
    $stmt_search->execute();
    $result_search = $stmt_search->get_result();
    $search_results = $result_search->fetch_all(MYSQLI_ASSOC);
    $stmt_search->close();
} else {
    // يمكنك إضافة رسالة خطأ هنا
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سجلات التفويض</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">

    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
        }
        .container {
            max-width: 1200px;
        }
        .search-card {
            background-color: #ffffff;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
        .btn-primary {
            background-color: #0ea5e9;
            color: #ffffff;
            transition: background-color 0.3s;
        }
        .btn-primary:hover {
            background-color: #0284c7;
        }
        .table-header {
            background-color: #e2e8f0;
        }
        .table-row:nth-child(even) {
            background-color: #f1f5f9;
        }
        .table-row:hover {
            background-color: #e2e8f0;
        }
        .search-input {
            border: 1px solid #cbd5e1;
            padding: 8px 12px;
            border-radius: 8px;
            width: 100%;
        }
    </style>
</head>
<body class="p-8">
    <div class="container mx-auto p-4">
        <div class="text-center mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800">سجلات التفويض</h1>
        </div>

        <!-- بطاقة البحث -->
        <div class="search-card rounded-xl p-6 mb-8">
            <form method="GET" action="">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label for="iqama_number" class="block text-sm font-medium text-gray-700">البحث برقم الإقامة:</label>
                        <input type="text" id="iqama_number" name="iqama_number" class="search-input mt-1" value="<?php echo htmlspecialchars($_GET['iqama_number'] ?? ''); ?>">
                    </div>
                    <div>
                        <label for="employee_id" class="block text-sm font-medium text-gray-700">البحث باسم الموظف:</label>
                        <select id="employee_id" name="employee_id" class="search-input mt-1">
                            <option value="">كل الموظفين</option>
                            <?php foreach ($employees as $employee): ?>
                                <option value="<?php echo htmlspecialchars($employee['id']); ?>" <?php echo (isset($_GET['employee_id']) && $_GET['employee_id'] == $employee['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($employee['full_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="car_plate_number" class="block text-sm font-medium text-gray-700">البحث برقم اللوحة:</label>
                        <input type="text" id="car_plate_number" name="car_plate_number" class="search-input mt-1" value="<?php echo htmlspecialchars($_GET['car_plate_number'] ?? ''); ?>">
                    </div>
                    <div>
                        <label for="car_plate_letters" class="block text-sm font-medium text-gray-700">البحث بحروف اللوحة:</label>
                        <input type="text" id="car_plate_letters" name="car_plate_letters" class="search-input mt-1" value="<?php echo htmlspecialchars($_GET['car_plate_letters'] ?? ''); ?>">
                    </div>
                </div>
                <div class="flex justify-center mt-6">
                    <button type="submit" class="btn-primary flex items-center px-6 py-2 font-semibold rounded-full shadow-lg">
                        <i class="fas fa-search ml-2"></i> بحث
                    </button>
                </div>
            </form>
        </div>
        
        <!-- الجدول -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="table-header">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">#ID</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">المفوض</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">المفوض إليه</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">لوحة السيارة</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">حالة السيارة</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">تاريخ الإنشاء</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($search_results)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-500">
                                لا توجد سجلات مطابقة لمعايير البحث.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $row_number = 1; ?>
                        <?php foreach ($search_results as $record): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo $row_number; ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($record['delegator_name']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($record['delegate_name']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php 
                                        // إضافة مسافة بين كل حرف في حروف اللوحة
                                        $spaced_letters = implode(' ', preg_split('//u', $record['car_plate_letters_ar'], -1, PREG_SPLIT_NO_EMPTY));
                                        echo htmlspecialchars($record['car_plate_number'] . ' ' . $spaced_letters);
                                    ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($record['car_condition_rating']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($record['created_at']); ?></td>
                            </tr>
                        <?php $row_number++; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- زر العودة إلى لوحة التحكم -->
        <div class="mt-8 text-center">
            <a href="dashboard.php" class="inline-flex items-center px-6 py-3 bg-blue-600 text-white font-semibold rounded-full shadow-lg hover:bg-blue-700 transition-colors duration-300">
                <i class="fas fa-arrow-right-from-bracket ml-2"></i> العودة إلى لوحة التحكم
            </a>
        </div>
    </div>
    
    <script>
        // تهيئة Tom-select للإكمال التلقائي لاسم الموظف
        new TomSelect("#employee_id", {
            create: false,
            sortField: {
                field: "text",
                direction: "asc"
            }
        });
    </script>
</body>
</html>
