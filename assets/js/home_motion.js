/* ThreeUI Kage c8e06b90397ac246baf0ab6f32f5f6b570acc6fe03c7009f711b579fb72d9f49.
 * Camera spline, damping, post shaders and reveal timing reused from canonical source.
 * Procedural finance geometry replaces temple assets. Native PHP/links stay in DOM. */
(() => {
  'use strict';
  const root = document.querySelector('.kage-fintech');
  if (!root || !window.THREE) return;
  const media = matchMedia('(prefers-reduced-motion: reduce)');
  let REDUCE = media.matches;
  const COARSE = matchMedia('(hover: none)').matches;
  const canvas = root.querySelector('#market-gl');
  const $ = s => root.querySelector(s), $$ = s => [...root.querySelectorAll(s)];
  const vpW = () => document.documentElement.clientWidth || innerWidth;
  const vpH = () => document.documentElement.clientHeight || innerHeight;
  const LOW = COARSE || vpW() < 820;
  const DPR_CAP = LOW ? 1.2 : 1.6;
  const WANT_POST = !LOW;
  const PERF = {scale:1, acc:0, n:0};
  const abort = new AbortController(), observers = [], timers = new Set();
  const on = (el, event, fn, options = {}) => el.addEventListener(event, fn, {...options, signal:abort.signal});
  const later = (fn, ms) => {
    const id = setTimeout(() => {
      timers.delete(id);
      fn();
    }, ms);
    timers.add(id);
    return id;
  };
  let renderer, scene, camera, raf = 0, running = false, disposed = false, clock = 0, tPrev = 0, introAt = 0;
  const clamp = (v, a, b) => v < a ? a : (v > b ? b : v);
  const sat = v => clamp(v, 0, 1);
  const lerp = (a, b, t) => a + (b - a) * t;
  const smooth = (e0, e1, x) => {
    const t = sat((x - e0) / (e1 - e0));
    return t * t * (3 - 2 * t);
  };
  const easeOut = t => 1 - Math.pow(1 - t, 3);
  const easeIO = t => t < .5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
  const TAU = Math.PI * 2;
  /* frame-rate independent damping */
  const damp = (cur, to, rate, dt) => lerp(cur, to, 1 - Math.exp(-rate * dt));
  function mulberry32(a) {
    return function () {
      a |= 0;
      a = a + 0x6D2B79F5 | 0;
      let t = Math.imul(a ^ a >>> 15, 1 | a);
      t = t + Math.imul(t ^ t >>> 7, 61 | t) ^ t;
      return ((t ^ t >>> 14) >>> 0) / 4294967296;
    };
  }

  const POST = { levels: [] };
  const QUAD_VS = 'varying vec2 vUv;\nvoid main(){ vUv = uv; gl_Position = vec4( position.xy, 0.0, 1.0 ); }';
  function initPost() {
    POST.cam = new THREE.OrthographicCamera(-1, 1, 1, -1, 0, 1);
    POST.quad = new THREE.Mesh(new THREE.PlaneGeometry(2, 2), null);
    POST.quad.frustumCulled = false;
    POST.qScene = new THREE.Scene();
    POST.qScene.add(POST.quad);
    POST.up = new THREE.ShaderMaterial({
    uniforms: { tS: { value: null }, uAmt: { value: 1 } }, vertexShader: QUAD_VS,
    fragmentShader: 'uniform sampler2D tS; uniform float uAmt; varying vec2 vUv;\nvoid main(){ gl_FragColor = vec4(texture2D(tS,vUv).rgb*uAmt, 1.0); }',
    blending: THREE.AdditiveBlending, transparent: true, depthTest: false, depthWrite: false
    });
    if (!WANT_POST) return;
    const w = renderer.domElement.width, h = renderer.domElement.height;
    const O = { minFilter: THREE.LinearFilter, magFilter: THREE.LinearFilter, type: THREE.HalfFloatType, depthBuffer: false, stencilBuffer: false };
    POST.scene = new THREE.WebGLRenderTarget(w, h, Object.assign({}, O, { depthBuffer: true, samples: LOW ? 0 : 2 }));
    let lw = Math.max(2, w >> 1), lh = Math.max(2, h >> 1);
    const N = 4;
    for (let i = 0; i < N; i++) {
      POST.levels.push({ a: new THREE.WebGLRenderTarget(lw, lh, O), b: new THREE.WebGLRenderTarget(lw, lh, O), w: lw, h: lh });
      lw = Math.max(2, lw >> 1);
      lh = Math.max(2, lh >> 1);
    }
    POST.bright = new THREE.ShaderMaterial({
    uniforms: { tS: { value: null }, uThr: { value: .86 }, uKnee: { value: .50 } },
    vertexShader: QUAD_VS,
    fragmentShader:
    'uniform sampler2D tS; uniform float uThr; uniform float uKnee; varying vec2 vUv;\n' +
    'void main(){ vec3 c = texture2D(tS, vUv).rgb;\n' +
    ' float l = dot(c, vec3(0.2126,0.7152,0.0722));\n' +
    ' float k = smoothstep(uThr, uThr+uKnee, l);\n' +
    ' gl_FragColor = vec4(c*k, 1.0); }'
    });
    POST.blur = new THREE.ShaderMaterial({
    uniforms: { tS: { value: null }, uDir: { value: new THREE.Vector2(1, 0) } },
    vertexShader: QUAD_VS,
    fragmentShader:
    'uniform sampler2D tS; uniform vec2 uDir; varying vec2 vUv;\n' +
    'void main(){ vec3 c = texture2D(tS, vUv).rgb * 0.2270270270;\n' +
    ' c += texture2D(tS, vUv + uDir*1.3846153846).rgb * 0.3162162162;\n' +
    ' c += texture2D(tS, vUv - uDir*1.3846153846).rgb * 0.3162162162;\n' +
    ' c += texture2D(tS, vUv + uDir*3.2307692308).rgb * 0.0702702703;\n' +
    ' c += texture2D(tS, vUv - uDir*3.2307692308).rgb * 0.0702702703;\n' +
    ' gl_FragColor = vec4(c, 1.0); }'
    });
    POST.comp = new THREE.ShaderMaterial({
    uniforms: {
    tS: { value: null }, tB: { value: null }, uRes: { value: new THREE.Vector2(w, h) },
    uT: { value: 0 }, uBloom: { value: .34 }, uCA: { value: 1 }, uGrain: { value: .020 },
    uVig: { value: 1 }, uExp: { value: .62 }, uFade: { value: 1 }, uSat: { value: 1.05 }
    },
    vertexShader: QUAD_VS,
    fragmentShader:
    'uniform sampler2D tS; uniform sampler2D tB; uniform vec2 uRes;\n' +
    'uniform float uT, uBloom, uCA, uGrain, uVig, uExp, uFade, uSat;\n' +
    'varying vec2 vUv;\n' +
    'vec3 aces(vec3 x){ return clamp((x*(2.51*x+0.03))/(x*(2.43*x+0.59)+0.14), 0.0, 1.0); }\n' +
    'void main(){\n' +
    ' vec2 d = vUv - 0.5; float r2 = dot(d,d);\n' +
    ' float ca = uCA * (0.30 + r2*2.6) * 0.0013;\n' +
    ' vec3 c;\n' +
    ' c.r = texture2D(tS, vUv + d*ca).r;\n' +
    ' c.g = texture2D(tS, vUv).g;\n' +
    ' c.b = texture2D(tS, vUv - d*ca).b;\n' +
    ' c += texture2D(tB, vUv).rgb * uBloom;\n' +
    ' c *= uExp;\n' +
    ' c = aces(c);\n' +
    ' float l = dot(c, vec3(0.2126,0.7152,0.0722));\n' +
    ' c = mix(vec3(l), c, uSat);\n' +
    ' c = mix(c, c*vec3(0.74,1.03,1.11), smoothstep(0.55,0.0,l)*0.80);\n' +    /* teal shadows */
    ' c = mix(c, c*vec3(1.035,0.995,0.968), smoothstep(0.50,1.0,l)*0.26);\n' + /* warm highs   */
    ' float v = smoothstep(1.22, 0.26, length(d*vec2(1.0,0.94))*1.42);\n' +
    ' c *= mix(1.0, v, uVig);\n' +
    ' float g = fract(sin(dot(vUv*uRes + uT*137.0, vec2(12.9898,78.233)))*43758.5453);\n' +
    ' c += (g-0.5)*uGrain;\n' +
    ' c *= uFade;\n' +
    ' vec3 e = pow(max(c,0.0), vec3(1.0/2.2));\n' +
    /* A touch of contrast, applied after the encode rather than before it:
         in linear the same curve mostly crushes the shadows, and this frame is
         nearly all shadow. Pivoted low, at 0.30, so it deepens the night
         without pulling the lit paper of the hall down with it. */
    ' e = clamp((e - 0.30) * 1.00 + 0.30, 0.0, 1.0);\n' +
    ' gl_FragColor = vec4( e, 1.0 );\n' +
    '}'
    });
  }
  function pass(mat, target, additive) {
    POST.quad.material = mat;
    renderer.setRenderTarget(target || null);
    if (!additive) renderer.clear(true, false, false);
    renderer.render(POST.qScene, POST.cam);
  }
  function renderPost() {
    const L = POST.levels;
    POST.bright.uniforms.tS.value = POST.scene.texture;
    pass(POST.bright, L[0].a);
    for (let i = 0; i < L.length; i++) {
      if (i > 0) {
        POST.up.blending = THREE.NoBlending;
        POST.up.uniforms.uAmt.value = 1;
        POST.up.uniforms.tS.value = L[i - 1].a;
        pass(POST.up, L[i].a);
      }
      POST.blur.uniforms.tS.value = L[i].a;
      POST.blur.uniforms.uDir.value.set(1 / L[i].w, 0);
      pass(POST.blur, L[i].b);
      POST.blur.uniforms.tS.value = L[i].b;
      POST.blur.uniforms.uDir.value.set(0, 1 / L[i].h);
      pass(POST.blur, L[i].a);
    }
    POST.up.blending = THREE.AdditiveBlending;
    POST.up.uniforms.uAmt.value = .52;
    for (let i = L.length - 1; i > 0; i--) {
      POST.up.uniforms.tS.value = L[i].a;
      pass(POST.up, L[i - 1].a, true);
    }
    POST.comp.uniforms.tS.value = POST.scene.texture;
    POST.comp.uniforms.tB.value = L[0].a;
    pass(POST.comp, null);
  }


  const CAM = [
  { p: [  0.0, 4.05, 13.6 ], t: [  0.0, 6.60, -18.0 ], fov: 36 }, /* 0 hero        */
  { p: [ -5.6, 2.35, 11.6 ], t: [  1.2, 5.60, -14.0 ], fov: 48 }, /* 1 the sanmon  */
  { p: [  1.2, 3.60, 2.2 ], t: [ -0.6, 7.50, -22.0 ], fov: 40 }, /* 2 gardens     */
  { p: [  5.2, 2.10, -3.4 ], t: [ -2.6, 7.00, -20.0 ], fov: 46 }, /* 3 craft       */
  { p: [  0.0, 7.60, -16.0 ], t: [  0.0, 13.0, -40.0 ], fov: 42 }, /* 4 afterlight  */
  { p: [  0.0, 10.5, -20.0 ], t: [  0.0, 3.00, -34.0 ], fov: 46 }  /* 5 footer      */
  ];
  const RIG = { prog: 0, smooth: 0, mx: 0, my: 0, tmx: 0, tmy: 0, intro: 0, focus: -1, focusAmt: 0 };
  let curveP, curveT, tmpCam;
  function buildRig() {
    curveP = new THREE.CatmullRomCurve3(CAM.map(c => new THREE.Vector3(c.p[0], c.p[1], c.p[2])), false, 'catmullrom', .42);
    curveT = new THREE.CatmullRomCurve3(CAM.map(c => new THREE.Vector3(c.t[0], c.t[1], c.t[2])), false, 'catmullrom', .42);
    tmpCam = new THREE.PerspectiveCamera(CAM[0].fov, vpW() / vpH(), .35, 220);
    camera.layers.enable(1);
    camera.layers.enable(2);
  }
  const _p = new THREE.Vector3(), _t = new THREE.Vector3(), _d = new THREE.Vector3();
  /* Every waypoint is composed for a wide frame. On a tall one the same
   numbers crop the gate in half, so the rig steps back along its own view
   axis and opens up a little instead of letting the sides fall away. */
  function aspectFix() {
    return clamp((1.62 - vpW() / vpH()) / 1.05, 0, 1);
  }
  function fitAspect(p, t, fov) {
    const nf = aspectFix();
    if (nf <= 0) return fov;
    _d.subVectors(p, t).normalize();
    p.addScaledVector(_d, nf * 8.2);
    p.y += nf * 1.1;
    return fov * (1 + nf * .40);
  }
  function applyCamera() {
    const N = CAM.length - 1;
    const u = clamp(RIG.smooth / N, 0, 1);
    curveP.getPoint(u, _p);
    curveT.getPoint(u, _t);
    const i = clamp(Math.floor(RIG.smooth), 0, N - 1), f = clamp(RIG.smooth - i, 0, 1);
    let fov = lerp(CAM[i].fov, CAM[i + 1].fov, f);
    fov = fitAspect(_p, _t, fov);
    /* the opening dolly: a long lens easing in from further back */
    const io = 1 - RIG.intro;
    _p.z += io * 5.6;
    _p.y += io * 0.65;
    fov += io * 8;
    /* parallax — a hand-held drift, never enough to break the frame */
    const par = 1 - smooth(0, 1.6, RIG.smooth) * .55;
    _p.x += RIG.mx * 0.62 * par;
    _p.y += RIG.my * 0.34 * par;
    _t.x -= RIG.mx * 0.20 * par;
    _t.y -= RIG.my * 0.12 * par;
    camera.position.copy(_p);
    camera.lookAt(_t);
    if (Math.abs(camera.fov - fov) > 1e-4) {
      camera.fov = fov;
      camera.updateProjectionMatrix();
    }
  }

  /* ============================================== 9 · scroll ↔ chapters */
  const SECS = $$('[data-cam]');
  let anchors = [], maxScroll = 1, activeSec = 0;
  function measure() {
    maxScroll = Math.max(1, document.documentElement.scrollHeight - vpH());
    anchors = SECS.map((el, i) => {
      if (i === 0) return 0;
      if (i === SECS.length - 1) return maxScroll;
      return clamp(el.offsetTop + root.getBoundingClientRect().top + scrollY + el.offsetHeight * .5 - vpH() * .5, 0, maxScroll);
    });
    for (let i = 1; i < anchors.length; i++) anchors[i] = Math.max(anchors[i], anchors[i - 1] + 1);
  }
  function progressFor(y) {
    if (y <= anchors[0]) return 0;
    for (let i = 0; i < anchors.length - 1; i++)
    if (y <= anchors[i + 1]) return i + (y - anchors[i]) / (anchors[i + 1] - anchors[i]);
    return anchors.length - 1;
  }


  function wireReveals() {
    splitHeadingWords();
    const groups = new Map();
    const items = $$('[data-rv], .mask-line, .word-reveal');
    items.forEach(el => {
      const key = el.parentElement;
      const arr = groups.get(key) || [];
      arr.push(el);
      groups.set(key, arr);
    });
    groups.forEach(arr => arr.forEach((el, i) => el.dataset.rvd = i * 85));
    const io = new IntersectionObserver(es => {
      es.forEach(e => {
        if (!e.isIntersecting) return;
        io.unobserve(e.target);
        const d = parseFloat(e.target.dataset.rvd || 0);
        later(() => e.target.classList.add('rv-in'), REDUCE ? 0 : d);
      });
    }, { rootMargin: '0px 0px -10% 0px', threshold: .04 });
    items.forEach(el => io.observe(el));
    observers.push(io);
  }

  /* Word-level masks let every display heading arrive at a human reading pace.
   The original text remains the accessible label, while the visual words are
   explicitly presentational. The existing section observer still controls
   when each heading starts. */
  function splitHeadingWords() {
    if (REDUCE) return;
    $$('h1.display, h2.display').forEach(heading => {
      const lines = heading.querySelectorAll('.mask-line');
      const targets = lines.length ? [].slice.call(lines) : [heading];
      targets.forEach(target => {
        if (target.dataset.wordReady === 'true') return;
        const phrase = target.innerText.replace(/\s+/g, ' ').trim();
        if (!phrase) return;
        target.dataset.wordReady = 'true';
        target.classList.add('word-reveal');
        target.setAttribute('aria-label', phrase);
        target.textContent = '';
        phrase.split(' ').forEach((word, i) => {
          if (i) target.appendChild(document.createTextNode(' '));
          const mask = document.createElement('span');
          const inner = document.createElement('span');
          mask.className = 'word-mask';
          mask.setAttribute('aria-hidden', 'true');
          inner.className = 'word';
          inner.textContent = word;
          inner.style.setProperty('--word-delay', (i * 72) + 'ms');
          mask.appendChild(inner);
          target.appendChild(mask);
        });
      });
    });
  }



  function cvs(w, h) {
    const c = document.createElement('canvas');
    c.width = w;
    c.height = h;
    return c;
  }
  const WORLD = {materials:[], animated:[], textures:[]};
  function texture(c) {
    const t = new THREE.CanvasTexture(c);
    t.encoding = THREE.sRGBEncoding;
    WORLD.textures.push(t);
    return t;
  }
  function glowTexture() {
    const c = cvs(128, 128), x = c.getContext('2d'), g = x.createRadialGradient(64, 64, 0, 64, 64, 64);
    g.addColorStop(0, 'rgba(216,186,112,1)');
    g.addColorStop(.28, 'rgba(198,167,90,.32)');
    g.addColorStop(.62, 'rgba(198,167,90,.07)');
    g.addColorStop(1, 'rgba(198,167,90,0)');
    x.fillStyle = g;
    x.fillRect(0, 0, 128, 128);
    return texture(c);
  }
  function label(text, color = '#c8b77f') {
    const c = cvs(512, 128), x = c.getContext('2d');
    x.font = '500 40px sans-serif';
    x.textAlign = 'center';
    x.fillStyle = color;
    x.fillText(text, 256, 80);
    const m = new THREE.SpriteMaterial({map:texture(c), transparent:true, opacity:.8, depthWrite:false});
    const sprite = new THREE.Sprite(m);
    sprite.scale.set(5.6, 1.4, 1);
    return sprite;
  }
  function buildFinance() {
    scene.add(new THREE.HemisphereLight(0xe0cf9b, 0x111210, 1));
    const key = new THREE.DirectionalLight(0xd8ba70, 1.5);
    key.position.set(12, 15, 4);
    scene.add(key);
    const grid = new THREE.GridHelper(110, 55, 0x625b42, 0x292c27);
    grid.position.set(0, -1, -20);
    grid.material.transparent = true;
    grid.material.opacity = .45;
    scene.add(grid);
    const sphere = new THREE.Group();
    sphere.position.set(5.5, 7.8, -18);
    scene.add(sphere);
    const core = new THREE.Mesh(new THREE.IcosahedronGeometry(3.25, LOW?1:2), new THREE.MeshBasicMaterial({color:0xc6a75a, wireframe:true, transparent:true, opacity:.24}));
    sphere.add(core);
    for (let i = 0;i<3;i++) {
      const ring = new THREE.Mesh(new THREE.TorusGeometry(4.05+i*.36, .012, 6, LOW?70:120), new THREE.MeshBasicMaterial({color:i === 2?0x6fa37c:0xc6a75a, transparent:true, opacity:.65}));
      ring.rotation.set(.5+i*.65, .4+i*.7, i*.6);
      sphere.add(ring);
    }
    const name = label('FINBERT / AI');
    name.position.set(0, 0, 0);
    sphere.add(name);
    WORLD.animated.push({object:sphere, kind:'sphere', base:sphere.position.clone()});
    const rnd = mulberry32(66), colors = [0x6fa37c, 0x8c9188, 0xc96f63];
    for (let row = 0;row<3;row++) {
      const pts = [];
      for (let i = 0;i<38;i++) {
        const h = 1+rnd()*3.8+i*.045, x = -14+i*.76, z = -9-row*9;
        pts.push(new THREE.Vector3(x, h+row*.55, z));
        if (i%2 === 0) {
          const up = rnd()>.3, color = up?0x6fa37c:0xc96f63;
          const bar = new THREE.Mesh(new THREE.BoxGeometry(.18, .5+rnd()*1.5, .18), new THREE.MeshBasicMaterial({color, transparent:true, opacity:.45}));
          bar.position.set(x, h, z);
          scene.add(bar);
        }
      }
      const curve = new THREE.CatmullRomCurve3(pts, false, 'catmullrom', .42);
      const path = new THREE.Mesh(new THREE.TubeGeometry(curve, LOW?90:180, .018, 4, false), new THREE.MeshBasicMaterial({color:colors[row], transparent:true, opacity:.7}));
      scene.add(path);
    }
    ['AAPL', 'MSFT', 'NVDA', 'AMZN', 'GOOGL', 'TSLA'].forEach((ticker, i) => {
      const node = label(ticker);
      node.position.set((i%2 === 0?-1:1)*(8+i*.6), 4+i*.65, -8-i*5);
      scene.add(node);
      WORLD.animated.push({object:node, kind:'label', base:node.position.clone(), phase:i});
    });
    ['NEWS', 'ANALYSIS', 'SENTIMENT', 'CONTEXT'].forEach((word, i) => {
      const n = label(word, '#d8d2c1');
      n.position.set(-8+i*5.2, 9, -33);
      scene.add(n);
      const ring = new THREE.Mesh(new THREE.TorusGeometry(1.8, .018, 6, 70), new THREE.MeshBasicMaterial({color:0x9b8957, transparent:true, opacity:.4}));
      ring.position.copy(n.position);
      scene.add(ring);
    });
    const N = LOW?80:180, pos = new Float32Array(N*3), seed = new Float32Array(N);
    for (let i = 0;i<N;i++) {
      pos[i*3] = (rnd()-.5)*30;
      pos[i*3+1] = rnd()*11;
      pos[i*3+2] = -40+rnd()*48;
      seed[i] = rnd();
    }
    const geom = new THREE.BufferGeometry();
    geom.setAttribute('position', new THREE.BufferAttribute(pos, 3));
    geom.setAttribute('aSeed', new THREE.BufferAttribute(seed, 1));
    // Kage atmosphere shader; finance palette and reduced point count only.
  const points = new THREE.Points(geom, new THREE.ShaderMaterial({
    uniforms:{uT:{value:0}, uTex:{value:glowTexture()}, uSize:{value:vpH()*.5}}, transparent:true, blending:THREE.AdditiveBlending, depthWrite:false,
    vertexShader:'attribute float aSeed; uniform float uT; uniform float uSize; varying float vA; void main(){ vec3 p=position; p.y = mod(p.y + uT*(0.14+aSeed*0.28), 11.5); p.x += sin(uT*0.36 + aSeed*22.0)*0.85; p.z += cos(uT*0.29 + aSeed*17.0)*0.7; vec4 mv = modelViewMatrix * vec4(p,1.0); vA = (0.25+aSeed*0.75) * smoothstep(11.5,7.0,p.y) * smoothstep(0.0,1.4,p.y); gl_PointSize = uSize*(0.010+aSeed*0.020)/max(-mv.z,0.6); gl_Position = projectionMatrix * mv; }',
    fragmentShader:'uniform sampler2D uTex; varying float vA; void main(){ vec4 t=texture2D(uTex, gl_PointCoord); gl_FragColor = vec4(t.rgb*vec3(0.42,0.9,1.6), t.a*vA*0.55); }'
    }));
    points.frustumCulled = false;
    scene.add(points);
    WORLD.points = points;
  }
  function initGL() {
    renderer = new THREE.WebGLRenderer({canvas, antialias:!WANT_POST, alpha:false, powerPreference:'low-power'});
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, DPR_CAP));
    renderer.setSize(vpW(), vpH(), true);
    renderer.outputEncoding = WANT_POST?THREE.LinearEncoding:THREE.sRGBEncoding;
    renderer.toneMapping = WANT_POST?THREE.NoToneMapping:THREE.ACESFilmicToneMapping;
    renderer.setClearColor(0x111210, 1);
    renderer.autoClear = false;
    scene = new THREE.Scene();
    scene.background = new THREE.Color(0x111210);
    scene.fog = new THREE.FogExp2(0x111210, .0168);
    camera = new THREE.PerspectiveCamera(36, vpW()/vpH(), .35, 220);
    scene.add(camera);
    buildRig();
    buildFinance();
    initPost();
    resize();
  }
  function resize() {
    measure();
    if (!renderer)return;
    const w = vpW(), h = vpH();
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, DPR_CAP)*PERF.scale);
    renderer.setSize(w, h, true);
    camera.aspect = w/h;
    camera.updateProjectionMatrix();
    if (WANT_POST && POST.scene) {
      const pw = canvas.width, ph = canvas.height;
      POST.scene.setSize(pw, ph);
      POST.comp.uniforms.uRes.value.set(pw, ph);
      let lw = Math.max(2, pw>>1), lh = Math.max(2, ph>>1);
      POST.levels.forEach(L => {
        L.a.setSize(lw, lh);
        L.b.setSize(lw, lh);
        L.w = lw;
        L.h = lh;
        lw = Math.max(2, lw>>1);
        lh = Math.max(2, lh>>1);
      });
    }
    WORLD.points.material.uniforms.uSize.value = h*renderer.getPixelRatio()*.5;
  }
  function update(dt) {
    WORLD.points.material.uniforms.uT.value = clock;
    WORLD.animated.forEach(item => {
      if (item.kind === 'sphere') {
        item.object.rotation.y = clock*.045;
        item.object.position.y = item.base.y+Math.sin(clock*.34)*.14;
      }
      else item.object.position.y = item.base.y+Math.sin(clock*.36+item.phase)*.15;
    });
  }
  function render() {
    renderer.setRenderTarget(WANT_POST?POST.scene:null);
    renderer.clear(true, true, false);
    renderer.render(scene, camera);
    renderer.setRenderTarget(null);
    if (WANT_POST) {
      POST.comp.uniforms.uT.value = clock;
      POST.comp.uniforms.uFade.value = REDUCE?1:sat((performance.now()-introAt)/700);
      renderPost();
    }
  }
  function frame(now) {
    raf = 0;
    if (!running || disposed)return;
    const raw = (now-tPrev)/1000 || 0, dt = Math.min(raw, .05);
    tPrev = now;
    if (!REDUCE)clock += dt;
    if (!REDUCE && clock>2.2) {
      PERF.acc += raw;
      PERF.n++;
      if (PERF.n >= 40 || PERF.acc>.9) {
        const avg = PERF.acc/PERF.n;
        PERF.acc = 0;
        PERF.n = 0;
        if (avg>.023 && PERF.scale>.55) {
          PERF.scale = Math.max(.55, PERF.scale*(avg>.05?.64:.85));
          resize();
        } else if (avg<.0138 && PERF.scale<1) {
          PERF.scale = Math.min(1, PERF.scale+.08);
          resize();
        }
      }
    }
    RIG.prog = progressFor(scrollY);
    RIG.smooth = REDUCE?RIG.prog:damp(RIG.smooth, RIG.prog, 5.2, dt);
    RIG.mx = REDUCE?0:damp(RIG.mx, RIG.tmx, 2.6, dt);
    RIG.my = REDUCE?0:damp(RIG.my, RIG.tmy, 2.6, dt);
    RIG.intro = REDUCE?1:sat((now-introAt)/2400);
    applyCamera();
    update(dt);
    render();
    if (!REDUCE)raf = requestAnimationFrame(frame);
  }
  function wake() {
    if (!renderer || disposed || document.hidden)return;
    running = true;
    if (!raf) {
      tPrev = performance.now();
      raf = requestAnimationFrame(frame);
    }
  }
  function wirePage() {
    root.classList.add('motion-ready');
    wireReveals();
    measure();
    const rail = $('.market-rail'), names = ['Market intelligence', 'Discover companies', 'News sentiment', 'FinBERT analysis', 'Historical context', 'Explore MarketSense'];
    SECS.forEach((section, i) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.title = names[i];
      b.setAttribute('aria-label', names[i]);
      b.innerHTML = '<i></i>';
      on(b, 'click', () => section.scrollIntoView({behavior:REDUCE?'auto':'smooth', block:'start'}));
      rail.appendChild(b);
    });
    const dots = [...rail.children];
    const scroll = () => {
      const n = Math.round(progressFor(scrollY));
      dots.forEach((b, i) => {
        b.classList.toggle('on', i === n);
        if (i === n)b.setAttribute('aria-current', 'step');
        else b.removeAttribute('aria-current');
      });
      if (REDUCE)wake();
    };
    on(window, 'scroll', scroll, {passive:true});
    scroll();
    on(window, 'resize', () => {
      resize();
      wake();
    }, {passive:true});
    if (!COARSE)on(window, 'pointermove', e => {
      if (REDUCE)return;
      RIG.tmx = e.clientX/vpW()*2-1;
      RIG.tmy = -(e.clientY/vpH()*2-1);
    }, {passive:true});
    on(document, 'visibilitychange', () => {
      if (document.hidden) {
        running = false;
        cancelAnimationFrame(raf);
        raf = 0;
      } else wake();
    });
    on(media, 'change', () => {
      REDUCE = media.matches;
      if (REDUCE) {
        RIG.mx = RIG.my = RIG.tmx = RIG.tmy = 0;
        $$('[data-rv],.word-reveal').forEach(el => el.classList.add('rv-in'));
      }wake();
    });
    document.fonts?.ready.then(() => {
      if (!disposed) {
        measure();
        wake();
      }
    });
    const observer = new ResizeObserver(() => measure());
    observer.observe(root);
    observers.push(observer);
  }
  function cleanup() {
    if (disposed)return;
    disposed = true;
    running = false;
    cancelAnimationFrame(raf);
    abort.abort();
    timers.forEach(clearTimeout);
    observers.forEach(o => o.disconnect());
    const geometries = new Set(), materials = new Set();
    scene?.traverse(o => {
      if (o.geometry)geometries.add(o.geometry);
      if (o.material)(Array.isArray(o.material)?o.material:[o.material]).forEach(m => materials.add(m));
    });
    geometries.forEach(g => g.dispose());
    materials.forEach(m => m.dispose());
    WORLD.textures.forEach(t => t.dispose());
    POST.scene?.dispose();
    POST.levels.forEach(L => {
      L.a.dispose();
      L.b.dispose();
    });
    ['up', 'bright', 'blur', 'comp'].forEach(k => POST[k]?.dispose());
    POST.quad?.geometry.dispose();
    renderer?.dispose();
  }
  function fallback() {
    root.classList.remove('is-webgl');
    $$('[data-rv],.word-reveal').forEach(el => el.classList.add('rv-in'));
    root.dataset.sceneState = 'fallback';
  }
  function start() {
    if (disposed)return;
    try {
      initGL();
      introAt = performance.now();
      root.classList.add('is-webgl');
      root.dataset.sceneState = 'ready';
      wake();
    }
    catch (error) {
      fallback();
      renderer?.dispose();
    }
  }
  function boot() {
    wirePage();
    on(window, 'pagehide', e => {
      if (e.persisted) {
        running = false;
        cancelAnimationFrame(raf);
        raf = 0;
      } else cleanup();
    });
    on(window, 'pageshow', () => wake());
    start();
  }
  if (document.readyState === 'loading')document.addEventListener('DOMContentLoaded', boot, {once:true});
  else boot();
})();
