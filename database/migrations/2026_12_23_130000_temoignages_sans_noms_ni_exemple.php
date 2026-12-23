<?php

use App\Models\PageSite;
use Illuminate\Database\Migrations\Migration;

/**
 * Accueil : légendes des photos de témoignages retirées (noms et mention
 * « Exemple » de la maquette), dans la page reprise dans l'éditeur.
 * Les images et les citations restent. Rejouable, sans effet sur une base vide.
 */
return new class extends Migration
{
    private const MOTIF = '#<figcaption\b[^>]*>(?:(?!</figcaption>).)*?\b(?:[Ee]xemple|[Ee]xample)\b(?:(?!</figcaption>).)*?</figcaption>#s';

    public function up(): void
    {
        $page = PageSite::withTrashed()->where('slug', 'accueil')->first();

        if (! $page) {
            return;
        }

        $modifie = false;

        foreach (['html', 'brouillon_html'] as $champ) {
            foreach ($page->getTranslations($champ) as $langue => $html) {
                $nouveau = preg_replace(self::MOTIF, '', (string) $html);

                if ($nouveau !== null && $nouveau !== $html) {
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
        // Légendes non rétablies.
    }
};
