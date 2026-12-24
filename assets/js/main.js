(() => {
  'use strict';

  const forms = document.querySelectorAll('.needs-validation');
  forms.forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
      } else {
        const btn = form.querySelector('[type="submit"]');
        if (btn) {
          btn.disabled = true;
          btn.dataset.originalText = btn.textContent || '';
          btn.textContent = '…';
        }
      }
      form.classList.add('was-validated');
    });
  });

  // Header shadow on scroll
  const header = document.querySelector('.site-header');
  if (header) {
    const onScroll = () => {
      header.classList.toggle('is-scrolled', window.scrollY > 8);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  // Project status filters
  const filterRoot = document.querySelector('.pj-filters');
  if (filterRoot) {
    const cards = Array.from(document.querySelectorAll('[data-pj-card]'));
    const countEl = document.querySelector('[data-pj-count]');
    const emptyEl = document.querySelector('[data-pj-empty-filter]');
    const buttons = Array.from(filterRoot.querySelectorAll('[data-filter]'));

    const applyFilter = (value) => {
      let visible = 0;
      cards.forEach((card) => {
        const match = value === 'all' || card.getAttribute('data-status') === value;
        card.hidden = !match;
        if (match) visible += 1;
      });
      if (countEl) countEl.textContent = String(visible);
      if (emptyEl) emptyEl.hidden = visible > 0;
      buttons.forEach((btn) => {
        const active = btn.getAttribute('data-filter') === value;
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
    };

    filterRoot.addEventListener('click', (event) => {
      const btn = event.target.closest('[data-filter]');
      if (!btn || !filterRoot.contains(btn)) return;
      applyFilter(btn.getAttribute('data-filter') || 'all');
    });
  }

  const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const memberCounter = document.querySelector('[data-member-counter]');
  if (memberCounter) {
    const valueEl = memberCounter.querySelector('[data-member-value]');
    const labelEl = memberCounter.querySelector('[data-member-label]');
    const endpoint = memberCounter.getAttribute('data-member-url') || '';
    const labelOne = memberCounter.getAttribute('data-label-one') || '';
    const labelMany = memberCounter.getAttribute('data-label-many') || '';
    const numberFormat = new Intl.NumberFormat(document.documentElement.lang || 'fr');
    let shown = Number.parseInt((valueEl ? valueEl.textContent : '0').replace(/[^\d]/g, ''), 10);
    if (Number.isNaN(shown)) shown = 0;

    const paint = (count) => {
      if (valueEl) valueEl.textContent = numberFormat.format(count);
      if (labelEl) labelEl.textContent = count === 1 ? labelOne : labelMany;
      shown = count;
      memberCounter.hidden = count === 0;
    };

    const animateTo = (target) => {
      if (!valueEl || prefersReduced || target === shown) {
        paint(target);
        return;
      }
      const from = shown;
      const start = performance.now();
      const duration = 700;
      const step = (now) => {
        const progress = Math.min(1, (now - start) / duration);
        const eased = 1 - (1 - progress) ** 3;
        paint(Math.round(from + (target - from) * eased));
        if (progress < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    };

    const refresh = async () => {
      if (!endpoint) return;
      try {
        const response = await fetch(endpoint, { cache: 'no-store', headers: { Accept: 'application/json' } });
        if (!response.ok) return;
        const data = await response.json();
        if (typeof data.count !== 'number') return;
        animateTo(data.count);
      } catch (err) {
        /* la page garde le dernier chiffre connu */
      }
    };

    refresh();
    window.setInterval(() => { if (!document.hidden) refresh(); }, 60000);
  }

  const typeTitle = document.querySelector('[data-typewriter]');
  if (typeTitle && !prefersReduced) {
    const prefix = typeTitle.dataset.prefix || '';
    const words = (typeTitle.dataset.words || '').split('|').filter(Boolean);
    const full = typeTitle.dataset.full || typeTitle.textContent.trim();
    if (prefix && words.length && full) {
      const sr = document.createElement('span');
      sr.className = 'visually-hidden';
      sr.textContent = full;
      const sizer = document.createElement('span');
      sizer.className = 'tw-sizer';
      sizer.setAttribute('aria-hidden', 'true');
      sizer.textContent = full;
      const live = document.createElement('span');
      live.className = 'tw-live';
      live.setAttribute('aria-hidden', 'true');
      const caret = document.createElement('span');
      caret.className = 'tw-caret';
      caret.setAttribute('aria-hidden', 'true');
      typeTitle.textContent = '';
      typeTitle.append(sr, sizer, live, caret);

      const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
      let text = '';
      let tone = null;
      let shown = null;
      const render = () => {
        const onPrefix = text.startsWith(prefix);
        const suffix = onPrefix ? text.slice(prefix.length) : '';
        if (onPrefix && suffix && tone !== null && words[tone].startsWith(suffix)) {
          shown = tone;
        } else if (onPrefix && suffix && shown !== null && words[shown] && words[shown].startsWith(suffix)) {
          // keep the previous colour while that word is erased
        } else {
          shown = null;
        }

        live.replaceChildren();
        if (shown !== null) {
          live.append(document.createTextNode(prefix));
          const word = document.createElement('span');
          word.className = 'tw-word tw-word--' + shown;
          word.textContent = suffix;
          live.append(word);
        } else {
          live.append(document.createTextNode(text));
        }
        caret.className = 'tw-caret' + (shown !== null ? ' tw-caret--' + shown : '');
        live.append(caret);
      };
      const toward = async (next) => {
        while (text !== next) {
          text = next.startsWith(text) ? next.slice(0, text.length + 1) : text.slice(0, -1);
          render();
          await wait(next.startsWith(text) ? 38 : 22);
        }
      };

      (async () => {
        await toward(full);
        await wait(3000);
        let index = 0;
        while (true) {
          tone = index;
          await toward(prefix + words[index]);
          await wait(3000);
          index = (index + 1) % words.length;
        }
      })();
    }
  }

  // Reveal on intersect for listing / cards without CSS delay only
  if (!prefersReduced && 'IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('in-view');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    document.querySelectorAll('.listing-item, .opp-card, .news-card, .gate-card, .pj-item').forEach((el) => {
      el.classList.add('will-reveal');
      io.observe(el);
    });
  }
})();

// Photos d'un article en grand : clic, clavier (flèches, Échap) ou glissement du doigt.
document.querySelectorAll('[data-zoom]').forEach((box) => {
  const photos = [...box.querySelectorAll('img')].filter((img) => !img.closest('a'));
  if (!photos.length || !window.HTMLDialogElement) return;
  const label = JSON.parse(box.dataset.zoom);
  const dialog = document.createElement('dialog');
  dialog.className = 'nw-zoom';
  const make = (tag, props) => Object.assign(document.createElement(tag), props);
  const figure = make('figure', {});
  const big = make('img', { alt: '' });
  const caption = make('p', {});
  const button = (text, name, act, cls = '') => {
    const b = make('button', { type: 'button', textContent: text, className: cls });
    b.setAttribute('aria-label', name);
    b.addEventListener('click', act);
    return b;
  };
  let at = 0;
  const show = (i) => {
    at = (i + photos.length) % photos.length;
    big.src = photos[at].currentSrc || photos[at].src;
    big.alt = photos[at].alt;
    caption.textContent = [photos[at].alt, photos.length > 1 ? `${at + 1} / ${photos.length}` : ''].filter(Boolean).join(' — ');
  };
  const bar = make('div', { className: 'nw-zoom-bar' });
  caption.setAttribute('aria-live', 'polite');
  figure.append(big);
  bar.append(caption);
  if (photos.length > 1) {
    bar.prepend(button('‹', label.prev, () => show(at - 1)));
    bar.append(button('›', label.next, () => show(at + 1)));
  }
  dialog.append(figure, bar, button('×', label.close, () => dialog.close(), 'nw-zoom-x'));
  dialog.setAttribute('aria-label', label.close);
  document.body.append(dialog);
  dialog.addEventListener('click', (e) => { if (e.target === dialog || e.target === figure) dialog.close(); });
  dialog.addEventListener('close', () => { document.documentElement.style.overflow = ''; photos[at].focus({ preventScroll: true }); });
  dialog.addEventListener('keydown', (e) => { if (photos.length > 1 && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) show(at + (e.key === 'ArrowLeft' ? -1 : 1)); });
  let x = 0;
  dialog.addEventListener('touchstart', (e) => { x = e.touches.length === 1 ? e.touches[0].clientX : NaN; }, { passive: true });
  dialog.addEventListener('touchend', (e) => { const d = e.changedTouches[0].clientX - x; if (photos.length > 1 && Math.abs(d) > 50) show(at + (d > 0 ? -1 : 1)); });
  photos.forEach((img, i) => {
    const open = () => { show(i); dialog.showModal(); document.documentElement.style.overflow = 'hidden'; };
    img.setAttribute('role', 'button');
    img.tabIndex = 0;
    if (!img.alt) img.setAttribute('aria-label', `Photo ${i + 1}`);
    img.addEventListener('click', open);
    img.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(); } });
  });
});

// Boutons « Imprimer » ; data-print peut nommer des blocs à déplier avant.
document.querySelectorAll('[data-print]').forEach((b) => b.addEventListener('click', () => {
  if (b.dataset.print) document.querySelectorAll(b.dataset.print).forEach((d) => { d.open = true; });
  print();
}));
