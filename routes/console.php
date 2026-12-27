<?php

use App\Models\CakeDesign;
use App\Models\CakePart;
use App\Models\CreamFlavor;
use App\Models\SpongeFlavor;
use App\Services\Images\DesignPhotoReader;
use App\Services\PublicUploads;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// The whole cake cut out of its photo, for the front of the 3D cake: for designs measured before it was made (--all: every design again).
Artisan::command('cake:design-fronts {--all}', function (DesignPhotoReader $reader) {
    foreach (CakeDesign::query()->when(! $this->option('all'), fn ($query) => $query->whereNull('front_image'))->get() as $design) {
        $this->line("#{$design->id} {$design->name}: ".($reader->fitFront($design) ? 'cut out' : 'could not be read'));
    }
})->purpose('Cut the cakes out of the design photos for the front of the 3D cake');

// Layer pictures uploaded before they were saved as WebP: converts them (a tenth of the size) and points the rows at the new files.
Artisan::command('cake:webp-layers', function (PublicUploads $uploads) {
    $converted = 0;

    foreach ([SpongeFlavor::class, CreamFlavor::class, CakePart::class] as $model) {
        $model::query()->where('layer_image', 'like', 'storage/cake-layers/%')->get()
            ->filter(fn ($item) => preg_match('/\.(png|jpe?g)$/i', (string) $item->layer_image) === 1)
            ->each(function ($item) use ($uploads, &$converted) {
                $webp = $uploads->convertToWebp((string) $item->layer_image);

                if ($webp !== null) {
                    $item->update(['layer_image' => $webp]);
                    $converted++;
                }
            });
    }

    $this->info("Converted {$converted} layer picture(s) to WebP.");
})->purpose('Convert uploaded PNG/JPEG layer pictures to WebP');
