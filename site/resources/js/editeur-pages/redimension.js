/**
 * Redimensionnement à la souris (suite du groupe P3 de doc/AUDIT_EDITEUR.md), seulement là où le résultat reste propre :
 *
 * - images : poignées à gauche et à droite de l'image choisie ; la largeur est écrite en % de son conteneur (arrondie,
 *   de 10 à 100 %), pour la version du site affichée (Ordinateur, Tablette, Téléphone : comme les réglages du panneau).
 *   La hauteur suit l'image. Pas de poignée dans une galerie, un carrousel ou un bloc de données (grilles gérées).
 * - colonnes ([data-colonnes] > [data-colonne]) : une poignée entre deux colonnes voisines, quand elles sont côte à
 *   côte à la largeur affichée. La répartition (pas de 5 %) est écrite sur la grille, pour les écrans à partir de la
 *   largeur où les colonnes se mettent côte à côte (classes sm:, md:, lg:grid-cols-N) : sur téléphone, elles restent
 *   l'une sous l'autre. Les classes col-span des colonnes sont retirées (la répartition les remplace).
 * Une seule étape d'annulation par geste.
 */

const POIGNEES_IMAGE = { tl: 0, tc: 0, tr: 0, bl: 0, bc: 0, br: 0, cl: 1, cr: 1, keyWidth: 'width', unitWidth: '%', currentUnit: false, minDim: 30 };
const HORS_REDIMENSION = '[data-galerie], [data-carrousel], [data-acep-bloc]';
/** Seuils de Tailwind 4 (rem × 16) : la grille passe en colonnes à partir de cette largeur. */
const SEUILS = { sm: 640, md: 768, lg: 1024, xl: 1280 };
const PAS = 5;
const MINIMUM = 10;

export function borneLargeurImage(valeur) {
    const n = Math.round(parseFloat(valeur));
    if (!Number.isFinite(n)) return null;
    return Math.min(100, Math.max(10, n));
}

/** Largeur (px) à partir de laquelle la grille affiche ses colonnes côte à côte, d'après ses classes. */
export function seuilColonnes(classes) {
    let seuil = null;
    for (const c of classes) {
        const m = /^(sm|md|lg|xl):grid-cols-\d+$/.exec(c);
        if (m && (seuil === null || SEUILS[m[1]] > seuil)) seuil = SEUILS[m[1]];
        if (/^grid-cols-\d+$/.test(c) && seuil === null) seuil = 0;
    }
    return seuil ?? SEUILS.md;
}

/** Nouvelle répartition après déplacement de la poignée `i` (entre les colonnes i et i+1) ; parts en %, somme 100. */
export function repartir(parts, i, partGauche) {
    const paire = parts[i] + parts[i + 1];
    const gauche = Math.min(paire - MINIMUM, Math.max(MINIMUM, Math.round(partGauche / PAS) * PAS));
    const suite = [...parts];
    suite[i] = gauche;
    suite[i + 1] = paire - gauche;
    return suite;
}

export const modeleColonnes = (parts) => parts.map((p) => `minmax(0, ${p}fr)`).join(' ');

export function brancherRedimension(editeur) {
    // Images : poignées latérales, hors grilles gérées
    const regler = (c) => {
        if (!c?.is?.('image')) return;
        const el = c.getEl();
        if (!el) return;
        c.set('resizable', el.closest(HORS_REDIMENSION) ? false : POIGNEES_IMAGE);
    };
    editeur.on('component:mount', regler);
    editeur.on('component:selected', regler);
    editeur.on('component:resize:update', (p) => {
        if (!p.component?.is?.('image') || !p.style?.width) return;
        const n = borneLargeurImage(p.style.width);
        if (n !== null) p.updateStyle({ width: `${n}%` });
    });

    editeur.on('load', () => brancherColonnes(editeur));
}

function brancherColonnes(editeur) {
    const canevas = editeur.Canvas.getElement();
    const calque = document.createElement('div');
    calque.className = 'ed-poignees-colonnes';
    canevas.appendChild(calque);
    let grille = null;

    const a = (c, nom) => !!c?.getAttributes && nom in c.getAttributes();
    const grilleDe = (c) => {
        let x = c;
        while (x && !a(x, 'data-colonnes')) x = x.parent();
        return x || null;
    };
    const colonnes = (g) => g.components().filter((c) => a(c, 'data-colonne'));

    /** Mesures dans le cadre : colonnes visibles côte à côte (même ligne), sinon null. */
    const mesurer = (g) => {
        const el = g.getEl();
        const cols = colonnes(g).map((c) => c.getEl()).filter(Boolean);
        if (!el || cols.length < 2) return null;
        const rects = cols.map((x) => x.getBoundingClientRect());
        if (rects.some((r) => Math.abs(r.top - rects[0].top) > 2) || rects.some((r, i) => i && r.left <= rects[i - 1].left)) return null;
        const total = rects.reduce((s, r) => s + r.width, 0);
        return { rects, parts: rects.map((r) => (r.width / total) * 100) };
    };

    const placer = () => {
        calque.innerHTML = '';
        const m = grille && mesurer(grille);
        if (!m) return;
        const cadre = editeur.Canvas.getFrameEl().getBoundingClientRect();
        const zone = canevas.getBoundingClientRect();
        m.rects.slice(0, -1).forEach((r, i) => {
            const suivante = m.rects[i + 1];
            const poignee = document.createElement('button');
            poignee.type = 'button';
            poignee.className = 'ed-poignee-colonne';
            poignee.dataset.index = String(i);
            poignee.title = 'Glisser pour changer la largeur des colonnes';
            poignee.setAttribute('aria-label', `Largeur des colonnes ${i + 1} et ${i + 2}`);
            poignee.style.left = `${cadre.left - zone.left + (r.right + suivante.left) / 2}px`;
            poignee.style.top = `${cadre.top - zone.top + Math.min(r.top, suivante.top)}px`;
            poignee.style.height = `${Math.max(r.height, suivante.height, 40)}px`;
            calque.appendChild(poignee);
        });
    };

    const appliquer = (g, parts) => {
        const id = g.getId();
        const seuil = seuilColonnes(g.getClasses());
        const style = { 'grid-template-columns': modeleColonnes(parts) };
        if (seuil > 0) editeur.Css.setRule(`#${id}`, style, { atRuleType: 'media', atRuleParams: `(min-width: ${seuil}px)` });
        else editeur.Css.setRule(`#${id}`, style);
    };

    calque.addEventListener('pointerdown', (e) => {
        const poignee = e.target.closest('.ed-poignee-colonne');
        if (!poignee || !grille) return;
        e.preventDefault();
        const g = grille;
        const i = Number(poignee.dataset.index);
        const depart = mesurer(g);
        if (!depart) return;
        const cadreEl = editeur.Canvas.getFrameEl();
        const cadre = cadreEl.getBoundingClientRect();
        const um = editeur.UndoManager;
        // Identifiant stable (règle #id) et colonnes sans col-span, avant le geste
        g.addAttributes({ id: g.getId() });
        const parts0 = depart.parts.map((p) => Math.round(p));
        const regleAvant = (() => {
            const seuil = seuilColonnes(g.getClasses());
            const r = editeur.Css.getRule(`#${g.getId()}`, seuil > 0 ? { atRuleType: 'media', atRuleParams: `(min-width: ${seuil}px)` } : {});
            return r ? { ...r.getStyle() } : null;
        })();
        let parts = parts0;
        um.stop();
        cadreEl.style.pointerEvents = 'none';
        document.body.classList.add('ed-glisse-colonnes');
        const gauche = depart.rects[i].left;
        const droite = depart.rects[i + 1].right;
        const largeurPaire = depart.rects[i].width + depart.rects[i + 1].width;
        const ecart = droite - gauche - largeurPaire;
        const bouger = (ev) => {
            const x = ev.clientX - cadre.left;
            const ratio = Math.min(1, Math.max(0, (x - gauche - ecart / 2) / largeurPaire));
            parts = repartir(parts0, i, (parts0[i] + parts0[i + 1]) * ratio);
            appliquer(g, parts);
            placer();
        };
        const finir = () => {
            window.removeEventListener('pointermove', bouger);
            window.removeEventListener('pointerup', finir);
            cadreEl.style.pointerEvents = '';
            document.body.classList.remove('ed-glisse-colonnes');
            // Retour à l'état de départ sans trace, puis une seule modification enregistrée (une étape d'annulation)
            const seuil = seuilColonnes(g.getClasses());
            const opts = seuil > 0 ? { atRuleType: 'media', atRuleParams: `(min-width: ${seuil}px)` } : {};
            if (regleAvant) editeur.Css.setRule(`#${g.getId()}`, regleAvant, opts);
            else editeur.Css.getRule(`#${g.getId()}`, opts)?.setStyle({});
            um.start();
            if (parts.join() === parts0.join() && regleAvant) { placer(); return; }
            colonnes(g).forEach((c) => {
                const enTrop = c.getClasses().filter((k) => /^(sm:|md:|lg:|xl:)?col-span-/.test(k));
                if (enTrop.length) c.removeClass(enTrop);
            });
            appliquer(g, parts);
            placer();
        };
        window.addEventListener('pointermove', bouger);
        window.addEventListener('pointerup', finir);
    });

    const suivre = () => {
        const choisi = editeur.getSelected();
        grille = choisi ? grilleDe(choisi) : null;
        placer();
    };
    editeur.on('component:selected component:deselected', suivre);
    editeur.on('component:update component:styleUpdate canvas:frame:load device:select change:device', () => setTimeout(placer, 60));
    editeur.Canvas.getWindow().addEventListener('scroll', placer, { passive: true });
    window.addEventListener('resize', placer);
}
