<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\TripOrganizer;
use App\Models\TripPost;
use App\Models\TripSlide;
use App\Models\User;
use App\Services\Media\MediaService;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Fills an empty Trip Board: five demo trips (marked "Demo", never bookable) and the first slides.
 * Both are ordinary rows afterwards, edited and deleted in Admin → Trip Board.
 */
class AddTripDemo extends Command
{
    protected $signature = 'trips:demo';

    protected $description = 'Trip Board: add 5 demo trips and the starter slides, where there are none yet';

    private const SLIDES = [
        'lalakhal' => 'Lalakhal, Sylhet', 'sundarbans' => 'Sundarbans', 'saint-martin' => "Saint Martin's Island", 'kuakata' => 'Kuakata', 'coxs-bazar' => "Cox's Bazar",
    ];

    /** image, type, title, from, destination, meeting point, days ahead, hours [leave, back], nights, seats, taken, price, discount, inclusions, description */
    private const TRIPS = [
        ['lalakhal', 'nouka', 'Lalakhal blue water by country boat', 'Sarighat', 'Lalakhal', 'Sarighat boat ghat, Sylhet', 8, [9, 16], 0, 12, 7, 650, 0, ['Boat', 'Life jacket', 'Lunch', 'Boatman guide'],
            'A slow day on the Shari river by nouka. We row from Sarighat to Zero Point, stop at the tea garden and the sand bank, and come back in the afternoon.'],
        ['sundarbans', 'launch', 'Sundarbans 3 days by launch from Khulna', 'Khulna', 'Sundarbans', 'Khulna launch ghat', 21, [7, 20], 2, 40, 26, 8500, 8, ['Launch cabin', 'All meals', 'Forest permit', 'Guard and guide'],
            'Three days on the water through Karamjal, Kotka and Kochikhali. Small boat rides in the canals at dawn to look for deer, birds and crocodiles.'],
        ['saint-martin', 'ship', "Saint Martin's Island by ship, 2 nights", "Cox's Bazar", "Saint Martin's Island", "Cox's Bazar ship ghat", 30, [7, 20], 2, 60, 41, 6800, 5, ['Ship ticket', '2 nights resort', 'Breakfast', 'Chera Dwip boat'],
            'Ship to the island in the morning and two nights near the beach. Cycling round the island, a boat to Chera Dwip and barbecue on the second evening.'],
        ['kuakata', 'trawler', 'Char Bijoy sea trip by trawler', 'Kuakata', 'Char Bijoy', 'Kuakata zero point beach', 14, [7, 17], 0, 25, 16, 900, 10, ['Trawler', 'Life jacket', 'Lunch with fresh fish'],
            'A day at sea by fishing trawler from Kuakata to Char Bijoy to see red crabs and winter birds. We return before sunset. It depends on the weather.'],
        ['coxs-bazar', 'speedboat', 'Maheshkhali island by speedboat', "Cox's Bazar", 'Maheshkhali', "6 No. jetty ghat, Cox's Bazar", 10, [10, 15], 0, 10, 8, 450, 0, ['Speedboat both ways', 'Life jacket', 'Local guide'],
            'Fast ride across the Bakkhali river mouth to Maheshkhali. Adinath temple on the hill, the Rakhine village and the salt fields, then back the same day.'],
    ];

    public function handle(): int
    {
        $slides = TripSlide::exists() ? 0 : $this->slides();
        $trips  = TripPost::where('is_demo', true)->exists() ? 0 : $this->trips();
        $this->info("Added {$slides} slide(s) and {$trips} demo trip(s).");

        return self::SUCCESS;
    }

    private function slides(): int
    {
        $n = 0;
        foreach (self::SLIDES as $image => $title) {
            TripSlide::create(['image' => $this->copy($image, 'trips/slides'), 'title' => $title, 'sort_order' => ++$n]);
        }

        return $n;
    }

    private function trips(): int
    {
        // Nobody signs in as this account: the password is random and the address cannot receive mail.
        $owner = User::where('email', 'trip-demo@primebooking.invalid')->first() ?? User::forceCreate([
            'name' => 'Prime Booking Demo', 'email' => 'trip-demo@primebooking.invalid', 'password' => Hash::make(Str::random(40)), 'role' => 'customer', 'status' => 'active',
        ]);
        TripOrganizer::for($owner);

        DB::transaction(function () use ($owner) {
            foreach (self::TRIPS as [$image, $type, $title, $from, $to, $meet, $days, [$leave, $back], $nights, $seats, $taken, $price, $off, $inclusions, $text]) {
                $departs = now(site_tz())->addDays($days)->setTime($leave, 0);
                TripPost::create([
                    'user_id' => $owner->id, 'is_demo' => true, 'type' => $type, 'title' => $title, 'from_place' => $from,
                    'destination' => $to, 'meeting_point' => $meet, 'departs_at' => $departs->copy()->utc(), 'returns_at' => $departs->copy()->addDays($nights)->setTime($back, 0)->utc(),
                    'description' => $text, 'inclusions' => $inclusions, 'contact_phone' => '01700000000', 'seats_total' => $seats, 'seats_booked' => $taken,
                    'price_per_seat' => $price, 'discount_percent' => $off, 'banner' => $this->copy($image, 'trips'), 'status' => TripPost::APPROVED, 'approved_at' => now(),
                ]);
            }
        });

        return count(self::TRIPS);
    }

    /** Its own copy of a shipped picture, so deleting the row in the admin panel can delete the file too. */
    private function copy(string $image, string $folder): string
    {
        return MediaService::uploadImage(new UploadedFile(public_path("images/trip-board/{$image}.webp"), "{$image}.webp", 'image/webp', null, true), $folder);
    }
}
