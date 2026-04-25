/**
 * Start Solar — Loader Helper
 * File: public/js/solar-loader.js
 * Include: <script src="{{ asset('js/solar-loader.js') }}" defer></script>
 */

const SolarLoader = (() => {

  /* ── Page / Overlay Loader ─────────────────────────────── */

  /**
   * Show the full-screen overlay loader.
   * @param {string} [message] - Optional status text. Default: "Loading…"
   */
  function show(message) {
    const el = document.getElementById('ssLoader');
    if (!el) return;
    if (message) {
      const status = el.querySelector('.ss-status');
      if (status) status.textContent = message;
    }
    el.classList.add('ss-active');
  }

  /**
   * Hide the full-screen overlay loader.
   * @param {number} [delay=0] - Optional delay in ms before hiding.
   */
  function hide(delay = 0) {
    setTimeout(() => {
      const el = document.getElementById('ssLoader');
      if (el) el.classList.remove('ss-active');
    }, delay);
  }

  /* ── Button Loader ─────────────────────────────────────── */

  /**
   * Start loading state on a button.
   * @param {HTMLElement|string} btn - Button element or CSS selector.
   */
  function btnStart(btn) {
    const el = typeof btn === 'string' ? document.querySelector(btn) : btn;
    if (el) el.classList.add('ss-loading');
  }

  /**
   * Stop loading state on a button.
   * @param {HTMLElement|string} btn - Button element or CSS selector.
   */
  function btnStop(btn) {
    const el = typeof btn === 'string' ? document.querySelector(btn) : btn;
    if (el) el.classList.remove('ss-loading');
  }

  /**
   * Auto page loader — shows on navigation start, hides on DOMContentLoaded.
   * Call once in your main layout JS.
   */
  function autoPageLoader() {
    // Show immediately
    show('Loading Start Solar…');
    // Hide once page is ready
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', () => hide(300));
    } else {
      hide(300);
    }
  }

  /**
   * Attach loader to a form submit automatically.
   * @param {string} formSelector  - e.g. '#installationForm'
   * @param {string} btnSelector   - e.g. '#submitBtn'
   * @param {string} [message]     - Overlay message while submitting
   */
  function formLoader(formSelector, btnSelector, message) {
    const form = document.querySelector(formSelector);
    const btn  = document.querySelector(btnSelector);
    if (!form || !btn) return;
    form.addEventListener('submit', () => {
      btnStart(btn);
      if (message) show(message);
    });
  }

  /**
   * Wrap any async function with a button loader.
   * @param {HTMLElement} btn      - The button element
   * @param {Function}    asyncFn  - async () => { ... your logic ... }
   * @param {string}      [overlayMsg] - Optional overlay message
   *
   * @example
   * SolarLoader.withBtn(btn, async () => {
   *   await axios.post('/installations', data);
   * }, 'Saving installation…');
   */
  async function withBtn(btn, asyncFn, overlayMsg) {
    btnStart(btn);
    if (overlayMsg) show(overlayMsg);
    try {
      await asyncFn();
    } finally {
      btnStop(btn);
      if (overlayMsg) hide();
    }
  }

  // Public API
  return { show, hide, btnStart, btnStop, autoPageLoader, formLoader, withBtn };

})();

// Auto-hide page loader when page is ready (opt-in via data attribute)
(function(){
  const overlay = document.getElementById('ssLoader');
  if (!overlay || overlay.dataset.auto === undefined) return;

  function hideLoader(){ SolarLoader.hide(400); }

  // If DOM already parsed (script loaded late), hide immediately
  if (document.readyState === 'complete' || document.readyState === 'interactive') {
    hideLoader();
  } else {
    window.addEventListener('DOMContentLoaded', hideLoader);
  }
})();
