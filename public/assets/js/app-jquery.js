/**
 * ==========================================
 *  CSRF HELPER
 * ==========================================
 * Assumes two <meta> tags:
 *   <meta name="csrf-token-name"  content="csrf_test_name">
 *   <meta name="csrf-token-value" content="xxxxxxxxxx">
 */

const CSRF = {
    name: $('meta[name="csrf-token-name"]').attr('content') || null,
    value: $('meta[name="csrf-token-value"]').attr('content') || null,

    asObject() {
        if (!this.name || !this.value) return null;
        const data = {};
        data[this.name] = this.value;
        return data;
    },

    updateMeta() {
        if (!this.name || !this.value) return;
        $('meta[name="csrf-token-name"]').attr('content', this.name);
        $('meta[name="csrf-token-value"]').attr('content', this.value);
    },

    /**
     * Support both formats:
     *   - { csrf: { token, hash } }
     *   - { csrf_token_name, csrf_token_value }
     */
    updateFromResponse(resp) {
        if (!resp) return;

        let name = null;
        let value = null;

        if (resp.csrf && resp.csrf.token && resp.csrf.hash) {
            name  = resp.csrf.token;
            value = resp.csrf.hash;
        } else if (resp.csrf_token_name && resp.csrf_token_value) {
            name  = resp.csrf_token_name;
            value = resp.csrf_token_value;
        }

        if (!name || !value) return;

        this.name  = name;
        this.value = value;
        this.updateMeta();
    },

    /**
     * Inject CSRF into jQuery ajax settings for non-GET requests.
     */
    injectInto(settings) {
        const method = (settings.type || settings.method || 'GET').toUpperCase();
        if (!/^(POST|PUT|PATCH|DELETE)$/i.test(method)) {
            return;
        }

        const csrfData = this.asObject();
        if (!csrfData) return;

        // FormData
        if (settings.data instanceof FormData) {
            Object.entries(csrfData).forEach(([k, v]) => {
                if (!settings.data.has(k)) {
                    settings.data.append(k, v);
                }
            });
            return;
        }

        // String (query string)
        if (typeof settings.data === 'string') {
            const qs = $.param(csrfData);
            settings.data = settings.data
                ? settings.data + '&' + qs
                : qs;
            return;
        }

        // Object or null → let jQuery encode
        if (typeof settings.data === 'object' || !settings.data) {
            settings.data = $.extend({}, settings.data || {}, csrfData);
        }
    }
};


/**
 * ==========================================
 *  GLOBAL ALERT WRAPPER
 * ==========================================
 * Uses your existing show_error_alert() if present,
 * otherwise falls back to window.alert.
 */
function showAjaxError(title, msg) {
    if (typeof show_error_alert === 'function') {
        show_error_alert(title, msg);
    } else {
        alert((title ? title + ': ' : '') + msg);
    }
}


/**
 * ==========================================
 *  GLOBAL jQuery AJAX SETUP
 * ==========================================
 * 1) Attach CSRF to all non-GET requests
 * 2) Auto-refresh CSRF token from JSON responses
 * 3) Global HTTP-level error handler
 */

$.ajaxSetup({
    beforeSend: function (jqXHR, settings) {
        // Inject CSRF for non-GET/HEAD/etc.
        CSRF.injectInto(settings);
    }
});

$(document).ajaxSuccess(function (event, xhr /*, settings */) {
    const contentType = xhr.getResponseHeader('Content-Type') || '';

    if (contentType.indexOf('application/json') !== -1) {
        try {
            const res = JSON.parse(xhr.responseText);
            CSRF.updateFromResponse(res);
        } catch (e) {
            // Not JSON or parse error; ignore
        }
    }
});

/**
 * Global AJAX error handler
 * Gets called AFTER individual $.ajax error callbacks.
 */
$(document).ajaxError(function (event, jqXHR, ajaxSettings, thrownError) {

    // Default message
    let msg   = 'Something went wrong. Please try again.';
    let title = 'Error';

    // If server returned JSON { message: "..." }
    if (jqXHR.responseJSON && jqXHR.responseJSON.message) {
        msg = jqXHR.responseJSON.message;
    }
    // If server returned plain text / HTML
    else if (jqXHR.responseText) {
        msg = jqXHR.responseText;
    }

    switch (jqXHR.status) {
        case 0:
            title = 'Network Error';
            msg   = 'Cannot connect to server. Please check your internet connection.';
            break;

        case 400:
            title = 'Bad Request';
            break;

        case 401:
            title = 'Unauthorised';
            msg   = 'Your session may have expired. Please login again.';
            break;

        case 403:
            title = 'Access Denied';
            if (!jqXHR.responseJSON || !jqXHR.responseJSON.message) {
                msg = 'You are not allowed to perform this action.';
            }
            break;

        case 404:
            title = 'Not Found';
            if (!jqXHR.responseJSON || !jqXHR.responseJSON.message) {
                msg = 'Requested resource was not found.';
            }
            break;

        case 419: // CSRF mismatch
        case 440:
            title = 'Session Expired';
            msg   = 'Your session or CSRF token has expired. Please reload the page.';
            break;

        case 500:
            title = 'Server Error';
            if (!jqXHR.responseJSON || !jqXHR.responseJSON.message) {
                msg = 'Server encountered an error. Please contact support if this continues.';
            }
            break;
    }

    showAjaxError(title, msg);
});


/**
 * ==========================================
 *  CSRF PUBLIC HELPERS
 * ==========================================
 */

function getCsrfData() {
    return CSRF.asObject();
}

function refreshCsrfFromResponse(resp) {
    CSRF.updateFromResponse(resp);
}


/**
 * ==========================================
 *  FORM ERROR HELPERS
 * ==========================================
 */

function clearFormErrors(form) {
    const $form = (form instanceof jQuery) ? form : $(form);

    $form.find('.is-invalid').removeClass('is-invalid');
    $form.find('.invalid-feedback.dynamic-error').remove(); // dynamic ones we created
    $form.find('.invalid-feedback[data-field]').html('');   // static ones, clear text
}

function showFormErrors(form, errors) {
    if (!errors || typeof errors !== 'object') return;

    const $form = (form instanceof jQuery) ? form : $(form);
    let firstErrorField = null;

    $.each(errors, function (field, message) {
        // Handle array of messages
        if ($.isArray(message)) {
            message = message.join('<br>');
        }

        // ---- Normalise field name ----
        let baseField = field.replace(/\[\]$/, ''); // field[] -> field
        baseField     = baseField.replace(/\.\*$/, '');   // field.* -> field
        baseField     = baseField.replace(/\.\d+$/, '');  // field.0 -> field

        // Convert dot notation to bracket notation (user.name -> user[name])
        const bracketField = baseField.replace(/\.(\w+)/g, '[$1]');

        // ---- Find input elements ----
        const selectors = [
            '[name="' + baseField + '"]',
            '[name="' + baseField + '[]"]',
            '[name="' + bracketField + '"]',
            '[name="' + bracketField + '[]"]'
        ];

        let $field = $();
        for (let i = 0; i < selectors.length; i++) {
            $field = $form.find(selectors[i]);
            if ($field.length) break;
        }

        if ($field.length) {
            $field.addClass('is-invalid');
        }

        // ---- Find / create feedback container ----
        let $feedback = $form.find('.invalid-feedback[data-field="' + baseField + '"]');

        if (!$feedback.length && bracketField !== baseField) {
            $feedback = $form.find('.invalid-feedback[data-field="' + bracketField + '"]');
        }

        if (!$feedback.length) {
            $feedback = $form.find('#error_' + baseField);
        }

        if (!$feedback.length && $field.length) {
            let $group = $field.closest('.form-group, .mb-3, .col-sm-12, .col-md-6, .col-sm-4');
            if (!$group.length) {
                $group = $field.parent();
            }

            $feedback = $('<div/>', {
                class: 'invalid-feedback dynamic-error d-block',
                'data-field': baseField
            });

            $group.append($feedback);
        }

        if ($feedback.length) {
            $feedback.html(message);
        }

        if (!firstErrorField && $field.length) {
            firstErrorField = $field.first();
        }
    });

    if (firstErrorField && firstErrorField.length) {
        $('html, body').animate({
            scrollTop: firstErrorField.offset().top - 100
        }, 300);
        firstErrorField.focus();
    }
}


/**
 * ==========================================
 *  APP AJAX WRAPPER
 * ==========================================
 *
 * appAjax({
 *   url: '...',
 *   method: 'POST',
 *   data: {...} or FormData,
 *   button: $('#saveBtn'),
 *   showLoader: true,
 *   onSuccess: function(resp){},
 *   onError:   function(resp){},
 *   onComplete:function(){},
 *   beforeSend:function(jqXHR, settings){},
 *   contentType: 'application/x-www-form-urlencoded; charset=UTF-8',
 *   processData: true
 * });
 */

function appAjax(options) {

    const defaults = {
        method: 'POST',
        data: {},
        dataType: 'json',
        showLoader: true,
        button: null,
        beforeSend: null,
        onSuccess: null,   // HTTP 200 (both success & validation errors)
        onError: null,     // HTTP-level errors (404, 500 etc)
        onComplete: null,
        contentType: 'application/x-www-form-urlencoded; charset=UTF-8',
        processData: true
    };

    const opts = $.extend({}, defaults, options || {});
	
	const $form = opts.form ? $(opts.form) : $();
	
    if (!opts.url) {
        console.error('appAjax: URL is required');
        return;
    }

    const $btn    = opts.button ? $(opts.button) : null;
    let btnHtml   = '';

    function startLoading() {
        if (opts.showLoader && typeof SolarLoader !== 'undefined') SolarLoader.show('Processing...');
        if ($btn && $btn.length) {
            btnHtml = $btn.html();
            $btn.prop('disabled', true)
                .html('<span class="spinner-border spinner-border-sm me-1"></span> Please wait...');
        }
    }

    function stopLoading() {
        if (opts.showLoader && typeof SolarLoader !== 'undefined') SolarLoader.hide();
        if ($btn && $btn.length) {
            $btn.prop('disabled', false).html(btnHtml || '');
        }
    }
	
	if ($form.length) clearFormErrors($form);
	
    $.ajax({
        url: opts.url,
        method: opts.method,
        data: opts.data,
        dataType: opts.dataType,
        contentType: opts.contentType,
        processData: opts.processData,

        beforeSend: function (jqXHR, settings) {
            startLoading();

            if (typeof opts.beforeSend === 'function') {
                opts.beforeSend(jqXHR, settings);
            }
        },

        success: function (resp, textStatus, jqXHR) {
			
            // Update CSRF only if response is an object (JSON)
			if (resp && typeof resp === 'object') {
				refreshCsrfFromResponse(resp);
			}

			// If user provided onSuccess, always use it
			if (typeof opts.onSuccess === 'function') {
				opts.onSuccess(resp, textStatus, jqXHR);
				return;
			}

			// ---- Default fallback handling ----
			// If expecting HTML/text: success means success (no JSON checks)
			if (opts.dataType && opts.dataType.toLowerCase() !== 'json') {
				return; // do nothing by default
			}

			// JSON default behaviour (only for json)
			if (resp && (resp.error === 'No' || resp.ok === true)) {
				return;
			}
			
			if (resp && resp.errors && $form.length) {
				showFormErrors($form, resp.errors);
			}

			// if json indicates error
			if (typeof opts.onError === 'function') {
				opts.onError({
					httpError: false,
					message: (resp && (resp.message || resp.msg)) || 'Something went wrong.',
					resp
				});
			} else {
				showAjaxError('Error', (resp && (resp.message || resp.msg)) || 'Something went wrong.');
			}
	
        },

        error: function (jqXHR, textStatus, errorThrown) {

            let title = 'Error';
            let msg   = 'Something went wrong. Please try again.';

            if (jqXHR.responseJSON && jqXHR.responseJSON.message) {
                msg = jqXHR.responseJSON.message;
            } else if (jqXHR.responseText) {
                msg = jqXHR.responseText;
            }

            switch (jqXHR.status) {
                case 0:
                    title = 'Network Error';
                    msg   = 'Cannot connect to server.';
                    break;
                case 401:
                    title = 'Unauthorised';
                    msg   = 'Your session has expired. Please login again.';
                    break;
                case 403:
                    title = 'Access Denied';
                    break;
                case 404:
                    title = 'Not Found';
                    break;
                case 419:
                case 440:
                    title = 'Session Expired';
                    msg   = 'CSRF token expired. Please reload the page.';
                    break;
                case 500:
                    title = 'Server Error';
                    break;
            }

            if (typeof opts.onError === 'function') {
                opts.onError({
                    httpError: true,
                    jqXHR,
                    textStatus,
                    errorThrown,
                    message: msg
                });
            } else {
                showAjaxError(title, msg);
            }
        },

        complete: function (jqXHR, textStatus) {
            stopLoading();
            if (typeof opts.onComplete === 'function') {
                opts.onComplete(jqXHR, textStatus);
            }
        }
    });
}


/**
 * ==========================================
 *  FORM SUBMIT HELPER
 * ==========================================
 */

function appFormSubmit(options) {
    const defaults = {
        form: null,
        url: null,
        method: null,
        button: null,
        showLoader: true,
        useFormData: null,  // auto-detect if null
        onSuccess: null,
        onError: null,
        beforeSubmit: null,
        onComplete: null
    };

    const opts  = $.extend({}, defaults, options || {});
    const $form = $(opts.form);

    if (!$form.length) {
        console.error('appFormSubmit: form not found:', opts.form);
        return;
    }

    const url    = opts.url || $form.attr('action');
    const method = (opts.method || $form.attr('method') || 'POST').toUpperCase();

    if (!url) {
        console.error('appFormSubmit: URL not provided and form[action] is empty.');
        return;
    }

    clearFormErrors($form);

    // Auto-detect FormData
    let useFormData = opts.useFormData;
    if (useFormData === null) {
        const hasFileInput = $form.find('input[type="file"]').length > 0;
        const isMultipart  = ($form.attr('enctype') || '').toLowerCase() === 'multipart/form-data';
        useFormData        = hasFileInput || isMultipart;
    }

    let data;
    let contentType;
    let processData;

    if (useFormData) {
        data        = new FormData($form[0]);
        contentType = false;
        processData = false;
    } else {
        data        = $form.serialize();
        contentType = 'application/x-www-form-urlencoded; charset=UTF-8';
        processData = true;
    }

    if (typeof opts.beforeSubmit === 'function') {
        const shouldContinue = opts.beforeSubmit($form);
        if (shouldContinue === false) {
            return;
        }
    }

    appAjax({
        url,
        method,
        data,
        button: opts.button,
        showLoader: opts.showLoader,
        contentType,
        processData,

        // HTTP 200 (success or validation errors)
        onSuccess: function (resp) {

            if (resp && resp.error === 'No') {
                if (typeof opts.onSuccess === 'function') {
                    opts.onSuccess(resp, $form);
                }
                return;
            }

            if (resp && resp.errors) {
                showFormErrors($form, resp.errors);
            }

            if (typeof opts.onError === 'function') {
                opts.onError(resp, $form);
            } else {
                const msg = (resp && resp.message)
                    ? resp.message
                    : 'Please correct the highlighted errors.';
                showAjaxError('Validation Error', msg);
            }
        },

        // HTTP-level errors
        onError: function (resp) {
            if (typeof opts.onError === 'function') {
                opts.onError(resp, $form);
            } else if (resp && resp.message) {
                showAjaxError('Error', resp.message);
            } else {
                showAjaxError('Error', 'Something went wrong. Please try again.');
            }
        },

        onComplete: function (jqXHR, textStatus) {
            if (typeof opts.onComplete === 'function') {
                opts.onComplete($form, jqXHR, textStatus);
            }
        }
    });
}

function initFlatpickr() {
		if (typeof flatpickr === 'undefined') return;

		$(document).find('.js-date').each(function () {
		  if (this._flatpickr) this._flatpickr.destroy();
		  flatpickr(this, { dateFormat: 'd-M-Y', allowInput: true });
		});

		$(document).find('.js-datetime').each(function () {
		  if (this._flatpickr) this._flatpickr.destroy();
		  flatpickr(this, { enableTime: true, dateFormat: 'd-M-Y h:i K', time_24hr: false, allowInput: true });
		});
	}

// Simple in-memory cache (per page load)
const Select2Cache = {
  _store: new Map(),
  key(url, params) {
    // stable key for same query/page/etc
    return url + '::' + JSON.stringify(params || {});
  },
  get(url, params) {
    return this._store.get(this.key(url, params)) || null;
  },
  set(url, params, value) {
    this._store.set(this.key(url, params), value);
  },
  clear() {
    this._store.clear();
  }
};

function initSelect2(context = document) {
  if (typeof $.fn.select2 === 'undefined') return;

  $(context).find('.js-select2').each(function () {
    const $el = $(this);

    // destroy if already initialized
    if ($el.hasClass('select2-hidden-accessible')) {
      $el.select2('destroy');
    }

    const placeholder = $el.data('placeholder') || 'Select option';
    const allowClear  = $el.data('allow-clear') !== undefined
      ? Boolean($el.data('allow-clear'))
      : true;
	const width = $el.data('width') || '100%';
	 const renderMode = $el.data('render') || '';
	
    // modal/offcanvas fix
    let dropdownParent = $el.data('dropdown-parent')
      ? $($el.data('dropdown-parent'))
      : $el.closest('.modal, .offcanvas');
    if (!dropdownParent.length) dropdownParent = $(document.body);

    const options = {
      width: width,
      placeholder,
      allowClear,
      dropdownParent
    };

    const ajaxUrl = $el.data('ajax-url');
    if (ajaxUrl) {
      const minInput = parseInt($el.data('min-input') || 0, 10);

      options.minimumInputLength = minInput;
      options.ajax = {
        url: ajaxUrl,
        dataType: 'json',
        delay: 250,
        transport: function (params, success, failure) {
          // params.data holds query/page etc produced by `data` callback
          const cacheHit = Select2Cache.get(params.url, params.data);
          if (cacheHit) {
            success(cacheHit);
            return null; // abort real request
          }

          const request = $.ajax(params);
          request.then(function (data) {
            Select2Cache.set(params.url, params.data, data);
            success(data);
          }).fail(failure);

          return request;
        },
        data: function (p) {
          // you can add additional dependent params here if needed
          return {
            q: p.term || '',
            page: p.page || 1
          };
        },
        processResults: function (data) {
          // supports either {results:[]} or plain []
          const results = data?.results ? data.results : data;
          return { results: results || [] };
        },
        cache: false // we're doing our own caching above
      };
    }
	if (renderMode === 'color-dot') {
  options.templateResult = function (item) {
    if (!item.id) return item.text;

    const color = item.color_code || '#d1d5db';
    return $(
      '<span class="s2-option-with-dot">' +
        '<span class="s2-color-dot" style="background:' + color + ';"></span>' +
        '<span>' + item.text + '</span>' +
      '</span>'
    );
  };

  options.templateSelection = function (item) {
    return item.text || item.id || '';
  };

  options.escapeMarkup = function (markup) {
    return markup;
  };
}

    $el.select2(options);

    // Auto-select (edit mode) for normal select or ajax select
    autoSelect2Value($el);
  });
}

function autoSelect2Value($el) {
  // You can set these on edit form:
  // data-selected-id="123" data-selected-text="Tesla Powerwall"
  const selectedId   = $el.data('selected-id');
  const selectedText = $el.data('selected-text');

  // If developer already rendered <option selected>, do nothing
  // (Select2 will pick it up after init)
  if ($el.find('option:selected').length && $el.val()) return;

  // If no explicit selected info, still allow a raw value set
  const val = (selectedId !== undefined && selectedId !== null && selectedId !== '')
    ? String(selectedId)
    : ($el.val() ? String($el.val()) : '');

  if (!val) return;

  // If option already exists, just select it
  const hasOption = $el.find('option[value="' + escapeAttr(val) + '"]').length > 0;
  if (hasOption) {
    $el.val(val).trigger('change.select2');
    return;
  }

  // For AJAX select2: create option using selectedText if provided
  const text = (selectedText !== undefined && selectedText !== null && selectedText !== '')
    ? String(selectedText)
    : val; // fallback text

  const newOption = new Option(text, val, true, true);
  $el.append(newOption).trigger('change.select2');
}

// helper to safely use values in attribute selectors
function escapeAttr(str) {
  return String(str).replace(/"/g, '\\"');
}


(function($){
  $.fn.onlyNumber = function(){
    return this.on('input keydown paste', function(e){
      let v = this.value;

      // allow navigation keys
      if (e.type === 'keydown') {
        const k = e.key;
        if (
          k === 'Backspace' || k === 'Delete' ||
          k === 'ArrowLeft' || k === 'ArrowRight' ||
          k === 'Tab'
        ) return;
      }

      // remove non-digits
      this.value = v.replace(/\D+/g, '');
    });
  };
  
  $.fn.onlyDecimal = function(decimalPlaces = 2){
    return this.on('input keydown paste', function(e){
      let v = this.value;

      // allow navigation keys
      if (e.type === 'keydown') {
        const k = e.key;
        if (
          k === 'Backspace' || k === 'Delete' ||
          k === 'ArrowLeft' || k === 'ArrowRight' ||
          k === 'Tab'
        ) return;
      }

      // keep digits and dot
      v = v.replace(/[^0-9.]/g, '');

      // allow only one dot
      const parts = v.split('.');
      if (parts.length > 2) {
        v = parts[0] + '.' + parts.slice(1).join('');
      }

      // limit decimal places
      if (parts[1] && parts[1].length > decimalPlaces) {
        v = parts[0] + '.' + parts[1].substring(0, decimalPlaces);
      }

      this.value = v;
    });
  };
  
})(jQuery);

$('.only-number').onlyNumber();
$('.only-decimal').onlyDecimal(2);