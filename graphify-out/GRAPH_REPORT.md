# Graph Report - Cake_studio  (2026-12-15)

## Corpus Check
- 257 files · ~109,122 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 22 file(s) not represented in the graph (top: (none) 16, .css 2, .example 1)

## Summary
- 1644 nodes · 3084 edges · 213 communities (58 shown, 155 thin omitted)
- Extraction: 93% EXTRACTED · 7% INFERRED · 0% AMBIGUOUS · INFERRED: 225 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `1ec41edd`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- App\Models\CakeSize
- CakeVariantAdminTest.php
- Illuminate\Database\Eloquent\Model
- CakeVariantRealismTest.php
- package.json
- Illuminate\Support\Str
- Illuminate\Database\Eloquent\Relations\BelongsTo
- CartItem
- .fit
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
- App\Models\CakeVariant
- psr-4
- laravel
- 0001_01_01_000001_create_cache_table.php
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- DesignPhotoReader.php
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
- App\Models\Order
- GdImage
- App\Services\Images\SvgSanitizer
- PublicUploads
- completeVariant
- ⚡profile.blade.php
- Apple Touch Icon (Laravel Logo)
- Site Favicon (favicon.svg)
- regenerateRecoveryCodes
- AppServiceProvider.php
- sidebar.blade.php
- Illuminate\Support\Facades\Route
- simple.blade.php
- Illuminate\Http\RedirectResponse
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
- .delete
- Alerts.php
- CakeDesignTest.php
- PasswordValidationRules
- TopFaceFinder
- App\Services\PublicUploads
- cake-variants/edit.blade.php
- CakePhotoTest.php
- 2026_10_14_120000_add_weight_kg_to_cake_sizes_table.php
- 2026_10_14_130000_create_cake_variants_table.php
- MessageColorTest.php
- UpdateFlavorSurfaceRequest
- sizes/edit.blade.php
- App\Models\CakeVariantSlot
- admin.sizes._fields
- SvgLayerImageTest.php
- 2026_10_06_100909_rename_total_price_to_total_on_orders_table.php
- 2026_10_15_120000_add_base_image_to_cake_variants.php
- DefaultCakePreviewTest.php
- Illuminate\Support\Facades\Schema
- FortifyServiceProvider
- .count
- App\Http\Requests\Admin\UpdateCakeVariantRequest
- App\Services\Images\DesignPhoto\ToppingFinder
- PolishTest.php
- App\Services\Images\LayerStrips
- Illuminate\View\View
- sideMaterial
- Illuminate\Http\Request
- 2026_10_14_110000_add_texture_and_sort_order_to_flavor_tables.php
- 2026_10_25_110000_create_cake_designs_table.php
- createCakeViewer
- 2026_10_25_110100_add_cake_design_to_cake_customizations_table.php
- 2026_10_25_130000_add_toppings_to_cake_designs_table.php
- UpdateCakeDesignFitRequest
- App\Services\SiteSettings
- smoothstep
- 2026_10_07_060906_add_delivery_details_to_orders_table.php
- 2026_10_15_140000_drop_texture_image_from_flavor_tables.php
- CakeStudioVariantPreviewTest.php
- 2026_10_27_100000_add_top_image_to_cake_designs_table.php
- 2026_12_07_100000_add_photo_image_to_cake_customizations_table.php
- 2026_10_01_065018_create_cake_customizations_table.php
- Illuminate\Support\Facades\DB
- buildDesignCake
- .pixel
- topHeight
- bootstrap/app.php
- 2026_10_06_042159_add_order_foreign_key_to_cake_customizations_table.php
- 2026_10_29_100000_add_message_color_to_cake_customizations_table.php
- 2026_10_06_042059_create_orders_table.php
- 2026_10_15_100000_drop_cake_previews_table.php
- buildCake
- 2026_10_28_100000_create_site_settings_table.php
- OrderListTest.php
- Pest.php
- FlavorSurfaceController
- StoreCakeDesignTopPhotoRequest
- PlaceOrderRequest
- 2026_10_25_120000_add_fit_to_cake_designs_table.php
- SiteSettings
- 2026_12_15_100000_add_top_photo_to_cake_designs_table.php
- App\Http\Middleware\EnsureUserIsAdmin
- StoreCakeDesignFramesRequest
- smoothSeam

## God Nodes (most connected - your core abstractions)
1. `CakeDesign` - 37 edges
2. `completeVariant()` - 36 edges
3. `PublicUploads` - 26 edges
4. `User` - 24 edges
5. `CartItem` - 24 edges
6. `CartService` - 24 edges
7. `CakeVariant` - 21 edges
8. `CakeDesignController` - 20 edges
9. `DesignPhotoReader` - 19 edges
10. `SvgSanitizer` - 18 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --references--> `CakeDesign`  [EXTRACTED]
  tests/Feature/Designs/CakeDesignTest.php → app/Models/CakeDesign.php
- `{closure#26}()` --calls--> `CakeVariantSlot`  [INFERRED]
  tests/Feature/CakeShapes/CakePhotoTest.php → app/Models/CakeVariantSlot.php
- `{closure#2}()` --references--> `PublicUploads`  [EXTRACTED]
  routes/console.php → app/Services/PublicUploads.php
- `{closure#1}()` --calls--> `completeVariant()`  [INFERRED]
  tests/Feature/CakeShapes/CakePhotoTest.php → tests/Pest.php
- `{closure#3}()` --calls--> `completeVariant()`  [INFERRED]
  tests/Feature/CakeShapes/CakePhotoTest.php → tests/Pest.php

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **CI Pipeline Setup and Check Flow** — _github_workflows_tests_actions_checkout, _github_workflows_tests_setup_php, _github_workflows_tests_setup_node, _github_workflows_tests_composer_setup, _github_workflows_tests_composer_ci_check [EXTRACTED 1.00]

## Communities (213 total, 155 thin omitted)

### Community 0 - "App\Models\CakeSize"
Cohesion: 0.07
Nodes (9): DeleteCakeSize, CakeSizeController, SaveCakeSizeRequest, CakeSize, {closure#10}(), useSizeInOrder(), addStorefrontCake(), {closure#3}() (+1 more)

### Community 1 - "CakeVariantAdminTest.php"
Cohesion: 0.16
Nodes (12): {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#2}(), {closure#4}() (+4 more)

### Community 2 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.13
Nodes (6): CakeDesignFrame, CakePart, CreamFlavor, FlavorVariantImage, SiteSetting, SpongeFlavor

### Community 4 - "CakeVariantRealismTest.php"
Cohesion: 0.10
Nodes (20): {closure#1}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#2}(), {closure#20}(), {closure#3}() (+12 more)

### Community 5 - "package.json"
Cohesion: 0.05
Nodes (37): dependencies, alpinejs, concurrently, @laravel/passkeys, laravel-vite-plugin, tailwindcss, @tailwindcss/vite, three (+29 more)

### Community 7 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.16
Nodes (3): CakeCustomization, {closure#2}(), CakeCustomizationLayer

### Community 8 - "CartItem"
Cohesion: 0.09
Nodes (14): PriceCakeItem, RecheckCart, PlaceOrder, CartItem, CartController, CartService, {closure#1}(), {closure#2}() (+6 more)

### Community 9 - ".fit"
Cohesion: 0.19
Nodes (3): CakeFitter, Pixels, Silhouette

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

### Community 18 - "⚡security.blade.php"
Cohesion: 0.25
Nodes (7): closeDeleteModal, confirmDelete({{ $passkey[, deletePasskey, disable, $dispatch(, pages, partials.settings-heading

### Community 19 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 20 - "App\Models\CakeVariant"
Cohesion: 0.06
Nodes (18): {closure#1}(), SaveCakeVariant, CakeVariantController, {closure#1}(), {closure#1}(), StoreCakeCustomizationRequest, CakeDrawings, {closure#1}() (+10 more)

### Community 21 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 22 - "laravel"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 26 - "DesignPhotoReader.php"
Cohesion: 0.18
Nodes (6): {closure#2}(), {closure#2}(), TopPainter, {closure#1}(), {closure#2}(), {closure#3}()

### Community 28 - "viewer.js"
Cohesion: 0.05
Nodes (40): create(), AUTO_ROTATE, averageColor(), averages, BUMP, CONTACT_SHADE, CREAM_BULGE, CREAM_H (+32 more)

### Community 36 - "⚡two-factor-setup-modal.blade.php"
Cohesion: 0.50
Nodes (3): confirmTwoFactor, resetVerification, showVerificationIfNecessary

### Community 37 - "App\Models\Order"
Cohesion: 0.15
Nodes (4): {closure#6}(), {closure#7}(), OrderController, Order

### Community 40 - "App\Services\Images\SvgSanitizer"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#1}(), {closure#1}()

### Community 41 - "PublicUploads"
Cohesion: 0.14
Nodes (6): {closure#1}(), {closure#2}(), {closure#1}(), PublicUploads, {closure#2}(), {closure#4}()

### Community 43 - "completeVariant"
Cohesion: 0.17
Nodes (12): {closure#1}(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+4 more)

### Community 52 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.21
Nodes (3): CakeVisualController, {closure#1}(), Logout

### Community 55 - "PhotoCakeTest.php"
Cohesion: 0.13
Nodes (10): {closure#12}(), {closure#13}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+2 more)

### Community 64 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.12
Nodes (4): SaveCakeDesignRequest, SaveFlavorRequest, StoreVariantPhotoRequest, UpdateCakeDesignToppingsRequest

### Community 67 - "Cake3dTest.php"
Cohesion: 0.19
Nodes (6): {closure#2}(), {closure#3}(), {closure#4}(), gray(), savedImage(), sideLitPng()

### Community 80 - "CutFaceFinder"
Cohesion: 0.24
Nodes (3): {closure#1}(), {closure#2}(), CutFaceFinder

### Community 83 - ".delete"
Cohesion: 0.16
Nodes (4): CakeVariantImageController, Controller, StoreVariantShadingRequest, CakeVariant

### Community 104 - "CakeDesignTest.php"
Cohesion: 0.07
Nodes (29): CakeDesignController, {closure#1}(), {closure#3}(), {closure#4}(), CakeDesign, DesignPhotoReader, bundledPhotoUpload(), cartPayload() (+21 more)

### Community 110 - "PasswordValidationRules"
Cohesion: 0.19
Nodes (4): CreateNewUser, ResetUserPassword, PasswordValidationRules, ProfileValidationRules

### Community 113 - "App\Services\PublicUploads"
Cohesion: 0.13
Nodes (7): ApplyCakePhoto, {closure#2}(), {closure#3}(), CakePhotoController, StoreVariantBaseRequest, CakeDesignSeeder, {closure#6}()

### Community 115 - "cake-variants/edit.blade.php"
Cohesion: 0.33
Nodes (4): admin.cake-variants._base, admin.cake-variants._cut-face, admin.cake-variants._publish, admin.cake-variants._realism

### Community 116 - "CakePhotoTest.php"
Cohesion: 0.07
Nodes (22): cakePhotoPng(), {closure#1}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#19}() (+14 more)

### Community 119 - "MessageColorTest.php"
Cohesion: 0.42
Nodes (6): {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), messageCake(), placeMessageOrder()

### Community 122 - "App\Models\CakeVariantSlot"
Cohesion: 0.15
Nodes (4): {closure#3}(), CakeVariantSlot, {closure#4}(), {closure#26}()

### Community 128 - "SvgLayerImageTest.php"
Cohesion: 0.27
Nodes (9): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), savedSvg() (+1 more)

### Community 134 - "DefaultCakePreviewTest.php"
Cohesion: 0.07
Nodes (8): CakePhotoSeeder, {closure#1}(), CakeSizeSeeder, CakeVariantSeeder, {closure#1}(), CreamFlavorSeeder, DatabaseSeeder, SpongeFlavorSeeder

### Community 142 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.15
Nodes (3): {closure#1}(), {closure#1}(), {closure#1}()

### Community 151 - "App\Http\Requests\Admin\UpdateCakeVariantRequest"
Cohesion: 0.23
Nodes (4): {closure#1}(), ReorderFlavorsRequest, {closure#1}(), {closure#2}()

### Community 154 - "App\Services\Images\DesignPhoto\ToppingFinder"
Cohesion: 0.18
Nodes (3): {closure#6}(), {closure#7}(), {closure#12}()

### Community 155 - "PolishTest.php"
Cohesion: 0.18
Nodes (3): {closure#10}(), {closure#3}(), {closure#5}()

### Community 158 - "sideMaterial"
Cohesion: 0.67
Nodes (4): patternTexture(), sharedMap(), sideMaterial(), topMaterial()

### Community 161 - "Illuminate\Http\Request"
Cohesion: 0.16
Nodes (3): {closure#10}(), {closure#8}(), {closure#9}()

### Community 164 - "createCakeViewer"
Cohesion: 0.20
Nodes (15): createCakeViewer(), crossfade(), dispose(), fadeToppings(), moveCamera(), placeWriting(), render(), setView() (+7 more)

### Community 171 - "smoothstep"
Cohesion: 0.29
Nodes (11): creamGeometry(), crumble(), fbm(), mottle(), noise(), rimGeometry(), shadeEdges(), smoothstep() (+3 more)

### Community 175 - "CakeStudioVariantPreviewTest.php"
Cohesion: 0.20
Nodes (3): {closure#4}(), {closure#7}(), {closure#8}()

### Community 180 - "buildDesignCake"
Cohesion: 0.25
Nodes (9): buildDesignCake(), cleanTopTexture(), designAngle(), makeTopping(), modelled(), photoMaterial(), pixelsOf(), stalkGeometry() (+1 more)

### Community 185 - ".pixel"
Cohesion: 0.36
Nodes (3): ToppingCutter, {closure#4}(), ToppingFinder

### Community 186 - "topHeight"
Cohesion: 0.40
Nodes (5): makePhotoTop(), makeWriting(), topGeometry(), topHeight(), writingCanvases()

### Community 187 - "bootstrap/app.php"
Cohesion: 0.32
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 192 - "buildCake"
Cohesion: 0.29
Nodes (12): addStand(), buildCake(), creamShape(), makeCrumbs(), makeRosettes(), occlusionTexture(), rimShape(), shadowTexture() (+4 more)

### Community 195 - "OrderListTest.php"
Cohesion: 0.43
Nodes (4): {closure#2}(), {closure#3}(), {closure#4}(), listedOrder()

### Community 209 - "smoothSeam"
Cohesion: 0.50
Nodes (4): kissGeometry(), rosetteGeometry(), smoothSeam(), swirlGeometry()

## Knowledge Gaps
- **37 isolated node(s):** `admin.sizes._fields`, `admin.cake-variants._base`, `admin.cake-variants._cut-face`, `admin.cake-variants._realism`, `admin.sizes._fields` (+32 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 668 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **155 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `App\Models\User` to `Illuminate\Support\Str`, `EmailVerificationTest.php`, `Laravel\Fortify\Features`, `PasswordValidationRules`, `PasswordResetTest.php`, `AppServiceProvider.php`, `SecurityTest.php`?**
  _High betweenness centrality (0.063) - this node is a cross-community bridge._
- **What connects `admin.sizes._fields`, `admin.cake-variants._base`, `admin.cake-variants._cut-face` to the rest of the system?**
  _37 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `App\Models\CakeSize` be split into smaller, more focused modules?**
  _Cohesion score 0.06707317073170732 - nodes in this community are weakly interconnected._
- **Why does `DesignPhotoReader` connect `CakeDesignTest.php` to `App\Services\Images\DesignPhoto\ToppingFinder`, `.fit`, `App\Services\PublicUploads`, `.count`, `DesignPhotoReader.php`?**
  _High betweenness centrality (0.021) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Model` be split into smaller, more focused modules?**
  _Cohesion score 0.12857142857142856 - nodes in this community are weakly interconnected._
- **Why does `CakeDesign` connect `CakeDesignTest.php` to `Illuminate\Database\Eloquent\Model`, `App\Models\Order`, `DefaultCakePreviewTest.php`, `UpdateCakeDesignFitRequest`, `App\Services\PublicUploads`, `App\Models\CreamFlavor`, `.delete`, `PhotoCakeTest.php`, `DesignPhotoReader.php`, `Illuminate\View\View`?**
  _High betweenness centrality (0.018) - this node is a cross-community bridge._
- **Should `CakeVariantRealismTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.10160427807486631 - nodes in this community are weakly interconnected._