<?php

use App\Models\ConditionTarifaire;
use App\Models\PageSite;
use Illuminate\Database\Migrations\Migration;

/**
 * Trois corrections de la revue du site :
 * - Agences : « Quatre positions sur la carte sont approximatives » alors qu'une
 *   seule agence (Koupéla) a une position approximative ;
 * - Accueil (téléphone) : la carte Cautions montrait le mur « Bienvenue » d'une
 *   agence, elle prend la photo des cautions (équipe d'entreprise) ;
 * - conditions de crédit : lignes « renouvellement automatique (RA) » dépubliées
 *   (produit sans fiche sur le site, expliqué seulement dans la FAQ), gardées au
 *   back office.
 * Rejouable ; sans effet sur une base vide.
 */
return new class extends Migration
{
    /** Photo de la carte Cautions, cadrée en haut (têtes entières) ; la deuxième ligne sert à une base où la photo a déjà été changée. */
    public const CAUTIONS = [
        'images/maquette/agence-facade.webp" alt="" loading="lazy" class="aspect-[16/9] w-full object-cover"' => 'images/maquette/credit-cautions.webp" alt="" loading="lazy" class="aspect-[16/9] w-full object-cover object-top"',
        'images/maquette/credit-cautions.webp" alt="" loading="lazy" class="aspect-[16/9] w-full object-cover"' => 'images/maquette/credit-cautions.webp" alt="" loading="lazy" class="aspect-[16/9] w-full object-cover object-top"',
        'images/maquette/agence-facade.webp' => 'images/maquette/credit-cautions.webp',
    ];

    public const TEXTES = [
        'agences' => [
            'fr' => [
                'Quatre positions sur la carte sont approximatives : appelez l’agence avant de vous déplacer.' => 'La position de l’agence de Koupéla sur la carte est approximative : appelez-la avant de vous déplacer.',
            ],
            'en' => [
                'Four positions on the map are approximate: call the branch before you travel.' => 'The position of the Koupéla branch on the map is approximate: call it before you travel.',
            ],
        ],
        'accueil' => [
            'fr' => self::CAUTIONS,
            'en' => self::CAUTIONS,
        ],
    ];

    public static function appliquer(string $slug, string $html, string $langue): string
    {
        return strtr($html, self::TEXTES[$slug][$langue] ?? self::TEXTES[$slug]['fr']);
    }

    public function up(): void
    {
        foreach (array_keys(self::TEXTES) as $slug) {
            $page = PageSite::withTrashed()->where('slug', $slug)->first();

            if (! $page) {
                continue;
            }

            $modifiee = false;

            foreach (['html', 'brouillon_html'] as $champ) {
                foreach ($page->getTranslations($champ) as $langue => $html) {
                    $nouveau = self::appliquer($slug, (string) $html, $langue);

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

        ConditionTarifaire::whereIn('cle', ['taux-ra', 'frais-ra'])->update(['publie' => false]);
    }

    public function down(): void
    {
        // Pas de retour en arrière.
    }
};
