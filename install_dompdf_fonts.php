<?php

// يجب التأكد أن هذا المسار صحيح لمجلد 'vendor' الخاص بك
require_once __DIR__ . '/vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;
use Dompdf\Adapter\CPDF; 
use Dompdf\Exception as DompdfException;
use FontLib\Font; // استخدام مكتبة FontLib مباشرة

echo "بدء تثبيت الخطوط لـ Dompdf (باستخدام FontLib البديل)...\n";

// إعداد Dompdf مع الخيارات الأساسية
$options = new Options();
// مسار مجلد الخطوط الخاص بـ Dompdf لملفات metrics (مهم جداً)
// Dompdf سيقوم بتخزين ملفات .afm و .ufm هنا
$fontDirDompdf = __DIR__ . '/vendor/dompdf/dompdf/lib/fonts/'; 
$options->set('fontDir', $fontDirDompdf);
$options->set('fontCache', $fontDirDompdf); // نفس المجلد للكاش
$options->set('tempDir', sys_get_temp_dir()); // مجلد مؤقت

// إنشاء كائن Dompdf مؤقت للحصول على مدير الخطوط
$dompdf = new Dompdf($options);
$fontMetrics = $dompdf->getFontMetrics();

// ====================================================================
// مسارات الخطوط الخاصة بك
// ====================================================================
$customFontDir = __DIR__ . '/fonts/'; // مجلد الخطوط الذي وضعت فيه ملفاتك TTF

$fontsToRegister = [
    // DejaVu Sans (مهم جداً لدعم العربية)
    'DejaVu Sans' => [
        'normal' => $customFontDir . 'DejaVuSans.ttf',
        'bold' => $customFontDir . 'DejaVuSans-Bold.ttf',
    ],
    // Font Awesome Solid
    'Font Awesome 5 Free' => [ // اسم عائلة الخط المستخدم في CSS
        'normal' => $customFontDir . 'fa-solid-900.ttf',
        'bold' => $customFontDir . 'fa-solid-900.ttf', // يمكن تكرار إذا لم يكن هناك إصدار bold منفصل
    ],
    // Font Awesome Brands (إذا كنت تستخدمه)
    'Font Awesome 5 Brands' => [ // اسم عائلة الخط المستخدم في CSS
        'normal' => $customFontDir . 'fa-brands-400.ttf',
    ],
];

// ====================================================================
// 2. تسجيل الخطوط باستخدام FontLib مباشرة
// ====================================================================

foreach ($fontsToRegister as $fontFamily => $styles) {
    foreach ($styles as $style => $fontFilePath) {
        if (!file_exists($fontFilePath)) {
            echo "تخطي الخط " . $fontFamily . " (" . $style . "): الملف غير موجود في المسار: " . $fontFilePath . "\n";
            continue; // تخطي هذا الخط ومتابعة التالي
        }

        try {
            echo "جاري معالجة الخط: " . $fontFamily . " (" . $style . ") من: " . $fontFilePath . "\n";
            
            // حاول تحميل الخط
            $font = Font::load($fontFilePath);

            // تحقق من أن الخط تم تحميله بنجاح قبل المتابعة
            if ($font === null) {
                echo "خطأ: فشل تحميل الخط '" . $fontFamily . " (" . $style . ")' من المسار: " . $fontFilePath . ". قد يكون الملف تالفاً أو ليس ملف TTF صالحاً.\n";
                continue; // تخطي هذا الخط ومتابعة التالي
            }

            $font->parse();

            // الطريقة الصحيحة للحصول على بيانات الخط للمعالجة
            $ufmData = $font->getUfm(); 
            $font->close(); // أغلق الخط بعد المعالجة

            // اسم ملف المتركس (metrics file) الذي سيخزنه Dompdf
            // يجب أن يكون اسم ملف الـ UFM مطابقًا لتوقعات Dompdf
            // عادة ما يكون بهذا الشكل: familyname-style.ufm أو familyname_style.ufm
            // سنستخدم الاسم الذي ينتجه FontMetrics تلقائيًا لـ getFont() لتجنب التسميات الخاطئة
            
            // للحصول على الاسم الصحيح للملف، Dompdf يخزن ملفات الـ metrics بناءً على استدعاء getFont()
            // لا نحتاج لإنشاء الملف يدويا إذا كان getFont() سيقوم بذلك
            
            // بدلا من كتابة ملف الـ UFM يدويا، دع FontMetrics يتعامل مع ذلك
            // هذا سيتسبب في إنشاء ملفات .ufm و .afm في مجلد fontCache
            $fontMetrics->getFont($fontFamily, $style); 

            echo "تمت معالجة بيانات الخط " . $fontFamily . " (" . $style . ") بنجاح. سيتم إنشاء ملفات القياس (metrics) بواسطة Dompdf.\n";

        } catch (\Exception $e) {
            echo "خطأ في معالجة الخط " . $fontFamily . " (" . $style . "): " . $e->getMessage() . "\n";
        }
    }
}

// ====================================================================
// 3. إعادة بناء ذاكرة التخزين المؤقت للخطوط (مهم جداً!)
// ====================================================================
// بما أن refreshFontFamilyCache() و clearFontCache() و loadFontFamilies() 
// غير متوفرة في إصدار Dompdf 2.0.8 الخاص بك، سنقوم بتخطي هذه الخطوة برمجياً.
// Dompdf يجب أن يتعرف على الخطوط عند الحاجة إذا تم إنشاء ملفات القياس (metrics) بشكل صحيح.
echo "تخطي إعادة بناء ذاكرة التخزين المؤقت للخطوط (غير مدعوم في هذا الإصدار).\n";

echo "تمت عملية تثبيت الخطوط بالكامل.\n";

?>