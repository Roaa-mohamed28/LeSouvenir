# API_LAYER_REPORT.md — تقرير مرحلة الـHTTP/API Layer (Le Souvenir)

> **المرحلة:** Authentication + Authorization + Policies + Middleware + Form Requests + API Resources + Controllers + API Routes فوق طبقة الـServices.
> **لم يُنفَّذ بعد:** ربط الـFrontend بالـAPI، بوابة دفع Visa حقيقية (Webhook)، التحقق من البريد (email verification)، كلمة مرور منسية، سياسة ملفات إضافية، CORS للـFrontend.
> **لا commit — الـFrontend لم يُلمس (تحقق: `git status` نظيف على `src/`).**

---

## 1) Authentication Mechanisms

| الآلية | التفاصيل |
|---|---|
| **Sanctum Tokens (Bearer)** | ثُبّت `laravel/sanctum` v4.3.3 + migration `personal_access_tokens` + `HasApiTokens` على `User`. التوكن يُصدر عند register/login ويُرسل كـ`Authorization: Bearer {token}`. |
| **كلمة المرور** | `users.password_hash` + cast `hashed` في الـModel — تُهشّش تلقائيًا عند أي إسناد (لا نص صريح أبدًا). |
| **Register (عميل)** | `POST /api/v1/register` — `role = 'customer'` يُضبط خادميًا حصريًا (لا يُقبل من الطلب؛ مُختبَر). Password: min 8 + letters + numbers. |
| **Login (عميل/أدمن)** | `POST /api/v1/login` — فحص `Hash::check` + رسالة عامة واحدة عند الفشل (لا تكشف صحة الإيميل). |
| **Logout** | `POST /api/v1/logout` — حذف التوكن الحالي من الـDB (مُختبَر: `personal_access_tokens` = 0 بعده). |
| **Me** | `GET /api/v1/me` — المستخدم الحالي عبر `UserResource` (بلا أي حقل حساس). |
| **الأدمن** | لا تسجيل عام للأدمن إطلاقًا — الحساب من الـSeeder فقط + gate بصلاحية `role = 'admin'` (وسيط `admin` + Policies). |

---

## 2) Middleware

| الوسيط | الدور |
|---|---|
| `EnsureUserIsAdmin` (alias `admin`) | حارس صلاحيات الأدمن: يقرأ `role` من السياق المصادق عليه (لا من الطلب) → 403 للمستخدم غير الأدمن. |
| `auth:sanctum` | مصادقة Bearer token لمسارات العميل والأدمن. |
| `throttle:auth` | **5 محاولات/دقيقة** لكل (إيميل + IP) على register/login — منع brute force. |
| `throttle:checkout` | 10/دقيقة على إتمام الطلب. |
| `throttle:uploads` | 10/دقيقة على رفع إثبات الدفع (منع إغراق التخزين). |
| `throttle:api` | 120/دقيقة عام على كل مسارات v1. *(في بيئة testing تُرفع الحدود ×1000 لمنع 429 زائف أثناء الـSuite.)* |

---

## 3) Policies (11 — فقط حيث توجد حاجة فعلية)

| الـPolicy | القاعدة |
|---|---|
| `OrderPolicy` | `before` (أدمن يمر)؛ `view` = مالك الطلب فقط؛ `update` = أدمن. |
| `ReviewPolicy` | `create` = عميل مصادق؛ `moderate/delete` = أدمن. |
| `UserPolicy` | `view/update` = النفس أو أدمن. |
| `ProductPolicy` | `create/update/delete/applyDiscount` = أدمن. |
| `CouponPolicy`, `CategoryPolicy`, `CollectionPolicy`, `FaqPolicy`, `GovernoratePolicy` | إدارة = أدمن. |
| `SettingPolicy` | `viewAny/update` = أدمن. |
| `AuditLogPolicy` | `viewAny/view` = أدمن (قراءة فقط). |

**Wishlist بلا Policy عمدًا:** العزل بنيوي — `user_id` يأتي من `auth()` فقط ولا يُقبل من الطلب أبدًا، فلا IDOR ممكن (لا Policy بلا حاجة). تسجيل الـPolicies تلقائي عبر Laravel (التقليدية Model → Policy).

---

## 4) Form Requests (22 — كلها ذات Validation حقيقي)

- **Auth:** `RegisterCustomerRequest`, `LoginRequest`
- **عميل:** `CheckoutRequest` (يرفض ضمنيًا أي حقل مالي/ملكية — غير موجود في rules إطلاقًا)، `UploadProofRequest` (MIME حقيقي + حجم ≤2MB + امتدادات)، `UpdateProfileRequest`، `CreateReviewRequest`
- **أدمن:** `Store/UpdateProductRequest` (مع scents/collections pivots)، `Store/UpdateCategoryRequest`، `Store/UpdateCollectionRequest`، `Store/UpdateCouponRequest` (لا `used_count`)، `UpdateOrderStatusRequest`، `VerifyPaymentRequest`، `UpdateSettingsRequest` (مفاتيح مسموحة فقط)، `Store/UpdateFaqRequest`، `MoveFaqRequest`، `Store/UpdateGovernorateRequest`، `ApplyDiscountRequest`، `ModerateReviewRequest`

كل قاعدة تعكس قيود الـDB (أطوال، enums، unique مع ignore للذات) وقواعد الـServices (نسبة ≤100، rating 1..5، نوع مجموعة...).

---

## 5) API Resources (14 — بلا تسريب)

`UserResource` (بلا password_hash/remember_token)، `ProductResource`، `CategoryResource`، `CollectionResource`، `ScentResource` (مع pivot)، `OrderResource` (Snapshots فقط)، `OrderItemResource`، `PaymentResource` (**proof_path للأدمن/المالك فقط**)، `ReviewResource` (status للأدمن فقط)، `CouponResource` (**used_count/is_active للأدمن فقط**)، `FaqResource` (is_visible للأدمن)، `GovernorateResource`، `SettingsResource`، `AuditLogResource`.

---

## 6) Controllers (21 — Thin، لا Business Logic)

- **Public (5):** `ProductController` (index/show/featured/reviews)، `CategoryController`، `CollectionController`، `FaqController`، `StoreController` (settings/governorates)
- **Auth (1):** `AuthController` (register/login/logout/me)
- **عميل (5):** `CheckoutController` (store + uploadProof)، `OrderController` (طلباته فقط)، `ReviewController`، `WishlistController`، `CustomerController` (profile)
- **أدمن (10):** `AdminProductController` (CRUD + discount/removeDiscount/updateStock)، `AdminCategoryController`، `AdminCollectionController`، `AdminOrderController` (index/show/updateStatus/updatePaymentStatus/**paymentProof**)، `AdminCouponController`، `AdminCustomerController`، `AdminReviewController`، `AdminFaqController`، `AdminSettingsController`، `AdminGovernorateController`، `AdminAuditLogController` (Read-only)

كل Controller: `Request → Validation → Authorization (Policy/Middleware) → Service → Resource`.

---

## 7) API Routes (76 — `routes/api.php` تحت prefix `v1`)

- **Public:** products (+featured/+{slug}/+{slug}/reviews)، categories، collections، faqs، store/settings، store/governorates
- **Auth (Guest):** register، login، checkout/upload-proof، **checkout** (ضيوف وعملاء — `user_id` من auth فقط إن وُجد)
- **عميل (auth:sanctum):** logout، me، profile (GET/PUT)، orders، orders/{order}، reviews، wishlist (+store/destroy/toggle)
- **أدمن (auth:sanctum + admin):** products/categories/collections/coupons/orders/payments/customers/reviews/faqs/settings/governorates/audit-logs — كل المعاملات `whereNumber` → 404 لغير الرقمي

---

## 8) Security Measures المطبقة

1. **لا ثقة بالعميل:** `user_id`/`total`/`subtotal`/`discount`/`shipping`/`unit_price`/`status`/`payment_status`/`role`/`verified_by`/`used_count` غير قابلة للتمرير (غير موجودة في rules + الـServices لا تستقبلها) — **مُختبَر صراحةً** (`test_checkout_ignores_forged_financial_fields`).
2. **IDOR Protection:** طلبات العميل عبر `findOwnedByUser` → 404 للغير (لا نكشف الوجود)؛ الأمنيات/الملف الشخصي معزولة بنيويًا.
3. **Admin gating:** وسيط `admin` + Policies (دفاع بطبقتين) — العميل على أي endpoint أدمن → 403.
4. **الملفات:** رفع إثبات الدفع يُتحقق من MIME الحقيقي/الحجم/الامتداد، يُخزَّن في Storage خاص (غير public) باسم عشوائي (لا اسم ملف عميل، لا traversal)، والوصول عبر endpoint أدمن يبثّه من Storage — **مُختبَر** (ملف text/plain بامتداد png → 422؛ مسارات خبيثة → 422).
5. **لا تسريب:** Resources تُخفي الحساس؛ `password_hash`/`remember_token` مخفيان؛ `used_count` للأدمن فقط — **مُختبَر**.
6. **Rate limiting** على login/checkout/uploads/api.
7. **لا Raw SQL، لا `unguard()`، لا `$guarded = []`** — كل الاستعلامات Eloquent parameterized.
8. **التدقيق:** `AuditLogService` الكاتب الوحيد؛ قبل/بعد مفلترة من الحساس (password/token/secret...) — **مُختبَر** (`test_audit_logs_contain_no_sensitive_keys`).
9. **الأخطاء:** رسائل آمنة موحدة؛ لا `exception/file/trace` في الاستجابات — **مُختبَر**.
10. **رقم الطلب المتسلسل** `LS-{id}` + معاملة واحدة + قيود UNIQUE = لا تكرار/لا حالة جزئية.

---

## 9) Domain Exceptions → HTTP Mapping (bootstrap/app.php)

| الاستثناء | HTTP | الحالة |
|---|---|---|
| `ValidationException` | **422** | Validation (تلقائي Laravel مع `errors`) |
| `AuthenticationException` | **401** | غير مصادق |
| `AccessDeniedHttpException` / `AuthorizationException` | **403** | ممنوع |
| `ModelNotFoundException` | **404** | غير موجود |
| `InsufficientStock` | **409** | تعارض حالة المخزون |
| `InvalidOrderTransition` / `InvalidPaymentTransition` | **409** | انتقال حالة غير مسموح |
| `ProductUnavailable` | **404** | منتج غير متاح |
| `InvalidCoupon` / `DomainException` | **422** | قاعدة أعمال |
| `InvalidArgumentException` (حارس مدخلات الـServices) | **422** | مدخل غير صالح |
| أخرى (غير متوقعة) | **500** | عام بلا تفاصيل داخلية |

---

## 10–11) Tests والنتيجة

```
php artisan test → Tests: 149 passed (531 assertions)
```

**الجديد (42 اختبارًا في `tests/Feature/Api/`):**
- **AuthTest (8):** register (role ثابت customer + تجاهل role/hash مزور)، validation (كلمة ضعيفة/إيميل مكرر)، login ناجح/فاشل (رسالة عامة)، تسجيل دخول أدمن، me/logout (التوكن يُحذف من الـDB)، guest → 401 على المحمي.
- **CheckoutApiTest (9):** نجاح ضيف بمجاميع خادمية، user_id من auth لا من body، كوبون + redemption، **مخزون غير كافٍ → 409 + ROLLBACK كامل**، كوبون منتهي/غير موجود → 422، كميات/حقول ناقصة → 422، InstaPay بإثبات مرفوع/بدونه، ملفات خبيثة + مسارات خبيثة → 422، خصم ثابت مقيد + شحن مجاني.
- **AuthorizationTest (7):** عميل → 403 على الأدمن، ضيف → 401، أدمن → 200، **IDOR طلب → 404**، قائمة الطلبات معزولة، تعديل ملف شخص آخر مستحيل، معرّفات غير موجودة → 404.
- **AdminCrudTest (9):** CRUD منتجات + خصم خادمي + مخزون + soft delete، فئات (أرشفة/حذف بمنتجات مرفوض)، كوبونات (نطاق/تفعيل/حذف)، مجموعات (رؤية/تحديث/حذف)، FAQs (ترقيم/نقل)، إعدادات (دمج لا مسح) + محافظات، اعتدال تقييمات + audit-logs Read-only، انتقال حالة طلب + قفزة → 409.
- **SecurityTest (9):** لا تسريب password/token في الاستجابات، لا ترقية role، تجاهل الحقول المالية المزورة كليًا، لا إنشاء كوبون من عميل، **used_count لا يتجاوز الحد** (الاستهلاك الذرّي)، لا مفاتيح حساسة في audit_logs، أخطاء بلا تفاصيل داخلية، منع تكرار التقييم، الموارد العامة بلا حقول إدارية.

---

## 12) مشاكل وقرارات معلقة

1. **رقم الطلب/المتسلسل** يعمل عبر placeholder `TMP-*` داخل المعاملة ثم `LS-{id}` — آمن ومختبر؛ لو أردت تنسيق `LS-0001` بادئة أصفار، يلزم عمود تسلسل منفصل (قرار تصميم مستقبلي).
2. **البريد الإلكتروني غير مُتحقق** (`email_verified_at` فارغ) — آلية التحقق (إرسال + تأكيد) لم تُبنَ (لم يُطلب؛ التصميم أبقى العمود جاهزًا).
3. **كلمة المرور المنسية** (password_reset_tokens موجود) — لم تُبنَ (مرحلة قادمة).
4. **إعادة المخزون عند الإلغاء** — لا تزال معلقة (قرار Business Logic سابق).
5. **Sanctum SPA (cookies httpOnly) vs Bearer tokens** — اخترنا Bearer للبساطة؛ الانتقال لـhttpOnly cookies تحسين مستقبلي.
6. **CORS** لم يُهيّأ — لازم قبل ربط الـFrontend React (المرحلة التالية).
7. **`APP_DEBUG`**: في Production يجب `APP_DEBUG=false` حتى لا تتسرب تفاصيل 500 (إعداد بيئة وليس كود).

---

## 13) ما لم يُنفَّذ ولماذا

- **ربط الـFrontend** — ممنوع صراحةً في هذه المرحلة.
- **بوابة Visa حقيقية / Webhook** — يتطلب حساب بوابة + مفاتيح؛ الـDB جاهز (`reference`, `idempotency_key` UNIQUE).
- **Email verification / password reset** — ميزات Auth إضافية لم تطلب.
- **ScentService / NoteService / AdminNotes** — CRUD ترافايال؛ يُضاف مع لوحة الأدمن الكاملة.
- **Governorate/Settings endpoints عامة إضافية** — المتاح يغطي الـflows الحالية.
- **تسجيل/إدارة ملفات أخرى (صور منتجات...)** — رفع صور المنتجات يحتاج قرار تخزين (public/private + CDN)؛ حاليًا `image` مسار نصي.

---

## 14) المرحلة التالية المقترحة

1. **CORS + ربط الـFrontend React** بالـAPI (تسجيل الدخول/المنتجات/الطلبات/الأدمن).
2. **Policies إضافية** عند الحاجة + **معالجة Webhooks الدفع** (Visa) مع `idempotency_key`.
3. **Email verification + password reset**.
4. **Unit tests لـPolicies** (PolicyTest لكل قاعدة) إذا أردت تغطية أدق.
