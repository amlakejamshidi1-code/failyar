# Plan — TASK-013: آزمون جداسازی داده آژانس‌ها (چندمستأجری)

> تاریخ: ۲۰۲۶-۱۲-۱۲ · هماهنگ‌کننده: crm-lead · وضعیت: در انتظار تأیید کاربر
> مبنا: تصمیم ۱ و ۲ (جداسازی با `agency_id`)، تصمیم ۱۵ (دامنه دسترسی)، تصمیم ۱۲ (نشست و احراز هویت)، بند ۷ REQUIREMENTS، بند «جداسازی داده‌های آژانس‌ها» در `06_QUALITY/TEST_PLAN.md`.
> این آخرین مورد باقی‌ماندهٔ MVP در `07_TASKS/BACKLOG.md` است.

## هدف
اثبات سیستماتیک اینکه هیچ کاربر آژانس A نمی‌تواند داده آژانس B را بخواند یا تغییر دهد، در همهٔ ماژول‌های ساخته‌شده و همهٔ مسیرهای داده؛ و اینکه وجود داده آژانس دیگر افشا نمی‌شود (۴۰۴ بدون نشت اطلاعات).

## وضعیت فعلی (شاهد، همین امروز)
- کل مجموعه: **۳۱۳ تست / ۱۱۸۹ assert پاس** (`php artisan test`, EXIT=0).
- `tests/Feature/Tenancy/BelongsToAgencyTest.php` فقط خودِ تِرِیت `BelongsToAgency` را روی یک جدول ساختگی آزمون می‌کند، نه مسیرهای واقعی هر ماژول.
- پوشش تلاقی آژانس پراکنده است و در ۹ فایل وجود دارد: Customers، Demands (+Matching)، FollowUps (+Calendar)، Properties (Crud/Archive/ImagePersist)، Settings (Agency/User/Amenity/Tag)، Auth/Login.
- شکاف‌های تأییدشده (نمونه‌های واقعی از `tests/`):
  - `settings.tags.toggle` و `settings.tags.reorder` برای منبع آژانس دیگر آزمون ندارند.
  - `settings.amenities.reorder` برای منبع آژانس دیگر آزمون ندارد.
  - `properties.restore` روی ملک آژانس دیگر آزمون ندارد (فقط archive آزمون دارد).
  - `demands.destroy` / `demands.disconnect` برای منبع یا اتصال آژانس دیگر آزمون ندارند.
  - `demands.matching.disconnect` روی اتصال آژانس دیگر آزمون ندارد.
  - `properties.images.pending.show|destroy` بین دو کاربر هم‌آژانس (نشت توکن نشست) آزمون ندارد.
  - `matching.index` (نمای کلی تطبیق) و شمارش‌های `calendar` برای آژانس دیگر آزمون نشت شمارش ندارند.
  - `properties.images.thumb` روی تصویر آژانس دیگر آزمون ندارد (فقط `show`).
- هیچ شاهد مستند و یکپارچه‌ای وجود ندارد که بگوید «همهٔ مدل‌های داده‌ای زیر پوشش رفته‌اند».

## تصمیم‌های اجرایی (پیشنهادی — ثبت در DECISIONS پس از تأیید)
1. **یک ماتریس پوشش اجباری** ساخته می‌شود: سطر = هر مدل داده‌ای محدود‌شده به آژانس (`Property`, `PropertyImage`, `Customer`, `Demand`, `DemandPropertyMatch`, `FollowUp`, `Amenity`, `Tag`, `User`, `Agency`)، ستون = هر عملیات (index/show/create/update/delete/toggle/archive/restore/complete/reopen/connect/disconnect + مسیرهای تصویر و تنظیمات). هر خانه یا «آزمون دارد» است یا «آزمون افزوده شد» یا «بدون مسیر عمومی — دلیل مستند».
2. **شکل آزمون‌ها:** آزمون‌های مسیرمحور (HTTP) با دو آژانس و دو نقش؛ هر رد با `assertNotFound()` (عدم افشا) یا `assertForbidden()` (نقش ناکافی، داخل همان آژانس) و سپس `assertDatabaseHas/Count` برای اثبات تغییرنکردن داده آژانس دیگر.
3. **واحد آزمون جدید:** `tests/Feature/Tenancy/AgencyIsolationTest.php` — آزمون‌های متمرکز و داده‌محور برای شکاف‌های عمومی (تزریق `agency_id`، عدم افشا، نشت شمارش). شکاف‌های مخصوص هر ماژول در فایل آزمون همان ماژول افزوده می‌شوند تا کنار بقیهٔ آزمون‌های آن بمانند.
4. **دستیار آزمون مشترک:** یک متد کمکی در `tests/Concerns/CreatesAccounts.php` برای ساخت «آژانس دیگر + کاربر آن» و الگوی ادعای عدم افشا (نام مشخصه‌دار آژانس دیگر). بدون بازنویسی تست‌های موجود.
5. **سیاست شکاف واقعی:** اگر آزمون جدید یک نشت واقعی را نشان داد، **توقف و گزارش** به کاربر پیش از هر تغییر کد (نقطهٔ توقف انسانی). فقط پس از تأیید، حداقل تغییر در کد تولیدی اعمال و پلن به‌روز می‌شود.
6. **بدون تغییر معماری:** تِرِیت `BelongsToAgency`، Policy‌ها و ساختار جداول دست نمی‌خورند مگر شکاف واقعی و با تأیید. `User` طبق تصمیم ۱۲ همچنان بدون Global Scope و با محدودسازی صریح در کنترلر می‌ماند؛ آزمون باید همین را اثبات کند، نه عوضش کند.

## فایل‌های تحت تأثیر
- آزمون جدید: `tests/Feature/Tenancy/AgencyIsolationTest.php`
- افزودن آزمون به: `tests/Feature/Properties/PropertyCrudTest.php`, `PropertyArchiveTest.php`, `PropertyImagePersistTest.php`, `PropertyImageUploadTest.php`, `tests/Feature/Customers/CustomerTest.php`, `tests/Feature/Demands/DemandTest.php`, `DemandMatchingTest.php`, `tests/Feature/FollowUps/FollowUpTest.php`, `CalendarTest.php`, `tests/Feature/Settings/TagSettingsTest.php`, `AmenitySettingsTest.php`, `UserSettingsTest.php`, `tests/Feature/DashboardTest.php`
- کمکی: `tests/Concerns/CreatesAccounts.php`
- مستندات: `06_QUALITY/TEST_PLAN.md` (ثبت ماتریس/معیار خروج)، `06_QUALITY/EVALUATION.md`، `02_ARCHITECTURE/DECISIONS.md` (+ `DECISIONS_LOG.md`)، `08_LOGS/CHANGELOG.md`، `07_TASKS/BACKLOG.md`، `CURRENT_TASK.md`، `STATE.yaml`، `REVIEW-TASK-013.md`
- کد تولیدی: فقط در صورت کشف شکاف واقعی و پس از تأیید کاربر.

## خارج از محدوده
- تغییر معماری جداسازی یا افزودن جدول/ستون مجوز.
- قابلیت جدید کاربری یا صفحه جدید.
- آزمون بار/کارایی و آزمون روی زیرساخت ابری (ارائه‌دهنده انتخاب نشده).
- آزمون دسترسی «مشاور به فایل مشاور دیگر» فراتر از own/agency موجود (تصمیم ۱۵).
- حذف یا انتقال رکوردهای کاربران غیرفعال.

## معیارهای پذیرش
1. ماتریس پوشش کامل ساخته و در `06_QUALITY/TEST_PLAN.md` ثبت شود؛ هر خانه «آزمون‌شده» یا «بدون مسیر + دلیل» باشد.
2. **تلاقی خواندن:** هیچ کاربر آژانس A در index/show داده آژانس B را نمی‌بیند و وجود آن افشا نمی‌شود (۴۰۴).
3. **تلاقی نوشتن:** update/delete/toggle/archive/restore/close/reopen/complete/connect/disconnect روی منبع آژانس B رد می‌شود و با `assertDatabaseHas/Count` اثبات شود داده B تغییر نکرده است.
4. **تزریق `agency_id`:** در همهٔ درخواست‌های نوشتنی، ارسال `agency_id` آژانس دیگر بی‌اثر است و رکورد در آژانس کاربر ثبت/به‌روز می‌شود.
5. **جداسازی فایل:** تصویر ملک آژانس دیگر (`show` و `thumb`) ۴۰۴ می‌دهد؛ توکن آپلود موقت فقط برای همان کاربر نشست معتبر است و کاربر دیگری از همان آژانس آن را نمی‌بیند/حذف نمی‌کند.
6. **جداسازی شمارش/فهرست:** داشبورد، نمای تطبیق و تقویم فقط داده آژانس کاربر را می‌شمارند.
7. **سطح تنظیمات:** مدیر آژانس دیگر روی منابع `settings.*` ۴۰۴ می‌گیرد؛ مشاور ۴۰۳؛ هیچ رکوردی از آژانس دیگر از طریق toggle/reorder/destroy تغییر نمی‌کند.
8. تست‌های جدید سبز و کل مجموعه پاس با حداقل ۳۱۳ تست؛ هیچ تستی حذف، غیرفعال (`markTestSkipped`) یا تضعیف نشده باشد (بررسی diff).
9. هیچ تغییر در کد تولیدی بدون تأیید؛ اگر شکاف واقعی کشف شد، گزارش پیش از تغییر.
10. ماتریس سطح کاربری `User` (بدون Global Scope) با شواهد تأیید شود که محدودسازی کنترلری کار می‌کند.
11. گزارش بازبینی PASS با شواهد دستور، مسیر آزمون و نتیجه؛ مستندات به‌روز.

## گام‌ها (پس از تأیید)
1. افزودن کمکی ساخت «آژانس دیگر» به `CreatesAccounts` (بدون تغییر رفتار تست‌های موجود).
2. پر کردن ماتریس با اسکن همهٔ endpointهای `routes/web.php` و مدل‌های `agency_id`دار.
3. افزودن آزمون‌های شکاف طبق بند ۳ تصمیم‌ها.
4. اجرای `php artisan test` و ثبت خروجی واقعی؛ افزودن آزمون شکاف‌محور `AgencyIsolationTest`.
5. در صورت کشف نشت: توقف، ثبت در `08_LOGS/ERRORS.md` و گزارش به کاربر.
6. بروزرسانی مستندات، ساخت `REVIEW-TASK-013.md` و بازبینی مستقل QA/امنیت.

## ابهام‌ها (نیازمند تصمیم کاربر)
1. ماتریس پوشش کجا زندگی کند: بخش تازه در `06_QUALITY/TEST_PLAN.md` (پیشنهاد من) یا فایل مستقل `06_QUALITY/TENANCY_MATRIX.md`؟
2. اگر آزمون نشت واقعی پیدا کرد، آیا اجازهٔ «حداقل اصلاح» همان‌جا را می‌دهم یا فقط گزارش کنم و توقف؟ (پیشنهاد من: گزارش و توقف.)
