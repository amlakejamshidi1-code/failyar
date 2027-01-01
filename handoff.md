# handoff.md — وضعیت جاری پروژه فایلیار

**آخرین به‌روزرسانی:** ۲۰۲۷-۰۱-۰۱ (۱۷:۰۸ UTC+۳:۳۰)
**پروژه:** فایلیار — `/home/mohamad-jamshidi/Jcode Projects/failyar` (Laravel 13، PHP 8.3)
**شاخه:** `main` · **آخرین کامیت:** `ce98998` (همگام‌سازی تصمیم ۶۴ با پیاده‌سازی (timestamps) و ثبت قابلیت اجارهٔ معادل در memory)
**فایل مرتبط:** [memory.md](memory.md) — قواعد پایدار، ترجیحات، معماری و gotchaها. اول آن را بخوان، بعد این فایل را.

## وضعیت فعلی (خلاصه)

- **تسک ۸ Todoist — پیاده‌سازی تصمیم ۶۴ (نرخ تبدیل ودیعه به اجارهٔ معادل) کامل و سبز شد:**
  - کلاس تازه `App\Support\DepositRentConverter` (`calculate`/`fromProperty`، نرخ پیش‌فرض ۳٪، گردکردن half-up به ۱٬۰۰۰ تومان).
  - سه migration تازه: `deposit_rent_rate` روی `agencies` (decimal 5,2، پیش‌فرض 3.00)، جدول `agency_rate_changes`، ستون‌های `equivalent_rent` و `equivalent_rent_rate` روی `properties`.
  - مدل تازه `AgencyRateChange` + رابطهٔ `Agency::rateChanges()` + ثابت `Agency::DEFAULT_DEPOSIT_RENT_RATE`؛ `Property::hasEquivalentRent()`.
  - `PropertyController::store/update` → متد خصوصی `applyEquivalentRentSnapshot()` (ملک فروش خالی).
  - `Settings\AgencyController::update` + `UpdateAgencyRequest`: ذخیرهٔ نرخ با نرمال‌سازی ارقام و ثبت تاریخچه فقط در صورت تغییر واقعی؛ فیلد درصد در فرم تنظیمات آژانس.
  - `properties/show.blade.php`: خط «اجارهٔ معادل (تخمینی)» زیر اجارهٔ ماهانه.
  - تست تازه: `DepositRentConverterTest` (۱۵ تست) + ۵ تست در `PropertyCrudTest` + ۳ تست در `AgencySettingsTest`.
  - **نتیجهٔ واقعی:** فیلتر سه‌کلاسه → **39 passed (128 assertions)**؛ کل مجموعه → **683 passed (2604 assertions)، EXIT=0**؛ `pint --test` روی ۱۳ فایل تغییرکرده → PASS (۲۲ ایراد pre-existing در فایل‌های دست‌نخورده باقی است).
  - **باقی‌مانده:** سه migration روی دیتابیس واقعی اجرا نشده‌اند (در deploy چرخهٔ ۵/۵)؛ deploy این بسته (کد، migrationها و تصویرهای landing) بایستد.
- تسک ۷ Todoist (بازتولید اسکرین‌شات‌های landing) انجام و **کامیت شد**: نوبت اول (`0172380` + `6c2a356`) دو تصویر `matching` و `customers` را بد قاب‌بندی کرد (سایدبار ثابت راست کشیده نشده بود چون `captureBeyondViewport` عنصر `position: fixed` را بازترسیم نمی‌کند). نوبت دوم (`277c0a9` + `aa62a23`) با تنظیم ارتفاع viewport برابر ابعاد هدف هر صفحه اصلاح شد؛ چهار webp با ابعاد دقیق بازتولید و چشمی تأیید شدند (`sideH = 1240/1043/833/833`، `x` سایدبار `936`)؛ `LandingPageTest` ۸/۲۶ سبز؛ CHANGELOG و memory.md (گوچای جدید) به‌روز شدند. تصویرها تا چرخهٔ استقرار بعدی (شمارندهٔ ۵ تسک) روی هاست نمی‌روند.
- **۲۰۲۶-۱۲-۳۱ (۱۴:۴۰ UTC+۳:۳۰)** — `309fb89`: پیاده‌سازی تصمیم ۶۴ (نرخ تبدیل ودیعه به اجاره معادل، تسک ۸): `App\Support\DepositRentConverter` (نرخ پیش‌فرض ۳٪، گردکردن half-up به ۱٬۰۰۰)؛ سه migration (ستون `deposit_rent_rate` روی `agencies`، جدول `agency_rate_changes`، ستون‌های `equivalent_rent`/`equivalent_rent_rate` روی `properties`); مدل `AgencyRateChange`; snapshot در `PropertyController::store/update`; فیلد نرخ در تنظیمات آژانس با ثبت تاریخچه فقط در صورت تغییر واقعی؛ نمایش «اجارهٔ معادل (تخمینی)» در `properties/show.blade.php`; تست: `DepositRentConverterTest` ۱۵ پاس (۱۸ assertion)، +۵ تست `PropertyCrudTest`، +۳ تست `AgencySettingsTest`؛ کل مجموعه ۶۸۳ پاس / ۲۶۰۴ assert، EXIT=0؛ pint --dirty PASS (۱۳ فایل).
- **۲۰۲۶-۱۲-۳۱ (۱۴:۴۰ UTC+۳:۳۰)** — `ce98998`: همگام‌سازی تصمیم ۶۴ (ذنبه‌ها: `changed_at` → `timestamps()`/`created_at`) و ثبت قابلیت اجارهٔ معادل در `memory.md`.

- **۲۰۲۶-۱۲-۳۱ (۱۴:۴۰ UTC+۳:۳۰)** — `b61beb7`: ثبت تصمیم ۶۵ (ماندن روی هاست اشتراکی فعلی و مهاجرت نمی‌شود) — `02_ARCHITECTURE/DECISIONS.md`، `08_LOGS/DECISIONS_LOG.md`، `07_TASKS/BACKLOG.md`، `06_DEPLOY/DEPLOY.md` (چک‌لیست آمادگی مهاجرت)، `CHANGELOG.md`، `memory.md`، `handoff.md`.
- **تسک ۱۹ Todoist بسته شد (۲۰۲۶-۱۲-۳۱، این سشن):** تصمیم ۳۲ با گزینهٔ الف کاربر جایگزین شد — «فهرست پیش‌فرض آژانس تازه» رسمی است. متن تصمیم ۳۲ در `02_ARCHITECTURE/DECISIONS.md` بازنویسی شد (۵ امکان از `AmenityGroups::keys()` + ۵ برچسب ثابت با `agency_id` خود آژانس؛ داده متعلق به آژانس و قابل ویرایش/حذف توسط مدیر؛ یادداشت بازنگری قدیمی حذف و در بند «سابقه» آمد). نمایه در `08_LOGS/DECISIONS_LOG.md` (ردیف ۳۲) و بند باز «تناقض تصمیم ۳۲ با `agency:create`» در `07_TASKS/BACKLOG.md` (بخش «موارد باز تازه») حذف شد. کد `CreateAgency` هم‌خوان بود و تغییری نکرد؛ `CreateAgencyCommandTest` → **3 passed (18 assertions)، EXIT=0**. تسک ۱۹ با کامنت شواهد (`6jHMPcfGV23hPX4V`) تیک خورد و برچسب `needs-decision` برداشته شد. بدون تغییر کد/تست/migration.
- تغییرات محلی بدون کامیت: `02_ARCHITECTURE/DECISIONS.md`، `08_LOGS/DECISIONS_LOG.md`، `07_TASKS/BACKLOG.md`، `08_LOGS/CHANGELOG.md`، `memory.md`، `handoff.md` (همه در این سشن).
- کارهای اخیر قبل از این سشن: `58e8ac2` (بستن تسک ۲ مرکز اعلان + شمارندهٔ چرخهٔ ۲ + گوچای ضد لوپ)، `527092e`، `21b6a60` (استقرار بستهٔ ۲۰۲۶-۱۲-۳۱).

## کارهای انجام‌شده در سشن‌های اخیر (از قدیم به جدید)
- **۲۰۲۶-۱۲-۳۰ (قبل‌تر)** — `4de3f61`: بازتولید اسکرین‌شات‌های landing به WebP، بستن کانال زمانی F2 در بازیابی رمز (تصمیم ۶۱)، حذف دو partial بلااستفاده.
- **۲۰۲۶-۱۲-۳۰ (۱۲:۳۷–۱۴:۴۲)** — `4210234` + `1dd1d40`، `93dc58a`، `3c70bd3`: مرکز اعلان TASK-023 و ساخت/به‌روزرسانی handoff؛ سپس `837b690` + `5b81be0`: رفع پنج آزار UX (نشان آرشیو، شمارندهٔ آرشیو با ارقام فارسی، دکمهٔ بازگردانی، ارقام فارسی و پیوند «مشاهدهٔ مشتری» در ادغام) و به‌روزرسانی BACKLOG/CHANGELOG.
- **۲۰۲۶-۱۲-۳۱ (۰۰:۰۵–۰۰:۳۶)** — `432fc14`: اصلاح `CreateAgency` (import `PhoneNumber`، `agency_id` با `forceFill`، `slug` امکانات) + `CreateAgencyCommandTest`؛ `bb36f7a`: شمارندهٔ آرشیو تقاضا، فیلتر جست‌وجوی فارسی، شواهد ERR-2026-004؛ `762a609`: ثبت در CHANGELOG.
- **۲۰۲۶-۱۲-۳۱ (۰۲:۵۷)** — ممیزی read-only انحراف production (`PROD-DRIFT-REPORT.md` / `PROD-DRIFT-SUMMARY.md`، untracked): از آخرین استقرار (TASK-022، ۲۰۲۶-۱۲-۲۵، مبنای `c4c38d4`) حدود ۲۵ فایل Modified، ۵ Added، ۴ Deleted روی HEAD است.

## آخرین نتیجهٔ تست ثبت‌شده
- **آخرین نتیجهٔ تست (این سشن):** `cd laravel && php artisan test` → **۶۸۳ پاس / ۲۶۰۴ assert، EXIT=0** (۲۰۲۶-۱۲-۳۱ ۱۰:۵۶ UTC، بعد از پیاده‌سازی تصمیم ۶۴)
- `php artisan test --filter="DepositRentConverterTest|PropertyCrudTest|AgencySettingsTest"` → **۳۹ پاس / ۱۲۸ assert**؛ جداگانه: `DepositRentConverterTest` ۱۵ پاس (۱۸ assert)، `AgencySettingsTest` ۹ پاس (۴۰ assert)، `PropertyCrudTest` ۱۵ پاس (۷۰ assert)
- `./vendor/bin/pint --test` روی ۱۳ فایل تازه/تغییرکرده → **PASS**؛ `--test` کل مخزن همان ۲۲ ایراد pre-existing را دارد
- **آخرین نتیجهٔ تست (سشن‌های قبل):** `php artisan test --filter=CreateAgencyCommandTest` → **3 passed (18 assertions)، EXIT=0** (۲۰۲۶-۱۲-۳۱ ۱۰:۱۶ UTC)
- `php artisan test` → **۶۶۰ پاس / ۲۵۵۳ assert، EXIT=0** (۲۰۲۶-۱۲-۳۱ ۰۲:۳۶ UTC، بازتأیید پس از همهٔ تغییرات این سشن و پس از استقرار)
- `php artisan test --filter=NotificationCenterTest` → **۱۸ تست / ۶۴ assertion پاس** (۰۲:۲۸ UTC)
- `php artisan test --filter=LandingPageTest` → **۸ تست / ۲۶ assertion پاس** (۲۰۲۶-۱۲-۳۱ ۰۳:۳۴ UTC، بازتأیید پس از اصلاح قاب‌بندی چهار تصویر landing — تسک ۷)
- `./vendor/bin/pint --dirty` → PASS (۱ فایل، همان `BackupRun.php`)
- `./vendor/bin/pint --test` روی کل مخزن: ۲۲ ایراد **از پیش موجود** در فایل‌های دست‌نخوردهٔ این سشن (طبق قاعدهٔ پروژه فقط `pint --dirty` مرجع است؛ به‌عنوان بند بک‌لاگ ثبت شود)
- چک زندهٔ سایت پس از استقرار (۲۰۲۶-۱۲-۳۱ ۰۱:۰۷ UTC): `/` ۲۰۰، `/login` ۲۰۰، `/up` ۲۰۰، `/sitemap.xml` ۲۰۰، `/robots.txt` ۲۰۰، `/notifications` ۳۰۲→`/login`

## کارهای باز و قدم بعدی (به ترتیب)
1. ~~**استقرار تغییرات روی failyar.ir**~~ — انجام شد (۲۰۲۶-۱۲-۳۱): ۳۲ فایل آپلود شد، migration `create_notifications_table` روی دیتابیس واقعی اجرا شد (batch 5)، کش‌ها بازسازی شد و چک زنده سبز است (بخش «وضعیت استقرار»).
2. ~~**ERR-2026-004**~~ — **رفع شد (۲۰۲۶-۱۲-۳۱):** پاسخ پشتیبانی هاست رسید؛ استثنای WAF فقط روی پارامتر `q` و دامنهٔ `failyar.ir` اعمال شد و سایر محافظت‌ها فعال‌اند. بازآزمایی زندهٔ همین سشن: `q=سعdataType`/`q=سعdataType‌آباد`/`q=عادت` روی `/up` و `/login` → ۲۰۰؛ چهار مسیر جست‌وجوی محافظت‌شده (`/properties`، `/customers`، `/demands`، `/matching`) → ۳۰۲ به `/login` (نه ۴۰۳)؛ `q=<script>` → ۴۰۳ (WAF فعال). وضعیت از `Blocked` به `Resolved` تغییر کرد (`ERRORS.md` و `CHANGELOG.md` به‌روز). تأیید تکمیلی اختیاری: جست‌وجوی زنده با نشست مدیر.
3. **بند باقی‌ماندهٔ BACKLOG** — فقط «مصاحبهٔ بازار» (کار انسانی) می‌ماند؛ بند ERR-2026-004 و بند «تناقض تصمیم ۳۲» در این سشن‌ها تیک خوردند/حذف شدند. بند باز باقی‌مانده در BACKLOG: «کپی فهرست امکانات/برچسب برای آژانس موجود» و «۲۲ ایراد pint»، به‌علاوهٔ «مصاحبهٔ بازار».
4. **مرکز اعلان (TASK-023)** — Migration روی production اجرا شد و روت‌ها ۳۰۲→`/login` می‌دهند؛ بازآزمایی با نشست مدیر و کانال SMS/email/push باقی است.
5. **گام ۴ (آژانس به‌عنوان مشتری صفر)** — بخش کدنویسی تمام شد؛ ورود دادهٔ واقعی و یک هفته استفادهٔ روزانه با مالک آژانس روی failyar.ir باقی است.
6. ~~**بررسی وضعیت ERR-2026-006**~~ — در ۲۰۲۶-۱۲-۳۱ با آزمون زندهٔ پنج‌بارهٔ `/up` (هر پنج بار ۲۰۰) از `Open` به `Resolved` تغییر کرد.
7. ~~**بازتولید اسکرین‌شات‌های landing (تسک ۷)**~~ — انجام شد (۲۰۲۶-۱۲-۳۱): چهار webp با کپچر در ارتفاع viewport برابر ابعاد هدف (بدون top-crop)؛ `matching` و `customers` در نوبت دوم اصلاح شدند؛ `LandingPageTest` ۸/۲۶ سبز. تصویرها تا چرخهٔ بعدی استقرار (شمارندهٔ ۵ تسک) روی هاست می‌روند؛ بعد از استقرار، بررسی زندهٔ ابعاد و بارگذاری تصویرها روی `failyar.ir`.
8. ~~**کامیت تغییرات این سشن**~~ — انجام شد: `0172380` (چهار تصویر نوبت اول + CHANGELOG + `.gitignore`)، `6c2a356` (memory.md)، `277c0a9` (اصلاح قاب‌بندی و بازتولید چهار تصویر)، `aa62a23` (گوچای کپچر در memory.md)؛ تنها `handoff.md` بدون کامیت باقی است.

## نکات سریع برای سشن بعد
- اول `memory.md` را بخوان؛ قواعد کاری، ترجیحات، معماری و gotchaها آنجا هستند.
- تسک‌ها از Todoist پروژهٔ `6jGphx4XQMp428C3`؛ ابزارها با خط تیره (`find-tasks`، `complete-tasks`).
- تست: `cd laravel && php artisan test` (حدود ۱۷ ثانیه، خودکار پس‌زمینه می‌شود).
- مستندسازی: `08_LOGS/CHANGELOG.md` (جدیدترین بالا)، `07_TASKS/BACKLOG.md`، در صورت لزوم `02_ARCHITECTURE/DECISIONS.md` و `07_TASKS/STATE.yaml`.
- jcode را از ریشهٔ پروژه اجرا کن؛ حافظهٔ خودکار jcode در این ستاپ کار نمی‌کند.

## وضعیت استقرار
- **آخرین کامیت مستترشده:** محتوای درخت کاری ۲۰۲۶-۱۲-۳۱ روی مبنای `762a609` (استقرار دستی فایل‌به‌فایل با `06_DEPLOY/server/deploy-files.ts`؛ کامیت این سشن بعد از استقرار ثبت شد، پس اختلاف commit-id با محتوای مستترشده وجود دارد و باید در استقرار بعدی هم‌گام شود).
- **تغییرات در انتظار استقرار (چرخهٔ ۵/۵):** چهار تصویر `laravel/public/images/landing/*.webp` (تسک ۷) + `08_LOGS/CHANGELOG.md` + `.gitignore` + `memory.md` + بستن تسک‌های `8` (تصمیم ۶۴) و `9` (تصمیم ۶۵) — همه **کامیت‌شده** (`309fb89` + `ce98998`). فایل‌های کد جدید: `laravel/app/Support/DepositRentConverter.php` (جدید)، `laravel/app/Models/AgencyRateChange.php` (جدید)، سه migration جدید (`2026_12_31_000000_add_deposit_rent_rate_to_agencies_table`, `2026_12_31_000001_create_agency_rate_changes_table`, `2026_12_31_000002_add_equivalent_rent_to_properties_table`)، `Agency.php`، `Property.php`، `PropertyController.php`، `Settings/AgencyController.php`، `UpdateAgencyRequest.php`، `settings/agency/edit.blade.php`، `properties/show.blade.php`، دو فایل تست جدید (`tests/Unit/DepositRentConverterTest.php` + افزودن ۸ تست به `PropertyCrudTest` و `AgencySettingsTest`)، و `DepositRentConverterTest.php`. تا deploy، روی هاست نیستند.
- **شمارندهٔ چرخه:** ۵ از ۵ تسک تکمیل‌شده از آخرین استقرار (تسک ۵: ERR-2026-006؛ تسک ۲: بررسی مرکز اعلان؛ تسک ۷: بازتولید اسکرین‌شت‌های landing؛ تسک ۳: رفع ERR-2026-004؛ **تسک ۱۹: جایگزینی تصمیم ۳۲**). طبق `AGENTS.md` چرخهٔ استقرار بعدی سر رسیده است و این سشن (تصمیم ۶۴ پیاده‌سازی + تصمیم ۶۵) بایستد: deploy فایل‌های تغییرکرده و اجرای سه migration جدید روی دیتابیس واقعی.
- **آخرین چک زنده (۲۰۲۶-۱۲-۳۱، ۰۱:۰۷ UTC):** بدون ورود. `/` ۲۰۰، `/login` ۲۰۰، `/up` ۲۰۰، `/sitemap.xml` ۲۰۰، `/robots.txt` ۲۰۰، `/notifications` ۳۰۲ به `/login`. `public/css/app.css` با نسخه‌گذاری `v=` و با کش‌های بازسازی‌شده (`config:cache`، `route:cache`، `view:cache`) سرو می‌شود.
- **وضعیت deploy این بسته:** بایستد (چرخهٔ ۵/۵) اما در این محیط اجرا نشد؛ `06_DEPLOY/server/deploy-files.ts` نیاز به `CP_USER` و `CP_PASS` دارد و این رمزها در محیط جاری در دسترس نیستند. پس سه migration جدید و فایل‌های کد تغییرکرده هنوز روی هاست نیستند؛ پس از فراهم شدن رمزها، اجرا و بازآزمایی زنده لازم است.
- **migration روی سرور:** `2026_12_30_000000_create_notifications_table` اجرا شد (batch 5)؛ جدول `notifications` موجود است.
- **بازآزمایی باقی‌مانده:** باز کردن `/notifications` با نشست مدیر و مرورگر واقعی (تسک در جریان «مرکز اعلان — بررسی زنده»).


## وضعیت Todoist
- پروژهٔ `Failyar.ir` با `projectId=6jGphx4XQMp428C3`.
- **بازنشانی لیست انجام شد (۲۰۲۶-۱۲-۳۱):** بکاپ کامل در `~/.capy/work/todoist-reset-2026-12-31/` (`backup_full.json`، `backup_active_export.csv`، `backup_summary.md`). ۱۶ تسک فعال حذف شدند و الان ۰ تسک فعال است.
- **نکتهٔ مهم:** حذف تسک ریشهٔ `Failyar` باعث حذف آبشاری ۲۲ تسک انجام‌شدهٔ زیرمجموعه شد؛ این ۲۲ تسک از بکاپ بازسازی و دوباره تیک خوردند (شناسه‌های جدید، تاریخ تکمیل = ۲۰۲۶-۱۲-۳۱، با کامنت «تاریخ تکمیل اصلی» و کامنت‌های قبلی). الان ۳۸ تسک انجام‌شده در تاریخچه هست.
- **لیست شماره‌دار جدید ساخته شد (۲۰۲۶-۱۲-۳۱):** ۱۷ تسک شماره‌دار در پروژهٔ `Failyar.ir` با اولویت‌های P1 تا P4 و برچسب‌های `jcode` / `human` / `needs-decision` ساخته شد (۱ تا ۱۷؛ شرح و معیار پذیرش در فیلد توضیح هر تسک). الان ۱۷ تسک فعال و ۳۸ تسک انجام‌شده وجود دارد. تسک ۱ (استقرار بستهٔ جاری) بالاترین اولویت است.
- قواعد ساخت/تکمیل خودکار تسک در `AGENTS.md` بخش «تسک‌های Todoist» و خلاصه‌اش در `memory.md` ثبت شده است.
- **تکمیل‌شده در سشن ۲۰۲۶-۱۲-۳۱:** تسک ۱ (استقرار بستهٔ جاری، `6jHGFgxM9W3R2gR3`)، تسک ۲ (بررسی مرکز اعلان، `6jHGFgxQfp83pG2V` — کامنت شواهد `6jHH2qjVcgPwfpq3`؛ ۲۴ بررسی مرورگر CDP پاس + ۱۸ تست NotificationCenterTest)، تسک ۵ (ERR-2026-006، `6jHGFh34X9pp9j3V`)، تسک ۶ (پاک‌سازی BACKLOG، `6jHGFh2cPWmvFW23`) — همه با کامنت شواهد واقعی.
- **باز با برچسب `needs-decision`:** تسک ۱۴، ۱۵ (کانال پیامکی/ایمیلی — نیاز به تصمیم و خدمت خارجی).
- **باز:** تسک ۴ (مصاحبهٔ بازار — کار انسانی)، تسک ۱۰ تا ۱۳ و ۱۶ و ۱۷ (فازهای بعد)، تسک ۱۸ (۲۲ ایراد سبک pre-existing در pint).
- **تکمیل‌شده در سشن ۲۰۲۶-۱۲-۳۱ (۰۳:۱۸ UTC):** تسک ۷ (بازتولید اسکرین‌شات‌های landing، `6jHGFh4r8GV9fGj3`) — چهار webp بازتولید شد، `LandingPageTest` ۸/۲۶ سبز، CHANGELOG ثبت شد؛ تصویرها با رسیدن به شمارندهٔ ۵ تسک مستقر می‌شوند. (نوبت دوم ۰۳:۴۹ UTC: تصویر `matching` و `customers` با قاب‌بندی درست دوباره گرفته و در `277c0a9` جایگزین شد؛ تیک تسک همچنان درست است.)
- **تکمیل‌شده در سشن ۲۰۲۶-۱۲-۳۱ (۱۳:۲۷ UTC+۳:۳۰):** تسک ۱۹ (تناقض تصمیم ۳۲ با `agency:create`، `6jHGfW7QMxQhXH6V`) — گزینهٔ الف کاربر: فهرست پیش‌فرض آژانس تازه رسمی شد؛ متن تصمیم ۳۲ در `02_ARCHITECTURE/DECISIONS.md` بازنویسی، ردیف ۳۲ در `08_LOGS/DECISIONS_LOG.md` اضافه، بند باز `07_TASKS/BACKLOG.md` حذف، `CHANGELOG.md` و `memory.md` به‌روز شدند؛ کد تغییر نکرد (هم‌خوان بود)؛ `CreateAgencyCommandTest` → 3 passed (18 assertions)، EXIT=0؛ کامنت شواهد `6jHMPcfGV23hPX4V`؛ برچسب `needs-decision` برداشته شد و تسک تیک خورد.
- **تکمیل‌شده در سشن ۲۰۲۶-۱۲-۳۱ (۱۴:۴۰ UTC+۳:۳۰):** تسک ۸ (تصمیم ۶۴، `6jHGFh7gFF8v4c4V`) — پیاده‌سازی کامل (DepositRentConverter + سه migration + AgencyRateChange + snapshot در PropertyController + فیلد نرخ در تنظیمات آژانس با ثبت تاریخچه + نمایش «اجارهٔ معادل (تخمینی)» در show.blade.php). تست: ۳۹ پاس هدفمند، ۶۸۳ پاس کل مجموعه، pint --dirty PASS. کامنت شواهد `6jHMhXwhjCw2JRW3`; برچسب `needs-decision` برداشته شد و تسک تیک خورد.
- **تکمیل‌شده در سشن ۲۰۲۶-۱۲-۳۱ (۱۴:۴۰ UTC+۳:۳۰):** تسک ۹ (تصمیم ۶۵، `6jHGFh8jRMFGcXf3`) — تصمیم کاربر تأیید کرد ماندن روی هاست اشتراکی فعلی و مهاجرت نمی‌شود؛ مقصد آینده VPS آروان‌کلاد (لیارا جایگزین مدیریت‌شده). تغییرات فقط مستنداتی (DECISIONS.md, DECISIONS_LOG.md, BACKLOG.md, DEPLOY.md چک‌لیست آمادگی مهاجرت، CHANGELOG, memory, handoff)؛ کامنت شواهد `6jHMhXwhjCw2JRW3`; برچسب `needs-decision` برداشته شد و تسک تیک خورد.
- **تکمیل‌شده در سشن ۲۰۲۶-۱۲-۳۱ (۱۱:۱۲ UTC+۳:۳۰):** تسک ۳ (ERR-2026-004، `6jHGFgwGmX8jV6p3`) — پاسخ پشتیبانی (استثنای WAF روی `q`) + بازآزمایی زنده (جست‌وجوهای فارسی ۲۰۰/۳۰۲، حمله `<script>` ۴۰۳)؛ برچسب `needs-decision` برداشته شد و تیک خورد؛ کامنت شواهد `6jHJjc6jxQCQRm3V`؛ commit `34cbe08`. باقی‌ماندهٔ اختیاری: تأیید تکمیلی با نشست مدیر.

## چک‌لیست پایان هر سشن (الزامی)
- [ ] این فایل (`handoff.md`) به‌روز شد: تاریخ، آخرین کامیت/HEAD، کارهای انجام‌شده، کارهای باز/بعدی، آخرین نتیجهٔ تست واقعی، فایل‌های untracked.
- [ ] اگر تصمیم/ترجیح/قاعدهٔ پایدار یا gotcha تازه‌ای بود، در `memory.md` اضافه یا جایگزین شد (و مدخل قدیمی متناقض حذف/به‌روز شد).
- [ ] `08_LOGS/CHANGELOG.md`، `07_TASKS/BACKLOG.md` و در صورت لزوم `DECISIONS.md` و `STATE.yaml` به‌روز شدند.
- [ ] تست‌ها بعد از آخرین تغییر اجرا و نتیجهٔ واقعی ثبت شد.
- [ ] گزارش نهایی فارسی روان است و یک بار بازخوانی شد؛ کلمهٔ بیگانه یا مخدوش در آن نیست.
- [ ] چیزی بدون درخواست صریح کاربر push نشد.
- [ ] Todoist به‌روز شد: تسک‌های تمام‌شده با کامنت شواهد تیک خوردند، کارهای جدید با برچسب `jcode` ثبت شدند، تکراری ساخته نشد.
- [ ] اگر از آخرین استقرار ۵ تسک تکمیل شده، چرخهٔ استقرار/تطبیق سایت اجرا و بخش «وضعیت استقرار» به‌روز شد.

## تاریخچهٔ کوتاه سشن‌ها
| تاریخ | کامیت کلیدی | خلاصه |
|---|---|---|
| ۲۰۲۶-۱۲-۳۰ | `4de3f61` | اسکرین‌شات‌های landing، F2، حذف partialها |
| ۲۰۲۶-۱۲-۳۰ | `4210234`، `1dd1d40`، `93dc58a`، `3c70bd3` | مرکز اعلان TASK-023 و handoff |
| ۲۰۲۶-۱۲-۳۰ | `837b690`، `5b81be0` | پنج آزار UX و مستندسازی |
| ۲۰۲۶-۱۲-۳۱ | `432fc14`، `bb36f7a`، `762a609` | agency:create، شمارندهٔ آرشیو تقاضا، جست‌وجوی فارسی، شواهد ERR-2026-004 |
| ۲۰۲۶-۱۲-۳۱ | — (untracked) | ممیزی PROD-DRIFT |
| ۲۰۲۶-۱۲-۳۱ | — (uncommitted) | memory.md، بازنویسی handoff.md، پاکسازی حافظهٔ jcode |
| ۲۰۲۶-۱۲-۳۱ | `0172380`، `6c2a356` | بازتولید چهار تصویر landing + CHANGELOG + memory (تسک ۷)
| ۲۰۲۶-۱۲-۳۱ | `277c0a9`، `aa62a23` | اصلاح قاب‌بندی `matching`/`customers` (viewport برابر هدف) + گوچای کپچر |
| ۲۰۲۶-۱۲-۳۱ | — (این سشن) | جایگزینی تصمیم ۳۲ (فهرست پیش‌فرض آژانس تازه) + بستن تسک ۱۹ Todoist |
