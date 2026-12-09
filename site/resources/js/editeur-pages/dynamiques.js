// Blocs reliés aux données (produits, agences, actualités, FAQ…), comme les widgets dynamiques d'Elementor : la page
// n'enregistre qu'un repère <div data-acep-bloc="produits" data-rubrique="credit"></div>, remplacé à l'affichage par
// la liste à jour (App\Support\BlocsDynamiques). Dans l'éditeur, l'aperçu est demandé au serveur ; il n'est pas
// modifiable ici (le contenu se gère dans l'écran indiqué) ; ses réglages sont des listes déroulantes (onglet Réglages).
import { CATEGORIES, vignette } from './blocs';
import { svg } from '../maquette/icones.js';

const TYPE = 'acep-dynamique';

// Vignette de chaque bloc (icône du site)
const ICONES = {
    produits: 'wallet', agences: 'map-pin', actualites: 'file-text', faq: 'message-circle', documents: 'download',
    chiffres: 'trending-up', coordonnees: 'phone', offres: 'briefcase',
    'simulateur-rapide': 'calculator', 'simulateur-credit': 'calculator', 'simulateur-epargne': 'coins',
    'carte-agences': 'map', 'faq-complete': 'search', 'actualites-liste': 'file-search', demande: 'send',
    'formulaire-contact': 'mail', 'formulaire-signaler': 'alert-circle', 'formulaire-candidature': 'user',
};

const echapper = (t) => String(t).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

/** Styles de l'éditeur seulement (dans le cadre, jamais enregistrés) : blocs de données encadrés, accordéons ouverts. */
export const STYLES_EDITEUR = `
[data-acep-bloc]{position:relative;display:block;min-height:60px;outline:2px dashed #4fc9c0;outline-offset:6px;border-radius:6px}
[data-acep-bloc] *{cursor:default}
.acep-dyn-etiquette{position:absolute;top:-18px;left:8px;z-index:9;background:#02564a;color:#fff;font:600 11px/1 Poppins,sans-serif;padding:5px 9px;border-radius:12px}
.acep-dyn-attente{padding:1.4rem;text-align:center;color:#4b5b57;font:13px Poppins,sans-serif;background:#f4f4f2;border-radius:12px}
/* Simulateur express du bandeau de l'accueil : carte posée dans la rangée de photos */
[data-acep-bloc="simulateur-express"]{display:contents}
[data-acc].gjs-selected>.acc-panel,[data-acc]:has(.gjs-selected)>.acc-panel{grid-template-rows:1fr}
`;

export function brancherBlocsDynamiques(editeur, config) {
    const definitions = config.blocsDynamiques || {};

    editeur.DomComponents.addType(TYPE, {
        isComponent: (el) => (el.getAttribute && el.getAttribute('data-acep-bloc') ? { type: TYPE } : false),
        model: {
            defaults: { name: 'Données du site', droppable: false, editable: false, copyable: true, stylable: false, components: [] },
            init() {
                const definition = definitions[this.getAttributes()['data-acep-bloc']];
                if (!definition) return;
                this.set('name', definition.libelle);
                this.set('traits', Object.entries(definition.options).map(([nom, [libelle, choix]]) => ({
                    type: 'select', name: 'data-' + nom, label: libelle, changeProp: false,
                    options: Object.entries(choix).map(([id, texte]) => ({ id, label: texte })),
                })));
                Object.entries(definition.options).forEach(([nom, [, choix]]) => {
                    if (this.getAttributes()['data-' + nom] === undefined) this.addAttributes({ ['data-' + nom]: Object.keys(choix)[0] });
                });
            },
            // Seul le repère est enregistré, jamais l'aperçu
            toHTML() {
                const attributs = Object.entries(this.getAttrToHTML()).map(([nom, valeur]) => nom + '="' + echapper(valeur) + '"').join(' ');
                return '<div ' + attributs + '></div>';
            },
        },
        view: {
            init() { this.listenTo(this.model, 'change:attributes', () => this.chargerApercu()); },
            onRender() {
                this.chargerApercu();
                // Aperçu : liens et boutons inactifs (on choisit le bloc, on ne navigue pas)
                this.el.addEventListener('click', (e) => { if (e.target.closest('a, button')) e.preventDefault(); }, true);
            },
            async chargerApercu() {
                const attributs = this.model.getAttributes();
                const type = attributs['data-acep-bloc'];
                const definition = definitions[type];
                const libelle = echapper(definition?.libelle || type);
                const params = new URLSearchParams({ type });
                Object.keys(definition?.options || {}).forEach((nom) => params.append('options[' + nom + ']', attributs['data-' + nom] ?? ''));
                this.el.innerHTML = '<p class="acep-dyn-attente">Chargement : ' + libelle + '…</p>';
                try {
                    const reponse = await fetch(config.apercuBloc + '?' + params, { headers: { Accept: 'text/html' }, credentials: 'same-origin' });
                    const html = reponse.ok ? (await reponse.text()).trim() : '';
                    const mention = definition?.interactif ? 'interactif sur le site (figé ici)' : 'mis à jour automatiquement';
                    this.el.innerHTML = '<span class="acep-dyn-etiquette">' + libelle + ' · ' + mention + '</span>'
                        + (html || '<p class="acep-dyn-attente">Rien à afficher pour l\'instant avec ces réglages : le bloc restera vide sur le site.</p>');
                    // Icônes du site (dessinées par site.js sur le site public)
                    this.el.querySelectorAll('i[data-icon]').forEach((i) => { i.innerHTML = svg(i.dataset.icon); });
                } catch {
                    this.el.innerHTML = '<p class="acep-dyn-attente">Aperçu indisponible (connexion). Le bloc s\'affichera normalement sur le site.</p>';
                }
            },
        },
    });

    // Contenu posé : une section du site avec un titre modifiable et le repère ; section complète : le repère seul
    // Blocs « masque » : posés seulement par la reprise d'une page du code (pas dans le panneau des blocs)
    Object.entries(definitions).filter(([, d]) => !d.masque).forEach(([type, definition]) => {
        const repere = '<div data-acep-bloc="' + type + '"></div>';
        editeur.Blocks.add('acep-donnees-' + type, {
            label: definition.libelle,
            category: CATEGORIES[definition.famille] || CATEGORIES.donnees,
            media: vignette(ICONES[type] || 'list'),
            attributes: { title: definition.aide + ' Contenu géré dans : ' + definition.ecran + '.' },
            content: definition.section ? repere
                : '<section class="py-10"><div class="wrap"><h2 class="text-[26px] font-semibold leading-[1.12] tracking-[-.02em] md:text-[36px] text-ink">'
                    + echapper(definition.titre) + '</h2><div class="mt-8">' + repere + '</div></div></section>',
        });
    });
}
