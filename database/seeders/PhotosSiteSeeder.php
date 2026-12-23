<?php

namespace Database\Seeders;

use App\Models\ImageSite;
use App\Support\Pictogrammes;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * Photos d'origine du site (public/images) dans la médiathèque, sans copie de fichier : l'éditeur visuel les propose.
 * Logos, signature et logos des partenaires exclus. Rejouable : une photo déjà présente n'est pas touchée (sa
 * description a pu être saisie au back office).
 */
class PhotosSiteSeeder extends Seeder
{
    /** Textes alternatifs déjà utilisés par les pages du site. */
    public const DESCRIPTIONS = [
        '2.acep-burkina-recrute-800.webp' => 'Affiche d’un recrutement d’ACEP Burkina',
        'acepbobo3-1550x700-800.webp' => 'Agence ACEP de Bobo-Dioulasso',
        'dedans_acep-1550x700.webp' => 'Espace d’accueil d’une agence ACEP',
        'photos-577-scaled.webp' => 'Célébration des 10 ans d’ACEP Burkina',
        'dg-ousseni-kirakoya-portrait.webp' => 'Oussèni KIRAKOYA, Directeur général d’ACEP Burkina',
    ];

    /**
     * Photos des sous-dossiers maquette/ et photos/ posées dans les gabarits (maquette définitive, photos
     * originales d’ACEP) : chemin sous public/images => [description, description anglaise]. Toute nouvelle
     * photo d’un sous-dossier utilisée par une page y entre, pour être proposée dans la médiathèque.
     */
    public const SOUS_DOSSIERS = [
        'maquette/acep-siege.webp' => ['Façade d’ACEP Burkina à Ouagadougou, aux couleurs d’ACEP', 'ACEP Burkina’s building in Ouagadougou, in ACEP colours'],
        'maquette/credit-tpe.webp' => ['Un commerçant dans sa boutique de chaussures', 'A shopkeeper in his shoe shop'],
        'maquette/credit-pme.webp' => ['Un commerçant dans son magasin de téléphones', 'A shopkeeper in his phone shop'],
        'maquette/credit-equipement.webp' => ['Une cliente souriante', 'A smiling customer'],
        'maquette/offre-agriculture.webp' => ['Une commerçante devant son étal de fruits et légumes', 'A trader at her fruit and vegetable stall'],
        'maquette/offre-artisanat.webp' => ['Un commerçant dans son magasin de tôles et de matériaux', 'A shopkeeper in his roofing sheet and building materials shop'],
        'maquette/offre-epargne.webp' => ['Une cliente met une pièce dans sa tirelire', 'A customer putting a coin in her piggy bank'],
        'maquette/offre-pme.webp' => ['Une commerçante dans son magasin d’ustensiles de cuisine', 'A trader in her kitchenware shop'],
        'maquette/mobile-cliente.webp' => ['Une cliente souriante montre son téléphone', 'A smiling customer showing her phone'],
        'maquette/visage-ousmane.webp' => ['Portrait d’une cliente souriante', 'Portrait of a smiling customer'],
        'maquette/visage-mariam.webp' => ['Portrait d’un client souriant', 'Portrait of a smiling customer'],
        'maquette/visage-fatou.webp' => ['Portrait d’une cliente au bureau', 'Portrait of a customer at a desk'],
        'maquette/visage-karim.webp' => ['Portrait d’un client avec son téléphone', 'Portrait of a customer with his phone'],
        'maquette/visage-elhadj.webp' => ['Portrait d’un artisan du bâtiment en casque', 'Portrait of a building craftsman in a helmet'],
        'photos/conseillere.webp' => ['Une conseillère d’ACEP Burkina', 'An ACEP Burkina advisor'],
        'photos/equipe-agence-interieur.webp' => ['Trois employés d’ACEP en polo ACEP dans une agence', 'Three ACEP employees in ACEP polo shirts at a branch'],
        'photos/equipe-agence.webp' => ['Une équipe d’ACEP Burkina devant son agence', 'An ACEP Burkina team in front of its branch'],
        'photos/equipe-polos.webp' => ['Trois collaborateurs d’ACEP Burkina en polo ACEP dans une agence', 'Three ACEP Burkina staff members in ACEP polo shirts in a branch'],
        'photos/rubrique-credit.webp' => ['Une cliente souriante tient des billets', 'A smiling customer holding banknotes'],
        'photos/rubrique-epargne.webp' => ['Un client tient une tirelire', 'A customer holding a piggy bank'],
        'photos/rubrique-compte.webp' => ['Une cliente signe un document au bureau', 'A customer signing a document at a desk'],
        'photos/rubrique-services.webp' => ['Un client qui sourit en regardant son téléphone', 'A customer smiling at his phone'],
        'photos/temoignage-pagnes.webp' => ['Une commerçante présente ses pagnes', 'A trader showing her wax fabrics'],
        'photos/temoignage-pagnes-large.webp' => ['Une commerçante présente ses pagnes dans sa boutique', 'A trader showing her wax fabrics in her shop'],
        'photos/temoignage-chantier.webp' => ['Un artisan du bâtiment en casque et gilet', 'A building craftsman in a helmet and vest'],
        'photos/temoignage-famille.webp' => ['Une famille : le père assis, la mère et leur grand fils debout', 'A family: the father seated, the mother and their grown son standing'],
    ];

    /** Fichiers qui ne sont pas des photos (logos, signature). */
    private const EXCLUS = '/^(logo|signature|partenaire)/i';

    public function run(): void
    {
        foreach (File::files(public_path('images')) as $fichier) {
            $nom = $fichier->getFilename();
            if (! in_array(strtolower($fichier->getExtension()), ['webp', 'jpg', 'jpeg', 'png'], true) || preg_match(self::EXCLUS, $nom)) {
                continue;
            }
            $image = ImageSite::firstOrNew(['origine' => 'images/'.$nom]);
            if (! $image->exists) {
                if (isset(self::DESCRIPTIONS[$nom])) {
                    $image->setTranslation('description', 'fr', self::DESCRIPTIONS[$nom]);
                }
                $image->save();
            }
        }
        $this->photosDesSousDossiers();
        $this->pictogrammes();
    }

    /** Photos de SOUS_DOSSIERS absentes de la médiathèque (une photo déjà présente n’est pas touchée). */
    public function photosDesSousDossiers(): void
    {
        foreach (self::SOUS_DOSSIERS as $chemin => [$fr, $en]) {
            $image = ImageSite::firstOrNew(['origine' => 'images/'.$chemin]);
            if (! $image->exists && is_file(public_path($image->origine))) {
                $image->setTranslation('description', 'fr', $fr)->setTranslation('description', 'en', $en);
                $image->save();
            }
        }
    }

    /** Pictogrammes illustrés (public/images/pictos) : « Pictogramme : … », onglet « Pictogrammes du site » de la médiathèque. */
    public function pictogrammes(): void
    {
        foreach (Pictogrammes::LISTE as $cle => $nom) {
            $image = ImageSite::firstOrNew(['origine' => Pictogrammes::chemin($cle)]);
            if (! $image->exists && is_file(public_path($image->origine))) {
                $image->setTranslation('description', 'fr', 'Pictogramme : '.$nom);
                $image->save();
            }
        }
    }
}
