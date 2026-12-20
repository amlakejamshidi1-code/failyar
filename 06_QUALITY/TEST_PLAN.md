# Test Plan: برنامه تست

## هدف
تعریف لایه‌های تست، مسیرهای حیاتی و معیارهای خروج از تست برای پروژه.

## ارتباط با اسناد دیگر
- معیارهای پذیرش در `06_QUALITY/ACCEPTANCE_CRITERIA.md` تعریف می‌شوند.
- قواعد امنیت و جداسازی آژانس‌ها در `06_QUALITY/SECURITY.md` آمده‌اند.
- نتیجه ارزیابی در `06_QUALITY/EVALUATION.md` ثبت می‌شود.

## لایه‌های تست
- **Unit:** منطق مستقل و قواعد محاسباتی
- **Integration:** تعامل برنامه با API، دیتابیس و ذخیره‌سازی
- **End-to-End:** مسیرهای اصلی کاربر
- **Security:** احراز هویت، مجوزها و جداسازی داده‌های آژانس‌ها با `agency_id`
- **UI:** فرم‌ها، RTL و واکنش‌گرایی
- **Performance:** جست‌وجو و فهرست‌های پرتکرار، در صورت وجود وظیفه مرتبط

## اجرای تست
در صورت آماده‌بودن پروژه و محیط اجرا، تست‌های Laravel را با دستور زیر اجرا کنید و خروجی واقعی را ثبت کنید:

    php artisan test

اگر پروژه یا محیط اجرا آماده نیست، آزمون را «اجرا نشده» ثبت کنید و دلیل را بنویسید.

## مسیرهای حیاتی MVP
1. ورود و خروج کاربر
2. ایجاد آژانس و کاربر مدیر
3. ثبت و مدیریت ملک
4. جست‌وجوی ملک
5. ثبت و مدیریت مشتری
6. ثبت و مدیریت تقاضا
7. ثبت و مشاهده پیگیری
8. جلوگیری از دسترسی یک آژانس به داده‌های آژانس دیگر
9. کنترل دسترسی نقش‌ها
10. پشتیبان‌گیری و بازیابی، پس از تعریف و آماده‌شدن قابلیت مربوط

## جداسازی داده‌های آژانس‌ها
- در عملیات داده بررسی شود که کاربر فقط به داده‌های آژانس خودش دسترسی دارد.
- `agency_id` از نشست و کاربر احراز‌شده تعیین شود.
- آزمون‌ها باید تلاش برای خواندن و تغییر داده متعلق به آژانس دیگر را، در مسیرهای مرتبط، پوشش دهند.
- احتمال نشت داده بین آژانس‌ها نقص بحرانی است.

## معیار خروج
- معیارهای پذیرش الزامی با شواهد بررسی شده باشند.
- نتیجه آزمون‌های اجراشده ثبت شده باشد.
- نقص امنیتی بحرانی یا دسترسی بین آژانس‌ها باز نمانده باشد.
- آزمون اجرا‌نشده صریحاً گزارش شده باشد.

## خروجی
- فهرست آزمون‌های اجراشده و خروجی واقعی
- وضعیت مسیرهای حیاتی: پاس / رد / اجرا نشده
- فهرست خطاهای باز با شدت و شناسه

## TASK-013: Agency Isolation Coverage Matrix

| Model | Read | Create | Update | Delete | Toggle | Reorder | Archive/Restore | Image | Match |
|-------|------|--------|--------|--------|--------|---------|-----------------|-------|-------|
| Property | ✅ | ✅ (scope) | ✅ | ✅ | — | — | ✅ | ✅ | ✅ |
| Customer | ✅ | ✅ (scope) | ✅ | ✅ | — | — | ✅ | — | ✅ (merge, TASK-018) |
| Demand | ✅ | ✅ (scope) | ✅ | ✅ | — | — | ✅ | — | ✅ |
| FollowUp | ✅ | ✅ (scope) | ✅ | ✅ | — | — | — | — | — |
| Tag | ✅ | ✅ (existing) | ✅ (existing) | ✅ (existing) | ✅ | ✅ | — | — | — |
| Amenity | ✅ | ✅ (existing) | ✅ (existing) | ✅ (existing) | ✅ | ✅ | — | — | — |
| User | ✅ | ✅ (existing) | ✅ (existing) | — | ✅ | — | — | — | — |
| PropertyImage | ✅ | — | — | — | — | — | — | ✅ | — |
| DemandPropertyMatch | — | ✅ | — | ✅ | — | — | — | — | ✅ |

> «—» یعنی آن مدل برای آن عملیات مسیر عمومی ندارد یا عملیاتش در ستون دیگری پوشش داده شده است: `PropertyImage` فقط از مسیر تصویر ملک (show/thumb/pending) خوانده یا حذف می‌شود؛ `DemandPropertyMatch` مسیر خواندن مستقل ندارد و فقط connect/disconnect دارد؛ `Tag`/`Amenity`/`User` ستون Archive/Restore و Image ندارند؛ Toggle/Reorder برای مدل‌های بدون تنظیمات معنا ندارد.

### Cross-cutting checks
- **Pending image session isolation**: token scoped to user session ✅ (upload واقعی، سپس flushSession؛ کاربر دیگر همان آژانس show و destroy را ۴۰۴ می‌گیرد)
- **Dashboard count leak**: only own agency counts ✅
- **Matching overview leak**: only own agency demands ✅
- **Calendar leak**: only own agency follow-ups ✅
- **Non-disclosure**: all cross-agency attempts return 404, never 403 with data ✅
- **Archive/restore (TASK-017)**: `archived=1` only widens the soft-delete scope, never the agency scope — cross-agency restore returns 404 (`CustomerRestoreTest::test_customer_of_another_agency_returns_404_and_stays_archived`, `DemandRestoreTest` equivalent); same-agency non-owner gets 403; restore is idempotent; the hard phone-unique index still covers trashed rows, so a restore can never collide ✅
- **Full customer merge (TASK-018)**: side record resolved with `visibleTo()->findOrFail()` so another agency's customer is 404 with no data change; `update` is authorized on **both** records (same-agency non-owner → 403); self-merge and merging into an archived customer are rejected; the transfer of properties/demands/follow-ups runs in one `DB::transaction` with `lockForUpdate()` and `withTrashed()` so archived children move too and `demand_property_match` rows stay intact; the loser is soft-deleted with `merged_into_id` set, its restore is rejected (no zombie customer), and its phone stays locked by the `(agency_id, phone)` unique index — `CustomerMergeTest` (24 tests) plus `CustomerRestoreTest::test_restore_route_rejects_a_merged_customer`; `agency_id` is never read from the request ✅
- **Reverse matching and scoring (TASK-019)**: both directions call the same `DemandMatching::evaluate()`, so a pair's status/score cannot diverge (`test_same_pair_yields_same_status_and_score_in_both_directions`); candidate demands come from `Demand::visibleTo()->active()` with the property's `listing_section` and `deal_type`, so another agency's demand is neither listed nor counted (404 for another agency's property) and an `ACCESS_OWN` agent sees only their own demands; connect from the reverse card reuses `demands.matching.connect` (agency + `connected_by_user_id` recorded) and duplicate/closed/archived/mismatch are rejected; the score is computed, never stored (Decision 40/56), and its status bands keep score and status consistent (mismatch ≤ 24, no-range 25, unknown 25–69, match 70–100); freshness requires all three conditions and drops the moment the pair is connected — `PropertyMatchingTest` (14) plus `DemandMatchingScoreTest` (11) and the freshness assertion in `DemandMatchingTest` ✅
