/* Reads ticket codes with the phone camera. Browsers with BarcodeDetector use it; for the rest (iPhone) jsQR is loaded. */
(function () {
    const page = document.getElementById('ck'), scan = document.getElementById('ckScan'), box = document.getElementById('ckCam'), video = document.getElementById('ckVideo');
    const form = document.getElementById('ckForm'), msg = document.getElementById('ckMsg'), label = scan.querySelector('span'), start = label.textContent;
    let stream = null, busy = false, last = '', lastAt = 0;

    const say = (ok, text) => { msg.className = 'tb-note ' + (ok ? 'ok' : 'bad'); msg.textContent = text; if (navigator.vibrate) navigator.vibrate(ok ? 120 : [80, 60, 80]); };

    async function check(code) {
        busy = true;
        try {
            const r = await fetch(page.dataset.url, {method: 'POST', headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': page.dataset.token}, body: JSON.stringify({code})});
            if (r.status === 419 || r.status === 401) { location.reload(); return; }
            const d = await r.json();
            say(!!d.ok, d.message || page.dataset.neterr);
            if (d.ok) mark(d);
        } catch (e) { say(false, page.dataset.neterr); } finally { busy = false; }
    }

    function mark(d) {
        const row = document.querySelector('[data-row="' + d.id + '"]');
        if (!row) return;
        const tag = document.createElement('span'), tick = document.createElement('i');
        tag.className = 'tb-tag'; tick.className = 'fa-solid fa-check'; tag.append(tick, ' ' + d.time);
        row.querySelector('form').replaceWith(tag);
        const on = document.getElementById('ckOn'), bar = document.getElementById('ckBar');
        on.textContent = +on.textContent + +row.dataset.seats;
        bar.style.width = Math.min(100, on.textContent / bar.dataset.all * 100) + '%';
    }

    async function reader() {
        if ('BarcodeDetector' in window) {
            try {
                if ((await BarcodeDetector.getSupportedFormats()).includes('qr_code')) {
                    const d = new BarcodeDetector({formats: ['qr_code']});
                    return async () => { const f = await d.detect(video); return f.length ? f[0].rawValue : ''; };
                }
            } catch (e) { /* fall through to jsQR */ }
        }
        if (!window.jsQR) await new Promise((ok, no) => { const s = document.createElement('script'); s.src = page.dataset.jsqr; s.onload = ok; s.onerror = no; document.head.append(s); });
        const canvas = document.createElement('canvas'), ctx = canvas.getContext('2d', {willReadFrequently: true});
        return async () => {
            const k = Math.min(1, 640 / video.videoWidth);
            canvas.width = video.videoWidth * k; canvas.height = video.videoHeight * k;
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            const f = window.jsQR(ctx.getImageData(0, 0, canvas.width, canvas.height).data, canvas.width, canvas.height, {inversionAttempts: 'dontInvert'});
            return f ? f.data : '';
        };
    }

    function stop() {
        if (stream) stream.getTracks().forEach((t) => t.stop());
        stream = null; box.hidden = true; label.textContent = start;
    }

    scan.addEventListener('click', async () => {
        if (stream) { stop(); return; }
        scan.disabled = true;
        try {
            const cam = await navigator.mediaDevices.getUserMedia({video: {facingMode: 'environment', width: {ideal: 1280}}});
            stream = cam;
            video.srcObject = cam; box.hidden = false; label.textContent = scan.dataset.stop;
            await video.play();
            const read = await reader();
            const look = async () => {
                if (stream !== cam) return;
                if (!busy && video.readyState >= 2) {
                    let code = '';
                    try { code = await read(); } catch (e) { /* the next picture is tried */ }
                    // The same ticket stays in view for a while: it is sent once.
                    if (code && (code !== last || Date.now() - lastAt > 5000)) { last = code; lastAt = Date.now(); await check(code); }
                    if (code) lastAt = Date.now();
                }
                setTimeout(look, 200);
            };
            look();
        } catch (e) { stop(); say(false, page.dataset.nocam); } finally { scan.disabled = false; }
    });
    form.addEventListener('submit', (e) => { e.preventDefault(); if (busy) return; const c = form.code.value.trim(); if (c) check(c).then(() => { form.code.value = ''; }); });
    window.addEventListener('pagehide', stop);
})();
