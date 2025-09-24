<?php
// api/logout.php
session_start();

// Unset all of the session variables.
$_SESSION = array();

// If it's desired to kill the session, also delete the session cookie.
// Note: This will destroy the session, and not just the session data!
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finally, destroy the session.
session_destroy();

// Redirect to the homepage or send a success response
// For an API, sending a JSON response is appropriate.
header('Content-Type: application/json');
echo json_encode(['success' => true, 'message' => 'You have been logged out successfully.']);
exit;
?>
<hr>
<h3>Explanation in Arabic / الشرح بالعربية</h3>
<p>
    <b>logout.php</b>: هذا الملف مسؤول عن تسجيل خروج المستخدم بشكل آمن.
</p>
<ul>
    <li><b>بدء الجلسة:</b> يبدأ الجلسة <code>session_start()</code> للوصول إلى بيانات الجلسة الحالية.</li>
    <li><b>إلغاء متغيرات الجلسة:</b> يقوم بإفراغ مصفوفة <code>$_SESSION</code>، مما يزيل جميع البيانات التي تم تخزينها فيها (مثل user_id, email).</li>
    <li><b>حذف ملف تعريف الارتباط (Cookie) الخاص بالجلسة:</b>
        <ul>
            <li>هذه خطوة إضافية لضمان إنهاء الجلسة بالكامل.</li>
            <li>يقوم بتعيين تاريخ انتهاء صلاحية ملف تعريف الارتباط الخاص بالجلسة إلى الماضي، مما يجعل المتصفح يحذفه فوراً.</li>
        </ul>
    </li>
    <li><b>تدمير الجلسة:</b>
        <ul>
            <li><code>session_destroy()</code>: هذه هي الوظيفة الأساسية التي تقوم بتدمير جميع البيانات المرتبطة بالجلسة الحالية على الخادم.</li>
        </ul>
    </li>
    <li><b>الاستجابة:</b> يرسل استجابة JSON لتأكيد نجاح عملية تسجيل الخروج. يمكن للواجهة الأمامية استخدام هذه الاستجابة لإعادة توجيه المستخدم إلى الصفحة الرئيسية أو تحديث واجهة المستخدم.</li>
</ul>