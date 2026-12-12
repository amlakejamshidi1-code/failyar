# Plan for TASK-008: امکانات و برچسب‌های ملک — مقادیر مشترک فرم و فیلتر

> نسخه ۱ — ۲۰۲۶-۱۲-۱۱ — وضعیت: پیش‌نویس برای تأیید کاربر (مرحله approve)
> پیش‌نیاز: TASK-007 (تصاویر ملک) — Done، گزارش: `07_TASKS/REVIEW-TASK-007.md`.

## ۱. هدف

پیاده‌سازی ماژول «امکانات و برچسب‌ها» به‌عنوان مقادیر مشترک و قابل‌مدیریت برای:
- **فرم ملک**: انتخاب امکانات و برچسب‌ها برای هر فایل.
- **فهرست و فیلتر**: فیلتر کردن املاک بر اساس امکانات و برچسب‌ها.
- **جزئیات**: نمایش امکانات و برچسب‌های انتخاب‌شده در زبانه «امکانات» (تصویر ۴).

این قابلیت طبق تصمیم ۱۷ (`DECISIONS.md`) در TASK-006 موکول شده بود و جداول `amenities` و `tags` در آن وظیفه ساخته نشدند.

## ۲. مراجع اجباری

- تصاویر مرجع: `03_DESIGN/references/desktop/04-property-detail.png` (زبانه امکانات)، `05-property-form.png` (بخش امکانات در فرم)، `03-properties.png` (فیلتر امکانات در نوار فیلتر).
- `03_DESIGN/SCREENS.md` — ردیف‌های ۳، ۴، ۵.
- `03_DESIGN/COMPONENTS.md` — بند ۶ (برچسب‌ها)، بند ۳ (فیلتر جست‌وجو).
- `03_DESIGN/DESIGN_SYSTEM.md` — برچسب‌های وضعیت، کارت، فرم، دسترس‌پذیری.
- `01_PRODUCT/FEATURES.md` — ردیف «برچسب‌ها و امکانات» (اولویت MVP).
- `01_PRODUCT/REQUIREMENTS.md` — بند ۶ (تنظیمات و فهرست‌ها).
- `02_ARCHITECTURE/DECISIONS.md` — تصمیم ۱۷ (موکول شدن امکانات و برچسب‌ها).
- `00_PROJECT/CONSTRAINTS.md` — محدودیت‌های پروژه، جداسازی `agency_id`.
- کد فعلی: `app/Models/Property.php`، `app/Support/PropertyOptions.php`، `resources/views/properties/{show,_form}.blade.php`، `resources/views/partials/property-filters.blade.php`، `public/js/properties.js`، `app/Http/Controllers/PropertyController.php`، `app/Http/Requests/{StorePropertyRequest,UpdatePropertyRequest}.php`، `tests/Feature/Properties/*`، `tests/Unit/PropertyOptionsTest.php`.

## ۳. دامنه

### شامل

1. **داده**: دو جدول `amenities` و `tags` با `agency_id`، نام، اسلاگ، ترتیب، وضعیت فعال/غیرفعال. جداول میانی `property_amenity` و `property_tag` برای رابطه nhiều-به‌چند.
2. **مدیریت در تنظیمات (فقط مدیر آژانس)**: CRUD امکانات و برچسب‌ها در `/settings/amenities` و `/settings/tags` — فعال/غیرفعال، مرتب‌سازی، ویرایش نام.
3. **فرم ملک**: بخش «امکانات» با چک‌باکس‌های گروهی (مثلاً «عمومی»، «امنیت»، «راحتی») و برچسب‌ها با انتخاب چندگانه (multi-select یا tag input).
4. **فهرست و فیلتر**: افزودن فیلتر «امکانات» (چک‌باکس گروهی) و «برچسب‌ها» (multi-select) به نوار فیلترهای پیشرفته (تصمیم ۴).
5. **جزئیات**: زبانه «امکانات» در صفحه جزئیات (تصویر ۴) نمایش دسته‌بندی شده امکانات و برچسب‌های انتخاب‌شده.
6. **اعتبارسنجی**: فقط امکانات/برچسب‌های فعال و متعلق به همان آژانس قابل انتخاب هستند.
6. **آزمون‌های Unit/Feature** برای CRUD تنظیمات، اعتبارسنجی فرم، فیلتر، جداسازی آژانس.
7. **مستندسازی**: به‌روزرسانی `DATABASE_SCHEMA.md`، `DECISIONS.md`، `SCREENS.md`، `CHANGELOG.md`، `BACKLOG.md`، `STATE.yaml`، `CURRENT_TASK.md`.

### خارج از دامنه

- امکانات/برچسب‌های سراسری (shared across agencies) — هر آژانس مجموعه خودش را مدیریت می‌کند.
- امکانی برای مشتری/تقاضا — فقط برای ملک در این وظیفه.
- جست‌وجوی متنی در برچسب‌ها (تنها انتخاب از لیست).
- kéo-thả (drag & drop) برای مرتب‌سازی در فرم — فقط در تنظیمات با دکمه‌های قبلی/بعدی.
- تاریخچهٔ تغییر امکانات/برچسب‌های یک ملک.

## ۴. تصمیم‌های پیشنهادی (نیازمند تأیید در مرحله approve)

| # | تصمیم | پیشنهاد پیش‌فرض | جایگزین |
|---|---|---|---|
| ۱ | **جدول واحد یا دو جدول** | دو جدول جدا `amenities` و `tags` (معنای متفاوت: امکانات = ویژگی‌های فیزیکی، برچسب‌ها = برچسب‌های تجاری/تبلیغاتی) | یک جدول `property_features` با ستون `type` (amenity/tag) — ساده‌تر، ولی معنای کمتر. |
| ۲ | **فیلدها** | `id`، `agency_id`، `name`، `slug` (یکتا در آژانس)، `sort_order`، `is_active`، `group` (فقط برای amenities: مثلاً `general`/`security`/`comfort`)، timestamps. | بدون `group` — همه در یک لیست. |
| ۳ | **رابطه با ملک** | جداول میانی `property_amenity` و `property_tag` با `(property_id, amenity_id)` و `(property_id, tag_id)`، unique composite. | JSON در ستون `properties` — پرس‌وجو و فیلتر دشوار. |
| ۴ | **فیلتر در فهرست** | در «فیلتر بیشتر»: چک‌باکس گروهی برای امکانات (گروه‌بندی بر اساس `group`)، multi-select برای برچسب‌ها. | همه در یک select چندگانه — کمتر قابل اسکن. |
| ۵ | **فرم ثبت/ویرایش** | امکانات: چک‌باکس گروه‌بندی‌شده؛ برچسب‌ها: Tag input (ورودی با Enter/کاما) + پیشنهاد از لیست فعال آژانس. | دو multi-select ساده — کاتر از نظر UX. |
| ۶ | **تنظیمات (CRUD)** | دو مسیر جداگانه `/settings/amenities` و `/settings/tags` در گروه فقط‌مدیر. | یک صفحه تنظیمات با دو تب — ساده‌تر برای کاربر. |
| ۷ | **مقادیر پیش‌فرض** | هیچ مقدار پیش‌فرض سیستمی ندارد؛ آژانس در تنظیمات مقادیر خودش را می‌سازد. | مقادیر پیش‌فرض ایران (آسانسور، پارکینگ، انباری، بالکن، کف‌پوش،venth…) — سرعت بیشتر برای شروع. |
| ۸ | **نمایش در کارت فهرست** | برچسب‌های انتخاب‌شده در کارت ملک (حداکثر ۳ + «+N») — همان منطق تصویر ۳ و COMPONENTS.md بند ۱. | نمایش همه بدون محدودیت — شلوغ می‌شود. |

## ۵. مدل داده

### جدول `amenities`

| ستون | نوع | توضیح |
|---|---|---|
| `id` | bigint PK | |
| `agency_id` | FK → `agencies.id`، restrictOnDelete | از نشست |
| `name` | varchar(100) | نام فارسی (مثلاً «آسانسور») |
| `slug` | varchar(100) | اسلاگ یکتا در آژانس (مثلاً `elevator`) |
| `group` | varchar(30) | گروه‌بندی برای UI: `general`/`security`/`comfort`/`utility`/سایر |
| `sort_order` | unsigned tinyint | ترتیب نمایش در فرم و تنظیمات |
| `is_active` | boolean | پیش‌فرض true؛ غیرفعال‌ها در فرم/فیلتر دیده نمی‌شوند |
| `created_at` / `updated_at` | timestamp | UTC |

- ایندکس: `(agency_id, slug)` unique، `(agency_id, group, sort_order)`.

### جدول `tags`

| ستون | نوع | توضیح |
|---|---|---|
| `id` | bigint PK | |
| `agency_id` | FK → `agencies.id`، restrictOnDelete | |
| `name` | varchar(100) | نام (مثلاً «ویژه»، «فوری»، «م談判») |
| `slug` | varchar(100) | اسلاگ یکتا در آژانس |
| `sort_order` | unsigned tinyint | |
| `is_active` | boolean | پیش‌فرض true |
| `created_at` / `updated_at` | timestamp | |

- ایندکس: `(agency_id, slug)` unique، `(agency_id, sort_order)`.

### جداول میانی

```php
// property_amenity
$table->foreignId('property_id')->constrained()->cascadeOnDelete();
$table->foreignId('amenity_id')->constrained()->cascadeOnDelete();
$table->unique(['property_id', 'amenity_id']);

// property_tag
$table->foreignId('property_id')->constrained()->cascadeOnDelete();
$table->foreignId('tag_id')->constrained()->cascadeOnDelete();
$table->unique(['property_id', 'tag_id']);
```

- Migration نام‌گذاری: `2026_12_11_000001_create_amenities_table`، `..._000002_create_tags_table`، `..._000003_create_property_amenity_table`، `..._000004_create_property_tag_table`.

### مدل‌ها

- `App\Models\Amenity` با `BelongsToAgency`، رابطه `properties()` (belongsToMany).
- `App\Models\Tag` با `BelongsToAgency`، رابطه `properties()` (belongsToMany).
- در `Property`:
  - `amenities()` → `belongsToMany(Amenity::class)`
  - `tags()` → `belongsToMany(Tag::class)`
  - اسکوپ‌های `withAmenities`، `withTags` برای eager-load در فهرست.

## ۶. ساختار کد

| فایل | نقش |
|---|---|
| `app/Models/Amenity.php` | مدل امکانات + تِرِیت آژانس + رابطه ملک |
| `app/Models/Tag.php` | مدل برچسب‌ها + تِرِیت آژانس + رابطه ملک |
| `app/Support/AmenityGroups.php` | گروه‌های امکانات و برچسب‌های نمایشی (مجموعه ثابت) |
| `app/Http/Controllers/Setting/AmenityController.php` | CRUD امکانات (فقط مدیر) |
| `app/Http/Controllers/Setting/TagController.php` | CRUD برچسب‌ها (فقط مدیر) |
| `app/Http/Requests/Setting/{StoreAmenityRequest,UpdateAmenityRequest,StoreTagRequest,UpdateTagRequest}.php` | اعتبارسنجی نام، اسلاگ، گروه، یکتایی در آژانس |
| `app/Policies/AmenityPolicy.php` / `TagPolicy.php` | فقط مدیر آژانس مجاز |
| `resources/views/settings/amenities.blade.php` | فهرست/افزودن/ویرایش امکانات با جابه‌جایی ترتیب |
| `resources/views/settings/tags.blade.php` | فهرست/افزودن/ویرایش برچسب‌ها |
| `resources/views/properties/partials/_amenities-form.blade.php` | بخش امکانات در فرم ملک (چک‌باکس گروه‌بندی) |
| `resources/views/properties/partials/_tags-form.blade.php` | بخش برچسب‌ها در فرم ملک (tag input) |
| `resources/views/partials/property-filters.blade.php` | افزودن فیلتر امکانات و برچسب‌ها |
| `resources/views/properties/show.blade.php` | آپدیت زبانه «امکانات» با نمایش دسته‌بندی |
| `public/js/amenities-tags.js` | Tag input، چک‌باکس گروهی، پیش‌نمایش فیلتر |
| `public/css/app.css` | استایل چک‌باکس گروهی، tag input، تنظیمات |
| `routes/web.php` | مسیرهای تنظیمات (فقط مدیر) + اعتبار `agency_id` در resource binding |
| `database/factories/{AmenityFactory,TagFactory}.php` | فیکچرها برای تست |
| `tests/Feature/Settings/{Amenity,Tag}Test.php` | CRUD تنظیمات، مجوز، جداسازی آژانس |
| `tests/Feature/Properties/PropertyAmenitiesTagsTest.php` | فرم، فیلتر، جزئیات، جداسازی آژانس |
| `tests/Unit/AmenityGroupsTest.php` | گروه‌بندی امکانات |

## ۷. مسیرها

داخل گروه `auth` + `account.active` + `role:manager`:

```
# Amenities (تنظیمات)
GET    /settings/amenities                 settings.amenities.index
GET    /settings/amenities/create          settings.amenities.create
POST   /settings/amenities                 settings.amenities.store
GET    /settings/amenities/{amenity}/edit  settings.amenities.edit
PUT    /settings/amenities/{amenity}       settings.amenities.update
PATCH  /settings/amenities/{amenity}/toggle settings.amenities.toggle
DELETE /settings/amenities/{amenity}       settings.amenities.destroy
POST   /settings/amenities/reorder         settings.amenities.reorder

# Tags (تنظیمات)
GET    /settings/tags                      settings.tags.index
GET    /settings/tags/create               settings.tags.create
POST   /settings/tags                      settings.tags.store
GET    /settings/tags/{tag}/edit           settings.tags.edit
PUT    /settings/tags/{tag}                settings.tags.update
PATCH  /settings/tags/{tag}/toggle         settings.tags.toggle
DELETE /settings/tags/{tag}                settings.tags.destroy
POST   /settings/tags/reorder              settings.tags.reorder
```

- تمام مسیرهای تنظیمات با میدل‌ور `can:manage,App\Models\Amenity` (و Tag) محافظت می‌شوند.
- Route model binding + global scope آژانس ⇒ رکورد آژانس دیگر ۴۰۴.

## ۸. قواعد پردازش و اعتبارسنجی

- نام: لازم، حداکثر ۱۰۰ کاراکتر، یکتا در آژانس (case-insensitive).
- اسلاگ: خودکار از نام (اگر خالی ارسال شود) یا دستی؛ فقط حروف لاتین، عدد، خط‌فاصله؛ یکتا در آژانس.
- گروه (فقط amenities): از لیست ثابت `AmenityGroups::GROUPS` = [`general`، `security`، `comfort`، `utility`، `other`].
- ترتیب: عدد صحیح ۰..۲۵۵؛ در تنظیمات با دکمه‌های قبلی/بعدی تغییر می‌کند.
- فعال/غیرفعال: غیرفعال‌ها در فرم ملک و فیلتر نمایش داده نمی‌شوند (اما داده حفظ می‌شود).
- در فرم ملک: فقط امکانات/برچسب‌های `is_active=true` و `agency_id=آژانس کاربر` قابل انتخاب.
- اعتبارسنجی فرم: آرایه `amenities[]` و `tags[]` فقط شامل IDهای معتبر و متعلق به آژانس باشد.
- حذف امکان/برچسب: اگر به ملکی وصل باشد، حذف با تأیید و پیام «این مورد به N ملک وصل است و با حذف از آن‌ها جدا می‌شود» انجام شود.

## ۹. چیدمان صفحه‌ها (نگاشت به تصویر مرجع)

### ۹-۱. تنظیمات امکانات (`/settings/amenities`)
- سرصفحه: «امکانات» + دکمهٔ «افزودن امکان».
- جدول: نام، گروه، ترتیب، وضعیت، عملیات (ویرایش، غیرفعال/فعال، حذف).
- ردیف: امکان ویرایش inline یا در مودال؛ جابه‌جایی با دکمه‌های بالا/پایین؛ تغییر وضعیت با toggle.
- حالت خالی: «هنوز امکانی تعریف نشده است.»
- در موبایل: کارت به‌جای جدول، عملیات در منوی سه‌نقطه.

### ۹-۲. تنظیمات برچسب‌ها (`/settings/tags`)
- مشابه امکانات، بدون ستون «گروه».

### ۹-۳. فرم ملک — بخش امکانات (تصویر ۵)
- چک‌باکس گروهی بر اساس `group` با عنوان گروهی (مثلاً «امکانات عمومی»، «امنیت و ایمنی»).
- هر چک‌باکس: نام امکان + تعداد ملکی که از آن استفاده کرده (اختیاری، برای راهنمایی).
- چک‌باکس‌های غیرفعال (غیر فعال) نمایش داده نمی‌شوند.
- در موبایل: گروه‌ها در Акاردئان جمع/باز.

### ۹-۴. فرم ملک — بخش برچسب‌ها (تصویر ۵)
- Tag input: تایپ + Enter/کاما برای افزودن، پیشنهاد از لیست برچسب‌های فعال آژانس (autocomplete).
- برچسب‌های اضافه‌شده به‌صورت pil badge با دکمه حذف نمایش داده می‌شوند.
- حداکثر تعداد برچسب (مثلاً ۱۰) — پیام هشدار در UI.

### ۹-۵. فیلتر پیشرفته (تصویر ۳)
- در «فیلتر بیشتر»: بخش «امکانات» با چک‌باکس گروهی (همان گروه‌بندی فرم) و بخش «برچسب‌ها» با multi-select.
- چیپ‌های فیلتر فعال برای هر امکان/برچسب انتخاب‌شده با دکمه حذف.
- شمارش فیلترهای فعال کنار دکمه «فیلتر بیشتر».

### ۹-۶. جزئیات — زبانه امکانات (تصویر ۴)
- نمایش دسته‌بندی شده: هر گروه امکانات با عنوان گروه، امکانات انتخاب‌شده به‌صورت badge.
- برچسب‌ها در بخش جداگانه «برچسب‌ها» به‌صورت badge.
- حالت خالی: «امکانی یا برچسبی برای این ملک ثبت نشده است.»

## ۱۰. آزمون‌ها

### Unit
1. `AmenityGroups`: گروه‌های ثابت و برچسب‌های نمایشی.
2. اسلاگ‌سازی خودکار، یکتایی در آژانس.
3. scopes `active`، `byGroup` روی مدل‌ها.

### Feature — Settings (فقط مدیر)
4. مدیر: CRUD کامل امکانات و برچسب‌ها.
5. مشاور: ۴۰۳ برای تمام مسیرهای تنظیمات.
6. آژانس دیگر: ۴۰۴ برای show/edit/update/destroy.
7. اعتبارسنجی: نام تکراری در همان آژانس رد شود، اسلاگ تکراری رد شود.
8. جابه‌جایی ترتیب: `reorder` endpoint ترتیب را به‌روز کند.
9. Toggle فعال/غیرفعال: غیرفعال‌ها در فرم و فیلتر دیده نمی‌شوند.

### Feature — Property (فرم، فیلتر، جزئیات)
10. ثبت ملک با امکانات و برچسب‌ها: ذخیره در جداول میانی.
11. ویرایش: تغییر انتخاب‌ها، حذف قبلی‌ها، الحاق جدیدها.
12. فیلتر امکانات: چند انتخاب AND (ملک باید همهٔ انتخاب‌ها را داشته باشد).
13. فیلتر برچسب‌ها: چند انتخاب OR (ملک حداقل یکی را داشته باشد).
14. جداسازی آژانس: امکانات/برچسب‌های آژانس دیگر در فرم/فیلتر دیده نشوند؛ ۴۰۴ برای دسترسی مستقیم.
15. جزئیات: نمایش صحیح در زبانه امکانات، حالت خالی.

### Browser (۱۴۴۰ و ۳۹۰)
16. تنظیمات: افزودن/ویرایش/حذف/جابه‌جایی/تغییر وضعیت بدون خطای کنسول.
17. فرم: چک‌باکس گروهی، tag input، autocomplete، پیش‌نمایش انتخاب‌ها.
18. فیلتر: انتخاب امکانات/برچسب‌ها، چیپ‌های فعال، پاک کردن فیلترها.
19. جزئیات: زبانه امکانات با داده، حالت خالی.
20. بدون اسکرول افقی، صفر خطای کنسول/درخواست ناموفق.

## ۱۱. معیارهای پذیرش

1. Migrationها بدون خطا اجرا می‌شوند؛ جداول `amenities`، `tags`، `property_amenity`، `property_tag` ساخته می‌شوند.
2. مدیر آژانس می‌تواند امکانات و برچسب‌ها را در تنظیمات CRUD کند (افزودن، ویرایش، ترتیب، فعال/غیرفعال، حذف).
3. مشاور به تنظیمات دسترسی ندارد (۴۰۳).
4. فرم ملک امکان انتخاب امکانات (چک‌باکس گروهی) و برچسب‌ها (tag input) را می‌دهد؛ فقط موارد فعال و همان آژانس.
5. ذخیره و ویرایش ملک امکانات/برچسب‌ها را در جداول میانی به‌روز می‌کند.
6. فیلتر پیشرفته امکان فیلتر بر اساس امکانات (AND) و برچسب‌ها (OR) را دارد.
7. جزئیات ملک زبانه «امکانات» داده را دسته‌بندی شده نمایش می‌دهد.
8. جداسازی آژانس در تمام مسیرها برقرار است (آزمون منفی دارد).
9. `php artisan test` کامل پاس می‌شود (۱۲۹ تست قبلی + تست‌های جدید).
10. بررسی مرورگر در ۱۴۴۰ و ۳۹۰ بدون خطا.
11. مستندات به‌روزرسانی شده و گزارش بازبینی PASS.

## ۱۲. ریسک‌ها و انحرافات احتمالی

- **حجم وظیفه:** دو CRUD تنظیمات + تغییر فرم/فیلتر/جزئیات. اگر بزرگ بود، فاز اول = مدل + تنظیمات + فرم، فاز دوم = فیلتر + جزئیات.
- **Tag input UX:** پیاده‌سازی tag input با autocomplete در Blade/JS خالص نیازمند دقت است؛ در صورت مشکل به multi-select ساده سقوط می‌کنیم.
- **گروه‌بندی امکانات:** گروه‌ها در `AmenityGroups` ثابت هستند؛ اگر آژانس گروهی دلخواه خواست، به فاز بعد موکول می‌شود.
- **فیلتر AND/OR:** منطق AND برای امکانات و OR برای برچسب‌ها باید در `PropertyFilters` پیاده و تست شود.
- **دادهٔ موجود:** ملکی که قبلاً ثبت شده امکانات/برچسب ندارند؛ فیلتر و نمایش باید با مجموعه خالی کار کند.

## ۱۳. گام‌های اجرا (پس از تأیید)

1. Migrationها (۴ جدول) + مدل‌ها + فیکچرها + آزمون واحد مدل/اسلاگ/گروه.
2. CRUD تنظیمات امکانات (Controller، Request، Policy، View، Route، آزمون Feature).
3. CRUD تنظیمات برچسب‌ها (مشابه امکانات بدون گروه).
4. فرم ملک: partialهای `_amenities-form`، `_tags-form`، JS tag input، اعتبارسنجی در Store/UpdateRequest.
5. فیلتر پیشرفته: آپدیت `PropertyFilters`، `property-filters.blade.php`، JS.
6. جزئیات: آپدیت زبانه امکانات در `show.blade.php`.
7. آزمون کامل + بررسی مرورگر در دو عرض.
8. مستندات و گزارش بازبینی.

## ۱۴. موارد نیازمند توقف و تأیید کاربر

- تأیید تصمیم‌های بند ۴ (به‌ویژه جدول واحد/دو جدول، گروه‌بندی، Tag input vs multi-select، مقادیر پیش‌فرض).
- هرگونه افزودن پکیج (پیشنهادی نیست؛ JS خالص برای tag input).
- هر تغییر ساختار داده خارج از بند ۵.
- هر تناقض تازه با اسناد طراحی، امنیت یا قواعد کسب‌وکار.