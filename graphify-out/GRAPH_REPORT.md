# Graph Report - CRM Harness  (2026-12-24)

## Corpus Check
- 304 files · ~303,478 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 27 file(s) not represented in the graph (top: (none) 18, .ttf 3, .example 2)

## Summary
- 2393 nodes · 5499 edges · 210 communities (52 shown, 158 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 148 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `610b7c8e`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- .createUser
- User
- TestCase
- deploy-https-via-cpanel.ts
- package.json
- laravel/composer.json
- CustomerFactory
- CustomerTest
- composer.json
- AmenityController.php
- PropertyImage
- Property
- Customer
- Illuminate\Database\Eloquent\Builder
- Illuminate\Support\Collection
- PasswordResetTest
- Illuminate\Http\RedirectResponse
- BackupRetentionTest
- OtpLoginTest
- .createAgency
- AgencyIsolationTest
- Controller
- bootstrap/app.php
- CustomerFilters
- Illuminate\Database\Eloquent\Relations\BelongsTo
- TagController.php
- DemandTest
- Demand
- Digits
- SmsDriverTest
- Illuminate\Foundation\Http\FormRequest
- STATE.yaml
- SmsDriverTest.php
- DemandFilters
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
- DemandMatching
- .toPersian
- FakeSender
- SmsSender
- OtpService
- CustomerController
- FollowUpTest
- rules
- Illuminate\Database\Eloquent\Factories\Factory
- PropertyFilters
- .classify
- CustomerAmenitiesTagsTest
- DemandAmenitiesTagsTest
- PropertyImagePersistTest
- AmenitySettingsTest
- Illuminate\Database\Schema\Blueprint
- StoreFollowUpRequest
- DemandRestoreTest
- LoginPageTest
- Tag
- PropertyMatchingController.php
- ForceHttpsTest
- PhoneNumber
- UpdateUserRequest
- Illuminate\Console\Command
- FollowUpFactory
- Agency
- web.php
- OtpException
- CustomerMergeController.php
- AccessControlTest
- Illuminate\Http\Request
- FollowUpOptions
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
- FollowUpController
- AssetVersioningTest
- CalendarTest
- LandingPageTest
- MobileSidebarCssTest
- CompleteFollowUpRequest
- UpdateAgencyRequest
- StoreCustomerRequest
- UpdateCustomerRequest
- laravel-boost
- DemandFactory
- MergeCustomerRequest
- DatabaseSeeder.php
- TagFactory.php
- UserFactory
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
- 2026_12_12_000007_create_demand_property_match_table.php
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
- DemandFactory.php

## God Nodes (most connected - your core abstractions)
1. `User` - 274 edges
2. `Demand` - 112 edges
3. `Property` - 110 edges
4. `TestCase` - 100 edges
5. `Customer` - 82 edges
6. `CreatesAccounts` - 62 edges
7. `FollowUp` - 53 edges
8. `Agency` - 52 edges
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
- `Amenity` --mixes_in--> `BelongsToAgency`  [EXTRACTED]
  laravel/app/Models/Amenity.php → laravel/app/Concerns/BelongsToAgency.php

## Import Cycles
- None detected.

## Communities (210 total, 158 thin omitted)

### Community 0 - ".createUser"
Cohesion: 0.05
Nodes (4): PasswordChangeTest, LoginTest, DashboardTest, PropertyImageUploadTest

### Community 1 - "User"
Cohesion: 0.08
Nodes (9): {closure#1}(), Amenity, User, AgencyPolicy, AmenityPolicy, UserPolicy, {closure#1}(), {closure#2}() (+1 more)

### Community 2 - "TestCase"
Cohesion: 0.08
Nodes (10): DemandPropertyMatch, BuildsPropertyData, CreatesAccounts, SessionLifetimeTest, ExampleTest, PropertyArchiveTest, PropertyDashboardTest, PropertyValidationTest (+2 more)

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
Cohesion: 0.07
Nodes (6): AmenityController, {closure#1}(), {closure#5}(), AmenityRequest, AmenityGroups, SortOrder

### Community 10 - "PropertyImage"
Cohesion: 0.07
Nodes (13): InvalidPropertyImageException, {closure#1}(), {closure#2}(), {closure#3}(), PropertyImageController, PropertyImagePendingController, UploadPropertyImageRequest, PropertyImage (+5 more)

### Community 11 - "Property"
Cohesion: 0.10
Nodes (6): PropertyArchiveController, Property, PropertyPolicy, {closure#1}(), {closure#2}(), PropertyFactory

### Community 13 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.07
Nodes (9): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+1 more)

### Community 14 - "Illuminate\Support\Collection"
Cohesion: 0.13
Nodes (3): PropertyController, UpdatePropertyRequest, AmenityTagOptions

### Community 17 - "BackupRetentionTest"
Cohesion: 0.16
Nodes (3): BackupRun, BackupRetention, BackupRetentionTest

### Community 21 - "Controller"
Cohesion: 0.09
Nodes (6): LogoutOtherDevicesController, PasswordController, LoginController, PasswordResetController, Controller, UserSessions

### Community 22 - "bootstrap/app.php"
Cohesion: 0.16
Nodes (5): EnsureAccountIsActive, ForceHttps, {closure#1}(), {closure#4}(), {closure#5}()

### Community 24 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.08
Nodes (3): BelongsToAgency, {closure#1}(), ScopedRecord

### Community 25 - "TagController.php"
Cohesion: 0.10
Nodes (4): {closure#1}(), {closure#5}(), TagController, TagRequest

### Community 27 - "Demand"
Cohesion: 0.14
Nodes (5): {closure#1}(), Demand, DemandPolicy, {closure#1}(), {closure#2}()

### Community 28 - "Digits"
Cohesion: 0.09
Nodes (4): OtpVerifyRequest, StoreDemandRequest, Digits, DigitsTest

### Community 30 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.10
Nodes (4): LogoutOtherDevicesRequest, UpdatePasswordRequest, PasswordResetRequest, {closure#1}()

### Community 31 - "STATE.yaml"
Cohesion: 0.10
Nodes (20): acceptance_criteria, awaiting_human, current_stage, current_task, human_question, iteration, last_review_result, last_ui_review_result (+12 more)

### Community 32 - "SmsDriverTest.php"
Cohesion: 0.14
Nodes (3): SmsException, SmsIrSender, {closure#3}()

### Community 37 - "Illuminate\Validation\Validator"
Cohesion: 0.16
Nodes (8): {closure#1}(), {closure#1}(), {closure#2}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#2}()

### Community 38 - "PropertyOptions"
Cohesion: 0.16
Nodes (3): StorePropertyRequest, PropertyOptions, PropertyOptionsTest

### Community 39 - ".normalize"
Cohesion: 0.13
Nodes (5): {closure#1}(), StoreUserRequest, {closure#1}(), {closure#1}(), {closure#1}()

### Community 40 - "DemandOptions"
Cohesion: 0.14
Nodes (3): DemandOptions, DemandOptionsTest, ExampleTest

### Community 42 - "laravel/package.json"
Cohesion: 0.11
Nodes (20): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, laravel-vite-plugin, vite (+12 more)

### Community 46 - "DemandMatching"
Cohesion: 0.12
Nodes (4): {closure#3}(), {closure#4}(), DemandMatchingController, DemandMatching

### Community 48 - "FakeSender"
Cohesion: 0.13
Nodes (4): AppServiceProvider, {closure#1}(), FakeSender, SmsManager

### Community 50 - "OtpService"
Cohesion: 0.18
Nodes (3): OtpLoginController, OtpCode, OtpService

### Community 53 - "rules"
Cohesion: 0.13
Nodes (14): env, browser, es2021, extends, parserOptions, ecmaVersion, sourceType, rules (+6 more)

### Community 61 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.21
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}()

### Community 65 - "Tag"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#3}(), Tag, TagPolicy

### Community 66 - "PropertyMatchingController.php"
Cohesion: 0.15
Nodes (3): {closure#2}(), PropertyMatchingController, PropertyMatching

### Community 69 - "UpdateUserRequest"
Cohesion: 0.18
Nodes (3): {closure#1}(), {closure#2}(), UpdateUserRequest

### Community 70 - "Illuminate\Console\Command"
Cohesion: 0.24
Nodes (3): CreateAgency, PrunePendingPropertyImages, SmsTest

### Community 72 - "Agency"
Cohesion: 0.08
Nodes (3): Agency, AgencySettingsTest, TagSettingsTest

### Community 75 - "CustomerMergeController.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), {closure#2}(), CustomerMergeController

### Community 77 - "Illuminate\Http\Request"
Cohesion: 0.13
Nodes (4): DashboardController, LandingController, AgencyController, UserController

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
- **75 isolated node(s):** `eslint:recommended`, `plugin:vue/vue3-recommended`, `php`, `php`, `layouts.app` (+70 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 716 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **158 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `.createUser`, `TestCase`, `CustomerFactory`, `Property`, `Customer`, `Illuminate\Database\Eloquent\Builder`, `Illuminate\Support\Collection`, `PasswordResetTest`, `Illuminate\Http\RedirectResponse`, `.createAgency`, `AgencyIsolationTest`, `Controller`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `DemandTest`, `Demand`, `NavigationTest`, `.propertyPayload`, `Illuminate\Validation\Validator`, `.normalize`, `PropertyMatchingTest`, `FollowUp`, `DemandMatchingTest`, `DemandMatching`, `OtpService`, `CustomerController`, `FollowUpTest`, `CustomerAmenitiesTagsTest`, `DemandAmenitiesTagsTest`, `PropertyImagePersistTest`, `AmenitySettingsTest`, `StoreFollowUpRequest`, `Tag`, `PropertyMatchingController.php`, `PhoneNumber`, `UpdateUserRequest`, `Agency`, `web.php`, `CustomerMergeController.php`, `Illuminate\Http\Request`, `Illuminate\Support\Facades\DB`, `PropertyAmenitiesTagsTest`, `PropertyFilterTest`, `FollowUpController`, `CalendarTest`, `CustomerFactory.php`, `DatabaseSeeder.php`, `UserFactory`?**
  _High betweenness centrality (0.170) - this node is a cross-community bridge._
- **What connects `eslint:recommended`, `plugin:vue/vue3-recommended`, `php` to the rest of the system?**
  _75 weakly-connected nodes found - possible missing edges._
- **Should `.createUser` be split into smaller, more focused modules?**
  _Cohesion score 0.05325814536340852 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `TestCase` to `.createUser`, `User`, `CustomerTest`, `PropertyImage`, `Customer`, `PasswordResetTest`, `BackupRetentionTest`, `OtpLoginTest`, `.createAgency`, `AgencyIsolationTest`, `CustomerFilters`, `DemandTest`, `Digits`, `SmsDriverTest`, `SmsDriverTest.php`, `Jalali`, `NavigationTest`, `.propertyPayload`, `PropertyOptions`, `PropertyMatchingTest`, `DemandMatchingTest`, `.toPersian`, `FollowUpTest`, `CustomerAmenitiesTagsTest`, `DemandAmenitiesTagsTest`, `PropertyImagePersistTest`, `AmenitySettingsTest`, `DemandRestoreTest`, `LoginPageTest`, `ForceHttpsTest`, `Agency`, `AccessControlTest`, `Illuminate\Support\Facades\DB`, `BelongsToAgencyTest`, `LogoutOtherDevicesTest`, `PropertyAmenitiesTagsTest`, `PropertyFilterTest`, `AssetVersioningTest`, `CalendarTest`, `LandingPageTest`, `MobileSidebarCssTest`?**
  _High betweenness centrality (0.114) - this node is a cross-community bridge._
- **Should `User` be split into smaller, more focused modules?**
  _Cohesion score 0.07811447811447811 - nodes in this community are weakly interconnected._
- **Why does `Property` connect `Property` to `TestCase`, `PropertyImage`, `Illuminate\Database\Eloquent\Builder`, `Illuminate\Support\Collection`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Demand`, `Illuminate\Validation\Validator`, `DemandOptions`, `PropertyMatchingTest`, `DemandMatchingScoreTest`, `DemandMatchingTest`, `DemandMatching`, `Illuminate\Database\Eloquent\Factories\Factory`, `.classify`, `PropertyImagePersistTest`, `AmenitySettingsTest`, `PropertyMatchingController.php`, `Agency`, `CustomerMergeController.php`, `Illuminate\Http\Request`, `FollowUpController`?**
  _High betweenness centrality (0.061) - this node is a cross-community bridge._
- **Should `TestCase` be split into smaller, more focused modules?**
  _Cohesion score 0.07948568088836938 - nodes in this community are weakly interconnected._