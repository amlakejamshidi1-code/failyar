# Review Report: TASK-012 (Agency Settings & Members)

## وضعیت نهایی
**PASS** — همهٔ معیارهای پذیرش با شواهد تأیید شد.

## خلاصه تغییرات
1. **تنظیمات آژانس**: فرم ویرایش نام، شماره تماس و نشانی با نرمال‌سازی و پیام موفقیت.
2. **اعضای آژانس**: فهرست کاربران همان آژانس، دعوت با رمز تعیین‌شده توسط مدیر، ویرایش نقش/دامنه/وضعیت و فعال/غیرفعال‌سازی.
3. **ایمنی**: قفل نقش و وضعیت خود، قفل آخرین مدیر فعال، ۴۰۴ برای کاربر آژانس دیگر، ۴۰۳ برای مشاور، یکتایی سراسری شماره.
4. **رابط کاربری**: تب‌های سه‌گانه طبق مرجع، زیرتب امکانات/برچسب‌ها، ردیف‌های کارتی اعضا.

## ۱. معیارهای پذیرش
| # | معیار | نتیجه | شاهد |
|---|---|---|---|
| ۱ | فرم اطلاعات آژانس با اعتبارسنجی و پیام موفقیت | ✅ | `test_manager_can_update_agency_information`، `test_agency_name_is_required` |
| ۲ | فقط مدیر؛ مشاور ۴۰۳ و مهمان به ورود | ✅ | `test_agents_cannot_access_agency_settings`، `test_agents_cannot_manage_users`، `test_guests_are_redirected_to_login` |
| ۳ | فهرست کاربران فقط همان آژانس | ✅ | `test_manager_sees_only_users_of_the_own_agency` |
| ۴ | دعوت با شمارهٔ یکتا/رمز مدیر/نقش/دامنه | ✅ | `test_manager_invites_a_user_with_a_manager_chosen_password`، `test_phone_must_be_unique_across_the_whole_system`، `test_password_is_required_and_at_least_eight_characters` |
| ۵ | عدم تزریق `agency_id`/`status`؛ دامنهٔ اجباری مدیر | ✅ | `test_agency_id_cannot_be_injected_from_the_form`، `test_manager_role_always_gets_agency_wide_access` |
| ۶ | ویرایش کاربر؛ رمز خالی حفظ می‌شود | ✅ | `test_manager_can_edit_a_user_without_changing_the_password`، `test_manager_can_change_the_password` |
| ۷ | قفل خود و آخرین مدیر | ✅ | `test_manager_cannot_change_the_own_role_or_deactivate_themselves`، `test_manager_cannot_deactivate_themselves_via_toggle`، `test_manager_can_demote_another_manager_while_remaining_manager` |
| ۸ | غیرفعال‌سازی مانع ورود؛ فعال‌سازی دوباره | ✅ | `test_deactivated_user_cannot_log_in_and_can_be_reactivated` |
| ۹ | جداسازی آژانس (۴۰۴) | ✅ | `test_users_of_another_agency_are_not_found` |
| ۱۰ | تب‌های سه‌گانه در ۱۴۴۰ و ۳۹۰ | ✅ | Chrome headless (CDP): ۸ صفحه‌حالت، `overflowX=false`، `consoleErrors=[]` |
| ۱۱ | `php artisan test` کامل + مستندات | ✅ | ۲۹۴ تست، ۱۱۳۲ assert، EXIT=0 |

## ۲. شواهد آزمون
```
php artisan test
{"tool":"phpunit","result":"passed","tests":294,"passed":294,"assertions":1132,"duration_ms":8143}
```
- ۲۲ تست جدید: ۶ تست آژانس + ۱۶ تست کاربران.
- کل مجموعه قبلی بدون شکست ماند.

## ۳. بررسی مرورگر (Chrome headless + CDP)
| صفحه | ۱۴۴۰ | ۳۹۰ |
|---|---|---|
| `/settings/agency` | سه تب، فرم آژانس، بدون سرریز | بدون سرریز |
| `/settings/users` | ردیف‌های اعضا با نشان‌ها، بدون سرریز | کارت تک‌ستونه |
| `/settings/users/create` | فرم دعوت، بدون سرریز | بدون سرریز |
| `/settings/amenities` | تب اصلی + زیرتب فهرست‌ها | بدون سرریز |

در همهٔ ۸ حالت: `documentElement.scrollWidth == innerWidth` و هیچ استثنای کنسول ثبت نشد.

## ۴. انحراف‌های آگاهانه
- **بدون فیلد کد ملی آژانس**: در تصویر مرجع هست، اما افزودن ستون `national_id` در ۱۲ دسامبر ۲۰۲۶ توسط کاربر رد شد؛ جدول `agencies` دست‌نخورده ماند.
- **بدون حذف کاربر**: غیرفعال‌سازی جای حذف را گرفت تا ارجاع رکوردها (مشتری/تقاضا/ملک) نشکند.
- **قفل آخرین مدیر**: با وجود مدیرِ فاعل همیشه حداقل دو مدیر فعال وجود دارد؛ این گارد دفاعی است و سناریوی مستقیم آن از راه دور می‌گذرد، اما شرط را در برابر تغییرات آینده حفظ می‌کند.

## ۵. موارد باز
- بازیابی رمز عبور و ورود با رمز یکبار مصرف هنوز ساخته نشده است.
- ردیف TASK-011 در جدول بک‌لاگ وجود ندارد (کار قبلی)؛ پیشنهاد ثبت آن.
- دسترسی سفارشی هر مشاور به رکوردهای همکار (فراتر از own/agency) در محدودهٔ MVP نیست.
