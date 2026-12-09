{{--
  Actualités (maquette officielle v2), branchée sur l'écran Actualités du back office. Le filtre par catégorie de la
  maquette (boutons en JavaScript) devient des liens ?categorie= : il porte ainsi sur toutes les actualités, pas
  seulement sur la page affichée. La pagination (12 par page) n'apparaît que s'il y a plus d'une page.
  Liste : bloc « actualites-liste » (partials/blocs/actualites-liste).
--}}
@extends('layouts.site')

@section('titre', 'Actualités — ACEP Burkina')
@section('description', 'Actualités, communiqués et engagements d’ACEP Burkina.')
@section('rubrique', 'actualites')

@section('contenu')
<section class="relative isolate overflow-hidden bg-brand text-white">
  <img src="{{ asset('images/photos-341-scaled-800.webp') }}" alt="" class="absolute inset-0 -z-10 h-full w-full object-cover opacity-35">
  <div class="absolute inset-0 -z-10 bg-gradient-to-r from-brand via-brand/90 to-brand/40"></div>
  <div class="wrap py-8 md:py-12"><nav aria-label="Fil d’Ariane" class="text-[12px] text-white/75"><a href="{{ url('/') }}" class="hover:underline">Accueil</a> <span aria-hidden="true">/</span> <span class="font-medium text-white" aria-current="page">Actualités</span></nav>
    <p class="eyebrow mt-5 text-mint">Actualités &amp; communiqués</p>
    <h1 class="mt-2 max-w-[760px] text-[32px] font-semibold leading-[1.08] tracking-[-.02em] md:text-[46px]">La vie d’ACEP Burkina</h1>
    <p class="mt-3 max-w-[620px] text-[15px] leading-relaxed text-white/85 md:text-[17px]">Communiqués, nouveaux services et actions d’engagement dans nos villes d’intervention.</p>
  </div>
</section>
@bloc('actualites-liste')
@endsection
