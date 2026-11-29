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
