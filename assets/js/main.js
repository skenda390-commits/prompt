document.addEventListener('DOMContentLoaded', () => {
    // --- STATE MANAGEMENT ---
    let translations = {};
    let currentLang = 'en';
    let deviceFingerprint = '';
    let three, scene, camera, renderer, controls, model;

    // --- DOM ELEMENT SELECTORS ---
    const userPopup = document.getElementById('user-popup');
    const userBtn = document.getElementById('user-btn');
    const closePopupBtn = document.getElementById('close-popup-btn');
    const themeSwitcher = document.getElementById('theme-switcher');
    const langEnBtn = document.getElementById('lang-en');
    const langArBtn = document.getElementById('lang-ar');
    const sceneContainer = document.getElementById('scene-container');

    // --- INITIALIZATION ---

    // Initialize FingerprintJS to get a unique device identifier
    const initFingerprint = async () => {
        const fp = await FingerprintJS.load();
        const result = await fp.get();
        deviceFingerprint = result.visitorId;
    };

    // Load translations from the JSON file
    const loadTranslations = async () => {
        try {
            const response = await fetch('translation.json');
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            translations = await response.json();
            setLanguage(currentLang);
        } catch (error) {
            console.error("Could not load translations:", error);
        }
    };

    // --- LANGUAGE AND THEME ---

    const setLanguage = (lang) => {
        currentLang = lang;
        document.documentElement.lang = lang;
        document.body.dir = lang === 'ar' ? 'rtl' : 'ltr';

        document.querySelectorAll('[data-lang]').forEach(element => {
            const key = element.getAttribute('data-lang');
            if (translations[lang] && translations[lang][key]) {
                element.textContent = translations[lang][key];
            }
        });

        // Update active language button
        langEnBtn.classList.toggle('active', lang === 'en');
        langArBtn.classList.toggle('active', lang === 'ar');
    };

    const toggleTheme = () => {
        document.body.classList.toggle('light-mode');
        document.body.classList.toggle('dark-mode');
        const isDarkMode = document.body.classList.contains('dark-mode');
        themeSwitcher.textContent = isDarkMode ? '🌙' : '☀️';
        localStorage.setItem('theme', isDarkMode ? 'dark' : 'light');
    };

    // --- UI EVENT LISTENERS ---

    userBtn.addEventListener('click', () => {
        userPopup.style.display = userPopup.style.display === 'block' ? 'none' : 'block';
    });

    closePopupBtn.addEventListener('click', () => {
        userPopup.style.display = 'none';
    });

    window.addEventListener('click', (event) => {
        if (event.target === userPopup) {
            userPopup.style.display = 'none';
        }
    });

    themeSwitcher.addEventListener('click', toggleTheme);
    langEnBtn.addEventListener('click', () => setLanguage('en'));
    langArBtn.addEventListener('click', () => setLanguage('ar'));

    // --- TABS ---
    window.openTab = (event, tabName) => {
        // Hide all tab contents
        document.querySelectorAll('.tab-content').forEach(tab => tab.style.display = 'none');
        // Deactivate all tab links
        document.querySelectorAll('.tab-link').forEach(link => link.classList.remove('active'));

        // Show the selected tab content and activate the link
        document.getElementById(tabName).style.display = 'block';
        event.currentTarget.classList.add('active');
    };

    // --- AUTHENTICATION FORMS ---
    const handleFormSubmit = async (formId, url) => {
        const form = document.getElementById(formId);
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(form);
            formData.append('device_fingerprint', deviceFingerprint);

            try {
                const response = await fetch(`../api/${url}`, {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                // Simple notification for now
                alert(result.message);

                if (result.success) {
                    // Reload or redirect on successful login/registration
                    window.location.reload();
                }
            } catch (error) {
                console.error('Form submission error:', error);
                alert('An error occurred. Please try again.');
            }
        });
    };

    handleFormSubmit('login-form', 'login.php');
    handleFormSubmit('register-form', 'register.php');
    // Forgot password will need a different handler

    // --- THREE.JS SCENE SETUP ---
    const initThreeScene = () => {
        if (!sceneContainer) return;

        // 1. Scene
        scene = new THREE.Scene();
        scene.background = new THREE.Color(0x1e1e1e); // Matches dark mode bg

        // 2. Camera
        camera = new THREE.PerspectiveCamera(75, sceneContainer.clientWidth / sceneContainer.clientHeight, 0.1, 1000);
        camera.position.z = 5;

        // 3. Renderer
        renderer = new THREE.WebGLRenderer({ antialias: true, preserveDrawingBuffer: true });
        renderer.setSize(sceneContainer.clientWidth, sceneContainer.clientHeight);
        sceneContainer.appendChild(renderer.domElement);

        // 4. Lights
        const ambientLight = new THREE.AmbientLight(0xffffff, 0.8);
        scene.add(ambientLight);
        const directionalLight = new THREE.DirectionalLight(0xffffff, 1);
        directionalLight.position.set(5, 10, 7.5);
        scene.add(directionalLight);

        // 5. Controls
        controls = new THREE.OrbitControls(camera, renderer.domElement);
        controls.enableDamping = true;

        // 6. Load Model
        const loader = new THREE.GLTFLoader();
        // Using a placeholder model URL. Replace with your actual model path.
        loader.load('https://threejs.org/examples/models/gltf/DamagedHelmet/glTF/DamagedHelmet.gltf', (gltf) => {
            model = gltf.scene;
            scene.add(model);
        }, undefined, (error) => {
            console.error('An error happened while loading the model:', error);
        });

        // 7. Animation Loop
        const animate = () => {
            requestAnimationFrame(animate);
            controls.update();
            renderer.render(scene, camera);
        };
        animate();

        // 8. Handle Resize
        window.addEventListener('resize', () => {
            camera.aspect = sceneContainer.clientWidth / sceneContainer.clientHeight;
            camera.updateProjectionMatrix();
            renderer.setSize(sceneContainer.clientWidth, sceneContainer.clientHeight);
        });
    };


    // --- EXPORT LOGIC (PLACEHOLDER) ---
    const exportMenu = document.getElementById('mediaMenu');
    const captureButton = document.getElementById('capture-button');
    const formatSelector = document.getElementById('export-format');

    captureButton.addEventListener('click', () => {
        const format = formatSelector.value;
        if (format === 'png' || format === 'jpg') {
            console.log(`Exporting as ${format}...`);
            // Placeholder for image export logic
        } else if (format === 'webm' || format === 'mp4') {
            // Check for subscription status (to be implemented)
            const isSubscribed = false; // Placeholder
            if (!isSubscribed) {
                alert(translations[currentLang].subscribe_now_message);
                return;
            }
            console.log(`Exporting as ${format}...`);
            // Placeholder for video export logic
        }
    });


    // --- RUN ALL INITIALIZATION FUNCTIONS ---
    const run = async () => {
        // Set theme from local storage or default to dark
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'light') {
            toggleTheme();
        } else {
            document.body.classList.add('dark-mode');
            themeSwitcher.textContent = '🌙';
        }

        await initFingerprint();
        await loadTranslations();
        initThreeScene();
    };

    run();
});
<hr>
<h3>Explanation in Arabic / الشرح بالعربية</h3>
<p>
    <b>main.js</b>: هذا الملف هو المحرك الرئيسي لواجهة المستخدم، حيث يدير كل التفاعلات والمنطق.
</p>
<ul>
    <li><b>الهيكل العام:</b> كل الكود موجود داخل <code>DOMContentLoaded</code> لضمان أن عناصر الصفحة قد تم تحميلها بالكامل قبل تنفيذ أي سكربت.</li>
    <li><b>التهيئة (Initialization):</b>
        <ul>
            <li><code>initFingerprint</code>: تستخدم مكتبة FingerprintJS للحصول على معرف فريد للجهاز. هذا المعرف سيتم إرساله مع طلبات التسجيل وتسجيل الدخول.</li>
            <li><code>loadTranslations</code>: تقوم بتحميل ملف <code>translation.json</code> وتخزين الترجمات في متغير لاستخدامها لاحقاً.</li>
        </ul>
    </li>
    <li><b>اللغة والثيم (Language and Theme):</b>
        <ul>
            <li><code>setLanguage</code>: تأخذ رمز اللغة (مثلاً 'ar')، وتغير اتجاه الصفحة (RTL/LTR)، وتحدث كل النصوص في الصفحة التي لها السمة <code>data-lang</code>.</li>
            <li><code>toggleTheme</code>: تبدل بين الثيم الفاتح والداكن عن طريق تغيير الكلاس في عنصر <code>&lt;body&gt;</code> وتخزن التفضيل في <code>localStorage</code> للمستخدم.</li>
        </ul>
    </li>
    <li><b>معالجة الأحداث (UI Event Listeners):</b>
        <ul>
            <li>تتم إضافة مستمعي أحداث للأزرار الرئيسية: فتح وإغلاق نافذة المستخدم، تبديل الثيم، وتغيير اللغة.</li>
            <li><code>window.openTab</code>: دالة عامة لتبديل المحتوى بين تبويبات تسجيل الدخول والتسجيل والخطط.</li>
        </ul>
    </li>
    <li><b>نماذج المصادقة (Authentication Forms):</b>
        <ul>
            <li><code>handleFormSubmit</code>: دالة موحدة لمعالجة إرسال نماذج تسجيل الدخول والتسجيل.</li>
            <li>تستخدم <code>fetch</code> لإرسال البيانات إلى ملفات PHP API بشكل غير متزامن (AJAX).</li>
            <li>ترسل بصمة الجهاز مع البيانات.</li>
            <li>تعرض رسالة استجابة من الخادم وتقوم بإعادة تحميل الصفحة عند النجاح.</li>
        </ul>
    </li>
    <li><b>إعداد مشهد Three.js:</b>
        <ul>
            <li><code>initThreeScene</code>: دالة شاملة تقوم بإنشاء كل ما يلزم لعرض المشهد ثلاثي الأبعاد: المشهد (Scene)، الكاميرا (Camera)، العارض (Renderer)، الإضاءة (Lights)، وأدوات التحكم بالكاميرا (OrbitControls).</li>
            <li>تقوم بتحميل نموذج glTF (حالياً من رابط مثال، سيتم تغييره لاحقاً).</li>
            <li>تبدأ حلقة الرسوم المتحركة (Animation Loop) لرسم المشهد باستمرار.</li>
            <li>تستجيب لتغيير حجم النافذة لتحديث أبعاد المشهد.</li>
        </ul>
    </li>
    <li><b>منطق التصدير (Export Logic):</b>
        <ul>
            <li>قسم مبدئي لمعالجة النقر على زر التصدير.</li>
            <li>يتحقق من الصيغة المحددة ويقوم (مستقبلاً) بالتحقق من حالة اشتراك المستخدم قبل السماح بتصدير الفيديو.</li>
        </ul>
    </li>
    <li><b>التشغيل (Run):</b> في النهاية، يتم استدعاء دالة <code>run</code> التي تنفذ جميع دوال التهيئة بالترتيب الصحيح.</li>
</ul>