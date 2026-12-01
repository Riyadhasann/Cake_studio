# Graph Report - Cake_studio  (2026-11-01)

## Corpus Check
- 237 files · ~92,983 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 22 file(s) not represented in the graph (top: (none) 16, .css 2, .example 1)

## Summary
- 1437 nodes · 2575 edges · 195 communities (54 shown, 141 thin omitted)
- Extraction: 94% EXTRACTED · 6% INFERRED · 0% AMBIGUOUS · INFERRED: 166 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `eb9a7f8b`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- SizeAdminTest.php
- CakeSize
- Cake3dTest.php
- App\Models\CakeVariant
- CakeVariantRealismTest.php
- package.json
- Illuminate\Support\Str
- DesignPhotoReader
- App\Services\CartService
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
- SiteSettings
- psr-4
- laravel
- 0001_01_01_000001_create_cache_table.php
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- CakeVariantAdminTest.php
- User
- viewer.js
- 2026_10_08_050619_add_quantity_to_cake_customizations_table.php
- 2026_10_08_050624_drop_delivery_time_from_orders_table.php
- 2026_10_08_142055_add_is_admin_to_users_table.php
- 2026_10_08_142108_add_status_details_to_orders_table.php
- 2026_10_11_100000_add_visuals_to_flavor_tables.php
- 2026_10_11_100100_create_cake_customization_layers_table.php
- Illuminate\Support\Facades\Schema
- ⚡two-factor-setup-modal.blade.php
- SvgLayerImageTest.php
- DesignPhotoReader.php
- Closure
- ExtraLayerCountTest.php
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
- StorefrontTest.php
- robots.txt Allow-All Crawl Policy
- Illuminate\Foundation\Http\FormRequest
- AdminControlTest.php
- UpdateLayerImageRequest
- UpdateSiteImageRequest
- CutFaceFinder
- UpdateCakeVariantRequest
- cutFace
- App\Http\Controllers\Controller
- PasswordValidationRules
- App\Models\CakeVariantSlot
- UpdateFlavorSurfaceRequest
- cake-variants/edit.blade.php
- CakePhotoTest.php
- 2026_10_14_120000_add_weight_kg_to_cake_sizes_table.php
- 2026_10_14_130000_create_cake_variants_table.php
- FortifyServiceProvider.php
- cake-variants/index.blade.php
- sizes/edit.blade.php
- LayerStrips
- sizes/index.blade.php
- App\Models\CakeDesign
- 2026_10_06_100909_rename_total_price_to_total_on_orders_table.php
- 2026_10_15_120000_add_base_image_to_cake_variants.php
- DefaultCakePreviewTest.php
- CakeDesignTest.php
- 2026_10_01_072506_create_cake_previews_table.php
- StoreCakeDesignFramesRequest
- App\Http\Controllers\Admin\CakeVisualController
- PublicUploads
- completeVariant
- App\Http\Requests\Admin\ReorderFlavorsRequest
- App\Services\PublicUploads
- Illuminate\Http\RedirectResponse
- SvgSanitizer
- 2026_10_14_140000_add_photos_and_shading_to_cake_variants.php
- App\Http\Controllers\Admin\OrderController
- SeamlessTexture
- 2026_10_14_110000_add_texture_and_sort_order_to_flavor_tables.php
- 2026_10_25_110000_create_cake_designs_table.php
- createCakeViewer
- 2026_10_25_120000_add_fit_to_cake_designs_table.php
- 2026_10_25_130000_add_toppings_to_cake_designs_table.php
- CakeDesign
- UpdateCakeDesignFitRequest
- CakeStudioVariantPreviewTest.php
- smoothstep
- 2026_10_07_060906_add_delivery_details_to_orders_table.php
- 2026_10_15_140000_drop_texture_image_from_flavor_tables.php
- Alerts.php
- 2026_10_27_100000_add_top_image_to_cake_designs_table.php
- 2026_10_01_064659_create_sponge_flavors_table.php
- 2026_10_01_065018_create_cake_customizations_table.php
- PolishTest.php
- buildDesignCake
- buildCake
- PlaceOrderRequest
- 2026_10_06_042159_add_order_foreign_key_to_cake_customizations_table.php
- 2026_10_29_100000_add_message_color_to_cake_customizations_table.php
- 2026_10_06_042059_create_orders_table.php
- 2026_10_15_100000_drop_cake_previews_table.php
- makeRosettes
- topHeight

## God Nodes (most connected - your core abstractions)
1. `completeVariant()` - 36 edges
2. `SvgSanitizer` - 25 edges
3. `PublicUploads` - 24 edges
4. `User` - 24 edges
5. `CakeVariant` - 23 edges
6. `DesignPhotoReader` - 22 edges
7. `SiteSettings` - 17 edges
8. `CakeDesignController` - 16 edges
9. `SeamlessTexture` - 14 edges
10. `scripts` - 13 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --calls--> `completeVariant()`  [INFERRED]
  tests/Feature/CakeShapes/CakePhotoTest.php → tests/Pest.php
- `{closure#3}()` --calls--> `completeVariant()`  [INFERRED]
  tests/Feature/CakeShapes/CakePhotoTest.php → tests/Pest.php
- `{closure#4}()` --calls--> `completeVariant()`  [INFERRED]
  tests/Feature/CakeShapes/ExtraLayerCountTest.php → tests/Pest.php
- `{closure#12}()` --calls--> `completeVariant()`  [INFERRED]
  tests/Feature/CakeShapes/CakeVariantAdminTest.php → tests/Pest.php
- `{closure#13}()` --calls--> `completeVariant()`  [INFERRED]
  tests/Feature/CakeShapes/CakeVariantAdminTest.php → tests/Pest.php

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **CI Pipeline Setup and Check Flow** — _github_workflows_tests_actions_checkout, _github_workflows_tests_setup_php, _github_workflows_tests_setup_node, _github_workflows_tests_composer_setup, _github_workflows_tests_composer_ci_check [EXTRACTED 1.00]

## Communities (195 total, 141 thin omitted)

### Community 0 - "SizeAdminTest.php"
Cohesion: 0.06
Nodes (12): CakeCustomization, {closure#2}(), CakeCustomizationLayer, CakeDesignFrame, {closure#10}(), useSizeInOrder(), {closure#3}(), {closure#4}() (+4 more)

### Community 1 - "CakeSize"
Cohesion: 0.19
Nodes (4): DeleteCakeSize, CakeSizeController, SaveCakeSizeRequest, CakeSize

### Community 2 - "Cake3dTest.php"
Cohesion: 0.19
Nodes (6): {closure#2}(), {closure#3}(), {closure#4}(), gray(), savedImage(), sideLitPng()

### Community 3 - "App\Models\CakeVariant"
Cohesion: 0.20
Nodes (6): {closure#1}(), CakeDrawings, {closure#1}(), {closure#2}(), {closure#5}(), {closure#6}()

### Community 4 - "CakeVariantRealismTest.php"
Cohesion: 0.12
Nodes (12): {closure#1}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#2}(), {closure#20}(), {closure#3}() (+4 more)

### Community 5 - "package.json"
Cohesion: 0.05
Nodes (35): dependencies, alpinejs, concurrently, @laravel/passkeys, laravel-vite-plugin, tailwindcss, @tailwindcss/vite, three (+27 more)

### Community 8 - "App\Services\CartService"
Cohesion: 0.20
Nodes (3): CartController, CartService, {closure#2}()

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

### Community 17 - "App\Models\CreamFlavor"
Cohesion: 0.12
Nodes (5): FlavorController, CakePart, CreamFlavor, FlavorVariantImage, SpongeFlavor

### Community 18 - "⚡security.blade.php"
Cohesion: 0.25
Nodes (7): closeDeleteModal, confirmDelete({{ $passkey[, deletePasskey, disable, $dispatch(, pages, partials.settings-heading

### Community 19 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 21 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 22 - "laravel"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 26 - "CakeVariantAdminTest.php"
Cohesion: 0.13
Nodes (14): {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#2}(), {closure#4}() (+6 more)

### Community 28 - "viewer.js"
Cohesion: 0.06
Nodes (31): create(), AUTO_ROTATE, BUMP, CONTACT_SHADE, CREAM_BULGE, CREAM_H, CREAM_RIDGE, CRUMB_PITS (+23 more)

### Community 35 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.14
Nodes (4): {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}()

### Community 36 - "⚡two-factor-setup-modal.blade.php"
Cohesion: 0.50
Nodes (3): confirmTwoFactor, resetVerification, showVerificationIfNecessary

### Community 37 - "SvgLayerImageTest.php"
Cohesion: 0.27
Nodes (9): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), savedSvg() (+1 more)

### Community 38 - "DesignPhotoReader.php"
Cohesion: 0.11
Nodes (5): {closure#14}(), {closure#15}(), {closure#2}(), {closure#4}(), {closure#6}()

### Community 40 - "Closure"
Cohesion: 0.29
Nodes (5): {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}()

### Community 43 - "ExtraLayerCountTest.php"
Cohesion: 0.18
Nodes (7): {closure#1}(), StoreCakeCustomizationRequest, {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), orderLayers()

### Community 55 - "StorefrontTest.php"
Cohesion: 0.32
Nodes (3): addStorefrontCake(), {closure#3}(), {closure#4}()

### Community 80 - "CutFaceFinder"
Cohesion: 0.22
Nodes (3): {closure#1}(), {closure#2}(), CutFaceFinder

### Community 83 - "cutFace"
Cohesion: 0.16
Nodes (11): CakeVariantSlot, {closure#4}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#26}() (+3 more)

### Community 103 - "App\Http\Controllers\Controller"
Cohesion: 0.13
Nodes (3): DashboardController, CakeStudioController, OrderTrackingController

### Community 104 - "PasswordValidationRules"
Cohesion: 0.16
Nodes (4): CreateNewUser, ResetUserPassword, PasswordValidationRules, ProfileValidationRules

### Community 115 - "cake-variants/edit.blade.php"
Cohesion: 0.40
Nodes (4): admin.cake-variants._base, admin.cake-variants._cut-face, admin.cake-variants._realism, admin.cake-variants._publish

### Community 116 - "CakePhotoTest.php"
Cohesion: 0.07
Nodes (15): cakePhotoPng(), {closure#1}(), {closure#19}(), {closure#2}(), {closure#23}(), {closure#27}(), {closure#29}(), {closure#3}() (+7 more)

### Community 119 - "FortifyServiceProvider.php"
Cohesion: 0.06
Nodes (10): EnsureUserIsAdmin, AppServiceProvider, {closure#1}(), {closure#10}(), {closure#8}(), {closure#9}(), FortifyServiceProvider, {closure#1}() (+2 more)

### Community 128 - "App\Models\CakeDesign"
Cohesion: 0.15
Nodes (6): CakeDesignController, {closure#1}(), {closure#2}(), {closure#3}(), {closure#3}(), {closure#3}()

### Community 134 - "DefaultCakePreviewTest.php"
Cohesion: 0.07
Nodes (10): {closure#1}(), CakeDesignSeeder, CakePhotoSeeder, {closure#1}(), CakeSizeSeeder, CakeVariantSeeder, {closure#1}(), CreamFlavorSeeder (+2 more)

### Community 135 - "CakeDesignTest.php"
Cohesion: 0.18
Nodes (9): cartPayload(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#5}(), {closure#7}(), {closure#8}(), {closure#9}() (+1 more)

### Community 146 - "App\Http\Controllers\Admin\CakeVisualController"
Cohesion: 0.22
Nodes (3): ReorderFlavors, CakeVisualController, {closure#1}()

### Community 147 - "PublicUploads"
Cohesion: 0.15
Nodes (6): {closure#1}(), CakeVariantImageController, {closure#1}(), StoreVariantShadingRequest, CakeVariant, PublicUploads

### Community 150 - "completeVariant"
Cohesion: 0.21
Nodes (10): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+2 more)

### Community 154 - "App\Services\PublicUploads"
Cohesion: 0.14
Nodes (4): ApplyCakePhoto, CakePhotoController, FlavorSurfaceController, StoreVariantBaseRequest

### Community 156 - "SvgSanitizer"
Cohesion: 0.13
Nodes (3): {closure#1}(), SaveCakeVariant, SvgSanitizer

### Community 157 - "2026_10_14_140000_add_photos_and_shading_to_cake_variants.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 158 - "App\Http\Controllers\Admin\OrderController"
Cohesion: 0.31
Nodes (4): {closure#1}(), OrderController, Controller, Order

### Community 164 - "createCakeViewer"
Cohesion: 0.24
Nodes (12): createCakeViewer(), dispose(), moveCamera(), placeWriting(), render(), setView(), showFront(), disposeGroup() (+4 more)

### Community 167 - "CakeDesign"
Cohesion: 0.24
Nodes (6): {closure#4}(), CakeDesign, bundledPhotoUpload(), {closure#15}(), {closure#17}(), {closure#4}()

### Community 169 - "CakeStudioVariantPreviewTest.php"
Cohesion: 0.18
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
Cohesion: 0.40
Nodes (6): averageColor(), buildCake(), makeCrumbs(), patternTexture(), sideMaterial(), topMaterial()

### Community 192 - "makeRosettes"
Cohesion: 0.50
Nodes (4): makeRosettes(), rosetteGeometry(), smoothSeam(), WOBBLE

### Community 193 - "topHeight"
Cohesion: 0.50
Nodes (4): makeWriting(), topGeometry(), topHeight(), writingCanvases()

## Knowledge Gaps
- **42 isolated node(s):** `admin.cake-variants._base`, `admin.cake-variants._cut-face`, `admin.cake-variants._realism`, `admin.cake-variants._publish`, `admin.cake-variants._publish` (+37 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 618 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **141 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `Illuminate\Support\Str`, `PasswordValidationRules`, `EmailVerificationTest.php`, `PasswordResetTest.php`, `SecurityTest.php`, `Laravel\Fortify\Features`?**
  _High betweenness centrality (0.062) - this node is a cross-community bridge._
- **Are the 34 inferred relationships involving `completeVariant()` (e.g. with `{closure#1}()` and `{closure#17}()`) actually correct?**
  _`completeVariant()` has 34 INFERRED edges - model-reasoned connections that need verification._
- **What connects `admin.cake-variants._base`, `admin.cake-variants._cut-face`, `admin.cake-variants._realism` to the rest of the system?**
  _42 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `SizeAdminTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.06448202959830866 - nodes in this community are weakly interconnected._
- **Why does `SvgSanitizer` connect `SvgSanitizer` to `App\Models\CakeVariant`, `Closure`, `App\Models\CreamFlavor`, `CakePhotoTest.php`, `CakeVariantAdminTest.php`?**
  _High betweenness centrality (0.027) - this node is a cross-community bridge._
- **Should `CakeVariantRealismTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.12318840579710146 - nodes in this community are weakly interconnected._
- **Why does `DesignPhotoReader` connect `DesignPhotoReader` to `App\Models\CakeDesign`, `App\Services\PublicUploads`, `DesignPhotoReader.php`, `CakeDesignTest.php`?**
  _High betweenness centrality (0.022) - this node is a cross-community bridge._