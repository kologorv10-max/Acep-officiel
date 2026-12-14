{{-- Aperçu des tailles des textes (Réglages › Paramètres du site › Tailles des textes) : $tailles = [réglage => %]. --}}
@php
  // Tailles de référence de la charte (bandeau, section, carte, paragraphe), multipliées par l'échelle choisie
  $taille = fn (string $reglage, int $px) => round($px * ($tailles[$reglage] ?? 100) / 100, 1).'px';
@endphp
<div style="border:1px solid rgba(0,0,0,.08);border-radius:16px;padding:18px 22px;font-family:Poppins,sans-serif;color:#1e2b28;background:#fff">
  <p style="margin:0 0 10px;font-size:11px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:#4b5b57">Aperçu (tailles sur ordinateur)</p>
  <div style="font-size:{{ $taille('taille_h1', 44) }};font-weight:600;line-height:1.15">Titre principal de la page</div>
  <div style="margin-top:14px;font-size:{{ $taille('taille_h2', 34) }};font-weight:600;line-height:1.2">Titre d’une section</div>
  <div style="margin-top:12px;font-size:{{ $taille('taille_titres', 22) }};font-weight:600;line-height:1.3">Titre d’une carte</div>
  <div style="margin-top:6px;font-size:{{ $taille('taille_texte', 16) }};line-height:1.65;color:#4b5b57;max-width:62ch">Un paragraphe du site : les crédits, l’épargne et les services d’ACEP Burkina, expliqués simplement.</div>
</div>
