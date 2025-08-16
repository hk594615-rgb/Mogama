<?php
session_start();
require_once 'dbconnect.php'; // تأكد من وجود ملف الاتصال بقاعدة البيانات

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header('Location: auth_login.php');
    exit();
}

// تهيئة مصفوفة لتتبع التعاميم التي تمت مشاهدتها في هذه الجلسة
if (!isset($_SESSION['viewed_circulars'])) {
    $_SESSION['viewed_circulars'] = [];
}

$message = '';
$approved_circulars = [];

// جلب التعاميم التي تمت الموافقة عليها فقط، مع جلب عدد المشاهدات
if ($conn) {
    $sql = "SELECT id, circular_name, circular_number, circular_content, created_at, created_by_role, views_count FROM administrative_circulars WHERE approval_status = 'تمت الموافقة' ORDER BY created_at DESC";
    $result = $conn->query($sql);

    if ($result) {
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $approved_circulars[] = $row;
            }
            $result->free();
        } else {
            $message = 'لا توجد تعاميم إدارية معتمدة لعرضها حالياً.';
        }
    } else {
        $message = 'خطأ في جلب التعاميم: ' . $conn->error;
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التعاميم الإدارية</title>
    <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #f0f2f5;
            color: #1a202c;
        }
        .circular-card {
            background-color: #ffffff;
            border-radius: 1rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease-in-out, box-shadow 0.3s ease-in-out;
        }
        .circular-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .circular-content h1, .circular-content h2, .circular-content h3 {
            font-weight: 700;
            margin-top: 1rem;
            margin-bottom: 0.5rem;
        }
        .circular-content p {
            margin-bottom: 1rem;
            line-height: 1.6;
        }
        .circular-content ul, .circular-content ol {
            margin-bottom: 1rem;
            padding-right: 1.5rem;
        }

        /* Modal styles */
        .modal {
            display: none; /* Hidden by default */
            position: fixed; /* Stay in place */
            z-index: 1000; /* Sit on top */
            left: 0;
            top: 0;
            width: 100%; /* Full width */
            height: 100%; /* Full height */
            overflow: auto; /* Enable scroll if needed */
            background-color: rgba(0,0,0,0.6); /* Black w/ opacity */
            justify-content: center;
            align-items: center;
            animation: fadeIn 0.3s ease-out;
        }

        .modal-content {
            background-color: #fefefe;
            margin: auto;
            padding: 2rem;
            border-radius: 1rem;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            width: 90%;
            max-width: 800px;
            position: relative;
            animation: slideIn 0.3s ease-out;
            max-height: 90vh; /* Limit height for scrollability */
            overflow-y: auto; /* Enable scrolling for content */
        }

        .close-button {
            color: #aaa;
            float: left; /* Position to the left for RTL */
            font-size: 2.5rem;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .close-button:hover,
        .close-button:focus {
            color: #333;
            text-decoration: none;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
        }

        .modal-header h3 {
            font-size: 2rem;
            font-weight: 700;
            color: #2b6cb0; /* Blue-700 */
            margin: 0;
        }

        .modal-body {
            line-height: 1.7;
            color: #4a5568; /* Gray-700 */
        }
        
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
    </style>
</head>
<body class="p-8">
    <div class="container mx-auto max-w-4xl">
        <h1 class="text-4xl font-bold mb-8 text-center text-gray-800">التعاميم الإدارية</h1>

        <?php if ($message): ?>
            <div class="bg-blue-100 text-blue-800 p-4 rounded-xl text-center shadow-md">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php else: ?>
            <div class="space-y-8">
                <?php foreach ($approved_circulars as $circular): ?>
                    <div class="circular-card p-8 border border-gray-200">
                        <div class="flex justify-between items-start mb-4 border-b pb-4 border-gray-200">
                            <div>
                                <h2 class="text-2xl font-bold text-blue-700"><?= htmlspecialchars($circular['circular_name']) ?></h2>
                                <p class="text-gray-500 text-sm mt-1">رقم التعميم: <span class="font-semibold"><?= htmlspecialchars($circular['circular_number']) ?></span></p>
                            </div>
                            <div class="text-left text-sm text-gray-500 flex items-center">
                                <p class="ml-4">تاريخ الإنشاء: <span class="font-semibold"><?= htmlspecialchars($circular['created_at']) ?></span></p>
                                <p class="ml-4 text-gray-600">
                                    <i class="fas fa-eye"></i> المشاهدات: <span class="views-count-<?= htmlspecialchars($circular['id']) ?> font-semibold"><?= htmlspecialchars($circular['views_count']) ?></span>
                                </p>
                                <!-- زر عرض التعميم -->
                                <button class="view-circular-btn bg-blue-500 hover:bg-blue-600 text-white font-bold py-2 px-4 rounded-full transition-colors duration-300 mr-2"
                                        data-circular-id="<?= htmlspecialchars($circular['id']) ?>"
                                        data-title="<?= htmlspecialchars($circular['circular_name']) ?>"
                                        data-content="<?= htmlspecialchars($circular['circular_content']) ?>">
                                    <i class="fas fa-eye ml-2"></i> عرض
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="mt-10 text-center">
            <a href="dashboard.php" class="inline-flex items-center px-6 py-3 bg-blue-600 text-white font-semibold rounded-full shadow-lg hover:bg-blue-700 transition-colors duration-300">
                <i class="fas fa-arrow-right-from-bracket ml-2"></i> العودة إلى لوحة التحكم
            </a>
        </div>
    </div>

    <!-- The Modal Structure -->
    <div id="circularModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <span class="close-button">&times;</span>
                <h3 id="modalTitle"></h3>
            </div>
            <div id="modalBody" class="modal-body">
                <!-- Circular content will be loaded here -->
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const circularModal = document.getElementById('circularModal');
            const closeButton = document.querySelector('.close-button');
            const modalTitle = document.getElementById('modalTitle');
            const modalBody = document.getElementById('modalBody');

            // Get all view circular buttons
            const viewCircularButtons = document.querySelectorAll('.view-circular-btn');

            viewCircularButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const circularId = this.dataset.circularId;
                    const title = this.dataset.title;
                    const content = this.dataset.content;

                    modalTitle.textContent = title;
                    modalBody.innerHTML = content; // Use innerHTML to render HTML content

                    circularModal.style.display = 'flex'; // Show the modal

                    // Track circular view via AJAX
                    trackCircularView(circularId);
                });
            });

            // Function to track circular view
            function trackCircularView(circularId) {
                const formData = new FormData();
                formData.append('circular_id', circularId);

                fetch('track_circular_view.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // If the view was successfully incremented (or already counted in session)
                        // Update the views count on the page if it was actually incremented
                        if (data.message === 'تم تحديث عدد المشاهدات بنجاح.') {
                            const viewsCountSpan = document.querySelector(`.views-count-${circularId}`);
                            if (viewsCountSpan) {
                                viewsCountSpan.textContent = parseInt(viewsCountSpan.textContent) + 1;
                            }
                        }
                        console.log(data.message);
                    } else {
                        console.error('Error tracking view:', data.message);
                    }
                })
                .catch(error => {
                    console.error('Fetch error:', error);
                });
            }

            // When the user clicks on <span> (x), close the modal
            closeButton.addEventListener('click', function() {
                circularModal.style.display = 'none';
            });

            // When the user clicks anywhere outside of the modal, close it
            window.addEventListener('click', function(event) {
                if (event.target == circularModal) {
                    circularModal.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>
