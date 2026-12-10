{{--
  En-tête d'une fiche produit (bandeau crème : fil d'Ariane, icône, nom, accroche, montant, boutons, image et pastille).
  Sur le site : $edition = false (rendu inchangé). Dans l'éditeur visuel ($edition = true) : éléments reliés aux champs de
  la fiche marqués data-champ (textes modifiables sur place) et data-champ-image (image de la médiathèque) —
  resources/js/editeur-pages/entete.js, enregistrés par ContenuEditeurController.
--}}
@php
  $edition ??= false;
  [$rubriqueNom, $rubriqueChemin] = \App\Models\Produit::RUBRIQUES[$p['rubrique']];
  $icone = fn (string $valeur) => \App\Models\Produit::iconeHtml($valeur);
  $champ = fn (string $nom, bool $image = false) => $edition ? ' data-champ'.($image ? '-image' : '').'="'.$nom.'"' : '';
@endphp
<section class="bg-cream"><div class="wrap grid items-center gap-7 py-6 md:py-9 lg:grid-cols-[1.1fr_.9fr]">
  <div><nav aria-label="{{ __('Fil d’Ariane') }}" class="text-[12px] text-muted"><a href="{{ url('/') }}" class="hover:underline">{{ __('Accueil') }}</a> <span aria-hidden="true">/</span> <a href="{{ url($rubriqueChemin) }}" class="hover:underline">{{ $rubriqueNom }}</a> <span aria-hidden="true">/</span> <span class="font-medium text-ink" aria-current="page">{{ $p['nom'] }}</span></nav>
    <div class="mt-5 flex items-center gap-4"><span class="grid h-16 w-16 shrink-0 place-items-center rounded-2xl bg-brand text-[30px] text-white">{!! $icone($p['icone']) !!}</span><div><h1{!! $champ('nom') !!} class="text-[34px] font-semibold leading-none tracking-[-.02em] md:text-[48px]">{{ $p['nom'] }}</h1><p{!! $champ('sous_titre') !!} class="mt-2 text-[15px] text-muted">{{ $p['sous_titre'] }}</p></div></div>
@if ($p['montant'] || $edition)
    <p class="mt-5 inline-flex items-baseline gap-2 rounded-2xl bg-white px-5 py-3 shadow-card"><span{!! $champ('montant_prefixe') !!} class="text-[13px] font-medium text-muted">{{ $p['montant'][0] ?? '' }}</span><span class="text-[32px] font-semibold leading-none tracking-tight text-brand md:text-[40px]"{!! $champ('montant') !!}>{{ $p['montant'][1] ?? '' }}</span></p>
@endif
    <div class="mt-5 grid gap-2 sm:flex sm:flex-wrap"><button type="button" data-callback="{{ $p['activite'] }}" class="group inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full px-6 text-[14px] font-semibold transition hover:-translate-y-0.5 bg-brand text-white hover:bg-brand-deep"><i class="ico " data-icon="phone-incoming"></i>{{ __('Être rappelé') }}</button><a href="{{ $parametres->telephoneLien() }}" class="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full px-6 text-[14px] font-semibold transition bg-mint-soft text-brand hover:bg-mint/40"><i class="ico " data-icon="phone"></i>{{ __('Appeler') }}</a><a href="{{ $parametres->whatsappLien() }}" target="_blank" rel="noopener" class="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full px-6 text-[14px] font-semibold transition bg-mint-soft text-brand hover:bg-mint/40"><i class="ico " data-icon="message-circle"></i>{{ __('WhatsApp') }}</a></div>
  </div>
  <div class="relative"><img{!! $champ('image', true) !!} src="{{ $p['image'] }}" alt="{{ $p['image_alt'] }}" class="aspect-[4/3] w-full rounded-[28px] object-cover"><span class="absolute -bottom-4 right-5 inline-flex items-center gap-2 rounded-full bg-mint px-4 py-2 text-[13px] font-semibold text-brand-deep shadow-card"><i class="ico " data-icon="check"></i>@if ($edition)<span data-champ="badge">{{ $p['badge'] }}</span>@else{{ $p['badge'] }}@endif</span></div>
</div></section>
