<?php
require_once 'dbconnect.php';

header('Content-Type: application/json'); // إرسال استجابة JSON

$response = ['status' => 'error', 'message' => ''];

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $employee_id = $_GET['id'];

    $stmt = $conn->prepare("SELECT current_profession, iqama_expiry_date FROM employees WHERE id = ?");
    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $employee_data = $result->fetch_assoc();
        $response['status'] = 'success';
        $response['current_profession'] = htmlspecialchars($employee_data['current_profession']);

        // معالجة حالة الإقامة
        $iqama_expiry_date = $employee_data['iqama_expiry_date'];
        $iqama_status_text = 'غير معروف';
        $iqama_status_class = 'unknown';
        $iqama_expiry_note = '';

        if (!empty($iqama_expiry_date)) {
            $today = new DateTime();
            $expiry_date_obj = new DateTime($iqama_expiry_date);

            if ($expiry_date_obj >= $today) {
                $iqama_status_text = 'سارية';
                $iqama_status_class = 'valid';
            } else {
                $iqama_status_text = 'منتهية';
                $iqama_status_class = 'expired';
                // تنسيق تاريخ الانتهاء للملاحظة
                $iqama_expiry_note = 'تاريخ الانتهاء: ' . (new DateTime($iqama_expiry_date))->format('Y-m-d');
            }
        }
        $response['iqama_status_text'] = $iqama_status_text;
        $response['iqama_status_class'] = $iqama_status_class;
        $response['iqama_expiry_note'] = $iqama_expiry_note;

    } else {
        $response['message'] = 'الموظف غير موجود.';
    }
    $stmt->close();
} else {
    $response['message'] = 'معرف موظف غير صالح.';
}

$conn->close();
echo json_encode($response);
?>