(function () {
  'use strict';

  function resolveTheme() {
    const saved = localStorage.theme;
    if (saved === 'dark') return 'dark';
    if (saved === 'light') return 'light';
    return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }

  function applyTheme(theme) {
    document.documentElement.classList.toggle('dark', theme === 'dark');
  }

  function initTheme() {
    applyTheme(resolveTheme());
    const button = document.querySelector('[data-aw-toggle-color-scheme]');
    const spill = document.querySelector('[data-ink-spill]');
    if (button) {
      button.setAttribute('aria-pressed', document.documentElement.classList.contains('dark') ? 'true' : 'false');
      button.addEventListener('click', function () {
        const isDark = !document.documentElement.classList.contains('dark');
        const nextTheme = isDark ? 'dark' : 'light';
        const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (spill && !reducedMotion) {
          const bounds = button.getBoundingClientRect();
          spill.style.setProperty('--spill-x', (bounds.left + bounds.width / 2) + 'px');
          spill.style.setProperty('--spill-y', (bounds.top + bounds.height / 2) + 'px');
          spill.setAttribute('data-theme-target', nextTheme);
          spill.removeAttribute('data-spilling');
          void spill.offsetWidth;
          spill.setAttribute('data-spilling', 'true');
          applyTheme(nextTheme);
          window.setTimeout(function () {
            spill.removeAttribute('data-spilling');
          }, 700);
        } else {
          applyTheme(nextTheme);
        }

        localStorage.theme = isDark ? 'dark' : 'light';
        button.setAttribute('aria-pressed', isDark ? 'true' : 'false');
      });
    }
  }

  function initRevealAnimations() {
    if (!window.IntersectionObserver) return;
    const elements = document.querySelectorAll('[class*=" intersect:"], [class*=":intersect:"], [class^="intersect:"]');
    elements.forEach(function (element) { element.setAttribute('no-intersect', ''); });

    const observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) entry.target.removeAttribute('no-intersect');
        else if (!entry.target.classList.contains('intersect-once')) entry.target.setAttribute('no-intersect', '');
      });
    }, { threshold: [0, 0.25, 0.5, 0.99] });

    elements.forEach(function (element) { observer.observe(element); });
  }

  function init() {
    initTheme();
    initRevealAnimations();
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
