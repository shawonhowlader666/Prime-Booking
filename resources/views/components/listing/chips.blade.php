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
    'placeholder' => 'Search, or type a new one and press Enter',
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
<div class="lf-chips" data-chips data-name="{{ $name }}">
    @if($label)
        <div class="form-label d-flex justify-content-between align-items-center">
            <span>{{ $label }}</span>
            <span class="opt"><span data-chips-count>0</span> selected</span>
        </div>
    @endif
    <div class="lf-chips-tools">
        <input type="search" class="form-control form-control-sm" data-chips-search placeholder="{{ $placeholder }}" aria-label="Search {{ strtolower($label ?? 'options') }}">
        <button type="button" class="btn btn-sm btn-outline-primary" data-chips-add disabled>+ Add</button>
    </div>
    <div class="lf-chips-list" data-chips-list>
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
    <div class="lf-chips-meta">
        <span data-chips-empty hidden>No options yet — type one above and press Enter to add it.</span>
        <button type="button" data-chips-all="0">Clear all</button>
        @if($help)<span>{{ $help }}</span>@endif
    </div>
</div>
