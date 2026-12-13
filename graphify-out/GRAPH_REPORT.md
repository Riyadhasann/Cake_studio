# Graph Report - Cake_studio  (2026-12-13)

## Corpus Check
- 253 files · ~100,132 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 22 file(s) not represented in the graph (top: (none) 16, .css 2, .example 1)

## Summary
- 1559 nodes · 2884 edges · 208 communities (59 shown, 149 thin omitted)
- Extraction: 93% EXTRACTED · 7% INFERRED · 0% AMBIGUOUS · INFERRED: 200 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `633ae63b`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- SizeAdminTest.php
- CakeSize
- Illuminate\Database\Eloquent\Builder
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
- completeVariant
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
- Illuminate\Database\Eloquent\Relations\HasMany
- GdImage
- App\Http\Requests\Admin\UpdateCakeVariantRequest
- PublicUploads
- CakeVariantAdminTest.php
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
- Illuminate\View\View
- UpdateLayerImageRequest
- UpdateSiteImageRequest
- CutFaceFinder
- UpdateCakeVariantRequest
- Illuminate\Http\RedirectResponse
- Alerts.php
- CakeDesignTest.php
- PasswordValidationRules
- Pest.php
- StoreVariantBaseRequest
- cake-variants/edit.blade.php
- CakePhotoTest.php
- 2026_10_14_120000_add_weight_kg_to_cake_sizes_table.php
- 2026_10_14_130000_create_cake_variants_table.php
- AppServiceProvider.php
- Illuminate\Http\UploadedFile
- sizes/edit.blade.php
- App\Models\CakeVariantSlot
- sizes/index.blade.php
- FlavorSurfaceController
- 2026_10_06_100909_rename_total_price_to_total_on_orders_table.php
- 2026_10_15_120000_add_base_image_to_cake_variants.php
- DefaultCakePreviewTest.php
- App\Models\CakeDesign
- Illuminate\Support\Facades\Schema
- UpdateFlavorSurfaceRequest
- App\Services\Images\LayerStrips
- Logout.php
- App\Http\Requests\Admin\ReorderFlavorsRequest
- SvgSanitizer
- App\Models\CakeVariant
- CakeDrawings.php
- 2026_10_14_140000_add_photos_and_shading_to_cake_variants.php
- sideMaterial
- FortifyServiceProvider.php
- 2026_10_14_110000_add_texture_and_sort_order_to_flavor_tables.php
- 2026_10_25_110000_create_cake_designs_table.php
- createCakeViewer
- 2026_10_25_110100_add_cake_design_to_cake_customizations_table.php
- 2026_10_25_130000_add_toppings_to_cake_designs_table.php
- Cake3dTest.php
- UpdateCakeDesignFitRequest
- MessageColorTest.php
- smoothstep
- 2026_10_07_060906_add_delivery_details_to_orders_table.php
- 2026_10_15_140000_drop_texture_image_from_flavor_tables.php
- Illuminate\Database\Eloquent\Model
- 2026_10_27_100000_add_top_image_to_cake_designs_table.php
- 2026_12_07_100000_add_photo_image_to_cake_customizations_table.php
- 2026_10_01_065018_create_cake_customizations_table.php
- StorefrontTest.php
- buildDesignCake
- SvgLayerImageTest.php
- topHeight
- PlaceOrderRequest
- 2026_10_06_042159_add_order_foreign_key_to_cake_customizations_table.php
- 2026_10_29_100000_add_message_color_to_cake_customizations_table.php
- 2026_10_06_042059_create_orders_table.php
- 2026_10_15_100000_drop_cake_previews_table.php
- buildCake
- 2026_10_28_100000_create_site_settings_table.php
- App\Actions\Variants\SaveCakeVariant
- admin.php
- PolishTest.php
- CakeStudioVariantPreviewTest.php
- TopFaceFinder
- CakeVisualController.php
- SiteSettings
- App\Services\PublicUploads
- bootstrap/app.php
- App\Http\Middleware\EnsureUserIsAdmin
- StoreVariantShadingRequest

## God Nodes (most connected - your core abstractions)
1. `completeVariant()` - 36 edges
2. `PublicUploads` - 33 edges
3. `CartItem` - 24 edges
4. `CartService` - 24 edges
5. `User` - 24 edges
6. `CakeVariant` - 22 edges
7. `SvgSanitizer` - 20 edges
8. `SiteSettings` - 19 edges
9. `CakeDesignController` - 16 edges
10. `SeamlessTexture` - 14 edges

## Surprising Connections (you probably didn't know these)
- `{closure#26}()` --calls--> `CakeVariantSlot`  [INFERRED]
  tests/Feature/CakeShapes/CakePhotoTest.php → app/Models/CakeVariantSlot.php
- `{closure#2}()` --references--> `PublicUploads`  [EXTRACTED]
  routes/console.php → app/Services/PublicUploads.php
- `{closure#1}()` --calls--> `completeVariant()`  [INFERRED]
  tests/Feature/CakeShapes/CakePhotoTest.php → tests/Pest.php
- `{closure#3}()` --calls--> `completeVariant()`  [INFERRED]
  tests/Feature/CakeShapes/CakePhotoTest.php → tests/Pest.php
- `{closure#10}()` --calls--> `completeVariant()`  [INFERRED]
  tests/Feature/Shop/PolishTest.php → tests/Pest.php

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **CI Pipeline Setup and Check Flow** — _github_workflows_tests_actions_checkout, _github_workflows_tests_setup_php, _github_workflows_tests_setup_node, _github_workflows_tests_composer_setup, _github_workflows_tests_composer_ci_check [EXTRACTED 1.00]

## Communities (208 total, 149 thin omitted)

### Community 1 - "CakeSize"
Cohesion: 0.21
Nodes (4): DeleteCakeSize, CakeSizeController, SaveCakeSizeRequest, CakeSize

### Community 2 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.15
Nodes (4): ReorderFlavors, CreamFlavor, FlavorVariantImage, SpongeFlavor

### Community 4 - "CakeVariantRealismTest.php"
Cohesion: 0.11
Nodes (19): {closure#1}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#2}(), {closure#20}(), {closure#7}() (+11 more)

### Community 5 - "package.json"
Cohesion: 0.05
Nodes (35): dependencies, alpinejs, concurrently, @laravel/passkeys, laravel-vite-plugin, tailwindcss, @tailwindcss/vite, three (+27 more)

### Community 8 - "CartItem"
Cohesion: 0.07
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

### Community 17 - "App\Models\CreamFlavor"
Cohesion: 0.15
Nodes (3): DashboardController, FlavorController, {closure#3}()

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

### Community 26 - "completeVariant"
Cohesion: 0.17
Nodes (12): {closure#1}(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+4 more)

### Community 28 - "viewer.js"
Cohesion: 0.05
Nodes (38): create(), AUTO_ROTATE, averages, BUMP, CONTACT_SHADE, CREAM_BULGE, CREAM_H, CREAM_RIDGE (+30 more)

### Community 36 - "⚡two-factor-setup-modal.blade.php"
Cohesion: 0.50
Nodes (3): confirmTwoFactor, resetVerification, showVerificationIfNecessary

### Community 37 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#2}(), Order

### Community 38 - "GdImage"
Cohesion: 0.07
Nodes (16): CakeFitter, Pixels, {closure#2}(), Silhouette, {closure#2}(), TopPainter, ToppingCutter, {closure#4}() (+8 more)

### Community 40 - "App\Http\Requests\Admin\UpdateCakeVariantRequest"
Cohesion: 0.27
Nodes (5): {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}()

### Community 41 - "PublicUploads"
Cohesion: 0.14
Nodes (4): {closure#1}(), PublicUploads, {closure#2}(), {closure#4}()

### Community 43 - "CakeVariantAdminTest.php"
Cohesion: 0.16
Nodes (12): {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#2}(), {closure#4}() (+4 more)

### Community 55 - "PhotoCakeTest.php"
Cohesion: 0.18
Nodes (10): {closure#12}(), {closure#13}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+2 more)

### Community 64 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.14
Nodes (3): SaveFlavorRequest, StoreCakeDesignFramesRequest, StoreVariantPhotoRequest

### Community 67 - "Illuminate\View\View"
Cohesion: 0.12
Nodes (4): {closure#2}(), OrderController, SiteSettingsController, OrderTrackingController

### Community 80 - "CutFaceFinder"
Cohesion: 0.19
Nodes (4): ApplyCakePhoto, {closure#1}(), {closure#2}(), CutFaceFinder

### Community 83 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.21
Nodes (5): {closure#1}(), CakePhotoController, CakeVariantImageController, Controller, CakeVariant

### Community 104 - "CakeDesignTest.php"
Cohesion: 0.16
Nodes (12): bundledPhotoUpload(), cartPayload(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#17}(), {closure#5}() (+4 more)

### Community 110 - "PasswordValidationRules"
Cohesion: 0.16
Nodes (4): CreateNewUser, ResetUserPassword, PasswordValidationRules, ProfileValidationRules

### Community 115 - "cake-variants/edit.blade.php"
Cohesion: 0.33
Nodes (4): admin.cake-variants._base, admin.cake-variants._cut-face, admin.cake-variants._publish, admin.cake-variants._realism

### Community 116 - "CakePhotoTest.php"
Cohesion: 0.07
Nodes (22): cakePhotoPng(), {closure#1}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#19}() (+14 more)

### Community 119 - "AppServiceProvider.php"
Cohesion: 0.17
Nodes (3): AppServiceProvider, {closure#1}(), FortifyServiceProvider

### Community 120 - "Illuminate\Http\UploadedFile"
Cohesion: 0.17
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#3}()

### Community 122 - "App\Models\CakeVariantSlot"
Cohesion: 0.15
Nodes (4): {closure#3}(), CakeVariantSlot, {closure#4}(), {closure#26}()

### Community 134 - "DefaultCakePreviewTest.php"
Cohesion: 0.08
Nodes (8): CakePhotoSeeder, {closure#1}(), CakeSizeSeeder, CakeVariantSeeder, {closure#1}(), CreamFlavorSeeder, DatabaseSeeder, SpongeFlavorSeeder

### Community 135 - "App\Models\CakeDesign"
Cohesion: 0.17
Nodes (5): CakeDesignController, {closure#4}(), CakeDesign, {closure#3}(), {closure#4}()

### Community 142 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.15
Nodes (3): {closure#1}(), {closure#1}(), {closure#1}()

### Community 155 - "App\Models\CakeVariant"
Cohesion: 0.22
Nodes (4): CakeVariantController, {closure#1}(), {closure#2}(), {closure#1}()

### Community 156 - "CakeDrawings.php"
Cohesion: 0.16
Nodes (5): CakeDrawings, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}()

### Community 157 - "2026_10_14_140000_add_photos_and_shading_to_cake_variants.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 158 - "sideMaterial"
Cohesion: 0.67
Nodes (4): patternTexture(), sharedMap(), sideMaterial(), topMaterial()

### Community 161 - "FortifyServiceProvider.php"
Cohesion: 0.11
Nodes (3): {closure#10}(), {closure#8}(), {closure#9}()

### Community 164 - "createCakeViewer"
Cohesion: 0.22
Nodes (14): createCakeViewer(), crossfade(), dispose(), moveCamera(), placeWriting(), render(), setView(), showFront() (+6 more)

### Community 167 - "Cake3dTest.php"
Cohesion: 0.19
Nodes (6): {closure#2}(), {closure#3}(), {closure#4}(), gray(), savedImage(), sideLitPng()

### Community 169 - "MessageColorTest.php"
Cohesion: 0.42
Nodes (6): {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), messageCake(), placeMessageOrder()

### Community 171 - "smoothstep"
Cohesion: 0.33
Nodes (10): creamGeometry(), crumble(), fbm(), mottle(), noise(), rimGeometry(), shadeEdges(), smoothstep() (+2 more)

### Community 179 - "StorefrontTest.php"
Cohesion: 0.32
Nodes (3): addStorefrontCake(), {closure#3}(), {closure#4}()

### Community 180 - "buildDesignCake"
Cohesion: 0.22
Nodes (10): addStand(), buildDesignCake(), cleanTopTexture(), designAngle(), occlusionTexture(), photoMaterial(), pixelsOf(), shadowTexture() (+2 more)

### Community 185 - "SvgLayerImageTest.php"
Cohesion: 0.27
Nodes (9): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), savedSvg() (+1 more)

### Community 186 - "topHeight"
Cohesion: 0.40
Nodes (5): makePhotoTop(), makeWriting(), topGeometry(), topHeight(), writingCanvases()

### Community 192 - "buildCake"
Cohesion: 0.36
Nodes (10): averageColor(), buildCake(), creamShape(), makeCrumbs(), makeRosettes(), readAverage(), rimShape(), shared() (+2 more)

### Community 197 - "PolishTest.php"
Cohesion: 0.18
Nodes (3): {closure#10}(), {closure#3}(), {closure#5}()

### Community 198 - "CakeStudioVariantPreviewTest.php"
Cohesion: 0.20
Nodes (3): {closure#4}(), {closure#7}(), {closure#8}()

### Community 200 - "CakeVisualController.php"
Cohesion: 0.33
Nodes (3): CakeVisualController, {closure#1}(), CakePart

### Community 204 - "bootstrap/app.php"
Cohesion: 0.32
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

## Knowledge Gaps
- **40 isolated node(s):** `admin.cake-variants._base`, `admin.cake-variants._cut-face`, `admin.cake-variants._realism`, `admin.sizes._fields`, `admin.sizes._fields` (+35 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 639 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **149 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `App\Models\User` to `UserFactory.php`, `EmailVerificationTest.php`, `PasswordResetTest.php`, `Laravel\Fortify\Features`, `PasswordValidationRules`, `SecurityTest.php`?**
  _High betweenness centrality (0.054) - this node is a cross-community bridge._
- **What connects `admin.cake-variants._base`, `admin.cake-variants._cut-face`, `admin.cake-variants._realism` to the rest of the system?**
  _40 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `CakeVariantRealismTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.10606060606060606 - nodes in this community are weakly interconnected._
- **Why does `CartService` connect `CartItem` to `CakeVariantRealismTest.php`?**
  _High betweenness centrality (0.020) - this node is a cross-community bridge._
- **Should `package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.052564102564102565 - nodes in this community are weakly interconnected._
- **Why does `PublicUploads` connect `PublicUploads` to `Illuminate\View\View`, `CakeVisualController.php`, `SiteSettings`, `App\Services\PublicUploads`, `App\Models\CreamFlavor`, `Illuminate\Http\RedirectResponse`, `SvgLayerImageTest.php`, `CakeDrawings.php`?**
  _High betweenness centrality (0.018) - this node is a cross-community bridge._
- **Should `CartItem` be split into smaller, more focused modules?**
  _Cohesion score 0.07401129943502825 - nodes in this community are weakly interconnected._