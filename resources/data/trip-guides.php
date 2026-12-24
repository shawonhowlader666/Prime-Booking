<?php

/*
 * Boat destinations with a page of their own (/trip-board/to/{slug} and /bn/trip-board/to/{slug}).
 * "match" finds the open trips: any of these in the destination or the title.
 * Rules, prices and timetables change, so none are stated here as fixed.
 */
return [
    'sundarbans' => [
        'match' => ['sundarban', 'sundorbon', 'সুন্দরবন'],
        'en' => [
            'name'  => 'Sundarbans', 'title' => 'Sundarbans boat trip: launch and ship tours from Khulna and Mongla',
            'intro' => 'See which launches, ships and boats to the Sundarbans still have seats, compare the fare per seat and book online.',
            'from'  => 'Most tours start from Khulna or Mongla. Longer tours sail for two or three days with cabins and meals on board. A day trip usually goes from Mongla to Karamjal and back.',
            'when'  => 'November to March is the usual season: the rivers are calm and the weather is dry. Tours in other months depend on the weather.',
            'check' => 'Entry needs the Forest Department\'s permission, and tours carry a guard. Ask whether the permit fee, guard, meals and cabin type are in the fare.',
        ],
        'bn' => [
            'name'  => 'সুন্দরবন', 'title' => 'সুন্দরবন ট্রিপ: খুলনা ও মোংলা থেকে লঞ্চ ও জাহাজ ভ্রমণ',
            'intro' => 'সুন্দরবনের কোন লঞ্চ, জাহাজ বা বোটে সিট খালি আছে দেখুন, সিটপ্রতি ভাড়া মিলিয়ে অনলাইনে বুক করুন।',
            'from'  => 'বেশির ভাগ ট্যুর খুলনা বা মোংলা থেকে ছাড়ে। বড় ট্যুর দুই-তিন দিনের, থাকা-খাওয়া জাহাজেই। এক দিনের ট্রিপ সাধারণত মোংলা থেকে করমজল গিয়ে ফিরে আসে।',
            'when'  => 'নভেম্বর থেকে মার্চ মূল মৌসুম: নদী শান্ত, আবহাওয়া শুকনো। অন্য মাসে ট্যুর আবহাওয়ার উপর নির্ভর করে।',
            'check' => 'ঢুকতে বন বিভাগের অনুমতি লাগে, সঙ্গে গার্ড থাকে। পারমিট ফি, গার্ড, খাবার ও কেবিন ভাড়ার মধ্যে আছে কি না জেনে নিন।',
        ],
    ],
    'saint-martin' => [
        'match' => ['saint martin', 'st martin', 'st. martin', 'সেন্ট মার্টিন', 'সেন্টমার্টিন'],
        'en' => [
            'name'  => 'Saint Martin\'s Island', 'title' => 'Saint Martin ship ticket and boat trips from Cox\'s Bazar and Teknaf',
            'intro' => 'Ships and boats to Saint Martin\'s Island with seats left. Check the date and fare, then book your seat online.',
            'from'  => 'The ships leave from the Cox\'s Bazar side; the ghat and route can change from season to season, so read the meeting point on the trip.',
            'when'  => 'Ships sail only in the winter tourist season, when the sea is calm.',
            'check' => 'The government limits the season, the number of visitors and overnight stays. Check the current rule and whether a travel pass is needed before you pay.',
        ],
        'bn' => [
            'name'  => 'সেন্ট মার্টিন', 'title' => 'সেন্ট মার্টিন জাহাজের টিকিট ও ট্রিপ: কক্সবাজার ও টেকনাফ থেকে',
            'intro' => 'সেন্ট মার্টিন দ্বীপের যেসব জাহাজ ও বোটে সিট খালি আছে। তারিখ ও ভাড়া দেখে অনলাইনে সিট বুক করুন।',
            'from'  => 'জাহাজ কক্সবাজারের দিক থেকে ছাড়ে। মৌসুমভেদে ঘাট ও রুট বদলাতে পারে, তাই ট্রিপে লেখা মিলনস্থান দেখে নিন।',
            'when'  => 'সাগর শান্ত থাকলে, শুধু শীতের পর্যটন মৌসুমে জাহাজ চলে।',
            'check' => 'মৌসুম, পর্যটকের সংখ্যা ও রাতে থাকার উপর সরকারি সীমা আছে। টাকা দেওয়ার আগে বর্তমান নিয়ম ও ট্রাভেল পাস লাগবে কি না জেনে নিন।',
        ],
    ],
    'tanguar-haor' => [
        'match' => ['tanguar', 'tangua', 'টাঙ্গুয়ার', 'টাঙ্গুয়ার'],
        'en' => [
            'name'  => 'Tanguar Haor', 'title' => 'Tanguar Haor houseboat trip from Sunamganj and Tahirpur',
            'intro' => 'Houseboats and boats to Tanguar Haor with seats left. Join a group trip and pay for your own seat only.',
            'from'  => 'Boats leave from Sunamganj town or Tahirpur. Many trips also stop at Niladri Lake, the Jadukata river and Shimul Bagan.',
            'when'  => 'June to September is best for houseboats, when the haor is full. Winter is the time for migratory birds, with smaller boats.',
            'check' => 'Ask about life jackets, the cabin or shared deck, meals, and what happens if the weather turns bad.',
        ],
        'bn' => [
            'name'  => 'টাঙ্গুয়ার হাওর', 'title' => 'টাঙ্গুয়ার হাওর হাউসবোট ট্রিপ: সুনামগঞ্জ ও তাহিরপুর থেকে',
            'intro' => 'টাঙ্গুয়ার হাওরের যেসব হাউসবোট ও নৌকায় সিট খালি আছে। গ্রুপ ট্রিপে যোগ দিন, শুধু নিজের সিটের ভাড়া দিন।',
            'from'  => 'নৌকা সুনামগঞ্জ শহর বা তাহিরপুর থেকে ছাড়ে। অনেক ট্রিপে নীলাদ্রি লেক, যাদুকাটা নদী ও শিমুল বাগানও থাকে।',
            'when'  => 'হাউসবোটের জন্য জুন থেকে সেপ্টেম্বর ভালো, হাওর তখন ভরা। শীতে অতিথি পাখি দেখা যায়, তখন ছোট নৌকা চলে।',
            'check' => 'লাইফ জ্যাকেট, কেবিন না খোলা ডেক, খাবার এবং আবহাওয়া খারাপ হলে কী হবে জেনে নিন।',
        ],
    ],
    'kuakata' => [
        'match' => ['kuakata', 'char bijoy', 'কুয়াকাটা', 'কুয়াকাটা', 'চর বিজয়'],
        'en' => [
            'name'  => 'Kuakata', 'title' => 'Kuakata boat trips: Char Bijoy and Fatrar Char by trawler',
            'intro' => 'Trawler and speedboat trips from Kuakata beach with seats left. See the time and fare, then book.',
            'from'  => 'Boats start from the Kuakata beach area. The usual trips go to Char Bijoy in the sea and to the forest at Fatrar Char.',
            'when'  => 'November to February, when the sea is calm. Char Bijoy has red crabs and winter birds then.',
            'check' => 'It is an open sea trip: ask about life jackets and the return time, and do not go when there is a warning signal.',
        ],
        'bn' => [
            'name'  => 'কুয়াকাটা', 'title' => 'কুয়াকাটা ট্রলার ট্রিপ: চর বিজয় ও ফাতরার চর',
            'intro' => 'কুয়াকাটা সৈকত থেকে যেসব ট্রলার ও স্পিডবোট ট্রিপে সিট খালি আছে। সময় ও ভাড়া দেখে বুক করুন।',
            'from'  => 'কুয়াকাটা সৈকত এলাকা থেকে বোট ছাড়ে। বেশি যাওয়া হয় সাগরের চর বিজয় ও ফাতরার চরের বনে।',
            'when'  => 'নভেম্বর থেকে ফেব্রুয়ারি, সাগর তখন শান্ত। চর বিজয়ে তখন লাল কাঁকড়া ও অতিথি পাখি দেখা যায়।',
            'check' => 'এটি খোলা সাগরের ট্রিপ: লাইফ জ্যাকেট ও ফেরার সময় জেনে নিন, সতর্ক সংকেত থাকলে যাবেন না।',
        ],
    ],
    'kaptai-lake' => [
        'match' => ['kaptai', 'rangamati', 'কাপ্তাই', 'রাঙামাটি', 'রাঙ্গামাটি'],
        'en' => [
            'name'  => 'Kaptai Lake', 'title' => 'Kaptai Lake boat trip in Rangamati: Shuvolong and the hanging bridge',
            'intro' => 'Boats and houseboats on Kaptai Lake with seats left. Book one seat or a place for the whole family.',
            'from'  => 'Boats leave from the ghats of Rangamati town. A usual day covers the hanging bridge, Shuvolong waterfall and the islands of the lake.',
            'when'  => 'The waterfalls are full in and after the rains, about July to October. Winter is best for a calm, clear day on the lake.',
            'check' => 'Ask which stops are included, how long the boat waits, and whether lunch and entry fees are in the fare.',
        ],
        'bn' => [
            'name'  => 'কাপ্তাই লেক', 'title' => 'কাপ্তাই লেক নৌকা ভ্রমণ: রাঙামাটি, শুভলং ও ঝুলন্ত সেতু',
            'intro' => 'কাপ্তাই লেকের যেসব নৌকা ও হাউসবোটে সিট খালি আছে। একটি সিট বা পুরো পরিবারের জন্য বুক করুন।',
            'from'  => 'রাঙামাটি শহরের ঘাট থেকে নৌকা ছাড়ে। এক দিনে সাধারণত ঝুলন্ত সেতু, শুভলং ঝরনা ও লেকের দ্বীপগুলো ঘোরা যায়।',
            'when'  => 'বর্ষা ও তার পরে, মোটামুটি জুলাই থেকে অক্টোবর, ঝরনায় পানি বেশি। শান্ত ও পরিষ্কার দিনের জন্য শীতকাল ভালো।',
            'check' => 'কোন কোন জায়গায় থামবে, কতক্ষণ থাকবে, দুপুরের খাবার ও প্রবেশ ফি ভাড়ার মধ্যে কি না জেনে নিন।',
        ],
    ],
    'nijhum-dwip' => [
        'match' => ['nijhum', 'hatiya', 'নিঝুম', 'হাতিয়া', 'হাতিয়া'],
        'en' => [
            'name'  => 'Nijhum Dwip', 'title' => 'Nijhum Dwip and Hatiya trip by launch and trawler',
            'intro' => 'Launch and trawler trips to Hatiya and Nijhum Dwip with seats left. Travel with a group and share the cost.',
            'from'  => 'Many people take the launch from Sadarghat, Dhaka to Hatiya, then go on by road and trawler. Others come through Noakhali.',
            'when'  => 'November to February: calm rivers, deer in the forest and migratory birds on the chars.',
            'check' => 'The journey takes a night or more. Ask about the cabin or deck, the change of boats, and where you sleep on the island.',
        ],
        'bn' => [
            'name'  => 'নিঝুম দ্বীপ', 'title' => 'নিঝুম দ্বীপ ও হাতিয়া ট্রিপ: লঞ্চ ও ট্রলারে',
            'intro' => 'হাতিয়া ও নিঝুম দ্বীপের যেসব লঞ্চ ও ট্রলার ট্রিপে সিট খালি আছে। গ্রুপে যান, খরচ ভাগ হবে।',
            'from'  => 'অনেকে ঢাকার সদরঘাট থেকে লঞ্চে হাতিয়া যান, তারপর সড়ক ও ট্রলারে। নোয়াখালী হয়েও যাওয়া যায়।',
            'when'  => 'নভেম্বর থেকে ফেব্রুয়ারি: নদী শান্ত, বনে হরিণ আর চরে অতিথি পাখি দেখা যায়।',
            'check' => 'যেতে এক রাত বা বেশি লাগে। কেবিন না ডেক, কোথায় বোট বদল, দ্বীপে থাকার ব্যবস্থা জেনে নিন।',
        ],
    ],
    'maheshkhali' => [
        'match' => ['maheshkhali', 'moheshkhali', 'sonadia', 'মহেশখালী', 'সোনাদিয়া', 'সোনাদিয়া'],
        'en' => [
            'name'  => 'Maheshkhali', 'title' => 'Maheshkhali speedboat and trawler trips from Cox\'s Bazar',
            'intro' => 'Speedboat and trawler trips from Cox\'s Bazar to Maheshkhali and Sonadia with seats left.',
            'from'  => 'Boats leave from the jetty ghats of Cox\'s Bazar town. Most day trips visit Adinath temple and the Rakhine village; some go on to Sonadia island.',
            'when'  => 'November to March, when the channel is calm. It can be done in half a day.',
            'check' => 'Ask about life jackets, the return time, and whether local transport on the island is in the fare.',
        ],
        'bn' => [
            'name'  => 'মহেশখালী', 'title' => 'মহেশখালী স্পিডবোট ও ট্রলার ট্রিপ: কক্সবাজার থেকে',
            'intro' => 'কক্সবাজার থেকে মহেশখালী ও সোনাদিয়ার যেসব স্পিডবোট ও ট্রলার ট্রিপে সিট খালি আছে।',
            'from'  => 'কক্সবাজার শহরের জেটি ঘাট থেকে বোট ছাড়ে। দিনের ট্রিপে সাধারণত আদিনাথ মন্দির ও রাখাইন পাড়া দেখা হয়, কিছু ট্রিপ সোনাদিয়া দ্বীপেও যায়।',
            'when'  => 'নভেম্বর থেকে মার্চ, চ্যানেল তখন শান্ত। আধা দিনেই ঘুরে আসা যায়।',
            'check' => 'লাইফ জ্যাকেট, ফেরার সময় এবং দ্বীপের ভেতরের গাড়িভাড়া মূল ভাড়ায় আছে কি না জেনে নিন।',
        ],
    ],
    'lalakhal' => [
        'match' => ['lalakhal', 'ratargul', 'লালাখাল', 'রাতারগুল'],
        'en' => [
            'name'  => 'Lalakhal', 'title' => 'Lalakhal boat trip in Sylhet: blue water of the Sari river',
            'intro' => 'Country boat trips to Lalakhal and nearby waters of Sylhet with seats left.',
            'from'  => 'Boats usually start from Sarighat, on the road from Sylhet to Jaflong, and follow the Sari river to Lalakhal.',
            'when'  => 'The water is clearest and bluest in the dry months, about November to March. In the rains it turns brown.',
            'check' => 'Ask how long the boat ride is, whether the road from Sylhet is included, and how many people share the boat.',
        ],
        'bn' => [
            'name'  => 'লালাখাল', 'title' => 'লালাখাল নৌকা ভ্রমণ: সিলেটের সারি নদীর নীল পানি',
            'intro' => 'লালাখাল ও সিলেটের আশপাশের যেসব নৌকা ট্রিপে সিট খালি আছে।',
            'from'  => 'নৌকা সাধারণত সিলেট-জাফলং সড়কের সারিঘাট থেকে ছাড়ে, সারি নদী ধরে লালাখাল যায়।',
            'when'  => 'শুকনো মাসে, মোটামুটি নভেম্বর থেকে মার্চ, পানি সবচেয়ে পরিষ্কার ও নীল। বর্ষায় ঘোলা হয়ে যায়।',
            'check' => 'নৌকায় কতক্ষণ, সিলেট থেকে গাড়ি আছে কি না, এক নৌকায় কতজন যাবে জেনে নিন।',
        ],
    ],
];
