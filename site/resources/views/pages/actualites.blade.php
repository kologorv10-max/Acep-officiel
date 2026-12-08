{{--
  Actualités (maquette officielle v2), branchée sur l'écran Actualités du back office. Le filtre par catégorie de la
  maquette (boutons en JavaScript) devient des liens ?categorie= : il porte ainsi sur toutes les actualités, pas
  seulement sur la page affichée. La pagination (12 par page) n'apparaît que s'il y a plus d'une page.
  $une (Article|null), $articles (paginateur), $categorie (clé ou null).
--}}
@extends('layouts.site')

@section('titre', 'Actualités — ACEP Burkina')
@section('description', 'Actualités, communiqués et engagements d’ACEP Burkina.')
@section('rubrique', 'actualites')

@php
  $filtres = ['' => 'Toutes'] + \App\Models\Article::CATEGORIES;
@endphp

@section('contenu')
<section class="relative isolate overflow-hidden bg-brand text-white">
  <img src="{{ asset('images/photos-341-scaled-800.webp') }}" alt="" class="absolute inset-0 -z-10 h-full w-full object-cover opacity-35">
  <div class="absolute inset-0 -z-10 bg-gradient-to-r from-brand via-brand/90 to-brand/40"></div>
  <div class="wrap py-8 md:py-12"><nav aria-label="Fil d’Ariane" class="text-[12px] text-white/75"><a href="{{ url('/') }}" class="hover:underline">Accueil</a> <span aria-hidden="true">/</span> <span class="font-medium text-white" aria-current="page">Actualités</span></nav>
    <p class="eyebrow mt-5 text-mint">Actualités &amp; communiqués</p>
    <h1 class="mt-2 max-w-[760px] text-[32px] font-semibold leading-[1.08] tracking-[-.02em] md:text-[46px]">La vie d’ACEP Burkina</h1>
    <p class="mt-3 max-w-[620px] text-[15px] leading-relaxed text-white/85 md:text-[17px]">Communiqués, nouveaux services et actions d’engagement dans nos villes d’intervention.</p>
  </div>
</section>
<section class="py-9">
  <div class="wrap">
@if ($une)
    <a href="{{ $une->url() }}" class="group grid overflow-hidden rounded-[32px] bg-brand text-white lg:grid-cols-2">@if ($une->image)<img src="{{ asset('images/'.$une->image) }}" alt="{{ $une->image_alt }}" class="h-full min-h-[280px] w-full object-cover">@endif<div class="flex flex-col justify-center p-8 md:p-12"><p class="text-[12px] text-mint-soft"><span class="rounded-full bg-mint px-2.5 py-1 font-semibold text-brand-deep">À la une</span> · <time datetime="{{ $une->publie_le->toDateString() }}">{{ $une->dateLongue() }}</time></p><h2 class="mt-4 text-[28px] font-semibold leading-tight md:text-[36px]">{{ $une->titre }}</h2>@if (filled($une->resume))<p class="mt-3 text-[15px] leading-relaxed text-white/85">{{ $une->resume }}</p>@endif<span class="mt-6 inline-flex items-center gap-2 text-[14px] font-semibold text-mint">Lire l’article <i class="ico transition group-hover:translate-x-1" data-icon="arrow-right"></i></span></div></a>
@endif
    <div id="liste" class="{{ $une ? 'mt-8' : '' }} scroll-mt-28">
      <div class="flex flex-wrap items-center justify-between gap-4"><h2 class="text-[24px] font-semibold">Toutes les actualités</h2>
        <nav class="flex flex-wrap gap-2" aria-label="Filtrer par catégorie">@foreach ($filtres as $cle => $libelle)
          @php $actif = ($categorie ?? '') === $cle; @endphp
          <a href="{{ $cle === '' ? url('/actualites') : url('/actualites?categorie='.$cle) }}#liste" @if ($actif) aria-current="page" @endif class="inline-flex min-h-[40px] items-center rounded-full px-4 text-[13px] font-medium {{ $actif ? 'bg-brand text-white' : 'bg-mint-soft text-brand' }}">{{ $libelle }}</a>
        @endforeach</nav></div>
@if ($articles->isEmpty())
      <p class="mt-6 rounded-2xl bg-cream p-6 text-[14px]">Aucune actualité dans cette catégorie.</p>
@else
      <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">@foreach ($articles as $article)
@include('partials.carte-article')
      @endforeach</div>
@endif
@if ($articles->hasPages())
      <nav aria-label="Pagination" class="mt-6 flex flex-wrap justify-center gap-2 text-[13px] font-semibold">
@if (! $articles->onFirstPage())
        <a href="{{ $articles->previousPageUrl() }}#liste" class="grid h-10 place-items-center rounded-full bg-mint-soft px-4 text-brand">Précédentes</a>
@endif
@foreach (range(1, $articles->lastPage()) as $n)
@if ($n === $articles->currentPage())
        <span class="grid h-10 w-10 place-items-center rounded-full bg-brand text-white" aria-current="page">{{ $n }}</span>
@else
        <a href="{{ $articles->url($n) }}#liste" class="grid h-10 w-10 place-items-center rounded-full bg-mint-soft text-brand" aria-label="Page {{ $n }}">{{ $n }}</a>
@endif
@endforeach
@if ($articles->hasMorePages())
        <a href="{{ $articles->nextPageUrl() }}#liste" class="grid h-10 place-items-center rounded-full bg-mint-soft px-4 text-brand">Suivantes</a>
@endif
      </nav>
@endif
    </div>
  </div>
</section>
@endsection
