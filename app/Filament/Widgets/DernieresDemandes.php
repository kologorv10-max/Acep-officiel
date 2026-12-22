<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Demandes\DemandeResource;
use App\Models\Demande;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Les 6 dernières demandes déposées sur le site (rôles qui traitent les demandes). */
class DernieresDemandes extends TableWidget
{
    protected static ?int $sort = 5;

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 8];

    public static function canView(): bool
    {
        return auth()->user()?->can('viewAny', Demande::class) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Dernières demandes')
            ->query(Demande::query()->latest()->limit(6))
            ->paginated(false)
            ->recordUrl(fn (Demande $d) => DemandeResource::getUrl('view', ['record' => $d]))
            ->emptyStateHeading('Aucune demande pour le moment')
            ->emptyStateDescription('Les demandes déposées sur le site (rappel, crédit, compte, contact, signalement) apparaîtront ici.')
            ->emptyStateIcon('heroicon-o-inbox')
            ->columns([
                // Nature sous le numéro : une colonne de moins, la date reste visible sur la largeur du bloc
                TextColumn::make('numero')->label('Dossier')->weight('bold')->visibleFrom('md')
                    ->description(fn (Demande $d) => $d->type->getLabel()),
                // Une ligne par dossier (le nom ne passe plus sur deux lignes : lignes moins hautes)
                TextColumn::make('nom')->label('Déposant')->state(fn (Demande $d) => $d->nomComplet())->limit(24)->tooltip(fn (Demande $d) => mb_strlen($d->nomComplet()) > 24 ? $d->nomComplet() : null),
                TextColumn::make('statut')->label('État')->badge()->formatStateUsing(fn (Demande $d) => $d->libelleStatut())->visibleFrom('sm'),
                TextColumn::make('created_at')->label('Reçue')->dateTime('j M, H:i')->sinceTooltip(),
            ]);
    }
}
