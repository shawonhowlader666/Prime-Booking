/*!
 * PRIME BOOKING — panel language engine (admin + vendor).
 *
 * The server always renders the panels in English. In Bangla mode this engine
 * swaps every visible string (text, placeholders, titles, tooltips, dialogs,
 * chart labels, digits) for its Bangla form from window.PB_I18N_BN, and keeps
 * the English original of each node so switching back restores it exactly.
 * Switching never reloads the page: content added later (AJAX, modals, toasts,
 * paginated rows) is translated as it appears, through a MutationObserver.
 *
 * Mark anything that must stay as typed (codes, raw data) with data-i18n-skip,
 * translate="no" or class="notranslate".
 */
(function () {
    'use strict';

    var STORE_KEY = 'pb_panel_lang';
    var COOKIE = 'pb_panel_lang';
    var BN_DIGITS = '০১২৩৪৫৬৭৮৯';
    var root = document.documentElement;
    // the dictionary file: loaded before this script in Bangla mode, fetched in the background otherwise
    var me = document.currentScript;
    var DICT_SRC = me ? me.getAttribute('data-dict') : null;

    // The cookie decides, because the server reads it to load the dictionary up front.
    function readLang() {
        var m = document.cookie.match(/(?:^|;\s*)pb_panel_lang=(bn|en)/);
        var v = m ? m[1] : null;
        if (!v) { try { v = localStorage.getItem(STORE_KEY); } catch (e) { /* private mode */ } }
        return v === 'bn' ? 'bn' : 'en';
    }

    var LANG = readLang();
    var everBn = LANG === 'bn';

    // ── digits ────────────────────────────────────────────────────────
    function toBnDigits(s) { return String(s).replace(/[0-9]/g, function (d) { return BN_DIGITS[d]; }); }
    function toLatinDigits(s) { return String(s).replace(/[০-৯]/g, function (d) { return String(BN_DIGITS.indexOf(d)); }); }

    // ── dictionary indexes ────────────────────────────────────────────
    function norm(s) { return String(s).replace(/[\s ]+/g, ' ').trim(); }
    function low(s) { return s.toLowerCase().replace(/_/g, ' ').replace(/[’‘]/g, "'"); }

    var exact = Object.create(null);
    var lower = Object.create(null);
    var templates = [];
    // a number on its own, not the digits inside a code such as EID2026 or PB-77
    var NUM_RE = /(?<![A-Za-z0-9_]|[A-Za-z0-9]-)\d+(?:[.,]\d+)*(?![A-Za-z0-9_])/g;
    // a date or a date-time counts as one number: "2026-12-01 00:00:00 to 2026-12-03 00:00:00"
    var DATE_NUM_RE = /(?<![A-Za-z0-9_])\d{4}-\d{2}-\d{2}(?:[ T]\d{2}:\d{2}(?::\d{2})?)?(?![A-Za-z0-9_])|(?<![A-Za-z0-9_]|[A-Za-z0-9]-)\d+(?:[.,]\d+)*(?![A-Za-z0-9_])/g;

    function escapeRe(s) { return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }

    function addEntry(k, v) {
        var nk = norm(k);
        if (!nk || typeof v !== 'string' || !v) return;
        exact[nk] = v;
        var lk = low(nk);
        if (!(lk in lower)) lower[lk] = v;
        if (nk.indexOf('{x}') !== -1) {
            var parts = nk.split('{x}');
            var lit = parts.reduce(function (a, b) { return b.length > a.length ? b : a; }, '');
            // too loose to be a pattern, unless a symbol pins it: "{x} (ID #{x})"
            var litLetters = lit.replace(/[^A-Za-z]/g, '').length;
            if (litLetters < 2 || (litLetters < 3 && !/[^\sA-Za-z]/.test(lit))) return;
            // a slot glued to a word ("Person{x}" for Person/Persons) is a short ending, never the
            // rest of a sentence; a slot right before a word ("{x}th") takes no spaces
            var re = '^' + parts.map(escapeRe).reduce(function (acc, p, i) {
                var prev = parts[i - 1];
                var slot = /[A-Za-z]$/.test(prev) ? '(\\S{0,3}?)' : /^[A-Za-z]/.test(parts[i]) ? '(\\S+?)' : '(.+?)';
                return acc + slot + p;
            }) + '$';
            // "{x}টি …" / "{x} জন …" count a number: such a slot never takes words
            var numSlot = -1, nm = v.match(/\{(x|\d)\}\s?(টি|জন)/);
            if (nm) numSlot = nm[1] === 'x' ? (v.slice(0, nm.index).match(/\{x\}/g) || []).length : +nm[1];
            var litWords = (parts.join(' ').match(/[A-Za-z]+/g) || []).length;
            templates.push({ re: new RegExp(re, 'i'), lit: lit.toLowerCase(), v: v, numSlot: numSlot, litWords: litWords, lead: parts[0] === '' });
        }
    }
    // word list for dates, times and units composed at run time
    var words = Object.create(null);
    var indexed = false;

    function buildIndex() {
        if (indexed) return true;
        var DICT = window.PB_I18N_BN;
        if (!DICT) return false;
        Object.keys(DICT).forEach(function (k) { addEntry(k, DICT[k]); });
        // longest literal first: the most specific pattern wins
        templates.sort(function (a, b) { return b.lit.length - a.lit.length; });
        var WORDS = window.PB_I18N_BN_WORDS || {};
        Object.keys(WORDS).forEach(function (k) { words[k.toLowerCase()] = WORDS[k]; });
        indexed = true;
        return true;
    }

    var dictWaiters = null;
    function loadDict(cb) {
        if (buildIndex()) { if (cb) cb(); return; }
        if (dictWaiters) { if (cb) dictWaiters.push(cb); return; }
        dictWaiters = cb ? [cb] : [];
        if (!DICT_SRC) return;
        var s = document.createElement('script');
        s.src = DICT_SRC;
        s.async = true;
        s.onload = function () {
            buildIndex();
            var w = dictWaiters; dictWaiters = null;
            w.forEach(function (f) { f(); });
        };
        s.onerror = function () { dictWaiters = null; };
        (document.head || root).appendChild(s);
    }

    function fill(v, caps) {
        var i = 0;
        return v.replace(/\{(x|\d)\}/g, function (_, n) {
            var c = n === 'x' ? caps[i++] : caps[+n];
            return c == null ? '' : c;
        });
    }

    function translateCapture(c) {
        var t = lookup(c, 2);
        if (t != null) return t;
        if (!/[A-Za-z]/.test(c)) return toBnDigits(c);
        return c;
    }

    // ── lookup pipeline ───────────────────────────────────────────────
    var cache = new Map();
    var missing = new Set();

    function lookup(text, depth) {
        depth = depth || 0;
        var s = norm(text);
        if (!s) return null;
        if (s in exact) return exact[s];
        var l = low(s);
        if (l in lower) return lower[l];

        // numbers become {x}: "Showing 1 to 10 of 52" → "Showing {x} to {x} of {x}"
        if (/\d/.test(s)) {
            var nums = s.match(NUM_RE) || [];
            var ns = s.replace(NUM_RE, '{x}');
            var hit = (ns in exact) ? exact[ns] : lower[low(ns)];
            if (hit != null) return fill(hit, nums.map(toBnDigits));
            if (/\d{4}-\d{2}-\d{2}/.test(s)) {
                nums = s.match(DATE_NUM_RE) || [];
                ns = s.replace(DATE_NUM_RE, '{x}');
                hit = (ns in exact) ? exact[ns] : lower[low(ns)];
                if (hit != null) return fill(hit, nums.map(toBnDigits));
            }
        }

        // patterns with a text slot: "Delete coupon {x}?"
        if (depth < 2) {
            for (var i = 0; i < templates.length; i++) {
                var t = templates[i];
                if (l.indexOf(t.lit) === -1) continue;
                var m = s.match(t.re);
                if (m && t.numSlot >= 0 && !/\d/.test(m[t.numSlot + 1] || '')) continue;
                if (m) {
                    // a capture that is itself a list ("Dhaka — District, Dhaka") is left to the separator split below
                    var caps = m.slice(1), outc = [], joined = false;
                    for (var ci = 0; ci < caps.length; ci++) {
                        var tc = lookup(caps[ci], 2);
                        if (tc == null && /[A-Za-z]/.test(caps[ci]) && /\s[·|•—–\/]\s|,\s/.test(caps[ci])) { joined = true; break; }
                        // a one- or two-word pattern ("{x} Points") does not swallow a whole English sentence
                        if (tc == null && ci === 0 && t.lead && t.litWords <= 2 && (caps[ci].match(/[A-Za-z]+/g) || []).length > 4) { joined = true; break; }
                        // an English plural ending ("Person{x}" → "s") has no Bangla form
                        if (tc == null && /^(s|es|\(s\))$/i.test(caps[ci])) tc = '';
                        outc.push(tc != null ? tc : translateCapture(caps[ci]));
                    }
                    if (!joined) return fill(t.v, outc);
                }
            }
        }

        // leading / trailing symbols: "⚡ Saved!", "Total:", "(optional)"
        var am = s.match(/^([^A-Za-z0-9]*)(.*?)([^A-Za-z0-9)]*)$/);
        if (am && (am[1] || am[3]) && am[2] && am[2] !== s) {
            var core = lookup(am[2], depth + 1);
            if (core != null) return am[1] + core + am[3].replace(/^\.$/, '।');
        }
        if (/^\(.*\)$/.test(s)) {
            var inner = lookup(s.slice(1, -1), depth + 1);
            if (inner != null) return '(' + inner + ')';
        }
        // a trailing note in brackets: "Chattogram (Bangladesh)"
        var pm = depth < 3 && s.match(/^(.*?[A-Za-z].*?)(\s*)\(([^()]*)\)$/);
        if (pm) {
            var head = lookup(pm[1], depth + 1), note = lookup(pm[3], depth + 1);
            if (note == null && !/[A-Za-z]/.test(pm[3])) note = toBnDigits(pm[3]);
            if (head != null && note != null) return head + pm[2] + '(' + note + ')';
        }

        // joined parts: "Paid · 3 nights", "Hotel | Dhaka", two sentences
        if (depth < 3) {
            // sentences keep their full stop, so "Sentence one. Sentence two." finds both dictionary entries
            var seps = [/(\s[·|•—–\/]\s)/, /(\s-\s)/, /(?<=[.!?।]["”)]?)(\s+)(?=[A-Z])/, /(:\s+)/, /(,\s+)/];
            for (var j = 0; j < seps.length; j++) {
                var pieces = s.split(seps[j]);
                if (pieces.length < 3) continue;
                var ok = true, out = '';
                for (var p = 0; p < pieces.length; p++) {
                    var piece = pieces[p];
                    if (p % 2 === 1) { out += piece.replace(/^\.(\s+)$/, '।$1'); continue; }
                    if (!/[A-Za-z]/.test(piece)) { out += toBnDigits(piece); continue; }
                    var tp = lookup(piece, depth + 1);
                    if (tp == null) { ok = false; break; }
                    out += tp;
                }
                if (ok) return out;
            }
        }

        // dates, times and units built from words: "05 Dec 2026, 10:30 AM"
        var toks = s.match(/[A-Za-z]+\.?|[^A-Za-z]+/g) || [];
        var any = false, wout = '';
        for (var w = 0; w < toks.length; w++) {
            var tk = toks[w];
            if (/[A-Za-z]/.test(tk)) {
                var key = tk.toLowerCase();
                var hitw = words[key] != null ? words[key] : words[key.replace(/\.$/, '')];
                if (hitw == null) { any = false; wout = null; break; }
                any = true; wout += hitw;
            } else wout += toBnDigits(tk);
        }
        if (wout != null && any) return wout;

        // nothing but numbers and symbols
        if (!/[A-Za-z]/.test(s) && /\d/.test(s)) return toBnDigits(s);
        return null;
    }

    // translate keeping the original surrounding white space
    function translateText(v) {
        if (cache.has(v)) return cache.get(v);
        var lead = v.match(/^\s*/)[0];
        var trail = v.match(/\s*$/)[0];
        var r = lookup(v);
        var out = null;
        if (r != null) out = lead + r + trail;
        else if (/[A-Za-z]{2,}/.test(v)) missing.add(norm(v));
        if (cache.size > 20000) cache.clear();
        cache.set(v, out);
        return out;
    }

    function translateMessage(msg) {
        if (LANG !== 'bn' || typeof msg !== 'string') return msg;
        return msg.split('\n').map(function (line) {
            if (!/\S/.test(line)) return line;
            var t = translateText(line);
            return t == null ? line : t;
        }).join('\n');
    }

    // ── DOM ───────────────────────────────────────────────────────────
    var SKIP_TAGS = { SCRIPT: 1, STYLE: 1, TEXTAREA: 1, CODE: 1, PRE: 1, NOSCRIPT: 1, TEMPLATE: 1, IFRAME: 1, CANVAS: 1, KBD: 1, SAMP: 1 };
    var SKIP_SEL = '[data-i18n-skip],[translate="no"],.notranslate,[contenteditable=""],[contenteditable="true"],.ql-editor,.tox,.note-editable';
    var ATTRS = ['placeholder', 'title', 'aria-label', 'alt', 'data-bs-original-title', 'data-bs-title', 'data-title', 'data-placeholder', 'label', 'value'];

    var textRec = new WeakMap();  // Text → {o: original, t: translated}
    var attrRec = new WeakMap();  // Element → {attr: {o, t}}

    function skipElement(el) {
        if (!el || el.nodeType !== 1) return false;
        if (SKIP_TAGS[el.tagName]) return true;
        return el.matches(SKIP_SEL);
    }
    function insideSkipped(node) {
        var el = node.nodeType === 1 ? node : node.parentElement;
        while (el && el !== root) {
            if (skipElement(el)) return true;
            el = el.parentElement;
        }
        return false;
    }

    function doText(n) {
        var v = n.nodeValue;
        if (!v || !/\S/.test(v)) return;
        var rec = textRec.get(n);
        if (LANG === 'bn') {
            if (rec && v === rec.t) return;
            if (!/[A-Za-z0-9]/.test(v)) return;
            var tr = translateText(v);
            if (tr != null && tr !== v) {
                var p = n.parentNode;
                // an <option> without value submits its text: pin the English value first
                if (p && p.tagName === 'OPTION' && !p.hasAttribute('value')) p.setAttribute('value', norm(v));
                textRec.set(n, { o: v, t: tr });
                n.nodeValue = tr;
            } else if (rec) textRec.delete(n);
        } else if (rec) {
            textRec.delete(n);
            if (v === rec.t) n.nodeValue = rec.o;
        }
    }

    function attrAllowed(el, a) {
        if (a !== 'value') return true;
        // only labels of plain buttons: a named submit sends its value to the server
        return el.tagName === 'INPUT' && /^(button|submit|reset)$/i.test(el.type) && !el.name;
    }

    function doAttr(el, a) {
        if (!el.hasAttribute(a) || !attrAllowed(el, a)) return;
        var v = el.getAttribute(a);
        var recs = attrRec.get(el);
        var rec = recs && recs[a];
        if (LANG === 'bn') {
            if (rec && v === rec.t) return;
            if (!v || !/[A-Za-z0-9]/.test(v)) return;
            var tr = translateText(v);
            if (tr != null && tr !== v) {
                if (!recs) { recs = {}; attrRec.set(el, recs); }
                recs[a] = { o: v, t: tr };
                el.setAttribute(a, tr);
            }
        } else if (rec) {
            delete recs[a];
            if (v === rec.t) el.setAttribute(a, rec.o);
        }
    }

    function doElementAttrs(el) {
        for (var i = 0; i < ATTRS.length; i++) if (el.hasAttribute(ATTRS[i])) doAttr(el, ATTRS[i]);
    }

    // ── sentences split by inline tags ────────────────────────────────
    // "One per line: <code>Label | link</code>. The link is …" reaches the DOM as three text nodes.
    // When a piece cannot be translated alone, the whole sentence is looked up and its translation
    // is laid back around the inline tags, which keep their own text where the translation has it.
    var INLINE = { CODE: 1, STRONG: 1, B: 1, EM: 1, I: 1, KBD: 1, SMALL: 1, SPAN: 1, U: 1, MARK: 1, SAMP: 1 };
    var blockNodes = [];   // text nodes changed this way, restored as a set (some sit inside <code>)

    function doBlock(el) {
        var kids = el.childNodes;
        if (kids.length < 2 || kids.length > 20) return;
        var seq = [], anchors = 0;
        for (var i = 0; i < kids.length; i++) {
            var k = kids[i];
            if (k.nodeType === 3) { seq.push({ n: k, a: false }); continue; }
            if (k.nodeType === 8) continue;
            if (k.nodeType !== 1 || !INLINE[k.tagName] || k.childNodes.length !== 1 || k.firstChild.nodeType !== 3) return;
            if (k.matches(SKIP_SEL) && !SKIP_TAGS[k.tagName]) return;
            seq.push({ n: k.firstChild, a: true });
            anchors++;
        }
        if (!anchors) return;
        var orig = seq.map(function (s) {
            var r = textRec.get(s.n);
            return r && s.n.nodeValue === r.t ? r.o : s.n.nodeValue;
        });
        var lone = false;
        for (i = 0; i < seq.length; i++) {
            if (!seq[i].a && /[A-Za-z]{2,}/.test(orig[i]) && translateText(orig[i]) == null) { lone = true; break; }
        }
        if (!lone) return;
        var T = translateText(orig.join('').replace(/\s+/g, ' '));
        if (T == null) return;

        var out = [], pos = 0, pend = -1, ok = true;
        for (i = 0; i < seq.length && ok; i++) {
            if (!seq[i].a) { if (pend >= 0) ok = false; else pend = i; continue; }
            var key = orig[i].trim(), keep = orig[i];
            var at = key ? T.indexOf(key, pos) : pos;
            if (at < 0) {
                // a bold word is translated inside the sentence: look for its translation
                var tk = translateText(key);
                if (tk != null) { key = tk.trim(); keep = tk; at = T.indexOf(key, pos); }
            }
            if (at < 0) { ok = false; break; }
            var slice = T.slice(pos, at);
            if (pend >= 0) { out[pend] = slice; pend = -1; } else if (slice.trim()) ok = false;
            out[i] = keep;
            pos = at + key.length;
        }
        if (ok) {
            var rest = T.slice(pos);
            if (pend >= 0) out[pend] = rest; else if (rest.trim()) ok = false;
        }
        if (!ok) {
            // no clean split: the whole sentence goes into its first piece
            out = orig.map(function () { return ''; });
            for (i = 0; i < seq.length; i++) if (!seq[i].a) { out[i] = T; break; }
        }
        for (i = 0; i < seq.length; i++) {
            if (out[i] == null || out[i] === seq[i].n.nodeValue) continue;
            textRec.set(seq[i].n, { o: orig[i], t: out[i] });
            seq[i].n.nodeValue = out[i];
            blockNodes.push(seq[i].n);
        }
    }

    function restoreBlocks() {
        for (var i = 0; i < blockNodes.length; i++) {
            var n = blockNodes[i], rec = textRec.get(n);
            if (rec && n.nodeValue === rec.t) n.nodeValue = rec.o;
            textRec.delete(n);
        }
        blockNodes = [];
    }

    var walkFilter = {
        acceptNode: function (n) {
            if (n.nodeType === 1) return skipElement(n) ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT;
            return NodeFilter.FILTER_ACCEPT;
        }
    };

    function ready() { return everBn && (LANG !== 'bn' || indexed); }

    function processTree(node) {
        if (!ready()) return;
        if (node.nodeType === 3) { if (!insideSkipped(node)) doText(node); return; }
        if (node.nodeType !== 1 && node.nodeType !== 11) return;
        if (node.nodeType === 1) {
            if (insideSkipped(node)) return;
            doElementAttrs(node);
            if (LANG === 'bn') doBlock(node);
        }
        var w = document.createTreeWalker(node, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT, walkFilter);
        var n;
        while ((n = w.nextNode())) {
            if (n.nodeType === 3) doText(n);
            else { doElementAttrs(n); if (LANG === 'bn') doBlock(n); }
        }
    }

    var observer = new MutationObserver(function (muts) {
        if (!ready()) return;
        for (var i = 0; i < muts.length; i++) {
            var m = muts[i];
            if (m.type === 'childList') {
                for (var j = 0; j < m.addedNodes.length; j++) processTree(m.addedNodes[j]);
            } else if (m.type === 'characterData') {
                if (!insideSkipped(m.target)) doText(m.target);
            } else if (m.type === 'attributes') {
                if (!insideSkipped(m.target)) doAttr(m.target, m.attributeName);
            }
        }
    });
    observer.observe(root, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ATTRS });

    // ── dialogs ───────────────────────────────────────────────────────
    ['alert', 'confirm', 'prompt'].forEach(function (fn) {
        var orig = window[fn];
        if (typeof orig !== 'function') return;
        window[fn] = function (msg) {
            var args = Array.prototype.slice.call(arguments);
            args[0] = translateMessage(msg);
            return orig.apply(window, args);
        };
    });

    // ── Chart.js (canvas text is not in the DOM) ──────────────────────
    function trLabel(v) {
        if (LANG !== 'bn') return v;
        if (Array.isArray(v)) return v.map(trLabel);
        if (typeof v === 'number') return toBnDigits(v.toLocaleString('en-US'));
        if (typeof v !== 'string') return v;
        var t = translateText(v);
        return t == null ? v : t;
    }
    function wrapCallback(obj, key) {
        if (!obj) return;
        var f = obj[key];
        if (typeof f !== 'function' || f.__pbI18n) return;
        var w = function () { return trLabel(f.apply(this, arguments)); };
        w.__pbI18n = true;
        obj[key] = w;
    }
    var chartPlugin = {
        id: 'pbI18n',
        beforeUpdate: function (chart) {
            var d = chart.data || {};
            if (!chart.$pbOrig) {
                chart.$pbOrig = {
                    labels: (d.labels || []).slice(),
                    sets: (d.datasets || []).map(function (s) { return s.label; })
                };
            }
            var o = chart.$pbOrig;
            if (d.labels && d.labels.length === o.labels.length) d.labels = LANG === 'bn' ? o.labels.map(trLabel) : o.labels.slice();
            (d.datasets || []).forEach(function (s, i) { if (i < o.sets.length) s.label = LANG === 'bn' ? trLabel(o.sets[i]) : o.sets[i]; });
            var opt = chart.options || {};
            opt.locale = LANG === 'bn' ? 'bn-BD' : 'en-US';
            Object.keys(opt.scales || {}).forEach(function (k) {
                var sc = opt.scales[k];
                if (sc && sc.ticks) wrapCallback(sc.ticks, 'callback');
                if (sc && sc.title && typeof sc.title.text === 'string') {
                    sc.title.$pbO = sc.title.$pbO || sc.title.text;
                    sc.title.text = trLabel(sc.title.$pbO);
                }
            });
            var pl = opt.plugins || {};
            if (pl.title && pl.title.text) {
                pl.title.$pbO = pl.title.$pbO || pl.title.text;
                pl.title.text = trLabel(pl.title.$pbO);
            }
            if (pl.tooltip && pl.tooltip.callbacks) ['label', 'title', 'footer', 'afterLabel'].forEach(function (k) { wrapCallback(pl.tooltip.callbacks, k); });
        },
        beforeTooltipDraw: function (chart, args) {
            if (LANG !== 'bn' || !args || !args.tooltip) return;
            var t = args.tooltip;
            if (t.title) t.title = t.title.map(trLabel);
            (t.body || []).forEach(function (b) { b.lines = b.lines.map(trLabel); });
            if (t.footer) t.footer = t.footer.map(trLabel);
        }
    };
    function hookChart(C) {
        try { if (C && C.register && !C.__pbI18n) { C.register(chartPlugin); C.__pbI18n = true; } } catch (e) { /* older Chart.js */ }
    }
    if (window.Chart) hookChart(window.Chart);
    else {
        try {
            var chartRef;
            Object.defineProperty(window, 'Chart', {
                configurable: true,
                get: function () { return chartRef; },
                set: function (v) { chartRef = v; hookChart(v); }
            });
        } catch (e) { /* non-configurable */ }
    }
    function refreshCharts() {
        var C = window.Chart;
        if (C && C.instances) Object.keys(C.instances).forEach(function (k) { try { C.instances[k].update(); } catch (e) { /* destroyed */ } });
        if (window.Apex && window.Apex._chartInstances) window.Apex._chartInstances.forEach(function (c) { try { c.chart.updateOptions({}, true); } catch (e) { /* ignore */ } });
    }

    // ── switch ────────────────────────────────────────────────────────
    function markRoot() {
        root.setAttribute('lang', LANG);
        root.classList.toggle('pb-lang-bn', LANG === 'bn');
        root.classList.toggle('pb-lang-en', LANG !== 'bn');
        var btns = document.querySelectorAll('[data-pb-lang-toggle]');
        for (var i = 0; i < btns.length; i++) {
            // the switch always names the other language, written in the current one
            btns[i].setAttribute('aria-pressed', LANG === 'bn' ? 'true' : 'false');
            btns[i].setAttribute('title', LANG === 'bn' ? 'ইংরেজিতে দেখুন' : 'View in Bangla');
            btns[i].setAttribute('aria-label', LANG === 'bn' ? 'ইংরেজিতে দেখুন' : 'View in Bangla');
            var lbl = btns[i].querySelector('[data-pb-lang-label]');
            if (lbl) lbl.textContent = LANG === 'bn' ? 'ইংরেজি' : 'Bangla';
        }
    }

    function apply() {
        markRoot();
        if (!ready()) return;
        if (LANG !== 'bn') restoreBlocks();
        processTree(root);
        refreshCharts();
        document.dispatchEvent(new CustomEvent('pb:lang-changed', { detail: { lang: LANG } }));
    }

    function set(lang, fromStorage) {
        lang = lang === 'bn' ? 'bn' : 'en';
        if (lang === LANG) return;
        LANG = lang;
        if (lang === 'bn') everBn = true;
        if (!fromStorage) {
            try { localStorage.setItem(STORE_KEY, lang); } catch (e) { /* private mode */ }
            document.cookie = COOKIE + '=' + lang + ';path=/;max-age=31536000;samesite=lax';
        }
        markRoot();
        if (lang === 'bn') loadDict(apply); else apply();
    }

    // other open tabs follow the change too
    window.addEventListener('storage', function (e) { if (e.key === STORE_KEY && e.newValue) set(e.newValue, true); });

    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('[data-pb-lang-toggle]');
        if (!b) return;
        e.preventDefault();
        set(LANG === 'bn' ? 'en' : 'bn');
    });

    window.PBI18N = {
        get lang() { return LANG; },
        set: set,
        toggle: function () { set(LANG === 'bn' ? 'en' : 'bn'); },
        t: function (s) { if (LANG !== 'bn') return s; var r = translateText(String(s)); return r == null ? s : r; },
        // the English text of a text node, translated or not
        original: function (node) { var r = textRec.get(node); return r && r.t === node.nodeValue ? r.o : node.nodeValue; },
        digits: function (s) { return LANG === 'bn' ? toBnDigits(s) : String(s); },
        toLatinDigits: toLatinDigits,
        number: function (s) { return parseFloat(toLatinDigits(String(s)).replace(/[^\d.\-]/g, '')); },
        missing: function () { return Array.from(missing).sort(); },
        report: function () { var m = Array.from(missing).sort(); console.table(m); return m; }
    };

    markRoot();
    if (everBn) {
        loadDict(function () { processTree(root); });
        document.addEventListener('DOMContentLoaded', function () { markRoot(); processTree(root); });
        window.addEventListener('load', function () { processTree(root); refreshCharts(); });
    } else {
        document.addEventListener('DOMContentLoaded', markRoot);
        // fetch the dictionary once the page is idle, so switching is instant
        window.addEventListener('load', function () { setTimeout(function () { loadDict(null); }, 600); });
    }
})();
