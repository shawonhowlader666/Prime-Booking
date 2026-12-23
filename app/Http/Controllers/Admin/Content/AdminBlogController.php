<?php

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminBlogController extends Controller
{
    public function index(Request $request)
    {
        $query = BlogPost::query();

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('status')) {
            $query->where('is_published', $request->status === 'published');
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('excerpt', 'like', "%{$s}%")
                  ->orWhere('category', 'like', "%{$s}%");
            });
        }

        $posts = $query->latest('id')->paginate(per_page(12))->withQueryString();

        return view('admin.blog.index', compact('posts'));
    }

    public function create()
    {
        return view('admin.blog.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'            => 'required|string|max:255',
            'category'         => 'required|string|max:100',
            'excerpt'          => 'nullable|string|max:1000',
            'content'          => 'required|string',
            'featured_image'   => 'nullable|string|max:500',
            'image_file'       => 'nullable|image|max:3072',
            'author_name'      => 'nullable|string|max:150',
            'is_published'     => 'boolean',
            'is_featured'      => 'boolean',
            'meta_title'       => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
        ]);

        $validated['author_id'] = auth()->id();
        $validated['author_name'] = $request->author_name ?: (auth()->user()->name ?? 'Prime Editorial');
        $validated['slug'] = BlogPost::generateSlug($request->title);
        $validated['is_published'] = $request->has('is_published');
        $validated['is_featured'] = $request->has('is_featured');
        $validated['published_at'] = $validated['is_published'] ? now() : null;

        if ($request->hasFile('image_file') && $request->file('image_file')->isValid()) {
            $path = $request->file('image_file')->store('uploads/blog', 'public');
            $validated['featured_image'] = asset('storage/' . $path);
        }
        // The upload itself is not a column: only its saved address (featured_image) is stored.
        unset($validated['image_file']);

        BlogPost::create($validated);

        return redirect()->route('admin.blog.index')->with('success', 'Blog article published successfully!');
    }

    public function edit($id)
    {
        $post = BlogPost::findOrFail($id);
        return view('admin.blog.edit', compact('post'));
    }

    public function update(Request $request, $id)
    {
        $post = BlogPost::findOrFail($id);

        $validated = $request->validate([
            'title'            => 'required|string|max:255',
            'category'         => 'required|string|max:100',
            'excerpt'          => 'nullable|string|max:1000',
            'content'          => 'required|string',
            'featured_image'   => 'nullable|string|max:500',
            'image_file'       => 'nullable|image|max:3072',
            'author_name'      => 'nullable|string|max:150',
            'is_published'     => 'boolean',
            'is_featured'      => 'boolean',
            'meta_title'       => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
        ]);

        $validated['is_published'] = $request->has('is_published');
        $validated['is_featured'] = $request->has('is_featured');

        if ($validated['is_published'] && ! $post->published_at) {
            $validated['published_at'] = now();
        }

        if ($request->hasFile('image_file') && $request->file('image_file')->isValid()) {
            $path = $request->file('image_file')->store('uploads/blog', 'public');
            $validated['featured_image'] = asset('storage/' . $path);
        }
        // The upload itself is not a column: only its saved address (featured_image) is stored.
        unset($validated['image_file']);

        $post->update($validated);

        return redirect()->route('admin.blog.index')->with('success', 'Blog article updated successfully!');
    }

    public function destroy($id)
    {
        $post = BlogPost::findOrFail($id);
        $post->delete();

        return redirect()->route('admin.blog.index')->with('success', 'Article deleted.');
    }

    public function togglePublish($id)
    {
        $post = BlogPost::findOrFail($id);
        $post->is_published = ! $post->is_published;
        if ($post->is_published && ! $post->published_at) {
            $post->published_at = now();
        }
        $post->save();

        return back()->with('success', 'Article status updated.');
    }

    public function toggleFeature($id)
    {
        $post = BlogPost::findOrFail($id);
        $post->is_featured = ! $post->is_featured;
        $post->save();

        return back()->with('success', 'Featured status updated.');
    }
}
