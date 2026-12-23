/**
 * Choix d'une icône ou d'un pictogramme du site par aperçus, comme le choix d'icône d'Elementor (demande du 21/12/2026 :
 * « je ne vois pas les icônes du site dans l'éditeur ») :
 * - icônes au trait (<i class="ico" data-icon="…">, dessinées par site.js) : grille d'aperçus, noms en français,
 *   recherche ; remplace la liste des noms techniques en anglais ;
 * - pictogrammes illustrés (images de public/images/pictos, config.pictos) : type « acep-picto », bouton « Changer le
 *   pictogramme », taille au choix, bloc « Pictogramme ».
 */
import { P, svg } from '../maquette/icones.js';
import { CATEGORIES } from './blocs';

/** Noms français des icônes au trait (recherche et info-bulles) ; une icône absente garde son nom technique. */
export const NOMS_ICONES = {
    'alert-circle': 'Alerte (rond)', 'alert-triangle': 'Attention', 'arrow-left': 'Flèche gauche', 'arrow-right': 'Flèche droite',
    banknote: 'Billet, argent', bell: 'Cloche, notification', bot: 'Assistant, robot', briefcase: 'Mallette, entreprise',
    building: 'Immeuble', calculator: 'Calculatrice', calendar: 'Calendrier', 'calendar-days': 'Calendrier (jours)', camera: 'Appareil photo',
    check: 'Coche', 'check-circle': 'Coche (rond)', 'chevron-down': 'Chevron bas', 'chevron-right': 'Chevron droite',
    'clipboard-check': 'Liste validée', 'clipboard-list': 'Liste, formulaire', clock: 'Horloge, horaires', coins: 'Pièces, crédit',
    download: 'Télécharger', facebook: 'Facebook', 'file-search': 'Recherche de document', 'file-text': 'Document',
    'file-text-alt': 'Document (variante)', globe: 'Globe, langue', 'graduation-cap': 'Éducation, diplôme', home: 'Maison, logement',
    hourglass: 'Sablier, délai', 'id-card': 'Carte d’identité', info: 'Information', landmark: 'Banque, institution', link: 'Lien',
    linkedin: 'LinkedIn', list: 'Liste', mail: 'E-mail, courrier', map: 'Carte', 'map-pin': 'Repère, agence', menu: 'Menu',
    'message-circle': 'Message, bulle', whatsapp: 'WhatsApp', 'message-square': 'Message', minus: 'Moins', navigation: 'Itinéraire, direction',
    'pen-line': 'Stylo, signature', phone: 'Téléphone', 'phone-incoming': 'Appel entrant, rappel', play: 'Lecture, vidéo', plus: 'Plus',
    quote: 'Citation, témoignage', receipt: 'Reçu, facture', route: 'Route, trajet', 'scroll-text': 'Parchemin, conditions',
    scissors: 'Ciseaux, couture', search: 'Rechercher', send: 'Envoyer', 'share-2': 'Partager', 'shield-check': 'Bouclier, sécurité',
    'shopping-bag': 'Sac, achats', smartphone: 'Téléphone mobile', sprout: 'Pousse, agriculture', star: 'Étoile', store: 'Boutique, commerce',
    target: 'Cible, objectif', 'trending-up': 'Croissance', truck: 'Camion, transport', upload: 'Envoyer un fichier', user: 'Personne',
    users: 'Groupe, équipe', utensils: 'Couverts, restauration', wallet: 'Portefeuille, épargne', wrench: 'Clé, artisanat', x: 'Croix, fermer',
};

const echapper = (t) => String(t).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const sansAccents = (t) => String(t).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();

/** Fenêtre de choix : grille d'aperçus avec recherche ; choisir referme la fenêtre. */
export function ouvrirChoix(editeur, { titre, elements, actuel, aide, onChoix }) {
    const zone = document.createElement('div');
    zone.className = 'ed-grille-choix';
    zone.innerHTML = `<input type="search" class="ed-choix-recherche" placeholder="Rechercher (ex. : téléphone, argent…)" aria-label="Rechercher">
        ${aide ? `<p class="ed-choix-aide">${echapper(aide)}</p>` : ''}
        <div class="ed-choix-grille" role="listbox" aria-label="${echapper(titre)}">${elements.map((e) =>
            `<button type="button" role="option" class="ed-choix-element" data-cle="${echapper(e.cle)}" data-texte="${echapper(sansAccents(e.nom + ' ' + e.cle))}" aria-selected="${e.cle === actuel}" title="${echapper(e.nom)}">
                <span class="ed-choix-apercu">${e.apercu}</span><span class="ed-choix-nom">${echapper(e.nom)}</span></button>`).join('')}</div>
        <p class="ed-choix-vide" hidden>Aucun résultat : essayez un autre mot.</p>`;
    const recherche = zone.querySelector('.ed-choix-recherche');
    recherche.addEventListener('input', () => {
        const mots = sansAccents(recherche.value).split(/\s+/).filter(Boolean);
        let n = 0;
        zone.querySelectorAll('.ed-choix-element').forEach((b) => { b.hidden = !mots.every((m) => b.dataset.texte.includes(m)); if (!b.hidden) n++; });
        zone.querySelector('.ed-choix-vide').hidden = n > 0;
    });
    zone.addEventListener('click', (e) => {
        const b = e.target.closest('.ed-choix-element');
        if (!b) return;
        onChoix(b.dataset.cle);
        editeur.Modal.close();
    });
    editeur.Modal.open({ title: titre, content: zone });
    setTimeout(() => { recherche.focus(); zone.querySelector('[aria-selected="true"]')?.scrollIntoView({ block: 'center' }); }, 50);
}

const TAILLES_PICTO = [
    ['h-8 w-8', 'Petit (32 px)'], ['h-12 w-12', 'Moyen (48 px)'], ['h-16 w-16', 'Grand (64 px)'], ['h-24 w-24', 'Très grand (96 px)'],
];

export function brancherChoixIcones(editeur, config = {}) {
    const pictos = config.pictos || [];
    const icones = Object.keys(P).sort((a, b) => (NOMS_ICONES[a] || a).localeCompare(NOMS_ICONES[b] || b, 'fr'))
        .map((cle) => ({ cle, nom: NOMS_ICONES[cle] || cle, apercu: svg(cle) }));
    const cleIcone = (c) => c?.getAttributes()['data-icon'];
    const clePicto = (c) => (/\/images\/pictos\/([\w-]+)\.webp/.exec(c?.getAttributes().src || c?.get('src') || '') || [])[1];

    // Icône au trait : aperçu de l'icône actuelle et bouton qui ouvre la grille
    editeur.TraitManager.addType('acep-choix-icone', {
        createInput({ component }) {
            const el = document.createElement('div');
            el.className = 'ed-choix-trait';
            el.innerHTML = '<span class="ed-choix-trait-apercu"></span><span class="ed-choix-trait-nom"></span><button type="button" class="ed-choix-trait-bouton">Choisir une icône</button>';
            el.querySelector('button').addEventListener('click', () => {
                const c = editeur.getSelected() || component;
                ouvrirChoix(editeur, { titre: 'Choisir une icône', elements: icones, actuel: cleIcone(c),
                    aide: 'La couleur et la taille de l’icône suivent celles du texte autour (onglet Style).',
                    onChoix: (cle) => c.addAttributes({ 'data-icon': cle }) });
            });
            return el;
        },
        onUpdate({ elInput, component }) {
            const cle = cleIcone(component);
            elInput.querySelector('.ed-choix-trait-apercu').innerHTML = cle ? svg(cle) : '';
            elInput.querySelector('.ed-choix-trait-nom').textContent = NOMS_ICONES[cle] || cle || '';
        },
    });

    // Pictogramme illustré : une image du dossier des pictogrammes
    const choisirPicto = (c) => ouvrirChoix(editeur, {
        titre: 'Choisir un pictogramme', actuel: clePicto(c),
        elements: pictos.map((p) => ({ cle: p.cle, nom: p.nom, apercu: `<img src="${echapper(p.src)}" alt="" loading="lazy">` })),
        onChoix: (cle) => { const p = pictos.find((x) => x.cle === cle); if (p) c.set('src', p.src); },
    });
    editeur.Commands.add('acep-changer-picto', { run: (ed) => { const c = ed.getSelected(); if (c) choisirPicto(c); } });
    editeur.DomComponents.addType('acep-picto', {
        extend: 'image',
        isComponent: (el) => el.tagName === 'IMG' && /\/images\/pictos\/[\w-]+\.webp/.test(el.getAttribute('src') || ''),
        model: { defaults: {
            name: 'Pictogramme', resizable: false,
            traits: [
                { type: 'button', name: 'acep-changer-picto', label: false, text: 'Changer le pictogramme', full: true, command: 'acep-changer-picto' },
                { type: 'acep-classes', name: 'acep-taille-picto', label: 'Taille', choix: TAILLES_PICTO, vide: 'Taille actuelle (inchangée)', changeProp: true },
                { name: 'alt', label: 'Texte alternatif (vide = décoratif)' },
            ],
        } },
    });

    if (pictos.length) {
        const exemple = pictos[0];
        editeur.Blocks.add('pictogramme', {
            label: 'Pictogramme', category: CATEGORIES.images,
            media: `<img src="${echapper(exemple.src)}" alt="" style="width:40px;height:40px;object-fit:contain">`,
            content: { type: 'acep-picto', src: exemple.src, attributes: { alt: '', class: 'mt-6 h-16 w-16 object-contain', loading: 'lazy' } },
        });
    }
}
