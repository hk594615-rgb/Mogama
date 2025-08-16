<?php

/**
 * هذا السكريبت يحاكي وظيفة load_font.php الأصلي في Dompdf
 * يستخدم لإضافة الخطوط إلى نظام Dompdf Font Metrics
 * يجب تشغيله من سطر الأوامر (CLI)
 */

if (PHP_SAPI !== 'cli') {
    echo "هذا السكريبت يجب أن يُشغل من سطر الأوامر (Command Line Interface).\n";
    echo "مثال: php load_dompdf_fonts.php\n";
    exit(1);
}

// تحديد المسارات
$baseDir = __DIR__;
$vendorDir = $baseDir . '/vendor';
$dompdfDir = $vendorDir . '/dompdf/dompdf';
$fontsDir = $baseDir . '/fonts'; // مجلد الخطوط الخاص بك

// التحقق من وجود autoload.php
if (!file_exists($vendorDir . '/autoload.php')) {
    echo "خطأ: ملف autoload.php غير موجود. تأكد من تشغيل composer install.\n";
    exit(1);
}
require_once $vendorDir . '/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;
use Dompdf\Adapter\CPDF;
use Dompdf\Exception as DompdfException;

echo "بدء تحميل الخطوط لـ Dompdf باستخدام طريقة load_font.php المخصصة...\n";

// تهيئة Dompdf للحصول على FontMetrics
$options = new Options();
$options->set('fontDir', $dompdfDir . '/lib/fonts/');
$options->set('fontCache', $dompdfDir . '/lib/fonts/');
$options->set('tempDir', sys_get_temp_dir());

$dompdf = new Dompdf($options);
$fontMetrics = $dompdf->getFontMetrics();

// الخطوط التي تريد تثبيتها (الاسم الذي ستستخدمه في CSS => المسار الفعلي لملف TTF)
$fontsToInstall = [
    // DejaVu Sans (مهم جداً لدعم العربية)
    'DejaVu Sans' => [
        'normal' => $fontsDir . '/DejaVuSans.ttf',
        'bold'   => $fontsDir . '/DejaVuSans-Bold.ttf',
    ],
    // Font Awesome 5 Free (Solid)
    'Font Awesome 5 Free' => [
        'normal' => $fontsDir . '/fa-solid-900.ttf',
        'bold'   => $fontsDir . '/fa-solid-900.ttf', // يمكن تكرار لنفس الملف إذا لم يكن هناك إصدار bold منفصل
    ],
    // Font Awesome 5 Brands
    'Font Awesome 5 Brands' => [
        'normal' => $fontsDir . '/fa-brands-400.ttf',
    ],
];

// تنفيذ عملية تثبيت الخطوط
foreach ($fontsToInstall as $fontFamily => $styles) {
    foreach ($styles as $style => $fontPath) {
        if (!file_exists($fontPath)) {
            echo "تحذير: تخطي الخط '" . $fontFamily . "' (" . $style . "). الملف غير موجود: " . $fontPath . "\n";
            continue;
        }

        try {
            echo "جاري تثبيت الخط: " . $fontFamily . " (" . $style . ") من: " . $fontPath . "\n";
            
            // هذا هو السطر الذي تم تصحيحه!
            // يجب أن نمرر مصفوفة '$style_params' كمعامل أول
            // ثم مسار الخط كمعامل ثانٍ
            $style_params = [
                "family" => $fontFamily,
                "weight" => ($style === 'bold' || $style === 'bold_italic') ? 'bold' : 'normal',
                "style"  => (strpos($style, 'italic') !== false) ? 'italic' : 'normal',
            ];

            // Dompdf 2.x يستخدم طريقة registerFont بهذا الشكل
            $fontMetrics->registerFont(
                $style_params, // المعامل الأول: مصفوفة تحتوي على family, weight, style
                $fontPath      // المعامل الثاني: مسار ملف الخط
            );
            
            echo "تم تثبيت " . $fontFamily . " (" . $style . ") بنجاح.\n";

        } catch (DompdfException $e) {
            echo "خطأ في تثبيت " . $fontFamily . " (" . $style . "): " . $e->getMessage() . "\n";
        } catch (\Exception $e) {
            echo "خطأ غير متوقع في تثبيت " . $fontFamily . " (" . $style . "): " . $e->getMessage() . "\n";
        }
    }
}

// إعادة بناء ذاكرة التخزين المؤقت للخطوط (إذا كانت الطرق متوفرة)
echo "تمت عملية تثبيت الخطوط. قد تحتاج إلى مسح ذاكرة التخزين المؤقت يدوياً إذا واجهت مشاكل.\n";
echo "يمكنك فحص مجلد " . $dompdfDir . "/lib/fonts/ للتحقق من ملفات .ufm و .afm.\n";

?>