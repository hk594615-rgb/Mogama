<?php
// employee_dashboard.php - لوحة تحكم الموظف لتسجيل الحضور والانصراف
session_start();
require_once 'dbconnect.php';

// التحقق من أن المستخدم مسجل الدخول
if (!isset($_SESSION['employee_access_code'])) {
    header('Location: login.php');
    exit();
}

$employee_access_code = $_SESSION['employee_access_code'];
$message = '';

// تهيئة المتغيرات بقيمة افتراضية لمنع التحذير
$has_started_today = false;
$has_ended_today = false;

// البحث عن معرف الموظف (id) أولاً
$employee_id = null;
$stmt_get_id = $conn->prepare("SELECT id FROM employees WHERE employee_access_code = ?");
if ($stmt_get_id) {
    $stmt_get_id->bind_param("s", $employee_access_code);
    $stmt_get_id->execute();
    $result_get_id = $stmt_get_id->get_result();
    if ($employee_data = $result_get_id->fetch_assoc()) {
        $employee_id = $employee_data['id'];
    }
    $stmt_get_id->close();
}

// التحقق مما إذا كان الموظف قد سجل بداية أو نهاية دوامه اليوم
$today_date = date('Y-m-d');
if ($employee_id) {
    $stmt = $conn->prepare("SELECT start_time, end_time FROM attendance_records WHERE employee_id = ? AND submission_date = ?");
    if ($stmt) {
        $stmt->bind_param("is", $employee_id, $today_date);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            if ($row['start_time'] !== null) {
                $has_started_today = true;
            }
            if ($row['end_time'] !== null) {
                $has_ended_today = true;
            }
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الموظف</title>
    <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Cairo', sans-serif;
        }
        .message-box {
            display: none;
            text-align: right;
            border-radius: 0.5rem;
            padding: 1rem;
            margin-bottom: 1rem;
            font-weight: bold;
        }
        .message-box.bg-green-100 { color: #166534; }
        .message-box.bg-red-100 { color: #b91c1c; }
        .message-box.bg-blue-100 { color: #1e40af; }
    </style>
</head>
<body class="bg-gray-100 p-8 flex items-center justify-center min-h-screen">
    <div class="max-w-xl w-full bg-white p-8 rounded-xl shadow-lg text-center">
      <div class="max-w-3xl mx-auto p-6 bg-white rounded-xl shadow-md">
                <h1 class="text-3xl font-bold text-gray-800 mb-4 text-right">تسجيل حضور وانصراف</h1>
                <p class="text-gray-700 leading-relaxed text-right">
                    <span class="font-semibold text-red-600">ملاحظة:</span>
                    نود الإشعار حول استخدام الحضور والإنصراف في الميعاد الفعلي ولحظة وصولك إلى موقع العمل، 
                    كما يجب الأخذ في الاعتبار أن تسجيل الحضور والإنصراف يتم بشكل يومي مرتين فقط، 
                    لذلك لا تقم بتسجيل الإنصراف إلا عند الخروج النهائي من الموقع، 
                    وذلك ضمانًا لك في تسجيل الساعات الإضافية لدى الإدارة المالية.
                </p>
            </div>
        <div id="message-box" class="message-box"></div>
        
        <div class="flex flex-col space-y-4">
            <?php if (!$has_started_today): ?>
                <button id="start-button" class="w-full bg-blue-600 text-white font-semibold py-3 px-6 rounded-full shadow-lg hover:bg-blue-700 transition-colors duration-300 flex items-center justify-center space-x-2">
                    <i class="fas fa-play-circle"></i>
                    <span>تسجيل بداية الدوام</span>
                </button>
            <?php elseif (!$has_ended_today): ?>
                <button id="end-button" class="w-full bg-indigo-600 text-white font-semibold py-3 px-6 rounded-full shadow-lg hover:bg-indigo-700 transition-colors duration-300 flex items-center justify-center space-x-2">
                    <i class="fas fa-stop-circle"></i>
                    <span>تسجيل نهاية الدوام</span>
                </button>
            <?php else: ?>
                <div class="bg-green-100 text-green-700 p-4 rounded-lg font-semibold">
                    <i class="fas fa-check-circle ml-2"></i> لقد تم تسجيل حضورك وانصرافك لهذا اليوم.
                </div>
            <?php endif; ?>
        </div>

        <div class="mt-8 text-center">
            <a href="dashboard_actions.php" class="inline-flex items-center px-6 py-3 bg-gray-200 text-gray-800 font-semibold rounded-full shadow-lg hover:bg-gray-300 transition-colors duration-300">
                <i class="fas fa-arrow-right-from-bracket ml-2"></i> العودة إلى لوحة التحكم
            </a>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const startButton = document.getElementById('start-button');
            const endButton = document.getElementById('end-button');
            const messageDiv = document.getElementById('message-box');

            function showMessage(message, type) {
                messageDiv.textContent = message;
                messageDiv.className = `message-box bg-${type}-100 text-${type}-700`;
                messageDiv.style.display = 'block';
            }

            function getLocationAndSubmit(action) {
                showMessage('جاري تحديد الموقع...', 'blue');
                function getBrowserLocation(callback) {
                    if (navigator.geolocation) {
                        navigator.geolocation.getCurrentPosition(
                            (position) => {
                                callback({
                                    latitude: position.coords.latitude,
                                    longitude: position.coords.longitude
                                });
                            },
                            (error) => {
                                console.error('Geolocation failed:', error);
                                callback(null);
                            },
                            {
                                enableHighAccuracy: true,
                                timeout: 5000,
                                maximumAge: 0
                            }
                        );
                    } else {
                        console.error('Geolocation is not supported by this browser.');
                        callback(null);
                    }
                }

                function getFallbackLocation(callback) {
                    fetch('https://ipinfo.io/json')
                        .then(response => response.json())
                        .then(data => {
                            if (data.loc) {
                                const [latitude, longitude] = data.loc.split(',');
                                callback({ latitude, longitude });
                            } else {
                                console.error('Fallback location failed.');
                                callback(null);
                            }
                        })
                        .catch(error => {
                            console.error('Failed to get fallback location:', error);
                            callback(null);
                        });
                }
                
                getBrowserLocation((browserLocation) => {
                    if (browserLocation) {
                        submitAttendance(action, browserLocation.latitude, browserLocation.longitude);
                    } else {
                        showMessage('جاري معالجة الطلب..', 'blue');
                        getFallbackLocation((fallbackLocation) => {
                            if (fallbackLocation) {
                                submitAttendance(action, fallbackLocation.latitude, fallbackLocation.longitude);
                            } else {
                                showMessage('فشل تحديد الموقع البديل. يرجى المحاولة مرة أخرى.', 'red');
                            }
                        });
                    }
                });
            }

            function submitAttendance(action, latitude, longitude) {
                const submitButton = (action === 'start') ? startButton : endButton;
                submitButton.disabled = true;
                submitButton.innerHTML = `<i class="fas fa-spinner fa-spin ml-2"></i><span>جاري الإرسال...</span>`;

                const now = new Date();
                const timeString = `${now.getHours().toString().padStart(2, '0')}:${now.getMinutes().toString().padStart(2, '0')}:${now.getSeconds().toString().padStart(2, '0')}`;

                const formData = new FormData();
                formData.append('latitude', latitude);
                formData.append('longitude', longitude);
                formData.append('action', action);
                formData.append('submission_time', timeString);
                
                fetch('submit_attendance.php', {
                    method: 'POST',
                    body: formData,
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showMessage(data.message, 'green');
                        setTimeout(() => window.location.reload(), 1000);
                    } else {
                        showMessage(`حدث خطأ: ${data.message}`, 'red');
                        submitButton.disabled = false;
                        submitButton.innerHTML = `<i class="fas fa-paper-plane ml-2"></i><span>${(action === 'start') ? 'تسجيل بداية الدوام' : 'تسجيل نهاية الدوام'}</span>`;
                    }
                })
                .catch(error => {
                    console.error('Fetch error:', error);
                    showMessage(`حدث خطأ في الاتصال بالخادم: ${error.message}`, 'red');
                    submitButton.disabled = false;
                    submitButton.innerHTML = `<i class="fas fa-paper-plane ml-2"></i><span>${(action === 'start') ? 'تسجيل بداية الدوام' : 'تسجيل نهاية الدوام'}</span>`;
                });
            }

            if (startButton) {
                startButton.addEventListener('click', () => {
                    getLocationAndSubmit('start');
                });
            }

            if (endButton) {
                endButton.addEventListener('click', () => {
                    getLocationAndSubmit('end');
                });
            }
        });
    </script>
</body>
</html>