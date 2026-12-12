{{-- Bloc « Vidéo (YouTube ou Vimeo) » de l'éditeur visuel. Rien n'est chargé depuis YouTube ou Vimeo avant le clic du
     visiteur : un cadre neutre avec « Lire la vidéo », remplacé au clic par le lecteur (site.js, [data-video]).
     YouTube en mode confidentialité renforcée (youtube-nocookie.com). Adresse non reconnue : rien sur le site. --}}
@php
  $adresse = trim($options['adresse'] ?? '');
  $source = null;
  $service = null;
  if (preg_match('~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $adresse, $m)) {
      $source = 'https://www.youtube-nocookie.com/embed/'.$m[1].'?autoplay=1&rel=0';
      $service = 'YouTube';
  } elseif (preg_match('~vimeo\.com/(?:video/)?(\d{6,12})~', $adresse, $m)) {
      $source = 'https://player.vimeo.com/video/'.$m[1].'?autoplay=1&dnt=1';
      $service = 'Vimeo';
  }
  $titre = trim($options['titre'] ?? '') ?: __('Vidéo');
@endphp
@if ($source)
<div class="mt-6">
  <div data-video="{{ $source }}" data-video-titre="{{ $titre }}" class="relative aspect-video w-full overflow-hidden rounded-3xl bg-brand-deep">
    <button type="button" class="absolute inset-0 flex flex-col items-center justify-center gap-3 p-6 text-center text-white transition hover:bg-black/10">
      <span class="grid h-16 w-16 place-items-center rounded-full bg-mint text-brand-deep shadow-pop"><i class="ico text-[26px]" data-icon="play"></i></span>
      <span class="text-[16px] font-semibold">{{ __('Lire la vidéo') }} : {{ $titre }}</span>
      <span class="max-w-[440px] text-[12px] text-white/80">{{ __('La vidéo est hébergée par :service, qui recevra votre adresse IP au lancement de la lecture.', ['service' => $service]) }}</span>
    </button>
  </div>
</div>
@endif
