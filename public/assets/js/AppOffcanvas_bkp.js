window.AppOffcanvas = (function () {

  // IMPORTANT: don't assume DOM exists at file load time
  let $canvas = $();
  let $title  = $();
  let $body   = $();
  let $submit = $();

  if (typeof window.bootstrap === 'undefined' || !bootstrap.Offcanvas) {
    console.error('Bootstrap Offcanvas not found. Load bootstrap.bundle.min.js BEFORE AppOffcanvas.js');
    return { open: function(){}, close: function(){} };
  }

  let bs = null;

  function ensureDom() {
    // refresh references (safe even if already loaded)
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

    // create once, safely
    if (!bs) {
      // ensure config object exists (extra safety)
      const opts = {
        backdrop: $canvas.attr('data-bs-backdrop') === 'false' ? false : true,
        scroll:   $canvas.attr('data-bs-scroll') === 'true' ? true : false,
        keyboard: true
      };
      bs = bootstrap.Offcanvas.getOrCreateInstance($canvas[0], opts);
    }
    return bs;
  }

  let state = { onSuccess: null, onLoaded: null };
  let isBusy = false;
  let isDirty = false;
  let allowCloseOnce = false;

  function setWidth(size) { if ($canvas.length) $canvas.css('width', size || '75%'); }

  function skeletonHTML() {
    return `
      <div class="skeleton-wrap">
        <div class="skeleton-line sm"></div>
        <div class="row g-3">
          <div class="col-md-6"><div class="skeleton-line sm"></div><div class="skeleton-block"></div></div>
          <div class="col-md-6"><div class="skeleton-line sm"></div><div class="skeleton-block"></div></div>
          <div class="col-md-12"><div class="skeleton-line sm"></div><div class="skeleton-block"></div></div>
          <div class="col-md-6"><div class="skeleton-line sm"></div><div class="skeleton-block"></div></div>
          <div class="col-md-6"><div class="skeleton-line sm"></div><div class="skeleton-block"></div></div>
        </div>
      </div>
    `;
  }

  function setBusy(busy, message = 'Saving...') {
    isBusy = busy;

    if ($canvas.length) $canvas.find('.btn-close').prop('disabled', busy);
    if ($submit.length) $submit.prop('disabled', busy);

    if (!$body.length) return;

    $body.find('.offcanvas-overlay').remove();
    if (busy) {
      $body.append(`
        <div class="offcanvas-overlay">
          <div class="text-center">
            <div class="spinner-border" role="status" aria-hidden="true"></div>
            <div class="mt-2 text-muted">${message}</div>
          </div>
        </div>
      `);
    }
  }

  function initDirtyTracking() {
    isDirty = false;
    allowCloseOnce = false;

    const $form = $body.find('form#offcanvas_form');
    if (!$form.length) return;

    $form.data('initial', $form.serialize());

    $form.off('.dirty');
    $form.on('input.dirty change.dirty', 'input,select,textarea', function () {
      isDirty = ($form.serialize() !== $form.data('initial'));
    });

    $body.off('.dirtyextra');
    $body.on('change.dirtyextra', 'input[type=file]', () => { isDirty = true; });
    $body.on('change.dirtyextra', '.select2, .select2-hidden-accessible', () => { isDirty = true; });
  }

  function initFlatpickr() {
    if (typeof flatpickr === 'undefined') return;

    $body.find('.js-date').each(function () {
      if (this._flatpickr) this._flatpickr.destroy();
      flatpickr(this, { dateFormat: 'd-M-Y', allowInput: true });
    });

    $body.find('.js-datetime').each(function () {
      if (this._flatpickr) this._flatpickr.destroy();
      flatpickr(this, { enableTime: true, dateFormat: 'd-M-Y h:i K', time_24hr: false, allowInput: true });
    });
  }

  function initTimepicker() {
    if (!$.fn.timepicker) return;

    $body.find('.js-time').each(function () {
      const $el = $(this);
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

  function initPickersAfterRender() {
    requestAnimationFrame(() => {
      initFlatpickr();
      initTimepicker();
    });
  }

  function destroyPickers() {
    $body.find('.js-date, .js-datetime').each(function () {
      if (this._flatpickr) this._flatpickr.destroy();
    });
    if ($.fn.timepicker) {
      $body.find('.js-time.ui-timepicker-input').timepicker('remove');
    }
  }

  function applyErrors($form, errors) {
    if (!$form.length) return;

    $form.find('.is-invalid').removeClass('is-invalid');
    $form.find('.invalid-feedback').text('');

    $.each(errors || {}, function (field, msg) {
      const $field = $form.find(`[name="${field}"], [name="${field}[]"]`);
      $field.addClass('is-invalid');
      $form.find(`.invalid-feedback[data-field="${field}"]`).text(msg);
    });
  }

  // ===== your google places helpers stay the same =====
  // parseGPlace(), fillIfExists(), initGoogleAddressAutocomplete()
  // (keep them exactly as you have)

  async function open({ title, url, method = 'GET', postData = {}, size = '75%', onSuccess = null, onLoaded = null } = {}) {
    const inst = getBsInstance();
    if (!inst) return;

    state.onSuccess = onSuccess;
    state.onLoaded  = onLoaded;

    setWidth(size);

    $title.text(title || '...');
    $submit.hide().prop('disabled', true).text('Submit');

    $body.html(skeletonHTML());
    inst.show();

    try {
      let html = '';
      if ((method || 'GET').toUpperCase() === 'POST') {
        html = await $.ajax({ type: 'POST', url: url, data: postData });
      } else {
        html = await $.get(url);
      }

      $body.html(html);

      initDirtyTracking();
      try { initGoogleAddressAutocomplete(); } catch(e) {}

      initPickersAfterRender();

      const hasForm = $body.find('form#offcanvas_form').length > 0;
      $submit.toggle(hasForm).prop('disabled', false);

      setTimeout(() => {
        $body.find('input:visible,select:visible,textarea:visible')
          .not('.js-date,.js-datetime,.js-time')
          .first()
          .trigger('focus');
      }, 80);

      if (typeof state.onLoaded === 'function') state.onLoaded();

    } catch (e) {
      $body.html(`<div class="alert alert-danger mb-0">Failed to load content.</div>`);
      $submit.hide();
    }
  }

  function close() {
    const inst = getBsInstance();
    if (!inst) return;
    inst.hide();
  }

  // Bind events ONLY when DOM exists
  $(function () {
    if (!ensureDom()) return;

    $canvas.on('hide.bs.offcanvas', function (e) {
      if (isBusy) { e.preventDefault(); return; }
      if (allowCloseOnce) { allowCloseOnce = false; return; }

      if (isDirty) {
        e.preventDefault();
        $.confirm({
          title: 'Unsaved changes',
          content: 'You have unsaved changes. Do you want to discard them?',
          icon: 'fa fa-exclamation-triangle',
          type: 'orange',
          theme: 'modern',
          closeIcon: true,
          animation: 'scale',
          buttons: {
            cancel: { text: 'Keep editing', btnClass: 'btn-secondary' },
            confirm: {
              text: 'Discard & Close',
              btnClass: 'btn-danger',
              action: function () {
                allowCloseOnce = true;
                close();
              }
            }
          }
        });
      }
    });

    $(document).on('change', '#offcanvas_body .js-date, #offcanvas_body .js-datetime, #offcanvas_body .js-time', function () {
      isDirty = true;
    });

    $canvas.on('hidden.bs.offcanvas', function () {
      setBusy(false);
      isDirty = false;
      allowCloseOnce = false;

      try { $body.find('.select2-hidden-accessible').select2('destroy'); } catch(e) {}
      destroyPickers();

      $title.text('TITLE WILL COME HERE');
      $body.empty();

      $submit.prop('disabled', false).text('Submit').show();

      state.onSuccess = null;
      state.onLoaded  = null;
    });

    $(document).on('click', '#offcanvas_submit', function () {
      submitForm({ keepOpen: false });
    });

    $(document).on('click', '[data-offcanvas-save-continue]', function (e) {
      e.preventDefault();
      submitForm({ keepOpen: true });
    });
  });

  function submitForm({ keepOpen }) {
    const $form = $body.find('form#offcanvas_form');
    if (!$form.length) return;

    $form.find('.is-invalid').removeClass('is-invalid');
    $form.find('.invalid-feedback').text('');

    const url = $form.attr('action');
    const fd  = new FormData($form[0]);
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
        const isValidationFail = (res && res.error === "Yes");

        if (!isValidationFail) {
          isDirty = false;

          if (keepOpen) {
            setBusy(false);
            $submit.text('Submit');
            $form.data('initial', $form.serialize());
            if (typeof state.onSuccess === 'function') state.onSuccess(res);
            return;
          }

          setBusy(false);
          close();
          if (typeof state.onSuccess === 'function') state.onSuccess(res);
          return;
        }

        if (isValidationFail && res.errors) {
          setBusy(false);
          $submit.text('Submit');
          applyErrors($form, res.errors);
          return;
        }

        setBusy(false);
        $submit.text('Submit');
        $.alert({ title: 'Error', content: (res?.message || 'Something went wrong'), type: 'red' });
      },
      error: function () {
        setBusy(false);
        $submit.text('Submit');
        $.alert({ title: 'Server error', content: 'Request failed. Please try again.', type: 'red' });
      }
    });
  }

  return { open, close };

})();
