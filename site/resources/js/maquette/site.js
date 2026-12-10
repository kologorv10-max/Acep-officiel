/* ACEP Burkina — JavaScript commun (vanilla, sans dépendance). Itération 2 : tiroir « Être rappelé », barre mobile.
   Modules activés par attributs data-* : icônes, en-tête, langue, onglets, accordéons, filtres, recherche,
   formulaires (validation, étapes, accusé de réception), simulateurs crédit/épargne, agences (carte Leaflet),
   suivi de réclamation, chatbot. Les données viennent de assets/data.js (source unique). */
import { P, svg } from './icones.js';

(() => {
  'use strict';
  const D = window.ACEP_DATA || {};
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const fmt = n => Math.round(n).toLocaleString('fr-FR').replace(/ | /g, ' ');
  const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const norm = s => String(s).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

  /* ---------------- Icônes (Lucide, SVG inline) ---------------- */
  const setIcon = (el, n) => { el.dataset.icon = n; el.innerHTML = svg(n); };
  const renderIcons = (root = document) => $$('i[data-icon]', root).forEach(el => { if (!el.firstChild) setIcon(el, el.dataset.icon); });
  window.setIcon = setIcon; window.renderIcons = root => $$('i[data-icon]', root || document).forEach(el => setIcon(el, el.dataset.icon));

  /* ---------------- En-tête, menu mobile ---------------- */
  const initHeader = () => {
    const h = $('#siteHeader');
    if (h) { const f = () => h.classList.toggle('shadow-card', scrollY > 8); addEventListener('scroll', f, { passive: true }); f(); }
    const btn = $('#menuBtn'), menu = $('#mobileMenu');
    if (btn && menu) {
      const toggle = open => { menu.hidden = !open; btn.setAttribute('aria-expanded', open); setIcon($('i', btn), open ? 'x' : 'menu'); document.body.style.overflow = open ? 'hidden' : ''; };
      btn.addEventListener('click', () => toggle(menu.hidden));
      menu.addEventListener('click', e => { if (e.target.closest('a')) toggle(false); });
      addEventListener('keydown', e => { if (e.key === 'Escape' && !menu.hidden) toggle(false); });
      addEventListener('resize', () => { if (innerWidth >= 1024 && !menu.hidden) toggle(false); });
    }
  };

  /* ---------------- Bilinguisme (EX 4.11.1 : structure FR / EN de l'interface) ---------------- */
  const EN = {
    'nav.about': 'About us', 'nav.credit': 'Loans', 'nav.savings': 'Savings', 'nav.services': 'Services', 'act.track': 'Track my request', 'cta.callback': 'Call me back', 'act.call': 'Call', 'act.wa': 'WhatsApp', 'nav.products': 'Products & services', 'nav.sim': 'Simulators', 'nav.agencies': 'Branches',
    'nav.news': 'News', 'nav.careers': 'Careers', 'nav.faq': 'FAQ', 'nav.docs': 'Documents', 'nav.contact': 'Contact',
    'cta.client': 'Become a client', 'cta.credit': 'Apply for a loan', 'act.sim': 'Simulate', 'act.agency': 'Find a branch',
    'act.contact': 'Contact us', 'act.request': 'Apply online', 'act.claim': 'File a complaint', 'act.title': 'Quick actions',
    'top.hours': 'Mon – Fri · 7:30 am – 4 pm', 'footer.legal': 'Legal notice', 'footer.privacy': 'Privacy policy', 'footer.terms': 'Terms of use',
    'footer.app': 'Track your request with ACEPBF Mobile', 'footer.follow': 'Follow us', 'chat.title': 'ACEP assistant',
    'lang.note': 'The English version of the site is coming soon.',
  };
  const initLang = () => {
    const nodes = $$('[data-i18n]'); nodes.forEach(n => n.dataset.fr = n.textContent);
    const apply = l => {
      document.documentElement.lang = l;
      nodes.forEach(n => { n.textContent = l === 'en' && EN[n.dataset.i18n] ? EN[n.dataset.i18n] : n.dataset.fr; });
      $$('[data-lang]').forEach(b => { const on = b.dataset.lang === l; b.setAttribute('aria-pressed', on); b.classList.toggle('font-bold', on); b.classList.toggle('opacity-60', !on); });
      $$('[data-lang-note]').forEach(n => n.hidden = l !== 'en');
      try { localStorage.setItem('acep-lang', l); } catch (e) {}
    };
    $$('[data-lang]').forEach(b => b.addEventListener('click', () => apply(b.dataset.lang)));
    let l = 'fr'; try { l = localStorage.getItem('acep-lang') || 'fr'; } catch (e) {}
    apply(l);
  };

  /* ---------------- Onglets ---------------- */
  const initTabs = (root = document) => $$('[data-tabs]', root).forEach(t => {
    const tabs = $$('[data-tab]', t).filter(b => b.closest('[data-tabs]') === t);
    const panels = $$('[data-panel]', t).filter(p => p.closest('[data-tabs]') === t);
    const on = t.dataset.activeClass ? t.dataset.activeClass.split(' ') : ['bg-brand', 'text-white'];
    const off = t.dataset.inactiveClass ? t.dataset.inactiveClass.split(' ') : ['bg-mint-soft', 'text-brand'];
    const show = id => {
      tabs.forEach(b => { const a = b.dataset.tab === id; b.setAttribute('aria-selected', a); on.forEach(c => b.classList.toggle(c, a)); off.forEach(c => b.classList.toggle(c, !a)); });
      panels.forEach(p => p.hidden = p.dataset.panel !== id);
      document.dispatchEvent(new CustomEvent('acep:tab', { detail: id }));
    };
    tabs.forEach(b => b.addEventListener('click', () => { show(b.dataset.tab); if (t.dataset.hash !== undefined) history.replaceState(null, '', '#' + b.dataset.tab); }));
    const h = location.hash.slice(1);
    show(tabs.some(b => b.dataset.tab === h) ? h : (t.dataset.default || (tabs[0] && tabs[0].dataset.tab)));
  });

  /* ---------------- Accordéons ---------------- */
  const initAcc = (root = document) => $$('[data-acc] > .acc-btn, [data-acc] > * > .acc-btn', root).forEach(btn => {
    if (btn.dataset.bound) return; btn.dataset.bound = 1;
    btn.addEventListener('click', () => {
      const item = btn.closest('[data-acc]'); const open = item.dataset.open !== 'true';
      const grp = item.closest('[data-acc-group]');
      if (grp && open) $$('[data-acc]', grp).forEach(o => { if (o !== item) { o.dataset.open = 'false'; const b = $('.acc-btn', o); b && b.setAttribute('aria-expanded', 'false'); o.dispatchEvent(new Event('acc')); } });
      item.dataset.open = open; btn.setAttribute('aria-expanded', open); item.dispatchEvent(new Event('acc'));
    });
  });

  /* ---------------- Filtres (catalogue, actualités, FAQ) + recherche texte ---------------- */
  const initFilters = () => $$('[data-filter-scope]').forEach(scope => {
    const btns = $$('[data-filter]', scope), items = $$('[data-tags]', scope), input = $('[data-search]', scope), empty = $('[data-empty]', scope);
    const on = (scope.dataset.activeClass || 'bg-brand text-white').split(' '), off = (scope.dataset.inactiveClass || 'bg-mint-soft text-brand').split(' ');
    let cur = scope.dataset.default || 'all';
    const apply = () => {
      const q = input ? norm(input.value.trim()) : '';
      let n = 0;
      items.forEach(it => {
        const ok = (cur === 'all' || it.dataset.tags.split(' ').includes(cur)) && (!q || norm(it.textContent).includes(q));
        it.hidden = !ok; if (ok) n++;
      });
      btns.forEach(b => { const a = b.dataset.filter === cur; b.setAttribute('aria-pressed', a); on.forEach(c => b.classList.toggle(c, a)); off.forEach(c => b.classList.toggle(c, !a)); });
      if (empty) empty.hidden = n > 0;
      const count = $('[data-count]', scope); if (count) count.textContent = n;
    };
    btns.forEach(b => b.addEventListener('click', () => { cur = b.dataset.filter; apply(); }));
    input && input.addEventListener('input', apply);
    const h = location.hash.slice(1); if (btns.some(b => b.dataset.filter === h)) cur = h;
    apply();
  });

  /* ---------------- Étapes (formulaires et assistants) ---------------- */
  const initSteps = (root = document) => $$('[data-steps]', root).forEach(box => {
    const steps = $$('[data-step]', box).filter(s => s.closest('[data-steps]') === box);
    const prog = $$('[data-progress-item]', box);
    let i = 0;
    const show = n => {
      i = Math.max(0, Math.min(steps.length - 1, n));
      steps.forEach((s, k) => s.hidden = k !== i);
      prog.forEach((p, k) => { p.dataset.state = k < i ? 'done' : k === i ? 'current' : 'todo'; if (k === i) p.setAttribute('aria-current', 'step'); else p.removeAttribute('aria-current'); });
      const bar = $('[data-progress-bar]', box); if (bar) bar.style.width = ((i + 1) / steps.length * 100) + '%';
      const lbl = $('[data-progress-label]', box); if (lbl) lbl.textContent = `Étape ${i + 1} sur ${steps.length}`;
      box.dispatchEvent(new CustomEvent('acep:step', { detail: i }));
    };
    box.addEventListener('click', e => {
      const nx = e.target.closest('[data-next]'), pv = e.target.closest('[data-prev]'), gt = e.target.closest('[data-goto]');
      if (nx && nx.closest('[data-steps]') === box) { e.preventDefault(); if (validate(steps[i])) { show(i + 1); focusStep(); } }
      if (pv && pv.closest('[data-steps]') === box) { e.preventDefault(); show(i - 1); focusStep(); }
      if (gt && gt.closest('[data-steps]') === box) { e.preventDefault(); show(+gt.dataset.goto); focusStep(); }
    });
    const focusStep = () => { const h = $('h2, h3, legend', steps[i]); if (h) { h.setAttribute('tabindex', '-1'); h.focus({ preventScroll: true }); } box.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); };
    box._show = show; show(0);
  });

  /* ---------------- Formulaires : validation, pièces jointes, accusé de réception (EX 4.6.1) ---------------- */
  const fieldWrap = f => f.closest('[data-field]') || f.parentElement;
  const setErr = (f, msg) => {
    const w = fieldWrap(f); let e = $('.err-msg', w);
    if (msg) { if (!e) { e = document.createElement('p'); e.className = 'err-msg'; e.id = (f.id || f.name) + '-err'; w.appendChild(e); } e.textContent = msg; f.setAttribute('aria-invalid', 'true'); f.setAttribute('aria-describedby', e.id); }
    else { e && e.remove(); f.removeAttribute('aria-invalid'); }
  };
  const check = f => {
    if (f.disabled || f.closest('[hidden]')) return '';
    const v = f.type === 'checkbox' ? f.checked : (f.value || '').trim();
    if (f.required && !v) return f.type === 'checkbox' ? (f.dataset.msg || 'Veuillez cocher cette case.') : (f.dataset.msg || 'Ce champ est obligatoire.');
    if (f.type === 'radio' && f.required) { const g = $$(`input[name="${f.name}"]`, f.form); if (!g.some(x => x.checked)) return f.dataset.msg || 'Veuillez choisir une option.'; }
    if (v && f.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) return 'Adresse e-mail invalide (ex. : nom@domaine.com).';
    if (v && f.type === 'tel' && !/^[+\d][\d\s.-]{7,}$/.test(v)) return 'Numéro invalide (ex. : +226 70 00 00 00).';
    if (f.type === 'file' && f.files && f.files[0]) {
      const file = f.files[0], max = +(f.dataset.maxMb || 5), ok = (f.accept || '').split(',').map(s => s.trim().toLowerCase()).filter(Boolean);
      const ext = '.' + file.name.split('.').pop().toLowerCase();
      if (ok.length && !ok.includes(ext)) return `Format non accepté. Formats autorisés : ${ok.join(', ')}.`;
      if (file.size > max * 1048576) return `Fichier trop lourd (${(file.size / 1048576).toFixed(1)} Mo). Taille maximale : ${max} Mo.`;
    }
    if (f.minLength > 0 && v && v.length < f.minLength) return `Au moins ${f.minLength} caractères.`;
    return '';
  };
  const validate = scope => {
    let first = null;
    $$('input, select, textarea', scope).forEach(f => { if (f.type === 'radio' && f !== $$(`input[name="${f.name}"]`, scope)[0]) return; const m = check(f); setErr(f, m); if (m && !first) first = f; });
    if (first) { first.focus(); const live = $('[data-form-alert]', scope.closest('form') || scope); if (live) { live.hidden = false; live.textContent = 'Certains champs sont à corriger. Vos informations ont été conservées.'; } }
    return !first;
  };
  /* Envoi au serveur (étape 5) : dossier numéroté, accusé de réception par e-mail, alerte au service. Le numéro et la
     date du serveur s'affichent dans l'encadré de confirmation de la maquette ; les erreurs du serveur sous les champs. */
  const alerte = (form, msg) => { const live = $('[data-form-alert]', form); if (live) { live.hidden = !msg; live.textContent = msg || ''; } };
  // Cloudflare Turnstile (invisible) : widget rendu dès que le visiteur commence à remplir le formulaire (le jeton est
  // prêt à l'envoi), attendu au besoin à l'envoi ; jeton à usage unique, renouvelé après chaque envoi.
  const scriptTurnstile = () => new Promise(resolve => {
    let n = 0; const t = () => (window.turnstile || ++n > 50) ? resolve(!!window.turnstile) : setTimeout(t, 200); t();
  });
  const rendreTurnstile = w => {
    if (w.dataset.widget || !window.turnstile) return;
    const fin = () => { w._attenteJeton = false; if (w._fin) w._fin(); };
    w._attenteJeton = true;
    w.dataset.widget = window.turnstile.render(w, { sitekey: w.dataset.sitekey, appearance: 'interaction-only', language: 'fr', callback: fin, 'error-callback': fin });
  };
  const preparerTurnstile = form => { const w = $('.cf-turnstile', form); if (w) scriptTurnstile().then(() => rendreTurnstile(w)); };
  const jetonTurnstile = form => new Promise(async resolve => {
    const w = $('.cf-turnstile', form);
    if (!w || !(await scriptTurnstile())) return resolve();
    const champ = () => $('[name="cf-turnstile-response"]', w);
    if (champ() && champ().value) return resolve();
    const limite = setTimeout(() => { w._fin = null; resolve(); }, 20000);
    w._fin = () => { clearTimeout(limite); w._fin = null; resolve(); };
    if (!w.dataset.widget) rendreTurnstile(w);
    else if (!w._attenteJeton) { w._attenteJeton = true; window.turnstile.reset(w.dataset.widget); }
  });
  const envoyer = async form => {
    const bouton = $('button[type="submit"]', form);
    if (form._enCours) return; form._enCours = true; if (bouton) { bouton.disabled = true; bouton.setAttribute('aria-busy', 'true'); }
    alerte(form, '');
    try {
      await jetonTurnstile(form);
      const rep = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
      const data = await rep.json().catch(() => ({}));
      if (rep.status === 201) {
        const ok = form.dataset.success ? $(form.dataset.success) : ($('[data-success]', form.parentElement) || $('[data-success]', form.closest('[data-panel]') || form.closest('section') || document));
        $$('[data-ref]', ok || document).forEach(n => n.textContent = data.numero);
        $$('[data-echo]', ok || document).forEach(n => { const f = form.elements[n.dataset.echo]; n.textContent = f ? f.value : ''; });
        const when = $('[data-when]', ok || document); if (when) when.textContent = data.enregistre_le;
        form.hidden = true; if (ok) { ok.hidden = false; ok.setAttribute('tabindex', '-1'); ok.focus(); ok.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
        document.dispatchEvent(new CustomEvent('acep:formulaire-envoye', { detail: { formulaire: form.id, numero: data.numero } }));
      } else if (rep.status === 422 && data.errors) {
        let premier = null; const autres = [];
        Object.entries(data.errors).forEach(([nom, msgs]) => {
          const f = form.elements[nom]; const champ = f && (f instanceof RadioNodeList ? f[0] : f);
          if (champ && champ.type !== 'hidden' && !champ.closest('[aria-hidden="true"]')) { setErr(champ, msgs[0]); premier = premier || champ; } else autres.push(msgs[0]);
        });
        alerte(form, ['Certains champs sont à corriger. Vos informations ont été conservées.', ...autres].join(' '));
        if (premier) premier.focus();
      } else if (rep.status === 419) alerte(form, 'La page est restée ouverte trop longtemps : rechargez-la puis renvoyez le formulaire (vos informations seront à ressaisir).');
      else alerte(form, data.message && rep.status === 429 ? data.message : 'L’envoi n’a pas abouti. Réessayez dans un instant ou appelez-nous.');
    } catch (err) {
      alerte(form, 'Connexion impossible : vérifiez votre accès à Internet puis réessayez. Vos informations ont été conservées.');
    } finally {
      form._enCours = false; if (bouton) { bouton.disabled = false; bouton.removeAttribute('aria-busy'); }
      const w = $('.cf-turnstile', form); if (w && w.dataset.widget && window.turnstile) { w._attenteJeton = true; window.turnstile.reset(w.dataset.widget); }
    }
  };
  const initForms = () => $$('form[data-form]').forEach(form => {
    form.noValidate = true;
    if (form.getAttribute('action')) form.addEventListener('focusin', () => preparerTurnstile(form), { once: true });
    form.addEventListener('input', e => { if (e.target.getAttribute('aria-invalid')) setErr(e.target, check(e.target)); });
    form.addEventListener('change', e => { if (e.target.type === 'file') { setErr(e.target, check(e.target)); const n = $(`[data-file-name="${e.target.name}"]`, form); if (n) n.textContent = e.target.files[0] ? e.target.files[0].name : 'Aucun fichier choisi'; } });
    form.addEventListener('submit', e => {
      e.preventDefault();
      if (!validate(form)) return;
      if (form.elements.site_web && form.elements.site_web.value) return; // anti-spam invisible (champ piège)
      if (!form.getAttribute('action')) return; // formulaire figé (aperçu de l'éditeur)
      envoyer(form);
    });
    $$('[data-reset-form]').forEach(b => b.addEventListener('click', () => { const f = $(b.dataset.resetForm); if (!f) return; f.reset(); f.hidden = false; b.closest('[data-success]').hidden = true; const s = f.querySelector('[data-steps]') || (f.matches('[data-steps]') ? f : null); if (s && s._show) s._show(0); }));
  });

  /* ---------------- Simulateur de crédit (EX 4.5.1) ---------------- */
  const paintRange = r => { const p = (r.value - r.min) / (r.max - r.min) * 100; r.style.setProperty('--p', p + '%'); };
  const initCredit = () => $$('[data-sim="credit"]').forEach(box => {
    const rate = (+box.dataset.rate || D.creditRate || 2) / 100;
    const get = n => { const els = $$(`[name="${n}"]`, box); const c = els.find(e => e.type === 'radio' ? e.checked : true); return c ? +c.value : 0; };
    const render = () => {
      const a = get('amount'), m = get('months') || 12;
      const mens = Math.ceil(a * rate / (1 - Math.pow(1 + rate, -m)) / 10) * 10, total = mens * m;
      const out = { amount: fmt(a), months: m, monthly: fmt(mens), total: fmt(total), cost: fmt(total - a), short: a >= 1e6 ? (a / 1e6).toLocaleString('fr-FR', { maximumFractionDigits: 2 }) + ' M' : Math.round(a / 1000) + ' k' };
      $$('[data-out]', box).forEach(o => { if (o.dataset.out in out) o.textContent = out[o.dataset.out]; });
      $$('input[type=range]', box).forEach(paintRange);
      $$('[name="amount"]', box).forEach(e => { if (e.type !== 'radio' && +e.value !== a && document.activeElement !== e) e.value = a; });
      $$('[data-pick]', box).forEach(b => { const on = +b.dataset.value === get(b.dataset.pick); b.setAttribute('aria-pressed', on); (b.dataset.on || 'bg-brand text-white').split(' ').forEach(c => b.classList.toggle(c, on)); (b.dataset.off || 'bg-mint-soft text-brand').split(' ').forEach(c => b.classList.toggle(c, !on)); });
      const t = $('[data-amort]', box);
      if (t) { let cap = a, rows = ''; for (let k = 1; k <= m; k++) { const it = cap * rate, pr = mens - it; cap = Math.max(0, cap - pr); rows += `<tr class="border-t border-black/5"><td class="py-2 pr-3">${k}</td><td class="py-2 pr-3 text-right">${fmt(mens)}</td><td class="py-2 pr-3 text-right">${fmt(pr)}</td><td class="py-2 pr-3 text-right">${fmt(it)}</td><td class="py-2 text-right">${fmt(cap)}</td></tr>`; } t.innerHTML = rows; }
      const link = $$('[data-sim-link]', box); link.forEach(l => { const u = new URL(l.getAttribute('href'), location.href); u.searchParams.set('montant', a); u.searchParams.set('duree', m); l.href = u.pathname.split('/').pop() + u.search + u.hash; });
    };
    box.addEventListener('input', render); box.addEventListener('change', render);
    box.addEventListener('click', e => { const b = e.target.closest('[data-pick]'); if (!b) return; const f = $(`[name="${b.dataset.pick}"]`, box); if (f) { f.value = b.dataset.value; render(); } });
    render();
  });

  /* ---------------- Simulateur d'épargne (EX 4.5.2) ---------------- */
  const initEpargne = () => $$('[data-sim="epargne"]').forEach(box => {
    const sel = $('[name="produit"]', box);
    const render = () => {
      const o = sel.selectedOptions[0], taux = +o.dataset.rate / 100, mode = o.dataset.mode, r = taux / 12;
      const init = +($('[name="initial"]', box) || {}).value || 0, ver = mode === 'unique' ? 0 : (+($('[name="versement"]', box) || {}).value || 0);
      let n = +($('[name="duree"]', box) || {}).value || 12; if (o.dataset.duree) n = +o.dataset.duree;
      const dur = $('[name="duree"]', box); if (dur) { dur.disabled = !!o.dataset.duree; if (o.dataset.duree) dur.value = o.dataset.duree; }
      $$('[data-only="periodique"]', box).forEach(x => x.hidden = mode === 'unique');
      const cap = init * Math.pow(1 + r, n) + (r ? ver * (Math.pow(1 + r, n) - 1) / r : ver * n), dep = init + ver * n;
      const out = { capital: fmt(cap), depots: fmt(dep), interets: fmt(cap - dep), taux: (taux * 100).toLocaleString('fr-FR') + ' %', duree: n, produit: o.textContent, initial: fmt(init), versement: fmt(ver) };
      $$('[data-out]', box).forEach(x => { if (x.dataset.out in out) x.textContent = out[x.dataset.out]; });
      $$('input[type=range]', box).forEach(paintRange);
      const bar = $('[data-bar-dep]', box), bi = $('[data-bar-int]', box); if (bar && bi && cap > 0) { bar.style.width = (dep / cap * 100) + '%'; bi.style.width = ((cap - dep) / cap * 100) + '%'; }
    };
    box.addEventListener('input', render); box.addEventListener('change', render); render();
  });

  /* ---------------- Pré-remplissage depuis une simulation (?montant=&duree=) ---------------- */
  const initPrefill = () => {
    const q = new URLSearchParams(location.search);
    if (q.get('montant')) $$('[name="montant"], form [name="amount"]').forEach(f => f.value = q.get('montant'));
    if (q.get('duree')) $$('[name="duree_mois"], form [name="months"]').forEach(f => f.value = q.get('duree'));
    if (q.get('produit')) $$('[name="produit_souhaite"]').forEach(f => f.value = q.get('produit'));
    const t = q.get('type'); if (t) { const b = $(`[data-tab="${t}"]`); b && b.click(); }
  };

  /* ---------------- Agences : liste, filtres, carte, agence la plus proche (EX 4.8.1) ---------------- */
  const hav = (a, b, c, d) => { const R = 6371, t = x => x * Math.PI / 180, dl = t(c - a), dg = t(d - b); const h = Math.sin(dl / 2) ** 2 + Math.cos(t(a)) * Math.cos(t(c)) * Math.sin(dg / 2) ** 2; return 2 * R * Math.asin(Math.sqrt(h)); };
  const initAgences = () => $$('[data-agences]').forEach(root => {
    const A = D.agences || [], C = D.contact || {}; const S = { city: 'all', q: '', sel: (A.find(a => a.siege) || A[0] || {}).id, dist: {} };
    const listEl = $('[data-ag-list]', root), cityEl = $('[data-ag-cities]', root), cardEl = $('[data-ag-card]', root), mapEl = $('[data-ag-map]', root), search = $('[data-ag-search]', root), countEl = $('[data-ag-count]', root);
    const tpl = root.dataset.item || 'row';
    let map, markers = {};
    const dirs = a => `https://www.google.com/maps/dir/?api=1&destination=${a.lat},${a.lng}`;
    const shown = () => A.filter(a => (S.city === 'all' || a.ville === S.city) && (!S.q || norm(a.nom + ' ' + a.ville + ' ' + a.adresse).includes(norm(S.q))));
    const card = a => `<p class="text-[11px] font-semibold uppercase tracking-[.14em] text-brand">${esc(a.ville)}</p>
      <h3 class="mt-1 text-[18px] font-semibold text-ink">Agence ${esc(a.nom)}${a.siege ? ' <span class="ml-1 rounded-full bg-brand px-2 py-0.5 align-middle text-[10px] font-semibold text-white">Siège</span>' : ''}</h3>
      <ul class="mt-3 space-y-2 text-[13px] text-muted">
        <li class="flex gap-2"><i class="ico mt-0.5 text-brand" data-icon="map-pin"></i>${esc(a.adresse)}</li>
        <li class="flex gap-2"><i class="ico mt-0.5 text-brand" data-icon="clock"></i>${esc(C.horaires || '')}</li>
        <li class="flex gap-2"><i class="ico mt-0.5 text-brand" data-icon="phone"></i><a class="hover:text-brand" href="${a.telephone ? 'tel:' + a.telephone.replace(/\s/g, '') : C.tel_href}">${esc(a.telephone || C.tel || '')}</a></li>
        ${S.dist[a.id] ? `<li class="flex gap-2 font-medium text-brand"><i class="ico mt-0.5" data-icon="navigation"></i>À environ ${S.dist[a.id].toFixed(1)} km de vous</li>` : ''}
      </ul>
      <div class="mt-4 flex flex-wrap gap-2">
        <a href="${dirs(a)}" target="_blank" rel="noopener" class="inline-flex min-h-[40px] items-center gap-1.5 rounded-full bg-brand px-4 text-[12px] font-semibold text-white hover:bg-brand-deep"><i class="ico" data-icon="navigation"></i>Itinéraire</a>
        <a href="${a.telephone ? 'tel:' + a.telephone.replace(/\s/g, '') : C.tel_href}" class="inline-flex min-h-[40px] items-center gap-1.5 rounded-full bg-mint-soft px-4 text-[12px] font-semibold text-brand hover:bg-mint hover:text-white"><i class="ico" data-icon="phone"></i>Appeler</a>
      </div>
      ${a.gps_verifie === false ? `<p class="mt-3 text-[11px] text-muted">Position approximative sur la carte : appelez l’agence avant de vous déplacer.</p>` : ''}`;
    const item = a => {
      const on = a.id === S.sel;
      if (tpl === 'tile') return `<button type="button" data-ag="${a.id}" class="group w-full rounded-2xl p-4 text-left transition ${on ? 'bg-brand text-white shadow-pop' : 'bg-white text-ink shadow-card hover:-translate-y-0.5'}"><span class="block text-[11px] ${on ? 'text-mint' : 'text-muted'}">${esc(a.ville)}</span><span class="mt-1 block text-[15px] font-semibold">${esc(a.nom)}${a.siege ? ' · Siège' : ''}</span>${S.dist[a.id] ? `<span class="mt-1 block text-[11px] ${on ? 'text-mint-soft' : 'text-brand'}">${S.dist[a.id].toFixed(1)} km</span>` : ''}</button>`;
      return `<button type="button" data-ag="${a.id}" class="flex w-full items-start justify-between gap-3 rounded-2xl border p-4 text-left transition ${on ? 'border-brand bg-mint-soft' : 'border-black/[.07] bg-white hover:border-brand/40'}"><span><span class="block text-[15px] font-semibold text-ink">Agence ${esc(a.nom)}</span><span class="mt-0.5 block text-[12px] text-muted">${esc(a.ville)} · ${esc(a.adresse)}</span></span><span class="flex shrink-0 flex-col items-end gap-1">${a.siege ? '<span class="rounded-full bg-brand px-2 py-0.5 text-[10px] font-semibold text-white">Siège</span>' : ''}${S.dist[a.id] ? `<span class="text-[11px] font-medium text-brand">${S.dist[a.id].toFixed(1)} km</span>` : ''}</span></button>`;
    };
    const render = (fly = true) => {
      const list = shown();
      if (list.length && !list.some(a => a.id === S.sel)) S.sel = list[0].id;
      const sel = A.find(a => a.id === S.sel);
      if (cityEl) cityEl.innerHTML = ['all', ...(D.villes || [])].map(c => { const on = c === S.city, n = c === 'all' ? A.length : A.filter(a => a.ville === c).length; return `<button type="button" data-city="${esc(c)}" aria-pressed="${on}" class="min-h-[40px] rounded-full px-4 text-[13px] font-medium transition ${on ? 'bg-brand text-white' : 'bg-mint-soft text-brand hover:bg-mint/40'}">${c === 'all' ? 'Toutes' : esc(c)} <span class="opacity-70">(${n})</span></button>`; }).join('');
      if (listEl) listEl.innerHTML = list.length ? list.map(item).join('') : '<p class="rounded-2xl bg-cream p-5 text-[14px]">Aucune agence ne correspond à votre recherche.</p>';
      if (cardEl && sel) cardEl.innerHTML = card(sel);
      if (countEl) countEl.textContent = list.length;
      renderIcons(root);
      if (map) {
        Object.entries(markers).forEach(([id, m]) => { const vis = list.some(a => a.id === id); m.setIcon(epingle(id === S.sel)); vis ? m.addTo(map) : m.remove(); });
        if (fly && sel) { if (S.city === 'all' && !S.picked) map.fitBounds(L.latLngBounds(list.map(a => [a.lat, a.lng])), { padding: [40, 40] }); else map.flyTo([sel.lat, sel.lng], S.city === 'Ouagadougou' || S.picked ? 13 : 12, { duration: .6 }); }
      }
    };
    root.addEventListener('click', e => {
      const c = e.target.closest('[data-city]'); if (c) { S.city = c.dataset.city; S.picked = false; render(); }
      const a = e.target.closest('[data-ag]'); if (a) { S.sel = a.dataset.ag; S.picked = true; render(); const m = markers[S.sel]; if (m && map) m.openPopup(); }
      const n = e.target.closest('[data-ag-near]'); if (n) {
        const status = $('[data-ag-status]', root);
        if (!navigator.geolocation) { status && (status.textContent = 'La géolocalisation n’est pas disponible sur cet appareil.'); return; }
        status && (status.textContent = 'Recherche de votre position…');
        navigator.geolocation.getCurrentPosition(p => {
          A.forEach(a => S.dist[a.id] = hav(p.coords.latitude, p.coords.longitude, a.lat, a.lng));
          A.sort((x, y) => S.dist[x.id] - S.dist[y.id]); S.city = 'all'; S.sel = A[0].id; S.picked = true;
          status && (status.textContent = `Agence la plus proche : ${A[0].nom} (≈ ${S.dist[A[0].id].toFixed(1)} km).`); render();
        }, () => { status && (status.textContent = 'Position non disponible : autorisez la localisation ou choisissez une ville.'); }, { timeout: 8000 });
      }
    });
    search && search.addEventListener('input', () => { S.q = search.value; render(); });
    function epingle(active) { return L.divIcon({ className: '', html: `<div class="acep-pin ${active ? 'on' : ''}"></div>`, iconSize: [28, 28], iconAnchor: [14, 14] }); }
    if (mapEl) {
      if (window.L) {
        map = L.map(mapEl, { scrollWheelZoom: false, zoomControl: true }).setView([12.37, -1.52], 7);
        // Fonds de carte (étape 6b) : OpenStreetMap par défaut (noms des quartiers et des lieux), puis Plan, Topographique
        // et Satellite d'Esri, sans clé d'API ; si OpenStreetMap ne livre aucune tuile, bascule sur le Plan
        const esri = (service, nom) => L.tileLayer(`https://server.arcgisonline.com/ArcGIS/rest/services/${service}/MapServer/tile/{z}/{y}/{x}`,
          { maxZoom: 18, attribution: `${nom} &copy; Esri` });
        const fonds = {
          OpenStreetMap: L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' }),
          Plan: esri('World_Street_Map', 'Plan'),
          Topographique: esri('World_Topo_Map', 'Topographie'),
          Satellite: esri('World_Imagery', 'Imagerie'),
        };
        fonds.OpenStreetMap.addTo(map);
        let tuileOsm = false, erreursOsm = 0;
        fonds.OpenStreetMap.on('tileload', () => { tuileOsm = true; });
        fonds.OpenStreetMap.on('tileerror', () => {
          if (!tuileOsm && ++erreursOsm >= 4 && map.hasLayer(fonds.OpenStreetMap)) { map.removeLayer(fonds.OpenStreetMap); fonds.Plan.addTo(map); }
        });
        const choixFond = L.control.layers(fonds, null, { position: 'topright' }).addTo(map);
        const bouton = choixFond.getContainer().querySelector('.leaflet-control-layers-toggle');
        if (bouton) { bouton.title = 'Fond de carte'; bouton.setAttribute('aria-label', 'Choisir le fond de carte'); }
        mapEl.dataset.fonds = Object.keys(fonds).join(',');
        map._fondsAcep = fonds;
        // Épingle ACEP dès la création : l'icône par défaut de Leaflet cherchait parfois ses images à la racine du site
        // (/marker-icon.png, 404) quand la feuille de Leaflet n'était pas encore appliquée (constaté le 09/12/2026)
        A.forEach(a => { markers[a.id] = L.marker([a.lat, a.lng], { icon: epingle(false), title: 'Agence ' + a.nom, keyboard: true }).bindPopup(`<strong>Agence ${esc(a.nom)}</strong><br>${esc(a.ville)}<br><a href="${dirs(a)}" target="_blank" rel="noopener">Itinéraire</a>`).on('click', () => { S.sel = a.id; S.picked = true; render(false); }); });
      } else mapEl.innerHTML = '<div class="grid h-full place-items-center p-6 text-center text-[13px] text-muted">Carte interactive indisponible hors connexion.</div>';
    }
    render();
  });

  /* ---------------- Suivi d'une réclamation (EX 4.7.1 / 4.7.2) ---------------- */
  // Numéro et téléphone donnés au dépôt ; le serveur ne renvoie que les étapes et messages visibles du client.
  const ETAT_ETAPE = { fait: 'bg-brand text-white', en_cours: 'bg-mint text-brand-deep', a_venir: 'bg-white text-muted' };
  const initTrack = () => $$('form[data-track]').forEach(f => f.addEventListener('submit', async e => {
    e.preventDefault();
    const num = f.elements.numero, tel = f.elements.telephone, out = $('[data-track-result]', f.parentElement), v = num.value.trim().toUpperCase();
    let erreur = false;
    if (!/^(ACEP|CRE|CPT|REC|CT)-\d{4}-\d{6}$/.test(v)) { setErr(num, 'Numéro attendu au format CRE-2026-000123.'); erreur = true; } else setErr(num, '');
    if (!/^[+\d][\d\s.()-]{7,}$/.test(tel.value.trim())) { setErr(tel, 'Saisissez le téléphone donné lors de votre demande.'); erreur = true; } else setErr(tel, '');
    if (erreur) { out.hidden = true; (num.getAttribute('aria-invalid') ? num : tel).focus(); return; }
    try {
      const rep = await fetch(f.action, { method: 'POST', body: new FormData(f), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
      const d = await rep.json().catch(() => ({}));
      if (d.trouve) {
        out.innerHTML = `<p class="text-[13px] text-muted">Dossier <strong class="text-ink" data-track-ref>${esc(d.numero)}</strong> · <span data-track-type>${esc(d.type)}</span></p>
          <p class="mt-1 text-[15px] font-semibold text-ink" data-track-statut>${esc(d.statut)}</p>
          <ol data-track-etapes class="mt-4 grid grid-cols-4 gap-2 text-center text-[11px] font-semibold">${d.etapes.map(x => `<li class="flex flex-col items-center gap-1.5"><span class="grid h-11 w-11 place-items-center rounded-full text-[18px] ${ETAT_ETAPE[x.etat]}"><i class="ico " data-icon="${esc(x.icone)}"></i></span>${esc(x.libelle)}</li>`).join('')}</ol>
          ${d.messages.map(m => `<p class="mt-3 rounded-2xl bg-white p-3 text-[13px]"><span class="block text-[11px] text-muted">${esc(m.date)}</span>${esc(m.texte)}</p>`).join('')}`;
      } else out.innerHTML = `<p class="text-[13px] font-medium text-[#B42318]" data-track-message>${esc(d.message || (rep.status === 429 ? 'Trop de recherches : réessayez dans une minute.' : 'La recherche n’a pas abouti. Réessayez dans un instant.'))}</p>`;
    } catch (err) {
      out.innerHTML = '<p class="text-[13px] font-medium text-[#B42318]" data-track-message>Connexion impossible : vérifiez votre accès à Internet puis réessayez.</p>';
    }
    out.hidden = false; renderIcons(out);
  }));

  /* ---------------- Chatbot (EX 4.10.2) : réponses issues de la FAQ, puis orientation ---------------- */
  const initChat = () => {
    const btn = $('#chatBtn'), panel = $('#chatPanel'); if (!btn || !panel) return;
    const log = $('#chatLog', panel), form = $('#chatForm', panel), input = $('input', form);
    const say = (html, who = 'bot') => { const d = document.createElement('div'); d.className = who === 'bot' ? 'max-w-[85%] rounded-2xl rounded-tl-sm bg-mint-soft px-3.5 py-2.5 text-[13px] text-ink' : 'ml-auto max-w-[85%] rounded-2xl rounded-tr-sm bg-brand px-3.5 py-2.5 text-[13px] text-white'; d.innerHTML = html; log.appendChild(d); log.scrollTop = log.scrollHeight; };
    const SUG = [['Conditions du crédit', 'conditions credit'], ['Ouvrir un compte', 'pieces compte'], ['Taux d’épargne', 'taux epargne'], ['Horaires', 'horaires'], ['Réclamation', 'reclamation']];
    const chips = () => `<div class="mt-2 flex flex-wrap gap-1.5">${SUG.map(([l, q]) => `<button type="button" data-q="${q}" class="rounded-full border border-brand/30 bg-white px-2.5 py-1 text-[11px] font-medium text-brand hover:bg-brand hover:text-white">${l}</button>`).join('')}</div>`;
    const answer = q => {
      const words = norm(q).split(/[^a-z0-9]+/).filter(w => w.length > 2);
      let best = null, score = 0;
      (D.faq || []).forEach(([, qq, a]) => { const t = norm(qq + ' ' + a); const s = words.reduce((n, w) => n + (t.includes(w) ? 1 : 0), 0); if (s > score) { score = s; best = [qq, a]; } });
      if (best && score >= 1) say(`<strong>${esc(best[0])}</strong><br>${esc(best[1])}<br><a class="mt-1 inline-block font-semibold text-brand underline" href="index.html#faq">Voir toute la FAQ</a>`);
      else say(`Je n’ai pas trouvé de réponse précise. Un conseiller peut vous aider :<div class="mt-2 flex flex-wrap gap-1.5"><a class="rounded-full bg-brand px-3 py-1 text-[11px] font-semibold text-white" href="${(D.contact || {}).wa_href}" target="_blank" rel="noopener">WhatsApp</a><a class="rounded-full bg-white px-3 py-1 text-[11px] font-semibold text-brand" href="services.html#contact">Formulaire de contact</a><a class="rounded-full bg-white px-3 py-1 text-[11px] font-semibold text-brand" href="services.html#signaler">Signaler un problème</a></div>`);
    };
    let started = false;
    const open = o => { panel.hidden = !o; btn.setAttribute('aria-expanded', o); if (o && !started) { started = true; say('Bonjour 👋 Je suis l’assistant ACEP. Posez votre question ou choisissez un sujet :' + chips()); } if (o) input.focus(); };
    btn.addEventListener('click', () => open(panel.hidden)); $('#chatClose', panel).addEventListener('click', () => open(false));
    panel.addEventListener('click', e => { const c = e.target.closest('[data-q]'); if (c) { say(esc(c.textContent), 'me'); answer(c.dataset.q); } });
    form.addEventListener('submit', e => { e.preventDefault(); const v = input.value.trim(); if (!v) return; say(esc(v), 'me'); input.value = ''; setTimeout(() => answer(v), 250); });
  };


  /* ---------------- Tiroir « Être rappelé » (modale latérale sur ordinateur, panneau bas sur mobile) ---------------- */
  const initCallback = () => {
    const box = $('#cb'); if (!box) return;
    const panel = $('.cb-panel', box); let last = null;
    const open = act => {
      last = document.activeElement; box.hidden = false; box.removeAttribute('aria-hidden');
      requestAnimationFrame(() => box.dataset.open = 'true'); document.body.style.overflow = 'hidden';
      if (act) { const r = $(`input[name="activite"][value="${act}"]`, box); if (r) r.checked = true; }
      setTimeout(() => { const f = $('form:not([hidden]) input:not([type=radio]):not([tabindex="-1"])', box) || $('[data-success]:not([hidden])', box); f && f.focus(); }, 60);
    };
    const close = () => { box.dataset.open = 'false'; document.body.style.overflow = ''; setTimeout(() => { box.hidden = true; box.setAttribute('aria-hidden', 'true'); }, 220); last && last.focus && last.focus(); };
    document.addEventListener('click', e => {
      const t = e.target.closest('[data-callback]'); if (t) { e.preventDefault(); open(t.dataset.callback); }
      if (e.target.closest('[data-cb-close]')) close();
    });
    box.addEventListener('keydown', e => {
      if (e.key === 'Escape') close();
      if (e.key === 'Tab') { const f = $$('a[href],button,input:not([tabindex="-1"]),select,textarea', panel).filter(x => !x.closest('[hidden]') && x.offsetParent !== null); if (!f.length) return; const a = f[0], z = f[f.length - 1]; if (e.shiftKey && document.activeElement === a) { e.preventDefault(); z.focus(); } else if (!e.shiftKey && document.activeElement === z) { e.preventDefault(); a.focus(); } }
    });
    window.ACEP_openCallback = open;
    const q = new URLSearchParams(location.search);
    if (location.hash === '#etre-rappele' && !document.getElementById('etre-rappele')) open();
    if (q.get('demo') === 'formulaire') open('commerce');
    // Retour du serveur (envoi sans le script, ou erreurs) : le tiroir se rouvre sur la confirmation ou les erreurs
    const okTiroir = $('#cb-drawer-ok'), alerteTiroir = $('#cb-drawer [data-form-alert]');
    if ((okTiroir && !okTiroir.hidden) || (alerteTiroir && !alerteTiroir.hidden)) open();
  };

  /* ---------------- Images : repli si une image manque ---------------- */
  const initImgs = () => $$('img').forEach(i => i.addEventListener('error', () => { i.style.opacity = 0; }, { once: true }));

  const boot = () => { renderIcons(); initHeader(); initLang(); initTabs(); initAcc(); initFilters(); initSteps(); initForms(); initPrefill(); initCredit(); initEpargne(); initAgences(); initTrack(); initChat(); initCallback(); initImgs(); renderIcons(); };
  document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', boot) : boot();
})();
