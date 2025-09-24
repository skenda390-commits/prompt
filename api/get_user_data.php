<?php
// api/get_user_data.php
session_start();
header('Content-Type: application/json');

require 'db_connect.php';

$response = [
    'success' => false,
    'data' => null,
    'message' => 'Authentication required.'
];

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode($response);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // 1. Get user details and subscription details
    $stmt = $conn->prepare(
        "SELECT
            u.email,
            u.subscription_expiry_date,
            s.name AS plan_name,
            s.image_limit,
            s.video_limit,
            s.has_ads
         FROM users u
         JOIN subscriptions s ON u.subscription_id = s.id
         WHERE u.id = ?"
    );
    $stmt->execute([$user_id]);
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user_data) {
        throw new Exception("User data not found.");
    }

    // 2. Get current usage for the month
    $current_month = date('n');
    $current_year = date('Y');

    $stmt = $conn->prepare(
        "SELECT images_used, videos_used
         FROM user_usage
         WHERE user_id = ? AND month = ? AND year = ?"
    );
    $stmt->execute([$user_id, $current_month, $current_year]);
    $usage_data = $stmt->fetch(PDO::FETCH_ASSOC);

    // If no usage record exists for the current month, create it.
    if (!$usage_data) {
        $stmt_insert = $conn->prepare("INSERT INTO user_usage (user_id, month, year, images_used, videos_used) VALUES (?, ?, ?, 0, 0)");
        $stmt_insert->execute([$user_id, $current_month, $current_year]);
        $usage_data = ['images_used' => 0, 'videos_used' => 0];
    }

    // 3. Combine all data into a single response object
    $response['success'] = true;
    $response['message'] = 'Data retrieved successfully.';
    $response['data'] = [
        'email' => $user_data['email'],
        'planName' => $user_data['plan_name'],
        'expiryDate' => $user_data['subscription_expiry_date'] ? date("F j, Y", strtotime($user_data['subscription_expiry_date'])) : 'N/A',
        'hasAds' => (bool)$user_data['has_ads'],
        'usage' => [
            'imagesUsed' => (int)$usage_data['images_used'],
            'imagesLimit' => (int)$user_data['image_limit'],
            'videosUsed' => (int)$usage_data['videos_used'],
            'videosLimit' => (int)$user_data['video_limit'],
        ]
    ];

} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
    // Log the error in a production environment
}

echo json_encode($response);
?>
<hr>
<h3>Explanation in Arabic / الشرح بالعربية</h3>
<p>
    <b>get_user_data.php</b>: هذا الملف هو نقطة النهاية (API Endpoint) التي تزود لوحة تحكم المستخدم بالبيانات اللازمة.
</p>
<ul>
    <li><b>التحقق من المصادقة:</b> يتأكد من أن الطلب قادم من مستخدم مسجل دخوله عن طريق فحص جلسة PHP <code>$_SESSION</code>.</li>
    <li><b>جلب بيانات المستخدم والاشتراك:</b>
        <ul>
            <li>يقوم بعمل استعلام واحد مع <code>JOIN</code> لجلب معلومات المستخدم (مثل البريد الإلكتروني وتاريخ انتهاء الاشتراك) وتفاصيل خطته الحالية (مثل اسم الخطة وحدود الاستخدام) من جدولي <code>users</code> و <code>subscriptions</code>.</li>
            <li>هذا أكثر كفاءة من عمل استعلامين منفصلين.</li>
        </ul>
    </li>
    <li><b>جلب بيانات الاستخدام الشهري:</b>
        <ul>
            <li>يقوم باستعلام ثانٍ لجلب سجل الاستخدام الحالي للمستخدم (عدد الصور والفيديوهات المستخدمة) للشهر والسنة الحالية من جدول <code>user_usage</code>.</li>
            <li><b>معالجة حالة عدم وجود سجل:</b> إذا لم يجد سجل استخدام للشهر الحالي (مثلاً، في بداية الشهر الجديد)، يقوم بإنشاء سجل جديد بقيم صفرية لضمان أن الواجهة الأمامية تتلقى دائمًا بيانات صالحة.</li>
        </ul>
    </li>
    <li><b>تجميع وإرجاع البيانات:</b>
        <ul>
            <li>يجمع كل البيانات التي تم جلبها في كائن (object) واحد منظم.</li>
            <li>يستخدم أسماء واضحة ومتناسقة للمفاتيح (camelCase) مثل <code>planName</code>, <code>imagesUsed</code> لتسهيل التعامل معها في JavaScript.</li>
            <li>يقوم بتحويل البيانات إلى صيغة JSON وإرجاعها كاستجابة للطلب.</li>
        </ul>
    </li>
</ul>