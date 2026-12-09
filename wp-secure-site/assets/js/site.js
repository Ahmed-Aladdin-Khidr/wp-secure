(function () {
  var top = document.querySelector('.wps-top');
  if (top) {
    window.addEventListener('scroll', function () { top.classList.toggle('show', window.scrollY > 600); }, { passive: true });
    top.addEventListener('click', function () {
      var r = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (!r) { top.classList.add('fly'); setTimeout(function () { top.classList.remove('fly', 'show'); }, 850); }
      window.scrollTo({ top: 0, behavior: r ? 'auto' : 'smooth' });
    });
  }
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  // sparkle burst on any form submit
  if (!reduce) document.addEventListener('submit', function (e) {
    var b = e.target.querySelector('[type=submit],button'); if (!b) return; var r = b.getBoundingClientRect();
    for (var i = 0; i < 12; i++) { var s = document.createElement('i'); s.className = 'wps-spark'; var a = Math.random() * 6.28, d = 20 + Math.random() * 40;
      s.style.left = r.left + r.width / 2 + 'px'; s.style.top = r.top + r.height / 2 + 'px'; s.style.setProperty('--dx', Math.cos(a) * d + 'px'); s.style.setProperty('--dy', Math.sin(a) * d + 'px'); document.body.appendChild(s); setTimeout(s.remove.bind(s), 700); }
  }, true);
  if (reduce) return;
  var fine = window.matchMedia('(pointer: fine)').matches;
  // 3D carpet tilt (rAF, pointer events, fine pointers only)
  if (fine) document.querySelectorAll('.wps-plans>.wps-card,.wp-block-post-template .wps-card').forEach(function (c) {
    var raf = 0, ev = null;
    function apply() { raf = 0; var r = c.getBoundingClientRect(), x = (ev.clientX - r.left) / r.width - 0.5, y = (ev.clientY - r.top) / r.height - 0.5;
      c.style.setProperty('--ry', (x * 16).toFixed(2) + 'deg'); c.style.setProperty('--rx', (-y * 16).toFixed(2) + 'deg');
      c.style.setProperty('--mx', (x + 0.5) * 100 + '%'); c.style.setProperty('--my', (y + 0.5) * 100 + '%'); }
    c.addEventListener('pointermove', function (e) { if (e.pointerType !== 'mouse') return; ev = e; if (!raf) raf = requestAnimationFrame(apply); });
    c.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') c.classList.add('is-lift'); });
    c.addEventListener('pointerleave', function () { c.classList.remove('is-lift'); c.style.setProperty('--rx', '0deg'); c.style.setProperty('--ry', '0deg'); });
  });
  // hero parallax
  var hero = document.querySelector('.wps-hero'), art = document.querySelector('.wps-art');
  if (hero && art && fine) hero.addEventListener('mousemove', function (e) {
    var r = hero.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - 0.5, y = (e.clientY - r.top) / r.height - 0.5;
    art.style.setProperty('--px', x.toFixed(3)); art.style.setProperty('--py', y.toFixed(3));
  });
  // sparkle burst + lamp-rub glow on CTAs
  if (fine) document.querySelectorAll('.wp-block-button__link,.wps-btn,.wps-row button,.wps-go').forEach(function (b) {
    b.addEventListener('mousemove', function (e) { var r = b.getBoundingClientRect(); b.style.setProperty('--bx', (e.clientX - r.left) + 'px'); b.style.setProperty('--by', (e.clientY - r.top) + 'px'); });
    b.addEventListener('mouseenter', function (e) {
      for (var i = 0; i < 8; i++) { var s = document.createElement('i'); s.className = 'wps-spark'; var a = Math.random() * 6.28, d = 18 + Math.random() * 26;
        s.style.left = e.clientX + 'px'; s.style.top = e.clientY + 'px'; s.style.setProperty('--dx', Math.cos(a) * d + 'px'); s.style.setProperty('--dy', Math.sin(a) * d + 'px');
        document.body.appendChild(s); setTimeout(s.remove.bind(s), 700); }
    });
  });
  // cursor sparkle trail (rAF, 6 pooled dots, off in form fields)
  if (fine) {
    var dots = [], N = 6, pts = [], mx = -50, my = -50, inField = false, last = 0;
    for (var i = 0; i < N; i++) { var d = document.createElement('i'); d.className = 'wps-trail'; document.body.appendChild(d); dots.push(d); pts.push({ x: -50, y: -50 }); }
    document.addEventListener('mousemove', function (e) { mx = e.clientX; my = e.clientY; last = performance.now(); inField = !!(e.target.closest && e.target.closest('input,textarea,select')); }, { passive: true });
    (function loop() {
      var idle = performance.now() - last > 400 || inField;
      pts[0].x += (mx - pts[0].x) * 0.45; pts[0].y += (my - pts[0].y) * 0.45;
      for (var k = 1; k < N; k++) { pts[k].x += (pts[k - 1].x - pts[k].x) * 0.45; pts[k].y += (pts[k - 1].y - pts[k].y) * 0.45; }
      for (var j = 0; j < N; j++) { dots[j].style.transform = 'translate(' + (pts[j].x + 8) + 'px,' + (pts[j].y + 10) + 'px) scale(' + (1 - j / N) + ')'; dots[j].style.opacity = idle ? 0 : (0.8 - j * 0.12); }
      requestAnimationFrame(loop);
    })();
  }
  // header shadow on scroll
  var h = document.querySelector('.wps-header');
  if (h) window.addEventListener('scroll', function () { h.classList.toggle('is-scrolled', window.scrollY > 8); }, { passive: true });
})();
