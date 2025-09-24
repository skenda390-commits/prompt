document.addEventListener('DOMContentLoaded', () => {
    // --- STATE & CHART INSTANCES ---
    let adminData = {};
    let revenueChartInstance, usageChartInstance;

    // --- DOM ELEMENT SELECTORS ---
    const adminPanels = document.querySelectorAll('.admin-panel');
    const navLinks = document.querySelectorAll('.admin-sidebar .nav-link');
    const adminLogoutBtn = document.getElementById('admin-logout-btn');

    // --- AUTH & DATA FETCHING ---
    const fetchAdminData = async () => {
        try {
            const response = await fetch('../api/get_admin_data.php');
            const result = await response.json();

            if (result.success) {
                adminData = result.data;
                populateAdminDashboard();
            } else {
                alert('Access Denied. You must be an administrator to view this page.');
                window.location.href = 'index.html';
            }
        } catch (error) {
            console.error('Failed to fetch admin data:', error);
            alert('An error occurred. Redirecting to home.');
            window.location.href = 'index.html';
        }
    };

    // --- UI POPULATION ---
    const populateAdminDashboard = () => {
        if (!adminData) return;

        // Populate tables
        populateTable('users-table', adminData.users, ['id', 'email', 'plan_name', 'subscription_expiry_date', 'role']);
        populateTable('plans-table', adminData.plans, ['id', 'name', 'price_monthly', 'image_limit', 'video_limit']);
        populateTable('offers-table', adminData.offers, ['id', 'name', 'discount_percentage', 'end_date', 'is_active']);
        populateTable('revenue-table', adminData.revenue, ['paypal_transaction_id', 'email', 'plan_name', 'amount', 'payment_date']);

        // Create charts
        createRevenueChart(adminData.charts.revenue_by_month);
        createUsageChart(adminData.charts.users_per_plan);
    };

    const populateTable = (tableId, data, columns) => {
        const tableBody = document.querySelector(`#${tableId} tbody`);
        if (!tableBody) return;
        tableBody.innerHTML = ''; // Clear existing data

        data.forEach(item => {
            const row = document.createElement('tr');
            columns.forEach(col => {
                const cell = document.createElement('td');
                cell.textContent = item[col] !== null ? item[col] : 'N/A';
                row.appendChild(cell);
            });
            // Add actions cell placeholder
            const actionsCell = document.createElement('td');
            actionsCell.innerHTML = `<button>Edit</button> <button>Delete</button>`;
            row.appendChild(actionsCell);
            tableBody.appendChild(row);
        });
    };

    // --- CHART CREATION ---
    const createRevenueChart = (chartData) => {
        const ctx = document.getElementById('revenue-chart')?.getContext('2d');
        if (!ctx) return;

        const labels = chartData.map(d => d.month);
        const data = chartData.map(d => d.total);

        if (revenueChartInstance) revenueChartInstance.destroy();
        revenueChartInstance = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Monthly Revenue ($)',
                    data: data,
                    borderColor: '#bb86fc',
                    backgroundColor: 'rgba(187, 134, 252, 0.2)',
                    fill: true,
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    };

    const createUsageChart = (chartData) => {
        const ctx = document.getElementById('usage-chart')?.getContext('2d');
        if (!ctx) return;

        const labels = chartData.map(d => d.name);
        const data = chartData.map(d => d.count);

        if (usageChartInstance) usageChartInstance.destroy();
        usageChartInstance = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Users per Plan',
                    data: data,
                    backgroundColor: ['#bb86fc', '#3700b3', '#03dac6', '#cf6679'],
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                }
            }
        });
    };

    // --- NAVIGATION & EVENT LISTENERS ---
    const handleNavClick = (e) => {
        e.preventDefault();
        const targetPanelId = e.currentTarget.getAttribute('data-panel');

        // Manage active states for links
        navLinks.forEach(link => link.classList.remove('active'));
        e.currentTarget.classList.add('active');

        // Manage active states for panels
        adminPanels.forEach(panel => {
            panel.classList.remove('active');
            if (panel.id === `${targetPanelId}-panel`) {
                panel.classList.add('active');
            }
        });
    };

    navLinks.forEach(link => {
        if (link.getAttribute('data-panel')) { // Exclude logout button
            link.addEventListener('click', handleNavClick);
        }
    });

    const handleAdminLogout = async () => {
        try {
            await fetch('../api/logout.php');
            alert('You have been logged out.');
            window.location.href = 'index.html';
        } catch (error) {
            console.error('Logout failed:', error);
        }
    };

    if(adminLogoutBtn) {
        adminLogoutBtn.addEventListener('click', handleAdminLogout);
    }


    // --- INITIALIZATION ---
    fetchAdminData();
});
<hr>
<h3>Explanation in Arabic / الشرح بالعربية</h3>
<p>
    <b>admin.js</b>: هذا الملف هو العقل المدبر لواجهة تحكم المدير، حيث يقوم بكل العمليات المنطقية والديناميكية.
</p>
<ul>
    <li><b>المصادقة وجلب البيانات:</b>
        <ul>
            <li><code>fetchAdminData</code>: عند تحميل الصفحة، تقوم هذه الدالة بإرسال طلب إلى <code>api/get_admin_data.php</code>.</li>
            <li><b>التحقق من الصلاحيات:</b> إذا كانت الاستجابة غير ناجحة (مما يعني أن المستخدم ليس مديراً)، يتم عرض رسالة تحذير وإعادة توجيهه إلى الصفحة الرئيسية.</li>
            <li>إذا نجح الطلب، يتم تخزين جميع بيانات المدير المستلمة في متغير <code>adminData</code> ثم يتم استدعاء دالة <code>populateAdminDashboard</code>.</li>
        </ul>
    </li>
    <li><b>ملء واجهة المستخدم بالبيانات:</b>
        <ul>
            <li><code>populateAdminDashboard</code>: الدالة المركزية التي تستدعي دوال أخرى لملء كل جزء من لوحة التحكم.</li>
            <li><code>populateTable</code>: دالة قابلة لإعادة الاستخدام، تأخذ معرف الجدول (tableId)، البيانات (data)، وأسماء الأعمدة (columns) وتقوم بإنشاء صفوف الجدول ديناميكيًا. هذا يمنع تكرار الكود لملء جداول المستخدمين والخطط وغيرها.</li>
        </ul>
    </li>
    <li><b>إنشاء الرسوم البيانية:</b>
        <ul>
            <li><code>createRevenueChart</code> و <code>createUsageChart</code>: تستخدمان مكتبة <code>Chart.js</code>.</li>
            <li>تأخذ كل دالة البيانات المجهزة مسبقًا من الخادم (<code>adminData.charts</code>).</li>
            <li>تقوم بتكوين وإنشاء الرسوم البيانية (مخطط خطي للإيرادات ومخطط دائري لاستخدام الخطط).</li>
            <li><code>if (instance) instance.destroy();</code>: هذا السطر مهم لتدمير الرسم البياني القديم قبل رسم واحد جديد، لمنع المشاكل عند تحديث البيانات.</li>
        </ul>
    </li>
    <li><b>التنقل (Navigation):</b>
        <ul>
            <li><code>handleNavClick</code>: يتم ربط مستمع حدث (event listener) بكل رابط في الشريط الجانبي.</li>
            <li>عند النقر، تقوم هذه الدالة بإخفاء جميع لوحات الإدارة وإظهار اللوحة المستهدفة فقط، مع تحديث الحالة "النشطة" (active class) للرابط.</li>
        </ul>
    </li>
    <li><b>تسجيل الخروج:</b>
        <ul>
            <li><code>handleAdminLogout</code>: تعالج النقر على زر تسجيل الخروج، حيث تستدعي <code>api/logout.php</code> وتعيد توجيه المدير إلى الصفحة الرئيسية.</li>
        </ul>
    </li>
    <li><b>التهيئة:</b> عند تحميل الصفحة، يتم استدعاء <code>fetchAdminData</code> لبدء العملية بأكملها.</li>
</ul>