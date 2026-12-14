{{-- Documents à télécharger : page absente de la maquette, dessinée avec ses éléments. Documents publiés de l'écran
     Documents du back office ; le lien passe par /documents/{slug}/telecharger, qui compte les téléchargements.
     Sans fichier : « Bientôt disponible ». --}}
@extends('layouts.site')

@section('titre', 'Documents — ACEP Burkina')
@section('description', 'Dépliant des offres, fiches produits et liste des documents d’ouverture de compte d’ACEP Burkina, au format PDF.')
@section('rubrique', '')

@section('contenu')
@include('partials.bandeau', ['image' => 'epargne-800.webp', 'page' => 'Documents', 'surtitre' => 'Documents', 'titre' => 'Nos documents', 'titreMint' => 'à télécharger', 'intro' => 'Dépliants, fiches produits et formulaires d’ouverture de compte, au format PDF.', 'raccourcis' => [["/conditions-tarifaires", "calculatrice", "Conditions tarifaires"], ["/demande", "contrat", "Faire une demande"], ["/faq", "assistant", "Questions fréquentes"]]])
<section class="py-9"><div class="wrap">
@bloc('documents', ['titres' => 'h2'])
  <div class="mt-6 flex flex-col gap-3 rounded-[24px] bg-cream p-5 sm:flex-row sm:items-center sm:justify-between"><p class="text-[14px]"><strong>Un document vous manque ?</strong> <span class="text-muted">Demandez-le dans votre agence ou à votre conseiller.</span></p><button type="button" data-callback="" class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-full bg-brand px-5 text-[13px] font-semibold text-white hover:bg-brand-deep"><i class="ico " data-icon="phone-incoming"></i>Être rappelé</button></div>
</div></section>
@endsection
