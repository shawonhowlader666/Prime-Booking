<?php

/*
|--------------------------------------------------------------------------
| Starting options of the listing-form lists
|--------------------------------------------------------------------------
|
| The choices the hotel and room forms offer from day one, so an editor can
| pick instead of typing. Based on the facility, room-detail and age-policy
| lists of the major OTA content guidelines, plus what Bangladeshi hotels need
| (bKash/Nagad, prayer room, generator backup ...).
|
| These are CHOICES only: nothing is ticked or filled in on any listing. Admins
| rename, hide or merge them in Admin → Listing options; anyone with a "+"
| button adds what is missing. The migration that loads them adds only labels
| not already on a list, so admin edits are never overwritten.
|
| Format: group => [label => Font Awesome icon or null].
|
*/

return [

    'property_amenity' => [
        // Getting around
        'Airport transfer'           => 'fa-van-shuttle',
        'Shuttle service'            => 'fa-bus',
        'Car park (on site)'         => 'fa-square-parking',
        'Car park (free of charge)'  => 'fa-square-parking',
        'Car park (nearby)'          => 'fa-square-parking',
        'Valet parking'              => 'fa-car',
        'Car hire'                   => 'fa-car-side',
        'Taxi service'               => 'fa-taxi',
        'EV charging station'        => 'fa-charging-station',
        // Internet
        'Free Wi-Fi in all rooms'    => 'fa-wifi',
        'Wi-Fi in public areas'      => 'fa-wifi',
        'Internet (LAN)'             => 'fa-network-wired',
        // Food and drink
        'Restaurant'                 => 'fa-utensils',
        'Halal restaurant'           => 'fa-utensils',
        'Coffee shop'                => 'fa-mug-hot',
        'Bar'                        => 'fa-martini-glass',
        'Rooftop restaurant'         => 'fa-utensils',
        'Rooftop bar'                => 'fa-martini-glass',
        'Fine dining restaurant'     => 'fa-utensils',
        'Multi-cuisine restaurant'   => 'fa-utensils',
        'Room service'               => 'fa-bell-concierge',
        'Room service (24-hour)'     => 'fa-bell-concierge',
        'Breakfast'                  => 'fa-mug-saucer',
        'BBQ facilities'             => 'fa-fire-burner',
        // Services
        'Front desk (24-hour)'       => 'fa-headset',
        'Express check-in/check-out' => 'fa-bolt',
        'Concierge'                  => 'fa-bell-concierge',
        'Daily housekeeping'         => 'fa-broom',
        'Laundry service'            => 'fa-shirt',
        'Dry cleaning'               => 'fa-shirt',
        'Luggage storage'            => 'fa-suitcase',
        'Tours desk'                 => 'fa-map-location-dot',
        'Currency exchange'          => 'fa-money-bill-transfer',
        'ATM on site'                => 'fa-money-bill',
        'Doctor on call'             => 'fa-user-doctor',
        'Elevator'                   => 'fa-elevator',
        'Generator backup'           => 'fa-bolt',
        // Safety
        'Security (24-hour)'         => 'fa-shield-halved',
        'CCTV in common areas'       => 'fa-video',
        'Safety deposit box'         => 'fa-vault',
        'Fire extinguisher'          => 'fa-fire-extinguisher',
        'First aid kit'              => 'fa-kit-medical',
        // Smoking
        'Smoke-free property'        => 'fa-ban-smoking',
        'Smoking area'               => 'fa-smoking',
        'Non-smoking rooms'          => 'fa-ban-smoking',
        // Things to do, ways to relax
        'Swimming pool (outdoor)'    => 'fa-person-swimming',
        'Swimming pool (indoor)'     => 'fa-person-swimming',
        'Pool with view'             => 'fa-person-swimming',
        'Fitness center'             => 'fa-dumbbell',
        'Fitness center (24-hour)'   => 'fa-dumbbell',
        'Spa'                        => 'fa-spa',
        'Massage'                    => 'fa-hand-holding-heart',
        'Sauna'                      => 'fa-hot-tub-person',
        'Steam room'                 => 'fa-hot-tub-person',
        'Hot tub'                    => 'fa-hot-tub-person',
        'Private beach'              => 'fa-umbrella-beach',
        'Beach access'               => 'fa-umbrella-beach',
        'Garden'                     => 'fa-leaf',
        'Terrace'                    => 'fa-sun',
        'Rooftop'                    => 'fa-building',
        'Rooftop pool'               => 'fa-person-swimming',
        'Infinity pool'              => 'fa-person-swimming',
        'Beachfront'                 => 'fa-water',
        'Tennis court'               => 'fa-baseball',
        'Golf course'                => 'fa-golf-ball-tee',
        'Water sports'               => 'fa-person-swimming',
        'Boat tours'                 => 'fa-ship',
        'Games room'                 => 'fa-gamepad',
        'Library'                    => 'fa-book',
        'Bicycle rental'             => 'fa-bicycle',
        // For the kids
        'Kids club'                  => 'fa-children',
        "Kids' pool"                 => 'fa-person-swimming',
        'Playground'                 => 'fa-child-reaching',
        'Babysitting'                => 'fa-baby',
        'Family rooms'               => 'fa-people-roof',
        // Business
        'Meeting rooms'              => 'fa-people-group',
        'Business center'            => 'fa-briefcase',
        'Banquet hall'               => 'fa-champagne-glasses',
        'Conference hall'            => 'fa-microphone',
        // Accessibility and faith
        'Wheelchair accessible'      => 'fa-wheelchair',
        'Facilities for disabled guests' => 'fa-wheelchair',
        'Prayer room'                => 'fa-mosque',
        // Comfort
        'Air conditioning'           => 'fa-snowflake',
        'Heating'                    => 'fa-temperature-high',
        'Pets allowed'               => 'fa-paw',
    ],

    'room_facility' => [
        'Air conditioning' => 'fa-snowflake', 'Fan' => 'fa-fan', 'Heating' => 'fa-temperature-high',
        'Free Wi-Fi' => 'fa-wifi', 'Wi-Fi (charges apply)' => 'fa-wifi', 'LAN internet' => 'fa-network-wired',
        'TV' => 'fa-tv', 'Flat-screen TV' => 'fa-tv', 'Satellite/cable channels' => 'fa-satellite-dish', 'Smart TV' => 'fa-tv',
        'Telephone' => 'fa-phone', 'Desk' => 'fa-table', 'Seating area' => 'fa-couch', 'Sofa' => 'fa-couch',
        'Wardrobe/closet' => 'fa-door-closed', 'Clothes rack' => 'fa-shirt', 'Balcony/terrace' => 'fa-sun',
        'Private pool' => 'fa-person-swimming', 'Kitchenette' => 'fa-kitchen-set', 'Full kitchen' => 'fa-kitchen-set',
        'Kitchenware' => 'fa-utensils', 'Microwave' => 'fa-square', 'Refrigerator' => 'fa-snowflake', 'Minibar' => 'fa-wine-bottle',
        'Coffee/tea maker' => 'fa-mug-hot', 'Kettle' => 'fa-mug-hot', 'Free bottled water' => 'fa-bottle-water',
        'Complimentary tea' => 'fa-mug-hot', 'Free instant coffee' => 'fa-mug-hot', 'In-room safe' => 'fa-vault',
        'Iron' => 'fa-shirt', 'Ironing facilities' => 'fa-shirt', 'Blackout curtains' => 'fa-person-booth',
        'Soundproofing' => 'fa-volume-xmark', 'Alarm clock' => 'fa-clock', 'Wake-up service' => 'fa-bell',
        'Linens' => 'fa-bed', 'Mirror' => 'fa-square', 'Window' => 'fa-window-maximize',
        'Interconnecting rooms available' => 'fa-door-open', 'Daily housekeeping' => 'fa-broom',
        'Jacuzzi' => 'fa-hot-tub-person', 'Work desk' => 'fa-table', 'Prayer mat' => 'fa-mosque', 'Electric outlet near bed' => 'fa-plug', 'Mosquito net' => 'fa-bug-slash',
    ],

    'bathroom_feature' => [
        'Private bathroom' => null, 'Shared bathroom' => null, 'Shower' => null, 'Bathtub' => null,
        'Separate shower and tub' => null, 'Walk-in shower' => null, 'Whirlpool bathtub' => null,
        'Hot water' => null, 'Toilet with bidet' => null, 'Bidet shower (hand shower)' => null,
        'Additional toilet' => null, 'Hair dryer' => null, 'Toiletries' => null, 'Towels' => null,
        'Bathrobe' => null, 'Slippers' => null, 'TV in bathroom' => null,
    ],

    'bed_type' => [
        '1 single bed' => null, '2 single beds' => null, '1 semi-double bed' => null, '1 double bed' => null,
        '2 double beds' => null, '2 twin beds' => null, '1 king bed or 2 twin beds' => null, '1 queen bed and 1 sofa bed' => null, '1 queen bed' => null, '2 queen beds' => null, '1 king bed' => null,
        '1 super king bed' => null, '1 king bed or 2 single beds' => null, '1 double bed and 1 single bed' => null,
        '1 sofa bed' => null, 'Bunk bed' => null, 'Futon' => null,
    ],

    'view_type' => [
        'Sea view' => null, 'Sea view (partial)' => null, 'Ocean view' => null, 'Ocean view (partial)' => null,
        'Beach view' => null, 'Bay view' => null, 'Gulf view' => null, 'Harbor view' => null, 'Marina view' => null,
        'Lagoon view' => null, 'Lake view' => null, 'Lake view (partial)' => null, 'River view' => null,
        'Mountain view' => null, 'Hill view' => null, 'Nature view' => null, 'Country view' => null,
        'Garden view' => null, 'Park view' => null, 'Pool view' => null, 'Courtyard view' => null,
        'City view' => null, 'Street view' => null, 'No view' => null, 'No windows' => null,
    ],

    'balcony_type' => [
        'Private balcony' => null, 'Shared balcony' => null, 'French balcony' => null, 'Terrace' => null,
        'Patio' => null, 'Window (opens)' => null, 'Window (does not open)' => null, 'No balcony' => null, 'No window' => null,
    ],

    'smoking_policy' => [
        'Non-smoking' => null, 'Smoking allowed' => null, 'Smoke-free property' => null, 'Designated smoking area' => null,
    ],

    'pets_policy' => [
        'Pets not allowed' => null, 'Pets allowed' => null, 'Pets allowed on request' => null,
        'Pets allowed (charges apply)' => null, 'Service animals only' => null,
    ],

    'language' => [
        'English' => null, 'Bengali' => null, 'Hindi' => null, 'Urdu' => null, 'Arabic' => null,
        'Chinese (Mandarin)' => null, 'Japanese' => null, 'Korean' => null, 'Malay' => null, 'Thai' => null,
        'French' => null, 'German' => null, 'Spanish' => null, 'Italian' => null, 'Russian' => null,
        'Portuguese' => null, 'Turkish' => null, 'Nepali' => null, 'Sinhala' => null, 'Tamil' => null,
    ],

    'payment_method' => [
        'Cash (BDT)' => null, 'bKash' => null, 'Nagad' => null, 'Rocket' => null, 'Upay' => null,
        'Visa' => null, 'Mastercard' => null, 'American Express' => null, 'UnionPay' => null,
        'Debit card' => null, 'Bank transfer' => null, 'US dollars (cash)' => null,
    ],

    'breakfast_type' => [
        'Buffet' => null, 'Continental' => null, 'American' => null, 'Asian' => null, 'Bangladeshi' => null,
        'Halal' => null, 'Vegetarian' => null, 'À la carte' => null, 'Breakfast in the room' => null,
    ],

    'accessibility' => [
        'Wheelchair-accessible entrance' => 'fa-wheelchair', 'Wheelchair-accessible lift' => 'fa-elevator',
        'Wheelchair-accessible room' => 'fa-wheelchair', 'Roll-in shower' => 'fa-shower',
        'Grab rails in bathroom' => 'fa-hand-holding', 'Step-free access to rooms' => 'fa-person-walking',
        'Accessible parking' => 'fa-square-parking', 'Ramp at entrance' => 'fa-road',
        'Lowered sink' => 'fa-sink', 'Emergency cord in bathroom' => 'fa-bell',
        'Visual fire alarm' => 'fa-lightbulb', 'Braille signage' => 'fa-braille',
        'Wheelchair available on request' => 'fa-wheelchair',
    ],

    'deal_badge' => [
        'VIP Deals' => 'fa-star', 'Deals' => 'fa-tag', 'Member deal' => 'fa-user-tag', 'Limited-time deal' => 'fa-clock',
        'Mobile deal' => 'fa-mobile-screen', 'Early bird deal' => 'fa-dove', 'Last-minute deal' => 'fa-hourglass-end',
    ],
    'rate_inclusion' => [
        'Free WiFi' => 'fa-wifi', 'Parking' => 'fa-square-parking', 'Express check-in' => 'fa-bolt',
        'Coffee & tea' => 'fa-mug-hot', 'Welcome drink' => 'fa-martini-glass-citrus', 'Drinking water' => 'fa-bottle-water',
        'Airport transfer' => 'fa-van-shuttle', 'Late check-out' => 'fa-clock', 'Early check-in' => 'fa-clock',
        'Room upgrade' => 'fa-arrow-up', 'Spa credit' => 'fa-spa', 'Dinner' => 'fa-utensils',
    ],

    'room_name' => [
        'Standard Room' => null, 'Standard Double Room' => null, 'Standard Twin Room' => null,
        'Superior Room' => null, 'Superior Double Room' => null, 'Deluxe Room' => null,
        'Deluxe Double Room' => null, 'Deluxe Twin Room' => null, 'Premier Room' => null,
        'Executive Room' => null, 'Family Room' => null, 'Triple Room' => null, 'Quadruple Room' => null,
        'Junior Suite' => null, 'Suite' => null, 'Executive Suite' => null, 'Presidential Suite' => null,
        'Studio' => null, 'Villa' => null, 'Cottage' => null, 'Bed in dormitory' => null,
    ],

];
