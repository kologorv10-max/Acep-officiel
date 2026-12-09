{{-- Chiffres clés (Réglages › Paramètres du site › Chiffres clés ; agences et villes d'après l'écran Agences) :
     bloc de l'éditeur et page Qui sommes-nous (balisage de la maquette). --}}
@php($fr = fn (int $n) => number_format($n, 0, ',', ' '))
<dl class="grid grid-cols-2 gap-4 md:grid-cols-3">
  <div class="rounded-2xl border-t-4 border-mint bg-white p-6 shadow-card"><dd class="text-[34px] font-semibold tracking-tight text-brand">{{ $parametres->annee_creation }}</dd><dt class="mt-1 text-[13px] text-muted">{{ __('début des activités au Burkina Faso (octobre)') }}</dt></div>
  <div class="rounded-2xl border-t-4 border-mint bg-white p-6 shadow-card"><dd class="text-[34px] font-semibold tracking-tight text-brand">{{ __('+:n Mds', ['n' => $fr($parametres->milliards_decaisses)]) }}</dd><dt class="mt-1 text-[13px] text-muted">{{ __('de FCFA décaissés depuis la création') }}</dt></div>
  <div class="rounded-2xl border-t-4 border-mint bg-white p-6 shadow-card"><dd class="text-[34px] font-semibold tracking-tight text-brand">+{{ $fr($parametres->entreprises_financees) }}</dd><dt class="mt-1 text-[13px] text-muted">{{ __('entreprises financées') }}</dt></div>
  <div class="rounded-2xl border-t-4 border-mint bg-white p-6 shadow-card"><dd class="text-[34px] font-semibold tracking-tight text-brand">{{ $site->nombreAgences() }}</dd><dt class="mt-1 text-[13px] text-muted">{{ __('agences dans :n villes', ['n' => count($site->villes())]) }}</dt></div>
  <div class="rounded-2xl border-t-4 border-mint bg-white p-6 shadow-card"><dd class="text-[34px] font-semibold tracking-tight text-brand">{{ __('+:n ans', ['n' => $parametres->annees_groupe]) }}</dd><dt class="mt-1 text-[13px] text-muted">{{ __('d\'expérience de la marque ACEP en Afrique') }}</dt></div>
  <div class="rounded-2xl border-t-4 border-mint bg-white p-6 shadow-card"><dd class="text-[34px] font-semibold tracking-tight text-brand">{{ __('4 pays') }}</dd><dt class="mt-1 text-[13px] text-muted">{{ __('Groupe ACEP : Burkina Faso, Cameroun, Madagascar, Niger') }}</dt></div>
</dl>
