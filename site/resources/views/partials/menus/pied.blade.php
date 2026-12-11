{{-- Colonne de liens du pied de page (Apparence › Menus, emplacements pied_1 à pied_3) ; $menu : App\Models\Menu.
     Maquette définitive : liste ouverte sur ordinateur, accordéon sur téléphone. --}}
@php($titre = $menu->titreAffiche())
<nav aria-label="{{ $titre }}" data-acc data-open="false" class="pied-col border-b border-white/15 md:border-0">
  <button type="button" class="acc-btn flex w-full items-center justify-between py-4 text-left text-[15px] font-semibold md:hidden" aria-expanded="false">{{ $titre }}<i class="ico acc-chev text-white/60 transition-transform" data-icon="chevron-down"></i></button>
  <p class="hidden text-[12px] font-medium uppercase tracking-[.04em] text-mint md:block">{{ $titre }}</p>
  <div class="acc-panel"><div><ul class="space-y-3 pb-4 text-[15px] text-white/85 md:mt-4 md:pb-0 md:text-[16px]">
@foreach ($menu->liens() as $lien)
@if ($lien['type'] === 'fiches')
@foreach ($site->produits($lien['rubrique']) as $produit)
<li><a href="{{ $produit->url() }}" class="inline-flex items-center gap-2 hover:text-white">{{ $produit->nom_menu ?: $produit->nom }}</a></li>
@endforeach
@else
<li><a href="{{ $lien['url'] }}" class="inline-flex items-center gap-2 hover:text-white" @if ($lien['externe']) target="_blank" rel="noopener" @endif>@if ($lien['icone'])<i class="ico text-mint" data-icon="{{ $lien['icone'] }}"></i>@endif{!! $lien['libelle'] !!}</a></li>
@endif
@endforeach
  </ul></div></div>
</nav>
