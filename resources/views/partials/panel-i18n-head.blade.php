{{--
    Panel language (admin + vendor). The server always renders English; public/js/panel-i18n.js
    shows the page in Bangla in place, with no reload. The pb_panel_lang cookie is set by that script,
    so it is read raw here: in Bangla mode the dictionary loads first and the page never flashes English.
--}}
@php
    $pbPanelBn = ($_COOKIE['pb_panel_lang'] ?? '') === 'bn';
    $pbDictUrl = asset('js/panel-i18n-bn.js') . '?v=' . @filemtime(public_path('js/panel-i18n-bn.js'));
@endphp
@if($pbPanelBn)
    <script src="{{ $pbDictUrl }}"></script>
@endif
<script src="{{ asset('js/panel-i18n.js') }}?v={{ @filemtime(public_path('js/panel-i18n.js')) }}" data-dict="{{ $pbDictUrl }}"></script>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    /* Bangla glyphs come from Hind Siliguri; Latin text keeps the panel font. */
    html.pb-lang-bn {
        --font-main: 'Barlow', 'Hind Siliguri', 'Noto Sans Bengali', 'Nirmala UI', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        --font-heading: 'Barlow', 'Hind Siliguri', 'Noto Sans Bengali', 'Nirmala UI', -apple-system, BlinkMacSystemFont, sans-serif;
    }
    html.pb-lang-bn body,
    html.pb-lang-bn input,
    html.pb-lang-bn select,
    html.pb-lang-bn textarea,
    html.pb-lang-bn button { font-family: var(--font-main); }

    .pb-lang-toggle {
        height: 30px; padding: 0 10px;
        display: inline-flex; align-items: center; gap: 6px;
        border-radius: 4px !important; border: 1px solid rgba(255, 255, 255, 0.15);
        background: rgba(255, 255, 255, 0.08); color: #ffffff;
        font-size: 12px; font-weight: 600; line-height: 1; white-space: nowrap;
        cursor: pointer; transition: background 0.15s ease-in-out;
    }
    .pb-lang-toggle:hover { background: rgba(255, 255, 255, 0.16); }
    .pb-lang-toggle:focus-visible { outline: 2px solid #1890ff; outline-offset: 2px; }
    .pb-lang-toggle svg { flex: 0 0 auto; }
    @media (max-width: 575.98px) { .pb-lang-toggle { padding: 0 8px; } .pb-lang-toggle span { display: none; } }
    @media print { .pb-lang-toggle { display: none !important; } }
    /* sign-in pages have no top bar: the switch floats in the corner */
    .pb-lang-toggle--floating {
        position: fixed; top: 14px; right: 14px; z-index: 1080;
        background: #ffffff; color: #1f2937; border-color: #d9d9d9;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }
    .pb-lang-toggle--floating:hover { background: #f5f5f5; }
</style>
