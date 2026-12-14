{{-- Bloc « Simulateur d'une fiche produit » : simulateur réglé dans la fiche choisie (onglet « Simulateur et rappel »).
     Fiche à la corbeille ou sans simulateur : rien. --}}
@php($fiche = \App\Models\Produit::where('slug', $options['produit'])->first())
@if ($fiche?->simulateur === 'credit' && ($fiche->montant_simulation ?? 1500000) <= 5000000)
{{-- Montant de départ dans la plage du simulateur de la maquette définitive : même simulateur que l'accueil --}}
@include('partials.blocs.simulateur-rapide', ['activiteDefaut' => (string) $fiche->activite, 'montantDefaut' => $fiche->montant_simulation ?? 1500000])
@elseif ($fiche?->simulateur === 'credit')
@include('partials.fiche.simulateur-credit', ['uid' => $fiche->slug, 'activite' => (string) $fiche->activite, 'montantDefaut' => $fiche->montant_simulation ?? 1500000])
@elseif ($fiche?->simulateur === 'epargne')
@include('partials.fiche.simulateur-epargne', ['produitEpargne' => $fiche->produit_epargne])
@endif
