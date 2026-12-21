# گزارش بازبینی — TASK-020: گام ۹ — آیتم‌های کوچک UX (۱، ۲، ۴، ۵)

> تاریخ: ۲۰۲۶-۱۲-۲۱ · بازبین: crm-lead (خودآزمایی با شاهد اجرای واقعی) · دور: ۱
> نتیجهٔ نهایی: **PASS** — بدون یافتهٔ بازپس‌گیرنده
> مبنا: `07_TASKS/PLAN-TASK-020.md` (۱۵ معیار)، `07_TASKS/NEXT-ACTIONS.md` گام ۹
> دامنهٔ تأییدشده: فقط آیتم‌های ۱، ۲، ۴، ۵. آیتم ۳ (امکانات و برچسب مشتری و تقاضا) → TASK-021 و آیتم ۶ (دلیل بستن) → TASK-022، چون هر دو migration می‌خواهند و نیازمند تأیید جداگانه‌اند.

---

## ۱. دامنهٔ بازبینی

- `app/Http/Controllers/DemandController.php` — `withCount('matches')` در `index`
- `app/Http/Controllers/CustomerController.php` — `withCount('matches')` در تب تقاضاهای `show`
- `resources/views/demands/partials/_card.blade.php` — ردیف «اتصال» فقط وقتی `matches_count > 0`؛ آرشیوشده بی‌لینک، فعال با لینک `demands.matching`
- `app/Http/Controllers/MatchingOverviewController.php` — فیلتر `compatible` بر پایهٔ `match` (نه `unknown`)
- `resources/views/matching/index.blade.php` — چک‌باکس «فقط تقاضاهای دارای ملک سازگار» + حالت خالی مخصوص فیلتر + `@push('scripts')` برای `properties.js` (بدون این push، `data-auto-submit` کار نمی‌کرد)
- `app/Support/SortOrder.php` (جدید) — `matchesSet()` و `persist()` در یک تراکنش
- `app/Http/Controllers/Settings/AmenityController.php` و `TagController.php` — متد `sort` با `authorize('reorder', ...)` و بررسی مجموعهٔ دقیق
- `routes/web.php` — `POST /settings/amenities/sort` (`settings.amenities.sort`) و `POST /settings/tags/sort` (`settings.tags.sort`)
- `resources/views/components/icon.blade.php` — آیکون `grip`
- `resources/views/settings/{amenities,tags}/index.blade.php` — `data-sortable`، `data-sort-id`، `data-sort-handle`، راهنمای کشیدن، بارگذاری `js/settings-sort.js`
- `public/js/settings-sort.js` (جدید) — drag & drop بومی HTML5؛ `dragstart` فقط از دسته؛ درج بر اساس وسط عمودی؛ `persist()` با `fetch` و توکن CSRF؛ خطا ← بازخوانی صفحه؛ آشکارسازی راهنمای کشیدن
- `resources/views/properties/partials/_tags-form.blade.php` — `<datalist>` حذف و listbox سفارشی با گزینه‌های سرور-رندرشده (برای آزمون موجود) که تا اجرای JS پنهان است
- `public/js/amenities-tags.js` — فیلتر زیررشته‌ای، حذف گزینه‌های انتخاب‌شده، ArrowUp/Down/Enter/Escape، کلیک بیرون، حفظ سقف ۱۰ و رفتار کاما/Backspace
- `public/css/app.css` — فقط افزودن: `.tag-field__combo`، `.tag-field__options`، `.settings-sort-hint`، `.settings-row__handle`، `.settings-row.is-dragging`، `.settings-list.is-saving` و `flex: 1 1 auto` روی `.settings-row__main`
- آزمون‌ها: `tests/Feature/Demands/DemandTest.php` (+۳)، `tests/Feature/Demands/DemandMatchingTest.php` (+۲)، `tests/Feature/Settings/AmenitySettingsTest.php` (+۳)، `tests/Feature/Settings/TagSettingsTest.php` (+۳)

---

## ۲. شاهد آزمون (همه اجراشده، خروج واقعی)

```
vendor/bin/pint --dirty --format agent
{"tool":"pint","result":"passed"}

php artisan test --compact
{"tool":"phpunit","result":"passed","tests":564,"passed":564,"assertions":2112,"duration_ms":26486}
EXIT=0
```

پایهٔ TASK-019: ۵۵۳ تست / ۲۰۶۳ assert. اکنون ۵۶۴ / ۲۱۱۲ — **۱۱ آزمون تازه** (۳ + ۲ + ۳ + ۳) و ۴۹ assert بیشتر؛ هیچ آزمون موجودی حذف یا تضعیف نشد.

| آزمون | چه چیزی را قفل می‌کند |
|---|---|
| `test_card_shows_connected_property_count_only_when_above_zero` | ردیف «اتصال» فقط با `matches_count > 0`؛ بدون اتصال ردیف نیست |
| `test_archived_demand_shows_connected_count_without_a_dead_link` | تقاضای آرشیوشده تعداد را بی‌لینک نشان می‌دهد (روت تطبیق `withTrashed` نیست) |
| `test_customer_detail_demand_tab_shows_connected_count` | همان کارت در تب تقاضاهای مشتری |
| `test_overview_filter_keeps_only_demands_with_a_compatible_property` | فیلتر تقاضای دارای `match` را نگه می‌دارد و تقاضای بی‌کاندید را حذف می‌کند |
| `test_overview_filter_ignores_demands_with_only_unknown_properties` | `unknown` «سازگار» نیست؛ حالت خالی فیلتر |
| `test_manager_can_save_a_dragged_sort_order` (×۲) | `ids[]` جابه‌جاشده `sort_order` را ۰..n می‌نویسد و فهرست با ترتیب تازه رندر می‌شود |
| `test_sort_rejects_incomplete_duplicate_or_foreign_ids` (×۲) | ناقص → ۴۰۴، تکراری → خطای اعتبارسنجی `ids.0`، شناسهٔ آژانس دیگر → ۴۰۴؛ ترتیب دست‌نخورده |
| `test_agents_and_guests_cannot_reorder_amenities` / `..._tags` | مشاور ۴۰۳، مهمان → `/login` |

---

## ۳. معیارهای پذیرش

| # | معیار | نتیجه | شاهد |
|---|---|---|---|
| ۱ | کارت تقاضا در `/demands` و تب مشتری تعداد اتصال را فقط وقتی > ۰ نشان می‌دهد و لینک به `demands.matching` می‌رود | ✅ | سه آزمون DemandTest؛ مرورگر: «demands list: connected count row present — ۱ ملک متصل» و «count links to matching page — href=http://127.0.0.1:8020/demands/10/matching» |
| ۲ | تقاضای آرشیوشده تعداد را بی‌لینک نشان می‌دهد | ✅ | `test_archived_demand_shows_connected_count_without_a_dead_link` (`_card.blade.php:71–82`) |
| ۳ | شمارش با `withCount` و بدون کوئری اضافه | ✅ | `DemandController::index` و `CustomerController::show` هر دو `->withCount('matches')` دارند؛ `_card.blade.php` فقط `$demand->matches_count` می‌خواند |
| ۴ | چک‌باکس «فقط تقاضاهای دارای ملک سازگار» نتایج را به تقاضاهای با حداقل یک `match` محدود می‌کند | ✅ | دو آزمون DemandMatchingTest؛ مرورگر: «checking filter navigates with compatible=1» + «filtered keeps compatible demand» + «filtered drops demand without match» |
| ۵ | با فیلتر فعال و بدون نتیجه، پیام حالت خالی مخصوص فیلتر | ✅ | `test_overview_filter_ignores_demands_with_only_unknown_properties` («تقاضایی با ملک سازگار پیدا نشد.» + «برداشتن فیلتر») |
| ۶ | فیلتر با جداسازی آژانس و دامنهٔ دسترسی مشاور تعارض ندارد | ✅ | همان `visibleTo($user)` پیش از `summarize()`؛ فیلتر فقط روی مجموعهٔ دیده‌شده اعمال می‌شود |
| ۷ | کشیدن ردیف در تنظیمات ترتیب را ذخیره می‌کند و پس از بازخوانی می‌ماند | ✅ | آزمون‌های drag-sort ×۲؛ مرورگر: «drag reorders the list (native CDP drag) — ["استخر","آسانسور","پارکینگ"]» و «new order persists after reload» |
| ۸ | `ids[]` ناقص/تکراری/آژانس دیگر رد می‌شود و ترتیب تغییر نمی‌کند | ✅ | `test_sort_rejects_incomplete_duplicate_or_foreign_ids` (هر دو ماژول) |
| ۹ | مشاور بدون `reorder` → ۴۰۳؛ مهمان → `/login` | ✅ | `test_agents_and_guests_cannot_reorder_amenities` / `..._tags` |
| ۱۰ | دکمه‌های بالا/پایین همچنان کار می‌کنند | ✅ | آزمون‌های موجود `test_manager_can_reorder_*` دست‌نخورده سبز؛ مرورگر: «up/down buttons kept — forms=6» |
| ۱۱ | تایپ در ورودی برچسب گزینه‌ها را با زیررشته فیلتر می‌کند؛ انتخاب با کلیک و Enter | ✅ | مرورگر: «substring "سا" matches only نوساز» و «ArrowDown + Enter adds the option as a chip» |
| ۱۲ | گزینه‌های انتخاب‌شده تکرار نمی‌شوند و سقف ۱۰ حفظ می‌شود | ✅ | `amenities-tags.js` (gزینه‌های `selectedIds` رد می‌شوند؛ «list closes after selecting»)؛ رفتار سقف ۱۰ و کاما/Backspace/`updateLimit` دست‌نخورده؛ `PropertyAmenitiesTagsTest` سبز |
| ۱۳ | کل مجموعه سبز، بدون تضعیف یا حذف | ✅ | ۵۶۴ / ۲۱۱۲، EXIT=0 |
| ۱۴ | `pint` روی فایل‌های تغییرکرده پاس | ✅ | `{"tool":"pint","result":"passed"}` |
| ۱۵ | مرورگر واقعی ۱۴۴۰ و ۳۹۰: بدون سرریز و خطای کنسول؛ کشیدن واقعی و انتخاب واقعی برچسب | ✅ | ۲۳ بررسی + ۷ بررسی پاس، بخش ۴ |

---

## ۴. شاهد مرورگر واقعی (Chrome headless + CDP، دادهٔ نمونه روی کپی `/tmp/crm020-verify/browser.sqlite`)

سرور روی `127.0.0.1:8020` با `php artisan serve --no-reload` و `DB_DATABASE=/tmp/crm020-verify/browser.sqlite` بالا آمد (بدون `--no-reload` متغیرهای محیطی به پردازهٔ `php -S` منتقل نمی‌شد و سرور به دیتابیس توسعه می‌زد). دیتابیس اصلی `database/database.sqlite` دست‌نخورده ماند.

```
verify.mjs — 1440/390, 23 passed, 0 failed
PASS login form submitted
PASS login redirects to dashboard — /dashboard
PASS demands list: connected count row present — ۱ ملک متصل
PASS demands list: count links to matching page — href=http://127.0.0.1:8020/demands/10/matching
PASS demands 1440: no horizontal overflow
PASS demands 390: no horizontal overflow
PASS matching: filter label present
PASS matching: both demands listed before filter
PASS matching: checking filter navigates with compatible=1
PASS matching: filtered keeps compatible demand
PASS matching: filtered drops demand without match
PASS matching: checkbox stays checked after reload
PASS matching: removing filter restores both demands
PASS amenities: initial order — ["آسانسور","پارکینگ","استخر"]
PASS amenities: every row has a drag handle — handles=3
PASS amenities: drag reorders the list (native CDP drag) — ["استخر","آسانسور","پارکینگ"]
PASS amenities: new order persists after reload — ["استخر","آسانسور","پارکینگ"]
PASS amenities: up/down buttons kept — forms=6
PASS tag field: combobox + listbox roles present
PASS tag field: substring "سا" matches only نوساز
PASS tag field: ArrowDown + Enter adds the option as a chip
PASS tag field: list closes after selecting
PASS no console errors

verify-390.mjs — 390px, 7 passed, 0 failed
PASS matching 390: no horizontal overflow
PASS settings/amenities 390: no horizontal overflow
PASS settings/tags 390: no horizontal overflow
PASS properties/create 390: no horizontal overflow
PASS settings 390: drag handle visible and reachable (30×30, inside viewport)
PASS properties 390: tag listbox stays inside the viewport (left 33, right 357)
PASS no console errors
```

**دربارهٔ کشیدن:** کشیدن با ورودی واقعی CDP انجام شد (`Input.setInterceptDrags` + `Input.dragIntercepted` + `Input.dispatchDragEvent`), نه مسیر جایگزین dispatch رویداد مصنوعی. مرورگر روی یک کپی از دیتابیس اجرا شد و پس از هر دور از `pristine.sqlite` بازنشانی می‌شد تا ترتیب اولیه تکرارپذیر بماند.

---

## ۵. یافته‌ها و اصلاح‌های حین کار

1. **`properties.js` در `/matching` بارگذاری نمی‌شد (اصلاح شد).** اجرای اول مرورگر نشان داد تیک‌زدن چک‌باکس هیچ ناوبری‌ای ایجاد نمی‌کند؛ `matching/index.blade.php` ویو `@push('scripts')` نداشت. با افزودن push، هر دو بررسی فیلتر پاس شد.
2. **`php artisan serve` متغیر محیطی را عبور نمی‌دهد (محدودیت ابزار، نه نقص محصول).** بدون `--no-reload` سرور روی دیتابیس اصلی اجرا می‌شد؛ با `--no-reload` و تأیید `DB_DATABASE` در محیط پردازهٔ فرزند رفع شد.
3. **رندر سروری گزینه‌های listbox.** حذف `<datalist>` و رندر گزینه‌ها فقط با JS، آزمون موجود `PropertyAmenitiesTagsTest::test_property_form_lists_only_active_amenities_and_tags_of_the_agency` را شکست چون نام برچسب‌ها را در HTML می‌خواست. گزینه‌ها اکنون در Blade رندر می‌شوند (بدون برچسب‌های از قبل انتخاب‌شده) و `<ul>` تا اجرای JS `hidden` است؛ آزمون دست‌نخورده سبز شد.
4. **راهنمای کشیدن بدون JS.** متن راهنما `hidden` است و `settings-sort.js` آن را آشکار می‌کند تا کاربر بدون جاوااسکریپت وعدهٔ کشیدنی نبیند؛ دکمه‌های بالا/پایین برای او کار می‌کنند.
5. **پاک‌سازی خطای ویرایش در `DemandMatchingTest`.** یک ویرایش ناقص قبلی `makeDemand()` را شکسته بود؛ پیش از افزودن آزمون‌ها اصلاح شد.

---

## ۶. نکات باز و محدودیت‌ها

1. **آیتم ۳ (امکانات و برچسب برای مشتری و تقاضا) و آیتم ۶ (دلیل بستن تقاضاهای بسته‌شده)** در این وظیفه نیستند — هر دو جدول/ستون تازه می‌خواهند و طبق AGENTS.md تأیید انسانی جداگانه لازم دارند. در `NEXT-ACTIONS.md` به‌عنوان TASK-021 و TASK-022 ثبت شدند.
2. **مرتب‌سازی کشیدنی با ماوس/لمس است؛** جابه‌جایی با صفحه‌کلید از همان دکمه‌های بالا/پایین موجود انجام می‌شود (بدون تغییر).
3. **جست‌وجوی برچسب زیررشته‌ای است** نه تطابق تقریبی/فازی؛ برای فهرست‌های چند ده‌تایی برچسب‌های یک آژانس کافی است.
4. **استقرار روی `failyar.ir` انجام نشده؛** این وظیفه migration ندارد و فقط فایل‌ها همراه استقرار بعدی می‌روند.
5. **`laravel/boost` (dev)** طبق تصمیم قبلی نصب‌شده می‌ماند؛ فایل‌های همراه آن (`.mcp.json`، `.claude/`، `.agents/` و…) جزو تغییرات این وظیفه نیستند.
