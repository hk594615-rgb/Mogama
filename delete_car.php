<?php
session_start(); // بدء الجلسة، يجب أن يكون هذا أول سطر في ملف PHP

// تضمين ملف الاتصال بقاعدة البيانات
include 'dbconnect.php';

$message = ""; // رسالة لعرض حالة العملية (نجاح/فشل/إلغاء)
$car_id = null; // معرف السيارة المراد حذفها
$car_info_display = ""; // لعرض معلومات السيارة المحذوفة
$countdown_time = 15; // المهلة الكلية للحذف بالثواني
$confirm_button_delay = 5; // يظهر زر التأكيد بعد هذا العدد من الثواني من بدء العد

// --- معالجة طلبات المستخدم (إلغاء، تأكيد، أو مجرد فتح الصفحة) ---

// 1. معالجة طلب إلغاء الحذف (عند النقر على زر "إلغاء الحذف")
if (isset($_GET['action']) && $_GET['action'] === 'cancel_delete') {
    if (isset($_SESSION['delete_car_id'])) {
        unset($_SESSION['delete_car_id']); // إزالة معرف السيارة من الجلسة
        unset($_SESSION['delete_start_time']); // إزالة وقت بدء العد من الجلسة
        $message = "<div class='alert success'><i class='fas fa-check-circle'></i> تم إلغاء عملية الحذف بنجاح! يمكنك العودة الآن.</div>";
     $_SESSION['status_message'] = "<div class='alert success'><i class='fas fa-check-circle'></i> تم إلغاء عملية حذف السيارة بنجاح!</div>";
        header("Location: cars_dashboard.php");
        exit(); // هام جداً لضمان عدم تنفيذ أي كود بعد إعادة التوجيه
    } else {
        $_SESSION['status_message'] = "<div class='alert warning'><i class='fas fa-info-circle'></i> لا توجد عملية حذف معلقة لإلغائها.</div>";
        header("Location: cars_dashboard.php");
        exit();
    }
}

// 2. جلب ID السيارة عند تحميل الصفحة لأول مرة أو الانتقال إليها
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $car_id = $conn->real_escape_string($_GET['id']);

    // جلب معلومات السيارة للعرض في الواجهة
    $sql_fetch_car = "SELECT owner_name, car_model, plate_number FROM car_db WHERE id = '$car_id'";
    $result_fetch_car = $conn->query($sql_fetch_car);
    if ($result_fetch_car && $result_fetch_car->num_rows > 0) {
        $car_details = $result_fetch_car->fetch_assoc();
        $car_info_display = "اسم المالك: " . htmlspecialchars($car_details['owner_name']) . " | موديل السيارة: " . htmlspecialchars($car_details['car_model']) . " | رقم اللوحة: " . htmlspecialchars($car_details['plate_number']);
    } else {
        $message = "<div class='alert error'><i class='fas fa-exclamation-triangle'></i> لم يتم العثور على بيانات السيارة (ID: " . htmlspecialchars($car_id) . ").</div>";
        $car_id = null; // لكي لا يتم تشغيل العد التنازلي إذا لم يتم العثور على السيارة
    }

    // بدء العد التنازلي إذا كانت هذه عملية حذف جديدة أو تم تحديث الصفحة
    // نتأكد أن الـ ID الحالي هو نفس الـ ID المخزن بالجلسة لتجنب الخلط بين عمليات حذف مختلفة
    if ($car_id && (!isset($_SESSION['delete_car_id']) || $_SESSION['delete_car_id'] !== $car_id)) {
        $_SESSION['delete_car_id'] = $car_id;
        $_SESSION['delete_start_time'] = time(); // تسجيل وقت بدء العد التنازلي
    }

} else {
    // إذا لم يتم تمرير ID للسيارة، نعيد المستخدم إلى لوحة التحكم
    header("Location: cars_dashboard.php");
    exit();
}

// 3. معالجة تأكيد الحذف اليدوي أو الحذف التلقائي بعد انتهاء المهلة
$current_time = time();
$time_elapsed = 0;
if (isset($_SESSION['delete_start_time'])) {
    $time_elapsed = $current_time - $_SESSION['delete_start_time'];
}

// تحقق إذا كانت السيارة ما زالت موجودة في الجلسة وللتأكد أنها هي السيارة الحالية
if (isset($_SESSION['delete_car_id']) && $_SESSION['delete_car_id'] === $car_id) {

    // إذا تم الضغط على زر "تأكيد الحذف الآن"
    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['confirm_delete'])) {
        $sql_delete = "DELETE FROM car_db WHERE id = '" . $_SESSION['delete_car_id'] . "'";
        if ($conn->query($sql_delete) === TRUE) {
            $message = "<div class='alert success'><i class='fas fa-check-circle'></i> تم حذف السيارة بنجاح (تأكيد يدوي).</div>";
            unset($_SESSION['delete_car_id']);
            unset($_SESSION['delete_start_time']);
            // إعادة توجيه سريعة بعد الحذف الناجح
            echo "<script>setTimeout(function(){ window.location.href = 'cars_dashboard.php'; }, 1500);</script>";
            exit(); // منع عرض باقي الـ HTML بعد إعادة التوجيه
        } else {
            $message = "<div class='alert error'><i class='fas fa-times-circle'></i> خطأ في حذف السيارة: " . $conn->error . "</div>";
        }
    }
    // إذا انتهت المهلة ولم يتم إلغاء أو تأكيد الحذف
    elseif ($time_elapsed >= $countdown_time) {
        $sql_delete = "DELETE FROM car_db WHERE id = '" . $_SESSION['delete_car_id'] . "'";
        if ($conn->query($sql_delete) === TRUE) {
            $message = "<div class='alert success'><i class='fas fa-check-circle'></i> انتهت المهلة، تم حذف السيارة تلقائياً.</div>";
            unset($_SESSION['delete_car_id']);
            unset($_SESSION['delete_start_time']);
            // إعادة توجيه سريعة بعد الحذف التلقائي
            echo "<script>setTimeout(function(){ window.location.href = 'cars_dashboard.php'; }, 1500);</script>";
            exit(); // منع عرض باقي الـ HTML بعد إعادة التوجيه
        } else {
            $message = "<div class='alert error'><i class='fas fa-times-circle'></i> خطأ في حذف السيارة تلقائياً: " . $conn->error . "</div>";
        }
    }
} elseif (isset($_SESSION['delete_car_id']) && $_SESSION['delete_car_id'] !== $car_id) {
    // حالة نادرة: إذا كان هناك ID سيارة مختلف في الجلسة عن ID السيارة الحالي
    // يمكن هنا مسح الجلسة السابقة أو إجبار المستخدم على إلغائها
    unset($_SESSION['delete_car_id']);
    unset($_SESSION['delete_start_time']);
    // ثم إعادة تحميل الصفحة لتبدأ عملية جديدة للسيارة الحالية
    header("Location: delete_car.php?id=" . htmlspecialchars($car_id));
    exit();
}

$conn->close(); // إغلاق الاتصال بقاعدة البيانات
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تأكيد حذف سيارة</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* الأنماط العامة */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f0f2f5;
            color: #333;
            direction: rtl;
            text-align: right; /* محاذاة النص لليمين */
            line-height: 1.6;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh; /* لجعل المحتوى يتوسط الشاشة عمودياً */
        }

        .container {
            max-width: 650px; /* زيادة العرض قليلاً لاستيعاب معلومات السيارة */
            margin: 30px auto;
            background-color: #ffffff;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            text-align: center;
            position: relative;
            overflow: hidden; /* لإخفاء أي جزء زائد من الرسوم المتحركة للخلفية */
        }

        h2 {
            color: #e74c3c; /* أحمر داكن للحذف */
            font-size: 2.5em;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            font-weight: 600;
        }
        h2 .fas {
            font-size: 1.2em;
        }

        /* رسائل التنبيه */
        .alert {
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 8px;
            font-weight: bold;
            text-align: center;
            animation: fadeIn 0.5s ease-out;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .alert.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .alert.warning {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }
        .alert i {
            font-size: 1.3em;
        }

        /* معلومات السيارة */
        .car-info-display {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 30px;
            font-size: 1.1em;
            color: #555;
            display: inline-block;
            max-width: 90%;
            overflow-wrap: break-word;
            line-height: 1.8;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .car-info-display strong {
            color: #2c3e50;
        }


        /* شريط العد التنازلي */
        .countdown-bar-container {
            width: 100%;
            background-color: #e0e0e0;
            border-radius: 5px;
            height: 25px; /* زيادة الارتفاع لظهور أوضح */
            margin: 25px 0 35px;
            overflow: hidden;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.1);
            position: relative;
        }

        .countdown-bar {
            height: 100%;
            width: 100%;
            background-color: #2ecc71; /* يبدأ أخضر */
            border-radius: 5px;
            transform-origin: right; /* يتقلص من اليمين لليسار */
            transition: width linear 1s, background-color 0.5s ease; /* انتقال سلس للعرض واللون */
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            font-weight: bold;
            font-size: 1em; /* حجم الخط داخل الشريط */
            position: relative;
            z-index: 1;
        }

        /* الأزرار */
        .button-group {
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap; /* لجعل الأزرار تتوزع بشكل جيد في الشاشات الصغيرة */
            margin-top: 20px;
        }

        .btn {
            padding: 14px 30px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-size: 1.1em;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
            color: white;
            min-width: 180px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1); /* ظل خفيف افتراضي */
        }

        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15); /* ظل أكبر عند التمرير */
        }

        .btn-confirm-delete {
            background: linear-gradient(45deg, #e74c3c, #c0392b); /* أحمر */
            display: none; /* مخفي في البداية */
        }
        .btn-confirm-delete:hover {
            background: linear-gradient(45deg, #c0392b, #e74c3c);
        }

        .btn-cancel-delete {
            background: linear-gradient(45deg, #3498db, #2980b9); /* أزرق للتراجع */
        }
        .btn-cancel-delete:hover {
            background: linear-gradient(45deg, #2980b9, #3498db);
        }

        .btn-back { /* زر العودة إذا لم تكن هناك عملية حذف نشطة */
            background: linear-gradient(45deg, #95a5a6, #7f8c8d); /* رمادي */
        }
        .btn-back:hover {
            background: linear-gradient(45deg, #7f8c8d, #95a5a6);
        }

        /* نص التأكيد */
        .confirmation-text {
            font-size: 1.2em;
            color: #666;
            margin-bottom: 20px;
            line-height: 1.8;
        }

        .countdown-number {
            font-size: 1.5em;
            font-weight: bold;
            color: #e74c3c;
            margin: 0 5px;
        }
        /* الرسوم المتحركة للخلفية (فكرة مذهلة ومذهلة) */
        .background-animation {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            /* تدرج شعاعي يبدأ من المنتصف بلون أحمر شفاف ويتلاشى */
            background: radial-gradient(circle at center, rgba(231, 76, 60, 0.08) 0%, rgba(231, 76, 60, 0) 70%);
            animation: pulse 2s infinite alternate; /* حركة نبضية */
            z-index: 0; /* ليكون خلف المحتوى الرئيسي */
            pointer-events: none; /* لكي لا تعترض النقرات */
        }

        @keyframes pulse {
            0% { transform: scale(1); opacity: 0.8; }
            100% { transform: scale(1.1); opacity: 0.5; }
        }

        /* التجاوبية */
        @media (max-width: 768px) {
            .container {
                margin: 20px;
                padding: 30px 20px; /* تقليل البادينغ الأفقي */
            }
            h2 {
                font-size: 2em;
            }
            .btn {
                width: 90%; /* عرض أكبر للأزرار */
                min-width: unset; /* إلغاء الحد الأدنى للعرض */
            }
            .button-group {
                flex-direction: column; /* ترتيب الأزرار عمودياً */
                align-items: center; /* توسيط الأزرار */
            }
            .car-info-display {
                font-size: 1em;
                padding: 12px;
            }
            .countdown-bar-container {
                height: 20px;
                margin: 20px 0 25px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="background-animation"></div>

        <h2><i class="fas fa-trash-alt"></i> تأكيد الحذف</h2>

        <?php echo $message; // عرض رسائل العملية ?>

        <?php
        // يتم عرض العد التنازلي والأزرار فقط إذا كانت عملية حذف نشطة و ID السيارة موجود
        // وكذلك إذا لم يكن هناك رسالة نجاح/خطأ توحي بأن العملية انتهت
        $show_countdown_and_buttons = ($car_id && (
            (isset($_SESSION['delete_car_id']) && $_SESSION['delete_car_id'] === $car_id && $time_elapsed < $countdown_time) ||
            (isset($_GET['action']) && $_GET['action'] === 'cancel_delete' && strpos($message, 'تم إلغاء عملية الحذف') !== false && !isset($_SESSION['delete_car_id']))
        ));

        // إذا كانت هناك عملية حذف نشطة أو تم إلغاؤها للتو
        if ($show_countdown_and_buttons):
        ?>
            <p class="confirmation-text">
                أنت على وشك حذف بيانات السيارة التالية: <br>
                <strong class="car-info-display"><?php echo $car_info_display; ?></strong>
                <br>
                سيتم الحذف نهائياً خلال <span id="countdown" class="countdown-number"></span> ثوانٍ ما لم تتراجع.
            </p>

            <div class="countdown-bar-container">
                <div class="countdown-bar" id="countdownBar"></div>
            </div>

            <form id="deleteForm" action="delete_car.php?id=<?php echo htmlspecialchars($car_id); ?>" method="POST">
                <div class="button-group">
                    <button type="submit" name="confirm_delete" id="confirmDeleteBtn" class="btn btn-confirm-delete">
                        <i class="fas fa-check-circle"></i> تأكيد الحذف الآن
                    </button>
                    <a href="delete_car.php?action=cancel_delete" class="btn btn-cancel-delete">
                        <i class="fas fa-undo-alt"></i> إلغاء الحذف
                    </a>
                </div>
            </form>
        <?php else: // إذا لم تكن هناك عملية حذف نشطة أو تم إتمام الحذف ?>
            <p class="confirmation-text" style="font-size:1.5em; color:#3498db;">
                <?php if (strpos($message, 'تم حذف السيارة بنجاح') === false && strpos($message, 'خطأ في حذف السيارة') === false): ?>
                    لا توجد عملية حذف معلقة حالياً لهذه السيارة.
                <?php endif; ?>
            </p>
            <div class="button-group">
                <a href="cars_dashboard.php" class="btn btn-back"><i class="fas fa-arrow-right"></i> العودة إلى لوحة التحكم</a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // كود JavaScript للتحكم في العد التنازلي وتفاعل الأزرار
        document.addEventListener('DOMContentLoaded', function() {
            const countdownElement = document.getElementById('countdown');
            const countdownBar = document.getElementById('countdownBar');
            const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
            const deleteForm = document.getElementById('deleteForm');

            // قيم المهلة من PHP
            const countdownTime = <?php echo $countdown_time; ?>;
            const confirmButtonDelay = <?php echo $confirm_button_delay; ?>;
            
            // احسب الوقت المتبقي بناءً على وقت بدء الجلسة المخزن في PHP
            const startTime = <?php echo isset($_SESSION['delete_start_time']) ? $_SESSION['delete_start_time'] : '0'; ?>;
            let timeLeft = countdownTime - (Math.floor(Date.now() / 1000) - startTime);

            // تأكد أن العناصر موجودة قبل محاولة تحديثها
            if (!countdownElement || !countdownBar || !confirmDeleteBtn || !deleteForm) {
                console.warn("أحد عناصر العد التنازلي غير موجود. قد لا يعمل العداد بشكل صحيح.");
                return; // إنهاء السكريبت إذا كانت العناصر غير موجودة
            }

            // إذا انتهت المهلة عند تحميل الصفحة، دع PHP يقوم بمعالجة الحذف التلقائي
            if (timeLeft <= 0) {
                countdownElement.innerText = "0";
                countdownBar.style.width = '0%';
                countdownBar.style.backgroundColor = '#e74c3c'; // أحمر
                confirmDeleteBtn.style.display = 'none'; // إخفاء زر التأكيد
                // PHP سيتعامل مع الحذف التلقائي عند تحميل الصفحة إذا انتهت المهلة
                return; 
            }

            const updateCountdown = () => {
                if (timeLeft <= 0) {
                    clearInterval(countdownInterval);
                    countdownElement.innerText = "0";
                    countdownBar.style.width = '0%';
                    countdownBar.style.backgroundColor = '#e74c3c'; // أحمر
                    confirmDeleteBtn.style.display = 'none'; // إخفاء زر التأكيد
                    // هنا يمكننا إرسال النموذج تلقائياً إذا لم يكن قد تم الحذف بواسطة PHP
                    // ولكن يفضل الاعتماد على معالجة PHP عند إعادة التحميل أو الانتقال
                    // deleteForm.submit(); // ألغِ التعليق إذا أردت إرسال النموذج تلقائياً من JS
                    return;
                }

                countdownElement.innerText = timeLeft;
                
                // تحديث شريط التقدم ولونه
                const percentage = (timeLeft / countdownTime) * 100;
                countdownBar.style.width = percentage + '%';

                if (timeLeft <= 5) {
                    countdownBar.style.backgroundColor = '#e74c3c'; // أحمر: 5 ثوانٍ أو أقل
                } else if (timeLeft <= 10) {
                    countdownBar.style.backgroundColor = '#f39c12'; // برتقالي: بين 6 و 10 ثوانٍ
                } else {
                    countdownBar.style.backgroundColor = '#2ecc71'; // أخضر: أكثر من 10 ثوانٍ
                }

                // إظهار زر التأكيد بعد تأخير معين
                if (timeLeft <= (countdownTime - confirmButtonDelay)) {
                    confirmDeleteBtn.style.display = 'inline-flex';
                }

                timeLeft--;
            };

            // تشغيل التحديث الأول فورًا
            updateCountdown();
            // ثم تحديث كل ثانية
            const countdownInterval = setInterval(updateCountdown, 1000);
        });
    </script>
</body>
</html>