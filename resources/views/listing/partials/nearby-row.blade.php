{{-- One "What's nearby" row. Field names are set by the repeater script (nearby_places[i][field]). --}}
@php $i = $loop->index ?? 0; @endphp
<div class="lf-rep-row" data-repeater-item>
    <input type="text" class="form-control" data-field="name" name="nearby_places[{{ $i }}][name]" value="{{ $row['name'] ?? '' }}" placeholder="e.g. Sugandha Beach" maxlength="150" aria-label="Place name">
    <input type="number" class="form-control" data-field="distance" name="nearby_places[{{ $i }}][distance]" value="{{ $row['distance'] ?? '' }}" min="0" step="any" placeholder="1.2" aria-label="Distance">
    <select class="form-select" data-field="unit" name="nearby_places[{{ $i }}][unit]" aria-label="Unit">
        <option value="km" @selected(($row['unit'] ?? 'km') === 'km')>km</option>
        <option value="m" @selected(($row['unit'] ?? '') === 'm')>m</option>
    </select>
    <select class="form-select" data-field="category" name="nearby_places[{{ $i }}][category]" aria-label="Place type">
        <option value="">Type…</option>
        @foreach($cats as $c)
            <option value="{{ $c }}" @selected(($row['category'] ?? '') === $c)>{{ \Illuminate\Support\Str::headline($c) }}</option>
        @endforeach
    </select>
    <button type="button" class="btn btn-outline-danger" data-repeater-remove aria-label="Remove place"><i class="fa-solid fa-xmark"></i></button>
</div>
