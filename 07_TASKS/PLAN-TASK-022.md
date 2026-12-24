# Plan — TASK-022: دلیل بستن برای تقاضاهای بسته‌شده

> تاریخ: ۲۰۲۶-۱۲-۲۴ · هماهنگ‌کننده: crm-lead · وضعیت: **منتظر تأیید محمد (مرحلهٔ approve)** — این وظیفه migration دارد (ستون `close_reason` روی `demands`) و طبق AGENTS.md بدون تأیید صریح شروع نمی‌شود.
> مبنا: `07_TASKS/NEXT-ACTIONS.md` گام ۹ آیتم ۶ · `07_TASKS/BACKLOG.md` ردیف TASK-022 · `07_TASKS/PLAN-TASK-020.md` (که این آیتم را جدا کرد).
> مرجع: `00_PROJECT/CONSTRAINTS.md`، `02_ARCHITECTURE/DATABASE_SCHEMA.md` (جدول `demands`)، تصمیم ۵۴ (آرشیو/بازگردانی)، تصمیم ۵۶ (تطبیق)، تصمیم ۱۵ (دامنهٔ دسترسی)، تصمیم ۲۹ (محل فیلتر).

## هدف

مشاور هنگام بستن تقاضا بتواند **دلیل بستن** را ثبت کند (مثلاً «ملک پیدا شد»، «منصرف شد»)، آن را روی کارت و صفحهٔ تطبیق تقاضای بسته‌شده ببیند و بتواند بعداً ویرایشش کند — با همان قواعد جداسازی آژانس و مجوزهای موجود. دلیل بستن یک یادداشت سازمانی است: روی تطبیق/امتیاز و قوانین مالی هیچ اثری ندارد.

## وضعیت فعلی (شواهد امروز)

1. **جدول `demands`** ستون `status` (فعال/بسته‌شده) دارد و هیچ ستون دلیلی ندارد (`laravel/database/migrations/2026_12_12_000006_create_demands_table.php:36`؛ `DATABASE_SCHEMA.md` بخش جدول `demands`).
2. **بستن/باز کردن:** `DemandController::close()` فقط `status = closed` می‌کند و `reopen()` فقط `status = active` (`app/Http/Controllers/DemandController.php:152–170`). هیچ ورودی‌ای از کاربر نمی‌گیرند.
3. **باز کردن، `updated_at` را تغییر می‌دهد** ولی دلیل را نگه می‌دارد؛ اگر دوباره بسته شود، دلیل قبلی هنوز در ستون است. باید تعیین تکلیف شود (تصمیم ۲).
4. **دکمهٔ «بستن تقاضا»** در `resources/views/demands/partials/_card.blade.php:141` یک فرم `PATCH` با `data-confirm` است (دیالوگ تأیید `properties.js`). تقاضای بسته‌شده فقط دکمهٔ «باز کردن تقاضا» دارد و دکمهٔ ویرایش (لینک `demands.edit`) هم هست.
5. **صفحهٔ تطبیق** `resources/views/demands/matching.blade.php:78–94` برای تقاضای بسته‌شده فقط پیام «اتصال تازه نمی‌پذیرد» و دکمهٔ «باز کردن تقاضا» دارد؛ دلیل بستن جایی نمایش داده نمی‌شود.
6. **ویرایش تقاضا** (`demands.edit` / `demands/partials/_form.blade.php`) فیلد وضعیت ندارد؛ وضعیت فقط از مسیرهای close/reopen تغییر می‌کند (`DemandController::payload()` و `StoreDemandRequest::prepareForValidation()` که `status` را حذف می‌کنند).
7. **مدل `Demand`** `#[Fillable]` ستون `status` را دارد ولی `close_reason` ندارد؛ `DemandOptions::STATUSES` فقط دو وضعیت را می‌شناسد.
8. **فیلتر `DemandFilters`** پارامترهای `q`/`section`/`status`/`archived` و امکانات/برچسب دارد؛ هیچ فیلتری برای دلیل بستن ندارد و لازم هم نیست (تصمیم ۶).
9. **تست‌های موجود بستن:** `tests/Feature/Demands/DemandTest.php:228` (`test_close_and_reopen_flip_status`) فقط `PATCH` بدون بدنه می‌فرستد و باید با انتخاب دلیل سازگار بماند (تصمیم ۱).

## تصمیم‌های اجرایی (پیشنهادی — نیازمند تأیید)

**۱ — دلیل بستن اجباری و از فهرست ثابت، با گزینهٔ «سایر» + توضیح**

- بستن بدون دلیل را **نمی‌پذیریم**: فرم بستن یک `select` با گزینه‌های زیر و یک `textarea` اختیاری برای توضیح دارد.
- فهرست ثابت (در `DemandOptions::CLOSE_REASONS`):

| کلید | برچسب |
|---|---|
| `sold` | ملک پیدا شد و معامله انجام شد |
| `rented` | ملک پیدا شد و رهن/اجاره انجام شد |
| `cancelled` | مشتری منصرف شد |
| `expired` | مهلت تقاضا گذشت |
| `duplicate` | تقاضای تکراری |
| `other` | سایر |

- `close_reason` (VARCHAR(30)) همیشه یکی از این کلیدهاست؛ `close_note` (TEXT, nullable، حداکثر ۱۰۰۰ کاراکتر) توضیح آزاد است و فقط وقتی `close_reason = other` **یا** هر وقت کاربر بخواهد پذیرفته می‌شود. اگر `other` باشد، `close_note` **اجباری** است.
- **سازگاری با آزمون موجود:** اگر `close_reason` در `PATCH` نیاید، سرور آن را رد نمی‌کند؟ — نه؛ برای حفظ معنای «دلیل اجباری»، تست موجود را به‌روز می‌کنیم که دلیل بفرستد. اما برای سازگاریِ موقت با هر کلاینت قدیمی (بدون JS)، فرم بدون JS هم کار می‌کند (select عادی). **هیچ مسیر سروری بدون دلیل، بستن را نمی‌پذیرد** (تصمیم ۱-الف). تست `test_close_and_reopen_flip_status` با payload تازه به‌روز می‌شود و تست تازهٔ «بستن بدون دلیل رد می‌شود» اضافه می‌شود.
- **گزینه‌های ردشده:** (الف) دلیل آزاد فقط متنی — فیلتر/گزارش بعدی و یکدستی تضمین نمی‌شود و غلط املایی می‌سازد؛ (ب) دلیل اختیاری — کارکرد news item («دلیل بستن») را بی‌خاصیت می‌کند؛ (ج) فهرست جداگانه در جدول `demand_close_reasons` قابل ویرایش مدیر — برای MVP و یک آیتم UX بیش‌ازحد است (migration دوم، صفحهٔ تنظیمات)؛ همان الگوی `PropertyOptions`/`DemandOptions` ثابت کافی است.

**۲ — ستون‌ها روی `demands`**

| ستون | نوع | توضیح |
|---|---|---|
| `close_reason` | `VARCHAR(30)`, nullable | کلید دلیل از `DemandOptions::CLOSE_REASONS`؛ فقط روی تقاضای بسته‌شده معنا دارد |
| `close_note` | `TEXT`, nullable | توضیح آزاد (حداکثر در اعتبارسنجی ۱۰۰۰ کاراکتر) |

- migration جدید: `laravel/database/migrations/2026_12_24_000011_add_close_reason_to_demands_table.php` — فقط `Schema::table('demands', ...)` با دو `addColumn` و `down()` که هر دو ستون را drop می‌کند. **غیرمخرب** (nullable، بدون تغییر ستون موجود، بدون دست‌زدن به داده).
- **بدون ایندکس** در این وظیفه: فیلتر/گزارش بر اساس دلیل تعریف نشده و ستون کاردینالیتی پایین دارد؛ ایندکس اضافه فقط هزینهٔ نوشتن است.
- `agency_id` همچنان از نشست می‌آید؛ این دو ستون هم از هیچ ورودی‌ای `agency_id` نمی‌گیرند.

**۳ — رفتار در چرخهٔ وضعیت**

- `close()`: `close_reason` و `close_note` را از ورودی اعتبارسنجی‌شده می‌گیرد، `status = closed` می‌کند و هر دو را ذخیره می‌کند.
- `reopen()`: `status = active` می‌شود و **`close_reason`/`close_note` پاک می‌شوند** (reopen ← null). دلیل: ستون‌ها فقط روی تقاضای بسته معنا دارند؛ نگه‌داشتن دلیل قدیمی روی تقاضای فعال باعث نمایش گمراه‌کننده و فیلتر نادرست در گام‌های بعد می‌شود. اگر کاربر دوباره ببندد، دلیل تازه انتخاب می‌کند (گریز از داده کهنه). (این رفتار در تصمیم ۳ ثبت می‌شود.)
- **ویرایش دلیل روی تقاضای بسته:** از همان فرم «ویرایش تقاضا» (`demands.edit`) اگر تقاضا بسته است، یک بخش کوچک «دلیل بستن» با same select/textarea نشان داده می‌شود و با `PUT` ذخیره می‌شود. **جایگزین ساده‌تر که پیشنهاد می‌کنم:** فقط از طریق دکمهٔ «تغییر دلیل بستن» روی کارت/صفحهٔ تطبیق با یک `PATCH /demands/{demand}/close-reason` (یا همان `close` مجدد با متد `PATCH` که idempotent است). من دومی را توصیه می‌کنم: یک روت، یک فرم، یک مسیر اعتبارسنجی؛ `close()` روی تقاضای از قبل بسته فقط دلیل را به‌روز می‌کند (status می‌ماند closed).
- **`store()`/`update()`:** `close_reason`/`close_note` هرگز از این دو مسیر نوشته نمی‌شوند (در `payload()` `unset` یا در FormRequest پذیرفته نشوند) تا وضعیت/دلیل فقط از مسیرهای بستن/باز کردن تغییر کند — همان قاعدهٔ امروزِ `status`.

**۴ — اعتبارسنجی و مجوز**

- FormRequest تازه `CloseDemandRequest`:
  - `authorize()`: `$this->user()?->can('close', $demand) === true` (همان `DemandPolicy::close` = `canManage`؛ مجوز تازه‌ای ساخته نمی‌شود).
  - `close_reason`: `required`, `Rule::in(DemandOptions::closeReasonKeys())`.
  - `close_note`: `nullable`, `string`, `max:1000`؛ و در `after()`: اگر `close_reason === 'other'` و `close_note` خالی است → خطای `close_note` با پیام «برای گزینهٔ سایر، توضیح دلیل را بنویسید.»
  - پیام‌ها و `attributes()` فارسی.
- `close()` و `close-reason` هر دو از همین Request/اعتبارسنجی استفاده می‌کنند (یک منبع).
- `close_note` متن آزاد کاربر است → در نمایش با `{{ }}` (escape خودکار Blade) رندر می‌شود، هرگز `{!! !!}`. خط جدید با CSS `white-space: pre-line` یا `nl2br(e())` — پیشنهاد: `{{ }}` داخل `<p class="demand-close-reason__note">` با CSS `white-space: pre-line`.
- **جداسازی آژانس:** binding مسیر `Demand` همان `resolveRouteBindingQuery` + `visibleTo` امروز است؛ تقاضای آژانس دیگر یا مشاور غیرمالک ۴۰۴/۴۰۳ می‌گیرد. آزمون بین‌آژانسی اضافه می‌شود.

**۵ — رابط کاربری (RTL، فارسی، همان الگوی موجود)**

- **فرم بستن روی کارت تقاضا** (`demands/partials/_card.blade.php`):
  - دکمهٔ «بستن تقاضا» فرم را با `data-confirm` امروز عوض نمی‌کند؛ به یک `<details>` یا دیالوگ کوچک با `select` دلیل + `textarea` توضیح تبدیل می‌شود. **پیشنهاد من:** `<details class="close-demand">` روی کارت باز شود تا بدون JS هم کار کند؛ دکمهٔ تأیید داخل همان فرم `PATCH demands.close` است. دیالوگ تأیید عمومی (`data-confirm`) حذف می‌شود چون خود فرم انتخاب دلیل، تأیید کافی است (پیام «بعداً می‌توانید بازش کنید» به متن راهنما منتقل می‌شود).
  - جایگزین: یک صفحهٔ کوچک `GET /demands/{demand}/close` با فرم و دکمهٔ «بستن». برای MVP و کارت‌های زیاد، `<details>` روی کارت سبک‌تر است و صفحهٔ تازه نمی‌سازد. **توصیه: `<details>` روی کارت + همان partial روی صفحهٔ تطبیق.**
- **صفحهٔ تطبیق** (`demands/matching.blade.php`): در نوار هشدار تقاضای بسته، دلیل بستن (برچسب فارسی) و توضیح (اگر بود) نمایش داده شود؛ برای مالک/مدیر دکمهٔ «تغییر دلیل بستن» با همان فرم باز شود. متن «این تقاضا بسته شده است…» به «این تقاضا بسته شده است — دلیل: …» کامل شود.
- **کارت بسته:** زیر نشان وضعیت، یک خط «دلیل بستن: ملک پیدا شد و معامله انجام شد» + توضیح کوتاه (اگر بود). برای تقاضای آرشیوشده چیزی اضافه نمی‌شود.
- **`DemandOptions`:** `closeReasons()`, `closeReasonLabel(?string $key): string` (ناشناخته → '—').
- **CSS (`public/css/app.css`):** فقط افزودن چند کلاس کوچک (`.close-demand`, `.demand-close-reason`, `.demand-close-reason__note`) با خواص منطقی (`margin-inline-start` و…). بدون تغییر کلاس‌های موجود.

**۶ — خارج از دامنه (صریح)**

- فیلتر فهرست تقاضاها بر اساس دلیل بستن، گزارش/آمار دلیل‌ها، خروجی CSV، اعلان.
- جدول قابل‌ویرایش دلیل‌ها در تنظیمات (فهرست ثابت کد کافی است).
- تغییر هر قاعدهٔ تطبیق/امتیاز (`DemandMatching` دست‌نخورده؛ تصمیم ۵۶).
- مهاجرت داده‌های قدیمی: تقاضاهای بستهٔ موجود `close_reason = NULL` می‌گیرند و UI برای NULL «—» یا «ثبت نشده» نشان می‌دهد؛ نیازی به backfill نیست (دلیل واقعی گذشته را نمی‌دانیم و ساختنش دادهٔ جعلی است).

## فایل‌های تحت تأثیر

| فایل | نقش |
|---|---|
| `laravel/database/migrations/2026_12_24_000011_add_close_reason_to_demands_table.php` (جدید) | افزودن `close_reason` و `close_note` (nullable) + `down()` |
| `laravel/app/Models/Demand.php` | افزودن `close_reason`/`close_note` به `#[Fillable]`؛ کمکی `closeReasonLabel()` در صورت نیاز |
| `laravel/app/Support/DemandOptions.php` | `CLOSE_REASONS`، `closeReasons()`، `closeReasonKeys()`، `closeReasonLabel()` |
| `laravel/app/Http/Requests/CloseDemandRequest.php` (جدید) | اعتبارسنجی دلیل و توضیح، «سایر» اجباری |
| `laravel/app/Http/Controllers/DemandController.php` | `close(CloseDemandRequest, Demand)`، `reopen()` پاک‌کردن دلیل، متد دلیل‌ویرایش (اگر تصمیم ۳-ب)؛ `payload()` مصون‌سازی |
| `laravel/routes/web.php` | در صورت تصمیم ۳-ب: `PATCH /demands/{demand}/close-reason` (نام `demands.close-reason`)؛ در غیر این صورت روت تازه‌ای لازم نیست |
| `laravel/resources/views/demands/partials/_close_form.blade.php` (جدید) | فرم مشترک انتخاب دلیل + توضیح (روی کارت و صفحهٔ تطبیق) |
| `laravel/resources/views/demands/partials/_card.blade.php` | `<details>` بستن + نمایش دلیل روی کارت بسته |
| `laravel/resources/views/demands/matching.blade.php` | نمایش دلیل در هشدار بسته + فرم تغییر دلیل |
| `laravel/public/css/app.css` | فقط افزودن: کلاس‌های فرم بستن و خط دلیل |
| `laravel/tests/Feature/Demands/DemandCloseReasonTest.php` (جدید) | آزمون‌های دلیل: اجباری، سایر+توضیح، ذخیره، reopen پاک‌کننده، ویرایش دلیل، بین‌آژانسی، مهمان، مشاور غیرمالک، escape متن |
| `laravel/tests/Feature/Demands/DemandTest.php` | به‌روزرسانی `test_close_and_reopen_flip_status` برای فرستادن دلیل (بدون تضعیف) |
| `laravel/tests/Unit/DemandOptionsTest.php` (در صورت وجود) | برچسب دلیل ناشناخته → '—' |

> در صورت تأیید، بستهٔ مستندات هم به‌روز می‌شود: `DATABASE_SCHEMA.md` (دو ستون)، `REQUIREMENTS.md`/`FEATURES.md` در صورت لزوم، `DECISIONS.md` (تصمیم ۵۹)، `DECISIONS_LOG.md`، `CHANGELOG.md`، `BACKLOG.md`، `NEXT-ACTIONS.md`، `CURRENT_TASK.md`، `SCREENS.md` (ردیف ۷).

## معیارهای پذیرش

1. بستن تقاضا بدون `close_reason` با خطای اعتبارسنجی فارسی رد می‌شود و وضعیت تغییر نمی‌کند.
2. بستن با `close_reason` معتبر، `status=closed` و هر دو ستون را ذخیره می‌کند؛ فرم بدون JS هم کار می‌کند (select عادی + دکمهٔ submit).
3. `close_reason=other` بدون `close_note` رد می‌شود؛ با توضیح پذیرفته می‌شود؛ توضیح بیش از ۱۰۰۰ کاراکتر رد می‌شود.
4. کلید نامعتبر (`Rule::in`) رد می‌شود.
5. `reopen` وضعیت را فعال و `close_reason`/`close_note` را null می‌کند.
6. تغییر دلیل روی تقاضای بسته (اگر تصمیم ۳-ب تأیید شود) فقط دلیل را عوض می‌کند و `status` بسته می‌ماند؛ برای تقاضای فعال رد می‌شود.
7. کارت تقاضای بسته دلیل را (برچسب فارسی) و در صورت وجود توضیح را نشان می‌دهد؛ تقاضای آرشیوشده چیزی اضافه نمی‌گیرد.
8. صفحهٔ تطبیق تقاضای بسته دلیل را در هشدار نشان می‌دهد.
9. متن توضیح escape می‌شود (ورودی `<script>` به‌صورت متن دیده می‌شود، نه اجرا).
10. فقط مدیر آژانس یا مالک رکورد (مشاور مسئول) می‌تواند ببندد/دلیل را عوض کند؛ مشاور هم‌آژانس بدون مالکیت ۴۰۳؛ مشاور غیرمالکِ تقاضا ۴۰۴؛ آژانس دیگر ۴۰۴؛ مهمان → `/login`.
11. `agency_id` از هیچ ورودی‌ای خوانده نمی‌شود؛ آزمون جعل `agency_id`/`status` در payload اثر ندارد.
12. مسیرهای `store`/`update` نمی‌توانند `close_reason`/`close_note` یا `status` را از فرم تقاضا بنویسند.
13. تقاضای ساختهٔ آزمون‌های موجود (بدون reason) رفتار قبلی‌شان را از دست نمی‌دهند؛ مجموعهٔ سبز: پایه ۵۹۳ تست / ۲۲۳۹ assert حفظ و آزمون تازه افزوده می‌شود؛ هیچ آزمونی حذف یا سست نمی‌شود.
14. `vendor/bin/pint --dirty --format agent` پاس.
15. مرورگر واقعی (Chrome headless + CDP) در ۱۴۴۰ و ۳۹۰: باز کردن فرم بستن، انتخاب دلیل، ثبت، دیدن دلیل روی کارت و صفحهٔ تطبیق، تغییر دلیل، باز کردن تقاضا و پاک‌شدن دلیل؛ `overflow:false` و `consoleErrors:[]`.
16. `migrate` و `migrate:rollback` migration تازه روی پایگاه توسعه بدون خطا اجرا و بازگشت داده می‌شوند (غیرمخرب).

## گام‌ها

1. پس از تأیید: `STATE.yaml` روی TASK-022، مرحلهٔ develop.
2. migration + به‌روزرسانی `Demand`/`DemandOptions`.
3. `CloseDemandRequest` + `close()`/`reopen()` + روت (در صورت تصمیم ۳-ب) + `payload()`.
4. partial فرم بستن + کارت + صفحهٔ تطبیق + CSS.
5. آزمون‌های تازه + به‌روزرسانی آزمون موجود + `pint`.
6. کل مجموعه + `migrate`/`migrate:rollback`.
7. بررسی مرورگر واقعی ۱۴۴۰/۳۹۰.
8. `REVIEW-TASK-022.md` (بازبینی) + تصمیم ۵۹ + مستندات (`DATABASE_SCHEMA`, `CHANGELOG`, `BACKLOG`, `NEXT-ACTIONS`, `CURRENT_TASK`, `SCREENS`).

## ریسک‌ها و پاسخ

| ریسک | پاسخ |
|---|---|
| شکستن آزمون `test_close_and_reopen_flip_status` و کلاینت‌های بدون دلیل | آزمون با payload تازه به‌روز می‌شود؛ «دلیل اجباری» تصمیم صریح پلن است و در تصمیم ۵۹ ثبت می‌شود |
| درج متن آزاد در UI | `{{ }}` Blade؛ آزمون XSS؛ `white-space: pre-line` بدون `{!! !!}` |
| قرار گرفتن دلیل روی تقاضای فعال پس از reopen | `reopen()` هر دو ستون را null می‌کند؛ آزمون قفل‌کننده |
| دست‌کاری وضعیت/دلیل از مسیر ویرایش | `status`/`close_reason`/`close_note` در `prepareForValidation` حذف و در `payload()` دور ریخته می‌شوند؛ آزمون |
| ثبت دلیل با `agency_id` جعلی | `agency_id` هرگز از ورودی خوانده نمی‌شود؛ آزمون |
| migration روی دادهٔ واقعی | فقط `addColumn` nullable؛ `down()` فقط همان دو ستون را drop می‌کند؛ بدون backfill |
| N+1 یا تغییر کوئری فهرست | ستون‌ها روی خود `demands` هستند؛ ایجرلود تازه‌ای لازم نیست |

## پرسش‌های باز برای تأیید

1. **دلیل اجباری یا اختیاری؟** پیشنهاد: اجباری از فهرست ثابت + «سایر» با توضیح اجباری. (اگر اختیاری می‌خواهید، تست موجود دست‌نخورده می‌ماند ولی ارزش گزارش‌گیری کم می‌شود.)
2. **فهرست شش‌گانهٔ دلیل‌ها** (جدول تصمیم ۱) مناسب است یا موردی را عوض/اضافه کنیم؟
3. **reopen دلیل را پاک کند** (پیشنهاد من) یا نگه دارد؟
4. **تغییر دلیل بعد از بستن**: یک روت `PATCH /demands/{demand}/close-reason` + دکمهٔ «تغییر دلیل بستن» (پیشنهاد من) یا فقط در فرم ویرایش تقاضا؟
5. **جای فرم بستن:** `<details>` روی کارت (پیشنهاد من، بدون صفحهٔ تازه) یا صفحهٔ جدا `GET /demands/{demand}/close`؟
6. **متن دلیل‌ها** (برچسب‌های فارسی جدول) درست‌اند؟
