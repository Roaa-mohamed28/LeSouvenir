# FRONTEND_INTEGRATION_REPORT — CORS + ربط React بـLaravel API

> المرحلة: CORS → API Client → Auth Flow → Public Data → Checkout → Orders → Wishlist/Reviews → Admin.
> **لا commit — الـFrontend ظل بلا تغيير في الـUI/الـUX/الـworkflow (تبديل مصدر البيانات فقط).**

---

## 1) CORS Configuration

ملف جديد: `backend/config/cors.php` (لم يكن موجودًا — Laravel 12 لا ينشره افتراضيًا).

- `paths`: `api/*` + `sanctum/csrf-cookie`.
- `allowed_origins` (فقط المطلوبة فعليًا — **لا `*` مع credentials**):
  - `http://localhost:5173` (Vite dev server)
  - `http://127.0.0.1:5173` (نفس الخادم عبر IPv4)
  - `http://localhost:8000` (خادم Laravel المحلي)
- `supports_credentials: true` (لأن الـAuth يستخدم `Authorization: Bearer` عبر origins مختلفة).
- **تم التحقق فعليًا:** Preflight `OPTIONS` من `Origin: http://localhost:5173` يعيد `204` مع
  `Access-Control-Allow-Origin: http://localhost:5173` + `Allow-Credentials: true` + القوائم الصحيحة.
- أي origin آخر لا يحصل على CORS headers (لا فتح أوسع من اللازم).
- ⚠️ عند الإنتاج: استبدل القائمة بـالـdomain الفعلي للمتجر فقط.

## 2) API Client Architecture

مجلد جديد `src/api/` (لا fetch عشوائي داخل المكونات):

| ملف | المسؤولية |
|---|---|
| `src/api/client.ts` | fetch wrapper واحد: Base URL (`VITE_API_URL` أو `http://localhost:8000/api/v1`)، حقن `Bearer` token، معالجة موحدة للأخطاء، بث حدث `ls:unauthorized` عند 401، رسائل آمنة بلا تفاصيل داخلية |
| `src/api/endpoints.ts` | دوال Typed لكل endpoint (Auth/Public/Checkout/Customer/Admin) — مرآة لـLaravel Resources |
| `src/api/adapters.ts` | تحويل أشكال الـAPI إلى أنواع الـFrontend + **خريطة صور fallback من catalog** بنفس الـslug (بيانات عرض فقط) |

معالجة الأخطاء الموحدة: `401` (مسح الجلسة) / `403` / `404` / `409` (مخزون/انتقالات) / `422` (رسالة أول حقل Validation — الأكثر فائدة) / `429` / `500` (رسالة عامة) — بلا تسريب تفاصيل استثناءات.

## 3) Authentication Flow

- **Sanctum Bearer tokens** عبر الـAPI الموجود (Register/Login/Logout/Me).
- التوكن يُخزَّن في `localStorage` (`ls_token`) — **لا يُخزَّن role أبدًا**؛ الدور يُقرأ من `/me` خادميًا.
- `isAdmin` = نتيجة `/me` (`role === 'admin'`) — وليس أي flag مخزّن (حذفنا `ls_admin` القديم كليًا).
- عند إعادة التحميل: استعادة جلسة عبر `/me` + **`sessionReady`** يمنع توجيه `/admin` الخاطئ قبل اكتمال الفحص (Bug حقيقي اكتُشف وثُبّت في المتصفح).
- الأدمن لا يُسجَّل من endpoint عام؛ اعتمادياته في `backend/.env` (`ADMIN_EMAIL`/`ADMIN_PASSWORD`) — طُبِّقت لتطابق prefill شاشة AdminLogin للـdev المحلي فقط (لا credentials في الكود).
- Logout: حذف التوكن من الـDB عبر `/logout` + مسح الحالة.

## 4) الـFrontend APIs المرتبطة

| Domain | Endpoints المستخدمة |
|---|---|
| **Public** | `GET /products` (11 منتج + علاقات + تجميعات التقييمات) · `/collections` · `/categories` · `/faqs` · `/reviews` (جديد) · `/store/settings` · `/store/governorates` |
| **Auth** | `POST /register` · `/login` · `/logout` · `GET /me` |
| **Checkout** | `POST /checkout` (ids+كميات+snapshot فقط) · `POST /checkout/upload-proof` (multipart) |
| **Customer** | `GET /orders` · `GET /wishlist` + `POST /wishlist/{product}/toggle` · `POST /reviews` |
| **Admin** | Products CRUD + apply/remove-discount · Orders + status · Payments proof (Blob) · Customers · Coupons · Categories (+archive/restore) · Collections (+toggle) · Reviews (moderate/delete) · FAQs (+move) · Settings · Governorates · **`POST /admin/uploads/product-image` (جديد)** |

## 5) الصفحات/المكونات المعدّلة

- `src/context/StoreContext.tsx` — **القلب**: نفس الـinterface بالضبط، مصدر البيانات تحوّل من localStorage إلى الـAPI (مع seeds كـfallback فوري قبل الاستجابة).
- `src/components/checkout/CheckoutForm.tsx` — رفع إثبات الدفع عبر الـAPI (بدل Base64) + `placeOrder` async مع رسالة خطأ آمنة.
- `src/components/auth/AuthModal.tsx` — login/register حقيقيان + رسالة خطأ عند الفشل.
- `src/pages/AdminLogin.tsx` — دخول أدمن حقيقي (await + رفض غير الأدمن).
- `src/pages/Profile.tsx` — طلبات العميل من `/orders` (myOrders) بدل قائمة الأدمن.
- `src/pages/admin/AdminDashboard.tsx` — الإيراد **يستبعد `cancelled`** (يطابق قرار الـBackend §1.2).
- `src/pages/admin/AdminOrders.tsx` — عرض إثبات الدفع عبر endpoint محمي (Blob + Object URL) بدل `<img>` مباشر.
- `src/components/layout/AdminLayout.tsx` — توجيه محمي مع `sessionReady` (إصلاح طرد الأدمن عند التحديث).
- `src/types/index.ts` — حقول إضافية اختيارية فقط (`nameEn`, `dbId`, `paymentId`, `paymentStatus`) — لا تغيير في الشكل المعروض.

## 6) Static/Mock Data المستبدلة

- **محذوف من التخزين:** `ls_products` / `ls_collections` / `ls_customers` / `ls_reviews` / `ls_scents` / `ls_discounts` / `ls_faqs` / `ls_categoryCards` / `ls_settings` — الكتالوج الآن من الـAPI (لا persistence لبيانات المتجر في localStorage).
- باقٍ محليًا فقط: `ls_cart` + `ls_wishlist` (بيانات جلسة المستخدم — لا يُخزَّن فيها شيء حساس).
- `catalog.ts` بقي كـ**خريطة صور fallback** (الـDB لا يحمل URLs خارجية — قرار مرحلة الـDatabase) وكـseed فوري أثناء تحميل الـAPI. **لا يُستخدم كـBusiness Logic.**

## 7) Adapters/Mappers المضافة

`src/api/adapters.ts`:
- `adaptProduct` — category (object→string) + `badge` مشتق (خصم → "Sale"، مميز → "Best Seller" — لا عمود badge في الـDB) + `inStock` من `stock_quantity` (null = متاح) + scents من الـpivot.
- `adaptCollection` / `adaptCategoryCard` / `adaptFaq` / `adaptGovernorate` (name مركّب "Cairo / القاهرة" + `nameEn` للـCheckout) / `adaptSettings` (دمج مع المحافظات) / `adaptOrder` (snapshots، status capitalized، `dbId` للعمليات) / `adaptReview` (status مفقود = approved) / `adaptCoupon` / `adaptCustomer` / `adaptUser`.
- `buildScentIdMap` — slug العطر → معرّف رقمي (لبناء payloads الأدمن).

## 8) Security Checks المنفذة (فعليًا)

- ✅ Checkout يرسل **فقط** ids+كميات+scent_name+snapshot عميل+طريقة دفع+كوبون+proof_path — لا total/subtotal/discount/shipping/unit_price/status/payment_status/user_id (الـRequest يرفضها ضمنيًا، والسيرفر يحسب كل شيء — تحققنا من أرقام حقيقية: subtotal 42.97 = 2×8.99+24.99، discount 10%، shipping 40 لكايرو).
- ✅ إثبات الدفع: multipart → MIME/حجم/امتداد (خادمي) → Storage **خاص** باسم عشوائي → يُبث عبر endpoint أدمن فقط (لا `<img>` عام). `proof_path` يُرفض إن كان traversal/URL مطلق (اختبار).
- ✅ صور المنتجات (أدمن): endpoint جديد بفحص MIME/حجم/امتداد + تخزين public باسم عشوائي — **لا Base64 في الـDB**.
- ✅ IDOR/Authorization: لا يزال خادميًا (Policies + middleware) — الـFrontend يخفي الـUI فقط ولا يثق بأي قيمة منه.
- ✅ لا `unguard` / `$guarded = []` / Raw SQL جديدة في هذه المرحلة.
- ✅ رفض 401/403 يعرض رسائل عامة آمنة.

## 9) Backend Tests — قبل وبعد

- **قبل المرحلة:** 149 tests / 531 assertions (من API_LAYER_REPORT).
- **بعد:** `php artisan test` → **159 passed (562 assertions)** (+5 مواضيع جديدة): تجميعات rating/reviews_count المعتمدة، `/reviews` العام (معتمدة فقط + product_name)، نطاقات الكوبون (أدمن فقط)، رفع صورة المنتج (أدمن فقط + رفض ملفات خبيثة)، إحصاءات العملاء، رفض proof_path خبيث.

## 10) Frontend Tests — جديدة

- `vitest` (devDependency) + سكربت `npm test`.
- `src/api/__tests__/adapters.test.ts` (13) + `client.test.ts` (13) = **26/26 ناجحة**.
- تغطي: دقة التحويل (badge/fallback صور/status/نطاقات كوبون)، حقن التوكن، عدم تسريبه في الـURL، ترميز الأخطاء (422/500/شبكة)، حدث 401.
- `npm run typecheck` (tsc --noEmit) نظيف، و`npm run build` ناجح.

## 11) مشاكل/Mismatches اكتُشفت وحُلّت

1. **المنتجات لم تكن مُزرعة** → `ProductSeeder` جديد (تحويل ميكانيكي من catalog.ts: 11 منتج + 56 pivot عطور + 6 pivot مجموعات + خصم Oud & Musk محسوب 22.86%).
2. **الـresources لا تحمل rating/reviews** → تجميعات subquery على المعتمدة فقط (بلا N+1).
3. **قوائم الـproducts لم تكن eager-load العلاقات** (category/scents/collections/images) → `with([...])` في استعلامات المتجر/الأدمن.
4. **AdminDashboard يعرض إيرادًا يشمل الملغي** → يستبعد `cancelled` (قرار الـBackend §1.2).
5. **كوبونات العرض غير موجودة في الـDB** → `CouponSeeder` (WELCOME10/GIFT15 من catalog.ts + pivot المجموعات).
6. **AdminLogin prefilled لا يطابق اعتماديات الـDB** → ضبط `ADMIN_*` في `backend/.env` (المكان الآمن الموثق — لا credentials في كود).
7. **إثبات الدفع لا يُعرض من `<img>`** (توكن لا يصل للصور) → Blob عبر endpoint محمي + Object URL.
8. **Bug: تحديث صفحة `/admin` يطرد الأدمن** → `sessionReady` ينتظر `/me`.
9. **صور رفع الأدمن (data URLs) لا يمكن تخزينها في الـDB** → endpoint رفع آمن + تحويل data URL → File → مسار public (تطلب `php artisan storage:link` — نُفّذ).
10. **المحافظة تُرسل "Cairo / القاهرة" ولا تطابق جدول المحافظات** → adapter يحمل `nameEn` ويُرسله للـCheckout (الشحن 40 لكايرو صحيح الآن).

## 12) ما لم يُربَط ولماذا

| غير مربوط | السبب |
|---|---|
| **AdminScents / AdminNotes** | لا Backend لهما (خارج قائمة الأدمن المطلوبة) — تبقى إدارة محلية موثقة. |
| **صورة الكوبون/الـbanner** | الصور المُرفعة (data URLs) تُرفع للـStorage عند الحفظ — عدا banner homepage في `AdminSettings` (نُفّذ عبر نفس endpoint). |
| **مراجعات الضيوف** | `POST /reviews` يتطلب auth — ضيف يضيف تقييمًا يبقى محليًا (demo) حتى تسجيل الدخول. |
| **البحث/الفرز الخادمي** | الـFrontend يفلتر/يرتّب محليًا (نفس السلوك الحالي) — الـAPI يدعمها (category/collection/search/sort) للاستخدام لاحقًا. |
| **Email verification / password reset / Visa gateway** | خارج نطاق المرحلة (موثق سابقًا). |
| **Webhooks الدفع / إعادة المخزون عند الإلغاء** | قرارات معلقة من مراحل سابقة. |

## 13) المرحلة التالية المقترحة

1. **Scent/Notes endpoints** في الـBackend (لوحة أدمن كاملة) + ربط صفحتي AdminScents/AdminNotes.
2. **Webhooks بوابة Visa** + معالجة `refunded/failed` وإعادة المخزون عند الإلغاء.
3. **اختبارات E2E** (Playwright) للـflows الحرجة: تسجيل → سلة → Checkout بكوبون → تعديل حالة من الأدمن.
4. **Email verification + reset password** (تدقيق أمني كامل).
5. **نشر Production**: CORS domain واحد + HTTPS + ترحيل `.env` للإنتاج.

---
**الخلاصة:** المتجر يعمل الآن من Laravel API حقيقي (11 منتجًا، مجموعات، فئات، FAQs، محافظات، كوبونات، طلبات) — تم التحقق في المتصفح (homepage/shop/admin dashboard/orders) وعبر API E2E (register → login → checkout visa/instapay + proof → admin orders → بث الإثبات). لا commit، والـUI/UX كما هو.
