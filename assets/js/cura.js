(function () {
  'use strict';
  var base = document.body.dataset.base || '';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.from((r || document).querySelectorAll(s)); };

  // Mobile Sidebar Toggle
  var mb = $('#menuBtn'), sc = $('#scrim');
  if (mb) mb.addEventListener('click', function () { document.body.classList.toggle('nav-open'); });
  if (sc) sc.addEventListener('click', function () { document.body.classList.remove('nav-open'); });

  // Dark Mode Toggle
  var darkToggle = $('#darkModeToggle');
  if (darkToggle) {
    darkToggle.addEventListener('click', function() {
      document.body.classList.toggle('dark-mode');
      localStorage.setItem('cura_theme', document.body.classList.contains('dark-mode') ? 'dark' : 'light');
    });
    if (localStorage.getItem('cura_theme') === 'dark') {
      document.body.classList.add('dark-mode');
    }
  }

  // Double Submit Prevention
  document.addEventListener('submit', function (e) {
    var form = e.target;
    var confirmMsg = form.getAttribute('data-confirm');
    if (confirmMsg && !window.confirm(confirmMsg)) {
      e.preventDefault();
      return;
    }
    var subBtn = form.querySelector('button[type="submit"]');
    if (subBtn && !subBtn.classList.contains('no-disable')) {
      subBtn.disabled = true;
      var origText = subBtn.innerHTML;
      subBtn.innerHTML = 'Saving...';
      setTimeout(function () { subBtn.disabled = false; subBtn.innerHTML = origText; }, 8000);
    }
  });

  // Password Toggle Handler
  document.addEventListener('click', function(e) {
    if (e.target.closest('.pwd-toggle')) {
      var btn = e.target.closest('.pwd-toggle');
      var input = btn.previousElementSibling;
      if (input && input.type === 'password') {
        input.type = 'text';
        btn.innerHTML = '🔒';
      } else if (input) {
        input.type = 'password';
        btn.innerHTML = '👁️';
      }
    }
  });

  // Toast Notification Helper
  window.showToast = function (msg, type) {
    var container = $('#toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toast-container';
      document.body.appendChild(container);
    }
    var toast = document.createElement('div');
    toast.className = 'toast ' + (type || 'info');
    toast.innerHTML = msg;
    container.appendChild(toast);
    setTimeout(function() { toast.classList.add('show'); }, 50);
    setTimeout(function() {
      toast.classList.remove('show');
      setTimeout(function() { toast.remove(); }, 200);
    }, 4000);
  };

  // Auto Slot Selector for Booking Flow
  var svc = $('#service'), dt = $('#date'), box = $('#slots');
  function loadSlots() {
    if (!box || !svc || !dt || !svc.value || !dt.value) return;
    box.innerHTML = '<span class="muted">Loading available times...</span>';
    fetch(base + '/api/slots.php?service=' + encodeURIComponent(svc.value) + '&date=' + encodeURIComponent(dt.value), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.slots || !d.slots.length) {
          box.innerHTML = '<span class="muted">' + (d.message || 'No available times on this date.') + '</span>';
          return;
        }
        box.innerHTML = '';
        d.slots.forEach(function (s) {
          var l = document.createElement('label');
          l.className = 'slot' + (s.left < 1 ? ' disabled' : '');
          l.innerHTML = '<input type="radio" name="time_slot" value="' + s.time + '" ' + (s.left < 1 ? 'disabled' : '') + '><span>' + s.time + '</span>';
          box.appendChild(l);
        });
      })
      .catch(function() { box.innerHTML = '<span class="muted">Error fetching slots.</span>'; });
  }

  if (svc && dt) {
    svc.addEventListener('change', loadSlots);
    dt.addEventListener('change', loadSlots);
  }
})();