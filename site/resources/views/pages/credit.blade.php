@extends('layouts.site')

@section('titre', 'Crédit — ACEP Burkina')
@section('description', 'Crédit TPE, TPE Plus, PME, cautions et garanties : de 100 000 F à 100 millions F, sans épargne préalable.')
@section('rubrique', 'credit')

@php
  // Activités du bandeau (maquette définitive) : valeur reprise par le formulaire « Être rappelé » et le simulateur
  $activitesCredit = [
    ['Commerce', 'marche', 'commerce'], ['Couture', 'couture', 'artisanat'], ['Artisanat', 'menuiserie', 'artisanat'],
    ['Agriculture', 'agriculture', 'agriculture'], ['Élevage', 'elevage', 'agriculture'], ['Transport', 'livraison', 'transport'],
    ['Restauration', 'restauration', 'services'], ['PME', 'boutique', 'entreprise'],
  ];
  // Gamme réelle d'ACEP (acep-bf.com) : aucune durée ni aucun taux de crédit n'est publié
  $creditsGamme = [
    ['Crédit TPE', 'credit-tpe', 'marche', 'Dès 100 000 FCFA', 'Stock, boutique, fonds de roulement', '/produits/credit-tpe', 'Voir le crédit'],
    ['Crédit TPE Plus', 'credit-equipement', 'menuiserie', 'Dès 15 M FCFA', 'TPE en croissance, équipements', '/produits/credit-tpe-plus', 'Voir le crédit'],
    ['Crédit PME', 'credit-pme', 'boutique', 'Jusqu’à 100 M FCFA', 'Investissement, développement', '/produits/credit-pme', 'Voir le crédit'],
    ['Cautions et garanties', 'credit-cautions', 'securite', 'Marchés publics et privés', 'Soumission, avance, bonne fin', '/produits/cautions', 'Voir les cautions'],
  ];
  $etapesCredit = [
    ['calculatrice', 'Je simule', 'En ligne ou en agence'],
    ['appeler', 'On me rappelle', 'Un conseiller écoute mon projet'],
    ['agence', 'Je signe en agence', 'Avec mon conseiller'],
    ['courrier', 'Je reçois l’argent', 'Sur mon compte ACEP'],
  ];
  $piecesCredit = [
    ['piece-identite', 'CNIB ou passeport', 'Pièce d’identité', 'photocopie'],
    ['photo', '3 photos d’identité', '3 photos', 'récentes'],
    ['justificatif-domicile', 'Justificatif de domicile', 'Domicile', 'eau, électricité ou bail'],
    ['boutique', 'Registre de commerce + IFU', 'Activité', 'photocopie'],
    ['contrat', 'Acte de naissance', 'Naissance', 'ou jugement supplétif'],
  ];
@endphp

@section('contenu')
<!-- Bandeau -->
<section class="bg-mint-soft pb-7 pt-6 md:pb-12 md:pt-10">
  <div class="wrap">
    <nav aria-label="Fil d’Ariane" class="text-[13px] text-muted md:text-[15px]"><a href="{{ url('/') }}" class="hover:text-brand hover:underline">Accueil</a> <span aria-hidden="true" class="mx-1">›</span> <span aria-current="page">Crédit</span></nav>
    <div class="mt-4 flex flex-col gap-6 md:mt-7 lg:flex-row lg:items-end lg:justify-between">
      <div>
        <h1 class="max-w-[600px] text-[30px] font-semibold leading-[1.15] tracking-[-.02em] text-ink md:text-[44px]">Un crédit pour faire grandir votre activité</h1>
        <span class="vague-titre mt-4 hidden h-3 w-[180px] md:block" aria-hidden="true"></span>
      </div>
      <div class="hidden gap-3 md:flex lg:mb-3"><button type="button" data-callback="commerce" data-callback-activite class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-brand px-6 text-[16px] font-semibold text-white shadow-[0_8px_20px_rgb(30_83_71/.32)] transition hover:-translate-y-0.5 hover:bg-brand-deep"><i class="ico" data-icon="phone"></i>Être rappelé</button><a href="#simulateur" class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-white px-6 text-[16px] font-semibold text-brand shadow-card transition hover:-translate-y-0.5"><i class="ico" data-icon="calculator"></i>Simuler</a></div>
    </div>
    <div class="mt-5 flex items-center gap-3 md:mt-7">
      <p class="hidden shrink-0 text-[15px] font-semibold text-ink md:block">Mon activité :</p>
      <div class="no-scrollbar -mr-5 flex gap-2.5 overflow-x-auto pr-5 md:mr-0 md:flex-wrap md:gap-2 md:overflow-visible md:pr-0" role="group" aria-label="Mon activité">
        @foreach ($activitesCredit as $i => [$libelle, $picto, $valeur])
          <button type="button" data-choix-activite="{{ $valeur }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}" class="inline-flex min-h-[38px] shrink-0 items-center gap-2 rounded-full py-1 pl-1 pr-3.5 text-[14px] font-semibold shadow-card transition hover:-translate-y-0.5 md:pr-3 {{ $i === 0 ? 'bg-brand text-white' : 'bg-white text-ink' }}"><img src="{{ asset('images/pictos/'.$picto.'.webp') }}" alt="" class="h-[30px] w-[30px] rounded-full bg-white object-contain p-0.5" loading="lazy">{{ $libelle }}</button>
        @endforeach
      </div>
    </div>
  </div>
</section>

<!-- 1. Choisissez votre crédit -->
<section id="gamme" class="scroll-mt-24 py-8 md:py-16">
  <div class="wrap">
    <h2 class="flex items-center gap-3 text-[24px] font-semibold leading-tight tracking-[-.02em] text-ink md:gap-4 md:text-[34px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white md:h-11 md:w-11 md:text-[20px]">1</span>Choisissez votre crédit</h2>
    <div class="mt-5 grid gap-4 md:mt-9 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
      @foreach ($creditsGamme as [$nom, $photo, $picto, $montant, $usage, $lien, $libelleLien])
        <a href="{{ url($lien) }}" class="group flex items-center gap-3 rounded-[18px] bg-white p-2.5 shadow-card transition hover:-translate-y-1 hover:shadow-pop md:flex-col md:items-stretch md:gap-0 md:rounded-[22px] md:p-1.5">
          <span class="relative block shrink-0"><img src="{{ asset('images/maquette/'.$photo.'.webp') }}" alt="" class="h-[92px] w-[92px] rounded-[12px] object-cover object-[50%_22%] md:aspect-[37/18] md:h-auto md:w-full md:rounded-[18px]" loading="lazy"><span class="absolute bottom-1.5 left-1.5 grid h-9 w-9 place-items-center rounded-full bg-white shadow-card md:-bottom-8 md:left-3 md:h-[70px] md:w-[70px]"><img src="{{ asset('images/pictos/'.$picto.'.webp') }}" alt="" class="h-6 w-6 md:h-11 md:w-11" loading="lazy"></span></span>
          <span class="flex min-w-0 flex-1 flex-col md:px-4 md:pb-5 md:pt-11">
            <span class="text-[16px] font-semibold leading-tight text-ink md:text-[22px]">{{ $nom }}</span>
            <span class="mt-1.5 flex items-center gap-2 text-[13px] font-medium text-brand-deep md:mt-3 md:text-[14px] md:font-semibold md:text-ink"><i class="ico text-[15px] text-brand" data-icon="banknote"></i>{{ $montant }}</span>
            <span class="mt-1 flex items-center gap-2 text-[12px] leading-snug text-muted md:mt-2 md:text-[14px] md:text-ink"><i class="ico text-[15px] text-brand" data-icon="check"></i>{{ $usage }}</span>
            <span class="mt-4 hidden items-center gap-2 text-[14px] font-semibold text-brand underline underline-offset-4 md:inline-flex">{{ $libelleLien }}<i class="ico transition-transform group-hover:translate-x-1" data-icon="arrow-right"></i></span>
          </span>
          <i class="ico shrink-0 pr-2 text-[20px] text-brand md:hidden" data-icon="arrow-right"></i>
        </a>
      @endforeach
      <div class="hidden flex-col justify-center rounded-[22px] bg-brand p-7 text-white md:flex lg:col-span-2 lg:flex-row lg:items-center lg:justify-between lg:gap-6 lg:p-10">
        <div><span class="grid h-[72px] w-[72px] place-items-center rounded-full bg-white"><img src="{{ asset('images/pictos/assistant.webp') }}" alt="" class="h-12 w-12" loading="lazy"></span><p class="mt-5 text-[30px] font-semibold leading-tight">Vous hésitez ?</p><p class="mt-3 text-[16px] text-white/85">Un conseiller vous aide à choisir.</p></div>
        <div class="mt-6 flex flex-wrap gap-3 lg:mt-0"><button type="button" data-callback="commerce" data-callback-activite class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-gradient-to-b from-[#7AD3C3] to-mint px-6 text-[16px] font-semibold text-brand-deep transition hover:-translate-y-0.5"><i class="ico" data-icon="phone"></i>Être rappelé</button><a href="@jeton('whatsapp_lien')" target="_blank" rel="noopener" class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-white px-6 text-[16px] font-semibold text-brand transition hover:-translate-y-0.5"><i class="ico" data-icon="message-circle"></i>WhatsApp</a></div>
      </div>
    </div>
  </div>
</section>

<!-- 2. Comment obtenir un crédit -->
<section class="bg-mint-soft py-8 md:py-16">
  <div class="wrap">
    <h2 class="flex items-center gap-3 text-[24px] font-semibold leading-tight tracking-[-.02em] text-ink md:gap-4 md:text-[34px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white md:h-11 md:w-11 md:text-[20px]">2</span>Comment obtenir un crédit</h2>
    <ol class="mt-4 grid gap-3 md:mt-9 md:grid-cols-2 md:gap-5 lg:grid-cols-4">
      @foreach ($etapesCredit as $n => [$picto, $titre, $texte])
        <li class="flex items-center gap-3 rounded-[16px] bg-white p-2.5 shadow-card md:flex-col md:gap-0 md:rounded-[22px] md:px-5 md:py-6 md:text-center">
          <span class="relative grid h-[52px] w-[52px] shrink-0 place-items-center rounded-full bg-mint-soft md:h-[104px] md:w-[104px]"><img src="{{ asset('images/pictos/'.$picto.'.webp') }}" alt="" class="h-9 w-9 md:h-[76px] md:w-[76px]" loading="lazy"><span class="absolute -right-2 -top-1 hidden h-9 w-9 place-items-center rounded-full bg-brand text-[15px] font-semibold text-white md:grid" aria-hidden="true">{{ $n + 1 }}</span></span>
          <span class="flex-1 md:mt-5"><span class="block text-[15px] font-semibold text-ink md:text-[22px]">{{ $titre }}</span><span class="mt-2 hidden text-[15px] text-muted md:block">{{ $texte }}</span></span>
          <span class="mr-1 grid h-7 w-7 shrink-0 place-items-center rounded-full bg-mint text-[13px] font-semibold text-brand-deep md:hidden" aria-hidden="true">{{ $n + 1 }}</span>
        </li>
      @endforeach
    </ol>

    <div id="pieces" class="scroll-mt-24 mt-6 md:mt-9 md:rounded-[26px] md:bg-white md:p-8 md:shadow-card">
      <h3 class="flex items-center gap-3 text-[20px] font-semibold text-ink md:text-[22px]"><i class="ico hidden text-[24px] text-brand md:inline" data-icon="file-text-alt"></i>Pièces à fournir</h3>
      <ul class="mt-4 grid grid-cols-2 gap-2.5 md:mt-6 md:grid-cols-3 md:gap-5 lg:grid-cols-5">
        @foreach ($piecesCredit as [$picto, $libelle, $court, $precision])
          <li class="flex flex-col items-center gap-2 rounded-[16px] bg-white p-3 text-center shadow-card md:flex-row md:gap-3 md:rounded-[18px] md:bg-mint-soft md:p-3 md:text-left md:shadow-none">
            <span class="grid h-16 w-16 shrink-0 place-items-center rounded-full bg-mint-soft md:h-14 md:w-14 md:bg-white"><img src="{{ asset('images/pictos/'.$picto.'.webp') }}" alt="" class="h-11 w-11" loading="lazy"></span>
            <span><span class="block text-[14px] font-semibold leading-tight text-ink md:text-[15px]"><span class="md:hidden">{{ $court }}</span><span class="hidden md:inline">{{ $libelle }}</span></span><span class="mt-0.5 hidden text-[12px] leading-tight text-muted md:block">{{ $precision }}</span></span>
          </li>
        @endforeach
      </ul>
      <p class="mt-5 text-[13px] leading-relaxed text-muted">Conditions : nationalité burkinabè, résidence au Burkina Faso, activité depuis 1 an dans un local. Crédit direct, sans épargne préalable. Personne morale : statuts, RCCM, IFU et PV de l’assemblée constitutive en plus. Votre conseiller vous aide.</p>
    </div>
  </div>
</section>

<!-- 3. Simulateur -->
@bloc('simulateur-rapide')

<!-- 4. Un conseiller vous rappelle -->
<section class="bg-brand py-8 text-white md:py-14">
  <div class="wrap flex flex-col items-center gap-5 text-center lg:flex-row lg:justify-between lg:text-left">
    <div class="flex flex-col items-center gap-4 lg:flex-row lg:gap-6">
      <span class="flex -space-x-3"><img src="{{ asset('images/mariam.jpg') }}" alt="" class="h-12 w-12 rounded-full object-cover ring-2 ring-brand md:h-[66px] md:w-[66px]" loading="lazy"><img src="{{ asset('images/ousmane.jpg') }}" alt="" class="h-12 w-12 rounded-full object-cover ring-2 ring-brand md:h-[66px] md:w-[66px]" loading="lazy"><img src="{{ asset('images/fatou.jpg') }}" alt="" class="h-12 w-12 rounded-full object-cover ring-2 ring-brand md:h-[66px] md:w-[66px]" loading="lazy"></span>
      <div><h2 class="text-[20px] font-semibold leading-tight md:text-[32px]">Un conseiller vous rappelle</h2><p class="mt-1 hidden text-[16px] text-white/80 md:block">Gratuit · @jeton('horaires_courts')</p></div>
    </div>
    <div class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row"><button type="button" data-callback="commerce" data-callback-activite class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-gradient-to-b from-[#7AD3C3] to-mint px-6 text-[16px] font-semibold text-brand-deep transition hover:-translate-y-0.5"><i class="ico" data-icon="phone"></i>Être rappelé</button><a href="@jeton('telephone_lien')" class="hidden min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-white px-6 text-[16px] font-semibold text-brand transition hover:-translate-y-0.5 sm:inline-flex"><i class="ico" data-icon="phone"></i>Appeler</a><a href="@jeton('whatsapp_lien')" target="_blank" rel="noopener" class="hidden min-h-[52px] items-center justify-center gap-2.5 rounded-full border border-mint/60 bg-mint/15 px-6 text-[16px] font-semibold text-white transition hover:bg-mint/25 sm:inline-flex"><i class="ico" data-icon="message-circle"></i>WhatsApp</a></div>
  </div>
</section>
@endsection
