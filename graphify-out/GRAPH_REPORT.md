# Graph Report - Cake_studio  (2026-12-27)

## Corpus Check
- 267 files · ~144,351 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 22 file(s) not represented in the graph (top: (none) 16, .css 2, .example 1)

## Summary
- 1866 nodes · 3671 edges · 199 communities (63 shown, 136 thin omitted)
- Extraction: 92% EXTRACTED · 8% INFERRED · 0% AMBIGUOUS · INFERRED: 285 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `51c05708`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- completeVariant
- photo-top.js
- Illuminate\Database\Eloquent\Model
- ExtraLayerCountTest.php
- CakeVariantRealismTest.php
- package.json
- UserFactory.php
- SizeAdminTest.php
- CartItem
- design-body.js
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
- GdImage
- User
- viewer.js
- CakeDesign
- 2026_10_08_050624_drop_delivery_time_from_orders_table.php
- Logout.php
- smoothstep
- 2026_10_11_100000_add_visuals_to_flavor_tables.php
- 2026_10_11_100100_create_cake_customization_layers_table.php
- StorefrontTest.php
- ⚡two-factor-setup-modal.blade.php
- Controller
- Order
- CakeVariantSlot
- Closure
- PublicUploads
- Laravel\Fortify\Features
- ⚡profile.blade.php
- Apple Touch Icon (Laravel Logo)
- Site Favicon (favicon.svg)
- regenerateRecoveryCodes
- sidebar.blade.php
- simple.blade.php
- PlaceOrderRequest
- ⚡appearance.blade.php
- ⚡delete-user-form.blade.php
- PhotoCakeTest.php
- robots.txt Allow-All Crawl Policy
- StoreCakeDesignTopPhotoRequest
- CakeVisualController.php
- SceneOutline.php
- UpdateSiteImageRequest
- CutFaceFinder
- buildCake
- CakeDrawings.php
- Illuminate\Http\Request
- SpacedRing
- CakeDesignTest.php
- designWithPhotos
- photo-wrap.js
- TopFaceFinder
- Illuminate\Foundation\Http\FormRequest
- PasswordValidationRules
- Cake3dTest.php
- .frames
- LayerStrips
- cake-variants/edit.blade.php
- CakePhotoTest.php
- cake-variants/index.blade.php
- 2026_10_14_130000_create_cake_variants_table.php
- SpacedRing.php
- UpdateFlavorSurfaceRequest
- sizes/edit.blade.php
- StoreCakeDesignFramesRequest
- 2026_10_08_142108_add_status_details_to_orders_table.php
- sizes/index.blade.php
- UpdateCakeVariantRequest
- TraceCakeDesignToppingRequest
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- 2026_12_15_100000_add_top_photo_to_cake_designs_table.php
- 2026_10_06_100909_rename_total_price_to_total_on_orders_table.php
- 2026_10_15_120000_add_base_image_to_cake_variants.php
- 2026_10_14_100000_add_is_default_to_flavor_tables.php
- DefaultCakePreviewTest.php
- SceneOutline
- SvgLayerImageTest.php
- Illuminate\Support\Facades\Schema
- ToppingShapes
- ToppingShapes.php
- .toppingList
- ToppingFinder.php
- DesignPhotoReader
- 0001_01_01_000000_create_users_table.php
- 2026_10_14_120000_add_weight_kg_to_cake_sizes_table.php
- SaveFlavorRequest
- 0001_01_01_000002_create_jobs_table.php
- 2026_10_14_110000_add_texture_and_sort_order_to_flavor_tables.php
- 2026_10_25_110000_create_cake_designs_table.php
- createCakeViewer
- 2026_10_25_110100_add_cake_design_to_cake_customizations_table.php
- 2026_10_25_130000_add_toppings_to_cake_designs_table.php
- 2026_10_01_064446_create_cake_sizes_table.php
- SaveCakeVariant.php
- 2026_10_01_065018_create_cake_customizations_table.php
- 2026_10_07_060906_add_delivery_details_to_orders_table.php
- 2026_10_15_140000_drop_texture_image_from_flavor_tables.php
- 2026_10_15_100000_drop_cake_previews_table.php
- 2026_10_27_100000_add_top_image_to_cake_designs_table.php
- 2026_10_14_140000_add_photos_and_shading_to_cake_variants.php
- 2026_10_28_100000_create_site_settings_table.php
- UpdateCakeDesignFitRequest
- buildDesignCake
- ToppingRing.php
- ProfileValidationRules
- 2026_10_29_100000_add_message_color_to_cake_customizations_table.php
- PolishTest.php
- Illuminate\Support\Facades\Storage
- Illuminate\Http\RedirectResponse
- 2026_10_25_120000_add_fit_to_cake_designs_table.php
- SiteSettings
- .count

## God Nodes (most connected - your core abstractions)
1. `PublicUploads` - 66 edges
2. `CakeVariant` - 55 edges
3. `CakeDesign` - 46 edges
4. `CreamFlavor` - 40 edges
5. `SpongeFlavor` - 40 edges
6. `User` - 39 edges
7. `completeVariant()` - 36 edges
8. `DesignPhotoReader` - 30 edges
9. `Controller` - 29 edges
10. `buildDesignCake()` - 28 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --references--> `CakeDesign`  [EXTRACTED]
  tests/Feature/Designs/CakeDesignTest.php → app/Models/CakeDesign.php
- `{closure#4}()` --references--> `CakeDesign`  [EXTRACTED]
  tests/Feature/Designs/CakeDesignTest.php → app/Models/CakeDesign.php
- `{closure#5}()` --references_constant--> `CakeDesign`  [EXTRACTED]
  tests/Feature/Designs/CakeDesignTest.php → app/Models/CakeDesign.php
- `designWithPhotos()` --references--> `CakeDesign`  [EXTRACTED]
  tests/Feature/Designs/CakeDesignTest.php → app/Models/CakeDesign.php
- `useSizeInOrder()` --references--> `CakeSize`  [EXTRACTED]
  tests/Feature/Admin/SizeAdminTest.php → app/Models/CakeSize.php

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **CI Pipeline Setup and Check Flow** — _github_workflows_tests_actions_checkout, _github_workflows_tests_setup_php, _github_workflows_tests_setup_node, _github_workflows_tests_composer_setup, _github_workflows_tests_composer_ci_check [EXTRACTED 1.00]

## Communities (199 total, 136 thin omitted)

### Community 0 - "completeVariant"
Cohesion: 0.10
Nodes (24): {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#2}(), {closure#4}() (+16 more)

### Community 1 - "photo-top.js"
Cohesion: 0.24
Nodes (19): ALIKE, blur(), clamp(), cleanTop(), colorsBehind(), depth(), ease(), keepJoined() (+11 more)

### Community 3 - "ExtraLayerCountTest.php"
Cohesion: 0.18
Nodes (7): {closure#1}(), StoreCakeCustomizationRequest, {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), orderLayers()

### Community 4 - "CakeVariantRealismTest.php"
Cohesion: 0.10
Nodes (20): {closure#1}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#2}(), {closure#20}(), {closure#3}() (+12 more)

### Community 5 - "package.json"
Cohesion: 0.05
Nodes (36): dependencies, alpinejs, concurrently, @laravel/passkeys, laravel-vite-plugin, tailwindcss, @tailwindcss/vite, three (+28 more)

### Community 7 - "SizeAdminTest.php"
Cohesion: 0.05
Nodes (11): CakeCustomization, {closure#2}(), CakeCustomizationLayer, {closure#10}(), useSizeInOrder(), {closure#3}(), {closure#4}(), {closure#5}() (+3 more)

### Community 8 - "CartItem"
Cohesion: 0.08
Nodes (14): PriceCakeItem, RecheckCart, PlaceOrder, CartItem, CartController, CartService, {closure#1}(), {closure#2}() (+6 more)

### Community 9 - "design-body.js"
Cohesion: 0.27
Nodes (12): clamp(), designBody(), ease(), EDGE_ROUND, findPiping(), lightness(), PIPED, PIPING (+4 more)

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
Cohesion: 0.22
Nodes (3): FlavorController, CreamFlavor, SpongeFlavor

### Community 18 - "⚡security.blade.php"
Cohesion: 0.25
Nodes (7): closeDeleteModal, confirmDelete({{ $passkey[, deletePasskey, disable, $dispatch(, pages, partials.settings-heading

### Community 19 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 20 - "CakeVariant"
Cohesion: 0.23
Nodes (5): CakeVariantController, {closure#1}(), {closure#2}(), CakeVariant, {closure#1}()

### Community 21 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 22 - "laravel"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 26 - "GdImage"
Cohesion: 0.12
Nodes (6): {closure#4}(), {closure#2}(), {closure#14}(), {closure#23}(), {closure#29}(), ToppingRing

### Community 28 - "viewer.js"
Cohesion: 0.04
Nodes (51): create(), AUTO_ROTATE, averageColor(), averages, BUMP, CONTACT_SHADE, CREAM_BULGE, CREAM_H (+43 more)

### Community 29 - "CakeDesign"
Cohesion: 0.19
Nodes (5): CakeDesignController, {closure#1}(), {closure#4}(), CakeDesign, {closure#3}()

### Community 32 - "smoothstep"
Cohesion: 0.18
Nodes (16): creamGeometry(), fadeToppings(), crumble(), fbm(), makePhotoTop(), makeWriting(), mottle(), noise() (+8 more)

### Community 35 - "StorefrontTest.php"
Cohesion: 0.32
Nodes (3): addStorefrontCake(), {closure#3}(), {closure#4}()

### Community 36 - "⚡two-factor-setup-modal.blade.php"
Cohesion: 0.50
Nodes (3): confirmTwoFactor, resetVerification, showVerificationIfNecessary

### Community 37 - "Controller"
Cohesion: 0.09
Nodes (9): DeleteCakeSize, CakeSizeController, DashboardController, Controller, CakeStudioController, {closure#3}(), OrderTrackingController, SaveCakeSizeRequest (+1 more)

### Community 38 - "Order"
Cohesion: 0.13
Nodes (8): {closure#6}(), {closure#7}(), OrderController, Order, {closure#2}(), {closure#3}(), {closure#4}(), listedOrder()

### Community 39 - "CakeVariantSlot"
Cohesion: 0.32
Nodes (4): {closure#3}(), CakeVariantSlot, {closure#4}(), {closure#26}()

### Community 40 - "Closure"
Cohesion: 0.27
Nodes (5): {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}()

### Community 41 - "PublicUploads"
Cohesion: 0.08
Nodes (13): TraceTopping, {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#4}(), PublicUploads, CakeDesignSeeder (+5 more)

### Community 55 - "PhotoCakeTest.php"
Cohesion: 0.18
Nodes (10): {closure#12}(), {closure#13}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+2 more)

### Community 67 - "CakeVisualController.php"
Cohesion: 0.11
Nodes (6): ReorderFlavors, CakeVisualController, {closure#1}(), {closure#1}(), ReorderFlavorsRequest, UpdateLayerImageRequest

### Community 80 - "CutFaceFinder"
Cohesion: 0.24
Nodes (3): {closure#1}(), {closure#2}(), CutFaceFinder

### Community 82 - "buildCake"
Cohesion: 0.18
Nodes (18): addStand(), buildCake(), creamShape(), makeCrumbs(), makeRosettes(), makeTopping(), occlusionTexture(), patternTexture() (+10 more)

### Community 83 - "CakeDrawings.php"
Cohesion: 0.23
Nodes (7): FlavorVariantImage, CakeDrawings, {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 91 - "Illuminate\Http\Request"
Cohesion: 0.05
Nodes (11): EnsureUserIsAdmin, AppServiceProvider, {closure#1}(), {closure#10}(), {closure#8}(), {closure#9}(), FortifyServiceProvider, Alerts (+3 more)

### Community 104 - "CakeDesignTest.php"
Cohesion: 0.08
Nodes (15): {closure#18}(), {closure#20}(), {closure#23}(), {closure#35}(), {closure#37}(), {closure#38}(), {closure#39}(), {closure#40}() (+7 more)

### Community 105 - "designWithPhotos"
Cohesion: 0.18
Nodes (13): cartPayload(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#17}(), {closure#26}(), {closure#31}(), {closure#5}() (+5 more)

### Community 106 - "photo-wrap.js"
Cohesion: 0.27
Nodes (17): clamp(), commonest(), ease(), evenLight(), findCut(), findRepeat(), foldSide(), levelEnds() (+9 more)

### Community 109 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.15
Nodes (3): SaveCakeDesignRequest, StoreVariantPhotoRequest, UpdateCakeDesignToppingsRequest

### Community 110 - "PasswordValidationRules"
Cohesion: 0.24
Nodes (3): CreateNewUser, ResetUserPassword, PasswordValidationRules

### Community 112 - "Cake3dTest.php"
Cohesion: 0.13
Nodes (8): {closure#1}(), SeamlessTexture, {closure#2}(), {closure#3}(), {closure#4}(), gray(), savedImage(), sideLitPng()

### Community 113 - ".frames"
Cohesion: 0.29
Nodes (4): {closure#1}(), CakeDesignFrame, {closure#12}(), {closure#29}()

### Community 115 - "cake-variants/edit.blade.php"
Cohesion: 0.40
Nodes (4): admin.cake-variants._base, admin.cake-variants._cut-face, admin.cake-variants._realism, admin.cake-variants._publish

### Community 116 - "CakePhotoTest.php"
Cohesion: 0.07
Nodes (22): cakePhotoPng(), {closure#1}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#19}() (+14 more)

### Community 134 - "DefaultCakePreviewTest.php"
Cohesion: 0.09
Nodes (6): CakeSizeSeeder, CakeVariantSeeder, {closure#1}(), CreamFlavorSeeder, DatabaseSeeder, SpongeFlavorSeeder

### Community 141 - "SvgLayerImageTest.php"
Cohesion: 0.27
Nodes (9): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), savedSvg() (+1 more)

### Community 142 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.14
Nodes (4): {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}()

### Community 151 - ".toppingList"
Cohesion: 0.29
Nodes (8): bundledPhotoUpload(), {closure#15}(), {closure#19}(), {closure#24}(), {closure#27}(), {closure#30}(), {closure#33}(), {closure#4}()

### Community 154 - "ToppingFinder.php"
Cohesion: 0.07
Nodes (4): {closure#30}(), {closure#31}(), {closure#6}(), {closure#7}()

### Community 155 - "DesignPhotoReader"
Cohesion: 0.18
Nodes (3): Silhouette, TopPainter, DesignPhotoReader

### Community 156 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 161 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 164 - "createCakeViewer"
Cohesion: 0.20
Nodes (15): createCakeViewer(), crossfade(), dispose(), moveCamera(), placeWriting(), render(), setView(), showFront() (+7 more)

### Community 177 - "2026_10_14_140000_add_photos_and_shading_to_cake_variants.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 180 - "buildDesignCake"
Cohesion: 0.13
Nodes (21): three, readAt(), fillClear(), runOut(), toppingBody(), buildDesignCake(), canvasOf(), cleanTopTexture() (+13 more)

### Community 185 - "ToppingRing.php"
Cohesion: 0.10
Nodes (5): {closure#3}(), {closure#2}(), {closure#6}(), {closure#12}(), {closure#3}()

### Community 193 - "PolishTest.php"
Cohesion: 0.18
Nodes (3): {closure#10}(), {closure#3}(), {closure#5}()

### Community 195 - "Illuminate\Support\Facades\Storage"
Cohesion: 0.15
Nodes (3): {closure#4}(), {closure#7}(), {closure#8}()

### Community 196 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.11
Nodes (8): ApplyCakePhoto, CakePhotoController, CakeVariantImageController, FlavorSurfaceController, StoreVariantBaseRequest, StoreVariantShadingRequest, {closure#1}(), {closure#5}()

### Community 206 - ".count"
Cohesion: 0.20
Nodes (5): CakeFitter, Pixels, {closure#15}(), {closure#4}(), ToppingFinder

## Knowledge Gaps
- **39 isolated node(s):** `concurrently`, `tailwindcss`, `vite`, `@laravel/multiplex`, `@rollup/rollup-linux-x64-gnu` (+34 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 737 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **136 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `completeVariant`, `ExtraLayerCountTest.php`, `CakeVariantRealismTest.php`, `UserFactory.php`, `SizeAdminTest.php`, `DefaultCakePreviewTest.php`, `SvgLayerImageTest.php`, `AdminControlTest.php`, `Order`, `FlavorAdminTest.php`, `Laravel\Fortify\Features`, `EmailVerificationTest.php`, `PasswordResetTest.php`, `PhotoCakeTest.php`, `ProfileValidationRules`, `DashboardRedirectTest.php`, `PolishTest.php`, `AuthenticationTest.php`, `CakeDesignTest.php`, `PasswordValidationRules`, `SecurityTest.php`, `Cake3dTest.php`, `CakePhotoTest.php`?**
  _High betweenness centrality (0.105) - this node is a cross-community bridge._
- **What connects `concurrently`, `tailwindcss`, `vite` to the rest of the system?**
  _39 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `completeVariant` be split into smaller, more focused modules?**
  _Cohesion score 0.09682539682539683 - nodes in this community are weakly interconnected._
- **Why does `PublicUploads` connect `PublicUploads` to `CakeVisualController.php`, `Illuminate\Http\RedirectResponse`, `Controller`, `Order`, `Illuminate\Support\Facades\Storage`, `CartItem`, `SiteSettings`, `CakeVariantRealismTest.php`, `TopFaceFinder`, `SvgLayerImageTest.php`, `CreamFlavor`, `ToppingShapes`, `CakeDrawings.php`, `CakeVariant`, `LayerStrips`, `DesignPhotoReader`, `CakeDesign`?**
  _High betweenness centrality (0.074) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Model` be split into smaller, more focused modules?**
  _Cohesion score 0.13852813852813853 - nodes in this community are weakly interconnected._
- **Why does `CreamFlavor` connect `CreamFlavor` to `Illuminate\Database\Eloquent\Model`, `ExtraLayerCountTest.php`, `CakeVariantRealismTest.php`, `DefaultCakePreviewTest.php`, `SizeAdminTest.php`, `SvgLayerImageTest.php`, `AdminControlTest.php`, `StorefrontTest.php`, `Controller`, `FlavorAdminTest.php`, `PublicUploads`, `PhotoCakeTest.php`, `PolishTest.php`, `CakeVisualController.php`, `Illuminate\Http\RedirectResponse`, `Illuminate\Support\Facades\Storage`, `CakeDrawings.php`, `CakeDesignTest.php`, `Cake3dTest.php`, `CakePhotoTest.php`?**
  _High betweenness centrality (0.054) - this node is a cross-community bridge._
- **Should `CakeVariantRealismTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.10160427807486631 - nodes in this community are weakly interconnected._