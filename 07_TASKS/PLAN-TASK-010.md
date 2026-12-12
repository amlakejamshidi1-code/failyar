# Plan for TASK-010: ثبت و مدیریت تقاضاها + تطبیق ساده

> نسخه ۲ — ۲۰۲۶-۱۲-۱۲ — وضعیت: **تأییدشده** با تصمیم‌های هماهنگ‌کننده
> پیش‌نیاز: TASK-009 (مشتریان) — Done، گزارش: `07_TASKS/REVIEW-TASK-009.md`.

---

## ۱. هدف

پیاده‌سازی ماژول **درخواست‌ها (تقاضاها)** و **تطبیق ساده**:

- **فهرست تقاضاها** (صفحه ۷: `desktop/07-demands.png`، `mobile/07-demands.png`)
- **فرم ثبت/ویرایش تقاضا** متصل به مشتری موجود
- **فهرست کارتی** با فیلتر بخش، وضعیت و جست‌وجو؛ بستن/باز کردن تقاضا
- **تطبیق ساده** (صفحه ۸: `desktop/08-matching.png`): پیشنهاد ملک‌های فعال با وضعیت «مطابق / ناسازگار / نامشخص» و **اتصال دستی** ملک به تقاضا (جدول `demand_property_match`)
- **نمای کلی تطبیق** (`/matching`): تقاضاهای باز با شمارش مطابق/نامشخص/ناسازگار
- تکمیل تب «تقاضاها» در جزئیات مشتری و شمارندهٔ «تقاضاهای فعال» داشبورد

---

## ۲. مراجع اجباری

| منبع | مسیر |
|---|---|
| تصویر مرجع فهرست | `03_DESIGN/references/desktop/07-demands.png`، `mobile/07-demands.png` |
| تصویر مرجع تطبیق | `03_DESIGN/references/desktop/08-matching.png`، `mobile/08-matching.png` |
| اسکرین‌ها | `03_DESIGN/SCREENS.md` — ردیف ۷ و ۸ |
| سیستم طراحی | `03_DESIGN/DESIGN_SYSTEM.md` — Lime Frost، ایران‌یکان، RTL |
| نیازمندی محصول | `01_PRODUCT/REQUIREMENTS.md` — بند ۳ و بند ۸ |
| تصمیم‌ها | `02_ARCHITECTURE/DECISIONS.md` — ۸، ۹، ۱۰، ۱۵، ۳۵ |
| اسکیمای داده | `02_ARCHITECTURE/DATABASE_SCHEMA.md` — `demands` و `demand_property_match` |

---

## ۳. تصمیم‌های نهایی بند ۴ (پس از تأیید کاربر: «بر اساس نظرات خودت انجام بده»)

| # | تصمیم | نتیجه |
|---|---|---|
| ۱ | جدول‌ها و یکتایی | ✅ بدون تغییر: `demands` + `demand_property_match`، یکتایی `demand_id+property_id`، حذف نرم فقط برای `demands` |
| ۲ | بودجهٔ رهن/اجاره | ✅ **افزودن `min_rent`/`max_rent`** — `properties` هم ودیعه و هم اجارهٔ ماهانه دارد؛ بدون این دو ستون، تطبیق رهن کور است |
| ۳ | تغییر نوع مشتری | ❌ **رد خودکار** — فقط نشانهٔ راهنما در فرم نشان داده می‌شود؛ نوع مشتری دست‌نخورده می‌ماند |
| ۴ | مالکیت تقاضا | ✅ `assigned_user_id` پیش‌فرض از مشاور مشتری؛ فقط مدیر تغییر می‌دهد؛ Policy مثل مشتری |
| ۵ | وضعیت | ✅ `active`/`closed`؛ بسته در تطبیق پیش‌فرض نمی‌آید و در شمارندهٔ داشبورد شمرده نمی‌شود |
| ۶ | الگوریتم تطبیق | ✅ سه وضعیت با دلیل؛ محاسبه در هر بار خواندن، بدون ذخیرهٔ وضعیت |
| ۷ | صفحهٔ `/matching` | ✅ **نمای کلی** تقاضاهای باز + شمارش سه‌گانه برای هر تقاضا، نه منوی انتخاب ساده |
| ۸ | چیدمان فهرست | ✅ کارت (نه جدول)، ۲۰ در صفحه |
| ۹ | اتصال دوسویه | ✅ فقط سمت تقاضا؛ بخش «تقاضاهای متصل» در جزئیات ملک ساخته نمی‌شود |
| ۱۰ | داشبورد | ✅ شمارندهٔ واقعی «تقاضاهای فعال» |

### دو تصمیم تکمیلی (از تصویر مرجع)

- **اتصال برای ملک ناسازگار غیرفعال است** — تصویر ۸ دکمهٔ «اتصال (غیرفعال)» را نشان می‌دهد. برای اتصال، بازهٔ تقاضا باید اصلاح شود. (ناسازگار یعنی داده قطعاً بیرون بازه است.)
- **ترتیب کارت‌های تطبیق:** مطابق → نامشخص → ناسازگار، سپس جدیدترین. تصویر مرجع ترتیب مشخصی ندارد؛ این ترتیب کار مفیدتری می‌سازد.

---

## ۴. مدل داده

### جدول `demands`

| ستون | نوع | توضیح |
|---|---|---|
| `id` | BIGINT UNSIGNED | کلید اصلی |
| `agency_id` | FK → `agencies` (restrict) | فقط از نشست |
| `customer_id` | FK → `customers` (restrict) | همان آژانس |
| `assigned_user_id` | FK → `users` (nullOnDelete), nullable | مشاور مسئول |
| `listing_section` | VARCHAR(50) | مسکونی/تجاری/اداری/زمین |
| `deal_type` | VARCHAR(20) | sale/rent |
| `property_type` | VARCHAR(50), nullable | آپارتمان/ویلا/… |
| `min_price` | BIGINT UNSIGNED, nullable | فروش: قیمت / رهن: ودیعه |
| `max_price` | BIGINT UNSIGNED, nullable | |
| `min_rent` | BIGINT UNSIGNED, nullable | **تازه** — اجارهٔ ماهانهٔ موردنظر (فقط رهن) |
| `max_rent` | BIGINT UNSIGNED, nullable | |
| `min_area_sqm` | DECIMAL(8,2), nullable | |
| `max_area_sqm` | DECIMAL(8,2), nullable | |
| `area_name` | VARCHAR(255), nullable | محدوده |
| `notes` | TEXT, nullable | |
| `status` | VARCHAR(20) | active/closed |
| `timestamps` + `deleted_at` | | |

ایندکس‌ها: `(agency_id, status)`، `(agency_id, customer_id)`، `(agency_id, listing_section, deal_type)`، `(agency_id, assigned_user_id)`، `(agency_id, deleted_at)`.

### جدول `demand_property_match`

| ستون | نوع | توضیح |
|---|---|---|
| `id` | BIGINT UNSIGNED | |
| `agency_id` | FK → `agencies` (restrict) | |
| `demand_id` | FK → `demands` (cascade) | |
| `property_id` | FK → `properties` (cascade) | |
| `connected_by_user_id` | FK → `users` (restrict) | |
| `created_at` | TIMESTAMP | یکتایی `(demand_id, property_id)` |

### مدل‌ها

- `Demand`: `BelongsToAgency`، `SoftDeletes`، روابط `customer()`، `assignedUser()`، `matches()`، `matchedProperties()`؛ scope `visibleTo`، `active`؛ `resolveRouteBindingQuery`.
- `DemandPropertyMatch`: `BelongsToAgency`، بدون `SoftDeletes`، `UPDATED_AT = null`، روابط `demand()`، `property()`، `connectedBy()`.

---

## ۵. الگوریتم تطبیق

کاندیدها: ملکِ همان آژانس با `listing_section` و `deal_type` یکسان و `status=active` (و قابل مشاهده برای کاربر).

| وضعیت | قاعده | نمونهٔ دلیل |
|---|---|---|
| **ناسازگار** | قیمت/ودیعه یا اجاره یا متراژ قطعاً بیرون بازه | «بودجه و متراژ بالاتر از درخواست» |
| **نامشخص** | دادهٔ لازم ثبت نشده (قیمت توافقی، متراژ خالی) | «قیمت ثبت‌نشده — نیازمند بررسی» |
| **مطابق** | همهٔ بازه‌های تعیین‌شده رعایت شده‌اند | «قیمت و متراژ در بازهٔ درخواست» |

- ناسازگاری قطعی بر نامشخصی مقدم است.
- بازه‌ای که در تقاضا تعیین نشده، بررسی نمی‌شود.
- در رهن: `deposit_amount` با بازهٔ ودیعه و `monthly_rent` با بازهٔ اجاره مقایسه می‌شود.
- هیچ وضعیتی ذخیره نمی‌شود؛ هر بار از دادهٔ فعلی محاسبه می‌شود.

---

## ۶. ساختار کد

| فایل | نقش |
|---|---|
| `database/migrations/2026_12_12_000006_create_demands_table.php` | جدول تقاضا |
| `database/migrations/2026_12_12_000007_create_demand_property_match_table.php` | جدول اتصال |
| `app/Models/{Demand,DemandPropertyMatch}.php` | مدل‌ها |
| `app/Policies/DemandPolicy.php` | مجوزها |
| `app/Http/Controllers/DemandController.php` | فهرست/فرم/CRUD/بستن/باز کردن/حذف |
| `app/Http/Controllers/DemandMatchingController.php` | صفحهٔ تطبیق + اتصال/قطع |
| `app/Http/Controllers/MatchingOverviewController.php` | نمای کلی `/matching` |
| `app/Http/Requests/{StoreDemandRequest,UpdateDemandRequest}.php` | اعتبارسنجی |
| `app/Support/{DemandFilters,DemandMatching,DemandOptions}.php` | فیلتر، الگوریتم، برچسب‌ها |
| `resources/views/demands/*` | فهرست، فرم، کارت، صفحهٔ تطبیق |
| `resources/views/matching/index.blade.php` | نمای کلی |
| `public/js/demands.js` | راهنمای نوع مشتری، ارسال خودکار فیلترها |
| `public/css/app.css` | استایل کارت تقاضا و تطبیق |

---

## ۷. مسیرها

داخل گروه `auth` + `account.active`:

```
GET    /demands                              demands.index
GET    /demands/create                       demands.create   (?customer_id=)
POST   /demands                              demands.store
GET    /demands/{demand}/edit                demands.edit
PUT    /demands/{demand}                     demands.update
PATCH  /demands/{demand}/close               demands.close
PATCH  /demands/{demand}/reopen              demands.reopen
DELETE /demands/{demand}                     demands.destroy
GET    /demands/{demand}/matching            demands.matching
POST   /demands/{demand}/matching/{property} demands.matching.connect
DELETE /demands/{demand}/matching/{property} demands.matching.disconnect
GET    /matching                             matching.index
```

---

## ۸. قواعد اعتبارسنجی

- **مشتری:** الزامی، همان آژانس، و قابل مشاهده برای کاربر.
- **بخش/نوع معامله:** الزامی از `PropertyOptions`؛ **نوع ملک:** اختیاری.
- **بودجه:** هر دو اختیاری؛ اگر هر دو باشند `min ≤ max`؛ مبلغ تومان صحیح.
- **اجارهٔ ماهانه:** فقط برای `deal_type=rent`؛ برای فروش نادیده گرفته و صفر می‌شود.
- **متراژ:** هر دو اختیاری؛ اگر هر دو باشند `min ≤ max`.
- **مشاور مسئول:** فقط مدیر؛ پیش‌فرض مشاور مشتری.
- **اتصال:** فقط ملک فعال، همان آژانس، همان بخش/نوع معامله، و وضعیت غیرناسازگار؛ تکراری ⇒ پیام.

---

## ۹. چیدمان

### ۹-۱. فهرست تقاضاها (`/demands`) — تصویر ۷
سرصفحه «درخواست‌ها» + «ثبت تقاضا»؛ نوار فیلتر (بخش، وضعیت، جست‌وجوی نام مشتری/محدوده)؛ شبکهٔ کارت ۴ ستون دسکتاپ / تک‌ستون موبایل: نشان وضعیت + نام مشتری + «متقاضی · نوع معامله» + ردیف‌های بخش/محدوده/بودجه/متراژ + دکمهٔ «مشاهده تطبیق» (باز) یا «باز کردن تقاضا» (بسته).

### ۹-۲. فرم ثبت/ویرایش
مشتری (select با نوع مشتری در `data-type`)، بخش، نوع معامله، نوع ملک، بودجه (ودیعه/قیمت)، اجارهٔ ماهانه (فقط رهن)، متراژ، محدوده، یادداشت، مشاور مسئول (مدیر). راهنمای غیرمسدودکننده وقتی مشتری «مالک» است.

### ۹-۳. صفحهٔ تطبیق (`/demands/{demand}/matching`) — تصویر ۸
کارت خلاصهٔ تقاضا با نشان وضعیت؛ نوار آمار و فیلترها (فقط فعال، محدوده، بازهٔ قیمت، بازهٔ متراژ)؛ کارت ملک با کد، عنوان، قیمت، وضعیت و دلیل، دکمهٔ اتصال (برای ناسازگار غیرفعال).

### ۹-۴. نمای کلی (`/matching`)
کارت تقاضاهای باز + سه شمارنده (مطابق/نامشخص/ناسازگار) + دکمهٔ «مشاهده تطبیق».

### ۹-۵. تب تقاضاها در جزئیات مشتری
کارت تقاضاهای همان مشتری + «افزودن تقاضا» با مشتری پیش‌پر.

---

## ۱۰. آزمون‌ها

- **Unit:** `DemandMatching` (قیمت، متراژ، دادهٔ خالی، رهن+اجاره، تقدم ناسازگاری)، `DemandFilters`، `DemandOptions`.
- **Feature:** CRUD مدیر؛ مشاور `own` فقط رکورد خودش (۴۰۴)؛ مشاور `agency` مشاهده بدون ویرایش (۴۰۳)؛ تقاضای آژانس دیگر ۴۰۴؛ مشتری آژانس دیگر رد؛ `assigned_user_id` فقط مدیر؛ بستن/باز کردن؛ حذف نرم؛ اتصال (یکتایی، آژانس دیگر، ناسازگار، قطع اتصال)؛ اعتبارسنجی بازه‌ها؛ اجارهٔ ماهانه فقط رهن.
- **Browser:** ۱۴۴۰ و ۳۹۰ برای فهرست، فرم، تطبیق، نمای کلی.

---

## ۱۱. معیارهای پذیرش

1. مایگریشن‌ها بدون خطا با ایندکس و FK.
2. تقاضا فقط برای مشتری همان آژانس؛ تقاضای آژانس دیگر ۴۰۴.
3. مدیر CRUD + بستن/باز کردن؛ مشاور مطابق Policy.
4. فهرست با فیلتر بخش/وضعیت و جست‌وجو، صفحه‌بندی ۲۰، حالت خالی.
5. `min ≤ max` برای بودجه، اجاره و متراژ سمت سرور.
6. تقاضای بسته در تطبیق و شمارنده نمی‌آید و قابل باز کردن است.
7. تطبیق سه‌وضعیتی با دلیل کوتاه.
8. اتصال فقط با اقدام صریح، غیرفعال برای ناسازگار، بدون تکرار، قابل قطع.
9. تب تقاضاهای مشتری و شمارندهٔ داشبورد با دادهٔ واقعی.
10. جداسازی آژانس در همهٔ مسیرها با آزمون منفی.
11. `php artisan test` کامل پاس.
12. بررسی مرورگر ۱۴۴۰ و ۳۹۰ بدون خطا و سرریز.
13. مستندات به‌روز و گزارش بازبینی PASS.

---

## ۱۲. ریسک‌ها

- **حجم کاندیدها:** برای آژانس بزرگ، بار همهٔ ملک‌های هم‌بخش سنگین می‌شود؛ در MVP با سقف ۶۰ کارت و صفحه‌بندی مدیریت می‌شود.
- **اتصال غیرفعال برای ناسازگار:** کاربر باید بازهٔ تقاضا را اصلاح کند؛ در راهنما نوشته می‌شود.
- **حذف نرم + اتصال:** اتصال‌ها با تقاضای آرشیوشده باقی می‌مانند و در نمایش فیلتر می‌شوند.
