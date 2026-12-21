# Plan — TASK-021: امکانات و برچسب برای مشتری و تقاضا

> تاریخ: ۲۰۲۶-۱۲-۲۱ · هماهنگ‌کننده: crm-lead · وضعیت: **منتظر تأیید محمد (مرحلهٔ approve)** — این وظیفه migration دارد و طبق AGENTS.md بدون تأیید صریح شروع نمی‌شود.
> مبنا: `07_TASKS/NEXT-ACTIONS.md` گام ۹ آیتم ۳ · `07_TASKS/BACKLOG.md` ردیف TASK-021.
> مرجع: `00_PROJECT/CONSTRAINTS.md` (جداسازی `agency_id`، RTL، تاریخ شمسی، مبلغ تومان عدد صحیح)، `02_ARCHITECTURE/DATABASE_SCHEMA.md`، تصمیم ۵۵ (ادغام مشتری)، تصمیم ۵۶ (تطبیق).

## هدف

امکانات و برچسب‌ها که امروز فقط روی ملک وجود دارند، روی مشتری و تقاضا هم در دسترس باشند: در فرم ثبت/ویرایش انتخاب شوند، در صفحهٔ جزئیات و کارت‌ها دیده شوند، و در فهرست‌ها فیلتر شوند — با همان فهرست مشترک امکانات/برچسب‌های آژانس و همان قواعد جداسازی داده.

## وضعیت فعلی (شواهد امروز)

1. **جداول پایه موجودند:** `amenities` و `tags` با `agency_id`، `slug`، `sort_order`، `is_active` و یکتایی `(agency_id, slug)`؛ `Amenity` گروه هم دارد (`DATABASE_SCHEMA.md`).
2. **الگوی pivot ملک:** `property_amenity` و `property_tag` فقط دو ستون FK با `cascadeOnDelete` و کلید اصلی مرکب `(property_id, X_id)`؛ بدون `agency_id`، بدون timestamp.
3. **روابط ملک:** `app/Models/Property.php:112,120` — `amenities()` و `tags()` از نوع `BelongsToMany`؛ `Amenity::properties()` و `Tag::properties()` معکوس‌اند.
4. **اعتبارسنجی ملک:** `app/Http/Requests/StorePropertyRequest.php:59–75` — `amenities` آرایهٔ حداکثر ۵۰ و `tags` حداکثر ۱۰، هر عضو `distinct` و `Rule::exists(...)->where('agency_id', $agencyId)->where('is_active', true)`.
5. **نوشتن:** `app/Http/Controllers/PropertyController.php:84–85,136–137` — `sync()` داخل همان `DB::transaction` ثبت/ویرایش.
6. **فرم:** `resources/views/properties/partials/_amenities-form.blade.php` (چک‌باکس گروه‌بندی‌شده) و `_tags-form.blade.php` (listbox سفارشی با `data-tag-field`، سقف ۱۰). هر دو به `$property` گره خورده‌اند.
7. **فیلتر ملک:** `app/Support/PropertyFilters.php:92–100` — امکانات AND (`whereHas` به‌ازای هر شناسه)، برچسب OR (`whereIn`)؛ چیپ‌ها و `without('amenity-N')`/`without('tag-N')` در خطوط ۱۴۳–۱۶۶ و ۲۱۵–۲۳۵.
8. **فیلتر مشتری/تقاضا:** `CustomerFilters` و `DemandFilters` هیچ امکانات/برچسبی ندارند؛ فهرست‌ها هم نوار فیلتر امکانات/برچسب ندارند.
9. **فرم‌ها:** `customers/partials/_form.blade.php` و `demands/partials/_form.blade.php` بخش امکانات/برچسب ندارند؛ فقط `properties/create|edit.blade.php` اسکریپت `js/amenities-tags.js` را بار می‌کنند.
10. **صفحهٔ جزئیات:** `customers/show.blade.php` پنج تب دارد؛ تقاضا صفحهٔ `show` ندارد و در فهرست و تب مشتری با `demands/partials/_card.blade.php` نمایش داده می‌شود.
11. **ادغام مشتری:** `CustomerController::mergeInto` فقط `type` را جمع و `notes` را پیوند می‌زند؛ امکانات/برچسبی وجود ندارد که منتقل شود.
12. **تطبیق:** تصمیم ۵۶ گزینهٔ «امتیازدهی بر پایهٔ امکانات/برچسب/سال ساخت» را رد کرده؛ این وظیفه نباید آن را برگرداند.

## تصمیم‌های اجرایی (پیشنهادی — نیازمند تأیید)

**۱ — چهار جدول pivot، هم‌شکل با ملک**

| جدول | ستون‌ها | کلید |
|---|---|---|
| `customer_amenity` | `customer_id`, `amenity_id` | مرکب `(customer_id, amenity_id)` |
| `customer_tag` | `customer_id`, `tag_id` | مرکب `(customer_id, tag_id)` |
| `demand_amenity` | `demand_id`, `amenity_id` | مرکب `(demand_id, amenity_id)` |
| `demand_tag` | `demand_id`, `tag_id` | مرکب `(demand_id, tag_id)` |

- هر دو FK با `cascadeOnDelete`، بدون timestamp، بدون `id`.
- **بدون `agency_id`** (پیشنهاد): مثل `property_amenity`/`property_tag`. دلیل: هر دو سر رابطه از قبل با اسکوپ آژانس محدودند و شناسه‌ها فقط از طریق `Rule::exists(...)->where('agency_id', ...)` وارد می‌شوند؛ ستون اضافه فقط ایندکس و سطح حمله می‌آورد.
- اگر `agency_id` بخواهید، هر چهار جدول یکسان می‌شوند و `DATABASE_SCHEMA.md` هم به‌روز می‌شود.
- Migrationها: `2026_12_21_000011` تا `2026_12_21_000014`، هر جدول یک فایل، با `down()` که فقط همان جدول را drop می‌کند (بدون دست‌زدن به داده‌های موجود).

**۲ — روابط مدل**
- `Customer::amenities()`/`tags()` و `Demand::amenities()`/`tags()` به‌صورت `BelongsToMany`، دقیقاً هم‌شکل `Property`.
- معکوس‌ها: `Amenity::customers()`/`demands()` و `Tag::customers()`/`demands()`.
- اسکوپ‌های `scopeWithAmenities`/`scopeWithTags` در `Property` الگو گرفته می‌شوند تا ایجرلود با `active()` و ترتیب `sort_order` یک‌جا باشد (پرهیز از N+1).

**۳ — اعتبارسنجی**
- در `StoreCustomerRequest`/`UpdateCustomerRequest` و `StoreDemandRequest` (که `UpdateDemandRequest` از آن ارث می‌برد) همان قواعد ملک تکرار می‌شود: `amenities` حداکثر ۵۰، `tags` حداکثر ۱۰، هر عضو `integer|distinct` و `exists` محدود به آژانس و `is_active`.
- پیام‌ها و `attributes()` فارسی، هم‌سنگ بقیهٔ فیلدها.
- `agency_id` همچنان از نشست خوانده می‌شود؛ هیچ ورودی‌ای آن را تعیین نمی‌کند.

**۴ — نوشتن**
- `CustomerController::store/update` و `DemandController::store/update`: `sync()` امکانات و برچسب داخل همان `DB::transaction` موجود، پس از `save()`.
- در `payload()` این دو کلید `unset` می‌شوند تا روی مدل `fill` نشوند (همان الگوی `assigned_user_id`).

**۵ — فرم‌ها (بدون تکرار سه‌باره)**
- دو partial مشترک در `resources/views/components/` به‌صورت کامپوننت ناشناس Blade: `<x-amenities-form :groups="$amenityGroups" :selected="$selectedAmenityIds" />` و `<x-tags-form :tags="$tags" :selected="$selectedTagIds" />`.
- فرم ملک هم به همان کامپوننت‌ها منتقل می‌شود؛ متن راهنما عمومی می‌شود («حداکثر ۱۰ برچسب» به‌جای «برای هر ملک»).
- فرم مشتری و تقاضا این دو بخش را بین فیلدهای اصلی و یادداشت می‌گیرند.
- `customers/create|edit.blade.php` و `demands/create|edit.blade.php` هم `js/amenities-tags.js` را با `Assets::url()` بار می‌کنند (تصمیم ۴۶).
- شناسه‌های DOM ویجت برچسب (`tag-input`/`tag-options`) در هر صفحه یکتاست، چون هر صفحه یک فرم دارد؛ در صورت نیاز به دو فیلد در یک صفحه، شناسه‌ها از یک پیشوند prop می‌آیند.

**۶ — نمایش**
- `customers/show.blade.php`: چیپ‌های امکانات و برچسب در تب «اطلاعات» (حالت خالی: بخش پنهان).
- `demands/partials/_card.blade.php`: نشان برچسب‌ها مثل `properties/_card.blade.php` (`take(3)` + `+N`)، و شمارش امکانات به‌صورت متن کوتاه.
- فهرست‌ها این روابط را ایجرلود می‌کنند تا نمایش، کوئری اضافه نسازد.

**۷ — فیلترها**
- `CustomerFilters` و `DemandFilters` پارامترهای `amenities[]` (AND) و `tags[]` (OR) می‌گیرند؛ همان `idList()` پاک‌ساز و همان چیپ‌ها و `without('amenity-N')`/`without('tag-N')` از `PropertyFilters` الگو می‌شوند.
- `customers/index.blade.php` و `demands/index.blade.php` نوار فیلتر امکانات (چک‌باکس گروهی) و برچسب (multi-select) می‌گیرند، هم‌چیدمان `properties/index.blade.php:113–146`.
- کنترلرها `amenityGroups` و `tagOptions` را پاس می‌دهند (همان `amenityGroups()`/`activeTags()` که امروز خصوصیِ `PropertyController` است؛ به یک کلاس مشترک مثل `App\Support\TagOptions`/`AmenityGroups` منتقل می‌شود تا سه کنترلر یک منبع داشته باشند).

**۸ — ادغام مشتری**
- در `mergeInto` (شاخهٔ ثبت با شمارهٔ تکراری) امکانات/برچسب فرم با `syncWithoutDetaching` روی مشتری هدف جمع می‌شوند؛ موارد موجود هدف حذف نمی‌شوند.
- ادغام دو رکورد از صفحهٔ `customers/merge` هم اگر لازم شد همان قاعده را می‌گیرد (در پلن باز است — سؤال ۳).

**۹ — تطبیق دست‌نخورده**
- امکانات/برچسب تقاضا هیچ تأثیری بر `DemandMatching`، امتیاز یا وضعیت سه‌وضعیتی ندارد؛ فقط سازمان‌دهی، نمایش و فیلتر است. تصمیم ۵۶ نقض نمی‌شود.

**۱۰ — مجوز**
- مجوز تازه‌ای ساخته نمی‌شود: هر کس رکورد را `update` کند می‌تواند امکانات/برچسب آن را هم بگذارد؛ فهرست پایه همچنان مدیر-only است (`AmenityPolicy`/`TagPolicy`).
- خواندن از طریق همان `view` روی مشتری/تقاضا و `visibleTo` انجام می‌شود.

## فایل‌های تحت تأثیر

| فایل | نقش |
|---|---|
| `laravel/database/migrations/2026_12_21_000011..000014_*` (جدید) | چهار جدول pivot |
| `laravel/app/Models/{Customer,Demand,Amenity,Tag}.php` | روابط دوطرفه + اسکوپ ایجرلود |
| `laravel/app/Http/Requests/{Store,Update}CustomerRequest.php` | قواعد امکانات/برچسب |
| `laravel/app/Http/Requests/StoreDemandRequest.php` | همان (وارث: `UpdateDemandRequest`) |
| `laravel/app/Http/Controllers/CustomerController.php` | `sync`، ایجرلود، فیلترها، گزینه‌های فرم، ادغام |
| `laravel/app/Http/Controllers/DemandController.php` | همان |
| `laravel/app/Support/CustomerFilters.php` | `amenities[]`/`tags[]` + چیپ + `without` |
| `laravel/app/Support/DemandFilters.php` | همان |
| `laravel/app/Support/AmenityGroups.php` یا کلاس مشترک گزینه‌ها | استخراج `amenityGroups()`/`activeTags()` از `PropertyController` |
| `laravel/resources/views/components/{amenities-form,tags-form}.blade.php` (جدید) | دو partial مشترک |
| `laravel/resources/views/properties/partials/_amenities-form.blade.php` و `_tags-form.blade.php` | جایگزینی با کامپوننت (یا حذف) |
| `laravel/resources/views/customers/partials/_form.blade.php` | دو بخش تازه |
| `laravel/resources/views/demands/partials/_form.blade.php` | دو بخش تازه |
| `laravel/resources/views/customers/{create,edit}.blade.php` | بارگذاری `amenities-tags.js` |
| `laravel/resources/views/demands/{create,edit}.blade.php` | همان |
| `laravel/resources/views/customers/show.blade.php` | چیپ‌های امکانات/برچسب |
| `laravel/resources/views/demands/partials/_card.blade.php` | نشان برچسب و شمارش امکانات |
| `laravel/resources/views/customers/index.blade.php` | فیلتر امکانات/برچسب |
| `laravel/resources/views/demands/index.blade.php` | همان |
| `laravel/public/css/app.css` | فقط افزودن: کلاس‌های چیپ نمایشی در صورت نیاز |
| `laravel/tests/Feature/Customers/CustomerAmenitiesTagsTest.php` (جدید) | فرم، ذخیره، جداسازی آژانس، فیلتر، ادغام |
| `laravel/tests/Feature/Demands/DemandAmenitiesTagsTest.php` (جدید) | همان برای تقاضا |
| `laravel/tests/Feature/Properties/PropertyAmenitiesTagsTest.php` | فقط اگر کامپوننت مشترک، مارکاپ را تغییر داد |

## خارج از محدوده

- TASK-022 (دلیل بستن تقاضا) — ستون `close_reason`، وظیفهٔ جدا.
- هر تغییری در امتیاز/وضعیت تطبیق بر پایهٔ امکانات یا برچسب (تصمیم ۵۶).
- صفحهٔ تنظیمات تازه برای امکانات/برچسب؛ همان دو صفحهٔ موجود کافی است.
- فیلتر امکانات/برچسب در `/matching` یا صفحهٔ معکوس ملک.
- عملیات گروهی (افزودن/حذف دسته‌ای برچسب برای چند رکورد) و ورود داده از فایل.

## معیارهای پذیرش

1. فرم ثبت و ویرایش مشتری بخش امکانات (گروه‌بندی‌شده) و برچسب دارد و فقط امکانات/برچسب‌های فعال همان آژانس را نشان می‌دهد.
2. فرم ثبت و ویرایش تقاضا همان دو بخش را دارد با همان محدودیت‌ها.
3. ذخیرهٔ مشتری امکانات/برچسب را ثبت می‌کند و فرم ویرایش همان‌ها را انتخاب‌شده نشان می‌دهد.
4. ذخیرهٔ تقاضا همان رفتار را دارد.
5. شناسهٔ امکانات/برچسب آژانس دیگر یا غیرفعال در payload با خطای اعتبارسنجی رد می‌شود و چیزی ذخیره نمی‌شود.
6. بیش از ۱۰ برچسب، بیش از ۵۰ امکان و شناسهٔ تکراری رد می‌شوند.
7. صفحهٔ جزئیات مشتری امکانات و برچسب‌های او را نشان می‌دهد؛ رکورد بدون داده بخش خالی رندر نمی‌کند.
8. کارت تقاضا در فهرست و در تب مشتری برچسب‌ها را (حداکثر ۳ + شمارش باقی) نشان می‌دهد، بدون کوئری اضافه در هر کارت.
9. فیلتر امکانات در `/customers` و `/demands` AND است: فقط رکوردهایی که همهٔ امکانات انتخاب‌شده را دارند.
10. فیلتر برچسب OR است: رکوردهایی که دست‌کم یکی از برچسب‌ها را دارند؛ ترکیب با فیلترهای فعلی (جست‌وجو/نوع/وضعیت/بخش/آرشیو) درست کار می‌کند.
11. چیپ هر فیلتر جداگانه حذف می‌شود و بقیهٔ فیلترها می‌مانند.
12. فیلترها به آژانس و دامنهٔ دسترسی وفادارند: مشاور بدون دسترسی آژانسی فقط رکوردهای خودش را می‌بیند و دادهٔ آژانس دیگر در هیچ حالتی برنمی‌گردد.
13. ادغام ثبت با شمارهٔ تکراری، امکانات/برچسب فرم را بدون حذف موارد موجود مشتری هدف جمع می‌کند و رکورد تکراری نمی‌سازد.
14. حذف یک امکان/برچسب از تنظیمات، ردیف‌های pivot مشتری و تقاضا را هم پاک می‌کند و ردیف یتیم نمی‌ماند.
15. رفتار امکانات/برچسب ملک تغییر نکرده است؛ آزمون‌های موجود ملک بدون تضعیف سبز می‌مانند.
16. مجموعهٔ کامل سبز است: پایهٔ ۵۶۴ تست / ۲۱۱۲ assert حفظ و آزمون تازه افزوده می‌شود؛ هیچ آزمونی حذف یا سست نشده.
17. `vendor/bin/pint --dirty --format agent` پاس می‌شود.
18. بررسی مرورگر واقعی (Chrome headless + CDP) در ۱۴۴۰ و ۳۹۰: فرم مشتری، فرم تقاضا، صفحهٔ مشتری و دو فهرست بدون سرریز افقی و بدون خطای کنسول؛ یک ذخیرهٔ واقعی برای هر دو نوع رکورد و یک حذف واقعی چیپ فیلتر.
19. `migrate` و `migrate:rollback` هر چهار migration روی پایگاه توسعه بدون خطا اجرا و بازگشت داده می‌شوند.

## گام‌ها

1. پس از تأیید: `STATE.yaml` روی TASK-021، مرحلهٔ develop.
2. چهار migration + روابط مدل + factory state در صورت نیاز.
3. اعتبارسنجی دو Request + `sync` در چهار متد کنترلر + ادغام.
4. استخراج گزینه‌های مشترک و ساخت دو کامپوننت؛ مهاجرت فرم ملک؛ افزودن به فرم مشتری/تقاضا + اسکریپت.
5. نمایش در صفحهٔ مشتری و کارت تقاضا + ایجرلود.
6. فیلترها در دو Support class + نوار فیلتر دو فهرست.
7. آزمون‌های تازه (مشتری/تقاضا: فرم، ذخیره، رد بین‌آژانسی، فیلتر AND/OR، ادغام، cascade).
8. `pint` و کل مجموعه.
9. بررسی مرورگر واقعی ۱۴۴۰/۳۹۰.
10. `REVIEW-TASK-021.md` + تصمیم ۵۸ در `DECISIONS.md` و `DECISIONS_LOG.md` + `CHANGELOG.md` + `BACKLOG.md` + `NEXT-ACTIONS.md` + `CURRENT_TASK.md` + `DATABASE_SCHEMA.md`.

## ریسک‌ها و پاسخ

| ریسک | پاسخ |
|---|---|
| تزریق شناسهٔ آژانس دیگر در `amenities[]`/`tags[]` | `Rule::exists` با `agency_id` و `is_active`؛ آزمون بین‌آژانسی |
| N+1 در فهرست‌ها پس از افزودن نشان برچسب | ایجرلود با اسکوپ `active()` و ترتیب، الگوی `Property` |
| سه‌باره‌شدن مارکاپ فرم | کامپوننت مشترک؛ فرم ملک هم به آن منتقل می‌شود |
| شکستن آزمون‌های ملک با تغییر مارکاپ | آزمون‌های ملک پیش از تغییر خوانده و پس از آن اجرا می‌شوند؛ شناسه‌ها/نام‌ها حفظ می‌شوند |
| از دست رفتن برچسب در ادغام | `syncWithoutDetaching` (اجتماع، نه جایگزینی) |
| برچسب غیرفعال در فرم ویرایش ناپدید شود | رفتار امروز ملک حفظ می‌شود؛ اگر برچسب غیرفعال شود از فهرست انتخاب حذف می‌شود (مستند در ریسک، تغییر رفتار خارج از دامنه) |
| دو ویجت برچسب در یک صفحه | هر صفحه یک فرم دارد؛ در صورت نیاز پیشوند شناسه از prop |
| migration روی دادهٔ واقعی | فقط `CREATE TABLE`؛ هیچ ستون موجودی تغییر نمی‌کند و `down()` فقط همان جدول را drop می‌کند |
