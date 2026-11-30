{{--
    Multi-select from an option list (amenities, room facilities ...).
    Shows every active option of the list plus anything already selected; a value typed
    in the box is added as a new chip once, and saved to the list when the form is saved.
--}}
@props([
    'name',                 // e.g. "amenities[]"
    'group',                // App\Models\CatalogOption group
    'selected' => [],
    'label' => null,
    'help' => null,
    'placeholder' => 'Search or add…',
    'icon' => 'fa-magnifying-glass',
])
@php
    $catalog = app(\App\Services\Catalog\CatalogService::class);
    // Selected values in the list's spelling (an old "wifi" shows as the "Free WiFi" chip).
    $chosen = [];
    foreach ((array) $selected as $v) {
        if (is_scalar($v) && trim((string) $v) !== '') {
            $canon = $catalog->find($group, (string) $v)?->label ?? trim((string) $v);
            $chosen[mb_strtolower($canon)] = $canon;
        }
    }
    $options = $catalog->options($group);
    $listed  = $options->mapWithKeys(fn ($o) => [mb_strtolower($o->label) => true])->all();
@endphp
<div class="lf-chips lf-ms" data-chips data-name="{{ $name }}" data-group="{{ $group }}" data-placeholder="{{ $placeholder }}">
    {{-- Always posts the list, so unticking every option saves "none" instead of keeping the old list. --}}
    <input type="hidden" name="{{ $name }}" value="">
    @if($label)
        <div class="form-label d-flex justify-content-between align-items-center">
            <span>{{ $label }}</span>
            <span class="opt"><span data-chips-count>0</span> selected</span>
        </div>
    @endif
    <div class="input-group">
        <span class="input-group-text lf-ig-icon"><i class="fa-solid {{ $icon }}"></i></span>
        <button type="button" class="form-select text-start lf-ms-trigger" data-ms-trigger aria-expanded="false">
            <span class="lf-ms-text" data-ms-text>{{ $placeholder }}</span>
        </button>
        <button type="button" class="btn lf-add-opt-btn" data-chips-add data-title="Add {{ strtolower($label ?? 'option') }}" title="Add new {{ strtolower($label ?? 'option') }}">
            <i class="fa-solid fa-plus"></i>
        </button>
    </div>
    <div class="lf-ms-menu" data-ms-menu hidden>
        <div class="lf-ms-search">
            <input type="search" class="form-control form-control-sm" data-chips-search placeholder="Search {{ strtolower($label ?? 'options') }}…" autocomplete="off">
        </div>
        <div class="lf-ms-list" data-chips-list>
            @foreach($options as $opt)
                <label class="lf-chip">
                    <input type="checkbox" name="{{ $name }}" value="{{ $opt->label }}" @checked(isset($chosen[mb_strtolower($opt->label)]))>
                    @if($opt->icon)<i class="fa-solid {{ $opt->icon }}" aria-hidden="true"></i>@endif
                    <span>{{ $opt->label }}</span>
                </label>
            @endforeach
            {{-- Selected values that are not (or no longer) an active option. --}}
            @foreach($chosen as $lower => $value)
                @continue(isset($listed[$lower]))
                <label class="lf-chip">
                    <input type="checkbox" name="{{ $name }}" value="{{ $value }}" checked>
                    <span>{{ $value }}</span>
                </label>
            @endforeach
        </div>
        <div class="lf-ms-foot">
            <span data-chips-empty hidden>No options yet — click + to add.</span>
            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none ms-auto" data-chips-all="0">Clear all</button>
        </div>
    </div>
    @if($help)<div class="form-text">{{ $help }}</div>@endif
</div>
