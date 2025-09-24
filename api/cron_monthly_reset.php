<?php
// api/cron_monthly_reset.php
// This script should be executed by a CRON job at midnight on the 1st of every month.
// Example CRON job command:
// 0 0 1 * * /usr/bin/php /path/to/your/project/api/cron_monthly_reset.php

// Increase execution time for safety, as this could be a long-running script on large databases.
ini_set('max_execution_time', 300);

// We don't want this script to be accessible from the web.
// In a real environment, you would add IP checks or other security measures.
if (php_sapi_name() !== 'cli') {
    die("This script can only be run from the command line.");
}

require 'db_connect.php';

echo "Starting monthly reset process...\n";

try {
    $conn->beginTransaction();

    // --- Task 1: Reset User Usage ---
    // This task is implicitly handled by our current `get_user_data.php` and `update_usage.php`
    // which create a new usage row if one for the current month doesn't exist.
    // So, no explicit reset action is needed. New month = fresh start.
    // This is efficient as it avoids updating every single user row.
    echo "Usage data for the new month will be created automatically on first use. No reset action needed.\n";


    // --- Task 2: Downgrade Expired Subscriptions ---
    echo "Checking for expired subscriptions...\n";

    // Get the ID for the "Free" plan.
    $stmt_free_plan = $conn->query("SELECT id FROM subscriptions WHERE price_monthly = 0");
    $free_plan_id = $stmt_free_plan->fetchColumn();

    if (!$free_plan_id) {
        throw new Exception("Could not find the Free plan ID. Aborting downgrade.");
    }

    // Find all users whose subscription has expired (expiry date is in the past)
    // and who are not already on the free plan.
    $today = date('Y-m-d');

    $stmt_update = $conn->prepare(
        "UPDATE users
         SET subscription_id = ?, subscription_expiry_date = NULL
         WHERE subscription_expiry_date IS NOT NULL
           AND subscription_expiry_date < ?
           AND subscription_id != ?"
    );

    $stmt_update->execute([$free_plan_id, $today, $free_plan_id]);

    $affected_rows = $stmt_update->rowCount();
    echo "Downgraded " . $affected_rows . " user(s) to the Free plan due to subscription expiry.\n";

    $conn->commit();

    echo "Monthly reset process completed successfully.\n";

} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    // In a real CRON job, you'd log this to a file.
    echo "An error occurred: " . $e->getMessage() . "\n";
    error_log("CRON Job Failed: " . $e->getMessage(), 0);
}

?>
<hr>
<h3>Explanation in Arabic / الشرح بالعربية</h3>
<p>
    <b>cron_monthly_reset.php</b>: هذا السكربت مصمم ليتم تشغيله تلقائيًا مرة واحدة في الشهر عبر مهمة مجدولة (CRON Job) على الخادم.
</p>
<ul>
    <li><b>الأمان:</b>
        <ul>
            <li>يحتوي السكربت على تحقق <code>php_sapi_name() !== 'cli'</code>. هذا يضمن أنه لا يمكن تشغيل الملف إلا من خلال سطر الأوامر (Command Line)، وليس عبر متصفح الويب، مما يمنع أي شخص من استدعائه بشكل عشوائي.</li>
        </ul>
    </li>
    <li><b>المهام المجدولة (CRON Job):</b>
        <ul>
            <li>في بيئة الخادم الحقيقية، سيقوم مدير الخادم بإعداد مهمة CRON لتشغيل هذا الملف في منتصف ليلة اليوم الأول من كل شهر.</li>
            <li>مثال لأمر CRON: <code>0 0 1 * * /usr/bin/php /path/to/project/api/cron_monthly_reset.php</code></li>
        </ul>
    </li>
    <li><b>الوظائف الرئيسية للسكربت:</b>
        <ol>
            <li>
                <b>إعادة تعيين استهلاك الموارد:</b>
                <ul>
                    <li>في تصميمنا الحالي، لا نحتاج إلى إعادة تعيين عدادات الاستخدام بشكل صريح.</li>
                    <li>السكربتات الأخرى (مثل <code>update_usage.php</code>) مصممة لإنشاء سجل استخدام جديد تلقائيًا في جدول <code>user_usage</code> عند أول استخدام للمستخدم في شهر جديد. هذا التصميم فعال ويتجنب الحاجة إلى تحديث بيانات جميع المستخدمين كل شهر.</li>
                </ul>
            </li>
            <li>
                <b>إلغاء الاشتراكات المنتهية:</b>
                <ul>
                    <li>هذه هي الوظيفة الأساسية لهذا السكربت.</li>
                    <li>يبحث في جدول <code>users</code> عن جميع المستخدمين الذين انتهت صلاحية اشتراكاتهم (<code>subscription_expiry_date</code> أقدم من تاريخ اليوم).</li>
                    <li>يقوم بتحديث حسابات هؤلاء المستخدمين، حيث يغير <code>subscription_id</code> الخاص بهم إلى معرف الخطة المجانية، ويمسح تاريخ انتهاء الصلاحية (<code>NULL</code>).</li>
                    <li>يتم استخدام معاملة (Transaction) لضمان تنفيذ العملية بأكملها بأمان.</li>
                </ul>
            </li>
        </ol>
    </li>
    <li><b>التسجيل (Logging):</b> في بيئة حقيقية، سيتم تسجيل مخرجات هذا السكربت (نجاح أو فشل) في ملف سجل (log file) لمراقبة عمله.</li>
</ul>