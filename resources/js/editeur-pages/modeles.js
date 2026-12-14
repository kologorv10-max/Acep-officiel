// Sections modèles (« Modèles » d'Elementor) : une section de la page s'enregistre pour être réutilisée (icône signet
// de sa barre d'outils) ; elle apparaît ensuite dans les blocs, famille « Mes sections modèles ». Chaque usage pose
// une copie, modifiable librement. Section **partagée** (« widget global » d'Elementor) : la page ne garde qu'un repère
// (bloc de données « section », réglages Modifier et Détacher dans dynamiques.js) ; la modifier une fois la modifie
// partout. Renommer, partager, exporter, importer, supprimer : écran « Site web › Sections modèles ».
import { CATEGORIES, vignette } from './blocs';

function ajouterBloc(editeur, modele) {
    editeur.Blocks.add(modele.id, {
        label: (modele.partage ? '⟳ ' : '') + modele.nom, category: CATEGORIES.modeles, media: vignette(modele.partage ? 'link' : 'star'), content: modele.contenu,
        attributes: { title: modele.description || (modele.partage
            ? 'Section partagée : la modifier une fois la modifie sur toutes les pages qui l’utilisent'
            : 'Section modèle : une copie est posée dans la page') },
    });
}

export function brancherSectionsModeles(editeur, config, informer) {
    // Modèles de page entière : fenêtre « Modèles » seulement (bibliotheque.js), pas dans les blocs
    (config.sectionsModeles || []).filter((m) => m.genre !== 'page').forEach((modele) => ajouterBloc(editeur, modele));
    if (!config.enregistrementModele) return;

    // Signet : copie libre ; maillon : section partagée (modifiée une fois pour toutes les pages ; la section de cette
    // page est remplacée par la version partagée)
    const enregistrer = async (ed, partage) => {
        const section = ed.getSelected();
        if (!section) return;
        const nom = window.prompt(partage
            ? 'Nom de la section partagée (la modifier une fois la modifiera sur toutes les pages qui l’utilisent) :'
            : 'Nom de la section modèle (affiché dans le panneau des blocs) :', section.getName?.() || 'Ma section');
        if (!nom || !nom.trim()) return;
        try {
            const reponse = await fetch(config.enregistrementModele, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': config.jeton },
                body: JSON.stringify({
                    nom: nom.trim(),
                    genre: 'section',
                    partage,
                    html: section.toHTML(),
                    css: ed.getCss({ component: section, avoidProtected: true, onlyMatched: true }) || '',
                }),
            });
            const resultat = await reponse.json().catch(() => ({}));
            if (!reponse.ok) throw new Error((resultat.errors && Object.values(resultat.errors)[0]?.[0]) || resultat.message || 'erreur ' + reponse.status);
            ajouterBloc(ed, resultat.bloc);
            config.sectionsModeles = [resultat.bloc, ...(config.sectionsModeles || [])];
            // Partagée : cette page utilise désormais la version partagée (le repère remplace la section)
            if (resultat.bloc.partage) {
                const parent = section.parent();
                const ajout = parent.components().add(resultat.bloc.contenu, { at: parent.components().indexOf(section) });
                section.remove();
                ed.select(Array.isArray(ajout) ? ajout[0] : ajout);
            }
            informer(resultat.message);
        } catch (erreur) {
            informer('Section modèle non enregistrée : ' + erreur.message, 'danger');
        }
    };
    editeur.Commands.add('acep-enregistrer-modele', { run: (ed) => enregistrer(ed, false) });
    editeur.Commands.add('acep-enregistrer-partagee', { run: (ed) => enregistrer(ed, true) });

    // Icône « Enregistrer comme section modèle » dans la barre d'outils des sections de premier niveau
    editeur.on('component:selected', (composant) => {
        if (!composant || composant.parent() !== editeur.getWrapper()) return;
        if (composant.getAttributes()['data-acep-bloc'] === 'section') return;
        const outils = composant.get('toolbar') || [];
        if (outils.some((o) => o.command === 'acep-enregistrer-modele')) return;
        composant.set('toolbar', [
            ...outils,
            { attributes: { class: 'fa fa-bookmark', title: 'Enregistrer comme section modèle (copie libre)' }, command: 'acep-enregistrer-modele' },
            { attributes: { class: 'fa fa-link', title: 'Enregistrer comme section partagée (modifiée une fois pour toutes les pages)' }, command: 'acep-enregistrer-partagee' },
        ]);
    });
}
