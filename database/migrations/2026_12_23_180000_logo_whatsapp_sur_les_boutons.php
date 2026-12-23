<?php

use App\Models\Article;
use App\Models\PageSite;
use App\Models\Produit;
use App\Models\SectionModele;
use Illuminate\Database\Migrations\Migration;

/**
 * Logo de WhatsApp sur les boutons et liens WhatsApp (demande de l'utilisateur, 23/12/2026) :
 * l'icône « bulle de message » (message-circle / message-square) d'un lien qui mène à WhatsApp
 * devient l'icône « whatsapp ». Pages de l'éditeur, fiches, actualités et sections modèles,
 * toutes langues, en ligne et brouillon. Rejouable ; sans effet sur une base vide.
 */
return new class extends Migration
{
    /** Remplace l'icône des liens WhatsApp d'un morceau de HTML (aussi appliqué aux gabarits). */
    public static function appliquer(string $html): string
    {
        return preg_replace_callback('#<a\b[^>]*>(?:(?!</a>).)*?</a>#si', function (array $m): string {
            if (stripos($m[0], 'whatsapp') === false && stripos($m[0], 'wa.me') === false) {
                return $m[0];
            }

            return preg_replace('#data-icon="message-(?:circle|square)"#', 'data-icon="whatsapp"', $m[0]);
        }, $html) ?? $html;
    }

    public function up(): void
    {
        foreach (PageSite::withTrashed()->get() as $page) {
            $this->traiter($page, ['html', 'brouillon_html'], 'brouillon_html');
        }
        foreach ([Produit::class, Article::class] as $classe) {
            foreach ($classe::withTrashed()->get() as $element) {
                $this->traiter($element, ['contenu', 'brouillon_html'], 'brouillon_html');
            }
        }
        foreach (SectionModele::all() as $section) {
            $avant = (string) $section->html;
            $apres = self::appliquer($avant);
            if ($apres !== $avant) {
                $section->html = $apres;
                $section->saveQuietly();
            }
        }
    }

    private function traiter($modele, array $champs, string $brouillon): void
    {
        $change = false;
        foreach ($champs as $champ) {
            foreach ($modele->getTranslations($champ) as $langue => $html) {
                $nouveau = self::appliquer((string) $html);
                if ($nouveau !== $html) {
                    $modele->setTranslation($champ, $langue, $nouveau);
                    $change = true;
                    if ($champ === $brouillon) {
                        $modele->setTranslation('brouillon_projet', $langue, '');
                    }
                }
            }
        }
        if ($change) {
            $modele->saveQuietly();
        }
    }

    public function down(): void
    {
        // Rien : l'ancienne icône n'a pas à revenir.
    }
};
