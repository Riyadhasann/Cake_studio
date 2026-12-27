<?php

use App\Models\CakeDesign;
use App\Services\Images\DesignPhotoReader;
use Database\Seeders\CakeDesignSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

/** How see-through a pixel is (0 = opaque … 127 = clear), at shares of the picture's width and height. */
function clearAt(GdImage $image, float $x, float $y): int
{
    return (imagecolorat($image, (int) ($x * imagesx($image)), (int) ($y * imagesy($image))) >> 24) & 127;
}

test('the whole cake is cut out of its photo, without the background and the stand', function () {
    $file = collect(glob(database_path('seeders/images/designs/*.webp')))->firstOrFail();
    $reader = app(DesignPhotoReader::class);
    $fit = $reader->readFit($file);
    $front = imagecreatefromstring((string) $reader->cutFront($file));

    expect($front)->toBeInstanceOf(GdImage::class)
        ->and(clearAt($front, $fit['x'], ($fit['top'] + $fit['bottom']) / 2))->toBe(0)
        ->and(clearAt($front, 0.01, 0.01))->toBe(127)
        ->and(clearAt($front, $fit['x'], $fit['bottom'] + 0.2))->toBe(127);
});

test('a photo without a cake gives no front', function () {
    $file = tempnam(sys_get_temp_dir(), 'front');
    $blank = imagecreatetruecolor(300, 300);
    imagefill($blank, 0, 0, 0xFFFFFF);
    imagepng($blank, $file);

    expect(app(DesignPhotoReader::class)->cutFront($file))->toBeNull();
    unlink($file);
});

test('measuring a design again replaces its front, and the builder is given it', function () {
    $this->seed(CakeDesignSeeder::class);
    $design = CakeDesign::query()->firstOrFail();
    $reader = app(DesignPhotoReader::class);

    expect($reader->fitFront($design))->toBeTrue();
    $first = $design->refresh()->front_image;
    expect($reader->fitDesign($design))->toBeTrue();
    $second = $design->refresh()->front_image;

    expect($second)->not->toBe($first);
    Storage::disk('public')->assertMissing(str($first)->after('storage/')->toString());
    Storage::disk('public')->assertExists(str($second)->after('storage/')->toString());
    $this->get(route('cake-studio.index'))->assertOk()->assertSee(basename($second));
});
