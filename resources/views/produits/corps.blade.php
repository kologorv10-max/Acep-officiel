{{--
  Corps d'une fiche produit (sous l'en-tête), modèle commun d'après les champs de l'écran Produits, mis en page
  comme la fiche Crédit TPE de la maquette définitive (Refonte_Acep, 10/12/2026) : affiché tant que la fiche n'a pas
  de corps écrit dans l'éditeur visuel, et repris dans l'éditeur (App\Support\ContenusEditeur) : @bloc et @jeton y
  deviennent des blocs de données et des jetons. $p : Produit::pourFiche().
--}}
@php
  $picto = fn (string $valeur, string $classe = 'h-10 w-10') => \App\Models\Produit::pictoHtml($valeur, $classe);
  $grille = fn (int $n) => match (true) { $n <= 2 => 'grid-cols-2', $n === 3 => 'grid-cols-3', $n === 4 => 'grid-cols-2 md:grid-cols-4', $n === 5 => 'grid-cols-3 md:grid-cols-5', default => 'grid-cols-3 md:grid-cols-6' };
  $titreSection = fn (string $ico, string $titre) => '<span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-mint-soft md:h-[52px] md:w-[52px]">'.$picto($ico, 'h-7 w-7 md:h-9 md:w-9').'</span>'.e($titre);
@endphp
<!-- Pour qui -->
<section id="pour-qui" class="scroll-mt-24 py-8 md:py-16"><div class="wrap">
  <h2 class="flex items-center gap-3 text-[22px] font-semibold tracking-[-.02em] text-ink md:gap-4 md:text-[34px]">{!! $titreSection($p['pour_qui'][1], $p['pour_qui'][0]) !!}</h2>
  <ul class="mt-5 grid {{ $grille(count($p['pour_qui'][2])) }} gap-2.5 md:mt-8 md:gap-5">@foreach ($p['pour_qui'][2] as [$i, $libelle])<li class="flex flex-col items-center gap-2 rounded-[16px] bg-white px-2 py-3 text-center shadow-card md:gap-3 md:rounded-[20px] md:py-5"><span class="grid h-12 w-12 place-items-center rounded-full bg-mint-soft text-[22px] text-brand md:h-[68px] md:w-[68px] md:text-[28px]">{!! $picto($i, 'h-9 w-9 md:h-12 md:w-12') !!}</span><span class="text-[12px] font-semibold leading-tight text-ink md:text-[15px]">{{ $libelle }}</span></li>@endforeach</ul>
@if ($p['conditions'])
  <ul class="mt-4 grid gap-2.5 md:mt-6 md:grid-cols-3 md:gap-5">@foreach ($p['conditions'] as [$i, $libelle])<li class="flex items-center gap-3 rounded-[16px] border border-trait bg-white p-3 md:rounded-[20px] md:p-4"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-mint-soft text-[20px] text-brand md:h-[52px] md:w-[52px]">{!! $picto($i, 'h-8 w-8 md:h-9 md:w-9') !!}</span><span class="text-[14px] font-semibold leading-snug text-ink md:text-[16px]">{{ $libelle }}</span></li>@endforeach</ul>
@endif
@if ($p['pour_quoi'])
  <h3 class="mt-8 text-[18px] font-semibold text-ink md:mt-12 md:text-[22px]">{{ $p['pour_quoi'][0] }}</h3>
  <ul class="mt-4 flex flex-wrap gap-2.5 md:gap-3">@foreach ($p['pour_quoi'][2] as [$i, $libelle])<li class="inline-flex items-center gap-2.5 rounded-full bg-mint-soft py-1.5 pl-1.5 pr-4"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-white text-[17px] text-brand">{!! $picto($i, 'h-6 w-6') !!}</span><span class="text-[14px] font-semibold text-ink md:text-[15px]">{{ $libelle }}</span></li>@endforeach</ul>
@endif
</div></section>

@if ($p['chiffres'])
<!-- Montant et conditions -->
<section id="montant" class="scroll-mt-24 bg-mint-soft py-8 md:py-16"><div class="wrap">
  <h2 class="flex items-center gap-3 text-[22px] font-semibold tracking-[-.02em] text-ink md:gap-4 md:text-[34px]">{!! $titreSection('coins', 'En bref') !!}</h2>
  <div class="mt-5 grid gap-3 md:mt-8 md:gap-5 {{ count($p['chiffres']) === 2 ? 'md:grid-cols-2' : 'md:grid-cols-3' }}">
@foreach ($p['chiffres'] as $c)
@php [$etiquette, $ico, $valeur, $unite, $note, $style, $texte] = array_pad($c, 7, null); @endphp
    <div class="rounded-[18px] bg-white p-4 shadow-card md:rounded-[22px] md:p-7"><p class="flex items-center gap-3 text-[13px] font-medium text-muted md:text-[16px]"><span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-mint-soft text-[18px] text-brand md:h-14 md:w-14">{!! $picto($ico, 'h-7 w-7 md:h-10 md:w-10') !!}</span>{{ $etiquette }}</p><p class="mt-3 text-[26px] font-semibold leading-tight tracking-[-.02em] text-brand-deep md:mt-4 md:text-[40px]">{{ $valeur }}@if ($unite) <span class="text-[20px] md:text-[26px]">{{ $unite }}</span>@endif</p>@if ($note)<p class="mt-2 text-[13px] text-muted md:text-[15px]">{!! $note !!}</p>@endif</div>
@endforeach
  </div>
</div></section>
@endif

@if ($p['pieces'])
<!-- Pièces -->
@include('partials.fiche.pieces')
@endif

<!-- Conditions tarifaires de la fiche (écran Conditions tarifaires ; rien si la fiche n'en a aucune) -->
@if (\App\Models\ConditionTarifaire::tableaux(array_keys(\App\Models\ConditionTarifaire::TABLEAUX), $p['slug']))
@bloc('conditions-tarifaires', ['produit' => $p['slug'], 'fond' => $p['pieces'] ? 'vert' : 'blanc'])
@endif

@if ($p['simulateur'])
<!-- Simulateur (réglé dans l'onglet « Simulateur et rappel » de la fiche) -->
@bloc('simulateur-fiche', ['produit' => $p['slug']])
@endif

<!-- FAQ produit -->
<section id="{{ $p['faq_id'] }}" class="scroll-mt-20 py-8 md:py-16"><div class="wrap grid gap-6 lg:grid-cols-[440px_1fr] lg:gap-20">
  <div><p class="eyebrow text-brand-deep">FAQ</p><h2 class="mt-2 text-[24px] font-semibold leading-[1.12] tracking-[-.02em] text-ink md:text-[44px]">Vos questions, nos réponses</h2>
    <div class="mt-6 hidden rounded-[26px] bg-mint-soft p-7 lg:block"><span class="flex -space-x-2"><img src="{{ asset('images/mariam.jpg') }}" alt="" class="h-11 w-11 rounded-full object-cover ring-2 ring-white" loading="lazy"><img src="{{ asset('images/ousmane.jpg') }}" alt="" class="h-11 w-11 rounded-full object-cover ring-2 ring-white" loading="lazy"><img src="{{ asset('images/elhadj.jpg') }}" alt="" class="h-11 w-11 rounded-full object-cover ring-2 ring-white" loading="lazy"></span><p class="mt-4 text-[18px] font-semibold text-ink">Encore une question ?</p><p class="mt-2 text-[15px] leading-relaxed text-muted">Nos conseillers vous répondent : @jeton('horaires_longs').</p><div class="mt-4 flex flex-wrap gap-2"><a href="@jeton('whatsapp_lien')" target="_blank" rel="noopener" class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-brand px-5 text-[14px] font-semibold text-white"><i class="ico" data-icon="message-circle"></i>WhatsApp</a><a href="@jeton('telephone_lien')" class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-white px-5 text-[14px] font-semibold text-brand shadow-card"><i class="ico" data-icon="phone"></i>@jeton('telephone')</a></div></div></div>
  <div data-acc-group class="space-y-3 md:space-y-4">@foreach ($p['faq'] as $n => [$i, $question, $reponse])<div data-acc data-open="{{ $n === 0 ? 'true' : 'false' }}" class="faq-carte rounded-[18px] bg-white shadow-card transition-colors md:rounded-[22px]"><button type="button" class="acc-btn flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-[15px] font-semibold text-ink md:px-6 md:py-5 md:text-[17px]" aria-expanded="{{ $n === 0 ? 'true' : 'false' }}"><span>{{ $question }}</span><span class="faq-signe grid h-7 w-7 shrink-0 place-items-center rounded-full text-[15px]"><i class="ico faq-plus" data-icon="plus"></i><i class="ico faq-moins" data-icon="minus"></i></span></button><div class="acc-panel"><div><p class="px-5 pb-5 text-[14px] leading-relaxed text-muted md:px-6 md:pb-6 md:text-[15px]">{!! \App\Support\Jetons::echapper($reponse) !!}</p></div></div></div>@endforeach</div>
</div></section>

