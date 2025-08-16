<?php
// create_delegation.php
// صفحة إضافة تفويض جديد
session_start();
require_once 'dbconnect.php';

// جلب قائمة الموظفين
$employees = [];
$sql_employees = "SELECT id, full_name, iqama_number FROM employees ORDER BY full_name ASC";
$result_employees = $conn->query($sql_employees);
if ($result_employees->num_rows > 0) {
    while ($row = $result_employees->fetch_assoc()) {
        $employees[] = $row;
    }
}

$message = '';

// معالجة طلب إرسال النموذج (POST request)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $delegator_employee_id = $_POST['delegator_employee_id'] ?? null;
    $delegate_employee_id = $_POST['delegate_employee_id'] ?? null;
    $car_plate_number = $_POST['car_plate_number'] ?? '';
    $car_plate_letters_ar = implode('', $_POST['car_plate_letters_ar']) ?? '';
    $car_condition_rating = $_POST['car_condition_rating'] ?? 5;
    $car_condition_notes = $_POST['car_condition_notes'] ?? '';
    $delegator_has_driving_license = $_POST['delegator_has_driving_license'] ?? 0;
    $delegate_has_driving_license = $_POST['delegate_has_driving_license'] ?? 0;

    // التحقق من صحة المدخلات
    if (empty($delegator_employee_id) || empty($delegate_employee_id) || empty($car_plate_number) || empty($car_plate_letters_ar)) {
        $message = "<div class='alert error'>الرجاء تعبئة جميع الحقول المطلوبة.</div>";
    } else {
        if ($delegator_employee_id == $delegate_employee_id) {
            $message = "<div class='alert error'>لا يمكن تفويض سيارة لنفس الموظف.</div>";
        } else {
            // التحقق من عدم وجود تفويض سابق لنفس السيارة
            $check_stmt = $conn->prepare("SELECT id FROM delegations WHERE car_plate_number = ? AND car_plate_letters_ar = ?");
            if ($check_stmt) {
                $check_stmt->bind_param("ss", $car_plate_number, $car_plate_letters_ar);
                $check_stmt->execute();
                $check_stmt->store_result();

                if ($check_stmt->num_rows > 0) {
                    $message = "<div class='alert error'>هذه السيارة عليها تفويض بالفعل.</div>";
                } else {
                    // إدخال التفويض الجديد
                    $stmt = $conn->prepare("INSERT INTO delegations (delegator_employee_id, delegate_employee_id, car_plate_number, car_plate_letters_ar, car_condition_rating, car_condition_notes, delegator_has_driving_license, delegate_has_driving_license) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    if ($stmt) {
                        $stmt->bind_param("iissisii", $delegator_employee_id, $delegate_employee_id, $car_plate_number, $car_plate_letters_ar, $car_condition_rating, $car_condition_notes, $delegator_has_driving_license, $delegate_has_driving_license);
                        if ($stmt->execute()) {
                            $message = "<div class='alert success'>تم إنشاء التفويض بنجاح!</div>";
                        } else {
                            $message = "<div class='alert error'>خطأ في إدخال البيانات: " . $stmt->error . "</div>";
                        }
                        $stmt->close();
                    } else {
                        $message = "<div class='alert error'>خطأ في تهيئة استعلام الإدخال: " . $conn->error . "</div>";
                    }
                }
                $check_stmt->close();
            } else {
                $message = "<div class='alert error'>خطأ في تهيئة استعلام التحقق: " . $conn->error . "</div>";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء تفويض جديد</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <!-- Tom-select CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <style>
        :root {
            --light-gray: #F5F5F5;
            --range-fill-color: #22c55e; /* Default green for value 5 */
        }
        body {
            font-family: 'Cairo', sans-serif;
            background-color: var(--light-gray);
        }
        .container {
            max-width: 900px;
        }
        .form-card {
            background-color: #ffffff;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .form-input, .form-select, .form-textarea {
            border-color: #ccc;
        }
        .form-label {
            font-weight: 700;
        }
        .btn-primary {
            background-color: #4a5568;
            color: white;
            transition: background-color 0.3s;
        }
        .btn-primary:hover {
            background-color: #2d3748;
        }
        .alert {
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 1rem;
            font-weight: bold;
            display: block;
        }
        .alert.error {
            background-color: #fee2e2;
            color: #991b1b;
        }
        .alert.success {
            background-color: #d1fae5;
            color: #065f46;
        }
        .hidden {
            display: none;
        }
        .plate-letters-container input {
            width: 40px;
            text-align: center;
            font-size: 1.25rem;
            text-transform: uppercase;
        }
        .employee-card {
            border: 2px solid #0ea5e9; /* Sky-500 from Tailwind CSS */
            border-radius: 0.75rem;
            padding: 1rem;
            transition: box-shadow 0.3s ease-in-out;
        }
        .employee-card:focus-within {
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.5); /* For a nice blue focus glow */
        }

        /* Styling for the range input track to use the CSS variable */
        #car_condition_rating {
            -webkit-appearance: none;
            appearance: none;
            background: #d1d5db; /* A default gray color */
            height: 8px;
            border-radius: 5px;
            outline: none;
        }
        #car_condition_rating::-webkit-slider-runnable-track {
            background: var(--range-fill-color);
            border-radius: 5px;
            height: 8px;
        }
        #car_condition_rating::-moz-range-track {
            background: var(--range-fill-color);
            border-radius: 5px;
            height: 8px;
        }
        #car_condition_rating::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            height: 20px;
            width: 20px;
            background: #4a5568;
            cursor: pointer;
            border-radius: 50%;
            margin-top: -6px; /* Center the thumb vertically */
        }
        #car_condition_rating::-moz-range-thumb {
            height: 20px;
            width: 20px;
            background: #4a5568;
            cursor: pointer;
            border-radius: 50%;
        }
    </style>
</head>
<body class="p-8">
    <div class="container mx-auto p-4">
        <div class="text-center mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800">إنشاء تفويض جديد</h1>
        </div>

        <?php if (!empty($message)): ?>
            <?php echo $message; ?>
        <?php endif; ?>

        <div class="form-card rounded-xl p-6 md:p-10">
            <form id="delegation-form" method="POST" action="create_delegation.php">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div class="employee-card">
                        <label for="delegator_employee_id" class="form-label block mb-2 text-gray-700">المفوض (الموظف الذي يملك السيارة):</label>
                        <select id="delegator_employee_id" name="delegator_employee_id" class="form-select border rounded-lg px-4 py-2 w-full focus:outline-none focus:ring-2 focus:ring-gray-400" required>
                            <option value="">اختر الموظف...</option>
                            <?php foreach ($employees as $employee): ?>
                                <option value="<?php echo htmlspecialchars($employee['id']); ?>" data-iqama="<?php echo htmlspecialchars($employee['iqama_number']); ?>"><?php echo htmlspecialchars($employee['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div id="delegator_iqama_details" class="mt-2 text-sm text-gray-600 hidden">
                            <span class="font-bold">رقم الإقامة:</span> <span id="delegator_iqama_number"></span>
                        </div>
                    </div>
                    <div class="employee-card">
                        <label for="delegate_employee_id" class="form-label block mb-2 text-gray-700">المفوض إليه (الموظف الذي سيستلم السيارة):</label>
                        <select id="delegate_employee_id" name="delegate_employee_id" class="form-select border rounded-lg px-4 py-2 w-full focus:outline-none focus:ring-2 focus:ring-gray-400" required>
                            <option value="">اختر الموظف...</option>
                            <?php foreach ($employees as $employee): ?>
                                <option value="<?php echo htmlspecialchars($employee['id']); ?>" data-iqama="<?php echo htmlspecialchars($employee['iqama_number']); ?>"><?php echo htmlspecialchars($employee['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div id="delegate_iqama_details" class="mt-2 text-sm text-gray-600 hidden">
                            <span class="font-bold">رقم الإقامة:</span> <span id="delegate_iqama_number"></span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label for="car_plate_number" class="form-label block mb-2 text-gray-700">أرقام لوحة السيارة (4 أرقام):</label>
                        <input type="text" id="car_plate_number" name="car_plate_number" class="form-input border rounded-lg px-4 py-2 w-full focus:outline-none focus:ring-2 focus:ring-gray-400" pattern="[0-9]{4}" maxlength="4" inputmode="numeric" required onpaste="return false;">
                    </div>
                    <div>
                        <label for="car_plate_letters_ar" class="form-label block mb-2 text-gray-700">حروف لوحة السيارة (بالعربية):</label>
                        <div class="flex space-x-2 plate-letters-container" dir="rtl">
                            <input type="text" name="car_plate_letters_ar[]" maxlength="1" class="form-input border rounded-lg px-2 py-2 focus:outline-none focus:ring-2 focus:ring-gray-400 text-center" required>
                            <input type="text" name="car_plate_letters_ar[]" maxlength="1" class="form-input border rounded-lg px-2 py-2 focus:outline-none focus:ring-2 focus:ring-gray-400 text-center" required="" style="margin-right:15px"> <input type="text" name="car_plate_letters_ar[]" maxlength="1" class="form-input border rounded-lg px-2 py-2 focus:outline-none focus:ring-2 focus:ring-gray-400 text-center" required>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label for="delegator_has_driving_license" class="form-label block mb-2 text-gray-700">هل يملك المفوض رخصة قيادة؟</label>
                        <select id="delegator_has_driving_license" name="delegator_has_driving_license" class="form-select border rounded-lg px-4 py-2 w-full focus:outline-none focus:ring-2 focus:ring-gray-400" required>
                            <option value="1">نعم</option>
                            <option value="0">لا</option>
                        </select>
                    </div>
                    <div>
                        <label for="delegate_has_driving_license" class="form-label block mb-2 text-gray-700">هل يملك المفوض إليه رخصة قيادة؟</label>
                        <select id="delegate_has_driving_license" name="delegate_has_driving_license" class="form-select border rounded-lg px-4 py-2 w-full focus:outline-none focus:ring-2 focus:ring-gray-400" required>
                            <option value="1">نعم</option>
                            <option value="0">لا</option>
                        </select>
                    </div>
                </div>

                <div class="mb-6">
                    <label for="car_condition_rating" class="form-label block mb-2 text-gray-700">حالة السيارة عند التسليم (تقييم من 1-5):</label>
                    <input type="range" id="car_condition_rating" name="car_condition_rating" min="1" max="5" value="5" class="w-full h-2 bg-gray-200 rounded-lg appearance-none cursor-pointer">
                    <div class="flex justify-between text-xs text-gray-600 mt-2">
                        <span>سيئة (1)</span>
                        <span>مقبولة (2)</span>
                        <span>جيدة (3)</span>
                        <span>جيدة جداً (4)</span>
                        <span>ممتازة (5)</span>
                    </div>
                </div>

                <div id="car_condition_notes_field" class="hidden mb-6">
                    <label for="car_condition_notes" class="form-label block mb-2 text-gray-700">ملاحظات على حالة السيارة (مهم):</label>
                    <textarea id="car_condition_notes" name="car_condition_notes" rows="4" class="form-textarea border rounded-lg px-4 py-2 w-full focus:outline-none focus:ring-2 focus:ring-gray-400"></textarea>
                </div>
                
                <div class="flex justify-center mt-8">
                    <button type="submit" id="create-delegation-button" class="btn-primary flex items-center px-6 py-3 font-bold rounded-full disabled:opacity-50" disabled>
                        <i class="fas fa-plus ml-2"></i> إنشاء تفويض
                    </button>
                </div>
                <div class="flex justify-center gap-4 mt-4">
                    <a href="delegation_records.php" class="inline-flex items-center px-6 py-3 bg-gray-200 text-gray-800 font-semibold rounded-full shadow-lg hover:bg-gray-300 transition-colors duration-300">
                        <i class="fas fa-list-ul ml-2"></i> عرض سجلات التفويض
                    </a>
                    <a href="dashboard.php" class="inline-flex items-center px-6 py-3 bg-gray-200 text-gray-800 font-semibold rounded-full shadow-lg hover:bg-gray-300 transition-colors duration-300">
                        <i class="fas fa-arrow-right-from-bracket ml-2"></i> العودة إلى لوحة التحكم
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tom-select JS -->
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>

    <!-- JavaScript code -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const delegatorSelect = document.getElementById('delegator_employee_id');
            const delegateSelect = document.getElementById('delegate_employee_id');
            const delegatorIqama = document.getElementById('delegator_iqama_number');
            const delegateIqama = document.getElementById('delegate_iqama_number');
            const carPlateNumber = document.getElementById('car_plate_number');
            const carPlateLettersAr = document.querySelectorAll('.plate-letters-container input');
            const carConditionRating = document.getElementById('car_condition_rating');
            const carConditionNotesField = document.getElementById('car_condition_notes_field');
            const createButton = document.getElementById('create-delegation-button');

            // تهيئة Tom-select للقوائم المنسدلة
            new TomSelect(delegatorSelect, {
                plugins: {
                    'dropdown_input': {}
                },
                placeholder: 'اختر الموظف...'
            });
            new TomSelect(delegateSelect, {
                plugins: {
                    'dropdown_input': {}
                },
                placeholder: 'اختر الموظف...'
            });


            function updateEmployeeDetails(selectElement, iqamaElement) {
                const selectedOption = selectElement.options[selectElement.selectedIndex];
                const iqamaNumber = selectedOption.dataset.iqama;

                if (iqamaNumber) {
                    iqamaElement.textContent = iqamaNumber;
                    iqamaElement.parentElement.classList.remove('hidden');
                } else {
                    iqamaElement.textContent = '';
                    iqamaElement.parentElement.classList.add('hidden');
                }
            }

            // وظيفة التحقق من صلاحية النموذج
            function validateForm() {
                const delegatorSelected = delegatorSelect.value !== "";
                const delegateSelected = delegateSelect.value !== "";
                const carPlateNumFilled = carPlateNumber.value.trim() !== "" && carPlateNumber.checkValidity();

                let allLettersFilled = true;
                carPlateLettersAr.forEach(input => {
                    if (input.value.trim() === '') {
                        allLettersFilled = false;
                    }
                });

                if (delegatorSelected && delegateSelected && carPlateNumFilled && allLettersFilled) {
                    createButton.disabled = false;
                } else {
                    createButton.disabled = true;
                }
            }

            // وظيفة لتحديث لون شريط التقييم
            function updateRatingColor(value) {
                let color;
                switch (parseInt(value)) {
                    case 5:
                        color = '#22c55e'; // أخضر
                        break;
                    case 4:
                        color = '#facc15'; // أصفر متوسط
                        break;
                    case 3:
                        color = '#fde047'; // أصفر بسيط
                        break;
                    case 2:
                        color = '#fca5a5'; // أحمر فاتح
                        break;
                    case 1:
                        color = '#dc2626'; // أحمر غامق
                        break;
                    default:
                        color = '#d1d5db'; // لون افتراضي
                }
                document.documentElement.style.setProperty('--range-fill-color', color);
                
                // إظهار وإخفاء حقل الملاحظات
                if (parseInt(value) >= 1 && parseInt(value) <= 4) {
                    carConditionNotesField.classList.remove('hidden');
                } else {
                    carConditionNotesField.classList.add('hidden');
                }
            }

            // إضافة مستمعي الأحداث لحقول الأحرف
            carPlateLettersAr.forEach((input, index) => {
                input.addEventListener('input', (event) => {
                    const currentInput = event.target;
                    const inputValue = currentInput.value;

                    // منع إدخال الحروف الإنجليزية أو الأرقام
                    const sanitizedValue = inputValue.replace(/[^؀-ۿ\s]/g, '');
                    currentInput.value = sanitizedValue;

                    // نقل التركيز إلى الحقل التالي (لليسار) إذا تم إدخال حرف
                    if (currentInput.value.length === currentInput.maxLength) {
                        const nextInput = carPlateLettersAr[index + 1];
                        if (nextInput) {
                            nextInput.focus();
                        }
                    }
                    validateForm();
                });

                // عند الضغط على Backspace، ارجع للخانة السابقة (لليمين)
                input.addEventListener('keydown', (event) => {
                    if (event.key === 'Backspace' && input.value === '') {
                        const prevInput = carPlateLettersAr[index - 1];
                        if (prevInput) {
                            prevInput.focus();
                        }
                    }
                });
            });

            // إضافة مستمع الحدث لحقل الأرقام لضمان قبول الأرقام فقط
            carPlateNumber.addEventListener('input', (event) => {
                event.target.value = event.target.value.replace(/[^0-9]/g, '');
                validateForm();
            });

            // المستمعون للأحداث للقوائم المنسدلة (Tom-select)
            delegatorSelect.addEventListener('change', () => {
                updateEmployeeDetails(delegatorSelect, delegatorIqama);
                validateForm();
            });
            delegateSelect.addEventListener('change', () => {
                updateEmployeeDetails(delegateSelect, delegateIqama);
                validateForm();
            });

            carConditionRating.addEventListener('input', (e) => updateRatingColor(e.target.value));

            // تحديث البيانات عند تحميل الصفحة للمرة الأولى
            if (delegatorSelect.value) updateEmployeeDetails(delegatorSelect, delegatorIqama);
            if (delegateSelect.value) updateEmployeeDetails(delegateSelect, delegateIqama);
            
            // تهيئة لون الشريط عند تحميل الصفحة
            updateRatingColor(carConditionRating.value);
            
            validateForm(); // التحقق الأولي عند تحميل الصفحة
        });
    </script>
</body>
</html>
