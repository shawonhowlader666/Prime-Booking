<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<body style="font-family:Arial,sans-serif;font-size:15px;line-height:1.6;color:#1f2937">
<p>{{ __('Hello :name,', ['name' => $name]) }}</p>
<p>{{ __('Use this button to choose a new password for :hotel.', ['hotel' => $hotel]) }}</p>
<p><a href="{{ $url }}" style="display:inline-block;background:#0b6bcb;color:#fff;padding:10px 18px;border-radius:4px;text-decoration:none">{{ __('Choose a password') }}</a></p>
<p>{{ __('The link works for :minutes minutes. If you did not ask for it, do nothing.', ['minutes' => $minutes]) }}</p>
<p style="font-size:13px;color:#6b7280;word-break:break-all">{{ $url }}</p>
<p>{{ $hotel }}</p>
</body>
</html>
