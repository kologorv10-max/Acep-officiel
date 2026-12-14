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
<!-- Bandeau (même présentation que les pages Crédit, Épargne et Services ; les catégories en pastilles suivent, dans le bloc de la liste) -->
<section class="bg-mint-soft pb-5 pt-6 md:pb-7 md:pt-10">
  <div class="wrap">
    <nav aria-label="Fil d’Ariane" class="text-[13px] text-muted md:text-[15px]"><a href="{{ url('/') }}" class="hover:text-brand hover:underline">Accueil</a> <span aria-hidden="true" class="mx-1">›</span> <span aria-current="page">Actualités</span></nav>
    <div class="mt-4 flex flex-col gap-6 md:mt-7 lg:flex-row lg:items-end lg:justify-between">
      <div>
        <h1 class="max-w-[640px] text-[30px] font-semibold leading-[1.15] tracking-[-.02em] text-ink md:text-[44px]">La vie d’ACEP Burkina</h1>
        <span class="vague-titre mt-4 hidden h-3 w-[180px] md:block" aria-hidden="true"></span>
        <p class="mt-4 max-w-[640px] text-[15px] leading-relaxed text-muted md:text-[16px]">Communiqués, nouveaux services et actions d’engagement dans nos villes d’intervention.</p>
      </div>
      <div class="hidden gap-3 md:flex lg:mb-3"><a href="#liste" class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-brand px-6 text-[16px] font-semibold text-white shadow-[0_8px_20px_rgb(30_83_71/.32)] transition hover:-translate-y-0.5 hover:bg-brand-deep"><i class="ico" data-icon="list"></i>Toutes les actualités</a><a href="@jeton('whatsapp_lien')" target="_blank" rel="noopener" class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-white px-6 text-[16px] font-semibold text-brand shadow-card transition hover:-translate-y-0.5"><i class="ico" data-icon="message-circle"></i>WhatsApp</a></div>
    </div>
  </div>
</section>
@bloc('actualites-liste', ['titre' => 'numero'])
@include('partials.bandeau-conseiller')
@endsection
