<?php

use App\Models\PageSite;
use Illuminate\Database\Migrations\Migration;

/**
 * Accueil, troisième témoignage : nouvelle photo (cliente sur fond bleu clair,
 * pouce levé) et nouvelle citation sur l'épargne (inventée, à faire valider par
 * ACEP). Page de l'éditeur, toutes langues ; rejouable, sans effet sur une base
 * vide. Le gabarit a reçu les mêmes changements.
 */
return new class extends Migration
{
    public const IMAGES = [
        'images/photos/temoignage-epargnant.webp' => 'images/photos/temoignage-epargnante.webp',
    ];

    public const TEXTES = [
        'fr' => [
            'Je mets de côté chaque semaine chez ACEP. Le jour où j’ai eu besoin d’argent, mon épargne était là.' => 'Avec mon épargne ACEP, j’ai payé la rentrée scolaire de mes enfants sans avoir à emprunter.',
        ],
        'en' => [
            'I put money aside every week with ACEP. The day I needed it, my savings were there.' => 'With my ACEP savings, I paid for my children’s school year without having to borrow.',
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
        // Ancienne photo et ancienne citation non rétablies.
    }
};
