{{--
  Corps d'une fiche produit (sous l'en-tête), modèle commun d'après les champs de l'écran Produits : affiché tant que
  la fiche n'a pas de corps écrit dans l'éditeur visuel, et repris dans l'éditeur (App\Support\ContenusEditeur) :
  @bloc et @jeton y deviennent des blocs de données et des jetons. $p : Produit::pourFiche().
--}}
@php
  $colonnes = fn (int $n) => \App\Models\Produit::colonnesIcones($n);
  $icone = fn (string $valeur) => \App\Models\Produit::iconeHtml($valeur);
@endphp
<!-- Pour qui -->
<section id="pour-qui" class="py-9"><div class="wrap grid gap-5 lg:grid-cols-[1.4fr_1fr]">
  <div class="rounded-[28px] bg-white p-6 shadow-card"><h2 class="flex items-center gap-3 text-[22px] font-semibold"><span class="grid h-10 w-10 place-items-center rounded-xl bg-brand text-white">{!! $icone($p['pour_qui'][1]) !!}</span>{{ $p['pour_qui'][0] }}</h2>
    <ul class="mt-6 grid {{ $colonnes(count($p['pour_qui'][2])) }} gap-x-3 gap-y-5">@foreach ($p['pour_qui'][2] as [$i, $libelle])<li class="flex flex-col items-center gap-2 text-center"><span class="grid h-16 w-16 text-[30px] place-items-center rounded-2xl bg-mint-soft text-brand">{!! $icone($i) !!}</span><span class="text-[13px] font-semibold leading-tight">{{ $libelle }}</span></li>@endforeach</ul>
  </div>
  <div class="rounded-[28px] bg-mint-soft p-6"><h2 class="flex items-center gap-3 text-[22px] font-semibold"><span class="grid h-10 w-10 place-items-center rounded-xl bg-brand text-white">{!! $icone($p['pour_quoi'][1]) !!}</span>{{ $p['pour_quoi'][0] }}</h2>
    <ul class="mt-6 grid grid-cols-3 gap-3">@foreach ($p['pour_quoi'][2] as [$i, $libelle])<li class="flex flex-col items-center gap-2 text-center"><span class="grid h-16 w-16 text-[30px] place-items-center rounded-2xl bg-white text-brand">{!! $icone($i) !!}</span><span class="text-[13px] font-semibold leading-tight">{{ $libelle }}</span></li>@endforeach</ul>
  </div>
</div></section>

@if ($p['chiffres'] || $p['conditions'])
<!-- Montant et durée -->
<section id="montant" class="bg-brand py-9 text-white"><div class="wrap">
@if ($p['chiffres'])
  <div class="grid gap-4 {{ count($p['chiffres']) === 2 ? 'md:grid-cols-2' : 'md:grid-cols-3' }}">
@foreach ($p['chiffres'] as $c)
@php [$etiquette, $ico, $valeur, $unite, $note, $style, $texte] = array_pad($c, 7, null); $mint = $style === 'mint'; @endphp
    <div class="rounded-[28px] {{ $mint ? 'bg-mint p-6 text-brand-deep' : 'bg-white/10 p-6' }}"><p class="flex items-center gap-2 text-[13px] font-semibold{{ $mint ? '' : ' text-mint' }}">{!! $icone($ico) !!}{{ $etiquette }}</p><p class="mt-2 {{ $texte ? 'text-[28px] leading-tight md:text-[32px]' : 'text-[44px] leading-none md:text-[52px]' }} font-semibold tracking-tight">{{ $valeur }}@if ($unite) <span class="text-[22px]">{{ $unite }}</span>@endif</p>@if ($note)<p class="mt-2 text-[12px]{{ $mint ? '' : ' text-white/75' }}">{!! $note !!}</p>@endif</div>
@endforeach
  </div>
@endif
@if ($p['conditions'])
  <ul class="mt-5 grid grid-cols-3 gap-3 text-white">@foreach ($p['conditions'] as [$i, $libelle])<li class="flex flex-col items-center gap-2 rounded-2xl bg-white/5 p-3 text-center"><span class="grid h-12 w-12 place-items-center rounded-xl bg-white/15 text-[22px] text-mint">{!! $icone($i) !!}</span><span class="text-[12px] font-semibold leading-tight">{{ $libelle }}</span></li>@endforeach</ul>
@endif
</div></section>
@endif

@if ($p['pieces'])
<!-- Pièces -->
@include('partials.fiche.pieces')
@endif

@if ($p['simulateur'])
<!-- Simulateur (réglé dans l'onglet « Simulateur et rappel » de la fiche) -->
@bloc('simulateur-fiche', ['produit' => $p['slug']])
@endif

<!-- FAQ produit -->
<div class="bg-cream"><section id="{{ $p['faq_id'] }}" class="scroll-mt-20 py-9"><div class="wrap grid gap-6 lg:grid-cols-[320px_1fr]">
  <div><div class=" max-w-[760px]"><p class="eyebrow text-brand">FAQ</p><h2 class="mt-2 text-[26px] font-semibold leading-[1.12] tracking-[-.02em] md:text-[36px] text-ink">Vos questions</h2></div><div class="mt-5 rounded-[24px] bg-mint-soft p-5"><p class="text-[15px] font-semibold">Encore une question ?</p><p class="mt-1 text-[13px] text-muted">@jeton('horaires_courts')</p><div class="mt-4 flex flex-wrap gap-2"><a href="@jeton('whatsapp_lien')" target="_blank" rel="noopener" class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full bg-brand px-4 text-[13px] font-semibold text-white"><i class="ico " data-icon="message-circle"></i>WhatsApp</a><a href="@jeton('telephone_lien')" class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full bg-white px-4 text-[13px] font-semibold text-brand"><i class="ico " data-icon="phone"></i>@jeton('telephone')</a></div></div></div>
  <div data-acc-group class="space-y-2.5">@foreach ($p['faq'] as $n => [$i, $question, $reponse])<div data-acc data-open="{{ $n === 0 ? 'true' : 'false' }}" class="rounded-2xl border border-black/[.07] bg-white"><button type="button" class="acc-btn flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-[15px] font-semibold" aria-expanded="{{ $n === 0 ? 'true' : 'false' }}"><span class="flex items-center gap-3"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-mint-soft text-brand">{!! $icone($i) !!}</span>{{ $question }}</span><i class="ico acc-chev text-brand transition-transform" data-icon="chevron-down"></i></button><div class="acc-panel"><div><p class="px-5 pb-5 pl-[68px] text-[14px] leading-relaxed text-muted">{{ $reponse }}</p></div></div></div>@endforeach</div></div></section></div>

<!-- Être rappelé (formulaire ouvert, visible sur mobile) -->
@bloc('rappel')
