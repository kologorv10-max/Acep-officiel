@extends('layouts.site')

@section('titre', 'Services — ACEP Burkina')
@section('description', 'ACEPBF Mobile, SMS Banking, Mobile Money, accompagnement, attestations, signaler un problème.')
@section('rubrique', 'services')

@php
  // Même présentation que la page Crédit (maquette définitive).
  // [nom, ancre, photo, cadrage (classe complète, lue par Tailwind), pictogramme, ligne 1, ligne 2, lien, libellé du lien]
  $servicesListe = [
    ['ACEPBF Mobile', '', 'images/maquette/mobile-cliente.webp', 'object-[50%_25%]', 'sms', 'Application gratuite', 'Solde, échéances, suivi de demande', '#mobile', 'Découvrir l’application'],
    ['SMS Banking', 'sms', 'images/studio-800.webp', 'object-[50%_20%]', 'courrier', 'Un SMS à chaque opération', 'Votre solde, même sans internet', '/produits/sms-banking', 'Voir le service'],
    ['Mobile Money', 'mobile-money', 'images/images-7.webp', 'object-[50%_50%]', 'argent', 'Via Moov et Orange Money', 'Rembourser, épargner et retirer à distance', '/produits/mobile-money', 'Voir le service'],
    ['Accompagnement', 'accompagnement', 'images/non-financier-800.webp', 'object-[50%_40%]', 'partenariat', 'Formations et conseils', 'Pour développer votre activité', '#contact', 'Nous contacter'],
    ['Attestations et documents', '', 'images/img_9386-700x430.webp', 'object-[50%_30%]', 'contrat', 'En agence', 'Attestations, relevés, RIB', '#attestations', 'Voir la liste'],
  ];
  $atoutsMobile = [
    ['suivi', 'Suivre ma demande', 'ACEPBF Mobile'],
    ['sms', 'Alerte à chaque opération', 'SMS Banking'],
    ['argent', 'Rembourser et épargner', 'Moov et Orange Money'],
    ['whatsapp', 'Parler au conseiller', 'WhatsApp'],
  ];
  $attestations = [
    'Attestation de capacité financière', 'Attestation de garantie financière', 'Attestation de dépôt de capital',
    'Attestation de compte', 'Attestation de solde', 'Attestation de non-engagement',
  ];
  $raccourcisServices = [
    ['#mobile', 'sms', 'ACEPBF Mobile'], ['#sms', 'courrier', 'SMS Banking'], ['#mobile-money', 'argent', 'Mobile Money'],
    ['#accompagnement', 'partenariat', 'Accompagnement'], ['#attestations', 'contrat', 'Attestations'],
    ['#signaler', 'signaler', 'Signaler'], ['#contact', 'appeler', 'Contact'],
  ];
@endphp

@section('contenu')
<!-- Bandeau -->
<section class="bg-mint-soft pb-7 pt-6 md:pb-12 md:pt-10">
  <div class="wrap">
    <nav aria-label="Fil d’Ariane" class="text-[13px] text-muted md:text-[15px]"><a href="{{ url('/') }}" class="hover:text-brand hover:underline">Accueil</a> <span aria-hidden="true" class="mx-1">›</span> <span aria-current="page">Services</span></nav>
    <div class="mt-4 flex flex-col gap-6 md:mt-7 lg:flex-row lg:items-end lg:justify-between">
      <div>
        <h1 class="max-w-[640px] text-[30px] font-semibold leading-[1.15] tracking-[-.02em] text-ink md:text-[44px]">Votre compte, sans vous déplacer</h1>
        <span class="vague-titre mt-4 hidden h-3 w-[180px] md:block" aria-hidden="true"></span>
      </div>
      <div class="hidden gap-3 md:flex lg:mb-3"><button type="button" data-callback="" class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-brand px-6 text-[16px] font-semibold text-white shadow-[0_8px_20px_rgb(30_83_71/.32)] transition hover:-translate-y-0.5 hover:bg-brand-deep"><i class="ico" data-icon="phone"></i>Être rappelé</button><a href="#signaler" class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-white px-6 text-[16px] font-semibold text-brand shadow-card transition hover:-translate-y-0.5"><i class="ico" data-icon="alert-circle"></i>Signaler un problème</a></div>
    </div>
    <div class="mt-5 flex items-center gap-3 md:mt-7">
      <p class="hidden shrink-0 text-[15px] font-semibold text-ink md:block">Aller à :</p>
      <ul class="no-scrollbar -mr-5 flex gap-2.5 overflow-x-auto pr-5 md:mr-0 md:flex-wrap md:gap-2 md:overflow-visible md:pr-0" aria-label="Dans cette page">
        @foreach ($raccourcisServices as [$ancre, $picto, $libelle])
          <li class="shrink-0"><a href="{{ $ancre }}" class="inline-flex min-h-[38px] items-center gap-2 rounded-full bg-white py-1 pl-1 pr-3.5 text-[14px] font-semibold text-ink shadow-card transition hover:-translate-y-0.5 hover:bg-brand hover:text-white md:pr-3"><img src="{{ asset('images/pictos/'.$picto.'.webp') }}" alt="" class="h-[30px] w-[30px] rounded-full bg-white object-contain p-0.5" loading="lazy">{{ $libelle }}</a></li>
        @endforeach
      </ul>
    </div>
  </div>
</section>

<!-- 1. Nos services -->
<section id="nos-services" class="scroll-mt-24 py-8 md:py-16">
  <div class="wrap">
    <h2 class="flex items-center gap-3 text-[24px] font-semibold leading-tight tracking-[-.02em] text-ink md:gap-4 md:text-[34px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white md:h-11 md:w-11 md:text-[20px]">1</span>Choisissez votre service</h2>
    <div class="mt-5 grid gap-4 md:mt-9 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
      @foreach ($servicesListe as [$nom, $ancre, $photo, $cadrage, $picto, $ligne1, $ligne2, $lien, $libelleLien])
        <a @if ($ancre) id="{{ $ancre }}" @endif href="{{ str_starts_with($lien, '#') ? $lien : url($lien) }}" class="group flex scroll-mt-28 items-center gap-3 rounded-[18px] bg-white p-2.5 shadow-card transition hover:-translate-y-1 hover:shadow-pop md:flex-col md:items-stretch md:gap-0 md:rounded-[22px] md:p-1.5">
          <span class="relative block shrink-0"><span class="block overflow-hidden rounded-[12px] md:rounded-[18px]"><img src="{{ asset($photo) }}" alt="" class="h-[92px] w-[92px] object-cover {{ $cadrage }} transition duration-500 ease-out group-hover:scale-[1.05] md:aspect-[37/18] md:h-auto md:w-full" loading="lazy"></span><span class="absolute bottom-1.5 left-1.5 grid h-9 w-9 place-items-center rounded-full bg-white shadow-card md:-bottom-8 md:left-3 md:h-[70px] md:w-[70px]"><img src="{{ asset('images/pictos/'.$picto.'.webp') }}" alt="" class="h-6 w-6 md:h-11 md:w-11" loading="lazy"></span></span>
          <span class="flex min-w-0 flex-1 flex-col md:px-4 md:pb-5 md:pt-11">
            <span class="text-[16px] font-semibold leading-tight text-ink md:text-[22px]">{{ $nom }}</span>
            <span class="mt-1.5 flex items-center gap-2 text-[13px] font-medium text-brand-deep md:mt-3 md:text-[14px] md:font-semibold md:text-ink"><i class="ico text-[15px] text-brand" data-icon="check-circle"></i>{{ $ligne1 }}</span>
            <span class="mt-1 flex items-center gap-2 text-[12px] leading-snug text-muted md:mt-2 md:text-[14px] md:text-ink"><i class="ico text-[15px] text-brand" data-icon="check"></i>{{ $ligne2 }}</span>
            <span class="mt-4 hidden items-center gap-2 text-[14px] font-semibold text-brand underline underline-offset-4 md:inline-flex">{{ $libelleLien }}<i class="ico transition-transform group-hover:translate-x-1" data-icon="arrow-right"></i></span>
          </span>
          <i class="ico shrink-0 pr-2 text-[20px] text-brand md:hidden" data-icon="arrow-right"></i>
        </a>
      @endforeach
      <div class="hidden flex-col justify-center rounded-[22px] bg-brand p-7 text-white md:flex">
        <span class="grid h-[72px] w-[72px] place-items-center rounded-full bg-white"><img src="{{ asset('images/pictos/signaler.webp') }}" alt="" class="h-12 w-12" loading="lazy"></span><p class="mt-5 text-[30px] font-semibold leading-tight">Un souci ?</p><p class="mt-3 text-[16px] text-white/85">Signalez-le, un conseiller vous répond.</p>
        <div class="mt-6 flex flex-wrap gap-3"><a href="#signaler" class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-gradient-to-b from-[#7AD3C3] to-mint px-6 text-[16px] font-semibold text-brand-deep transition hover:-translate-y-0.5"><i class="ico" data-icon="alert-circle"></i>Signaler</a><a href="@jeton('whatsapp_lien')" target="_blank" rel="noopener" class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-white px-6 text-[16px] font-semibold text-brand transition hover:-translate-y-0.5"><i class="ico" data-icon="message-circle"></i>WhatsApp</a></div>
      </div>
    </div>
  </div>
</section>

<!-- 2. ACEPBF Mobile -->
<section id="mobile" class="scroll-mt-24 bg-mint-soft py-8 md:py-16">
  <div class="wrap">
    <h2 class="flex items-center gap-3 text-[24px] font-semibold leading-tight tracking-[-.02em] text-ink md:gap-4 md:text-[34px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white md:h-11 md:w-11 md:text-[20px]">2</span>ACEPBF Mobile : votre agence dans la poche</h2>
    <div class="mt-5 grid items-center gap-8 md:mt-9 lg:grid-cols-[320px_1fr] lg:gap-12">
      <div class="relative mx-auto w-[250px]" aria-hidden="true"><span class="pill-deco -left-10 top-10 h-12 w-28 bg-mint"></span><span class="pill-deco -right-8 bottom-16 h-12 w-20 bg-brand"></span>
        <div class="relative rounded-[40px] border-[10px] border-anthracite bg-white p-4 shadow-pop">
          <div class="mx-auto mb-3 h-1.5 w-16 rounded-full bg-black/10"></div>
          <img src="{{ asset('images/logo-acep.png') }}" alt="" class="h-7 w-auto">
          <div class="mt-4 rounded-2xl bg-brand p-4 text-white"><p class="text-[10px] text-mint-soft">Ma demande</p><p class="mt-1 text-[13px] font-semibold">ACEP-2026-014582</p><p class="mt-3 flex items-center gap-1.5 text-[11px]"><span class="h-2 w-2 rounded-full bg-mint"></span>En cours d’étude</p></div>
          <div class="mt-3 grid grid-cols-3 gap-1 text-center text-[9px] font-semibold"><span class="rounded-xl bg-brand py-2 text-white">Reçue</span><span class="rounded-xl bg-mint py-2 text-brand-deep">Étude</span><span class="rounded-xl bg-mint-soft py-2 text-brand">Accord</span></div>
          <div class="mt-3 flex items-center gap-2 rounded-2xl bg-mint-soft p-3 text-[11px]"><i class="ico text-brand" data-icon="bell"></i>Échéance le 05/12 <span class="text-muted">· exemple</span></div>
        </div>
      </div>
      <div>
        <ul class="grid grid-cols-2 gap-2.5 md:gap-5">
          @foreach ($atoutsMobile as [$picto, $titre, $canal])
            <li class="flex flex-col items-center gap-2 rounded-[16px] bg-white p-3 text-center shadow-card md:flex-row md:gap-4 md:rounded-[22px] md:p-4 md:text-left">
              <span class="grid h-16 w-16 shrink-0 place-items-center rounded-full bg-mint-soft"><img src="{{ asset('images/pictos/'.$picto.'.webp') }}" alt="" class="h-11 w-11" loading="lazy"></span>
              <span><span class="block text-[14px] font-semibold leading-tight text-ink md:text-[17px]">{{ $titre }}</span><span class="mt-1 inline-block rounded-full bg-cream px-2.5 py-0.5 text-[11px] font-medium text-muted md:text-[12px]">{{ $canal }}</span></span>
            </li>
          @endforeach
        </ul>
        <div class="mt-6 flex flex-wrap gap-3">@include('partials.badges-stores')</div>
      </div>
    </div>
  </div>
</section>

<!-- 3. Attestations et documents -->
<section id="attestations" class="scroll-mt-24 py-8 md:py-16">
  <div class="wrap">
    <h2 class="flex items-center gap-3 text-[24px] font-semibold leading-tight tracking-[-.02em] text-ink md:gap-4 md:text-[34px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white md:h-11 md:w-11 md:text-[20px]">3</span>Attestations et documents, en agence</h2>
    <ul class="mt-5 grid gap-2.5 sm:grid-cols-2 md:mt-9 md:gap-5 lg:grid-cols-3">
      @foreach ($attestations as $attestation)
        <li class="flex items-center gap-3 rounded-[18px] bg-mint-soft p-3 text-[15px] font-semibold text-ink"><span class="grid h-14 w-14 shrink-0 place-items-center rounded-full bg-white"><img src="{{ asset('images/pictos/contrat.webp') }}" alt="" class="h-10 w-10" loading="lazy"></span>{{ $attestation }}</li>
      @endforeach
    </ul>
    <p class="mt-5 text-[13px] text-muted">Aussi : relevés, RIB, ordres de paiement, carnets, dépôt de chèques.</p>
  </div>
</section>

<!-- 4. Frais du compte et des services (écran Conditions tarifaires) -->
@bloc('conditions-tarifaires', ['rubrique' => 'services', 'titre' => '4', 'fond' => 'vert'])

<!-- 5. Un conseiller vous rappelle -->
@include('partials.bandeau-conseiller')

@bloc('formulaire-signaler', ['numero' => '5'])
@bloc('formulaire-contact', ['numero' => '6'])
@endsection
