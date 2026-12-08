@extends('layouts.site')

@section('titre', 'Agences — ACEP Burkina')
@section('description', 'Carte des {{ $site->nombreAgences() }} agences ACEP au Burkina Faso, horaires et itinéraires.')
@section('rubrique', 'agences')
@section('leaflet', '1')

@section('contenu')
<section class="relative isolate overflow-hidden bg-brand text-white">
  <img src="{{ asset('images/siege_n-800.webp') }}" alt="" class="absolute inset-0 -z-10 h-full w-full object-cover opacity-35">
  <div class="absolute inset-0 -z-10 bg-gradient-to-r from-brand via-brand/90 to-brand/40"></div>
  <div class="wrap py-8 md:py-12"><nav aria-label="Fil d’Ariane" class="text-[12px] text-white/75"><a href="{{ url('/') }}" class="hover:underline">Accueil</a> <span aria-hidden="true">/</span> <span class="font-medium text-white" aria-current="page">Agences</span></nav>
    <p class="eyebrow mt-5 text-mint">Agences</p>
    <h1 class="mt-2 max-w-[760px] text-[32px] font-semibold leading-[1.08] tracking-[-.02em] md:text-[46px]">{{ $site->nombreAgences() }} agences <span class='text-mint'>près de chez vous</span></h1>
    <p class="mt-3 max-w-[620px] text-[15px] leading-relaxed text-white/85 md:text-[17px]">{{ $parametres->horairesLongs() }}.</p>
    
  </div>
</section>
<section id="agences" class="scroll-mt-20 py-9" data-agences data-item="row"><div class="wrap">
  <div class='flex flex-wrap items-end justify-between gap-4'><div class=" max-w-[760px]"><p class="eyebrow text-brand">Nos agences</p><h2 class="mt-2 text-[26px] font-semibold leading-[1.12] tracking-[-.02em] md:text-[36px] text-ink">{{ $site->nombreAgences() }} agences, {{ count($site->villes()) }} villes</h2></div><button type='button' data-ag-near class='inline-flex min-h-[48px] items-center gap-2 rounded-full bg-mint px-5 text-[13px] font-semibold text-brand-deep hover:bg-mint-hover'><i class="ico " data-icon="navigation"></i>Agence la plus proche</button></div>
  <p data-ag-status class="mt-2 text-[12px] text-muted" aria-live="polite"></p>
  <div data-ag-cities class="mt-4 flex flex-wrap gap-2" role="group" aria-label="Filtrer par ville"></div>
  <div class="mt-5 grid gap-5 lg:grid-cols-[360px_1fr]">
    <div data-ag-list class="max-h-[460px] space-y-2 overflow-y-auto pr-1"></div>
    <div class="relative h-[460px] overflow-hidden rounded-[28px] bg-mint-soft"><div data-ag-map class="h-full w-full" role="region" aria-label="Carte des agences"></div><div data-ag-card class="absolute bottom-4 left-4 z-[500] w-[300px] max-w-[calc(100%-32px)] rounded-3xl bg-white p-5 shadow-pop"></div></div>
  </div></div></section>
<section class="pb-9"><div class="wrap grid gap-4 md:grid-cols-3"><figure class="overflow-hidden rounded-3xl"><img src="{{ asset('images/siege_n-800.webp') }}" alt="Siège — Koulouba, Ouagadougou" class="aspect-[4/3] w-full object-cover" loading="lazy"><figcaption class="bg-cream px-4 py-2 text-[12px] text-muted">Siège — Koulouba, Ouagadougou</figcaption></figure><figure class="overflow-hidden rounded-3xl"><img src="{{ asset('images/acepbobo3-1550x700-800.webp') }}" alt="Bobo-Dioulasso" class="aspect-[4/3] w-full object-cover" loading="lazy"><figcaption class="bg-cream px-4 py-2 text-[12px] text-muted">Bobo-Dioulasso</figcaption></figure><figure class="overflow-hidden rounded-3xl"><img src="{{ asset('images/dedans_acep-1550x700.webp') }}" alt="Espace d’accueil" class="aspect-[4/3] w-full object-cover" loading="lazy"><figcaption class="bg-cream px-4 py-2 text-[12px] text-muted">Espace d’accueil</figcaption></figure></div>
<p class="wrap mt-3 text-[12px] text-muted">{{ $site->nombreAgences() }} agences, du lundi au vendredi de 7h30 à 16h00. Quatre positions sur la carte sont approximatives : appelez l’agence avant de vous déplacer.</p></section>
@endsection
