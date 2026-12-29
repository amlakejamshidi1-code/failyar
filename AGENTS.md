# AGENTS.md - دستورالعمل مرکزی هارنس پروژه

## هدف
این فایل قواعد مشترک کار روی Real Estate CRM را مشخص می‌کند. مرجع تصمیم‌های پروژه، فایل‌های همین هارنس هستند؛ هر تصمیم تازه یا تغییر مهم باید در سند مربوط ثبت شود.

## شروع هر وظیفه
0. ابتدا `07_TASKS/STATE.yaml` و `05_WORKFLOWS/ORCHESTRATION.md` را بخوانید؛ ترتیب کار، نقش هماهنگکننده، سقف تکرار و نقاط توقف آنجا تعریف شده است.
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

## تسک‌های Todoist
- همهٔ تسک‌های فعال پروژهٔ فایلیار در Todoist فقط در پروژهٔ `Failyar.ir` (projectId: `6jGphx4XQMp428C3`) نگهداری می‌شوند؛ سکشن قدیمی `Failyar.ir` در Inbox حذف و تسک‌هایش به همین پروژه منتقل شده‌اند.
- برای دیدن یا انتخاب تسک‌ها همیشه `find-tasks` را با فیلتر `projectId: "6jGphx4XQMp428C3"` صدا بزن و در صورت وجود `next_cursor` صفحه‌بندی را کامل کن. بدون فیلتر پروژه، تسک‌های Inbox و پروژه‌های دیگر هم برمی‌گردند و نباید پیشنهاد شوند.
- پیشنهاد تسک یا انتخاب تسک برای انجام باید فقط از تسک‌های همین پروژه باشد، نه Inbox یا سایر پروژه‌ها.
- نام ابزار MCP درست `find-tasks` (با خط تیره) است: `mcp` با `action: "call"`، `server: "todoist"` و `tool: "find-tasks"`.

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
