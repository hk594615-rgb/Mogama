<?php
header('Content-Type: application/json; charset=UTF-8'); // تأكد من أن الاستجابة JSON

// عنوان البريد الإلكتروني الذي ستصل إليه الرسائل
$to_email = "hk594615@gmail.com"; // البريد الإلكتروني الخاص بك الذي ستستقبل عليه الرسائل

// تحقق مما إذا كان الطلب هو POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // جلب البيانات من النموذج وتأمينها
    $full_name = htmlspecialchars(strip_tags(trim($_POST["full_name"] ?? '')));
    $email = htmlspecialchars(strip_tags(trim($_POST["email"] ?? 'لا يوجد بريد إلكتروني'))); // أصبح اختياريًا
    $subject = htmlspecialchars(strip_tags(trim($_POST["subject"] ?? 'لا يوجد موضوع')));
    $message = htmlspecialchars(strip_tags(trim($_POST["message"] ?? '')));

    // التحقق من أن الحقول المطلوبة (الاسم والرسالة) ليست فارغة
    if (empty($full_name) || empty($message)) {
        echo json_encode(["status" => "error", "message" => "الرجاء ملء حقل الاسم والرسالة."]);
        exit;
    }

    // تجهيز موضوع البريد الإلكتروني
    $email_subject = "شكوى جديدة من " . $full_name . " (موقع إسناد المدن)";
    if (!empty($subject) && $subject !== 'لا يوجد موضوع') {
        $email_subject .= ": " . $subject;
    }

    // تجهيز محتوى الرسالة
    $email_body = "الاسم: " . $full_name . "\n";
    $email_body .= "البريد الإلكتروني (إن وجد): " . $email . "\n"; // تضمين البريد الإلكتروني إذا تم إدخاله
    $email_body .= "الموضوع: " . $subject . "\n\n";
    $email_body .= "الرسالة:\n" . $message;

    // تجهيز رأس الرسالة (Headers)
    // من المهم استخدام عنوان بريد إلكتروني حقيقي موجود على نفس الدومين الذي يتم إرسال الرسالة منه
    // لتجنب وضع الرسائل في البريد المزعج (Spam).
    // إذا كنت تستخدم استضافة مدفوعة، استبدل 'noreply@yourdomain.com' ببريد إلكتروني فعلي.
    // إذا كنت تختبر محليًا، يمكنك استخدام أي بريد، لكن قد يتم وضعها في السبام.
    $headers = "From: noreply@esnad-company.com\r\n"; // مثال: استخدم دومين شركتك
    $headers .= "Reply-To: " . ($email !== 'لا يوجد بريد إلكتروني' ? $email : $to_email) . "\r\n"; // الرد على بريد الزائر إن وجد، وإلا على بريدك
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n"; // للتأكد من دعم اللغة العربية

    // إرسال البريد الإلكتروني
    if (mail($to_email, $email_subject, $email_body, $headers)) {
        echo json_encode(["status" => "success", "message" => "تم استلام شكواك بنجاح. سيتم التواصل معك قريبًا."]);
    } else {
        // يمكن تسجيل هذا الخطأ لمزيد من التحقيق
        error_log("Failed to send email. To: $to_email, Subject: $email_subject");
        echo json_encode(["status" => "error", "message" => "عذراً، حدث خطأ أثناء إرسال الشكوى. الرجاء المحاولة لاحقًا أو التواصل معنا مباشرة."]);
    }

} else {
    // إذا لم يكن الطلب POST، أعد التوجيه إلى الصفحة الرئيسية
    // هذا يمنع الوصول المباشر لملف process_form.php
    header("Location: home.html");
    exit;
}
?>