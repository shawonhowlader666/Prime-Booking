<x-lone title="Choose a password">
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-field name="email" label="Email" type="email" :value="$email" required readonly autocomplete="username" />
        <x-field name="password" label="New password" type="password" required autocomplete="new-password" hint="At least 8 characters, with a letter and a number." />
        <x-field name="password_confirmation" label="Repeat password" type="password" required autocomplete="new-password" />
        <button class="btn go">{{ __('Save password') }}</button>
    </form>
</x-lone>
