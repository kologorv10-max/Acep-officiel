<?php

namespace App\Models;

use App\Enums\StatutDemande;
use App\Enums\TypeDemande;
use App\Models\Concerns\EffaceSonJournal;
use App\Notifications\AvancementDossier;
use App\Settings\ParametresSite;
use App\Support\Langues;
use App\Support\Numerotation;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Dossier déposé sur le site (étape 5) : « Être rappelé », demande de crédit, ouverture de compte, message de contact,
 * signalement d'un problème. Numéro attribué à la création (ACEP-, CRE-, CPT-, CT-, REC-), suivi public par numéro et
 * téléphone (étapes de l'historique visibles du client), pièces jointes sur le disque privé, purge RGPD automatique.
 * Le personnel ne modifie jamais les données du déposant : il fait avancer le dossier (Relation client › Demandes).
 */
#[Fillable([
    'type', 'statut', 'prenom', 'nom', 'telephone', 'email', 'agence_id', 'produit', 'montant', 'duree_mois', 'message',
    'donnees', 'page_origine', 'consentement_le', 'responsable_id', 'note_interne',
])]
class Demande extends Model implements HasMedia
{
    // EffaceSonJournal après LogsActivity : son écouteur « deleted » doit passer après l'écriture de l'entrée « deleted »
    use InteractsWithMedia, LogsActivity, EffaceSonJournal, Notifiable, Prunable;

    public const EXTENSIONS_PIECES = ['pdf', 'jpg', 'jpeg', 'png'];

    /** Libellés des réponses propres à chaque formulaire (colonne donnees), dans l'ordre d'affichage. */
    public const CHAMPS = [
        'activite' => 'Activité',
        'secteur' => 'Secteur',
        'anciennete' => 'Ancienneté de l’activité',
        'formalisation' => 'L’entreprise dispose de',
        'eligibilite' => 'Nationalité et résidence au Burkina Faso',
        'type_personne' => 'Personne',
        'raison' => 'Raison sociale',
        'ville' => 'Ville de résidence',
        'objet' => 'Le problème concerne',
        'moment' => 'Moment préféré pour l’appel',
    ];

    /** Valeurs codées des listes des formulaires, en clair. */
    public const VALEURS = [
        'commerce' => 'Commerce', 'artisanat' => 'Artisanat', 'agriculture' => 'Agriculture / élevage', 'services' => 'Services',
        'transport' => 'Transport', 'entreprise' => 'Entreprise / PME', 'btp' => 'BTP / marchés publics', 'autre' => 'Autre',
        '<1' => 'Moins d’un an', '1-3' => '1 à 3 ans', '3+' => 'Plus de 3 ans',
        'rccm' => 'Registre de commerce et IFU', 'ifu' => 'IFU uniquement', 'aucun' => 'Aucun des deux',
        'physique' => 'Personne physique', 'morale' => 'Personne morale',
        'credit' => 'Son crédit', 'epargne' => 'Son épargne / compte', 'frais' => 'Des frais', 'accueil' => 'L’accueil en agence',
        'digital' => 'SMS Banking / Mobile Money', 'oui' => 'Oui',
        'matin' => 'Le matin', 'apres-midi' => 'L’après-midi', 'indifferent' => 'Indifférent',
        'courant' => 'Compte courant', 'epargne-libre' => 'Épargne libre', 'mbeog' => 'Épargne Éducation M’Beog Neere',
        'mroogo' => 'Épargne Logement M’Roogo', 'djigui' => 'Épargne Projet Djigui',
        'pelerinage' => 'Épargne Pèlerinage', 'sounoogo' => 'Épargne Sounoogo', 'dat' => 'Dépôt à terme',
    ];

    protected function casts(): array
    {
        return [
            'type' => TypeDemande::class,
            'statut' => StatutDemande::class,
            'montant' => 'integer',
            'duree_mois' => 'integer',
            'donnees' => 'array',
            'consentement_le' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Demande $demande) {
            $demande->numero ??= Numerotation::suivant($demande->type->prefixe());
            $demande->statut ??= StatutDemande::Recue;
        });

        static::created(fn (Demande $demande) => $demande->evenements()->create([
            'statut' => $demande->statut, 'commentaire' => null, 'visible_client' => true,
        ]));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['statut', 'responsable_id', 'note_interne'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('pieces')->useDisk('local');
    }

    public function agence(): BelongsTo
    {
        return $this->belongsTo(Agence::class);
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function evenements(): HasMany
    {
        return $this->hasMany(DemandeEvenement::class)->orderBy('created_at')->orderBy('id');
    }

    public function routeNotificationForMail(): ?string
    {
        return $this->email;
    }

    /** Numéro au format international sans espace (+22670123456) ; un numéro burkinabè à 8 chiffres reçoit +226. */
    public function telephoneInternational(): string
    {
        $chiffres = preg_replace('/\D/', '', (string) $this->telephone);
        if (str_starts_with($chiffres, '00')) {
            $chiffres = substr($chiffres, 2);
        } elseif (strlen($chiffres) === 8) {
            $chiffres = '226'.$chiffres;
        }

        return '+'.$chiffres;
    }

    /** Conversation WhatsApp avec le déposant, message de départ prérempli (numéro de dossier, sans autre donnée). */
    public function lienWhatsapp(): string
    {
        $message = 'Bonjour, ici ACEP Burkina, au sujet de votre demande '.$this->numero.'.';

        return 'https://wa.me/'.ltrim($this->telephoneInternational(), '+').'?text='.rawurlencode($message);
    }

    public function nomComplet(): string
    {
        return trim(($this->prenom ? $this->prenom.' ' : '').$this->nom);
    }

    public function libelleStatut(): string
    {
        return $this->statut->libellePour($this->type);
    }

    /** Adresse du service alerté du dépôt (Réglages › Paramètres du site). */
    public function emailService(): ?string
    {
        return app(ParametresSite::class)->{$this->type->parametreEmail()} ?: null;
    }

    /** Simulation jointe à un rappel demandé depuis un simulateur (SimulationRappel), sinon null. */
    public function simulation(): ?array
    {
        return is_array($this->donnees['simulation'] ?? null) ? $this->donnees['simulation'] : null;
    }

    /** Rappels demandés depuis un simulateur. */
    public function scopeApresSimulation(Builder $requete): Builder
    {
        return $requete->whereNotNull('donnees->simulation');
    }

    /** @return array<string, string> réponses propres au formulaire, en clair (fiche du back office, export) */
    public function reponses(): array
    {
        return collect(self::CHAMPS)
            ->filter(fn ($libelle, $cle) => filled($this->donnees[$cle] ?? null))
            ->mapWithKeys(fn ($libelle, $cle) => [$libelle => self::VALEURS[$this->donnees[$cle]] ?? (string) $this->donnees[$cle]])
            ->all();
    }

    /**
     * Fait avancer le dossier : statut et/ou commentaire, gardés dans l'historique. Un événement « visible du client »
     * apparaît au suivi public et lui est envoyé par e-mail s'il a donné son adresse.
     */
    public function avancer(?StatutDemande $statut, ?string $commentaire, bool $visibleClient, ?User $auteur = null): DemandeEvenement
    {
        // État gardé interne jusque-là et rendu visible maintenant : il entre dans l'historique du client
        $aAnnoncer = $visibleClient && $statut && $statut !== $this->statutPublic();
        if ($statut && $statut !== $this->statut) {
            $this->update(['statut' => $statut]);
        } elseif ($aAnnoncer) {
            $this->touch();
        } else {
            $statut = null;
            $this->touch();
        }

        $evenement = $this->evenements()->create([
            'statut' => $statut,
            'commentaire' => filled($commentaire) ? trim($commentaire) : null,
            'visible_client' => $visibleClient,
            'user_id' => $auteur?->id,
        ]);

        $this->unsetRelation('evenements');

        if ($visibleClient && filled($this->email)) {
            $this->notify(new AvancementDossier($this, $evenement));
        }

        return $evenement;
    }

    /** Note interne datée et signée : entrée de l'historique, jamais vue du client. */
    public function noter(string $note, ?User $auteur): DemandeEvenement
    {
        return $this->avancer(null, $note, false, $auteur);
    }

    /** « Prendre en charge » : l'agent devient responsable ; un dossier reçu passe à l'étape suivante, annoncée au client. */
    public function prendreEnCharge(User $agent): void
    {
        $this->update(['responsable_id' => $agent->id]);
        if ($this->statut === StatutDemande::Recue) {
            $this->avancer(StatutDemande::EnCours, null, true, $agent);
        }
    }

    /** Comptes à qui un dossier peut être attribué : rôles qui traitent les demandes, comptes actifs. */
    public static function agents(): array
    {
        return User::role(['reclamations', 'general', 'super_admin'])->where('actif', true)->orderBy('name')->pluck('name', 'id')->all();
    }

    /** État annoncé au client : celui de la dernière étape visible (un état gardé interne ne se voit pas au suivi). */
    public function statutPublic(): StatutDemande
    {
        return $this->evenements->where('visible_client', true)->whereNotNull('statut')->last()?->statut ?? StatutDemande::Recue;
    }

    public function libelleStatutPublic(): string
    {
        return $this->statutPublic()->libellePour($this->type);
    }

    /** Suivi public : étapes et messages visibles du client, sans aucune donnée personnelle. */
    public function suivi(): array
    {
        $rang = $this->statutPublic()->rang();

        return [
            'numero' => $this->numero,
            'type' => __($this->type->getLabel()),
            'statut' => __($this->libelleStatutPublic()),
            'sans_suite' => $rang === null,
            'etapes' => collect($this->type->etapes())->map(fn (string $libelle, int $i) => [
                'libelle' => __($libelle),
                'icone' => $this->type->icones()[$i],
                'etat' => $rang === null ? ($i === 0 ? 'fait' : 'a_venir') : ($i < $rang ? 'fait' : ($i === $rang ? 'en_cours' : 'a_venir')),
            ])->all(),
            'messages' => $this->evenements->where('visible_client', true)->filter(fn ($e) => filled($e->commentaire))
                ->map(fn (DemandeEvenement $e) => ['date' => $e->created_at?->translatedFormat('j F Y'), 'texte' => $e->commentaire])
                ->values()->all(),
            'mis_a_jour' => ($this->evenements->where('visible_client', true)->last()?->created_at ?? $this->created_at)?->translatedFormat(Langues::estAnglais() ? 'j F Y \a\t H:i' : 'j F Y à H\hi'),
        ];
    }

    /** Recherche publique : numéro exact et 8 derniers chiffres du téléphone. */
    public static function pourSuivi(string $numero, string $telephone): ?self
    {
        $chiffres = substr(preg_replace('/\D/', '', $telephone), -8);
        if (strlen($chiffres) < 8) {
            return null;
        }

        $demande = static::with('evenements')->where('numero', strtoupper(trim($numero)))->first();

        return $demande && substr(preg_replace('/\D/', '', $demande->telephone), -8) === $chiffres ? $demande : null;
    }

    /**
     * RGPD : suppression après la durée de conservation de son type, comptée depuis le dernier échange (dernière mise à
     * jour du dossier). Pièces jointes supprimées avec le dossier (événement de suppression : Prunable, pas MassPrunable).
     */
    public function prunable(): Builder
    {
        return static::query()->where(function (Builder $requete) {
            foreach (TypeDemande::cases() as $type) {
                if ($mois = $type->conservationMois()) {
                    $requete->orWhere(fn (Builder $q) => $q->where('type', $type)->where('updated_at', '<', now()->subMonths($mois)));
                }
            }
        });
    }
}
