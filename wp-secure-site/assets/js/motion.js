/* Aladdin Secure motion module: magical entrances + Ask-the-Genie FAQ. Transform/opacity only. */
(function () {
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  window.addEventListener('load', function () { setTimeout(function () { document.documentElement.classList.add('wps-ready'); }, 1200); });
  var groups = [
    ['.wps-hero .wps-kicker,.wps-hero .wps-lead,.wps-hero .wps-scan,.wps-hero .wps-trust,.wps-chip', 'summon'],
    ['.wps-arch-top:not(.has-mist-background-color) .wps-plans>.wps-card:not(.wps-plan)', 'carpet'],
    ['.wps-step', 'carpet'],
    ['.wps-plan', 'descend'],
    ['.wp-block-post-template .wps-card,.wps-contact,.wps-signup,.wps-scroll', 'carpet'],
    ['.wps-sec-title,.wps-faq details,.wps-cta-band,.wps-genie-search', 'smoke'],
    ['.wps-gauge,.wps-progress', 'puff'],
    ['.wps-lanterns .l', 'light']
  ];
  if (!reduce && 'IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (!e.isIntersecting) return; e.target.classList.add('m-in'); io.unobserve(e.target); });
    }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
    groups.forEach(function (g) {
      document.querySelectorAll(g[0]).forEach(function (el, i) {
        if (el.dataset.m) return; el.dataset.m = g[1]; el.style.setProperty('--d', (i % 6) * 110 + 'ms'); io.observe(el);
      });
    });
    document.querySelectorAll('[data-m]:not(.m-in)').forEach(function (el) {
      if (!el.style.getPropertyValue('--d')) { var sib = el.parentElement ? [].indexOf.call(el.parentElement.querySelectorAll(':scope>[data-m]'), el) : 0; el.style.setProperty('--d', Math.max(0, sib) * 90 + 'ms'); }
      io.observe(el);
    });
  }
  // Ask the Genie FAQ
  document.querySelectorAll('.wps-faq details').forEach(function (d) {
    var s = d.querySelector('summary');
    s.addEventListener('click', function (e) {
      if (reduce) return;
      if (d.open) { e.preventDefault(); d.classList.add('closing'); setTimeout(function () { d.classList.remove('closing'); d.open = false; }, 420); }
      else { d.classList.remove('opened'); requestAnimationFrame(function () { d.classList.add('opened'); }); }
    });
  });
  var q = document.querySelector('.wps-genie-search input');
  if (q) q.addEventListener('input', function () {
    var v = q.value.trim().toLowerCase(), n = 0;
    document.querySelectorAll('.wps-faq details').forEach(function (d) {
      var hit = !v || d.textContent.toLowerCase().indexOf(v) > -1; d.hidden = !hit; if (hit) { n++; d.classList.remove('wish'); void d.offsetWidth; d.classList.add('wish'); }
    });
    var o = document.querySelector('.wps-genie-count'); if (o) o.textContent = v ? n + ' wish' + (n === 1 ? '' : 'es') + ' found' : '';
  });
})();
