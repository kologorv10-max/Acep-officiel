{{-- À surveiller : actions en attente (texte préparé par le widget, valeurs échappées), ou « Tout est à jour ». --}}
<x-filament-widgets::widget>
  <div class="acep-tdb" style="height:100%">
    <div class="acep-tdb-carte" style="padding:20px 22px;height:100%">
      <h2 class="acep-tdb-titre"><x-filament::icon icon="heroicon-o-bell-alert" />À surveiller</h2>
      <p class="acep-tdb-sous-titre">Ce qui attend une action de votre part</p>
      @if ($alertes)
        <div class="acep-tdb-alertes">
          @foreach ($alertes as $a)
            <a href="{{ $a['url'] }}" class="acep-tdb-alerte {{ $a['forte'] ? 'forte' : '' }}"><x-filament::icon :icon="$a['icone']" /><span>{!! $a['texte'] !!}</span></a>
          @endforeach
        </div>
      @else
        <div class="acep-tdb-ok"><span><x-filament::icon icon="heroicon-o-check" /></span>Tout est à jour.</div>
      @endif
    </div>
  </div>
</x-filament-widgets::widget>
