/**
 * Beautician Index – translate.js
 * Single-button English <-> Malayalam toggle powered by Google Translate.
 * Zero API billing, zero backend changes, hides default Google banner chrome.
 */
(function () {
  'use strict';

  var STORAGE_KEY = 'bi_lang';
  var DEFAULT_LANG = 'en';
  var ALT_LANG = 'ml';

  function getGoogTransCookie() {
    var m = document.cookie.match(/(?:^|;\s*)googtrans=([^;]+)/);
    if (!m) return '';
    try { return decodeURIComponent(m[1]); } catch (e) { return m[1]; }
  }

  function currentLang() {
    var c = getGoogTransCookie();
    if (c.indexOf('/' + ALT_LANG) !== -1) return ALT_LANG;
    try {
      var saved = localStorage.getItem(STORAGE_KEY);
      if (saved === ALT_LANG) return ALT_LANG;
    } catch (e) { }
    return DEFAULT_LANG;
  }

  function setGoogTransCookie(lang) {
    var val = lang === ALT_LANG ? '/en/ml' : '';
    var expires = lang === ALT_LANG ? '' : '; expires=Thu, 01 Jan 1970 00:00:00 GMT';
    document.cookie = 'googtrans=' + val + '; path=/' + expires + '; SameSite=Lax';
    var host = window.location.hostname;
    if (host && host !== 'localhost' && !/^\d+\.\d+\.\d+\.\d+$/.test(host)) {
      var rootDomain = host.replace(/^www\./, '');
      document.cookie = 'googtrans=' + val + '; path=/; domain=.' + rootDomain + expires + '; SameSite=Lax';
      document.cookie = 'googtrans=' + val + '; path=/; domain=' + host + expires + '; SameSite=Lax';
    }
    try { localStorage.setItem(STORAGE_KEY, lang); } catch (e) { }
  }

  function updateButtonUI(lang) {
    document.querySelectorAll('.bi-lang-toggle').forEach(function (btn) {
      var label = btn.querySelector('.bi-lang-label');
      if (lang === ALT_LANG) {
        if (label) label.textContent = 'EN';
        btn.setAttribute('aria-label', 'Switch language to English');
        btn.setAttribute('title', 'Switch to English');
        btn.classList.add('is-ml');
      } else {
        if (label) label.textContent = 'മലയാളം';
        btn.setAttribute('aria-label', 'Switch language to Malayalam');
        btn.setAttribute('title', 'മലയാളത്തിലേക്ക് മാറ്റുക');
        btn.classList.remove('is-ml');
      }
    });
  }

  function loadGoogleScript() {
    if (document.getElementById('bi-gt-script')) return;
    var s = document.createElement('script');
    s.id = 'bi-gt-script';
    s.src = 'https://translate.google.com/translate_a/element.js?cb=biGoogleTranslateInit';
    s.async = true;
    document.head.appendChild(s);
  }

  function applyTranslateSelect(targetLang) {
    var combo = document.querySelector('.goog-te-combo');
    if (!combo) return false;
    combo.value = targetLang;
    combo.dispatchEvent(new Event('change'));
    return true;
  }

  function toggleLanguage() {
    var nextLang = currentLang() === ALT_LANG ? DEFAULT_LANG : ALT_LANG;
    setGoogTransCookie(nextLang);
    updateButtonUI(nextLang);

    if (nextLang === DEFAULT_LANG) {
      // Cleanest restore to exact original English without residual Google wrappers
      window.location.reload();
      return;
    }

    // Load Google Translate widget if not yet loaded, then switch to Malayalam
    loadGoogleScript();
    var attempts = 0;
    var timer = setInterval(function () {
      attempts++;
      if (applyTranslateSelect(ALT_LANG) || attempts > 25) {
        clearInterval(timer);
        if (attempts > 25) {
          // Fallback: reload once so googtrans cookie triggers immediate translation
          window.location.reload();
        }
      }
    }, 150);
  }

  // Global callback required by Google Translate script
  window.biGoogleTranslateInit = function () {
    if (typeof google === 'undefined' || !google.translate) return;
    new google.translate.TranslateElement({
      pageLanguage: 'en',
      includedLanguages: 'en,ml',
      autoDisplay: false,
      multilanguagePage: true
    }, 'google_translate_element');

    if (currentLang() === ALT_LANG) {
      var tries = 0;
      var t = setInterval(function () {
        tries++;
        if (applyTranslateSelect(ALT_LANG) || tries > 20) clearInterval(t);
      }, 150);
    }
  };

  function init() {
    var lang = currentLang();
    updateButtonUI(lang);
    document.querySelectorAll('.bi-lang-toggle').forEach(function (btn) {
      btn.addEventListener('click', toggleLanguage);
    });
    // Only fetch Google Translate script automatically if user already selected Malayalam
    if (lang === ALT_LANG) {
      loadGoogleScript();
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
