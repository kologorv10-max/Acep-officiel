{{-- Options « agence » des formulaires : agences publiées (écran Agences du back office), groupées par ville,
     ou en liste simple « Ville — Agence » ($plat). --}}
@if ($plat ?? false)
@foreach ($site->agences() as $agence)<option value="{{ $agence->slug }}">{{ $agence->ville }} — {{ $agence->nomCourt() }}{{ $agence->est_siege ? ' '.__('(siège)') : '' }}</option>@endforeach
@else
@foreach ($site->agences()->groupBy('ville') as $ville => $agencesVille)<optgroup label="{{ $ville }}">@foreach ($agencesVille as $agence)<option value="{{ $agence->slug }}">{{ $agence->nomCourt() }}{{ $agence->est_siege ? ' '.__('(siège)') : '' }}</option>@endforeach</optgroup>@endforeach
@endif
