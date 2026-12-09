{{-- Cellule « Titre » des listes à la façon de WordPress (actualités, produits et services) : nom (lien vers l'éditeur),
     état (« — Brouillon »), puis, au survol de la ligne, « Modifier avec l'éditeur | Réglages | Voir | Corbeille »
     (dans la corbeille : « Restaurer | Supprimer définitivement »). Mêmes actions dans le menu ⋮ (clavier, lecteurs
     d'écran). Styles .acep-wp-* du thème du back office. --}}
<div class="acep-wp-titre">
    @if ($editeur)<a class="acep-wp-nom" href="{{ $editeur }}">{{ $nom }}</a>@else<span class="acep-wp-nom">{{ $nom }}</span>@endif
    @if ($mention)<span class="acep-wp-mention">— {{ $mention }}</span>@endif
    @if ($precision)<div class="acep-wp-precision">{{ $precision }}</div>@endif
    <div class="acep-wp-actions">
        @if ($corbeille)
            <button type="button" wire:click="mountTableAction('restaurer', '{{ $cle }}')">Restaurer</button>
            <span aria-hidden="true">|</span>
            <button type="button" class="acep-wp-danger" wire:click="mountTableAction('supprimer', '{{ $cle }}')">Supprimer définitivement</button>
        @else
            @if ($editeur)<a href="{{ $editeur }}">Modifier avec l’éditeur</a><span aria-hidden="true">|</span>@endif
            @if ($reglages)<a href="{{ $reglages }}">Réglages</a><span aria-hidden="true">|</span>@endif
            @if ($voir)<a href="{{ $voir }}" target="_blank" rel="noopener">Voir</a><span aria-hidden="true">|</span>@endif
            <button type="button" class="acep-wp-danger" wire:click="mountTableAction('corbeille', '{{ $cle }}')">Corbeille</button>
        @endif
    </div>
</div>
