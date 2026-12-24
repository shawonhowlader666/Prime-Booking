<?php

declare(strict_types=1);

namespace App\Services\Geo;

use Illuminate\Support\Facades\Cache;

/**
 * "As you type" search over every village, union, upazila, ghat, island and haor of Bangladesh
 * (about 51,000 places in resources/data/places, built by build.py there).
 *
 * The list is a plain text file with the big places first, scanned with a regular expression:
 * a search takes a few milliseconds and needs no table, no API key and no outside service.
 * Place names: GeoNames (CC BY 4.0) and nuhil/bangladesh-geocode (MIT).
 */
class BangladeshPlaceSearch
{
    /** Matches looked at when the text also names an upazila or district ("Gobindapur Tahirpur"). */
    private const SCAN = 600;

    /** Letters written as one sign or as letter + dot below; the list has the second form. */
    private const DOTTED = ["\u{09DC}" => "\u{09A1}\u{09BC}", "\u{09DD}" => "\u{09A2}\u{09BC}", "\u{09DF}" => "\u{09AF}\u{09BC}"];

    private const BANGLA = [
        "\u{09A1}\u{09BC}" => 'r', "\u{09A2}\u{09BC}" => 'r', "\u{09AF}\u{09BC}" => 'y',
        'ক্ষ' => 'kh', 'ং' => 'ng', 'ঃ' => '', 'ঁ' => '', 'ৎ' => 't', '্' => '', '়' => '',
        'ক' => 'k', 'খ' => 'kh', 'গ' => 'g', 'ঘ' => 'gh', 'ঙ' => 'ng', 'চ' => 'ch', 'ছ' => 'ch', 'জ' => 'j', 'ঝ' => 'jh', 'ঞ' => 'n', 'ট' => 't', 'ঠ' => 'th', 'ড' => 'd', 'ঢ' => 'dh', 'ণ' => 'n',
        'ত' => 't', 'থ' => 'th', 'দ' => 'd', 'ধ' => 'dh', 'ন' => 'n', 'প' => 'p', 'ফ' => 'f', 'ব' => 'b', 'ভ' => 'bh', 'ম' => 'm', 'য' => 'j', 'র' => 'r', 'ল' => 'l', 'শ' => 's', 'ষ' => 's', 'স' => 's', 'হ' => 'h',
        'অ' => 'a', 'আ' => 'a', 'ই' => 'i', 'ঈ' => 'i', 'উ' => 'u', 'ঊ' => 'u', 'ঋ' => 'ri', 'এ' => 'e', 'ঐ' => 'oi', 'ও' => 'o', 'ঔ' => 'ou',
        'া' => 'a', 'ি' => 'i', 'ী' => 'i', 'ু' => 'u', 'ূ' => 'u', 'ৃ' => 'ri', 'ে' => 'e', 'ৈ' => 'oi', 'ো' => 'o', 'ৌ' => 'ou',
    ];

    /** Shown before anything is typed: where boats go, and where they leave from. */
    private const POPULAR = [
        'to'   => ['Sundarbans', "Saint Martin's Island", 'Tanguar Haor', 'Kuakata', 'Kaptai Lake', 'Nijhum Dwip', 'Maheshkhali', 'Lalakhal'],
        'from' => ['Sadarghat, Dhaka', 'Khulna', "Cox's Bazar", 'Teknaf', 'Mongla', 'Barishal', 'Chandpur', 'Sunamganj'],
    ];

    private static ?string $places = null;

    /** @var list<array{0:string,1:string,2:string,3:string,4:string}>|null upazila, its Bangla name, district, its Bangla name, division */
    private static ?array $areas = null;

    /** @return list<array{name:string, bn_name:string, kind:string, union:string, upazila:string, district:string, division:string, value:string}> */
    public function search(string $text, int $limit = 8): array
    {
        $text  = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
        $whole = self::key($text);
        if (mb_strlen($whole) < 2) {
            return [];
        }

        $found = [];
        // The whole text as a name: exact, then as a beginning. The place's own name goes before its other names.
        foreach (['^\|' . $whole . '\|', '\|' . $whole . '\|', '^\|' . $whole, '\|' . $whole] as $pattern) {
            $this->collect($found, $pattern, [], $limit);
        }

        // "Gobindapur, Tahirpur": the first words are the place, the rest its upazila or district.
        $words = preg_split('/[\s,]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        for ($take = min(count($words), 6) - 1; $take > 0 && count($found) < $limit; $take--) {
            $name = self::key(implode('', array_slice($words, 0, $take)));
            $rest = array_values(array_filter(array_map(self::key(...), array_slice($words, $take))));
            if (mb_strlen($name) > 1 && $rest) {
                $this->collect($found, '^\|' . $name, $rest, $limit);
                $this->collect($found, '\|' . $name, $rest, $limit);
                $this->collect($found, self::sounds($name), $rest, $limit);
            }
        }

        if (count($found) < $limit && mb_strlen($whole) > 2) {
            $this->collect($found, $whole, [], $limit); // inside a name
        }
        $this->collect($found, self::sounds($whole), [], $limit);

        return array_values($found);
    }

    /** @return list<array<string, string>> the same rows as search() */
    public function popular(string $side): array
    {
        return Cache::remember("places_popular_v1_{$side}", 86400, fn () => array_values(array_filter(array_map(fn (string $name) => $this->search($name, 1)[0] ?? null, self::POPULAR[$side] ?? []))));
    }

    /** Spelling differences that do not matter are taken out. The same as place_key() in build.py. */
    public static function key(string $text): string
    {
        $text = strtr(mb_strtolower($text), self::DOTTED);
        if (preg_match('/[\x{0980}-\x{09FF}]/u', $text)) {
            return (string) preg_replace('/[^\x{0980}-\x{09FF}0-9]/u', '', $text);
        }
        $text = (string) preg_replace('/[^a-z0-9]/', '', $text);
        foreach (['ee' => 'i', 'oo' => 'u', 'ph' => 'f', 'x' => 'ks', 'sh' => 's', 'v' => 'b', 'z' => 'j', 'w' => 'o', 'q' => 'k'] as $from => $to) {
            $text = str_replace($from, $to, $text);
        }

        return (string) preg_replace('/(.)\1+/', '$1', $text);
    }

    /** Another spelling ("Sreemongol", or a village typed in Bangla): the same consonants with any vowels. Null when too short to mean much. */
    private static function sounds(string $key): ?string
    {
        $latin = preg_match('/[\x{0980}-\x{09FF}]/u', $key) ? self::key(strtr($key, self::BANGLA)) : $key;
        $bones = (string) preg_replace('/[^b-df-hj-np-tvwxz0-9]/', '', $latin);

        return strlen($bones) < 3 ? null : '\|' . (preg_match('/^[aeiouy]/', $latin) ? '[aeiouy]+' : '') . implode('[aeiouy]*', str_split($bones));
    }

    /** @param list<string> $rest words that must each begin a name of the union, upazila, district or division */
    private function collect(array &$found, ?string $pattern, array $rest, int $limit): void
    {
        if ($pattern === null) {
            return;
        }
        $this->load();
        // "^" = the first name of the line; otherwise any name of the key column (no tab may come before it).
        $regex = '/^' . ($pattern[0] === '^' ? substr($pattern, 1) : '[^\t\n]*' . $pattern) . '[^\n]*$/m';
        $at = 0;
        for ($seen = 0; $seen < self::SCAN && count($found) < $limit; $seen++) {
            if (! preg_match($regex, self::$places, $m, PREG_OFFSET_CAPTURE, $at)) {
                return;
            }
            $at = $m[0][1] + strlen($m[0][0]);
            [, $kind, $name, $bangla, $union, $area] = explode("\t", $m[0][0]);
            [$upazila, $upazilaBn, $district, $districtBn, $division] = self::$areas[(int) $area];

            foreach ($rest as $word) {
                foreach ([$union, $upazila, $upazilaBn, $district, $districtBn, $division] as $context) {
                    if (str_starts_with(self::key($context), $word)) {
                        continue 2;
                    }
                }
                continue 2;
            }

            // A tourist spot is known by its name alone, and may lie in several districts.
            $value = $kind === 'spot' ? $name : implode(', ', array_unique(array_filter([$name, $upazila, $district])));
            $found[$value] ??= [
                'name' => $name, 'bn_name' => $bangla, 'kind' => $kind, 'union' => $union, 'upazila' => $upazila,
                'district' => $district, 'division' => $division, 'value' => $value,
            ];
        }
    }

    private function load(): void
    {
        self::$places ??= (string) file_get_contents(resource_path('data/places/places.tsv'));
        self::$areas  ??= json_decode((string) file_get_contents(resource_path('data/places/areas.json')), true) ?: [];
    }
}
