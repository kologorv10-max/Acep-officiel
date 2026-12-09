{{--
  Article d'actualité : page absente de la maquette, dessinée avec ses éléments (en-tête crème des fiches produits,
  cartes de la page Actualités). Texte écrit dans l'éditeur visuel ($html : version en ligne ou brouillon en aperçu,
  nettoyé à l'enregistrement ; jetons et blocs de données remplacés ici ; styles .texte-riche, app.css ; CSS de
  l'éditeur dans $css). Image mise en avant : médiathèque (ancien fichier de public/images en secours).
--}}
@extends('layouts.site')

@section('titre', $article->titre.' — ACEP Burkina')
@section('description', $article->resume ?: $article->chapo ?: 'Actualité d’ACEP Burkina.')
@section('rubrique', 'actualites')

@push('head')
@if ($apercu)
  <meta name="robots" content="noindex, nofollow">
@endif
@if (filled($css))
  <style>{!! $css !!}</style>
@endif
@endpush

@section('contenu')
@if ($apercu)
<p class="sticky top-0 z-40 bg-anthracite px-4 py-2 text-center text-[13px] font-semibold text-white" role="status">{{ __('Aperçu du brouillon — cette version n’est pas en ligne.') }}</p>
@endif
<section class="bg-cream"><div class="wrap max-w-[920px] py-7 md:py-10">
  <nav aria-label="{{ __('Fil d’Ariane') }}" class="text-[12px] text-muted"><a href="{{ url('/') }}" class="hover:underline">{{ __('Accueil') }}</a> <span aria-hidden="true">/</span> <a href="{{ url('/actualites') }}" class="hover:underline">{{ __('Actualités') }}</a> <span aria-hidden="true">/</span> <span class="font-medium text-ink" aria-current="page">{{ $article->titre }}</span></nav>
  <p class="mt-6 flex flex-wrap items-center gap-2 text-[12px] text-muted"><a href="{{ url('/actualites?categorie='.$article->categorie) }}#liste" class="rounded-full bg-mint-soft px-2.5 py-1 font-medium text-brand hover:bg-mint/40">{{ $article->libelleCategorie() }}</a>@if ($article->publie_le)<time datetime="{{ $article->publie_le->toDateString() }}">{{ $article->dateLongue() }}</time>@endif</p>
  <h1 class="mt-3 text-[30px] font-semibold leading-[1.1] tracking-[-.02em] md:text-[42px]">{{ $article->titre }}</h1>
@if (filled($article->chapo))
  <p class="mt-4 text-[17px] leading-relaxed text-muted md:text-[19px]">{{ $article->chapo }}</p>
@endif
</div></section>

<article class="py-8 md:py-10"><div class="wrap max-w-[920px]">
@if ($image = $article->adresseImage())
  <img src="{{ $image }}" alt="{{ $article->texteAlternatif() }}" class="aspect-[16/9] w-full rounded-[28px] object-cover">
@endif
  <div class="texte-riche mt-8">{!! \App\Models\Article::htmlAffiche($html) !!}</div>
  <p class="mt-10"><a href="{{ url('/actualites') }}" class="inline-flex min-h-[48px] items-center gap-2 rounded-full bg-mint-soft px-6 text-[14px] font-semibold text-brand transition hover:bg-mint/40"><i class="ico " data-icon="arrow-left"></i>{{ __('Toutes les actualités') }}</a></p>
</div></article>

@if ($autres->isNotEmpty())
<section class="bg-cream py-10"><div class="wrap">
  <h2 class="text-[24px] font-semibold">{{ __('Autres actualités') }}</h2>
  <div class="mt-6 grid gap-6 md:grid-cols-2 lg:grid-cols-3">@foreach ($autres as $autre)
@include('partials.carte-article', ['article' => $autre])
  @endforeach</div>
</div></section>
@endif
@endsection
