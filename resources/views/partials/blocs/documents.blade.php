{{-- Bloc « Documents à télécharger » : cartes de la page Documents (téléchargements comptés). $options['titres'] : h3
     sous un titre de section (bloc posé dans l'éditeur), h2 directement sous le bandeau (page Documents). --}}
@php($documents = \App\Models\Document::publies()->get())
@php($balise = ($options['titres'] ?? 'h3') === 'h2' ? 'h2' : 'h3')
@if ($documents->isEmpty())
  <p class="rounded-2xl bg-cream p-6 text-[14px]">{{ __('Aucun document n’est disponible pour le moment.') }}</p>
@else
  <ul class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">@foreach ($documents as $document)
    <li class="flex flex-col rounded-[28px] bg-white p-6 shadow-card"><div class="flex items-center gap-3"><span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand text-[22px] text-white"><i class="ico " data-icon="{{ $document->icone ?: 'file-text' }}"></i></span><span class="text-[13px] font-semibold text-muted">{{ $document->categorie }}</span></div>
      <{{ $balise }} class="mt-4 text-[18px] font-semibold leading-snug">{{ $document->titre }}</{{ $balise }}><p class="mt-2 flex-1 text-[14px] leading-relaxed text-muted">{{ $document->description }}</p>
@if ($document->fichierPresent())
      <a href="{{ $document->url() }}" download class="mt-5 inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full bg-mint-soft px-6 text-[14px] font-semibold text-brand transition hover:bg-mint/40"><i class="ico " data-icon="download"></i>{{ __('Télécharger') }} <span class="sr-only">{{ $document->titre }}</span><span class="font-normal text-muted">{{ __('· PDF, :n', ['n' => $document->tailleLisible()]) }}</span></a></li>
@else
      <span class="mt-5 inline-flex min-h-[48px] items-center justify-center rounded-full bg-cream px-6 text-[14px] font-semibold text-muted">{{ __('Bientôt disponible') }}</span></li>
@endif
  @endforeach</ul>
@endif
