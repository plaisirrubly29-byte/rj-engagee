/* Éditeur visuel : relie l'aperçu du site (iframe) au panneau de modification. */
(() => {
  'use strict';
  const { h, iconBtn, ico, api, toast, ask, confirmAsk, pickMedia, mediaUrl, Form, LANGS } = window.RJE;
  const ED = window.RJE_EDITOR;
  const $ = (s) => document.querySelector(s);
  const root = $('.ed'), stage = $('.ed-stage'), frame = $('.ed-stage iframe'), panel = $('.ed-panel'), body = $('.ed-panel-body'), title = $('.ed-panel-head h2');
  let page = ED.page;
  let lang = document.querySelector('[data-lang][aria-pressed="true"]')?.dataset.lang || 'fr';
  let current = null; // { save, dirty, key? } : ce que montre le panneau
  let scroll = 0;
  let focusId = null;
  const undone = [];

  const url = (extra = {}) => {
    const p = new URLSearchParams({ page, lang, ...extra });
    if (ED.samples[page]) p.set('id', ED.samples[page]);
    return `${ED.site}?${p}`;
  };
  const load = (keepScroll = false) => {
    if (keepScroll) { try { scroll = frame.contentWindow.scrollY; } catch (e) { scroll = 0; } } else scroll = 0;
    frame.src = url({ cms_edit: 1, r: Date.now() });
    $('.ed-view').href = url({ preview: 1 });
    $('.ed-settings').href = `pages.php?edit=${encodeURIComponent(page)}`;
  };
  const post = (type, data = {}) => frame.contentWindow.postMessage({ rje: type, ...data }, location.origin);
  frame.addEventListener('load', () => {
    if (scroll) frame.contentWindow.scrollTo(0, scroll);
    if (focusId) { post('focus', { id: focusId }); focusId = null; }
    if (current?.key) post('select', { key: current.key });
  });

  const show = (heading, state, ...content) => {
    title.textContent = heading;
    body.replaceChildren(...content);
    body.scrollTop = 0;
    current = state;
    root.classList.add('has-panel');
  };
  const hide = () => { current = null; root.classList.remove('has-panel'); post('select', { key: null }); };
  /** Avant de quitter un élément modifié : enregistrer, abandonner ou rester. */
  const leave = async () => {
    if (!current?.dirty) return true;
    const choice = await ask('Enregistrer vos changements ?', [['', 'Continuer', 'btn-outline-secondary'], ['drop', 'Abandonner', 'btn-outline-danger'], ['save', 'Enregistrer', 'btn-primary']]);
    if (choice === 'save') return current.save();
    if (choice === 'drop') { current.dirty = false; load(true); return true; }
    return false;
  };
  const run = async (action, data, { reload = true } = {}) => {
    try {
      const d = await api(action, data);
      toast(d.message);
      if (reload) load(true);
      return d;
    } catch (e) { toast(e.message, 'error'); return null; }
  };
  const saveBar = (onclick) => {
    const btn = h('button', { type: 'button', class: 'btn btn-primary w-100', onclick: async () => { btn.disabled = true; await onclick(); btn.disabled = false; } }, 'Enregistrer');
    return h('div', { class: 'ed-save' }, btn);
  };

  /* ---------- Texte ---------- */
  const editText = async (key) => {
    if (current?.key === key) return;
    if (!await leave()) { post('select', { key: current?.key ?? null }); return; }
    current = null;
    let d;
    try { d = await api('text.get', { key }); } catch (e) { toast(e.message, 'error'); return; }
    const values = { ...d.values };
    const fields = {};
    const state = { key, dirty: false };
    const langs = d.i18n ? Object.keys(LANGS) : ['fr'];
    const grow = (el) => { el.style.height = 'auto'; el.style.height = `${el.scrollHeight + 2}px`; };
    const order = d.i18n ? [lang, ...langs.filter((l) => l !== lang)] : langs;
    const nodes = order.map((l) => {
      const input = h('textarea', { class: 'form-control', rows: 1, value: values[l] || '', placeholder: l !== 'fr' ? values.fr : '', oninput: () => {
        values[l] = input.value; state.dirty = true; grow(input);
        if (l === lang || !d.i18n) post('set', { key, value: input.value || (d.i18n ? values.fr : '') });
      } });
      fields[l] = input;
      return h('div', { class: 'fm-field' }, h('label', { class: 'form-label' }, d.i18n ? LANGS[l] : 'Texte', input));
    });
    state.input = (value) => { const l = d.i18n ? lang : 'fr'; values[l] = value; fields[l].value = value; state.dirty = true; grow(fields[l]); };
    state.save = async () => {
      const ok = await run('text.save', { key, values }, { reload: false });
      if (ok) state.dirty = false;
      return Boolean(ok);
    };
    const links = h('div', { class: 'ed-more' });
    if (d.defaults && langs.some((l) => d.defaults[l] !== d.values[l])) links.append(h('button', { type: 'button', class: 'btn btn-link', onclick: () => { langs.forEach((l) => { values[l] = d.defaults[l]; fields[l].value = d.defaults[l]; grow(fields[l]); }); state.dirty = true; post('set', { key, value: values[lang] }); } }, 'Remettre le texte d’origine'));
    if (d.more) links.append(h('a', { class: 'btn btn-link', href: d.more.url }, d.more.label));
    if (d.block) links.append(h('button', { type: 'button', class: 'btn btn-link', onclick: () => editBlock(d.block) }, 'Tout le bloc : boutons, images, fond'));
    show('Texte', state, ...nodes, saveBar(state.save), links);
    Object.values(fields).forEach(grow);
  };

  /* ---------- Bloc ---------- */
  const editBlock = async (id) => {
    if (!await leave()) return;
    let d;
    try { d = await api('block.get', { id }); } catch (e) { toast(e.message, 'error'); return; }
    const el = h('div', { class: 'fm' });
    const state = { dirty: false };
    const form = new Form(el, d.fields, d.data, { lang, onChange: () => { state.dirty = true; } });
    state.save = async () => {
      const ok = await run('block.save', { id, data: form.data }, { reload: true });
      if (ok) state.dirty = false;
      return Boolean(ok);
    };
    show(d.label, state, el, saveBar(state.save), h('div', { class: 'ed-more' }, h('button', { type: 'button', class: 'btn btn-link', onclick: async () => { if (await leave()) { const r = await run('block.duplicate', { id }); if (r) { focusId = r.id; editBlock(r.id); } } } }, 'Dupliquer ce bloc')));
  };

  const chooseBlock = async (after) => {
    if (!await leave()) return;
    show('Ajouter un bloc', {}, h('div', { class: 'ed-blocks' }, ED.blocks.map((b) => {
      const btn = h('button', { type: 'button', onclick: async () => {
        const d = await run('block.add', { page, type: b.type, after });
        if (d) { focusId = d.id; current = null; editBlock(d.id); }
      } }, h('span', { class: 'ed-block-ico' }), h('span', {}, h('strong', {}, b.label), h('small', {}, b.help)));
      btn.firstChild.innerHTML = b.icon;
      return btn;
    })));
  };

  /* ---------- Images d'origine ---------- */
  const editImages = async (paths) => {
    if (!await leave()) return;
    const save = (path, value) => run('image.save', { path, value });
    show('Image', {}, h('p', { class: 'text-secondary small' }, 'L’image choisie remplace celle-ci partout où elle apparaît sur le site.'), ...paths.map((path) => {
      const now = [...frame.contentDocument.images].find((i) => i.src.includes(encodeURIComponent(path)))?.src || mediaUrl(path);
      return h('div', { class: 'ed-image' }, h('img', { src: now, alt: '' }), h('div', {},
        h('button', { type: 'button', class: 'btn btn-primary btn-sm', onclick: async () => { const v = await pickMedia(); if (v && await save(path, v)) hide(); } }, 'Remplacer'),
        h('button', { type: 'button', class: 'btn btn-link btn-sm', onclick: async () => { if (await save(path, '')) hide(); } }, 'Image d’origine')));
    }));
  };

  /* ---------- Structure ---------- */
  const order = async (ids) => run('layout.order', { page, ids });
  const structure = async () => {
    if (!await leave()) return;
    let layout;
    try { ({ layout } = await api('layout.get', { page })); } catch (e) { toast(e.message, 'error'); return; }
    const list = h('ul', { class: 'ed-sections' });
    const ids = () => [...list.children].map((li) => Number(li.dataset.id));
    layout.forEach((s, i) => {
      const shift = async (delta) => { const next = ids(); next.splice(i + delta, 0, next.splice(i, 1)[0]); if (await order(next)) structure(); };
      list.append(h('li', { 'data-id': s.id, class: s.visible ? '' : 'is-off' },
        h('span', { class: 'fm-drag', title: 'Glisser pour déplacer' }, ico('drag')),
        h('button', { type: 'button', class: 'ed-section-name', onclick: () => { post('focus', { id: s.id }); if (s.kind === 'block') editBlock(s.id); else if (matchMedia('(max-width: 820px)').matches) hide(); } }, s.label, s.visible ? null : h('small', {}, 'Masquée')),
        iconBtn('up', 'Monter', () => shift(-1), { disabled: i === 0 }), iconBtn('down', 'Descendre', () => shift(1), { disabled: i === layout.length - 1 }),
        h('button', { type: 'button', class: 'btn btn-sm btn-link', onclick: async () => { if (await run('block.toggle', { id: s.id })) structure(); } }, s.visible ? 'Masquer' : 'Afficher')));
    });
    show('Sections de la page', {}, h('p', { class: 'text-secondary small' }, 'Glissez pour changer l’ordre. Une section masquée reste modifiable ici, mais disparaît du site.'), list,
      h('button', { type: 'button', class: 'btn btn-outline-primary w-100 mt-3', onclick: () => chooseBlock(layout.at(-1)?.id || 0) }, ico('plus'), ' Ajouter un bloc'));
    window.Sortable.create(list, { handle: '.fm-drag', animation: 150, onEnd: async (e) => { if (e.oldIndex !== e.newIndex) { await order(ids()); structure(); } } });
  };

  const sectionAction = async ({ action, id, label }) => {
    if (action === 'edit') return editBlock(id);
    if (!await leave()) return null;
    if (action === 'toggle') return run('block.toggle', { id });
    if (action === 'delete') {
      if (await confirmAsk(`Supprimer le bloc « ${label} » ?`)) { if (await run('block.delete', { id })) hide(); }
      return null;
    }
    const { layout } = await api('layout.get', { page });
    const ids = layout.map((s) => s.id);
    // On saute les sections absentes de l'aperçu (ex. appel à l'action sans projet).
    const shown = [...frame.contentDocument.querySelectorAll('[data-cms-block]')].map((s) => Number(s.dataset.cmsBlock));
    const other = shown[shown.indexOf(id) + (action === 'up' ? -1 : 1)];
    if (!other) return null;
    ids.splice(ids.indexOf(id), 1);
    ids.splice(ids.indexOf(other) + (action === 'up' ? 0 : 1), 0, id);
    focusId = id;
    return order(ids);
  };

  addEventListener('message', async (e) => {
    if (e.origin !== location.origin || e.source !== frame.contentWindow || !e.data?.rje) return;
    const m = e.data;
    try {
      if (m.rje === 'text') await editText(m.key);
      else if (m.rje === 'input' && current?.key === m.key) current.input(m.value);
      else if (m.rje === 'save') await current?.save?.();
      else if (m.rje === 'section') await sectionAction(m);
      else if (m.rje === 'add') await chooseBlock(m.after);
      else if (m.rje === 'images') await editImages(m.paths);
      else if (m.rje === 'list' && await leave()) {
        const [title, text, label] = m.key === 'home.slides'
          ? ['Photos de l’accueil', 'Ces photos défilent au hasard en haut de la page. Vous pouvez en ajouter, en retirer ou les remplacer.', 'Gérer les photos']
          : m.key === 'home.press' ? ['RJE dans les médias', 'La photo, les médias et les liens des articles se modifient dans la fiche du reportage.', 'Modifier les reportages']
          : ['Équipe', 'Photos, noms et fonctions se modifient ensemble dans la fiche de l’équipe.', 'Modifier l’équipe'];
        show(title, {}, h('p', {}, text), h('a', { class: 'btn btn-primary', href: `lists.php?key=${encodeURIComponent(m.key)}` }, label));
      }
    } catch (err) { toast(err.message, 'error'); }
  });

  document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-lang], [data-device], [data-ed]');
    if (!b || body.contains(b)) return;
    const press = (attr) => document.querySelectorAll(`.ed-top [${attr}]`).forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
    if (b.dataset.device) { stage.dataset.device = b.dataset.device; press('data-device'); return; }
    if (b.dataset.lang) { if (await leave()) { lang = b.dataset.lang; press('data-lang'); hide(); load(true); } return; }
    if (b.dataset.ed === 'close') { if (await leave()) hide(); return; }
    if (b.dataset.ed === 'structure') { structure(); return; }
    if (b.dataset.ed === 'undo') {
      if (!await leave()) return;
      const d = await run('undo', { page, since: ED.since, done: undone });
      if (d) { undone.push(d.id); hide(); }
    }
  });
  $('.ed-page').addEventListener('change', async (e) => {
    if (!await leave()) { e.target.value = page; return; }
    page = e.target.value;
    history.replaceState(null, '', `?page=${encodeURIComponent(page)}`);
    hide();
    load();
  });
  addEventListener('keydown', (e) => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); current?.save?.(); } });
  addEventListener('beforeunload', (e) => { if (current?.dirty) e.preventDefault(); });
  load();
})();
