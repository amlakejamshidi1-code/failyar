# AGENTS.md - دستورالعمل مرکزی هارنس پروژه

## هدف
این فایل قواعد مشترک کار روی Real Estate CRM را مشخص می‌کند. مرجع تصمیم‌های پروژه، فایل‌های همین هارنس هستند؛ هر تصمیم تازه یا تغییر مهم باید در سند مربوط ثبت شود.

## حافظه و هندآف (الزامی)

- **در شروع هر سشن** پیش از هر کاری `memory.md` (دانش پایدار: قوانین، ترجیحات، معماری، gotchaها) و بعد `handoff.md` (وضعیت جاری: آخرین کارها، کارهای باز، آخرین نتیجهٔ تست) را بخوانید.
- **`memory.md` منبع حقیقت قواعد پایدار است.** فقط تصمیم/ترجیح/قاعدهٔ پایدار یا gotcha تازه را آنجا ثبت کنید؛ لاگ کار، شمارش تست و کامیت را در آن ننویسید. هر مدخل تاریخ دارد؛ اگر مدخلی جایگزین شد، مدخل قدیمی را به‌روزرسانی یا حذف کنید تا دو مدخل متناقض نمانند.
- **`handoff.md` منبع حقیقت وضعیت لحظه‌ای است.** در پایان هر سشن الزاماً به‌روزرسانی شود: تاریخ، آخرین کامیت/HEAD، کارهای انجام‌شده، کارهای باز/بعدی، آخرین نتیجهٔ تست واقعی و فایل‌های untracked. آن را کوتاه و ساختاریافته (حدود یک صفحه) نگه دارید؛ تاریخچهٔ قدیمی در git می‌ماند.
- اگر بین این دو تناقض دیدید: قواعد پایدار از `memory.md` و وضعیت لحظه‌ای از `handoff.md`؛ تناقض را همان سشن رفع کنید.
- **حافظهٔ داخلی jcode (ابزار `memory`) در این ستاپ بازیابی خودکار ندارد** (Jev recall نیاز به اعتبارنامهٔ Jev دارد و `JCODE_TIER=none` است؛ fallback هم ندارد). تنظیمات jcode سراسری‌اند نه پروژه‌ای؛ پس روی آن حساب نکنید و به آن به‌عنوان منبع حقیقت تکیه نکنید. اگر چیزی با ابزار `memory` ثبت شد، خلاصهٔ پایدارش باید در `memory.md` یا `handoff.md` هم بیاید.
- **ثبت نکات مهم در نقاط عطف (قبل از فشرده‌شدن context):** بعد از هر نقطهٔ عطف — تمام‌شدن یک تسک، تصمیم مهم، نتیجهٔ تست/استقرار، یا خطای حل‌شده — نکات پایدار را همان‌جا در `memory.md` (و وضعیت لحظه‌ای را در `handoff.md`) ثبت کنید. منتظر پایان سشن یا فشرده‌شدن (compact) context نمانید؛ jcode به‌صورت خودکار و بر اساس آستانهٔ توکن پیام‌های قدیمی را خلاصه می‌کند و جزئیات مهم ممکن است از دست برود.
- **بستن تودوها:** هر آیتم تودوی ابزار `todo` را به‌محض تمام‌شدن `completed` و اگر رهایش کردید `cancelled` کنید؛ مخصوصاً قبل از پایان نوبت، قبل از توقف یک کارگر swarm و بعد از تحویل کار. تودوهای کهنهٔ ناتمام باعث می‌شوند auto-poke در jcode مدام «ادامه بده» بفرستد و سشن را در لوپ بیندازد.
- jcode را همیشه از ریشهٔ پروژه (`/home/mohamad-jamshidi/Jcode Projects/failyar`) اجرا کنید، نه از زیرپوشه‌ها؛ حافظهٔ داخلی jcode به مسیر دقیق اجرا گره خورده است.
- **دامنه:** این قواعد، `memory.md`، `handoff.md` و حافظهٔ پروژهٔ jcode فقط مخصوص همین پروژه‌اند؛ در پروژه‌های دیگر از آن‌ها استفاده نکنید و چیزی از این پروژه به آن‌ها منتقل نکنید.

## شروع هر وظیفه
0. ابتدا `memory.md` و `handoff.md` ریشهٔ پروژه، سپس `07_TASKS/STATE.yaml` و `05_WORKFLOWS/ORCHESTRATION.md` را بخوانید؛ ترتیب کار، نقش هماهنگ‌کننده، سقف تکرار و نقاط توقف آنجا تعریف شده است.
1. `07_TASKS/CURRENT_TASK.md` را بخوانید و وضعیت، محدوده و معیارهای پذیرش را مشخص کنید.
2. محدودیت‌های مرتبط در `00_PROJECT/CONSTRAINTS.md` را بررسی کنید.
3. فایل‌های نقش مرتبط در `04_AGENTS/` و گردش‌کار مربوط در `05_WORKFLOWS/` را بخوانید.
4. اسناد مرتبط محصول، معماری، طراحی و کیفیت را فقط به‌اندازه نیاز همان وظیفه بررسی کنید.
5. اگر وظیفه `Not Started` است، پیش از اقدام، برنامه و ابهام‌ها را برای تأیید کاربر ارائه کنید.

## واژه‌گذاری و جداسازی داده‌های آژانس‌ها
- موجودیت کسب‌وکار پروژه `agency` است و نام فنی شناسه آن در پایگاه داده و کد `agency_id` است.
- هر آژانس در معماری چندمستأجری یک tenant محسوب می‌شود؛ بااین‌حال، `tenant_id` نام ستون، فیلد، متغیر، پارامتر، رابطه یا فیلتر این پروژه نیست.
- در متن‌های عمومی می‌توان از «چندمستأجری (multi-tenant)» استفاده کرد، اما در پیاده‌سازی و ارجاع به داده‌ها باید `agency_id` به‌کار رود.
- هر کوئری و عملیات داده باید به آژانس کاربر احراز‌شده محدود شود.
- `agency_id` را از ورودی فرم، URL یا هدر درخواست نپذیرید؛ آن را از کاربر احراز‌شده و نشست معتبر او تعیین کنید.
- دسترسی به داده آژانس دیگر باید رد شود و وجود آن داده افشا نشود.

## تأیید انسانی الزامی
در موارد زیر کار را متوقف کنید، پیشنهاد و پیامدها را توضیح دهید و تا دریافت تأیید کاربر ادامه ندهید:
- تغییر ساختار اصلی جداول یا اجرای migration مخرب
- حذف فایل یا داده
- افزودن پکیج یا سرویس خارجی
- تغییر قوانین مالی یا محاسباتی املاک
- تغییر تصمیم معماری تأییدشده یا محدوده وظیفه جاری

## امنیت و بومی‌سازی
- اطلاعات واقعی مشتری، رمز، کلید، توکن و مقدار محرمانه `.env` را در کد، گزارش یا مستندات قرار ندهید.
- رابط کاربری فارسی و RTL باشد؛ قواعد `03_DESIGN/RTL_RULES.md` رعایت شود.
- طراحی UI با تصویر مرجع روی `04_AGENTS/UI_DESIGNER.md` انجام شود.
- تصویر مرجع هر صفحه در `03_DESIGN/SCREENS.md` مشخص شده است؛ پیش از ساخت هر صفحه همان تصویر را باز کنید. پالت رسمی Lime Frost و فونت فقط ایران یکان است.
- تاریخ در رابط شمسی و داده ذخیره‌شده بر اساس UTC باشد.
- مبلغ‌ها طبق اسناد محصول به تومان و به‌صورت عدد صحیح ذخیره شوند.

## اجرای کار و گزارش
- فقط در محدوده وظیفه جاری کار کنید.
- اگر دو بار پیاپی یک دستور با خطای مشابه شکست خورد، تکرار آن روش را متوقف و خطا را در `08_LOGS/ERRORS.md` ثبت کنید.
- تست اجرا‌نشده را موفق اعلام نکنید؛ دستور و خروجی واقعی را گزارش دهید.
- پس از تکمیل، معیارهای پذیرش، فایل‌های تغییرکرده، نتیجه آزمون‌ها و موارد باز را گزارش کنید.
- گزینه‌های دستورهای artisan باید مستند باشند؛ در صورت تردید `php artisan help <command>` را اجرا کنید.
- تصمیم‌های معماری در `02_ARCHITECTURE/DECISIONS.md` ثبت شوند؛ `08_LOGS/DECISIONS_LOG.md` برای نمایه کوتاه تصمیم‌هاست.
- **زبان گزارش:** همهٔ گزارش‌ها (پاسخ به کاربر، `handoff.md`، `CHANGELOG.md`، `ERRORS.md` و گزارش‌های استقرار) باید فارسی روان باشند؛ اصطلاح فنی را می‌توان انگلیسی آورد ولی کلمهٔ بیگانه یا مخدوش (هندی/کره‌ای/چینی/روسی/ویتنامی و مانند آن) نباید در متن بماند.
- **بازخوانی پیش از ارسال:** پیش از نهایی‌کردن یا ارسال هر گزارش، یک بار متن را کامل بازخوانی کن و کلمات عجیب، مخدوش یا بیگانه را حذف یا اصلاح کن.

## تسک‌های Todoist
- همهٔ تسک‌های فعال پروژهٔ فایلیار در Todoist فقط در پروژهٔ `Failyar.ir` (projectId: `6jGphx4XQMp428C3`) نگهداری می‌شوند؛ سکشن قدیمی `Failyar.ir` در Inbox حذف و تسک‌هایش به همین پروژه منتقل شده‌اند.
- برای دیدن یا انتخاب تسک‌ها همیشه `find-tasks` را با فیلتر `projectId: "6jGphx4XQMp428C3"` صدا بزن و در صورت وجود `next_cursor` صفحه‌بندی را کامل کن. بدون فیلتر پروژه، تسک‌های Inbox و پروژه‌های دیگر هم برمی‌گردند و نباید پیشنهاد شوند.
- پیشنهاد تسک یا انتخاب تسک برای انجام باید فقط از تسک‌های همین پروژه باشد، نه Inbox یا سایر پروژه‌ها.
- نام ابزار MCP درست `find-tasks` (با خط تیره) است: `mcp` با `action: "call"`، `server: "todoist"` و `tool: "find-tasks"`. نام ابزارهای دیگر هم با خط تیره‌اند: `complete-tasks`، `add-tasks`، `update-tasks`، `find-completed-tasks`، `add-comments`.
- **چرخهٔ کار:** در شروع هر سشن بعد از خواندن `memory.md` و `handoff.md`، تسک‌های فعال همین پروژه را بگیر و به ترتیب `priority` خود Todoist (P1 بالاترین) کار کن. هر تسک را که تمام کردی، فقط پس از اثبات پیاده‌سازی (grep + تست واقعی) با `complete-tasks` تیک بزن.
- **شواهد قبل از تیک:** پیش از `complete-tasks` یک کامنت کوتاه با `add-comments` زیر همان تسک ثبت کن: چه چیزی تغییر کرد، کامیت یا فایل‌ها، و نتیجهٔ واقعی تست. بعد تیک بزن.
- **ساخت خودکار تسک جدید:** اگر حین کار کار جدیدی خارج از محدودهٔ تسک جاری پیدا شد یا دیدی چیزی انجام نشده است، خودت در همین پروژه تسک بساز (`add-tasks`):
  - اول تسک‌های فعال و انجام‌شدهٔ پروژه را جست‌وجو کن (`find-tasks` و `find-completed-tasks`) تا تسک تکراری ساخته نشود؛ اگر همان کار هست، به‌جای ساخت تسک جدید همان را با `update-tasks`/`add-comments` به‌روزرسانی کن.
  - عنوان فارسی روشن؛ توضیح شامل زمینه/چرا، فایل‌ها یا مسیرهای مرتبط، معیار پذیرش، و ارجاع (مثل `ERR-2026-004` یا شمارهٔ تصمیم یا کامیت).
  - `priority`: خطای مسدودکننده/بحرانی → P1؛ قابلیت اصلی در محدودهٔ پروژه → P2؛ UX و بهبود کوچک → P3؛ ایده/بک‌لاگ → P4. برچسب `jcode` بزن تا تسک‌های خودکار از دستی قابل تشخیص باشند.
  - اگر کار جدید مسدودکنندهٔ همان تسک جاری است یا خیلی کوچک و در همان محدوده است، همان سشن انجام و تیک شود؛ در غیر این صورت فقط ثبت شود برای سشن بعد. برای زیرمرحله‌های ریزِ تسک جاری تسک جدا نساز.
  - تصمیم‌ها و ترجیحات پایدار در `memory.md` می‌مانند و در Todoist تسک نمی‌شوند.
- **تسک مسدود یا نیازمند تصمیم کاربر:** تیک نخورد؛ با `add-comments` دلیل و چیزی که از کاربر لازم است را بنویس و برچسب `needs-decision` بزن.
- **تسک باز که کارش قبلاً تمام شده:** اگر با شواهد (کد + تست) دیدی تسک بازی در Todoist کارش انجام شده، با کامنت شواهد تیکش بزن.
- **هرگز تسک را حذف یا آرشیو نکن؛** فقط تکمیل یا به‌روزرسانی.
- **همگام‌سازی پایان سشن:** در `handoff.md` بخش «وضعیت Todoist» (تسک‌های بسته‌شده، ساخته‌شده، بازهای مهم) و در چک‌لیست پایان سشن به‌روزرسانی شود.

## استقرار و تطبیق با سایت

- **سایت:** `https://failyar.ir/` — هاست cPanel. API در `~/.cpanel-ai.env` (`CPANEL_HOST/USER/API_TOKEN/PORT/SCHEME`) و CLI `cpanel` در `~/.local/bin/cpanel`؛ اسکیل‌های `cpanel`/`cpanel-deploy` در `~/.jcode/skills/` و روش‌های مستندشده در `06_DEPLOY/DEPLOY.md`، `06_DEPLOY/server/deploy-files.ts` و `06_DEPLOY/build-package.sh`.
- **چرخه:** هر **۵ تسک تکمیل‌شده** (شمارنده از آخرین استقرار که در `handoff.md` ثبت است) یک بار تطبیق سایت با ریپو و استقرار انجام شود. تا رسیدن به ۵ تسک، استقرار فقط اگر کاربر صریحاً بخواهد.
- **قبل از استقرار:** `php artisan test` و `pint` سبز باشند؛ فهرست فایل‌های تغییرکرده از آخرین کامیت مستقرشده (ثبت‌شده در `handoff.md`) ساخته شود؛ فایل‌های ممنوعه (`.env`، `database.sqlite`، `vendor/`، `node_modules/`، فایل‌های بکاپ) در بسته نباشند؛ قبل از هر migration بکاپ دیتابیس و از فایل‌های در حال تغییر روی هاست بکاپ گرفته شود.
- **استقرار:** فقط فایل‌های تغییرکرده با حفظ `.env` سرور آپلود شوند؛ در صورت وجود migration، `php artisan migrate --force` روی دیتابیس واقعی اجرا شود؛ سپس `config:cache`، `route:cache`، `view:cache` و پاک‌سازی کش.
- **تأیید زنده پس از استقرار:** `/`، `/login`، `/up`، `/sitemap.xml`، `/robots.txt` پاسخ درست بدهند؛ CSS/JS لود شود؛ در صورت تغییر UI یک بررسی مرورگر واقعی انجام شود؛ لاگ خطای سرور بررسی شود. اگر چیزی خراب بود: فایل‌های تغییرکرده از بکاپ برگردانده شوند، خطا در `08_LOGS/ERRORS.md` ثبت و یک تسک Todoist ساخته شود.
- **تأیید انسانی:** استقرار عادیِ کد وقتی تست‌ها سبزند خودکار است؛ ولی قبل از migration مخرب/تغییر ساختار جداول، حذف فایل روی هاست، تغییر `.env` یا کلیدها، یا وقتی تستی قرمز است از کاربر تأیید بگیر.
- **جهت:** فقط ریپو → هاست؛ از هاست فقط برای بررسی وضعیت/لاگ/تطبیق بخوان، تغییر معکوس نده.
- **ثبت:** در `handoff.md` بخش «وضعیت استقرار» به‌روزرسانی شود: آخرین کامیت مستقرشده، تاریخ، نتیجهٔ تست و چک زنده، تغییرات در انتظار استقرار، و شمارندهٔ تسک‌های تکمیل‌شده از آخرین استقرار.

## graphify

This project has a knowledge graph at graphify-out/ with god nodes, community structure, and cross-file relationships.

When the user types `/graphify`, use the installed graphify skill or instructions before doing anything else.

Rules:
- When graphify-out/graph.json exists, use the graph before your first grep, search or source-file read for a codebase question, and put this rule in every subagent prompt that explores code. For a precise structural lookup, run a terse `file:line` command — `graphify def NAME`, `graphify callers NAME` / `graphify callees NAME` (add `--depth 3` for callers of callers), `graphify chain FROM TO`, `graphify importers FILE`, `graphify tests NAME`, or `graphify outline FILE`; `callers` already cross-checks with rg, so do not grep again to confirm. Use `graphify query "<question>"` for a broad question about how a feature spans files. Read raw files only for the lines these commands point to. Use `graphify path "<A>" "<B>"` for relationships and `graphify explain "<concept>"` for focused concepts. When the answer is under a Markdown heading, `graphify section "<heading>"` prints that section's text, so the .md need not be opened. These return a scoped subgraph, usually much smaller than GRAPH_REPORT.md or raw grep output.
- Dirty graphify-out/ files are expected after hooks or incremental updates; dirty graph files are not a reason to skip graphify. Only skip graphify if the task is about stale or incorrect graph output, or the user explicitly says not to use it.
- If graphify-out/wiki/index.md exists, use it for broad navigation instead of raw source browsing.
- Read graphify-out/GRAPH_REPORT.md only for broad architecture review or when query/path/explain do not surface enough context.
- After modifying code, run `graphify update .` to keep the graph current (AST-only, no API cost).
- A committed graphify-out/graph.json is rewritten whole on every build, so a large diff to it in a pull request is expected. Do not flag it as churn or suggest skipping the graph rebuild or its hooks.

# graphify
- **graphify** (`.claude/skills/graphify/SKILL.md`) - any input to knowledge graph. Trigger: `/graphify`
When the user types `/graphify`, use the installed graphify skill or instructions before doing anything else.
