<?php

use App\Models\PageSite;
use Illuminate\Database\Migrations\Migration;

/**
 * Accueil, premier témoignage (pagnes) : photo agrandie sur ordinateur, de
 * 260 × 300 px à 340 × 380 px (fichier refait en plus haute définition, même nom).
 * Rejouable ; sans effet sur une base vide.
 */
return new class extends Migration
{
    public const AVANT = 'temoignage-pagnes.webp" alt="" loading="lazy" class="hidden h-[300px] w-[260px] ';

    public const APRES = 'temoignage-pagnes.webp" alt="" loading="lazy" class="hidden h-[380px] w-[340px] ';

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
