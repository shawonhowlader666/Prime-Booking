{{-- Header of an admin create/edit page: same bar, breadcrumb and Back button as the list pages. --}}
@props(['title', 'back', 'section'])
<div class="page-header-card">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <h1 class="page-title m-0">{{ $title }}</h1>
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <a href="{{ $back }}" class="btn-tbl-copy"><i class="fa-solid fa-arrow-left"></i> <span>Back</span></a>
            {{ $slot }}
        </div>
    </div>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house"></i> Dashboard</a>
        <span class="sep">-</span><a href="{{ $back }}">{{ $section }}</a>
        <span class="sep">-</span><strong style="color:#333;">{{ $title }}</strong>
    </div>
</div>
