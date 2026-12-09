{{--
  Page construite avec l'éditeur visuel (écran « Pages »), dans le gabarit commun du site. HTML et CSS nettoyés à
  l'enregistrement (App\Support\NettoyageHtml). Repères des blocs reliés aux données remplacés à l'affichage (BlocsDynamiques). Aperçu du brouillon : bandeau et noindex.
--}}
@extends('layouts.site')

@section('titre', $page->titre.' — ACEP Burkina')
@section('description', $page->meta_description ?: $page->titre.' — ACEP Burkina')
@section('rubrique', '')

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
<p class="sticky top-0 z-40 bg-anthracite px-4 py-2 text-center text-[13px] font-semibold text-white" role="status">Aperçu du brouillon — cette version n’est pas en ligne.</p>
@endif
<div class="page-editeur" id="{{ $page->identifiantHtml() }}">{!! \App\Support\BlocsDynamiques::remplacer($html) !!}</div>
@endsection
