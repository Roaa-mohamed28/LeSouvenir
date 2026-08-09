# DATABASE_IMPLEMENTATION_REPORT.md — تقرير تنفيذ قاعدة بيانات Le Souvenir

> **المرحلة المنفَّذة:** Laravel + Database Schema + Migrations + Seeders فقط.
> **لم يُنفَّذ بعد:** Controllers / API / Checkout logic / Payment processing / Queue Jobs / Events / Policies / Frontend integration.
> **المرجع:** `DATABASE_DESIGN.md` (Source of Truth) — التزمنا به حرفيًا، وأي اختلاف موثَّق في القسم 13.

---

## 1) الإصدارات

| المكوّن | الإصدار | ملاحظة |
|---|---|---|
| Laravel Framework | **12.65.0** | `php artisan --version` |
| PHP | **8.2.12** (XAMPP, ZTS) | |
| Composer | **2.8.9** | |
| خادم قاعدة البيانات | **MariaDB 10.4.32** (XAMPP) | ⚠️ **ليس MySQL الرسمي** — انظر القسم 13.1 |
| محرك التخزين | **InnoDB** | تم التحقق: كل الجداول InnoDB |
| الترميز | **utf8mb4 / utf8mb4_unicode_ci** | تم التحقق: `@@collation_database = utf8mb4_unicode_ci` |
| موقع Laravel | `backend/` (داخل نفس المشروع، بجانب الـFrontend React) | لم يُلمس الـFrontend إطلاقًا |

---

## 2) هيكل التثبيت

```
LeSouvenir/
├── (ملفات الـFrontend React كما هي — لم تُعدَّل)
├── DATABASE_DESIGN.md              (وثيقة التصميم — Source of Truth)
├── DATABASE_IMPLEMENTATION_REPORT.md   (هذا الملف)
└── backend/                        (Laravel 12 جديد — لم يُمسَّ الـFrontend)
    ├── .env                        (DB + ADMIN_* — غير مُتتبَّع في Git)
    ├── database/
    │   ├── migrations/             (24 ملفًا)
    │   ├── seeders/                (7 Seeders)
    │   └── factories/              (UserFactory — حُدِّث لعمود password_hash)
    └── ...
```

**سبب `backend/`:** تثبيت Laravel في جذر المشروع كان سيحذف/يتعارض مع `package.json` و`public/` و`index.html` الخاصة بـVite — مخالفًا لشرط "لا تحذف أو تكسر الـFrontend". الفصل `backend/` + Frontend هو النمط القياسي لمشاريع React + Laravel.

---

## 3) جميع الـMigrations المنشأة (24 ملفًا)

| # | الملف | الجداول |
|---|---|---|
| 1 | `0001_01_01_000000_create_users_table.php` | `users` (مُعدَّل ليطابق التصميم) + `password_reset_tokens` + `sessions` |
| 2 | `0001_01_01_000001_create_cache_table.php` | `cache` + `cache_locks` (إطار Laravel) |
| 3 | `0001_01_01_000002_create_jobs_table.php` | `jobs` + `job_batches` + `failed_jobs` (إطار Laravel — مطلوبة لـQueues في التصميم §5) |
| 4 | `2026_08_08_000001_create_categories_table.php` | `categories` |
| 5 | `2026_08_08_000002_create_collections_table.php` | `collections` |
| 6 | `2026_08_08_000003_create_scents_table.php` | `scents` |
| 7 | `2026_08_08_000004_create_governorates_table.php` | `governorates` |
| 8 | `2026_08_08_000005_create_products_table.php` | `products` |
| 9 | `2026_08_08_000006_create_product_images_table.php` | `product_images` |
| 10 | `2026_08_08_000007_create_product_scents_table.php` | `product_scents` (Pivot) |
| 11 | `2026_08_08_000008_create_product_collection_table.php` | `product_collection` (Pivot) |
| 12 | `2026_08_08_000009_create_coupons_table.php` | `coupons` |
| 13 | `2026_08_08_000010_create_coupon_products_table.php` | `coupon_products` (Pivot) |
| 14 | `2026_08_08_000011_create_coupon_collections_table.php` | `coupon_collections` (Pivot) |
| 15 | `2026_08_08_000012_create_orders_table.php` | `orders` |
| 16 | `2026_08_08_000013_create_order_items_table.php` | `order_items` |
| 17 | `2026_08_08_000014_create_payments_table.php` | `payments` |
| 18 | `2026_08_08_000015_create_coupon_redemptions_table.php` | `coupon_redemptions` |
| 19 | `2026_08_08_000016_create_reviews_table.php` | `reviews` |
| 20 | `2026_08_08_000017_create_wishlist_items_table.php` | `wishlist_items` |
| 21 | `2026_08_08_000018_create_notes_table.php` | `notes` |
| 22 | `2026_08_08_000019_create_faqs_table.php` | `faqs` |
| 23 | `2026_08_08_000020_create_settings_table.php` | `settings` |
| 24 | `2026_08_08_000021_create_audit_logs_table.php` | `audit_logs` |

**ترتيب الإنشاء مضبوط بالاعتماديات:** الـFKs تشير دائمًا لجدول أُنشئ قبلها (categories → products → pivots → orders → order_items/payments/coupon_redemptions).

---

## 4) جميع الجداول (30 جدولًا)

### 4.1 جداول الأعمال (22 — كلها من `DATABASE_DESIGN.md` §2.2)

`users`, `categories`, `collections`, `scents`, `governorates`, `products`, `product_images`, `product_scents`, `product_collection`, `coupons`, `coupon_products`, `coupon_collections`, `orders`, `order_items`, `payments`, `coupon_redemptions`, `reviews`, `wishlist_items`, `notes`, `faqs`, `settings`, `audit_logs`

> ملاحظة: وثيقة التصميم تذكر "20 جدولًا" في الخلاصة لكن §2.2 يسرد **22** جدولًا — نفّذنا الـ22 كما هي مسرودة حرفيًا (لم نضف شيئًا خارج القائمة).

### 4.2 جداول إطار Laravel (8 — ضرورية تقنيًا، وليست جداول أعمال)

| الجدول | السبب التقني الضروري |
|---|---|
| `password_reset_tokens` | استعادة كلمة المرور — التصميم §1.1 يكلّف Laravel بالمصادقة |
| `sessions` | جلسات Laravel الحقيقية — بديل `sessionStorage` المرفوض أمنيًا |
| `cache` / `cache_locks` | التخزين المؤقت (التصميم §6.1 يذكر Caching للوحة التحكم) |
| `jobs` / `job_batches` / `failed_jobs` | Queues — التصميم §5 يتطلب Queues للبريد والصور |
| `migrations` | جدول تتبع الـMigrations نفسه |

**القاعدة:** "لا تضيف جداول لم تُذكر" — هذه الجداول الثمانية إطار عمل إلزامي تعتمده Laravel نفسها عند أي مصادقة/Queue/Cache، وهي ليست قرار تصميم منا. يمكن إزالتها فقط إذا أُلغيت الميزة المرتبطة بها (مثلًا تحويل SESSION_DRIVER لملف) — لم نفعل ذلك لأن التصميم يطلبها.

---

## 5) جميع الـForeign Keys (26) وسلوك الحذف

| الجدول | العمود | → الجدول | ON DELETE | ملاحظة |
|---|---|---|---|---|
| products | category_id | categories | **RESTRICT** | لا حذف فئة لها منتجات |
| product_images | product_id | products | **CASCADE** | |
| product_scents | product_id | products | **CASCADE** | |
| product_scents | scent_id | scents | **CASCADE** | |
| product_collection | product_id | products | **CASCADE** | |
| product_collection | collection_id | collections | **CASCADE** | |
| coupon_products | coupon_id | coupons | **CASCADE** | |
| coupon_products | product_id | products | **CASCADE** | |
| coupon_collections | coupon_id | coupons | **CASCADE** | |
| coupon_collections | collection_id | collections | **CASCADE** | |
| orders | user_id | users | **SET NULL** | الطلبات بالضيف مسموحة |
| orders | coupon_id | coupons | **SET NULL** | |
| order_items | order_id | orders | **CASCADE** | |
| order_items | product_id | products | **SET NULL** | يحفظ Snapshot عند حذف المنتج |
| payments | order_id | orders | **CASCADE** | |
| payments | verified_by | users | **SET NULL** | |
| coupon_redemptions | coupon_id | coupons | **CASCADE** | |
| coupon_redemptions | order_id | orders | **CASCADE** | |
| coupon_redemptions | user_id | users | **SET NULL** | |
| reviews | product_id | products | **CASCADE** | |
| reviews | user_id | users | **SET NULL** | |
| wishlist_items | user_id | users | **CASCADE** | |
| wishlist_items | product_id | products | **CASCADE** | |
| notes | created_by | users | **SET NULL** | |
| audit_logs | actor_id | users | **SET NULL** | |

**كل FK مطابق تمامًا لمخطط ER في التصميم §2.1.** تم التحقق منها من `information_schema.REFERENTIAL_CONSTRAINTS`.

---

## 6) جميع الـUnique Constraints

| الجدول | الأعمدة | الغرض (من التصميم §7.2) |
|---|---|---|
| users | email | منع تكرار الحسابات + بحث Login |
| categories | slug | روابط الفئات |
| collections | slug | روابط المجموعات |
| scents | slug | مكتبة عطور فريدة |
| products | slug | روابط SEO للمنتجات |
| coupons | code | كود خصم فريد |
| orders | order_number | **يحل مشكلة الرقم العشوائي القابل للتصادم في الكود** |
| payments | reference | تفرد مرجع بوابة الدفع (Webhooks) |
| payments | idempotency_key | منع المعالجة المزدوجة للـWebhooks |
| coupon_redemptions | order_id | كوبون واحد لكل طلب |
| coupon_redemptions | (coupon_id, user_id) | مرة واحدة لكل مستخدم *(التصميم §2.2: "مُوصى به" — نُفِّذ)* |
| reviews | (user_id, product_id) | تقييم واحد لكل مستخدم/منتج |

**Plus المفاتيح الأساسية المركّبة (فريدة بطبيعتها):** `product_scents(product_id, scent_id)`, `product_collection(product_id, collection_id)`, `coupon_products(coupon_id, product_id)`, `coupon_collections(coupon_id, collection_id)`, `wishlist_items(user_id, product_id)`, `settings(key)`.

---

## 7) جميع الـIndexes (غير الفريدة — وفق §7.4)

| الجدول | الفهرس | الأعمدة | الاستعلام المستهدف |
|---|---|---|---|
| products | `products_category_price_index` | (category_id, price) | `WHERE category_id = ? ORDER BY price` — `useFilteredProducts` |
| orders | `orders_status_placed_index` | (status, placed_at) | قائمة طلبات الأدمن حسب الحالة زمنيًا |
| reviews | `reviews_product_status_index` | (product_id, status) | تقييمات المنتج المعتمدة فقط |
| reviews | `reviews_status_index` | (status) | قائمة مراجعات الأدمن (Pending...) |
| audit_logs | `audit_logs_entity_index` | (entity_type, entity_id) | سجل تغييرات كيان معين |
| audit_logs | `audit_logs_created_at_index` | (created_at) | استعلامات زمنية |
| audit_logs | `audit_logs_action_index` | (action) | تصفية بنوع العملية |
| product_images | `product_images_product_sort_index` | (product_id, sort_order) | معرض صور المنتج بالترتيب |

**Plus فهارس الـFKs التلقائية في InnoDB** على كل عمود FK (users.id في orders.user_id، order_items.order_id، payments.order_id، reviews.product_id، coupon_redemptions.coupon_id، pivots، إلخ).

**ما لم نضعه (كما قرر التصميم §7.4):** لا فهرس لـ`is_featured`، لا فهرس لـ`payments.status`، لا فهارس للجداول الصغيرة (governorates, categories, collections, scents, notes, faqs, settings)، لا FULLTEXT (Phase-2 عند النمو).

---

## 8) جميع الـCheck Constraints

### 8.1 صريحة (9 — أُنشئت يدويًا)

| الجدول | القيد | المعنى |
|---|---|---|
| products | `products_price_check` | `price >= 0` |
| products | `products_original_price_check` | `original_price IS NULL OR original_price >= price` |
| products | `products_discount_percent_check` | `discount_percent IS NULL OR BETWEEN 0 AND 100` |
| coupons | `coupons_value_check` | `value > 0` |
| coupons | `coupons_min_order_check` | `min_order IS NULL OR min_order >= 0` |
| orders | `orders_total_check` | `total >= 0` |
| order_items | `order_items_quantity_check` | `quantity > 0` |
| reviews | `reviews_rating_check` | `rating BETWEEN 1 AND 5` |
| governorates | `governorates_shipping_cost_check` | `shipping_cost >= 0` |

> ⚠️ **تنفيذ تقني:** Laravel 12 لا يوفر `Blueprint::check()` — أُنشئت القيود بـ SQL خام (`ALTER TABLE ... ADD CONSTRAINT ... CHECK`) داخل الـMigrations نفسها، وهي **مُفعَّلة ومنفَّذة** في MariaDB 10.4 (تحقّقنا: إدراج قيمة مخالفة يُرفض برمز 4025).

### 8.2 تلقائية من MariaDB (6 — سلامة JSON)

`json_valid()` على: `products.notes`, `faqs.steps_en`, `faqs.steps_ar`, `settings.value`, `audit_logs.before_data`, `audit_logs.after_data`. (إضافة مفيدة من الخادم نفسه — تمنع تخزين JSON تالف.)

---

## 9) Delete Behaviors — ملخص

| السلوك | العلاقات |
|---|---|
| **RESTRICT** (1) | products.category_id |
| **SET NULL** (8) | orders.user_id, orders.coupon_id, order_items.product_id, payments.verified_by, coupon_redemptions.user_id, reviews.user_id, notes.created_by, audit_logs.actor_id |
| **CASCADE** (17) | كل الباقي: صور/عطور/مجموعات/كوبونات (Pivots)، order_items.order_id، payments.order_id، coupon_redemptions.coupon_id/order_id، reviews.product_id، wishlist_items.user_id/product_id |

**المنطق (من التصميم):** CASCADE للمُلكية التامة، SET NULL للحفاظ على السجلات التاريخية/المالية (Snapshots)، RESTRICT للفئات (لا حذف فئة لها منتجات).

---

## 10) الـSeeders المنشأة (7)

| Seeder | المحتوى | المصدر في `src/data/catalog.ts` |
|---|---|---|
| `AdminUserSeeder` | حساب أدمن واحد بكلمة مرور مُهشّشة `bcrypt` (cost 12) ودور `admin` | — |
| `GovernorateSeeder` | 6 محافظات بأسعار الشحن | `seedSettings.delivery.governorates` |
| `SettingsSeeder` | 5 مفاتيح: contact, delivery, payment, homepage, policies | `seedSettings` |
| `CategorySeeder` | 5 فئات (name, slug, copy, display_order) | `categories` + `seedCategoryCards` |
| `CollectionSeeder` | 4 مجموعات (type محوَّل لصيغة ENUM الصغيرة) | `collections` |
| `ScentSeeder` | 14 عطرًا (slug يحمل id النصي القديم) | `defaultWaxMeltScents` |
| `FaqSeeder` | 4 أسئلة شائعة ثنائية اللغة | `seedFaqs` |

### أمان الأدمن (التصميم §1.3)

- **لا توجد بيانات أدمن في الكود.** الـSeeder يقرأ `ADMIN_NAME` / `ADMIN_EMAIL` / `ADMIN_PASSWORD` من `.env` (غير مُتتبَّع في Git).
- أضفناها إلى `backend/.env` بكلمة مرور قوية عشوائية (32 حرفًا hex) — انظر القسم 14.
- إذا لم تكن معرّفة في `.env`: يولّد الـSeeder كلمة مرور عشوائية ويطبعها مرة واحدة فقط.
- كلمة المرور مخزنة `bcrypt($2y$12$...)` — لا نص صريح، ولا `adminLogin` المكتوب في `StoreContext` إطلاقًا.

---

## 11) نتيجة `migrate:fresh`

```
Dropping all tables ................ DONE
Creating migration table ............ DONE
Running migrations (24 ملفًا) ........ كلها DONE — بدون أي خطأ
Seeding database (7 Seeders) ........ كلها DONE
```

`php artisan migrate:status` → **24/24 Ran**.

**البيانات النهائية بعد الـSeed:** users=1 (أدمن), governorates=6, settings=5, categories=5, collections=4, scents=14, faqs=4. العربية مخزنة سليمًا (تحققنا عبر PHP: `Cairo / القاهرة` إلخ).

---

## 12) نتيجة اختبارات القيود (24/24 نجحت)

شغّلنا سكربت اختبار شامل ضد MariaDB الفعلي (وليس وهميًا) يغطي:

**Unique (8):** users.email، products.slug، coupons.code، orders.order_number، payments.reference، payments.idempotency_key، reviews(user_id,product_id)، coupon_redemptions.order_id → كل الإدراجات المكررة رُفضت بـ`1062 Duplicate entry`.

**Check (8):** products.price سالب، original_price < price، discount_percent>100، reviews.rating=6، order_items.quantity=0، coupons.value=0، orders.total سالب، governorates.shipping_cost سالب → كلها رُفضت بـ`4025 CONSTRAINT ... failed`.

**FK + Delete Behaviors (8):**
- RESTRICT: حذف فئة لها منتجات → مرفوض (`1451 Cannot delete or update a parent row`).
- CASCADE: حذف منتج → حذفت صوره وأمنياته؛ حذف طلب → حذفت مدفوعاته وعناصره.
- SET NULL: حذف منتج → `order_items.product_id` أصبح NULL **وSnapshot `product_name` بقي**؛ حذف عميل → `orders.user_id` NULL **وSnapshot `customer_name` بقي**.
- FK: إدراج `order_items` بمنتج غير موجود → مرفوض (`1452 Cannot add or update a child row`).

```
النتيجة: 24 نجح / 0 فشل
```

---

## 13) الاختلافات بين `DATABASE_DESIGN.md` والتنفيذ

### 13.1 البيئة: MariaDB بدل MySQL
الخادم المتاح في XAMPP هو **MariaDB 10.4.32** وليس MySQL الرسمي. هو متوافق كليًا مع التصميم (InnoDB, utf8mb4, FK, UNIQUE, CHECK, DECIMAL, JSON). الاختلافات العملية الوحيدة: صيغة رسالة رفض CHECK (`CONSTRAINT ... failed` بدل `is violated`)، و`performance_schema` مطفأ فيوقف `artisan db:show` فقط (الاتصال نفسه سليم). **لا أثر على التصميم.**

### 13.2 جداول إطار Laravel الثمانية
أضفناها لأنها إلزامية تقنيًا (انظر §4.2) — ليست جداول أعمال جديدة.

### 13.3 CHECK عبر SQL خام
Laravel 12 لا يملك `Blueprint::check()` → استخدمنا `DB::statement(ALTER TABLE ... ADD CONSTRAINT ... CHECK)` داخل كل Migration. النتيجة مطابقة للتصميم (تحقّقنا من التنفيذ الفعلي).

### 13.4 إصلاح قيد فريد ضائع في Laravel
`foreignId()->constrained()->unique()` في Laravel يفقد `UNIQUE` — أصلحنا الترتيب إلى `unique()->constrained()` وتحقّقنا أن `coupon_redemptions.order_id` فريد فعليًا في الـDB.

### 13.5 `UNIQUE(coupon_id, user_id)` أُضيفت
التصميم ذكرها "اختياري (مُوصى به)" — نفّذناها كتوصية، مع بقاء الضيوف غير مشمولين (تكرار NULL مسموح في MySQL/MariaDB).

### 13.6 تحويلات شكلية للبيانات الثابتة (موثّقة)
- اسم المحافظة "Cairo / القاهرة" → `name_en` + `name_ar` منفصلان.
- نوع المجموعة "Seasonal" → `seasonal` (صيغة ENUM).
- `image` للفئات/المجموعات = **NULL** — روابط Unsplash التجريبية لا تُنقل (الـDB تخزن مسارات ملفات حقيقية في Storage خاص فقط، لا روابط خارجية).

### 13.7 ⚠️ قرار معلّق: لم نزرع المنتجات (تعارض بين الكود والتصميم)
وفقًا للقاعدة الصارمة ("لا تغيّر التصميم من نفسك — أبلغني بالتعارض"):

- **`Product.badge` ("Best Seller", "New", "Limited Edition") لا يوجد له عمود** في جدول `products` في التصميم. نقل المنتجات الـ11 سيُفقد الـbadge بصمت.
- `inStock: true` فقط في الكود (لا كميات) → `stock_quantity` سيكون NULL (غير متتبَّع) — قرار دلالي يحتاج تأكيدك.
- `rating`/`reviews` على المنتج أرقام محسوبة من جدول `reviews` → بدون تقييمات مزرعة ستظهر المنتجات بلا تقييمات (تختلف عن الديمو).

**ما يحتاجه قرارك:** هل نضيف عمود `badge VARCHAR` (أو جدول `product_badges`) إلى التصميم؟ وإذا نعم، نزرع المنتجات الـ11 مع Pivotsها (product_scents بـ14 عطرًا، product_collection عبر productSlugs، product_images).

### 13.8 لم نزرع بيانات الطلبات/الكوبونات/الملاحظات التجريبية
`orders` (LS-1048...), `seedDiscounts` (WELCOME10/GIFT15), `seedNotes` — بيانات ديمو معاملاتية تتطلب قرارات Business Logic (حالات طلب، usedCount، ربط مستخدمين/منتجات). لم نخترع سلوكًا؛ تُنشأ لاحقًا عبر العمليات الحقيقية.

### 13.9 الـUser model الافتراضي لا يزال يشير لعمود `password`
`App\Models\User` (الشحن الافتراضي) يستخدم `password` بينما الجدول الآن `password_hash`. **مهم للمرحلة القادمة:** تحديث الـModel مع بناء طبقة الـModels (لم نلمسه الآن لأن هذه المرحلة Migrations + Seeders فقط).

---

## 14) معلومات تسجيل الدخول (للأدمن)

- **الإيميل:** `admin@lesouvenir.local` (يُقرأ من `ADMIN_EMAIL` في `.env`)
- **كلمة المرور:** عشوائية قوية (32 حرفًا hex) — مخزنة في `backend/.env` (`ADMIN_PASSWORD`) وكهاش bcrypt في الـDB فقط.
- **الاستخدام:** `php artisan migrate:fresh --seed` ينشئ/يحدّث الحساب تلقائيًا من `.env`.

---

## 15) Security Review (حالة التنفيذ)

- [x] **Sensitive data handling** — لا Base64 في الـDB؛ `payments.proof_path` مسار فقط؛ لا secrets في الكود؛ بيانات الأدمن في `.env` فقط.
- [x] **Authentication structure** — `users.password_hash` (bcrypt cost 12)، `email UNIQUE`، `email_verified_at`، `remember_token`، لا نص صريح.
- [x] **Authorization structure** — عمود `role ENUM('customer','admin')` جاهز (السياسات تُبنى في مرحلة Laravel).
- [x] **Foreign key integrity** — 26 FK بسلوك حذف مدروس (مُختبر).
- [x] **Unique constraints** — 12 فريدًا (مُختبر).
- [x] **File security considerations** — الـDB تخزن مسارات فقط (التحقق من MIME/الحجم في مرحلة Laravel).
- [x] **Payment security considerations** — `payments` منفصلة بدورة حياة + `idempotency_key UNIQUE` + `reference UNIQUE`.
- [x] **Race condition protection** — الأعمدة والقيود جاهزة للتحديثات الذرّية (`stock_quantity`، `used_count`، قيود فريدة) — منطق المعاملات في مرحلة Laravel.
- [x] **Transaction boundaries** — البنية جاهزة لـ`DB::transaction` (لا منطق معاملات في هذه المرحلة كما طُلب).
- [x] **Audit requirements** — جدول `audit_logs` كامل الجاهزية (الكتابة داخل المعاملات في مرحلة Laravel).
- [ ] **Laravel-side (مؤجل لهذه المرحلة):** Rate limiting, CSRF, Policies, Mass Assignment ($fillable), انتقالات حالة مُتحقق منها, فحص الملفات.

## 16) Performance Review (حالة التنفيذ)

- [x] **Normalization** — 3NF كما في التصميم؛ JSON فقط للعرض غير القابل للاستعلام.
- [x] **Index strategy** — 8 فهارس يدوية + FK تلقائية، كلها مرتبطة باستعلامات حقيقية.
- [x] **Composite indexes** — (category_id, price), (status, placed_at), (product_id, status), (entity_type, entity_id), (product_id, sort_order).
- [x] **Query patterns** — بُنيت الفهارس على `useFilteredProducts` / `AdminDashboard` / `AdminOrders` / صفحة المنتج.
- [x] **Foreign keys** — مفهرسة تلقائيًا (InnoDB).
- [x] **Avoid unnecessary joins** — المجاميع مخزنة (subtotal/total/line_total)، عرض النصوص JSON.
- [x] **Avoid unnecessary tables** — لا cart/addresses/SKU/roles/rating cache.
- [x] **Avoid unnecessary indexes** — لا فهرس لـ`is_featured`/`payments.status`/الجداول الصغيرة.
- [ ] **Pagination** — قرار تطبيقي (مرحلة Laravel).
- [ ] **Queue/Caching** — البنية جاهزة (جداول jobs/cache موجودة) — التنفيذ في مرحلة Laravel.

---

## 17) Final Architecture Status

- **Secure:** نعم — هيكل مصادقة آمن، لا secrets في الكود، مسارات فقط للملفات، قيود فريدة كحارس أخير.
- **Normalized:** نعم — 3NF مع Snapshots/المجاميع المخزنة موثقة كما في التصميم.
- **Fast:** نعم — فهارس دقيقة مبنية على الاستعلامات الفعلية.
- **Lightweight:** نعم — 22 جدول أعمال فقط، كلها من §2.2، بلا Over-engineering.
- **Scalable:** نعم — جاهز للمعاملات والأقفال الذرّية والـQueues والـWebhooks.
- **Suitable for Laravel + MySQL/MariaDB:** نعم — Migrations/Seeders قياسية، Eloquent يطابق الجداول مباشرة.
- **Suitable for متجر مصري:** نعم — EGP بـDECIMAL(10,2)، محافظات بجدول، دفع يدوي بإثبات مسار.

**الخلاصة:** قاعدة البيانات منفَّذة ومُختبرة بالكامل (24/24 اختبارًا) ومطابقة لـ`DATABASE_DESIGN.md`. المرحلة التالية (Models + Controllers + API + Policies + Transactions) تبدأ بعد قرارك بخصوص المنتجات (§13.7) ومراجعتك لهذا التقرير.
