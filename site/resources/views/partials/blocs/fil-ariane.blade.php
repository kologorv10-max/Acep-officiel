{{-- Bloc « Fil d'Ariane » de l'éditeur : Accueil › rubrique (premier segment de l'adresse, s'il est une page connue) ›
     titre de la page affichée. Option couleur : sombre (fond clair) ou clair (bandeau foncé). --}}
@php
  $titre = trim(str_replace(' — ACEP Burkina', '', html_entity_decode(app('view')->yieldContent('titre'), ENT_QUOTES | ENT_HTML5)));
  $titre = $titre !== '' ? $titre : __('Cette page');
  $segments = array_values(array_filter(explode('/', trim(\App\Support\Langues::cheminSansLangue(request()->path()), '/'))));
  $rubrique = null;
  if (count($segments) > 1) {
      $chemin = '/'.$segments[0];
      $nom = \App\Models\Menu::pagesProposees()[$chemin] ?? null;
      $rubrique = $nom ? [__($nom), url($chemin)] : null;
  }
  $clair = ($options['couleur'] ?? 'sombre') === 'clair';
@endphp
<nav aria-label="{{ __('Fil d’Ariane') }}" class="mt-2 text-[13px] {{ $clair ? 'text-white/75' : 'text-muted' }}">
  <ol class="flex flex-wrap items-center gap-1.5">
    <li><a href="{{ url('/') }}" class="hover:underline">{{ __('Accueil') }}</a></li>
    @if ($rubrique)
      <li aria-hidden="true">/</li>
      <li><a href="{{ $rubrique[1] }}" class="hover:underline">{{ $rubrique[0] }}</a></li>
    @endif
    <li aria-hidden="true">/</li>
    <li aria-current="page" class="font-medium {{ $clair ? 'text-white' : 'text-ink' }}">{{ $titre }}</li>
  </ol>
</nav>
