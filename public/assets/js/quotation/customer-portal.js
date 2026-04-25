/**
 * Quotation Module - Customer Portal JS
 * Signature pad, form validation, accept/decline, view tracking, print
 *
 * Dependencies: signature_pad.js (SignaturePad library)
 * NOTE: This file runs outside the admin layout. Does NOT rely on jQuery or INV.
 */
(function () {
    'use strict';

    // ── Config ──────────────────────────────────────────────
    var portalToken      = null;
    var signaturePad     = null;
    var trackingInterval = null;
    var viewStartTime    = Date.now();

    // ── Helper: fetch wrapper ───────────────────────────────
    function portalPost(url, data) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(data)
        }).then(function (resp) { return resp.json(); });
    }

    // ── Helper: show toast ──────────────────────────────────
    function showToast(message, type) {
        var bgColor = {
            success: '#28a745',
            error:   '#dc3545',
            warning: '#ffc107',
            info:    '#17a2b8'
        }[type] || '#17a2b8';

        var $toast = document.createElement('div');
        $toast.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;padding:12px 20px;' +
            'background:' + bgColor + ';color:#fff;border-radius:6px;font-size:14px;' +
            'box-shadow:0 4px 12px rgba(0,0,0,.15);transition:opacity .3s;opacity:1;';
        $toast.textContent = message;
        document.body.appendChild($toast);

        setTimeout(function () {
            $toast.style.opacity = '0';
            setTimeout(function () { $toast.remove(); }, 300);
        }, 4000);
    }

    // ── Signature Pad Initialization ────────────────────────
    function initSignaturePad() {
        var canvas = document.getElementById('signatureCanvas');
        if (!canvas) return;

        // HiDPI scaling
        var ratio = Math.max(window.devicePixelRatio || 1, 1);
        var rect  = canvas.getBoundingClientRect();
        canvas.width  = rect.width * ratio;
        canvas.height = rect.height * ratio;
        canvas.getContext('2d').scale(ratio, ratio);

        signaturePad = new SignaturePad(canvas, {
            backgroundColor: 'rgb(255, 255, 255)',
            penColor:        'rgb(0, 0, 0)'
        });

        // Re-scale on window resize
        window.addEventListener('resize', function () {
            var data = signaturePad.toData();
            var r = canvas.getBoundingClientRect();
            var dpr = Math.max(window.devicePixelRatio || 1, 1);
            canvas.width  = r.width * dpr;
            canvas.height = r.height * dpr;
            canvas.getContext('2d').scale(dpr, dpr);
            signaturePad.clear();
            if (data && data.length) {
                signaturePad.fromData(data);
            }
        });

        // Clear signature button
        var clearBtn = document.getElementById('btnClearSignature');
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                signaturePad.clear();
                validateForm();
            });
        }

        // Listen for signature changes to validate
        signaturePad.addEventListener('endStroke', function () {
            validateForm();
        });
    }

    // ── Form Validation ─────────────────────────────────────
    function validateForm() {
        var valid    = true;
        var nameEl   = document.getElementById('acceptName');
        var emailEl  = document.getElementById('acceptEmail');
        var tncCb    = document.getElementById('cbTerms');
        var consentCb = document.getElementById('cbConsent');
        var acceptBtn = document.getElementById('btnAccept');

        // Name required
        if (nameEl && !nameEl.value.trim()) {
            valid = false;
        }

        // Email valid
        if (emailEl) {
            var emailVal = emailEl.value.trim();
            if (emailVal && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
                valid = false;
            }
        }

        // Signature not empty
        if (signaturePad && signaturePad.isEmpty()) {
            valid = false;
        }

        // T&C checkbox
        if (tncCb && !tncCb.checked) {
            valid = false;
        }

        // Consent checkbox
        if (consentCb && !consentCb.checked) {
            valid = false;
        }

        // Enable/disable accept button
        if (acceptBtn) {
            acceptBtn.disabled = !valid;
        }

        return valid;
    }

    // ── Accept Form Submit ──────────────────────────────────
    function handleAccept(e) {
        e.preventDefault();

        if (!validateForm()) {
            showToast('Please fill all required fields and sign the document.', 'warning');
            return;
        }

        var acceptBtn = document.getElementById('btnAccept');
        if (acceptBtn) {
            acceptBtn.disabled = true;
            acceptBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Processing...';
        }

        var signatureData = signaturePad ? signaturePad.toDataURL('image/png') : '';
        var nameEl  = document.getElementById('acceptName');
        var emailEl = document.getElementById('acceptEmail');

        var payload = {
            name:      nameEl ? nameEl.value.trim() : '',
            email:     emailEl ? emailEl.value.trim() : '',
            signature: signatureData,
            terms_accepted:   document.getElementById('cbTerms') ? document.getElementById('cbTerms').checked : false,
            consent_accepted: document.getElementById('cbConsent') ? document.getElementById('cbConsent').checked : false
        };

        portalPost(portalToken + '/accept', payload)
            .then(function (res) {
                if (res.error === 'No' || res.success) {
                    showSuccessOverlay();
                } else {
                    showToast(res.msg || 'Failed to accept quotation.', 'error');
                    if (acceptBtn) {
                        acceptBtn.disabled = false;
                        acceptBtn.innerHTML = 'Accept Quotation';
                    }
                }
            })
            .catch(function () {
                showToast('Network error. Please try again.', 'error');
                if (acceptBtn) {
                    acceptBtn.disabled = false;
                    acceptBtn.innerHTML = 'Accept Quotation';
                }
            });
    }

    // ── Success Overlay with Countdown ──────────────────────
    function showSuccessOverlay() {
        stopTracking();

        var overlay = document.createElement('div');
        overlay.id = 'successOverlay';
        overlay.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;z-index:99999;' +
            'background:rgba(255,255,255,.95);display:flex;align-items:center;justify-content:center;' +
            'flex-direction:column;text-align:center;';

        overlay.innerHTML =
            '<div style="max-width:400px;">' +
            '<div style="font-size:60px;color:#28a745;margin-bottom:16px;">&#10003;</div>' +
            '<h2 style="color:#333;margin-bottom:8px;">Quotation Accepted</h2>' +
            '<p style="color:#666;">Thank you for accepting this quotation. A confirmation has been sent to your email.</p>' +
            '<p style="color:#999;font-size:14px;">This page will close in <span id="countdown">5</span> seconds.</p>' +
            '</div>';

        document.body.appendChild(overlay);

        var count = 5;
        var countdownEl = document.getElementById('countdown');
        var timer = setInterval(function () {
            count--;
            if (countdownEl) countdownEl.textContent = count;
            if (count <= 0) {
                clearInterval(timer);
                window.location.reload();
            }
        }, 1000);
    }

    // ── Decline Form Submit ─────────────────────────────────
    function handleDecline(e) {
        e.preventDefault();

        if (!confirm('Are you sure you want to decline this quotation? This action cannot be undone.')) {
            return;
        }

        var declineBtn = document.getElementById('btnDecline');
        if (declineBtn) {
            declineBtn.disabled = true;
            declineBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Processing...';
        }

        portalPost(portalToken + '/reject', {})
            .then(function (res) {
                if (res.error === 'No' || res.success) {
                    showToast('Quotation has been declined.', 'info');
                    setTimeout(function () { window.location.reload(); }, 2000);
                } else {
                    showToast(res.msg || 'Failed to decline quotation.', 'error');
                    if (declineBtn) {
                        declineBtn.disabled = false;
                        declineBtn.innerHTML = 'Decline';
                    }
                }
            })
            .catch(function () {
                showToast('Network error. Please try again.', 'error');
                if (declineBtn) {
                    declineBtn.disabled = false;
                    declineBtn.innerHTML = 'Decline';
                }
            });
    }

    // ── View Time Tracking ──────────────────────────────────
    function startTracking() {
        trackingInterval = setInterval(function () {
            var elapsed = Math.round((Date.now() - viewStartTime) / 1000);

            portalPost(portalToken + '/track', { duration: elapsed })
                .catch(function () {
                    // Silently fail - tracking is non-critical
                });
        }, 30000); // Every 30 seconds
    }

    function stopTracking() {
        if (trackingInterval) {
            clearInterval(trackingInterval);
            trackingInterval = null;
        }
    }

    // ── Print Handler ───────────────────────────────────────
    function handlePrint() {
        window.print();
    }

    // ── Initialize ──────────────────────────────────────────
    function init() {
        // Resolve portal token from meta tag or global var
        var tokenMeta = document.querySelector('meta[name="portal-token"]');
        if (tokenMeta) {
            portalToken = tokenMeta.getAttribute('content');
        } else if (window.portalBaseUrl) {
            portalToken = window.portalBaseUrl;
        }

        if (!portalToken) {
            console.warn('Customer Portal: portalToken not set.');
            return;
        }

        // Signature pad
        initSignaturePad();

        // Form validation on input
        var formInputs = document.querySelectorAll('#acceptName, #acceptEmail, #cbTerms, #cbConsent');
        formInputs.forEach(function (el) {
            el.addEventListener('input', validateForm);
            el.addEventListener('change', validateForm);
        });

        // Accept form
        var acceptForm = document.getElementById('acceptForm');
        if (acceptForm) {
            acceptForm.addEventListener('submit', handleAccept);
        }

        // Accept button click (if not inside form)
        var acceptBtn = document.getElementById('btnAccept');
        if (acceptBtn && !acceptForm) {
            acceptBtn.addEventListener('click', handleAccept);
        }

        // Decline button
        var declineBtn = document.getElementById('btnDecline');
        if (declineBtn) {
            declineBtn.addEventListener('click', handleDecline);
        }

        // Print button
        var printBtn = document.getElementById('btnPrint');
        if (printBtn) {
            printBtn.addEventListener('click', handlePrint);
        }

        // Start view tracking
        startTracking();

        // Initial validation
        validateForm();

        // Stop tracking when page is hidden/closed
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                stopTracking();
            } else {
                viewStartTime = Date.now();
                startTracking();
            }
        });
    }

    // ── DOM Ready ───────────────────────────────────────────
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

})();
