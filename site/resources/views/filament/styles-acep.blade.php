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
</style>
