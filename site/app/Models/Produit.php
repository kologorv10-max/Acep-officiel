<?php

namespace App\Models;

use App\Models\Concerns\ContenuEditeur;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

/**
 * Fiche produit ou service (écran Produits du back office ; page /produits/{slug}, sous-menus de l'en-tête).
 * Les notes des chiffres acceptent un lien écrit [texte](/chemin) (adresse du site ou https://).
 * En-tête de la fiche (nom, sous-titre, montant, photo, boutons) tiré des champs ; corps (sous l'en-tête) écrit dans
 * l'éditeur visuel (colonne contenu, ContenuEditeur). Corps vide : modèle commun produits/corps, d'après les champs.
 */
#[Fillable(['slug', 'rubrique', 'icone', 'nom', 'nom_menu', 'accroche_menu', 'titre_seo', 'description', 'sous_titre',
    'montant_prefixe', 'montant', 'activite', 'image', 'image_id', 'image_alt', 'badge', 'pour_qui', 'pour_quoi', 'chiffres',
    'conditions', 'pieces', 'simulateur', 'montant_simulation', 'produit_epargne', 'faq', 'publie', 'ordre', 'user_id'])]
class Produit extends Model
{
    use ContenuEditeur, HasTranslations, LogsActivity;

    public array $translatable = ['nom', 'nom_menu', 'accroche_menu', 'titre_seo', 'description', 'sous_titre',
        'montant_prefixe', 'montant', 'image_alt', 'badge', 'pour_qui', 'pour_quoi', 'chiffres', 'conditions', 'faq',
        'contenu', 'css', 'brouillon_html', 'brouillon_css', 'brouillon_projet'];

    /** Rubriques : libellé et page de la rubrique (fil d'Ariane, lien actif du menu). */
    public const RUBRIQUES = [
        'credit' => ['Crédit', '/credit'],
        'epargne' => ['Épargne', '/epargne'],
        'services' => ['Services', '/services'],
    ];

    /** Formules du simulateur d'épargne (valeurs de l'option du simulateur, resources/views/partials/fiche/simulateur-epargne). */
    public const PRODUITS_EPARGNE = ['dat' => 'Dépôt à terme', 'mbeog' => 'M’Beog Neere (éducation)', 'mroogo' => 'M’Roogo (logement)', 'djigui' => 'Djigui (projet)'];

    /** Activités du formulaire « Être rappelé » (valeurs data-callback du script). */
    public const ACTIVITES = ['commerce' => 'Commerce', 'artisanat' => 'Artisanat', 'entreprise' => 'Entreprise / PME'];

    protected function casts(): array
    {
        return ['pieces' => 'boolean', 'publie' => 'boolean', 'ordre' => 'integer', 'montant_simulation' => 'integer'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function scopePublies(Builder $requete): Builder
    {
        return $requete->where('publie', true)->orderBy('ordre')->orderBy('id');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function url(): string
    {
        return url('/produits/'.$this->slug);
    }

    /**
     * Pictogrammes illustrés de la maquette définitive (public/images/pictos) qui remplacent une icône au trait dans
     * les fiches ; icône sans pictogramme : icône au trait (picto() renvoie null).
     */
    public const PICTOS = [
        'store' => 'marche', 'users' => 'partenariat', 'scissors' => 'couture', 'utensils' => 'restauration',
        'truck' => 'livraison', 'shopping-bag' => 'boutique', 'wrench' => 'menuiserie', 'coins' => 'argent',
        'id-card' => 'piece-identite', 'map-pin' => 'agence', 'calendar' => 'echeancier', 'wallet' => 'epargne',
        'building' => 'boutique', 'landmark' => 'agence', 'briefcase' => 'boutique', 'file-text' => 'contrat',
        'pen-line' => 'contrat', 'shield-check' => 'securite', 'hourglass' => 'echeancier', 'clock' => 'echeancier',
        'home' => 'justificatif-domicile', 'smartphone' => 'sms', 'bell' => 'sms', 'message-square' => 'sms',
        'send' => 'courrier', 'trending-up' => 'menuiserie', 'target' => 'epargne', 'graduation-cap' => 'epargne',
        'user' => 'photo', 'search' => 'suivi',
    ];

    public static function picto(string $valeur): ?string
    {
        $nom = self::PICTOS[explode('|', $valeur, 2)[0]] ?? null;

        return $nom ? asset('images/pictos/'.$nom.'.webp') : null;
    }

    /** Pictogramme illustré s'il existe, sinon l'icône au trait. */
    public static function pictoHtml(string $valeur, string $classe = 'h-10 w-10'): string
    {
        $src = self::picto($valeur);

        return $src ? '<img src="'.e($src).'" alt="" class="'.e($classe).' object-contain" loading="lazy">' : self::iconeHtml($valeur);
    }

    /** Icône « nom|classes » de la maquette (dessinée par le script du site). */
    public static function iconeHtml(string $valeur): string
    {
        [$nom, $classe] = array_pad(explode('|', $valeur, 2), 2, '');

        return '<i class="ico '.e($classe).'" data-icon="'.e($nom).'"></i>';
    }

    /** Grilles d'icônes : nombre de colonnes selon le nombre d'éléments (classes écrites en entier pour Tailwind). */
    public static function colonnesIcones(int $n): string
    {
        return match (true) {
            $n >= 6 => 'grid-cols-3 sm:grid-cols-6',
            $n === 5 => 'grid-cols-3 sm:grid-cols-5',
            $n === 4 => 'grid-cols-2 sm:grid-cols-4',
            default => 'grid-cols-3',
        };
    }

    /** Fiches proposées dans les réglages d'un bloc (slug => nom), dans l'ordre de l'écran Produits. */
    public static function options(): array
    {
        return self::query()->orderBy('ordre')->orderBy('id')->get(['slug', 'nom'])
            ->mapWithKeys(fn (self $p) => [$p->slug => (string) $p->nom])->all();
    }

    /** Note d'un chiffre clé : texte échappé, liens [texte](/chemin) rendus comme dans la maquette. */
    public static function noteHtml(?string $note, bool $surFondMenthe): string
    {
        $classe = $surFondMenthe ? 'font-semibold underline' : 'font-semibold text-mint underline';

        return preg_replace_callback('#\[([^\]]+)\]\((/[^\s)]*|https://[^\s)]+)\)#', function ($m) use ($classe) {
            $adresse = str_starts_with($m[2], '/') ? url($m[2]) : $m[2];

            return '<a href="'.e($adresse).'" class="'.$classe.'">'.$m[1].'</a>';
        }, e((string) $note));
    }

    /** Données du modèle commun produits/fiche (mêmes clés que l'ancien catalogue). */
    public function pourFiche(): array
    {
        $bloc = fn (?array $b) => [$b['titre'] ?? '', $b['icone'] ?? 'users',
            array_map(fn ($e) => [$e['icone'] ?? 'check', $e['libelle'] ?? ''], $b['elements'] ?? [])];

        return [
            'slug' => $this->slug,
            'rubrique' => $this->rubrique,
            'icone' => $this->icone,
            'nom' => $this->nom,
            'titre' => $this->titre_seo ?: $this->nom.' — ACEP Burkina',
            'description' => $this->description,
            'sous_titre' => $this->sous_titre,
            'montant' => $this->montant ? [$this->montant_prefixe, $this->montant] : null,
            'activite' => (string) $this->activite,
            'image' => $this->adresseImage(),
            'image_alt' => $this->texteAlternatif(),
            'badge' => $this->badge,
            'pour_qui' => $bloc($this->pour_qui),
            'pour_quoi' => $bloc($this->pour_quoi),
            'chiffres' => array_map(fn ($c) => [
                $c['etiquette'] ?? '', $c['icone'] ?? 'check', $c['valeur'] ?? '', $c['unite'] ?? null,
                filled($c['note'] ?? null) ? self::noteHtml($c['note'], ($c['style'] ?? null) === 'mint') : null,
                ($c['style'] ?? null) === 'fonce' ? null : ($c['style'] ?? null), (bool) ($c['texte'] ?? false),
            ], $this->chiffres ?: []),
            'conditions' => array_map(fn ($c) => [$c['icone'] ?? 'check', $c['libelle'] ?? ''], $this->conditions ?: []),
            'pieces' => $this->pieces,
            'simulateur' => $this->simulateur,
            'montant_simulation' => $this->montant_simulation,
            'produit_epargne' => $this->produit_epargne,
            'uid' => $this->slug,
            'faq_id' => 'faq-'.$this->slug,
            'faq' => array_map(fn ($q) => [$q['icone'] ?? 'info', $q['question'] ?? '', $q['reponse'] ?? ''], $this->faq ?: []),
        ];
    }
}
