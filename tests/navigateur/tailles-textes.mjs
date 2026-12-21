/**
 * Contrôle des tailles des textes (Réglages › Paramètres du site › Tailles des textes) dans un vrai navigateur :
 * pages relevées avec la charte, puis avec H1 130 %, H2 110 %, petits titres 90 %, texte 110 % :
 * hauteur rendue des titres et paragraphes dans le rapport attendu, en-tête inchangé, aucun débordement horizontal
 * à 390 px (agrandissement limité à 110 % sur téléphone), réglage appliqué dans l'éditeur.
 * Les réglages sont rétablis à la fin.
 *
 *   node tests/navigateur/tailles-textes.mjs        (SITE= autre adresse)
 */
import puppeteer from 'puppeteer-core';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const env = Object.fromEntries(readFileSync(new URL('../../.env', import.meta.url), 'utf8').split(/\r?\n/)
  .filter((l) => /^[A-Z_]+=/.test(l)).map((l) => { const i = l.indexOf('='); return [l.slice(0, i), l.slice(i + 1).replace(/^"|"$/g, '')]; }));
const PAGES = ['/', '/credit', '/epargne', '/faq', '/qui-sommes-nous', '/produits/credit-tpe'];
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };
const artisan = (code) => execFileSync('php', ['artisan', 'tinker', '--execute=' + code], { cwd: new URL('../..', import.meta.url), env: { ...process.env, XDEBUG_MODE: 'off' } }).toString().trim();
const regler = (h1, h2, titres, texte) => artisan(`$p = app(App\\Settings\\ParametresSite::class); $p->taille_h1 = ${h1}; $p->taille_h2 = ${h2}; $p->taille_titres = ${titres}; $p->taille_texte = ${texte}; $p->save();`);
const avant = JSON.parse(artisan(`$p = app(App\\Settings\\ParametresSite::class); echo json_encode([$p->taille_h1, $p->taille_h2, $p->taille_titres, $p->taille_texte]);`).split('\n').pop());
const php = (v) => (v === null ? 'null' : v);

const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
const p = await nav.newPage();
p.on('dialog', (d) => d.accept().catch(() => {})); // formulaire modifié non enregistré : quitter
const err = [];
p.on('pageerror', (e) => err.push(e.message));

/** Mesures : hauteur de ligne rendue (police × zoom) du premier h1, h2, h3 et paragraphe de main ; en-tête ; débordement. */
const mesurer = async (chemin, largeur) => {
  await p.setViewport({ width: largeur, height: 900 });
  await p.goto(SITE + chemin, { waitUntil: 'domcontentloaded', timeout: 60000 });
  await new Promise((r) => setTimeout(r, 500));
  return p.evaluate(() => {
    const taille = (sel) => {
      const el = [...document.querySelectorAll(sel)].find((x) => x.offsetParent && x.textContent.trim());
      if (!el) return null;
      const z = parseFloat(getComputedStyle(el).zoom) || 1;
      return Math.round(parseFloat(getComputedStyle(el).fontSize) * z * 10) / 10;
    };
    return {
      h1: taille('main h1'), h2: taille('main h2'), h3: taille('main h3'),
      p: taille('main p:not(:has(p, li, h1, h2, h3, h4, h5, h6))'),
      entete: taille('header a'),
      deborde: document.documentElement.scrollWidth - window.innerWidth,
    };
  });
};

try {
  regler('null', 'null', 'null', 'null');
  const base = {};
  for (const c of PAGES) base[c] = { pc: await mesurer(c, 1366), tel: await mesurer(c, 390) };

  regler(130, 110, 90, 110);
  const rapport = (a, b) => (a && b ? b / a : null);
  for (const c of PAGES) {
    const pc = await mesurer(c, 1366);
    const tel = await mesurer(c, 390);
    const b = base[c];
    const r = { h1: rapport(b.pc.h1, pc.h1), h2: rapport(b.pc.h2, pc.h2), h3: rapport(b.pc.h3, pc.h3), p: rapport(b.pc.p, pc.p), h1tel: rapport(b.tel.h1, tel.h1) };
    const proche = (x, v) => x === null || Math.abs(x - v) < 0.02;
    verifier(proche(r.h1, 1.3) && proche(r.h2, 1.1) && proche(r.h3, 0.9) && proche(r.p, 1.1),
      `${c} ordinateur : H1 ×${r.h1?.toFixed(2) ?? '–'}, H2 ×${r.h2?.toFixed(2) ?? '–'}, H3 ×${r.h3?.toFixed(2) ?? '–'}, texte ×${r.p?.toFixed(2) ?? '–'}`);
    verifier(proche(r.h1tel, 1.1), `${c} téléphone : H1 limité à ×${r.h1tel?.toFixed(2) ?? '–'}`);
    verifier(pc.entete === b.pc.entete, `${c} : en-tête inchangé (${pc.entete} px)`);
    verifier(tel.deborde <= 0, `${c} téléphone : aucun débordement horizontal (${tel.deborde} px)`);
  }

  // Éditeur : réglage appliqué dans le cadre
  await p.setViewport({ width: 1440, height: 900 });
  await p.goto(SITE + '/admin/login', { waitUntil: 'networkidle2' });
  await p.type('input[type="email"]', process.env.ADMIN_EMAIL || env.ADMIN_EMAIL);
  await p.type('input[type="password"]', process.env.ADMIN_PASSWORD || env.ADMIN_PASSWORD);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);
  const id = artisan("echo App\\Models\\PageSite::query()->whereNotNull('html')->value('id');").split('\n').pop();
  await p.goto(`${SITE}/admin/pages/${id}/editeur`, { waitUntil: 'networkidle2', timeout: 90000 });
  await p.waitForFunction(() => window.EditeurPagesAcep?.instance?.getWrapper?.(), { timeout: 30000 });
  await new Promise((r) => setTimeout(r, 1200));
  const zoom = await p.evaluate(() => {
    const doc = window.EditeurPagesAcep.instance.Canvas.getDocument();
    const h = doc.querySelector('h2');
    return h ? getComputedStyle(h).zoom : null;
  });
  verifier(zoom === null || Number(zoom) === 1.1, `Éditeur : titres de section à ×${zoom}`);
  verifier(err.length === 0, 'Aucune erreur JavaScript' + (err.length ? ' : ' + err.join(' | ') : ''));
} finally {
  await nav.close();
  regler(...avant.map(php));
}
console.log(echecs ? `\n${echecs} échec(s).` : '\nTout est bon.');
process.exit(echecs ? 1 : 0);
