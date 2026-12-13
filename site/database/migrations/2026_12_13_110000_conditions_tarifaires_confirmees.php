<?php

use App\Enums\TypeGrille;
use App\Models\Document;
use App\Models\GrilleSimulateur;
use App\Models\PageSite;
use App\Models\Produit;
use App\Support\ContenusEditeur;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Conditions tarifaires ACEP du 06/01/2025, confirmées par ACEP le 13/12/2026 (« toutes les données du dossier partagé
 * sont officielles »), appliquées à une base existante (installation neuve : produits.json, grilles.json,
 * documents.json et gabarits Blade, déjà à jour) :
 * - grille officielle du simulateur de crédit : TPE et TPE Plus 1,7867 % par mois hors taxes, PME 1,483 %, frais de
 *   gestion (0,25 % à 1,5 % selon la durée ; PME 1,06 %) — nouvelle version datée du jour ;
 * - fiches : taux et frais des crédits, frais des cautions (le « ≈ 5 % » de la bonne fin n'était pas officiel) et
 *   caution d'avance de démarrage, Mobile Money avec Orange Money et ses frais, tarifs des attestations et services,
 *   SMS Banking compris dans la tenue de compte, crédit logement à 9 % l'an ;
 * - page Services : Moov Money et Orange Money ;
 * - document « Conditions tarifaires 2025 » (PDF officiel) dans la bibliothèque.
 */
return new class extends Migration
{
    private const FICHES = ['credit-tpe', 'credit-tpe-plus', 'credit-pme', 'cautions', 'mobile-money', 'attestations', 'sms-banking', 'epargne-logement'];

    private const CHAMPS = ['description', 'badge', 'chiffres', 'pour_quoi', 'faq'];

    /** Textes des pages de l'éditeur : ancien => nouveau (mêmes corrections que dans les gabarits Blade). */
    private const TEXTES = [
        '</i>Via Moov Money</span>' => '</i>Via Moov et Orange Money</span>',
        '>Rembourser et épargner à distance<' => '>Rembourser, épargner et retirer à distance<',
        '>Moov Money</span></span>' => '>Moov et Orange Money</span></span>',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('produits') || Produit::withTrashed()->count() === 0) {
            return; // installation neuve : seeders
        }
        $this->grilleCredit();
        $this->fiches();
        $this->pages();
        $this->document();
    }

    private function grilleCredit(): void
    {
        $actuelle = GrilleSimulateur::query()->where('type', TypeGrille::Credit->value)->orderByDesc('date_effet')->orderByDesc('id')->first();
        if ($actuelle && $actuelle->officielle && filled($actuelle->parametres['taux_mensuel_pme'] ?? null)) {
            return;
        }
        GrilleSimulateur::create([
            'type' => TypeGrille::Credit, 'date_effet' => now()->startOfDay(), 'officielle' => true,
            'parametres' => GrilleSimulateur::depart(TypeGrille::Credit)['parametres'],
            'note' => 'Conditions tarifaires ACEP du 06/01/2025, confirmées par ACEP le 13/12/2026.',
        ]);
    }

    private function fiches(): void
    {
        $donnees = collect(json_decode(file_get_contents(database_path('data/produits.json')), true, flags: JSON_THROW_ON_ERROR))->keyBy('slug');
        foreach (self::FICHES as $slug) {
            $fiche = Produit::withTrashed()->where('slug', $slug)->first();
            if (! $fiche) {
                continue;
            }
            foreach (self::CHAMPS as $champ) {
                $valeur = $donnees[$slug][$champ] ?? null;
                if (in_array($champ, $fiche->translatable, true)) {
                    $valeur === null || $valeur === [] ? $fiche->forgetTranslation($champ, 'fr') : $fiche->setTranslation($champ, 'fr', $valeur);
                } else {
                    $fiche->$champ = $valeur;
                }
            }
            $fiche->save();
            // Contenu de l'éditeur refait d'après les champs, seulement pour une fiche jamais retouchée dans l'éditeur
            if ($fiche->versions()->count() <= 1) {
                ContenusEditeur::convertirProduit($fiche, remplacer: true);
            }
        }
    }

    private function pages(): void
    {
        foreach (PageSite::withTrashed()->get() as $page) {
            $modifiee = false;
            foreach (['html', 'brouillon_html'] as $champ) {
                foreach ($page->getTranslations($champ) as $langue => $texte) {
                    if (! is_string($texte) || ($nouveau = strtr($texte, self::TEXTES)) === $texte) {
                        continue;
                    }
                    $page->setTranslation($champ, $langue, $nouveau);
                    // Le projet GrapesJS garderait l'ancien texte : l'éditeur repartira du HTML corrigé
                    if ($champ === 'brouillon_html') {
                        $page->setTranslation('brouillon_projet', $langue, null);
                    }
                    $modifiee = true;
                }
            }
            if ($modifiee) {
                $page->saveQuietly();
            }
        }
    }

    private function document(): void
    {
        if (! Schema::hasTable('documents') || Document::where('slug', 'conditions-tarifaires-2025')->exists()) {
            return;
        }
        $d = collect(json_decode(file_get_contents(database_path('data/documents.json')), true))->firstWhere('slug', 'conditions-tarifaires-2025');
        $source = database_path('data/documents/'.$d['fichier']);
        $chemin = 'documents/'.$d['fichier'];
        if (is_file($source) && ! Storage::disk(Document::DISQUE)->exists($chemin)) {
            Storage::disk(Document::DISQUE)->put($chemin, file_get_contents($source));
        }
        $traduits = (new Document)->translatable;
        $valeurs = ['fichier' => is_file($source) ? $chemin : null, 'nom_fichier' => $d['fichier']] + $d;
        foreach ($traduits as $champ) {
            $valeurs[$champ] = ['fr' => $valeurs[$champ]];
        }
        Document::create($valeurs);
    }

    public function down(): void
    {
        // Données : pas de retour automatique (versions des fiches et journal des opérations)
    }
};
