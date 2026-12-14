/* =====================================================
   Weave interactions (loaded after main.js)
   Purely presentational: never changes cart/wishlist data,
   only listens to the same clicks main.js handles.
   ===================================================== */
(function () {
    'use strict';
    var html = document.documentElement;
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    html.classList.add('lx-ready', 'lx-img');

    /* ---------- welcome screen: woven strips that part (a visit that starts on the homepage) ---------- */
    var intro = document.querySelector('.lx-intro');
    if (intro && !html.classList.contains('no-intro')) {
        try { sessionStorage.setItem('xy_intro', '1'); } catch (e) {}
        html.classList.add('lx-hold');
        intro.querySelectorAll('.wv i').forEach(function (s, k) { s.style.setProperty('--k', k); });
        var t0 = Date.now(), introGone = false;
        var finishIntro = function () {
            if (introGone) return;
            introGone = true;
            intro.classList.add('done');
            setTimeout(function () { html.classList.remove('lx-hold'); }, 450);   // the headline starts while the strips part
            setTimeout(function () { intro.remove(); }, 1500);
        };
        var hideIntro = function () { setTimeout(finishIntro, Math.max(0, 1000 - (Date.now() - t0))); };
        if (document.readyState === 'complete') hideIntro(); else window.addEventListener('load', hideIntro);
        // Never let it hold up a visitor: it parts after 1.4s even on a slow page load,
        // and any click, tap or key press parts it straight away.
        setTimeout(finishIntro, 1400);
        ['pointerdown', 'keydown', 'touchstart'].forEach(function (ev) { window.addEventListener(ev, finishIntro, { once: true, passive: true }); });
    } else if (intro) { intro.remove(); }

    /* ---------- image fade-in once loaded ---------- */
    function markImgs(root) {
        (root || document).querySelectorAll('img.pm-main:not(.lx-loaded)').forEach(function (img) {
            var done = function () { img.classList.add('lx-loaded'); };
            if (img.complete && img.naturalWidth) done();
            else { img.addEventListener('load', done, { once: true }); img.addEventListener('error', done, { once: true }); }
        });
    }

    /* ---------- scroll reveals (staggered) ---------- */
    var AUTO = [
        ['.pd-info > *', 'right'], ['.pd-similar-head', ''], ['.empty-ornate', ''],
        ['.tl-step', ''], ['.main-col .panel', ''], ['.side-col .panel', 'right']
    ];
    var io = ('IntersectionObserver' in window) ? new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
            if (!en.isIntersecting) return;
            var el = en.target;
            el.classList.add(el.classList.contains('reveal') ? 'in' : 'lx-in');
            io.unobserve(el);
            var d = parseFloat(el.style.getPropertyValue('--rd')) || 0;
            setTimeout(function () { el.style.removeProperty('--rd'); }, 1200 + d * 1000);
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -6% 0px' }) : null;

    function stagger(list, step, mod) {
        var groups = new Map();
        list.forEach(function (el) {
            var p = el.parentNode;
            if (!groups.has(p)) groups.set(p, []);
            groups.get(p).push(el);
        });
        groups.forEach(function (els) {
            els.forEach(function (el, k) { el.style.setProperty('--rd', (((mod ? k % mod : k) * step)).toFixed(2) + 's'); });
        });
    }

    function setupReveal(root) {
        root = root || document;
        if (reduce || !io) {
            root.querySelectorAll('.reveal').forEach(function (el) { el.classList.add('in'); });
            return;
        }
        AUTO.forEach(function (pair) {
            var found = [];
            root.querySelectorAll(pair[0]).forEach(function (el) {
                if (el.classList.contains('lx-rv') || el.classList.contains('reveal')) return;
                if (el.closest('.site-header, .sticky-bar, .filter-drawer, .drawer, .lx-lightbox')) return;
                el.classList.add('lx-rv');
                if (pair[1]) el.setAttribute('data-rv', pair[1]);
                found.push(el);
            });
            stagger(found, 0.08, 6);
            found.forEach(function (el) { io.observe(el); });
        });
        var cards = [];
        root.querySelectorAll('.reveal:not(.in)').forEach(function (el) { cards.push(el); });
        if (root !== document && root.classList && root.classList.contains('reveal') && !root.classList.contains('in')) cards.push(root);
        stagger(cards, 0.09, 4);
        cards.forEach(function (el) { io.observe(el); });
        // Cards already on the page at load show within 1.6s even if the observer never fires.
        if (root === document) setTimeout(function () { cards.forEach(function (el) { el.classList.add('in'); }); }, 1600);
        setTimeout(function () {
            root.querySelectorAll('.lx-rv:not(.lx-in)').forEach(function (el) {
                var r = el.getBoundingClientRect();
                if (r.top < window.innerHeight && r.bottom > 0) el.classList.add('lx-in');
            });
        }, 1800);
    }

    /* ---------- watch for content injected later (AJAX filters, search) ---------- */
    if ('MutationObserver' in window) {
        new MutationObserver(function (muts) {
            muts.forEach(function (m) {
                m.addedNodes.forEach(function (n) {
                    if (n.nodeType !== 1 || n.classList.contains('toast-wrap') || n.classList.contains('lx-fly') || n.classList.contains('lx-burst')) return;
                    if (n.closest && n.closest('.toast-wrap')) return;
                    markImgs(n);
                    setupReveal(n);
                });
            });
        }).observe(document.body, { childList: true, subtree: true });
    }

    /* ---------- helpers ---------- */
    function visibleEl(sel) {
        var list = document.querySelectorAll(sel);
        for (var k = 0; k < list.length; k++) {
            var r = list[k].getBoundingClientRect();
            if (r.width > 0 && r.height > 0) return list[k];
        }
        return null;
    }
    function bump(sel) {
        document.querySelectorAll(sel).forEach(function (b) {
            b.classList.remove('lx-bump'); void b.offsetWidth; b.classList.add('lx-bump');
        });
    }

    /* ---------- fly-to-cart ---------- */
    document.addEventListener('click', function (e) {
        var btn = e.target.closest && e.target.closest('[data-add-cart]');
        if (!btn || btn.disabled || btn.classList.contains('is-disabled')) return;
        var card = btn.closest('.product-card');
        var src = (card && card.querySelector('img.pm-main')) || document.getElementById('pdMainImage');
        var target = visibleEl('.site-header .icon-btn[href$="cart/"]') || visibleEl('.bottom-nav a[href$="cart/"]');
        if (!src || !target || reduce || !src.animate) { bump('.cart-count'); return; }
        var a = src.getBoundingClientRect(), b = target.getBoundingClientRect();
        var w = Math.min(150, a.width), h = w * 1.3;
        var x0 = a.left + a.width / 2 - w / 2, y0 = a.top + a.height / 2 - h / 2;
        var x1 = b.left + b.width / 2 - w / 2, y1 = b.top + b.height / 2 - h / 2;
        var fly = document.createElement('img');
        fly.className = 'lx-fly'; fly.src = src.currentSrc || src.src; fly.alt = '';
        fly.style.cssText = 'left:' + x0 + 'px;top:' + y0 + 'px;width:' + w + 'px;height:' + h + 'px;';
        document.body.appendChild(fly);
        var dx = x1 - x0, dy = y1 - y0;
        // the photo folds itself in half twice, then goes straight to the bag
        fly.animate([
            { transform: 'translate(0,0) scale(1,1)', easing: 'cubic-bezier(.7,0,.2,1)' },
            { transform: 'translate(0,0) scale(1,.5)', offset: 0.2, easing: 'cubic-bezier(.7,0,.2,1)' },
            { transform: 'translate(0,0) scale(.5,.5)', offset: 0.4, easing: 'cubic-bezier(.6,0,.3,1)' },
            { transform: 'translate(' + dx + 'px,' + dy + 'px) scale(.12,.12)' }
        ], { duration: 850 }).onfinish = function () {
            fly.remove();
            bump('.cart-count');
        };
    }, true);

    /* ---------- wishlist: a tassel of threads ---------- */
    function burst(el) {
        if (reduce) return;
        var r = el.getBoundingClientRect();
        var box = document.createElement('div');
        box.className = 'lx-burst';
        box.style.left = (r.left + r.width / 2) + 'px';
        box.style.top = (r.top + r.height / 2) + 'px';
        document.body.appendChild(box);
        var cols = ['#C8195F', '#0E3B2E', '#D9A441'];
        for (var k = 0; k < 12; k++) {
            var p = document.createElement('i');
            p.style.background = cols[k % cols.length];
            box.appendChild(p);
            var deg = k * 30;
            p.animate([
                { transform: 'rotate(' + deg + 'deg) translateX(12px) scaleX(0)' },
                { transform: 'rotate(' + deg + 'deg) translateX(20px) scaleX(1)', offset: 0.5 },
                { transform: 'rotate(' + deg + 'deg) translateX(44px) scaleX(0)' }
            ], { duration: 520, easing: 'cubic-bezier(.2,.8,.2,1)', fill: 'both' });
        }
        setTimeout(function () { box.remove(); }, 700);
    }
    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('[data-wish]');
        if (!b) return;
        var id = b.getAttribute('data-wish');
        setTimeout(function () {
            var on = window.AG && window.AG.Wish ? window.AG.Wish.has(id) : b.classList.contains('active');
            b.classList.remove('lx-pop'); void b.offsetWidth; b.classList.add('lx-pop');
            if (on) burst(b);
            bump('.wishlist-count');
        }, 0);
    });

    /* ---------- product image morph between pages ---------- */
    document.addEventListener('click', function (e) {
        var link = e.target.closest && e.target.closest('.product-card a[href]');
        if (!link || e.metaKey || e.ctrlKey || e.shiftKey) return;
        var img = link.closest('.product-card').querySelector('img.pm-main');
        var pdImg = document.getElementById('pdMainImage');
        if (pdImg) pdImg.style.viewTransitionName = 'none';
        if (img) img.style.viewTransitionName = 'lx-product';
    });
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('img.pm-main').forEach(function (i) { i.style.viewTransitionName = ''; });
        var pdImg = document.getElementById('pdMainImage');
        if (pdImg) pdImg.style.viewTransitionName = '';
    });

    /* ---------- product details: zoom, swipe, lightbox ---------- */
    var mainImg = document.getElementById('pdMainImage');
    var stage = mainImg && mainImg.closest('.pd-main');
    if (stage) {
        var thumbs = Array.prototype.slice.call(document.querySelectorAll('.pd-thumb'));
        var counter = stage.querySelector('.pd-counter');
        var images = thumbs.length ? thumbs.map(function (t) { return t.getAttribute('data-full'); }) : [mainImg.src];
        var idx = 0;

        var hint = document.createElement('span');
        hint.className = 'pd-zoom-hint';
        hint.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2M11 8v6M8 11h6"/></svg>' + (finePointer ? 'Hover to zoom · Click to expand' : 'Hold to zoom · Tap to expand');
        stage.appendChild(hint);

        // Phones: every photo in a swipeable strip (follows the finger), dots show where you are
        var track = stage.querySelector('[data-pd-slides]');
        var slideImgs = track ? Array.prototype.slice.call(track.querySelectorAll('img')) : [];
        var dots = Array.prototype.slice.call(stage.querySelectorAll('.pd-dots i'));
        var slidesOn = function () { return !!track && track.clientWidth > 0; };
        var markSlide = function (n) {
            dots.forEach(function (d, k) { d.classList.toggle('on', k === n); });
            if (counter) counter.textContent = (n + 1) + '/' + images.length;
        };
        if (track) {
            track.addEventListener('scroll', function () {
                var n = Math.round(track.scrollLeft / Math.max(1, track.clientWidth));
                if (n !== idx && n >= 0 && n < images.length) { idx = n; markSlide(n); }
            }, { passive: true });
        }
        var currentImg = function () { return slidesOn() ? (slideImgs[idx] || mainImg) : mainImg; };

        var swapTo = function (n) {
            idx = (n + images.length) % images.length;
            if (thumbs[idx]) thumbs[idx].click();
            else mainImg.src = images[idx];
        };
        thumbs.forEach(function (t, k) {
            t.addEventListener('click', function () {
                idx = k;
                mainImg.classList.remove('lx-swap'); void mainImg.offsetWidth; mainImg.classList.add('lx-swap');
                if (counter) counter.textContent = (k + 1) + '/' + images.length;
                t.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'nearest', inline: 'center' });
            });
        });

        if (finePointer) {
            // Start zooming on any movement over the photo — not only on "mouseenter". When the page
            // opens with the cursor already on the photo (e.g. after clicking a card, during the page
            // transition) the browser never sends mouseenter, and zoom used to need a refresh.
            stage.addEventListener('mouseenter', function () { stage.classList.add('lx-zooming'); });
            stage.addEventListener('mouseleave', function () { stage.classList.remove('lx-zooming'); mainImg.style.transformOrigin = ''; });
            stage.addEventListener('mousemove', function (e) {
                if (!stage.classList.contains('lx-zooming')) stage.classList.add('lx-zooming');
                var r = stage.getBoundingClientRect();
                mainImg.style.transformOrigin = ((e.clientX - r.left) / r.width * 100).toFixed(1) + '% ' + ((e.clientY - r.top) / r.height * 100).toFixed(1) + '%';
            });
        }

        // Touch: hold a finger on the photo to zoom in, slide it to look around, lift to zoom out.
        var sx = null, sy = null, moved = false, holdT = null, holding = false, justHeld = false;
        var originAt = function (img, x, y) {
            var r = img.getBoundingClientRect();
            img.style.transformOrigin = Math.min(100, Math.max(0, (x - r.left) / r.width * 100)).toFixed(1) + '% ' + Math.min(100, Math.max(0, (y - r.top) / r.height * 100)).toFixed(1) + '%';
        };
        var endHold = function () {
            clearTimeout(holdT);
            if (!holding) return;
            var img = currentImg();
            img.classList.remove('lx-touchzoom'); stage.classList.remove('lx-holding');
            holding = false; justHeld = true;
            setTimeout(function () { img.style.transformOrigin = ''; justHeld = false; }, 350);
        };
        stage.addEventListener('touchstart', function (e) {
            moved = false;
            if (e.touches.length !== 1) { endHold(); sx = null; return; }
            sx = e.touches[0].clientX; sy = e.touches[0].clientY;
            clearTimeout(holdT);
            holdT = setTimeout(function () {
                holding = true;
                var img = currentImg();
                originAt(img, sx, sy);
                img.classList.add('lx-touchzoom'); stage.classList.add('lx-holding');
                if (navigator.vibrate) { try { navigator.vibrate(8); } catch (err) {} }
            }, 260);
        }, { passive: true });
        stage.addEventListener('touchmove', function (e) {
            var t = e.touches[0];
            if (!holding) {
                if (sx !== null && (Math.abs(t.clientX - sx) > 8 || Math.abs(t.clientY - sy) > 8)) clearTimeout(holdT);
                return;
            }
            e.preventDefault();   // the page doesn't scroll while you look around the zoomed photo
            originAt(currentImg(), t.clientX, t.clientY);
        }, { passive: false });
        stage.addEventListener('touchend', function (e) {
            if (holding) { endHold(); sx = null; return; }
            clearTimeout(holdT);
            if (sx === null) return;
            var dx = e.changedTouches[0].clientX - sx;
            if (Math.abs(dx) > 40) moved = true;
            // the swipe strip scrolls by itself; the single main image swaps on a swipe
            if (!slidesOn() && Math.abs(dx) > 40 && images.length > 1) swapTo(idx + (dx < 0 ? 1 : -1));
            sx = null;
        });
        stage.addEventListener('touchcancel', function () { endHold(); sx = null; });
        stage.addEventListener('contextmenu', function (e) { if (!finePointer) e.preventDefault(); });   // no "save image" menu on a long press

        /* lightbox */
        var lb = document.createElement('div');
        lb.className = 'lx-lightbox';
        lb.setAttribute('role', 'dialog'); lb.setAttribute('aria-modal', 'true'); lb.setAttribute('aria-label', 'Image viewer');
        var arrow = function (d) { return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="' + d + '"/></svg>'; };
        lb.innerHTML = '<img alt="">' +
            '<button class="lx-lb-btn lx-lb-close" type="button" aria-label="Close">' + arrow('M6 6l12 12M18 6 6 18') + '</button>' +
            (images.length > 1 ? '<button class="lx-lb-btn lx-lb-prev" type="button" aria-label="Previous">' + arrow('m15 5-7 7 7 7') + '</button>' +
            '<button class="lx-lb-btn lx-lb-next" type="button" aria-label="Next">' + arrow('m9 5 7 7-7 7') + '</button>' : '') +
            '<span class="lx-lb-count"></span>';
        document.body.appendChild(lb);
        var lbImg = lb.querySelector('img'), lbCount = lb.querySelector('.lx-lb-count');
        // zoom inside the viewer: double-tap / double-click, two-finger pinch, drag to look around
        var z = { s: 1, x: 0, y: 0 };
        var zApply = function (animate) {
            var w = lbImg.offsetWidth, h = lbImg.offsetHeight;   // layout size — unaffected by the zoom itself
            var mx = (z.s - 1) * w / 2, my = (z.s - 1) * h / 2;
            z.x = Math.max(-mx, Math.min(mx, z.x)); z.y = Math.max(-my, Math.min(my, z.y));
            lbImg.style.transition = animate ? 'transform .3s ease' : 'none';
            lbImg.style.transform = z.s > 1.01 ? 'translate(' + z.x.toFixed(1) + 'px,' + z.y.toFixed(1) + 'px) scale(' + z.s.toFixed(3) + ')' : '';
            lb.classList.toggle('lx-lb-zoomed', z.s > 1.01);
        };
        var zReset = function () { z.s = 1; z.x = 0; z.y = 0; lbImg.style.transform = ''; lbImg.style.transition = ''; lb.classList.remove('lx-lb-zoomed'); };
        var zToggleAt = function (cx, cy) {
            if (z.s > 1.01) { z.s = 1; z.x = 0; z.y = 0; }
            else {
                var r = lbImg.getBoundingClientRect();
                var px = cx - (r.left + r.width / 2), py = cy - (r.top + r.height / 2);
                z.s = 2.5; z.x = px * (1 - z.s); z.y = py * (1 - z.s);
            }
            zApply(true);
        };

        var lbShow = function (n) {
            idx = (n + images.length) % images.length;
            zReset();
            lbImg.src = images[idx]; lbImg.alt = mainImg.alt;
            lbImg.classList.remove('lx-swap'); void lbImg.offsetWidth; lbImg.classList.add('lx-swap');
            lbCount.textContent = images.length > 1 ? (idx + 1) + ' / ' + images.length : '';
        };
        var lbOpen = function () { lbShow(idx); lb.classList.add('open'); document.body.style.overflow = 'hidden'; lb.querySelector('.lx-lb-close').focus(); };
        var lbClose = function () {
            lb.classList.remove('open'); document.body.style.overflow = ''; zReset();
            if (slidesOn()) { track.scrollLeft = idx * track.clientWidth; markSlide(idx); }
            else if (thumbs[idx]) thumbs[idx].click();
        };

        stage.addEventListener('click', function (e) {
            if (e.target.closest('button') || moved || justHeld || holding) { moved = false; return; }
            lbOpen();
        });
        lb.addEventListener('click', function (e) {
            if (e.target.closest('.lx-lb-close') || e.target === lb) lbClose();
            else if (e.target.closest('.lx-lb-prev')) lbShow(idx - 1);
            else if (e.target.closest('.lx-lb-next')) lbShow(idx + 1);
        });
        lbImg.addEventListener('dblclick', function (e) { zToggleAt(e.clientX, e.clientY); });

        var lx0 = null, ly0 = null, lastTap = 0, pinch = null, pan = null, gestured = false;
        var dist = function (t) { return Math.hypot(t[0].clientX - t[1].clientX, t[0].clientY - t[1].clientY); };
        lb.addEventListener('touchstart', function (e) {
            gestured = false;
            if (e.touches.length === 2) {
                var r = lbImg.getBoundingClientRect();
                var mx = (e.touches[0].clientX + e.touches[1].clientX) / 2 - (r.left + r.width / 2) + z.x;
                var my = (e.touches[0].clientY + e.touches[1].clientY) / 2 - (r.top + r.height / 2) + z.y;
                pinch = { d: dist(e.touches), s: z.s, x: z.x, y: z.y, mx: mx, my: my }; pan = null; lx0 = null; gestured = true;
            } else if (e.touches.length === 1) {
                lx0 = e.touches[0].clientX; ly0 = e.touches[0].clientY;
                pan = z.s > 1.01 ? { x: z.x, y: z.y, sx: lx0, sy: ly0 } : null;
            }
        }, { passive: true });
        lb.addEventListener('touchmove', function (e) {
            if (pinch && e.touches.length === 2) {
                e.preventDefault();
                var s = Math.max(1, Math.min(4, pinch.s * dist(e.touches) / pinch.d));
                z.s = s;
                z.x = pinch.mx - (pinch.mx - pinch.x) * (s / pinch.s);
                z.y = pinch.my - (pinch.my - pinch.y) * (s / pinch.s);
                zApply(false);
            } else if (pan && e.touches.length === 1) {
                e.preventDefault();
                z.x = pan.x + (e.touches[0].clientX - pan.sx); z.y = pan.y + (e.touches[0].clientY - pan.sy);
                if (Math.abs(e.touches[0].clientX - pan.sx) + Math.abs(e.touches[0].clientY - pan.sy) > 6) gestured = true;
                zApply(false);
            }
        }, { passive: false });
        lb.addEventListener('touchend', function (e) {
            if (e.touches.length) return;
            if (pinch) { pinch = null; if (z.s < 1.05) { z.s = 1; z.x = 0; z.y = 0; } zApply(true); return; }
            pan = null;
            if (lx0 === null || gestured) { lx0 = null; return; }
            var t = e.changedTouches[0], dx = t.clientX - lx0, dy = t.clientY - ly0;
            if (z.s <= 1.01 && Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy) && images.length > 1) { lbShow(idx + (dx < 0 ? 1 : -1)); lastTap = 0; }
            else if (Math.abs(dx) < 10 && Math.abs(dy) < 10 && e.target === lbImg) {
                var now = Date.now();
                if (now - lastTap < 300) { e.preventDefault(); zToggleAt(t.clientX, t.clientY); lastTap = 0; } else lastTap = now;
            }
            lx0 = null;
        });
        document.addEventListener('keydown', function (e) {
            if (!lb.classList.contains('open')) return;
            if (e.key === 'Escape') lbClose();
            else if (e.key === 'ArrowLeft') lbShow(idx - 1);
            else if (e.key === 'ArrowRight') lbShow(idx + 1);
        });
    }

    /* ---------- order placed: lengths of thread drop past the page ---------- */
    var party = document.querySelector('[data-celebrate]');
    if (party && !reduce && party.animate) {
        setTimeout(function () {
            var cols = ['#C8195F', '#0E3B2E', '#D9A441', '#E0558C'];
            var n = Math.min(40, Math.round(innerWidth / 26));
            for (var k = 0; k < n; k++) {
                var c = document.createElement('i');
                var len = 60 + Math.random() * 140;
                c.style.cssText = 'position:fixed;z-index:9997;pointer-events:none;top:0;left:' + ((k + 0.5) / n * 100).toFixed(1) + '%;width:4px;height:' + len + 'px;background:' + cols[k % cols.length];
                document.body.appendChild(c);
                c.animate([
                    { transform: 'translateY(' + -len + 'px)' },
                    { transform: 'translateY(' + (innerHeight + 20) + 'px)' }
                ], { duration: 1100 + Math.random() * 900, delay: Math.random() * 500, easing: 'cubic-bezier(.5,0,.7,1)', fill: 'both' }).onfinish = (function (el) { return function () { el.remove(); }; })(c);
            }
        }, 350);
    }

    /* ---------- init ---------- */
    markImgs();
    setupReveal();
})();
