<?php
// api/update_usage.php
session_start();
header('Content-Type: application/json');

require 'db_connect.php';

$response = ['success' => false, 'message' => 'Authentication required.'];

// 1. Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode($response);
    exit;
}

$user_id = $_SESSION['user_id'];
$export_type = $_POST['type'] ?? ''; // 'image' or 'video'

if (!in_array($export_type, ['image', 'video'])) {
    $response['message'] = 'Invalid export type specified.';
    echo json_encode($response);
    exit;
}

try {
    $conn->beginTransaction();

    // 2. Get user's current plan and usage limits
    $stmt = $conn->prepare(
        "SELECT s.image_limit, s.video_limit
         FROM users u
         JOIN subscriptions s ON u.subscription_id = s.id
         WHERE u.id = ?"
    );
    $stmt->execute([$user_id]);
    $limits = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$limits) {
        throw new Exception('Could not retrieve user subscription details.');
    }

    // 3. Get user's current monthly usage
    $current_month = date('n');
    $current_year = date('Y');

    $stmt = $conn->prepare(
        "SELECT images_used, videos_used
         FROM user_usage
         WHERE user_id = ? AND month = ? AND year = ?"
    );
    $stmt->execute([$user_id, $current_month, $current_year]);
    $usage = $stmt->fetch(PDO::FETCH_ASSOC);

    // If no record for this month, create one
    if (!$usage) {
        $stmt = $conn->prepare("INSERT INTO user_usage (user_id, month, year, images_used, videos_used) VALUES (?, ?, ?, 0, 0)");
        $stmt->execute([$user_id, $current_month, $current_year]);
        $usage = ['images_used' => 0, 'videos_used' => 0];
    }

    // 4. Check if the user has exceeded their limit
    $field_to_update = $export_type === 'image' ? 'images_used' : 'videos_used';
    $limit_field = $export_type === 'image' ? 'image_limit' : 'video_limit';

    if ($usage[$field_to_update] >= $limits[$limit_field]) {
        $response['message'] = 'You have reached your monthly limit for ' . $export_type . ' exports.';
        $conn->rollBack(); // No changes needed
        echo json_encode($response);
        exit;
    }

    // 5. Increment the usage counter
    $sql = "UPDATE user_usage
            SET {$field_to_update} = {$field_to_update} + 1
            WHERE user_id = ? AND month = ? AND year = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$user_id, $current_month, $current_year]);

    $conn->commit();

    $response['success'] = true;
    $response['message'] = ucfirst($export_type) . ' export recorded successfully.';
    $response['new_usage'] = $usage[$field_to_update] + 1;
    $response['limit'] = (int)$limits[$limit_field];

} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    $response['message'] = 'Error: ' . $e->getMessage();
    // Log the error in a real application
}

echo json_encode($response);
?>
<hr>
<h3>Explanation in Arabic / الشرح بالعربية</h3>
<p>
    <b>update_usage.php</b>: هذا الملف هو المسؤول عن تتبع استهلاك المستخدم للموارد (الصور والفيديوهات). يتم استدعاؤه بعد كل عملية تصدير ناجحة.
</p>
<ul>
    <li><b>التحقق من المصادقة:</b> أولاً، يتأكد من أن المستخدم قد سجل دخوله عن طريق التحقق من وجود <code>$_SESSION['user_id']</code>.</li>
    <li><b>التحقق من المدخلات:</b> يتأكد من أن الطلب يحتوي على نوع التصدير (<code>image</code> أو <code>video</code>).</li>
    <li><b>بدء معاملة (Transaction):</b> يتم استخدام معاملة لضمان تنفيذ جميع استعلامات قاعدة البيانات معًا كوحدة واحدة.</li>
    <li><b>جلب حدود الخطة:</b> يقوم بالاستعلام عن حدود الصور والفيديوهات المسموح بها للمستخدم بناءً على خطة اشتراكه الحالية.</li>
    <li><b>جلب الاستخدام الحالي:</b>
        <ul>
            <li>يستعلم عن عدد الصور والفيديوهات التي استخدمها المستخدم بالفعل في الشهر والسنة الحالية من جدول <code>user_usage</code>.</li>
            <li>إذا لم يكن هناك سجل لهذا الشهر (على سبيل المثال، أول استخدام في شهر جديد)، فإنه يقوم بإنشاء سجل جديد بقيم صفرية.</li>
        </ul>
    </li>
    <li><b>التحقق من الحد الأقصى:</b> يقارن الاستخدام الحالي بالحد المسموح به في خطة المستخدم. إذا وصل المستخدم إلى الحد الأقصى، فإنه يرجع رسالة خطأ ويوقف العملية.</li>
    <li><b>تحديث عداد الاستخدام:</b>
        <ul>
            <li>إذا لم يتجاوز المستخدم الحد المسموح به، فإنه يقوم بتحديث جدول <code>user_usage</code> عن طريق زيادة العداد المناسب (<code>images_used</code> أو <code>videos_used</code>) بمقدار واحد.</li>
        </ul>
    </li>
    <li><b>إتمام المعاملة (Commit):</b> إذا تمت جميع الخطوات بنجاح، فإنه يقوم بتطبيق التغييرات على قاعدة البيانات.</li>
    <li><b>الاستجابة:</b> يرجع استجابة JSON تؤكد نجاح العملية وتعيد الاستخدام الجديد والحد الأقصى، والتي يمكن استخدامها لتحديث واجهة المستخدم.</li>
</ul>