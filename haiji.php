<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التاريخ الهجري</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background: #f0f2f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
    </style>
</head>
<body>

<div class="bg-white rounded-3xl shadow-xl p-8 max-w-sm w-full text-center transform transition-all duration-300 hover:scale-105">
    <div class="text-3xl font-bold text-gray-800 mb-2">
        <span class="block">اليوم هو</span>
        <span class="text-indigo-600" id="day-name">الإثنين</span>
    </div>
    <div class="text-6xl font-bold text-indigo-600 my-4" id="day-number">
        17
    </div>
    <div class="text-4xl font-bold text-gray-700 mb-2" id="month-name">
        صفر
    </div>
    <div class="text-2xl font-bold text-gray-500 mb-4" id="year-number">
        1447 هـ
    </div>
    <div class="text-lg text-gray-400">
        الموافق: <span id="gregorian-date"></span> م
    </div>
</div>

<div class="bg-white rounded-3xl shadow-xl p-8 max-w-sm w-full text-center mt-8">
    <h2 class="text-2xl font-bold text-gray-800 mb-4">تحويل التاريخ</h2>
    
    <!-- Convert from Hijri to Gregorian -->
    <div class="mb-6">
        <label for="hijri-input" class="block text-gray-600 mb-2">من هجري (سنة/شهر/يوم):</label>
        <input type="text" id="hijri-input" placeholder="مثال: 17/2/1447" class="w-full p-2 border border-gray-300 rounded-lg text-center focus:outline-none focus:ring-2 focus:ring-indigo-500">
        <button onclick="convertToGregorian()" class="mt-4 px-6 py-2 bg-indigo-600 text-white rounded-lg shadow hover:bg-indigo-700 transition-colors duration-200">
            تحويل إلى ميلادي
        </button>
        <p id="gregorian-result" class="mt-2 text-lg font-semibold text-green-600"></p>
    </div>

    <!-- Convert from Gregorian to Hijri -->
    <div>
        <label for="gregorian-input" class="block text-gray-600 mb-2">من ميلادي (سنة/شهر/يوم):</label>
        <input type="text" id="gregorian-input" placeholder="مثال: 11/8/2025" class="w-full p-2 border border-gray-300 rounded-lg text-center focus:outline-none focus:ring-2 focus:ring-indigo-500">
        <button onclick="convertToHijri()" class="mt-4 px-6 py-2 bg-indigo-600 text-white rounded-lg shadow hover:bg-indigo-700 transition-colors duration-200">
            تحويل إلى هجري
        </button>
        <p id="hijri-result" class="mt-2 text-lg font-semibold text-green-600"></p>
    </div>
</div>

<script>
    // JavaScript to handle real-time date updates (client-side)
    function updateGregorianDate() {
        // Get the current date
        const today = new Date();

        const gregorianDate = today.toLocaleDateString('ar-SA', {
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        });
        
        // Update the Gregorian date HTML element
        document.getElementById('gregorian-date').textContent = gregorianDate;
    }

    // New, more accurate conversion function from Gregorian to Hijri
    function convertToHijri() {
        const gregorianInput = document.getElementById('gregorian-input').value;
        const parts = gregorianInput.split('/').map(Number);
        if (parts.length === 3) {
            const day = parts[0];
            const month = parts[1];
            const year = parts[2];
            const gregorianDate = new Date(year, month - 1, day);

            // اطرح يومًا واحدًا من التاريخ الميلادي قبل التحويل
            gregorianDate.setDate(gregorianDate.getDate() - 1);

            // Use the built-in Intl.DateTimeFormat for accurate conversion
            const hijriDate = new Intl.DateTimeFormat('ar-SA-u-ca-islamic', {
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            }).format(gregorianDate);

            document.getElementById('hijri-result').textContent = hijriDate.replace(/\u200f/g, '');
        } else {
            document.getElementById('hijri-result').textContent = 'صيغة غير صحيحة';
        }
    }

    // New, more accurate conversion function from Hijri to Gregorian
    function convertToGregorian() {
        const hijriInput = document.getElementById('hijri-input').value;
        const parts = hijriInput.split('/').map(Number);
        if (parts.length === 3) {
            const day = parts[0];
            const month = parts[1];
            const year = parts[2];
            
            // This is a more robust, self-contained algorithm for Hijri to Gregorian conversion.
            let jd = hijriToJd(year, month, day);
            let gregorian = jdToGregorian(jd);
            
            // اطرح يومين من التاريخ الميلادي المحول
            let gregorianDate = new Date(gregorian.year, gregorian.month - 1, gregorian.day);
            gregorianDate.setDate(gregorianDate.getDate() - 2);

            document.getElementById('gregorian-result').textContent = `${gregorianDate.getDate()}/${gregorianDate.getMonth() + 1}/${gregorianDate.getFullYear()}`;
        } else {
            document.getElementById('gregorian-result').textContent = 'صيغة غير صحيحة';
        }
    }

    // Helper function for Hijri to Julian Day conversion (based on a standard algorithm)
    function hijriToJd(year, month, day) {
        return (day + Math.ceil(29.5 * (month - 1)) + (year - 1) * 354 + Math.floor((3 + 11 * (year - 1)) / 30) + 1948440);
    }
    
    // Helper function for Julian Day to Gregorian conversion (based on a standard algorithm)
    function jdToGregorian(jd) {
        let L = jd + 68569;
        let N = Math.floor(4 * L / 146097);
        L = L - Math.floor((146097 * N + 3) / 4);
        let I = Math.floor(4000 * (L + 1) / 1461001);
        L = L - Math.floor(1461 * I / 4) + 31;
        let J = Math.floor(80 * L / 2447);
        const day = L - Math.floor(2447 * J / 80);
        L = Math.floor(J / 11);
        const month = J + 2 - 11 * L;
        const year = 100 * (N - 49) + I + L;
        return { year, month, day };
    }

    // Update the Gregorian date immediately and then every minute
    document.addEventListener('DOMContentLoaded', () => {
        updateGregorianDate();
        setInterval(updateGregorianDate, 60000); // Update every minute
    });
</script>

</body>
</html>
