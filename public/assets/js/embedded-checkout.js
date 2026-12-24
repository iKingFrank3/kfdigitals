/* KFCheckout — mounts Stripe embedded Checkout on-site.
 *
 * Server flows return either:
 *   { client_secret, publishable_key }  → mount the embedded page in place
 *   { checkout_url | url }              → hosted fallback (STRIPE_EMBEDDED=false)
 *
 * Stripe.js is pinned to the endive API bundle (ui_mode 'embedded_page'
 * + createEmbeddedCheckoutPage). Each server response carries a fresh
 * client_secret — we wrap it in the fetchClientSecret signature the SDK
 * expects and mount immediately.
 */
window.KFCheckout = (function () {
  'use strict';

  var STRIPE_SRC = 'https://js.stripe.com/endive/stripe.js';
  var _stripePromise = null;
  var _pk = null;

  function loadStripe(publishableKey) {
    if (_stripePromise && _pk === publishableKey) return _stripePromise;
    _pk = publishableKey;
    _stripePromise = new Promise(function (resolve, reject) {
      var s = document.createElement('script');
      s.src = STRIPE_SRC;
      s.async = true;
      s.onload = function () {
        try { resolve(Stripe(publishableKey)); }
        catch (e) { reject(e); }
      };
      s.onerror = function () { reject(new Error('Stripe.js failed to load')); };
      document.head.appendChild(s);
    });
    return _stripePromise;
  }

  /* Redirect helper for hosted fallback / errors. */
  function hosted(resp) {
    var url = resp && (resp.checkout_url || resp.url);
    if (url) { location.href = url; return true; }
    return false;
  }

  /**
   * Mount the embedded checkout into `el`.
   * Returns a Promise resolving to the checkout instance, or null when the
   * response was a hosted URL (browser already navigating away).
   */
  function mount(el, resp) {
    if (!resp || !resp.client_secret) {
      hosted(resp);
      return Promise.resolve(null);
    }
    var secret = resp.client_secret;
    return loadStripe(resp.publishable_key).then(function (stripe) {
      return stripe.createEmbeddedCheckoutPage({
        fetchClientSecret: function () { return Promise.resolve(secret); }
      }).then(function (checkout) {
        checkout.mount(el);
        return checkout;
      });
    });
  }

  /**
   * Full-screen modal for account-portal purchases. Closing destroys the
   * instance and leaves the user on the page (replaces cancel_url).
   * opts.onClose fires after the overlay is removed.
   */
  function open(resp, opts) {
    opts = opts || {};
    if (!resp || !resp.client_secret) {
      hosted(resp);
      if (typeof opts.onClose === 'function') opts.onClose();
      return null;
    }

    var ov = document.createElement('div');
    ov.id = 'kfco-ov';
    ov.setAttribute('role', 'dialog');
    ov.setAttribute('aria-label', 'Secure checkout');
    ov.style.cssText = 'position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.78);display:flex;align-items:flex-start;justify-content:center;overflow-y:auto;padding:4vh 16px';

    var box = document.createElement('div');
    box.style.cssText = 'position:relative;width:100%;max-width:480px;background:#fff;border-radius:12px;min-height:420px;box-shadow:0 24px 64px rgba(0,0,0,.55)';

    var close = document.createElement('button');
    close.type = 'button';
    close.setAttribute('aria-label', 'Close checkout');
    close.innerHTML = '&times;';
    close.style.cssText = 'position:absolute;top:6px;right:12px;z-index:2;font-size:28px;line-height:1;color:#444;background:none;border:none;cursor:pointer';

    var mountEl = document.createElement('div');
    mountEl.id = 'kfco-mount';

    box.appendChild(close);
    box.appendChild(mountEl);
    ov.appendChild(box);
    document.body.appendChild(ov);
    document.body.style.overflow = 'hidden';

    var instance = null;
    function destroy() {
      try { if (instance && instance.destroy) instance.destroy(); } catch (e) {}
      ov.remove();
      document.body.style.overflow = '';
      if (typeof opts.onClose === 'function') opts.onClose();
    }
    close.onclick = destroy;
    ov.addEventListener('click', function (e) { if (e.target === ov) destroy(); });

    mount(mountEl, resp).then(function (c) { instance = c; }).catch(function (err) {
      console.error('KFCheckout mount failed', err);
      destroy();
      if (window.acctToast) acctToast('Could not load the payment form — please try again', false);
    });

    return { close: destroy };
  }

  return { mount: mount, open: open, hosted: hosted };
})();
