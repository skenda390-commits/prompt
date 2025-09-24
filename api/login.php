<?php
// api/login.php
session_start();
header('Content-Type: application/json');

require 'db_connect.php';

$response = ['success' => false, 'message' => 'Invalid request.'];

// --- Input Validation ---
$email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
$password = $_POST['password'] ?? '';
$device_fingerprint = $_POST['device_fingerprint'] ?? '';
$ip_address = $_SERVER['REMOTE_ADDR'];

if (!$email || empty($password) || empty($device_fingerprint)) {
    $response['message'] = 'Email, password, and device fingerprint are required.';
    echo json_encode($response);
    exit;
}

try {
    // --- Find User by Email ---
    $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // --- Verify Password ---
    if ($user && password_verify($password, $user['password'])) {
        // Password is correct, start a new session
        session_regenerate_id(true); // Prevent session fixation attacks

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['email'] = $email;
        $_SESSION['role'] = $user['role'];

        // --- Record Device/IP Info ---
        // Check if this device is already recorded for this user
        $stmt = $conn->prepare("SELECT id FROM device_ips WHERE user_id = ? AND device_fingerprint = ?");
        $stmt->execute([$user['id'], $device_fingerprint]);
        if (!$stmt->fetch()) {
            // New device for this user, record it
            $stmt = $conn->prepare("INSERT INTO device_ips (user_id, device_fingerprint, ip_address) VALUES (?, ?, ?)");
            $stmt->execute([$user['id'], $device_fingerprint, $ip_address]);
        }

        $response['success'] = true;
        $response['message'] = 'Login successful!';
        $response['role'] = $user['role']; // Send role to redirect admin if needed

    } else {
        // Invalid credentials
        $response['message'] = 'Invalid email or password.';
    }

} catch (PDOException $e) {
    // In production, log this error.
    $response['message'] = 'Database error: ' . $e->getMessage();
}

echo json_encode($response);
?>
<hr>
<h3>Explanation in Arabic / الشرح بالعربية</h3>
<p>
    <b>login.php</b>: هذا الملف يعالج طلبات تسجيل دخول المستخدمين.
</p>
<ul>
    <li><b>التحقق من المدخلات:</b> يتأكد من استلام البريد الإلكتروني وكلمة المرور وبصمة الجهاز.</li>
    <li><b>البحث عن المستخدم:</b> يبحث في جدول <code>users</code> عن مستخدم يطابق البريد الإلكتروني المُرسل.</li>
    <li><b>التحقق من كلمة المرور:</b>
        <ul>
            <li>إذا تم العثور على المستخدم، يستخدم دالة <code>password_verify</code> لمقارنة كلمة المرور المُرسلة مع الهاش (Hash) المخزن في قاعدة البيانات. هذه هي الطريقة الآمنة للتحقق من كلمات المرور دون الحاجة لفك تشفيرها.</li>
        </ul>
    </li>
    <li><b>إنشاء الجلسة (Session):</b>
        <ul>
            <li>إذا كانت بيانات الدخول صحيحة، يقوم بإنشاء جلسة جديدة للمستخدم.</li>
            <li><code>session_regenerate_id(true)</code>: أمر هام جداً لتجديد معرف الجلسة، مما يساعد في الحماية من هجمات تثبيت الجلسة (Session Fixation).</li>
            <li>يخزن معرف المستخدم وبريده الإلكتروني وصلاحياته (user/admin) في متغيرات الجلسة <code>$_SESSION</code> للوصول إليها لاحقاً في صفحات أخرى.</li>
        </ul>
    </li>
    <li><b>تسجيل الجهاز الجديد:</b>
        <ul>
            <li>يتحقق إذا كانت بصمة الجهاز الحالية مسجلة مسبقاً لهذا المستخدم.</li>
            <li>إذا لم تكن مسجلة، يقوم بإضافتها إلى جدول <code>device_ips</code>. هذا يساعد في تتبع الأجهزة التي يستخدمها كل مشترك.</li>
        </ul>
    </li>
    <li><b>الاستجابة:</b> يرجع استجابة بصيغة JSON تحتوي على حالة تسجيل الدخول، ورسالة توضيحية، وصلاحيات المستخدم (role) لتوجيه المدير إلى لوحة التحكم الخاصة به.</li>
</ul>