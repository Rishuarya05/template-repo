/* =====================================================
   Motion (loaded on every storefront page; styles in motion.css)
   Presentation only: never touches cart, wishlist or form data.
   ===================================================== */
(function () {
    'use strict';
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

    /* ---------- 1. A saree's photo grows into its own page (and shrinks back) ---------- */
    function idOf(u) { try { u = new URL(u); return /product-details\.php$/.test(u.pathname) ? u.searchParams.get('id') : null; } catch (e) { return null; } }
    function photoFor(id) {       // the card on this page that links to that saree, only if it can be seen
        var a = $$('.pm-link, .ring-card.on, .trunk-card').filter(function (l) { return idOf(l.href) === id; });
        for (var i = 0; i < a.length; i++) {
            var el = a[i].closest('.product-media') || a[i].querySelector('.tc-photo, .ring-photo') || a[i], r = el.getBoundingClientRect();
            if (r.width && r.bottom > 0 && r.top < innerHeight && r.right > 0 && r.left < innerWidth) return el;
        }
    }
    function name(el, vt) { if (!el) return; el.style.viewTransitionName = 'saree'; vt.finished.finally(function () { el.style.viewTransitionName = ''; }); }
    window.addEventListener('pageswap', function (e) {
        if (!e.viewTransition || !e.activation || !e.activation.entry) return;
        var to = idOf(e.activation.entry.url), main = document.querySelector('.pd-main');
        // .pd-main already carries the name in motion.css; a card takes it over when one saree leads to another
        if (main && (to || main.getBoundingClientRect().bottom < 80)) main.style.viewTransitionName = 'none';
        if (to) name(photoFor(to), e.viewTransition);
    });
    window.addEventListener('pagereveal', function (e) {
        if (!e.viewTransition || !window.navigation || !navigation.activation || !navigation.activation.from) return;
        var from = idOf(navigation.activation.from.url);
        if (from && !document.querySelector('.pd-main')) name(photoFor(from), e.viewTransition);
    });

    if (!reduce) {
        /* ---------- 2. Section titles rise from behind their line, word by word ---------- */
        var heads = [];
        $$('.section-head, .section-head-row, .hero-slide--art .hero-h1, .wear-title, .trunk h2, .circle-title, .ah-title').forEach(function (box) {
            var h = /^(H1|H2|P)$/.test(box.tagName) ? box : box.querySelector('h2');
            if (!h) return;
            var words = h.children.length ? null : h.textContent.trim().split(/\s+/);
            if (!words || !words[0]) return;
            h.textContent = '';
            words.forEach(function (w, k) {
                var mask = document.createElement('span'), inner = document.createElement('span');
                mask.className = 'rise'; mask.style.setProperty('--w', k); inner.textContent = w;
                mask.appendChild(inner); h.appendChild(mask);
                if (k < words.length - 1) h.appendChild(document.createTextNode(' '));
            });
            heads.push(box);
        });
        var seen = new IntersectionObserver(function (es) {
            es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('rise-on'); seen.unobserve(e.target); } });
        }, { rootMargin: '0px 0px -6% 0px' });
        requestAnimationFrame(function () { requestAnimationFrame(function () { heads.forEach(function (h) { seen.observe(h); }); }); });
        // never leave a title hidden, whatever happens
        setTimeout(function () { heads.forEach(function (h) { if (h.getBoundingClientRect().top < innerHeight) h.classList.add('rise-on'); }); }, 1500);

        /* ---------- 3. Added to the bag: a small photo of the saree goes to the bag ---------- */
        document.addEventListener('click', function (e) {
            var b = e.target.closest && e.target.closest('[data-add-cart], .pd-add, .pb-add');
            if (!b || b.disabled || b.classList.contains('is-disabled') || !b.animate) return;
            var bag = $$('.bottom-nav a[href$="cart/"], .header-right a[href$="cart/"]').filter(function (a) { return a.offsetWidth; })[0];
            if (!bag) return;
            var card = b.closest('.product-card, .qv'), img = card ? card.querySelector('img') : document.getElementById('pdMainImage');
            var a = (card && img ? img : b).getBoundingClientRect(), z = bag.getBoundingClientRect();
            var x0 = a.left + a.width / 2, y0 = card && img ? a.top + a.height * .4 : a.top, x1 = z.left + z.width / 2, y1 = Math.max(10, z.top + 18);
            var d = document.createElement('i');
            d.className = 'fly-photo'; if (img) d.style.backgroundImage = 'url("' + (img.currentSrc || img.src).replace(/"/g, '%22') + '")';
            document.body.appendChild(d);
            var up = Math.min(y0, y1) - 40, k = [];
            for (var t = 0; t <= 1.001; t += .1) {
                var q = 1 - t, x = q * q * x0 + 2 * q * t * (x0 + x1) / 2 + t * t * x1, y = q * q * y0 + 2 * q * t * up + t * t * y1;
                k.push({ transform: 'translate3d(' + x + 'px,' + y + 'px,0) scale(' + (1.1 - .8 * t) + ')', opacity: t > .9 ? .2 : 1 });
            }
            d.animate(k, { duration: 720, easing: 'cubic-bezier(.45,.05,.3,1)' }).onfinish = function () { d.remove(); };
        }, true);
    }

    /* ---------- 4. The plum bar: its line changes every few seconds ---------- */
    $$('[data-lines]').forEach(function (box) {
        var lines = $$(':scope > span', box), at = 0;
        if (reduce || lines.length < 2 || !box.offsetWidth) return;
        setInterval(function () {
            if (document.hidden || box.getBoundingClientRect().bottom < 0) return;
            var old = at; at = (at + 1) % lines.length;
            lines.forEach(function (l, k) { l.classList.toggle('off', k === old); l.classList.toggle('on', k === at); });
        }, 4200);
    });

    if (fine) {
        /* ---------- 5. Menu: one line glides between the names ---------- */
        var nav = document.querySelector('.desktop-nav .nav-inner');
        if (nav) {
            var spot = document.createElement('i'); spot.className = 'nav-spot'; spot.setAttribute('aria-hidden', 'true'); nav.insertBefore(spot, nav.firstChild);
            var links = $$('.nav-inner > a, .mega-trigger', nav.parentNode), home = links.filter(function (l) { return l.classList.contains('active') && l.offsetWidth; })[0];
            var put = function (l) {
                if (!l) { spot.classList.remove('on'); return; }
                var r = l.getBoundingClientRect(), p = (spot.offsetParent || nav).getBoundingClientRect(), first = !spot.classList.contains('on');
                if (first || l === home && !nav.matches(':hover')) { spot.style.transition = 'none'; first = true; }
                spot.style.width = r.width + 'px'; spot.style.transform = 'translate3d(' + (r.left - p.left) + 'px,0,0)';
                if (first) { void spot.offsetWidth; spot.style.transition = ''; }
                spot.classList.add('on');
            };
            links.forEach(function (l) { l.addEventListener('pointerenter', function () { put(l); }); l.addEventListener('focus', function () { put(l); }); });
            nav.addEventListener('pointerleave', function () { put(home); });
            put(home);
            window.addEventListener('resize', function () { put(home); });
            // the web font can arrive late and move everything along the row
            if (home && 'ResizeObserver' in window) { var ro = new ResizeObserver(function () { put(home); }); ro.observe(home); ro.observe(nav); var mark = document.querySelector('.site-header .brand-center'); if (mark) ro.observe(mark); }
        }
    }
})();
