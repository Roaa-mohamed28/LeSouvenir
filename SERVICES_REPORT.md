# SERVICES_REPORT.md — تقرير مرحلة طبقة الـServices (Le Souvenir)

> **المرحلة:** Services Layer فقط — Business Logic فوق الـModels والـRepositories.
> **لم يُنفَّذ بعد:** Controllers / API Routes / Middleware / Auth (Sanctum/JWT) / Policies / Frontend.
> **البنية:** `backend/app/Services/*.php` + `backend/app/Exceptions/Domain/*.php` + `backend/app/Support/Money.php`.

---

## 1) الـServices المنشأة (12) ومسؤولية كل واحد

| # | الـService | المسؤولية (Business Logic فقط) | يعتمد على |
|---|---|---|---|
| 1 | `CheckoutService` | **المعاملة الحرجة رقم 1** — إنشاء الطلب كاملًا: قفل المنتجات، حساب المجاميع خادميًا، خصم المخزون والكوبون ذرّيًا، إنشاء Order/Items/Payment/Redemption/Audit في معاملة واحدة | ProductRepository, CouponRepository, CouponService, AuditLogService |
| 2 | `OrderService` | دورة حياة الطلب والدفع: انتقالات حالة مُتحقق منها، تحقق الدفع (verified_by/verified_at + مزامنة payment_status)، الفاتورة من الـSnapshots، مقاييس لوحة التحكم | OrderRepository, AuditLogService |
| 3 | `CouponService` | قواعد صلاحية الكوبون (مشتركة بين المعاينة والـCheckout)، CRUD الأدمن + مزامنة النطاقات، التفعيل/التعطيل | CouponRepository, AuditLogService |
| 4 | `ProductService` | CRUD المنتجات + مزامنة pivots (عطور/مجموعات)، **خصم/إزالة خصم خادمي**، تحديث مخزون، soft delete، استعلامات المتجر | ProductRepository, AuditLogService |
| 5 | `CategoryService` | CRUD الفئات، أرشفة/استعادة، حذف محمي (RESTRICT عند وجود منتجات)، قوائم المتجر/الأدمن | CategoryRepository, AuditLogService |
| 6 | `CollectionService` | CRUD المجموعات + مزامنة منتجاتها، التحكم بالرؤية، قوائم المتجر/الأدمن | CollectionRepository, AuditLogService |
| 7 | `ReviewService` | إنشاء تقييم بحالة pending، اعتدال (pending/approved/hidden)، منع التكرار (فحص + UNIQUE)، ملخص التقييمات | ReviewRepository, ProductRepository, AuditLogService |
| 8 | `WishlistService` | إضافة/إزالة/تبديل/فحص الأمنيات مقيّدة بمعرّف المستخدم (Ownership)، قائمة idempotent | ProductRepository (فحص المنتج) |
| 9 | `CustomerService` | صفحة عملاء الأدمن (بحث + عدّ)، طلبات العميل | UserRepository, OrderRepository |
| 10 | `StoreSettingsService` | إعدادات Key-Value: قراءة مدموجة مع الافتراضيات (normalizeSettings)، تحديث عميق بمفاتيح مسموحة فقط، المحافظات النشطة | AuditLogService + Models (Setting/Governorate) |
| 11 | `FaqService` | CRUD الأسئلة + **إعادة ترقيم 1..N** + نقل لأعلى/لأسفل (مطابق renumberFaqs/moveFaq) | AuditLogService + Model (Faq) |
| 12 | `AuditLogService` | **الكاتب الوحيد لـaudit_logs**: يحدد البيانات بنفسه، يفلتر الحساس، يستقبل ip/user_agent من الـController فقط | Model (AuditLog) |

**لم تُنشأ Services إضافية:** لا ScentService (14 عطرًا ثابتًا — قرار معلّق لاحقًا مع الأدمن)، لا NoteService (CRUD ترافايال)، لا PaymentService مستقل (التحقق داخل OrderService؛ بوابة حقيقية مستقبلًا)، لا GovernorateService (قراءة بسيطة).

---

## 2) أهم Business Rules (خادمية فقط)

- **الحسابات المالية كلها Server-Side** عبر `App\Support\Money` (حسابات بالقروش الصحيحة — لا float):
  - `subtotal` = Σ(سعر الـDB المقفول × الكمية)
  - `discount` نسبة = `round(subtotal × value/100, 2, HALF_UP)`؛ ثابت = `min(value, subtotal)`
  - `shipping` = تكلفة المحافظة النشطة، أو `defaultShippingCost`، أو **0** إذا `subtotal ≥ freeShippingAbove` (المقياس قبل الخصم — مطابق للكود)
  - `total` = `max(0, subtotal − discount + shipping)`
- **`order_number`** متسلسل فريد `LS-{id}` (AUTO_INCREMENT يضمن التفرد تحت التزامن — حل مشكلة الرقم العشوائي).
- **انتقالات حالة الطلب:** `pending→preparing→shipped→delivered`؛ `cancelled` من `pending/preparing` فقط؛ `delivered/cancelled` طرفية.
- **انتقالات الدفع:** `pending→awaiting_proof|verified|failed`؛ `awaiting_proof→verified|failed`؛ `verified→refunded`؛ `failed/refunded` طرفية. التحقق يضبط `verified_by/verified_at` ويُزامن `orders.payment_status`.
- **خصم المنتج:** `base = original_price ?? price`؛ `price = round(base × (100−pct)/100, 2)`؛ الإزالة تعيد `price = original_price` وتصفّر الحقلين — منطق مطابق حرفيًا لـ`applyProductDiscount/removeProductDiscount`.
- **الكوبون:** تحقق كامل (نشط/انتهاء حتى نهاية اليوم/حد أدنى/نطاق products|collections/حد الاستخدام) في `assertValidCoupon` المشترك.
- **FAQ:** إعادة ترقيم 1..N بعد كل إضافة/تحديث/حذف/نقل — لا فجوات ولا تعادلات.
- **التقييم:** ينشأ `pending` دائمًا (اعتدال)، تقييم واحد لكل مستخدم/منتج.
- **الإيراد (Dashboard):** `SUM(total)` مستثنيًا `cancelled` — قرار موثّق من التصميم §1.2.

---

## 3) Transactions و Locks

| العملية | Transaction | Locking / Atomicity |
|---|---|---|
| **Checkout** | ✅ معاملة واحدة شاملة (كل الخطوات + ROLLBACK عند أي فشل) | `findByIdsForUpdate` (SELECT…FOR UPDATE) على المنتجات + **خصم مخزون ذرّي مشروط** (CAS) + **استهلاك كوبون ذرّي مشروط** + قيدا UNIQUE (order_id / coupon+user) |
| **تغيير حالة طلب/دفع** | ✅ معاملة (تحديث + تدقيق) | انتقالات مُتحقق منها خادميًا (لا قفلات — متجر بمالك واحد، التصميم §4) |
| **خصم/إزالة خصم منتج** | ✅ معاملة لكل منتج (تحديث + تدقيق) | CHECK `original_price >= price` كحارس أخير |
| **Coupon CRUD + نطاقات** | ✅ معاملة (كوبون + pivots + تدقيق) | — |
| **Product/Category/Collection CRUD** | ✅ عند تعدد الجداول أو تدقيق | — |
| **FAQ renumber/move** | ✅ معاملة (اتساق الترتيب) | — |

**مهم:** كل العمليات المالية **Synchronous** داخل معاملة — لا Queue للعمليات المالية (قاعدة التصميم §5). الـQueue للـside-effects فقط لاحقًا (إشعارات).

---

## 4) Security Controls (Non-Negotiable)

1. **لا ثقة بأي قيمة مالية/ملكية من العميل:** `CheckoutService` يستقبل فقط (منتجات + كميات + Snapshots عميل + طريقة دفع) — لا `user_id`/`total`/`subtotal`/`discount`/`shipping`/`unit_price`/`status`/`payment_status`/`role` من الطلب. كلها تُحسب/تُضبط خادميًا.
2. **`user_id` من السياق المصادق عليه فقط:** كل دوال الـServices تستقبله كمعامل (الـController لاحقًا يمرره من `auth()->id()`)، و`findOwnedByUser`/`WishlistService`/`CustomerService::orders` تعيد null/فارغة لأي مستخدم آخر.
3. **`proof_path` ليس موثوقًا لمجرد كونه String:** `CheckoutService` يرفض أي مسار يحتوي `..`/`\`/`//` أو يبدأ بـ`/` أو يحتوي `:` (data-URL/URL) أو بامتداد غير صورة — القيمة النهائية مصدرها طبقة الرفع/Storage لاحقًا.
4. **لا `unguard()` ولا `$guarded = []`:** الكتابة على الحقول المحمية عبر `forceFill()` في المواقع المقصودة فقط (الـServices)؛ `preventSilentlyDiscardingAttributes()` يبقى مفعّلًا.
5. **الأسعار من الـDB المقفول** وقت الشراء؛ الفاتورة من الـSnapshots المخزنة (لا إعادة حساب من أسعار اليوم).
6. **`AuditLogService` هو الكاتب الوحيد** لـ`audit_logs`، يحدد البيانات بنفسه، ويستقبل ip/user_agent من الـController (لا HTTP داخل Services).
7. **لا بيانات حساسة في التدقيق:** فلترة عميقة للمفاتيح (`password|token|secret|api_key|authorization`...) قبل الكتابة — مُختبَرة.
8. **Domain Exceptions:** `InsufficientStock`, `InvalidCoupon`, `InvalidOrderTransition`, `InvalidPaymentTransition`, `ProductUnavailable` + `DomainException` الأساسية — الـControllers ستترجمها لاستجابات 4xx لاحقًا.
9. **لا Raw SQL:** صفر SQL خام في الـServices (كل شيء Eloquent Parameterized).
10. **قواعد صلاحيات الأدمن تُنفَّذ لاحقًا عبر Policies** — الـServices لا تفترض أن المستدعي أدمن (لا Authorization داخل Services).

---

## 5) Domain Exceptions

| الاستثناء | يُرمى عند |
|---|---|
| `InsufficientStock` | فشل خصم المخزون الذرّي (غير كافٍ) — ROLLBACK |
| `InvalidCoupon` | كود غير صالح/منتهي/غير مفعّل/خارج النطاق/بلغ الحد/مستخدَم من قبل |
| `InvalidOrderTransition` | انتقال حالة طلب غير مسموح |
| `InvalidPaymentTransition` | انتقال حالة دفع غير مسموح |
| `ProductUnavailable` | منتج غير موجود/غير قابل للشراء في الـCheckout |
| `DomainException` (أساسية) | قيود أعمال عامة (تقييم مكرر، حذف فئة بمنتجات، مفتاح إعدادات غير معروف...) |

---

## 6) Tests — النتيجة

```
OK (107 tests, 331 assertions)   ← كامل الـtest suite (Repositories + Services)
```

**جديد هذه المرحلة (12 ملفًا في `tests/Feature/Services/`):**

| الملف | يغطي |
|---|---|
| `CheckoutServiceTest` (14 اختبارًا) | نجاح Checkout بنسبة/ثابت/شحن محافظة/شحن مجاني/ضيف، صحة subtotal/discount/shipping/total، خطوط عناصر متعددة، InsufficientStock + **ROLLBACK كامل** (لا طلب/لا استهلاك/لا تدقيق/مخزون ثابت)، **atomic stock لا يصل للسالب** (CAS تسلسلي) + مخزون غير متتبَّع يبقى NULL، كوبون منتهي/غير مفعّل/خارج النطاق (products/collections)/min_order/حد الاستخدام/مرة-لكل-مستخدم، رفض مسارات إثبات خبيثة (data-URL/traversal/URL مطلق)، رفض سلة فارغة |
| `OrderServiceTest` (8) | انتقالات صالحة، قفزات مرفوضة، إلغاء من pending/preparing فقط، تدقيق status_changed (before/after)، verifyPayment (verified_by/verified_at + مزامنة الطلب)، قواعد انتقال الدفع، findOwnedByUser، مقاييس اللوحة (إيراد يستبعد الملغي) |
| `CouponServiceTest` (7) | إنشاء بتطبيع code + نطاقات، رفض نوع/نسبة خاطئة، validateForCheckout (صالح/حد أدنى/منتهي/مستنفد)، تحديث + مزامنة، تفعيل/تعطيل، حذف + pivots |
| `ProductServiceTest` (9) | خصم بـbase=original_price (تحديث النسبة لا يتراكم)، إزالة الخصم، تقريب HALF_UP (99.99→89.99)، مزامنة عطور/مجموعات، slug فريد تلقائيًا، تحديث مخزون/تمييز، soft delete |
| `ReviewServiceTest` (6) | إنشاء pending + snapshot، منع التكرار، رفض rating خارج 1..5، اعتدال + تصفية approved، حذف |
| `WishlistServiceTest` (3) | add/remove/toggle/idempotent، **عزل الملكية بين المستخدمين**، رفض منتج غير موجود |
| `CategoryServiceTest` (5) | slug تلقائي، تحديث/أرشفة/استعادة، **حذف فئة بمنتجات مرفوض**، قوائم نشطة |
| `CollectionServiceTest` (4) | إنشاء + منتجات، تحديث + مزامنة + رؤية، حذف + detach، قائمة ظاهرة |
| `CustomerServiceTest` (2) | عملاء فقط (لا أدمن) + بحث، find + طلبات |
| `StoreSettingsServiceTest` (5) | افتراضيات عند الفراغ، دمج عميق مع القديم، تحديث لا يمسح غير المذكور، رفض مفتاح غير معروف، محافظات مرتّبة |
| `FaqServiceTest` (6) | ترقيم تلقائي، إعادة ترقيم بعد حذف، نقل up/down، حافة no-op، رفض أيقونة خاطئة، رؤية |
| `AuditLogServiceTest` (4) | تسجيل بالدور الافتراضي + metadata، actor، **فلترة الحساس عميقة**، find للمفقود يرمي |

**دليل أن الحماية تعمل فعليًا:** الاختبارات كشفت أن حماية الـModels والقيود تصد أي تمرير خاطئ (MassAssignmentException على `payment_status` في overrides، رفض ENUM غير صالح) — عُدّلت الاختبارات لتحترم القيود، لا العكس.

---

## 7) تعديلات جانبية (مبررة)

- **`Setting` Model:** أُضيف `$primaryKey = 'key'` + `$incrementing = false` — كان Eloquent سيبحث بعمود `id` غير الموجود (يُكسر أي قراءة إعدادات). إصلاح مطابق للـMigration.
- **`ProductRepository::decrementStockQuantity`** (جديد في الـInterface + الـImplementation): خصم ذرّي مشروط. ملاحظة تنفيذية: مخزون `NULL` (غير متتبَّع) لا يُدمج في WHERE لأن `NULL − qty = NULL` في SQL وMySQL يعيد affected=0 لعملية بلا تغيير — تُعالَج في خطوة منفصلة (غير متتبَّع = متاح دائمًا) مع بقاء CAS ذرّيًا للمتتبَّع.
- **`ProductService::update`:** إعادة توليد slug عند تغيير الاسم (سلوك الكود: slug من الاسم) مع ضمان التفرد.
- **`CheckoutService`:** placeholder مؤقت `TMP-{12}` لـ`order_number` داخل المعاملة (ضمن VARCHAR(20)) ثم استبداله بـ`LS-{id}` — المتسلسل يضمن التفرد.
- **`CollectionService`:** تحقق من ENUM `type` خادميًا (core/seasonal/festival) قبل أن يرفضه الـDB.

---

## 8) نقاط لم تُنفَّذ أو تحتاج قرارًا

1. **إعادة المخزون عند الإلغاء:** `OrderService::cancel` لا يعيد المخزون — القرار (إعادة أم لا) يخص Business Logic لم يُحدد في التصميم؛ سأطبقه عند طلبك.
2. **`ScentService`** — لم يُنشأ: 14 عطرًا ثابتًا والـCRUD ترافايال. عند بناء لوحة تحكم العطور مع قرار (تعديل/تعطيل بدل حذف) نضيفه.
3. **`NoteService`** — CRUD بسيط (أدمن)؛ يُضاف مع الـControllers.
4. **بوابة Visa حقيقية:** حاليًا `Payment` بـ`status=pending`؛ الربط الفعلي (Webhook + `idempotency_key`) لاحقًا في مرحلة الدفع.
5. **`proof_path`:** الـCheckout يقبل مسارًا مُتحققًا من طبقة الرفع/Storage (غير موجودة بعد) — الـService يرفض الخبيث فقط؛ الفحص النهائي (نوع/حجم الملف الفعلي) في طبقة Storage/Controllers.
6. **التحقق من تكرار "نقرتين" للـPlace Order:** المعاملة + `order_number` المتسلسل يمنعان التكرار على مستوى DB؛ Checkout Token في الجلسة (اختياري — التصميم §4) مؤجَّل مع الـControllers.
7. **Auth/Policies:** كل صلاحيات الأدمن/العميل تُنفَّذ في مرحلة Policies (الـServices لا تفترض دور المستدعي).
8. **`db:show`/`php artisan migrate:status`**: البيئة MariaDB 10.4.32 (XAMPP) — `performance_schema` مطفأ فيوقف `db:show` فقط (موثّق سابقًا في DATABASE_IMPLEMENTATION_REPORT §13.1).

---

## 9) الخلاصة

طبقة الـServices اكتملت: **12 Service** بمنطق أعمال خادمي حصري (أهمها CheckoutService بمعاملة واحدة + أقفال + تحديثات ذرّية مشروطة)، و**5 Domain Exceptions**، و**Money helper** بحسابات قروش دقيقة، وكلها فوق الـ7 Repositories والـ22 Model الموجودين — بلا Controllers/API/Middleware/Auth/Frontend، وبلا commit. **الـtest suite كامل: 107 اختبارًا / 331 تأكيدًا ناجحة.**
