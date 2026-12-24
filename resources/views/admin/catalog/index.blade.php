@extends('layouts.admin')
@section('title', 'Listing options | PRIME BOOKING Admin')

@section('head')
    <link rel="stylesheet" href="{{ asset('css/listing-form.css') }}?v={{ @filemtime(public_path('css/listing-form.css')) }}">
@endsection

@php
    use App\Models\CatalogOption as Opt;
    $meta = Opt::GROUPS[$group];
    $others = $options->pluck('label', 'id');
    $isGallery = in_array($group, Opt::KEYED, true);
    $isType = $group === Opt::PROPERTY_TYPE;
@endphp

@section('content')
<div class="page-header-card">
    <div class="tba-head"><h1 class="page-title m-0">Listing options</h1></div>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house"></i> Dashboard</a>
        <span class="sep">-</span><span>CMS &amp; Content</span>
        <span class="sep">-</span><strong style="color:#333;">Listing options</strong>
    </div>
</div>
<div class="page-content-area lf">
    <p class="tba-note">The lists admins and vendors pick from in the hotel and room forms. A value typed in a form that is not here yet is added automatically — once.</p>

    @if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger py-2">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger py-2">{{ implode(' ', $errors->all()) }}</div>@endif

    <div class="lf-layout">
        <nav class="lf-nav" aria-label="Lists">
            @foreach(Opt::GROUPS as $key => $g)
                <a href="{{ route('admin.catalog.index', ['group' => $key]) }}" class="{{ $key === $group ? 'active' : '' }} d-flex justify-content-between">
                    <span>{{ $g['label'] }}</span><span class="text-muted">{{ $counts[$key] ?? 0 }}</span>
                </a>
            @endforeach
        </nav>

        <div>
            {{-- Phone: list switcher --}}
            <form method="GET" class="d-lg-none mb-3">
                <select name="group" class="form-select" onchange="this.form.submit()" aria-label="List">
                    @foreach(Opt::GROUPS as $key => $g)
                        <option value="{{ $key }}" @selected($key === $group)>{{ $g['label'] }} ({{ $counts[$key] ?? 0 }})</option>
                    @endforeach
                </select>
            </form>

            <section class="lf-card">
                <h2><i class="fa-solid fa-list"></i> {{ $meta['label'] }}</h2>
                <p class="lf-card-help">{{ $meta['help'] }} {{ $meta['vendor'] ? 'Vendors can add to this list from their forms.' : 'Only admins add to this list.' }}</p>

                <form method="POST" action="{{ route('admin.catalog.store') }}" class="row g-2 align-items-end mb-3">
                    @csrf
                    <input type="hidden" name="group" value="{{ $group }}">
                    <div class="col-md-6">
                        <label class="form-label" for="new_label">New option</label>
                        <input id="new_label" name="label" class="form-control" maxlength="120" required placeholder="Name exactly as guests should read it">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="new_icon">Icon<span class="opt">optional, e.g. fa-wifi</span></label>
                        <input id="new_icon" name="icon" class="form-control" maxlength="60" pattern="fa-[a-z0-9-]+">
                    </div>
                    <div class="col-md-3"><button class="btn btn-primary w-100">Add</button></div>
                </form>

                @if($options->isEmpty())
                    <p class="text-muted mb-0">Nothing on this list yet.</p>
                @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0" style="font-size:13px">
                        <thead class="table-light">
                            <tr>
                                <th style="min-width:220px">Name</th>
                                @if($isGallery)<th>Key</th>@endif
                                @if($isType)<th style="min-width:200px">Search</th>@endif
                                <th style="min-width:105px">Icon</th>
                                <th style="min-width:90px">Order</th>
                                <th style="width:90px">Used by</th>
                                <th style="width:140px">Shown</th>
                                <th style="min-width:200px">Merge into</th>
                                <th style="width:70px"></th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach($options as $o)
                            @php $used = $usage[$o->id] ?? 0; $formId = 'opt' . $o->id; @endphp
                            <tr class="{{ $o->is_active ? '' : 'table-secondary' }}">
                                <td>
                                    <form id="{{ $formId }}" method="POST" action="{{ route('admin.catalog.update', $o->id) }}" @if($isType) enctype="multipart/form-data" @endif>@csrf @method('PUT')</form>
                                    <input form="{{ $formId }}" name="label" value="{{ $o->label }}" class="form-control form-control-sm" maxlength="120" required aria-label="Name">
                                    @if($o->creator)<div class="form-text">added by {{ $o->creator->name }}{{ $o->creator->role === 'vendor' ? ' (vendor)' : '' }}</div>@endif
                                </td>
                                @if($isGallery)<td><code>{{ $o->slug }}</code></td>@endif
                                @if($isType)
                                <td>
                                    <input form="{{ $formId }}" type="hidden" name="search_settings" value="1">
                                    @foreach(Opt::SEARCH_TABS as $tabKey => $tabName)
                                        <div class="form-check m-0">
                                            <input form="{{ $formId }}" class="form-check-input" type="checkbox" name="search_tabs[]" value="{{ $tabKey }}" id="{{ $formId }}_{{ $tabKey }}" @checked(in_array($tabKey, $o->searchTabs(), true))>
                                            <label class="form-check-label" for="{{ $formId }}_{{ $tabKey }}">“{{ $tabName }}” tab</label>
                                        </div>
                                    @endforeach
                                    <div class="form-check m-0">
                                        <input form="{{ $formId }}" class="form-check-input" type="checkbox" name="entire_home" value="1" id="{{ $formId }}_eh" @checked($o->isEntireHome())>
                                        <label class="form-check-label" for="{{ $formId }}_eh">Entire home</label>
                                    </div>
                                    <div class="border-top mt-2 pt-2">
                                        <div class="form-check m-0">
                                            <input form="{{ $formId }}" class="form-check-input" type="checkbox" name="home_card" value="1" id="{{ $formId }}_hc" @checked($o->isHomeCard())>
                                            <label class="form-check-label" for="{{ $formId }}_hc">Card on home page</label>
                                        </div>
                                        <input form="{{ $formId }}" name="home_label" value="{{ $o->meta['home_label'] ?? '' }}" class="form-control form-control-sm mt-1" maxlength="60" placeholder="Card title (default: name)" aria-label="Home card title">
                                        <div class="d-flex gap-1 mt-1 align-items-center">
                                            @if($o->homeImage() !== '')<img src="{{ $o->homeImageUrl() }}" alt="" style="width:44px;height:30px;object-fit:cover;border-radius:4px;">@endif
                                            <input form="{{ $formId }}" type="file" name="home_image_file" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm" aria-label="Home card picture">
                                        </div>
                                        <input form="{{ $formId }}" type="number" name="home_order" value="{{ $o->meta['home_order'] ?? '' }}" min="0" class="form-control form-control-sm mt-1" placeholder="Card order" aria-label="Home card order">
                                    </div>
                                </td>
                                @endif
                                <td><input form="{{ $formId }}" name="icon" value="{{ $o->icon }}" class="form-control form-control-sm" maxlength="60" pattern="fa-[a-z0-9-]+" aria-label="Icon"></td>
                                <td><input form="{{ $formId }}" type="number" name="sort_order" value="{{ $o->sort_order }}" min="0" class="form-control form-control-sm" aria-label="Order"></td>
                                <td>{{ $used }} {{ $used === 1 ? 'listing' : 'listings' }}</td>
                                <td>
                                    <input form="{{ $formId }}" type="hidden" name="is_active" value="0">
                                    <div class="d-flex align-items-center gap-2">
                                    <div class="form-check form-switch m-0">
                                        <input form="{{ $formId }}" class="form-check-input" type="checkbox" name="is_active" value="1" @checked($o->is_active) aria-label="Offered in forms">
                                    </div>
                                    <button form="{{ $formId }}" class="btn-tbl-copy">Save</button>
                                    </div>
                                </td>
                                <td>
                                    @if(!$o->isBuiltInGalleryTab() && $others->count() > 1)
                                        <form method="POST" action="{{ route('admin.catalog.merge', $o->id) }}" class="d-flex gap-1" onsubmit="return confirm({{ Js::from('Replace "' . $o->label . '" with the chosen option on every listing, then delete it?') }})">
                                            @csrf
                                            {{-- The choices are written once (template below) and copied in when the box is opened:
                                                 writing the whole list into every row made this page grow with the square of the list. --}}
                                            <select name="into" class="form-select form-select-sm" required aria-label="Merge into" data-merge-self="{{ $o->id }}">
                                                <option value="">Choose…</option>
                                            </select>
                                            <button class="btn-tbl-copy">Merge</button>
                                        </form>
                                    @endif
                                </td>
                                <td>
                                    @if(!$o->isBuiltInGalleryTab() && $used === 0)
                                        <form method="POST" action="{{ route('admin.catalog.destroy', $o->id) }}" onsubmit="return confirm('Delete this option?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger py-0" aria-label="Delete {{ $o->label }}"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <template id="pbMergeChoices">@foreach($others as $id => $lbl)<option value="{{ $id }}">{{ $lbl }}</option>@endforeach</template>
                @if($isType)<p class="form-text mt-2 mb-0">Search: the search-bar tabs that list this type (the Hotels tab lists every property), and whether the "Entire homes" box includes it. The search sidebar lists every type its results contain.</p>@endif
                <p class="form-text mt-2 mb-0">Renaming changes the value on every listing that uses it. Hidden options are no longer offered in forms but stay on listings. Options in use cannot be deleted — merge them instead.</p>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
// "Merge into": fill a row's box from the shared list the first time it is used, leaving out the row's own option.
(function () {
    var source = document.getElementById('pbMergeChoices');
    if (!source) return;
    function fill(select) {
        if (select.dataset.mergeFilled) return;
        select.dataset.mergeFilled = '1';
        var own = select.dataset.mergeSelf;
        var choices = source.content.cloneNode(true);
        Array.prototype.forEach.call(choices.querySelectorAll('option'), function (option) {
            if (option.value === own) option.remove();
        });
        select.appendChild(choices);
    }
    ['focusin', 'pointerdown', 'touchstart'].forEach(function (eventName) {
        document.addEventListener(eventName, function (e) {
            var select = e.target && e.target.closest ? e.target.closest('select[data-merge-self]') : null;
            if (select) fill(select);
        }, true);
    });
})();
</script>
@endsection
