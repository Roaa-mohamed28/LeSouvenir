# MODELS_SECURITY_REVIEW.md — مراجعة أمنية لطبقة الـModels (Le Souvenir)

> **المرحلة:** Models Layer فقط (22 Model في `backend/app/Models`).
> **الحالة:** 67/67 اختبارًا ناجحًا (تحميل + Mass Assignment + Serialization + علاقات + Auth bridging).
> **المتطلبات الأمنية المعتمدة:** Non-Negotiable Security Requirements للمراحل القادمة.

---

## 1) ما تم إنشاؤه

| المجموعة | الـModels |
|---|---|
| Models كاملة (17) | `User`, `Category`, `Collection`, `Product`, `ProductImage`, `Scent`, `Governorate`, `Order`, `OrderItem`, `Payment`, `Coupon`, `CouponRedemption`, `Review`, `Note`, `Faq`, `Setting`, `AuditLog` |
| Pivot Models (5) | `ProductScent`, `ProductCollection`, `CouponProduct`, `CouponCollection`, `WishlistItem` (تمدد `Pivot` — مفاتيح مركّبة) |
| تعديلات داعمة | `AppServiceProvider` (تفعيل `preventSilentlyDiscardingAttributes`)، `UserFactory` (إسناد password_hash عبر afterMaking) |

---

## 2) الالتزام بالمتطلبات (وضع التنفيذ)

| المتطلب | التنفيذ |
|---|---|
| لا `$guarded = []` — `$fillable` صريح | ✅ كل الـ22 Model تستخدم `$fillable` صريحًا؛ لا يوجد `$guarded` في أي Model |
| لا Mass Assignment لحقول حساسة (role/password/ownership/audit) | ✅ محمية في كل Model (راجع §3) |
| Laravel Hashing صحيح | ✅ عمود `password_hash` + cast `hashed` (أي إسناد مباشر يُهشّش تلقائيًا) + `getAuthPassword()` يربط عمود `password_hash` بآلية Auth في Laravel |
| لا تسريب بيانات حساسة عند serialization | ✅ `$hidden` في `User` فقط: `password_hash` + `remember_token` — هما الحقلان الحساسان الفعليان في الـschema |
| لا `hidden` عشوائي | ✅ لم نخفِ `role` (ليس سرًّا — الحماية في Policies وليست في الإخفاء) ولم نخفِ PII الخاصة بالطلبات (الوصول يُقيَّد بـPolicies لاحقًا) |
| Referential Integrity عبر الـModels | ✅ العلاقات (belongsTo/hasMany/belongsToMany) مطابقة لـFKs في الـDB — لا يوجد ما يتجاوز الـForeign Keys |
| لا Raw SQL | ✅ لا يوجد أي SQL خام في الـModels؛ كل الاستعلامات عبر Eloquent (Parameterized تلقائيًا) |
| لا اعتماد على إخفاء الـFrontend | ✅ الحماية في الـModels + Policies المستقبلية؛ `role` يُسلسَل ولا يُعتد به كحماية |
| لا ثقة بالمستخدم / لا تغيير لبيانات لا يملكها | ✅ حقول الـOwnership (`user_id`, `created_by`, `actor_id`, `verified_by`) خارج `$fillable` — تُضبط من المستخدم المصادق عليه/النظام فقط |
| صلاحيات التصميم تبقى enforced في Backend لاحقًا | ✅ البنية جاهزة (`role` + `isAdmin()`) — الـPolicies تُبنى في مرحلة Controllers (راجع §6) |
| لا Business Logic جديدة من عندي | ✅ لا Controllers/Events/Jobs/Policies أُضيفت؛ فقط `isAdmin()` (مشتقة مباشرة من تصميم `role`) و`getAuthPassword()` (بنية Auth قياسية) |

---

## 3) خريطة Mass Assignment Protection (مُختبرة فعليًا)

> آلية الحماية: أي محاولة `fill()`/`create()` لحقل غير موجود في `$fillable` ترمي
> `MassAssignmentException` (بسبب `Model::preventSilentlyDiscardingAttributes()` في
> `AppServiceProvider` + كون بعض النماذج totally-guarded). **لا تجاهل صامت أبدًا.**

| Model | الحقول المحمية (خارج $fillable) | السبب |
|---|---|---|
| `User` | `role`, `password_hash`, `email_verified_at`, `remember_token`, `deleted_at` | صلاحيات/اعتماد/تحقق/نظام |
| `Order` | `order_number`, `user_id`, `status`, `payment_status`, `subtotal`, `discount_amount`, `shipping_cost`, `total`, `coupon_id`, `placed_at` | **المالية والملكية تُحسب خادميًا فقط** (التصميم §3.3 — لا ثقة بأرقام العميل) |
| `OrderItem` | `order_id`, `product_id`, `unit_price`, `line_total` | ملكية + أسعار محسوبة خادميًا |
| `Payment` | `order_id`, `amount`, `status`, `proof_path`, `reference`, `idempotency_key`, `verified_by`, `verified_at`, `paid_at` | مالية + ملفات + Webhooks + Audit — العميل يختار `method` فقط |
| `Coupon` | `used_count` | عداد يُزاد ذرّيًا داخل معاملة الطلب (التصميم §5) |
| `CouponRedemption` | **الكل** (`$fillable = []`) | سجل يُنشأ حصريًا داخل معاملة الـCheckout |
| `AuditLog` | **الكل** (`$fillable = []`) | يُكتب من كود النظام فقط داخل نفس معاملة العملية الحساسة |
| `Review` | `product_id`, `user_id`, `status` | ملكية + Moderation |
| `Note` | `created_by` | ملكية/تدقيق |
| `WishlistItem` | `user_id` | ملكية (يُضبط من المستخدم المصادق عليه) |
| `Product`, `Category`, `Collection`, `Scent`, `ProductImage`, `Governorate`, `Faq`, `Setting` | — (كلها حقول محتوى يديرها الأدمن) | الحماية هنا في Policies الخاصة بنقاط النهاية |

---

## 4) كلمات المرور والمصادقة

- **التخزين:** `users.password_hash` فقط — bcrypt (cost 12). لا عمود نص صريح في أي مكان.
- **الـhashed cast:** أي إسناد مباشر (`$user->password_hash = '...'`) يُهشّش تلقائيًا — استحالة تخزين نص صريح حتى لو نسي المطوّر.
- **`getAuthPassword()`:** يربط عمود `password_hash` بآلية `Auth::attempt()` في Laravel (العمود الافتراضي المتوقع هو `password`) — جاهز لمرحلة المصادقة.
- **غير قابل للـMass Assignment:** لا يمكن لأي طلب HTTP تعيين `password_hash` عبر `fill()` — يُضبط في الموقع المقصود (التسجيل/تغيير كلمة المرور) فقط.

---

## 5) نقاط تحتاج حماية إضافية في Services / Controllers (لاحقًا)

هذه **ليست ثغرات** في الـModels — هي مواقع يجب أن تُبنى فيها الحماية عند بناء الطبقات الأعلى:

1. **Policies لكل عملية** — `OrderPolicy` (الأدمن فقط لتغيير الحالة/التحقق من الدفع؛ العميل يقرأ طلباته فقط)، `ProductPolicy`/`CouponPolicy`/`CategoryPolicy` (الأدمن فقط)، `ReviewPolicy` (العميل يكتب تقييمه على منتج اشتراه)، `NotePolicy` (الأدمن فقط)، `SettingPolicy` (الأدمن فقط).
2. **Middleware للدور** — حماية كل مسارات الأدمن بـ`auth` + فحص `role === 'admin'` (مثل Middleware مخصص `EnsureUserIsAdmin`).
3. **معاملات الـCheckout (التصميم §3.2)** — `DB::transaction` + `lockForUpdate` على المنتجات/الكوبون + تحديثات ذرّية مشروطة (`stock_quantity`, `used_count`) + إعادة حساب كل المجاميع خادميًا. **يجب عدم تمرير أي مبلغ من العميل إلى `Order::forceFill()`/إسناد مباشر إلا بعد الحساب الخادمي.**
4. **تحقق انتقالات الحالة** — `Order.status` و`Payment.status` تُغيَّر فقط عبر منطق انتقالات مُتحقق منه (لا قفزات عشوائية) + `audit_logs` داخل نفس المعاملة (قبل/بعد كـJSON).
5. **Rate limiting** — `throttle` على تسجيل الدخول، `/checkout`، إرسال المراجعات، نموذج التواصل.
6. **الملفات (سكرين شوت الدفع، الصور)** — فحص MIME بالمحتوى + الحجم + أسماء عشوائية + Storage خاص + Signed URLs قصيرة الأجل + `payments.proof_path` يُضبط من خدمة الرفع وليس من الطلب.
7. **التحقق من الملكية** — عند عرض/تعديل طلب أو مراجعة أو أمنية: `where('user_id', auth()->id())` إجباري — الـModels لا تفرض هذا (لا يمكنها)، الـControllers تفعله.
8. **لا تسريب PII** — `orders.customer_*` بيانات حساسة: لا تُسلسَل إلا للمالك/الأدمن، مع إخفاء جزئي (مثل `010******78`) في القوائم العامة.
9. **CSRF + FormRequest Validation** — كل نقطة كتابة تتحقق من الحقول المسموحة قبل `fill()` (طبقة إضافية فوق حماية الـModels).
10. **Sanctum** للجلسات/الـAPI — لا استخدام لأي localStorage/sessionStorage للصلاحيات.

---

## 6) ملاحظات تنفيذية

- **الاختبارات:** `php -l` نظيف لكل الملفات + سكربت تحقق 67/67 (جدول كل Model، حماية Mass Assignment لكل الحقول الحساسة، الهاش التلقائي، الـserialization، العلاقات ضد بيانات حقيقية، `getAuthPassword`).
- **قاعدة البيانات النهائية نظيفة** (بعد `migrate:fresh --seed`): 1 أدمن + البيانات المرجعية، بلا صفوف اختبار متبقية.
- **التعديلات على ملفات Laravel الافتراضية:** `AppServiceProvider` (سطر واحد لتفعيل الحماية)، `UserFactory` (إسناد password_hash عبر afterMaking لأنه لم يعد fillable).
- **لم يُلمس الـFrontend** و**لم تُضف أي Business Logic/صلاحيات** — فقط الـModels والبنية الأمنية للطبقة.
