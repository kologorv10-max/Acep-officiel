{{-- Message d'erreur d'un formulaire : rempli par le script du site, ou par le serveur au retour sans JavaScript --}}
@php($erreursFormulaire = \App\Support\Formulaires::erreurs($id))
<p data-form-alert @if (! $erreursFormulaire) hidden @endif role="alert" class="rounded-xl bg-[#FEF3F2] px-4 py-3 text-[13px] font-medium text-[#B42318]">@if ($erreursFormulaire){{ __('Certains champs sont à corriger :') }} {{ implode(' ', $erreursFormulaire) }}@endif</p>
