<?php
// --- Database Configuration ---
$servername = "localhost"; // Replace with your server name if different
$username = "root";      // Replace with your database username
$password = "";          // Replace with your database password
$dbname = "saas_project";  // The name of the database to create

// --- Establish Connection and Create Database ---
try {
    $conn = new PDO("mysql:host=$servername", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->exec("USE `$dbname`");
    echo "Database '$dbname' created or already exists successfully.<br>";

    // --- Table Creation ---

    // 1. Subscriptions Table
    $sql = "CREATE TABLE IF NOT EXISTS `subscriptions` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(50) NOT NULL,
        `price_monthly` DECIMAL(10, 2) NOT NULL,
        `price_yearly` DECIMAL(10, 2) NOT NULL,
        `image_limit` INT NOT NULL,
        `video_limit` INT NOT NULL,
        `resolution` VARCHAR(20) NOT NULL,
        `device_limit` INT NOT NULL,
        `paypal_plan_id_monthly` VARCHAR(255) NULL,
        `paypal_plan_id_yearly` VARCHAR(255) NULL,
        `has_ads` BOOLEAN NOT NULL DEFAULT TRUE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $conn->exec($sql);
    echo "Table 'subscriptions' created successfully.<br>";

    // 2. Users Table
    $sql = "CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `email` VARCHAR(255) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `subscription_id` INT,
        `subscription_expiry_date` DATE NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
        FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions`(`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $conn->exec($sql);
    echo "Table 'users' created successfully.<br>";

    // 3. Device IPs Table
    $sql = "CREATE TABLE IF NOT EXISTS `device_ips` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `device_fingerprint` VARCHAR(255) NOT NULL,
        `ip_address` VARCHAR(45) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `user_id_index` (`user_id`),
        INDEX `device_fingerprint_index` (`device_fingerprint`),
        INDEX `ip_address_index` (`ip_address`),
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $conn->exec($sql);
    echo "Table 'device_ips' created successfully.<br>";

    // 4. User Usage Table
    $sql = "CREATE TABLE IF NOT EXISTS `user_usage` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `month` INT NOT NULL,
        `year` INT NOT NULL,
        `images_used` INT DEFAULT 0,
        `videos_used` INT DEFAULT 0,
        UNIQUE KEY `user_month_year` (`user_id`, `month`, `year`),
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $conn->exec($sql);
    echo "Table 'user_usage' created successfully.<br>";

    // 5. Password Resets Table
    $sql = "CREATE TABLE IF NOT EXISTS `password_resets` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `email` VARCHAR(255) NOT NULL,
        `token` VARCHAR(255) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $conn->exec($sql);
    echo "Table 'password_resets' created successfully.<br>";

    // 6. Offers Table
    $sql = "CREATE TABLE IF NOT EXISTS `offers` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(100) NOT NULL,
        `discount_percentage` DECIMAL(5, 2) NOT NULL,
        `start_date` DATE NOT NULL,
        `end_date` DATE NOT NULL,
        `is_active` BOOLEAN NOT NULL DEFAULT TRUE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $conn->exec($sql);
    echo "Table 'offers' created successfully.<br>";

    // 7. Revenue Table
    $sql = "CREATE TABLE IF NOT EXISTS `revenue` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `subscription_id` INT NOT NULL,
        `amount` DECIMAL(10, 2) NOT NULL,
        `paypal_transaction_id` VARCHAR(255) NOT NULL,
        `payment_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`),
        FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions`(`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $conn->exec($sql);
    echo "Table 'revenue' created successfully.<br>";

    // --- Data Seeding ---

    // 1. Seed Subscriptions Table
    $stmt = $conn->prepare("SELECT COUNT(*) FROM `subscriptions`");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $subscriptions = [
            // Plan Name, Monthly Price, Yearly Price, Image Limit, Video Limit, Resolution, Device Limit, PayPal Monthly ID, PayPal Yearly ID, Has Ads
            ['Free', 0, 0, 20, 5, '2K', 1, null, null, 1],
            ['Monthly Basic', 5, 50, 1000, 250, '4K', 3, 'P-6ML527490D2009848NAFY5WA', 'P-6V5326030C814122HNAFZAFI', 0],
            ['Premium Annual', 10, 100, 5000, 1000, '8K', 10, null, 'P-5VS57764X8846254FNCLRMMA', 0]
        ];

        $insert_stmt = $conn->prepare(
            "INSERT INTO `subscriptions` (name, price_monthly, price_yearly, image_limit, video_limit, resolution, device_limit, paypal_plan_id_monthly, paypal_plan_id_yearly, has_ads) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        foreach ($subscriptions as $sub) {
            $insert_stmt->execute($sub);
        }
        echo "Table 'subscriptions' seeded successfully.<br>";
    } else {
        echo "Table 'subscriptions' already contains data.<br>";
    }

    // 2. Seed Admin User
    $stmt = $conn->prepare("SELECT COUNT(*) FROM `users` WHERE `email` = 'ads@4dads.pro'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $admin_email = 'ads@4dads.pro';
        $admin_password = password_hash('Admin@1979#', PASSWORD_DEFAULT);
        $free_plan_id = 1; // Assuming 'Free' plan is ID 1

        $insert_stmt = $conn->prepare(
            "INSERT INTO `users` (email, password, subscription_id, role) VALUES (?, ?, ?, 'admin')"
        );
        $insert_stmt->execute([$admin_email, $admin_password, $free_plan_id]);
        echo "Admin user created successfully.<br>";
    } else {
        echo "Admin user already exists.<br>";
    }

    echo "<h2>Database setup completed successfully!</h2>";

} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}

$conn = null;
?>
<hr>
<h3>Explanation in Arabic / الشرح بالعربية</h3>
<p>
    <b>setup.php</b>: هذا الملف يقوم بإنشاء قاعدة البيانات والجداول اللازمة للمشروع بشكل تلقائي.
</p>
<ul>
    <li><b>الاتصال بقاعدة البيانات:</b> يقوم أولاً بالاتصال بخادم MySQL ومحاولة إنشاء قاعدة البيانات المسماة <code>saas_project</code> إذا لم تكن موجودة.</li>
    <li><b>إنشاء الجداول:</b>
        <ul>
            <li><code>subscriptions</code>: لتخزين تفاصيل خطط الاشتراك (المجانية والمدفوعة).</li>
            <li><code>users</code>: لتخزين معلومات المستخدمين (البريد الإلكتروني، كلمة المرور المشفرة، نوع الاشتراك).</li>
            <li><code>device_ips</code>: لتسجيل بصمة الأجهزة وعناوين IP للحد من عدد الحسابات المجانية لكل مستخدم.</li>
            <li><code>user_usage</code>: لتتبع استهلاك المستخدمين من الصور والفيديوهات شهريًا.</li>
            <li><code>password_resets</code>: لتخزين التوكن الخاص بعملية إعادة تعيين كلمة المرور.</li>
            <li><code>offers</code>: لإدارة العروض والخصومات.</li>
            <li><code>revenue</code>: لتسجيل جميع المدفوعات والإيرادات من PayPal.</li>
        </ul>
    </li>
    <li><b>إدخال البيانات الأولية (Seeding):</b>
        <ul>
            <li>يقوم بإضافة خطط الاشتراك الافتراضية (المجانية، الشهرية، السنوية) في جدول <code>subscriptions</code>.</li>
            <li>يقوم بإنشاء حساب المدير (Admin) ببيانات الدخول الافتراضية وتشفير كلمة المرور باستخدام <code>password_hash</code>.</li>
        </ul>
    </li>
    <li><b>التحقق من البيانات:</b> قبل إضافة البيانات الأولية، يتحقق إذا كانت الجداول تحتوي على بيانات بالفعل لتجنب تكرار الإدخال عند تشغيل الملف مرة أخرى.</li>
</ul>
<p>
    <b>ملاحظة هامة:</b> يجب تعديل متغيرات الاتصال بقاعدة البيانات (<code>$servername`, `$username`, `$password</code>) في بداية الملف لتطابق إعدادات الخادم المحلي لديك. بعد رفع المشروع على الخادم، يجب حذف هذا الملف أو تقييد الوصول إليه لأسباب أمنية.
</p>