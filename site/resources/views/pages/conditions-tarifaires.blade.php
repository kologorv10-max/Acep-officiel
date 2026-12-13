{{-- Conditions tarifaires : page absente de la maquette. Reprise fidèle des « Conditions débitrices et créditrices
     ACEP-Burkina SA » signées le 06/01/2025 (PDF du dossier partagé, confirmé par ACEP le 13/12/2026 ; aussi dans
     Documents). Montants hors taxes sauf mention TTC. « SMA Banking » du PDF écrit « SMS Banking ». --}}
@extends('layouts.site')

@section('titre', 'Conditions tarifaires — ACEP Burkina')
@section('description', 'Conditions débitrices et créditrices d’ACEP Burkina en vigueur depuis le 6 janvier 2025 : compte, crédit, épargne, cautions, attestations, Mobile Money.')
@section('rubrique', '')

@php
  $rubriques = [
      ['compte', '1', 'Gestion du compte', 'wallet'],
      ['credit', '2', 'Gestion du crédit', 'coins'],
      ['epargne-terme', '3', 'Épargne à terme', 'hourglass'],
      ['epargne-specifique', '4', 'Épargne spécifique', 'landmark'],
      ['engagements', '5', 'Engagements par signature', 'shield-check'],
      ['attestations', '6', 'Attestations', 'file-text'],
      ['autres', '7', 'Autres services', 'smartphone'],
  ];
  $compte = [
      ['Frais d’ouverture de compte', '3 000 F CFA'],
      ['Frais de tenue de compte mensuels + SMS Banking — TPE', '1 000 F CFA'],
      ['Frais de tenue de compte mensuels + SMS Banking — PME', '3 000 F CFA'],
      ['Coût du livret', '500 F CFA'],
      ['Dépôt initial à l’ouverture (TPE et PME)', '3 000 F CFA'],
      ['Relevé de compte (à la demande)', '4 237 F CFA'],
      ['Relevé d’identité bancaire (RIB)', '2 119 F CFA'],
      ['Ordre de paiement (procuration) — 25 feuillets', '1 271 F CFA'],
      ['Ordre de paiement (procuration) — 50 feuillets', '2 119 F CFA'],
  ];
  $credit = [
      ['Taux d’intérêt mensuel — Crédit TPE (dégressif)', '1,7867 %', '/produits/credit-tpe'],
      ['Taux d’intérêt mensuel — Crédit TPE Plus (dégressif)', '1,7867 %', '/produits/credit-tpe-plus'],
      ['Frais de gestion — TPE et TPE Plus, crédit sur 3 mois', '0,25 %', null],
      ['Frais de gestion — TPE et TPE Plus, crédit sur 6 mois', '0,5 %', null],
      ['Frais de gestion — TPE et TPE Plus, crédit sur 12 mois', '1 %', null],
      ['Frais de gestion — TPE et TPE Plus, crédit sur 18 mois', '1,5 %', null],
      ['Taux d’intérêt mensuel — Crédit PME (dégressif)', '1,483 %', '/produits/credit-pme'],
      ['Frais de gestion — Crédit PME', '1,06 %', null],
      ['Commission — Crédit Flash', '6 %', null],
      ['Taux d’intérêt mensuel — renouvellement automatique (RA)', '1,06 %', null],
      ['Frais de gestion — renouvellement automatique (RA)', '1 %', null],
      ['Taux d’intérêt — crédit logement', '9 % l’an', null],
      ['Frais de gestion — crédit logement', '1 %', null],
  ];
  $terme = [
      ['Durée minimum', '3 mois'],
      ['Montant minimum', '100 000 F CFA'],
      ['Taux d’intérêt', 'Entre 4 % et 8 %, négociable en fonction du montant et de la durée'],
  ];
  // [nom, fiche, dépôt initial minimum, dépôt mensuel minimum, durée, taux annuel]
  $specifique = [
      ['M’Beog Neere', '/produits/epargne-education', '5 000 F CFA', '—', '9 mois minimum', '4 %'],
      ['Djigui', '/produits/epargne-projet', '10 000 F CFA', '—', '6 mois minimum', '3,5 %'],
      ['M’Roogo', '/produits/epargne-logement', '25 000 F CFA', '10 000 F CFA', '3 ans minimum', '4 %'],
      ['Pèlerinage', '/produits/epargne-pelerinage', '25 000 F CFA', '10 000 F CFA', '6 à 24 mois', '3,5 %'],
      ['Sounoogo', '/produits/epargne-sounoogo', '5 000 F CFA', '—', '6 à 12 mois', '3,5 %'],
  ];
  $bareme = [
      ['Moins de 500 000 F CFA', '3 %'],
      ['De 500 000 à 1 000 000 F CFA', '2,75 %'],
      ['Plus de 1 000 000 et jusqu’à 2 000 000 F CFA', '2,25 %'],
      ['Plus de 2 000 000 et jusqu’à 5 000 000 F CFA', '1,75 %'],
      ['Plus de 5 000 000 F CFA', '1,5 %'],
  ];
  // [caution, frais, plafond]
  $cautions = [
      ['Caution de soumission', 'Frais fixes de 10 000 F CFA, plus 10 000 F CFA par lot pour un montant jusqu’à 1 000 000 F CFA, ou 15 000 F CFA par lot de 1 000 001 à 10 000 000 F CFA', '10 000 000 F CFA'],
      ['Caution de bonne exécution', 'Frais fixes de 10 000 F CFA + frais proportionnels selon le barème ci-dessous', '10 000 000 F CFA'],
      ['Caution d’avance de démarrage', 'Frais fixes de 10 000 F CFA + frais proportionnels selon le barème ci-dessous + dépôt de 2 % du capital', '50 000 000 F CFA'],
      ['Caution de retenue de garantie', 'Frais fixes de 10 000 F CFA + frais proportionnels selon le barème ci-dessous', '10 000 000 F CFA'],
  ];
  $attestations = [
      ['Attestation de capacité financière', '25 000 F CFA'],
      ['Garantie financière', '0,75 % du montant de la garantie (plafond de 50 000 000 F CFA)'],
      ['Attestation de dépôt de capital', 'Forfait de 5 000 F CFA + dépôt (non rémunéré) du capital en numéraire'],
  ];
  $autres = [
      ['Dépôt via Moov Money (TTC)', '1 % du montant du dépôt ; 200 F CFA si le dépôt est inférieur ou égal à 20 000 F CFA'],
      ['Dépôt via Orange Money (TTC)', '1 % du montant du dépôt, à partir de 20 001 F CFA'],
  ];
  $th = 'px-4 py-3 font-semibold';
  $td = 'px-4 py-3 align-top';
@endphp

@section('contenu')
@include('partials.bandeau', ['image' => 'siege_n-800.webp', 'page' => 'Conditions tarifaires', 'surtitre' => 'Tarifs', 'titre' => 'Nos conditions', 'titreMint' => 'tarifaires', 'intro' => 'Toutes nos conditions débitrices et créditrices, en vigueur depuis le 6 janvier 2025. Montants hors taxes, sauf mention TTC.', 'boutons' => [['Télécharger le PDF signé', url('/documents/conditions-tarifaires-2025/telecharger'), 'download', 'mint'], ['Simuler mon crédit', url('/credit#simulateur'), 'calculator', 'contour']]])

<section class="py-9"><div class="wrap max-w-[960px]">
  <nav aria-label="Rubriques des conditions tarifaires" class="rounded-[22px] bg-cream p-5 md:p-6"><p class="text-[13px] font-semibold uppercase tracking-[.08em] text-brand">Rubriques</p>
    <ol class="mt-3 grid gap-2 text-[14.5px] sm:grid-cols-2 md:grid-cols-3">@foreach ($rubriques as [$ancre, $numero, $nom, $ico])<li><a href="#{{ $ancre }}" class="flex items-center gap-2.5 rounded-xl px-2 py-1.5 font-medium text-ink hover:bg-white hover:text-brand"><span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white text-brand"><i class="ico " data-icon="{{ $ico }}"></i></span>{{ $numero }}. {{ $nom }}</a></li>@endforeach</ol>
  </nav>

  <div class="mt-10 space-y-12 text-[15px] leading-relaxed text-muted">
    <div id="compte" class="scroll-mt-24"><h2 class="text-[22px] font-semibold text-ink md:text-[26px]">1. Gestion du compte</h2>
      <div class="mt-4 overflow-x-auto rounded-2xl border border-black/[.07]"><table class="w-full text-left text-[14px]"><thead class="bg-mint-soft text-ink"><tr><th scope="col" class="{{ $th }}">Prestation</th><th scope="col" class="{{ $th }} text-right">Tarif (HT)</th></tr></thead><tbody class="divide-y divide-black/5 bg-white">@foreach ($compte as [$libelle, $tarif])<tr><td class="{{ $td }}">{{ $libelle }}</td><td class="{{ $td }} whitespace-nowrap text-right font-semibold text-ink">{{ $tarif }}</td></tr>@endforeach</tbody></table></div>
    </div>

    <div id="credit" class="scroll-mt-24"><h2 class="text-[22px] font-semibold text-ink md:text-[26px]">2. Gestion du crédit</h2>
      <p class="mt-3">Les taux d’intérêt mensuels sont dégressifs : ils s’appliquent au capital restant dû. Les frais de gestion des crédits TPE et TPE Plus dépendent de la durée du crédit.</p>
      <div class="mt-4 overflow-x-auto rounded-2xl border border-black/[.07]"><table class="w-full text-left text-[14px]"><thead class="bg-mint-soft text-ink"><tr><th scope="col" class="{{ $th }}">Condition</th><th scope="col" class="{{ $th }} text-right">Taux (HT)</th></tr></thead><tbody class="divide-y divide-black/5 bg-white">@foreach ($credit as [$libelle, $tarif, $fiche])<tr><td class="{{ $td }}">@if ($fiche)<a href="{{ url($fiche) }}" class="font-medium text-brand underline decoration-brand/30 underline-offset-2 hover:decoration-brand">{{ $libelle }}</a>@else{{ $libelle }}@endif</td><td class="{{ $td }} whitespace-nowrap text-right font-semibold text-ink">{{ $tarif }}</td></tr>@endforeach</tbody></table></div>
    </div>

    <div id="epargne-terme" class="scroll-mt-24"><h2 class="text-[22px] font-semibold text-ink md:text-[26px]">3. Épargne à terme</h2>
      <p class="mt-3">Le <a href="{{ url('/produits/depot-a-terme') }}" class="font-semibold text-brand underline">dépôt à terme</a> fait fructifier une somme bloquée pour une durée choisie.</p>
      <div class="mt-4 overflow-x-auto rounded-2xl border border-black/[.07]"><table class="w-full text-left text-[14px]"><thead class="bg-mint-soft text-ink"><tr><th scope="col" class="{{ $th }}">Condition</th><th scope="col" class="{{ $th }} text-right">Valeur</th></tr></thead><tbody class="divide-y divide-black/5 bg-white">@foreach ($terme as [$libelle, $valeur])<tr><td class="{{ $td }}">{{ $libelle }}</td><td class="{{ $td }} text-right font-semibold text-ink">{{ $valeur }}</td></tr>@endforeach</tbody></table></div>
    </div>

    <div id="epargne-specifique" class="scroll-mt-24"><h2 class="text-[22px] font-semibold text-ink md:text-[26px]">4. Épargne spécifique</h2>
      <p class="mt-3">Comptes d’épargne bloqués pour un objectif précis. Taux d’intérêt annuels.</p>
      <div class="mt-4 overflow-x-auto rounded-2xl border border-black/[.07]"><table class="w-full min-w-[640px] text-left text-[14px]"><thead class="bg-mint-soft text-ink"><tr><th scope="col" class="{{ $th }}">Épargne</th><th scope="col" class="{{ $th }}">Dépôt initial minimum</th><th scope="col" class="{{ $th }}">Dépôt mensuel minimum</th><th scope="col" class="{{ $th }}">Durée</th><th scope="col" class="{{ $th }} text-right">Taux annuel</th></tr></thead><tbody class="divide-y divide-black/5 bg-white">@foreach ($specifique as [$nom, $fiche, $initial, $mensuel, $duree, $taux])<tr><th scope="row" class="{{ $td }} font-semibold"><a href="{{ url($fiche) }}" class="text-brand underline decoration-brand/30 underline-offset-2 hover:decoration-brand">{{ $nom }}</a></th><td class="{{ $td }}">{{ $initial }}</td><td class="{{ $td }}">{{ $mensuel }}</td><td class="{{ $td }}">{{ $duree }}</td><td class="{{ $td }} text-right font-semibold text-ink">{{ $taux }}</td></tr>@endforeach</tbody></table></div>
      <p class="mt-2 text-[13px]">Type de compte : bloqué pour les cinq épargnes.</p>
    </div>

    <div id="engagements" class="scroll-mt-24"><h2 class="text-[22px] font-semibold text-ink md:text-[26px]">5. Engagements par signature</h2>
      <p class="mt-3">Cautions délivrées pour vos marchés publics et privés. Voir aussi notre fiche <a href="{{ url('/produits/cautions') }}" class="font-semibold text-brand underline">Cautions et garanties</a>.</p>
      <div class="mt-4 overflow-x-auto rounded-2xl border border-black/[.07]"><table class="w-full min-w-[560px] text-left text-[14px]"><thead class="bg-mint-soft text-ink"><tr><th scope="col" class="{{ $th }}">Caution</th><th scope="col" class="{{ $th }}">Frais</th><th scope="col" class="{{ $th }} text-right">Plafond</th></tr></thead><tbody class="divide-y divide-black/5 bg-white">@foreach ($cautions as [$nom, $frais, $plafond])<tr><th scope="row" class="{{ $td }} font-semibold text-ink">{{ $nom }}</th><td class="{{ $td }}">{{ $frais }}</td><td class="{{ $td }} whitespace-nowrap text-right font-semibold text-ink">{{ $plafond }}</td></tr>@endforeach</tbody></table></div>
      <h3 class="mt-6 text-[17px] font-semibold text-ink">Barème des frais proportionnels</h3>
      <p class="mt-1">Cautions de bonne exécution, d’avance de démarrage et de retenue de garantie, selon le montant de la caution.</p>
      <div class="mt-3 overflow-x-auto rounded-2xl border border-black/[.07] md:max-w-[620px]"><table class="w-full text-left text-[14px]"><thead class="bg-mint-soft text-ink"><tr><th scope="col" class="{{ $th }}">Montant de la caution</th><th scope="col" class="{{ $th }} text-right">Frais (HT)</th></tr></thead><tbody class="divide-y divide-black/5 bg-white">@foreach ($bareme as [$montant, $taux])<tr><td class="{{ $td }}">{{ $montant }}</td><td class="{{ $td }} whitespace-nowrap text-right font-semibold text-ink">{{ $taux }}</td></tr>@endforeach</tbody></table></div>
    </div>

    <div id="attestations" class="scroll-mt-24"><h2 class="text-[22px] font-semibold text-ink md:text-[26px]">6. Attestations</h2>
      <p class="mt-3">Voir aussi notre fiche <a href="{{ url('/produits/attestations') }}" class="font-semibold text-brand underline">Attestations</a>.</p>
      <div class="mt-4 overflow-x-auto rounded-2xl border border-black/[.07]"><table class="w-full text-left text-[14px]"><thead class="bg-mint-soft text-ink"><tr><th scope="col" class="{{ $th }}">Attestation</th><th scope="col" class="{{ $th }} text-right">Tarif (HT)</th></tr></thead><tbody class="divide-y divide-black/5 bg-white">@foreach ($attestations as [$libelle, $tarif])<tr><td class="{{ $td }}">{{ $libelle }}</td><td class="{{ $td }} text-right font-semibold text-ink">{{ $tarif }}</td></tr>@endforeach</tbody></table></div>
    </div>

    <div id="autres" class="scroll-mt-24"><h2 class="text-[22px] font-semibold text-ink md:text-[26px]">7. Autres services</h2>
      <p class="mt-3">Dépôts sur votre compte ACEP depuis votre téléphone. Voir aussi notre fiche <a href="{{ url('/produits/mobile-money') }}" class="font-semibold text-brand underline">Mobile Money</a>.</p>
      <div class="mt-4 overflow-x-auto rounded-2xl border border-black/[.07]"><table class="w-full text-left text-[14px]"><thead class="bg-mint-soft text-ink"><tr><th scope="col" class="{{ $th }}">Service</th><th scope="col" class="{{ $th }} text-right">Tarif (TTC)</th></tr></thead><tbody class="divide-y divide-black/5 bg-white">@foreach ($autres as [$libelle, $tarif])<tr><td class="{{ $td }}">{{ $libelle }}</td><td class="{{ $td }} text-right font-semibold text-ink">{{ $tarif }}</td></tr>@endforeach</tbody></table></div>
    </div>

    <p class="rounded-2xl bg-cream px-5 py-4 text-[13.5px]">Conditions fixées à Ouagadougou le 6 janvier 2025 par ACEP Burkina SA, membre du Groupe ACEP. Pour toute question sur ces tarifs, <a href="{{ url('/contact') }}" class="font-semibold text-brand underline">contactez-nous</a> ou rendez-vous dans l’une de nos <a href="{{ url('/agences') }}" class="font-semibold text-brand underline">agences</a>.</p>
  </div>
</div></section>
@endsection
