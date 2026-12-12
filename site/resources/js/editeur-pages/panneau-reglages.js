/**
 * Panneau de l'élément sélectionné à la façon d'Elementor (groupe P1 de doc/AUDIT_EDITEUR.md) :
 * - trois onglets Contenu (réglages propres à l'élément), Style (couleurs, typographie, bordures, alignement), Avancé
 *   (espacements, dimensions, visibilité par appareil) ; un seul gestionnaire de styles GrapesJS, déplacé d'un onglet à
 *   l'autre, ses secteurs filtrés par onglet (classe gjs-sm-sector__<id>) ;
 * - appareil des réglages : les styles s'écrivent pour l'appareil affiché (règles @media de GrapesJS) ; sélecteur en tête
 *   des onglets Style et Avancé, synchronisé avec la barre du haut, et légende des libellés (vert = réglé ici,
 *   orange = hérité d'un écran plus grand) ;
 * - Masquer sur ordinateur, tablette ou téléphone : classes st-masquer-* (app.css, mêmes limites que les appareils de
 *   l'éditeur) ; dans l'éditeur l'élément reste visible en transparence sur l'appareil où il est masqué.
 */

/** Secteurs du gestionnaire de styles par onglet. */
export const SECTEURS = {
    style: ['alignement', 'couleurs', 'typographie', 'bordures'],
    avance: ['espacements', 'dimensions'],
};

export const APPAREILS = {
    ordinateur: { nom: 'Ordinateur', limite: 'écrans de plus de 992 px' },
    tablette: { nom: 'Tablette', limite: 'écrans de 601 à 992 px' },
    telephone: { nom: 'Téléphone', limite: 'écrans de 600 px et moins' },
};

export const MASQUER = [
    ['st-masquer-ordi', 'Masquer sur ordinateur'],
    ['st-masquer-tab', 'Masquer sur tablette'],
    ['st-masquer-tel', 'Masquer sur téléphone'],
];

/** Styles du cadre de l'éditeur (jamais enregistrés) : éléments masqués sur l'appareil affiché, en transparence. */
export const STYLES_VISIBILITE = `
.acep-app-ordinateur .st-masquer-ordi,.acep-app-tablette .st-masquer-tab,.acep-app-telephone .st-masquer-tel{opacity:.35;outline:2px dashed #98a2b3;outline-offset:2px}
`;

export function brancherPanneauReglages(editeur) {
    let onglet = 'contenu';
    const styles = () => document.getElementById('ed-styles');

    function ouvrir(nom) {
        onglet = nom;
        document.querySelectorAll('[data-sous-onglet]').forEach((b) => {
            const actif = b.dataset.sousOnglet === nom;
            b.classList.toggle('on', actif);
            b.setAttribute('aria-selected', String(actif));
        });
        document.querySelectorAll('[data-sous-panneau]').forEach((p) => { p.hidden = p.dataset.sousPanneau !== nom; });
        // Un seul gestionnaire de styles : placé dans l'onglet ouvert, secteurs de cet onglet seulement
        const zone = styles();
        const place = document.querySelector(`[data-sous-panneau="${nom}"] .ed-place-styles`);
        if (zone && place && zone.parentElement !== place) place.appendChild(zone);
        if (zone) zone.dataset.groupe = nom;
    }

    function appareilCourant() {
        return editeur.getDevice() || 'ordinateur';
    }

    function majAppareil() {
        const id = appareilCourant();
        document.querySelectorAll('[data-appareil]').forEach((b) => b.classList.toggle('on', b.dataset.appareil === id));
        document.querySelectorAll('.ed-appareil-aide').forEach((p) => {
            const a = APPAREILS[id] || APPAREILS.ordinateur;
            p.textContent = id === 'ordinateur'
                ? 'Réglages de base, valables sur tous les écrans sauf si vous les changez pour la tablette ou le téléphone.'
                : `Vous réglez la version ${a.nom} (${a.limite}) : les autres appareils gardent leurs réglages.`;
            p.classList.toggle('ed-appareil-autre', id !== 'ordinateur');
        });
        const zone = styles();
        if (zone) zone.dataset.appareil = id;
        // Cadre : éléments masqués sur cet appareil montrés en transparence
        const racine = editeur.Canvas.getDocument()?.documentElement;
        if (racine) {
            racine.classList.add('acep-editeur');
            Object.keys(APPAREILS).forEach((a) => racine.classList.toggle('acep-app-' + a, a === id));
        }
    }

    function majVisibilite() {
        const zone = document.getElementById('ed-visibilite');
        if (!zone) return;
        const composant = editeur.getSelected();
        const permis = composant && composant !== editeur.getWrapper();
        zone.hidden = !permis;
        if (!permis) return;
        const classes = composant.getClasses();
        zone.querySelectorAll('input[data-masquer]').forEach((c) => { c.checked = classes.includes(c.dataset.masquer); });
    }

    function construireVisibilite() {
        const zone = document.getElementById('ed-visibilite');
        if (!zone || zone.dataset.pret) return;
        zone.dataset.pret = '1';
        zone.innerHTML = '<p class="ed-groupe-titre">Visibilité</p>'
            + MASQUER.map(([classe, libelle]) => `<label class="ed-case"><input type="checkbox" data-masquer="${classe}"> ${libelle}</label>`).join('')
            + '<p class="ed-aide">Dans l’éditeur, un élément masqué reste visible en transparence sur l’appareil concerné.</p>';
        zone.addEventListener('change', (e) => {
            const c = e.target.closest('input[data-masquer]');
            const composant = editeur.getSelected();
            if (!c || !composant) return;
            if (c.checked) composant.addClass(c.dataset.masquer);
            else composant.removeClass(c.dataset.masquer);
            // Tout masquer : prévenir (l'élément disparaîtrait partout)
            if (MASQUER.every(([classe]) => composant.getClasses().includes(classe))) {
                window.alert('Cet élément est masqué sur tous les appareils : il n’apparaîtra nulle part sur le site.');
            }
        });
    }

    document.addEventListener('click', (e) => {
        const b = e.target.closest('[data-sous-onglet]');
        if (b) ouvrir(b.dataset.sousOnglet);
    });

    editeur.on('load', () => {
        construireVisibilite();
        ouvrir(onglet);
        majAppareil();
    });
    editeur.on('canvas:frame:load', () => setTimeout(majAppareil, 0));
    editeur.on('change:device', majAppareil);
    editeur.on('component:selected', () => {
        majVisibilite();
        // L'onglet choisi reste ouvert d'un élément à l'autre (comme Elementor) ; contenu vide : message
        const vide = document.getElementById('ed-contenu-vide');
        if (vide) {
            const composant = editeur.getSelected();
            const traits = composant?.get('traits');
            vide.hidden = !!(traits && traits.length) || composant?.get('type') === 'acep-dynamique';
        }
        ouvrir(onglet);
    });
    editeur.on('component:update:classes', majVisibilite);

    return { ouvrir, majAppareil };
}
