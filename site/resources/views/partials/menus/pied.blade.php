{{-- Colonne de liens du pied de page (Apparence › Menus, emplacements pied_1 à pied_3) ; $menu : App\Models\Menu. --}}
@php($titre = $menu->titreAffiche())
<nav aria-label="{{ $titre }}"><p class="eyebrow text-mint">{{ $titre }}</p><ul class="mt-3 space-y-2 text-[13px] text-white/85">
@foreach ($menu->liens() as $lien)
@if ($lien['type'] === 'fiches')
@foreach ($site->produits($lien['rubrique']) as $produit)
<li><a href="{{ $produit->url() }}" class="inline-flex items-center gap-2 hover:text-white">{{ $produit->nom_menu ?: $produit->nom }}</a></li>
@endforeach
@else
<li><a href="{{ $lien['url'] }}" class="inline-flex items-center gap-2 hover:text-white" @if ($lien['externe']) target="_blank" rel="noopener" @endif>@if ($lien['icone'])<i class="ico text-mint" data-icon="{{ $lien['icone'] }}"></i>@endif{!! $lien['libelle'] !!}</a></li>
@endif
@endforeach
</ul></nav>
