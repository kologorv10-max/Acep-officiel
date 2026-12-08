{{-- Recrutements : page absente de la maquette (offres et candidature figuraient dans « Qui sommes-nous »), composée
     de ses blocs « Offres d'emploi » et « Postuler en ligne ». Offres gérées au back office à l'étape 3. --}}
@extends('layouts.site')

@section('titre', 'Recrutements — ACEP Burkina')
@section('description', 'Offres d’emploi et candidature spontanée chez ACEP Burkina : rejoignez une équipe engagée aux côtés des entrepreneurs du Burkina Faso.')
@section('rubrique', 'apropos')

@section('contenu')
@include('partials.bandeau', ['image' => 'dedans_acep-1550x700.webp', 'page' => 'Recrutements', 'surtitre' => 'Recrutements', 'titre' => 'Construisez votre carrière', 'titreMint' => 'avec ACEP', 'intro' => 'Rejoignez une équipe engagée aux côtés des entrepreneurs du Burkina Faso, avec des formations certifiantes et une formation continue.', 'boutons' => [['Postuler en ligne', '#postuler', 'send', 'mint'], ['Voir les offres', '#carrieres', 'briefcase', 'contour']]])

@include('partials.sections.carrieres')
@include('partials.sections.postuler')
@endsection
