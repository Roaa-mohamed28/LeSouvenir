# REPOSITORIES_REPORT.md — تقرير مرحلة الـRepository Layer (Le Souvenir)

> **المرحلة:** Repository Layer فقط — Interfaces + Implementations (Data Access).
> **لم يُنفَّذ بعد:** Services / Controllers / API / Policies / Middleware / Checkout Service / Frontend.
> **البنية:** `backend/app/Repositories/Contracts/*Interface.php` + `backend/app/Repositories/*.php`.

---

## 1) أي الـModels حصلت على Repository ولماذا (7 من 22)

**قاعدة القرار:** Repository يُنشأ فقط عندما يكون للكيان **منطق استعلامات حقيقي غير تافه** (بحث/تصفية/تجميع/كتابة ذرّية/قفل صفوف/ترقيم صفحات) — أي ما يتجاوز CRUD البسيط. إنشاء Repository للوصول البسيط = طبقة فارغة (محظور صراحةً).

| # | الـRepository | لماذا يستحق | الـQuery Patterns (من الكود الحقيقي) |
|---|---|---|---|
| 1 | `ProductRepository` | أغنى منطق استعلامات | تصفية المتجر بالفئة/المجموعة + بحث LIKE + فرز سعر (`useFilteredProducts`)، المميز (`featured`)، صفحة المنتج بالـslug، بحث الأدمن (name/subtitle/category)، قفل `FOR UPDATE` للـCheckout، Pagination |
| 2 | `OrderRepository` | بحث + تجميعات | بحث الأدمن (رقم/عميل/إيميل/مدينة/محافظة) + تصفية حالة، طلبات العميل، آخر N طلب، `COUNT` بالحالة و`SUM(total)` للوحة التحكم |
| 3 | `ReviewRepository` | تصفية حالة + تجميع تقييمات | تقييمات المنتج المعتمدة فقط، `AVG`/`COUNT` لكل منتج (التصميم §8.2 D4)، قائمة الأدمن بالحالة، فحص UNIQUE |
| 4 | `CouponRepository` | مسار مالي حرج + كتابة ذرّية | استعلام الـCheckout (`code + is_active` + نطاقات + `FOR UPDATE`)، **الاستهلاك الذرّي المشروط** `used_count` (التصميم §5) |
| 5 | `UserRepository` | بحث حقيقي | صفحة عملاء الأدمن (`AdminCustomers`): بحث name/email/phone + استبعاد الأدمن + Pagination |
| 6 | `CategoryRepository` | قوائم بوجهين + بحث | قائمة المتجر (نشطة فقط + ترتيب)، قائمة الأدمن (الكل)، بالـslug |
| 7 | `CollectionRepository` | قوائم بوجهين + تحميل علاقات | مجموعات المتجر الظاهرة مع منتجاتها، قائمة الأدمن، بالـslug |

## 2) الـModels التي **لا** تحتاج Repository ولماذا (15)

| الـModel | السبب (بدون طبقة فارغة) |
|---|---|
| `Scent` | 14 صفًا ثابتًا — `orderBy`/`where slug` فقط (وصول ترافايال) |
| `Governorate` | قراءة كل Checkout لكن الاستعلام سطر واحد (`where is_active order by sort_order`) — الـCheckoutService يستعلم مباشرة |
| `ProductImage` | يُوصَل إليه حصريًا عبر `product->images()` — لا استعلام مستقل |
| `ProductScent`, `ProductCollection`, `CouponProduct`, `CouponCollection` | Pivots — يُدار عبر `belongsToMany` |
| `WishlistItem` | `user->wishlistProducts()` + `attach/detach` — لا استعلام معقد |
| `Note` | ملاحظات أدمن CRUD بسيط |
| `Faq` | CRUD + `orderBy('display_order')` |
| `Setting` | Key-Value singleton (`firstOrNew` + merge) |
| `AuditLog` | **كتابة فقط** من كود النظام (القراءة عبر فهرس `entity_type/entity_id` بسيطة — تُستعلم مباشرة في خدمة التدقيق مستقبلًا) |
| `CouponRedemption` | يُكتب داخل معاملة الـCheckout فقط؛ القراءة عبر `coupon->redemptions()` |
| `Payment` | يُكتب في الـCheckout/التحقق؛ القراءة عبر `order->payments()` |
| `OrderItem` | يُكتب في الـCheckout؛ القراءة عبر `order->items()` |

**القاعدة الموثقة:** الـServices تستعلم البيانات البسيطة عبر Eloquent مباشرة؛ وإذا ظهر نمط استعلام معقد لكيان ما لاحقًا، يُضاف له Repository حينها (لا استباقًا).

---

## 3) مسؤولية كل Repository (Data Access فقط)

| الـRepository | الاستعلامات الرئيسية |
|---|---|
| `ProductRepository` | `find`, `findBySlug`, `findWithRelations`, `findBySlugWithRelations`, `findByIdsForUpdate` (SELECT…FOR UPDATE للـCheckout), `paginateStorefront(filters)`, `paginateFeatured`, `paginateAdmin(filters)`, `count` |
| `OrderRepository` | `find`, `findWithRelations`, `findByNumber`, `findOwnedBy(userId, orderId)`, `paginateAdmin(filters)`, `paginateByUser`, `latestForDashboard`, `statusCounts`, `sumTotalByStatuses(statuses)`, `count` |
| `ReviewRepository` | `find`, `findForUserAndProduct`, `paginateApprovedForProduct`, `ratingSummaryForProducts` (AVG/COUNT), `paginateAdmin(status)` |
| `CouponRepository` | `find`, `findByCode`, `findActiveByCodeForUpdate` (نطاقات + قفل), `incrementUsedCount` (ذرّي مشروط), `paginateAdmin(search)` |
| `UserRepository` | `find`, `findByEmail`, `paginateCustomers(search)`, `countCustomers` |
| `CategoryRepository` | `find`, `findBySlug`, `listActiveOrdered`, `listAdmin`, `count` |
| `CollectionRepository` | `find`, `findBySlug`, `listVisibleWithProducts`, `listAdmin`, `count` |

**حدود صارمة (لا شيء مما يلي داخل الـRepositories):**
- ❌ لا Business Logic — تحقق انتهاء الكوبون/الحد الأدنى/النطاق = CheckoutService لاحقًا؛ قرار احتساب الإيراد (استبعاد الملغي) = Service.
- ❌ لا Authorization — `findOwnedBy` مجرد استعلام `user_id = ?`؛ من يمرر أي userId يقرره الـController/Policy.
- ❌ لا HTTP/Validation — لا FormRequests، لا طلبات.
- ❌ لا Raw SQL — كل الاستعلامات Eloquent Parameterized. الاستثناءان الموثّقان: `selectRaw('product_id, AVG(rating)…')` و`selectRaw('status, COUNT(*)…')` — تعبيرات تجميعية **ثابتة بلا أي مدخلات مستخدم** (لا خطر حقن).

---

## 4) نتيجة الاختبارات

**الأمر:** `vendor/bin/phpunit` (على قاعدة `lesouvenir_test` MySQL حقيقية، لأن الـMigrations تستخدم CHECK constraints بصيغة MySQL).

```
OK (32 tests, 85 assertions)
```

| الملف | الغطاء |
|---|---|
| `RepositoryBindingTest` | ربط كل Interface بتطبيقه عبر الحاوية (7) |
| `ProductRepositoryTest` | find/slug/relations، تصفية الفئة، فرز السعر، بحث LIKE، المميز، بحث الأدمن، `findByIdsForUpdate` (لا يعيد معرّفات غير موجودة)، count |
| `OrderRepositoryTest` | بالرقم/بالعلاقات، `findOwnedBy` (لا يسرّب طلبات الغير)، بحث/حالة الأدمن، طلبات المستخدم، `statusCounts`، `sumTotalByStatuses`، آخر N |
| `ReviewRepositoryTest` | المعتمدة فقط (تستبعد pending/hidden)، `AVG`+`COUNT` لكل منتج، فحص UNIQUE، قائمة الأدمن بالحالة |
| `CouponRepositoryTest` | `findActiveByCodeForUpdate` (يستبعد غير النشط + يحمّل النطاقات)، **الاستهلاك الذرّي**: بلا حد → ينجح دائمًا؛ عند الحد → يرفض ولا يزيد `used_count` |
| `UserRepositoryTest` | استبعاد الأدمن من قائمة العملاء، بحث بالاسم/الإيميل، count |
| `CategoryRepositoryTest` | النشطة فقط + ترتيب، الأدمن يشمل المؤرشفة |
| `CollectionRepositoryTest` | الظاهرة فقط + تحميل المنتجات، الأدمن يشمل المخفية |

**ملاحظة:** الاختبارات أثبتت أن الحماية المطبقة في الـModels تعمل فعليًا — محاولة تمرير `used_count`/`status` عبر `fill()` رُميت بـ`MassAssignmentException`، والقيد الفريد للمراجعات رفض تقييمين لنفس المستخدم/المنتج (تم تعديل بيانات الاختبار لتتوافق مع القيود، لا العكس).

---

## 5) Security Review سريع للـData Access

- [x] **Parameterized فقط** — كل LIKE/whereIn/where قيم مربوطة عبر Eloquent؛ صفر SQL مُدمج من المستخدم.
- [x] **لا Raw SQL** — استثناءان موثّقان بتعبيرات تجميعية ثابتة (§3).
- [x] **الوصول يمر عبر الـModels** — لا Query Builder خام على مستوى الـRepositories (كل شيء عبر Models) → حماية `$fillable`/الـcasts/soft-deletes سارية دائمًا.
- [x] **الاستعلامات الحساسة مقيّدة بالتصميم** — `findOwnedBy` يقصر على `user_id`، `paginateCustomers` يستبعد الأدمن، التقييمات تقرأ `approved` فقط، الكوبون يُقرأ نشطًا فقط في مسار الـCheckout.
- [x] **الكتابة الذرّية للمال** — `incrementUsedCount` compare-and-set على مستوى الـDB (يمنع تجاوز `usage_limit` تحت التزامن).
- [x] **قفل الصفوف** — `findByIdsForUpdate`/`findActiveByCodeForUpdate` جاهزان للاستدعاء داخل `DB::transaction` فقط (التصميم §3.2).
- [x] **لا تسريب** — الـRepositories لا تُسلسِل ولا تعرض أي شيء؛ الحقول الحساسة تبقى محمية في الـModels (§hidden).

**نقاط تحتاج حماية في الطبقات الأعلى (لاحقًا، وليست ثغرات):**
1. كل استدعاء `paginateAdmin`/`listAdmin`/`statusCounts` يجب أن يمر عبر Policy/`auth`+`role=admin` في الـControllers.
2. `findOwnedBy` يجب استدعاؤه بـ`auth()->id()` فقط — لا بمعرّف من الطلب.
3. `findByIdsForUpdate`/`findActiveByCodeForUpdate`/`incrementUsedCount` تُستدعى حصريًا داخل معاملة الـCheckout (لا خارجها).
4. قيمة `sumTotalByStatuses` قرار الـService: استبعاد `cancelled` (والنظر في `refunded`) عند احتساب الإيراد.

---

## 6) ملفات المرحلة

```
backend/app/Repositories/
├── Contracts/          (7 Interfaces)
│   ├── ProductRepositoryInterface.php
│   ├── OrderRepositoryInterface.php
│   ├── ReviewRepositoryInterface.php
│   ├── CouponRepositoryInterface.php
│   ├── UserRepositoryInterface.php
│   ├── CategoryRepositoryInterface.php
│   └── CollectionRepositoryInterface.php
├── ProductRepository.php / OrderRepository.php / ReviewRepository.php
├── CouponRepository.php / UserRepository.php / CategoryRepository.php
└── CollectionRepository.php
backend/tests/Feature/Repositories/   (8 ملفات اختبار + Concern مشترك)
```

**تعديلات جانبية:** `AppServiceProvider::register()` (ربط الـ7 Interfaces)، `phpunit.xml` (قاعدة `lesouvenir_test` بدل sqlite :memory: لأن الـMigrations MySQL)، حذف `ExampleTest` البديلة (الـFeature منها كان سيفشل بلا Routes).

**لم يُلمس الـFrontend، لا commit، ولا أي طبقة أعلى من الـRepositories.** جاهز للمرحلة التالية (Services) بعد مراجعتك.
