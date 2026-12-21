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
  // Nombre lu dans un champ (« 1 500 000 », « 1,500,000 ») : chiffres seulement, centimes ignorés (« 1500000,75 »)
  const chiffres = v => +String(v ?? '').trim().replace(/[.,]\d{0,2}$/, '').replace(/[^\d]/g, '') || 0;
  // Téléphone : 8 chiffres burkinabè, avec ou sans +226 (même répété), ou numéro étranger avec + ou 00 (App\Support\Telephone)
  const telephoneValide = v => {
    if (!/^[\d\s.()+/-]+$/.test(v)) return false;
    let c = v.replace(/\D/g, ''), etranger = v.startsWith('+') || c.startsWith('00');
    if (c.startsWith('00') && c.length > 8) c = c.slice(2);
    while (c.length > 8 && c.startsWith('226')) { c = c.slice(3); etranger = false; }
    return etranger ? c.length >= 9 && c.length <= 15 : c.length === 8;
  };
  const fmt = n => Math.round(n).toLocaleString(document.documentElement.lang === 'en' ? 'en-GB' : 'fr-FR').replace(/ | /g, ' ');
  const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const norm = s => String(s).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

  /* ---------------- Icônes (Lucide, SVG inline) ---------------- */
  const setIcon = (el, n) => { el.dataset.icon = n; el.innerHTML = svg(n); };
  const renderIcons = (root = document) => $$('i[data-icon]', root).forEach(el => { if (!el.firstChild) setIcon(el, el.dataset.icon); });
  window.setIcon = setIcon; window.renderIcons = root => $$('i[data-icon]', root || document).forEach(el => setIcon(el, el.dataset.icon));

  /* ---------------- Bouton Retour (téléphone) : ferme le tiroir, la fenêtre du simulateur ou le menu ouverts ----------------
     Une entrée d'historique est ajoutée à l'ouverture du premier panneau ; elle est retirée quand il est fermé autrement
     (croix, Échap), sauf si un lien du panneau a déjà changé d'adresse. */
  const panneaux = [];
  let retourPose = false, retourIgnore = false;
  const panneauOuvert = fermer => { if (panneaux.includes(fermer)) return; panneaux.push(fermer); if (!retourPose) { retourPose = true; history.pushState({ acepPanneau: true }, ''); } };
  const panneauFerme = fermer => {
    const i = panneaux.indexOf(fermer); if (i < 0) return; panneaux.splice(i, 1);
    // Après les autres gestionnaires du clic : un panneau peut en ouvrir un autre, ou un lien changer l'adresse
    setTimeout(() => {
      if (panneaux.length || !retourPose) return;
      retourPose = false;
      if (history.state && history.state.acepPanneau) { retourIgnore = true; history.back(); }
    }, 0);
  };
  addEventListener('popstate', () => {
    if (retourIgnore) { retourIgnore = false; return; }
    if (history.state && history.state.acepPanneau) return;
    retourPose = false;
    const fermer = panneaux.pop(); if (fermer) fermer();
  });

  /* ---------------- En-tête, menu mobile ---------------- */
  const initHeader = () => {
    const h = $('#siteHeader');
    if (h) { const f = () => h.classList.toggle('shadow-card', scrollY > 8); addEventListener('scroll', f, { passive: true }); f(); }
    const btn = $('#menuBtn'), menu = $('#mobileMenu');
    if (btn && menu) {
      const toggle = open => { menu.hidden = !open; btn.setAttribute('aria-expanded', open); setIcon($('i', btn), open ? 'x' : 'menu'); document.body.style.overflow = open ? 'hidden' : ''; open ? panneauOuvert(fermerMenu) : panneauFerme(fermerMenu); };
      const fermerMenu = () => toggle(false);
      btn.addEventListener('click', () => toggle(menu.hidden));
      menu.addEventListener('click', e => { if (e.target.closest('a')) toggle(false); });
      addEventListener('keydown', e => { if (e.key === 'Escape' && !menu.hidden) toggle(false); });
      addEventListener('resize', () => { if (innerWidth >= 1024 && !menu.hidden) toggle(false); });
    }
  };

  /* ---------------- Bilinguisme (étape 6c) ----------------
     Langue choisie par l'adresse (/en) et traduite par le serveur ; les textes écrits par les scripts passent par traduire() (pas t : nom de variable locale déjà utilisé) :
     traductions de la langue courante dans ACEP_DATA.traductions (clé = texte français, paramètres :nom). */
  const traduire = (fr, p = {}) => { let x = (D.traductions && D.traductions[fr]) || fr; Object.entries(p).forEach(([k, v]) => { x = x.split(':' + k).join(v); }); return x; };
  const LOCALE = document.documentElement.lang === 'en' ? 'en-GB' : 'fr-FR';

  /* ---------------- Onglets ---------------- */
  const initTabs = (root = document) => $$('[data-tabs]', root).forEach(t => {
    const tabs = $$('[data-tab]', t).filter(b => b.closest('[data-tabs]') === t);
    const panels = $$('[data-panel]', t).filter(p => p.closest('[data-tabs]') === t);
    const on = t.dataset.activeClass ? t.dataset.activeClass.split(' ') : ['bg-brand', 'text-white'];
    const off = t.dataset.inactiveClass ? t.dataset.inactiveClass.split(' ') : ['bg-mint-soft', 'text-brand'];
    const show = id => {
      tabs.forEach(b => { const a = b.dataset.tab === id; b.setAttribute('aria-selected', a); b.tabIndex = a ? 0 : -1; on.forEach(c => b.classList.toggle(c, a)); off.forEach(c => b.classList.toggle(c, !a)); });
      panels.forEach(p => p.hidden = p.dataset.panel !== id);
      document.dispatchEvent(new CustomEvent('acep:tab', { detail: id }));
    };
    tabs.forEach(b => b.addEventListener('click', () => { show(b.dataset.tab); if (t.dataset.hash !== undefined) history.replaceState(null, '', '#' + b.dataset.tab); }));
    // Flèches, Début et Fin entre les onglets
    tabs.forEach((b, k) => b.addEventListener('keydown', e => {
      const n = { ArrowRight: k + 1, ArrowLeft: k - 1, Home: 0, End: tabs.length - 1 }[e.key]; if (n === undefined) return;
      e.preventDefault(); const cible = tabs[(n + tabs.length) % tabs.length]; cible.click(); cible.focus();
    }));
    const h = location.hash.slice(1);
    show(tabs.some(b => b.dataset.tab === h) ? h : (t.dataset.default || (tabs[0] && tabs[0].dataset.tab)));
    if (t.dataset.hash !== undefined) {
      const ouvrir = id => { show(id); (t.closest('section') || t).scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); };
      document.addEventListener('click', e => {
        const a = e.target.closest('a[href^="#"]'); const id = a && a.getAttribute('href').slice(1);
        if (id && tabs.some(b => b.dataset.tab === id)) { e.preventDefault(); history.replaceState(null, '', '#' + id); ouvrir(id); }
      });
      addEventListener('hashchange', () => { const id = location.hash.slice(1); if (tabs.some(b => b.dataset.tab === id)) ouvrir(id); });
      if (tabs.some(b => b.dataset.tab === h)) requestAnimationFrame(() => ouvrir(h)); // arrivée directe sur /demande#compte
    }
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
      const lbl = $('[data-progress-label]', box); if (lbl) lbl.textContent = traduire('Étape :n sur :total', { n: i + 1, total: steps.length });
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
    if (msg) { if (!e) { e = document.createElement('p'); e.className = 'err-msg'; e.id = (f.id || ((f.form && f.form.id) || 'f') + '-' + f.name) + '-err'; w.appendChild(e); } e.textContent = msg; f.setAttribute('aria-invalid', 'true'); f.setAttribute('aria-describedby', e.id); }
    else { e && e.remove(); f.removeAttribute('aria-invalid'); }
  };
  const check = f => {
    if (f.disabled || f.closest('[hidden]')) return '';
    const v = f.type === 'checkbox' ? f.checked : (f.value || '').trim();
    if (f.required && !v) return f.type === 'checkbox' ? (f.dataset.msg || traduire('Veuillez cocher cette case.')) : (f.dataset.msg || traduire('Ce champ est obligatoire.'));
    if (f.type === 'radio' && f.required) { const g = $$(`input[name="${f.name}"]`, f.form); if (!g.some(x => x.checked)) return f.dataset.msg || traduire('Veuillez choisir une option.'); }
    if (v && f.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) return traduire('Adresse e-mail invalide (ex. : nom@domaine.com).');
    if (v && f.type === 'tel' && !telephoneValide(v)) return traduire('Numéro invalide (ex. : +226 70 00 00 00).');
    if (f.type === 'file' && f.files && f.files[0]) {
      const file = f.files[0], max = +(f.dataset.maxMb || 5), ok = (f.accept || '').split(',').map(s => s.trim().toLowerCase()).filter(Boolean);
      const ext = '.' + file.name.split('.').pop().toLowerCase();
      if (ok.length && !ok.includes(ext)) return traduire('Format non accepté. Formats autorisés : :formats.', { formats: ok.join(', ') });
      if (file.size > max * 1048576) return traduire('Fichier trop lourd (:taille Mo). Taille maximale : :max Mo.', { taille: (file.size / 1048576).toFixed(1), max });
    }
    if (f.minLength > 0 && v && v.length < f.minLength) return traduire('Au moins :n caractères.', { n: f.minLength });
    return '';
  };
  const validate = scope => {
    let first = null;
    // Champs cachés ignorés (jeton, identifiant du formulaire, simulation) : « effacer leur erreur » retirait le premier message du formulaire
    $$('input:not([type="hidden"]), select, textarea', scope).forEach(f => { if (f.type === 'radio' && f !== $$(`input[name="${f.name}"]`, scope)[0]) return; const m = check(f); setErr(f, m); if (m && !first) first = f; });
    if (first) { first.focus(); const live = $('[data-form-alert]', scope.closest('form') || scope); if (live) { live.hidden = false; live.textContent = traduire('Certains champs sont à corriger. Vos informations ont été conservées.'); } }
    return !first;
  };
  /* Envoi au serveur (étape 5) : dossier numéroté, accusé de réception par e-mail, alerte au service. Le numéro et la
     date du serveur s'affichent dans l'encadré de confirmation de la maquette ; les erreurs du serveur sous les champs. */
  const alerte = (form, msg) => { const live = $('[data-form-alert]', form); if (live) { live.hidden = !msg; live.textContent = msg || ''; } };
  // Cloudflare Turnstile (invisible) : widget rendu dès que le visiteur commence à remplir le formulaire (le jeton est
  // prêt à l'envoi), attendu au besoin à l'envoi ; jeton à usage unique, renouvelé après chaque envoi.
  const scriptTurnstile = () => new Promise(resolve => {
    const adresse = $('link[data-turnstile]')?.dataset.turnstile;
    if (adresse && !window.turnstile && !$('script[data-turnstile]')) {
      const s = Object.assign(document.createElement('script'), { src: adresse, async: true }); s.dataset.turnstile = ''; document.head.append(s);
    }
    let n = 0; const t = () => (window.turnstile || ++n > 100) ? resolve(!!window.turnstile) : setTimeout(t, 200); t();
  });
  const rendreTurnstile = w => {
    if (w.dataset.widget || !window.turnstile) return;
    const fin = () => { w._attenteJeton = false; if (w._fin) w._fin(); };
    w._attenteJeton = true;
    w.dataset.widget = window.turnstile.render(w, { sitekey: w.dataset.sitekey, appearance: 'interaction-only', language: document.documentElement.lang === 'en' ? 'en' : 'fr', callback: fin, 'error-callback': fin });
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
  // Page restée ouverte plus longtemps que la session : nouveau jeton pour tous les formulaires de la page
  const nouveauJeton = () => fetch('/formulaires/jeton', { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' })
    .then(r => r.json()).then(({ jeton }) => { if (!jeton) return false; $$('input[name="_token"]').forEach(i => { i.value = jeton; }); return true; }).catch(() => false);
  const envoyer = async form => {
    const bouton = $('button[type="submit"]', form);
    if (form._enCours) return; form._enCours = true; if (bouton) { bouton.disabled = true; bouton.setAttribute('aria-busy', 'true'); }
    alerte(form, '');
    try {
      await jetonTurnstile(form);
      const poster = () => fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
      let rep = await poster();
      if (rep.status === 419 && await nouveauJeton()) rep = await poster();
      const data = await rep.json().catch(() => ({}));
      if (rep.status === 201) {
        const ok = form.dataset.success ? $(form.dataset.success) : ($('[data-success]', form.parentElement) || $('[data-success]', form.closest('[data-panel]') || form.closest('section') || document));
        $$('[data-ref]', ok || document).forEach(n => n.textContent = data.numero);
        $$('[data-echo]', ok || document).forEach(n => { const f = form.elements[n.dataset.echo]; n.textContent = f ? f.value : ''; });
        const when = $('[data-when]', ok || document); if (when) when.textContent = data.enregistre_le;
        const suite = $('[data-suite]', ok || document); if (suite && data.suite) { suite.innerHTML = data.suite; renderIcons(suite); }
        form.hidden = true; if (ok) { ok.hidden = false; ok.setAttribute('tabindex', '-1'); ok.focus(); ok.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
        document.dispatchEvent(new CustomEvent('acep:formulaire-envoye', { detail: { formulaire: form.id, numero: data.numero } }));
      } else if (rep.status === 422 && data.errors) {
        let premier = null; const autres = [];
        Object.entries(data.errors).forEach(([nom, msgs]) => {
          const f = form.elements[nom]; const champ = f && (f instanceof RadioNodeList ? f[0] : f);
          if (champ && champ.type !== 'hidden' && !champ.closest('[aria-hidden="true"]')) { setErr(champ, msgs[0]); premier = premier || champ; } else autres.push(msgs[0]);
        });
        alerte(form, [traduire('Certains champs sont à corriger. Vos informations ont été conservées.'), ...autres].join(' '));
        if (premier) { if (form._etapes) form._etapes.montrer(premier); premier.focus(); }
      } else if (rep.status === 419) alerte(form, traduire('La page est restée ouverte trop longtemps : rechargez-la puis renvoyez le formulaire (vos informations seront à ressaisir).'));
      else alerte(form, data.message && rep.status === 429 ? data.message : traduire('L’envoi n’a pas abouti. Réessayez dans un instant ou appelez-nous.'));
    } catch (err) {
      alerte(form, traduire('Connexion impossible : vérifiez votre accès à Internet puis réessayez. Vos informations ont été conservées.'));
    } finally {
      form._enCours = false; if (bouton) { bouton.disabled = false; bouton.removeAttribute('aria-busy'); }
      const w = $('.cf-turnstile', form); if (w && w.dataset.widget && window.turnstile) { w._attenteJeton = true; window.turnstile.reset(w.dataset.widget); }
    }
  };
  /* Long formulaire (data-etapes) : une étape par fieldset ; sans JavaScript, tout le formulaire reste affiché. */
  const initEtapesFormulaire = () => $$('form[data-etapes]').forEach(form => {
    const parties = $$(':scope > fieldset', form); if (parties.length < 2) return;
    const fin = $$(':scope > *', form).slice($$(':scope > *', form).indexOf(parties[parties.length - 1]) + 1);
    const tete = document.createElement('div');
    tete.innerHTML = '<p class="text-[13px] font-semibold text-brand" aria-live="polite"></p><div class="mt-2 h-1.5 overflow-hidden rounded-full bg-mint-soft"><div class="h-full rounded-full bg-brand transition-all"></div></div>';
    const nav = document.createElement('div'); nav.className = 'flex flex-wrap items-center gap-3';
    nav.innerHTML = `<button type="button" data-etape="-1" class="inline-flex min-h-[50px] items-center rounded-full border border-brand px-6 text-[14px] font-semibold text-brand">${traduire('Étape précédente')}</button><button type="button" data-etape="1" class="inline-flex min-h-[50px] items-center gap-2 rounded-full bg-brand px-7 text-[14px] font-semibold text-white">${traduire('Continuer')}<i class="ico" data-icon="arrow-right"></i></button>`;
    form.prepend(tete); parties[parties.length - 1].after(nav); renderIcons(nav);
    let i = 0;
    const montrer = (n, focus) => {
      i = Math.max(0, Math.min(parties.length - 1, n));
      const derniere = i === parties.length - 1;
      parties.forEach((p, k) => { p.hidden = k !== i; }); fin.forEach(e => { e.hidden = !derniere; });
      $('[data-etape="-1"]', nav).hidden = i === 0; $('[data-etape="1"]', nav).hidden = derniere;
      $('p', tete).textContent = traduire('Étape :n sur :total', { n: i + 1, total: parties.length }); $('div > div', tete).style.width = (i + 1) / parties.length * 100 + '%';
      if (focus) { const l = $('legend', parties[i]); l.tabIndex = -1; l.focus({ preventScroll: true }); tete.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); }
    };
    const suivante = () => { if (validate(parties[i])) montrer(i + 1, true); };
    nav.addEventListener('click', e => { const b = e.target.closest('[data-etape]'); if (b) b.dataset.etape === '1' ? suivante() : montrer(i - 1, true); });
    form._etapes = { suivante, derniere: () => i === parties.length - 1, montrer: champ => { const k = parties.findIndex(p => p.contains(champ)); if (k >= 0) montrer(k); }, debut: () => montrer(0) };
    const enErreur = $('[aria-invalid="true"]', form); // retour du serveur
    montrer(0); if (enErreur) form._etapes.montrer(enErreur);
  });
  const initForms = () => $$('form[data-form]').forEach(form => {
    form.noValidate = true;
    if (form.getAttribute('action')) form.addEventListener('focusin', () => preparerTurnstile(form), { once: true });
    form.addEventListener('input', e => { if (e.target.getAttribute('aria-invalid')) setErr(e.target, check(e.target)); });
    form.addEventListener('change', e => { if (e.target.type === 'file') { setErr(e.target, check(e.target)); const n = $(`[data-file-name="${e.target.name}"]`, form); if (n) n.textContent = e.target.files[0] ? e.target.files[0].name : traduire('Aucun fichier choisi'); } });
    form.addEventListener('submit', e => {
      e.preventDefault();
      if (form._etapes && !form._etapes.derniere()) { form._etapes.suivante(); return; } // touche Entrée avant la dernière étape
      if (!validate(form)) return;
      if (form.elements.site_web && form.elements.site_web.value) return; // anti-spam invisible (champ piège)
      if (!form.getAttribute('action')) return; // formulaire figé (aperçu de l'éditeur)
      envoyer(form);
    });
    $$('[data-reset-form]').forEach(b => b.addEventListener('click', () => { const f = $(b.dataset.resetForm); if (!f) return; f.reset(); f.hidden = false; b.closest('[data-success]').hidden = true; const s = f.querySelector('[data-steps]') || (f.matches('[data-steps]') ? f : null); if (s && s._show) s._show(0); if (f._etapes) f._etapes.debut(); }));
  });

  /* ---------------- Rappel après une simulation ----------------
     Encadré « Ce résultat vous intéresse ? » sous le résultat (partials/simulateurs/rappel) : la simulation affichée est
     recopiée dans ses champs cachés (sim_*) et résumée ; le serveur refait le calcul à l'envoi. Simulateur rapide :
     deux présentations (ordinateur, téléphone), seule celle qui est visible compte. */
  const visible = el => el.getClientRects().length > 0;
  const majRappel = box => {
    const zone = box.closest('section, dialog') || document, enc = $('[data-rappel-simulation]', zone), s = box._simulation;
    if (!enc || !s || (enc._rempli && !visible(box) && $$('[data-sim]', zone).some(b => b !== box && visible(b)))) return;
    enc._rempli = true;
    const form = $('form[data-rappel-form]', enc); if (!form) return;
    const champ = (n, v) => { if (form.elements[n]) form.elements[n].value = v; };
    let resume;
    if (s.type === 'credit') {
      champ('sim_montant', s.montant); champ('sim_duree', s.duree); champ('sim_activite', s.activite || '');
      resume = traduire('Crédit de :montant FCFA sur :duree mois · mensualité estimée :mensualite FCFA', { montant: fmt(s.montant), duree: s.duree, mensualite: fmt(s.mensualite) });
    } else {
      champ('sim_produit', s.produit); champ('sim_initial', s.initial); champ('sim_versement', s.versement); champ('sim_duree', s.duree);
      resume = (s.versement ? traduire(':produit · :initial FCFA au départ, puis :versement FCFA par mois pendant :duree mois · capital estimé :capital FCFA', { versement: fmt(s.versement) })
        : traduire(':produit · :initial FCFA placés pendant :duree mois · capital estimé :capital FCFA')).split(':produit').join(s.produitNom).split(':initial').join(fmt(s.initial)).split(':duree').join(s.duree).split(':capital').join(fmt(s.capital));
    }
    // Espaces des nombres insécables : « 141 840 » ne se coupe pas en fin de ligne
    const r = $('[data-rs-resume]', enc); if (r) r.textContent = resume.replace(/(\d) (?=\d{3}\b)/g, '$1\u00a0');
  };
  // Bouton « Être rappelé » d'un simulateur qui a son encadré : amène à l'encadré (simulation déjà jointe) au lieu du tiroir
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-sim] [data-callback]'); if (!b) return;
    const zone = b.closest('section, dialog'), enc = zone && $('[data-rappel-simulation]', zone); if (!enc) return;
    e.preventDefault(); e.stopImmediatePropagation();
    const champ = $('input[name="nom"]', enc) || $('[data-success]:not([hidden])', enc);
    enc.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'center' });
    if (champ) setTimeout(() => champ.focus({ preventScroll: true }), 350);
  }, true);

  /* ---------------- Simulateur de crédit (EX 4.5.1) ---------------- */
  const paintRange = r => { r.setAttribute('aria-valuetext', fmt(+r.value) + (/month|duree|duration/.test(r.name) ? ' ' + traduire('mois') : ' FCFA')); const p = (r.value - r.min) / (r.max - r.min) * 100; r.style.setProperty('--p', p + '%'); const b = r.closest('[data-bulle]'); if (b) b.style.setProperty('--p-bulle', p / 100); };
  // Montant ramené dans les limites : dit au visiteur, sous le champ, au lieu d'un changement sans explication
  const avertir = (f, texte) => {
    let m = f._avis;
    if (!m) {
      if (!texte) return;
      m = f._avis = Object.assign(document.createElement('p'), { className: 'mt-2 text-[13px] font-medium text-erreur' });
      m.setAttribute('role', 'status'); m.dataset.avisMontant = '';
      (f.closest('[data-field]') || f.closest('label').parentElement.closest('p') || f.closest('label')).insertAdjacentElement(f.closest('[data-field]') ? 'beforeend' : 'afterend', m);
    }
    m.textContent = texte;
  };
  const initCredit = () => $$('[data-sim="credit"]').forEach(box => {
    // Grille en vigueur (D.credit) : taux TPE et TPE Plus, taux PME si l'activité « Entreprise (PME) » est choisie ou sur la
    // fiche du Crédit PME (data-profil) ; frais de gestion selon la durée (hors taxes)
    const C = D.credit || {};
    const estPme = () => box.dataset.profil === 'pme' || !!$('option[data-profil="pme"]:checked', box) || ($('[data-activite]', box) || {}).value === 'entreprise';
    const fraisPour = (m, pme) => pme && C.fraisPme != null ? C.fraisPme : ((C.frais || []).find(p => p.jusqua_mois == null || m <= p.jusqua_mois) || {}).taux ?? null;
    const get = n => { const els = $$(`[name="${n}"]`, box); const c = els.find(e => e.type === 'radio' ? e.checked : true); return c ? chiffres(c.value) : 0; };
    // Montant saisi au clavier (champ texte « 1 500 000 ») ou au curseur : les champs « amount » du simulateur se suivent
    const suivreMontant = (src, borne) => { if (!borne && src._avis) { avertir(src, ''); src._borne = null; } const v = chiffres(src.value); $$('[name="amount"]', box).forEach(e => { if (e !== src && e.type !== 'radio') e.value = e.type === 'text' ? fmt(v) : v; }); };
    const bornerMontant = f => { const min = +(f.dataset.min || f.min) || 100000, max = +(f.dataset.max || f.max) || 200000000, saisi = chiffres(f.value); if (f._borne && f._borne === saisi) return; avertir(f, !saisi || saisi < min ? traduire('Montant minimum : :n FCFA.', { n: fmt(min) }) : saisi > max ? traduire('Montant maximum : :n FCFA.', { n: fmt(max) }) : ''); const v = Math.min(max, Math.max(min, chiffres(f.value) || min)); f.value = f.type === 'text' ? fmt(v) : v; f._borne = v === saisi ? null : v; suivreMontant(f, true); };
    const render = () => {
      const a = get('amount'), m = get('months') || 12, pme = estPme();
      const rate = (+box.dataset.rate || (pme && C.tauxPme) || C.taux || D.creditRate || 2) / 100, frais = fraisPour(m, pme);
      const mens = Math.ceil(a * rate / (1 - Math.pow(1 + rate, -m)) / 10) * 10, total = mens * m;
      const out = { amount: fmt(a), months: m, monthly: fmt(mens), total: fmt(total), cost: fmt(total - a), short: a >= 1e6 ? (a / 1e6).toLocaleString(LOCALE, { maximumFractionDigits: 2 }) + ' M' : Math.round(a / 1000) + ' k',
        frais: frais == null ? '–' : fmt(Math.round(a * frais / 100)), frais_taux: frais == null ? '' : traduire(':taux %', { taux: frais.toLocaleString(LOCALE) }),
        profil: pme ? traduire('Crédit PME') : traduire('Crédit TPE et TPE+'),
        taux: traduire(':taux %', { taux: (rate * 100).toLocaleString(LOCALE, { maximumFractionDigits: 4 }) }) };
      $$('[data-out]', box).forEach(o => { if (o.dataset.out in out) o.textContent = out[o.dataset.out]; });
      $$('input[type=range]', box).forEach(paintRange);
      $$('[name="amount"]', box).forEach(e => { if (e.type !== 'radio' && chiffres(e.value) !== a && document.activeElement !== e) e.value = e.type === 'text' ? fmt(a) : a; });
      $$('[data-pick]', box).forEach(b => { const on = +b.dataset.value === get(b.dataset.pick); b.setAttribute('aria-pressed', on); (b.dataset.on || 'bg-brand text-white').split(' ').forEach(c => b.classList.toggle(c, on)); (b.dataset.off || 'bg-mint-soft text-brand').split(' ').forEach(c => b.classList.toggle(c, !on)); });
      const t = $('[data-amort]', box);
      if (t) { let cap = a, rows = ''; for (let k = 1; k <= m; k++) { const it = cap * rate, pr = mens - it; cap = Math.max(0, cap - pr); rows += `<tr class="border-t border-black/5"><td class="py-2 pr-3">${k}</td><td class="py-2 pr-3 text-right">${fmt(mens)}</td><td class="py-2 pr-3 text-right">${fmt(pr)}</td><td class="py-2 pr-3 text-right">${fmt(it)}</td><td class="py-2 text-right">${fmt(cap)}</td></tr>`; } t.innerHTML = rows; }
      // Activité choisie dans le simulateur : reprise par le formulaire « Être rappelé »
      const act = $('[data-activite]', box); if (act) $$('[data-callback-activite]', box).forEach(x => { x.dataset.callback = act.value; });
      box._simulation = { type: 'credit', montant: a, duree: m, mensualite: mens, activite: act ? act.value : (pme ? 'entreprise' : '') }; majRappel(box);
      const link = $$('[data-sim-link]', box); link.forEach(l => { const u = new URL(l.getAttribute('href'), location.href); u.searchParams.set('montant', a); u.searchParams.set('duree', m); l.href = u.pathname + u.search + u.hash; });
    };
    // Deux listes « Activité » (ordinateur, téléphone) : la valeur choisie dans l'une passe à l'autre
    box.addEventListener('change', e => { if (e.target.matches('[data-activite]')) $$('[data-activite]', box).forEach(x => { x.value = e.target.value; }); }, true);
    box.addEventListener('input', e => { if (e.target.name === 'amount') suivreMontant(e.target); render(); });
    box.addEventListener('change', e => { if (e.target.name === 'amount' && e.target.type !== 'range' && e.target.type !== 'radio' && e.target.tagName === 'INPUT') bornerMontant(e.target); render(); });
    box.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.name === 'amount' && ['text', 'number'].includes(e.target.type)) { e.preventDefault(); bornerMontant(e.target); render(); } });
    box.addEventListener('click', e => { const b = e.target.closest('[data-pick]'); if (!b) return; const f = $(`[name="${b.dataset.pick}"]`, box); if (f) { f.value = f.type === 'text' ? fmt(+b.dataset.value) : b.dataset.value; if (b.dataset.pick === 'amount') suivreMontant(f); render(); } });
    render();
  });

  /* ---------------- Simulateur d'épargne (EX 4.5.2) ---------------- */
  const initEpargne = () => $$('[data-sim="epargne"]').forEach(box => {
    const sel = $('[name="produit"]', box), listeDuree = $('[name="duree"]', box), info = $('[data-duree-info]', box);
    // Durées proposées selon les conditions de la formule (minimum, maximum) ; la durée choisie est gardée si elle est admise
    let formule = null;
    const majDurees = o => {
      if (!listeDuree || formule === o.value) return; formule = o.value;
      const fixe = +o.dataset.duree || 0, min = +o.dataset.min || 6, max = +o.dataset.max || 0, avant = +listeDuree.value;
      const choix = fixe ? [fixe] : [...new Set([min, 3, 6, 9, 12, 18, 24, 36, 48, 60, ...(max ? [max] : []), ...(min >= 36 ? [72, 84] : [])])].filter(n => n >= min && (!max || n <= max)).sort((a, b) => a - b);
      const garde = choix.includes(avant) ? avant : choix.reduce((a, b) => Math.abs(b - avant) < Math.abs(a - avant) ? b : a);
      listeDuree.innerHTML = choix.map(n => `<option value="${n}"${n === garde ? ' selected' : ''}>${traduire(':n mois', { n })}</option>`).join('');
      if (info) info.textContent = fixe ? traduire('Durée de cette épargne : :n mois.', { n: fixe }) : max ? traduire('Durée de cette épargne : de :min à :max mois.', { min, max }) : o.dataset.min ? traduire('Durée de cette épargne : :n mois au moins.', { n: min }) : '';
      $$('[data-note-jusqua]', box).forEach(x => { x.hidden = o.dataset.jusqua === undefined; });
    };
    const borner = f => { const v = Math.max(0, chiffres(f.value)), max = +f.max || 200000000; avertir(f, v > max ? traduire('Montant maximum : :n FCFA.', { n: fmt(max) }) : ''); f.value = Math.min(v, max); };
    const render = () => {
      const o = sel.selectedOptions[0]; majDurees(o); const taux = +o.dataset.rate / 100, mode = o.dataset.mode, r = taux / 12;
      const plafond = n => { const f = $(`[name="${n}"]`, box); return f ? Math.min(Math.max(0, +f.value || 0), +f.max || 200000000) : 0; };
      const init = plafond('initial'), ver = mode === 'unique' ? 0 : plafond('versement');
      let n = +($('[name="duree"]', box) || {}).value || 12; if (o.dataset.duree) n = +o.dataset.duree;
      const dur = $('[name="duree"]', box); if (dur) { dur.disabled = !!o.dataset.duree; if (o.dataset.duree) dur.value = o.dataset.duree; }
      $$('[data-only="periodique"]', box).forEach(x => x.hidden = mode === 'unique');
      const cap = init * Math.pow(1 + r, n) + (r ? ver * (Math.pow(1 + r, n) - 1) / r : ver * n), dep = init + ver * n;
      const out = { capital: fmt(cap), depots: fmt(dep), interets: fmt(cap - dep), taux: (o.dataset.jusqua !== undefined ? traduire('jusqu’à') + ' ' : '') + traduire(':taux %', { taux: (taux * 100).toLocaleString(LOCALE) }), duree: n, produit: o.textContent, initial: fmt(init), versement: fmt(ver) };
      $$('[data-out]', box).forEach(x => { if (x.dataset.out in out) x.textContent = out[x.dataset.out]; });
      $$('input[type=range]', box).forEach(paintRange);
      box._simulation = { type: 'epargne', produit: sel.value, produitNom: o.textContent.split(' · ')[0], initial: init, versement: ver, duree: n, capital: cap }; majRappel(box);
      const bar = $('[data-bar-dep]', box), bi = $('[data-bar-int]', box); if (bar && bi && cap > 0) { bar.style.width = (dep / cap * 100) + '%'; bi.style.width = ((cap - dep) / cap * 100) + '%'; }
    };
    box.addEventListener('input', render); box.addEventListener('change', e => { if (e.target.matches('input[name="initial"], input[name="versement"]')) borner(e.target); render(); }); render();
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
  // Leaflet (cdnjs) : chargé une seule fois, quand une carte approche de l'écran
  let leaflet = null;
  const chargerLeaflet = () => leaflet ||= new Promise((ok, ko) => {
    if (window.L) return ok();
    const base = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.';
    const css = Object.assign(document.createElement('link'), { rel: 'stylesheet', href: base + 'css' });
    const js = Object.assign(document.createElement('script'), { src: base + 'js' });
    // La feuille d'abord : sans elle, la carte serait mal mesurée
    const suite = () => document.head.append(js);
    css.onload = suite; css.onerror = suite; js.onload = () => ok(); js.onerror = ko;
    document.head.append(css);
  });
  const aLApproche = (el, fn) => {
    if (!('IntersectionObserver' in window)) return fn();
    new IntersectionObserver((e, o) => { if (e.some(x => x.isIntersecting)) { o.disconnect(); fn(); } }, { rootMargin: '500px' }).observe(el);
  };
  const initAgences = () => $$('[data-agences]').forEach(root => {
    const A = D.agences || [], C = D.contact || {}; const S = { city: 'all', q: '', sel: (A.find(a => a.siege) || A[0] || {}).id, dist: {} };
    const listEl = $('[data-ag-list]', root), cityEl = $('[data-ag-cities]', root), cardEl = $('[data-ag-card]', root), mapEl = $('[data-ag-map]', root), search = $('[data-ag-search]', root), countEl = $('[data-ag-count]', root);
    const tpl = root.dataset.item || 'row';
    // Page Agences (maquette définitive) : villes en pastilles dans le bandeau de la page, hors de la section de la carte ;
    // bouton « Agence la plus proche » du bandeau ; ville de départ par ?ville=
    const bandeau = tpl === 'row' ? $$('[data-ag-villes-bandeau]') : [];
    if (tpl === 'row') { const v0 = new URLSearchParams(location.search).get('ville'); if (v0 && (D.villes || []).includes(v0)) S.city = v0; }
    let map, markers = {};
    const tel = a => a.telephone ? 'tel:' + a.telephone.replace(/\s/g, '') : C.tel_href;
    const dirs = a => `https://www.google.com/maps/dir/?api=1&destination=${a.lat},${a.lng}`;
    const shown = () => A.filter(a => (S.city === 'all' || a.ville === S.city) && (!S.q || norm(a.nom + ' ' + a.ville + ' ' + a.adresse).includes(norm(S.q))));
    const card = a => `<p class="text-[11px] font-semibold uppercase tracking-[.14em] text-brand">${esc(a.ville)}</p>
      <h3 class="mt-1 text-[18px] font-semibold text-ink">${esc(traduire('Agence :nom', { nom: a.nom }))}${a.siege ? ` <span class="ml-1 rounded-full bg-brand px-2 py-0.5 align-middle text-[10px] font-semibold text-white">${traduire('Siège')}</span>` : ''}</h3>
      <ul class="mt-3 space-y-2 text-[13px] text-muted">
        <li class="flex gap-2"><i class="ico mt-0.5 text-brand" data-icon="map-pin"></i>${esc(a.adresse)}</li>
        <li class="flex gap-2"><i class="ico mt-0.5 text-brand" data-icon="clock"></i>${esc(C.horaires || '')}</li>
        <li class="flex gap-2"><i class="ico mt-0.5 text-brand" data-icon="phone"></i><a class="hover:text-brand" href="${a.telephone ? 'tel:' + a.telephone.replace(/\s/g, '') : C.tel_href}">${esc(a.telephone || C.tel || '')}</a></li>
        ${S.dist[a.id] ? `<li class="flex gap-2 font-medium text-brand"><i class="ico mt-0.5" data-icon="navigation"></i>${traduire('À environ :km km de vous', { km: S.dist[a.id].toFixed(1) })}</li>` : ''}
      </ul>
      <div class="mt-4 flex flex-wrap gap-2">
        <a href="${dirs(a)}" target="_blank" rel="noopener" class="inline-flex min-h-[40px] items-center gap-1.5 rounded-full bg-brand px-4 text-[12px] font-semibold text-white hover:bg-brand-deep"><i class="ico" data-icon="navigation"></i>${traduire('Itinéraire')}</a>
        <a href="${a.telephone ? 'tel:' + a.telephone.replace(/\s/g, '') : C.tel_href}" class="inline-flex min-h-[40px] items-center gap-1.5 rounded-full bg-mint-soft px-4 text-[12px] font-semibold text-brand hover:bg-mint hover:text-white"><i class="ico" data-icon="phone"></i>${traduire('Appeler')}</a>
      </div>
      ${a.gps_verifie === false ? `<p class="mt-3 text-[11px] text-muted">${traduire('Position approximative sur la carte : appelez l’agence avant de vous déplacer.')}</p>` : ''}`;
    // Agence choisie : numéro, « Appeler » et « Itinéraire » sous son nom (sur téléphone, la carte est plus bas)
    const contacter = (a, sombre) => `<div data-ag-contact="${a.id}" class="${sombre ? 'w-full text-white/85' : 'px-4 pb-1 pt-3 text-muted'} text-[13px]"><p>${sombre ? esc(a.adresse) + '<br>' : ''}${esc(C.horaires || '')} · <span class="whitespace-nowrap font-semibold ${sombre ? 'text-white' : 'text-ink'}">${esc(a.telephone || C.tel || '')}</span></p><p class="mt-2 flex flex-wrap gap-2"><a href="${tel(a)}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full px-4 text-[13px] font-semibold ${sombre ? 'bg-mint text-brand-deep' : 'bg-brand text-white'}"><i class="ico" data-icon="phone"></i>${traduire('Appeler')}</a><a href="${dirs(a)}" target="_blank" rel="noopener" class="inline-flex min-h-[44px] items-center gap-2 rounded-full px-4 text-[13px] font-semibold ${sombre ? 'bg-white/10 text-white' : 'bg-mint-soft text-brand'}"><i class="ico" data-icon="navigation"></i>${traduire('Itinéraire')}</a></p></div>`;
    const item = a => {
      const on = a.id === S.sel;
      if (tpl === 'tile') return `<button type="button" data-ag="${a.id}" class="group w-full rounded-2xl p-4 text-left transition ${on ? 'bg-brand text-white shadow-pop' : 'bg-white text-ink shadow-card hover:-translate-y-0.5'}"><span class="block text-[11px] ${on ? 'text-mint' : 'text-muted'}">${esc(a.ville)}</span><span class="mt-1 block text-[15px] font-semibold">${esc(a.nom)}${a.siege ? ' · ' + traduire('Siège') : ''}</span>${S.dist[a.id] ? `<span class="mt-1 block text-[11px] ${on ? 'text-mint-soft' : 'text-brand'}">${S.dist[a.id].toFixed(1)} km</span>` : ''}</button>`;
      return `<button type="button" data-ag="${a.id}" class="flex w-full items-start justify-between gap-3 rounded-2xl border p-4 text-left transition ${on ? 'border-brand bg-mint-soft' : 'border-black/[.07] bg-white hover:border-brand/40'}"><span><span class="block text-[15px] font-semibold text-ink">${esc(traduire('Agence :nom', { nom: a.nom }))}</span><span class="mt-0.5 block text-[12px] text-muted">${esc(a.ville)} · ${esc(a.adresse)}</span></span><span class="flex shrink-0 flex-col items-end gap-1">${a.siege ? `<span class="rounded-full bg-brand px-2 py-0.5 text-[10px] font-semibold text-white">${traduire('Siège')}</span>` : ''}${S.dist[a.id] ? `<span class="text-[11px] font-medium text-brand">${S.dist[a.id].toFixed(1)} km</span>` : ''}</span></button>${on && S.picked ? contacter(a, false) : ''}`;
    };
    // Présentation « ville » (accueil, maquette définitive) : une ligne par ville, ouverte = ses agences
    const villes = () => (D.villes || []).map(v => {
      const ags = shown().filter(a => a.ville === v); if (!ags.length) return '';
      const open = S.city === v, noms = ags.map(a => esc(a.nom) + (a.siege ? ' (' + traduire('siège') + ')' : '')).join(', ');
      return `<div class="border-b border-white/15"><button type="button" data-ag-ville="${esc(v)}" aria-expanded="${open}" class="flex w-full items-center justify-between gap-4 py-4 text-left"><span><span class="block text-[17px] font-semibold text-white">${esc(v)}</span><span class="mt-1 block text-[13px] leading-snug text-white/75">${ags.length > 1 ? traduire(':n agences', { n: ags.length }) : traduire('1 agence')}${ags.length > 1 || open ? ' · ' + noms : ''}</span></span><i class="ico shrink-0 text-[18px] text-mint transition-transform ${open ? 'rotate-180' : ''}" data-icon="chevron-down"></i></button>${open ? `<div class="flex flex-wrap gap-2 pb-4">${ags.map(a => `<button type="button" data-ag="${a.id}" aria-pressed="${a.id === S.sel}" class="min-h-[40px] rounded-full px-4 text-[13px] font-semibold transition ${a.id === S.sel ? 'bg-mint text-brand-deep' : 'bg-white/10 text-white hover:bg-white/20'}">${esc(a.nom)}</button>`).join('')}${ags.filter(a => a.id === S.sel).map(a => contacter(a, true)).join('')}</div>` : ''}</div>`;
    }).join('');
    const render = (fly = true) => {
      const list = shown();
      if (list.length && !list.some(a => a.id === S.sel)) S.sel = list[0].id;
      const sel = A.find(a => a.id === S.sel);
      bandeau.forEach(el => { const picto = el.dataset.picto || ''; el.innerHTML = ['all', ...(D.villes || [])].map(c => { const on = c === S.city, n = c === 'all' ? A.length : A.filter(a => a.ville === c).length; return `<button type="button" data-ville-bandeau="${esc(c)}" aria-pressed="${on}" class="inline-flex min-h-[38px] shrink-0 items-center gap-2 rounded-full py-1 pl-1 pr-3.5 text-[14px] font-semibold shadow-card transition hover:-translate-y-0.5 md:pr-3 ${on ? 'bg-brand text-white' : 'bg-white text-ink'}">${picto ? `<img src="${esc(picto)}" alt="" class="h-[30px] w-[30px] rounded-full bg-white object-contain p-0.5">` : ''}${c === 'all' ? traduire('Toutes') : esc(c)} <span class="opacity-70">(${n})</span></button>`; }).join(''); });
      if (cityEl) cityEl.innerHTML = ['all', ...(D.villes || [])].map(c => { const on = c === S.city, n = c === 'all' ? A.length : A.filter(a => a.ville === c).length; return `<button type="button" data-city="${esc(c)}" aria-pressed="${on}" class="min-h-[40px] rounded-full px-4 text-[13px] font-medium transition ${on ? 'bg-brand text-white' : 'bg-mint-soft text-brand hover:bg-mint/40'}">${c === 'all' ? traduire('Toutes') : esc(c)} <span class="opacity-70">(${n})</span></button>`; }).join('');
      if (listEl && tpl === 'ville') listEl.innerHTML = list.length ? villes() : `<p class="py-4 text-[14px] text-white/80">${traduire('Aucune agence ne correspond à votre recherche.')}</p>`;
      else if (listEl) listEl.innerHTML = list.length ? list.map(item).join('') : `<p class="rounded-2xl bg-cream p-5 text-[14px]">${traduire('Aucune agence ne correspond à votre recherche.')}</p>`;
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
      const v = e.target.closest('[data-ag-ville]'); if (v) { S.city = S.city === v.dataset.agVille ? 'all' : v.dataset.agVille; S.picked = false; render(); }
      const a = e.target.closest('[data-ag]'); if (a) { S.sel = a.dataset.ag; S.picked = true; render(); const m = markers[S.sel]; if (m && map) m.openPopup(); }
      const n = e.target.closest('[data-ag-near]'); if (n) {
        const status = $('[data-ag-status]', root);
        const dire = t => { if (status) status.textContent = t; };
        // Le navigateur ne donne la position qu'à un site sécurisé (https) : sur acep.bf, toujours le cas
        if (!window.isSecureContext) { dire(traduire('La localisation ne fonctionne que sur le site sécurisé (adresse en https). Choisissez votre ville ci-dessous.')); return; }
        if (!navigator.geolocation) { dire(traduire('La géolocalisation n’est pas disponible sur cet appareil. Choisissez votre ville ci-dessous.')); return; }
        status && (status.textContent = traduire('Recherche de votre position…'));
        navigator.geolocation.getCurrentPosition(p => {
          A.forEach(a => S.dist[a.id] = hav(p.coords.latitude, p.coords.longitude, a.lat, a.lng));
          A.sort((x, y) => S.dist[x.id] - S.dist[y.id]); S.city = 'all'; S.sel = A[0].id; S.picked = true;
          dire(traduire('Agence la plus proche : :nom (≈ :km km).', { nom: A[0].nom, km: S.dist[A[0].id].toLocaleString(LOCALE, { maximumFractionDigits: 1 }) })); render();
        }, erreur => dire({
          1: traduire('Vous n’avez pas autorisé l’accès à votre position. Pour l’autoriser : touchez l’icône à gauche de l’adresse du site, puis « Position » ; ou choisissez simplement votre ville ci-dessous.'),
          3: traduire('Votre position met trop de temps à arriver. Réessayez à l’extérieur ou avec le GPS activé, ou choisissez votre ville ci-dessous.'),
        }[erreur.code] || traduire('Votre position n’a pas pu être trouvée (GPS ou réseau). Activez la localisation de l’appareil, ou choisissez votre ville ci-dessous.')), { timeout: 10000, maximumAge: 300000 });
      }
    });
    search && search.addEventListener('input', () => { S.q = search.value; render(); });
    const versCarte = () => { if (root.getBoundingClientRect().top > innerHeight * .6) root.scrollIntoView({ behavior: 'smooth', block: 'start' }); };
    bandeau.forEach(el => el.addEventListener('click', e => { const b = e.target.closest('[data-ville-bandeau]'); if (!b) return; S.city = b.dataset.villeBandeau; S.picked = false; render(); versCarte(); }));
    if (tpl === 'row') $$('[data-ag-proche]').forEach(b => b.addEventListener('click', () => { const n = $('[data-ag-near]', root); n && n.click(); versCarte(); }));
    function epingle(active) { return L.divIcon({ className: '', html: `<div class="acep-pin ${active ? 'on' : ''}"></div>`, iconSize: [28, 28], iconAnchor: [14, 14] }); }
    const creerCarte = () => {
      if (window.L) {
        map = L.map(mapEl, { scrollWheelZoom: false, zoomControl: true }).setView([12.37, -1.52], 7);
        // Fonds de carte (étape 6b) : OpenStreetMap par défaut (noms des quartiers et des lieux), puis Plan, Topographique
        // et Satellite d'Esri, sans clé d'API ; si OpenStreetMap ne livre aucune tuile, bascule sur le Plan
        const esri = (service, nom) => L.tileLayer(`https://server.arcgisonline.com/ArcGIS/rest/services/${service}/MapServer/tile/{z}/{y}/{x}`,
          { maxZoom: 18, attribution: `${nom} &copy; Esri` });
        const osm = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' });
        const plan = esri('World_Street_Map', traduire('Plan'));
        const fonds = {
          OpenStreetMap: osm,
          [traduire('Plan')]: plan,
          [traduire('Topographique')]: esri('World_Topo_Map', traduire('Topographie')),
          [traduire('Satellite')]: esri('World_Imagery', traduire('Imagerie')),
        };
        osm.addTo(map);
        let tuileOsm = false, erreursOsm = 0;
        osm.on('tileload', () => { tuileOsm = true; });
        osm.on('tileerror', () => {
          if (!tuileOsm && ++erreursOsm >= 4 && map.hasLayer(osm)) { map.removeLayer(osm); plan.addTo(map); }
        });
        const choixFond = L.control.layers(fonds, null, { position: 'topright' }).addTo(map);
        const bouton = choixFond.getContainer().querySelector('.leaflet-control-layers-toggle');
        if (bouton) { bouton.title = traduire('Fond de carte'); bouton.setAttribute('aria-label', traduire('Choisir le fond de carte')); }
        mapEl.dataset.fonds = Object.keys(fonds).join(',');
        map._fondsAcep = fonds;
        // Épingle ACEP dès la création : l'icône par défaut de Leaflet cherchait parfois ses images à la racine du site
        // (/marker-icon.png, 404) quand la feuille de Leaflet n'était pas encore appliquée (constaté le 09/12/2026)
        A.forEach(a => { markers[a.id] = L.marker([a.lat, a.lng], { icon: epingle(false), title: traduire('Agence :nom', { nom: a.nom }), keyboard: true }).bindPopup(`<div class="acep-bulle"><p class="text-[15px] font-semibold text-ink">${esc(traduire('Agence :nom', { nom: a.nom }))}${a.siege ? ' · ' + traduire('Siège') : ''}</p><p class="mt-1 text-[12px] text-muted">${esc(a.adresse)}</p>${C.statut ? `<p class="mt-2 inline-block rounded-full bg-mint-soft px-2.5 py-1 text-[11px] font-medium text-brand">${esc(C.statut)}</p>` : ''}<p class="mt-3 flex gap-2"><a href="${dirs(a)}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-full bg-brand px-3.5 py-2 text-[12px] font-semibold !text-white">${traduire('Itinéraire')}</a><a href="${a.telephone ? 'tel:' + a.telephone.replace(/\s/g, '') : C.tel_href}" class="inline-flex items-center gap-1.5 rounded-full bg-mint-soft px-3.5 py-2 text-[12px] font-semibold !text-brand">${traduire('Appeler')}</a></p></div>`).on('click', () => { S.sel = a.id; S.picked = true; render(false); }); });
      } else mapEl.innerHTML = `<div class="grid h-full place-items-center p-6 text-center text-[13px] text-muted">${traduire('Carte interactive indisponible hors connexion.')}</div>`;
    };
    // La carte occupe toute la hauteur du panneau voisin, qui grandit une fois la liste des villes affichée (et à chaque
    // ville ouverte) : sans nouvelle mesure, Leaflet garde sa première taille et laisse des bandes grises sans tuiles
    const suivreTaille = () => {
      if (!map || !window.ResizeObserver) return;
      let taille = '';
      new ResizeObserver(() => {
        const t = mapEl.clientWidth + 'x' + mapEl.clientHeight; if (t === taille) return; taille = t;
        map.invalidateSize({ pan: false });
        const list = shown(); if (S.city === 'all' && !S.picked && list.length) map.fitBounds(L.latLngBounds(list.map(a => [a.lat, a.lng])), { padding: [40, 40] });
      }).observe(mapEl);
    };
    render();
    if (mapEl) aLApproche(mapEl, () => chargerLeaflet().catch(() => {}).then(() => { creerCarte(); render(); suivreTaille(); }));
  });

  /* ---------------- Suivi d'une réclamation (EX 4.7.1 / 4.7.2) ---------------- */
  // Numéro et téléphone donnés au dépôt ; le serveur ne renvoie que les étapes et messages visibles du client.
  const ETAT_ETAPE = { fait: 'bg-brand text-white', en_cours: 'bg-mint text-brand-deep', a_venir: 'bg-white text-muted' };
  const initTrack = () => $$('form[data-track]').forEach(f => f.addEventListener('submit', async e => {
    e.preventDefault();
    const num = f.elements.numero, tel = f.elements.telephone, out = $('[data-track-result]', f.parentElement), v = num.value.trim().toUpperCase();
    let erreur = false;
    if (!/^(ACEP|CRE|CPT|REC|CT)-\d{4}-\d{6}$/.test(v)) { setErr(num, traduire('Numéro attendu au format CRE-2026-000123.')); erreur = true; } else setErr(num, '');
    if (!telephoneValide(tel.value.trim())) { setErr(tel, traduire('Saisissez le téléphone donné lors de votre demande.')); erreur = true; } else setErr(tel, '');
    if (erreur) { out.hidden = true; (num.getAttribute('aria-invalid') ? num : tel).focus(); return; }
    try {
      const rep = await fetch(f.action, { method: 'POST', body: new FormData(f), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
      const d = await rep.json().catch(() => ({}));
      if (d.trouve) {
        out.innerHTML = `<p class="text-[13px] text-muted">${traduire('Dossier')} <strong class="text-ink" data-track-ref>${esc(d.numero)}</strong> · <span data-track-type>${esc(d.type)}</span></p>
          <p class="mt-1 text-[15px] font-semibold text-ink" data-track-statut>${esc(d.statut)}</p>
          <ol data-track-etapes class="mt-4 grid grid-cols-4 gap-2 text-center text-[11px] font-semibold">${d.etapes.map(x => `<li class="flex flex-col items-center gap-1.5"><span class="grid h-11 w-11 place-items-center rounded-full text-[18px] ${ETAT_ETAPE[x.etat]}"><i class="ico " data-icon="${esc(x.icone)}"></i></span>${esc(x.libelle)}</li>`).join('')}</ol>
          ${d.messages.map(m => `<p class="mt-3 rounded-2xl bg-white p-3 text-[13px]"><span class="block text-[11px] text-muted">${esc(m.date)}</span>${esc(m.texte)}</p>`).join('')}`;
      } else out.innerHTML = `<p class="text-[13px] font-medium text-[#B42318]" data-track-message>${esc(d.message || (rep.status === 429 ? traduire('Trop de recherches : réessayez dans une minute.') : traduire('La recherche n’a pas abouti. Réessayez dans un instant.')))}</p>`;
    } catch (err) {
      out.innerHTML = `<p class="text-[13px] font-medium text-[#B42318]" data-track-message>${traduire('Connexion impossible : vérifiez votre accès à Internet puis réessayez.')}</p>`;
    }
    out.hidden = false; renderIcons(out);
  }));

  /* ---------------- Assistant (EX 4.10.2) : réponses de la FAQ données par le serveur (questions enregistrées sans
     donnée personnelle, avis du visiteur), puis orientation ; recherche locale dans la FAQ si le serveur ne répond pas ---------------- */
  const initChat = () => {
    const btn = $('#chatBtn'), panel = $('#chatPanel'); if (!btn || !panel) return;
    const log = $('#chatLog', panel), form = $('#chatForm', panel), input = $('#chatIn', form);
    const say = (html, who = 'bot') => { const d = document.createElement('div'); d.className = who === 'bot' ? 'max-w-[85%] rounded-2xl rounded-tl-sm bg-mint-soft px-3.5 py-2.5 text-[13px] text-ink' : 'ml-auto max-w-[85%] rounded-2xl rounded-tr-sm bg-brand px-3.5 py-2.5 text-[13px] text-white'; d.innerHTML = html; log.appendChild(d); log.scrollTop = log.scrollHeight; return d; };
    // Sujets proposés : le libellé est envoyé comme une question
    const SUG = ['Conditions du crédit', 'Ouvrir un compte', 'Taux d’épargne', 'Horaires', 'Réclamation'].map(l => traduire(l));
    const L_ = D.liens || {};
    const puce = 'rounded-full border border-brand/30 bg-white px-2.5 py-1 text-left text-[11px] font-medium text-brand hover:bg-brand hover:text-white';
    const chips = liste => `<div class="mt-2 flex flex-wrap gap-1.5">${liste.map(l => `<button type="button" data-q="${esc(l)}" class="${puce}">${esc(l)}</button>`).join('')}</div>`;
    const conseiller = () => `<div class="mt-2 flex flex-wrap gap-1.5"><button type="button" data-callback="" class="rounded-full bg-brand px-3 py-1 text-[11px] font-semibold text-white">${traduire('Être rappelé')}</button><a class="rounded-full bg-white px-3 py-1 text-[11px] font-semibold text-brand" href="${esc((D.contact || {}).wa_href || '#')}" target="_blank" rel="noopener">WhatsApp</a><a class="rounded-full bg-white px-3 py-1 text-[11px] font-semibold text-brand" href="${esc(L_.contact || '/contact#contact')}">${traduire('Formulaire de contact')}</a></div>`;
    const sansReponse = () => say(traduire('Je n’ai pas trouvé de réponse précise. Un conseiller peut vous aider :') + conseiller());
    const afficher = r => {
      if (!r.trouve) { sansReponse(); return; }
      let html = `<strong>${esc(r.question)}</strong><br>${esc(r.reponse).replace(/\n/g, '<br>')}<br><a class="mt-1 inline-block font-semibold text-brand underline" href="${esc(L_.faq || '/faq')}">${traduire('Voir toute la FAQ')}</a>`;
      if (r.proches && r.proches.length) html += `<p class="mt-2 text-[12px] text-muted">${traduire('Questions proches :')}</p>` + chips(r.proches);
      if (r.jeton) html += `<div class="mt-2 flex items-center gap-1.5 text-[12px] text-muted" data-avis="${esc(r.jeton)}">${traduire('Cette réponse vous aide ?')}<button type="button" data-utile="1" class="${puce}">${traduire('Oui')}</button><button type="button" data-utile="0" class="${puce}">${traduire('Non')}</button></div>`;
      say(html);
    };
    // Secours sans serveur : même comparaison qu’avant (mots trouvés dans la question ×2, dans la réponse ×1)
    const local = q => {
      const words = norm(q).split(/[^a-z0-9]+/).filter(w => w.length > 2);
      let best = null, score = 0;
      (D.faq || []).forEach(([, qq, a]) => { const tq = norm(qq), ta = norm(a); const s = words.reduce((n, w) => n + (tq.includes(w) ? 2 : ta.includes(w) ? 1 : 0), 0); if (s > score) { score = s; best = [qq, a]; } });
      return best && score >= 2 ? { trouve: true, question: best[0], reponse: best[1] } : { trouve: false };
    };
    const jetonCsrf = () => ($('input[name="_token"]', form) || {}).value || '';
    const envoyerJson = (adresse, donnees) => fetch(adresse, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': jetonCsrf(), 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(donnees) })
      .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); });
    const answer = q => {
      const attente = say('<span class="text-muted">…</span>');
      const fin = r => { attente.remove(); afficher(r); };
      if (!L_.assistant) { fin(local(q)); return; }
      envoyerJson(L_.assistant, { question: q, page: location.pathname }).then(fin).catch(() => fin(local(q)));
    };
    let started = false;
    const open = o => { panel.hidden = !o; btn.setAttribute('aria-expanded', o); if (o && !started) { started = true; say(traduire('Bonjour 👋 Je suis l’assistant ACEP. Posez votre question ou choisissez un sujet :') + chips(SUG)); } if (o) input.focus(); };
    btn.addEventListener('click', () => open(panel.hidden)); const fermerChat = () => { open(false); btn.focus(); }; $('#chatClose', panel).addEventListener('click', fermerChat);
    panel.addEventListener('keydown', e => { if (e.key === 'Escape') fermerChat(); });
    panel.addEventListener('click', e => {
      const c = e.target.closest('[data-q]'); if (c) { say(esc(c.dataset.q), 'me'); answer(c.dataset.q); return; }
      const u = e.target.closest('[data-utile]');
      if (u) {
        const boite = u.closest('[data-avis]'), utile = u.dataset.utile === '1';
        if (L_.assistantAvis) envoyerJson(L_.assistantAvis, { jeton: boite.dataset.avis, utile }).catch(() => {});
        boite.innerHTML = utile ? esc(traduire('Merci pour votre avis.')) : esc(traduire('Merci. Un conseiller peut vous aider :')) + conseiller();
        log.scrollTop = log.scrollHeight;
      }
    });
    form.addEventListener('submit', e => { e.preventDefault(); const v = input.value.trim(); if (!v) return; say(esc(v), 'me'); input.value = ''; answer(v); });
  };


  /* ---------------- Tiroir « Être rappelé » (modale latérale sur ordinateur, panneau bas sur mobile) ---------------- */
  const initCallback = () => {
    const box = $('#cb'); if (!box) return;
    const panel = $('.cb-panel', box); let last = null;
    const open = act => {
      const menu = $('#mobileMenu'); if (menu && !menu.hidden) $('#menuBtn').click(); // le menu ne reste pas ouvert derrière le tiroir
      panneauOuvert(close); last = menu && menu.contains(document.activeElement) ? $('#menuBtn') : document.activeElement; box.hidden = false; box.removeAttribute('aria-hidden');
      requestAnimationFrame(() => box.dataset.open = 'true'); document.body.style.overflow = 'hidden';
      if (act) { const r = $(`input[name="activite"][value="${act}"]`, box); if (r) r.checked = true; }
      setTimeout(() => { const f = $('form:not([hidden]) input:not([type=radio]):not([tabindex="-1"])', box) || $('[data-success]:not([hidden])', box); f && f.focus(); }, 60);
    };
    const close = () => { panneauFerme(close); box.dataset.open = 'false'; document.body.style.overflow = ''; setTimeout(() => { box.hidden = true; box.setAttribute('aria-hidden', 'true'); }, 220); last && last.focus && last.focus(); };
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

  /* ---------------- Demande : personne physique ou morale (pièces à fournir de l'une ou de l'autre) ---------------- */
  const initTypePersonne = () => $$('input[name="type_personne"]').forEach(r => r.addEventListener('change', () => {
    const morale = r.value === 'morale';
    $('[data-pm]', r.form)?.toggleAttribute('hidden', !morale);
    $('[data-pp]', r.form)?.toggleAttribute('hidden', morale);
  }));

  /* ---------------- Vidéo (bloc de l'éditeur) : lecteur YouTube ou Vimeo chargé au clic seulement ---------------- */
  const initVideos = () => $$('[data-video]').forEach(v => $('button', v)?.addEventListener('click', () => {
    const f = document.createElement('iframe');
    f.src = v.dataset.video; f.title = v.dataset.videoTitre || traduire('Vidéo');
    f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen'; f.allowFullscreen = true;
    f.className = 'absolute inset-0 h-full w-full border-0';
    v.replaceChildren(f); f.focus();
  }, { once: true }));

  /* ---------------- Animations d'entrée (classes st-anim-* posées dans l'éditeur, app.css) ---------------- */
  const initAnimations = () => {
    const els = $$('.st-anim-fondu, .st-anim-haut, .st-anim-gauche, .st-anim-droite, .st-anim-zoom');
    if (!els.length || !('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const obs = new IntersectionObserver((entrees) => entrees.forEach((e) => {
      if (e.isIntersecting) { e.target.classList.add('st-anim-vu'); obs.unobserve(e.target); }
    }), { threshold: 0.15, rootMargin: '0px 0px -5% 0px' });
    // Déjà à l'écran au chargement : montré aussitôt par le premier passage de l'observateur
    document.documentElement.classList.add('anim-pret');
    els.forEach((el) => obs.observe(el));
  };

  /* ---------------- Carrousels de photos (bloc de l'éditeur [data-carrousel]) : défilement au doigt (CSS
     scroll-snap), flèches ajoutées ici, masquées s'il n'y a rien à faire défiler ---------------- */
  const initCarrousels = () => $$('[data-carrousel]').forEach((c) => {
    const barre = document.createElement('div');
    barre.className = 'mt-2 flex justify-end gap-2';
    const fleche = (sens, libelle, icone) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'grid h-11 w-11 place-items-center rounded-full border border-black/10 bg-white text-[18px] text-brand transition hover:bg-brand hover:text-white disabled:opacity-40';
      b.setAttribute('aria-label', libelle);
      b.innerHTML = `<i class="ico" data-icon="${icone}"></i>`;
      b.addEventListener('click', () => c.scrollBy({ left: sens * c.clientWidth * 0.8, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }));
      return b;
    };
    const avant = fleche(-1, traduire('Photo précédente'), 'arrow-left');
    const apres = fleche(1, traduire('Photo suivante'), 'arrow-right');
    barre.append(avant, apres);
    c.after(barre);
    const maj = () => {
      barre.hidden = c.scrollWidth <= c.clientWidth + 4;
      avant.disabled = c.scrollLeft <= 2;
      apres.disabled = c.scrollLeft + c.clientWidth >= c.scrollWidth - 2;
    };
    c.addEventListener('scroll', maj, { passive: true });
    addEventListener('resize', maj);
    $$('img', c).forEach((i) => i.addEventListener('load', maj));
    maj();
  });

  /* ---------------- Compteurs animés (bloc « Compteur » de l'éditeur) : le chiffre final est écrit dans la page
     (lu sans JavaScript) ; il défile depuis 0 quand il arrive à l'écran, sauf si le visiteur réduit les animations ---------------- */
  const initCompteurs = () => {
    const els = $$('[data-compteur-valeur]').filter((el) => !Number.isNaN(parseFloat(el.dataset.compteurValeur)));
    if (!els.length || !('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const ecrire = (el, n) => { el.textContent = Math.round(n).toLocaleString(LOCALE); };
    const obs = new IntersectionObserver((entrees) => entrees.forEach((e) => {
      if (!e.isIntersecting) return;
      obs.unobserve(e.target);
      const fin = parseFloat(e.target.dataset.compteurValeur);
      const debut = performance.now();
      const pas = (t) => { const p = Math.min(1, (t - debut) / 1400); ecrire(e.target, fin * (1 - Math.pow(1 - p, 3))); if (p < 1) requestAnimationFrame(pas); };
      requestAnimationFrame(pas);
    }), { threshold: 0.4 });
    els.forEach((el) => obs.observe(el));
  };

  /* ---------------- « Copier le lien » du bloc « Partager la page » ---------------- */
  const initPartage = () => $$('[data-copier-lien]').forEach((b) => b.addEventListener('click', async () => {
    const etat = b.closest('[data-partage]')?.querySelector('[data-partage-etat]');
    // navigator.clipboard n'existe qu'en HTTPS : sinon, copie par une zone de texte temporaire, et en dernier recours la fenêtre du navigateur
    const ancienne = () => {
      const zone = Object.assign(document.createElement('textarea'), { value: b.dataset.copierLien, readOnly: true });
      zone.style.cssText = 'position:fixed;opacity:0;top:0;left:0';
      document.body.appendChild(zone);
      zone.select();
      const ok = document.execCommand('copy');
      zone.remove();
      if (!ok) throw new Error('copie refusée');
    };
    try {
      if (navigator.clipboard?.writeText) await navigator.clipboard.writeText(b.dataset.copierLien); else ancienne();
      if (etat) etat.textContent = traduire('Lien copié');
    } catch { window.prompt(traduire('Copiez le lien de la page :'), b.dataset.copierLien); }
  }));

  /* ---------------- Images : repli si une image manque ---------------- */
  const initImgs = () => $$('img').forEach(i => i.addEventListener('error', () => { i.style.opacity = 0; }, { once: true }));

  // Pastilles « Mon activité » (page Crédit) : l'activité choisie passe au simulateur et aux boutons « Être rappelé »
  const initActivites = () => {
    const chips = $$('[data-choix-activite]'); if (!chips.length) return;
    chips.forEach(c => c.addEventListener('click', () => {
      chips.forEach(x => { const on = x === c; x.setAttribute('aria-pressed', on); ['bg-brand', 'text-white'].forEach(k => x.classList.toggle(k, on)); ['bg-white', 'text-ink'].forEach(k => x.classList.toggle(k, !on)); });
      const v = c.dataset.choixActivite;
      $$('[data-callback-activite]').forEach(b => { b.dataset.callback = v; });
      $$('[data-activite]').forEach(sel => { if (sel.value !== v) { sel.value = v; sel.dispatchEvent(new Event('change', { bubbles: true })); } });
    }));
  };
  // Simulateur en fenêtre (accueil) : les liens vers #simulateur l'ouvrent ; ✕, Échap ou un clic à côté le ferment.
  // « Être rappelé » dans la fenêtre la ferme d'abord : le tiroir de rappel, hors de la fenêtre, serait inerte sinon.
  const initFenetreSimulateur = () => {
    const d = $('dialog[data-modale-simulateur]'); if (!d || !d.showModal) return;
    const ouvrir = () => { if (!d.open) { d.showModal(); document.documentElement.style.overflow = 'hidden'; panneauOuvert(fermer); } };
    const fermer = () => d.close();
    d.addEventListener('close', () => { panneauFerme(fermer); document.documentElement.style.overflow = ''; });
    document.addEventListener('click', e => {
      const lien = e.target.closest('a[href="#simulateur"]');
      if (lien && !d.contains(lien)) { e.preventDefault(); ouvrir(); return; }
      const r = d.getBoundingClientRect(), aCote = e.target === d && (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom);
      if (d.open && (aCote || e.target.closest('[data-fermer-modale]') || (d.contains(e.target) && e.target.closest('[data-callback]')))) d.close();
    }, true);
    if (location.hash === '#simulateur') ouvrir();
  };
  /* ---------------- Clavier et lecteurs d'écran ---------------- */
  const initAcces = () => {
    // Sous-menus de l'en-tête : état annoncé, Échap referme et rend le focus au lien
    $$('.dd').forEach(li => {
      const lien = $('a', li), dire = o => lien.setAttribute('aria-expanded', o); dire(false);
      ['mouseenter', 'focusin'].forEach(t => li.addEventListener(t, () => dire(!li.classList.contains('dd-ferme'))));
      li.addEventListener('mouseleave', () => { li.classList.remove('dd-ferme'); dire(li.contains(document.activeElement)); });
      li.addEventListener('focusout', e => { if (!li.contains(e.relatedTarget)) { li.classList.remove('dd-ferme'); dire(false); } });
      li.addEventListener('keydown', e => { if (e.key === 'Escape') { li.classList.add('dd-ferme'); lien.focus(); dire(false); } });
    });
    // Liens qui ouvrent un nouvel onglet : dit aux lecteurs d'écran
    const note = ' ' + traduire('(nouvel onglet)');
    $$('a[target="_blank"]').forEach(a => { const l = a.getAttribute('aria-label'); if (l) a.setAttribute('aria-label', l + note); else a.append(Object.assign(document.createElement('span'), { className: 'sr-only', textContent: note })); });
  };
  const boot = () => { renderIcons(); initHeader(); initTabs(); initAcc(); initFilters(); initSteps(); initForms(); initEtapesFormulaire(); initPrefill(); initCredit(); initEpargne(); initAgences(); initTrack(); initChat(); initCallback(); initActivites(); initFenetreSimulateur(); initVideos(); initTypePersonne(); initAnimations(); initCarrousels(); initCompteurs(); initPartage(); initImgs(); initAcces(); renderIcons(); };
  document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', boot) : boot();
})();
