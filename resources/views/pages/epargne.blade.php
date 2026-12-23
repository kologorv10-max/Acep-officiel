@extends('layouts.site')

@section('titre', 'Épargne — ACEP Burkina')
@section('description', 'Dépôt à terme, épargne éducation, logement, projet, pèlerinage et cérémonies : jusqu’à 8 % l’an.')
@section('rubrique', 'epargne')

@php
  // Même présentation que la page Crédit (maquette définitive). Taux officiels d'ACEP (acep-bf.com) :
  // Éducation 4 %, Logement 4 %, Projet, Pèlerinage et Sounoogo 3,5 %, dépôt à terme de 4 à 8 % (Conditions tarifaires du 06/01/2025).
  // [nom, ancre, photo, cadrage (classe complète, lue par Tailwind), pictogramme, taux, objectif, lien, libellé du lien]
  // Épargnes spécifiques (comptes bloqués pour un objectif), dans l’ordre donné par ACEP (18/12/2026)
  $epargnesSpecifiques = [
    ['Épargne Éducation « M’Beog Neere »', 'mbeog-neere', 'images/beogo.webp', 'object-[50%_6%]', 'contrat', '4 % · dès 5 000 F', 'L’école des enfants', '/produits/epargne-education', 'Voir l’épargne'],
    ['Épargne Projet « Djigui »', 'djigui', 'images/images-3.webp', 'object-[50%_22%]', 'boutique', '3,5 % · dès 10 000 F', 'Mon projet', '/produits/epargne-projet', 'Voir l’épargne'],
    ['Épargne Logement « M’Roogo »', 'mroogo', 'images/roogo-800.webp', 'object-[20%_35%]', 'justificatif-domicile', '4 % · dès 25 000 F', 'Ma maison', '/produits/epargne-logement', 'Voir l’épargne'],
    ['Épargne Sounoogo', 'sounoogo', 'images/epargne-800.webp', 'object-[75%_45%]', 'partenariat', '3,5 % · dès 5 000 F', 'Mes fêtes', '/produits/epargne-sounoogo', 'Voir l’épargne'],
    ['Épargne Pèlerinage', 'pelerinage', 'images/2020170433_argent.webp', 'object-[50%_30%]', 'argent', '3,5 % · 6 à 24 mois', 'Mon pèlerinage', '/produits/epargne-pelerinage', 'Voir l’épargne'],
  ];
  // Épargne à terme et épargne libre
  $autresEpargnes = [
    ['Dépôt à terme', 'dat', 'images/photos/depot-a-terme.webp', 'object-[50%_30%]', 'echeancier', 'De 4 % à 8 % l’an', 'Placer une somme', '/produits/depot-a-terme', 'Voir l’épargne'],
    ['Épargne libre', 'libre', 'images/maquette/offre-epargne.webp', 'object-[50%_22%]', 'epargne', 'Dépôts et retraits libres', 'Les imprévus', '#comment', 'Ouvrir un compte'],
  ];
  $formulesEpargne = [...$epargnesSpecifiques, ...$autresEpargnes];
  // Groupes de la section 1 : [titre, phrase, formules, carte « Vous hésitez ? »]
  $groupesEpargne = [
    ['Nos épargnes spécifiques', 'Un compte bloqué pour un objectif précis : l’école, un projet, la maison, vos fêtes ou votre pèlerinage.', $epargnesSpecifiques, true],
    ['Épargne à terme et épargne libre', 'Placez une somme pour une durée choisie, ou gardez votre argent disponible.', $autresEpargnes, false],
  ];
  $etapesEpargne = [
    ['agence', 'Je viens en agence', 'Dans l’une de nos agences'],
    ['piece-identite', 'J’apporte mes pièces', 'Liste ci-dessous'],
    ['argent', 'Je fais mon 1er dépôt', 'Selon la formule choisie'],
    ['sms', 'J’épargne via Mobile Money', 'Sans me déplacer'],
  ];
  $piecesEpargne = [
    ['piece-identite', 'CNIB ou passeport', 'Pièce d’identité', 'copie simple'],
    ['photo', 'Photo d’identité', 'Photo', 'récente'],
    ['justificatif-domicile', 'Justificatif de résidence', 'Résidence', 'eau, électricité ou certificat'],
    ['boutique', 'RCCM + IFU', 'Entreprise', 'pour les entreprises'],
    ['contrat', 'Agrément ou autorisation', 'Agrément', 'pour certaines professions'],
  ];
@endphp

@section('contenu')
<!-- Bandeau -->
<section class="bg-mint-soft pb-7 pt-6 md:pb-12 md:pt-10">
  <div class="wrap">
    <nav aria-label="Fil d’Ariane" class="text-[13px] text-muted md:text-[15px]"><a href="{{ url('/') }}" class="hover:text-brand hover:underline">Accueil</a> <span aria-hidden="true" class="mx-1">›</span> <span aria-current="page">Épargne</span></nav>
    <div class="mt-4 flex flex-col gap-6 md:mt-7 lg:flex-row lg:items-end lg:justify-between">
      <div>
        <h1 class="max-w-[640px] text-[30px] font-semibold leading-[1.15] tracking-[-.02em] text-ink md:text-[44px]">Mettez de côté, à votre rythme</h1>
        <span class="vague-titre mt-4 hidden h-3 w-[180px] md:block" aria-hidden="true"></span>
      </div>
      <div class="hidden gap-3 md:flex lg:mb-3"><button type="button" data-callback="" class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-brand px-6 text-[16px] font-semibold text-white shadow-[0_8px_20px_rgb(30_83_71/.32)] transition hover:-translate-y-0.5 hover:bg-brand-deep"><i class="ico" data-icon="phone"></i>Être rappelé</button><a href="#simulateur" class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-white px-6 text-[16px] font-semibold text-brand shadow-card transition hover:-translate-y-0.5"><i class="ico" data-icon="calculator"></i>Simuler</a></div>
    </div>
    <div class="mt-5 flex items-center gap-3 md:mt-7">
      <p class="hidden shrink-0 text-[15px] font-semibold text-ink md:block">Mon objectif :</p>
      <ul class="no-scrollbar -mr-5 flex gap-2.5 overflow-x-auto pr-5 md:mr-0 md:flex-wrap md:gap-2 md:overflow-visible md:pr-0" aria-label="Mon objectif">
        @foreach ($formulesEpargne as [$nom, $ancre, $photo, $cadrage, $picto, $taux, $objectif])
          <li class="shrink-0"><a href="#{{ $ancre }}" class="inline-flex min-h-[38px] items-center gap-2 rounded-full bg-white py-1 pl-1 pr-3.5 text-[14px] font-semibold text-ink shadow-card transition hover:-translate-y-0.5 hover:bg-brand hover:text-white md:pr-3"><img src="{{ asset('images/pictos/'.$picto.'.webp') }}" alt="" class="h-[30px] w-[30px] rounded-full bg-white object-contain p-0.5" loading="lazy">{{ $objectif }}</a></li>
        @endforeach
      </ul>
    </div>
  </div>
</section>

<!-- 1. Choisissez votre épargne -->
<section id="formules" class="scroll-mt-24 py-8 md:py-16">
  <div class="wrap">
    <h2 class="flex items-center gap-3 text-[24px] font-semibold leading-tight tracking-[-.02em] text-ink md:gap-4 md:text-[34px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white md:h-11 md:w-11 md:text-[20px]">1</span>Choisissez votre épargne</h2>
    @foreach ($groupesEpargne as $g => [$titreGroupe, $phraseGroupe, $formules, $hesitez])
    <h3 class="{{ $g ? 'mt-10 md:mt-14' : 'mt-6 md:mt-9' }} text-[19px] font-semibold leading-tight text-ink md:text-[24px]">{{ $titreGroupe }}</h3>
    <p class="mt-1.5 text-[14px] text-muted md:text-[15px]">{{ $phraseGroupe }}</p>
    <div class="mt-4 grid gap-4 md:mt-6 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
      @foreach ($formules as [$nom, $ancre, $photo, $cadrage, $picto, $taux, $objectif, $lien, $libelleLien])
        <a id="{{ $ancre }}" href="{{ str_starts_with($lien, '#') ? $lien : url($lien) }}" class="group flex scroll-mt-28 items-center gap-3 rounded-[18px] bg-white p-2.5 shadow-card transition hover:-translate-y-1 hover:shadow-pop md:flex-col md:items-stretch md:gap-0 md:rounded-[22px] md:p-1.5">
          <span class="relative block shrink-0"><span class="block overflow-hidden rounded-[12px] md:rounded-[18px]"><img src="{{ asset($photo) }}" alt="" class="h-[92px] w-[92px] object-cover {{ $cadrage }} transition duration-500 ease-out group-hover:scale-[1.05] md:aspect-[37/18] md:h-auto md:w-full" loading="lazy"></span><span class="absolute bottom-1.5 left-1.5 grid h-9 w-9 place-items-center rounded-full bg-white shadow-card md:-bottom-8 md:left-3 md:h-[70px] md:w-[70px]"><img src="{{ asset('images/pictos/'.$picto.'.webp') }}" alt="" class="h-6 w-6 md:h-11 md:w-11" loading="lazy"></span></span>
          <span class="flex min-w-0 flex-1 flex-col md:px-4 md:pb-5 md:pt-11">
            <span class="text-[16px] font-semibold leading-tight text-ink md:text-[22px]">{{ $nom }}</span>
            <span class="mt-1.5 flex items-center gap-2 text-[13px] font-medium text-brand-deep md:mt-3 md:text-[14px] md:font-semibold md:text-ink"><i class="ico text-[15px] text-brand" data-icon="banknote"></i>{{ $taux }}</span>
            <span class="mt-1 flex items-center gap-2 text-[12px] leading-snug text-muted md:mt-2 md:text-[14px] md:text-ink"><i class="ico text-[15px] text-brand" data-icon="check"></i>{{ $objectif }}</span>
            <span class="mt-4 hidden items-center gap-2 text-[14px] font-semibold text-brand underline underline-offset-4 md:inline-flex">{{ $libelleLien }}<i class="ico transition-transform group-hover:translate-x-1" data-icon="arrow-right"></i></span>
          </span>
          <i class="ico shrink-0 pr-2 text-[20px] text-brand md:hidden" data-icon="arrow-right"></i>
        </a>
      @endforeach
      @if ($hesitez)
      <div class="hidden flex-col justify-center rounded-[22px] bg-brand p-7 text-white md:flex">
        <span class="grid h-[72px] w-[72px] place-items-center rounded-full bg-white"><img src="{{ asset('images/pictos/assistant.webp') }}" alt="" class="h-12 w-12" loading="lazy"></span><p class="mt-5 text-[30px] font-semibold leading-tight">Vous hésitez ?</p><p class="mt-3 text-[16px] text-white/85">Un conseiller vous aide à choisir.</p>
        <div class="mt-6 flex flex-wrap gap-3"><button type="button" data-callback="" class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-gradient-to-b from-[#7AD3C3] to-mint px-6 text-[16px] font-semibold text-brand-deep transition hover:-translate-y-0.5"><i class="ico" data-icon="phone"></i>Être rappelé</button><a href="@jeton('whatsapp_lien')" target="_blank" rel="noopener" class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-white px-6 text-[16px] font-semibold text-brand transition hover:-translate-y-0.5"><i class="ico" data-icon="message-circle"></i>WhatsApp</a></div>
      </div>
      @endif
    </div>
    @endforeach
    <p class="mt-5 text-[13px] text-muted">Taux en vigueur chez ACEP Burkina. Le dépôt à terme est rémunéré jusqu’à 8 % l’an selon le montant et la durée.</p>
  </div>
</section>

<!-- 2. Comment ouvrir un compte -->
<section id="comment" class="scroll-mt-24 bg-mint-soft py-8 md:py-16">
  <div class="wrap">
    <h2 class="flex items-center gap-3 text-[24px] font-semibold leading-tight tracking-[-.02em] text-ink md:gap-4 md:text-[34px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white md:h-11 md:w-11 md:text-[20px]">2</span>Comment ouvrir un compte</h2>
    <ol class="mt-4 grid gap-3 md:mt-9 md:grid-cols-2 md:gap-5 lg:grid-cols-4">
      @foreach ($etapesEpargne as $n => [$picto, $titre, $texte])
        <li class="flex items-center gap-3 rounded-[16px] bg-white p-2.5 shadow-card md:flex-col md:gap-0 md:rounded-[22px] md:px-5 md:py-6 md:text-center">
          <span class="relative grid h-[52px] w-[52px] shrink-0 place-items-center rounded-full bg-mint-soft md:h-[104px] md:w-[104px]"><img src="{{ asset('images/pictos/'.$picto.'.webp') }}" alt="" class="h-9 w-9 md:h-[76px] md:w-[76px]" loading="lazy"><span class="absolute -right-2 -top-1 hidden h-9 w-9 place-items-center rounded-full bg-brand text-[15px] font-semibold text-white md:grid" aria-hidden="true">{{ $n + 1 }}</span></span>
          <span class="flex-1 md:mt-5"><span class="block text-[15px] font-semibold text-ink md:text-[22px]">{{ $titre }}</span><span class="mt-2 hidden text-[15px] text-muted md:block">{{ $texte }}</span></span>
          <span class="mr-1 grid h-7 w-7 shrink-0 place-items-center rounded-full bg-mint text-[13px] font-semibold text-brand-deep md:hidden" aria-hidden="true">{{ $n + 1 }}</span>
        </li>
      @endforeach
    </ol>

    <div id="pieces-epargne" class="scroll-mt-24 mt-6 md:mt-9 md:rounded-[26px] md:bg-white md:p-8 md:shadow-card">
      <h3 class="flex items-center gap-3 text-[20px] font-semibold text-ink md:text-[22px]"><i class="ico hidden text-[24px] text-brand md:inline" data-icon="file-text-alt"></i>Pièces à fournir</h3>
      <ul class="mt-4 grid grid-cols-2 gap-2.5 md:mt-6 md:grid-cols-3 md:gap-5 lg:grid-cols-5">
        @foreach ($piecesEpargne as [$picto, $libelle, $court, $precision])
          <li class="flex flex-col items-center gap-2 rounded-[16px] bg-white p-3 text-center shadow-card md:flex-row md:gap-3 md:rounded-[18px] md:bg-mint-soft md:p-3 md:text-left md:shadow-none">
            <span class="grid h-16 w-16 shrink-0 place-items-center rounded-full bg-mint-soft md:h-14 md:w-14 md:bg-white"><img src="{{ asset('images/pictos/'.$picto.'.webp') }}" alt="" class="h-11 w-11" loading="lazy"></span>
            <span><span class="block text-[14px] font-semibold leading-tight text-ink md:text-[15px]"><span class="md:hidden">{{ $court }}</span><span class="hidden md:inline">{{ $libelle }}</span></span><span class="mt-0.5 hidden text-[12px] leading-tight text-muted md:block">{{ $precision }}</span></span>
          </li>
        @endforeach
      </ul>
      <p class="mt-5 text-[13px] leading-relaxed text-muted">Association ou fondation : récépissé, statuts et IFU en plus. Votre conseiller vous aide.</p>
    </div>
  </div>
</section>

<!-- 3. Simulateur -->
@bloc('simulateur-epargne', ['titre' => 'numero'])

<!-- 4. Nos conditions d’épargne (écran Conditions tarifaires) -->
@bloc('conditions-tarifaires', ['rubrique' => 'epargne', 'titre' => '4', 'fond' => 'vert'])

<!-- 5. Un conseiller vous rappelle -->
@include('partials.bandeau-conseiller')
@endsection
