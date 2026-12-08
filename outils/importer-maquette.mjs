/*
 * Importe la maquette officielle v2 (maquette/) dans le site Laravel (site/) : une seule fois, comme le convertisseur
 * du projet Acep-Burkina, mais sans régénération permanente — après l'import, les vues Blade sont la référence.
 *
 *   node outils/importer-maquette.mjs            crée les fichiers absents, ne touche jamais une vue existante
 *   node outils/importer-maquette.mjs --forcer   réécrit les vues (ÉCRASE les modifications faites dans les vues)
 *
 * Produit :
 *   - site/resources/views/partials/{entete,pied,barre-mobile,assistant,tiroir-rappel}.blade.php (gabarit commun)
 *   - site/resources/views/pages/*.blade.php (contenu de <main> de chaque page)
 *   - site/resources/js/maquette/{data,site,pages}.js (scripts de la maquette ; pages.js = scripts propres à une page)
 *   - site/resources/css/maquette.css (styles communs de la maquette)
 *   - site/public/images/ (photos et logos de maquette/img)
 * Les liens entre pages deviennent des adresses Laravel (url()), les images des asset('images/…').
 * Les vues ET les scripts (data.js, site.js, pages.js) ne sont créés qu'une fois : modifiés depuis (notes de travail
 * retirées, agences vérifiées). Seuls maquette.css et les images sont recopiés à chaque lancement.
 */
import fs from 'node:fs';
import path from 'node:path';

const RACINE = path.resolve(path.dirname(new URL(import.meta.url).pathname.replace(/^\/([A-Za-z]:)/, '$1')), '..');
const MAQ = path.join(RACINE, 'maquette');
const SITE = path.join(RACINE, 'site');
const FORCER = process.argv.includes('--forcer');

/** Page de la maquette → vue Blade, adresse, rubrique du menu (lien actif), carte Leaflet. */
const PAGES = [
  { fichier: 'index.html', vue: 'accueil', chemin: '/', rubrique: '', leaflet: true },
  { fichier: 'credits.html', vue: 'credit', chemin: '/credit', rubrique: 'credit' },
  // Fiche Crédit TPE : remplacée par le modèle commun produits/fiche (ProduitController) ; plus de vue importée
  { fichier: 'credit-tpe.html', vue: null, chemin: '/produits/credit-tpe', rubrique: 'credit' },
  { fichier: 'epargne.html', vue: 'epargne', chemin: '/epargne', rubrique: 'epargne' },
  { fichier: 'services.html', vue: 'services', chemin: '/services', rubrique: 'services' },
  { fichier: 'a-propos.html', vue: 'qui-sommes-nous', chemin: '/qui-sommes-nous', rubrique: 'apropos' },
  { fichier: 'agences.html', vue: 'agences', chemin: '/agences', rubrique: 'agences', leaflet: true },
  { fichier: 'actualites.html', vue: 'actualites', chemin: '/actualites', rubrique: 'actualites' },
  { fichier: 'demande.html', vue: 'demande', chemin: '/demande', rubrique: '' },
];
const RUBRIQUES = { 'credits.html': 'credit', 'epargne.html': 'epargne', 'services.html': 'services', 'a-propos.html': 'apropos', 'agences.html': 'agences', 'actualites.html': 'actualites' };

const lire = (f) => fs.readFileSync(f, 'utf8');
const ecrire = (f, contenu, vue = false) => {
  fs.mkdirSync(path.dirname(f), { recursive: true });
  if (vue && fs.existsSync(f) && !FORCER) { console.log('  conservée :', path.relative(RACINE, f)); return; }
  fs.writeFileSync(f, contenu);
  console.log('  écrite    :', path.relative(RACINE, f));
};
const entre = (texte, debut, fin, inclure = false) => {
  const i = texte.indexOf(debut); if (i < 0) throw new Error('Repère absent : ' + debut);
  const j = texte.indexOf(fin, i + debut.length); if (j < 0) throw new Error('Repère absent : ' + fin);
  return inclure ? texte.slice(i, j + fin.length) : texte.slice(i + debut.length, j);
};

/** Liens et images de la maquette → Blade. */
function convertir(html) {
  const adresses = Object.fromEntries(PAGES.map((p) => [p.fichier, p.chemin]));
  html = html.replace(/href="([a-z0-9-]+\.html)((?:#|\?)[^"]*)?"/g, (m, fichier, suite = '') => {
    if (!(fichier in adresses)) throw new Error('Lien inconnu : ' + m);
    return `href="{{ url('${adresses[fichier]}') }}${suite}"`;
  });
  html = html.replace(/(src|href)="img\/([^"]+)"/g, (m, attr, f) => `${attr}="{{ asset('images/${f}') }}"`);
  if (/(?:src|href)="(?:img|assets)\//.test(html)) throw new Error('Chemin relatif non converti');
  return html;
}

/** Scripts en ligne : retirés des vues et réunis dans resources/js/maquette/pages.js (protégés par la présence de leur élément). */
const scriptsPages = [];
function extraireScripts(html, origine) {
  return html.replace(/<script>([\s\S]*?)<\/script>/g, (m, code) => {
    scriptsPages.push(`/* ${origine} */\n${code.trim()}`);
    return '';
  });
}

console.log('Import de la maquette v2' + (FORCER ? ' (--forcer : vues réécrites)' : ''));
const accueil = lire(path.join(MAQ, 'index.html'));

// ---- Gabarit commun (repris de l'accueil, identique sur toutes les pages hors lien actif du menu)
let entete = entre(accueil, '<a href="#main" class="skip">', '<main id="main">', true).replace('<main id="main">', '').trim();
// Lien actif du menu principal (ordinateur) : rubrique de la page, passée par le gabarit
entete = entete.replace(/<a href="([a-z-]+\.html)" class="relative (flex items-center gap-1|block) whitespace-nowrap px-3 py-2 text-ink hover:text-brand"/g, (m, fichier, disposition) => {
  const r = RUBRIQUES[fichier]; if (!r) return m;
  return `<a href="${fichier}" class="relative ${disposition} whitespace-nowrap px-3 py-2 {{ $lienMenu('${r}') }}" @if ($rubrique === '${r}') aria-current="page" @endif`;
});
if (!entete.includes("$lienMenu('credit')") || !entete.includes("$lienMenu('actualites')")) throw new Error('Liens du menu principal non reconnus');
entete = `{{-- En-tête et menu mobile (maquette officielle v2). $rubrique : rubrique de la page (lien actif). --}}
@php
  $lienMenu = fn (string $r) => $rubrique === $r
      ? 'text-brand font-semibold after:absolute after:inset-x-3 after:-bottom-[2px] after:h-[3px] after:rounded-full after:bg-mint'
      : 'text-ink hover:text-brand';
@endphp
` + convertir(entete) + '\n';

const apresMain = accueil.slice(accueil.indexOf('</main>') + '</main>'.length);
const bloc = (debut, fin) => convertir(entre(apresMain, debut, fin, true));
const pied = bloc('<footer', '</footer>');
const barre = bloc('<nav id="mobile-actions"', '</nav>');
const assistant = bloc('<div id="chatbot"', '\n</div>\n<div id="cb"').replace(/\n<div id="cb"$/, '');
const tiroir = convertir(apresMain.slice(apresMain.indexOf('<div id="cb"'), apresMain.indexOf('<script src="assets/data.js">')).trim());

const VUES = path.join(SITE, 'resources/views');
ecrire(path.join(VUES, 'partials/entete.blade.php'), entete, true);
ecrire(path.join(VUES, 'partials/pied.blade.php'), '{{-- Pied de page (maquette officielle v2) --}}\n' + pied + '\n', true);
ecrire(path.join(VUES, 'partials/barre-mobile.blade.php'), '{{-- Barre d\'actions mobile (maquette officielle v2) --}}\n' + barre + '\n', true);
ecrire(path.join(VUES, 'partials/assistant.blade.php'), '{{-- Assistant (chatbot) de la maquette : réponses de démonstration, branché sur la FAQ à une étape suivante --}}\n' + assistant + '\n', true);
ecrire(path.join(VUES, 'partials/tiroir-rappel.blade.php'), '{{-- Tiroir « Être rappelé » (maquette officielle v2) : formulaire de démonstration, branché sur le serveur à l\'étape des formulaires --}}\n' + tiroir + '\n', true);

// ---- Pages
for (const p of PAGES.filter((x) => x.vue)) {
  const html = lire(path.join(MAQ, p.fichier));
  const titre = entre(html, '<title>', '</title>').trim();
  const description = entre(html, '<meta name="description" content="', '"').trim();
  let corps = entre(html, '<main id="main">', '</main>').trim();
  corps = extraireScripts(corps, p.fichier);
  const fin = html.slice(html.indexOf('<script src="assets/site.js"></script>'));
  extraireScripts(fin, p.fichier + ' (fin de page)');
  const esc = (t) => t.replace(/'/g, "\\'");
  const vue = `@extends('layouts.site')

@section('titre', '${esc(titre)}')
@section('description', '${esc(description)}')
@section('rubrique', '${p.rubrique}')
${p.leaflet ? "@section('leaflet', '1')\n" : ''}
@section('contenu')
${convertir(corps)}
@endsection
`;
  ecrire(path.join(VUES, 'pages', p.vue + '.blade.php'), vue, true);
}

// ---- Styles, scripts, images
const CSS = path.join(SITE, 'resources/css');
ecrire(path.join(CSS, 'maquette.css'), '/* Styles communs de la maquette officielle v2 (assets/site.css), repris tels quels. Ajustements propres au site : app.css. */\n' + lire(path.join(MAQ, 'assets/site.css')).replace(/^\/\* ACEP Burkina — styles communs[^\n]*\n/, ''));
const JS = path.join(SITE, 'resources/js/maquette');
// data.js : comme une vue, créé une seule fois (agences corrigées le 08/12/2026 avec les données vérifiées : ne pas écraser)
ecrire(path.join(JS, 'data.js'), '/* Données de la maquette (assets/data.js) : remplacées par celles de la base au fil des étapes. */\n' + lire(path.join(MAQ, 'assets/data.js')), true);
ecrire(path.join(JS, 'site.js'), lire(path.join(MAQ, 'assets/site.js')), true);
ecrire(path.join(JS, 'pages.js'), '/* Scripts propres à une page de la maquette (retirés des vues : pas de script en ligne sur le site). */\n' + scriptsPages.join('\n\n') + '\n', true);
const IMG = path.join(SITE, 'public/images');
fs.cpSync(path.join(MAQ, 'img'), IMG, { recursive: true });
console.log('  copiées    : public/images (' + fs.readdirSync(IMG, { recursive: true }).length + ' fichiers)');
console.log('Terminé.');
