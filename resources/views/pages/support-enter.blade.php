<x-lone title="Prime Booking support">
    <p class="muted">{{ __('You are about to open a hotel for support. The hotel can see this visit in its activity log.') }}</p>
    <form method="POST" action="{{ route('support.login', $token) }}">@csrf<button class="btn go">{{ __('Open hotel') }}</button></form>
</x-lone>
