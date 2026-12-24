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

// Accueil : les photos du haut de page défilent au hasard. À l'arrêt si l'on préfère moins d'animations ou économiser ses données.
(() => {
  const box = document.querySelector('[data-slides]');
  const toggle = document.querySelector('[data-slides-toggle]');
  if (!box || !toggle) return;
  const slides = JSON.parse(box.dataset.slides);
  if (slides.length < 2) return;
  const narrow = matchMedia('(max-width: 991.98px)');
  const shuffle = (list) => {
    for (let i = list.length - 1; i > 0; i -= 1) {
      const j = Math.floor(Math.random() * (i + 1));
      [list[i], list[j]] = [list[j], list[i]];
    }
    return list;
  };
  let current = slides[0];
  let queue = slides.slice(1);
  let timer = 0;
  let paused = matchMedia('(prefers-reduced-motion: reduce)').matches || Boolean(navigator.connection?.saveData);
  let seen = true;

  const next = async () => {
    if (!queue.length) queue = shuffle(slides.filter((s) => s !== current));
    const slide = queue.shift();
    const img = new Image();
    img.alt = '';
    img.src = narrow.matches ? slide.small : slide.src;
    try { await img.decode(); } catch (err) { plan(); return; } // photo illisible : on passe à la suivante
    if (paused) { queue.unshift(slide); return; }
    const old = [...box.querySelectorAll('picture')];
    const layer = document.createElement('picture');
    layer.className = slide.tall ? 'is-tall is-out' : 'is-out';
    layer.style.setProperty('--x', `${slide.x}%`);
    layer.append(img);
    box.append(layer);
    layer.getBoundingClientRect(); // le fondu part bien de zéro
    layer.classList.remove('is-out');
    old.forEach((el) => el.classList.add('is-out'));
    setTimeout(() => old.forEach((el) => el.remove()), 1800);
    current = slide;
    plan();
  };
  const plan = () => {
    clearTimeout(timer);
    if (!paused && seen && !document.hidden) timer = setTimeout(next, 6000);
  };
  const paint = () => {
    toggle.classList.toggle('is-paused', paused);
    toggle.setAttribute('aria-label', paused ? toggle.dataset.play : toggle.dataset.pause);
    toggle.closest('.hx-hero').classList.toggle('is-still', paused); // arrête aussi le titre
  };
  toggle.hidden = false;
  toggle.addEventListener('click', () => { paused = !paused; paint(); if (paused) plan(); else next(); });
  document.addEventListener('visibilitychange', plan);
  new IntersectionObserver(([entry]) => { seen = entry.isIntersecting; plan(); }).observe(box);
  paint();
})();

// Accueil : les mots de la devise s'écrivent l'un après l'autre, chacun dans sa couleur.
(async () => {
  const line = document.querySelector('[data-typewriter]');
  if (!line || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const words = JSON.parse(line.dataset.typewriter);
  if (words.length < 2) return;
  const word = line.firstElementChild;
  const hero = line.closest('.hx-hero');
  const wait = async (ms) => {
    do { await new Promise((resolve) => setTimeout(resolve, ms)); } while (document.hidden || hero.classList.contains('is-still'));
  };
  const write = async (text) => {
    const letters = [...text];
    for (let n = 1; n <= letters.length; n += 1) {
      word.textContent = letters.slice(0, n).join('');
      await wait(75);
    }
  };
  for (let i = 0; ; i = (i + 1) % words.length) {
    line.dataset.tone = i % 4;
    await write(words[i]);
    await wait(2000);
    while (word.textContent) {
      word.textContent = [...word.textContent].slice(0, -1).join('');
      await wait(40);
    }
  }
})();
