<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * Dynamic XML Sitemap Generator for Googlebot & Bingbot.
 * Generates valid sitemap index and URL entries for destinations, hotels, and core services.
 */
class SitemapController extends Controller
{
    /** Hotels per sitemap file (protocol limit is 50,000 URLs / 50 MB). */
    public const HOTELS_PER_FILE = 10000;

    /**
     * /sitemap.xml — one urlset while all hotels fit in one file; past that a sitemap
     * index pointing at /sitemap-pages.xml and /sitemap-hotels-{n}.xml, so no hotel is
     * ever left out however large the catalogue grows.
     */
    public function index(): Response
    {
        $hotelFiles = $this->hotelFileCount();
        if ($hotelFiles <= 1) {
            return $this->xmlResponse($this->urlsetXml(true));
        }

        $xml = Cache::remember('sitemap_index_xml', 21600, function () use ($hotelFiles) {
            $base  = $this->baseUrl();
            $now   = now()->toIso8601String();
            $lines = ['<?xml version="1.0" encoding="UTF-8"?>', '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];
            $locs  = ["{$base}/sitemap-pages.xml"];
            for ($i = 1; $i <= $hotelFiles; $i++) {
                $locs[] = "{$base}/sitemap-hotels-{$i}.xml";
            }
            foreach ($locs as $loc) {
                $lines[] = '  <sitemap><loc>' . htmlspecialchars($loc, ENT_XML1, 'UTF-8') . "</loc><lastmod>{$now}</lastmod></sitemap>";
            }
            $lines[] = '</sitemapindex>';

            return implode("\n", $lines);
        });

        return $this->xmlResponse($xml);
    }

    /** /sitemap-pages.xml — every page except the hotel pages. */
    public function pages(): Response
    {
        return $this->xmlResponse($this->urlsetXml(false));
    }

    /** /sitemap-hotels-{n}.xml — the n-th block of live hotels, newest first. */
    public function hotels(int $page): Response
    {
        abort_if($page < 1 || $page > max(1, $this->hotelFileCount()), 404);

        $xml = Cache::remember("sitemap_hotels_xml_{$page}", 21600, function () use ($page) {
            $base  = $this->baseUrl();
            $lines = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];
            foreach ($this->hotelUrls($base, ($page - 1) * self::HOTELS_PER_FILE) as $u) {
                $lines[] = '  <url><loc>' . htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') . "</loc><lastmod>{$u['lastmod']}</lastmod><changefreq>weekly</changefreq><priority>0.8</priority></url>";
            }
            $lines[] = '</urlset>';

            return implode("\n", $lines);
        });

        return $this->xmlResponse($xml);
    }

    private function hotelFileCount(): int
    {
        return (int) Cache::remember('sitemap_hotel_files', 21600, fn () => (int) ceil(Property::active()->count() / self::HOTELS_PER_FILE));
    }

    private function baseUrl(): string
    {
        $base = rtrim((string) config('app.url', 'https://primebooking.com.bd'), '/');

        return str_starts_with($base, 'http') ? $base : 'https://primebooking.com.bd';
    }

    /** @return list<array{loc: string, lastmod: string}> */
    private function hotelUrls(string $base, int $offset): array
    {
        $now = now()->toIso8601String();

        return Property::select(['id', 'slug', 'updated_at'])
            ->active()
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->offset($offset)
            ->limit(self::HOTELS_PER_FILE)
            ->get()
            ->map(fn ($p) => [
                'loc'     => !empty($p->slug) ? "{$base}/hotel/{$p->slug}" : "{$base}/hotels/{$p->id}",
                'lastmod' => $p->updated_at ? $p->updated_at->toIso8601String() : $now,
            ])
            ->all();
    }

    private function xmlResponse(string $xml): Response
    {
        return response($xml, 200, [
            'Content-Type' => 'text/xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=21600, s-maxage=86400',
        ]);
    }

    /** The page urlset; with $withHotels the (single) hotel block is appended. */
    private function urlsetXml(bool $withHotels): string
    {
        return Cache::remember('sitemap_xml_output_' . ($withHotels ? 'all' : 'pages'), 21600, function () use ($withHotels) {
            $baseUrl = rtrim(config('app.url', 'https://primebooking.com.bd'), '/');
            if (!str_starts_with($baseUrl, 'http')) {
                $baseUrl = 'https://primebooking.com.bd';
            }

            $now = now()->toIso8601String();

            // Core High Priority Pages
            $urls = [
                [
                    'loc' => "{$baseUrl}/",
                    'lastmod' => $now,
                    'changefreq' => 'daily',
                    'priority' => '1.0',
                ],
                [
                    'loc' => "{$baseUrl}/hotels",
                    'lastmod' => $now,
                    'changefreq' => 'daily',
                    'priority' => '0.9',
                ],
                [
                    'loc' => "{$baseUrl}/deals",
                    'lastmod' => $now,
                    'changefreq' => 'daily',
                    'priority' => '0.8',
                ],
                [
                    'loc' => "{$baseUrl}/services",
                    'lastmod' => $now,
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ],
                [
                    'loc' => "{$baseUrl}/flights",
                    'lastmod' => $now,
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ],
                [
                    'loc' => "{$baseUrl}/tours",
                    'lastmod' => $now,
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ],
                [
                    'loc' => "{$baseUrl}/trip-board",
                    'lastmod' => $now,
                    'changefreq' => 'daily',
                    'priority' => '0.8',
                ],
                [
                    'loc' => "{$baseUrl}/transfers",
                    'lastmod' => $now,
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ],
                [
                    'loc' => "{$baseUrl}/blog",
                    'lastmod' => $now,
                    'changefreq' => 'weekly',
                    'priority' => '0.7',
                ],
            ];

            // Trip Board: Bangla and English pages of each boat destination, then the open trips. Demo trips stay out.
            if (\App\Services\Trips\TripSettings::enabled()) {
                $urls[] = ['loc' => "{$baseUrl}/bn/trip-board", 'lastmod' => $now, 'changefreq' => 'daily', 'priority' => '0.8'];
                foreach (array_keys(\App\Services\Trips\TripGuides::all()) as $slug) {
                    foreach (['', '/bn'] as $lang) {
                        $urls[] = ['loc' => "{$baseUrl}{$lang}/trip-board/to/{$slug}", 'lastmod' => $now, 'changefreq' => 'daily', 'priority' => '0.8'];
                    }
                }
                foreach (\App\Models\TripPost::open()->where('is_demo', false)->latest('id')->limit(2000)->get(['slug', 'updated_at']) as $trip) {
                    $urls[] = ['loc' => "{$baseUrl}/trip-board/{$trip->slug}", 'lastmod' => $trip->updated_at?->toIso8601String() ?? $now, 'changefreq' => 'daily', 'priority' => '0.7'];
                }
            }

            // High Volume Destination Pages (Pb & GoZayaan Search Ranking Top Landing Pages)
            // High Volume Destination Pages (Full Bangladesh Nationwide Coverage)
            $topDestinations = [
                // Chittagong Division & Tourist Belts
                'coxs-bazar'   => '1.0',
                'kolatoli'     => '0.8',
                'inani'        => '0.8',
                'himchori'     => '0.8',
                'saint-martin' => '0.8',
                'teknaf'       => '0.7',
                'chittagong'   => '0.9',
                'patenga'      => '0.7',
                'sajek'        => '0.9',
                'bandarban'    => '0.8',
                'rangamati'    => '0.8',
                'khagrachhari' => '0.8',
                'cumilla'      => '0.7',
                'comilla'      => '0.7',
                'feni'         => '0.7',
                'noakhali'     => '0.7',
                'chandpur'     => '0.7',
                'brahmanbaria' => '0.7',

                // Dhaka Division & Suburbs
                'dhaka'        => '1.0',
                'gulshan'      => '0.9',
                'banani'       => '0.8',
                'uttara'       => '0.8',
                'dhanmondi'    => '0.8',
                'motijheel'    => '0.7',
                'mirpur'       => '0.7',
                'gazipur'      => '0.8',
                'savar'        => '0.7',
                'narayanganj'  => '0.7',
                'tangail'      => '0.7',
                'narsingdi'    => '0.7',
                'manikganj'    => '0.7',
                'munshiganj'   => '0.7',
                'faridpur'     => '0.7',
                'gopalganj'    => '0.7',

                // Sylhet Division (Tea Gardens & Haors)
                'sylhet'       => '0.9',
                'sreemangal'   => '0.9',
                'jaflong'      => '0.8',
                'tanguar-haor' => '0.9',
                'sunamganj'    => '0.8',
                'moulvibazar'  => '0.8',
                'habiganj'     => '0.7',

                // Barishal Division (Sea Beach & Riverine)
                'kuakata'      => '0.9',
                'barishal'     => '0.8',
                'patuakhali'   => '0.7',
                'bhola'        => '0.7',
                'barguna'      => '0.7',
                'pirojpur'     => '0.7',
                'jhalokathi'   => '0.7',

                // Khulna Division & Sundarbans
                'sundarban'    => '0.9',
                'sundarbans'   => '0.9',
                'khulna'       => '0.8',
                'mongla'       => '0.8',
                'jessore'      => '0.8',
                'bagerhat'     => '0.7',
                'satkhira'     => '0.7',
                'kushtia'      => '0.7',
                'chuadanga'    => '0.7',
                'meherpur'     => '0.7',
                'jhenaidah'    => '0.7',
                'narail'       => '0.7',
                'magura'       => '0.7',

                // Rajshahi Division (Heritage & Silk)
                'rajshahi'     => '0.8',
                'bogra'        => '0.8',
                'bogura'       => '0.8',
                'pabna'        => '0.7',
                'natore'       => '0.7',
                'naogaon'      => '0.7',
                'sirajganj'    => '0.7',
                'chapainawabganj' => '0.7',
                'joypurhat'    => '0.7',

                // Rangpur Division (North Bengal)
                'rangpur'      => '0.8',
                'dinajpur'     => '0.8',
                'panchagarh'   => '0.8',
                'tetulia'      => '0.8',
                'saidpur'      => '0.7',
                'kurigram'     => '0.7',
                'lalmonirhat'  => '0.7',
                'nilphamari'   => '0.7',
                'gaibandha'    => '0.7',
                'thakurgaon'   => '0.7',

                // Mymensingh Division
                'mymensingh'   => '0.8',
                'netrokona'    => '0.7',
                'kishoreganj'  => '0.7',
                'jamalpur'     => '0.7',
                'sherpur'      => '0.7',
            ];

            foreach ($topDestinations as $slug => $prio) {
                $urls[] = [
                    'loc' => "{$baseUrl}/hotels-in-{$slug}",
                    'lastmod' => $now,
                    'changefreq' => 'daily',
                    'priority' => $prio,
                ];
                // High search volume intents for top tourist hubs
                if (in_array($slug, ['coxs-bazar', 'sylhet', 'sajek', 'kuakata', 'sreemangal', 'dhaka', 'chittagong'])) {
                    $urls[] = [
                        'loc' => "{$baseUrl}/resorts-in-{$slug}",
                        'lastmod' => $now,
                        'changefreq' => 'daily',
                        'priority' => '0.8',
                    ];
                    $urls[] = [
                        'loc' => "{$baseUrl}/cheap-hotels-in-{$slug}",
                        'lastmod' => $now,
                        'changefreq' => 'daily',
                        'priority' => '0.8',
                    ];
                    $urls[] = [
                        'loc' => "{$baseUrl}/5-star-hotels-in-{$slug}",
                        'lastmod' => $now,
                        'changefreq' => 'daily',
                        'priority' => '0.8',
                    ];
                }
            }

            // All active hotels & resorts (only when they fit in this one file; see index()).
            if ($withHotels) {
                foreach ($this->hotelUrls($baseUrl, 0) as $u) {
                    $urls[] = $u + ['changefreq' => 'weekly', 'priority' => '0.8'];
                }
            }

            // Assemble XML string
            $xmlLines = [
                '<?xml version="1.0" encoding="UTF-8"?>',
                '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">',
            ];

            foreach ($urls as $u) {
                $xmlLines[] = '  <url>';
                $xmlLines[] = '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') . '</loc>';
                $xmlLines[] = '    <lastmod>' . $u['lastmod'] . '</lastmod>';
                $xmlLines[] = '    <changefreq>' . $u['changefreq'] . '</changefreq>';
                $xmlLines[] = '    <priority>' . $u['priority'] . '</priority>';
                $xmlLines[] = '  </url>';
            }

            $xmlLines[] = '</urlset>';

            return implode("\n", $xmlLines);
        });
    }
}
