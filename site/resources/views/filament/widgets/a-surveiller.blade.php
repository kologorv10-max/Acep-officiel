{{-- À surveiller : actions en attente (texte préparé par le widget, valeurs échappées), ou « Tout est à jour ».
     Lignes vert d'eau à icône dans un rond blanc, comme les pièces à fournir du site ; ambre pour ce qui est en retard. --}}
<x-filament-widgets::widget>
  <div class="acep-tdb" style="height:100%">
    <section class="acep-tdb-carte acep-tdb-bloc" style="height:100%">
      <div class="acep-tdb-entete">
        <span class="acep-tdb-picto petit"><img src="{{ asset('images/pictos/signaler.webp') }}" alt="" width="34" height="34"></span>
        <div><p class="acep-tdb-surtitre">À faire</p><h2 class="acep-tdb-titre">À surveiller</h2></div>
      </div>
      @if ($alertes)
        <div class="acep-tdb-alertes">
          @foreach ($alertes as $a)
            <a href="{{ $a['url'] }}" class="acep-tdb-alerte {{ $a['forte'] ? 'forte' : '' }}"><span class="rond"><x-filament::icon :icon="$a['icone']" /></span><span>{!! $a['texte'] !!}</span></a>
          @endforeach
        </div>
      @else
        <div class="acep-tdb-ok"><span><x-filament::icon icon="heroicon-o-check" /></span>Tout est à jour.</div>
      @endif
    </section>
  </div>
</x-filament-widgets::widget>
