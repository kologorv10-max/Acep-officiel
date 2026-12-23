<?php

use App\Models\PageSite;
use Illuminate\Database\Migrations\Migration;

/**
 * Accueil, carte « Encore une question ? » (près de la FAQ, « Nos conseillers
 * vous répondent ») : les trois ronds montrent des conseillers d'ACEP
 * (images/mariam.jpg, ousmane.jpg, fatou.jpg, comme le bandeau « Un conseiller
 * vous rappelle ») au lieu des visages des clients. Page de l'éditeur, toutes
 * langues ; rejouable, sans effet sur une base vide. Le gabarit a reçu le même
 * changement.
 */
return new class extends Migration
{
    public const CONSEILLERS = ['images/mariam.jpg', 'images/ousmane.jpg', 'images/fatou.jpg'];

    public static function appliquer(string $html): string
    {
        return preg_replace_callback('#<p class="flex -space-x-2">(?:(?!</p>).)*</p>#s', function (array $m): string {
            $rang = 0;

            return preg_replace_callback('#images/maquette/visage-[a-z]+\.webp#', function () use (&$rang): string {
                return self::CONSEILLERS[min($rang++, count(self::CONSEILLERS) - 1)];
            }, $m[0]);
        }, $html) ?? $html;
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
        // Anciens visages non rétablis.
    }
};
