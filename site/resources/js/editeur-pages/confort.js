/**
 * Confort de l'éditeur à la façon d'Elementor (groupe P3, lot a, de doc/AUDIT_EDITEUR.md) :
 * - onglet « Actions » : liste des dernières actions (historique d'annulation de GrapesJS, groupé), un clic ramène
 *   la page à cet état (les actions suivantes restent rétablissables tant qu'on ne modifie rien) ;
 * - recherche rapide (Ctrl+E, comme le Finder d'Elementor) : commandes, éléments de la page, blocs, sections
 *   modèles, autres pages du site à ouvrir dans l'éditeur ;
 * - largeur du panneau réglable à la souris ou au clavier (poignée à droite, double-clic = largeur d'origine),
 *   retenue dans le navigateur ;
 * - copier-coller d'une page à l'autre : l'élément copié (Ctrl+C) est gardé dans le navigateur (localStorage) et
 *   collé par Ctrl+V dans une autre page ouverte ensuite.
 * API natives de GrapesJS seulement (UndoManager, Modal, Commands, Keymaps), sans dépendance.
 */

const echapper = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
const sansAccents = (t) => String(t ?? '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
const court = (t, n = 40) => { const x = String(t || '').replace(/\s+/g, ' ').trim(); return x.length > n ? x.slice(0, n - 1) + '…' : x; };

const CLE_LARGEUR = 'acep-editeur-largeur-panneau';
const CLE_PRESSE_PAPIERS = 'acep-editeur-presse-papiers';
const LARGEUR = { origine: 300, min: 260, max: 520 };

/** Stockage du navigateur : peut être refusé (navigation privée, réglages) ; l'éditeur fonctionne sans. */
const lire = (cle) => { try { return window.localStorage.getItem(cle); } catch { return null; } };
const ecrire = (cle, valeur) => { try { window.localStorage.setItem(cle, valeur); return true; } catch { return false; } };

export function brancherConfort(editeur, config = {}, informer = () => {}, ajouterBloc = null) {
    const um = editeur.UndoManager;

    // ---------- Liste des actions ----------
    /**
     * Nom lisible d'une action de la pile d'annulation. Ajout et suppression : object = la collection, after = l'élément
     * (ou la règle de style) ; modification : object = l'élément ou la règle, after = les champs changés.
     */
    function libelleAction(action) {
        const cible = action?.type === 'change' ? action.object : action?.after;
        // Sélection d'un élément (GrapesJS la garde dans la pile d'annulation) : pas une modification de la page
        if (cible?.get?.('component') || !cible) return null;
        const nom = (c) => { const n = c?.getName?.() || 'élément'; return court(/^(Div|Box|Bloc)$/i.test(n) ? 'Bloc' : n, 36); };
        // Règle de style (#id d'un élément) : créée, modifiée ou retirée
        if (typeof cible?.selectorsToString === 'function') {
            const id = (cible.selectorsToString() || '').match(/#([\w-]+)/)?.[1];
            const c = id ? editeur.getWrapper().find('#' + id)[0] : null;
            return 'Style : ' + (c ? nom(c) : court(cible.selectorsToString(), 30));
        }
        if (typeof cible?.getName === 'function') {
            if (action.type === 'add') return 'Ajout : ' + nom(cible);
            if (action.type === 'remove') return 'Suppression : ' + nom(cible);
            const changes = Object.keys(action.after || {});
            if (changes.includes('locked')) return (cible.get('locked') ? 'Verrouillage : ' : 'Déverrouillage : ') + nom(cible);
            if (changes.includes('attributes') || changes.includes('src')) return 'Réglage : ' + nom(cible);
            if (changes.includes('classes')) return 'Apparence : ' + nom(cible);
            if (changes.some((x) => ['content', 'components'].includes(x))) return 'Texte : ' + nom(cible);
            if (changes.includes('tagName')) return 'Type de texte : ' + nom(cible);
            return 'Modification : ' + nom(cible);
        }
        if (action?.type === 'reset') return 'Contenu remplacé';
        return null;
    }

    function groupes() {
        try { return um.getGroupedStack(); } catch { return []; }
    }

    function afficherActions() {
        const liste = document.getElementById('ed-actions');
        if (!liste) return;
        const pointeur = um.getPointer();
        const g = groupes();
        // Groupes nommés seulement (une simple sélection d'élément n'en est pas un) ; plus récent en haut, comme Elementor
        const visibles = g.map((groupe, i) => ({ groupe, i, libelles: [...new Set(groupe.actions.map(libelleAction).filter(Boolean))]
            // Libellé le plus parlant en premier (les morceaux de texte « Texte » en dernier)
            .sort((x, y) => / : Texte$/.test(x) - / : Texte$/.test(y)) })).filter((v) => v.libelles.length);
        const faits = visibles.filter((v) => v.groupe.index <= pointeur);
        const actuel = faits.at(-1);
        const lignes = visibles.map((v) => {
            const fait = v.groupe.index <= pointeur;
            const estActuel = v === actuel;
            const titre = v.libelles[0] + (v.libelles.length > 1 ? ` (+${v.libelles.length - 1})` : '');
            return `<li><button type="button" data-groupe="${v.i}" class="${fait ? '' : 'ed-annulee'} ${estActuel ? 'ed-actuelle' : ''}" ${estActuel ? 'aria-current="step"' : ''} title="${echapper(v.libelles.join(' · '))}">${echapper(titre)}${fait ? '' : ' <small>(annulée)</small>'}</button></li>`;
        }).reverse();
        const debut = !actuel;
        lignes.push(`<li><button type="button" data-groupe="debut" class="${debut ? 'ed-actuelle' : ''}" ${debut ? 'aria-current="step"' : ''}>Page ouverte (état de départ)</button></li>`);
        liste.innerHTML = lignes.join('');
    }
    let minuterie = null;
    const afficherBientot = () => { clearTimeout(minuterie); minuterie = setTimeout(afficherActions, 150); };
    editeur.on('update undo redo load', afficherBientot);

    document.addEventListener('click', (e) => {
        const bouton = e.target.closest('#ed-actions [data-groupe]');
        if (!bouton) return;
        if (editeur.getModel().isEditing?.()) editeur.getSelected()?.getView?.()?.disableEditing?.();
        if (bouton.dataset.groupe === 'debut') um.undoAll();
        else um.goToGroup(groupes()[Number(bouton.dataset.groupe)]);
        afficherActions();
    });

    // ---------- Recherche rapide (Ctrl+E) ----------
    function entrees() {
        const liste = [];
        const commande = (nom, id, aide = '') => liste.push({ genre: 'Commande', nom, aide, faire: () => editeur.runCommand(id) });
        commande('Enregistrer le brouillon', 'acep-enregistrer', 'Ctrl+S');
        commande('Publier', 'acep-publier');
        if (editeur.Commands.has('acep-modeles')) commande('Modèles (sections et pages)', 'acep-modeles');
        commande('Calques (structure de la page)', 'acep-calques', 'Ctrl+I');
        commande('Raccourcis clavier', 'acep-raccourcis', 'Ctrl+?');
        commande('Masquer ou afficher le panneau', 'acep-panneau', 'Ctrl+P');
        [['ordinateur', 'Ordinateur'], ['tablette', 'Tablette'], ['telephone', 'Téléphone']].forEach(([id, nom]) => liste.push({ genre: 'Appareil', nom: 'Aperçu : ' + nom, faire: () => editeur.setDevice(id) }));
        const apercu = document.querySelector('.ed-barre a[href*="/apercu/"]');
        if (apercu) liste.push({ genre: 'Commande', nom: 'Aperçu du brouillon (nouvel onglet)', faire: () => window.open(apercu.href, '_blank', 'noopener') });
        // Éléments de la page : sections et titres
        editeur.getWrapper().find('section, h1, h2, h3').forEach((c) => {
            if (c.get('selectable') === false) return;
            liste.push({ genre: 'Dans la page', nom: c.getName(), faire: () => { editeur.select(c); c.getEl()?.scrollIntoView({ behavior: 'smooth', block: 'center' }); } });
        });
        // Blocs et sections modèles (ajoutés comme par un clic dans le panneau)
        editeur.Blocks.getAll().forEach((b) => {
            const famille = b.get('category');
            liste.push({ genre: 'Bloc', nom: b.get('label'), aide: famille?.label || famille?.id || famille || '', faire: () => ajouterBloc?.(b) });
        });
        // Autres pages du site : ouvertes dans l'éditeur
        (config.pagesEditeur || []).forEach(([nom, adresse]) => liste.push({ genre: 'Page', nom, aide: 'ouvrir dans l’éditeur', faire: () => { window.location.href = adresse; } }));
        return liste;
    }

    function ouvrirRecherche() {
        const toutes = entrees();
        const racine = document.createElement('div');
        racine.className = 'ed-recherche-rapide';
        racine.innerHTML = '<input type="search" placeholder="Rechercher une commande, un élément, un bloc, une page…" aria-label="Recherche rapide" aria-controls="ed-resultats" autocomplete="off">'
            + '<ul id="ed-resultats" role="listbox" aria-label="Résultats"></ul><p class="ed-modeles-aide">↑ ↓ pour choisir, Entrée pour ouvrir, Échap pour fermer.</p>';
        const champ = racine.querySelector('input');
        const ul = racine.querySelector('ul');
        let trouves = [];
        let rang = 0;
        const dessiner = () => {
            const mots = sansAccents(champ.value).split(/\s+/).filter(Boolean);
            trouves = toutes.filter((e) => { const t = sansAccents(e.genre + ' ' + e.nom + ' ' + (e.aide || '')); return mots.every((m) => t.includes(m)); }).slice(0, 40);
            rang = Math.min(rang, Math.max(0, trouves.length - 1));
            ul.innerHTML = trouves.length
                ? trouves.map((e, i) => `<li role="option" data-i="${i}" aria-selected="${i === rang}"><span class="ed-genre">${echapper(e.genre)}</span> ${echapper(court(e.nom, 60))}${e.aide ? ` <small>${echapper(e.aide)}</small>` : ''}</li>`).join('')
                : '<li class="ed-aucun">Aucun résultat</li>';
            ul.querySelector('[aria-selected="true"]')?.scrollIntoView({ block: 'nearest' });
        };
        const choisir = (i) => {
            const e = trouves[i];
            if (!e) return;
            editeur.Modal.close();
            setTimeout(() => e.faire(), 0);
        };
        champ.addEventListener('input', () => { rang = 0; dessiner(); });
        champ.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') { rang = Math.min(rang + 1, trouves.length - 1); dessiner(); e.preventDefault(); }
            else if (e.key === 'ArrowUp') { rang = Math.max(rang - 1, 0); dessiner(); e.preventDefault(); }
            else if (e.key === 'Enter') { choisir(rang); e.preventDefault(); }
        });
        ul.addEventListener('click', (e) => { const li = e.target.closest('[data-i]'); if (li) choisir(Number(li.dataset.i)); });
        dessiner();
        editeur.Modal.open({ title: 'Recherche rapide', content: racine, attributes: { class: 'ed-modal-modeles' } });
        setTimeout(() => champ.focus(), 50);
    }
    editeur.Commands.add('acep-recherche-rapide', { run: ouvrirRecherche });
    editeur.Keymaps.add('acep:recherche', '⌘+e, ctrl+e', 'acep-recherche-rapide', { prevent: true });

    // ---------- Largeur du panneau ----------
    function brancherLargeur() {
        const panneau = document.querySelector('.ed-panneau');
        if (!panneau || panneau.querySelector('.ed-poignee')) return;
        const appliquer = (l, garder = true) => {
            const largeur = Math.round(Math.min(LARGEUR.max, Math.max(LARGEUR.min, l)));
            // Petit écran : largeur fixée par la feuille de style (240 px)
            panneau.style.width = window.innerWidth < 900 ? '' : largeur + 'px';
            poignee.setAttribute('aria-valuenow', String(largeur));
            if (garder) ecrire(CLE_LARGEUR, String(largeur));
            editeur.refresh();
        };
        const poignee = document.createElement('div');
        poignee.className = 'ed-poignee';
        poignee.setAttribute('role', 'separator');
        poignee.setAttribute('aria-orientation', 'vertical');
        poignee.setAttribute('aria-label', 'Largeur du panneau (flèches gauche et droite, double-clic : largeur d’origine)');
        poignee.setAttribute('aria-valuemin', String(LARGEUR.min));
        poignee.setAttribute('aria-valuemax', String(LARGEUR.max));
        poignee.tabIndex = 0;
        poignee.title = 'Glisser pour élargir le panneau (double-clic : largeur d’origine)';
        panneau.appendChild(poignee);
        const memoire = Number(lire(CLE_LARGEUR));
        appliquer(memoire >= LARGEUR.min ? memoire : LARGEUR.origine, false);

        poignee.addEventListener('pointerdown', (e) => {
            e.preventDefault();
            poignee.setPointerCapture(e.pointerId);
            const gauche = panneau.getBoundingClientRect().left;
            document.body.classList.add('ed-redimension');
            const bouger = (ev) => { panneau.style.width = Math.min(LARGEUR.max, Math.max(LARGEUR.min, ev.clientX - gauche)) + 'px'; };
            const lacher = (ev) => {
                poignee.removeEventListener('pointermove', bouger);
                poignee.removeEventListener('pointerup', lacher);
                document.body.classList.remove('ed-redimension');
                appliquer(ev.clientX - gauche);
            };
            poignee.addEventListener('pointermove', bouger);
            poignee.addEventListener('pointerup', lacher);
        });
        poignee.addEventListener('dblclick', () => appliquer(LARGEUR.origine));
        poignee.addEventListener('keydown', (e) => {
            const pas = e.shiftKey ? 40 : 10;
            if (e.key === 'ArrowRight') { appliquer(panneau.offsetWidth + pas); e.preventDefault(); }
            if (e.key === 'ArrowLeft') { appliquer(panneau.offsetWidth - pas); e.preventDefault(); }
        });
    }

    // ---------- Copier-coller d'une page à l'autre ----------
    editeur.on('keymap:emit:core:copy', () => setTimeout(() => {
        const elements = editeur.getSelectedAll().filter((c) => c !== editeur.getWrapper() && c.get('copyable') !== false);
        if (!elements.length) return;
        const html = elements.map((c) => c.toHTML()).join('');
        const css = elements.map((c) => editeur.getCss({ component: c, avoidProtected: true, onlyMatched: true }) || '').join('');
        ecrire(CLE_PRESSE_PAPIERS, JSON.stringify({ html, css, nom: elements[0].getName(), le: Date.now() }));
    }, 0));

    /** Élément copié dans une autre page (ou avant un rechargement). */
    const copieNavigateur = () => { try { return JSON.parse(lire(CLE_PRESSE_PAPIERS) || 'null'); } catch { return null; } };

    function collerDepuisNavigateur() {
        const copie = copieNavigateur();
        if (!copie?.html) return false;
        const contenu = (copie.css ? `<style>${copie.css}</style>` : '') + copie.html;
        const choisi = editeur.getSelected();
        let ajoutes;
        if (choisi && choisi !== editeur.getWrapper() && choisi.parent()) {
            const parent = choisi.parent();
            ajoutes = parent.components().add(contenu, { at: choisi.index() + 1 });
        } else {
            ajoutes = editeur.getWrapper().components().add(contenu);
        }
        const premier = Array.isArray(ajoutes) ? ajoutes.find((c) => c.get('type') !== 'textnode') : ajoutes;
        if (premier) editeur.select(premier);
        informer('Collé depuis une autre page : ' + court(copie.nom, 40));
        return true;
    }
    editeur.Commands.add('acep-coller', {
        run(ed) {
            const interne = (ed.getModel().get('clipboard') || []).length > 0;
            if (interne) ed.runCommand('core:paste');
            else collerDepuisNavigateur();
        },
    });
    // Ctrl+V : presse-papiers de la page, sinon celui du navigateur (copie faite dans une autre page)
    editeur.Keymaps.remove('core:paste');
    editeur.Keymaps.add('acep:coller', '⌘+v, ctrl+v', 'acep-coller');

    editeur.on('load', () => {
        brancherLargeur();
        afficherActions();
    });

    return { afficherActions, ouvrirRecherche, collerDepuisNavigateur, copieNavigateur };
}
