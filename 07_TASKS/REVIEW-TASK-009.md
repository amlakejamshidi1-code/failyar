# Review Report — TASK-009: ثبت و مدیریت مشتریان

> تاریخ: ۲۰۲۶-۱۲-۱۲ · بازبین: crm-reviewer (نشست بازبینی هماهنگ‌کننده) · دور: ۲
> نتیجهٔ نهایی: **PASS** (پس از اصلاح یافته‌های F1 تا F4 در همین دور)

---

## ۱. دامنهٔ بازبینی

- مایگریشن و مدل `customers`، `CustomerPolicy`، `CustomerController`، فرم‌های درخواست، `CustomerFilters`، ویوها و `public/js/customers.js`.
- آزمون‌های `tests/Feature/Customers/CustomerTest.php` و مسیرهای `routes/web.php`.
- تطابق با تصمیم‌های ۸، ۹، ۱۰، ۱۴، ۱۵، ۳۵ و معیارهای پذیرش `CURRENT_TASK.md`.
- بررسی جانبی: همان قاعدهٔ تصمیم ۱۵ در `PropertyPolicy` (وابستگی TASK-006) نیز آزمون شد.

---

## ۲. یافته‌ها

| کد | شدت | وضعیت | یافته |
|---|---|---|---|
| F1 | بحرانی | اصلاح شد | مشاور با `access_scope=agency` می‌توانست مشتری سایر مشاوران را ویرایش و حذف کند. این نقض تصمیم ۱۵ و معیار پذیرش ۴ بود؛ `update/delete` به `canAccess` وصل بودند. |
| F1b | بحرانی | اصلاح شد | همان نقص در `PropertyPolicy` (TASK-006): مشاور آژانس‌گستر می‌توانست ملک همکار را ویرایش/آرشیو کند. |
| F2 | بالا | اصلاح شد | `/customers/check-phone` نام، شناسه و لینک مشتری سایر مشاوران را به مشاور `own` افشا می‌کرد (نقض تصمیم ۱۰ و ۱۵). |
| F3 | متوسط | اصلاح شد | شمارهٔ مشتری آرشیوشده هنوز در ایندکس یکتا قفل است، اما `check-phone` آن را نمی‌دید؛ کاربر پیام مبهم اعتبارسنجی می‌گرفت و راهی نداشت. |
| F4 | متوسط | اصلاح شد | `merge_target_id` فقط با `exists` بررسی می‌شد؛ می‌شد شمارهٔ آزاد B را با هدف ادغام A فرستاد و نوع/یادداشت فرم روی رکورد A نوشته شود. |
| F5 | کم | باز | مسیر بازگردانی مشتری آرشیوشده (restore) در رابط کاربری وجود ندارد؛ در بک‌لاگ ثبت شد. |

### اصلاح‌ها

- `CustomerPolicy` و `PropertyPolicy`: تفکیک `canAccess` (مشاهده) از `canManage` (ویرایش/حذف/آرشیو/بازگردانی)؛ `canManage` فقط مدیر آژانس یا مالک رکورد (`assigned_user_id`).
- `CustomerController::checkPhone`: جست‌وجو با `withTrashed`، برگرداندن `can_merge` و `archived`، و پنهان‌کردن هویت مشتری (`id/name/url/type_label`) وقتی کاربر مجاز به دیدن آن نیست.
- `CustomerController::mergeInto`: رد ادغام با رکورد آرشیوشده و رد ناهم‌خوانی شمارهٔ فرم با شمارهٔ هدف.
- پنجرهٔ محاوره‌ای: حالت‌های «مشتری همکار» و «مشتری آرشیوشده» با پیام صادقانه و بدون دکمهٔ ادغام/مشاهده؛ دکمهٔ «بستن» اضافه شد.
- CSS: قاعدهٔ `.duplicate-dialog [hidden] { display: none !important; }` — ویژگی `hidden` روی اجزای `display:flex` بی‌اثر بود و در اسکرین‌شات اولیه دیده شد.

---

## ۳. معیارهای پذیرش

| # | معیار | نتیجه | شاهد |
|---|---|---|---|
| ۱ | مایگریشن `customers` با ایندکس و FK | ✅ | مایگریشن `2026_12_11_000005`؛ `php artisan migrate` در تست‌ها |
| ۲ | CRUD کامل مدیر | ✅ | `test_manager_can_*` |
| ۳ | مشاور `own` فقط مشتری خودش (۴۰۴) | ✅ | `test_agent_with_own_scope_only_sees_own_customers`، `test_agent_cannot_update_other_customer` |
| ۴ | مشاور `agency` همه را می‌بیند، فقط مالک را ویرایش/حذف می‌کند | ✅ (پس از F1) | `test_agent_with_agency_scope_*` (جدید) |
| ۵ | یکتایی سخت شماره + پنجرهٔ تکرار + ادغام | ✅ | `test_duplicate_phone_in_same_agency_fails_validation`، `test_merge_into_existing_customer_updates_instead_of_creating` |
| ۶ | نرمال‌سازی شماره | ✅ | `test_phone_normalization_works_for_various_formats` |
| ۷ | نوع سه‌گانه در فرم و فیلتر | ✅ | `test_filter_by_type_works`، `test_type_label_method_returns_correct_labels` |
| ۸ | جست‌وجو/فیلتر با صفحه‌بندی ۲۰ | ✅ | `test_search_by_name_works`، `test_search_by_phone_works`، `test_filter_by_assigned_user_works_for_manager` |
| ۹ | تب‌های جزئیات با جای‌گیرندهٔ «به‌زودی» | ✅ | `resources/views/customers/show.blade.php` + بررسی مرورگر |
| ۱۰ | حذف نرم | ✅ | `test_manager_can_soft_delete_customer`، `test_soft_deleted_customers_excluded_from_index` |
| ۱۱ | جداسازی آژانس (آزمون منفی) | ✅ | `test_customer_from_other_agency_returns_404`، `test_merge_into_another_agency_customer_is_rejected`، `test_check_phone_ignores_customers_from_other_agency` |
| ۱۲ | پاس کامل `php artisan test` | ✅ | ۲۱۶ تست، ۸۵۶ assert، EXIT=0 |
| ۱۳ | بررسی مرورگر ۱۴۴۰ و ۳۹۰ | ✅ | Chrome headless (CDP)؛ سه حالت پنجره در هر دو عرض، بدون سرریز افقی |
| ۱۴ | مستندات و گزارش بازبینی | ✅ | همین گزارش + CHANGELOG/BACKLOG/STATE/SCREENS/DECISIONS |

---

## ۴. آزمون‌های افزوده در این دور

- `test_agent_with_agency_scope_cannot_update_or_delete_another_agents_customer`
- `test_check_phone_hides_identity_of_another_agents_customer`
- `test_check_phone_reports_archived_customer_and_blocks_merge`
- `test_merge_requires_matching_phone`
- `test_agent_with_agency_scope_cannot_modify_another_agents_property` (ویژگی، رگرسیون تصمیم ۱۵)

خروجی واقعی: `{"tool":"phpunit","result":"passed","tests":216,"passed":216,"assertions":856}`

---

## ۵. بررسی مرورگر

- ۱۴۴۰px — مشاور `own` با شمارهٔ مشتری همکار: پنجره باز شد، کارت هویت و دکمه‌های ادغام/مشاهده پنهان، فقط پیام راهنما.
- ۱۴۴۰px — شمارهٔ مشتری آرشیوشده: پیام «مشتری آرشیوشده»، بدون دکمهٔ ادغام.
- ۱۴۴۰px — مدیر با همان شماره: نام «مشتری همکار»، نوع «مالک»، شمارهٔ فارسی، دکمهٔ ادغام فعال (`target=4`).
- ۳۹۰px — همان حالت مشاور: چیدمان تک‌ستونی، بدون اسکرول افقی (`scrollX=false`).
- شمارهٔ آزاد: پنجره باز نمی‌شود.

> پروسهٔ بررسی روی یک کپی از دیتابیس (`/tmp/opencode/verify-009b.sqlite`) اجرا شد و `.env` پس از بررسی به مسیر اصلی برگشت.

---

## ۶. ریسک‌ها و باقی‌مانده

- `restore` مشتری آرشیوشده در رابط نیست (F5 — بک‌لاگ).
- ادغام کامل (انتقال ملک/تقاضا و انتخاب مقدار هر فیلد) در بک‌لاگ است؛ در این وظیفه فقط نوع و یادداشت ادغام می‌شوند (تصمیم ۳۵).
- سیاست جدید `canManage` روی ماژول ملک اعمال شد؛ اگر در آینده «اجازهٔ ویرایش همکار» توسط مدیر لازم شد، نیازمند ستون/جدول مجوز است (تصمیم ۱۰).
