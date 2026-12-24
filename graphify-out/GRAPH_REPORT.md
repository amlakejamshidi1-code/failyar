# Graph Report - CRM Harness  (2026-12-25)

## Corpus Check
- 308 files · ~309,463 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 27 file(s) not represented in the graph (top: (none) 18, .ttf 3, .example 2)

## Summary
- 2443 nodes · 5625 edges · 202 communities (55 shown, 147 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 149 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `2acfde8b`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PropertyImageUploadTest
- UserSettingsTest
- TestCase
- deploy-https-via-cpanel.ts
- package.json
- laravel/composer.json
- CustomerFactory
- CustomerTest
- composer.json
- AmenityController.php
- PropertyImageProcessor
- Property
- Customer
- Illuminate\Database\Eloquent\Builder
- Illuminate\Support\Collection
- PasswordResetTest
- Illuminate\Http\RedirectResponse
- BackupRetentionTest
- Demand
- .createAgency
- AgencyIsolationTest
- Controller
- bootstrap/app.php
- CustomerFilters
- Illuminate\Database\Eloquent\Relations\BelongsTo
- Illuminate\Http\RedirectResponse
- DemandTest
- Demand
- Digits
- SmsDriverTest
- Illuminate\Foundation\Http\FormRequest
- STATE.yaml
- SmsDriverTest.php
- Illuminate\Database\Eloquent\Relations\BelongsTo
- Jalali
- NavigationTest
- .propertyPayload
- Illuminate\Validation\Validator
- PropertyOptions
- .normalize
- DemandOptions
- PropertyMatchingTest
- laravel/package.json
- FollowUp
- DemandMatchingScoreTest
- DemandMatchingTest
- DemandMatchingController.php
- .toPersian
- FakeSender
- LogSender
- OtpService
- Amenity
- FollowUpTest
- rules
- Illuminate\Database\Eloquent\Factories\Factory
- DemandMatching
- .classify
- CustomerAmenitiesTagsTest
- DemandAmenitiesTagsTest
- .isManager
- AmenitySettingsTest
- Illuminate\Database\Schema\Blueprint
- PropertyImage
- TagRequest
- LoginPageTest
- Tag
- PropertyMatchingController.php
- ForceHttpsTest
- SessionLifetimeTest
- UpdateUserRequest
- Illuminate\Console\Command
- FollowUpOptions
- TagSettingsTest
- CustomerFilters.php
- 2026_12_24_000011_add_close_reason_to_demands_table.php
- Illuminate\Support\Collection
- 2026_12_16_000009_create_otp_codes_table.php
- UserController
- PropertyController.php
- app-shell.js
- DemandFilters.php
- LoginRequest
- BelongsToAgencyTest
- .index
- LogoutOtherDevicesTest
- PropertyAmenitiesTagsTest
- PropertyFilterTest
- Illuminate\Database\Migrations\Migration
- Illuminate\Support\Facades\Schema
- AssetVersioningTest
- LandingPageTest
- MobileSidebarCssTest
- UpdateAgencyRequest
- StoreCustomerRequest
- UpdateCustomerRequest
- laravel-boost
- DemandFactory
- MergeCustomerRequest
- DatabaseSeeder.php
- 0001_01_01_000001_create_cache_table.php
- 2026_12_10_000001_add_access_scope_to_users_table.php
- 2026_12_10_000002_add_property_code_seq_to_agencies_table.php
- 2026_12_20_000010_add_merged_into_id_to_customers_table.php
- customers.js
- amenities/index.blade.php
- tags/index.blade.php
- deploy-https.sh
- first-install.sh
- AmenityFactory.php
- 2026_12_11_000005_create_customers_table.php
- 2026_12_11_061319_create_amenities_table.php
- 2026_12_11_061350_create_tags_table.php
- 2026_12_11_061351_create_property_amenity_table.php
- 2026_12_11_061352_create_property_tag_table.php
- 2026_12_12_000006_create_demands_table.php
- 2026_12_12_000008_create_follow_ups_table.php
- 2026_12_21_035951_create_customer_amenity_table.php
- 2026_12_21_035952_create_customer_tag_table.php
- 2026_12_21_035953_create_demand_amenity_table.php
- 2026_12_21_035954_create_demand_tag_table.php
- amenities/create.blade.php
- amenities/edit.blade.php
- tags/create.blade.php
- tags/edit.blade.php
- users/create.blade.php
- users/edit.blade.php
- laravel-boost
- laravel-boost
- password/edit.blade.php
- calendar/index.blade.php
- customers/create.blade.php
- customers/edit.blade.php
- merge.blade.php
- customers/show.blade.php
- dashboard.blade.php
- demands/create.blade.php
- demands/edit.blade.php
- demands/index.blade.php
- follow-ups/create.blade.php
- follow-ups/edit.blade.php
- app.blade.php
- properties/create.blade.php
- properties/edit.blade.php
- properties/index.blade.php
- properties/matching.blade.php
- agency/edit.blade.php
- users/index.blade.php
- build-package.sh
- forgot-password.blade.php
- reset-password.blade.php
- customers/index.blade.php
- demands/matching.blade.php
- matching/index.blade.php
- properties/_form.blade.php
- properties/show.blade.php
- partials/_card.blade.php

## God Nodes (most connected - your core abstractions)
1. `User` - 277 edges
2. `Demand` - 135 edges
3. `Property` - 110 edges
4. `TestCase` - 102 edges
5. `Customer` - 84 edges
6. `CreatesAccounts` - 64 edges
7. `Agency` - 54 edges
8. `FollowUp` - 53 edges
9. `CustomerTest` - 48 edges
10. `Amenity` - 46 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --references--> `Tag`  [EXTRACTED]
  laravel/app/Http/Controllers/Settings/TagController.php → laravel/app/Models/Tag.php
- `{closure#2}()` --references_constant--> `Demand`  [EXTRACTED]
  laravel/database/factories/DemandFactory.php → laravel/app/Models/Demand.php
- `Amenity` --mixes_in--> `BelongsToAgency`  [EXTRACTED]
  laravel/app/Models/Amenity.php → laravel/app/Concerns/BelongsToAgency.php
- `Customer` --mixes_in--> `BelongsToAgency`  [EXTRACTED]
  laravel/app/Models/Customer.php → laravel/app/Concerns/BelongsToAgency.php
- `Demand` --mixes_in--> `BelongsToAgency`  [EXTRACTED]
  laravel/app/Models/Demand.php → laravel/app/Concerns/BelongsToAgency.php

## Import Cycles
- None detected.

## Communities (202 total, 147 thin omitted)

### Community 2 - "TestCase"
Cohesion: 0.07
Nodes (14): {closure#1}(), Agency, User, AgencyPolicy, {closure#1}(), {closure#2}(), BuildsPropertyData, CreatesAccounts (+6 more)

### Community 3 - "deploy-https-via-cpanel.ts"
Cohesion: 0.07
Nodes (31): CACHES, cp, CP_PASS, CP_USER, Cpanel, LOCAL_ROOT, REPO, STAMP (+23 more)

### Community 4 - "package.json"
Cohesion: 0.10
Nodes (26): dependencies, laravel-echo@^1.16.0, pusher-js@^8.4.0, devDependencies, axios@^1.6.0, eslint@^8.56.0, eslint-plugin-vue@^9.20.0, laravel-vite-plugin@^1.0.0 (+18 more)

### Community 5 - "laravel/composer.json"
Cohesion: 0.04
Nodes (48): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, config, allow-plugins (+40 more)

### Community 8 - "composer.json"
Cohesion: 0.05
Nodes (40): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, config, allow-plugins (+32 more)

### Community 9 - "AmenityController.php"
Cohesion: 0.09
Nodes (4): AmenityController, AmenityRequest, {closure#1}(), AmenityGroups

### Community 10 - "PropertyImageProcessor"
Cohesion: 0.22
Nodes (3): InvalidPropertyImageException, PropertyImageProcessor, PropertyImageProcessorTest

### Community 11 - "Property"
Cohesion: 0.08
Nodes (9): PropertyArchiveController, {closure#1}(), {closure#2}(), UpdatePropertyRequest, Property, PropertyPolicy, {closure#1}(), {closure#2}() (+1 more)

### Community 12 - "Customer"
Cohesion: 0.07
Nodes (6): {closure#1}(), {closure#3}(), {closure#2}(), Customer, CustomerPolicy, CalendarTest

### Community 13 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.07
Nodes (7): {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 14 - "Illuminate\Support\Collection"
Cohesion: 0.19
Nodes (3): DemandController, PropertyController, AmenityTagOptions

### Community 15 - "PasswordResetTest"
Cohesion: 0.08
Nodes (3): FakeSender, OtpLoginTest, PasswordResetTest

### Community 17 - "BackupRetentionTest"
Cohesion: 0.16
Nodes (3): BackupRun, BackupRetention, BackupRetentionTest

### Community 18 - "Demand"
Cohesion: 0.15
Nodes (5): {closure#1}(), Demand, {closure#1}(), {closure#2}(), DemandCloseReasonTest

### Community 19 - ".createAgency"
Cohesion: 0.05
Nodes (7): PasswordChangeTest, AccessControlTest, LoginTest, CustomerMergeTest, CustomerRestoreTest, DashboardTest, DemandRestoreTest

### Community 21 - "Controller"
Cohesion: 0.08
Nodes (8): LogoutOtherDevicesController, PasswordController, LoginController, Controller, DashboardController, MatchingOverviewController, AgencyController, UserSessions

### Community 22 - "bootstrap/app.php"
Cohesion: 0.11
Nodes (7): PropertyImagePendingController, EnsureAccountIsActive, ForceHttps, PropertyImagePaths, {closure#1}(), {closure#4}(), {closure#5}()

### Community 23 - "CustomerFilters"
Cohesion: 0.06
Nodes (5): CustomerFilters, DemandFilters, PropertyFilters, CustomerFiltersTest, DemandFiltersTest

### Community 25 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.08
Nodes (5): {closure#2}(), CustomerController, LandingController, TagController, CloseDemandRequest

### Community 28 - "Digits"
Cohesion: 0.09
Nodes (4): StoreDemandRequest, StorePropertyRequest, Digits, DigitsTest

### Community 30 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.07
Nodes (5): LogoutOtherDevicesRequest, UpdatePasswordRequest, PasswordResetRequest, CompleteFollowUpRequest, UploadPropertyImageRequest

### Community 31 - "STATE.yaml"
Cohesion: 0.10
Nodes (20): acceptance_criteria, awaiting_human, current_stage, current_task, human_question, iteration, last_review_result, last_ui_review_result (+12 more)

### Community 32 - "SmsDriverTest.php"
Cohesion: 0.12
Nodes (3): SmsException, SmsIrSender, {closure#3}()

### Community 36 - ".propertyPayload"
Cohesion: 0.09
Nodes (3): PropertyCrudTest, PropertyImagePersistTest, PropertyValidationTest

### Community 37 - "Illuminate\Validation\Validator"
Cohesion: 0.19
Nodes (8): {closure#1}(), {closure#1}(), {closure#2}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#2}()

### Community 39 - ".normalize"
Cohesion: 0.12
Nodes (6): {closure#1}(), StoreUserRequest, {closure#1}(), {closure#1}(), {closure#1}(), PhoneNumber

### Community 42 - "laravel/package.json"
Cohesion: 0.11
Nodes (20): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, laravel-vite-plugin, vite (+12 more)

### Community 43 - "FollowUp"
Cohesion: 0.11
Nodes (4): StoreFollowUpRequest, UpdateFollowUpRequest, FollowUp, FollowUpPolicy

### Community 48 - "FakeSender"
Cohesion: 0.14
Nodes (4): AppServiceProvider, {closure#1}(), SmsManager, SmsSender

### Community 50 - "OtpService"
Cohesion: 0.07
Nodes (7): OtpLoginController, PasswordResetController, OtpSendRequest, OtpVerifyRequest, OtpCode, OtpException, OtpService

### Community 51 - "Amenity"
Cohesion: 0.24
Nodes (4): {closure#1}(), {closure#5}(), Amenity, AmenityPolicy

### Community 53 - "rules"
Cohesion: 0.13
Nodes (14): env, browser, es2021, extends, parserOptions, ecmaVersion, sourceType, rules (+6 more)

### Community 54 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.11
Nodes (4): AgencyFactory, PropertyImageFactory, TagFactory, UserFactory

### Community 61 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.21
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}()

### Community 62 - "PropertyImage"
Cohesion: 0.29
Nodes (4): {closure#3}(), PropertyImageController, PropertyImage, {closure#1}()

### Community 65 - "Tag"
Cohesion: 0.17
Nodes (3): {closure#5}(), Tag, TagPolicy

### Community 66 - "PropertyMatchingController.php"
Cohesion: 0.14
Nodes (4): {closure#3}(), {closure#2}(), PropertyMatchingController, PropertyMatching

### Community 69 - "UpdateUserRequest"
Cohesion: 0.18
Nodes (3): {closure#1}(), {closure#2}(), UpdateUserRequest

### Community 70 - "Illuminate\Console\Command"
Cohesion: 0.24
Nodes (3): CreateAgency, PrunePendingPropertyImages, SmsTest

### Community 73 - "CustomerFilters.php"
Cohesion: 0.29
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 75 - "Illuminate\Support\Collection"
Cohesion: 0.15
Nodes (3): {closure#1}(), CustomerMergeController, FollowUpController

### Community 79 - "PropertyController.php"
Cohesion: 0.08
Nodes (3): {closure#1}(), PropertyCode, SortOrder

### Community 80 - "app-shell.js"
Cohesion: 0.44
Nodes (10): closeDrawer(), focusableInSidebar(), handleBreakpointChange(), isCollapsed(), isMobile(), openDrawer(), refreshToggleState(), setCollapsed() (+2 more)

### Community 81 - "DemandFilters.php"
Cohesion: 0.25
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 99 - "laravel-boost"
Cohesion: 0.29
Nodes (6): command, enabled, type, mcp, laravel-boost, $schema

### Community 114 - "amenities/index.blade.php"
Cohesion: 0.40
Nodes (4): layouts.app, partials.confirm-dialog, settings._list-tabs, settings._tabs

### Community 115 - "tags/index.blade.php"
Cohesion: 0.40
Nodes (4): layouts.app, partials.confirm-dialog, settings._list-tabs, settings._tabs

### Community 116 - "deploy-https.sh"
Cohesion: 0.83
Nodes (3): die(), say(), deploy-https.sh script

### Community 117 - "first-install.sh"
Cohesion: 0.83
Nodes (3): die(), say(), first-install.sh script

### Community 131 - "amenities/create.blade.php"
Cohesion: 0.50
Nodes (3): layouts.app, settings._list-tabs, settings._tabs

### Community 132 - "amenities/edit.blade.php"
Cohesion: 0.50
Nodes (3): layouts.app, settings._list-tabs, settings._tabs

### Community 133 - "tags/create.blade.php"
Cohesion: 0.50
Nodes (3): layouts.app, settings._list-tabs, settings._tabs

### Community 134 - "tags/edit.blade.php"
Cohesion: 0.50
Nodes (3): layouts.app, settings._list-tabs, settings._tabs

### Community 135 - "users/create.blade.php"
Cohesion: 0.50
Nodes (3): layouts.app, settings._tabs, settings.users.partials._form

### Community 136 - "users/edit.blade.php"
Cohesion: 0.50
Nodes (3): layouts.app, settings._tabs, settings.users.partials._form

## Knowledge Gaps
- **77 isolated node(s):** `eslint:recommended`, `plugin:vue/vue3-recommended`, `php`, `php`, `layouts.app` (+72 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 726 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **147 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `TestCase` to `UserSettingsTest`, `CustomerFactory`, `Property`, `Customer`, `Illuminate\Database\Eloquent\Builder`, `Illuminate\Support\Collection`, `PasswordResetTest`, `Illuminate\Http\RedirectResponse`, `Demand`, `.createAgency`, `AgencyIsolationTest`, `Controller`, `bootstrap/app.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Illuminate\Http\RedirectResponse`, `DemandTest`, `Demand`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `NavigationTest`, `.propertyPayload`, `Illuminate\Validation\Validator`, `.normalize`, `PropertyMatchingTest`, `FollowUp`, `DemandMatchingTest`, `DemandMatchingController.php`, `OtpService`, `Amenity`, `FollowUpTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `CustomerAmenitiesTagsTest`, `DemandAmenitiesTagsTest`, `.isManager`, `AmenitySettingsTest`, `Tag`, `PropertyMatchingController.php`, `UpdateUserRequest`, `TagSettingsTest`, `Illuminate\Support\Collection`, `UserController`, `PropertyController.php`, `PropertyAmenitiesTagsTest`, `PropertyFilterTest`, `DatabaseSeeder.php`?**
  _High betweenness centrality (0.145) - this node is a cross-community bridge._
- **What connects `eslint:recommended`, `plugin:vue/vue3-recommended`, `php` to the rest of the system?**
  _77 weakly-connected nodes found - possible missing edges._
- **Should `UserSettingsTest` be split into smaller, more focused modules?**
  _Cohesion score 0.14035087719298245 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `TestCase` to `PropertyImageUploadTest`, `UserSettingsTest`, `CustomerTest`, `PropertyImageProcessor`, `Customer`, `PasswordResetTest`, `BackupRetentionTest`, `Demand`, `.createAgency`, `AgencyIsolationTest`, `CustomerFilters`, `DemandTest`, `Digits`, `SmsDriverTest`, `SmsDriverTest.php`, `Jalali`, `NavigationTest`, `.propertyPayload`, `PropertyOptions`, `PropertyMatchingTest`, `DemandMatchingTest`, `.toPersian`, `FollowUpTest`, `CustomerAmenitiesTagsTest`, `DemandAmenitiesTagsTest`, `AmenitySettingsTest`, `LoginPageTest`, `ForceHttpsTest`, `SessionLifetimeTest`, `TagSettingsTest`, `BelongsToAgencyTest`, `LogoutOtherDevicesTest`, `PropertyAmenitiesTagsTest`, `PropertyFilterTest`, `AssetVersioningTest`, `LandingPageTest`, `MobileSidebarCssTest`?**
  _High betweenness centrality (0.118) - this node is a cross-community bridge._
- **Should `TestCase` be split into smaller, more focused modules?**
  _Cohesion score 0.06566347469220246 - nodes in this community are weakly interconnected._
- **Why does `Demand` connect `Demand` to `TestCase`, `Customer`, `Illuminate\Database\Eloquent\Builder`, `Illuminate\Support\Collection`, `Illuminate\Http\RedirectResponse`, `.createAgency`, `AgencyIsolationTest`, `Controller`, `bootstrap/app.php`, `CustomerFilters`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Illuminate\Http\RedirectResponse`, `DemandTest`, `Demand`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Illuminate\Validation\Validator`, `DemandOptions`, `PropertyMatchingTest`, `DemandMatchingScoreTest`, `DemandMatchingTest`, `DemandMatchingController.php`, `DemandMatching`, `.classify`, `DemandAmenitiesTagsTest`, `.isManager`, `Tag`, `PropertyMatchingController.php`, `Illuminate\Support\Collection`, `DemandFilters.php`, `DemandFactory`?**
  _High betweenness centrality (0.053) - this node is a cross-community bridge._
- **Should `deploy-https-via-cpanel.ts` be split into smaller, more focused modules?**
  _Cohesion score 0.06558441558441558 - nodes in this community are weakly interconnected._