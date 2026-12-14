<?php

use App\Models\PageSite;
use Illuminate\Database\Migrations\Migration;

/**
 * Politique de confidentialité déjà reprise dans l'éditeur : phrase sur les questions posées à l'assistant et ligne
 * « 12 mois » du tableau des durées, comme dans le gabarit. Rejouable : rien si la page parle déjà de l'assistant ou
 * si les repères sont introuvables (page retouchée). Projet GrapesJS du brouillon vidé (l'éditeur repart du HTML).
 */
return new class extends Migration
{
    private const PHRASE = ' Les questions posées à l’assistant du site sont enregistrées sans votre nom, sans adresse e-mail ni numéro de téléphone (retirés automatiquement), pour améliorer les réponses de la FAQ.';

    public function up(): void
    {
        $page = PageSite::withTrashed()->where('slug', 'confidentialite')->first();
        if (! $page) {
            return;
        }
        $modifie = false;
        foreach (['html', 'brouillon_html'] as $champ) {
            foreach ($page->getTranslations($champ) as $langue => $html) {
                if (! is_string($html) || str_contains($html, 'assistant du site')) {
                    continue;
                }
                $nouveau = str_replace('avant de vous appeler.</p>', 'avant de vous appeler.'.self::PHRASE.'</p>', $html);
                $nouveau = (string) preg_replace(
                    '#(<tr>(?:(?!</tr>).)*?Candidatures</td>(?:(?!</tr>).)*?</tr>)#s',
                    '$1<tr><td class="px-4 py-3">Questions posées à l’assistant du site</td><td class="px-4 py-3">12 mois</td></tr>',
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
