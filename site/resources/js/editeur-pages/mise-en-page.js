/**
 * Mise en page à la façon d'Elementor (groupe P1 de doc/AUDIT_EDITEUR.md) : conteneur réglable (direction, alignement,
 * répartition, retour à la ligne, espacement), colonnes, niveau d'un titre (type de texte), style d'un bouton.
 *
 * Les réglages écrivent des classes Tailwind écrites ici en toutes lettres : Tailwind lit ce fichier (@source
 * '../js/**\/*.js' de app.css) et les compile pour le site. Ne jamais construire une classe par concaténation.
 */

import { PHOTO_GALERIE, PHOTO_CARROUSEL, onglet, panneauOnglet } from './blocs';
import { TRAITS_LIEN } from './bibliotheque';

/** Options d'un réglage à classes : [classes, libellé] ; '' = laisser tel quel. */
export const DIRECTIONS = [
    ['flex-col md:flex-row', 'Côte à côte (les uns sous les autres sur téléphone)'],
    ['flex-row', 'Côte à côte sur tous les écrans'],
    ['flex-col', 'Les uns sous les autres'],
];
export const ALIGNEMENTS = [
    ['items-stretch', 'Même hauteur'],
    ['items-start', 'En haut'],
    ['items-center', 'Au milieu'],
    ['items-end', 'En bas'],
];
export const REPARTITIONS = [
    ['justify-start', 'Au début'],
    ['justify-center', 'Au centre'],
    ['justify-end', 'À la fin'],
    ['justify-between', 'Écartés (espace entre)'],
];
export const RETOURS = [
    ['flex-wrap', 'Passer à la ligne si besoin'],
    ['flex-nowrap', 'Toujours sur une ligne'],
];
export const ESPACEMENTS = [
    ['gap-0', 'Aucun'],
    ['gap-3', 'Petit'],
    ['gap-6', 'Moyen'],
    ['gap-10', 'Grand'],
];
export const SEPARATEURS = [
    ['border-t border-black/10', 'Trait fin gris'],
    ['border-t-2 border-brand', 'Trait vert'],
    ['border-t-4 border-mint', 'Trait épais turquoise'],
    ['border-t-2 border-dashed border-black/20', 'Tirets'],
];
export const MARGES_SEPARATEUR = [
    ['my-4', 'Petit espace autour'],
    ['my-8', 'Espace moyen autour'],
    ['my-12', 'Grand espace autour'],
];
export const HAUTEURS = [
    ['h-4', 'Très petit (16 px)'],
    ['h-10', 'Petit (40 px)'],
    ['h-16', 'Moyen (64 px)'],
    ['h-24', 'Grand (96 px)'],
];
export const COLONNES_GALERIE = [
    ['grid-cols-2 md:grid-cols-3', '3 par ligne (2 sur téléphone)'],
    ['grid-cols-2 md:grid-cols-4', '4 par ligne (2 sur téléphone)'],
    ['grid-cols-2', '2 par ligne'],
];
export const STYLES_BOUTON = [
    ['bg-brand text-white hover:bg-brand-deep', 'Vert plein'],
    ['bg-mint text-brand-deep hover:bg-mint-hover', 'Turquoise'],
    ['border-2 border-brand bg-transparent text-brand hover:bg-brand hover:text-white', 'Contour vert'],
    ['bg-white text-brand-deep hover:bg-mint-soft', 'Blanc'],
];
export const TYPES_ALERTE = [
    ['border-brand bg-mint-soft', 'Information (vert)'],
    ['border-amber-500 bg-amber-50', 'Attention (orange)'],
    ['border-erreur bg-erreur-douce', 'Important (rouge)'],
];
export const TYPES_TEXTE = [
    ['h1', 'Titre principal (H1, un seul par page)'],
    ['h2', 'Titre de section (H2)'],
    ['h3', 'Sous-titre (H3)'],
    ['h4', 'Petit titre (H4)'],
    ['p', 'Paragraphe'],
];

const classesDe = (texte) => texte.split(/\s+/).filter(Boolean);

/** Option dont toutes les classes sont présentes (la plus précise d'abord), sinon ''. */
function optionActive(composant, options) {
    const presentes = new Set(composant.getClasses());
    const trouvees = options.filter(([classes]) => classes && classesDe(classes).every((c) => presentes.has(c)));
    trouvees.sort((a, b) => classesDe(b[0]).length - classesDe(a[0]).length);

    return trouvees[0]?.[0] ?? '';
}

function remplirListe(select, options, vide) {
    select.innerHTML = '';
    [['', vide], ...options].forEach(([valeur, libelle]) => {
        const option = document.createElement('option');
        option.value = valeur;
        option.textContent = libelle;
        select.appendChild(option);
    });
}

/** Réglage à classes : retire les classes de toutes les options, pose celles de l'option choisie. */
const traitClasses = (name, label, options, vide = 'Style actuel (inchangé)') => ({ type: 'acep-classes', name, label, choix: options, vide, changeProp: true });

/**
 * Change la balise d'un élément (h2 → h3…). Même modèle GrapesJS (identifiant, styles, contenu et annulation gardés) :
 * GrapesJS redessine l'élément quand tagName change (Component.tagUpdated).
 */
export function changerBalise(editeur, composant, balise) {
    const ancienne = (composant.get('tagName') || '').toLowerCase();
    if (!balise || balise === ancienne) return composant;
    composant.set('tagName', balise);
    // Cadre de sélection replacé sur le nouvel élément
    editeur.select(null);
    editeur.select(composant);

    return composant;
}

export function brancherMiseEnPage(editeur) {
    const traits = editeur.TraitManager;
    const types = editeur.DomComponents;

    traits.addType('acep-classes', {
        createInput({ trait }) {
            const select = document.createElement('select');
            remplirListe(select, trait.get('choix'), trait.get('vide'));
            return select;
        },
        onEvent({ elInput, component, trait }) {
            const valeur = elInput.value;
            if (!valeur) return;
            const toutes = new Set(trait.get('choix').flatMap(([classes]) => classesDe(classes)));
            component.removeClass([...toutes]);
            component.addClass(classesDe(valeur));
        },
        onUpdate({ elInput, component, trait }) {
            elInput.value = optionActive(component, trait.get('choix'));
        },
    });

    traits.addType('acep-type-texte', {
        createInput() {
            const select = document.createElement('select');
            remplirListe(select, TYPES_TEXTE, '—');
            select.querySelector('option[value=""]')?.remove();
            return select;
        },
        onEvent({ elInput, component }) {
            changerBalise(editeur, component, elInput.value);
        },
        onUpdate({ elInput, component }) {
            elInput.value = (component.get('tagName') || 'p').toLowerCase();
        },
    });

    // Textes : niveau du titre ou paragraphe (sauf dans les listes, boutons et liens)
    types.addType('text', {
        model: {
            defaults: { traits: [] },
            init() {
                if (/^(h[1-4]|p)$/i.test(this.get('tagName') || '')) {
                    this.set('traits', [{ type: 'acep-type-texte', name: 'acep-type-texte', label: 'Type de texte', changeProp: true }]);
                }
            },
        },
    });

    // Liens : destination (liste des pages du site), ouverture, nofollow ; un lien en forme de bouton (rond, en ligne) a aussi son style
    types.addType('link', {
        model: {
            defaults: { traits: [] },
            init() {
                const liste = [...TRAITS_LIEN];
                const classes = this.getClasses();
                if (classes.includes('rounded-full') && classes.includes('inline-flex')) liste.push(traitClasses('acep-style-bouton', 'Style du bouton', STYLES_BOUTON));
                this.set('traits', liste);
            },
        },
    });

    // Conteneur (flexbox) : on y dépose des blocs, réglages de direction, alignement, répartition, espacement
    types.addType('acep-conteneur', {
        extend: 'default',
        isComponent: (el) => el.tagName === 'DIV' && el.hasAttribute?.('data-conteneur'),
        model: { defaults: {
            name: 'Conteneur', droppable: true,
            traits: [
                traitClasses('acep-direction', 'Disposition des éléments', DIRECTIONS),
                traitClasses('acep-alignement', 'Alignement vertical', ALIGNEMENTS),
                traitClasses('acep-repartition', 'Répartition', REPARTITIONS),
                traitClasses('acep-retour', 'Retour à la ligne', RETOURS),
                traitClasses('acep-espacement', 'Espace entre les éléments', ESPACEMENTS),
            ],
        } },
    });

    // Colonnes (grille) et colonne : on dépose des blocs dans chaque colonne
    types.addType('acep-colonnes', {
        extend: 'default',
        isComponent: (el) => el.tagName === 'DIV' && el.hasAttribute?.('data-colonnes'),
        model: { defaults: {
            name: 'Colonnes', droppable: '[data-colonne]',
            traits: [
                traitClasses('acep-alignement', 'Alignement vertical', ALIGNEMENTS),
                traitClasses('acep-espacement', 'Espace entre les colonnes', ESPACEMENTS),
            ],
        } },
    });
    types.addType('acep-colonne', {
        extend: 'default',
        isComponent: (el) => el.tagName === 'DIV' && el.hasAttribute?.('data-colonne'),
        model: { defaults: { name: 'Colonne', droppable: true, draggable: '[data-colonnes]', traits: [] } },
    });

    // Séparateur (hr) et espace vide : réglages à classes
    types.addType('acep-separateur', {
        isComponent: (el) => el.tagName === 'HR' && el.hasAttribute?.('data-separateur'),
        model: { defaults: { tagName: 'hr', name: 'Séparateur', droppable: false, traits: [
            traitClasses('acep-trait', 'Style du trait', SEPARATEURS),
            traitClasses('acep-marge', 'Espace autour', MARGES_SEPARATEUR),
        ] } },
    });
    types.addType('acep-espaceur', {
        extend: 'default',
        isComponent: (el) => el.tagName === 'DIV' && el.hasAttribute?.('data-espaceur'),
        model: { defaults: { name: 'Espace vide', droppable: false, traits: [traitClasses('acep-hauteur', 'Hauteur', HAUTEURS)] } },
    });

    // Galerie et carrousel : photos ajoutées depuis la médiathèque (bouton du panneau), retirées ou déplacées une à une
    editeur.Commands.add('acep-ajouter-photo', { run(ed) {
        const zone = ed.getSelected();
        if (!zone) return;
        const carrousel = zone.get('type') === 'acep-carrousel';
        const modele = zone.components().find((c) => c.get('type') === 'image');
        const classes = modele ? modele.getClasses().join(' ') : (carrousel ? PHOTO_CARROUSEL : PHOTO_GALERIE);
        // (GrapesJS peut appeler select deux fois pour un même choix : une seule photo ajoutée par ouverture)
        let fait = false;
        ed.Assets.open({ select(asset) {
            if (fait) return;
            fait = true;
            const ajout = zone.components().add({ type: 'image', src: asset.getSrc(), attributes: { alt: asset.get('alt') || '', class: classes, loading: 'lazy' } });
            ed.Assets.close();
            ed.select(Array.isArray(ajout) ? ajout[0] : ajout);
        } });
    } });
    const boutonPhoto = { type: 'button', name: 'acep-photo', label: 'Photos', text: '＋ Ajouter une photo', full: true, command: 'acep-ajouter-photo' };
    types.addType('acep-galerie', {
        extend: 'default',
        isComponent: (el) => el.tagName === 'DIV' && el.hasAttribute?.('data-galerie'),
        model: { defaults: { name: 'Galerie de photos', droppable: 'img', traits: [boutonPhoto, traitClasses('acep-colonnes-galerie', 'Photos par ligne', COLONNES_GALERIE)] } },
    });
    types.addType('acep-carrousel', {
        extend: 'default',
        isComponent: (el) => el.tagName === 'DIV' && el.hasAttribute?.('data-carrousel'),
        model: { defaults: { name: 'Carrousel de photos', droppable: 'img', traits: [boutonPhoto] } },
    });

    // Onglets : ajouter un onglet (bouton + panneau numérotés à la suite), retirer le dernier (au moins un reste).
    // Dans l'éditeur, tous les panneaux sont affichés l'un sous l'autre, chacun précédé du nom de son onglet (styles de l'éditeur).
    const ongletsDe = (zone) => {
        const liste = zone?.components().find((c) => c.getAttributes().role === 'tablist');
        return {
            zone, liste,
            boutons: liste ? liste.components().filter((c) => c.getAttributes()['data-tab']) : [],
            panneaux: zone ? zone.components().filter((c) => c.getAttributes()['data-panel']) : [],
        };
    };
    editeur.Commands.add('acep-ajouter-onglet', { run(ed) {
        const { zone, liste, boutons, panneaux } = ongletsDe(ed.getSelected());
        if (!liste) return;
        const numeros = boutons.map((b) => parseInt(String(b.getAttributes()['data-tab']).replace(/\D/g, ''), 10) || 0);
        const n = Math.max(0, ...numeros) + 1;
        liste.components().add(onglet(n, `Onglet ${n}`));
        zone.components().add(panneauOnglet(n), { at: zone.components().indexOf(panneaux.at(-1) ?? liste) + 1 });
    } });
    editeur.Commands.add('acep-retirer-onglet', { run(ed) {
        const { boutons, panneaux } = ongletsDe(ed.getSelected());
        if (boutons.length < 2) return;
        const dernier = boutons.at(-1);
        const id = dernier.getAttributes()['data-tab'];
        panneaux.filter((p) => p.getAttributes()['data-panel'] === id).forEach((p) => p.remove());
        dernier.remove();
    } });
    types.addType('acep-onglets', {
        extend: 'default',
        isComponent: (el) => el.tagName === 'DIV' && el.hasAttribute?.('data-tabs') && !!el.querySelector?.(':scope > [role="tablist"]'),
        model: { defaults: { name: 'Onglets', traits: [
            { type: 'button', name: 'acep-ajouter-onglet', label: 'Onglets', text: '＋ Ajouter un onglet', full: true, command: 'acep-ajouter-onglet' },
            { type: 'button', name: 'acep-retirer-onglet', label: false, text: '− Retirer le dernier onglet', full: true, command: 'acep-retirer-onglet' },
        ] } },
    });
    types.addType('acep-panneau-onglet', {
        extend: 'default',
        isComponent: (el) => el.tagName === 'DIV' && el.hasAttribute?.('data-panel') && el.getAttribute('role') === 'tabpanel',
        model: { defaults: { name: 'Contenu d’un onglet', droppable: true, draggable: false, copyable: false, removable: false, traits: [] } },
    });

    // Compteur animé : la valeur (nombre) se règle dans le panneau, le chiffre affiché suit ; suffixe et intitulé modifiables sur place
    traits.addType('acep-valeur-compteur', {
        createInput() {
            const champ = document.createElement('input');
            champ.type = 'number';
            champ.step = 'any';
            champ.className = 'acep-trait-saisie';
            return champ;
        },
        onEvent({ elInput, component }) {
            const valeur = parseFloat(elInput.value);
            const chiffre = component.find('[data-compteur-valeur]')[0];
            if (Number.isNaN(valeur) || !chiffre) return;
            chiffre.addAttributes({ 'data-compteur-valeur': String(valeur) });
            chiffre.components(valeur.toLocaleString('fr-FR').replace(/[  ]/g, ' '));
        },
        onUpdate({ elInput, component }) {
            elInput.value = component.find('[data-compteur-valeur]')[0]?.getAttributes()['data-compteur-valeur'] ?? '';
        },
    });
    types.addType('acep-compteur', {
        extend: 'default',
        isComponent: (el) => el.tagName === 'DIV' && el.hasAttribute?.('data-compteur'),
        model: { defaults: { name: 'Compteur animé', traits: [{ type: 'acep-valeur-compteur', name: 'acep-valeur', label: 'Valeur (nombre final)', changeProp: true }] } },
    });
    types.addType('acep-chiffre-compteur', {
        extend: 'text',
        isComponent: (el) => el.tagName === 'SPAN' && el.hasAttribute?.('data-compteur-valeur'),
        model: { defaults: { name: 'Chiffre (réglé dans le compteur)', editable: false, selectable: false, hoverable: false, traits: [] } },
    });

    // Encadré d'alerte : information, attention ou important
    types.addType('acep-alerte', {
        extend: 'default',
        isComponent: (el) => el.tagName === 'DIV' && el.hasAttribute?.('data-alerte'),
        model: { defaults: { name: 'Encadré d’alerte', traits: [traitClasses('acep-type-alerte', 'Type d’encadré', TYPES_ALERTE)] } },
    });
}
