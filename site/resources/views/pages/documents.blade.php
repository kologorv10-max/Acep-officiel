{{-- Documents à télécharger : page absente de la maquette, dessinée avec ses éléments. Les 3 PDF publiés sur
     acep-bf.com (public/pdf) ; gérés au back office avec compteur de téléchargements à l'étape 3. --}}
@extends('layouts.site')

@section('titre', 'Documents — ACEP Burkina')
@section('description', 'Dépliant des offres, fiches produits et liste des documents d’ouverture de compte d’ACEP Burkina, au format PDF.')
@section('rubrique', '')

@php
  $documents = [
      ['Nos offres', 'Dépliant « Nos offres »', 'Crédits, épargne, cautions et services d’ACEP Burkina en un coup d’œil.', 'depliant-nos-offres.pdf', '921 Ko', 'briefcase'],
      ['Fiche produit', 'Épargne Éducation « M’Beog Neere »', 'Tout savoir sur l’épargne qui prépare la scolarité de vos enfants.', 'fiche-epargne-mbeog-neere.pdf', '525 Ko', 'graduation-cap'],
      ['Ouverture de compte', 'Documents d’ouverture des comptes d’épargne', 'La liste des pièces à fournir pour ouvrir votre compte.', 'documents-ouverture-comptes-epargne.pdf', '205 Ko', 'id-card'],
  ];
@endphp

@section('contenu')
@include('partials.bandeau', ['image' => 'epargne-800.webp', 'page' => 'Documents', 'surtitre' => 'Documents', 'titre' => 'Nos documents', 'titreMint' => 'à télécharger', 'intro' => 'Dépliants, fiches produits et formulaires d’ouverture de compte, au format PDF.'])

<section class="py-9"><div class="wrap">
  <ul class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">@foreach ($documents as [$categorie, $titre, $texte, $fichier, $taille, $ico])
    <li class="flex flex-col rounded-[28px] bg-white p-6 shadow-card"><div class="flex items-center gap-3"><span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand text-[22px] text-white"><i class="ico " data-icon="{{ $ico }}"></i></span><span class="text-[13px] font-semibold text-muted">{{ $categorie }}</span></div>
      <h2 class="mt-4 text-[18px] font-semibold leading-snug">{{ $titre }}</h2><p class="mt-2 flex-1 text-[14px] leading-relaxed text-muted">{{ $texte }}</p>
      <a href="{{ asset('pdf/'.$fichier) }}" download class="mt-5 inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full bg-mint-soft px-6 text-[14px] font-semibold text-brand transition hover:bg-mint/40"><i class="ico " data-icon="download"></i>Télécharger <span class="font-normal text-muted">· PDF, {{ $taille }}</span></a></li>
  @endforeach</ul>
  <div class="mt-6 flex flex-col gap-3 rounded-[24px] bg-cream p-5 sm:flex-row sm:items-center sm:justify-between"><p class="text-[14px]"><strong>Un document vous manque ?</strong> <span class="text-muted">Demandez-le dans votre agence ou à votre conseiller.</span></p><button type="button" data-callback="" class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-full bg-brand px-5 text-[13px] font-semibold text-white hover:bg-brand-deep"><i class="ico " data-icon="phone-incoming"></i>Être rappelé</button></div>
</div></section>
@endsection
