/**
 * Contrôle de l'en-tête d'une fiche produit dans l'éditeur visuel (10/12/2026, comme Elementor) : en-tête affiché au-dessus
 * du contenu (nom, accroche, montant, pastille, image), accroche modifiée sur place, image changée depuis la médiathèque,
 * enregistrement, accroche visible sur le site ; la fiche est remise dans son état d'origine à la fin.
 *
 *   node tests/navigateur/entete-editeur.mjs [capture.png]
 */
import puppeteer from 'puppeteer-core';
import { readFileSync, writeFileSync, unlinkSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const SLUG = 'credit-tpe';
const env = Object.fromEntries(readFileSync('.env', 'utf8').split(/\r?\n/).filter((l) => /^[A-Z_]+=/.test(l)).map((l) => { const i = l.indexOf('='); return [l.slice(0, i), l.slice(i + 1).replace(/^"|"$/g, '')]; }));
const att = (ms) => new Promise((r) => setTimeout(r, ms));
function php(code) {
  const fichier = join(tmpdir(), 'acep-entete-editeur.php');
  writeFileSync(fichier, '<?php ' + code);
  try {
    return execFileSync('php', ['artisan', 'tinker', '--execute=require ' + JSON.stringify(fichier.replace(/\\/g, '/')) + ';'], { env: { ...process.env, XDEBUG_MODE: 'off' } }).toString().trim();
  } finally { unlinkSync(fichier); }
}
// État d'origine gardé pour le rétablir
const origine = php(`$p = App\\Models\\Produit::where('slug', '${SLUG}')->first(); echo json_encode(['sous_titre' => $p->getTranslations('sous_titre'), 'image_id' => $p->image_id, 'image_alt' => $p->getTranslations('image_alt')]);`).split('\n').pop();
const ESSAI = 'Accroche modifiée dans l’éditeur (essai)';

const nav = await puppeteer.launch({ executablePath: process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
let ok = false;
const verifier = (v, l) => { console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); return v; };
try {
  const p = await nav.newPage();
  p.on('dialog', (d) => d.accept().catch(() => {})); // formulaire modifié non enregistré : quitter
  await p.setViewport({ width: 1440, height: 900 });
  const err = []; p.on('pageerror', (e) => err.push(e.message));
  await p.goto(SITE + '/admin/login', { waitUntil: 'networkidle2' });
  await p.type('input[type="email"]', env.ADMIN_EMAIL); await p.type('input[type="password"]', env.ADMIN_PASSWORD);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);
  await p.goto(SITE + '/admin/produits/' + SLUG + '/editeur', { waitUntil: 'networkidle2' });
  await p.waitForFunction(() => window.EditeurPagesAcep?.instance?.getWrapper?.(), { timeout: 30000 });
  await att(3000);
  let cadre = null;
  for (const f of p.frames()) { if (await f.evaluate(() => !!document.getElementById('acep-entete')).catch(() => false)) { cadre = f; break; } }
  const champs = cadre ? await cadre.evaluate(() => [...document.querySelectorAll('#acep-entete [data-champ]')].map((e) => e.dataset.champ)) : [];
  const a = verifier(['nom', 'sous_titre', 'montant', 'badge'].every((c) => champs.includes(c)) && await cadre.$('#acep-entete [data-champ-image]'), `En-tête dans l’éditeur : ${champs.join(', ')}, image`);
  if (process.argv[2]) await p.screenshot({ path: process.argv[2] });

  await (await cadre.$('#acep-entete [data-champ="sous_titre"]')).click();
  await cadre.evaluate(() => document.getSelection().selectAllChildren(document.querySelector('#acep-entete [data-champ="sous_titre"]')));
  await p.keyboard.type(ESSAI); await p.keyboard.press('Enter');
  await (await cadre.$('#acep-entete [data-champ-image]')).click(); await att(800);
  const cible = await p.evaluate(() => {
    const ed = window.EditeurPagesAcep.instance;
    const actuelle = document.querySelector('iframe') && null;
    return ed.Assets.getAll().filter((x) => x.get('id')).map((x) => [x.get('id'), x.getSrc().split('/').pop()])[1];
  });
  await p.evaluate((fichier) => { const el = [...document.querySelectorAll('.gjs-am-asset')].find((x) => x.innerHTML.includes(fichier)); el?.click(); }, cible[1]);
  await att(600);
  const envoyes = await p.evaluate(() => window.AcepEnTete.champs());
  const b = verifier(envoyes.sous_titre === ESSAI && envoyes.image === String(cible[0]), `Champs modifiés : accroche et image n° ${envoyes.image}`);
  await p.evaluate(() => [...document.querySelectorAll('button')].find((x) => x.innerText.trim() === 'Enregistrer').click());
  await att(2500);
  const pub = await p.evaluate(async (t) => (await (await fetch('/produits/credit-tpe')).text()).includes(t), ESSAI);
  const c = verifier(pub, 'Accroche visible sur le site après l’enregistrement');
  const d = verifier(err.length === 0, 'Aucune erreur JavaScript' + (err.length ? ' : ' + err.join(' | ') : ''));
  ok = a && b && c && d;
} finally {
  await nav.close();
  php(`$o = json_decode('${origine.replace(/'/g, "\\'")}', true); $p = App\\Models\\Produit::where('slug', '${SLUG}')->first();
$p->replaceTranslations('sous_titre', $o['sous_titre']); $p->image_id = $o['image_id']; $p->replaceTranslations('image_alt', $o['image_alt']); $p->save();`);
}
console.log(ok ? '\nTout est bon.' : '\nÉCHEC');
process.exit(ok ? 0 : 1);
