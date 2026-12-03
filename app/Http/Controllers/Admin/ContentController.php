<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SiteSetting;
use App\Models\HeroSlide;
use Illuminate\Support\Facades\Cache;

class ContentController extends Controller
{
    public function hero()
    {

        $heroTitle = SiteSetting::get('hero_title', 'Discover Bangladesh — Hotels, Resorts & Luxury Cruises');
        $heroSubtitle = SiteSetting::get('hero_subtitle', "Book top-rated hotels in Cox's Bazar, Sajek, Sylhet and Sundarban luxury ship cruises at guaranteed lowest rates with instant bKash/Nagad confirmation.");
        $slides = HeroSlide::orderBy('sort_order')->orderBy('id')->get();

        return view('admin.content.hero', compact('heroTitle', 'heroSubtitle', 'slides'));
    }

    public function updateHero(Request $request)
    {
        if ($request->filled('hero_title')) {
            SiteSetting::set('hero_title', $request->hero_title);
        }
        if ($request->filled('hero_subtitle')) {
            SiteSetting::set('hero_subtitle', $request->hero_subtitle);
        }

        Cache::flush();
        return back()->with('success', 'Homepage Hero main heading & subtitle updated successfully!');
    }

    public function storeSlide(Request $request)
    {
        $validated = $request->validate([
            'title'      => 'required|string|max:255',
            'badge_text' => 'nullable|string|max:255',
            // A slide needs a real picture: a link or an upload, never a stock default.
            'image_url'  => 'required_without:slide_file|nullable|string|max:1000',
            'slide_file' => 'required_without:image_url|nullable|image|max:5120',
            'sort_order' => 'nullable|integer',
        ]);

        $imagePath = (string) $request->input('image_url', '');

        if ($request->hasFile('slide_file') && $request->file('slide_file')->isValid()) {
            $path = $request->file('slide_file')->store('uploads/hero', 'public');
            $imagePath = asset('storage/' . $path);
        }

        HeroSlide::create([
            'title'      => $validated['title'],
            'badge_text' => $validated['badge_text'] ?? '',
            'image_path' => $imagePath,
            'sort_order' => $validated['sort_order'] ?? (HeroSlide::max('sort_order') + 1),
            'status'     => 'active',
        ]);

        Cache::flush();
        return back()->with('success', 'New Banner Slide created successfully!');
    }

    public function updateSlide(Request $request, $id)
    {
        $slide = HeroSlide::findOrFail($id);

        $validated = $request->validate([
            'title'      => 'required|string|max:255',
            'badge_text' => 'nullable|string|max:255',
            'image_url'  => 'nullable|string|max:1000',
            'slide_file' => 'nullable|image|max:5120',
            'sort_order' => 'nullable|integer',
            'status'     => 'required|in:active,inactive',
        ]);

        $imagePath = $request->image_url ?: $slide->image_path;

        if ($request->hasFile('slide_file') && $request->file('slide_file')->isValid()) {
            $path = $request->file('slide_file')->store('uploads/hero', 'public');
            $imagePath = asset('storage/' . $path);
        }

        $slide->update([
            'title'      => $validated['title'],
            'badge_text' => $validated['badge_text'] ?? '',
            'image_path' => $imagePath,
            'sort_order' => $validated['sort_order'] ?? $slide->sort_order,
            'status'     => $validated['status'],
        ]);

        Cache::flush();
        return back()->with('success', "Banner Slide #{$slide->id} updated successfully!");
    }

    public function toggleSlide($id)
    {
        $slide = HeroSlide::findOrFail($id);
        $slide->status = ($slide->status === 'active') ? 'inactive' : 'active';
        $slide->save();

        Cache::flush();
        return back()->with('success', "Slide #{$slide->id} status changed to {$slide->status}!");
    }

    public function destroySlide($id)
    {
        $slide = HeroSlide::findOrFail($id);
        $slide->delete();

        Cache::flush();
        return back()->with('success', 'Banner Slide deleted successfully!');
    }

    public function destinations()
    {
        $destinations = \App\Models\FeaturedDestination::all();
        return view('admin.content.destinations', compact('destinations'));
    }

    public function updateDestinations(Request $request)
    {
        $dest = $request->input('destinations', []);
        foreach ($dest as $id => $data) {
            $item = \App\Models\FeaturedDestination::find($id);
            if ($item) {
                $item->update([
                    'name'        => $data['name'] ?? $item->name,
                    'is_featured' => isset($data['is_featured']),
                ]);
            }
        }
        Cache::flush();
        return back()->with('success', 'Featured Tourist Destinations updated successfully in DB!');
    }
}
