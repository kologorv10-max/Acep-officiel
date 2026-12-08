<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

/**
 * Fiche produit ou service (écran Produits du back office ; page /produits/{slug}, sous-menus de l'en-tête).
 * Les notes des chiffres acceptent un lien écrit [texte](/chemin) (adresse du site ou https://).
 */
#[Fillable(['slug', 'rubrique', 'icone', 'nom', 'nom_menu', 'accroche_menu', 'titre_seo', 'description', 'sous_titre',
    'montant_prefixe', 'montant', 'activite', 'image', 'image_alt', 'badge', 'pour_qui', 'pour_quoi', 'chiffres',
    'conditions', 'pieces', 'simulateur', 'montant_simulation', 'produit_epargne', 'faq', 'publie', 'ordre'])]
class Produit extends Model
{
    use HasTranslations, LogsActivity;

    public array $translatable = ['nom', 'nom_menu', 'accroche_menu', 'titre_seo', 'description', 'sous_titre',
        'montant_prefixe', 'montant', 'image_alt', 'badge', 'pour_qui', 'pour_quoi', 'chiffres', 'conditions', 'faq'];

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
            'image' => $this->image,
            'image_alt' => (string) $this->image_alt,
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
