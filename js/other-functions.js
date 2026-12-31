(function () {
  'use strict';

  function initAnnouncements() {
    const target = document.getElementById('announcementList');
    const rows = document.getElementById('announcementRows');
    if (!target && !rows) return;
    const loading = document.getElementById('announcementLoading');

    const escapeHtml = function (value) {
      const element = document.createElement('div');
      element.textContent = String(value == null ? '' : value);
      return element.innerHTML;
    };

    const escapeAttribute = function (value) {
      return String(value == null ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/</g, '&lt;');
    };

    const feedHolder = target || rows;
    const feedPath = feedHolder && feedHolder.getAttribute('data-announcement-api');
    const apiUrl = window.VSM_API_URL;
    const feedUrl = feedPath
      ? new URL(feedPath, document.baseURI).toString()
      : (apiUrl ? apiUrl.replace(/\/$/, '') + '/api/announcements' : null);
    if (!feedUrl) return;

    fetch(feedUrl)
      .then(function (response) {
        if (!response.ok) throw new Error('Announcements request failed');
        return response.json();
      })
      .then(function (announcements) {
        if (!Array.isArray(announcements) || !announcements.length) {
          if (loading) loading.textContent = 'There are no announcements to display right now.';
          return;
        }
        const items = rows ? announcements.slice(0, 10) : announcements;
        if (target) target.innerHTML = items.map(function (item) {
          let href = item.link_url || '/announcements';
          try {
            const parsed = new URL(href, window.location.origin);
            if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') href = '/announcements';
          } catch (error) { href = '/announcements'; }
          const external = /^https?:\/\//i.test(href);
          return '<article class="vsm-feed-card">' +
            '<p class="vsm-feed-category">' + escapeHtml(item.category || 'General') + '</p>' +
            '<h2>' + escapeHtml(item.title || 'Announcement') + '</h2>' +
            (item.description ? '<p class="vsm-feed-description">' + escapeHtml(item.description) + '</p>' : '') +
            '<a href="' + escapeAttribute(href) + '"' +
            (external ? ' target="_blank" rel="noopener noreferrer"' : '') +
            ' class="vsm-feed-link">' +
            escapeHtml(item.link_label || 'View details') + ' &raquo;</a></article>';
        }).join('');
        if (rows) rows.innerHTML = items.map(function (item) {
          let href = item.link_url || '/announcements';
          try {
            const parsed = new URL(href, window.location.origin);
            if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') href = '/announcements';
          } catch (error) { href = '/announcements'; }
          const external = /^https?:\/\//i.test(href);
          return '<tr><td class="px-5 py-4 font-semibold">' + escapeHtml(item.title || 'Announcement') + '</td>' +
            '<td class="px-5 py-4 text-muted">' + escapeHtml(item.category || 'General') + '</td>' +
            '<td class="px-5 py-4 text-right"><a href="' + escapeAttribute(href) + '"' +
            (external ? ' target="_blank" rel="noopener noreferrer"' : '') +
            ' class="font-semibold text-link hover:underline">' +
            escapeHtml(item.link_label || 'View details') + ' &raquo;</a></td></tr>';
        }).join('');
        if (loading) loading.classList.add('hidden');
      })
      .catch(function () {
        if (loading) loading.textContent = 'Announcements are temporarily unavailable. Please check back soon.';
      });
  }

  function initChat() {
    const root = document.getElementById('vsm-chat');
    if (!root) return;

    const panel = document.getElementById('vsm-chat-panel');
    const launcher = document.getElementById('vsm-chat-launcher');
    const closeButton = document.getElementById('vsm-chat-close');
    const form = document.getElementById('vsm-chat-form');
    const input = document.getElementById('vsm-chat-input');
    const messages = document.getElementById('vsm-chat-messages');
    if (!panel || !launcher || !closeButton || !form || !input || !messages) return;

    const setOpen = function (open) {
      panel.classList.toggle('hidden', !open);
      launcher.setAttribute('aria-expanded', String(open));
      if (open) window.setTimeout(function () { input.focus(); }, 50);
    };

    launcher.addEventListener('click', function () {
      setOpen(panel.classList.contains('hidden'));
    });
    closeButton.addEventListener('click', function () { setOpen(false); });

    const escapeHtml = function (value) {
      const element = document.createElement('div');
      element.textContent = value;
      return element.innerHTML;
    };

    const addMessage = function (text, fromUser) {
      const message = document.createElement('div');
      message.className = fromUser
        ? 'ml-12 rounded-2xl rounded-tr-sm bg-[#0b2559] px-4 py-3 text-sm leading-relaxed text-white'
        : 'mr-10 rounded-2xl rounded-tl-sm bg-slate-100 px-4 py-3 text-sm leading-relaxed text-slate-700 dark:bg-slate-800 dark:text-slate-200';
      message.innerHTML = text;
      messages.appendChild(message);
      messages.scrollTop = messages.scrollHeight;
    };

    const getAnswer = function (question) {
      const text = question.toLowerCase();
      if (/admission|apply|eligib|fee|counsell/.test(text)) {
        return 'Admissions information is available on the <a class="font-semibold underline" href="/admissions">Admissions page</a>. You can also <a class="font-semibold underline" href="https://forms.gle/xjKGsve4bv42sNKj9" target="_blank" rel="noopener">apply online</a>.';
      }
      if (/course|department|branch|programme|btech|mtech|bca|bba|diploma/.test(text)) {
        return 'VSM offers B.Tech, M.Tech, BCA, BBA and Diploma programmes. View all <a class="font-semibold underline" href="/departments">departments and courses</a>.';
      }
      if (/placement|job|company|recruit/.test(text)) {
        return 'Visit the <a class="font-semibold underline" href="/placements">Placement page</a> for placement records, training and recruiter information.';
      }
      if (/exam|result|timetable|academic|notification/.test(text)) {
        return 'Exam notifications, timetables and results are listed on the <a class="font-semibold underline" href="/academics">Academics page</a>.';
      }
      if (/contact|phone|call|address|email/.test(text)) {
        return 'You can find contact details and the college location on the <a class="font-semibold underline" href="/contact">Contact page</a>.';
      }
      if (/campus|hostel|bus|transport|sports|library|facilit/.test(text)) {
        return 'Explore hostels, transport, sports, library and other facilities on the <a class="font-semibold underline" href="/campus">Campus Life page</a>.';
      }
      if (/erp|portal|login/.test(text)) {
        return 'The Ocean ERP portal is available here: <a class="font-semibold underline" href="https://vsm.edu.in/oceanerp/" target="_blank" rel="noopener">Open ERP Login</a>.';
      }
      if (/hello|hi|hey|namaste/.test(text)) {
        return 'Namaste! How can I help you with VSM College today?';
      }
      return 'I can help with admissions, courses, placements, academics, ERP, facilities and contact information. Please choose a topic or ask a more specific question.';
    };

    const ask = function (question) {
      const cleanQuestion = question.trim();
      if (!cleanQuestion) return;
      addMessage(escapeHtml(cleanQuestion), true);
      input.value = '';
      window.setTimeout(function () { addMessage(getAnswer(cleanQuestion), false); }, 250);
    };

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      ask(input.value);
    });

    root.querySelectorAll('.chat-suggestion').forEach(function (button) {
      button.addEventListener('click', function () {
        ask(button.dataset.message || '');
      });
    });
  }

  function initSplineCard() {
    document.querySelectorAll('[data-spline-card]').forEach(function (card) {
      card.addEventListener('pointermove', function (event) {
        const bounds = card.getBoundingClientRect();
        card.style.setProperty('--x', (event.clientX - bounds.left) + 'px');
        card.style.setProperty('--y', (event.clientY - bounds.top) + 'px');
      });
    });
  }

  function initGalleryLightbox() {
    const dialog = document.getElementById('gallery-dialog');
    const image = document.getElementById('gallery-dialog-image');
    const title = document.getElementById('gallery-dialog-title');
    const closeButton = document.getElementById('gallery-close');
    if (!dialog || !image || !title || !closeButton || !dialog.showModal) return;

    document.querySelectorAll('[data-gallery-image]').forEach(function (button) {
      button.addEventListener('click', function () {
        const src = button.getAttribute('data-gallery-image');
        const label = button.getAttribute('data-gallery-title') || 'Gallery image';
        if (!src) return;
        image.src = src;
        image.alt = label;
        title.textContent = label;
        dialog.showModal();
      });
    });

    closeButton.addEventListener('click', function () { dialog.close(); });
    dialog.addEventListener('click', function (event) {
      if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', function () { image.removeAttribute('src'); });
  }

  const init = function () {
    initAnnouncements();
    initChat();
    initSplineCard();
    initGalleryLightbox();
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
