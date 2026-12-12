# بازبینی TASK-006 — ماژول فایل‌ها (فهرست، جزئیات، فرم)

> تاریخ: ۲۰۲۶-۱۲-۱۰ · بازبین: هماهنگ‌کننده (بازبینی یکپارچهٔ کیفیت، امنیت و UI)
> نتیجهٔ نهایی: **PASS**

## ۱. فایل‌های بازبینی‌شده

| فایل | تغییر |
|---|---|
| `laravel/database/migrations/2026_12_10_000001_add_access_scope_to_users_table.php` | جدید: دامنهٔ دسترسی مشاور |
| `laravel/database/migrations/2026_12_10_000002_add_property_code_seq_to_agencies_table.php` | جدید: شمارندهٔ کد فایل هر آژانس |
| `laravel/database/migrations/2026_12_10_000003_create_properties_table.php` | جدید: جدول `properties` با ایندکس‌ها و قید یکتایی `(agency_id, code)` |
| `laravel/app/Models/Property.php` | جدید: `SoftDeletes`، `BelongsToAgency`، اسکوپ‌های `visibleTo/active/archived`، دسترسی‌گرهای قیمت و وضعیت |
| `laravel/app/Models/User.php` | `isActive`، `hasAgencyWideAccess`، ثابت‌های `ACCESS_OWN/ACCESS_AGENCY` |
| `laravel/app/Models/Agency.php` | رابطهٔ `properties`، cast شمارنده |
| `laravel/app/Policies/PropertyPolicy.php` | جدید: نمایندگی/ویرایش/آرشیو/بازگردانی با `agency_id` + `access_scope` |
| `laravel/app/Http/Requests/{StorePropertyRequest,UpdatePropertyRequest}.php` | جدید: اعتبارسنجی و پیام‌های فارسی |
| `laravel/app/Http/Controllers/PropertyController.php` | جدید: فهرست/ایجاد/نمایش/ویرایش/به‌روزرسانی |
| `laravel/app/Http/Controllers/PropertyArchiveController.php` | جدید: آرشیو و بازگردانی |
| `laravel/app/Http/Controllers/DashboardController.php` | اتصال شمارش فعال، گران‌ترین و آخرین فایل‌ها به دادهٔ واقعی |
| `laravel/app/Support/{PropertyFilters,PropertyCode,PropertyOptions,Digits,Jalali}.php` | جدید: فیلتر، شمارندهٔ کد، برچسب گزینه‌ها، ارقام و تاریخ |
| `laravel/app/Support/Navigation.php` | فعال‌شدن «فایل‌ها» با `match` |
| `laravel/routes/web.php` | منابع `properties` بدون `destroy` + مسیرهای آرشیو/بازگردانی |
| `laravel/resources/views/properties/{index,_card,show,_form,create,edit}.blade.php` | جدید: سه صفحهٔ ماژول |
| `laravel/resources/views/components/{money,status-badge,jalali-date}.blade.php` و `icon.blade.php` | جدید/گسترش: نمایش مبلغ، نشان وضعیت، تاریخ شمسی و آیکون‌ها |
| `laravel/resources/views/layouts/app.blade.php` | افزودن `@stack('scripts')` |
| `laravel/public/css/app.css` | بخش «ماژول فایل‌ها»، کارت جزئیات، فرم، فیلترها، واکنش‌گرایی |
| `laravel/public/js/properties.js` | جدید: فیلتر خودکار، ماسک مبلغ، تغییر نوع معامله، زبانه‌های ARIA، پنجرهٔ تأیید، وضعیت ارسال |
| `laravel/database/factories/PropertyFactory.php` | جدید |
| `laravel/tests/Unit/{JalaliTest,DigitsTest,PropertyOptionsTest}.php` | جدید |
| `laravel/tests/Concerns/BuildsPropertyData.php` | جدید: دادهٔ آزمون |
| `laravel/tests/Feature/Properties/{PropertyCrudTest,PropertyValidationTest,PropertyFilterTest,PropertyArchiveTest,PropertyDashboardTest}.php` | جدید: CRUD، اعتبارسنجی، فیلتر/صفحه‌بندی، آرشیو، داشبورد |
| `laravel/tests/{Unit/NavigationTest.php,Feature/DashboardTest.php}` | به‌روزرسانی برای آیتم فعال «فایل‌ها» و داشبورد داده‌محور |
| `02_ARCHITECTURE/{DECISIONS.md,DATABASE_SCHEMA.md}`، `03_DESIGN/SCREENS.md`، `07_TASKS/*`، `08_LOGS/*` | ثبت تصمیم‌ها، شمای داده، وضعیت صفحه‌ها و تغییرات |

## ۲. دستورها و خروجی واقعی

```bash
cd laravel && php artisan test
```

```
{"tool":"phpunit","result":"passed","tests":105,"passed":105,"assertions":397,"duration_ms":1733}
```

```bash
node --check public/js/properties.js && php -l app/Models/Property.php && php -l app/Policies/PropertyPolicy.php \
  && php -l app/Http/Controllers/PropertyController.php && php -l app/Http/Controllers/PropertyArchiveController.php \
  && php -l app/Support/PropertyFilters.php && php -l app/Support/PropertyCode.php
```

```
JS OK
No syntax errors detected in app/Models/Property.php
No syntax errors detected in app/Policies/PropertyPolicy.php
No syntax errors detected in app/Http/Controllers/PropertyController.php
No syntax errors detected in app/Http/Controllers/PropertyArchiveController.php
No syntax errors detected in app/Support/PropertyFilters.php
No syntax errors detected in app/Support/PropertyCode.php
```

بررسی مرورگر با Chrome (headless، CDP) روی پایگاه دادهٔ **کپی** در `/tmp/opencode/verify-006.sqlite` انجام شد؛ پایگاه دادهٔ توسعه دست‌نخورده ماند (۰ ملک / ۱ آژانس).

## ۳. بررسی مرورگر

| بررسی | نتیجه |
|---|---|
| فهرست خالی | حالت خالی با پیام و دکمهٔ «ثبت اولین فایل»؛ بدون دادهٔ ساختگی |
| ثبت فایل فروش | کد `P-1001` صادر شد؛ پیام «ملک با کد P-1001 ثبت شد.» |
| جزئیات | سرصفحه، قیمت ۱۸٬۵۰۰٬۰۰۰٬۰۰۰ تومان، تاریخ شمسی «۱۹ آذر ۱۴۰۵»، دو ستون مشخصات/مالک در کارت سفید |
| زبانه‌ها | کلیک و کلید جهت (ArrowLeft از «اطلاعات» به «امکانات» با `aria-selected`) |
| ویرایش و ذخیره | عنوان و مبلغ تغییر کرد؛ ماسک `17,000,000,000`؛ پیام «تغییرات ملک ذخیره شد.» و نمایش «۱۷,۰۰۰,۰۰۰,۰۰۰ تومان» |
| اعتبارسنجی | ۶ پیام فارسی و `aria-invalid` روی `title, area_name, area_sqm, sale_price, owner_name, owner_phone` |
| آرشیو | پنجرهٔ تأیید باز شد؛ پس از تأیید: «ملک آرشیو شد…»، نشان «آرشیو» و دکمهٔ بازگردانی |
| بازگردانی | «ملک به فهرست فعال بازگردانده شد.» و نشان «فعال» |
| جست‌وجوی کد با ارقام فارسی | «۱ فایل یافت شد.» و چیپ «جست‌وجو: P-۱۰۰۱» |
| جست‌وجوی بی‌نتیجه | حالت خالی و دکمهٔ پاک‌کردن فیلترها |
| فرم رهن و اجاره | با انتخاب «رهن و اجاره» فیلد فروش پنهان و ودیعه/اجاره نمایان شد؛ ثبت شد: «ودیعه ۱,۰۰۰,۰۰۰,۰۰۰ تومان» + «اجارهٔ ماهانه: ۴۰,۰۰۰,۰۰۰ تومان» (کد `P-1002`) |
| فهرست دوکارتی | هر دو کارت با قیمت/زیرقیمت درست؛ شبکهٔ ۴ ستونی دسکتاپ |
| بدون اسکرول افقی | ۱۴۴۰ و ۳۹۰ برای فهرست، جزئیات، فرم، داشبورد و ویرایش |
| خطای کنسول / استثنا | ۰ / ۰ در ۶ صفحهٔ بازبینی‌شده |
| پاسخ ۴xx/۵xx | ۰ در همان مسیرها |

| صفحه | ۱۴۴۰ | ۳۹۰ |
|---|---|---|
| فهرست | ۴ ستون کارت (۲۷۰px) | یک ستون؛ سرصفحه ۷۷px؛ فیلترها در شبکهٔ دوستونی |
| جزئیات | کارت سفید با دو ستون داخلی | یک ستون؛ ۴ جای‌گیرندهٔ گالری نمایان |
| فرم | دو ستون | یک ستون |

## ۴. دسترس‌پذیری

- زبانه‌ها `role="tablist"`/`role="tab"`/`role="tabpanel"`، `aria-selected`، `aria-controls` و مدیریت فوکوس با کلیدهای جهت دارند؛ زبانهٔ «پیگیری‌ها» با `aria-disabled` غیرفعال است.
- پنجرهٔ آرشیو با `dialog`، عنوان مرتبط، دکمهٔ تأیید/انصراف و بستن با Esc؛ فوکوس پس از بستن برمی‌گردد.
- فرم‌ها برچسب `label` متصل دارند؛ خطاها هم کنار فیلد و هم در خلاصهٔ بالای فرم با `aria-invalid` و `aria-describedby` نمایش داده می‌شوند.
- لینک تلفن مالک `dir="ltr"` دارد و ارقام آن فارسی نمایش داده می‌شود.
- ناوبری فعال «فایل‌ها» با `aria-current="page"`، و آیتم‌های ساخته‌نشده همچنان غیرفعال‌اند.
- کنتراست رنگ‌ها از توکن‌های تأییدشدهٔ Lime Frost استفاده می‌کند؛ در این وظیفه جدول اندازه‌گیری مستقل کنتراست اجرا نشد و ادعای عددی تازه‌ای ثبت نمی‌شود.

## ۵. نگاشت معیارهای پذیرش

| # | معیار | روش تأیید | وضعیت |
|---|---|---|---|
| ۱ | مایگریشن‌ها بدون خطا | `php artisan migrate` روی پایگاه دادهٔ توسعه و کپی | PASS |
| ۲ | کد خودکار یکتا و نمایش آن | مرورگر: `P-1001`، `P-1002` + آزمون‌های CRUD | PASS |
| ۳ | جست‌وجو و فیلتر درست | آزمون‌های `PropertyFilterTest` + مرورگر | PASS |
| ۴ | آرشیو/بازگردانی با تأیید و پنهان‌بودن پیش‌فرض | آزمون‌های `PropertyArchiveTest` + مرورگر | PASS |
| ۵ | جداسازی آژانس و مجوز مشاور (آزمون منفی) | آزمون‌های Feature مجوز/۴۰۴ | PASS |
| ۶ | هم‌خوانی با تصویر ۳/۴/۵ در ۱۴۴۰ و ۳۹۰ بدون اسکرول افقی | اسکرین‌شات‌ها و اندازه‌گیری `scrollWidth` | PASS |
| ۷ | دسترس‌پذیری (فوکوس، برچسب، زبانه، دیالوگ) | بررسی CDP و بازرسی DOM | PASS |
| ۸ | پاس‌شدن همهٔ آزمون‌ها | ۱۰۵ تست / ۳۹۷ assert | PASS |
| ۹ | بدون خطای کنسول و درخواست ناموفق | ۰ خطا / ۰ استثنا / ۰ پاسخ ≥۴۰۰ | PASS |
| ۱۰ | مستندات و PASS بازبینی | همین سند + SCREENS/CHANGELOG/BACKLOG/DECISIONS/STATE | PASS |

## ۶. بازبینی امنیت

- `agency_id` فقط از کاربر احرازشده/نشست تعیین می‌شود؛ در `$fillable` نیست و از ورودی فرم پذیرفته نمی‌شود.
- `code` و `status` هم از جرم‌گذاری انبوه خارج‌اند؛ کد فقط با شمارندهٔ تراکنشی و قید یکتایی `(agency_id, code)` ساخته می‌شود.
- هر مسیر مدل را با `visibleTo`/Policy می‌گیرد؛ رکورد آژانس دیگر یا خارج از دامنهٔ مشاور با ۴۰۴ رد می‌شود، بدون افشای وجود.
- مشاور با `access_scope = own` فقط رکورد تخصیص‌یافته را می‌بیند؛ `agency` اجازهٔ مشاهدهٔ آژانس را می‌دهد ولی ویرایش/آرشیو همچنان محدود است؛ مدیر آژانس‌گستر است.
- تخصیص `assigned_user_id` فقط برای کاربران همان آژانس و توسط مدیر انجام می‌شود؛ مشاور نمی‌تواند آن را تغییر دهد.
- اعتبارسنجی سمت سرور: نوع/معامله/بخش از فهرست مجاز، شمارهٔ مالک نرمال‌شده، بازهٔ متراژ و سال، الزام قیمت متناسب با نوع معامله.
- هیچ پکیج، سرویس، فونت یا آیکون خارجی اضافه نشد؛ `laravel/boost` طبق محدودیت پروژه نصب نشد.
- هیچ دادهٔ نمونه/ساختگی از تصاویر مرجع در کد یا پایگاه داده نیست (آزمون منفی دارد).

## ۷. محدودیت‌ها و انحرافات آگاهانه

1. **تصاویر ملک:** گالری جای‌گیرنده با برچسب «به‌زودی» دارد؛ جدول و آپلود در TASK-007.
2. **امکانات و برچسب‌ها:** بخش فرم غیرفعال و زبانهٔ امکانات حالت خالی صریح دارد؛ جدول‌ها ساخته نشدند.
3. **پیگیری‌ها:** زبانه غیرفعال با توضیح «پس از فعال‌شدن ماژول پیگیری».
4. **مالک:** متن آزاد با `owner_customer_id` رزروشده؛ اتصال به `customers` پس از ساخت آن ماژول.
5. **چیدمان جزئیات:** مشخصات و مالک در یک کارت سفید دوستونی چیده شدند تا با تصویر مرجع هماهنگ شوند؛ ترتیب منطقی RTL حفظ شده است.
6. **حذف دائمی:** مسیر `destroy` ساخته نشد؛ آرشیو برگشت‌پذیر تنها عملیات حذف‌مانند است.
7. **صفحه‌بندی:** ۲۰ مورد در صفحه، با خلاصهٔ بازه و ناوبری قبلی/بعدی؛ آزمون واحد دارد.
8. **پایگاه دادهٔ بررسی:** فقط نسخهٔ کپی برای سناریوهای مرورگر استفاده شد و سپس پاک شد؛ دادهٔ توسعه ۰ ملک است.