/**
 * Prime Booking — Global Admin & Vendor Form Enhancer
 * Adds uniform gray-background leading icons to standalone inputs & selects
 * across all Admin & Vendor pages without disturbing existing listeners.
 */
(function () {
    'use strict';

    function inferIcon(el) {
        const type = (el.getAttribute('type') || '').toLowerCase();
        const hint = ((el.name || '') + ' ' + (el.id || '') + ' ' + (el.placeholder || '')).toLowerCase();

        if (type === 'email' || /email/.test(hint)) return 'fa-envelope';
        if (type === 'password' || /password|secret|pin/.test(hint)) return 'fa-lock';
        if (type === 'tel' || /phone|mobile|whatsapp|contact/.test(hint)) return 'fa-phone';
        if (type === 'date' || type === 'datetime-local' || /(^|[^a-z])(date|check_?in|check_?out|starts?|ends?|year)([^a-z]|$)/.test(hint) && !/colou?r|gradient/.test(hint)) return 'fa-calendar-days';
        if (type === 'time' || /(^|[^a-z])(time|hours?)([^a-z]|$)/.test(hint)) return 'fa-clock';
        if (type === 'url' || /url|link|website|facebook|instagram|youtube|map/.test(hint)) return 'fa-link';
        if (type === 'search' || /search|query|keyword/.test(hint)) return 'fa-magnifying-glass';
        if (/price|amount|fee|cost|budget|salary|revenue|payout|balance|taka|bdt/.test(hint)) return 'fa-bangladeshi-taka-sign';
        if (/percent|rate|discount|commission|tax|vat/.test(hint)) return 'fa-percent';
        if (/city|location|address|area|district|country|postal|zip|lat|lng|landmark/.test(hint)) return 'fa-location-dot';
        if (/company|brand|hotel|property|site_name|business/.test(hint)) return 'fa-building';
        if (/user|name|owner|vendor|admin|guest|customer|author/.test(hint)) return 'fa-user';
        if (/slug|code|coupon|promo|tag|badge/.test(hint)) return 'fa-tag';
        if (el.tagName === 'SELECT') return 'fa-list';
        return 'fa-pen';
    }

    function enhanceField(el) {
        if (!el || el.dataset.pbEnhanced) return;
        if (el.classList.contains('topbar-global-search-input')) return;
        if (el.closest('.lf, .lf-chips, .lf-ms, .lf-rep-row, .input-group, table, .dataTables_wrapper, .tox, .note-editor, header, nav, #stockiflyTopbar')) return;

        const tag = el.tagName;
        if (tag === 'INPUT') {
            const type = (el.getAttribute('type') || 'text').toLowerCase();
            if (['hidden', 'checkbox', 'radio', 'file', 'color', 'range', 'submit', 'button', 'reset', 'image'].includes(type)) return;
        } else if (tag !== 'SELECT') {
            return;
        }

        // Skip tiny inline inputs (e.g. width: 80px)
        const inlineW = el.style?.width;
        if (inlineW && parseInt(inlineW, 10) > 0 && parseInt(inlineW, 10) < 130) return;

        el.dataset.pbEnhanced = '1';
        const parent = el.parentNode;
        if (!parent) return;

        const group = document.createElement('div');
        group.className = 'input-group';
        if (el.classList.contains('form-control-sm') || el.classList.contains('form-select-sm')) {
            group.classList.add('input-group-sm');
        }

        const addon = document.createElement('span');
        addon.className = 'input-group-text lf-ig-icon';
        const icon = document.createElement('i');
        icon.className = 'fa-solid ' + inferIcon(el);
        addon.appendChild(icon);

        parent.insertBefore(group, el);
        group.appendChild(addon);
        group.appendChild(el);
    }

    function enhanceTable(tbl) {
        if (!tbl || tbl.dataset.pbTableEnhanced) return;
        tbl.dataset.pbTableEnhanced = '1';
        const existing = tbl.closest('.table-responsive, .pb-table-scroll');
        if (existing) {
            existing.classList.add('pb-table-scroll');
            existing.style.setProperty('overflow-x', 'auto', 'important');
            existing.style.setProperty('max-width', '100%', 'important');
            return;
        }
        const parent = tbl.parentNode;
        if (!parent) return;
        const wrap = document.createElement('div');
        wrap.className = 'table-responsive pb-table-scroll';
        parent.insertBefore(wrap, tbl);
        wrap.appendChild(tbl);
    }

    function run() {
        document.querySelectorAll('.card input, .card select, .stockifly-card input, .stockifly-card select, .modal-content input, .modal-content select, form input, form select')
            .forEach((el) => {
                try { enhanceField(el); } catch (_) {}
            });
        document.querySelectorAll('#stockiflyContent table, #vendorContent table, .card table, .stockifly-card table, .data-table-card table')
            .forEach((tbl) => {
                try { enhanceTable(tbl); } catch (_) {}
            });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run);
    } else {
        run();
    }
})();
