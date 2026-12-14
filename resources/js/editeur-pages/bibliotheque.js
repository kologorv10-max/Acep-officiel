// Bibliothèque de modèles et ajout de sections, à la façon d'Elementor (groupe P2, lot d) :
// - fenêtre « Modèles » (bouton de la barre) : onglets Sections (sections ACEP prêtes à l'emploi), Pages (modèles de
//   page entière : présentation, campagne, appel d'offres, événement) et Mes modèles (sections et pages enregistrées) ;
//   « Enregistrer cette page comme modèle » dans l'onglet Mes modèles ; ouverte d'elle-même sur une page vide ;
//   « Aperçu » de chaque modèle avant insertion (rendu avec les styles du site, ordinateur ou téléphone) ;
// - bouton « + » sous la section survolée : choix d'une structure (1 à 4 colonnes) ou d'un modèle ;
// - liens : destination choisie dans la liste des pages du site (ou saisie), case « nofollow » ;
// - images : bouton « Changer l'image » ; recherche dans la médiathèque.
// API natives de GrapesJS seulement (Modal, Blocks, TraitManager, AssetManager), sans dépendance.
import { vignette } from './blocs';

/** Aperçu d’un modèle : blocs de données (repères vides) signalés ; sans script : les animations d’apparition restent visibles. */
const STYLES_APERCU = 'body{margin:0}[data-acep-bloc]:empty{display:flex;align-items:center;justify-content:center;min-height:90px;margin:12px;border:2px dashed #9bb7b1;border-radius:10px;color:#4b5b57;font:13px Poppins,sans-serif}[data-acep-bloc]:empty::before{content:"↻ Contenu tiré du site"}';

const echapper = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
const sansAccents = (t) => String(t ?? '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

/** Sections de l'onglet « Sections » : blocs existants (identifiants de blocs.js). */
const SECTIONS = ['bandeau', 'texte-image', 'trois-cartes', 'etapes', 'temoignages', 'accordeon', 'appel-action'];

/** Section de texte (titre, paragraphe, liste), utilisée par les modèles de page. */
const SECTION_TEXTE = (ed) => `<section class="py-10"><div class="wrap">${contenuBloc(ed, 'titre-section')}${contenuBloc(ed, 'paragraphe')}${contenuBloc(ed, 'liste')}</div></section>`;
const SECTION_GALERIE = (ed) => `<section class="py-10"><div class="wrap">${contenuBloc(ed, 'titre-section')}${contenuBloc(ed, 'galerie')}</div></section>`;

/** Modèles de page entière, composés des blocs ACEP (leurs textes d'exemple bloquent la publication tant qu'ils restent). */
const MODELES_PAGES = [
    { id: 'presentation', nom: 'Page de présentation', description: 'Bandeau, texte et image, trois cartes, appel à l’action', icone: 'panel-top',
        parties: ['bandeau', 'texte-image', 'trois-cartes', 'appel-action'] },
    { id: 'campagne', nom: 'Campagne (offre, promotion)', description: 'Bandeau, étapes, témoignages, appel à l’action', icone: 'megaphone',
        parties: ['bandeau', 'etapes', 'temoignages', 'appel-action'] },
    { id: 'appel-offres', nom: 'Appel d’offres ou avis', description: 'Bandeau, texte et liste, questions et réponses, appel à l’action', icone: 'list',
        parties: ['bandeau', SECTION_TEXTE, 'accordeon', 'appel-action'] },
    { id: 'evenement', nom: 'Événement', description: 'Bandeau, texte et image, programme en étapes, galerie de photos', icone: 'galerie',
        parties: ['bandeau', 'texte-image', 'etapes', SECTION_GALERIE, 'appel-action'] },
];

/** Structures du « + » : section vide ou section à colonnes (blocs colonnes-N de blocs.js). */
const STRUCTURES = [
    { id: 1, nom: 'Une colonne', icone: 'colonne-1' },
    { id: 2, nom: '2 colonnes', icone: 'columns-2' },
    { id: 3, nom: '3 colonnes', icone: 'columns-3' },
    { id: 4, nom: '4 colonnes', icone: 'columns-4' },
];

function contenuBloc(ed, id) {
    const contenu = ed.Blocks.get(id)?.get('content');
    return typeof contenu === 'string' ? contenu : '';
}

function htmlStructure(ed, n) {
    return `<section class="py-10"><div class="wrap">${n > 1 ? contenuBloc(ed, 'colonnes-' + n) : ''}</div></section>`;
}

function htmlModelePage(ed, modele) {
    return modele.parties.map((p) => (typeof p === 'function' ? p(ed) : contenuBloc(ed, p))).join('');
}

/** Section de premier niveau qui contient le composant (ou lui-même). */
function sectionDe(ed, composant) {
    let c = composant;
    while (c && c.parent() && c.parent() !== ed.getWrapper()) c = c.parent();
    return c && c.parent() === ed.getWrapper() ? c : null;
}

export function brancherBibliotheque(editeur, config, informer, ajouterBloc) {
    const pageEntiere = !!config.pageEntiere;

    /** Insère du HTML de section : après la section du « + » (apres), sinon comme un clic sur un bloc (ajouterAuClic). */
    const insererSection = (html, idBloc, apres = null) => {
        const wrapper = editeur.getWrapper();
        let ajoutes;
        if (apres && apres.parent() === wrapper) {
            ajoutes = wrapper.components().add(html, { at: wrapper.components().indexOf(apres) + 1 });
        } else if (idBloc && editeur.Blocks.get(idBloc)) {
            ajouterBloc(editeur.Blocks.get(idBloc));
            return;
        } else {
            ajoutes = wrapper.components().add(html);
        }
        const premier = Array.isArray(ajoutes) ? ajoutes[0] : ajoutes;
        if (premier) {
            editeur.select(premier);
            premier.getEl()?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    };

    const remplacerPage = (html, nom) => {
        const vide = editeur.getWrapper().components().length === 0;
        if (!vide && !window.confirm(`Remplacer tout le contenu de la page par le modèle « ${nom} » ?\n\nLe dernier brouillon enregistré reste disponible dans « Historique ».`)) return false;
        editeur.select(null);
        editeur.getWrapper().components().reset();
        editeur.getWrapper().components().add(html);
        informer(`Modèle « ${nom} » posé. Remplacez les textes et images d’exemple, puis enregistrez.`);
        return true;
    };

    const sectionsDispo = () => SECTIONS.filter((id) => editeur.Blocks.get(id));
    const mesModeles = () => (config.sectionsModeles || []).filter((m) => m.genre !== 'page' ? !!editeur.Blocks.get(m.id) : pageEntiere);
    const disponible = () => sectionsDispo().length > 0 || mesModeles().length > 0 || pageEntiere;

    // Fenêtre « Modèles »
    const carte = (attrs, icone, nom, description, bouton) => `<li class="ed-modele"><span class="ed-modele-vignette">${icone.startsWith('<') ? icone : vignette(icone)}</span>`
        + `<span class="ed-modele-texte"><strong>${echapper(nom)}</strong>${description ? `<small>${echapper(description)}</small>` : ''}</span>`
        + `<span class="ed-modele-actions"><button type="button" class="ed-btn ed-btn-leger" data-apercu aria-label="Aperçu de « ${echapper(nom)} »">Aperçu</button>`
        + `<button type="button" class="ed-btn" ${attrs}>${bouton}</button></span></li>`;

    /** HTML montré par « Aperçu » : celui qui sera inséré (section partagée : son contenu, pas le repère). */
    const htmlApercu = (bouton) => {
        if (bouton.dataset.page) {
            const modele = MODELES_PAGES.find((m) => m.id === bouton.dataset.page);
            return modele ? htmlModelePage(editeur, modele) : '';
        }
        const miens = (config.sectionsModeles || []).find((m) => m.id === (bouton.dataset.maPage || bouton.dataset.section));
        if (miens) return miens.copie || miens.contenu || '';
        const contenu = contenuBloc(editeur, bouton.dataset.section);
        return contenu || '';
    };

    /** Document de l'aperçu : feuilles de style du cadre de l'éditeur (site, couleurs choisies) + enveloppe de la page. */
    const documentApercu = (html) => {
        const tete = [...editeur.Canvas.getDocument().head.querySelectorAll('link[rel="stylesheet"], style')].map((e) => e.outerHTML).join('');
        const enveloppe = editeur.getWrapper().getAttributes();
        return `<!doctype html><html lang="fr"><head><meta charset="utf-8">${tete}<style>${STYLES_APERCU}</style></head>`
            + `<body><div class="${echapper(enveloppe.class || '')}" id="${echapper(enveloppe.id || '')}">${html}</div></body></html>`;
    };

    /** Vue « Aperçu » dans la fenêtre : rendu réduit à la largeur de la fenêtre, bouton Insérer ou Utiliser, retour. */
    const afficherApercu = (racine, carteLi, ongletCourant) => {
        const action = carteLi.querySelector('button:not([data-apercu])');
        const nom = carteLi.querySelector('strong')?.textContent || '';
        const html = htmlApercu(action);
        const zone = racine.querySelector('.ed-bibliotheque-contenu');
        zone.innerHTML = `<div class="ed-apercu-modele"><div class="ed-apercu-barre"><button type="button" class="ed-btn ed-btn-leger" data-retour-modeles="${ongletCourant}">← Retour</button>`
            + `<strong>${echapper(nom)}</strong><span class="ed-seg" role="group" aria-label="Largeur de l’aperçu"><button type="button" class="on" data-apercu-largeur="1280">Ordinateur</button><button type="button" data-apercu-largeur="390">Téléphone</button></span>`
            + `${action.outerHTML}</div><div class="ed-apercu-cadre"><iframe title="Aperçu de « ${echapper(nom)} »" sandbox="allow-same-origin" tabindex="-1"></iframe></div>`
            + '<p class="ed-modeles-aide">Aperçu : les blocs reliés aux données (↻) s’affichent une fois posés dans la page.</p></div>';
        const cadre = zone.querySelector('.ed-apercu-cadre');
        const iframe = zone.querySelector('iframe');
        let largeur = 1280;
        const ajuster = () => {
            const doc = iframe.contentDocument;
            if (!doc?.body) return;
            const echelle = Math.min(1, cadre.clientWidth / largeur);
            iframe.style.width = largeur + 'px';
            const hauteur = Math.max(200, doc.documentElement.scrollHeight);
            iframe.style.height = hauteur + 'px';
            iframe.style.transform = `scale(${echelle})`;
            cadre.style.height = Math.ceil(hauteur * echelle) + 'px';
        };
        iframe.addEventListener('load', () => {
            ajuster();
            // Images et polices chargées après : nouvelle mesure
            iframe.contentWindow?.addEventListener('load', ajuster);
            setTimeout(ajuster, 400);
        });
        iframe.srcdoc = documentApercu(html);
        zone.querySelector('.ed-apercu-barre .ed-seg').addEventListener('click', (e) => {
            const b = e.target.closest('[data-apercu-largeur]');
            if (!b) return;
            e.stopPropagation();
            largeur = Number(b.dataset.apercuLargeur);
            b.parentElement.querySelectorAll('button').forEach((x) => x.classList.toggle('on', x === b));
            iframe.style.width = largeur + 'px';
            setTimeout(ajuster, 50);
        });
        zone.scrollTop = 0;
        zone.querySelector('[data-retour-modeles]').focus();
    };

    const contenuOnglet = (onglet) => {
        if (onglet === 'sections') {
            return `<ul class="ed-modeles">${sectionsDispo().map((id) => {
                const b = editeur.Blocks.get(id);
                return carte(`data-section="${id}"`, b.get('media') || 'layout-grid', b.get('label'), '', 'Insérer');
            }).join('')}</ul>`;
        }
        if (onglet === 'pages') {
            return '<p class="ed-modeles-aide">Le modèle remplace le contenu de la page. Ses textes et images d’exemple sont à remplacer avant de publier.</p>'
                + `<ul class="ed-modeles">${MODELES_PAGES.map((m) => carte(`data-page="${m.id}"`, m.icone, m.nom, m.description, 'Utiliser')).join('')}</ul>`;
        }
        const miens = mesModeles();
        const liste = miens.length
            ? `<ul class="ed-modeles">${miens.map((m) => carte(m.genre === 'page' ? `data-ma-page="${echapper(m.id)}"` : `data-section="${echapper(m.id)}"`,
                m.genre === 'page' ? 'panel-top' : 'star', m.nom, (m.genre === 'page' ? 'Page entière' : 'Section') + (m.description ? ' — ' + m.description : ''),
                m.genre === 'page' ? 'Utiliser' : 'Insérer')).join('')}</ul>`
            : '<p class="ed-modeles-aide">Aucun modèle pour l’instant. Une section s’enregistre par l’icône signet de sa barre d’outils.</p>';
        const enregistrer = pageEntiere && config.enregistrementModele
            ? '<p><button type="button" class="ed-btn ed-btn-vert" data-enregistrer-page>Enregistrer cette page comme modèle</button></p>' : '';
        return enregistrer + liste + '<p class="ed-modeles-aide">Renommer ou supprimer : écran « Pages › Sections modèles ».</p>';
    };

    const ouvrir = (onglet = 'sections', apres = null) => {
        const onglets = [['sections', 'Sections'], pageEntiere ? ['pages', 'Pages'] : null, ['miens', 'Mes modèles']].filter(Boolean);
        if (!onglets.some(([id]) => id === onglet)) onglet = onglets[0][0];
        const racine = document.createElement('div');
        racine.className = 'ed-bibliotheque';
        racine.innerHTML = `<div class="ed-seg" role="tablist" aria-label="Type de modèle">${onglets.map(([id, nom]) => `<button type="button" role="tab" data-onglet-modeles="${id}" aria-selected="${id === onglet}">${nom}</button>`).join('')}</div><div class="ed-bibliotheque-contenu"></div>`;
        const afficher = (id) => {
            racine.querySelectorAll('[data-onglet-modeles]').forEach((b) => b.setAttribute('aria-selected', String(b.dataset.ongletModeles === id)));
            racine.querySelector('.ed-bibliotheque-contenu').innerHTML = contenuOnglet(id);
        };
        let ongletCourant = onglet;
        racine.addEventListener('click', async (e) => {
            const cible = e.target.closest('button');
            if (!cible) return;
            if (cible.dataset.ongletModeles) { ongletCourant = cible.dataset.ongletModeles; return afficher(ongletCourant); }
            if (cible.dataset.retourModeles) return afficher(cible.dataset.retourModeles);
            if (cible.hasAttribute('data-apercu')) return afficherApercu(racine, cible.closest('.ed-modele'), ongletCourant);
            if (cible.dataset.apercuLargeur) return;
            if (cible.dataset.section) {
                const bloc = editeur.Blocks.get(cible.dataset.section);
                editeur.Modal.close();
                return insererSection(contenuBloc(editeur, cible.dataset.section) || bloc?.get('content'), cible.dataset.section, apres);
            }
            if (cible.dataset.page) {
                const modele = MODELES_PAGES.find((m) => m.id === cible.dataset.page);
                if (modele && remplacerPage(htmlModelePage(editeur, modele), modele.nom)) editeur.Modal.close();
                return;
            }
            if (cible.dataset.maPage) {
                const modele = (config.sectionsModeles || []).find((m) => m.id === cible.dataset.maPage);
                if (modele && remplacerPage(modele.contenu, modele.nom)) editeur.Modal.close();
                return;
            }
            if (cible.hasAttribute('data-enregistrer-page')) {
                if (await enregistrerPage()) afficher('miens');
            }
        });
        afficher(onglet);
        editeur.Modal.open({ title: 'Modèles', content: racine, attributes: { class: 'ed-modal-modeles' } });
    };

    const enregistrerPage = async () => {
        const composants = editeur.getWrapper().components();
        if (!composants.length) {
            informer('La page est vide : rien à enregistrer comme modèle.', 'warning');
            return false;
        }
        const nom = window.prompt('Nom du modèle de page :', '');
        if (!nom || !nom.trim()) return false;
        try {
            const reponse = await fetch(config.enregistrementModele, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': config.jeton },
                body: JSON.stringify({ nom: nom.trim(), genre: 'page', html: composants.map((c) => c.toHTML()).join(''), css: editeur.getCss({ avoidProtected: true }) || '' }),
            });
            const resultat = await reponse.json().catch(() => ({}));
            if (!reponse.ok) throw new Error((resultat.errors && Object.values(resultat.errors)[0]?.[0]) || resultat.message || 'erreur ' + reponse.status);
            config.sectionsModeles = [resultat.bloc, ...(config.sectionsModeles || [])];
            informer(resultat.message);
            return true;
        } catch (erreur) {
            informer('Modèle non enregistré : ' + erreur.message, 'danger');
            return false;
        }
    };

    editeur.Commands.add('acep-modeles', { run: (ed, s, options = {}) => ouvrir(options.onglet, options.apres || null) });

    // « + » : choix d'une structure, ou d'un modèle (fenêtre Modèles, insertion après la même section)
    editeur.Commands.add('acep-ajouter-section', {
        run(ed, s, options = {}) {
            const cible = options.apres || sectionDe(ed, ed.getSelected());
            const racine = document.createElement('div');
            racine.className = 'ed-bibliotheque';
            racine.innerHTML = '<p class="ed-modeles-aide">Choisissez la structure de la nouvelle section :</p>'
                + `<ul class="ed-structures">${STRUCTURES.map((st) => `<li><button type="button" data-structure="${st.id}">${vignette(st.icone)}<span>${st.nom}</span></button></li>`).join('')}</ul>`
                + '<p><button type="button" class="ed-btn" data-vers-modeles>Choisir une section prête à l’emploi…</button></p>';
            racine.addEventListener('click', (e) => {
                const bouton = e.target.closest('button');
                if (!bouton) return;
                if (bouton.dataset.structure) {
                    editeur.Modal.close();
                    insererSection(htmlStructure(editeur, Number(bouton.dataset.structure)), null, cible);
                } else if (bouton.hasAttribute('data-vers-modeles')) {
                    editeur.Modal.close();
                    ouvrir('sections', cible);
                }
            });
            editeur.Modal.open({ title: 'Ajouter une section', content: racine, attributes: { class: 'ed-modal-modeles' } });
        },
    });

    editeur.on('load', () => {
        // Bouton « Modèles » de la barre : masqué s'il n'a rien à proposer (actualités)
        document.querySelectorAll('[data-commande="acep-modeles"]').forEach((b) => { b.hidden = !disponible(); });
        if (pageEntiere) brancherPlus();
        // Page vide : la fenêtre s'ouvre sur les modèles de page (comme Elementor à la création d'une page)
        if (pageEntiere && editeur.getWrapper().components().length === 0) setTimeout(() => ouvrir('pages'), 300);
        brancherRechercheMedias();
    });

    // Bouton « + » sous la section survolée (pages seulement : une actualité ou une fiche n'a pas de sections)
    function brancherPlus() {
        const canevas = editeur.Canvas.getElement();
        const plus = document.createElement('button');
        plus.type = 'button';
        plus.className = 'ed-plus';
        plus.textContent = '+';
        plus.title = 'Ajouter une section ici';
        plus.setAttribute('aria-label', 'Ajouter une section après celle-ci');
        plus.hidden = true;
        canevas.appendChild(plus);
        let survolee = null;
        const placer = () => {
            const el = survolee?.getEl();
            if (!el || !el.isConnected) { plus.hidden = true; return; }
            const cadre = editeur.Canvas.getFrameEl().getBoundingClientRect();
            const zone = canevas.getBoundingClientRect();
            const r = el.getBoundingClientRect();
            const haut = cadre.top - zone.top + r.bottom;
            plus.hidden = haut < 0 || haut > zone.height;
            plus.style.top = haut + 'px';
            plus.style.left = (cadre.left - zone.left + r.left + r.width / 2) + 'px';
        };
        editeur.on('component:hovered', (composant) => {
            const section = composant && sectionDe(editeur, composant);
            if (!section) return;
            survolee = section;
            placer();
        });
        editeur.Canvas.getWindow().addEventListener('scroll', placer, { passive: true });
        editeur.on('component:remove canvas:frame:load device:select', () => { plus.hidden = true; survolee = null; });
        canevas.addEventListener('mouseleave', () => { plus.hidden = true; });
        plus.addEventListener('click', () => editeur.runCommand('acep-ajouter-section', { apres: survolee }));
    }

    // Recherche dans la médiathèque (nom du fichier, description)
    function brancherRechercheMedias() {
        const am = editeur.AssetManager;
        editeur.on('asset:open', () => setTimeout(() => {
            const conteneur = document.querySelector('.gjs-am-assets-cont');
            if (!conteneur) return;
            let champ = conteneur.querySelector('.ed-recherche-medias');
            if (!champ) {
                champ = document.createElement('input');
                champ.type = 'search';
                champ.className = 'ed-recherche-medias';
                champ.placeholder = 'Rechercher une image (nom, description)';
                champ.setAttribute('aria-label', 'Rechercher une image');
                conteneur.prepend(champ);
                champ.addEventListener('input', () => {
                    const mots = sansAccents(champ.value).split(/\s+/).filter(Boolean);
                    const toutes = am.getAll();
                    am.render(mots.length ? toutes.filter((a) => {
                        const texte = sansAccents((a.get('name') || '') + ' ' + (a.get('alt') || '') + ' ' + (a.getSrc?.() || a.get('src') || '').split('/').pop());
                        return mots.every((m) => texte.includes(m));
                    }) : toutes.models);
                });
            }
            champ.value = '';
            am.render(am.getAll().models);
            champ.focus();
        }, 0));
    }
}

/** Types de réglages : lien choisi dans la liste des pages, nofollow, « Changer l'image ». */
export function brancherReglagesLiens(editeur, config) {
    const pages = Object.entries(config.pagesSite || {});
    if (pages.length && !document.getElementById('ed-pages-site')) {
        const liste = document.createElement('datalist');
        liste.id = 'ed-pages-site';
        liste.innerHTML = pages.map(([chemin, nom]) => `<option value="${echapper(chemin)}">${echapper(nom)}</option>`).join('');
        document.body.appendChild(liste);
    }

    // Destination : champ libre avec la liste des pages du site (datalist) ; /chemin, https://, mailto:, tel:, #ancre
    editeur.TraitManager.addType('acep-lien', {
        createInput({ trait }) {
            const champ = document.createElement('input');
            champ.type = 'text';
            champ.setAttribute('list', 'ed-pages-site');
            champ.placeholder = trait.get('placeholder') || 'Choisir une page ou saisir /adresse, https://…';
            return champ;
        },
        onEvent({ elInput, component }) {
            component.addAttributes({ href: elInput.value.trim() });
        },
        onUpdate({ elInput, component }) {
            elInput.value = component.getAttributes().href || '';
        },
    });

    // nofollow : jeton du rel (les autres jetons, comme noopener, sont gardés)
    editeur.TraitManager.addType('acep-nofollow', {
        createInput() {
            const etiquette = document.createElement('label');
            etiquette.className = 'ed-case';
            etiquette.innerHTML = '<input type="checkbox"> <span>Ne pas transmettre de crédit au site lié (nofollow, lien sponsorisé)</span>';
            return etiquette;
        },
        onEvent({ elInput, component }) {
            const jetons = (component.getAttributes().rel || '').split(/\s+/).filter((j) => j && j !== 'nofollow');
            if (elInput.querySelector('input').checked) jetons.push('nofollow');
            if (jetons.length) component.addAttributes({ rel: jetons.join(' ') });
            else component.removeAttributes('rel');
        },
        onUpdate({ elInput, component }) {
            elInput.querySelector('input').checked = (component.getAttributes().rel || '').split(/\s+/).includes('nofollow');
        },
    });
}

/** Réglages communs d'un lien (mise-en-page.js) : destination, ouverture, nofollow. */
export const TRAITS_LIEN = [
    { type: 'acep-lien', name: 'href', label: 'Destination' },
    { type: 'select', name: 'target', options: [{ id: '', label: 'Même onglet' }, { id: '_blank', label: 'Nouvel onglet' }] },
    { type: 'acep-nofollow', name: 'rel', label: 'Référencement' },
];

/** Bouton « Changer l'image » (onglet Contenu d'une image) : médiathèque, puis la description devient le texte alternatif. */
export const TRAIT_CHANGER_IMAGE = {
    type: 'button', name: 'acep-changer-image', label: false, text: 'Changer l’image', full: true,
    command: (ed) => {
        const image = ed.getSelected();
        if (!image) return;
        let fait = false;
        ed.Assets.open({
            select(asset) {
                if (fait) return;
                fait = true;
                image.set('src', asset.getSrc());
                ed.Assets.close();
            },
        });
    },
};
