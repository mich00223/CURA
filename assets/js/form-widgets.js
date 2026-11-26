(function () {
  'use strict';

  var months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

  function svg(path, size) {
    var node = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    node.setAttribute('viewBox', '0 0 24 24');
    node.setAttribute('width', String(size || 18));
    node.setAttribute('height', String(size || 18));
    node.setAttribute('fill', 'none');
    node.setAttribute('stroke', 'currentColor');
    node.setAttribute('stroke-width', '1.75');
    node.setAttribute('stroke-linecap', 'round');
    node.setAttribute('stroke-linejoin', 'round');
    node.setAttribute('aria-hidden', 'true');
    node.innerHTML = path;
    return node;
  }

  function isMobile() {
    return window.matchMedia('(max-width: 639px)').matches;
  }

  function createBackdrop(className, close) {
    var backdrop = document.createElement('div');
    backdrop.className = className;
    backdrop.hidden = true;
    backdrop.setAttribute('aria-hidden', 'true');
    backdrop.addEventListener('click', close);
    backdrop.addEventListener('touchstart', close, { passive: true });
    document.body.appendChild(backdrop);
    return backdrop;
  }

  function showPanel(panel, backdrop, position) {
    panel.hidden = false;
    backdrop.hidden = !isMobile();
    if (position) position();
    window.requestAnimationFrame(function () {
      panel.classList.add('is-open');
      if (!backdrop.hidden) backdrop.classList.add('is-open');
    });
  }

  function enableSheetDismiss(handle, close) {
    var startY = null;
    handle.addEventListener('touchstart', function (event) {
      startY = event.touches[0].clientY;
    }, { passive: true });
    handle.addEventListener('touchend', function (event) {
      if (startY !== null && event.changedTouches[0].clientY - startY > 48) close();
      startY = null;
    }, { passive: true });
  }

  function initializeSegmented(select, field) {
    if (select.dataset.widgetReady) return;
    select.dataset.widgetReady = 'true';
    field.classList.add('is-fixed-label');
    select.classList.add('select-native');
    select.dataset.customRequired = select.required ? 'true' : 'false';
    select.required = false;
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');
    var label = field.querySelector('.f-label');
    var group = document.createElement('div');
    group.className = 'segmented-control';
    group.setAttribute('role', 'radiogroup');
    group.setAttribute('aria-disabled', select.disabled ? 'true' : 'false');
    group.setAttribute('aria-required', select.dataset.customRequired);
    if (label) group.setAttribute('aria-labelledby', label.id);
    var highlight = document.createElement('span');
    highlight.className = 'segmented-highlight';
    highlight.setAttribute('aria-hidden', 'true');
    group.appendChild(highlight);
    Array.prototype.forEach.call(select.options, function (option) {
      if (!option.value) return;
      var button = document.createElement('button');
      button.type = 'button';
      button.className = 'segmented-option';
      button.textContent = option.textContent;
      button.dataset.value = option.value;
      button.disabled = select.disabled;
      button.setAttribute('role', 'radio');
      button.setAttribute('aria-checked', option.value === select.value ? 'true' : 'false');
      button.tabIndex = option.value === select.value ? 0 : -1;
      button.addEventListener('click', function () {
        select.value = option.value;
        group.dataset.value = option.value;
        group.querySelectorAll('.segmented-option').forEach(function (item) {
          var selected = item.dataset.value === option.value;
          item.setAttribute('aria-checked', selected ? 'true' : 'false');
          item.tabIndex = selected ? 0 : -1;
        });
        select.dispatchEvent(new Event('change', { bubbles: true }));
      });
      button.addEventListener('keydown', function (event) {
        if (['ArrowLeft', 'ArrowRight', 'Home', 'End'].indexOf(event.key) < 0) return;
        event.preventDefault();
        var choices = Array.prototype.slice.call(group.querySelectorAll('.segmented-option'));
        var index = choices.indexOf(button);
        var next = event.key === 'Home' ? choices[0] : event.key === 'End' ? choices[choices.length - 1] :
          choices[(index + (event.key === 'ArrowRight' ? 1 : choices.length - 1)) % choices.length];
        next.click();
        next.focus();
      });
      group.appendChild(button);
    });
    if (select.value) group.dataset.value = select.value;
    select.parentNode.insertBefore(group, select.nextSibling);
  }

  function initializeSelect(select) {
    if (select.dataset.widgetReady) return;
    var field = select.closest('.form-field,.raw-form-field,.f');
    if (!field) {
      field = document.createElement('div');
      field.className = 'form-field standalone-select';
      field.dataset.fieldName = select.name || select.id || 'select';
      field.dataset.standaloneSelect = 'true';
      var fieldControl = document.createElement('div');
      fieldControl.className = 'field-control';
      select.parentNode.insertBefore(field, select);
      field.appendChild(fieldControl);
      if (select.form) {
        fieldControl.appendChild(svg('<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>', 18));
        fieldControl.lastChild.classList.add('field-icon');
      }
      fieldControl.appendChild(select);
    }
    if (field.dataset.segmented === 'sex' || select.dataset.segmented === 'sex') {
      initializeSegmented(select, field);
      return;
    }

    select.dataset.widgetReady = 'true';
    field.classList.add('is-fixed-label');
    if (!select.id) select.id = 'cura-select-' + Math.random().toString(36).slice(2);
    select.dataset.customRequired = select.required ? 'true' : 'false';
    select.required = false;
    select.classList.add('select-native');
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');
    var label = field.querySelector('.f-label');
    if (!label && select.id) {
      label = Array.prototype.find.call(document.querySelectorAll('label[for]'), function (candidate) {
        return candidate.htmlFor === select.id;
      }) || null;
      if (label && !label.id) label.id = select.id + '-label';
    }
    var trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'select-trigger';
    trigger.setAttribute('role', 'combobox');
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-controls', select.id + '-listbox');
    trigger.setAttribute('aria-required', select.dataset.customRequired);
    if (select.getAttribute('aria-describedby')) trigger.setAttribute('aria-describedby', select.getAttribute('aria-describedby'));
    if (label) trigger.setAttribute('aria-labelledby', label.id);
    else if (select.getAttribute('aria-label')) trigger.setAttribute('aria-label', select.getAttribute('aria-label'));
    else trigger.setAttribute('aria-label', select.name || 'Choose an option');
    trigger.disabled = select.disabled;
    var value = document.createElement('span');
    value.className = 'select-value';
    var chevron = document.createElement('span');
    chevron.className = 'select-chevron';
    chevron.appendChild(svg('<path d="m6 9 6 6 6-6"/>', 18));
    trigger.appendChild(value);
    trigger.appendChild(chevron);
    select.parentNode.insertBefore(trigger, select.nextSibling);
    if (label && !label.classList.contains('f-label')) {
      label.removeAttribute('for');
      label.addEventListener('click', function (event) {
        event.preventDefault();
        trigger.focus();
      });
    }

    var backdrop = createBackdrop('dropdown-backdrop', close);
    var panel = document.createElement('div');
    panel.className = 'dropdown-panel';
    panel.id = select.id + '-listbox';
    panel.hidden = true;
    panel.setAttribute('role', 'listbox');
    if (label) panel.setAttribute('aria-labelledby', label.id);
    var handle = document.createElement('span');
    handle.className = 'dropdown-handle';
    handle.setAttribute('aria-hidden', 'true');
    panel.appendChild(handle);
    enableSheetDismiss(handle, close);
    var optionsList = document.createElement('div');
    optionsList.className = 'dropdown-options';
    var options = Array.prototype.filter.call(select.options, function (option) { return !option.disabled; });
    var search = null;
    if (options.filter(function (option) { return option.value !== ''; }).length > 8) {
      search = document.createElement('input');
      search.type = 'search';
      search.className = 'dropdown-search';
      search.placeholder = 'Search options';
      search.setAttribute('aria-label', 'Search ' + (label ? label.textContent.trim() : 'options'));
      panel.appendChild(search);
    }
    panel.appendChild(optionsList);
    document.body.appendChild(panel);
    var activeOptions = [];
    var closeTimer = 0;
    var typeahead = '';
    var typeaheadTimer = 0;

    function render(filter) {
      optionsList.replaceChildren();
      activeOptions = [];
      var query = (filter || '').trim().toLocaleLowerCase();
      options.forEach(function (option) {
        if (query && option.textContent.toLocaleLowerCase().indexOf(query) < 0) return;
        var item = document.createElement('button');
        item.type = 'button';
        item.className = 'dropdown-option';
        item.setAttribute('role', 'option');
        item.setAttribute('aria-selected', option.value === select.value ? 'true' : 'false');
        item.dataset.value = option.value;
        item.tabIndex = -1;
        var text = document.createElement('span');
        text.textContent = option.textContent;
        item.appendChild(text);
        if (option.value === select.value && option.value !== '') {
          item.appendChild(svg('<path d="m5 12 4 4L19 6"/>', 17));
        }
        item.addEventListener('click', function () {
          select.value = option.value;
          select.dispatchEvent(new Event('change', { bubbles: true }));
          close();
          trigger.focus();
        });
        optionsList.appendChild(item);
        activeOptions.push(item);
      });
      if (!activeOptions.length) {
        var empty = document.createElement('div');
        empty.className = 'dropdown-empty';
        empty.textContent = 'No matching options.';
        optionsList.appendChild(empty);
      }
    }

    function position() {
      if (panel.hidden || isMobile()) return;
      var rect = trigger.getBoundingClientRect();
      var panelHeight = Math.min(panel.scrollHeight, Math.floor(window.innerHeight * .55));
      var below = window.innerHeight - rect.bottom;
      var upward = below < Math.min(panelHeight, 220) && rect.top > below;
      var width = Math.max(rect.width, 240);
      panel.style.width = width + 'px';
      panel.style.left = Math.max(8, Math.min(rect.left, window.innerWidth - width - 8)) + 'px';
      panel.style.maxHeight = Math.max(180, Math.min(window.innerHeight * .55, upward ? rect.top - 12 : below - 12)) + 'px';
      panel.style.top = (upward ? Math.max(8, rect.top - panelHeight - 8) : rect.bottom + 8) + 'px';
      panel.style.transformOrigin = upward ? 'bottom center' : 'top center';
    }

    function outside(event) {
      if (!panel.contains(event.target) && !trigger.contains(event.target)) close();
    }

    function close() {
      if (panel.hidden) return;
      trigger.setAttribute('aria-expanded', 'false');
      panel.classList.remove('is-open');
      panel.classList.add('is-closing');
      backdrop.classList.remove('is-open');
      document.removeEventListener('pointerdown', outside);
      window.removeEventListener('resize', position);
      window.removeEventListener('scroll', position, true);
      window.clearTimeout(closeTimer);
      closeTimer = window.setTimeout(function () {
        panel.hidden = true;
        backdrop.hidden = true;
        panel.classList.remove('is-closing');
      }, window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 180);
    }

    function open() {
      if (select.disabled || trigger.disabled) return;
      window.clearTimeout(closeTimer);
      render(search ? search.value : '');
      trigger.setAttribute('aria-expanded', 'true');
      showPanel(panel, backdrop, position);
      document.addEventListener('pointerdown', outside);
      window.addEventListener('resize', position);
      window.addEventListener('scroll', position, true);
      if (search) search.focus();
      else {
        var selected = activeOptions.find(function (item) { return item.dataset.value === select.value; });
        (selected || activeOptions[0]).focus();
      }
    }

    trigger.addEventListener('click', function (event) {
      event.preventDefault();
      if (trigger.getAttribute('aria-expanded') === 'true') close();
      else open();
    });
    trigger.addEventListener('keydown', function (event) {
      if (['ArrowDown', 'ArrowUp', 'Enter', ' '].indexOf(event.key) >= 0) {
        event.preventDefault();
        if (trigger.getAttribute('aria-expanded') !== 'true') open();
        else if (activeOptions.length) activeOptions[event.key === 'ArrowUp' ? activeOptions.length - 1 : 0].focus();
      } else if (event.key === 'Escape') close();
      else if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
        typeahead += event.key.toLocaleLowerCase();
        window.clearTimeout(typeaheadTimer);
        typeaheadTimer = window.setTimeout(function () { typeahead = ''; }, 700);
        var match = options.find(function (option) { return option.textContent.trim().toLocaleLowerCase().indexOf(typeahead) === 0; });
        if (match) {
          select.value = match.value;
          select.dispatchEvent(new Event('change', { bubbles: true }));
          if (trigger.getAttribute('aria-expanded') === 'true') render(search ? search.value : '');
        }
      }
    });
    panel.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        event.preventDefault();
        close();
        trigger.focus();
        return;
      }
      if (search && event.target === search && event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
      var index = activeOptions.indexOf(document.activeElement);
      if (['ArrowDown', 'ArrowUp', 'Home', 'End'].indexOf(event.key) >= 0) {
        event.preventDefault();
        var nextIndex = event.key === 'Home' ? 0 : event.key === 'End' ? activeOptions.length - 1 :
          (index + (event.key === 'ArrowDown' ? 1 : -1) + activeOptions.length) % activeOptions.length;
        if (activeOptions[nextIndex]) activeOptions[nextIndex].focus();
      } else if (event.key === 'Enter' && activeOptions[index]) {
        event.preventDefault();
        activeOptions[index].click();
      } else if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey && !search) {
        typeahead += event.key.toLocaleLowerCase();
        window.clearTimeout(typeaheadTimer);
        typeaheadTimer = window.setTimeout(function () { typeahead = ''; }, 700);
        var matchIndex = activeOptions.findIndex(function (item) {
          return item.textContent.trim().toLocaleLowerCase().indexOf(typeahead) === 0;
        });
        if (activeOptions[matchIndex]) activeOptions[matchIndex].focus();
      }
    });
    if (search) {
      search.addEventListener('input', function () { render(search.value); });
      search.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowDown' && activeOptions[0]) {
          event.preventDefault();
          activeOptions[0].focus();
        }
      });
    }
    select.addEventListener('change', function () {
      var option = select.options[select.selectedIndex];
      value.textContent = option ? option.textContent : '';
      value.classList.toggle('is-placeholder', !select.value);
      field.classList.toggle('is-floating', Boolean(select.value));
      trigger.setAttribute('aria-invalid', select.getAttribute('aria-invalid') || 'false');
      if (trigger.getAttribute('aria-expanded') === 'true') render(search ? search.value : '');
    });
    value.textContent = select.options[select.selectedIndex] ? select.options[select.selectedIndex].textContent : '';
    value.classList.toggle('is-placeholder', !select.value);
    field.classList.toggle('is-floating', Boolean(select.value));
  }

  function parseDate(value, min, max) {
    var match = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(value);
    if (!match) return null;
    var day = Number(match[1]);
    var month = Number(match[2]);
    var year = Number(match[3]);
    var date = new Date(year, month - 1, day);
    if (date.getFullYear() !== year || date.getMonth() !== month - 1 || date.getDate() !== day) return null;
    var iso = year + '-' + String(month).padStart(2, '0') + '-' + String(day).padStart(2, '0');
    if ((min && iso < min) || (max && iso > max)) return null;
    return { date: date, iso: iso };
  }

  function initializeDate(input) {
    if (input.dataset.widgetReady) return;
    var field = input.closest('.form-field,.raw-form-field,.f');
    if (!field) return;
    input.dataset.widgetReady = 'true';
    var id = input.id || 'cura-date-' + Math.random().toString(36).slice(2);
    var initial = input.value;
    var name = input.name;
    var min = input.min;
    var max = input.max;
    var required = input.required;
    var disabled = input.disabled;
    var readOnly = input.readOnly;
    var serverError = input.dataset.serverError;
    input.id = id + '-iso';
    input.type = 'hidden';
    input.classList.add('date-native');
    input.required = false;
    input.removeAttribute('data-form-control');

    var display = document.createElement('input');
    display.type = 'text';
    display.id = id;
    display.name = '';
    display.className = 'form-control';
    display.placeholder = 'DD/MM/YYYY';
    display.autocomplete = 'bday';
    display.inputMode = 'numeric';
    display.maxLength = 11;
    display.required = required;
    display.disabled = disabled;
    display.readOnly = readOnly;
    display.dataset.dateMin = min || '';
    display.dataset.dateMax = max || '';
    display.dataset.dateName = name;
    display.setAttribute('data-form-control', '');
    display.setAttribute('data-date-picker', '');
    display.setAttribute('aria-invalid', 'false');
    display.setAttribute('aria-describedby', id + '-error');
    if (serverError) display.dataset.serverError = serverError;
    if (/^\d{4}-\d{2}-\d{2}$/.test(initial)) display.value = initial.slice(8, 10) + '/' + initial.slice(5, 7) + '/' + initial.slice(0, 4);
    input.parentNode.insertBefore(display, input);
    field.classList.add('is-fixed-label');
    var control = display.closest('.field-control');
    if (control) control.classList.add('date-control');
    var label = field.querySelector('.f-label');
    if (label) label.htmlFor = id;
    var toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'date-toggle';
    toggle.setAttribute('aria-label', 'Open calendar');
    toggle.setAttribute('aria-haspopup', 'dialog');
    toggle.setAttribute('aria-expanded', 'false');
    toggle.setAttribute('aria-controls', id + '-calendar');
    toggle.disabled = disabled;
    toggle.appendChild(svg('<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>', 18));
    if (control) control.appendChild(toggle);
    else display.parentNode.insertBefore(toggle, display.nextSibling);

    var backdrop = createBackdrop('calendar-backdrop', close);
    var panel = document.createElement('div');
    panel.className = 'calendar-panel';
    panel.id = id + '-calendar';
    panel.hidden = true;
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-label', 'Choose a date');
    var handle = document.createElement('span');
    handle.className = 'calendar-handle';
    handle.setAttribute('aria-hidden', 'true');
    panel.appendChild(handle);
    enableSheetDismiss(handle, close);
    var header = document.createElement('div');
    header.className = 'calendar-header';
    var previous = document.createElement('button');
    previous.type = 'button';
    previous.className = 'calendar-nav';
    previous.setAttribute('aria-label', 'Previous month');
    previous.appendChild(svg('<path d="m15 18-6-6 6-6"/>', 18));
    var selectors = document.createElement('div');
    selectors.className = 'calendar-selectors';
    var monthButton = document.createElement('button');
    monthButton.type = 'button';
    monthButton.className = 'calendar-select calendar-month';
    monthButton.setAttribute('aria-haspopup', 'listbox');
    monthButton.setAttribute('aria-label', 'Choose month');
    var yearButton = document.createElement('button');
    yearButton.type = 'button';
    yearButton.className = 'calendar-select calendar-year';
    yearButton.setAttribute('aria-haspopup', 'listbox');
    yearButton.setAttribute('aria-label', 'Choose year');
    selectors.appendChild(monthButton);
    selectors.appendChild(yearButton);
    var next = document.createElement('button');
    next.type = 'button';
    next.className = 'calendar-nav';
    next.setAttribute('aria-label', 'Next month');
    next.appendChild(svg('<path d="m9 18 6-6-6-6"/>', 18));
    header.appendChild(previous);
    header.appendChild(selectors);
    header.appendChild(next);
    panel.appendChild(header);
    var weekdays = document.createElement('div');
    weekdays.className = 'calendar-weekdays';
    ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'].forEach(function (day) {
      var item = document.createElement('span');
      item.textContent = day;
      weekdays.appendChild(item);
    });
    panel.appendChild(weekdays);
    var days = document.createElement('div');
    days.className = 'calendar-days';
    panel.appendChild(days);
    document.body.appendChild(panel);

    var today = new Date();
    today.setHours(0, 0, 0, 0);
    var initialDate = parseDate(display.value, min, max);
    var viewed = initialDate ? new Date(initialDate.date.getFullYear(), initialDate.date.getMonth(), 1) :
      new Date(today.getFullYear(), today.getMonth(), 1);
    var choiceList = null;
    var closeTimer = 0;

    function formatIso(date) {
      return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
    }
    function syncDate(showError) {
      var parsed = parseDate(display.value, min, max);
      input.value = parsed ? parsed.iso : '';
      display.setCustomValidity(display.value && !parsed ? 'Enter a valid date in DD/MM/YYYY format within the allowed range.' : '');
      if (!display.value && required) display.setCustomValidity('Please complete this field.');
      if (parsed) viewed = new Date(parsed.date.getFullYear(), parsed.date.getMonth(), 1);
      if (showError && window.CURAFormValidation) window.CURAFormValidation.updateField(display, true);
      return parsed;
    }
    function renderCalendar() {
      monthButton.setAttribute('aria-expanded', 'false');
      yearButton.setAttribute('aria-expanded', 'false');
      monthButton.textContent = months[viewed.getMonth()];
      yearButton.textContent = String(viewed.getFullYear());
      days.replaceChildren();
      var first = new Date(viewed.getFullYear(), viewed.getMonth(), 1);
      var offset = (first.getDay() + 6) % 7;
      for (var blank = 0; blank < offset; blank++) days.appendChild(document.createElement('span'));
      var total = new Date(viewed.getFullYear(), viewed.getMonth() + 1, 0).getDate();
      var selected = parseDate(display.value, min, max);
      for (var number = 1; number <= total; number++) {
        var date = new Date(viewed.getFullYear(), viewed.getMonth(), number);
        date.setHours(0, 0, 0, 0);
        var iso = formatIso(date);
        var day = document.createElement('button');
        day.type = 'button';
        day.className = 'calendar-day';
        day.textContent = String(number);
        day.setAttribute('aria-label', date.toLocaleDateString(undefined, { dateStyle: 'full' }));
        day.setAttribute('aria-pressed', selected && selected.iso === iso ? 'true' : 'false');
        if (date.getTime() === today.getTime()) day.classList.add('is-today');
        day.disabled = (date > today && Boolean(max)) || Boolean(min && iso < min) || Boolean(max && iso > max);
        day.addEventListener('click', function (selectedDate) {
          return function () {
            display.value = String(selectedDate.getDate()).padStart(2, '0') + '/' +
              String(selectedDate.getMonth() + 1).padStart(2, '0') + '/' + selectedDate.getFullYear();
            syncDate(true);
            close();
            display.focus();
          };
        }(date));
        days.appendChild(day);
      }
      if (choiceList) choiceList.remove();
      choiceList = null;
    }
    function renderChoices(type) {
      if (choiceList) choiceList.remove();
      choiceList = document.createElement('div');
      choiceList.className = 'calendar-choice-list';
      choiceList.setAttribute('role', 'listbox');
      choiceList.setAttribute('aria-label', type === 'month' ? 'Choose month' : 'Choose year');
      (type === 'month' ? monthButton : yearButton).setAttribute('aria-expanded', 'true');
      (type === 'month' ? yearButton : monthButton).setAttribute('aria-expanded', 'false');
      var values;
      if (type === 'month') values = months.map(function (_, index) { return index; });
      else {
        var firstYear = min ? Number(min.slice(0, 4)) : today.getFullYear() - 120;
        var lastYear = max ? Number(max.slice(0, 4)) : today.getFullYear() + 20;
        values = [];
        for (var year = lastYear; year >= firstYear; year--) values.push(year);
      }
      values.forEach(function (value) {
        var item = document.createElement('button');
        item.type = 'button';
        item.className = 'calendar-choice';
        item.setAttribute('role', 'option');
        item.setAttribute('aria-selected', String((type === 'month' ? viewed.getMonth() : viewed.getFullYear()) === value));
        item.textContent = type === 'month' ? months[value] : String(value);
        item.addEventListener('click', function () {
          if (type === 'month') viewed.setMonth(value);
          else viewed.setFullYear(value);
          renderCalendar();
          (type === 'month' ? monthButton : yearButton).focus();
        });
        choiceList.appendChild(item);
      });
      panel.appendChild(choiceList);
      var selected = choiceList.querySelector('[aria-selected="true"]');
      if (selected) {
        selected.scrollIntoView({ block: 'center' });
        selected.focus();
      }
      choiceList.addEventListener('keydown', function (event) {
        var choices = Array.prototype.slice.call(choiceList.querySelectorAll('.calendar-choice'));
        var index = choices.indexOf(document.activeElement);
        if (event.key === 'Escape') {
          event.preventDefault();
          event.stopPropagation();
          choiceList.remove();
          choiceList = null;
          (type === 'month' ? monthButton : yearButton).focus();
          return;
        }
        if (['ArrowDown', 'ArrowUp', 'Home', 'End'].indexOf(event.key) < 0) return;
        event.preventDefault();
        var nextIndex = event.key === 'Home' ? 0 : event.key === 'End' ? choices.length - 1 :
          (index + (event.key === 'ArrowDown' ? 1 : -1) + choices.length) % choices.length;
        if (choices[nextIndex]) choices[nextIndex].focus();
      });
    }
    function position() {
      if (panel.hidden || isMobile()) return;
      var rect = display.getBoundingClientRect();
      var below = window.innerHeight - rect.bottom;
      var upward = below < 360 && rect.top > below;
      panel.style.left = Math.max(8, Math.min(rect.left, window.innerWidth - 336)) + 'px';
      panel.style.top = (upward ? Math.max(8, rect.top - Math.min(panel.offsetHeight, rect.top - 12) - 8) : rect.bottom + 8) + 'px';
      panel.style.transformOrigin = upward ? 'bottom center' : 'top center';
    }
    function outside(event) {
      if (!panel.contains(event.target) && !display.contains(event.target) && !toggle.contains(event.target)) close();
    }
    function close() {
      if (panel.hidden) return;
      toggle.setAttribute('aria-expanded', 'false');
      panel.classList.remove('is-open');
      panel.classList.add('is-closing');
      backdrop.classList.remove('is-open');
      document.removeEventListener('pointerdown', outside);
      window.removeEventListener('resize', position);
      window.removeEventListener('scroll', position, true);
      window.clearTimeout(closeTimer);
      closeTimer = window.setTimeout(function () {
        panel.hidden = true;
        backdrop.hidden = true;
        panel.classList.remove('is-closing');
      }, window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 180);
    }
    function open() {
      syncDate(false);
      renderCalendar();
      toggle.setAttribute('aria-expanded', 'true');
      showPanel(panel, backdrop, position);
      document.addEventListener('pointerdown', outside);
      window.addEventListener('resize', position);
      window.addEventListener('scroll', position, true);
    }
    previous.addEventListener('click', function () {
      viewed.setMonth(viewed.getMonth() - 1);
      renderCalendar();
    });
    next.addEventListener('click', function () {
      viewed.setMonth(viewed.getMonth() + 1);
      renderCalendar();
    });
    monthButton.addEventListener('click', function () { renderChoices('month'); });
    yearButton.addEventListener('click', function () { renderChoices('year'); });
    panel.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        event.preventDefault();
        close();
        toggle.focus();
      }
    });
    display.addEventListener('input', function () {
      var digits = display.value.replace(/\D/g, '').slice(0, 8);
      var formatted = digits;
      if (digits.length > 4) formatted = digits.slice(0, 2) + '/' + digits.slice(2, 4) + '/' + digits.slice(4);
      else if (digits.length > 2) formatted = digits.slice(0, 2) + '/' + digits.slice(2);
      if (display.value !== formatted) {
        display.value = formatted;
        display.setSelectionRange(formatted.length, formatted.length);
      }
      syncDate(false);
    });
    display.addEventListener('blur', function () { syncDate(true); });
    display.addEventListener('keydown', function (event) {
      if (event.altKey && event.key === 'ArrowDown') {
        event.preventDefault();
        open();
      } else if (event.key === 'Escape') close();
    });
    toggle.addEventListener('pointerdown', function (event) { event.preventDefault(); });
    toggle.addEventListener('click', function () {
      if (panel.hidden) open();
      else close();
    });
    backdrop.addEventListener('click', close);
    renderCalendar();
    syncDate(false);
  }

  function initializeControl(control) {
    if (control.matches('select')) initializeSelect(control);
    else if (control.matches('input[type="date"]')) initializeDate(control);
  }

  function initializeForm(form) {
    form.querySelectorAll('select').forEach(initializeSelect);
    form.querySelectorAll('input[type="date"]').forEach(initializeDate);
  }

  window.CURAFormWidgets = {
    initializeControl: initializeControl,
    initializeForm: initializeForm
  };
  document.querySelectorAll('select.language-toggle').forEach(initializeSelect);
})();
