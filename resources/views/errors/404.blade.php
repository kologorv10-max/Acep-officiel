{{-- Page introuvable : dans le gabarit du site, avec des pistes (page absente de la maquette). --}}
@extends('layouts.site')

@section('titre', 'Page introuvable — ACEP Burkina')
@section('description', 'Cette page n’existe pas ou plus.')
@section('rubrique', '')

@section('contenu')
<section class="bg-mint-soft py-14 md:py-20"><div class="wrap max-w-[760px] text-center">
  <p class="text-[90px] font-semibold leading-none tracking-[-.04em] text-brand md:text-[130px]">404</p>
  <h1 class="mt-3 text-[28px] font-semibold leading-tight md:text-[38px]">{{ __('Cette page n’existe pas (ou plus)') }}</h1>
  <p class="mx-auto mt-3 max-w-[520px] text-[15px] leading-relaxed text-muted">{{ __('Elle a peut-être changé d’adresse avec le nouveau site. Voici quelques pistes :') }}</p>
  <div class="mt-6 flex flex-col items-center justify-center gap-3 sm:flex-row">
    <a href="{{ url('/') }}" class="group inline-flex min-h-[48px] w-full items-center justify-center gap-2 rounded-full bg-brand px-6 text-[14px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-brand-deep sm:w-auto">{{ __('Retour à l’accueil') }}<i class="ico transition-transform group-hover:translate-x-0.5" data-icon="arrow-right"></i></a>
    <a href="{{ url('/credit') }}" class="inline-flex min-h-[48px] w-full items-center justify-center gap-2 rounded-full bg-white px-6 text-[14px] font-semibold text-brand shadow-card transition hover:-translate-y-0.5 sm:w-auto"><i class="ico " data-icon="coins"></i>{{ __('Nos crédits') }}</a>
    <a href="{{ url('/agences') }}" class="inline-flex min-h-[48px] w-full items-center justify-center gap-2 rounded-full bg-white px-6 text-[14px] font-semibold text-brand shadow-card transition hover:-translate-y-0.5 sm:w-auto"><i class="ico " data-icon="map-pin"></i>{{ __('Nos agences') }}</a>
  </div>
  <p class="mt-6 text-[14px] text-muted">{{ __('Besoin d’aide ? Appelez-nous :') }} <a href="{{ app(\App\Settings\ParametresSite::class)->telephoneLien() }}" class="inline-flex min-h-[44px] items-center font-semibold text-brand underline">{{ app(\App\Settings\ParametresSite::class)->telephone }}</a></p>
</div></section>
@endsection
