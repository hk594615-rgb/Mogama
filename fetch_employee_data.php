<?php
session_start();
include 'dbconnect.php';

// التحقق من تسجيل الدخول (لضمان أن الطلب يأتي من مستخدم مسجل)
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(401); // Unauthorized
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$current_logged_in_user_id = $_SESSION['user_id'] ?? null;
$current_employee_access_code = $_SESSION['employee_access_code'] ?? null;

// ----------------------------------------------------
// دالة لحساب حالة الانتهاء بالتفصيل
// ----------------------------------------------------
function getExpiryStatus($expiry_date_str) {
    if (empty($expiry_date_str) || $expiry_date_str === '0000-00-00') {
        return ['status' => 'غير محدد', 'class' => 'status-unknown'];
    }

    $today = new DateTime();
    $expiry_date = new DateTime($expiry_date_str);

    $interval = $today->diff($expiry_date);

    $years = $interval->y;
    $months = $interval->m;
    $days = $interval->d;

    $status_text = '';
    if ($expiry_date >= $today) {
        $status_text = "سارية  - متبقي: ";
        if ($years > 0) $status_text .= "$years سنة ";
        if ($months > 0) $status_text .= "$months شهر ";
        if ($days > 0) $status_text .= "$days يوم";
        $status_class = 'status-valid';
    } else {
        $status_text = "منتهية  منذ: ";
        if ($years > 0) $status_text .= "$years سنة ";
        if ($months > 0) $status_text .= "$months شهر ";
        if ($days > 0) $status_text .= "$days يوم";
        $status_class = 'status-expired';
    }

    return ['status' => trim($status_text), 'class' => $status_class];
}

// ----------------------------------------------------
// بحث وفرز (استقبال المعايير من طلب AJAX)
// ----------------------------------------------------
$search_query = $_GET['search'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'full_name';
$sort_order = $_GET['sort_order'] ?? 'ASC';

$sql_conditions = [];
$bind_params_types = "";
$bind_params_values = [];

if (!empty(trim($search_query))) {
    $search_input = trim($search_query);
    $search_terms = explode(' ', $search_input);
    $fields_to_search = [
        'full_name', 'iqama_number', 'labor_category', 'nationality',
        'phone_number', 'current_profession', 'employee_access_code',
        'religion', 'branch_affiliation', 'presence_location', 'presence_status'
    ];

    $term_conditions = [];
    foreach ($search_terms as $term) {
        $term_like = '%' . $term . '%';
        if (!empty(trim($term_like))) {
            $individual_field_conditions = [];
            foreach ($fields_to_search as $field) {
                $individual_field_conditions[] = "$field LIKE ?";
                $bind_params_types .= "s";
                $bind_params_values[] = $term_like;
            }
            $term_conditions[] = "(" . implode(" OR ", $individual_field_conditions) . ")";
        }
    }
    if (!empty($term_conditions)) {
        $sql_conditions[] = "(" . implode(" AND ", $term_conditions) . ")";
    }
}

// قائمة الأعمدة المسموح بها للفرز لمنع حقن SQL
$allowed_sort_fields = [
    'id', 'full_name', 'iqama_number', 'labor_category', 'nationality',
    'hire_date', 'salary', 'phone_number', 'current_profession',
    'employee_access_code', 'branch_affiliation', 'visa_issue_date',
    'visa_expiry_date', 'presence_location', 'presence_status'
];
if (!in_array($sort_by, $allowed_sort_fields)) {
    $sort_by = "full_name"; // قيمة افتراضية آمنة
}
if (!in_array(strtoupper($sort_order), ['ASC', 'DESC'])) {
    $sort_order = "ASC"; // قيمة افتراضية آمنة
}

// ----------------------------------------------------
// تنفيذ الاستعلام لجلب البيانات
// ----------------------------------------------------
$sql = "SELECT e.id, e.full_name, e.nationality, e.phone_number, e.religion, e.salary, e.last_vacation_date,
               e.iqama_number, e.passport_number, e.iqama_expiry_date, e.passport_expiry_date,
               e.work_permit_expiry_date, e.labor_category, e.employee_access_code,
               e.presence_status, e.current_profession, e.hire_date, e.bank_account_number,
               e.visa_issue_date, e.visa_expiry_date, e.presence_location, e.branch_affiliation,
               u.is_online  
        FROM employees e
        LEFT JOIN users u ON e.employee_access_code = u.employee_access_code"; 

if (!empty($sql_conditions)) {
    $sql .= " WHERE " . implode(" AND ", $sql_conditions);
}
$sql .= " ORDER BY $sort_by $sort_order";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    http_response_code(500);
    echo json_encode(['error' => 'خطأ في تحضير الاستعلام: ' . $conn->error]);
    exit();
}

if (!empty($bind_params_values)) {
    $stmt->bind_param($bind_params_types, ...$bind_params_values);
}

$stmt->execute();
$result = $stmt->get_result();
if ($result === false) {
    http_response_code(500);
    echo json_encode(['error' => 'خطأ في تنفيذ الاستعلام: ' . $stmt->error]);
    exit();
}

$employees_data = [];
$serial_number = 1;
while ($row = $result->fetch_assoc()) {
    // تطبيق نفس منطق معالجة البيانات الموجود في employees_db.php
    $current_presence_status = $row["presence_status"];
    $current_presence_location = $row["presence_location"];

    $visa_issue_date_str = $row["visa_issue_date"];
    $visa_expiry_date_str = $row["visa_expiry_date"];

    if (!empty($visa_issue_date_str) && $visa_issue_date_str !== '0000-00-00' &&
        !empty($visa_expiry_date_str) && $visa_expiry_date_str !== '0000-00-00') {
        try {
            $today_obj = new DateTime();
            $visa_issue_obj = new DateTime($visa_issue_date_str);
            $visa_expiry_obj = new DateTime($visa_expiry_date_str);

            if ($today_obj >= $visa_issue_obj && $today_obj <= $visa_expiry_obj) {
                $current_presence_location = "خارج المملكة";
                $current_presence_status = "في إجازة";
            } elseif ($today_obj > $visa_expiry_obj) {
                $current_presence_status = "الرجاء تحديث البيانات لهذا الموظف إذا كان قد عاد على رأس العمل";
                if ($current_presence_location === "خارج المملكة" && $row["presence_status"] === "في إجازة") {
                    $current_presence_location = "غير محدد"; 
                }
            }
        } catch (Exception $e) {
            error_log("Date parsing error for employee ID " . $row["id"] . ": " . $e->getMessage());
        }
    }

    $iqama_status = getExpiryStatus($row["iqama_expiry_date"]);
    $visa_status = getExpiryStatus($row["visa_expiry_date"]);

    $is_online = (bool)($row['is_online'] ?? false);
    $online_status_text = '';
    $online_status_class = '';
    $online_indicator_class = '';

    if ($current_logged_in_user_id !== null && $row['employee_access_code'] == $current_employee_access_code) {
        $online_status_text = 'متصل (أنت)';
        $online_status_class = 'status-online';
        $online_indicator_class = 'online';
    } else {
        if ($is_online) {
            $online_status_text = 'متصل';
            $online_status_class = 'status-online';
            $online_indicator_class = 'online';
        } else {
            $online_status_text = 'غير متصل';
            $online_status_class = 'status-offline';
            $online_indicator_class = 'offline';
        }
    }

    $employees_data[] = [
        'serial_number' => $serial_number++,
        'id' => htmlspecialchars($row["id"]),
        'full_name' => htmlspecialchars($row["full_name"]),
        'nationality' => htmlspecialchars($row["nationality"]),
        'iqama_number' => htmlspecialchars($row["iqama_number"]),
        'iqama_expiry_date' => (!empty($row["iqama_expiry_date"]) && $row["iqama_expiry_date"] !== '0000-00-00' ? htmlspecialchars($row["iqama_expiry_date"]) : 'غير محدد'),
        'iqama_status_class' => $iqama_status['class'],
        'iqama_status_text' => $iqama_status['status'],
        'passport_number' => htmlspecialchars($row["passport_number"]),
        'passport_expiry_date' => (!empty($row["passport_expiry_date"]) && $row["passport_expiry_date"] !== '0000-00-00' ? htmlspecialchars($row["passport_expiry_date"]) : 'غير محدد'),
        'current_profession' => htmlspecialchars($row["current_profession"] ?? 'غير محدد'),
        'last_vacation_date' => (!empty($row["last_vacation_date"]) && $row["last_vacation_date"] !== '0000-00-00' ? htmlspecialchars($row["last_vacation_date"]) : 'غير محدد'),
        'visa_issue_date' => (!empty($row["visa_issue_date"]) && $row["visa_issue_date"] !== '0000-00-00' ? htmlspecialchars($row["visa_issue_date"]) : 'غير محدد'),
        'visa_expiry_date' => (!empty($row["visa_expiry_date"]) && $row["visa_expiry_date"] !== '0000-00-00' ? htmlspecialchars($row["visa_expiry_date"]) : 'غير محدد'),
        'visa_status_class' => $visa_status['class'],
        'visa_status_text' => $visa_status['status'],
        'branch_affiliation' => htmlspecialchars($row["branch_affiliation"] ?? 'غير محدد'),
        'hire_date' => (!empty($row["hire_date"]) && $row["hire_date"] !== '0000-00-00' ? htmlspecialchars($row["hire_date"]) : 'غير محدد'),
        'phone_number' => htmlspecialchars($row["phone_number"]),
        'religion' => htmlspecialchars($row["religion"]),
        'salary' => number_format($row["salary"], 2),
        'presence_location' => htmlspecialchars($current_presence_location ?? 'غير محدد'),
        'presence_status' => htmlspecialchars($current_presence_status ?? 'غير محدد'),
        'online_status_class' => $online_status_class,
        'online_indicator_class' => $online_indicator_class,
        'online_status_text' => $online_status_text
    ];
}

$stmt->close();
$conn->close();

header('Content-Type: application/json');
echo json_encode(['success' => true, 'data' => $employees_data]);
?>
