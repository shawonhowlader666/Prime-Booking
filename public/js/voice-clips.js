/* Voice clips: coloured clip buttons and one player. The browser's own audio bar shrinks to nothing in some
   layouts, so the bar is ours. window.voiceClips(box) starts a box that was added later (the recorder does). */
(function () {
    const clock = (s) => Math.floor(s / 60) + ':' + String(Math.floor(s % 60)).padStart(2, '0');

    function start(box) {
        const audio = box.querySelector('audio'), play = box.querySelector('.vc-play'), bar = box.querySelector('.vc-bar'), time = box.querySelector('.vc-time');
        const pills = [...box.querySelectorAll('button.vc-pill')];
        let probing = false, wanted = false, dragging = false;
        const length = () => (isFinite(audio.duration) ? audio.duration : 0);
        const paint = () => {
            if (probing) return;
            const all = length(), at = audio.currentTime;
            if (!dragging) bar.value = all ? at / all * 100 : 0;
            bar.style.setProperty('--at', bar.value + '%');
            time.textContent = all ? clock(at) + ' / ' + clock(all) : clock(at);
            const on = !audio.paused;
            play.firstElementChild.className = 'fa-solid fa-' + (on ? 'pause' : 'play');
            play.setAttribute('aria-label', on ? play.dataset.pause : play.dataset.play);
            pills.forEach((p) => {
                const mine = p.getAttribute('aria-pressed') === 'true';
                p.firstElementChild.className = 'fa-solid fa-' + (mine && on ? 'pause' : 'play');
            });
        };
        const go = () => {
            document.querySelectorAll('audio').forEach((a) => { if (a !== audio) a.pause(); });
            if (probing) { wanted = true; return; }
            audio.play().catch(() => { time.textContent = '--:--'; });
        };
        const choose = (i) => {
            pills.forEach((p, k) => p.setAttribute('aria-pressed', k === i ? 'true' : 'false'));
            probing = false; audio.src = pills[i].dataset.src; paint(); go();
        };

        // A clip recorded in the browser has no length written in it: jumping to the end makes the browser find it.
        audio.addEventListener('loadedmetadata', () => { if (audio.duration === Infinity) { probing = true; audio.currentTime = 1e7; } else paint(); });
        audio.addEventListener('durationchange', () => {
            if (!probing || !isFinite(audio.duration)) return;
            audio.currentTime = 0; probing = false; paint();
            if (wanted) { wanted = false; go(); }
        });
        ['timeupdate', 'play', 'pause'].forEach((e) => audio.addEventListener(e, paint));
        audio.addEventListener('ended', () => {
            if (probing) return;
            const i = pills.findIndex((p) => p.getAttribute('aria-pressed') === 'true');
            if (i >= 0 && i + 1 < pills.length) choose(i + 1); else { audio.currentTime = 0; paint(); }
        });
        play.addEventListener('click', () => (audio.paused ? go() : audio.pause()));
        pills.forEach((p, i) => p.addEventListener('click', () => {
            if (p.getAttribute('aria-pressed') !== 'true') choose(i); else if (audio.paused) go(); else audio.pause();
        }));
        bar.addEventListener('input', () => { dragging = true; bar.style.setProperty('--at', bar.value + '%'); });
        bar.addEventListener('change', () => { dragging = false; if (length()) audio.currentTime = bar.value / 100 * length(); });
        if (audio.readyState >= 1) audio.dispatchEvent(new Event('loadedmetadata'));
        paint();
    }

    window.voiceClips = start;
    const all = () => document.querySelectorAll('[data-voice]').forEach(start);
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', all) : all();
})();
