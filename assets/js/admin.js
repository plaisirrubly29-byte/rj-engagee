/* Administration RJE : formulaires, médias, menu mobile, actions. */
(() => {
  'use strict';
  const CFG = window.RJE_CFG;
  const LANGS = { fr: 'Français', ht: 'Kreyòl', en: 'English' };

  /* ---------- Outils ---------- */
  const h = (tag, attrs = {}, ...children) => {
    const el = document.createElement(tag);
    Object.entries(attrs || {}).forEach(([k, v]) => {
      if (v === null || v === undefined || v === false) return;
      if (k.startsWith('on')) el.addEventListener(k.slice(2), v);
      else if (k === 'class') el.className = v;
      else if (k === 'value') el.value = v;
      else el.setAttribute(k, v === true ? '' : v);
    });
    el.append(...children.flat().filter((c) => c !== null && c !== undefined && c !== false));
    return el;
  };
  const ICONS = {
    up: '<path d="M6 15l6-6 6 6"/>', down: '<path d="M6 9l6 6 6-6"/>', trash: '<path d="M3 6h18M8 6V4h8v2M19 6l-1 15H6L5 6"/>',
    copy: '<rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1"/>',
    drag: '<path d="M9 5h.01M9 12h.01M9 19h.01M15 5h.01M15 12h.01M15 19h.01" stroke-width="3"/>', plus: '<path d="M12 5v14M5 12h14"/>',
    image: '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/>',
    close: '<path d="M18 6L6 18M6 6l12 12"/>', ul: '<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>', ol: '<path d="M10 6h10M10 12h10M10 18h10M4 5h1v4M4 15h2l-2 3h2"/>',
    link: '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.700 1.700M14 11a5 5 0 0 0-7.500-.5l-3 3a5 5 0 0 0 7 7l1.700-1.700"/>',
    quote: '<path d="M10 7H5v6h4c0 3-2 4-4 4M20 7h-5v6h4c0 3-2 4-4 4"/>', upload: '<path d="M12 21V9M7 14l5-5 5 5M4 3h16"/>',
  };
  const ico = (name, size = 18) => {
    const s = h('span', { class: 'ico-wrap', 'aria-hidden': 'true' });
    s.innerHTML = `<svg class="ico" viewBox="0 0 24 24" width="${size}" height="${size}" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">${ICONS[name] || ''}</svg>`;
    return s;
  };
  const iconBtn = (name, label, onclick, attrs = {}) => h('button', { type: 'button', class: 'adm-iconbtn', title: label, 'aria-label': label, onclick, ...attrs }, ico(name));

  const toast = (message, type = 'success') => {
    const box = document.querySelector('.adm-toasts');
    if (!box || !message) return;
    const el = h('div', { class: `adm-toast is-${type}`, role: type === 'error' ? 'alert' : 'status' }, message);
    box.append(el);
    setTimeout(() => el.remove(), type === 'error' ? 7000 : 3500);
  };

  const api = async (action, body = {}) => {
    const isForm = body instanceof FormData;
    let res;
    try {
      res = await fetch(`${CFG.api}?action=${encodeURIComponent(action)}`, {
        method: 'POST', headers: { 'X-CSRF': CFG.csrf, ...(isForm ? {} : { 'Content-Type': 'application/json' }) },
        body: isForm ? body : JSON.stringify(body),
      });
    } catch (e) {
      throw new Error('Connexion impossible. Vérifiez votre accès à Internet puis réessayez.');
    }
    let data;
    try { data = await res.json(); } catch (e) {
      throw new Error(res.status === 413 ? 'Fichier trop lourd pour le serveur.' : 'Réponse inattendue du serveur. Réessayez.');
    }
    if (!data.ok) throw new Error(data.error || 'Une erreur est survenue.');
    return data;
  };

  const dialog = (className, ...children) => {
    const el = h('dialog', { class: `adm-dialog ${className}` }, ...children);
    document.body.append(el);
    el.addEventListener('close', () => el.remove());
    el.addEventListener('click', (e) => { if (e.target === el) el.close(); });
    el.showModal();
    return el;
  };

  /** Boîte de choix ; renvoie la valeur du bouton choisi, ou '' si fermée. */
  const ask = (message, buttons) => new Promise((resolve) => {
    const el = dialog('adm-dialog--ask', h('p', {}, message), h('div', { class: 'adm-dialog-acts' },
      buttons.map(([value, label, cls]) => h('button', { type: 'button', class: `btn ${cls}`, onclick: () => { el.returnValue = value; el.close(value); } }, label))));
    el.addEventListener('close', () => resolve(el.returnValue || ''));
  });
  const confirmAsk = async (message, ok = 'Supprimer') => (await ask(message, [['', 'Annuler', 'btn-outline-secondary'], ['ok', ok, ok === 'Supprimer' ? 'btn-danger' : 'btn-primary']])) === 'ok';

  const mediaUrl = (path) => (!path ? '' : `${CFG.base}/${path.startsWith('uploads/') ? path : `assets/${path.startsWith('img/') ? '' : 'img/'}${path}`}`);
  const fmtSize = (n) => (n > 1048576 ? `${(n / 1048576).toFixed(1).replace('.', ',')} Mo` : `${Math.max(1, Math.round(n / 1024))} Ko`);

  /* ---------- Médiathèque ---------- */
  const mediaBrowser = (root, { onPick = null } = {}) => {
    let items = [];
    let query = '';
    const grid = h('div', { class: 'md-grid' });
    const status = h('p', { class: 'md-status', role: 'status' });
    const input = h('input', { type: 'file', multiple: !onPick, accept: 'image/jpeg,image/png,image/webp,image/gif' + (onPick ? '' : ',application/pdf'), hidden: true });
    const drop = h('button', { type: 'button', class: 'md-drop', onclick: () => input.click() }, ico('upload', 26),
      h('strong', {}, onPick ? 'Envoyer une image' : 'Envoyer des fichiers'), h('small', {}, 'JPG, PNG, WebP, GIF' + (onPick ? '' : ' ou PDF') + ', 12 Mo maximum. Les grandes photos sont réduites automatiquement.'));

    const upload = async (files) => {
      const list = [...files];
      let done = 0;
      for (const file of list) {
        status.textContent = `Envoi ${done + 1} sur ${list.length} : ${file.name}`;
        const body = new FormData();
        body.append('file', file);
        try {
          const { item } = await api('media.upload', body);
          items.unshift(item);
          done += 1;
          if (onPick) { onPick(item.path); return; }
        } catch (e) { toast(`${file.name} : ${e.message}`, 'error'); }
      }
      status.textContent = '';
      if (done) toast(done > 1 ? `${done} fichiers envoyés.` : 'Fichier envoyé.');
      render();
    };
    input.addEventListener('change', () => { upload(input.files); input.value = ''; });
    ['dragover', 'dragleave', 'drop'].forEach((type) => drop.addEventListener(type, (e) => {
      e.preventDefault();
      drop.classList.toggle('is-over', type === 'dragover');
      if (type === 'drop') upload(e.dataTransfer.files);
    }));

    const card = (m) => {
      const isImg = m.mime.startsWith('image/');
      const visual = isImg ? h('img', { src: m.url, alt: '', loading: 'lazy' }) : h('span', { class: 'md-file' }, 'PDF');
      if (onPick) return h('button', { type: 'button', class: 'md-item', onclick: () => onPick(m.path), 'aria-label': `Choisir ${m.name}` }, visual, h('small', {}, m.name));
      return h('figure', { class: 'md-item' }, h('a', { href: m.url, target: '_blank', rel: 'noopener', 'aria-label': `Ouvrir ${m.name}` }, visual),
        h('figcaption', {}, h('span', {}, h('small', { title: m.name }, m.name), h('small', { class: 'text-secondary' }, fmtSize(m.size) + (m.width ? `, ${m.width}×${m.height}` : ''))),
          m.id ? h('span', { class: 'md-acts' },
            iconBtn('link', 'Copier l’adresse', async () => { try { await navigator.clipboard.writeText(new URL(m.url, new URL(window.RJE_CFG.site || '/', location.href)).href); toast('Adresse copiée.'); } catch (e) { toast('Copie impossible dans ce navigateur.', 'error'); } }),
            iconBtn('trash', 'Supprimer', async () => {
              if (!await confirmAsk(`Supprimer « ${m.name} » ? Cette suppression est définitive.`)) return;
              try { toast((await api('media.delete', { id: m.id })).message); items = items.filter((x) => x !== m); render(); } catch (e) { toast(e.message, 'error'); }
            })) : h('small', { class: 'text-secondary' }, 'Image du site')));
    };
    const render = () => {
      const shown = items.filter((m) => (!onPick || m.mime.startsWith('image/')) && m.name.toLowerCase().includes(query));
      grid.replaceChildren(...(shown.length ? shown.map(card) : [h('p', { class: 'text-secondary' }, query ? 'Aucun fichier ne porte ce nom.' : 'Aucun fichier.')]));
    };
    root.replaceChildren(drop, input, h('div', { class: 'adm-search md-search' }, h('input', { type: 'search', placeholder: 'Chercher un fichier…', 'aria-label': 'Chercher un fichier', oninput: (e) => { query = e.target.value.toLowerCase(); render(); } })), status, grid);
    status.textContent = 'Chargement…';
    api('media.list').then((d) => { items = d.items; status.textContent = ''; render(); }).catch((e) => { status.textContent = e.message; });
  };
  const pickMedia = () => new Promise((resolve) => {
    if (!CFG.canMedia) { toast('Votre rôle ne donne pas accès aux médias.', 'error'); resolve(null); return; }
    const body = h('div', { class: 'adm-dialog-body' });
    let picked = null;
    const el = dialog('adm-dialog--media', h('div', { class: 'adm-dialog-head' }, h('h2', {}, 'Choisir une image'), iconBtn('close', 'Fermer', () => el.close())), body);
    mediaBrowser(body, { onPick: (path) => { picked = path; el.close(); } });
    el.addEventListener('close', () => resolve(picked));
  });

  /* ---------- Formulaires générés à partir d'une description de champs ---------- */
  let uid = 0;
  class Form {
    constructor(root, fields, data, { onChange = () => {}, lang = 'fr' } = {}) {
      Object.assign(this, { root, fields, data: data && !Array.isArray(data) ? data : {}, onChange, lang, open: new WeakSet() });
      this.multi = Form.hasI18n(fields);
      this.render();
    }

    static hasI18n(fields) { return fields.some((f) => f.i18n || (f.fields && Form.hasI18n(f.fields))); }

    static empty(fields) {
      const out = {};
      fields.forEach((f) => { out[f.name] = f.type === 'repeater' ? [] : f.type === 'toggle' ? true : f.i18n ? { fr: '', ht: '', en: '' } : f.type === 'select' ? Object.keys(f.options)[0] : ''; });
      return out;
    }

    /** Vrai s'il existe un texte français sans équivalent dans cette langue. */
    missing(lang, fields = this.fields, data = this.data) {
      return fields.some((f) => {
        if (f.type === 'repeater') return (data[f.name] || []).some((row) => this.missing(lang, f.fields, row));
        const v = data[f.name];
        return f.i18n && v && v.fr && !v[lang];
      });
    }

    changed() { this.updateLangs(); this.onChange(this.data); }

    updateLangs() {
      this.langBar?.querySelectorAll('button').forEach((b) => {
        const l = b.dataset.lang;
        const miss = l !== 'fr' && this.missing(l);
        b.classList.toggle('is-missing', miss);
        b.setAttribute('aria-pressed', String(l === this.lang));
        b.title = miss ? 'Traduction incomplète' : '';
      });
    }

    render() {
      this.root.replaceChildren();
      if (this.multi) {
        this.langBar = h('div', { class: 'fm-langs', role: 'group', 'aria-label': 'Langue du texte' }, Object.entries(LANGS).map(([l, label]) => h('button', { type: 'button', 'data-lang': l, onclick: () => { this.lang = l; this.render(); } }, label)));
        this.root.append(this.langBar);
        this.updateLangs();
      }
      const side = this.fields.filter((f) => f.side);
      if (side.length) {
        this.root.append(h('div', { class: 'fm-two' }, h('div', { class: 'adm-card' }, this.fields.filter((f) => !f.side).map((f) => this.field(f, this.data))), h('div', { class: 'adm-card' }, side.map((f) => this.field(f, this.data)))));
      } else {
        this.root.append(...this.fields.map((f) => this.field(f, this.data)));
      }
    }

    field(f, data) {
      if (f.type === 'repeater') return this.repeater(f, data);
      const id = `f${++uid}`;
      if (f.i18n && (typeof data[f.name] !== 'object' || !data[f.name])) data[f.name] = { fr: String(data[f.name] || ''), ht: '', en: '' };
      const get = () => (f.i18n ? data[f.name][this.lang] : data[f.name]) ?? '';
      const set = (v) => { if (f.i18n) data[f.name][this.lang] = v; else data[f.name] = v; this.changed(); };
      const ph = f.i18n && this.lang !== 'fr' && data[f.name].fr && !['rich'].includes(f.type) ? data[f.name].fr : '';
      let input;
      if (f.type === 'toggle') {
        input = h('input', { type: 'checkbox', role: 'switch', id, class: 'form-check-input', onchange: (e) => set(e.target.checked) });
        input.checked = Boolean(get());
        return h('div', { class: 'fm-field form-check form-switch' }, input, h('label', { class: 'form-check-label', for: id }, f.label));
      }
      if (f.type === 'textarea') input = h('textarea', { id, class: 'form-control', rows: f.rows || 3, placeholder: ph, value: get(), oninput: (e) => set(e.target.value) });
      else if (f.type === 'select') {
        input = h('select', { id, class: 'form-select', onchange: (e) => set(e.target.value) }, Object.entries(f.options).map(([v, l]) => h('option', { value: v }, l)));
        if (!(get() in f.options)) data[f.name] = Object.keys(f.options)[0];
        input.value = get();
      } else if (f.type === 'image') input = this.image(id, get, set);
      else if (f.type === 'link') input = this.link(id, get, set);
      else if (f.type === 'rich') { input = this.rich(id, get, set); input.querySelector('[role=textbox]').setAttribute('aria-label', f.label); }
      else if (f.type === 'color') {
        const text = h('input', { type: 'text', class: 'form-control', value: get(), maxlength: 7, 'aria-label': `${f.label}, code hexadécimal`, oninput: (e) => { if (/^#[0-9a-f]{6}$/i.test(e.target.value)) { color.value = e.target.value; set(e.target.value); } } });
        const color = h('input', { type: 'color', id, class: 'form-control form-control-color', value: get() || '#000000', oninput: (e) => { text.value = e.target.value; set(e.target.value); } });
        input = h('div', { class: 'fm-color' }, color, text);
      } else input = h('input', { id, type: ['date', 'time', 'number'].includes(f.type) ? f.type : 'text', min: f.type === 'number' ? 1 : null, class: 'form-control', value: get(), placeholder: ph, maxlength: f.max || 500, oninput: (e) => set(e.target.value) });
      return h('div', { class: 'fm-field' }, h('label', { class: 'form-label', for: id }, f.label, f.required ? ' *' : '', f.i18n ? h('span', { class: 'fm-lang' }, this.lang.toUpperCase()) : null), input, f.help ? h('div', { class: 'form-text' }, f.help) : null);
    }

    image(id, get, set) {
      const box = h('div', { class: 'fm-image' });
      const draw = () => {
        const path = get();
        const choose = async () => { const p = await pickMedia(); if (p) { set(p); draw(); } };
        box.replaceChildren(
          h('button', { type: 'button', id, class: 'fm-image-view', onclick: choose, 'aria-label': path ? 'Changer l’image' : 'Choisir une image' }, path ? h('img', { src: mediaUrl(path), alt: '' }) : ico('image', 28)),
          h('div', {}, h('button', { type: 'button', class: 'btn btn-sm btn-outline-primary', onclick: choose }, path ? 'Changer' : 'Choisir'), path ? h('button', { type: 'button', class: 'btn btn-sm btn-link text-secondary', onclick: () => { set(''); draw(); } }, 'Retirer') : null),
        );
      };
      draw();
      return box;
    }

    link(id, get, set) {
      const known = CFG.links || {};
      const isUrl = () => Boolean(get()) && !(get() in known);
      const url = h('input', { type: 'text', inputmode: 'url', class: 'form-control mt-2', placeholder: 'https://…', 'aria-label': 'Adresse du lien', value: isUrl() ? get() : '', oninput: (e) => set(e.target.value.trim()) });
      url.hidden = !isUrl();
      const select = h('select', { id, class: 'form-select', onchange: (e) => {
        url.hidden = e.target.value !== '*';
        set(e.target.value === '*' ? url.value.trim() : e.target.value);
        if (!url.hidden) url.focus();
      } }, h('option', { value: '' }, 'Aucun lien'), h('optgroup', { label: 'Pages du site' }, Object.entries(known).map(([v, l]) => h('option', { value: v }, l))), h('option', { value: '*' }, 'Autre adresse (site, courriel…)'));
      select.value = isUrl() ? '*' : get();
      return h('div', {}, select, url);
    }

    rich(id, get, set) {
      const toEdit = (html) => html.replace(/src="uploads\//g, `src="${CFG.base}/uploads/`);
      const area = h('div', { id, class: 'fm-rich-area', contenteditable: 'true', role: 'textbox', 'aria-multiline': 'true' });
      area.innerHTML = toEdit(get()); // déjà assaini côté serveur
      const sync = () => set(area.textContent.trim() || area.querySelector('img,hr') ? area.innerHTML.replaceAll(`src="${CFG.base}/uploads/`, 'src="uploads/') : '');
      const cmd = (name, value) => { area.focus(); document.execCommand(name, false, value); sync(); };
      area.addEventListener('focus', () => document.execCommand('defaultParagraphSeparator', false, 'p'), { once: true });
      area.addEventListener('input', sync);
      area.addEventListener('paste', (e) => { e.preventDefault(); document.execCommand('insertText', false, e.clipboardData.getData('text/plain')); });
      const btn = (label, content, fn) => h('button', { type: 'button', title: label, 'aria-label': label, onmousedown: (e) => e.preventDefault(), onclick: fn }, content);
      const bar = h('div', { class: 'fm-rich-bar', role: 'toolbar', 'aria-label': 'Mise en forme' },
        btn('Titre', 'Titre', () => cmd('formatBlock', 'h2')), btn('Sous-titre', 'Sous-titre', () => cmd('formatBlock', 'h3')), btn('Paragraphe', 'Texte', () => cmd('formatBlock', 'p')),
        btn('Gras', h('b', {}, 'G'), () => cmd('bold')), btn('Italique', h('i', {}, 'I'), () => cmd('italic')),
        btn('Liste à puces', ico('ul'), () => cmd('insertUnorderedList')), btn('Liste numérotée', ico('ol'), () => cmd('insertOrderedList')), btn('Citation', ico('quote'), () => cmd('formatBlock', 'blockquote')),
        btn('Lien', ico('link'), async () => {
          const sel = getSelection();
          if (!sel.rangeCount || sel.isCollapsed || !area.contains(sel.anchorNode)) { toast('Sélectionnez d’abord le texte du lien.', 'error'); return; }
          const range = sel.getRangeAt(0).cloneRange();
          const old = sel.anchorNode.parentElement.closest('a')?.getAttribute('href') || '';
          let value = old;
          const el = dialog('adm-dialog--ask', h('h2', {}, 'Lien'), this.link(`f${++uid}`, () => value, (v) => { value = v; }), h('div', { class: 'adm-dialog-acts' },
            h('button', { type: 'button', class: 'btn btn-outline-secondary', onclick: () => el.close() }, 'Annuler'), h('button', { type: 'button', class: 'btn btn-primary', onclick: () => el.close('ok') }, 'Appliquer')));
          el.addEventListener('close', () => {
            if (el.returnValue !== 'ok') return;
            area.focus(); sel.removeAllRanges(); sel.addRange(range);
            cmd(value ? 'createLink' : 'unlink', value);
          });
        }),
        btn('Image', ico('image'), async () => {
          const sel = getSelection();
          const range = sel.rangeCount && area.contains(sel.anchorNode) ? sel.getRangeAt(0).cloneRange() : null;
          const path = await pickMedia();
          if (!path) return;
          if (!path.startsWith('uploads/')) { toast('Dans un texte, utilisez une image envoyée dans les médias.', 'error'); return; }
          area.focus();
          if (range) { sel.removeAllRanges(); sel.addRange(range); }
          cmd('insertImage', mediaUrl(path));
        }));
      return h('div', { class: 'fm-rich' }, bar, area);
    }

    repeater(f, data) {
      if (!Array.isArray(data[f.name])) data[f.name] = [];
      const rows = data[f.name];
      const list = h('div', { class: 'fm-items' });
      const wrap = h('fieldset', { class: 'fm-repeater' }, h('legend', { class: 'form-label' }, f.label), list,
        h('button', { type: 'button', class: 'btn btn-outline-primary btn-sm', onclick: () => { const row = Form.empty(f.fields); rows.push(row); this.open.add(row); draw(); this.changed(); list.lastElementChild?.querySelector('input,textarea,select')?.focus(); } }, ico('plus', 16), ` Ajouter : ${f.item.toLowerCase()}`));
      const title = (row) => {
        for (const c of f.fields) {
          const v = row[c.name];
          if (['text', 'textarea'].includes(c.type)) { const s = c.i18n ? (v?.[this.lang] || v?.fr) : v; if (s) return s; }
        }
        const link = f.fields.find((c) => c.type === 'link');
        return link && row[link.name] ? (CFG.links[row[link.name]] || row[link.name]) : f.item;
      };
      const move = (i, to) => { if (to < 0 || to >= rows.length) return; rows.splice(to, 0, rows.splice(i, 1)[0]); draw(); this.changed(); };
      const draw = () => list.replaceChildren(...rows.map((row, i) => {
        const name = h('span', { class: 'fm-item-name' }, title(row));
        const img = f.fields.find((c) => c.type === 'image');
        const body = h('div', { class: 'fm-item-body' });
        const fill = () => { if (!body.childElementCount) body.append(...f.fields.map((c) => this.field(c, row))); };
        const details = h('details', {}, h('summary', {},
          h('span', { class: 'fm-drag', title: 'Glisser pour déplacer' }, ico('drag')), img && row[img.name] ? h('img', { src: mediaUrl(row[img.name]), alt: '' }) : null, name), body);
        const el = h('div', { class: `fm-item${row.visible === false ? ' is-off' : ''}` }, details,
          h('span', { class: 'fm-item-acts' },
            iconBtn('up', 'Monter', () => move(i, i - 1), { disabled: i === 0 }), iconBtn('down', 'Descendre', () => move(i, i + 1), { disabled: i === rows.length - 1 }),
            iconBtn('trash', 'Retirer', async () => { if (await confirmAsk(`Retirer « ${title(row)} » ?`, 'Retirer')) { rows.splice(i, 1); draw(); this.changed(); } })));
        if (this.open.has(row)) { details.open = true; fill(); }
        details.addEventListener('toggle', () => { if (details.open) { this.open.add(row); fill(); } else this.open.delete(row); });
        body.addEventListener('input', () => { name.textContent = title(row); });
        body.addEventListener('change', () => { name.textContent = title(row); el.classList.toggle('is-off', row.visible === false); });
        return el;
      }));
      draw();
      if (window.Sortable) window.Sortable.create(list, { handle: '.fm-drag', animation: 150, onEnd: (e) => { if (e.oldIndex !== e.newIndex) { rows.splice(e.newIndex, 0, rows.splice(e.oldIndex, 1)[0]); draw(); this.changed(); } } });
      return wrap;
    }
  }

  const finish = (d, reload = false) => {
    if (d.redirect || d.reload || reload) {
      sessionStorage.setItem('rje-toast', d.message || '');
      if (d.redirect) location.href = d.redirect; else location.reload();
      return;
    }
    toast(d.message);
    if (d.warning) toast(d.warning, 'error');
  };

  let dirty = false;
  addEventListener('beforeunload', (e) => { if (dirty) e.preventDefault(); });

  document.querySelectorAll('[data-form]').forEach((root) => {
    const extra = JSON.parse(root.dataset.extra || '{}');
    const body = h('div', { class: 'fm' });
    const state = h('span', { class: 'fm-state' });
    const save = h('button', { type: 'submit', class: 'btn btn-primary' }, root.dataset.submit || 'Enregistrer');
    const bar = h('div', { class: 'fm-bar' }, state, save);
    const preview = document.querySelector('.adm-look-preview');
    let timer;
    const live = (data) => {
      clearTimeout(timer);
      timer = setTimeout(async () => {
        try {
          const d = await api('theme.preview', { data });
          preview?.contentWindow.postMessage({ rje: 'theme', css: d.css, font: d.font }, location.origin);
          state.textContent = d.warning || 'Aperçu non enregistré';
        } catch (e) { /* l'aperçu n'est pas bloquant */ }
      }, 200);
    };
    const onChange = (data) => { dirty = true; state.textContent = 'Modifications non enregistrées'; if (root.dataset.live) live(data); };
    const form = new Form(body, JSON.parse(root.dataset.fields), JSON.parse(root.dataset.value), { onChange });
    if (root.dataset.defaults) bar.insertBefore(h('button', { type: 'button', class: 'btn btn-outline-secondary', onclick: () => { form.data = JSON.parse(root.dataset.defaults); form.render(); form.changed(); } }, 'Couleurs d’origine'), save);
    const el = h('form', { onsubmit: async (e) => {
      e.preventDefault();
      save.disabled = true;
      try {
        const d = await api(root.dataset.form, { ...extra, data: form.data });
        dirty = false; state.textContent = '';
        finish(d);
      } catch (err) { toast(err.message, 'error'); } finally { save.disabled = false; }
    } }, body, bar);
    root.append(el);
  });

  document.querySelectorAll('[data-media-page]').forEach((el) => mediaBrowser(el));

  document.querySelectorAll('[data-text-key]').forEach((form) => {
    const btn = form.querySelector('button');
    form.addEventListener('input', () => { btn.hidden = false; });
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        const d = await api('text.save', { key: form.dataset.textKey, values: Object.fromEntries(new FormData(form)) });
        btn.hidden = true;
        toast(d.message);
      } catch (err) { toast(err.message, 'error'); }
    });
  });

  document.addEventListener('click', async (e) => {
    const act = e.target.closest('[data-act]');
    if (act) {
      if (act.dataset.confirm && !await confirmAsk(act.dataset.confirm, act.dataset.confirmOk)) return;
      act.disabled = true;
      try { finish(await api(act.dataset.act, JSON.parse(act.dataset.body || '{}')), 'reload' in act.dataset); } catch (err) { toast(err.message, 'error'); }
      act.disabled = false;
      return;
    }
    if (e.target.closest('[data-side-toggle]')) {
      const open = document.body.classList.toggle('side-open');
      if (open) document.querySelector('.adm-side a')?.focus();
      return;
    }
    if (e.target.closest('[data-theme-toggle]')) {
      const next = document.documentElement.dataset.bsTheme === 'dark' ? 'light' : 'dark';
      document.documentElement.dataset.bsTheme = next;
      localStorage.setItem('rje-theme', next);
      return;
    }
    const img = e.target.closest('[data-site-image]');
    if (img) {
      const value = await pickMedia();
      if (!value) return;
      try { finish(await api('image.save', { path: img.dataset.siteImage, value }), true); } catch (err) { toast(err.message, 'error'); }
    }
  });
  // Formulaires classiques qui suppriment : confirmation avant l'envoi.
  document.querySelectorAll('form[data-ask]').forEach((f) => f.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (await confirmAsk(f.dataset.ask)) f.submit();
  }));
  addEventListener('keydown', (e) => { if (e.key === 'Escape') document.body.classList.remove('side-open'); });
  document.querySelectorAll('[data-goto]').forEach((s) => s.addEventListener('change', () => { location.href = s.dataset.goto + encodeURIComponent(s.value); }));

  // Anciens liens des courriels : memberships.php#demande-12
  if (/^#demande-\d+$/.test(location.hash)) {
    const row = document.querySelector(location.hash);
    if (row) row.open = true; else if (!location.search) location.search = `?id=${location.hash.slice(9)}`;
  }

  const pendingToast = sessionStorage.getItem('rje-toast');
  if (pendingToast) { sessionStorage.removeItem('rje-toast'); toast(pendingToast); }

  window.RJE = { h, ico, iconBtn, api, toast, ask, confirmAsk, pickMedia, mediaUrl, Form, LANGS };
})();

// Boutons « Imprimer » ; data-print peut nommer des blocs à déplier avant.
document.querySelectorAll('[data-print]').forEach((b) => b.addEventListener('click', () => {
  if (b.dataset.print) document.querySelectorAll(b.dataset.print).forEach((d) => { d.open = true; });
  print();
}));
