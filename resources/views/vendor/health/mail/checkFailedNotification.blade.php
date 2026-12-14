{{-- E-mail d'alerte de la surveillance du site (remplace celui de spatie/laravel-health, en anglais) --}}
@component('mail::message')
# Surveillance du site

Un ou plusieurs contrôles du site {{ config('app.url') }} signalent un problème :

@foreach($results as $result)
- **{{ $result->check->getLabel() }}** : {{ \App\Support\Surveillance::francais($result->getNotificationMessage()) }}
@endforeach

Le détail se trouve dans le back office, Administration › Surveillance. Cette alerte n'est pas renvoyée plus d'une fois par heure.
@endcomponent
