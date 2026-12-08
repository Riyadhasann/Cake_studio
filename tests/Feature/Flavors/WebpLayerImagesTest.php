<?php

use App\Models\CreamFlavor;
use App\Models\SpongeFlavor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

test('cake:webp-layers swaps uploaded PNG layer pictures for WebP and leaves the rest alone', function () {
    Storage::disk('public')->put('cake-layers/choc.png', UploadedFile::fake()->image('choc.png', 686, 288)->getContent());
    Storage::disk('public')->put('cake-layers/vanilla.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"/>');
    $png = SpongeFlavor::create(['name' => 'Chocolate', 'extra_price' => 0, 'is_active' => true, 'layer_image' => 'storage/cake-layers/choc.png']);
    $svg = SpongeFlavor::create(['name' => 'Vanilla', 'extra_price' => 0, 'is_active' => true, 'layer_image' => 'storage/cake-layers/vanilla.svg']);
    $handPlaced = CreamFlavor::create(['name' => 'Butter', 'extra_price' => 0, 'is_active' => true, 'layer_image' => 'images/butter.png']);

    $this->artisan('cake:webp-layers')->expectsOutput('Converted 1 layer picture(s) to WebP.')->assertSuccessful();

    $webp = $png->fresh()->layer_image;
    expect($webp)->toStartWith('storage/cake-layers/')->toEndWith('.webp')
        ->and($svg->fresh()->layer_image)->toBe('storage/cake-layers/vanilla.svg')
        ->and($handPlaced->fresh()->layer_image)->toBe('images/butter.png');
    Storage::disk('public')->assertExists(substr($webp, strlen('storage/')));
    Storage::disk('public')->assertMissing('cake-layers/choc.png');
});
