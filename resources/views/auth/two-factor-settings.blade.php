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
<main class="container py-5" style="max-width: 560px;">
    <a href="{{ $backUrl }}" class="small text-secondary text-decoration-none">&larr; Back to dashboard</a>
    <div class="card shadow-sm border-0 mt-2">
        <div class="card-body p-4">
            <h1 class="h5 fw-bold mb-1">Two-step sign-in</h1>
            <p class="text-secondary small mb-4">{{ $user->email }} · After your password, you also enter a code from an authenticator app (Google Authenticator, Microsoft Authenticator, Authy or 1Password). A stolen password alone is then not enough to get in.</p>

            @if(session('success'))<div class="alert alert-success small" role="status">{{ session('success') }}</div>@endif

            @if($recoveryCodes)
                <div class="alert alert-warning" role="alert">
                    <div class="fw-semibold mb-2">Your recovery codes — shown only once</div>
                    <p class="small mb-2">Each code signs you in once if you lose your phone. Store them in a password manager or print them.</p>
                    <div class="row g-1 font-monospace">
                        @foreach($recoveryCodes as $rc)<div class="col-6">{{ $rc }}</div>@endforeach
                    </div>
                </div>
            @endif

            @if($enabled)
                <p class="mb-1"><span class="badge text-bg-success">On</span> since {{ $user->two_factor_confirmed_at?->timezone(site_tz())->format('d M Y, H:i') }}</p>
                <p class="small text-secondary">{{ $recoveryLeft }} recovery {{ $recoveryLeft === 1 ? 'code' : 'codes' }} left.</p>

                <h2 class="h6 fw-bold mt-4">Turn off</h2>
                <form method="POST" action="{{ route('two-factor.disable') }}" class="row g-2">
                    @csrf
                    <div class="col-sm-6">
                        <label class="form-label small" for="password">Password</label>
                        <input id="password" type="password" name="password" class="form-control" required autocomplete="current-password">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small" for="code">Current code</label>
                        <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" class="form-control @error('code') is-invalid @enderror" required maxlength="20">
                        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12"><button class="btn btn-outline-danger btn-sm">Turn off two-step sign-in</button></div>
                </form>
            @else
                <p class="mb-3"><span class="badge text-bg-secondary">Off</span></p>
                <ol class="small ps-3">
                    <li class="mb-2">Scan this QR code with your authenticator app.</li>
                    <li class="mb-2">Or type the key by hand: <code class="user-select-all">{{ trim(chunk_split($secret, 4, ' ')) }}</code></li>
                    <li>Enter the 6-digit code the app shows.</li>
                </ol>
                <div id="qr" class="my-3 d-flex justify-content-center" role="img" aria-label="QR code for your authenticator app"></div>

                <form method="POST" action="{{ route('two-factor.enable') }}" class="d-flex gap-2 align-items-start">
                    @csrf
                    <div class="flex-grow-1">
                        <label class="visually-hidden" for="code">Code from the app</label>
                        <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" class="form-control @error('code') is-invalid @enderror" placeholder="6-digit code" required maxlength="10">
                        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-primary fw-semibold">Turn on</button>
                </form>

                <script src="{{ asset('js/vendor/qrcode-generator-1.4.4.min.js') }}"></script>
                <script>
                    (function () {
                        var qr = qrcode(0, 'M');
                        qr.addData(@json($uri));
                        qr.make();
                        document.getElementById('qr').innerHTML = qr.createSvgTag({ cellSize: 5, margin: 2, scalable: false });
                    })();
                </script>
            @endif
        </div>
    </div>
</main>
</body>
</html>
