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
/* Textes modifiables d'un bloc de données (EditionBlocs) */
[data-acep-bloc] [data-acep-index]{cursor:text!important}
[data-acep-bloc] [data-acep-index]:hover{outline:1px dashed #4fc9c0;outline-offset:2px}
[data-acep-bloc] .acep-sous-choisi{outline:2px solid #e4572e!important;outline-offset:2px}
[data-acep-bloc] [contenteditable="true"],[data-acep-bloc] [contenteditable="plaintext-only"]{outline:2px solid #e4572e!important;background:rgba(255,255,255,.92);color:#1d2939!important;cursor:text}
`;

const normaliser = (t) => String(t || '').replace(/\s+/g, ' ').trim();

export function brancherBlocsDynamiques(editeur, config, informer = () => {}) {
    const definitions = config.blocsDynamiques || {};

    /** Textes fixes de l'aperçu (sources envoyées par le serveur) : éléments marqués data-acep-index. */
    function marquerSources(racine) {
        const script = racine.querySelector('script.acep-sources');
        let sources = [];
        try { sources = script ? JSON.parse(script.textContent) : []; } catch { sources = []; }
        script?.remove();
        racine._sources = sources;
        const elements = [...racine.querySelectorAll('*')].filter((n) => !n.closest('.acep-dyn-etiquette, option, select, svg, script, style'));
        sources.forEach((source, index) => {
            const texte = normaliser(source.texte);
            elements.filter((n) => normaliser(n.textContent) === texte)
                // Le plus profond seulement (pas le parent qui ne contient que lui)
                .filter((n) => ![...n.children].some((enfant) => normaliser(enfant.textContent) === texte))
                .forEach((n) => { n.dataset.acepIndex = index; });
        });
    }

    /** Encadré du panneau Réglages : origine de l'élément cliqué dans un bloc de données. */
    function encadre() {
        let boite = document.getElementById('ed-sous-element');
        if (!boite) {
            boite = document.createElement('div');
            boite.id = 'ed-sous-element';
            const traits = document.getElementById('ed-traits');
            (traits?.parentElement || document.body).insertBefore(boite, traits);
        }
        return boite;
    }

    function choisirSousElement(vue, cible) {
        vue.el.querySelectorAll('.acep-sous-choisi').forEach((n) => n.classList.remove('acep-sous-choisi'));
        const definition = definitions[vue.model.getAttributes()['data-acep-bloc']] || {};
        const boite = encadre();
        if (cible) {
            cible.classList.add('acep-sous-choisi');
            const source = vue.el._sources?.[cible.dataset.acepIndex];
            boite.innerHTML = `<p class="ed-sous-titre">Texte choisi</p><p class="ed-sous-texte">« ${echapper(source?.texte || '')} »</p>
                <p class="ed-sous-aide">Texte du site : la modification s'applique partout où il apparaît (aussi dans Réglages › Textes du site).</p>
                <button type="button" class="ed-sous-bouton">✎ Modifier ici</button> <span class="ed-sous-aide">ou cliquez de nouveau sur le texte</span>`;
            boite.querySelector('.ed-sous-bouton').addEventListener('click', () => modifierSurPlace(vue, cible));
        } else {
            boite.innerHTML = `<p class="ed-sous-titre">${echapper(definition.libelle || 'Bloc de données')}</p>
                <p class="ed-sous-aide">Les textes encadrés en pointillés au survol se modifient ici : cliquez une fois pour le choisir, une seconde fois pour l’écrire. Les autres contenus de ce bloc viennent des données du site : <strong>${echapper(definition.ecran || '')}</strong>.</p>`;
        }
        boite.hidden = false;
    }

    async function modifierSurPlace(vue, cible) {
        const source = vue.el._sources?.[cible.dataset.acepIndex];
        if (!source || cible.isContentEditable) return;
        const avant = cible.textContent;
        cible.contentEditable = 'plaintext-only';
        if (cible.contentEditable !== 'plaintext-only') cible.contentEditable = 'true';
        cible.focus();
        const doc = cible.ownerDocument;
        doc.getSelection()?.selectAllChildren(cible);
        let fini = false;
        const terminer = async (garder) => {
            if (fini) return;
            fini = true;
            cible.removeAttribute('contenteditable');
            const valeur = normaliser(cible.textContent);
            if (!garder || valeur === '' || valeur === normaliser(avant)) { cible.textContent = avant; return; }
            try {
                const reponse = await fetch(config.texteBloc, {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': config.jeton },
                    body: JSON.stringify({ cle: source.cle, langue: config.langue || 'fr', valeur }),
                });
                if (!reponse.ok) throw new Error((await reponse.json().catch(() => ({}))).message || 'Erreur ' + reponse.status);
                informer('Texte enregistré : il s’affiche partout sur le site.');
                // Tous les aperçus de blocs relus (le même texte peut figurer ailleurs)
                editeur.getWrapper().find('[data-acep-bloc]').forEach((c) => c.view?.chargerApercu?.());
            } catch (e) {
                cible.textContent = avant;
                informer('Texte non enregistré : ' + e.message, 'danger');
            }
        };
        cible.addEventListener('keydown', (e) => {
            // Raccourcis de l'éditeur (Suppr efface le bloc…) bloqués pendant la saisie
            e.stopPropagation();
            if (e.key === 'Enter') { e.preventDefault(); terminer(true); }
            if (e.key === 'Escape') { e.preventDefault(); terminer(false); }
            // Espace dans un bouton : Chrome ne l'écrit pas d'office
            if (e.key === ' ' && cible.closest('button')) { e.preventDefault(); doc.execCommand('insertText', false, ' '); }
        });
        cible.addEventListener('keyup', (e) => e.stopPropagation());
        // Enregistré en quittant le texte ; écoute posée après coup (le double-clic de l'éditeur déplace d'abord le focus)
        setTimeout(() => {
            if (fini) return;
            cible.focus();
            doc.getSelection()?.selectAllChildren(cible);
            cible.addEventListener('blur', () => terminer(true), { once: true });
        }, 250);
    }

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
                // Aperçu : liens, boutons et formulaires inactifs (on choisit, on ne navigue pas) ; un clic sur un texte du
                // bloc le désigne (encadré du panneau Réglages), un double-clic le modifie sur place
                this.el.addEventListener('click', (e) => {
                    if (e.target.closest('a, button, label, input, select, textarea')) e.preventDefault();
                    if (this.el.querySelector('[contenteditable="true"]')) return;
                    const cible = e.target.closest('[data-acep-index]');
                    // Second clic sur le texte déjà choisi : modification sur place
                    if (cible && cible.classList.contains('acep-sous-choisi')) { e.stopPropagation(); modifierSurPlace(this, cible); return; }
                    choisirSousElement(this, cible);
                }, true);
                this.el.addEventListener('submit', (e) => e.preventDefault(), true);
                this.el.addEventListener('dblclick', (e) => {
                    const cible = e.target.closest('[data-acep-index]');
                    if (cible) { e.preventDefault(); e.stopPropagation(); modifierSurPlace(this, cible); }
                }, true);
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
                    marquerSources(this.el);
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
