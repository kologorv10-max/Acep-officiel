{{-- Mes dossiers : dossiers en cours attribués à la personne connectée (les plus anciens d'abord), lignes vert d'eau
     comme « À surveiller » ; ambre quand le dossier n'a pas bougé depuis le délai de retard des Réglages. --}}
<x-filament-widgets::widget>
  <div class="acep-tdb">
    <section class="acep-tdb-carte acep-tdb-bloc">
      <div class="acep-tdb-entete">
        <span class="acep-tdb-picto petit"><img src="{{ asset('images/pictos/assistant.webp') }}" alt="" width="34" height="34"></span>
        <div><p class="acep-tdb-surtitre">Attribués à vous</p><h2 class="acep-tdb-titre">Mes dossiers en cours</h2></div>
      </div>
      <div class="acep-tdb-alertes acep-tdb-dossiers">
        @foreach ($lignes as $l)
          @php
            $jours = (int) $l['depuis']->copy()->startOfDay()->diffInDays(today());
            $retard = $jours >= \App\Support\SyntheseBackOffice::joursRetard();
          @endphp
          <a href="{{ $l['url'] }}" class="acep-tdb-alerte {{ $retard ? 'forte' : '' }}">
            <span class="rond"><x-filament::icon :icon="$retard ? 'heroicon-o-clock' : 'heroicon-o-folder-open'" /></span>
            <span class="acep-tdb-dossier"><strong>{{ $l['numero'] }}</strong> <span>{{ $l['nature'] }}</span>
              <small>{{ $l['etat'] }} · {{ $jours === 0 ? 'mis à jour aujourd’hui' : ($jours === 1 ? 'sans nouvelle depuis hier' : 'sans nouvelle depuis '.$jours.' jours') }}</small></span>
          </a>
        @endforeach
      </div>
      <div class="acep-tdb-total">
        <span>{{ $total }} dossier{{ $total > 1 ? 's' : '' }} en cours{{ $total > count($lignes) ? ' · les '.count($lignes).' plus anciens ci-dessus' : '' }}</span>
        <span class="acep-tdb-liens">
          @isset($listes['demandes'])<a href="{{ $listes['demandes'] }}" class="acep-tdb-lien">Mes demandes ({{ $nombres['demandes'] }}) <span aria-hidden="true">→</span></a>@endisset
          @isset($listes['candidatures'])<a href="{{ $listes['candidatures'] }}" class="acep-tdb-lien">Mes candidatures ({{ $nombres['candidatures'] }}) <span aria-hidden="true">→</span></a>@endisset
        </span>
      </div>
    </section>
  </div>
</x-filament-widgets::widget>
