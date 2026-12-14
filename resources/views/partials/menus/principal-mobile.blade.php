{{-- Menu principal sur téléphone (même menu que l'ordinateur) ; balisage de la maquette v2 : un élément à sous-menu devient un accordéon (data-acc, site.js). --}}
@foreach ($liens as $lien)
@if ($lien['enfants'])
<div data-acc data-open="false" class="border-b border-black/5"><button type="button" class="acc-btn flex w-full items-center justify-between py-4 text-[17px] font-semibold" aria-expanded="false"><span @if ($lien['cle']) data-i18n="{{ $lien['cle'] }}" @endif>{!! $lien['libelle'] !!}</span><i class="ico acc-chev text-brand transition-transform" data-icon="chevron-down"></i></button><div class="acc-panel"><div><div class="pb-3">
@foreach ($lien['enfants'] as $enfant)
@if ($enfant['type'] === 'fiches')
@include('partials.menus.produits', ['rubrique' => $enfant['rubrique'], 'variante' => 'mobile'])
@else
<a href="{{ $enfant['url'] }}" class="flex items-center gap-3 py-2.5 pl-2 text-[15px]" @if ($enfant['externe']) target="_blank" rel="noopener" @endif><span class="grid h-10 w-10 place-items-center rounded-xl bg-mint-soft text-[18px] text-brand"><i class="ico " data-icon="{{ $enfant['icone'] ?? 'arrow-right' }}"></i></span>{!! $enfant['libelle'] !!}</a>
@endif
@endforeach
<a href="{{ $lien['url'] }}" class="mt-1 block py-2 pl-2 text-[14px] font-semibold text-brand" @if ($lien['externe']) target="_blank" rel="noopener" @endif>{{ __('Tout voir →') }}</a></div></div></div></div>
@else
<a href="{{ $lien['url'] }}" class="flex items-center justify-between border-b border-black/5 py-4 text-[17px] font-semibold" @if ($lien['externe']) target="_blank" rel="noopener" @endif><span @if ($lien['cle']) data-i18n="{{ $lien['cle'] }}" @endif>{!! $lien['libelle'] !!}</span><i class="ico text-muted" data-icon="chevron-right"></i></a>
@endif
@endforeach
