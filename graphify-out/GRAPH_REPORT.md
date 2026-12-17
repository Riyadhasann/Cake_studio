# Graph Report - Cake_studio  (2026-12-17)

## Corpus Check
- 257 files · ~109,420 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 22 file(s) not represented in the graph (top: (none) 16, .css 2, .example 1)

## Summary
- 1626 nodes · 3085 edges · 200 communities (57 shown, 143 thin omitted)
- Extraction: 93% EXTRACTED · 7% INFERRED · 0% AMBIGUOUS · INFERRED: 224 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `2eff4612`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- completeVariant
- CakeVariantAdminTest.php
- ExtraLayerCountTest.php
- CakeVariantRealismTest.php
- package.json
- UserFactory.php
- Illuminate\Database\Eloquent\Relations\BelongsTo
- CartItem
- Order
- scripts
- Illuminate\Database\Schema\Blueprint
- require-dev
- ci Job
- require
- composer.json
- Illuminate\Database\Migrations\Migration
- CreamFlavor
- ⚡security.blade.php
- config
- CakeVariant
- psr-4
- laravel
- 0001_01_01_000001_create_cache_table.php
- SvgSanitizer
- DesignPhotoReader
- User
- viewer.js
- 2026_10_08_050619_add_quantity_to_cake_customizations_table.php
- 2026_10_08_050624_drop_delivery_time_from_orders_table.php
- 2026_10_08_142055_add_is_admin_to_users_table.php
- CakeSize
- 2026_10_11_100000_add_visuals_to_flavor_tables.php
- 2026_10_11_100100_create_cake_customization_layers_table.php
- StorefrontTest.php
- ⚡two-factor-setup-modal.blade.php
- Controller
- SeamlessTexture
- CakeVariantSlot
- Closure
- PublicUploads
- ⚡profile.blade.php
- Apple Touch Icon (Laravel Logo)
- Site Favicon (favicon.svg)
- regenerateRecoveryCodes
- Logout.php
- sidebar.blade.php
- simple.blade.php
- CakeVisualController.php
- ⚡appearance.blade.php
- ⚡delete-user-form.blade.php
- PhotoCakeTest.php
- robots.txt Allow-All Crawl Policy
- Illuminate\Foundation\Http\FormRequest
- Cake3dTest.php
- UpdateLayerImageRequest
- UpdateSiteImageRequest
- CutFaceFinder
- UpdateCakeVariantRequest
- console.php
- EnsureUserIsAdmin.php
- Alerts.php
- CakeDesignTest.php
- OrderListTest.php
- StoreVariantBaseRequest
- FortifyServiceProvider.php
- PlaceOrderRequest
- Illuminate\Http\RedirectResponse
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- cake-variants/edit.blade.php
- CakePhotoTest.php
- cake-variants/index.blade.php
- 2026_10_14_130000_create_cake_variants_table.php
- MessageColorTest.php
- UpdateFlavorSurfaceRequest
- sizes/edit.blade.php
- 2026_10_08_142108_add_status_details_to_orders_table.php
- sizes/index.blade.php
- 2026_10_14_100000_add_is_default_to_flavor_tables.php
- SaveCakeDesignRequest
- 2026_10_14_120000_add_weight_kg_to_cake_sizes_table.php
- 2026_12_15_100000_add_top_photo_to_cake_designs_table.php
- 2026_10_06_100909_rename_total_price_to_total_on_orders_table.php
- 2026_10_15_120000_add_base_image_to_cake_variants.php
- 2026_10_01_065018_create_cake_customizations_table.php
- DefaultCakePreviewTest.php
- 2026_10_06_042059_create_orders_table.php
- 2026_10_15_100000_drop_cake_previews_table.php
- Illuminate\Support\Facades\Schema
- ToppingShapes
- ToppingShapes.php
- AdminControlTest.php
- ReorderFlavorsRequest
- App\Services\Images\DesignPhoto\ToppingFinder
- PolishTest.php
- LayerStrips
- 2026_10_28_100000_create_site_settings_table.php
- sideMaterial
- 2026_10_14_110000_add_texture_and_sort_order_to_flavor_tables.php
- 2026_10_25_110000_create_cake_designs_table.php
- createCakeViewer
- 2026_10_25_110100_add_cake_design_to_cake_customizations_table.php
- 2026_10_25_130000_add_toppings_to_cake_designs_table.php
- smoothstep
- 2026_10_07_060906_add_delivery_details_to_orders_table.php
- 2026_10_15_140000_drop_texture_image_from_flavor_tables.php
- CakeStudioVariantPreviewTest.php
- 2026_10_27_100000_add_top_image_to_cake_designs_table.php
- 2026_12_07_100000_add_photo_image_to_cake_customizations_table.php
- buildDesignCake
- GdImage
- topHeight
- bootstrap/app.php
- 2026_10_06_042159_add_order_foreign_key_to_cake_customizations_table.php
- 2026_10_29_100000_add_message_color_to_cake_customizations_table.php
- buildCake
- Pest.php
- admin.php
- 2026_10_25_120000_add_fit_to_cake_designs_table.php
- SiteSettings
- StoreCakeDesignFramesRequest
- .count
- smoothSeam

## God Nodes (most connected - your core abstractions)
1. `PublicUploads` - 57 edges
2. `CakeVariant` - 55 edges
3. `CakeDesign` - 39 edges
4. `CreamFlavor` - 39 edges
5. `SpongeFlavor` - 39 edges
6. `User` - 38 edges
7. `completeVariant()` - 36 edges
8. `SiteSettings` - 27 edges
9. `Controller` - 27 edges
10. `SvgSanitizer` - 25 edges

## Surprising Connections (you probably didn't know these)
- `{closure#2}()` --references--> `PublicUploads`  [EXTRACTED]
  routes/console.php → app/Services/PublicUploads.php
- `{closure#3}()` --references--> `CakeDesign`  [EXTRACTED]
  tests/Feature/Designs/CakeDesignTest.php → app/Models/CakeDesign.php
- `completeVariant()` --references--> `CakeVariant`  [EXTRACTED]
  tests/Pest.php → app/Models/CakeVariant.php
- `listedOrder()` --references--> `Order`  [EXTRACTED]
  tests/Feature/Admin/OrderListTest.php → app/Models/Order.php
- `{closure#3}()` --calls--> `CakeVariantSlot`  [EXTRACTED]
  tests/Feature/CakeShapes/CakeVariantTest.php → app/Models/CakeVariantSlot.php

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **CI Pipeline Setup and Check Flow** — _github_workflows_tests_actions_checkout, _github_workflows_tests_setup_php, _github_workflows_tests_setup_node, _github_workflows_tests_composer_setup, _github_workflows_tests_composer_ci_check [EXTRACTED 1.00]

## Communities (200 total, 143 thin omitted)

### Community 0 - "completeVariant"
Cohesion: 0.17
Nodes (12): {closure#1}(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+4 more)

### Community 1 - "CakeVariantAdminTest.php"
Cohesion: 0.16
Nodes (12): {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#2}(), {closure#4}() (+4 more)

### Community 3 - "ExtraLayerCountTest.php"
Cohesion: 0.18
Nodes (7): {closure#1}(), StoreCakeCustomizationRequest, {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), orderLayers()

### Community 4 - "CakeVariantRealismTest.php"
Cohesion: 0.10
Nodes (20): {closure#1}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#2}(), {closure#20}(), {closure#3}() (+12 more)

### Community 5 - "package.json"
Cohesion: 0.05
Nodes (37): dependencies, alpinejs, concurrently, @laravel/passkeys, laravel-vite-plugin, tailwindcss, @tailwindcss/vite, three (+29 more)

### Community 7 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.15
Nodes (4): CakeCustomization, {closure#2}(), CakeCustomizationLayer, CakeDesignFrame

### Community 8 - "CartItem"
Cohesion: 0.08
Nodes (14): PriceCakeItem, RecheckCart, PlaceOrder, CartItem, CartController, CartService, {closure#1}(), {closure#2}() (+6 more)

### Community 9 - "Order"
Cohesion: 0.18
Nodes (4): {closure#6}(), {closure#7}(), OrderController, Order

### Community 10 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 11 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.12
Nodes (13): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}() (+5 more)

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

### Community 17 - "CreamFlavor"
Cohesion: 0.18
Nodes (4): FlavorController, SaveFlavorRequest, CreamFlavor, SpongeFlavor

### Community 18 - "⚡security.blade.php"
Cohesion: 0.25
Nodes (7): closeDeleteModal, confirmDelete({{ $passkey[, deletePasskey, disable, $dispatch(, pages, partials.settings-heading

### Community 19 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 20 - "CakeVariant"
Cohesion: 0.17
Nodes (7): {closure#1}(), SaveCakeVariant, CakeVariantController, {closure#1}(), {closure#2}(), CakeVariant, {closure#1}()

### Community 21 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 22 - "laravel"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 25 - "SvgSanitizer"
Cohesion: 0.09
Nodes (8): FlavorVariantImage, CakeDrawings, {closure#2}(), {closure#5}(), {closure#6}(), {closure#7}(), SvgSanitizer, TopFaceFinder

### Community 26 - "DesignPhotoReader"
Cohesion: 0.14
Nodes (6): {closure#2}(), Silhouette, {closure#1}(), {closure#2}(), {closure#3}(), DesignPhotoReader

### Community 28 - "viewer.js"
Cohesion: 0.05
Nodes (41): create(), AUTO_ROTATE, averageColor(), averages, BUMP, CONTACT_SHADE, CREAM_BULGE, CREAM_H (+33 more)

### Community 32 - "CakeSize"
Cohesion: 0.12
Nodes (4): DeleteCakeSize, CakeSize, {closure#10}(), useSizeInOrder()

### Community 35 - "StorefrontTest.php"
Cohesion: 0.32
Nodes (3): addStorefrontCake(), {closure#3}(), {closure#4}()

### Community 36 - "⚡two-factor-setup-modal.blade.php"
Cohesion: 0.50
Nodes (3): confirmTwoFactor, resetVerification, showVerificationIfNecessary

### Community 37 - "Controller"
Cohesion: 0.13
Nodes (6): CakeSizeController, DashboardController, Controller, CakeStudioController, {closure#3}(), OrderTrackingController

### Community 39 - "CakeVariantSlot"
Cohesion: 0.32
Nodes (5): {closure#3}(), CakeVariantSlot, {closure#3}(), {closure#4}(), {closure#26}()

### Community 40 - "Closure"
Cohesion: 0.20
Nodes (6): {closure#1}(), StoreVariantShadingRequest, {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}()

### Community 41 - "PublicUploads"
Cohesion: 0.16
Nodes (6): {closure#1}(), {closure#1}(), PublicUploads, CakeDesignSeeder, CakePhotoSeeder, {closure#1}()

### Community 52 - "CakeVisualController.php"
Cohesion: 0.21
Nodes (4): ReorderFlavors, CakeVisualController, {closure#1}(), CakePart

### Community 55 - "PhotoCakeTest.php"
Cohesion: 0.18
Nodes (10): {closure#12}(), {closure#13}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+2 more)

### Community 64 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.16
Nodes (3): SaveCakeSizeRequest, StoreVariantPhotoRequest, UpdateCakeDesignToppingsRequest

### Community 67 - "Cake3dTest.php"
Cohesion: 0.06
Nodes (15): {closure#2}(), {closure#3}(), {closure#4}(), gray(), savedImage(), sideLitPng(), {closure#2}(), {closure#3}() (+7 more)

### Community 80 - "CutFaceFinder"
Cohesion: 0.24
Nodes (3): {closure#1}(), {closure#2}(), CutFaceFinder

### Community 104 - "CakeDesignTest.php"
Cohesion: 0.06
Nodes (31): CakeDesignController, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), UpdateCakeDesignFitRequest, CakeDesign, {closure#6}() (+23 more)

### Community 105 - "OrderListTest.php"
Cohesion: 0.43
Nodes (4): {closure#2}(), {closure#3}(), {closure#4}(), listedOrder()

### Community 110 - "FortifyServiceProvider.php"
Cohesion: 0.06
Nodes (10): CreateNewUser, ResetUserPassword, PasswordValidationRules, ProfileValidationRules, AppServiceProvider, {closure#1}(), {closure#10}(), {closure#8}() (+2 more)

### Community 113 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.19
Nodes (3): ApplyCakePhoto, CakePhotoController, CakeVariantImageController

### Community 115 - "cake-variants/edit.blade.php"
Cohesion: 0.40
Nodes (4): admin.cake-variants._base, admin.cake-variants._cut-face, admin.cake-variants._realism, admin.cake-variants._publish

### Community 116 - "CakePhotoTest.php"
Cohesion: 0.07
Nodes (21): cakePhotoPng(), {closure#1}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#19}() (+13 more)

### Community 119 - "MessageColorTest.php"
Cohesion: 0.42
Nodes (6): {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), messageCake(), placeMessageOrder()

### Community 134 - "DefaultCakePreviewTest.php"
Cohesion: 0.09
Nodes (6): CakeSizeSeeder, CakeVariantSeeder, {closure#1}(), CreamFlavorSeeder, DatabaseSeeder, SpongeFlavorSeeder

### Community 142 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.15
Nodes (3): {closure#1}(), {closure#1}(), {closure#1}()

### Community 154 - "App\Services\Images\DesignPhoto\ToppingFinder"
Cohesion: 0.16
Nodes (4): ToppingCutter, {closure#4}(), {closure#7}(), ToppingFinder

### Community 155 - "PolishTest.php"
Cohesion: 0.18
Nodes (3): {closure#10}(), {closure#3}(), {closure#5}()

### Community 158 - "sideMaterial"
Cohesion: 0.67
Nodes (4): patternTexture(), sharedMap(), sideMaterial(), topMaterial()

### Community 164 - "createCakeViewer"
Cohesion: 0.22
Nodes (14): createCakeViewer(), crossfade(), dispose(), moveCamera(), placeWriting(), render(), setView(), showFront() (+6 more)

### Community 171 - "smoothstep"
Cohesion: 0.26
Nodes (12): creamGeometry(), fadeToppings(), crumble(), fbm(), mottle(), noise(), rimGeometry(), shadeEdges() (+4 more)

### Community 175 - "CakeStudioVariantPreviewTest.php"
Cohesion: 0.20
Nodes (3): {closure#4}(), {closure#7}(), {closure#8}()

### Community 180 - "buildDesignCake"
Cohesion: 0.25
Nodes (9): buildDesignCake(), cleanTopTexture(), designAngle(), makeTopping(), modelled(), photoMaterial(), pixelsOf(), stalkGeometry() (+1 more)

### Community 186 - "topHeight"
Cohesion: 0.40
Nodes (5): makePhotoTop(), makeWriting(), topGeometry(), topHeight(), writingCanvases()

### Community 187 - "bootstrap/app.php"
Cohesion: 0.32
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 192 - "buildCake"
Cohesion: 0.29
Nodes (12): addStand(), buildCake(), creamShape(), makeCrumbs(), makeRosettes(), occlusionTexture(), rimShape(), shadowTexture() (+4 more)

### Community 206 - ".count"
Cohesion: 0.32
Nodes (3): CakeFitter, Pixels, {closure#29}()

### Community 209 - "smoothSeam"
Cohesion: 0.50
Nodes (4): kissGeometry(), rosetteGeometry(), smoothSeam(), swirlGeometry()

## Knowledge Gaps
- **39 isolated node(s):** `admin.cake-variants._base`, `admin.cake-variants._cut-face`, `admin.cake-variants._realism`, `admin.cake-variants._publish`, `admin.cake-variants._publish` (+34 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 655 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **143 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `CakeVariantAdminTest.php`, `ExtraLayerCountTest.php`, `CakeVariantRealismTest.php`, `UserFactory.php`, `DefaultCakePreviewTest.php`, `AdminControlTest.php`, `PolishTest.php`, `CakeSize`, `DashboardRedirectTest.php`, `PasswordResetTest.php`, `ProfileUpdateTest.php`, `PhotoCakeTest.php`, `Cake3dTest.php`, `EmailVerificationTest.php`, `OrderListTest.php`, `AuthenticationTest.php`, `Laravel\Fortify\Features`, `FortifyServiceProvider.php`, `SecurityTest.php`, `CakePhotoTest.php`?**
  _High betweenness centrality (0.111) - this node is a cross-community bridge._
- **What connects `admin.cake-variants._base`, `admin.cake-variants._cut-face`, `admin.cake-variants._realism` to the rest of the system?**
  _39 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `CakeVariantRealismTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.10160427807486631 - nodes in this community are weakly interconnected._
- **Why does `CakeVariant` connect `CakeVariant` to `Illuminate\Foundation\Http\FormRequest`, `CakeVariantAdminTest.php`, `Illuminate\Database\Eloquent\Model`, `ExtraLayerCountTest.php`, `completeVariant`, `Controller`, `DefaultCakePreviewTest.php`, `Pest.php`, `Closure`, `PublicUploads`, `CakeStudioVariantPreviewTest.php`, `Illuminate\Http\RedirectResponse`, `CakeVisualController.php`, `CakePhotoTest.php`, `SvgSanitizer`, `PolishTest.php`?**
  _High betweenness centrality (0.082) - this node is a cross-community bridge._
- **Should `package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.05110336817653891 - nodes in this community are weakly interconnected._
- **Why does `SpongeFlavor` connect `CreamFlavor` to `Illuminate\Database\Eloquent\Model`, `ExtraLayerCountTest.php`, `CakeVariantRealismTest.php`, `DefaultCakePreviewTest.php`, `CakeVariant`, `AdminControlTest.php`, `SvgSanitizer`, `PolishTest.php`, `CakeSize`, `StorefrontTest.php`, `Controller`, `CakeStudioVariantPreviewTest.php`, `CakeVisualController.php`, `PhotoCakeTest.php`, `Cake3dTest.php`, `admin.php`, `console.php`, `CakePhotoTest.php`, `MessageColorTest.php`?**
  _High betweenness centrality (0.048) - this node is a cross-community bridge._
- **Should `CartItem` be split into smaller, more focused modules?**
  _Cohesion score 0.08080808080808081 - nodes in this community are weakly interconnected._