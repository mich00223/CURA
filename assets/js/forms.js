(function () {
  'use strict';

  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var iconPaths = {
    user: '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
    phone: '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.4 19.4 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7l.5 2.8a2 2 0 0 1-.6 1.7L7.7 9.5a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 1.7-.6l2.8.5a2 2 0 0 1 1.5 2.8z"/>',
    lock: '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
    calendar: '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    'map-pin': '<path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0z"/><circle cx="12" cy="10" r="2.5"/>',
    search: '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>',
    check: '<path d="m5 12 4 4L19 6"/>',
    alert: '<circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/>',
    eye: '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    'eye-off': '<path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.5 15.5 0 0 1-3.1 3.9M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.4 0 2.7-.4 3.8-1"/>'
  };

  function svg(name, size, className) {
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
    node.setAttribute('focusable', 'false');
    node.setAttribute('class', className || 'ic');
    node.innerHTML = iconPaths[name] || iconPaths.user;
    return node;
  }

  function fieldIcon(control) {
    var name = (control.name || '').toLowerCase();
    var type = (control.type || '').toLowerCase();
    if (type === 'password' || /password|setup_key|^(current|new|new2)$/.test(name)) return 'lock';
    if (type === 'email' || name.indexOf('email') !== -1) return 'mail';
    if (type === 'tel' || /mobile|phone/.test(name)) return 'phone';
    if (type === 'date' || /birth|date/.test(name)) return 'calendar';
    if (/address|purok|barangay/.test(name)) return 'map-pin';
    if (type === 'search' || name === 'q') return 'search';
    return 'user';
  }

  function stripAsterisks() {
    var walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
    var textNode;
    while ((textNode = walker.nextNode())) {
      if (textNode.parentElement && textNode.parentElement.closest('script,style,textarea,pre,code')) continue;
      if (textNode.parentElement && textNode.parentElement.closest('label,.f-label,.field-label')) {
        textNode.nodeValue = textNode.nodeValue.replace(/\s*\*+\s*/g, ' ');
      }
    }
    document.querySelectorAll('input[placeholder]').forEach(function (input) {
      input.placeholder = input.placeholder.replace(/\*/g, '');
    });
  }

  function addDescription(control, errorId) {
    var ids = (control.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
    if (ids.indexOf(errorId) === -1) ids.push(errorId);
    control.setAttribute('aria-describedby', ids.join(' '));
  }

  function enhanceRawField(label) {
    if (label.classList.contains('form-field')) return;
    var control = label.querySelector('input:not([type="hidden"]):not([type="submit"]):not([type="button"]):not([type="checkbox"]):not([type="radio"]), select, textarea');
    if (!control) return;

    if (!control.id) control.id = 'cura-raw-' + Math.random().toString(36).slice(2);
    label.classList.add('raw-form-field');
    label.classList.add('form-field');
    var title = Array.prototype.find.call(label.children, function (child) {
      return child.tagName === 'SPAN' && !child.classList.contains('hint');
    });
    if (title) {
      title.textContent = title.textContent.replace(/\s*\*+\s*/g, ' ').trim();
      title.classList.add('f-label');
      title.id = control.id + '-label';
      title.htmlFor = control.id;
    }
    if (title && !control.required && !title.querySelector('.field-optional')) {
      title.appendChild(document.createTextNode(' '));
      var optional = document.createElement('small');
      optional.className = 'field-optional';
      optional.textContent = 'Optional';
      title.appendChild(optional);
    }
    if (control.matches('input,textarea') && control.type !== 'date' && !control.hasAttribute('placeholder')) control.placeholder = ' ';
    if (control.matches('select') || /^(date|time|datetime-local|month|week)$/.test(control.type)) label.classList.add('is-fixed-label');
    if (control.value && String(control.value).trim() !== '') label.classList.add('is-floating');

    var wrap = document.createElement('span');
    wrap.className = 'field-control';
    if (control.type === 'password') {
      wrap.classList.add('pwd-wrap');
      label.classList.add('password-field');
    }
    var iconNode = svg(fieldIcon(control), 17, 'ic field-icon');
    control.parentNode.insertBefore(wrap, control);
    if (title && title.parentNode === label) wrap.appendChild(title);
    wrap.appendChild(iconNode);
    wrap.appendChild(control);

    var error = document.createElement('small');
    error.className = 'field-error';
    error.id = (control.id || 'raw-field-' + Math.random().toString(36).slice(2)) + '-error';
    error.setAttribute('role', 'alert');
    error.setAttribute('aria-live', 'polite');
    label.appendChild(error);
    addDescription(control, error.id);
    control.setAttribute('data-form-control', '');
    control.classList.add('form-control');
    control.setAttribute('aria-invalid', 'false');

    if (control.type === 'password' && !wrap.querySelector('[data-password-toggle]')) {
      var toggle = document.createElement('button');
      toggle.type = 'button';
      toggle.className = 'pwd-toggle';
      toggle.setAttribute('data-password-toggle', '');
      toggle.setAttribute('aria-label', 'Show password');
      toggle.setAttribute('aria-controls', control.id);
      toggle.setAttribute('aria-pressed', 'false');
      toggle.appendChild(svg('eye', 19));
      wrap.appendChild(toggle);
    } else {
      var valid = document.createElement('span');
      valid.className = 'field-valid';
      valid.setAttribute('aria-hidden', 'true');
      valid.appendChild(svg('check', 17));
      wrap.appendChild(valid);
    }
  }

  function messageFor(control) {
    var value = control.value.trim();
    if (control.validity.valueMissing) return 'Please complete this field.';
    if (control.matches('select[data-custom-required="true"]') && !value) return 'Please complete this field.';
    if (control.matches('[data-date-picker]') && control.validity.customError) return control.validationMessage;
    if (control.validity.typeMismatch && control.type === 'email') return 'Enter a valid email address.';
    if (control.matches('[data-ph-phone]') && value && !/^(?:09\d{9}|\+639\d{9}|9\d{9})$/.test(value)) return 'Enter a valid Philippine mobile number.';
    if (control.type === 'password' && (control.validity.tooShort || control.validity.patternMismatch)) return 'Password must be at least 8 characters and contain a letter and a number.';
    if (control.validity.patternMismatch) return control.dataset.errorMessage || 'Enter a value in the requested format.';
    if (control.validity.tooShort) return 'Enter at least ' + control.minLength + ' characters.';
    if (control.validity.rangeUnderflow) return 'Choose a value on or after ' + control.min + '.';
    if (control.validity.rangeOverflow) return 'Choose a value on or before ' + control.max + '.';
    if (control.validity.badInput) return 'Enter a valid value.';
    return control.dataset.errorMessage || 'Check this value and try again.';
  }

  function updateField(control, showError) {
    var field = control.closest('.form-field,.raw-form-field,.f');
    if (!field) return true;
    var filled = control.type === 'checkbox' || control.type === 'radio' ? control.checked : String(control.value || '').trim() !== '';
    field.classList.toggle('is-floating', filled || control.type === 'date' || control.tagName === 'SELECT');
    if (control.matches('[data-ph-phone]')) {
      var mobile = control.value.trim();
      control.setCustomValidity(mobile && !/^(?:09\d{9}|\+639\d{9}|9\d{9})$/.test(mobile) ? 'Enter a valid Philippine mobile number.' : '');
    }
    var valid = control.checkValidity();
    if (control.matches('select[data-custom-required="true"]') && !control.value) valid = false;
    var invalid = showError && !valid;
    field.classList.toggle('has-error', invalid);
    field.classList.toggle('is-invalid', invalid);
    field.classList.toggle('is-valid', valid && filled);
    control.setAttribute('aria-invalid', invalid ? 'true' : 'false');
    var proxy = field.querySelector('.select-trigger');
    if (proxy) proxy.setAttribute('aria-invalid', invalid ? 'true' : 'false');
    var group = field.querySelector('.segmented-control');
    if (group) group.setAttribute('aria-invalid', invalid ? 'true' : 'false');
    var error = field.querySelector('.field-error');
    if (error) {
      if (proxy) addDescription(proxy, error.id);
      if (group) addDescription(group, error.id);
      error.replaceChildren();
      if (invalid) {
        error.appendChild(svg('alert', 15));
        var text = document.createElement('span');
        text.textContent = messageFor(control);
        error.appendChild(text);
      }
    }
    return valid;
  }

  function initPassword(control) {
    var field = control.closest('.form-field,.raw-form-field,.f');
    if (!field) return;
    var toggle = field.querySelector('[data-password-toggle],.pwd-toggle');
    if (!toggle) {
      var wrap = control.closest('.field-control,.pwd-wrap');
      if (!wrap) return;
      toggle = document.createElement('button');
      toggle.type = 'button';
      toggle.className = 'pwd-toggle';
      toggle.setAttribute('data-password-toggle', '');
      toggle.setAttribute('aria-controls', control.id);
      toggle.appendChild(svg('eye', 19));
      wrap.appendChild(toggle);
    }
    if (!control.id) control.id = 'cura-password-' + Math.random().toString(36).slice(2);
    toggle.setAttribute('aria-controls', control.id);
    toggle.setAttribute('aria-label', control.type === 'password' ? 'Show password' : 'Hide password');
    toggle.setAttribute('aria-pressed', control.type === 'text' ? 'true' : 'false');

    var strength = field.querySelector('.password-strength');
    var caps = field.querySelector('.caps-warning');
    var isNew = control.autocomplete === 'new-password' && !/2$/.test(control.name);
    if (isNew && !strength) {
      strength = document.createElement('span');
      strength.className = 'password-strength';
      strength.setAttribute('aria-live', 'polite');
      strength.innerHTML = '<span class="strength-track"><span class="strength-fill"></span></span><span class="strength-label">Password strength</span>';
      field.appendChild(strength);
    }
    if (!caps) {
      caps = document.createElement('small');
      caps.className = 'caps-warning';
      caps.hidden = true;
      caps.appendChild(svg('alert', 14));
      var capsText = document.createElement('span');
      capsText.textContent = 'Caps Lock is on';
      caps.appendChild(capsText);
      field.appendChild(caps);
    }
    control.addEventListener('keydown', function (event) {
      caps.hidden = !event.getModifierState || !event.getModifierState('CapsLock');
    });
    control.addEventListener('keyup', function (event) {
      caps.hidden = !event.getModifierState || !event.getModifierState('CapsLock');
    });
    control.addEventListener('blur', function () { caps.hidden = true; });
    if (strength) {
      control.addEventListener('input', function () {
        var value = control.value;
        var score = (value.length >= 8 ? 1 : 0) + (/[A-Za-z]/.test(value) && /\d/.test(value) ? 1 : 0) + (value.length >= 12 && /[^A-Za-z0-9]/.test(value) ? 1 : 0);
        var level = value.length === 0 ? '' : (score < 2 ? 'weak' : (score === 2 ? 'fair' : 'strong'));
        strength.dataset.strength = level;
        var text = strength.querySelector('.strength-label');
        if (text) text.textContent = level ? level.charAt(0).toUpperCase() + level.slice(1) : 'Password strength';
      });
    }
  }

  function initOtp(form) {
    var boxes = Array.prototype.slice.call(form.querySelectorAll('.otp-digit'));
    var hidden = form.querySelector('input[name="code"]');
    if (!boxes.length || !hidden) return;
    function sync() { hidden.value = boxes.map(function (box) { return box.value; }).join(''); }
    boxes.forEach(function (box, index) {
      box.addEventListener('input', function () {
        box.value = box.value.replace(/\D/g, '').slice(-1);
        sync();
        if (box.value && boxes[index + 1]) boxes[index + 1].focus();
        if (hidden.value.length === boxes.length) form.dataset.otpComplete = 'true';
      });
      box.addEventListener('keydown', function (event) {
        if (event.key === 'Backspace' && !box.value && boxes[index - 1]) boxes[index - 1].focus();
        if (event.key === 'ArrowLeft' && boxes[index - 1]) { event.preventDefault(); boxes[index - 1].focus(); }
        if (event.key === 'ArrowRight' && boxes[index + 1]) { event.preventDefault(); boxes[index + 1].focus(); }
      });
      box.addEventListener('paste', function (event) {
        var pasted = (event.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, boxes.length);
        if (!pasted) return;
        event.preventDefault();
        pasted.split('').forEach(function (digit, digitIndex) { if (boxes[digitIndex]) boxes[digitIndex].value = digit; });
        sync();
        boxes[Math.min(pasted.length, boxes.length) - 1].focus();
      });
    });
    form.addEventListener('submit', sync, true);
  }

  function initForm(form) {
    var method = (form.method || 'get').toLowerCase();
    if (method === 'post') form.noValidate = true;
    form.querySelectorAll('label.f').forEach(enhanceRawField);
    if (window.CURAFormWidgets) window.CURAFormWidgets.initializeForm(form);

    var purokSelect = form.querySelector('select[name="purok"]');
    var otherPurok = form.querySelector('[data-purok-other] input[name="purok_other"]');
    if (purokSelect && otherPurok) {
      var otherPurokWrap = otherPurok.closest('[data-purok-other]');
      var syncOtherPurok = function () {
        var showOther = purokSelect.value === '__other__';
        otherPurokWrap.hidden = !showOther;
        otherPurok.required = showOther;
        var optionalTag = otherPurok.closest('.form-field').querySelector('.field-optional');
        if (optionalTag) optionalTag.remove();
        if (!showOther) {
          otherPurok.value = '';
          otherPurok.removeAttribute('aria-invalid');
        }
      };
      syncOtherPurok();
      purokSelect.addEventListener('change', syncOtherPurok);
    }

    var getControls = function () { return Array.prototype.slice.call(form.querySelectorAll('input,select,textarea')).filter(function (control) {
      return !/^(hidden|submit|button|reset|image|file)$/.test(control.type || '') && !control.disabled;
    }); };
    var controls = getControls();
    controls.forEach(function (control) {
      control.setAttribute('data-form-control', '');
      if (control.type === 'password') initPassword(control);
      var field = control.closest('.form-field,.raw-form-field,.f');
      if (field) {
        var title = field.querySelector('.f-label');
        var requiredControl = control.required || control.dataset.customRequired === 'true';
        if (title && !requiredControl && !title.querySelector('.field-optional')) {
          var optional = document.createElement('small');
          optional.className = 'field-optional';
          optional.textContent = 'Optional';
          title.appendChild(optional);
        }
        var error = field.querySelector('.field-error');
        if (!error) {
          error = document.createElement('small');
          error.className = 'field-error';
          error.id = (control.id || 'cura-field-' + Math.random().toString(36).slice(2)) + '-error';
          error.setAttribute('role', 'alert');
          error.setAttribute('aria-live', 'polite');
          field.appendChild(error);
        }
        addDescription(control, error.id);
        var serverError = control.dataset.serverError || field.dataset.serverError;
        if (serverError) {
          field.classList.add('has-error');
          control.setAttribute('aria-invalid', 'true');
          var serverProxy = field.querySelector('.select-trigger,.segmented-control');
          if (serverProxy) {
            serverProxy.setAttribute('aria-invalid', 'true');
            addDescription(serverProxy, error.id);
          }
          if (error) {
            error.replaceChildren(svg('alert', 15));
            var serverText = document.createElement('span');
            serverText.textContent = serverError;
            error.appendChild(serverText);
          }
        }
      }
      if (!serverError) updateField(control, false);
    });

    form.addEventListener('focusin', function (event) {
      if (event.target.matches('input,select,textarea')) updateField(event.target, false);
    });
    form.addEventListener('focusout', function (event) {
      if (event.target.matches('input,select,textarea') && event.target.dataset.touched === 'true') updateField(event.target, true);
    });
    form.addEventListener('input', function (event) {
      if (!event.target.matches('input,select,textarea')) return;
      event.target.dataset.touched = 'true';
      updateField(event.target, true);
    });
    form.addEventListener('change', function (event) {
      if (!event.target.matches('input,select,textarea')) return;
      event.target.dataset.touched = 'true';
      updateField(event.target, true);
    });

    form.addEventListener('change', function (event) {
      var radio = event.target;
      if (!radio.matches('input[type="radio"][required]')) return;
      var selected = form.querySelector('input[type="radio"][name="' + radio.name.replace(/"/g, '\\"') + '"][required]:checked');
      if (selected) {
        form.querySelectorAll('input[type="radio"][name="' + radio.name.replace(/"/g, '\\"') + '"][required]').forEach(function (member) {
          member.setAttribute('aria-invalid', 'false');
        });
        var groupError = form.querySelector('#time-slot-error');
        if (groupError) groupError.replaceChildren();
        var slots = form.querySelector('#slots');
        if (slots) slots.classList.remove('has-error');
      }
    });

    var password = form.querySelector('input[type="password"][name="new"],input[type="password"][name="password"]');
    var confirmation = form.querySelector('input[type="password"][name="new2"],input[type="password"][name="password2"]');
    if (password && confirmation) {
      function checkPasswordMatch() {
        confirmation.setCustomValidity(confirmation.value && confirmation.value !== password.value ? 'Passwords do not match.' : '');
        if (confirmation.dataset.touched === 'true') updateField(confirmation, true);
      }
      password.addEventListener('input', checkPasswordMatch);
      confirmation.addEventListener('input', checkPasswordMatch);
    }

    form.querySelectorAll('textarea').forEach(function (area) {
      function grow() {
        area.style.height = 'auto';
        area.style.height = Math.min(area.scrollHeight, 360) + 'px';
      }
      area.addEventListener('input', grow);
      grow();
    });

    initOtp(form);

    if (method === 'post') {
      form.addEventListener('submit', function (event) {
        if (form.dataset.submitting === 'true') {
          event.preventDefault();
          return;
        }
        var confirmMessage = form.getAttribute('data-confirm');
        if (confirmMessage && !window.confirm(confirmMessage)) {
          event.preventDefault();
          return;
        }
        var valid = true;
        getControls().forEach(function (control) {
          if (control.matches('[data-ph-phone]')) {
            var phoneDigits = control.value.replace(/\D/g, '');
            if (/^(?:09|9)\d{9}$/.test(phoneDigits)) {
              control.value = '+63' + phoneDigits.replace(/^0/, '');
            }
          }
          control.dataset.touched = 'true';
          if (!updateField(control, true)) valid = false;
        });
        if (password && confirmation) {
          confirmation.setCustomValidity(confirmation.value && confirmation.value !== password.value ? 'Passwords do not match.' : '');
        }
        var checkboxes = Array.prototype.slice.call(form.querySelectorAll('input[type="checkbox"][required]'));
        checkboxes.forEach(function (checkbox) {
          var label = checkbox.closest('label');
          var field = label && label.parentElement.classList.contains('consent-field') ? label.parentElement : label;
          if (field) {
            field.classList.toggle('has-error', !checkbox.checked);
            var error = field.querySelector('.field-error');
            if (error) {
              error.replaceChildren();
              if (!checkbox.checked) {
                error.appendChild(svg('alert', 15));
                var text = document.createElement('span');
                text.textContent = 'Please review and accept this notice to continue.';
                error.appendChild(text);
              }
            }
          }
          checkbox.setAttribute('aria-invalid', checkbox.checked ? 'false' : 'true');
          if (field && field.querySelector('.field-error')) addDescription(checkbox, field.querySelector('.field-error').id);
          if (!checkbox.checked) valid = false;
        });
        var slots = form.querySelector('#slots');
        var timeRadios = form.querySelectorAll('input[type="radio"][name="time"]');
        var hasSelectedTime = Array.prototype.some.call(timeRadios, function (radio) { return radio.checked; });
        if (slots && !hasSelectedTime) {
          valid = false;
          timeRadios.forEach(function (radio) {
            radio.setAttribute('aria-invalid', 'true');
            var groupError = form.querySelector('#time-slot-error');
            if (groupError) addDescription(radio, groupError.id);
          });
          var groupError = form.querySelector('#time-slot-error');
          if (groupError) {
            groupError.replaceChildren(svg('alert', 15));
            var radioMessage = document.createElement('span');
            radioMessage.textContent = timeRadios.length ? 'Choose an available time slot.' : 'No available times are shown. Choose another service or date.';
            groupError.appendChild(radioMessage);
          }
          slots.classList.add('has-error');
        }
        if (!valid) {
          event.preventDefault();
          var firstInvalid = form.querySelector('[aria-invalid="true"], input[type="checkbox"][required]:not(:checked)');
          if (firstInvalid) {
            if (firstInvalid.matches('select.select-native')) {
              var selectProxy = firstInvalid.closest('.form-field').querySelector('.select-trigger,.segmented-option');
              if (selectProxy) selectProxy.focus();
            } else firstInvalid.focus();
          }
          else if (form.querySelector('#time-slot-error')) {
            var dateInput = form.querySelector('#date');
            if (dateInput) dateInput.focus();
          }
          form.querySelectorAll('.has-error').forEach(function (field) {
            if (!reduceMotion) {
              field.classList.remove('shake');
              void field.offsetWidth;
              field.classList.add('shake');
            }
          });
          return;
        }
        form.dataset.submitting = 'true';
        form.classList.add('is-submitting');
        var submitter = event.submitter || form.querySelector('button[type="submit"],button:not([type])');
        if (submitter && !submitter.disabled && !submitter.classList.contains('no-disable')) {
          submitter.disabled = true;
          submitter.setAttribute('aria-busy', 'true');
          submitter.dataset.originalContent = submitter.innerHTML;
          submitter.innerHTML = '<span class="form-spinner" aria-hidden="true"></span>Saving…';
        }
      }, true);
    }
  }

  stripAsterisks();
  document.querySelectorAll('form').forEach(initForm);
  if ('MutationObserver' in window) {
    var dynamicFields = new MutationObserver(function (records) {
      records.forEach(function (record) {
        record.addedNodes.forEach(function (node) {
          if (node.nodeType !== Node.ELEMENT_NODE) return;
          var labels = [];
          if (node.matches('label.f')) labels.push(node);
          labels = labels.concat(Array.prototype.slice.call(node.querySelectorAll('label.f')));
          labels.forEach(function (label) {
            var control = label.querySelector('input:not([type="hidden"]):not([type="submit"]):not([type="button"]):not([type="checkbox"]):not([type="radio"]), select, textarea');
            enhanceRawField(label);
            if (control && control.type === 'password') initPassword(control);
            if (control && window.CURAFormWidgets) window.CURAFormWidgets.initializeControl(control);
          });
          if (window.CURAFormWidgets) {
            if (node.matches('select,input[type="date"]')) window.CURAFormWidgets.initializeControl(node);
            node.querySelectorAll('select,input[type="date"]').forEach(function (control) {
              window.CURAFormWidgets.initializeControl(control);
            });
          }
        });
      });
    });
    dynamicFields.observe(document.body, { childList: true, subtree: true });
  }
  document.querySelectorAll('.toast,.alert').forEach(function (message) {
    if (message.querySelector('svg')) return;
    var type = /error|bad/i.test(message.className) ? 'alert' : 'check';
    message.insertBefore(svg(type, 17), message.firstChild);
  });

  document.addEventListener('click', function (event) {
    var toggle = event.target.closest('[data-password-toggle],.pwd-toggle');
    if (!toggle) return;
    event.preventDefault();
    event.stopPropagation();
    var input = document.getElementById(toggle.getAttribute('aria-controls'));
    if (!input) return;
    var start = input.selectionStart;
    var end = input.selectionEnd;
    var visible = input.type === 'password';
    toggle.classList.add('is-switching');
    window.setTimeout(function () {
      input.type = visible ? 'text' : 'password';
      toggle.replaceChildren(svg(visible ? 'eye-off' : 'eye', 19));
      toggle.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
      toggle.setAttribute('aria-pressed', visible ? 'true' : 'false');
      toggle.classList.remove('is-switching');
      input.focus();
      if (typeof start === 'number' && typeof end === 'number') input.setSelectionRange(start, end);
    }, 90);
  });

  document.addEventListener('mousedown', function (event) {
    if (event.target.closest('[data-password-toggle],.pwd-toggle')) event.preventDefault();
  });

  document.querySelectorAll('input[data-ph-phone], input[name="mobile"][type="tel"]').forEach(function (input) {
    input.addEventListener('input', function () {
      var digits = input.value.replace(/\D/g, '').slice(0, 11);
      input.value = digits.length === 11 && digits.indexOf('09') === 0 ? digits.slice(1) : digits;
    });
  });

  window.addEventListener('pageshow', function () {
    document.querySelectorAll('form.is-submitting').forEach(function (form) {
      form.dataset.submitting = 'false';
      form.classList.remove('is-submitting');
      form.querySelectorAll('[aria-busy="true"]').forEach(function (button) {
        button.disabled = false;
        button.removeAttribute('aria-busy');
        if (button.dataset.originalContent) button.innerHTML = button.dataset.originalContent;
      });
    });
  });
})();
