{{-- Bloc « Liste des agences » de l'éditeur : agences publiées ($options['ville'] : '' = toutes), carte de la liste de
     la page Agences (site.js), sans carte géographique. --}}
@php($agences = $site->agences()->when($options['ville'] !== '', fn ($a) => $a->where('ville', $options['ville'])))
@if ($agences->isNotEmpty())
<ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">@foreach ($agences as $agence)
  @php($tel = $agence->telephone ?: $parametres->telephone)
  <li class="rounded-3xl bg-white p-6 shadow-card"><p class="text-[11px] font-semibold uppercase tracking-[.14em] text-brand">{{ $agence->ville }}</p>
    <h3 class="mt-1 text-[18px] font-semibold text-ink">{{ __('Agence :n', ['n' => $agence->nomCourt()]) }}@if ($agence->est_siege) <span class="ml-1 rounded-full bg-brand px-2 py-0.5 align-middle text-[10px] font-semibold text-white">{{ __('Siège') }}</span>@endif</h3>
    <ul class="mt-3 space-y-2 text-[13px] text-muted">
      @if (filled($agence->quartier))<li class="flex gap-2"><i class="ico mt-0.5 text-brand" data-icon="map-pin"></i><span>{{ $agence->quartier }}</span></li>@endif
      <li class="flex gap-2"><i class="ico mt-0.5 text-brand" data-icon="clock"></i><span>{{ $parametres->horairesCourts() }}</span></li>
      <li class="flex gap-2"><i class="ico mt-0.5 text-brand" data-icon="phone"></i><a class="hover:text-brand" href="{{ $parametres->telephoneLien($tel) }}">{{ $tel }}</a></li>
    </ul>
    @if ($agence->lat && $agence->lng)<div class="mt-4"><a href="https://www.google.com/maps/dir/?api=1&amp;destination={{ $agence->lat }},{{ $agence->lng }}" target="_blank" rel="noopener" aria-label="{{ __('Itinéraire vers l’agence :nom', ['nom' => $agence->nomCourt()]) }}" class="inline-flex min-h-[40px] items-center gap-1.5 rounded-full bg-brand px-4 text-[12px] font-semibold text-white hover:bg-brand-deep"><i class="ico" data-icon="navigation"></i>{{ __('Itinéraire') }}</a></div>@endif
  </li>
@endforeach</ul>
@endif
