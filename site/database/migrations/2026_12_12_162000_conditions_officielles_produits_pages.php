<?php

use App\Enums\TypeGrille;
use App\Models\GrilleSimulateur;
use App\Models\PageSite;
use App\Models\Produit;
use App\Support\ContenusEditeur;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Conditions tarifaires d'ACEP du 06/01/2025 et FAQ officielle (dossier partagé, 12/12/2026), appliquées à une base
 * existante (installation neuve : produits.json, grilles.json et gabarits Blade, déjà à jour) :
 * - fiches : montants et durées de l'épargne (M'Roogo dès 25 000 F, Djigui dès 10 000 F, DAT de 4 à 8 % dès 100 000 F),
 *   plafond du crédit à 200 millions, conditions du crédit, pièces à fournir ; nouvelles fiches Épargne Pèlerinage et
 *   Épargne Sounoogo ;
 * - simulateur d'épargne : nouvelle version de la grille avec Pèlerinage et Sounoogo (3,5 %) ;
 * - pages de l'éditeur (Accueil, Crédit, Épargne) : mêmes corrections que leurs gabarits, cartes Pèlerinage et Sounoogo.
 */
return new class extends Migration
{
    private const FICHES_CORRIGEES = ['credit-tpe', 'credit-tpe-plus', 'credit-pme', 'depot-a-terme', 'epargne-education', 'epargne-logement', 'epargne-projet'];

    private const CHAMPS = ['accroche_menu', 'description', 'badge', 'montant', 'chiffres', 'conditions', 'faq'];

    /** Textes des pages : ancien => nouveau (mêmes corrections que dans les gabarits Blade). */
    private const TEXTES = [
        'Jusqu’à 100 M FCFA' => 'Jusqu’à 200 M FCFA',
        'md:text-mint">100 M <span' => 'md:text-mint">200 M <span',
        'data-icon="banknote"></i>Jusqu’à 8 % l’an' => 'data-icon="banknote"></i>De 4 % à 8 % l’an',
        'data-icon="banknote"></i>4 % · dès 10 000 F' => 'data-icon="banknote"></i>4 % · dès 25 000 F',
        'data-icon="banknote"></i>3,5 % · en 6 mois' => 'data-icon="banknote"></i>3,5 % · dès 10 000 F',
        'Crédits de 100 000 à 100 millions FCFA' => 'Crédits de 100 000 à 200 millions FCFA',
        'de 100 000 F à 100 millions F' => 'de 100 000 F à 200 millions F',
        'Dépôt à terme, épargne éducation, logement et projet : jusqu’à 8 % l’an.' => 'Dépôt à terme, épargne éducation, logement, projet, pèlerinage et cérémonies : jusqu’à 8 % l’an.',
        'Conditions : nationalité burkinabè, résidence au Burkina Faso, activité depuis 1 an dans un local. Crédit direct, sans épargne préalable. Personne morale : statuts, RCCM, IFU et PV de l’assemblée constitutive en plus. Votre conseiller vous aide.' => 'Conditions : une activité commerciale exercée depuis au moins 1 an dans un local identifié, et une garantie couvrant le crédit. Crédit direct, sans épargne préalable. Association ou fondation : récépissé, statuts et IFU en plus. Votre conseiller vous aide.',
        'Personne morale : statuts, RCCM, IFU et PV de l’assemblée constitutive en plus. Votre conseiller vous aide.' => 'Association ou fondation : récépissé, statuts et IFU en plus. Votre conseiller vous aide.',
    ];

    /** Tuiles « Pièces à fournir » : [court, libellé, précision] ancien => nouveau. */
    private const TUILES = [
        [['Pièce d’identité', 'CNIB ou passeport', 'photocopie'], ['Pièce d’identité', 'CNIB ou passeport', 'copie simple']],
        [['3 photos', '3 photos d’identité', 'récentes'], ['Photo', 'Photo d’identité', 'récente']],
        [['Domicile', 'Justificatif de domicile', 'eau, électricité ou bail'], ['Résidence', 'Justificatif de résidence', 'eau, électricité ou certificat']],
        [['Activité', 'Registre de commerce + IFU', 'photocopie'], ['Entreprise', 'RCCM + IFU', 'pour les entreprises']],
        [['Naissance', 'Acte de naissance', 'ou jugement supplétif'], ['Agrément', 'Agrément ou autorisation', 'pour certaines professions']],
    ];

    /** Cartes de la page Épargne ajoutées après celle de Djigui : [ancre, nom, photo, cadrage, picto, taux, objectif]. */
    private const CARTES = [
        ['pelerinage', 'Épargne Pèlerinage', '/images/2020170433_argent.webp', 'object-[50%_30%]', 'argent', '3,5 % · 6 à 24 mois', 'Mon pèlerinage'],
        ['sounoogo', 'Épargne Sounoogo', '/images/epargne-800.webp', 'object-[75%_45%]', 'partenariat', '3,5 % · dès 5 000 F', 'Mes fêtes'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('produits') || Produit::withTrashed()->count() === 0) {
            return; // installation neuve : ProduitSeeder, GrilleSimulateurSeeder
        }
        $this->fiches();
        $this->grilleEpargne();
        $this->pages();
    }

    private function fiches(): void
    {
        $donnees = collect(json_decode(file_get_contents(database_path('data/produits.json')), true, flags: JSON_THROW_ON_ERROR))->keyBy('slug');
        foreach (self::FICHES_CORRIGEES as $slug) {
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
        }
        foreach (['epargne-pelerinage', 'epargne-sounoogo'] as $slug) {
            if (Produit::withTrashed()->where('slug', $slug)->exists()) {
                continue;
            }
            $fiche = $donnees[$slug];
            foreach ((new Produit)->translatable as $champ) {
                if (($fiche[$champ] ?? null) === null || $fiche[$champ] === []) {
                    unset($fiche[$champ]);
                } else {
                    $fiche[$champ] = ['fr' => $fiche[$champ]];
                }
            }
            Produit::create($fiche);
        }
        foreach ($donnees as $slug => $d) {
            Produit::withTrashed()->where('slug', $slug)->update(['ordre' => $d['ordre']]);
        }
        // Contenu de l'éditeur refait d'après les champs corrigés, seulement pour une fiche jamais retouchée dans
        // l'éditeur (une seule version : celle du passage dans l'éditeur) ; une fiche retouchée se corrige à la main.
        foreach (Produit::withTrashed()->get() as $fiche) {
            if ($fiche->versions()->count() <= 1) {
                ContenusEditeur::convertirProduit($fiche, remplacer: true);
            }
        }
    }

    private function grilleEpargne(): void
    {
        $actuelle = GrilleSimulateur::query()->where('type', TypeGrille::Epargne->value)->orderByDesc('date_effet')->orderByDesc('id')->first();
        $formules = $actuelle?->parametres['formules'] ?? null;
        if (! is_array($formules) || collect($formules)->contains('cle', 'pelerinage')) {
            return;
        }
        $nouvelles = collect(json_decode(file_get_contents(database_path('data/grilles.json')), true)['epargne']['parametres']['formules'])
            ->whereIn('cle', ['pelerinage', 'sounoogo'])->values()->all();
        GrilleSimulateur::create([
            'type' => TypeGrille::Epargne, 'date_effet' => now()->startOfDay(), 'officielle' => true,
            'parametres' => ['formules' => [...$formules, ...$nouvelles]],
            'note' => 'Conditions tarifaires ACEP du 06/01/2025 : Épargne Pèlerinage et Épargne Sounoogo à 3,5 % ajoutées.',
        ]);
    }

    private function pages(): void
    {
        $remplacements = self::TEXTES;
        foreach (self::TUILES as [$avant, $apres]) {
            $remplacements[$this->tuile(...$avant)] = $this->tuile(...$apres);
        }
        foreach (PageSite::withTrashed()->get() as $page) {
            $modifiee = false;
            foreach (['html', 'brouillon_html', 'meta_description'] as $champ) {
                foreach ($page->getTranslations($champ) as $langue => $texte) {
                    if (! is_string($texte)) {
                        continue;
                    }
                    $nouveau = $this->cartesEpargne(strtr($texte, $remplacements));
                    if ($nouveau !== $texte) {
                        $page->setTranslation($champ, $langue, $nouveau);
                        $modifiee = true;
                    }
                }
            }
            if ($modifiee) {
                $page->saveQuietly();
            }
        }
    }

    private function tuile(string $court, string $libelle, string $precision): string
    {
        return '<span class="md:hidden">'.$court.'</span><span class="hidden md:inline">'.$libelle.'</span></span><span class="mt-0.5 hidden text-[12px] leading-tight text-muted md:block">'.$precision.'</span>';
    }

    /** Ajoute les cartes et les raccourcis Pèlerinage et Sounoogo après ceux de Djigui (copiés, textes changés). */
    private function cartesEpargne(string $html): string
    {
        if (str_contains($html, 'id="pelerinage"') || ! preg_match('~<a id="djigui".*?</a>~s', $html, $carte)) {
            return $html;
        }
        preg_match('~<li class="shrink-0"><a href="#djigui".*?</li>~s', $html, $raccourci);
        $cartes = $raccourcis = '';
        foreach (self::CARTES as [$ancre, $nom, $photo, $cadrage, $picto, $taux, $objectif]) {
            $valeurs = ['id="djigui"' => 'id="'.$ancre.'"', 'href="#djigui"' => 'href="#'.$ancre.'"', '/produits/epargne-projet' => '/produits/epargne-'.$ancre,
                '/images/images-3.webp' => $photo, 'object-[50%_22%]' => $cadrage, '/images/pictos/boutique.webp' => '/images/pictos/'.$picto.'.webp',
                'Épargne Projet « Djigui »' => $nom, '3,5 % · dès 10 000 F' => $taux, 'Mon projet' => $objectif];
            $cartes .= "\n ".strtr($carte[0], $valeurs);
            $raccourcis .= $raccourci ? "\n ".strtr($raccourci[0], $valeurs) : '';
        }
        $html = str_replace($carte[0], $carte[0].$cartes, $html);

        return $raccourci ? str_replace($raccourci[0], $raccourci[0].$raccourcis, $html) : $html;
    }

    public function down(): void
    {
        // Données : pas de retour automatique (versions des pages et journal des opérations)
    }
};
