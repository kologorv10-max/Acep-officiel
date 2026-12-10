{{-- Carte des agences (Leaflet) avec liste, filtre par ville et « Agence la plus proche » : section complète, données
     des agences publiées (window ACEP, site.js). Pages Accueil et Agences. --}}
@once
@push('head')
  {{-- Fonds de carte (étape 6b) et données structurées des agences pour le référencement local --}}
  <link rel="preconnect" href="https://tile.openstreetmap.org" crossorigin>
  <link rel="preconnect" href="https://server.arcgisonline.com" crossorigin>
  <script type="application/ld+json">{!! \App\Models\Agence::jsonLdReseau($site->agences(), $parametres) !!}</script>
@endpush
@endonce
<section id="agences" class="scroll-mt-20 py-9" data-agences data-item="row"><div class="wrap">
  <div class='flex flex-wrap items-end justify-between gap-4'><div class=" max-w-[760px]"><p class="eyebrow text-brand">{{ __('Nos agences') }}</p><h2 class="mt-2 text-[26px] font-semibold leading-[1.12] tracking-[-.02em] md:text-[36px] text-ink">{{ __(':n agences, :n2 villes', ['n' => $site->nombreAgences(), 'n2' => count($site->villes())]) }}</h2></div><button type='button' data-ag-near class='inline-flex min-h-[48px] items-center gap-2 rounded-full bg-mint px-5 text-[13px] font-semibold text-brand-deep hover:bg-mint-hover'><i class="ico " data-icon="navigation"></i>{{ __('Agence la plus proche') }}</button></div>
  <p data-ag-status class="mt-2 text-[12px] text-muted" aria-live="polite"></p>
  <div data-ag-cities class="mt-4 flex flex-wrap gap-2" role="group" aria-label="{{ __('Filtrer par ville') }}"></div>
  <div class="mt-5 grid gap-5 lg:grid-cols-[360px_1fr]">
    <div data-ag-list class="max-h-[460px] space-y-2 overflow-y-auto pr-1"></div>
    <div class="relative h-[460px] overflow-hidden rounded-[28px] bg-mint-soft"><div data-ag-map class="h-full w-full" role="region" aria-label="{{ __('Carte des agences') }}"></div><div data-ag-card class="absolute bottom-4 left-4 z-[500] w-[300px] max-w-[calc(100%-32px)] rounded-3xl bg-white p-5 shadow-pop"></div></div>
  </div></div></section>
