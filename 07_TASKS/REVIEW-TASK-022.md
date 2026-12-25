# گزارش بازبینی — TASK-022: دلیل بستن برای تقاضاهای بسته‌شده

> تاریخ: ۲۰۲۶-۱۲-۲۵ · بازبین: crm-lead (خودآزمایی با شاهد اجرای واقعی) · دور: ۱
> نتیجهٔ نهایی: **PASS** — بدون یافتهٔ باز
> مبنا: `07_TASKS/PLAN-TASK-022.md` (۱۶ معیار)، تأیید محمد: «با پیشنهادات خودت کار و پیش ببر» (هر شش پیش‌فرض پلن: دلیل اجباری، فهرست شش‌گانه، پاک‌شدن دلیل با reopen، روت جدا `PATCH /demands/{demand}/close-reason`، فرم `<details>` روی کارت و صفحهٔ تطبیق، برچسب‌های فارسی جدول پلن)
> دامنه: گام ۹ آیتم ۶ از `NEXT-ACTIONS.md` — فقط دلیل بستن؛ بدون تغییر قواعد تطبیق/امتیاز و بدون فیلتر/گزارش (تصمیم ۵۹).

---

## ۱. دامنهٔ بازبینی

- **Migration (جدید):** `laravel/database/migrations/2026_12_24_000011_add_close_reason_to_demands_table.php` — افزودن `close_reason` (VARCHAR(30), nullable, بعد از `status`) و `close_note` (TEXT, nullable, بعد از `close_reason`)؛ `down()` هر دو را drop می‌کند؛ بدون ایندکس، بدون backfill، بدون تغییر ستون موجود.
- **مدل و گزینه‌ها:** `Demand` — `close_reason`/`close_note` در `#[Fillable]` + کمکی `closeReasonLabel()`؛ `DemandOptions` — `CLOSE_REASONS` (شش کلید)، `CLOSE_REASON_OTHER`، `closeReasons()`، `closeReasonKeys()`، `closeReasonLabel(?string)` (ناشناخته/خالی → `—`).
- **اعتبارسنجی:** `app/Http/Requests/CloseDemandRequest.php` (جدید) — `authorize()` = `$this->user()?->can('close', $demand) === true`؛ `close_reason` `required|string|Rule::in(closeReasonKeys())`؛ `close_note` `nullable|string|max:1000`؛ در `after()`: `other` با توضیح خالی (پس از trim) → خطای `close_note` با پیام «برای گزینهٔ سایر، توضیح دلیل را بنویسید.»؛ `prepareForValidation()` حذف `agency_id`/`status`/`deleted_at` و trim توضیح (خالی → null)؛ پیام‌ها و `attributes()` فارسی.
- **کنترلر:** `DemandController::close(CloseDemandRequest, Demand)` — همان `authorize('close')` + `status=closed` + ذخیرهٔ هر دو ستون (`close_note` با `?? null`) + فلش «تقاضا بسته شد.»؛ `reopen()` — `status=active` + null شدن هر دو ستون + فلش «تقاضا باز شد.»؛ `closeReason()` (جدید) — فقط روی تقاضای بسته (وگرنه خطای `close_reason` با باگ‌بک `withInput`)، به‌روزرسانی دو ستون، فلش «دلیل بستن تقاضا به‌روزرسانی شد.»؛ `payload()` — `unset` شامل `close_reason`, `close_note`, `status` شد تا `store/update` هرگز این‌ها را ننویسند.
- **روت:** `PATCH /demands/{demand}/close-reason` → `demands.close-reason`، داخل همان گروه `demands` (کنار `close`/`reopen`). binding همان `resolveRouteBindingQuery` + `visibleTo` امروز است.
- **ویوها:** `resources/views/demands/partials/_close_form.blade.php` (جدید) — فرم مشترک `PATCH` با hidden `_close_target` (id تقاضا) تا `old()`/خطاها فقط روی همان کارتی که ارسال شده بازتاب یابند؛ انتخابگر `DemandOptions::closeReasons()` با گزینهٔ خالی «انتخاب دلیل…»؛ textarea با `maxlength=1000`؛ دکمه «ثبت دلیل و بستن تقاضا» / «ذخیرهٔ دلیل جدید». `_card.blade.php` — بلوک `.demand-close-reason` روی کارت بسته (غیرآرشیو): «دلیل بستن:» + برچسب + توضیح؛ `<details class="close-demand">` با `@can('close')` — جمع‌بندی «بستن تقاضا» (فعال) یا «تغییر دلیل بستن» (بسته)، باز شدن خودکار هنگام خطای همان تقاضا. `matching.blade.php` — هشدار بسته با «این تقاضا بسته شده است — دلیل: **…**. اتصال تازه نمی‌پذیرد.» + توضیح + فرم تغییر دلیل؛ دکمه/فرم reopen موجود دست‌نخورده. `demands/index.blade.php` — فلش خطای عمومی `$errors->any()` / `$errors->first()` جای فلش مخصوص `matching` (خطاهای `DemandMatchingController` همچنان از همان مسیر دیده می‌شوند).
- **CSS:** `public/css/app.css` — فقط افزودن: `.demand-close-reason` (+ `__line`/`__label`/`__note` و گونهٔ کهربایی روی کارت بسته)، `.close-demand` (`summary` بدون marker با نشانهٔ +/−)، `.close-demand__form` (گرید فشرده با استایل border-دار فیلدها در محدودهٔ خودش)، `.demand-card__actions > details.close-demand[open] { flex-basis: 100% }` تا فرم باز تمام عرض ردیف را بگیرد. بدون تغییر کلاس موجود.
- **آزمون‌ها:** `tests/Feature/Demands/DemandCloseReasonTest.php` (جدید، ۲۱ آزمون)؛ `tests/Feature/Demands/DemandTest.php` — `test_close_and_reopen_flip_status` با payload `close_reason=sold` و assert پاک‌شدن پس از reopen (تقویت‌شده، نه تضعیف)؛ `tests/Unit/DemandOptionsTest.php` (+۲ آزمون: ترتیب/برچسب‌ها، ناشناخته → `—`).

---

## ۲. شاهد آزمون (همه اجراشده، خروج واقعی)

```
vendor/bin/pint --dirty --format agent
{"tool":"pint","result":"passed"}

php artisan test --compact
{"tool":"phpunit","result":"passed","tests":616,"passed":616,"assertions":2343,"duration_ms":22427}
EXIT=0
```

پایهٔ TASK-021: ۵۹۳ تست / ۲۲۳۹ assert. اکنون ۶۱۶ / ۲۳۴۳ — **۲۳ آزمون تازه** و ۱۰۴ assert بیشتر؛ هیچ آزمون موجودی حذف یا تضعیف نشد.

| فایل | تعداد | یادداشت |
|---|---|---|
| `tests/Feature/Demands/DemandCloseReasonTest.php` (جدید) | ۲۱ | همه گذشتند |
| `tests/Unit/DemandOptionsTest.php` (+۲) | ۲ | ترتیب کلیدها و برچسب‌ها؛ ناشناخته/تهی → `—` |
| `tests/Feature/Demands/DemandTest.php` (به‌روزرسانی) | ۱ به‌روزشده | `test_close_and_reopen_flip_status` با دلیل و assert پاک‌شدن |

| آزمون (خلاصه) | چه چیزی را قفل می‌کند |
|---|---|
| close without reason rejected + status unchanged | معیار ۱ |
| close with sold + note saves all | معیار ۲ |
| other without note rejected / with note accepted / whitespace-only rejected | معیار ۳ |
| invalid key rejected / note > 1000 chars rejected | معیار ۴ و ۳ |
| reopen clears reason + note | معیار ۵ |
| close-reason route: changes reason on closed, rejects on active | معیار 6 |
| close-reason route validates like close (empty / other-no-note; reason unchanged) | معیار 6 |
| owner agent can close and edit own demand | معیار ۱۰ |
| colleague (agency scope, not owner/manager) → 403 on both | معیار ۱۰ |
| non-owner own-scope agent → 404 on close-reason | معیار ۱۰ |
| other-agency demand → 404 on close | معیار ۱۰ |
| guest → login redirect on both | معیار ۱۰ |
| spoofed `agency_id`/`status` ignored | معیار ۱۱ |
| store/update cannot write close fields or status | معیار ۱۲ |
| index card shows reason label, sold label, note, right route names, «تغییر دلیل بستن» | معیار ۷ |
| legacy closed demand without reason shows «—» | معیار ۷ و ۱۳ |
| archived closed demand shows no reason block | معیار ۷ |
| matching page shows reason, note, close-reason route, «تغییر دلیل بستن» | معیار ۸ |
| `<script>alert(1)</script>` note escaped on card and matching | معیار ۹ |

---

## ۳. معیارهای پذیرش

| # | معیار | نتیجه | شاهد |
|---|---|---|---|
| ۱ | بستن بدون `close_reason` رد می‌شود و وضعیت تغییر نمی‌کند | ✅ | `test_close_without_reason_is_rejected_and_status_stays_active` |
| ۲ | بستن با دلیل معتبر هر دو ستون را ذخیره می‌کند؛ فرم بدون JS کار می‌کند | ✅ | `test_close_with_reason_and_note_saves_everything`؛ `<details>` + `select`/`textarea`/`button` بومی؛ مرورگر: ثبت واقعی → فلش «تقاضا بسته شد.» |
| ۳ | `other` بدون توضیح رد؛ با توضیح پذیرفته؛ >۱۰۰۰ رد | ✅ | سه آزمون `other` + `note_longer_than_1000...`؛ مرورگر: خطای «برای گزینهٔ سایر، توضیح دلیل را بنویسید.» و سپس پذیرش |
| ۴ | کلید نامعتبر رد می‌شود | ✅ | `test_invalid_close_reason_key_is_rejected` |
| ۵ | `reopen` فعال می‌کند و هر دو ستون null می‌شوند | ✅ | `test_reopen_clears_close_reason_and_note`؛ مرورگر: reopen واقعی → `{closed:false, reason:null}` و در DB `close_reason=null, close_note=null` |
| ۶ | تغییر دلیل روی بسته فقط دلیل را عوض می‌کند؛ روی فعال رد می‌شود | ✅ | `test_close_reason_route_changes_reason_on_closed_demand`، `..._rejects_active_demand`، `..._validates_like_close`؛ مرورگر: «سایر» + توضیح → «دلیل بستن تقاضا به‌روزرسانی شد.» |
| ۷ | کارت بسته دلیل + توضیح را نشان می‌دهد؛ آرشیو چیزی اضافه نمی‌گیرد | ✅ | `test_index_card_shows_close_reason_and_note`، `test_legacy_closed_demand_without_reason_shows_dash`، `test_archived_closed_demand_shows_no_reason_block`؛ اسکرین‌شات `03`/`04` |
| ۸ | صفحهٔ تطبیق دلیل را در هشدار نشان می‌دهد | ✅ | `test_matching_page_shows_close_reason_and_note`؛ اسکرین‌شات `05`/`06` |
| ۹ | توضیح escape می‌شود | ✅ | `test_close_note_is_escaped_on_card_and_matching_page` |
| ۱۰ | مدیر آژانس یا مالک رکورد؛ هم‌آژانس غیرمالک ۴۰۳؛ غیرمالکِ own-scope ۴۰۴؛ آژانس دیگر ۴۰۴؛ مهمان → `/login` | ✅ | پنج آزمون مجوز/جداسازی در `DemandCloseReasonTest` |
| ۱۱ | `agency_id` از ورودی خوانده نمی‌شود؛ جعل `agency_id`/`status` بی‌اثر | ✅ | `test_spoofed_agency_and_status_in_close_payload_are_ignored` |
| ۱۲ | `store`/`update` نمی‌توانند `close_*`/`status` را بنویسند | ✅ | `test_store_and_update_cannot_write_close_fields_or_status` |
| ۱۳ | مجموعهٔ سبز؛ پایه ۵۹۳/۲۲۳۹ حفظ و آزمون تازه افزوده | ✅ | ۶۱۶ / ۲۳۴۳، EXIT=0 (بخش ۲) |
| ۱۴ | `pint --dirty --format agent` پاس | ✅ | `{"tool":"pint","result":"passed"}` |
| ۱۵ | مرورگر واقعی ۱۴۴۰/۳۹۰: فرم، ثبت، نمایش، تغییر دلیل، reopen و پاک‌شدن؛ `overflow:false`, `consoleErrors:[]` | ✅ | بخش ۴ |
| ۱۶ | `migrate` و `migrate:rollback` migration تازه بدون خطا | ✅ | بخش ۵ |

---

## ۴. شاهد مرورگر واقعی (Chrome headless + CDP)

سرور `php artisan serve --host=127.0.0.1 --port=8123` روی **کپی** پایگاه توسعه (`/tmp/crm-022-verify.sqlite` از طریق `DB_DATABASE`) — `database/database.sqlite` دست‌نخورده ماند. کاربر مدیر `09120000001` (id=1، آژانس ۱)، تقاضاهای ۱۰/۱۱ فعال و ۸/۹ بستهٔ قدیمی (`close_reason=sold`).

```
after login: /dashboard
active cards: 1
closed cards: 3
activeId: 10
close details open at 1440: {"overflow":false,"widths":"1425/1440"}
after close submit: /demands | flash=تقاضا بسته شد.
closed card includes reason label: true | sold label: true | note: true
closed card has change-reason summary: true
1440 closed index: {"overflow":false,"widths":"1440/1440"}
390 closed index: {"overflow":false,"widths":"390/390"}
matching hint: این تقاضا بسته شده است — دلیل: ملک پیدا شد و معامله انجام شد. اتصال تازه نمی‌پذیرد.
… معامله نهایی شد در تست مرورگر … باز کردن تقاضا … تغییر دلیل بستن
matching has change reason details: true
matching 1440: {"overflow":false,"widths":"1425/1440"}
matching 390: {"overflow":false,"widths":"390/390"}
after other-no-note: /demands/10/matching | errors=برای گزینهٔ سایر، توضیح دلیل را بنویسید. | detailsOpen=true
error state 1440: {"overflow":false,"widths":"1425/1440"}
after other-with-note: /demands/10/matching | flash=دلیل بستن تقاضا به‌روزرسانی شد.
matching now: این تقاضا بسته شده است — دلیل: سایر. اتصال تازه نمی‌پذیرد. … مشتری دیگر دنبال ملک نیست
reopen control present: true / button:true
after reopen: /demands/10/matching | flash=تقاضا باز شد.
after reopen card has reason block: { closed: false, reason: null, hasCloseForm: true }
index after reopen 1440: {"overflow":false,"widths":"1440/1440"}
legacy card 8: … دلیل بستن: ملک پیدا شد و معامله انجام شد legacy row …
console errors: []
```

- همهٔ اندازه‌ها بدون سرریز افقی؛ `consoleErrors: []`.
- اسکرین‌شات‌ها در `/tmp/crm-022-shots/`: `01`/`02` فرم باز بستن (۱۴۴۰/۳۹۰)، `03`/`04` کارت بسته پس از ثبت (۱۴۴۰/۳۹۰)، `05`/`06` صفحهٔ تطبیق بسته (۱۴۴۰/۳۹۰)، `07` خطای «سایر» بدون توضیح (۱۴۴۰)، `08` فهرست پس از reopen.
- پس از reopen در DB: `{"id":10,"status":"active","close_reason":null,"close_note":null}`.
- یادداشت: `.env` خوانده نشد؛ اعتبارنامهٔ تست فقط در کپی موقت DB و در همان اجرا بود. اسکریپت CDP در `/tmp/crm-022-cdp.mjs` است (خارج از مخزن).

---

## ۵. Migration روی پایگاه توسعه

- پیش از اجرا: `cp database/database.sqlite /tmp/database.sqlite.bak-task022` (بکاپ).
- `php artisan migrate --force` → `2026_12_24_000011_add_close_reason_to_demands_table .. 19.08ms DONE`؛ `migrate:status` → `[11] Ran`.
- `php artisan migrate:rollback --step=1 --force` → `.. 26.11ms DONE`؛ `php artisan migrate --force` → `.. 18.07ms DONE`؛ `migrate:status` → `[11] Ran`.
- `database/database.sqlite` پس از آزمون‌ها: هر پنج تقاضا `active` و `close_reason`/`close_note` تهی — همان وضعیت پیش از کار.

---

## ۶. یافته‌ها و اصلاح‌های حین کار

1. **F1 (هنگام پیاده‌سازی، پیش از بازبینی) — نشت `old()`/خطاها به همهٔ کارت‌ها.** partial اولیه با `@error`/`old()` ساده بود و با چند کارت در یک صفحه، مقدار و خطای فرم خطادار روی همهٔ کارت‌ها می‌نشست. اصلاح: hidden `_close_target` در فرم و مقایسه با id تقاضا در partial و در `@php $closeFormOpen` کارت/تطبیق؛ خطاها فقط روی همان کارت رندر و همان `<details>` باز می‌شود. (آزمون مرورگر `07` باز‌ماندن details را تأیید کرد.)
2. **F2 (هنگام پیاده‌سازی) — حذف مقدار null در `validated()`.** کنترلر ابتدا `$validated['close_note']` را بی‌قید می‌خواند؛ چون `validated()` کلیدهای null را حذف می‌کند، `?? null` در `close()` و `closeReason()` گذاشته شد.
3. **F3 (هنگام پیاده‌سازی) — تست `test_close_and_reopen_flip_status`.** با اجباری‌شدن دلیل، payload قدیم رد می‌شد؛ طبق تصمیم ۱ پلن، تست با `close_reason=sold` به‌روز و با assert پاک‌شدن پس از reopen تقویت شد (نه تضعیف).
4. **F4 (هنگام پیاده‌سازی) — تست `test_non_owner_agent_gets_not_found`.** تقاضای آزمون به‌طور پیش‌فرض به `$this->owner` نسبت داده می‌شد و ۳۰۲ می‌گرفت؛ به `$this->colleague` منتقل شد تا ۴۰۴ binding واقعاً آزموده شود.
5. **نکتهٔ آگاهانه:** با بسته‌شدن از طریق فرم کارت، `data-confirm` حذف شد چون خود انتخاب دلیل + دکمهٔ «ثبت دلیل و بستن تقاضا» تأیید کافی است (پیشنهاد پذیرفتهٔ پلن).

---

## ۷. موارد باز

- ✅ **استقرار روی `failyar.ir` انجام شد (۲۰۲۶-۱۲-۲۵):** ۱۱ فایل با `deploy-files.ts`، بکاپ `db-20261225-102356.sql.gz` (EXIT=0)، `migrate --force` روی سرور (`2026_12_24_000011 ... DONE`، ستون‌ها `close_reason`/`close_note` ساخته شد)، فایل PHP موقت خودش را پاک کرد (۴۰۴). آزمون واقعی مرورگر روی دامنهٔ زنده: ورود مدیر، ساخت «مشتری آزمون ۰۲۲» + تقاضا از فرم واقعی، بستن با `sold` + توضیح، نمایش دلیل/توضیح روی کارت و صفحهٔ تطبیق، خطای «سایر» بدون توضیح با بازماندن فرم، ذخیرهٔ «سایر» + توضیح، reopen و پاک‌شدن دلیل؛ `consoleErrors:[]`؛ سرریز ۱۴۴۰/۳۹۰ فقط منوی کشویی بستهٔ طراحی‌شده. رکورد آزمایشی (مشتری ۱ + تقاضای ۱) به تصمیم محمد (۲۰۲۶-۱۲-۲۵) فعلاً نگه داشته می‌شود. جزئیات: `06_DEPLOY/DEPLOY.md` بخش TASK-022.
- فیلتر فهرست بر اساس دلیل بستن، گزارش/آمار و خروجی CSV عمداً خارج از دامنه‌اند (تصمیم ۵۹).
