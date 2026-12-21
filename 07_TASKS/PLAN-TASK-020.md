# Plan — TASK-020: گام ۹ — آیتم‌های کوچک UX

> تاریخ: ۲۰۲۶-۱۲-۲۱ · هماهنگ‌کننده: crm-lead · وضعیت: **انجام‌شده — PASS دور ۱** (گزارش: `07_TASKS/REVIEW-TASK-020.md`)
> مبنا: `07_TASKS/NEXT-ACTIONS.md` گام ۹ (آیتم‌های کوچک UX، تخمین ۱ روز کاری).
> مرجع: `00_PROJECT/CONSTRAINTS.md` (جداسازی داده، RTL، تاریخ شمسی، مبلغ تومان عدد صحیح).

## هدف

گام ۹ NEXT-ACTIONS را اجرا کند. این گام شش آیتم دارد که دو موردشان نیازمند migration است و در این وظیفه نیستند.

| # | آیتم NEXT-ACTIONS | در این وظیفه؟ | migration؟ |
|---|---|---|---|
| ۱ | تعداد ارتباط روی کارت تقاضا در فهرست | ✅ بله | خیر |
| ۲ | فیلتر «فقط تقاضاهای دارای ملک سازگار» در `/matching` | ✅ بله | خیر |
| ۳ | امکانات و برچسب برای مشتری و تقاضا | ❌ وظیفهٔ جدا (TASK-021) | بله |
| ۴ | مرتب‌سازی کشیدنی در تنظیمات | ✅ بله | خیر |
| ۵ | جست‌وجوی متنی داخل گزینه‌های برچسب | ✅ بله | خیر |
| ۶ | دلیل بستن برای تقاضاهای بسته‌شده | ❌ وظیفهٔ جدا (TASK-022) | بله |

**دلیل تقسیم:** آیتم ۳ چهار جدول pivot جدید، مدل و فرم و فیلتر می‌خواهد و آیتم ۶ ستون `close_reason` روی `demands`؛ هر دو «تغییر ساختار جداول» هستند و طبق AGENTS.md تأیید جداگانه لازم دارند. آیتم‌های ۱، ۲، ۴، ۵ بدون تغییر دیتابیس‌اند.

## تصمیم‌های تأییدشدهٔ کاربر (۲۰۲۶-۱۲-۲۱)

- دامنه: TASK-020 فقط آیتم‌های ۱، ۲، ۴، ۵؛ آیتم ۳ و ۶ وظیفهٔ جدا.
- تعریف «سازگار» در فیلتر: حداقل یک ملک با وضعیت `match`؛ `unknown` شامل نمی‌شود.
- تعداد اتصال روی کارت: فقط وقتی بزرگ‌تر از صفر است نمایش داده می‌شود.
- Boost: نصب `laravel/boost` (dev) طبق CLAUDE.md اپلیکیشن انجام شد و می‌ماند.

## وضعیت فعلی (شواهد)

1. **تعداد ارتباط:** `resources/views/demands/partials/_card.blade.php:73–130` هیچ شمارش اتصال ندارد؛ `DemandController::index:32–35` فقط `customer` و `assignedUser` را بار می‌کند؛ همان کارت در `customers/show.blade.php:156` هم رندر می‌شود و `CustomerController::show:213–217` هم `matches` را شمارش نمی‌کند (ریسک N+1).
2. **فیلتر سازگار:** `resources/views/matching/index.blade.php` نوار فیلتر ندارد؛ `MatchingOverviewController:24–35` همهٔ تقاضاهای باز را می‌آورد.
3. **مرتب‌سازی:** `TagController::reorder:86–119` و `AmenityController::reorder:94–127` فقط دکمه‌های بالا/پایین دارند؛ `settings/tags/index.blade.php:53–70` و `settings/amenities/index.blade.php:54–71`.
4. **جست‌وجوی برچسب:** `resources/views/properties/partials/_tags-form.blade.php:32–46` از `<datalist>` استفاده می‌کند و `public/js/amenities-tags.js:99–115` فقط تطابق پیشوند دارد.

## تصمیم‌های اجرایی

**۱ — تعداد ارتباط روی کارت تقاضا**
- `DemandController::index` و `CustomerController::show`: افزودن `withCount('matches')` تا `matches_count` بدون کوئری اضافه بیاید.
- `_card.blade.php`: ردیف «اتصال» در `demand-card__rows` فقط وقتی `matches_count > 0`؛ برای تقاضای آرشیوشده متن بی‌لینک (روت تطبیق با `withTrashed` نیست و ۴۰۴ می‌دهد)، برای بقیه لینک به `demands.matching`.

**۲ — فیلتر سازگار در `/matching`**
- `MatchingOverviewController`: پارامتر GET `compatible`؛ پس از `summarize()`، تقاضاهایی که `counts[id]['match'] === 0` حذف می‌شوند.
- `matching/index.blade.php`: چک‌باکس «فقط تقاضاهای دارای ملک سازگار» با `data-auto-submit`؛ پیام حالت خالی مخصوص فیلتر.

**۴ — مرتب‌سازی کشیدنی در تنظیمات**
- Backend: متد `sort` در `AmenityController` و `TagController` که `ids[]` را می‌گیرد، بررسی می‌کند مجموعه دقیقاً همان مجموعهٔ آژانس باشد و `sort_order` را در یک تراکنش بازنویسی می‌کند. روت‌های `settings.amenities.sort` و `settings.tags.sort`.
- Frontend: `public/js/settings-sort.js` جدید با HTML5 drag & drop؛ پس از رهاکردن، `ids[]` با `fetch` و توکن CSRF ارسال می‌شود؛ در صورت خطا صفحه بازخوانی می‌شود تا ترتیب سرور برگردد.
- دکمه‌های بالا/پایین برای بدون جاوااسکریپت و دسترسی با صفحه‌کلید حفظ می‌شوند.

**۵ — جست‌وجوی متنی در گزینه‌های برچسب**
- `_tags-form.blade.php`: `<datalist>` حذف و listbox سفارشی (`role="combobox"`، `role="listbox"`، `role="option"`، `aria-activedescendant`) جایگزین می‌شود.
- `amenities-tags.js`: فیلتر زیررشته‌ای (substring) روی `data-tag-data`، حذف گزینه‌های انتخاب‌شده، ناوبری با Up/Down/Enter/Escape، بسته‌شدن با کلیک بیرون. رفتار فعلی (Enter/کاما، Backspace، سقف ۱۰) حفظ می‌شود.

## فایل‌های تحت تأثیر

| فایل | نقش |
|---|---|
| `laravel/app/Http/Controllers/DemandController.php` | `withCount('matches')` |
| `laravel/app/Http/Controllers/CustomerController.php` | `withCount('matches')` |
| `laravel/resources/views/demands/partials/_card.blade.php` | ردیف تعداد اتصال |
| `laravel/app/Http/Controllers/MatchingOverviewController.php` | فیلتر `compatible` |
| `laravel/resources/views/matching/index.blade.php` | چک‌باکس فیلتر و حالت خالی |
| `laravel/app/Http/Controllers/Settings/AmenityController.php` | متد `sort` |
| `laravel/app/Http/Controllers/Settings/TagController.php` | متد `sort` |
| `laravel/routes/web.php` | روت‌های `settings.amenities.sort` و `settings.tags.sort` |
| `laravel/public/js/settings-sort.js` (جدید) | drag & drop |
| `laravel/resources/views/settings/{amenities,tags}/index.blade.php` | `data-sortable`، دستهٔ کشیدن، `data-sort-id` |
| `laravel/resources/views/properties/partials/_tags-form.blade.php` | listbox جست‌وجو |
| `laravel/public/js/amenities-tags.js` | listbox و فیلتر متنی |
| `laravel/public/css/app.css` | کلاس‌های dragging و listbox |
| `laravel/tests/Feature/Demands/DemandTest.php` | شمارش اتصال |
| `laravel/tests/Feature/Demands/DemandMatchingTest.php` یا `MatchingOverviewTest` | فیلتر سازگار |
| `laravel/tests/Feature/Settings/{Amenity,Tag}SettingsTest.php` | ترتیب جدید، مجوز، جداسازی آژانس |

## خارج از محدوده

- آیتم ۳ (امکانات/برچسب مشتری و تقاضا) و آیتم ۶ (دلیل بستن) — TASK-021 و TASK-022.
- مرکز اعلان درون‌برنامه‌ای و پیامک/ایمیل.
- نمایش تعداد اتصال در فهرست ملک‌ها یا صفحهٔ تطبیق (فقط کارت تقاضا).

## معیارهای پذیرش

1. کارت تقاضا در `/demands` و تب تقاضاهای مشتری، تعداد ملک‌های متصل را فقط وقتی بزرگ‌تر از صفر است نشان می‌دهد و لینک آن به `demands.matching` می‌رود.
2. برای تقاضای آرشیوشده تعداد بدون لینک نمایش داده می‌شود (بدون لینک مرده).
3. شمارش با `withCount` می‌آید؛ تعداد کوئری صفحه با افزودن این قابلیت زیاد نمی‌شود.
4. در `/matching` چک‌باکس «فقط تقاضاهای دارای ملک سازگار» نتایج را به تقاضاهایی با حداقل یک `match` محدود می‌کند.
5. با فیلتر فعال و بدون نتیجه، پیام حالت خالی مخصوص فیلتر نمایش داده می‌شود.
6. فیلتر با جداسازی آژانس و دامنهٔ دسترسی مشاور تعارض ندارد (همان `visibleTo`).
7. در تنظیمات امکانات و برچسب‌ها، جابه‌جایی کشیدنی ترتیب را ذخیره می‌کند و پس از بازخوانی صفحه همان ترتیب می‌ماند.
8. ارسال `ids[]` ناقص، تکراری یا متعلق به آژانس دیگر رد می‌شود و ترتیب تغییر نمی‌کند.
9. مشاور بدون مجوز `reorder` نمی‌تواند ترتیب را تغییر دهد (۴۰۳)؛ مهمان به `/login` می‌رود.
10. دکمه‌های بالا/پایین همچنان کار می‌کنند (بدون جاوااسکریپت).
11. ورودی برچسب با تایپ، گزینه‌ها را با جست‌وجوی زیررشته‌ای فیلتر می‌کند؛ انتخاب با کلیک و با Enter کار می‌کند.
12. گزینه‌های انتخاب‌شده در فهرست پیشنهادها تکرار نمی‌شوند و سقف ۱۰ برچسب حفظ می‌شود.
13. کل مجموعهٔ آزمون سبز می‌ماند و هیچ آزمون موجودی تضعیف یا حذف نشده است.
14. `pint --test` روی فایل‌های PHP تغییرکرده پاس می‌شود.
15. بررسی مرورگر واقعی (Chrome headless + CDP) در ۱۴۴۰ و ۳۹۰: بدون سرریز افقی و بدون خطای کنسول؛ کشیدن واقعی یک ردیف و انتخاب واقعی یک گزینهٔ برچسب.

## گام‌ها

1. STATE را روی TASK-020 بگذار (همین حالا).
2. آیتم ۱: `withCount` در دو کنترلر + ردیف کارت + آزمون.
3. آیتم ۲: فیلتر کنترلر + toolbar + حالت خالی + آزمون.
4. آیتم ۴: متدهای `sort` + روت‌ها + JS + ویو + CSS + آزمون.
5. آیتم ۵: listbox + JS + CSS (بدون آزمون PHP؛ بررسی CDP).
6. `pint --test` و کل مجموعه.
7. بررسی مرورگر واقعی ۱۴۴۰/۳۹۰.
8. `REVIEW-TASK-020.md` و به‌روزرسانی مستندات.

## ریسک‌ها و پاسخ

| ریسک | پاسخ |
|---|---|
| N+1 در کارت تقاضا از مسیر مشتری | `withCount('matches')` در هر دو کنترلر (index و show) |
| لینک مرده روی تقاضای آرشیوشده | متن بی‌لینک برای `trashed()` |
| drag-sort بدون جاوااسکریپت | دکمه‌های بالا/پایین حفظ می‌شوند |
| payload دستکاری‌شده در `sort` | تطبیق دقیق مجموعهٔ شناسه‌ها با آژانس؛ در غیر این صورت ۴۰۴ |
| listbox و datalist هم‌زمان | `<datalist>` حذف می‌شود تا پیشنهاد تکراری مرورگر نیاید |
| تغییر ترتیب و انتظار کاربر | `sort_order` همان ستون فعلی است؛ دکمه‌ها و کشیدن هر دو یک مسیر داده را می‌نویسند |
