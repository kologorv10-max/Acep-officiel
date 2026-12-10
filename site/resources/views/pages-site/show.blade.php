{{--
  Page construite avec l'éditeur visuel (écran « Pages »), dans le gabarit commun du site. HTML et CSS nettoyés à
  l'enregistrement (App\Support\NettoyageHtml). À l'affichage : jetons ({telephone}…) remplacés par les valeurs des
  Réglages (Jetons), puis repères des blocs de données par leur contenu à jour (BlocsDynamiques). Page reprise du code
  (PagesRemplacables) : rubrique du menu d'origine. Aperçu du brouillon : bandeau et noindex.
--}}
@extends('layouts.site')

@section('titre', str_contains($page->titre, 'ACEP Burkina') ? $page->titre : $page->titre.' — ACEP Burkina')
@section('description', $page->meta_description ?: $page->titre.' — ACEP Burkina')
@section('rubrique', \App\Support\PagesRemplacables::existe($page->slug) ? \App\Support\PagesRemplacables::rubrique($page->slug) : '')
@if (\App\Support\BlocsDynamiques::aBesoinDeLeaflet($html))
@section('leaflet', '1')
@endif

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
<div class="page-editeur" id="{{ $page->identifiantHtml() }}"@if (\App\Support\Langues::contenuNonTraduit()) lang="fr"@endif>{!! \App\Support\BlocsDynamiques::remplacer(\App\Support\Jetons::remplacer(\App\Support\Langues::liensDansLaLangue($html))) !!}</div>
@endsection
