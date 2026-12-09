{{-- Menu principal de l'en-tête, ordinateur (Apparence › Menus, emplacement « principal ») ; balisage de la maquette v2. $liens : Menu::liens() ; $lienMenu : classes du lien (actif ou non). --}}
<ul class="flex items-center text-[14px] font-medium">
@foreach ($liens as $lien)
@if ($lien['enfants'])
<li class="dd relative"><a href="{{ $lien['url'] }}" class="relative flex items-center gap-1 whitespace-nowrap px-3 py-2 {{ $lienMenu($lien['rubrique'] ?: '-') }}" @if ($lien['rubrique'] !== '' && $rubrique === $lien['rubrique']) aria-current="page" @endif aria-haspopup="true" @if ($lien['externe']) target="_blank" rel="noopener" @endif><span @if ($lien['cle']) data-i18n="{{ $lien['cle'] }}" @endif>{!! $lien['libelle'] !!}</span><i class="ico text-[12px] opacity-60" data-icon="chevron-down"></i></a>
<div class="dd-menu absolute left-1/2 top-full z-50 -translate-x-1/2 pt-3"><ul class="w-[320px] rounded-3xl bg-white p-2 shadow-pop">
@foreach ($lien['enfants'] as $enfant)
@if ($enfant['type'] === 'fiches')
@include('partials.menus.produits', ['rubrique' => $enfant['rubrique']])
@else
<li><a href="{{ $enfant['url'] }}" class="flex items-center gap-3 rounded-2xl p-2.5 hover:bg-mint-soft" @if ($enfant['externe']) target="_blank" rel="noopener" @endif><span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-mint-soft text-[20px] text-brand"><i class="ico " data-icon="{{ $enfant['icone'] ?? 'arrow-right' }}"></i></span><span><span class="block text-[14px] font-semibold text-ink">{!! $enfant['libelle'] !!}</span>@if ($enfant['description'] !== '')<span class="block text-[12px] text-muted">{!! $enfant['description'] !!}</span>@endif</span></a></li>
@endif
@endforeach
</ul></div></li>
@else
<li><a href="{{ $lien['url'] }}" class="relative block whitespace-nowrap px-3 py-2 {{ $lienMenu($lien['rubrique'] ?: '-') }}" @if ($lien['rubrique'] !== '' && $rubrique === $lien['rubrique']) aria-current="page" @endif @if ($lien['cle']) data-i18n="{{ $lien['cle'] }}" @endif @if ($lien['externe']) target="_blank" rel="noopener" @endif>{!! $lien['libelle'] !!}</a></li>
@endif
@endforeach
</ul>
