/* =====================================================
   Pleats: one photo is gathered into pleats, like the front of a saree, and opens out as the next one.
     AGPleats(box, fromImg or null, toImg, { ms: 1500, from: '#4A1E40' }, done)
   The real photos stay in the page; the folds are painted on a canvas over them only while it happens.
   Returns false when it can't run (no WebGL, photo not ready): the caller then simply shows the photo.
     AGPleats.when(fn)  → fn(true/false) once that is known     AGPleats.warm([img…])  → gets photos ready early
   ===================================================== */
(function () {
    'use strict';
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var gl = null, glc = null, U = {}, tex = new Map(), dead = reduce, live = false;

    var FS = 'precision highp float;varying vec2 u;uniform sampler2D A,B;uniform vec4 fa,fb;uniform vec3 s;uniform float p,n,solid;' +
        'vec3 pick(sampler2D i,vec4 f,vec2 q){return texture2D(i,clamp(q,0.,1.)*f.xy+f.zw).rgb;}' +
        'void main(){' +
        'float q=clamp(p*1.75-u.x*.75,0.,1.);' +                                       // the pleats travel from left to right
        'float g=sin(3.14159*q);g=g*g*(3.-2.*g);' +
        'float h=u.x*n*6.28318+p*2.6+.25*sin(u.y*3.+p*3.);' +
        'float x=u.x-g*(.36/n)*sin(h);float y=u.y+g*.010*cos(h);' +
        'float l=cos(h-.7);' +
        'float k=smoothstep(.30,.70,q+.22*g*sin(h+.9));' +
        'vec3 a=mix(pick(A,fa,vec2(x,y)),s,solid),b=pick(B,fb,vec2(x,y));' +
        'vec3 c=mix(a,b,k);' +
        'c*=1.-g*.46*(.5-.5*l);c+=g*.20*pow(max(l,0.),5.)*(.35+c);' +
        'gl_FragColor=vec4(c,1.);}';

    var waiting = [];
    function set(ok) { if (!ok) dead = true; else live = true; waiting.forEach(function (f) { f(!dead); }); waiting = []; }
    function boot() {
        glc = document.createElement('canvas');
        try { gl = glc.getContext('webgl', { alpha: false, antialias: false, preserveDrawingBuffer: true }); } catch (e) { gl = null; }
        if (!gl || !window.AGProgram) { set(false); return; }
        window.AGProgram(gl, 'attribute vec2 v;varying vec2 u;void main(){u=vec2(v.x*.5+.5,.5-v.y*.5);gl_Position=vec4(v,0.,1.);}', FS, function (pr) {
            if (!pr) { set(false); return; }
            gl.useProgram(pr);
            gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer()); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
            var l = gl.getAttribLocation(pr, 'v'); gl.enableVertexAttribArray(l); gl.vertexAttribPointer(l, 2, gl.FLOAT, false, 0, 0);
            ['A', 'B', 'fa', 'fb', 's', 'p', 'n', 'solid'].forEach(function (k) { U[k] = gl.getUniformLocation(pr, k); });
            gl.uniform1i(U.A, 0); gl.uniform1i(U.B, 1);
            glc.addEventListener('webglcontextlost', function () { dead = true; });
            set(true);
        });
    }
    function texture(img) {
        var t = tex.get(img.src);
        if (t) return t;
        t = gl.createTexture(); gl.bindTexture(gl.TEXTURE_2D, t);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGB, gl.RGB, gl.UNSIGNED_BYTE, img);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
        tex.set(img.src, t); return t;
    }
    // the same framing as object-fit: cover; object-position: center top
    function fit(img, w, h) { var r = (img.naturalWidth / img.naturalHeight) / (w / h); return r > 1 ? [1 / r, 1, (1 - 1 / r) / 2, 0] : [1, r, 0, 0]; }
    function ready(img) { return img && img.complete && img.naturalWidth > 0; }
    function rgb(h) { var x = parseInt(h.slice(1), 16); return [(x >> 16 & 255) / 255, (x >> 8 & 255) / 255, (x & 255) / 255]; }

    window.AGPleats = function (box, from, to, opt, done) {
        opt = opt || {};
        if (dead || !live || !ready(to) || (from && !ready(from))) return false;
        var w = box.clientWidth, h = box.clientHeight;
        if (!w || !h) return false;
        var cv = box._pleat;
        if (!cv) { cv = box._pleat = document.createElement('canvas'); cv.className = 'pleat'; cv.setAttribute('aria-hidden', 'true'); box.appendChild(cv); }
        var d = Math.min(window.devicePixelRatio || 1, 1.5), W = Math.round(w * d), H = Math.round(h * d), c2 = cv.getContext('2d');
        cv.width = W; cv.height = H;
        var ta, tb;
        try { tb = texture(to); ta = from ? texture(from) : tb; } catch (e) { dead = true; return false; }
        var fa = fit(from || to, w, h), fb = fit(to, w, h), s = rgb(opt.from || '#4A1E40'), ms = opt.ms || 1500, n = Math.max(4, Math.round(w / 46)), t0 = 0, me = box._run = {};
        function paint(p) {
            if (glc.width !== W || glc.height !== H) { glc.width = W; glc.height = H; }
            gl.viewport(0, 0, W, H);
            gl.activeTexture(gl.TEXTURE0); gl.bindTexture(gl.TEXTURE_2D, ta); gl.activeTexture(gl.TEXTURE1); gl.bindTexture(gl.TEXTURE_2D, tb);
            gl.uniform4fv(U.fa, fa); gl.uniform4fv(U.fb, fb); gl.uniform3fv(U.s, s); gl.uniform1f(U.n, n); gl.uniform1f(U.solid, from ? 0 : 1);
            gl.uniform1f(U.p, p); gl.drawArrays(gl.TRIANGLES, 0, 3);
            c2.drawImage(glc, 0, 0);
        }
        paint(0); cv.style.display = 'block';
        function step(ts) {
            if (box._run !== me) return;                    // a newer change took over
            if (!t0) t0 = ts;
            var p = Math.min(1, (ts - t0) / ms);
            if (p >= 1) { cv.style.display = 'none'; box._run = null; if (done) done(); return; }
            paint(p < .5 ? 2 * p * p : 1 - Math.pow(-2 * p + 2, 2) / 2);
            requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
        return true;
    };
    // calls back once the folds can be painted (true) or never will be (false)
    window.AGPleats.when = function (f) { if (dead || live) f(!dead); else waiting.push(f); };
    // hands the photos to the graphics card one by one, in quiet moments, so that no change has to wait for them
    window.AGPleats.warm = function (imgs) {
        var q = imgs.slice(), idle = window.requestIdleCallback || function (f) { setTimeout(f, 120); };
        (function next() { var i = q.shift(); if (!i || dead) return; if (ready(i)) { try { texture(i); } catch (e) { dead = true; } } else i.addEventListener('load', function () { q.push(i); if (q.length === 1) idle(next); }, { once: true }); idle(next); })();
    };
    if (!dead) boot();
})();
