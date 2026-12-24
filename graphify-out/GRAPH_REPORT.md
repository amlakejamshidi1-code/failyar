# Graph Report - CRM Harness  (2026-12-25)

## Corpus Check
- 309 files · ~309,687 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 27 file(s) not represented in the graph (top: (none) 18, .ttf 3, .example 2)

## Summary
- 2445 nodes · 5626 edges · 213 communities (50 shown, 163 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 149 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `9c8cfb54`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- OtpLoginTest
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
- CustomerMergeTest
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
- PropertyController.php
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
- DemandFilters
- FakeSender
- CustomerAmenitiesTagsTest
- DemandAmenitiesTagsTest
- .isManager
- AmenitySettingsTest
- Illuminate\Database\Schema\Blueprint
- PropertyFilters
- PropertyImagePersistTest
- LoginPageTest
- Tag
- PropertyMatching
- ForceHttpsTest
- FollowUpController
- UpdateUserRequest
- DemandRestoreTest
- FollowUpOptions
- TagSettingsTest
- OtpException
- 2026_12_24_000011_add_close_reason_to_demands_table.php
- CustomerMergeController.php
- 2026_12_16_000009_create_otp_codes_table.php
- UserController
- TagController.php
- app-shell.js
- DemandFilters.php
- LoginRequest
- CustomerPolicy
- .index
- LogoutOtherDevicesTest
- PropertyPolicy
- PropertyFilterTest
- Illuminate\Database\Migrations\Migration
- Illuminate\Support\Facades\Schema
- User.php
- AssetVersioningTest
- Illuminate\Database\Eloquent\Relations\BelongsToMany
- LandingPageTest
- MobileSidebarCssTest
- PasswordResetController
- UpdateAgencyRequest
- StoreCustomerRequest
- UpdateCustomerRequest
- laravel-boost
- DemandFactory
- MergeCustomerRequest
- FollowUpOptions
- DatabaseSeeder.php
- StoreFollowUpRequest
- CalendarTest
- 0001_01_01_000001_create_cache_table.php
- 2026_12_10_000001_add_access_scope_to_users_table.php
- 2026_12_10_000002_add_property_code_seq_to_agencies_table.php
- 2026_12_20_000010_add_merged_into_id_to_customers_table.php
- customers.js
- amenities/index.blade.php
- tags/index.blade.php
- deploy-https.sh
- first-install.sh
- AmenityGroups
- 2026_12_11_000005_create_customers_table.php
- 2026_12_11_061319_create_amenities_table.php
- 2026_12_11_061350_create_tags_table.php
- 2026_12_11_061351_create_property_amenity_table.php
- 2026_12_11_061352_create_property_tag_table.php
- 2026_12_12_000006_create_demands_table.php
- PropertyMatchingController.php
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
- CompleteFollowUpRequest
- OtpVerifyRequest
- CloseDemandRequest
- graphify-hook-guard.sh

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
- `{closure#2}()` --references--> `Customer`  [EXTRACTED]
  laravel/app/Http/Controllers/CustomerMergeController.php → laravel/app/Models/Customer.php
- `{closure#2}()` --references_constant--> `Demand`  [EXTRACTED]
  laravel/database/factories/DemandFactory.php → laravel/app/Models/Demand.php
- `{closure#1}()` --calls--> `SmsManager`  [EXTRACTED]
  laravel/app/Providers/AppServiceProvider.php → laravel/app/Sms/SmsManager.php
- `PropertyImageUploadTest` --mixes_in--> `BuildsPropertyData`  [EXTRACTED]
  laravel/tests/Feature/Properties/PropertyImageUploadTest.php → laravel/tests/Concerns/BuildsPropertyData.php
- `PropertyImageUploadTest` --mixes_in--> `CreatesAccounts`  [EXTRACTED]
  laravel/tests/Feature/Properties/PropertyImageUploadTest.php → laravel/tests/Concerns/CreatesAccounts.php

## Import Cycles
- None detected.

## Communities (213 total, 163 thin omitted)

### Community 1 - "UserSettingsTest"
Cohesion: 0.11
Nodes (5): {closure#1}(), User, {closure#1}(), {closure#2}(), UserSettingsTest

### Community 2 - "TestCase"
Cohesion: 0.07
Nodes (10): BuildsPropertyData, CreatesAccounts, SessionLifetimeTest, ExampleTest, PropertyArchiveTest, PropertyDashboardTest, AgencySettingsTest, BelongsToAgencyTest (+2 more)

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
Cohesion: 0.11
Nodes (3): AmenityController, {closure#5}(), AmenityRequest

### Community 10 - "PropertyImageProcessor"
Cohesion: 0.12
Nodes (5): InvalidPropertyImageException, PropertyImagePendingController, UploadPropertyImageRequest, PropertyImageProcessor, PropertyImageProcessorTest

### Community 11 - "Property"
Cohesion: 0.09
Nodes (11): {closure#1}(), {closure#2}(), {closure#3}(), PropertyImageController, Property, PropertyImage, PropertyImagePaths, {closure#1}() (+3 more)

### Community 12 - "Customer"
Cohesion: 0.10
Nodes (4): Agency, Customer, DemandPropertyMatch, PropertyCode

### Community 13 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.08
Nodes (9): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+1 more)

### Community 17 - "BackupRetentionTest"
Cohesion: 0.11
Nodes (5): BackupRun, CreateAgency, PrunePendingPropertyImages, BackupRetention, BackupRetentionTest

### Community 18 - "Demand"
Cohesion: 0.15
Nodes (5): {closure#1}(), Demand, {closure#1}(), {closure#2}(), DemandCloseReasonTest

### Community 19 - ".createAgency"
Cohesion: 0.05
Nodes (6): PasswordChangeTest, AccessControlTest, LoginTest, CustomerRestoreTest, DashboardTest, PropertyImageUploadTest

### Community 21 - "Controller"
Cohesion: 0.09
Nodes (7): PasswordController, LoginController, Controller, DashboardController, LandingController, MatchingOverviewController, AgencyController

### Community 22 - "bootstrap/app.php"
Cohesion: 0.16
Nodes (5): EnsureAccountIsActive, ForceHttps, {closure#1}(), {closure#4}(), {closure#5}()

### Community 24 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.06
Nodes (5): BelongsToAgency, {closure#1}(), OtpCode, AgencyFactory, ScopedRecord

### Community 25 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.13
Nodes (4): {closure#2}(), CustomerController, DemandController, PropertyArchiveController

### Community 28 - "Digits"
Cohesion: 0.10
Nodes (5): {closure#1}(), {closure#2}(), StorePropertyRequest, Digits, DigitsTest

### Community 30 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.10
Nodes (4): LogoutOtherDevicesRequest, UpdatePasswordRequest, PasswordResetRequest, {closure#1}()

### Community 31 - "STATE.yaml"
Cohesion: 0.10
Nodes (20): acceptance_criteria, awaiting_human, current_stage, current_task, human_question, iteration, last_review_result, last_ui_review_result (+12 more)

### Community 32 - "SmsDriverTest.php"
Cohesion: 0.15
Nodes (3): SmsException, SmsIrSender, {closure#3}()

### Community 36 - ".propertyPayload"
Cohesion: 0.09
Nodes (3): PropertyAmenitiesTagsTest, PropertyCrudTest, PropertyValidationTest

### Community 37 - "Illuminate\Validation\Validator"
Cohesion: 0.12
Nodes (9): {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#2}(), {closure#1}(), StoreDemandRequest, {closure#1}() (+1 more)

### Community 39 - ".normalize"
Cohesion: 0.10
Nodes (6): OtpSendRequest, {closure#1}(), StoreUserRequest, {closure#1}(), {closure#1}(), PhoneNumber

### Community 41 - "PropertyMatchingTest"
Cohesion: 0.07
Nodes (6): {closure#3}(), DemandMatching, PropertyMatchingTest, DemandMatchingScoreTest, DemandMatchingTest, ExampleTest

### Community 42 - "laravel/package.json"
Cohesion: 0.11
Nodes (20): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, laravel-vite-plugin, vite (+12 more)

### Community 44 - "PropertyController.php"
Cohesion: 0.11
Nodes (3): LogoutOtherDevicesController, UpdatePropertyRequest, UserSessions

### Community 48 - "FakeSender"
Cohesion: 0.20
Nodes (3): SmsTest, SmsManager, SmsSender

### Community 51 - "Amenity"
Cohesion: 0.36
Nodes (3): {closure#1}(), Amenity, AmenityPolicy

### Community 53 - "rules"
Cohesion: 0.13
Nodes (14): env, browser, es2021, extends, parserOptions, ecmaVersion, sourceType, rules (+6 more)

### Community 56 - "FakeSender"
Cohesion: 0.15
Nodes (3): AppServiceProvider, {closure#1}(), FakeSender

### Community 61 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.21
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}()

### Community 65 - "Tag"
Cohesion: 0.36
Nodes (3): {closure#1}(), Tag, TagPolicy

### Community 69 - "UpdateUserRequest"
Cohesion: 0.18
Nodes (3): {closure#1}(), {closure#2}(), UpdateUserRequest

### Community 75 - "CustomerMergeController.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), {closure#2}(), CustomerMergeController

### Community 79 - "TagController.php"
Cohesion: 0.09
Nodes (4): {closure#5}(), TagController, TagRequest, SortOrder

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
- **77 isolated node(s):** `layouts.app`, `partials.confirm-dialog`, `settings._list-tabs`, `settings._tabs`, `layouts.app` (+72 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 728 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **163 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `UserSettingsTest` to `TestCase`, `CustomerFactory`, `Property`, `Customer`, `Illuminate\Support\Collection`, `PasswordResetTest`, `Illuminate\Http\RedirectResponse`, `BackupRetentionTest`, `Demand`, `.createAgency`, `AgencyIsolationTest`, `Controller`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Illuminate\Http\RedirectResponse`, `DemandTest`, `Demand`, `CustomerMergeTest`, `NavigationTest`, `.propertyPayload`, `Illuminate\Validation\Validator`, `.normalize`, `PropertyMatchingTest`, `FollowUp`, `PropertyController.php`, `DemandMatchingTest`, `DemandMatchingController.php`, `OtpService`, `Amenity`, `FollowUpTest`, `CustomerAmenitiesTagsTest`, `DemandAmenitiesTagsTest`, `.isManager`, `AmenitySettingsTest`, `PropertyImagePersistTest`, `Tag`, `PropertyMatching`, `FollowUpController`, `UpdateUserRequest`, `TagSettingsTest`, `CustomerMergeController.php`, `UserController`, `LoginRequest`, `CustomerPolicy`, `PropertyPolicy`, `PropertyFilterTest`, `User.php`, `LandingPageTest`, `PasswordResetController`, `DatabaseSeeder.php`, `CalendarTest`?**
  _High betweenness centrality (0.215) - this node is a cross-community bridge._
- **What connects `layouts.app`, `partials.confirm-dialog`, `settings._list-tabs` to the rest of the system?**
  _77 weakly-connected nodes found - possible missing edges._
- **Should `UserSettingsTest` be split into smaller, more focused modules?**
  _Cohesion score 0.10984848484848485 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `TestCase` to `OtpLoginTest`, `UserSettingsTest`, `CustomerTest`, `PropertyImageProcessor`, `Property`, `Customer`, `PasswordResetTest`, `BackupRetentionTest`, `Demand`, `.createAgency`, `AgencyIsolationTest`, `CustomerFilters`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `DemandTest`, `Digits`, `SmsDriverTest`, `SmsDriverTest.php`, `CustomerMergeTest`, `Jalali`, `NavigationTest`, `.propertyPayload`, `PropertyOptions`, `PropertyMatchingTest`, `DemandMatchingTest`, `.toPersian`, `FollowUpTest`, `CustomerAmenitiesTagsTest`, `DemandAmenitiesTagsTest`, `AmenitySettingsTest`, `PropertyImagePersistTest`, `LoginPageTest`, `ForceHttpsTest`, `DemandRestoreTest`, `TagSettingsTest`, `LogoutOtherDevicesTest`, `PropertyFilterTest`, `AssetVersioningTest`, `LandingPageTest`, `MobileSidebarCssTest`, `CalendarTest`?**
  _High betweenness centrality (0.140) - this node is a cross-community bridge._
- **Should `TestCase` be split into smaller, more focused modules?**
  _Cohesion score 0.06861239119303636 - nodes in this community are weakly interconnected._
- **Why does `Demand` connect `Demand` to `UserSettingsTest`, `TestCase`, `Customer`, `Illuminate\Database\Eloquent\Builder`, `Illuminate\Support\Collection`, `Illuminate\Http\RedirectResponse`, `AgencyIsolationTest`, `Controller`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Illuminate\Http\RedirectResponse`, `DemandTest`, `Demand`, `Illuminate\Validation\Validator`, `DemandOptions`, `PropertyMatchingTest`, `DemandMatchingTest`, `DemandMatchingController.php`, `DemandFilters`, `DemandAmenitiesTagsTest`, `.isManager`, `PropertyMatching`, `DemandRestoreTest`, `CustomerMergeController.php`, `DemandFilters.php`, `Illuminate\Database\Eloquent\Relations\BelongsToMany`, `DemandFactory`, `PropertyMatchingController.php`?**
  _High betweenness centrality (0.051) - this node is a cross-community bridge._
- **Should `deploy-https-via-cpanel.ts` be split into smaller, more focused modules?**
  _Cohesion score 0.06558441558441558 - nodes in this community are weakly interconnected._