{{-- Aperçu des couleurs du site (Réglages › Paramètres du site › Couleurs) : $couleurs = [principale, secondaire]. --}}
@php
  [$p, $s] = $couleurs;
  $fonce = \App\Support\CouleursSite::melanger($p, '#000000', 0.75);
  $pale = \App\Support\CouleursSite::melanger($s, '#FFFFFF', 0.15);
  $problemes = \App\Support\CouleursSite::problemes($p, $s);
@endphp
<div style="border:1px solid rgba(0,0,0,.08);border-radius:16px;overflow:hidden;font-family:Poppins,sans-serif">
  <div style="background:{{ $p }};color:#fff;padding:18px 20px;display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between">
    <strong style="font-size:18px">Bandeau d’une page</strong>
    <span style="background:{{ $s }};color:{{ $fonce }};border-radius:999px;padding:8px 16px;font-weight:600;font-size:14px">Bouton secondaire</span>
  </div>
  <div style="background:#fff;padding:16px 20px;display:flex;flex-wrap:wrap;gap:12px;align-items:center">
    <span style="background:{{ $p }};color:#fff;border-radius:999px;padding:8px 16px;font-weight:600;font-size:14px">Bouton principal</span>
    <span style="background:{{ $pale }};color:{{ $p }};border-radius:12px;padding:8px 12px;font-weight:600;font-size:14px">Pastille et lien</span>
    <span style="color:{{ $p }};font-weight:600;font-size:14px">Lien du texte →</span>
  </div>
  <div style="background:{{ $fonce }};padding:14px 20px;font-size:13px;color:rgba(255,255,255,.85)">
    <span style="color:{{ $s }};font-weight:600;text-transform:uppercase;letter-spacing:.08em;font-size:11px">Pied de page</span> · Liens du pied de page
  </div>
</div>
@if ($problemes)
  <p style="margin-top:10px;color:#b54708;font-size:13px;font-weight:600">⚠ Conseil de lisibilité (l’enregistrement reste possible) :</p>
  <ul style="margin-top:4px;color:#b54708;font-size:13px;list-style:disc;padding-left:1.2em">
    @foreach ($problemes as $probleme)<li>{{ $probleme }}</li>@endforeach
  </ul>
@else
  <p style="margin-top:10px;color:#05603a;font-size:13px">✓ Associations lisibles (contraste d’au moins 4,5:1).</p>
@endif
