# Prime Booking — next session prompt

Paste everything below the line into a new Claude Code session opened in this repository.

---

You are continuing a top-tier hardening of Prime Booking (Laravel 12 OTA for Bangladesh).
Reply to me in Bangla. Work through the backlog below in order and keep going without stopping between items.

## Non-negotiable rules (from the owner)

1. **The design must not change by a single pixel**, on every screen size and especially on phones: layout, spacing, colours, fonts, icons, images, and the size and position of every card. Never hide a section because its data is missing.
2. **No fake or static data anywhere.** Every number, badge, review, price, discount, place, count and label comes from the database, live inventory or admin settings. No values keyed on a hotel's name or id, no invented reviews, no `?? 8.5` style defaults, no stock photos passed off as a hotel's own.
3. **When data is missing, keep the slot and show an honest value**: "—", "No reviews yet", "Not listed". Optional elements keep their space with `visibility: hidden`. Cards keep their size through `min-height` set to the measured original height (per breakpoint when needed).
4. **Everything is managed from admin, vendor or the API.** Nothing is pulled automatically from any OTA. The Agoda importer, its browser extension and sync command were deleted on purpose.
5. **No Agoda name anywhere** (code, classes, files, comments, URLs, meta). Use the `pb` prefix. All former `cdn*.agoda.net` assets are self-hosted under `public/assets/ds/`.
6. Do not commit, push, deploy, or run data-changing commands on live without asking first.
7. **Nothing is filled in automatically.** Admins and vendors enter every value. No default lists, no coordinates guessed from the city, no prices copied from rooms, no default check-in time, bed, view or language. Blank stays blank (site shows "—").

## How to prove "no design change" (mandatory for every UI edit)

- The baseline is git HEAD in a worktree at `../pb-baseline`, served on port 8124 (`php artisan serve --port=8124` from that folder). Its `.env` uses `CACHE_STORE=array`. Its hotel-detail view has only the `@endsectioneta` → `@endsection` typo fixed (HEAD rendered in quirks mode); keep that.
- The working copy is served on port 8123. A LAN copy runs on `0.0.0.0:8125` for phone testing (http://192.168.0.102:8125/).
- Measurement tools are in `docs/parity-tools/` (Playwright, `channel: 'chrome'`). Install once in a scratch folder: `npm i playwright@1.49.1` with `PLAYWRIGHT_SKIP_BROWSER_DOWNLOAD=1`. From Git Bash prefix commands with `MSYS_NO_PATHCONV=1`.
  - `measure.js <path> 1440,390 [--sel=css]` — box diff base vs current (class names are normalised agoda→pb).
  - `scan.js <path> "<sel>|||<sel>" <port> 320 1440` — height of each selector at every width 320→1440, 1px steps. Run for both ports and `diff` the output. This is how the per-breakpoint `min-height` values were found.
  - `leaf.js <path> <width> <selector> [nth]` — leaf-level tree of one section, base and current.
  - `costyle.js <tag>` — checkout: position + 21 computed styles of every element; compare two runs.
  - `net.js <paths…>` — failed requests, JS errors and external hosts per page.
  - `allh.js <ids> 1440,390` — key section heights for many hotels.
- Checkout `/book/108?room_id=115&…` creates a 20-minute room hold on each load. After many test loads, clear local test holds: `RoomHold::where('room_id',115)->where('created_at','>=',now()->subHours(3))->delete()`.
- Run `php vendor/bin/phpunit` after every step. Last run: **154 tests green**.

## Done (uncommitted, on `master`)

**Session 1** (see git diff): checkout amounts from `BookingPriceCalculator`, hotel page from `HotelPageData`, search card without name-keyed data, `reviews:sync-ratings` command.

**Session 2:**
- **Hotel page parity**: page height identical to HEAD at every width 320–1440 for hotel 108. Slot classes in `hotel-detail.blade.php` (`.pb-slot-highlights/-amenities/-room/-staycation/-urgency/-inline-note`) carry measured `min-height` per breakpoint. Staycation (224.73) and sidebar location card (529.19) use one uniform size for all hotels, because HEAD's heights came from fake city-keyed text.
- **Search page**: stays in quirks mode on purpose (a doctype changes the header and sidebar; see the Blade comment at the top). The filter sidebar keeps its original box and scrolls inside (hidden scrollbar), so no filter is cut off. "Location 7+/9+" now filters `location_score` (`location_rating[]`, also in API `/api/v1/search`). Area count no longer fakes "1". The coupon banner shows the real coupon from `Coupon::bannerOffer()` (Admin → Settings → Booking → "Search Page Coupon Banner"); "Activate coupon" → `POST /api/search-coupon/activate` stores `active_promo_code` in the session, and checkout applies it. Deleted the stray `resources/resources/...` view and the unused `smart-promo-banner`.
- **Agoda removed**: 294 CDN assets self-hosted in `public/assets/ds/`; 1,449 URLs rewritten; Agoda JS preloads, hreflang alternates (49), app ids, `@agoda` twitter, FB app id, `og:site_name`, ad slots and `agoda:*` meta deleted; checkout and search no longer show Agoda hotel photos (`pix8`); 25,043 identifiers and 22 files/folders renamed agoda→pb (two migrations renamed; both are `hasColumn`-guarded, so re-running is a no-op). Importer, extension, `hotels:sync-agoda-details` and Agoda-scraping scratch files deleted. Remaining: the font file `public/assets/ds/images/fonts/global-refresh/icons-*.ttf/.eot` has an internal font name containing the word (binary, invisible).
- **Home page**: the six promo cards are `Promotion` rows rendered by `components/home/promo-card.blade.php` (layouts split/brand/cover/deal). Offer lines use live tokens `{min_price}`, `{max_discount}`, `{package_count}`; unbacked claims (flight ৳3,499, BWH, fixed %) were replaced. Fake "Booked N times today", ৳3500/8.2/120/4-star/"Cox's Bazar" defaults, static dates, Unsplash fallbacks, static destination list (now admin Featured Destinations with live counts), stat defaults (29/9/8.7) and the "2,000+ hotels / bKash cashback" meta are gone. Admin Promotion form has the new fields; cache key `promotions:flights_activities` is now cleared on save.
- **Shared**: footer email/legal name/founded year/trade licence/city come from settings (Admin → Settings → Company). Rewards point value comes from `reward_point_value_bdt`. Layout default meta description comes from `seo_meta_description`. `SiteSetting::get` no longer leaks a static memo across processes and no longer runs a second query per cache hit.
- **Checkout**: the 2.7 MB inline CSSOM moved to `public/css/checkout/booking-cssom.css` (HTML 3.0 MB → 0.28 MB; 1514 elements × 21 styles identical). The summary panel is live: badge, stars, rating, review snippet, address, check-in/out times, cancellation, room size/occupancy/bed, amenity list and facility grid (+N more), low-stock reminders (shown only when ≤3 rooms are really left), "cheapest rate" note, discount %, tax rate (service charge 10% removed: not charged). "103+ million reviews" / "17 languages" replaced (settings `checkout_trust_1_title`, `checkout_trust_3_title`, `checkout_trust_3_text`). Card fields: no longer required, never sent, cleared on submit, and covered by a same-size note saying the card is entered on SSLCommerz. All checkout element heights identical at 1440 and 390.
- **Data (local DB only)**: ran migrations `2026_11_29_000001` (location_score default NULL) and `2026_11_29_000002` (promotion fields + six rows); set the 15 default `location_score = 8.8` to NULL; ran `reviews:sync-ratings` (all hotels now 0 reviews). **None of this has run on live.**
**Session 3 (listing forms):**
- **Option lists (`catalog_options`, `App\Models\CatalogOption`, `App\Services\Catalog\CatalogService`)**: room names, bed types, views, balcony/window, smoking, room facilities, bathroom features, hotel amenities, photo categories (gallery tabs), languages, pet policies, ribbon badges. Unique per (group, slug), so "deluxe  ROOM" = "Deluxe Room". Every form value goes through `resolve()`; a new value is added once. Seeded only with values listings already used (`php artisan catalog:sync`, safe to rerun) plus the five built-in gallery keys. Admin → CMS → **Listing options** (`/admin/listing-options`): add, rename (listings follow), merge duplicates, reorder, hide, delete unused. The old Amenities page/controller/model were removed (`/admin/amenities` redirects); search filter API reads amenities from the catalog.
- **One form for admin + vendor**: `resources/views/listing/property-form.blade.php`, `room-form.blade.php`, page wrappers `property-page` / `room-page`, components `x-listing.chips` and `x-listing.option-input`, assets `public/js/listing-form.js`, `public/css/listing-form.css`. Old admin/vendor create/edit views and the vendor room modals were deleted. Vendor got `vendor.rooms.create`.
- Rules: no duplicate hotel (name + city) and no duplicate room name inside a hotel; check-in/out required (HH:MM); Drive/Dropbox/Facebook video links refused with a hint; double submit blocked; unsaved-changes warning; bulk photo upload with per-photo category (new category = new gallery tab) and caption; nearby places as rows; admin guest rating/review count no longer editable (earned from reviews); `rooms_left` field dropped (site uses inventory).
- Bugs fixed: renaming a hotel changed its URL slug; the edit form's prefilled link box re-added deleted photos; admin amenity checkboxes saved `wifi`/`pool` codes; `find()` preferred an alias over an exact name.
- Fake fallbacks removed: Property model no longer sets lat/lng from the city; DB defaults dropped (migration `2026_11_30_000002`: check-in 14:00, check-out 12:00, "Pets Not Allowed", "1 King Bed", "City View", "Private Balcony", "Non-Smoking", 1 bathroom, 1 child); hotel page room modal no longer shows 38 m², "City view", always "Non-smoking", or "Shower"; room filters no longer assume breakfast/cancellation; `Room::formatted_size` → "—"; brochure "Scenic view" → "—".
- Local DB: migrations `2026_11_30_000001/2` ran, catalog built from real data. **Not run on live.**

**Session 4 (committed on branch `hardening/session-1-3`, not pushed):**
- Security: `safe_html()` (Symfony HtmlSanitizer) on property description, blog and CMS content (stored XSS); composer patch updates (laravel 12.74, commonmark, symfony) → `composer audit` clean; CSRF exemption narrowed to `payment/ssl/{success,fail,cancel,ipn}` and `payment/bkash/callback`; personal `<meta name="author">` removed; both Cox's Bazar import commands deleted (backlog 6 done).
- Refund: cancelling a paid booking → `payment_status = refund_pending` (ledger refund entry written once). Admin booking page: "Refund reference" field; `refunded` requires it and sets `refund_reference`/`refunded_at` (migration `2026_11_30_000003`, ran locally only). Admin payment changes are row-locked and forward-only (paid → refunded; no paid → pending).
- Places: `resources/data/bangladesh_geo.json` now has all 495 official upazilas (64/64 districts, source nuhil/bangladesh-geocode, BBS) with coordinates and `aliases`. `BangladeshLocationService::canonicalName()` maps any spelling/Bangla/legacy name to the registry name; `PropertyFormService::city()` saves that. Property form lists every upazila with its district (was capped at 80). No emoji labels.
- Star rating: no `?? 3` default; "Not star-rated" (0) option.
- `tests/Feature/AdminVendorRouteSweepTest.php`: every admin/vendor GET page for admin, super admin, vendor; every POST/PUT/DELETE with empty body and missing ids; guest/customer/vendor role isolation; cross-vendor access. 146 tests green.
- Still not covered by tests: submitting each admin/vendor form with *valid* data (only empty/invalid input is swept).

**Session 5 (committed on `hardening/session-1-3`, not pushed; 154 tests green):**
- **Critical security**: admin login had a backdoor — it created/re-activated `admin.primebooking.bd@gmail.com` as super admin and reset its password to `Prime@Booking,2026` (also printed and auto-filled on the admin login page; the vendor login printed `vendor@primebooking.com` / `password`). All removed: exact e-mail match only, one generic error, no role or password ever set by signing in (password or Google/Facebook), old migration/seeder no longer contain a password. Covered by `tests/Feature/LoginSecurityTest.php`. **On live these passwords are probably still active — the owner must change them (see "Owner actions").**
- Reward partners (backlog 1 done): `reward_partners` table, `App\Models\RewardPartner`, Admin → VIP & Loyalty → **Reward Partners** (`/admin/reward-partners`: add, edit, logo PNG/JPG/WebP, order, hide, delete). Modal shows Prime + active partners only, live pills/counts; `/pointsmax/link` accepts only offered codes and takes the name from the DB. Duplicate `/pointsmax/programs` route removed. Tests: `RewardPartnerTest`, updated `PointsMaxLoyaltyTest`.
- Price guarantee (backlog 2 claims done): `price_guarantee()` helper, Admin → Settings → Booking → "We offer a price-match guarantee" (default OFF; off shows same-size honest text) on checkout, booking form, hotel page, home, search title, VIP page.
- Fake/static data removed: mobile menu showed "Shawon ." + "VIP Bronze" to every visitor (now the real user / "Sign in"); search popover invented 6 destinations with fake counts and static subtitles (now DB counts + registry labels via `BangladeshLocationService::placeInfo()/placeLabel()`); search social meta hard-coded to Cox's Bazar; demo listing fallback (`HotelSearchApiService`, fake rooms) deleted; developer HTML comment with name/phone removed; unused fake Google account chooser view deleted; support phone/e-mail everywhere read via `support_phone()` / `support_email()` from settings.
- Agoji gif replaced by `public/images/pb/search-loader.svg` (same 72px box).
- Property types are a Listing options list (`CatalogOption::PROPERTY_TYPE`, keyed like gallery tabs: label editable, key fixed), seeded by migration `2026_12_01_000002` with the existing nine types; form + validation read it.
- Local DB only: migrations `2026_12_01_000001/2` ran.

**Session 6 (on `hardening/session-1-3`, not pushed; 171 tests green, 0 deprecations). The owner said: from now on do not commit until all work is done, and ask first. Commits up to `c0243a2` plus a later SEO fix were made before that; the PHPUnit attribute change and this doc are uncommitted.**
- Property types: `catalog_options.meta` (`search_tabs`, `entire_home`), edited in Listing options → Property types; migration `2026_12_02_000001` seeds the nine types with the old grouping. Repository tab/sidebar/entire-home filters, `FilterAggregator` and the sidebar read the catalog, matching the stored type case-blind. Usage/merge now see capitalised stored types ("Hotel"). Tests: `PropertyTypeSearchTest`.
- Search card (phone): no-review cards show "—" / "No reviews yet" so the price no longer wraps at 320–335px. Price column is 99px for all cards (baseline varied 73–170px only because of fake badges).
- Checkout: the badge slot had two `style` attributes, so "Best Seller" showed on every hotel; fixed. `OtaHotelNormalizerService` (fake defaults) deleted.
- Home "Popular searches" hub: cities and hotels are live (`PageController` `$seoHub`), queries and SEO text are settings (`home_seo_heading/_text_1/_text_2/_queries`, helpers `home_seo_queries()`, `home_seo_text()`); guarantee wording follows `price_guarantee()`. Every block has measured per-breakpoint `min-height` → identical to HEAD 320–1440. Settings defaults no longer save "#1"/"Best prices guaranteed"/fake phone/e-mail.
- `AdminVendorValidSubmitTest`: every main admin/vendor form with valid data; found and fixed a 500 on featured-destination edit.
- 268 empty PHP files deleted; dead `Property::images()` removed; `SystemMessage` (never existed) → `Message` for package approval.
- Notifications: `BookingObserver` (vendor new booking, guest receipt on paid), `PayoutObserver` (paid/rejected), `bookings:request-reviews` daily 10:00 (migration `2026_12_02_000002`, `bookings.review_requested_at`). Tests: `BookingNotificationsTest`.
- Hotel page duplicate title/description sections removed.
- Parity: home, about, contact, deals identical at 1440/390; search 1440 identical, 390 −161 (fake badges removed, see above); hotel +18/+48 (session-2 uniform staycation/location sizes).

**Session 7 (launch audit, uncommitted on `hardening/session-1-3`; no UI change):**
- Checkout accepted `payment_method=cash|bank_transfer` from any client and confirmed the booking with no money taken (also `pay_at_hotel` while the admin had it off). Now `BookingFlowController::acceptedPaymentMethods()`: online methods (sslcommerz, card, bkash, nagad, rocket — all end on a gateway) plus `pay_at_hotel` only when offered.
- Simulated payments were on for every APP_ENV except the exact string `production`. Now only `local` and `testing` (`BookingLifecycleService::simulationAllowed()`).
- `/api/v1/payment/callback/{gateway}` had its own copy of the payment logic: it re-confirmed cancelled/expired bookings (overbooking) and skipped the lifecycle rules. It now verifies with the gateway and calls `BookingLifecycleService::confirmPayment()`; only `sslcommerz|bkash`, throttled.
- Root `index.php` copied `.env.example` (APP_DEBUG=true, no APP_KEY) when `.env` was missing. Now it copies only the live app's real `.env`, otherwise answers 503.
- Deleted `public/downloads/prime-booking-importer.zip` (Agoda scraper extension, publicly downloadable) and the unused `PaymentVerificationService` (auto-approved sandbox and Nagad payments).
- Admin/vendor chart scripts and hotel-page `hls.js` pinned to exact versions with SRI (chart.js 4.6.2, apexcharts 8.9.2, hls.js 1.7.4 — the versions `latest` served, so rendering is unchanged).
- Tests: 4 new in `CheckoutIntegrityTest`; `UltraDeepCoreArchitectureTest` payment test now checks lifecycle idempotency.

**Session 8 (security / workflow audit, uncommitted on `master`; no UI change):**
- `POST /api/v1/accounts/vendor/payout-request` let a vendor create a payout with `status = paid` (ledger "completed") with no admin approval and no money moved. Vendors now get a *pending* request (`AccountingService::requestVendorPayout()`, vendor row locked, balance checked); only staff can record an instant settlement. A vendor cannot pass another `vendor_id`.
- `POST /api/v1/accounts/rewards/estimate` (public) accepted any `user_id` and exposed that user's points balance. `user_id` is honoured for staff only. Also fixed: `user_available_points` was always 0 (read `points` instead of `points_balance`).
- `ADMIN_LOGIN_SLUG` was read with `env()` inside `routes/web.php`, so after `php artisan config:cache` the default `pb-control-gate-99` came back. Now `config('app.admin_login_slug')`. SMS `env()` fallbacks in `NotificationService` removed (config already covers them).
- Fake content removed: admin Blog, Hero and Featured Destinations pages auto-created sample posts (fake authors, 1,420 views, Unsplash photos), slides and destinations whenever the table was empty; a hero slide without a picture defaulted to an Unsplash photo (now a link or upload is required); the map API fell back to an Unsplash hotel photo (now `placeholder-hotel.svg`).
- Reviewed and found sound: vendor ownership scoping on every vendor controller, role guards in user management/impersonation, booking transaction (row lock + availability re-read + hold token), coupon and points atomic updates, payout double-request lock, SSLCommerz hash + validator check, CSRF exemptions, session cookie flags, rate limits on every public write, `composer audit` clean, raw SQL (constants only).
- Tests: `tests/Feature/LaunchAuditSession8Test.php` (7 tests).
- Known limits (not bugs, note for scale): `Cache::flush()` in 12 admin actions drops every cache key site-wide (rate-limit buckets, checkout idempotency keys) — replace with targeted `forget`/tags when a Redis store is in place; search by place uses `LIKE '%…%'` on name/address (add FULLTEXT or a search engine past ~100k listings); the sitemap lists the newest 1,000 hotels (split into a sitemap index past that); CMS admin page still seeds four skeleton legal pages when the table is empty (structural placeholders, editable).

**Session 9 (owner: "sob best kore daw … developer Shawon Howlader 01606352642 … sob dynamic … design change na"):**
- Live (session 8 follow-up): 9 of 10 staff accounts used known passwords and `ADMIN_LOGIN_SLUG` on live equalled the public default. Passwords were reset to random ones (given to the owner in chat), the slug rotated, `LOG_LEVEL=warning`.
- Owner answers to the session-6 questions: footer credit stays, now settings `developer_name/_title/_phone` (seeded "Shawon Howlader", "Software Engineer", "+8801606352642"); "24/7" is setting `support_hours` (seeded "24/7") on footer, about, contact, checkout confirmation, package voucher, vendor login; transfer pages use `transfer_hours`. Admin → Settings → Company. Migration `2026_12_03_000001`.
- Home "Browse by Property Type" cards: Listing options → Property types (`meta.home_card/home_label/home_order/home_image`, picture upload). The six former Unsplash photos are self-hosted in `public/images/pb/property-types/`; same labels/order, so the page looks the same.
- Removed invented values: schema.org phone was the developer's number and the address "Gulshan 2, Dhaka 1212" with Dhaka coordinates (now settings, geo dropped); booking voucher printed a fake card number, guest "NAZMUL MIA", fake dates, remarks, room, benefits, promotion, address and a made-up "free cancellation 3 days before" policy (now the booking's real frozen terms); "+880 9610-000000" helplines on package/transfer vouchers; invoice "bKash Online"/"Standard Room"/2 guests; package voucher Unsplash image and 3 days/2 nights; unused `pages/signin.blade.php` with admin/vendor demo passwords; admin settings default office "Gulshan-2, Dhaka-1212".
- Cache: every property save ran `Cache::flush()`, which also erased rate-limit counters and the checkout lock/idempotency keys. New `durable` cache store (own folder) for those; `cache.limiter = durable`.
- Two-step sign-in (TOTP, opt-in) for admin/super admin/vendor: `App\Services\Auth\TwoFactorService`, `TwoFactorController`, `/account/two-factor` (linked from the name in the admin/vendor topbar), code page `/two-factor/challenge` after every password login path (admin, vendor, generic `/login`) and `two_factor_code` on API login; 8 single-use recovery codes; codes single use. Migration `2026_12_03_000002`. QR library self-hosted `public/js/vendor/qrcode-generator-1.4.4.min.js`.
- Admin topbar showed "Super Administrator" for plain admins and "Super_admin" for super admins; fixed.
- Sitemap: all hotels (was capped at 1,000); past 10,000 `/sitemap.xml` becomes an index of `/sitemap-pages.xml` + `/sitemap-hotels-{n}.xml`.
- Keyboard access: `public/js/a11y-clickables.js` (role=button, tabindex, Enter/Space) on clickable divs; no visual change.
- `deploy_live.sh` / `.ps1` rewritten for the real Hostinger flow (wait for auto-deploy → `db:backup` → migrate → caches → smoke test; `StrictHostKeyChecking=accept-new`).
- Not done, needs the owner: SMTP credentials (live `MAIL_MAILER=log`), hPanel cron, offsite backup target, error-monitoring DSN, gateway refund API (needs sandbox credentials; manual refund flow works). Slow-query log entries on live are server latency (tables have 15–189 rows; primary-key lookups also slow), not missing indexes.
- Tests: `Session9HardeningTest` (13). Suite: 251 green.

**Session 10 (uncommitted on `master`; 320 tests green). Owner: "search filter, map, hotel page, 3-step booking — every button must work; checkout sign-in button does nothing".**
- Handover from the stopped parallel session checked: no `2026_12_05_200001` migration exists, the rewards pages and unsubscribe route are covered by green tests.
- **Map search** (`components/search/map-search.blade.php`, replaces the old modal in `results-interactions`): full screen, price pins, list in step with the map, sort, "update list as I move the map", my location, and the page's own filter form moved into a Filters panel (same filters, same code). Data: `GET /search?map=1&<filters>` (`SearchController::mapResults`, up to 300 hotels, real score only). Leaflet 1.9.4 self-hosted in `public/js/vendor/leaflet-1.9.4/` (was unpkg).
- **Search page controls** that did nothing: guests/rooms (was a browser `prompt` in a function that did not exist), date boxes (no past dates, check-out after check-in), destination suggestions (`components/search/results-searchbox-behaviour.blade.php`); Transport, "…", language, currency, account menu, My Trips, Download App (`results-header-menus.blade.php`). Unused `pb-searchbox-bar` view deleted.
- **Checkout**: "Sign in to autofill" goes to `/login?redirect=<checkout>` and comes back (`OAuthController::showLogin`, own-site paths only, never admin/vendor); signed-in guests see "Signed in: <name>" and get name/e-mail/phone filled. Dial-code picker (phone sent with the code), promo-code box on the discount card (reloads with `?promo=`), price "i" tooltips, "What's nearby?" opens the hotel location, payment-step summary bar opens the stay details. The countdown now shows the real room-hold time (was a fixed 00:04:07 / 19:50). The marketing box was pre-ticked and ignored: now unticked unless the account already opted in, and a ticked box saves `promo_emails`/`trip_offers` for signed-in guests.
- **Hotel page**: date rules as on search (both desktop and phone strips).
- Invented values removed: `properties.rating_score` defaulted to 8.5 (migration `2026_12_05_400001`, sets rows without reviews to 0; ran locally only); search suggestions showed "Guest Favorite" from that default and a fixed temperature per city (`CityInsightService` deleted, `insight` is null); international suggestions counted 0 hotels as 1; map API, brochure and compare pages printed 8.5/8.8/"120 reviews" defaults; unused `HotelBedsService` (fake Bangkok/Dubai hotels) deleted.
- Tests: `SearchMapAndCheckoutControlsTest` (5).

**Session 11 (uncommitted on `master`). Owner: "anything left or better — do it as a senior engineer".** Site-wide sweep (JS errors, failed requests, broken links, dead controls) at 1440 and 390; home height unchanged (9744 at 390).
- Home: cards without a photo asked for `/images/placeholder-hotel.svg` through `media_url` (403); they now use `primary_image` only. "Continue planning your trip" printed a fixed "Cox's Bazar · Oct 22 - Oct 23" until the browser had its own last search; it now renders the last logged search (else the destination with most live listings) with tomorrow/day-after dates, and the link carries them.
- Search suggestions: city and hotel pictures use the real cover photo or none; international list shows only cities with hotels (top 3, cache key `intl_cities_real_v8`).
- Search page header: `/apartments`, eSIM, `/travel-guides`, `/traveltips/` were 404 — now Homes, Services, Blog. **Owner: the eSIM link goes to Services, which has no eSIM content yet.**
- Footer app links: Admin → Settings → Company "iOS app URL" / "Android app URL" (`app_ios_url`, `app_android_url`, https only). Empty: the link shows a note that the app is not published yet.
- Floating offer cards: shown only while the advertised coupon works (`Coupon::advertisable('PRIMECASH8' / 'PRIME10')`); amount, code and booking count from the coupon; QR code is real (self-hosted `public/js/vendor/qrcode-generator-1.4.4.min.js`), pointing at the app or `/?promo=PRIME10`; "Activate" waits for the server instead of a localStorage flag.
- Home sticky search bar showed fixed values; it now mirrors the form.
- New `site_today()` helper (Admin → Settings time zone, default Asia/Dhaka). The app clock is UTC, so from 00:00 to 06:00 Bangladesh time "today" was yesterday: past-date checks on search, checkout and API, the online-cancel cut-off, and front-desk check-in / no-show now use the site day. The app timezone itself is unchanged (stored timestamps are UTC). **Owner decision: switch `APP_TIMEZONE` only with a data review.**
- Local test hotels `localtest-hotel-*` and LOCALTEST search logs deleted (local DB only).
- Tests: `SiteDayAndHonestWidgetsTest` (5); `CheckoutIntegrityTest` same-day cancel case uses `site_today()`.

**Session 12 (uncommitted on `master`). Owner: "admin, vendor and customer side fully dynamic and bug free; VIP, coupons, points, hotel and room add; no design change".** Suite green on SQLite and on MariaDB 10.4 (`DB_CONNECTION=mysql DB_DATABASE=prime_booking_e2e php vendor/bin/phpunit`); the full migration chain runs on MariaDB.
- **PrimeVIP tier (money bug)**: the tier counted every booking that was not cancelled, so unpaid, expired and future bookings raised it, and the spend rule compared "$200 / $400" with BDT totals, so one paid stay gave Platinum. Now `VIPLoyaltyService` is the only rule: a stay counts after check-out, when it was paid or the guest was checked in, not a no-show, not refunded, in the last 2 years (`VIPLoyaltyService::qualifying()`). Spend is BDT and off (0) until the admin sets it. Defaults are one set (2/5/10/15 stays, 5/8/12/18%). Home, `/vip`, the header, checkout, `/api/v1/vip/*` and Admin → VIP members all read it; a rule change shows at once. `/vip` no longer prints fixed numbers or perks that do not exist (free breakfast, priority support, "valid 6 months", flights count). Admin → VIP settings validates input; Admin → VIP members shows the real tier, the tier filter works. Tests: `VipTierRulesTest`.
- **Coupons**: editing a percentage coupon accepted any value (500% made rooms free); add and edit now share one rule set. New fields "Uses per customer" and "Max discount (BDT)" (migration `2026_12_08_000001`, **run on live after deploy**). `/api/v1/coupons/validate` had its own copy of the rules (no hotel scope); it now calls `CouponService`. Tests: `CouponLimitsTest`.
- **Points**: Admin → Rewards lists every member's usable, pending, earned and spent points with search; the admin user page shows the member's points, VIP tier and point history.
- **Duplicates**: a room save locks its property row and a new-hotel save takes a lock on name + city (`RoomFormService::create/update`, `PropertyFormService::exclusive`), so a double submit meets the duplicate rule instead of adding the listing twice.
- Removed: unrouted API listing write actions that created a made-up "Standard Deluxe Room"; `SiteSetting::vipTierForBookings`.
- Checked and found complete: every search-card part (Preferred badge, VIP deal badge, ribbon, highlight line, card switches, free cancellation, was-price, location score) has its field in the hotel form.
- **Decided (2026-12-08, owner: "do it the way a top OTA does")**: who pays for what. One rule in `App\Services\Booking\VendorSettlement`, stored on each booking (`commission_rate`, `commission_amount`, `vendor_payout_amount`, `vendor_discount_amount`) and read by every statement, KPI, dashboard and ledger row: commission on the room price only; VAT, service charge and add-ons go to the hotel in full; platform coupons, the VIP discount and reward points are paid by the platform; a coupon the hotel created (`coupons.vendor_id` set) is paid by the hotel; gateway fees are the platform's cost; the rate is the one in force when the booking was made. Migration `2026_12_08_000002` re-settles existing bookings (run locally; **on live it changes every vendor balance — back up and ask first**). Tests: `VendorSettlementTest`.
- Local DB had 7 pending migrations (home page 500 locally); they were run locally.
## Open questions for the owner (session 6)

1. Footer developer credit (name + phone): keep or remove?
2. "24/7 support" appears on 10 pages (footer, about, contact, checkout confirmation, vouchers…): true, or replace with the real hours (as a setting)?
3. Home "Browse Accommodations by Property Type": six fixed types with Unsplash stock photos. Make it admin-managed (type image upload in Listing options)?
4. Refund through the gateway API (SSLCommerz/bKash): which gateways are live, and are sandbox credentials available?
5. Featured Destinations: only 5 exist; the owner adds the rest in admin (no invented destinations).
6. Squash the session commits into one before pushing?

## Owner actions (not done by Claude — need the owner)

1. **Change passwords on live now**: `php artisan users:set-password admin.primebooking.bd@gmail.com` and the same for every admin/vendor account that may still use `password` (locally: admin@primebooking.com, admin@primeavn.com, vendor@primebooking.com, vendor@primeavn.com). Also set `ADMIN_LOGIN_SLUG` in the live `.env` (the default `pb-control-gate-99` is in the public repo).
2. Push the branch `hardening/session-1-3`; then on live (after a DB backup): `php artisan migrate --force` (2026_11_29_*, 2026_11_30_*, 2026_12_01_*, 2026_12_02_*), make sure the scheduler (`schedule:run`) and a queue worker run (e-mails are queued), `php artisan catalog:sync`, `php artisan reviews:sync-ratings`, `php artisan optimize:clear`.
3. Live `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `PAYMENT_ALLOW_SIMULATION=false`, a real `MAIL_MAILER`. Cron: `* * * * * php artisan schedule:run` (pending bookings expire only through it) and a queue worker (`queue:work --stop-when-empty` from cron on shared hosting), otherwise no e-mail is sent.
5. In the SSLCommerz merchant panel, check the IPN URL: `https://primebooking.com.bd/payment/ssl/ipn`.
6. `deploy_live.sh` only runs `git pull origin master`: it needs `php artisan down`, `composer install --no-dev -o`, `php artisan migrate --force`, `config:cache`, `route:cache`, `view:cache`, `up`. It also disables SSH host-key checking.
4. Decide whether to switch on the price-match guarantee (Settings → Booking) and add reward partners.

## Backlog, in order

Items 1–7 of the session-5 backlog are done (session 6). Remaining:

1. Act on the owner's answers to "Open questions" above (footer credit, 24/7, property-type cards, gateway refund).
2. **SEO and quality**: canonical/hreflang, sitemap content check, accessibility (keyboard and ARIA on clickable divs), performance budget, error monitoring. `hls.js@1` on the hotel page is an unpinned CDN version — pin it.
3. At the end: `graphify update .`, full test suite, parity run, Bangla summary, then ask before committing.

## Decisions already taken by the owner

- Self-host and rename everything Agoda (no Agoda name anywhere).
- Promo cards → admin Promotions, numbers live or neutral.
- Search loading mascot → replaced (session 5).
- location_score 8.8 → NULL (done locally; ask before live).
- `reviews:sync-ratings` → done locally; ask before live.
- Reward partners → admin-managed (done, session 5).
- Card fields → same-size note pointing to SSLCommerz (done).
- Discounts, taxes and gateway fees: settled like a top OTA (see `VendorSettlement`, session of 2026-12-08).
- "Do whatever is best": commit locally on the branch is allowed; pushing, deploying and anything on live still needs asking.
