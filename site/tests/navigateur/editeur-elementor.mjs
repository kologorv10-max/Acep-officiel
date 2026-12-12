/**
 * Contrôle du groupe P1 de doc/AUDIT_EDITEUR.md (éditeur au niveau d'Elementor) dans un vrai navigateur, avec le
 * compte de .env : onglets Contenu / Style / Avancé, appareil des réglages, Masquer sur téléphone, conteneur et
 * colonnes (zones de dépôt vides), type de texte, style du bouton, dimensions, bloc Vidéo, indicateur
 * « Modifications non enregistrées », enregistrement, rechargement, publication et page publique (ordinateur et
 * téléphone). La page d'essai est supprimée définitivement à la fin.
 *
 *   node tests/navigateur/editeur-elementor.mjs        (SITE= autre adresse)
 */
import puppeteer from 'puppeteer-core';
import { readFileSync, mkdirSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const env = Object.fromEntries(readFileSync(new URL('../../.env', import.meta.url), 'utf8').split(/\r?\n/)
  .filter((l) => /^[A-Z_]+=/.test(l)).map((l) => { const i = l.indexOf('='); return [l.slice(0, i), l.slice(i + 1).replace(/^"|"$/g, '')]; }));
const EMAIL = process.env.ADMIN_EMAIL || env.ADMIN_EMAIL;
const MDP = process.env.ADMIN_PASSWORD || env.ADMIN_PASSWORD;
const SLUG = 'essai-controle-elementor';
const VIDEO = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ';
const CAPTURES = join(tmpdir(), 'acep-officiel-elementor');
mkdirSync(CAPTURES, { recursive: true });
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };
const artisan = (code) => execFileSync('php', ['artisan', 'tinker', '--execute=' + code], { cwd: new URL('../..', import.meta.url), env: { ...process.env, XDEBUG_MODE: 'off' } }).toString();
const supprimer = () => artisan(`App\\Models\\PageSite::withTrashed()->where('slug', '${SLUG}')->get()->each->forceDelete();`);
supprimer();

const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
const p = await nav.newPage();
await p.setViewport({ width: 1440, height: 900 });
const err = [];
p.on('pageerror', (e) => err.push(e.message));
p.on('response', (r) => r.status() >= 500 && err.push(r.status() + ' ' + r.url()));
p.on('dialog', (d) => d.accept());
const aller = async (chemin) => { await p.goto(SITE + chemin, { waitUntil: 'networkidle2', timeout: 90000 }); await att(400); };
const capture = (nom) => p.screenshot({ path: join(CAPTURES, nom + '.png') });
const ED = 'window.EditeurPagesAcep.instance';
const attendreEditeur = async () => { await p.waitForFunction(() => window.EditeurPagesAcep?.instance?.getWrapper?.(), { timeout: 30000 }); await att(900); };
const cliquerBloc = async (libelle) => {
  await p.evaluate(() => document.querySelector('.ed-onglets [data-onglet="blocs"]').click());
  await att(150);
  const trouve = await p.evaluate((l) => {
    const b = [...document.querySelectorAll('#ed-blocs .gjs-block')].find((x) => x.querySelector('.gjs-block-label')?.textContent.trim() === l);
    b?.click();
    return Boolean(b);
  }, libelle);
  if (!trouve) throw new Error('Bloc introuvable : ' + libelle);
  await att(600);
};
const choisir = (selecteur, rang = 0) => p.evaluate((s, i) => { const ed = window.EditeurPagesAcep.instance; ed.select(ed.getWrapper().find(s)[i]); }, selecteur, rang).then(() => att(300));
const sousOnglet = (nom) => p.evaluate((n) => document.querySelector(`[data-sous-onglet="${n}"]`).click(), nom).then(() => att(250));
const visible = (s) => p.evaluate((x) => { const e = document.querySelector(x); return Boolean(e && e.offsetParent !== null && getComputedStyle(e).display !== 'none'); }, s);

try {
  await aller('/admin/login');
  await p.type('input[type="email"]', EMAIL);
  await p.type('input[type="password"]', MDP);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);

  await aller('/admin/pages/create');
  for (const [nom, valeur] of [['titre', 'Essai Elementor'], ['slug', SLUG]]) {
    await p.waitForSelector(`[id="form.${nom}"]`, { visible: true });
    await p.$eval(`[id="form.${nom}"]`, (el, v) => { el.value = v; el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true })); }, valeur);
    await att(300);
  }
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2', timeout: 60000 }), p.evaluate(() => [...document.querySelectorAll('button')].find((b) => /^Créer$/.test(b.innerText.trim())).click())]);
  await attendreEditeur();
  const urlEditeur = p.url();

  // Mise en page : section vide → colonnes 1/3 + 2/3 dans son contenu ; zones vides signalées
  await cliquerBloc('Section vide');
  const zoneSection = await p.evaluate(() => getComputedStyle(window.EditeurPagesAcep.instance.Canvas.getDocument().querySelector('section > .wrap'), '::before').content);
  verifier(/Déposez un bloc ici/.test(zoneSection), 'Section vide : zone de dépôt signalée');
  await cliquerBloc('Colonnes 1/3 et 2/3');
  const colonnes = await p.evaluate(() => {
    const ed = window.EditeurPagesAcep.instance;
    const grille = ed.getWrapper().find('[data-colonnes]')[0];
    const doc = ed.Canvas.getDocument();
    return { dansSection: grille?.parent()?.getClasses().includes('wrap'), type: grille?.get('type'), cols: grille?.components().map((c) => c.get('type')),
      vide: getComputedStyle(doc.querySelector('[data-colonne]'), '::before').content, largeurs: [...doc.querySelectorAll('[data-colonne]')].map((c) => Math.round(c.getBoundingClientRect().width)) };
  });
  verifier(colonnes.dansSection && colonnes.type === 'acep-colonnes' && colonnes.cols?.join() === 'acep-colonne,acep-colonne', `Colonnes posées dans la section (${colonnes.cols})`);
  verifier(/Déposez un bloc ici/.test(colonnes.vide) && colonnes.largeurs[1] > colonnes.largeurs[0] * 1.7, `Colonnes vides signalées, 1/3 et 2/3 (${colonnes.largeurs.join(' / ')} px)`);

  // Colonne 1 : sous-titre et bouton posés dedans au clic
  await choisir('[data-colonne]', 0);
  await cliquerBloc('Sous-titre');
  await choisir('[data-colonne]', 0);
  await cliquerBloc('Bouton');
  const dansColonne = await p.evaluate(() => window.EditeurPagesAcep.instance.getWrapper().find('[data-colonne]')[0].components().length);
  verifier(dansColonne === 2, `Bloc ajouté au clic dans la colonne sélectionnée (${dansColonne} éléments)`);

  // Panneau à onglets : Contenu (Type de texte), Style, Avancé
  const sousTitre = await p.evaluate(() => { const ed = window.EditeurPagesAcep.instance; return ed.getWrapper().find('[data-colonne]')[0].find('h2,h3,h4')[0]?.get('tagName'); });
  await choisir(`[data-colonne] ${sousTitre}`);
  await sousOnglet('contenu');
  const traitsTexte = await p.evaluate(() => [...document.querySelectorAll('#ed-traits .gjs-label')].map((l) => l.textContent.trim()));
  verifier(traitsTexte.includes('Type de texte'), `Onglet Contenu : « Type de texte » (${traitsTexte.join(', ')})`);
  await sousOnglet('style');
  const style = { couleurs: await visible('#ed-styles .gjs-sm-sector__couleurs'), espacements: await visible('#ed-styles .gjs-sm-sector__espacements') };
  await sousOnglet('avance');
  const avance = { couleurs: await visible('#ed-styles .gjs-sm-sector__couleurs'), dimensions: await visible('#ed-styles .gjs-sm-sector__dimensions'), visibilite: await visible('#ed-visibilite') };
  verifier(style.couleurs && !style.espacements, 'Onglet Style : couleurs, sans les espacements');
  verifier(!avance.couleurs && avance.dimensions && avance.visibilite, 'Onglet Avancé : dimensions et visibilité, sans les couleurs');
  await capture('onglet-avance');

  // Style sur ordinateur, puis changement du niveau du titre : la couleur suit
  await p.evaluate((t) => { const ed = window.EditeurPagesAcep.instance; ed.getSelected().addStyle({ color: 'rgb(200, 30, 30)' }); }, sousTitre);
  await sousOnglet('contenu');
  await p.evaluate(() => { const s = document.querySelector('#ed-traits select'); s.value = 'h4'; s.dispatchEvent(new Event('change', { bubbles: true })); });
  await att(500);
  const apresType = await p.evaluate(() => {
    const ed = window.EditeurPagesAcep.instance;
    const h4 = ed.getWrapper().find('[data-colonne] h4')[0];
    return { h4: Boolean(h4), choisi: ed.getSelected() === h4, couleur: h4 && getComputedStyle(h4.getEl()).color };
  });
  verifier(apresType.h4 && apresType.choisi && apresType.couleur === 'rgb(200, 30, 30)', `Type de texte → h4, style gardé (${apresType.couleur})`);

  // Bouton : style « Contour vert »
  await choisir('[data-colonne] a');
  await sousOnglet('contenu');
  const bouton = await p.evaluate(() => {
    const s = [...document.querySelectorAll('#ed-traits .gjs-trt-trait')].find((t) => /Style du bouton/.test(t.textContent))?.querySelector('select');
    if (!s) return null;
    const option = [...s.options].find((o) => /Contour/.test(o.textContent));
    s.value = option.value; s.dispatchEvent(new Event('change', { bubbles: true }));
    return window.EditeurPagesAcep.instance.getSelected().getClasses();
  });
  verifier(bouton && bouton.includes('border-brand') && !bouton.includes('bg-brand'), `Bouton : style « Contour vert » (${bouton?.join(' ')})`);
  await p.evaluate(() => { const ed = window.EditeurPagesAcep.instance; const a = ed.getSelected(); a.addAttributes({ href: '/contact' }); a.components('Nous écrire'); });

  // Appareil : téléphone choisi dans l'onglet Style → barre du haut et cadre suivent ; style écrit pour le téléphone
  await sousOnglet('style');
  await p.evaluate(() => document.querySelector('[data-sous-panneau="style"] [data-appareil="telephone"]').click());
  await att(700);
  const appareil = await p.evaluate(() => ({
    barre: document.querySelector('.ed-barre [data-appareil="telephone"]').classList.contains('on'),
    aide: document.querySelector('[data-sous-panneau="style"] .ed-appareil-aide').textContent,
    largeur: Math.round(window.EditeurPagesAcep.instance.Canvas.getFrameEl().getBoundingClientRect().width),
  }));
  verifier(appareil.barre && /Téléphone/.test(appareil.aide) && appareil.largeur <= 400, `Appareil Téléphone : barre et cadre synchronisés (${appareil.largeur} px)`);
  await choisir('[data-colonne] h4');
  await p.evaluate(() => window.EditeurPagesAcep.instance.getSelected().addStyle({ 'font-size': '15px' }));
  const css = await p.evaluate(() => window.EditeurPagesAcep.instance.getCss());
  verifier(/@media \(max-width: ?600px\)[^}]*\{[^}]*font-size:15px/.test(css.replace(/\s+/g, ' ').replace(/: /g, ':')), 'Style réglé pour le téléphone seulement (@media max-width 600px)');

  // Avancé : masquer le bouton sur téléphone (transparent dans l'éditeur)
  await choisir('[data-colonne] a');
  await sousOnglet('avance');
  await p.evaluate(() => { const c = document.querySelector('#ed-visibilite input[data-masquer="st-masquer-tel"]'); c.click(); });
  await att(300);
  const masque = await p.evaluate(() => { const a = window.EditeurPagesAcep.instance.getSelected(); return { classe: a.getClasses().includes('st-masquer-tel'), opacite: getComputedStyle(a.getEl()).opacity }; });
  verifier(masque.classe && masque.opacite === '0.35', `Masquer sur téléphone : classe posée, transparent dans l'éditeur (${masque.opacite})`);
  await capture('telephone');

  // Retour à l'ordinateur ; dimensions : hauteur minimale de la colonne 2
  await p.evaluate(() => document.querySelector('.ed-barre [data-appareil="ordinateur"]').click());
  await att(600);
  await choisir('[data-colonne]', 1);
  await p.evaluate(() => window.EditeurPagesAcep.instance.getSelected().addStyle({ 'min-height': '200px' }));
  const hauteur = await p.evaluate(() => Math.round(window.EditeurPagesAcep.instance.getWrapper().find('[data-colonne]')[1].getEl().getBoundingClientRect().height));
  verifier(hauteur >= 199, `Dimensions : hauteur minimale appliquée (${hauteur} px)`);

  // Vidéo dans la colonne 2 : aperçu demandé au serveur
  await cliquerBloc('Vidéo (YouTube ou Vimeo)');
  const posee = await p.evaluate(() => window.EditeurPagesAcep.instance.getWrapper().find('[data-colonne]')[1].find('[data-acep-bloc="video"]').length);
  verifier(posee === 1, 'Bloc Vidéo posé dans la colonne sélectionnée');
  await p.evaluate((v) => window.EditeurPagesAcep.instance.getWrapper().find('[data-acep-bloc="video"]')[0].addAttributes({ 'data-adresse': v, 'data-titre': 'Présentation d’ACEP' }), VIDEO);
  await p.waitForFunction(() => window.EditeurPagesAcep.instance.Canvas.getDocument().querySelector('[data-acep-bloc="video"] [data-video] button'), { timeout: 20000 });
  verifier(true, 'Vidéo : aperçu affiché (cadre « Lire la vidéo »)');

  // ---- Groupe P2-a : gestes (gestes.js) ----
  const cadreEl = await (await p.$('.gjs-frame')).contentFrame();
  const touche = async (...touches) => { for (const t of touches) await p.keyboard.down(t); for (const t of [...touches].reverse()) await p.keyboard.up(t); await att(400); };
  const nbH4 = () => p.evaluate(() => window.EditeurPagesAcep.instance.getWrapper().find('[data-colonne] h4').length);

  // Noms lisibles dans Calques
  await p.evaluate(() => document.querySelector('.ed-onglets [data-onglet="calques"]').click());
  await att(400);
  const noms = await p.$$eval('#ed-calques .gjs-layer-name', (l) => l.map((x) => x.textContent.trim()));
  verifier(['Colonne 1', 'Colonnes (2)'].every((n) => noms.includes(n)) && noms.some((n) => n.startsWith('Titre H4 : ')) && noms.some((n) => n === 'Bouton : Nous écrire') && noms.some((n) => n.startsWith('Bloc de données : Vidéo')),
    `Calques : noms lisibles (${noms.slice(0, 9).join(' | ')})`);

  // Ctrl+D, Ctrl+Z, Ctrl+Y
  await choisir('[data-colonne] h4');
  await touche('Control', 'd');
  const apresD = await nbH4();
  await touche('Control', 'z');
  const apresZ = await nbH4();
  await touche('Control', 'y');
  const apresY = await nbH4();
  await touche('Control', 'z');
  verifier(apresD === 2 && apresZ === 1 && apresY === 2 && (await nbH4()) === 1, `Ctrl+D duplique, Ctrl+Z annule, Ctrl+Y rétablit (${apresD}, ${apresZ}, ${apresY})`);

  // Échap : élément parent
  await choisir('[data-colonne] h4');
  await touche('Escape');
  const parent = await p.evaluate(() => window.EditeurPagesAcep.instance.getSelected()?.get('type'));
  verifier(parent === 'acep-colonne', `Échap : élément parent choisi (${parent})`);

  // Clic droit : copier le style du titre, le coller sur le bouton, puis le réinitialiser
  const clicDroit = async (s) => { const el = await cadreEl.$(s); await el.click({ button: 'right' }); await att(300); };
  const menuItem = (libelle) => p.evaluate((l) => { const b = [...document.querySelectorAll('.ed-menu:not([hidden]) button')].find((x) => x.textContent.startsWith(l)); if (b && !b.disabled) b.click(); return b ? !b.disabled : null; }, libelle);
  await clicDroit('[data-colonne] h4');
  const entrees = await p.$$eval('.ed-menu:not([hidden]) button', (b) => b.map((x) => x.querySelector('span').textContent));
  verifier(['Copier', 'Dupliquer', 'Copier le style', 'Coller le style', 'Réinitialiser le style', 'Verrouiller', 'Voir dans Calques', 'Supprimer'].every((e) => entrees.includes(e)), `Clic droit : menu de l’élément (${entrees.length} entrées)`);
  await menuItem('Copier le style');
  await clicDroit('[data-colonne] a');
  await menuItem('Coller le style');
  await att(300);
  const couleurBouton = () => p.evaluate(() => getComputedStyle(window.EditeurPagesAcep.instance.getWrapper().find('[data-colonne] a')[0].getEl()).color);
  const colle = await couleurBouton();
  await clicDroit('[data-colonne] a');
  await menuItem('Réinitialiser le style');
  await att(600);
  const efface = await couleurBouton();
  verifier(colle === 'rgb(200, 30, 30)' && efface !== colle, `Copier / coller / réinitialiser le style (${colle} → ${efface})`);

  // Verrouiller (clic droit), cadenas dans Calques, plus sélectionnable dans la page ; déverrouiller par Calques
  await clicDroit('[data-colonne] h4');
  await menuItem('Verrouiller');
  await att(300);
  // (élément verrouillé : pointer-events coupés, clic aux coordonnées comme la souris)
  const boite = await p.evaluate(() => { const ed = window.EditeurPagesAcep.instance; const r = ed.getWrapper().find('[data-colonne] h4')[0].getEl().getBoundingClientRect(); const c = ed.Canvas.getFrameEl().getBoundingClientRect(); return { x: c.left + r.left + 10, y: c.top + r.top + r.height / 2 }; });
  await p.mouse.click(boite.x, boite.y);
  await att(300);
  const apresVerrou = await p.evaluate(() => { const ed = window.EditeurPagesAcep.instance; return { verrou: ed.getWrapper().find('[data-colonne] h4')[0].get('locked'), choisi: ed.getSelected()?.get('tagName') }; });
  await p.evaluate(() => document.querySelector('.ed-onglets [data-onglet="calques"]').click());
  await att(400);
  const ligneVerrou = await p.evaluateHandle(() => [...document.querySelectorAll('#ed-calques [data-toggle-select]')].find((l) => l.textContent.includes('🔒')));
  verifier(apresVerrou.verrou && apresVerrou.choisi !== 'h4' && ligneVerrou.asElement(), `Verrouillé : cadenas dans Calques, non sélectionnable dans la page (${apresVerrou.choisi})`);
  await ligneVerrou.evaluate((l) => { l.scrollIntoView(); const r = l.getBoundingClientRect(); l.dispatchEvent(new MouseEvent('contextmenu', { bubbles: true, cancelable: true, clientX: r.left + 20, clientY: r.top + 5 })); });
  await att(300);
  await menuItem('Déverrouiller');
  await att(300);
  verifier(await p.evaluate(() => !window.EditeurPagesAcep.instance.getWrapper().find('[data-colonne] h4')[0].get('locked')), 'Déverrouillé depuis Calques (clic droit)');

  // Ctrl+P (panneau), Ctrl+Maj+M (appareil), Ctrl+I (Calques), Ctrl+? (aide)
  await p.evaluate(() => document.querySelector('.ed-onglets [data-onglet="blocs"]').click());
  const largeur = () => p.evaluate(() => Math.round(window.EditeurPagesAcep.instance.Canvas.getFrameEl().getBoundingClientRect().width));
  const l0 = await largeur();
  await touche('Control', 'p');
  const sansPanneau = { panneau: await visible('.ed-panneau'), l: await largeur() };
  await touche('Control', 'p');
  verifier(!sansPanneau.panneau && sansPanneau.l > l0 + 200 && (await visible('.ed-panneau')), `Ctrl+P : panneau masqué puis rétabli (page ${l0} → ${sansPanneau.l} px)`);
  await touche('Control', 'Shift', 'M');
  const app1 = await p.evaluate(() => window.EditeurPagesAcep.instance.getDevice());
  await touche('Control', 'Shift', 'M');
  await touche('Control', 'Shift', 'M');
  const app3 = await p.evaluate(() => window.EditeurPagesAcep.instance.getDevice());
  verifier(app1 === 'tablette' && app3 === 'ordinateur', `Ctrl+Maj+M : appareil suivant (${app1}, puis ${app3})`);
  await touche('Control', 'i');
  verifier(await p.evaluate(() => !document.querySelector('[data-panneau="calques"]').hidden), 'Ctrl+I : Calques ouverts');
  await p.evaluate(() => document.dispatchEvent(new KeyboardEvent('keydown', { key: '?', ctrlKey: true, shiftKey: true, bubbles: true })));
  await att(300);
  const aide = await p.evaluate(() => window.EditeurPagesAcep.instance.Modal.isOpen() && document.querySelectorAll('.ed-raccourcis tr').length);
  verifier(aide >= 10, `Ctrl+? : fenêtre des raccourcis (${aide} lignes)`);
  await capture('raccourcis');
  await p.evaluate(() => window.EditeurPagesAcep.instance.Modal.close());

  // Indicateur, enregistrement, rechargement
  const etat = await p.$eval('#etat-editeur', (e) => e.textContent);
  verifier(/Modifications non enregistrées/.test(etat), `Indicateur : « ${etat} »`);
  await p.evaluate(() => window.EditeurPagesAcep.instance.runCommand('acep-enregistrer'));
  await p.waitForFunction(() => /Enregistré à/.test(document.getElementById('etat-editeur').textContent), { timeout: 20000 });
  verifier(true, 'Enregistré : indicateur remplacé par « Enregistré à … »');
  await p.goto(urlEditeur, { waitUntil: 'networkidle2' });
  await attendreEditeur();
  const recharge = await p.evaluate(() => {
    const ed = window.EditeurPagesAcep.instance;
    const w = ed.getWrapper();
    return { h4: w.find('[data-colonne] h4').length, masque: w.find('.st-masquer-tel').length, video: w.find('[data-acep-bloc="video"]')[0]?.getAttributes()['data-adresse'], types: w.find('[data-colonne]').map((c) => c.get('type')).join(), etat: document.getElementById('etat-editeur').textContent };
  });
  verifier(recharge.h4 === 1 && recharge.masque === 1 && recharge.video === VIDEO && recharge.types === 'acep-colonne,acep-colonne' && !/non enregistr/.test(recharge.etat), `Après rechargement : tout est retrouvé (${JSON.stringify(recharge)})`);

  // Publication
  await p.evaluate(() => { const ed = window.EditeurPagesAcep.instance; ed.getWrapper().find('[data-colonne] h4')[0].components('Notre accompagnement'); });
  const reponse = p.waitForResponse((r) => r.url().includes('/contenu') && r.request().method() === 'POST', { timeout: 30000 });
  await p.evaluate(() => window.EditeurPagesAcep.instance.runCommand('acep-publier'));
  const r = await reponse;
  const corps = await r.json().catch(() => ({}));
  verifier(r.status() === 200, `Page publiée (${r.status()} ${corps.problemes ? corps.problemes.join(' ; ') : ''})`);

  // Page publique, ordinateur
  await p.goto(SITE + '/' + SLUG, { waitUntil: 'networkidle2' });
  const publique = await p.evaluate(() => {
    const cols = [...document.querySelectorAll('[data-colonne]')].map((c) => Math.round(c.getBoundingClientRect().width));
    const h4 = document.querySelector('[data-colonne] h4');
    const a = [...document.querySelectorAll('[data-colonne] a')].find((x) => /Nous écrire/.test(x.textContent));
    return { cols, couleur: h4 && getComputedStyle(h4).color, bouton: a && getComputedStyle(a).display, bord: a && getComputedStyle(a).borderTopWidth, video: Boolean(document.querySelector('[data-video] button')), iframeAvant: document.querySelectorAll('iframe').length };
  });
  verifier(publique.cols.length === 2 && publique.cols[1] > publique.cols[0] * 1.7, `Public : colonnes 1/3 et 2/3 (${publique.cols.join(' / ')} px)`);
  verifier(publique.couleur === 'rgb(200, 30, 30)', `Public : couleur du titre (${publique.couleur})`);
  verifier(publique.bouton !== 'none' && publique.bord === '2px', `Public : bouton visible sur ordinateur, style contour (${publique.bord})`);
  verifier(publique.video && publique.iframeAvant === 0, 'Public : vidéo en cadre neutre, rien de chargé de YouTube avant le clic');
  await p.click('[data-video] button');
  await att(500);
  const iframe = await p.evaluate(() => document.querySelector('[data-video] iframe')?.getAttribute('src') || '');
  verifier(iframe.startsWith('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'), `Public : lecteur chargé au clic (${iframe})`);
  await capture('public-ordinateur');

  // Page publique, téléphone : bouton masqué, titre en 15 px, colonnes l'une sous l'autre
  await p.setViewport({ width: 390, height: 844, isMobile: true, hasTouch: true });
  await p.goto(SITE + '/' + SLUG, { waitUntil: 'networkidle2' });
  const tel = await p.evaluate(() => {
    const a = [...document.querySelectorAll('[data-colonne] a')].find((x) => /Nous écrire/.test(x.textContent));
    const cols = [...document.querySelectorAll('[data-colonne]')].map((c) => c.getBoundingClientRect());
    return { bouton: a && getComputedStyle(a).display, taille: getComputedStyle(document.querySelector('[data-colonne] h4')).fontSize, empile: cols[1].top >= cols[0].bottom - 1, deborde: document.documentElement.scrollWidth > innerWidth };
  });
  verifier(tel.bouton === 'none', `Téléphone : bouton masqué (${tel.bouton})`);
  verifier(tel.taille === '15px', `Téléphone : taille du titre propre au téléphone (${tel.taille})`);
  verifier(tel.empile && !tel.deborde, 'Téléphone : colonnes l’une sous l’autre, pas de débordement');
  await capture('public-telephone');

  verifier(err.length === 0, 'Aucune erreur JavaScript ni erreur 500' + (err.length ? ' — ' + err.join(' | ') : ''));
} catch (e) {
  echecs++;
  console.log('ÉCHEC  ' + e.message);
  await capture('erreur').catch(() => {});
} finally {
  await nav.close();
  supprimer();
}
console.log(echecs ? `\n${echecs} échec(s). Captures : ${CAPTURES}` : `\nTout est bon. Captures : ${CAPTURES}`);
process.exit(echecs ? 1 : 0);
