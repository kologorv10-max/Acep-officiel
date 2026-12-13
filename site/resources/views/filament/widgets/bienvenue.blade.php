{{-- Bandeau d'accueil du tableau de bord (classes acep-tdb-* de filament/styles-acep : le back office n'a pas de feuille
     Tailwind compilée). Main d'ACEP entière en filigrane, à l'intérieur du bandeau. --}}
<x-filament-widgets::widget>
  <div class="acep-tdb">
    <div class="acep-tdb-bandeau">
      @include('partials.main-acep', ['classe' => 'acep-tdb-main'])
      <div class="acep-tdb-bandeau-haut">
        <div>
          <p class="acep-tdb-date">{{ $date }}</p>
          <h2 class="acep-tdb-salut">{{ $salutation }}</h2>
          <p class="acep-tdb-resume">{!! $resume !!}</p>
        </div>
        <a href="{{ $site }}" target="_blank" rel="noopener" class="acep-tdb-bouton acep-tdb-bouton-plein">
          <x-filament::icon icon="heroicon-o-arrow-top-right-on-square" />Voir le site
        </a>
      </div>
      @if ($raccourcis)
        <nav class="acep-tdb-raccourcis" aria-label="Raccourcis">
          @foreach ($raccourcis as [$libelle, $url, $icone])
            <a href="{{ $url }}" class="acep-tdb-raccourci"><span class="icone"><x-filament::icon :icon="$icone" /></span>{{ $libelle }}</a>
          @endforeach
        </nav>
      @endif
    </div>
  </div>
</x-filament-widgets::widget>
