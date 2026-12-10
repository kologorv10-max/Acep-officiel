{{-- Accueil du tableau de bord (styles en ligne : le back office n'a pas de feuille Tailwind propre) --}}
<x-filament-widgets::widget>
  <div style="border-radius:20px;overflow:hidden;background:linear-gradient(120deg,#02564A 0%,#01403A 70%);color:#fff;position:relative">
    <div style="position:absolute;right:-60px;top:-60px;width:240px;height:240px;border-radius:999px;background:rgba(79,201,192,.18)"></div>
    <div style="position:absolute;right:90px;bottom:-90px;width:180px;height:180px;border-radius:999px;background:rgba(79,201,192,.12)"></div>
    <div style="position:relative;padding:26px 28px;display:flex;flex-wrap:wrap;gap:20px;align-items:center;justify-content:space-between">
      <div>
        <p style="font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#4FC9C0;font-weight:600">{{ $date }}</p>
        <h2 style="margin-top:6px;font-size:26px;font-weight:600;line-height:1.2">{{ $salutation }} 👋</h2>
        <p style="margin-top:6px;font-size:14px;color:rgba(255,255,255,.8)">Bienvenue dans le back office d’ACEP Burkina.</p>
      </div>
      <a href="{{ $site }}" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:8px;background:#4FC9C0;color:#01403A;font-weight:600;font-size:14px;padding:10px 18px;border-radius:999px">
        <x-filament::icon icon="heroicon-o-arrow-top-right-on-square" style="width:18px;height:18px" />Voir le site
      </a>
    </div>
    @if ($raccourcis)
      <div style="position:relative;display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1px;background:rgba(255,255,255,.12);border-top:1px solid rgba(255,255,255,.12)">
        @foreach ($raccourcis as [$libelle, $url, $icone])
          <a href="{{ $url }}" style="display:flex;align-items:center;gap:10px;padding:14px 22px;background:#01403A;color:#fff;font-size:14px;font-weight:500" onmouseover="this.style.background='#02564A'" onmouseout="this.style.background='#01403A'">
            <x-filament::icon :icon="$icone" style="width:20px;height:20px;color:#4FC9C0" />{{ $libelle }}
          </a>
        @endforeach
      </div>
    @endif
  </div>
</x-filament-widgets::widget>
