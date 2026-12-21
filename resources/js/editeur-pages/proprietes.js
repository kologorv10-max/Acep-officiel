/**
 * Réglages de style libres de l'éditeur, à la façon d'Elementor (demande du 10/12/2026) : couleurs au choix (pastilles des
 * couleurs du site, n'importe quelle couleur par le sélecteur ou en hexadécimal, « Par défaut »), typographie,
 * espacements, bordures. Les pastilles des couleurs du site écrivent des variables (var(--color-brand)…) : elles suivent
 * Réglages › Paramètres du site › Couleurs ; une autre couleur est écrite telle quelle.
 */
import { brancherCotes } from './cotes';
import { brancherFond } from './fond';

const echapper = (t) => String(t).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

// Valeur d'affichage d'une couleur (variables du site lues dans le cadre de l'éditeur)
function valeurAffichee(editeur, couleur) {
    const m = /^var\((--[\w-]+)\)$/.exec(couleur || '');
    if (!m) return couleur || '';
    const doc = editeur.Canvas.getDocument();
    return doc ? getComputedStyle(doc.documentElement).getPropertyValue(m[1]).trim() : '';
}

// Hexadécimal (pour le sélecteur natif) à partir d'une couleur CSS quelconque
function enHex(couleur) {
    const toile = document.createElement('canvas').getContext('2d');
    toile.fillStyle = '#000';
    toile.fillStyle = couleur || '#000';
    const v = toile.fillStyle;
    if (v.startsWith('#')) return v;
    const [r, g, b] = (v.match(/[\d.]+/g) || [0, 0, 0]).map(Number);
    return '#' + [r, g, b].map((x) => Math.round(x).toString(16).padStart(2, '0')).join('');
}

export function brancherProprietes(editeur, palette) {
    brancherFond(editeur);
    brancherCotes(editeur);
    const recentes = [];
    editeur.StyleManager.addType('acep-couleur', {
        create({ change }) {
            const el = document.createElement('div');
            el.className = 'acep-couleur';
            const pastilles = Object.entries(palette || {}).map(([valeur, nom]) =>
                `<button type="button" class="acep-pastille" data-valeur="${echapper(valeur)}" title="${echapper(nom)}" aria-label="${echapper(nom)}"></button>`).join('');
            el.innerHTML = `<div class="acep-pastilles">${pastilles}<span class="acep-recentes"></span></div>
                <div class="acep-couleur-libre">
                  <input type="color" class="acep-couleur-choix" aria-label="Choisir une couleur">
                  <input type="text" class="acep-couleur-texte" placeholder="#02564A" aria-label="Code couleur" spellcheck="false">
                  <button type="button" class="acep-couleur-defaut" title="Revenir à la couleur par défaut">Par défaut</button>
                </div>`;
            const envoyer = (valeur, partial = false) => change({ event: { target: { value: valeur } }, partial });
            el.addEventListener('click', (e) => {
                const p = e.target.closest('.acep-pastille');
                if (p) envoyer(p.dataset.valeur);
                if (e.target.closest('.acep-couleur-defaut')) envoyer('');
            });
            const choix = el.querySelector('.acep-couleur-choix');
            choix.addEventListener('input', () => envoyer(choix.value, true));
            choix.addEventListener('change', () => {
                envoyer(choix.value);
                if (!recentes.includes(choix.value)) { recentes.unshift(choix.value); recentes.splice(6); }
            });
            const texte = el.querySelector('.acep-couleur-texte');
            texte.addEventListener('change', () => {
                const v = texte.value.trim();
                if (v === '' || CSS.supports('color', v)) envoyer(v);
                else texte.setCustomValidity('Couleur non reconnue');
                texte.reportValidity();
            });
            texte.addEventListener('input', () => texte.setCustomValidity(''));
            // Pastilles colorées dès l'affichage (couleurs du site lues dans le cadre)
            const colorer = () => el.querySelectorAll('.acep-pastille').forEach((p) => { p.style.background = valeurAffichee(editeur, p.dataset.valeur) || p.dataset.valeur; });
            setTimeout(colorer, 0);
            editeur.on('canvas:frame:load', colorer);
            return el;
        },
        emit({ updateStyle }, { event, partial }) {
            updateStyle(event.target.value, { partial: !!partial });
        },
        update({ value, el }) {
            el.querySelectorAll('.acep-pastille').forEach((p) => {
                p.style.background = valeurAffichee(editeur, p.dataset.valeur) || p.dataset.valeur;
                p.classList.toggle('actif', p.dataset.valeur === value);
            });
            el.querySelector('.acep-recentes').innerHTML = recentes.filter((c) => !palette?.[c])
                .map((c) => `<button type="button" class="acep-pastille" data-valeur="${c}" title="${c}" aria-label="${c}" style="background:${c}"></button>`).join('');
            const affichee = valeurAffichee(editeur, value);
            el.querySelector('.acep-couleur-choix').value = affichee ? enHex(affichee) : '#000000';
            el.querySelector('.acep-couleur-texte').value = value && !value.startsWith('var(') ? value : (palette?.[value] || '');
        },
    });

    const couleur = (property, label) => ({ property, label, type: 'acep-couleur', default: '' });
    const taille = (property, label, unites = ['px', 'rem', '%']) => ({ extend: property, property, label, units: unites });
    const choix = (property, label, options) => ({ property, label, type: 'select', default: '', options: [{ id: '', label: 'Par défaut' }, ...options.map(([id, l]) => ({ id, label: l }))] });

    return [
        { id: 'couleurs', name: 'Couleurs', open: true, properties: [
            couleur('color', 'Couleur du texte'),
            couleur('background-color', 'Couleur du fond'),
            couleur('border-color', 'Couleur de la bordure'),
        ] },
        { id: 'typographie', name: 'Typographie', open: false, properties: [
            taille('font-size', 'Taille du texte', ['px', 'rem', 'em']),
            { extend: 'font-weight', property: 'font-weight', label: 'Graisse', type: 'select', default: '',
                options: [{ id: '', label: 'Par défaut' }, { id: '400', label: 'Normale' }, { id: '500', label: 'Moyenne' }, { id: '600', label: 'Semi-grasse' }, { id: '700', label: 'Grasse' }] },
            taille('line-height', 'Hauteur de ligne', ['', 'px', 'em']),
            { extend: 'text-transform', property: 'text-transform', label: 'Casse', type: 'select', default: '',
                options: [{ id: '', label: 'Par défaut' }, { id: 'uppercase', label: 'MAJUSCULES' }, { id: 'none', label: 'Normale' }] },
            taille('letter-spacing', 'Espacement des lettres', ['px', 'em']),
            choix('text-decoration', 'Décoration', [['none', 'Aucune'], ['underline', 'Soulignée'], ['line-through', 'Barrée']]),
        ] },
        // Arrière-plan (fond.js) : image de la médiathèque avec superposition, ou dégradé
        { id: 'arriere-plan', name: 'Arrière-plan', open: false, properties: [
            { property: 'background-image', label: 'Image ou dégradé', type: 'acep-fond', default: '' },
            choix('background-size', 'Taille de l’image', [['cover', 'Couvrir toute la zone'], ['contain', 'Image entière'], ['auto', 'Taille réelle']]),
            choix('background-position', 'Position de l’image', [['center', 'Centre'], ['top', 'Haut'], ['bottom', 'Bas'], ['left', 'Gauche'], ['right', 'Droite']]),
            choix('background-repeat', 'Répétition', [['no-repeat', 'Aucune'], ['repeat', 'Mosaïque']]),
        ] },
        // Effets (P3) : opacité et filtres d'image, en valeurs choisies (pas de saisie libre)
        { id: 'effets', name: 'Effets (opacité, filtre)', open: false, properties: [
            choix('opacity', 'Opacité', [['1', '100 % (opaque)'], ['0.9', '90 %'], ['0.75', '75 %'], ['0.5', '50 %'], ['0.25', '25 %']]),
            choix('filter', 'Filtre', [['none', 'Aucun'], ['grayscale(1)', 'Noir et blanc'], ['sepia(0.6)', 'Sépia'], ['brightness(1.15)', 'Plus lumineux'], ['brightness(0.8)', 'Plus sombre'], ['contrast(1.2)', 'Plus contrasté'], ['saturate(1.4)', 'Couleurs plus vives'], ['blur(2px)', 'Flou léger']]),
        ] },
        // Onglet Avancé (panneau-reglages.js) : espacements et dimensions
        { id: 'espacements', name: 'Espacements', open: true, properties: [
            // Quatre cases sur une ligne, maillon et unité (cotes.js), comme Elementor
            { property: 'padding', label: 'Marge intérieure', type: 'acep-cotes', default: '' },
            { property: 'margin', label: 'Marge extérieure', type: 'acep-cotes', default: '' },
        ] },
        { id: 'dimensions', name: 'Dimensions', open: true, properties: [
            taille('width', 'Largeur', ['%', 'px', 'vw', 'rem']),
            taille('max-width', 'Largeur maximale', ['px', '%', 'vw', 'rem']),
            taille('min-height', 'Hauteur minimale', ['px', 'vh', 'rem']),
        ] },
        { id: 'bordures', name: 'Bordures, coins et ombre', open: false, properties: [
            taille('border-width', 'Épaisseur de la bordure', ['px']),
            { extend: 'border-style', property: 'border-style', label: 'Style de bordure', type: 'select', default: '',
                options: [{ id: '', label: 'Par défaut' }, { id: 'none', label: 'Aucune' }, { id: 'solid', label: 'Pleine' }, { id: 'dashed', label: 'Tirets' }] },
            taille('border-radius', 'Arrondi des coins', ['px', '%']),
            choix('box-shadow', 'Ombre', [['none', 'Aucune'], ['0 1px 3px rgba(16, 24, 40, 0.12)', 'Légère'], ['0 8px 24px rgba(2, 42, 36, 0.12)', 'Carte'], ['0 18px 40px rgba(2, 42, 36, 0.22)', 'Marquée']]),
        ] },
    ];
}
