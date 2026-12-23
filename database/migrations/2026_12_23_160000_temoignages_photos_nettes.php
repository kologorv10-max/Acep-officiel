<?php

use App\Models\PageSite;
use Illuminate\Database\Migrations\Migration;

/**
 * Accueil, témoignages 2 et 3 : photos de studio plus nettes (artisan du
 * bâtiment, client épargnant) à la place des photos de boutique, et
 * citations adaptées (inventées, à faire valider par ACEP). Page de
 * l'éditeur, toutes langues ; rejouable, sans effet sur une base vide. Le
 * gabarit a reçu les mêmes changements.
 */
return new class extends Migration
{
    public const IMAGES = [
        'images/photos/temoignage-materiaux.webp' => 'images/photos/temoignage-chantier.webp',
        'images/photos/temoignage-ustensiles.webp' => 'images/photos/temoignage-epargnant.webp',
    ];

    public const TEXTES = [
        'fr' => [
            'Grâce à mon crédit, j’achète le ciment et les tôles en gros, à meilleur prix.' => 'Avec mon crédit ACEP, j’ai acheté le matériel qu’il me fallait pour prendre plus de chantiers.',
            'J’épargne chaque semaine chez ACEP : c’est ce qui m’a permis d’agrandir ma boutique.' => 'Je mets de côté chaque semaine chez ACEP. Le jour où j’ai eu besoin d’argent, mon épargne était là.',
        ],
        'en' => [
            'Thanks to my loan, I buy cement and roofing sheets in bulk, at a better price.' => 'With my ACEP loan, I bought the equipment I needed to take on more building jobs.',
            'I save every week with ACEP: that is what allowed me to expand my shop.' => 'I put money aside every week with ACEP. The day I needed it, my savings were there.',
        ],
    ];

    public static function appliquer(string $html, string $langue): string
    {
        return strtr(strtr($html, self::IMAGES), self::TEXTES[$langue] ?? []);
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
                $nouveau = self::appliquer((string) $html, $langue);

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
        // Anciennes photos et citations non rétablies.
    }
};
