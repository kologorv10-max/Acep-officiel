/**
 * Largeurs d'appareil personnalisées (suite du groupe P3 de doc/AUDIT_EDITEUR.md) : bouton « Largeur… » de la barre
 * du haut, à côté d'Ordinateur, Tablette et Téléphone. Il ouvre une petite fenêtre (largeur en pixels, raccourcis
 * 360, 768, 1024, 1280, 1440) et affiche la page à cette largeur, dans l'appareil « personnalise » de GrapesJS.
 *
 * C'est un aperçu : le site garde ses trois versions (téléphone ≤ 600 px, tablette ≤ 992 px, ordinateur au-delà).
 * Les réglages faits à une largeur choisie vont donc à la version qui la contient (même requête @media que
 * l'appareil correspondant : widthMedia identique), jamais à un nouveau point de rupture.
 * Dernière largeur gardée dans le navigateur (localStorage, facultatif).
 */

export const LARGEUR_MIN = 320;
export const LARGEUR_MAX = 1920;
export const RACCOURCIS_LARGEUR = [360, 768, 1024, 1280, 1440];
const CLE = 'acep-editeur-largeur';

/** Version du site (appareil de l'éditeur) qui contient une largeur : telephone, tablette ou ordinateur. */
export function versionPourLargeur(largeur) {
    if (largeur <= 600) return 'telephone';
    if (largeur <= 992) return 'tablette';
    return 'ordinateur';
}

/** Appareil dont les réglages s'appliquent quand l'appareil affiché est `id` (personnalisé → sa version). */
export function versionAffichee(editeur) {
    const id = editeur.getDevice() || 'ordinateur';
    if (id !== 'personnalise') return id;
    return versionPourLargeur(Number(editeur.Devices.get('personnalise')?.get('acepLargeur')) || 1280);
}

export function largeurAffichee(editeur) {
    return editeur.getDevice() === 'personnalise' ? Number(editeur.Devices.get('personnalise')?.get('acepLargeur')) || null : null;
}

export function borner(valeur) {
    const n = Math.round(Number(String(valeur).replace(/[^\d]/g, '')));
    if (!Number.isFinite(n) || n <= 0) return null;
    return Math.min(LARGEUR_MAX, Math.max(LARGEUR_MIN, n));
}

function lireMemoire() {
    try { return borner(window.localStorage.getItem(CLE)) || 1280; } catch { return 1280; }
}

function ecrireMemoire(largeur) {
    try { window.localStorage.setItem(CLE, String(largeur)); } catch { /* stockage indisponible : sans conséquence */ }
}

/** Affiche la page à `largeur` pixels (appareil « personnalise », mis à jour s'il existe). */
export function afficherLargeur(editeur, valeur) {
    const largeur = borner(valeur);
    if (!largeur) return null;
    const media = { telephone: '600px', tablette: '992px', ordinateur: '' }[versionPourLargeur(largeur)];
    const proprietes = { name: `${largeur} px`, width: `${largeur}px`, widthMedia: media, acepLargeur: largeur };
    const existant = editeur.Devices.get('personnalise');
    if (existant) existant.set(proprietes);
    else editeur.Devices.add({ id: 'personnalise', ...proprietes });
    ecrireMemoire(largeur);
    // Même appareil déjà affiché : GrapesJS ne relance pas le changement, on le force
    if (editeur.getDevice() === 'personnalise') {
        editeur.setDevice('ordinateur');
    }
    editeur.setDevice('personnalise');
    return largeur;
}

export function brancherLargeurs(editeur) {
    editeur.on('load', () => {
        const barre = document.querySelector('.ed-seg[aria-label="Aperçu selon l\'appareil"]');
        if (!barre || barre.querySelector('[data-largeur]')) return;
        const bouton = document.createElement('button');
        bouton.type = 'button';
        bouton.dataset.largeur = '';
        bouton.title = 'Aperçu à une largeur choisie (en pixels)';
        bouton.setAttribute('aria-haspopup', 'dialog');
        bouton.setAttribute('aria-expanded', 'false');
        bouton.textContent = 'Largeur…';
        barre.appendChild(bouton);

        const fenetre = document.createElement('div');
        fenetre.className = 'ed-largeur';
        fenetre.setAttribute('role', 'dialog');
        fenetre.setAttribute('aria-label', 'Largeur de l’aperçu');
        fenetre.hidden = true;
        fenetre.innerHTML = '<form class="ed-largeur-form" novalidate>'
            + '<label for="ed-largeur-valeur">Largeur de l’aperçu</label>'
            + `<div class="ed-largeur-ligne"><input id="ed-largeur-valeur" type="number" min="${LARGEUR_MIN}" max="${LARGEUR_MAX}" step="1" inputmode="numeric" required><span>px</span><button type="submit" class="ed-btn ed-btn-vert">Afficher</button></div>`
            + `<div class="ed-largeur-raccourcis">${RACCOURCIS_LARGEUR.map((l) => `<button type="button" data-valeur="${l}">${l}</button>`).join('')}</div>`
            + '<p class="ed-aide ed-largeur-aide"></p></form>';
        document.body.appendChild(fenetre);
        const champ = fenetre.querySelector('input');
        const aide = fenetre.querySelector('.ed-largeur-aide');
        const NOMS = { telephone: 'Téléphone', tablette: 'Tablette', ordinateur: 'Ordinateur' };
        const majAide = () => {
            const l = borner(champ.value);
            aide.textContent = l
                ? `Aperçu seulement : à ${l} px, vos réglages vont à la version ${NOMS[versionPourLargeur(l)]} du site.`
                : `Entre ${LARGEUR_MIN} et ${LARGEUR_MAX} px.`;
        };
        const fermer = (rendreFocus = true) => {
            fenetre.hidden = true;
            bouton.setAttribute('aria-expanded', 'false');
            if (rendreFocus) bouton.focus();
        };
        const ouvrir = () => {
            const r = bouton.getBoundingClientRect();
            fenetre.style.top = `${r.bottom + 6}px`;
            fenetre.style.left = `${Math.max(8, Math.min(window.innerWidth - 300, r.left - 120))}px`;
            champ.value = largeurAffichee(editeur) || lireMemoire();
            majAide();
            fenetre.hidden = false;
            bouton.setAttribute('aria-expanded', 'true');
            champ.focus();
            champ.select();
        };
        bouton.addEventListener('click', (e) => {
            e.stopPropagation();
            fenetre.hidden ? ouvrir() : fermer();
        });
        champ.addEventListener('input', majAide);
        fenetre.addEventListener('click', (e) => {
            const r = e.target.closest('[data-valeur]');
            if (!r) return;
            champ.value = r.dataset.valeur;
            afficherLargeur(editeur, r.dataset.valeur);
            fermer();
        });
        fenetre.querySelector('form').addEventListener('submit', (e) => {
            e.preventDefault();
            const l = afficherLargeur(editeur, champ.value);
            if (!l) { majAide(); return; }
            champ.value = l;
            fermer();
        });
        fenetre.addEventListener('keydown', (e) => { if (e.key === 'Escape') { e.stopPropagation(); fermer(); } });
        document.addEventListener('mousedown', (e) => {
            if (!fenetre.hidden && !fenetre.contains(e.target) && e.target !== bouton) fermer(false);
        });

        const majBouton = () => {
            const l = largeurAffichee(editeur);
            bouton.classList.toggle('on', !!l);
            bouton.textContent = l ? `${l} px` : 'Largeur…';
        };
        editeur.on('change:device', majBouton);
        majBouton();
    });
}
