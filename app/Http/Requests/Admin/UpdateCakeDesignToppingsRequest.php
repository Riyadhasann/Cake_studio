<?php

namespace App\Http\Requests\Admin;

use App\Services\Images\DesignPhoto\ToppingFinder;
use App\Services\Images\DesignPhoto\ToppingShapes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A design's toppings as the admin corrected them (see CakeDesign::toppingList()): each row says what it is, its
 * color, how many round its ring, where and how big. from: the index of the topping it was (keeps its cut-out
 * picture); a new row (an added ring) has none. Toppings left out are removed (none sent: all removed).
 */
class UpdateCakeDesignToppingsRequest extends FormRequest
{
    /** The admin middleware on the route already checks who is asking. */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'toppings' => ['array', 'max:40'],
            'toppings.*.from' => ['nullable', 'integer', 'min:0'],
            'toppings.*.kind' => ['required', Rule::in(ToppingShapes::KINDS)],
            'toppings.*.color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'toppings.*.count' => ['required', 'integer', 'min:1', 'max:40'],
            'toppings.*.ring' => ['required', 'numeric', 'min:0', 'max:0.95'],
            'toppings.*.size' => ['required', 'numeric', 'min:0.03', 'max:'.ToppingFinder::MAX_SIZE],
            'toppings.*.angle' => ['required', 'numeric', 'min:0', 'max:360'],
        ];
    }
}
