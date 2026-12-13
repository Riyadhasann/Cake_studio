<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Database\QueryException;

/**
 * The shop's words and pictures, set by the admin on the "Shop & pictures" page. Anything not set falls back to
 * config/studio.php (STUDIO_* env) for the words and to the bundled pictures in resources/images for the pictures.
 * Read once per request.
 */
class SiteSettings
{
    /** The words the admin can change, with what each is for. */
    public const TEXTS = [
        'name' => 'Shop name',
        'tagline' => 'Tagline',
        'phone' => 'Phone',
        'email' => 'Email',
        'hero_title' => 'Heading on the design page',
        'hero_text' => 'Text under the heading',
        'about_title' => 'Description title',
        'about_highlight' => 'Description highlight',
        'about_text' => 'Description text',
        'about_note' => 'Description note',
    ];

    /** The design page's description, used until the admin writes their own. */
    public const ABOUT_DEFAULTS = [
        'about_title' => 'Digital Cake Studio',
        'about_highlight' => "Make Your Own Cake!!!\nWouldn’t it be a great fun?",
        'about_text' => "Choose the filling, flavor, size, shape, color, topping and lettering yourself and surprise your loved ones!\nYou can add images of your choice on the cake too!!\nWe are FIRST in Bangladesh to offer this fabulous feature for our clients.",
        'about_note' => 'N.B. : Taste may vary as customers are choosing different flavors of cream and sponge in different layers.',
    ];

    /** The pictures the admin can replace. */
    public const IMAGES = ['logo', 'favicon', 'banner', 'scene'];

    /** Where the cake stands in the bundled scene (resources/images/cake-scene.svg, 300 x 400): y = 298 of 400. */
    public const DEFAULT_SCENE_FOOT = 0.745;

    public const DEFAULT_SCENE_ASPECT = 0.75;

    /** @var array<string, string|null>|null */
    private ?array $values = null;

    public function __construct(private PublicUploads $uploads) {}

    public function get(string $key): ?string
    {
        $value = $this->all()[$key] ?? null;

        if ($value !== null && $value !== '') {
            return $value;
        }

        return match ($key) {
            'name' => (string) config('studio.name'),
            'tagline' => (string) config('studio.tagline'),
            'phone', 'email' => config("studio.{$key}"),
            'hero_title' => 'Design your cake',
            'about_title', 'about_highlight', 'about_text', 'about_note' => self::ABOUT_DEFAULTS[$key],
            default => null,
        };
    }

    /** Whether the admin set this one (rather than it falling back to the default). */
    public function has(string $key): bool
    {
        $value = $this->all()[$key] ?? null;

        return $value !== null && $value !== '';
    }

    /** What a photo cake adds to the price: the admin's amount, else config('studio.photo_cake_price'). */
    public function photoCakePrice(): float
    {
        $value = $this->all()['photo_cake_price'] ?? null;

        return round(max(0, is_numeric($value) ? (float) $value : (float) config('studio.photo_cake_price')), 2);
    }

    /** The URL of an uploaded picture, or null when the bundled default is used (or its file is missing). */
    public function imageUrl(string $key): ?string
    {
        $path = $this->all()["{$key}_image"] ?? null;

        return $path && $this->uploads->file($path) ? asset($path) : null;
    }

    public function imagePath(string $key): ?string
    {
        return $this->all()["{$key}_image"] ?? null;
    }

    /** How far down the scene picture the cake's stand stands, as a share of its height. */
    public function sceneFoot(): float
    {
        $foot = (float) ($this->all()['scene_foot'] ?? 0);

        return $this->imageUrl('scene') && $foot > 0 ? $foot : self::DEFAULT_SCENE_FOOT;
    }

    /** The scene picture's width per height. */
    public function sceneAspect(): float
    {
        $size = $this->imageUrl('scene') ? $this->uploads->size($this->imagePath('scene')) : null;

        return $size ? $size[0] / $size[1] : self::DEFAULT_SCENE_ASPECT;
    }

    /** @param  array<string, string|null>  $values */
    public function put(array $values): void
    {
        foreach ($values as $key => $value) {
            SiteSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $this->values = null;
    }

    /** @return array<string, string|null> */
    private function all(): array
    {
        if ($this->values === null) {
            try {
                $this->values = SiteSetting::pluck('value', 'key')->all();
            } catch (QueryException) {
                // Before the first migration (e.g. while installing) there is no table yet.
                $this->values = [];
            }
        }

        return $this->values;
    }
}
