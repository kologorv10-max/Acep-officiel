<?php

namespace App\Support;

use App\Settings\ParametresSite;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * « Ouvert · ferme à 16h00 » / « Fermé · ouvre à 7h30 » des fiches d'agences (maquette définitive), d'après les
 * horaires du réseau (Réglages › Paramètres du site), à l'heure de Ouagadougou. Jours non reconnus : pas de statut.
 */
class StatutAgence
{
    private const JOURS = ['lundi' => 1, 'mardi' => 2, 'mercredi' => 3, 'jeudi' => 4, 'vendredi' => 5, 'samedi' => 6, 'dimanche' => 7];

    /** Jours ouvrés (ISO, 1 = lundi) lus dans « Lundi – vendredi » ou « Lundi, mercredi ». */
    public static function jours(ParametresSite $parametres): array
    {
        $texte = mb_strtolower($parametres->jours_ouverture);
        preg_match_all('/'.implode('|', array_keys(self::JOURS)).'/u', $texte, $trouves);
        $numeros = array_map(fn ($j) => self::JOURS[$j], $trouves[0]);
        if (count($numeros) === 2 && preg_match('/[–—-]| au | à /u', $texte)) {
            return range(min($numeros), max($numeros));
        }

        return array_values(array_unique($numeros));
    }

    /** [ouvert, texte] ; texte vide si les jours ne sont pas reconnus. */
    public static function maintenant(ParametresSite $parametres, ?CarbonInterface $instant = null): array
    {
        $jours = self::jours($parametres);
        if (! $jours) {
            return [false, ''];
        }
        $instant = ($instant ?? Carbon::now())->copy()->setTimezone('Africa/Ouagadougou');
        $heure = $instant->format('H:i');
        $ouvert = in_array($instant->isoWeekday(), $jours, true)
            && $heure >= $parametres->heure_ouverture && $heure < $parametres->heure_fermeture;

        return $ouvert
            ? [true, __('Ouvert · ferme à :h', ['h' => ParametresSite::heure($parametres->heure_fermeture)])]
            : [false, __('Fermé · ouvre à :h', ['h' => ParametresSite::heure($parametres->heure_ouverture)])];
    }
}
