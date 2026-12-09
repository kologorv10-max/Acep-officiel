{{-- Cellule « Titre » de la liste des pages, comme WordPress : nom (lien vers l'éditeur), état (« — Brouillon »),
     puis, au survol de la ligne, « Modifier avec l'éditeur | Réglages | Voir | Corbeille » (dans la corbeille :
     « Restaurer | Supprimer définitivement »). Les mêmes actions restent dans le menu ⋮ (clavier, lecteurs d'écran). --}}
@php($cle = (string) $page->getKey())
<div class="acep-wp-titre">
    @if ($editeur)<a class="acep-wp-nom" href="{{ $editeur }}">{{ $page->titre }}</a>@else<span class="acep-wp-nom">{{ $page->titre }}</span>@endif
    @if ($mention)<span class="acep-wp-mention">— {{ $mention }}</span>@endif
    <div class="acep-wp-actions">
        @if ($page->trashed())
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
