<?php

use App\Models\PageSite;
use Illuminate\Database\Migrations\Migration;

/**
 * Accueil, témoignages 2 et 3 (artisan du bâtiment, cliente épargnante) : photos
 * agrandies sur ordinateur, de 180 × 260 px à 240 × 320 px (fichiers refaits en
 * 480 × 640, mêmes noms). Rejouable ; sans effet sur une base vide.
 */
return new class extends Migration
{
    public const AVANT = 'md:aspect-auto md:h-[260px] md:w-[180px] md:shrink-0';

    public const APRES = 'md:aspect-auto md:h-[320px] md:w-[240px] md:shrink-0';

    public static function appliquer(string $html): string
    {
        return str_replace(self::AVANT, self::APRES, $html);
    }

    public function up(): void
    {
        $page = PageSite::withTrashed()->where('slug', 'accueil')->first();

        if (! $page) {
            return;
        }

        $modifiee = false;

        foreach (['html', 'brouillon_html'] as $champ) {
            foreach ($page->getTranslations($champ) as $langue => $html) {
                $nouveau = self::appliquer((string) $html);

                if ($nouveau !== $html) {
                    $page->setTranslation($champ, $langue, $nouveau);
                    $modifiee = true;

                    if ($champ === 'brouillon_html') {
                        $page->setTranslation('brouillon_projet', $langue, '');
                    }
                }
            }
        }

        if ($modifiee) {
            $page->saveQuietly();
        }
    }

    public function down(): void
    {
        // Pas de retour en arrière.
    }
};
