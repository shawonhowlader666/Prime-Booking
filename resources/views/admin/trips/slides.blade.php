@extends('admin.trips.layout')
@section('trip_title', 'Slides')

@section('trip_total', $slides->count() . ' slides')

@section('trip')
@php $may = fn (string $route, string $method) => \App\Services\Auth\AdminAccess::canRoute(auth()->user(), $route, $method); @endphp
<x-trips.admin.stats :cards="[['All Slides', $slides->count(), 'fa-images', '#7367F0'], ['On the Board', $slides->where('is_active', true)->count(), 'fa-eye', '#28C76F'], ['Switched Off', $slides->where('is_active', false)->count(), 'fa-eye-slash', '#FF9F43']]" />
@if($may('admin.trips.slides.store', 'POST'))
<div class="tba-card"><h3><i class="fa-solid fa-plus"></i> Add a slide</h3><div class="tba-pad">
    <form method="post" action="{{ route('admin.trips.slides.store') }}" enctype="multipart/form-data" class="row g-3 align-items-end">@csrf
        <div class="col-md-4"><label class="form-label" for="ni">Picture (wide, up to {{ $maxMb }} MB)</label><input class="form-control" id="ni" type="file" name="image" accept="image/jpeg,image/png,image/webp" required></div>
        <div class="col-md-3"><label class="form-label" for="nt">Place or text (optional)</label><input class="form-control" id="nt" name="title" maxlength="100" value="{{ old('title') }}"></div>
        <div class="col-md-3"><label class="form-label" for="nl">Link (optional)</label><input class="form-control" id="nl" name="link" maxlength="250" value="{{ old('link') }}" placeholder="/trip-board?q=Sundarbans"></div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Add slide</button></div>
    </form>
</div></div>
@endif
<div class="tba-card"><h3><i class="fa-solid fa-images"></i> Slides on the board ({{ $slides->count() }})</h3>
    @forelse($slides as $slide)
        <div class="tba-pad" style="display:flex; gap:18px; flex-wrap:wrap; align-items:flex-start; border-top:1px solid #edf2f7;">
            <img src="{{ $slide->url }}" alt="{{ $slide->title }}" loading="lazy" style="width:210px; aspect-ratio:16/9; object-fit:cover; border-radius:8px; {{ $slide->is_active ? '' : 'opacity:.45;' }}">
            <form method="post" action="{{ route('admin.trips.slides.update', $slide->id) }}" enctype="multipart/form-data" class="row g-3" style="flex:1 1 420px;">@csrf @method('PUT')
                <div class="col-md-5"><label class="form-label" for="t{{ $slide->id }}">Place or text</label><input class="form-control" id="t{{ $slide->id }}" name="title" maxlength="100" value="{{ $slide->title }}"></div>
                <div class="col-md-5"><label class="form-label" for="l{{ $slide->id }}">Link</label><input class="form-control" id="l{{ $slide->id }}" name="link" maxlength="250" value="{{ $slide->link }}"></div>
                <div class="col-md-2"><label class="form-label" for="s{{ $slide->id }}">Order</label><input class="form-control" id="s{{ $slide->id }}" type="number" min="0" max="999" name="sort_order" value="{{ $slide->sort_order }}"></div>
                <div class="col-md-5"><label class="form-label" for="i{{ $slide->id }}">Change picture</label><input class="form-control" id="i{{ $slide->id }}" type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>
                <div class="col-md-7" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap;">
                    <label style="display:flex; gap:8px; align-items:center; margin:0; height:38px;"><input type="checkbox" name="is_active" value="1" @checked($slide->is_active)> Show on board</label>
                    @if($may('admin.trips.slides.update', 'PUT'))<button class="btn btn-primary">Save</button>@endif
                    @if($may('admin.trips.slides.destroy', 'DELETE'))<button class="btn btn-outline-danger" form="del{{ $slide->id }}">Delete</button>@endif
                </div>
            </form>
            <form id="del{{ $slide->id }}" method="post" action="{{ route('admin.trips.slides.destroy', $slide->id) }}" onsubmit="return confirm('Delete this slide?')">@csrf @method('DELETE')</form>
        </div>
    @empty
        <p class="text-center text-muted py-5 m-0">No slides. The board shows a plain green header.</p>
    @endforelse
</div>
@endsection
