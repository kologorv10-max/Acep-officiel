{{-- Formules du simulateur d'épargne : grille en vigueur (Produits et services › Grilles des simulateurs). $choisie : formule
     présélectionnée (sinon M'Beog Neere, ou la première). Taux annuel, capitalisation mensuelle (site.js). --}}
@php($formulesEpargne = \App\Support\GrillesEnVigueur::courantes()->formulesEpargne())
@php($formuleChoisie = collect($formulesEpargne)->contains('cle', $choisie ?? 'mbeog') ? ($choisie ?? 'mbeog') : ($formulesEpargne[0]['cle'] ?? null))
@foreach ($formulesEpargne as $formule)<option value="{{ $formule['cle'] }}" data-rate="{{ number_format((float) $formule['taux'], 1, '.', '') }}" data-mode="{{ $formule['mode'] }}"@if ($formule['duree_fixe'] ?? null) data-duree="{{ (int) $formule['duree_fixe'] }}"@endif @selected($formule['cle'] === $formuleChoisie)>{{ \App\Support\GrillesEnVigueur::libelleFormule($formule) }}</option>@endforeach
