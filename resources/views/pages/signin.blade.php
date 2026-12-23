<x-lone title="Sign in">
    <p class="muted">{{ __('Hotel management for the whole team') }}</p>
    <form method="POST" action="{{ route('login.post') }}">
        @csrf
        <x-field name="email" label="Email" type="email" required autofocus autocomplete="username" />
        <x-field name="password" label="Password" type="password" required autocomplete="current-password" />
        <label class="check"><input type="checkbox" name="remember" value="1"> {{ __('Keep me signed in') }}</label>
        <button class="btn go">{{ __('Sign in') }}</button>
        <a href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
    </form>
    <form method="POST" action="{{ route('language') }}">@csrf<button class="link" name="locale" value="{{ app()->getLocale() === 'bn' ? 'en' : 'bn' }}">{{ app()->getLocale() === 'bn' ? 'English' : 'বাংলা' }}</button></form>
</x-lone>
