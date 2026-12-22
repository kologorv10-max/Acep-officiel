{{-- Chiffres clés du tableau de bord : une carte par chiffre (lien vers l'écran concerné), sur le modèle des cartes du
     site (blanches, très arrondies, ombre douce, pictogramme illustré dans un rond vert d'eau). La première carte est
     verte, comme l'encart « Vous hésitez ? » de la page Crédit (chiffre menthe, petites mains d'ACEP en fond). --}}
<x-filament-widgets::widget>
  <div class="acep-tdb">
    <div class="acep-tdb-chiffres">
      @foreach ($cartes as $c)
        <a href="{{ $c['url'] }}" class="acep-tdb-carte acep-tdb-chiffre {{ $loop->first ? 'vert' : '' }}">
          <div class="acep-tdb-chiffre-haut">
            <span class="acep-tdb-chiffre-libelle">{{ $c['libelle'] }}</span>
            <span class="acep-tdb-picto"><img src="{{ asset('images/pictos/'.$c['picto'].'.webp') }}" alt="" width="40" height="40"></span>
          </div>
          <p class="acep-tdb-valeur">{{ number_format($c['valeur'], 0, ',', ' ') }}@if ($c['unite'])<small>{{ $c['unite'] }}</small>@endif
            @if ($c['tendance'])<span class="acep-tdb-tendance {{ $c['tendance'][0] }}" title="{{ $c['tendance_titre'] ?? 'Par rapport à la même période du mois précédent' }}">{{ $c['tendance'][1] }}</span>@endif
          </p>
          <p class="acep-tdb-detail {{ $c['alerte'] ? 'alerte' : '' }}">@if ($c['alerte'])<x-filament::icon icon="heroicon-m-clock" />@endif{{ $c['detail'] }}</p>
          @if ($c['courbe'])
            <svg class="acep-tdb-courbe" viewBox="0 0 100 30" preserveAspectRatio="none" aria-hidden="true">
              <polygon points="{{ $c['courbe']['surface'] }}" class="surface" />
              <polyline points="{{ $c['courbe']['ligne'] }}" class="ligne" fill="none" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round" stroke-linecap="round" />
            </svg>
          @endif
          <span class="acep-tdb-voir">Voir <span aria-hidden="true">→</span></span>
        </a>
      @endforeach
    </div>
  </div>
</x-filament-widgets::widget>
