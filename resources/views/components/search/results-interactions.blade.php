{{--
    Behaviour for the search results page:
    - photo carousel arrows on each hotel card
    - wishlist heart
    - map search ("Search on map" and each card's "View on map"): components.search.map-search
--}}
@include('components.search.map-search')

<script>
(function () {
    // Card photo carousel
    window.changePbSlide = function (id, dir) {
        var slides = document.querySelectorAll('.prop-slide-' + id);
        if (!slides.length) return;
        var list = slides[0].parentElement;
        var width = list.clientWidth || 1;
        var current = Math.round(list.scrollLeft / width);
        var next = Math.max(0, Math.min(slides.length - 1, current + dir));
        list.scrollTo({ left: next * width, behavior: 'smooth' });
        var prev = document.getElementById('prev_arrow_' + id);
        var nxt = document.getElementById('next_arrow_' + id);
        if (prev) prev.classList.toggle('is-disabled', next === 0);
        if (nxt) nxt.classList.toggle('is-disabled', next === slides.length - 1);
        var counter = list.closest('[role="region"]') && list.closest('[role="region"]').parentElement.querySelector('[data-slide-counter]');
        if (counter) counter.textContent = (next + 1) + '/' + slides.length;
    };

    // Wishlist heart
    window.togglePbWishlist = function (id, btn) {
        var token = { content: @json(csrf_token()) };
        fetch(@json(route('wishlist.toggle')), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token ? token.content : '' },
            body: JSON.stringify({ property_id: id })
        }).then(function (r) {
            return r.json().then(function (d) { return { status: r.status, data: d }; });
        }).then(function (res) {
            if (res.status === 401) {
                window.location.href = (res.data && res.data.redirect) || @json(route('login'));
                return;
            }
            var saved = !!(res.data && res.data.is_wishlisted);
            var rect = btn.querySelector('rect');
            if (rect) rect.setAttribute('fill', saved ? '#e12d46' : '#252c38');
            btn.setAttribute('aria-pressed', saved ? 'true' : 'false');
            btn.setAttribute('aria-label', saved ? 'Remove from saved' : 'Save to trip');
        }).catch(function () {});
    };
})();
</script>

{{-- Mobile: the filter column is hidden on small screens; this button opens it as a full-screen panel. --}}
<style>
    #mobileFilterBtn { display: none; }
    @media (max-width: 991px) {
        #mobileFilterBtn {
            display: inline-flex; align-items: center; gap: 8px; position: fixed; left: 50%; bottom: 84px;
            transform: translateX(-50%); z-index: 999980; background: #2067e1; color: #fff; border: 0;
            border-radius: 999px; padding: 10px 20px; font-weight: 700; font-size: 14px; box-shadow: 0 6px 18px rgba(0,0,0,.25);
        }
        body.mobile-filters-open #searchPageLeftColumn {
            display: block !important; position: fixed !important; inset: 0 !important; z-index: 999990 !important;
            background: #fff !important; overflow-y: auto !important; padding: 56px 16px 24px !important; width: 100% !important; max-width: 100% !important;
        }
        body.mobile-filters-open #mobileFilterClose { display: block; }
        body.mobile-filters-open { overflow: hidden; }
    }
    #mobileFilterClose { display: none; position: fixed; top: 10px; right: 14px; z-index: 999995; border: 0; background: #f1f5f9; border-radius: 999px; width: 38px; height: 38px; font-size: 22px; line-height: 1; }
</style>
<button type="button" id="mobileFilterBtn" aria-controls="searchPageLeftColumn" aria-expanded="false">
    <i class="fa-solid fa-sliders"></i> Filters
</button>
<button type="button" id="mobileFilterClose" aria-label="Close filters">&times;</button>
<script>
(function () {
    function set(open) {
        document.body.classList.toggle('mobile-filters-open', open);
        var b = document.getElementById('mobileFilterBtn');
        if (b) b.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    document.addEventListener('click', function (e) {
        if (e.target.closest('#mobileFilterBtn')) set(true);
        if (e.target.closest('#mobileFilterClose')) set(false);
    });
})();
</script>