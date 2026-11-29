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

## Owner actions (not done by Claude — need the owner)

1. **Change passwords on live now**: `php artisan users:set-password admin.primebooking.bd@gmail.com` and the same for every admin/vendor account that may still use `password` (locally: admin@primebooking.com, admin@primeavn.com, vendor@primebooking.com, vendor@primeavn.com). Also set `ADMIN_LOGIN_SLUG` in the live `.env` (the default `pb-control-gate-99` is in the public repo).
2. Push the branch `hardening/session-1-3`; then on live (after a DB backup): `php artisan migrate --force` (2026_11_29_*, 2026_11_30_*, 2026_12_01_*), `php artisan catalog:sync`, `php artisan reviews:sync-ratings`, `php artisan optimize:clear`.
3. Live `.env`: `APP_ENV=production`, `APP_DEBUG=false`, a real `MAIL_MAILER`.
4. Decide whether to switch on the price-match guarantee (Settings → Booking) and add reward partners.

## Backlog, in order

1. **Property type search filters**: `PropertyRepository::resolveTypeAliases()` and the "Entire homes" filter still use fixed type lists; a type an admin adds is not filterable in the search sidebar. Read groups/aliases from the catalog. Also check `FilterAggregator` type counts.
2. **Checkout leftover**: `Room` 46 m² default; verify `$pbBadge` label casing.
3. **Static SEO copy**: the home page "Welcome to Prime Booking…" paragraph names other hotels ("Sea Pearl", "Ocean Paradise") and claims ("most trusted", "zero hidden fees") — make it a CMS/setting text. Footer developer credit (name + phone) — ask the owner whether to keep it.
4. **Admin and vendor completeness**: Featured Destinations (only 5 exist; rows need ≥9); bulk image/video upload; submit every admin/vendor form with *valid* data in tests (the sweep only sends empty/invalid input).
5. **Backend core**: ~268 empty PHP files in `app/`, `config/`, `database/seeders/`, `routes/admin.php`, `routes/vendor.php`. Delete the unused ones (check each is not referenced, e.g. providers in `bootstrap/providers.php`); implement what is needed: notifications (payment receipt, review request, vendor new-booking, payout), Policies, refund via gateway API (now manual `refund_pending` → admin enters reference).
6. **SEO and quality**: canonical/hreflang, sitemap, accessibility (keyboard and ARIA on clickable divs), performance budget, error monitoring. `hotel-detail.blade.php` defines `@section('title')` twice (lines ~18 and ~153).
7. 8 PHPUnit deprecations (`@test` doc-comments → attributes).
8. At the end: `graphify update .`, full test suite, visual parity run on all main pages at 1440 and 390 (and the 320→1440 scan for hotel and search), Bangla summary, then ask before committing.

## Decisions already taken by the owner

- Self-host and rename everything Agoda (no Agoda name anywhere).
- Promo cards → admin Promotions, numbers live or neutral.
- Search loading mascot → replaced (session 5).
- location_score 8.8 → NULL (done locally; ask before live).
- `reviews:sync-ratings` → done locally; ask before live.
- Reward partners → admin-managed (done, session 5).
- Card fields → same-size note pointing to SSLCommerz (done).
- "Do whatever is best": commit locally on the branch is allowed; pushing, deploying and anything on live still needs asking.
