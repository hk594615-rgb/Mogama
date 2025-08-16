<?php
// dbconnect.php يجب أن يكون في نفس المجلد
include 'dbconnect.php';

// التحقق مما إذا كان طلب POST قد تم إرساله
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // التحقق من وجود معرف الموظف وتاريخ التصفية (لأنهما الحقلان الوحيدان المطلوبان الآن من الاستمارة)
    if (isset($_POST['employee_id_selected']) && isset($_POST['clearing_date'])) {
        $employee_id = filter_var($_POST['employee_id_selected'], FILTER_VALIDATE_INT);
        $clearing_date = $_POST['clearing_date']; // الآن نأخذ التاريخ من الاستمارة

        // استلام سبب التصفية ومبلغ التسوية النهائية (حتى لو لم تكن في الاستمارة، ليتم حفظها كفارغة/صفر)
        // إذا لم يتم إرسالها من النموذج، ستكون قيمتها فارغة أو 0
        $clearing_reason = trim($_POST['clearing_reason'] ?? '');
        $final_settlement_amount = filter_var($_POST['final_settlement_amount'] ?? 0.0, FILTER_VALIDATE_FLOAT); 

        // إذا لم يتم توفير مبلغ التسوية النهائي أو كان غير صالح، اجعله 0.0
        if ($final_settlement_amount === false || $final_settlement_amount === null) {
            $final_settlement_amount = 0.0;
        }

        if ($employee_id === false) {
            header("Location: clear_employee_form.php?error=معرف الموظف غير صالح."); // توجيه بدلاً من die()
            exit();
        }

        // 1. جلب جميع بيانات الموظف من جدول 'employees'
        $sql_fetch_employee = "SELECT 
                                    id, full_name, nationality, phone_number, religion, salary, 
                                    iqama_number, iqama_expiry_date, 
                                    passport_number, passport_expiry_date, work_permit_expiry_date, 
                                    labor_category, presence_status, current_profession, 
                                    hire_date, bank_account_number
                                    FROM employees WHERE id = ?"; 
        
        $stmt_fetch_employee = $conn->prepare($sql_fetch_employee);

        if ($stmt_fetch_employee === false) {
            error_log("خطأ في تحضير استعلام جلب الموظف: " . $conn->error);
            header("Location: clear_employee_form.php?error=حدث خطأ في النظام. الرجاء المحاولة مرة أخرى لاحقًا.");
            exit();
        }

        $stmt_fetch_employee->bind_param("i", $employee_id);
        $stmt_fetch_employee->execute();
        $result_fetch_employee = $stmt_fetch_employee->get_result();

        if ($result_fetch_employee->num_rows === 0) {
            header("Location: clear_employee_form.php?error=الموظف غير موجود أو تم نقله بالفعل.");
            exit();
        }

        $employee_data = $result_fetch_employee->fetch_assoc();
        $stmt_fetch_employee->close();

        // 2. التحقق مما إذا كان الموظف موجودًا بالفعل في جدول 'cleared_employees'
        $sql_check_cleared = "SELECT employee_id FROM cleared_employees WHERE employee_id = ?";
        $stmt_check_cleared = $conn->prepare($sql_check_cleared);
        if ($stmt_check_cleared === false) {
            error_log("خطأ في تحضير استعلام التحقق من الموظفين المصفين: " . $conn->error);
            header("Location: clear_employee_form.php?error=حدث خطأ في النظام. الرجاء المحاولة مرة أخرى لاحقًا.");
            exit();
        }
        $stmt_check_cleared->bind_param("i", $employee_id);
        $stmt_check_cleared->execute();
        $result_check_cleared = $stmt_check_cleared->get_result();
        $stmt_check_cleared->close();

        // بدأ المعاملة (Transaction) لضمان اتساق البيانات
        $conn->begin_transaction();

        try {
            // *** تهيئة جميع المتغيرات لتجنب NULLs قبل أي bind_param ***
            // هذا الجزء يضمن أن القيم الفارغة من قاعدة البيانات يتم تحويلها إلى سلاسل فارغة أو أصفار
            // لكي لا يسبب ذلك مشاكل في bind_param لاحقًا.
            $employee_id_val = $employee_id; 
            $full_name_val = $employee_data['full_name'] ?? '';
            $nationality_val = $employee_data['nationality'] ?? '';
            $phone_number_val = $employee_data['phone_number'] ?? '';
            $religion_val = $employee_data['religion'] ?? '';
            $salary_val = $employee_data['salary'] ?? 0.0;
            $iqama_number_val = $employee_data['iqama_number'] ?? '';
            $iqama_expiry_date_val = $employee_data['iqama_expiry_date'] ?? '';
            $passport_number_val = $employee_data['passport_number'] ?? '';
            $passport_expiry_date_val = $employee_data['passport_expiry_date'] ?? '';
            $work_permit_expiry_date_val = $employee_data['work_permit_expiry_date'] ?? '';
            $labor_category_val = $employee_data['labor_category'] ?? '';
            $current_profession_val = $employee_data['current_profession'] ?? '';
            $hire_date_val = $employee_data['hire_date'] ?? '';
            $bank_account_number_val = $employee_data['bank_account_number'] ?? '';
            
            $clearing_date_val = $clearing_date; 
            $clearing_reason_val = $clearing_reason; 
            $final_settlement_amount_val = $final_settlement_amount; 

            if ($result_check_cleared->num_rows > 0) {
                // الموظف موجود بالفعل، قم بالتحديث
                $sql_update_cleared = "UPDATE cleared_employees SET
                                            full_name = ?, nationality = ?, phone_number = ?, religion = ?, salary = ?, 
                                            iqama_number = ?, iqama_expiry_date = ?, 
                                            passport_number = ?, passport_expiry_date = ?, work_permit_expiry_date = ?, 
                                            labor_category = ?, current_profession = ?, hire_date = ?, 
                                            bank_account_number = ?, clearing_date = ?, clearing_reason = ?, 
                                            final_settlement_amount = ?
                                            WHERE employee_id = ?";
                
                $stmt_update_cleared = $conn->prepare($sql_update_cleared);
                if ($stmt_update_cleared === false) {
                    throw new Exception("خطأ في تحضير استعلام تحديث الموظف المصفى: " . $conn->error);
                }

                // هذا هو السطر الخاص بـ UPDATE. يحتوي على 18 حرفًا (ssssdssssssssssssdi) لـ 18 متغيرًا.
                $stmt_update_cleared->bind_param("ssssdssssssssssssd", 
                    $full_name_val, $nationality_val, $phone_number_val, $religion_val, $salary_val, 
                    $iqama_number_val, $iqama_expiry_date_val, 
                    $passport_number_val, $passport_expiry_date_val, $work_permit_expiry_date_val, 
                    $labor_category_val, $current_profession_val, $hire_date_val, 
                    $bank_account_number_val, $clearing_date_val, $clearing_reason_val, 
                    $final_settlement_amount_val,
                    $employee_id_val 
                );
                $stmt_update_cleared->execute();
                $stmt_update_cleared->close();
            } else {
                // الموظف ليس موجودًا، قم بالإدراج
                $sql_insert_cleared = "INSERT INTO cleared_employees (
                                            employee_id, full_name, nationality, phone_number, religion, salary, 
                                            iqama_number, iqama_expiry_date, passport_number, 
                                            passport_expiry_date, work_permit_expiry_date, labor_category, 
                                            current_profession, hire_date, bank_account_number, 
                                            clearing_date, clearing_reason, final_settlement_amount
                                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"; 
                
                $stmt_insert_cleared = $conn->prepare($sql_insert_cleared);
                if ($stmt_insert_cleared === false) {
                    throw new Exception("خطأ في تحضير استعلام إدراج الموظف المصفى: " . $conn->error);
                }
                
                // هذا هو السطر 111 (أو بالقرب منه) الخاص بـ INSERT. يحتوي على 18 حرفًا (issssdssssssssssssd) لـ 18 متغيرًا.
                $stmt_insert_cleared->bind_param("issssdssssssssssss", 
                    $employee_id_val, 
                    $full_name_val, $nationality_val, $phone_number_val, $religion_val, $salary_val, 
                    $iqama_number_val, $iqama_expiry_date_val, 
                    $passport_number_val, $passport_expiry_date_val, $work_permit_expiry_date_val, 
                    $labor_category_val, $current_profession_val, $hire_date_val, 
                    $bank_account_number_val,
                    $clearing_date_val, $clearing_reason_val, $final_settlement_amount_val
                );
                $stmt_insert_cleared->execute();
                $stmt_insert_cleared->close();
            }

            // 3. تحديث حالة الموظف في جدول 'employees' إلى 'مصفى'
            $sql_update_employee_status = "UPDATE employees SET presence_status = ?, employee_status = ? WHERE id = ?";
            $stmt_update_employee_status = $conn->prepare($sql_update_employee_status);
            if ($stmt_update_employee_status === false) {
                throw new Exception("خطأ في تحضير استعلام تحديث حالة الموظف: " . $conn->error);
            }
            $new_presence_status = "مصفى"; 
            $new_employee_status = "terminated"; 
            $stmt_update_employee_status->bind_param("ssi", $new_presence_status, $new_employee_status, $employee_id_val);
            $stmt_update_employee_status->execute();
            $stmt_update_employee_status->close();
            
            // تأكيد المعاملة
            $conn->commit();
            // إعادة التوجيه إلى صفحة current_requests مع رسالة نجاح
            header("Location: current_requests.php?msg=" . urlencode("تم معالجة بيانات التصفية بنجاح!"));
            exit();

        } catch (Exception $e) {
            // التراجع عن المعاملة في حالة حدوث خطأ
            $conn->rollback();
            error_log("خطأ في عملية التصفية: " . $e->getMessage());
            // إعادة التوجيه إلى استمارة التصفية مع رسالة خطأ
            header("Location: clear_employee_form.php?error=" . urlencode("حدث خطأ أثناء تصفية الموظف: " . $e->getMessage())); 
            exit();
        }

    } else {
        // بيانات غير كاملة (إذا لم يتم توفير employee_id_selected أو clearing_date)
        header("Location: clear_employee_form.php?error=" . urlencode("البيانات المطلوبة (معرف الموظف وتاريخ التصفية) مفقودة."));
        exit();
    }
} else {
    // إعادة التوجيه إذا لم يكن الطلب POST (وصول مباشر للصفحة)
    header("Location: clear_employee_form.php?error=" . urlencode("طلب غير صالح.")); 
    exit();
}

$conn->close();
?>