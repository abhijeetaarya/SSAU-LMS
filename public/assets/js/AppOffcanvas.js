/* AppOffcanvas.js (100% ES5 compatible)
 * Fixes:
 * 1) Blank offcanvas due to close/open race condition (queue open until hidden)
 * 2) Works in ES5 environments (no let/const, no async/await, no template literals)
 * 3) Cache-busting on ajax load
 */

window.AppOffcanvas = (function () {

  var $canvas = $();
  var $title  = $();
  var $body   = $();
  var $submit = $();

  var pendingOpen = null;
  var isTransitioning = false;

  if (typeof window.bootstrap === 'undefined' || !bootstrap.Offcanvas) {
    console.error('Bootstrap Offcanvas not found. Load bootstrap.bundle.min.js BEFORE AppOffcanvas.js');
    return { open: function(){}, close: function(){}, markClean: function(){}, closeSilently: function(){} };
  }

  var bs = null;

  function ensureDom() {
    $canvas = $('#offcanvasScroll');
    $title  = $('#offcanvasScrollLabel');
    $body   = $('#offcanvas_body');
    $submit = $('#offcanvas_submit');

    if (!$canvas.length) {
      console.error('#offcanvasScroll not found in DOM');
      return false;
    }
    return true;
  }

  function getBsInstance() {
    if (!ensureDom()) return null;

    if (!bs) {
      var opts = {
        backdrop: ($canvas.attr('data-bs-backdrop') === 'false') ? false : true,
        scroll:   ($canvas.attr('data-bs-scroll') === 'true') ? true : false,
        keyboard: true
      };
      bs = bootstrap.Offcanvas.getOrCreateInstance($canvas[0], opts);
    }
    return bs;
  }

  var state = { onSuccess: null, onLoaded: null, onSubmit: null, submitText: null };
  var isBusy = false;
  var isDirty = false;
  var allowCloseOnce = false;
  var isConfirmingDirty = false;

  function setWidth(size) {
    if ($canvas.length) $canvas.css('width', size || '75%');
  }

  function skeletonHTML() {
    return ''
      + '<div class="skeleton-wrap">'
      + '  <div class="skeleton-line sm"></div>'
      + '  <div class="row g-3">'
      + '    <div class="col-md-6"><div class="skeleton-line sm"></div><div class="skeleton-block"></div></div>'
      + '    <div class="col-md-6"><div class="skeleton-line sm"></div><div class="skeleton-block"></div></div>'
      + '    <div class="col-md-12"><div class="skeleton-line sm"></div><div class="skeleton-block"></div></div>'
      + '    <div class="col-md-6"><div class="skeleton-line sm"></div><div class="skeleton-block"></div></div>'
      + '    <div class="col-md-6"><div class="skeleton-line sm"></div><div class="skeleton-block"></div></div>'
      + '  </div>'
      + '</div>';
  }

  function setBusy(busy, message) {
    if (typeof message === 'undefined') message = 'Saving...';
    isBusy = !!busy;

    if ($canvas.length) $canvas.find('.btn-close').prop('disabled', isBusy);
    if ($submit.length) $submit.prop('disabled', isBusy);

    if (!$body.length) return;

    $body.find('.offcanvas-overlay').remove();

    if (isBusy) {
      var overlay = ''
        + '<div class="offcanvas-overlay">'
        + '  <div class="text-center">'
        + '    <div class="spinner-border" role="status" aria-hidden="true"></div>'
        + '    <div class="mt-2 text-muted">' + String(message) + '</div>'
        + '  </div>'
        + '</div>';
      $body.append(overlay);
    }
  }

  function initDirtyTracking() {
    isDirty = false;
    allowCloseOnce = false;

    var $form = $body.find('form#offcanvas_form');
    if (!$form.length) return;

    $form.data('initial', $form.serialize());

    $form.off('.dirty');
    $form.on('input.dirty change.dirty', 'input,select,textarea', function () {
      isDirty = ($form.serialize() !== $form.data('initial'));
    });

    $body.off('.dirtyextra');
    $body.on('change.dirtyextra', 'input[type=file]', function(){ isDirty = true; });
    $body.on('change.dirtyextra', '.select2, .select2-hidden-accessible', function(){ isDirty = true; });
  }

  function initFlatpickr() {
    if (typeof flatpickr === 'undefined') return;

    $body.find('.js-date').each(function () {
      if (this._flatpickr) this._flatpickr.destroy();
      var fp = flatpickr(this, { dateFormat: 'd-M-Y', allowInput: true });
      if (fp && fp.calendarContainer) fp.calendarContainer.style.zIndex = '1095';
    });

    $body.find('.js-datetime').each(function () {
      if (this._flatpickr) this._flatpickr.destroy();
      var fp = flatpickr(this, { enableTime: true, dateFormat: 'd-M-Y h:i K', time_24hr: false, allowInput: true });
      if (fp && fp.calendarContainer) fp.calendarContainer.style.zIndex = '1095';
    });
  }

  function initTimepicker() {
    if (!$.fn.timepicker) return;

    $body.find('.js-time').each(function () {
      var $el = $(this);
      try { if ($el.hasClass('ui-timepicker-input')) $el.timepicker('remove'); } catch(e) {}

      $el.removeClass('ui-timepicker-input');
      $el.removeData('timepicker');

      $el.timepicker({
        timeFormat: 'h:i A',
        interval: 12,
        minTime: '07:00am',
        maxTime: '07:00pm',
        dynamic: false,
        dropdown: true,
        scrollbar: true,
        appendTo: $canvas
      });
    });
  }
  
  function initSelect2() {
    if (!$.fn.select2) return;

    $body.find('select.js-select2').each(function () {
      var $el = $(this);

      // If already initialized, destroy to avoid duplicates
      try {
        if ($el.hasClass('select2-hidden-accessible')) {
          $el.select2('destroy');
        }
      } catch (e) {}

      $el.select2({
        width: '100%',
        dropdownParent: $canvas
      });
    });
  }
  
  function initPickersAfterRender() {
    setTimeout(function () {
      initFlatpickr();
      initTimepicker();
	  initSelect2();

      var $form = $body.find('form#offcanvas_form');
      if ($form.length) {
        $form.data('initial', $form.serialize());
        isDirty = false;
      }
    }, 0);
  }

  function destroyPickers() {
    $body.find('.js-date, .js-datetime').each(function () {
      if (this._flatpickr) this._flatpickr.destroy();
    });
    if ($.fn.timepicker) {
      try { $body.find('.js-time.ui-timepicker-input').timepicker('remove'); } catch(e) {}
    }
  }

  function applyErrors($form, errors) {
    if (!$form.length) return;

    $form.find('.is-invalid').removeClass('is-invalid');
    $form.find('.invalid-feedback').text('');

    $.each(errors || {}, function (field, msg) {
      var $field = $form.find('[name="' + field + '"], [name="' + field + '[]"]');
      $field.addClass('is-invalid');
      $form.find('.invalid-feedback[data-field="' + field + '"]').text(msg);
    });
  }

  function initGoogleAddressAutocomplete() {
    if (!window.gPlacesReady || !window.google || !google.maps || !google.maps.places) return;

    var el = $body.find('.js-address')[0];
    if (!el) return;
    if (el._gplaces) return;

    var ac = new google.maps.places.Autocomplete(el, {
      types: ['address'],
      componentRestrictions: { country: 'au' },
      fields: ['address_components', 'geometry', 'formatted_address', 'name']
    });

    el._gplaces = ac;
    ac.addListener('place_changed', function () {
      var place = ac.getPlace();
      if (!place || !place.address_components) return;

      var streetNumber = '';
      var route = '';
      var suburb = '';
      var state = '';
      var postcode = '';

      for (var i = 0; i < place.address_components.length; i++) {
        var comp = place.address_components[i];
        var types = comp.types;

        if (types.indexOf('street_number') !== -1) {
          streetNumber = comp.long_name;
        } else if (types.indexOf('route') !== -1) {
          route = comp.long_name;
        } else if (types.indexOf('locality') !== -1) {
          suburb = comp.long_name;
        } else if (types.indexOf('administrative_area_level_1') !== -1) {
          state = comp.short_name;
        } else if (types.indexOf('postal_code') !== -1) {
          postcode = comp.long_name;
        }
      }

      var streetAddress = streetNumber ? (streetNumber + ' ' + route) : route;

      var $form = $body.find('form#offcanvas_form');
      $form.find('[name="address"]').val(streetAddress).trigger('change');
      $form.find('[name="suburb"]').val(suburb).trigger('change');
      $form.find('[name="state"]').val(state).trigger('change');
      $form.find('[name="postcode"]').val(postcode).trigger('change');
    });
  }

  // ----------- CORE: ES5 open() (NO async/await) -----------
  function open(opts) {
    if (typeof opts === 'undefined') opts = {};

    var inst = getBsInstance();
    if (!inst) return;

    // If open or transitioning => queue it and close first (prevents blank body)
    if (isTransitioning || ($canvas && $canvas.hasClass('show'))) {
      pendingOpen = opts;
      try { inst.hide(); } catch (e) {}
      return;
    }

    var title      = opts.title;
    var url        = opts.url;
    var method     = (opts.method || 'GET').toUpperCase();
    var postData   = opts.postData || {};
    var size       = opts.size || '75%';
    var onSuccess  = opts.onSuccess || null;
    var onLoaded   = opts.onLoaded || null;
    var onSubmit   = opts.onSubmit || null;
    var submitText = opts.submitText || null;

    state.onSuccess  = onSuccess;
    state.onLoaded   = onLoaded;
    state.onSubmit   = onSubmit;
    state.submitText = submitText;

    setWidth(size);

    $title.text(title || '...');
    $submit.hide().prop('disabled', true).text('Submit');

    $body.html(skeletonHTML());
    inst.show();

    // cache bust
    var data = $.extend({}, postData, { _ts: new Date().getTime() });

    var ajaxOpts = {
      type: method,
      url: url,
      cache: false
    };

    if (method === 'POST') {
      ajaxOpts.data = data;
    } else {
      ajaxOpts.data = { _ts: new Date().getTime() };
    }

    $.ajax(ajaxOpts)
      .done(function (html) {
        $body.html(html);

        initDirtyTracking();
        try { initGoogleAddressAutocomplete(); } catch(e) {}

        initPickersAfterRender();

        var hasForm = ($body.find('form#offcanvas_form').length > 0);
        $submit.toggle(hasForm).prop('disabled', false);

        $submit.text(submitText || 'Submit');

        setTimeout(function () {
          $body.find('input:visible,select:visible,textarea:visible')
            .not('.js-date,.js-datetime,.js-time')
            .first()
            .trigger('focus');
        }, 80);

        if (typeof state.onLoaded === 'function') state.onLoaded();
      })
      .fail(function () {
        $body.html('<div class="alert alert-danger mb-0">Failed to load content.</div>');
        $submit.hide();
      });
  }

  function close() {
    var inst = getBsInstance();
    if (!inst) return;
    inst.hide();
  }

  function markClean() {
    if (!ensureDom()) { isDirty = false; return; }
    var $form = $body.find('form#offcanvas_form');
    isDirty = false;
    allowCloseOnce = false;
    if ($form.length) $form.data('initial', $form.serialize());
  }

  function closeSilently() {
    allowCloseOnce = true;
    close();
  }

  // Bind events
  $(function () {
    if (!ensureDom()) return;

    $canvas.on('show.bs.offcanvas', function () { isTransitioning = true; });
    $canvas.on('shown.bs.offcanvas', function () { isTransitioning = false; });

    $canvas.on('hide.bs.offcanvas', function (e) {
      isTransitioning = true;

      if (isBusy) { e.preventDefault(); return; }
      if (allowCloseOnce) { allowCloseOnce = false; return; }

      if (isDirty) {
        e.preventDefault();
        isTransitioning = false;
        if (isConfirmingDirty) return;
        isConfirmingDirty = true;
        $.confirm({
          title: 'Unsaved changes',
          content: 'You have unsaved changes. Do you want to discard them?',
          icon: 'fa fa-exclamation-triangle',
          type: 'orange',
          theme: 'modern',
          closeIcon: true,
          animation: 'scale',
          onClose: function () { isConfirmingDirty = false; },
          buttons: {
            cancel: { text: 'Keep editing', btnClass: 'btn-secondary' },
            confirm: {
              text: 'Discard & Close',
              btnClass: 'btn-danger',
              action: function () {
                isDirty = false;
                allowCloseOnce = true;
                setTimeout(function () { close(); }, 50);
              }
            }
          }
        });
      }
    });

    $(document).on('change', '#offcanvas_body .js-date, #offcanvas_body .js-datetime, #offcanvas_body .js-time', function () {
      isDirty = true;
    });

    // cleanup + reopen queued
    $canvas.on('hidden.bs.offcanvas', function () {
      setBusy(false);
      isDirty = false;
      allowCloseOnce = false;
      isConfirmingDirty = false;

      try { $body.find('.select2-hidden-accessible').select2('destroy'); } catch(e) {}
      destroyPickers();

      $title.text('TITLE WILL COME HERE');
      $body.empty();

      $submit.prop('disabled', false).text('Submit').show();

      state.onSuccess  = null;
      state.onLoaded   = null;
      state.onSubmit   = null;
      state.submitText = null;

      isTransitioning = false;

      // IMPORTANT: reopen queued open after cleanup finishes
      if (pendingOpen) {
        var next = pendingOpen;
        pendingOpen = null;
        setTimeout(function(){ open(next); }, 0);
      }
    });

    // submit button
    $(document).on('click', '#offcanvas_submit', function (e) {
      e.preventDefault();
      e.stopPropagation();

      if (typeof state.onSubmit === 'function') {
        try { return state.onSubmit(); } catch (err) { console.error(err); return false; }
      }

      return submitForm({ keepOpen: false });
    });

    $(document).on('click', '[data-offcanvas-save-continue]', function (e) {
      e.preventDefault();
      submitForm({ keepOpen: true });
    });

    $(document).on('submit', '#offcanvas_form', function (e) {
      e.preventDefault();
      e.stopPropagation();
      return submitForm({ keepOpen: false });
    });

  });

  function submitForm(opt) {
    if (typeof opt === 'undefined') opt = {};
    var keepOpen = !!opt.keepOpen;

    if (isBusy) return false;

    var $form = $body.find('form#offcanvas_form');
    if (!$form.length) return false;

    $form.find('.is-invalid').removeClass('is-invalid');
    $form.find('.invalid-feedback').text('');

    var url = $form.attr('action');

    if (typeof window.__appOffcanvasBeforeSubmit === 'function') {
      try { window.__appOffcanvasBeforeSubmit($form, { keepOpen: keepOpen }); } catch (e) {}
    }

    var fd = new FormData($form[0]);
    fd.append('_keep_open', keepOpen ? '1' : '0');

    $.ajax({
      type: 'POST',
      url: url,
      data: fd,
      processData: false,
      contentType: false,
      beforeSend: function () {
        setBusy(true, 'Saving...');
        $submit.text('Saving...');
      },
      success: function (res) {
        var isValidationFail = (res && res.error === "Yes");

        if (!isValidationFail) {
          isDirty = false;

          if (keepOpen) {
            setBusy(false);
            $submit.text(state.submitText || 'Submit');
            $form.data('initial', $form.serialize());
            if (typeof state.onSuccess === 'function') state.onSuccess(res);
            return;
          }

          setBusy(false);
          close();
          if (typeof state.onSuccess === 'function') state.onSuccess(res);
          return;
        }

        if (isValidationFail && res && res.errors) {
          setBusy(false);
          $submit.text(state.submitText || 'Submit');
          applyErrors($form, res.errors);
          return;
        }

        setBusy(false);
        $submit.text(state.submitText || 'Submit');
        $.alert({ title: 'Error', content: (res && res.message) ? res.message : 'Something went wrong', type: 'red' });
      },
      error: function () {
        setBusy(false);
        $submit.text(state.submitText || 'Submit');
        $.alert({ title: 'Server error', content: 'Request failed. Please try again.', type: 'red' });
      }
    });

    return false;
  }

  return {
    open: open,
    close: close,
    markClean: markClean,
    closeSilently: closeSilently
  };

})();
