@php $rewardPartners = \App\Models\RewardPartner::forModal(); @endphp
{{-- ── 1:1 EXACT PB "Select your rewards program" MODAL (Bangladeshi & Prime Booking Localized) ── --}}
<div class="modal fade rewards-program-modal-backdrop" id="selectRewardsProgramModal" tabindex="-1" aria-labelledby="selectRewardsProgramModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg" style="max-width: 790px;">
        <div class="modal-content border-0 rewards-modal-content position-relative">
            
            {{-- Pb Top-Right Close Button (Large crisp ✕) --}}
            <button type="button" class="rewards-modal-close-btn" data-bs-dismiss="modal" aria-label="Close" id="closeRewardsModalBtn">
                &times;
            </button>

            {{-- ════════ STEP 1: BROWSE & SEARCH REWARDS PROGRAMS ════════ --}}
            <div id="rewardsStepBrowse" class="rewards-step-panel active">
                <div class="rewards-modal-header">
                    <h3 class="rewards-modal-title" id="selectRewardsProgramModalLabel">
                        Select your rewards program
                    </h3>
                    <p class="rewards-modal-subtitle">
                        Link your rewards program to earn miles/points when making bookings on Prime Booking.
                    </p>
                    
                    {{-- 1:1 Pb Signature Search Input with Blue Focus Border --}}
                    <div class="rewards-search-box-wrap">
                        <input type="text" 
                               id="rewardsProgramSearchInput" 
                               class="rewards-search-input" 
                               placeholder="Search a reward program" 
                               autocomplete="off" 
                               spellcheck="false">
                        <i class="fa-solid fa-magnifying-glass rewards-search-icon"></i>
                        <button type="button" id="clearRewardsSearchBtn" class="rewards-clear-search-btn" style="display: none;">&times;</button>
                    </div>

                    {{-- Quick Filter Pills --}}
                    <div class="rewards-filter-pills mt-2 d-flex flex-wrap gap-2">
                        <button type="button" class="rewards-pill-btn active" data-filter="all">All ({{ $rewardPartners->count() + 1 }})</button>
                        @foreach($rewardPartners->pluck('category')->unique() as $rpCat)
                        <button type="button" class="rewards-pill-btn" data-filter="{{ $rpCat }}">{{ \App\Models\RewardPartner::CATEGORIES[$rpCat] ?? ucfirst($rpCat) }}</button>
                        @endforeach
                    </div>
                </div>

                {{-- Scrollable 3-Column Card Grid (Matches Screenshot 1:1) --}}
                <div class="rewards-cards-container" id="rewardsCardsContainer">
                    <div class="rewards-cards-grid" id="rewardsCardsGrid">

                        {{-- ── 1. PRIME BOOKING REWARDS ── --}}
                        <div class="rewards-card-item" 
                             data-code="prime_rewards" 
                             data-name="Prime Rewards Club" 
                             data-category="prime" 
                             data-rate="1 Pt = ৳{{ rtrim(rtrim(number_format(app(\App\Services\RewardPointService::class)->getPointValueInBdt(), 2), '0'), '.') }} Discount" 
                             data-placeholder="Enter your Prime Booking registered phone / email"
                             data-type="Official Club">
                            <div class="rewards-card-logo bg-gradient-prime">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                    <path d="M12 2L15.09 8.26L22 9.27L17 14.14L18.18 21.02L12 17.77L5.82 21.02L7 14.14L2 9.27L8.91 8.26L12 2Z" fill="#F59E0B" stroke="#D97706" stroke-width="1.2"/>
                                </svg>
                            </div>
                            <div class="rewards-card-meta">
                                <span class="rewards-card-name">Prime Rewards Club</span>
                                <span class="rewards-card-sub text-amber-600">Prime Exclusive (1 Pt = ৳{{ rtrim(rtrim(number_format(app(\App\Services\RewardPointService::class)->getPointValueInBdt(), 2), '0'), '.') }})</span>
                            </div>
                        </div>

                        {{-- Partner programmes: Admin → VIP & Loyalty → Reward Partners. --}}
                        @foreach($rewardPartners as $rp)
                        <div class="rewards-card-item"
                             data-code="{{ $rp->code }}"
                             data-name="{{ $rp->name }}"
                             data-category="{{ $rp->category }}"
                             data-rate="{{ $rp->rate_text }}"
                             data-id-label="{{ $rp->id_label }}"
                             data-placeholder="{{ $rp->id_placeholder ?: 'Enter your membership number' }}"
                             data-type="{{ $rp->category_label }}">
                            <div class="rewards-card-logo">
                                @if($rp->logo_path)
                                    <img src="{{ media_url($rp->logo_path) }}" alt="" width="28" height="28" style="object-fit:contain;" loading="lazy">
                                @else
                                    <span aria-hidden="true" style="font-weight:700;font-size:15px;color:#2067e1;">{{ mb_strtoupper(mb_substr($rp->name, 0, 1)) }}</span>
                                @endif
                            </div>
                            <div class="rewards-card-meta">
                                <span class="rewards-card-name">{{ $rp->name }}</span>
                                <span class="rewards-card-sub">{{ $rp->subtitle ?: $rp->category_label }}</span>
                            </div>
                        </div>
                        @endforeach

                    </div>

                    {{-- Empty State (When search yields no results) --}}
                    <div id="rewardsNoResults" class="rewards-empty-search text-center py-5" style="display: none;">
                        <i class="fa-solid fa-plane-slash text-muted mb-2" style="font-size: 32px;"></i>
                        <h6 class="fw-bold text-dark mb-1">No reward programs found</h6>
                        <p class="text-secondary small mb-0">Try searching with a different bank, airline or club name</p>
                    </div>
                </div>
            </div>

            {{-- ════════ STEP 2: LINK MEMBERSHIP FORM (SLIDES IN WHEN CARD IS CLICKED) ════════ --}}
            <div id="rewardsStepLink" class="rewards-step-panel" style="display: none;">
                <div class="rewards-modal-header pb-2">
                    <button type="button" class="rewards-back-btn" id="rewardsBackToBrowseBtn">
                        <i class="fa-solid fa-arrow-left me-1"></i> Back to programs
                    </button>
                    <h3 class="rewards-modal-title mt-2">
                        Link your rewards program
                    </h3>
                    <p class="rewards-modal-subtitle">
                        Enter your membership ID to start earning points/miles with every hotel booking.
                    </p>
                </div>

                {{-- Selected Program Highlight Banner --}}
                <div class="selected-program-preview-box mb-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="selected-program-logo" id="selectedProgramLogoBox">
                            {{-- Injected dynamically --}}
                        </div>
                        <div class="flex-grow-1">
                            <h5 class="fw-bold text-dark mb-0" id="selectedProgramNameText">Program Name</h5>
                            <span class="badge bg-primary-subtle text-primary fw-medium" id="selectedProgramCategoryBadge">Partner</span>
                            <span class="text-success ms-2 small fw-semibold" id="selectedProgramRateText"></span>
                        </div>
                    </div>
                </div>

                {{-- Actual Linking Form --}}
                <form id="pointsmaxLinkForm" action="{{ route('pointsmax.link') }}" method="POST">
                    @csrf
                    <input type="hidden" name="program" id="linkProgramInput">
                    <input type="hidden" name="code" id="linkCodeInput">
                    <input type="hidden" name="category" id="linkCategoryInput">

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small" id="membershipIdLabel">
                            Membership / Account Number: <span class="text-danger">*</span>
                        </label>
                        <input type="text" 
                               name="membership_id" 
                               id="linkMembershipIdInput" 
                               class="form-control rewards-input py-2" 
                               placeholder="Enter your membership number" 
                               required 
                               autocomplete="off">
                        <div class="form-text text-muted small" id="membershipHelpText">
                            Enter the account number associated with your frequent flyer or loyalty account.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">
                            Full Name on Account (Optional):
                        </label>
                        <input type="text" 
                               name="account_name" 
                               id="linkAccountNameInput" 
                               class="form-control rewards-input py-2" 
                               value="{{ auth()->user()?->name ?? '' }}"
                               placeholder="Name as shown on your membership">
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="is_primary" value="1" id="linkIsPrimaryCheck" checked>
                        <label class="form-check-label text-dark fw-medium small" for="linkIsPrimaryCheck">
                            Set as primary PointsMAX rewards program for Prime Booking
                        </label>
                    </div>

                    <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                        <button type="button" class="btn btn-outline-danger px-3 py-2 fw-semibold" id="unlinkProgramBtn" style="display: none; font-size: 13px;">
                            <i class="fa-regular fa-trash-can me-1"></i> Unlink Program
                        </button>
                        <div class="d-flex align-items-center gap-2 ms-auto">
                            <button type="button" class="btn btn-outline-secondary px-4 py-2 fw-semibold" id="cancelLinkBtn">
                                Cancel
                            </button>
                            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold d-flex align-items-center gap-2" id="submitLinkBtn" style="background-color: #2067e1; border: none;">
                                <span class="spinner-border spinner-border-sm" id="linkSpinner" style="display: none;" role="status"></span>
                                <span id="submitLinkBtnText">Link Program</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            {{-- ════════ STEP 3: SUCCESS CONFIRMATION ════════ --}}
            <div id="rewardsStepSuccess" class="rewards-step-panel text-center py-4" style="display: none;">
                <div class="success-icon-circle mx-auto mb-3">
                    <i class="fa-solid fa-check text-white"></i>
                </div>
                <h4 class="fw-bold text-dark mb-2">Program Linked Successfully!</h4>
                <p class="text-secondary small mb-4" id="successProgramMessage">
                    You're all set to earn points/miles on your next hotel reservation on Prime Booking.
                </p>
                <button type="button" class="btn btn-primary px-4 py-2 fw-semibold" data-bs-dismiss="modal" style="background-color: #2067e1; border: none;">
                    Done
                </button>
            </div>

        </div>
    </div>
</div>

<style>
/* ── 1:1 EXACT PB REWARDS MODAL STYLING ── */
.rewards-program-modal-backdrop .modal-backdrop {
    background-color: rgba(15, 23, 42, 0.75);
    backdrop-filter: blur(4px);
}
.rewards-modal-content {
    background: #ffffff;
    border-radius: 12px;
    padding: 28px 32px 30px 32px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    color: #1e293b;
    position: relative;
}

/* Pb White Close Cross (Positioned at top right) */
.rewards-modal-close-btn {
    position: absolute;
    top: 18px;
    right: 22px;
    background: transparent;
    border: none;
    font-size: 30px;
    font-weight: 300;
    line-height: 1;
    color: #94a3b8;
    cursor: pointer;
    transition: color 0.15s ease, transform 0.15s ease;
    z-index: 10;
    padding: 0;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.rewards-modal-close-btn:hover {
    color: #0f172a;
    transform: scale(1.1);
}

/* Header */
.rewards-modal-title {
    font-size: 22px;
    font-weight: 700;
    color: #1e293b;
    letter-spacing: -0.3px;
    margin-bottom: 4px;
}
.rewards-modal-subtitle {
    font-size: 13.5px;
    color: #475569;
    margin-bottom: 16px;
    line-height: 1.45;
}

/* 1:1 Pb Signature Blue Search Box */
.rewards-search-box-wrap {
    position: relative;
    width: 100%;
    margin-bottom: 8px;
}
.rewards-search-input {
    width: 100%;
    height: 42px;
    background: #ffffff;
    border: 1.5px solid #2067e1;
    border-radius: 6px;
    padding: 8px 38px 8px 14px;
    font-size: 14px;
    color: #1e293b;
    outline: none;
    transition: all 0.2s ease;
    box-shadow: 0 0 0 3px rgba(32, 103, 225, 0.1);
}
.rewards-search-input:focus {
    border-color: #1d4ed8;
    box-shadow: 0 0 0 4px rgba(32, 103, 225, 0.2);
}
.rewards-search-input::placeholder {
    color: #94a3b8;
    font-weight: 400;
}
.rewards-search-icon {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #2067e1;
    font-size: 14px;
    pointer-events: none;
}
.rewards-clear-search-btn {
    position: absolute;
    right: 32px;
    top: 50%;
    transform: translateY(-50%);
    background: transparent;
    border: none;
    color: #94a3b8;
    font-size: 18px;
    cursor: pointer;
    line-height: 1;
}

/* Filter Pills */
.rewards-pill-btn {
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 20px;
    padding: 4px 12px;
    font-size: 12px;
    font-weight: 500;
    color: #475569;
    cursor: pointer;
    transition: all 0.15s ease;
}
.rewards-pill-btn:hover {
    background: #e2e8f0;
    color: #0f172a;
}
.rewards-pill-btn.active {
    background: #2067e1;
    border-color: #2067e1;
    color: #ffffff;
}

/* Cards Container & 3-Column Grid */
.rewards-cards-container {
    max-height: 380px;
    overflow-y: auto;
    overflow-x: hidden;
    padding-right: 4px;
    margin-top: 14px;
}
/* Pb Scrollbar */
.rewards-cards-container::-webkit-scrollbar {
    width: 6px;
}
.rewards-cards-container::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 4px;
}
.rewards-cards-container::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
}
.rewards-cards-container::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}

.rewards-cards-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
}
@media (max-width: 768px) {
    .rewards-cards-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
@media (max-width: 480px) {
    .rewards-cards-grid {
        grid-template-columns: 1fr;
    }
}

/* Individual Card (1:1 Pb Screenshot Fidelity) */
.rewards-card-item {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    height: 70px;
    padding: 10px 12px;
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    position: relative;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    user-select: none;
}
.rewards-card-item:hover {
    border-color: #2067e1;
    background: #f0f7ff;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(32, 103, 225, 0.1);
}
.rewards-card-item.is-linked {
    border-color: #10b981;
    background: #f0fdf4;
}
.rewards-card-item.is-linked::after {
    content: "✓ Linked";
    position: absolute;
    top: 6px;
    right: 8px;
    font-size: 10px;
    font-weight: 700;
    color: #059669;
}

.rewards-card-logo {
    width: 38px;
    height: 38px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #ffffff;
    border: 1px solid #eef2f6;
    flex-shrink: 0;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}
.bg-gradient-prime {
    background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
    border-color: #334155;
}

.rewards-card-meta {
    flex-grow: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
}
.rewards-card-name {
    font-size: 13px;
    font-weight: 600;
    color: #1e293b;
    line-height: 1.25;
    white-space: normal;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.rewards-card-sub {
    font-size: 10.5px;
    color: #64748b;
    margin-top: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Step 2 Preview Banner */
.selected-program-preview-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 14px 16px;
}
.selected-program-logo {
    width: 48px;
    height: 48px;
    border-radius: 8px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 6px rgba(0,0,0,0.04);
}
.rewards-back-btn {
    background: none;
    border: none;
    padding: 0;
    color: #2067e1;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}
.rewards-back-btn:hover {
    text-decoration: underline;
}

.rewards-input {
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 14px;
}
.rewards-input:focus {
    border-color: #2067e1;
    box-shadow: 0 0 0 3px rgba(32, 103, 225, 0.15);
}

/* Step 3 Success Circle */
.success-icon-circle {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    background: #10b981;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    box-shadow: 0 10px 25px -5px rgba(16, 185, 129, 0.4);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modalEl = document.getElementById('selectRewardsProgramModal');
    if (!modalEl) return;

    const stepBrowse = document.getElementById('rewardsStepBrowse');
    const stepLink = document.getElementById('rewardsStepLink');
    const stepSuccess = document.getElementById('rewardsStepSuccess');
    
    const searchInput = document.getElementById('rewardsProgramSearchInput');
    const clearSearchBtn = document.getElementById('clearRewardsSearchBtn');
    const cardsGrid = document.getElementById('rewardsCardsGrid');
    const cardItems = document.querySelectorAll('.rewards-card-item');
    const noResults = document.getElementById('rewardsNoResults');
    const pillBtns = document.querySelectorAll('.rewards-pill-btn');

    const backBtn = document.getElementById('rewardsBackToBrowseBtn');
    const cancelBtn = document.getElementById('cancelLinkBtn');
    const linkForm = document.getElementById('pointsmaxLinkForm');
    const submitBtn = document.getElementById('submitLinkBtn');
    const spinner = document.getElementById('linkSpinner');

    let activeFilter = 'all';

    // ── 1. Real-time Search Filter ──
    function filterCards() {
        const query = searchInput.value.trim().toLowerCase();
        let visibleCount = 0;

        if (query.length > 0) {
            clearSearchBtn.style.display = 'block';
        } else {
            clearSearchBtn.style.display = 'none';
        }

        cardItems.forEach(card => {
            const name = (card.getAttribute('data-name') || '').toLowerCase();
            const category = card.getAttribute('data-category') || '';
            const sub = (card.querySelector('.rewards-card-sub')?.textContent || '').toLowerCase();

            const matchesCategory = (activeFilter === 'all') || (category === activeFilter);
            const matchesQuery = (query === '') || name.includes(query) || sub.includes(query);

            if (matchesCategory && matchesQuery) {
                card.style.display = 'flex';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        if (visibleCount === 0) {
            noResults.style.display = 'block';
        } else {
            noResults.style.display = 'none';
        }
    }

    searchInput?.addEventListener('input', filterCards);

    clearSearchBtn?.addEventListener('click', function() {
        searchInput.value = '';
        searchInput.focus();
        filterCards();
    });

    // ── 2. Category Pill Filter ──
    pillBtns.forEach(pill => {
        pill.addEventListener('click', function() {
            pillBtns.forEach(p => p.classList.remove('active'));
            this.classList.add('active');
            activeFilter = this.getAttribute('data-filter') || 'all';
            filterCards();
        });
    });

    // ── 3. Dynamic Linked Programs State Management ──
    let userLinkedPrograms = [];

    async function fetchUserPrograms() {
        try {
            const res = await fetch("{{ route('pointsmax.programs') }}", {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (data.status === 'success' || data.success) {
                userLinkedPrograms = data.programs || [];
                updateCardsLinkedState();
            }
        } catch (e) {
            console.warn('Could not fetch linked programs:', e);
        }
    }

    function updateCardsLinkedState() {
        cardItems.forEach(card => {
            const name = card.getAttribute('data-name') || '';
            const linked = userLinkedPrograms.find(p => (p.program || '').toLowerCase() === name.toLowerCase());
            if (linked) {
                card.classList.add('is-linked');
                card.dataset.linkedId = linked.id || '';
                card.dataset.linkedMemberId = linked.membership_id || '';
                card.dataset.linkedAccountName = linked.account_name || '';
                card.dataset.linkedIsPrimary = linked.is_primary ? '1' : '0';
            } else {
                card.classList.remove('is-linked');
                delete card.dataset.linkedId;
                delete card.dataset.linkedMemberId;
                delete card.dataset.linkedAccountName;
                delete card.dataset.linkedIsPrimary;
            }
        });
    }

    modalEl.addEventListener('show.bs.modal', function () {
        fetchUserPrograms();
    });

    // ── 4. Click Card -> Transition to Step 2 (Link / Update Form) ──
    cardItems.forEach(card => {
        card.addEventListener('click', function() {
            const name = this.getAttribute('data-name') || 'Rewards Program';
            const code = this.getAttribute('data-code') || '';
            const category = this.getAttribute('data-category') || '';
            const rate = this.getAttribute('data-rate') || '';
            const idLabel = this.getAttribute('data-id-label') || 'Membership / Account Number';
            const placeholder = this.getAttribute('data-placeholder') || 'Enter your membership ID';
            const logoSvg = this.querySelector('.rewards-card-logo')?.innerHTML || '';

            const isAlreadyLinked = this.classList.contains('is-linked');
            const linkedId = this.dataset.linkedId || '';
            const linkedMemberId = this.dataset.linkedMemberId || '';
            const linkedAccountName = this.dataset.linkedAccountName || '';
            const linkedIsPrimary = this.dataset.linkedIsPrimary === '1';

            // Populate Step 2
            document.getElementById('linkProgramInput').value = name;
            document.getElementById('linkCodeInput').value = code;
            document.getElementById('linkCategoryInput').value = category;
            document.getElementById('selectedProgramNameText').textContent = name;
            document.getElementById('selectedProgramCategoryBadge').textContent = category.toUpperCase();
            document.getElementById('selectedProgramRateText').textContent = rate;
            document.getElementById('selectedProgramLogoBox').innerHTML = logoSvg;
            
            const idInput = document.getElementById('linkMembershipIdInput');
            idInput.placeholder = placeholder;
            const idLabelEl = document.getElementById('membershipIdLabel');
            if (idLabelEl) {
                idLabelEl.innerHTML = '';
                idLabelEl.append(idLabel + ': ');
                const req = document.createElement('span');
                req.className = 'text-danger';
                req.textContent = '*';
                idLabelEl.append(req);
            }
            idInput.value = isAlreadyLinked ? linkedMemberId : '';

            const nameInput = document.getElementById('linkAccountNameInput');
            if (isAlreadyLinked && linkedAccountName) {
                nameInput.value = linkedAccountName;
            }

            const primaryCheck = document.getElementById('linkIsPrimaryCheck');
            primaryCheck.checked = isAlreadyLinked ? linkedIsPrimary : true;

            const unlinkBtn = document.getElementById('unlinkProgramBtn');
            const submitText = document.getElementById('submitLinkBtnText');

            if (isAlreadyLinked && linkedId) {
                unlinkBtn.style.display = 'inline-flex';
                unlinkBtn.dataset.unlinkId = linkedId;
                unlinkBtn.dataset.unlinkProgram = name;
                submitText.textContent = 'Update Program';
            } else {
                unlinkBtn.style.display = 'none';
                submitText.textContent = 'Link Program';
            }

            // Switch views
            stepBrowse.style.display = 'none';
            stepSuccess.style.display = 'none';
            stepLink.style.display = 'block';

            setTimeout(() => idInput.focus(), 150);
        });
    });

    // ── 5. Back / Cancel to Step 1 ──
    function returnToBrowse() {
        stepLink.style.display = 'none';
        stepSuccess.style.display = 'none';
        stepBrowse.style.display = 'block';
    }
    backBtn?.addEventListener('click', returnToBrowse);
    cancelBtn?.addEventListener('click', returnToBrowse);

    // Modal reset on close
    modalEl.addEventListener('hidden.bs.modal', function () {
        returnToBrowse();
        if (searchInput) {
            searchInput.value = '';
            filterCards();
        }
    });

    // ── 6. Unlink Program Handler ──
    const unlinkBtn = document.getElementById('unlinkProgramBtn');
    unlinkBtn?.addEventListener('click', async function() {
        const id = this.dataset.unlinkId;
        const progName = this.dataset.unlinkProgram || 'this program';
        if (!id) return;

        if (!confirm(`Are you sure you want to unlink ${progName}?`)) {
            return;
        }

        try {
            unlinkBtn.disabled = true;
            const res = await fetch(`{{ url('/pointsmax/unlink') }}/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            const data = await res.json();
            if (data.success) {
                userLinkedPrograms = userLinkedPrograms.filter(p => p.id !== id);
                updateCardsLinkedState();
                returnToBrowse();
                if (window.location.pathname.includes('pointsmax')) {
                    window.location.reload();
                }
            } else {
                alert(data.message || 'Could not unlink program.');
            }
        } catch(err) {
            console.error('Unlink error:', err);
        } finally {
            unlinkBtn.disabled = false;
        }
    });

    // ── 7. AJAX Form Submission to Real Backend (Functional) ──
    linkForm?.addEventListener('submit', async function(e) {
        e.preventDefault();

        submitBtn.disabled = true;
        spinner.style.display = 'inline-block';

        const formData = new FormData(linkForm);

        try {
            const response = await fetch(linkForm.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                // Show Step 3 Success
                document.getElementById('successProgramMessage').textContent = 
                    `${formData.get('program')} has been linked successfully. Start earning with your bookings!`;
                
                stepLink.style.display = 'none';
                stepBrowse.style.display = 'none';
                stepSuccess.style.display = 'block';

                // Refresh linked programs cache
                fetchUserPrograms();

                // If on pointsmax page, reload to show active card
                setTimeout(() => {
                    if (window.location.pathname.includes('pointsmax')) {
                        window.location.reload();
                    }
                }, 1000);
            } else {
                alert(data.message || 'Could not link rewards program. Please try again.');
            }
        } catch (err) {
            console.error('Error linking pointsmax program:', err);
            linkForm.submit();
        } finally {
            submitBtn.disabled = false;
            spinner.style.display = 'none';
        }
    });
});
</script>
