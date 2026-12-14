/* Home: announcement strip, hero (strip-weave slides / drifting columns), occasion photos, reviews, copy-code, videos */
(function () {
    'use strict';
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- announcement strip: same steady speed on every screen ---------- */
    (function () {
        var track = document.querySelector('.announce-track');
        var group = track && track.querySelector('.announce-group');
        if (!track || !group) return;
        var SPEED = 32;                    // pixels per second
        var lastW = 0, timer;
        function size() {
            var w = group.offsetWidth;     // one half = the distance travelled per loop
            if (!w || w === lastW) return;
            lastW = w;
            track.style.animationDuration = (w / SPEED).toFixed(1) + 's';
        }
        size();
        window.addEventListener('load', size);   // web fonts can change the width
        window.addEventListener('resize', function () { clearTimeout(timer); timer = setTimeout(size, 200); });
    })();

    /* ---------- split hero headline into animated words ---------- */
    document.querySelectorAll('[data-split]').forEach(function (h) {
        var words = h.textContent.trim().split(/\s+/);
        h.setAttribute('aria-label', h.textContent.trim());
        h.innerHTML = words.map(function (w, i) {
            return '<span class="w" aria-hidden="true" style="--i:' + i + '"><span>' + w.replace(/[&<>"]/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
            }) + '</span></span>';
        }).join(' ');
    });

    /* ---------- hero slider: strips of the old photo part over the new one (+ progress dots + swipe) ---------- */
    var hero = document.querySelector('[data-hero]');
    var slides = Array.prototype.slice.call(document.querySelectorAll('.hero-slide'));
    var dots = Array.prototype.slice.call(document.querySelectorAll('[data-hero-dot]'));
    var DELAY = 6500;
    if (hero) hero.style.setProperty('--hero-delay', DELAY + 'ms');

    if (slides.length > 1) {
        var i = 0, timer;
        var restart = function (el) { el.classList.remove('active'); void el.offsetWidth; el.classList.add('active'); };
        // The outgoing photo is cut into 8 strips that slide away, one up, one down.
        var weaveOut = function (slide) {
            var bg = slide.querySelector('.hero-bg');
            if (reduce || !bg) return;
            var old = hero.querySelector('.hero-strips');
            if (old) old.remove();
            var w = bg.offsetWidth, h = bg.offsetHeight, N = 8, box = document.createElement('div');
            box.className = 'hero-strips';
            box.style.height = h + 'px';
            for (var k = 0; k < N; k++) {
                var s = document.createElement('span'), p = document.createElement('i');
                p.style.backgroundImage = bg.style.backgroundImage;
                p.style.width = w + 'px';
                p.style.left = (-k * w / N) + 'px';
                s.style.animationDelay = (k * 45) + 'ms';
                s.appendChild(p); box.appendChild(s);
            }
            hero.appendChild(box);
            setTimeout(function () { box.remove(); }, 1400);
        };
        var go = function (n) {
            var prev = i;
            i = (n + slides.length) % slides.length;
            if (i !== prev) weaveOut(slides[prev]);
            slides.forEach(function (s, k) { s.classList.toggle('active', k === i); });
            dots.forEach(function (d, k) { if (k === i) restart(d); else d.classList.remove('active'); });
        };
        var start = function () { stop(); if (!reduce) timer = setInterval(function () { go(i + 1); }, DELAY); };
        var stop = function () { if (timer) clearInterval(timer); };

        dots.forEach(function (d) {
            d.addEventListener('click', function () { go(parseInt(d.getAttribute('data-hero-dot'), 10)); start(); });
        });

        var x0 = null;
        hero.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
        hero.addEventListener('touchend', function (e) {
            if (x0 === null) return;
            var dx = e.changedTouches[0].clientX - x0;
            if (Math.abs(dx) > 45) { go(i + (dx < 0 ? 1 : -1)); start(); }
            x0 = null;
        });
        document.addEventListener('visibilitychange', function () { if (document.hidden) stop(); else start(); });
        start();
    }

    /* ---------- built-in hero: the drifting columns rest while they are off screen ---------- */
    if (hero && hero.querySelector('.hl-run') && 'IntersectionObserver' in window) {
        new IntersectionObserver(function (en) { hero.classList.toggle('is-off', !en[0].isIntersecting); }).observe(hero);
    }

    /* ---------- "Where are you wearing it?": the photo follows the row you point at or tab to ---------- */
    (function () {
        var box = document.querySelector('[data-wear]');
        if (!box) return;
        var rows = Array.prototype.slice.call(box.querySelectorAll('[data-wear-row]'));
        var photos = Array.prototype.slice.call(box.querySelectorAll('.wear-photo'));
        var now = 0;
        var pick = function (n) {
            if (n === now || !photos[n]) return;
            photos.forEach(function (p, k) { p.classList.toggle('was', k === now); p.classList.toggle('on', k === n); });
            rows.forEach(function (r, k) { r.classList.toggle('on', k === n); });
            now = n;
        };
        rows.forEach(function (r, k) {
            r.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') pick(k); });
            r.addEventListener('focus', function () { pick(k); });
        });
    })();

    /* ---------- reviews: previous / next (a swipe works too) ---------- */
    document.querySelectorAll('[data-say]').forEach(function (b) {
        b.addEventListener('click', function () {
            var rail = document.querySelector('[data-say-rail]');
            var n = rail.children.length, at = Math.round(rail.scrollLeft / rail.clientWidth) + parseInt(b.getAttribute('data-say'), 10);
            rail.scrollTo({ left: ((at + n) % n) * rail.clientWidth, behavior: reduce ? 'auto' : 'smooth' });
        });
    });

    /* ---------- tap-to-copy coupon code ---------- */
    document.querySelectorAll('[data-copy]').forEach(function (pill) {
        var doCopy = function (e) {
            e.preventDefault(); e.stopPropagation();
            var code = pill.getAttribute('data-copy');
            var done = function () {
                pill.classList.add('copied');
                if (window.AG) window.AG.toast('Code ' + code + ' copied', 'gold');
                setTimeout(function () { pill.classList.remove('copied'); }, 1800);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(code).then(done, done);
            } else { done(); }
        };
        pill.addEventListener('click', doCopy);
        pill.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') doCopy(e); });
    });

    /* ---------- Watch it move: a video loads and plays only while it is on screen ---------- */
    (function () {
        var row = document.querySelector('[data-sv-row]');
        if (!row) return;
        var vids = Array.prototype.slice.call(row.querySelectorAll('video[data-src]'));
        var saveData = !!(navigator.connection && navigator.connection.saveData);
        var auto = !reduce && !saveData && 'IntersectionObserver' in window;   // reduced motion / data saver: tap to play
        var card = function (v) { return v.closest('.sv-card'); };
        var play = function (v) {
            if (!v.getAttribute('src')) v.src = v.getAttribute('data-src');
            var p = v.play();
            card(v).classList.remove('is-paused');
            if (p && p.catch) p.catch(function () { card(v).classList.add('is-paused'); });
        };
        var pause = function (v) { if (!v.paused) v.pause(); };
        var soundOff = function (v) {
            v.muted = true;
            var b = card(v).querySelector('.sv-sound');
            if (b) { b.classList.remove('is-on'); b.setAttribute('aria-pressed', 'false'); b.setAttribute('aria-label', 'Turn sound on'); }
        };

        if (auto) {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) {
                    var v = en.target;
                    if (en.isIntersecting && en.intersectionRatio >= 0.5) { if (!v.dataset.userPaused) play(v); }
                    else { pause(v); soundOff(v); }
                });
            }, { threshold: [0, 0.5] });
            vids.forEach(function (v) { io.observe(v); });
        } else {
            vids.forEach(function (v) { card(v).classList.add('is-paused'); });
        }

        row.addEventListener('click', function (e) {
            var c = e.target.closest('.sv-card');
            if (!c || e.target.closest('a')) return;            // Shop / Instagram links work as links
            var v = c.querySelector('video');
            var snd = e.target.closest('.sv-sound');
            if (snd) {
                var turnOn = v.muted;
                vids.forEach(soundOff);                         // one video speaks at a time
                if (turnOn) {
                    v.muted = false;
                    snd.classList.add('is-on'); snd.setAttribute('aria-pressed', 'true'); snd.setAttribute('aria-label', 'Turn sound off');
                    delete v.dataset.userPaused;
                    play(v);
                }
                return;
            }
            if (v.paused) { delete v.dataset.userPaused; play(v); }
            else { v.dataset.userPaused = '1'; pause(v); c.classList.add('is-paused'); }
        });
    })();
})();
