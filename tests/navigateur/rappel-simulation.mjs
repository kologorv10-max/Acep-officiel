/*
 * Rappel après une simulation, dans un vrai navigateur : encadré sous le simulateur de la page Crédit, résumé tenu à jour,
 * erreurs à l'envoi vide, envoi réel, puis la demande au back office (compte de .env : ADMIN_EMAIL / ADMIN_PASSWORD) avec
 * son bloc « Simulation faite par le client » et le filtre « Rappels demandés après une simulation ».
 *   node tests/navigateur/rappel-simulation.mjs      (crée une demande « Essai rappel simulation » : à supprimer au besoin)
 */
import puppeteer from 'puppeteer-core';
import { readFileSync, mkdirSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const env = Object.fromEntries(readFileSync(new URL('../../.env', import.meta.url), 'utf8').split(/\r?\n/)
  .filter((l) => /^[A-Z_]+=/.test(l)).map((l) => [l.slice(0, l.indexOf('=')), l.slice(l.indexOf('=') + 1).replace(/^"|"$/g, '')]));
const EMAIL = process.env.ADMIN_EMAIL || env.ADMIN_EMAIL;
const MDP = process.env.ADMIN_PASSWORD || env.ADMIN_PASSWORD;
const CAPTURES = join(tmpdir(), 'acep-officiel-rappel');
mkdirSync(CAPTURES, { recursive: true });
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };

const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
const p = await nav.newPage();
p.on('dialog', (d) => d.accept().catch(() => {})); // formulaire modifié non enregistré : quitter
await p.setViewport({ width: 1366, height: 900 });
const err = [];
p.on('pageerror', (e) => err.push(e.message));
p.on('response', (r) => r.status() >= 500 && err.push(r.status() + ' ' + r.url()));

// 1. Site : simulation, résumé, erreurs, envoi
await p.goto(SITE + '/credit', { waitUntil: 'load' }); await att(500);
await p.evaluate(() => {
  const box = [...document.querySelectorAll('#simulateur [data-sim="credit"]')].find((b) => b.getClientRects().length);
  const s = box.querySelector('select[name="months"]'); s.value = '18'; s.dispatchEvent(new Event('change', { bubbles: true }));
});
const resume = await p.$eval('[data-rs-resume]', (r) => r.textContent.replace(/\u00a0/g, ' '));
verifier(/sur 18 mois · mensualité estimée/.test(resume), `Résumé tenu à jour (${resume})`);
const visibles = await p.$$eval('form[data-rappel-form] input, form[data-rappel-form] select, form[data-rappel-form] textarea', (l) => l.filter((x) => x.type !== 'hidden' && x.offsetParent !== null && x.name !== 'site_web').map((x) => x.name));
verifier(visibles.join(',') === 'nom,prenom,telephone', 'Formulaire du simulateur : nom, prénom et téléphone seulement (' + visibles.join(', ') + ')');
await p.$eval('form[data-rappel-form] button[type="submit"]', (b) => b.click()); await att(400);
const erreurs = await p.$$eval('form[data-rappel-form] .err-msg', (e) => e.length);
verifier(erreurs === 3, `Envoi vide : nom, prénom et téléphone signalés (${erreurs})`);
const f = await p.$('form[data-rappel-form]');
await (await f.$('input[name="nom"]')).type('Essai rappel simulation');
await (await f.$('input[name="prenom"]')).type('Essai');
await (await f.$('input[name="telephone"]')).type('70 99 88 77');
const rep = p.waitForResponse((r) => r.url().includes('/formulaires/rappel-simulation'));
await (await f.$('button[type="submit"]')).click();
const statut = (await rep).status(); await att(800);
const numero = await p.$eval('[data-rappel-simulation] [data-success] [data-ref]', (n) => n.textContent.trim());
verifier(statut === 201 && /^ACEP-\d{4}-\d{6}$/.test(numero), `Demande envoyée : ${numero}`);

// 2. Back office
await p.goto(SITE + '/admin/login', { waitUntil: 'networkidle2' });
await p.type('input[type="email"]', EMAIL); await p.type('input[type="password"]', MDP);
await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);
await p.goto(SITE + '/admin/demandes?filters[apres_simulation][isActive]=true', { waitUntil: 'networkidle2' }); await att(600);
const liste = await p.evaluate(() => document.body.innerText);
verifier(liste.includes(numero) && liste.includes('Après simulation : Crédit'), 'Liste filtrée : la demande et son résumé');
await p.screenshot({ path: join(CAPTURES, 'liste.png'), fullPage: true });
await p.evaluate((n) => [...document.querySelectorAll('a')].find((a) => a.textContent.includes('Traiter') && a.closest('tr')?.innerText.includes(n))?.click(), numero);
await p.waitForNavigation({ waitUntil: 'networkidle2' }).catch(() => {}); await att(600);
const fiche = await p.evaluate(() => document.body.innerText);
verifier(fiche.includes('Simulation faite par le client') && fiche.includes('Mensualité estimée') && fiche.includes('18 mois'), 'Fiche : bloc « Simulation faite par le client »');
await p.screenshot({ path: join(CAPTURES, 'fiche.png'), fullPage: true });
verifier(err.length === 0, 'Aucune erreur JavaScript ni 500' + (err.length ? ' : ' + err.join(' | ') : ''));
console.log('Captures : ' + CAPTURES);
await nav.close();
console.log(echecs ? `\n${echecs} contrôle(s) en échec` : '\nTout est bon.');
process.exit(echecs ? 1 : 0);
