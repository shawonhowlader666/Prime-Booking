<x-lone title="Forgot your password?">
    <p class="muted">{{ __('Enter your email. We send a link to choose a new password.') }}</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-field name="email" label="Email" type="email" required autofocus autocomplete="username" />
        <button class="btn go">{{ __('Send link') }}</button>
        <a href="{{ route('login') }}">{{ __('Back to sign in') }}</a>
    </form>
</x-lone>
