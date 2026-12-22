# Graph Report - CRM Harness  (2026-12-21)

## Corpus Check
- cluster-only mode — file stats not available

## Summary
- 2392 nodes · 5499 edges · 209 communities (46 shown, 163 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 148 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `695e3a99`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Community 0
- Community 1
- Community 2
- Community 3
- Community 4
- Community 5
- Community 6
- Community 7
- Community 8
- Community 9
- Community 10
- Community 11
- Community 12
- Community 13
- Community 14
- Community 15
- Community 16
- Community 17
- Community 18
- Community 19
- Community 20
- Community 21
- Community 22
- Community 23
- Community 24
- Community 25
- Community 26
- Community 27
- Community 28
- Community 29
- Community 30
- Community 31
- Community 32
- Community 33
- Community 34
- Community 35
- Community 36
- Community 37
- Community 38
- Community 39
- Community 40
- Community 41
- Community 42
- Community 43
- Community 44
- Community 45
- Community 46
- Community 47
- Community 48
- Community 49
- Community 50
- Community 51
- Community 52
- Community 53
- Community 54
- Community 55
- Community 56
- Community 57
- Community 58
- Community 59
- Community 60
- Community 61
- Community 62
- Community 63
- Community 64
- Community 65
- Community 66
- Community 67
- Community 68
- Community 69
- Community 70
- Community 71
- Community 72
- Community 73
- Community 74
- Community 75
- Community 76
- Community 77
- Community 78
- Community 79
- Community 80
- Community 81
- Community 82
- Community 83
- Community 84
- Community 85
- Community 86
- Community 87
- Community 88
- Community 89
- Community 90
- Community 91
- Community 92
- Community 93
- Community 94
- Community 95
- Community 96
- Community 97
- Community 98
- Community 99
- Community 100
- Community 101
- Community 102
- Community 104
- Community 106
- Community 107
- Community 109
- Community 110
- Community 111
- Community 112
- Community 113
- Community 114
- Community 115
- Community 116
- Community 117
- Community 118
- Community 119
- Community 120
- Community 121
- Community 122
- Community 123
- Community 124
- Community 125
- Community 126
- Community 127
- Community 128
- Community 129
- Community 130
- Community 131
- Community 132
- Community 133
- Community 134
- Community 135
- Community 136
- Community 138
- Community 139
- Community 143
- Community 144
- Community 145
- Community 146
- Community 147
- Community 148
- Community 149
- Community 150
- Community 151
- Community 152
- Community 153
- Community 154
- Community 155
- Community 156
- Community 157
- Community 158
- Community 159
- Community 160
- Community 161
- Community 162
- Community 166
- Community 167
- Community 168
- Community 169
- Community 170
- Community 171
- Community 172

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
- `{closure#2}()` --references_constant--> `Demand`  [EXTRACTED]
  laravel/database/factories/DemandFactory.php → laravel/app/Models/Demand.php
- `{closure#1}()` --calls--> `SmsManager`  [EXTRACTED]
  laravel/app/Providers/AppServiceProvider.php → laravel/app/Sms/SmsManager.php
- `{closure#1}()` --references--> `Tag`  [EXTRACTED]
  laravel/app/Http/Controllers/Settings/TagController.php → laravel/app/Models/Tag.php
- `{closure#1}()` --references--> `Amenity`  [EXTRACTED]
  laravel/app/Http/Controllers/Settings/AmenityController.php → laravel/app/Models/Amenity.php

## Import Cycles
- None detected.

## Communities (209 total, 163 thin omitted)

### Community 0 - "Community 0"
Cohesion: 0.05
Nodes (6): PasswordChangeTest, AccessControlTest, LoginTest, CustomerRestoreTest, DashboardTest, PropertyImageUploadTest

### Community 1 - "Community 1"
Cohesion: 0.06
Nodes (8): {closure#1}(), User, AgencyPolicy, PropertyPolicy, UserPolicy, {closure#1}(), {closure#2}(), UserSettingsTest

### Community 2 - "Community 2"
Cohesion: 0.08
Nodes (9): Agency, PropertyCode, BuildsPropertyData, CreatesAccounts, ExampleTest, PropertyArchiveTest, PropertyDashboardTest, BelongsToAgencyTest (+1 more)

### Community 3 - "Community 3"
Cohesion: 0.07
Nodes (31): CACHES, cp, CP_PASS, CP_USER, Cpanel, LOCAL_ROOT, REPO, STAMP (+23 more)

### Community 4 - "Community 4"
Cohesion: 0.05
Nodes (45): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, vite, optionalDependencies (+37 more)

### Community 5 - "Community 5"
Cohesion: 0.04
Nodes (48): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, config, allow-plugins (+40 more)

### Community 6 - "Community 6"
Cohesion: 0.06
Nodes (6): AgencyFactory, CustomerFactory, {closure#2}(), DemandFactory, TagFactory, UserFactory

### Community 8 - "Community 8"
Cohesion: 0.05
Nodes (40): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, config, allow-plugins (+32 more)

### Community 9 - "Community 9"
Cohesion: 0.07
Nodes (6): AmenityController, {closure#1}(), {closure#5}(), AmenityRequest, AmenityGroups, SortOrder

### Community 10 - "Community 10"
Cohesion: 0.10
Nodes (6): InvalidPropertyImageException, PropertyImagePendingController, UploadPropertyImageRequest, PropertyImageProcessor, PropertyImagePaths, PropertyImageProcessorTest

### Community 11 - "Community 11"
Cohesion: 0.09
Nodes (9): {closure#3}(), PropertyArchiveController, {closure#1}(), {closure#2}(), PropertyMatchingController, Property, {closure#1}(), {closure#2}() (+1 more)

### Community 12 - "Community 12"
Cohesion: 0.08
Nodes (3): Customer, CustomerPolicy, AmenityGroupsTest

### Community 13 - "Community 13"
Cohesion: 0.08
Nodes (8): {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 16 - "Community 16"
Cohesion: 0.11
Nodes (5): {closure#2}(), CustomerController, DemandController, LandingController, UpdateDemandRequest

### Community 17 - "Community 17"
Cohesion: 0.12
Nodes (5): BackupRun, CreateAgency, PrunePendingPropertyImages, BackupRetention, BackupRetentionTest

### Community 21 - "Community 21"
Cohesion: 0.11
Nodes (5): LogoutOtherDevicesController, PasswordController, LoginController, Controller, UserSessions

### Community 22 - "Community 22"
Cohesion: 0.14
Nodes (6): AgencyController, EnsureAccountIsActive, ForceHttps, {closure#1}(), {closure#4}(), {closure#5}()

### Community 25 - "Community 25"
Cohesion: 0.10
Nodes (4): {closure#1}(), {closure#5}(), TagController, TagRequest

### Community 27 - "Community 27"
Cohesion: 0.17
Nodes (5): {closure#1}(), Demand, DemandPolicy, {closure#1}(), {closure#2}()

### Community 28 - "Community 28"
Cohesion: 0.09
Nodes (4): OtpVerifyRequest, StoreDemandRequest, Digits, DigitsTest

### Community 30 - "Community 30"
Cohesion: 0.10
Nodes (4): LogoutOtherDevicesRequest, UpdatePasswordRequest, PasswordResetRequest, {closure#1}()

### Community 31 - "Community 31"
Cohesion: 0.10
Nodes (20): acceptance_criteria, awaiting_human, current_stage, current_task, human_question, iteration, last_review_result, last_ui_review_result (+12 more)

### Community 32 - "Community 32"
Cohesion: 0.15
Nodes (3): SmsException, SmsIrSender, {closure#3}()

### Community 37 - "Community 37"
Cohesion: 0.16
Nodes (8): {closure#1}(), {closure#1}(), {closure#2}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#2}()

### Community 38 - "Community 38"
Cohesion: 0.16
Nodes (3): StorePropertyRequest, PropertyOptions, PropertyOptionsTest

### Community 39 - "Community 39"
Cohesion: 0.13
Nodes (5): {closure#1}(), StoreUserRequest, {closure#1}(), {closure#1}(), {closure#1}()

### Community 48 - "Community 48"
Cohesion: 0.15
Nodes (3): AppServiceProvider, {closure#1}(), FakeSender

### Community 49 - "Community 49"
Cohesion: 0.20
Nodes (3): SmsTest, SmsManager, SmsSender

### Community 53 - "Community 53"
Cohesion: 0.13
Nodes (14): env, browser, es2021, extends, parserOptions, ecmaVersion, sourceType, rules (+6 more)

### Community 54 - "Community 54"
Cohesion: 0.22
Nodes (5): {closure#3}(), PropertyImageController, PropertyImage, PropertyImageFactory, {closure#1}()

### Community 61 - "Community 61"
Cohesion: 0.21
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}()

### Community 69 - "Community 69"
Cohesion: 0.18
Nodes (3): {closure#1}(), {closure#2}(), UpdateUserRequest

### Community 70 - "Community 70"
Cohesion: 0.18
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 75 - "Community 75"
Cohesion: 0.27
Nodes (3): {closure#1}(), {closure#2}(), CustomerMergeController

### Community 80 - "Community 80"
Cohesion: 0.44
Nodes (10): closeDrawer(), focusableInSidebar(), handleBreakpointChange(), isCollapsed(), isMobile(), openDrawer(), refreshToggleState(), setCollapsed() (+2 more)

### Community 99 - "Community 99"
Cohesion: 0.29
Nodes (6): command, enabled, type, mcp, laravel-boost, $schema

### Community 114 - "Community 114"
Cohesion: 0.40
Nodes (4): layouts.app, partials.confirm-dialog, settings._list-tabs, settings._tabs

### Community 115 - "Community 115"
Cohesion: 0.40
Nodes (4): layouts.app, partials.confirm-dialog, settings._list-tabs, settings._tabs

### Community 116 - "Community 116"
Cohesion: 0.83
Nodes (3): die(), say(), deploy-https.sh script

### Community 117 - "Community 117"
Cohesion: 0.83
Nodes (3): die(), say(), first-install.sh script

### Community 131 - "Community 131"
Cohesion: 0.50
Nodes (3): layouts.app, settings._list-tabs, settings._tabs

### Community 132 - "Community 132"
Cohesion: 0.50
Nodes (3): layouts.app, settings._list-tabs, settings._tabs

### Community 133 - "Community 133"
Cohesion: 0.50
Nodes (3): layouts.app, settings._list-tabs, settings._tabs

### Community 134 - "Community 134"
Cohesion: 0.50
Nodes (3): layouts.app, settings._list-tabs, settings._tabs

### Community 135 - "Community 135"
Cohesion: 0.50
Nodes (3): layouts.app, settings._tabs, settings.users.partials._form

### Community 136 - "Community 136"
Cohesion: 0.50
Nodes (3): layouts.app, settings._tabs, settings.users.partials._form

## Knowledge Gaps
- **75 isolated node(s):** `layouts.app`, `partials.confirm-dialog`, `settings._list-tabs`, `settings._tabs`, `layouts.app` (+70 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 716 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **163 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `Community 1` to `Community 0`, `Community 2`, `Community 6`, `Community 11`, `Community 12`, `Community 14`, `Community 15`, `Community 16`, `Community 19`, `Community 20`, `Community 21`, `Community 26`, `Community 27`, `Community 35`, `Community 36`, `Community 37`, `Community 39`, `Community 41`, `Community 42`, `Community 43`, `Community 45`, `Community 46`, `Community 50`, `Community 52`, `Community 57`, `Community 58`, `Community 59`, `Community 60`, `Community 65`, `Community 66`, `Community 68`, `Community 69`, `Community 72`, `Community 75`, `Community 76`, `Community 77`, `Community 79`, `Community 83`, `Community 86`, `Community 87`, `Community 90`, `Community 92`, `Community 100`, `Community 104`?**
  _High betweenness centrality (0.232) - this node is a cross-community bridge._
- **What connects `layouts.app`, `partials.confirm-dialog`, `settings._list-tabs` to the rest of the system?**
  _75 weakly-connected nodes found - possible missing edges._
- **Should `Community 0` be split into smaller, more focused modules?**
  _Cohesion score 0.04606060606060606 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `Community 2` to `Community 0`, `Community 1`, `Community 7`, `Community 10`, `Community 12`, `Community 15`, `Community 17`, `Community 18`, `Community 19`, `Community 20`, `Community 23`, `Community 26`, `Community 28`, `Community 29`, `Community 32`, `Community 34`, `Community 35`, `Community 36`, `Community 38`, `Community 41`, `Community 45`, `Community 47`, `Community 52`, `Community 57`, `Community 58`, `Community 59`, `Community 60`, `Community 63`, `Community 64`, `Community 67`, `Community 72`, `Community 85`, `Community 86`, `Community 87`, `Community 91`, `Community 92`, `Community 93`, `Community 94`, `Community 100`, `Community 102`?**
  _High betweenness centrality (0.130) - this node is a cross-community bridge._
- **Should `Community 1` be split into smaller, more focused modules?**
  _Cohesion score 0.06101190476190476 - nodes in this community are weakly interconnected._
- **Why does `Property` connect `Community 11` to `Community 1`, `Community 2`, `Community 12`, `Community 13`, `Community 14`, `Community 24`, `Community 27`, `Community 37`, `Community 40`, `Community 41`, `Community 42`, `Community 44`, `Community 45`, `Community 46`, `Community 51`, `Community 54`, `Community 56`, `Community 59`, `Community 65`, `Community 66`, `Community 70`, `Community 73`, `Community 75`, `Community 76`?**
  _High betweenness centrality (0.059) - this node is a cross-community bridge._
- **Should `Community 2` be split into smaller, more focused modules?**
  _Cohesion score 0.08035714285714286 - nodes in this community are weakly interconnected._