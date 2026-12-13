{{-- Chiffres clés du tableau de bord : une carte par chiffre (lien vers l'écran concerné), courbe ou tendance. --}}
<x-filament-widgets::widget>
  <div class="acep-tdb">
    <div class="acep-tdb-chiffres">
      @foreach ($cartes as $c)
        <a href="{{ $c['url'] }}" class="acep-tdb-carte acep-tdb-chiffre">
          <div class="acep-tdb-chiffre-haut">
            <span class="acep-tdb-chiffre-libelle">{{ $c['libelle'] }}</span>
            <span class="acep-tdb-pastille {{ $c['alerte'] ? 'alerte' : '' }}"><x-filament::icon :icon="$c['icone']" /></span>
          </div>
          <p class="acep-tdb-valeur">{{ number_format($c['valeur'], 0, ',', ' ') }}@if ($c['unite'])<small>{{ $c['unite'] }}</small>@endif
            @if ($c['tendance'])<span class="acep-tdb-tendance {{ $c['tendance'][0] }}" title="Par rapport à la même période du mois précédent">{{ $c['tendance'][1] }}</span>@endif
          </p>
          <p class="acep-tdb-detail {{ $c['alerte'] ? 'alerte' : '' }}">{{ $c['detail'] }}</p>
          @if ($c['courbe'])
            <svg class="acep-tdb-courbe" viewBox="0 0 100 30" preserveAspectRatio="none" aria-hidden="true">
              <polygon points="{{ $c['courbe']['surface'] }}" fill="{{ $c['alerte'] ? 'rgb(180 83 9 / .12)' : 'rgb(79 201 192 / .18)' }}" />
              <polyline points="{{ $c['courbe']['ligne'] }}" fill="none" stroke="{{ $c['alerte'] ? '#d97706' : '#4fc9c0' }}" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round" stroke-linecap="round" />
            </svg>
          @endif
        </a>
      @endforeach
    </div>
  </div>
</x-filament-widgets::widget>
