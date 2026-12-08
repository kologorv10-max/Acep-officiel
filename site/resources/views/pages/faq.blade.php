{{-- Questions fréquentes : page absente de la maquette, dessinée avec ses éléments (bandeau, accordéons, filtres et
     recherche du script commun : data-filter-scope). Questions reprises de la maquette et de acep-bf.com ; en base à l'étape 3. --}}
@extends('layouts.site')

@section('titre', 'Questions fréquentes — ACEP Burkina')
@section('description', 'Crédit, épargne, compte, services, agences, réclamations : les réponses aux questions les plus fréquentes des clients d’ACEP Burkina.')
@section('rubrique', '')

@php
  $themes = ['credit' => 'Crédit', 'epargne' => 'Épargne et compte', 'services' => 'Services', 'agences' => 'Agences', 'demandes' => 'Demandes et réclamations'];
  $questions = [
      ['credit', 'id-card', 'Qui peut obtenir un crédit ACEP ?', 'Il faut être de nationalité burkinabè, résider au Burkina Faso et exercer une activité rentable depuis au moins un an, dans un local. Le crédit est direct, sans épargne préalable.'],
      ['credit', 'coins', 'Quels montants puis-je emprunter ?', 'Le Crédit TPE démarre à 100 000 FCFA, le Crédit TPE Plus à 15 000 000 FCFA et le Crédit PME va jusqu’à 100 millions FCFA.'],
      ['credit', 'wallet', 'Faut-il épargner avant d’emprunter ?', 'Non. Le crédit ACEP est direct, sans épargne préalable.'],
      ['credit', 'pen-line', 'ACEP propose-t-elle des cautions pour les marchés ?', 'Oui : caution de soumission, de bonne fin d’exécution et de retenue de garantie, pour les marchés publics et privés.'],
      ['credit', 'hourglass', 'Combien de temps prend l’étude de mon dossier ?', 'Le délai dépend du produit et des pièces fournies. Il vous est annoncé par votre conseiller dès le dépôt de la demande.'],
      ['credit', 'shield-check', 'Quelles garanties sont demandées ?', 'Elles varient selon le montant et la durée, et vous sont précisées par votre conseiller avant le dépôt de votre demande.'],
      ['epargne', 'id-card', 'Quelles pièces faut-il pour ouvrir un compte ?', 'Pour une personne physique : CNIB ou passeport, 3 photos d’identité, registre de commerce et IFU, justificatif de domicile et extrait d’acte de naissance. Les personnes morales fournissent aussi les statuts, le RCCM et le PV de l’assemblée constitutive.'],
      ['epargne', 'wallet', 'Quels sont les taux de vos produits d’épargne ?', 'Dépôt à terme : jusqu’à 8 % l’an. Épargne Éducation M’Beog Neere et Épargne Logement M’Roogo : 4 %. Épargne Projet Djigui : 3,5 %.'],
      ['epargne', 'coins', 'À partir de combien puis-je épargner ?', 'L’Épargne Éducation M’Beog Neere démarre à 5 000 F et l’Épargne Logement M’Roogo à 10 000 F.'],
      ['epargne', 'calendar', 'Comment fonctionne le dépôt à terme ?', 'Vous placez un montant sur une durée déterminée. À l’échéance, vous récupérez votre capital augmenté des intérêts, selon le barème en vigueur à la souscription.'],
      ['services', 'message-square', 'Comment consulter mon solde par SMS ?', 'Envoyez en majuscules SOLDE au 53 11 11 11 pour recevoir la situation de votre compte (service SMS Banking).'],
      ['services', 'smartphone', 'Puis-je rembourser mes échéances par Mobile Money ?', 'Oui. Depuis août 2022, vous pouvez rembourser vos échéances et épargner via Moov Money, sans vous déplacer en agence.'],
      ['services', 'file-text', 'Comment obtenir une attestation ?', 'Attestations de capacité financière, de garantie financière, de dépôt de capital, de compte ou de non-engagement : demandez-les dans votre agence.'],
      ['agences', 'clock', 'Quels sont vos horaires ?', 'Nos 11 agences sont ouvertes du lundi au vendredi, de 7h30 à 16h00.'],
      ['agences', 'map-pin', 'Où se trouvent vos agences ?', 'À Ouagadougou (6 agences, dont le siège à Koulouba), à Bobo-Dioulasso (2), à Koudougou, à Kaya et à Ouahigouya.'],
      ['demandes', 'phone-incoming', 'Comment être rappelé par un conseiller ?', 'Cliquez sur « Être rappelé », indiquez votre nom, votre téléphone et votre activité : un conseiller vous appelle.'],
      ['demandes', 'file-search', 'Comment suivre l’avancement de ma demande ?', 'Vous recevez un numéro de dossier ; saisissez-le dans « Suivre ma demande ». Votre conseiller vous recontacte.'],
      ['demandes', 'alert-circle', 'Comment déposer une réclamation ?', 'Par le formulaire « Signaler un problème », en agence ou par téléphone au +226 25 41 49 31. Un numéro de suivi vous est attribué.'],
  ];
@endphp

@section('contenu')
@include('partials.bandeau', ['image' => 'dedans_acep-1550x700.webp', 'page' => 'Questions fréquentes', 'surtitre' => 'FAQ', 'titre' => 'Vos questions,', 'titreMint' => 'nos réponses', 'intro' => 'Crédit, épargne, services, agences, réclamations : les réponses aux questions qu’on nous pose le plus souvent.'])

<section class="py-9"><div class="wrap grid gap-6 lg:grid-cols-[320px_1fr]" data-filter-scope>
  <div class="lg:sticky lg:top-24 lg:self-start">
    <label class="flex items-center gap-2.5 rounded-2xl border border-black/10 bg-white px-4 py-3 text-[14px] shadow-card focus-within:border-brand"><i class="ico text-muted" data-icon="search"></i><span class="sr-only">Rechercher une question</span><input type="search" data-search placeholder="Rechercher : crédit, solde, horaires…" class="w-full bg-transparent outline-none"></label>
    <div class="mt-4 flex flex-wrap gap-2" role="group" aria-label="Thèmes"><button type="button" data-filter="all" class="min-h-[40px] rounded-full px-4 text-[13px] font-medium">Toutes <span class="opacity-70">({{ count($questions) }})</span></button>@foreach ($themes as $cle => $libelle)<button type="button" data-filter="{{ $cle }}" class="min-h-[40px] rounded-full px-4 text-[13px] font-medium">{{ $libelle }}</button>@endforeach</div>
    <div class="mt-5 rounded-[24px] bg-mint-soft p-5"><p class="text-[15px] font-semibold">Encore une question ?</p><p class="mt-1 text-[13px] text-muted">Lun – ven · 7h30 – 16h00</p><div class="mt-4 flex flex-wrap gap-2"><a href="https://wa.me/22666127979" target="_blank" rel="noopener" class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full bg-brand px-4 text-[13px] font-semibold text-white"><i class="ico " data-icon="message-circle"></i>WhatsApp</a><a href="tel:+22625414931" class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full bg-white px-4 text-[13px] font-semibold text-brand"><i class="ico " data-icon="phone"></i>+226 25 41 49 31</a></div></div>
  </div>
  <div>
    <p class="mb-3 text-[13px] text-muted" aria-live="polite"><span data-count>{{ count($questions) }}</span> question(s)</p>
    <div data-acc-group class="space-y-2.5">@foreach ($questions as $n => [$theme, $i, $question, $reponse])<div data-acc data-tags="{{ $theme }}" data-open="{{ $n === 0 ? 'true' : 'false' }}" class="rounded-2xl border border-black/[.07] bg-white"><button type="button" class="acc-btn flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-[15px] font-semibold" aria-expanded="{{ $n === 0 ? 'true' : 'false' }}"><span class="flex items-center gap-3"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-mint-soft text-brand"><i class="ico " data-icon="{{ $i }}"></i></span>{{ $question }}</span><i class="ico acc-chev text-brand transition-transform" data-icon="chevron-down"></i></button><div class="acc-panel"><div><p class="px-5 pb-5 pl-[68px] text-[14px] leading-relaxed text-muted">{{ $reponse }}</p></div></div></div>@endforeach</div>
    <p data-empty hidden class="rounded-2xl bg-cream p-5 text-[14px]">Aucune question ne correspond. <a href="{{ url('/contact') }}" class="font-semibold text-brand underline">Posez-nous la vôtre</a>.</p>
  </div>
</div></section>
@endsection
