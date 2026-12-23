@if($hotel->state === 'open')
<button type="button" class="btn-table-action success" data-bs-toggle="modal" data-bs-target="#extendModal" data-action="{{ route('admin.pms.extend', $hotel) }}" data-name="{{ $hotel->name }}"
    data-until="{{ $hotel->expires_on?->toDateString() }}"><i class="fa-solid fa-calendar-plus"></i> Change end date</button>
@endif
