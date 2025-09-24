<?php
// api/get_admin_data.php
session_start();
header('Content-Type: application/json');

require 'db_connect.php';

$response = [
    'success' => false,
    'message' => 'Unauthorized access.',
    'data' => null
];

// 1. Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode($response);
    exit;
}

try {
    $data = [];

    // 2. Fetch Dashboard Stats
    $stmt_users = $conn->query("SELECT COUNT(*) FROM users");
    $data['stats']['total_users'] = $stmt_users->fetchColumn();

    $stmt_revenue = $conn->query("SELECT SUM(amount) FROM revenue WHERE MONTH(payment_date) = MONTH(CURRENT_DATE())");
    $data['stats']['monthly_revenue'] = $stmt_revenue->fetchColumn() ?: 0;

    $stmt_total_revenue = $conn->query("SELECT SUM(amount) FROM revenue");
    $data['stats']['total_revenue'] = $stmt_total_revenue->fetchColumn() ?: 0;


    // 3. Fetch All Users
    $stmt = $conn->query(
       "SELECT u.id, u.email, s.name as plan_name, u.subscription_expiry_date, u.role
        FROM users u
        JOIN subscriptions s ON u.subscription_id = s.id
        ORDER BY u.id DESC"
    );
    $data['users'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. Fetch All Subscription Plans
    $stmt = $conn->query("SELECT * FROM subscriptions ORDER BY id ASC");
    $data['plans'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 5. Fetch All Offers
    $stmt = $conn->query("SELECT * FROM offers ORDER BY id DESC");
    $data['offers'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 6. Fetch All Revenue Transactions
    $stmt = $conn->query(
       "SELECT r.paypal_transaction_id, u.email, s.name as plan_name, r.amount, r.payment_date
        FROM revenue r
        JOIN users u ON r.user_id = u.id
        JOIN subscriptions s ON r.subscription_id = s.id
        ORDER BY r.payment_date DESC"
    );
    $data['revenue'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 7. Fetch data for charts (e.g., revenue per month)
    $stmt = $conn->query(
        "SELECT DATE_FORMAT(payment_date, '%Y-%m') AS month, SUM(amount) AS total
         FROM revenue
         GROUP BY month
         ORDER BY month ASC
         LIMIT 12"
    );
    $data['charts']['revenue_by_month'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $conn->query(
        "SELECT s.name, COUNT(u.id) as count
         FROM users u
         JOIN subscriptions s ON u.subscription_id = s.id
         GROUP BY s.name"
    );
    $data['charts']['users_per_plan'] = $stmt->fetchAll(PDO::FETCH_ASSOC);


    $response['success'] = true;
    $response['message'] = 'Admin data retrieved successfully.';
    $response['data'] = $data;

} catch (Exception $e) {
    $response['message'] = 'Database Error: ' . $e->getMessage();
    // Log error in production
}

echo json_encode($response);
?>
<hr>
<h3>Explanation in Arabic / الشرح بالعربية</h3>
<p>
    <b>get_admin_data.php</b>: هذا الملف هو نقطة النهاية (API Endpoint) الرئيسية التي تزود لوحة تحكم المدير بجميع البيانات اللازمة من قاعدة البيانات.
</p>
<ul>
    <li><b>التحقق من الصلاحيات:</b>
        <ul>
            <li>أول وأهم خطوة هي التحقق من أن المستخدم الذي يطلب هذه البيانات مسجل دخوله وأنه يمتلك صلاحيات "admin".</li>
            <li>إذا لم يتم استيفاء هذه الشروط، يتم إرجاع رسالة "Unauthorized access" ويتم إيقاف التنفيذ فوراً.</li>
        </ul>
    </li>
    <li><b>جلب البيانات الشاملة:</b>
        <ul>
            <li>يقوم بسلسلة من استعلامات SQL لجلب كل البيانات المطلوبة في طلب واحد.</li>
            <li><b>إحصائيات لوحة المعلومات:</b> يجلب بيانات سريعة مثل إجمالي عدد المستخدمين، إجمالي الإيرادات، وإيرادات الشهر الحالي.</li>
            <li><b>قائمة المستخدمين:</b> يجلب قائمة بجميع المستخدمين مع تفاصيل خططهم.</li>
            <li><b>قائمة الخطط:</b> يجلب جميع خطط الاشتراك المتاحة من جدول <code>subscriptions</code>.</li>
            <li><b>قائمة العروض:</b> يجلب جميع العروض من جدول <code>offers</code>.</li>
            <li><b>سجلات الإيرادات:</b> يجلب جميع معاملات الدفع من جدول <code>revenue</code> مع ربطها ببيانات المستخدم والخطة.</li>
            <li><b>بيانات الرسوم البيانية:</b> يقوم بتجميع البيانات خصيصاً لعرضها في الرسوم البيانية، مثل:
                <ul>
                    <li>مجموع الإيرادات لكل شهر.</li>
                    <li>عدد المستخدمين في كل خطة اشتراك.</li>
                </ul>
            </li>
        </ul>
    </li>
    <li><b>تجميع الاستجابة:</b>
        <ul>
            <li>يتم تجميع كل البيانات التي تم جلبها في مصفوفة واحدة كبيرة <code>$data</code>.</li>
            <li>يتم تعيين حالة النجاح إلى <code>true</code>.</li>
            <li>يتم تحويل المصفوفة بأكملها إلى تنسيق JSON وإرسالها كاستجابة. هذا يقلل من عدد الطلبات التي تحتاج الواجهة الأمامية لإجرائها، مما يحسن الأداء.</li>
        </ul>
    </li>
</ul>