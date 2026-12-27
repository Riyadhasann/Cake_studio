<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Designs\TraceTopping;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCakeDesignRequest;
use App\Http\Requests\Admin\StoreCakeDesignFramesRequest;
use App\Http\Requests\Admin\StoreCakeDesignTopPhotoRequest;
use App\Http\Requests\Admin\TraceCakeDesignToppingRequest;
use App\Http\Requests\Admin\UpdateCakeDesignFitRequest;
use App\Http\Requests\Admin\UpdateCakeDesignToppingsRequest;
use App\Models\CakeDesign;
use App\Models\CakeDesignFrame;
use App\Services\Images\DesignPhotoReader;
use App\Services\PublicUploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Cake designs customers can pick on the design page, and their photos: the sides (the front first, then going round)
 * and one straight down onto the top. The 3D cake is built from those photos; toppings are cut out automatically.
 */
class CakeDesignController extends Controller
{
    public function __construct(private PublicUploads $uploads, private DesignPhotoReader $reader) {}

    public function index(): View
    {
        return view('admin.designs.index', [
            'designs' => CakeDesign::ordered()->with('frames')->withCount('customizations')->get(),
        ]);
    }

    public function edit(CakeDesign $design): View
    {
        $design->load('frames')->loadCount('customizations');

        return view('admin.designs.edit', ['design' => $design]);
    }

    public function store(SaveCakeDesignRequest $request): RedirectResponse
    {
        $design = DB::transaction(function () use ($request) {
            $design = CakeDesign::create([
                'name' => $request->string('name')->toString(),
                'extra_price' => $request->input('extra_price'),
                'is_active' => true,
                'sort_order' => (int) CakeDesign::max('sort_order') + 1,
            ]);
            $this->addFrames($design, $request->file('frames', []));

            return $design;
        });

        // Fitted and its toppings cut out like the bundled designs, so it turns in 3D like them.
        $fitted = $this->reader->fitDesign($design);
        if ($request->hasFile('top_photo')) {
            $this->saveTopPhoto($design, $request->file('top_photo'));
        }

        return to_route('admin.designs.edit', $design)->with('success', $fitted
            ? "{$design->name} added and made into a 3D cake from its photo: check it below."
            : "{$design->name} added. Its photo couldn't be read for 3D: set the 3D fit by hand.");
    }

    /** Measures the 3D fit and cuts the toppings out of the cover photo again (replacing the toppings). */
    public function fitFromPhoto(CakeDesign $design): RedirectResponse
    {
        if (! $this->reader->fitDesign($design)) {
            return back()->withErrors(['fit' => "The cover photo of {$design->name} couldn't be read: use a photo that shows the whole cake, sharp and in the middle, or set the 3D fit by hand."]);
        }

        return to_route('admin.designs.edit', $design)->with('success', "{$design->name} measured again from its photo.");
    }

    /** New prices apply to new cart items only: orders already placed keep their price. */
    public function update(SaveCakeDesignRequest $request, CakeDesign $design): RedirectResponse
    {
        $design->update([
            'name' => $request->string('name')->toString(),
            'extra_price' => $request->input('extra_price'),
            'is_active' => $request->boolean('is_active'),
            // Only sent while the design has more than one side photo.
            'is_turn' => $request->has('is_turn') ? $request->boolean('is_turn') : $design->is_turn,
        ]);

        return to_route('admin.designs.edit', $design)->with('success', "{$design->name} saved.");
    }

    /** Where the cake sits in the cover photo (and in the top photo), which the 3D cake on the design page wears. */
    public function updateFit(UpdateCakeDesignFitRequest $request, CakeDesign $design): RedirectResponse
    {
        $design->update(['fit' => array_map(floatval(...), $request->safe()->only(array_keys(CakeDesign::DEFAULT_FIT)))]);

        if ($design->top_photo && $request->has(['top_x', 'top_y', 'top_r', 'top_turn'])) {
            $topFit = [
                'x' => (float) $request->input('top_x'),
                'y' => (float) $request->input('top_y'),
                'r' => (float) $request->input('top_r'),
                'turn' => (float) $request->input('top_turn'),
                'oval' => (float) $request->input('top_oval', 1),
            ];
            if ($topFit !== $design->topFitOrDefault()) {
                // The toppings were placed by the old circle: read them again with the new one.
                $design->update(['top_fit' => $topFit]);
                $this->reader->fitTop($design);
            }
        }

        return to_route('admin.designs.edit', $design)->with('success', "Outline of {$design->name} saved.");
    }

    /**
     * The toppings as the admin corrected them: what each is, its color, count and place, rings added (toppings the
     * same color as the top can't be found in the photos) and wrong ones removed (their cut-outs are deleted).
     */
    public function updateToppings(UpdateCakeDesignToppingsRequest $request, CakeDesign $design): RedirectResponse
    {
        $before = $design->toppingList();
        $toppings = [];
        foreach ($request->validated('toppings', []) as $row) {
            $image = isset($row['from']) ? ($before[(int) $row['from']]['image'] ?? null) : null;
            // A cut-out needs its picture: one without stays the shape it was.
            $kind = $row['kind'] === 'cutout' && ! $image ? ($before[(int) ($row['from'] ?? -1)]['kind'] ?? 'swirl') : $row['kind'];
            $toppings[] = [
                'image' => $image,
                'kind' => $kind,
                'color' => strtolower($row['color']),
                'count' => (int) $row['count'],
                'ring' => round((float) $row['ring'], 3),
                'size' => round((float) $row['size'], 3),
                'angle' => round((float) $row['angle'], 1),
            ];
        }

        $design->update(['toppings' => $toppings]);
        $kept = array_column($toppings, 'image');
        foreach (array_column($before, 'image') as $image) {
            if ($image && ! in_array($image, $kept, true)) {
                $this->uploads->delete($image);
            }
        }

        return to_route('admin.designs.edit', $design)->with('success', "Toppings of {$design->name} saved.");
    }

    /** A topping drawn round on the cover photo by hand is cut out and stood on the 3D cake, after the ones it has. */
    public function traceTopping(TraceCakeDesignToppingRequest $request, CakeDesign $design, TraceTopping $trace): RedirectResponse
    {
        if (count($design->toppingList()) >= 40 || ! $trace->handle($design, $request->points())) {
            return back()->withErrors(['points' => 'That topping could not be cut out: draw all the way round it on the photo and try again.']);
        }

        return to_route('admin.designs.edit', $design)->with('success', "Topping added to {$design->name}: check the 3D cake.");
    }

    /** Orders keep the design's name (the link to it is cleared). Its photos are deleted. */
    public function destroy(CakeDesign $design): RedirectResponse
    {
        $images = $design->frames->pluck('image')->merge(array_column($design->toppingList(), 'image'))->push($design->top_image, $design->front_image, $design->top_photo)->filter();
        $design->delete();
        $images->each(fn (string $image) => $this->uploads->delete($image));

        return to_route('admin.designs.index')->with('success', "{$design->name} deleted.");
    }

    public function storeFrames(StoreCakeDesignFramesRequest $request, CakeDesign $design): RedirectResponse
    {
        $count = count($request->file('frames', []));
        $this->addFrames($design, $request->file('frames', []));
        // Where the cake sits in each new photo, so the 3D turn lines them up.
        $this->reader->measureFrames($design);

        return to_route('admin.designs.edit', $design)->with('success', "{$count} ".str('photo')->plural($count)." added to {$design->name}.");
    }

    /** A photo straight down onto the top, for the 3D cake's top (replaces the one it had). */
    public function storeTopPhoto(StoreCakeDesignTopPhotoRequest $request, CakeDesign $design): RedirectResponse
    {
        $this->saveTopPhoto($design, $request->file('top_photo'));

        return to_route('admin.designs.edit', $design)->with('success', "Top photo of {$design->name} saved: check the 3D cake below.");
    }

    /** The 3D cake's top goes back to the cover photo's view of it. */
    public function destroyTopPhoto(CakeDesign $design): RedirectResponse
    {
        $this->uploads->delete($design->top_photo);
        $design->update(['top_photo' => null, 'top_fit' => null]);
        // Its toppings came from that photo: read them off the cover again.
        $this->reader->fitDesign($design);

        return to_route('admin.designs.edit', $design)->with('success', "Top photo removed from {$design->name}.");
    }

    /**
     * A design keeps at least one photo: customers always see what they pick. When the cover goes, the next photo is
     * the cover: the 3D fit, toppings and painted top were all read off the old one, so they are read off it again.
     */
    public function destroyFrame(CakeDesign $design, CakeDesignFrame $frame): RedirectResponse
    {
        abort_unless($frame->cake_design_id === $design->id, 404);

        if ($design->frames()->count() <= 1) {
            return back()->withErrors(['frames' => 'A design needs at least one photo. Add another one first, or delete the design.']);
        }

        $wasCover = $design->frames()->first()?->is($frame) ?? false;
        $this->uploads->delete($frame->image);
        $frame->delete();

        if ($wasCover) {
            $fitted = $this->reader->fitDesign($design);

            return to_route('admin.designs.edit', $design)->with('success', $fitted
                ? "Photo removed from {$design->name}. The next photo is now the front: the 3D cake was measured again from it."
                : "Photo removed from {$design->name}. The next photo is now the front, but it couldn't be read for 3D: set the 3D fit by hand.");
        }

        return to_route('admin.designs.edit', $design)->with('success', "Photo removed from {$design->name}.");
    }

    /**
     * Saves the photos after the design's last one, as WebP, in file-name order: photos of a turn around the
     * cake are usually numbered (01.jpg, 02.jpg, …), so they spin in the order they were taken.
     *
     * @param  array<int, UploadedFile>  $files
     */
    private function addFrames(CakeDesign $design, array $files): void
    {
        usort($files, fn (UploadedFile $a, UploadedFile $b) => strnatcasecmp($a->getClientOriginalName(), $b->getClientOriginalName()));
        $position = (int) $design->frames()->max('position');
        $first = ! $design->frames()->exists();

        foreach ($files as $index => $file) {
            $design->frames()->create([
                'image' => $this->uploads->storeAsWebp($file, 'cake-designs'),
                'position' => $first && $index === 0 ? 0 : ++$position,
            ]);
        }
    }

    /** Stores the top photo as WebP, finds the cake's round top and its toppings in it and drops the photo it replaces. */
    private function saveTopPhoto(CakeDesign $design, UploadedFile $file): void
    {
        $old = $design->top_photo;
        $found = $this->reader->readTop((string) $file->getRealPath());
        $path = $this->uploads->storeAsWebp($file, 'cake-designs');

        $design->update(['top_photo' => $path, 'top_fit' => $found ? [...$found, 'turn' => 0.0] : null]);
        $this->uploads->delete($old);
        // Every topping shows from above: they are read off this photo, placed and modelled in 3D.
        $this->reader->fitTop($design);
    }
}
