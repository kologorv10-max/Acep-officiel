{{-- Candidature en ligne : pages Qui sommes-nous, Recrutements et offre détaillée ($offreChoisie : slug présélectionné).
     Poste visé : candidature spontanée ou une offre ouverte. Envoyé au serveur (étape 5). --}}
@php $numeroTitre = ctype_digit((string) ($options['numero'] ?? '')) ? $options['numero'] : null; @endphp
<section id="postuler" class="scroll-mt-28 {{ $numeroTitre ? ($numeroTitre % 2 ? 'py-8 md:py-16' : 'bg-mint-soft py-8 md:py-16') : 'py-10' }}"><div class="wrap max-w-[860px]"><div class=" max-w-[760px]">@if ($numeroTitre)<h2 class="flex items-center gap-3 text-[24px] font-semibold leading-tight tracking-[-.02em] text-ink md:gap-4 md:text-[34px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white md:h-11 md:w-11 md:text-[20px]">{{ $numeroTitre }}</span><span>{{ __('Postuler en ligne') }}</span></h2>@else<p class="eyebrow text-brand">{{ __('Candidature') }}</p><h2 class="mt-2 text-[26px] font-semibold leading-[1.12] tracking-[-.02em] md:text-[36px] text-ink">{{ __('Postuler en ligne') }}</h2>@endif<p class="mt-3 max-w-[640px] text-[15px] leading-relaxed text-muted ">{{ __('Candidature à une offre ou candidature spontanée. Vous recevez un accusé de réception.') }}</p></div>
  <form id="cand" {!! \App\Support\Formulaires::attributs('cand') !!} data-form data-ref-prefix="CAND" class="mt-6 space-y-6 rounded-[28px] bg-white p-6 shadow-card md:p-10">
    <div class="grid gap-5 md:grid-cols-2">
      <div data-field class="md:col-span-2"><label class="lbl" for="cand-offre">{{ __('Poste visé') }} <span class="req" aria-hidden="true">*</span></label>
<select class="fld" id="cand-offre" name="offre" required><option value="spontanee" @selected(empty($offreChoisie))>{{ __('Candidature spontanée') }}</option>@foreach (\App\Models\OffreEmploi::ouvertes()->get() as $offreOuverte)<option value="{{ $offreOuverte->slug }}" @selected(($offreChoisie ?? null) === $offreOuverte->slug)>{{ $offreOuverte->titre }}</option>@endforeach</select></div>
      <div data-field class=""><label class="lbl" for="cand-prenom">{{ __('Prénom') }} <span class="req" aria-hidden="true">*</span></label>
<input class="fld" id="cand-prenom" name="prenom" type="text" required autocomplete="given-name" ></div><div data-field class=""><label class="lbl" for="cand-nom">{{ __('Nom') }} <span class="req" aria-hidden="true">*</span></label>
<input class="fld" id="cand-nom" name="nom" type="text" required autocomplete="family-name" ></div>
      <div data-field class=""><label class="lbl" for="cand-email">{{ __('E-mail') }} <span class="req" aria-hidden="true">*</span></label>
<input class="fld" id="cand-email" name="email" type="email" required placeholder="{{ __('nom@domaine.com') }}" autocomplete="email" ></div><div data-field class=""><label class="lbl" for="cand-telephone">{{ __('Téléphone') }} <span class="req" aria-hidden="true">*</span></label>
<input class="fld" id="cand-telephone" name="telephone" type="tel" required placeholder="+226 70 00 00 00" autocomplete="tel" ></div>
      <div data-field class=""><label class="lbl" for="cand-ville">{{ __('Ville souhaitée') }}</label>
<select class="fld" id="cand-ville" name="ville"><option value="">{{ __('Choisir…') }}</option>@foreach (array_keys($site->villes()) as $ville)<option value="{{ $ville }}">{{ $ville }}</option>@endforeach</select></div><div data-field class=""><label class="lbl" for="cand-diplome">{{ __('Dernier diplôme obtenu') }} <span class="text-muted font-normal">{{ __('(facultatif)') }}</span></label>
<input class="fld" id="cand-diplome" name="diplome" type="text" ></div>
      <div data-field class=""><span class="lbl" id="cand-cv-lbl">{{ __('CV') }} <span class="req" aria-hidden="true">*</span></span>
<label for="cand-cv" class="mt-1.5 flex cursor-pointer items-center gap-3 rounded-xl border border-dashed border-brand/40 bg-mint-soft/50 px-4 py-3 text-[13px] hover:bg-mint-soft">
<span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-white text-brand"><i class="ico " data-icon="upload"></i></span>
<span><span class="font-semibold text-brand">{{ __('Joindre un fichier') }}</span><br><span class="text-[12px] text-muted" data-file-name="cv">{{ __('Aucun fichier choisi') }}</span></span></label>
<input class="sr-only" id="cand-cv" name="cv" type="file" accept=".pdf,.doc,.docx" data-max-mb="5" required aria-labelledby="cand-cv-lbl">
<p class="hint">{{ __('Formats : .pdf, .doc, .docx · 5 Mo maximum.') }}</p></div><div data-field class=""><span class="lbl" id="cand-lettre-lbl">{{ __('Lettre de motivation') }} <span class="text-muted font-normal">{{ __('(facultatif)') }}</span></span>
<label for="cand-lettre" class="mt-1.5 flex cursor-pointer items-center gap-3 rounded-xl border border-dashed border-brand/40 bg-mint-soft/50 px-4 py-3 text-[13px] hover:bg-mint-soft">
<span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-white text-brand"><i class="ico " data-icon="upload"></i></span>
<span><span class="font-semibold text-brand">{{ __('Joindre un fichier') }}</span><br><span class="text-[12px] text-muted" data-file-name="lettre">{{ __('Aucun fichier choisi') }}</span></span></label>
<input class="sr-only" id="cand-lettre" name="lettre" type="file" accept=".pdf,.doc,.docx" data-max-mb="5" aria-labelledby="cand-lettre-lbl">
<p class="hint">{{ __('Formats : .pdf, .doc, .docx · 5 Mo maximum.') }}</p></div>
      <div data-field class="md:col-span-2"><label class="lbl" for="cand-message">{{ __('Message') }}</label>
<textarea class="fld" id="cand-message" name="message" rows="4" minlength="0"></textarea></div>
    </div>
    <div class="space-y-4 rounded-2xl bg-cream p-4">
<div data-field><label class="flex items-start gap-3 text-[13px] leading-relaxed"><input type="checkbox" name="consentement" required class="mt-0.5 h-5 w-5 shrink-0 accent-brand" data-msg="{{ __('Votre accord est nécessaire pour traiter votre demande.') }}">
<span>{{ __('J’accepte qu’ACEP Burkina traite ces informations pour étudier votre candidature (conservation : 24 mois après le dépôt), conformément à la') }} <a href="{{ url('/confidentialite') }}" class="font-semibold text-brand underline">{{ __('politique de confidentialité') }}</a>. <span class="req" aria-hidden="true">*</span></span></label></div>
<p class="text-[11px] text-muted"><span class="req">*</span> {{ __('Champs obligatoires. Vos informations sont conservées en cas d’erreur de saisie.') }}</p>
@include('partials.formulaires.protection', ['id' => 'cand'])
@include('partials.formulaires.alerte', ['id' => 'cand'])</div>
    <button type="submit" class="group inline-flex min-h-[50px] items-center gap-2 rounded-full bg-brand px-7 text-[14px] font-semibold text-white transition hover:bg-brand-deep">{{ __('Envoyer ma candidature') }}<i class="ico " data-icon="send"></i></button>
  </form>
  @php($envoi = \App\Support\Formulaires::envoi('cand'))<div data-success @unless ($envoi) hidden @endunless class="rounded-3xl bg-mint-soft p-8 text-center" role="status">
<span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-brand text-[28px] text-white"><i class="ico " data-icon="check"></i></span>
<h3 class="mt-5 text-[24px] font-semibold text-ink">{{ __('Candidature envoyée') }}</h3>
<p class="mx-auto mt-3 max-w-[520px] text-[14px] leading-relaxed text-muted">{{ __('Merci ! Votre candidature a bien été transmise au service des ressources humaines.') }}</p>
<p class="mx-auto mt-5 inline-flex flex-wrap items-center gap-2 rounded-full bg-white px-5 py-2.5 text-[14px]">{{ __('Votre numéro :') }} <strong class="font-semibold text-brand" data-ref>{{ $envoi['numero'] ?? '' }}</strong></p>
<p class="mt-2 text-[11px] text-muted">{{ __('Enregistré le') }} <span data-when>{{ $envoi['le'] ?? '' }}</span> {{ __('· un accusé de réception est envoyé à votre adresse e-mail si vous l’avez indiquée.') }}</p>

<button type="button" data-reset-form="#cand" class="mt-6 rounded-full border border-brand px-5 py-2.5 text-[13px] font-semibold text-brand hover:bg-brand hover:text-white">{{ __('Faire une autre demande') }}</button>
</div>
</div></section>
