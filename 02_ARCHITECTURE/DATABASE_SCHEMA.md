# Database Schema: ساختار پایگاه داده

## هدف و وضعیت
این سند طرح اولیه ساختار داده CRM املاک است. ایجاد جدول، migration یا تغییر پایگاه داده باید در وظیفه‌ای جداگانه و با مجوز لازم انجام شود.

## قواعد عمومی
- نام فنی شناسه آژانس `agency_id` است؛ `tenant_id` در نام ستون‌ها و فیلدهای پروژه استفاده نمی‌شود.
- هر رکورد متعلق به آژانس با `agency_id` به `agencies.id` متصل می‌شود.
- شناسه آژانس از کاربر احراز‌شده و نشست معتبر تعیین می‌شود، نه از ورودی درخواست.
- زمان‌ها در UTC ذخیره و در رابط کاربری به شمسی نمایش داده می‌شوند.
- مبلغ‌ها به تومان و به‌صورت عدد صحیح ذخیره می‌شوند.
- حذف نرم با `deleted_at` برای رکوردهایی که نیاز به حذف نرم دارند استفاده می‌شود.
- آرشیو ملک با حذف نرم یکسان نیست؛ آرشیو وضعیت کسب‌وکاری ملک است و باید برگشت‌پذیر باشد.
- محدودیت یکتایی کد ملک در محدوده هر آژانس رعایت شود.

## جدول `agencies`
| ستون | نوع پیشنهادی | توضیح |
|---|---|---|
| `id` | BIGINT UNSIGNED | کلید اصلی |
| `name` | VARCHAR(255) | نام آژانس |
| `phone` | VARCHAR(20), nullable | تلفن تماس |
| `address` | TEXT, nullable | نشانی |
| `status` | VARCHAR(20) | وضعیت آژانس |
| `property_code_seq` | BIGINT UNSIGNED, default 1000 | آخرین شمارهٔ صادرشده برای کد فایل در همین آژانس؛ فقط با قفل تراکنشی افزایش می‌یابد |
| `created_at` | TIMESTAMP | زمان ایجاد |
| `updated_at` | TIMESTAMP | زمان آخرین تغییر |
| `deleted_at` | TIMESTAMP, nullable | زمان حذف نرم، در صورت نیاز |

## جدول `users`
| ستون | نوع پیشنهادی | توضیح |
|---|---|---|
| `id` | BIGINT UNSIGNED | کلید اصلی |
| `agency_id` | BIGINT UNSIGNED | کلید خارجی به `agencies.id` |
| `name` | VARCHAR(255) | نام کامل |
| `email` | VARCHAR(255), nullable | ایمیل، در صورت استفاده |
| `phone` | VARCHAR(20), nullable | شماره تماس، در صورت استفاده |
| `password` | VARCHAR(255) | رمز هش‌شده |
| `role` | VARCHAR(30) | مدیر آژانس یا مشاور |
| `access_scope` | VARCHAR(20), default `own` | دامنهٔ دسترسی مشاور: `own` فقط رکوردهای تخصیص‌یافته، `agency` همهٔ رکوردهای آژانس؛ مدیر همیشه `agency` است |
| `status` | VARCHAR(20) | وضعیت حساب |
| `created_at` | TIMESTAMP | زمان ایجاد |
| `updated_at` | TIMESTAMP | زمان آخرین تغییر |
| `deleted_at` | TIMESTAMP, nullable | زمان حذف نرم، در صورت نیاز |

## تصمیم: ورود با شماره تماس
- شناسه اصلی ورود کاربر، شماره تماس است؛ ایمیل فیلد اختیاری و فقط برای تماس یا بازیابی حساب است.
- ستون phone در جدول users باید یکتا (UNIQUE) در کل سیستم باشد.
- ستون email یکتایی سخت ندارد و میتواند خالی باشد.
- ورود در MVP با رمز عبور معمولی انجام میشود؛ ورود با کد یکبارمصرف (OTP) به سرویس پیامک خارجی نیاز دارد و طبق 00_PROJECT/CONSTRAINTS.md نیازمند تأیید جداگانه کاربر است.

## جدول `properties`
| ستون | نوع پیشنهادی | توضیح |
|---|---|---|
| `id` | BIGINT UNSIGNED | کلید اصلی |
| `agency_id` | BIGINT UNSIGNED | کلید خارجی به `agencies.id` |
| `owner_customer_id` | BIGINT UNSIGNED, nullable | رزرو برای اتصال به `customers.id`؛ تا ساخته‌شدن جدول مشتریان بدون کلید خارجی |
| `owner_name` | VARCHAR(255) | نام مالک (متن آزاد، تا ساخت ماژول مشتریان) |
| `owner_phone` | VARCHAR(20) | شمارهٔ تماس مالک، نرمال‌شده به ۱۱ رقم لاتین |
| `assigned_user_id` | BIGINT UNSIGNED, nullable | مشاور مسئول |
| `code` | VARCHAR(50) | کد فایل؛ یکتا در محدوده آژانس |
| `title` | VARCHAR(255) | عنوان ملک |
| `listing_section` | VARCHAR(50) | بخش فایلینگ |
| `property_type` | VARCHAR(50) | نوع ملک |
| `deal_type` | VARCHAR(20) | نوع معامله |
| `sale_price` | BIGINT UNSIGNED, nullable | قیمت فروش به تومان |
| `deposit_amount` | BIGINT UNSIGNED, nullable | مبلغ ودیعه به تومان |
| `monthly_rent` | BIGINT UNSIGNED, nullable | اجاره ماهانه به تومان |
| `area_sqm` | DECIMAL(8,2), nullable | متراژ |
| `rooms` | TINYINT UNSIGNED, nullable | تعداد اتاق |
| `floor` | SMALLINT UNSIGNED, nullable | طبقه |
| `total_floors` | SMALLINT UNSIGNED, nullable | تعداد کل طبقات |
| `build_year` | SMALLINT UNSIGNED, nullable | سال ساخت شمسی |
| `address` | TEXT, nullable | نشانی |
| `area_name` | VARCHAR(255), nullable | محدوده |
| `description` | TEXT, nullable | توضیحات |
| `status` | VARCHAR(20) | فعال یا آرشیوشده |
| `created_at` | TIMESTAMP | زمان ایجاد |
| `updated_at` | TIMESTAMP | زمان آخرین تغییر |
| `deleted_at` | TIMESTAMP, nullable | زمان حذف نرم |

قید یکتایی `code` باید با `agency_id` ترکیب شود. ملک آرشیوشده همچنان رکورد موجود است و نباید کد آن دوباره استفاده شود.

> **وضعیت (۲۰۲۶-۱۲-۱۰):** این جدول در TASK-006 پیاده شد — `laravel/database/migrations/2026_12_10_000003_create_properties_table.php`. کد فایل با شمارندهٔ `agencies.property_code_seq` و قفل تراکنشی ساخته می‌شود (تصمیم ۱۳). فیلدهای مالک متن آزادند (تصمیم ۱۴). کلید خارجی `owner_customer_id` تا ساخت جدول `customers` اضافه نمی‌شود و فعلاً ایندکس ساده است.

## جدول property_images
تصاویر هر ملک در جدول جدا نگهداری می‌شوند تا سقف ۱۰ تصویر، ترتیب و کاور بدون تغییر ساختار `properties` ممکن باشد. فایل‌ها روی دیسک خصوصی `local` و زیر `properties/{agency_id}/{property_id}/` ذخیره می‌شوند (تصمیم ۱۸).

| ستون | نوع پیشنهادی | توضیح |
|---|---|---|
| `id` | BIGINT UNSIGNED | کلید اصلی |
| `agency_id` | BIGINT UNSIGNED | کلید خارجی به `agencies.id`؛ `restrictOnDelete`؛ فقط از نشست |
| `property_id` | BIGINT UNSIGNED | کلید خارجی به `properties.id`؛ `cascadeOnDelete` |
| `path` | VARCHAR(255) | مسیر نسبی نسخهٔ اصلی WebP |
| `thumb_path` | VARCHAR(255) | مسیر نسبی بندانگشتی WebP |
| `width` | SMALLINT UNSIGNED | عرض نسخهٔ اصلی (پس از تغییر اندازه) |
| `height` | SMALLINT UNSIGNED | ارتفاع نسخهٔ اصلی |
| `size_bytes` | INT UNSIGNED | حجم فایل اصلی WebP |
| `sort_order` | TINYINT UNSIGNED | ترتیب نمایش؛ ۰ = کاور |
| `created_at` | TIMESTAMP | زمان ایجاد (UTC) |
| `updated_at` | TIMESTAMP | زمان آخرین تغییر (UTC) |

ایندکس‌ها: `(agency_id, property_id)` و `(property_id, sort_order)`. نام فایل UUID تولیدشده توسط برنامه است و نام اصلی کاربر ذخیره نمی‌شود؛ مسیر فایل هرگز از ورودی درخواست خوانده نمی‌شود.

> **وضعیت (۲۰۲۶-۱۲-۱۰):** این جدول در TASK-007 پیاده شد — `laravel/database/migrations/2026_12_10_000004_create_property_images_table.php`؛ مدل `PropertyImage` با `BelongsToAgency` و رابطهٔ `Property::images()`/`coverImage()`؛ سرو با `PropertyImageController` و بررسی Policy (تصمیم ۲۵).

## جدول `customers`
مشتریان در یک جدول نگهداری می‌شوند. مقدار `type` باید امکان مالک، متقاضی یا هر دو را پشتیبانی کند.

| ستون | نوع پیشنهادی | توضیح |
|---|---|---|
| `id` | BIGINT UNSIGNED | کلید اصلی |
| `agency_id` | BIGINT UNSIGNED | کلید خارجی به `agencies.id` |
| `assigned_user_id` | BIGINT UNSIGNED, nullable | مشاور مسئول |
| `name` | VARCHAR(255) | نام مشتری |
| `phone` | VARCHAR(20) | شماره تماس نرمال‌شده |
| `type` | VARCHAR(20) | مالک، متقاضی یا هر دو |
| `notes` | TEXT, nullable | یادداشت |
| `created_at` | TIMESTAMP | زمان ایجاد |
| `updated_at` | TIMESTAMP | زمان آخرین تغییر |
| `deleted_at` | TIMESTAMP, nullable | زمان حذف نرم |
| `merged_into_id` | BIGINT UNSIGNED, nullable | کلید خارجی خودارجاع به `customers.id`؛ `nullOnDelete`؛ ایندکس `(agency_id, merged_into_id)`؛ مشتریِ ادغام‌شده را از رکورد ماندگار نشان می‌دهد (تصمیم ۵۵) |

شماره تماس در محدودهٔ هر آژانس یکتاست (ایندکس یکتای `(agency_id, phone)`). در فرم ثبت، شمارهٔ تکراری پنجرهٔ هشدار با نام مشتری موجود باز می‌کند و کاربر می‌تواند اطلاعات را با همان مشتری ادغام کند (تصمیم ۳۵). رکورد آرشیوشده هم شماره‌اش را آزاد نمی‌کند.

ادغام کامل دو مشتری با شمارهٔ متفاوت (تصمیم ۵۵) ملک‌ها، تقاضاها و پیگیری‌های رکورد بازنده را به رکورد ماندگار منتقل می‌کند؛ بازنده حذف نرم می‌شود، `merged_into_id` آن پر می‌شود و بازگردانی‌اش رد است. مهاجرت: `laravel/database/migrations/2026_12_20_000010_add_merged_into_id_to_customers_table.php`.

## جدول `demands`
| ستون | نوع پیشنهادی | توضیح |
|---|---|---|
| `id` | BIGINT UNSIGNED | کلید اصلی |
| `agency_id` | BIGINT UNSIGNED | کلید خارجی به `agencies.id` |
| `customer_id` | BIGINT UNSIGNED | کلید خارجی به `customers.id` |
| `assigned_user_id` | BIGINT UNSIGNED, nullable | مشاور مسئول |
| `listing_section` | VARCHAR(50) | بخش فایلینگ |
| `deal_type` | VARCHAR(20) | نوع معامله |
| `property_type` | VARCHAR(50), nullable | نوع ملک موردنظر |
| `min_price` | BIGINT UNSIGNED, nullable | حداقل بودجه به تومان؛ در رهن یعنی حداقل ودیعه |
| `max_price` | BIGINT UNSIGNED, nullable | حداکثر بودجه به تومان؛ در رهن یعنی حداکثر ودیعه |
| `min_rent` | BIGINT UNSIGNED, nullable | حداقل اجارهٔ ماهانه (فقط رهن و اجاره — تصمیم ۳۷) |
| `max_rent` | BIGINT UNSIGNED, nullable | حداکثر اجارهٔ ماهانه (فقط رهن و اجاره) |
| `min_area_sqm` | DECIMAL(8,2), nullable | حداقل متراژ |
| `max_area_sqm` | DECIMAL(8,2), nullable | حداکثر متراژ |
| `area_name` | VARCHAR(255), nullable | محدوده موردنظر |
| `notes` | TEXT, nullable | توضیحات |
| `status` | VARCHAR(20) | فعال یا بسته‌شده |
| `close_reason` | VARCHAR(30), nullable | کلید دلیل بستن از `DemandOptions::CLOSE_REASONS` (`sold`، `rented`، `cancelled`، `expired`، `duplicate`، `other`)؛ فقط روی تقاضای بسته معنا دارد و `reopen` آن را null می‌کند (تصمیم ۵۹) |
| `close_note` | TEXT, nullable | توضیح آزاد دلیل بستن، حداکثر ۱۰۰۰ کاراکتر در اعتبارسنجی؛ برای `other` اجباری (تصمیم ۵۹) |
| `created_at` | TIMESTAMP | زمان ایجاد |
| `updated_at` | TIMESTAMP | زمان آخرین تغییر |
| `deleted_at` | TIMESTAMP, nullable | زمان حذف نرم |

اعتبارسنجی می‌کند که حداقل بودجه از حداکثر و حداقل متراژ از حداکثر بیشتر نباشد؛ در تقاضای فروش، `min_rent`/`max_rent` خالی ذخیره می‌شوند. ایندکس‌های پیاده‌شده: `(agency_id, status)`, `(agency_id, customer_id)`, `(agency_id, listing_section, deal_type)`, `(agency_id, assigned_user_id)`, `(agency_id, deleted_at)`. `agency_id` و `customer_id` با `restrictOnDelete` و `assigned_user_id` با `nullOnDelete` بسته شده‌اند. دو ستون `close_reason`/`close_note` در migration `laravel/database/migrations/2026_12_24_000011_add_close_reason_to_demands_table.php` اضافه شدند (تصمیم ۵۹)؛ بدون ایندکس و بدون backfill — تقاضای بستهٔ قدیمی `close_reason=NULL` دارد و در UI «—» نشان داده می‌شود.

## روابط اصلی
- هر آژانس چند کاربر، ملک، مشتری و تقاضا دارد.
- هر ملک به یک آژانس و در صورت ثبت مالک، به یک مشتری متعلق به همان آژانس متصل است.
- هر تقاضا به یک مشتری از همان آژانس متصل است.
- هر ملک و تقاضا در صورت تعیین، به یک مشاور مسئول متصل می‌شود.
- همه روابط بین رکوردها باید مالکیت آژانس را نیز بررسی کنند؛ اتکا به شناسه رکورد به‌تنهایی کافی نیست.

## تصمیم‌ها و موارد نیازمند طراحی بیشتر
- مشتریان در یک جدول `customers` با ستون `type` نگهداری می‌شوند.
- فهرست نوع ملک و نوع معامله طبق تصمیم پروژه می‌تواند مقادیر ثابت داشته باشد.
- ## جدول property_images
| ستون | نوع پیشنهادی | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED | کلید اصلی |
| property_id | BIGINT UNSIGNED | کلید خارجی به properties.id |
| agency_id | BIGINT UNSIGNED | برای بررسی مستقیم مالکیت بدون JOIN |
| path | VARCHAR(255) | مسیر فایل WebP ذخیرهشده |
| sort_order | TINYINT UNSIGNED | ترتیب نمایش، حداکثر ۱۰ ردیف برای هر ملک |
| created_at | TIMESTAMP | زمان ایجاد |

## جدول follow_ups
| ستون | نوع پیشنهادی | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED | کلید اصلی |
| agency_id | BIGINT UNSIGNED | کلید خارجی به agencies.id |
| customer_id | BIGINT UNSIGNED, nullable | ارتباط با مشتری |
| demand_id | BIGINT UNSIGNED, nullable | ارتباط با تقاضا، در صورت وجود |
| assigned_user_id | BIGINT UNSIGNED | مشاور مسئول پیگیری |
| type | VARCHAR(20) | تماس، پیام، جلسه، یادداشت |
| due_at | TIMESTAMP | زمان پیگیری بعدی (UTC) |
| result | TEXT, nullable | نتیجه، پس از انجام |
| completed_at | TIMESTAMP, nullable | زمان ثبت نتیجه |
| created_at | TIMESTAMP | زمان ایجاد |
| updated_at | TIMESTAMP | زمان آخرین تغییر |

## جدول tags
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED | کلید اصلی |
| agency_id | BIGINT UNSIGNED | کلید خارجی به agencies.id؛ هر برچسب فقط متعلق به یک آژانس است |
| name | VARCHAR(100) | نام برچسب («ویژه»، «فوری»، «قابل مذاکره»…) |
| slug | VARCHAR(100) | اسلاگ یکتا در آژانس؛ از نام ساخته می‌شود و در صورت تکرار پسوند عددی می‌گیرد |
| sort_order | SMALLINT UNSIGNED | ترتیب نمایش در فرم، فیلتر و تنظیمات |
| is_active | BOOLEAN | پیش‌فرض true؛ غیرفعال در فرم و فیلتر جدید دیده نمی‌شود |
| created_at | TIMESTAMP | زمان ایجاد (UTC) |
| updated_at | TIMESTAMP | زمان آخرین تغییر (UTC) |

- یکتایی: (agency_id, slug) و (agency_id, name).
- ایندکس: (agency_id, sort_order).

## جدول amenities
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED | کلید اصلی |
| agency_id | BIGINT UNSIGNED | کلید خارجی به agencies.id؛ هر امکان فقط متعلق به یک آژانس است |
| name | VARCHAR(100) | نام امکان («آسانسور»، «پارکینگ»…) |
| slug | VARCHAR(100) | اسلاگ یکتا در آژانس؛ از نام ساخته می‌شود و در صورت تکرار پسوند عددی می‌گیرد |
| group | VARCHAR(30) | گروه نمایشی: general / security / comfort / utility / other |
| sort_order | SMALLINT UNSIGNED | ترتیب نمایش در فرم، فیلتر و تنظیمات |
| is_active | BOOLEAN | پیش‌فرض true؛ غیرفعال در فرم و فیلتر جدید دیده نمی‌شود |
| created_at | TIMESTAMP | زمان ایجاد (UTC) |
| updated_at | TIMESTAMP | زمان آخرین تغییر (UTC) |

- یکتایی: (agency_id, slug) و (agency_id, name).
- ایندکس: (agency_id, group, sort_order).

## جدول property_tag (واسط)
| ستون | نوع | توضیح |
|---|---|---|
| property_id | BIGINT UNSIGNED | کلید خارجی به properties.id، حذف آبشاری |
| tag_id | BIGINT UNSIGNED | کلید خارجی به tags.id، حذف آبشاری |

- کلید یکتای ترکیبی (property_id, tag_id) و ایندکس tag_id.

## جدول property_amenity (واسط)
| ستون | نوع | توضیح |
|---|---|---|
| property_id | BIGINT UNSIGNED | کلید خارجی به properties.id، حذف آبشاری |
| amenity_id | BIGINT UNSIGNED | کلید خارجی به amenities.id، حذف آبشاری |

- کلید یکتای ترکیبی (property_id, amenity_id) و ایندکس amenity_id.

## جدول customer_tag (واسط، TASK-021)

| ستون | نوع | توضیح |
|---|---|---|
| customer_id | BIGINT UNSIGNED | کلید خارجی به customers.id، حذف آبشاری |
| tag_id | BIGINT UNSIGNED | کلید خارجی به tags.id، حذف آبشاری |

- کلید یکتای ترکیبی (customer_id, tag_id) و ایندکس tag_id. بدون `agency_id` و بدون timestamp؛ جداسازی آژانس از خود مشتری می‌آید.

## جدول customer_amenity (واسط، TASK-021)

| ستون | نوع | توضیح |
|---|---|---|
| customer_id | BIGINT UNSIGNED | کلید خارجی به customers.id، حذف آبشاری |
| amenity_id | BIGINT UNSIGNED | کلید خارجی به amenities.id، حذف آبشاری |

- کلید یکتای ترکیبی (customer_id, amenity_id) و ایندکس amenity_id.

## جدول demand_tag (واسط، TASK-021)

| ستون | نوع | توضیح |
|---|---|---|
| demand_id | BIGINT UNSIGNED | کلید خارجی به demands.id، حذف آبشاری |
| tag_id | BIGINT UNSIGNED | کلید خارجی به tags.id، حذف آبشاری |

- کلید یکتای ترکیبی (demand_id, tag_id) و ایندکس tag_id. بدون `agency_id` و بدون timestamp.

## جدول demand_amenity (واسط، TASK-021)

| ستون | نوع | توضیح |
|---|---|---|
| demand_id | BIGINT UNSIGNED | کلید خارجی به demands.id، حذف آبشاری |
| amenity_id | BIGINT UNSIGNED | کلید خارجی به amenities.id، حذف آبشاری |

- کلید یکتای ترکیبی (demand_id, amenity_id) و ایندکس amenity_id.

## جدول demand_property_match

| ستون | نوع پیشنهادی | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED | کلید اصلی |
| agency_id | BIGINT UNSIGNED | کلید خارجی به agencies.id |
| demand_id | BIGINT UNSIGNED | کلید خارجی به demands.id |
| property_id | BIGINT UNSIGNED | کلید خارجی به properties.id |
| connected_by_user_id | BIGINT UNSIGNED | مشاوری که اتصال را انجام داده |
| created_at | TIMESTAMP | زمان ایجاد |

قید یکتایی روی ترکیب `(demand_id, property_id)` تا یک اتصال تکراری ثبت نشود؛ ایندکس `(agency_id, property_id)`. حذف تقاضا یا ملک، ردیف اتصال را آبشاری پاک می‌کند و `connected_by_user_id` با `restrictOnDelete` محافظت می‌شود. `updated_at` ندارد (فقط `created_at`).

## جدول follow_ups (TASK-011)

| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED | کلید اصلی |
| agency_id | BIGINT UNSIGNED | کلید خارجی به agencies.id؛ restrictiveOnDelete |
| customer_id | BIGINT UNSIGNED, nullable | کلید خارجی به customers.id؛ nullOnDelete |
| demand_id | BIGINT UNSIGNED, nullable | کلید خارجی به demands.id؛ nullOnDelete |
| property_id | BIGINT UNSIGNED, nullable | کلید خارجی به properties.id؛ nullOnDelete |
| assigned_user_id | BIGINT UNSIGNED, nullable | کلید خارجی به users.id (مشاور مسئول)؛ nullOnDelete |
| type | VARCHAR(20) | نوع پیگیری: call / message / meeting / note |
| due_at | TIMESTAMP | زمان پیگیری بعدی در UTC؛ نمایش در卷圆 تهران به شمسی |
| result | TEXT, nullable | نتیجه یا یادداشت تکمیل |
| completed_at | TIMESTAMP, nullable | زمان تکمیل واقعی (UTC) |
| created_at | TIMESTAMP | زمان ایجاد (UTC) |
| updated_at | TIMESTAMP | زمان آخرین تغییر (UTC) |

- ایندکس‌ها: `(agency_id, due_at)`، `(agency_id, completed_at)`، `(agency_id, assigned_user_id)`، `(agency_id, customer_id)`، `(agency_id, demand_id)`، `(agency_id, property_id)`.
- حذف نرم ندارد؛ حذف سخت با تأیید در رابط انجام می‌شود.
- هر رکورد متعلق به یک آژانس است و پرس‌وجوها حتماً `agency_id` کاربر احراز‌شده را scattered می‌کنند.

هر جدول باید agency_id مستقیم داشته باشد تا بررسی مالکیت آژانس بدون نیاز به JOIN زنجیرهای ممکن باشد.
- پیش از پیاده‌سازی این قابلیت‌ها، ساختار داده مربوط باید در همین سند یا سند معماری جداگانه تعریف و تأیید شود.
- نقش مشاور در دسترسی به رکوردهای مشاوران دیگر در همان آژانس هنوز تصمیم گرفته نشده است.- نقش مشاور در دسترسی به رکوردهای مشاوران دیگر در همان آژانس هنوز تصمیم‌گیری نشده است.