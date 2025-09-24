<?php
// api/reset_password.php
header('Content-Type: application/json');
require 'db_connect.php';

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// --- Input Validation ---
$token = $_POST['token'] ?? '';
$password = $_POST['password'] ?? '';

if (empty($token)) {
    $response['message'] = 'Invalid or missing reset token.';
    echo json_encode($response);
    exit;
}

if (empty($password) || strlen($password) < 8) {
    $response['message'] = 'Password must be at least 8 characters long.';
    echo json_encode($response);
    exit;
}

try {
    // Hash the token received from the URL to match the one in the DB
    $token_hash = hash('sha256', $token);

    // --- Find the token in the database ---
    // Also check if the token has expired (e.g., created within the last hour)
    $stmt = $conn->prepare(
        "SELECT email FROM password_resets WHERE token = ? AND created_at >= NOW() - INTERVAL 1 HOUR"
    );
    $stmt->execute([$token_hash]);
    $reset_request = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($reset_request) {
        $email = $reset_request['email'];

        // --- Token is valid, update the password ---
        $new_hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $conn->beginTransaction();

        // Update user's password
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt->execute([$new_hashed_password, $email]);

        // Delete the token so it can't be used again
        $stmt = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
        $stmt->execute([$email]);

        $conn->commit();

        $response['success'] = true;
        $response['message'] = 'Your password has been reset successfully. You can now log in.';

    } else {
        // Token is invalid or expired
        $response['message'] = 'This password reset link is invalid or has expired.';
    }

} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    $response['message'] = 'Database error: ' . $e->getMessage();
    // Log the error
}

echo json_encode($response);
?>
<hr>
<h3>Explanation in Arabic / الشرح بالعربية</h3>
<p>
    <b>reset_password.php</b>: هذا هو الملف الذي يكمل عملية إعادة تعيين كلمة المرور.
</p>
<ul>
    <li><b>التحقق من المدخلات:</b> يتأكد من استلام التوكن وكلمة المرور الجديدة، ويتحقق من أن كلمة المرور الجديدة تفي بالمتطلبات (8 أحرف على الأقل).</li>
    <li><b>التحقق من التوكن:</b>
        <ul>
            <li>يقوم بعمل "هاش" للتوكن المستلم من الرابط لمقارنته بالهاش المخزن في قاعدة البيانات.</li>
            <li>يبحث في جدول <code>password_resets</code> عن التوكن.</li>
            <li>يضيف شرطًا للتحقق من أن التوكن لم تنته صلاحيته (على سبيل المثال، تم إنشاؤه في الساعة الأخيرة). هذا يمنع استخدام الروابط القديمة.</li>
        </ul>
    </li>
    <li><b>تحديث كلمة المرور:</b>
        <ul>
            <li>إذا كان التوكن صالحًا وغير منتهي الصلاحية، فإنه يسترجع البريد الإلكتروني المرتبط به.</li>
            <li>يقوم بتشفير (hashing) كلمة المرور الجديدة باستخدام <code>password_hash</code>.</li>
            <li>يستخدم <code>Transaction</code> لضمان تنفيذ العمليات بشكل متكامل.</li>
            <li>يقوم بتحديث كلمة المرور للمستخدم المطابق للبريد الإلكتروني في جدول <code>users</code>.</li>
            <li>يقوم بحذف التوكن من جدول <code>password_resets</code> فوراً لمنع إعادة استخدامه مرة أخرى.</li>
        </ul>
    </li>
    <li><b>الاستجابة:</b> يرجع استجابة JSON لإبلاغ المستخدم بما إذا كانت العملية قد نجحت أم أن الرابط غير صالح أو منتهي الصلاحية.</li>
</ul>