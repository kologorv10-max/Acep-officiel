{{-- Bloc « Partager la page » de l'éditeur : liens de partage simples (aucun script ni traceur des réseaux), adresse et
     titre de la page affichée ; « Copier le lien » par site.js (initPartage). Option style : icones ou noms. --}}
@php
  $adresse = url()->current();
  $titre = trim(str_replace(' — ACEP Burkina', '', html_entity_decode(app('view')->yieldContent('titre'), ENT_QUOTES | ENT_HTML5))) ?: 'ACEP Burkina';
  $liens = [
      ['Facebook', 'facebook', 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($adresse)],
      ['LinkedIn', 'linkedin', 'https://www.linkedin.com/sharing/share-offsite/?url='.rawurlencode($adresse)],
      ['WhatsApp', 'message-circle', 'https://wa.me/?text='.rawurlencode($titre.' '.$adresse)],
      [__('E-mail'), 'mail', 'mailto:?subject='.rawurlencode($titre).'&body='.rawurlencode($adresse)],
  ];
  $avecNoms = ($options['style'] ?? 'icones') === 'noms';
  $rond = 'grid h-11 w-11 place-items-center rounded-full bg-brand text-[20px] text-white transition hover:bg-brand-deep';
  $pilule = 'inline-flex min-h-[44px] items-center gap-2 rounded-full border border-black/10 bg-white px-4 text-[14px] font-semibold text-brand transition hover:bg-brand hover:text-white';
@endphp
<div class="mt-6 flex flex-wrap items-center gap-3" data-partage>
  <p class="text-[14px] font-semibold text-ink">{{ __('Partager cette page') }}</p>
  <ul class="flex flex-wrap items-center gap-2">
    @foreach ($liens as [$nom, $icone, $lien])
      <li><a href="{{ $lien }}" @unless (str_starts_with($lien, 'mailto:')) target="_blank" rel="noopener" @endunless class="{{ $avecNoms ? $pilule : $rond }}" @unless ($avecNoms) aria-label="{{ __('Partager sur :reseau', ['reseau' => $nom]) }}" title="{{ $nom }}" @endunless><i class="ico {{ $avecNoms ? 'text-[18px]' : '' }}" data-icon="{{ $icone }}"></i>@if ($avecNoms){{ $nom }}@endif</a></li>
    @endforeach
    <li><button type="button" data-copier-lien="{{ $adresse }}" class="{{ $avecNoms ? $pilule : $rond }}" @unless ($avecNoms) aria-label="{{ __('Copier le lien') }}" title="{{ __('Copier le lien') }}" @endunless><i class="ico {{ $avecNoms ? 'text-[18px]' : '' }}" data-icon="link"></i>@if ($avecNoms){{ __('Copier le lien') }}@endif</button></li>
  </ul>
  <span class="text-[13px] font-semibold text-brand" role="status" aria-live="polite" data-partage-etat></span>
</div>
