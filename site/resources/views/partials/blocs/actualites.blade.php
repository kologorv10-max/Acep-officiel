{{-- Bloc « Dernières actualités » de l'éditeur : cartes de la page Actualités ($options['nombre']). --}}
@php($articles = \App\Models\Article::visibles()->limit((int) $options['nombre'])->get())
@if ($articles->isNotEmpty())
<div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">@foreach ($articles as $article)
@include('partials.carte-article')
@endforeach</div>
<p class="mt-6"><a href="{{ url('/actualites') }}" class="inline-flex items-center gap-1.5 text-[14px] font-semibold text-brand hover:underline">{{ __('Toutes les actualités') }}<i class="ico" data-icon="arrow-right"></i></a></p>
@endif
