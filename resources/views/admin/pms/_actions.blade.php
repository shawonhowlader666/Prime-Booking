{{-- Everything a super admin can do with one hotel, for the 3-dot menu of the list --}}
@if($hotel->trashed())
    <form action="{{ route('admin.pms.restore', $hotel->id) }}" method="POST" class="d-inline m-0">@csrf<button class="btn-table-action success"><i class="fa-solid fa-rotate-left"></i> Put back</button></form>
@else
    @include('admin.pms._support_button')
    <a href="{{ route('admin.pms.show', $hotel) }}" class="btn-table-action"><i class="fa-solid fa-eye"></i> View details</a>
    <a href="{{ route('admin.pms.edit', $hotel) }}" class="btn-table-action"><i class="fa-solid fa-pen"></i> Edit hotel &amp; plan</a>
    <a href="{{ route('admin.pms.control.show', [$hotel, 'tab' => 'menus']) }}" class="btn-table-action"><i class="fa-solid fa-list-check"></i> Menus &amp; submenus</a>
    @if($hotel->state === 'open')
        <a href="{{ route('admin.pms.control.show', [$hotel, 'tab' => 'roles']) }}" class="btn-table-action"><i class="fa-solid fa-user-shield"></i> Roles &amp; permissions</a>
        <a href="{{ route('admin.pms.control.show', [$hotel, 'tab' => 'staff']) }}" class="btn-table-action"><i class="fa-solid fa-users-gear"></i> Users &amp; passwords</a>
        <a href="{{ route('admin.pms.show', [$hotel, 'do' => 'payment']) }}" class="btn-table-action"><i class="fa-solid fa-money-bill"></i> Record payment</a>
        @include('admin.pms._extend_button')
        <form action="{{ route('admin.pms.password-link', $hotel) }}" method="POST" class="d-inline m-0">@csrf<button class="btn-table-action"><i class="fa-solid fa-key"></i> Owner password link</button></form>
        @php $banned = $hotel->subscription_status === 'SUSPENDED'; @endphp
        <form action="{{ route('admin.pms.suspend', $hotel) }}" method="POST" class="d-inline m-0" @if(! $banned) onsubmit="return confirm('Nobody of this hotel will be able to work in the PMS. Ban it?');" @endif>@csrf
            <input type="hidden" name="from" value="list"><input type="hidden" name="suspended" value="{{ $banned ? 0 : 1 }}">
            <button class="btn-table-action {{ $banned ? 'success' : 'danger' }}"><i class="fa-solid {{ $banned ? 'fa-play' : 'fa-ban' }}"></i> {{ $banned ? 'Remove ban' : 'Ban hotel' }}</button></form>
    @elseif($hotel->state === 'closed')
        <form action="{{ route('admin.pms.reopen', $hotel) }}" method="POST" class="d-inline m-0">@csrf<input type="hidden" name="from" value="list"><button class="btn-table-action success"><i class="fa-solid fa-box-open"></i> Open again</button></form>
    @else
        <form action="{{ route('admin.pms.open', $hotel) }}" method="POST" class="d-inline m-0">@csrf<button class="btn-table-action primary"><i class="fa-solid fa-rotate-right"></i> Open in the PMS now</button></form>
    @endif
    <button type="button" class="btn-table-action danger" data-bs-toggle="modal" data-bs-target="#deleteModal" data-action="{{ route('admin.pms.destroy', $hotel) }}" data-name="{{ $hotel->name }}" data-code="{{ $hotel->code }}"><i class="fa-solid fa-trash"></i> Delete</button>
@endif
