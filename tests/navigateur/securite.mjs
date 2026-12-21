// En-têtes de sécurité et CSP du site public dans un vrai navigateur : chaque page du plan du site (FR et EN) est
// ouverte et parcourue jusqu'en bas ; tout refus de la CSP (script, style, image, cadre, connexion) est un échec.
// Vérifie aussi que les services tiers autorisés fonctionnent : carte Leaflet et ses tuiles, Turnstile, formulaire de
// demande (personne physique / morale, ancien onchange en ligne), lecteurs vidéo (YouTube sans cookies, Vimeo) ; et
// contre-épreuve : un cadre vers un site non autorisé est refusé. N'écrit rien.
// node tests/navigateur/securite.mjs   (npm run controle:securite)
import puppeteer from 'puppeteer-core';
const SITE = process.env.SITE || 'http://acep-officiel.test';
const nav = await puppeteer.launch({ executablePath: process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
let echecs = 0;
const verifier = (ok, libelle) => { console.log((ok ? 'ok     ' : 'ÉCHEC  ') + libelle); if (!ok) echecs++; };
const attendre = (ms) => new Promise((r) => setTimeout(r, ms));
try {
  const plan = await (await fetch(SITE + '/sitemap.xml')).text();
  const adresses = [...plan.matchAll(/<loc>([^<]+)<\/loc>/g)].map((m) => m[1].replace(/^https?:\/\/[^/]+/, SITE));
  verifier(adresses.length > 20, `Plan du site : ${adresses.length} adresses`);

  const p = await nav.newPage();

  p.on('dialog', (d) => d.accept().catch(() => {})); // formulaire modifié non enregistré : quitter
  await p.setViewport({ width: 1280, height: 900 });
  const refus = []; const erreurs = [];
  await p.evaluateOnNewDocument(() => document.addEventListener('securitypolicyviolation', (e) => console.error(`CSP-REFUS ${e.violatedDirective} ${e.blockedURI} (${e.sourceFile || ''}:${e.lineNumber || ''})`)));
  p.on('console', (m) => { if (/CSP-REFUS|Content Security Policy/.test(m.text())) refus.push(`${p.url()} → ${m.text()}`); });
  p.on('pageerror', (e) => erreurs.push(`${p.url()} → ${e.message}`));

  for (const url of adresses) {
    const r = await p.goto(url, { waitUntil: 'networkidle2', timeout: 60000 });
    if (!r || r.status() !== 200) { verifier(false, `${url} répond ${r?.status()}`); continue; }
    const csp = r.headers()['content-security-policy'] || '';
    if (!/script-src[^;]*'nonce-/.test(csp)) verifier(false, `${url} : CSP à nonce absente`);
    await p.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 700) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 60)); } });
  }
  verifier(true, `${adresses.length} pages ouvertes et parcourues`);

  // Carte des agences : Leaflet (cdnjs) et tuiles (OpenStreetMap / Esri)
  await p.goto(SITE + '/agences', { waitUntil: 'networkidle2' });
  await p.waitForSelector('.leaflet-tile-loaded', { timeout: 20000 }).catch(() => {});
  const tuiles = await p.$$eval('.leaflet-tile-loaded', (t) => t.length);
  const marqueurs = await p.$$eval('.leaflet-marker-icon', (t) => t.length);
  verifier(tuiles > 0 && marqueurs > 0, `Carte des agences : ${tuiles} tuiles, ${marqueurs} marqueurs`);

  // Anti-robot Turnstile (script et cadre de challenges.cloudflare.com), chargé au premier champ du formulaire touché
  await p.goto(SITE + '/contact', { waitUntil: 'networkidle2' });
  await p.evaluate(() => { const c = document.querySelector('form[action] .cf-turnstile')?.closest('form').querySelector('input:not([type=hidden]), textarea'); c?.scrollIntoView({ block: 'center' }); c?.focus(); });
  const widget = await p.waitForFunction(() => window.turnstile && document.querySelector('.cf-turnstile[data-widget]'), { timeout: 20000 }).then(() => true).catch(() => false);
  verifier(widget, 'Turnstile chargé sur /contact (script et widget)');

  // Demande : personne morale → pièces de la personne morale (remplace un onchange en ligne, refusé par la CSP)
  await p.goto(SITE + '/demande', { waitUntil: 'networkidle2' });
  const bascule = await p.evaluate(async () => {
    const morale = document.querySelector('input[name="type_personne"][value="morale"]');
    if (!morale) return 'absent';
    morale.closest('label').scrollIntoView({ block: 'center' });
    morale.click();
    const pm = !morale.form.querySelector('[data-pm]').hidden, pp = morale.form.querySelector('[data-pp]').hidden;
    morale.form.querySelector('input[name="type_personne"][value="physique"]').click();
    const retour = morale.form.querySelector('[data-pm]').hidden && !morale.form.querySelector('[data-pp]').hidden;
    return pm && pp && retour ? 'ok' : `pm=${pm} pp=${pp} retour=${retour}`;
  });
  verifier(bascule === 'ok' || bascule === 'absent', `Demande : personne physique / morale (${bascule})`);

  // Lecteurs vidéo autorisés (bloc « Vidéo » de l'éditeur), puis contre-épreuve : cadre d'un site non autorisé refusé
  await p.goto(SITE + '/', { waitUntil: 'networkidle2' });
  const avant = refus.length;
  await p.evaluate(() => ['https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ', 'https://player.vimeo.com/video/76979871'].forEach((src) => { const f = document.createElement('iframe'); f.src = src; document.body.append(f); }));
  await attendre(2500);
  verifier(refus.length === avant, 'Lecteurs YouTube (sans cookies) et Vimeo autorisés');
  await p.evaluate(() => { const f = document.createElement('iframe'); f.src = 'https://example.com/'; document.body.append(f); });
  await attendre(1500);
  const contre = refus.splice(avant).filter((r) => r.includes('example.com'));
  verifier(contre.length > 0, 'Contre-épreuve : cadre de example.com refusé par la CSP');

  // Back office : pas de CSP (Filament a besoin d'unsafe-eval), mais les autres en-têtes
  const admin = await fetch(SITE + '/admin/login');
  verifier(!admin.headers.get('content-security-policy') && admin.headers.get('x-frame-options') === 'SAMEORIGIN', 'Back office : en-têtes sans CSP');

  verifier(refus.length === 0, 'Aucun refus de la CSP' + (refus.length ? ' :\n         ' + [...new Set(refus)].slice(0, 15).join('\n         ') : ''));
  verifier(erreurs.length === 0, 'Aucune erreur JavaScript' + (erreurs.length ? ' : ' + [...new Set(erreurs)].slice(0, 10).join(' | ') : ''));
} finally {
  await nav.close();
}
console.log(echecs ? `\n${echecs} échec(s).` : '\nTout est bon.');
process.exit(echecs ? 1 : 0);
