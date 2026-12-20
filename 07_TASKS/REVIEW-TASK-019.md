# گزارش بازبینی — TASK-019: تطبیق معکوس، امتیازدهی و نشان «ملک تازه»

> تاریخ: ۲۰۲۶-۱۲-۲۰ · بازبین: crm-lead (خودآزمایی با شاهد اجرای واقعی) · دور: ۱
> نتیجهٔ نهایی: **PASS** — بدون یافتهٔ بازپس‌گیرنده
> مبنا: `07_TASKS/PLAN-TASK-019.md` (۱۸ معیار)، `02_ARCHITECTURE/DECISIONS.md` (تصمیم ۴۰، ۳۹، ۱۵)، تصمیم تازهٔ ۵۶

---

## ۱. دامنهٔ بازبینی

- `app/Support/DemandMatching.php` — `score()`/`evaluate()`/`isFresh()`، ثابت `FRESH_DAYS = 7`، جدول وزن‌ها، باندهای امتیاز، `counts()` با پارامتر `connectedIds`، `summarize()` با یک کوئری اتصال‌ها
- `app/Support/PropertyMatching.php` (جدید) — نامزدهای معکوس، ساخت کارت، شمارش، فیلترهای هم‌پوشانی بازه
- `app/Http/Controllers/PropertyMatchingController.php` (جدید) — `show` با فیلتر و صفحه‌بندی ۲۴تایی
- `app/Http/Controllers/DemandMatchingController.php` — امتیاز و تازگی روی کارت‌ها، مرتب‌سازی امتیاز نزولی، پاس‌دادن `connectedIds` به `counts()`
- `app/Http/Controllers/PropertyController.php` — `matchingSummary` برای کارت کناری
- `app/Policies/PropertyPolicy.php` — `matching()`
- `app/Models/Property.php` — رابطهٔ `matches()`
- `routes/web.php` — `GET /properties/{property}/matching` با نام `properties.matching`
- ویوها: `properties/matching.blade.php`، `properties/partials/_demand_match_card.blade.php` (جدید)، `properties/show.blade.php`، `demands/matching.blade.php`، `matching/index.blade.php`
- `public/css/app.css` — کلاس‌های `match-score`، `match-fresh-badge`، `match-card__client`، `side-card__fresh`، `overview-stat--fresh`
- آزمون‌ها: `tests/Unit/DemandMatchingScoreTest.php` (۱۱)، `tests/Feature/Properties/PropertyMatchingTest.php` (۱۴)

---

## ۲. شاهد آزمون (همه اجراشده، خروج واقعی)

```
php artisan test
{"tool":"phpunit","result":"passed","tests":553,"passed":553,"assertions":2063,"duration_ms":19598}

php artisan test tests/Feature/Properties/PropertyMatchingTest.php
{"tool":"phpunit","result":"passed","tests":14,"passed":14,"assertions":58,"duration_ms":705}

php artisan test tests/Unit/DemandMatchingScoreTest.php tests/Feature/Demands/DemandMatchingTest.php
{"tool":"phpunit","result":"passed","tests":23,"passed":23,"assertions":58,"duration_ms":1445}

vendor/bin/pint --test <۱۱ فایل تغییرکرده>
{"tool":"pint","result":"passed"}
```

پایهٔ TASK-018: ۵۲۸ تست / ۱۹۸۴ assert. اکنون ۵۵۳ / ۲۰۶۳ — **۲۵ آزمون تازه** (۱۱ واحد + ۱۴ ویژگی)، هیچ آزمون موجودی حذف یا تضعیف نشد.

**یافتهٔ آزمون در میانهٔ کار:** آزمون `test_reverse_page_lists_only_active_demands...` با خطای `NOT NULL constraint failed: customers.agency_id` شکست خورد، چون factory تقاضای آژانس دیگر مشتری بدون آژانس می‌ساخت؛ با `customer_id` صریح همان آژانس اصلاح شد. آزمون تازگی هم به‌دلیل mutating نشدن `created_at` در حافظه (بدون `save()`) شکست می‌خورد و با ثبت timestamp در زمان ساخت اصلاح شد. **یافتهٔ محصولی واقعی:** شمارش «تازه» در صفحهٔ تقاضا با `counts($demand, $candidates)` بدون `connectedIds` حساب می‌شد و پس از اتصال یک واحد بالاتر می‌ماند؛ پارامتر در کنترلر جابه‌جا شد.

---

## ۳. معیارهای پذیرش

| # | معیار | نتیجه | شاهد |
|---|---|---|---|
| ۱ | دکمهٔ زندهٔ «تطبیق با تقاضا» و شمارش واقعی کارت کناری | ✅ | `test_property_detail_side_card_shows_real_counts_and_live_link`؛ مرورگر: «۳ تقاضای سازگار از ۳ تقاضای هم‌بخش» + «۲ تقاضا این ملک را تازه می‌بیند» |
| ۲ | فقط تقاضای فعال همان آژانس/بخش/نوع معامله | ✅ | `test_reverse_page_lists_only_active_demands_of_same_agency_section_and_deal` |
| ۳ | نتیجهٔ یک جفت در دو جهت یکسان | ✅ | `test_same_pair_yields_same_status_and_score_in_both_directions` (همان `evaluate()`) |
| ۴ | هر کارت امتیاز ۰–۱۰۰ + دلیل سه‌وضعیتی | ✅ | `.match-score` + `.match-card__reason`؛ مرورگر: پیل ۹۴/۸۸/۷۸ با دلیل فارسی |
| ۵ | تقاضای بدون بازه = ۲۵ و زیر نامشخص‌های واقعی | ✅ | `test_demand_without_any_range_scores_25` (واحد) |
| ۶ | داخل بازهٔ یکسان، ارزان‌تر امتیاز بالاتر | ✅ | `test_cheaper_property_scores_higher_within_same_range` + `test_rent_floor_is_100_and_cap_81` |
| ۷ | ترتیب نزولی امتیاز؛ تناقض وضعیت/امتیاز ممکن نیست | ✅ | باندهای ۲۴/۲۵–۶۹/۷۰–۱۰۰ + `test_results_are_ordered_by_score_descending` + `test_status_and_score_never_contradict` |
| ۸ | ملک تازه (بعد از تقاضا، ۷ روز، بدون اتصال) نشان می‌گیرد | ✅ | `test_fresh_badge_appears_for_newer_property_and_hides_when_connected`؛ مرورگر: نشان «ملک تازه» روی کارت‌ها |
| ۹ | ملک قبل از تقاضا/قدیمی‌تر از ۷ روز/متصل‌شده نشان نمی‌گیرد | ✅ | `test_fresh_badge_is_absent_for_older_property_and_for_property_older_than_window`؛ مرورگر: شمارش تازه ۳ → ۲ پس از اتصال |
| ۱۰ | شمارش «ملک تازه» در نمای کلی `/matching` | ✅ | `test_overview_shows_fresh_count_next_to_three_way_stats` |
| ۱۱ | اتصال از جهت معکوس با `agency_id` و `connected_by_user_id` | ✅ | `test_connect_from_reverse_page_creates_match_with_agency_and_user`؛ مرورگر: اتصال واقعی، فرم به DELETE تبدیل شد |
| ۱۲ | رد اتصال تکراری/بسته/آرشیو/ناسازگار از جهت معکوس | ✅ | `test_reverse_page_connect_rejects_duplicate_closed_archived_and_mismatch` |
| ۱۳ | تقاضای آژانس دیگر دیده/شمرده نمی‌شود | ✅ | `test_other_agency_demand_is_invisible_and_other_agency_property_is_not_found` |
| ۱۴ | ملک آژانس دیگر ۴۰۴ | ✅ | همان آزمون |
| ۱۵ | مشاور ACCESS_OWN فقط تقاضای خودش | ✅ | `test_agent_with_own_scope_sees_only_own_demands` |
| ۱۶ | مهمان → `/login` | ✅ | `test_guest_is_redirected_to_login` |
| ۱۷ | کل مجموعه سبز، بدون تضعیف | ✅ | ۵۵۳ / ۲۰۶۳، EXIT=0 |
| ۱۸ | مرورگر واقعی ۱۴۴۰/۳۹۰ بدون سرریز/خطا + اتصال واقعی | ✅ | ۲۴ بررسی PASS، بخش ۴ |

---

## ۴. شاهد مرورگر واقعی (Chrome 159 headless + CDP، دادهٔ نمونه روی کپی `database.sqlite`)

```
PASS login redirects to dashboard — /dashboard
PASS detail: side card title present
PASS detail: fresh line present
PASS detail: no stale "پس از فعال‌شدن" text
PASS detail: link to reverse matching
PASS detail 1440: no horizontal overflow — {"scroll":1425,"inner":1440}
PASS detail: counts line present — 3 تقاضای سازگار از 3 تقاضای هم
PASS detail: total candidates >= 1
PASS reverse page reached — /properties/9/matching
PASS reverse: candidates counted
PASS reverse: fresh legend present — fresh=2
PASS reverse: demand card shows score pill
PASS reverse: at least one "اتصال به تقاضا" button
PASS reverse: no stale text
PASS reverse 1440: no horizontal overflow — {"scroll":1440,"inner":1440}
PASS reverse: connect button found — url=/properties/9/matching n=2
PASS reverse: connect form targets demand/property — http://127.0.0.1:8010/demands/10/matching/9
PASS after connect: fresh count decreased by 1 — before=2 after=1
PASS after connect: clicked card now disconnect form (DELETE)
PASS after connect: connected card shows disconnect
PASS reverse 390: no horizontal overflow — {"scroll":390,"inner":390}
PASS detail 390: no horizontal overflow — {"scroll":390,"inner":390}
PASS detail 390: side card link visible
PASS no console errors
---
24 passed, 0 failed
```

دادهٔ آزمون روی کپی `/tmp/crm-019-browser.sqlite` ساخته شد تا `database/database.sqlite` دست‌نخورده بماند (هم‌الگوی TASK-018). یک ملک فروش ۴ میلیاردی ۱۱۰ متری و سه تقاضای سازگار با تاریخ‌های متفاوت.

---

## ۵. نکات باز و محدودیت‌ها

1. **مرکز اعلان ساخته نشد** — طبق تصمیم تأییدشده، در این وظیفه فقط نشان/شمارش درون‌برنامه‌ای آمد. زنگ سرصفحه هنوز غیرفعال است و جدول `notifications` وجود ندارد؛ وظیفهٔ جدا.
2. **نشان «تقاضای تازه» در جهت معکوس** از همان قاعدهٔ `isFresh()` استفاده می‌کند اما برعکس: ملک جدید برای تقاضای قدیمی. متن نشان در جهت معکوس «ملک تازه» است (نه «تقاضای تازه») تا از دید مشاور درست باشد.
3. **پنجرهٔ ۷ روز** ثابت نام‌دار `FRESH_DAYS` است؛ تغییرش یک‌جا انجام می‌شود.
4. **امتیاز ذخیره نمی‌شود** — هم‌راستا با تصمیم ۴۰؛ هر تغییر قیمت/متراژ بی‌درنگ در امتیاز دیده می‌شود.
5. **سقف ۲۰۰ نامزد** در جهت معکوس پیش از صفحه‌بندی، هم‌الگوی نمای کلی؛ برای آژانس‌های بزرگ‌تر باید به کوئری صفحه‌بندی‌شده منتقل شود.
