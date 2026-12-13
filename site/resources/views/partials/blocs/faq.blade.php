{{-- Bloc « Questions fréquentes » de l'éditeur : accordéon de la page FAQ ($options['theme'], $options['nombre']). --}}
@php($questions = \App\Models\QuestionFaq::publiees()
    ->when($options['theme'] !== '', fn ($q) => $q->where('theme', $options['theme']))
    ->when($options['nombre'] !== 'tout', fn ($q) => $q->limit((int) $options['nombre']))->get())
@if ($questions->isNotEmpty())
<div data-acc-group class="space-y-2.5">@foreach ($questions as $q)<div data-acc data-open="false" class="rounded-2xl border border-black/[.07] bg-white"><button type="button" class="acc-btn flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-[15px] font-semibold" aria-expanded="false"><span class="flex items-center gap-3"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-mint-soft text-brand"><i class="ico" data-icon="{{ $q->icone ?: 'info' }}"></i></span>{{ $q->question }}</span><i class="ico acc-chev text-brand transition-transform" data-icon="chevron-down"></i></button><div class="acc-panel"><div><p class="px-5 pb-5 pl-[68px] text-[14px] leading-relaxed text-muted">{!! nl2br(\App\Support\Jetons::echapper($q->reponse), false) !!}</p></div></div></div>@endforeach</div>
<p class="mt-5"><a href="{{ url('/faq') }}" class="inline-flex items-center gap-1.5 text-[14px] font-semibold text-brand hover:underline">{{ __('Toutes les questions') }}<i class="ico" data-icon="arrow-right"></i></a></p>
@endif
