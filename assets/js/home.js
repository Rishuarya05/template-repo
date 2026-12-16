/* Home: hero slides, the ring of sarees, occasion photos, rails, reviews, copy-code, videos */
(function () {
    'use strict';
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- hero slider: slides cross-fade (+ dots + swipe) ---------- */
    var hero = document.querySelector('[data-hero]');
    var slides = Array.prototype.slice.call(document.querySelectorAll('.hero-slide'));
    var dots = Array.prototype.slice.call(document.querySelectorAll('[data-hero-dot]'));
    var DELAY = 6500;

    if (slides.length > 1) {
        var i = 0, timer;
        var go = function (n) {
            i = (n + slides.length) % slides.length;
            slides.forEach(function (s, k) { s.classList.toggle('active', k === i); });
            dots.forEach(function (d, k) { d.classList.toggle('active', k === i); });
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

    /* ---------- the ring of sarees: the one in front is the largest, the others turn away on both sides. It moves on by itself
                  (the gold line is the clock), follows a finger or the mouse when dragged, and gives its colour to the cloth ---------- */
    (function () {
        var ring = document.querySelector('[data-ring]');
        if (!ring) return;
        var slide = ring.closest('.hero-slide'), cloth = slide.querySelector('[data-cloth]'), clock = slide.querySelector('.ring-clock');
        var cards = Array.prototype.slice.call(ring.querySelectorAll('.ring-card'));
        var names = Array.prototype.slice.call(slide.querySelectorAll('.ring-name'));
        var n = cards.length, at = 0, pos = 0, spread = reduce ? 1 : 0, W = 0, G1 = 0, G2 = 0, run = 0;
        var seen = true, over = false, drag = null, moved = false;
        var mod = function (k) { return ((k % n) + n) % n; };
        var hold = function () { slide.classList.toggle('is-held', over || !!drag || !seen || document.hidden); };
        var measure = function () {
            W = cards[0].offsetWidth;
            var half = ring.clientWidth / 2, wide = window.innerWidth >= 900;
            G1 = wide ? Math.min(W * .80, (half - W * .42) * .62) : W * .84;             // how far the first and the second neighbour stand
            G2 = wide ? Math.min(W * 1.40, half - W * .36) : W * 1.5;
        };
        var place = function () {
            var lim = Math.min(2.6, n / 2);
            cards.forEach(function (c, k) {
                var d = mod(k - pos + n / 2) - n / 2, a = Math.abs(d), s = d < 0 ? -1 : 1;
                var show = Math.max(0, Math.min(1, (lim - a) / .5)) * (a < .5 ? 1 : spread);
                var x = a <= 1 ? G1 * Math.sin(a * Math.PI / 2) * .35 + G1 * a * .65 : G1 + (G2 - G1) * (a - 1);
                c.style.visibility = show > .01 ? 'visible' : 'hidden';
                c.style.opacity = show;
                c.style.zIndex = 50 - Math.round(a * 10);
                c.style.transform = 'translate3d(' + (s * x * spread).toFixed(2) + 'px,0,' + (-120 * a).toFixed(1) + 'px) rotateY(' + (-s * Math.min(34, a * 26) * spread).toFixed(2) + 'deg)';
                c.style.setProperty('--veil', Math.min(.5, a * .2).toFixed(3));
            });
        };
        var tween = function (ms, f, done) {
            var me = ++run, t0 = 0;
            requestAnimationFrame(function step(ts) {
                if (me !== run) return;
                if (!t0) t0 = ts;
                var p = Math.min(1, (ts - t0) / ms);
                f(p); place();
                if (p < 1) requestAnimationFrame(step); else if (done) done();
            });
        };
        var soft = function (p) { return p < .5 ? 4 * p * p * p : 1 - Math.pow(-2 * p + 2, 3) / 2; };
        var out = function (p) { return 1 - Math.pow(1 - p, 4); };
        // to: a place on the endless ring (not yet wrapped), so it always turns the short way
        var turn = function (to, ease) {
            var was = mod(at), now = mod(to), from = pos, sp = spread;
            at = to;
            if (now !== was) {
                slide.style.setProperty('--way', to > from ? 1 : -1);
                names.forEach(function (c, k) { c.classList.toggle('on', k === now); c.classList.toggle('off', k === was); c.tabIndex = k === now ? 0 : -1; });
                cards.forEach(function (c, k) { c.classList.toggle('on', k === now); c.tabIndex = k === now ? 0 : -1; });
                if (cloth && cloth.isConnected) cloth.dispatchEvent(new CustomEvent('dye', { detail: cards[now].getAttribute('data-tone') }));
            }
            if (slide.classList.contains('is-auto')) { slide.classList.remove('is-auto'); void clock.offsetWidth; slide.classList.add('is-auto'); }      // the clock starts again
            if (reduce) { pos = to; spread = 1; place(); return; }
            tween(ease === out ? 800 : 1300, function (p) { pos = from + (to - from) * ease(p); spread = sp + (1 - sp) * out(p); });
        };

        slide.addEventListener('animationend', function (e) { if (e.animationName === 'ringClock') turn(at + 1, soft); });
        slide.querySelectorAll('[data-ring-go]').forEach(function (b) { b.addEventListener('click', function () { turn(at + (+b.getAttribute('data-ring-go')), out); }); });
        ring.addEventListener('pointerover', function (e) { if (e.pointerType === 'mouse') { over = !!e.target.closest('.ring-card'); hold(); } });
        ring.addEventListener('pointerleave', function () { over = false; hold(); });
        ring.addEventListener('dragstart', function (e) { e.preventDefault(); });
        ring.addEventListener('pointerdown', function (e) { if (e.button || !e.isPrimary) return; moved = false; drag = { x: e.clientX, from: pos, id: e.pointerId, v: 0, lx: e.clientX, lt: e.timeStamp }; hold(); });
        window.addEventListener('pointermove', function (e) {
            if (!drag || e.pointerId !== drag.id) return;
            var dx = e.clientX - drag.x;
            if (!moved && Math.abs(dx) < 7) return;
            if (!moved) { moved = true; run++; drag.from = pos + dx / G1; ring.classList.add('is-drag'); }
            var dt = Math.max(1, e.timeStamp - drag.lt); drag.v = .6 * drag.v + .4 * (e.clientX - drag.lx) / dt; drag.lx = e.clientX; drag.lt = e.timeStamp;
            spread = 1; pos = drag.from - dx / G1; place();
        }, { passive: true });
        var drop = function (e) {
            if (!drag || e.pointerId !== drag.id) return;
            var v = drag.v; drag = null; ring.classList.remove('is-drag'); hold();
            if (!moved) return;
            turn(Math.abs(v) > .25 ? (v < 0 ? Math.ceil(pos) : Math.floor(pos)) : Math.round(pos), out);
            setTimeout(function () { moved = false; }, 60);
        };
        window.addEventListener('pointerup', drop); window.addEventListener('pointercancel', drop);
        cards.forEach(function (c, k) {
            c.addEventListener('click', function (e) {
                if (moved) { e.preventDefault(); return; }
                if (k === mod(at)) return;                                          // the one in front opens its page
                e.preventDefault();
                turn(at + Math.round(mod(k - at + n / 2) - n / 2), soft);
            });
        });
        document.addEventListener('visibilitychange', hold);
        if ('IntersectionObserver' in window) new IntersectionObserver(function (en) { seen = en[en.length - 1].isIntersecting; hold(); }).observe(ring);
        var fit = function () { measure(); place(); };
        if ('ResizeObserver' in window) new ResizeObserver(fit).observe(ring); else window.addEventListener('resize', fit);
        fit();
        // first look: one saree, then the others fan out from behind it
        if (!reduce) {
            var begin = function () { setTimeout(function () { tween(1900, function (p) { spread = out(p); }); slide.classList.add('is-auto'); hold(); }, 350); };
            var first = cards[0].querySelector('img');
            if (first.complete) begin(); else { first.addEventListener('load', begin, { once: true }); first.addEventListener('error', begin, { once: true }); }
        }
    })();

    /* ---------- "Where are you wearing it?": the photo follows the row you point at, and moves on by itself until you do ---------- */
    (function () {
        var box = document.querySelector('[data-wear]');
        if (!box) return;
        var rows = Array.prototype.slice.call(box.querySelectorAll('[data-wear-row]'));
        var stages = Array.prototype.slice.call(box.querySelectorAll('[data-wear-stage]'));
        var at = 0, timer = null, touched = false, seen = false;
        var pick = function (n) {
            if (n === at) return;
            stages.forEach(function (st) {       // the second, smaller photo is always one occasion ahead
                var ph = Array.prototype.slice.call(st.querySelectorAll('.wear-photo')), off = +st.getAttribute('data-wear-stage'), len = ph.length, was = (at + off) % len, now = (n + off) % len;
                st.classList.toggle('is-pleat', !!window.AGPleats && window.AGPleats(st, ph[was].querySelector('img'), ph[now].querySelector('img'), { ms: off ? 1450 : 1250 }));
                ph.forEach(function (p, k) { p.classList.toggle('was', k === was); p.classList.toggle('on', k === now); });
            });
            rows.forEach(function (r, k) { r.classList.toggle('on', k === n); });
            at = n;
        };
        var run = function () {
            clearInterval(timer);
            if (!reduce && !touched && seen && !document.hidden && rows.length > 1) timer = setInterval(function () { pick((at + 1) % rows.length); }, 3400);
        };
        var mine = function (k) { touched = true; run(); pick(k); };
        rows.forEach(function (r, k) {
            r.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') mine(k); });
            r.addEventListener('focus', function () { if (r.matches(':focus-visible')) mine(k); });
        });
        box.addEventListener('pointerleave', function () { touched = false; run(); });
        document.addEventListener('visibilitychange', run);
        if ('IntersectionObserver' in window) new IntersectionObserver(function (en) { seen = en[en.length - 1].isIntersecting; run(); if (seen && window.AGPleats && !box._warm) { box._warm = true; window.AGPleats.warm(Array.prototype.slice.call(box.querySelectorAll('.wear-photo img'))); } }, { threshold: .4 }).observe(box);
    })();

    /* ---------- Just Unfolded: the arrows beside its title ---------- */
    document.querySelectorAll('[data-rail-box]').forEach(function (box) {
        var rail = box.querySelector('[data-rail]'), nav = box.querySelector('[data-rail-nav]');
        if (!rail || !nav) return;
        var prev = nav.querySelector('[data-rail-prev]'), next = nav.querySelector('[data-rail-next]');
        var update = function () {
            var max = rail.scrollWidth - rail.clientWidth - 2;
            nav.hidden = max <= 4; prev.disabled = rail.scrollLeft <= 2; next.disabled = rail.scrollLeft >= max;
        };
        var step = function (dir) { rail.scrollBy({ left: dir * Math.max(200, rail.clientWidth * .6), behavior: reduce ? 'auto' : 'smooth' }); };
        prev.addEventListener('click', function () { step(-1); });
        next.addEventListener('click', function () { step(1); });
        rail.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);
        update();
    });

    /* ---------- reviews: previous / next (a swipe works too) ---------- */
    document.querySelectorAll('[data-say]').forEach(function (b) {
        b.addEventListener('click', function () {
            var rail = document.querySelector('[data-say-rail]'), dir = parseInt(b.getAttribute('data-say'), 10);
            var step = rail.children[1].offsetLeft - rail.children[0].offsetLeft, end = rail.scrollWidth - rail.clientWidth;
            var to = rail.scrollLeft + dir * step;
            if (dir > 0 && rail.scrollLeft >= end - 4) to = 0;           // after the last one, start again
            else if (dir < 0 && rail.scrollLeft <= 4) to = end;
            rail.scrollTo({ left: to, behavior: reduce ? 'auto' : 'smooth' });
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
