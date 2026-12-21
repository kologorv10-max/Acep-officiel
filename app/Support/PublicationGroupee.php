<?php

namespace App\Support;

use App\Models\Article;
use App\Models\PageSite;
use App\Models\Produit;
use Filament\Notifications\Notification;

/**
 * « Publier » sur plusieurs pages, actualités ou fiches : même vérification que le bouton « Publier » de l'éditeur
 * (image sans description, texte d'exemple, lien vide) et toutes les langues du brouillon. Un élément à corriger
 * n'est pas publié du tout ; la notification dit lequel et pourquoi.
 */
class PublicationGroupee
{
    /** @param  iterable<PageSite|Article|Produit>  $elements
     * @return array{publies: int, refuses: list<string>} */
    public static function publier(iterable $elements, ?int $auteur): array
    {
        $publies = 0;
        $refuses = [];
        foreach ($elements as $element) {
            $langues = array_filter(array_keys(PageSite::LANGUES), fn (string $l) => filled($element->getTranslation('brouillon_html', $l, false)));
            $problemes = [];
            foreach ($langues as $langue) {
                $verification = VerificationPage::verifier((string) $element->getTranslation('brouillon_html', $langue, false), titreDansGabarit: ! $element instanceof PageSite);
                foreach ($verification['bloquants'] as $probleme) {
                    $problemes[] = ($langue === 'en' ? 'en anglais, ' : '').$probleme;
                }
            }
            if ($problemes) {
                $refuses[] = '« '.($element instanceof Produit ? $element->nom : $element->titre).' » : '.implode(' ', $problemes);

                continue;
            }
            $aPublier = array_filter($langues, fn (string $l) => $element->brouillonEnAttente($l));
            foreach ($aPublier as $langue) {
                $element->publier($langue, $auteur);
            }
            if (! $aPublier) {
                $element->update(['publie' => true] + (in_array('publie_le', $element->getFillable(), true) && ! $element->publie_le ? ['publie_le' => now()] : []));
            }
            $publies++;
        }

        return ['publies' => $publies, 'refuses' => $refuses];
    }

    /** Publie et affiche le résultat. */
    public static function executer(iterable $elements): void
    {
        ['publies' => $publies, 'refuses' => $refuses] = self::publier($elements, auth()->id());
        $titre = $publies ? $publies.($publies > 1 ? ' éléments publiés' : ' élément publié') : 'Rien n’a été publié';
        $avis = Notification::make()->title($titre);
        $refuses
            ? $avis->warning()->persistent()->body('À corriger dans l’éditeur avant de publier : '.e(implode(' ', $refuses)))
            : $avis->success();
        $avis->send();
    }
}
