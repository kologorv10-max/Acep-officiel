{{-- Après l'envoi d'une demande de crédit ou de compte : pièces à apporter et agence choisie (audit du 19/12/2026 ; la
     liste disparaissait avec le formulaire). $suite = ['pieces' => [...], 'agence' => ?Agence] ; rendu par le serveur et
     posé par site.js dans [data-suite], ou directement sans JavaScript. --}}
@php $parametresSuite = app(\App\Settings\ParametresSite::class); $agenceSuite = $suite['agence'] ?? null; @endphp
<div class="mx-auto mt-6 grid max-w-[720px] gap-4 text-left md:grid-cols-2">
  <div class="rounded-2xl bg-white p-5"><p class="text-[15px] font-semibold text-ink">{{ __('Pièces à présenter en agence') }}</p>
    <ul class="mt-3 space-y-2 text-[13px] leading-snug text-ink">@foreach ($suite['pieces'] as $piece)<li class="flex gap-2"><i class="ico mt-0.5 shrink-0 text-brand" data-icon="check"></i><span>{{ $piece }}</span></li>@endforeach</ul></div>
  <div class="rounded-2xl bg-white p-5"><p class="text-[15px] font-semibold text-ink">{{ $agenceSuite ? __('Agence :nom', ['nom' => $agenceSuite->nomCourt()]) : __('En agence') }}</p>
    @if ($agenceSuite)<p class="mt-2 text-[13px] text-muted">{{ $agenceSuite->quartier }}, {{ $agenceSuite->ville }}</p>@endif
    <p class="mt-2 text-[13px] text-muted">{{ $parametresSuite->horairesLongs() }}</p>
    @php $telSuite = $agenceSuite?->telephone ?: $parametresSuite->telephone; @endphp
    <p class="mt-3 flex flex-wrap gap-2"><a href="tel:{{ preg_replace('/\s+/', '', $telSuite) }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-brand px-4 text-[13px] font-semibold text-white"><i class="ico" data-icon="phone"></i>{{ $telSuite }}</a>@if ($agenceSuite)<a href="https://www.google.com/maps/dir/?api=1&amp;destination={{ $agenceSuite->lat }},{{ $agenceSuite->lng }}" target="_blank" rel="noopener" aria-label="{{ __('Itinéraire vers l’agence :nom', ['nom' => $agenceSuite->nomCourt()]) }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-mint-soft px-4 text-[13px] font-semibold text-brand"><i class="ico" data-icon="navigation"></i>{{ __('Itinéraire') }}</a>@endif</p></div>
</div>
