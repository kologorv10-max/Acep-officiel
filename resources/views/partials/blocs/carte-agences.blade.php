{{-- Carte des agences (Leaflet) : section complète, données des agences publiées (window ACEP, site.js).
     Présentation « liste » (page Agences) : villes en pastilles, liste filtrable et carte, « Agence la plus proche ».
     Présentation « villes » (accueil, maquette définitive) : panneau vert (recherche, villes en accordéon), carte à droite,
     puis la fiche d'une agence par ville (siège d'abord) : photo, point de repère, horaires, téléphone, Itinéraire / Appeler. --}}
@once
@push('head')
  {{-- Fonds de carte (étape 6b) et données structurées des agences pour le référencement local --}}
  <link rel="dns-prefetch" href="https://tile.openstreetmap.org">
  <link rel="dns-prefetch" href="https://server.arcgisonline.com">
  <script type="application/ld+json">{!! \App\Models\Agence::jsonLdReseau($site->agences(), $parametres) !!}</script>
@endpush
@endonce
@if (($options['presentation'] ?? 'liste') === 'villes')
@php
  [$agenceOuverte, $statutAgence] = \App\Support\StatutAgence::maintenant($parametres);
  $fiches = $site->agences()->sortByDesc('est_siege')->unique('ville')->take(3);
@endphp
<section id="agences" class="scroll-mt-20 py-9 md:py-[72px]" data-agences data-item="ville"><div class="wrap">
  <div class="grid overflow-hidden rounded-[32px] shadow-card lg:grid-cols-[minmax(0,560px)_1fr]">
    <div class="bg-brand p-6 text-white md:p-12 lg:px-14 lg:py-14">
      <p class="eyebrow text-mint">{{ __('Nos agences') }}</p>
      <h2 class="mt-3 text-[28px] font-semibold leading-[1.12] tracking-[-.02em] md:text-[40px]">{{ __('Toujours une agence ACEP près de chez vous') }}</h2>
      <label class="relative mt-7 block"><span class="sr-only">{{ __('Votre ville ou quartier') }}</span><i class="ico pointer-events-none absolute left-5 top-1/2 -translate-y-1/2 text-[18px] text-white/80" data-icon="search"></i><input data-ag-search type="search" placeholder="{{ __('Votre ville ou quartier') }}" class="h-[52px] w-full rounded-2xl border border-white/25 bg-white/10 pl-12 pr-4 text-[15px] text-white placeholder:text-white/75 focus:outline-none focus-visible:ring-2 focus-visible:ring-mint"></label>
      <p data-ag-status class="mt-2 min-h-[1em] text-[12px] text-white/80" aria-live="polite"></p>
      {{-- Liste des villes limitée en hauteur (défilement interne) : sinon le panneau, et la carte à côté, s'allongent avec le réseau --}}
      <div data-ag-list class="mt-2 max-h-[340px] overflow-y-auto overscroll-contain border-t border-white/15 pr-2 [scrollbar-color:rgb(255_255_255/.45)_transparent] [scrollbar-width:thin] md:max-h-[330px]"></div>
      <button type="button" data-ag-near class="mt-7 inline-flex min-h-[48px] items-center gap-2 rounded-full bg-mint px-5 text-[14px] font-semibold text-brand-deep transition hover:bg-mint-hover"><i class="ico" data-icon="route"></i>{{ __('Trouver l’agence la plus proche') }}</button>
    </div>
    <div class="relative min-h-[360px] bg-mint-soft lg:min-h-0"><div data-ag-map class="absolute inset-0" role="region" aria-label="{{ __('Carte des agences') }}"></div></div>
  </div>
  <ul class="mt-6 grid gap-5 md:grid-cols-3">@foreach ($fiches as $agence)<li class="{{ $loop->first ? '' : 'hidden md:block' }} rounded-[26px] bg-white p-1.5 shadow-card">
    @php $photoAgence = $agence->photo(); @endphp
    {{-- Photo de l'agence (Contenus › Agences) ; sans photo, la fiche s'affiche sans image et le statut passe au-dessus du nom --}}
    <div class="relative{{ $photoAgence ? '' : ' px-3.5 pt-3' }}">@if ($photoAgence)<img src="{{ $photoAgence }}" alt="{{ __('Agence :nom', ['nom' => $agence->nomCourt()]) }}" class="aspect-[2/1] w-full rounded-[22px] object-cover" loading="lazy">@endif{{-- --}}@if ($statutAgence)<span class="{{ $photoAgence ? 'absolute left-3 top-3 shadow-card bg-white' : 'bg-mint-soft' }} inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[12px] font-medium text-ink"><span class="h-2 w-2 rounded-full {{ $agenceOuverte ? 'bg-mint' : 'bg-gris' }}"></span>{{ $statutAgence }}</span>@endif</div>
    <div class="px-3.5 pb-4 pt-4">
      <h3 class="text-[20px] font-semibold leading-tight text-ink md:text-[22px]">{{ __('Agence :nom', ['nom' => $agence->nomCourt()]) }}@if ($agence->est_siege) {{ __('(siège)') }}@endif</h3>
      <div class="mt-3 flex items-center gap-3 rounded-2xl bg-[#F3F6F5] p-3"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-white"><img src="{{ asset('images/pictos/agence.webp') }}" alt="" class="h-8 w-8" loading="lazy"></span><span><span class="block text-[12px] text-muted">{{ __('Point de repère') }}</span><span class="block text-[14px] font-semibold leading-snug text-brand-deep">{{ $agence->quartier }}</span></span></div>
      <p class="mt-3 flex items-center gap-2.5 text-[14px] text-ink"><i class="ico text-[16px] text-muted" data-icon="clock"></i>{{ $parametres->horairesCourts() }}</p>
      <p class="mt-1.5 flex items-center gap-2.5 text-[14px] text-ink"><i class="ico text-[16px] text-muted" data-icon="phone"></i>{{ $agence->telephone ?: $parametres->telephone }}</p>
      <p class="mt-4 flex flex-wrap gap-2"><a href="https://www.google.com/maps/dir/?api=1&amp;destination={{ $agence->lat }},{{ $agence->lng }}" target="_blank" rel="noopener" aria-label="{{ __('Itinéraire vers l’agence :nom', ['nom' => $agence->nomCourt()]) }}" class="inline-flex min-h-[42px] items-center gap-2 rounded-full bg-mint-soft px-4 text-[14px] font-semibold text-brand shadow-card transition hover:bg-mint/40"><i class="ico" data-icon="route"></i>{{ __('Itinéraire') }}</a><a href="tel:{{ preg_replace('/\s+/', '', $agence->telephone ?: $parametres->telephone) }}" class="inline-flex min-h-[42px] items-center gap-2 rounded-full bg-white px-4 text-[14px] font-semibold text-brand shadow-card transition hover:bg-mint-soft"><i class="ico" data-icon="phone"></i>{{ __('Appeler') }}</a></p>
    </div></li>@endforeach</ul>
  <p class="mt-5 text-center md:hidden"><a href="{{ url('/agences') }}" class="inline-flex min-h-[48px] items-center gap-2 rounded-full bg-brand px-6 text-[14px] font-semibold text-white"><i class="ico" data-icon="map-pin"></i>{{ __('Trouver une agence') }}</a></p>
</div></section>
@else
@php $numero = ($options['titre'] ?? 'surtitre') === 'numero'; @endphp
<section id="agences" class="scroll-mt-20 {{ $numero ? 'py-8 md:py-16' : 'py-9' }}" data-agences data-item="row"><div class="wrap">
@if ($numero)
  <div class="flex flex-wrap items-center justify-between gap-4"><h2 class="flex items-center gap-3 text-[24px] font-semibold leading-tight tracking-[-.02em] text-ink md:gap-4 md:text-[34px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white md:h-11 md:w-11 md:text-[20px]">1</span>{{ __('Trouvez votre agence') }}</h2><button type='button' data-ag-near class='inline-flex min-h-[48px] items-center gap-2 rounded-full bg-mint px-5 text-[13px] font-semibold text-brand-deep hover:bg-mint-hover'><i class="ico " data-icon="navigation"></i>{{ __('Agence la plus proche') }}</button></div>
  <p data-ag-status class="mt-2 text-[12px] text-muted" aria-live="polite"></p>
@else
  <div class='flex flex-wrap items-end justify-between gap-4'><div class=" max-w-[760px]"><p class="eyebrow text-brand">{{ __('Nos agences') }}</p><h2 class="mt-2 text-[26px] font-semibold leading-[1.12] tracking-[-.02em] md:text-[36px] text-ink">{{ __(':n agences, :n2 villes', ['n' => $site->nombreAgences(), 'n2' => count($site->villes())]) }}</h2></div><button type='button' data-ag-near class='inline-flex min-h-[48px] items-center gap-2 rounded-full bg-mint px-5 text-[13px] font-semibold text-brand-deep hover:bg-mint-hover'><i class="ico " data-icon="navigation"></i>{{ __('Agence la plus proche') }}</button></div>
  <p data-ag-status class="mt-2 text-[12px] text-muted" aria-live="polite"></p>
  <div data-ag-cities class="mt-4 flex flex-wrap gap-2" role="group" aria-label="{{ __('Filtrer par ville') }}"></div>
@endif
  <div class="mt-5 grid gap-5 lg:grid-cols-[360px_1fr]">
    <div data-ag-list class="max-h-[460px] space-y-2 overflow-y-auto pr-1"></div>
    <div class="relative h-[460px] overflow-hidden rounded-[28px] bg-mint-soft"><div data-ag-map class="h-full w-full" role="region" aria-label="{{ __('Carte des agences') }}"></div></div>
  </div></div></section>
@endif
