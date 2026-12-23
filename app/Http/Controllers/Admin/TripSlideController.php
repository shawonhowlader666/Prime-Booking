<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Trips\SavesTripPosts;
use App\Models\ActivityLog;
use App\Models\TripSlide;
use App\Services\Media\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin → Trip Board → Slides: the pictures at the top of the board. */
class TripSlideController extends Controller
{
    use SavesTripPosts;

    public function index(): View
    {
        return view('admin.trips.slides', ['slides' => TripSlide::inOrder()->get(), 'maxMb' => self::limits()['image']]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (TripSlide::count() >= TripSlide::MAX) {
            return back()->with('error', 'At most ' . TripSlide::MAX . ' slides. Delete one first.');
        }

        $data = $this->check($request, 'required');
        $data['sort_order'] ??= min(999, (int) TripSlide::max('sort_order') + 1);
        $this->save(new TripSlide(['is_active' => true]), $request, $data);

        return back()->with('success', 'Slide added.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $slide = TripSlide::findOrFail($id);
        $data  = $this->check($request, 'nullable');
        $data['sort_order'] ??= $slide->sort_order;
        $this->save($slide, $request, $data + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Slide saved.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $slide = TripSlide::findOrFail($id);
        $slide->delete();
        MediaService::delete($slide->image);
        $this->log('deleted', $slide);

        return back()->with('success', 'Slide deleted.');
    }

    private function check(Request $request, string $image): array
    {
        $data = $request->validate([
            'image'      => [$image, 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . self::limits()['image'] * 1024],
            'title'      => 'nullable|string|max:100',
            // A page of this site ("/trip-board?q=Sajek") or a full https address.
            'link'       => ['nullable', 'string', 'max:250', 'regex:~^(/(?![/\\\\])|https://)\S*$~'],
            'sort_order' => 'nullable|integer|min:0|max:999',
        ], ['link.regex' => 'The link must start with / or https://']);
        unset($data['image']);

        return $data + ['title' => null, 'link' => null, 'sort_order' => null];
    }

    private function save(TripSlide $slide, Request $request, array $data): void
    {
        $old = $new = null;
        if ($request->hasFile('image')) {
            $old = $slide->image;
            $new = $data['image'] = MediaService::uploadImage($request->file('image'), 'trips/slides');
        }
        try {
            $slide->fill($data)->save();
        } catch (\Throwable $e) {
            MediaService::delete($new);
            throw $e;
        }
        MediaService::delete($old);
        $this->log($slide->wasRecentlyCreated ? 'created' : 'updated', $slide);
    }

    private function log(string $action, TripSlide $slide): void
    {
        ActivityLog::create([
            'user_id' => auth()->id(), 'user_name' => auth()->user()->name, 'action' => $action, 'model_type' => 'TripSlide', 'model_id' => $slide->id,
            'description' => mb_substr("Trip Board slide #{$slide->id} {$slide->title}", 0, 250), 'ip_address' => request()->ip(),
        ]);
    }
}
