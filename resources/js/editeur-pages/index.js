// Éditeur visuel des pages du site (« Site web › Pages », EditeurPage), en plein écran comme Elementor : barre du
// haut et panneau à onglets construits dans la vue Blade (resources/views/filament/pages-site/editeur.blade.php),
// gestionnaires de GrapesJS rangés dedans (appendTo). GrapesJS (licence BSD-3) hébergé sur le site : aucun appel à
// un service extérieur (telemetry: false, icônes Font Awesome servies par Vite).
import grapesjs from 'grapesjs';
import 'grapesjs/dist/css/grapes.min.css';
import 'font-awesome/css/font-awesome.min.css';
import fr from 'grapesjs/locale/fr';
import { blocsAcep, CATEGORIES, ORDRE_CATEGORIES } from './blocs';
import { brancherBlocsDynamiques, STYLES_EDITEUR } from './dynamiques';
import { brancherSectionsModeles } from './modeles';
import { brancherLisibilite } from './couleurs';
import { svg } from '../maquette/icones.js';
import { brancherChoixIcones } from './choix-icones';
import { brancherRemplacerImages } from './remplacer-images';
import { brancherProprietes } from './proprietes';
import { brancherEnTete } from './entete';
import { brancherMiseEnPage } from './mise-en-page';
import { brancherPanneauReglages, STYLES_VISIBILITE } from './panneau-reglages';
import { brancherGestes } from './gestes';
import { brancherLargeurs } from './largeurs';
import { brancherRedimension } from './redimension';
import { brancherConfort } from './confort';
import { brancherColler } from './coller';
import { brancherBibliotheque, brancherReglagesLiens, TRAITS_LIEN, TRAIT_CHANGER_IMAGE } from './bibliotheque';

// Zones de dépôt vides (conteneur, colonne, contenu d'une section) : visibles dans l'éditeur seulement
const STYLES_ZONES_VIDES = `
[data-conteneur]:empty,[data-colonne]:empty,section>.wrap:empty{min-height:90px;outline:2px dashed #98c9c4;outline-offset:-2px;border-radius:8px;display:flex;align-items:center;justify-content:center}
[data-conteneur]:empty::before,[data-colonne]:empty::before,section>.wrap:empty::before{content:"Déposez un bloc ici";color:#5b7a75;font:500 13px Poppins,sans-serif}
[data-espaceur]{outline:1px dashed #98c9c4;outline-offset:-1px;background:repeating-linear-gradient(45deg,transparent 0 6px,rgba(79,201,192,.08) 6px 12px)}
`;

const traductionFr = fr.default ?? fr;
// Libellés des réglages : la traduction de GrapesJS l'emporte sur le libellé donné au réglage
const messagesFr = {
    ...traductionFr,
    traitManager: {
        ...traductionFr.traitManager,
        empty: 'Cliquez sur un élément de la page pour le régler (lien, image, ancre d\'une section).',
        traits: {
            ...traductionFr.traitManager?.traits,
            labels: { ...traductionFr.traitManager?.traits?.labels, href: 'Destination (ex. /credit ou https://…)', target: 'Ouverture', alt: 'Texte alternatif (ce que montre l\'image)', id: 'Ancre (lien /page#ancre)', 'data-icon': 'Icône' },
            attributes: { ...traductionFr.traitManager?.traits?.attributes, id: { placeholder: 'ex. nos-valeurs' }, alt: { placeholder: 'ex. Une cliente reçoit son carnet d\'épargne' } },
            options: { ...traductionFr.traitManager?.traits?.options, target: { false: 'Même onglet', _blank: 'Nouvel onglet' } },
        },
    },
    styleManager: { ...traductionFr.styleManager, properties: { ...(traductionFr.styleManager?.properties || {}), 'text-align': 'Alignement du texte', color: 'Couleur du texte', 'background-color': 'Couleur du fond',
        // Côtés des marges et des bordures, dimensions
        'margin-top-sub': 'Haut', 'margin-right-sub': 'Droite', 'margin-bottom-sub': 'Bas', 'margin-left-sub': 'Gauche', 'padding-top-sub': 'Haut', 'padding-right-sub': 'Droite', 'padding-bottom-sub': 'Bas', 'padding-left-sub': 'Gauche', 'border-width-sub': 'Épaisseur', 'border-style-sub': 'Trait', 'border-color-sub': 'Couleur', 'border-top-left-radius-sub': 'Haut gauche', 'border-top-right-radius-sub': 'Haut droite', 'border-bottom-right-radius-sub': 'Bas droite', 'border-bottom-left-radius-sub': 'Bas gauche', padding: 'Marge intérieure', margin: 'Marge extérieure', width: 'Largeur', 'max-width': 'Largeur maximale', 'min-height': 'Hauteur minimale', } },
};

/** Message dans le coin de l'écran (notifications de Filament, à défaut la zone d'état de la barre) ; détails en liste. */
function informer(message, type = 'success', details = []) {
    if (window.FilamentNotification) {
        const notification = new window.FilamentNotification().title(message)[type]();
        if (details.length) notification.body(details.map((d) => '• ' + d).join('<br>')).persistent();
        notification.send();
    } else {
        const zone = document.getElementById('etat-editeur');
        if (zone) zone.textContent = message;
    }
}

function ouvrirOnglet(nom) {
    document.querySelectorAll('.ed-onglets [data-onglet]').forEach((b) => {
        b.classList.toggle('on', b.dataset.onglet === nom);
        b.setAttribute('aria-selected', String(b.dataset.onglet === nom));
    });
    document.querySelectorAll('.ed-contenu [data-panneau]').forEach((p) => { p.hidden = p.dataset.panneau !== nom; });
}

/**
 * Ajout d'un bloc au clic. Section : après la section sélectionnée, sinon en bas de la page. Élément simple : dans le conteneur ou la colonne
 * sélectionné, sinon juste après l'élément sélectionné, sinon à la fin du contenu (.wrap) de la dernière section.
 */
function ajouterAuClic(bloc, editeur, config = {}) {
    const corps = editeur.getWrapper();
    const contenu = bloc.get('content');
    const html = typeof contenu === 'string' ? contenu.trim() : '';
    // Section : <section…>, bloc de données en section complète, section modèle (précédée de ses styles)
    // (un bloc de données « élément », comme la vidéo, se pose comme un élément simple)
    const typeDonnees = /^<div data-acep-bloc="([a-z-]+)"/.exec(html)?.[1];
    const estSection = html.startsWith('<section') || html.startsWith('<style') || (typeDonnees && !config.blocsDynamiques?.[typeDonnees]?.element);
    const choisi = editeur.getSelected();
    const premierNiveau = (c) => { let x = c; while (x && x.parent() && x.parent() !== corps) x = x.parent(); return x?.parent() === corps ? x : null; };
    let parent = corps;
    let position = corps.components().length;
    if (estSection) {
        const section = choisi && premierNiveau(choisi);
        if (section) position = section.index() + 1;
    } else if (choisi && ['acep-conteneur', 'acep-colonne'].includes(choisi.get('type'))) {
        // Conteneur ou colonne sélectionné : le bloc va dedans, à la fin
        parent = choisi;
        position = choisi.components().length;
    } else if (choisi && choisi.parent() === corps && (choisi.get('tagName') || '').toLowerCase() === 'section') {
        // Section sélectionnée : le bloc va à la fin de son contenu (.wrap)
        parent = choisi.find('.wrap')[0] || choisi;
        position = parent.components().length;
    } else if (choisi && choisi !== corps && choisi.parent()) {
        parent = choisi.parent();
        position = choisi.index() + 1;
    } else {
        const derniere = corps.components().filter((c) => (c.get('tagName') || '').toLowerCase() === 'section').pop();
        const contenuSection = derniere?.find('.wrap')[0] || derniere;
        if (contenuSection) {
            parent = contenuSection;
            position = contenuSection.components().length;
        }
    }
    const ajout = parent.components().add(contenu, { at: position });
    const nouveau = Array.isArray(ajout) ? ajout[0] : ajout;
    if (!nouveau) return;
    editeur.select(nouveau);
    nouveau.getEl()?.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function trierBlocs(blocs) {
    const rang = (b) => {
        const famille = b.get('category');
        const nom = typeof famille === 'string' ? famille : (famille?.get?.('label') || famille?.label || famille?.id || '');
        const i = ORDRE_CATEGORIES.indexOf(nom);
        return i === -1 ? ORDRE_CATEGORIES.length : i;
    };
    return [...blocs].map((b, i) => [b, i]).sort(([a, ia], [b, ib]) => rang(a) - rang(b) || ia - ib).map(([b]) => b);
}

/**
 * Types propres au site : icône (<i class="ico" data-icon="…">, dessinée dans le cadre seulement : la page enregistrée
 * garde la balise vide, que site.js dessine sur le site), lien, image, section (ancre).
 */
function brancherTypes(editeur) {
    const types = editeur.DomComponents;
    types.addType('acep-icone', {
        isComponent: (el) => el.tagName === 'I' && el.hasAttribute?.('data-icon'),
        model: { defaults: {
            tagName: 'i', name: 'Icône', droppable: false, editable: false, components: [],
            // Choix par aperçus, noms en français et recherche (choix-icones.js)
            traits: [{ type: 'acep-choix-icone', name: 'data-icon', label: 'Icône' }],
        } },
        view: {
            init() { this.listenTo(this.model, 'change:attributes:data-icon', this.dessiner); },
            onRender() { this.dessiner(); },
            dessiner() { this.el.innerHTML = svg(this.model.getAttributes()['data-icon']); },
        },
    });
    // Éléments ordinaires (textes, boutons, blocs) : pas de réglages techniques (identifiant, titre au survol)
    ['default', 'text'].forEach((type) => types.addType(type, { model: { defaults: { traits: [] } } }));
    types.addType('link', { model: { defaults: { traits: TRAITS_LIEN } } });
    types.addType('image', { model: { defaults: { traits: ['alt', TRAIT_CHANGER_IMAGE] } } });
    types.addType('acep-section', {
        isComponent: (el) => el.tagName === 'SECTION',
        model: { defaults: { tagName: 'section', name: 'Section', traits: ['id'] } },
    });
}

export function demarrer(config) {
    const editeur = grapesjs.init({
        container: '#gjs',
        cssIcons: '',
        telemetry: false,
        height: '100%',
        fromElement: false,
        storageManager: false,
        i18n: { locale: 'fr', detectLocale: false, messages: { fr: messagesFr } },
        canvas: { styles: config.styles },
        protectedCss: '',
        panels: { defaults: [] },
        deviceManager: { devices: [
            { id: 'ordinateur', name: 'Ordinateur', width: '' },
            { id: 'tablette', name: 'Tablette', width: '820px', widthMedia: '992px' },
            { id: 'telephone', name: 'Téléphone', width: '390px', widthMedia: '600px' },
        ] },
        blockManager: { appendTo: '#ed-blocs', blocks: blocsAcep(config.images), appendOnClick: (bloc, ed) => ajouterAuClic(bloc, ed, config) },
        layerManager: { appendTo: '#ed-calques', showWrapper: false },
        traitManager: { appendTo: '#ed-traits' },
        selectorManager: { componentFirst: true },
        plugins: [(ed) => brancherReglagesLiens(ed, config), brancherTypes, brancherMiseEnPage, (ed) => brancherChoixIcones(ed, config), brancherRemplacerImages, (ed) => brancherBlocsDynamiques(ed, config, informer), (ed) => brancherSectionsModeles(ed, config, informer),
            (ed) => brancherProprietes(ed, config.palette).forEach((secteur) => ed.StyleManager.addSector(secteur.id, secteur)),
            (ed) => brancherEnTete(ed, config, informer), brancherPanneauReglages, brancherLargeurs, brancherRedimension, (ed) => brancherGestes(ed, config, informer),
            (ed) => brancherBibliotheque(ed, config, informer, (bloc) => ajouterAuClic(bloc, ed, config)),
            (ed) => brancherColler(ed, config, informer),
            (ed) => brancherConfort(ed, config, informer, (bloc) => ajouterAuClic(bloc, ed, config))],
        assetManager: {
            assets: config.images, upload: config.envoi || false, uploadName: 'files', multiUpload: true, autoAdd: true,
            headers: { 'X-CSRF-TOKEN': config.jeton, Accept: 'application/json' }, embedAsBase64: false,
        },
        // Alignement du texte ici ; couleurs libres, typographie, espacements et bordures ajoutés par brancherProprietes
        // (proprietes.js, réglages à la façon d'Elementor ; pastilles = couleurs du site, elles suivent les Réglages).
        styleManager: { appendTo: '#ed-styles', sectors: [
            { id: 'alignement', name: 'Mise en forme', open: true, properties: [{
                property: 'text-align', type: 'radio', label: 'Alignement du texte', default: '',
                options: [{ id: 'left', label: 'Gauche' }, { id: 'center', label: 'Centré' }, { id: 'right', label: 'Droite' }],
            }] },
        ] },
    });
    brancherLisibilite(editeur);

    editeur.on('load', () => {
        const rte = editeur.RichTextEditor;
        ['underline', 'strikethrough', 'wrap'].forEach((action) => rte.get(action) && rte.remove(action));
        // Recherche dans les blocs ; deux premières familles ouvertes
        const ouvrirFamilles = (toutes) => editeur.Blocks.getCategories().forEach((f) => f.set('open', toutes || ORDRE_CATEGORIES.slice(0, 2).includes(f.get('label') || f.id)));
        // Familles proposées (actualités : textes et images seulement ; config.familles = clés de CATEGORIES)
        if (Array.isArray(config.familles)) {
            const permises = config.familles.map((cle) => CATEGORIES[cle]);
            editeur.Blocks.getAll().filter((b) => {
                const famille = b.get('category');
                return !permises.includes(famille?.label || famille?.id || famille);
            }).forEach((b) => editeur.Blocks.remove(b.id));
        }
        editeur.Blocks.render(trierBlocs(editeur.Blocks.getAll().models));
        ouvrirFamilles(false);
        const zone = document.getElementById('ed-blocs');
        if (zone && !zone.querySelector('.ed-recherche-blocs')) {
            const recherche = document.createElement('input');
            recherche.type = 'search';
            recherche.className = 'ed-recherche-blocs';
            recherche.placeholder = 'Rechercher un bloc (titre, image, cartes…)';
            recherche.setAttribute('aria-label', 'Rechercher un bloc');
            zone.prepend(recherche);
            const sansAccents = (t) => String(t).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
            recherche.addEventListener('input', () => {
                const mots = sansAccents(recherche.value).split(/\s+/).filter(Boolean);
                const tous = editeur.Blocks.getAll();
                const trouves = mots.length ? tous.filter((b) => {
                    const ou = sansAccents(b.get('label') + ' ' + (b.get('category')?.label || b.get('category')?.id || b.get('category') || ''));
                    return mots.every((m) => ou.includes(m));
                }) : tous.models;
                editeur.Blocks.render(trierBlocs(trouves));
                ouvrirFamilles(mots.length > 0);
            });
        }
        // Le cadre reprend l'enveloppe des pages du site (pages-site/show.blade.php) ; actualité : colonne de texte
        // .texte-riche de 920 px (actualites/article.blade.php)
        editeur.getWrapper().addAttributes({ class: config.classeCadre || 'page-editeur', id: config.identifiant });
        // Styles propres à l'éditeur (jamais enregistrés) : blocs de données encadrés, accordéons ouverts à la sélection
        const styles = editeur.Canvas.getDocument().createElement('style');
        // Couleurs du site choisies dans les Réglages (App\Support\CouleursSite::css) : l'éditeur montre le site tel qu'il est
        styles.textContent = STYLES_EDITEUR + STYLES_VISIBILITE + STYLES_ZONES_VIDES + (config.stylesCadre || '') + (config.couleursSite || '') + (config.typographieSite || '');
        editeur.Canvas.getDocument().head.appendChild(styles);
        editeur.UndoManager.clear();
        editeur.clearDirtyCount();
    });

    editeur.on('component:selected', (composant) => {
        document.getElementById('ed-rien')?.setAttribute('hidden', '');
        // Encadré « élément d'un bloc de données » (dynamiques.js) : seulement quand un bloc de données est choisi
        if (composant?.get('type') !== 'acep-dynamique') document.getElementById('ed-sous-element')?.setAttribute('hidden', '');
        ouvrirOnglet('reglages');
    });
    editeur.on('component:deselected', () => {
        if (!editeur.getSelected()) document.getElementById('ed-rien')?.removeAttribute('hidden');
    });

    // Image choisie dans la médiathèque : sa description devient le texte alternatif (s'il n'est pas déjà saisi)
    editeur.on('component:update:src', (composant) => {
        const image = editeur.AssetManager.get(composant.get('src'));
        const alt = composant.getAttributes().alt;
        if (image?.get('alt') && (!alt || (config.descriptionsExemple || []).includes(alt))) {
            composant.addAttributes({ alt: image.get('alt') });
        }
    });

    if (config.projet) {
        editeur.loadProjectData(config.projet);
    } else if (config.html) {
        editeur.setComponents(config.html);
    }

    // Vérification avant publication (App\Support\VerificationPage) : éléments à corriger entourés en rouge dans le
    // cadre (affichage seulement, jamais enregistré)
    const signalerProblemes = () => {
        const doc = editeur.Canvas.getDocument();
        const exemples = new Set(config.textesExemple || []);
        const descriptions = new Set(config.descriptionsExemple || []);
        if (!doc.getElementById('acep-a-corriger')) {
            const style = doc.createElement('style');
            style.id = 'acep-a-corriger';
            style.textContent = '.acep-a-corriger{outline:3px solid #d92d20 !important;outline-offset:3px}';
            doc.head.appendChild(style);
        }
        doc.querySelectorAll('.acep-a-corriger').forEach((e) => e.classList.remove('acep-a-corriger'));
        const marquer = (e) => e.classList.add('acep-a-corriger');
        doc.body.querySelectorAll('img').forEach((i) => {
            // Aperçus des blocs de données : contenu du site, pas de la page
            if (i.closest('[data-acep-bloc]') || i.getAttribute('aria-hidden') === 'true') return;
            if (!i.hasAttribute('alt') || descriptions.has(i.getAttribute('alt').trim())) marquer(i);
        });
        doc.body.querySelectorAll('a').forEach((a) => {
            if (a.closest('[data-acep-bloc]')) return;
            const adresse = (a.getAttribute('href') || '').trim();
            if (adresse === '' || adresse === '#') marquer(a);
        });
        const parcours = doc.createTreeWalker(doc.body, NodeFilter.SHOW_TEXT);
        for (let n = parcours.nextNode(); n; n = parcours.nextNode()) {
            if (exemples.has(n.nodeValue.replace(/\s+/g, ' ').trim()) && n.parentElement && !n.parentElement.closest('[data-acep-bloc]')) marquer(n.parentElement);
        }
        doc.querySelector('.acep-a-corriger')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    };

    let enCours = false;
    const enregistrer = async (publier, silencieux = false) => {
        if (enCours) return;
        enCours = true;
        try {
            // Contenu seulement (getHtml() l'entourerait d'une balise <body>)
            const html = editeur.getWrapper().components().map((c) => c.toHTML()).join('');
            const reponse = await fetch(config.enregistrement, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': config.jeton },
                body: JSON.stringify({ langue: config.langue, html, css: editeur.getCss({ avoidProtected: true }), projet: JSON.stringify(editeur.getProjectData()), publier, auto: silencieux, champs: window.AcepEnTete?.champs() }),
            });
            const resultat = await reponse.json().catch(() => ({}));
            if (reponse.status === 422 && resultat.problemes) {
                // Publication refusée : le brouillon est enregistré, les problèmes sont listés et montrés dans la page
                editeur.clearDirtyCount();
                window.AcepEnTete?.vider();
                const etatRefus = document.getElementById('etat-editeur');
                etatRefus?.classList.remove('ed-etat-modifie');
                if (etatRefus) etatRefus.textContent = 'Brouillon enregistré, publication refusée';
                informer(resultat.message, 'danger', resultat.problemes);
                signalerProblemes();
                return;
            }
            if (!reponse.ok) {
                const messages = {
                    401: 'votre session est terminée : reconnectez-vous dans un autre onglet, puis réessayez',
                    403: 'vous n\'avez pas le droit de modifier cette page',
                    404: 'la page n\'existe plus ou a été mise à la corbeille',
                    413: 'la page est trop lourde',
                    419: 'la session a expiré : rechargez la page dans un autre onglet, puis enregistrez à nouveau',
                    422: 'le contenu envoyé n\'est pas valide',
                };
                const premiere = resultat.errors ? Object.values(resultat.errors)[0]?.[0] : null;
                throw new Error(premiere || messages[reponse.status] || ('erreur ' + reponse.status + ' du serveur'));
            }
            editeur.clearDirtyCount();
            window.AcepEnTete?.vider();
            const etat = document.getElementById('etat-editeur');
            etat?.classList.remove('ed-etat-modifie');
            if (etat) etat.textContent = (silencieux ? 'Enregistré automatiquement à ' : 'Enregistré à ') + new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
            if (silencieux) return;
            editeur.Canvas.getDocument().querySelectorAll('.acep-a-corriger').forEach((e) => e.classList.remove('acep-a-corriger'));
            informer(resultat.message);
            if (resultat.avertissements?.length) informer('À vérifier :', 'warning', resultat.avertissements);
            config.apresEnregistrement?.();
        } catch (erreur) {
            if (silencieux) return;
            informer('Enregistrement impossible : ' + erreur.message + '. Vos modifications sont toujours dans l\'éditeur : réessayez.', 'danger');
        } finally {
            enCours = false;
        }
    };

    // Indicateur « Modifications non enregistrées » (effacé à l'enregistrement : zone réécrite par enregistrer())
    editeur.on('update', () => {
        const etat = document.getElementById('etat-editeur');
        if (etat && editeur.getDirtyCount() > 0) {
            etat.textContent = '● Modifications non enregistrées';
            etat.classList.add('ed-etat-modifie');
        }
    });

    editeur.Commands.add('acep-enregistrer', { run: () => enregistrer(false) });
    editeur.Commands.add('acep-publier', { run: () => enregistrer(true) });
    editeur.Keymaps.add('acep-enregistrer', '⌘+s, ctrl+s', 'acep-enregistrer', { prevent: true });

    if (config.autoEnregistrement) {
        setInterval(() => { if (editeur.getDirtyCount() > 0) enregistrer(false, true); }, 60000);
    }

    // Barre du haut et onglets (délégation : la barre est redessinée par Livewire après chaque enregistrement)
    document.addEventListener('click', (evenement) => {
        const commande = evenement.target.closest('[data-commande]');
        if (commande) {
            const nom = commande.dataset.commande;
            if (nom === 'annuler') editeur.UndoManager.undo();
            else if (nom === 'retablir') editeur.UndoManager.redo();
            else editeur.runCommand(nom);
            return;
        }
        const appareil = evenement.target.closest('[data-appareil]');
        if (appareil) {
            editeur.setDevice(appareil.dataset.appareil);
            return;
        }
        const onglet = evenement.target.closest('.ed-onglets [data-onglet]');
        if (onglet) ouvrirOnglet(onglet.dataset.onglet);
    });

    window.addEventListener('beforeunload', (evenement) => {
        if (editeur.getDirtyCount() > 0) {
            evenement.preventDefault();
            evenement.returnValue = '';
        }
    });

    window.EditeurPagesAcep.instance = editeur;

    return editeur;
}

// instance : éditeur ouvert (contrôles dans un navigateur, tests/navigateur)
window.EditeurPagesAcep = { demarrer, instance: null };
