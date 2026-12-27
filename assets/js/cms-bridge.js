/* Chargé dans l'aperçu du site (mode édition) : rend textes, images et sections cliquables. */
(() => {
  'use strict';
  if (window.parent === window) return;
  const send = (type, data = {}) => window.parent.postMessage({ rje: type, ...data }, location.origin);
  const look = new URLSearchParams(location.search).has('look');

  const css = document.createElement('style');
  css.textContent = `
    *, *::before, *::after { animation: none !important; transition: none !important; }
    .will-reveal { opacity: 1 !important; transform: none !important; }
    html { scroll-behavior: auto; }
    ${look ? '' : `
    a, button, label { cursor: default; }
    .cms-t { cursor: text; border-radius: 3px; outline: 1.5px dashed transparent; outline-offset: 3px; }
    .cms-t:hover { outline-color: #2f7bff; }
    .cms-t.cms-on { outline: 2px solid #2f7bff; }
    .cms-t:empty { display: inline-block; min-width: 3em; min-height: 1em; outline-color: #2f7bff; }
    img.cms-img { cursor: pointer; } img.cms-img:hover { outline: 3px solid #2f7bff; outline-offset: -3px; }
    [data-cms-hidden] { opacity: .35; }
    #cms-frame { position: absolute; z-index: 1400; pointer-events: none; border: 2px solid #2f7bff; border-radius: 6px; }
    #cms-tools { position: absolute; z-index: 1401; display: flex; align-items: center; gap: 2px; padding: 4px; background: #17202e; color: #fff; border-radius: 10px; font: 600 13px/1 system-ui, sans-serif; box-shadow: 0 8px 24px rgba(0,0,0,.3); max-width: calc(100% - 16px); }
    #cms-tools b { padding: 0 8px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    #cms-tools button, #cms-add { font: inherit; border: 0; color: #fff; cursor: pointer; }
    #cms-tools button { background: none; width: 36px; height: 36px; border-radius: 7px; display: grid; place-items: center; flex: none; }
    #cms-tools button:hover, #cms-tools button:focus-visible { background: #2f7bff; }
    #cms-tools button:disabled { opacity: .3; pointer-events: none; }
    #cms-add { position: absolute; z-index: 1401; transform: translate(-50%, -50%); background: #2f7bff; border-radius: 99px; padding: 11px 16px; font: 600 13px/1 system-ui, sans-serif; box-shadow: 0 6px 18px rgba(0,0,0,.25); white-space: nowrap; }
    `}`;
  document.head.append(css);

  addEventListener('message', (e) => {
    if (e.origin !== location.origin || !e.data?.rje) return;
    const m = e.data;
    if (m.rje === 'theme') {
      let tag = document.getElementById('cms-theme');
      if (!tag) { tag = document.createElement('style'); tag.id = 'cms-theme'; document.head.append(tag); }
      tag.textContent = m.css;
      const href = m.font;
      if (!document.querySelector(`link[href="${CSS.escape(href)}"]`)) document.head.append(Object.assign(document.createElement('link'), { rel: 'stylesheet', href }));
    }
    if (m.rje === 'set') texts(m.key).forEach((el) => { if (el !== document.activeElement) setText(el, m.value); });
    if (m.rje === 'select') select(m.key);
    if (m.rje === 'focus') { const s = document.querySelector(`[data-cms-block="${Number(m.id)}"]`); if (s) { s.scrollIntoView({ block: 'center' }); activate(s); } }
  });
  if (look) {
    document.addEventListener('click', (e) => e.preventDefault(), true);
    document.addEventListener('submit', (e) => e.preventDefault(), true);
    return;
  }

  const texts = (key) => [...document.querySelectorAll('.cms-t')].filter((el) => el.dataset.cms === key);
  const setText = (el, value) => el.replaceChildren(...value.split('\n').flatMap((line, i) => (i ? [document.createElement('br'), line] : [line])));
  const select = (key) => {
    document.querySelectorAll('.cms-t.cms-on').forEach((el) => { el.classList.remove('cms-on'); el.removeAttribute('contenteditable'); });
    if (key) texts(key).forEach((el) => el.classList.add('cms-on'));
  };

  document.querySelectorAll('img[src*="cms_img="]').forEach((img) => img.classList.add('cms-img'));
  const imagePath = (img) => new URL(img.src).searchParams.get('cms_img');

  /* Sections : cadre, barre d'outils et bouton d'ajout suivent la section active. */
  const svg = (d) => `<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${d}</svg>`;
  const frame = Object.assign(document.createElement('div'), { id: 'cms-frame' });
  const tools = Object.assign(document.createElement('div'), { id: 'cms-tools' });
  const add = Object.assign(document.createElement('button'), { id: 'cms-add', type: 'button', textContent: '+ Ajouter un bloc' });
  const name = document.createElement('b');
  tools.append(name);
  const tool = (action, label, icon) => {
    const b = Object.assign(document.createElement('button'), { type: 'button', title: label, innerHTML: svg(icon) });
    b.setAttribute('aria-label', label);
    b.dataset.action = action;
    tools.append(b);
    return b;
  };
  const tEdit = tool('edit', 'Modifier', '<path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>');
  const tImage = tool('image', 'Changer l’image', '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/>');
  const tUp = tool('up', 'Monter', '<path d="M6 15l6-6 6 6"/>');
  const tDown = tool('down', 'Descendre', '<path d="M6 9l6 6 6-6"/>');
  tool('toggle', 'Afficher ou masquer', '<path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/>');
  const tDel = tool('delete', 'Supprimer', '<path d="M3 6h18M8 6V4h8v2M19 6l-1 15H6L5 6"/>');

  const sections = [...document.querySelectorAll('[data-cms-block]')];
  const siteImages = (s) => [...new Set([...s.querySelectorAll('img.cms-img')].filter((i) => !i.closest('.team-photo, [data-cms-list]')).map(imagePath))];
  let active = null;
  const place = () => {
    if (!active) return;
    const r = active.getBoundingClientRect();
    const x = scrollX, y = scrollY;
    Object.assign(frame.style, { left: `${r.left + x}px`, top: `${r.top + y}px`, width: `${r.width}px`, height: `${r.height}px` });
    const header = document.querySelector('.site-header')?.getBoundingClientRect().bottom || 0;
    const top = Math.min(Math.max(r.top + 8, header + 8), r.bottom - 52);
    Object.assign(tools.style, { top: `${top + y}px`, right: 'auto', left: `${Math.max(8, r.right - tools.offsetWidth - 8) + x}px` });
    Object.assign(add.style, { top: `${r.bottom + y}px`, left: `${r.left + r.width / 2 + x}px` });
  };
  const activate = (s) => {
    if (s === active) { place(); return; }
    active = s;
    if (!s) return;
    if (!frame.isConnected) document.body.append(frame, tools, add);
    const block = s.dataset.cmsKind === 'block';
    name.textContent = s.dataset.cmsLabel + ('cmsHidden' in s.dataset ? ' (masqué)' : '');
    tEdit.hidden = tDel.hidden = !block;
    tImage.hidden = block || !(siteImages(s).length || s.querySelector('.hx-slides, [data-cms-list]'));
    [tEdit, tDel, tImage].forEach((b) => { b.style.display = b.hidden ? 'none' : ''; });
    const i = sections.indexOf(s);
    tUp.disabled = i <= 0;
    tDown.disabled = i === sections.length - 1;
    place();
  };
  const hover = matchMedia('(hover: hover)').matches;
  if (hover) document.addEventListener('pointermove', (e) => { const s = e.target.closest?.('[data-cms-block]'); if (s) activate(s); });
  const byCenter = () => {
    const mid = innerHeight / 2;
    const s = sections.find((el) => { const r = el.getBoundingClientRect(); return r.top <= mid && r.bottom >= mid; });
    if (s) activate(s);
  };
  addEventListener('scroll', () => (hover ? place() : byCenter()), { passive: true });
  addEventListener('resize', place);
  new ResizeObserver(place).observe(document.body);
  byCenter();
  if (!sections.length) { // page vide : proposer un premier bloc
    const box = document.createElement('section');
    box.className = 'section';
    box.innerHTML = '<div class="cb-empty">Cette page est vide.</div>';
    document.querySelector('main').append(box);
    document.body.append(add);
    const r = box.getBoundingClientRect();
    Object.assign(add.style, { top: `${r.bottom + scrollY - 30}px`, left: '50%' });
  }

  tools.addEventListener('click', (e) => {
    const action = e.target.closest('button')?.dataset.action;
    if (!action || !active) return;
    const id = Number(active.dataset.cmsBlock);
    if (action === 'image' && active.querySelector('.hx-slides')) send('list', { key: 'home.slides' });
    else if (action === 'image' && active.querySelector('[data-cms-list]')) send('list', { key: active.querySelector('[data-cms-list]').dataset.cmsList });
    else if (action === 'image') send('images', { paths: siteImages(active) });
    else send('section', { action, id, label: active.dataset.cmsLabel });
  });
  add.addEventListener('click', () => send('add', { after: active ? Number(active.dataset.cmsBlock) : 0 }));

  document.addEventListener('submit', (e) => e.preventDefault(), true);
  document.addEventListener('click', (e) => {
    if (e.target.closest('#cms-tools, #cms-add')) return;
    const text = e.target.closest('.cms-t');
    if (!text && e.target.closest('[data-bs-toggle]')) return;
    e.preventDefault();
    e.stopPropagation();
    if (text) {
      if (text.isContentEditable) return;
      select(text.dataset.cms);
      if (hover) { // édition directe à la souris ; sur téléphone, le panneau suffit
        text.setAttribute('contenteditable', 'plaintext-only');
        if (!text.isContentEditable) text.setAttribute('contenteditable', 'true');
        text.focus();
      }
      send('text', { key: text.dataset.cms });
      return;
    }
    const img = e.target.closest('img.cms-img');
    const section = e.target.closest('[data-cms-block]');
    const list = e.target.closest('[data-cms-list]');
    if (list) send('list', { key: list.dataset.cmsList });
    else if (img?.closest('.team-photo')) send('list', { key: 'home.team.members' });
    else if (section?.dataset.cmsKind === 'block') send('section', { action: 'edit', id: Number(section.dataset.cmsBlock) });
    else if (img) send('images', { paths: [imagePath(img)] });
    else if (section) activate(section);
  }, true);
  document.addEventListener('input', (e) => {
    const text = e.target.closest?.('.cms-t');
    if (!text) return;
    const value = text.innerText.replace(/\n$/, '');
    texts(text.dataset.cms).forEach((el) => { if (el !== text) setText(el, value); });
    send('input', { key: text.dataset.cms, value });
  });
  document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); send('save'); }
    if (e.key === ' ' && e.target.closest?.('.cms-t') && e.target.closest('button, summary')) { e.preventDefault(); document.execCommand('insertText', false, ' '); }
  }, true);
  send('ready');
})();
