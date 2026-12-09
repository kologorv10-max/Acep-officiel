{{-- Bloc « Documents à télécharger » de l'éditeur : cartes de la page Documents (téléchargements comptés). --}}
@php($documents = \App\Models\Document::publies()->get())
@if ($documents->isNotEmpty())
<ul class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">@foreach ($documents as $document)
  <li class="flex flex-col rounded-[28px] bg-white p-6 shadow-card"><div class="flex items-center gap-3"><span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand text-[22px] text-white"><i class="ico" data-icon="{{ $document->icone ?: 'file-text' }}"></i></span><span class="text-[13px] font-semibold text-muted">{{ $document->categorie }}</span></div>
    <h3 class="mt-4 text-[18px] font-semibold leading-snug">{{ $document->titre }}</h3><p class="mt-2 flex-1 text-[14px] leading-relaxed text-muted">{{ $document->description }}</p>
@if ($document->fichierPresent())
    <a href="{{ $document->url() }}" download class="mt-5 inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full bg-mint-soft px-6 text-[14px] font-semibold text-brand transition hover:bg-mint/40"><i class="ico" data-icon="download"></i>Télécharger <span class="font-normal text-muted">· PDF, {{ $document->tailleLisible() }}</span></a></li>
@else
    <span class="mt-5 inline-flex min-h-[48px] items-center justify-center rounded-full bg-cream px-6 text-[14px] font-semibold text-muted">Bientôt disponible</span></li>
@endif
@endforeach</ul>
@endif
