/**
 * Contrôle des corrections de l'audit (21/12/2026) : listes de dossiers lisibles sur téléphone, éditeur sur petit écran,
 * collage d'un texte venu de Word dans l'éditeur (rien n'est enregistré).
 *   node tests/navigateur/dossiers-et-collage.mjs [dossier des captures]
 */
import puppeteer from 'puppeteer-core';
import { readFileSync } from 'node:fs';
const SITE = process.env.SITE || 'http://acep-officiel.test';
const captures = process.argv[2];
const env = Object.fromEntries(readFileSync('.env', 'utf8').split(/\r?\n/).filter((l) => /^[A-Z_]+=/.test(l)).map((l) => { const i = l.indexOf('='); return [l.slice(0, i), l.slice(i + 1).replace(/^"|"$/g, '')]; }));
const att = (ms) => new Promise((r) => setTimeout(r, ms));
const nav = await puppeteer.launch({ executablePath: process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
let echecs = 0;
const verifier = (v, l) => { console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); if (!v) echecs++; };
const WORD = `<html><head><style>p.MsoNormal{color:red}</style></head><body><!--StartFragment-->
<h1 style="font-family:Calibri">Titre collé</h1>
<p class="MsoNormal" style="mso-margin-top-alt:auto"><b><span style="color:red;font-family:Arial">Un gras</span></b> et <a href="https://acep.bf/x" style="color:blue">un lien</a>, <a href="javascript:alert(1)">piège</a><o:p></o:p></p>
<p class="MsoListParagraphCxSpFirst" style="mso-list:l0 level1 lfo1"><!--[if !supportLists]--><span style="mso-list:Ignore">·<span>&nbsp;&nbsp;</span></span><!--[endif]-->Première puce</p>
<p class="MsoListParagraphCxSpLast" style="mso-list:l0 level1 lfo1"><span style="mso-list:Ignore">·<span>&nbsp;&nbsp;</span></span>Seconde puce</p>
<table><tr><td><p>A</p></td><td><p>B</p></td></tr></table><!--EndFragment--></body></html>`;
try {
  const p = await nav.newPage();
  p.on('dialog', (d) => d.accept().catch(() => {}));
  const err = []; p.on('pageerror', (e) => err.push(e.message)); p.on('response', (r) => { if (r.status() >= 500) err.push(r.status() + ' ' + r.url()); });
  await p.setViewport({ width: 1440, height: 900 });
  await p.goto(SITE + '/admin/login', { waitUntil: 'networkidle2' });
  await p.type('input[type="email"]', env.ADMIN_EMAIL); await p.type('input[type="password"]', env.ADMIN_PASSWORD);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);

  // Collage
  await p.goto(SITE + '/admin/pages', { waitUntil: 'networkidle2' });
  const editeur = await p.evaluate(() => [...document.querySelectorAll('a[href*="/editeur"]')].map((a) => a.href)[0]);
  await p.goto(editeur, { waitUntil: 'networkidle2' });
  await p.waitForFunction(() => window.EditeurPagesAcep?.instance?.getWrapper?.(), { timeout: 30000 }); await att(3000);
  const colle = await p.evaluate(async (html) => {
    const ed = window.EditeurPagesAcep.instance; const pause = (n) => new Promise((r) => setTimeout(r, n));
    const [boite] = ed.addComponents('<div><p class="text-muted">Texte de départ</p></div>');
    const coller = async (h, t) => {
      const par = boite.components().at(0); ed.select(par); await par.view.onActive({ stopPropagation() {}, preventDefault() {} }); await pause(300);
      const doc = ed.Canvas.getDocument(); doc.getSelection().selectAllChildren(par.getEl()); doc.getSelection().collapseToEnd();
      const dt = new DataTransfer(); if (h) dt.setData('text/html', h); dt.setData('text/plain', t || '');
      par.getEl().dispatchEvent(new (doc.defaultView.ClipboardEvent)('paste', { clipboardData: dt, bubbles: true, cancelable: true })); await pause(500);
    };
    await coller('<b>mot</b>'); const court = boite.components().at(0).getEl().innerHTML;
    await coller(html); const long = boite.toHTML(); boite.remove();
    return { court, long };
  }, WORD);
  verifier(/Texte de départ\s*<strong>mot<\/strong>/.test(colle.court), 'Mot collé à l’endroit du curseur : ' + colle.court);
  verifier(!/mso|style=|Calibri|javascript|o:p/i.test(colle.long), 'Rien de Word dans le texte collé');
  verifier(/<h2[^>]*>Titre collé<\/h2>/.test(colle.long) && /<li[^>]*>Première puce<\/li><li[^>]*>Seconde puce<\/li><\/ul>/.test(colle.long) && /<strong[^>]*>Un gras<\/strong>/.test(colle.long) && /href="https:\/\/acep\.bf\/x"/.test(colle.long) && /A — B/.test(colle.long), 'Titre, gras, lien, liste et tableau gardés');
  if (echecs) console.log(colle.long);

  // Téléphone
  await p.setViewport({ width: 390, height: 844, isMobile: true, hasTouch: true });
  await p.goto(editeur, { waitUntil: 'networkidle2' });
  verifier(await p.evaluate(() => { const e = document.querySelector('.ed-petit-ecran'); return getComputedStyle(e).display === 'grid' && e.getBoundingClientRect().height > 700; }), 'Éditeur sur téléphone : message et lien vers les réglages');
  if (captures) await p.screenshot({ path: captures + '/editeur-tel.png' });
  for (const [chemin, nom] of [['/admin/demandes', 'demandes'], ['/admin/candidatures', 'candidatures'], ['/admin', 'tableau-de-bord']]) {
    await p.goto(SITE + chemin, { waitUntil: 'networkidle2' }); await att(700);
    const t = await p.evaluate(() => { const c = document.querySelector('.fi-ta-content-ctn, .fi-ta-content'); return c ? [c.scrollWidth, c.clientWidth] : null; });
    verifier(t && t[0] <= t[1] + 1, `${chemin} à 390 px : liste sans défilement latéral (${t})`);
    if (captures) await p.screenshot({ path: `${captures}/${nom}-tel.png`, fullPage: true });
  }
  verifier(!err.length, 'Aucune erreur ' + err.join(' | '));
} finally { await nav.close(); }
process.exit(echecs ? 1 : 0);
