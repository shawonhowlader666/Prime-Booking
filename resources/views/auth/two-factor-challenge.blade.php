<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Two-step sign-in — {{ \App\Models\SiteSetting::get('site_name') ?: 'Prime Booking' }}</title>
    @include('partials.panel-i18n-head')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    @include('partials.panel-lang-toggle', ['floating' => true])
<main class="container py-5" style="max-width: 420px;">
    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <h1 class="h5 fw-bold mb-2">Two-step sign-in</h1>
            <p class="text-secondary small mb-4">Open your authenticator app and enter the 6-digit code for this account. Lost your phone? Enter one of your recovery codes instead.</p>

            <form method="POST" action="{{ route('two-factor.verify') }}" novalidate>
                @csrf
                <label for="code" class="form-label small fw-semibold">Code</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus required maxlength="20"
                       class="form-control form-control-lg text-center @error('code') is-invalid @enderror" placeholder="123 456" aria-describedby="code-help">
                @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div id="code-help" class="form-text">Codes change every 30 seconds.</div>
                <button type="submit" class="btn btn-primary w-100 mt-3 fw-semibold">Verify and sign in</button>
            </form>

            <div class="text-center mt-3">
                <a href="{{ route('signin') }}" class="small text-secondary">Start again</a>
            </div>
        </div>
    </div>
</main>
</body>
</html>
