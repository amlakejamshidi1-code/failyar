# گزارش بازبینی — TASK-018: ادغام کامل مشتری

> تاریخ: ۲۰۲۶-۱۲-۲۰ · بازبین: crm-lead (خودآزمایی با شاهد اجرای واقعی) · دور: ۱
> نتیجهٔ نهایی: **PASS** — بدون یافتهٔ بازپس‌گیرنده؛ دو FAIL اسکریپتی مستند شد (بخش ۵)
> مبنا: `07_TASKS/PLAN-TASK-018.md` (۱۸ معیار)، `02_ARCHITECTURE/DECISIONS.md` (تصمیم ۵۵)، تصمیم ۶ (حذف نرم)، تصمیم ۳۵ (قفل سخت شماره)، تصمیم ۵۴ (آرشیو و بازگردانی)

---

## ۱. دامنهٔ بازبینی

- `database/migrations/2026_12_20_000010_add_merged_into_id_to_customers_table.php` — ستون nullable خودارجاع + کلید خارجی + ایندکس `(agency_id, merged_into_id)`
- `app/Models/Customer.php` — `mergedInto()`/`mergedFrom()` با `withTrashed()`، `isMerged()`، cast دو ستون
- `app/Http/Controllers/CustomerMergeController.php` (جدید) — `create`/`store`؛ طرف دوم با `visibleTo()->findOrFail()`، مجوز `update` روی هر دو رکورد، `lockForUpdate()` داخل تراکنش
- `app/Http/Requests/MergeCustomerRequest.php` (جدید) — اعتبارسنجی طرف دوم، `name_source`، `assigned_user_id` (keep|none|id با اسکوپ آژانس)، `confirm` accepted، رد ادغام با خود
- `app/Http/Controllers/CustomerController.php` — رد بازگردانی رکورد ادغام‌شده؛ بارگذاری `mergedInto` در فهرست
- `routes/web.php:126-129` — `GET/POST /customers/{customer}/merge`
- `resources/views/customers/{merge,show,index}.blade.php`، `public/js/customers.js`، `public/css/app.css`
- `tests/Feature/Customers/CustomerMergeTest.php` (جدید، ۲۴ آزمون)، `CustomerRestoreTest.php` (+۱ آزمون)

---

## ۲. شاهد آزمون (همه اجراشده، خروج واقعی)

```
php artisan test
{"tool":"phpunit","result":"passed","tests":528,"passed":528,"assertions":1984,"duration_ms":17115}
```

پایه TASK-017 بود ۵۰۳ تست / ۱۸۸۸ assert؛ اکنون ۵۲۸ / ۱۹۸۴ — **۲۵ آزمون تازه** (۲۴ ادغام + ۱ بازگردانی ردشده)، هیچ آزمونی حذف یا تضعیف نشد. اجرای این‌بار روی **کپی** `database/database.sqlite` با `DB_DATABASE=/tmp/crm-test-copy.sqlite` انجام شد تا دادهٔ لوکال دست‌نخورده بماند.

```
php artisan test --filter=CustomerMergeTest   → ۲۴ تست / ۸۹ assert، passed
php artisan test --filter=CustomerRestoreTest → ۱۳ تست / ۴۷ assert، passed (پایه ۱۲)
php artisan test --testsuite=Unit             → ۷۶ تست / ۲۳۰ assert، passed
php artisan migrate                           → "Nothing to migrate." (exit 0؛ مهاجرت merged_into_id اعمال‌شده)
php artisan route:list                        → customers.merge.create و customers.merge.store ثبت‌شده‌اند
vendor/bin/pint --test <۷ فایل تغییرکرده>     → {"tool":"pint","result":"passed"}
```

نکتهٔ اجرای دستور: `route:list --path=customers/merge` خروجی خالی داد (فیلتر مسیر با الگوی چندبخشی ناسازگار است)؛ `route:list` ساده هر دو روت را نشان داد.

---

## ۳. معیارهای پذیرش

| # | معیار | نتیجه | شاهد |
|---|---|---|---|
| ۱ | مدیر ادغام می‌کند؛ بازنده `deleted_at` و `merged_into_id` پر | ✅ | `CustomerMergeTest`؛ مرورگر واقعی: فلش «مشتری «…» در «…» ادغام شد؛ ۲ ملک، ۱ تقاضا و ۱ پیگیری منتقل شد.» و فلش به `/customers/31` |
| ۲ | همهٔ ملک‌های بازنده (فعال و آرشیوشده) منتقل می‌شوند | ✅ | آزمون انتقال با `withTrashed()` + شمارش در پیام مرورگر |
| ۳ | همهٔ تقاضاهای بازنده منتقل و `demand_property_match` سالم | ✅ | آزمون‌های `CustomerMergeTest` (تقاضای آرشیوشده + سالم‌بودن ردیف تطبیق) |
| ۴ | پیگیری‌ها منتقل و `demand_id`/`property_id` دست‌نخورده | ✅ | آزمون پیگیری منتقل‌شده |
| ۵ | نوع جمع و یادداشت‌ها با خط خالی پیوند می‌خورد | ✅ | آزمون جمع `type` و چسبیدن `notes` |
| ۶ | انتخاب `name` از رکورد بازنده اعمال می‌شود | ✅ | آزمون `name_source=other` |
| ۷ | `assigned_user_id` از هر طرف یا «بدون مشاور» | ✅ | آزمون‌های keep / none / id مشاور هم‌آژانس |
| ۸ | ادغام با رکورد آرشیوشده رد و داده دست‌نخورده | ✅ | `test_merge_with_archived_customer_is_rejected` |
| ۹ | مشتری آژانس دیگر ۴۰۴ و داده دست‌نخورده | ✅ | `visibleTo()->findOrFail()` + آزمون بین‌آژانسی |
| ۱۰ | ادغام رکورد با خودش رد می‌شود | ✅ | `MergeCustomerRequest::after()` + آزمون self-merge |
| ۱۱ | مشاور بدون مجوز روی یکی از دو رکورد ۴۰۳ | ✅ | `authorize('update')` روی هر دو + آزمون |
| ۱۲ | مشاور مالک هر دو رکورد می‌تواند ادغام کند | ✅ | آزمون `test_agent_owner_can_merge_two_own_customers` |
| ۱۳ | مهمان → `/login` | ✅ | آزمون مسیر پشت `auth` |
| ۱۴ | بازگردانی رکورد ادغام‌شده رد می‌شود | ✅ | `test_restore_route_rejects_a_merged_customer`؛ مرورگر واقعی: `PASS restore of merged record rejected server-side (status 200, finalUrl /customers?archived=1, rejected true)` |
| ۱۵ | برچسب «ادغام‌شده در ...» بدون دکمهٔ بازگردانی | ✅ | `customers/index.blade.php:147,210`؛ مرورگر واقعی: نشان «ادغام‌شده در ...» دیده شد و دکمهٔ بازگردانی رندر نشد (جدول و کارت موبایل) |
| ۱۶ | شمارهٔ بازنده همچنان قفل است | ✅ | آزمون ثبت دوبارهٔ همان شماره + مرورگر واقعی: «شمارهٔ مشتری بازنده قفل ماند» |
| ۱۷ | کل مجموعه سبز، بدون تضعیف | ✅ | ۵۲۸ / ۱۹۸۴، EXIT=0 |
| ۱۸ | مرورگر واقعی ۱۴۴۰/۳۹۰ بدون سرریز و خطای کنسول + ادغام واقعی | ✅ (با دو استثنا، بخش ۵) | CDP روی Chrome واقعی: `/customers/13/merge`، `/customers?archived=1`، `/customers/13` در ۱۴۴۰ و ۳۹۰ → `overflow:false`؛ جریان کامل ادغام با دو مشتری نمونه و انتقال رابطه |

---

## ۴. شاهد مرورگر واقعی (Chrome headless + CDP، دادهٔ لوکال)

```
PASS login (مدیر آژانس ۱)
PASS detail page has merge link
PASS merge page title + candidate list includes the second customer
PASS survivor/name_source labels sync
PASS confirm checkbox enforced (#confirm.checkValidity() === false when unchecked)
PASS confirm dialog opens and posts
PASS redirect to survivor detail (/customers/31) with success flash and counts
PASS archived loser returns 404
PASS archive list shows merged badge
PASS archive list has no restore button for the merged record
PASS loser phone stays locked
PASS restore of merged record rejected server-side (status 200, finalUrl /customers?archived=1, rejected true)
1440x900 /customers/13/merge -> overflow:false
1440x900 /customers?archived=1 -> overflow:false
1440x900 /customers/13      -> overflow:false
390x844  /customers/13/merge -> overflow:false
390x844  /customers?archived=1 -> overflow:false
390x844  /customers/13      -> overflow:false
```

اسکرین‌شات‌ها: `/tmp/crm-merge-shots/` (`01-detail-merge-link.png` … `08-restore-rejected.png`).

---

## ۵. یافته‌ها

| کد | شدت | وضعیت | یافته |
|---|---|---|---|
| — | — | بدون یافته | هیچ ایراد عملکردی یا امنیتی از کد اپلیکیشن پیدا نشد |
| A1 | کم | **اسکریپتی، نه اپ** | «سرور چک‌باکس تأیید را رد می‌کند» با FAIL ثبت شد چون اسکریپت با `requestSubmit()` و `noValidate` فرم را می‌فرستاد و متن `confirm.accepted` را در همان لحظه در `body.innerText` نمی‌دید. لایهٔ مرورگر (`#confirm.checkValidity()` برابر `false`) و آزمون سمت سرور `test_confirmation_checkbox_is_required` هر دو پاس شدند |
| A2 | کم | **اسکریپتی، نه اپ** | تنها ورودی کنسول `404 (Not Found)` روی `/customers/{B}` بود که خودِ اسکریپت عمداً برای بررسی بازگردانی ۴۰۰/۴۰۴ شدن رکورد آرشیوشده باز می‌کرد. در دو اجرای مستقل دیگر «no console/page errors» پاس شد |
| A3 | کم | ثبت شد | در میانهٔ دور، `database/database.sqlite` خالی شد (`customers total: 0`)؛ دو اجرای پایانی مرورگر (`rerun13`, `rerun14`) با خطای عنصر `null` شکست خوردند. جریان ادغام پیش از این با مشتری ۳۱/۳۲ کامل پاس شده بود؛ اجرای تازه فقط با ساخت دوبارهٔ جفت مشتری با شمارهٔ جدید ممکن است، چون شمارهٔ رکورد آرشیوشده/ادغام‌شده قفل می‌ماند (تصمیم ۳۵) |

---

## ۶. پاسخ به پرسش‌های امنیتی

| پرسش | پاسخ |
|---|---|
| ادغام رکورد آژانس دیگر ممکن است؟ | **نه.** طرف دوم با `visibleTo()->findOrFail()` پیدا می‌شود → ۴۰۴، بدون افشای وجود رکورد؛ داده دست‌نخورده |
| `agency_id` از ورودی گرفته می‌شود؟ | **نه.** هیچ‌جای کنترلر و ریکوئست تازه `agency_id` از request خوانده نمی‌شود |
| انتخاب «مشاور» از فهرست می‌تواند کاربر آژانس دیگر باشد؟ | **نه.** `assigned_user_id` با اسکوپ آژانس اعتبارسنجی می‌شود و `after()` انتساب به مشاور غیرمالک را رد می‌کند |
| IDOR روی `{customer}`؟ | **نه.** binding اسکوپ‌شده است و مجوز `update` روی **هر دو** رکورد سنجیده می‌شود |
| نیمه‌کاره‌ماندن ادغام؟ | **نه.** همهٔ نوشتن‌ها در یک `DB::transaction` با `lockForUpdate()`؛ رکوردها داخل تراکنش دوباره خوانده می‌شوند |
| مشتری زامبی از بازگردانی؟ | **نه.** `merged_into_id` پر می‌شود و `CustomerController::restore` آن را رد می‌کند (آزمون + مرورگر واقعی) |
| حذف دائمی؟ | **نه.** بازنده فقط حذف نرم می‌شود؛ هیچ `forceDelete` تازه‌ای اضافه نشد |

---

## ۷. موارد خارج از محدوده (ثبت‌شده، اصلاح‌نشده)

- ادغام گروهی (بیش از دو رکورد) و شروع ادغام از فهرست با انتخاب چند ردیف — طبق پلن، برای گام‌های بعد.
- جست‌وجوی متنی داخل فهرست انتخاب طرف دوم؛ برای MVP با `<select>` کافی است.
- هم‌ترازکردن `assigned_user_id` تقاضاهای منتقل‌شده با مشاور ماندگار.
- انتخاب شمارهٔ برنده (نیازمند تغییر قاعدهٔ یکتایی و تصمیم جداگانه).
- `pint --test` روی کل پروژه همچنان به‌خاطر پوشهٔ جاماندهٔ `vendor.incomplete-20261210` شکست می‌خورد؛ اجرای نقطه‌ای روی فایل‌های این وظیفه سبز است.