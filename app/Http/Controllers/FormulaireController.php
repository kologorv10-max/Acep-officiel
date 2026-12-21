<?php

namespace App\Http\Controllers;

use App\Enums\TypeDemande;
use App\Filament\Resources\Candidatures\CandidatureResource;
use App\Filament\Resources\Demandes\DemandeResource;
use App\Http\Requests\Formulaires\CandidatureRequest;
use App\Http\Requests\Formulaires\CompteRequest;
use App\Http\Requests\Formulaires\ContactRequest;
use App\Http\Requests\Formulaires\CreditRequest;
use App\Http\Requests\Formulaires\FormulairePublicRequest;
use App\Http\Requests\Formulaires\RappelRequest;
use App\Http\Requests\Formulaires\RappelSimulationRequest;
use App\Http\Requests\Formulaires\SignalementRequest;
use App\Http\Requests\Formulaires\SuiviRequest;
use App\Models\Agence;
use App\Models\Candidature;
use App\Models\Demande;
use App\Models\OffreEmploi;
use App\Notifications\AccuseReception;
use App\Notifications\NouvelleSoumission;
use App\Settings\ParametresSite;
use App\Support\Langues;
use App\Support\PiecesAFournir;
use App\Support\SimulationRappel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Formulaires du site (étape 5). Chaque dépôt crée un dossier numéroté, garde les pièces jointes sur le disque privé,
 * envoie un accusé de réception au déposant (s'il a donné son e-mail) et une alerte sans donnée personnelle au service.
 * Réponse JSON pour le script du site (numéro et date affichés dans l'encadré de confirmation de la maquette) ; sans
 * JavaScript, retour à la page avec le numéro en session (même encadré, rendu par le serveur).
 */
class FormulaireController extends Controller
{
    public function rappel(RappelRequest $requete): JsonResponse|RedirectResponse
    {
        return $this->deposer($requete, TypeDemande::Rappel, [
            'nom' => $requete->nom,
            'donnees' => ['activite' => $requete->activite],
        ]);
    }

    /** « Être rappelé » depuis l'encadré d'un simulateur : la simulation (recalculée par le serveur) accompagne la demande. */
    public function rappelSimulation(RappelSimulationRequest $requete): JsonResponse|RedirectResponse
    {
        $simulation = SimulationRappel::calculer($requete->all());

        return $this->deposer($requete, TypeDemande::Rappel, [
            'prenom' => $requete->prenom,
            'nom' => $requete->nom,
            'produit' => $simulation['produit'],
            'montant' => $simulation['montant'] ?? null,
            'duree_mois' => $simulation['duree_mois'],
            'donnees' => array_filter(['moment' => $requete->moment, 'simulation' => $simulation]),
        ]);
    }

    public function credit(CreditRequest $requete): JsonResponse|RedirectResponse
    {
        return $this->deposer($requete, TypeDemande::Credit, [
            'prenom' => $requete->prenom,
            'nom' => $requete->nom,
            'produit' => $requete->produit_souhaite,
            'montant' => (int) $requete->montant,
            'duree_mois' => (int) $requete->duree_mois,
            'message' => $requete->objet,
            'donnees' => $requete->only(['activite', 'secteur', 'anciennete', 'formalisation']) + ['eligibilite' => 'oui'],
        ], ['cnib' => 'CNIB ou passeport', 'rccm' => 'Registre de commerce / IFU']);
    }

    public function compte(CompteRequest $requete): JsonResponse|RedirectResponse
    {
        return $this->deposer($requete, TypeDemande::Compte, [
            'prenom' => $requete->prenom,
            'nom' => $requete->nom,
            'produit' => Demande::VALEURS[$requete->produit_compte],
            'donnees' => array_filter($requete->only(['type_personne', 'raison', 'ville'])),
        ], ['piece_identite' => 'Pièce d’identité', 'justificatif' => 'Justificatif de domicile']);
    }

    public function contact(ContactRequest $requete): JsonResponse|RedirectResponse
    {
        return $this->deposer($requete, TypeDemande::Contact, ['nom' => $requete->nom, 'message' => $requete->message]);
    }

    public function signalement(SignalementRequest $requete): JsonResponse|RedirectResponse
    {
        return $this->deposer($requete, TypeDemande::Signalement, [
            'nom' => $requete->nom,
            'message' => $requete->description,
            'donnees' => ['objet' => $requete->objet],
        ], ['piece' => 'Photo ou document']);
    }

    public function candidature(CandidatureRequest $requete): JsonResponse|RedirectResponse
    {
        $offre = $requete->offre === 'spontanee' ? null : OffreEmploi::where('slug', $requete->offre)->first();

        $candidature = DB::transaction(function () use ($requete, $offre) {
            $candidature = Candidature::create([
                ...$requete->only(['prenom', 'nom', 'email', 'telephone', 'ville', 'diplome', 'message']),
                'offre_emploi_id' => $offre?->id,
                'consentement_le' => now(),
            ]);
            $candidature->addMediaFromRequest('cv')->usingName('CV')->toMediaCollection('cv');
            if ($requete->hasFile('lettre')) {
                $candidature->addMediaFromRequest('lettre')->usingName('Lettre de motivation')->toMediaCollection('lettre');
            }

            return $candidature;
        });

        $this->prevenir(
            fn () => $candidature->notify(new AccuseReception('Votre candidature '.$candidature->numero.' a bien été reçue', $candidature->prenom, [
                'Nous avons bien reçu votre candidature ('.$candidature->poste().'), enregistrée sous le numéro '.$candidature->numero.'.',
                'Le service des ressources humaines l’étudie et vous contactera si votre profil est retenu.',
            ])),
            app(ParametresSite::class)->email_recrutement,
            new NouvelleSoumission('Nouvelle candidature '.$candidature->numero, [
                'Une candidature a été déposée sur le site : '.$candidature->numero.'.',
                'Poste : '.$candidature->poste().'.',
            ], CandidatureResource::getUrl('view', ['record' => $candidature], panel: 'admin')),
        );

        return $this->confirmer($requete, $candidature->numero, $candidature->created_at);
    }

    /** « Suivre ma demande » : numéro et téléphone ; étapes visibles du client seulement. */
    public function suivi(SuiviRequest $requete): JsonResponse|RedirectResponse
    {
        $demande = Demande::pourSuivi($requete->numero, $requete->telephone);
        $reponse = $demande
            ? ['trouve' => true, ...$demande->suivi()]
            : ['trouve' => false, 'message' => __('Aucun dossier ne correspond à ce numéro et à ce téléphone. Vérifiez votre saisie ou appelez-nous.')];

        if ($requete->expectsJson()) {
            return response()->json($reponse, $demande ? 200 : 404);
        }

        return redirect()->to(strtok(url()->previous(), '#').'#suivi')->with('suivi', $reponse)->withInput($requete->only('numero', 'telephone'));
    }

    /**
     * @param  array<string, mixed>  $champs  colonnes propres au formulaire
     * @param  array<string, string>  $fichiers  champ de fichier => nom de la pièce
     */
    private function deposer(FormulairePublicRequest $requete, TypeDemande $type, array $champs, array $fichiers = []): JsonResponse|RedirectResponse
    {
        $demande = DB::transaction(function () use ($requete, $type, $champs, $fichiers) {
            $demande = Demande::create([
                'type' => $type,
                'telephone' => $requete->telephone,
                'email' => $requete->email ?: null,
                'agence_id' => $requete->agence ? Agence::where('slug', $requete->agence)->value('id') : null,
                'page_origine' => $this->pageOrigine($requete),
                'consentement_le' => $requete->has('consentement') ? now() : null,
                ...$champs,
            ]);
            foreach ($fichiers as $champ => $nom) {
                if ($requete->hasFile($champ)) {
                    $demande->addMediaFromRequest($champ)->usingName($nom)->toMediaCollection('pieces');
                }
            }

            return $demande;
        });

        // Crédit et compte : pièces et agence rappelées à l'écran (langue de la page) et dans l'accusé de réception
        $morale = ($demande->donnees['type_personne'] ?? null) === 'morale';
        $avecPieces = in_array($type, [TypeDemande::Credit, TypeDemande::Compte], true);
        $pieces = $avecPieces ? PiecesAFournir::liste($morale) : [];

        $this->prevenir(
            fn () => filled($demande->email) && $demande->notify(new AccuseReception(
                $demande->type->getLabel().' : votre numéro '.$demande->numero,
                $demande->nomComplet(),
                [
                    'Nous avons bien reçu votre demande ('.mb_strtolower($demande->type->getLabel()).'), enregistrée sous le numéro '.$demande->numero.'.',
                    'Un conseiller ACEP vous contacte rapidement. Gardez ce numéro : il permet de suivre votre dossier sur la page Demande du site ('.url('/demande').'#suivi), avec le téléphone que vous avez indiqué.',
                    ...($avecPieces ? $this->lignesEnAgence($demande, $morale) : []),
                ],
            )),
            $demande->emailService(),
            new NouvelleSoumission($demande->type->getLabel().' '.$demande->numero, array_values(array_filter([
                'Un dossier a été déposé sur le site : '.$demande->numero.' ('.$demande->type->getLabel().').',
                $demande->agence ? 'Agence choisie : '.$demande->agence->nom.'.' : null,
                $demande->produit ? 'Produit : '.$demande->produit.'.' : null,
                isset($demande->donnees['simulation']) ? 'Après une simulation : '.collect(SimulationRappel::lignes($demande->donnees['simulation']))->except('Simulation')->map(fn ($v, $l) => "$l : $v")->implode(' ; ').'.' : null,
            ])), DemandeResource::getUrl('view', ['record' => $demande], panel: 'admin')),
        );

        return $this->confirmer($requete, $demande->numero, $demande->created_at, $pieces
            ? view('partials.formulaires.suite', ['suite' => ['pieces' => $pieces, 'agence' => $demande->agence]])->render() : null);
    }

    /** E-mails envoyés sans jamais faire échouer le dépôt (dossier déjà enregistré) : une erreur est journalisée. */
    private function prevenir(callable $accuse, ?string $emailService, NouvelleSoumission $alerte): void
    {
        try {
            $accuse();
        } catch (Throwable $e) {
            Log::error('Accusé de réception non envoyé : '.$e->getMessage());
        }

        try {
            if ($emailService) {
                Notification::route('mail', $emailService)->notify($alerte);
            }
        } catch (Throwable $e) {
            Log::error('Alerte au service non envoyée : '.$e->getMessage());
        }
    }

    /** @return list<string> pièces, agence et horaires de l'accusé de réception (e-mails en français) */
    private function lignesEnAgence(Demande $demande, bool $morale): array
    {
        return Langues::dans('fr', function () use ($demande, $morale) {
            $parametres = app(ParametresSite::class);
            $agence = $demande->agence;

            return [
                'Pièces à présenter en agence : '.implode(' ; ', PiecesAFournir::liste($morale)).'.',
                ($agence ? 'Agence '.$agence->nomCourt().' ('.$agence->quartier.', '.$agence->ville.')' : 'Nos agences').' : '
                    .$parametres->horairesPhrase().'. Téléphone : '.($agence?->telephone ?: $parametres->telephone).'.',
            ];
        });
    }

    private function confirmer(Request $requete, string $numero, \DateTimeInterface $le, ?string $suite = null): JsonResponse|RedirectResponse
    {
        $enregistreLe = Carbon::instance($le)->translatedFormat(Langues::estAnglais() ? 'j F Y \a\t H:i' : 'j F Y à H\hi');

        if ($requete->expectsJson()) {
            return response()->json(['numero' => $numero, 'enregistre_le' => $enregistreLe, ...($suite ? ['suite' => $suite] : [])], 201);
        }

        $formulaire = (string) $requete->input('_formulaire');

        return redirect()->to(strtok(url()->previous(), '#').($formulaire ? '#'.$formulaire : ''))
            ->with('formulaire_envoye', ['formulaire' => $formulaire, 'numero' => $numero, 'le' => $enregistreLe, 'suite' => $suite]);
    }

    /** Page du site d'où vient le dépôt (chemin seulement, même domaine). */
    private function pageOrigine(Request $requete): ?string
    {
        $precedente = (string) $requete->headers->get('referer');
        if ($precedente === '' || parse_url($precedente, PHP_URL_HOST) !== $requete->getHost()) {
            return null;
        }

        return mb_substr(parse_url($precedente, PHP_URL_PATH) ?: '/', 0, 250);
    }
}
