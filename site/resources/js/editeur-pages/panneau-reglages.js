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

import { largeurAffichee, versionAffichee } from './largeurs';

/** Secteurs du gestionnaire de styles par onglet. */
export const SECTEURS = {
    style: ['alignement', 'couleurs', 'typographie', 'arriere-plan', 'bordures', 'effets'],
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

/**
 * Animations d'entrée (onglet Avancé) : classes st-anim-* (app.css), jouées par site.js (initAnimations) quand
 * l'élément arrive à l'écran ; aucune animation si le visiteur a demandé de réduire les animations.
 */
export const ANIMATIONS = [
    ['', 'Aucune'],
    ['st-anim-fondu', 'Apparition en fondu'],
    ['st-anim-haut', 'Glisse vers le haut'],
    ['st-anim-gauche', 'Glisse depuis la gauche'],
    ['st-anim-droite', 'Glisse depuis la droite'],
    ['st-anim-zoom', 'Zoom léger'],
];

/** Styles du cadre de l'éditeur (jamais enregistrés) : éléments masqués sur l'appareil affiché, en transparence. */
export const STYLES_VISIBILITE = `
.acep-app-ordinateur .st-masquer-ordi,.acep-app-tablette .st-masquer-tab,.acep-app-telephone .st-masquer-tel{opacity:.35;outline:2px dashed #98a2b3;outline-offset:2px}
`;

export function brancherPanneauReglages(editeur) {
    let onglet = 'contenu';
    let lierCotes = false;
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

    // Appareil dont on règle la version : à une largeur choisie (largeurs.js), celui qui contient cette largeur
    function appareilCourant() {
        return versionAffichee(editeur);
    }

    function majAppareil() {
        const id = appareilCourant();
        const affiche = editeur.getDevice() || 'ordinateur';
        const largeur = largeurAffichee(editeur);
        // Barre du haut : appareil affiché ; sélecteur des onglets Style et Avancé : version réglée
        document.querySelectorAll('[data-appareil]').forEach((b) => b.classList.toggle('on', b.dataset.appareil === (b.closest('.ed-appareil-choix') ? id : affiche)));
        document.querySelectorAll('.ed-appareil-aide').forEach((p) => {
            const a = APPAREILS[id] || APPAREILS.ordinateur;
            const prefixe = largeur ? `Aperçu à ${largeur} px. ` : '';
            p.textContent = prefixe + (id === 'ordinateur'
                ? 'Réglages de base, valables sur tous les écrans sauf si vous les changez pour la tablette ou le téléphone.'
                : `Vous réglez la version ${a.nom} (${a.limite}) : les autres appareils gardent leurs réglages.`);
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
        const anim = zone.querySelector('select[data-animation]');
        if (anim) anim.value = ANIMATIONS.find(([c]) => c && classes.includes(c))?.[0] || '';
    }

    function construireVisibilite() {
        const zone = document.getElementById('ed-visibilite');
        if (!zone || zone.dataset.pret) return;
        zone.dataset.pret = '1';
        zone.innerHTML = '<p class="ed-groupe-titre">Visibilité</p>'
            + MASQUER.map(([classe, libelle]) => `<label class="ed-case"><input type="checkbox" data-masquer="${classe}"> ${libelle}</label>`).join('')
            + '<p class="ed-aide">Dans l’éditeur, un élément masqué reste visible en transparence sur l’appareil concerné.</p>'
            + '<p class="ed-groupe-titre" style="margin-top:1rem">Animation à l’apparition</p>'
            + `<select class="ed-choix" data-animation aria-label="Animation à l’apparition">${ANIMATIONS.map(([c, l]) => `<option value="${c}">${l}</option>`).join('')}</select>`
            + '<p class="ed-aide">Jouée une fois, quand l’élément arrive à l’écran (sur le site, pas dans l’éditeur). Rien ne bouge pour les visiteurs qui ont demandé de réduire les animations.</p>';
        zone.addEventListener('change', (e) => {
            const s = e.target.closest('select[data-animation]');
            const composant = editeur.getSelected();
            if (!s || !composant) return;
            ANIMATIONS.forEach(([c]) => c && composant.removeClass(c));
            if (s.value) composant.addClass(s.value);
        });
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
        const etat = e.target.closest('[data-etat]');
        if (etat) changerEtat(etat.dataset.etat);
    });

    // État réglé (comme Elementor : Normal / Survol) : les styles s'écrivent alors dans la règle #id:hover
    function changerEtat(etat) {
        editeur.SelectorManager.setState(etat);
        majEtat();
    }
    function majEtat() {
        const etat = editeur.SelectorManager.getState() || '';
        document.querySelectorAll('[data-etat]').forEach((b) => {
            const actif = b.dataset.etat === etat;
            b.classList.toggle('on', actif);
            b.setAttribute('aria-pressed', String(actif));
        });
        document.querySelectorAll('.ed-etat-aide').forEach((p) => { p.hidden = !etat; });
        const zone = styles();
        if (zone) zone.dataset.etat = etat;
    }

    // Marges : « Mêmes valeurs sur les 4 côtés » (un côté changé change les trois autres)
    document.addEventListener('change', (e) => { if (e.target.id === 'ed-lier-cotes') lierCotes = e.target.checked; });
    editeur.on('style:property:update', ({ property, value, opts = {} } = {}) => {
        if (!lierCotes || opts.__lie || !property?.__getParentProp) return;
        const parent = property.__getParentProp();
        if (!parent || !['padding', 'margin'].includes(parent.getName?.())) return;
        parent.getProperties().forEach((p) => { if (p !== property) p.upValue(value, { __lie: true, partial: opts.partial }); });
    });

    editeur.on('load', () => {
        construireVisibilite();
        ouvrir(onglet);
        majAppareil();
        majEtat();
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
