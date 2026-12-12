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

    /** Plage du jour ISO (1 = lundi) : [ouverture, fermeture] en HH:MM, ou null si fermé ce jour-là. */
    public static function plage(ParametresSite $parametres, int $jour): ?array
    {
        if (in_array($jour, self::jours($parametres), true)) {
            return [$parametres->heure_ouverture, $parametres->heure_fermeture];
        }

        return $jour === 6 && $parametres->ouvertLeSamedi() ? [$parametres->samedi_ouverture, $parametres->samedi_fermeture] : null;
    }

    /**
     * [ouvert, texte] ; texte vide si les jours ne sont pas reconnus. Fermé : heure de la prochaine ouverture
     * (« ouvre à 8h00 » le vendredi soir si le samedi est ouvert ; jour nommé si ce n'est ni aujourd'hui ni demain).
     */
    public static function maintenant(ParametresSite $parametres, ?CarbonInterface $instant = null): array
    {
        if (! self::jours($parametres)) {
            return [false, ''];
        }
        $instant = ($instant ?? Carbon::now())->copy()->setTimezone('Africa/Ouagadougou');
        $heure = $instant->format('H:i');
        $aujourdhui = self::plage($parametres, $instant->isoWeekday());
        if ($aujourdhui && $heure >= $aujourdhui[0] && $heure < $aujourdhui[1]) {
            return [true, __('Ouvert · ferme à :h', ['h' => ParametresSite::heure($aujourdhui[1])])];
        }
        if ($aujourdhui && $heure < $aujourdhui[0]) {
            return [false, __('Fermé · ouvre à :h', ['h' => ParametresSite::heure($aujourdhui[0])])];
        }
        for ($n = 1; $n <= 7; $n++) {
            $jour = $instant->copy()->addDays($n);
            if ($plage = self::plage($parametres, $jour->isoWeekday())) {
                return [false, $n === 1
                    ? __('Fermé · ouvre à :h', ['h' => ParametresSite::heure($plage[0])])
                    : __('Fermé · ouvre :jour à :h', ['jour' => $jour->locale(app()->getLocale())->dayName, 'h' => ParametresSite::heure($plage[0])])];
            }
        }

        return [false, ''];
    }
}
