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
    chiffres: 'trending-up', coordonnees: 'phone', offres: 'briefcase', 'conditions-tarifaires': 'coins',
    'simulateur-rapide': 'calculator', 'simulateur-credit': 'calculator', 'simulateur-epargne': 'coins',
    'carte-agences': 'map', 'faq-complete': 'search', 'actualites-liste': 'file-search', demande: 'send',
    'formulaire-contact': 'mail', 'formulaire-signaler': 'alert-circle', 'formulaire-candidature': 'user', video: 'play', reseaux: 'facebook', partage: 'share-2', 'fil-ariane': 'chevron-right',
};

const echapper = (t) => String(t).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

/** Styles de l'éditeur seulement (dans le cadre, jamais enregistrés) : blocs de données encadrés, accordéons ouverts. */
export const STYLES_EDITEUR = `
[data-acep-bloc]{position:relative;display:block;min-height:60px;outline:2px dashed #4fc9c0;outline-offset:6px;border-radius:6px}
[data-acep-bloc] *{cursor:default}
[data-acep-bloc][data-etiquette]::before{content:attr(data-etiquette);position:absolute;top:-18px;left:8px;z-index:9;background:#02564a;color:#fff;font:600 11px/1 Poppins,sans-serif;padding:5px 9px;border-radius:12px;pointer-events:none}
.acep-dyn-attente{padding:1.4rem;text-align:center;color:#4b5b57;font:13px Poppins,sans-serif;background:#f4f4f2;border-radius:12px}
/* Simulateur express du bandeau de l'accueil : carte posée dans la rangée de photos */
[data-acep-bloc="simulateur-express"]{display:contents}
[data-acep-bloc] dialog[data-modale-simulateur]{display:block;position:static;width:auto;max-width:none;max-height:none;margin:0;border:0;box-shadow:none}
[data-acep-bloc] dialog[data-modale-simulateur] [data-fermer-modale]{display:none}
[data-acc].gjs-selected>.acc-panel,[data-acc]:has(.gjs-selected)>.acc-panel{grid-template-rows:1fr}
/* Onglets (bloc Onglets) : tous les contenus affichés l'un sous l'autre, chacun avec son numéro ; premier onglet marqué actif */
[data-tabs]>[role="tablist"]>[role="tab"]{background:#e6f6f4;color:#02564a}
[data-tabs]>[role="tablist"]>[role="tab"]:first-child{background:#02564a;color:#fff}
[data-tabs]{counter-reset:panneau}
[data-tabs]>[role="tabpanel"]{counter-increment:panneau;outline:1px dashed #4fc9c0;outline-offset:2px}
[data-tabs]>[role="tabpanel"][hidden]{display:block!important}
[data-tabs]>[role="tabpanel"]::before{content:"Contenu de l’onglet " counter(panneau);display:block;margin-bottom:.5rem;font:600 11px/1 Poppins,sans-serif;color:#02564a;text-transform:uppercase;letter-spacing:.06em}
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
        const elements = [...racine.querySelectorAll('*')].filter((n) => !n.closest('option, select, svg, script, style'));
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

    // Nom lisible d'un élément choisi dans un bloc (encadré du panneau)
    const NOMS = { a: 'Lien ou bouton', button: 'Bouton', h1: 'Titre', h2: 'Titre', h3: 'Sous-titre', h4: 'Sous-titre', p: 'Paragraphe', img: 'Image',
        input: 'Champ', select: 'Liste de choix', textarea: 'Zone de texte', label: 'Libellé', form: 'Formulaire', section: 'Section (zone)',
        li: 'Élément de liste', ul: 'Liste', article: 'Carte', span: 'Texte', i: 'Icône', svg: 'Icône', div: 'Zone' };

    /**
     * Règle CSS d'un élément d'un bloc de données (comme le style d'un élément de widget dans Elementor) : chemin depuis le
     * repère du bloc (#id > section > div:nth-of-type(2) > … ; le site garde l'identifiant du repère, BlocsDynamiques).
     * « semblables » : même chemin sans les rangs (tous les boutons, toutes les cartes… au même endroit du bloc).
     */
    function selecteur(vue, element, semblables) {
        const morceaux = [];
        for (let n = element; n && n !== vue.el; n = n.parentElement) {
            const balise = n.tagName.toLowerCase();
            const memes = [...n.parentElement.children].filter((c) => c.tagName === n.tagName);
            morceaux.unshift(!semblables && memes.length > 1 ? `${balise}:nth-of-type(${memes.indexOf(n) + 1})` : balise);
        }
        if (!vue.model.getAttributes().id) vue.model.addAttributes({ id: vue.model.getId() });
        return '#' + vue.model.getAttributes().id + ' > ' + morceaux.join(' > ');
    }

    function styler(vue, element, semblables) {
        const regle = selecteur(vue, element, semblables);
        // Après la sélection du bloc par l'éditeur (qui cible alors le bloc lui-même)
        setTimeout(() => {
            editeur.StyleManager.select(regle);
            document.getElementById('ed-styles')?.removeAttribute('hidden');
            document.querySelector('#ed-styles')?.classList.remove('ed-cache');
        }, 60);
        return regle;
    }

    function choisirSousElement(vue, cible, brut) {
        vue.el.querySelectorAll('.acep-sous-choisi').forEach((n) => n.classList.remove('acep-sous-choisi'));
        const definition = definitions[vue.model.getAttributes()['data-acep-bloc']] || {};
        const boite = encadre();
        // Élément choisi : le texte modifiable s'il y en a un, sinon l'élément cliqué (icône → son conteneur)
        let element = cible || brut;
        if (element && element.closest('svg')) element = element.closest('svg').parentElement;
        if (!element || element === vue.el || !vue.el.contains(element)) {
            boite.innerHTML = `<p class="ed-sous-titre">${echapper(definition.libelle || 'Bloc de données')}</p>
                <p class="ed-sous-aide">Cliquez sur n’importe quel élément du bloc (titre, bouton, zone, carte, champ…) pour changer ses couleurs, sa typographie, ses marges ou ses bordures. Les contenus viennent de : <strong>${echapper(definition.ecran || '')}</strong>.</p>`;
            boite.hidden = false;
            return;
        }
        element.classList.add('acep-sous-choisi');
        const source = cible ? vue.el._sources?.[cible.dataset.acepIndex] : null;
        const nom = NOMS[element.tagName.toLowerCase()] || 'Élément';
        const apercuTexte = normaliser(element.textContent).slice(0, 60);
        boite.innerHTML = `<p class="ed-sous-titre">${echapper(nom)} du bloc</p>${apercuTexte ? `<p class="ed-sous-texte">« ${echapper(apercuTexte)} »</p>` : ''}
            <p class="ed-sous-aide">Réglages des onglets « Style » et « Avancé » appliqués à :</p>
            <label class="ed-sous-choix"><input type="radio" name="ed-portee" value="un" checked> cet élément</label>
            <label class="ed-sous-choix"><input type="radio" name="ed-portee" value="tous"> tous les éléments semblables du bloc</label>
            ${source ? `<p class="ed-sous-aide" style="margin-top:.5rem">Texte du site : modifiable ici, pour tout le site.</p>
            <button type="button" class="ed-sous-bouton">✎ Modifier le texte</button> <span class="ed-sous-aide">ou cliquez de nouveau dessus</span>` : ''}`;
        boite.querySelector('.ed-sous-bouton')?.addEventListener('click', () => modifierSurPlace(vue, cible));
        boite.querySelectorAll('input[name="ed-portee"]').forEach((r) => r.addEventListener('change', () => styler(vue, element, r.value === 'tous' && r.checked)));
        boite.hidden = false;
        styler(vue, element, false);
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

    // Sections partagées (modeles.js, partial partials/blocs/section)
    const sectionPartagee = (composant) => {
        const id = String(composant?.getAttributes()['data-section'] || '');
        return (config.sectionsModeles || []).find((m) => String(m.cle) === id && m.partage);
    };
    editeur.Commands.add('acep-modifier-section', { run(ed) {
        const id = ed.getSelected()?.getAttributes()['data-section'];
        if (!id || !config.editeurSection) return;
        window.open(config.editeurSection.replace('__ID__', encodeURIComponent(id)), '_blank', 'noopener');
        informer('La section partagée s’ouvre dans un nouvel onglet. Après l’avoir enregistrée, rechargez cette page pour voir la nouvelle version.');
    } });
    editeur.Commands.add('acep-detacher-section', { run(ed) {
        const repere = ed.getSelected();
        const modele = sectionPartagee(repere);
        if (!repere || !modele?.copie) { informer('Section partagée introuvable : impossible de la détacher.', 'danger'); return; }
        if (!window.confirm('Détacher la section « ' + modele.nom + ' » ?\n\nUne copie est posée ici : vous la modifiez dans cette page seulement, elle ne suivra plus les modifications de la section partagée.')) return;
        const parent = repere.parent();
        const ajout = parent.components().add(modele.copie, { at: parent.components().indexOf(repere) });
        repere.remove();
        ed.select(Array.isArray(ajout) ? ajout[0] : ajout);
        informer('Section détachée : cette copie se modifie ici, sans toucher les autres pages.');
    } });

    editeur.DomComponents.addType(TYPE, {
        isComponent: (el) => (el.getAttribute && el.getAttribute('data-acep-bloc') ? { type: TYPE } : false),
        model: {
            defaults: { name: 'Données du site', droppable: false, editable: false, copyable: true, stylable: false, components: [] },
            init() {
                const definition = definitions[this.getAttributes()['data-acep-bloc']];
                if (!definition) return;
                this.set('name', definition.libelle);
                // Option à choix : liste déroulante ; option libre (choix null) : champ texte (adresse d'une vidéo…)
                this.set('traits', Object.entries(definition.options).map(([nom, [libelle, choix]]) => (choix === null
                    ? { type: 'text', name: 'data-' + nom, label: libelle, changeProp: false }
                    : { type: 'select', name: 'data-' + nom, label: libelle, changeProp: false,
                        options: Object.entries(choix).map(([id, texte]) => ({ id, label: texte })) })));
                Object.entries(definition.options).forEach(([nom, [, choix]]) => {
                    if (this.getAttributes()['data-' + nom] === undefined) this.addAttributes({ ['data-' + nom]: choix === null ? '' : Object.keys(choix)[0] });
                });
                // Section partagée : son nom, et deux boutons au lieu du numéro (modifier partout, ou détacher une copie)
                if (this.getAttributes()['data-acep-bloc'] === 'section') {
                    const modele = sectionPartagee(this);
                    this.set('name', 'Section partagée : ' + (modele?.nom || 'introuvable'));
                    this.set('traits', [
                        { type: 'button', name: 'acep-modifier-section', label: 'Section partagée', text: '✎ Modifier la section partagée ↗', full: true, command: 'acep-modifier-section' },
                        { type: 'button', name: 'acep-detacher-section', label: false, text: '⎘ Détacher : copie modifiable ici seulement', full: true, command: 'acep-detacher-section' },
                    ]);
                }
            },
            // Seul le repère est enregistré, jamais l'aperçu
            toHTML() {
                const attributs = Object.entries(this.getAttrToHTML()).map(([nom, valeur]) => nom + '="' + echapper(valeur) + '"').join(' ');
                return '<div ' + attributs + '></div>';
            },
        },
        view: {
            // Aperçu relu quand les réglages du bloc changent (attributs data-*), pas pour l'identifiant ajouté par un style
            init() {
                const reglages = () => JSON.stringify(Object.entries(this.model.getAttributes()).filter(([nom]) => nom.startsWith('data-')));
                this._reglages = reglages();
                this.listenTo(this.model, 'change:attributes', () => { if (reglages() !== this._reglages) { this._reglages = reglages(); this.chargerApercu(); } });
            },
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
                    choisirSousElement(this, cible, e.target);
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
                    // Étiquette en pseudo-élément (::before) : aucun élément ajouté, les chemins de style restent ceux du site
                    this.el.dataset.etiquette = (type === 'section' ? this.model.get('name') : (definition?.libelle || type)) + ' · ' + (type === 'section' ? 'modifiée pour toutes les pages' : mention);
                    this.el.innerHTML = (html || '<p class="acep-dyn-attente">' + echapper(definition?.vide || 'Rien à afficher pour l\'instant avec ces réglages : le bloc restera vide sur le site.') + '</p>');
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
            // Élément (vidéo) : posé tel quel où l'on veut, même dans une colonne
            content: definition.section || definition.element ? repere
                : '<section class="py-10"><div class="wrap"><h2 class="text-[26px] font-semibold leading-[1.12] tracking-[-.02em] md:text-[36px] text-ink">'
                    + echapper(definition.titre) + '</h2><div class="mt-8">' + repere + '</div></div></section>',
        });
    });
}
