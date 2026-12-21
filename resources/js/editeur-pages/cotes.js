/**
 * Marges intérieure et extérieure à la façon d'Elementor (demande du 21/12/2026 : « je n'arrive pas à voir ce que je
 * remplis ») : quatre cases sur une ligne (Haut, Droite, Bas, Gauche), un maillon qui lie les quatre côtés, l'unité au
 * choix (px, %, em, rem). Écrit la propriété raccourcie (padding: 10px 20px…) pour l'appareil affiché, comme les autres
 * réglages. Une case vide vaut 0 ; « auto » est accepté pour la marge extérieure (centrer un bloc).
 */
const COTES = [['haut', 'Haut'], ['droite', 'Droite'], ['bas', 'Bas'], ['gauche', 'Gauche']];
const UNITES = ['px', '%', 'em', 'rem'];

/** « 10px 20px » → { valeurs: ['10', '20', '10', '20'], unite: 'px' } ; valeur illisible → null. */
export function lireCotes(valeur) {
    const morceaux = String(valeur || '').trim().split(/\s+/).filter(Boolean);
    if (!morceaux.length) return { valeurs: ['', '', '', ''], unite: 'px' };
    if (morceaux.length > 4) return null;
    let unite = '';
    const nombres = [];
    for (const m of morceaux) {
        if (m === 'auto') { nombres.push('auto'); continue; }
        const r = /^(-?\d*\.?\d+)([a-z%]*)$/.exec(m);
        if (!r) return null;
        if (r[2] && !unite) unite = r[2];
        nombres.push(r[1]);
    }
    const [h, d = h, b = h, g = d] = nombres;
    return { valeurs: [h, d, b, g], unite: UNITES.includes(unite) ? unite : 'px' };
}

/** Valeurs des quatre côtés → propriété raccourcie (la plus courte possible) ; tout vide → '' (réglage retiré). */
export function ecrireCotes(valeurs, unite) {
    if (valeurs.every((v) => String(v).trim() === '')) return '';
    const v = valeurs.map((x) => {
        const t = String(x).trim().replace(',', '.');
        if (t === 'auto') return 'auto';
        const n = parseFloat(t);
        return !Number.isFinite(n) || n === 0 ? '0' : `${n}${unite}`;
    });
    const [h, d, b, g] = v;
    if (h === d && d === b && b === g) return h;
    if (h === b && d === g) return `${h} ${d}`;
    if (d === g) return `${h} ${d} ${b}`;
    return v.join(' ');
}

export function brancherCotes(editeur) {
    const zones = new Set();
    // Nouvel élément choisi : le maillon reprend l'état de ses valeurs (lié si les quatre côtés sont égaux)
    editeur.on('component:selected', () => zones.forEach((el) => { el._lie = undefined; }));

    editeur.StyleManager.addType('acep-cotes', {
        create({ change, property }) {
            const el = document.createElement('div');
            el.className = 'acep-cotes';
            const nom = property.getLabel?.() || '';
            el.innerHTML = `<div class="acep-cotes-unites" role="group" aria-label="Unité">${UNITES.map((u) =>
                `<button type="button" data-unite="${u}" aria-pressed="false">${u}</button>`).join('')}</div>
                <div class="acep-cotes-ligne">${COTES.map(([cle, libelle]) =>
                    `<label class="acep-cote"><input type="text" inputmode="decimal" data-cote="${cle}" aria-label="${nom} : ${libelle}" autocomplete="off" spellcheck="false"><span>${libelle}</span></label>`).join('')}
                  <button type="button" class="acep-cotes-lien" aria-pressed="true" title="Mêmes valeurs sur les 4 côtés" aria-label="Lier les 4 côtés"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/></svg></button>
                </div>`;
            zones.add(el);
            const champs = [...el.querySelectorAll('[data-cote]')];
            el._unite = 'px';
            const envoyer = (partial) => change({ event: { target: { value: ecrireCotes(champs.map((c) => c.value), el._unite) } }, partial });
            const lier = (oui) => {
                el._lie = oui;
                const b = el.querySelector('.acep-cotes-lien');
                b.setAttribute('aria-pressed', String(oui));
                b.title = oui ? 'Côtés liés : cliquez pour régler chaque côté' : 'Mêmes valeurs sur les 4 côtés';
            };
            el._lier = lier;
            el.addEventListener('input', (e) => {
                const c = e.target.closest('[data-cote]');
                if (!c) return;
                // Premier chiffre tapé après le choix d'un élément : liés si les quatre côtés affichés étaient égaux
                if (el._lie === undefined) lier((el._vu || []).every((v) => v === (el._vu || [])[0]));
                if (el._lie) champs.forEach((x) => { if (x !== c) x.value = c.value; });
                envoyer(true);
            });
            el.addEventListener('change', (e) => { if (e.target.closest('[data-cote]')) envoyer(false); });
            // Flèches haut / bas : +1 / −1 (Maj : ±10), comme dans Elementor
            el.addEventListener('keydown', (e) => {
                const c = e.target.closest('[data-cote]');
                if (!c || !['ArrowUp', 'ArrowDown'].includes(e.key)) return;
                e.preventDefault();
                const pas = (e.shiftKey ? 10 : 1) * (e.key === 'ArrowUp' ? 1 : -1);
                c.value = String(Math.round(((parseFloat(String(c.value).replace(',', '.')) || 0) + pas) * 100) / 100);
                c.dispatchEvent(new Event('input', { bubbles: true }));
            });
            el.addEventListener('keyup', (e) => { if (['ArrowUp', 'ArrowDown'].includes(e.key) && e.target.closest('[data-cote]')) envoyer(false); });
            el.addEventListener('click', (e) => {
                const u = e.target.closest('[data-unite]');
                if (u) { el._unite = u.dataset.unite; envoyer(false); }
                if (e.target.closest('.acep-cotes-lien')) {
                    lier(!el._lie);
                    if (el._lie) { const v = champs.find((c) => c.value.trim() !== '')?.value || ''; champs.forEach((c) => { c.value = v; }); envoyer(false); }
                }
            });
            return el;
        },
        emit({ updateStyle }, { event, partial }) {
            updateStyle(event.target.value, { partial: !!partial });
        },
        update({ value, el }) {
            const zone = el.classList?.contains('acep-cotes') ? el : el.querySelector('.acep-cotes');
            if (!zone) return;
            const lu = lireCotes(value) || { valeurs: ['', '', '', ''], unite: zone._unite };
            const champs = [...zone.querySelectorAll('[data-cote]')];
            // La case en cours de saisie garde ce qui est tapé (« 1. », « - ») ; les autres affichent la valeur réglée
            champs.forEach((c, i) => { if (document.activeElement !== c) c.value = lu.valeurs[i] === '0' && !value ? '' : lu.valeurs[i]; });
            zone._vu = lu.valeurs.map((v) => (v === '0' && !value ? '' : v));
            zone._unite = lu.unite;
            zone.querySelectorAll('[data-unite]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.unite === lu.unite)));
            if (zone._lie === undefined) zone._lier(lu.valeurs.every((v) => v === lu.valeurs[0]));
        },
    });
}
