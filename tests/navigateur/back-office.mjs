/**
 * Contrôle du back office dans un vrai navigateur, avec le compte de .env (ADMIN_EMAIL / ADMIN_PASSWORD) :
 * connexion, écrans Agences, FAQ et Paramètres du site (sans erreur JavaScript ni 500), modification d'une agence
 * et d'un paramètre vérifiée sur le site public, puis remise des valeurs d'origine ; listes et éditeurs des actualités
 * et des fiches (4d) ; menus, textes du site et couleurs modifiés puis remis, lisibilité dans l'éditeur (4e).
 * Captures dans le dossier temporaire.
 *
 *   npm run controle:admin        (SITE= autre adresse)
 */
import puppeteer from 'puppeteer-core';
import { readFileSync, mkdirSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const env = Object.fromEntries(readFileSync(new URL('../../.env', import.meta.url), 'utf8').split(/\r?\n/)
  .filter((l) => /^[A-Z_]+=/.test(l)).map((l) => { const i = l.indexOf('='); return [l.slice(0, i), l.slice(i + 1).replace(/^"|"$/g, '')]; }));
const EMAIL = process.env.ADMIN_EMAIL || env.ADMIN_EMAIL;
const MDP = process.env.ADMIN_PASSWORD || env.ADMIN_PASSWORD;
const CAPTURES = join(tmpdir(), 'acep-officiel-admin');
mkdirSync(CAPTURES, { recursive: true });
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };

const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
const p = await nav.newPage();
await p.setViewport({ width: 1366, height: 900 });
p.on('dialog', (d) => d.accept().catch(() => {})); // formulaire modifié non enregistré : quitter
const err = [];
p.on('pageerror', (e) => err.push(e.message));
p.on('response', (r) => r.status() >= 500 && err.push(r.status() + ' ' + r.url()));

const aller = async (chemin) => { await p.goto(SITE + chemin, { waitUntil: 'networkidle2', timeout: 90000 }); await att(400); };
const capture = (nom) => p.screenshot({ path: join(CAPTURES, nom + '.png'), fullPage: true });
const texte = () => p.evaluate(() => document.body.innerText);
const champ = async (nom, valeur) => {
  const s = `[id="form.${nom}"]`;
  await p.waitForSelector(s, { visible: true });
  // Valeur posée d'un coup (la frappe touche par touche se mélange avec les mises à jour de Livewire), puis événements
  await p.$eval(s, (el, v) => {
    el.value = v;
    el.dispatchEvent(new Event('input', { bubbles: true }));
    el.dispatchEvent(new Event('change', { bubbles: true }));
  }, valeur);
  await att(300);
  const lu = await p.$eval(s, (el) => el.value);
  if (lu !== valeur) throw new Error(`Champ ${nom} : « ${lu} » au lieu de « ${valeur} »`);
};
const enregistrer = async () => {
  await Promise.all([
    p.waitForResponse((r) => r.url().includes('/livewire') && r.request().method() === 'POST', { timeout: 30000 }).catch(() => null),
    p.evaluate(() => [...document.querySelectorAll('button')].find((b) => /^(Enregistrer|Sauvegarder)/.test(b.innerText.trim()) && b.offsetParent).click()),
  ]);
  await att(1200);
};

// Connexion
await aller('/admin/login');
await p.type('input[type="email"]', EMAIL);
await p.type('input[type="password"]', MDP);
await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);
verifier(new URL(p.url()).pathname === '/admin', 'Connexion au back office');
const menu = await texte();
verifier(['Contenus', 'Produits et services', 'Agences', 'FAQ', 'Réglages', 'Paramètres du site'].every((m) => menu.includes(m)), 'Menu : Contenus (Produits et services, Agences, FAQ), Réglages (Paramètres du site)');

// Agences
await aller('/admin/agences');
let t = await texte();
verifier(t.includes('Pissy') && t.includes('Bobo-Dioulasso') && t.includes('GPS vérifié'), 'Liste des agences');
await capture('agences');
const lien = await p.$$eval('a[href*="/admin/agences/"][href$="/edit"]', (a) => a.map((x) => x.href));
await p.goto(lien[0], { waitUntil: 'networkidle2' });
await att(400);
const nomAvant = await p.$eval('[id="form.nom"]', (el) => el.value);
await capture('agence-fiche');
await champ('nom', nomAvant + ' Essai');
await enregistrer();
const ficheUrl = p.url();
await aller('/agences');
verifier((await p.content()).includes(nomAvant + ' Essai'), `Agence renommée visible sur /agences (« ${nomAvant} Essai »)`);
await p.goto(ficheUrl, { waitUntil: 'networkidle2' }); await att(400);
await champ('nom', nomAvant);
await enregistrer();
await aller('/agences');
// La carte affiche le nom court (« Zaca » et non « Zaca (siège) ») : Agence::nomCourt()
const nomCarte = nomAvant.replace(/\s*\((siège|siege|head office)\)\s*$/i, '');
verifier((await p.content()).includes(`"nom":"${nomCarte}",`) && !(await p.content()).includes(nomAvant + ' Essai'), `Nom d’origine remis exactement (« ${nomAvant} »)`);

// Produits et services
const onglet = async (nom) => {
  await p.evaluate((n) => [...document.querySelectorAll('[role="tab"], button')].find((b) => b.innerText.trim() === n).click(), nom);
  await att(500);
};
await aller('/admin/produits');
t = await texte();
verifier(['Crédit TPE', 'Épargne Projet « Djigui »', 'Attestations et services', 'Dans le menu'].every((x) => t.includes(x)), 'Liste des produits et services (11 fiches)');
await capture('produits');
const fiches = await p.$$eval('a[href*="/admin/produits/"][href$="/edit"]', (a) => a.map((x) => x.href));
await p.goto(fiches.find((h) => h.includes('/credit-pme/')), { waitUntil: 'networkidle2' }); await att(400);
await capture('produit-entete');
// Fiche passée dans l'éditeur (étape 4d) : le corps se modifie dans l'éditeur, les Réglages gardent 3 onglets
const ongletsAttendus = ['En-tête', 'Simulateur et rappel', 'Menus et référencement'];
verifier((await p.$$eval('[role="tab"]', (b) => b.map((x) => x.innerText.trim()))).join('|') === ongletsAttendus.join('|'), 'Réglages de la fiche : 3 onglets (le corps est dans l’éditeur)');
verifier((await texte()).includes('Modifier la fiche avec l’éditeur'), 'Réglages de la fiche : bouton « Modifier la fiche avec l’éditeur »');
await onglet('Menus et référencement');
const accrocheAvant = await p.$eval('[id="form.accroche_menu"]', (el) => el.value);
await champ('accroche_menu', 'Essai de menu');
await enregistrer();
const produitUrl = p.url();
await aller('/');
verifier((await p.$eval('header', (h) => h.innerHTML)).includes('Essai de menu'), 'Ligne du menu modifiée visible dans l’en-tête du site');
await p.goto(produitUrl, { waitUntil: 'networkidle2' }); await att(400);
await onglet('Menus et référencement');
await champ('accroche_menu', accrocheAvant);
await enregistrer();
await aller('/');
const entete = await p.$eval('header', (h) => h.innerHTML);
verifier(!entete.includes('Essai de menu') && entete.includes(accrocheAvant), `Ligne du menu d’origine remise (« ${accrocheAvant} »)`);
await aller('/admin/produits/create');
verifier((await p.$$('[role="tab"]')).length === 6, 'Nouvelle fiche : 6 onglets (contenu de départ du corps)');
await onglet('Questions');
verifier((await p.$$('[id^="form.faq."]')).length === 0 && (await texte()).includes('Ajouter une question'), 'Nouvelle fiche : aucune question vide imposée');
verifier((await texte()).includes('Nouvelle fiche produit'), 'Titre « Nouvelle fiche produit »');
await capture('produit-creation');

// FAQ
await aller('/admin/faq');
t = await texte();
// Nombre de questions non figé (18 au départ, 52 après l'ajout des questions officielles) : la liste a des lignes
verifier(t.includes('Thème') && /sur \d+ résultats|\d+ résultats?/.test(t), 'Liste de la FAQ');
await capture('faq');
await aller('/admin/faq/create');
verifier((await texte()).includes('Icône'), 'Formulaire de création d’une question');

// Paramètres du site
await aller('/admin/parametres');
const telAvant = await p.$eval('[id="form.telephone"]', (el) => el.value);
await capture('parametres');
await champ('telephone', '+226 25 00 00 00');
await enregistrer();
await aller('/contact');
verifier((await texte()).includes('+226 25 00 00 00'), 'Téléphone modifié visible sur /contact');
await aller('/admin/parametres');
await champ('telephone', telAvant);
await enregistrer();
await aller('/contact');
verifier((await texte()).includes(telAvant), `Téléphone d’origine remis (${telAvant})`);
await aller('/admin/parametres');
await p.evaluate(() => [...document.querySelectorAll('[role="tab"], button')].find((b) => b.innerText.trim() === 'Horaires').click());
await att(500);
// Heure de fermeture réelle (16:30 depuis les horaires officiels), lue avant l'essai : « 16:30 » s'affiche « 16h30 » sur le site
const fermetureAvant = (await p.$eval('[id="form.heure_fermeture"]', (el) => el.value)).replace(':', 'h');
await champ('heure_fermeture', '16h');
await enregistrer();
const refus = (await texte()).includes('HH:MM') && (await p.$eval('[id="form.heure_fermeture"]', (el) => el.value)) === '16h';
await capture('parametres-heure-refusee');
verifier(refus, 'Heure « 16h » refusée avec le message du format HH:MM');
await aller('/contact');
verifier((await texte()).includes(fermetureAvant), `Horaires du site inchangés après le refus (${fermetureAvant})`);

// Délai de retard des demandes (Paramètres › Suivi des demandes) : 5 jours, visible au tableau de bord, 40 refusé, puis 2
const delai = async (n) => { await aller('/admin/parametres'); await onglet('Suivi des demandes'); await champ('delai_retard_jours', String(n)); await enregistrer(); };
await delai(5);
await aller('/admin');
verifier((await texte()).includes('plus de 5 jours'), 'Délai de retard réglé à 5 jours : repris par le tableau de bord');
await delai(40);
verifier((await texte()).includes('30'), 'Délai de 40 jours refusé (30 au plus)');
await delai(2);
await aller('/admin');
verifier((await texte()).includes('plus de 2 jours'), 'Délai remis à 2 jours');

// Actualités, documents, offres d'emploi (étape 3c)
await aller('/admin/actualites');
t = await texte();
verifier(t.includes('Dîner gala des 10 ans') && t.includes('Lancement des nouvelles couleurs'), 'Liste des actualités (6 articles repris)');
await capture('actualites');
const articles = await p.$$eval('a[href*="/admin/actualites/"][href$="/edit"]', (a) => a.map((x) => x.href));
await p.goto(articles.find((h) => h.includes('/don-de-sang/')) || articles[0], { waitUntil: 'networkidle2' }); await att(400);
const resumeAvant = await p.$eval('[id="form.resume"]', (el) => el.value);
await champ('resume', 'Résumé d’essai du contrôle');
await enregistrer();
const articleUrl = p.url();
await aller('/actualites');
verifier((await texte()).includes('Résumé d’essai du contrôle'), 'Résumé modifié visible sur la page Actualités');
await p.goto(articleUrl, { waitUntil: 'networkidle2' }); await att(400);
await capture('actualite-edition');
await champ('resume', resumeAvant);
await enregistrer();
await aller('/actualites');
t = await texte();
verifier(!t.includes('Résumé d’essai du contrôle') && t.includes(resumeAvant), 'Résumé d’origine remis');
await aller('/admin/actualites/create');
verifier((await texte()).includes('Nouvelle actualité') && (await texte()).includes('l’éditeur visuel, qui s’ouvre après « Créer »'), 'Création d’une actualité : le texte s’écrit ensuite dans l’éditeur visuel');

// Étape 4d : listes à la façon de WordPress et éditeur visuel des actualités et des fiches
await aller('/admin/actualites');
t = await texte();
verifier(['Toutes', 'Publiées', 'Brouillons', 'Programmées', 'Corbeille'].every((o) => t.includes(o)), 'Actualités : onglets Toutes, Publiées, Brouillons, Programmées, Corbeille');
verifier((await p.$$('.acep-wp-actions a[href$="/editeur"]')).length >= 6, 'Actualités : lien « Modifier avec l’éditeur » sur chaque ligne');
const editeurs = { article: await p.$eval('.acep-wp-actions a[href$="/editeur"]', (a) => a.href) };
await aller('/admin/produits');
t = await texte();
verifier(['Crédit', 'Épargne', 'Services', 'Brouillons', 'Corbeille'].every((o) => t.includes(o)), 'Produits et services : onglets par rubrique, Brouillons, Corbeille');
editeurs.fiche = SITE + '/admin/produits/credit-tpe/editeur';
for (const [type, adresse] of Object.entries(editeurs)) {
  await p.goto(adresse, { waitUntil: 'networkidle2' });
  await p.waitForFunction(() => window.EditeurPagesAcep?.instance?.getWrapper(), { timeout: 60000 });
  await att(2000);
  const etat = await p.evaluate(() => {
    const ed = window.EditeurPagesAcep.instance;
    const familles = [...new Set(ed.Blocks.getAll().map((b) => b.get('category')?.label || b.get('category')?.id || b.get('category')))];
    return { html: ed.getHtml(), familles, classe: ed.getWrapper().getAttributes().class, barre: document.querySelector('.ed-barre').innerText };
  });
  await capture('editeur-' + type);
  if (type === 'article') {
    verifier(etat.classe.includes('texte-riche') && etat.html.length > 500, 'Éditeur d’une actualité : texte chargé dans la colonne .texte-riche');
    verifier(!etat.familles.some((f) => /Données|Simulateurs|Sections ACEP/.test(f)), 'Éditeur d’une actualité : blocs de texte et d’images seulement (' + etat.familles.join(', ') + ')');
  } else {
    // « Être rappelé » n'est plus un bloc du corps depuis la maquette définitive : bouton du bandeau de la fiche (tiroir)
    verifier(etat.html.includes('data-acep-bloc="simulateur-fiche"'), 'Éditeur d’une fiche : simulateur en bloc relié aux données');
    verifier(etat.familles.some((f) => /Simulateurs/.test(f)), 'Éditeur d’une fiche : tous les blocs proposés');
  }
  verifier(/Historique/.test(etat.barre) && /Publier/.test(etat.barre), `Éditeur (${type}) : barre avec Historique et Publier`);
}
await aller('/admin/documents');
t = await texte();
verifier(t.includes('Dépliant « Nos offres »') && t.includes('PDF, 921 Ko') && t.includes('Téléchargements'), 'Liste des documents (fichier, taille, compteur)');
await capture('documents');
await aller('/admin/offres-emploi');
t = await texte();
verifier(t.includes('Chargé(e) de recouvrement') && t.includes('Clôturée'), 'Liste des offres d’emploi (groupe Recrutement)');
verifier(t.includes('Recrutement'), 'Groupe « Recrutement » dans le menu');
await capture('offres');

// Étape 4e : Apparence › Menus, Apparence › Textes du site, couleurs du site (modifiés puis remis)
await aller('/admin/menus');
t = await texte();
verifier(['Menu principal', 'Pied de page : colonne 1', 'Apparence', 'Textes du site'].every((x) => t.includes(x)), 'Apparence › Menus : 4 menus ; entrées Apparence et Textes du site dans le menu');
const menus = [...new Set(await p.$$eval('a[href*="/admin/menus/"][href$="/edit"]', (a) => a.map((x) => x.href)))];
await p.goto(menus[0], { waitUntil: 'networkidle2' });
t = await texte();
verifier(t.includes('Crédit  →  /credit') || (t.includes('Crédit') && t.includes('sous-menu de 2 éléments')), 'Menu principal : éléments repliés avec leur sous-menu');
await capture('menu-principal');
await p.goto(menus[1], { waitUntil: 'networkidle2' });
await champ('titre', 'Crédit Essai');
await enregistrer();
await aller('/faq');
verifier((await p.content()).includes('aria-label="Crédit Essai"'), 'Titre de colonne du pied de page modifié visible sur le site');
await p.goto(menus[1], { waitUntil: 'networkidle2' });
await champ('titre', 'Crédit');
await enregistrer();
await aller('/faq');
verifier((await p.content()).includes('aria-label="Crédit" data-acc') && !(await p.content()).includes('Crédit Essai'),'Titre d’origine remis (« Crédit »)');

const actionModale = async (ligne, action) => {
  await p.evaluate((ligne, action) => {
    const tr = [...document.querySelectorAll('tr')].find((r) => r.innerText.includes(ligne));
    [...tr.querySelectorAll('button')].find((b) => b.innerText.trim() === action).click();
  }, ligne, action);
  await p.waitForSelector('.fi-modal-window', { visible: true });
  await att(500);
};
await aller('/admin/textes-du-site');
await p.type('input[type="search"]', 'Aller au contenu');
await att(1500);
await actionModale('Aller au contenu', 'Modifier');
await p.$eval('.fi-modal-window textarea', (el) => { el.value = 'Passer au contenu'; el.dispatchEvent(new Event('input', { bubbles: true })); });
await att(300);
await p.evaluate(() => [...document.querySelectorAll('.fi-modal-window button')].find((b) => b.innerText.trim() === 'Enregistrer').click());
await att(1500);
await aller('/credit');
verifier((await p.content()).includes('class="skip">Passer au contenu</a>'), 'Textes du site : texte modifié visible sur le site');
await aller('/admin/textes-du-site');
await p.type('input[type="search"]', 'Aller au contenu');
await att(1500);
await capture('textes-du-site');
await actionModale('Aller au contenu', 'Rétablir l’origine');
await p.evaluate(() => [...document.querySelectorAll('.fi-modal-window button')].find((b) => /Confirmer/.test(b.innerText)).click());
await att(1500);
await aller('/credit');
verifier((await p.content()).includes('class="skip">Aller au contenu</a>'), 'Textes du site : texte d’origine rétabli');

await aller('/admin/parametres');
await onglet('Couleurs');
// Comme une personne : le champ ouvre la palette, la couleur est saisie, la palette se ferme (Filament envoie alors la
// valeur et l'aperçu est redessiné)
const couleur = async (nom, valeur, attendu) => {
  await p.click(`[id="form.${nom}"]`);
  await att(300);
  await champ(nom, valeur);
  await p.keyboard.press('Escape');
  await p.mouse.click(700, 140);
  return p.waitForFunction((t) => document.body.innerText.includes(t), { timeout: 10000 }, attendu).then(() => true, () => false);
};
// Couleurs libres (10/12/2026) : une paire peu lisible est signalée, plus refusée
verifier(await couleur('couleur_secondaire', '#7A1F5C', 'Conseil de lisibilité'), 'Couleurs : paire peu lisible signalée dans l’aperçu (sans refus)');
const apercuLisible = await couleur('couleur_secondaire', '#F2B705', 'Associations lisibles');
await capture('couleurs');
verifier(apercuLisible, 'Couleurs : paire lisible acceptée dans l’aperçu');
await enregistrer();
await aller('/credit');
verifier((await p.content()).includes('--color-mint:#F2B705'), 'Couleurs : couleur secondaire appliquée au site');
const fondBouton = await p.evaluate(() => getComputedStyle(document.querySelector('.bg-mint')).backgroundColor);
verifier(fondBouton === 'rgb(242, 183, 5)', `Couleurs : élément .bg-mint repeint (${fondBouton})`);
await aller('/admin/parametres');
await onglet('Couleurs');
await p.evaluate(() => [...document.querySelectorAll('button')].find((b) => b.innerText.trim() === 'Rétablir les couleurs d’ACEP').click());
await att(1500);
await enregistrer();
await aller('/credit');
verifier(!(await p.content()).includes('--color-mint:'), 'Couleurs : charte ACEP rétablie (aucun style ajouté)');

// Éditeur : réglages Couleur du texte / du fond et lisibilité (rien n'est enregistré)
await p.goto(editeurs.article, { waitUntil: 'networkidle2' });
await p.waitForFunction(() => window.EditeurPagesAcep?.instance?.getWrapper(), { timeout: 60000 });
await att(1500);
const couleurs = await p.evaluate(async () => {
  const ed = window.EditeurPagesAcep.instance;
  const para = ed.getWrapper().find('p').find((c) => c.getEl()?.innerText.trim().length > 20);
  ed.select(para);
  await new Promise((r) => setTimeout(r, 300));
  // Couleurs libres : pastilles des couleurs du site, sélecteur et code couleur
  const options = [...document.querySelectorAll('#ed-styles .acep-couleur')].map((c) => [...c.querySelectorAll('.acep-pastille')].map((o) => o.title).join(',') + (c.querySelector('input[type=color]') ? ',libre' : ''));
  const lisible = window.AcepLisibilite();
  para.addStyle({ color: 'var(--color-ink)', 'background-color': 'var(--color-brand-deep)' });
  await new Promise((r) => setTimeout(r, 600));
  const illisible = window.AcepLisibilite();
  const message = document.getElementById('ed-lisibilite').innerText;
  para.addStyle({ color: 'var(--color-mint)' });
  await new Promise((r) => setTimeout(r, 600));
  const repris = window.AcepLisibilite();
  return { options, lisible, illisible, message, repris };
});
verifier(couleurs.options.length >= 2 && couleurs.options.every((o) => o.includes('Couleur principale') && o.includes('Secondaire pâle') && o.endsWith('libre')), 'Éditeur : couleurs du site et couleur libre proposées (texte, fond, bordure)');
verifier(couleurs.lisible?.ratio >= 4.5 && couleurs.illisible?.ratio < 4.5 && /Peu lisible/.test(couleurs.message) && couleurs.repris?.ratio >= 4.5,
  `Éditeur : lisibilité calculée (${couleurs.lisible?.ratio.toFixed(1)} → ${couleurs.illisible?.ratio.toFixed(1)} → ${couleurs.repris?.ratio.toFixed(1)})`);
await capture('editeur-couleurs');
await aller('/admin');

// Produits et services › Grilles des simulateurs (étape 6a) : nouvelle version datée de demain (à venir), taux modifié, le site
// garde le taux en vigueur ; puis la version à venir est supprimée (état d'origine)
await aller('/admin/grilles-simulateurs');
t = await texte();
verifier(t.includes('En vigueur') && t.includes('Officielle') && t.includes('jusqu’à 8,0 %') && t.includes('1,7867 % par mois'), 'Grilles des simulateurs : grilles en vigueur listées');
await p.evaluate(() => [...document.querySelectorAll('tr')].find((tr) => tr.innerText.includes('Simulateur de crédit'))
  .querySelector('button, a') && [...[...document.querySelectorAll('tr')].find((tr) => tr.innerText.includes('Simulateur de crédit')).querySelectorAll('button')].find((b) => b.innerText.includes('Nouvelle version')).click());
await p.waitForSelector('.fi-modal-window', { visible: true });
await att(500);
await Promise.all([
  p.waitForNavigation({ waitUntil: 'networkidle2', timeout: 30000 }),
  p.evaluate(() => [...document.querySelectorAll('.fi-modal-window button')].find((b) => /^(Envoyer|Valider|Confirmer|Soumettre)$/.test(b.innerText.trim())).click()),
]);
await att(600);
const urlVersion = p.url();
verifier(/\/admin\/grilles-simulateurs\/\d+\/edit$/.test(urlVersion) && (await texte()).includes('À venir'), 'Nouvelle version créée (à venir), ouverte pour modification');
await champ('parametres.taux_mensuel', '1.5');
await enregistrer();
await aller('/admin/grilles-simulateurs');
t = await texte();
verifier(t.includes('À venir') && t.includes('1,5 % par mois'), 'Version à venir à 1,5 % par mois listée');
await capture('grilles-simulateurs');
await aller('/credit');
verifier((await texte()).includes('taux de 1,7867 % par mois hors taxes'), 'Site : le taux en vigueur reste appliqué avant la date d’effet');
await aller(new URL(urlVersion).pathname);
await p.evaluate(() => [...document.querySelectorAll('button')].find((b) => b.innerText.trim() === 'Supprimer').click());
await p.waitForSelector('.fi-modal-window', { visible: true });
await att(400);
await Promise.all([
  p.waitForNavigation({ waitUntil: 'networkidle2', timeout: 30000 }),
  p.evaluate(() => [...document.querySelectorAll('.fi-modal-window button')].find((b) => b.innerText.trim() === 'Supprimer').click()),
]);
await att(500);
verifier(!(await texte()).includes('À venir'), 'Version à venir supprimée (grilles d’origine)');

verifier(!err.length, 'Aucune erreur JavaScript ni erreur 500' + (err.length ? ' : ' + err.join(' | ') : ''));
await nav.close();
console.log(echecs ? `\n${echecs} échec(s). Captures : ${CAPTURES}` : `\nTout est bon. Captures : ${CAPTURES}`);
process.exit(echecs ? 1 : 0);
