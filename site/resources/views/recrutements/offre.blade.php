{{--
  Offre d'emploi détaillée (/recrutements/{slug}) : page absente de la maquette, dessinée avec ses éléments (en-tête
  crème des fiches, étiquettes de l'accordéon des offres, formulaire « Postuler en ligne »). Seulement pour une offre
  qui a une description ; une offre close reste consultable, sans formulaire.
--}}
@extends('layouts.site')

@section('titre', $offre->titre.' — Recrutements ACEP Burkina')
@section('description', 'Offre d’emploi ACEP Burkina : '.$offre->titre.'.')
@section('rubrique', 'apropos')

@section('contenu')
<section class="bg-cream"><div class="wrap max-w-[920px] py-7 md:py-10">
  <nav aria-label="{{ __('Fil d’Ariane') }}" class="text-[12px] text-muted"><a href="{{ url('/') }}" class="hover:underline">{{ __('Accueil') }}</a> <span aria-hidden="true">/</span> <a href="{{ url('/recrutements') }}" class="hover:underline">{{ __('Recrutements') }}</a> <span aria-hidden="true">/</span> <span class="font-medium text-ink" aria-current="page">{{ $offre->titre }}</span></nav>
  <p class="mt-6 text-[11px] font-semibold uppercase tracking-[.14em] text-brand">{{ $offre->postes() }}</p>
  <h1 class="mt-2 text-[30px] font-semibold leading-[1.1] tracking-[-.02em] md:text-[42px]">{{ $offre->titre }}</h1>
  <p class="mt-4 flex flex-wrap gap-2 text-[12px] text-muted">@if (filled($offre->lieu))<span class="rounded-full bg-white px-3 py-1"><i class="ico " data-icon="map-pin"></i> {{ $offre->lieu }}</span>@endif{{-- --}}@if ($offre->libelleContrat())<span class="rounded-full bg-white px-3 py-1"><i class="ico " data-icon="briefcase"></i> {{ $offre->libelleContrat() }}</span>@endif{{-- --}}@if ($offre->date_limite)<span class="rounded-full bg-white px-3 py-1"><i class="ico " data-icon="calendar"></i> {{ __('Date limite : :n', ['n' => \App\Models\OffreEmploi::dateLongue($offre->date_limite)]) }}</span>@endif{{-- --}}@unless ($offre->estOuverte())<span class="rounded-full bg-white px-3 py-1 font-semibold">{{ __('Clôturé') }}</span>@endunless</p>
</div></section>

<article class="py-8 md:py-10"><div class="wrap max-w-[920px]">
@if (filled($offre->profil))
  <p class="text-[16px]"><strong>{{ __('Profil :') }}</strong> <span class="text-muted">{{ $offre->profil }}</span></p>
@endif
  <div class="texte-riche mt-6">{!! $offre->descriptionSure() !!}</div>
@unless ($offre->estOuverte())
  <p class="mt-8 rounded-2xl bg-cream p-6 text-[14px]">{{ __('Ce recrutement est clôturé. Vous pouvez nous adresser une') }} <a href="{{ url('/recrutements#postuler') }}" class="font-semibold text-brand underline">{{ __('candidature spontanée') }}</a>.</p>
@endunless
  <p class="mt-8"><a href="{{ url('/recrutements') }}" class="inline-flex min-h-[48px] items-center gap-2 rounded-full bg-mint-soft px-6 text-[14px] font-semibold text-brand transition hover:bg-mint/40"><i class="ico " data-icon="arrow-left"></i>{{ __('Toutes les offres') }}</a></p>
</div></article>

@if ($offre->estOuverte())
@include('partials.sections.postuler', ['offreChoisie' => $offre->slug])
@endif
@endsection
