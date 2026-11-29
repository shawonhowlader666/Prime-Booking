<?php

use App\Services\CurrencyService;

if (!function_exists('format_price')) {
    /**
     * Convert and format price in active session currency (BDT, USD, EUR)
     */
    function format_price($amountInBdt, ?string $currencyCode = null): string
    {
        return CurrencyService::format($amountInBdt, $currencyCode);
    }
}

if (!function_exists('media_url')) {
    /**
     * Resolve media path into CDN / Cloudflare R2 / AWS S3 / Local URL.
     * Guarantees zero disk choking and infinite scalability.
     */
    function media_url(?string $path, ?string $fallback = null): string
    {
        return \App\Services\Media\MediaService::url($path, $fallback);
    }
}

if (!function_exists('per_page')) {
    /**
     * Rows per page chosen in a list's "per page" selector, limited to the offered sizes.
     */
    function per_page(int $default = 15): int
    {
        $requested = (int) request('per_page', $default);

        return in_array($requested, [10, 15, 20, 25, 50, 100], true) ? $requested : $default;
    }
}

if (!function_exists('safe_html')) {
    /**
     * Rich text entered by vendors or admins, reduced to safe formatting tags.
     * Scripts, event handlers, iframes, styles and javascript: links are removed,
     * so a listing description can never run code in a guest's or admin's browser.
     */
    function safe_html(?string $html): string
    {
        $html = (string) $html;
        if (trim($html) === '') {
            return '';
        }

        static $sanitizer = null;
        $sanitizer ??= new \Symfony\Component\HtmlSanitizer\HtmlSanitizer(
            (new \Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig())
                ->allowSafeElements()
                ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow')
                ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
                ->allowMediaSchemes(['http', 'https'])
                ->withMaxInputLength(200000)
        );

        return $sanitizer->sanitize($html);
    }
}

if (!function_exists('support_phone')) {
    /** Support phone from Admin → Settings ("support_phone"); empty when not set. */
    function support_phone(): string
    {
        return trim((string) (\App\Models\SiteSetting::get('support_phone') ?: \App\Models\SiteSetting::get('site_phone') ?: ''));
    }
}

if (!function_exists('support_email')) {
    /** Support email from Admin → Settings ("support_email"); empty when not set. */
    function support_email(): string
    {
        return trim((string) (\App\Models\SiteSetting::get('support_email') ?: \App\Models\SiteSetting::get('site_email') ?: ''));
    }
}

if (!function_exists('tel_href')) {
    /** "tel:" link value: digits and a leading + only. */
    function tel_href(string $phone): string
    {
        return 'tel:' . preg_replace('/(?!^\+)[^\d]/', '', trim($phone));
    }
}

if (!function_exists('price_guarantee')) {
    /**
     * Whether Prime Booking offers a price-match / best price guarantee
     * (Admin → Settings → Booking). Off until the owner switches it on, so the site
     * never promises a refund of the difference that is not really given.
     */
    function price_guarantee(): bool
    {
        return (string) \App\Models\SiteSetting::get('price_guarantee_enabled', '0') === '1';
    }
}
