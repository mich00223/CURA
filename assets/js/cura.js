(function () {
  'use strict';
  var base = document.body.dataset.base || '';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.from((r || document).querySelectorAll(s)); };
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Mobile Sidebar Toggle
  var mb = $('#menuBtn'), sc = $('#scrim');
  function closeMobileNav(returnFocus) {
    document.body.classList.remove('nav-open');
    if (mb) {
      mb.setAttribute('aria-expanded', 'false');
      if (returnFocus) mb.focus();
    }
  }
  if (mb) mb.addEventListener('click', function () {
    var isOpen = document.body.classList.toggle('nav-open');
    mb.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
  });
  if (sc) sc.addEventListener('click', function () { closeMobileNav(false); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && document.body.classList.contains('nav-open')) closeMobileNav(true);
  });

  // Optional light palette; the cinematic dark palette is the default.
  var darkToggle = $('#darkModeToggle');
  if (darkToggle) {
    var savedTheme = localStorage.getItem('cura_theme');
    var initialTheme = savedTheme || (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark');
    document.documentElement.dataset.theme = initialTheme;
    document.body.classList.toggle('light-mode', initialTheme === 'light');
    function syncThemeButton() {
      var isLight = document.documentElement.dataset.theme === 'light';
      darkToggle.setAttribute('aria-pressed', isLight ? 'true' : 'false');
      darkToggle.setAttribute('aria-label', isLight ? 'Switch to dark theme' : 'Switch to light theme');
      darkToggle.setAttribute('title', isLight ? 'Switch to dark theme' : 'Switch to light theme');
      darkToggle.innerHTML = isLight ? '<svg class="ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13z"/></svg>' : '<svg class="ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>';
    }
    syncThemeButton();
    darkToggle.addEventListener('click', function () {
      var isLight = document.documentElement.dataset.theme !== 'light';
      document.documentElement.dataset.theme = isLight ? 'light' : 'dark';
      document.body.classList.toggle('light-mode', isLight);
      localStorage.setItem('cura_theme', isLight ? 'light' : 'dark');
      syncThemeButton();
    });
  }

  // Keep the compact desktop sidebar preference across page loads.
  var sidebarToggle = $('#sidebarCollapseBtn');
  if (sidebarToggle) {
    if (localStorage.getItem('cura_sidebar_collapsed') === '1') document.body.classList.add('sidebar-collapsed');
    function syncSidebarButton() {
      var collapsed = document.body.classList.contains('sidebar-collapsed');
      sidebarToggle.setAttribute('aria-pressed', collapsed ? 'true' : 'false');
      sidebarToggle.setAttribute('aria-label', collapsed ? 'Expand navigation' : 'Collapse navigation');
      sidebarToggle.setAttribute('title', collapsed ? 'Expand navigation' : 'Collapse navigation');
    }
    syncSidebarButton();
    sidebarToggle.addEventListener('click', function () {
      var collapsed = document.body.classList.toggle('sidebar-collapsed');
      localStorage.setItem('cura_sidebar_collapsed', collapsed ? '1' : '0');
      syncSidebarButton();
    });
  }

  // Translate the shared navigation and account controls using the selected locale.
  var locale = $('#languageToggle');
  var localeLabels = {
    fil: {
      'Workspace': 'Pangunahing Menu', 'Appointments & queue': 'Appointment at Pila', 'Patient care': 'Pangangalaga', 'Inventory & reports': 'Imbentaryo at Ulat', 'Administration': 'Pamamahala', 'Account': 'Account', 'Patient portal': 'Portal ng Pasyente',
      'Dashboard': 'Dashboard', 'Appointments': 'Mga Appointment', 'Book for a Patient': 'Mag-book para sa Pasyente', 'Patient Queue': 'Pila ng Pasyente', 'Walk-in Patients': 'Walk-in na Pasyente', 'Patients': 'Mga Pasyente', 'Vital Signs': 'Vital Signs', 'Consultations': 'Konsultasyon', 'Inventory': 'Imbentaryo', 'Dispensing': 'Pamimigay ng Gamot', 'Reports': 'Mga Ulat', 'Services & Schedules': 'Serbisyo at Iskedyul', 'User Accounts': 'Mga User Account', 'Audit Logs': 'Audit Logs', 'Settings': 'Mga Setting', 'Notifications': 'Mga Abiso', 'My Profile': 'Aking Profile', 'Book Appointment': 'Mag-book ng Appointment', 'My Appointments': 'Aking Mga Appointment', 'My Health Records': 'Aking Health Records', 'Log out': 'Mag-log out', 'Profile': 'Profile', 'Search patients...': 'Maghanap ng pasyente...'
    },
    ceb: {
      'Workspace': 'Pangunang Menu', 'Appointments & queue': 'Appointment ug Linya', 'Patient care': 'Pag-atiman sa Pasyente', 'Inventory & reports': 'Imbentaryo ug Report', 'Administration': 'Pagdumala', 'Account': 'Account', 'Patient portal': 'Portal sa Pasyente',
      'Dashboard': 'Dashboard', 'Appointments': 'Mga Appointment', 'Book for a Patient': 'I-book para sa Pasyente', 'Patient Queue': 'Linya sa Pasyente', 'Walk-in Patients': 'Walk-in nga Pasyente', 'Patients': 'Mga Pasyente', 'Vital Signs': 'Vital Signs', 'Consultations': 'Konsultasyon', 'Inventory': 'Imbentaryo', 'Dispensing': 'Paghatag og Tambal', 'Reports': 'Mga Report', 'Services & Schedules': 'Serbisyo ug Iskedyul', 'User Accounts': 'Mga User Account', 'Audit Logs': 'Audit Logs', 'Settings': 'Mga Setting', 'Notifications': 'Mga Pahibalo', 'My Profile': 'Akong Profile', 'Book Appointment': 'Pag-book og Appointment', 'My Appointments': 'Akong mga Appointment', 'My Health Records': 'Akong Health Records', 'Log out': 'Gawas', 'Profile': 'Profile', 'Search patients...': 'Pangitaa ang pasyente...'
    },
    cbk: {
      'Workspace': 'Menu Principal', 'Appointments & queue': 'Citas y Fila', 'Patient care': 'Cuidado del Pasyente', 'Inventory & reports': 'Inventario y Reportes', 'Administration': 'Administracion', 'Account': 'Cuenta', 'Patient portal': 'Portal del Pasyente',
      'Dashboard': 'Dashboard', 'Appointments': 'Mga Cita', 'Book for a Patient': 'Hace Cita para Pasyente', 'Patient Queue': 'Fila del Pasyente', 'Walk-in Patients': 'Walk-in Pasyente', 'Patients': 'Mga Pasyente', 'Vital Signs': 'Vital Signs', 'Consultations': 'Consultas', 'Inventory': 'Inventario', 'Dispensing': 'Distribui Medicina', 'Reports': 'Mga Reportes', 'Services & Schedules': 'Servicios y Horario', 'User Accounts': 'Mga Cuenta', 'Audit Logs': 'Audit Logs', 'Settings': 'Configuracion', 'Notifications': 'Mga Notificacion', 'My Profile': 'Mi Perfil', 'Book Appointment': 'Hace Cita', 'My Appointments': 'Mis Citas', 'My Health Records': 'Mis Health Records', 'Log out': 'Sale', 'Profile': 'Perfil', 'Search patients...': 'Busca Pasyente...'
    }
  };
  function applyLocale(language) {
    if (!locale) return;
    var dictionary = localeLabels[language] || {};
    $$('[data-nav-label]').forEach(function (link) {
      var original = link.getAttribute('data-nav-label') || '';
      var translated = dictionary[original] || original;
      var label = $('span', link);
      if (label) label.textContent = translated;
      link.title = translated;
    });
    $$('.nav-group-label').forEach(function (node) {
      if (!node.dataset.originalLabel) node.dataset.originalLabel = node.textContent.trim();
      node.textContent = dictionary[node.dataset.originalLabel] || node.dataset.originalLabel;
    });
    var pageHeading = $('.topbar h1');
    if (pageHeading) {
      if (!pageHeading.dataset.originalLabel) pageHeading.dataset.originalLabel = pageHeading.textContent.trim();
      pageHeading.textContent = dictionary[pageHeading.dataset.originalLabel] || pageHeading.dataset.originalLabel;
    }
    var patientSearch = $('#topbarPatientSearch');
    if (patientSearch) patientSearch.placeholder = dictionary['Search patients...'] || 'Search patients...';
    locale.value = language;
    document.documentElement.lang = language === 'fil' ? 'fil' : (language === 'ceb' ? 'ceb' : (language === 'cbk' ? 'cbk' : 'en'));
  }
  if (locale) {
    var savedLocale = localStorage.getItem('cura_locale') || 'en';
    applyLocale(savedLocale);
    locale.addEventListener('change', function () {
      localStorage.setItem('cura_locale', locale.value);
      applyLocale(locale.value);
    });
  }

  // Build a keyboard-accessible command palette from links the current role may use.
  var paletteTrigger = $('#commandPaletteOpen');
  if (paletteTrigger) {
    var palette = document.createElement('dialog');
    palette.className = 'command-palette';
    palette.setAttribute('aria-label', 'CURA command palette');
    palette.innerHTML = '<div class="palette-search-wrap"><label class="sr-only" for="paletteSearch">Search pages and actions</label><input id="paletteSearch" type="search" placeholder="Search pages and actions..." autocomplete="off"></div><div class="palette-results" role="listbox" aria-label="Available pages"></div>';
    document.body.appendChild(palette);
    var paletteSearch = $('#paletteSearch', palette);
    var paletteResults = $('.palette-results', palette);
    var selectedIndex = 0;
    function renderPalette() {
      var query = paletteSearch.value.trim().toLocaleLowerCase();
      var seenHrefs = {};
      var links = $$('.sidebar nav a, .quick-actions a, .profile-dropdown a').filter(function (link) {
        var matches = link.href && (link.textContent + ' ' + link.getAttribute('href')).toLocaleLowerCase().indexOf(query) !== -1;
        if (!matches || seenHrefs[link.href]) return false;
        seenHrefs[link.href] = true;
        return true;
      });
      paletteResults.replaceChildren();
      selectedIndex = 0;
      if (!links.length) {
        var empty = document.createElement('p');
        empty.className = 'palette-empty';
        empty.textContent = 'No matching pages or actions.';
        paletteResults.appendChild(empty);
        return;
      }
      links.forEach(function (link, index) {
        var option = document.createElement('a');
        option.className = 'palette-result';
        option.setAttribute('role', 'option');
        option.setAttribute('aria-selected', index === 0 ? 'true' : 'false');
        option.href = link.href;
        var sourceIcon = $('svg', link);
        if (sourceIcon) option.appendChild(sourceIcon.cloneNode(true));
        var label = document.createElement('span');
        label.textContent = link.textContent.trim();
        option.appendChild(label);
        paletteResults.appendChild(option);
      });
    }
    function openPalette() {
      renderPalette();
      if (!palette.open) palette.showModal();
      paletteSearch.focus();
    }
    paletteTrigger.addEventListener('click', openPalette);
    paletteSearch.addEventListener('input', renderPalette);
    palette.addEventListener('click', function (event) {
      if (event.target === palette) palette.close();
    });
    palette.addEventListener('keydown', function (event) {
      var options = $$('.palette-result', paletteResults);
      if (!options.length) return;
      if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        selectedIndex = (selectedIndex + (event.key === 'ArrowDown' ? 1 : options.length - 1)) % options.length;
        options.forEach(function (option, index) { option.setAttribute('aria-selected', index === selectedIndex ? 'true' : 'false'); });
        options[selectedIndex].scrollIntoView({ block: 'nearest' });
      } else if (event.key === 'Enter' && document.activeElement === paletteSearch) {
        event.preventDefault();
        window.location.href = options[selectedIndex].href;
      }
    });
    document.addEventListener('keydown', function (event) {
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        openPalette();
      }
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && palette.open) palette.close();
    });
  }

  // Respect the resident's reduced-motion preference while keeping the page interactive.
  var ambient = $('.cura-atmosphere');
  var cursorFine = window.matchMedia && window.matchMedia('(pointer: fine) and (hover: hover)').matches;
  if (ambient && cursorFine && !reduceMotion) {
    document.addEventListener('pointermove', function (event) {
      var x = (event.clientX / window.innerWidth - .5) * 10;
      var y = (event.clientY / window.innerHeight - .5) * 10;
      $$('.cura-atmosphere > span').forEach(function (shape, index) {
        var depth = (index + 1) * .16;
        shape.style.setProperty('--drift-x', (x * depth).toFixed(1) + 'px');
        shape.style.setProperty('--drift-y', (y * depth).toFixed(1) + 'px');
      });
    }, { passive: true });
  }

  // Cursor trail is limited to fine pointers; native cursors remain on touch devices.
  if (cursorFine && !reduceMotion) {
    var cursorDot = document.createElement('span');
    var cursorRing = document.createElement('span');
    cursorDot.className = 'cura-cursor-dot';
    cursorRing.className = 'cura-cursor-ring';
    cursorDot.setAttribute('aria-hidden', 'true');
    cursorRing.setAttribute('aria-hidden', 'true');
    document.body.appendChild(cursorRing);
    document.body.appendChild(cursorDot);
    var cursorX = -40, cursorY = -40, ringX = -40, ringY = -40, cursorFrame = 0;
    document.addEventListener('pointermove', function (event) {
      cursorX = event.clientX;
      cursorY = event.clientY;
      document.body.classList.add('cursor-ready');
      cursorDot.style.left = cursorX + 'px';
      cursorDot.style.top = cursorY + 'px';
      if (!cursorFrame) cursorFrame = window.requestAnimationFrame(animateCursor);
    }, { passive: true });
    function animateCursor() {
      ringX += (cursorX - ringX) * .18;
      ringY += (cursorY - ringY) * .18;
      cursorRing.style.left = ringX + 'px';
      cursorRing.style.top = ringY + 'px';
      if (Math.abs(cursorX - ringX) < .35 && Math.abs(cursorY - ringY) < .35) {
        ringX = cursorX;
        ringY = cursorY;
        cursorRing.style.left = ringX + 'px';
        cursorRing.style.top = ringY + 'px';
        cursorFrame = 0;
        return;
      }
      cursorFrame = window.requestAnimationFrame(animateCursor);
    }
    document.addEventListener('pointerover', function (event) {
      if (event.target.closest('a, button, summary, input, select, textarea, [role="button"]')) document.body.classList.add('cursor-hover');
    });
    document.addEventListener('pointerout', function (event) {
      if (event.target.closest('a, button, summary, input, select, textarea, [role="button"]')) document.body.classList.remove('cursor-hover');
    });
  }

  // Stagger cards into view and count up visible dashboard metrics.
  var revealSelector = '.dashboard-welcome, .admin-stat, .kpi, .dashboard-widget, .card, .auth-card';
  var revealItems = $$(revealSelector);
  if (revealItems.length && !reduceMotion && 'IntersectionObserver' in window) {
    document.body.classList.add('reveal-ready');
    revealItems.forEach(function (item, index) {
      item.classList.add('reveal-item');
      item.style.transitionDelay = Math.min(index % 8, 7) * 65 + 'ms';
    });
    var revealObserver = new IntersectionObserver(function (entries, observer) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: .08 });
    revealItems.forEach(function (item) { revealObserver.observe(item); });
  }
  if (!reduceMotion) {
    $$('.stat-value, .kval').forEach(function (node) {
      var original = node.textContent.trim();
      var match = original.match(/^([^\d-]*)(-?\d[\d,]*)(.*)$/);
      if (!match) return;
      var target = Number(match[2].replace(/,/g, ''));
      if (!Number.isFinite(target) || target <= 0 || target > 100000000) return;
      var start = 0;
      var startedAt = 0;
      function countFrame(now) {
        if (!startedAt) startedAt = now;
        var progress = Math.min((now - startedAt) / 850, 1);
        var eased = 1 - Math.pow(1 - progress, 3);
        var value = Math.round(start + (target - start) * eased);
        node.textContent = match[1] + value.toLocaleString() + match[3];
        if (progress < 1) window.requestAnimationFrame(countFrame);
      }
      node.textContent = match[1] + '0' + match[3];
      window.requestAnimationFrame(countFrame);
    });
  }

  // Add restrained pointer tilt and a cursor-following glow to glass surfaces.
  if (cursorFine && !reduceMotion) {
    $$('.card, .kpi, .admin-stat, .dashboard-widget, .auth-card, .dashboard-welcome').forEach(function (tile) {
      tile.classList.add('tilt-card');
      tile.addEventListener('pointermove', function (event) {
        var bounds = tile.getBoundingClientRect();
        var nx = (event.clientX - bounds.left) / bounds.width;
        var ny = (event.clientY - bounds.top) / bounds.height;
        tile.style.setProperty('--glow-x', (nx * 100).toFixed(1) + '%');
        tile.style.setProperty('--glow-y', (ny * 100).toFixed(1) + '%');
        tile.style.setProperty('--tilt-x', ((.5 - ny) * 2.2).toFixed(2) + 'deg');
        tile.style.setProperty('--tilt-y', ((nx - .5) * 2.2).toFixed(2) + 'deg');
      });
      tile.addEventListener('pointerleave', function () {
        tile.style.removeProperty('--tilt-x');
        tile.style.removeProperty('--tilt-y');
      });
    });
  }

  // Subtle magnetic movement on primary actions and a short click ripple.
  if (cursorFine && !reduceMotion) {
    $$('.btn, .iconbtn, .sidebar-collapse, .palette-shortcut').forEach(function (button) {
      button.addEventListener('pointermove', function (event) {
        var bounds = button.getBoundingClientRect();
        var dx = (event.clientX - bounds.left - bounds.width / 2) / bounds.width;
        var dy = (event.clientY - bounds.top - bounds.height / 2) / bounds.height;
        button.style.translate = (dx * 4).toFixed(1) + 'px ' + (dy * 4).toFixed(1) + 'px';
      });
      button.addEventListener('pointerleave', function () { button.style.removeProperty('translate'); });
    });
  }
  document.addEventListener('click', function (event) {
    var action = event.target.closest('.btn, .iconbtn, .sidebar-collapse, .palette-shortcut');
    if (!action || reduceMotion) return;
    var bounds = action.getBoundingClientRect();
    var ripple = document.createElement('span');
    ripple.className = 'ripple';
    ripple.setAttribute('aria-hidden', 'true');
    ripple.style.left = (event.clientX ? event.clientX - bounds.left : bounds.width / 2) + 'px';
    ripple.style.top = (event.clientY ? event.clientY - bounds.top : bounds.height / 2) + 'px';
    action.appendChild(ripple);
    window.setTimeout(function () { ripple.remove(); }, 600);
  });

  // Keep OTP resend controls aligned with the server's cooldown value.
  var cooldown = $('#cooldown');
  var resend = $('#resendBtn');
  if (cooldown && resend) {
    var secondsLeft = Math.max(0, parseInt(cooldown.getAttribute('data-left'), 10) || 0);
    function renderCooldown() {
      resend.disabled = secondsLeft > 0;
      cooldown.textContent = secondsLeft > 0 ? 'You can request another code in ' + secondsLeft + 's.' : '';
    }
    renderCooldown();
    if (secondsLeft > 0) {
      var cooldownTimer = window.setInterval(function () {
        secondsLeft -= 1;
        renderCooldown();
        if (secondsLeft <= 0) window.clearInterval(cooldownTimer);
      }, 1000);
    }
  }

  // Keep the profile menu easy to dismiss without changing navigation.
  var profileMenu = $('.profile-menu');
  if (profileMenu) {
    document.addEventListener('click', function (e) {
      if (!profileMenu.contains(e.target)) profileMenu.removeAttribute('open');
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        profileMenu.removeAttribute('open');
        var summary = $('summary', profileMenu);
        if (summary) summary.focus();
      }
    });
  }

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

  var registrationForm = $('#registerForm');
  var middleInitial = registrationForm && $('input[name="middle_initial"]', registrationForm);
  if (middleInitial) middleInitial.addEventListener('input', function () {
    middleInitial.value = middleInitial.value.slice(0, 1).toUpperCase();
  });
  var livingInputs = $$('input[name="living_situation"]');
  function setAreaControls(area, disabled, clearValues) {
    $$('input,select,textarea', area).forEach(function (control) {
      if (clearValues) {
        if (control.type === 'radio' || control.type === 'checkbox') control.checked = false;
        else control.value = '';
        if (control.tagName === 'SELECT') control.dispatchEvent(new Event('change', { bubbles: true }));
      }
      control.disabled = disabled;
      var trigger = control.closest('.form-field');
      trigger = trigger && $('.select-trigger', trigger);
      if (trigger) {
        trigger.disabled = disabled;
        trigger.setAttribute('aria-disabled', disabled ? 'true' : 'false');
      }
    });
  }
  function revealPanel(panel, visible) {
    if (panel._hideTimer) {
      window.clearTimeout(panel._hideTimer);
      panel._hideTimer = 0;
    }
    if (visible) {
      panel.hidden = false;
      panel.inert = false;
      window.requestAnimationFrame(function () { panel.classList.add('is-open'); });
    } else {
      panel.classList.remove('is-open');
      panel.inert = true;
      panel._hideTimer = window.setTimeout(function () {
        if (!panel.classList.contains('is-open')) panel.hidden = true;
      }, reduceMotion ? 0 : 210);
    }
  }
  function clearFieldError(name) {
    var error = $('[data-error-for="' + name + '"]');
    if (error) {
      error.hidden = true;
      error.replaceChildren();
    }
  }
  function showFieldError(name, message) {
    var error = $('[data-error-for="' + name + '"]');
    if (!error) return;
    var alertIcon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    alertIcon.setAttribute('viewBox', '0 0 24 24');
    alertIcon.setAttribute('width', '15');
    alertIcon.setAttribute('height', '15');
    alertIcon.setAttribute('fill', 'none');
    alertIcon.setAttribute('stroke', 'currentColor');
    alertIcon.setAttribute('stroke-width', '1.75');
    alertIcon.setAttribute('aria-hidden', 'true');
    var path = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
    path.setAttribute('cx', '12');
    path.setAttribute('cy', '12');
    path.setAttribute('r', '10');
    alertIcon.appendChild(path);
    var mark = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    mark.setAttribute('d', 'M12 8v4m0 4h.01');
    alertIcon.appendChild(mark);
    var text = document.createElement('span');
    text.textContent = message;
    error.replaceChildren(alertIcon, text);
    error.hidden = false;
  }
  function syncRequiredRadioGroup(fieldset, enabled) {
    var name = fieldset.dataset.requiredGroup;
    var inputs = $$('input[type="radio"]', fieldset);
    var selected = inputs.some(function (input) { return input.checked; });
    var message = name === 'families_count' ? 'Choose how many families live in this house.' :
      (name === 'family_label' ? 'Choose which family you are.' :
        (name === 'own_family_with_you' ? 'Choose whether your own family is staying with you.' : 'Choose how long you will stay.'));
    inputs.forEach(function (input) {
      input.disabled = !enabled;
      input.required = enabled;
      input.setCustomValidity(enabled && !selected ? message : '');
      var chip = input.closest('.choice-chip');
      if (chip) chip.classList.toggle('is-selected', input.checked);
    });
  }
  function syncFamilyLabel(clearInactive) {
    var count = $('input[name="families_count"]:checked');
    var area = $('[data-family-label]');
    if (!area) return;
    var housingSituation = $('input[name="living_situation"]:checked');
    var housingVisible = !!housingSituation && ['owner', 'renter'].indexOf(housingSituation.value) >= 0;
    var visible = housingVisible && !!count && count.value !== '1';
    area.hidden = !visible;
    syncRequiredRadioGroup(area, visible);
    if (!visible && clearInactive) area.querySelectorAll('input[name="family_label"]').forEach(function (input) { input.checked = false; });
    if (!visible && clearInactive) clearFieldError('family_label');
  }
  function syncOwnFamily(clearInactive) {
    var ownFamily = $('input[name="own_family_with_you"]:checked');
    var area = $('[data-own-family]');
    if (!area) return;
    var visible = !!ownFamily && ownFamily.value === 'yes' && !area.closest('[data-follow]').hidden;
    area.hidden = !visible;
    var count = $('input[name="own_family_count"]', area);
    if (count) {
      if (!visible && clearInactive) count.value = '';
      count.disabled = !visible;
      count.required = visible;
      count.setCustomValidity(visible && !count.value ? 'Choose how many of you are staying (1 to 10).' : '');
    }
    if (!visible && clearInactive) clearFieldError('own_family_count');
  }
  function syncLivingSituation(clearInactive) {
    var selected = livingInputs.find(function (input) { return input.checked; });
    var key = selected ? selected.value : '';
    livingInputs.forEach(function (input) {
      input.setCustomValidity(selected ? '' : 'Choose your living situation.');
    });
    livingInputs.forEach(function (input) {
      var chip = input.closest('.living-chip');
      if (chip) chip.classList.toggle('is-selected', input.checked);
    });
    $$('[data-follow]').forEach(function (area) {
      var keys = (area.getAttribute('data-follow') || '').split(/\s+/);
      var active = keys.indexOf(key) >= 0;
      var wasActive = area.dataset.active === 'true';
      if (!active) setAreaControls(area, true, clearInactive && wasActive);
      else setAreaControls(area, false, false);
      $$('fieldset[data-required-group]', area).forEach(function (fieldset) {
        syncRequiredRadioGroup(fieldset, active);
      });
      area.dataset.active = active ? 'true' : 'false';
      revealPanel(area, active);
    });
    var situationError = $('#living-situation-error');
    if (situationError && selected) {
      situationError.hidden = true;
      situationError.replaceChildren();
    }
    syncFamilyLabel(clearInactive);
    syncOwnFamily(clearInactive);
    var duration = $('input[name="stay_duration"]:checked');
    var longStayNote = $('[data-long-stay-note]');
    if (longStayNote) longStayNote.hidden = key !== 'temporary' || !duration || duration.value !== 'more_than_six_months';
  }
  livingInputs.forEach(function (input) { input.addEventListener('change', function () { syncLivingSituation(true); }); });
  $$('input[name="families_count"]').forEach(function (input) {
    input.addEventListener('change', function () {
      syncFamilyLabel(true);
      clearFieldError('families_count');
    });
  });
  $$('fieldset[data-required-group] input[type="radio"]').forEach(function (input) {
    input.addEventListener('change', function () {
      syncRequiredRadioGroup(input.closest('fieldset'), true);
      clearFieldError(input.closest('fieldset').dataset.requiredGroup);
    });
  });
  $$('input[name="living_situation"]').forEach(function (input) {
    input.addEventListener('invalid', function () {
      showFieldError('living_situation', 'Choose your living situation.');
    });
  });
  $$('fieldset[data-required-group] input[type="radio"]').forEach(function (input) {
    input.addEventListener('invalid', function () {
      var name = input.closest('fieldset').dataset.requiredGroup;
      var messages = {
        families_count: 'Choose how many families live in this house.',
        family_label: 'Choose which family you are.',
        own_family_with_you: 'Choose whether your own family is staying with you.',
        stay_duration: 'Choose how long you will stay.'
      };
      showFieldError(name, messages[name]);
    });
  });
  $$('input[name="own_family_with_you"]').forEach(function (input) {
    input.addEventListener('change', function () {
      syncOwnFamily(true);
      clearFieldError('own_family_with_you');
    });
    var ownFamilyCountInput = $('input[name="own_family_count"]');
    if (ownFamilyCountInput) {
      ownFamilyCountInput.addEventListener('input', function () {
        if (ownFamilyCountInput.value !== '') ownFamilyCountInput.setCustomValidity('');
        clearFieldError('own_family_count');
      });
    }
  });
  $$('input[name="stay_duration"]').forEach(function (input) {
    input.addEventListener('change', function () {
      var selected = $('input[name="stay_duration"]:checked');
      var note = $('[data-long-stay-note]');
      if (note) note.hidden = !selected || selected.value !== 'more_than_six_months';
      clearFieldError('stay_duration');
    });
  });
  $$('input[name="family_label"], input[name="own_family_count"], select[name="relation_to_head"]').forEach(function (input) {
    input.addEventListener('change', function () { clearFieldError(input.name); });
    input.addEventListener('input', function () { clearFieldError(input.name); });
  });
  if (registrationForm) {
    registrationForm.addEventListener('click', function (event) {
      var button = event.target.closest('[data-step]');
      if (!button) return;
      var input = $('input[name="own_family_count"]');
      if (!input || input.disabled) return;
      var next = Number(input.value || 1) + Number(button.dataset.step || 0);
      input.value = String(Math.min(10, Math.max(1, next)));
      input.dispatchEvent(new Event('input', { bubbles: true }));
      input.dispatchEvent(new Event('change', { bubbles: true }));
    });
  }
  syncLivingSituation(false);
  var art = $('.auth-art-panel'), journey = $('.care-journey');
  if (art && journey && !reduceMotion) {
    art.addEventListener('mousemove', function (event) {
      var rect = art.getBoundingClientRect();
      var x = ((event.clientX - rect.left) / rect.width - .5) * 10;
      var y = ((event.clientY - rect.top) / rect.height - .5) * 10;
      journey.style.transform = 'translate(' + x + 'px,' + y + 'px)';
    });
    art.addEventListener('mouseleave', function () { journey.style.transform = ''; });
  }

  var patientSearchForm = $('#patient-search-form');
  if (patientSearchForm) {
    var patientSearchInput = $('#patient-search-query', patientSearchForm);
    var patientSearchResults = $('#patient-search-results');
    var patientSearchStatus = $('#patient-search-status');
    var patientSearchTimer = null;
    var patientSearchRequest = 0;

    function renderPatientSearchResults(patients) {
      patientSearchResults.replaceChildren();
      if (!patients.length) {
        var empty = document.createElement('p');
        empty.className = 'empty muted';
        empty.textContent = 'No patients matched that search. ';
        var registerLink = document.createElement('a');
        registerLink.href = base + '/patients.php?new=1';
        registerLink.textContent = 'Register a new patient';
        empty.appendChild(registerLink);
        patientSearchResults.appendChild(empty);
        return;
      }

      var list = document.createElement('ul');
      list.className = 'list';
      patients.forEach(function (patient) {
        var item = document.createElement('li');
        var details = document.createElement('span');
        var name = document.createElement('strong');
        name.textContent = patient.name;
        var meta = document.createElement('span');
        meta.className = 'muted small';
        meta.textContent = (patient.patient_code || 'No patient ID') + ' · ' + (patient.mobile || 'No mobile listed');
        details.append(name, document.createTextNode(' '), meta);

        var link = document.createElement('a');
        link.className = 'btn sm';
        link.href = base + '/book.php?patient=' + encodeURIComponent(patient.id);
        link.textContent = 'Select patient';
        item.append(details, link);
        list.appendChild(item);
      });
      patientSearchResults.appendChild(list);
    }

    function searchPatients(query) {
      var value = query.trim();
      var request = ++patientSearchRequest;
      if (!value) {
        patientSearchResults.replaceChildren();
        patientSearchStatus.textContent = 'Enter a patient ID, name, or mobile number to search.';
        patientSearchInput.removeAttribute('aria-busy');
        return;
      }
      if (value.length < 2 && !/^\d+$/.test(value)) {
        patientSearchResults.replaceChildren();
        patientSearchStatus.textContent = 'Type at least two characters to search.';
        patientSearchInput.removeAttribute('aria-busy');
        return;
      }

      patientSearchInput.setAttribute('aria-busy', 'true');
      patientSearchStatus.textContent = 'Searching patients…';
      fetch(base + '/api/patient-search.php?q=' + encodeURIComponent(value), {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' }
      })
        .then(function (response) {
          return response.json().then(function (data) {
            if (!response.ok) throw new Error(data.message || 'Patient search failed.');
            return data;
          });
        })
        .then(function (data) {
          if (request !== patientSearchRequest) return;
          renderPatientSearchResults(Array.isArray(data.patients) ? data.patients : []);
          patientSearchStatus.textContent = data.patients && data.patients.length
            ? 'Found ' + data.patients.length + ' matching patient' + (data.patients.length === 1 ? '' : 's') + '. Select the correct patient.'
            : (data.message || 'No patients matched that search.');
        })
        .catch(function (error) {
          if (request !== patientSearchRequest) return;
          patientSearchResults.replaceChildren();
          patientSearchStatus.textContent = error.message || 'Patient search failed. Please try again.';
        })
        .then(function () {
          if (request === patientSearchRequest) patientSearchInput.removeAttribute('aria-busy');
        });
    }

    if (patientSearchInput) {
      patientSearchInput.addEventListener('input', function () {
        window.clearTimeout(patientSearchTimer);
        patientSearchTimer = window.setTimeout(function () {
          searchPatients(patientSearchInput.value);
        }, 250);
      });
      patientSearchForm.addEventListener('submit', function () {
        var button = patientSearchForm.querySelector('button[type="submit"]');
        var label = button && button.querySelector('.patient-search-label');
        patientSearchStatus.textContent = 'Searching patients…';
        if (button) {
          button.disabled = true;
          button.setAttribute('aria-busy', 'true');
          if (label) label.textContent = 'Searching…';
        }
      });
    }
  }

  // Load slots asynchronously and ignore responses for an outdated service/date.
  var svc = $('#service'), dt = $('#date'), box = $('#slots'), slotStatus = $('#slot-status');
  var slotRequest = 0;
  function setSlotStatus(message, busy) {
    if (!slotStatus) return;
    slotStatus.textContent = message;
    slotStatus.setAttribute('aria-busy', busy ? 'true' : 'false');
  }
  function loadSlots() {
    if (!box || !svc || !dt) return;
    var slotError = $('#time-slot-error');
    if (slotError) slotError.replaceChildren();
    box.classList.remove('has-error');
    var request = ++slotRequest;
    if (!svc.value || !dt.value) {
      box.replaceChildren();
      setSlotStatus('Choose a service and a date to see available times.', false);
      return;
    }

    var selectedTime = box.dataset.selectedTime || '';
    box.innerHTML = '<span class="loading-skeleton" aria-hidden="true"></span>';
    setSlotStatus('Loading available time slots…', true);
    fetch(base + '/api/slots.php?service=' + encodeURIComponent(svc.value) + '&date=' + encodeURIComponent(dt.value), {
      credentials: 'same-origin',
      headers: { Accept: 'application/json' }
    })
      .then(function (response) {
        return response.json().then(function (data) {
          if (!response.ok) throw new Error(data.message || 'Could not load time slots.');
          return data;
        });
      })
      .then(function (data) {
        if (request !== slotRequest) return;
        box.replaceChildren();
        if (!Array.isArray(data.slots) || !data.slots.length) {
          setSlotStatus(data.message || 'No available times on this date.', false);
          return;
        }

        var available = 0;
        data.slots.forEach(function (slot) {
          var label = document.createElement('label');
          label.className = 'slot' + (slot.left < 1 ? ' disabled' : '');
          var radio = document.createElement('input');
          radio.type = 'radio';
          radio.name = 'time';
          radio.value = slot.time;
          radio.required = true;
          radio.disabled = slot.left < 1;
          radio.checked = slot.time === selectedTime && !radio.disabled;
          var time = document.createElement('span');
          time.textContent = slot.label;
          var remaining = document.createElement('small');
          remaining.textContent = slot.left + ' available';
          label.append(radio, time, remaining);
          box.appendChild(label);
          if (slot.left > 0) available++;
        });
        box.dataset.selectedTime = '';
        setSlotStatus(available ? available + ' time slot' + (available === 1 ? '' : 's') + ' available.' : 'All listed time slots are full. Choose another date or service.', false);
      })
      .catch(function (error) {
        if (request !== slotRequest) return;
        box.replaceChildren();
        setSlotStatus(error.message || 'Could not load time slots. Please try again.', false);
      });
  }

  if (svc && dt) {
    svc.addEventListener('change', function () {
      box.dataset.selectedTime = '';
      loadSlots();
    });
    dt.addEventListener('change', function () {
      box.dataset.selectedTime = '';
      loadSlots();
    });
    loadSlots();
  }
})();