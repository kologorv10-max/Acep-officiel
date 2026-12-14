@extends('layouts.site')

@section('titre', 'Demande et suivi — ACEP Burkina')
@section('description', 'Demande de crédit, ouverture de compte et suivi de votre dossier.')
@section('rubrique', '')

@php
  // Pastilles du bandeau (style de la page Crédit) : onglets du formulaire (#credit, #compte) et suivi d'un dossier
  $raccourcis = [
      ['#credit', 'argent', 'Demande de crédit'],
      ['#compte', 'epargne', 'Ouverture de compte'],
      ['#suivi', 'suivi', 'Suivre ma demande'],
  ];
@endphp

@section('contenu')
<!-- Bandeau -->
<section class="bg-mint-soft pb-7 pt-6 md:pb-12 md:pt-10">
  <div class="wrap">
    <nav aria-label="Fil d’Ariane" class="text-[13px] text-muted md:text-[15px]"><a href="{{ url('/') }}" class="hover:text-brand hover:underline">Accueil</a> <span aria-hidden="true" class="mx-1">›</span> <span aria-current="page">Demande et suivi</span></nav>
    <div class="mt-4 flex flex-col gap-6 md:mt-7 lg:flex-row lg:items-end lg:justify-between">
      <div>
        <h1 class="max-w-[640px] text-[30px] font-semibold leading-[1.15] tracking-[-.02em] text-ink md:text-[44px]">Votre demande en quelques minutes</h1>
        <span class="vague-titre mt-4 hidden h-3 w-[180px] md:block" aria-hidden="true"></span>
        <p class="mt-4 max-w-[620px] text-[15px] leading-relaxed text-muted md:text-[16px]">Demande de crédit ou ouverture de compte : vous recevez immédiatement un accusé de réception et un conseiller vous recontacte.</p>
      </div>
      <div class="hidden gap-3 md:flex lg:mb-3"><a href="#suivi" class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-brand px-6 text-[16px] font-semibold text-white shadow-[0_8px_20px_rgb(30_83_71/.32)] transition hover:-translate-y-0.5 hover:bg-brand-deep"><i class="ico" data-icon="clipboard-check"></i>Suivre ma demande</a><button type="button" data-callback class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-white px-6 text-[16px] font-semibold text-brand shadow-card transition hover:-translate-y-0.5"><i class="ico" data-icon="phone"></i>Être rappelé</button></div>
    </div>
    <div class="mt-5 flex items-center gap-3 md:mt-7">
      <p class="hidden shrink-0 text-[15px] font-semibold text-ink md:block">Je veux :</p>
      <ul class="no-scrollbar -mr-5 flex gap-2.5 overflow-x-auto pr-5 md:mr-0 md:flex-wrap md:gap-2 md:overflow-visible md:pr-0" aria-label="Dans cette page">
@foreach ($raccourcis as [$ancre, $picto, $libelle])
        <li class="shrink-0"><a href="{{ $ancre }}" class="inline-flex min-h-[38px] items-center gap-2 rounded-full bg-white py-1 pl-1 pr-3.5 text-[14px] font-semibold text-ink shadow-card transition hover:-translate-y-0.5 hover:bg-brand hover:text-white md:pr-3"><img src="{{ asset('images/pictos/'.$picto.'.webp') }}" alt="" class="h-[30px] w-[30px] rounded-full bg-white object-contain p-0.5" loading="lazy">{{ $libelle }}</a></li>
@endforeach
      </ul>
    </div>
  </div>
</section>
@bloc('demande', ['titre' => 'numero'])
@include('partials.bandeau-conseiller')
@endsection
