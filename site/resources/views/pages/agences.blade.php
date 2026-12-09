@extends('layouts.site')

@section('titre', 'Agences — ACEP Burkina')
@section('description', 'Carte des '.$site->nombreAgences().' agences ACEP au Burkina Faso, horaires et itinéraires.')
@section('rubrique', 'agences')
@section('leaflet', '1')

@section('contenu')
<section class="relative isolate overflow-hidden bg-brand text-white">
  <img src="{{ asset('images/siege_n-800.webp') }}" alt="" class="absolute inset-0 -z-10 h-full w-full object-cover opacity-35">
  <div class="absolute inset-0 -z-10 bg-gradient-to-r from-brand via-brand/90 to-brand/40"></div>
  <div class="wrap py-8 md:py-12"><nav aria-label="Fil d’Ariane" class="text-[12px] text-white/75"><a href="{{ url('/') }}" class="hover:underline">Accueil</a> <span aria-hidden="true">/</span> <span class="font-medium text-white" aria-current="page">Agences</span></nav>
    <p class="eyebrow mt-5 text-mint">Agences</p>
    <h1 class="mt-2 max-w-[760px] text-[32px] font-semibold leading-[1.08] tracking-[-.02em] md:text-[46px]">@jeton('agences') agences <span class='text-mint'>près de chez vous</span></h1>
    <p class="mt-3 max-w-[620px] text-[15px] leading-relaxed text-white/85 md:text-[17px]">@jeton('horaires_longs').</p>
    
  </div>
</section>
@bloc('carte-agences')
<section class="pb-9"><div class="wrap grid gap-4 md:grid-cols-3"><figure class="overflow-hidden rounded-3xl"><img src="{{ asset('images/siege_n-800.webp') }}" alt="Siège — Koulouba, Ouagadougou" class="aspect-[4/3] w-full object-cover" loading="lazy"><figcaption class="bg-cream px-4 py-2 text-[12px] text-muted">Siège — Koulouba, Ouagadougou</figcaption></figure><figure class="overflow-hidden rounded-3xl"><img src="{{ asset('images/acepbobo3-1550x700-800.webp') }}" alt="Bobo-Dioulasso" class="aspect-[4/3] w-full object-cover" loading="lazy"><figcaption class="bg-cream px-4 py-2 text-[12px] text-muted">Bobo-Dioulasso</figcaption></figure><figure class="overflow-hidden rounded-3xl"><img src="{{ asset('images/dedans_acep-1550x700.webp') }}" alt="Espace d’accueil" class="aspect-[4/3] w-full object-cover" loading="lazy"><figcaption class="bg-cream px-4 py-2 text-[12px] text-muted">Espace d’accueil</figcaption></figure></div>
<p class="wrap mt-3 text-[12px] text-muted">@jeton('agences') agences, du lundi au vendredi de 7h30 à 16h00. Quatre positions sur la carte sont approximatives : appelez l’agence avant de vous déplacer.</p></section>
@endsection
