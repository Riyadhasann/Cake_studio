# Graph Report - Cake_studio  (2026-12-20)

## Corpus Check
- 258 files · ~110,736 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 22 file(s) not represented in the graph (top: (none) 16, .css 2, .example 1)

## Summary
- 1645 nodes · 3134 edges · 200 communities (62 shown, 138 thin omitted)
- Extraction: 92% EXTRACTED · 8% INFERRED · 0% AMBIGUOUS · INFERRED: 237 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `c4144713`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- completeVariant
- Illuminate\Http\RedirectResponse
- SpongeFlavor
- ExtraLayerCountTest.php
- CakeVariantRealismTest.php
- package.json
- Illuminate\Support\Str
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
- DesignPhotoReader.php
- User
- viewer.js
- Controller
- 2026_10_08_050624_drop_delivery_time_from_orders_table.php
- DesignPhotoReader
- SizeAdminTest.php
- 2026_10_11_100000_add_visuals_to_flavor_tables.php
- 2026_10_11_100100_create_cake_customization_layers_table.php
- StorefrontTest.php
- ⚡two-factor-setup-modal.blade.php
- Illuminate\View\View
- GdImage
- CakeVariantSlot
- Closure
- PublicUploads
- ⚡profile.blade.php
- Apple Touch Icon (Laravel Logo)
- Site Favicon (favicon.svg)
- regenerateRecoveryCodes
- Logout.php
- sidebar.blade.php
- .delete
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
- SvgLayerImageTest.php
- Illuminate\Http\Request
- Alerts.php
- CakeDesignTest.php
- OrderListTest.php
- FortifyServiceProvider
- SiteSettingsController
- PasswordValidationRules
- PlaceOrderRequest
- ApplyCakePhoto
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
- Illuminate\Http\UploadedFile
- 2026_10_15_100000_drop_cake_previews_table.php
- Illuminate\Support\Facades\Schema
- AppServiceProvider.php
- ToppingShapes
- ToppingShapes.php
- SaveCakeSizeRequest
- App\Services\Images\DesignPhoto\ToppingFinder
- PolishTest.php
- 0001_01_01_000000_create_users_table.php
- 2026_10_28_100000_create_site_settings_table.php
- sideMaterial
- 0001_01_01_000002_create_jobs_table.php
- 2026_10_14_110000_add_texture_and_sort_order_to_flavor_tables.php
- 2026_10_25_110000_create_cake_designs_table.php
- createCakeViewer
- 2026_10_25_110100_add_cake_design_to_cake_customizations_table.php
- 2026_10_25_130000_add_toppings_to_cake_designs_table.php
- smoothstep
- 2026_10_07_060906_add_delivery_details_to_orders_table.php
- 2026_10_15_140000_drop_texture_image_from_flavor_tables.php
- Illuminate\Support\Facades\Storage
- 2026_10_27_100000_add_top_image_to_cake_designs_table.php
- 2026_10_14_140000_add_photos_and_shading_to_cake_variants.php
- StoreCakeDesignTopPhotoRequest
- UpdateCakeDesignFitRequest
- buildDesignCake
- 2026_10_01_064446_create_cake_sizes_table.php
- topHeight
- bootstrap/app.php
- UpdateCakeDesignToppingsRequest
- 2026_10_29_100000_add_message_color_to_cake_customizations_table.php
- buildCake
- FlavorSurfaceController
- 2026_10_25_120000_add_fit_to_cake_designs_table.php
- SiteSettings
- .count
- smoothSeam

## God Nodes (most connected - your core abstractions)
1. `PublicUploads` - 55 edges
2. `CakeVariant` - 54 edges
3. `CakeDesign` - 42 edges
4. `CreamFlavor` - 38 edges
5. `SpongeFlavor` - 38 edges
6. `User` - 38 edges
7. `completeVariant()` - 36 edges
8. `SiteSettings` - 27 edges
9. `SvgSanitizer` - 25 edges
10. `Controller` - 25 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --references--> `CakeDesign`  [EXTRACTED]
  tests/Feature/Designs/CakeDesignTest.php → app/Models/CakeDesign.php
- `{closure#4}()` --references--> `CakeDesign`  [EXTRACTED]
  tests/Feature/Designs/CakeDesignTest.php → app/Models/CakeDesign.php
- `{closure#5}()` --references_constant--> `CakeDesign`  [EXTRACTED]
  tests/Feature/Designs/CakeDesignTest.php → app/Models/CakeDesign.php
- `designWithPhotos()` --references--> `CakeDesign`  [EXTRACTED]
  tests/Feature/Designs/CakeDesignTest.php → app/Models/CakeDesign.php
- `completeVariant()` --references--> `CakeVariant`  [EXTRACTED]
  tests/Pest.php → app/Models/CakeVariant.php

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **CI Pipeline Setup and Check Flow** — _github_workflows_tests_actions_checkout, _github_workflows_tests_setup_php, _github_workflows_tests_setup_node, _github_workflows_tests_composer_setup, _github_workflows_tests_composer_ci_check [EXTRACTED 1.00]

## Communities (200 total, 138 thin omitted)

### Community 0 - "completeVariant"
Cohesion: 0.10
Nodes (24): {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#2}(), {closure#4}() (+16 more)

### Community 1 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.21
Nodes (4): CakeDesignController, {closure#1}(), {closure#4}(), CakeDesign

### Community 2 - "SpongeFlavor"
Cohesion: 0.12
Nodes (5): CakeStudioController, {closure#3}(), CakePart, SiteSetting, SpongeFlavor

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
Cohesion: 0.18
Nodes (3): CakeCustomization, {closure#2}(), CakeCustomizationLayer

### Community 8 - "CartItem"
Cohesion: 0.08
Nodes (14): PriceCakeItem, RecheckCart, PlaceOrder, CartItem, CartController, CartService, {closure#1}(), {closure#2}() (+6 more)

### Community 9 - "Order"
Cohesion: 0.17
Nodes (4): {closure#6}(), {closure#7}(), OrderController, Order

### Community 10 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 11 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.10
Nodes (14): {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+6 more)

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
Cohesion: 0.12
Nodes (4): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}()

### Community 17 - "CreamFlavor"
Cohesion: 0.26
Nodes (3): FlavorController, SaveFlavorRequest, CreamFlavor

### Community 18 - "⚡security.blade.php"
Cohesion: 0.25
Nodes (7): closeDeleteModal, confirmDelete({{ $passkey[, deletePasskey, disable, $dispatch(, pages, partials.settings-heading

### Community 19 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 20 - "CakeVariant"
Cohesion: 0.13
Nodes (8): {closure#1}(), SaveCakeVariant, CakeVariantController, {closure#1}(), {closure#2}(), {closure#3}(), CakeVariant, {closure#1}()

### Community 21 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 22 - "laravel"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 25 - "SvgSanitizer"
Cohesion: 0.06
Nodes (11): FlavorVariantImage, CakeDrawings, {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#1}() (+3 more)

### Community 26 - "DesignPhotoReader.php"
Cohesion: 0.12
Nodes (7): {closure#2}(), Silhouette, {closure#2}(), TopPainter, {closure#1}(), {closure#2}(), {closure#3}()

### Community 28 - "viewer.js"
Cohesion: 0.05
Nodes (41): create(), AUTO_ROTATE, averageColor(), averages, BUMP, CONTACT_SHADE, CREAM_BULGE, CREAM_H (+33 more)

### Community 29 - "Controller"
Cohesion: 0.18
Nodes (4): DeleteCakeSize, DashboardController, Controller, CakeSize

### Community 31 - "DesignPhotoReader"
Cohesion: 0.18
Nodes (3): {closure#1}(), CakeDesignFrame, DesignPhotoReader

### Community 35 - "StorefrontTest.php"
Cohesion: 0.32
Nodes (3): addStorefrontCake(), {closure#3}(), {closure#4}()

### Community 36 - "⚡two-factor-setup-modal.blade.php"
Cohesion: 0.50
Nodes (3): confirmTwoFactor, resetVerification, showVerificationIfNecessary

### Community 39 - "CakeVariantSlot"
Cohesion: 0.21
Nodes (4): CakeVariantSlot, {closure#4}(), {closure#26}(), TestCase

### Community 40 - "Closure"
Cohesion: 0.27
Nodes (5): {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}()

### Community 41 - "PublicUploads"
Cohesion: 0.13
Nodes (7): {closure#1}(), PublicUploads, CakeDesignSeeder, CakePhotoSeeder, {closure#1}(), {closure#2}(), {closure#4}()

### Community 50 - ".delete"
Cohesion: 0.22
Nodes (3): {closure#2}(), CakeVariantImageController, StoreVariantShadingRequest

### Community 52 - "CakeVisualController.php"
Cohesion: 0.12
Nodes (5): ReorderFlavors, CakeVisualController, {closure#1}(), {closure#1}(), ReorderFlavorsRequest

### Community 55 - "PhotoCakeTest.php"
Cohesion: 0.18
Nodes (10): {closure#12}(), {closure#13}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+2 more)

### Community 67 - "Cake3dTest.php"
Cohesion: 0.19
Nodes (6): {closure#2}(), {closure#3}(), {closure#4}(), gray(), savedImage(), sideLitPng()

### Community 80 - "CutFaceFinder"
Cohesion: 0.24
Nodes (3): {closure#1}(), {closure#2}(), CutFaceFinder

### Community 83 - "SvgLayerImageTest.php"
Cohesion: 0.27
Nodes (9): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), savedSvg() (+1 more)

### Community 91 - "Illuminate\Http\Request"
Cohesion: 0.13
Nodes (4): EnsureUserIsAdmin, {closure#10}(), {closure#8}(), {closure#9}()

### Community 104 - "CakeDesignTest.php"
Cohesion: 0.09
Nodes (27): bundledPhotoUpload(), cartPayload(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}() (+19 more)

### Community 105 - "OrderListTest.php"
Cohesion: 0.43
Nodes (4): {closure#2}(), {closure#3}(), {closure#4}(), listedOrder()

### Community 110 - "PasswordValidationRules"
Cohesion: 0.16
Nodes (4): CreateNewUser, ResetUserPassword, PasswordValidationRules, ProfileValidationRules

### Community 113 - "ApplyCakePhoto"
Cohesion: 0.21
Nodes (3): ApplyCakePhoto, CakePhotoController, StoreVariantBaseRequest

### Community 115 - "cake-variants/edit.blade.php"
Cohesion: 0.40
Nodes (4): admin.cake-variants._base, admin.cake-variants._cut-face, admin.cake-variants._realism, admin.cake-variants._publish

### Community 116 - "CakePhotoTest.php"
Cohesion: 0.07
Nodes (23): cakePhotoPng(), {closure#1}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#19}() (+15 more)

### Community 119 - "MessageColorTest.php"
Cohesion: 0.42
Nodes (6): {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), messageCake(), placeMessageOrder()

### Community 134 - "DefaultCakePreviewTest.php"
Cohesion: 0.09
Nodes (6): CakeSizeSeeder, CakeVariantSeeder, {closure#1}(), CreamFlavorSeeder, DatabaseSeeder, SpongeFlavorSeeder

### Community 142 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.14
Nodes (4): {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}()

### Community 154 - "App\Services\Images\DesignPhoto\ToppingFinder"
Cohesion: 0.16
Nodes (4): ToppingCutter, {closure#4}(), {closure#7}(), ToppingFinder

### Community 155 - "PolishTest.php"
Cohesion: 0.18
Nodes (3): {closure#10}(), {closure#3}(), {closure#5}()

### Community 156 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 158 - "sideMaterial"
Cohesion: 0.67
Nodes (4): patternTexture(), sharedMap(), sideMaterial(), topMaterial()

### Community 161 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 164 - "createCakeViewer"
Cohesion: 0.20
Nodes (15): createCakeViewer(), crossfade(), dispose(), moveCamera(), placeWriting(), render(), setView(), showFront() (+7 more)

### Community 171 - "smoothstep"
Cohesion: 0.26
Nodes (12): creamGeometry(), fadeToppings(), crumble(), fbm(), mottle(), noise(), rimGeometry(), shadeEdges() (+4 more)

### Community 175 - "Illuminate\Support\Facades\Storage"
Cohesion: 0.14
Nodes (3): {closure#4}(), {closure#7}(), {closure#8}()

### Community 177 - "2026_10_14_140000_add_photos_and_shading_to_cake_variants.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 180 - "buildDesignCake"
Cohesion: 0.25
Nodes (9): buildDesignCake(), cleanTopTexture(), designAngle(), makeTopping(), photoMaterial(), pixelsOf(), stalkGeometry(), turnFits() (+1 more)

### Community 186 - "topHeight"
Cohesion: 0.40
Nodes (5): makePhotoTop(), makeWriting(), topGeometry(), topHeight(), writingCanvases()

### Community 187 - "bootstrap/app.php"
Cohesion: 0.32
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 192 - "buildCake"
Cohesion: 0.29
Nodes (12): addStand(), buildCake(), creamShape(), makeCrumbs(), makeRosettes(), occlusionTexture(), rimShape(), shadowTexture() (+4 more)

### Community 209 - "smoothSeam"
Cohesion: 0.50
Nodes (4): kissGeometry(), rosetteGeometry(), smoothSeam(), swirlGeometry()

## Knowledge Gaps
- **39 isolated node(s):** `admin.cake-variants._base`, `admin.cake-variants._cut-face`, `admin.cake-variants._realism`, `admin.cake-variants._publish`, `admin.cake-variants._publish` (+34 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 659 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **138 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `CakeVariant` connect `CakeVariant` to `Illuminate\Foundation\Http\FormRequest`, `completeVariant`, `SpongeFlavor`, `ExtraLayerCountTest.php`, `DefaultCakePreviewTest.php`, `Illuminate\Http\UploadedFile`, `Closure`, `PublicUploads`, `CakeVariantSlot`, `Illuminate\Support\Facades\Storage`, `ApplyCakePhoto`, `.delete`, `CakeVisualController.php`, `CakePhotoTest.php`, `SvgSanitizer`, `PolishTest.php`, `Controller`?**
  _High betweenness centrality (0.083) - this node is a cross-community bridge._
- **What connects `admin.cake-variants._base`, `admin.cake-variants._cut-face`, `admin.cake-variants._realism` to the rest of the system?**
  _39 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `completeVariant` be split into smaller, more focused modules?**
  _Cohesion score 0.09682539682539683 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `completeVariant`, `ExtraLayerCountTest.php`, `CakeVariantRealismTest.php`, `Illuminate\Support\Str`, `DefaultCakePreviewTest.php`, `AdminControlTest.php`, `PolishTest.php`, `SizeAdminTest.php`, `FlavorAdminTest.php`, `DashboardRedirectTest.php`, `PasswordResetTest.php`, `PhotoCakeTest.php`, `Cake3dTest.php`, `EmailVerificationTest.php`, `SvgLayerImageTest.php`, `OrderListTest.php`, `Laravel\Fortify\Features`, `PasswordValidationRules`, `SecurityTest.php`, `CakePhotoTest.php`?**
  _High betweenness centrality (0.079) - this node is a cross-community bridge._
- **Should `SpongeFlavor` be split into smaller, more focused modules?**
  _Cohesion score 0.11904761904761904 - nodes in this community are weakly interconnected._
- **Why does `CreamFlavor` connect `CreamFlavor` to `SpongeFlavor`, `ExtraLayerCountTest.php`, `CakeVariantRealismTest.php`, `DefaultCakePreviewTest.php`, `CakeVariant`, `AdminControlTest.php`, `SvgSanitizer`, `PolishTest.php`, `Controller`, `SizeAdminTest.php`, `StorefrontTest.php`, `FlavorAdminTest.php`, `PublicUploads`, `Illuminate\Support\Facades\Storage`, `CakeVisualController.php`, `PhotoCakeTest.php`, `Cake3dTest.php`, `FlavorSurfaceController`, `SvgLayerImageTest.php`, `CakePhotoTest.php`, `MessageColorTest.php`?**
  _High betweenness centrality (0.056) - this node is a cross-community bridge._
- **Should `CakeVariantRealismTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.10160427807486631 - nodes in this community are weakly interconnected._