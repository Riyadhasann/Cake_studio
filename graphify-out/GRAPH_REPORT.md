# Graph Report - Cake_studio  (2026-12-07)

## Corpus Check
- 240 files · ~96,699 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 22 file(s) not represented in the graph (top: (none) 16, .css 2, .example 1)

## Summary
- 1476 nodes · 2668 edges · 196 communities (54 shown, 142 thin omitted)
- Extraction: 93% EXTRACTED · 7% INFERRED · 0% AMBIGUOUS · INFERRED: 175 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `59e7bc04`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Cake3dTest.php
- CakeSize
- Illuminate\Database\Eloquent\Model
- CakeVariantRealismTest.php
- package.json
- UserFactory.php
- Illuminate\Database\Eloquent\Relations\BelongsTo
- FlavorAdminTest.php
- SaveCakeDesignRequest
- scripts
- Illuminate\Database\Schema\Blueprint
- require-dev
- ci Job
- require
- composer.json
- Illuminate\Database\Migrations\Migration
- App\Models\CreamFlavor
- ⚡security.blade.php
- config
- PublicUploads
- psr-4
- laravel
- 0001_01_01_000001_create_cache_table.php
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- CakeVariantAdminTest.php
- App\Models\User
- viewer.js
- 2026_10_08_050619_add_quantity_to_cake_customizations_table.php
- 2026_10_08_050624_drop_delivery_time_from_orders_table.php
- 2026_10_08_142055_add_is_admin_to_users_table.php
- 2026_10_08_142108_add_status_details_to_orders_table.php
- 2026_10_11_100000_add_visuals_to_flavor_tables.php
- 2026_10_11_100100_create_cake_customization_layers_table.php
- 2026_10_14_100000_add_is_default_to_flavor_tables.php
- ⚡two-factor-setup-modal.blade.php
- SvgLayerImageTest.php
- .count
- Illuminate\Http\UploadedFile
- AdminControlTest.php
- ⚡profile.blade.php
- Apple Touch Icon (Laravel Logo)
- Site Favicon (favicon.svg)
- regenerateRecoveryCodes
- header.blade.php
- sidebar.blade.php
- card.blade.php
- simple.blade.php
- split.blade.php
- ⚡appearance.blade.php
- ⚡delete-user-form.blade.php
- PhotoCakeTest.php
- robots.txt Allow-All Crawl Policy
- Illuminate\Foundation\Http\FormRequest
- CartController.php
- UpdateLayerImageRequest
- UpdateSiteImageRequest
- CutFaceFinder
- UpdateCakeVariantRequest
- cutFace
- .roundedRectPath
- Illuminate\View\View
- bootstrap/app.php
- App\Models\CakeVariantSlot
- UpdateFlavorSurfaceRequest
- cake-variants/edit.blade.php
- CakePhotoTest.php
- 2026_10_14_120000_add_weight_kg_to_cake_sizes_table.php
- 2026_10_14_130000_create_cake_variants_table.php
- FortifyServiceProvider.php
- cake-variants/index.blade.php
- sizes/edit.blade.php
- cakePhotoPng
- sizes/index.blade.php
- CakeDesignController.php
- 2026_10_06_100909_rename_total_price_to_total_on_orders_table.php
- 2026_10_15_120000_add_base_image_to_cake_variants.php
- PublicUploads.php
- CakeDesignTest.php
- Illuminate\Support\Facades\Schema
- StoreCakeDesignFramesRequest
- .update
- Logout.php
- completeVariant
- App\Http\Requests\Admin\ReorderFlavorsRequest
- Illuminate\Http\RedirectResponse
- .store
- App\Models\CakeVariant
- 2026_10_14_140000_add_photos_and_shading_to_cake_variants.php
- Pest.php
- 2026_10_14_110000_add_texture_and_sort_order_to_flavor_tables.php
- 2026_10_25_110000_create_cake_designs_table.php
- createCakeViewer
- 2026_10_25_110100_add_cake_design_to_cake_customizations_table.php
- 2026_10_25_130000_add_toppings_to_cake_designs_table.php
- App\Models\CakeDesign
- UpdateCakeDesignFitRequest
- CakeStudioVariantPreviewTest.php
- smoothstep
- 2026_10_07_060906_add_delivery_details_to_orders_table.php
- 2026_10_15_140000_drop_texture_image_from_flavor_tables.php
- Alerts.php
- 2026_10_27_100000_add_top_image_to_cake_designs_table.php
- 2026_12_07_100000_add_photo_image_to_cake_customizations_table.php
- 2026_10_01_065018_create_cake_customizations_table.php
- PolishTest.php
- buildDesignCake
- App\Http\Middleware\EnsureUserIsAdmin
- buildCake
- PlaceOrderRequest
- 2026_10_06_042159_add_order_foreign_key_to_cake_customizations_table.php
- 2026_10_29_100000_add_message_color_to_cake_customizations_table.php
- 2026_10_06_042059_create_orders_table.php
- 2026_10_15_100000_drop_cake_previews_table.php
- makeRosettes
- 2026_10_28_100000_create_site_settings_table.php

## God Nodes (most connected - your core abstractions)
1. `completeVariant()` - 36 edges
2. `PublicUploads` - 30 edges
3. `User` - 24 edges
4. `CakeVariant` - 23 edges
5. `SvgSanitizer` - 22 edges
6. `DesignPhotoReader` - 22 edges
7. `SiteSettings` - 21 edges
8. `CakeDesignController` - 16 edges
9. `SeamlessTexture` - 14 edges
10. `CartService` - 13 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --calls--> `completeVariant()`  [INFERRED]
  tests/Feature/CakeShapes/CakePhotoTest.php → tests/Pest.php
- `{closure#3}()` --calls--> `completeVariant()`  [INFERRED]
  tests/Feature/CakeShapes/CakePhotoTest.php → tests/Pest.php
- `{closure#12}()` --calls--> `completeVariant()`  [INFERRED]
  tests/Feature/CakeShapes/CakeVariantAdminTest.php → tests/Pest.php
- `{closure#13}()` --calls--> `completeVariant()`  [INFERRED]
  tests/Feature/CakeShapes/CakeVariantAdminTest.php → tests/Pest.php
- `{closure#2}()` --calls--> `completeVariant()`  [INFERRED]
  tests/Feature/CakeShapes/CakeVariantAdminTest.php → tests/Pest.php

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **CI Pipeline Setup and Check Flow** — _github_workflows_tests_actions_checkout, _github_workflows_tests_setup_php, _github_workflows_tests_setup_node, _github_workflows_tests_composer_setup, _github_workflows_tests_composer_ci_check [EXTRACTED 1.00]

## Communities (196 total, 142 thin omitted)

### Community 0 - "Cake3dTest.php"
Cohesion: 0.06
Nodes (17): {closure#10}(), useSizeInOrder(), {closure#2}(), {closure#3}(), {closure#4}(), gray(), savedImage(), sideLitPng() (+9 more)

### Community 1 - "CakeSize"
Cohesion: 0.23
Nodes (5): DeleteCakeSize, CakeSizeController, Controller, SaveCakeSizeRequest, CakeSize

### Community 2 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.13
Nodes (5): CakeDesignFrame, CakePart, CreamFlavor, FlavorVariantImage, SpongeFlavor

### Community 4 - "CakeVariantRealismTest.php"
Cohesion: 0.13
Nodes (11): {closure#1}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#2}(), {closure#20}(), {closure#7}() (+3 more)

### Community 5 - "package.json"
Cohesion: 0.05
Nodes (35): dependencies, alpinejs, concurrently, @laravel/passkeys, laravel-vite-plugin, tailwindcss, @tailwindcss/vite, three (+27 more)

### Community 7 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.16
Nodes (3): CakeCustomization, {closure#2}(), CakeCustomizationLayer

### Community 8 - "FlavorAdminTest.php"
Cohesion: 0.07
Nodes (4): CakeStudioController, CartController, CartService, {closure#2}()

### Community 10 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 11 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.12
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}() (+4 more)

### Community 12 - "require-dev"
Cohesion: 0.17
Nodes (12): require-dev, fakerphp/faker, larastan/larastan, laravel/boost, laravel/pail, laravel/pao, laravel/pint, laravel/sail (+4 more)

### Community 13 - "ci Job"
Cohesion: 0.27
Nodes (8): Dependabot Config, actions/checkout (pinned SHA v7.0.1), ci Job, composer ci:check script, composer setup script, actions/setup-node (Node 22), shivammathur/setup-php (PHP 8.4, composer v2), tests Workflow

### Community 14 - "require"
Cohesion: 0.20
Nodes (10): require, doctrine/dbal, laravel/chisel, laravel/fortify, laravel/framework, laravel/tinker, livewire/blaze, livewire/flux (+2 more)

### Community 15 - "composer.json"
Cohesion: 0.17
Nodes (11): autoload-dev, psr-4, description, keywords, license, minimum-stability, name, prefer-stable (+3 more)

### Community 16 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.15
Nodes (3): {closure#1}(), {closure#1}(), {closure#1}()

### Community 18 - "⚡security.blade.php"
Cohesion: 0.25
Nodes (7): closeDeleteModal, confirmDelete({{ $passkey[, deletePasskey, disable, $dispatch(, pages, partials.settings-heading

### Community 19 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 20 - "PublicUploads"
Cohesion: 0.14
Nodes (5): {closure#1}(), SiteSettingsController, {closure#1}(), PublicUploads, SiteSettings

### Community 21 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 22 - "laravel"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 26 - "CakeVariantAdminTest.php"
Cohesion: 0.16
Nodes (11): {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#2}(), {closure#4}() (+3 more)

### Community 28 - "viewer.js"
Cohesion: 0.06
Nodes (32): create(), AUTO_ROTATE, BUMP, CONTACT_SHADE, CREAM_BULGE, CREAM_H, CREAM_RIDGE, CRUMB_PITS (+24 more)

### Community 36 - "⚡two-factor-setup-modal.blade.php"
Cohesion: 0.50
Nodes (3): confirmTwoFactor, resetVerification, showVerificationIfNecessary

### Community 37 - "SvgLayerImageTest.php"
Cohesion: 0.27
Nodes (9): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), savedSvg() (+1 more)

### Community 38 - ".count"
Cohesion: 0.09
Nodes (9): {closure#12}(), {closure#14}(), {closure#15}(), {closure#2}(), {closure#4}(), {closure#6}(), DesignPhotoReader, {closure#1}() (+1 more)

### Community 40 - "Illuminate\Http\UploadedFile"
Cohesion: 0.19
Nodes (7): {closure#3}(), {closure#1}(), StoreVariantShadingRequest, {closure#1}(), {closure#1}(), {closure#6}(), {closure#3}()

### Community 43 - "AdminControlTest.php"
Cohesion: 0.07
Nodes (8): {closure#1}(), StoreCakeCustomizationRequest, SiteSetting, {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), orderLayers()

### Community 55 - "PhotoCakeTest.php"
Cohesion: 0.18
Nodes (10): {closure#12}(), {closure#13}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+2 more)

### Community 80 - "CutFaceFinder"
Cohesion: 0.22
Nodes (3): {closure#1}(), {closure#2}(), CutFaceFinder

### Community 83 - "cutFace"
Cohesion: 0.25
Nodes (8): {closure#12}(), {closure#13}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#4}(), {closure#5}(), cutFace()

### Community 91 - ".roundedRectPath"
Cohesion: 0.25
Nodes (5): CakeVariantSeeder, {closure#1}(), {closure#5}(), {closure#10}(), {closure#11}()

### Community 103 - "Illuminate\View\View"
Cohesion: 0.10
Nodes (8): {closure#1}(), {closure#2}(), OrderController, OrderTrackingController, Order, {closure#10}(), {closure#8}(), {closure#9}()

### Community 104 - "bootstrap/app.php"
Cohesion: 0.32
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 110 - "App\Models\CakeVariantSlot"
Cohesion: 0.15
Nodes (3): CakeVariantSlot, {closure#4}(), {closure#26}()

### Community 115 - "cake-variants/edit.blade.php"
Cohesion: 0.40
Nodes (4): admin.cake-variants._base, admin.cake-variants._cut-face, admin.cake-variants._realism, admin.cake-variants._publish

### Community 116 - "CakePhotoTest.php"
Cohesion: 0.09
Nodes (6): {closure#1}(), {closure#23}(), {closure#27}(), {closure#29}(), {closure#3}(), vStripPng()

### Community 119 - "FortifyServiceProvider.php"
Cohesion: 0.06
Nodes (7): CreateNewUser, ResetUserPassword, PasswordValidationRules, ProfileValidationRules, AppServiceProvider, {closure#1}(), FortifyServiceProvider

### Community 122 - "cakePhotoPng"
Cohesion: 0.25
Nodes (8): cakePhotoPng(), {closure#19}(), {closure#2}(), {closure#30}(), {closure#34}(), {closure#37}(), {closure#38}(), diskPath()

### Community 128 - "CakeDesignController.php"
Cohesion: 0.21
Nodes (3): CakeDesignController, {closure#1}(), {closure#2}()

### Community 134 - "PublicUploads.php"
Cohesion: 0.05
Nodes (11): FlavorSurfaceController, {closure#1}(), {closure#1}(), LayerStrips, CakeDesignSeeder, CakePhotoSeeder, {closure#1}(), CakeSizeSeeder (+3 more)

### Community 135 - "CakeDesignTest.php"
Cohesion: 0.16
Nodes (12): bundledPhotoUpload(), cartPayload(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#17}(), {closure#5}() (+4 more)

### Community 142 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.15
Nodes (3): {closure#1}(), {closure#1}(), {closure#1}()

### Community 150 - "completeVariant"
Cohesion: 0.21
Nodes (10): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+2 more)

### Community 151 - "App\Http\Requests\Admin\ReorderFlavorsRequest"
Cohesion: 0.23
Nodes (4): {closure#1}(), ReorderFlavorsRequest, {closure#1}(), {closure#2}()

### Community 154 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.16
Nodes (6): ApplyCakePhoto, {closure#1}(), CakePhotoController, CakeVariantImageController, StoreVariantBaseRequest, CakeVariant

### Community 156 - "App\Models\CakeVariant"
Cohesion: 0.07
Nodes (11): {closure#1}(), SaveCakeVariant, CakeDrawings, {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}() (+3 more)

### Community 157 - "2026_10_14_140000_add_photos_and_shading_to_cake_variants.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 164 - "createCakeViewer"
Cohesion: 0.24
Nodes (12): createCakeViewer(), dispose(), moveCamera(), placeWriting(), render(), setView(), showFront(), disposeGroup() (+4 more)

### Community 167 - "App\Models\CakeDesign"
Cohesion: 0.19
Nodes (5): {closure#3}(), {closure#4}(), CakeDesign, {closure#3}(), {closure#4}()

### Community 169 - "CakeStudioVariantPreviewTest.php"
Cohesion: 0.20
Nodes (3): {closure#4}(), {closure#7}(), {closure#8}()

### Community 171 - "smoothstep"
Cohesion: 0.29
Nodes (11): creamGeometry(), standOnTable(), crumble(), fbm(), mottle(), noise(), rimGeometry(), shadeEdges() (+3 more)

### Community 179 - "PolishTest.php"
Cohesion: 0.18
Nodes (3): {closure#10}(), {closure#3}(), {closure#5}()

### Community 180 - "buildDesignCake"
Cohesion: 0.22
Nodes (10): addStand(), buildDesignCake(), cleanTopTexture(), designAngle(), occlusionTexture(), photoMaterial(), pixelsOf(), shadowTexture() (+2 more)

### Community 186 - "buildCake"
Cohesion: 0.22
Nodes (11): averageColor(), buildCake(), makeCrumbs(), makePhotoTop(), makeWriting(), patternTexture(), sideMaterial(), topGeometry() (+3 more)

### Community 192 - "makeRosettes"
Cohesion: 0.50
Nodes (4): makeRosettes(), rosetteGeometry(), smoothSeam(), WOBBLE

## Knowledge Gaps
- **42 isolated node(s):** `admin.cake-variants._base`, `admin.cake-variants._cut-face`, `admin.cake-variants._realism`, `admin.cake-variants._publish`, `admin.cake-variants._publish` (+37 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 632 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **142 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `App\Models\User` to `ProfileUpdateTest.php`, `TwoFactorChallengeTest.php`, `UserFactory.php`, `PasswordResetTest.php`, `EmailVerificationTest.php`, `SecurityTest.php`, `Laravel\Fortify\Features`, `FortifyServiceProvider.php`?**
  _High betweenness centrality (0.045) - this node is a cross-community bridge._
- **Are the 34 inferred relationships involving `completeVariant()` (e.g. with `{closure#1}()` and `{closure#17}()`) actually correct?**
  _`completeVariant()` has 34 INFERRED edges - model-reasoned connections that need verification._
- **What connects `admin.cake-variants._base`, `admin.cake-variants._cut-face`, `admin.cake-variants._realism` to the rest of the system?**
  _42 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Cake3dTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.058279370952821465 - nodes in this community are weakly interconnected._
- **Why does `PublicUploads` connect `PublicUploads` to `CartController.php`, `PublicUploads.php`, `Illuminate\View\View`, `FlavorAdminTest.php`, `App\Models\CreamFlavor`, `.update`, `Illuminate\Http\RedirectResponse`, `App\Models\CakeVariant`?**
  _High betweenness centrality (0.014) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Model` be split into smaller, more focused modules?**
  _Cohesion score 0.13450292397660818 - nodes in this community are weakly interconnected._
- **Why does `SiteSettings` connect `PublicUploads` to `CartController.php`, `Illuminate\View\View`, `FlavorAdminTest.php`, `AdminControlTest.php`, `App\Models\CreamFlavor`, `PhotoCakeTest.php`, `FortifyServiceProvider.php`?**
  _High betweenness centrality (0.013) - this node is a cross-community bridge._