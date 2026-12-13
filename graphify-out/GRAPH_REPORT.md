# Graph Report - Cake_studio  (2026-12-13)

## Corpus Check
- 250 files · ~100,169 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 22 file(s) not represented in the graph (top: (none) 16, .css 2, .example 1)

## Summary
- 1555 nodes · 2882 edges · 196 communities (52 shown, 144 thin omitted)
- Extraction: 93% EXTRACTED · 7% INFERRED · 0% AMBIGUOUS · INFERRED: 200 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `1b6f4f74`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- SizeAdminTest.php
- CakeSize
- Illuminate\Database\Eloquent\Model
- CakeVariantRealismTest.php
- package.json
- UserFactory.php
- Illuminate\Database\Eloquent\Relations\BelongsTo
- CartItem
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
- ExtraLayerCountTest.php
- psr-4
- laravel
- 0001_01_01_000001_create_cache_table.php
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- App\Services\PublicUploads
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
- App\Http\Controllers\Controller
- .count
- App\Http\Requests\Admin\UpdateCakeVariantRequest
- PublicUploads
- completeVariant
- ⚡profile.blade.php
- Apple Touch Icon (Laravel Logo)
- Site Favicon (favicon.svg)
- regenerateRecoveryCodes
- ProfileValidationRules
- sidebar.blade.php
- App\Models\CakeVariant
- simple.blade.php
- CakeVisualController.php
- ⚡appearance.blade.php
- ⚡delete-user-form.blade.php
- Illuminate\Http\UploadedFile
- robots.txt Allow-All Crawl Policy
- Illuminate\Foundation\Http\FormRequest
- CakeStudioController.php
- UpdateLayerImageRequest
- UpdateSiteImageRequest
- CutFaceFinder
- UpdateCakeVariantRequest
- Illuminate\Http\RedirectResponse
- Alerts.php
- CakeDesignTest.php
- Laravel\Fortify\Features
- PasswordValidationRules
- TopFaceFinder
- ApplyCakePhoto.php
- cake-variants/edit.blade.php
- CakePhotoTest.php
- 2026_10_14_120000_add_weight_kg_to_cake_sizes_table.php
- 2026_10_14_130000_create_cake_variants_table.php
- MessageColorTest.php
- UpdateFlavorSurfaceRequest
- sizes/edit.blade.php
- App\Models\CakeVariantSlot
- sizes/index.blade.php
- 2026_10_06_100909_rename_total_price_to_total_on_orders_table.php
- 2026_10_15_120000_add_base_image_to_cake_variants.php
- DefaultCakePreviewTest.php
- App\Models\CakeDesign
- Illuminate\Support\Facades\Schema
- Logout.php
- App\Http\Requests\Admin\ReorderFlavorsRequest
- SvgSanitizer
- CakeVariantController
- App\Services\Images\LayerStrips
- 2026_10_14_140000_add_photos_and_shading_to_cake_variants.php
- sideMaterial
- FortifyServiceProvider.php
- 2026_10_14_110000_add_texture_and_sort_order_to_flavor_tables.php
- 2026_10_25_110000_create_cake_designs_table.php
- createCakeViewer
- 2026_10_25_110100_add_cake_design_to_cake_customizations_table.php
- 2026_10_25_130000_add_toppings_to_cake_designs_table.php
- UpdateCakeDesignFitRequest
- smoothstep
- 2026_10_07_060906_add_delivery_details_to_orders_table.php
- 2026_10_15_140000_drop_texture_image_from_flavor_tables.php
- .destroyFrame
- 2026_10_27_100000_add_top_image_to_cake_designs_table.php
- 2026_12_07_100000_add_photo_image_to_cake_customizations_table.php
- 2026_10_01_065018_create_cake_customizations_table.php
- StorefrontTest.php
- buildDesignCake
- topHeight
- 2026_10_06_042159_add_order_foreign_key_to_cake_customizations_table.php
- 2026_10_29_100000_add_message_color_to_cake_customizations_table.php
- 2026_10_06_042059_create_orders_table.php
- 2026_10_15_100000_drop_cake_previews_table.php
- buildCake
- 2026_10_28_100000_create_site_settings_table.php
- App\Actions\Variants\SaveCakeVariant
- SiteSettings

## God Nodes (most connected - your core abstractions)
1. `completeVariant()` - 36 edges
2. `PublicUploads` - 28 edges
3. `User` - 24 edges
4. `CartItem` - 24 edges
5. `CartService` - 24 edges
6. `CakeVariant` - 22 edges
7. `SiteSettings` - 20 edges
8. `SvgSanitizer` - 20 edges
9. `CakeDesignController` - 16 edges
10. `SeamlessTexture` - 14 edges

## Surprising Connections (you probably didn't know these)
- `{closure#2}()` --references--> `PublicUploads`  [EXTRACTED]
  routes/console.php → app/Services/PublicUploads.php
- `{closure#26}()` --calls--> `CakeVariantSlot`  [INFERRED]
  tests/Feature/CakeShapes/CakePhotoTest.php → app/Models/CakeVariantSlot.php
- `{closure#1}()` --calls--> `completeVariant()`  [INFERRED]
  tests/Feature/CakeShapes/CakePhotoTest.php → tests/Pest.php
- `{closure#3}()` --calls--> `completeVariant()`  [INFERRED]
  tests/Feature/CakeShapes/CakePhotoTest.php → tests/Pest.php
- `{closure#4}()` --calls--> `completeVariant()`  [INFERRED]
  tests/Feature/CakeShapes/ExtraLayerCountTest.php → tests/Pest.php

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **CI Pipeline Setup and Check Flow** — _github_workflows_tests_actions_checkout, _github_workflows_tests_setup_php, _github_workflows_tests_setup_node, _github_workflows_tests_composer_setup, _github_workflows_tests_composer_ci_check [EXTRACTED 1.00]

## Communities (196 total, 144 thin omitted)

### Community 1 - "CakeSize"
Cohesion: 0.21
Nodes (4): DeleteCakeSize, CakeSizeController, SaveCakeSizeRequest, CakeSize

### Community 2 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.11
Nodes (6): CakePart, CreamFlavor, FlavorVariantImage, SiteSetting, SpongeFlavor, {closure#2}()

### Community 4 - "CakeVariantRealismTest.php"
Cohesion: 0.11
Nodes (19): {closure#1}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#2}(), {closure#20}(), {closure#7}() (+11 more)

### Community 5 - "package.json"
Cohesion: 0.05
Nodes (35): dependencies, alpinejs, concurrently, @laravel/passkeys, laravel-vite-plugin, tailwindcss, @tailwindcss/vite, three (+27 more)

### Community 7 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.16
Nodes (3): CakeCustomization, {closure#2}(), CakeCustomizationLayer

### Community 8 - "CartItem"
Cohesion: 0.06
Nodes (14): PriceCakeItem, RecheckCart, PlaceOrder, CartItem, CartController, CartService, {closure#1}(), {closure#2}() (+6 more)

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

### Community 20 - "ExtraLayerCountTest.php"
Cohesion: 0.18
Nodes (7): {closure#1}(), StoreCakeCustomizationRequest, {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), orderLayers()

### Community 21 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 22 - "laravel"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 26 - "App\Services\PublicUploads"
Cohesion: 0.18
Nodes (10): {closure#2}(), CakeFitter, Silhouette, TopPainter, ToppingFinder, {closure#1}(), DesignPhotoReader, CakeDesignSeeder (+2 more)

### Community 28 - "viewer.js"
Cohesion: 0.05
Nodes (38): create(), AUTO_ROTATE, averages, BUMP, CONTACT_SHADE, CREAM_BULGE, CREAM_H, CREAM_RIDGE (+30 more)

### Community 36 - "⚡two-factor-setup-modal.blade.php"
Cohesion: 0.50
Nodes (3): confirmTwoFactor, resetVerification, showVerificationIfNecessary

### Community 37 - "App\Http\Controllers\Controller"
Cohesion: 0.11
Nodes (5): DashboardController, {closure#1}(), OrderController, OrderTrackingController, Order

### Community 38 - ".count"
Cohesion: 0.06
Nodes (10): FlavorSurfaceController, Pixels, {closure#2}(), {closure#2}(), ToppingCutter, {closure#4}(), {closure#6}(), {closure#7}() (+2 more)

### Community 40 - "App\Http\Requests\Admin\UpdateCakeVariantRequest"
Cohesion: 0.20
Nodes (6): EnsureUserIsAdmin, {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}()

### Community 41 - "PublicUploads"
Cohesion: 0.20
Nodes (6): {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), PublicUploads, {closure#4}()

### Community 43 - "completeVariant"
Cohesion: 0.05
Nodes (30): {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#2}(), {closure#4}() (+22 more)

### Community 50 - "App\Models\CakeVariant"
Cohesion: 0.23
Nodes (6): CakeStudioController, CakeDrawings, {closure#1}(), {closure#2}(), {closure#6}(), {closure#7}()

### Community 52 - "CakeVisualController.php"
Cohesion: 0.21
Nodes (3): ReorderFlavors, CakeVisualController, {closure#1}()

### Community 55 - "Illuminate\Http\UploadedFile"
Cohesion: 0.06
Nodes (28): {closure#3}(), {closure#6}(), {closure#3}(), {closure#2}(), {closure#3}(), {closure#4}(), gray(), savedImage() (+20 more)

### Community 64 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.14
Nodes (3): StoreCakeDesignFramesRequest, StoreVariantPhotoRequest, PlaceOrderRequest

### Community 67 - "CakeStudioController.php"
Cohesion: 0.17
Nodes (3): {closure#3}(), {closure#4}(), CakeDesign

### Community 80 - "CutFaceFinder"
Cohesion: 0.24
Nodes (3): {closure#1}(), {closure#2}(), CutFaceFinder

### Community 83 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.20
Nodes (4): CakeVariantImageController, Controller, StoreVariantShadingRequest, CakeVariant

### Community 104 - "CakeDesignTest.php"
Cohesion: 0.16
Nodes (12): bundledPhotoUpload(), cartPayload(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#17}(), {closure#5}() (+4 more)

### Community 110 - "PasswordValidationRules"
Cohesion: 0.24
Nodes (3): CreateNewUser, ResetUserPassword, PasswordValidationRules

### Community 113 - "ApplyCakePhoto.php"
Cohesion: 0.20
Nodes (3): ApplyCakePhoto, CakePhotoController, StoreVariantBaseRequest

### Community 115 - "cake-variants/edit.blade.php"
Cohesion: 0.33
Nodes (4): admin.cake-variants._base, admin.cake-variants._cut-face, admin.cake-variants._publish, admin.cake-variants._realism

### Community 116 - "CakePhotoTest.php"
Cohesion: 0.06
Nodes (25): CakeVariantSlot, {closure#4}(), cakePhotoPng(), {closure#1}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#17}() (+17 more)

### Community 119 - "MessageColorTest.php"
Cohesion: 0.42
Nodes (6): {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), messageCake(), placeMessageOrder()

### Community 122 - "App\Models\CakeVariantSlot"
Cohesion: 0.12
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#3}()

### Community 134 - "DefaultCakePreviewTest.php"
Cohesion: 0.09
Nodes (6): CakeSizeSeeder, CakeVariantSeeder, {closure#1}(), CreamFlavorSeeder, DatabaseSeeder, SpongeFlavorSeeder

### Community 135 - "App\Models\CakeDesign"
Cohesion: 0.23
Nodes (4): CakeDesignController, {closure#1}(), {closure#3}(), {closure#4}()

### Community 142 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.15
Nodes (3): {closure#1}(), {closure#1}(), {closure#1}()

### Community 157 - "2026_10_14_140000_add_photos_and_shading_to_cake_variants.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 158 - "sideMaterial"
Cohesion: 0.67
Nodes (4): patternTexture(), sharedMap(), sideMaterial(), topMaterial()

### Community 161 - "FortifyServiceProvider.php"
Cohesion: 0.07
Nodes (9): AppServiceProvider, {closure#1}(), {closure#10}(), {closure#8}(), {closure#9}(), FortifyServiceProvider, {closure#1}(), {closure#2}() (+1 more)

### Community 164 - "createCakeViewer"
Cohesion: 0.22
Nodes (14): createCakeViewer(), crossfade(), dispose(), moveCamera(), placeWriting(), render(), setView(), showFront() (+6 more)

### Community 171 - "smoothstep"
Cohesion: 0.33
Nodes (10): creamGeometry(), crumble(), fbm(), mottle(), noise(), rimGeometry(), shadeEdges(), smoothstep() (+2 more)

### Community 179 - "StorefrontTest.php"
Cohesion: 0.32
Nodes (3): addStorefrontCake(), {closure#3}(), {closure#4}()

### Community 180 - "buildDesignCake"
Cohesion: 0.22
Nodes (10): addStand(), buildDesignCake(), cleanTopTexture(), designAngle(), occlusionTexture(), photoMaterial(), pixelsOf(), shadowTexture() (+2 more)

### Community 186 - "topHeight"
Cohesion: 0.40
Nodes (5): makePhotoTop(), makeWriting(), topGeometry(), topHeight(), writingCanvases()

### Community 192 - "buildCake"
Cohesion: 0.36
Nodes (10): averageColor(), buildCake(), creamShape(), makeCrumbs(), makeRosettes(), readAverage(), rimShape(), shared() (+2 more)

## Knowledge Gaps
- **37 isolated node(s):** `admin.cake-variants._base`, `admin.cake-variants._cut-face`, `admin.cake-variants._realism`, `admin.sizes._fields`, `admin.sizes._fields` (+32 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 634 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **144 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `App\Models\User` to `UserFactory.php`, `EmailVerificationTest.php`, `PasswordResetTest.php`, `PasswordValidationRules`, `Laravel\Fortify\Features`, `ProfileValidationRules`, `AuthenticationTest.php`, `SecurityTest.php`?**
  _High betweenness centrality (0.049) - this node is a cross-community bridge._
- **What connects `admin.cake-variants._base`, `admin.cake-variants._cut-face`, `admin.cake-variants._realism` to the rest of the system?**
  _37 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Illuminate\Database\Eloquent\Model` be split into smaller, more focused modules?**
  _Cohesion score 0.1067193675889328 - nodes in this community are weakly interconnected._
- **Why does `TopFaceFinder` connect `TopFaceFinder` to `App\Models\CakeVariant`, `Illuminate\Http\UploadedFile`, `App\Services\Images\SvgSanitizer`?**
  _High betweenness centrality (0.030) - this node is a cross-community bridge._
- **Should `CakeVariantRealismTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.10606060606060606 - nodes in this community are weakly interconnected._
- **Why does `PublicUploads` connect `PublicUploads` to `Illuminate\Database\Eloquent\Model`, `App\Http\Controllers\Controller`, `ApplyCakePhoto.php`, `App\Models\CreamFlavor`, `Illuminate\Http\RedirectResponse`, `CakeVisualController.php`, `App\Models\CakeVariant`, `App\Services\Images\SvgSanitizer`, `Illuminate\Http\UploadedFile`, `App\Services\PublicUploads`?**
  _High betweenness centrality (0.020) - this node is a cross-community bridge._
- **Should `package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.052564102564102565 - nodes in this community are weakly interconnected._