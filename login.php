<?php
// login.php - صفحة عرض نموذج تسجيل الدخول
session_start(); // ابدأ الجلسة لاستقبال وعرض رسائل الخطأ

// إعدادات عرض الأخطاء (للتطوير فقط، أزلها في الإنتاج)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - لوحة التحكم</title>
        <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* المتغيرات الأساسية للألوان والظلال */
        :root {
            --primary-color: #6a006a; /* أرجواني عميق */
            --secondary-color: #8e24aa; /* بنفسجي مشرق */
            --accent-color: #ffc107; /* أصفر ذهبي */
            --background-dark: #1a001a; /* خلفية داكنة */
            --text-light: #ffffff; /* نص فاتح */
            --shadow-light: rgba(0, 0, 0, 0.1);
            --shadow-medium: rgba(0, 0, 0, 0.2);
        }

        /* تنسيقات عامة للجسم والخطوط */
        body {
            font-family: 'Cairo', sans-serif;
            background-color: var(--background-dark);
            color: #333;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            text-align: right;
            direction: rtl;
        }

        /* تنسيقات الحاوية الرئيسية للنموذج */
        .login-container {
            background: linear-gradient(135deg, #ffffff, #f0f0f0);
            padding: 2.5rem;
            border-radius: 1.5rem;
            box-shadow: 0 15px 30px var(--shadow-medium);
            width: 100%;
            max-width: 420px;
            text-align: center;
            animation: fadeIn 0.8s ease-out;
            border: 2px solid var(--secondary-color);
        }

        /* تنسيقات العنوان */
        h1 {
            color: var(--primary-color);
            margin-bottom: 0.5rem;
            font-size: 1.8rem;
            font-weight: 700;
        }

        .subtitle {
            color: #666;
            margin-top: 0;
            margin-bottom: 2rem;
            font-size: 1rem;
        }

        /* تنسيقات أيقونة القفل */
        .lock-icon {
            font-size: 3rem;
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            transition: transform 0.3s ease, color 0.3s ease;
        }

        /* تنسيقات الحقول والمجموعات */
        .form-group {
            position: relative;
            margin-bottom: 1.5rem;
        }

        .form-input {
            width: 100%;
            padding: 1rem 1.25rem;
            padding-right: 3rem;
            border: 1px solid #ddd;
            border-radius: 9999px;
            font-size: 1rem;
            transition: all 0.3s ease;
            box-sizing: border-box;
            background-color: #fff;
        }

        .form-input:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 3px rgba(142, 36, 170, 0.2);
            outline: none;
        }

        .input-icon {
            position: absolute;
            top: 50%;
            right: 1rem;
            transform: translateY(-50%);
            color: #999;
            pointer-events: none;
        }
        
        .password-toggle-icon {
            position: absolute;
            top: 50%;
            left: 1rem;
            transform: translateY(-50%);
            color: #999;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .password-toggle-icon:hover {
            color: #333;
        }

        /* تنسيقات زر تسجيل الدخول */
        .login-button {
            width: 100%;
            background: var(--primary-color);
            color: var(--text-light);
            border: none;
            padding: 1rem;
            border-radius: 9999px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.1s ease;
            box-shadow: 0 5px 15px var(--shadow-medium);
        }

        .login-button:hover:not(:disabled) {
            background-color: var(--secondary-color);
            transform: translateY(-2px);
        }

        .login-button:disabled {
            background-color: #ccc;
            cursor: not-allowed;
            box-shadow: none;
        }

        /* رسالة الخطأ */
        #errorMessage {
            background-color: #fff3cd;
            color: #856404;
            padding: 1rem;
            border-radius: 0.75rem;
            margin-top: 1.5rem;
            display: none;
            text-align: center;
            animation: slideIn 0.5s ease-out;
            border: 1px solid #ffeeba;
        }

        /* الحالات الخاصة للقفل */
        .lock-opening {
            animation: lockOpening 0.8s infinite alternate;
        }
        
        .lock-success {
            color: #2ecc71; /* لون أخضر للنجاح */
            animation: glowGreen 0.5s ease-in-out;
        }
        
        .lock-error {
            color: #e74c3c; /* لون أحمر للفشل */
            animation: shake 0.5s;
        }

        /* الحالات الخاصة للأزرار */
        .btn-loading {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .spinner {
            border: 4px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top: 4px solid #fff;
            width: 1.25rem;
            height: 1.25rem;
            -webkit-animation: spin 1s linear infinite;
            animation: spin 1s linear infinite;
            margin-left: 0.5rem;
        }

        /* @media query for mobile devices */
        @media (max-width: 600px) {
            body {
                padding: 1rem;
            }

            .login-container {
                padding: 1.5rem;
                width: 100%;
                max-width: none;
                border-radius: 1rem;
            }

            h1 {
                font-size: 1.5rem;
            }

            .subtitle {
                font-size: 0.9rem;
                margin-bottom: 1.5rem;
            }

            .lock-icon {
                font-size: 2.5rem;
                margin-bottom: 1rem;
            }

            .form-input {
                font-size: 0.9rem;
                padding: 0.75rem 1rem;
                padding-right: 2.5rem;
            }
        }


        /* Keyframes للرسوم المتحركة */
        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes lockOpening {
            0% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-5px) rotate(-5deg); }
            100% { transform: translateY(0) rotate(0deg); }
        }

        @keyframes glowGreen {
            0% { color: #2ecc71; text-shadow: 0 0 5px #2ecc71; }
            50% { color: #2ecc71; text-shadow: 0 0 20px #2ecc71; }
            100% { color: #2ecc71; text-shadow: 0 0 5px #2ecc71; }
        }

        @keyframes shake {
            10%, 90% { transform: translate3d(-1px, 0, 0); }
            20%, 80% { transform: translate3d(2px, 0, 0); }
            30%, 50%, 70% { transform: translate3d(-4px, 0, 0); }
            40%, 60% { transform: translate3d(4px, 0, 0); }
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <i class="fas fa-lock lock-icon" id="lockIcon"></i>
        <h1>تسجيل الدخول</h1>
        <p class="subtitle">أدخل بيانات الاعتماد الخاصة بك للوصول إلى النظام</p>

        <div id="errorMessage" class="error-message"></div>

        <form id="loginForm" action="auth_login.php" method="POST">
            <div class="form-group">
                <input type="text" id="employee_code" name="employee_code" class="form-input" placeholder="الكود الوظيفي" required>
                <i class="fas fa-user input-icon"></i>
            </div>
            <div class="form-group">
                <input type="password" id="password" name="password" class="form-input" placeholder="كلمة المرور" required>
                <i class="fas fa-lock input-icon"></i>
                <i class="fas fa-eye password-toggle-icon" id="password-toggle"></i>
            </div>
            <button type="submit" class="login-button" id="loginButton">
                تسجيل الدخول
            </button>
        </form>
    </div>

    <script>
        document.getElementById('loginForm').addEventListener('submit', async function(event) {
            event.preventDefault();

            const form = event.target;
            const loginButton = document.getElementById('loginButton');
            const lockIcon = document.getElementById('lockIcon');
            const errorMessageDiv = document.getElementById('errorMessage');

            loginButton.disabled = true;
            loginButton.innerHTML = `<span class="spinner"></span> <span>جاري الدخول...</span>`;
            lockIcon.classList.remove('lock-error', 'lock-success');
            lockIcon.classList.add('lock-opening');
            errorMessageDiv.style.display = 'none';

            const formData = new FormData(form);

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: formData
                });
                
                if (!response.ok) {
                    throw new Error(`استجابة الخادم غير ناجحة: ${response.status}`);
                }

                const contentType = response.headers.get("content-type");
                if (contentType && contentType.indexOf("application/json") !== -1) {
                    const result = await response.json();

                    if (result.success) {
                        lockIcon.classList.remove('lock-opening');
                        lockIcon.classList.add('lock-success');
                        
                        errorMessageDiv.style.display = 'none';

                        setTimeout(() => {
                            window.location.href = result.redirect_to;
                        }, 1000);
                    } else {
                        lockIcon.classList.remove('lock-opening');
                        lockIcon.classList.add('lock-error');
                        errorMessageDiv.textContent = result.message;
                        errorMessageDiv.style.display = 'block';

                        setTimeout(() => {
                            loginButton.disabled = false;
                            loginButton.innerHTML = `تسجيل الدخول`;
                            lockIcon.classList.remove('lock-error');
                        }, 3000);
                    }
                } else {
                    lockIcon.classList.remove('lock-opening');
                    lockIcon.classList.add('lock-error');
                    errorMessageDiv.textContent = 'حدث خطأ في استجابة الخادم. يرجى التأكد من أن ملف auth_login.php لا يقوم بإخراج أي محتوى قبل JSON.';
                    errorMessageDiv.style.display = 'block';

                    setTimeout(() => {
                        loginButton.disabled = false;
                        loginButton.innerHTML = `تسجيل الدخول`;
                        lockIcon.classList.remove('lock-error');
                    }, 3000);
                }
            } catch (error) {
                console.error('Fetch error:', error);
                lockIcon.classList.remove('lock-opening');
                lockIcon.classList.add('lock-error');
                errorMessageDiv.textContent = `حدث خطأ أثناء الاتصال بالخادم: ${error.message}. يرجى المحاولة مرة أخرى.`;
                errorMessageDiv.style.display = 'block';

                setTimeout(() => {
                    loginButton.disabled = false;
                    loginButton.innerHTML = `تسجيل الدخول`;
                    lockIcon.classList.remove('lock-error');
                }, 3000);
            }
        });

        // كود تبديل إظهار/إخفاء كلمة المرور
        const passwordInput = document.getElementById('password');
        const passwordToggle = document.getElementById('password-toggle');

        passwordToggle.addEventListener('click', function() {
            // تبديل نوع الحقل
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);

            // تبديل أيقونة العين
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    </script>
</body>
</html>