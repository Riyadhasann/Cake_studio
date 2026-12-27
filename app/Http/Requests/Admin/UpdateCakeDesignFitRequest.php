<?php

namespace App\Http\Requests\Admin;

use App\Models\CakeDesign;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Where the cake sits in a design's cover photo (see CakeDesign::DEFAULT_FIT): shares of the photo's width (x, r)
 * and height (the rest). The side's bottom edge must be below its top edge. With a top photo, also where the round
 * top sits in it (top_x, top_y, top_r, top_turn, top_oval; see CakeDesign::DEFAULT_TOP_FIT).
 */
class UpdateCakeDesignFitRequest extends FormRequest
{
    /** The admin middleware on the route already checks who is asking. */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $rules = array_map(fn () => ['required', 'numeric', 'min:0', 'max:1'], CakeDesign::DEFAULT_FIT);
        $rules['r'] = ['required', 'numeric', 'min:0.05', 'max:'.CakeDesign::MAX_RADIUS];
        $rules['bottom'][] = 'gt:top';
        $rules['top_curve'] = ['required', 'numeric', 'min:0', 'max:0.3'];
        $rules['bottom_curve'] = ['required', 'numeric', 'min:0', 'max:0.3'];

        $rules['top_x'] = ['sometimes', 'required', 'numeric', 'min:0', 'max:1'];
        $rules['top_y'] = ['sometimes', 'required', 'numeric', 'min:0', 'max:1'];
        $rules['top_r'] = ['sometimes', 'required', 'numeric', 'min:0.05', 'max:0.75'];
        $rules['top_turn'] = ['sometimes', 'required', 'numeric', 'min:-180', 'max:180'];
        $rules['top_oval'] = ['sometimes', 'required', 'numeric', 'min:0.4', 'max:1.6'];

        return $rules;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'x' => 'middle', 'r' => 'half width', 'top' => 'top edge', 'bottom' => 'bottom edge', 'top_curve' => 'top curve', 'bottom_curve' => 'bottom curve',
            'top_x' => 'top middle (across)', 'top_y' => 'top middle (down)', 'top_r' => 'top size', 'top_turn' => 'top turn', 'top_oval' => 'top oval',
        ];
    }
}
