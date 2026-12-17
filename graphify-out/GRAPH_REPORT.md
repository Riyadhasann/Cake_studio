# Graph Report - Cake_studio  (2026-12-17)

## Corpus Check
- 257 files · ~109,421 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 22 file(s) not represented in the graph (top: (none) 16, .css 2, .example 1)

## Summary
- 1626 nodes · 3085 edges · 199 communities (56 shown, 143 thin omitted)
- Extraction: 93% EXTRACTED · 7% INFERRED · 0% AMBIGUOUS · INFERRED: 224 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `0f4e5c5d`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- CakeSize
- completeVariant
- ExtraLayerCountTest.php
- CakeVariantRealismTest.php
- package.json
- UserFactory.php
- Illuminate\Database\Eloquent\Relations\BelongsTo
- CartItem
- .find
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
- SizeAdminTest.php
- 2026_10_11_100000_add_visuals_to_flavor_tables.php
- 2026_10_11_100100_create_cake_customization_layers_table.php
- StorefrontTest.php
- ⚡two-factor-setup-modal.blade.php
- Illuminate\Http\RedirectResponse
- GdImage
- CakeVariantSlot
- Closure
- PublicUploads
- CakeStudioController.php
- ⚡profile.blade.php
- Apple Touch Icon (Laravel Logo)
- Site Favicon (favicon.svg)
- regenerateRecoveryCodes
- Logout.php
- sidebar.blade.php
- Illuminate\Database\Eloquent\Model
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
- Alerts.php
- CakeDesignTest.php
- OrderListTest.php
- StoreVariantBaseRequest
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
- SvgLayerImageTest.php
- 2026_10_14_120000_add_weight_kg_to_cake_sizes_table.php
- 2026_12_15_100000_add_top_photo_to_cake_designs_table.php
- 2026_10_06_100909_rename_total_price_to_total_on_orders_table.php
- 2026_10_15_120000_add_base_image_to_cake_variants.php
- 2026_10_01_065018_create_cake_customizations_table.php
- DefaultCakePreviewTest.php
- 2026_10_06_042059_create_orders_table.php
- 2026_10_15_100000_drop_cake_previews_table.php
- Illuminate\Support\Facades\Schema
- AppServiceProvider.php
- .count
- ReorderFlavorsRequest
- ToppingFinder.php
- PolishTest.php
- LayerStrips
- 2026_10_28_100000_create_site_settings_table.php
- sideMaterial
- FortifyServiceProvider.php
- 2026_10_14_110000_add_texture_and_sort_order_to_flavor_tables.php
- 2026_10_25_110000_create_cake_designs_table.php
- createCakeViewer
- 2026_10_25_110100_add_cake_design_to_cake_customizations_table.php
- 2026_10_25_130000_add_toppings_to_cake_designs_table.php
- TopPainter.php
- smoothstep
- 2026_10_07_060906_add_delivery_details_to_orders_table.php
- 2026_10_15_140000_drop_texture_image_from_flavor_tables.php
- Illuminate\Support\Facades\Storage
- 2026_10_27_100000_add_top_image_to_cake_designs_table.php
- 2026_12_07_100000_add_photo_image_to_cake_customizations_table.php
- buildDesignCake
- Pixels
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
- .fit
- smoothSeam

## God Nodes (most connected - your core abstractions)
1. `PublicUploads` - 63 edges
2. `CakeVariant` - 55 edges
3. `CreamFlavor` - 40 edges
4. `SpongeFlavor` - 40 edges
5. `CakeDesign` - 39 edges
6. `User` - 39 edges
7. `completeVariant()` - 36 edges
8. `Controller` - 29 edges
9. `SiteSettings` - 27 edges
10. `CakeSize` - 25 edges

## Surprising Connections (you probably didn't know these)
- `{closure#2}()` --references--> `PublicUploads`  [EXTRACTED]
  routes/console.php → app/Services/PublicUploads.php
- `{closure#3}()` --references--> `CakeDesign`  [EXTRACTED]
  tests/Feature/Designs/CakeDesignTest.php → app/Models/CakeDesign.php
- `useSizeInOrder()` --references--> `CakeSize`  [EXTRACTED]
  tests/Feature/Admin/SizeAdminTest.php → app/Models/CakeSize.php
- `completeVariant()` --references--> `CakeVariant`  [EXTRACTED]
  tests/Pest.php → app/Models/CakeVariant.php
- `listedOrder()` --references--> `Order`  [EXTRACTED]
  tests/Feature/Admin/OrderListTest.php → app/Models/Order.php

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **CI Pipeline Setup and Check Flow** — _github_workflows_tests_actions_checkout, _github_workflows_tests_setup_php, _github_workflows_tests_setup_node, _github_workflows_tests_composer_setup, _github_workflows_tests_composer_ci_check [EXTRACTED 1.00]

## Communities (199 total, 143 thin omitted)

### Community 1 - "completeVariant"
Cohesion: 0.09
Nodes (25): {closure#1}(), {closure#3}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+17 more)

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
Cohesion: 0.17
Nodes (4): FlavorController, SaveFlavorRequest, CreamFlavor, SpongeFlavor

### Community 18 - "⚡security.blade.php"
Cohesion: 0.25
Nodes (7): closeDeleteModal, confirmDelete({{ $passkey[, deletePasskey, disable, $dispatch(, pages, partials.settings-heading

### Community 19 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 20 - "CakeVariant"
Cohesion: 0.12
Nodes (8): {closure#1}(), SaveCakeVariant, CakeVariantController, {closure#1}(), {closure#2}(), CakeVariantImageController, CakeVariant, {closure#1}()

### Community 21 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 22 - "laravel"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 26 - "DesignPhotoReader"
Cohesion: 0.21
Nodes (7): TopPainter, ToppingCutter, ToppingFinder, {closure#1}(), {closure#2}(), {closure#3}(), DesignPhotoReader

### Community 28 - "viewer.js"
Cohesion: 0.05
Nodes (41): create(), AUTO_ROTATE, averageColor(), averages, BUMP, CONTACT_SHADE, CREAM_BULGE, CREAM_H (+33 more)

### Community 35 - "StorefrontTest.php"
Cohesion: 0.32
Nodes (3): addStorefrontCake(), {closure#3}(), {closure#4}()

### Community 36 - "⚡two-factor-setup-modal.blade.php"
Cohesion: 0.50
Nodes (3): confirmTwoFactor, resetVerification, showVerificationIfNecessary

### Community 37 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.10
Nodes (9): CakeSizeController, DashboardController, {closure#6}(), {closure#7}(), OrderController, SiteSettingsController, Controller, OrderTrackingController (+1 more)

### Community 39 - "CakeVariantSlot"
Cohesion: 0.28
Nodes (6): {closure#3}(), CakeVariantSlot, {closure#3}(), {closure#4}(), {closure#26}(), {closure#3}()

### Community 40 - "Closure"
Cohesion: 0.16
Nodes (7): EnsureUserIsAdmin, {closure#1}(), StoreVariantShadingRequest, {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}()

### Community 41 - "PublicUploads"
Cohesion: 0.18
Nodes (5): {closure#1}(), {closure#1}(), PublicUploads, CakePhotoSeeder, {closure#1}()

### Community 43 - "CakeStudioController.php"
Cohesion: 0.17
Nodes (4): CakeStudioController, {closure#3}(), CakeDrawings, {closure#2}()

### Community 50 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.18
Nodes (5): CakeDesignFrame, FlavorVariantImage, SiteSetting, {closure#6}(), {closure#7}()

### Community 52 - "CakeVisualController.php"
Cohesion: 0.21
Nodes (4): ReorderFlavors, CakeVisualController, {closure#1}(), CakePart

### Community 55 - "PhotoCakeTest.php"
Cohesion: 0.10
Nodes (12): {closure#5}(), TopFaceFinder, {closure#12}(), {closure#13}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+4 more)

### Community 64 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.12
Nodes (4): SaveCakeSizeRequest, StoreCakeDesignTopPhotoRequest, StoreVariantPhotoRequest, UpdateCakeDesignToppingsRequest

### Community 67 - "Cake3dTest.php"
Cohesion: 0.19
Nodes (6): {closure#2}(), {closure#3}(), {closure#4}(), gray(), savedImage(), sideLitPng()

### Community 80 - "CutFaceFinder"
Cohesion: 0.24
Nodes (3): {closure#1}(), {closure#2}(), CutFaceFinder

### Community 104 - "CakeDesignTest.php"
Cohesion: 0.06
Nodes (32): CakeDesignController, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), SaveCakeDesignRequest, UpdateCakeDesignFitRequest, CakeDesign (+24 more)

### Community 105 - "OrderListTest.php"
Cohesion: 0.43
Nodes (4): {closure#2}(), {closure#3}(), {closure#4}(), listedOrder()

### Community 110 - "PasswordValidationRules"
Cohesion: 0.16
Nodes (4): CreateNewUser, ResetUserPassword, PasswordValidationRules, ProfileValidationRules

### Community 115 - "cake-variants/edit.blade.php"
Cohesion: 0.40
Nodes (4): admin.cake-variants._base, admin.cake-variants._cut-face, admin.cake-variants._realism, admin.cake-variants._publish

### Community 116 - "CakePhotoTest.php"
Cohesion: 0.07
Nodes (20): cakePhotoPng(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#19}(), {closure#2}() (+12 more)

### Community 119 - "MessageColorTest.php"
Cohesion: 0.42
Nodes (6): {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), messageCake(), placeMessageOrder()

### Community 128 - "SvgLayerImageTest.php"
Cohesion: 0.27
Nodes (9): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), savedSvg() (+1 more)

### Community 134 - "DefaultCakePreviewTest.php"
Cohesion: 0.08
Nodes (7): CakeDesignSeeder, CakeSizeSeeder, CakeVariantSeeder, {closure#1}(), CreamFlavorSeeder, DatabaseSeeder, SpongeFlavorSeeder

### Community 142 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.15
Nodes (3): {closure#1}(), {closure#1}(), {closure#1}()

### Community 145 - "AppServiceProvider.php"
Cohesion: 0.17
Nodes (3): AppServiceProvider, {closure#1}(), FortifyServiceProvider

### Community 155 - "PolishTest.php"
Cohesion: 0.18
Nodes (3): {closure#10}(), {closure#3}(), {closure#5}()

### Community 158 - "sideMaterial"
Cohesion: 0.67
Nodes (4): patternTexture(), sharedMap(), sideMaterial(), topMaterial()

### Community 161 - "FortifyServiceProvider.php"
Cohesion: 0.11
Nodes (3): {closure#10}(), {closure#8}(), {closure#9}()

### Community 164 - "createCakeViewer"
Cohesion: 0.22
Nodes (14): createCakeViewer(), crossfade(), dispose(), moveCamera(), placeWriting(), render(), setView(), showFront() (+6 more)

### Community 171 - "smoothstep"
Cohesion: 0.26
Nodes (12): creamGeometry(), fadeToppings(), crumble(), fbm(), mottle(), noise(), rimGeometry(), shadeEdges() (+4 more)

### Community 175 - "Illuminate\Support\Facades\Storage"
Cohesion: 0.15
Nodes (3): {closure#4}(), {closure#7}(), {closure#8}()

### Community 180 - "buildDesignCake"
Cohesion: 0.25
Nodes (9): buildDesignCake(), cleanTopTexture(), designAngle(), makeTopping(), modelled(), photoMaterial(), pixelsOf(), stalkGeometry() (+1 more)

### Community 185 - "Pixels"
Cohesion: 0.18
Nodes (4): Pixels, {closure#4}(), {closure#6}(), {closure#12}()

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
- **39 isolated node(s):** `concurrently`, `tailwindcss`, `vite`, `@laravel/multiplex`, `@rollup/rollup-linux-x64-gnu` (+34 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 656 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **143 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `SvgLayerImageTest.php`, `completeVariant`, `ExtraLayerCountTest.php`, `CakeVariantRealismTest.php`, `UserFactory.php`, `DefaultCakePreviewTest.php`, `AdminControlTest.php`, `PolishTest.php`, `SizeAdminTest.php`, `PhotoCakeTest.php`, `Cake3dTest.php`, `EmailVerificationTest.php`, `FlavorAdminTest.php`, `CakeDesignTest.php`, `OrderListTest.php`, `AuthenticationTest.php`, `PasswordResetTest.php`, `PasswordValidationRules`, `SecurityTest.php`, `CakePhotoTest.php`?**
  _High betweenness centrality (0.146) - this node is a cross-community bridge._
- **What connects `concurrently`, `tailwindcss`, `vite` to the rest of the system?**
  _39 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `completeVariant` be split into smaller, more focused modules?**
  _Cohesion score 0.0915915915915916 - nodes in this community are weakly interconnected._
- **Why does `PublicUploads` connect `PublicUploads` to `SvgLayerImageTest.php`, `CakeVariantRealismTest.php`, `Illuminate\Http\RedirectResponse`, `admin.php`, `DefaultCakePreviewTest.php`, `CakeDesignTest.php`, `SiteSettings`, `CartItem`, `CakeStudioController.php`, `Illuminate\Support\Facades\Storage`, `ApplyCakePhoto`, `CreamFlavor`, `console.php`, `CakeVariant`, `CakeVisualController.php`, `PhotoCakeTest.php`, `DesignPhotoReader`, `LayerStrips`?**
  _High betweenness centrality (0.081) - this node is a cross-community bridge._
- **Should `CakeVariantRealismTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.10160427807486631 - nodes in this community are weakly interconnected._
- **Why does `CakeVariant` connect `CakeVariant` to `Illuminate\Foundation\Http\FormRequest`, `completeVariant`, `Illuminate\Database\Eloquent\Relations\HasMany`, `ExtraLayerCountTest.php`, `Pest.php`, `Illuminate\Http\RedirectResponse`, `DefaultCakePreviewTest.php`, `Closure`, `PublicUploads`, `CakeStudioController.php`, `Illuminate\Support\Facades\Storage`, `ApplyCakePhoto`, `Illuminate\Database\Eloquent\Model`, `CakeVisualController.php`, `CakePhotoTest.php`, `PolishTest.php`?**
  _High betweenness centrality (0.072) - this node is a cross-community bridge._
- **Should `package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.05110336817653891 - nodes in this community are weakly interconnected._