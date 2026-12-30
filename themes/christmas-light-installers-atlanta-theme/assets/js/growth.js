/** Consent-gated analytics, first-party attribution and one-time confirmed-lead events. */
(() => {
  'use strict';
  const cfg = window.alGrowthConfig || {};
  const prefKey = 'al_optional_analytics_v1';
  const fields = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'gbraid', 'wbraid'];
  let allowed = false;
  let tagsLoaded = false;
  let receiptChecked = false;

  function storeGet(key) { try { return sessionStorage.getItem(key); } catch (_) { return null; } }
  function storeSet(key, value) { try { sessionStorage.setItem(key, value); } catch (_) { /* disabled storage */ } }
  function preferenceGet() { try { return localStorage.getItem(prefKey); } catch (_) { return null; } }
  function preferenceSet(value) { try { localStorage.setItem(prefKey, value); } catch (_) { /* disabled storage */ } }
  function stripQuery(value) {
    try { const url = new URL(value, location.href); return (url.protocol === 'http:' || url.protocol === 'https:') ? url.origin + url.pathname : ''; } catch (_) { return ''; }
  }
  function captureAttribution() {
    const url = new URL(location.href);
    if (!storeGet('al_landing')) storeSet('al_landing', url.origin + url.pathname);
    if (!storeGet('al_referrer') && document.referrer) storeSet('al_referrer', stripQuery(document.referrer));
    fields.forEach((name) => {
      const value = url.searchParams.get(name);
      if (value) storeSet('al_' + name, value.slice(0, 180));
    });
    const form = document.getElementById('al-estimate-form');
    if (!form) return;
    const data = { landing: storeGet('al_landing') || url.origin + url.pathname, referrer: storeGet('al_referrer') || stripQuery(document.referrer) };
    fields.forEach((name) => { data[name] = storeGet('al_' + name) || ''; });
    form.querySelectorAll('[data-attribution]').forEach((field) => {
      if (Object.prototype.hasOwnProperty.call(data, field.name)) field.value = String(data[field.name]).slice(0, field.maxLength > 0 ? field.maxLength : 400);
    });
  }
  function loadGoogleTags() {
    if (tagsLoaded) return;
    const gtm = /^GTM-[A-Z0-9]+$/.test(cfg.gtmId || '') ? cfg.gtmId : '';
    const ga4 = /^G-[A-Z0-9]+$/.test(cfg.ga4Id || '') ? cfg.ga4Id : '';
    const ads = /^AW-\d+$/.test(cfg.adsId || '') ? cfg.adsId : '';
    if (!gtm && !ga4 && !ads) return;
    tagsLoaded = true;
    window.dataLayer = window.dataLayer || [];
    if (gtm) {
      window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
      const script = document.createElement('script'); script.async = true;
      script.src = 'https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(gtm);
      document.head.appendChild(script);
      return; // GTM must own tags; don't install a duplicate GA4 directly.
    }
    window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
    window.gtag('js', new Date());
    if (ga4) window.gtag('config', ga4);
    if (ads) window.gtag('config', ads);
    const script = document.createElement('script'); script.async = true;
    script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(ga4 || ads);
    document.head.appendChild(script);
  }
  function emitEvent(name, params = {}) {
    if (!allowed) return;
    const gtm = /^GTM-[A-Z0-9]+$/.test(cfg.gtmId || '') ? cfg.gtmId : '';
    if (gtm) {
      window.dataLayer = window.dataLayer || [];
      window.dataLayer.push({ event: name, ...params });
    } else if (typeof window.gtag === 'function') {
      if (/^G-[A-Z0-9]+$/.test(cfg.ga4Id || '')) {
        window.gtag('event', name === 'quote_request_submitted' ? 'generate_lead' : name, params);
      }
      if (name === 'quote_request_submitted' && /^AW-\d+$/.test(cfg.adsId || '') && /^[A-Za-z0-9_-]{2,90}$/.test(cfg.adsLabel || '')) {
        window.gtag('event', 'conversion', {
          send_to: cfg.adsId + '/' + cfg.adsLabel,
          transaction_id: 'al-lead-' + (params.lead_id || '')
        });
      }
    }
  }
  async function claimSuccessfulLead() {
    if (receiptChecked || !/^[A-Za-z0-9]{32}$/.test(cfg.receipt || '') || !cfg.ajaxUrl) return;
    receiptChecked = true;
    const params = new URLSearchParams({ action: 'al_claim_lead_receipt', token: cfg.receipt });
    let consumed = false;
    try {
      const response = await fetch(cfg.ajaxUrl, {
        method: 'POST', credentials: 'same-origin', cache: 'no-store',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
        body: params.toString()
      });
      const result = await response.json();
      if (response.ok && result.success && result.data && result.data.event === 'quote_request_submitted') {
        consumed = true;
        emitEvent('quote_request_submitted', { lead_id: result.data.lead_id, method: 'estimate_form' });
      } else if (response.status === 409) consumed = true;
    } catch (_) { /* Lead stays in the WordPress inbox; an analytics failure must not break it. */ }
    // Keep the thank-you view, but remove the one-use token from browser history/referrals.
    if (consumed) { try { const clean = new URL(location.href); clean.searchParams.delete('lead_token'); history.replaceState(history.state, '', clean.href); } catch (_) {} }
  }
  function setChoice(choice, panel) {
    preferenceSet(choice); allowed = (choice === 'accept');
    if (panel) panel.hidden = true;
    if (allowed) loadGoogleTags();
    claimSuccessfulLead();
  }
  document.addEventListener('DOMContentLoaded', () => {
    captureAttribution();
    const panel = document.getElementById('al-consent-panel');
    const preference = preferenceGet();
    allowed = (preference === 'accept');
    if (allowed) loadGoogleTags();
    if (panel && !preference) panel.hidden = false;
    if (panel) panel.querySelectorAll('[data-consent]').forEach((button) => {
      button.addEventListener('click', () => setChoice(button.dataset.consent, panel));
    });
    document.getElementById('al-privacy-reset')?.addEventListener('click', () => {
      if (panel) { panel.hidden = false; panel.querySelector('button')?.focus(); }
    });
    document.querySelectorAll('a[href^="tel:"]').forEach((link) => {
      link.addEventListener('click', () => emitEvent('phone_click', { method: 'click_to_call' }));
    });
    // If the visitor has not yet chosen, allow them to decide before consuming the receipt.
    // A rejection still verifies the successful lead, but sends no analytics event.
    if (!panel || preference) claimSuccessfulLead();
  });
})();
