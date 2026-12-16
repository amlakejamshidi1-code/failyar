<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>فایلیار | CRM املاک برای آژانس‌های ایرانی</title>
    <meta name="description" content="فایلیار یک CRM ساده و فارسی برای آژانس‌های املاک است: ثبت ملک، مشتری و تقاضا، تطبیق خودکار ملک با تقاضا، تقویم پیگیری شمسی. بدون نصب، در مرورگر، روی موبایل.">
    <link rel="canonical" href="https://failyar.ir/">
    <meta name="theme-color" content="#84cc16">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="فایلیار">
    <meta property="og:title" content="فایلیار | CRM املاک برای آژانس‌های ایرانی">
    <meta property="og:description" content="ملک، مشتری، تقاضا و پیگیری — یک‌جا، در مرورگر. بدون نصب و بدون آموزش.">
    <meta property="og:url" content="https://failyar.ir/">
    <meta property="og:locale" content="fa_IR">
    <meta property="og:image" content="{{ \App\Support\Assets::url('images/landing/dashboard.webp') }}">

    <link rel="preload" href="{{ \App\Support\Assets::url('fonts/IRANYekan-Regular.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="preload" href="{{ \App\Support\Assets::url('fonts/IRANYekan-Bold.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/app.css') }}">
</head>
<body class="lp-body">

<a class="skip-link" href="#main-content">پرش به محتوای اصلی</a>

<header class="lp-nav">
    <div class="lp-wrap lp-nav__inner">
        <a class="lp-brand" href="{{ route('landing') }}" aria-label="فایلیار — صفحهٔ اصلی">
            <span class="lp-brand__mark" aria-hidden="true">ف</span>
            <span class="lp-brand__text">
                <span class="lp-brand__name">فایلیار<span class="lp-brand__latin" dir="ltr">Failyar</span></span>
                <span class="lp-brand__tagline">CRM آژانس املاک</span>
            </span>
        </a>

        <nav class="lp-nav__links" aria-label="بخش‌های صفحه">
            <a href="#screens">پنل</a>
            <a href="#day">یک روز کاری</a>
            <a href="#compare">مقایسه</a>
            <a href="#price">تعرفه</a>
            <a href="#faq">پرسش‌ها</a>
        </nav>

        <a class="btn btn--primary lp-nav__cta" href="{{ route('login') }}">ورود به پنل</a>
    </div>
</header>

<main id="main-content">

    {{-- ===== ۱. سرصفحه ===== --}}
    <section class="lp-hero">
        <div class="lp-wrap lp-hero__inner">
            <div class="lp-hero__text">
                <p class="lp-chip">
                    <span class="lp-chip__dot" aria-hidden="true"></span>
                    ساخته‌شده برای آژانس‌های املاک ایران
                </p>

                <h1 class="lp-hero__title">
                    فایل‌ها، مشتری‌ها و پیگیری‌ها<br>
                    یک‌جا — در مرورگر
                </h1>

                <p class="lp-lead">
                    فایلیار دفترچه، اکسل و پیام‌های پراکندهٔ واتساپ را جمع می‌کند در یک پنل فارسی.
                    ملک ثبت می‌کنید، تقاضای مشتری را می‌سازید، و پنل خودش ملک‌های مناسب را نشان می‌دهد.
                    نه نصب، نه سرور، نه آموزش.
                </p>

                <div class="lp-cta">
                    <a class="btn btn--primary" href="{{ route('login') }}">
                        ورود به پنل
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 12H5"></path>
                            <path d="M11 18l-6-6 6-6"></path>
                        </svg>
                    </a>
                    <a class="btn btn--secondary" href="#screens">تصاویر پنل را ببینید</a>
                </div>

                <p class="lp-note">
                    حساب‌ها فعلاً با دعوت مدیر ساخته می‌شود. برای دریافت حساب آزمایشی
                    <a href="mailto:hello@failyar.ir">ایمیل بزنید</a>.
                </p>

                <ul class="lp-facts" aria-label="ویژگی‌های کلی">
                    <li>بدون نصب</li>
                    <li>فارسی و راست‌به‌چپ</li>
                    <li>روی موبایل</li>
                    <li>دادهٔ هر آژانس جدا</li>
                </ul>
            </div>

            <div class="lp-hero__shot">
                <figure class="lp-frame">
                    <div class="lp-frame__bar" aria-hidden="true">
                        <span class="lp-frame__dot"></span>
                        <span class="lp-frame__dot"></span>
                        <span class="lp-frame__dot"></span>
                        <span class="lp-frame__url" dir="ltr">failyar.ir/dashboard</span>
                    </div>
                    <img
                        src="{{ \App\Support\Assets::url('images/landing/dashboard.webp') }}"
                        alt="داشبورد فایلیار: شمارش ملک‌های فعال، تقاضاها، پیگیری‌های امروز و فهرست گران‌ترین فایل‌ها"
                        width="1200" height="1240" loading="eager" decoding="async">
                </figure>
            </div>
        </div>
    </section>

    {{-- ===== ۲. تصاویر پنل ===== --}}
    <section class="lp-section" id="screens">
        <div class="lp-wrap">
            <div class="lp-section__head">
                <p class="lp-eyebrow">پنل</p>
                <h2 class="lp-h2">همان چیزی که می‌بینید، همان چیزی است که کار می‌کند</h2>
                <p class="lp-sub">
                    تصاویر زیر از پنل واقعی گرفته شده‌اند، با دادهٔ نمونه. هیچ ماکاپی در کار نیست.
                </p>
            </div>

            <div class="lp-shots">
                <figure class="lp-shot">
                    <img
                        src="{{ \App\Support\Assets::url('images/landing/properties.webp') }}"
                        alt="فهرست فایل‌های ملک با کارت، قیمت، متراژ و برچسب"
                        width="1200" height="1043" loading="lazy" decoding="async">
                    <figcaption>
                        <strong>فهرست فایل‌ها</strong>
                        جست‌وجو با کد یا عنوان، فیلتر بخش و محدوده و بازهٔ قیمت. کارت‌ها روی موبایل تک‌ستونی می‌شوند.
                    </figcaption>
                </figure>

                <figure class="lp-shot">
                    <img
                        src="{{ \App\Support\Assets::url('images/landing/matching.webp') }}"
                        alt="صفحهٔ تطبیق: ملک‌های مطابق و ناسازگار با دلیل کوتاه"
                        width="1200" height="833" loading="lazy" decoding="async">
                    <figcaption>
                        <strong>تطبیق ملک و تقاضا</strong>
                        ملک‌های مطابق جدا می‌شوند، ناسازگارها با دلیل کوتاه («قیمت بالاتر از درخواست»). اتصال با یک کلیک.
                    </figcaption>
                </figure>

                <figure class="lp-shot">
                    <img
                        src="{{ \App\Support\Assets::url('images/landing/customers.webp') }}"
                        alt="فهرست مشتریان با نقش مالک یا متقاضی و شمارهٔ تماس"
                        width="1200" height="833" loading="lazy" decoding="async">
                    <figcaption>
                        <strong>مشتری‌ها</strong>
                        مالک، متقاضی یا هر دو. اگر شماره تکراری باشد، پیش از ثبت هشدار می‌گیرید.
                    </figcaption>
                </figure>
            </div>
        </div>
    </section>

    {{-- ===== ۳. یک روز کاری ===== --}}
    <section class="lp-section lp-section--alt" id="day">
        <div class="lp-wrap">
            <div class="lp-section__head">
                <p class="lp-eyebrow">در عمل</p>
                <h2 class="lp-h2">یک روز کاری با فایلیار</h2>
                <p class="lp-sub">از تماس صبح تا پیگیری عصر — همان مسیری که در آژانس طی می‌شود.</p>
            </div>

            <ol class="lp-steps">
                <li class="lp-step">
                    <span class="lp-step__num" aria-hidden="true">۱</span>
                    <div>
                        <h3 class="lp-step__title">صبح: ملک تازه را ثبت می‌کنید</h3>
                        <p class="lp-step__text">
                            عکس‌ها را می‌کشید، قیمت و متراژ را وارد می‌کنید. کد فایل خودکار ساخته می‌شود
                            و دیگر لازم نیست دنبال شمارهٔ بعدی بگردید.
                        </p>
                    </div>
                </li>

                <li class="lp-step">
                    <span class="lp-step__num" aria-hidden="true">۲</span>
                    <div>
                        <h3 class="lp-step__title">ظهر: متقاضی تماس می‌گیرد</h3>
                        <p class="lp-step__text">
                            تقاضا را با بودجه، محدوده و متراژ ثبت می‌کنید. پنل فهرست ملک‌های همان بخش را
                            می‌آورد و مطابق‌ها را از ناسازگارها جدا می‌کند.
                        </p>
                    </div>
                </li>

                <li class="lp-step">
                    <span class="lp-step__num" aria-hidden="true">۳</span>
                    <div>
                        <h3 class="lp-step__title">بعدازظهر: قرار بازدید می‌گذارید</h3>
                        <p class="lp-step__text">
                            پیگیری را با تاریخ و ساعت ثبت می‌کنید. تقویم شمسی همهٔ پیگیری‌های آژانس را
                            نشان می‌دهد؛ چیزی از قلم نمی‌افتد.
                        </p>
                    </div>
                </li>

                <li class="lp-step">
                    <span class="lp-step__num" aria-hidden="true">۴</span>
                    <div>
                        <h3 class="lp-step__title">شب: مدیر یک نگاه می‌اندازد</h3>
                        <p class="lp-step__text">
                            داشبورد شمارش ملک‌های فعال، تقاضاهای باز و پیگیری‌های عقب‌افتاده را
                            یک‌جا نشان می‌دهد. بدون پرسیدن از کسی.
                        </p>
                    </div>
                </li>
            </ol>
        </div>
    </section>

    {{-- ===== ۴. مقایسه ===== --}}
    <section class="lp-section" id="compare">
        <div class="lp-wrap">
            <div class="lp-section__head">
                <p class="lp-eyebrow">انتخاب</p>
                <h2 class="lp-h2">سه راه برای نگه‌داشتن فایل‌های آژانس</h2>
                <p class="lp-sub">هر سه راه کار می‌کند؛ فرقشان در هزینهٔ زمانی و پولی است.</p>
            </div>

            <div class="lp-table-wrap">
                <table class="lp-table">
                    <caption class="sr-only">مقایسهٔ فایلیار با دفترچه و اکسل، و با نرم‌افزار نصبی ویندوزی</caption>
                    <thead>
                        <tr>
                            <th scope="col">ویژگی</th>
                            <th scope="col" class="lp-table__us">فایلیار</th>
                            <th scope="col">دفترچه و اکسل</th>
                            <th scope="col">نرم‌افزار نصبی</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <th scope="row">از خانه و موبایل</th>
                            <td class="lp-table__us" data-label="فایلیار"><span class="lp-yes">بله</span></td>
                            <td data-label="دفترچه و اکسل"><span class="lp-no">فقط اگر فایل را بفرستید</span></td>
                            <td data-label="نرم‌افزار نصبی"><span class="lp-no">فقط روی کامپیوتر دفتر</span></td>
                        </tr>
                        <tr>
                            <th scope="row">نصب و راه‌اندازی</th>
                            <td class="lp-table__us" data-label="فایلیار"><span class="lp-yes">ندارد</span></td>
                            <td data-label="دفترچه و اکسل"><span class="lp-yes">ندارد</span></td>
                            <td data-label="نرم‌افزار نصبی"><span class="lp-no">نصب روی هر سیستم</span></td>
                        </tr>
                        <tr>
                            <th scope="row">چند نفر هم‌زمان</th>
                            <td class="lp-table__us" data-label="فایلیار"><span class="lp-yes">مدیر و مشاورها</span></td>
                            <td data-label="دفترچه و اکسل"><span class="lp-no">یک فایل دست یک نفر</span></td>
                            <td data-label="نرم‌افزار نصبی"><span class="lp-partial">بسته به نسخه</span></td>
                        </tr>
                        <tr>
                            <th scope="row">تقویم شمسی و پیگیری</th>
                            <td class="lp-table__us" data-label="فایلیار"><span class="lp-yes">دارد</span></td>
                            <td data-label="دفترچه و اکسل"><span class="lp-no">دستی</span></td>
                            <td data-label="نرم‌افزار نصبی"><span class="lp-partial">در بیشترشان دارد</span></td>
                        </tr>
                        <tr>
                            <th scope="row">تطبیق ملک با تقاضا</th>
                            <td class="lp-table__us" data-label="فایلیار"><span class="lp-yes">دارد</span></td>
                            <td data-label="دفترچه و اکسل"><span class="lp-no">ندارد</span></td>
                            <td data-label="نرم‌افزار نصبی"><span class="lp-partial">در نسخهٔ کامل</span></td>
                        </tr>
                        <tr>
                            <th scope="row">هزینهٔ شروع</th>
                            <td class="lp-table__us" data-label="فایلیار"><span class="lp-yes">صفر</span></td>
                            <td data-label="دفترچه و اکسل"><span class="lp-yes">صفر</span></td>
                            <td data-label="نرم‌افزار نصبی"><span class="lp-no">خرید لایسنس</span></td>
                        </tr>
                        <tr>
                            <th scope="row">داده روی سرور خودتان</th>
                            <td class="lp-table__us" data-label="فایلیار"><span class="lp-yes">خروجی کامل در اختیار شماست</span></td>
                            <td data-label="دفترچه و اکسل"><span class="lp-yes">بله</span></td>
                            <td data-label="نرم‌افزار نصبی"><span class="lp-partial">اگر بکاپ بگیرید</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- ===== ۵. تعرفه ===== --}}
    <section class="lp-section lp-section--alt" id="price">
        <div class="lp-wrap">
            <div class="lp-section__head">
                <p class="lp-eyebrow">تعرفه</p>
                <h2 class="lp-h2">یک قیمت، برای کل آژانس</h2>
                <p class="lp-sub">
                    نه به‌ازای هر کاربر، نه هزینهٔ راه‌اندازی، نه قرارداد سالانه.
                    هر وقت خواستید قطع کنید.
                </p>
            </div>

            <div class="lp-plans">
                <article class="lp-plan">
                    <h3 class="lp-plan__name">رایگان</h3>
                    <p class="lp-plan__price">
                        <span class="lp-plan__amount">۰</span>
                        <span class="lp-plan__unit">تومان / ماه</span>
                    </p>
                    <p class="lp-plan__desc">برای شروع و آشنایی. بدون محدودیت زمانی.</p>
                    <ul class="lp-plan__list">
                        <li>یک آژانس، یک کاربر</li>
                        <li>ثبت ملک، مشتری و تقاضا</li>
                        <li>تطبیق ملک و تقاضا</li>
                        <li>تقویم پیگیری شمسی</li>
                    </ul>
                    <a class="btn btn--secondary" href="mailto:hello@failyar.ir?subject=درخواست حساب رایگان فایلیار">درخواست حساب رایگان</a>
                </article>

                <article class="lp-plan lp-plan--featured">
                    <p class="lp-plan__badge">پیشنهاد ما</p>
                    <h3 class="lp-plan__name">آژانس</h3>
                    <p class="lp-plan__price">
                        <span class="lp-plan__amount">{{ \App\Support\Digits::toPersian('300') }}</span>
                        <span class="lp-plan__unit">هزار تومان / ماه</span>
                    </p>
                    <p class="lp-plan__desc">برای آژانس‌های کوچک و متوسط. کاربر نامحدود.</p>
                    <ul class="lp-plan__list">
                        <li>همهٔ امکانات پلن رایگان</li>
                        <li>مدیر و مشاورها بدون سقف</li>
                        <li>دسترسی هر مشاور به فایل‌های خودش</li>
                        <li>پشتیبان‌گیری روزانهٔ خودکار</li>
                        <li>پشتیبانی ایمیلی</li>
                    </ul>
                    <a class="btn btn--primary" href="mailto:hello@failyar.ir?subject=درخواست حساب آژانس فایلیار">شروع کنید</a>
                </article>
            </div>

            <p class="lp-plans__note">
                قیمت‌ها به تومان و برای کل آژانس است، نه هر کاربر. مالیات بر ارزش افزوده لحاظ نشده.
            </p>
        </div>
    </section>

    {{-- ===== ۶. داده ===== --}}
    <section class="lp-section" id="data">
        <div class="lp-wrap lp-data">
            <div class="lp-data__text">
                <p class="lp-eyebrow">مالکیت داده</p>
                <h2 class="lp-h2">فایل‌های آژانس، سرمایهٔ آژانس است</h2>
                <p class="lp-sub">
                    سال‌ها فایل جمع کرده‌اید. ابزار نباید آن را گروگان بگیرد.
                </p>

                <ul class="lp-ticks">
                    <li>
                        <x-icon name="check" :size="18" />
                        <span><strong>دادهٔ هر آژانس جدا</strong> — هیچ آژانس دیگری فایل‌های شما را نمی‌بیند؛ فیلتر روی سرور اعمال می‌شود، نه در مرورگر.</span>
                    </li>
                    <li>
                        <x-icon name="check" :size="18" />
                        <span><strong>پشتیبان روزانه</strong> — هر شب از پایگاه داده نسخهٔ پشتیبان گرفته می‌شود و هفت نسخهٔ آخر نگه داشته می‌شود.</span>
                    </li>
                    <li>
                        <x-icon name="check" :size="18" />
                        <span><strong>رمز عبور هش‌شده</strong> — رمزها به‌صورت متن خوانا ذخیره نمی‌شوند و ورود روی HTTPS انجام می‌شود.</span>
                    </li>
                    <li>
                        <x-icon name="check" :size="18" />
                        <span><strong>بدون فروش داده</strong> — اطلاعات تماس مالکان و متقاضیان شما به کسی فروخته یا داده نمی‌شود.</span>
                    </li>
                </ul>
            </div>

            <aside class="lp-data__card">
                <h3 class="lp-data__card-title">اگر فردا بخواهید بروید</h3>
                <p class="lp-data__card-text">
                    داده‌های شما در یک پایگاه دادهٔ استاندارد MySQL است. با درخواست کتبی، نسخهٔ کامل
                    داده‌های آژانس در قالب فایل تحویل داده می‌شود و پس از آن حساب بسته می‌شود.
                </p>
                <p class="lp-data__card-note">هزینه‌ای برای خروج داده گرفته نمی‌شود.</p>
            </aside>
        </div>
    </section>

    {{-- ===== ۷. پرسش‌ها ===== --}}
    <section class="lp-section lp-section--alt" id="faq">
        <div class="lp-wrap">
            <div class="lp-section__head">
                <p class="lp-eyebrow">پرسش‌های متداول</p>
                <h2 class="lp-h2">چیزهایی که پیش از انتخاب می‌پرسند</h2>
            </div>

            <div class="lp-faq">
                <details class="lp-faq__item" open>
                    <summary>نصب یا آموزش لازم دارد؟</summary>
                    <p>
                        نه. در مرورگر باز می‌شود، روی کامپیوتر و موبایل. کسی که تا حالا اکسل باز کرده
                        می‌تواند در چند دقیقه ملک ثبت کند.
                    </p>
                </details>

                <details class="lp-faq__item">
                    <summary>اینترنت قطع شود چه می‌شود؟</summary>
                    <p>
                        فایلیار روی سرور کار می‌کند، پس برای ثبت و دیدن اطلاعات به اینترنت نیاز دارد.
                        اگر اتصال شما ضعیف است، این را از اول بدانید بهتر از این است که بعداً بفهمید.
                    </p>
                </details>

                <details class="lp-faq__item">
                    <summary>داده‌ها کجا نگه‌داری می‌شود؟</summary>
                    <p>
                        روی سروری در ایران، در پایگاه دادهٔ MySQL. هر شب نسخهٔ پشتیبان گرفته می‌شود و
                        هفت نسخهٔ آخر نگه داشته می‌شود.
                    </p>
                </details>

                <details class="lp-faq__item">
                    <summary>چند نفر می‌توانند هم‌زمان کار کنند؟</summary>
                    <p>
                        در پلن آژانس، بدون سقف. مدیر همهٔ فایل‌های آژانس را می‌بیند؛ هر مشاور می‌تواند
                        فقط فایل‌های خودش را ببیند یا — اگر مدیر اجازه بدهد — همهٔ آژانس را.
                    </p>
                </details>

                <details class="lp-faq__item">
                    <summary>چه چیزی هنوز در فایلیار نیست؟</summary>
                    <p>
                        صادقانه: قرارداد و مبایعه‌نامه، گزارش مالی و گزارش عملکرد دوره‌ای هنوز ساخته
                        نشده‌اند. این‌ها در نقشهٔ راه هستند، ولی امروز نیستند. اگر همین حالا به آن‌ها
                        نیاز دارید، فایلیار ابزار کاملی برای شما نیست.
                    </p>
                </details>

                <details class="lp-faq__item">
                    <summary>اگر راضی نبودم، فایلم چه می‌شود؟</summary>
                    <p>
                        پلن رایگان محدودیت زمانی ندارد، پس می‌توانید با دادهٔ واقعی خودتان امتحان کنید.
                        اگر رفتید، نسخهٔ کامل داده‌های آژانس به شما تحویل داده می‌شود.
                    </p>
                </details>
            </div>
        </div>
    </section>

    {{-- ===== ۸. فراخوان پایانی ===== --}}
    <section class="lp-final">
        <div class="lp-wrap lp-final__inner">
            <h2 class="lp-final__title">امروز شروع کنید، با فایل‌های خودتان</h2>
            <p class="lp-final__text">
                پلن رایگان بدون کارت بانکی و بدون محدودیت زمانی است. اگر آژانس بزرگ‌تری دارید،
                یک ایمیل کافی است.
            </p>
            <div class="lp-cta lp-cta--center">
                <a class="btn btn--primary" href="mailto:hello@failyar.ir?subject=شروع با فایلیار">درخواست حساب</a>
                <a class="btn btn--secondary" href="{{ route('login') }}">ورود به پنل</a>
            </div>
        </div>
    </section>
</main>

<footer class="lp-footer">
    <div class="lp-wrap lp-footer__inner">
        <div class="lp-footer__brand">
            <span class="lp-brand__mark" aria-hidden="true">ف</span>
            <span>
                <span class="lp-brand__name">فایلیار<span class="lp-brand__latin" dir="ltr">Failyar</span></span>
                <span class="lp-brand__tagline">CRM آژانس املاک</span>
            </span>
        </div>

        <nav class="lp-footer__links" aria-label="پیوندهای پانویس">
            <a href="#screens">پنل</a>
            <a href="#price">تعرفه</a>
            <a href="#faq">پرسش‌ها</a>
            <a href="{{ route('login') }}">ورود</a>
            <a href="mailto:hello@failyar.ir">تماس</a>
        </nav>

        <p class="lp-footer__copy">
            <span dir="ltr">failyar.ir</span> — ساخته‌شده در ایران برای آژانس‌های املاک ایران.
        </p>
    </div>
</footer>

</body>
</html>
