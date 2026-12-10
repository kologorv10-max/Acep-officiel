/**
 * En-tête d'une actualité ou d'une fiche produit dans l'éditeur visuel (10/12/2026, comme les champs dynamiques
 * d'Elementor) : l'en-tête du gabarit (config.enTete, rendu par le serveur) s'affiche au-dessus du contenu, dans le cadre,
 * hors du contenu GrapesJS. Textes reliés aux champs (data-champ : nom, accroche, montant, pastille ; titre, chapô) :
 * un clic les rend modifiables sur place ; image (data-champ-image) : un clic ouvre la médiathèque. Les champs modifiés
 * partent avec l'enregistrement (window.AcepEnTete.champs()) et sont écrits dans la fiche (ContenuEditeurController).
 */
import { svg } from '../maquette/icones.js';

const STYLES = `
#acep-entete{position:relative}
#acep-entete [data-champ]{cursor:text;border-radius:6px;transition:outline-color .15s}
#acep-entete [data-champ]:hover,#acep-entete [data-champ-image]:hover{outline:2px dashed #4fc9c0;outline-offset:3px}
#acep-entete [data-champ]:focus{outline:2px solid #e4572e;outline-offset:3px;background:rgba(255,255,255,.7)}
#acep-entete [data-champ]:empty::before{content:attr(data-vide);color:#98a2b3;font-weight:400}
#acep-entete [data-champ-image]{cursor:pointer}
#acep-entete a,#acep-entete button{pointer-events:none}
#acep-entete .acep-entete-aide{position:absolute;top:8px;right:12px;z-index:5;background:#02564a;color:#fff;font:600 11px/1 Poppins,sans-serif;padding:6px 10px;border-radius:12px;pointer-events:none}
`;

const VIDES = {
    nom: 'Nom de la fiche', sous_titre: 'Accroche (facultatif)', montant_prefixe: 'Ex. : Dès', montant: 'Montant (facultatif)',
    badge: 'Pastille (facultatif)', titre: 'Titre de l’actualité', chapo: 'Chapô : phrase d’introduction (facultatif)',
};

export function brancherEnTete(editeur, config, informer = () => {}) {
    if (!config.enTete) return;
    const champs = {};
    const modifie = () => editeur.getModel().set('changesCount', editeur.getDirtyCount() + 1);
    window.AcepEnTete = { champs: () => ({ ...champs }), vider: () => Object.keys(champs).forEach((k) => delete champs[k]) };

    const inserer = () => {
        const doc = editeur.Canvas.getDocument();
        if (!doc?.body || doc.getElementById('acep-entete')) return;
        const style = doc.createElement('style');
        style.textContent = STYLES;
        doc.head.appendChild(style);
        const zone = doc.createElement('div');
        zone.id = 'acep-entete';
        zone.innerHTML = config.enTete + '<span class="acep-entete-aide">En-tête : cliquez sur un texte ou sur l’image pour le modifier</span>';
        zone.querySelectorAll('i[data-icon]').forEach((i) => { i.innerHTML = svg(i.dataset.icon); });
        // Au-dessus du contenu de la page (le corps du cadre est le contenu GrapesJS)
        doc.body.parentNode.insertBefore(zone, doc.body);

        zone.querySelectorAll('[data-champ]').forEach((el) => {
            el.dataset.vide = VIDES[el.dataset.champ] || '';
            el.contentEditable = 'plaintext-only';
            if (el.contentEditable !== 'plaintext-only') el.contentEditable = 'true';
            // Raccourcis de l'éditeur (Suppr…) bloqués pendant la saisie ; Entrée valide (textes d'une ligne)
            el.addEventListener('keydown', (e) => { e.stopPropagation(); if (e.key === 'Enter') { e.preventDefault(); el.blur(); } });
            el.addEventListener('keyup', (e) => e.stopPropagation());
            el.addEventListener('input', () => { champs[el.dataset.champ] = el.textContent.replace(/\s+/g, ' ').trim(); modifie(); });
        });
        zone.querySelectorAll('[data-champ-image]').forEach((img) => img.addEventListener('click', (e) => {
            e.preventDefault();
            editeur.Assets.open({
                select(asset, fini) {
                    const id = asset.get('id');
                    if (!id) { informer('Cette image n’est pas dans la médiathèque : envoyez-la d’abord.', 'warning'); return; }
                    img.src = asset.getSrc();
                    img.alt = asset.get('alt') || '';
                    champs.image = String(id);
                    modifie();
                    if (fini !== false) editeur.Assets.close();
                },
            });
        }));
    };
    editeur.on('load', inserer);
    editeur.on('canvas:frame:load', () => setTimeout(inserer, 0));
}
