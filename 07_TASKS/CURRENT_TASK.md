# Current Task: وظیفه جاری

## شناسه
TASK-022 — **Done (PASS)**

## عنوان
دلیل بستن برای تقاضاهای بسته‌شده — گام ۹ آیتم ۶

## وضعیت
**تکمیل‌شده — PASS دور ۱ (۲۰۲۶-۱۲-۲۵).**
> ۶۱۶ تست / ۲۳۴۳ assert، EXIT=0 (پایهٔ ۵۹۳/۲۲۳۹ — ۲۳ آزمون تازه، هیچ آزمونی حذف یا تضعیف نشد). `pint --dirty` پاس. گزارش: `07_TASKS/REVIEW-TASK-022.md`؛ پلن: `07_TASKS/PLAN-TASK-022.md`؛ تصمیم ۵۹.
> مرورگر واقعی (Chrome headless + CDP، روی کپی DB توسعه): باز کردن `<details>`، ثبت واقعی دلیل «sold» + توضیح، نمایش دلیل/توضیح روی کارت بسته و صفحهٔ تطبیق، خطای «سایر» بدون توضیح با باز‌ماندن فرم، ذخیرهٔ «سایر» + توضیح، reopen و پاک‌شدن دلیل؛ `overflow:false` در ۱۴۴۰ و ۳۹۰؛ `consoleErrors:[]`.
> **استقرار زنده (۲۰۲۶-۱۲-۲۵):** ۱۱ فایل با `deploy-files.ts` روی `failyar.ir` رفت؛ migration `2026_12_24_000011_add_close_reason_to_demands_table` با فایل PHP موقت توکنی اجرا شد (بکاپ `db-20261225-102356.sql.gz`، EXIT=0؛ فایل موقت خودش را پاک کرد → ۴۰۴). آزمون واقعی مرورگر روی `failyar.ir`: ورود مدیر، ثبت مشتری/تقاضای آزمایشی از فرم واقعی، بستن با دلیل `sold` + توضیح، دیدن دلیل روی کارت و صفحهٔ تطبیق، خطای «سایر» بدون توضیح با بازماندن فرم، ذخیرهٔ «سایر» + توضیح، reopen و پاک‌شدن دلیل؛ `consoleErrors:[]`؛ سرریز ۱۴۴۰ و ۳۹۰ فقط منوی کشویی بستهٔ طراحی‌شده.

## هدف
مشاور هنگام بستن تقاضا دلیل بستن را از فهرست ثابت انتخاب و توضیح اختیاری ثبت کند؛ دلیل روی کارت تقاضای بسته و صفحهٔ تطبیق دیده شود و بعداً قابل تغییر باشد — با همان قواعد جداسازی آژانس و مجوزها.

## منابع
- `07_TASKS/PLAN-TASK-022.md` — پلن، شش تصمیم اجرا و ۱۶ معیار پذیرش
- `07_TASKS/REVIEW-TASK-022.md` — گزارش بازبینی
- `02_ARCHITECTURE/DECISIONS.md` — تصمیم ۵۹ (این وظیفه)، ۵۶ (تطبیق)، ۵۴ (بایگانی)، ۱۵ (دامنهٔ دسترسی)

## تصمیم‌های تأییدشدهٔ کاربر («با پیشنهادات خودت کار و پیش ببر»)
- دلیل بستن اجباری از فهرست شش‌گانه (`sold`, `rented`, `cancelled`, `expired`, `duplicate`, `other`) + توضیح آزاد اختیاری (اجباری برای «سایر»، حداکثر ۱۰۰۰ کاراکتر).
- دو ستون nullable `close_reason` (VARCHAR(30)) و `close_note` (TEXT) روی `demands`؛ بدون ایندکس و بدون backfill.
- `reopen` هر دو ستون را null می‌کند.
- روت جدا `PATCH /demands/{demand}/close-reason` فقط روی تقاضای بسته؛ روی فعال خطای اعتبارسنجی.
- فرم بستن `<details>` روی کارت + همان partial روی صفحهٔ تطبیق؛ `store`/`update` نمی‌نویسند.
- برچسب‌های فارسی جدول پلن.

## چه ساخته شد
| فایل | نقش |
|---|---|
| `laravel/database/migrations/2026_12_24_000011_add_close_reason_to_demands_table.php` (جدید) | افزودن `close_reason`/`close_note` (nullable) + `down()` |
| `laravel/app/Models/Demand.php` | `close_reason`/`close_note` در `#[Fillable]` + `closeReasonLabel()` |
| `laravel/app/Support/DemandOptions.php` | `CLOSE_REASONS`، `CLOSE_REASON_OTHER`، `closeReasons()`، `closeReasonKeys()`، `closeReasonLabel()` |
| `laravel/app/Http/Requests/CloseDemandRequest.php` (جدید) | اعتبارسنجی/مجوز مشترک؛ `other` با توضیح اجباری؛ حذف `agency_id`/`status`/`deleted_at` |
| `laravel/app/Http/Controllers/DemandController.php` | `close(CloseDemandRequest)`، `reopen()` پاک‌کننده، `closeReason()`، `payload()` مصون |
| `laravel/routes/web.php` | `PATCH /demands/{demand}/close-reason` (`demands.close-reason`) |
| `laravel/resources/views/demands/partials/_close_form.blade.php` (جدید) | فرم مشترک با `_close_target` برای جلوگیری از نشت `old()`/خطا به کارت‌های دیگر |
| `laravel/resources/views/demands/partials/_card.blade.php` | بلوک دلیل روی کارت بسته + `<details>` بستن/تغییر دلیل |
| `laravel/resources/views/demands/matching.blade.php` | دلیل/توضیح در هشدار بسته + فرم تغییر دلیل |
| `laravel/resources/views/demands/index.blade.php` | فلش خطای عمومی `$errors->any()`/`$errors->first()` |
| `laravel/public/css/app.css` | کلاس‌های `.demand-close-reason*` و `.close-demand*` |
| `laravel/tests/Feature/Demands/DemandCloseReasonTest.php` (جدید) | ۲۱ آزمون |
| `laravel/tests/Feature/Demands/DemandTest.php` | به‌روزرسانی `test_close_and_reopen_flip_status` (با دلیل، تقویت‌شده) |
| `laravel/tests/Unit/DemandOptionsTest.php` | +۲ آزمون برچسب دلیل |

## شاهد پذیرش
| معیار | شاهد |
|---|---|
| ۱–۴. دلیل اجباری/معتبر، `other` + توضیح، سقف ۱۰۰۰، کلید نامعتبر | ✅ آزمون‌های `DemandCloseReasonTest` (بخش ۳ گزارش) |
| ۵–۶. reopen پاک‌کننده؛ مسیر `close-reason` فقط روی بسته و اعتبارسنجی یکسان | ✅ آزمون + مرورگر: «دلیل بستن تقاضا به‌روزرسانی شد.» و reopen → `close_reason=null` |
| ۷–۹. نمایش کارت/تطبیق، آرشیو بدون بلوک، escape متن | ✅ آزمون + اسکرین‌شات‌های `03`–`06`؛ اسکریپت: `reason: 'دلیل بستن: سایر'` |
| ۱۰–۱۲. مجوز/جداسازی، جعل `agency_id`/`status`، `store`/`update` مصون | ✅ پنج آزمون مجوز + آزمون جعل + آزمون store/update |
| ۱۳–۱۴. مجموعهٔ سبز، Pint | ✅ ۶۱۶ / ۲۳۴۳، EXIT=0؛ `{"tool":"pint","result":"passed"}` |
| ۱۵. مرورگر واقعی ۱۴۴۰/۳۹۰ | ✅ بخش ۴ گزارش؛ `overflow:false` همه‌جا، `consoleErrors:[]` |
| ۱۶. `migrate`/`migrate:rollback` | ✅ بخش ۵ گزارش؛ DONE، DONE، DONE؛ `[11] Ran` |

## نکات باز
- استقرار روی `failyar.ir` انجام نشده؛ migration فقط دو `addColumn` nullable است و در بستهٔ بعدی می‌رود.
- تقاضاهای بستهٔ قدیمی `close_reason=NULL` دارند و در UI «—» نشان داده می‌شوند (backfill نشد؛ تصمیم ۵۹).
- فیلتر/گزارش بر اساس دلیل بستن خارج از دامنه است (تصمیم ۵۹).

## گام بعدی
گام ۹ کامل شد. از `07_TASKS/NEXT-ACTIONS.md`: گام ۱۰ (تحقیق بازار — تنها آیتم باز MVP) یا گام ۴ (آژانس خودت به‌عنوان مشتری صفر) یا استقرار این migration همراه بستهٔ بعدی.

---

# وظیفهٔ قبلی

## شناسه
TASK-021 — **Done (PASS)**

## عنوان
امکانات و برچسب برای مشتری و تقاضا — گام ۹ آیتم ۳

## وضعیت
**تکمیل‌شده — PASS دور ۱ (۲۰۲۶-۱۲-۲۱).**
> ۵۹۳ تست / ۲۲۳۹ assert، EXIT=0 (پایهٔ ۵۶۴/۲۱۱۲ — ۲۹ آزمون تازه، هیچ آزمونی حذف یا تضعیف نشد). `pint --dirty` پاس. گزارش: `07_TASKS/REVIEW-TASK-021.md`؛ پلن: `07_TASKS/PLAN-TASK-021.md`؛ تصمیم ۵۸.
> مرورگر واقعی (Chrome headless + CDP، سه اجرا A/B/C): ذخیرهٔ واقعی مشتری و تقاضا، انتخاب‌شده‌بودن مقادیر در فرم ویرایش، فیلتر AND امکانات و OR برچسب با حذف واقعی چیپ، کارت تقاضا با ۳ برچسب و شمارش امکانات؛ `overflow:false` در ۱۴۴۰ و ۳۹۰؛ `consoleErrors:[]`.
> migration غیرمخرب (چهار `CREATE TABLE`) در بستهٔ استقرار گام ۹ روی `failyar.ir` اجرا شد (۲۰۲۶-۱۲-۲۲، batch 3).

## هدف
مشاور بتواند به مشتری و تقاضا هم امکانات و برچسب بزند (همان امکانات/برچسب‌های آژانس که تا امروز فقط روی ملک بود)، آن‌ها را در صفحهٔ مشتری و کارت تقاضا ببیند و در فهرست‌ها با فیلتر پیدا کند — با همان قواعد جداسازی آژانس و همان الگوی ملک.

## منابع
- `07_TASKS/PLAN-TASK-021.md` — پلن، ده تصمیم اجرا و ۱۹ معیار پذیرش
- `07_TASKS/REVIEW-TASK-021.md` — گزارش بازبینی
- `02_ARCHITECTURE/DECISIONS.md` — تصمیم ۵۸ (این وظیفه)، تصمیم ۴۰ (قواعد تطبیق)، تصمیم ۲۹ (محل فیلتر)، تصمیم ۴۶ (`Assets::url`)

## تصمیم‌های تأییدشدهٔ کاربر
- چهار pivot بدون `agency_id`، هم‌شکل `property_amenity`/`property_tag`.
- نمایش در کارت تقاضا و صفحهٔ مشتری کافی است؛ فهرست‌ها فقط فیلتر و چیپ دارند.
- فیلتر امکانات (AND) و برچسب (OR) در `/customers` و `/demands` در همین وظیفه.
- ادغام مشتری امکانات/برچسب‌ها را جمع می‌کند.
- سقف برچسب برای مشتری/تقاضا هم ۱۰ (امکانات ۵۰) می‌ماند.

## چه ساخته شد
| فایل | نقش |
|---|---|
| `laravel/database/migrations/2026_12_21_035951..035954_create_{customer_amenity,customer_tag,demand_amenity,demand_tag}_table.php` (جدید) | چهار جدول واسط با دو FK آبشاری و کلید مرکب |
| `laravel/app/Models/{Customer,Demand}.php` | `amenities()`/`tags()` + `scopeWithAmenities`/`scopeWithTags` |
| `laravel/app/Models/{Amenity,Tag}.php` | رابطهٔ معکوس `customers()`/`demands()` |
| `laravel/app/Support/AmenityTagOptions.php` (جدید) | گزینه‌های مشترک فرم (گروه‌بندی امکانات، برچسب‌های فعال) |
| `laravel/app/Http/Requests/{Store,Update}CustomerRequest.php` | اعتبارسنجی امکانات/برچسب + پیام و نام فارسی |
| `laravel/app/Http/Requests/StoreDemandRequest.php` | همان (ویرایش از آن ارث می‌برد) |
| `laravel/app/Http/Controllers/{Customer,Demand}Controller.php` | `sync` در ثبت/ویرایش، `withAmenities`/`withTags` در فهرست و جزئیات |
| `laravel/app/Http/Controllers/CustomerMergeController.php` | اجتماع `syncWithoutDetaching` برای هر دو رکورد |
| `laravel/app/Support/{Customer,Demand}Filters.php` | فیلتر AND/OR، `without('amenity-N')`/`without('tag-N')`، چیپ‌ها |
| `laravel/resources/views/components/{amenities-form,tags-form}.blade.php` (جدید) | کامپوننت مشترک فرم برای ملک/مشتری/تقاضا |
| `laravel/resources/views/{customers,demands}/partials/_form.blade.php` | استفاده از دو کامپوننت |
| `laravel/resources/views/{customers,demands}/{index,show}.blade.php`، `demands/partials/_card.blade.php` | فیلتر و چیپ؛ نمایش در جزئیات و کارت |
| `laravel/public/css/app.css` | چیپ فیلتر و ردیف برچسب کارت تقاضا (رفع نقص هم‌ترازی) |
| `laravel/tests/Feature/Customers/{CustomerAmenitiesTagsTest,CustomerMergeTest}.php` | ۱۵ + ۱ آزمون |
| `laravel/tests/Feature/Demands/DemandAmenitiesTagsTest.php` | ۱۳ آزمون |

## شاهد پذیرش
| معیار | شاهد |
|---|---|
| ۱–۵. چهار pivot، روابط دوطرفه، بدون `agency_id`، حذف آبشاری | ✅ آزمون‌های pivot و `migrate:rollback --step=4` + `migrate` |
| ۶–۹. اعتبارسنجی سقف ۵۰/۱۰، `distinct`، `exists` آژانس/فعال، پیام فارسی | ✅ آزمون‌های `..._rejected` در هر دو فایل |
| ۱۰–۱۲. `sync` ثبت/ویرایش، پیش‌انتخاب فرم، عدم نشت آژانس دیگر | ✅ آزمون + مرورگر: `{"checked":["1","3"],"tags":["1"]}` |
| ۱۳. اجتماع در ادغام مشتری | ✅ `test_merge_unions_amenities_and_tags_without_detaching_the_survivor` |
| ۱۴–۱۶. فیلتر AND/OR، چیپ و حذف تک‌تک، `idList` | ✅ آزمون واحد فیلتر + مرورگر: حذف واقعی چیپ → `?amenities[0]=1&amenities[1]=3&tags[0]=2` |
| ۱۷–۱۸. نمایش در صفحهٔ مشتری و کارت تقاضا؛ عدم سرریز | ✅ مرورگر: ۳ برچسب + «+N» + «N امکان»؛ `overflow:false` در ۱۴۴۰/۳۹۰ |
| ۱۹. مجموعهٔ سبز، Pint، rollback/migrate | ✅ ۵۹۳ / ۲۲۳۹، EXIT=0؛ `{"tool":"pint","result":"passed"}` |

## نکات باز
- دو فایل `properties/partials/_amenities-form.blade.php` و `_tags-form.blade.php` پس از انتقال به کامپوننت مشترک ابتدا حذف و سپس به‌عنوان پوستهٔ سازگاری بازسازی شدند؛ هیچ ارجاعی به آن‌ها نمانده و می‌توان در وظیفه‌ای جدا با تأیید پاکشان کرد.
- جمع‌شدن امکانات/برچسب در صفحهٔ ادغام افزوده‌ای فراتر از متن پلن است (پلن این را «سؤال ۳» باز گذاشته بود) و در گزارش بازبینی افشا شده.
- استقرار روی `failyar.ir` انجام نشده؛ چهار migration فقط `CREATE TABLE` است.

## گام بعدی
وظیفه **تمام شد** (PASS). از `07_TASKS/NEXT-ACTIONS.md`: TASK-022 (دلیل بستن تقاضا — با تأیید migration) یا گام ۴ (آژانس خودت به‌عنوان مشتری صفر — واردکردن دادهٔ واقعی).

---

# وظیفهٔ قبلی

## شناسه
TASK-020 — **Done (PASS)**

## عنوان
گام ۹ — آیتم‌های کوچک UX: تعداد ارتباط روی کارت تقاضا، فیلتر تقاضاهای دارای ملک سازگار، مرتب‌سازی کشیدنی تنظیمات، جست‌وجوی متنی برچسب‌ها

## وضعیت
**تکمیل‌شده — PASS دور ۱ (۲۰۲۶-۱۲-۲۱).**
> ۵۶۴ تست / ۲۱۱۲ assert، EXIT=0 (پایه ۵۵۳/۲۰۶۳ — ۱۱ آزمون تازه، هیچ آزمونی حذف یا تضعیف نشد). `pint --dirty` پاس. گزارش: `07_TASKS/REVIEW-TASK-020.md`؛ پلن: `07_TASKS/PLAN-TASK-020.md`؛ تصمیم ۵۷.
> بررسی مرورگر واقعی (Chrome headless + CDP) روی کپی `/tmp/crm020-verify/browser.sqlite`: **۲۳ بررسی پاس (۱۴۴۰) + ۷ بررسی پاس (۳۹۰) / ۰ خطا** — کشیدن واقعی ردیف با ورودی CDP، فیلتر سازگار، زیررشتهٔ برچسب، بدون سرریز و بدون خطای کنسول.
> مستقر شده روی `failyar.ir` (۲۰۲۶-۱۲-۲۲، بستهٔ گام ۹)؛ بدون migration.

## هدف
چهار آیتم کوچک UX از گام ۹ را بدون تغییر ساختار دیتابیس تحویل دهد: مشاور در فهرست تقاضا ببیند چند ملک متصل دارد، بتواند نمای کلی تطبیق را به تقاضاهای واقعاً دارای کاندید محدود کند، ترتیب امکانات/برچسب‌ها را با کشیدن بچیند، و در فرم ملک برچسب را با تایپ پیدا کند.

## منابع
- `07_TASKS/PLAN-TASK-020.md` — پلن، تصمیم‌ها و ۱۵ معیار پذیرش
- `07_TASKS/REVIEW-TASK-020.md` — گزارش بازبینی
- `02_ARCHITECTURE/DECISIONS.md` — تصمیم ۵۷ (این وظیفه)، تصمیم ۳۹ (نمای کلی تطبیق)، تصمیم ۴۰ (قواعد تطبیق)، تصمیم ۱۵ (دامنهٔ دسترسی)، تصمیم ۴۶ (`Assets::url`)

## تصمیم‌های تأییدشدهٔ کاربر
- دامنه: TASK-020 فقط آیتم‌های ۱، ۲، ۴، ۵؛ آیتم ۳ (امکانات/برچسب مشتری و تقاضا) → TASK-021 و آیتم ۶ (دلیل بستن) → TASK-022، هر دو با migration و تأیید جداگانه.
- «سازگار» در فیلتر = حداقل یک ملک با وضعیت `match`؛ `unknown` شامل نمی‌شود.
- تعداد اتصال فقط وقتی بزرگ‌تر از صفر است نمایش داده می‌شود.
- `laravel/boost` (dev) نصب‌شده می‌ماند.

## چه ساخته شد
| فایل | نقش |
|---|---|
| `laravel/app/Http/Controllers/DemandController.php` | `withCount('matches')` در `index` |
| `laravel/app/Http/Controllers/CustomerController.php` | `withCount('matches')` در تب تقاضاهای `show` |
| `laravel/resources/views/demands/partials/_card.blade.php` | ردیف «اتصال» فقط با `matches_count > 0`؛ آرشیوشده بی‌لینک |
| `laravel/app/Http/Controllers/MatchingOverviewController.php` | پارامتر `compatible` بر پایهٔ شمارش `match` |
| `laravel/resources/views/matching/index.blade.php` | چک‌باکس فیلتر، حالت خالی مخصوص فیلتر، `@push('scripts')` برای `properties.js` |
| `laravel/app/Support/SortOrder.php` (جدید) | `matchesSet()` + `persist()` در یک تراکنش |
| `laravel/app/Http/Controllers/Settings/{Amenity,Tag}Controller.php` | متد `sort` با `authorize('reorder', ...)` و تطبیق دقیق مجموعهٔ شناسه‌ها |
| `laravel/routes/web.php` | `settings.amenities.sort` و `settings.tags.sort` |
| `laravel/public/js/settings-sort.js` (جدید) | drag & drop بومی؛ `fetch` با CSRF؛ خطا ← بازخوانی صفحه |
| `laravel/resources/views/settings/{amenities,tags}/index.blade.php` | `data-sortable`، دستهٔ کشیدن، راهنمای `hidden` تا اجرای JS |
| `laravel/resources/views/components/icon.blade.php` | آیکون `grip` |
| `laravel/resources/views/properties/partials/_tags-form.blade.php` | حذف `<datalist>`؛ listbox با گزینه‌های سرور-رندرشده |
| `laravel/public/js/amenities-tags.js` | فیلتر زیررشته‌ای، ناوبری کلید، حذف گزینه‌های انتخاب‌شده |
| `laravel/public/css/app.css` | فقط افزودن: listbox، دستهٔ کشیدن، حالت dragging/saving |
| `laravel/tests/Feature/Demands/DemandTest.php` | +۳ آزمون شمارش اتصال |
| `laravel/tests/Feature/Demands/DemandMatchingTest.php` | +۲ آزمون فیلتر سازگار |
| `laravel/tests/Feature/Settings/{Amenity,Tag}SettingsTest.php` | +۳ آزمون هر ماژول (ترتیب کشیدنی، payload نامعتبر، مجوز) |

## شاهد پذیرش
| معیار | شاهد |
|---|---|
| ۱–۳. تعداد اتصال، آرشیو بی‌لینک، `withCount` بدون N+1 | ✅ سه آزمون DemandTest + مرورگر: «۱ ملک متصل» با لینک `demands/10/matching` |
| ۴–۶. فیلتر سازگار، حالت خالی، هم‌راستا با `visibleTo` | ✅ دو آزمون DemandMatchingTest + مرورگر: `compatible=1`، حذف تقاضای بی‌کاندید |
| ۷–۱۰. ترتیب کشیدنی، رد payload، مجوز، حفظ دکمه‌های بالا/پایین | ✅ سه آزمون هر ماژول + مرورگر: کشیدن واقعی CDP و ماندگاری پس از reload، `forms=6` |
| ۱۱–۱۲. زیررشتهٔ برچسب، نبود تکرار، سقف ۱۰ | ✅ مرورگر: «سا» → فقط «نوساز»، ArrowDown+Enter چیپ می‌سازد؛ `PropertyAmenitiesTagsTest` سبز |
| ۱۳–۱۴. مجموعهٔ سبز و Pint | ✅ ۵۶۴ / ۲۱۱۲، EXIT=0؛ `{"tool":"pint","result":"passed"}` |
| ۱۵. مرورگر واقعی ۱۴۴۰/۳۹۰ | ✅ ۲۳ + ۷ بررسی پاس، `consoleErrors:[]` |

## نکات باز
- آیتم ۳ و ۶ گام ۹ در این وظیفه نیستند؛ در `NEXT-ACTIONS.md` به TASK-021 و TASK-022 تبدیل شدند (migration + تأیید انسانی).
- جابه‌جایی با صفحه‌کلید از همان دکمه‌های بالا/پایین انجام می‌شود؛ کشیدن ماوس/لمس است.
- استقرار روی `failyar.ir` انجام نشده؛ این وظیفه migration ندارد.

## گام بعدی
وظیفه **تمام شد** (PASS). از `07_TASKS/NEXT-ACTIONS.md`: TASK-021/TASK-022 (با تأیید migration) یا گام ۴ (آژانس خودت به‌عنوان مشتری صفر — واردکردن دادهٔ واقعی).

---

# وظیفهٔ قبلی

## شناسه
TASK-019 — **Done (PASS)**

## عنوان
تطبیق معکوس (ملک ← تقاضا)، امتیازدهی ۰–۱۰۰ و نشان «ملک تازه» — گام ۸

## وضعیت
**تکمیل‌شده — PASS دور ۱ (۲۰۲۶-۱۲-۲۰).**
> ۵۵۳ تست / ۲۰۶۳ assert، EXIT=0 (پایه ۵۲۸/۱۹۸۴ — ۲۵ آزمون تازه، هیچ آزمونی حذف یا تضعیف نشد). `pint --test` روی فایل‌های تغییرکرده پاس. گزارش: `07_TASKS/REVIEW-TASK-019.md`؛ پلن: `07_TASKS/PLAN-TASK-019.md`؛ تصمیم ۵۶.
> بررسی مرورگر واقعی (Chrome headless + CDP) روی کپی `/tmp/crm-019-browser.sqlite`: **۲۴ بررسی پاس / ۰ خطا** — اتصال واقعی از جهت معکوس، کاهش شمارش تازه از ۲ به ۱، تبدیل کارت به فرم قطع اتصال، `overflow:false` در ۱۴۴۰ و ۳۹۰، بدون خطای کنسول.
> مستقر شده روی `failyar.ir` (۲۰۲۶-۱۲-۲۲، بستهٔ گام ۹).

## هدف
مشاور از روی صفحهٔ ملک ببیند کدام تقاضاهای فعال با آن سازگارند، هر نتیجه امتیازی از ۱۰۰ بگیرد و بر همان اساس مرتب شود، و ملکی که پس از ثبت تقاضا اضافه شده با نشان «ملک تازه» مشخص شود — بدون اتصال خودکار و بدون تغییر قواعد جداسازی آژانس.

## منابع
- `07_TASKS/PLAN-TASK-019.md` — پلن و ۱۸ معیار پذیرش (پاسخ چهار سؤال تأیید در همین فایل)
- `07_TASKS/REVIEW-TASK-019.md` — گزارش بازبینی
- `02_ARCHITECTURE/DECISIONS.md` — تصمیم ۵۶ (این وظیفه)، تصمیم ۴۰ (قواعد تطبیق و عدم ذخیرهٔ وضعیت)، تصمیم ۳۹ (نمای کلی)، تصمیم ۱۵ (دامنهٔ دسترسی)

## تصمیم‌های تأییدشدهٔ کاربر
- **جهت‌داری امتیاز:** بله — هرچه به کف بازه نزدیک‌تر، ضریب بالاتر (۱ در کف تا ۰٫۷ در سقف).
- **وزن‌ها:** فروش قیمت ۶۰ / متراژ ۴۰؛ رهن و اجاره ودیعه ۳۵ / اجارهٔ ماهانه ۳۵ / متراژ ۴۰.
- **پنجرهٔ تازه:** ۷ روز، ثابت نام‌دار `FRESH_DAYS`.
- **دامنهٔ اعلان:** فقط درون‌برنامه‌ای (نشان، شمارش، کارت کناری). مرکز اعلان و پیامک/ایمیل خارج از دامنه، وظیفهٔ جدا.
- **هم‌ترازی مستندات:** `REQUIREMENTS.md` و `FEATURES.md` در همین وظیفه اصلاح شدند.

## چه ساخته شد
| فایل | نقش |
|---|---|
| `laravel/app/Support/DemandMatching.php` | `evaluate()` (وضعیت + دلیل + امتیاز)، `score()`، `isFresh()`، `FRESH_DAYS = 7`، جدول وزن‌ها، باندهای وضعیت، `counts(..., $connectedIds)`، `summarize()` با یک کوئری اتصال |
| `laravel/app/Support/PropertyMatching.php` (جدید) | نامزدهای معکوس (`visibleTo()->active()` هم‌بخش و هم‌نوع، سقف ۲۰۰)، ساخت کارت، شمارش، فیلترهای هم‌پوشانی بازه |
| `laravel/app/Http/Controllers/PropertyMatchingController.php` (جدید) | `show` با مجوز `matching`، فیلتر محدوده/قیمت/متراژ، صفحه‌بندی ۲۴ |
| `laravel/app/Http/Controllers/DemandMatchingController.php` | امتیاز و تازگی روی کارت‌ها، مرتب‌سازی امتیاز نزولی، پاس‌دادن `connectedIds` به `counts()` (رفع نقص شمارش تازه) |
| `laravel/app/Http/Controllers/PropertyController.php` | `matchingSummary` برای کارت کناری |
| `laravel/app/Policies/PropertyPolicy.php` | `matching()` |
| `laravel/app/Models/Property.php` | رابطهٔ `matches()` |
| `laravel/routes/web.php` | `GET /properties/{property}/matching` با نام `properties.matching` |
| `laravel/resources/views/properties/matching.blade.php` (جدید) | صفحهٔ معکوس: خلاصهٔ ملک، راهنما، فیلتر، شبکه، صفحه‌بندی |
| `laravel/resources/views/properties/partials/_demand_match_card.blade.php` (جدید) | کارت تقاضا: پیل امتیاز، نشان «ملک تازه»، مشتری، دلیل، اتصال/قطع اتصال/غیرفعال |
| `laravel/resources/views/properties/show.blade.php` | کارت کناری زندهٔ «تطبیق با تقاضا» |
| `laravel/resources/views/demands/matching.blade.php` | پیل امتیاز، نشان «ملک تازه»، شمارندهٔ تازه در راهنما |
| `laravel/resources/views/matching/index.blade.php` | چهارمین آمار «ملک تازه» |
| `laravel/public/css/app.css` | فقط افزودن: `.match-score`، `.match-fresh-badge`، `.match-card__client`، `.side-card__fresh`، `.overview-stat--fresh` |
| `laravel/tests/Unit/DemandMatchingScoreTest.php` (جدید) | ۱۱ آزمون فرمول و جهت‌داری و باندها |
| `laravel/tests/Feature/Properties/PropertyMatchingTest.php` (جدید) | ۱۴ آزمون صفحهٔ معکوس، مجوز، جداسازی آژانس، اتصال، تازگی |

## شاهد پذیرش
| معیار | شاهد |
|---|---|
| ۱. کارت کناری زنده و شمارش واقعی | ✅ `test_property_detail_side_card_shows_real_counts_and_live_link` + مرورگر: «۳ تقاضای سازگار از ۳ تقاضای هم‌بخش» |
| ۲. فقط تقاضای فعال همان آژانس/بخش/نوع | ✅ `test_reverse_page_lists_only_active_demands_of_same_agency_section_and_deal` |
| ۳. تقارن دو جهت | ✅ `test_same_pair_yields_same_status_and_score_in_both_directions` (همان `evaluate()`) |
| ۴. امتیاز + دلیل سه‌وضعیتی | ✅ `.match-score` + `.match-card__reason`؛ مرورگر: پیل ۹۴/۸۸/۷۸ |
| ۵. بدون بازه = ۲۵ | ✅ `test_demand_without_any_range_scores_25` |
| ۶. ارزان‌تر امتیاز بالاتر | ✅ `test_cheaper_property_scores_higher_within_same_range` + `test_rent_floor_is_100_and_cap_81` |
| ۷. ترتیب نزولی و نبود تناقض | ✅ `test_results_are_ordered_by_score_descending` + `test_status_and_score_never_contradict` |
| ۸–۹. سه شرط تازگی | ✅ `test_fresh_badge_appears_for_newer_property_and_hides_when_connected` + `..._is_absent_for_older_property_and_for_property_older_than_window`؛ مرورگر: شمارش ۲→۱ پس از اتصال |
| ۱۰. شمارش تازه در `/matching` | ✅ `test_overview_shows_fresh_count_next_to_three_way_stats` |
| ۱۱–۱۲. اتصال معکوس و ردهای آن | ✅ `test_connect_from_reverse_page_creates_match_with_agency_and_user` + `test_reverse_page_connect_rejects_duplicate_closed_archived_and_mismatch` |
| ۱۳–۱۶. جداسازی آژانس، ۴۰۴، `ACCESS_OWN`، مهمان | ✅ سه آزمون اختصاصی |
| ۱۷. کل مجموعه سبز | ✅ ۵۵۳ تست / ۲۰۶۳ assert، EXIT=0 |
| ۱۸. مرورگر واقعی ۱۴۴۰/۳۹۰ | ✅ ۲۴ بررسی پاس، `overflow:false`، `consoleErrors:[]` |

## نکات باز
- مرکز اعلان درون‌برنامه‌ای (زنگ سرصفحه، جدول `notifications`، وضعیت خوانده‌شده) و کانال پیامکی/ایمیلی ساخته نشدند؛ در بک‌لاگ به‌عنوان وظیفهٔ جدا ثبت شد.
- استقرار روی `failyar.ir` انجام نشده؛ بدون migration است و فقط فایل‌ها همراه استقرار بعدی می‌روند.
- سقف ۲۰۰ نامزد پیش از صفحه‌بندی؛ برای آژانس‌های بزرگ‌تر باید به کوئری صفحه‌بندی‌شده منتقل شود.

## گام بعدی
وظیفه **تمام شد** (PASS). از `07_TASKS/NEXT-ACTIONS.md`: گام ۹ (آیتم‌های کوچک UX) یا گام ۴ (آژانس خودت به‌عنوان مشتری صفر — واردکردن دادهٔ واقعی).

---

# وظیفهٔ قبلی

## شناسه
TASK-018 — **Done (PASS)**

## عنوان
ادغام کامل مشتری: انتقال ملک/تقاضا/پیگیری و انتخاب مقدار برنده

## وضعیت
**تکمیل‌شده — PASS دور ۱ (۲۰۲۶-۱۲-۲۰).**
> ۵۲۸ تست / ۱۹۸۴ assert، EXIT=0 (پایه ۵۰۳/۱۸۸۸ — ۲۵ آزمون تازه، هیچ آزمونی حذف نشد). گزارش: `07_TASKS/REVIEW-TASK-018.md`.
> `GET/POST /customers/{customer}/merge`؛ انتقال `properties`/`demands`/`follow_ups` با `withTrashed()` در یک `DB::transaction` با `lockForUpdate()`؛ جمع `type`، پیوند `notes`، انتخاب `name` و `assigned_user_id`؛ شمارهٔ رکورد ماندگار برنده است؛ بازنده حذف نرم می‌شود و `merged_into_id` پر می‌شود؛ بازگردانی رکورد ادغام‌شده رد می‌شود.
> بررسی مرورگر واقعی (Chrome headless + CDP): جریان کامل ادغام با دو مشتری نمونه پاس شد؛ `overflow:false` در ۱۴۴۰ و ۳۹۰ روی صفحهٔ ادغام، فهرست آرشیو و جزئیات مشتری.
> مستقر شده روی `failyar.ir` (۲۰۲۶-۱۲-۲۲)؛ migration `merged_into_id` در همان بسته اجرا شد.

## هدف
مدیر آژانس یا مشاور مالک دو رکورد بتواند دو مشتری تکراری با شماره‌های متفاوت را از خود رابط کاربری در یک رکورد ادغام کند، بدون ابزار پایگاه داده و با همان قواعد جداسازی آژانس.

## منابع
- `07_TASKS/PLAN-TASK-018.md` — پلن و ۱۸ معیار پذیرش
- `07_TASKS/REVIEW-TASK-018.md` — گزارش بازبینی
- `02_ARCHITECTURE/DECISIONS.md` — تصمیم ۵۵ (این وظیفه)، تصمیم ۶ (حذف نرم)، تصمیم ۳۵ (قفل سخت شماره)، تصمیم ۵۴ (آرشیو و بازگردانی)

## چه ساخته شد
| فایل | نقش |
|---|---|
| `laravel/database/migrations/2026_12_20_000010_add_merged_into_id_to_customers_table.php` | ستون nullable خودارجاع `merged_into_id` + کلید خارجی + ایندکس `(agency_id, merged_into_id)` |
| `laravel/app/Models/Customer.php` | `mergedInto()`/`mergedFrom()` با `withTrashed()`، `isMerged()`، cast |
| `laravel/app/Http/Controllers/CustomerMergeController.php` | `create` (فرم و تفاوت‌ها) و `store` (تراکنش ادغام)؛ طرف دوم با `visibleTo()`، مجوز `update` روی هر دو رکورد |
| `laravel/app/Http/Requests/MergeCustomerRequest.php` | اعتبارسنجی طرف دوم، `name_source`، `assigned_user_id`، `confirm`؛ رد ادغام با خودش |
| `laravel/app/Http/Controllers/CustomerController.php` | رد بازگردانی رکورد ادغام‌شده؛ بارگذاری `mergedInto` در فهرست |
| `laravel/routes/web.php` | `customers.merge.create` و `customers.merge.store` |
| `laravel/resources/views/customers/merge.blade.php` | صفحهٔ ادغام: دو کارت، انتخاب طرف دوم، جدول تفاوت‌ها، چک‌باکس تأیید و دیالوگ |
| `laravel/resources/views/customers/{show,index}.blade.php` | دکمهٔ «ادغام با مشتری دیگر»؛ برچسب «ادغام‌شده در ...» و حذف دکمهٔ بازگردانی |
| `laravel/public/js/customers.js` | هم‌زمانی نام رکوردها + دیالوگ تأیید مشترک |
| `laravel/tests/Feature/Customers/CustomerMergeTest.php` | ۲۴ آزمون |
| `laravel/tests/Feature/Customers/CustomerRestoreTest.php` | +۱ آزمون (رد بازگردانی رکورد ادغام‌شده) |

## شاهد پذیرش
| معیار | شاهد |
|---|---|
| ۱. ادغام و پرشدن `deleted_at`/`merged_into_id` | ✅ آزمون + مرورگر واقعی: فلش با شمارش انتقال، فلش به صفحهٔ ماندگار |
| ۲–۴. انتقال ملک/تقاضا/پیگیری (فعال و آرشیوشده) | ✅ آزمون‌ها با `withTrashed()`؛ ردیف‌های `demand_property_match` سالم |
| ۵–۷. جمع نوع، پیوند یادداشت، انتخاب `name` و `assigned_user_id` | ✅ آزمون‌های `name_source=other`، keep/none/id |
| ۸–۱۰. رد آرشیوشده، آژانس دیگر ۴۰۴، خود-ادغام | ✅ آزمون‌ها + `visibleTo()->findOrFail()` + `after()` |
| ۱۱–۱۳. ۴۰۳ بدون مجوز، مشاور مالک پاس، مهمان → `/login` | ✅ آزمون‌ها |
| ۱۴. بازگردانی رکورد ادغام‌شده رد | ✅ `test_restore_route_rejects_a_merged_customer` + مرورگر: `rejected true` |
| ۱۵. برچسب و نبود دکمهٔ بازگردانی | ✅ `customers/index.blade.php:147,210` + مرورگر واقعی |
| ۱۶. شمارهٔ بازنده قفل می‌ماند | ✅ آزمون + مرورگر واقعی |
| ۱۷. کل مجموعه سبز | ✅ ۵۲۸ تست / ۱۹۸۴ assert، EXIT=0 |
| ۱۸. مرورگر واقعی ۱۴۴۰/۳۹۰ | ✅ `overflow:false` در شش حالت؛ دو FAIL اسکریپتی در `REVIEW-TASK-018.md` بخش ۵ مستند شد |

## نکات باز
- اجرای پایانی مرورگر با جفت مشتری تازه ممکن نشد چون `database/database.sqlite` در میانهٔ دور خالی شد؛ شمارهٔ رکورد ادغام‌شده قفل می‌ماند (تصمیم ۳۵)، پس آزمون مرورگر دوباره به شمارهٔ جدید نیاز دارد. جریان کامل پیش از آن پاس شده بود.
- استقرار روی `failyar.ir` انجام نشده؛ migration غیرمخرب همراه استقرار بعدی می‌رود.

## گام بعدی
وظیفه **تمام شد** (PASS). از `07_TASKS/NEXT-ACTIONS.md`: گام ۸ (تطبیق معکوس و اعلان) یا گام ۴ (آژانس خودت به‌عنوان مشتری صفر — واردکردن دادهٔ واقعی).

---

# وظیفهٔ قبلی

## شناسه
TASK-017 (بازگردانی مشتری و تقاضا از رابط کاربری)

## عنوان
بازگردانی مشتری آرشیوشده و تقاضای حذف‌شده از رابط کاربری

## وضعیت
**تکمیل‌شده — PASS دور ۱ پس از اصلاح یافتهٔ F1 (۲۰۲۶-۱۲-۱۸).**
> ۵۰۳ تست / ۱۸۸۸ assert، EXIT=0 (پایه ۴۷۲/۱۷۸۱ — ۳۱ آزمون تازه، هیچ آزمونی حذف نشد). گزارش بازبینی: `07_TASKS/REVIEW-TASK-017.md`.
> بررسی مرورگر واقعی (Chrome headless + CDP) در ۱۴۴۰ و ۳۹۰ روی `/customers?archived=1` و `/demands?archived=1`: بدون سرریز افقی، بدون خطای کنسول؛ کلیک واقعی روی بازگردانی هر دو رکورد → `deleted_at` برابر NULL و رکورد در فهرست پیش‌فرض.
> مستقر شده روی `failyar.ir` (۲۰۲۶-۱۲-۲۲، بستهٔ گام ۹).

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
