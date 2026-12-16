/* =====================================================
   Silk: a piece of cloth drawn live behind a section.
   <canvas data-silk="jamun"> inside a positioned block. It draws small (the cloth is
   soft anyway), only while on screen, and stands still for reduced motion / data saver.
   No WebGL: the block's own background colour shows instead.
   ===================================================== */
/* Prepares a WebGL program without freezing the page: the browser compiles in the background and `done` gets it when
   it is ready (null = not possible). Also used by cloth.js and pleats.js. */
window.AGProgram = function (gl, vs, fs, done) {
    'use strict';
    var pr = gl.createProgram(), ext = gl.getExtension('KHR_parallel_shader_compile');
    [[gl.VERTEX_SHADER, vs], [gl.FRAGMENT_SHADER, fs]].forEach(function (x) { var s = gl.createShader(x[0]); gl.shaderSource(s, x[1]); gl.compileShader(s); gl.attachShader(pr, s); });
    gl.linkProgram(pr);
    (function check() {
        if (gl.isContextLost()) { done(null); return; }
        if (ext && !gl.getProgramParameter(pr, ext.COMPLETION_STATUS_KHR)) { setTimeout(check, 30); return; }
        done(gl.getProgramParameter(pr, gl.LINK_STATUS) ? pr : null);
    })();
};

(function () {
    'use strict';
    // deep fold, cloth, light on the fold
    var TONES = {
        jamun: [[.185, .065, .16], [.29, .118, .25], [.62, .42, .52]]
    };
    var VS = 'attribute vec2 p;void main(){gl_Position=vec4(p,0.,1.);}';
    // long soft folds running across the cloth: a few wide waves, bent by slower ones, then lit from the side
    var FS = 'precision highp float;uniform vec2 r;uniform float t;uniform vec3 a,b,c;uniform vec3 m;' +
        'float f(vec2 p){' +
        'p=vec2(p.x*.80+p.y*.60,-p.x*.60+p.y*.80);p.x*=.62;' +
        'p.y+=.34*sin(p.x*.95+t*.22)+.12*sin(p.x*2.1-t*.31);' +
        'float q=p.y*3.1+.9*sin(p.x*.7-t*.17);' +
        'float w=sin(q+t*.20);' +
        'w+=.55*sin(q*1.9+1.4*sin(p.x*.8+t*.13)-t*.26);' +
        'w+=.26*sin(q*3.9+p.x*.9+1.8*sin(p.x*1.1-t*.12));' +
        'w+=.10*sin(q*7.7-p.x*1.3+t*.33);return w/1.9;}' +
        'void main(){vec2 u=gl_FragCoord.xy/r.y*1.75;vec2 d=gl_FragCoord.xy/r.y-m.xy;' +
        'u+=d*.5*m.z*exp(-5.*dot(d,d));' +
        'float e=.012,h=f(u);vec2 g=vec2(f(u+vec2(e,0.))-h,f(u+vec2(0.,e))-h)/e;' +
        'vec3 n=normalize(vec3(-g*.42,1.));' +
        'float l=dot(n,normalize(vec3(-.35,.75,.62)));' +
        'float s=pow(max(dot(n,normalize(vec3(-.18,.5,.95))),0.),20.);' +
        'vec3 k=mix(a,b,smoothstep(-.15,.8,l+h*.18));k=mix(k,c,s*.5*smoothstep(-.5,.7,h));' +
        'gl_FragColor=vec4(k,1.);}';

    var still = window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
                !!(navigator.connection && navigator.connection.saveData);
    var all = [];

    function make(cv) {
        var gl;
        try { gl = cv.getContext('webgl', { antialias: false, alpha: false, powerPreference: 'low-power' }); } catch (e) { gl = null; }
        if (!gl) { cv.remove(); return; }
        window.AGProgram(gl, VS, FS, function (pr) { if (pr) start(cv, gl, pr); else cv.remove(); });
    }
    function start(cv, gl, pr) {
        gl.useProgram(pr);
        gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
        var loc = gl.getAttribLocation(pr, 'p'); gl.enableVertexAttribArray(loc); gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
        var U = {}; ['r', 't', 'a', 'b', 'c', 'm'].forEach(function (n) { U[n] = gl.getUniformLocation(pr, n); });

        var s = {
            cv: cv, on: false, clock: 20 + all.length * 9, last: 0,
            now: (TONES[cv.getAttribute('data-silk')] || TONES.jamun).map(function (c) { return c.slice(); }),
            mx: .5, my: .5, mz: 0, tx: .5, ty: .5, tz: 0
        };
        s.to = s.now.map(function (c) { return c.slice(); });

        function size() {
            var w = cv.clientWidth, h = cv.clientHeight;
            if (!w || !h) return;
            var k = Math.min(1, 560 / Math.max(w, h));
            cv.width = Math.max(2, Math.round(w * k)); cv.height = Math.max(2, Math.round(h * k));
            gl.viewport(0, 0, cv.width, cv.height);
        }
        s.draw = function () {
            for (var i = 0; i < 3; i++) for (var j = 0; j < 3; j++) s.now[i][j] += (s.to[i][j] - s.now[i][j]) * (still ? 1 : .045);
            s.mx += (s.tx - s.mx) * .08; s.my += (s.ty - s.my) * .08; s.mz += (s.tz - s.mz) * .05;
            gl.uniform2f(U.r, cv.width, cv.height); gl.uniform1f(U.t, s.clock); gl.uniform3f(U.m, s.mx, s.my, s.mz);
            gl.uniform3fv(U.a, s.now[0]); gl.uniform3fv(U.b, s.now[1]); gl.uniform3fv(U.c, s.now[2]);
            gl.drawArrays(gl.TRIANGLES, 0, 3);
        };
        function frame(ts) {
            if (!s.on) return;
            requestAnimationFrame(frame);
            if (ts - s.last < 30) return;                         // about 30 frames a second is plenty for slow cloth
            s.clock += Math.min(.05, (ts - s.last) / 1000) * 1.15; s.last = ts;
            s.draw();
        }
        s.play = function (on) {
            on = on && !still && !document.hidden;
            if (on === s.on) return;
            s.on = on;
            if (on) { s.last = performance.now(); requestAnimationFrame(frame); }
        };
        cv.addEventListener('webglcontextlost', function (e) { e.preventDefault(); s.on = false; cv.style.display = 'none'; });

        size(); s.draw(); cv.classList.add('on');
        if ('ResizeObserver' in window) new ResizeObserver(function () { size(); s.draw(); }).observe(cv);
        if ('IntersectionObserver' in window) new IntersectionObserver(function (en) { s.seen = en[en.length - 1].isIntersecting; s.play(s.seen); }).observe(cv);

        // the cloth gives a little where the pointer is
        var box = cv.parentNode;
        box.addEventListener('pointermove', function (e) {
            if (e.pointerType !== 'mouse') return;
            var r = cv.getBoundingClientRect();
            s.tx = (e.clientX - r.left) / r.height; s.ty = 1 - (e.clientY - r.top) / r.height; s.tz = 1;
        }, { passive: true });
        box.addEventListener('pointerleave', function () { s.tz = 0; });
        all.push(s);
    }

    // a cloth further down the page is prepared when the shopper comes near it
    var near = 'IntersectionObserver' in window ? new IntersectionObserver(function (en) {
        en.forEach(function (e) { if (e.isIntersecting) { near.unobserve(e.target); make(e.target); } });
    }, { rootMargin: '900px 0px' }) : null;
    document.querySelectorAll('canvas[data-silk]').forEach(function (cv) { if (near) near.observe(cv); else make(cv); });
    document.addEventListener('visibilitychange', function () { all.forEach(function (s) { s.play(!!s.seen); }); });
})();
