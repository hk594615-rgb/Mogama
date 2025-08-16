<?php
// دالة لتحويل التاريخ الميلادي إلى هجري (تقريبي)
// هذه الدالة ليست دقيقة 100% للحسابات الفلكية المعقدة ولكنها كافية للعرض العام
function gregorianToHijri($gyear, $gmonth, $gday) {
    // عدد الأيام بين 0001-01-01 م و 1389-08-01 هـ (تقريبي)
    // هذا الرقم يعتمد على نقطة مرجعية ثابتة لتحويل جريجوري إلى هجري
    $hijri_start_offset_days = 719164; // يوافق تقريباً 1 محرم 1389 هـ

    // حساب عدد الأيام من 0001-01-01 للميلادي المعطى
    $greg_date_obj = date_create("$gyear-$gmonth-$gday");
    $start_date_obj = date_create("0001-01-01");
    $greg_days = date_diff($start_date_obj, $greg_date_obj)->days;

    // حساب عدد الأيام الهجرية من نقطة البداية المرجعية
    $hijri_days = $greg_days - $hijri_start_offset_days;

    // متوسط طول السنة الهجرية (حوالي 354.367 يوم)
    $avg_hijri_year_length = 354.367;

    $hijri_year = floor($hijri_days / $avg_hijri_year_length);
    $remaining_days = $hijri_days % $avg_hijri_year_length;

    // أطوال الشهور الهجرية الشائعة (متوسطة)
    $months_lengths = [
        0, // لا يوجد شهر 0
        30, 29, 30, 29, 30, 29, 30, 29, 30, 29, 30, 29 // محرم إلى ذو الحجة (12 شهر)
    ];

    // تعديل لشهر ذو الحجة في السنة الكبيسة (يصبح 30 بدلاً من 29)
    // هذا جزء تقريبي لتحديد السنة الكبيسة الهجرية
    if ((($hijri_year * 11 + 14) % 30) < 11) { // تقريبي لتحديد السنة الكبيسة الهجرية
        $months_lengths[12] = 30;
    }

    $hijri_month = 1;
    $day_in_month = 0;

    for ($i = 1; $i <= 12; $i++) {
        if ($remaining_days < $months_lengths[$i]) {
            $hijri_month = $i;
            $day_in_month = floor($remaining_days) + 1;
            break;
        }
        $remaining_days -= $months_lengths[$i];
    }
    // في حالة لم يتم العثور على الشهر، قد يكون في آخر يوم من آخر شهر
    if ($day_in_month === 0) {
        $hijri_month = 12;
        $day_in_month = floor($remaining_days) + 1;
    }


    $hijri_months_ar = [
        1 => 'محرم', 2 => 'صفر', 3 => 'ربيع الأول', 4 => 'ربيع الآخر',
        5 => 'جمادى الأولى', 6 => 'جمادى الآخرة', 7 => 'رجب', 8 => 'شعبان',
        9 => 'رمضان', 10 => 'شوال', 11 => 'ذو القعدة', 12 => 'ذو الحجة'
    ];

    return [
        'year' => $hijri_year,
        'month' => $hijri_month,
        'day' => $day_in_month,
        'month_name_ar' => $hijri_months_ar[$hijri_month]
    ];
}


// تعيين المنطقة الزمنية (اختياري، ولكن يفضل لضمان التوقيت الصحيح)
date_default_timezone_set('Asia/Riyadh'); // يجب أن تكون نفس المنطقة في dbconnect.php

// الحصول على التاريخ الميلادي الحالي
$greg_year = date('Y');
$greg_month = date('n'); // بدون أصفار بادئة (1-12)
$greg_day = date('j');   // بدون أصفار بادئة (1-31)

// الحصول على التاريخ الهجري
$hijri_date = gregorianToHijri($greg_year, $greg_month, $greg_day);
$hijri_full_date = "{$hijri_date['day']} {$hijri_date['month_name_ar']} {$hijri_date['year']} هـ";

// الحصول على التاريخ والوقت الميلادي
$current_datetime_full = date('l, F j, Y, H:i:s A');
$current_date_only = date('Y-m-d');
$current_time_only = date('H:i:s A');

// إرجاع البيانات بتنسيق JSON
header('Content-Type: application/json');
echo json_encode([
    'full_datetime' => $current_datetime_full,
    'date_only' => $current_date_only,
    'time_only' => $current_time_only,
    'hijri_date' => $hijri_full_date // إضافة التاريخ الهجري
]);
?>