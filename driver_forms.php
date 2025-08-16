<?php
// dbconnect.php يجب أن يكون في نفس المجلد
include 'dbconnect.php';

// متغيرات البحث والفرز
$search_query = "";
$sort_by = "full_name"; // الفرز الافتراضي باسم الموظف (full_name)
$sort_order = "ASC";
$sql_conditions = ["current_profession = 'سائق'"]; // شرط ثابت: جلب السائقين فقط بناءً على عمود current_profession

// معالجة البحث
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_input = trim($_GET['search']);
    $search_terms = explode(' ', $search_input);
    // الحقول التي سيتم البحث فيها في جدول 'employees'
    // تم تحديثها لتتوافق مع أسماء الأعمدة في الصورة
    $fields_to_search = [
        'full_name', 'iqama_number', 'phone_number', 'nationality', 'current_profession', 'religion', 'labor_category'
    ];

    $term_conditions = [];
    foreach ($search_terms as $term) {
        $term = $conn->real_escape_string($term);
        if (!empty($term)) {
            $individual_field_conditions = [];
            foreach ($fields_to_search as $field) {
                $individual_field_conditions[] = "$field LIKE '%$term%'";
            }
            $term_conditions[] = "(" . implode(" OR ", $individual_field_conditions) . ")";
        }
    }
    if (!empty($term_conditions)) {
        $sql_conditions[] = "(" . implode(" AND ", $term_conditions) . ")";
    }
    $search_query = htmlspecialchars($search_input);
}

// معالجة الفرز
// تم تحديث خيارات الفرز لتتوافق مع أسماء الأعمدة الفعلية
if (isset($_GET['sort_by']) && in_array($_GET['sort_by'], ['id', 'full_name', 'iqama_number', 'current_profession', 'created_at'])) {
    $sort_by = $_GET['sort_by'];
}
if (isset($_GET['sort_order']) && in_array(strtoupper($_GET['sort_order']), ['ASC', 'DESC'])) {
    $sort_order = strtoupper($_GET['sort_order']);
}

// بناء استعلام SQL لجلب السائقين فقط
// تم تحديث الأعمدة المحددة لتتوافق مع الصورة
$sql = "SELECT id, full_name, iqama_number, phone_number, current_profession, nationality, religion, salary, last_vacation_date, iqama_expiry_date, passport_number, passport_expiry_date, work_permit_expiry_date, labor_category, presence_status, bank_account_number, created_at FROM employees";
if (!empty($sql_conditions)) {
    $sql .= " WHERE " . implode(" AND ", $sql_conditions);
}
$sql .= " ORDER BY $sort_by $sort_order";

$result = $conn->query($sql);

if (!$result) {
    die("خطأ في استعلام قاعدة البيانات: " . $conn->error . " | الاستعلام: " . $sql);
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>استمارات بيانات السائقين</title>
         <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js"></script>

    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f0f2f5;
            color: #333;
            direction: rtl;
            text-align: right;
            line-height: 1.6;
        }

        .container {
            max-width: 1300px;
            margin: 30px auto;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
            background-color: #ffffff;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e0e0e0;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-header h1 {
            color: #2c3e50;
            font-size: 2.2em;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 15px;
            flex-grow: 1;
            font-weight: 600;
        }

        .page-header h1 .fas {
            color: #1e88e5; /* لون أيقونة يناسب قسم السائقين */
            font-size: 1.1em;
        }

        .header-buttons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 10px;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.05em;
            font-weight: 500;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
        }

        .btn-primary { /* زر إضافة سائق جديد - قد لا يكون له معنى هنا إن لم تكن تضيفهم مباشرة */
            background-color: #2ecc71;
        }
        .btn-primary:hover {
            background-color: #27ae60;
        }

        .btn-export {
            background-color: #007bff; /* لون أزرق مميز للتصدير */
        }
        .btn-export:hover {
            background-color: #0056b3;
        }

        .btn-search {
            background-color: #6c757d; /* لون رمادي للبحث */
            padding: 12px 20px;
        }
        .btn-search:hover {
            background-color: #5a6268;
        }

        .search-sort-section {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
            padding: 15px;
            background-color: #fcfcfc;
            border-radius: 10px;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.05);
        }

        .search-form {
            display: flex;
            flex-grow: 1;
            flex-wrap: wrap;
            gap: 15px;
            justify-content: space-between;
            align-items: flex-end;
        }

        .search-form-group {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-grow: 1;
            max-width: 500px;
        }

        .search-input-group {
            position: relative;
            flex-grow: 1;
        }

        .search-input-group input {
            width: 100%;
            padding: 12px 40px 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1em;
            box-sizing: border-box;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .search-input-group input:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25);
            outline: none;
        }

        .search-input-group .search-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #888;
        }

        .filter-control-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
            align-items: flex-start;
        }

        .filter-control-group label {
            font-weight: 500;
            color: #555;
            font-size: 0.95em;
        }

        .sort-controls {
            display: flex;
            gap: 10px;
            align-items: flex-end;
        }

        .sort-controls select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 0.95em;
            cursor: pointer;
            background-color: white;
            transition: border-color 0.3s ease;
            min-width: 120px;
        }

        .sort-controls select:focus {
            border-color: #007bff;
            outline: none;
        }

        .sort-controls button {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.2em;
            color: #007bff;
            transition: color 0.2s ease;
            padding: 0;
            line-height: 1;
        }

        .sort-controls button:hover {
            color: #0056b3;
        }

        /* أنماط بطاقات السائقين (الاستمارات) */
        .driver-forms-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); /* 300px كحد أدنى للعرض */
            gap: 25px;
            padding: 20px 0;
        }

        .driver-card {
            background-color: #fdfdfd;
            border: 1px solid #e0e0e0;
            border-radius: 12px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.07);
            padding: 25px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .driver-card::before { /* تأثير شريطي علوي */
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100%;
            height: 10px;
            background: linear-gradient(90deg, #1e88e5, #42a5f5); /* لون أزرق متدرج */
            border-top-left-radius: 10px;
            border-top-right-radius: 10px;
        }

        .driver-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
            border-color: #a0d9ff;
        }

        .driver-card h2 {
            font-size: 1.8em;
            color: #2c3e50;
            margin-bottom: 15px;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
            text-align: center;
        }

        .driver-card .info-item {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1.05em;
            color: #555;
            padding: 8px 0;
            border-bottom: 1px dashed #f0f0f0;
        }
        .driver-card .info-item:last-child {
            border-bottom: none;
        }

        .driver-card .info-item i {
            color: #1e88e5;
            font-size: 1.2em;
            min-width: 25px; /* للحفاظ على محاذاة الأيقونات */
            text-align: center;
        }

        .driver-card .info-item strong {
            color: #444;
            flex-shrink: 0;
        }
        .driver-card .info-item span {
            flex-grow: 1;
        }

        .no-data-message {
            text-align: center;
            font-size: 1.3em;
            color: #777;
            padding: 50px 0;
            background-color: #fdfdfd;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-top: 20px;
        }

        /* زر العودة للوحة التحكم */
        .post-content-buttons {
            margin-top: 35px;
            display: flex;
            justify-content: center;
            padding: 0 15px;
        }

        .amazing-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 15px 30px;
            border: none;
            border-radius: 50px;
            background: linear-gradient(135deg, #6dd5ed, #2193b0);
            color: white;
            font-size: 1.1em;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            z-index: 1;
        }

        .amazing-button:hover {
            background: linear-gradient(135deg, #2193b0, #6dd5ed);
            box-shadow: 0 12px 20px rgba(0, 0, 0, 0.3);
            transform: translateY(-3px);
        }

        .amazing-button:active {
            transform: translateY(0);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .amazing-button::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.1);
            transition: transform 0.6s ease;
            transform: translateX(-100%) skewX(-30deg);
            z-index: -1;
        }

        .amazing-button:hover::after {
            transform: translateX(100%) skewX(-30deg);
        }

        .amazing-button i {
            margin-left: 10px;
            font-size: 1.2em;
        }

        .amazing-button span {
            position: relative;
            z-index: 2;
        }

        /* التجاوبية (Responsive Design) */
        @media (max-width: 992px) {
            .container {
                margin: 20px;
                padding: 25px;
            }
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .header-buttons {
                width: 100%;
                justify-content: center;
            }
            .search-sort-section {
                flex-direction: column;
                align-items: stretch;
            }
            .search-form {
                flex-direction: column;
                align-items: stretch;
            }
            .search-form-group {
                flex-direction: column;
                align-items: stretch;
                max-width: 100%;
            }
            .search-input-group {
                width: 100%;
            }
            .sort-controls {
                width: 100%;
                justify-content: space-between;
            }
            .driver-forms-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .driver-card {
                padding: 20px;
            }
            .driver-card h2 {
                font-size: 1.6em;
            }
            .driver-card .info-item {
                font-size: 0.95em;
            }
            .btn {
                padding: 10px 20px;
                font-size: 0.95em;
            }
        }
    </style>
</head>
<body>

    <div class="container">
        <header class="page-header">
            <h1><i class="fas fa-id-card-clip"></i> استمارات بيانات السائقين</h1>
            <div class="header-buttons">
                <button class="btn btn-export" id="exportToExcelDrivers"><i class="fas fa-file-excel"></i> تصدير لتقرير Excel</button>
            </div>
        </header>

        <section class="search-sort-section">
            <form action="driver_forms.php" method="GET" class="search-form">
                <div class="search-form-group">
                    <div class="search-input-group">
                        <input type="text" name="search" placeholder="ابحث باسم السائق، رقم الهوية، العنوان..." value="<?php echo $search_query; ?>">
                        <i class="fas fa-search search-icon"></i>
                    </div>
                    <button type="submit" class="btn btn-search"><i class="fas fa-search"></i> بحث</button>
                </div>
               
            </form>
        </section>

        <div class="driver-forms-grid" id="driverFormsGrid">
            <?php
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    ?>
                    <div class="driver-card" data-driver-id="<?php echo htmlspecialchars($row["id"]); ?>">
                        <h2><?php echo htmlspecialchars($row["full_name"]); ?></h2>
                       
                        <div class="info-item">
                            <i class="fas fa-briefcase"></i>
                            <strong>المهنة:</strong>
                            <span><?php echo htmlspecialchars($row["current_profession"]); ?></span>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-phone-alt"></i>
                            <strong>رقم الهاتف:</strong>
                            <span><?php echo htmlspecialchars($row["phone_number"]); ?></span>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-flag"></i>
                            <strong>الجنسية:</strong>
                            <span><?php echo htmlspecialchars($row["nationality"]); ?></span>
                        </div>
                         <div class="info-item">
                            <i class="fas fa-id-card"></i>
                            <strong>رقم الإقامة:</strong>
                            <span><?php echo htmlspecialchars($row["iqama_number"]); ?></span>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-calendar-alt"></i>
                            <strong>تاريخ انتهاء الإقامة:</strong>
                            <span><?php echo htmlspecialchars($row["iqama_expiry_date"]); ?></span>
                        </div>
                    
                       
                       
                       
                        <div class="info-item">
                            <i class="fas fa-user-check"></i>
                            <strong>حالة التواجد:</strong>
                            <span><?php echo htmlspecialchars($row["presence_status"]); ?></span>
                        </div>
                       
                      
                    </div>
                    <?php
                }
            } else {
                echo "<p class='no-data-message'>لا توجد بيانات للسائقين مطابقة لشروط البحث.</p>";
            }
            ?>
        </div>

        <div class="post-content-buttons">
            <button class="amazing-button" onclick="location.href='dashboard.php'">
                <i class="fas fa-arrow-right-from-bracket"></i> <span>العودة للوحة التحكم</span>
            </button>
        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const exportButton = document.getElementById('exportToExcelDrivers');
            if (exportButton) {
                exportButton.addEventListener('click', function() {
                    const grid = document.getElementById('driverFormsGrid');
                    if (!grid) {
                        console.error('Grid element not found!');
                        return;
                    }

                    // Prepare data for export
                    // تم تحديث رؤوس الأعمدة لتتوافق مع الأعمدة الجديدة التي يتم عرضها
                    const data = [];
                    const header = [
                        'اسم السائق', 'رقم الإقامة', 'المهنة', 'رقم الهاتف', 'الجنسية',
                        'تاريخ انتهاء الإقامة', 'رقم الجواز', 'تاريخ انتهاء الجواز',
                        'تاريخ انتهاء تصريح العمل', 'رقم الحساب البنكي', 'فئة العمل',
                        'حالة التواجد', 'الراتب', 'تاريخ آخر إجازة'
                    ];
                    data.push(header);

                    Array.from(grid.children).forEach(card => {
                        if (card.classList.contains('driver-card')) {
                            // جمع البيانات من كل info-item
                            const rowData = [];
                            const infoItems = card.querySelectorAll('.info-item span');
                            
                            // اسم السائق هو h2
                            rowData.push(card.querySelector('h2').innerText || '');

                            // باقي البيانات من info-item s
                            // ترتيب الإضافة هنا مهم ويتطابق مع ترتيب header أعلاه
                            rowData.push(infoItems[0] ? infoItems[0].innerText : ''); // رقم الإقامة
                            rowData.push(infoItems[1] ? infoItems[1].innerText : ''); // المهنة
                            rowData.push(infoItems[2] ? infoItems[2].innerText : ''); // رقم الهاتف
                            rowData.push(infoItems[3] ? infoItems[3].innerText : ''); // الجنسية
                            rowData.push(infoItems[4] ? infoItems[4].innerText : ''); // تاريخ انتهاء الإقامة
                            rowData.push(infoItems[5] ? infoItems[5].innerText : ''); // رقم الجواز
                            rowData.push(infoItems[6] ? infoItems[6].innerText : ''); // تاريخ انتهاء الجواز
                            rowData.push(infoItems[7] ? infoItems[7].innerText : ''); // تاريخ انتهاء تصريح العمل
                            rowData.push(infoItems[8] ? infoItems[8].innerText : ''); // رقم الحساب البنكي
                            rowData.push(infoItems[9] ? infoItems[9].innerText : ''); // فئة العمل
                            rowData.push(infoItems[10] ? infoItems[10].innerText : ''); // حالة التواجد
                            rowData.push(infoItems[11] ? infoItems[11].innerText : ''); // الراتب
                            rowData.push(infoItems[12] ? infoItems[12].innerText : ''); // تاريخ آخر إجازة

                            data.push(rowData);
                        }
                    });

                    if (data.length <= 1) { // Only header means no data
                        alert('لا توجد بيانات للسائقين لتصديرها.');
                        return;
                    }

                    const ws = XLSX.utils.aoa_to_sheet(data);

                    // Auto-sizing columns based on content
                    const cols = [];
                    for (let C = 0; C < header.length; ++C) {
                        let maxLength = header[C].length;
                        for (let R = 1; R < data.length; ++R) {
                            if (data[R][C]) {
                                maxLength = Math.max(maxLength, String(data[R][C]).length);
                            }
                        }
                        const width = Math.max(10, Math.min(60, maxLength + 5)); // Min 10, Max 60 for readability
                        cols.push({ wch: width });
                    }
                    ws['!cols'] = cols;

                    // Header styling
                    const headerStyle = {
                        font: { bold: true, sz: 12, color: { rgb: "FFFFFF" } },
                        fill: { fgColor: { rgb: "1E88E5" } }, // لون أزرق لرأس الجدول في Excel
                        alignment: { horizontal: "center", vertical: "center", wrapText: true },
                        border: {
                            top: { style: "thin", color: { rgb: "A0A0A0" } },
                            bottom: { style: "thin", color: { rgb: "A0A0A0" } },
                            left: { style: "thin", color: { rgb: "A0A0A0" } },
                            right: { style: "thin", color: { rgb: "A0A0A0" } }
                        }
                    };
                    for (let C = 0; C < header.length; ++C) {
                        const cellAddress = XLSX.utils.encode_cell({ r: 0, c: C });
                        if (ws[cellAddress]) {
                            ws[cellAddress].s = headerStyle;
                        }
                    }

                    ws['!view'] = { rightToLeft: true };

                    const wb = XLSX.utils.book_new();
                    XLSX.utils.book_append_sheet(wb, ws, "بيانات السائقين");

                    const date = new Date();
                    const dateStr = date.getFullYear() + "-" +
                                     String(date.getMonth() + 1).padStart(2, '0') + "-" +
                                     String(date.getDate()).padStart(2, '0');
                    const fileName = `بيانات_السائقين_${dateStr}.xlsx`;

                    XLSX.writeFile(wb, fileName);
                });
            }

            // كود إضاءة البطاقات المطابقة للبحث
            const searchInput = document.querySelector('input[name="search"]');
            const searchQueryFromInput = searchInput ? searchInput.value.trim() : '';

            if (searchQueryFromInput) {
                const driverCards = document.querySelectorAll('.driver-card');
                const searchTerms = searchQueryFromInput.toLowerCase().split(' ').filter(term => term.length > 0);

                driverCards.forEach(card => {
                    let cardMatches = true;
                    // البحث في نص كل العناصر داخل البطاقة
                    const cardText = card.innerText.toLowerCase();

                    for (const term of searchTerms) {
                        if (!cardText.includes(term)) {
                            cardMatches = false;
                            break;
                        }
                    }

                    if (cardMatches) {
                        card.style.animation = 'flashEffect 1s forwards'; // تطبيق الأنميشن
                        setTimeout(() => {
                            card.style.animation = ''; // إزالة الأنميشن بعد الانتهاء
                        }, 1000); // مدة الأنميشن
                    }
                });
            }
        });
    </script>
    <style>
        /* أنميشن الإضاءة عند البحث */
        @keyframes flashEffect {
            0% { box-shadow: 0 0 0 rgba(0, 123, 255, 0.5); transform: translateY(0); }
            25% { box-shadow: 0 0 20px rgba(0, 123, 255, 0.8), 0 0 40px rgba(0, 123, 255, 0.4); transform: translateY(-5px) scale(1.01); }
            50% { box-shadow: 0 0 0 rgba(0, 123, 255, 0.5); transform: translateY(0); }
            75% { box-shadow: 0 0 20px rgba(0, 123, 255, 0.8), 0 0 40px rgba(0, 123, 255, 0.4); transform: translateY(-2px) scale(1.005); }
            100% { box-shadow: 0 6px 18px rgba(0, 0, 0, 0.07); transform: translateY(0); }
        }
    </style>
</body>
</html>