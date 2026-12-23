<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use App\Repositories\PropertyRepository;
use App\Models\Promotion;
use App\Models\FeaturedDestination;
use App\Models\SiteSetting;
use App\Models\Property;
use App\Models\Booking;
use App\Models\CmsContent;
use App\Models\TourPackage;
use App\Models\Deal;
use App\Services\VIPLoyaltyService;

class PageController extends Controller
{
    public function __construct(
        protected PropertyRepository $properties
    ) {}

    public function switchCurrency(Request $request, string $code)
    {
        \App\Helpers\CurrencyHelper::setCurrency($code);
        return back()->with('success', "Currency switched to {$code}");
    }

    // ─────────────────────────────────────────────────────────────────────
    // HOMEPAGE — 100% Dynamic from DB/Admin/Vendor panels
    // ─────────────────────────────────────────────────────────────────────
    public function index(Request $request)
    {
        // Top-Tier HTTP Edge & Browser Caching Strategy (Pb / Airbnb standard)
        if (!headers_sent()) {
            if (Auth::check()) {
                header('Cache-Control: private, no-cache, no-store, must-revalidate');
            } else {
                // Public edge caching: 5 min on Cloudflare edge (s-maxage), 60s in user browser
                header('Cache-Control: public, max-age=60, s-maxage=300, stale-while-revalidate=600');
            }
        }

        $company = config('company');
        $theme   = config('theme');

        // ── Featured Properties (8 items across 2 rows of 4) ─────────
        $featuredProperties = $this->properties->getFeatured(8);
        $stats              = $this->properties->getSiteStats();

        // ── Dynamic Promotions from Admin panel (cached 10 min) ───────────
        $accommodationPromos = Cache::remember(
            'promotions:accommodation', 600,
            fn() => Promotion::active()->ofType('accommodation')->ordered()->get()
        );

        $flightActivityPromos = Cache::remember(
            'promotions:flights_activities', 600,
            fn() => Promotion::active()
                ->whereIn('type', ['flights', 'activities', 'destination', 'general'])
                ->ordered()->get()
        );

        // ── Featured Destinations from Admin CMS with Live DB Property Counts (cached 15 min) ──
        $destinations = Cache::remember('featured_destinations:with_counts', 900, function () {
            $dests = FeaturedDestination::active()->get();
            $cityCounts = Property::active()
                ->whereNotNull('city')
                ->selectRaw('LOWER(city) as city, COUNT(*) as total')
                ->groupBy('city')
                ->pluck('total', 'city');

            foreach ($dests as $d) {
                $cKey = strtolower(trim((string)($d->city ?? '')));
                $nKey = strtolower(trim((string)($d->name ?? '')));
                $count = $cityCounts[$cKey] ?? $cityCounts[$nKey] ?? null;
                if ($count === null) {
                    foreach ($cityCounts as $dbCity => $cTotal) {
                        if (($cKey !== '' && str_contains($cKey, $dbCity)) || ($nKey !== '' && str_contains($nKey, $dbCity)) || str_contains($dbCity, $cKey)) {
                            $count = $cTotal;
                            break;
                        }
                    }
                }
                $d->live_property_count = $count ?? 0;
            }
            return $dests;
        });

        // ── Property Type Stats from DB (live count, cached 30 min) ───────
        $propertyTypeCounts = Cache::remember('property_type_counts', 1800, function () {
            $counts = Property::active()
                ->selectRaw('LOWER(type) as property_type, COUNT(*) as count')
                ->groupBy('property_type')
                ->pluck('count', 'property_type');

            $types = ['hotel', 'resort', 'houseboat', 'homestay', 'apartment', 'villa', 'hostel', 'guesthouse', 'eco_lodge', 'cottage'];
            $result = [];
            foreach ($types as $t) {
                $result[$t] = $counts[$t] ?? 0;
            }
            $result['_total'] = $counts->sum();
            return $result;
        });

        // ── Home "Browse by Property Type" cards (Admin → Listing options → Property types) ──
        $homeTypeCards = Cache::remember('home_type_cards', 1800, function () {
            $counts = Property::active()
                ->selectRaw('LOWER(TRIM(type)) as t, COUNT(*) as n')
                ->groupBy('t')
                ->pluck('n', 't');

            return \App\Models\CatalogOption::query()
                ->where('group', \App\Models\CatalogOption::PROPERTY_TYPE)
                ->where('is_active', true)
                ->get()
                ->filter(fn ($o) => $o->isHomeCard())
                ->sortBy(fn ($o) => [$o->homeOrder(), $o->id])
                ->map(fn ($o) => [
                    'type'  => $o->slug,
                    'label' => $o->homeLabel(),
                    'img'   => $o->homeImageUrl(),
                    'count' => (int) ($counts[mb_strtolower($o->slug)] ?? $counts[mb_strtolower((string) $o->label)] ?? 0),
                ])
                ->values()
                ->all();
        });

        // ── Logged-in User Data ───────────────────────────────────────────
        $currentUser     = Auth::user();
        $userBookings    = 0;
        $recentBookings  = collect();
        $vipService      = app(VIPLoyaltyService::class);
        $vipRules        = $vipService->rules();
        $vipStats        = $vipService->getUserTier($currentUser);
        $vipTier         = $vipStats['tier'];
        $vipDiscount     = (float) $vipStats['discount_percent'];
        $vipNextTier     = $vipStats['next_tier'];
        $vipNextRequired = $vipNextTier ? (int) $vipRules['stays'][$vipNextTier] : null;

        if ($currentUser) {
            // Completed stays: the number the tier is earned with.
            $userBookings = (int) $vipStats['bookings_count'];

            $recentBookings = Cache::remember(
                "user_recent_bookings:{$currentUser->id}", 300,
                fn() => Booking::where('user_id', $currentUser->id)
                    ->with(['property:id,name,city,primary_image,type'])
                    ->latest()
                    ->limit(4)
                    ->get()
            );
        }

        // ── VIP tier stepper: the admin's rules ───────────────────────────
        $vipThresholds = [
            'bronze'   => 0,
            'silver'   => $vipRules['stays']['Silver'],
            'gold'     => $vipRules['stays']['Gold'],
            'platinum' => $vipRules['stays']['Platinum'],
            'diamond'  => $vipRules['stays']['Diamond'],
        ];

        // ── Platform settings used in homepage hero ────────────────────────
        $siteSettings = [
            'site_name'    => SiteSetting::get('site_name', $company['name'] ?? 'Prime Booking'),
            'site_tagline' => SiteSetting::get('site_tagline', ''),
        ];

        // ── Personalized Recent Searches for "Continue Your Search" ──────
        $sessionId = session()->getId();
        $recentSearches = \App\Models\SearchLog::recent(7)
            ->where(function ($q) use ($currentUser, $sessionId) {
                if ($currentUser) {
                    $q->where('user_id', $currentUser->id);
                }
                if ($sessionId) {
                    $q->orWhere('session_id', $sessionId);
                }
            })
            ->whereNotNull('resolved_city')
            ->where('resolved_city', '!=', '')
            ->select('resolved_city', 'check_in', 'check_out', 'guests', 'rooms')
            ->distinct()
            ->limit(4)
            ->get();

        // ── "Popular searches" hub: live cities and listings (cached 30 min) ──
        $seoHub = Cache::remember('home:seo_hub', 1800, function () {
            $cities = Property::active()
                ->whereNotNull('city')->where('city', '!=', '')
                ->selectRaw('city, COUNT(*) as n')
                ->groupBy('city')->orderByDesc('n')->orderBy('city')
                ->limit(10)->get()
                ->map(fn ($r) => ['city' => (string) $r->city, 'count' => (int) $r->n])->all();

            $hotels = Property::active()
                ->orderByDesc('star_rating')->orderByDesc('total_reviews')->orderByDesc('rating_score')->orderBy('name')
                ->limit(10)->get(['id', 'slug', 'name', 'star_rating', 'city'])
                ->map(fn ($p) => ['id' => $p->id, 'slug' => $p->slug, 'name' => (string) $p->name, 'stars' => (int) $p->star_rating])->all();

            return compact('cities', 'hotels');
        });

        // Admin > CMS & Content > Hero Slider. Active slides, in the admin's order (the admin pages
        // flush the cache on every change, so an edit shows at once).
        $heroAdminSlides = Cache::remember('home_hero_admin_slides', 900, fn () => \App\Models\HeroSlide::active()
            ->orderBy('sort_order')->orderBy('id')->get(['id', 'title', 'badge_text', 'image_path'])
            ->filter(fn ($slide) => trim((string) $slide->image_path) !== '')
            ->map(fn ($slide) => [
                'img'   => (string) $slide->image_path,
                'title' => trim((string) $slide->title) . (trim((string) $slide->badge_text) !== '' ? ' — ' . trim((string) $slide->badge_text) : ''),
            ])->values()->all());
        $heroMainTitle = trim((string) SiteSetting::get('hero_title', ''));

        return view('home', compact(
            'heroAdminSlides', 'heroMainTitle',
            'seoHub',
            'company', 'theme', 'featuredProperties', 'destinations', 'stats',
            'accommodationPromos', 'flightActivityPromos', 'propertyTypeCounts', 'homeTypeCards',
            'currentUser', 'userBookings', 'recentBookings', 'recentSearches',
            'vipTier', 'vipDiscount', 'vipNextTier', 'vipNextRequired', 'vipThresholds',
            'siteSettings'
        ));
    }

    // ─────────────────────────────────────────────────────────────────────
    // HOTEL DETAIL PAGE — Fully Dynamic from DB (Redis cached 15 min)
    // ─────────────────────────────────────────────────────────────────────
    public function hotelDetail($id)
    {
        $company  = config('company');
        $property = $this->properties->findWithRooms((int) $id);

        if (!$property) {
            abort(404, 'Property not found.');
        }

        $relatedProperties = $this->properties->getRelated($property, 4);

        return view('pages.hotel-detail', compact('company', 'property', 'relatedProperties'));
    }

    // ─────────────────────────────────────────────────────────────────────
    // DYNAMIC CMS & PUBLIC PAGES
    // ─────────────────────────────────────────────────────────────────────
    public function about()
    {
        $aboutCms = CmsContent::getContent('about');
        return view('pages.about', ['company' => config('company'), 'aboutCms' => $aboutCms]);
    }

    public function services()
    {
        $company     = config('company');
        $servicesCms = CmsContent::getContent('services');
        return view('pages.services', compact('company', 'servicesCms'));
    }

    public function packages()
    {
        $packages = Cache::remember('tour_packages_active', 600, fn() => TourPackage::active()->ordered()->get());
        return view('pages.packages', ['company' => config('company'), 'packages' => $packages]);
    }

    public function deals()
    {
        $deals = \App\Models\Deal::where('is_active', true)->latest('id')->get();
        $coupons = \App\Models\Coupon::where('status', 'active')
            ->where(function($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            })->get();

        return view('pages.deals', [
            'company' => config('company'),
            'deals'   => $deals,
            'coupons' => $coupons,
        ]);
    }

    public function contact()
    {
        $contactCms = CmsContent::getContent('contact_info');
        $siteSettings = [
            'email'   => SiteSetting::get('support_email', 'support@primebooking.com'),
            'phone'   => SiteSetting::get('support_phone', ''),
            'address' => SiteSetting::get('support_address', 'Dhaka, Bangladesh'),
        ];
        return view('pages.contact', ['company' => config('company'), 'contactCms' => $contactCms, 'siteSettings' => $siteSettings]);
    }

    /** Authors and licences of the free-licence photos used on the site (required by CC BY / CC BY-SA). */
    public function photoCredits()
    {
        $credits = \App\Models\FeaturedDestination::query()
            ->whereNotNull('image_credit')
            ->orderBy('sort_order')->orderBy('city')
            ->get()
            ->filter(fn ($d) => is_array($d->image_credit) && !empty($d->image_credit['source']))
            ->values();

        return view('pages.photo-credits', ['credits' => $credits]);
    }

    public function privacy()
    {
        $privacyCms = CmsContent::getContent('privacy_policy', 'Privacy Policy', 'Our privacy policy details how we protect your data.');
        return view('pages.privacy', ['company' => config('company'), 'privacyCms' => $privacyCms]);
    }

    public function terms()
    {
        $termsCms = CmsContent::getContent('terms_conditions', 'Terms & Conditions', 'Our terms and conditions.');
        return view('pages.terms', ['company' => config('company'), 'termsCms' => $termsCms]);
    }

    public function trips()
    {
        $user = auth()->user();

        // Trips = stays that are still ahead or in progress, soonest first.
        $userBookings = $user
            ? Booking::where(fn ($q) => $this->ownedBy($q, $user, 'guest_email'))
                ->whereIn('status', ['pending', 'confirmed'])
                ->whereDate('check_out', '>=', site_today())
                ->with('property:id,name,city,primary_image,slug')
                ->orderBy('check_in')
                ->limit(50)
                ->get()
            : collect();

        return view('pages.trips', ['company' => config('company'), 'userBookings' => $userBookings]);
    }

    /**
     * Rows a signed-in user owns: their own, plus guest rows made with their
     * e-mail address once that address is verified.
     */
    private function ownedBy($query, $user, string $emailColumn): void
    {
        $query->where('user_id', $user->id);

        if ($user->email_verified_at && $user->email) {
            $query->orWhere($emailColumn, strtolower(trim((string) $user->email)));
        }
    }

    public function profile(VIPLoyaltyService $vipService)
    {
        $user = auth()->user();

        return view('pages.profile', [
            'company'         => config('company'),
            'user'            => $user,
            'vipStats'        => $user ? $vipService->getUserTier($user) : null,
            'linkedProviders' => $user
                ? $user->socialAccounts()->get(['provider', 'provider_email'])->keyBy('provider')
                : collect(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        // A Super Admin support session may look, never change sign-in or payout details.
        if (session()->has('impersonator_id')) {
            return back()->with('error', 'Profile, password and payout details cannot be changed during a support session.');
        }

        $user = auth()->user();
        if (!$user) {
            return back()->with('error', 'Please sign in to update your profile.');
        }

        $validated = $request->validate([
            'first_name'      => 'required|string|max:100',
            'last_name'       => 'nullable|string|max:100',
            'phone'           => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9][0-9\s\-]{6,18}$/'],
            'dob'             => 'nullable|date|before:today|after:1900-01-01',
            'gender'          => 'nullable|string|in:Male,Female,Other',
            'country'         => 'nullable|string|alpha|size:2',
            'passport_number' => ['nullable', 'string', 'regex:/^[A-Za-z0-9]{5,20}$/'],
            'passport_expiry' => 'nullable|date|after:today',
        ], [
            'phone.regex'           => 'Enter a valid phone number, for example +8801700000000.',
            'passport_number.regex' => 'A passport number has 5 to 20 letters and digits, without spaces.',
            'passport_expiry.after' => 'This passport has already expired.',
        ]);

        $clean = function (string $key) use ($validated): ?string {
            $value = trim(strip_tags((string) ($validated[$key] ?? '')));

            return $value === '' ? null : $value;
        };

        // Every field is saved as entered: a field left blank is cleared, never kept or guessed.
        $user->update([
            'name'            => trim($clean('first_name') . ' ' . $clean('last_name')) ?: $user->name,
            'phone'           => $clean('phone'),
            'dob'             => $clean('dob'),
            'gender'          => $clean('gender'),
            'country'         => ($country = $clean('country')) ? strtoupper($country) : null,
            'passport_number' => ($passport = $clean('passport_number')) ? strtoupper($passport) : null,
            'passport_expiry' => $clean('passport_expiry'),
        ]);

        return back()->with('success', 'Your personal profile & travel details have been updated successfully!');
    }

    /** POST /profile/avatar — replace the account photo. */
    public function updateAvatar(Request $request)
    {
        if (session()->has('impersonator_id')) {
            return back()->with('error', 'Profile, password and payout details cannot be changed during a support session.');
        }

        $user = $request->user();

        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,webp|max:4096|dimensions:min_width=80,min_height=80,max_width=6000,max_height=6000',
        ], [
            'avatar.max'        => 'The photo may not be larger than 4 MB.',
            'avatar.dimensions' => 'The photo must be at least 80 × 80 pixels.',
        ]);

        $old  = $user->avatar;
        $path = $request->file('avatar')->store('uploads/avatars', 'public');

        $user->update(['avatar' => $path]);

        // Remove the previous upload; a provider photo (absolute URL) is not ours to delete.
        if ($old && ! str_starts_with($old, 'http')) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($old);
        }

        return back()->with('success', 'Your profile photo has been updated.');
    }

    public function vip(VIPLoyaltyService $vipService)
    {
        $user = Auth::user();
        $userVipStats = $vipService->getUserTier($user);

        return view('pages.vip', [
            'company'       => config('company'),
            'userVipStats'  => $userVipStats,
        ]);
    }

    public function cashback(Request $request, \App\Services\RewardPointService $rewardService)
    {
        $user = auth()->user();
        $rewardSummary = $rewardService->getUserRewardSummary($user);
        $transactions = $user
            ? \App\Models\RewardTransaction::where('user_id', $user->id)->latest()->paginate(10)
            : collect();
        $pendingPayouts = $user
            ? \App\Models\RewardPayoutRequest::where('user_id', $user->id)->latest()->take(5)->get()
            : collect();

        return view('pages.cashback', [
            'company'        => config('company'),
            'user'           => $user,
            'rewardSummary'  => $rewardSummary,
            'rewardRules'    => $rewardService->rules(),
            'transactions'   => $transactions,
            'pendingPayouts' => $pendingPayouts,
        ]);
    }

    public function submitRewardPayout(Request $request, \App\Services\RewardPointService $rewardService)
    {
        $request->validate([
            'points'          => 'required|integer|min:1',
            // Only the payout methods the admin has switched on.
            'payment_gateway' => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys($rewardService->getPayoutGateways()))],
            'account_number'  => ['required', 'string', 'min:6', 'max:34', 'regex:/^[A-Za-z0-9\-\s]+$/'],
            'account_name'    => 'nullable|string|max:100',
        ], [
            'payment_gateway.in'   => 'This payout method is not available.',
            'account_number.regex' => 'An account number may contain letters, digits, spaces and hyphens only.',
        ]);

        $user = auth()->user();
        if (!$user) {
            return redirect()->route('login')->with('error', 'Please login to request reward cashout.');
        }

        $result = $rewardService->requestPayout(
            $user,
            (int) $request->points,
            $request->payment_gateway,
            $request->account_number,
            $request->account_name
        );

        if (!$result['success']) {
            return back()->with('error', $result['message']);
        }

        return back()->with('success', $result['message']);
    }

    public function pointsmax()
    {
        return view('pages.pointsmax', [
            'company'        => config('company'),
            'linkedPrograms' => $this->pointsmaxPrograms(auth()->user()),
        ]);
    }

    /** GET /pointsmax/programs — the linked programmes as JSON (used by the rewards modal). */
    public function pointsmaxProgramsJson()
    {
        return response()->json([
            'status'   => 'success',
            'success'  => true,
            'programs' => $this->pointsmaxPrograms(auth()->user()),
        ]);
    }

    /**
     * Linked loyalty programmes: stored on the account for a signed-in guest,
     * in the session for a visitor who has not signed in yet.
     */
    private function pointsmaxPrograms($user): array
    {
        $programs = $user
            ? $user->pointsmax_programs
            : session('pointsmax_programs_guest', []);

        if (is_string($programs)) {
            $programs = json_decode($programs, true);
        }

        return is_array($programs) ? array_values(array_filter($programs, 'is_array')) : [];
    }

    private function savePointsmaxPrograms($user, array $programs): void
    {
        $programs = array_values($programs);

        if ($user) {
            $user->pointsmax_programs = $programs;
            $user->save();

            return;
        }

        session(['pointsmax_programs_guest' => $programs]);
    }

    public function linkPointsmaxProgram(Request $request)
    {
        $request->validate([
            // Only Prime Rewards and partners an admin has added and switched on.
            'code'          => ['required', 'string', \Illuminate\Validation\Rule::in(\App\Models\RewardPartner::linkableCodes())],
            'membership_id' => ['required', 'string', 'min:3', 'max:100', 'regex:/^[\pL\pN@._+\-\s]+$/u'],
            'account_name'  => 'nullable|string|max:120',
        ], [
            'code.in'             => 'This rewards program is not available.',
            'membership_id.regex' => 'A membership number may contain letters, digits, spaces and @ . _ + - only.',
        ]);

        if (session()->has('impersonator_id')) {
            $message = 'Loyalty programmes cannot be changed during a support session.';

            return $request->wantsJson() || $request->ajax()
                ? response()->json(['success' => false, 'message' => $message], 403)
                : back()->with('error', $message);
        }

        $partner = $request->code === \App\Models\RewardPartner::PRIME_CODE
            ? null
            : \App\Models\RewardPartner::where('code', $request->code)->first();
        $programName = $partner?->name ?? 'Prime Rewards Club';

        $user    = auth()->user();
        $current = $this->pointsmaxPrograms($user);

        // Linking the same programme again updates it instead of adding a second card.
        $existingIndex = null;
        foreach ($current as $idx => $p) {
            if (($p['code'] ?? null) === $request->code || strcasecmp((string) ($p['program'] ?? ''), $programName) === 0) {
                $existingIndex = $idx;
                break;
            }
        }

        // The first programme is always the primary one; later ones only when asked.
        $isPrimary = $current === [] || $request->boolean('is_primary');
        if ($isPrimary) {
            foreach ($current as &$p) {
                $p['is_primary'] = false;
            }
            unset($p);
        }

        $accountName = trim(strip_tags((string) $request->input('account_name')));

        $newProgram = [
            'id'            => $existingIndex !== null ? (string) ($current[$existingIndex]['id'] ?? Str::uuid()) : (string) Str::uuid(),
            'program'       => $programName,
            'membership_id' => trim((string) $request->membership_id),
            'account_name'  => $accountName !== '' ? $accountName : null,
            'code'          => $request->code,
            'category'      => $partner?->category ?? 'prime',
            'is_primary'    => $isPrimary,
            'linked_at'     => now()->format('d M Y'),
        ];

        if ($existingIndex !== null) {
            $current[$existingIndex] = $newProgram;
        } else {
            $current[] = $newProgram;
        }

        $this->savePointsmaxPrograms($user, $current);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'message'  => 'PointsMAX program linked successfully!',
                'program'  => $newProgram,
                'programs' => array_values($current),
            ]);
        }

        return redirect()->back()->with('success', 'PointsMAX program linked successfully!');
    }

    public function unlinkPointsmaxProgram(Request $request, $id)
    {
        if (session()->has('impersonator_id')) {
            $message = 'Loyalty programmes cannot be changed during a support session.';

            return $request->wantsJson() || $request->ajax()
                ? response()->json(['success' => false, 'message' => $message], 403)
                : back()->with('error', $message);
        }

        $user    = auth()->user();
        $current = $this->pointsmaxPrograms($user);

        $remaining = array_values(array_filter($current, fn ($item) => (string) ($item['id'] ?? '') !== (string) $id));

        if (count($remaining) === count($current)) {
            $message = 'This program is not linked to your account.';

            return $request->wantsJson() || $request->ajax()
                ? response()->json(['success' => false, 'message' => $message, 'programs' => $remaining], 404)
                : redirect()->back()->with('error', $message);
        }

        // Removing the primary programme hands that role to the next one.
        if ($remaining !== [] && ! collect($remaining)->contains(fn ($p) => ! empty($p['is_primary']))) {
            $remaining[0]['is_primary'] = true;
        }

        $this->savePointsmaxPrograms($user, $remaining);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'message'  => 'Program unlinked successfully.',
                'programs' => $remaining,
            ]);
        }

        return redirect()->back()->with('success', 'Program unlinked successfully.');
    }
    public function reviews()
    {
        $user = auth()->user();

        $userReviews = $user
            ? \App\Models\Review::where('user_id', $user->id)
                ->with('property:id,name,city,primary_image,slug')
                ->latest()
                ->paginate(10)
            : collect();

        // Stays the guest may review now. Same rule as PropertyDetailController::submitReview
        // (own confirmed/completed booking whose check-in has arrived), one row per property,
        // and only properties they have not reviewed yet.
        $pendingBookings = collect();
        if ($user) {
            $reviewed = \App\Models\Review::where('user_id', $user->id)->pluck('property_id');

            $pendingBookings = Booking::where('user_id', $user->id)
                ->whereIn('status', ['confirmed', 'completed'])
                ->whereDate('check_in', '<=', site_today())
                ->whereNotIn('property_id', $reviewed)
                ->whereHas('property')
                ->with('property:id,name,city,primary_image,slug')
                ->orderByDesc('check_out')
                ->limit(100)
                ->get()
                ->unique('property_id')
                ->take(5)
                ->values();
        }

        return view('pages.reviews', [
            'company'         => config('company'),
            'userReviews'     => $userReviews,
            'pendingBookings' => $pendingBookings,
        ]);
    }

    public function homes()
    {
        $vacationHomes = \App\Models\Property::whereIn('type', ['apartment', 'villa', 'homestay', 'cottage', 'Resort'])
            ->whereIn('status', ['active', 'published'])
            ->latest()
            ->take(6)
            ->get();
        return view('pages.homes', ['company' => config('company'), 'vacationHomes' => $vacationHomes]);
    }

    public function transfer()
    {
        $transfers = \App\Models\AirportTransfer::active()->get();
        return view('pages.transfer', ['company' => config('company'), 'transfers' => $transfers]);
    }

    public function subscriptions()
    {
        $user = auth()->user();

        return view('pages.subscriptions', [
            'company' => config('company'),
            'user'    => $user,
            'prefs'   => $user ? $user->subscriptionPreferences() : \App\Models\User::SUBSCRIPTION_DEFAULTS,
        ]);
    }

    public function updateSubscriptionSetting(Request $request)
    {
        if (session()->has('impersonator_id')) {
            return response()->json(['success' => false, 'message' => 'Preferences cannot be changed during a support session.'], 403);
        }

        $key = (string) $request->input('key');
        if (! array_key_exists($key, \App\Models\User::SUBSCRIPTION_DEFAULTS)) {
            return response()->json(['success' => false, 'message' => 'Unknown preference.'], 422);
        }

        $value = $request->input('value');

        if ($key === 'newsletter_frequency') {
            if (! in_array($value, \App\Models\User::NEWSLETTER_FREQUENCIES, true)) {
                return response()->json(['success' => false, 'message' => 'This option is not available.'], 422);
            }
        } else {
            $value = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($value === null) {
                return response()->json(['success' => false, 'message' => 'This preference is either on or off.'], 422);
            }
        }

        // Stored on the account, so the choice follows the guest to every device.
        $user = $request->user();
        $user->preferences = array_merge($user->preferences ?? [], [$key => $value]);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Subscription preference updated successfully.',
            'key'     => $key,
            'value'   => $value,
        ]);
    }

    public function hostProperty()
    {
        return view('pages.host_property', ['company' => config('company')]);
    }

}
