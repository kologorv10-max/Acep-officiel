{{-- Styles propres au back office (pas de thème Filament compilé dans ce projet) : listes à la façon de WordPress
     (cellule « Titre » : nom, mention, liens d'action au survol). Injecté par AdminPanelProvider (HEAD_END). --}}
<style>
    .acep-liste-wp .acep-wp-nom { font-weight: 600; color: #1e5347; }
    .acep-liste-wp .acep-wp-nom:hover { text-decoration: underline; }
    .acep-liste-wp .acep-wp-mention { font-weight: 600; color: #334155; margin-left: .25rem; }
    .acep-liste-wp .acep-wp-precision { font-size: .8rem; color: #475569; }
    .dark .acep-liste-wp .acep-wp-precision { color: #cbd5e1; }
    .acep-liste-wp .acep-wp-actions { display: flex; flex-wrap: wrap; gap: .35rem; margin-top: .2rem; font-size: .8rem; color: #64748b; visibility: hidden; }
    .acep-liste-wp tr:hover .acep-wp-actions, .acep-liste-wp tr:focus-within .acep-wp-actions { visibility: visible; }
    .acep-liste-wp .acep-wp-actions a, .acep-liste-wp .acep-wp-actions button { color: #1e5347; background: none; border: 0; padding: 0; cursor: pointer; font: inherit; }
    .acep-liste-wp .acep-wp-actions a:hover, .acep-liste-wp .acep-wp-actions button:hover { text-decoration: underline; }
    .acep-liste-wp .acep-wp-actions .acep-wp-danger { color: #b91c1c; }
    .dark .acep-liste-wp .acep-wp-nom, .dark .acep-liste-wp .acep-wp-actions a, .dark .acep-liste-wp .acep-wp-actions button { color: #64cab8; }
    .dark .acep-liste-wp .acep-wp-mention { color: #cbd5e1; }
    .dark .acep-liste-wp .acep-wp-actions .acep-wp-danger { color: #fca5a5; }

    /* ── Tableau de bord (13/12/2026), dans le style du site public (resources/css/app.css, maquette définitive) :
          vert #1E5347, vert profond #163F36, menthe #64CAB8, vert d'eau #E3F4EF, encre #10231E, gris #55665F ;
          cartes blanches très arrondies à ombre douce sans bordure, pastilles rondes, pilules, vague sous le titre. ── */
    .acep-tdb { --tdb-vert: #1e5347; --tdb-profond: #163f36; --tdb-menthe: #64cab8; --tdb-pale: #e3f4ef; --tdb-pale-fort: #d8ece6;
        --tdb-encre: #10231e; --tdb-gris: #55665f; --tdb-carte: #fff; --tdb-trait: #e3e8e5; --tdb-alerte: #b45309; --tdb-alerte-pale: #fdf1dc;
        --tdb-ombre: 0 1px 2px rgba(2, 86, 74, .05), 0 8px 24px rgba(2, 86, 74, .07); --tdb-ombre-forte: 0 14px 36px rgba(2, 64, 58, .16);
        font-family: Poppins, ui-sans-serif, system-ui, sans-serif; }
    .dark .acep-tdb { --tdb-encre: #f1f5f4; --tdb-gris: #b6c4bf; --tdb-carte: rgb(255 255 255 / .04); --tdb-trait: rgb(255 255 255 / .1);
        --tdb-pale: rgb(100 202 184 / .1); --tdb-pale-fort: rgb(100 202 184 / .07); --tdb-alerte: #fbbf24; --tdb-alerte-pale: rgb(251 191 36 / .12);
        --tdb-ombre: 0 0 0 1px rgb(255 255 255 / .08); }
    .acep-tdb-carte { background: var(--tdb-carte); border-radius: 24px; box-shadow: var(--tdb-ombre); color: var(--tdb-encre); }
    .acep-tdb-bloc { padding: 24px 26px; }
    .acep-tdb-entete { display: flex; align-items: center; gap: 14px; }
    .acep-tdb-surtitre { font-size: 11px; font-weight: 600; letter-spacing: .14em; text-transform: uppercase; color: var(--tdb-vert); }
    .dark .acep-tdb-surtitre { color: var(--tdb-menthe); }
    .acep-tdb-titre { margin-top: 2px; font-size: 20px; font-weight: 600; letter-spacing: -.02em; line-height: 1.2; color: var(--tdb-encre); }
    .acep-tdb-picto { display: grid; place-items: center; width: 56px; height: 56px; border-radius: 999px; background: var(--tdb-pale); flex-shrink: 0; }
    .acep-tdb-picto img { width: 40px; height: 40px; object-fit: contain; }
    .acep-tdb-picto.petit { width: 48px; height: 48px; }
    .acep-tdb-picto.petit img { width: 34px; height: 34px; }

    /* Bandeau d'accueil : en-tête vert d'eau des pages du site, grande main d'ACEP en barres pâles (« Pour qui ? ») */
    .acep-tdb-bandeau { position: relative; overflow: hidden; border-radius: 28px; background: var(--tdb-pale); color: var(--tdb-encre); }
    .acep-tdb-bandeau .acep-tdb-main { position: absolute; right: 36px; top: 26px; width: 230px; color: var(--tdb-pale-fort); pointer-events: none; display: none; }
    .dark .acep-tdb-bandeau .acep-tdb-main { color: rgb(255 255 255 / .04); }
    @media (min-width: 1024px) { .acep-tdb-bandeau .acep-tdb-main { display: block; } .acep-tdb-bandeau .acep-tdb-bandeau-haut { padding-right: 300px; } }
    .acep-tdb-bandeau-haut { position: relative; padding: 30px 34px 22px; display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-end; justify-content: space-between; }
    .acep-tdb-fil { font-size: 13px; color: var(--tdb-gris); }
    .acep-tdb-fil span { margin: 0 4px; }
    .acep-tdb-fil::first-letter { text-transform: uppercase; }
    .acep-tdb-salut { margin-top: 14px; font-size: 34px; font-weight: 600; line-height: 1.12; letter-spacing: -.02em; color: var(--tdb-encre); }
    .acep-tdb-vague { display: block; margin-top: 10px; width: 120px; height: 10px; background: var(--tdb-menthe);
        -webkit-mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 220 14' preserveAspectRatio='none'%3E%3Cpath d='M3 9 C 30 1, 50 1, 75 7 S 120 13, 145 7 S 190 1, 217 7' fill='none' stroke='%23000' stroke-width='5' stroke-linecap='round'/%3E%3C/svg%3E") center / 100% 100% no-repeat;
                mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 220 14' preserveAspectRatio='none'%3E%3Cpath d='M3 9 C 30 1, 50 1, 75 7 S 120 13, 145 7 S 190 1, 217 7' fill='none' stroke='%23000' stroke-width='5' stroke-linecap='round'/%3E%3C/svg%3E") center / 100% 100% no-repeat; }
    .acep-tdb-resume { margin-top: 14px; font-size: 15px; line-height: 1.6; color: var(--tdb-gris); max-width: 640px; }
    .acep-tdb-resume strong { color: var(--tdb-encre); font-weight: 600; }
    .acep-tdb-bouton { display: inline-flex; align-items: center; gap: 8px; min-height: 48px; border-radius: 999px; padding: 0 22px; font-size: 15px; font-weight: 600; transition: transform .15s, background .15s; }
    .acep-tdb-bouton:hover { transform: translateY(-2px); }
    .acep-tdb-bouton svg { width: 18px; height: 18px; }
    .acep-tdb-bouton-plein { background: var(--tdb-vert); color: #fff; box-shadow: 0 8px 20px rgb(30 83 71 / .32); }
    .acep-tdb-bouton-plein:hover { background: var(--tdb-profond); }
    .dark .acep-tdb-bouton-plein { background: var(--tdb-menthe); color: var(--tdb-profond); box-shadow: none; }
    .acep-tdb-raccourcis { position: relative; display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 0 34px 28px; }
    .acep-tdb-raccourcis-libelle { font-size: 13px; font-weight: 600; color: var(--tdb-encre); margin-right: 4px; }
    .acep-tdb-raccourci { display: inline-flex; align-items: center; gap: 9px; min-height: 46px; padding: 0 18px 0 7px; border-radius: 999px; background: #fff;
        box-shadow: var(--tdb-ombre); font-size: 14px; font-weight: 600; color: var(--tdb-encre); transition: transform .15s, box-shadow .15s; }
    .acep-tdb-raccourci:hover { transform: translateY(-2px); box-shadow: var(--tdb-ombre-forte); }
    .acep-tdb-raccourci img { width: 32px; height: 32px; border-radius: 999px; background: var(--tdb-pale); padding: 2px; object-fit: contain; }
    .dark .acep-tdb-raccourci { background: rgb(255 255 255 / .06); box-shadow: none; }

    /* Chiffres clés : cartes du site ; la première en vert, comme « Vous hésitez ? » (petites mains d'ACEP en fond) */
    .acep-tdb-chiffres { display: grid; gap: 18px; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); }
    .acep-tdb-chiffre { position: relative; display: flex; flex-direction: column; padding: 22px 22px 18px; overflow: hidden; transition: transform .15s, box-shadow .15s; }
    a.acep-tdb-chiffre:hover { transform: translateY(-3px); box-shadow: var(--tdb-ombre-forte); }
    .acep-tdb-chiffre-haut { display: flex; flex-direction: column-reverse; align-items: flex-start; gap: 14px; }
    .acep-tdb-chiffre-libelle { font-size: 11px; font-weight: 600; letter-spacing: .12em; text-transform: uppercase; color: var(--tdb-gris); }
    .acep-tdb-valeur { margin-top: 8px; font-size: 44px; font-weight: 600; letter-spacing: -.03em; line-height: 1; color: var(--tdb-vert); }
    .dark .acep-tdb-valeur { color: var(--tdb-encre); }
    .acep-tdb-valeur small { font-size: 16px; font-weight: 500; color: var(--tdb-gris); margin-left: 6px; letter-spacing: 0; }
    .acep-tdb-detail { margin-top: 10px; font-size: 13px; line-height: 1.45; color: var(--tdb-gris); min-height: 20px; display: flex; align-items: flex-start; gap: 6px; }
    .acep-tdb-detail svg { width: 16px; height: 16px; flex-shrink: 0; margin-top: 1px; }
    .acep-tdb-detail.alerte { color: var(--tdb-alerte); font-weight: 600; }
    .acep-tdb-tendance { display: inline-flex; align-items: center; vertical-align: middle; margin-left: 8px; border-radius: 999px; padding: 3px 9px; font-size: 12px; font-weight: 600; letter-spacing: 0; }
    .acep-tdb-tendance.hausse { background: var(--tdb-pale); color: var(--tdb-vert); }
    .acep-tdb-tendance.baisse { background: var(--tdb-alerte-pale); color: var(--tdb-alerte); }
    .acep-tdb-tendance.stable { background: rgb(85 102 95 / .1); color: var(--tdb-gris); }
    .dark .acep-tdb-tendance.hausse { color: var(--tdb-menthe); }
    .acep-tdb-courbe { display: block; width: 100%; height: 38px; margin-top: 12px; }
    .acep-tdb-courbe .surface { fill: rgb(100 202 184 / .2); }
    .acep-tdb-courbe .ligne { stroke: var(--tdb-menthe); }
    .acep-tdb-voir { margin-top: auto; padding-top: 14px; font-size: 13px; font-weight: 600; color: var(--tdb-vert); }
    .dark .acep-tdb-voir { color: var(--tdb-menthe); }
    /* Carte verte */
    .acep-tdb-chiffre.vert { background: var(--tdb-vert); color: #fff; box-shadow: 0 14px 32px rgb(30 83 71 / .28);
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='240' height='200' viewBox='0 0 240 200'%3E%3Cg fill='none' stroke='%23ffffff' stroke-opacity='.06' stroke-linecap='round' stroke-linejoin='round'%3E%3Cg transform='translate(30 24) scale(.12)'%3E%3Cpath stroke-width='62' d='M222 31L95 151Q38 201 38 270Q38 421 176 421H480'/%3E%3Cpath stroke-width='60' d='M232 162H480M232 249H480M232 336H480'/%3E%3C/g%3E%3Cg transform='translate(150 124) scale(.12)'%3E%3Cpath stroke-width='62' d='M222 31L95 151Q38 201 38 270Q38 421 176 421H480'/%3E%3Cpath stroke-width='60' d='M232 162H480M232 249H480M232 336H480'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        background-size: 240px 200px; background-repeat: space; }
    .dark .acep-tdb-chiffre.vert { background-color: #1e5347; box-shadow: none; }
    .acep-tdb-chiffre.vert .acep-tdb-chiffre-libelle { color: rgb(255 255 255 / .75); }
    .acep-tdb-chiffre.vert .acep-tdb-valeur { color: var(--tdb-menthe); }
    .acep-tdb-chiffre.vert .acep-tdb-detail { color: rgb(255 255 255 / .82); }
    .acep-tdb-chiffre.vert .acep-tdb-detail.alerte { color: #fcd34d; }
    .acep-tdb-chiffre.vert .acep-tdb-picto { background: #fff; }
    .acep-tdb-chiffre.vert .acep-tdb-courbe .surface { fill: rgb(100 202 184 / .22); }
    .acep-tdb-chiffre.vert .acep-tdb-voir { color: var(--tdb-menthe); }

    /* Suivi des demandes (étapes) */
    .acep-tdb-etapes { margin-top: 20px; display: grid; gap: 15px; }
    .acep-tdb-etape-haut { display: flex; justify-content: space-between; align-items: baseline; font-size: 14px; font-weight: 500; }
    .acep-tdb-etape-haut a { display: inline-flex; align-items: center; gap: 8px; }
    .acep-tdb-etape-haut a:hover { text-decoration: underline; }
    .acep-tdb-etape-haut strong { font-size: 17px; font-weight: 600; }
    .acep-tdb-point { width: 9px; height: 9px; border-radius: 999px; }
    .acep-tdb-barre { margin-top: 7px; height: 8px; border-radius: 999px; background: var(--tdb-pale); overflow: hidden; }
    .acep-tdb-barre span { display: block; height: 100%; border-radius: 999px; min-width: 4px; }
    .acep-tdb-total { margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--tdb-trait); display: flex; justify-content: space-between; font-size: 13px; color: var(--tdb-gris); }
    /* Mes dossiers en cours : lignes sur deux colonnes à partir de 1 024 px */
    .acep-tdb-total { flex-wrap: wrap; gap: 8px 20px; }
    .acep-tdb-liens { display: flex; flex-wrap: wrap; gap: 6px 20px; }
    @media (min-width: 1024px) { .acep-tdb-dossiers { grid-template-columns: 1fr 1fr; } }
    .acep-tdb-dossier { display: flex; flex-wrap: wrap; align-items: baseline; gap: 2px 8px; min-width: 0; }
    .acep-tdb-dossier small { flex-basis: 100%; font-size: 12.5px; color: var(--tdb-gris); }

    /* À surveiller : lignes vert d'eau, icône dans un rond blanc ; ambre si en retard */
    .acep-tdb-alertes { margin-top: 18px; display: grid; gap: 10px; }
    .acep-tdb-alerte { display: flex; align-items: center; gap: 12px; padding: 12px 14px 12px 12px; border-radius: 18px; background: var(--tdb-pale); color: var(--tdb-encre); font-size: 13.5px; line-height: 1.45; transition: transform .15s; }
    .acep-tdb-alerte.forte { background: var(--tdb-alerte-pale); }
    a.acep-tdb-alerte:hover { transform: translateX(2px); }
    .acep-tdb-alerte .rond { display: grid; place-items: center; width: 38px; height: 38px; border-radius: 999px; background: #fff; flex-shrink: 0; color: var(--tdb-vert); }
    .dark .acep-tdb-alerte .rond { background: rgb(255 255 255 / .08); color: var(--tdb-menthe); }
    .acep-tdb-alerte.forte .rond { color: var(--tdb-alerte); }
    .acep-tdb-alerte svg { width: 20px; height: 20px; }
    .acep-tdb-alerte strong { font-weight: 600; }
    .acep-tdb-ok { margin-top: 18px; display: flex; flex-direction: column; align-items: center; text-align: center; gap: 10px; padding: 24px 10px; color: var(--tdb-gris); font-size: 14px; }
    .acep-tdb-ok span { display: grid; place-items: center; width: 52px; height: 52px; border-radius: 999px; background: var(--tdb-pale); color: var(--tdb-vert); }
    .acep-tdb-ok svg { width: 26px; height: 26px; }
    .acep-tdb-lien { font-weight: 600; color: var(--tdb-vert); }
    .acep-tdb-lien:hover { text-decoration: underline; }
    .dark .acep-tdb-lien { color: var(--tdb-menthe); }

    /* Graphique et dernières demandes (widgets Filament) : mêmes cartes que le reste du tableau de bord */
    .fi-wi-chart .fi-section, .fi-wi-table .fi-ta-ctn { border-radius: 24px; box-shadow: 0 1px 2px rgba(2, 86, 74, .05), 0 8px 24px rgba(2, 86, 74, .07); overflow: hidden; }
    .dark .fi-wi-chart .fi-section, .dark .fi-wi-table .fi-ta-ctn { box-shadow: 0 0 0 1px rgb(255 255 255 / .08); }
    .fi-wi-chart .fi-section-header-heading, .fi-wi-table .fi-ta-header-heading { font-size: 20px; font-weight: 600; letter-spacing: -.02em; }
    /* Listes de dossiers sur téléphone : toute la ligne ouvre le dossier, le bouton de droite est retiré */
    @media (max-width: 767px) { .acep-masque-tel { display: none !important; } }
    @media (prefers-reduced-motion: reduce) { .acep-tdb * { transition: none !important; } }
    /* Administration › Sauvegardes */
    .acep-sauvegarde-test { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
    .acep-sauvegardes { width: 100%; border-collapse: collapse; font-size: .875rem; }
    .acep-sauvegardes th { text-align: left; font-weight: 500; color: rgb(75 85 99); padding: .5rem 1rem .5rem 0; }
    .acep-sauvegardes td { padding: .5rem 1rem .5rem 0; border-top: 1px solid rgb(229 231 235); }
    .dark .acep-sauvegardes th { color: rgb(156 163 175); }
    .dark .acep-sauvegardes td { border-top-color: rgb(255 255 255 / .1); }
    /* Administration › Surveillance (même tableau que les sauvegardes) */
    .acep-surveillance td { vertical-align: top; }
    .acep-surveillance-nom { font-weight: 500; white-space: nowrap; }
    .acep-surveillance-detail { color: rgb(75 85 99); }
    .dark .acep-surveillance-detail { color: rgb(156 163 175); }
    /* Administration › Journal des opérations : détail d'une entrée */
    .acep-journal-detail { overflow-x: auto; border-radius: .75rem; box-shadow: 0 0 0 1px rgb(229 231 235); }
    .acep-journal-detail table { width: 100%; border-collapse: collapse; text-align: left; font-size: .875rem; }
    .acep-journal-detail thead { background: rgb(249 250 251); color: rgb(55 65 81); }
    .acep-journal-detail th, .acep-journal-detail td { padding: .5rem .75rem; vertical-align: top; }
    .acep-journal-detail thead th { font-weight: 600; }
    .acep-journal-detail tbody tr + tr { border-top: 1px solid rgb(229 231 235); }
    .acep-journal-detail tbody th { font-weight: 500; color: rgb(17 24 39); }
    .acep-journal-detail .acep-journal-avant { color: rgb(75 85 99); }
    .dark .acep-journal-detail { box-shadow: 0 0 0 1px rgb(255 255 255 / .1); }
    .dark .acep-journal-detail thead { background: rgb(255 255 255 / .05); color: rgb(229 231 235); }
    .dark .acep-journal-detail tbody tr + tr { border-top-color: rgb(255 255 255 / .1); }
    .dark .acep-journal-detail tbody th, .dark .acep-journal-detail td { color: #fff; }
    .dark .acep-journal-detail .acep-journal-avant { color: rgb(209 213 219); }
    /* Administration › Données personnelles */
    .acep-dp-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)); gap: 1rem; align-items: end; }
    .acep-dp-libelle { display: block; font-weight: 500; font-size: .875rem; margin-bottom: .3rem; }
    .acep-dp-erreur { display: block; color: rgb(185 28 28); font-size: .85rem; margin-top: .25rem; }
    .dark .acep-dp-erreur { color: rgb(252 165 165); }
    /* Administration › Rôles et droits */
    .acep-roles td:last-child { text-align: center; }
    .acep-sr { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
    .acep-matrice { overflow-x: auto; }
    .acep-matrice table { width: 100%; border-collapse: collapse; font-size: .875rem; }
    .acep-matrice th, .acep-matrice td { padding: .45rem .6rem; border-top: 1px solid rgb(229 231 235); }
    .acep-matrice thead th { font-weight: 600; text-align: center; vertical-align: bottom; color: rgb(55 65 81); }
    .acep-matrice thead th:first-child, .acep-matrice tbody th { text-align: left; }
    .acep-matrice tbody th { font-weight: 500; }
    .acep-matrice td { text-align: center; }
    .acep-matrice-groupe th { background: rgb(249 250 251); font-weight: 600 !important; color: rgb(4 87 76); }
    .acep-droit-modifier { color: rgb(4 87 76); font-weight: 600; }
    .acep-droit-aucun { color: rgb(107 114 128); }
    .dark .acep-matrice th, .dark .acep-matrice td { border-top-color: rgb(255 255 255 / .1); }
    .dark .acep-matrice thead th { color: rgb(209 213 219); }
    .dark .acep-matrice-groupe th { background: rgb(255 255 255 / .05); color: rgb(94 234 212); }
    .dark .acep-droit-modifier { color: rgb(94 234 212); }
    .dark .acep-droit-aucun { color: rgb(156 163 175); }

    /* ── Site web › Statistiques (14/12/2026) : mêmes cartes que le tableau de bord, graphique en barres sans script ── */
    .acep-stats { display: grid; gap: 20px; }
    .acep-stats > *, .acep-stats-grille > * { min-width: 0; }
    .acep-stats-periodes { display: flex; flex-wrap: wrap; gap: 8px; }
    .acep-stats-periode { border-radius: 999px; padding: 7px 16px; font-size: 13px; font-weight: 500; background: var(--tdb-carte); color: var(--tdb-vert); box-shadow: var(--tdb-ombre); }
    .acep-stats-periode:hover { background: var(--tdb-pale); }
    .acep-stats-periode.is-active { background: var(--tdb-vert); color: #fff; }
    .dark .acep-stats-periode { color: var(--tdb-menthe); }
    .dark .acep-stats-periode.is-active { background: var(--tdb-menthe); color: #10231e; }
    .acep-stats-chiffres { display: grid; gap: 16px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    @media (min-width: 1024px) { .acep-stats-chiffres { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    .acep-stats-chiffre { padding: 20px 22px; }
    .acep-stats-valeur { margin-top: 6px; font-size: 32px; font-weight: 600; line-height: 1.1; letter-spacing: -.02em; color: var(--tdb-encre); }
    .acep-stats-aide { margin-top: 6px; font-size: 12px; color: var(--tdb-gris); }
    .acep-stats-aide code { white-space: nowrap; font-size: 11px; background: var(--tdb-pale); border-radius: 6px; padding: 1px 5px; }
    .acep-stats-titre { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; }
    .acep-stats-legende { display: flex; align-items: center; gap: 6px; font-size: 12px; color: var(--tdb-gris); }
    .acep-stats-pastille { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-left: 8px; }
    .acep-stats-pastille.is-vues, .acep-stats-barre.is-vues { background: var(--tdb-menthe); }
    .acep-stats-pastille.is-visiteurs, .acep-stats-barre.is-visiteurs { background: var(--tdb-vert); }
    .dark .acep-stats-pastille.is-visiteurs, .dark .acep-stats-barre.is-visiteurs { background: #a7e3d8; }
    .acep-stats-graphique { display: flex; align-items: stretch; gap: 3px; height: 240px; margin-top: 18px; overflow: hidden; }
    .acep-stats-colonne { flex: 1 1 0; min-width: 0; display: flex; flex-direction: column; }
    .acep-stats-barres { flex: 1; display: flex; align-items: flex-end; justify-content: center; gap: 2px; border-bottom: 1px solid var(--tdb-trait); }
    .acep-stats-barre { width: 42%; max-width: 18px; min-height: 0; border-radius: 4px 4px 0 0; }
    .acep-stats-colonne:hover .acep-stats-barre { opacity: .75; }
    .acep-stats-jour { height: 30px; padding-top: 6px; font-size: 10px; color: var(--tdb-gris); white-space: nowrap; overflow: visible; }
    .acep-stats-grille { display: grid; gap: 20px; }
    @media (min-width: 1280px) { .acep-stats-grille { grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); align-items: start; } }
    .acep-stats-colonne-droite { display: grid; gap: 20px; }
    .acep-stats-ligne { margin-top: 14px; }
    .acep-stats-ligne-haut { display: flex; align-items: baseline; gap: 10px; font-size: 14px; color: var(--tdb-encre); }
    .acep-stats-ligne-haut strong { margin-left: auto; font-weight: 600; white-space: nowrap; }
    .acep-stats-nom { font-weight: 500; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    a.acep-stats-nom { color: var(--tdb-vert); }
    a.acep-stats-nom:hover { text-decoration: underline; }
    .dark a.acep-stats-nom { color: var(--tdb-menthe); }
    .acep-stats-chemin { font-size: 12px; color: var(--tdb-gris); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .acep-stats-jauge { margin-top: 6px; height: 6px; border-radius: 999px; background: var(--tdb-pale); overflow: hidden; }
    .acep-stats-jauge span { display: block; height: 100%; border-radius: 999px; background: var(--tdb-menthe); }
    .acep-stats-vide { margin-top: 12px; font-size: 14px; color: var(--tdb-gris); }
</style>
