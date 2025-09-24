<?php
// api/register.php
session_start();
header('Content-Type: application/json');

require 'db_connect.php';

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// --- Input Validation ---
$email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
$password = $_POST['password'] ?? '';
$device_fingerprint = $_POST['device_fingerprint'] ?? '';
$ip_address = $_SERVER['REMOTE_ADDR'];

if (!$email) {
    $response['message'] = 'Invalid email address provided.';
    echo json_encode($response);
    exit;
}

if (empty($password) || strlen($password) < 8) {
    $response['message'] = 'Password must be at least 8 characters long.';
    echo json_encode($response);
    exit;
}

if (empty($device_fingerprint)) {
    $response['message'] = 'Could not identify device. Please enable JavaScript.';
    echo json_encode($response);
    exit;
}

try {
    // --- Check if Email Already Exists ---
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $response['message'] = 'An account with this email already exists.';
        echo json_encode($response);
        exit;
    }

    // --- Limit Free Accounts per Device/IP (Device Fingerprint is the primary check) ---
    $stmt = $conn->prepare(
        "SELECT COUNT(DISTINCT u.id)
         FROM users u
         JOIN device_ips di ON u.id = di.user_id
         JOIN subscriptions s ON u.subscription_id = s.id
         WHERE di.device_fingerprint = ? AND s.price_monthly = 0"
    );
    $stmt->execute([$device_fingerprint]);
    $device_count = $stmt->fetchColumn();

    if ($device_count >= 3) {
        $response['message'] = 'You have reached the maximum limit of 3 free accounts per device.';
        echo json_encode($response);
        exit;
    }

    // --- Create User ---
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $free_plan_id = 1; // Default to the 'Free' plan (ID 1 from setup)

    $conn->beginTransaction();

    // Insert into users table
    $stmt = $conn->prepare("INSERT INTO users (email, password, subscription_id) VALUES (?, ?, ?)");
    $stmt->execute([$email, $hashed_password, $free_plan_id]);
    $user_id = $conn->lastInsertId();

    // Insert into device_ips table
    $stmt = $conn->prepare("INSERT INTO device_ips (user_id, device_fingerprint, ip_address) VALUES (?, ?, ?)");
    $stmt->execute([$user_id, $device_fingerprint, $ip_address]);

    // Initialize usage for the new user
    $current_month = date('n');
    $current_year = date('Y');
    $stmt = $conn->prepare("INSERT INTO user_usage (user_id, month, year, images_used, videos_used) VALUES (?, ?, ?, 0, 0)");
    $stmt->execute([$user_id, $current_month, $current_year]);

    $conn->commit();

    // --- Auto-login after registration ---
    $_SESSION['user_id'] = $user_id;
    $_SESSION['email'] = $email;
    $_SESSION['role'] = 'user';

    $response['success'] = true;
    $response['message'] = 'Registration successful! You are now logged in.';

} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    // In production, log this error instead of showing it.
    $response['message'] = 'Database error: ' . $e->getMessage();
}

echo json_encode($response);
?>
<hr>
<h3>Explanation in Arabic / الشرح بالعربية</h3>
<p>
    <b>register.php</b>: هذا الملف يعالج طلبات تسجيل المستخدمين الجدد.
</p>
<ul>
    <li><b>التحقق من المدخلات:</b> يقوم بالتحقق من صحة البريد الإلكتر الإلكتروني، والتأكد من أن كلمة المرور لا تقل عن 8 أحرف، واستلام بصمة الجهاز.</li>
    <li><b>فحص البريد الإلكتروني:</b> يتأكد من أن البريد الإلكتروني غير مسجل مسبقاً في قاعدة البيانات لمنع تكرار الحسابات.</li>
    <li><b>تحديد عدد الحسابات المجانية:</b>
        <ul>
            <li>يقوم بالاستعلام عن عدد الحسابات المرتبطة بنفس بصمة الجهاز (Device Fingerprint).</li>
            <li>إذا كان العدد 3 أو أكثر، يمنع إنشاء حساب مجاني جديد من هذا الجهاز. هذه هي الآلية الأساسية لمنع إساءة استخدام الخدمة المجانية.</li>
        </ul>
    </li>
    <li><b>إنشاء المستخدم:</b>
        <ul>
            <li>يقوم بتشفير كلمة المرور باستخدام <code>password_hash</code> لتخزينها بشكل آمن.</li>
            <li>يضيف المستخدم الجديد إلى جدول <code>users</code> مع الاشتراك المجاني كخطة افتراضية.</li>
            <li>يسجل بصمة الجهاز وعنوان IP في جدول <code>device_ips</code> ويربطها بحساب المستخدم الجديد.</li>
            <li>يقوم بتهيئة سجل الاستخدام للمستخدم الجديد في جدول <code>user_usage</code> للشهر الحالي.</li>
            <li>يستخدم <code>Transaction</code> لضمان تنفيذ جميع عمليات الإضافة إلى قاعدة البيانات معًا (commit) أو التراجع عنها جميعًا (rollback) في حال حدوث خطأ.</li>
        </ul>
    </li>
    <li><b>تسجيل الدخول التلقائي:</b> بعد نجاح عملية التسجيل، يقوم بإنشاء جلسة (Session) للمستخدم لتسجيل دخوله تلقائيًا.</li>
    <li><b>الاستجابة:</b> يرجع استجابة بصيغة JSON إلى الواجهة الأمامية (JavaScript) تحتوي على حالة العملية (نجاح/فشل) ورسالة توضيحية.</li>
</ul>