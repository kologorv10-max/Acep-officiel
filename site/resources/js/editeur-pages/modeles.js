// Sections modèles (« Modèles » d'Elementor) : une section de la page s'enregistre pour être réutilisée (icône signet
// de sa barre d'outils) ; elle apparaît ensuite dans les blocs, famille « Mes sections modèles ». Chaque usage pose
// une copie, modifiable librement. Renommer, supprimer : écran « Site web › Sections modèles ».
import { CATEGORIES, vignette } from './blocs';

function ajouterBloc(editeur, modele) {
    editeur.Blocks.add(modele.id, {
        label: modele.nom, category: CATEGORIES.modeles, media: vignette('star'), content: modele.contenu,
        attributes: { title: modele.description || 'Section modèle : une copie est posée dans la page' },
    });
}

export function brancherSectionsModeles(editeur, config, informer) {
    // Modèles de page entière : fenêtre « Modèles » seulement (bibliotheque.js), pas dans les blocs
    (config.sectionsModeles || []).filter((m) => m.genre !== 'page').forEach((modele) => ajouterBloc(editeur, modele));
    if (!config.enregistrementModele) return;

    editeur.Commands.add('acep-enregistrer-modele', {
        async run(ed) {
            const section = ed.getSelected();
            if (!section) return;
            const nom = window.prompt('Nom de la section modèle (affiché dans le panneau des blocs) :', section.getName?.() || 'Ma section');
            if (!nom || !nom.trim()) return;
            try {
                const reponse = await fetch(config.enregistrementModele, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': config.jeton },
                    body: JSON.stringify({
                        nom: nom.trim(),
                        genre: 'section',
                        html: section.toHTML(),
                        css: ed.getCss({ component: section, avoidProtected: true, onlyMatched: true }) || '',
                    }),
                });
                const resultat = await reponse.json().catch(() => ({}));
                if (!reponse.ok) throw new Error((resultat.errors && Object.values(resultat.errors)[0]?.[0]) || resultat.message || 'erreur ' + reponse.status);
                ajouterBloc(ed, resultat.bloc);
                config.sectionsModeles = [resultat.bloc, ...(config.sectionsModeles || [])];
                informer(resultat.message);
            } catch (erreur) {
                informer('Section modèle non enregistrée : ' + erreur.message, 'danger');
            }
        },
    });

    // Icône « Enregistrer comme section modèle » dans la barre d'outils des sections de premier niveau
    editeur.on('component:selected', (composant) => {
        if (!composant || composant.parent() !== editeur.getWrapper()) return;
        const outils = composant.get('toolbar') || [];
        if (outils.some((o) => o.command === 'acep-enregistrer-modele')) return;
        composant.set('toolbar', [
            ...outils,
            { attributes: { class: 'fa fa-bookmark', title: 'Enregistrer comme section modèle' }, command: 'acep-enregistrer-modele' },
        ]);
    });
}
