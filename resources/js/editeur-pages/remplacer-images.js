/**
 * Photo changée : la remplacer aussi partout où elle figure dans la page (demande du 22/12/2026 : les visages des
 * clients reviennent à plusieurs endroits de l'accueil — grand portrait, témoignage, petits ronds — et chacun est une
 * image à part). Quelle que soit la façon de changer l'image (bouton « Changer l'image », double-clic, médiathèque),
 * un encadré du panneau Réglages propose « Remplacer partout » ou « Seulement ici » s'il reste d'autres images de la
 * même photo dans la page. Les aperçus des blocs de données ne sont pas
 * touchés (ils viennent du back office).
 */

/** Chemin d'une adresse d'image (adresse complète de la médiathèque ou relative de la page), pour les comparer. */
export function cheminImage(src) {
    if (!src) return '';
    try {
        return decodeURIComponent(new URL(src, 'http://acep.local/').pathname).toLowerCase();
    } catch {
        return String(src).split(/[?#]/)[0].toLowerCase();
    }
}

const echapper = (t) => String(t).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

export function brancherRemplacerImages(editeur) {
    let proposition = null; // { image, ancienne, nouvelle, autres }
    let remplacement = false; // pendant « Remplacer partout » : pas de nouvelle proposition

    const srcDe = (c) => c.get('src') || c.getAttributes().src || '';
    const dansBloc = (c) => { for (let p = c.parent(); p; p = p.parent()) { if (p.getAttributes?.()['data-acep-bloc']) return true; } return false; };
    const autresImages = (image, ancienne) => editeur.getWrapper().find('img')
        .filter((c) => c !== image && !dansBloc(c) && cheminImage(srcDe(c)) === cheminImage(ancienne));

    const encadre = () => {
        let el = document.getElementById('ed-remplacer-photo');
        if (!el) {
            el = document.createElement('div');
            el.id = 'ed-remplacer-photo';
            el.className = 'ed-remplacer-photo';
            el.setAttribute('role', 'status');
            el.hidden = true;
            const traits = document.getElementById('ed-traits');
            traits?.parentNode?.insertBefore(el, traits);
            el.addEventListener('click', (e) => {
                const b = e.target.closest('[data-remplacer]');
                if (!b || !proposition) return;
                if (b.dataset.remplacer === 'partout') remplacerPartout();
                fermer();
            });
        }
        return el;
    };
    const fermer = () => { proposition = null; const el = document.getElementById('ed-remplacer-photo'); if (el) el.hidden = true; };

    const remplacerPartout = () => {
        const { autres, nouvelle } = proposition;
        remplacement = true;
        try {
            autres.forEach((c) => c.set('src', nouvelle));
        } finally {
            remplacement = false;
        }
        editeur.trigger('acep:images-remplacees', autres.length);
    };

    editeur.on('component:update:src', (image) => {
        if (!image?.is?.('image') || remplacement) return;
        const ancienne = image.previous('src');
        const nouvelle = srcDe(image);
        if (!ancienne || cheminImage(ancienne) === cheminImage(nouvelle) || dansBloc(image)) return;
        const autres = autresImages(image, ancienne);
        if (!autres.length) { fermer(); return; }
        proposition = { image, ancienne, nouvelle, autres };
        const el = encadre();
        el.innerHTML = `<p><strong>Cette photo figure aussi à ${autres.length} autre${autres.length > 1 ? 's' : ''} endroit${autres.length > 1 ? 's' : ''} de la page.</strong> La remplacer partout ?</p>
            <div class="ed-remplacer-photo-boutons"><button type="button" data-remplacer="partout">Remplacer partout (${autres.length + 1})</button><button type="button" data-remplacer="ici">Seulement ici</button></div>`;
        el.hidden = false;
        el.dataset.ancienne = echapper(cheminImage(ancienne));
    });
    // Autre élément choisi : la proposition tombe
    editeur.on('component:selected', (c) => { if (proposition && c !== proposition.image) fermer(); });
    editeur.on('component:deselected', (c) => { if (proposition && c === proposition.image) setTimeout(() => { if (editeur.getSelected() !== proposition?.image) fermer(); }, 0); });
}
