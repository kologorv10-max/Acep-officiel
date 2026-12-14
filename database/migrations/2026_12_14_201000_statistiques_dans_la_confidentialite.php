<?php

use App\Models\PageSite;
use Illuminate\Database\Migrations\Migration;

/**
 * Politique de confidentialité déjà reprise dans l'éditeur : phrase sur les statistiques de fréquentation (sans cookie,
 * IP non conservée) et ligne « 25 mois » du tableau des durées, comme dans le gabarit. Rejouable : rien si la page
 * parle déjà des statistiques ou si les repères sont introuvables. Projet GrapesJS du brouillon vidé.
 */
return new class extends Migration
{
    private const REPERE = 'Le site ne dépose aucun cookie de mesure d’audience.';

    private const PHRASE = ' Il compte lui-même les pages consultées pour établir des statistiques de fréquentation anonymes (page, jour, type d’appareil, site d’où vous venez) : aucun cookie, aucun service extérieur, et votre adresse IP n’est pas conservée.';

    public function up(): void
    {
        $page = PageSite::withTrashed()->where('slug', 'confidentialite')->first();
        if (! $page) {
            return;
        }
        $modifie = false;
        foreach (['html', 'brouillon_html'] as $champ) {
            foreach ($page->getTranslations($champ) as $langue => $html) {
                if (! is_string($html) || str_contains($html, 'statistiques de fréquentation')) {
                    continue;
                }
                $nouveau = str_replace(self::REPERE, self::REPERE.self::PHRASE, $html);
                $nouveau = (string) preg_replace(
                    '#(<tr>(?:(?!</tr>).)*?Sauvegardes du site</td>)#s',
                    '<tr><td class="px-4 py-3">Statistiques de fréquentation (anonymes)</td><td class="px-4 py-3">25 mois</td></tr>$1',
                    $nouveau, 1,
                );
                if ($nouveau !== $html) {
                    $page->setTranslation($champ, $langue, $nouveau);
                    if ($champ === 'brouillon_html') {
                        $page->setTranslation('brouillon_projet', $langue, null);
                    }
                    $modifie = true;
                }
            }
        }
        if ($modifie) {
            $page->saveQuietly();
        }
    }

    public function down(): void {}
};
