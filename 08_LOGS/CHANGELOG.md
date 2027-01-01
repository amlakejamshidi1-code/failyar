# Change Log: تاریخچه تغییرات

## هدف
ثبت تغییرات انجام‌شده در پروژه، همراه با شناسه وظیفه، فایل‌های تغییرکرده و شواهد مرتبط.

## قواعد ثبت
- فقط تغییرات واقعاً انجام‌شده را ثبت کنید.
- برای هر مورد، شناسه وظیفه یا خطای مرتبط را ذکر کنید.
- تفاوت میان تغییر پیشنهادی، تغییر انجام‌شده و تغییر تأییدشده را روشن نگه دارید.
- اطلاعات محرمانه، رمزها، کلیدها و داده‌های واقعی کاربران را در این فایل ننویسید.
- تغییرات را از جدیدترین مورد به قدیمی‌ترین مورد مرتب کنید.
- پس از تکمیل وظیفه، این فایل را به‌روزرسانی کنید.

## قالب ثبت تغییر

### 2027-01-01 - استقرار بستهٔ تصمیم ۶۴ روی failyar.ir (۱۷ فایل + ۳ migration + کش)
- **شناسه وظیفه یا خطا:** چرخهٔ استقرار پس از رسیدن شمارنده به ۵/۵؛ درخواست کاربر «تغییرات را روی سایت failyar.ir مستقر کن»؛ مبنای کد `ce98998`
- **نوع تغییر:** استقرار روی هاست + ۳ migration افزایشی (batch 6)؛ بدون تغییر مخرب جدول‌های موجود
- **خلاصه:** ۱۷ فایل روی `/home/failyar/failyar` آپلود شد: ۸ فایل PHP (`DepositRentConverter.php` تازه، `AgencyRateChange.php` تازه، `Property.php`، `Agency.php`، `PropertyController.php`، `Settings/AgencyController.php`، `UpdateAgencyRequest.php` و `BackupRun.php` که رفع باگ هم‌راستا بود)، ۳ migration (`2026_12_31_000000/1/2`)، دو ویو (`properties/show.blade.php`، `settings/agency/edit.blade.php`) و ۴ تصویر `public/images/landing/*.webp`. ابزار `deploy-files.ts` به `CP_USER`/`CP_PASS` نیاز داشت و در این محیط قابل اجرا نبود؛ از CLI `cpanel file:upload` استفاده شد.
- **آپلود:** ۱۷/۱۷ موفق؛ حجم چهار تصویر روی سرور دقیقاً برابر لوکال (۳۲٬۷۳۲ / ۵۴٬۳۳۲ / ۴۴٬۱۱۰ / ۵۲٬۹۵۰ بایت)؛ وجود `DepositRentConverter.php`، `AgencyRateChange.php`، هر ۳ migration و متن «تخمینی» در ویو نمایش ملک روی سرور تأیید شد.
- **migrationها:** `backup:run --keep=7` (بکاپ `db-20270101-074412.sql.gz` + `images-20270101-074412.tar.gz`، `exit=0`) سپس `migrate --force` → سه migration در batch 6، همه `DONE`، `exit=0`؛ `migrate:status` همه `Ran`؛ `optimize:clear` → `config:cache` → `route:cache` → `view:cache`، همه `exit=0`.
- **فایل‌های موقت:** دو رانر PHP توکن‌دار در `public/` که خود را `unlink` کردند؛ هر دو حالا ۴۰۴؛ کپی لوکال پاک شد.
- **چک زنده (۲۰۲۷-۰۱-۰۱ ≈۰۷:۴۵ UTC):** `/` ۲۰۰، `/login` ۲۰۰، `/up` ۲۰۰، `/sitemap.xml` ۲۰۰، `/robots.txt` ۲۰۰؛ `/dashboard`، `/notifications`، `/settings/agency` هر سه ۳۰۲ به `/login`؛ چهار تصویر landing هر یک ۲۰۰ `image/webp`. لاگ `laravel-2027-01-01.log` خطای تازه‌ای بعد از استقرار ندارد.
- **فایل‌های تغییرکرده:** `handoff.md` (بخش «وضعیت استقرار» و بازنشانی شمارنده)، همین فایل.
- **وضعیت:** انجام‌شده — شمارندهٔ چرخه به ۰/۵ بازنشانی شد؛ بازآزمایی با نشست مدیر (فیلد نرخ تبدیل در `/settings/agency` و خط «اجارهٔ معادل (تخمینی)» در نمایش ملک رهن) باقی است.

### 2026-12-31 - پیاده‌سازی تصمیم ۶۴: اجارهٔ معادل (تخمینی) از ودیعه با نرخ ۳٪ آژانس و snapshot روی ملک (تسک ۸ Todoist)
- **شناسه وظیفه یا خطا:** تسک Todoist `6jHGFh7gFF8v4c4V`
- **نوع تغییر:** کد (Support/مدل/کنترلر/۲ ویو) + سه migration جدید + تست؛ بدون پکیج جدید
- **خلاصه:** کلاس `App\Support\DepositRentConverter` (`calculate` و `fromProperty`؛ نرخ پیش‌فرض ۳٪، گردکردن half-up به ۱٬۰۰۰ تومان). migrationها: ستون `deposit_rent_rate` (decimal 5,2، پیش‌فرض 3.00) روی `agencies`؛ جدول `agency_rate_changes` (old_rate, new_rate, changed_by_user_id)؛ ستون‌های `equivalent_rent` و `equivalent_rent_rate` روی `properties`. مدل `AgencyRateChange` با `BelongsToAgency`؛ رابطهٔ `Agency::rateChanges()`؛ کاربر `Agency` ثابت `DEFAULT_DEPOSIT_RENT_RATE`. `PropertyController::store/update` با `applyEquivalentRentSnapshot` مقدار snapshot را ذخیره می‌کند (ملک فروش خالی). `Settings\AgencyController::update` با تغییر نرخ فقط در صورت تفاوت واقعی، ردیف تاریخچه می‌نویسد. فرم تنظیمات آژانس فیلد «درصد نرخ تبدیل ودیعه به اجاره» را گرفت (اعتبارسنجی `nullable|numeric|min:0|max:100` با نرمال‌سازی ارقام فارسی)؛ صفحهٔ نمایش ملک خط «اجارهٔ معادل (تخمینی)» را نشان می‌دهد. `BUSINESS_RULES.md` بند ۲ به‌روزرسانی شد (`تصمیم ۶۴`).
- **فایل‌های تغییرکرده:** `laravel/app/Support/DepositRentConverter.php` (جدید)، `laravel/app/Models/AgencyRateChange.php` (جدید)، سه migration جدید `2026_12_31_000000/1/2...`، `Agency.php`، `Property.php`، `PropertyController.php`، `Settings/AgencyController.php`، `UpdateAgencyRequest.php`، `resources/views/settings/agency/edit.blade.php`، `resources/views/properties/show.blade.php`، `tests/Unit/DepositRentConverterTest.php` (۱۵ تست)، `tests/Feature/Settings/AgencySettingsTest.php` (+۳ تست)، `tests/Feature/Properties/PropertyCrudTest.php` (+۵ تست)
- **آزمون یا شواهد:** `php artisan test --filter=DepositRentConverterTest` → **۱۵ پاس / ۱۸ assertion**؛ `--filter=AgencySettingsTest` → **۹ پاس / ۴۰ assertion**؛ `--filter=PropertyCrudTest` → **۱۵ پاس / ۷۰ assertion**؛ `php artisan test` (کل) → **۶۸۳ پاس / ۲۶۰۴ assertion، EXIT=0** (۲۰۲۶-۱۲-۳۱ ۱۰:۵۲ UTC)؛ `./vendor/bin/pint --dirty` → PASS (۱۳ فایل).
- **وضعیت:** انجام‌شده — پیاده‌سازی کامل (به‌جز migration روی سرور که در چرخهٔ استقرار بعدی اجرا می‌شود).

### 2026-12-31 - تصمیم ۶۵: ماندن روی هاست اشتراکی فعلی؛ مقصد آینده VPS آروان‌کلاد + چک‌لیست آمادگی مهاجرت (تسک ۹ Todoist)
- **شناسه وظیفه یا خطا:** تسک Todoist `6jHGFh8jRMFGcXf3`
- **نوع تغییر:** مستندات معماری / بک‌لاگ / چک‌لیست؛ بدون تغییر کد، migration، سرور یا سرویس جدید
- **خلاصه:** کاربر تأیید کرد که فعلاً روی **هاست اشتراکی cPanel فعلی** (`failyar.ir`) می‌مانیم و **مهاجرت انجام نمی‌شود**. مقصد آینده **VPS آروان‌کلاد** و **لیارا** به‌عنوان جایگزین مدیریت‌شدهٔ آن است. هیچ فایل، migration یا سرویس جدیدی افزوده یا تغییر نیافته است؛ تمام تغییرات فقط مستنداتی‌اند. محرک‌های بازنگری/مهاجرت: (۱) رسیدن به چند آژانس فعال یا اولین مشتری پولی؛ (۲) برخورد دوباره با محدودیت‌های هاست اشتراکی (WAF/ModSecurity، نسخهٔ PHP، بکاپ، فضا).
- **فایل‌های تغییرکرده:** `02_ARCHITECTURE/DECISIONS.md` (تصمیم ۶۵ + بند بسته‌شدهٔ موارد باز)، `08_LOGS/DECISIONS_LOG.md` (ردیف نمایه)، `07_TASKS/BACKLOG.md` (به‌روزرسانی بند پیگیری)، `06_DEPLOY/DEPLOY.md` (چک‌لیست آمادگی مهاجرت)، `memory.md` (ردیف تاریخ‌دار)، `handoff.md`
- **آزمون یا شواهد:** `git status` نشان می‌دهد فایل‌های مستندات تغییر کرده‌اند؛ هیچ تستِ جدید یا کد اجرا نشده است.
- **وضعیت:** انجام‌شده — تسک ۹ Todoist با برچسب `needs-decision` حذف و تیک خورد.

### 2026-12-31 - تصمیم ۳۲ جایگزین شد: فهرست پیش‌فرض آژانس تازه رسمی است (تسک ۱۹ Todoist)
- **شناسه وظیفه یا خطا:** تسک ۱۹ Todoist `6jHGFW7QMxQhXH6V` — بستن تناقض تصمیم ۳۲ با `CreateAgency`
- **نوع تغییر:** مستندات معماری و بک‌لاگ؛ بدون تغییر کد، تست، migration، پکیج یا `.env`
- **خلاصه:** کاربر گزینهٔ الف را تأیید کرد: تصمیم ۳۲ به‌نفع «فهرست پیش‌فرض رسمی آژانس تازه» جایگزین شد. هنگام `agency:create` برای همان آژانس ۵ امکان از `AmenityGroups::keys()` و ۵ برچسب ثابت (`فوری`، `ویژه`، `در حال مذاکره`، `اجاره`، `رهن`) با `agency_id` خود آژانس ساخته می‌شود؛ داده متعلق به خود آژانس است و مدیر می‌تواند در تنظیمات ویرایش/غیرفعال/حذف کند. یادداشت «بازنگری» قدیمی از متن تصمیم حذف و در بند «سابقه» ثبت شد. کد فعلی `CreateAgency` با این تصمیم هم‌خوان است و تغییری نکرد. بند باز «تناقض تصمیم ۳۲ با `agency:create`» از `07_TASKS/BACKLOG.md` حذف شد؛ بند باز «کپی فهرست برای آژانس موجود» دست‌نخورده ماند.
- **فایل‌های تغییرکرده:** `02_ARCHITECTURE/DECISIONS.md` (متن تصمیم ۳۲)، `08_LOGS/DECISIONS_LOG.md` (ردیف نمایهٔ تصمیم ۳۲)، `07_TASKS/BACKLOG.md` (حذف بند باز تناقض + به‌روزرسانی بند پیگیری)، `handoff.md`، همین فایل
- **آزمون یا شواهد:** `cd laravel && php artisan test --filter=CreateAgencyCommandTest` → **3 passed (18 assertions)، EXIT=0** (۲۰۲۶-۱۲-۳۱ ۱۰:۱۶ UTC). بررسی کد: `laravel/app/Console/Commands/CreateAgency.php` (ساخت ۵ امکان از `AmenityGroups::keys()` + ۵ برچسب با `forceFill(['agency_id' => $agency->id])`).
- **وضعیت:** انجام‌شده — برچسب `needs-decision` از تسک ۱۹ برداشته و تسک تیک خورد.

### 2026-12-31 - رفع ERR-2026-004: استثنای WAF روی پارامتر `q` اعمال شد؛ جست‌وجوی فارسی دیگر ۴۰۳ نمی‌گیرد
- **شناسه وظیفه یا خطا:** ERR-2026-004 (`08_LOGS/ERRORS.md`) — تسک Todoist `6jHGFgwGmX8jV6p3` (تسک ۳)
- **نوع تغییر:** لاگ خطا / بازآزمایی زنده (بدون تغییر کد، migration، پکیج، `.env` یا تنظیمات هاست از سمت پروژه)
- **خلاصه:** پاسخ پشتیبانی هاست رسید: «استثنای فقط برای همان قانون، روی پارامتر `q` و دامنهٔ `failyar.ir` اعمال شد و سایر قوانین و محافظت‌های امنیتی بدون تغییر فعال‌اند؛ جست‌وجوی «سعdataType» پس از اعمال دیگر با خطای ۴۰۳ مسدود نمی‌شود.» بازآزمایی زندهٔ همین سشن (curl، User-Agent مرورگر رایج، بدون نشست، مسیر VPN) شواهد: `/up` پایه → **۲۰۰**؛ `/up?q=سعdataType` → **۲۰۰**؛ `/up?q=سعdataType‌آباد` (با ZWNJ) → **۲۰۰** (`1829` بایت، `0.338110s`)؛ `/up?q=عادت` → **۲۰۰**؛ `/login?q=سعdataType` → **۲۰۰** (`15299` بایت)؛ چهار مسیر جست‌وجوی محافظت‌شده `/properties`، `/customers`، `/demands` و `/matching` با `q=سعdataType` → **۳۰۲** با `redirect_url=https://failyar.ir/login` (نه ۴۰۳ — ریدایرکت عادی احراز هویت لاراول). در مقابل `GET /up?q=<script>alert(1)</script>` → **۴۰۳**؛ یعنی محافظت WAF برای رشته‌های حمله بدون تغییر فعال است. اثر کاربری خطا (۴۰۳ روی جست‌وجوی فارسی) دیگر وجود ندارد و لایهٔ کد از قبل سالم بود (`PropertyFilterTest` ۱۶ تست / ۵۱ assertion، EXIT=0). **وضعیت ERR-2026-004 از `Blocked` به `Resolved` تغییر کرد.**
- **فایل‌های تغییرکرده:** `08_LOGS/ERRORS.md` (به‌روزرسانی نهایی و تاریخ رفع ERR-2026-004)، `handoff.md`، `memory.md` (مدخل ERR-2026-004)، `07_TASKS/BACKLOG.md` (تیک بند ERR-2026-004)، همین فایل
- **آزمون یا شواهد:** `cd laravel && php artisan test --filter=PropertyFilterTest` → **۱۶ تست / ۵۱ assertion / EXIT=0**. بازآزمایی زندهٔ همین سشن: همهٔ جست‌وجوهای فارسی (`سعdataType`، `سعdataType‌آباد`، `عادت`) روی `/up` و `/login` کد ۲۰۰؛ چهار مسیر جست‌وجوی محافظت‌شده کد ۳۰۲ به `/login`؛ رشتهٔ حمله `<script>` کد ۴۰۳ (WAF فعال).
- **وضعیت:** انجام‌شده — خطا Resolved؛ تسک ۳ Todoist با برچسب `needs-decision` تیک خورد. باقی‌ماندهٔ اختیاری: تأیید تکمیلی با نشست مدیر (جست‌وجوی زنده در پنل).

### 2026-12-31 - بازتولید چهار اسکرین‌شات لندینگ از پنل واقعی و اصلاح قاب‌بندی دو تصویر (تسک ۷ Todoist)
- **شناسه وظیفه یا خطا:** تسک ۷ Todoist `6jHGFh4r8GV9fGj3` (بازتولید اسکرین‌شات‌های landing بعد از تغییرات UI)
- **نوع تغییر:** رسانه — جایگزینی چهار تصویر `laravel/public/images/landing/*.webp`؛ بدون تغییر کد، migration یا پکیج
- **خلاصه:** تصاویر قدیمی (مبنای `4de3f61`، ۲۰۲۶-۱۲-۳۰) بعد از سه کامیت کهنه شده بودند: `4210234` (زنگ اعلان در سرصفحه + آیتم «اعلان‌ها» در ناوبری)، `837b690` (CSS) و `bb36f7a` (شمارندهٔ آرشیو تقاضا و فیلتر جست‌وجو فارسی). با روش پایدار `memory.md` بخش ۶ دوباره تولید شد: سرور استایل‌خوردهٔ موقت با `php artisan serve` روی کپی SQLite موقت (`.capture-tmp/demo.sqlite`) با دادهٔ نمونه (۱ آژانس، ۲ کاربر، ۵ مشتری، ۶ فایل، ۴ تقاضا، ۲ پیگیری امروز)؛ ورود واقعی با فرم در Chrome 159 headless + CDP؛ کپچر استایل‌خوردهٔ ۴ صفحهٔ `/dashboard`، `/properties`، `/matching`، `/customers` با پهنای ۱۲۰۰ در ارتفاع viewport دقیقاً برابر ابعاد هدف blade (dashboard 1200×1240، properties 1200×1043، matching و customers 1200×833) بدون top-crop و تبدیل WebP با کیفیت 82. بدون سرریز افقی: در ۱۲۰۰ همهٔ صفحات `scrollWidth==innerWidth` و در ۳۹۰ هم `390/390` برای داشبورد و فایل‌ها. فایل‌های موقت (`.capture-tmp/`) بعد از کپچر حذف و در `.gitignore` همگام شد.
- **فایل‌های تغییرکرده:** `laravel/public/images/landing/dashboard.webp` (54,332 بایت)، `laravel/public/images/landing/properties.webp` (52,950)، `laravel/public/images/landing/matching.webp` (44,110)، `laravel/public/images/landing/customers.webp` (32,732)، `08_LOGS/CHANGELOG.md` (این مدخل)، `.gitignore` (اضافه‌شدن `.capture-tmp/`)
- **اصلاح نوبت دوم (قاب‌بندی matching و customers):** در نوبت اول دو تصویر `matching` و `customers` بد قاب‌بندی شده بودند (سایدبار ثابت راست کشیده نشده بود و محتوا با فاصلهٔ خالی جابه‌جا بود)؛ علت این بود که `Page.captureScreenshot` با `captureBeyondViewport: true` روی صفحه‌های کوتاه‌تر، عنصر `position: fixed` را در کل ارتفاع بازترسیم نمی‌کند. اصلاح: ارتفاع viewport در CDP با `Emulation.setDeviceMetricsOverride` دقیقاً برابر ارتفاع هدف هر صفحه تنظیم شد (dashboard 1240، properties 1043، matching و customers 833) و کپچر بدون `captureBeyondViewport` گرفته شد؛ همراه با assert برنامه‌ای برای هر صفحه: `location.pathname` درست، `scrollWidth == innerWidth`، ارتفاع `.app-sidebar` برابر ارتفاع هدف (`sideH = 1240/1043/833/833`) و `x` سایدبار در سمت راست (`936`) و آینه‌نبودن حالت جمع‌شده (`collapsed=false`). سپس هر چهار تصویر دوباره در جای فایل‌های قبلی نصب و با کیفیت ۸۲ تبدیل شدند.
- **آزمون یا شواهد:** `cd laravel && php artisan test --filter=LandingPageTest` → **8 passed (26 assertions)، EXIT=0**؛ ابعاد نهایی با `getimagesize` تأیید شد (۱۲۰۰×۱۲۴۰ / ۱۲۰۰×۱۰۴۳ / ۱۲۰۰×۸۳۳ / ۱۲۰۰×۸۳۳، همه webp).
- **وضعیت:** انجام‌شده — تصویرهای landing با UI فعلی (زنگ اعلان و شمارنده‌های تازه) به‌روز شدند؛ تست سبز. تصویرها با رسیدن به شمارندهٔ ۵ تسک، در چرخهٔ بعدی استقرار به failyar.ir می‌روند.

### 2026-12-31 - بررسی زندهٔ مرکز اعلان: مسیرهای اعلان روی هاست فعال شدند (بستهٔ استقرار جاری) و رضایت محلی روی کپی DB ثبت شد
- **شناسه وظیفه یا خطا:** تسک Todoist `6jHGFgxQfp83pG2V` (بررسی زندهٔ مرکز اعلان پس از استقرار)
- **نوع تغییر:** مستندات / بازآزمایی (بدون تغییر کد، migration یا پکیج)
- **خلاصه:** دو مرحلهٔ جدا: (۱) بررسی زندهٔ `https://failyar.ir` بدون ورود و (۲) رضایت واقعی مرورگر روی کپی محلی DB. شروع بازگشایی این تسک: `/notifications` و `/sitemap.xml` هر دو **۴۰۴**، در حالی که `/up` و `/login` ۲۰۰ بودند (استقرار بستهٔ جاری هنوز نرسیده بود). در جریان همان ساعت مرجع (Task 1) استقرار را انجام داد و `GET /notifications` از ۴۰۴ به **۳۰۲** (`location=https://failyar.ir/login`) و `/notifications/latest` هم **۳۰۲** تبدیل شد؛ `/sitemap.xml` هم ۴۰۴ → **۲۰۰** (`896` بایت) و `/robots.txt` ۲۰۰ (`470` بایت). یعنی روت اعلان اکنون روی هاست وجود دارد و برای مهمان به `/login` ریدایرکت می‌کند (لاراول پاسخ می‌دهد؛ ۴۰۳/۴۰۴ نیست). دادهٔ سایت با ۲۸٬۶۵۸ بایت `/` و ۱۵٬۲۹۹ بایت `/login` و ۱۸٬۲۹ بایت `/up` پاسخ داده است. پس از آن، بررسی مرورگر واقعی روی نسخهٔ محلی با `php -S` روی کپی SQLite (دادهٔ `seed.php` با مدیر/همکار/آژانس دوم/کاربر بی‌اعلان، ۴ کاربر و ۵ اعلان) و Chrome headless + CDP اجرا شد: **۲۴ بررسی پاس، ۰ شکست**، شامل نشان ناخوانده با ۲ اعلان، پنل کشویی با ۳ اعلان (۲ ناخوانده) و دکمهٔ «خواندن همه»، خواندن تک از پنل (۲ → ۱ و نشان با ۱)، خواندن همه از پنل (۰ و نشان مخفی)، خواندن تک با فرم سرور روی `/notifications` (فلش «اعلان خوانده شد.» و صفر ناخوانده)، خواندن همه با فرم سرور (فلش «همهٔ اعلان‌ها خوانده شدند.» و حذف دکمه)، جداسازی کاربر (مشاور فقط اعلان خودش) و آژانس (مدیر آژانس ب فقط یک اعلان خودش و ۴۰۴ برای اعلان آژانس الف)، ۴۰۴ برای اعلان همکار در همان آژانس و اعلان آژانس دیگر، حالت خالی (نشان مخفی، «اعلانی ندارید.» در پنل و صفحه، بدون دکمهٔ خواندن همه) و `consoleErrors` فقط با ۳ درخواست ۴۰۴ عمدی (کاوش جداسازی) و هیچ خطای دیگر؛ `overflow:false` در ۱۴۴۰ (`scrollW 1425`) و ۳۹۰ (`scrollW 390`) برای داشبورد، پنل و `/notifications`. تصاویر در `.verify-tmp/shots/` (۶ تصویر) و نتیجهٔ خام در `.verify-tmp/verify-results.json`.
- **فایل‌های تغییرکرده:** `handoff.md` (بخش «وضعیت استقرار»)، `08_LOGS/CHANGELOG.md` (این مدخل)؛ اسکریپت‌های موقت `.verify-tmp/seed.php` و `.verify-tmp/verify-notifications.mjs` و کپی DB `.verify-tmp/browser.sqlite` — همه در مسیر موقت مخلوط و باید بعد از ثبت این مستند حذف شوند (در `.gitignore` یا پاک‌سازی بعدی).
- **آزمون یا شواهد:** `cd laravel && php artisan test --filter=NotificationCenterTest` → **۱۸ تست / ۶۴ assertion / EXIT=0**. مرورگر: `node .verify-tmp/verify-notifications.mjs` → ۲۴ PASS از ۲۴.
- **وضعیت:** انجام‌شده — رضایت محلی ۲۴/۲۴ و تست‌های ۱۸/۱۸ سبز. **بخشی که هنوز تیک خورد نیست:** رضایت روی سایت زنده با ورود مدیر (`/notifications` ۲۰۰، نشست، ۴۰۴ جداسازی در دامنهٔ ریلز) — مرجع Task 1 در حال استقرار بود و نشست مدیر با رمز سرور در دسترس نیست؛ این را در handoff به‌عنوان کار باز ثبت کرد.

### 2026-12-31 - بازآزمایی زندهٔ ERR-2026-004: واژه‌های «سعادت/سعادت‌آباد» دیگر ۴۰۳ نمی‌گیرند؛ وضعیت Blocked تا بررسی WHM
- **شناسه وظیفه یا خطا:** ERR-2026-004 (`08_LOGS/ERRORS.md`) — تسک Todoist `6jHGFgwGmX8jV6p3` (تسک ۳)
- **نوع تغییر:** مستندات / لاگ خطا؛ بازآزمایی زنده (بدون تغییر کد، migration، پکیج، `.env` یا تنظیمات هاست)
- **خلاصه:** بازآزمایی زنده روی `https://failyar.ir` با فاصلهٔ ۱۳ ثانیه بین درخواست‌ها (حداکثر ۵ درخواست در دقیقه، سه دستهٔ ۴ تا ۶ درخواستی، بدون نشست، مسیر VPN با `remote=198.18.0.62`). خروجی واقعی: `/up?q=سعادت` → **۲۰۰** (`1829` بایت، `0.401079s`)؛ `/up?q=سعادت‌آباد` → **۲۰۰** (`0.358104s` و تکرار `0.375106s`)؛ `/up?q=عادت` → **۲۰۰** (`0.372837s` و تکرار `0.423547s`)؛ کنترل‌ها `/up?q=ونک` و `/up?q=Saadat` → ۲۰۰؛ `/login?q=سعادت` و `/login?q=سعادت‌آباد` → **۲۰۰** (`15299` بایت)؛ `/properties?q=سعادت`، `/customers?q=سعادت`، `/demands?q=سعادت` و `/matching?q=سعادت` بدون نشست → **۳۰۲** با `redirect_url=https://failyar.ir/login` (`342` بایت). یعنی اثر کاربری ۴۰۳ در این نوبت بازتولید **نشد**. در مقابل `GET /up?q=<script>alert(1)</script>` → **۴۰۳** (`1829` بایت) و `GET /up?q=../../etc/passwd` → **۴۰۳** (`1829` بایت)؛ `GET /up?q=1' OR 1=1--` → ۲۰۰؛ یعنی WAF هنوز فعال است. هدرهای ۲۰۰ و ۴۰۳ یکسان و فقط Apache/Laravel‌اند و هیچ هدر WAF دیده نمی‌شود. `cpanel security:modsec-status` → `[fail] UAPI ModSecurity::list_domains: You do not have the feature “modsecurity”.`؛ پوشهٔ `logs` هاست فایل `modsec_audit` یا لاگ WAF ندارد و `.htaccess` هم `SecRule` ندارد. وضعیت ERR-2026-004 روی `Blocked` (لایهٔ هاست/WAF؛ لایهٔ کد سالم) می‌ماند تا تیکت WHM/هاست Rule ID را بدهد و بازآزمایی با نشست واردشده (`/properties`، `/customers`، `/demands`، `/matching` با `q=سعادت`) انجام شود.
- **فایل‌های تغییرکرده:** `08_LOGS/ERRORS.md` (به‌روزرسانی تاریخ‌دار ERR-2026-004 و خط وضعیت)، همین فایل
- **آزمون یا شواهد:** `cd laravel && php artisan test --filter=PropertyFilterTest` → **۱۶ تست / ۵۱ assertion / EXIT=0**؛ شامل `test_search_accepts_persian_area_terms_like_saadat_and_returns_200` و `test_search_accepts_persian_area_terms_like_adat_and_returns_200`. بررسی فقط‌خواندنی cPanel: `cpanel security:modsec-status` ناموفق (قابلیت modsecurity در حساب نیست)، `cpanel uapi Fileman list_files dir=logs`، `cpanel file:read public_html .htaccess`.
- **وضعیت:** انجام‌شده — مستندات به‌روز شد؛ خطا باز (`Blocked`) و نیازمند بررسی WHM/هاست و بازآزمایی با نشست است.

### 2026-12-31 - همگام‌سازی وضعیت ERR-2026-006 با واقعیت زنده (بسته‌شدن به Resolved)
- **شناسه وظیفه یا خطا:** ERR-2026-006 (`08_LOGS/ERRORS.md`) — تسک Todoist `6jHGFh34X9pp9j3V`
- **نوع تغییر:** مستندات / لاگ خطا (بدون تغییر کد، migration یا پکیج)
- **خلاصه:** آزمون زندهٔ `https://failyar.ir/up` پنج بار پیاپی با فاصلهٔ ۲ ثانیه (۲۰۲۶-۱۲-۳۱، ۰۰:۳۹ UTC) هر پنج بار کد **۲۰۰** برگرداند (زمان پاسخ ۰٫۳۱ تا ۰٫۳۶ ثانیه، `remote_ip=198.18.0.62`)؛ بن موقت آی‌پی ERR-2026-006 دیگر فعال نیست. هدر خطا از `Open` به `Resolved` تغییر کرد، تاریخ رفع ۲۰۲۶-۱۲-۳۱ ثبت شد و شواهد خام پنج درخواست زیر همان بخش افزوده شد. `07_TASKS/BACKLOG.md` ارجاعی به ERR-2026-006 ندارد.
- **فایل‌های تغییرکرده:** `08_LOGS/ERRORS.md` (سرصفحهٔ ERR-2026-006: `Open` → `Resolved`، تاریخ رفع و شواهد زنده)، همین فایل
- **آزمون یا شواهد:** دستور `for i in 1 2 3 4 5; do curl -sS -o /dev/null -w "%{http_code} %{time_total}s %{remote_ip}\n" --max-time 15 https://failyar.ir/up; sleep 2; done` → خروجی واقعی: `200 0.357871s 198.18.0.62`، `200 0.321552s 198.18.0.62`، `200 0.342868s 198.18.0.62`، `200 0.322786s 198.18.0.62`، `200 0.312244s 198.18.0.62` (۵ از ۵ = ۲۰۰). تست sanity: `cd laravel && php artisan test --filter=LandingPageTest` → نتیجه در گزارش سشن ثبت شد.
- **وضعیت:** انجام‌شده — وضعیت ERR-2026-006 اکنون با واقعیت زنده و شواهد تاریخ‌دار هم‌خوان است.

### 2026-12-30 - شمارندهٔ آرشیو تقاضاها، اصلاح متن‌های تأیید و شواهد کد ERR-2026-004
- **شناسه وظیفه یا خطا:** تسک Todoist «آزارهای UX ثبت‌شده از گام ۴» (`6jGM2274rMmG3FCx`) و «خطاهای باز و مسدودکننده» (`6jGJxcg68Vqf949Q`) — کامیت `bb36f7a`
- **نوع تغییر:** UI / RTL / آزمون / مستندات (بدون migration، بدون پکیج)
- **خلاصه:** (۱) `DemandController::index` شمارندهٔ `archivedCount` را با `Demand::onlyTrashed()->visibleTo($user)` می‌سازد؛ (۲) برچسب فیلتر تقاضاها به «شامل آرشیوها» یکدست شد و شمارنده با `Digits::toPersian` کنار آن آمد؛ (۳) متن `data-confirm` حذف مشتری و تقاضا به نام واقعی فیلتر («شامل آرشیوها») اصلاح شد؛ (۴) دو آزمون در `DemandRestoreTest` برای نمایش شمارنده و محدود بودن آن به آژانس/دامنهٔ دید؛ (۵) دو آزمون در `PropertyFilterTest` برای `q=سعادت` و `q=عادت` که کد ۲۰۰ و نبود افشا را تأیید می‌کنند؛ (۶) شاهد تأیید لایهٔ کد زیر ERR-2026-004 ثبت شد (جست‌وجوی `abort(403)` صفر، `PropertyFilters::apply()` از `LIKE` پارامتری با حذف `%`/`_` استفاده می‌کند).
- **فایل‌های تغییرکرده:** `laravel/app/Http/Controllers/DemandController.php`، `laravel/resources/views/demands/index.blade.php`، `laravel/resources/views/demands/partials/_card.blade.php`، `laravel/resources/views/customers/show.blade.php`، `laravel/tests/Feature/Demands/DemandRestoreTest.php`، `laravel/tests/Feature/Properties/PropertyFilterTest.php`، `08_LOGS/ERRORS.md`
- **آزمون یا شواهد:** `php artisan test` → ۶۶۰ پاس / ۲۵۵۳ assert، EXIT=0؛ `./vendor/bin/pint --dirty .` → PASS؛ بررسی مرورگر headless (۱۴۴۰ و ۳۹۰) روی صفحات `/demands` و `/demands?archived=1` → `overflow:false` و `consoleErrors:[]`؛ اسکریپت‌ها و پروفایل موقت مرورگر پس از بررسی حذف شدند.
- **وضعیت:** انجام‌شده — درخت محلی کامیت شده، بدون push. ERR-2026-004 همچنان `Blocked` در لایهٔ هاست/WAF است.

### 2026-12-30 - اصلاح مسیر ساخت آژانس تازه (مشتری صفر) در `agency:create`
- **شناسه وظیفه یا خطا:** تسک Todoist «گام ۴ — آژانس خودت به‌عنوان مشتری صفر» (`6jGJxqgXfQXp4HVQ`) — کامیت `432fc14`
- **نوع تغییر:** اصلاح باگ دستور کنسول + آزمون (بدون migration، بدون پکیج)
- **خلاصه:** در `CreateAgency` وارد کردن `use App\Support\PhoneNumber` اضافه شد (پیش‌تر فراخوانی `PhoneNumber::normalize` بدون import باعث fatal می‌شد)؛ `agency_id` برای ۵ امکانات و ۵ برچسب پیش‌فرض با `forceFill(...)->save()` تنظیم شد چون در `$fillable` نیست و در `create()` دور ریخته می‌شد؛ `slug` لازم‌شده امکانات (`'slug' => $group`) اضافه شد. مسیر ساخت آژانس تازه + مدیر حالا کامل کار می‌کند.
- **فایل‌های تغییرکرده:** `laravel/app/Console/Commands/CreateAgency.php`، `laravel/tests/Feature/Console/CreateAgencyCommandTest.php` (جدید)
- **آزمون یا شواهد:** `php artisan test --filter=CreateAgencyCommandTest` → ۳ پاس / ۱۸ assert؛ `php artisan test` → ۶۶۰ پاس / ۲۵۵۳ assert، EXIT=0؛ `./vendor/bin/pint` روی دو فایل → PASS.
- **وضعیت:** انجام‌شده — بخش کدنویسی‌شدنی تمام شد؛ «ورود دادهٔ واقعی آژانس» و «یک هفته استفادهٔ روزانه» کار فیزیکی مالک آژانس روی `failyar.ir` باقی می‌ماند.

### 2026-12-30 - نشان آرشیو، شمارندهٔ آرشیو و پیوند پس از ادغام مشتری
- **شناسه وظیفه یا خطا:** TASK-020 / پنج عضو «چه چیزی اذیت کرد» (گام ۴) — کامیت `837b690`
- **نوع تغییر:** قابلیت / UI / RTL / آزمون (بدون migration، بدون پکیج)
- **خلاصه:** (۱) نشان «آرشیوشده» روی کارت ملک در فهرست آرشیو (`properties/_card.blade.php`)؛ (۲) شمارندهٔ آرشیو با ارقام فارسی کنار چک‌باکس «شامل آرشیوها» در فهرست ملک‌ها و مشتریان (`properties/index.blade.php:111`، `customers/index.blade.php:72`، هر دو از `Digits::toPersian`)؛ (۳) دکمهٔ «بازگردانی» روی کارت آرشیوی در فهرست؛ (۴) ارقام فارسی در `successMessage` ادغام مشتری (`CustomerMergeController:135–137`)؛ (۵) پیوند «مشاهدهٔ مشتری» در پیام فلش موفقیت ادغام. همهٔ کوئری‌ها با `visibleTo($user)` به آژانس کاربر محدودند.
- **فایل‌های تغییرکرده:** `laravel/resources/views/properties/{_card,index}.blade.php`، `laravel/resources/views/customers/index.blade.php`، `laravel/app/Http/Controllers/{PropertyController,CustomerController,CustomerMergeController}.php`
- **آزمون یا شواهد:** `php artisan test` → ۶۵۳ پاس / ۲۵۲۲ assert، EXIT=0؛ `php artisan test --filter=PropertyFilterTest` → پاس (شامل `test_search_q_includes_area_name`)؛ `./vendor/bin/pint --test` → PASS.
- **وضعیت:** انجام‌شده — درخت محلی کامیت شده، بدون push.

### 2026-12-30 - بستن کانال زمان پاسخ ارسال کد بازیابی رمز (یافتهٔ F2)
- **شناسه وظیفه یا خطا:** یافتهٔ F2 بازبینی TASK-016 (تسک Todoist «بستن کانال زمانی بازیابی رمز»)
- **نوع تغییر:** اصلاح امنیتی کد + آزمون + مستندات (بدون migration، بدون پکیج، بدون تغییر `.env`)
- **خلاصه:** در `PasswordResetController::sendCode` برای شمارهٔ ناموجود، پیش از `OtpService::send` تأخیر ساختگی ثابت `Sleep::for(DUMMY_SEND_DELAY_MS)->milliseconds()` با `DUMMY_SEND_DELAY_MS = 200` اعمال می‌شود تا زمان پاسخ با شمارهٔ موجود یکی باشد. `deliver: $user !== null` دست‌نخورده ماند، پس پیامک واقعی به شمارهٔ ناموجود نمی‌رود.
- **فایل‌های تغییرکرده:** `laravel/app/Http/Controllers/Auth/PasswordResetController.php`، `laravel/tests/Feature/Auth/PasswordResetTest.php`، `02_ARCHITECTURE/DECISIONS.md` (تصمیم ۶۱)، `08_LOGS/DECISIONS_LOG.md`، `07_TASKS/BACKLOG.md`، همین فایل
- **آزمون یا شواهد:** `php artisan test --filter=PasswordResetTest` → ۳۱ پاس (۱۶۰ assert، دو آزمون تازه با `Sleep::fake()`: تأخیر ساختگی برای ناموجود، بدون تأخیر برای موجود)؛ `php artisan test` → ۶۱۷ پاس / ۲ خطای از پیش موجود `SessionLifetimeTest` (لوکال `SESSION_LIFETIME=120`، پایه)؛ `./vendor/bin/pint --test` روی دو فایل → PASS.
- **وضعیت:** انجام‌شده (آمادهٔ استقرار همراه بستهٔ بعدی؛ با `SMS_OTP_ENABLED=false` روی سرور مسیر فعال نیست).

### 2026-12-27 - بررسی فقط‌خواندنی cPanel برای ERR-2026-004 (۴۰۳ در Access Log؛ بدون ابزار WAF در حساب)
- **شناسه وظیفه یا خطا:** ERR-2026-004 و ERR-2026-006 (`08_LOGS/ERRORS.md`) — ادامهٔ بازآزمایی
- **نوع تغییر:** مستندات / لاگ خطا؛ بررسی فقط‌خواندنی cPanel از نشست باز کاربر (بدون تغییر تنظیمات، کد، migration، پکیج یا `07_TASKS/STATE.yaml`)
- **خلاصه:** در Tools حساب cPanel ابزار ModSecurity/WAF یا Imunify360 وجود ندارد. صفحهٔ Errors برای `failyar.ir` می‌گوید خطای وب‌سرور تازه‌ای نیست و صفحهٔ IP Blocker خالی است. Raw Access SSL امروز ۵۶ خط دارد: ۴۰۳های `/up?q=سعادت`، `/up?q=عادت`، `/login?q=سعادت` و رشته‌های حمله از IPهای `45.58.235.74` (۷ مورد) و `5.52.145.6` (۶ مورد) در خود Access Log ثبت شده‌اند؛ `ونک` و `Saadat` ۲۰۰ هستند. آرشیو دسامبر (۲۹۴۳ خط، ۷۲ پاسخ ۴۰۳) نشان می‌دهد IP مستقیم قبلی `85.133.165.32` هم ۲۴ پاسخ ۴۰۳ برای `/properties?q=سعادت/سعادت‌آباد` گرفته است. `.htaccess` در هر دو مسیر فقط ریدایرکت HTTPS/HSTS، Front Controller لاراول، `error_log` و هندلر PHP دارد و منطق ۴۰۳ ندارد. لاگ WAF/ModSecurity در حساب کاربری در دسترس نیست.
- **فایل‌های تغییرکرده:** `08_LOGS/ERRORS.md` (به‌روزرسانی تکمیلی ERR-2026-006 و شواهد cPanel در ERR-2026-004)، همین فایل
- **آزمون یا شواهد:** خواندن صفحات cPanel (`Errors`، `Raw Access`، `IP Blocker`، `File Manager`) و دریافت فقط‌خواندنی Access Log SSL فعلی، آرشیو دسامبر و `.htaccess` از همان نشست؛ بدون تغییر تنظیمات یا ارسال تیکت. نتیجه: ERR-2026-004 همچنان `Blocked` (لایهٔ وب‌سرور/هاست)؛ ERR-2026-006 همچنان `Open` و نامشخص.
- **وضعیت:** انجام‌شده — شواهد cPanel ثبت شد؛ رفع ۴۰۳ و تعیین وضعیت بن مسیر مستقیم نیازمند بررسی WHM/هاست است.

### 2026-12-27 - بازآزمایی ERR-2026-004 (۴۰۳ تکرار شد) و ERR-2026-006 (مسیر مستقیم قابل تفکیک نبود؛ نامشخص)
- **شناسه وظیفه یا خطا:** ERR-2026-004 و ERR-2026-006 (`08_LOGS/ERRORS.md`) — بازآزمایی
- **نوع تغییر:** مستندات / لاگ خطا (بدون تغییر کد، migration یا پکیج؛ `07_TASKS/STATE.yaml` تغییر نکرد)
- **خلاصه:** کاوش‌های بدون ورود از مسیر SOCKS5 `127.0.0.1:10810` (خروجی `45.58.235.1`) با فاصلهٔ ۱۳ تا ۲۰ ثانیه و حداکثر ۵ درخواست در دقیقه: `/up?q=سعادت`، `/up?q=عادت` و سه رشتهٔ حمله (`<script>`، `../../etc/passwd`، `1' OR 1=1--`) → ۴۰۳ با ۱۸۲۸ بایت و همان صفحه/هدرهای `/up` ۲۰۰ (فقط خط زمان رندر متفاوت)؛ `/up?q=ونک` و `/up?q=Saadat` → ۲۰۰؛ `/login?q=سعادت` → ۴۰۳ با ۱۵۲۹۹ بایت (بدون ثبت محتوا)؛ `/css/app.css` → ۲۰۰ (۱۱۳۵۵۳ بایت) و `/css/app.css?q=سعادت` → ۴۰۴ (۶۵۸۶ بایت). ERR-2026-004 همچنان بازتولید شد و `Blocked` ماند. برای ERR-2026-006، مسیر سیستم اکنون کاملاً از `arman-vpn` است (`ip route get 89.144.145.216` → `dev arman-vpn table 2026`؛ اینترفیس `eth0` وجود ندارد)؛ خروجی مستقیم و SOCKS هر دو `45.58.235.1` بود، `curl --interface wlp59s0` به `api.ipify.org` timeout شد و بنابراین مسیر مستقیم واقعی (`85.133.165.32`) قابل تست نبود. `curl /up` (از مسیر VPN) ۲۰۰ در `0.594578s`، پورت‌های ۴۴۳/۸۰/۲۰۸۳ باز (از همان مسیر)، ping ۱۰۰٪ loss و کنترل `example.com` ۲۰۰ شد؛ نتیجهٔ بن مسیر مستقیم **نامشخص** و ERR-2026-006 `Open` ماند.
- **فایل‌های تغییرکرده:** `08_LOGS/ERRORS.md` (به‌روزرسانی بخش‌های ERR-2026-006 و ERR-2026-004)، همین فایل
- **آزمون یا شواهد:** ۱۳ درخواست HTTP به `failyar.ir` در بازهٔ ۰۷:۲۶:۱۶ تا ۰۷:۳۰:۳۷ به وقت ایران (شامل سه نمونهٔ پایهٔ `/up`)؛ حداکثر ۵ درخواست در هر دقیقه؛ بدون ورود. کنترل `https://example.com` → ۲۰۰ در `0.612702s`. محدودیت: مسیر ورک‌تری `/root/orca/workspaces/CRM Harness/Error-ERR-2026-006-ERR-2026-005` دو بار `Permission denied` داد؛ تست‌ها و به‌روزرسانی در نسخهٔ در دسترس مخزن (`/home/mohamad-jamshidi/Opencode Projects/CRM Harness`، شاخهٔ `main`) انجام شد.
- **وضعیت:** ERR-2026-004 `Blocked` (۴۰۳ تکرار شد)؛ ERR-2026-006 `Open` (نامشخص، مسیر مستقیم در دسترس نبود).

### 2026-12-26 - بازآزمایی ERR-2026-004 از همین سیستم (کد ۴۰۳ تکرار شد؛ بن موقت آی‌پی)
- **شناسه وظیفه یا خطا:** ERR-2026-004 و ERR-2026-006 (`08_LOGS/ERRORS.md`) — گام ۴ بازآزمایی
- **نوع تغییر:** مستندات / لاگ خطا (بدون تغییر کد)
- **خلاصه:** ورود واقعی مدیر (`09928384029`) به `https://failyar.ir/login` از همین سیستم → ۳۰۲ → `/dashboard` ۲۰۰. fetch مستقیم: `q=سعادت` و `q=سعادت‌آباد` و `customers/demands/matching?q=سعادت` و `area=سعادت‌آباد` همه ۴۰۳؛ `q=ونک/جردن/سعاد/سع/عاد/دت/آباد` و `Saadat` لاتین ۲۰۰. بدنهٔ پاسخ ۴۰۳ بایت‌به‌بایت با صفحهٔ کنترل (`/properties` بدون پارامتر) یکسان است — کد اپ هیچ `403` ندارد (لایهٔ هاست/WAF). در طی بازآزمایی (~۳۰ درخواست پیاپی)، failyar.ir به این سیستم پاسخ نداد (timeout همهٔ پورت‌ها، ping ۱۰۰٪ گم) → بن موقت آی‌پی در فایروال هاست؛ همان الگوی `07_TASKS/REPORT-STEP-4.md` بخش ۶.
- **فایل‌های تغییرکرده:** `08_LOGS/ERRORS.md` (بخش ERR-2026-004 تکمیل و ERR-2026-006 جدید)، همین فایل
- **آزمون یا شواهد:** `GET /up` کد ۰۰۰ (۰۶:۲۱، بیش از ۱۰ دقیقه بعد از بن) — تا رفع بن تست زنده ممکن نیست.
- **وضعیت:** دو خطا باز — بررسی با هاست (وایت‌لیست IP یا صبر تا رفع بن).

### 2026-12-25 - استقرار TASK-022 روی `failyar.ir` (دلیل بستن تقاضا)
- **شناسه وظیفه یا خطا:** TASK-022 — گام ۹ آیتم ۶ (تصمیم ۵۹)
- **نوع تغییر:** استقرار (کد + migration) و شاهد زنده
- **خلاصه:** ۱۱ فایل با `06_DEPLOY/server/deploy-files.ts` (cPanel UAPI، SSH بسته) شامل migration `2026_12_24_000011`، `CloseDemandRequest` و `_close_form` تازه، `Demand`/`DemandOptions`/`DemandController`/`routes/web.php`/سه ویو/`app.css`. سپس فایل PHP موقت توکنی در `public` بکاپ (`db-20261225-102356.sql.gz`، ۷ نسخه) گرفت و `migrate --force` زد (`DONE`، `EXIT=0`)، ستون‌های `close_reason`/`close_note` ساخته شدند و فایل موقت خودش را پاک کرد (درخواست دوم ۴۰۴). آزمون واقعی مرورگر روی `failyar.ir` با ورود مدیر: ساخت مشتری/تقاضای آزمایشی از فرم واقعی، بستن با `sold` + توضیح، نمایش روی کارت و صفحهٔ تطبیق، خطای «سایر» بدون توضیح، ذخیرهٔ «سایر» با توضیح، reopen و پاک‌شدن دلیل؛ `consoleErrors:[]`.
- **فایل‌های تغییرکرده:** (روی سرور) ۱۱ فایل بالا؛ (هارنس) `06_DEPLOY/DEPLOY.md`، `07_TASKS/CURRENT_TASK.md`، همین فایل
- **آزمون یا شواهد:** تست لوکال پیش از استقرار ۶۱۶/۶۱۶، EXIT=0؛ بکاپ EXIT=0؛ migration `84.62ms DONE`؛ صفحهٔ تقاضا ۲۰۰، `/dashboard` ۳۰۲ بدون نشست، فایل موقت ۴۰۴؛ Chrome headless: `/demands` ۱ کارت، فلش‌های «تقاضا بسته شد.» / «دلیل بستن تقاضا به‌روزرسانی شد.» / «تقاضا باز شد.»؛ سرریز `1440/1440` و `390/390`. اسکرین‌شات‌ها `/tmp/crm-022-live/`.
- **وضعیت:** انجام‌شده — رکورد آزمایشی «مشتری آزمون ۰۲۲» + تقاضای ۱ به تصمیم محمد (۲۰۲۶-۱۲-۲۵) فعلاً روی سرور نگه داشته می‌شود.

### 2026-12-25 - گام ۱۰: تحقیق بازار (قیمت رقبا + راهنمای مصاحبه + پیشنهاد SaaS)
- **شناسه وظیفه یا خطا:** گام ۱۰ `07_TASKS/NEXT-ACTIONS.md` — تحقیق بازار (تنها آیتم باز MVP؛ وظیفهٔ مستندسازی، بدون تغییر کد)
- **نوع تغییر:** مستندات / تحقیق بازار
- **خلاصه:** سند تازهٔ `09_RESEARCH/MARKET-RESEARCH.md`: قیمت به‌روز ۸ فروشنده از صفحهٔ عمومی خودشان (زونکن، املاک‌یار، مدار، ملکی‌من، اتواملاک، پیشه‌یار، CRM املاک، دیدار) + جدول ۲۹ محصول ویندوزی/وب از مقالهٔ تجمیعی ۱ آذر ۱۴۰۵؛ مقایسهٔ هزینهٔ سالانهٔ آژانس ۵ نفره؛ راهنمای ۱۲ پرسشی مصاحبه و جدول پیگیری ۵ آژانس (کار انسانی، انجام‌نشده)؛ پیشنهاد ماندن روی SaaS با شرایط بازنگری. همه با تاریخ ۲۰۲۶-۱۲-۲۵ و ذکر منبع. تصمیم SaaS هنوز تأیید نشده و در `DECISIONS.md` ثبت نشده است.
- **فایل‌های تغییرکرده:** `09_RESEARCH/MARKET-RESEARCH.md` (جدید)، `07_TASKS/NEXT-ACTIONS.md`، `07_TASKS/BACKLOG.md`، همین فایل
- **آزمون یا شواهد:** مطالعهٔ صفحات عمومی فروشنده‌ها با curl و مرورگر headless (crmamlak.com و madarapp.ir با مرورگر چون قیمت‌ها با JS رندر می‌شوند)؛ بازهٔ وب ۱۵۰٬۰۰۰ تا ۲٬۵۰۰٬۰۰۰ تومان در ماه و ۹۰۰٬۰۰۰ تا ۱٬۹۰۰٬۰۰۰ به‌ازای هر کاربر؛ فایلیار ۳۰۰٬۰۰۰ برای کل آژانس، ارزان‌ترین در دستهٔ آژانس‌گسترده. آزمون کدی اجرا نشد (تغییر کد نبود).
- **وضعیت:** انجام‌شده — بخش قیمت رقبا ✅؛ تصمیم ۶۰ (SaaS) ✅ ثبت شد؛ مصاحبه با ۵ آژانس باز (نیازمند محمد).

### 2026-12-25 - ثبت تصمیم ۶۰: مدل تحویل SaaS
- **شناسه وظیفه یا خطا:** گام ۱۰ `07_TASKS/NEXT-ACTIONS.md` — بند «تصمیم SaaS یا نصب اختصاصی» (تأیید محمد: «تایید میکنم»)
- **نوع تغییر:** معماری / تصمیم محصول (بدون تغییر کد)
- **خلاصه:** تصمیم ۶۰ در `02_ARCHITECTURE/DECISIONS.md` با دلیل، گزینه‌های ردشده، پیامد و شرط بازنگری ثبت شد و نمایهٔ کوتاه آن به `08_LOGS/DECISIONS_LOG.md` اضافه شد: تحویل SaaS چندمستأجری روی سرور خودمان؛ نصب اختصاصی محصول دوم نیست؛ بازنگری فقط با یافتهٔ مصاحبه‌ها (هاست اختصاصی به‌عنوان خدمت پولی جداگانه).
- **فایل‌های تغییرکرده:** `02_ARCHITECTURE/DECISIONS.md`، `08_LOGS/DECISIONS_LOG.md`، `09_RESEARCH/MARKET-RESEARCH.md`، `07_TASKS/NEXT-ACTIONS.md`، `07_TASKS/BACKLOG.md`، همین فایل
- **آزمون یا شواهد:** بررسی متن تصمیم و نمایه؛ بند «تصمیم SaaS» در `NEXT-ACTIONS.md` تیک خورد. آزمون کدی اجرا نشد (تغییر کد نبود).
- **وضعیت:** انجام‌شده — تصمیم ۶۰ ثبت شد؛ تنها بند باز گام ۱۰ مصاحبه با ۵ آژانس املاک است (کار انسانی محمد).

### 2026-12-25 - TASK-022: دلیل بستن برای تقاضاهای بسته‌شده (تصمیم ۵۹، گام ۹ آیتم ۶)
- **شناسه وظیفه یا خطا:** TASK-022 — پیاده‌سازی و بازبینی دور ۱ (تصمیم ۵۹، گام ۹ آیتم ۶ از `NEXT-ACTIONS`)
- **نوع تغییر:** قابلیت / مهاجرت داده (غیرمخرب: دو ستون nullable) / آزمون / مستندات
- **خلاصه:** بستن تقاضا حالا دلیل اجباری از فهرست ثابت شش‌گانه می‌گیرد (`sold` «ملک پیدا شد و معامله انجام شد»، `rented` «ملک پیدا شد و رهن/اجاره انجام شد»، `cancelled` «مشتری منصرف شد»، `expired` «مهلت تقاضا گذشت»، `duplicate` «تقاضای تکراری»، `other` «سایر») و یک توضیح آزاد اختیاری (حداکثر ۱۰۰۰ کاراکتر، برای «سایر» اجباری با پیام «برای گزینهٔ سایر، توضیح دلیل را بنویسید.»). دو ستون nullable روی `demands`: `close_reason` (VARCHAR(30)) و `close_note` (TEXT)، بدون ایندکس و بدون backfill. `CloseDemandRequest` تنها منبع اعتبارسنجی/مجوز (`can('close')` = `canManage`؛ بدون مجوز تازه) و `agency_id` فقط از نشست. تغییر دلیل پس از بستن با روت جدا `PATCH /demands/{demand}/close-reason` (`demands.close-reason`) فقط روی تقاضای بسته؛ روی فعال خطای اعتبارسنجی. `reopen` وضعیت را فعال و هر دو ستون را null می‌کند. `store`/`update` این دو ستون و `status` را هرگز نمی‌نویسند. UI: partial مشترک `_close_form.blade.php` داخل `<details class="close-demand">` روی کارت (بدون JS هم کار می‌کند)؛ کارت بسته چیپ کهربایی «دلیل بستن: …» + توضیح و «تغییر دلیل بستن» دارد؛ صفحهٔ تطبیق بسته همان دلیل/توضیح را در نوار هشدار نشان می‌دهد؛ تقاضای آرشیوشده بلوک دلیل ندارد؛ تقاضای بستهٔ قدیمی «—»؛ توضیح با `{{ }}` escape و `white-space: pre-line`. `data-confirm` دکمهٔ بستن حذف شد. فلش خطای فهرست تقاضا به `$errors->any()`/`$errors->first()` تعمیم یافت.
- **فایل‌های تغییرکرده:** `laravel/database/migrations/2026_12_24_000011_add_close_reason_to_demands_table.php` (جدید)، `laravel/app/Models/Demand.php`، `laravel/app/Support/DemandOptions.php`، `laravel/app/Http/Requests/CloseDemandRequest.php` (جدید)، `laravel/app/Http/Controllers/DemandController.php`، `laravel/routes/web.php`، `laravel/resources/views/demands/partials/_close_form.blade.php` (جدید)، `laravel/resources/views/demands/partials/_card.blade.php`، `laravel/resources/views/demands/matching.blade.php`، `laravel/resources/views/demands/index.blade.php`، `laravel/public/css/app.css`، `laravel/tests/Feature/Demands/DemandCloseReasonTest.php` (جدید)، `laravel/tests/Feature/Demands/DemandTest.php`، `laravel/tests/Unit/DemandOptionsTest.php`، `07_TASKS/REVIEW-TASK-022.md` (جدید)، `07_TASKS/{CURRENT_TASK,STATE,BACKLOG,NEXT-ACTIONS}.md`، `02_ARCHITECTURE/{DECISIONS,DATABASE_SCHEMA}.md`، `03_DESIGN/SCREENS.md`، `08_LOGS/{DECISIONS_LOG,CHANGELOG}.md`
- **آزمون یا شواهد:** `php artisan test --compact` → **۶۱۶ تست / ۲۳۴۳ assert، EXIT=0** (پایه ۵۹۳/۲۲۳۹ — ۲۳ آزمون تازه، هیچ آزمونی حذف یا تضعیف نشد؛ فقط `test_close_and_reopen_flip_status` با payload دلیل تقویت شد). `vendor/bin/pint --dirty --format agent` → `{"tool":"pint","result":"passed"}`. `migrate` → `2026_12_24_000011.. DONE`؛ `migrate:rollback --step=1` → DONE و `migrate` دوباره → DONE؛ `migrate:status` → `[11] Ran`. مرورگر واقعی (Chrome headless + CDP) روی کپی `database/database.sqlite`: باز کردن `<details>`، ثبت واقعی «sold» + توضیح، دیدن دلیل/توضیح روی کارت بسته و صفحهٔ تطبیق، خطای «سایر» بدون توضیح با باز‌ماندن فرم، ذخیرهٔ «سایر» + توضیح، reopen و پاک‌شدن هر دو ستون؛ `overflow:false` در ۱۴۴۰ و ۳۹۰؛ `consoleErrors:[]`.
- **وضعیت:** انجام‌شده — PASS. **مستقر روی `failyar.ir` از ۲۰۲۶-۱۲-۲۵** (۱۱ فایل + migration `2026_12_24_000011` با فایل PHP موقت توکنی؛ بکاپ `db-20261225-102356.sql.gz`، EXIT=0؛ آزمون واقعی مرورگر روی سایت زنده). جزئیات: مدخل استقرار ۲۰۲۶-۱۲-۲۵ همین فایل.

### 2026-12-24 - بازنشانی رمز مدیر روی `failyar.ir`
- **شناسه وظیفه یا خطا:** درخواست کاربر — «رمز قبلی کار نمی‌کند و وارد سیستم نمی‌شوم»
- **نوع تغییر:** عملیات روی داده (رمز کاربر) / سرور — بدون تغییر کد مخزن
- **خلاصه:** رمز کاربر مدیر (`09928384029`، `users.id=1`، آژانس ۱ «املاک جمشیدی») با فایل PHP موقت توکنی در `public/` و از طریق cPanel UAPI `Fileman/upload_files` بازنشانی شد. اسکریپت با cast `hashed` مدل `User` رمز تازه را ذخیره کرد، با `Hash::check` تأیید کرد و سپس `unlink(__FILE__)` خود را حذف کرد. فایل موقت لوکال و فایل‌های رمز موقت هم پاک شدند. هیچ مقدار رمزی در این سند یا روی سرور نوشته نشد.
- **فایل‌های تغییرکرده:** `07_TASKS/STEP-4-CHECKLIST.md` (بخش ۱ ورود)، همین فایل
- **آزمون یا شواهد:** خروجی اسکریپت: `user=1`, `status_before=active`, `active_before=1`, `agency=1:1`, `password_verified=yes`, `rehashed=no`; درخواست دوم به فایل موقت → **۴۰۴** (پاک شده). ورود واقعی با HTTP روی `https://failyar.ir/login` (CSRF + POST) → **۲۰۰ روی `/dashboard`**؛ `GET /dashboard` → ۲۰۰، ۱۹۶۸۹ بایت، نام مدیر و دکمهٔ خروج دیده شد. (ورود هم‌زمان با مرورگر واقعی انجام نشد.)
- **وضعیت:** انجام‌شده — **زنده روی `failyar.ir`** (۲۰۲۶-۱۲-۲۴). رمز تازه فقط به کاربر اعلام شد؛ از او خواسته شد پس از ورود از `/account/password` عوضش کند.


### 2026-12-22 - استقرار: TASK-017 تا TASK-021 روی `failyar.ir`
- **شناسه وظیفه یا خطا:** استقرار بستهٔ پنج‌وظیفه‌ای (TASK-017، TASK-018، TASK-019، TASK-020، TASK-021)
- **نوع تغییر:** استقرار / مهاجرت داده (غیرمخرب: ۱ ستون + ۴ جدول) / مستندات
- **خلاصه:** ۵۹ فایل با `06_DEPLOY/server/deploy-files.ts` از طریق cPanel UAPI آپلود شد (۱۳ فایل `app/`، ۲۴ ویو، ۷ دارایی `public/`، ۵ migration، `routes/web.php` و `app.css`). ابزار توسعه (`laravel/.claude`، `.agents`، `.grok`، `.pi`، `composer.json/lock`، `.mcp.json`، `boost.json`، `AGENTS.md`) عمداً روی سرور نرفت. سپس با فایل PHP موقت توکنی در `public` (خودحذف با `unlink(__FILE__)`) بکاپ دیتابیس و `migrate --force` اجرا شد. کش‌های `routes-v7.php` و `config.php` روی سرور نبودند؛ `packages.php` پاک شد.
- **فایل‌های تغییرکرده:** `06_DEPLOY/DEPLOY.md` (بخش «استقرار گام ۹»)، همین فایل، `07_TASKS/{STATE.yaml,CURRENT_TASK,BACKLOG,NEXT-ACTIONS}.md`
- **آزمون یا شواهد:** تست لوکال پیش از آپلود: **۵۹۳ تست / ۲۲۳۹ assert، EXIT=0**. روی سرور: `backup:run --keep=7` → `db-20261222-083911.sql.gz`، EXIT=0؛ `migrate --force` → ۵ migration در batch 3 همه DONE، EXIT=0؛ `migrate:status` همه Ran؛ `view:clear` EXIT=0؛ `customer_amenity`/`customer_tag`/`demand_amenity`/`demand_tag` و ستون `customers.merged_into_id` موجود؛ درخواست دوم به فایل موقت → ۴۰۴ (پاک شده). زنده: `/`، `/login`، `/up`، `/forgot-password` → ۲۰۰؛ `/dashboard` → ۳۰۲ به `/login`؛ مسیرهای تازه (`/customers/{id}/merge`، `/properties/{id}/matching`، `/demands/{id}/matching`، `/settings/amenities`، `/settings/tags`) → ۳۰۲ به `/login`؛ `js/settings-sort.js`، `js/customers.js`، `js/amenities-tags.js`، `css/app.css` → ۲۰۰.
- **وضعیت:** انجام‌شده — **مستقر روی `failyar.ir`** (۲۰۲۶-۱۲-۲۲). تأیید بصری با نشست واقعی در مرورگر انجام نشد (رمز مدیر در دسترس نبود)؛ مسیرهای محافظت‌شده فقط با کد ۳۰۲ وجودشان تأیید شد.


### 2026-12-21 - TASK-021: امکانات و برچسب برای مشتری و تقاضا (تصمیم ۵۸، گام ۹ آیتم ۳)
- **شناسه وظیفه یا خطا:** TASK-021 — پیاده‌سازی و بازبینی دور ۱ (تصمیم ۵۸، گام ۹ آیتم ۳ از `NEXT-ACTIONS`)
- **نوع تغییر:** قابلیت / مهاجرت داده (غیرمخرب، فقط چهار `CREATE TABLE`) / آزمون / مستندات
- **خلاصه:** امکانات و برچسب‌ها که فقط روی ملک بودند به مشتری و تقاضا هم آمدند. چهار جدول واسط تازه `customer_amenity`، `customer_tag`، `demand_amenity`، `demand_tag` هم‌شکل `property_amenity`/`property_tag` (دو FK با `cascadeOnDelete`، کلید اصلی مرکب، بدون `agency_id` و timestamp). روابط `BelongsToMany` دوطرفه با اسکوپ‌های `withAmenities`/`withTags` (فعال، مرتب بر `sort_order` سپس `name`) تا فهرست‌ها N+1 نگیرند. اعتبارسنجی با همان قواعد ملک: `amenities` حداکثر ۵۰ و `tags` حداکثر ۱۰، هر عضو `distinct` و `Rule::exists` محدود به آژانس و `is_active`؛ `agency_id` همچنان فقط از نشست. نوشتن با `sync` داخل همان تراکنش ثبت/ویرایش و اجتماع (`syncWithoutDetaching`) در دو مسیر ادغام مشتری. فیلتر `amenities[]` (AND) و `tags[]` (OR) با چیپ و حذف تک‌تک در `/customers` و `/demands`؛ نمایش در صفحهٔ مشتری و کارت تقاضا (۳ برچسب + شمارش باقی + شمارش امکانات). فرم‌های سه ماژول به دو کامپوننت مشترک `x-amenities-form`/`x-tags-form` منتقل شدند و فهرست گزینه‌ها از `App\Support\AmenityTagOptions` می‌آید. تطبیق، امتیاز و مجوزها دست‌نخورده ماندند.
- **فایل‌های تغییرکرده:** `laravel/database/migrations/2026_12_21_035951..035954_*.php` (جدید)، `laravel/app/Models/{Customer,Demand,Amenity,Tag}.php`، `laravel/app/Http/Requests/{Store,Update}CustomerRequest.php`، `laravel/app/Http/Requests/StoreDemandRequest.php`، `laravel/app/Http/Controllers/{Customer,Demand,Property}Controller.php`، `laravel/app/Http/Controllers/CustomerMergeController.php`، `laravel/app/Support/{CustomerFilters,DemandFilters}.php`، `laravel/app/Support/AmenityTagOptions.php` (جدید)، `laravel/resources/views/components/{amenities-form,tags-form}.blade.php` (جدید)، `laravel/resources/views/properties/{_form.blade.php,partials/_amenities-form.blade.php,partials/_tags-form.blade.php}`، `laravel/resources/views/customers/{partials/_form,create,edit,index,show}.blade.php`، `laravel/resources/views/demands/{partials/_form,partials/_card,create,edit,index}.blade.php`، `laravel/public/css/app.css`، `laravel/tests/Feature/Customers/{CustomerAmenitiesTagsTest (جدید),CustomerMergeTest}.php`، `laravel/tests/Feature/Demands/DemandAmenitiesTagsTest.php` (جدید)، `07_TASKS/{PLAN,REVIEW}-TASK-021.md` (جدید)، `07_TASKS/{CURRENT_TASK,STATE,BACKLOG,NEXT-ACTIONS}.md`، `02_ARCHITECTURE/{DECISIONS,DATABASE_SCHEMA}.md`، `08_LOGS/{DECISIONS_LOG,CHANGELOG}.md`
- **آزمون یا شواهد:** `php artisan test --compact` → **۵۹۳ تست / ۲۲۳۹ assert، EXIT=0** (پایه ۵۶۴/۲۱۱۲ — ۲۹ آزمون تازه، هیچ آزمونی حذف یا تضعیف نشد). `vendor/bin/pint --dirty --format agent` پاس. `migrate:rollback --step=4` هر چهار جدول را برگرداند و `migrate` دوباره بدون خطا ساخت. مرورگر واقعی (Chrome headless + CDP، سه اجرا): ورود و ذخیرهٔ واقعی مشتری (`/customers/35`)، ذخیرهٔ واقعی تقاضا از فرم (`/demands` + فلش موفقیت)، انتخاب‌شده‌بودن مقادیر در فرم ویرایش هر دو، فیلتر AND امکانات و OR برچسب با چیپ، حذف واقعی چیپ «برچسب: فوری» و باقی‌ماندن بقیه، کارت تقاضا با ۳ برچسب و شمارش امکانات؛ `overflow:false` در ۱۴۴۰ و ۳۹۰ برای فرم‌ها، فهرست‌ها و صفحهٔ مشتری؛ `consoleErrors:[]`. در بازبینی یک نقص ظاهری پیدا و رفع شد: `.demand-card__tags` با دو padding اضافه، چیپ‌ها را از ردیف‌های کارت تودرتر می‌نشاند؛ پس از اصلاح `rows`/`tags`/`footer` هم‌تراز شدند (`left=611, right=851`).
- **وضعیت:** انجام‌شده — PASS. **مستقر روی `failyar.ir` از ۲۰۲۶-۱۲-۲۲** (بستهٔ پنج‌وظیفه‌ای؛ چهار migration `CREATE TABLE` با `migrate --force` اجرا شد، batch 3، همه DONE). جزئیات: مدخل استقرار ۲۰۲۶-۱۲-۲۲ همین فایل.

### 2026-12-21 - TASK-020: گام ۹ — آیتم‌های کوچک UX (تصمیم ۵۷)
- **شناسه وظیفه یا خطا:** TASK-020 — پیاده‌سازی و بازبینی دور ۱ (تصمیم ۵۷، گام ۹ از `NEXT-ACTIONS` — فقط آیتم‌های ۱، ۲، ۴، ۵)
- **نوع تغییر:** قابلیت / آزمون / مستندات (بدون migration)
- **خلاصه:** (۱) کارت تقاضا در `/demands` و تب تقاضاهای مشتری تعداد ملک‌های متصل را با `withCount('matches')` و فقط وقتی بزرگ‌تر از صفر است نشان می‌دهد؛ لینک به `demands.matching`؛ تقاضای آرشیوشده متن بی‌لینک. (۲) در `/matching` چک‌باکس «فقط تقاضاهای دارای ملک سازگار» با پارامتر `compatible` نتایج را به تقاضاهایی با حداقل یک `match` محدود می‌کند (`unknown` شامل نمی‌شود)، با حالت خالی مخصوص فیلتر و همان `visibleTo`. (۳) مرتب‌سازی کشیدنی در تنظیمات امکانات و برچسب‌ها: روت‌های `settings.amenities.sort` و `settings.tags.sort` با `App\Support\SortOrder` (تطبیق دقیق مجموعهٔ شناسه‌ها، ۴۰۴ برای ناقص/تکراری/آژانس دیگر، بازنویسی `sort_order` در تراکنش) و `public/js/settings-sort.js`؛ دکمه‌های بالا/پایین حفظ شدند. (۴) ورودی برچسب: `<datalist>` با listbox سفارشی و فیلتر زیررشته‌ای جایگزین شد؛ ناوبری کلید، انتخاب با کلیک/Enter، نبود تکرار و سقف ۱۰ برچسب حفظ شد. آیتم ۳ (امکانات/برچسب مشتری و تقاضا) و آیتم ۶ (دلیل بستن) نیازمند migration‌اند و به TASK-021/TASK-022 موکول شدند.
- **فایل‌های تغییرکرده:** `laravel/app/Http/Controllers/DemandController.php`، `laravel/app/Http/Controllers/CustomerController.php`، `laravel/resources/views/demands/partials/_card.blade.php`، `laravel/app/Http/Controllers/MatchingOverviewController.php`، `laravel/resources/views/matching/index.blade.php`، `laravel/app/Support/SortOrder.php` (جدید)، `laravel/app/Http/Controllers/Settings/AmenityController.php`، `laravel/app/Http/Controllers/Settings/TagController.php`، `laravel/routes/web.php`، `laravel/public/js/settings-sort.js` (جدید)، `laravel/resources/views/settings/{amenities,tags}/index.blade.php`، `laravel/resources/views/components/icon.blade.php`، `laravel/resources/views/properties/partials/_tags-form.blade.php`، `laravel/public/js/amenities-tags.js`، `laravel/public/css/app.css`، `laravel/tests/Feature/Demands/{DemandTest,DemandMatchingTest}.php`، `laravel/tests/Feature/Settings/{AmenitySettingsTest,TagSettingsTest}.php`، `07_TASKS/{PLAN,REVIEW}-TASK-020.md` (جدید)، `07_TASKS/{CURRENT_TASK,STATE,NEXT-ACTIONS}.md`، `02_ARCHITECTURE/DECISIONS.md`، `08_LOGS/{DECISIONS_LOG,CHANGELOG}.md`
- **آزمون یا شواهد:** `php artisan test --compact` → **۵۶۴ تست / ۲۱۱۲ assert، EXIT=0** (پایه ۵۵۳/۲۰۶۳ — ۱۱ آزمون تازه، هیچ آزمونی حذف یا تضعیف نشد). `vendor/bin/pint --dirty --format agent` پاس. مرورگر واقعی (Chrome headless + CDP) روی کپی `/tmp/crm020-verify/browser.sqlite`: ۲۳ بررسی پاس در ۱۴۴۰ و ۷ بررسی پاس در ۳۹۰، بدون خطای کنسول — کشیدن واقعی ردیف با ورودی CDP و ماندگاری پس از reload، فیلتر `compatible=1` و حذف تقاضای بی‌کاندید، زیررشتهٔ «سا» → «نوساز» و افزودن با ArrowDown+Enter، بدون سرریز افقی. `database/database.sqlite` دست‌نخورده ماند.
- **وضعیت:** انجام‌شده — PASS. **مستقر روی `failyar.ir` از ۲۰۲۶-۱۲-۲۲** (بستهٔ پنج‌وظیفه‌ای؛ فایل‌ها با `deploy-files.ts` آپلود شدند، بدون migration). جزئیات: مدخل استقرار ۲۰۲۶-۱۲-۲۲ همین فایل.

### 2026-12-20 - TASK-019: تطبیق معکوس، امتیازدهی و نشان «ملک تازه» (تصمیم ۵۶، گام ۸)
- **شناسه وظیفه یا خطا:** TASK-019 — پیاده‌سازی و بازبینی دور ۱ (تصمیم ۵۶، گام ۸ از `NEXT-ACTIONS`)
- **نوع تغییر:** قابلیت / آزمون / مستندات
- **خلاصه:** صفحهٔ معکوس `GET /properties/{property}/matching` ساخته شد تا مشاور از روی ملک تقاضاهای سازگار را ببیند. نامزدها فقط تقاضاهای فعال همان آژانس با همان بخش فایلینگ و نوع معامله‌اند و هر جفت با همان `DemandMatching::evaluate()` ارزیابی می‌شود، پس نتیجهٔ دو جهت یکسان است. امتیاز ۰–۱۰۰ محاسبه‌شده (بدون migration و بدون ذخیره): فروش قیمت ۶۰/متراژ ۴۰، رهن و اجاره ودیعه ۳۵/اجاره ۳۵/متراژ ۴۰؛ داخل بازه وزن کامل، ثبت‌نشده ۳۰٪، خارج ۰؛ بُعد پولی جهت‌دار از ۱ در کف تا ۰٫۷ در سقف؛ بدون بازه ۲۵؛ باندهای وضعیت همیشه با امتیاز هم‌راستا. نشان «ملک تازه» برای ملکی که بعد از تقاضا و در ۷ روز گذشته ثبت شده و متصل نیست، در هر دو جهت و شمارش `fresh` در نمای کلی `/matching`. اتصال از جهت معکوس همان روت‌های `demands.matching.connect`/`disconnect` را صدا می‌زند. کارت کناری «تطبیق با تقاضا» در صفحهٔ ملک زنده شد و متن نادرست «پس از فعال‌شدن ماژول درخواست‌ها» حذف شد. مرکز اعلان و کانال پیامکی/ایمیلی خارج از این وظیفه است.
- **فایل‌های تغییرکرده:** `laravel/app/Support/DemandMatching.php`، `laravel/app/Support/PropertyMatching.php` (جدید)، `laravel/app/Http/Controllers/PropertyMatchingController.php` (جدید)، `laravel/app/Http/Controllers/DemandMatchingController.php`، `laravel/app/Http/Controllers/PropertyController.php`، `laravel/app/Policies/PropertyPolicy.php`، `laravel/app/Models/Property.php`، `laravel/routes/web.php`، `laravel/resources/views/properties/matching.blade.php` (جدید)، `laravel/resources/views/properties/partials/_demand_match_card.blade.php` (جدید)، `laravel/resources/views/properties/show.blade.php`، `laravel/resources/views/demands/matching.blade.php`، `laravel/resources/views/matching/index.blade.php`، `laravel/public/css/app.css`، `laravel/tests/Unit/DemandMatchingScoreTest.php` (جدید)، `laravel/tests/Feature/Properties/PropertyMatchingTest.php` (جدید)، `07_TASKS/{PLAN,REVIEW}-TASK-019.md` (جدید)، `07_TASKS/{CURRENT_TASK,STATE,BACKLOG,NEXT-ACTIONS}.md`، `01_PRODUCT/{REQUIREMENTS,FEATURES,BUSINESS_RULES,USER_STORIES}.md`، `02_ARCHITECTURE/DECISIONS.md`، `03_DESIGN/{SCREENS,COMPONENTS}.md`، `06_QUALITY/TEST_PLAN.md`، `08_LOGS/{DECISIONS_LOG,CHANGELOG,ERRORS}.md`
- **آزمون یا شواهد:** `php artisan test` → **۵۵۳ تست / 2063 assert، EXIT=0** (پایه ۵۲۸/۱۹۸۴ — ۲۵ آزمون تازه). `PropertyMatchingTest` → ۱۴/۵۸؛ `DemandMatchingScoreTest` + `DemandMatchingTest` → ۲۳/۵۸. `vendor/bin/pint --test` روی فایل‌های تغییرکرده پاس. مرورگر واقعی (Chrome headless + CDP) روی کپی `/tmp/crm-019-browser.sqlite`: ۲۴ بررسی پاس / ۰ خطا — اتصال واقعی از جهت معکوس، کاهش شمارش تازه از ۲ به ۱، تبدیل کارت به فرم قطع اتصال، `overflow:false` در ۱۴۴۰ و ۳۹۰، بدون خطای کنسول.
- **وضعیت:** انجام‌شده — PASS. **مستقر روی `failyar.ir` از ۲۰۲۶-۱۲-۲۲** (بستهٔ پنج‌وظیفه‌ای). جزئیات: مدخل استقرار ۲۰۲۶-۱۲-۲۲ همین فایل.

### 2026-12-20 - TASK-018: ادغام کامل مشتری (تصمیم ۵۵)
- **شناسه وظیفه یا خطا:** TASK-018 — پیاده‌سازی و بازبینی دور ۱ (تصمیم ۵۵)
- **نوع تغییر:** قابلیت / مهاجرت داده (غیرمخرب) / آزمون / مستندات
- **خلاصه:** دو روت `GET/POST /customers/{customer}/merge` ساخته شد تا مدیر آژانس یا مشاور مالک، دو مشتری تکراری با شماره‌های متفاوت را از خود رابط کاربری ادغام کند. ملک‌ها (`properties.owner_customer_id`)، تقاضاها (`demands.customer_id`) و پیگیری‌ها (`follow_ups.customer_id`) با `withTrashed()` و در یک `DB::transaction` با `lockForUpdate()` به رکورد ماندگار منتقل می‌شوند؛ `type` جمع می‌شود، `notes` با خط خالی پیوند می‌خورد، `name` و `assigned_user_id` با radio انتخاب می‌شوند و شمارهٔ رکورد ماندگار برنده است. بازنده حذف نرم می‌شود و ستون nullable تازهٔ `merged_into_id` پر می‌شود؛ در فیلتر آرشیو با برچسب «ادغام‌شده در ...» و بدون دکمهٔ بازگردانی دیده می‌شود و `CustomerController::restore` بازگردانی آن را رد می‌کند (جلوگیری از مشتری زامبی). پیام موفقیت با شمارش واقعی است. طرف دوم با `visibleTo()->findOrFail()` پیدا می‌شود و مجوز `update` روی هر دو رکورد سنجیده می‌شود؛ `agency_id` از هیچ ورودی خوانده نمی‌شود. مسیر ادغام فرم (شمارهٔ یکسان، تصمیم ۳۵) دست‌نخورده ماند.
- **فایل‌های تغییرکرده:** `laravel/database/migrations/2026_12_20_000010_add_merged_into_id_to_customers_table.php` (جدید)، `laravel/app/Models/Customer.php`، `laravel/app/Http/Controllers/CustomerMergeController.php` (جدید)، `laravel/app/Http/Requests/MergeCustomerRequest.php` (جدید)، `laravel/app/Http/Controllers/CustomerController.php`، `laravel/routes/web.php`، `laravel/resources/views/customers/merge.blade.php` (جدید)، `laravel/resources/views/customers/{show,index}.blade.php`، `laravel/public/js/customers.js`، `laravel/public/css/app.css`، `laravel/tests/Feature/Customers/CustomerMergeTest.php` (جدید)، `laravel/tests/Feature/Customers/CustomerRestoreTest.php`، `07_TASKS/{PLAN,REVIEW}-TASK-018.md`، `02_ARCHITECTURE/DECISIONS.md`، `08_LOGS/{DECISIONS_LOG,CHANGELOG}.md`، `07_TASKS/{CURRENT_TASK,STATE,BACKLOG,NEXT-ACTIONS}.md`
- **آزمون یا شواهد:** `php artisan test` → **۵۲۸ تست / ۱۹۸۴ assert، EXIT=0** (پایه ۵۰۳/۱۸۸۸ — ۲۵ آزمون تازه، هیچ آزمونی حذف یا تضعیف نشد؛ اجرا روی کپی `database/database.sqlite`). `CustomerMergeTest` → ۲۴ تست / ۸۹ assert؛ `CustomerRestoreTest` → ۱۳ تست / ۴۷ assert؛ `--testsuite=Unit` → ۷۶ / ۲۳۰. `php artisan migrate` → "Nothing to migrate."؛ `route:list` هر دو روت ادغام را نشان می‌دهد؛ `vendor/bin/pint --test` روی ۷ فایل تغییرکرده پاس. مرورگر واقعی (Chrome headless + CDP): جریان کامل ادغام با دو مشتری نمونه پاس شد (فلش «… ۲ ملک، ۱ تقاضا و ۱ پیگیری منتقل شد.»، فلش به صفحهٔ ماندگار، ۴۰۴ شدن رکورد بازنده، نشان «ادغام‌شده در ...» بدون دکمهٔ بازگردانی، رد بازگردانی، قفل‌ماندن شمارهٔ بازنده)؛ `overflow:false` در ۱۴۴۰ و ۳۹۰ روی `/customers/13/merge`، `/customers?archived=1` و `/customers/13`. دو FAIL اسکریپتی در `07_TASKS/REVIEW-TASK-018.md` بخش ۵ مستند شد (متن خطای سمت سرور در لحظهٔ بررسی اسکریپت خوانده نشد؛ تنها ورودی کنسول ۴۰۴ عمداً ساخته‌شده توسط خود اسکریپت بود).
- **وضعیت:** انجام‌شده — PASS. **مستقر روی `failyar.ir` از ۲۰۲۶-۱۲-۲۲** (بستهٔ پنج‌وظیفه‌ای؛ migration غیرمخرب `merged_into_id` با `migrate --force` اجرا شد). جزئیات: مدخل استقرار ۲۰۲۶-۱۲-۲۲ همین فایل.

### 2026-12-18 - TASK-017: بازگردانی مشتری و تقاضا از UI (تصمیم ۵۴)
- **شناسه وظیفه یا خطا:** TASK-017 — بازبینی دور ۱ (تصمیم ۵۴)
- **نوع تغییر:** قابلیت / آزمون / مستندات
- **خلاصه:** مشتری آرشیوشده و تقاضای حذف‌شده از خود فهرست، با چک‌باکس «نمایش آرشیوشده‌ها» (`archived=1`) دیده و بازگردانی می‌شوند. دو روت `PATCH /customers/{customer}/restore` و `PATCH /demands/{demand}/restore` با `withTrashed()`، مجوز از `restore` در Policy (`canManage`)، دکمهٔ بازگردانی در ردیف جدول و کارت موبایل. پیام تأیید حذف در جزئیات مشتری صادق شد. بازبینی دو ایراد (F1) پیدا کرد: (۱) تقاضای فعال با مشتری آرشیوشده لینک مرده به `customers.show` داشت و نام «مشتری نامشخص» می‌نمود؛ (۲) گزارش شد فرم‌های بازگردانی `data-confirm` ندارند اما بررسی نشان داد هر سه دارند. F1 در همین دور اصلاح شد: `DemandController::index` رابطه `customer` را با `withTrashed()` بارگذاری و ویو لینک را فقط برای مشتری فعال می‌سازد. آزمون قفل‌کننده: `test_active_demand_with_archived_customer_shows_name_without_dead_link`. مرورگر واقعی (CDP) در ۱۴۴۰/۳۹۰ روی `/customers?archived=1` و `/demands?archived=1` تأیید شد: `overflow:false`، `consoleErrors:[]`، نشان/دکمه/چیپ در هر چهار حالت. کلیک واقعی روی بازگردانی هر دو رکورد → `deleted_at` NULL، فلش موفقیت، رکورد در فهرست پیش‌فرض.
- **فایل‌های تغییرکرده:** `laravel/app/Support/CustomerFilters.php`، `laravel/app/Support/DemandFilters.php`، `laravel/app/Http/Controllers/CustomerController.php`، `laravel/app/Http/Controllers/DemandController.php`، `laravel/routes/web.php`، `laravel/resources/views/customers/index.blade.php`، `laravel/resources/views/customers/show.blade.php`، `laravel/resources/views/demands/index.blade.php`، `laravel/resources/views/demands/partials/_card.blade.php`، `laravel/public/css/app.css`، `laravel/tests/Unit/CustomerFiltersTest.php`، `laravel/tests/Unit/DemandFiltersTest.php`، `laravel/tests/Feature/Customers/CustomerRestoreTest.php` (جدید)، `laravel/tests/Feature/Demands/DemandRestoreTest.php` (جدید)، `07_TASKS/PLAN-TASK-017.md` (جدید)، `07_TASKS/REVIEW-TASK-017.md` (جدید)، `02_ARCHITECTURE/DECISIONS.md`، `08_LOGS/DECISIONS_LOG.md`، `08_LOGS/CHANGELOG.md`، `07_TASKS/{CURRENT_TASK,STATE,BACKLOG,NEXT-ACTIONS}.md`، `03_DESIGN/SCREENS.md`، `06_QUALITY/TEST_PLAN.md`
- **آزمون یا شواهد:** `php artisan test` → **۵۰۳ تست / ۱۸۸۸ assert، EXIT=0** (پایه ۴۷۲/۱۷۸۱ — ۳۱ آزمون تازه، هیچ آزمونی حذف نشد). `CustomerRestoreTest` → ۱۲ تست / ۳۲ assert؛ `DemandRestoreTest` → ۱۲ تست / ۴۲ assert. `pint --test` روی فایل‌های جدید سبز؛ سه فایل لمس‌شده از پیش در HEAD هم سبز نبودند (`CustomerController.php`، `CustomerFilters.php`، `CustomerFiltersTest.php`).
- **وضعیت:** انجام‌شده — PASS. **مستقر روی `failyar.ir` از ۲۰۲۶-۱۲-۲۲** (بستهٔ پنج‌وظیفه‌ای؛ بدون migration). جزئیات: مدخل استقرار ۲۰۲۶-۱۲-۲۲ همین فایل.

### 2026-12-17 - TASK-016 بازبینی: رفع تصاحب حساب در بازیابی رمز (F1)
- **شناسه وظیفه یا خطا:** TASK-016 — بازبینی دور ۱ (تصمیم ۵۳)
- **نوع تغییر:** رفع امنیتی / آزمون / مستندات
- **خلاصه:** بازبینی نشان داد نشست تأییدشده به شماره‌ای که کدش سنجیده شد گره نخورده بود: کاربر کد شمارهٔ خودش را تأیید می‌کرد، بعد شمارهٔ حساب دیگری را در فرم «دریافت کد» می‌زد و رمز آن حساب را عوض می‌کرد (حتی بین دو آژانس). اصلاح: کلید نشست `password_reset_verified_phone` هنگام تأیید نوشته می‌شود و `hasVerifiedSession()` با `hash_equals` یکی‌بودنش با `password_reset_phone` را می‌سنجد؛ `sendCode()` در هر درخواست کد (موفق یا ناموفق) با `forgetVerification()` تأیید قبلی را باطل می‌کند. سه آزمون رگرسیون افزوده شد که روی کد پیش از اصلاح هر سه شکست می‌خورند. گزارش کامل: `07_TASKS/REVIEW-TASK-016.md` (حکم PASS).
- **فایل‌های تغییرکرده:** `laravel/app/Http/Controllers/Auth/PasswordResetController.php`، `laravel/tests/Feature/Auth/PasswordResetTest.php`، `07_TASKS/REVIEW-TASK-016.md` (جدید)، `07_TASKS/{CURRENT_TASK,STATE,BACKLOG}.md`، `02_ARCHITECTURE/DECISIONS.md`، `08_LOGS/{CHANGELOG,DECISIONS_LOG}.md`، `06_DEPLOY/DEPLOY.md`
- **آزمون یا شواهد:** `php artisan test` → **۴۷۲ تست / ۱۷۸۱ assert، EXIT=0**؛ `PasswordResetTest` → ۲۹ تست / ۱۵۲ assert؛ `OtpLoginTest` → ۲۲ تست / ۱۷۵ assert؛ `pint --test` سبز. بازتولید سناریوی حمله روی کد اصلاح‌شده: «victim password changed? no — BLOCKED». آزمونِ آزمون: با کنترلر قدیمی هر سه آزمون تازه شکست خوردند. فایل روی `failyar.ir` رفت؛ sha256 سرور و لوکال یکسان (`797873c0…dc75f7`)؛ `/forgot-password` ۲۰۰، `/reset-password` ۳۰۲ به `/forgot-password`، `/login` ۲۰۰، `/` و `/up` ۲۰۰.
- **وضعیت:** انجام‌شده — PASS و **مستقر روی `failyar.ir`**. `SMS_OTP_ENABLED` خاموش ماند (sms.ir سندباکس). نشت زمانی مسیر ارسال کد (F2) برای پیگیری جدا ثبت شد.

### 2026-12-17 - TASK-016 فاز C: بازیابی رمز با کد پیامکی
- **شناسه وظیفه یا خطا:** TASK-016 فاز C (تصمیم ۵۳)
- **نوع تغییر:** قابلیت / رابط کاربری / آزمون / مستندات
- **خلاصه:** بازیابی رمز سه گام شد: `/forgot-password` شماره می‌گیرد و کد با `purpose=password_reset` می‌فرستد، `/forgot-password/verify` کد را می‌سنجد و نشست تأییدشدهٔ ۱۰ دقیقه‌ای می‌سازد، `/reset-password` رمز تازه را با همان سیاست `min:8` + `confirmed` می‌گیرد. لینک مردهٔ «رمز عبور را فراموش کرده‌اید؟» به `/forgot-password` وصل شد. پاسخ ارسال برای شمارهٔ موجود، ناموجود، کاربر غیرفعال و آژانس غیرفعال یکسان است و پیامک فقط برای کاربر فعال آژانس فعال می‌رود. بعد از تغییر رمز، `remember_token` می‌چرخد، `sessions` همان کاربر پاک و نشست فعلی باطل می‌شود. پاک‌کردن نشست‌ها از `LogoutOtherDevicesController` به `App\Support\UserSessions` منتقل شد تا دو مسیر یک رفتار داشته باشند.
- **فایل‌های تغییرکرده:** `laravel/app/Http/Controllers/Auth/PasswordResetController.php` (جدید)، `laravel/app/Http/Requests/Auth/PasswordResetRequest.php` (جدید)، `laravel/app/Support/UserSessions.php` (جدید)، `laravel/resources/views/layouts/auth.blade.php` (جدید)، `laravel/resources/views/auth/{forgot-password,reset-password}.blade.php` (جدید)، `laravel/public/js/reset.js` (جدید)، `laravel/app/Http/Controllers/Account/LogoutOtherDevicesController.php`، `laravel/routes/web.php`، `laravel/config/auth.php`، `laravel/resources/views/auth/login.blade.php`، `laravel/public/css/app.css`، `laravel/tests/Feature/Auth/PasswordResetTest.php` (جدید)، `02_ARCHITECTURE/DECISIONS.md`، `08_LOGS/DECISIONS_LOG.md`، `03_DESIGN/SCREENS.md`، `07_TASKS/{CURRENT_TASK,STATE}`.
- **آزمون یا شواهد:** `php artisan test` → **۴۶۹ تست / ۱۷۶۰ assert، EXIT=0** (۲۶ آزمون تازه در `PasswordResetTest`). جریان زنده روی `php artisan serve --no-reload` با `SMS_OTP_ENABLED=true SMS_DRIVER=log`: `POST /forgot-password` → ۳۰۲ + پیام عمومی؛ کد در لاگ با شمارهٔ ماسک‌شده (`0912***9999`)؛ `POST /forgot-password/verify` → ۳۰۲ به `/reset-password`؛ `POST /reset-password` → ۳۰۲ به `/login`؛ ورود با رمز قدیم ناموفق و با رمز تازه → ۳۰۲ به `/dashboard` و `GET /dashboard` → ۲۰۰. بدون نشست تأییدشده: `GET /reset-password` → ۳۰۲ به `/forgot-password`. مرورگر واقعی (Chrome 159 headless، CDP) در ۱۴۴۰ و ۳۹۰: `scrollWidth == innerWidth` و بدون عنصر بیرون‌زده در هر چهار صفحه (فرم درخواست، فرم با فیلد کد، رمز تازه در دو عرض)؛ فونت `IRANYekan`. تصاویر در `/tmp/opencode/shots-phase-c/`. `pint --test` روی فایل‌های تغییرکرده سبز.
- **وضعیت:** انجام‌شده — PASS و **مستقر روی `failyar.ir`** (۲۰۲۶-۱۲-۱۷). شاهد زنده در `06_DEPLOY/DEPLOY.md` بخش «استقرار فاز C».

### 2026-12-17 - استقرار فاز B و صفحهٔ عمومی روی سرور
- **شناسه وظیفه یا خطا:** TASK-016 فاز B + تصمیم ۵۲ (لندینگ)
- **نوع تغییر:** استقرار / migration / مستندات
- **خلاصه:** ۲۶ فایل با `deploy-files.ts` روی `failyar.ir` رفت: کل زنجیرهٔ ورود با کد پیامکی (`OtpLoginController`، `OtpService`، `OtpException`، مدل `OtpCode`، دو Request، روت‌ها، پنل `login.blade.php`، `public/js/login.js`) و صفحهٔ عمومی محصول (`LandingController`، `landing.blade.php`، چهار تصویر WebP، استایل‌ها). فاز B و لندینگ با هم رفتند چون `routes/web.php` هر دو را دارد و آپلود آن بدون `LandingController` روت `/` را به ۵۰۰ می‌برد. `SMS_OTP_ENABLED` روی سرور خاموش ماند.
- **فایل‌های تغییرکرده:** `06_DEPLOY/DEPLOY.md` (بخش استقرار فاز B و مسیر تازهٔ اجرای migration)، `07_TASKS/{CURRENT_TASK,STATE}`، همین فایل. روی سرور: ۲۶ فایل بالا + جدول `otp_codes`.
- **آزمون یا شواهد:** `migrate --force` روی سرور → `EXIT=0`، `create_otp_codes_table ... DONE`؛ بررسی مستقیم روی سرور: `has_table=yes`، ۹ ستون درست، `rows=0`، `enabled=false`، `migrate:status` همه `Ran`. `GET /` → ۲۰۰ با عنوان لندینگ (قبلاً ۳۰۲)، تصویر `dashboard.webp` → ۲۰۰/۴۵٬۶۰۴ بایت. `GET /login` → ۲۰۰؛ `POST /login/otp` با CSRF و کلید خاموش → ۳۰۲ با «ورود با کد پیامکی فعلاً فعال نیست» و صفر پیامک. مرورگر واقعی (Chrome 159 headless، CDP) در ۱۴۴۰ و ۳۹۰: بدون سرریز افقی، فونت ایران یکان، پنل OTP در ۳۹۰ باز می‌شود. تست لوکال: ۴۴۳ تست / ۱۶۲۹ assert، EXIT=0. تصاویر در `/tmp/opencode/shots-deploy/`.
- **یافتهٔ تازه:** ماژول UAPI Cron **و** API قدیمی `json-api` هر دو در افزودن خط cron شکست می‌خورند (`"-":6: bad minute`). migration با یک فایل PHP موقت توکن‌دار در `public` اجرا شد که خودش را پاک کرد (درخواست دوم → ۴۰۴). مسیر در `DEPLOY.md` ثبت شد.
- **وضعیت:** انجام‌شده — PASS. فاز C (بازیابی رمز) باز است.

### 2026-12-17 - صفحهٔ عمومی محصول در `/` (لندینگ فایلیار)
- **شناسه وظیفه یا خطا:** تصمیم ۵۲ (بدون TASK — پیشنهاد و اجرای مستقیم به درخواست محمد)
- **نوع تغییر:** قابلیت / رابط کاربری / آزمون / مستندات
- **خلاصه:** `/` دیگر به `/dashboard` ریدایرکت نمی‌کند. `LandingController` مهمان را به صفحهٔ معرفی می‌برد و کاربر واردشده را به داشبورد. صفحه هشت بخش دارد: سرصفحه با قاب مرورگر و تصویر واقعی داشبورد، سه تصویر دیگر پنل (فایل‌ها، تطبیق، مشتریان)، «یک روز کاری» در چهار گام، جدول مقایسه با دفترچه/اکسل و نرم‌افزار نصبی، تعرفهٔ شفاف (رایگان + ۳۰۰ هزار تومان ماهانه برای کل آژانس)، مالکیت داده، شش پرسش متداول و فراخوان پایانی. تصاویر WebP از پنل واقعی با دادهٔ نمونه گرفته شدند، نه ماکاپ. فراخوان به `mailto:hello@failyar.ir` و `/login` می‌رود چون مسیر ثبت‌نام عمومی وجود ندارد. در پرسش‌های متداول صریح نوشته شد که قرارداد و مبایعه‌نامه، گزارش مالی و گزارش عملکرد **هنوز ساخته نشده‌اند**.
- **فایل‌های تغییرکرده:** `laravel/app/Http/Controllers/LandingController.php` (جدید)، `laravel/resources/views/landing.blade.php` (جدید)، `laravel/public/css/app.css` (بخش `.lp-*`، ۱۱۲۳ خط)، `laravel/public/images/landing/{dashboard,properties,matching,customers}.webp` (جدید)، `laravel/routes/web.php`، `laravel/tests/Feature/LandingPageTest.php` (جدید)، `laravel/tests/Feature/{ExampleTest,Auth/AccessControlTest}.php`، `02_ARCHITECTURE/DECISIONS.md`، `08_LOGS/{CHANGELOG,DECISIONS_LOG}.md`
- **آزمون یا شواهد:** `php artisan test` → **۴۴۳ تست / ۱۶۲۹ assert، EXIT=0** (۸ آزمون تازه در `LandingPageTest`؛ دو آزمون قدیمی که ریدایرکت `/` را قفل می‌کردند به رفتار تازه به‌روز شدند). در مرورگر واقعی (Chrome 159 headless از طریق CDP) در چهار عرض ۱۴۴۰، ۱۰۲۴، ۷۶۸ و ۳۹۰: `scrollWidth == clientWidth` و `scrollX == 0` در همه، هیچ عنصری از کادر بیرون نزده، هر چهار تصویر با ابعاد طبیعی بارگذاری شدند، فونت ایران یکان اعمال شد، جدول در ۳۹۰ به کارت‌های عمودی تبدیل می‌شود. تصاویر در `/tmp/opencode/landing/`.
> تاریخ استقرار لندینگ (۲۰۲۶-۱۲-۱۷) و تأیید زندهٔ آن (۲۰۲۶-۱۲-۳۰) در بخش «تأیید زندهٔ صفحهٔ عمومی» در `06_DEPLOY/DEPLOY.md` ثبت شده است.

### 2026-12-16 - TASK-016 فاز B: ورود با کد پیامکی
- **شناسه وظیفه یا خطا:** TASK-016 (تصمیم ۵۱)
- **نوع تغییر:** قابلیت / رابط کاربری / migration / آزمون / مستندات
- **خلاصه:** جدول `otp_codes` با ستون `purpose` ساخته شد تا کد ورود و کد بازیابی رمز دو جریان جدا بمانند. `OtpService` کد ۶ رقمی می‌سازد، فقط هش را ذخیره می‌کند، کد قبلی همان شماره را باطل می‌کند و سقف‌ها را روی ردیف‌های دیتابیس می‌شمارد (۳ کد در ۱۵ دقیقه برای هر شماره، ۱۰ برای هر IP، ۲۰۰ در روز، ۵ تلاش تأیید، عمر ۲ دقیقه). دو روت `POST /login/otp` و `POST /login/otp/verify` اضافه شد. تب «ورود با رمز یکبار مصرف» در صفحهٔ ورود از حالت `disabled` در آمد و به یک پنل واقعی با دو مرحله تبدیل شد: شماره → کد → ورود. پاسخ ارسال برای شمارهٔ موجود و ناموجود یکسان است و پیامک فقط برای کاربر فعال آژانس فعال می‌رود.
- **فایل‌های تغییرکرده:** `laravel/database/migrations/2026_12_16_000009_create_otp_codes_table.php`، `laravel/app/Models/OtpCode.php`، `laravel/app/Sms/{OtpService,OtpException}.php`، `laravel/app/Http/Controllers/Auth/OtpLoginController.php`، `laravel/app/Http/Requests/Auth/{OtpSendRequest,OtpVerifyRequest}.php`، `laravel/routes/web.php`، `laravel/resources/views/auth/login.blade.php`، `laravel/public/js/login.js`، `laravel/public/css/app.css`، `laravel/tests/Feature/Auth/OtpLoginTest.php`، `02_ARCHITECTURE/DECISIONS.md`، `08_LOGS/DECISIONS_LOG.md`
- **آزمون یا شواهد:** `php artisan test` → **۴۳۳ تست / ۱۵۹۸ assert، EXIT=0** (۲۰ آزمون تازه در `OtpLoginTest`). جریان زنده روی `php artisan serve` با `SMS_OTP_ENABLED=true SMS_DRIVER=log`: `POST /login/otp` → ۳۰۲ و پیام «اگر این شماره در سامانه باشد، کد ورود پیامک شد.»؛ کد در `storage/logs/laravel.log` با شمارهٔ ماسک‌شده (`0912***0001`)؛ `POST /login/otp/verify` با همان کد → ۳۰۲ به `/dashboard` و `GET /dashboard` → **۲۰۰**. با کلید خاموش: پیام «ورود با کد پیامکی فعلاً فعال نیست» و هیچ پیامکی نرفت. در مرورگر واقعی (Chrome headless از طریق CDP) در ۱۴۴۰px و ۳۹۰px: پنل باز می‌شود، سرریز افقی ندارد (`scrollWidth == innerWidth`)، بعد از ارسال کد پنل خودش باز می‌ماند و فوکوس روی فیلد کد می‌رود. تصاویر در `/tmp/opencode/shots/`.
- **وضعیت:** فاز B انجام‌شده — PASS (فاز C باز). استقرار روی سرور هنوز انجام نشده و منتظر تأیید محمد است.

### 2026-12-16 - TASK-016 فاز A: زیرساخت پیامک (sms.ir)
- **شناسه وظیفه یا خطا:** TASK-016 (تصمیم ۵۰)
- **نوع تغییر:** قابلیت / آزمون / مستندات (بدون migration، بدون تغییر در ورود یا UI)
- **خلاصه:** اینترفیس `SmsSender` با سه درایور ساخته شد: `log` (کد در لاگ با شمارهٔ ماسک‌شده؛ در محیط production با خطا رد می‌شود)، `smsir` (درخواست واقعی به `/v1/send/verify` با هدر `x-api-key`؛ کلید هرگز در پیام خطا یا خروجی چاپ نمی‌شود)، و `fake` (حافظه، برای آزمون). انتخاب با `SMS_DRIVER`. سقف‌ها (عمر کد ۱۲۰ ثانیه، ۵ تلاش، ۳ کد/۱۵ دقیقه برای هر شماره، ۱۰ برای هر IP، ۲۰۰ پیامک روزانه) در `config/sms.php` نشستند و آزمون‌پذیرند. دستور `php artisan sms:test <mobile>` برای اثبات کلید و قالب بدون عبور از جریان ورود. کلید `SMS_OTP_ENABLED` پیش‌فرض خاموش است تا ورود با کد تا تأیید قالب اختصاصی sms.ir روشن نشود.
- **فایل‌های تغییرکرده:** `laravel/config/sms.php`، `laravel/app/Sms/{SmsSender,SmsException,LogSender,SmsIrSender,FakeSender,SmsManager}.php`، `laravel/app/Console/Commands/SmsTest.php`، `laravel/app/Providers/AppServiceProvider.php`، `laravel/tests/Feature/Sms/SmsDriverTest.php`، `06_DEPLOY/env.production.example`، `02_ARCHITECTURE/DECISIONS.md`، `08_LOGS/DECISIONS_LOG.md`، `07_TASKS/{STATE.yaml,CURRENT_TASK}.md`
- **آزمون یا شواهد:** `php artisan test` → **۴۱۳ تست / ۱۴۱۷ assert، EXIT=0** (۲۰ آزمون تازه در `SmsDriverTest`). لوکال: درایور `log` کد را با شمارهٔ `0912***4567` در `storage/logs/laravel.log` نوشت و هیچ درخواست شبکه‌ای نرفت. **روی سرور واقعی (server60):** `php artisan sms:test 09928384029 --driver=smsir` → «پیامک به smsir تحویل داده شد» (پاسخ HTTP 200 از `api.sms.ir`، بدون خطا)؛ همان دستور با `--driver=log` → «درایور پیامک «log» در محیط «production» مجاز نیست» — گارد تولید زنده اثبات شد. سایت پس از استقرار سالم: `/login` ۲۰۰، `/up` ۲۰۰، HSTS سرجایش، `http` → `301`.
- **وضعیت:** فاز A انجام‌شده و مستقر — PASS (فازهای B و C باز)

### 2026-12-16 - تکمیل TASK-015: نشست ۲۴ ساعته و «خروج از همهٔ دستگاه‌ها»
- **شناسه وظیفه یا خطا:** TASK-015 (تصمیم ۴۹)
- **نوع تغییر:** قابلیت / رابط کاربری / آزمون / مستندات (بدون migration)
- **خلاصه:** مدت نشست و عمر کوکی «مرا به خاطر بسپار» روی ۱۴۴۰ دقیقه (۲۴ ساعت) تنظیم شد (`SESSION_LIFETIME` و کلید تازهٔ `AUTH_REMEMBER` در `config/auth.php`). چک‌باکس «مرا به خاطر بسپار» پیش‌فرض تیک‌خورده است و با یک input مخفی، برداشتن تیک بعد از خطای اعتبارسنجی حفظ می‌شود. دکمهٔ «خروج از همهٔ دستگاه‌ها» به `/account/password` اضافه شد: با تأیید رمز فعلی و دیالوگ تأیید، هم توکن remember را می‌چرخاند و هم ردیف‌های جدول `sessions` همان کاربر را حذف می‌کند (کاربران دیگر دست‌نخورده). پیام موفقیت روی صفحهٔ ورود رندر می‌شود.
- **فایل‌های تغییرکرده:** `laravel/config/{session,auth}.php`، `laravel/.env`، `06_DEPLOY/env.production.example`، `laravel/resources/views/auth/login.blade.php`، `laravel/resources/views/account/password/edit.blade.php`، `laravel/app/Http/Controllers/Account/LogoutOtherDevicesController.php`، `laravel/app/Http/Requests/Account/LogoutOtherDevicesRequest.php`، `laravel/public/js/account.js`، `laravel/public/css/app.css`، `laravel/routes/web.php`، `laravel/tests/Feature/{Auth/SessionLifetimeTest,Account/LogoutOtherDevicesTest,Auth/AccessControlTest}.php`، `02_ARCHITECTURE/DECISIONS.md`، `08_LOGS/DECISIONS_LOG.md`، `07_TASKS/{PLAN-TASK-015,NEXT-ACTIONS,STATE,CURRENT_TASK}.md`
- **آزمون یا شواهد:** `php artisan test` → **۳۹۳ تست / ۱۳۷۸ assert، EXIT=0**. در مرورگر واقعی (Chrome headless از طریق CDP): کوکی‌های `remember_web_…`، `failyar-session` و `XSRF-TOKEN` هر سه دقیقاً ۲۴ ساعت عمر دارند؛ کلیک واقعی روی دکمه → دیالوگ تأیید باز شد → پذیرفتن → `/login` با پیام موفقیت؛ در ۳۹۰×۸۴۴ دکمه در دسترس است، دیالوگ باز می‌شود و سرریز افقی نیست. تصاویر در `/tmp/opencode/shots/`.
- **وضعیت:** انجام‌شده و مستقر — PASS

### 2026-12-13 - تکمیل TASK-013: آزمون جداسازی دادهٔ آژانس‌ها
- **شناسه وظیفه یا خطا:** TASK-013 (تصمیم‌های ۱، ۲، ۱۲، ۱۵)
- **نوع تغییر:** آزمون / مستندات (بدون تغییر رفتار تولیدی)
- **خلاصه:** مجموعهٔ `AgencyIsolationTest` با ۲۷ آزمون چندآژانسی برای Property، Customer، Demand، DemandPropertyMatch، FollowUp، Tag، Amenity، User، PropertyImage و نشت شمارش داشبورد/تطبیق/تقویم؛ کمکی ساخت آژانس دوم در `CreatesAccounts`؛ ماتریس پوشش در `TEST_PLAN.md`. در بازبینی: اثبات تغییرنکردن داده برای سه آزمون نوشتنی، بازنویسی آزمون توکن تصویر موقت (آپلود واقعی + نشست جدا + show/destroy) و پانویس دلیل خانه‌های ماتریس افزوده شد.
- **فایل‌های تغییرکرده:** `laravel/tests/Feature/Tenancy/AgencyIsolationTest.php`، `laravel/tests/Concerns/CreatesAccounts.php`، `laravel/app/Models/DemandPropertyMatch.php` (`$fillable`؛ کنترلر همچنان `agency_id` را از نشست می‌گذارد)، `06_QUALITY/TEST_PLAN.md`، `07_TASKS/{PLAN-TASK-013,REVIEW-TASK-013,STATE.yaml,CURRENT_TASK,BACKLOG}.md`
- **آزمون یا شواهد:** `php artisan test` → ۳۴۰ تست، ۱۲۴۲ assert، EXIT=0. هیچ آزمونی حذف، skip یا تضعیف نشده است (بررسی diff کامیت `f53193b`).
- **وضعیت:** انجام‌شده — PASS (`07_TASKS/REVIEW-TASK-013.md`)

### 2026-12-12 - تکمیل TASK-011 در بک‌لاگ و فعال‌سازی آزمون‌های تقویم
- **شناسه وظیفه یا خطا:** TASK-011 (پیگیری‌ها و تقویم)
- **نوع تغییر:** آزمون / رفع باگ / مستندات
- **خلاصه:** ردیف گم‌شدهٔ TASK-011 در جدول بک‌لاگ ثبت شد. ۱۹ آزمون `FollowUpTest` و `CalendarTest` که با `/** @test */` نوشته شده بودند در PHPUnit 12 اجرا نمی‌شدند؛ با `#[Test]` فعال شدند. دو ایراد واقعی آشکار شد: نگاشت رویدادها به روز تقویم و هایلایت «امروز» از روز میلادی (`format('j')`) به‌جای روز شمسی استفاده می‌کردند، که با `Jalali::fromGregorian` اصلاح شد. آزمون دامنهٔ فهرست عقب‌افتاده هم دقیق شد (به‌جای کل صفحه، فقط همان فهرست را می‌سنجد).
- **فایل‌های تغییرکرده:** `laravel/app/Http/Controllers/CalendarController.php`، `laravel/tests/Feature/FollowUps/{CalendarTest,FollowUpTest}.php`، `07_TASKS/BACKLOG.md`
- **آزمون یا شواهد:** `PAO_DISABLE=1 vendor/bin/phpunit` → ۳۱۳ تست، ۱۱۸۹ assert، EXIT=0 (پیش از اصلاح: ۲۹۴ تست پاس با EXIT=1 و دو هشدار «No tests found in class»).
- **وضعیت:** انجام‌شده

### 2026-12-12 - تکمیل TASK-012: تنظیمات آژانس و مدیریت اعضا
- **شناسه وظیفه یا خطا:** TASK-012 (تصمیم ۴۴)
- **نوع تغییر:** قابلیت / رابط کاربری / آزمون / مستندات (بدون تغییر پایگاه داده)
- **خلاصه:** صفحهٔ تنظیمات سه‌تبی شد: «آژانس / فهرست‌ها / کاربران و نقش‌ها». فرم ویرایش اطلاعات آژانس (نام/تماس/نشانی)؛ فهرست اعضای آژانس با نشان نقش/دامنه/وضعیت؛ دعوت کاربر با رمز تعیین‌شده توسط مدیر؛ ویرایش نام/شماره/نقش/دامنه/وضعیت و فعال/غیرفعال‌سازی. قفل‌های ایمنی: نقش و وضعیت خود، آخرین مدیر فعال، ۴۰۴ برای کاربر آژانس دیگر و ۴۰۳ برای مشاور. فیلد «کد ملی/شناسه» آژانس که در تصویر مرجع بود، به درخواست کاربر پیاده نشد.
- **فایل‌های تغییرکرده:** `app/Policies/{AgencyPolicy,UserPolicy}.php`، `app/Http/Requests/Settings/{UpdateAgencyRequest,StoreUserRequest,UpdateUserRequest}.php`، `app/Http/Controllers/Settings/{AgencyController,UserController}.php`، `resources/views/settings/{_tabs,_list-tabs,agency/edit,users/*}`، `app/Support/Navigation.php`، `routes/web.php`، `public/css/app.css`، `tests/Feature/Settings/{AgencySettingsTest,UserSettingsTest}.php`، `02_ARCHITECTURE/{DECISIONS,DATABASE_SCHEMA}.md`، `03_DESIGN/SCREENS.md`، `07_TASKS/{PLAN-TASK-012,REVIEW-TASK-012,STATE.yaml,CURRENT_TASK,BACKLOG}.md`
- **آزمون یا شواهد:** `php artisan test` → ۲۹۴ تست، ۱۱۳۲ assert، EXIT=0 (۲۲ تست جدید). بررسی Chrome headless (CDP) روی ۸ صفحه‌حالت (تنظیمات آژانس، کاربران، دعوت، امکانات) در ۱۴۴۰ و ۳۹۰: `overflowX=false` و `consoleErrors=[]`؛ تصاویر در `/tmp/opencode/*.png`.
- **وضعیت:** انجام‌شده — PASS (`07_TASKS/REVIEW-TASK-012.md`)

### 2026-12-12 - فعال‌شدن گیت و مخزن خصوصی پشتیبان
- **شناسه وظیفه یا خطا:** زیرساخت (خارج از شماره وظیفه‌ها)
- **نوع تغییر:** زیرساخت / پشتیبان‌گیری
- **خلاصه:** پروژه زیر کنترل گیت رفت (شاخهٔ `main`) و در مخزن خصوصی `amlakejamshidi1-code/failyar` روی گیت‌هاب قرار گرفت. `.gitignore` ریشه بازنویسی شد تا `.env`، `database.sqlite`، `vendor/`، `vendor.incomplete-*`، لاگ‌ها، بسته‌های `06_DEPLOY/out/`، `_backup_*` و فایل‌های تکراری `(1)` هرگز وارد مخزن نشوند.
- **فایل‌های تغییرکرده:** `.gitignore`، `08_LOGS/CHANGELOG.md`
- **آزمون یا شواهد:** کامیت اول `aba74b0` با ۳۰۶ فایل و ۱۷ مگابایت؛ `gh repo view` → `PRIVATE`؛ درخواست `.env` و `laravel/database/database.sqlite` از API گیت‌هاب → ۴۰۴؛ `git ls-tree -r origin/main` → ۳۰۶ فایل.
- **وضعیت:** انجام‌شده

### 2026-12-12 - تکمیل TASK-011: پیگیری‌ها و تقویم
- **شناسه وظیفه:** TASK-011
- **نوع تغییر:** قابلیت / پایگاه داده / رابط کاربری / آزمون / مستندات
- **خلاصه:** ماژول پیگیری و تقویم شمسی کامل شد. شامل: مایگریشن `follow_ups`، مدل و Policy مربوطه، تقویم ماهانه با هفتهٔ شنبه‌آغاز، فهرست‌های کناری عقب‌افتاده/امروز، CRUD کامل پیگیری، فعال‌سازی تب پیگیری در مشتری، ویجت داشبورد و دکمهٔ ثبت در تطبیق. سیستم تبدیل تاریخ شمسی به میلادی/UTC در لایهٔ Support تقویت شد.
- **فایل‌های تغییرکرده:** `database/migrations/..._create_follow_ups_table.php`, `app/Models/FollowUp.php`, `app/Support/{Jalali,FollowUpOptions}.php`, `app/Http/Controllers/{CalendarController,FollowUpController}.php`, `app/Http/Requests/{StoreFollowUpRequest,UpdateFollowUpRequest,CompleteFollowUpRequest}.php`, `app/Policies/FollowUpPolicy.php`, `resources/views/calendar/*`, `resources/views/follow-ups/*`, `routes/web.php`, `public/js/follow-ups.js`, `public/css/app.css`, `tests/Feature/FollowUps/*`, `tests/Unit/JalaliTest.php`.
- **آزمون یا شواهد:** `php artisan test` -> ۳۰۶ تست، ۱۱۴۵ assert، EXIT=0. بررسی مرورگر ۱۴۴۰ و ۳۹۰ در صفحات تقویم، فرم و داشبورد بدون خطا.
- **وضعیت:** انجام‌شده

### 2026-12-12 - تکمیل TASK-010: ثبت و مدیریت تقاضاها + تطبیق ساده
- **شناسه وظیفه یا خطا:** TASK-010 (تصمیم‌های ۳۷ تا ۴۰)
- **نوع تغییر:** قابلیت / پایگاه داده / رابط کاربری / آزمون / مستندات
- **خلاصه:** ماژول تقاضاها کامل شد: فهرست کارتی با جست‌وجو/فیلتر/صفحه‌بندی، فرم ثبت و ویرایش با بازهٔ بودجه یا ودیعه و اجارهٔ ماهانه، بستن/باز کردن، حذف نرم، صفحهٔ تطبیق با سه وضعیت مطابق/نامشخص/ناسازگار و اتصال دستی ملک، نمای کلی `/matching`، تب تقاضاهای مشتری و شمارندهٔ داشبورد. در بازبینی همین دور: قاعدهٔ سراسری `[hidden]`، کلاس `form-input` برای textarea یادداشت، فعال‌شدن آیتم «مشتریان»، اصلاح قالب خلاصهٔ قیمت/متراژ، بازطراحی کارت تطبیق مطابق مرجع و دو آزمون منفی Policy.
- **فایل‌های تغییرکرده:** `laravel/database/migrations/2026_12_12_000006_create_demands_table.php`، `..._000007_create_demand_property_match_table.php`، `app/Models/{Demand,DemandPropertyMatch}.php`، `database/factories/DemandFactory.php`، `app/Policies/DemandPolicy.php`، `app/Http/Controllers/{DemandController,DemandMatchingController,MatchingOverviewController,CustomerController,DashboardController}.php`، `app/Http/Requests/{StoreDemandRequest,UpdateDemandRequest}.php`، `app/Support/{DemandOptions,DemandMatching,DemandFilters,Navigation}.php`، `routes/web.php`، `resources/views/{demands/*,matching/index.blade.php,customers/show.blade.php,partials/app-sidebar.blade.php}`، `public/css/app.css`، `public/js/demands.js` (جدید)، `tests/Unit/{DemandOptionsTest,DemandFiltersTest,DemandMatchingTest,NavigationTest}.php`، `tests/Feature/Demands/{DemandTest,DemandMatchingTest}.php`، `02_ARCHITECTURE/{DATABASE_SCHEMA,DECISIONS}.md`، `03_DESIGN/SCREENS.md`، `07_TASKS/{REVIEW-TASK-010,STATE.yaml,CURRENT_TASK,BACKLOG}.md`
- **آزمون یا شواهد:** `php artisan test` → ۲۶۳ تست، ۹۸۶ assert، EXIT=0 (۴۷ تست جدید). بررسی Chrome headless (CDP) روی ۹ صفحه‌حالت در ۱۴۴۰ و ۳۹۰: سرریز افقی صفر، `consoleErrors=[]`، اتصال/قطع اتصال با فلش واقعی.
- **وضعیت:** انجام‌شده — PASS (`07_TASKS/REVIEW-TASK-010.md`)

### 2026-12-12 - نشاندن نام محصول «فایلیار» در رابط کاربری
- **شناسه وظیفه یا خطا:** TASK-010 (تصمیم ۳۶)
- **نوع تغییر:** رابط کاربری / برند
- **خلاصه:** «سامانه مدیریت املاک» با «فایلیار» جایگزین شد و نوشتار لاتین `Failyar` کنار آن نشست. حرف نشان برند از «م» به «ف» تغییر کرد.
- **فایل‌های تغییرکرده:** `laravel/resources/views/auth/login.blade.php`، `laravel/resources/views/layouts/app.blade.php`، `laravel/resources/views/partials/app-sidebar.blade.php`، `laravel/public/css/app.css`، `02_ARCHITECTURE/DECISIONS.md` (تصمیم ۳۶)
- **آزمون یا شواهد:** `php artisan test` → ۲۱۶ تست / ۸۵۶ assert PASS؛ رندر `/login` در ۱۴۴۰ بدون سرریز افقی، پنل برند با «فایلیار Failyar» و بدون متن قدیمی
- **وضعیت:** انجام شد — `APP_NAME=Failyar` هم با تأیید کاربر تنظیم شد

### 2026-12-12 - اصلاح امنیتی TASK-009 در بازبینی دور ۲
- **شناسه وظیفه یا خطا:** TASK-009
- **نوع تغییر:** امنیت / اصلاح خطا / آزمون / رابط کاربری
- **خلاصه:** مشاهده از ویرایش در Policy جدا شد؛ مشاور `access_scope=agency` دیگر نمی‌تواند مشتری یا ملک سایر مشاوران را ویرایش/حذف/آرشیو کند (تصمیم ۱۵). هشدار شمارهٔ تکراری هویت مشتری همکار را برای مشاور `own` افشا نمی‌کند و فقط پیام راهنما می‌دهد؛ شمارهٔ مشتری آرشیوشده با پیام صادقانه گزارش می‌شود و ادغام با آن رد می‌شود؛ ادغام با شمارهٔ ناهم‌خوان نیز رد می‌شود. قاعدهٔ CSS برای غلبهٔ `hidden` بر `display:flex` اضافه شد.
- **فایل‌های تغییرکرده:** `laravel/app/Policies/{CustomerPolicy,PropertyPolicy}.php`، `laravel/app/Http/Controllers/CustomerController.php`، `laravel/resources/views/customers/partials/_form.blade.php`، `laravel/public/js/customers.js`، `laravel/public/css/app.css`، `laravel/tests/Feature/Customers/CustomerTest.php`، `laravel/tests/Feature/Properties/PropertyCrudTest.php`، `02_ARCHITECTURE/DECISIONS.md` (تبصرهٔ تصمیم ۱۵)، `07_TASKS/REVIEW-TASK-009.md` (جدید)، `07_TASKS/STATE.yaml`، `07_TASKS/CURRENT_TASK.md`، `07_TASKS/BACKLOG.md`
- **آزمون یا شواهد:** `php artisan test` → ۲۱۶ تست، ۸۵۶ assert، EXIT=0 (پنج تست جدید). بررسی Chrome headless (CDP) روی کپی دیتابیس در ۱۴۴۰ و ۳۹۰: سه حالت پنجرهٔ تکرار (مشتری همکار، آرشیوشده، مدیر) و نبود پنجره برای شمارهٔ آزاد؛ بدون سرریز افقی.
- **وضعیت:** انجام‌شده — PASS

### 2026-12-12 - تکمیل TASK-009: ماژول مشتریان
- **شناسه وظیفه یا خطا:** TASK-009
- **نوع تغییر:** قابلیت / رابط کاربری / آزمون / مستندات
- **خلاصه:** جدول `customers` و مدل/Policy/فرم‌های درخواست/کنترلر/فیلتر ساخته شد. فهرست با جست‌وجوی نام و شماره، فیلتر نوع و مشاور، چیپ فیلتر فعال، جدول دسکتاپ و کارت موبایل (تغییر چیدمان با CSS، نه تشخیص User-Agent)، صفحه‌بندی ۲۰ و حالت خالی. فرم ثبت/ویرایش با radio نوع، مشاور مسئول فقط برای مدیر، نرمال‌سازی و ماسک شماره. جزئیات با پنج تب (اطلاعات، ملک‌ها، تقاضاها، پیگیری‌ها، یادداشت) و جای‌گیرندهٔ «به‌زودی». هشدار شمارهٔ تکراری به‌صورت پنجرهٔ محاوره‌ای با نام مشتری موجود و دکمهٔ «ادغام با مشتری موجود» (تصمیم ۳۵). حذف نرم با مجوز نقش/مالکیت.
- **فایل‌های تغییرکرده:** `laravel/database/migrations/2026_12_11_000005_create_customers_table.php` (جدید)، `app/Models/Customer.php`، `app/Policies/CustomerPolicy.php`، `app/Http/Controllers/CustomerController.php`، `app/Http/Requests/{StoreCustomerRequest,UpdateCustomerRequest}.php`، `app/Support/CustomerFilters.php`، `database/factories/CustomerFactory.php`، `resources/views/customers/{index,create,edit,show}.blade.php`، `resources/views/customers/partials/_form.blade.php`، `public/js/customers.js` (جدید)، `public/css/app.css`، `routes/web.php`، `tests/Feature/Customers/CustomerTest.php` (جدید)، `02_ARCHITECTURE/DECISIONS.md` (تصمیم ۳۵)، `02_ARCHITECTURE/DATABASE_SCHEMA.md`، `03_DESIGN/COMPONENTS.md`، `03_DESIGN/SCREENS.md`، `07_TASKS/PLAN-TASK-009.md`، `08_LOGS/DECISIONS_LOG.md`
- **آزمون یا شواهد:** `php artisan test` → ۲۱۱ تست، ۸۲۹ assert، EXIT=0؛ `CustomerTest` → ۴۰ تست، ۱۳۱ assert. بررسی مرورگر با Chrome بی‌سر در ۱۴۴۰ و ۳۹۰: فهرست، فرم، جزئیات و پنجرهٔ تکرار؛ ادغام واقعی اجرا شد و نوع «هر دو» و پیوند یادداشت در جزئیات تأیید شد.
- **وضعیت:** انجام‌شده — آمادهٔ بازبینی
### YYYY-MM-DD - عنوان کوتاه تغییر
- **شناسه وظیفه یا خطا:**
- **نوع تغییر:** مستندات / قابلیت / اصلاح خطا / امنیت / آزمون / پیکربندی
- **خلاصه:**
- **فایل‌های تغییرکرده:**
- **آزمون یا شواهد:**
- **وضعیت:** انجام‌شده / نیازمند بررسی / برگشت‌داده‌شده

## تغییرات

### 2026-12-11 - تکمیل TASK-008: امکانات و برچسب‌های ملک

- **شناسه وظیفه یا خطا:** TASK-008
- **نوع تغییر:** قابلیت / آزمون / مستندات
- **خلاصه:** چهار مایگریشن و مدل‌های Amenity/Tag با اسکوپ آژانس و جداول میانی اضافه شد؛ صفحه‌های تنظیمات امکانات و برچسب‌ها (فقط مدیر) با افزودن، ویرایش، فعال/غیرفعال، جابه‌جایی بالا/پایین و حذف سخت با تأیید و شمارش ملک‌های متصل ساخته شد؛ فرم ملک چک‌باکس گروهی امکانات و ورودی برچسب با پیشنهاد گرفت؛ فیلتر «فیلتر بیشتر» امکانات را با AND و برچسب‌ها را با OR اعمال می‌کند و چیپ حذف هر فیلتر دارد؛ زبانهٔ امکانات در جزئیات، امکانات را گروه‌بندی‌شده و برچسب‌ها را در یک ردیف نشان می‌دهد؛ کارت فهرست حداکثر ۳ برچسب و نشان «+N» دارد.
- **فایل‌های تغییرکرده:** `laravel/app/Models/{Amenity,Tag,Property}.php`، `laravel/app/Policies/{AmenityPolicy,TagPolicy}.php`، `laravel/app/Http/Controllers/{PropertyController.php,Settings/AmenityController.php,Settings/TagController.php}`، `laravel/app/Http/Requests/{AmenityRequest,TagRequest,StorePropertyRequest}.php`، `laravel/app/Support/{AmenityGroups.php,PropertyFilters.php,Navigation.php}`، `laravel/routes/web.php`، `laravel/resources/views/settings/**`، `laravel/resources/views/partials/confirm-dialog.blade.php`، `laravel/resources/views/properties/{_form,_card,index,show,create,edit}.blade.php`، `laravel/resources/views/properties/partials/{_amenities-form,_tags-form}.blade.php`، `laravel/resources/views/components/icon.blade.php`، `laravel/public/js/amenities-tags.js` (جدید)، `laravel/public/css/app.css`، مایگریشن‌های `2026_12_11_*`، `laravel/database/factories/{AmenityFactory,TagFactory}.php`، `laravel/tests/Feature/{Settings/AmenitySettingsTest.php,Settings/TagSettingsTest.php,Properties/PropertyAmenitiesTagsTest.php}`، `laravel/tests/Unit/AmenityGroupsTest.php`، `02_ARCHITECTURE/DATABASE_SCHEMA.md`، `02_ARCHITECTURE/DECISIONS.md`، `03_DESIGN/SCREENS.md`، `07_TASKS/{BACKLOG.md,STATE.yaml,CURRENT_TASK.md,REVIEW-TASK-008.md}`
- **آزمون یا شواهد:** `php artisan test` → ۱۶۲ تست، ۶۷۹ assert، PASS؛ بررسی Chromium (CDP) در ۱۴۴۰ و ۳۹۰: تنظیمات امکانات/برچسب‌ها، فرم ملک با چیپ‌های برچسب پس از Enter، فیلتر باز با چیپ‌های فعال، زبانهٔ امکانات در جزئیات، و کارت‌های دارای برچسب؛ بدون خطای کنسول و بدون سرریز افقی.
- **وضعیت:** انجام‌شده — PASS

### 2026-12-10 - تکمیل TASK-007: تصاویر ملک (بارگذاری، پردازش و گالری)

- **شناسه وظیفه یا خطا:** TASK-007
- **نوع تغییر:** قابلیت / آزمون / مستندات
- **خلاصه:** جدول `property_images` و مدل آن اضافه شد؛ پردازش GD با اعمال Orientation، تغییر اندازه به ۱۶۰۰px و ۴۰۰px و کدگذاری WebP بدون EXIF/GPS؛ آپلود موقت محدود به نشست با توکن، سقف ۱۰ تصویر و اعتبارسنجی ۳MB/نوع/ابعاد؛ الحاق، حذف و ترتیب تصاویر فقط هنگام ذخیرهٔ موفق فرم با حذف فایل پس از commit؛ گالری موزاییک جزئیات با کاشی «+N» و پنجرهٔ نمایش تصویر (Esc، کلیدهای جهت، بازگشت فوکوس)؛ کاور در کارت فهرست؛ سرو محافظت‌شده با ۴۰۴ برای آژانس دیگر و ۴۰۳ برای مشاور بی‌دسترسی؛ فرمان روزانهٔ هرس تصاویر موقت.
- **فایل‌های تغییرکرده:** `laravel/database/migrations/2026_12_10_000004_create_property_images_table.php`، `app/Models/PropertyImage.php`، `app/Models/Property.php`، `app/Support/PropertyImagePaths.php`، `app/Services/PropertyImageProcessor.php`، `app/Exceptions/InvalidPropertyImageException.php`، `app/Http/Requests/{UploadPropertyImageRequest,StorePropertyRequest}.php`، `app/Http/Controllers/{PropertyImagePendingController,PropertyImageController,PropertyController}.php`، `app/Console/Commands/PrunePendingPropertyImages.php`، `routes/{web,console}.php`، `resources/views/properties/{show,_card,_form,create,edit}.blade.php`، `resources/views/properties/partials/_images-form.blade.php`، `public/js/property-images.js`، `public/css/app.css`، `database/factories/PropertyImageFactory.php`، `tests/Unit/PropertyImageProcessorTest.php`، `tests/Feature/Properties/{PropertyImageUploadTest,PropertyImagePersistTest}.php`
- **آزمون یا شواهد:** `php artisan test` → ۱۲۹ تست / ۵۱۹ assert PASS؛ `php -l` روی همهٔ فایل‌های PHP تغییرکرده بدون خطا؛ بررسی مرورگر در ۱۴۴۰ و ۳۹۰: آپلود، پیش‌نمایش، ذخیره و گالری، افزودن تصویر دوم، جابه‌جایی ترتیب، حذف با تأیید، پنجرهٔ تصویر با Esc و کلید جهت، کاور در فهرست، بدون اسکرول افقی و بدون خطای کنسول/درخواست ناموفق.
- **وضعیت:** انجام‌شده — گزارش بازبینی: `07_TASKS/REVIEW-TASK-007.md`

### 2026-12-10 - آماده‌سازی پلن TASK-007: تصاویر ملک

- **شناسه وظیفه یا خطا:** TASK-007
- **نوع تغییر:** برنامه‌ریزی / مستندات
- **خلاصه:** پلن بارگذاری، پردازش و گالری تصاویر ملک نوشته شد: جدول `property_images`، پردازش WebP با GD بومی (بدون پکیج)، دو اندازه (۱۶۰۰px اصلی و ۴۰۰px بندانگشتی)، آپلود موقت در فرم با پیش‌نمایش و اعمال هنگام ذخیره، گالری موزاییک جزئیات مطابق تصویر ۴، پنجرهٔ نمایش تصویر (صفحه ۱۱) و ذخیره‌سازی خصوصی محدود به آژانس با سرو محافظت‌شده. هشت تصمیم نیازمند تأیید شناسایی شد: محل ذخیره، موتور پردازش، اندازه‌ها، زمان اعمال تغییر، کاور و ترتیب، حذف بدون حذف نرم، فرمت‌ها و روش سرو.
- **فایل‌های تغییرکرده:** `07_TASKS/PLAN-TASK-007.md` (جدید)، `07_TASKS/CURRENT_TASK.md`، `07_TASKS/STATE.yaml`، `07_TASKS/BACKLOG.md`
- **آزمون یا شواهد:** هنوز کدی نوشته نشده؛ `php -r` تأیید کرد GD با WebP فعال است و Imagick نیست. پایهٔ آزمون: ۱۰۵ تست / ۳۹۷ assert از TASK-006.
- **وضعیت:** Awaiting approval — مرحلهٔ approve

### 2026-12-10 - تکمیل TASK-006: ماژول فایل‌ها (فهرست، جزئیات، فرم)
- **شناسه وظیفه یا خطا:** TASK-006
- **نوع تغییر:** قابلیت / رابط کاربری / پایگاه داده / آزمون / مستندات
- **خلاصه:** سه صفحهٔ فایل‌ها ساخته شد: فهرست با جست‌وجو، فیلتر نوع معامله/نوع ملک/وضعیت/منطقه و فیلتر پیشرفته، چیپ‌های فیلتر فعال، شبکهٔ کارت و صفحه‌بندی؛ جزئیات با سرصفحه، قیمت، مشخصات و مالک، زبانه‌های اطلاعات/امکانات/توضیحات و کارت‌های کناری؛ و فرم ثبت/ویرایش با بخش‌های اطلاعات، مشخصات، مالک، قیمت و توضیحات. کد فایل خودکار `P-1001` به بعد با شمارندهٔ تراکنشی هر آژانس صادر می‌شود. مالک فعلاً به‌صورت متن نگه‌داری می‌شود و ستون اتصال به مشتری رزرو است. دامنهٔ دسترسی مشاور با `users.access_scope` (`own`/`agency`) اعمال می‌شود؛ مدیر همیشه آژانس‌گستر است و رکورد خارج از دسترس ۴۰۴ می‌گیرد. امکانات، برچسب‌ها، پیگیری‌ها و تصاویر با برچسب «به‌زودی» و حالت خالی/جای‌گیرنده نمایش داده می‌شوند و دادهٔ ساختگی ندارند. داشبورد به دادهٔ واقعی فایل‌ها متصل شد.
- **فایل‌های تغییرکرده:** migrations `2026_12_10_000001_add_access_scope_to_users_table`، `..._000002_add_property_code_seq_to_agencies_table`، `..._000003_create_properties_table`؛ `app/Models/{Property,User,Agency}.php`؛ `app/Policies/PropertyPolicy.php`؛ `app/Http/Requests/{StorePropertyRequest,UpdatePropertyRequest}.php`؛ `app/Http/Controllers/{PropertyController,PropertyArchiveController,DashboardController}.php`؛ `app/Support/{PropertyFilters,PropertyCode,PropertyOptions,Digits,Jalali}.php`؛ `app/Support/Navigation.php`؛ `routes/web.php`؛ ویوهای `properties/{index,_card,show,_form,create,edit}` و کامپوننت‌های `money`/`status-badge`/`jalali-date`/`icon`؛ `layouts/app.blade.php`؛ `dashboard.blade.php`؛ `public/css/app.css`؛ `public/js/properties.js`؛ factory و آزمون‌های `tests/{Unit,Feature,Concerns}`؛ اسناد `DECISIONS.md`، `DATABASE_SCHEMA.md`، `SCREENS.md`، `BACKLOG.md`، `STATE.yaml`، `CURRENT_TASK.md`
- **آزمون یا شواهد:** `php artisan test` → ۱۰۵ تست / ۳۹۷ assert PASS. بررسی مرورگر (Chrome headless، پایگاه دادهٔ کپی در `/tmp/opencode/verify-006.sqlite`): فهرست خالی، ثبت فایل فروش (کد `P-1001`)، جزئیات با تاریخ شمسی، زبانه‌ها با کلیک و کلید جهت، ویرایش و ذخیره (مبلغ ۱۷٬۰۰۰٬۰۰۰٬۰۰۰ تومان با ماسک)، خطاهای اعتبارسنجی با ۶ پیام و `aria-invalid`، آرشیو و بازگردانی با پنجرهٔ تأیید، جست‌وجوی کد با ارقام فارسی، حالت جست‌وجوی بی‌نتیجه، ثبت فایل رهن و اجاره (ودیعه/اجارهٔ ماهانه)، فهرست دوکارتی، فهرست/فرم/جزئیات/داشبورد در ۱۴۴۰ و ۳۹۰ بدون اسکرول افقی.
- **انحراف‌های آگاهانه:** گالری تصاویر جای‌گیرنده دارد (TASK-007)؛ امکانات و برچسب‌ها غیرفعال‌اند؛ زبانهٔ پیگیری‌ها غیرفعال است؛ در صفحهٔ جزئیات، مشخصات و مالک در یک کارت سفید دوستونی چیده شدند تا با تصویر مرجع هماهنگ بمانند.
- **وضعیت:** انجام‌شده — گزارش: `07_TASKS/REVIEW-TASK-006.md`

### 2026-12-10 - آماده‌سازی پلن TASK-006: ماژول فایل‌ها (املاک)
- **شناسه وظیفه یا خطا:** TASK-006
- **نوع تغییر:** برنامه‌ریزی / مستندات
- **خلاصه:** پلن سه‌صفحه‌ای ماژول ملک (فهرست، جزئیات، فرم) با مدل داده، مسیرها، قواعد اعتبارسنجی، مجوز نقش، طرح آزمون و معیارهای پذیرش نوشته شد. شش تصمیم نیازمند تأیید شناسایی شد: مدل مالک، دامنهٔ دسترسی مشاور، قالب کد فایل، دامنهٔ تصاویر، ستون‌های تکمیلی و حالت‌های بدون ماژول.
- **فایل‌های تغییرکرده:** `07_TASKS/PLAN-TASK-006.md`، `07_TASKS/CURRENT_TASK.md`، `07_TASKS/STATE.yaml`، `07_TASKS/BACKLOG.md`
- **آزمون یا شواهد:** هنوز کدی نوشته نشده؛ `php artisan test` در پایان TASK-005 برابر ۴۸ تست / ۱۷۷ assert PASS بود.
- **وضعیت:** Awaiting approval — مرحلهٔ approve

### 2026-12-10 - تکمیل TASK-005: پوستهٔ برنامه و داشبورد
- **شناسه وظیفه یا خطا:** TASK-005 / ERR-2026-002
- **نوع تغییر:** قابلیت / رابط کاربری / آزمون / مستندات
- **خلاصه:** لایهٔ مشترک برنامه با نوار کناری راست، سرصفحه و ناحیهٔ محتوا ساخته شد و صفحهٔ داشبورد جایگزین نسخهٔ موقت شد. حالت جمع‌شدهٔ سایدبار با ماندگاری در `localStorage`، کشوی موبایل با پوشش/Esc/بازگشت فوکوس، ناوبری نقش‌محور، آیکون‌های SVG درون‌خطی و حالت‌های دادهٔ صادقانه (بدون دادهٔ ساختگی) اضافه شد. قاعدهٔ گزینه‌های مستند artisan در `AGENTS.md` ثبت و خطای باز بسته شد.
- **فایل‌های تغییرکرده:** `app/Support/Navigation.php`، `app/Http/Controllers/DashboardController.php`، `resources/views/layouts/app.blade.php`، `resources/views/partials/{app-sidebar,app-topbar}.blade.php`، `resources/views/components/icon.blade.php`، `resources/views/dashboard.blade.php`، `public/css/app.css`، `public/js/app-shell.js`، `tests/Feature/DashboardTest.php`، `tests/Unit/NavigationTest.php`، `03_DESIGN/SCREENS.md`، `AGENTS.md`، `08_LOGS/ERRORS.md`
- **آزمون یا شواهد:** `php artisan test` → ۴۸ تست / ۱۷۷ assert PASS؛ بررسی Chrome در ۱۴۴۰/۱۰۲۴/۷۶۸/۳۹۰ بدون اسکرول افقی، خطای کنسول و درخواست ناموفق؛ کنتراست متن‌های دیده‌شده ۴.۵۵ تا ۱۷.۸۵؛ جمع‌شدن ۲۶۴→۸۰ با ماندگاری؛ کشو با Esc و بازگشت فوکوس
- **اصلاح دسترس‌پذیری پس از بازآزمون:** کشوی بستهٔ موبایل با `inert` و `aria-hidden` از ترتیب Tab و درخت دسترس‌پذیری خارج شد؛ برچسب دیده‌شده و `aria-label` دکمهٔ جمع/باز/بستن یکسان شد؛ متن ناوبری در حالت جمع‌شده با `clip-path` پنهان می‌شود تا نام دسترس‌پذیر حفظ شود. شواهد: پیمایش Tab، `Accessibility.getFullAXTree` و اسکرین‌شات تازه (بخش ۴-۱ گزارش بازبینی).
- **وضعیت:** PASS — گزارش: `07_TASKS/REVIEW-TASK-005.md`

### 2026-12-10 - آماده‌سازی پلن TASK-005: پوستهٔ برنامه و داشبورد
- **شناسه وظیفه یا خطا:** TASK-005
- **نوع تغییر:** مستندات
- **خلاصه:** پلن پوستهٔ مشترک برنامه و داشبورد بر پایهٔ تصاویر مرجع ۲/۲ب/۲ج نوشته شد؛ وظیفه به «در انتظار تأیید» منتقل شد و معیارهای پذیرش آن ثبت شد. تصمیم‌های پیشنهادی: آیتم‌های ناوبری ساخته‌نشده غیرفعال، ویجت‌های بدون داده با «—» و حالت خالی صریح، و خارج‌بودن حالت شب/اعلان/جست‌وجو.
- **فایل‌های تغییرکرده:** `07_TASKS/PLAN-TASK-005.md` (جدید)، `07_TASKS/CURRENT_TASK.md`، `07_TASKS/STATE.yaml`، `07_TASKS/BACKLOG.md`
- **آزمون یا شواهد:** بازبینی چهار تصویر مرجع و اسناد طراحی؛ اجرای `php artisan test` برای تأیید پایه → ۳۶ تست / ۱۳۱ assert PASS
- **وضعیت:** انجام‌شده (اجرای کد در انتظار تأیید پلن)

### 2026-12-10 - تکمیل TASK-004: احراز هویت واقعی، آژانس و جداسازی پایه داده
- **شناسه وظیفه یا خطا:** TASK-004
- **نوع تغییر:** امنیت و پایگاه داده
- **خلاصه:** ورود واقعی با شماره موبایل و رمز عبور، جدول `agencies`، ستون‌های `agency_id`/`phone`/`role`/`status`، محدودسازی نرخ تلاش، بازتولید نشست، میدل‌ور فعال‌بودن حساب، تِرِیت جداسازی داده و فرمان ساخت آژانس پیاده شد. صفحهٔ موقت `/dashboard` مقصد پس از ورود است.
- **فایل‌های تغییرکرده:** migrations `agencies`/`users`، `app/Models/{Agency,User}.php`، `app/Concerns/BelongsToAgency.php`، `app/Support/PhoneNumber.php`، `app/Http/Requests/Auth/LoginRequest.php`، `app/Http/Controllers/{Auth/LoginController,DashboardController}.php`، `app/Http/Middleware/EnsureAccountIsActive.php`، `app/Console/Commands/CreateAgency.php`، `routes/web.php`، `bootstrap/app.php`، ویوهای `auth/login` و `dashboard`، `public/{css/app.css,js/login.js}`، factories و ۴ فایل آزمون جدید، `.env` (`SESSION_DRIVER=database`)
- **آزمون یا شواهد:** `php artisan test` → ۳۶ تست، ۱۳۱ assert، PASS؛ بررسی مرورگر: ورود با ارقام فارسی، پیام خطای فارسی، ورود موفق، خروج، ریدایرکت مهمان، عدم اسکرول افقی در ۱۴۴۰/۳۹۰، صفر خطای کنسول و صفر درخواست ناموفق
- **وضعیت:** PASS — گزارش: `07_TASKS/REVIEW-TASK-004.md`

### 2026-12-10 - تکمیل TASK-003: صفحه ورود با پالت Lime Frost
- **شناسه وظیفه یا خطا:** TASK-003
- **نوع تغییر:** رابط کاربری
- **خلاصه:** صفحه ورود با پالت Lime Frost، چیدمان دو ستونی تصویر مرجع و قواعد RTL بازسازی شد؛ پنل برند فقط در دسکتاپ، آیکون قفل و دکمهٔ نمایش رمز، حالت‌های focus/hover/disabled و متن‌های محصولی بدون داده نمونه اضافه شد.
- **فایل‌های تغییرکرده:** `laravel/public/css/app.css`، `laravel/resources/views/auth/login.blade.php`، `laravel/public/js/login.js` (جدید)، `laravel/tests/Feature/LoginPageTest.php`، `03_DESIGN/DESIGN_SYSTEM.md`، `03_DESIGN/SCREENS.md`، `07_TASKS/REVIEW-TASK-003.md` (جدید)، `07_TASKS/STATE.yaml`، `07_TASKS/CURRENT_TASK.md`، `07_TASKS/BACKLOG.md`
- **آزمون یا شواهد:** `php artisan test` → ۱۲ تست، ۴۹ assert، PASS؛ بررسی Chromium در ۱۴۴۰/۱۰۲۴/۹۰۰/۳۹۰ پیکسل با اسکرول افقی صفر و بدون خطای کنسول؛ همهٔ نسبت‌های کنتراست ≥ ۴.۵:۱
- **وضعیت:** PASS؛ ۵ انحراف آگاهانه در گزارش بازبینی ثبت شده است

### 2026-12-10 - آماده‌سازی پلن و مشخصات UI برای TASK-003
- **شناسه وظیفه یا خطا:** TASK-003
- **نوع تغییر:** مستندات
- **خلاصه:** پلن اجرایی و مشخصات UI صفحه ورود با پالت Lime Frost و تصاویر مرجع نوشته شد؛ وضعیت وظیفه به «در انتظار تأیید» منتقل شد.
- **فایل‌های تغییرکرده:** `07_TASKS/PLAN-TASK-003.md` (بازنویسی)، `07_TASKS/UI-TASK-003.md` (جدید)، `07_TASKS/CURRENT_TASK.md`، `07_TASKS/STATE.yaml`
- **آزمون یا شواهد:** بررسی تصاویر مرجع دسکتاپ/موبایل و ui-kit؛ استخراج تفاوت‌های صفحه فعلی با مرجع و نگاشت معیارهای پذیرش
- **وضعیت:** انجام‌شده (اجرای کد در انتظار تأیید)

### 2026-12-08 - تکمیل TASK-002: صفحه ورود فارسی و آزمونها
- **شناسه وظیفه یا خطا:** TASK-002 / ERR-2026-003
- **نوع تغییر:** پیکربندی / قابلیت / آزمون
- **خلاصه:** روشنکردن MySQL و اجرای دوباره مایگریشنهای پایه؛ افزودن صفحه ورود فارسی و راستبهچپ با فونت ایران یکان، بدون احراز هویت؛ افزودن آزمونهای صفحه ورود؛ تکمیل همه معیارهای پذیرش TASK-002.
- **فایلهای تغییرکرده:** `laravel/routes/web.php`، `laravel/resources/views/auth/login.blade.php` (جدید)، `laravel/tests/Feature/LoginPageTest.php` (جدید)، `07_TASKS/CURRENT_TASK.md`، `07_TASKS/BACKLOG.md`، `07_TASKS/STATE.yaml` (جدید)، `05_WORKFLOWS/ORCHESTRATION.md` (جدید)، `AGENTS.md`، `08_LOGS/ERRORS.md`
- **آزمون یا شواهد:** `php artisan migrate:status` → سه مایگریشن Ran؛ `php artisan serve` → صفحه در 127.0.0.1:8000 باز شد؛ `/login` بهدرستی دیده شد؛ `php artisan test` → 6 passed (10 assertions)
- **وضعیت:** انجامشده

### 2026-12-08 - افزودن گردشکار هماهنگی ایجنتها
- **شناسه وظیفه یا خطا:** —
- **نوع تغییر:** مستندات
- **خلاصه:** افزودن `05_WORKFLOWS/ORCHESTRATION.md` (هماهنگکننده واحد، سقف ۳ دور اصلاح، قوانین ضد حلقه) و فایل وضعیت ماشینخوان `07_TASKS/STATE.yaml`؛ افزودن قدم صفر به `AGENTS.md`.
- **فایلهای تغییرکرده:** `05_WORKFLOWS/ORCHESTRATION.md`، `07_TASKS/STATE.yaml`، `AGENTS.md`
- **وضعیت:** انجامشده

### 2026-12-07 - رفع پورت دیتابیس و اتصال MySQL به Laravel
- **شناسه وظیفه یا خطا:** TASK-002 / ERR-2026-001
- **نوع تغییر:** اصلاح خطا / پیکربندی
- **خلاصه:** پوشه مفقود `lib` در نصب MySQL از بسته رسمی بازگردانده شد؛ `my.ini` با پورت 3306 ساخته شد؛ دیتابیس `harness_crm` ایجاد شد؛ `.env` لاراول از sqlite به MySQL روی 3306 تغییر کرد و مایگریشن‌ها اجرا شدند.
- **فایل‌های تغییرکرده:** `C:\laragon\bin\mysql\mysql-8.4.3-winx64\lib\` (بازگردانی)، `C:\laragon\data\mysql\my.ini` (جدید)، `laravel\.env`، `08_LOGS/ERRORS.md`
- **آزمون یا شواهد:** `SELECT VERSION(), @@port` → `8.4.3 / 3306`؛ `php artisan migrate` → سه مایگریشن Ran؛ `php artisan migrate:status` → Ran
- **وضعیت:** انجام‌شده

### 2026-12-15 - اجبار HTTPS و هدر HSTS (TASK-014)
- **شناسه وظیفه یا خطا:** TASK-014 / گام ۱ از NEXT-ACTIONS
- **نوع تغییر:** قابلیت / امنیت / آزمون
- **خلاصه:** افزودن میدل‌ور `ForceHttps` (global prepend) و قواعد Apache در `public/.htaccess`؛ ریدایرکت ۳۰۱ برای GET/HEAD و ۳۰۸ برای بقیه؛ استثنای `/.well-known/` برای تمدید SSL؛ هدر HSTS با `max-age=31536000; includeSubDomains`؛ کلیدهای `FORCE_HTTPS`/`HSTS_MAX_AGE`/`HSTS_INCLUDE_SUBDOMAINS` در `config/app.php` و الگوی `.env` تولید.
- **فایل‌های تغییرکرده:** `laravel/app/Http/Middleware/ForceHttps.php` (جدید)، `laravel/bootstrap/app.php`، `laravel/config/app.php`، `laravel/public/.htaccess`، `laravel/tests/Feature/ForceHttpsTest.php` (جدید)، `06_DEPLOY/env.production.example`، `06_DEPLOY/server/first-install.sh`، `06_DEPLOY/server/deploy-https.sh` (جدید)، `06_DEPLOY/DEPLOY.md`، `02_ARCHITECTURE/DECISIONS.md`، `07_TASKS/NEXT-ACTIONS.md` (جدید)
- **آزمون یا شواهد:** `php artisan test --filter=ForceHttpsTest` → ۹ تست / ۱۹ assert پاس؛ کل مجموعه `349 tests / 1261 assertions / EXIT=0`؛ اسکریپت استقرار در سندباکس دو بار اجرا شد (بار دوم دست نزد).
- **وضعیت:** کد کامل و تست‌شده — **استقرار روی سرور انجام نشد** (سرور در این لحظه از این شبکه بسته است).
