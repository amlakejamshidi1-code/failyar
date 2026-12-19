# Review Report — TASK-017: بازگردانی مشتری و تقاضا از رابط کاربری

> تاریخ: ۲۰۲۶-۱۲-۱۸ · بازبین: crm-reviewer + crm-security-reviewer (نشست بازبینی هماهنگ‌کننده) · دور: ۱
> نتیجهٔ نهایی: **PASS** — پس از اصلاح یافتهٔ F1 در همین دور
> مبنا: `07_TASKS/PLAN-TASK-017.md` (۱۲ معیار)، `02_ARCHITECTURE/DECISIONS.md` (تصمیم ۵۴)، `06_QUALITY/SECURITY.md`

---

## ۱. دامنهٔ بازبینی

- `app/Support/CustomerFilters.php`، `app/Support/DemandFilters.php` — پرچم `showArchived`
- `app/Http/Controllers/CustomerController.php` — شاخهٔ `withTrashed` در `index`، متد `restore`
- `app/Http/Controllers/DemandController.php` — همان + بارگذاری `customer` با `withTrashed`
- `routes/web.php` — دو روت `PATCH .../restore` با `withTrashed()`
- `resources/views/customers/index.blade.php`، `customers/show.blade.php`، `demands/index.blade.php`، `demands/partials/_card.blade.php`
- `public/css/app.css` — دو کلاس حالت آرشیو (فقط افزودن؛ ۵۹۰۷ → ۵۹۲۴ خط، بدون کوتاه‌شدن)
- `tests/Unit/{CustomerFiltersTest,DemandFiltersTest}.php`، `tests/Feature/Customers/CustomerRestoreTest.php`، `tests/Feature/Demands/DemandRestoreTest.php`

---

## ۲. یافته‌ها

| کد | شدت | وضعیت | فایل:خط | یافته |
|---|---|---|---|---|
| F1 | **بالا** | اصلاح‌شده و آزمون‌قفل‌شده | `demands/partials/_card.blade.php:23-34`، `DemandController.php:30-38` | تقاضای **فعال** با مشتریِ **آرشیوشده**، لینکی به صفحهٔ `customers.show` می‌داد که برای رکورد آرشیوشده ۴۰۴ است؛ نام مشتری هم به‌خاطر اسکوپ soft-delete روی رابطه، «مشتری نامشخص» می‌شد |
| F2 | کم | **رد شد** — یافتهٔ نادرست | — | گزارش شد که فرم‌های بازگردانی `data-confirm` ندارند؛ بررسی خط‌به‌خط نشان داد هر سه فرم دارند (`customers/index.blade.php:156,220`، `demands/partials/_card.blade.php:72`) |
| F3 | کم | پذیرفته‌شده | `tests/Unit/CustomerFiltersTest.php` | این فایل از پیش از این وظیفه هم `pint --test` را رد می‌کند (`new_with_parentheses`، `php_unit_method_casing`، `single_blank_line_at_eof`)؛ با `git stash` روی HEAD تأیید شد. خارج از محدودهٔ این وظیفه، ثبت شد |

### F1 — لینک مرده و نام «نامشخص» برای تقاضای فعال با مشتری آرشیوشده (بالا)

**سناریوی بازتولید (واقعاً اجرا شد):**

۱. مشتری «مشتری آرشیو با تقاضای فعال» ساخته شد، تقاضای فعال به او وصل شد.
۲. فقط مشتری `delete()` شد؛ تقاضا فعال ماند.
۳. `Customer::query()->visibleTo($user)->find($id)` → **NO** — یعنی صفحهٔ `customers.show` برای او ۴۰۴ است.
۴. در فهرست تقاضاها، کارت تقاضای فعال لینک `href="/customers/{id}"` داشت و نام «مشتری نامشخص» رندر می‌شد.

**علت ریشه‌ای:** رابطهٔ `$demand->customer` اسکوپ `SoftDeletes` را رعایت می‌کند، پس مشتری آرشیوشده `null` برمی‌گشت؛ و ویو بدون بررسی وضعیت مشتری، لینک `customers.show` می‌ساخت که با binding معمولی ۴۰۴ می‌دهد. این ایراد از پیش از این وظیفه وجود داشت، ولی در همان کارتی بود که این وظیفه بازنویسی کرد، پس در همین دور بسته شد.

**اصلاح:**

- `DemandController::index` رابطهٔ `customer` را همیشه با `withTrashed()` بارگذاری می‌کند (اسکوپ آژانس سرجایش می‌ماند). نام مشتری دیگر «نامشخص» نمی‌شود.
- ویو کارت، لینک را فقط برای مشتریِ فعال می‌سازد؛ برای مشتری آرشیوشده یا ناموجود، نام بی‌لینک رندر می‌شود.

**اثبات پس از اصلاح (مرورگر واقعی، Chrome headless + CDP، ۱۴۴۰):**

```
{"found":true,"deadLink":null,"text":"مشتری آزمایش بازگردانی"}
```

**آزمون قفل‌کننده:** `test_active_demand_with_archived_customer_shows_name_without_dead_link` — نام را می‌بیند، «مشتری نامشخص» را نمی‌بیند، و `href` دقیق صفحهٔ مشتری را نمی‌بیند.

---

## ۳. معیارهای پذیرش

| # | معیار | نتیجه | شاهد |
|---|---|---|---|
| ۱ | مدیر آژانس از `?archived=1` بازگردانی می‌کند و رکورد به فهرست پیش‌فرض برمی‌گردد | ✅ | `test_manager_can_restore_archived_customer` / `test_manager_can_restore_archived_demand`؛ مرورگر واقعی: کلیک روی فرم `customers/6/restore` → فلش «مشتری … بازگردانی شد»، `deleted_at` در DB برابر NULL |
| ۲ | مشاور مالک رکورد بازگردانی می‌کند | ✅ | `test_agent_owner_can_restore_own_customer` / `..._own_demand` |
| ۳ | مشاور هم‌آژانس بدون مالکیت ۴۰۳ می‌گیرد و `deleted_at` دست‌نخورده | ✅ | `test_agent_with_agency_scope_but_no_ownership_gets_403` (هر دو) + `assertSoftDeleted` |
| ۴ | آژانس دیگر ۴۰۴ می‌گیرد و رکورد آرشیو می‌ماند | ✅ | `test_customer_of_another_agency_returns_404_and_stays_archived` / `test_demand_of_another_agency_...` |
| ۵ | مهمان به `/login` می‌رود | ✅ | `test_guest_is_redirected_to_login` (هر دو) |
| ۶ | بازگردانی رکورد فعال idempotent با پیام روشن | ✅ | `test_restoring_an_active_customer_is_idempotent` / `..._demand_is_idempotent` |
| ۷ | شمارهٔ مشتری بازیابی‌شده قفل می‌ماند (پیش و پس) | ✅ | `test_phone_of_restored_customer_stays_locked` — هر دو `POST` خطای `phone` می‌دهند، `withTrashed()->count() == 1` |
| ۸ | فهرست پیش‌فرض آرشیوشده ندارد؛ چیپ رندر و حذف‌شدنی است | ✅ | `test_archived_customer_is_hidden_by_default_and_visible_with_filter`، `test_archived_chip_links_back_to_plain_list`؛ آزمون واحد `without('archived')` |
| ۹ | همان مجموعه برای تقاضا؛ کارت آرشیوشده فقط بازگردانی | ✅ | `test_archived_demand_is_hidden_by_default_...`، `test_archived_card_shows_only_restore_action` (عدم رندر «مشاهده تطبیق»، `demands.edit`، `demands.matching`) |
| ۱۰ | پیام صفحهٔ جزئیات مشتری صادق شد | ✅ | `customers/show.blade.php:21` — «به آرشیو منتقل می‌شود … قابل بازگردانی است» |
| ۱۱ | مجموعهٔ کامل سبز؛ هیچ آزمونی تضعیف یا حذف نشد | ✅ | `php artisan test` → **۵۰۳ تست / ۱۸۸۸ assert**، EXIT=0 (پایه ۴۷۲/۱۷۸۱) |
| ۱۲ | بررسی مرورگر واقعی ۱۴۴۰ و ۳۹۰ بدون سرریز و خطای کنسول | ✅ | CDP: چهار صفحه، `overflow:false`، `consoleErrors:[]`، نشان/دکمه/چیپ هر چهار حالت دیده شد |

---

## ۴. شاهد آزمون

```
php artisan test
{"tool":"phpunit","result":"passed","tests":503,"passed":503,"assertions":1888,"duration_ms":18263}
```

پیش از این وظیفه: ۴۷۲ تست / ۱۷۸۱ assert. اکنون ۵۰۳ / ۱۸۸۸ — **۳۱ آزمون تازه**، هیچ آزمونی حذف یا نادیده گرفته نشد.

```
php artisan route:list --path=customers   → PATCH customers/{customer}/restore customers.restore
php artisan route:list --path=demands     → PATCH demands/{demand}/restore     demands.restore
```

بررسی مرورگر (Chrome headless، CDP، دادهٔ آزمایشی لوکال):

```
1440x900 /customers?archived=1 -> overflow:false hasArchivedBadge:true hasRestore:true hasChip:true consoleErrors:[]
1440x900 /demands?archived=1   -> overflow:false hasArchivedBadge:true hasRestore:true hasChip:true consoleErrors:[]
390x844  /customers?archived=1 -> overflow:false hasArchivedBadge:true hasRestore:true hasChip:true consoleErrors:[]
390x844  /demands?archived=1   -> overflow:false hasArchivedBadge:true hasRestore:true hasChip:true consoleErrors:[]
```

کلیک واقعی روی دکمهٔ بازگردانی (دسکتاپ، مشتری): فرم `customers/6/restore` ارسال شد → `302` به `/customers`، فلش «مشتری «…» بازگردانی شد.»، رکورد در فهرست پیش‌فرض دیده شد.
کلیک واقعی (موبایل ۳۹۰، تقاضا): فرم `demands/4/restore` → فلش «تقاضا بازگردانی شد.».
بازبینی دیتابیس پس از کلیک: `customer 6 deleted_at=NULL`، `demand 4 deleted_at=NULL`.

---

## ۵. پاسخ به پرسش‌های امنیتی

| پرسش | پاسخ |
|---|---|
| بازگردانی رکورد آژانس دیگر ممکن است؟ | **نه.** `withTrashed()` فقط اسکوپ soft-delete را برمی‌دارد؛ اسکوپ `BelongsToAgency` و `visibleTo` روی binding می‌مانند → ۴۰۴، بدون افشای وجود رکورد |
| مشاور آژانس‌گستر بدون مالکیت؟ | **۴۰۳** (Policy `restore` = `canManage`)؛ `deleted_at` دست‌نخورده |
| `show` برای رکورد آرشیوشده باز شد؟ | **نه.** `show` دست‌نخورده ماند؛ دکمهٔ بازگردانی در فهرست است |
| `agency_id` از ورودی گرفته می‌شود؟ | **نه.** هیچ‌جای کد تازه `agency_id` از request خوانده نمی‌شود |
| IDOR / mass-assignment تازه؟ | **نه.** روت‌ها فقط `{customer}`/`{demand}` می‌گیرند و binding اسکوپ‌شده است |
| دکمهٔ مرده روی کارت آرشیوشده؟ | **نه.** شرط `trashed()` همهٔ مسیرهای تطبیق/ویرایش/بستن/حذف را حذف می‌کند؛ آزمون رندر دارد |

---

## ۶. موارد خارج از محدوده (ثبت‌شده، اصلاح‌نشده)

- **F3:** `tests/Unit/CustomerFiltersTest.php` از پیش از این وظیفه `pint --test` را رد می‌کند. فایل‌های تازهٔ این وظیفه Pint را پاس می‌کنند.
- `pint --test` روی کل پروژه به‌خاطر پوشهٔ جاماندهٔ `vendor.incomplete-20261210` خطا می‌دهد (`random_api_migration` unknown rule). اجرای نقطه‌ای روی فایل‌های این وظیفه استفاده شد.
- حذف دائمی (`forceDelete`) همچنان فقط ابزار مدیر است و در UI نیست — خارج از محدودهٔ این وظیفه، طبق پلن.
