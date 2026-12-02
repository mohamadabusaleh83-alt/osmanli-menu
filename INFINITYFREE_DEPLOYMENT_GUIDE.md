# Osmanli Menu (1854) — InfinityFree Deployment & Compatibility Guide

> هذا الدليل للتجهيز والتدقيق المسبق فقط؛ لم يتم إنشاء حساب استضافة أو رفع أي ملفات أو تعديل المواقع المنشورة بعد.

---

## 1. الخلاصة الهندسية حول توافق InfinityFree المجانية (مهم جداً)

بعد مراجعة التوثيق الرسمي لـ **InfinityFree**:

* **ما يعمل بنجاح على InfinityFree المجانية:**
  * PHP **8.2**، قاعدة بيانات **MariaDB 10.4+** (متوافقة مع MySQL في هذا المشروع)، `PDO` (`pdo_mysql`) و`MySQLi`، لوحة phpMyAdmin، `.htaccess` (بحد أقصى `10 KB`)، شهادة SSL/HTTPS تلقائية للنطاق الفرعي المجاني (`.infinityfreeapp.com` / `.rf.gd`)، تخزين دائم لـ `uploads/` بمساحة كلية `5 GB` وحد `10 MB` للصور و`1 MB` لملفات الكود.
  * يعمل الموقع كاملاً (**`index.php` + `admin_menu.php` + `login.php` + `feedback.php` + `uploads/`**) بصورة طبيعية عندما يفتح الزائر أو المدير **نفس نطاق InfinityFree مباشرة في المتصفح**.
* **القيد المانع للتزامن التلقائي عبر Vercel وSurge على الخطة المجانية (`aes.js` / `__test`):**
  * تفرض InfinityFree المجانية طبقة حماية تلقائية مضادة للبوتات (`aes.js` + كوكي `__test`) **لا يمكن تعطيلها** ولا استثناء `menu_api.php` أو `feedback.php` أو مجلد `uploads/` منها.
  * عند طلب `fetch()` أو `<img crossorigin>` أو طلبات `GET`/`OPTIONS` من نطاقات خارجية مثل `https://osmanli-menu.vercel.app` أو `https://osmanli-abu-seir-1854.surge.sh` (رابط الـ QR)، تعترض InfinityFree الطلب وتعيد صفحة تحدي HTML تحتوي `aes.js` **دون ترويسات CORS**، فيفشل التزامن التلقائي للبيانات والصور الجديدة على Vercel وSurge.
  * **الخلاصة الصريحة:** InfinityFree المجانية **غير صالحة كـ API وCDN صور خارجي** لرابطَي Vercel وSurge، لكنها صالحة إذا استُضيف المنيو الحي (`index.php`) ولوحة الإدارة (`admin_menu.php`) على نفس نطاق InfinityFree، أو إذا استُخدمت استضافة PHP/MySQL مدفوعة/قياسية لا تفرض `aes.js` عند الترقية لاحقاً.

---

## 2. خطوات إنشاء حساب InfinityFree المجاني
1. افتح لوحة التسجيل الرسمية في InfinityFree وأنشئ حساباً جديداً (تحقق من البريد الإلكتروني).
2. اختر **Create Account** ثم اختر نطاقاً فرعياً مجانياً (مثل `osmanli-menu.infinityfreeapp.com` أو `.rf.gd`).
3. فعّل شهادة **SSL/HTTPS** المجانية من قسم **Free SSL Certificates** في لوحة العميل (تعمل تلقائياً على النطاقات الفرعية القياسية).
4. دوّن القيم التالية من لوحة **Account Details** و**Control Panel (VistaPanel)** (دون حفظها في Git):
   - النطاق الفرعي المجاني.
   - مسار مجلد الويب (`htdocs` — أو `DOMAIN/htdocs/`).
   - اسم مضيف MySQL (مثل `sqlXXX.infinityfree.com` — **لا تستخدم `localhost`**).
   - اسم مستخدم MySQL ومنفذ `3306`.

---

## 3. إنشاء قاعدة بيانات MySQL واستيراد البيانات بأمان
1. من **Control Panel -> MySQL Databases**، أنشئ قاعدة بيانات جديدة (سيكون اسمها بصيغة `if0_XXXXXXXX_اسم_القاعدة`).
2. لا تشغّل `setup.php` أو `migrate.php`.
3. صدّر قاعدة البيانات المحلية الحالية (`osmanli_db`) إلى ملف `.sql` عبر `mysqldump` أو phpMyAdmin المحلي (للحفاظ على الـ 36 صنفاً و89 حجماً و5 إضافات وحساب الإدارة).
4. افتح **phpMyAdmin** داخل InfinityFree للقاعدة الجديدة، واختر **Import** لاستيراد النسخة المصدّرة بترميز `utf8mb4`.
5. تأكد بعد الاستيراد من وجود الجداول الخمسة (`users`, `menu_items`, `item_variants`, `item_addons`, `customer_feedback`) وبنفس الأعداد الأصلية.

---

## 4. تصنيف الملفات عند الرفع إلى InfinityFree

### أ. ملفات يجب رفعها داخل مجلد `htdocs/`
* ملفات PHP الأساسية: `index.php`, `login.php`, `logout.php`, `auth_check.php`, `admin_menu.php`, `admin_service.php`, `feedback.php`, `menu_api.php`, `db.php`, `config.php`, `env_loader.php`, `security_helpers.php`.
* ملفات الواجهة الساكنة المستخدمة محلياً في اللوحة والمنيو: `style.css`, `app.js`, `api_config.js`, `insta_qr.png`.
* ملفات الحماية والبيئة: `.htaccess`, `.env` (تُنشأ على الخادم نفسه من قالب `.env.example` بعد تعبئة بيانات MySQL الحقيقية).
* المجلدات: `images/` بالكامل، و`uploads/` بالكامل (شاملاً `uploads/.htaccess` لمنع تنفيذ أي سكربت PHP داخل `uploads`).

### ب. ملفات يجب عدم رفعها إلى الاستضافة
* `setup.php` و`migrate.php` و`schema.sql` *(تجنب وجودها على الخادم العام؛ رغم أنها محمية أيضاً بـ `CLI-only` و`.htaccess`)*.
* `db_connect.php` *(غير مطلوب لملفات الإنتاج؛ الاعتماد الكامل على `db.php` عبر PDO فقط لتقليل استهلاك حد الـ 4 اتصالات المتزامنة)*.
* `.git/`, `dist-static/`, `scripts/`, `README.md`, `DEPLOYMENT_PREP.md`, `INFINITYFREE_DEPLOYMENT_GUIDE.md`, `.env.example`, `.gitignore`, `.vercelignore`, `.surgeignore`, `initial_items.json`, `variants_from_html.json`, `qrcode.png`, `200.html`, `CNAME`.

---

## 5. مكان وضع الملفات وضبط بيانات الاتصال
* **مسار ملفات PHP والصور:** توضع جميعها داخل مجلد `htdocs/` مباشرة. الصور المرفوعة من `admin_menu.php` ستُحفظ داخل `htdocs/uploads/`.
* **ضبط `.env` داخل `htdocs/` (بصلاحية `0600` أو `0644` مع حماية `.htaccess`):**
  - لأن قيود `open_basedir` في InfinityFree تحصر PHP داخل `htdocs/`، يقرأ [`env_loader.php`](env_loader.php) ملف `.env` من داخل المجلد نفسه أولاً دون تحذيرات `open_basedir`.
  - اضبط القيم التالية باستخدام بيانات لوحة التحكم الحقيقية على الخادم فقط:
    - `APP_ENV=production`
    - `DB_HOST=<MySQL Hostname من لوحة InfinityFree>`
    - `DB_PORT=3306`
    - `DB_NAME=<اسم القاعدة if0_...>`
    - `DB_USER=<اسم مستخدم القاعدة if0_...>`
    - `DB_PASS=<كلمة مرور vPanel/MySQL من لوحة الاستضافة>`
    - `API_BASE_URL=<رابط النطاق المجاني مع https://>`
    - `ASSET_BASE_URL=<رابط النطاق المجاني مع https://>`
    - `CORS_ALLOWED_ORIGINS=https://osmanli-menu.vercel.app,https://osmanli-abu-seir-1854.surge.sh`
  - **تحذير:** لا تضع أي كلمة مرور أو بيانات اتصال في `api_config.js` أو `app.js` أو Git.

---

## 6. ربط الواجهات (`API_BASE_URL`، CORS، Vercel، وSurge)
> **تذكير مهم:** في حال تشغيل المنيو على InfinityFree المجانية بسبب نظام `aes.js`، تذكّر أن المزامنة العابرة للنطاقات (من Vercel/Surge إلى InfinityFree) ستعترضها صفحة التحدي `aes.js`. أما إذا نُشرت لوحة API على استضافة قياسية بدون `aes.js` (أو تمت ترقية الخطة)، فخطوات الربط الموحد هي:
1. ضبط `CORS_ALLOWED_ORIGINS` في `.env` على النطاقين فقط: `https://osmanli-menu.vercel.app,https://osmanli-abu-seir-1854.surge.sh`.
2. وضع رابط الخادم الخلفي في [`api_config.js`](api_config.js):
   `window.OSMANLI_API_CONFIG = { apiBaseUrl: "https://<backend-host>" };`
3. **تحديث Vercel (مرة واحدة فقط):** عمل Commit/Push للنسخة المحدثة (`index.html`, `app.js`, `api_config.js`, `style.css`) مع بقاء `.vercelignore` حاجباً لـ `*.php` و`.env*`.
4. **تحديث Surge (مرة واحدة فقط دون تغيير الرابط أو QR):**
   - نفّذ [`scripts/build_static.ps1`](scripts/build_static.ps1) لبناء مجلد `dist-static/` نظيفاً (`index.html`, `200.html`, `api_config.js`, `app.js`, `style.css`, `insta_qr.png`, `CNAME`, `images/`, `uploads/`).
   - انشر محتوى `dist-static/` بالكامل إلى النطاق الثابت نفسه `osmanli-abu-seir-1854.surge.sh` (ضروري لوجود `api_config.js` وتفادي سقوط Surge على `200.html`).

---

## 7. طريقة اختبار الرابطين بعد النشر
1. افتح رابط الإدارة `https://<host>/login.php` وسجل الدخول وتأكد من تحميل `admin_menu.php` دون أخطاء.
2. تحقق من رفض طلب `https://<host>/.env` و`https://<host>/db.php` و`https://<host>/env_loader.php` برمز `403`.
3. تحقق من فتح `https://<host>/menu_api.php` مباشرة في المتصفح وعودة JSON صحيح.
4. افتح `https://osmanli-menu.vercel.app` و`https://osmanli-abu-seir-1854.surge.sh`، وراقب تبويب Network/Console:
   - على استضافة بدون `aes.js`: يعود `menu_api.php` برمز `200` وتحديث فوري للبيانات والصور على الرابطين.
   - على InfinityFree المجانية: سيظهر تحدي `aes.js` في الطلب العابر للنطاق، بينما يعمل `https://<infinityfree-domain>/index.php` مباشرة بنفس القاعدة.

---

## 8. النسخ الاحتياطي والاستعادة
* لأن InfinityFree المجانية لا توفر Cron Jobs ولا وصول MySQL خارجي ولا نسخاً احتياطية مضمونة، يجب على المسؤول:
  1. تنزيل نسخة من قاعدة البيانات أسبوعياً عبر **phpMyAdmin -> Export**.
  2. تنزيل نسخة مضغوطة من مجلد `htdocs/uploads/` شهرياً عبر FTP/File Manager.
* **الاستعادة / التراجع (`Rollback`):**
  - استعد آخر نسخة `.sql` في phpMyAdmin وارجع `uploads/`.
  - ولإرجاع واجهتي Vercel وSurge للوضع الساكن فوراً: أعد `apiBaseUrl: ""` في `api_config.js` أو استخدم Instant Rollback في Vercel.

---

## 9. المشاكل المتوقعة في InfinityFree وحلولها

| المشكلة المتوقعة | السبب التقني | الحل أو الإجراء الآمن |
| :--- | :--- | :--- |
| فشل `fetch()` من Vercel/Surge بـ `Unexpected token '<'` أو خطأ CORS | نظام `aes.js` / `__test` على InfinityFree المجانية يعترض أي طلب عابر للنطاق | فتح المنيو مباشرة عبر `https://<domain>/index.php` على InfinityFree، أو نقل الـ PHP API لاستضافة بدون `aes.js` |
| خطأ `SQLSTATE[HY000] [2002]` عند استخدام `localhost` | InfinityFree لا تستخدم `localhost` للـ MySQL | استخدام اسم مضيف MySQL الموجود في لوحة الحساب (`sqlXXX.infinityfree.com`) داخل `.env` |
| رسالة `max_user_connections` | حد 4 اتصالات متزامنة فقط للحساب المجاني | المشروع يستخدم اتصال PDO واحد غير دائم (`ATTR_PERSISTENT` غير مفعّل) ولا يستدعي `db_connect.php` |
| تحذيرات `open_basedir restriction` عند قراءة `.env` أو `/tmp` | `open_basedir` يقيد PHP داخل `htdocs/` | تم تعديل [`env_loader.php`](env_loader.php) لقراءة `htdocs/.env` أولاً، وتعديل [`security_helpers.php`](security_helpers.php) للتحويل الآمن إلى `tmp_rl/` المحمي بـ `.htaccess` |
| اختفاء ملف كبير بعد رفعه أو تعذر إضافة ملفات جديدة | حد `1 MB` لملفات PHP/JS، `10 MB` للصور، `10 KB` لـ `.htaccess`، وحد Inodes | جميع ملفات المشروع حالياً أصغر من الحدود؛ التزم بضغط الصور `< 2 MB` قبل الرفع |
| تعذر وصول Cron أو البريد عبر PHP `mail()` | معطّلة في الخطة المجانية | لوحة الإدارة والمصادقة لدينا لا تعتمدان على Cron أو `mail()` |
