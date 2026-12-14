{{-- Conditions tarifaires : page absente de la maquette. Tous les tableaux de l'écran Contenus › Conditions tarifaires
     (PDF signé du 06/01/2025, confirmé par ACEP le 13/12/2026), par le bloc « Conditions tarifaires » (présentation
     « complète ») : les mêmes lignes que les encadrés des pages Crédit, Épargne, Services et des fiches. --}}
@extends('layouts.site')

@section('titre', 'Conditions tarifaires — ACEP Burkina')
@section('description', 'Conditions débitrices et créditrices d’ACEP Burkina en vigueur depuis le 6 janvier 2025 : compte, crédit, épargne, cautions, attestations, Mobile Money.')
@section('rubrique', '')

@section('contenu')
@include('partials.bandeau', ['image' => 'siege_n-800.webp', 'page' => 'Conditions tarifaires', 'surtitre' => 'Tarifs', 'titre' => 'Nos conditions', 'titreMint' => 'tarifaires', 'intro' => 'Toutes nos conditions débitrices et créditrices : compte, crédit, épargne, cautions, attestations et Mobile Money. Montants hors taxes, sauf mention TTC.', 'boutons' => [['Télécharger le PDF signé', url('/documents/conditions-tarifaires-2025/telecharger'), 'download', 'mint'], ['Simuler mon crédit', url('/credit#simulateur'), 'calculator', 'contour']], 'raccourcis' => [["/credit", "argent", "Crédit"], ["/epargne", "epargne", "Épargne"], ["/services", "sms", "Services"], ["/documents", "contrat", "Documents"]]])
@bloc('conditions-tarifaires', ['presentation' => 'complete'])
@endsection
