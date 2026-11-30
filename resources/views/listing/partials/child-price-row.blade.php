{{-- One "Child prices by age" row. Field names are set by the repeater script (child_price_rules[i][field]). --}}
@php
    $i = $loop->index ?? 0;
    $price = $row['price'] ?? '';
    if (is_numeric($price) && (float) $price == (int) $price) {
        $price = (int) $price;
    }
@endphp
<div class="lf-rep-row lf-rep-row--kids" data-repeater-item>
    <input type="number" class="form-control" data-field="from" name="child_price_rules[{{ $i }}][from]" value="{{ $row['from'] ?? '' }}" min="0" max="20" placeholder="0" aria-label="Age from" required>
    <input type="number" class="form-control" data-field="to" name="child_price_rules[{{ $i }}][to]" value="{{ $row['to'] ?? '' }}" min="0" max="20" placeholder="5" aria-label="Age to" required>
    <input type="number" class="form-control" data-field="price" name="child_price_rules[{{ $i }}][price]" value="{{ $price }}" min="0" step="1" placeholder="Free" aria-label="Price per night">
    <input type="text" class="form-control" data-field="note" name="child_price_rules[{{ $i }}][note]" value="{{ $row['note'] ?? '' }}" maxlength="150" placeholder="e.g. Includes breakfast" aria-label="Note">
    <button type="button" class="btn btn-outline-danger" data-repeater-remove aria-label="Remove age range"><i class="fa-solid fa-xmark"></i></button>
</div>
