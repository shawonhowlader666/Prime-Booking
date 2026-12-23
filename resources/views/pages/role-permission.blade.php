@php($owner = $current['key'] === 'HOTEL_OWNER')
<x-layout title="Roles & permissions">
    <x-slot:actions><button class="btn go" data-open="add">{{ __('Add role') }}</button></x-slot:actions>
    <nav class="tabs">@foreach($roles as $role)<a href="{{ route('admin.role.permission', ['role' => $role['key']]) }}" @if($role['key'] === $current['key']) aria-current="page" @endif>{{ __($role['name']) }} ({{ $counts[$role['key']] ?? 0 }})</a>@endforeach</nav>
    @if($owner)<p class="muted">{{ __('The owner role always has full access.') }}</p>@endif
    <form method="POST" action="{{ route('admin.role.permission.save') }}">@csrf<input type="hidden" name="role" value="{{ $current['key'] }}">
        @foreach($permissions as $module => $list)<fieldset class="card" style="padding:0" @disabled($owner)><header><h2>{{ __($module) }}</h2></header><div class="body checks">@foreach($list as $p)<label class="check"><input type="checkbox" name="permissions[]" value="{{ $p['name'] }}" @checked(in_array($p['name'], $current['permissions'], true))> {{ __($p['label']) }}</label>@endforeach</div></fieldset>@endforeach
        @unless($owner)<button class="btn go">{{ __('Save') }}</button>@endunless</form>
    @unless($current['builtin'])<br><form method="POST" action="{{ route('admin.role.destroy', $current['key']) }}" data-sure="{{ __('Remove this role?') }}">@csrf @method('DELETE')<button class="btn stop">{{ __('Remove role') }}</button></form>@endunless
    <x-modal id="add" title="Add role" :action="route('admin.role.create')"><div class="fields"><x-field name="name" label="Name" required hint="Example: Restaurant, Security, Driver" /><x-field name="description" label="Details" /></div></x-modal>
</x-layout>
