# Current Task: وظیفه جاری

## شناسه
TASK-017 — **Done (PASS)**

## عنوان
بازگردانی مشتری آرشیوشده و تقاضای حذف‌شده از رابط کاربری

## وضعیت
**تکمیل‌شده — PASS دور ۱ پس از اصلاح یافتهٔ F1 (۲۰۲۶-۱۲-۱۸).**
> ۵۰۳ تست / ۱۸۸۸ assert، EXIT=0 (پایه ۴۷۲/۱۷۸۱ — ۳۱ آزمون تازه، هیچ آزمونی حذف نشد). گزارش بازبینی: `07_TASKS/REVIEW-TASK-017.md`.
> بررسی مرورگر واقعی (Chrome headless + CDP) در ۱۴۴۰ و ۳۹۰ روی `/customers?archived=1` و `/demands?archived=1`: بدون سرریز افقی، بدون خطای کنسول؛ کلیک واقعی روی بازگردانی هر دو رکورد → `deleted_at` برابر NULL و رکورد در فهرست پیش‌فرض.
> مستقر نشده است؛ این وظیفه فقط لوکال و آزمون‌شده است.

## هدف
مدیر آژانس یا مشاور مالک رکورد بتواند مشتری آرشیوشده و تقاضای حذف‌شده را از خود رابط کاربری ببیند و بازگرداند، بدون ابزار پایگاه داده؛ با همان قواعد جداسازی آژانس و همان الگوی ماژول ملک.

## منابع
- `07_TASKS/PLAN-TASK-017.md` — پلن و ۱۲ معیار پذیرش
- `02_ARCHITECTURE/DECISIONS.md` — تصمیم ۵۴ (این وظیفه)، تصمیم ۶ (آرشیو برگشت‌پذیر)، تصمیم ۳۵ (قفل سخت شماره)، تصمیم ۲۹ (محل فیلتر)
- `07_TASKS/REVIEW-TASK-017.md` — گزارش بازبینی

## چه ساخته شد
| فایل | نقش |
|---|---|
| `laravel/app/Support/CustomerFilters.php` | `showArchived` در سازنده، `fromRequest`، `toQuery`، چیپ «شامل آرشیوها» |
| `laravel/app/Support/DemandFilters.php` | همان |
| `laravel/app/Http/Controllers/CustomerController.php` | شاخهٔ `withTrashed` در `index`، متد `restore` (idempotent) |
| `laravel/app/Http/Controllers/DemandController.php` | همان + بارگذاری `customer` با `withTrashed` (یافتهٔ F1) |
| `laravel/routes/web.php` | `PATCH /customers/{customer}/restore` و `PATCH /demands/{demand}/restore` با `withTrashed()` |
| `laravel/resources/views/customers/index.blade.php` | چک‌باکس فیلتر، نشان «آرشیوشده»، دکمهٔ بازگردانی در جدول و کارت، نام بی‌لینک در حالت آرشیو |
| `laravel/resources/views/customers/show.blade.php` | پیام تأیید حذف صادق شد («قابل بازگشت نیست» ← «از فیلتر آرشیو قابل بازگردانی است») |
| `laravel/resources/views/demands/index.blade.php` | چک‌باکس فیلتر |
| `laravel/resources/views/demands/partials/_card.blade.php` | کارت آرشیوشده فقط «بازگردانی» دارد؛ بقیهٔ دکمه‌ها رندر نمی‌شوند |
| `laravel/public/css/app.css` | دو کلاس حالت آرشیو (فقط افزودن: ۵۹۰۷ → ۵۹۲۴ خط) |
| `laravel/tests/Feature/Customers/CustomerRestoreTest.php` | ۱۲ آزمون |
| `laravel/tests/Feature/Demands/DemandRestoreTest.php` | ۱۲ آزمون |
| `laravel/tests/Unit/{CustomerFiltersTest,DemandFiltersTest}.php` | ۷ آزمون فیلتر |

## شاهد پذیرش
| معیار | شاهد |
|---|---|
| ۱. مدیر از `?archived=1` بازگردانی می‌کند | ✅ آزمون + کلیک واقعی مرورگر روی `customers/6/restore` → فلش موفقیت، `deleted_at` NULL |
| ۲. مشاور مالک رکورد بازگردانی می‌کند | ✅ `test_agent_owner_can_restore_own_customer` / `..._own_demand` |
| ۳. مشاور هم‌آژانس بدون مالکیت ۴۰۳ | ✅ `assertForbidden` + `assertSoftDeleted` |
| ۴. آژانس دیگر ۴۰۴ و رکورد آرشیو می‌ماند | ✅ آزمون بین‌آژانسی هر دو ماژول |
| ۵. مهمان → `/login` | ✅ آزمون هر دو ماژول |
| ۶. بازگردانی رکورد فعال idempotent | ✅ پیام «از قبل فعال است»، `deleted_at` NULL |
| ۷. شمارهٔ بازیابی‌شده قفل می‌ماند | ✅ پیش و پس از بازگردانی، `POST` همان شماره خطای `phone`؛ `withTrashed()->count()==1` |
| ۸. فهرست پیش‌فرض آرشیوشده ندارد؛ چیپ حذف‌شدنی | ✅ آزمون رندر + آزمون واحد `without('archived')` |
| ۹. همان مجموعه برای تقاضا؛ کارت فقط بازگردانی | ✅ `test_archived_card_shows_only_restore_action` (نبود «مشاهده تطبیق»، `demands.edit`، `demands.matching`) |
| ۱۰. پیام صفحهٔ جزئیات صادق شد | ✅ `customers/show.blade.php:21` |
| ۱۱. مجموعهٔ کامل سبز، بدون تضعیف آزمون | ✅ ۵۰۳ تست / ۱۸۸۸ assert، EXIT=0 |
| ۱۲. مرورگر واقعی ۱۴۴۰/۳۹۰ بدون سرریز و خطا | ✅ CDP: چهار صفحه، `overflow:false`، `consoleErrors:[]` |

## یافتهٔ بازبینی و اصلاح (F1)
تقاضای **فعال** با مشتریِ **آرشیوشده** لینکی به `customers.show` می‌داد که برای رکورد آرشیوشده ۴۰۴ است، و نام مشتری به‌خاطر اسکوپ soft-delete روی رابطه «مشتری نامشخص» می‌شد. با اجرای واقعی سناریو بازتولید شد (`visibleTo()->find()` → NO).

**اصلاح:** `DemandController::index` رابطهٔ `customer` را با `withTrashed()` بارگذاری می‌کند (اسکوپ آژانس سرجایش)، و ویو لینک را فقط برای مشتری فعال می‌سازد. آزمون قفل‌کننده: `test_active_demand_with_archived_customer_shows_name_without_dead_link`. در مرورگر واقعی هم تأیید شد: `{"found":true,"deadLink":null}`.

**یافتهٔ ردشده:** گزارش شد فرم‌های بازگردانی `data-confirm` ندارند؛ بررسی نشان داد هر سه فرم دارند (`customers/index.blade.php:156,220`، `demands/partials/_card.blade.php:72`).

جزئیات کامل: `07_TASKS/REVIEW-TASK-017.md`.

## گام بعدی
وظیفه **تمام شد** (PASS). استقرار روی `failyar.ir` انجام نشده و باید در استقرار بعدی همراه بقیهٔ تغییرات برود. کار بعدی پیشنهادی از `07_TASKS/NEXT-ACTIONS.md`: گام ۴ (آژانس خودت به‌عنوان مشتری صفر — واردکردن دادهٔ واقعی) یا گام ۳ (پشتیبان‌گیری خودکار).

---

# وظیفهٔ قبلی

## شناسه
TASK-016

## عنوان
ورود با کد پیامکی و بازیابی رمز با پیامک — فاز A، B و C

## وضعیت
**Done — مستقر روی https://failyar.ir با `SMS_OTP_ENABLED=false`**
> ۴۷۲ تست / ۱۷۸۱ assert، EXIT=0. PASS دور ۱ پس از رفع یافتهٔ بحرانی F1 (تصاحب حساب با تعویض شماره بعد از تأیید کد). گزارش: `07_TASKS/REVIEW-TASK-016.md`؛ پلن: `07_TASKS/PLAN-TASK-016.md`.

## هدف
کاربر آژانس بدون رمز، با کد یکبارمصرف پیامکی وارد شود؛ و اگر رمز را فراموش کرد، با همان پیامک رمز تازه بگذارد. لینک مردهٔ «رمز عبور را فراموش کرده‌اید؟» زنده شود.

## نکتهٔ باز
خارج‌کردن حساب sms.ir از سندباکس (کار بیرونی) تا پیامک واقعی برسد؛ بعد `SMS_OTP_ENABLED=true` و آزمون جریان کامل «کد → رمز تازه» روی سرور. تا آن موقع صفحه‌های ورود و بازیابی پیام «فعلاً فعال نیست» می‌دهند.

---

# وظیفهٔ ماقبل

## شناسه
TASK-015

## عنوان
نشست ۲۴ ساعته و «خروج از همهٔ دستگاه‌ها»

## وضعیت
**Done — مستقر و زنده روی https://failyar.ir**
> ۳۹۳ تست / ۱۳۷۸ assert، EXIT=0. روی سرور واقعی: هر سه کوکی secure+httponly با عمر دقیقاً ۲۴ ساعت؛ کلیک واقعی روی «خروج از همهٔ دستگاه‌ها» → دیالوگ → `/login` با پیام موفقیت.

## هدف
کاربری که یک بار وارد شد، در طول شیفت کاری از پنل بیرون نیفتد؛ و در عین حال بتواند با یک دکمه همهٔ دستگاه‌های واردشده را بیرون بیندازد.
