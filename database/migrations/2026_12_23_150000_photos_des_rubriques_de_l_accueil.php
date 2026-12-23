<?php

use App\Models\PageSite;
use Illuminate\Database\Migrations\Migration;

/**
 * Accueil, bandeau : photos des quatre rubriques (Crédit, Épargne, Compte,
 * Autres services) qui correspondent à la rubrique (billets, tirelire,
 * signature, téléphone), tirées de la séance photo d'ACEP. Les fichiers
 * visage-* restent (utilisés ailleurs sur l'accueil). Page de l'éditeur,
 * toutes langues ; rejouable, sans effet sur une base vide. Le gabarit a
 * reçu les mêmes changements.
 */
return new class extends Migration
{
    /** Classe propre aux images du bandeau. */
    private const CLASSE = 'group-hover:scale-[1.06]';

    public const IMAGES = [
        'images/maquette/visage-ousmane.webp' => 'images/photos/rubrique-credit.webp',
        'images/maquette/visage-mariam.webp' => 'images/photos/rubrique-epargne.webp',
        'images/maquette/visage-fatou.webp' => 'images/photos/rubrique-compte.webp',
        'images/maquette/visage-karim.webp' => 'images/photos/rubrique-services.webp',
    ];

    public static function appliquer(string $html): string
    {
        return preg_replace_callback('#<img\b[^>]*>#', function ($m) {
            $balise = $m[0];
            if (! str_contains($balise, self::CLASSE)) {
                return $balise;
            }

            return strtr($balise, self::IMAGES);
        }, $html);
    }

    public function up(): void
    {
        $page = PageSite::withTrashed()->where('slug', 'accueil')->first();

        if (! $page) {
            return;
        }

        $modifie = false;

        foreach (['html', 'brouillon_html'] as $champ) {
            foreach ($page->getTranslations($champ) as $langue => $html) {
                $nouveau = self::appliquer((string) $html);

                if ($nouveau !== $html) {
                    $page->setTranslation($champ, $langue, $nouveau);
                    $modifie = true;

                    if ($champ === 'brouillon_html') {
                        $page->setTranslation('brouillon_projet', $langue, '');
                    }
                }
            }
        }

        if ($modifie) {
            $page->saveQuietly();
        }
    }

    public function down(): void
    {
        // Anciennes photos non rétablies.
    }
};
