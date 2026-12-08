/* ACEP Burkina — JavaScript commun (vanilla, sans dépendance). Itération 2 : tiroir « Être rappelé », barre mobile.
   Modules activés par attributs data-* : icônes, en-tête, langue, onglets, accordéons, filtres, recherche,
   formulaires (validation, étapes, accusé de réception), simulateurs crédit/épargne, agences (carte Leaflet),
   suivi de réclamation, chatbot. Les données viennent de assets/data.js (source unique). */
(() => {
  'use strict';
  const D = window.ACEP_DATA || {};
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const fmt = n => Math.round(n).toLocaleString('fr-FR').replace(/ | /g, ' ');
  const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const norm = s => String(s).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

  /* ---------------- Icônes (Lucide, SVG inline) ---------------- */
  const P = {
    'arrow-right': '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>', 'arrow-left': '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
    'chevron-down': '<path d="m6 9 6 6 6-6"/>', 'chevron-right': '<path d="m9 18 6-6-6-6"/>',
    'clock': '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
    'phone': '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
    'map-pin': '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
    'map': '<polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/><line x1="9" x2="9" y1="3" y2="18"/><line x1="15" x2="15" y1="6" y2="21"/>',
    'message-circle': '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
    'message-square': '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
    'calculator': '<rect width="16" height="20" x="4" y="2" rx="2"/><line x1="8" x2="16" y1="6" y2="6"/><line x1="16" x2="16" y1="14" y2="18"/><path d="M16 10h.01"/><path d="M12 10h.01"/><path d="M8 10h.01"/><path d="M12 14h.01"/><path d="M8 14h.01"/><path d="M12 18h.01"/><path d="M8 18h.01"/>',
    'file-text': '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
    'search': '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>', 'navigation': '<polygon points="3 11 22 2 13 21 11 13 3 11"/>',
    'plus': '<path d="M5 12h14"/><path d="M12 5v14"/>', 'minus': '<path d="M5 12h14"/>',
    'menu': '<line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/>',
    'x': '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
    'quote': '<path d="M16 3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2 1 1 0 0 1 1 1v1a2 2 0 0 1-2 2 1 1 0 0 0-1 1v2a1 1 0 0 0 1 1 6 6 0 0 0 6-6V5a2 2 0 0 0-2-2z"/><path d="M5 3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2 1 1 0 0 1 1 1v1a2 2 0 0 1-2 2 1 1 0 0 0-1 1v2a1 1 0 0 0 1 1 6 6 0 0 0 6-6V5a2 2 0 0 0-2-2z"/>',
    'download': '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>',
    'upload': '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/>',
    'mail': '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
    'building': '<path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/>',
    'users': '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    'user': '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    'briefcase': '<rect width="20" height="14" x="2" y="7" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
    'wallet': '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
    'landmark': '<line x1="3" x2="21" y1="22" y2="22"/><line x1="6" x2="6" y1="18" y2="11"/><line x1="10" x2="10" y1="18" y2="11"/><line x1="14" x2="14" y1="18" y2="11"/><line x1="18" x2="18" y1="18" y2="11"/><polygon points="12 2 20 7 4 7"/>',
    'smartphone': '<rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><path d="M12 18h.01"/>',
    'shield-check': '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
    'graduation-cap': '<path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
    'home': '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
    'target': '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
    'pen-line': '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
    'check': '<path d="M20 6 9 17l-5-5"/>', 'check-circle': '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/>',
    'alert-circle': '<circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/>',
    'info': '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
    'send': '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
    'globe': '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
    'facebook': '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
    'linkedin': '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"/><rect width="4" height="12" x="2" y="9"/><circle cx="4" cy="4" r="2"/>',
    'calendar': '<rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/>',
    'bot': '<path d="M12 8V4H8"/><rect width="16" height="12" x="4" y="8" rx="2"/><path d="M2 14h2"/><path d="M20 14h2"/><path d="M15 13v2"/><path d="M9 13v2"/>',
    'list': '<line x1="8" x2="21" y1="6" y2="6"/><line x1="8" x2="21" y1="12" y2="12"/><line x1="8" x2="21" y1="18" y2="18"/><line x1="3" x2="3.01" y1="6" y2="6"/><line x1="3" x2="3.01" y1="12" y2="12"/><line x1="3" x2="3.01" y1="18" y2="18"/>',
    'trending-up': '<polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>',
    'store': '<path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/>',
    'wrench': '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
    'star': '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
    'file-search': '<path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M4.268 21a2 2 0 0 0 1.727 1H18a2 2 0 0 0 2-2V7l-5-5H6a2 2 0 0 0-2 2v3"/><path d="m9 18-1.5-1.5"/><circle cx="5" cy="14" r="3"/>',
    'phone-incoming': '<polyline points="16 2 16 8 22 8"/><line x1="22" x2="16" y1="2" y2="8"/><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
    'bell': '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
    'scissors': '<circle cx="6" cy="6" r="3"/><path d="M8.12 8.12 12 12"/><path d="M20 4 8.12 15.88"/><circle cx="6" cy="18" r="3"/><path d="M14.8 14.8 20 20"/>',
    'sprout': '<path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"/>',
    'utensils': '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>',
    'truck': '<path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/>',
    'id-card': '<path d="M16 10h2"/><path d="M16 14h2"/><path d="M6.17 15a3 3 0 0 1 5.66 0"/><circle cx="9" cy="11" r="2"/><rect x="2" y="5" width="20" height="14" rx="2"/>',
    'camera': '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/>',
    'receipt': '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8"/><path d="M8 11h8"/><path d="M8 15h5"/>',
    'scroll-text': '<path d="M15 12h-5"/><path d="M15 8h-5"/><path d="M19 17V5a2 2 0 0 0-2-2H4"/><path d="M8 21h12a2 2 0 0 0 2-2v-1a1 1 0 0 0-1-1H11a1 1 0 0 0-1 1v1a2 2 0 1 1-4 0V5a2 2 0 1 0-4 0v2a1 1 0 0 0 1 1h3"/>',
    'clipboard-list': '<rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4"/><path d="M12 16h4"/><path d="M8 11h.01"/><path d="M8 16h.01"/>',
    'shopping-bag': '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
    'hourglass': '<path d="M5 22h14"/><path d="M5 2h14"/><path d="M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22"/><path d="M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2"/>',
    'coins': '<circle cx="8" cy="8" r="6"/><path d="M18.09 10.37A6 6 0 1 1 10.34 18"/><path d="M7 6h1v4"/><path d="m16.71 13.88.7.71-2.82 2.82"/>',
  };
  const svg = n => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${P[n] || ''}</svg>`;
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
  const ref = p => `${p}-${new Date().getFullYear()}-${String(Math.floor(Math.random() * 1e6)).padStart(6, '0')}`;
  const initForms = () => $$('form[data-form]').forEach(form => {
    form.noValidate = true;
    form.addEventListener('input', e => { if (e.target.getAttribute('aria-invalid')) setErr(e.target, check(e.target)); });
    form.addEventListener('change', e => { if (e.target.type === 'file') { setErr(e.target, check(e.target)); const n = $(`[data-file-name="${e.target.name}"]`, form); if (n) n.textContent = e.target.files[0] ? e.target.files[0].name : 'Aucun fichier choisi'; } });
    form.addEventListener('submit', e => {
      e.preventDefault();
      if (!validate(form)) return;
      if (form.elements.site_web && form.elements.site_web.value) return; // anti-spam invisible (champ piège)
      // Production : envoi au back-office (Laravel), enregistrement horodaté, notification au service, e-mail d'accusé.
      const r = ref(form.dataset.refPrefix || 'ACEP');
      const ok = form.dataset.success ? $(form.dataset.success) : ($('[data-success]', form.parentElement) || $('[data-success]', form.closest('[data-panel]') || form.closest('section') || document));
      $$('[data-ref]', ok || document).forEach(n => n.textContent = r);
      $$('[data-echo]', ok || document).forEach(n => { const f = form.elements[n.dataset.echo]; n.textContent = f ? f.value : ''; });
      const when = $('[data-when]', ok || document); if (when) when.textContent = new Date().toLocaleString('fr-FR', { dateStyle: 'long', timeStyle: 'short' });
      form.hidden = true; if (ok) { ok.hidden = false; ok.setAttribute('tabindex', '-1'); ok.focus(); ok.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
      try { const k = 'acep-' + (form.dataset.refPrefix || 'form'); const list = JSON.parse(localStorage.getItem(k) || '[]'); list.push({ ref: r, date: Date.now() }); localStorage.setItem(k, JSON.stringify(list)); } catch (err) {}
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
        Object.entries(markers).forEach(([id, m]) => { const vis = list.some(a => a.id === id); vis ? m.addTo(map) : m.remove(); m.setIcon(L.divIcon({ className: '', html: `<div class="acep-pin ${id === S.sel ? 'on' : ''}"></div>`, iconSize: [28, 28], iconAnchor: [14, 14] })); });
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
    if (mapEl) {
      if (window.L) {
        map = L.map(mapEl, { scrollWheelZoom: false, zoomControl: true }).setView([12.37, -1.52], 7);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '&copy; OpenStreetMap' }).addTo(map);
        A.forEach(a => { markers[a.id] = L.marker([a.lat, a.lng], { title: 'Agence ' + a.nom, keyboard: true }).bindPopup(`<strong>Agence ${esc(a.nom)}</strong><br>${esc(a.ville)}<br><a href="${dirs(a)}" target="_blank" rel="noopener">Itinéraire</a>`).on('click', () => { S.sel = a.id; S.picked = true; render(false); }); });
      } else mapEl.innerHTML = '<div class="grid h-full place-items-center p-6 text-center text-[13px] text-muted">Carte interactive indisponible hors connexion.</div>';
    }
    render();
  });

  /* ---------------- Suivi d'une réclamation (EX 4.7.1 / 4.7.2) ---------------- */
  const initTrack = () => $$('form[data-track]').forEach(f => f.addEventListener('submit', e => {
    e.preventDefault(); const inp = $('input', f), out = $('[data-track-result]', f.parentElement), v = inp.value.trim().toUpperCase();
    if (!/^(ACEP|CRE|CPT|REC|CT)-\d{4}-\d{6}$/.test(v)) { setErr(inp, 'Numéro attendu au format ACEP-2026-123456 (reçu par SMS).'); out.hidden = true; return; }
    setErr(inp, ''); $('[data-track-ref]', out).textContent = v; out.hidden = false;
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
    if (q.get('demo') === 'confirmation') { // aperçu direct de l'écran de confirmation
      const f = $('#cb-drawer'), ok = $('#cb-drawer-ok'); f.hidden = true; ok.hidden = false;
      $$('[data-ref]', ok).forEach(n => n.textContent = ref('ACEP')); $$('[data-when]', ok).forEach(n => n.textContent = new Date().toLocaleString('fr-FR', { dateStyle: 'long', timeStyle: 'short' }));
      open();
    }
  };

  /* ---------------- Images : repli si une image manque ---------------- */
  const initImgs = () => $$('img').forEach(i => i.addEventListener('error', () => { i.style.opacity = 0; }, { once: true }));

  const boot = () => { renderIcons(); initHeader(); initLang(); initTabs(); initAcc(); initFilters(); initSteps(); initForms(); initPrefill(); initCredit(); initEpargne(); initAgences(); initTrack(); initChat(); initCallback(); initImgs(); renderIcons(); };
  document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', boot) : boot();
})();
