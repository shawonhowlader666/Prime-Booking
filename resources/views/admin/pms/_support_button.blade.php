@if($hotel->state === 'open')
<button type="button" class="btn-table-action primary" data-bs-toggle="modal" data-bs-target="#supportModal" data-action="{{ route('admin.pms.support-login', $hotel) }}" data-name="{{ $hotel->name }}"><i class="fa-solid fa-right-to-bracket"></i> Login to PMS</button>
@endif
