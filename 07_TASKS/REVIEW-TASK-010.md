# Review Report — TASK-010: ثبت و مدیریت تقاضاها + تطبیق ساده

> تاریخ: ۲۰۲۶-۱۲-۱۲ · بازبین: crm-reviewer (نشست بازبینی هماهنگ‌کننده) · دور: ۱
> نتیجهٔ نهایی: **PASS** (پس از اصلاح یافته‌های F1 تا F7 در همین دور)

---

## ۱. دامنهٔ بازبینی

- مایگریشن‌های `demands` و `demand_property_match`، مدل‌های `Demand`/`DemandPropertyMatch`، `DemandPolicy`، کنترلرهای `DemandController`، `DemandMatchingController` و `MatchingOverviewController`.
- `DemandOptions`، `DemandMatching`، `DemandFilters`، فرم‌های درخواست `StoreDemandRequest`/`UpdateDemandRequest`.
- ویوهای `demands/*`، `matching/index`، `public/js/demands.js`، CSS افزوده‌شده، ناوبری، شمارندهٔ داشبورد و تب تقاضاهای مشتری.
- آزمون‌های `tests/Unit/{DemandOptionsTest,DemandFiltersTest,DemandMatchingTest,NavigationTest}.php` و `tests/Feature/Demands/{DemandTest,DemandMatchingTest}.php`.
- تطابق با تصمیم‌های ۸، ۱۰، ۱۵، ۳۷، ۳۸، ۳۹، ۴۰ و معیارهای پذیرش `CURRENT_TASK.md`.

---

## ۲. یافته‌ها

| کد | شدت | وضعیت | یافته |
|---|---|---|---|
| F1 | متوسط | اصلاح شد | ویژگی `hidden` روی `[data-rent-group]` بی‌اثر بود؛ `.form-grid { display: grid }` بر `display:none` پیش‌فرض غلبه می‌کرد و فیلدهای اجاره در تقاضای فروش دیده می‌شدند. قاعدهٔ سراسری `[hidden] { display: none !important; }` به ابتدای شیت اضافه شد (همان کلاس خطای TASK-009، این بار به شکل ریشه‌ای). |
| F2 | کم | اصلاح شد | textarea یادداشت فقط `form-textarea` داشت و `form-input` نداشت؛ کادر باریک و بی‌استایل رندر می‌شد. کلاس اضافه شد. |
| F3 | متوسط | اصلاح شد | آیتم «مشتریان» سایدبار با وجود تکمیل TASK-009 همچنان غیرفعال بود؛ فعال شد و آزمون‌های `NavigationTest`/`DashboardTest` به‌روزرسانی شدند. |
| F4 | کم | اصلاح شد | `DemandOptions::priceSummary` واحد را دوبار تکرار می‌کرد («۳ میلیارد تا ۶ میلیارد») و `areaSummary` رقم اعشار را ناهم‌خوان نشان می‌داد. واحد مشترک یک‌بار و رقم اعشار حداکثری اعمال شد. |
| F5 | کم | اصلاح شد | کارت تطبیق با مرجع فاصله داشت (بدون کاور، ردیف‌های جدولی به‌جای بدنهٔ وسط‌چین). کاور رنگی با کد ملک/آیکن خانه/پیل وضعیت، بدنهٔ وسط‌چین با قیمت درشت و دلیل رنگی مطابق مرجع بازسازی شد. |
| F7 | متوسط | اصلاح شد | صفحهٔ تطبیق تقاضای بسته هیچ هشداری نداشت و دکمهٔ اتصال فعال دیده می‌شد؛ کلیک به خطا می‌خورد. نوار هشدار با دکمهٔ «باز کردن تقاضا» و دکمهٔ غیرفعال «تقاضا بسته است» اضافه شد و آزمون صفحهٔ بسته نوشته شد. |
| F6 | متوسط | اصلاح شد | شکاف پوشش آزمون: مشاور `access_scope=agency` می‌توانست تقاضای همکار را ببیند، اما آزمونی نبود که ثابت کند ویرایش/بستن/اتصال برایش ۴۰۳ است. دو آزمون منفی اضافه شد؛ Policy درست بود. |

در بازبینی رابط، صفحهٔ تطبیق تقاضای بسته هیچ هشداری نداشت و دکمهٔ اتصال فعال دیده می‌شد؛ نوار هشدار با دکمهٔ «باز کردن تقاضا» و دکمهٔ غیرفعال «تقاضا بسته است» اضافه شد (F7 در همین دور). هیچ یافتهٔ امنیتی یا نقض جداسازی آژانس یافت نشد.

### اصلاح‌ها

- `public/css/app.css`: قاعدهٔ سراسری `[hidden]`, بازطراحی کارت تطبیق (کاور/بدنه/دلیل رنگی)، تراز فوتر.
- `resources/views/demands/partials/_form.blade.php`: `form-input` روی textarea؛ مقدار اولیهٔ امن برای فرم ایجاد (`$demand?->`).
- `resources/views/demands/matching.blade.php`: ساختار کارت کاور‌دار.
- `app/Support/DemandOptions.php`: واحد مشترک در خلاصهٔ قیمت، رقم اعشار یکسان در متراژ.
- `app/Support/Navigation.php`: فعال‌شدن «مشتریان».
- آزمون‌های جدید: `test_agent_with_agency_scope_can_see_but_not_manage_colleague_demand`، `test_agent_cannot_connect_property_to_colleague_demand` و `test_closed_demand_page_explains_and_disables_connect`.
- `resources/views/demands/matching.blade.php` + CSS: نوار هشدار تقاضای بسته (`.demand-hint--warning`، `.link-button`) و دکمهٔ غیرفعال «تقاضا بسته است».

---

## ۳. معیارهای پذیرش

| # | معیار | نتیجه | شاهد |
|---|---|---|---|
| ۱ | مایگریشن‌ها بدون خطا با ایندکس و FK | ✅ | `2026_12_12_000006` و `..._000007`؛ `php artisan migrate` موفق |
| ۲ | تقاضا فقط برای مشتری همان آژانس؛ آژانس دیگر ۴۰۴ | ✅ | `test_customer_of_another_agency_is_rejected`، `test_demand_of_another_agency_is_not_found` |
| ۳ | CRUD مدیر + بستن/باز کردن؛ مشاور طبق Policy | ✅ (پس از F6) | `test_manager_can_update_demand`، `test_close_and_reopen_flip_status`، `test_agent_with_own_scope_sees_only_assigned_demands`، `test_agent_with_agency_scope_can_see_but_not_manage_colleague_demand` |
| ۴ | فهرست با فیلتر بخش/وضعیت، جست‌وجو، صفحه‌بندی ۲۰، حالت خالی | ✅ | `test_filters_narrow_the_demand_list`، `DemandFiltersTest`، بررسی مرورگر |
| ۵ | `min_price ≤ max_price` و `min_area ≤ max_area` سمت سرور | ✅ | `test_range_validation_rejects_min_above_max` |
| ۶ | تقاضای بسته در تطبیق پذیرفته نمی‌شود و باز کردن ممکن است | ✅ | `test_closed_demand_cannot_accept_connection`، `test_closed_demand_page_explains_and_disables_connect`، `test_close_and_reopen_flip_status` |
| ۷ | تطبیق: ملک فعال هم‌بخش/هم‌نوع معامله با سه وضعیت و دلیل | ✅ | `test_matching_page_shows_three_way_statuses_and_disables_mismatch`، `test_candidates_are_limited_to_same_section_and_deal_type`، `DemandMatchingTest` (۱۰ حالت) |
| ۸ | اتصال فقط با اقدام صریح؛ تکرار ممنوع؛ قطع اتصال | ✅ | `test_connect_creates_match_for_current_agency_and_user`، `test_duplicate_connection_is_rejected`، `test_disconnect_removes_the_match`، `test_mismatched_property_cannot_be_connected`، `test_archived_property_cannot_be_connected` |
| ۹ | تب تقاضاهای مشتری و شمارندهٔ داشبورد با دادهٔ واقعی | ✅ | `resources/views/customers/show.blade.php`، `CustomerController@show`، بررسی مرورگر تب تقاضاها |
| ۱۰ | جداسازی آژانس در همهٔ مسیرها با آزمون منفی | ✅ | `test_property_of_another_agency_is_not_found`، `test_demand_of_another_agency_is_not_found`، `test_customer_of_another_agency_is_rejected` |
| ۱۱ | `php artisan test` کامل پاس | ✅ | ۲۶۳ تست، ۹۸۶ assert، EXIT=0 |
| ۱۲ | بررسی مرورگر ۱۴۴۰ و ۳۹۰ بدون خطا/سرریز | ✅ | Chrome headless (CDP) روی ۹ صفحه‌حالت؛ `overflowX=false` در همه، `consoleErrors=[]` |
| ۱۳ | مستندات و گزارش بازبینی | ✅ | همین گزارش + CHANGELOG/BACKLOG/STATE/SCREENS/DECISIONS/DATABASE_SCHEMA |

---

## ۴. آزمون‌های افزوده در این دور

```
tests/Unit/DemandOptionsTest.php      ۵ تست  (خلاصهٔ قیمت/متراژ، برچسب، خط خلاصه)
tests/Unit/DemandFiltersTest.php      ۳ تست  (ورودی ناسالم، چیپ، حذف فیلتر)
tests/Unit/DemandMatchingTest.php    ۱۰ تست  (سه‌گانه، اولویت ناسازگاری، شمارش)
tests/Feature/Demands/DemandTest.php ۱۷ تست  (CRUD، Policy، جداسازی، اعتبارسنجی)
tests/Feature/Demands/DemandMatchingTest.php ۱۲ تست (وضعیت‌ها، اتصال/قطع، گاردها، تقاضای بسته)
```

جمع کل: ۴۷ تست جدید؛ ۲۶۳ تست در کل پروژه.

---

## ۵. بررسی مرورگر (Chrome headless + CDP)

| صفحه | ۱۴۴۰ | ۳۹۰ |
|---|---|---|
| `/demands` | ۴ ستون، بدون سرریز | ۱ ستون |
| `/demands/create` | گروه اجاره پنهان در فروش، نمایش در رهن، برچسب «بودجه/ودیعه» | ستون‌بندی تک، بدون سرریز |
| `/demands/1/matching` | ۴ کارت، ۱ مطابق / ۱ نامشخص / ۲ ناسازگار، دکمهٔ غیرفعال برای ناسازگار | ۱ ستون |
| `/matching` | ۲ کارت تقاضا با شمارش‌ها | ۱ ستون |
| `/customers/{id}` تب تقاضاها | کارت واقعی + «افزودن تقاضا» | — |

شواهد تعاملی: اتصال ملک → «ملک به تقاضا متصل شد.» و دکمهٔ «متصل شده — قطع اتصال»؛ قطع اتصال → «اتصال ملک قطع شد.»؛ راهنمای نوع مشتری برای مالک ظاهر می‌شود و نوع را تغییر نمی‌دهد.

---

## ۶. انحراف‌های آگاهانه از مرجع

1. **کارت تطبیق**: مرجع رنگ کاور را تصادفی/تزئینی تغییر می‌دهد؛ اینجا رنگ کاور معنادار است (سبز=مطابق، کهربایی=نامشخص، خاکستری=ناسازگار) تا وضعیت از فاصله هم خوانده شود.
2. **کارت تقاضا**: دکمه‌های «ویرایش/بستن/حذف» زیر دکمهٔ اصلی اضافه شد؛ مرجع فقط «مشاهدهٔ تطبیق» و «بازکردن تقاضا» دارد. بدون این‌ها مدیریت تقاضا از رابط ممکن نبود.
3. **بازهٔ اجاره**: مرجع فقط «رهن/اجاره» را در بودجه نشان می‌دهد؛ طبق تصمیم ۳۷ ودیعه و اجارهٔ ماهانه جدا شدند.
4. **نمای کلی تطبیق** طبق تصمیم ۳۹ سه شمارش (مطابق/نامشخص/ناسازگار) و «از N ملک هم‌بخش» را نشان می‌دهد؛ مرجع این صفحه را ندارد.

---

## ۷. نتیجه

PASS. همهٔ ۱۳ معیار پذیرش با شاهد بسته شد؛ هیچ یافتهٔ باز بحرانی/بالا نمانده است. تنها مورد باز (restore تقاضای حذف‌شده از رابط) در بک‌لاگ ثبت شد.
