{{-- Bandeau d'accueil du tableau de bord, sur le modèle de l'en-tête des pages du site (partials/bandeau) : fond vert
     d'eau, grande main d'ACEP en barres pâles (comme « Pour qui ? »), fil « Tableau de bord › date », grand titre souligné
     de la vague menthe, bouton en pilule, raccourcis en pastilles blanches à pictogramme (comme « Mon activité »).
     Classes acep-tdb-* de filament/styles-acep : le back office n'a pas de feuille Tailwind compilée. --}}
<x-filament-widgets::widget>
  <div class="acep-tdb">
    <section class="acep-tdb-bandeau">
      @include('partials.main-acep', ['classe' => 'acep-tdb-main'])
      <div class="acep-tdb-bandeau-haut">
        <div>
          <p class="acep-tdb-fil">Tableau de bord <span aria-hidden="true">›</span> {{ $date }}</p>
          <h1 class="acep-tdb-salut">{{ $salutation }}</h1>
          <span class="acep-tdb-vague" aria-hidden="true"></span>
          <p class="acep-tdb-resume">{!! $resume !!}</p>
        </div>
        <a href="{{ $site }}" target="_blank" rel="noopener" class="acep-tdb-bouton acep-tdb-bouton-plein">
          <x-filament::icon icon="heroicon-o-arrow-top-right-on-square" />Voir le site
        </a>
      </div>
      @if ($raccourcis)
        <nav class="acep-tdb-raccourcis" aria-label="Raccourcis">
          <span class="acep-tdb-raccourcis-libelle">Aller à :</span>
          @foreach ($raccourcis as [$libelle, $url, $picto])
            <a href="{{ $url }}" class="acep-tdb-raccourci"><img src="{{ asset('images/pictos/'.$picto.'.webp') }}" alt="" width="30" height="30">{{ $libelle }}</a>
          @endforeach
        </nav>
      @endif
    </section>
  </div>
</x-filament-widgets::widget>
