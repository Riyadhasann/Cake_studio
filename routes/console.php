<?php

use App\Models\CakePart;
use App\Models\CreamFlavor;
use App\Models\SpongeFlavor;
use App\Services\PublicUploads;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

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
