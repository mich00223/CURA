(function () {
  'use strict';
  var $ = function (selector, root) { return (root || document).querySelector(selector); };
  var $$ = function (selector, root) { return Array.prototype.slice.call((root || document).querySelectorAll(selector)); };
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var menuButton = $('.mobile-menu');
  var nav = $('#public-nav');

  function closeMenu() {
    document.body.classList.remove('nav-open');
    if (menuButton) {
      menuButton.setAttribute('aria-expanded', 'false');
      menuButton.setAttribute('aria-label', 'Open navigation menu');
    }
  }
  if (menuButton) {
    menuButton.addEventListener('click', function () {
      var isOpen = document.body.classList.toggle('nav-open');
      menuButton.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      menuButton.setAttribute('aria-label', isOpen ? 'Close navigation menu' : 'Open navigation menu');
    });
  }
  if (nav) {
    $$('a[href^="#"]', nav).forEach(function (link) {
      link.addEventListener('click', closeMenu);
    });
  }
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') closeMenu();
  });

  var revealItems = $$('.reveal');
  if ('IntersectionObserver' in window && !reduceMotion) {
    var revealObserver = new IntersectionObserver(function (entries, observer) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -35px 0px' });
    revealItems.forEach(function (item) { revealObserver.observe(item); });
  } else {
    revealItems.forEach(function (item) { item.classList.add('is-visible'); });
  }

  var sectionLinks = $$('[data-section]');
  var sections = sectionLinks.map(function (link) { return $(link.getAttribute('href')); }).filter(Boolean);
  if ('IntersectionObserver' in window) {
    var sectionObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        sectionLinks.forEach(function (link) {
          if (link.getAttribute('href') === '#' + entry.target.id) {
            link.setAttribute('aria-current', 'location');
          } else {
            link.removeAttribute('aria-current');
          }
        });
      });
    }, { rootMargin: '-24% 0px -66% 0px', threshold: 0 });
    sections.forEach(function (section) { sectionObserver.observe(section); });
  }

  var progress = $('.scroll-progress span');
  var backToTop = $('#backToTop');
  function updateScrollUI() {
    var scrollable = document.documentElement.scrollHeight - window.innerHeight;
    var percent = scrollable > 0 ? (window.scrollY / scrollable) * 100 : 0;
    if (progress) progress.style.width = Math.min(100, Math.max(0, percent)) + '%';
    if (backToTop) backToTop.classList.toggle('visible', window.scrollY > 560);
  }
  window.addEventListener('scroll', updateScrollUI, { passive: true });
  updateScrollUI();
  if (backToTop) {
    backToTop.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
    });
  }
  $$('a[href^="#"]').forEach(function (link) {
    link.addEventListener('click', function (event) {
      var target = $(link.getAttribute('href'));
      if (!target) return;
      event.preventDefault();
      target.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
    });
  });

  var chips = $$('.filter-chip');
  var cards = $$('[data-service-card]');
  var search = $('#serviceSearch');
  var empty = $('#serviceEmpty');
  var activeFilter = 'all';
  function filterServices() {
    var query = search ? search.value.trim().toLocaleLowerCase() : '';
    var shown = 0;
    cards.forEach(function (card) {
      var categoryMatches = activeFilter === 'all' || card.dataset.category === activeFilter;
      var textMatches = !query || (card.dataset.name + ' ' + card.dataset.description).toLocaleLowerCase().indexOf(query) !== -1;
      var visible = categoryMatches && textMatches;
      card.hidden = !visible;
      if (visible) shown++;
    });
    if (empty) empty.hidden = shown !== 0;
  }
  chips.forEach(function (chip) {
    chip.addEventListener('click', function () {
      activeFilter = chip.dataset.filter;
      chips.forEach(function (other) {
        var active = other === chip;
        other.classList.toggle('active', active);
        other.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      filterServices();
    });
  });
  if (search) search.addEventListener('input', filterServices);

  var dialog = $('#detailDialog');
  var dialogTitle = $('#dialogTitle');
  var dialogBody = $('#dialogBody');
  var dialogMeta = $('#dialogMeta');
  var dialogEyebrow = $('#dialogEyebrow');
  var dialogBook = $('#dialogBook');
  function openDialog(title, body, meta, isService) {
    if (!dialog || !dialogTitle || !dialogBody || !dialogMeta) return;
    dialogTitle.textContent = title;
    dialogBody.textContent = body;
    dialogEyebrow.textContent = isService ? 'SERVICE DETAILS' : 'HEALTH CENTER UPDATE';
    dialogMeta.replaceChildren();
    meta.forEach(function (text) {
      var line = document.createElement('p');
      line.textContent = text;
      dialogMeta.appendChild(line);
    });
    if (dialogBook) dialogBook.hidden = !isService;
    if (typeof dialog.showModal === 'function') dialog.showModal();
  }
  $$('[data-open-service]').forEach(function (button) {
    button.addEventListener('click', function () {
      var card = button.closest('[data-service-card]');
      if (!card) return;
      openDialog(card.querySelector('h3').textContent, card.dataset.description, [
        'Who it’s for: ' + card.dataset.who,
        'About ' + card.dataset.duration + ' minutes',
        'What to bring: ' + card.dataset.bring,
        'Sign in to your resident account to choose an appointment time.'
      ], true);
    });
  });
  $$('.announcement-read').forEach(function (button) {
    button.addEventListener('click', function () {
      openDialog(button.dataset.announcementTitle, button.dataset.announcementBody, [
        'Posted ' + button.dataset.announcementDate
      ], false);
    });
  });
  var closeDialog = $('.dialog-close');
  if (closeDialog && dialog) closeDialog.addEventListener('click', function () { dialog.close(); });
  if (dialog) {
    dialog.addEventListener('click', function (event) {
      if (event.target === dialog) dialog.close();
    });
  }

  $$('.faq-list details').forEach(function (item) {
    var summary = item.querySelector('summary');
    var answer = item.querySelector('p');
    if (!summary || !answer || reduceMotion) return;
    summary.addEventListener('click', function (event) {
      event.preventDefault();
      if (item.dataset.animating === 'true') return;
      item.dataset.animating = 'true';
      if (item.open) {
        answer.style.maxHeight = answer.scrollHeight + 'px';
        answer.getBoundingClientRect();
        answer.style.maxHeight = '0px';
        answer.style.paddingBottom = '0px';
        window.setTimeout(function () {
          item.open = false;
          answer.style.maxHeight = '';
          answer.style.paddingBottom = '';
          delete item.dataset.animating;
        }, 270);
      } else {
        item.open = true;
        answer.style.maxHeight = '0px';
        answer.style.paddingBottom = '0px';
        answer.getBoundingClientRect();
        answer.style.paddingBottom = '18px';
        answer.style.maxHeight = answer.scrollHeight + 'px';
        window.setTimeout(function () {
          answer.style.maxHeight = 'none';
          answer.style.paddingBottom = '';
          delete item.dataset.animating;
        }, 270);
      }
    });
  });

  var counter = $('[data-count-up] .count-value');
  var countTarget = $('[data-count-up]');
  if (counter && countTarget && 'IntersectionObserver' in window && !reduceMotion) {
    var targetValue = parseInt(countTarget.dataset.countUp, 10) || 0;
    var countObserver = new IntersectionObserver(function (entries, observer) {
      if (!entries[0].isIntersecting) return;
      var started = performance.now();
      function tick(now) {
        var progressValue = Math.min(1, (now - started) / 850);
        var eased = 1 - Math.pow(1 - progressValue, 3);
        counter.textContent = Math.round(targetValue * eased).toLocaleString();
        if (progressValue < 1) window.requestAnimationFrame(tick);
      }
      window.requestAnimationFrame(tick);
      observer.disconnect();
    }, { threshold: 0.45 });
    countObserver.observe(countTarget);
  }

  var translations = {
    fil: {
      'Home': 'Tahanan', 'Services': 'Mga Serbisyo', 'How it works': 'Paano ito gumagana', 'Clinic hours': 'Oras ng klinika',
      'Announcements': 'Mga anunsyo', 'FAQ': 'Mga tanong', 'Contact': 'Makipag-ugnayan', 'Sign in': 'Mag-sign in',
      'Register': 'Magparehistro', 'Welcome to': 'Maligayang pagdating sa', 'Healthcare services': 'Mga serbisyong pangkalusugan',
      'How it works title': 'Paano ito gumagana', 'Clinic hours & location': 'Oras at lokasyon ng klinika',
      'Announcements & health tips': 'Mga anunsyo at payo sa kalusugan', 'What to expect on your visit': 'Ano ang aasahan sa pagbisita',
      'Frequently asked questions': 'Mga madalas itanong', 'Contact the health center': 'Makipag-ugnayan sa health center',
      'Create account': 'Gumawa ng account', 'Sign in to continue': 'Mag-sign in upang magpatuloy',
      'All': 'Lahat', 'Mothers and babies': 'Mga ina at sanggol', 'Adults': 'Mga nasa hustong gulang',
      'Children': 'Mga bata', 'Requests': 'Mga kahilingan', 'Search services': 'Maghanap ng serbisyo',
      'Book this service': 'Magpa-appointment', 'Read more': 'Magbasa pa', 'Send message': 'Ipadala ang mensahe'
    },
    ceb: {
      'Home': 'Balay', 'Services': 'Mga Serbisyo', 'How it works': 'Giunsa kini paglihok', 'Clinic hours': 'Oras sa klinika',
      'Announcements': 'Mga pahibalo', 'FAQ': 'Mga pangutana', 'Contact': 'Kontaka kami', 'Sign in': 'Sulod',
      'Register': 'Magparehistro', 'Healthcare services': 'Mga serbisyo sa panglawas',
      'Clinic hours & location': 'Oras ug lokasyon sa klinika', 'Announcements & health tips': 'Mga pahibalo ug tambag sa panglawas',
      'What to expect on your visit': 'Unsa ang mapaabot sa pagbisita', 'Frequently asked questions': 'Kanunayng mga pangutana',
      'Contact the health center': 'Kontaka ang health center', 'Create account': 'Paghimo og account',
      'Sign in to continue': 'Sulod aron mopadayon', 'All': 'Tanan', 'Mothers and babies': 'Mga inahan ug bata',
      'Adults': 'Mga hamtong', 'Children': 'Mga bata', 'Requests': 'Mga hangyo', 'Search services': 'Pangita og serbisyo',
      'Book this service': 'Pag-book niini nga serbisyo', 'Read more': 'Basaha pa', 'Send message': 'Ipadala ang mensahe'
    },
    cbk: {
      'Home': 'Casa', 'Services': 'Mga Servicio', 'How it works': 'Como funciona', 'Clinic hours': 'Horario del Clinica',
      'Announcements': 'Mga Anuncio', 'FAQ': 'Mga pregunta', 'Contact': 'Contacta', 'Sign in': 'Entra',
      'Register': 'Registra', 'Healthcare services': 'Mga servicio de salud', 'Clinic hours & location': 'Horario y lugar del clinica',
      'Announcements & health tips': 'Mga anuncio y consejo de salud', 'What to expect on your visit': 'Cosa espera na visita',
      'Frequently asked questions': 'Mga pregunta frecuente', 'Contact the health center': 'Contacta con health center',
      'Create account': 'Hace cuenta', 'Sign in to continue': 'Entra para continua', 'All': 'Todo',
      'Mothers and babies': 'Mga nana y bebe', 'Adults': 'Mga adulto', 'Children': 'Mga bata',
      'Requests': 'Mga solicitud', 'Search services': 'Busca servicio', 'Book this service': 'Hace cita para este servicio',
      'Read more': 'Lee mas', 'Send message': 'Manda mensaje'
    }
  };
  var language = $('#languageToggle');
  var translatableNodes = [];
  function addTranslatable(node, key) {
    if (!node.dataset.originalText) node.dataset.originalText = key || node.textContent.trim();
    translatableNodes.push(node);
  }
  if (language) {
    $$('[data-section]').forEach(function (node) { addTranslatable(node); });
    $$('.nav-signin, .nav-register, .hero-actions .btn, .section-heading h2, .filter-chip, .service-book, .announcement-read, .contact-form button').forEach(function (node) {
      addTranslatable(node);
    });
    $$('h2').forEach(function (node) {
      var value = node.textContent.trim();
      if (['Healthcare services', 'Clinic hours & location', 'Announcements & health tips', 'What to expect on your visit', 'Frequently asked questions', 'Contact the health center'].indexOf(value) !== -1) addTranslatable(node);
    });
    var savedLanguage = localStorage.getItem('cura_locale') || 'en';
    language.value = savedLanguage;
    function applyLanguage(code) {
      var dictionary = translations[code] || {};
      translatableNodes.forEach(function (node) {
        var original = node.dataset.originalText;
        var translated = dictionary[original] || original;
        var icon = node.querySelector('svg');
        if (icon) {
          node.textContent = translated;
          node.appendChild(icon);
        } else {
          node.textContent = translated;
        }
      });
      language.value = code;
      document.documentElement.lang = code === 'fil' ? 'fil' : (code === 'ceb' ? 'ceb' : (code === 'cbk' ? 'cbk' : 'en'));
    }
    applyLanguage(savedLanguage);
    language.addEventListener('change', function () {
      localStorage.setItem('cura_locale', language.value);
      applyLanguage(language.value);
    });
  }

  var cookieNotice = $('#cookieNotice');
  var cookieAccept = $('#cookieAccept');
  if (cookieNotice && !localStorage.getItem('cura_privacy_notice')) cookieNotice.hidden = false;
  if (cookieAccept && cookieNotice) {
    cookieAccept.addEventListener('click', function () {
      localStorage.setItem('cura_privacy_notice', 'accepted');
      cookieNotice.hidden = true;
    });
  }
})();
