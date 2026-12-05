{{-- One room offer ("rate plan") row. Field names are set by the repeater script (rate_plans[i][field]). --}}
@php
    $i = $loop->index ?? 0;
    $adj = $row['adjustment'] ?? '';
    if (is_numeric($adj) && (float) $adj == (int) $adj) {
        $adj = (int) $adj;
    }
    $refundable = (string) (isset($row['refundable']) ? (int) filter_var($row['refundable'], FILTER_VALIDATE_BOOLEAN) : 1);
@endphp
<div class="lf-rep-row lf-rep-row--plans" data-repeater-item>
    <input type="hidden" data-field="id" name="rate_plans[{{ $i }}][id]" value="{{ $row['id'] ?? '' }}">
    <input type="text" class="form-control" data-field="name" name="rate_plans[{{ $i }}][name]" value="{{ $row['name'] ?? '' }}" maxlength="120" placeholder="e.g. Breakfast included" aria-label="Offer name" required>
    <select class="form-select" data-field="meal_plan" name="rate_plans[{{ $i }}][meal_plan]" aria-label="Meals">
        @foreach(\App\Models\RoomRatePlan::MEAL_PLANS as $k => $lbl)
            <option value="{{ $k }}" @selected(($row['meal_plan'] ?? 'room_only') === $k)>{{ $lbl }}</option>
        @endforeach
    </select>
    <select class="form-select" data-field="refundable" name="rate_plans[{{ $i }}][refundable]" aria-label="Refund">
        <option value="1" @selected($refundable === '1')>Free cancellation</option>
        <option value="0" @selected($refundable === '0')>Non-refundable</option>
    </select>
    <input type="number" class="form-control" data-field="adjustment" name="rate_plans[{{ $i }}][adjustment]" value="{{ $adj }}" step="0.01" placeholder="+800 or -10" aria-label="Price change">
    <select class="form-select" data-field="adjustment_type" name="rate_plans[{{ $i }}][adjustment_type]" aria-label="Price change unit">
        @foreach(\App\Models\RoomRatePlan::ADJUSTMENT_TYPES as $k => $lbl)
            <option value="{{ $k }}" @selected(($row['adjustment_type'] ?? 'fixed') === $k)>{{ $lbl }}</option>
        @endforeach
    </select>
    <select class="form-select" data-field="status" name="rate_plans[{{ $i }}][status]" aria-label="Offer visibility">
        <option value="active" @selected(($row['status'] ?? 'active') !== 'inactive')>On sale</option>
        <option value="inactive" @selected(($row['status'] ?? '') === 'inactive')>Hidden</option>
    </select>
    <button type="button" class="btn btn-outline-danger" data-repeater-remove aria-label="Remove offer"><i class="fa-solid fa-xmark"></i></button>
    <input type="text" class="form-control lf-rep-wide" data-field="cancellation_policy" name="rate_plans[{{ $i }}][cancellation_policy]" value="{{ $row['cancellation_policy'] ?? '' }}" maxlength="2000" placeholder="Cancellation terms of this offer, e.g. Free cancellation until 3 days before check-in" aria-label="Cancellation terms">
    <input type="text" class="form-control lf-rep-wide" data-field="inclusions" name="rate_plans[{{ $i }}][inclusions]" value="{{ $row['inclusions'] ?? '' }}" maxlength="1000" list="pbRateInclusionOptions" placeholder="Included with this offer, comma separated, e.g. Parking, Welcome drink, Express check-in" aria-label="Included with this offer">
</div>
