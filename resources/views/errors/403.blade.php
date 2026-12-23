@php($plan = $exception->getMessage() === \App\Support\Menus::REFUSED)
<x-lone title="You cannot open this page"><p class="muted">{{ $plan ? __(\App\Support\Menus::REFUSED) : __('Your role does not include it. Ask the hotel owner.') }}</p><a class="btn go" href="{{ url('/') }}">{{ __('Go to start') }}</a></x-lone>
