<?php
session_start();
require_once 'dbconnect.php'; // تأكد من أن هذا المسار صحيح

$message = ""; // رسالة لعرض حالة العملية (تعديل/خطأ)
$car_data = null; // سيحتوي على بيانات السيارة المراد تعديلها
$upload_dir = 'uploads/car_attachments/'; // مسار حفظ المرفقات

// إنشاء مجلد الرفع إذا لم يكن موجودًا
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// 1. جلب ID السيارة من الرابط (URL)
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $car_id_get = $_GET['id'];

    // 2. تحديث بيانات السيارة إذا تم إرسال النموذج (POST)
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['car_id'])) {
        $car_id_post = $_POST['car_id'];
        if ($car_id_get == $car_id_post) {
            
            // تهيئة متغيرات الحقول
            $owner_id_number = $_POST['owner_id_number'] ?? '';
            $owner_name = $_POST['owner_name'] ?? '';
            $car_type = $_POST['car_type'] ?? '';
            $car_model = $_POST['car_model'] ?? '';
            $car_color = $_POST['car_color'] ?? '';
            $vehicle_category = $_POST['vehicle_category'] ?? '';
            $serial_number = $_POST['serial_number'] ?? '';
            $chassis_number = $_POST['chassis_number'] ?? '';
            $vehicle_trim = $_POST['vehicle_trim'] ?? '';
            $plate_number = $_POST['plate_number'] ?? '';
            $plate_letters_ar = $_POST['plate_letters_ar'] ?? '';
            $plate_letters_en = $_POST['plate_letters_en'] ?? '';
            $license_expiry_date = $_POST['license_expiry_date'] ?? '';
            $insurance_expiry_date = $_POST['insurance_expiry_date'] ?? '';
            $inspection_expiry_date = $_POST['inspection_expiry_date'] ?? '';

            // حقول الملفات الجديدة
            $license_file = null;
            $insurance_file = null;
            $inspection_file = null;
            $operation_card_file = null;
            $other_file = null;

            // معالجة رفع الملفات
            $update_fields = [];
            $update_params = [];
            $param_types = "";

            function handleFileUpload($fileInputName, $uploadDir, $conn, &$update_fields, &$update_params, &$param_types) {
                if (isset($_FILES[$fileInputName]) && $_FILES[$fileInputName]['error'] === UPLOAD_ERR_OK) {
                    $fileTmpPath = $_FILES[$fileInputName]['tmp_name'];
                    $fileName = basename($_FILES[$fileInputName]['name']);
                    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                    $newFileName = uniqid() . '.' . $fileExtension;
                    $destPath = $uploadDir . $newFileName;

                    if (move_uploaded_file($fileTmpPath, $destPath)) {
                        $update_fields[] = "`" . $fileInputName . "` = ?";
                        $update_params[] = $newFileName;
                        $param_types .= "s";
                        return true;
                    } else {
                        // Handle file upload error
                        return false;
                    }
                }
                return true;
            }

            handleFileUpload('license_file', $upload_dir, $conn, $update_fields, $update_params, $param_types);
            handleFileUpload('insurance_file', $upload_dir, $conn, $update_fields, $update_params, $param_types);
            handleFileUpload('inspection_file', $upload_dir, $conn, $update_fields, $update_params, $param_types);
            handleFileUpload('operation_card_file', $upload_dir, $conn, $update_fields, $update_params, $param_types);
            handleFileUpload('other_file', $upload_dir, $conn, $update_fields, $update_params, $param_types);


            // بناء استعلام التحديث
            $sql_update = "UPDATE car_db SET 
                owner_id_number = ?, owner_name = ?, car_type = ?, car_model = ?, car_color = ?, 
                vehicle_category = ?, serial_number = ?, chassis_number = ?, vehicle_trim = ?, 
                plate_number = ?, plate_letters_ar = ?, plate_letters_en = ?, 
                license_expiry_date = ?, insurance_expiry_date = ?, inspection_expiry_date = ?
                " . (!empty($update_fields) ? ", " . implode(', ', $update_fields) : "") . "
                WHERE id = ?";

            $stmt_update = $conn->prepare($sql_update);

            if ($stmt_update === false) {
                $message = "<div class='alert error'><i class='fas fa-times-circle'></i> خطأ في تهيئة استعلام التحديث: " . $conn->error . "</div>";
            } else {
                $bind_params = array_merge(
                    [$owner_id_number, $owner_name, $car_type, $car_model, $car_color,
                    $vehicle_category, $serial_number, $chassis_number, $vehicle_trim,
                    $plate_number, $plate_letters_ar, $plate_letters_en,
                    $license_expiry_date, $insurance_expiry_date, $inspection_expiry_date],
                    $update_params,
                    [$car_id_post]
                );

                $param_types_all = str_repeat("s", count($bind_params) - 1) . "i";
                
                $stmt_update->bind_param($param_types_all, ...$bind_params);
                
                if ($stmt_update->execute()) {
                    $message = "<div class='alert success'><i class='fas fa-check-circle'></i> تم تحديث بيانات السيارة بنجاح!</div>";
                    // إعادة جلب البيانات المحدثة
                    header("Location: edit_car.php?id=" . $car_id_get . "&message=" . urlencode($message));
                    exit();
                } else {
                    $message = "<div class='alert error'><i class='fas fa-times-circle'></i> خطأ في تحديث البيانات: " . $stmt_update->error . "</div>";
                }
                $stmt_update->close();
            }
        }
    }

    // جلب بيانات السيارة من قاعدة البيانات باستخدام Prepared Statement
    $stmt_fetch = $conn->prepare("SELECT
                                        id, owner_id_number, owner_name, car_type, car_model, car_color,
                                        vehicle_category, serial_number, chassis_number, vehicle_trim,
                                        plate_number, plate_letters_ar, plate_letters_en,
                                        license_expiry_date, insurance_expiry_date, inspection_expiry_date,
                                        license_file, insurance_file, inspection_file, operation_card_file, other_file
                                      FROM car_db
                                      WHERE id = ?"); 

    if ($stmt_fetch === false) {
        $message = "<div class='alert error'><i class='fas fa-times-circle'></i> خطأ في تهيئة استعلام الجلب: " . $conn->error . "</div>";
    } else {
        $stmt_fetch->bind_param("i", $car_id_get);
        $stmt_fetch->execute();
        $result_fetch = $stmt_fetch->get_result();

        if ($result_fetch->num_rows > 0) {
            $car_data = $result_fetch->fetch_assoc();
        } else {
            $message = "<div class='alert error'><i class='fas fa-exclamation-triangle'></i> لم يتم العثور على السيارة المطلوبة للتعديل.</div>";
            $car_data = null; // تأكد من أن البيانات فارغة لعدم عرض نموذج التعديل
        }
        $stmt_fetch->close();
    }
} else {
    // إذا لم يتم تمرير ID، يمكن إعادة التوجيه أو عرض رسالة خطأ
    $message = "<div class='alert error'><i class='fas fa-exclamation-triangle'></i> لم يتم تحديد معرف السيارة.</div>";
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <title>تعديل بيانات سيارة</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #ffffff; /* تم تعيين الخلفية إلى اللون الأبيض */
            color: #333;
        }
        .container {
            max-width: 1000px;
        }
        .card {
            background-color: #fff;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .form-input {
            border: 1px solid #ccc;
            border-radius: 8px;
            padding: 10px;
            width: 100%;
        }
        .form-label {
            font-weight: bold;
            color: #555;
        }
        .btn {
            padding: 12px 24px;
            border-radius: 9999px;
            font-weight: 700;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
        }
        .btn-primary {
            background-color: #1f2937;
            color: white;
        }
        .btn-primary:hover {
            background-color: #374151;
        }
        .btn-cancel {
            background-color: #ef4444;
            color: white;
        }
        .btn-cancel:hover {
            background-color: #dc2626;
        }
        .alert {
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            font-weight: 700;
        }
        .alert.error {
            background-color: #fecaca;
            color: #b91c1c;
        }
        .alert.success {
            background-color: #d1fae5;
            color: #065f46;
        }
        .alert i {
            margin-left: 0.5rem;
        }
        .file-upload-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border: 2px dashed #d1d5db; /* لون رمادي فاتح */
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            background-color: #f3f4f6; /* لون خلفية رمادي فاتح */
        }
        .file-upload-container:hover {
            background-color: #e5e7eb; /* لون رمادي أفتح عند التحويم */
            border-color: #9ca3af;
        }
        .file-upload-container input[type="file"] {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            opacity: 0;
            cursor: pointer;
        }
        .file-upload-container .file-info {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        /* تنسيقات النافذة المنبثقة (Modal) */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.75);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            visibility: hidden;
            opacity: 0;
            transition: visibility 0s, opacity 0.3s;
        }
        .modal.open {
            visibility: visible;
            opacity: 1;
        }
        .modal-content {
            background-color: white;
            padding: 20px;
            border-radius: 12px;
            width: 90%;
            height: 90%;
            max-width: 1000px;
            max-height: 800px;
            position: relative;
            display: flex;
            flex-direction: column;
        }
        .modal-close {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #ef4444;
            color: white;
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            font-size: 1.2rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .pdf-viewer {
            flex-grow: 1;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
        }
    </style>
</head>
<body class="p-8">
    <div class="container mx-auto p-6">
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-gray-800">تعديل بيانات سيارة</h1>
        </div>
        
        <?php echo $message; ?>

        <?php if ($car_data): ?>
        <form action="edit_car.php?id=<?php echo $car_data['id']; ?>" method="POST" enctype="multipart/form-data" class="card rounded-2xl p-8">
            <input type="hidden" name="car_id" value="<?php echo htmlspecialchars($car_data['id']); ?>">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                <!-- حقول البيانات الأساسية -->
                <div>
                    <label for="owner_id_number" class="block text-lg form-label mb-2">رقم هوية/إقامة المالك:</label>
                    <input type="text" id="owner_id_number" name="owner_id_number" class="form-input" value="<?php echo htmlspecialchars($car_data['owner_id_number'] ?? ''); ?>" required>
                </div>
                <div>
                    <label for="owner_name" class="block text-lg form-label mb-2">اسم المالك:</label>
                    <input type="text" id="owner_name" name="owner_name" class="form-input" value="<?php echo htmlspecialchars($car_data['owner_name'] ?? ''); ?>" required>
                </div>
                <div>
                    <label for="car_type" class="block text-lg form-label mb-2">نوع السيارة:</label>
                    <input type="text" id="car_type" name="car_type" class="form-input" value="<?php echo htmlspecialchars($car_data['car_type'] ?? ''); ?>" required>
                </div>
                <div>
                    <label for="car_model" class="block text-lg form-label mb-2">موديل السيارة:</label>
                    <input type="text" id="car_model" name="car_model" class="form-input" value="<?php echo htmlspecialchars($car_data['car_model'] ?? ''); ?>">
                </div>
                <div>
                    <label for="car_color" class="block text-lg form-label mb-2">لون السيارة:</label>
                    <input type="text" id="car_color" name="car_color" class="form-input" value="<?php echo htmlspecialchars($car_data['car_color'] ?? ''); ?>">
                </div>
                <div>
                    <label for="vehicle_category" class="block text-lg form-label mb-2">فئة المركبة:</label>
                    <input type="text" id="vehicle_category" name="vehicle_category" class="form-input" value="<?php echo htmlspecialchars($car_data['vehicle_category'] ?? ''); ?>">
                </div>
                <div>
                    <label for="serial_number" class="block text-lg form-label mb-2">الرقم التسلسلي:</label>
                    <input type="text" id="serial_number" name="serial_number" class="form-input" value="<?php echo htmlspecialchars($car_data['serial_number'] ?? ''); ?>">
                </div>
                <div>
                    <label for="chassis_number" class="block text-lg form-label mb-2">رقم الهيكل (الشاسيه):</label>
                    <input type="text" id="chassis_number" name="chassis_number" class="form-input" value="<?php echo htmlspecialchars($car_data['chassis_number'] ?? ''); ?>">
                </div>
             
                <div>
                    <label for="plate_number" class="block text-lg form-label mb-2">رقم اللوحة:</label>
                    <input type="text" id="plate_number" name="plate_number" class="form-input" value="<?php echo htmlspecialchars($car_data['plate_number'] ?? ''); ?>">
                </div>
                <div>
                    <label for="plate_letters_ar" class="block text-lg form-label mb-2">حروف اللوحة (عربي):</label>
                    <input type="text" id="plate_letters_ar" name="plate_letters_ar" class="form-input" value="<?php echo htmlspecialchars($car_data['plate_letters_ar'] ?? ''); ?>">
                </div>
                <div>
                    <label for="plate_letters_en" class="block text-lg form-label mb-2">حروف اللوحة (إنجليزي):</label>
                    <input type="text" id="plate_letters_en" name="plate_letters_en" class="form-input" value="<?php echo htmlspecialchars($car_data['plate_letters_en'] ?? ''); ?>">
                </div>
                <div>
                    <label for="license_expiry_date" class="block text-lg form-label mb-2">تاريخ انتهاء الرخصة:</label>
                    <input type="date" id="license_expiry_date" name="license_expiry_date" class="form-input" value="<?php echo htmlspecialchars($car_data['license_expiry_date'] ?? ''); ?>">
                </div>
                <div>
                    <label for="insurance_expiry_date" class="block text-lg form-label mb-2">تاريخ انتهاء التأمين:</label>
                    <input type="date" id="insurance_expiry_date" name="insurance_expiry_date" class="form-input" value="<?php echo htmlspecialchars($car_data['insurance_expiry_date'] ?? ''); ?>">
                </div>
                <div>
                    <label for="inspection_expiry_date" class="block text-lg form-label mb-2">تاريخ انتهاء الفحص:</label>
                    <input type="date" id="inspection_expiry_date" name="inspection_expiry_date" class="form-input" value="<?php echo htmlspecialchars($car_data['inspection_expiry_date'] ?? ''); ?>">
                </div>
            </div>

            <!-- حقول المرفقات -->
            <div class="mb-8 p-6 rounded-xl bg-gray-100">
                <h2 class="text-2xl font-bold text-gray-800 mb-4">المرفقات</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- مرفق رخصة السير -->
                    <div>
                        <label for="license_file" class="block text-lg form-label mb-2">رخصة السير (PDF فقط):</label>
                        <div class="relative">
                            <input type="file" id="license_file" name="license_file" accept=".pdf" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                            <div class="file-upload-container flex-col" data-file-type="license_file">
                                <i class="fas fa-file-upload text-3xl text-gray-500 mb-2"></i>
                                <span class="text-sm text-gray-500 file-status" data-existing-file="<?php echo htmlspecialchars($car_data['license_file'] ?? ''); ?>">
                                    <?php echo !empty($car_data['license_file']) ? "مرفق حالي: " . htmlspecialchars($car_data['license_file']) . " اضغط للاستبدال" : "اسحب وأفلت الملف أو اضغط للرفع"; ?>
                                </span>
                                <?php if (!empty($car_data['license_file'])): ?>
                                    <a href="#" class="text-blue-600 hover:underline mt-2 view-attachment-link" data-file-url="<?php echo $upload_dir . htmlspecialchars($car_data['license_file']); ?>"><span class="text-green-500 mr-1"><i class="fas fa-check-circle"></i></span></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <!-- مرفق التأمين -->
                    <div>
                        <label for="insurance_file" class="block text-lg form-label mb-2">تأمين السيارة (PDF فقط):</label>
                        <div class="relative">
                            <input type="file" id="insurance_file" name="insurance_file" accept=".pdf" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                            <div class="file-upload-container flex-col" data-file-type="insurance_file">
                                <i class="fas fa-file-upload text-3xl text-gray-500 mb-2"></i>
                                <span class="text-sm text-gray-500 file-status" data-existing-file="<?php echo htmlspecialchars($car_data['insurance_file'] ?? ''); ?>">
                                    <?php echo !empty($car_data['insurance_file']) ? "مرفق حالي: " . htmlspecialchars($car_data['insurance_file']) . " اضغط للاستبدال" : "اسحب وأفلت الملف أو اضغط للرفع"; ?>
                                </span>
                                <?php if (!empty($car_data['insurance_file'])): ?>
                                    <a href="#" class="text-blue-600 hover:underline mt-2 view-attachment-link" data-file-url="<?php echo $upload_dir . htmlspecialchars($car_data['insurance_file']); ?>"><span class="text-green-500 mr-1"><i class="fas fa-check-circle"></i></span></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <!-- مرفق نموذج الفحص -->
                    <div>
                        <label for="inspection_file" class="block text-lg form-label mb-2">نموذج الفحص (PDF فقط):</label>
                        <div class="relative">
                            <input type="file" id="inspection_file" name="inspection_file" accept=".pdf" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                            <div class="file-upload-container flex-col" data-file-type="inspection_file">
                                <i class="fas fa-file-upload text-3xl text-gray-500 mb-2"></i>
                                <span class="text-sm text-gray-500 file-status" data-existing-file="<?php echo htmlspecialchars($car_data['inspection_file'] ?? ''); ?>">
                                    <?php echo !empty($car_data['inspection_file']) ? "مرفق حالي: " . htmlspecialchars($car_data['inspection_file']) . " اضغط للاستبدال" : "اسحب وأفلت الملف أو اضغط للرفع"; ?>
                                </span>
                                <?php if (!empty($car_data['inspection_file'])): ?>
                                    <a href="#" class="text-blue-600 hover:underline mt-2 view-attachment-link" data-file-url="<?php echo $upload_dir . htmlspecialchars($car_data['inspection_file']); ?>"><span class="text-green-500 mr-1"><i class="fas fa-check-circle"></i></span></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <!-- مرفق بطاقة التشغيل -->
                    <div>
                        <label for="operation_card_file" class="block text-lg form-label mb-2">بطاقة التشغيل (PDF فقط):</label>
                        <div class="relative">
                            <input type="file" id="operation_card_file" name="operation_card_file" accept=".pdf" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                            <div class="file-upload-container flex-col" data-file-type="operation_card_file">
                                <i class="fas fa-file-upload text-3xl text-gray-500 mb-2"></i>
                                <span class="text-sm text-gray-500 file-status" data-existing-file="<?php echo htmlspecialchars($car_data['operation_card_file'] ?? ''); ?>">
                                    <?php echo !empty($car_data['operation_card_file']) ? "مرفق حالي: " . htmlspecialchars($car_data['operation_card_file']) . " اضغط للاستبدال" : "اسحب وأفلت الملف أو اضغط للرفع"; ?>
                                </span>
                                <?php if (!empty($car_data['operation_card_file'])): ?>
                                    <a href="#" class="text-blue-600 hover:underline mt-2 view-attachment-link" data-file-url="<?php echo $upload_dir . htmlspecialchars($car_data['operation_card_file']); ?>"><span class="text-green-500 mr-1"><i class="fas fa-check-circle"></i></span></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <!-- مرفق أخرى -->
                    <div>
                        <label for="other_file" class="block text-lg form-label mb-2">مرفق أخرى (PDF فقط):</label>
                        <div class="relative">
                            <input type="file" id="other_file" name="other_file" accept=".pdf" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                            <div class="file-upload-container flex-col" data-file-type="other_file">
                                <i class="fas fa-file-upload text-3xl text-gray-500 mb-2"></i>
                                <span class="text-sm text-gray-500 file-status" data-existing-file="<?php echo htmlspecialchars($car_data['other_file'] ?? ''); ?>">
                                    <?php echo !empty($car_data['other_file']) ? "مرفق حالي: " . htmlspecialchars($car_data['other_file']) . " اضغط للاستبدال" : "اسحب وأفلت الملف أو اضغط للرفع"; ?>
                                </span>
                                <?php if (!empty($car_data['other_file'])): ?>
                                    <a href="#" class="text-blue-600 hover:underline mt-2 view-attachment-link" data-file-url="<?php echo $upload_dir . htmlspecialchars($car_data['other_file']); ?>"><span class="text-green-500 mr-1"><i class="fas fa-check-circle"></i></span></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-8 flex justify-center space-x-4 space-x-reverse">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> حفظ التعديلات</button>
                <a href="cars_dashboard.php" class="btn btn-cancel"><i class="fas fa-times-circle"></i> إلغاء والعودة</a>
            </div>
        </form>
        <?php endif; ?>
    </div>

    <!-- النافذة المنبثقة لمعاينة PDF -->
    <div id="pdf-modal" class="modal">
        <div class="modal-content">
            <button id="modal-close-btn" class="modal-close">
                <i class="fas fa-times"></i>
            </button>
            <iframe id="pdf-viewer" class="pdf-viewer" frameborder="0"></iframe>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const fileUploadContainers = document.querySelectorAll('.file-upload-container');
            const pdfModal = document.getElementById('pdf-modal');
            const pdfViewer = document.getElementById('pdf-viewer');
            const modalCloseBtn = document.getElementById('modal-close-btn');
            const attachmentLinks = document.querySelectorAll('.view-attachment-link');

            // وظيفة لإغلاق النافذة المنبثقة
            function closeModal() {
                pdfModal.classList.remove('open');
                pdfViewer.src = ''; // مسح الرابط لمنع التحميل في الخلفية
            }

            // الاستماع لحدث النقر على روابط المرفقات
            attachmentLinks.forEach(link => {
                link.addEventListener('click', (event) => {
                    event.preventDefault(); // منع الانتقال إلى الرابط
                    const fileUrl = event.currentTarget.dataset.fileUrl;
                    if (fileUrl) {
                        pdfViewer.src = fileUrl;
                        pdfModal.classList.add('open');
                    }
                });
            });

            // الاستماع لحدث النقر على زر الإغلاق
            modalCloseBtn.addEventListener('click', closeModal);

            // الاستماع لحدث النقر خارج محتوى النافذة المنبثقة
            pdfModal.addEventListener('click', (event) => {
                if (event.target === pdfModal) {
                    closeModal();
                }
            });

            // كود معالجة واجهة المستخدم للمرفقات
            fileUploadContainers.forEach(container => {
                const fileInput = container.previousElementSibling;
                const fileStatusSpan = container.querySelector('.file-status');
                const originalText = fileStatusSpan.textContent;
                
                fileInput.addEventListener('change', (event) => {
                    if (event.target.files.length > 0) {
                        const newFileName = event.target.files[0].name;
                        const existingFile = fileStatusSpan.dataset.existingFile;
                        
                        if (existingFile) {
                            fileStatusSpan.innerHTML = `
                                <span class="text-red-500 font-bold">هناك مرفق حالي:</span>
                                <span class="block mt-1">هل تود استبداله بـ "${newFileName}"؟</span>
                            `;
                        } else {
                            fileStatusSpan.textContent = `تم اختيار الملف: ${newFileName}`;
                        }
                    } else {
                        // إذا تم إلغاء اختيار الملف، أعد النص الأصلي
                        fileStatusSpan.textContent = originalText;
                    }
                });
            });
        });
    </script>
</body>
</html>
