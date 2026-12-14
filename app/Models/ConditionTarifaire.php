<?php

namespace App\Models;

use App\Support\DonneesSite;
use App\Support\Jetons;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;
use Throwable;

/**
 * Condition tarifaire (écran Contenus › Conditions tarifaires) : une ligne d'un tableau des « Conditions débitrices et
 * créditrices » d'ACEP. Affichée par le bloc « Conditions tarifaires » (partials/blocs/conditions-tarifaires) : dans une
 * rubrique (pages Crédit, Épargne, Services), sur les fiches qu'elle concerne (colonne produits) et en entier sur la page
 * /conditions-tarifaires. Saisie une fois, à jour partout. La valeur peut contenir des jetons ({taux_credit_tpe}…) :
 * les taux du crédit viennent alors de la grille du simulateur.
 */
#[Fillable(['tableau', 'cle', 'libelle', 'detail_1', 'detail_2', 'detail_3', 'valeur', 'produits', 'publie', 'ordre'])]
class ConditionTarifaire extends Model
{
    use HasTranslations, LogsActivity;

    protected $table = 'conditions_tarifaires';

    public array $translatable = ['libelle', 'detail_1', 'detail_2', 'detail_3', 'valeur'];

    /**
     * Tableaux, dans l'ordre du PDF : clé => [titre, colonnes [libellé, détails…, valeur], mention des montants].
     * Les colonnes du milieu (detail_1…3) n'existent que pour les tableaux qui les nomment.
     */
    public const TABLEAUX = [
        'compte' => ['Gestion du compte', ['Prestation', 'Tarif'], 'HT'],
        'credit' => ['Gestion du crédit', ['Condition', 'Taux'], 'HT'],
        'epargne_terme' => ['Épargne à terme (dépôt à terme)', ['Condition', 'Valeur'], 'HT'],
        'epargne_specifique' => ['Épargne spécifique', ['Épargne', 'Dépôt initial minimum', 'Dépôt mensuel minimum', 'Durée', 'Taux annuel'], ''],
        'cautions' => ['Engagements par signature (cautions)', ['Caution', 'Frais', 'Plafond'], 'HT'],
        'bareme' => ['Barème des frais proportionnels des cautions', ['Montant de la caution', 'Frais'], 'HT'],
        'attestations' => ['Attestations', ['Attestation', 'Tarif'], 'HT'],
        'mobile' => ['Autres services (Mobile Money)', ['Service', 'Tarif'], 'TTC'],
    ];

    /** Rubriques proposées par le bloc : clé => [titre de la section, tableaux]. */
    public const RUBRIQUES = [
        'credit' => ['Nos conditions de crédit', ['credit']],
        'epargne' => ['Nos conditions d’épargne', ['epargne_terme', 'epargne_specifique']],
        'services' => ['Frais du compte et des services', ['compte', 'attestations', 'mobile']],
        'engagements' => ['Conditions des cautions', ['cautions', 'bareme']],
        'compte' => ['Frais de gestion du compte', ['compte']],
        'epargne_terme' => ['Conditions du dépôt à terme', ['epargne_terme']],
        'epargne_specifique' => ['Conditions des épargnes spécifiques', ['epargne_specifique']],
        'attestations' => ['Tarifs des attestations', ['attestations']],
        'mobile' => ['Tarifs Mobile Money', ['mobile']],
    ];

    protected function casts(): array
    {
        return ['produits' => 'array', 'publie' => 'boolean', 'ordre' => 'integer'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function scopePubliees(Builder $requete): Builder
    {
        return $requete->where('publie', true)->orderBy('ordre')->orderBy('id');
    }

    /** Toutes les lignes publiées, rangées par tableau (une requête par page). @return array<string, Collection<int, self>> */
    public static function parTableau(): array
    {
        return DonneesSite::courantes()->conditionsTarifaires();
    }

    /** Lignes publiées des tableaux donnés, limitées au besoin à une fiche. @return array<string, Collection<int, self>> */
    public static function tableaux(array $tableaux, ?string $produit = null): array
    {
        $tous = self::parTableau();
        $resultat = [];
        foreach (array_keys(self::TABLEAUX) as $tableau) {
            if (! in_array($tableau, $tableaux, true)) {
                continue;
            }
            $lignes = collect($tous[$tableau] ?? [])
                ->when($produit, fn ($c) => $c->filter(fn (self $l) => in_array($produit, $l->produits ?? [], true)))
                ->values();
            if ($lignes->isNotEmpty()) {
                $resultat[$tableau] = $lignes;
            }
        }

        return $resultat;
    }

    /** Colonnes du tableau de cette ligne. @return list<string> */
    public function colonnes(): array
    {
        return self::TABLEAUX[$this->tableau][1] ?? ['', ''];
    }

    /** Nombre de colonnes du milieu (0 à 3). */
    public static function nombreDetails(string $tableau): int
    {
        return max(0, count(self::TABLEAUX[$tableau][1] ?? []) - 2);
    }

    /** Cellules affichées : libellé, détails, valeur (échappées, jetons remplacés). @return list<string> */
    public function cellules(): array
    {
        $cellules = [Jetons::echapper($this->libelle)];
        for ($i = 1; $i <= self::nombreDetails($this->tableau); $i++) {
            $cellules[] = Jetons::echapper($this->{'detail_'.$i} ?: '—');
        }
        $cellules[] = Jetons::echapper($this->valeur);

        return $cellules;
    }

    /** Fiche de la ligne (une seule fiche concernée), pour un lien sur le libellé ; sinon null. */
    public function fiche(): ?string
    {
        $produits = $this->produits ?? [];

        return count($produits) === 1 ? '/produits/'.$produits[0] : null;
    }

    /** « 6 janvier 2025 » : date d'entrée en vigueur des Réglages (vide ou illisible : rien). */
    public static function enVigueurDepuis(): ?string
    {
        try {
            $date = DonneesSite::courantes()->parametres->tarifs_en_vigueur;

            return filled($date) ? Carbon::parse($date)->locale(app()->getLocale())->translatedFormat('j F Y') : null;
        } catch (Throwable) {
            return null;
        }
    }
}
