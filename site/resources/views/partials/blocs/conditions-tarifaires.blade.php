{{--
  Bloc « Conditions tarifaires » (écran Contenus › Conditions tarifaires) :
  - presentation « section » : une section avec le titre de la rubrique (ou « Conditions tarifaires » sur une fiche) et
    ses tableaux ; option produit = seulement les lignes de cette fiche (rien si elle n'en a aucune) ;
  - presentation « complete » : toutes les conditions, avec le sommaire (page /conditions-tarifaires).
  Titre numéroté comme les pages Crédit, Épargne et Services (option titre), fond blanc ou vert d'eau (option fond).
--}}
@php
  use App\Models\ConditionTarifaire;
  $complete = $options['presentation'] === 'complete';
  $produit = $complete ? '' : $options['produit'];
  $rubrique = ConditionTarifaire::RUBRIQUES[$options['rubrique']] ?? ConditionTarifaire::RUBRIQUES['credit'];
  $tableaux = ConditionTarifaire::tableaux($complete || $produit ? array_keys(ConditionTarifaire::TABLEAUX) : $rubrique[1], $produit ?: null);
  $depuis = ConditionTarifaire::enVigueurDepuis();
  $pdf = \App\Models\Document::query()->publies()->where('slug', 'like', 'conditions-tarifaires%')->get()->first(fn ($d) => $d->fichierPresent());
  $titre = $produit ? 'Conditions tarifaires' : $rubrique[0];
  $numero = $options['titre'];
@endphp
@if ($tableaux)
@if ($complete)
@php
  // Rubriques de la page complète : ancre => [numéro, titre, icône, tableaux, introduction (HTML)]
  $lien = fn (string $chemin, string $texte) => '<a href="'.e(url($chemin)).'" class="font-semibold text-brand underline">'.e($texte).'</a>';
  $rubriques = [
      'compte' => ['Gestion du compte', 'wallet', ['compte'], ''],
      'credit' => ['Gestion du crédit', 'coins', ['credit'], 'Les taux d’intérêt mensuels sont dégressifs : ils s’appliquent au capital restant dû. Les frais de gestion des crédits TPE et TPE Plus dépendent de la durée du crédit.'],
      'epargne-terme' => ['Épargne à terme', 'hourglass', ['epargne_terme'], 'Le '.$lien('/produits/depot-a-terme', 'dépôt à terme').' fait fructifier une somme bloquée pour une durée choisie.'],
      'epargne-specifique' => ['Épargne spécifique', 'landmark', ['epargne_specifique'], 'Comptes d’épargne bloqués pour un objectif précis. Taux d’intérêt annuels.'],
      'engagements' => ['Engagements par signature', 'shield-check', ['cautions', 'bareme'], 'Cautions délivrées pour vos marchés publics et privés. Voir aussi notre fiche '.$lien('/produits/cautions', 'Cautions et garanties').'.'],
      'attestations' => ['Attestations', 'file-text', ['attestations'], 'Voir aussi notre fiche '.$lien('/produits/attestations', 'Attestations').'.'],
      'autres' => ['Autres services', 'smartphone', ['mobile'], 'Dépôts sur votre compte ACEP depuis votre téléphone. Voir aussi notre fiche '.$lien('/produits/mobile-money', 'Mobile Money').'.'],
  ];
  $rubriques = array_filter($rubriques, fn ($r) => array_intersect($r[2], array_keys($tableaux)));
@endphp
<section class="py-9"><div class="wrap max-w-[960px]">
  <nav aria-label="Rubriques des conditions tarifaires" class="rounded-[22px] bg-cream p-5 md:p-6"><p class="text-[13px] font-semibold uppercase tracking-[.08em] text-brand">Rubriques</p>
    <ol class="mt-3 grid gap-2 text-[14.5px] sm:grid-cols-2 md:grid-cols-3">@foreach (array_values($rubriques) as $n => [$nom, $ico])<li><a href="#{{ array_keys($rubriques)[$n] }}" class="flex items-center gap-2.5 rounded-xl px-2 py-1.5 font-medium text-ink hover:bg-white hover:text-brand"><span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white text-brand"><i class="ico " data-icon="{{ $ico }}"></i></span>{{ $n + 1 }}. {{ $nom }}</a></li>@endforeach</ol>
  </nav>
  <div class="mt-10 space-y-12 text-[15px] leading-relaxed text-muted">
    @foreach (array_values($rubriques) as $n => [$nom, $ico, $liste, $intro])
    <div id="{{ array_keys($rubriques)[$n] }}" class="scroll-mt-24"><h2 class="text-[22px] font-semibold text-ink md:text-[26px]">{{ $n + 1 }}. {{ $nom }}</h2>
      @if ($intro)<p class="mt-3">{!! $intro !!}</p>@endif
      @foreach ($liste as $t)@if (isset($tableaux[$t]))
        @include('partials.tarifs.tableau', ['tableau' => $t, 'lignes' => $tableaux[$t], 'produit' => '', 'intertitre' => $t === 'bareme' ? 'Barème des frais proportionnels' : null])
        @if ($t === 'bareme')<p class="mt-2 text-[13px]">Cautions de bonne exécution, d’avance de démarrage et de retenue de garantie, selon le montant de la caution.</p>@endif
        @if ($t === 'epargne_specifique')<p class="mt-2 text-[13px]">Type de compte : bloqué.</p>@endif
      @endif @endforeach
    </div>
    @endforeach
    <p class="rounded-2xl bg-cream px-5 py-4 text-[13.5px]">Conditions fixées par ACEP Burkina SA, membre du Groupe ACEP{{ $depuis ? ', en vigueur depuis le '.$depuis : '' }}. Montants hors taxes, sauf mention TTC. Pour toute question sur ces tarifs, {!! $lien('/contact', 'contactez-nous') !!} ou rendez-vous dans l’une de nos {!! $lien('/agences', 'agences') !!}.</p>
  </div>
</div></section>
@else
<section id="conditions" class="scroll-mt-24 py-8 md:py-16{{ $options['fond'] === 'vert' ? ' bg-mint-soft' : '' }}"><div class="wrap">
  @if ($numero === 'aucun')
  <p class="eyebrow text-brand-deep">Tarifs</p><h2 class="mt-2 text-[24px] font-semibold leading-[1.12] tracking-[-.02em] text-ink md:text-[36px]">{{ $titre }}</h2>
  @else
  <h2 class="flex items-center gap-3 text-[24px] font-semibold leading-tight tracking-[-.02em] text-ink md:gap-4 md:text-[34px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white md:h-11 md:w-11 md:text-[20px]">{{ $numero }}</span>{{ $titre }}</h2>
  @endif
  <p class="mt-3 max-w-[760px] text-[14px] leading-relaxed text-muted md:mt-4 md:text-[15px]">{{ $depuis ? 'Conditions en vigueur depuis le '.$depuis.'. ' : '' }}Montants hors taxes, sauf mention TTC.@if (isset($tableaux['credit'])) Taux d’intérêt mensuels dégressifs, calculés sur le capital restant dû.@endif</p>
  <div class="max-w-[960px]">
    @foreach ($tableaux as $t => $lignes)
      @include('partials.tarifs.tableau', ['tableau' => $t, 'lignes' => $lignes, 'produit' => $produit, 'fond' => $options['fond'], 'intertitre' => count($tableaux) > 1 ? ConditionTarifaire::TABLEAUX[$t][0] : null])
      @if ($t === 'epargne_specifique')<p class="mt-2 text-[13px] text-muted">Type de compte : bloqué.</p>@endif
    @endforeach
    <p class="mt-5 flex flex-wrap gap-x-6 gap-y-2 text-[14px] font-semibold"><a href="{{ url('/conditions-tarifaires') }}" class="inline-flex items-center gap-2 text-brand underline underline-offset-4">Voir toutes nos conditions tarifaires<i class="ico" data-icon="arrow-right"></i></a>@if ($pdf)<a href="{{ $pdf->url() }}" class="inline-flex items-center gap-2 text-brand underline underline-offset-4"><i class="ico" data-icon="download"></i>PDF signé des conditions</a>@endif</p>
  </div>
</div></section>
@endif
@endif
