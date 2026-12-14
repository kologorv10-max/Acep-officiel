/**
 * Contrôle du groupe P3-c de doc/AUDIT_EDITEUR.md (sections partagées, export et import) dans un vrai navigateur, avec
 * le compte de .env : une section enregistrée comme partagée depuis une page (remplacée par son repère), modifiée dans
 * son propre éditeur, posée dans une autre page à jour, détachée en copie libre ; page publique à jour ; import d'un
 * fichier de modèles par l'écran Sections modèles. Pages et modèles d'essai supprimés à la fin.
 *
 *   node tests/navigateur/editeur-sections.mjs        (SITE= autre adresse)
 */
import puppeteer from 'puppeteer-core';
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const env = Object.fromEntries(readFileSync(new URL('../../.env', import.meta.url), 'utf8').split(/\r?\n/)
  .filter((l) => /^[A-Z_]+=/.test(l)).map((l) => { const i = l.indexOf('='); return [l.slice(0, i), l.slice(i + 1).replace(/^"|"$/g, '')]; }));
const EMAIL = process.env.ADMIN_EMAIL || env.ADMIN_EMAIL;
const MDP = process.env.ADMIN_PASSWORD || env.ADMIN_PASSWORD;
const SLUGS = ['essai-controle-sections-a', 'essai-controle-sections-b'];
const NOM = 'Bandeau partagé essai contrôle';
const CAPTURES = join(tmpdir(), 'acep-officiel-sections');
mkdirSync(CAPTURES, { recursive: true });
const att = (ms) => new Promise((r) => setTimeout(r, ms));
let echecs = 0;
const verifier = (v, l) => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l}`); };
const artisan = (code) => execFileSync('php', ['artisan', 'tinker', '--execute=' + code], { cwd: new URL('../..', import.meta.url), env: { ...process.env, XDEBUG_MODE: 'off' } }).toString().trim();
const supprimer = () => artisan(`App\\Models\\PageSite::withTrashed()->whereIn('slug', ['${SLUGS.join("','")}'])->get()->each->forceDelete(); App\\Models\\SectionModele::where('nom', 'like', '${NOM}%')->delete();`);
supprimer();
const ids = SLUGS.map((slug, i) => Number(artisan(`echo App\\Models\\PageSite::create(['slug' => '${slug}', 'titre' => ['fr' => 'Essai sections ${i + 1}']])->id;`).split('\n').pop()));

const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
const p = await nav.newPage();
await p.setViewport({ width: 1440, height: 900 });
const err = [];
p.on('pageerror', (e) => err.push(e.message));
p.on('response', (r) => r.status() >= 500 && err.push(r.status() + ' ' + r.url()));
const fenetres = [];
p.on('dialog', (d) => { fenetres.push(d.type()); d.type() === 'prompt' ? d.accept(NOM) : d.accept(); });
const capture = (nom) => p.screenshot({ path: join(CAPTURES, nom + '.png') });
const ed = (fn, ...a) => p.evaluate(fn, ...a);
const ouvrir = async (adresse) => {
  await p.goto(adresse, { waitUntil: 'networkidle2', timeout: 90000 });
  await p.waitForFunction(() => window.EditeurPagesAcep?.instance?.getWrapper?.(), { timeout: 30000 });
  await att(1300);
  await ed(() => window.EditeurPagesAcep.instance.Modal.close());
  await att(200);
};
const cliquerBloc = async (libelle) => {
  await ed(() => document.querySelector('.ed-onglets [data-onglet="blocs"]').click());
  await att(150);
  const ok = await ed((l) => { const b = [...document.querySelectorAll('#ed-blocs .gjs-block')].find((x) => x.querySelector('.gjs-block-label')?.textContent.trim() === l); b?.click(); return Boolean(b); }, libelle);
  if (!ok) throw new Error('Bloc introuvable : ' + libelle);
  await att(900);
};
const texteApercu = () => ed(() => window.EditeurPagesAcep.instance.getWrapper().find('[data-acep-bloc="section"]').map((c) => c.getEl().textContent.replace(/\s+/g, ' ').trim()).join(' | '));

try {
  await p.goto(SITE + '/admin/login', { waitUntil: 'networkidle2' });
  await p.type('input[type="email"]', EMAIL);
  await p.type('input[type="password"]', MDP);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('button[type="submit"]')]);

  // 1. Page A : une section enregistrée comme partagée → remplacée par son repère
  await ouvrir(`${SITE}/admin/pages/${ids[0]}/editeur`);
  await cliquerBloc('Section vide');
  await cliquerBloc('Titre de section');
  await ed(() => { const e = window.EditeurPagesAcep.instance; e.select(e.getWrapper().components().at(0)); });
  await att(300);
  await ed(() => window.EditeurPagesAcep.instance.runCommand('acep-enregistrer-partagee'));
  await att(2500);
  const apres = await ed(() => { const w = window.EditeurPagesAcep.instance.getWrapper(); return { reperes: w.find('[data-acep-bloc="section"]').length, sections: w.find('section').length, nom: w.find('[data-acep-bloc="section"]')[0]?.getName() }; });
  const apercu1 = await texteApercu();
  verifier(fenetres.join() === 'prompt' && apres.reperes === 1 && /Titre de la section/.test(apercu1), `Enregistrée comme partagée : repère posé (${JSON.stringify(apres)}), aperçu « ${apercu1.slice(0, 40)} »`);
  const traits = await ed(() => [...document.querySelectorAll('#ed-traits .gjs-trt-trait')].map((t) => t.textContent.trim()));
  verifier(traits.some((t) => /Modifier la section partagée/.test(t)) && traits.some((t) => /Détacher/.test(t)), `Réglages du repère : ${traits.join(' | ')}`);
  const bloc = await ed((n) => [...document.querySelectorAll('#ed-blocs .gjs-block-label')].map((l) => l.textContent.trim()).find((t) => t.includes(n)), NOM);
  verifier(bloc === '⟳ ' + NOM, `Bloc proposé : « ${bloc} »`);
  await capture('repere-page-a');
  await ed(() => window.EditeurPagesAcep.instance.runCommand('acep-enregistrer'));
  await att(2000);
  const sectionId = Number(artisan(`echo App\\Models\\SectionModele::where('nom', '${NOM}')->value('id');`).split('\n').pop());

  // 2. Éditeur de la section : titre modifié, enregistré pour toutes les pages
  await ouvrir(`${SITE}/admin/sections-modeles/${sectionId}/editeur`);
  const barre = await ed(() => [...document.querySelectorAll('.ed-droite .ed-btn')].map((b) => b.textContent.trim()));
  verifier(barre.includes('Enregistrer (toutes les pages)') && !barre.includes('Publier') && !barre.includes('Historique'), `Barre de l’éditeur de section : ${barre.join(', ')}`);
  await ed(() => { const t = window.EditeurPagesAcep.instance.getWrapper().find('h2')[0]; t.components('Offre partagée essai'); });
  await att(200);
  const reponse = p.waitForResponse((r) => r.url().includes(`/sections-modeles/${sectionId}/contenu`));
  await ed(() => window.EditeurPagesAcep.instance.runCommand('acep-enregistrer'));
  const r = await reponse;
  const message = (await r.json()).message;
  verifier(r.status() === 200 && /le contenu qui l’utilise est à jour/.test(message), `Section enregistrée : ${message}`);
  await capture('editeur-section');

  // 3. Page B : la section posée depuis les blocs est la version à jour, puis détachée en copie libre
  await ouvrir(`${SITE}/admin/pages/${ids[1]}/editeur`);
  await cliquerBloc('⟳ ' + NOM);
  await att(800);
  const apercu2 = await texteApercu();
  verifier(/Offre partagée essai/.test(apercu2), `Page B : section partagée à jour (« ${apercu2.slice(0, 40)} »)`);
  await ed(() => { const e = window.EditeurPagesAcep.instance; e.select(e.getWrapper().find('[data-acep-bloc="section"]')[0]); e.runCommand('acep-detacher-section'); });
  await att(600);
  const detachee = await ed(() => { const w = window.EditeurPagesAcep.instance.getWrapper(); return { reperes: w.find('[data-acep-bloc="section"]').length, titre: w.find('h2')[0]?.getEl().textContent.trim(), modifiable: w.find('h2')[0]?.get('editable') !== false }; });
  verifier(detachee.reperes === 0 && detachee.titre === 'Offre partagée essai' && detachee.modifiable, `Détachée : copie modifiable dans la page (${JSON.stringify(detachee)})`);
  await capture('detachee-page-b');

  // 4. Page publique A : version à jour de la section
  artisan(`App\\Models\\PageSite::find(${ids[0]})->publier('fr');`);
  await p.goto(`${SITE}/${SLUGS[0]}`, { waitUntil: 'networkidle2' });
  const publique = await ed(() => ({ titre: document.querySelector('main h2, .page-editeur h2')?.textContent.trim(), repere: document.documentElement.innerHTML.includes('data-acep-bloc') }));
  verifier(publique.titre === 'Offre partagée essai' && !publique.repere, `Page publique : « ${publique.titre} », aucun repère visible`);

  // 5. Écran Sections modèles : colonne Usage, import d'un fichier
  await p.goto(`${SITE}/admin/sections-modeles`, { waitUntil: 'networkidle2' });
  const usage = await ed((n) => [...document.querySelectorAll('tr')].find((tr) => tr.textContent.includes(n))?.textContent.replace(/\s+/g, ' '), NOM);
  verifier(/Partagée · 1 contenu/.test(usage || ''), `Liste : ${usage?.match(/Partagée[^A-Z]*/)?.[0]}`);
  const fichier = join(CAPTURES, 'modeles.json');
  writeFileSync(fichier, JSON.stringify({ format: 'acep-modeles', version: 1, modeles: [{ nom: NOM + ' importé', genre: 'section', partage: false, html: '<section><h2>Importé</h2></section>', css: '' }] }));
  await ed(() => [...document.querySelectorAll('button')].find((b) => b.textContent.includes('Importer des modèles')).click());
  await p.waitForSelector('.fi-modal-window input[type="file"]', { timeout: 10000 });
  const entree = await p.$('.fi-modal-window input[type="file"]');
  await entree.uploadFile(fichier);
  // Fichier envoyé (FilePond) et bouton disponible avant de valider
  await p.waitForSelector('.filepond--item[data-filepond-item-state="processing-complete"]', { timeout: 20000 });
  await att(800);
  // Vrai clic (les boutons de Filament attendent la fin de l'envoi du fichier)
  const valider = await p.evaluateHandle(() => [...document.querySelectorAll('.fi-modal-window button')].filter((b) => /^Importer\b/.test(b.textContent.replace(/\s+/g, ' ').trim())).at(-1));
  await valider.click();
  await p.waitForFunction(() => [...document.querySelectorAll('.fi-no-notification')].some((n) => /Modèle importé|Import impossible/.test(n.textContent)), { timeout: 15000 }).catch(() => {});
  const importe = artisan(`echo App\\Models\\SectionModele::where('nom', '${NOM} importé')->count();`).split('\n').pop();
  verifier(importe === '1', `Import par l’écran : ${importe} modèle créé`);
  await capture('liste-sections');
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
