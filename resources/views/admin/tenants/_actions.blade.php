{{-- Everything an admin can do with one vendor, for the 3-dot menu of the list --}}
@php $user = $tenant->user; $super = auth()->user()->isSuperAdmin(); @endphp
@if($tenant->state()[0] === 'Deleted')
    <form action="{{ route('admin.tenants.restore', $tenant->id) }}" method="POST" class="d-inline m-0">@csrf<button class="btn-table-action success"><i class="fa-solid fa-rotate-left"></i> Put back</button></form>
@else
    @if($super && $user && ! $user->isBlocked())
        <form action="{{ route('admin.users.impersonate', $user->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('You will see the vendor panel as this vendor. Everything you do is logged. Continue?');">@csrf<button class="btn-table-action primary"><i class="fa-solid fa-right-to-bracket"></i> Log in as vendor</button></form>
    @endif
    @if($user)<a href="{{ route('admin.users.show', $user->id) }}" class="btn-table-action"><i class="fa-solid fa-eye"></i> View details</a>@endif
    <button type="button" class="btn-table-action" data-bs-toggle="modal" data-bs-target="#vendorModal" data-action="{{ route('admin.tenants.update', $tenant->id) }}" data-values="{{ json_encode($tenant->only(['name', 'owner_name', 'email', 'phone', 'saas_plan', 'commission_rate', 'notes'])) }}"><i class="fa-solid fa-pen"></i> Edit vendor &amp; plan</button>
    <a href="{{ route('admin.tenants.menus', $tenant->id) }}" class="btn-table-action"><i class="fa-solid fa-list-check"></i> Menus &amp; submenus</a>
    @if($super)
        <button type="button" class="btn-table-action" data-bs-toggle="modal" data-bs-target="#passwordModal" data-action="{{ route('admin.tenants.password', $tenant->id) }}" data-title="{{ $user ? 'New password' : 'Create login' }}: {{ $tenant->name }}" data-email="{{ $tenant->email }}"><i class="fa-solid fa-key"></i> {{ $user ? 'Change password' : 'Create login' }}</button>
    @endif
    @if($user)
        <a href="{{ route('admin.properties.index', ['source' => $user->id]) }}" class="btn-table-action"><i class="fa-solid fa-hotel"></i> Hotels</a>
        <a href="{{ route('admin.accounts.ledger', ['vendor_id' => $user->id]) }}" class="btn-table-action"><i class="fa-solid fa-file-invoice-dollar"></i> Statement &amp; ledger</a>
    @endif
    @if($super)<a href="{{ route('admin.pms.index', ['search' => $tenant->email]) }}" class="btn-table-action"><i class="fa-solid fa-desktop"></i> Hotel PMS account</a>@endif
    @if($user)
        <form action="{{ route('admin.tenants.toggle', $tenant->id) }}" method="POST" class="d-inline m-0" @if(! $user->isBlocked()) onsubmit="return confirm('This vendor is signed out, cannot sign in, and their hotels leave the site. Ban?');" @endif>@csrf<button class="btn-table-action {{ $user->isBlocked() ? 'success' : 'danger' }}"><i class="fa-solid {{ $user->isBlocked() ? 'fa-play' : 'fa-ban' }}"></i> {{ $user->isBlocked() ? 'Remove ban' : 'Ban vendor' }}</button></form>
    @endif
    <form action="{{ route('admin.tenants.destroy', $tenant->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('The vendor cannot sign in any more and leaves this list. Bookings and payments are kept, and you can put it back. Delete?');">@csrf @method('DELETE')<button class="btn-table-action danger"><i class="fa-solid fa-trash"></i> Delete</button></form>
@endif
