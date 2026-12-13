<!DOCTYPE html>
{{--
  Gabarit du site public (maquette officielle v2). Chaque page fournit : titre, description, rubrique (lien actif du
  menu : credit, epargne, services, apropos, agences, actualites ; vide sinon), leaflet (carte des agences), contenu.
--}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>@yield('titre', 'ACEP Burkina')</title>
  <meta name="description" content="@yield('description')" />
  <meta name="theme-color" content="{{ \App\Support\CouleursSite::enVigueur($parametres)[0] }}" />
  {{-- Même page dans chaque langue (étape 6c) --}}
@foreach (\App\Support\Langues::LANGUES as $codeLangue => $nomLangue)
  <link rel="alternate" hreflang="{{ $codeLangue }}" href="{{ \App\Support\Langues::urlPageCourante($codeLangue) }}" />
@endforeach
  <link rel="alternate" hreflang="x-default" href="{{ \App\Support\Langues::urlPageCourante(\App\Support\Langues::PAR_DEFAUT) }}" />
  <link rel="icon" href="{{ asset('images/logo-acep.png') }}" />
  {{-- Poppins hébergée sur le site (pas d'appel à Google Fonts) : graisses les plus utilisées préchargées --}}
  <link rel="preload" href="{{ asset('fonts/poppins/poppins-400-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="{{ asset('fonts/poppins/poppins-600-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
  @hasSection('leaflet')
    {{-- Carte des agences : Leaflet (cdnjs), chargé avant les scripts du site qui l'utilisent --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js" defer></script>
  @endif
  {{-- Données des scripts (coordonnées, agences, assistant, simulateur), lues par resources/js/maquette/data.js --}}
  <script type="application/json" id="acep-donnees">{!! json_encode($site->pourScript(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  {{-- Couleurs du site choisies dans Réglages › Paramètres du site (rien avec la charte ACEP) --}}
  @if (filled($couleursSite = \App\Support\CouleursSite::css($parametres)))
  <style>{!! $couleursSite !!}</style>
  @endif
  {{-- Tailles des textes choisies dans Réglages › Paramètres du site (rien avec la charte ACEP) --}}
  @if (filled($typographieSite = \App\Support\TypographieSite::css($parametres)))
  <style>{!! $typographieSite !!}</style>
  @endif
  @if (\App\Support\Formulaires::turnstileActif())
  {{-- Anti-robot des formulaires (Cloudflare Turnstile invisible) : widget rendu par le script du site à l'envoi --}}
  <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit" async defer></script>
  @endif
  @stack('head')
</head>
<body class="bg-white font-sans text-ink">
@include('partials.entete', ['rubrique' => trim($__env->yieldContent('rubrique'))])
<main id="main">
@php($contenuPage = $__env->yieldContent('contenu'))
@if (\App\Support\Langues::contenuNonTraduit())
@include('partials.langues.non-traduit')
@endif
{!! $contenuPage !!}
</main>
@include('partials.pied')
@include('partials.barre-mobile')
@include('partials.assistant')
@include('partials.tiroir-rappel')
</body>
</html>
