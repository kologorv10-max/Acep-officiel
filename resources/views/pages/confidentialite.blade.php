{{-- Politique de confidentialité : page absente de la maquette. Textes et durées de conservation repris du projet
     Acep-Burkina (durées « proposées » tant que le référent conformité d'ACEP ne les a pas validées). --}}
@extends('layouts.site')

@section('titre', 'Confidentialité — ACEP Burkina')
@section('description', 'Comment ACEP Burkina utilise et protège les données que vous transmettez par le site : finalités, durées de conservation, cookies, vos droits.')
@section('rubrique', '')

@php
  $durees = [
      ['Demandes de rappel (y compris après une simulation), de crédit et d’ouverture de compte', '24 mois après le dernier contact'],
      ['Messages de contact', '12 mois après le dernier échange'],
      ['Candidatures', '24 mois après le dépôt'],
      ['Questions posées à l’assistant du site', '12 mois'],
      ['Réclamations', 'Durée fixée par la réglementation applicable'],
      ['Statistiques de fréquentation (anonymes)', '25 mois'],
      ['Sauvegardes du site', '6 mois au plus'],
  ];
@endphp

@section('contenu')
@include('partials.bandeau', ['image' => 'siege_n-800.webp', 'page' => 'Confidentialité', 'surtitre' => 'Informations légales', 'titre' => 'Politique de confidentialité', 'raccourcis' => [["/mentions-legales", "contrat", "Mentions légales"], ["/contact", "courrier", "Nous écrire"]]])
<section class="py-8 md:py-16"><div class="wrap max-w-[860px] space-y-10 text-[15px] leading-relaxed text-muted">
  <div><h2 class="flex items-center gap-3 text-[22px] font-semibold leading-tight tracking-[-.02em] text-ink md:text-[26px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white">1</span>Les données que nous recevons</h2><p class="mt-3">Uniquement celles que vous nous transmettez par les formulaires du site : demande de rappel, demande de crédit ou d’ouverture de compte, contact, signalement d’un problème, candidature. Si vous demandez à être rappelé depuis un simulateur, la simulation affichée (produit, montants, durée et résultat estimé) est jointe à votre demande, avec votre accord, pour que le conseiller la connaisse avant de vous appeler. Les questions posées à l’assistant du site sont enregistrées sans votre nom, sans adresse e-mail ni numéro de téléphone (retirés automatiquement), pour améliorer les réponses de la FAQ.</p></div>
  <div><h2 class="flex items-center gap-3 text-[22px] font-semibold leading-tight tracking-[-.02em] text-ink md:text-[26px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white">2</span>À quoi elles servent</h2><p class="mt-3">À traiter votre demande et à vous recontacter. Elles ne sont jamais vendues ni cédées. Elles sont traitées conformément à la réglementation nationale, au cadre de l’UEMOA et aux bonnes pratiques du RGPD.</p></div>
  <div><h2 class="flex items-center gap-3 text-[22px] font-semibold leading-tight tracking-[-.02em] text-ink md:text-[26px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white">3</span>Durées de conservation proposées</h2>
    <div class="mt-4 overflow-x-auto rounded-2xl border border-black/[.07]"><table class="w-full text-left text-[14px]"><thead class="bg-mint-soft text-ink"><tr><th class="px-4 py-3 font-semibold">Données</th><th class="px-4 py-3 font-semibold">Durée</th></tr></thead><tbody class="divide-y divide-black/5 bg-white">@foreach ($durees as [$donnees, $duree])<tr><td class="px-4 py-3">{{ $donnees }}</td><td class="px-4 py-3">{{ $duree }}</td></tr>@endforeach</tbody></table></div>
    <p class="mt-3 text-[13px]">Au-delà, les données sont supprimées automatiquement.</p></div>
  <div><h2 class="flex items-center gap-3 text-[22px] font-semibold leading-tight tracking-[-.02em] text-ink md:text-[26px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white">4</span>Cookies</h2><p class="mt-3">Le site ne dépose aucun cookie de mesure d’audience. Il compte lui-même les pages consultées pour établir des statistiques de fréquentation anonymes (page, jour, type d’appareil, site d’où vous venez) : aucun cookie, aucun service extérieur, et votre adresse IP n’est pas conservée. Il utilise seulement des cookies techniques indispensables (session, sécurité des formulaires). La carte des agences charge ses fonds de carte chez OpenStreetMap ou Esri (selon le fond choisi), qui reçoivent l’adresse IP de votre navigateur. Les formulaires sont protégés contre les envois automatiques par Cloudflare Turnstile, qui reçoit des informations techniques sur votre navigateur (adresse IP, caractéristiques du navigateur) ; vos réponses aux formulaires ne lui sont pas transmises. Une vidéo placée dans une page (YouTube ou Vimeo) ne se charge qu’au clic sur « Lire la vidéo » : à ce moment seulement, son hébergeur reçoit l’adresse IP de votre navigateur (YouTube en mode « confidentialité renforcée », Vimeo sans suivi).</p></div>
  <div><h2 class="flex items-center gap-3 text-[22px] font-semibold leading-tight tracking-[-.02em] text-ink md:text-[26px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white">5</span>Vos droits</h2><p class="mt-3">Vous pouvez demander l’accès à vos données, leur rectification ou leur suppression, ou vous opposer à leur traitement, en écrivant à <a href="mailto:@jeton('email')" class="font-semibold text-brand">@jeton('email')</a>. Précisez l’adresse électronique ou le numéro de téléphone indiqué dans vos demandes ; une preuve d’identité pourra vous être demandée. Nous vous répondons dans un délai d’un mois.</p><p class="mt-3">Si vous estimez que vos droits ne sont pas respectés, vous pouvez saisir la Commission de l’Informatique et des Libertés (CIL) du Burkina Faso.</p></div>
</div></section>
@endsection
