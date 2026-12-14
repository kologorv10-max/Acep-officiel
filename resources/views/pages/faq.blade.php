{{-- Questions fréquentes : page absente de la maquette, dessinée avec ses éléments (bandeau, accordéons, filtres et
     recherche du script commun : data-filter-scope). Questions gérées au back office (écran FAQ, modèle QuestionFaq). --}}
@extends('layouts.site')

@section('titre', 'Questions fréquentes — ACEP Burkina')
@section('description', 'Crédit, épargne, compte, services, agences, réclamations : les réponses aux questions les plus fréquentes des clients d’ACEP Burkina.')
@section('rubrique', '')

@section('contenu')
@include('partials.bandeau', ['image' => 'dedans_acep-1550x700.webp', 'page' => 'Questions fréquentes', 'surtitre' => 'FAQ', 'titre' => 'Vos questions,', 'titreMint' => 'nos réponses', 'intro' => 'Crédit, épargne, services, agences, réclamations : les réponses aux questions qu’on nous pose le plus souvent.', 'raccourcis' => [["/contact", "courrier", "Nous écrire"], ["/demande#suivi", "suivi", "Suivre ma demande"], ["/agences", "agence", "Trouver une agence"], ["/documents", "contrat", "Documents"]]])
@bloc('faq-complete')
@endsection
