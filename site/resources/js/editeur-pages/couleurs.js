/**
 * Lisibilité des couleurs choisies dans l'éditeur (panneau Réglages › Couleurs) : contraste WCAG entre la couleur du
 * texte et le fond réellement affichés de l'élément choisi, calculé dans le cadre de l'éditeur ; message sous les
 * réglages (seuil 4,5:1, 3:1 pour un grand texte). window.AcepLisibilite() le recalcule (contrôles navigateur).
 */
let toile = null;

/** Couleur CSS calculée (rgb, color(srgb …), oklab… : formats variables selon le navigateur) → [r, g, b, a]. */
export function enRgb(valeur) {
    toile ??= document.createElement('canvas').getContext('2d', { willReadFrequently: true });
    toile.canvas.width = toile.canvas.height = 1;
    toile.clearRect(0, 0, 1, 1);
    toile.fillStyle = '#000';
    toile.fillStyle = valeur;
    toile.fillRect(0, 0, 1, 1);
    const [r, g, b, a] = toile.getImageData(0, 0, 1, 1).data;

    return [r, g, b, a / 255];
}

function luminance([r, g, b]) {
    const c = [r, g, b].map((v) => {
        v /= 255;
        return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
    });

    return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
}

export function contraste(a, b) {
    const [la, lb] = [luminance(a), luminance(b)];

    return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
}

/** Fond affiché derrière un élément : premier ancêtre au fond assez opaque (blanc à défaut). */
function fond(el) {
    for (let n = el; n && n.nodeType === 1; n = n.parentElement) {
        const c = enRgb(n.ownerDocument.defaultView.getComputedStyle(n).backgroundColor);
        if (c[3] >= 0.5) return c;
    }

    return [255, 255, 255, 1];
}

/** Contraste de l'élément : { ratio, seuil } ou null (élément sans texte). */
export function lisibilite(el) {
    if (!el || el.nodeType !== 1 || !el.innerText?.trim()) return null;
    const style = el.ownerDocument.defaultView.getComputedStyle(el);
    const taille = parseFloat(style.fontSize);
    const grand = taille >= 24 || (taille >= 18.66 && Number(style.fontWeight) >= 700);

    return { ratio: contraste(enRgb(style.color), fond(el)), seuil: grand ? 3 : 4.5 };
}

export function brancherLisibilite(editeur) {
    let minuterie = null;
    const afficher = () => {
        const zone = document.getElementById('ed-styles');
        if (!zone) return null;
        let message = document.getElementById('ed-lisibilite');
        if (!message) {
            message = document.createElement('p');
            message.id = 'ed-lisibilite';
            message.setAttribute('role', 'status');
            zone.appendChild(message);
        }
        const composant = editeur.getSelected();
        // L'élément peut avoir été redessiné par GrapesJS après un changement de style : vue courante
        const resultat = composant && composant.getEl()?.isConnected ? lisibilite(composant.getEl()) : null;
        message.hidden = !resultat;
        if (resultat) {
            const ok = resultat.ratio >= resultat.seuil;
            const ratio = resultat.ratio.toFixed(1).replace('.', ',');
            message.className = ok ? 'ed-lisible' : 'ed-illisible';
            message.textContent = ok
                ? `✓ Texte lisible (contraste ${ratio}:1).`
                : `⚠ Peu lisible : contraste ${ratio}:1, il faut au moins ${String(resultat.seuil).replace('.', ',')}:1. Changez la couleur du texte ou du fond.`;
        }

        return resultat;
    };
    // Après la transition des couleurs (boutons du site : 0,3 s) et le redessin de l'élément
    const plusTard = () => { clearTimeout(minuterie); minuterie = setTimeout(afficher, 450); };
    editeur.on('component:selected component:styleUpdate style:property:update', plusTard);
    window.AcepLisibilite = afficher;
}
