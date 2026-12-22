{{-- Éditeur visuel en plein écran, comme Elementor : barre du haut (retour, nom, état, appareils, enregistrement,
     publication), panneau de gauche à trois onglets (Blocs, Réglages, Calques), page au centre.
     Données : $this->barreEditeur() et $this->configurationEditeur(). Script : resources/js/editeur-pages/index.js. --}}
<x-filament-panels::page>
    @assets
    @vite('resources/js/editeur-pages/index.js')
    <style>
        /* Plein écran au-dessus du back office (les fenêtres de Filament, comme « Historique », passent devant) */
        .ed-acep { position: fixed; inset: 0; z-index: 35; display: flex; flex-direction: column; background: #f4f4f2; font-family: Poppins, ui-sans-serif, sans-serif; color: #1e2b28; }
        .ed-barre { display: flex; align-items: center; gap: .6rem; padding: .5rem .9rem; background: #fff; border-bottom: 1px solid #dadada; flex-wrap: wrap; min-height: 56px; }
        .ed-retour { display: inline-grid; place-items: center; width: 34px; height: 34px; border-radius: 9px; border: 1px solid #dadada; color: #02564a; font-size: 18px; text-decoration: none; }
        .ed-retour:hover { background: #e3f5f3; }
        .ed-nom { font-weight: 600; font-size: 15px; max-width: 18rem; min-width: 3rem; flex: 0 1 auto; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        /* Grand écran : la barre tient sur une ligne, le nom de la page se raccourcit */
        @media (min-width: 1280px) { .ed-barre, .ed-droite { flex-wrap: nowrap; } .ed-droite { flex-shrink: 0; } }
        #ed-traits .gjs-btn-prim { width: 100%; margin-top: .3rem; padding: .45rem .8rem; border: 1px solid #02564a; border-radius: 9px; background: #fff; color: #02564a; font: 600 12.5px Poppins, sans-serif; cursor: pointer; }
        #ed-traits .gjs-btn-prim:hover, #ed-traits .gjs-btn-prim:focus-visible { background: #e3f5f3; outline: none; }
        .ed-badge { font-size: 11.5px; font-weight: 600; padding: .2rem .6rem; border-radius: 20px; white-space: nowrap; }
        .ed-badge-vert { background: #e3f5f3; color: #02564a; }
        .ed-badge-gris { background: #eef0ef; color: #4b5b57; }
        .ed-badge-turquoise { background: #d5f3f0; color: #01403a; }
        .ed-badge-orange { background: #fff1db; color: #8a4200; }
        .ed-seg { display: inline-flex; border: 1px solid #dadada; border-radius: 9px; overflow: hidden; margin-left: .4rem; }
        .ed-seg a, .ed-seg button { padding: .35rem .7rem; font: 500 12.5px Poppins, sans-serif; color: #4b5b57; background: #fff; border: 0; cursor: pointer; text-decoration: none; }
        .ed-seg .on, .ed-seg [aria-selected="true"] { background: #02564a; color: #fff; }
        /* Largeur choisie de l'aperçu (largeurs.js) */
        .ed-largeur { position: fixed; z-index: 60; width: 290px; padding: .8rem .9rem; background: #fff; border: 1px solid #dadada; border-radius: 12px; box-shadow: 0 12px 30px rgb(0 0 0 / .16); font: 13px Poppins, sans-serif; color: #1f2d2a; }
        .ed-largeur label { display: block; font-weight: 600; margin-bottom: .4rem; }
        .ed-largeur-ligne { display: flex; align-items: center; gap: .4rem; }
        .ed-largeur-ligne input { width: 6.5rem; padding: .35rem .5rem; border: 1px solid #c9d2cf; border-radius: 8px; font: inherit; }
        .ed-largeur-ligne input:focus-visible { outline: 2px solid #4fc9c0; outline-offset: 1px; }
        .ed-largeur-raccourcis { display: flex; flex-wrap: wrap; gap: .3rem; margin-top: .55rem; }
        .ed-largeur-raccourcis button { padding: .2rem .5rem; border: 1px solid #c9d2cf; border-radius: 999px; background: #f6faf9; font: 500 12px Poppins, sans-serif; color: #02564a; cursor: pointer; }
        .ed-largeur-raccourcis button:hover, .ed-largeur-raccourcis button:focus-visible { background: #02564a; color: #fff; outline: none; }
        .ed-largeur .ed-aide { margin: .55rem 0 0; }
        .ed-droite { margin-left: auto; display: flex; align-items: center; gap: .4rem; flex-wrap: wrap; }
        .ed-etat { color: #4b5b57; font-size: 12px; margin-right: .3rem; }
        .ed-btn { display: inline-flex; align-items: center; gap: .3rem; padding: .42rem .8rem; border-radius: 9px; font: 600 12.5px Poppins, sans-serif; cursor: pointer; border: 1px solid #dadada; background: #fff; color: #1e2b28; text-decoration: none; }
        .ed-btn:hover { background: #e3f5f3; }
        .ed-btn-vert { background: #02564a; border-color: #02564a; color: #fff; }
        .ed-btn-vert:hover { background: #01403a; }
        .ed-btn:focus-visible, .ed-seg button:focus-visible, .ed-seg a:focus-visible, .ed-onglets button:focus-visible, .ed-retour:focus-visible { outline: 2px solid #4fc9c0; outline-offset: 2px; }
        .ed-corps { flex: 1; display: flex; min-height: 0; }
        .ed-panneau { width: 300px; flex: none; background: #fff; border-right: 1px solid #dadada; display: flex; flex-direction: column; min-height: 0; }
        .ed-onglets { display: flex; border-bottom: 1px solid #dadada; }
        .ed-onglets button { flex: 1; padding: .7rem .2rem; white-space: nowrap; font: 600 12px Poppins, sans-serif; color: #4b5b57; background: none; border: 0; border-bottom: 2px solid transparent; cursor: pointer; }
        .ed-onglets button.on { color: #02564a; border-bottom-color: #02564a; }
        /* Notifications de Filament sous la barre : elles ne recouvrent pas « Enregistrer » ni « Publier » */
        .fi-no { top: 4.25rem !important; }
        #ed-calques .gjs-layer-vis { display: none !important; }
        .ed-contenu { flex: 1; overflow-y: auto; }
        .ed-contenu [hidden] { display: none !important; }
        #ed-traits .gjs-trt-trait { flex-direction: column; align-items: stretch; gap: 4px; padding: 8px 12px; }
        #ed-traits .gjs-label-wrp { width: 100%; min-width: 0; }
        #ed-traits .gjs-label { font-size: 12px; font-weight: 600; color: #1e2b28; white-space: normal; }
        #ed-traits .gjs-field-wrp { width: 100%; }
        .ed-recherche-blocs { display: block; width: calc(100% - 1.6rem); margin: .8rem; padding: 8px 10px; border: 1px solid #c9d0ce; border-radius: 8px; font: inherit; font-size: 13px; color: #1e2b28; background: #fff; }
        .ed-astuce { margin: .8rem; padding: .7rem .8rem; border-radius: 10px; background: #e3f5f3; font-size: 12px; color: #4b5b57; line-height: 1.45; }
        #ed-lisibilite { margin: .5rem .8rem .8rem; padding: .55rem .7rem; border-radius: 10px; font-size: 12px; line-height: 1.45; }
        #ed-lisibilite.ed-lisible { background: #ecfdf3; color: #05603a; }
        #ed-lisibilite.ed-illisible { background: #fef3f2; color: #b42318; font-weight: 600; }
        /* Couleurs libres (proprietes.js) : pastilles du site, couleurs récentes, sélecteur, code, « Par défaut » */
        /* Élément choisi dans un bloc de données (dynamiques.js) */
        #ed-sous-element { margin: .6rem .8rem; padding: .7rem .8rem; border-radius: 10px; background: #fff7ed; border: 1px solid #fed7aa; font-size: 12px; line-height: 1.45; }
        #ed-sous-element .ed-sous-titre { font-weight: 600; color: #9a3412; text-transform: uppercase; letter-spacing: .06em; font-size: 11px; }
        #ed-sous-element .ed-sous-texte { margin: .3rem 0; font-weight: 600; color: #1d2939; }
        #ed-sous-element .ed-sous-aide { color: #475467; }
        #ed-sous-element .ed-sous-choix { display: flex; align-items: center; gap: .4rem; margin-top: .25rem; color: #1d2939; cursor: pointer; }
        #ed-sous-element .ed-sous-bouton { margin-top: .45rem; padding: .35rem .7rem; border-radius: 8px; background: #02564a; color: #fff; font-weight: 600; }
        .acep-couleur { display: grid; gap: .45rem; width: 100%; }
        #ed-styles .gjs-sm-property:has(.acep-couleur) { width: 100%; flex-basis: 100%; }
        .acep-pastilles { display: flex; flex-wrap: wrap; gap: .35rem; }
        .acep-recentes { display: contents; }
        .acep-pastille { width: 24px; height: 24px; border-radius: 999px; border: 1px solid rgba(0,0,0,.18); cursor: pointer; padding: 0; }
        .acep-pastille.actif { outline: 2px solid #02564a; outline-offset: 2px; }
        .acep-couleur-libre { display: flex; gap: .35rem; align-items: center; }
        .acep-couleur-choix { width: 34px; height: 30px; padding: 0; border: 1px solid #d0d5dd; border-radius: 6px; background: #fff; cursor: pointer; flex: none; }
        .acep-couleur-texte { flex: 1; min-width: 0; height: 30px; border: 1px solid #d0d5dd; border-radius: 6px; padding: 0 .45rem; font-size: 12px; }
        .acep-couleur-defaut { flex: none; height: 30px; padding: 0 .55rem; border-radius: 6px; font-size: 11px; background: #f2f4f7; color: #344054; }
        .ed-jetons summary { cursor: pointer; font-weight: 600; color: #02564a; }
        .ed-jetons p { margin: .5rem 0; }
        .ed-jetons dl { display: grid; grid-template-columns: auto 1fr; gap: .2rem .6rem; }
        .ed-jetons dt { font-family: ui-monospace, monospace; color: #02564a; }
        .ed-jetons dd { margin: 0; overflow-wrap: anywhere; }
        .ed-vide { padding: 1.2rem .9rem; font-size: 12.5px; color: #4b5b57; }
        /* Panneau masqué (Ctrl+P, gestes.js) : la page prend toute la largeur */
        .ed-sans-panneau .ed-panneau { display: none; }
        .ed-bascule { background: #fff; cursor: pointer; font: inherit; font-size: 17px; }
        .ed-sans-panneau .ed-bascule { background: #02564a; color: #fff; border-color: #02564a; }
        /* Menu du clic droit (gestes.js) */
        .ed-menu { position: fixed; z-index: 60; min-width: 250px; padding: .35rem; background: #fff; border: 1px solid #dadada; border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,.18); font-size: 12.5px; }
        .ed-menu[hidden] { display: none; }
        .ed-menu-titre { margin: .2rem .5rem .35rem; font-size: 11px; font-weight: 600; color: #4b5b57; text-transform: uppercase; letter-spacing: .04em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ed-menu button { display: flex; width: 100%; justify-content: space-between; gap: 1rem; padding: .4rem .55rem; border: 0; border-radius: 7px; background: none; color: #1e2b28; font: inherit; text-align: left; cursor: pointer; }
        .ed-menu button:hover:not([disabled]), .ed-menu button:focus-visible { background: #e3f5f3; color: #02564a; outline: none; }
        .ed-menu button[disabled] { color: #98a2b3; cursor: default; }
        .ed-menu kbd { font: 11px Poppins, sans-serif; color: #667085; }
        .ed-menu hr { margin: .3rem .2rem; border: 0; border-top: 1px solid #eaecf0; }
        /* Fenêtre des raccourcis */
        .ed-raccourcis { width: 100%; border-collapse: collapse; font-size: 13px; }
        .ed-raccourcis th { text-align: left; padding: .35rem .8rem .35rem 0; white-space: nowrap; font-weight: 400; }
        .ed-raccourcis td { padding: .35rem 0; color: #344054; }
        .ed-raccourcis tr + tr { border-top: 1px solid #eaecf0; }
        .ed-raccourcis kbd { display: inline-block; padding: .1rem .45rem; border: 1px solid #d0d5dd; border-bottom-width: 2px; border-radius: 6px; background: #f9fafb; font: 600 12px Poppins, sans-serif; }
        .ed-acep .gjs-mdl-dialog, .ed-acep .gjs-mdl-title { max-width: 620px; font-family: Poppins, sans-serif; }
        /* Fenêtre « Modèles », bouton « + » entre les sections, recherche dans la médiathèque (bibliotheque.js) */
        .ed-bibliotheque { font: 13px Poppins, sans-serif; color: #1e2b28; }
        .ed-bibliotheque-contenu { margin-top: .8rem; max-height: 60vh; overflow: auto; }
        .ed-modeles { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: .6rem; margin: .4rem 0; padding: 0; list-style: none; }
        .ed-modele { display: flex; align-items: center; gap: .6rem; padding: .55rem .65rem; border: 1px solid #e4e7ec; border-radius: 10px; background: #fff; }
        .ed-modele-vignette { flex: none; width: 40px; }
        .ed-modele-vignette span { margin: 0 auto !important; }
        .ed-modele-texte { flex: 1; display: grid; gap: .1rem; min-width: 0; }
        .ed-modele-texte small { color: #667085; font-size: 11.5px; line-height: 1.35; }
        .ed-modeles-aide { margin: .3rem 0 .6rem; color: #475467; font-size: 12.5px; }
        .ed-modele-actions { flex: none; display: flex; gap: .3rem; }
        .ed-btn-leger { background: #f4f6f5; border-color: #e4e7ec; color: #344054; font-weight: 500; }
        .ed-btn-leger:hover { background: #e9eeec; }
        /* Aperçu d’un modèle (bibliotheque.js) : fenêtre élargie, rendu réduit à sa largeur */
        .ed-acep .gjs-mdl-dialog:has(.ed-modeles) { max-width: 840px; }
        .ed-acep .gjs-mdl-dialog:has(.ed-apercu-modele) { max-width: 960px; }
        /* Photo changée : la remplacer partout dans la page (remplacer-images.js) */
        .ed-remplacer-photo { margin: 0 12px 12px; padding: 12px; border: 1px solid #64cab8; border-radius: 12px; background: #e3f4ef; color: #1e2b28; font-size: 12.5px; line-height: 1.4; }
        .ed-remplacer-photo[hidden] { display: none; }
        .ed-remplacer-photo p { margin: 0; }
        .ed-remplacer-photo-boutons { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
        .ed-remplacer-photo button { padding: 7px 12px; border-radius: 999px; border: 1px solid #1e5347; background: #fff; color: #1e5347; font: inherit; font-weight: 600; cursor: pointer; }
        .ed-remplacer-photo button[data-remplacer="partout"] { background: #1e5347; color: #fff; }
        /* Choix d'une icône ou d'un pictogramme (choix-icones.js) */
        .ed-acep .gjs-mdl-dialog:has(.ed-grille-choix) { max-width: 760px; }
        .ed-choix-recherche { width: 100%; padding: 10px 14px; border: 1px solid #c9d6d2; border-radius: 10px; font: inherit; color: #1e2b28; background: #fff; }
        .ed-choix-aide { margin: 8px 0 0; font-size: 12px; color: #55665f; }
        .ed-choix-grille { display: grid; grid-template-columns: repeat(auto-fill, minmax(96px, 1fr)); gap: 8px; margin-top: 12px; max-height: 56vh; overflow-y: auto; padding: 2px; }
        .ed-choix-element { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 10px 6px; border: 1px solid #e2e8e6; border-radius: 12px; background: #fff; color: #1e5347; cursor: pointer; font: inherit; }
        .ed-choix-element[hidden] { display: none; }
        .ed-choix-element:hover, .ed-choix-element:focus-visible { border-color: #64cab8; background: #e3f4ef; outline: none; }
        .ed-choix-element[aria-selected="true"] { border-color: #1e5347; box-shadow: 0 0 0 2px #1e5347 inset; }
        .ed-choix-apercu { display: flex; height: 40px; width: 40px; align-items: center; justify-content: center; font-size: 26px; }
        .ed-choix-apercu svg { width: 26px; height: 26px; }
        .ed-choix-apercu img { width: 40px; height: 40px; object-fit: contain; }
        .ed-choix-nom { font-size: 11px; line-height: 1.25; text-align: center; color: #1e2b28; }
        .ed-choix-vide { margin-top: 12px; font-size: 13px; color: #55665f; }
        .ed-choix-trait { display: flex; align-items: center; gap: 10px; width: 100%; padding: 4px 0; }
        .ed-choix-trait-apercu { display: flex; height: 40px; width: 40px; flex: none; align-items: center; justify-content: center; border: 1px solid #e2e8e6; border-radius: 10px; background: #fff; color: #1e5347; }
        .ed-choix-trait-apercu svg { width: 22px; height: 22px; }
        .ed-choix-trait-nom { flex: 1; font-size: 12px; color: #1e2b28; }
        .ed-choix-trait-bouton { padding: 7px 12px; border: 1px solid #1e5347; border-radius: 999px; background: #fff; color: #1e5347; font: inherit; font-size: 12px; font-weight: 600; cursor: pointer; }
        .ed-choix-trait-bouton:hover { background: #e3f4ef; }
        .ed-apercu-barre { display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; margin-bottom: .6rem; }
        .ed-apercu-barre strong { flex: 1; min-width: 8rem; }
        .ed-apercu-barre .ed-seg { margin-left: 0; }
        .ed-apercu-cadre { position: relative; overflow: hidden; border: 1px solid #e4e7ec; border-radius: 10px; background: #fff; }
        .ed-apercu-cadre iframe { position: absolute; top: 0; left: 0; border: 0; transform-origin: 0 0; pointer-events: none; }
        .ed-structures { display: grid; grid-template-columns: repeat(4, 1fr); gap: .6rem; margin: .4rem 0 1rem; padding: 0; list-style: none; }
        .ed-structures button { display: grid; gap: .3rem; justify-items: center; width: 100%; padding: .8rem .4rem; border: 1px solid #d0d5dd; border-radius: 10px; background: #fff; font: 500 12.5px Poppins, sans-serif; color: #1e2b28; cursor: pointer; }
        .ed-structures button:hover, .ed-structures button:focus-visible { border-color: #02564a; background: #e3f5f3; outline: none; }
        .ed-plus { position: absolute; z-index: 20; transform: translate(-50%, -50%); width: 30px; height: 30px; border-radius: 50%; border: 2px solid #fff; background: #02564a; color: #fff; font: 600 19px/1 Poppins, sans-serif; box-shadow: 0 2px 8px rgba(2, 42, 36, .3); cursor: pointer; }
        /* Poignées entre deux colonnes (redimension.js) */
        .ed-poignees-colonnes { position: absolute; inset: 0; pointer-events: none; z-index: 19; }
        .ed-poignee-colonne { position: absolute; width: 14px; margin-left: -7px; padding: 0; border: 0; background: transparent; cursor: col-resize; pointer-events: auto; }
        .ed-poignee-colonne::before { content: ""; position: absolute; left: 5px; top: 0; bottom: 0; width: 4px; border-radius: 2px; background: #4fc9c0; box-shadow: 0 0 0 1px #fff; }
        .ed-poignee-colonne::after { content: ""; position: absolute; left: 1px; top: 50%; width: 12px; height: 28px; margin-top: -14px; border-radius: 6px; background: #02564a; box-shadow: 0 0 0 2px #fff; }
        .ed-poignee-colonne:hover::before, .ed-poignee-colonne:focus-visible::before { background: #02564a; }
        body.ed-glisse-colonnes, body.ed-glisse-colonnes * { cursor: col-resize !important; user-select: none; }
        .ed-plus:hover, .ed-plus:focus-visible { background: #01403a; outline: 2px solid #4fc9c0; }
        .ed-plus[hidden] { display: none; }
        .ed-recherche-medias { width: 100%; margin: 0 0 .7rem; padding: .45rem .6rem; border: 1px solid #d0d5dd; border-radius: 8px; font: 13px Poppins, sans-serif; color: #1e2b28; background: #fff; }
        .ed-case { display: flex; gap: .4rem; align-items: flex-start; font-size: 12px; line-height: 1.35; cursor: pointer; }
        .ed-case input { margin-top: .15rem; }
        /* P3 : actions, recherche rapide, poignée du panneau (confort.js) */
        .ed-panneau { position: relative; }
        .ed-poignee { position: absolute; top: 0; right: -4px; width: 8px; height: 100%; cursor: col-resize; z-index: 5; }
        .ed-poignee:hover, .ed-poignee:focus-visible { background: rgba(79, 201, 192, .45); outline: none; }
        body.ed-redimension, body.ed-redimension * { cursor: col-resize !important; user-select: none; }
        body.ed-redimension iframe { pointer-events: none; }
        .ed-actions { list-style: none; margin: 0; padding: 0 .6rem .8rem; display: grid; gap: .2rem; }
        .ed-actions button { width: 100%; text-align: left; padding: .4rem .55rem; border: 1px solid transparent; border-radius: 8px; background: none; font: 12.5px Poppins, sans-serif; color: #1e2b28; cursor: pointer; }
        .ed-actions button:hover, .ed-actions button:focus-visible { background: #e3f5f3; outline: none; }
        .ed-actions .ed-actuelle { border-color: #02564a; background: #e3f5f3; font-weight: 600; }
        .ed-actions .ed-annulee { color: #667085; }
        .ed-recherche-rapide input { width: 100%; padding: .55rem .7rem; border: 1px solid #d0d5dd; border-radius: 9px; font: 14px Poppins, sans-serif; }
        .ed-recherche-rapide ul { list-style: none; margin: .6rem 0 0; padding: 0; max-height: 50vh; overflow: auto; }
        .ed-recherche-rapide li { padding: .45rem .6rem; border-radius: 8px; font-size: 13px; cursor: pointer; }
        .ed-recherche-rapide li[aria-selected="true"], .ed-recherche-rapide li:hover { background: #e3f5f3; }
        .ed-recherche-rapide small { color: #667085; }
        .ed-genre { display: inline-block; min-width: 6.5rem; color: #02564a; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .03em; }
        .ed-etats { margin-top: .5rem; }
        .ed-choix { width: 100%; margin-top: .2rem; padding: .35rem .5rem; border: 1px solid #d0d5dd; border-radius: 7px; font: inherit; font-size: 12.5px; background: #fff; }
        /* Arrière-plan (fond.js) */
        #ed-styles .gjs-sm-property:has(.acep-fond) { width: 100%; flex-basis: 100%; }
        .acep-fond { display: grid; gap: .5rem; width: 100%; font-size: 12px; }
        .acep-fond [hidden] { display: none !important; }
        .acep-fond-modes { display: flex; border: 1px solid #d0d5dd; border-radius: 8px; overflow: hidden; }
        .acep-fond-modes button { flex: 1; padding: .3rem; border: 0; background: #fff; font: 500 12px Poppins, sans-serif; color: #4b5b57; cursor: pointer; }
        .acep-fond-modes button.on { background: #02564a; color: #fff; }
        .acep-fond-image, .acep-fond-degrade { display: grid; gap: .45rem; }
        .acep-fond-apercu { height: 70px; border-radius: 8px; border: 1px dashed #c9d0ce; background: #f4f4f2 center / cover no-repeat; display: grid; place-items: center; color: #667085; }
        .acep-fond-choisir { padding: .35rem .6rem; border-radius: 7px; background: #e3f5f3; color: #02564a; font-weight: 600; border: 0; cursor: pointer; }
        .acep-fond-ligne { display: flex; align-items: center; justify-content: space-between; gap: .5rem; }
        .acep-fond-ligne input[type=color] { width: 40px; height: 26px; padding: 0; border: 1px solid #d0d5dd; border-radius: 6px; background: #fff; }
        .acep-fond-ligne input[type=range] { flex: 1; }
        .acep-fond-ligne select { flex: 1; max-width: 60%; padding: .2rem; border: 1px solid #d0d5dd; border-radius: 6px; font: inherit; }
        .acep-fond-aide { margin: 0; color: #667085; font-size: 11.5px; }
        .ed-etat-modifie { color: #8a4200; font-weight: 600; }
        /* Onglets Contenu / Style / Avancé de l'élément sélectionné (panneau-reglages.js) */
        .ed-sous-onglets { display: flex; gap: .25rem; margin: .6rem .8rem 0; padding: .2rem; background: #f4f4f2; border-radius: 9px; }
        .ed-sous-onglets button { flex: 1; padding: .4rem .3rem; font: 600 12px Poppins, sans-serif; color: #4b5b57; background: none; border: 0; border-radius: 7px; cursor: pointer; }
        .ed-sous-onglets button.on { background: #fff; color: #02564a; box-shadow: 0 1px 2px rgba(0,0,0,.12); }
        .ed-sous-onglets button:focus-visible, .ed-seg-petit button:focus-visible { outline: 2px solid #4fc9c0; outline-offset: 1px; }
        .ed-appareil-choix { margin: .7rem .8rem .3rem; }
        .ed-groupe-titre { margin: .2rem 0 .4rem; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: #02564a; }
        .ed-seg-petit { margin-left: 0; display: flex; }
        .ed-seg-petit button { flex: 1; padding: .3rem .2rem; font-size: 11.5px; }
        .ed-aide { margin: .35rem 0 0; font-size: 11.5px; line-height: 1.4; color: #4b5b57; }
        .ed-appareil-aide.ed-appareil-autre { color: #8a4200; font-weight: 600; }
        .ed-pt { display: inline-block; width: 8px; height: 8px; border-radius: 9px; vertical-align: middle; }
        .ed-pt-vert { background: #02564a; } .ed-pt-orange { background: #b54708; }
        #ed-visibilite { margin: .4rem .8rem 1rem; }
        .ed-case { display: flex; align-items: center; gap: .45rem; padding: .25rem 0; font-size: 12.5px; cursor: pointer; }
        /* Secteurs du gestionnaire de styles selon l'onglet (gjs-sm-sector__<id>, secteurs de proprietes.js) */
        #ed-styles[data-groupe="style"] :is(.gjs-sm-sector__espacements, .gjs-sm-sector__dimensions) { display: none; }
        #ed-styles[data-groupe="avance"] :is(.gjs-sm-sector__alignement, .gjs-sm-sector__couleurs, .gjs-sm-sector__typographie, .gjs-sm-sector__arriere-plan, .gjs-sm-sector__bordures),
        #ed-styles[data-groupe="avance"] #ed-lisibilite { display: none; }
        .ed-acep .gjs-sm-label .gjs-color-warn, .ed-acep .gjs-color-warn { color: #b54708; }
        .ed-canevas { flex: 1; min-width: 0; position: relative; }
        .ed-canevas #gjs { height: 100%; }
        /* GrapesJS aux couleurs d'ACEP, panneaux clairs */
        .ed-acep .gjs-one-bg { background-color: #fff; }
        .ed-acep .gjs-two-color { color: #1e2b28; }
        .ed-acep .gjs-three-bg { background-color: #4fc9c0; color: #01403a; }
        .ed-acep .gjs-four-color, .ed-acep .gjs-four-color-h:hover { color: #02564a; }
        .ed-acep .gjs-cv-canvas { width: 100%; height: 100%; top: 0; left: 0; background: #e6e9e8; }
        .ed-acep .gjs-blocks-c { padding: .4rem; }
        .ed-acep .gjs-block { width: calc(50% - 10px); min-height: 84px; margin: 5px; border-radius: 10px; border: 1px solid #dadada; box-shadow: none; color: #1e2b28; }
        .ed-acep .gjs-block:hover { border-color: #4fc9c0; color: #02564a; }
        .ed-acep .gjs-block-label { font: 500 11.5px/1.3 Poppins, sans-serif; }
        .ed-acep .gjs-block-category .gjs-title { font: 600 12px Poppins, sans-serif; background: #f4f4f2; color: #02564a; border-bottom: 1px solid #e6e9e8; }
        .ed-acep .gjs-layer-name, .ed-acep .gjs-trt-trait, .ed-acep .gjs-sm-sector-title, .ed-acep .gjs-sm-label { font-family: Poppins, sans-serif; }
        .ed-acep .gjs-sm-sector-title, .ed-acep .gjs-trt-header { background: #f4f4f2; color: #02564a; font-weight: 600; }
        .ed-acep .gjs-field { background: #fff; border: 1px solid #c9d0ce; color: #1e2b28; }
        /* Texte saisi lisible dans tous les champs (le thème d'origine de GrapesJS l'écrit en blanc pâle) */
        .ed-acep :is(.gjs-field, .gjs-sm-composite, .gjs-sm-properties) :is(input, select, textarea), .ed-acep .gjs-field .gjs-input-unit, .ed-acep .gjs-field-arrows { color: #1e2b28; }
        .ed-acep .gjs-field input::placeholder { color: #8a9692; }
        .ed-acep .gjs-sm-composite { background: #f6f7f6; border: 1px solid #e3e7e5; }
        /* Marges à la façon d'Elementor (cotes.js) : unité en haut à droite, 4 cases et le maillon sur une ligne */
        #ed-styles .gjs-sm-property:has(.acep-cotes) { width: 100%; flex-basis: 100%; }
        #ed-styles .gjs-sm-property:has(.acep-cotes) .gjs-sm-label { margin-bottom: -22px; }
        .acep-cotes { width: 100%; }
        .acep-cotes-unites { display: flex; justify-content: flex-end; gap: 2px; margin-bottom: 6px; }
        .acep-cotes-unites button { padding: 1px 6px; border: 0; border-radius: 4px; background: none; font: 500 11px Poppins, sans-serif; color: #6b7a76; cursor: pointer; }
        .acep-cotes-unites button[aria-pressed="true"] { background: #e3f5f3; color: #02564a; font-weight: 600; }
        .acep-cotes-ligne { display: flex; align-items: flex-start; }
        .acep-cote { flex: 1; min-width: 0; display: flex; flex-direction: column; align-items: center; gap: 3px; }
        .acep-cote input { width: 100%; height: 32px; padding: 0 4px; border: 1px solid #c9d0ce; border-left-width: 0; background: #fff; color: #1e2b28; font: 500 13px Poppins, sans-serif; text-align: center; }
        .acep-cote:first-child input { border-left-width: 1px; border-radius: 6px 0 0 6px; }
        .acep-cote input:focus { outline: 2px solid #4fc9c0; outline-offset: -1px; position: relative; z-index: 1; }
        .acep-cote span { font: 500 10.5px Poppins, sans-serif; color: #6b7a76; }
        .acep-cotes-lien { flex: none; display: grid; place-items: center; width: 34px; height: 32px; border: 1px solid #c9d0ce; border-left-width: 0; border-radius: 0 6px 6px 0; background: #fff; color: #6b7a76; cursor: pointer; }
        .acep-cotes-lien[aria-pressed="true"] { background: #02564a; border-color: #02564a; color: #fff; }
        .acep-cotes button:focus-visible { outline: 2px solid #4fc9c0; outline-offset: 1px; }
        .ed-petit-ecran { display: none; }
        @media (max-width: 700px) {
            .ed-petit-ecran { display: grid; place-content: center; gap: 1rem; position: absolute; inset: 0; z-index: 100; padding: 1.5rem; background: #fff; text-align: center; font: 15px/1.6 Poppins, sans-serif; color: #1e2b28; }
            .ed-petit-ecran strong { font-size: 1.2rem; }
            .ed-petit-ecran a { padding: .8rem 1.2rem; border-radius: 999px; background: #1E5347; color: #fff; font-weight: 600; }
            .ed-petit-ecran a + a { background: #E3F4EF; color: #1E5347; }
        }
        @media (max-width: 900px) { .ed-panneau { width: 240px; } .ed-nom { max-width: 9rem; } }
    </style>
    @endassets

    @php($barre = $this->barreEditeur())
    <div class="ed-acep">
        <div class="ed-petit-ecran" role="note">
            <strong>L’éditeur demande un écran plus large</strong>
            <span>Ouvrez cette page sur un ordinateur ou une tablette (en largeur). Sur téléphone, vous pouvez modifier les réglages : titre, image, publication.</span>
            @if ($barre['reglages'])
                <a href="{{ $barre['reglages'] }}">Ouvrir les réglages</a>
            @endif
            <a href="{{ $barre['retour'] }}">{{ $barre['retour_libelle'] ?? 'Retour aux pages' }}</a>
        </div>
        <header class="ed-barre">
            <button type="button" class="ed-retour ed-bascule" data-commande="acep-panneau" title="Masquer le panneau (Ctrl+P)" aria-label="Masquer ou afficher le panneau" aria-pressed="false" wire:ignore>◧</button>
            <a class="ed-retour" href="{{ $barre['retour'] }}" title="{{ $barre['retour_libelle'] ?? 'Retour aux pages' }}" aria-label="{{ $barre['retour_libelle'] ?? 'Retour aux pages' }}">←</a>
            <span class="ed-nom" title="{{ $barre['titre'] }}">{{ $barre['titre'] }}</span>
            <span class="ed-badge ed-badge-{{ $barre['couleur'] }}">{{ $barre['etat'] }}</span>
            @if ($barre['langues'])
                <nav class="ed-seg" aria-label="Langue de la version modifiée">
                    @foreach ($barre['langues'] as $code => $adresse)
                        <a href="{{ $adresse }}" @class(['on' => $code === $barre['langue']]) @if ($code === $barre['langue']) aria-current="true" @endif>{{ strtoupper($code) }}</a>
                    @endforeach
                </nav>
            @endif
            <div class="ed-seg" role="group" aria-label="Aperçu selon l'appareil" wire:ignore>
                <button type="button" class="on" data-appareil="ordinateur">Ordinateur</button>
                <button type="button" data-appareil="tablette">Tablette</button>
                <button type="button" data-appareil="telephone">Téléphone</button>
            </div>
            <div class="ed-droite">
                <span class="ed-etat" id="etat-editeur" role="status" aria-live="polite" wire:ignore></span>
                <button type="button" class="ed-btn" data-commande="acep-modeles" title="Sections et pages prêtes à l’emploi, vos modèles" wire:ignore>Modèles</button>
                <button type="button" class="ed-btn" data-commande="acep-raccourcis" title="Raccourcis clavier (Ctrl+?)" aria-label="Raccourcis clavier">⌨</button>
                <button type="button" class="ed-btn" data-commande="annuler" title="Annuler (Ctrl+Z)" aria-label="Annuler">↶</button>
                <button type="button" class="ed-btn" data-commande="retablir" title="Rétablir (Ctrl+Maj+Z)" aria-label="Rétablir">↷</button>
                @if (empty($barre['section']))
                <button type="button" class="ed-btn" wire:click="mountAction('versions')">Historique</button>
                <a class="ed-btn" href="{{ $barre['apercu'] }}" target="_blank" rel="noopener">Aperçu</a>
                @if ($barre['voir'])
                    <a class="ed-btn" href="{{ $barre['voir'] }}" target="_blank" rel="noopener" title="Voir la page en ligne">Voir</a>
                @endif
                @if (! empty($barre['reglages_action']))
                    <button type="button" class="ed-btn" wire:click="mountAction('reglages')" title="{{ $barre['reglages_libelle'] ?? 'Réglages de la page' }}" aria-label="{{ $barre['reglages_libelle'] ?? 'Réglages de la page' }}">⚙</button>
                @else
                    <a class="ed-btn" href="{{ $barre['reglages'] }}" title="{{ $barre['reglages_libelle'] ?? 'Réglages de la page' }}" aria-label="{{ $barre['reglages_libelle'] ?? 'Réglages de la page' }}">⚙</a>
                @endif
                <button type="button" class="ed-btn" data-commande="acep-enregistrer" title="Ctrl+S">Enregistrer</button>
                <button type="button" class="ed-btn ed-btn-vert" data-commande="acep-publier">Publier</button>
                @else
                {{-- Section modèle (EditeurSection) : pas de brouillon, l'enregistrement met la section à jour --}}
                <button type="button" class="ed-btn ed-btn-vert" data-commande="acep-enregistrer" title="Ctrl+S">{{ $barre['enregistrer_libelle'] ?? 'Enregistrer' }}</button>
                @endif
            </div>
        </header>

        <div class="ed-corps" wire:ignore>
            <aside class="ed-panneau" aria-label="Blocs et réglages">
                <div class="ed-onglets" role="tablist">
                    <button type="button" role="tab" class="on" data-onglet="blocs" aria-selected="true">＋ Blocs</button>
                    <button type="button" role="tab" data-onglet="reglages" aria-selected="false">✎ Réglages</button>
                    <button type="button" role="tab" data-onglet="calques" aria-selected="false">≡ Calques</button>
                    <button type="button" role="tab" data-onglet="actions" aria-selected="false" title="Dernières actions : cliquez pour revenir à un état">⟲ Actions</button>
                </div>
                <div class="ed-contenu">
                    <div data-panneau="blocs">
                        <div id="ed-blocs"></div>
                        <p class="ed-astuce">Cliquez sur un bloc pour l'ajouter après l'élément sélectionné (ou en bas de la page), ou faites-le glisser à l'endroit voulu. Cliquez sur un texte de la page pour le modifier directement.</p>
                        {{-- Jetons des pages reprises du code : remplacés sur le site par les valeurs des Réglages (App\Support\Jetons) --}}
                        <details class="ed-astuce ed-jetons">
                            <summary>Mots entre accolades : {telephone}, {agences}…</summary>
                            <p>Sur le site, ils sont remplacés par la valeur à jour des Réglages ou de l'écran Agences. Écrivez-les tels quels dans un texte ou une adresse de lien.</p>
                            <dl>@foreach (\App\Support\Jetons::valeurs() as $nom => $valeur)<dt>{{ '{'.$nom.'}' }}</dt><dd>{{ $valeur !== '' ? $valeur : '(vide)' }}</dd>@endforeach</dl>
                        </details>
                        <p class="ed-astuce">Blocs marqués « interactif sur le site » (simulateurs, carte, formulaires) : figés dans l'éditeur, ils fonctionnent sur la page en ligne (bouton « Aperçu »).</p>
                    </div>
                    <div data-panneau="reglages" hidden>
                        <p class="ed-vide" id="ed-rien">Cliquez sur un élément de la page pour voir ses réglages.</p>
                        {{-- Comme Elementor : Contenu / Style / Avancé (resources/js/editeur-pages/panneau-reglages.js) --}}
                        <div class="ed-sous-onglets" role="tablist" aria-label="Réglages de l'élément">
                            <button type="button" role="tab" class="on" data-sous-onglet="contenu" aria-selected="true">Contenu</button>
                            <button type="button" role="tab" data-sous-onglet="style" aria-selected="false">Style</button>
                            <button type="button" role="tab" data-sous-onglet="avance" aria-selected="false">Avancé</button>
                        </div>
                        <div data-sous-panneau="contenu">
                            <p class="ed-vide" id="ed-contenu-vide" hidden>Cet élément n'a pas de réglage de contenu : modifiez son texte directement dans la page, ou passez aux onglets « Style » et « Avancé ».</p>
                            <div id="ed-traits"></div>
                        </div>
                        @foreach (['style' => 'Couleurs, typographie, bordures et alignement', 'avance' => 'Marges, dimensions et visibilité selon l\'appareil'] as $groupe => $resume)
                            <div data-sous-panneau="{{ $groupe }}" hidden>
                                <div class="ed-appareil-choix">
                                    <p class="ed-groupe-titre">{{ $resume }}</p>
                                    <div class="ed-seg ed-seg-petit" role="group" aria-label="Appareil réglé">
                                        <button type="button" data-appareil="ordinateur" title="Ordinateur">Ordinateur</button>
                                        <button type="button" data-appareil="tablette" title="Tablette">Tablette</button>
                                        <button type="button" data-appareil="telephone" title="Téléphone">Téléphone</button>
                                    </div>
                                    <p class="ed-aide ed-appareil-aide"></p>
                                    @if ($groupe === 'style')
                                        <div class="ed-seg ed-seg-petit ed-etats" role="group" aria-label="État réglé">
                                            <button type="button" data-etat="" class="on" aria-pressed="true">Normal</button>
                                            <button type="button" data-etat="hover" aria-pressed="false">Au survol</button>
                                        </div>
                                        <p class="ed-aide ed-etat-aide ed-appareil-autre" hidden>Vous réglez l'aspect au survol de la souris : il se voit sur le site (bouton « Aperçu »), pas dans l'éditeur.</p>
                                    @endif
                                    <p class="ed-aide ed-legende"><span class="ed-pt ed-pt-vert"></span> réglé pour cet appareil · <span class="ed-pt ed-pt-orange"></span> repris d'un écran plus grand · ✕ revient au réglage par défaut</p>
                                </div>
                                @if ($groupe === 'style')
                                    <div class="ed-place-styles"><div id="ed-styles"></div></div>
                                @else
                                    <div class="ed-place-styles"></div>
                                    <div id="ed-visibilite"></div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <div data-panneau="calques" hidden><div id="ed-calques"></div></div>
                    {{-- Dernières actions (confort.js) : un clic ramène la page à cet état --}}
                    <div data-panneau="actions" hidden>
                        <p class="ed-astuce">Cliquez sur une action pour revenir à cet état. Les actions annulées restent rétablissables tant que vous ne modifiez rien.</p>
                        <ol id="ed-actions" class="ed-actions" aria-label="Dernières actions"></ol>
                    </div>
                </div>
            </aside>
            <div class="ed-canevas"><div id="gjs"></div></div>
        </div>
    </div>

    @script
    <script>
        // Le module de l'éditeur (type="module") peut finir de charger après ce script
        const configuration = @js($this->configurationEditeur());
        // État de la barre (publiée, modifications non publiées) mis à jour après chaque enregistrement
        configuration.apresEnregistrement = () => $wire.$refresh();
        const lancer = () => window.EditeurPagesAcep ? window.EditeurPagesAcep.demarrer(configuration) : setTimeout(lancer, 50);
        lancer();
    </script>
    @endscript
</x-filament-panels::page>
