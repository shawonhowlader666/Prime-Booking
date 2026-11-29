<?php

namespace Tests\Unit;

use App\Services\Geo\BangladeshLocationService;
use Tests\TestCase;

class BangladeshPlacesTest extends TestCase
{
    private function places(): BangladeshLocationService
    {
        BangladeshLocationService::clearCache();

        return app(BangladeshLocationService::class);
    }

    public function test_registry_covers_every_district_and_all_official_upazilas(): void
    {
        $data = $this->places()->loadData();

        $this->assertCount(8, $data['divisions']);
        $this->assertCount(64, $data['districts']);
        $this->assertGreaterThanOrEqual(495, count($data['upazilas']));

        $covered = array_unique(array_column($data['upazilas'], 'district'));
        $this->assertCount(64, $covered, 'Every district has its upazilas');

        foreach (['districts', 'upazilas', 'tourist_spots'] as $group) {
            foreach ($data[$group] as $place) {
                $this->assertDoesNotMatchRegularExpression('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $place['name'], "No emoji in {$place['name']}");
            }
        }
    }

    public function test_every_spelling_is_saved_as_the_registry_name(): void
    {
        $places = $this->places();

        foreach ([
            "coxs bazar" => "Cox's Bazar",
            "COX'S BAZAR" => "Cox's Bazar",
            'কক্সবাজার' => "Cox's Bazar",
            'Chittagong' => 'Chattogram',
            'comilla' => 'Cumilla',
            'Bogra' => 'Bogura',
            'Jessore' => 'Jashore',
            'Mongla (Sundarbans Gate)' => 'Mongla',
        ] as $typed => $expected) {
            $this->assertSame($expected, $places->canonicalName($typed), $typed);
        }

        // A place abroad that is not in the registry is left for the caller to keep as typed.
        $this->assertNull($places->canonicalName('Kathmandu'));
        $this->assertNull($places->canonicalName('   '));
    }

    public function test_property_form_offers_every_upazila(): void
    {
        $groups = $this->places()->getGroupedDropdownOptions();

        $this->assertGreaterThanOrEqual(495, count($groups['Upazilas & Areas']));
        $kaliganj = array_filter($groups['Upazilas & Areas'], fn ($o) => $o['value'] === 'Kaliganj');
        $this->assertGreaterThanOrEqual(4, count($kaliganj), 'Same name in different districts is listed for each district');
    }
}
