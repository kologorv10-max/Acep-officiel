/**
 * Arrière-plan à la façon d'Elementor (groupe P2-b de doc/AUDIT_EDITEUR.md) : propriété background-image réglée par un
 * seul champ à trois modes —
 * - Aucun ;
 * - Image : photo choisie dans la médiathèque (Assets.open({ select })), superposition de couleur réglable
 *   (linear-gradient uni posé au-dessus de l'image : le texte reste lisible) ;
 * - Dégradé : deux couleurs et une direction.
 * La valeur écrite reste du CSS ordinaire (url(), linear-gradient()), relu à la sélection d'un élément.
 */
const echapper = (t) => String(t ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

export const DIRECTIONS_DEGRADE = [
    ['180deg', 'Vers le bas'],
    ['90deg', 'Vers la droite'],
    ['135deg', 'En diagonale'],
    ['0deg', 'Vers le haut'],
];

/** Couleur #rrggbb + opacité (0–1) → rgba(). */
export function rgba(hex, alpha) {
    const h = (hex || '#000000').replace('#', '');
    const [r, g, b] = [0, 2, 4].map((i) => parseInt(h.slice(i, i + 2), 16) || 0);
    return `rgba(${r}, ${g}, ${b}, ${Math.round(alpha * 100) / 100})`;
}

const enHex = (r, g, b) => '#' + [r, g, b].map((x) => Math.round(Number(x)).toString(16).padStart(2, '0')).join('');

/** Valeur CSS → réglages du champ. */
export function lireFond(valeur) {
    const v = String(valeur || '').trim();
    const url = /url\(\s*["']?([^"')]+)["']?\s*\)/.exec(v);
    if (url) {
        const voile = /rgba\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*,\s*([\d.]+)\s*\)/.exec(v);
        return { mode: 'image', src: url[1], voile: voile ? enHex(voile[1], voile[2], voile[3]) : '#000000', opacite: voile ? Number(voile[4]) : 0 };
    }
    const degrade = /^linear-gradient\(\s*(-?\d+deg)\s*,\s*(#[0-9a-f]{3,8})\s*,\s*(#[0-9a-f]{3,8})\s*\)$/i.exec(v);
    if (degrade) return { mode: 'degrade', direction: degrade[1], c1: degrade[2], c2: degrade[3] };
    return { mode: v && v !== 'none' ? 'autre' : 'aucun' };
}

/** Réglages du champ → valeur CSS ('' = aucun fond). */
export function ecrireFond(r) {
    if (r.mode === 'image' && r.src) {
        const image = `url("${r.src.replace(/"/g, '%22')}")`;
        if (!(r.opacite > 0)) return image;
        const voile = rgba(r.voile, r.opacite);
        return `linear-gradient(${voile}, ${voile}), ${image}`;
    }
    if (r.mode === 'degrade') return `linear-gradient(${r.direction || '180deg'}, ${r.c1 || '#02564a'}, ${r.c2 || '#4fc9c0'})`;
    return '';
}

export function brancherFond(editeur) {
    editeur.StyleManager.addType('acep-fond', {
        create({ change }) {
            const el = document.createElement('div');
            el.className = 'acep-fond';
            el.innerHTML = `
                <div class="acep-fond-modes" role="group" aria-label="Type d’arrière-plan">
                  <button type="button" data-mode="aucun">Aucun</button>
                  <button type="button" data-mode="image">Image</button>
                  <button type="button" data-mode="degrade">Dégradé</button>
                </div>
                <div class="acep-fond-image" data-zone="image">
                  <div class="acep-fond-apercu" aria-hidden="true"></div>
                  <button type="button" class="acep-fond-choisir">Choisir dans la médiathèque</button>
                  <label class="acep-fond-ligne">Superposition <input type="color" class="acep-fond-voile" aria-label="Couleur de la superposition"></label>
                  <label class="acep-fond-ligne">Opacité <input type="range" class="acep-fond-opacite" min="0" max="0.9" step="0.05" aria-label="Opacité de la superposition"><output class="acep-fond-pct"></output></label>
                  <p class="acep-fond-aide">Une superposition foncée rend le texte blanc lisible sur la photo.</p>
                </div>
                <div class="acep-fond-degrade" data-zone="degrade">
                  <label class="acep-fond-ligne">De <input type="color" class="acep-fond-c1" aria-label="Première couleur"></label>
                  <label class="acep-fond-ligne">À <input type="color" class="acep-fond-c2" aria-label="Seconde couleur"></label>
                  <label class="acep-fond-ligne">Direction <select class="acep-fond-direction">${DIRECTIONS_DEGRADE.map(([v, l]) => `<option value="${v}">${echapper(l)}</option>`).join('')}</select></label>
                </div>
                <p class="acep-fond-aide" data-zone="autre">Arrière-plan particulier (repris d’une page existante) : choisissez « Aucun », « Image » ou « Dégradé » pour le remplacer.</p>`;
            const etat = { mode: 'aucun', voile: '#000000', opacite: 0, c1: '#02564a', c2: '#4fc9c0', direction: '180deg' };
            el._etat = etat;
            const $ = (s) => el.querySelector(s);
            const envoyer = (partial = false) => change({ event: { valeur: ecrireFond(etat) }, partial });
            el.addEventListener('click', (e) => {
                const m = e.target.closest('[data-mode]');
                if (m) {
                    etat.mode = m.dataset.mode;
                    afficher(el);
                    if (etat.mode !== 'image' || etat.src) envoyer();
                    if (etat.mode === 'image' && !etat.src) $('.acep-fond-choisir').click();
                }
                if (e.target.closest('.acep-fond-choisir')) {
                    editeur.Assets.open({
                        select(asset) {
                            etat.mode = 'image';
                            etat.src = asset.getSrc();
                            envoyer();
                            // Image entière et centrée par défaut (comme Elementor) si rien n'est encore réglé
                            const cible = editeur.StyleManager.getSelected();
                            const style = cible?.getStyle?.() || {};
                            const defauts = {};
                            if (!style['background-size']) defauts['background-size'] = 'cover';
                            if (!style['background-position']) defauts['background-position'] = 'center';
                            if (!style['background-repeat']) defauts['background-repeat'] = 'no-repeat';
                            if (Object.keys(defauts).length) editeur.StyleManager.addStyleTargets(defauts);
                            editeur.Assets.close();
                        },
                    });
                }
            });
            $('.acep-fond-voile').addEventListener('input', (e) => { etat.voile = e.target.value; if (!(etat.opacite > 0)) { etat.opacite = 0.4; afficher(el); } envoyer(true); });
            $('.acep-fond-voile').addEventListener('change', () => envoyer());
            $('.acep-fond-opacite').addEventListener('input', (e) => { etat.opacite = Number(e.target.value); afficher(el); envoyer(true); });
            $('.acep-fond-opacite').addEventListener('change', () => envoyer());
            ['c1', 'c2'].forEach((c) => {
                $('.acep-fond-' + c).addEventListener('input', (e) => { etat[c] = e.target.value; etat.mode = 'degrade'; envoyer(true); });
                $('.acep-fond-' + c).addEventListener('change', () => envoyer());
            });
            $('.acep-fond-direction').addEventListener('change', (e) => { etat.direction = e.target.value; envoyer(); });
            return el;
        },
        emit({ updateStyle }, { event, partial }) {
            updateStyle(event.valeur, { partial: !!partial });
        },
        update({ value, el }) {
            // el : enveloppe de GrapesJS autour de l'élément créé par create()
            const racine = el.classList.contains('acep-fond') ? el : el.querySelector('.acep-fond');
            if (!racine?._etat) return;
            Object.assign(racine._etat, { src: undefined }, lireFond(value));
            afficher(racine);
        },
    });
}

function afficher(el) {
    const e = el._etat;
    el.querySelectorAll('[data-mode]').forEach((b) => {
        const actif = b.dataset.mode === e.mode;
        b.classList.toggle('on', actif);
        b.setAttribute('aria-pressed', String(actif));
    });
    el.querySelectorAll('[data-zone]').forEach((z) => { z.hidden = z.dataset.zone !== e.mode; });
    const apercu = el.querySelector('.acep-fond-apercu');
    apercu.style.backgroundImage = e.src ? `url("${e.src}")` : '';
    apercu.textContent = e.src ? '' : 'Aucune image';
    el.querySelector('.acep-fond-choisir').textContent = e.src ? 'Changer l’image' : 'Choisir dans la médiathèque';
    el.querySelector('.acep-fond-voile').value = e.voile || '#000000';
    el.querySelector('.acep-fond-opacite').value = String(e.opacite || 0);
    el.querySelector('.acep-fond-pct').textContent = Math.round((e.opacite || 0) * 100) + ' %';
    el.querySelector('.acep-fond-c1').value = e.c1 || '#02564a';
    el.querySelector('.acep-fond-c2').value = e.c2 || '#4fc9c0';
    el.querySelector('.acep-fond-direction').value = e.direction || '180deg';
}
