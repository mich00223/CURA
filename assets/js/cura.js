(function () {
  var base = document.body.dataset.base || '';
  var $ = function (s, r) { return (r || document).querySelector(s); };

  // Mobile sidebar
  var mb = $('#menuBtn'), sc = $('#scrim');
  if (mb) mb.addEventListener('click', function () { document.body.classList.toggle('nav-open'); });
  if (sc) sc.addEventListener('click', function () { document.body.classList.remove('nav-open'); });

  // Confirm dialogs: <form data-confirm="Are you sure?">
  document.addEventListener('submit', function (e) {
    var m = e.target.getAttribute && e.target.getAttribute('data-confirm');
    if (m && !window.confirm(m)) e.preventDefault();
  });

  // Appointment slot loader (book + reschedule pages)
  var svc = $('#service'), dt = $('#date'), box = $('#slots');
  function loadSlots() {
    if (!box || !svc || !dt || !svc.value || !dt.value) return;
    box.innerHTML = '<span class="muted">Loading available times…</span>';
    fetch(base + '/api/slots.php?service=' + encodeURIComponent(svc.value) + '&date=' + encodeURIComponent(dt.value), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.slots || !d.slots.length) { box.innerHTML = '<span class="muted">' + (d.message || 'No available times on this date. Please choose another date.') + '</span>'; return; }
        box.innerHTML = '';
        d.slots.forEach(function (s) {
          var l = document.createElement('label');
          l.className = 'slot' + (s.left < 1 ? ' full' : '');
          l.innerHTML = '<input type="radio" name="time" value="' + s.time + '" required' + (s.left < 1 ? ' disabled' : '') + '><span>' + s.label + '<small>' + (s.left < 1 ? 'full' : s.left + ' left') + '</small></span>';
          box.appendChild(l);
        });
      })
      .catch(function () { box.innerHTML = '<span class="muted">Could not load times. Please refresh the page.</span>'; });
  }
  if (svc && dt) { svc.addEventListener('change', loadSlots); dt.addEventListener('change', loadSlots); loadSlots(); }

  // Repeating rows (diagnoses, prescriptions, referrals)
  document.querySelectorAll('[data-repeater]').forEach(function (rep) {
    var tpl = $('template', rep), list = $('.rep-list', rep), add = $('.rep-add', rep);
    if (!tpl || !list || !add) return;
    add.addEventListener('click', function () { list.appendChild(tpl.content.cloneNode(true)); });
    rep.addEventListener('click', function (e) {
      var d = e.target.closest ? e.target.closest('.rep-del') : null;
      if (d) d.closest('.rep-row').remove();
    });
    if (!list.children.length && rep.dataset.min !== '0') add.click();
  });

  // Auto refresh the queue unless someone is typing
  var ar = parseInt(document.body.dataset.autorefresh || '0', 10);
  if (ar) setInterval(function () {
    var a = document.activeElement;
    if (a && /INPUT|TEXTAREA|SELECT/.test(a.tagName)) return;
    if (document.querySelector('details[open]')) return;
    window.location.reload();
  }, ar * 1000);

  // OTP resend countdown
  var cd = $('#cooldown');
  if (cd) {
    var left = parseInt(cd.dataset.left || '0', 10), btn = $('#resendBtn');
    var tick = function () {
      if (left > 0) { cd.textContent = ' (available in ' + left + 's)'; if (btn) btn.disabled = true; left--; setTimeout(tick, 1000); }
      else { cd.textContent = ''; if (btn) btn.disabled = false; }
    };
    tick();
  }

  // Auto-calc BMI preview on the vitals form
  var w = $('#weight'), h = $('#height'), b = $('#bmiPreview');
  function bmi() {
    if (!w || !h || !b) return;
    var wv = parseFloat(w.value), hv = parseFloat(h.value);
    b.textContent = (wv > 0 && hv > 0) ? (wv / Math.pow(hv / 100, 2)).toFixed(1) : '—';
  }
  if (w && h) { w.addEventListener('input', bmi); h.addEventListener('input', bmi); bmi(); }
})();
