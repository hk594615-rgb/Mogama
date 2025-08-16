<?php
// employee_delegations.php - صفحة عرض تفويضات الموظف
session_start();
require_once 'dbconnect.php';

// التحقق من أن المستخدم مسجل الدخول
if (!isset($_SESSION['employee_access_code'])) {
    header('Location: login.php');
    exit();
}

// جلب الكود الوظيفي من الجلسة
$employee_access_code = $_SESSION['employee_access_code'];
$employee_id = null;
$delegations = [];
$message = '';

// البحث عن معرف الموظف (id) باستخدام الكود الوظيفي
$stmt_get_id = $conn->prepare("SELECT id FROM employees WHERE employee_access_code = ?");
if ($stmt_get_id) {
    $stmt_get_id->bind_param("s", $employee_access_code);
    $stmt_get_id->execute();
    $result_get_id = $stmt_get_id->get_result();
    if ($employee_data = $result_get_id->fetch_assoc()) {
        $employee_id = $employee_data['id'];
    }
    $stmt_get_id->close();
}

// إذا تم العثور على معرف الموظف، يتم جلب التفويضات
if ($employee_id) {
    // استعلام لجلب التفويضات التي يكون فيها الموظف مفوضاً أو مفوضاً إليه
    $stmt_delegations = $conn->prepare("
        SELECT 
            d.*,
            delegator.full_name AS delegator_name,
            delegate.full_name AS delegate_name
        FROM 
            delegations d
        INNER JOIN 
            employees delegator ON d.delegator_employee_id = delegator.id
        INNER JOIN
            employees delegate ON d.delegate_employee_id = delegate.id
        WHERE 
            d.delegator_employee_id = ? OR d.delegate_employee_id = ?
        ORDER BY 
            d.created_at DESC
    ");
    if ($stmt_delegations) {
        $stmt_delegations->bind_param("ii", $employee_id, $employee_id);
        $stmt_delegations->execute();
        $result_delegations = $stmt_delegations->get_result();
        while ($row = $result_delegations->fetch_assoc()) {
            $delegations[] = $row;
        }
        $stmt_delegations->close();
    } else {
        $message = "<div class='bg-red-100 border-r-4 border-red-500 text-red-700 p-4 mb-4' role='alert'>خطأ في تهيئة الاستعلام: " . $conn->error . "</div>";
    }
} else {
    $message = "<div class='bg-red-100 border-r-4 border-red-500 text-red-700 p-4 mb-4' role='alert'>لم يتم العثور على بيانات الموظف.</div>";
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفويضاتي</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Cairo', sans-serif; background-color: #f0f2f5; }
        .table-container { overflow-x: auto; }
        .table-header th { white-space: nowrap; }
        .table-row td { white-space: nowrap; }
    </style>
</head>
<body class="bg-gray-100 p-8">
    <div class="max-w-7xl mx-auto bg-white p-8 rounded-2xl shadow-lg">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-4xl font-bold text-gray-800">تفويضاتي</h1>
            <a href="dashboard_actions.php" class="inline-flex items-center px-6 py-3 border border-gray-300 text-base font-medium rounded-full shadow-sm text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-200 transition-transform transform scale-100 hover:scale-105">
                <i class="fas fa-arrow-left ml-2"></i>
                العودة إلى لوحة التحكم
            </a>
        </div>

        <?php echo $message; ?>

        <?php if (empty($delegations)): ?>
            <div class="bg-blue-100 border-r-4 border-blue-500 text-blue-700 p-4 text-center" role="alert">
                <p class="font-bold">لا توجد تفويضات</p>
                <p>لم يتم العثور على أي تفويضات مرتبطة بحسابك.</p>
            </div>
        <?php else: ?>
            <div class="table-container">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 table-header">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                المفوض
                            </th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                المفوض إليه
                            </th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                السيارة
                            </th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                حالة السيارة
                            </th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                رخصة المفوض
                            </th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                رخصة المفوض إليه
                            </th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                تاريخ الإنشاء
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($delegations as $delegation): ?>
                            <tr class="table-row">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($delegation['delegator_name']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($delegation['delegate_name']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($delegation['car_plate_letters_ar'] . ' ' . $delegation['car_plate_number']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($delegation['car_condition_rating']); ?> / 5
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo ($delegation['delegator_has_driving_license'] ? 'نعم' : 'لا'); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo ($delegation['delegate_has_driving_license'] ? 'نعم' : 'لا'); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($delegation['created_at']); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
