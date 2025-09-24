<?php
// api/db_connect.php

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "saas_project";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
    // Set the PDO error mode to exception
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    // In a real application, you would log this error and show a generic message
    // For development, it's okay to show the error.
    die("Connection failed: " . $e->getMessage());
}

// The $conn variable is now available to any script that includes this file.
?>
<hr>
<h3>Explanation in Arabic / الشرح بالعربية</h3>
<p>
    <b>db_connect.php</b>: هذا الملف مسؤول عن إنشاء اتصال بقاعدة البيانات.
</p>
<ul>
    <li><b>معلومات الاتصال:</b> يحتوي على المتغيرات الأساسية للاتصال بالخادم (اسم الخادم، اسم المستخدم، كلمة المرور، اسم قاعدة البيانات).</li>
    <li><b>إنشاء كائن PDO:</b> يستخدم PHP Data Objects (PDO) لإنشاء اتصال آمن بقاعدة البيانات. PDO مفضلة لأنها تدعم قواعد بيانات متعددة وتوفر حماية ضد هجمات حقن SQL (SQL injection) عند استخدامها بشكل صحيح.</li>
    <li><b>معالجة الأخطاء:</b> يتم تعيين وضع الأخطاء لعرض الاستثناءات (Exceptions)، مما يسهل اكتشاف وتصحيح أي مشاكل تحدث أثناء الاتصال. في بيئة الإنتاج، يجب تسجيل هذه الأخطاء في ملف سجل بدلاً من عرضها للمستخدم.</li>
    <li><b>إعادة الاستخدام:</b> سيتم تضمين هذا الملف في جميع ملفات API الأخرى التي تحتاج إلى التفاعل مع قاعدة البيانات، مما يمنع تكرار الكود ويسهل إدارة إعدادات الاتصال من مكان واحد.</li>
</ul>