(function () {
  'use strict';

  function initNavigation() {
    const header = document.getElementById('header');
    const toggle = document.querySelector('[data-aw-toggle-menu]');
    const nav = header ? header.querySelector('nav') : null;
    const actions = document.getElementById('header-actions');

    if (!header) return;

    const closeMenu = function () {
      if (toggle) {
        toggle.classList.remove('expanded');
        toggle.setAttribute('aria-expanded', 'false');
      }
      document.body.classList.remove('overflow-hidden');
      header.classList.remove('expanded', 'bg-page');
      if (nav) nav.classList.add('hidden');
      if (actions) actions.classList.add('hidden');
      if (nav) nav.querySelectorAll('.dropdown').forEach(function (item) {
        item.classList.remove('dropdown-open');
        const button = item.querySelector(':scope > button');
        if (button) button.setAttribute('aria-expanded', 'false');
      });
    };

    if (toggle) {
      toggle.addEventListener('click', function () {
        const expanded = toggle.classList.toggle('expanded');
        toggle.setAttribute('aria-expanded', String(expanded));
        document.body.classList.toggle('overflow-hidden');
        header.classList.toggle('expanded');
        header.classList.toggle('bg-page');
        if (nav) nav.classList.toggle('hidden');
        if (actions) actions.classList.toggle('hidden');
      });
    }

    if (nav) {
      nav.querySelectorAll('.dropdown').forEach(function (item) {
        const button = item.querySelector(':scope > button');
        if (!button) return;
        button.setAttribute('aria-expanded', 'false');
        button.addEventListener('click', function () {
          if (window.matchMedia('(min-width: 1024px)').matches) return;
          const open = !item.classList.contains('dropdown-open');
          nav.querySelectorAll('.dropdown').forEach(function (other) {
            other.classList.remove('dropdown-open');
            const otherButton = other.querySelector(':scope > button');
            if (otherButton) otherButton.setAttribute('aria-expanded', 'false');
          });
          item.classList.toggle('dropdown-open', open);
          button.setAttribute('aria-expanded', String(open));
        });
      });

      nav.addEventListener('click', function (event) {
        if (event.target && event.target.closest && event.target.closest('.dropdown-menu a')) {
          closeMenu();
        }
      });
    }

    if (window.matchMedia) {
      const desktopQuery = window.matchMedia('(min-width: 1024px)');
      const handleDesktopChange = function (event) {
        if (event.matches) closeMenu();
      };
      if (desktopQuery.addEventListener) desktopQuery.addEventListener('change', handleDesktopChange);
    }

    if (header.hasAttribute('data-aw-sticky-header')) {
      let ticking = false;
      const updateHeader = function () {
        header.classList.toggle('scroll', window.scrollY > 60);
        ticking = false;
      };
      window.addEventListener('scroll', function () {
        if (!ticking) {
          window.requestAnimationFrame(updateHeader);
          ticking = true;
        }
      }, { passive: true });
      updateHeader();
    }

    const currentPath = window.location.pathname.replace(/\/+$/, '') || '/';
    document.querySelectorAll('nav a[href]').forEach(function (link) {
      const path = new URL(link.href, window.location.href).pathname.replace(/\/+$/, '') || '/';
      link.classList.toggle('aw-link-active', path === currentPath);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initNavigation);
  } else {
    initNavigation();
  }
})();
