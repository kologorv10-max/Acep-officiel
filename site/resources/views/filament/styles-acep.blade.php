{{-- Styles propres au back office (pas de thème Filament compilé dans ce projet) : listes à la façon de WordPress
     (cellule « Titre » : nom, mention, liens d'action au survol). Injecté par AdminPanelProvider (HEAD_END). --}}
<style>
    .acep-liste-wp .acep-wp-nom { font-weight: 600; color: #02564a; }
    .acep-liste-wp .acep-wp-nom:hover { text-decoration: underline; }
    .acep-liste-wp .acep-wp-mention { font-weight: 600; color: #334155; margin-left: .25rem; }
    .acep-liste-wp .acep-wp-precision { font-size: .8rem; color: #475569; }
    .dark .acep-liste-wp .acep-wp-precision { color: #cbd5e1; }
    .acep-liste-wp .acep-wp-actions { display: flex; flex-wrap: wrap; gap: .35rem; margin-top: .2rem; font-size: .8rem; color: #64748b; visibility: hidden; }
    .acep-liste-wp tr:hover .acep-wp-actions, .acep-liste-wp tr:focus-within .acep-wp-actions { visibility: visible; }
    .acep-liste-wp .acep-wp-actions a, .acep-liste-wp .acep-wp-actions button { color: #02564a; background: none; border: 0; padding: 0; cursor: pointer; font: inherit; }
    .acep-liste-wp .acep-wp-actions a:hover, .acep-liste-wp .acep-wp-actions button:hover { text-decoration: underline; }
    .acep-liste-wp .acep-wp-actions .acep-wp-danger { color: #b91c1c; }
    .dark .acep-liste-wp .acep-wp-nom, .dark .acep-liste-wp .acep-wp-actions a, .dark .acep-liste-wp .acep-wp-actions button { color: #4fc9c0; }
    .dark .acep-liste-wp .acep-wp-mention { color: #cbd5e1; }
    .dark .acep-liste-wp .acep-wp-actions .acep-wp-danger { color: #fca5a5; }

    /* ── Tableau de bord (13/12/2026) : bandeau d'accueil, chiffres clés, suivi des demandes, « À surveiller » ── */
    .acep-tdb { --tdb-vert: #02564a; --tdb-profond: #01403a; --tdb-turquoise: #4fc9c0; --tdb-pale: #e3f4ef; --tdb-encre: #10231e;
        --tdb-gris: #55665f; --tdb-carte: #fff; --tdb-trait: rgb(16 35 30 / .08); --tdb-alerte: #b45309; --tdb-alerte-pale: #fef3c7; }
    .dark .acep-tdb { --tdb-encre: #f1f5f4; --tdb-gris: #b6c4bf; --tdb-carte: rgb(255 255 255 / .04); --tdb-trait: rgb(255 255 255 / .1);
        --tdb-pale: rgb(79 201 192 / .14); --tdb-alerte: #fbbf24; --tdb-alerte-pale: rgb(251 191 36 / .14); }
    .acep-tdb-carte { background: var(--tdb-carte); border-radius: 20px; box-shadow: 0 1px 2px rgb(16 35 30 / .05), 0 8px 24px rgb(16 35 30 / .06);
        border: 1px solid var(--tdb-trait); color: var(--tdb-encre); }
    .acep-tdb-titre { font-size: 15px; font-weight: 600; color: var(--tdb-encre); display: flex; align-items: center; gap: 8px; }
    .acep-tdb-titre svg { width: 20px; height: 20px; color: var(--tdb-vert); }
    .dark .acep-tdb-titre svg { color: var(--tdb-turquoise); }
    .acep-tdb-sous-titre { font-size: 13px; color: var(--tdb-gris); margin-top: 2px; }

    /* Bandeau d'accueil */
    .acep-tdb-bandeau { position: relative; overflow: hidden; border-radius: 24px; color: #fff;
        background: radial-gradient(120% 140% at 100% 0%, #0b6b5c 0%, transparent 55%), linear-gradient(120deg, #02564a 0%, #01403a 75%); }
    .acep-tdb-bandeau .acep-tdb-main { position: absolute; right: 30px; top: 22px; width: 150px; color: rgb(255 255 255 / .08); pointer-events: none; display: none; }
    @media (min-width: 1024px) { .acep-tdb-bandeau .acep-tdb-main { display: block; } .acep-tdb-bandeau .acep-tdb-bandeau-haut { padding-right: 210px; } }
    .acep-tdb-bandeau-haut { position: relative; padding: 28px 30px 24px; display: flex; flex-wrap: wrap; gap: 20px; align-items: center; justify-content: space-between; }
    .acep-tdb-date { font-size: 12px; letter-spacing: .12em; text-transform: uppercase; color: var(--tdb-turquoise); font-weight: 600; }
    .acep-tdb-salut { margin-top: 6px; font-size: 28px; font-weight: 600; line-height: 1.2; letter-spacing: -.01em; }
    .acep-tdb-resume { margin-top: 8px; font-size: 14px; color: rgb(255 255 255 / .85); max-width: 620px; }
    .acep-tdb-resume strong { color: #fff; }
    .acep-tdb-bouton { display: inline-flex; align-items: center; gap: 8px; border-radius: 999px; padding: 10px 18px; font-size: 14px; font-weight: 600; transition: transform .15s, background .15s; }
    .acep-tdb-bouton:hover { transform: translateY(-1px); }
    .acep-tdb-bouton svg { width: 18px; height: 18px; }
    .acep-tdb-bouton-plein { background: var(--tdb-turquoise); color: #01403a; }
    .acep-tdb-bouton-plein:hover { background: #6fd6ce; }
    .acep-tdb-raccourcis { position: relative; display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; padding: 0 30px 26px; }
    .acep-tdb-raccourci { display: flex; align-items: center; gap: 10px; padding: 12px 14px; border-radius: 14px; background: rgb(255 255 255 / .08);
        border: 1px solid rgb(255 255 255 / .1); font-size: 14px; font-weight: 500; color: #fff; transition: background .15s, transform .15s; }
    .acep-tdb-raccourci:hover { background: rgb(255 255 255 / .16); transform: translateY(-1px); }
    .acep-tdb-raccourci span.icone { display: grid; place-items: center; width: 34px; height: 34px; border-radius: 10px; background: rgb(79 201 192 / .2); flex-shrink: 0; }
    .acep-tdb-raccourci svg { width: 18px; height: 18px; color: var(--tdb-turquoise); }

    /* Chiffres clés */
    .acep-tdb-chiffres { display: grid; gap: 16px; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); }
    .acep-tdb-chiffre { position: relative; display: block; padding: 20px 20px 16px; overflow: hidden; transition: transform .15s, box-shadow .15s; }
    a.acep-tdb-chiffre:hover { transform: translateY(-2px); box-shadow: 0 2px 4px rgb(16 35 30 / .06), 0 14px 32px rgb(16 35 30 / .1); }
    .acep-tdb-chiffre-haut { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
    .acep-tdb-chiffre-libelle { font-size: 13px; font-weight: 500; color: var(--tdb-gris); }
    .acep-tdb-pastille { display: grid; place-items: center; width: 40px; height: 40px; border-radius: 12px; background: var(--tdb-pale); color: var(--tdb-vert); flex-shrink: 0; }
    .dark .acep-tdb-pastille { color: var(--tdb-turquoise); }
    .acep-tdb-pastille svg { width: 22px; height: 22px; }
    .acep-tdb-pastille.alerte { background: var(--tdb-alerte-pale); color: var(--tdb-alerte); }
    .acep-tdb-valeur { margin-top: 10px; font-size: 32px; font-weight: 700; letter-spacing: -.02em; line-height: 1.1; color: var(--tdb-encre); }
    .acep-tdb-valeur small { font-size: 15px; font-weight: 500; color: var(--tdb-gris); margin-left: 4px; letter-spacing: 0; }
    .acep-tdb-detail { margin-top: 6px; font-size: 13px; color: var(--tdb-gris); min-height: 20px; }
    .acep-tdb-detail.alerte { color: var(--tdb-alerte); font-weight: 500; }
    .acep-tdb-tendance { display: inline-flex; align-items: center; gap: 3px; border-radius: 999px; padding: 2px 8px; font-size: 12px; font-weight: 600; }
    .acep-tdb-tendance.hausse { background: var(--tdb-pale); color: var(--tdb-vert); }
    .acep-tdb-tendance.baisse { background: var(--tdb-alerte-pale); color: var(--tdb-alerte); }
    .acep-tdb-tendance.stable { background: rgb(85 102 95 / .1); color: var(--tdb-gris); }
    .dark .acep-tdb-tendance.hausse { color: var(--tdb-turquoise); }
    .acep-tdb-courbe { display: block; width: 100%; height: 38px; margin-top: 10px; }

    /* Suivi des demandes (étapes) */
    .acep-tdb-etapes { margin-top: 16px; display: grid; gap: 14px; }
    .acep-tdb-etape-haut { display: flex; justify-content: space-between; align-items: baseline; font-size: 14px; }
    .acep-tdb-etape-haut a:hover { text-decoration: underline; }
    .acep-tdb-etape-haut strong { font-size: 16px; }
    .acep-tdb-barre { margin-top: 6px; height: 8px; border-radius: 999px; background: var(--tdb-trait); overflow: hidden; }
    .acep-tdb-barre span { display: block; height: 100%; border-radius: 999px; min-width: 4px; }
    .acep-tdb-total { margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--tdb-trait); display: flex; justify-content: space-between; font-size: 13px; color: var(--tdb-gris); }

    /* À surveiller */
    .acep-tdb-alertes { margin-top: 14px; display: grid; gap: 8px; }
    .acep-tdb-alerte { display: flex; align-items: flex-start; gap: 12px; padding: 12px; border-radius: 14px; background: var(--tdb-pale); color: var(--tdb-encre); font-size: 13.5px; line-height: 1.45; }
    .acep-tdb-alerte.forte { background: var(--tdb-alerte-pale); }
    a.acep-tdb-alerte:hover { filter: brightness(.97); }
    .dark a.acep-tdb-alerte:hover { filter: brightness(1.15); }
    .acep-tdb-alerte svg { width: 20px; height: 20px; flex-shrink: 0; margin-top: 1px; color: var(--tdb-vert); }
    .dark .acep-tdb-alerte svg { color: var(--tdb-turquoise); }
    .acep-tdb-alerte.forte svg { color: var(--tdb-alerte); }
    .acep-tdb-alerte strong { font-weight: 600; }
    .acep-tdb-ok { margin-top: 14px; display: flex; flex-direction: column; align-items: center; text-align: center; gap: 8px; padding: 22px 10px; color: var(--tdb-gris); font-size: 14px; }
    .acep-tdb-ok span { display: grid; place-items: center; width: 48px; height: 48px; border-radius: 999px; background: var(--tdb-pale); color: var(--tdb-vert); }
    .acep-tdb-ok svg { width: 26px; height: 26px; }
    .acep-tdb-lien { font-weight: 600; color: var(--tdb-vert); }
    .acep-tdb-lien:hover { text-decoration: underline; }
    .dark .acep-tdb-lien { color: var(--tdb-turquoise); }
    @media (prefers-reduced-motion: reduce) { .acep-tdb * { transition: none !important; } }
</style>
