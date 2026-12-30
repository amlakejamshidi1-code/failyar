# Handoff — بستن آیتم‌های UX (نشان آرشیو، شمارنده، پیوند پس از ادغام)

**تاریخ:** ۲۰۲۶-۱۲-۳۰
**پروژه:** فایلیار (`/home/mohamad-jamshidi/Jcode Projects/failyar`) — Laravel 13، PHP 8.3
**شاخه:** `main` · **کامیت‌های این سشن:** `837b690` (کد) و `5b81be0` (مستندات)

---

## ✅ کارهای این سشن

### ۱. رفع چهار آزار UX (کارگرهای swarm موازی، کامیت `837b690`)
- **نشان «آرشیوشده» روی کارت ملک** — `laravel/resources/views/properties/_card.blade.php` (خط ۷۷–۷۹، کلاس `property-card__archived-badge`). فقط وقتی `$isArchived` درست است نمایش داده می‌شود.
- **شمارندهٔ آرشیو کنار چک‌باکس «شامل آرشیوها»** — `properties/index.blade.php:111` و `customers/index.blade.php:72`، هر دو با `\App\Support\Digits::toPersian($archivedCount)`. شمارش در کنترلر (`PropertyController::index` / `CustomerController::index`) و محدود به آژانس کاربر (`visibleTo($user)` + `withTrashed`).
- **ارقام فارسی در پیام موفقیت ادغام مشتری** — `CustomerMergeController` خطوط ۱۳۵–۱۳۷ (`Digits::toPersian($counts[...])`).
- **پیوند «مشاهدهٔ مشتری» در پیام فلش پس از ادغام** — فلگ `view_merge_survivor` در ریدایرکت + لینک در `customers/index.blade.php`.
- **دکمهٔ «بازگردانی» روی کارت آرشیوی در فهرست** — `properties/_card.blade.php` خط ۸۱–۹۱ (پیش‌تر فقط در صفحهٔ خود ملک بود).

### ۲. مستندسازی (کامیت `5b81be0`)
- `07_TASKS/BACKLOG.md`: هر پنج عضو بخش «چه چیزی اذیت کرد» تیک خورد؛ تنها `ERR-2026-004` باز ماند.
- `08_LOGS/CHANGELOG.md`: مدخل تازهٔ ۲۰۲۶-۱۲-۳۰ بالای فایل.
- خطای موقت در ویرایش CHANGELOG (بازنویسی ناقص توسط ابزار نوشتن) با `git checkout 837b690 -- 08_LOGS/CHANGELOG.md` برگشت و سپس مدخل درست با ویرایش لنگری افزوده شد. سبک کار درست: ویرایش لنگری، نه بازنویسی کامل فایل.

### ۳. تسک‌های Todoist (پروژهٔ `Failyar.ir` = `6jGphx4XQMp428C3`)
پنج تسک با `complete-tasks` بسته شدند (۴ از ۴، سپس ۱ از ۱):
- `6jGvxgFc5H3wv473`، `6jGvxgJXJ6X6cWXV`، `6jGvxgMCVQrvP833`، `6jGvxgMV7jJ9qh9V` — آیتم‌های UX/آرشیو.
- `6jGM26MQWQ7xmF7x` — جست‌وجوی `q` شامل `area_name`. این مورد **از قبل پیاده‌شده بود**؛ با آزمون `test_search_q_includes_area_name` در `PropertyFilterTest` (۱ پاس / ۴ assert) اثبات شد.

---

## 🧪 آزمون‌ها
```bash
cd laravel
php artisan test                          # ۶۵۳ پاس / ۲۵۲۲ assert، EXIT=0 (آخرین اجرا: 2026-12-30 11:04Z)
php artisan test --filter=PropertyFilterTest
```
- `./vendor/bin/pint --test` روی فایل‌های PHP تغییرکرده: PASS (بدون تغییر PHP در این سشن).

---

## 📦 فایل‌های تغییرکرده در این سشن
**کد (کامیت `837b690`):** `laravel/resources/views/properties/{_card,index}.blade.php`، `laravel/resources/views/customers/index.blade.php`، `laravel/app/Http/Controllers/{PropertyController,CustomerController,CustomerMergeController}.php`
**مستندات (کامیت `5b81be0`):** `07_TASKS/BACKLOG.md`، `08_LOGS/CHANGELOG.md`، `handoff.md`
**بدون تغییر:** migration نداشت؛ پکیج جدید اضافه نشد؛ `agency_id` فقط از نشست کاربر احراز‌شده.

---

## ⏳ کارهای باقی‌مانده / نیازمند تصمیم

1. **`ERR-2026-004` (پاسخ ۴۰۳ به جست‌وجوی «سعادت») — باز.** در لایهٔ وب‌سرور/هاست/WAF است نه کد اپ. مدخل `08_LOGS/ERRORS.md` و بخش cPanel در CHANGELOG ۲۰۲۶-۱۲-۲۷ را ببینید. نیازمند بررسی WHM/هاست.
2. **`ERR-2026-006` (بن مسیر مستقیم) — نامشخص.** از مسیر VPN قابل تفکیک نبود.
3. **سه بند بخش «پیگیری‌های پس از TASK-010» در BACKLOG گمان می‌رود قدیمی‌اند** (تطبیق معکوس = TASK-019، شمارش اتصال روی کارت تقاضا = TASK-020/021، بازگردانی تقاضا = TASK-017). پیش از هر کار، صحت‌سنجی و تیک خوردنشان لازم است؛ در این سشن دست نخوردند چون درخواست نبود.
4. **کانال پیامکی/ایمیلی اعلان‌ها** — خارج از دامنهٔ TASK-023 (هزینه دارد، تسک جداست).
5. **بررسی مرورگر واقعی برای زنگ اعلان** (`TASK-023` / `app-shell.js`) هنوز انجام نشده (فقط آزمون سرور).

---

## 🧠 نکات کاری این سشن (برای سشن بعد)

- **قفل هارنس روی مسیرهای بیرون از ریشهٔ پروژه:** هر دستور bash/subshell که مسیر مطلق بیرون از ریشه (`/tmp/...`) بنویسد یا نامش را ذکر کند، بلوک می‌شود؛ حتی رشتهٔ متنی داخل heredoc که شبیه مسیر بیرونی باشد. نوشتن فایل موقت فقط داخل ریشهٔ پروژه (و سپس حذفش) جواب می‌دهد.
- **ابزار ویرایش فایل:** برای فایل‌های بزرگ از ویرایش لنگری (`match`/`replace` روی یک رشتهٔ دقیق) استفاده شود؛ بازنویسی کامل فایل ریسک حذف ۳۰۰ خط محتوای تاریخی را دارد. اگر خواستید محتوای فایل را کامل بازنویسی کنید (مثل همین `handoff.md`) اول مطمئن شوید نسخهٔ در git قابل برگشت است (`git checkout <sha> -- <path>`).
- **Todoist:** نام ابزار `complete-tasks` با خط تیره است و ورودی `{"ids": [...]}` می‌گیرد؛ `find-tasks` باید فیلتر `projectId: "6jGphx4XQMp428C3"` داشته باشد.
- **پیش از «انجام‌شده» گفتن یک تسک Todoist، وجود پیاده‌سازی را با grep و آزمون واقعی اثبات کنید** (مورد جست‌وجوی `area_name` از قبل پیاده شده بود).
- **`php artisan test` در این محیط از ۳ ثانیه طولانی‌تر می‌شود به پس‌زمینه می‌رود**؛ با `wait`/`output` خروجی را بخوانید، نه با تصور قبلی.
- **قاعدهٔ graphify:** `graphify-out/graph.json` موجود است؛ برای پرسش کدی اول `graphify def/callers/query` و پس از تغییر کد `graphify update .`.
- **مستندسازی:** هر تغییر در `08_LOGS/CHANGELOG.md` (جدیدترین بالا) و `07_TASKS/BACKLOG.md` و در صورت لزوم `02_ARCHITECTURE/DECISIONS.md` ثبت شود؛ `07_TASKS/STATE.yaml` را هم به‌روز نگه دارید.
