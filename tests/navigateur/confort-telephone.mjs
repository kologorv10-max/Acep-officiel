/**
 * Contrôle navigateur (audit du 19/12/2026, lots 4 et 5) sur un téléphone de 390 px : bouton Retour qui ferme le tiroir, le
 * menu ou la fenêtre du simulateur, tableaux de tarifs en cartes, zones tactiles de 44 px, durées des formules d'épargne,
 * message au montant hors limites, coordonnées de l'agence choisie.
 *   node tests/navigateur/confort-telephone.mjs [dossier de captures]
 */
import puppeteer from 'puppeteer-core';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const captures = process.argv[2];
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (v, l, d = '') => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}${v ? '' : ' ' + JSON.stringify(d)}`); };
const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
const p = await nav.newPage();
const erreurs = [];
p.on('pageerror', (e) => erreurs.push(e.message));
await p.setViewport({ width: 390, height: 844, isMobile: true, hasTouch: true });
const aller = async (c) => { await p.goto(SITE + c, { waitUntil: 'networkidle2' }); };
const retour = async () => { await p.evaluate(() => history.back()); await att(700); };
const visible = (s) => p.evaluate((s) => [...document.querySelectorAll(s)].some((e) => e.offsetParent !== null || e.open), s);
const photo = async (n) => captures && p.screenshot({ path: `${captures}/${n}.png` });

try {
  // Bouton Retour
  await aller('/credit');
  await aller('/');
  const longueur = () => p.evaluate(() => history.length);
  await p.evaluate(() => document.querySelectorAll('[data-callback]')[2].click());
  await att(500);
  const tiroir = () => p.evaluate(() => document.querySelector('#cb')?.dataset.open === 'true');
  verifier(await tiroir(), 'tiroir « Être rappelé » ouvert');
  await retour();
  verifier(!(await tiroir()) && new URL(p.url()).pathname === '/', 'Retour ferme le tiroir et reste sur la page', p.url());
  await p.evaluate(() => document.querySelectorAll('[data-callback]')[2].click()); await att(400);
  await p.keyboard.press('Escape'); await att(600);
  verifier(!(await tiroir()) && !(await p.evaluate(() => history.state?.acepPanneau)), 'fermé par Échap : pas d’étape de trop dans l’historique');
  await p.evaluate(() => document.querySelector('a[href="#simulateur"]').click()); await att(500);
  const fenetre = () => p.evaluate(() => !!document.querySelector('[data-modale-simulateur]')?.open);
  verifier(await fenetre(), 'fenêtre du simulateur ouverte'); await photo('simulateur');
  await retour();
  verifier(!(await fenetre()) && new URL(p.url()).pathname === '/', 'Retour ferme la fenêtre du simulateur', p.url());
  await p.click('[aria-controls="mobileMenu"], #menuBtn, [data-menu-btn]').catch(() => p.evaluate(() => document.querySelector('header button[aria-expanded]')?.click())); await att(400);
  const menu = () => p.evaluate(() => document.documentElement.style.overflow === 'hidden' || document.body.style.overflow === 'hidden');
  verifier(await menu(), 'menu mobile ouvert');
  await retour();
  verifier(!(await menu()) && new URL(p.url()).pathname === '/', 'Retour ferme le menu', p.url());
  await retour();
  verifier(new URL(p.url()).pathname === '/credit', 'ensuite Retour revient à la page précédente', p.url());
  void longueur;

  // Tarifs en cartes
  await aller('/conditions-tarifaires');
  const t = await p.evaluate(() => [...document.querySelectorAll('.tarifs-cartes')].map((x) => ({ depasse: x.scrollWidth > innerWidth, etiquettes: [...x.querySelectorAll('td')].filter((c) => !c.dataset.colonne).length })));
  verifier(t.length > 3 && t.every((x) => !x.depasse && !x.etiquettes), `tarifs : ${t.length} tableaux en cartes, chaque valeur nommée`, t);
  await p.evaluate(() => document.querySelector('.tarifs-cartes').scrollIntoView()); await att(300); await photo('tarifs');

  // Zones tactiles
  await aller('/credit');
  const petits = await p.evaluate(() => [...document.querySelectorAll('footer a')].filter((a) => a.offsetParent && a.getBoundingClientRect().height < 43).map((a) => a.textContent.trim() || a.getAttribute('aria-label')));
  verifier(petits.length === 0, 'liens du pied de page : 44 px', petits);
  await p.evaluate(() => scrollTo(0, document.body.scrollHeight)); await att(300); await photo('pied');

  // Montant hors limites et durées
  const champ = await p.evaluateHandle(() => [...document.querySelectorAll('input[name=amount][type=text]')].find((e) => e.offsetParent));
  await champ.evaluate((f) => { f.scrollIntoView({ block: 'center', behavior: 'instant' }); f.focus(); f.select(); });
  await p.keyboard.type('900000000'); await p.keyboard.press('Enter');
  const lu = () => p.evaluate((f) => [document.body.innerText.includes('Montant maximum'), f.value], champ);
  const message = await lu(); await p.keyboard.press('Tab'); await att(200);
  message[0] = message[0] && (await lu())[0];
  verifier(message[0], 'montant trop grand : message du maximum', message); await photo('montant');
  await aller('/epargne');
  const durees = await p.evaluate(() => {
    const s = document.querySelector('select option[value=sounoogo]').closest('select'); const boite = s.closest('form, [data-sim], section');
    const lire = (v) => { s.value = v; s.dispatchEvent(new Event('input', { bubbles: true })); s.dispatchEvent(new Event('change', { bubbles: true })); return boite.querySelector('[data-duree-info]')?.textContent.trim() + ' | ' + [...boite.querySelectorAll('[name=duration]')].map((x) => x.value + '/' + x.min + '-' + x.max).join(); };
    return [lire('sounoogo'), lire('mroogo'), lire('dat')];
  });
  console.log('       durées :', durees);
  verifier(/6.*12/.test(durees[0]) && /36/.test(durees[1]), 'durées de chaque formule d’épargne', durees); 

  // Agence choisie
  await aller('/agences');
  const agence = await p.evaluate(async () => { document.querySelector('[data-ag-list] button, [data-ag]')?.click(); await new Promise((r) => setTimeout(r, 400)); const c = [...document.querySelectorAll('[data-ag-contact]')].find((e) => e.offsetParent); return c && [...c.querySelectorAll('a')].map((a) => a.textContent.trim()); });
  verifier(agence?.some((x) => /Appeler/.test(x)) && agence.some((x) => /Itinéraire/.test(x)), 'agence choisie : Appeler et Itinéraire', agence);
  await photo('agence');
  verifier(!erreurs.length, 'aucune erreur JavaScript', erreurs);
} finally { await nav.close(); }
console.log(echecs ? `\n${echecs} échec(s)` : '\nTout est bon.');
process.exit(echecs ? 1 : 0);
