<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Sizes\DeleteCakeSize;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCakeSizeRequest;
use App\Models\CakeSize;
use App\Services\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CakeSizeController extends Controller
{
    public function index(SiteSettings $settings): View
    {
        return view('admin.sizes.index', [
            'photoCakePrice' => $settings->photoCakePrice(),
            'sizes' => CakeSize::ordered()->withCount('cakeCustomizations')->get(),
        ]);
    }

    public function store(SaveCakeSizeRequest $request): RedirectResponse
    {
        $size = CakeSize::create($request->validated());

        return to_route('admin.sizes.index')->with('success', "{$size->label} added.");
    }

    /** What a photo cake (the customer's own picture printed on the top) adds to the price. */
    public function updatePhotoCakePrice(Request $request, SiteSettings $settings): RedirectResponse
    {
        $validated = $request->validate(['photo_cake_price' => ['required', 'numeric', 'min:0', 'max:1000000']]);

        $settings->put(['photo_cake_price' => (string) round((float) $validated['photo_cake_price'], 2)]);

        return to_route('admin.sizes.index')->with('success', 'Photo cake price saved.');
    }

    public function edit(CakeSize $size): View
    {
        return view('admin.sizes.edit', ['size' => $size]);
    }

    /** New prices apply to new cart items only: orders already placed keep the price they were placed at. */
    public function update(SaveCakeSizeRequest $request, CakeSize $size): RedirectResponse
    {
        $size->update($request->validated());

        return to_route('admin.sizes.index')->with('success', "{$size->label} saved.");
    }

    public function destroy(CakeSize $size, DeleteCakeSize $delete): RedirectResponse
    {
        $delete->handle($size);

        return to_route('admin.sizes.index')->with('success', "{$size->label} deleted.");
    }
}
