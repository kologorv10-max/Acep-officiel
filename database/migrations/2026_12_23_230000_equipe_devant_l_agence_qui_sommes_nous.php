<?php

use App\Models\PageSite;
use Illuminate\Database\Migrations\Migration;

/**
 * Qui sommes-nous, section « 17 agences dans 8 villes » : l'image de synthèse
 * d'architecte (faux numéro « +226 xx xx xx xx » sur le panneau) est remplacée
 * par une vraie photo, une équipe d'ACEP devant une agence. La page Agences garde
 * pour l'instant l'ancienne image (même fichier). Page de l'éditeur, toutes
 * langues ; rejouable, sans effet sur une base vide. Le gabarit a reçu le même
 * changement.
 */
return new class extends Migration
{
    public const TEXTES = [
        'fr' => [
            'images/acepbobo3-1550x700-800.webp' => 'images/photos/equipe-agence.webp',
            'Façade d’une agence ACEP à Bobo-Dioulasso' => 'Une équipe d’ACEP Burkina devant son agence',
        ],
        'en' => [
            'images/acepbobo3-1550x700-800.webp' => 'images/photos/equipe-agence.webp',
            'An ACEP branch building in Bobo-Dioulasso' => 'An ACEP Burkina team in front of its branch',
        ],
    ];

    public static function appliquer(string $html, string $langue): string
    {
        return strtr($html, self::TEXTES[$langue] ?? self::TEXTES['fr']);
    }

    public function up(): void
    {
        $page = PageSite::withTrashed()->where('slug', 'qui-sommes-nous')->first();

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
        // Ancienne image non rétablie.
    }
};
