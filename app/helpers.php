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

if (!function_exists('site_today')) {
    /**
     * Today's date where the guests and hotels are (Admin → Settings "timezone", default Asia/Dhaka),
     * as Y-m-d. Stay dates are calendar dates in that zone; the app clock itself runs in UTC, which
     * between midnight and 6 AM Bangladesh time is still "yesterday".
     */
    function site_today(int $plusDays = 0): string
    {
        $zone = (string) \App\Models\SiteSetting::get('timezone', 'Asia/Dhaka');
        try {
            $now = now($zone);
        } catch (\Throwable) {
            $now = now('Asia/Dhaka');
        }

        return $now->startOfDay()->addDays($plusDays)->toDateString();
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
    /** Row counts a panel list offers under its table. */
    function panel_rows(): array
    {
        return [12, 20, 50, 100, 200];
    }

    /**
     * Rows per page of a panel list. The choice is remembered for every list until it is changed.
     * ?rows=1 marks a page read by an export: it gets the size it asks for and changes nothing.
     */
    function per_page(): int
    {
        $asked   = request('per_page');
        $asked   = is_scalar($asked) ? (int) $asked : 0;
        $session = request()->hasSession() ? request()->session() : null;
        $kept    = (int) $session?->get('panel_rows');

        if (! in_array($asked, panel_rows(), true)) {
            return in_array($kept, panel_rows(), true) ? $kept : panel_rows()[0];
        }
        if ($session && ! request()->boolean('rows')) {
            $session->put('panel_rows', $asked);
        }

        return $asked;
    }
}

if (!function_exists('panel_search')) {
    /**
     * The search box of a panel list (?search=…) on the given columns. "hotel.name" looks in a relation.
     * Matches a row when any column holds the text; an empty box changes nothing.
     */
    function panel_search($query, array $columns)
    {
        $text = request()->query('search');
        $text = is_string($text) ? trim($text) : '';
        if ($text === '') {
            return $query;
        }
        $like = '%' . addcslashes(mb_substr($text, 0, 100), '%_\\') . '%';

        return $query->where(function ($where) use ($columns, $like) {
            foreach ($columns as $column) {
                if (str_contains($column, '.')) {
                    [$relation, $field] = explode('.', $column, 2);
                    $where->orWhereHas($relation, fn ($q) => $q->where($field, 'like', $like));
                } else {
                    $where->orWhere($column, 'like', $like);
                }
            }
        });
    }
}

if (!function_exists('filter_date')) {
    /**
     * A date typed into a list filter (?from=…), as Y-m-d, or null when it is missing or
     * not a date. A filter is a convenience: a mistyped or tampered value means
     * "no filter", never an error page.
     */
    function filter_date(string $key): ?string
    {
        $value = request()->query($key);
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return \Illuminate\Support\Carbon::parse(trim($value))->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('csv_row')) {
    /**
     * One row for a CSV download, safe to open in Excel or Google Sheets.
     *
     * A cell that starts with = + - or @ is run as a formula by the spreadsheet. Guest names,
     * hotel names and notes are typed by other people, so such a cell gets a leading
     * apostrophe (shown as text). Plain numbers, also negative ones, are left alone.
     *
     * @param  array<int|string, mixed>  $cells
     * @return array<int|string, mixed>
     */
    function csv_row(array $cells): array
    {
        return array_map(static function ($cell) {
            if ($cell instanceof \DateTimeInterface) {
                return $cell->format('Y-m-d H:i:s');
            }
            if (!is_string($cell) || $cell === '' || is_numeric($cell)) {
                return $cell;
            }

            return preg_match('/^[=+\-@\t\r]/', $cell) ? "'" . $cell : $cell;
        }, $cells);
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

if (!function_exists('support_hours')) {
    /**
     * Customer-support availability as the site words it, e.g. "24/7" or "9 AM–10 PM"
     * (Admin → Settings → Company → "Support hours"). Empty when not set.
     */
    function support_hours(): string
    {
        return trim((string) \App\Models\SiteSetting::get('support_hours', ''));
    }
}

if (!function_exists('transfer_hours')) {
    /** Airport-transfer service hours as the site words them (Admin → Settings → Company). */
    function transfer_hours(): string
    {
        return trim((string) \App\Models\SiteSetting::get('transfer_hours', ''));
    }
}

if (!function_exists('developer_credit')) {
    /**
     * Footer "Engineered & Maintained by" credit (Admin → Settings → Company).
     *
     * @return array{name: string, title: string, phone: string}
     */
    function developer_credit(): array
    {
        return [
            'name'  => trim((string) \App\Models\SiteSetting::get('developer_name', '')),
            'title' => trim((string) \App\Models\SiteSetting::get('developer_title', '')),
            'phone' => trim((string) \App\Models\SiteSetting::get('developer_phone', '')),
        ];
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

if (!function_exists('home_seo_queries')) {
    /**
     * Home page "Popular Hotel Booking Queries" links, from Admin → Settings → SEO.
     * One "Label | link" per line; a link is a site path (/search?...) or an https URL.
     *
     * @return list<array{label: string, url: string}>
     */
    function home_seo_queries(): array
    {
        $out = [];
        foreach (preg_split('/\R/', (string) \App\Models\SiteSetting::get('home_seo_queries', '')) as $line) {
            [$label, $url] = array_map('trim', array_pad(explode('|', $line, 2), 2, ''));
            if ($label === '' || $url === '') {
                continue;
            }
            if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
                $url = url($url);
            } elseif (!preg_match('#^https?://#i', $url)) {
                continue;
            }
            $out[] = ['label' => mb_substr($label, 0, 120), 'url' => $url];
            if (count($out) === 10) {
                break;
            }
        }

        return $out;
    }
}

if (!function_exists('home_seo_text')) {
    /**
     * Heading and two paragraphs (sanitised HTML) of the home page SEO box. Admin text from
     * Settings → SEO wins; the built-in text only states what the site does today.
     *
     * @return array{heading: string, p1: string, p2: string}
     */
    function home_seo_text(): array
    {
        $get = fn (string $k) => trim((string) \App\Models\SiteSetting::get($k, ''));

        $heading = $get('home_seo_heading') ?: (price_guarantee()
            ? 'Online Hotel Booking in Bangladesh — Guaranteed Lowest Rates on Prime Booking'
            : 'Online Hotel Booking in Bangladesh — Compare Live Rates on Prime Booking');

        $p1 = $get('home_seo_text_1');
        $p1 = $p1 !== '' ? safe_html($p1) : 'Welcome to <strong>Prime Booking</strong> (প্রাইম বুকিং), an online platform for booking hotels, beach resorts, eco-cottages, homestays and Sundarbans ship cruises across Bangladesh. Whether you are searching for a <strong>5-star resort in Cox\'s Bazar</strong>, a budget-friendly hotel near Kolatoli beach, a cloud-view wooden cottage in <strong>Sajek Valley</strong>, or a tea garden retreat in <strong>Sylhet &amp; Sreemangal</strong>, Prime Booking shows live room rates, the room\'s own cancellation terms and the full price in BDT, tax included, before you pay.';

        $p2 = $get('home_seo_text_2');
        if ($p2 !== '') {
            $p2 = safe_html($p2);
        } else {
            $on = fn (string $k) => (string) \App\Models\SiteSetting::get($k, '1') === '1';
            $methods = array_keys(array_filter([
                'bKash' => $on('payment_bkash_enabled'), 'Nagad' => $on('payment_nagad_enabled'), 'Visa and Mastercard' => $on('payment_card_enabled'),
            ]));
            $parts = [];
            if ($methods) {
                $last = array_pop($methods);
                $parts[] = 'Pay online via <strong>' . e($methods ? implode(', ', $methods) . ' or ' . $last : $last) . '</strong>';
            }
            if ($on('allow_pay_at_hotel')) {
                $parts[] = ($parts ? 'or ' : 'You can ') . 'pay at the hotel where the property allows it';
            }
            $phone = support_phone();
            $p2 = ($parts ? implode(' ', $parts) . ', and see' : 'See') . ' the cancellation terms of every room before booking. '
                . 'For reservation assistance, contact our support line at <strong>' . e($phone !== '' ? $phone : '—') . '</strong>.';
        }

        return ['heading' => $heading, 'p1' => $p1, 'p2' => $p2];
    }
}

if (!function_exists('booking_date')) {
    /** "12 Dec 2026" from a date, a date string or null ("—"). */
    function booking_date(mixed $date): string
    {
        if ($date === null || $date === '') {
            return '—';
        }
        try {
            return \Illuminate\Support\Carbon::parse($date)->format('d M Y');
        } catch (\Throwable) {
            return (string) $date;
        }
    }
}

if (!function_exists('registrations_open')) {
    /** Admin > Settings > "Allow Public User Registrations". Accounts made by an admin are not affected. */
    function registrations_open(): bool
    {
        return (string) \App\Models\SiteSetting::get('new_registrations', '1') !== '0';
    }
}

if (!function_exists('registrations_closed_message')) {
    function registrations_closed_message(): string
    {
        return 'New account registration is closed at the moment. Please contact support.';
    }
}

if (!function_exists('site_tz')) {
    /**
     * The timezone times are shown in (Admin > Settings > Timezone). Times are stored in UTC;
     * print them with ->timezone(site_tz()) so a 02:00 booking in Dhaka is not shown as 20:00 the day before.
     */
    function site_tz(): string
    {
        $zone = (string) \App\Models\SiteSetting::get('timezone', 'Asia/Dhaka');

        return in_array($zone, timezone_identifiers_list(), true) ? $zone : 'Asia/Dhaka';
    }
}
