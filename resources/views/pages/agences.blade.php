@extends('layouts.site')

@section('titre', 'Agences — ACEP Burkina')
@section('description', 'Carte des '.$site->nombreAgences().' agences ACEP au Burkina Faso, horaires et itinéraires.')
@section('rubrique', 'agences')
@section('leaflet', '1')

@php
  // Même présentation que les pages Crédit, Épargne et Services (maquette définitive).
  // [photo, cadrage (classe complète), pictogramme, titre, légende]
  $agencesImages = [
    ['images/siege_n-800.webp', 'object-[50%_40%]', 'agence', 'Le siège', 'Zaca, Ouagadougou'],
    ['images/photos/equipe-agence-interieur.webp', 'object-[30%_50%]', 'boutique', 'Nos équipes', 'Dans chacune de nos agences'],
    ['images/photos/agence-interieur.webp', 'object-[50%_40%]', 'assistant', 'Espace d’accueil', 'Un conseiller vous reçoit'],
  ];
@endphp

@section('contenu')
<!-- Bandeau -->
<section class="bg-mint-soft pb-7 pt-6 md:pb-12 md:pt-10">
  <div class="wrap">
    <nav aria-label="Fil d’Ariane" class="text-[13px] text-muted md:text-[15px]"><a href="{{ url('/') }}" class="hover:text-brand hover:underline">Accueil</a> <span aria-hidden="true" class="mx-1">›</span> <span aria-current="page">Agences</span></nav>
    <div class="mt-4 flex flex-col gap-6 md:mt-7 lg:flex-row lg:items-end lg:justify-between">
      <div>
        <h1 class="max-w-[640px] text-[30px] font-semibold leading-[1.15] tracking-[-.02em] text-ink md:text-[44px]">@jeton('agences') agences près de chez vous</h1>
        <span class="vague-titre mt-4 hidden h-3 w-[180px] md:block" aria-hidden="true"></span>
        <p class="mt-4 text-[15px] text-muted md:text-[16px]">@jeton('horaires_longs').</p>
      </div>
      <div class="hidden gap-3 md:flex lg:mb-3"><button type="button" data-ag-proche class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-brand px-6 text-[16px] font-semibold text-white shadow-[0_8px_20px_rgb(30_83_71/.32)] transition hover:-translate-y-0.5 hover:bg-brand-deep"><i class="ico" data-icon="route"></i>Agence la plus proche</button><a href="@jeton('telephone_lien')" class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-white px-6 text-[16px] font-semibold text-brand shadow-card transition hover:-translate-y-0.5"><i class="ico" data-icon="phone"></i>Appeler</a></div>
    </div>
    <div class="mt-5 flex items-center gap-3 md:mt-7">
      <p class="hidden shrink-0 text-[15px] font-semibold text-ink md:block">Ma ville :</p>
      <div data-ag-villes-bandeau data-picto="{{ asset('images/pictos/agence.webp') }}" class="no-scrollbar -mr-5 flex min-h-[38px] gap-2.5 overflow-x-auto pr-5 md:mr-0 md:flex-wrap md:gap-2 md:overflow-visible md:pr-0" role="group" aria-label="Ma ville"></div>
    </div>
  </div>
</section>

<!-- 1. Trouvez votre agence -->
@bloc('carte-agences', ['titre' => 'numero'])

<!-- 2. Nos agences en images -->
<section id="photos" class="scroll-mt-24 bg-mint-soft py-8 md:py-16">
  <div class="wrap">
    <h2 class="flex items-center gap-3 text-[24px] font-semibold leading-tight tracking-[-.02em] text-ink md:gap-4 md:text-[34px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white md:h-11 md:w-11 md:text-[20px]">2</span>Nos agences en images</h2>
    <ul class="mt-5 grid gap-4 md:mt-9 md:grid-cols-3 md:gap-6">
      @foreach ($agencesImages as [$photo, $cadrage, $picto, $titre, $legende])
        <li class="group rounded-[22px] bg-white p-1.5 shadow-card transition hover:-translate-y-1 hover:shadow-pop">
          <span class="relative block"><span class="block overflow-hidden rounded-[18px]"><img src="{{ asset($photo) }}" alt="{{ $titre }} — {{ $legende }}" class="aspect-[37/22] w-full object-cover {{ $cadrage }} transition duration-500 ease-out group-hover:scale-[1.05]" loading="lazy"></span><span class="absolute -bottom-8 left-3 grid h-[70px] w-[70px] place-items-center rounded-full bg-white shadow-card"><img src="{{ asset('images/pictos/'.$picto.'.webp') }}" alt="" class="h-11 w-11" loading="lazy"></span></span>
          <span class="block px-4 pb-5 pt-11"><span class="block text-[20px] font-semibold leading-tight text-ink md:text-[22px]">{{ $titre }}</span><span class="mt-2 flex items-center gap-2 text-[14px] text-ink"><i class="ico text-[15px] text-brand" data-icon="check"></i>{{ $legende }}</span></span>
        </li>
      @endforeach
    </ul>
    <p class="mt-5 text-[13px] text-muted">@jeton('agences') agences, ouvertes @jeton('horaires_phrase'). La position de l’agence de Koupéla sur la carte est approximative : appelez-la avant de vous déplacer.</p>
  </div>
</section>

<!-- 3. Un conseiller vous rappelle -->
@include('partials.bandeau-conseiller')
@endsection
