# DATABASE_DESIGN.md — تصميم قاعدة بيانات Le Souvenir

> **وثيقة تصميم فقط — لا تنفيذ.**
> هذا التصميم مبني على الكود الحقيقي للمشروع الحالي (React + TypeScript SPA مع `localStorage`)،
> ويحدد الـ Data Model المستهدف لنسخة Production حقيقية تعمل بـ **Laravel + MySQL**.
>
> **مرجعية الكود المستخدمة في هذا التصميم:**
> - `src/types/index.ts` — كل أنواع البيانات الحالية (`Product`, `Order`, `Discount`, `StoreSettings` ...)
> - `src/data/catalog.ts` — البيانات التجريبية (11 منتجًا، 4 مجموعات، 4 طلبات، 14 عطرًا، كوبونان ...)
> - `src/context/StoreContext.tsx` — كل عمليات الكتابة (`placeOrder`, `applyProductDiscount`, `updateOrderStatus`, `updateCategoryCard` ...)
> - `src/components/checkout/CheckoutForm.tsx` — تدفق إتمام الشراء (الخصم، الشحن، رفع السكرين شوت)
> - `src/pages/admin/AdminOrders.tsx` — إدارة الطلبات وحالاتها والفاتورة
> - `src/pages/admin/AdminDashboard.tsx` — مقاييس لوحة التحكم
> - `src/pages/admin/AdminDiscounts.tsx` — إدارة أكواد الخصم

---

## 0) ملخص تنفيذي

المشروع الحالي متجر إلكتروني مصري (معطّرات منزلية) بلا Backend، كل بياناته في `localStorage`. الهدف: تصميم قاعدة بيانات MySQL مناسبة لنسخة إنتاج، بحيث تكون:

- **آمنة** — فصل صارم بين مسؤولية الـ Database ومسؤولية Laravel.
- **معيارية** — 3NF مع Denormalization مدروسة وموثّقة فقط حيث تستدعيها Query patterns حقيقية.
- **سريعة** — Indexes مبنية على الاستعلامات الفعلية في الكود، لا Indexes عشوائية.
- **خفيفة** — كل جدول/عمود/علاقة/Index له سبب مذكور؛ لا Over-engineering.
- **سليمة ماليًا** — DECIMAL للأموال، Transactions للعمليات الحرجة، حماية من الـ Race Conditions.

**القرارات الجوهرية:**
1. جدول `users` واحد بدور (`customer` / `admin`) — بدل جدولين منفصلين (لأن المتجر لمالك واحد).
2. `orders` + `order_items` + `payments` منفصلة مع **Snapshots** غير قابلة للتعديل (الفاتورة التاريخية).
3. `coupons` + `coupon_redemptions` — استهلاك الكوبون يُسجَّل كسجل لا كعداد فقط.
4. ملفات الصور والسكرين شوتات تُخزَّن كـ **Paths في Storage خاص** — وليس Base64 في قاعدة البيانات.
5. لا جدول للسلة (تبقى Client-side) — لأنها حالة جلسة عابرة وليست سجلًا ماليًا.
6. لا SKU ولا جدول عناوين ولا Rating Cache حاليًا — مع توثيق متى نضيفها.

---

## 1) SECURITY FIRST

### 1.1 تقسيم المسؤوليات: الـ Database vs الـ Application (Laravel)

**قاعدة بيانات MySQL وحدها لا تؤمّن تطبيقًا.** الأمان طبقات؛ كل طبقة مسؤولة عن جزء:

| التهديد / المطلب | المسؤول | أين يُنفَّذ |
|---|---|---|
| SQL Injection | Laravel | Parameterized queries / Eloquent فقط — **ممنوع** بناء SQL بدمج نص من المستخدم. لا يمكن للـ DB حماية نفسها من استعلامات خاطئة تأتي إليها. |
| Mass Assignment | Laravel | `$fillable` / `$guarded` في كل Model، و DTO/FormRequest للتحقق من الحقول قبل الكتابة. الـ DB لا تعرف نية المتصل. |
| المصادقة (Authentication) | Database + Laravel | الـ DB تخزن **هاش كلمة المرور فقط** (bcrypt/argon2) والقيود الفريدة؛ Laravel يتولى الجلسات/الـ tokens وSanctum. |
| الصلاحيات (Authorization/Roles) | Database + Laravel | الـ DB تخزن الدور (`role`)؛ Laravel ينفّذ Policies/Gates + Middleware. الـ DB لا تستطيع منع استدعاء دالة — التطبيق هو من يتحقق. |
| Rate Limiting | Laravel | `throttle` على تسجيل الدخول، إتمام الشراء، إرسال المراجعات والتواصل. الـ DB بلا مفهوم للـ rate limiting. |
| التحقق من صحة البيانات (Validation) | كليهما | Laravel: Validation أولًا وقبل كل كتابة. الـ DB: `CHECK`, `UNIQUE`, `NOT NULL`, `ENUM` كخط دفاع أخير. |
| سلامة العلاقات (FK Integrity) | Database | `FOREIGN KEY` مع `ON DELETE` مدروسة لكل علاقة. |
| حماية الملفات (Uploads) | Laravel (بشكل أساسي) | فحص MIME والمحتوى والحجم، تخزين خاص، أسماء عشوائية، Signed URLs. الـ DB تخزن **المسار فقط**. |
| التشفير أثناء النقل | Laravel / Infrastructure | TLS/HTTPS إلزامي. |
| التشفير عند التخزين (At Rest) | Database / Infrastructure | تشفير القرص (TDE/Volume Encryption) على مستوى الخادم؛ لا نعتمد على تشفير أعمدة يمنع الفهرسة والبحث. |
| Auditability | Database + Laravel | الـ DB جدول `audit_logs`؛ Laravel يكتب فيه داخل نفس Transaction العملية الحساسة. |
| منع التكرار (Duplicates) | Database | `UNIQUE` constraints (هذا لا يمكن فرضه من التطبيق وحده تحت التزامن). |

> **قاعدة ذهبية:** الـ Database تفرض **القيود والسلامة البنيوية** (FKs، UNIQUE، CHECK، أنواع صحيحة). Laravel يفرض **السلوك** (مصادقة، صلاحيات، تحقق، تقييد معدل، حماية من CSRF/Mass Assignment). أي طبقة تحاول فعل دور الأخرى تفشل.

### 1.2 مشاكل أمنية موجودة في الكود الحالي — يجب ألا تنتقل إلى الـ DB

رصدتها في الكود الفعلي ويجب معالجتها في التصميم الجديد:

1. **`adminLogin` في `StoreContext.tsx`** — بيانات الأدمن (`admin@lesouvenir.com` / `lesouvenir2026`) **مكتوبة حرفيًا في الكود**. → تُحذف؛ الأدمن يُنشأ عبر Seeder بكلمة مرور مُهشّشة (bcrypt/argon2) في جدول `users` بدور `admin`.
2. **حالة الأدمن في `sessionStorage`** — أي مستخدم يمكنه فتح DevTools وتعيين `ls_admin=1`. → تُستبدل بجلسة Laravel حقيقية أو Sanctum token؛ **لا يُستخدم أي شيء من localStorage/sessionStorage للصلاحيات أو المصادقة**.
3. **`loginCustomer(email)` يتجاهل كلمة المرور تمامًا** — دخول وهمي. → مصادقة حقيقية عبر جدول `users` + هاش.
4. **سكرين شوت الدفع مخزّن Base64 داخل `localStorage`** — مكشوف لأي سكربت في الصفحة، ويفيض التخزين. → يُرفع كملف إلى Storage خاص ويُخزَّن **المسار فقط** في `payments.proof_path`، مع Access Control (الأدمن وصاحب الطلب فقط) وSigned URLs.
5. **لا حدود للحجم** عمليًا (2MB فقط في الكود) — إعدادات رفع صارمة على مستوى Laravel + Queue لمعالجة الصور.
6. **`revenue` في `AdminDashboard.tsx` يجمع كل الطلبات بما فيها `Cancelled`** — قرار عمل يجب توثيقه (استبعاد الملغي/المسترجع) لا مشكلة أمنية، لكنه من دقة البيانات المالية.

### 1.3 متطلبات أمنية تُنفَّذ في الـ Database (هذا التصميم)

- **هياكل المصادقة:** `users` مع `password_hash` فقط، `email UNIQUE`, `email_verified_at`, `remember_token`. لا عمود لكلمة مرور نصية أبدًا.
- **الصلاحيات:** عمود `role ENUM('customer','admin')` + سياسات Laravel. لا حاجة لجداول Roles/Permissions (متجر لمالك واحد — إضافة RBAC كاملة Over-engineering هنا).
- **فصل العميل/الأدمن:** نفس جدول `users` بدور — فصل السلوك يكون في Laravel (Middlewares + Policies)، وليس بجدولين.
- **سلامة FK:** كل علاقة محددة بـ `ON DELETE` مدروسة (CASCADE / SET NULL / RESTRICT) — راجع قسم النموذج.
- **قيود UNIQUE:** email, slug (كل الأنواع)، order_number، coupon code، reference، idempotency_key، (user_id, product_id) للمراجعات والأمنيات.
- **حماية الملفات:** الـ DB تخزن مسارًا في Storage خاص فقط؛ لا Base64، لا ملفات في `public/`، لا اسم ملف من المستخدم، فحص MIME بالمحتوى (وليس بالامتداد)، صور فقط (jpg/png/webp)، حدود حجم، إزالة EXIF.
- **إثبات الدفع:** `payments.proof_path` في Storage خاص + سياسة وصول (الأدمن فقط / صاحب الطلب) + Signed URL قصير الأجل.
- **حماية البيانات الحساسة (PII):** أرقام الهواتف والعناوين تُعامل كبيانات حساسة — وصول مقيد، إخفاء في القوائم، TLS إلزامي، تشفير القرص. لا نُشفِّر أعمدة تُبحث عنها (email يحتاج UNIQUE وفهرسة).
- **الأسرار (Secrets):** لا secrets في الكود أو الـ DB — `.env` فقط (DB credentials، APP_KEY، مفاتيح بوابات الدفع). لا كلمة مرور أدمن مكتوبة.

### 1.4 متطلبات أمنية تُنفَّذ لاحقًا في Laravel (ليست من مسؤولية الـ DB)

- Middleware `throttle` — تسجيل دخول الأدمن (مثلًا 5 محاولات/دقيقة لكل IP)، `/checkout`، إرسال المراجعات، نموذج التواصل.
- CSRF protection على كل النماذج (Laravel افتراضيًا).
- Mass Assignment protection عبر `$fillable` + FormRequests.
- سياسات Policies لكل عملية أدمن (`OrderPolicy`, `ProductPolicy`, ...).
- JWT/Sanctum لـ API إن فُصلت الواجهة عن الخلفية.
- فحص الملفات (MIME حقيقي عبر `finfo`، حجم، أبعاد)، ومعالجة الصور في Queue.
- إعادة حساب كل المجاميع المالية **خادميًا** — لا نثق بأي قيمة مالية مرسلة من العميل (انظر §4).
- التحقق من انتقالات حالة الطلب/الدفع (ممنوع `Delivered → Pending` عشوائيًا).
- حماية من Brute force، وقفل حساب بعد محاولات فاشلة، وLogout لكل الجلسات عند تغيير كلمة المرور.

---

## 2) نموذج البيانات (Data Model)

### 2.1 مخطط العلاقات (ER Diagram)

```mermaid
erDiagram
    users ||--o{ orders : "places (user_id, SET NULL)"
    users ||--o{ reviews : "writes (user_id, SET NULL)"
    users ||--o{ wishlist_items : ""
    users ||--o{ notes : "admin sticky notes"
    users ||--o{ audit_logs : "actor"

    categories ||--o{ products : "category_id (RESTRICT)"
    products ||--o{ product_images : "CASCADE"
    products ||--o{ product_scents : "CASCADE"
    products ||--o{ product_collection : "CASCADE"
    products ||--o{ order_items : "product_id (SET NULL)"
    products ||--o{ reviews : "CASCADE"
    products ||--o{ wishlist_items : "CASCADE"
    collections ||--o{ product_collection : "CASCADE"
    scents ||--o{ product_scents : "CASCADE"

    orders ||--o{ order_items : "CASCADE"
    orders ||--o{ payments : "CASCADE"
    orders ||--o| coupon_redemptions : "one redemption per order"
    orders }o--o| coupons : "coupon_id (SET NULL)"

    coupons ||--o{ coupon_products : "CASCADE"
    coupons ||--o{ coupon_collections : "CASCADE"
    coupons ||--o{ coupon_redemptions : "CASCADE"
```

### 2.2 الجداول

> الترميز: `PK` مفتاح أساسي، `FK` مفتاح أجنبي، `UQ` قيد فريد، `IX` فهرس غير فريد، `CK` شرط CHECK.
> كل الجداول: **InnoDB, utf8mb4_unicode_ci**, مع `created_at`/`updated_at` (Laravel timestamps) ما لم يُذكر خلاف ذلك.

#### `users` — العملاء والأدمن (المصادقة)
| Column | Type | Constraints | ملاحظة |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT | |
| name | VARCHAR(150) | NOT NULL | |
| email | VARCHAR(255) | NOT NULL, **UQ** | يُخزَّن lowercased؛ تطابق case-insensitive بالـ collation |
| password_hash | VARCHAR(255) | NOT NULL | bcrypt/argon2 فقط |
| role | ENUM('customer','admin') | NOT NULL DEFAULT 'customer' | فصل العميل/الأدمن |
| phone | VARCHAR(20) | NULL | |
| email_verified_at | TIMESTAMP | NULL | |
| remember_token | VARCHAR(100) | NULL | Laravel |
| deleted_at | TIMESTAMP | NULL | soft delete |
| created_at / updated_at | TIMESTAMP | NOT NULL | |

- **مرجع الكود:** `UserAccount` + `Customer` + `adminLogin`/`loginCustomer`/`registerCustomer` في `StoreContext.tsx`. جدول `customers` الحالي (الذي فيه `orders` و`spent`) **يُستبدل** — هذه مجاميع محسوبة من جدول `orders` (انظر §9 Denormalization).
- **سبب الدمج في جدول واحد:** متجر لمالك واحد؛ الفصل الحقيقي في الدور + Policies. جدولان منفصلان = Join بلا فائدة + تعقيد مصادقة.

#### `categories` — الفئات (تحل محل `ProductCategory` + `CategoryCardItem`)
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| name | VARCHAR(100) | NOT NULL |
| slug | VARCHAR(120) | NOT NULL, **UQ** (مثل `wax-melts`) |
| copy | VARCHAR(255) | NULL — نص بطاقة الفئة (من `CategoryCardItem.copy`) |
| image | VARCHAR(500) | NULL — مسار صورة البطاقة (Storage خاص) |
| is_archived | BOOLEAN | NOT NULL DEFAULT FALSE — `archived` في الكود |
| display_order | SMALLINT UNSIGNED | NOT NULL DEFAULT 0 |
| timestamps | | |

- **مرجع الكود:** `ProductCategory` (5 فئات ثابتة) + `CategoryCardItem` + `updateCategoryCard` (التي كانت تُعيد تسمية منتجات الفئة يدويًا — مع FK يصبح التعديل سطرًا واحدًا في `categories` وينعكس تلقائيًا).
- **السبب:** القضاء على تكرار اسم الفئة كنص داخل كل منتج (مشكلة 3NF حقيقية في الكود الحالي: `product.category` string).

#### `collections` — المجموعات
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| name | VARCHAR(150) | NOT NULL |
| slug | VARCHAR(180) | NOT NULL, **UQ** |
| type | ENUM('core','seasonal','festival') | NOT NULL |
| description | TEXT | NULL |
| image | VARCHAR(500) | NULL |
| accent | VARCHAR(20) | NULL — لون مميز (`#C9184A`...) |
| is_visible | BOOLEAN | NOT NULL DEFAULT TRUE — `visible` في الكود |
| display_order | SMALLINT UNSIGNED | NOT NULL DEFAULT 0 |
| timestamps | | |

- **مرجع الكود:** `Collection` + `toggleCollectionVisibility`.

#### `products` — المنتجات
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| category_id | BIGINT UNSIGNED | NOT NULL, FK→categories **ON DELETE RESTRICT** |
| name | VARCHAR(150) | NOT NULL |
| slug | VARCHAR(180) | NOT NULL, **UQ** |
| subtitle | VARCHAR(150) | NULL |
| description | TEXT | NULL |
| price | DECIMAL(10,2) | NOT NULL, **CK** `price >= 0` |
| original_price | DECIMAL(10,2) | NULL, **CK** `original_price IS NULL OR original_price >= price` |
| discount_percent | DECIMAL(5,2) | NULL, **CK** `discount_percent BETWEEN 0 AND 100` |
| image | VARCHAR(500) | NULL — الصورة الأساسية (المسار) |
| is_featured | BOOLEAN | NOT NULL DEFAULT FALSE — `featured` في الكود |
| stock_quantity | INT UNSIGNED | NULL — **NULL = منتج غير متتبع المخزون** (مثل السلة الجاهزة غير المحدودة)، رقم = الكمية المتاحة |
| burn_time | VARCHAR(80) | NULL |
| ingredients | TEXT | NULL |
| how_to_use | TEXT | NULL |
| safety | TEXT | NULL |
| notes | JSON | NULL — `{"top":[],"heart":[],"base":[]}` (انظر التبرير في §9) |
| deleted_at | TIMESTAMP | NULL — soft delete للحفاظ على سجل الطلبات |
| timestamps | | |

- **مرجع الكود:** `Product` في `types/index.ts` + `applyProductDiscount`/`removeProductDiscount`.
- **ما حُذف من النموذج الحالي:** `rating` و`reviews` (أرقام محسوبة من جدول `reviews` — انظر §9)، `inStock` boolean (يُستنتج من `stock_quantity`)، `collections: string[]` (علاقة Pivot)، `availableScents` (Pivot).
- **ملاحظة منطق الخصم:** `applyProductDiscount` يحفظ `originalPrice` و`discountPercent` ويغيّر `price`. نفس المنطق يُنقل كما هو إلى Laravel داخل معاملة، والـ DB تفرض أن `original_price >= price` بـ CHECK.

#### `product_images` — معرض صور المنتج
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| product_id | BIGINT UNSIGNED | NOT NULL, FK→products **ON DELETE CASCADE** |
| path | VARCHAR(500) | NOT NULL — مسار في Storage خاص |
| sort_order | SMALLINT UNSIGNED | NOT NULL DEFAULT 0 |
| is_primary | BOOLEAN | NOT NULL DEFAULT FALSE |

- **مرجع الكود:** `Product.images: string[]` + `MultiImageUpload` في الأدمن.
- **السبب:** صور متعددة بترتيب + فصل أمن الملفات. فهرس `(product_id, sort_order)`.

#### `scents` — مكتبة العطور
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| name | VARCHAR(80) | NOT NULL |
| slug | VARCHAR(100) | NOT NULL, **UQ** |
| description | VARCHAR(255) | NULL |
| is_active | BOOLEAN | NOT NULL DEFAULT TRUE — `active` في الكود (`deleteScent` يعطّلها/يفصلها) |
| timestamps | | |

- **مرجع الكود:** `Scent` + `seedScents` (14 عطرًا) + `AdminScents`.

#### `product_scents` — (Pivot) العطور المتاحة لكل منتج
| Column | Type | Constraints |
|---|---|---|
| product_id | BIGINT UNSIGNED | PK(جزء), FK→products **ON DELETE CASCADE** |
| scent_id | BIGINT UNSIGNED | PK(جزء), FK→scents **ON DELETE CASCADE** |
| price_adjustment | DECIMAL(10,2) | NULL — `priceAdjustment` في `ScentVariant` |
| is_available | BOOLEAN | NOT NULL DEFAULT TRUE — `available` |
| image | VARCHAR(500) | NULL |
| display_order | SMALLINT UNSIGNED | NOT NULL DEFAULT 0 |

- **مرجع الكود:** `Product.availableScents: ScentVariant[]` — كانت مصفوفة مدمجة داخل المنتج (تكرار + انتهاك 1NF).

#### `product_collection` — (Pivot) المنتجات في المجموعات
| Column | Type | Constraints |
|---|---|---|
| product_id | BIGINT UNSIGNED | PK(جزء), FK→products **ON DELETE CASCADE** |
| collection_id | BIGINT UNSIGNED | PK(جزء), FK→collections **ON DELETE CASCADE** |
| display_order | SMALLINT UNSIGNED | NOT NULL DEFAULT 0 |

- **مرجع الكود:** `Product.collections: string[]` — كانت أسماء مجموعات كنص داخل المنتج.

#### `governorates` — المحافظات وتكلفة الشحن
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| name_en | VARCHAR(100) | NOT NULL |
| name_ar | VARCHAR(100) | NOT NULL |
| shipping_cost | DECIMAL(10,2) | NOT NULL DEFAULT 0, **CK** `>= 0` |
| is_active | BOOLEAN | NOT NULL DEFAULT TRUE |
| sort_order | SMALLINT UNSIGNED | NOT NULL DEFAULT 0 |

- **مرجع الكود:** `settings.delivery.governorates` (6 محافظات: القاهرة 40، الجيزة 45، الإسكندرية 60...) + `CheckoutForm` يحسب الشحن بقراءة هذه القائمة.
- **السبب:** تكلفة الشحن تُقرأ في كل Checkout وتُعرض في الأدمن؛ إخراجها من JSON إلى جدول يعطي سلامة مرجعية للعناوين ويمنع الأخطاء الإملائية.

#### `orders` — الطلبات
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| order_number | VARCHAR(20) | NOT NULL, **UQ** — `LS-1048` (توليد آمن، انظر أدناه) |
| user_id | BIGINT UNSIGNED | NULL, FK→users **ON DELETE SET NULL** (الطلبات بالضيف مسموحة) |
| status | ENUM('pending','preparing','shipped','delivered','cancelled') | NOT NULL DEFAULT 'pending' — يطابق `OrderStatus` |
| payment_method | ENUM('visa','instapay','vodafone') | NULL |
| payment_status | ENUM('pending','awaiting_proof','verified','failed','refunded') | NOT NULL DEFAULT 'pending' — **حالة دفع منفصلة عن حالة الطلب** (الكود الحالي يخلط بينهما) |
| subtotal | DECIMAL(10,2) | NOT NULL |
| discount_amount | DECIMAL(10,2) | NOT NULL DEFAULT 0 |
| shipping_cost | DECIMAL(10,2) | NOT NULL DEFAULT 0 |
| total | DECIMAL(10,2) | NOT NULL, **CK** `total >= 0` |
| coupon_id | BIGINT UNSIGNED | NULL, FK→coupons **ON DELETE SET NULL** |
| customer_name | VARCHAR(150) | NOT NULL — **Snapshot** |
| customer_email | VARCHAR(255) | NULL — Snapshot |
| customer_phone | VARCHAR(20) | NULL — Snapshot |
| customer_secondary_phone | VARCHAR(20) | NULL — Snapshot |
| governorate_name | VARCHAR(100) | NULL — Snapshot |
| city | VARCHAR(100) | NULL — Snapshot |
| district | VARCHAR(100) | NULL — Snapshot |
| street_address | VARCHAR(255) | NULL — Snapshot |
| notes | TEXT | NULL — `Order.notes` (تعليمات التوصيل) |
| placed_at | TIMESTAMP | NOT NULL DEFAULT CURRENT_TIMESTAMP — `Order.date` |
| timestamps | | |

- **مرجع الكود:** `Order` + `placeOrder()` في `StoreContext.tsx` + `CheckoutForm.handleSubmit`.
- **حل مشكلة حقيقية في الكود:** `placeOrder` يولّد `LS-${Math.floor(1000 + Math.random() * 9000)}` — **رقم عشوائي قابل للتصادم** تحت التزامن. الحل: `order_number` يُولَّد من AUTO_INCREMENT (مثل `LS-` + الرقم المتسلسل) مع قيد UNIQUE. المتسلسل يضمن التفرد حتى مع الطلبات المتزامنة.
- **السبب في الـ Snapshots:** الطلب سجل مالي/قانوني غير قابل للتغيير — يجب أن تبقى الفاتورة مطابقة لما اشتراه العميل حتى لو غيّر العميل بياناته أو حُذف المنتج (راجع §9).

#### `order_items` — عناصر الطلب
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| order_id | BIGINT UNSIGNED | NOT NULL, FK→orders **ON DELETE CASCADE** |
| product_id | BIGINT UNSIGNED | NULL, FK→products **ON DELETE SET NULL** (يحافظ على السجل عند حذف المنتج) |
| product_name | VARCHAR(150) | NOT NULL — Snapshot |
| scent_name | VARCHAR(80) | NULL — Snapshot (من `selectedScent`) |
| unit_price | DECIMAL(10,2) | NOT NULL — السعر وقت الشراء (Snapshot) |
| quantity | SMALLINT UNSIGNED | NOT NULL, **CK** `quantity > 0` |
| line_total | DECIMAL(10,2) | NOT NULL — unit_price × quantity (انظر §10) |
| image_path | VARCHAR(500) | NULL — Snapshot للصورة في الفاتورة |

- **مرجع الكود:** `Order.orderedItems: OrderItemDetail[]` (productId, productName, selectedScent, quantity, unitPrice, image).

#### `payments` — سجلات الدفع
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| order_id | BIGINT UNSIGNED | NOT NULL, FK→orders **ON DELETE CASCADE** |
| method | ENUM('visa','instapay','vodafone') | NOT NULL |
| amount | DECIMAL(10,2) | NOT NULL |
| status | ENUM('pending','awaiting_proof','verified','failed','refunded') | NOT NULL DEFAULT 'pending' |
| proof_path | VARCHAR(500) | NULL — **مسار** سكرين شوت في Storage خاص (ليس Base64) |
| reference | VARCHAR(100) | NULL, **UQ** — مرجع بوابة الدفع (للاستخدام المستقبلي) |
| idempotency_key | VARCHAR(100) | NULL, **UQ** — حماية الـ Webhooks من المعالجة المزدوجة |
| verified_by | BIGINT UNSIGNED | NULL, FK→users (أدمن) — من راجع السكرين شوت |
| verified_at | TIMESTAMP | NULL |
| paid_at | TIMESTAMP | NULL |
| timestamps | | |

- **مرجع الكود:** `Order.paymentMethod` + `Order.paymentScreenshot` + `AdminOrders` (عرض السكرين شوت).
- **سبب الجدول المنفصل:** دورة حياة الدفع (بانتظار إثبات → تم التحقق → مسترجع) مستقلة عن حالة الطلب، وتسمح لاحقًا بإضافة بوابات دفع (Visa Gateway) و Webhooks و Refunds دون لمس جدول الطلبات.

#### `coupons` — أكواد الخصم
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| code | VARCHAR(50) | NOT NULL, **UQ** |
| type | ENUM('percentage','fixed') | NOT NULL |
| value | DECIMAL(10,2) | NOT NULL, **CK** `value > 0` (نسبة % أو مبلغ) |
| expires_at | DATE | NULL |
| usage_limit | INT UNSIGNED | NULL — NULL = غير محدود |
| used_count | INT UNSIGNED | NOT NULL DEFAULT 0 — عداد مع تحديث ذرّي (انظر §5) |
| min_order | DECIMAL(10,2) | NULL, **CK** `min_order >= 0` |
| applies_to | ENUM('all','products','collections') | NOT NULL DEFAULT 'all' |
| is_active | BOOLEAN | NOT NULL DEFAULT TRUE — `active` |
| timestamps | | |

- **مرجع الكود:** `Discount` + `AdminDiscounts` + `CheckoutForm.applyDiscount` + `placeOrder` (الذي كان يزيد `usedCount`).

#### `coupon_products` / `coupon_collections` — (Pivot) نطاق الكوبون
- `coupon_products(coupon_id PK/FK CASCADE, product_id PK/FK CASCADE)`
- `coupon_collections(coupon_id PK/FK CASCADE, collection_id PK/FK CASCADE)`
- **مرجع الكود:** `Discount.productIds: number[]` / `Discount.collectionIds: string[]` — كانت مصفوفات (تكرار وانتهاك 1NF).

#### `coupon_redemptions` — سجل استهلاك الكوبونات
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| coupon_id | BIGINT UNSIGNED | NOT NULL, FK→coupons **ON DELETE CASCADE** |
| order_id | BIGINT UNSIGNED | NOT NULL, FK→orders **ON DELETE CASCADE**, **UQ** — كوبون واحد لكل طلب |
| user_id | BIGINT UNSIGNED | NULL, FK→users **ON DELETE SET NULL** |
| amount_applied | DECIMAL(10,2) | NOT NULL — المبلغ الفعلي المخفَّض |
| used_at | TIMESTAMP | NOT NULL DEFAULT CURRENT_TIMESTAMP |

- **سبب الجدول:** الكود الحالي يكتفي بـ `usedCount++` — تحت التزامن هذا يسمح بتجاوز `usage_limit` (اقرأ §5). السجل يوفر: منع إعادة استخدام الكوبون على نفس الطلب (UNIQUE)، تدقيقًا كاملًا، وإعادة بناء `used_count` عند أي شك.
- **اختياري (مُوصى به للحد من الإساءة):** `UNIQUE(coupon_id, user_id)` — مرة واحدة لكل مستخدم مسجل. ملاحظة: MySQL يسمح بتكرار NULL في القيد الفريد، فيبقى ضيوف الشّراء غير مشمولين به.

#### `reviews` — تقييمات العملاء
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| product_id | BIGINT UNSIGNED | NOT NULL, FK→products **ON DELETE CASCADE** |
| user_id | BIGINT UNSIGNED | NULL, FK→users **ON DELETE SET NULL** |
| author_name | VARCHAR(150) | NOT NULL — Snapshot (يُملأ من الاسم وقت الكتابة) |
| rating | TINYINT UNSIGNED | NOT NULL, **CK** `rating BETWEEN 1 AND 5` |
| body | TEXT | NOT NULL |
| status | ENUM('pending','approved','hidden') | NOT NULL DEFAULT 'pending' — يطابق `ReviewStatus` |
| timestamps | | |

- **مرجع الكود:** `Review` + `addReview` (يُنشئ بحالة `Pending`) + `updateReviewStatus`.
- **قيد إضافي:** `UNIQUE(user_id, product_id)` — تقييم واحد لكل مستخدم لكل منتج (يمنع الـ spam بالتكرار؛ يسري على المسجلين فقط).

#### `wishlist_items` — قائمة الأمنيات
| Column | Type | Constraints |
|---|---|---|
| user_id | BIGINT UNSIGNED | PK(جزء), FK→users **ON DELETE CASCADE** |
| product_id | BIGINT UNSIGNED | PK(جزء), FK→products **ON DELETE CASCADE** |
| created_at | TIMESTAMP | NOT NULL DEFAULT CURRENT_TIMESTAMP |

- **مرجع الكود:** `wishlist: number[]` في `localStorage` — كانت بلا هوية مستخدم. مع وجود حسابات حقيقية، الأمنيات يجب أن تتبع الحساب عبر الأجهزة.

#### `notes` — الملاحظات اللاصقة (الأدمن)
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| title | VARCHAR(150) | NOT NULL |
| description | TEXT | NULL |
| color | ENUM('yellow','pink','green','blue','purple') | NOT NULL DEFAULT 'yellow' — يطابق `NoteColor` |
| is_pinned | BOOLEAN | NOT NULL DEFAULT FALSE |
| is_archived | BOOLEAN | NOT NULL DEFAULT FALSE |
| created_by | BIGINT UNSIGNED | NULL, FK→users **ON DELETE SET NULL** |
| timestamps | | |

- **مرجع الكود:** `Note` + `AdminNotes`.

#### `faqs` — الأسئلة الشائعة
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| title_en | VARCHAR(150) | NOT NULL |
| title_ar | VARCHAR(150) | NOT NULL |
| steps_en | JSON | NOT NULL — قائمة نصوص |
| steps_ar | JSON | NOT NULL |
| icon | ENUM('flame','sparkles','help') | NULL |
| display_order | SMALLINT UNSIGNED | NOT NULL DEFAULT 0 — يُعاد ترقيمه 1..N كما في `renumberFaqs` |
| is_visible | BOOLEAN | NOT NULL DEFAULT TRUE |
| timestamps | | |

- **مرجع الكود:** `FAQItem` + `AdminFaqs` + `moveFaq`.

#### `settings` — إعدادات المتجر (Key-Value)
| Column | Type | Constraints |
|---|---|---|
| key | VARCHAR(50) | **PK** — `contact`، `payment`، `homepage`، `policies`، `delivery` |
| value | JSON | NOT NULL |
| updated_at | TIMESTAMP | NOT NULL |

- **مرجع الكود:** `StoreSettings` — contact (هاتف/واتساب/سوشيال)، payment (تفعيل Visa/InstaPay/Vodafone)، homepage (heading/description)، policies الأربع، delivery (defaultShippingCost, freeShippingAbove). **استثناء:** `governorates` خرجت إلى جدول مستقل لأنها تُستخدَم في حسابات الشحن والمراجع.
- **التوافق:** `normalizeSettings` في الكود يدمج الإعدادات القديمة مع الافتراضي — نفس الفكرة تُنفَّذ في Laravel عند القراءة (merge مع defaults).

#### `audit_logs` — سجل التدقيق
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| actor_id | BIGINT UNSIGNED | NULL, FK→users **ON DELETE SET NULL** |
| actor_role | ENUM('admin','customer','system') | NOT NULL DEFAULT 'system' |
| action | VARCHAR(50) | NOT NULL — `order.status_changed`, `product.price_updated`, `coupon.used`, `admin.login` ... |
| entity_type | VARCHAR(50) | NOT NULL — `order`, `product`, `coupon`, `settings` ... |
| entity_id | BIGINT UNSIGNED | NULL |
| before_data | JSON | NULL — لقطة الحالة قبل |
| after_data | JSON | NULL — لقطة الحالة بعد |
| ip_address | VARCHAR(45) | NULL |
| user_agent | VARCHAR(255) | NULL |
| created_at | TIMESTAMP | NOT NULL DEFAULT CURRENT_TIMESTAMP |

- **السبب:** انظر §11 (Auditability).

---

## 3) العمليات المالية ونزاهة البيانات (FINANCIAL OPERATIONS & DATA INTEGRITY)

### 3.1 تحليل العمليات المالية في الكود الحالي

| العملية | الكود الحالي | المشكلة | الحل في التصميم |
|---|---|---|---|
| **إنشاء الطلب** | `placeOrder()` — توليد رقم عشوائي، حساب `total` من العميل | رقم عشوائي قابل للتصادم؛ المجاميع من العميل قابلة للتلاعب؛ لا معاملة — لو فشل جزء تبقى حالة جزئية | رقم متسلسل فريد؛ إعادة حساب كل القيم **خادميًا**؛ معاملة واحدة (انظر 3.2) |
| **إنشاء الدفع** | لا يوجد كيان دفع منفصل — `paymentMethod` و`paymentScreenshot` (Base64) على الطلب | لا دورة حياة للدفع؛ السكرين شوت في localStorage | جدول `payments` + مسار ملف خاص + حالة دفع مستقلة |
| **تغيير حالة الدفع** | لا يوجد — الحالة الوحيدة هي `Order.status` | خلط بين حالة الطلب وحالة الدفع؛ لا تدقيق | `payment_status` منفصل + انتقالات مُتحقق منها + Audit |
| **استخدام الكوبون** | `usedCount++` غير ذرّي داخل `setDiscounts` | **Race condition**: طلبان متزامنان يقرآن نفس `usedCount` ويتجاوزان `usage_limit` | زيادة ذرّية مشروطة داخل المعاملة + `coupon_redemptions` |
| **حساب الشحن** | `CheckoutForm`: سعر المحافظة أو `defaultShippingCost`؛ مجاني إذا `cartTotal >= freeShippingAbove` | القيم من إعدادات العميل-side؛ لا مصدر موثوق | قراءة `governorates.shipping_cost` و`settings` **من الخادم** وقت الطلب |
| **إجماليات الطلب** | `grandTotal = max(0, cartTotal − discount + shipping)` محسوبة في المتصفح | أي عميل معدَّل يمكنه تغييرها | إعادة حساب كاملة خادميًا من أسعار DB المقفلة (انظر 3.3) |
| **الخصومات على المنتجات** | `applyProductDiscount` يحفظ `originalPrice` + `discountPercent` ويعدّل `price` | لا سجل بالتغيير؛ لا تدقيق | معاملة + `audit_logs` + CHECK `original_price >= price` |
| **المخزون** | `inStock: boolean` فقط — لا كمية | لا يمكن منع البيع الزائد (oversell) | `stock_quantity` + خصم ذرّي مشروط (انظر §5) |
| **العميل** | تحديث `orders`/`spent` يدويًا في `customers` | مجاميع يدوية قابلة للانحراف | تُحسب من `orders` (لا جدول مجاميع) |

### 3.2 Database Transactions — ما يجب أن يكون Atomic

**القاعدة:** أي عملية تكتب أكثر من صف/جدول وترتبط بالمال يجب أن تكون داخل `DB::transaction()` واحدة. إذا فشل أي جزء → **ROLLBACK** كامل، ولا حالة جزئية أبدًا.

#### المعاملة الحرجة رقم 1: Checkout (إنشاء الطلب كاملًا)

```text
BEGIN TRANSACTION
   │
   ├─ 1) SELECT ... FROM products WHERE id IN (...) FOR UPDATE
   │       └─ قفل صفوف المنتجات (قراءة السعر والمخزون بشكل متسق — يمنع تغيير
   │          السعر أو نفاد المخزون أثناء المعاملة)
   │
   ├─ 2) UPDATE products SET stock_quantity = stock_quantity - :qty
   │        WHERE id = :id AND (stock_quantity IS NULL OR stock_quantity >= :qty)
   │       └─ تحديث ذرّي مشروط (compare-and-set). إذا ROW_COUNT() = 0
   │          → مخزون غير كافٍ → ROLLBACK + رسالة للعميل
   │
   ├─ 3) SELECT ... FROM coupons WHERE code = :code AND is_active = 1 FOR UPDATE
   │       └─ تحقق: انتهاء الصلاحية، min_order، نطاق التطبيق (يُعاد حسابه خادميًا)
   │
   ├─ 4) UPDATE coupons SET used_count = used_count + 1
   │        WHERE id = :id AND (usage_limit IS NULL OR used_count < usage_limit)
   │       └─ استهلاك ذرّي مشروط. إذا ROW_COUNT() = 0 → انتهى الحد → ROLLBACK
   │
   ├─ 5) INSERT INTO orders (order_number, status, totals المحسوبة خادميًا, snapshots ...)
   │
   ├─ 6) INSERT INTO order_items (لكل عنصر: snapshots + unit_price + line_total)
   │
   ├─ 7) INSERT INTO payments (method, amount, status='awaiting_proof', proof_path, idempotency_key)
   │
   ├─ 8) INSERT INTO coupon_redemptions (coupon_id, order_id, user_id, amount_applied)
   │       └─ لو انتهك UNIQUE(order_id) → معاملة مكررة → ROLLBACK (منع التكرار)
   │
   ├─ 9) INSERT INTO audit_logs (action='order.created', entity_type='order', ...)
   │
COMMIT   ← أي فشل في أي خطوة = ROLLBACK شامل، لا طلب بلا عناصر، لا كوبون
            مستهلك بلا طلب، لا مخزون منقوص بلا طلب.
```

#### المعاملة الحرجة رقم 2: تغيير حالة الطلب أو الدفع (من الأدمن)

```text
BEGIN TRANSACTION
   ├─ تحقق خادمي من انتقال الحالة المسموح (مثلًا: pending → preparing → shipped → delivered؛
   │  لا قفزات عشوائية، ولا تغيير بعد cancelled)
   ├─ UPDATE orders SET status = :new WHERE id = :id
   ├─ INSERT INTO audit_logs (action='order.status_changed', before/after JSON)
COMMIT
   └─ (بعد الالتزام) dispatch Queue Job لإشعار العميل بالبريد — خارج المعاملة
```

#### المعاملة الحرجة رقم 3: تغيير سعر/خصم منتج (من الأدمن)

```text
BEGIN TRANSACTION
   ├─ UPDATE products SET price, original_price, discount_percent WHERE id = :id
   ├─ INSERT INTO audit_logs (action='product.price_updated', before/after JSON)
COMMIT
```

> **ممنوع:** وضع أي من العمليات أعلاه في Queue. **الـ Queue لا تحل محل Transaction** — العمليات المالية تُنفَّذ متزامنة (Synchronous) داخل معاملة، والـ Queue للـ side-effects فقط (انظر §6).

### 3.3 قواعد الحسابات (تُنفَّذ خادميًا دائمًا — لا تُثق بأرقام العميل)

- **`subtotal`** = Σ (`unit_price` × `quantity`) — حيث `unit_price` هو **سعر المنتج الحالي من DB** (بعد الخصم) وقت القفل.
- **`discount`**:
  - نسبة مئوية: `round(subtotal × value / 100, 2, PHP_ROUND_HALF_UP)`.
  - مبلغ ثابت: `min(value, subtotal)` (لا يجوز أن يتجاوز الخصم قيمة الطلب — الكود الحالي يطبّق `Math.min`).
- **`shipping`**: `governorates.shipping_cost` للمحافظة المختارة، أو `defaultShippingCost`، أو **0** إذا `subtotal >= freeShippingAbove`. *(قرار: مقياس الشحن المجاني = subtotal قبل الخصم — مطابق للكود الحالي `cartTotal`، مع توثيقه في السطور.)*
- **`total`** = `max(0, subtotal − discount + shipping)` — يحاكي `Math.max(0, ...)` في الكود.
- **الفاتورة** (`Invoice.tsx`): تُبنى من `order_items` و`discount_amount` و`shipping_cost` **المخزنة** — لا إعادة حساب من أسعار اليوم (السعر قد يتغير بعد الشراء).

---

## 4) التزامن والـ Race Conditions (CONCURRENCY)

| السيناريو | الخطر | الحل | لماذا هذا الحل تحديدًا |
|---|---|---|---|
| **شراء آخر قطعة من منتج في نفس اللحظة** | بيع زائد (oversell) | معاملة + `UPDATE ... SET stock_quantity = stock_quantity - :q WHERE id = :id AND stock_quantity >= :q`، وفحص `ROW_COUNT()` | التحديث الشرطي (compare-and-set) **ذرّي في MySQL** — لا يحتاج قفلًا إضافيًا للتحقق، ويمنع النقصان تحت الصفر. قراءة `SELECT ... FOR UPDATE` نستخدمها داخل المعاملة عندما نحتاج قراءة السعر ثم الكتابة (read-modify-write) بشكل متسق. |
| **استخدام نفس الكوبون في نفس الوقت** | تجاوز `usage_limit` | `UPDATE coupons SET used_count = used_count + 1 WHERE id = :id AND (usage_limit IS NULL OR used_count < usage_limit)` داخل المعاملة + `UNIQUE(coupon_redemptions.order_id)` | الزيادة الذرّية المشروطة تمنع التجاوز؛ والقيد الفريد يمنع معالجة مزدوجة حتى لو وصل طلبان. |
| **تحديث نفس الطلب من أكثر من Admin** | فقدان تحديث (lost update) | معاملة لكل تغيير + `audit_logs` (before/after) + تحقق خادمي من انتقالات الحالة | متجر لمالك واحد → احتمال تصادم الأدمن ضئيل؛ السجل + التحقق من الانتقالات يكفيان. **قفل تفاؤلي (version column)** نضيفه فقط إذا ظهرت حالات "تعديلان متزامنان فعليًا" — لا نضيفه استباقيًا (بلا سبب). |
| **Webhook / Callback لبوابة الدفع (مستقبلي)** | معالجة نفس الدفعة مرتين | `payments.idempotency_key UNIQUE` + معالجة داخل معاملة (لو فشل INSERT للقيد الفريد → أعد النجاح دون معالجة مزدوجة) | القيد الفريد هو الضامن الوحيد الموثوق تحت التزامن. |
| **نقرتان على "Place Order"** | طلبان لنفس السلة | منع مزدوج في الواجهة + **معاملة واحدة** + `order_number` فريد (المتسلسل يضمن عدم التكرار) + (اختياري) Checkout Token لمرة واحدة في الجلسة | المتسلسل + المعاملة يجعلان التكرار مستحيلًا على مستوى DB. |
| **تسجيل حسابين بنفس الإيميل** | تكرار | `UNIQUE(users.email)` | القيد الفريد هو الحماية الوحيدة الفعالة ضد الـ race على مستوى الإدراج. |
| **مراجعتان لنفس المنتج من نفس المستخدم** | تكرار تقييمات | `UNIQUE(reviews.user_id, product_id)` | نفس المبدأ. |
| **إضافة/إزالة من الأمنيات** | تكرار صفوف | `UNIQUE(wishlist_items.user_id, product_id)` + `INSERT ... ON DUPLICATE KEY` / `delete` | قيد فريد بسيط. |

**متى لا نستخدم Locking:** لا `SELECT FOR UPDATE` على جداول صغيرة للقراءة فقط (الفئات، الإعدادات، المحافظات) — قراءات متزامنة لا تحتاج أقفالًا. لا قفل تفاؤلي للطلبات حاليًا (انظر أعلاه). لا أقفال على مستوى الجدول.

---

## 5) QUEUES — متزامن vs غير متزامن

**القاعدة الأساسية:**
- **Synchronous (داخل المعاملة):** كل ما يمس المال/الطلب/المخزون/الكوبون — لأن الفشل يجب أن يلغي كل شيء فورًا.
- **Asynchronous (Queue):** كل side-effect لا يمس سلامة البيانات — لأن إخفاقه لا يجب أن يُفشل الطلب، ولا يجب أن يجعل المستخدم ينتظر.

| العملية | التصنيف | السبب |
|---|---|---|
| إنشاء الطلب + عناصره + الدفع + استهلاك الكوبون + خصم المخزون | **Sync (Transaction)** | نزاهة مالية؛ أي فشل = ROLLBACK كامل. |
| تغيير حالة الطلب/الدفع | **Sync (Transaction)** + Audit | القرار محوري للبيانات؛ يُسجَّل فورًا. |
| استهلاك الكوبون | **Sync** | جزء من معاملة الطلب (انظر أعلاه). |
| تغيير سعر/خصم منتج | **Sync (Transaction)** + Audit | قرار تجاري يجب أن يُطبَّق ويُسجَّل فورًا. |
| بريد تأكيد الطلب | **Queue** | لا يمس المال؛ تأخيره لا يكسر شيئًا؛ لا نجعل المستخدم ينتظر SMTP. |
| بريد تحديث حالة الشحن | **Queue** | نفسه. |
| معالجة الصور (Resize/Optimize/Thumbnail) | **Queue** | عمل ثقيل؛ الرفع يُحفظ فورًا والتحسين لاحقًا. |
| توليد PDF الفاتورة (إن نُقل خادميًا) | **Queue** | ثقيل وغير حرج للوقت. |
| النشرة البريدية للعملاء | **Queue** | آلاف الرسائل؛ معالجة جماعية. |
| إشعار الأدمن بانخفاض المخزون | **Queue** | تنبيه غير حرج. |
| **لا يجوز أبدًا:** نقل أي خطوة من معاملة الطلب (المخزون، الكوبون، إنشاء الدفع) إلى Queue | — | الفشل المتأخر يترك حالة غير متسقة ولا يمكن ROLLBACK بعدها. |

---

## 6) أداء قاعدة البيانات (DATABASE PERFORMANCE)

### 6.1 Query patterns الحقيقية من الكود

| الصفحة / المكوّن | الاستعلام الحالي (المكافئ في DB) | التكرار |
|---|---|---|
| الرئيسية | منتجات `featured`؛ الفئات؛ المجموعات | منخفض |
| المتجر `/shop` | تصفية بـ category + بحث LIKE + فرز بالسعر (`useFilteredProducts`) | **مرتفع** |
| صفحة المنتج | `WHERE slug = ?` | مرتفع |
| Checkout | أسعار/Mخزون المنتجات + قراءة كوبون + قراءة محافظة | مرتفع (لكن قصير) |
| أدمن المنتجات | بحث LIKE في name/category/subtitle/collections + قائمة | متوسط |
| أدمن الطلبات | بحث بـ id/customer/email/city/governorate + فرز حسب الحالة | متوسط |
| لوحة التحكم | `SUM(total)`, `COUNT(*)` حسب status + آخر 5 طلبات | متوسط |
| حساب العميل | طلباته `WHERE user_id = ? ORDER BY placed_at DESC` | منخفض |
| تقييمات المنتج | `WHERE product_id = ? AND status = 'approved'` | مرتفع |

**استنتاجات الأداء:**
- المتجر صغير (عشرات/مئات المنتجات) → LIKE على نصوص قليلة مقبول تمامًا؛ **FULLTEXT** على `products(name, subtitle, description)` خيار Phase-2 عند نمو الكتالوج.
- كل القوائم في الأدمن يجب أن تكون **Pagination** (`LIMIT/OFFSET` أو Cursor على `id DESC` للطلبات) — الكود الحالي يعرض كل شيء (خطر عند النمو).
- مقاييس لوحة التحكم هي **قراءات تجميعية** — مرشحة لـ **Caching** (Redis/Query Cache) مع إبطال عند تغيير حالة طلب.

### 6.2 ما لم نضعه عمدًا
- لا أعمدة `rating`/`review_count` على المنتجات (تُحسب — انظر §9).
- لا `is_active` على المنتجات (الحالة الحالية "In Stock/Out of Stock" تُشتق من `stock_quantity`؛ لا يوجد Publish/Unpublish في الكود الحالي).
- لا فهرس على `is_featured` (انتقائية منخفضة — عدد قليل من المميزين؛ MySQL سيتجاهله).
- لا فهرس على `payments.status` (عدد المدفوعات صغير والوصول عبر `order_id`).
- لا جداول Cart / Addresses / SKU / Roles (انظر §12).

---

## 7) استراتيجية الـ Indexes

> **القاعدة:** لا فهرس لكل عمود. كل فهرس أدناه مرتبط باستعلام حقيقي في الكود. فهارس `PRIMARY KEY` والـ Foreign Keys (التي تُنشئها InnoDB تلقائيًا) مذكورة للاكتمال.

### 7.1 المفاتيح الأساسية (Clustered PK — تلقائية)
| Index | Columns | Type | Reason | Expected Query |
|---|---|---|---|---|
| PK لكل جدول | `id` | PK, AUTO_INCREMENT | مفتاح التجميع والنظام الزمني | `WHERE id = ?` — كل عمليات الوصول المباشر |

### 7.2 القيود الفريدة (UNIQUE)
| Index | Columns | Type | Reason | Expected Query |
|---|---|---|---|---|
| UQ users.email | `email` | UNIQUE | منع تكرار الحسابات + بحث تسجيل الدخول | `SELECT * FROM users WHERE email = ?` (Login) |
| UQ products.slug | `slug` | UNIQUE | روابط SEO لا تتكرر | `SELECT * FROM products WHERE slug = ?` (صفحة المنتج) |
| UQ categories.slug | `slug` | UNIQUE | روابط الفئات | `SELECT * FROM categories WHERE slug = ?` |
| UQ collections.slug | `slug` | UNIQUE | روابط المجموعات | `SELECT * FROM collections WHERE slug = ?` |
| UQ scents.slug | `slug` | UNIQUE | مكتبة عطور فريدة | `WHERE slug = ?` |
| UQ orders.order_number | `order_number` | UNIQUE | رقم طلب فريد (يحل مشكلة الرقم العشوائي) | `WHERE order_number = 'LS-1048'` (بحث الأدمن/العميل) |
| UQ coupons.code | `code` | UNIQUE | كود خصم فريد | `WHERE code = ? AND is_active = 1` (Checkout) |
| UQ coupon_redemptions.order_id | `order_id` | UNIQUE | كوبون واحد لكل طلب — منع إعادة الاستخدام | فحص داخل معاملة الطلب |
| UQ payments.reference | `reference` | UNIQUE | تفرد مرجع بوابة الدفع (مستقبلي) | Webhook lookup |
| UQ payments.idempotency_key | `idempotency_key` | UNIQUE | منع المعالجة المزدوجة للـ Webhooks | Webhook lookup |
| UQ reviews.(user_id, product_id) | `user_id, product_id` | UNIQUE | تقييم واحد لكل مستخدم/منتج | فحص عند الإدراج |
| UQ wishlist_items.(user_id, product_id) | `user_id, product_id` | UNIQUE (PK مركّب) | لا تكرار في الأمنيات | `INSERT ... ON DUPLICATE` |

### 7.3 فهارس العلاقات (FK — تُنشأ تلقائيًا في InnoDB)
| Index | Columns | Reason | Expected Query |
|---|---|---|---|
| products.category_id | `category_id` | تصفية المتجر بالفئة | `WHERE category_id = ?` |
| order_items.order_id | `order_id` | تحميل عناصر الطلب | `SELECT * FROM order_items WHERE order_id = ?` |
| order_items.product_id | `product_id` | سلامة ON DELETE SET NULL + تحليلات | Join مع products |
| payments.order_id | `order_id` | دفع الطلب | `WHERE order_id = ?` |
| coupon_products.coupon_id / product_id | — | Pivot | Join نطاق الكوبون |
| coupon_collections.coupon_id / collection_id | — | Pivot | Join نطاق الكوبون |
| coupon_redemptions.coupon_id | `coupon_id` | سجل استهلاك الكوبون | `WHERE coupon_id = ?` |
| product_collection.product_id / collection_id | — | Pivot | صفحات المجموعات |
| product_scents.product_id / scent_id | — | Pivot | عطور المنتج |
| reviews.product_id | `product_id` | تقييمات المنتج (يغطيه المركّب أدناه) | انظر 7.4 |
| audit_logs.actor_id | `actor_id` | سجل أفعال الأدمن | `WHERE actor_id = ?` |

### 7.4 الفهارس غير الفريدة (الاستخدام الفعلي)
| Index | Columns | Type | Reason | Expected Query |
|---|---|---|---|---|
| products.category_price | `category_id, price` | Composite (BTREE) | تصفية المتجر بالفئة مع فرز بالسعر (صعودًا/نزولًا) — يخدم `useFilteredProducts` | `WHERE category_id = ? ORDER BY price ASC/DESC` |
| orders.status_placed | `status, placed_at` | Composite | قائمة طلبات الأدمن حسب الحالة مع ترتيب زمني | `WHERE status = 'pending' ORDER BY placed_at DESC LIMIT 20` |
| orders.user_id | `user_id` | FK (تلقائي) | سجل طلبات العميل | `WHERE user_id = ? ORDER BY placed_at DESC` |
| reviews.product_status | `product_id, status` | Composite | تقييمات المنتج المعتمدة فقط (صفحة المنتج) | `WHERE product_id = ? AND status = 'approved' ORDER BY created_at DESC` |
| reviews.status | `status` | Single | قائمة مراجعات الأدمن (Pending/Approved/Hidden) | `WHERE status = 'pending'` |
| audit_logs.entity | `entity_type, entity_id` | Composite | سجل تغييرات كيان معين | `WHERE entity_type = 'order' AND entity_id = ?` |
| audit_logs.created_at | `created_at` | Single | الاستعلامات الزمنية | `WHERE created_at BETWEEN ? AND ?` |
| audit_logs.action | `action` | Single | تصفية بنوع العملية | `WHERE action = 'order.status_changed'` |

**لماذا لا فهارس إضافية:**
- `orders` "آخر 5 طلبات" في لوحة التحكم: يستخدم **PK `id`** (متسلسل ≈ زمني) — لا حاجة لفهرس `placed_at` منفصل.
- `coupons`: فحص الكوبون يبدأ بـ `code` (UNIQUE) ثم يُفلتر صف واحد — لا حاجة لمركّب مع `is_active`.
- البحث النصي: LIKE على بضعة مئات من المنتجات — لا فهرس؛ FULLTEXT لاحقًا عند الحاجة (Phase-2).
- جداول صغيرة (governorates, categories, collections, scents, notes, faqs, settings): PK فقط.

---

## 8) التطبيع (NORMALIZATION)

### 8.1 مراجعة 1NF / 2NF / 3NF على الكود الحالي

| الشكل | المشكلة في الكود الحالي | الإصلاح في التصميم |
|---|---|---|
| **1NF** (لا مجموعات متكررة) | `Product.images: string[]` — مصفوفة | `product_images` |
| | `Product.availableScents: ScentVariant[]` — مصفوفة كائنات | `product_scents` (Pivot) |
| | `Product.collections: string[]` — مصفوفة أسماء | `product_collection` (Pivot) |
| | `Discount.productIds/collectionIds: number[]/string[]` | `coupon_products` / `coupon_collections` |
| | `Order.orderedItems` — مصفوفة كائنات | `order_items` |
| **2NF** (لا اعتماد جزئي على مفتاح مركّب) | Pivots المقترحة تحمل فقط حقول خاصة بالعلاقة (price_adjustment, display_order, is_available) — **متوافقة** | — |
| **3NF** (لا اعتماد انتقالي) | `Product.category` اسم الفئة **مكرر داخل كل منتج** — أبرز انتهاك | `category_id` FK |
| | `Product.rating/reviews` أرقام محسوبة من التقييمات | تُحذف من المنتج وتُحسب (انظر 8.2) |
| | `Customer.orders/spent` مجاميع محسوبة | تُحذف وتُحسب من `orders` |

**استثناءان من 1NF — JSON مبرَّر (وليست Denormalization عشوائية):**
1. `products.notes` (top/heart/base) — بيانات **عرض فقط**، لا تُفلتر ولا تُفرز ولا تُبحث؛ جدول فرعي = Join بلا أي فائدة استعلامية.
2. `faqs.steps_en/steps_ar` — قوائم عرض ثنائية اللغة؛ نفس المنطق.
> المعيار الذي نطبقه: **JSON مقبول إذا كان الحقل كتلة عرض غير قابلة للاستعلام**؛ أي حقل يُفلتر/يُفرز/يُبحث → عمود أو جدول.

### 8.2 الـ Denormalization المقترحة (بشكل صريح)

#### D1 — Snapshots الطلب (الأسماء والعناوين والأسعار داخل `orders`/`order_items`)
1. **لماذا؟** الطلب سجل مالي/قانوني؛ العميل قد يعدّل بياناته أو يُحذف حسابه، والمنتج قد يُحذف أو يتغير سعره — الفاتورة يجب أن تبقى مطابقة للشراء الأصلي (متطلب `Invoice.tsx` و `AdminOrders`).
2. **ما المشكلة التي تحل؟** فقدان التاريخ المالي عند تغيير البيانات المرجعية (customer/product)، وتكرار إعادة بناء الفاتورة من بيانات "اليوم".
3. **تكلفة الـ duplication؟** أعمدة إضافية لكل طلب/عنصر (مساحة رخيصة)، وإمكانية تناقض مع الجداول المرجعية.
4. **كيف نحافظ على consistency؟** تُكتب **مرة واحدة داخل معاملة الإنشاء** من بيانات DB وقتها، ولا تُحدَّث أبدًا (ما عدا تصحيحًا يدويًا موثقًا). الجداول المرجعية تبقى للتصفح/العرض، والـ Snapshots للتاريخ.

#### D2 — `coupons.used_count` (عداد)
1. **لماذا؟** قراءة `COUNT(*)` من `coupon_redemptions` في كل Checkout مكلفة وغير ضرورية.
2. **المشكلة التي تحل؟** تسريع فحص الكوبون (الاستعلام الأكثر تكرارًا في التدفق المالي).
3. **التكلفة؟** إمكانية انحراف العداد عن السجل الحقيقي.
4. **الـ consistency؟** يُزاد **ذرّيًا في نفس معاملة الطلب** مع إدراج `coupon_redemptions`؛ وقابل لإعادة البناء من الجدول عند أي شك (`recompute`).

#### D3 — `orders.total` / `order_items.line_total` (مجاميع مخزنة)
1. **لماذا؟** لوحة التحكم تجمع `SUM(total)` و`COUNT` — حسابها في كل قراءة = Join + ضرب لكل عنصر.
2. **المشكلة التي تحل؟** سرعة لوحة التحكم وقوائم الطلبات (Query pattern حقيقي في `AdminDashboard`).
3. **التكلفة؟** تكرار لحساب قابل للاشتقاق (unit_price × quantity)؛ خطر تناقض إذا تغيّر أحدهما.
4. **الـ consistency؟** تُحسب مرة واحدة داخل معاملة الإنشاء من قيم مخزنة (`line_total = unit_price × quantity`)، وأي تعديل لاحق على عنصر (نادر جدًا) يمر عبر نفس المعاملة ويعيد حساب `total`.

#### D4 — (مؤجل، غير معتمد الآن) `products.rating_cache` / `review_count`
1. **لماذا الآن؟** الكتالوج صغير (عشرات المنتجات)؛ `AVG(rating) ... WHERE status='approved' GROUP BY product_id` يستخدم فهرس `(product_id, status)` ويكفي.
2. **المشكلة التي ستحل لاحقًا؟** N+1/Join على كل بطاقة منتج عند نمو الكتالوج لمئات الآلاف من التقييمات.
3. **التكلفة؟** عمودان + منطق تحديث عند كل موافقة/إخفاء/حذف مراجعة.
4. **الـ consistency؟** عند اعتمادها: تُحدَّث داخل نفس معاملة تغيير حالة المراجعة.
> **القرار:** لا نضيفها الآن — Correctness أولًا، وبلا دليل أداء حالي من Query patterns.

---

## 9) المال والأرقام (MONEY & NUMERIC DATA)

### 9.1 الأنواع

| القيمة | النوع | السبب |
|---|---|---|
| كل الأسعار (`price`, `original_price`) | **DECIMAL(10,2)** | يدعم حتى 99,999,999.99 — أكثر من كافٍ لمتجر مصري؛ **ممنوع FLOAT/DOUBLE** (أخطاء تقريب ثنائية) |
| `discount_percent` (منتج) و`coupons.value` (نسبة) | **DECIMAL(5,2)** | 0–100% بدقة خانتين |
| الشحن (`governorates.shipping_cost`, `orders.shipping_cost`) | **DECIMAL(10,2)** | |
| `coupons.min_order` | **DECIMAL(10,2)** | |
| الإجماليات (`subtotal`, `discount_amount`, `total`, `line_total`, `amount_applied`) | **DECIMAL(10,2)** | |
| `price_adjustment` (عطر) | **DECIMAL(10,2)** | |
| الكميات (`quantity`, `stock_quantity`) | INT UNSIGNED / SMALLINT UNSIGNED | أعداد صحيحة فقط |
| `rating` (مراجعة) | TINYINT UNSIGNED | 1–5 |

- العملة: **EGP (الجنيه المصري)** — الكود الحالي يعرض `USD` في `formatCurrency` (خطأ/قرار يجب تصحيحه في الإنتاج). تُخزَّن الأرقام بلا رمز عملة؛ رمز العملة في `settings` (`currency: "EGP"`).

### 9.2 قواعد الحساب والتقريب (لا مشاكل Rounding)

1. **نحسب بالقروش (أعداد صحيحة):** اضرب كل مبلغ في 100 داخليًا في Laravel (أو استخدم `bcmath`)، وقم بكل العمليات على أعداد صحيحة، ثم اقسم على 100 عند التخزين/العرض.
2. **تقريب HALF_UP مرة واحدة فقط** في آخر خطوة لكل قيمة — لا تقريب تدريجي متكرر.
3. أمثلة:
   - `line_total = unit_price × quantity` — دقيق تمامًا (ضرب عدد صحيح).
   - `discount% = round(subtotal_piasters × value / 100, 0, HALF_UP)` ثم إلى EGP.
   - `total = subtotal − discount + shipping` مع `max(0, ...)` كما في الكود.
4. **لا نثق بأرقام العميل أبدًا:** كل المجاميع تُعاد حسابها خادميًا من أسعار DB (القسم 3.3). القيم المرسلة من المتصفح تُستخدم كسياق فقط (أي المنتجات والكميات)، لا كأرقام نهائية.

---

## 10) التدقيق (AUDITABILITY)

### 10.1 هل نحتاج `audit_logs`؟ — نعم، وبشكل محدود

**الأساس:** هناك عمليات حساسة في الكود الحالي بلا أي أثر (أبرزها `updateOrderStatus` و`applyProductDiscount`) — في الإنتاج، "من غيّر حالة الطلب ومتى ومن ماذا إلى ماذا" سؤال تشغيلي/نزاعي حقيقي.

### 10.2 ما الذي نسجّله (ولماذا)

| العملية | المرجع في الكود | السبب |
|---|---|---|
| إنشاء طلب | `placeOrder` | سجل مالي |
| تغيير حالة الطلب | `updateOrderStatus` | نزاعات التوصيل/الاسترجاع؛ من غيّر ومتى |
| تغيير حالة الدفع / التحقق من سكرين شوت | (جديد في `payments`) | نزاعات الدفع |
| إنشاء/تعديل/حذف كوبون + استهلاكه | `AdminDiscounts` + `placeOrder` | حسابات الخصومات |
| تغيير سعر/خصم منتج | `applyProductDiscount` / `removeProductDiscount` | قرارات تجارية ونزاعات أسعار |
| إنشاء/تعديل/حذف منتج | `AdminProducts` | مسؤولية كتالوج |
| تغيير الإعدادات (شحن، دفع، سياسات) | `AdminSettings` | أثر مباشر على العمليات |
| إعادة تسمية فئة | `updateCategoryCard` | أثر شامل على الكتالوج |
| تسجيل دخول/خروج الأدمن | `adminLogin`/`adminLogout` | أمن |
| تغيير حالة مراجعة | `updateReviewStatus` | حماية من التلاعب بالسمعة |

### 10.3 ما الذي **لا** نسجّله (تجنب الضوضاء)
- السلة، الأمنيات، التصفح، قراءات الصفحات، التقييمات الجديدة نفسها (سجلها موجود في `reviews`).
- **السبب:** كل صف غير مفيد = تخزين وإبطاء بلا قيمة. نسجّل فقط ما له أثر مالي/تشغيلي/أمني.

**التصميم:** جدول `audit_logs` (في القسم 2.2) — قبل/بعد كـ JSON خفيف، والفاعل (أدمن/عميل/نظام) وIP وUser-Agent. يُكتب داخل **نفس معاملة** العملية الحساسة حتى لا يوجد تغيير بلا أثر.

---

## 11) قرارات "Lightweight" — مقارنات وما لم نضفه ولماذا

| الخياران | القرار | السبب |
|---|---|---|
| `users` واحد بدور vs جداول `customers` + `admins` منفصلة | **جدول واحد** | متجر لمالك واحد؛ الفصل في `role` + Policies. جدولان = Join بلا فائدة. |
| جداول Roles/Permissions (RBAC كامل) | **لا** | مالك واحد؛ `role` + Policies تكفي. RBAC Over-engineering هنا. |
| `settings` Key-Value JSON vs أعمدة/جداول لكل مجموعة | **Key-Value** | مرونة (سياسات، Hero) بلا Migrations لكل حقل؛ تطابق فكرة `normalizeSettings` (دمج عميق). |
| `governorates` في جدول vs داخل JSON | **جدول** | يُقرأ في كل Checkout + سلامة مرجعية للعناوين؛ مجموعة صغيرة ثابتة. |
| `products.notes` جدول vs JSON | **JSON** | عرض فقط، بلا استعلامات عليه (انظر 8.1). |
| `faqs.steps` جدول vs JSON | **JSON** | نفس السبب. |
| جدول `cart_items` vs سلة Client-side | **Client-side** | السلة حالة جلسة عابرة غير مالية؛ مزامنتها تعقيد وبيانات زائلة. **متى نضيفها:** عند تطلب مزامنة عبر الأجهزة للمستخدم المسجل. |
| عمود `sku` | **لا يُضاف الآن** | لا يوجد SKU في الكود الحالي؛ لا استعلام عليه. **إذا أُضيف لاحقًا:** `UNIQUE` nullable. |
| جدول `addresses` (دفتر عناوين) | **لا يُضاف الآن** | الكود الحالي بلا دفتر عناوين؛ العنوان Snapshot على الطلب يكفي. **متى نضيفها:** عند إضافة "عناويني" في الملف الشخصي. |
| `rating`/`review_count` مخزّنة على المنتج | **تُحسب** | الكتالوج صغير؛ AVG + فهرس كافٍ (انظر D4). |
| `order_number` عشوائي (كود حالي) vs متسلسل | **متسلسل فريد** | العشوائي (`LS-${1000..9999}`) قابل للتصادم تحت التزامن — مشكلة حقيقية في الكود. |
| حقول دفع على `orders` vs جدول `payments` | **جدول منفصل** | دورة حياة دفع مستقلة + Webhooks/Refunds مستقبلية + إثبات الدفع. |
| `inStock` boolean vs `stock_quantity` | **كمية (NULL = غير متتبع)** | يمنع البيع الزائد، ويسمح بمنتجات غير محدودة. |
| الحذف الفعلي للطلبات | **ممنوع** | الطلب سجل مالي — إلغاء الحالة + تدقيق بدلًا من DELETE. |

---

## 12) Security Review — Checklist

- [ ] **Sensitive data handling** — لا Base64 في DB؛ الملفات في Storage خاص بمسارات فقط؛ PII بوصول مقيد + TLS + تشفير قرص؛ لا secrets في الكود/DB (`.env` فقط).
- [ ] **Authentication structure** — `users` بـ `password_hash` فقط (bcrypt/argon2)؛ `email UNIQUE`؛ `email_verified_at`؛ `remember_token`؛ لا كلمة مرور نصية، ولا أدمن مكتوب في الكود (Seeder + هاش).
- [ ] **Authorization structure** — `role ENUM` + Laravel Policies/Middleware؛ لا اعتماد على localStorage/sessionStorage لأي صلاحية.
- [ ] **Foreign key integrity** — كل علاقة بـ `ON DELETE` مدروسة (CASCADE للتابع المملوك، SET NULL للحفاظ على السجلات التاريخية، RESTRICT للفئات).
- [ ] **Unique constraints** — email، slugs، order_number، coupon code، reference، idempotency_key، (user_id, product_id) للمراجعات والأمنيات، order_id في `coupon_redemptions`.
- [ ] **File security considerations** — فحص MIME بالمحتوى، صور فقط، حدود حجم، أسماء عشوائية، Storage خاص، Signed URLs، معالجة في Queue.
- [ ] **Payment security considerations** — `payments` منفصلة بدورة حياة، `idempotency_key UNIQUE` للـ Webhooks، إثبات دفع بوصول مقيد، إعادة حساب خادمي للمجاميع.
- [ ] **Race condition protection** — تحديثات ذرّية مشروطة (stock، used_count)، قيود فريدة، معاملات (انظر §4).
- [ ] **Transaction boundaries** — Checkout/حالة الطلب/حالة الدفع/تغيير السعر كلها `DB::transaction()` مع ROLLBACK شامل.
- [ ] **Audit requirements** — `audit_logs` داخل نفس معاملة كل عملية حساسة (قائمة §10.2).
- [ ] **Laravel-side security requirements** — Rate limiting (login/checkout/reviews)، CSRF، Mass Assignment (`$fillable` + FormRequests)، Policies، انتقالات حالة مُتحقق منها، لا ثقة بأرقام العميل، HTTPS إلزامي.

---

## 13) Performance Review — Checklist

- [ ] **Normalization** — 3NF مطبقة؛ كل انتهاك موثق (Snapshots، counters، totals) مع آلية consistency.
- [ ] **Index strategy** — كل فهرس مرتبط باستعلام حقيقي (§7)؛ لا فهارس عشوائية.
- [ ] **Composite indexes** — `(category_id, price)` للمتجر، `(status, placed_at)` للطلبات، `(product_id, status)` للمراجعات، `(entity_type, entity_id)` للتدقيق.
- [ ] **Query patterns** — التصميم مبني على Query patterns الفعلية (§6.1).
- [ ] **Foreign keys** — كل FK مُفهرس (تلقائيًا في InnoDB) + سلوك حذف مدروس.
- [ ] **Avoid unnecessary joins** — لا Join للمجاميع (مخزنة)، لا Join لبيانات العرض النصية (JSON).
- [ ] **Avoid unnecessary tables** — لا cart، لا addresses، لا SKU، لا roles، لا rating cache حاليًا (§11).
- [ ] **Avoid unnecessary indexes** — لا فهرس لـ `is_featured`/`payments.status`/جداول صغيرة (§7.4).
- [ ] **Pagination requirements** — كل قوائم الأدمن والعميل Paginated (LIMIT/OFFSET أو Cursor `id DESC`) — الكود الحالي يعرض كل شيء بلا حد.
- [ ] **Queue candidates** — بريد، صور، PDF، نشرة (كلها Async وبلا أثر مالي — §5).
- [ ] **Caching candidates** — مقاييس لوحة التحكم (تجميعية قابلة للكاش مع إبطال عند تغيير حالة)، ومجاميع فهرسية إن لزم.

---

## 14) Final Architecture Recommendation

**لماذا هذا التصميم مناسب:**

- **Secure:** فصل صريح بين مسؤولية DB (قيود/سلامة بنيوية) وLaravel (مصادقة/صلاحيات/تحقق). هاش كلمات المرور، لا secrets، ملفات خاصة بمسارات، Idempotency للـ Webhooks، Audit داخل المعاملات، ورفض كامل لآليات الأمان الحالية في localStorage/sessionStorage.
- **Normalized:** 3NF مع إصلاح الانتهاكات الحقيقية في الكود (فئة المنتج كنص، مصفوفات المجموعات/العطور/الصور، مجاميع العملاء). كل Denormalization (Snapshots، used_count، totals) موثقة بأربعة أسئلة: لماذا / المشكلة / التكلفة / آلية الـ consistency.
- **Fast:** فهارس قليلة ودقيقة مبنية على الاستعلامات الفعلية (`useFilteredProducts`, `AdminDashboard`, `AdminOrders`)، مع Pagination و Caching للمقاييس، وبدون Joins غير ضرورية.
- **Lightweight:** 20 جدولًا فقط، كل واحد له سبب من الكود؛ قرارات "لا نضيف" موثقة (cart، addresses، SKU، roles، rating cache) مع الظروف التي نضيفها عندها.
- **Scalable:** المعاملات والقيد الفريد والتحديثات الذرّية تجعل التصميم صحيحًا تحت التزامن من اليوم الأول؛ الـ Queues جاهزة للـ side-effects؛ وبنية `payments` المنفصلة تسمح بإضافة بوابات دفع حقيقية و Webhooks دون إعادة تصميم.
- **Suitable for Laravel + MySQL:** Eloquent يطابق الجداول مباشرة، `DB::transaction`, `lockForUpdate`, Migrations/Seeders، Sanctum للمصادقة، وطبقات التحقق/السياسات — كلها أدوات Laravel قياسية بلا حاجة لأي مكتبات خارجية.
- **Suitable for متجر مصري:** عملة EGP بـ DECIMAL، محافظات كجدول بحساب شحن، دفع يدوي (InstaPay/Vodafone Cash) مع إثبات سكرين شوت بوصول محكوم، طلبات بالضيف أو بحساب، و Snapshot للعناوين المصرية في كل طلب.

**الخلاصة:** قاعدة بيانات واحدة (InnoDB) بـ 20 جدولًا، Transactions صارمة على 3 معاملات حرجة، تحديثات ذرّية مشروطة على المخزون والكوبونات، قيود فريدة كحارس أخير ضد التكرار، Queue للبريد والصور فقط، و Audit لأي شيء له أثر مالي أو تشغيلي. هذا هو الوسط المحسوب بين "تصميم آمن كامل" و"متجر خفيف سريع" — دون Enterprise Overengineering.
