<?php

use App\Models\PageSite;
use Illuminate\Database\Migrations\Migration;

/**
 * Pages Crédit, Épargne et Services, section 1 : cadres des photos des
 * cartes au format 3:2 au lieu de 37:18 (bandes trop basses qui coupaient
 * les têtes). Photos du Crédit redécoupées au même format (fichiers).
 * Pages de l'éditeur, toutes langues ; rejouable, sans effet sur une base
 * vide. Les gabarits ont reçu le même changement.
 */
return new class extends Migration
{
    private const PAGES = ['credit', 'epargne', 'services'];

    public function up(): void
    {
        foreach (PageSite::withTrashed()->whereIn('slug', self::PAGES)->get() as $page) {
            $modifie = false;

            foreach (['html', 'brouillon_html'] as $champ) {
                foreach ($page->getTranslations($champ) as $langue => $html) {
                    $nouveau = str_replace('md:aspect-[37/18]', 'md:aspect-[3/2]', (string) $html);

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
    }

    public function down(): void
    {
        // Anciens cadres non rétablis.
    }
};
