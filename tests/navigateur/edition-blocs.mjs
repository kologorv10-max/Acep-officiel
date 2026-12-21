/**
 * Contrôle des textes modifiables dans les blocs de données de l'éditeur (10/12/2026) : page Contact de l'éditeur,
 * textes repérés dans les blocs, clic = encadré d'origine, second clic = modification sur place, enregistrement visible
 * sur le site public ; le texte d'origine est rétabli à la fin.
 *
 *   node tests/navigateur/edition-blocs.mjs
 */
import puppeteer from 'puppeteer-core';
import { readFileSync } from 'node:fs';
const env = Object.fromEntries(readFileSync('.env', 'utf8').split(/\r?\n/).filter((l) => /^[A-Z_]+=/.test(l)).map((l) => { const i = l.indexOf('='); return [l.slice(0, i), l.slice(i + 1).replace(/^"|"$/g, '')]; }));
const att = (ms) => new Promise((r) => setTimeout(r, ms));
const nav = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
const p = await nav.newPage();
p.on('dialog', (d) => d.accept().catch(() => {})); // formulaire modifié non enregistré : quitter
  await p.setViewport({ width: 1440, height: 900 });
const err = []; p.on('pageerror', (e) => err.push(e.message));
await p.goto('http://acep-officiel.test/admin/login', { waitUntil: 'networkidle2' });
await p.type('input[type="email"]', env.ADMIN_EMAIL); await p.type('input[type="password"]', env.ADMIN_PASSWORD);
await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);
const id = await p.evaluate(async () => { const t = await (await fetch('/admin/pages')).text(); const m = [...t.matchAll(/\/admin\/pages\/(\d+)\/editeur/g)].map((x) => x[1]); return m; });
// page Contact : chercher son id
let pageId = null;
for (const i of [...new Set(id)]) { const ok = await p.evaluate(async (i) => (await (await fetch('/admin/pages/' + i + '/editeur')).text()).includes('Contact</'), i); if (ok) { pageId = i; break; } }
await p.goto('http://acep-officiel.test/admin/pages/' + pageId + '/editeur', { waitUntil: 'networkidle2' });
await p.waitForFunction(() => window.EditeurPagesAcep?.instance?.getWrapper?.(), { timeout: 30000 });
await att(4000);
const info = await p.evaluate(() => {
  const doc = window.EditeurPagesAcep.instance.Canvas.getDocument();
  const marques = [...doc.querySelectorAll('[data-acep-bloc] [data-acep-index]')];
  return { blocs: doc.querySelectorAll('[data-acep-bloc]').length, marques: marques.length, exemples: marques.slice(0, 12).map((m) => m.textContent.trim()) };
});
console.log(JSON.stringify(info));
// Cliquer puis double-cliquer « Écrivez-nous »
let cadre = null; for (const f of p.frames()) { if (await f.evaluate(() => !!document.querySelector('[data-acep-bloc]')).catch(() => false)) { cadre = f; break; } }
const el = await cadre.evaluateHandle(() => [...document.querySelectorAll('[data-acep-index]')].find((n) => n.textContent.trim() === 'Écrivez-nous'));
await el.evaluate((n) => n.scrollIntoView({ block: 'center' })); await att(400);
await el.click(); await att(500);
const boite = await p.$eval('#ed-sous-element', (b) => b.innerText).catch(() => 'absente');
console.log('ENCADRÉ :', boite.replace(/\s+/g, ' ').slice(0, 200));
await att(2500);
const el2 = await cadre.evaluateHandle(() => [...document.querySelectorAll('[data-acep-index]')].find((n) => n.textContent.trim() === 'Écrivez-nous'));
console.log('même élément :', await cadre.evaluate((a, b) => a === b, el, el2));
await el2.click(); await att(700);
console.log('éditable :', await cadre.evaluate(() => !!document.querySelector('[contenteditable]')));
await cadre.evaluate(() => { const e = document.querySelector('[contenteditable]'); document.getSelection().selectAllChildren(e); });
await p.keyboard.type('Écrivez-nous vite');
await p.keyboard.press('Enter'); await att(2500);
const publicTexte = await p.evaluate(async () => (await (await fetch('/contact')).text()).includes('Écrivez-nous vite'));
// Texte d'origine rétabli (égal à l'origine = surcharge supprimée)
const retabli = await p.evaluate(async (jeton) => (await fetch('/admin/blocs-dynamiques/texte', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': jeton }, body: JSON.stringify({ cle: 'Écrivez-nous', langue: 'fr', valeur: 'Écrivez-nous' }) })).ok, await p.evaluate(() => window.EditeurPagesAcep?.config?.jeton || document.querySelector('meta[name=csrf-token]')?.content));
const ok = info.marques > 10 && boite.includes('Écrivez-nous') && publicTexte && retabli && err.length === 0;
console.log(ok ? 'Tout est bon.' : 'ÉCHEC', JSON.stringify({ marques: info.marques, publicTexte, retabli, err }));
if (process.argv[2]) await p.screenshot({ path: process.argv[2] });
await nav.close();
process.exit(ok ? 0 : 1);
