{{-- Page d'erreur autonome (403, 419, 429, 500, 503) : ni base de données, ni gabarit du site (ils peuvent être en cause).
     $code, $titre, $texte ; $compte = proposer le tableau de bord et la déconnexion. --}}
@php
    $compte = ($compte ?? false) && auth()->check() ? auth()->user() : null;
    $panneau = $compte && rescue(fn () => $compte->canAccessPanel(\Filament\Facades\Filament::getPanel('admin')), false, false);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ $titre }} — ACEP Burkina</title>
<style>
body{margin:0;min-height:100vh;display:grid;place-items:center;background:#E3F4EF;color:#10231E;font:400 16px/1.6 Poppins,system-ui,sans-serif}
main{max-width:560px;padding:40px 24px;text-align:center}
.code{margin:0;font-size:84px;font-weight:600;line-height:1;color:#1E5347}
h1{margin:16px 0 8px;font-size:28px;line-height:1.2}
p{margin:0 0 8px;color:#55665F}
.actions{display:flex;flex-wrap:wrap;justify-content:center;gap:12px;margin-top:28px}
.bouton{display:inline-flex;align-items:center;min-height:48px;padding:0 24px;border:0;border-radius:999px;background:#fff;color:#1E5347;font:600 14px Poppins,system-ui,sans-serif;text-decoration:none;cursor:pointer}
.principal{background:#1E5347;color:#fff}
.bouton:focus-visible{outline:3px solid #1E5347;outline-offset:3px}
form{margin:0}
</style>
</head>
<body>
<main>
  <p class="code" aria-hidden="true">{{ $code }}</p>
  <h1>{{ $titre }}</h1>
  <p>{{ $texte }}</p>
  @if ($compte)
    <p>{{ __('Compte connecté : :nom.', ['nom' => $compte->name]) }}</p>
  @endif
  <div class="actions">
    @if ($panneau)
      <a class="bouton principal" href="{{ url('/admin') }}">{{ __('Retour au tableau de bord') }}</a>
    @endif
    <a class="bouton @if (! $panneau) principal @endif" href="{{ url('/') }}">{{ __('Retour à l’accueil du site') }}</a>
    @if ($compte)
      <form method="post" action="{{ url('/admin/logout') }}">@csrf<button class="bouton" type="submit">{{ __('Changer de compte') }}</button></form>
    @endif
  </div>
</main>
</body>
</html>
