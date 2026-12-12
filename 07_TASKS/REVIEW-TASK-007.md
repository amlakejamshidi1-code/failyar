# بازبینی TASK-007 — تصاویر ملک (بارگذاری، پردازش و گالری)

> تاریخ: ۲۰۲۶-۱۲-۱۰ · بازبین: هماهنگ‌کننده (بازبینی یکپارچهٔ کیفیت، امنیت و UI)
> نتیجهٔ نهایی: **PASS**

## ۱. فایل‌های بازبینی‌شده

| فایل | تغییر |
|---|---|
| `laravel/database/migrations/2026_12_10_000004_create_property_images_table.php` | جدید: جدول `property_images` با ایندکس‌ها و کلیدهای خارجی |
| `laravel/app/Models/PropertyImage.php` | جدید: مدل با `BelongsToAgency` و رابطهٔ ملک |
| `laravel/app/Models/Property.php` | رابطهٔ `images()` و `coverImage()` |
| `laravel/app/Support/PropertyImagePaths.php` | جدید: مسیر دیسک خصوصی، نام UUID و توکن آپلود موقت |
| `laravel/app/Services/PropertyImageProcessor.php` | جدید: اعتبارسنجی محتوا، Orientation، تغییر اندازه، WebP |
| `laravel/app/Exceptions/InvalidPropertyImageException.php` | جدید: خطای تصویر نامعتبر |
| `laravel/app/Http/Requests/UploadPropertyImageRequest.php` | جدید: قواعد آپلود (نوع، حجم، ابعاد) |
| `laravel/app/Http/Requests/StorePropertyRequest.php` | فیلدهای `image_order[]` و `removed_images[]` و پیام‌های فارسی |
| `laravel/app/Http/Controllers/PropertyImagePendingController.php` | جدید: آپلود/پیش‌نمایش/حذف موقت محدود به نشست |
| `laravel/app/Http/Controllers/PropertyImageController.php` | جدید: سرو اصلی و بندانگشتی با Policy |
| `laravel/app/Http/Controllers/PropertyController.php` | `syncImages` داخل تراکنش؛ eager-load کاور در فهرست |
| `laravel/app/Console/Commands/PrunePendingPropertyImages.php` | جدید: هرس تصاویر موقت کهنه |
| `laravel/routes/web.php` | پنج مسیر تصویر پیش از resource |
| `laravel/routes/console.php` | زمان‌بندی روزانهٔ هرس |
| `laravel/resources/views/properties/show.blade.php` | گالری موزاییک + پنجرهٔ نمایش تصویر |
| `laravel/resources/views/properties/_card.blade.php` | کاور در کارت فهرست |
| `laravel/resources/views/properties/partials/_images-form.blade.php` | جدید: بخش تصاویر فرم |
| `laravel/resources/views/properties/{_form,create,edit}.blade.php` | اتصال بخش تصاویر |
| `laravel/public/js/property-images.js` | آپلود Ajax، پیش‌نمایش، حذف، ترتیب، شمارنده، پنجرهٔ تصویر |
| `laravel/public/css/app.css` | استایل کاشی، موزاییک، بخش فرم و پنجرهٔ تصویر |
| `laravel/database/factories/PropertyImageFactory.php` | جدید: دادهٔ آزمون |
| `laravel/tests/Unit/PropertyImageProcessorTest.php` | جدید: ۵ آزمون |
| `laravel/tests/Feature/Properties/PropertyImageUploadTest.php` | جدید: ۸ آزمون |
| `laravel/tests/Feature/Properties/PropertyImagePersistTest.php` | جدید: ۱۱ آزمون |

## ۲. دستورها و خروجی واقعی

| دستور | خروجی |
|---|---|
| `php artisan migrate:status` | `2026_12_10_000004_create_property_images_table .. [3] Ran` |
| `php artisan test` | `passed` — ۱۲۹ تست / ۵۱۹ assert |
| `php -l` روی ۱۵ فایل PHP تغییرکرده | بدون خطای نحوی (`LINT_CLEAN`) |
| `php artisan list \| grep prune` | `property-images:prune-pending  حذف تصاویر موقت بارگذاری‌شده که ذخیره نشده‌اند` |
| `php artisan property-images:prune-pending` | `تصاویر موقت حذف‌شده: 0` (هیچ فایل کهنه‌تر از ۲۴ ساعت نبود) |
| `php artisan schedule:list` | `0 0 * * * php artisan property-images:prune-pending` |

پوشش آزمون‌ها:

- **Unit (۵):** تغییر اندازه و حفظ نسبت، اعمال Orientation، خروجی WebP بدون EXIF، عدم بزرگ‌نمایی تصویر کوچک، ساخت مسیر.
- **Feature (۸ + ۱۱):** آپلود موفق، محدود بودن پیش‌نمایش به نشست صاحب توکن، رد حجم بیش از ۳MB، رد نوع نامعتبر، رد فایل خراب، رد تصویر یازدهم، حذف فایل‌های موقت، الحاق به ملک هنگام ثبت، ترتیب/حذف/افزودن هنگام ویرایش، رد توکن منقضی، سقف ۱۰ تصویر در ذخیرهٔ نهایی، ۴۰۴ برای آژانس دیگر، ۴۰۳ برای مشاور بی‌دسترسی، ۴۰۴ تصویر از مسیر ملک دیگر، حفظ تصاویر پس از آرشیو/بازگردانی، کاور فقط وقتی وجود دارد، برچسب‌های دسترس‌پذیر گالری، گالری خالی بدون تصویر ساختگی.

## ۳. بررسی مرورگر

سرور: `php artisan serve --host=127.0.0.1 --port=8123` · حساب: مدیر آژانس ۱ · مرورگر: Chrome واقعی (Interceptor)

| بررسی | نتیجه |
|---|---|
| صفحهٔ ثبت در ۱۴۴۰px | بخش «تصاویر» پس از مالک و پیش از امکانات؛ کاشی خط‌چین «افزودن تصویر»؛ بدون اسکرول افقی (`docW = 1440`) |
| صفحهٔ جزئیات در ۱۴۴۰px | `detail-layout` = `788px 320px`؛ گالری ۵ ستون ۲۱۶px؛ بدون اسکرول افقی |
| صفحهٔ جزئیات در ۳۹۰px | `detail-layout` یک‌ستونه ۳۴۳px؛ گالری ۲ ستون ۱۶۷٫۶px؛ `docW = 375` (بدون اسکرول افقی) |
| فرم در ۳۹۰px | فرم ۳۴۳٫۲px، بخش تصاویر ۳۰۹٫۶px، کاشی افزودن ۹۶×۷۲؛ بدون سرریز |
| آپلود تصویر | کاشی ۱۲۰×۹۰ با نشان «کاور»، شمارنده «۱ از ۱۰ تصویر»، تصویر با ابعاد طبیعی ۱۲۰۰×۸۰۰ |
| ثبت فرم | ریدایرکت به `/properties/1`، پیام «ملک با کد P-1001 ثبت شد.»، گالری با ۱ کاشی تصویر و بقیه جای‌گیرنده |
| پنجرهٔ تصویر | باز شدن با کلیک کاشی، تصویر ۱۲۰۰×۸۰۰، «۱ از ۱»؛ دکمه‌های قبلی/بعدی برای یک تصویر پنهان |
| ناوبری پنجره | با دو تصویر: کلید ArrowLeft → «۲ از ۲»؛ Esc → بسته شدن و بازگشت فوکوس به کاشی با `aria-label="نمایش تصویر ۱ از ۲"` |
| حذف در ویرایش | `removed_images[]=1` ساخته شد، کاشی حذف و شمارنده به «۰ از ۱۰ تصویر» رسید |
| افزودن تصویر دوم | آپلود موقت در ویرایش، ذخیره → پیام «تغییرات ملک ذخیره شد.»، گالری ۲ تصویر و پنجره با ۲ تصویر |
| جابه‌جایی ترتیب | دکمهٔ «قبلی» ردیف دوم را اول کرد؛ `image_order[]` جابه‌جا شد و نشان «کاور» روی تصویر اول ماند |
| کاور در فهرست | کارت `P-1001` با `property-card__media--photo` و تصویر ۴۰۰×۲۶۷ از مسیر `/thumb` |
| کنسول و شبکه | ۱۰۱ درخواست، ۰ درخواست ناموفق، ۰ خطای کنسول |

## ۴. دسترس‌پذیری

- هر کاشی گالری دکمهٔ واقعی با `aria-label` «نمایش تصویر n از N» است؛ کاشی بیشتر «نمایش N تصویر بیشتر».
- پنجرهٔ نمایش با `aria-labelledby` به عنوان ملک وصل است؛ دکمه‌های «تصویر قبلی»، «تصویر بعدی» و «بستن نمایش تصویر» برچسب دارند.
- Esc پنجره را می‌بندد و فوکوس به کاشی بازگرداننده برمی‌گردد؛ ArrowLeft/ArrowRight تصویر را عوض می‌کنند.
- تصاویر با `loading="lazy"`، `width`/`height` واقعی و `alt` «{عنوان} — تصویر n» رندر می‌شوند.
- حذف تصویر با تأیید انجام می‌شود؛ کاشی‌های بدون تصویر متن «بدون تصویر» دارند و تصویر ساختگی وجود ندارد.

## ۵. نگاشت معیارهای پذیرش

| # | معیار | نتیجه | شاهد |
|---|---|---|---|
| ۱ | migration بدون خطا | PASS | اجرای migration و ساخت جدول؛ آزمون Feature روی همان اسکیما |
| ۲ | سقف ۱۰ تصویر و پیام فارسی برای یازدهم | PASS | `test_at_most_ten_pending_images_are_allowed`، `test_a_property_cannot_hold_more_than_ten_images` |
| ۳ | رد بیش از ۳MB، نوع نامعتبر و فایل خراب | PASS | سه آزمون رد آپلود با پیام روشن |
| ۴ | WebP در دو اندازه، بدون EXIF/GPS | PASS | `PropertyImageProcessorTest` (Orientation، ابعاد، نبود EXIF) |
| ۵ | ذخیرهٔ خصوصی و ۴۰۴ برای آژانس دیگر | PASS | `test_only_agency_members_with_access_can_view_a_stored_image`؛ مسیر `storage/app/private/properties/1/1/...webp` |
| ۶ | افزودن/حذف/جابه‌جایی با پیش‌نمایش؛ لغو فرم بی‌اثر | PASS | آزمون ترتیب/حذف + بررسی مرورگر؛ اعمال فقط در ذخیره و حذف فایل پس از commit |
| ۷ | گالری مطابق تصویر ۴ و پنجرهٔ دسترس‌پذیر | PASS | بررسی ۱۴۴۰/۳۹۰ و پنجرهٔ تصویر؛ برچسب‌های گالری آزمون‌شده |
| ۸ | حفظ تصاویر پس از آرشیو/بازگردانی | PASS | `test_images_survive_archive_and_restore` |
| ۹ | دسترس‌پذیری (آلت، فوکوس، Esc، کلید جهت) | PASS | بخش ۴ همین گزارش |
| ۱۰ | `php artisan test` کامل پاس | PASS | ۱۲۹ تست / ۵۱۹ assert |
| ۱۱ | بررسی مرورگر ۱۴۴۰ و ۳۹۰ بدون خطا | PASS | بخش ۳؛ ۰ خطای کنسول و ۰ درخواست ناموفق |
| ۱۲ | مستندات به‌روز و PASS بازبینی | PASS | تصمیم‌های ۱۸–۲۵، `DATABASE_SCHEMA`، `CHANGELOG`، `ERRORS`، `BACKLOG`، `STATE.yaml`، همین گزارش |

## ۶. بازبینی امنیت

- `agency_id` فقط از کاربر احراز‌شده و نشست تعیین می‌شود؛ در `$fillable` نیست و از فرم خوانده نمی‌شود.
- توکن آپلود موقت ۴۰ کاراکتری است و پوشهٔ آن با شناسهٔ کاربر نشست گره خورده؛ پیش‌نمایش توکن دیگران ۴۰۴ می‌گیرد.
- مسیر فایل فقط از ردیف دیتابیس و توابع `PropertyImagePaths` ساخته می‌شود؛ هیچ مسیری از ورودی درخواست خوانده نمی‌شود.
- سرو تصویر: `authorize('view')` + تطبیق `property_id` و `agency_id` + وجود فایل؛ آژانس دیگر ۴۰۴ و مشاور بی‌دسترسی ۴۰۳ (هم‌سان با ماژول ملک).
- تشخیص نوع فایل بر اساس محتوای واقعی (`image`/`mimes`)؛ خروجی دوباره کدگذاری می‌شود و EXIF/GPS حذف می‌شود؛ `Content-Type` ثابت `image/webp`.
- آپلود با `throttle:60,1` محدود شده؛ نام اصلی فایل ذخیره نمی‌شود و نام خروجی UUID است.
- حذف فایل پس از commit انجام می‌شود؛ rollback تراکنش فایلی را یتیم نمی‌گذارد.

## ۷. انحراف‌های آگاهانه از پلن

1. **پنجرهٔ تصویر:** مارک‌آپ در `show.blade.php` قرار گرفت، نه فایل جداگانهٔ `partials/image-dialog.blade.php`؛ چون فقط در همین صفحه استفاده می‌شود.
2. **فیلدهای فرم:** یک فیلد `image_order[]` با پیشوندهای `pending-`/`existing-` جای دو فیلد جدا را گرفت؛ کنتراست و اعتبارسنجی ساده‌تر شد.
3. **مسیر ذخیره:** ریشهٔ دیسک `local` در Laravel 13 پوشهٔ `storage/app/private` است؛ مسیر عملی `storage/app/private/properties/{agency}/{property}/` است (همان خصوصی‌بودن مورد تأیید).
4. **حذف تصویر:** پنجرهٔ تأیید بومی مرورگر (`window.confirm`) استفاده شد؛ پنجرهٔ محاوره‌ای طراحی برای تأیید فرم رزرو است و برای حذف کاشی مناسب نبود.
5. **دکمه‌های ناوبری پنجره:** وقتی فقط یک تصویر وجود دارد پنهان می‌شوند (در بررسی مرورگر دیده و اصلاح شد).

## ۸. محدودیت‌ها و موارد باز

- کشیدن و رهاکردن (drag & drop) برای ترتیب، برش/چرخش دستی و واترمارک طبق پلن خارج از محدوده بودند.
- دادهٔ محلی: ملک آزمون `P-1001` در دیتابیس SQLite محلی از بررسی مرورگر باقی مانده است؛ حذف آن نیازمند تأیید کاربر است.
- `tests/TestCase(1).php` (فایل تکراری قدیمی) هنوز هشدار PSR-4 می‌دهد؛ حذفش نیازمند تأیید کاربر است.
- نصب `laravel/boost` که `laravel/AGENTS.md` می‌خواهد، طبق محدودیت «بدون پکیج جدید» انجام نشد.
- مقایسه با تصاویر مرجع ۴، ۵ و ۱۱ بر اساس چیدمان، فاصله‌ها و اجزای اصلی انجام شد؛ پیکسل‌به‌پیکسل نیست.
