{{-- Recrutements : page absente de la maquette (offres et candidature figuraient dans « Qui sommes-nous »), composée
     de ses blocs « Offres d'emploi » et « Postuler en ligne », au style de la page Crédit (bandeau vert d'eau, pastilles,
     titres numérotés). Offres gérées au back office (Recrutement › Offres d'emploi). --}}
@extends('layouts.site')

@section('titre', 'Recrutements — ACEP Burkina')
@section('description', 'Offres d’emploi et candidature spontanée chez ACEP Burkina : rejoignez une équipe engagée aux côtés des entrepreneurs du Burkina Faso.')
@section('rubrique', 'apropos')

@php
  // Pastilles du bandeau : sections de la page, puis la présentation d'ACEP
  $raccourcis = [
      ['#carrieres', 'contrat', 'Nos offres'],
      ['#postuler', 'courrier', 'Postuler en ligne'],
      ['/qui-sommes-nous', 'partenariat', 'Qui sommes-nous'],
  ];
@endphp

@section('contenu')
<!-- Bandeau -->
<section class="bg-mint-soft pb-7 pt-6 md:pb-12 md:pt-10">
  <div class="wrap">
    <nav aria-label="Fil d’Ariane" class="text-[13px] text-muted md:text-[15px]"><a href="{{ url('/') }}" class="hover:text-brand hover:underline">Accueil</a> <span aria-hidden="true" class="mx-1">›</span> <span aria-current="page">Recrutements</span></nav>
    <div class="mt-4 flex flex-col gap-6 md:mt-7 lg:flex-row lg:items-end lg:justify-between">
      <div>
        <h1 class="max-w-[640px] text-[30px] font-semibold leading-[1.15] tracking-[-.02em] text-ink md:text-[44px]">Construisez votre carrière avec ACEP</h1>
        <span class="vague-titre mt-4 hidden h-3 w-[180px] md:block" aria-hidden="true"></span>
        <p class="mt-4 max-w-[620px] text-[15px] leading-relaxed text-muted md:text-[16px]">Rejoignez une équipe engagée aux côtés des entrepreneurs du Burkina Faso, avec des formations certifiantes et une formation continue.</p>
      </div>
      <div class="hidden gap-3 md:flex lg:mb-3"><a href="#postuler" class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-brand px-6 text-[16px] font-semibold text-white shadow-[0_8px_20px_rgb(30_83_71/.32)] transition hover:-translate-y-0.5 hover:bg-brand-deep"><i class="ico" data-icon="send"></i>Postuler en ligne</a><a href="#carrieres" class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-white px-6 text-[16px] font-semibold text-brand shadow-card transition hover:-translate-y-0.5"><i class="ico" data-icon="briefcase"></i>Voir les offres</a></div>
    </div>
    <div class="mt-5 flex items-center gap-3 md:mt-7">
      <p class="hidden shrink-0 text-[15px] font-semibold text-ink md:block">Aller à :</p>
      <ul class="no-scrollbar -mr-5 flex gap-2.5 overflow-x-auto pr-5 md:mr-0 md:flex-wrap md:gap-2 md:overflow-visible md:pr-0" aria-label="Dans cette page">
@foreach ($raccourcis as [$lien, $picto, $libelle])
        <li class="shrink-0"><a href="{{ str_starts_with($lien, '#') ? $lien : url($lien) }}" class="inline-flex min-h-[38px] items-center gap-2 rounded-full bg-white py-1 pl-1 pr-3.5 text-[14px] font-semibold text-ink shadow-card transition hover:-translate-y-0.5 hover:bg-brand hover:text-white md:pr-3"><img src="{{ asset('images/pictos/'.$picto.'.webp') }}" alt="" class="h-[30px] w-[30px] rounded-full bg-white object-contain p-0.5" loading="lazy">{{ $libelle }}</a></li>
@endforeach
      </ul>
    </div>
  </div>
</section>
@bloc('offres', ['numero' => '1'])
@bloc('formulaire-candidature', ['numero' => '2'])
@endsection
