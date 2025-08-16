<?php
// هذا الجزء خاص بكود PHP
// لا يوجد منطق PHP معقد هنا، فقط إعدادات بسيطة لزر العودة.

// تحديد المنطقة الزمنية لضمان عرض الوقت الصحيح
// استبدل 'Asia/Riyadh' بالمنطقة الزمنية المناسبة لمدينتك إذا كانت مختلفة
date_default_timezone_set('Asia/Riyadh');

// متغير لمسار لوحة التحكم
$dashboard_url = 'dashboard.php'; // تأكد من أن هذا المسار صحيح للوحة التحكم الخاصة بك
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ساعة مربعة، حاسبة تواريخ، وتقويم هجري</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/themes/material_red.css">

    <link rel="stylesheet" href="./css/plugins/js-hijri-datepicker/hijri-datepicker.min.css">
    
    <style>
        /* الأنماط العامة (العناصر الأساسية والخطوط) */
        body {
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f4f7f6; /* لون خلفية فاتح */
            color: #333; /* لون نص داكن */
            display: flex;
            justify-content: center;
            align-items: flex-start; /* ابدأ من الأعلى */
            min-height: 100vh;
            box-sizing: border-box;
            transition: background-color 0.3s ease, color 0.3s ease;
            direction: rtl; /* لضمان دعم اللغة العربية بشكل كامل */
            text-align: right;
        }

        .container {
            background-color: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            max-width: 900px; /* زيادة العرض الكلي للحاوية */
            width: 100%;
            display: grid; /* استخدام Grid لترتيب الأقسام */
            grid-template-columns: 1fr; /* عمود واحد افتراضيًا */
            gap: 30px; /* مسافة بين الأقسام */
            position: relative; /* لتموضع زر العودة */
        }

        /* زر العودة */
        .back-button {
            position: absolute;
            top: 20px;
            right: 20px; /* وضعه في اليمين بما أن الاتجاه RTL */
            background-color: #007bff;
            color: white;
            padding: 10px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 1em;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.3s ease, transform 0.2s ease;
            z-index: 10;
        }

        .back-button:hover {
            background-color: #0056b3;
            transform: translateY(-2px);
        }

        .back-button .fas {
            transform: rotate(180deg); /* تدوير السهم ليناسب RTL */
        }

        /* الساعة المربعة */
        .square-clock-container {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%); /* تدرج لوني جذاب */
            color: white;
            border-radius: 12px;
            padding: 25px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
        }

        .square-clock {
            font-family: 'Inter', sans-serif;
            font-size: 4em; /* حجم أكبر للساعة */
            font-weight: 700;
            letter-spacing: 2px;
            margin-bottom: 15px;
            text-shadow: 2px 2px 5px rgba(0, 0, 0, 0.3);
        }

        .date-display {
            font-size: 1.3em; /* حجم أكبر للتاريخ */
            font-weight: 500;
            line-height: 1.5;
            opacity: 0.9;
        }

        /* حاسبة التواريخ */
        .calculator-container {
            background-color: #fcfcfc;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            display: flex;
            flex-direction: column;
            gap: 20px; /* مسافة بين العناصر */
        }

        .calculator-container h2 {
            color: #007bff;
            text-align: center;
            margin-top: 0;
            margin-bottom: 25px;
            font-size: 1.8em;
            font-weight: 600;
        }

        .input-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .input-group label {
            font-weight: 600;
            color: #555;
            font-size: 1.1em;
        }

        .input-group input[type="text"] {
            width: calc(100% - 22px); /* ضبط العرض ليتناسب مع padding */
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1.1em;
            color: #333;
            background-color: #fff;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .input-group input[type="text"]:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25);
            outline: none;
        }

        .calendar-type-selection {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-top: 10px;
            flex-wrap: wrap; /* للسماح بالعناصر بالانتقال إلى سطر جديد */
        }

        .calendar-type-selection label {
            font-weight: 600;
            color: #555;
            font-size: 1.1em;
            cursor: pointer;
        }

        .calendar-type-selection input[type="radio"] {
            appearance: none;
            -webkit-appearance: none;
            width: 20px;
            height: 20px;
            border: 2px solid #007bff;
            border-radius: 50%;
            outline: none;
            cursor: pointer;
            position: relative;
            top: 2px; /* لتوسيط الأيقونة مع النص */
        }

        .calendar-type-selection input[type="radio"]:checked {
            background-color: #007bff;
            border-color: #007bff;
        }

        .calendar-type-selection input[type="radio"]:checked::before {
            content: '';
            display: block;
            width: 10px;
            height: 10px;
            background-color: #fff;
            border-radius: 50%;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }


        .calculate-button {
            background-color: #28a745; /* زر أخضر للحساب */
            color: white;
            padding: 14px 25px;
            border: none;
            border-radius: 8px;
            font-size: 1.2em;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease;
            align-self: center; /* لتوسيط الزر */
            width: 80%; /* عرض الزر */
            max-width: 300px;
            margin-top: 15px;
        }

        .calculate-button:hover {
            background-color: #218838;
            transform: translateY(-2px);
        }

        .result-display {
            text-align: center;
            font-size: 1.3em;
            font-weight: 600;
            color: #007bff;
            margin-top: 20px;
            padding: 15px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            background-color: #e9f5ff;
        }

        .result-display.error {
            color: #dc3545;
            background-color: #ffe0e0;
            border-color: #dc3545;
        }

        /* تصميم Flatpickr الافتراضي */
        /* هذا سيتمOverride بالثيم الذي حددته material_red.css */
        .flatpickr-calendar {
            font-family: 'Inter', sans-serif;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            border-radius: 10px;
        }

        /* تنسيقات خاصة للوضع المظلم */
        body.dark-mode {
            background-color: #2c2c2c; /* خلفية داكنة جداً */
            color: #e0e0e0; /* نص فاتح */
        }

        .dark-mode .container {
            background-color: #3c3c3c;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        .dark-mode .back-button {
            background-color: #555;
            color: #eee;
        }

        .dark-mode .back-button:hover {
            background-color: #666;
        }

        .dark-mode .calculator-container {
            background-color: #444;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        .dark-mode .calculator-container h2 {
            color: #6a96f1; /* لون أزرق فاتح مميز */
        }

        .dark-mode .input-group label {
            color: #ccc;
        }

        .dark-mode .input-group input[type="text"] {
            background-color: #555;
            border-color: #666;
            color: #e0e0e0;
        }

        .dark-mode .input-group input[type="text"]:focus {
            border-color: #6a96f1;
            box-shadow: 0 0 0 3px rgba(106, 150, 241, 0.25);
        }

        .dark-mode .calendar-type-selection label {
            color: #ccc;
        }

        .dark-mode .calendar-type-selection input[type="radio"] {
            border-color: #6a96f1;
        }

        .dark-mode .calendar-type-selection input[type="radio"]:checked {
            background-color: #6a96f1;
            border-color: #6a96f1;
        }

        .dark-mode .calendar-type-selection input[type="radio"]:checked::before {
            content: '';
            display: block;
            width: 10px;
            height: 10px;
            background-color: #fff;
            border-radius: 50%;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        .dark-mode .result-display {
            background-color: #4c4c4c;
            border-color: #5c5c5c;
            color: #6a96f1;
        }

        .dark-mode .result-display.error {
            background-color: #6e4449;
            border-color: #dc3545;
            color: #ff9999;
        }

        /* تصميم Flatpickr للمظهر المظلم (استنادًا إلى material_red) */
        body.dark-mode .flatpickr-calendar {
            background: #444; /* خلفية التقويم */
            border-color: #666;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4);
        }

        body.dark-mode .flatpickr-months .flatpickr-month {
            color: #e0e0e0;
        }

        body.dark-mode .flatpickr-weekdays {
            background: #555;
        }

        body.dark-mode .flatpickr-weekday {
            color: #ccc;
        }

        body.dark-mode .flatpickr-days {
            background: #444;
        }

        body.dark-mode .flatpickr-day {
            color: #e0e0e0;
        }

        body.dark-mode .flatpickr-day.today {
            border-color: #6a96f1;
            color: #6a96f1;
        }

        body.dark-mode .flatpickr-day.selected,
        body.dark-mode .flatpickr-day.startRange,
        body.dark-mode .flatpickr-day.endRange,
        body.dark-mode .flatpickr-day.selected.inRange,
        body.dark-mode .flatpickr-day.startRange.inRange,
        body.dark-mode .flatpickr-day.endRange.inRange,
        body.dark-mode .flatpickr-day.selected:focus,
        body.dark-mode .flatpickr-day.startRange:focus,
        body.dark-mode .flatpickr-day.endRange:focus,
        body.dark-mode .flatpickr-day.selected:hover,
        body.dark-mode .flatpickr-day.startRange:hover,
        body.dark-mode .flatpickr-day.endRange:hover,
        body.dark-mode .flatpickr-day.selected.prevMonthDay,
        body.dark-mode .flatpickr-day.startRange.prevMonthDay,
        body.dark-mode .flatpickr-day.endRange.prevMonthDay,
        body.dark-mode .flatpickr-day.selected.nextMonthDay,
        body.dark-mode .flatpickr-day.startRange.nextMonthDay,
        body.dark-mode .flatpickr-day.endRange.nextMonthDay {
            background: #6a96f1;
            border-color: #6a96f1;
            color: #fff;
        }

        body.dark-mode .flatpickr-day.inRange {
            background-color: rgba(106, 150, 241, 0.2);
            border-color: rgba(106, 150, 241, 0.2);
            color: #e0e0e0;
        }

        body.dark-mode .flatpickr-day.flatpickr-disabled {
            color: #888;
        }

        body.dark-mode .flatpickr-current-month .flatpickr-monthDropdown-months,
        body.dark-mode .flatpickr-current-month input.cur-year {
            color: #e0e0e0;
        }

        body.dark-mode .flatpickr-month {
            fill: #e0e0e0; /* لون أيقونات الأسهم في التقويم */
        }

        /* Media Queries للتجاوبية */
        @media (min-width: 768px) {
            .container {
                grid-template-columns: 1fr 1fr; /* عمودين للشاشات الأكبر */
                gap: 40px;
            }
            .square-clock-container {
                grid-column: 1 / 2; /* الساعة في العمود الأول */
                height: 100%; /* لملء المساحة في العمود */
                align-self: stretch; /* لتمديد العنصر ليملأ الفراغ في الشبكة */
            }
            .calculator-container {
                grid-column: 2 / 3; /* الحاسبة في العمود الثاني */
            }
        }

        @media (max-width: 767px) {
            body {
                padding: 15px;
            }
            .container {
                padding: 20px;
                grid-template-columns: 1fr; /* عمود واحد دائمًا للشاشات الصغيرة */
            }
            .back-button {
                top: 15px;
                right: 15px;
                padding: 8px 15px;
                font-size: 0.9em;
            }
            .square-clock {
                font-size: 3em; /* تصغير حجم الساعة في الهواتف */
            }
            .date-display {
                font-size: 1em;
            }
            .calculator-container h2 {
                font-size: 1.5em;
            }
            .input-group label,
            .calendar-type-selection label {
                font-size: 1em;
            }
            .input-group input[type="text"] {
                padding: 10px;
                font-size: 1em;
            }
            .calculate-button {
                padding: 12px 20px;
                font-size: 1.1em;
                width: 90%;
            }
            .result-display {
                font-size: 1.1em;
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="<?php echo $dashboard_url; ?>" class="back-button" title="العودة إلى لوحة التحكم">
            <i class="fas fa-arrow-right"></i> العودة
        </a>

        <div class="square-clock-container">
            <div class="square-clock">
                <span id="current-hour"></span>:<span id="current-minute"></span>:<span id="current-second"></span>
            </div>
            <div class="date-display">
                <span id="current-gregorian-date"></span><br>
                <span id="current-hijri-date"></span>
            </div>
        </div>

        <div class="calculator-container">
            <h2>حاسبة التواريخ والتقويم</h2>

            <div class="input-group">
                <label for="start-date">تاريخ البدء:</label>
                <input type="text" id="start-date" placeholder="اختر تاريخ البدء" readonly>
            </div>
            <div class="input-group">
                <label for="end-date">تاريخ الانتهاء:</label>
                <input type="text" id="end-date" placeholder="اختر تاريخ الانتهاء" readonly>
            </div>

            <div class="calendar-type-selection">
                <label>نوع التقويم:</label>
                <input type="radio" id="gregorian" name="calendarType" value="gregorian" checked>
                <label for="gregorian">ميلادي</label>
                <input type="radio" id="hijri" name="calendarType" value="hijri">
                <label for="hijri">هجري</label>
            </div>

            <button id="calculate-button" class="calculate-button">احسب المدة</button>

            <div class="result-display" id="result-display"></div>
        </div>
    </div>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/luxon@3.4.4/build/global/luxon.min.js"></script>

   <script src="./js/plugins/js-hijri-datepicker/hijri-datepicker.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/ar.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr-hijri-calendar@1.0.0/dist/flatpickr-hijri-calendar.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const DateTime = luxon.DateTime;

            const clockElement = document.querySelector('.square-clock');
            const currentGregorianDateElement = document.getElementById('current-gregorian-date');
            const currentHijriDateElement = document.getElementById('current-hijri-date');

            const startDateInput = document.getElementById('start-date');
            const endDateInput = document.getElementById('end-date');
            const calculateButton = document.getElementById('calculate-button');
            const resultDisplay = document.getElementById('result-display');
            const calendarTypeRadios = document.querySelectorAll('input[name="calendarType"]');

            let flatpickrInstance = null; // لتخزين كائن Flatpickr

            // دالة لتحديث الساعة والتاريخ (ميلادي وهجري)
            function updateClock() {
                const now = DateTime.local().setZone('Asia/Riyadh'); // استخدام الرياض كمنطقة زمنية
                const hour = now.toFormat('hh');
                const minute = now.toFormat('mm');
                const second = now.toFormat('ss');
                const ampm = now.toFormat('a');

                // تحديث الساعة المربعة
                document.getElementById('current-hour').textContent = hour;
                document.getElementById('current-minute').textContent = minute;
                document.getElementById('current-second').textContent = second;
                // لا يوجد عنصر لعرض AM/PM بشكل منفصل، يمكن دمجه مع الوقت إذا لزم الأمر

                // تحديث التاريخ الميلادي
                currentGregorianDateElement.textContent = now.toFormat('yyyy-MM-dd') + ' ' + ampm;

                // تحديث التاريخ الهجري باستخدام مكتبة HijriDatepicker
                try {
                    // تأكد من أن HijriDatepicker متاح عالميًا
                    if (typeof HijriDatepicker !== 'undefined') {
                        const hijriDate = new HijriDatepicker.HijriDate(now.year, now.month, now.day);
                        currentHijriDateElement.textContent = `التاريخ الهجري: ${hijriDate.format('iYYYY-iMM-iDD')}`;
                    } else {
                        currentHijriDateElement.textContent = "التاريخ الهجري: جاري التحميل...";
                    }
                } catch (e) {
                    console.error("خطأ في تحديث التاريخ الهجري:", e);
                    currentHijriDateElement.textContent = "التاريخ الهجري: خطأ في التحميل";
                }
            }

            // تحديث الساعة كل ثانية
            setInterval(updateClock, 1000);
            // تحديث فوراً عند تحميل الصفحة
            updateClock();

            // دالة لتهيئة Flatpickr بناءً على نوع التقويم والثيم
            function initializeFlatpickr(theme, calendarType) {
                if (flatpickrInstance) {
                    flatpickrInstance.destroy(); // تدمير المثيل السابق إذا كان موجوداً
                }

                const commonConfig = {
                    dateFormat: calendarType === 'gregorian' ? "Y-m-d" : "iYYYY-iMM-iDD",
                    locale: Flatpickr.l10ns.ar, // استخدام اللغة العربية
                    wrap: true, // مهم ليعمل مع Flatpickr-Hijri
                    enableTime: false,
                    allowInput: false,
                    clickOpens: true
                };

                if (calendarType === 'hijri') {
                    flatpickrInstance = flatpickr(startDateInput, {
                        ...commonConfig,
                        plugins: [new FlatpickrHijriCalendar.HijriCalendarPlugin()],
                        onChange: function(selectedDates, dateStr, instance) {
                            if (selectedDates.length > 0) {
                                startDateInput.value = dateStr;
                            }
                        }
                    });

                    flatpickr(endDateInput, {
                        ...commonConfig,
                        plugins: [new FlatpickrHijriCalendar.HijriCalendarPlugin()],
                        onChange: function(selectedDates, dateStr, instance) {
                            if (selectedDates.length > 0) {
                                endDateInput.value = dateStr;
                            }
                        }
                    });

                } else { // gregorian
                    flatpickrInstance = flatpickr(startDateInput, {
                        ...commonConfig,
                        onChange: function(selectedDates, dateStr, instance) {
                            if (selectedDates.length > 0) {
                                startDateInput.value = dateStr;
                            }
                        }
                    });

                    flatpickr(endDateInput, {
                        ...commonConfig,
                        onChange: function(selectedDates, dateStr, instance) {
                            if (selectedDates.length > 0) {
                                endDateInput.value = dateStr;
                            }
                        }
                    });
                }
            }

            // 5. الاستماع لزر الحساب
            calculateButton.addEventListener('click', function() {
                const startDateStr = startDateInput.value;
                const endDateStr = endDateInput.value;
                const selectedCalendarType = document.querySelector('input[name="calendarType"]:checked').value;

                if (!startDateStr || !endDateStr) {
                    resultDisplay.textContent = 'الرجاء اختيار تاريخي البدء والانتهاء.';
                    resultDisplay.classList.add('error');
                    return;
                }

                try {
                    let startDateTime, endDateTime;

                    if (selectedCalendarType === 'gregorian') {
                        startDateTime = DateTime.fromISO(startDateStr);
                        endDateTime = DateTime.fromISO(endDateStr);
                    } else { // hijri
                        // تحويل التاريخ الهجري المدخل إلى ميلادي للقيام بالعمليات الحسابية
                        // نفترض أن hijri-datepicker.min.js يضيف HijriDatepicker إلى النافذة
                        const hijriStartDate = new HijriDatepicker.HijriDate(startDateStr);
                        const hijriEndDate = new HijriDatepicker.HijriDate(endDateStr);

                        startDateTime = DateTime.fromJSDate(hijriStartDate.toGregorian());
                        endDateTime = DateTime.fromJSDate(hijriEndDate.toGregorian());
                    }

                    if (!startDateTime.isValid || !endDateTime.isValid) {
                        resultDisplay.textContent = 'صيغة التاريخ غير صحيحة. يرجى التأكد من التواريخ المدخلة واختيارها من التقويم.';
                        resultDisplay.classList.add('error');
                        return;
                    }

                    if (startDateTime > endDateTime) {
                        resultDisplay.textContent = 'تاريخ البدء يجب أن يكون قبل تاريخ الانتهاء.';
                        resultDisplay.classList.add('error');
                        return;
                    }

                    const duration = endDateTime.diff(startDateTime, ['years', 'months', 'days']);

                    let resultText = `المدة بين التاريخين هي: `;
                    if (duration.years > 0) {
                        resultText += `${duration.years} سنة`;
                        if (duration.months > 0 || duration.days > 0) resultText += ' و';
                    }
                    if (duration.months > 0) {
                        resultText += `${duration.months} شهر`;
                        if (duration.days > 0) resultText += ' و';
                    }
                    if (duration.days > 0) {
                        resultText += `${Math.floor(duration.days)} يوم`;
                    } else if (duration.years === 0 && duration.months === 0) {
                        resultText += `نفس اليوم (0 يوم).`;
                    }
                    
                    resultDisplay.textContent = resultText;
                    resultDisplay.classList.remove('error');

                } catch (e) {
                    resultDisplay.textContent = 'حدث خطأ في معالجة التواريخ. يرجى التأكد من التواريخ المدخلة واختيارها من التقويم.';
                    resultDisplay.classList.add('error');
                    console.error("Date calculation error:", e);
                }
            });

            // 6. الاستماع لتغيير نوع التقويم (ميلادي/هجري)
            calendarTypeRadios.forEach(radio => {
                radio.addEventListener('change', function() {
                    const newCalendarType = this.value;
                    initializeFlatpickr(localStorage.getItem('theme') || 'light', newCalendarType); // إعادة تطبيق الثيم الذي سيعد تهيئة Flatpickr
                    
                    // مسح حقول الإدخال والنتيجة عند التغيير
                    startDateInput.value = '';
                    endDateInput.value = '';
                    resultDisplay.textContent = '';
                });
            });

            // تهيئة Flatpickr لأول مرة عند تحميل الصفحة
            // نستخدم القيمة الافتراضية إذا لم يكن هناك تحديد
            const initialCalendarType = document.querySelector('input[name="calendarType"]:checked') ? document.querySelector('input[name="calendarType"]:checked').value : 'gregorian';
            initializeFlatpickr(localStorage.getItem('theme') || 'light', initialCalendarType);
        }); // نهاية DOMContentLoaded
    </script>
</body>
</html>