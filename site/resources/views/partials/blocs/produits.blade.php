{{-- Bloc « Produits et services » de l'éditeur : cartes des fiches publiées ($options['rubrique'] : '' = toutes). --}}
@php($produits = $site->produits($options['rubrique'] !== '' ? $options['rubrique'] : null))
@if ($produits->isNotEmpty())
<ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">@foreach ($produits as $produit)
  <li class="group flex flex-col rounded-3xl bg-white p-6 shadow-card transition hover:-translate-y-1 hover:shadow-pop"><span class="grid h-12 w-12 place-items-center rounded-2xl bg-brand text-[22px] text-white"><i class="ico" data-icon="{{ $produit->icone ?: 'briefcase' }}"></i></span><h3 class="mt-4 text-[18px] font-semibold leading-snug"><a href="{{ $produit->url() }}" class="hover:text-brand">{{ $produit->nom_menu ?: $produit->nom }}</a></h3>@if (filled($produit->accroche_menu))<p class="mt-1 text-[14px] text-muted">{{ $produit->accroche_menu }}</p>@endif<a href="{{ $produit->url() }}" class="mt-auto inline-flex items-center gap-1.5 pt-4 text-[14px] font-semibold text-brand" aria-label="{{ __('Découvrir : :n', ['n' => $produit->nom_menu ?: $produit->nom]) }}">{{ __('Découvrir') }}<i class="ico transition-transform group-hover:translate-x-0.5" data-icon="arrow-right"></i></a></li>
@endforeach</ul>
@endif
