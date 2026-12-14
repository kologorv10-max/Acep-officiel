{{-- Main du logo ACEP en filigrane (tracé relevé sur le logo officiel ; même dessin que .motif-main de app.css).
     $classe : place, taille et couleur (currentColor) ; $tourner : true = doigts vers le haut (pied de page). --}}
@if ($tourner ?? false)
<svg aria-hidden="true" focusable="false" class="{{ $classe ?? '' }}" viewBox="0 -520 454 520" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><g transform="rotate(-90)"><path stroke-width="62" d="M222 31L95 151Q38 201 38 270Q38 421 176 421H480"/><path stroke-width="60" d="M232 162H480M232 249H480M232 336H480"/></g></svg>
@else
<svg aria-hidden="true" focusable="false" class="{{ $classe ?? '' }}" viewBox="0 0 520 454" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path stroke-width="62" d="M222 31L95 151Q38 201 38 270Q38 421 176 421H480"/><path stroke-width="60" d="M232 162H480M232 249H480M232 336H480"/></svg>
@endif
