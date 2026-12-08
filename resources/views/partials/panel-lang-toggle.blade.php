{{-- English / Bangla switch for the panels. It names the other language, written in the current one; panel-i18n.js keeps it in step. --}}
@php $pbPanelBn = ($_COOKIE['pb_panel_lang'] ?? '') === 'bn'; @endphp
<button type="button" class="pb-lang-toggle{{ !empty($floating) ? ' pb-lang-toggle--floating' : '' }}{{ !empty($class) ? ' ' . $class : '' }}"
        data-pb-lang-toggle data-i18n-skip
        aria-pressed="{{ $pbPanelBn ? 'true' : 'false' }}"
        title="{{ $pbPanelBn ? 'ইংরেজিতে দেখুন' : 'View in Bangla' }}"
        aria-label="{{ $pbPanelBn ? 'ইংরেজিতে দেখুন' : 'View in Bangla' }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
    <span data-pb-lang-label>{{ $pbPanelBn ? 'ইংরেজি' : 'Bangla' }}</span>
</button>
