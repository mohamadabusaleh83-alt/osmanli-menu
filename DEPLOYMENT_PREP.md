# Osmanli Menu (1854) — Production Hosting & Admin Deployment Preparation Guide

> هذا الدليل للتجهيز المسبق فقط؛ لم يتم شراء استضافة أو نطاق أو رفع ملفات الإنتاج بعد.

## 1. البنية المعتمدة (Hybrid Dual-Domain Architecture)
- **Public Frontend (Vercel + Surge QR Domain):**
  - `https://osmanli-menu.vercel.app` (Vercel Static CDN)
  - `https://osmanli-abu-seir-1854.surge.sh` (Surge — مرتبط بـ QR المطبوع في المحل، ويُحدّث من حزمة `dist-static/` المتضمنة `200.html` و`api_config.js` و`app.js`)
  - كلا النطاقين يقرآن عنوان الخادم الخلفي من [`api_config.js`](api_config.js).
- **Admin Panel & Backend API (PHP 8.2+ & MySQL Hosting):** تُستضاف ملفات PHP ولوحة التحكم (`login.php`, `admin_menu.php`, `admin_service.php`, `logout.php`, `menu_api.php`, `feedback.php`) ومجلدات الصور الدائمة (`images/`, `uploads/`) على استضافة PHP/MySQL مستقلة مرتبطة بنطاق فرعي مثل `https://admin.yourdomain.com`.
- **Database:** قاعدة MySQL دائمة على نفس استضافة الـ PHP أو قاعدة MySQL مُدارة متصلة عبر `.env`.

## 2. فصل الأسرار وملف `.env`
1. انسخ [`.env.example`](.env.example) إلى ملف `.env` **خارج جذر الويب** (مثل `/home/<user>/.env` أعلى من `public_html` أو مجلد النطاق الفرعي)؛ وإن تعذر ذلك في الاستضافة، ضعه في جذر التطبيق مع التأكد من فعالية [`.htaccess`](.htaccess) التي تحظر الوصول المباشر إلى `\.env.*`.
2. عيّن القيم التالية في `.env`:
   - `APP_ENV=production` (يمنع الرجوع الصامت إلى `localhost` / `root`).
   - `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` من لوحة استضافة MySQL.
   - `ADMIN_BASE_URL=https://admin.yourdomain.com`
   - `ASSET_BASE_URL=https://admin.yourdomain.com`
   - `CORS_ALLOWED_ORIGINS=https://osmanli-menu.vercel.app,https://osmanli-abu-seir-1854.surge.sh` (شاملاً رابط Vercel ورابط Surge المرتبط بالـ QR، وأضف أي نطاق عام جديد مفصولاً بفاصلة، ولا تستخدم `*`).
3. تأكد أن [`.gitignore`](.gitignore) يحتوي على `.env` و`.env.*` مع الإبقاء على `.env.example` فقط.

## 3. إعداد قاعدة البيانات المستضافة (MySQL)
1. من لوحة التحكم (cPanel / DirectAdmin)، أنشئ:
   - قاعدة بيانات MySQL جديدة بترميز `utf8mb4_unicode_ci`.
   - مستخدم MySQL مخصص بكلمة مرور عشوائية قوية (تجنب `root`) ومنحه الصلاحيات اللازمة على القاعدة فقط (`SELECT`, `INSERT`, `UPDATE`, `DELETE`, `CREATE`, `ALTER`, `INDEX` — ولا تمنحه صلاحيات `SUPER` أو قواعد أخرى).
2. **نقل البيانات الحالية بأمان:**
   - صدّر القاعدة المحلية الحالية `osmanli_db` عبر `mysqldump` (للحفاظ على الـ 36 صنفاً و89 حجماً و5 إضافات والتقييمات وحساب المشرف الحالي) واستوردها في القاعدة المستضافة عبر phpMyAdmin أو SSH.
   - **لا تشغّل** `setup.php` أو `migrate.php` على قاعدة بيانات تحتوي على بيانات فعلية.

## 4. رفع ملفات PHP وإعداد الأذونات
1. ارفع ملفات التطبيق الأساسية إلى مجلد النطاق الفرعي `admin.yourdomain.com` (ما عدا `dist-static/` و`.git/`):
   - الملفات الضرورية: `login.php`, `logout.php`, `auth_check.php`, `admin_menu.php`, `admin_service.php`, `feedback.php`, `menu_api.php`, `db.php`, `config.php`, `env_loader.php`, `security_helpers.php`, `style.css`, `app.js`, `api_config.js`, `.htaccess`, `index.php`.
   - المجلدات: `images/` و`uploads/` (متضمناً `uploads/.htaccess` لمنع تنفيذ أي سكربت PHP داخل مجلد الرفع).
   - **موصى به قبل الإنتاج:** لا ترفع `setup.php` أو `migrate.php` أو `schema.sql` أو `*.json` إلى الخادم العام (ومع ذلك فهي محظورة بـ `CLI-only` و`.htaccess` كطبقة حماية إضافية).
2. تأكد من صلاحيات المجلدات والملفات:
   - الملفات: `0644`
   - المجلدات (شاملاً `uploads/`): `0755`
   - تأكد من تفعيل إضافات PHP التالية في الاستضافة: PHP `8.1+` / `8.2+`, `pdo_mysql`, `fileinfo`, `mbstring`.

## 5. إعداد الدومين الفرعي وHTTPS وربط Vercel
1. بعد شراء النطاق (`yourdomain.com`):
   - أنشئ سجل DNS (من نوع `A` أو `CNAME`) للنطاق الفرعي `admin.yourdomain.com` موجّهاً إلى خادم PHP.
   - فعّل شهادة **SSL/TLS (Let's Encrypt / AutoSSL)** وإجبار التحويل إلى **HTTPS**؛ عندها تفعّل الدالة `isHttpsRequest()` في `security_helpers.php` سمة `Secure` تلقائياً على كوكيز الجلسة.
2. بعد التحقق من عمل `https://admin.yourdomain.com/menu_api.php`:
   - حدّث `apiBaseUrl` في [`api_config.js`](api_config.js) إلى `"https://admin.yourdomain.com"`.
   - أعد بناء الحزمة الساكنة عبر [`scripts/build_static.ps1`](scripts/build_static.ps1) (`dist-static/`).
   - ارفع التحديث إلى Vercel (عبر commit وpush إلى GitHub) **وأعد نشر `dist-static/` إلى `osmanli-abu-seir-1854.surge.sh`** مرة واحدة فقط لتفعيل المزامنة التلقائية في كلا النطاقين دون المساس برابط QR.

## 6. خطوات الاختبار بعد الربط الفعلي
1. **حماية الملفات الحساسة:** افتح `https://admin.yourdomain.com/.env` و`https://admin.yourdomain.com/admin_service.php` و`https://admin.yourdomain.com/db.php` وتأكد من رجوع `HTTP 403`.
2. **الواجهة الخلفية للمنيو:** افتح `https://admin.yourdomain.com/menu_api.php` وتأكد من عودة JSON صحيح دون أي بيانات حساسة.
3. **الدخول والإدارة:** سجّل الدخول على `https://admin.yourdomain.com/login.php`، تحقق من علم `HttpOnly` و`Secure` و`SameSite=Lax` على كوكي `PHPSESSID`، وأضف صنفاً تجريبياً مع صورة، ثم تأكد من ظهوره على `https://osmanli-menu.vercel.app` دون تعديل يدوي للملفات، ثم احذف الصنف التجريبي.
4. **التقييمات والأمان:** أرسل تقييماً سلبياً تجريبياً من `https://osmanli-menu.vercel.app` وتأكد من حفظه وظهوره في لوحة التحكم (ثم احذفه)، وتحقق من أن أي نطاق غير مدرج في `CORS_ALLOWED_ORIGINS` يتلقى `403`.

## 7. خطة التراجع السريع (Rollback Plan)
- **تراجع الواجهة الأمامية (Vercel):**
  - أعد `apiBaseUrl` في `api_config.js` إلى `""` أو استخدم ميزة **Instant Rollback** في لوحة Vercel لإرجاع آخر نشر ثابت سليم فوراً؛ يعود المنيو العام للنسخة الثابتة في `index.html` دون أي توقف.
- **تراجع الخلفية وقاعدة البيانات (PHP/MySQL):**
  - احتفظ بنسخة احتياطية (`mysqldump` + أرشيف مضغوط لملفات PHP ومجلد `uploads/`) قبل أي تحديث.
  - عند أي عطل: استرجع ملفات PHP السابقة وفعل صفحة الصيانة أو أوقف `apiBaseUrl` على Vercel لحين فحص سجلات الأخطاء (`error_log`).
