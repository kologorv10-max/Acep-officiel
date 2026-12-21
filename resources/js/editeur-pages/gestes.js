/**
 * Gestes de l'éditeur à la façon d'Elementor (groupe P2-a de doc/AUDIT_EDITEUR.md) :
 * - raccourcis clavier (Ctrl+D dupliquer, Ctrl+Y rétablir, Ctrl+Maj+V coller le style, Échap élément parent puis
 *   désélection, Ctrl+I Calques, Ctrl+P masquer le panneau, Ctrl+Maj+M appareil suivant, Ctrl+? aide) ;
 * - menu du clic droit dans la page (copier, coller, dupliquer, copier / coller / réinitialiser le style, enregistrer
 *   comme section modèle, verrouiller, voir dans Calques, supprimer) ;
 * - noms lisibles dans Calques (« Section : Nos valeurs », « Titre H2 : … », « Bouton : … ») et verrouillage
 *   (élément non sélectionnable dans la page, cadenas dans Calques ; on le déverrouille par Calques et le clic droit).
 * API natives de GrapesJS seulement (Keymaps, Commands, CssComposer, Modal), sans dépendance.
 */

const APPAREILS = ['ordinateur', 'tablette', 'telephone'];

/** Raccourcis affichés dans la fenêtre d'aide (et rappelés dans le menu du clic droit). */
export const RACCOURCIS = [
    ['Ctrl+S', 'Enregistrer le brouillon'],
    ['Ctrl+Z', 'Annuler'],
    ['Ctrl+Y ou Ctrl+Maj+Z', 'Rétablir'],
    ['Ctrl+C / Ctrl+V', 'Copier / coller l’élément (collé après l’élément sélectionné, aussi dans une autre page)'],
    ['Ctrl+D', 'Dupliquer l’élément'],
    ['Ctrl+Maj+V', 'Coller le style copié (Ctrl+C copie aussi le style)'],
    ['Suppr', 'Supprimer l’élément'],
    ['Échap', 'Choisir l’élément parent, puis tout désélectionner'],
    ['Ctrl+I', 'Ouvrir les Calques (structure de la page)'],
    ['Ctrl+P', 'Masquer ou afficher le panneau (page en grand)'],
    ['Ctrl+Maj+M', 'Changer d’appareil (ordinateur, tablette, téléphone)'],
    ['Ctrl+E', 'Recherche rapide (commande, élément, bloc, page)'],
    ['Ctrl+?', 'Cette aide'],
    ['Clic droit', 'Menu de l’élément (copier, style, verrouiller, Calques…)'],
    ['Double-clic', 'Modifier un texte ou changer une image'],
];

const echapper = (t) => String(t ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const court = (t, n = 32) => { const x = String(t || '').replace(/\s+/g, ' ').trim(); return x.length > n ? x.slice(0, n - 1) + '…' : x; };

/** Texte visible d'un élément (vue du cadre, sinon son HTML sans balises). */
function texteDe(composant) {
    const el = composant.getEl?.();
    if (el) return el.textContent;
    return (composant.toHTML?.() || '').replace(/<[^>]+>/g, ' ');
}

/** Nom lisible d'un élément dans Calques (null : nom habituel de GrapesJS). */
export function nomLisible(composant, config = {}) {
    const balise = (composant.get('tagName') || '').toLowerCase();
    const type = composant.get('type');
    const classes = composant.getClasses?.() || [];
    const attributs = composant.getAttributes?.() || {};
    if (type === 'acep-dynamique' || attributs['data-acep-bloc']) {
        // Section partagée : son nom (sections modèles de la configuration)
        if (attributs['data-acep-bloc'] === 'section') {
            const modele = (config.sectionsModeles || []).find((m) => String(m.cle) === String(attributs['data-section']) && m.partage);
            return 'Section partagée : ' + (modele?.nom || 'introuvable');
        }
        const libelle = config.blocsDynamiques?.[attributs['data-acep-bloc']]?.libelle;
        return 'Bloc de données : ' + (libelle || attributs['data-acep-bloc'] || '');
    }
    if (type === 'acep-conteneur') return 'Conteneur';
    if (type === 'acep-colonnes') return `Colonnes (${composant.components().length})`;
    if (type === 'acep-colonne') return `Colonne ${composant.index() + 1}`;
    if (balise === 'section') {
        const titre = composant.find('h1, h2, h3')[0];
        return titre ? 'Section : ' + court(texteDe(titre), 40) : 'Section';
    }
    if (classes.includes('wrap')) return 'Contenu de la section';
    if (/^h[1-6]$/.test(balise)) return `Titre ${balise.toUpperCase()} : ` + court(texteDe(composant));
    if (balise === 'p') return 'Paragraphe : ' + court(texteDe(composant), 28);
    if (balise === 'a') return (classes.includes('rounded-full') ? 'Bouton : ' : 'Lien : ') + court(texteDe(composant), 28);
    if (type === 'acep-picto') return 'Pictogramme' + (/pictos\/([\w-]+)/.exec(attributs.src || '')?.[1] ? ' : ' + /pictos\/([\w-]+)/.exec(attributs.src)[1] : '');
    if (balise === 'img') return 'Image' + (attributs.alt ? ' : ' + court(attributs.alt, 28) : '');
    if (balise === 'ul' || balise === 'ol') return 'Liste';
    if (balise === 'li') return 'Ligne de liste : ' + court(texteDe(composant), 24);
    if (balise === 'blockquote') return 'Citation';
    if (balise === 'details') return 'Question dépliable';
    return null;
}

export function brancherGestes(editeur, config = {}, informer = () => {}) {
    // Noms de Calques : calculés à l'affichage (aucune modification du projet, donc rien « à enregistrer »)
    // (sur la classe de base de tous les types : « default » est lui-même redéfini, donc dérivé, par brancherTypes)
    let base = editeur.Components.getType('default').model.prototype;
    while (base && !Object.prototype.hasOwnProperty.call(base, 'getName')) base = Object.getPrototypeOf(base);
    const nomOrigine = base.getName;
    base.getName = function (opts = {}) {
        const perso = !opts.noCustom && this.get('custom-name');
        const nom = perso || nomLisible(this, config) || nomOrigine.call(this, opts);
        return (this.get('locked') ? '🔒 ' : '') + nom;
    };

    // Les lignes de Calques ne relisent leur nom que sur change:name : relues après une modification (titre changé,
    // texte saisi, verrou), à l'ouverture des Calques (viewLayer = vue de la ligne)
    const majNoms = () => editeur.getWrapper()?.find('*').forEach((c) => c.viewLayer?.updateName());
    let minuterieNoms = null;
    const majNomsBientot = () => { clearTimeout(minuterieNoms); minuterieNoms = setTimeout(majNoms, 300); };
    editeur.on('component:update component:add component:remove', majNomsBientot);
    document.addEventListener('click', (e) => { if (e.target.closest('[data-onglet="calques"]')) majNoms(); });

    const cadreAcep = () => document.querySelector('.ed-acep');
    const choisi = () => { const c = editeur.getSelected(); return c && c !== editeur.getWrapper() ? c : null; };

    // ---- Style : copier, coller, réinitialiser (toutes les règles #id de l'élément : appareils et états) ----
    let styleCopie = null;
    const reglesDe = (c) => editeur.Css.getRules('#' + c.getId());
    function copierStyle(c = choisi()) {
        if (!c) return;
        styleCopie = reglesDe(c).map((r) => ({ style: { ...r.getStyle() }, mediaText: r.get('mediaText') || '', state: r.get('state') || '' }));
    }
    function collerStyle(c = choisi()) {
        if (!c || !styleCopie) return;
        reglesDe(c).forEach((r) => editeur.Css.remove(r));
        styleCopie.forEach(({ style, mediaText, state }) => editeur.Css.setIdRule(c.getId(), style, { mediaText, state }));
        rafraichir(c);
        informer('Style collé');
    }
    function effacerStyle(c = choisi()) {
        if (!c) return;
        reglesDe(c).forEach((r) => editeur.Css.remove(r));
        rafraichir(c);
        informer('Style réinitialisé');
    }
    // Panneau des styles relu (il garde sinon les valeurs affichées avant le changement)
    function rafraichir(c) { editeur.select(null); editeur.select(c); }

    // ---- Commandes ----
    const commandes = {
        'acep-dupliquer': () => { const c = choisi(); if (c && c.get('copyable') !== false) editeur.runCommand('tlb-clone'); },
        'acep-coller-style': () => collerStyle(),
        'acep-parent': () => {
            const c = choisi();
            if (!c) return;
            const parent = c.parent();
            if (!parent || parent === editeur.getWrapper()) editeur.select(null);
            else editeur.runCommand('core:component-exit', { force: 1 });
        },
        'acep-calques': () => { document.querySelector('.ed-onglets [data-onglet="calques"]')?.click(); majNoms(); },
        'acep-panneau': () => {
            const acep = cadreAcep();
            if (!acep) return;
            const masque = acep.classList.toggle('ed-sans-panneau');
            document.querySelectorAll('[data-commande="acep-panneau"]').forEach((b) => {
                b.setAttribute('aria-pressed', String(masque));
                b.title = masque ? 'Afficher le panneau (Ctrl+P)' : 'Masquer le panneau (Ctrl+P)';
            });
            setTimeout(() => editeur.refresh(), 50);
        },
        'acep-appareil-suivant': () => {
            const i = APPAREILS.indexOf(editeur.getDevice() || 'ordinateur');
            editeur.setDevice(APPAREILS[(i + 1) % APPAREILS.length]);
        },
        'acep-raccourcis': () => editeur.Modal.open({
            title: 'Raccourcis clavier',
            content: `<table class="ed-raccourcis">${RACCOURCIS.map(([t, l]) => `<tr><th><kbd>${echapper(t)}</kbd></th><td>${echapper(l)}</td></tr>`).join('')}</table>
                <p class="ed-aide">Sur Mac, Ctrl correspond à la touche ⌘. Les raccourcis ne s’appliquent pas pendant la saisie d’un texte.</p>`,
        }),
        'acep-verrouiller': () => {
            const c = editeur.getSelected();
            if (!c || c === editeur.getWrapper()) return;
            const verrou = !c.get('locked');
            c.set('locked', verrou);
            c.viewLayer?.updateName();
            if (verrou) editeur.select(null);
            informer(verrou ? 'Élément verrouillé : il ne se sélectionne plus dans la page (déverrouillez-le depuis Calques)' : 'Élément déverrouillé');
        },
    };
    Object.entries(commandes).forEach(([id, run]) => editeur.Commands.add(id, { run }));

    const K = editeur.Keymaps;
    K.add('acep:dupliquer', '⌘+d, ctrl+d', 'acep-dupliquer', { prevent: true });
    K.add('acep:retablir', '⌘+y, ctrl+y', 'core:redo', { prevent: true });
    K.add('acep:coller-style', '⌘+shift+v, ctrl+shift+v', 'acep-coller-style', { prevent: true });
    K.add('acep:parent', 'esc', 'acep-parent');
    K.add('acep:calques', '⌘+i, ctrl+i', 'acep-calques', { prevent: true });
    K.add('acep:panneau', '⌘+p, ctrl+p', 'acep-panneau', { prevent: true, force: true });
    K.add('acep:appareil', '⌘+shift+m, ctrl+shift+m', 'acep-appareil-suivant', { prevent: true });
    // Ctrl+C copie aussi le style (comme Elementor : Ctrl+Maj+V le colle ensuite)
    editeur.on('keymap:emit:core:copy', () => copierStyle());

    // Ctrl+? : la touche « ? » change selon le clavier (Maj+, en AZERTY) : lue d'après le caractère produit
    const aide = (e) => {
        if ((e.ctrlKey || e.metaKey) && (e.key === '?' || (e.shiftKey && e.key === ','))) {
            e.preventDefault();
            editeur.runCommand('acep-raccourcis');
        }
    };
    document.addEventListener('keydown', aide);

    // ---- Menu du clic droit ----
    let menu = null;
    const fermer = () => { if (menu) menu.hidden = true; };
    function actions(c) {
        const section = c.parent() === editeur.getWrapper() && (c.get('tagName') || '').toLowerCase() === 'section';
        // Presse-papiers de la page, ou copie faite dans une autre page (confort.js, gardée dans le navigateur)
        let copieAilleurs = false;
        try { copieAilleurs = Boolean(window.localStorage.getItem('acep-editeur-presse-papiers')); } catch { /* stockage refusé */ }
        const pressePapiers = (editeur.getModel().get('clipboard') || []).length > 0 || copieAilleurs;
        return [
            ['Copier', 'Ctrl+C', c.get('copyable') !== false, () => { editeur.runCommand('core:copy'); copierStyle(c); }],
            ['Coller après', 'Ctrl+V', pressePapiers, () => editeur.runCommand('acep-coller')],
            ['Dupliquer', 'Ctrl+D', c.get('copyable') !== false, () => editeur.runCommand('tlb-clone')],
            null,
            ['Copier le style', '', true, () => { copierStyle(c); informer('Style copié'); }],
            ['Coller le style', 'Ctrl+Maj+V', Boolean(styleCopie), () => collerStyle(c)],
            ['Réinitialiser le style', '', reglesDe(c).length > 0, () => effacerStyle(c)],
            null,
            ...(section && editeur.Commands.has('acep-enregistrer-modele') ? [['Enregistrer comme section modèle', '', true, () => editeur.runCommand('acep-enregistrer-modele')]] : []),
            [c.get('locked') ? 'Déverrouiller' : 'Verrouiller', '', true, () => editeur.runCommand('acep-verrouiller')],
            ['Voir dans Calques', 'Ctrl+I', true, () => editeur.runCommand('acep-calques')],
            null,
            ['Supprimer', 'Suppr', c.get('removable') !== false, () => editeur.runCommand('core:component-delete')],
        ];
    }
    function ouvrirMenu(c, x, y) {
        if (!menu) {
            menu = document.createElement('div');
            menu.className = 'ed-menu';
            menu.setAttribute('role', 'menu');
            menu.hidden = true;
            (cadreAcep() || document.body).appendChild(menu);
            menu.addEventListener('click', (e) => {
                const b = e.target.closest('button[data-i]');
                if (!b || b.disabled) return;
                fermer();
                menu._actions[b.dataset.i]?.[3]();
            });
            document.addEventListener('mousedown', (e) => { if (menu && !menu.contains(e.target)) fermer(); });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') fermer(); });
        }
        const liste = actions(c);
        menu._actions = liste;
        menu.innerHTML = `<p class="ed-menu-titre">${echapper(court(c.getName(), 40))}</p>` + liste.map((a, i) => a === null
            ? '<hr>'
            : `<button type="button" role="menuitem" data-i="${i}" ${a[2] ? '' : 'disabled'}><span>${echapper(a[0])}</span><kbd>${echapper(a[1])}</kbd></button>`).join('');
        menu.hidden = false;
        const l = Math.min(x, window.innerWidth - menu.offsetWidth - 8);
        const h = Math.min(y, window.innerHeight - menu.offsetHeight - 8);
        menu.style.left = Math.max(8, l) + 'px';
        menu.style.top = Math.max(8, h) + 'px';
        menu.querySelector('button:not([disabled])')?.focus();
    }

    function brancherCadre() {
        const doc = editeur.Canvas.getDocument();
        if (!doc || doc.__acepGestes) return;
        doc.__acepGestes = true;
        doc.addEventListener('keydown', aide);
        doc.addEventListener('mousedown', fermer);
        doc.addEventListener('contextmenu', (e) => {
            // Élément de l'éditeur le plus proche (vue GrapesJS attachée à l'élément du DOM)
            let n = e.target;
            while (n && !n.__gjsv) n = n.parentElement;
            let c = n?.__gjsv?.model;
            // Élément d'un bloc de données ou non sélectionnable : son premier parent sélectionnable
            while (c && c.get('selectable') === false) c = c.parent();
            if (!c || c === editeur.getWrapper()) return;
            e.preventDefault();
            if (!c.get('locked')) editeur.select(c);
            const cadre = editeur.Canvas.getFrameEl().getBoundingClientRect();
            ouvrirMenu(c, cadre.left + e.clientX, cadre.top + e.clientY);
        });
    }
    // Info-bulles françaises de la barre d'outils de l'élément (ordre des boutons = ordre de la propriété toolbar)
    const TITRES = { 'tlb-move': 'Déplacer (glisser)', 'tlb-clone': 'Dupliquer (Ctrl+D)', 'tlb-delete': 'Supprimer (Suppr)' };
    editeur.on('component:toggled', () => setTimeout(() => {
        const c = choisi();
        const boutons = document.querySelectorAll('.gjs-toolbar .gjs-toolbar-item');
        (c?.get('toolbar') || []).forEach((outil, i) => {
            const b = boutons[i];
            if (!b || b.title) return;
            b.title = typeof outil.command === 'function' ? 'Élément parent (Échap)' : (TITRES[outil.command] || outil.attributes?.title || '');
        });
    }, 0));

    editeur.on('load', brancherCadre);
    editeur.on('canvas:frame:load', () => setTimeout(brancherCadre, 0));

    // Calques : clic droit sur une ligne = même menu (déverrouiller un élément verrouillé, notamment)
    editeur.on('load', () => {
        document.getElementById('ed-calques')?.addEventListener('contextmenu', (e) => {
            // La ligne n'est pas reliée à son élément dans le DOM : on la sélectionne (clic), puis on lit la sélection
            const ligne = e.target.closest('[data-toggle-select]');
            if (!ligne) return;
            e.preventDefault();
            ligne.click();
            const c = choisi();
            if (c) ouvrirMenu(c, e.clientX, e.clientY);
        });
    });

    return { copierStyle, collerStyle, effacerStyle, ouvrirMenu };
}
