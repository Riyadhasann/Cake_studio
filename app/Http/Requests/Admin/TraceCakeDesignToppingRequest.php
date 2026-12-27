<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** The outline the admin drew round a topping on the cover photo: points as [x, y] shares of the photo, sent as JSON. */
class TraceCakeDesignToppingRequest extends FormRequest
{
    /** The admin middleware on the route already checks who is asking. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('points'))) {
            $this->merge(['points' => json_decode($this->input('points'), true)]);
        }
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'points' => ['required', 'array', 'list', 'min:3', 'max:600'],
            'points.*' => ['required', 'array', 'list', 'size:2'],
            'points.*.*' => ['required', 'numeric', 'min:0', 'max:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['points.*' => 'Draw all the way round the topping first.'];
    }

    /** @return list<array{0: float, 1: float}> */
    public function points(): array
    {
        return array_map(fn (array $point) => [(float) $point[0], (float) $point[1]], array_values($this->validated('points')));
    }
}
