/**
 * Contrôle des formulaires du site dans un vrai navigateur (étape 5), avec l'anti-robot de .env (clés de test de
 * Cloudflare en local) :
 *   1. chaque formulaire est rempli et envoyé pour de vrai (« Être rappelé » du tiroir et des fiches, crédit avec pièce
 *      jointe, compte, contact, signalement, candidature avec CV) : numéro du serveur dans l'encadré de confirmation ;
 *   2. erreur renvoyée par le serveur affichée sous le champ, saisie conservée ;
 *   3. suivi d'un dossier par numéro et téléphone (et refus avec un autre téléphone) ;
 *   4. back office (compte ADMIN_EMAIL / ADMIN_PASSWORD de .env) : dossiers listés, « Faire avancer » avec un message au
 *      client, visible ensuite au suivi public ; pièce jointe téléchargeable ; candidature listée.
 *
 *   node tests/navigateur/formulaires.mjs
 *
 * Les dossiers d'essai portent le nom « Essai automatique » : les supprimer ensuite
 * (php artisan tinker --execute="App\Models\Demande::where('nom','Essai automatique')->get()->each->delete(); …").
 */
import puppeteer from 'puppeteer-core';
import { readFileSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const env = Object.fromEntries(readFileSync(new URL('../../.env', import.meta.url), 'utf8').split(/\r?\n/)
  .filter((l) => /^[A-Z_]+=/.test(l)).map((l) => { const i = l.indexOf('='); return [l.slice(0, i), l.slice(i + 1).replace(/^"|"$/g, '')]; }));
const NOM = 'Essai automatique';
const TEL = '+226 70 12 34 56';
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };

// Petit PDF valide (pièce jointe et CV)
const PDF = join(tmpdir(), 'acep-essai-piece.pdf');
writeFileSync(PDF, '%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj 3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 200]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n');

const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
const p = await nav.newPage();
p.on('dialog', (d) => d.accept().catch(() => {})); // formulaire modifié non enregistré : quitter
await p.setViewport({ width: 1366, height: 900 });
const err = [];
p.on('pageerror', (e) => err.push(e.message));
p.on('response', (r) => r.status() >= 500 && err.push(r.status() + ' ' + r.url()));
const aller = async (chemin) => { await p.goto(SITE + chemin, { waitUntil: 'networkidle2', timeout: 90000 }); await att(300); };

const remplir = (form, valeurs) => p.evaluate((form, valeurs) => {
  const f = document.getElementById(form);
  for (const [nom, v] of Object.entries(valeurs)) {
    const el = f.elements[nom];
    if (el instanceof RadioNodeList) { const r = [...el].find((x) => x.value === v); r.checked = true; r.dispatchEvent(new Event('change', { bubbles: true })); continue; }
    if (el.type === 'checkbox') el.checked = v; else if (el.tagName === 'SELECT' && v === '*') el.selectedIndex = [...el.options].findIndex((o) => o.value) ; else el.value = v;
    el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true }));
  }
}, form, valeurs);
const joindre = async (form, nom) => { const el = await p.$(`#${form} input[name="${nom}"]`); await el.uploadFile(PDF); };

// Envoie le formulaire : réponse du serveur et numéro affiché dans l'encadré de confirmation
async function envoyer(form, route, prefixe, libelle) {
  const [rep] = await Promise.all([
    p.waitForResponse((r) => r.url().endsWith('/formulaires/' + route) && r.request().method() === 'POST', { timeout: 40000 }),
    p.$eval(`#${form} button[type="submit"]`, (b) => b.click()),
  ]);
  await att(600);
  const etat = await p.evaluate((form) => {
    const f = document.getElementById(form);
    const ok = f.dataset.success ? document.querySelector(f.dataset.success) : (f.parentElement.querySelector('[data-success]') || f.closest('[data-panel],section').querySelector('[data-success]'));
    return { cache: f.hidden, visible: ok && !ok.hidden, numero: ok && ok.querySelector('[data-ref]').textContent.trim(), le: ok && ok.querySelector('[data-when]') && ok.querySelector('[data-when]').textContent.trim(), alerte: (f.querySelector('[data-form-alert]') || {}).textContent };
  }, form);
  const bon = rep.status() === 201 && etat.cache && etat.visible && new RegExp(`^${prefixe}-\\d{4}-\\d{6}$`).test(etat.numero) && /\d{4} à \d+h\d\d/.test(etat.le || '');
  verifier(bon, `${libelle} : envoyé (${rep.status()}), numéro ${etat.numero || '—'}, enregistré le ${etat.le || '—'}${bon ? '' : ' / ' + (etat.alerte || '')}`);
  return etat.numero;
}

const numeros = {};

// 1. « Être rappelé » : tiroir (accueil)
await aller('/');
verifier(await p.evaluate(() => !!document.querySelector('link[data-turnstile*="challenges.cloudflare.com/turnstile"]') && !!document.querySelector('#cb-drawer .cf-turnstile')), 'Anti-robot Cloudflare Turnstile présent (clés de .env)');
await p.evaluate(() => document.querySelector('[data-callback]').click());
await att(400);
await remplir('cb-drawer', { nom: NOM, telephone: TEL, activite: 'commerce', agence: '*', email: 'essai@exemple.bf' });
numeros.rappel = await envoyer('cb-drawer', 'rappel', 'ACEP', 'Être rappelé (tiroir)');

// « Être rappelé » depuis le bandeau d'une fiche produit (maquette définitive : le tiroir, activité de la fiche cochée)
await aller('/produits/credit-tpe');
await p.evaluate(() => document.querySelector('section [data-callback="commerce"]').click());
await att(400);
verifier(await p.evaluate(() => document.querySelector('#cb-drawer input[name="activite"]:checked')?.value) === 'commerce', 'Tiroir ouvert depuis la fiche : activité de la fiche cochée');
await remplir('cb-drawer', { nom: NOM, telephone: TEL, activite: 'artisanat', agence: '*' });
numeros.rappelFiche = await envoyer('cb-drawer', 'rappel', 'ACEP', 'Être rappelé (fiche Crédit TPE)');

// 2. Demande de crédit avec pièce jointe
await aller('/demande?produit=Cr%C3%A9dit%20TPE&montant=2500000&duree=24');
await remplir('dca', { objet: 'Achat de stock pour la rentrée scolaire', activite: 'Boutique Essai', secteur: 'commerce', anciennete: '3+', formalisation: 'rccm', agence: '*', prenom: 'Awa', nom: NOM, telephone: TEL, email: 'essai@exemple.bf', eligibilite: true, consentement: true });
verifier(await p.$eval('#dca-montant', (e) => e.value) === '2500000' && await p.$eval('#dca-duree_mois', (e) => e.value) === '24', 'Demande de crédit pré-remplie depuis le simulateur (montant, durée)');
// Formulaire en étapes (audit) : une étape incomplète ne passe pas, puis « Continuer » jusqu'à la dernière
const etape = () => p.$eval('#dca', (f) => [...f.children].filter((e) => e.tagName === 'FIELDSET').findIndex((e) => !e.hidden) + 1);
const continuer = async () => { await p.click('#dca [data-etape="1"]'); await att(400); };
await p.$eval('#dca-objet', (e) => { e.value = ''; }); await continuer();
verifier(await etape() === 1 && await p.$eval('#dca-objet', (e) => e.getAttribute('aria-invalid') === 'true'), 'Étape 1 incomplète : on y reste, champ signalé');
await remplir('dca', { objet: 'Achat de stock pour la rentrée scolaire' });
await continuer(); await continuer();
verifier(await etape() === 3, 'Formulaire de crédit : étape 3 sur 3');
await joindre('dca', 'cnib');
numeros.credit = await envoyer('dca', 'credit', 'CRE', 'Demande de crédit (avec CNIB en PDF)');

// Ouverture de compte
await p.evaluate(() => document.querySelector('[data-tab="compte"]').click());
await att(300);
await remplir('doa', { type_personne: 'physique', produit_compte: 'mbeog', agence: '*', prenom: 'Awa', nom: NOM, telephone: TEL, ville: 'Ouagadougou', consentement: true });
numeros.compte = await envoyer('doa', 'compte', 'CPT', 'Ouverture de compte');

// Session expirée : le script demande un nouveau jeton et renvoie de lui-même
await p.goto(SITE + '/contact', { waitUntil: 'networkidle2' });
await remplir('ct', { nom: NOM, telephone: TEL, message: 'Bonjour, page restée ouverte toute la nuit.', consentement: true });
await p.$$eval('input[name="_token"]', (l) => l.forEach((i) => { i.value = 'expire'; }));
const etats = []; const suivreEnvoi = (r) => r.url().endsWith('/formulaires/contact') && etats.push(r.status()); p.on("response", suivreEnvoi);
await p.$eval('#ct button[type="submit"]', (b) => b.click());
for (let i = 0; i < 80 && etats.length < 2; i++) await att(500);
p.off("response", suivreEnvoi);
verifier(etats.join() === '419,201', `Session expirée : renvoyé avec un nouveau jeton (${etats.join(', ')})`);

// 3. Contact, puis signalement : d'abord une erreur du serveur (agence inconnue), puis l'envoi corrigé
await aller('/contact');
await remplir('ct', { nom: NOM, telephone: TEL, message: 'Bonjour, je souhaite des informations sur vos horaires.', consentement: true });
numeros.contact = await envoyer('ct', 'contact', 'CT', 'Message de contact');

await p.evaluate(() => { const s = document.querySelector('#rec select[name="agence"]'); s.add(new Option('Agence fermée', 'agence-inexistante')); });
await remplir('rec', { nom: NOM, telephone: TEL, agence: 'agence-inexistante', objet: 'frais', description: 'Des frais prélevés deux fois sur mon compte.', consentement: true });
const [rep422] = await Promise.all([
  p.waitForResponse((r) => r.url().endsWith('/formulaires/signalement'), { timeout: 40000 }),
  p.$eval('#rec button[type="submit"]', (b) => b.click()),
]);
await att(500);
const erreur = await p.evaluate(() => ({
  sousChamp: (document.querySelector('#rec select[name="agence"]').closest('[data-field]').querySelector('.err-msg') || {}).textContent,
  alerte: document.querySelector('#rec [data-form-alert]').hidden ? '' : document.querySelector('#rec [data-form-alert]').textContent,
  saisie: document.querySelector('#rec [name="description"]').value,
  formulaireVisible: !document.getElementById('rec').hidden,
}));
verifier(rep422.status() === 422 && /liste/.test(erreur.sousChamp || '') && /corriger/.test(erreur.alerte) && erreur.saisie.startsWith('Des frais') && erreur.formulaireVisible,
  `Erreur du serveur affichée sous le champ (« ${erreur.sousChamp} »), saisie conservée`);
await remplir('rec', { agence: '*' });
await joindre('rec', 'piece');
numeros.signalement = await envoyer('rec', 'signalement', 'REC', 'Signalement (avec photo ou document)');

// Candidature spontanée avec CV
await aller('/recrutements');
await remplir('cand', { offre: 'spontanee', prenom: 'Awa', nom: NOM, email: 'essai@exemple.bf', telephone: TEL, consentement: true });
await joindre('cand', 'cv');
numeros.candidature = await envoyer('cand', 'candidature', 'CAND', 'Candidature spontanée (CV en PDF)');

// 4. Suivi du dossier de crédit : bon téléphone, puis mauvais téléphone
const suivre = async (numero, tel) => {
  await aller('/demande#suivi');
  await p.$eval('#track-ref', (e, v) => { e.value = v; }, numero);
  await p.$eval('#track-tel', (e, v) => { e.value = v; }, tel);
  await Promise.all([p.waitForResponse((r) => r.url().endsWith('/formulaires/suivi'), { timeout: 30000 }), p.$eval('form[data-track] button', (b) => b.click())]);
  await att(400);
  return p.$eval('[data-track-result]', (e) => (e.hidden ? '' : e.innerText));
};
let suivi = await suivre(numeros.credit, '70123456');
verifier(suivi.includes(numeros.credit) && suivi.includes('Demande de crédit') && /Reçue/.test(suivi) && !suivi.includes(NOM), `Suivi du dossier ${numeros.credit} : « Reçue », sans donnée personnelle`);
suivi = await suivre(numeros.credit, '70000000');
verifier(/Aucun dossier ne correspond/.test(suivi), 'Suivi refusé avec un autre téléphone');

// 5. Back office
await aller('/admin/login');
await p.type('input[type="email"]', env.ADMIN_EMAIL);
await p.type('input[type="password"]', env.ADMIN_PASSWORD);
await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);
await aller('/admin/demandes');
let t = await p.evaluate(() => document.body.innerText);
verifier(['rappel', 'rappelFiche', 'credit', 'compte', 'contact', 'signalement'].every((k) => t.includes(numeros[k])) && t.includes('Relation client'), 'Relation client › Demandes : les 6 dossiers listés');

const lien = await p.$$eval('a[href*="/admin/demandes/"]', (a, n) => a.find((x) => x.closest('tr') && x.closest('tr').innerText.includes(n))?.href, numeros.credit);
await p.goto(lien, { waitUntil: 'networkidle2' });
await att(500);
t = await p.evaluate(() => document.body.innerText);
const attendus = ['Boutique Essai', '2 500 000 FCFA', 'Plus de 3 ans', 'acep-essai-piece.pdf'];
verifier(attendus.every((a) => t.includes(a)), 'Fiche du dossier de crédit : réponses en clair, pièce jointe' + (attendus.every((a) => t.includes(a)) ? '' : ' (absent : ' + attendus.filter((a) => !t.includes(a)).join(', ') + ')'));
const fichier = await p.$eval('a[href*="/admin/fichiers/"]', (a) => a.href);
const telechargement = await p.evaluate(async (u) => { const r = await fetch(u); const b = await r.arrayBuffer(); return { s: r.status, debut: new TextDecoder().decode(b.slice(0, 5)) }; }, fichier);
verifier(telechargement.s === 200 && telechargement.debut === '%PDF-', 'Pièce jointe téléchargeable depuis le back office');

// Faire avancer : « En étude » avec un message au client
await p.evaluate(() => [...document.querySelectorAll('button')].find((b) => b.innerText.trim() === 'Faire avancer').click());
await p.waitForSelector('.fi-modal-window textarea', { visible: true });
await att(300);
await p.evaluate(() => {
  const sel = document.querySelector('.fi-modal-window select');
  if (sel) { sel.value = 'en_cours'; sel.dispatchEvent(new Event('change', { bubbles: true })); }
});
const choixNatif = await p.$('.fi-modal-window select');
if (!choixNatif) {
  // liste déroulante de Filament (native(false))
  await p.evaluate(() => document.querySelector('.fi-modal-window .fi-select-input-btn, .fi-modal-window [role="combobox"], .fi-modal-window button.fi-fo-select-btn')?.click());
  await att(400);
  await p.evaluate(() => [...document.querySelectorAll('.fi-modal-window [role="option"], .fi-modal-window li')].find((o) => o.innerText.trim() === 'En étude')?.click());
  await att(300);
}
await p.type('.fi-modal-window textarea', 'Votre dossier est à l’étude, un conseiller vous appelle cette semaine.');
await Promise.all([
  p.waitForResponse((r) => r.url().includes('/livewire') && r.request().method() === 'POST', { timeout: 30000 }),
  p.evaluate(() => [...document.querySelectorAll('.fi-modal-window button')].find((b) => /^(Valider|Envoyer|Confirmer|Soumettre)$/.test(b.innerText.trim())).click()),
]);
await att(1200);
t = await p.evaluate(() => document.body.innerText);
verifier(t.includes('Votre dossier est à l’étude') && t.includes('Visible du client'), 'Faire avancer : étape « En étude » ajoutée à l’historique');

suivi = await suivre(numeros.credit, TEL);
verifier(/En étude/.test(suivi) && suivi.includes('Votre dossier est à l’étude'), 'Suivi public : nouvelle étape et message du conseiller');

await aller('/admin/candidatures');
t = await p.evaluate(() => document.body.innerText);
verifier(t.includes(numeros.candidature) && t.includes('Candidature spontanée'), 'Recrutement › Candidatures : candidature listée');

verifier(err.length === 0, 'Aucune erreur JavaScript ni erreur 500' + (err.length ? ' : ' + err.join(' | ') : ''));
console.log('\nNuméros :', JSON.stringify(numeros));
await nav.close();
console.log(echecs ? `\n${echecs} contrôle(s) en échec` : '\nTout est bon.');
process.exit(echecs ? 1 : 0);
