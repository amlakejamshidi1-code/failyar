# گزارش بازبینی — TASK-021: امکانات و برچسب برای مشتری و تقاضا

> تاریخ: ۲۰۲۶-۱۲-۲۱ · بازبین: crm-lead (خودآزمایی با شاهد اجرای واقعی) · دور: ۱
> نتیجهٔ نهایی: **PASS** — یک یافتهٔ ظاهری (F1) در حین بازبینی پیدا و اصلاح شد
> مبنا: `07_TASKS/PLAN-TASK-021.md` (۱۹ معیار)، تأیید محمد روی همان پلن
> دامنه: گام ۹ آیتم ۳ از `NEXT-ACTIONS.md` — فقط امکانات/برچسب مشتری و تقاضا؛ بدون تغییر قواعد تطبیق (تصمیم ۵۶).

---

## ۱. دامنهٔ بازبینی

- **Migrationها (چهار، جدید):** `2026_12_21_035951..035954` — `customer_amenity`، `customer_tag`، `demand_amenity`، `demand_tag`؛ هر کدام دو FK با `cascadeOnDelete` و کلید اصلی مرکب، بدون `agency_id` و بدون timestamp، هم‌شکل `property_amenity`/`property_tag` (تصمیم ۱ پلن).
- **مدل‌ها:** `Customer::amenities()/tags()` و `Demand::amenities()/tags()` (`BelongsToMany`)؛ معکوس‌ها `Amenity::customers()/demands()` و `Tag::customers()/demands()`؛ اسکوپ‌های `scopeWithAmenities`/`scopeWithTags` با `active()` و ترتیب `sort_order` سپس `name`.
- **اعتبارسنجی:** `StoreCustomerRequest`، `UpdateCustomerRequest`، `StoreDemandRequest` — `amenities` آرایهٔ حداکثر ۵۰ و `tags` حداکثر ۱۰، هر عضو `integer|distinct` و `Rule::exists(...)->where('agency_id', $agencyId)->where('is_active', true)`؛ پیام‌ها و `attributes()` فارسی.
- **نوشتن:** `CustomerController::store/update` و `DemandController::store/update` — `sync()` هر دو رابطه داخل همان `DB::transaction`؛ `payload()` دو کلید را `unset` می‌کند. ادغام: `CustomerController::mergeInto` (شاخهٔ شمارهٔ تکراری) و `CustomerMergeController::store` هر دو با `syncWithoutDetaching` (اجتماع، نه جایگزینی).
- **گزینه‌های مشترک:** `app/Support/AmenityTagOptions.php` (جدید) — `amenityGroups()`/`activeTags()` از `PropertyController` استخراج شد؛ سه کنترلر یک منبع دارند.
- **کامپوننت‌ها:** `resources/views/components/amenities-form.blade.php` و `tags-form.blade.php` (جدید، کامپوننت ناشناس Blade)؛ فرم ملک، مشتری و تقاضا هر سه از همین‌ها استفاده می‌کنند.
- **فیلترها:** `CustomerFilters` و `DemandFilters` — `amenities[]` (AND، `whereHas` به‌ازای هر شناسه) و `tags[]` (OR، `whereIn`)، `idList()` پاک‌ساز (نرمال‌سازی ارقام، حذف تکرار، سقف ۵۰)، چیپ‌ها، و `without('amenity-N')`/`without('tag-N')`.
- **نمایش:** `customers/show.blade.php` (بخش «امکانات موردنظر» و «برچسب‌ها» فقط وقتی داده هست)؛ `demands/partials/_card.blade.php` (۳ برچسب + `+N` و شمارش امکانات)؛ ایجرلود در فهرست‌ها و تب تقاضاهای مشتری.
- **فهرست‌ها:** بخش «فیلتر بیشتر» (`<details>`) با چک‌باکس گروهی امکانات و multi-select برچسب در `customers/index.blade.php` و `demands/index.blade.php`؛ شمارندهٔ فیلترهای فعال روی `summary`.
- **فرم‌ها:** `customers/{create,edit}.blade.php` و `demands/{create,edit}.blade.php` اسکریپت `js/amenities-tags.js` را با `Assets::url()` بار می‌کنند (تصمیم ۴۶).
- **CSS:** فقط افزودن `.demand-card__tags` در `public/css/app.css`.

---

## ۲. شاهد آزمون (همه اجراشده، خروج واقعی)

```
vendor/bin/pint --dirty --format agent
{"tool":"pint","result":"passed"}

php artisan test --compact
{"tool":"phpunit","result":"passed","tests":593,"passed":593,"assertions":2239,"duration_ms":15723}
EXIT=0
```

پایهٔ TASK-020: ۵۶۴ تست / ۲۱۱۲ assert. اکنون ۵۹۳ / ۲۲۳۹ — **۲۹ آزمون تازه** و ۱۲۷ assert بیشتر؛ هیچ آزمون موجودی حذف یا تضعیف نشد.

| فایل | تعداد | assert |
|---|---|---|
| `tests/Feature/Customers/CustomerAmenitiesTagsTest.php` (جدید) | ۱۵ | ۶۵ |
| `tests/Feature/Demands/DemandAmenitiesTagsTest.php` (جدید) | ۱۳ | ۵۸ |
| `tests/Feature/Customers/CustomerMergeTest.php` (+۱) | ۱ | ۴ |

| آزمون | چه چیزی را قفل می‌کند |
|---|---|
| `test_customer_form_lists_only_active_amenities_and_tags_of_the_agency` | فرم فقط گزینهٔ فعال همان آژانس را نشان می‌دهد |
| `test_manager_can_create_a_customer_with_amenities_and_tags` | ذخیرهٔ pivotهای `customer_amenity`/`customer_tag` |
| `test_manager_can_replace_amenities_and_tags_on_update` | `sync` جایگزین می‌کند، نه جمع |
| `test_inactive_or_foreign_amenities_and_tags_are_rejected` | شناسهٔ غیرفعال/آژانس دیگر → خطای `amenities.0`/`tags.0` و صفر رکورد |
| `test_more_than_ten_tags_are_rejected` | سقف ۱۰ برچسب |
| `test_more_than_fifty_amenities_are_rejected` | سقف ۵۰ امکان |
| `test_duplicate_amenity_or_tag_ids_are_rejected` | `distinct` روی هر دو آرایه |
| `test_filter_by_amenities_requires_all_selected` | AND بودن فیلتر امکانات |
| `test_filter_by_tags_matches_any_selected_tag` | OR بودن فیلتر برچسب |
| `test_active_amenity_and_tag_filters_appear_as_chips` | چیپ «امکان: …» و «برچسب: …» |
| `test_customer_detail_shows_amenities_and_tags` / `..._omits_..._when_none` | نمایش در صفحهٔ مشتری و پنهان‌بودن بخش خالی |
| `test_foreign_amenities_and_tags_are_not_offered_in_filters` | گزینه‌های آژانس دیگر در فیلتر نمی‌آید |
| `test_merge_into_union_amenities_and_tags_without_detaching_target` | اجتماع در ثبت با شمارهٔ تکراری |
| `test_deleting_an_amenity_or_tag_detaches_customer_pivot_rows` | cascade: ردیف یتیم نمی‌ماند |
| آزمون‌های `DemandAmenitiesTagsTest` (۱۳) | همان مجموعه برای تقاضا + `test_demand_card_shows_three_tags_and_a_remainder_counter` |
| `test_merge_unions_amenities_and_tags_without_detaching_the_survivor` | اجتماع در صفحهٔ ادغام (`CustomerMergeController`) — افزوده در همین دور |

---

## ۳. معیارهای پذیرش

| # | معیار | نتیجه | شاهد |
|---|---|---|---|
| ۱ | فرم مشتری بخش امکانات گروه‌بندی‌شده و برچسب دارد و فقط گزینهٔ فعال همان آژانس را نشان می‌دهد | ✅ | آزمون فرم مشتری؛ مرورگر: گروه‌های «عمومی»/«راحتی و رفاه» و چیپ فوری در `01-customer-create-1440.png` |
| ۲ | فرم تقاضا همان دو بخش را با همان محدودیت‌ها دارد | ✅ | آزمون فرم تقاضا؛ مرورگر: `05-demand-create-1440.png` و `08-demand-create-390.png` |
| ۳ | ذخیرهٔ مشتری امکانات/برچسب را ثبت می‌کند و فرم ویرایش انتخاب‌شده نشان می‌دهد | ✅ | آزمون create/update؛ مرورگر: ذخیرهٔ واقعی → `/customers/35`، ویرایش `{"checked":["1","3"],"tags":["1"]}` |
| ۴ | ذخیرهٔ تقاضا همان رفتار را دارد | ✅ | آزمون create/update؛ مرورگر: ذخیرهٔ واقعی فرم تقاضا → `/demands` + فلش «تقاضا با موفقیت ثبت شد.»، ویرایش `{"checked":["1","2","3"],"tags":["1","2"]}` |
| ۵ | شناسهٔ آژانس دیگر یا غیرفعال با خطای اعتبارسنجی رد می‌شود و چیزی ذخیره نمی‌شود | ✅ | `test_inactive_or_foreign_...` هر دو ماژول (`assertSessionHasErrors('amenities.0')` + شمارش صفر) |
| ۶ | بیش از ۱۰ برچسب، بیش از ۵۰ امکان و شناسهٔ تکراری رد می‌شوند | ✅ | سه آزمون در هر دو ماژول: سقف برچسب، سقف امکان، و `distinct` با خطای `amenities.1`/`tags.1` |
| ۷ | صفحهٔ جزئیات مشتری امکانات/برچسب را نشان می‌دهد؛ رکورد بدون داده بخش خالی ندارد | ✅ | دو آزمون show؛ مرورگر: `10-customer-show-1440.png` / `09-customer-show-390.png` |
| ۸ | کارت تقاضا حداکثر ۳ برچسب + شمارش باقی و شمارش امکانات را بدون کوئری اضافه نشان می‌دهد | ✅ | `test_demand_card_shows_three_tags_and_a_remainder_counter`؛ مرورگر: «فوری/ویژه/۳ امکان» روی کارت؛ `withTags()->withAmenities()` در هر سه مسیر |
| ۹ | فیلتر امکانات AND است | ✅ | آزمون AND هر دو ماژول؛ مرورگر: `?amenities[]=1&amenities[]=3` فقط رکورد دارای هر دو |
| ۱۰ | فیلتر برچسب OR است و با فیلترهای موجود ترکیب می‌شود | ✅ | آزمون OR هر دو ماژول؛ مرورگر: `?amenities[]=1&tags[]=1` و ترکیب با جست‌وجو/بخش/وضعیت |
| ۱۱ | چیپ هر فیلتر جداگانه حذف می‌شود و بقیه می‌مانند | ✅ | مرورگر: کلیک واقعی چیپ «برچسب: فوری» → `?amenities[0]=1&amenities[1]=3&tags[0]=2` و باقی‌ماندن دو چیپ امکان |
| ۱۲ | فیلترها به آژانس و دامنهٔ دسترسی وفادارند | ✅ | `visibleTo()` پیش از `apply()`؛ آزمون گزینه‌های آژانس دیگر در فیلتر؛ `Rule::exists` محدود به آژانس |
| ۱۳ | ادغام با شمارهٔ تکراری امکانات/برچسب را بدون حذف موارد هدف جمع می‌کند | ✅ | `test_merge_into_union_...`؛ همان قاعده در `CustomerMergeController` با آزمون تازه |
| ۱۴ | حذف امکان/برچسب از تنظیمات ردیف‌های pivot مشتری و تقاضا را پاک می‌کند | ✅ | `test_deleting_an_amenity_or_tag_detaches_*` هر دو ماژول (`cascadeOnDelete`) |
| ۱۵ | رفتار امکانات/برچسب ملک تغییر نکرده است | ✅ | `PropertyAmenitiesTagsTest` دست‌نخورده سبز؛ کامپوننت مشترک همان نام‌ها/شناسه‌ها را رندر می‌کند |
| ۱۶ | کل مجموعه سبز، بدون حذف یا تضعیف آزمون | ✅ | ۵۹۳ / ۲۲۳۹، EXIT=0 |
| ۱۷ | `pint --dirty --format agent` پاس | ✅ | `{"tool":"pint","result":"passed"}` |
| ۱۸ | مرورگر واقعی ۱۴۴۰/۳۹۰: بدون سرریز و خطای کنسول؛ یک ذخیرهٔ واقعی هر نوع و یک حذف واقعی چیپ | ✅ | بخش ۴: سه اجرای CDP، `overflow:false` همه‌جا، `consoleErrors:[]`، ذخیرهٔ واقعی مشتری و تقاضا، حذف واقعی چیپ |
| ۱۹ | `migrate` و `migrate:rollback` هر چهار migration روی پایگاه توسعه بدون خطا | ✅ | `rollback --step=4` هر چهار جدول را برگرداند و `migrate` دوباره ساخت (بخش ۵) |

---

## ۴. شاهد مرورگر واقعی (Chrome headless + CDP)

سرور `php artisan serve --host=127.0.0.1 --port=8000` روی `database/database.sqlite` توسعه با دادهٔ نمونه (آژانس ۱، مدیر id=4، امکانات ۱–۳، برچسب ۱–۲). سه اجرا:

```
run A (crm-cdp-021.mjs) — 1440 + 390
after login: /dashboard
tag chips after enter: 1
customer create 1440: overflow=false
customer saved → /customers/35   flash «مشتری با موفقیت ثبت شد.»
show has آسانسور: true   show has فوری: true
customers index ?amenities[]=1&tags[]=1 → customer listed, chip «امکان: آسانسور» true, chip «برچسب: فوری» true
customer edit preselected: {"checked":["1","3"],"tags":["1"]}
390/1440 overflows: customers index/create, demands create/index, customer show → all false
demands index ?amenities[]=1&tags[]=1 → chips amenity/tag true; card tag فوری true; «۳ امکان» true
demand edit preselected: {"checked":["1","2","3"],"tags":["1","2"]}
console errors: []

run B (crm-cdp-021b.mjs) — تعامل واقعی
clicked chip «برچسب: فوری» → /customers?amenities%5B0%5D=1&amenities%5B1%5D=3&tags%5B0%5D=2
remaining chips: ["امکان: آسانسور…","امکان: بالکن…","برچسب: ویژه…"]
real demand save (customer + section + amenity 2 + tag ویژه via combobox+Enter) → /demands, flash «تقاضا با موفقیت ثبت شد.»
newest card includes ویژه: true   includes «۱ امکان»: true
console errors: []

run C (crm-cdp-021c.mjs) — پس از اصلاح CSS یافتهٔ F1
card boxes: card{596..866} pad 14px | rows{611..851} | tags{611..851} | footer{611..851} | firstChip{808..851}
demands 390: {"overflow":false,"tagRowWidth":328}
console errors: []
```

اسکرین‌شات‌ها در `/tmp/crm-021-shots/`: `01`–`10` (۱۴۴۰/۳۹۰ فرم‌ها، فهرست‌ها، جزئیات مشتری)، `11` (حذف چیپ)، `12`–`13` (فرم تقاضای پرشده و فهرست پس از ذخیره)، `14`–`15` (کارت پس از اصلاح CSS در ۱۴۴۰ و ۳۹۰).

---

## ۵. یافته‌ها و اصلاح‌های حین کار

1. **F1 — تراز نامناسب ردیف برچسب‌ها در کارت تقاضا (اصلاح شد).** `.demand-card__tags` علاوه بر `padding: 14px` خودِ کارت، `padding-inline: 16px` و `padding-block-end: 12px` هم داشت، پس چیپ‌ها ۳۰px تودرتر از ردیف‌های `dl` و دکمهٔ فوتر می‌نشستند. در بازبینی اسکرین‌شات `06-demands-index-1440.png` دیده شد. اصلاح: حذف آن دو padding و گذاشتن `margin-block-start: 2px` (فاصلهٔ اصلی از `gap: 10px` کارت می‌آید). با اجرای واقعی تأیید شد: `rows`، `tags` و `footer` هر سه `left=611, right=851`؛ `firstChip.right=851` (هم‌تراز لبهٔ راست محتوا در RTL).
2. **پوسته‌های سازگاری فرم ملک.** دو partial قدیمی `properties/partials/_amenities-form.blade.php` و `_tags-form.blade.php` حذف و سپس به‌صورت پوستهٔ نازک روی کامپوننت‌های مشترک بازسازی شدند. هیچ فایلی دیگر به آن‌ها ارجاع نمی‌دهد؛ نگه داشته شدند تا اگر جایی بیرون از مخزن به آن‌ها ارجاع دارد نشکند. حذفشان در این وظیفه انجام نشد (نیازمند تأیید جداگانه طبق AGENTS.md).
3. **ادغام صفحهٔ `customers/merge`.** پلن فقط `mergeInto` (شاخهٔ شمارهٔ تکراری) را الزام کرده بود و ادغام دو رکورد را «سؤال ۳» باز گذاشته بود. چون بدون آن، امکانات/برچسب رکورد بازنده با حذف نرمش از دست می‌رفت، همان قاعدهٔ اجتماع (`syncWithoutDetaching`) در `CustomerMergeController::store` هم اعمال شد و در همین دور یک آزمون قفل‌کننده برایش افزوده شد.
4. **`$customer->tags` بدون ایجرلود.** `customers/index.blade.php` برچسب رندر نمی‌کند، پس فقط `withTags()` کافی بود؛ اما `customers/show` و تب تقاضاها و `demands/index` هر دو رابطه را ایجرلود می‌کنند تا کارت‌ها کوئری اضافه نسازند.
5. **بازگردانی پایگاه توسعه پس از آزمون rollback.** پیش از rollback یک کپی در `/tmp/crm021-verify-pre.sqlite` گرفته شد و پس از آزمون بازگردانده شد؛ `migrate` دوباره اجرا شد تا چهار جدول موجود بمانند.

---

## ۶. نکات باز و محدودیت‌ها

1. **استقرار روی `failyar.ir` انجام نشده؛** این وظیفه چهار migration دارد و باید در بستهٔ استقرار بعدی با `php artisan migrate` برود. فقط `CREATE TABLE` است و هیچ ستون موجودی تغییر نمی‌کند.
2. **پایگاه توسعهٔ لوکال دادهٔ نمونه دارد** (آژانس «آژانس نمونه محلی»، ۴ کاربر، ۳۱ مشتری، ۵ تقاضا، ۳ امکان، ۲ برچسب) از آزمون مرورگر؛ دادهٔ واقعی مشتری نیست.
3. **ادغام، امکانات/برچسب غیرفعال را هم منتقل می‌کند** (اجتماع شناسه‌ها)؛ این با رفتار فرم هم‌راستاست که برچسب غیرفعال را از فهرست انتخاب حذف می‌کند ولی ردیف موجود را پاک نمی‌کند. تغییر رفتار خارج از دامنه بود.
4. **فیلتر برچسب با multi-select بومی است** (Ctrl/⌘ + کلیک) نه combobox؛ برای فهرست چند ده‌تایی برچسب کافی است و از تصمیم ۵۷ (listbox در فرم) جدا نگه داشته شد.
5. **سقف ۵۰ امکان و ۱۰ برچسب** همان سقف ملک است؛ اگر لازم شد بالاتر برود، تصمیم جداگانه.
