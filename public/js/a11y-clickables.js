/*
 * Keyboard access for clickable non-button elements (divs, spans, cards with onclick or
 * data-bs-toggle). Adds role="button" and tabindex="0" when missing, and makes Enter and
 * Space trigger the click. Nothing changes for mouse users: browsers draw the focus ring
 * only for keyboard focus (:focus-visible). Also covers content added later (modals, AJAX).
 */
(function () {
    'use strict';

    var NATIVE = /^(A|BUTTON|INPUT|SELECT|TEXTAREA|SUMMARY|LABEL|OPTION|IFRAME|VIDEO|AUDIO)$/;
    var SELECTOR = '[onclick], [data-bs-toggle]:not(a):not(button)';

    function enhance(el) {
        if (!el || el.nodeType !== 1 || NATIVE.test(el.tagName) || el.dataset.pbA11y) {
            return;
        }
        if (el.closest('a, button')) {
            return; // already inside a focusable control
        }
        el.dataset.pbA11y = '1';
        if (!el.hasAttribute('role')) {
            el.setAttribute('role', 'button');
        }
        if (!el.hasAttribute('tabindex')) {
            el.setAttribute('tabindex', '0');
        }
    }

    function scan(root) {
        if (root.matches && root.matches(SELECTOR)) {
            enhance(root);
        }
        if (root.querySelectorAll) {
            root.querySelectorAll(SELECTOR).forEach(enhance);
        }
    }

    document.addEventListener('keydown', function (e) {
        var el = e.target;
        if (!el || !el.dataset || !el.dataset.pbA11y) {
            return;
        }
        if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
            e.preventDefault();
            el.click();
        }
    });

    function start() {
        scan(document);
        if ('MutationObserver' in window) {
            new MutationObserver(function (records) {
                records.forEach(function (r) {
                    r.addedNodes.forEach(function (n) { if (n.nodeType === 1) { scan(n); } });
                });
            }).observe(document.body, { childList: true, subtree: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
