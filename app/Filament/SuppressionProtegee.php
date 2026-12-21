<?php

namespace App\Filament;

use App\Models\Agence;
use App\Models\Candidature;
use App\Models\Demande;
use App\Models\ImageSite;
use App\Models\OffreEmploi;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Suppressions refusées quand d'autres éléments en dépendent (audit du 19/12/2026) : une offre supprimée changeait ses
 * candidatures en « spontanées », une agence disparaissait des demandes, des images utilisées partaient en lot.
 */
class SuppressionProtegee
{
    /** Pourquoi l'élément ne peut pas être supprimé, ou null. */
    public static function raison(Model $element): ?string
    {
        return match (true) {
            $element instanceof OffreEmploi => ($n = Candidature::where('offre_emploi_id', $element->id)->count())
                ? $element->titre.' : '.$n.($n > 1 ? ' candidatures reçues' : ' candidature reçue').'. Clôturez ou dépubliez l’offre.' : null,
            $element instanceof Agence => ($n = Demande::where('agence_id', $element->id)->count())
                ? $element->nom.' : '.$n.($n > 1 ? ' demandes' : ' demande').' de clients. Dépubliez l’agence.' : null,
            $element instanceof ImageSite => ($pages = $element->pagesUtilisatrices())
                ? $element->nomFichier().' : utilisée dans '.implode(', ', $pages).'.' : null,
            default => null,
        };
    }

    public static function simple(): DeleteAction
    {
        return DeleteAction::make()->before(function (Model $record, DeleteAction $action) {
            if ($raison = self::raison($record)) {
                self::prevenir([$raison]);
                $action->halt();
            }
        });
    }

    /** Suppression groupée : refusée en entier si un seul des éléments choisis est lié, avec la liste des raisons. */
    public static function groupee(): DeleteBulkAction
    {
        return DeleteBulkAction::make()->before(function (Collection $records, DeleteBulkAction $action) {
            if ($raisons = $records->map(fn (Model $r) => self::raison($r))->filter()->values()->all()) {
                self::prevenir($raisons);
                $action->halt();
            }
        });
    }

    /** @param  list<string>  $raisons */
    private static function prevenir(array $raisons): void
    {
        Notification::make()->danger()->persistent()->title('Suppression refusée : rien n’a été supprimé')
            ->body(e(implode(' ', array_slice($raisons, 0, 5)).(count($raisons) > 5 ? ' Et '.(count($raisons) - 5).' autre(s).' : '')))->send();
    }
}
