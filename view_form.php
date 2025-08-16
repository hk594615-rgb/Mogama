<?php
session_start(); // تأكد من بدء الجلسة إذا كنت تستخدمها
include 'dbconnect.php'; // تضمين ملف الاتصال بقاعدة البيانات

$car_id = null;
$car_data = null;
$form_details_html = ""; // لجمع تفاصيل الاستمارة أو السيارة

// التحقق من وجود ID السيارة في الرابط
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $car_id = $conn->real_escape_string($_GET['id']);

    // 1. جلب معلومات السيارة الأساسية
    // تأكد أن اسم الجدول 'car_db' هو الاسم الصحيح لجدول السيارات في قاعدة بياناتك.
    // إذا كان اسمه 'cars' كما في الأمثلة الأولى، فقم بتغييره هنا.
    $sql_car = "SELECT * FROM car_db WHERE id = '$car_id'";
    $result_car = $conn->query($sql_car);

    if ($result_car && $result_car->num_rows > 0) {
        $car_data = $result_car->fetch_assoc();

        // 2. بناء تفاصيل الاستمارة (البيانات التي سيتم عرضها)
        // تأكد من أن أسماء الأعمدة (مثل owner_name, car_model, plate_number, إلخ)
        // تتطابق تمامًا مع أسماء الأعمدة في جدول car_db الخاص بك.
        $form_details_html .= "<div class='section-header animate-on-load' style='animation-delay: 0.5s;'><i class='fas fa-car'></i> معلومات السيارة الأساسية</div>";
        $form_details_html .= "<div class='info-grid'>";
        $form_details_html .= "<p class='animate-on-load' style='animation-delay: 0.6s;'><i class='fas fa-tag icon-label'></i> <strong>ID:</strong> " . htmlspecialchars($car_data['id']) . "</p>";
        $form_details_html .= "<p class='animate-on-load' style='animation-delay: 0.7s;'><i class='fas fa-user icon-label'></i> <strong>اسم المالك:</strong> " . htmlspecialchars($car_data['owner_name']) . "</p>";
        $form_details_html .= "<p class='animate-on-load' style='animation-delay: 0.8s;'><i class='fas fa-car-alt icon-label'></i> <strong>موديل السيارة:</strong> " . htmlspecialchars($car_data['car_model']) . "</p>";
        $form_details_html .= "<p class='animate-on-load' style='animation-delay: 0.9s;'><i class='fas fa-cog icon-label'></i> <strong>نوع السيارة:</strong> " . htmlspecialchars($car_data['car_type']) . "</p>";
        $form_details_html .= "<p class='animate-on-load' style='animation-delay: 1.0s;'><i class='fas fa-fingerprint icon-label'></i> <strong>رقم الشاسيه:</strong> " . (isset($car_data['chassis_number']) ? htmlspecialchars($car_data['chassis_number']) : 'غير متوفر') . "</p>";
        $form_details_html .= "<p class='animate-on-load' style='animation-delay: 1.1s;'><i class='fas fa-calendar-alt icon-label'></i> <strong>تاريخ الإنشاء:</strong> " . (isset($car_data['created_at']) ? htmlspecialchars(date('Y-m-d H:i', strtotime($car_data['created_at']))) : 'غير متوفر') . "</p>";
        $form_details_html .= "</div>";

        $form_details_html .= "<div class='section-header animate-on-load' style='animation-delay: 1.2s;'><i class='fas fa-id-card'></i> معلومات لوحة الأرقام</div>";
        $form_details_html .= "<div class='info-grid'>";
        $form_details_html .= "<p class='animate-on-load' style='animation-delay: 1.3s;'><i class='fas fa-hashtag icon-label'></i> <strong>رقم اللوحة:</strong> " . htmlspecialchars($car_data['plate_number']) . "</p>";
        $form_details_html .= "<p class='animate-on-load' style='animation-delay: 1.4s;'><i class='fas fa-globe icon-label'></i> <strong>أحرف اللوحة (عربي):</strong> " . (isset($car_data['plate_letters_ar']) ? htmlspecialchars($car_data['plate_letters_ar']) : 'غير متوفر') . "</p>";
        $form_details_html .= "<p class='animate-on-load' style='animation-delay: 1.5s;'><i class='fas fa-font icon-label'></i> <strong>أحرف اللوحة (إنجليزي):</strong> " . (isset($car_data['plate_letters_en']) ? htmlspecialchars($car_data['plate_letters_en']) : 'غير متوفر') . "</p>";
        $form_details_html .= "<p class='animate-on-load' style='animation-delay: 1.6s;'><i class='fas fa-list-ol icon-label'></i> <strong>الرقم التسلسلي:</strong> " . (isset($car_data['serial_number']) ? htmlspecialchars($car_data['serial_number']) : 'غير متوفر') . "</p>";
        $form_details_html .= "</div>";

    } else {
        $form_details_html = "<div class='error-message'><i class='fas fa-exclamation-triangle'></i> لم يتم العثور على بيانات لهذه السيارة (ID: " . htmlspecialchars($car_id) . ").</div>";
    }
} else {
    $form_details_html = "<div class='error-message'><i class='fas fa-info-circle'></i> لم يتم تحديد معرف السيارة.</div>";
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>عرض استمارة السيارة</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* الأنماط العامة */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, #f0f2f5 0%, #e0e5ec 100%); /* تدرج خلفية جذاب */
            color: #333;
            direction: rtl;
            text-align: right;
            display: flex;
            justify-content: center;
            align-items: flex-start; /* تبدأ من الأعلى */
            min-height: 100vh;
            overflow-x: hidden; /* منع التمرير الأفقي */
        }

        /* شريط العنوان العائم (مذهل) */
        .sticky-header {
            position: sticky;
            top: 0;
            width: 100%;
            background-color: rgba(44, 62, 80, 0.95); /* لون أزرق داكن شفاف */
            color: white;
            padding: 15px 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            border-bottom-left-radius: 15px;
            border-bottom-right-radius: 15px;
            transform: translateY(-100%); /* مخفي في البداية */
            animation: slideInHeader 0.6s ease-out forwards; /* تأثير الدخول */
        }
        @keyframes slideInHeader {
            to { transform: translateY(0); }
        }

        .header-title {
            font-size: 1.8em;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .header-subtitle {
            font-size: 1.1em;
            opacity: 0.8;
            display: flex; /* لعرض الأيقونات والنصوص بجانب بعضها */
            align-items: center;
            gap: 5px;
        }
        .header-subtitle i {
            margin-left: 10px; /* مسافة بين الأيقونة والنص التالي */
        }
        .header-actions {
            margin-right: 20px; /* مسافة عن اليمين في RTL */
        }

        /* المحتوى الرئيسي */
        .container {
            width: 90%;
            max-width: 850px;
            background-color: #ffffff;
            padding: 35px 45px;
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
            margin-top: 80px; /* لترك مسافة من الهيدر */
            margin-bottom: 30px;
            animation: fadeInContent 0.8s ease-out 0.3s forwards; /* تأثير دخول للمحتوى */
            opacity: 0; /* مخفي في البداية */
            transform: translateY(20px);
            position: relative;
            z-index: 500;
        }
        @keyframes fadeInContent {
            to { opacity: 1; transform: translateY(0); }
        }

        h2 {
            color: #2c3e50;
            font-size: 2.2em;
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #3498db;
            position: relative;
            font-weight: 600;
        }
        h2::after { /* خط زخرفي تحت العنوان */
            content: '';
            position: absolute;
            left: 50%;
            bottom: -2px;
            width: 60px;
            height: 4px;
            background-color: #f39c12;
            border-radius: 2px;
            transform: translateX(-50%);
        }

        /* أقسام المعلومات */
        .section-header {
            font-size: 1.6em;
            color: #34495e;
            margin-top: 40px;
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 1px dashed #ccc;
            display: flex;
            align-items: center;
            gap: 15px;
            font-weight: 600;
            opacity: 0; /* مخفي في البداية */
            transform: translateX(-30px); /* يبدأ من اليسار */
        }
        .section-header i {
            font-size: 1.1em;
            color: #3498db;
        }
        .section-header:first-of-type {
            margin-top: 0; /* لا يوجد هامش علوي لأول قسم */
        }

        /* شبكة المعلومات */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); /* عمودين أو أكثر حسب الشاشة */
            gap: 25px;
            margin-bottom: 30px;
        }
        .info-grid p {
            background-color: #f9fbfd;
            padding: 15px 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            font-size: 1.1em;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            line-height: 1.5;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            opacity: 0; /* مخفي في البداية */
            transform: translateY(10px); /* يبدأ من الأسفل */
        }
        .info-grid p:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .info-grid p strong {
            color: #34495e;
            font-weight: 700;
            white-space: nowrap; /* لمنع كسر العنوان */
        }
        .icon-label { /* أيقونة داخل حقل المعلومة */
            color: #3498db;
            font-size: 1.2em;
            margin-top: 2px;
        }

        /* رسالة الخطأ */
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            padding: 20px;
            border-radius: 10px;
            font-weight: bold;
            text-align: center;
            font-size: 1.2em;
            margin-top: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }
        .error-message i {
            font-size: 1.5em;
        }

        /* زر الإغلاق */
        .close-button {
            display: block;
            margin: 40px auto 10px auto;
            padding: 15px 35px;
            background: linear-gradient(45deg, #95a5a6, #7f8c8d); /* تدرج رمادي */
            color: white;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-size: 1.1em;
            font-weight: 600;
            transition: background 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-width: 200px;
            opacity: 0; /* مخفي في البداية */
            transform: translateY(20px); /* يبدأ من الأسفل */
        }
        .close-button:hover {
            transform: translateY(-3px);
            background: linear-gradient(45deg, #7f8c8d, #95a5a6);
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
        }

        /* رسوم متحركة */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes slideInLeft {
            from { opacity: 0; transform: translateX(-30px); }
            to { opacity: 1; transform: translateX(0); }
        }

        /* كلاس لتطبيق الرسوم المتحركة بعد DOMContentLoaded */
        .animate-on-load {
            animation-fill-mode: forwards; /* يحافظ على الحالة النهائية للرسوم المتحركة */
        }

        /* التجاوبية (Responsive Design) */
        @media (max-width: 768px) {
            .sticky-header {
                flex-direction: column;
                align-items: flex-start;
                padding: 10px 20px;
            }
            .header-title {
                font-size: 1.5em;
            }
            .header-subtitle {
                font-size: 0.9em;
                margin-top: 5px;
                flex-wrap: wrap;
                justify-content: flex-start;
            }
            .header-subtitle i {
                margin-left: 5px;
            }
            .header-actions {
                margin-top: 15px;
                width: 100%;
                margin-right: 0;
            }
            .close-button {
                width: 100%;
                min-width: unset;
                padding: 12px 20px;
            }

            .container {
                padding: 25px 25px;
                margin-top: 60px;
            }
            h2 {
                font-size: 1.8em;
            }
            .section-header {
                font-size: 1.4em;
                gap: 10px;
            }
            .info-grid {
                grid-template-columns: 1fr; /* عمود واحد في الشاشات الصغيرة */
                gap: 15px;
            }
            .info-grid p {
                font-size: 1em;
                padding: 12px 15px;
            }
        }
    </style>
</head>
<body>
    <?php if ($car_data): // عرض الهيدر العائم فقط إذا كانت بيانات السيارة موجودة ?>
    <div class="sticky-header">
        <div class="header-title">
            <i class="fas fa-car-side"></i>
            <span><?php echo htmlspecialchars($car_data['car_model']); ?></span>
        </div>
        <div class="header-subtitle">
            <i class="fas fa-id-badge"></i>
            <span><?php echo htmlspecialchars($car_data['owner_name']); ?></span>
            <i class="fas fa-hashtag" style="margin-right: 15px;"></i>
            <span><?php echo htmlspecialchars($car_data['plate_number']); ?></span>
        </div>
        <div class="header-actions">
            <button onclick="closeAndNavigateToDashboard()" class="close-button" style="width: auto; margin: 0; padding: 10px 20px; font-size: 1em;">
                <i class="fas fa-times-circle"></i> إغلاق
            </button>
        </div>
    </div>
    <?php endif; ?>

    <div class="container">
        <h2><i class="fas fa-file-invoice"></i> استمارة بيانات السيارة</h2>
        
        <?php echo $form_details_html; ?>

        <?php if (!$car_data || !$car_id): // زر إغلاق تقليدي إذا لم يتم العثور على بيانات السيارة أو لم يتم تحميل الهيدر العائم (لضمان وجود زر إغلاق دائمًا) ?>
            <button onclick="closeAndNavigateToDashboard()" class="close-button">
                <i class="fas fa-times-circle"></i> إغلاق
            </button>
        <?php endif; ?>
    </div>

    <script>
    function closeAndNavigateToDashboard() {
        try {
            // الخيار الأكثر موثوقية: توجيه النافذة المنبثقة نفسها إلى صفحة لوحة التحكم.
            // هذا يتجاوز مشاكل قيود المتصفح على window.close()
            // ويضمن عودة المستخدم إلى الصفحة الصحيحة.
            window.location.href = 'cars_dashboard.php';

            // هذا الجزء اختياري ومخصص لحالة خاصة إذا كانت النافذة الأصلية بحاجة إلى تحديث
            // ولم يتم إعادة توجيه النافذة المنبثقة (وهو أمر نادر إذا كانت window.location.href تعمل)
            if (window.opener && !window.opener.closed) {
                // قد يكون هذا مفيداً إذا كانت النافذة الأصلية لا تُعاد تحميل تلقائياً
                // بعد إغلاق النافذة المنبثقة، على الرغم من أن التوجيه أعلاه سيحل المشكلة.
                setTimeout(function() {
                    window.opener.location.reload(true); // إعادة تحميل قوية
                }, 50); // تأخير بسيط
            }
        } catch (e) {
            console.error("خطأ أثناء التوجيه أو تحديث النافذة الأصلية: ", e);
            // في حالة حدوث خطأ (مثلاً، قيود أمان شديدة)، سيظل المستخدم في النافذة المنبثقة
            // ولكننا حاولنا توجيهه.
        } finally {
            // محاولة إغلاق النافذة. هذه الخطوة قد لا تعمل دائماً بسبب قيود المتصفح
            // ولكن بما أننا قمنا بالتوجيه أعلاه، فهذا مجرد محاولة أخيرة.
            // في معظم الحالات، لن تحتاج إلى هذا السطر بعد window.location.href
            // window.close(); // يمكن إزالة هذا السطر بالكامل إذا كان يسبب مشاكل أو لا يعمل
        }
    }

    // لتطبيق التأخير على الرسوم المتحركة بعد تحميل المحتوى
    document.addEventListener('DOMContentLoaded', function() {
        // تأكد من أن الـ CSS يحتوي على opacity: 0 و transform: ... في الحالة الأولية
        // والرسوم المتحركة ستقوم بتغييرها إلى opacity: 1 و transform: translateY(0)
        document.querySelectorAll('.animate-on-load').forEach(element => {
            element.style.animationName = element.classList.contains('section-header') ? 'slideInLeft' : 'fadeIn';
            element.style.animationDuration = element.classList.contains('section-header') ? '0.7s' : '0.8s';
            element.style.animationTimingFunction = 'ease-out';
            element.style.animationFillMode = 'forwards';
        });

        // الرسوم المتحركة لزر الإغلاق
        const closeBtn = document.querySelector('.close-button');
        if (closeBtn) {
            // يتم ضبط التأخير في HTML باستخدام style='animation-delay: ...'
            closeBtn.style.animationName = 'fadeIn'; // يمكن أن يكون fadeIn أو أي شيء آخر
            closeBtn.style.animationDuration = '0.5s';
            closeBtn.style.animationDelay = '1.8s'; // تأخير بعد ظهور المحتوى
            closeBtn.style.animationTimingFunction = 'ease-out';
            closeBtn.style.animationFillMode = 'forwards';
        }

        // ملاحظة: تم نقل حساب animation-delay إلى PHP مباشرة في الهيكل
        // لضمان التتابع الصحيح حتى لو لم يتم تحميل JS بشكل كامل.
        // يمكن إزالة الأكواد التالية في JS إذا كنت تعتمد على الـ style المباشر في HTML
        /*
        document.querySelectorAll('.info-grid p').forEach((item, index) => {
            item.style.animationDelay = `${1.0 + index * 0.1}s`;
        });
        document.querySelectorAll('.section-header').forEach((item, index) => {
            item.style.animationDelay = `${0.5 + index * 0.2}s`;
        });
        */
    });
    </script>
</body>
</html>