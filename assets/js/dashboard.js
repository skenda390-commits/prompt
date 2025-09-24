document.addEventListener('DOMContentLoaded', () => {

    // --- DOM ELEMENT SELECTORS ---
    const planNameEl = document.getElementById('plan-name');
    const expiryDateEl = document.getElementById('expiry-date');
    const imagesUsedEl = document.getElementById('images-used');
    const imagesLimitEl = document.getElementById('images-limit');
    const videosUsedEl = document.getElementById('videos-used');
    const videosLimitEl = document.getElementById('videos-limit');
    const logoutBtn = document.getElementById('logout-btn');
    const themeSwitcher = document.getElementById('theme-switcher');

    // --- DATA FETCHING AND RENDERING ---

    const fetchDashboardData = async () => {
        try {
            const response = await fetch('../api/get_user_data.php');
            const result = await response.json();

            if (result.success && result.data) {
                updateDashboardUI(result.data);
            } else {
                // If not authenticated or error, redirect to login
                alert(result.message || 'You need to be logged in to view this page.');
                window.location.href = 'index.html';
            }
        } catch (error) {
            console.error('Failed to fetch dashboard data:', error);
            alert('An error occurred while loading your data.');
            window.location.href = 'index.html';
        }
    };

    const updateDashboardUI = (data) => {
        if (!data) return;

        planNameEl.textContent = data.planName || 'N/A';
        expiryDateEl.textContent = data.expiryDate || 'N/A';

        if (data.usage) {
            imagesUsedEl.textContent = data.usage.imagesUsed;
            imagesLimitEl.textContent = data.usage.imagesLimit;
            videosUsedEl.textContent = data.usage.videosUsed;
            videosLimitEl.textContent = data.usage.videosLimit;
        }
    };

    // --- EVENT LISTENERS ---

    const handleLogout = async () => {
        try {
            const response = await fetch('../api/logout.php');
            const result = await response.json();
            if (result.success) {
                alert('You have been logged out.');
                window.location.href = 'index.html';
            }
        } catch (error) {
            console.error('Logout failed:', error);
        }
    };

    if(logoutBtn) {
        logoutBtn.addEventListener('click', handleLogout);
    }

    // --- THEME ---
    const toggleTheme = () => {
        document.body.classList.toggle('light-mode');
        document.body.classList.toggle('dark-mode');
        const isDarkMode = document.body.classList.contains('dark-mode');
        themeSwitcher.textContent = isDarkMode ? '🌙' : '☀️';
        localStorage.setItem('theme', isDarkMode ? 'dark' : 'light');
    };

    if(themeSwitcher) {
        themeSwitcher.addEventListener('click', toggleTheme);
    }

    // --- INITIALIZATION ---
    const init = () => {
        // Set theme from local storage or default to dark
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'light') {
            document.body.classList.remove('dark-mode');
            document.body.classList.add('light-mode');
            themeSwitcher.textContent = '☀️';
        } else {
            document.body.classList.add('dark-mode');
            themeSwitcher.textContent = '🌙';
        }

        fetchDashboardData();
    };

    init();
});
<hr>
<h3>Explanation in Arabic / الشرح بالعربية</h3>
<p>
    <b>dashboard.js</b>: هذا الملف مخصص لجلب وعرض البيانات الديناميكية في صفحة لوحة تحكم المستخدم.
</p>
<ul>
    <li><b>الهيكل العام:</b> الكود محاط بـ <code>DOMContentLoaded</code> لضمان أن جميع عناصر الصفحة جاهزة قبل بدء التنفيذ.</li>
    <li><b>جلب البيانات (Data Fetching):</b>
        <ul>
            <li><code>fetchDashboardData</code>: هي الدالة الرئيسية التي تقوم بإرسال طلب <code>fetch</code> إلى نقطة النهاية <code>../api/get_user_data.php</code>.</li>
            <li>تتحقق من استجابة الخادم. إذا كانت ناجحة (<code>result.success</code>)، فإنها تستدعي دالة أخرى لتحديث واجهة المستخدم.</li>
            <li><b>معالجة الأخطاء:</b> إذا فشل الطلب أو إذا كان المستخدم غير مسجل دخوله (<code>result.success</code> تكون <code>false</code>)، فإنه يعرض رسالة تنبيه ويعيد توجيه المستخدم إلى الصفحة الرئيسية (<code>index.html</code>) لتسجيل الدخول.</li>
        </ul>
    </li>
    <li><b>تحديث واجهة المستخدم (UI Update):</b>
        <ul>
            <li><code>updateDashboardUI</code>: تأخذ كائن البيانات (data object) المستلم من الخادم.</li>
            <li>تقوم بتحديد عناصر HTML باستخدام معرفاتها (IDs) التي تم إعدادها مسبقاً في <code>dashboard.html</code>.</li>
            <li>تقوم بتحديث محتوى هذه العناصر (<code>textContent</code>) لعرض اسم الخطة، تاريخ الانتهاء، وأرقام الاستخدام الحالية والقصوى.</li>
        </ul>
    </li>
    <li><b>معالجة الأحداث (Event Listeners):</b>
        <ul>
            <li><b>تسجيل الخروج:</b> يتم إضافة مستمع حدث لزر تسجيل الخروج. عند النقر عليه، يتم استدعاء <code>handleLogout</code> التي ترسل طلبًا إلى <code>../api/logout.php</code> ثم تعيد توجيه المستخدم إلى الصفحة الرئيسية.</li>
            <li><b>تبديل الثيم:</b> نفس وظيفة تبديل الثيم الموجودة في <code>main.js</code> لضمان تجربة متسقة.</li>
        </ul>
    </li>
    <li><b>التهيئة (Initialization):</b>
        <ul>
            <li><code>init</code>: هي الدالة التي يتم تشغيلها عند تحميل الصفحة.</li>
            <li>تقوم أولاً بضبط الثيم (فاتح/داكن) بناءً على ما هو مخزن في <code>localStorage</code>.</li>
            <li>ثم تستدعي <code>fetchDashboardData</code> لبدء عملية جلب بيانات المستخدم وعرضها.</li>
        </ul>
    </li>
</ul>