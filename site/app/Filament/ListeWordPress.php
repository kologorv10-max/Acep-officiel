<?php

namespace App\Filament;

use App\Models\Article;
use App\Models\Produit;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;

/**
 * Listes des actualités et des produits et services à la façon de WordPress (comme l'écran Pages) : cellule « Titre »
 * avec liens d'action au survol, menu ⋮ (éditeur, Réglages, Voir, corbeille), actions groupées (publier, dépublier,
 * corbeille), onglets avec compteurs. $ressource : classe de la ressource Filament ; $libelle : « l'actualité »…
 */
class ListeWordPress
{
    /** Colonne « Titre » : nom, mention (Brouillon…), précision (ligne grise), liens au survol. */
    public static function titre(string $colonne, string $libelle, string $ressource, Closure $nom, Closure $mention, ?Closure $precision = null): TextColumn
    {
        return TextColumn::make($colonne)->label($libelle)->sortable()
            ->searchable(query: fn (Builder $q, string $search) => $q->where(fn ($r) => $r->where($colonne, 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%")))
            // HtmlString (et non html(), qui nettoierait les wire:click des liens d'action) : vue à valeurs échappées
            ->formatStateUsing(fn (Article|Produit $record) => new HtmlString(view('filament.liste-wp.titre', [
                'cle' => (string) $record->getKey(),
                'nom' => $nom($record),
                'mention' => $record->trashed() ? null : $mention($record),
                'precision' => $precision ? $precision($record) : null,
                'corbeille' => $record->trashed(),
                'editeur' => $ressource::canEdit($record) && ! $record->trashed() ? $ressource::getUrl('editeur', ['record' => $record]) : null,
                'reglages' => $ressource::canEdit($record) && ! $record->trashed() ? $ressource::getUrl('edit', ['record' => $record]) : null,
                'voir' => self::enLigne($record) && ! $record->trashed() ? $record->url() : null,
            ])->render()));
    }

    /** Menu ⋮ de chaque ligne (mêmes actions que les liens au survol). */
    public static function actions(string $ressource, string $libelle): ActionGroup
    {
        return ActionGroup::make([
            Action::make('editeur')->label('Modifier avec l’éditeur')->icon(Heroicon::OutlinedPaintBrush)
                ->url(fn ($record) => $ressource::getUrl('editeur', ['record' => $record]))
                ->visible(fn ($record) => $ressource::canEdit($record) && ! $record->trashed()),
            EditAction::make()->label('Réglages')->icon(Heroicon::OutlinedCog6Tooth)
                ->visible(fn ($record) => ! $record->trashed()),
            Action::make('voir')->label('Voir')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->url(fn ($record) => $record->url(), shouldOpenInNewTab: true)
                ->visible(fn ($record) => self::enLigne($record) && ! $record->trashed()),
            DeleteAction::make('corbeille')->label('Mettre à la corbeille')->icon(Heroicon::OutlinedTrash)
                ->modalHeading('Mettre '.$libelle.' à la corbeille')
                ->modalDescription('L’adresse répondra « page introuvable ». Récupérable 30 jours dans la corbeille.')
                ->modalSubmitActionLabel('Mettre à la corbeille')
                ->successNotificationTitle('Mis à la corbeille'),
            RestoreAction::make('restaurer')->label('Restaurer')->successNotificationTitle('Restauré'),
            ForceDeleteAction::make('supprimer')->label('Supprimer définitivement')
                ->modalDescription('L’élément et son historique sont supprimés définitivement. Impossible de revenir en arrière.'),
        ]);
    }

    /** Actions groupées : publier (le brouillon de l'éditeur est mis en ligne), dépublier, corbeille. */
    public static function actionsGroupees(string $modele): array
    {
        return [
            BulkAction::make('publier')->label('Publier')->icon(Heroicon::OutlinedGlobeAlt)
                ->requiresConfirmation()->modalDescription('Les éléments choisis sont mis en ligne, avec le texte de leur brouillon.')
                ->authorize(fn () => auth()->user()?->can('update', new $modele))
                ->action(function (Collection $elements) {
                    $elements->each(fn (Article|Produit $e) => filled($e->getTranslation('brouillon_html', 'fr', false))
                        ? $e->publier('fr', auth()->id()) : $e->update(['publie' => true]));
                    Notification::make()->success()->title('Publié')->send();
                })->deselectRecordsAfterCompletion(),
            BulkAction::make('depublier')->label('Dépublier')->icon(Heroicon::OutlinedEyeSlash)
                ->requiresConfirmation()->modalDescription('Les éléments choisis ne sont plus visibles sur le site (leur contenu est conservé).')
                ->authorize(fn () => auth()->user()?->can('update', new $modele))
                ->action(function (Collection $elements) {
                    $elements->each->update(['publie' => false]);
                    Notification::make()->success()->title('Dépublié')->send();
                })->deselectRecordsAfterCompletion(),
            DeleteBulkAction::make()->label('Mettre à la corbeille'),
            RestoreBulkAction::make()->label('Restaurer'),
            ForceDeleteBulkAction::make()->label('Supprimer définitivement'),
        ];
    }

    /**
     * Onglets (paramètre nommé $query : Filament fournit la requête d'après ce nom ; compteurs en fonctions, calculés à
     * l'affichage). $filtres : nom => [libellé, filtre de requête]. Onglet « Corbeille » ajouté ; choisi par ?tab=corbeille.
     */
    public static function onglets(string $modele, array $filtres): array
    {
        $onglets = [];
        foreach ($filtres as $nom => [$libelle, $filtre]) {
            $onglets[$nom] = Tab::make($libelle)
                ->badge(fn () => $modele::query()->when($filtre, $filtre)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull($query->getModel()->getQualifiedDeletedAtColumn())->when($filtre, $filtre));
        }
        $onglets['corbeille'] = Tab::make('Corbeille')->badge(fn () => $modele::onlyTrashed()->count())->badgeColor('gray')
            ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull($query->getModel()->getQualifiedDeletedAtColumn()));

        return $onglets;
    }

    private static function enLigne(Article|Produit $element): bool
    {
        return $element instanceof Article ? $element->estVisible() : (bool) $element->publie;
    }
}
