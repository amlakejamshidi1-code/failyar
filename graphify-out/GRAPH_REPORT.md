# Graph Report - CRM Harness  (2026-12-25)

## Corpus Check
- 309 files · ~313,087 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 27 file(s) not represented in the graph (top: (none) 18, .ttf 3, .example 2)

## Summary
- 2446 nodes · 5627 edges · 210 communities (56 shown, 154 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 149 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `de92bcc1`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- OtpLoginTest
- User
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
- Illuminate\Database\Eloquent\Builder
- Illuminate\Support\Collection
- PasswordResetTest
- AmenityController.php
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
- DemandMatchingController
- .toPersian
- SmsSender
- DemandMatchingScoreTest
- OtpService
- Amenity
- FollowUpTest
- rules
- Illuminate\Database\Eloquent\Factories\Factory
- DemandFilters
- FakeSender
- CustomerAmenitiesTagsTest
- DemandAmenitiesTagsTest
- DemandMatching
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
- .classify
- TagSettingsTest
- OtpException
- 2026_12_24_000011_add_close_reason_to_demands_table.php
- CustomerMergeController.php
- 2026_12_16_000009_create_otp_codes_table.php
- UserController
- TagController
- app-shell.js
- DemandFilters.php
- LoginRequest
- PropertyImage
- .index
- LogoutOtherDevicesTest
- Illuminate\Console\Command
- PropertyFilterTest
- Illuminate\Database\Migrations\Migration
- Illuminate\Support\Facades\Schema
- CustomerFilters.php
- AssetVersioningTest
- Illuminate\Database\Eloquent\Relations\BelongsToMany
- LandingPageTest
- MobileSidebarCssTest
- PasswordResetController
- TagFactory.php
- StoreCustomerRequest
- UpdateCustomerRequest
- laravel-boost
- DemandFactory
- MergeCustomerRequest
- StorePropertyRequest
- DatabaseSeeder.php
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
- `{closure#1}()` --references--> `Amenity`  [EXTRACTED]
  laravel/app/Http/Controllers/Settings/AmenityController.php → laravel/app/Models/Amenity.php
- `{closure#1}()` --references--> `Tag`  [EXTRACTED]
  laravel/app/Http/Controllers/Settings/TagController.php → laravel/app/Models/Tag.php
- `{closure#2}()` --references_constant--> `Demand`  [EXTRACTED]
  laravel/database/factories/DemandFactory.php → laravel/app/Models/Demand.php
- `{closure#1}()` --references_constant--> `User`  [EXTRACTED]
  laravel/database/factories/UserFactory.php → laravel/app/Models/User.php

## Import Cycles
- None detected.

## Communities (210 total, 154 thin omitted)

### Community 1 - "User"
Cohesion: 0.06
Nodes (7): {closure#1}(), User, AgencyPolicy, CustomerPolicy, UserPolicy, UserSessions, UserSettingsTest

### Community 2 - "TestCase"
Cohesion: 0.07
Nodes (10): Agency, CreatesAccounts, SessionLifetimeTest, ExampleTest, PropertyArchiveTest, PropertyDashboardTest, AgencySettingsTest, BelongsToAgencyTest (+2 more)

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
Cohesion: 0.12
Nodes (4): AmenityController, AmenityRequest, {closure#1}(), AmenityGroups

### Community 10 - "PropertyImageProcessor"
Cohesion: 0.07
Nodes (10): InvalidPropertyImageException, {closure#1}(), {closure#2}(), PropertyImageController, PropertyImagePendingController, UploadPropertyImageRequest, PropertyImageProcessor, PropertyCode (+2 more)

### Community 11 - "Property"
Cohesion: 0.10
Nodes (5): Property, PropertyPolicy, {closure#1}(), {closure#2}(), PropertyFactory

### Community 13 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.10
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 14 - "Illuminate\Support\Collection"
Cohesion: 0.14
Nodes (3): {closure#2}(), CustomerController, AmenityTagOptions

### Community 16 - "AmenityController.php"
Cohesion: 0.11
Nodes (3): {closure#1}(), {closure#1}(), SortOrder

### Community 17 - "BackupRetentionTest"
Cohesion: 0.16
Nodes (3): BackupRun, BackupRetention, BackupRetentionTest

### Community 18 - "Demand"
Cohesion: 0.15
Nodes (5): {closure#1}(), Demand, {closure#1}(), {closure#2}(), DemandCloseReasonTest

### Community 19 - ".createAgency"
Cohesion: 0.05
Nodes (6): PasswordChangeTest, AccessControlTest, LoginTest, CustomerRestoreTest, DashboardTest, PropertyImageUploadTest

### Community 21 - "Controller"
Cohesion: 0.08
Nodes (6): LogoutOtherDevicesController, PasswordController, LoginController, Controller, DashboardController, LandingController

### Community 22 - "bootstrap/app.php"
Cohesion: 0.11
Nodes (7): MatchingOverviewController, AgencyController, EnsureAccountIsActive, ForceHttps, {closure#1}(), {closure#4}(), {closure#5}()

### Community 24 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.06
Nodes (5): BelongsToAgency, {closure#1}(), Customer, DemandPropertyMatch, ScopedRecord

### Community 25 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.09
Nodes (4): DemandController, PropertyArchiveController, CloseDemandRequest, UpdateDemandRequest

### Community 28 - "Digits"
Cohesion: 0.09
Nodes (4): OtpVerifyRequest, UpdateAgencyRequest, Digits, DigitsTest

### Community 30 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.09
Nodes (4): LogoutOtherDevicesRequest, UpdatePasswordRequest, PasswordResetRequest, CompleteFollowUpRequest

### Community 31 - "STATE.yaml"
Cohesion: 0.09
Nodes (21): acceptance_criteria, awaiting_human, current_stage, current_task, deployed, human_question, iteration, last_review_result (+13 more)

### Community 32 - "SmsDriverTest.php"
Cohesion: 0.14
Nodes (3): SmsException, SmsIrSender, {closure#3}()

### Community 36 - ".propertyPayload"
Cohesion: 0.09
Nodes (3): PropertyAmenitiesTagsTest, PropertyCrudTest, PropertyValidationTest

### Community 37 - "Illuminate\Validation\Validator"
Cohesion: 0.14
Nodes (9): {closure#1}(), {closure#1}(), {closure#2}(), {closure#2}(), {closure#1}(), StoreDemandRequest, {closure#1}(), {closure#2}() (+1 more)

### Community 39 - ".normalize"
Cohesion: 0.09
Nodes (7): OtpSendRequest, {closure#1}(), StoreUserRequest, {closure#1}(), {closure#1}(), {closure#1}(), PhoneNumber

### Community 42 - "laravel/package.json"
Cohesion: 0.11
Nodes (20): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, laravel-vite-plugin, vite (+12 more)

### Community 50 - "OtpService"
Cohesion: 0.18
Nodes (3): OtpLoginController, OtpCode, OtpService

### Community 51 - "Amenity"
Cohesion: 0.30
Nodes (3): {closure#5}(), Amenity, AmenityPolicy

### Community 52 - "FollowUpTest"
Cohesion: 0.07
Nodes (3): FollowUpOptions, FollowUpFactory, FollowUpTest

### Community 53 - "rules"
Cohesion: 0.13
Nodes (14): env, browser, es2021, extends, parserOptions, ecmaVersion, sourceType, rules (+6 more)

### Community 54 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.13
Nodes (5): AgencyFactory, PropertyImageFactory, {closure#1}(), {closure#2}(), UserFactory

### Community 56 - "FakeSender"
Cohesion: 0.13
Nodes (4): AppServiceProvider, {closure#1}(), FakeSender, SmsManager

### Community 61 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.21
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}()

### Community 65 - "Tag"
Cohesion: 0.30
Nodes (3): {closure#5}(), Tag, TagPolicy

### Community 66 - "PropertyMatching"
Cohesion: 0.18
Nodes (4): {closure#3}(), {closure#4}(), {closure#2}(), PropertyMatching

### Community 68 - "FollowUpController"
Cohesion: 0.14
Nodes (3): FollowUpController, StoreFollowUpRequest, UpdateFollowUpRequest

### Community 69 - "UpdateUserRequest"
Cohesion: 0.18
Nodes (3): {closure#1}(), {closure#2}(), UpdateUserRequest

### Community 75 - "CustomerMergeController.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), {closure#2}(), CustomerMergeController

### Community 79 - "TagController"
Cohesion: 0.13
Nodes (3): TagController, {closure#1}(), TagRequest

### Community 80 - "app-shell.js"
Cohesion: 0.44
Nodes (10): closeDrawer(), focusableInSidebar(), handleBreakpointChange(), isCollapsed(), isMobile(), openDrawer(), refreshToggleState(), setCollapsed() (+2 more)

### Community 81 - "DemandFilters.php"
Cohesion: 0.25
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 83 - "PropertyImage"
Cohesion: 0.24
Nodes (4): {closure#3}(), PropertyImage, BuildsPropertyData, {closure#1}()

### Community 86 - "Illuminate\Console\Command"
Cohesion: 0.24
Nodes (3): CreateAgency, PrunePendingPropertyImages, SmsTest

### Community 90 - "CustomerFilters.php"
Cohesion: 0.29
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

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
  These have ≤1 connection - possible missing edges. (Counts symbols only; 729 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **154 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `TestCase`, `CustomerFactory`, `Property`, `Illuminate\Support\Facades\DB`, `Illuminate\Support\Collection`, `PasswordResetTest`, `Demand`, `.createAgency`, `AgencyIsolationTest`, `Controller`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Illuminate\Http\RedirectResponse`, `DemandTest`, `Demand`, `CustomerMergeTest`, `NavigationTest`, `.propertyPayload`, `Illuminate\Validation\Validator`, `.normalize`, `PropertyMatchingTest`, `FollowUp`, `PropertyController.php`, `DemandMatchingTest`, `DemandMatchingController`, `OtpService`, `Amenity`, `FollowUpTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `CustomerAmenitiesTagsTest`, `DemandAmenitiesTagsTest`, `AmenitySettingsTest`, `PropertyImagePersistTest`, `Tag`, `FollowUpController`, `UpdateUserRequest`, `TagSettingsTest`, `CustomerMergeController.php`, `UserController`, `LoginRequest`, `PropertyImage`, `PropertyFilterTest`, `PasswordResetController`, `DatabaseSeeder.php`, `CalendarTest`?**
  _High betweenness centrality (0.172) - this node is a cross-community bridge._
- **What connects `eslint:recommended`, `plugin:vue/vue3-recommended`, `php` to the rest of the system?**
  _77 weakly-connected nodes found - possible missing edges._
- **Should `User` be split into smaller, more focused modules?**
  _Cohesion score 0.06292966684294024 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `TestCase` to `OtpLoginTest`, `User`, `CustomerTest`, `PropertyImageProcessor`, `PasswordResetTest`, `BackupRetentionTest`, `Demand`, `.createAgency`, `AgencyIsolationTest`, `CustomerFilters`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `DemandTest`, `Digits`, `SmsDriverTest`, `SmsDriverTest.php`, `CustomerMergeTest`, `Jalali`, `NavigationTest`, `.propertyPayload`, `PropertyOptions`, `PropertyMatchingTest`, `DemandMatchingTest`, `.toPersian`, `FollowUpTest`, `CustomerAmenitiesTagsTest`, `DemandAmenitiesTagsTest`, `AmenitySettingsTest`, `PropertyImagePersistTest`, `LoginPageTest`, `ForceHttpsTest`, `DemandRestoreTest`, `TagSettingsTest`, `PropertyImage`, `LogoutOtherDevicesTest`, `PropertyFilterTest`, `AssetVersioningTest`, `LandingPageTest`, `MobileSidebarCssTest`, `CalendarTest`?**
  _High betweenness centrality (0.108) - this node is a cross-community bridge._
- **Should `TestCase` be split into smaller, more focused modules?**
  _Cohesion score 0.06841046277665996 - nodes in this community are weakly interconnected._
- **Why does `Demand` connect `Demand` to `User`, `TestCase`, `Property`, `Illuminate\Database\Eloquent\Builder`, `Illuminate\Support\Collection`, `AgencyIsolationTest`, `Controller`, `bootstrap/app.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Illuminate\Http\RedirectResponse`, `DemandTest`, `Demand`, `Illuminate\Validation\Validator`, `DemandOptions`, `PropertyMatchingTest`, `DemandMatchingTest`, `DemandMatchingController`, `DemandMatchingScoreTest`, `DemandAmenitiesTagsTest`, `DemandMatching`, `PropertyMatching`, `FollowUpController`, `DemandRestoreTest`, `.classify`, `CustomerMergeController.php`, `DemandFilters.php`, `PropertyImage`, `Illuminate\Database\Eloquent\Relations\BelongsToMany`, `DemandFactory`, `.apply`, `PropertyMatchingController.php`?**
  _High betweenness centrality (0.060) - this node is a cross-community bridge._
- **Should `deploy-https-via-cpanel.ts` be split into smaller, more focused modules?**
  _Cohesion score 0.06558441558441558 - nodes in this community are weakly interconnected._