{{-- Résultat de « Suivre ma demande » : rempli par le script du site (réponse du serveur), ou par le serveur au retour
     sans JavaScript ($suivi). Étapes et messages visibles du client seulement, jamais de donnée personnelle. --}}
@php($suivi = session('suivi'))
<div data-track-result @if (! $suivi) hidden @endif class="mt-6 rounded-3xl bg-cream p-5" aria-live="polite">
  @if ($suivi && ! $suivi['trouve'])
    <p class="text-[13px] font-medium text-[#B42318]" data-track-message>{{ $suivi['message'] }}</p>
  @elseif ($suivi)
    <p class="text-[13px] text-muted">{{ __('Dossier') }} <strong class="text-ink" data-track-ref>{{ $suivi['numero'] }}</strong> · <span data-track-type>{{ $suivi['type'] }}</span></p>
    <p class="mt-1 text-[15px] font-semibold text-ink" data-track-statut>{{ $suivi['statut'] }}</p>
    <ol data-track-etapes class="mt-4 grid grid-cols-4 gap-2 text-center text-[11px] font-semibold">
      @foreach ($suivi['etapes'] as $etape)
        <li class="flex flex-col items-center gap-1.5"><span class="grid h-11 w-11 place-items-center rounded-full text-[18px] {{ ['fait' => 'bg-brand text-white', 'en_cours' => 'bg-mint text-brand-deep', 'a_venir' => 'bg-white text-muted'][$etape['etat']] }}"><i class="ico " data-icon="{{ $etape['icone'] }}"></i></span>{{ $etape['libelle'] }}</li>
      @endforeach
    </ol>
    @foreach ($suivi['messages'] as $message)
      <p class="mt-3 rounded-2xl bg-white p-3 text-[13px]"><span class="block text-[11px] text-muted">{{ $message['date'] }}</span>{{ $message['texte'] }}</p>
    @endforeach
  @endif
</div>
