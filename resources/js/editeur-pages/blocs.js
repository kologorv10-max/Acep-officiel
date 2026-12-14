// Blocs de l'éditeur visuel (panneau de gauche, comme Elementor), d'après le balisage de la maquette officielle v2 :
// mêmes classes Tailwind que les pages du site (resources/views/pages), compilées par Vite car ce fichier est lu par
// Tailwind (@source '../js/**/*.js' de app.css). Ne jamais construire une classe par concaténation : Tailwind ne la
// verrait pas. Toute phrase d'exemple d'un bloc entre dans App\Support\VerificationPage::TEXTES_EXEMPLE (contrôlé
// par un test) : laissée telle quelle, elle bloque la publication.
import { svg } from '../maquette/icones.js';

export const CATEGORIES = {
    mise: 'Mise en page',
    textes: 'Textes et boutons',
    images: 'Images et vidéo',
    sections: 'Sections ACEP',
    donnees: 'Données du site ↻',
    outils: 'Simulateurs, carte et formulaires ↻',
    modeles: 'Mes sections modèles',
};

export const ORDRE_CATEGORIES = [CATEGORIES.mise, CATEGORIES.textes, CATEGORIES.images, CATEGORIES.sections, CATEGORIES.donnees, CATEGORIES.outils, CATEGORIES.modeles];

const bouton = (texte = 'Texte du bouton', style = 'vert') => style === 'mint'
    ? `<a href="#" class="group inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full bg-mint px-6 text-[14px] font-semibold text-brand-deep transition hover:-translate-y-0.5 hover:bg-mint-hover">${texte}<i class="ico transition-transform group-hover:translate-x-0.5" data-icon="arrow-right"></i></a>`
    : `<a href="#" class="group inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full bg-brand px-6 text-[14px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-brand-deep">${texte}<i class="ico transition-transform group-hover:translate-x-0.5" data-icon="arrow-right"></i></a>`;

const titreSection = `<div class="max-w-[760px]"><p class="eyebrow text-brand">Petit titre</p><h2 class="mt-2 text-[26px] font-semibold leading-[1.12] tracking-[-.02em] md:text-[36px] text-ink">Titre de la section</h2><p class="mt-3 max-w-[640px] text-[15px] leading-relaxed text-muted">Une phrase pour présenter la section.</p></div>`;

const carte = (icone, titre) => `<div class="rounded-3xl bg-white p-6 shadow-card"><span class="grid h-12 w-12 place-items-center rounded-2xl bg-brand text-[22px] text-white"><i class="ico" data-icon="${icone}"></i></span><h3 class="mt-4 text-[18px] font-semibold leading-snug">${titre}</h3><p class="mt-2 text-[14px] leading-relaxed text-muted">Une phrase pour expliquer ce point.</p></div>`;

const question = (texte) => `<div data-acc data-open="false" class="rounded-2xl border border-black/[.07] bg-white"><button type="button" class="acc-btn flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-[15px] font-semibold" aria-expanded="false"><span>${texte}</span><i class="ico acc-chev text-brand transition-transform" data-icon="chevron-down"></i></button><div class="acc-panel"><div><p class="px-5 pb-5 text-[14px] leading-relaxed text-muted">La réponse, en quelques phrases.</p></div></div></div>`;

const temoignage = (photo) => `<figure class="rounded-3xl bg-white p-6 shadow-card"><i class="ico text-[28px] text-mint" data-icon="quote"></i><blockquote class="mt-3 text-[16px] leading-relaxed text-ink">Le témoignage du client, en quelques phrases.</blockquote><figcaption class="mt-5 flex items-center gap-3"><img src="${photo}" alt="Photo de la personne" class="h-12 w-12 rounded-full object-cover" loading="lazy"><span><strong class="block text-[14px]">Prénom Nom</strong><span class="block text-[13px] text-muted">Métier, ville</span></span></figcaption></figure>`;

const etape = (numero, titre) => `<li class="rounded-3xl bg-white p-6 shadow-card"><span class="grid h-10 w-10 place-items-center rounded-full bg-mint text-[16px] font-semibold text-brand-deep">${numero}</span><h3 class="mt-4 text-[18px] font-semibold leading-snug">${titre}</h3><p class="mt-2 text-[14px] leading-relaxed text-muted">Une phrase pour expliquer ce point.</p></li>`;

// Onglets (site.js initTabs : classes de l'onglet actif posées par le script), compteur animé (site.js initCompteurs :
// le chiffre final est écrit dans la page) et encadré d'alerte. Réglages dans mise-en-page.js.
export const onglet = (n, libelle) => `<button type="button" role="tab" data-tab="onglet-${n}" class="inline-flex min-h-[44px] items-center rounded-full px-5 text-[14px] font-semibold transition"><span>${libelle}</span></button>`;
export const panneauOnglet = (n) => `<div data-panel="onglet-${n}" role="tabpanel" class="mt-5 rounded-3xl bg-white p-6 shadow-card"><p class="text-[15px] leading-relaxed text-muted">Le contenu de cet onglet.</p></div>`;
const LIBELLES_ONGLETS = ['Premier onglet', 'Deuxième onglet', 'Troisième onglet'];
const BOUTONS_ONGLETS = LIBELLES_ONGLETS.map((l, i) => onglet(i + 1, l)).join('');
const PANNEAUX_ONGLETS = LIBELLES_ONGLETS.map((l, i) => panneauOnglet(i + 1)).join('');
const onglets = `<div data-tabs class="mt-6"><div role="tablist" class="flex flex-wrap gap-2">${BOUTONS_ONGLETS}</div>${PANNEAUX_ONGLETS}</div>`;
const VALEUR_EXEMPLE = '1 500';
const compteur = `<div data-compteur class="mt-8 text-center"><p class="text-[40px] font-semibold leading-none tracking-[-.02em] text-brand md:text-[52px]"><span data-compteur-valeur="1500">${VALEUR_EXEMPLE}</span><span data-compteur-suffixe>+</span></p><p class="mt-2 text-[14px] leading-relaxed text-muted">Intitulé du chiffre</p></div>`;
const alerte = `<div data-alerte role="note" class="mt-6 flex gap-4 rounded-2xl border-l-4 border-brand bg-mint-soft p-5"><i class="ico mt-0.5 shrink-0 text-[22px] text-brand" data-icon="info"></i><div><p class="text-[15px] font-semibold text-ink">Titre de l’encadré</p><p class="mt-1 text-[14px] leading-relaxed text-muted">Le message à faire passer, en une ou deux phrases.</p></div></div>`;

// Photos des galeries et carrousels : mêmes classes pour les photos ajoutées ensuite (« Ajouter une photo », mise-en-page.js)
export const PHOTO_GALERIE = 'aspect-square w-full rounded-2xl object-cover';
export const PHOTO_CARROUSEL = 'aspect-[4/3] w-[85%] shrink-0 snap-center rounded-3xl object-cover md:w-[46%]';

/** Dessins des vignettes absents du jeu d'icônes du site (Lucide), propres à l'éditeur. */
const DESSINS = {
    'layout-grid': '<rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>',
    'columns-2': '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M12 3v18"/>',
    type: '<polyline points="4 7 4 4 20 4 20 7"/><line x1="9" x2="15" y1="20" y2="20"/><line x1="12" x2="12" y1="4" y2="20"/>',
    'align-left': '<line x1="21" x2="3" y1="6" y2="6"/><line x1="15" x2="3" y1="12" y2="12"/><line x1="17" x2="3" y1="18" y2="18"/>',
    'mouse-pointer-click': '<path d="m9 9 5 12 1.8-5.2L21 14Z"/><path d="M7.2 2.2 8 5.1"/><path d="m5.1 8-2.9-.8"/><path d="M14 4.1 12 6"/><path d="m6 12-1.9 2"/>',
    image: '<rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/>',
    'panel-top': '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/>',
    'columns-3': '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/><path d="M15 3v18"/>',
    'columns-4': '<rect width="20" height="18" x="2" y="3" rx="2"/><path d="M7 3v18"/><path d="M12 3v18"/><path d="M17 3v18"/>',
    'colonnes-1-2': '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/>',
    'colonne-1': '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M7 9h10" opacity=".5"/><path d="M7 13h10" opacity=".5"/>',
    conteneur: '<rect width="18" height="18" x="3" y="3" rx="2" stroke-dasharray="3 2"/><rect width="5" height="8" x="6" y="8" rx="1"/><rect width="5" height="8" x="13" y="8" rx="1"/>',
    separateur: '<path d="M3 12h18"/><path d="M8 6h8" opacity=".4"/><path d="M8 18h8" opacity=".4"/>',
    espaceur: '<path d="M12 4v16"/><path d="m8 8 4-4 4 4"/><path d="m8 16 4 4 4-4"/>',
    galerie: '<rect width="8" height="8" x="3" y="3" rx="1"/><rect width="8" height="8" x="13" y="3" rx="1"/><rect width="8" height="8" x="3" y="13" rx="1"/><rect width="8" height="8" x="13" y="13" rx="1"/>',
    carrousel: '<rect width="12" height="14" x="6" y="5" rx="2"/><path d="m3 9-1 3 1 3"/><path d="m21 9 1 3-1 3"/>',
    onglets: '<rect width="18" height="13" x="3" y="8" rx="2"/><path d="M3 8V5a2 2 0 0 1 2-2h4v5"/><path d="M9 3h4v5" opacity=".5"/>',
    compteur: '<path d="M4 18V8"/><path d="M10 18V5"/><path d="M16 18v-7"/><path d="M3 21h18"/>',
    alerte: '<rect width="18" height="16" x="3" y="4" rx="2"/><path d="M4 4v16" stroke-width="3"/><path d="M10 10h8"/><path d="M10 14h5" opacity=".5"/>',
    megaphone: '<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
};

/** Vignette d'un bloc : une icône du site, ou un dessin de DESSINS. */
export const vignette = (icone) => {
    const dessin = DESSINS[icone]
        ? `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${DESSINS[icone]}</svg>`
        : svg(icone);
    return `<span style="display:block;width:30px;height:30px;margin:4px auto 0;color:#02564A">${dessin}</span>`;
};

export function blocsAcep(images = []) {
    const photo = images[0]?.src || '/images/epargne-800.webp';

    return [
        // Mise en page
        { id: 'section', label: 'Section vide', category: CATEGORIES.mise, media: vignette('layout-grid'),
            content: '<section class="py-10"><div class="wrap"></div></section>' },
        { id: 'section-creme', label: 'Section sur fond crème', category: CATEGORIES.mise, media: vignette('layout-grid'),
            content: '<section class="bg-cream py-10"><div class="wrap"></div></section>' },
        // Conteneur et colonnes : zones où l'on dépose des blocs (réglages dans l'onglet Contenu, mise-en-page.js)
        { id: 'conteneur', label: 'Conteneur (éléments côte à côte)', category: CATEGORIES.mise, media: vignette('conteneur'),
            content: '<div data-conteneur class="mt-6 flex flex-col md:flex-row flex-wrap items-stretch justify-start gap-6"></div>' },
        { id: 'colonnes-2', label: '2 colonnes', category: CATEGORIES.mise, media: vignette('columns-2'),
            content: '<div data-colonnes class="mt-6 grid items-stretch gap-6 md:grid-cols-2"><div data-colonne></div><div data-colonne></div></div>' },
        { id: 'colonnes-3', label: '3 colonnes', category: CATEGORIES.mise, media: vignette('columns-3'),
            content: '<div data-colonnes class="mt-6 grid items-stretch gap-6 md:grid-cols-3"><div data-colonne></div><div data-colonne></div><div data-colonne></div></div>' },
        { id: 'colonnes-4', label: '4 colonnes', category: CATEGORIES.mise, media: vignette('columns-4'),
            content: '<div data-colonnes class="mt-6 grid items-stretch gap-6 sm:grid-cols-2 lg:grid-cols-4"><div data-colonne></div><div data-colonne></div><div data-colonne></div><div data-colonne></div></div>' },
        { id: 'colonnes-1-2', label: 'Colonnes 1/3 et 2/3', category: CATEGORIES.mise, media: vignette('colonnes-1-2'),
            content: '<div data-colonnes class="mt-6 grid items-stretch gap-6 md:grid-cols-3"><div data-colonne></div><div data-colonne class="md:col-span-2"></div></div>' },
        { id: 'deux-colonnes', label: 'Deux colonnes de texte', category: CATEGORIES.mise, media: vignette('columns-2'),
            content: '<div class="mt-6 grid gap-8 md:grid-cols-2"><div><h3 class="text-[20px] font-semibold">Première colonne</h3><p class="mt-2 text-[15px] leading-relaxed text-muted">Votre texte ici.</p></div><div><h3 class="text-[20px] font-semibold">Deuxième colonne</h3><p class="mt-2 text-[15px] leading-relaxed text-muted">Votre texte ici.</p></div></div>' },

        // Textes et boutons
        { id: 'titre-section', label: 'Titre de section', category: CATEGORIES.textes, media: vignette('type'), content: titreSection },
        { id: 'intertitre', label: 'Intertitre (actualité, fiche)', category: CATEGORIES.textes, media: vignette('type'),
            content: '<h2 class="mt-8 text-[24px] font-semibold leading-tight">Intertitre</h2>' },
        { id: 'sous-titre', label: 'Sous-titre', category: CATEGORIES.textes, media: vignette('type'),
            content: '<h3 class="mt-6 text-[20px] font-semibold leading-snug">Sous-titre</h3>' },
        { id: 'paragraphe', label: 'Paragraphe', category: CATEGORIES.textes, media: vignette('align-left'),
            content: '<p class="mt-3 text-[15px] leading-relaxed text-muted">Votre texte ici.</p>' },
        { id: 'liste', label: 'Liste à puces', category: CATEGORIES.textes, media: vignette('list'),
            content: '<ul class="mt-4 space-y-2 text-[15px]"><li class="flex gap-2"><i class="ico mt-1 text-brand" data-icon="check"></i><span>Premier point</span></li><li class="flex gap-2"><i class="ico mt-1 text-brand" data-icon="check"></i><span>Deuxième point</span></li><li class="flex gap-2"><i class="ico mt-1 text-brand" data-icon="check"></i><span>Troisième point</span></li></ul>' },
        // Un seul bouton : son style (vert, turquoise, contour, blanc) se choisit dans l'onglet Contenu
        { id: 'bouton', label: 'Bouton', category: CATEGORIES.textes, media: vignette('mouse-pointer-click'),
            content: `<div class="mt-6">${bouton()}</div>` },

        { id: 'icone', label: 'Icône', category: CATEGORIES.textes, media: vignette('star'),
            content: '<div class="mt-6 text-[40px] text-brand"><i class="ico" data-icon="shield-check"></i></div>' },
        { id: 'boite-icone', label: 'Boîte d’icône', category: CATEGORIES.textes, media: vignette('shield-check'), content: carte('shield-check', 'Titre de la carte') },
        { id: 'carte-image', label: 'Carte avec image', category: CATEGORIES.textes, media: vignette('image'),
            content: `<div class="overflow-hidden rounded-3xl bg-white shadow-card"><img src="${photo}" alt="Description de l'image" class="aspect-[4/3] w-full object-cover" loading="lazy"><div class="p-6"><h3 class="text-[18px] font-semibold leading-snug">Titre de la carte</h3><p class="mt-2 text-[14px] leading-relaxed text-muted">Une phrase pour expliquer ce point.</p><a href="#" class="mt-4 inline-flex items-center gap-1.5 text-[14px] font-semibold text-brand hover:underline">Texte du lien<i class="ico" data-icon="arrow-right"></i></a></div></div>` },
        { id: 'temoignage', label: 'Témoignage', category: CATEGORIES.textes, media: vignette('quote'), content: temoignage(photo) },
        { id: 'onglets', label: 'Onglets', category: CATEGORIES.textes, media: vignette('onglets'), content: onglets },
        { id: 'compteur', label: 'Compteur animé', category: CATEGORIES.textes, media: vignette('compteur'), content: compteur },
        { id: 'alerte', label: 'Encadré d’alerte', category: CATEGORIES.textes, media: vignette('alerte'), content: alerte },
        // Séparateur et espaceur (réglages dans l'onglet Contenu, mise-en-page.js)
        { id: 'separateur', label: 'Séparateur', category: CATEGORIES.mise, media: vignette('separateur'),
            content: '<hr data-separateur class="my-8 border-0 border-t border-black/10">' },
        { id: 'espaceur', label: 'Espace vide', category: CATEGORIES.mise, media: vignette('espaceur'),
            content: '<div data-espaceur class="h-10" aria-hidden="true"></div>' },

        // Images
        { id: 'image', label: 'Image', category: CATEGORIES.images, media: vignette('image'),
            content: { type: 'image', src: photo, attributes: { alt: 'Description de l\'image', class: 'mt-6 w-full rounded-3xl object-cover', loading: 'lazy' } } },
        { id: 'texte-image', label: 'Texte et image', category: CATEGORIES.images, media: vignette('image'),
            content: `<section class="py-10"><div class="wrap grid items-center gap-10 lg:grid-cols-2"><div>${titreSection}<div class="mt-6">${bouton()}</div></div><img src="${photo}" alt="Description de l'image" class="w-full rounded-3xl object-cover" loading="lazy"></div></section>` },

        // Galerie et carrousel : photos ajoutées par « ＋ Ajouter une photo » (onglet Contenu) ; le carrousel défile au doigt,
        // flèches ajoutées par site.js (initCarrousels)
        { id: 'galerie', label: 'Galerie de photos', category: CATEGORIES.images, media: vignette('galerie'),
            content: `<div data-galerie class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-3">${[1, 2, 3].map(() => `<img src="${photo}" alt="Description de l'image" class="${PHOTO_GALERIE}" loading="lazy">`).join('')}</div>` },
        { id: 'carrousel', label: 'Carrousel de photos', category: CATEGORIES.images, media: vignette('carrousel'),
            content: `<div data-carrousel tabindex="0" role="region" aria-label="Photos" class="mt-6 flex snap-x snap-mandatory gap-4 overflow-x-auto pb-3">${[1, 2, 3].map(() => `<img src="${photo}" alt="Description de l'image" class="${PHOTO_CARROUSEL}" loading="lazy">`).join('')}</div>` },

        // Sections ACEP (maquette v2)
        { id: 'bandeau', label: 'Bandeau de page', category: CATEGORIES.sections, media: vignette('panel-top'),
            content: `<section class="relative isolate overflow-hidden bg-brand text-white"><img src="${photo}" alt="" class="absolute inset-0 -z-10 h-full w-full object-cover opacity-35"><div class="absolute inset-0 -z-10 bg-gradient-to-r from-brand via-brand/90 to-brand/40"></div><div class="wrap py-8 md:py-12"><p class="eyebrow text-mint">Petit titre</p><h1 class="mt-2 max-w-[760px] text-[32px] font-semibold leading-[1.08] tracking-[-.02em] md:text-[46px]">Titre de la page</h1><p class="mt-3 max-w-[620px] text-[15px] leading-relaxed text-white/85 md:text-[17px]">Une phrase pour présenter la page.</p><div class="mt-6 flex flex-wrap gap-3">${bouton('Texte du bouton', 'mint')}</div></div></section>` },
        { id: 'trois-cartes', label: 'Trois cartes avec icône', category: CATEGORIES.sections, media: vignette('layout-grid'),
            content: `<section class="py-10"><div class="wrap">${titreSection}<div class="mt-8 grid gap-5 md:grid-cols-3">${carte('shield-check', 'Première carte')}${carte('clock', 'Deuxième carte')}${carte('users', 'Troisième carte')}</div></div></section>` },
        { id: 'appel-action', label: 'Appel à l\'action', category: CATEGORIES.sections, media: vignette('megaphone'),
            content: `<section class="py-10"><div class="wrap"><div class="flex flex-col gap-5 rounded-[32px] bg-brand p-8 text-white md:flex-row md:items-center md:justify-between md:p-12"><div><h2 class="text-[26px] font-semibold leading-tight md:text-[32px]">Titre de la section</h2><p class="mt-2 text-[15px] text-white/85">Une phrase qui invite à passer à l'action.</p></div>${bouton('Texte du bouton', 'mint')}</div></div></section>` },
        { id: 'temoignages', label: 'Témoignages', category: CATEGORIES.sections, media: vignette('quote'),
            content: `<section class="py-10"><div class="wrap">${titreSection}<div class="mt-8 grid gap-5 md:grid-cols-3">${temoignage(photo)}${temoignage(photo)}${temoignage(photo)}</div></div></section>` },
        { id: 'etapes', label: 'Étapes (1, 2, 3)', category: CATEGORIES.sections, media: vignette('list'),
            content: `<section class="py-10"><div class="wrap">${titreSection}<ol class="mt-8 grid gap-5 md:grid-cols-3">${etape(1, 'Première étape')}${etape(2, 'Deuxième étape')}${etape(3, 'Troisième étape')}</ol></div></section>` },
        { id: 'compteurs', label: 'Chiffres animés (trois compteurs)', category: CATEGORIES.sections, media: vignette('compteur'),
            content: `<section class="py-10"><div class="wrap">${titreSection}<div class="mt-8 grid gap-8 sm:grid-cols-3">${compteur}${compteur}${compteur}</div></div></section>` },
        { id: 'accordeon', label: 'Accordéon (questions et réponses)', category: CATEGORIES.sections, media: vignette('list'),
            content: `<section class="py-10"><div class="wrap">${titreSection}<div data-acc-group class="mt-8 space-y-2.5">${question('Première question')}${question('Deuxième question')}${question('Troisième question')}</div></div></section>` },
    ];
}
