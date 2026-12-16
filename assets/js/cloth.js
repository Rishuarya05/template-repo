/* =====================================================
   Cloth: a length of saree, woven border and all, that flows across the hero, behind the ring of sarees.
   <canvas data-cloth="#4A1E40"> is a real 3D strip (WebGL, no library): soft folds, light that moves over
   the silk, a gold temple border and small gold motifs.
     canvas.dispatchEvent(new CustomEvent('dye', { detail: '#B01460' }))  → the new colour runs along the cloth
   Draws only while on screen. One still picture for reduced motion / data saver; without WebGL the canvas is removed.
   ===================================================== */
(function () {
    'use strict';
    var cv = document.querySelector('canvas[data-cloth]');
    if (!cv || !window.AGProgram) return;
    var still = window.matchMedia('(prefers-reduced-motion: reduce)').matches || !!(navigator.connection && navigator.connection.saveData);
    var gl = null;
    try { gl = cv.getContext('webgl', { alpha: true, antialias: true, premultipliedAlpha: true }); } catch (e) { gl = null; }
    if (!gl || !gl.getExtension('OES_standard_derivatives')) { cv.remove(); return; }

    var VS = [
        'precision highp float;',
        'attribute vec2 q;',                       // along the cloth 0..1, across it -1..1
        'uniform float t, a, grow;',
        'uniform vec4 P;',                         // height on the left, height on the right, half width, where the front saree is
        'uniform vec3 m;',                         // the pointer and how strongly it is felt
        'uniform vec2 drop;',                      // the shadow under the cloth is the same cloth, moved
        'varying vec3 vN, vT; varying vec2 vs; varying float vf;',
        'vec3 mid(float x){',
        '  float y = mix(P.x, P.y, smoothstep(-.62*a, .62*a, x - P.w));',
        '  y += .075*sin(x*1.7 - t*.50) + .035*sin(x*3.3 - t*.83 + 1.);',
        '  return vec3(x, y, .15*sin(x*1.45 - t*.46 + .7) + .07*sin(x*2.9 - t*.71)); }',
        'vec4 at(vec2 k){',
        '  float x = -a - .35 + (2.*a + .7)*k.x*grow;',
        '  vec3 c = mid(x), d = normalize(mid(x + .03) - mid(x - .03));',
        '  vec2 n = normalize(vec2(-d.y, d.x));',
        '  float g = exp(-pow((x - P.w)/.62, 2.));',                                  // gathered where it passes behind the front saree
        '  float w = P.z*(1. - .30*g)*(1. + .13*sin(x*2.1 - t*.37));',
        '  float th = .50*sin(x*1.25 - t*.40) + .30*sin(x*2.45 - t*.57 + 2.);',       // the cloth turns a little as it goes
        '  float ph = k.y*(5.4 + 3.0*g) + 1.5*sin(x*1.5 - t*.46) + x*.9;',
        '  float f = sin(ph) + .42*sin(ph*2.3 + x*1.9 - t*.6) + .13*sin(ph*4.7 - x*2.3 + t*.5);',
        '  float am = P.z*(.18 + .11*g);',
        '  float o = k.y*w + am*.55*cos(ph);',
        '  vec3 p = c + vec3(n*o*cos(th), k.y*w*sin(th)*.9 + am*f*1.25);',
        '  p.y += .022*sin(x*5.2 + k.y*1.6 - t*1.25);',
        '  vec2 e = p.xy - m.xy; float r = exp(-5.5*dot(e, e));',
        '  p.z += m.z*.16*r*sin(9.*length(e) - t*3.2); p.y += m.z*.05*r;',
        '  return vec4(p, f); }',
        'void main(){',
        '  vec4 p = at(q), u = at(q + vec2(.003, 0.)), v = at(q + vec2(0., .03));',
        '  vT = normalize(u.xyz - p.xyz); vN = normalize(cross(vT, v.xyz - p.xyz)); vf = p.w;',
        '  vs = vec2((2.*a + .7)*q.x*grow, q.y);',
        '  float k = 1./(1. - p.z*.20);',
        '  gl_Position = vec4((p.x/a + drop.x)*k, (p.y + drop.y)*k, -p.z*.4, 1.); }'
    ].join('\n');

    var FS = [
        '#extension GL_OES_standard_derivatives : enable',
        'precision highp float;',
        'uniform vec3 ca, cb; uniform float t, sweep, len, shade;',
        'varying vec3 vN, vT; varying vec2 vs; varying float vf;',
        'float ss(float e, float x){ float w = fwidth(x)*.8 + 1e-4; return smoothstep(e - w, e + w, x); }',
        // the border is woven in a deeper shade; on a golden saree in maroon, as a Kanjivaram would have it
        'vec3 edge(vec3 c){ return mix(c*.50, vec3(.40, .05, .13), smoothstep(.12, .28, min(c.r, c.g) - c.b)); }',
        'void main(){',
        '  float av = abs(vs.y), L = vs.x - t*.035;',                                  // the length travels slowly through the doorway
        '  if (shade > .5) { float s = (1. - smoothstep(.35, 1., av)); gl_FragColor = vec4(vec3(.16, .05, .13)*.16*s, .16*s); return; }',
        '  vec3 N = normalize(vN); N *= sign(N.z + 1e-5);',
        '  vec3 T = normalize(vT), S = normalize(vec3(-.45, .72, .60)), H = normalize(S + vec3(0., 0., 1.));',
        '  float df = .5 + .5*dot(N, S); df *= df;',
        '  float th = dot(T, H), silk = pow(sqrt(max(0., 1. - th*th)), 34.)*pow(max(dot(N, H), 0.), 5.);',
        '  float rim = pow(1. - abs(N.z), 2.2);',
        '  float go = smoothstep(0., 1., (sweep*(len + 1.5) - vs.x + .18*sin(vs.y*3. + vs.x*2.))/1.1);',
        '  vec3 c = mix(ca, cb, go); c = mix(c, edge(c), ss(.745, av));',
        '  vec3 body = c*(.26 + .84*df) + mix(c, vec3(1., .95, .90), .50)*silk*.34 + mix(c, vec3(1., .93, .86), .34)*rim*.20;',
        '  body *= .90 + .10*smoothstep(-1.2, .8, vf);',
        '  vec3 gold = vec3(.66, .515, .31)*(.40 + .86*df) + vec3(1., .91, .72)*(silk*.55 + rim*.14);',
        // the woven border: two fine lines, a band of small diamonds, and a row of temple points looking inwards
        '  float g = ss(.955, av)*(1. - ss(.985, av));',
        '  g = max(g, ss(.745, av)*(1. - ss(.765, av)));',
        '  float inb = ss(.79, av)*(1. - ss(.935, av));',
        '  float dm = abs(fract(L/.062) - .5)*2. + abs(av - .8625)/.0725;',
        '  g = max(g, inb*(ss(.50, dm)*(1. - ss(.74, dm)) + (1. - ss(.24, dm)))*.92); g = max(g, inb*.30);',
        '  float tri = abs(fract(L/.031) - .5)*2.; float hi = (av - .675)/.07;',
        '  g = max(g, (1. - ss(hi, tri))*step(.675, av)*step(av, .745)*.85);',
        // small gold motifs across the body, every second row shifted
        '  float row = floor(vs.y/.36 + .5); vec2 b = vec2(fract(L/.21 + .5*mod(row, 2.)) - .5, vs.y/.36 - row)*vec2(.21, .36*.34);',
        // a drop with a curled tip and one dot above it: the little "buti" of a Banarasi
        '  vec2 w = b; w.y += .004; w.x -= .35*max(w.y, 0.)*max(w.y, 0.)*60.*.5;',
        '  float bu = length(w*vec2(1. + max(w.y, 0.)*95., .62));',
        '  float px = max(fwidth(vs.x), fwidth(vs.y)*.34)*.8 + 1e-4;',                  // measured on the smooth coordinates: the repeats must not leave seams
        '  float bt = max(1. - smoothstep(.0076 - px, .0076 + px, bu), 1. - smoothstep(.0024 - px, .0024 + px, length(b - vec2(.0035, .0185))));',
        '  g = max(g, bt*step(av, .60)*.9);',
        '  float tw = pow(max(0., sin(L*31. + vs.y*17. + t*1.1)*sin(L*13. - vs.y*23. - t*.7)), 14.);',   // the zari catches the light here and there
        '  vec3 col = mix(body, gold + vec3(1., .92, .7)*tw*.5, g);',
        '  gl_FragColor = vec4(col, 1.); }'
    ].join('\n');

    window.AGProgram(gl, VS, FS, function (pr) { if (pr) start(pr); else cv.remove(); });

    function start(pr) {
    gl.useProgram(pr);

    var NX = innerWidth < 700 ? 170 : 300, NY = 44, v = new Float32Array((NX + 1) * (NY + 1) * 2), ix = new Uint16Array(NX * NY * 6), i, j, n = 0;
    for (i = 0; i <= NX; i++) for (j = 0; j <= NY; j++) { v[n++] = i / NX; v[n++] = j / NY * 2 - 1; }
    n = 0;
    for (i = 0; i < NX; i++) for (j = 0; j < NY; j++) { var o = i * (NY + 1) + j; ix[n++] = o; ix[n++] = o + 1; ix[n++] = o + NY + 1; ix[n++] = o + 1; ix[n++] = o + NY + 2; ix[n++] = o + NY + 1; }
    gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer()); gl.bufferData(gl.ARRAY_BUFFER, v, gl.STATIC_DRAW);
    gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, gl.createBuffer()); gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, ix, gl.STATIC_DRAW);
    var loc = gl.getAttribLocation(pr, 'q'); gl.enableVertexAttribArray(loc); gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
    var U = {}; ['t', 'a', 'grow', 'P', 'm', 'drop', 'ca', 'cb', 'sweep', 'len', 'shade'].forEach(function (k) { U[k] = gl.getUniformLocation(pr, k); });
    gl.clearColor(0, 0, 0, 0); gl.enable(gl.BLEND); gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);

    function rgb(h) { var x = parseInt(h.slice(1), 16); return [(x >> 16 & 255) / 255, (x >> 8 & 255) / 255, (x & 255) / 255]; }
    var box = cv.parentNode, door = box.querySelector('[data-ring]');
    var A = rgb(cv.getAttribute('data-cloth') || '#4A1E40'), B = A, sweep = 1, dyeing = false;
    var clock = 6, last = 0, on = false, seen = true, grow = still ? 1 : 0, born = 0, asp = 2, P = [-.6, .6, .3, 0], dpr = Math.min(window.devicePixelRatio || 1, 1.5), slow = 0, frames = 0;
    var mx = 0, my = 0, mz = 0, tx = 0, ty = 0, tz = 0;

    function size() {
        var w = cv.clientWidth, h = cv.clientHeight;
        if (!w || !h) return;
        cv.width = Math.round(w * dpr); cv.height = Math.round(h * dpr); gl.viewport(0, 0, cv.width, cv.height);
        asp = w / h;
        var wide = w >= 900, c = cv.getBoundingClientRect(), d = door && door.getBoundingClientRect();
        // wide: low on the left, high on the right; phones: along the top, so the sarees seem to hang from it
        P = wide ? [-.74, .60, .29, 0] : [.60, .70, .19, 0];
        if (!door && wide) P = [-1.75, .46, .30, .25 * asp];      // no ring of sarees: stay clear of the words on the left
        if (d && d.width) P[3] = ((d.left + d.width / 2 - c.left) / w * 2 - 1) * asp - (wide ? .62 : 0);      // on a computer it climbs a little earlier, clear of the saree's name
    }
    function draw() {
        gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
        gl.uniform1f(U.t, clock); gl.uniform1f(U.a, asp); gl.uniform1f(U.grow, Math.max(.01, grow)); gl.uniform4fv(U.P, P);
        gl.uniform3f(U.m, mx, my, mz); gl.uniform3fv(U.ca, A); gl.uniform3fv(U.cb, B); gl.uniform1f(U.sweep, sweep); gl.uniform1f(U.len, 2 * asp + .7);
        gl.disable(gl.DEPTH_TEST); gl.uniform1f(U.shade, 1); gl.uniform2f(U.drop, .006, -.075); gl.drawElements(gl.TRIANGLES, ix.length, gl.UNSIGNED_SHORT, 0);
        gl.enable(gl.DEPTH_TEST); gl.uniform1f(U.shade, 0); gl.uniform2f(U.drop, 0, 0); gl.drawElements(gl.TRIANGLES, ix.length, gl.UNSIGNED_SHORT, 0);
    }
    function frame(ts) {
        if (!on) return;
        requestAnimationFrame(frame);
        var dt = Math.min(.05, (ts - last) / 1000); last = ts;
        clock += dt;
        if (grow < 1) { if (!born) born = ts; var g = Math.min(1, (ts - born) / 2800); grow = 1 - Math.pow(1 - g, 3.2); }
        if (dyeing) { sweep += dt / 1.9; if (sweep >= 1) { sweep = 1; dyeing = false; A = B; } }
        mx += (tx - mx) * .07; my += (ty - my) * .07; mz += (tz - mz) * .04;
        // a slow phone gets fewer pixels rather than fewer frames
        if (++frames > 30 && frames < 120) { slow += dt; if (frames === 119 && slow / 89 > .024 && dpr > .8) { dpr = Math.max(.75, dpr * .6); size(); frames = 0; slow = 0; } }
        draw();
    }
    function play() {
        var go = seen && !still && !document.hidden;
        if (go === on) return;
        on = go; if (on) { last = performance.now(); requestAnimationFrame(frame); }
    }

    cv.addEventListener('dye', function (e) {
        var c = rgb(e.detail);
        if (still) { A = B = c; draw(); return; }
        if (dyeing) A = sweep > .5 ? B : A;
        B = c; sweep = 0; dyeing = true;
    });
    cv.addEventListener('webglcontextlost', function (e) { e.preventDefault(); on = false; seen = false; cv.style.display = 'none'; });
    document.addEventListener('visibilitychange', play);
    box.addEventListener('pointermove', function (e) {
        if (e.pointerType !== 'mouse') return;
        var r = cv.getBoundingClientRect();
        tx = ((e.clientX - r.left) / r.width * 2 - 1) * asp; ty = 1 - (e.clientY - r.top) / r.height * 2; tz = 1;
    }, { passive: true });
    box.addEventListener('pointerleave', function () { tz = 0; });

    size(); draw(); cv.classList.add('on');
    if ('ResizeObserver' in window) new ResizeObserver(function () { size(); draw(); }).observe(cv);
    if ('IntersectionObserver' in window) new IntersectionObserver(function (en) { seen = en[en.length - 1].isIntersecting; play(); }).observe(cv);
    play();
    }
})();
