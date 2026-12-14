<?php

namespace App\Console\Commands;

use App\Enums\StatutCandidature;
use App\Enums\StatutDemande;
use App\Enums\TypeDemande;
use App\Models\Agence;
use App\Models\Candidature;
use App\Models\Demande;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Données de démonstration (tableau de bord, Relation client, Recrutement) : demandes et candidatures fictives, adresses
 * @demo.acep.test. Création refusée en production (retrait permis). php artisan demo:donnees [--supprimer]
 */
class DonneesDemo extends Command
{
    protected $signature = 'demo:donnees {--supprimer : retire les données de démonstration}';

    protected $description = 'Ajoute (ou retire) des demandes et candidatures fictives pour une démonstration';

    public const DOMAINE = '@demo.acep.test';

    public function handle(): int
    {
        // En production, seul le retrait est permis (base importée depuis la préparation locale, par exemple)
        if (app()->isProduction() && ! $this->option('supprimer')) {
            $this->error('Refusé en production (seul --supprimer est permis).');

            return self::FAILURE;
        }

        $demandes = Demande::where('email', 'like', '%'.self::DOMAINE)->get();
        $candidatures = Candidature::where('email', 'like', '%'.self::DOMAINE)->get();
        if ($this->option('supprimer') || $demandes->isNotEmpty() || $candidatures->isNotEmpty()) {
            $demandes->each->delete();
            $candidatures->each->delete();
            $this->info("Données de démonstration retirées ({$demandes->count()} demandes, {$candidatures->count()} candidatures).");
            if ($this->option('supprimer')) {
                return self::SUCCESS;
            }
        }

        $agences = Agence::query()->publiees()->pluck('id')->all();
        $agent = User::query()->first();
        $exemples = [
            // [type, prénom, nom, téléphone, jours, statut, données propres]
            [TypeDemande::Credit, 'Awa', 'Ouédraogo', '+226 70 12 34 56', 0, StatutDemande::Recue, ['produit' => 'Crédit TPE', 'montant' => 2500000, 'duree_mois' => 24, 'message' => 'Achat de stock de tissus pour la rentrée scolaire.', 'donnees' => ['activite' => 'Boutique de pagnes', 'secteur' => 'commerce', 'anciennete' => '3+', 'formalisation' => 'rccm', 'eligibilite' => 'oui']]],
            [TypeDemande::Rappel, 'Issouf', 'Sawadogo', '+226 76 45 12 89', 0, StatutDemande::Recue, ['donnees' => ['activite' => 'artisanat']]],
            [TypeDemande::Compte, 'Mariam', 'Traoré', '+226 65 98 21 47', 1, StatutDemande::EnCours, ['produit' => 'Épargne Éducation M’Beog Neere', 'donnees' => ['type_personne' => 'physique', 'ville' => 'Ouagadougou']]],
            [TypeDemande::Credit, 'Boureima', 'Kaboré', '+226 71 30 55 02', 2, StatutDemande::EnCours, ['produit' => 'Crédit PME', 'montant' => 25000000, 'duree_mois' => 36, 'message' => 'Achat d’un camion pour la livraison de matériaux de construction.', 'donnees' => ['activite' => 'Kaboré BTP', 'secteur' => 'btp', 'anciennete' => '3+', 'formalisation' => 'rccm', 'eligibilite' => 'oui']]],
            [TypeDemande::Contact, 'Fatimata', 'Zongo', '+226 74 11 63 90', 3, StatutDemande::Reponse, ['message' => 'Bonjour, quels documents faut-il pour ouvrir un compte d’épargne pour mon enfant ?']],
            [TypeDemande::Signalement, 'Adama', 'Compaoré', '+226 78 04 27 36', 4, StatutDemande::EnCours, ['message' => 'Des frais ont été prélevés deux fois sur mon compte le 3 du mois.', 'donnees' => ['objet' => 'frais']]],
            [TypeDemande::Rappel, 'Salimata', 'Ilboudo', '+226 66 52 18 70', 5, StatutDemande::Finalisee, ['donnees' => ['activite' => 'commerce']]],
            [TypeDemande::Credit, 'Rasmané', 'Nikiéma', '+226 70 88 41 15', 7, StatutDemande::Reponse, ['produit' => 'Crédit TPE', 'montant' => 800000, 'duree_mois' => 12, 'message' => 'Achat d’un moulin à grains pour mon atelier.', 'donnees' => ['activite' => 'Moulin Nikiéma', 'secteur' => 'artisanat', 'anciennete' => '1-3', 'formalisation' => 'ifu', 'eligibilite' => 'oui']]],
            [TypeDemande::Compte, 'Clarisse', 'Somé', '+226 75 23 69 48', 9, StatutDemande::Finalisee, ['produit' => 'Compte courant', 'donnees' => ['type_personne' => 'morale', 'raison' => 'GIE Wend Kuuni', 'ville' => 'Bobo-Dioulasso']]],
        ];

        foreach ($exemples as $i => [$type, $prenom, $nom, $telephone, $jours, $statut, $propres]) {
            $le = Carbon::now()->subDays($jours)->setTime(8 + $i, 15 * ($i % 4));
            $demande = Demande::create([
                'type' => $type, 'prenom' => $prenom, 'nom' => $nom, 'telephone' => $telephone,
                'email' => strtolower(str($prenom.'.'.$nom)->ascii()).self::DOMAINE,
                'agence_id' => $agences ? $agences[$i % count($agences)] : null,
                'consentement_le' => $type === TypeDemande::Rappel ? null : $le, 'page_origine' => '/demande',
                ...$propres,
            ]);
            if ($statut !== StatutDemande::Recue) {
                $demande->evenements()->create(['statut' => $statut, 'commentaire' => $statut === StatutDemande::EnCours ? 'Dossier pris en charge par votre conseiller.' : 'Merci, votre demande a été traitée.', 'visible_client' => true, 'user_id' => $agent?->id]);
                $demande->forceFill(['statut' => $statut, 'responsable_id' => $agent?->id])->saveQuietly();
            }
            $demande->forceFill(['created_at' => $le, 'updated_at' => $le])->saveQuietly();
            $demande->evenements()->update(['created_at' => $le]);
        }

        foreach ([['Aminata', 'Kiemdé', 1, StatutCandidature::Recue], ['Moussa', 'Belem', 3, StatutCandidature::Preselectionnee], ['Rokia', 'Diallo', 6, StatutCandidature::Recue]] as [$prenom, $nom, $jours, $statut]) {
            $candidature = Candidature::create([
                'prenom' => $prenom, 'nom' => $nom, 'email' => strtolower(str($prenom.'.'.$nom)->ascii()).self::DOMAINE,
                'telephone' => '+226 70 '.random_int(10, 99).' '.random_int(10, 99).' '.random_int(10, 99), 'ville' => 'Ouagadougou',
                'diplome' => 'Master en finance', 'message' => 'Candidature spontanée pour un poste de chargé(e) de clientèle.', 'consentement_le' => now(),
            ]);
            $candidature->forceFill(['statut' => $statut, 'created_at' => now()->subDays($jours), 'updated_at' => now()->subDays($jours)])->saveQuietly();
        }

        $this->info(count($exemples).' demandes et 3 candidatures de démonstration ajoutées (adresses '.self::DOMAINE.'). Pour les retirer : php artisan demo:donnees --supprimer');

        return self::SUCCESS;
    }
}
