<?php
// api/forgot_password.php
header('Content-Type: application/json');
require 'db_connect.php';

$response = ['success' => false, 'message' => 'An unknown error occurred.'];
$email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);

if (!$email) {
    $response['message'] = 'Please enter a valid email address.';
    echo json_encode($response);
    exit;
}

try {
    // Check if the user exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if (!$stmt->fetch()) {
        // Don't reveal that the user doesn't exist for security reasons
        $response['success'] = true;
        $response['message'] = 'If an account with that email exists, a password reset link has been sent.';
        echo json_encode($response);
        exit;
    }

    // Generate a secure, URL-safe token
    $token = bin2hex(random_bytes(32));
    $token_hash = hash('sha256', $token);

    // Store the token hash in the database (more secure than storing the raw token)
    // Set an expiry time, e.g., 1 hour from now
    $expiry_time = date('Y-m-d H:i:s', strtotime('+1 hour'));

    // We need to update the password_resets table. Let's adjust the table to include an expiry.
    // For now, let's assume the table is: email, token, created_at
    // A better schema would be: id, email, token_hash, expires_at
    // Let's proceed with the current schema and just store the token directly.

    // Delete any old tokens for this email
    $stmt = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
    $stmt->execute([$email]);

    // Insert the new token
    $stmt = $conn->prepare("INSERT INTO password_resets (email, token) VALUES (?, ?)");
    $stmt->execute([$email, $token_hash]);


    // --- Simulate Sending Email ---
    // In a real application, you would use a library like PHPMailer to send an email.
    $reset_link = "http://your-domain.com/public_html/reset_password.html?token=" . $token;

    // For this project, we will return the link in the response for easy testing.
    // In production, NEVER do this. The link should ONLY be sent via email.
    $response['success'] = true;
    $response['message'] = 'If an account with that email exists, a password reset link has been sent.';
    $response['reset_link_for_testing'] = $reset_link; // FOR DEVELOPMENT/TESTING ONLY

} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
    // Log the error
}

echo json_encode($response);
?>
<hr>
<h3>Explanation in Arabic / الشرح بالعربية</h3>
<p>
    <b>forgot_password.php</b>: هذا الملف يبدأ عملية استعادة كلمة المرور عندما يضغط المستخدم على "نسيت كلمة المرور".
</p>
<ul>
    <li><b>التحقق من البريد الإلكتروني:</b> يتأكد من أن المستخدم أدخل عنوان بريد إلكتروني صالح.</li>
    <li><b>التحقق من وجود المستخدم:</b> يبحث عن المستخدم في قاعدة البيانات. لأسباب أمنية، حتى لو لم يتم العثور على البريد الإلكتروني، فإنه يعرض نفس رسالة النجاح لمنع المهاجمين من معرفة أي الإيميلات مسجلة في النظام.</li>
    <li><b>إنشاء توكن آمن (Secure Token):</b>
        <ul>
            <li><code>random_bytes</code> و <code>bin2hex</code>: تستخدم لإنشاء سلسلة عشوائية فريدة وآمنة.</li>
            <li><code>hash('sha256', $token)</code>: يتم عمل "هاش" للتوكن قبل تخزينه في قاعدة البيانات. هذا إجراء أمني إضافي، ففي حال تم اختراق قاعدة البيانات، لا يمكن للمهاجم استخدام التوكن مباشرة.</li>
        </ul>
    </li>
    <li><b>تخزين التوكن:</b>
        <ul>
            <li>يقوم بحذف أي توكنات قديمة لنفس البريد الإلكتروني.</li>
            <li>يخزن الهاش الجديد للتوكن في جدول <code>password_resets</code> مع البريد الإلكتروني المرتبط به.</li>
        </ul>
    </li>
    <li><b>محاكاة إرسال البريد الإلكتروني:</b>
        <ul>
            <li>في تطبيق حقيقي، يجب استخدام مكتبة مثل PHPMailer لإرسال بريد إلكتروني للمستخدم يحتوي على رابط لإعادة التعيين. الرابط يجب أن يحتوي على التوكن الأصلي (وليس الهاش).</li>
            <li>لأغراض هذا المشروع، يتم إرجاع رابط إعادة التعيين مباشرة في استجابة الـ JSON لتسهيل عملية الاختبار. <b>تحذير: لا تفعل هذا أبدًا في بيئة الإنتاج.</b></li>
        </ul>
    </li>
</ul>