{{--
  Fiche produit : modèle commun à tous les produits, d'après la fiche Crédit TPE de la maquette officielle v2
  (balisage identique). $p : Produit::pourFiche() (écran Produits du back office). En-tête tiré des champs ; corps :
  $corps (écrit dans l'éditeur visuel ; jetons et blocs remplacés ici, pour que les @push des blocs suivent ; CSS dans $css), sinon le modèle produits/corps.
  Aperçu du brouillon ($apercu) : bandeau et noindex.
--}}
@extends('layouts.site')

@section('titre', $p['titre'])
@section('description', $p['description'])
@section('rubrique', $p['rubrique'])

@php
  [$rubriqueNom, $rubriqueChemin] = \App\Models\Produit::RUBRIQUES[$p['rubrique']];
  $icone = fn (string $valeur) => \App\Models\Produit::iconeHtml($valeur);
  $corps ??= null;
  $css ??= null;
  $apercu ??= false;
@endphp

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
@include('produits.en-tete')

@if (filled($corps))
{!! \App\Models\Produit::htmlAffiche($corps) !!}
@else
@include('produits.corps')
@endif
@endsection
