# offers-php — API محلي (PHP + MySQL)

مشروع منفصل عن `Offers` (Node/React). الهدف: نفس فكرة المنصة (مستخدمون، منتجات، طلبات…) بخادم PHP وقاعدة MySQL على الجهاز.

## المتطلبات

- PHP 8.1+ (مثلاً عبر [Laragon](https://laragon.org/) أو XAMPP أو `php` من المسار)
- MySQL 8 (أو MariaDB متوافق)
- (اختياري لاحقاً) Composer لتثبيت Laravel أو حزم إضافية

## الإعداد السريع

1. أنشئ قاعدة بيانات فارغة، مثلاً: `CREATE DATABASE offers_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`
2. انسخ البيئة:
   ```bash
   copy .env.example .env
   ```
   ثم عدّل `DB_*` و`APP_URL`.
3. طبّق المخطط الأولي:
   ```bash
   mysql -u root -p offers_db < database/schema.sql
   ```
4. شغّل الخادم المدمج (من مجلد المشروع):
   ```bash
   php -S localhost:8080 -t public
   ```
5. تحقق: [http://localhost:8080/health](http://localhost:8080/health) و [http://localhost:8080/api/db/ping](http://localhost:8080/api/db/ping) (يتطلب قاعدة البيانات جاهزة).

**مستخدم تجريبي في `schema.sql`:** البريد `admin@local.test` — كلمة المرور الافتراضية لـ bcrypt المستخدم في المثال غالباً هي `password` (كما في تجارب Laravel الشائعة). غيّرها فوراً في أي بيئة حقيقية.

## الهيكل

| المسار | الوظيفة |
|--------|---------|
| `public/index.php` | نقطة الدخول |
| `src/bootstrap.php` | تحميل الإعدادات |
| `src/Database.php` | اتصال PDO بـ MySQL |
| `src/Router.php` | توجيه بسيط للـ API |
| `database/schema.sql` | جداول أولية (مستخدم تجريبي + فئات) |

## الخطوة التالية المقترحة

- إضافة Composer + Laravel أو Slim لمسارات REST كاملة، أو توسيع `Router` الحالي.
- ربط واجهة React الحالية بعنوان `http://localhost:8080` عبر `REACT_APP_API_URL` (أو ما يعادله).
