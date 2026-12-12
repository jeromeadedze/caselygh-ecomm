/*
 * What this file does: Storefront extras: filters, toasts, cart updates without reload, form checks,
 *   the phone preview and the newsletter card.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the scripts from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing in the browser and on my phone, and getting problems fixed.
 */
// Small enhancements for the storefront. Every page still works without JS.
(function () {
  // Auto-submit filter dropdowns on the shop page.
  document.querySelectorAll('[data-autosubmit]').forEach((el) => {
    el.addEventListener('change', () => el.form && el.form.submit());
  });

  // Hide success toasts after a few seconds. Warnings and errors stay until dismissed.
  window.caselyDismissToast = window.caselyDismissToast || ((t) => {
    if (!t || t.classList.contains('is-leaving')) return;
    t.classList.add('is-leaving');
    setTimeout(() => t.remove(), 200);
  });
  const dismiss = (t) => window.caselyDismissToast(t);
  document.querySelectorAll('.toast-success').forEach((toast) => {
    setTimeout(() => dismiss(toast), 6000);
  });

  // Something just went into the cart: give the header's cart count a quick bump
  // so it's clear where it went.
  if (document.querySelector('.toast-success .toast-link')) {
    const count = document.querySelector('.cart-count');
    if (count) count.classList.add('is-bumped');
  }

  // ---------- Form checks ----------
  // Before a form is sent, each field is checked here and any problem is shown
  // in plain words right under that field. The server checks everything again,
  // so these checks only save the customer a round trip.
  const fieldLabel = (el) => {
    const span = el.closest('label') && el.closest('label').querySelector('span');
    const legend = el.closest('fieldset') && el.closest('fieldset').querySelector('legend');
    return ((span || legend || {}).textContent || 'This field').trim().replace(/\s*\(.*\)$/, '');
  };
  const problemWith = (el) => {
    const v = el.validity;
    const value = (el.value || '').trim();
    if (v.valueMissing || (el.required && el.type !== 'file' && el.type !== 'checkbox' && el.type !== 'radio' && !value)) {
      if (el.dataset.msgMissing) return el.dataset.msgMissing;
      if (el.type === 'radio') return 'Choose one of these options.';
      if (el.tagName === 'SELECT') return 'Choose ' + fieldLabel(el).toLowerCase() + '.';
      return fieldLabel(el) + ' is required.';
    }
    if (v.typeMismatch && el.type === 'email') return 'Enter an email address like name@example.com.';
    if (v.typeMismatch) return 'Check this and try again.';
    if (v.tooShort) return 'Use at least ' + el.minLength + ' characters.';
    if (v.tooLong) return 'Use ' + el.maxLength + ' characters or fewer.';
    if (v.badInput) return 'Enter a number.';
    if (v.rangeUnderflow) return 'Enter ' + el.min + ' or more.';
    if (v.rangeOverflow) return 'Enter ' + el.max + ' or less.';
    if (v.stepMismatch) return 'Enter a whole number.';
    if (v.patternMismatch) return el.dataset.msgPattern || 'Check the format and try again.';
    if (value && el.dataset.rule === 'phone' && !/^\+?\d{9,15}$/.test(value.replace(/[\s-]/g, ''))) {
      return 'Enter a phone number like 024 123 4567.';
    }
    if (value && el.dataset.rule === 'password' && !(/[A-Za-z]/.test(value) && /\d/.test(value))) {
      return 'Add at least one letter and one number.';
    }
    if (el.dataset.match) {
      const other = el.form.elements[el.dataset.match];
      if (other && value && el.value !== other.value) return el.dataset.msgMatch || 'These don’t match.';
    }
    if (el.dataset.differ) {
      const other = el.form.elements[el.dataset.differ];
      if (other && value && el.value === other.value) return el.dataset.msgDiffer || 'Use something different.';
    }
    if (el.dataset.notValue && value && value.toLowerCase() === el.dataset.notValue.toLowerCase()) {
      return el.dataset.msgNotValue || 'Use something different.';
    }
    return '';
  };
  let errorCount = 0;
  const showProblem = (el, text) => {
    let note = el._errorNote;
    if (!text) {
      if (note) note.hidden = true;
      el.removeAttribute('aria-invalid');
      return true;
    }
    if (!note) {
      note = document.createElement('span');
      note.className = 'field-error field-error-inline';
      note.id = 'field-error-' + (++errorCount);
      // Inside a <label> the note would become part of the field's name, so screen
      // readers get it once, as the field's description, instead.
      note.setAttribute('aria-hidden', 'true');
      const spot = el.type === 'radio' ? el.closest('fieldset') : el;
      if (spot === el && el.closest('label')) el.closest('label').append(note);
      else (spot || el).after(note);
      el.setAttribute('aria-describedby', ((el.getAttribute('aria-describedby') || '') + ' ' + note.id).trim());
      el._errorNote = note;
    }
    note.textContent = text;
    note.hidden = false;
    el.setAttribute('aria-invalid', 'true');
    return false;
  };
  const check = (el) => showProblem(el, problemWith(el));
  const checkable = (f) => f instanceof HTMLFormElement
    && !f.matches('[data-inline], [method="dialog"], .footer-signup-form, [data-no-check]');
  const fieldsOf = (f) => [...f.elements].filter((el) => el.willValidate && !el.disabled && el.type !== 'hidden'
    && (el.type !== 'radio' || f.elements[el.name][0] === el || f.elements[el.name] === el) // one check per radio group
    && (el.required || el.minLength > 0 || el.maxLength > 0 || el.pattern || el.min || el.max
      || el.type === 'email' || el.type === 'number' || el.dataset.rule || el.dataset.match || el.dataset.differ));
  document.querySelectorAll('form').forEach((f) => { if (checkable(f) && fieldsOf(f).length) f.noValidate = true; });
  // A problem the server sent back sits under its field already; it goes once the field is fixed.
  document.querySelectorAll('[data-server-error]').forEach((el) => { el._errorNote = document.getElementById(el.dataset.serverError); });
  // Runs before any other submit handler, so a form with a problem is never sent.
  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (!checkable(f) || !f.noValidate) return;
    const bad = fieldsOf(f).filter((el) => !check(el));
    if (!bad.length) return;
    e.preventDefault();
    e.stopPropagation();
    bad[0].focus();
  }, true);
  // While a field shows a problem, it re-checks as the customer types, so the
  // message goes as soon as it's fixed. A field left with a wrong value is checked on leaving it.
  document.addEventListener('input', (e) => {
    const el = e.target;
    if (el._errorNote && !el._errorNote.hidden) check(el);
    if (!el.form) return;
    el.form.querySelectorAll('[data-match="' + el.name + '"], [data-differ="' + el.name + '"]').forEach((twin) => {
      if (twin._errorNote && !twin._errorNote.hidden) check(twin);
    });
  });
  document.addEventListener('focusout', (e) => {
    const el = e.target;
    if (!el.form || !el.form.noValidate || !el.value || el.type === 'radio') return;
    if (fieldsOf(el.form).includes(el)) check(el);
  });

  // Buttons that send a form to the server show they're working, and a second
  // click can't send it twice (e.g. two orders from a double-clicked Pay).
  document.querySelectorAll('form[data-pending]').forEach((f) => {
    f.addEventListener('submit', (e) => {
      if (f.matches('[data-inline]') && window.fetch) return; // the in-place handler below shows its own busy state
      if (f.dataset.busy === '1') { e.preventDefault(); return; }
      f.dataset.busy = '1';
      const btn = e.submitter || f.querySelector('[type="submit"]');
      if (!btn) return;
      btn.dataset.idleHtml = btn.innerHTML;
      btn.classList.add('is-busy');
      btn.setAttribute('aria-disabled', 'true');
      btn.textContent = f.dataset.pending;
    });
  });
  // Coming back with the browser's Back button: the form is ready to use again.
  window.addEventListener('pageshow', (e) => {
    if (!e.persisted) return;
    document.querySelectorAll('form[data-busy="1"]').forEach((f) => {
      f.dataset.busy = '';
      f.querySelectorAll('.is-busy').forEach((b) => {
        b.classList.remove('is-busy');
        b.removeAttribute('aria-disabled');
        if (b.dataset.idleHtml) b.innerHTML = b.dataset.idleHtml;
      });
    });
  });

  // A photo that no longer exists shows the same box as a case with no photo.
  const swapMissingImage = (img) => {
    if (img.closest('.hero-ring')) return;
    const box = document.createElement('span');
    box.className = ('image-placeholder ' + img.className).trim();
    box.textContent = 'No photo yet';
    img.replaceWith(box);
  };
  document.addEventListener('error', (e) => {
    if (e.target.tagName === 'IMG') swapMissingImage(e.target);
  }, true);
  document.querySelectorAll('img').forEach((img) => {
    if (img.complete && img.naturalWidth === 0 && img.getAttribute('src')) swapMissingImage(img);
  });

  // Quick admin actions update the list where it is, with no page reload.
  // If anything goes wrong, the form simply submits the normal way.
  document.addEventListener('submit', async (e) => {
    const f = e.target;
    if (!f.matches('form[data-inline]') || !window.fetch) return;
    if (f.matches('[data-confirm-title]') && f.dataset.confirmed !== '1') return; // asks first, below
    e.preventDefault();
    const btn = e.submitter || f.querySelector('[type="submit"]');
    if (f.dataset.busy === '1') {
      f.dataset.again = '1'; // a quick second press counts once the first has finished
      return;
    }
    f.dataset.busy = '1';
    const label = btn ? btn.getAttribute('aria-label') : null;
    if (btn) btn.setAttribute('aria-busy', 'true');
    if (btn && f.dataset.pending) {
      btn.classList.add('is-busy');
      btn.textContent = f.dataset.pending;
    }
    const row = f.closest('[id]');
    const action = f.getAttribute('action');
    try {
      const body = new FormData(f);
      if (btn && btn.name) body.append(btn.name, btn.value); // FormData leaves out the pressed button
      const res = await fetch(f.action, { method: 'POST', body, credentials: 'same-origin' });
      const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
      const fresh = doc.querySelector(f.dataset.inline);
      const current = document.querySelector(f.dataset.inline);
      if (!res.ok || !fresh || !current) {
        window.location.assign(res.url || window.location.href); // e.g. logged out: show that page
        return;
      }
      const keepY = window.scrollY;
      current.replaceWith(fresh);
      window.scrollTo({ top: keepY, behavior: 'instant' });
      const newRow = row && row.id ? document.getElementById(row.id) : null;
      const inRow = newRow && newRow.querySelector('form[action="' + action + '"]');
      const same = inRow && label ? [...inRow.querySelectorAll('button')].find((b) => b.getAttribute('aria-label') === label) : null;
      // A field to fix or a confirmation message comes first; otherwise stay on the same button.
      const focusTo = fresh.querySelector('[aria-invalid="true"], [data-focus-after]')
        || (same && !same.disabled ? same : null)
        || (inRow && inRow.querySelector('button:not([disabled])'))
        || (newRow && newRow.querySelector('button:not([disabled]), a'))
        || fresh.querySelector('button:not([disabled]), a');
      if (focusTo) focusTo.focus({ preventScroll: true });
      window.scrollTo({ top: keepY, behavior: 'instant' });
      const count = doc.querySelector('.cart-count');
      const myCount = document.querySelector('.cart-count');
      if (count && myCount) myCount.textContent = count.textContent;
      if (f.dataset.again === '1' && same && !same.disabled) same.click();
      const stack = doc.querySelector('.toast-stack');
      if (stack) {
        document.querySelectorAll('.toast-stack').forEach((old) => old.remove());
        document.body.append(stack);
        stack.querySelectorAll('.toast-success').forEach((toast) => setTimeout(() => dismiss(toast), 6000));
      }
    } catch (err) {
      delete f.dataset.busy;
      f.submit();
    }
  });

  // A closed studio waits here as a small tab until it's reopened or discarded.
  const showStudioTab = () => {
    let saved = null;
    try { saved = JSON.parse(localStorage.getItem('casely-minimized') || 'null'); } catch (e) { return; }
    if (!saved) return;
    const designLink = document.querySelector('.main-nav a[href*="design.php"]');
    const away = document.body.classList.contains('admin-ui') || /\/(checkout|login|register|order_confirmation)\.php$/.test(location.pathname);
    if (!designLink || away) return;
    if (Date.now() - saved.at > 24 * 3600 * 1000) {
      localStorage.removeItem('casely-minimized');
      return;
    }
    const tab = document.createElement('div');
    tab.className = 'studio-tab';
    const open = document.createElement('a');
    open.className = 'studio-tab-open';
    open.href = designLink.href;
    open.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="3"/><circle cx="10" cy="7" r="1.5"/></svg><span><strong>Continue your design</strong><span class="studio-tab-model"></span></span>';
    open.querySelector('.studio-tab-model').textContent = saved.model || 'Custom case';
    const discard = document.createElement('form');
    discard.action = '#';
    discard.dataset.confirmTitle = 'Discard this design?';
    discard.dataset.confirmBody = "Your photos and changes in this design will be removed from this browser. Saved drafts aren't affected.";
    discard.dataset.confirmYes = 'Discard design';
    discard.dataset.confirmNo = 'Keep design';
    discard.innerHTML = '<button type="submit" class="studio-tab-discard" aria-label="Discard your design"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>';
    discard.addEventListener('submit', (e) => {
      if (discard.dataset.confirmed !== '1') return;
      e.preventDefault();
      localStorage.removeItem('casely-minimized');
      const req = indexedDB.open('casely-studio', 1);
      req.onupgradeneeded = () => req.result.createObjectStore('pending');
      req.onsuccess = () => req.result.transaction('pending', 'readwrite').objectStore('pending').delete('design');
      tab.remove();
    });
    tab.append(open, discard);
    let isNew = false;
    try {
      isNew = sessionStorage.getItem('casely-tab-new') === '1';
      sessionStorage.removeItem('casely-tab-new');
    } catch (e) { /* no entrance, the tab still shows */ }
    if (isNew) tab.classList.add('is-new');
    document.body.append(tab);
  };
  showStudioTab();

  // Actions that reload the same page bring you back to where you were.
  const PLACE_KEY = 'casely-place';
  document.querySelectorAll('form[data-keep-place]').forEach((f) => {
    f.addEventListener('submit', () => {
      try {
        sessionStorage.setItem(PLACE_KEY, JSON.stringify({ path: location.pathname, y: window.scrollY, at: Date.now() }));
      } catch (e) { /* the page's own anchor still applies */ }
    });
  });
  try {
    const place = JSON.parse(sessionStorage.getItem(PLACE_KEY) || 'null');
    sessionStorage.removeItem(PLACE_KEY);
    if (place && place.path === location.pathname && Date.now() - place.at < 60000) {
      const goBack = () => window.scrollTo({ top: place.y, behavior: 'instant' });
      goBack();
      window.addEventListener('load', goBack, { once: true }); // again once images have their height
    }
  } catch (e) { /* stay at the top */ }

  // Actions that can't be undone ask first, naming what will be lost. Without
  // JavaScript the form simply submits.
  let confirmBox = null;
  function askToConfirm(form) {
    if (!confirmBox) {
      confirmBox = document.createElement('dialog');
      confirmBox.className = 'signin-dialog';
      confirmBox.setAttribute('aria-labelledby', 'confirm-title');
      confirmBox.innerHTML = '<h2 class="section-title-sm" id="confirm-title"></h2><p class="muted"></p>' +
        '<div class="button-row" style="margin-top: 1.25rem;"><button type="button" class="btn btn-danger" data-yes></button><button type="button" class="btn btn-outline" data-no></button></div>';
      document.body.append(confirmBox);
      confirmBox.querySelector('[data-no]').addEventListener('click', () => confirmBox.close());
    }
    confirmBox.querySelector('h2').textContent = form.dataset.confirmTitle;
    confirmBox.querySelector('p').textContent = form.dataset.confirmBody;
    const yes = confirmBox.querySelector('[data-yes]');
    const no = confirmBox.querySelector('[data-no]');
    yes.textContent = form.dataset.confirmYes;
    no.textContent = form.dataset.confirmNo;
    yes.onclick = () => {
      confirmBox.close();
      form.dataset.confirmed = '1';
      form.requestSubmit();
    };
    confirmBox.showModal();
    no.focus(); // the safe choice is the default
  }
  // Listens on the document so forms that were updated in place still ask.
  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!form.matches('form[data-confirm-title]') || form.dataset.confirmed === '1') return;
    e.preventDefault();
    askToConfirm(form);
  });

  // Remember the customer's phone in this browser, so they only choose it once.
  // The cookie lets the shop show their cases straight away; 'all' forgets it.
  const savedPhone = {
    get() { try { return localStorage.getItem('casely-phone') || ''; } catch (e) { return ''; } },
    set(id) {
      if (!id) return;
      const forget = id === 'all';
      document.cookie = 'casely_phone=' + (forget ? '' : encodeURIComponent(id)) + '; path=/; samesite=lax; max-age=' + (forget ? 0 : 31536000);
      try { if (forget) localStorage.removeItem('casely-phone'); else localStorage.setItem('casely-phone', id); } catch (e) { /* not remembered */ }
    },
  };
  const finderSelect = document.querySelector('.phone-finder select[name="model"]');
  if (finderSelect && [...finderSelect.options].some((o) => o.value && o.value === savedPhone.get())) {
    finderSelect.value = savedPhone.get();
  }
  // Phones saved before the cookie existed still reach the shop.
  if (savedPhone.get() && !/(^|; )casely_phone=\d/.test(document.cookie)) savedPhone.set(savedPhone.get());
  const shopModel = document.getElementById('shop-model');
  // Only an explicit "All phones" forgets the phone, not a visit with none chosen.
  if (shopModel && (shopModel.value !== 'all' || new URLSearchParams(location.search).get('model') === 'all')) savedPhone.set(shopModel.value);

  // ---------- Home page ----------
  // Sections rise into place once as they enter the screen. The class is added
  // from here, so without JavaScript everything is simply visible.
  // Marketing sections slide into place piece by piece as you scroll, once.
  // The Instagram row reveals as one piece: it scrolls sideways on phones, so photos off to the side
  // would never be seen by the observer and would stay invisible.
  const REVEAL_PIECES = '.section-title, .section-title-sm, .ig-head, .phone-finder, .product-card, .collection-tile, .how-step, .ig-strip, .ig-reward, .benefits-visual, .benefit-list li, .benefits .btn, .faq-item, .final-cta, .customer-photos li, .collab-card, .collab-invite, .customer-review';
  const revealSections = document.querySelectorAll('[data-reveal]');
  if (revealSections.length && 'IntersectionObserver' in window) {
    document.documentElement.classList.add('js-reveal');
    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        const piece = entry.target;
        io.unobserve(piece);
        piece.classList.add('is-visible');
        // Hand the element back to its own hover and press transitions.
        setTimeout(() => {
          piece.classList.remove('reveal-piece', 'is-visible');
          piece.style.removeProperty('--reveal-delay');
        }, 1000);
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -6% 0px' });
    revealSections.forEach((section) => {
      const pieces = [...section.querySelectorAll(REVEAL_PIECES)].filter((el) => !el.parentElement.closest('.final-cta'));
      (pieces.length ? pieces : [section]).forEach((piece) => {
        const siblings = [...piece.parentElement.children];
        piece.style.setProperty('--reveal-delay', (siblings.indexOf(piece) % 4) * 60 + 'ms');
        piece.classList.add('reveal-piece');
        io.observe(piece);
      });
    });
  }

  // Tagline: each word lights up in reading order as the section scrolls in.
  const tagline = document.querySelector('[data-word-reveal]');
  if (tagline && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    tagline.querySelectorAll('.tagline-line').forEach((line) => {
      const words = line.textContent.trim().split(/\s+/);
      line.textContent = '';
      words.forEach((word, i) => {
        const span = document.createElement('span');
        span.className = 'tagline-word';
        span.textContent = word;
        line.append(span, i < words.length - 1 ? ' ' : '');
      });
    });
    const words = Array.from(tagline.querySelectorAll('.tagline-word'));
    let lit = 0;
    let queued = false;
    const light = () => {
      queued = false;
      const r = tagline.getBoundingClientRect();
      const vh = window.innerHeight;
      // Starts as the text enters the lower part of the screen, done by the middle.
      const progress = (vh * 0.85 - r.top) / (vh * 0.85 - vh * 0.4);
      const next = Math.round(Math.max(0, Math.min(1, progress)) * words.length);
      for (; lit < next; lit++) words[lit].classList.add('is-lit');
      if (lit >= words.length) window.removeEventListener('scroll', onScroll);
    };
    const onScroll = () => {
      if (queued) return;
      queued = true;
      requestAnimationFrame(light);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    light();
  }

  // After a form comes back with an error, put the cursor in the field that needs fixing.
  const firstInvalid = document.querySelector('form [aria-invalid="true"]');
  if (firstInvalid) firstInvalid.focus();

  // ---------- Product page: phone model, case type, price, stock ----------
  const form = document.getElementById('buy-form');
  if (!form) return;

  const variants = JSON.parse(form.dataset.variants || '{}');
  const brandSelect = document.getElementById('brand-select');
  const modelSelect = document.getElementById('model-select');
  const qtyInput = form.querySelector('input[name="qty"]');
  const priceEl = document.querySelector('[data-price]');
  const totalEl = form.querySelector('[data-total]');
  const stockEl = form.querySelector('[data-stock]');
  const addBtn = form.querySelector('[data-add-btn]');
  const ghs = (n) => 'GHS\u00a0' + n.toLocaleString('en-US', { minimumFractionDigits: Number.isInteger(n) ? 0 : 2, maximumFractionDigits: 2 });

  // ---------- "On your phone" preview (js/case-mockup.js) ----------
  const media = document.getElementById('product-media');
  const design = media && media.dataset.design ? JSON.parse(media.dataset.design) : null;
  const mockupBox = media && media.querySelector('[data-mockup]');
  const photoEl = media && media.querySelector('.pdm-photo');
  const viewBtns = Array.from(document.querySelectorAll('[data-view]'));
  const modelName = () => (modelSelect.selectedOptions[0] ? modelSelect.selectedOptions[0].textContent.trim() : '');

  function drawMockup() {
    if (!design || !mockupBox || !window.CaselyMockup) return;
    const name = modelName();
    mockupBox.innerHTML = window.CaselyMockup.render(design, name);
    mockupBox.setAttribute('aria-label', media.dataset.title + ' case on ' + (name || 'your phone'));
    document.querySelectorAll('[data-mockup-model]').forEach((el) => (el.textContent = name || 'your phone'));
  }
  function setView(view) {
    if (!design || !mockupBox) return;
    const mock = view === 'mockup';
    media.classList.toggle('is-mockup', mock);
    mockupBox.setAttribute('aria-hidden', mock ? 'false' : 'true');
    if (photoEl) photoEl.setAttribute('aria-hidden', mock ? 'true' : 'false');
    viewBtns.forEach((b) => b.setAttribute('aria-pressed', b.dataset.view === view ? 'true' : 'false'));
  }
  if (design && media) {
    media.style.setProperty('--mockup-backdrop', design.backdrop || '');
    viewBtns.forEach((b) => b.addEventListener('click', () => setView(b.dataset.view)));
    drawMockup();
    if (!photoEl) setView('mockup');
  }
  // Picking a phone shows the case on that phone.
  const showOnModel = () => { drawMockup(); setView('mockup'); };

  // Phones: a bar with the next step until the buy form scrolls into view.
  const bar = document.getElementById('buy-bar');
  let phoneChosen = false;
  function updateBar(v) {
    if (!bar) return;
    bar.querySelector('[data-bar-phone]').textContent = phoneChosen ? modelName() : 'Which phone is yours?';
    bar.querySelector('[data-bar-price]').textContent = v ? ghs(v.price) : '';
    const add = bar.querySelector('[data-bar-add]');
    add.hidden = !phoneChosen;
    add.disabled = !v || v.stock < 1;
    bar.querySelector('[data-bar-choose]').hidden = phoneChosen;
  }
  if (bar && 'IntersectionObserver' in window) {
    bar.querySelector('[data-bar-choose]').addEventListener('click', () => {
      form.scrollIntoView({ block: 'start', behavior: 'instant' });
      brandSelect.focus({ preventScroll: true });
    });
    new IntersectionObserver(([entry]) => {
      bar.hidden = entry.isIntersecting || entry.boundingClientRect.top < 0;
    }).observe(form.querySelector('.buy-row'));
  }

  function current() {
    const brand = variants[brandSelect.value] || {};
    const model = brand[modelSelect.value] || {};
    const type = form.querySelector('input[name="case_type"]:checked').value;
    return model[type] || null;
  }

  function update() {
    const v = current();
    const qty = parseInt(qtyInput.value, 10) || 1;
    updateBar(v);
    if (!v) {
      stockEl.textContent = 'Not available for this phone in that case type.';
      stockEl.classList.add('is-low');
      addBtn.disabled = true;
      return;
    }
    priceEl.textContent = ghs(v.price);
    totalEl.textContent = ghs(v.price * qty);
    addBtn.disabled = v.stock < 1;
    stockEl.classList.toggle('is-low', v.stock < 4);
    stockEl.textContent = v.stock < 1 ? 'Sold out for this phone.' : v.stock < 4 ? 'Only ' + v.stock + ' left for this phone.' : '';
    qtyInput.max = Math.max(1, Math.min(10, v.stock));
    if (qty > qtyInput.max) qtyInput.value = qtyInput.max;
  }

  function fillModels() {
    const models = variants[brandSelect.value] || {};
    modelSelect.innerHTML = '';
    Object.keys(models).forEach((id) => {
      const opt = document.createElement('option');
      opt.value = id;
      opt.textContent = models[id].name;
      modelSelect.appendChild(opt);
    });
  }
  brandSelect.addEventListener('change', () => {
    fillModels();
    phoneChosen = true;
    savedPhone.set(modelSelect.value);
    update();
    showOnModel();
  });
  // A different phone than the saved one: the "made for your phone" note no longer applies.
  const fitNote = document.querySelector('[data-fit-note]');
  const hideFitNote = () => { if (fitNote) fitNote.hidden = true; };
  brandSelect.addEventListener('change', hideFitNote);
  modelSelect.addEventListener('change', () => {
    hideFitNote();
    phoneChosen = true;
    savedPhone.set(modelSelect.value);
    update();
    showOnModel();
  });
  form.querySelectorAll('input[name="case_type"]').forEach((r) => r.addEventListener('change', update));
  form.querySelectorAll('[data-qty]').forEach((btn) =>
    btn.addEventListener('click', () => {
      const next = (parseInt(qtyInput.value, 10) || 1) + parseInt(btn.dataset.qty, 10);
      qtyInput.value = Math.max(1, Math.min(parseInt(qtyInput.max, 10) || 10, next));
      update();
    })
  );

  // Start on the phone they already chose, if this case is made for it.
  const savedBrand = Object.keys(variants).find((b) => variants[b][savedPhone.get()]);
  if (savedBrand) {
    brandSelect.value = savedBrand;
    fillModels();
    modelSelect.value = savedPhone.get();
    phoneChosen = true;
    showOnModel();
  }
  update();
})();

// Admin > Arrange shop order: drag by the handle, the arrow buttons, or type a position.
(function () {
  const list = document.querySelector('[data-sortable]');
  if (!list) return;
  const status = document.querySelector('[data-sortable-status]');
  const items = () => [...list.children];
  const name = (li) => li.querySelector('.arrange-name strong').textContent;
  const renumber = (moved) => {
    items().forEach((li, i) => { li.querySelector('input').value = i + 1; });
    if (moved && status) status.textContent = name(moved) + ' is now number ' + (items().indexOf(moved) + 1) + ' of ' + items().length + '.';
  };
  const moveTo = (li, index) => {
    const others = items().filter((x) => x !== li);
    index = Math.max(0, Math.min(others.length, index));
    list.insertBefore(li, others[index] || null);
    renumber(li);
  };

  list.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-move]');
    if (!btn) return;
    const li = btn.closest('li');
    moveTo(li, items().indexOf(li) + (btn.dataset.move === 'up' ? -1 : 1));
    btn.focus();
  });

  list.addEventListener('change', (e) => {
    if (!e.target.matches('input')) return;
    const n = parseInt(e.target.value, 10);
    if (n >= 1) moveTo(e.target.closest('li'), n - 1); else renumber();
  });
  // Enter in a position box moves the case instead of saving the whole form.
  list.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && e.target.matches('input')) { e.preventDefault(); e.target.dispatchEvent(new Event('change', { bubbles: true })); }
  });

  // Pointer drag (mouse and touch) on the handle.
  list.addEventListener('pointerdown', (e) => {
    const handle = e.target.closest('.arrange-handle');
    if (!handle) return;
    e.preventDefault();
    const li = handle.closest('li');
    li.classList.add('is-dragging');
    handle.setPointerCapture(e.pointerId);
    const onMove = (ev) => {
      const over = items().find((x) => x !== li && (() => { const r = x.getBoundingClientRect(); return ev.clientY >= r.top && ev.clientY <= r.bottom; })());
      if (over) {
        const r = over.getBoundingClientRect();
        list.insertBefore(li, ev.clientY < r.top + r.height / 2 ? over : over.nextSibling);
      }
      // Scroll the page when dragging near the top or bottom edge.
      if (ev.clientY < 60) window.scrollBy(0, -12); else if (ev.clientY > innerHeight - 60) window.scrollBy(0, 12);
    };
    const onUp = () => {
      li.classList.remove('is-dragging');
      handle.removeEventListener('pointermove', onMove);
      handle.removeEventListener('pointerup', onUp);
      handle.removeEventListener('pointercancel', onUp);
      renumber(li);
    };
    handle.addEventListener('pointermove', onMove);
    handle.addEventListener('pointerup', onUp);
    handle.addEventListener('pointercancel', onUp);
  });
})();

// Checkout: the delivery area and weekend delivery update the fee, arrival date and total.
(function () {
  const box = document.querySelector('[data-delivery]');
  if (!box) return;
  const subtotal = parseFloat(box.dataset.subtotal) || 0;
  const discount = () => parseFloat(box.dataset.discount) || 0;
  const weekend = box.querySelector('input[name="weekend_delivery"]');
  const ghs = (n) => 'GHS ' + n.toLocaleString('en-GH', { minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: 2 });
  const update = () => {
    const chosen = box.querySelector('input[name="delivery_option"]:checked');
    if (!chosen) return;
    const wFee = chosen.dataset.weekendFee;
    const canWeekend = wFee !== '';
    if (weekend) {
      weekend.disabled = !canWeekend;
      if (!canWeekend) weekend.checked = false;
      box.querySelector('[data-weekend-price]').textContent = canWeekend ? '(+' + ghs(parseFloat(wFee)) + ')' : '';
      box.querySelector('[data-weekend-hint]').textContent = canWeekend
        ? 'We also deliver on Saturday and Sunday, so it can arrive sooner.'
        : 'Not available for this area.';
    }
    const useWeekend = weekend && weekend.checked;
    box.querySelectorAll('input[name="delivery_option"]').forEach((r) => {
      r.closest('label').querySelector('[data-eta-text]').textContent =
        useWeekend && r.dataset.weekendFee !== '' ? r.dataset.etaWeekend : r.dataset.eta;
    });
    const fee = parseFloat(chosen.dataset.fee) + (useWeekend ? parseFloat(wFee) : 0);
    const zone = chosen.closest('label').querySelector('strong').textContent;
    document.querySelectorAll('[data-delivery-fee]').forEach((el) => { el.textContent = ghs(fee); });
    document.querySelectorAll('[data-delivery-zone]').forEach((el) => { el.textContent = ' · ' + zone + (useWeekend ? ', weekend' : ''); });
    document.querySelectorAll('[data-total]').forEach((el) => { el.textContent = ghs(subtotal - discount() + fee); });
  };
  box.addEventListener('change', update);
  update();

  // Discount code: Apply checks it and shows the saving. The code is checked again when the order is placed.
  const dBox = document.querySelector('[data-discount-box]');
  if (!dBox) return;
  const input = dBox.querySelector('input');
  const apply = dBox.querySelector('[data-discount-apply]');
  const msg = dBox.querySelector('#discount-msg');
  const row = document.querySelector('[data-discount-row]');
  const setDiscount = (amount, code) => {
    box.dataset.discount = amount;
    row.hidden = !amount;
    row.querySelector('[data-discount-code]').textContent = amount ? ' · ' + code : '';
    row.querySelector('[data-discount-amount]').textContent = amount ? '−' + ghs(amount) : '';
    update();
  };
  apply.hidden = false;
  const check = async () => {
    const code = input.value.trim();
    if (!code) { setDiscount(0); msg.textContent = ''; return; }
    apply.disabled = true;
    try {
      const res = await fetch(dBox.dataset.checkUrl + '?code=' + encodeURIComponent(code), { headers: { Accept: 'application/json' } });
      const data = await res.json();
      msg.className = 'small ' + (data.success ? 'discount-ok' : 'field-error');
      msg.textContent = data.success ? data.code + ': ' + data.label + ' applied.' : data.error;
      input.setAttribute('aria-invalid', data.success ? 'false' : 'true');
      setDiscount(data.success ? data.discount : 0, data.code);
    } catch (e) {
      msg.className = 'small field-error';
      msg.textContent = 'Could not check the code. It will be checked when you pay.';
    } finally {
      apply.disabled = false;
    }
  };
  apply.addEventListener('click', check);
  input.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); check(); } });
  // Editing the code removes the old saving until it is applied again.
  input.addEventListener('input', () => { if (parseFloat(box.dataset.discount)) { setDiscount(0); msg.textContent = ''; } });
})();

// Admin menu: one row. Keep the current page in view and fade the edge that has more links past it.
(function () {
  const nav = document.querySelector('.admin-ui .admin-nav');
  if (!nav) return;
  const mark = () => {
    const more = [];
    if (nav.scrollLeft > 2) more.push('start');
    if (nav.scrollLeft + nav.clientWidth < nav.scrollWidth - 2) more.push('end');
    nav.dataset.more = more.join(' ');
  };
  const active = nav.querySelector('.is-active');
  if (active && nav.scrollWidth > nav.clientWidth) {
    const left = active.getBoundingClientRect().left - nav.getBoundingClientRect().left + nav.scrollLeft;
    nav.scrollLeft = left - (nav.clientWidth - active.offsetWidth) / 2;
  }
  mark();
  nav.addEventListener('scroll', mark, { passive: true });
  window.addEventListener('resize', mark);
})();

// "Join our email list" card, bottom right. Shows from the second page of a visit,
// after a short wait, to people not on the list. Closing it hides it for two weeks;
// joining (here or in the footer) hides it for good on this browser.
(function () {
  const card = document.querySelector('[data-list-nudge]');
  const KEY = 'casely-list';
  let state = {};
  try { state = JSON.parse(localStorage.getItem(KEY) || '{}') || {}; } catch (e) { return; }
  const save = (s) => { try { localStorage.setItem(KEY, JSON.stringify(s)); } catch (e) { /* private mode */ } };
  // Joined through the footer: remember it.
  if (document.querySelector('.signup-done')) { save({ joined: true }); }
  if (!card || state.joined || (state.closedAt && Date.now() - state.closedAt < 14 * 864e5)) return;

  let views = 0;
  try {
    views = Number(sessionStorage.getItem('casely-views') || 0) + 1;
    sessionStorage.setItem('casely-views', String(views));
  } catch (e) { return; }
  if (views < 2) return;

  const close = () => {
    card.classList.remove('is-shown');
    setTimeout(() => { if (!card.classList.contains('is-shown')) card.hidden = true; }, 200);
  };
  card.querySelector('[data-list-nudge-close]').addEventListener('click', () => {
    if (!state.joined) { state = { closedAt: Date.now() }; save(state); }
    close();
  });
  card.addEventListener('keydown', (e) => { if (e.key === 'Escape') card.querySelector('[data-list-nudge-close]').click(); });

  const form = card.querySelector('form');
  form.addEventListener('submit', async (e) => {
    if (!window.fetch || e.defaultPrevented) return; // without fetch the page reloads and the footer shows the result
    e.preventDefault();
    const btn = form.querySelector('button');
    if (btn.getAttribute('aria-disabled') === 'true') return;
    btn.setAttribute('aria-disabled', 'true');
    btn.textContent = 'Joining…';
    try {
      const res = await fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin' });
      const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
      const err = doc.querySelector('.footer-signup-error');
      if (!res.ok || err || !doc.querySelector('.signup-done')) throw new Error(err ? err.textContent : '');
      state = { joined: true };
      save(state);
      card.querySelector('[data-list-nudge-body]').hidden = true;
      card.querySelector('[data-list-nudge-done]').innerHTML = '<strong>You’re on the list.</strong> Watch your inbox for new drops.';
      setTimeout(close, 5000);
    } catch (err) {
      const input = form.querySelector('input[type="email"]');
      let note = input._errorNote;
      if (!note) {
        note = document.createElement('span');
        note.className = 'field-error field-error-inline';
        note.id = 'list-nudge-error';
        form.after(note);
        input.setAttribute('aria-describedby', note.id);
        input._errorNote = note;
      }
      note.hidden = false;
      note.textContent = err.message || 'Unable to add you right now. Try again in a moment.';
      input.setAttribute('aria-invalid', 'true');
      btn.removeAttribute('aria-disabled');
      btn.textContent = 'Join';
    }
  });

  // Checked on every scroll and resize, not once, so it stays right if the screen
  // changes size (a phone turned sideways, or a browser window made narrower).
  // On a phone the card would cover the bottom of the first screen, where the page's
  // main buttons sit, so there it only shows once the visitor has scrolled past that
  // first screen, and tucks away again near the top. On a phone it also stays out of
  // the way of the "Continue your design" tab and the buy bar.
  const phoneMq = window.matchMedia('(max-width: 639px)');
  let ready = false;
  let ticking = false;
  const update = () => {
    ticking = false;
    if (!ready) return;
    if (state.joined || state.closedAt) { stop(); return; }
    const phone = phoneMq.matches;
    const crowded = phone && document.querySelector('.studio-tab, .buy-bar:not([hidden])');
    const want = !crowded && (!phone || window.scrollY > window.innerHeight * 0.6);
    if (want && !card.classList.contains('is-shown')) {
      card.hidden = false;
      requestAnimationFrame(() => requestAnimationFrame(() => card.classList.add('is-shown')));
    } else if (!want && card.classList.contains('is-shown')) {
      close();
    }
  };
  const onChange = () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } };
  const stop = () => {
    window.removeEventListener('scroll', onChange);
    window.removeEventListener('resize', onChange);
  };
  window.addEventListener('scroll', onChange, { passive: true });
  window.addEventListener('resize', onChange);
  setTimeout(() => { ready = true; update(); }, 6000);
})();

// Admin > Orders: the "More" menu closes when you click elsewhere or press Escape.
(function () {
  const openMenus = () => document.querySelectorAll('details.order-more[open]');
  document.addEventListener('click', (e) => {
    openMenus().forEach((d) => { if (!d.contains(e.target)) d.open = false; });
  });
  document.addEventListener('keydown', (e) => {
    // While a confirm box is open, Escape belongs to it: closing the menu too would
    // hide the button that focus returns to.
    if (e.key !== 'Escape' || document.querySelector('dialog[open]')) return;
    openMenus().forEach((d) => { d.open = false; d.querySelector('summary').focus(); });
  });
})();

// Admin > Products > stock per phone: show only the phones that need stock (on by default).
(function () {
  const box = document.querySelector('[data-stock-filter]');
  const table = document.querySelector('.stock-table');
  if (!box || !table) return;
  const apply = () => table.classList.toggle('only-needed', box.checked);
  box.addEventListener('change', apply);
  apply();
})();
