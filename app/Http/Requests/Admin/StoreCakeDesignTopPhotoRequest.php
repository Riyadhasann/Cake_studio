<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** A photo taken straight down onto a cake design's top, which the 3D cake's top wears (replaces the one it had). */
class StoreCakeDesignTopPhotoRequest extends FormRequest
{
    /** @var list<string> */
    public const PHOTO = ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096', 'dimensions:min_width=200,min_height=200,max_width=4000,max_height=4000'];

    /** The admin middleware on the route already checks who is asking. */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['top_photo' => ['required', ...array_slice(self::PHOTO, 1)]];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['top_photo' => 'top photo'];
    }
}
