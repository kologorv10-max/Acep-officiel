/**
 * Contrôle navigateur des corrections de l'audit (19/12/2026) : téléphone, montant, contour au clavier, liens repliés,
 * pièce jointe de 3 Mo, photo déposée par « Médias › Ajouter une image », alerte en quittant un formulaire modifié.
 *   node tests/navigateur/corrections-audit.mjs       (compte ADMIN_EMAIL / ADMIN_PASSWORD du .env ; image d'essai supprimée)
 */
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import puppeteer from 'puppeteer-core';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const env = Object.fromEntries(fs.readFileSync('.env', 'utf8').split(/\r?\n/).filter((l) => /^\w+=/.test(l)).map((l) => [l.slice(0, l.indexOf('=')), l.slice(l.indexOf('=') + 1).replace(/^"|"$/g, '')]));
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };
const dossier = fs.mkdtempSync(path.join(os.tmpdir(), 'acep-audit-'));
const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
const p = await nav.newPage();
await p.setViewport({ width: 1366, height: 900 });

try {
  // Téléphone : mêmes règles que le serveur
  await p.goto(SITE + '/contact', { waitUntil: 'networkidle2' });
  const erreurTel = (v) => p.evaluate((v) => {
    const f = document.querySelector('#ct-telephone, form[data-form] input[type=tel]');
    f.value = v; f.setAttribute('aria-invalid', 'true'); f.dispatchEvent(new Event('input', { bubbles: true }));
    return !!f.getAttribute('aria-invalid');
  }, v);
  for (const v of ['70123456', '+226 70 12 34 56', '+226 +226 70 12 34 56', '+33 6 12 34 56 78']) verifier(!(await erreurTel(v)), `téléphone accepté : ${v}`);
  for (const v of ['--------', '7012345', '701234567']) verifier(await erreurTel(v), `téléphone refusé : ${v}`);

  // Montant avec centimes
  await p.goto(SITE + '/credit', { waitUntil: 'networkidle2' });
  const montant = await p.evaluate(() => {
    const f = [...document.querySelectorAll('input[name=amount][type=text]')].find((e) => e.offsetParent);
    f.value = '1500000,75'; f.dispatchEvent(new Event('input', { bubbles: true })); f.dispatchEvent(new Event('change', { bubbles: true })); f.dispatchEvent(new FocusEvent('focusout', { bubbles: true })); f.dispatchEvent(new FocusEvent('blur'));
    return f.value.replace(/\D/g, '');
  });
  verifier(montant === '1500000', `« 1500000,75 » lu 1 500 000 (${montant})`);

  // Contour au clavier et liens repliés, au téléphone
  await p.setViewport({ width: 390, height: 844 });
  await p.goto(SITE + '/credit', { waitUntil: 'networkidle2' });
  const parcours = [];
  for (let i = 0; i < 140; i++) {
    await p.keyboard.press('Tab');
    const e = await p.evaluate(() => {
      const a = document.activeElement; if (!a || a === document.body || a.tagName === 'IFRAME') return null;
      const s = getComputedStyle(a), l = a.classList.contains('sr-only') ? a.closest('label') : null, sl = l && getComputedStyle(l);
      const replie = !!a.closest('[data-open="false"] > .acc-panel');
      return { nom: (a.textContent || a.name || a.tagName).trim().slice(0, 40), anneau: s.outlineStyle !== 'none' || (sl && sl.outlineStyle !== 'none'), replie };
    });
    if (e) parcours.push(e);
  }
  verifier(parcours.length > 30 && parcours.every((e) => e.anneau), `contour visible sur ${parcours.length} arrêts (sans : ${parcours.filter((e) => !e.anneau).map((e) => e.nom).slice(0, 5).join(' | ') || 'aucun'})`);
  verifier(!parcours.some((e) => e.replie), 'aucun lien replié atteint au clavier');
  const ouvert = await p.evaluate(async () => {
    const n = document.querySelector('.pied-col'); n.querySelector('button').click(); await new Promise((r) => setTimeout(r, 500));
    return getComputedStyle(n.querySelector('.acc-panel a')).visibility;
  });
  verifier(ouvert === 'visible', 'colonne du pied de page dépliée : liens visibles');
  await p.setViewport({ width: 1366, height: 900 });
  await att(300);
  verifier(await p.evaluate(() => [...document.querySelectorAll('.pied-col .acc-panel a')].every((a) => getComputedStyle(a).visibility === 'visible')), 'pied de page sur ordinateur : liens visibles');

  // Pièce jointe de 3 Mo : passe les limites de PHP (envoi volontairement incomplet : aucun dossier créé)
  await p.goto(SITE + '/recrutements', { waitUntil: 'networkidle2' });
  const erreurs = await p.evaluate(async () => {
    const form = document.querySelector('form[action*="candidature"]'), d = new FormData();
    d.set('_token', form.querySelector('[name=_token]').value);
    d.set('cv', new File(['%PDF-1.4\n', new Uint8Array(3 * 1048576)], 'cv.pdf', { type: 'application/pdf' }));
    const r = await fetch(form.action, { method: 'POST', body: d, headers: { Accept: 'application/json' } });
    return { statut: r.status, erreurs: Object.keys((await r.json()).errors || {}) };
  });
  verifier(erreurs.statut === 422 && !erreurs.erreurs.includes('cv'), `CV de 3 Mo accepté (${erreurs.statut}, champs refusés : ${erreurs.erreurs.join(', ')})`);

  // Back office : photo déposée par « Médias », servie au public et retrouvée par son nom
  await p.goto(SITE + '/admin/login', { waitUntil: 'networkidle2' });
  await p.type('input[type=email]', env.ADMIN_EMAIL); await p.type('input[type=password]', env.ADMIN_PASSWORD);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type=submit]')]);
  const image = path.join(dossier, 'essai-audit-photo.webp');
  fs.copyFileSync(fs.readdirSync('public/images/maquette').filter((f) => f.endsWith('.webp')).map((f) => 'public/images/maquette/' + f)[0], image);
  await p.goto(SITE + '/admin/mediatheque/create', { waitUntil: 'networkidle2' });
  await (await p.waitForSelector('input[type=file]')).uploadFile(image);
  await p.waitForFunction(() => /termin|complete/i.test(document.querySelector('.filepond--root')?.innerText || ''), { timeout: 30000 }).catch(() => {});
  await att(1500);
  await p.evaluate(() => [...document.querySelectorAll('button[type=submit], button')].find((b) => /^Créer$|^Ajouter$|^Enregistrer$/.test(b.innerText.trim()))?.click());
  await p.waitForFunction(() => !location.pathname.endsWith('/create'), { timeout: 20000 }).catch(() => {});
  await p.goto(SITE + '/admin/mediatheque', { waitUntil: 'networkidle2' });
  const src = await p.evaluate(() => [...document.images].map((i) => i.src).find((s) => s.includes('essai-audit-photo')));
  verifier(!!src && (await (await fetch(src)).status) === 200, `photo déposée visible du public : ${src || 'introuvable'}`);

  // Alerte en quittant un formulaire modifié
  await p.goto(SITE + '/admin/faq/create', { waitUntil: 'networkidle2' });
  await p.type('[id="form.question"]', 'Essai sans enregistrer');
  let alerte = false;
  p.on('dialog', (d) => { alerte = d.type() === 'beforeunload'; d.accept(); });
  await att(800);
  await p.goto(SITE + '/admin', { waitUntil: 'networkidle2' });
  verifier(alerte, 'quitter un formulaire modifié demande confirmation');
} finally {
  await nav.close();
  execFileSync('php', ['artisan', 'tinker', '--execute', "App\\Models\\ImageSite::all()->filter(fn ($i) => str_contains((string) $i->getFirstMedia('image')?->file_name, 'essai-audit-photo'))->each->delete();"], { stdio: 'ignore' });
  fs.rmSync(dossier, { recursive: true, force: true });
}
console.log(echecs ? `\n${echecs} échec(s)` : '\nTout est bon');
process.exit(echecs ? 1 : 0);
