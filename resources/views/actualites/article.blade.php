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
@include('actualites.en-tete')

<article class="py-8 md:py-10"><div class="wrap max-w-[920px]">
@if ($image = $article->adresseImage())
  <img src="{{ $image }}" alt="{{ $article->texteAlternatif() }}" class="aspect-[16/9] w-full rounded-[28px] object-cover">
@endif
  <div class="texte-riche mt-8">{!! \App\Models\Article::htmlAffiche($html) !!}</div>
  <p class="mt-10"><a href="{{ url('/actualites') }}" class="inline-flex min-h-[48px] items-center gap-2 rounded-full bg-mint-soft px-6 text-[14px] font-semibold text-brand transition hover:bg-mint/40"><i class="ico " data-icon="arrow-left"></i>{{ __('Toutes les actualités') }}</a></p>
</div></article>

@if ($autres->isNotEmpty())
<section class="bg-mint-soft py-8 md:py-16"><div class="wrap">
  <h2 class="text-[24px] font-semibold leading-tight tracking-[-.02em] text-ink md:text-[34px]">{{ __('Autres actualités') }}</h2>
  <div class="mt-6 grid gap-6 md:grid-cols-2 lg:grid-cols-3">@foreach ($autres as $autre)
@include('partials.carte-article', ['article' => $autre])
  @endforeach</div>
</div></section>
@endif
@endsection
