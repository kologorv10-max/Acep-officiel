<?php

namespace App\Support;

use App\Models\Agence;
use App\Models\Produit;
use App\Models\QuestionFaq;
use App\Settings\ParametresSite;
use Illuminate\Support\Collection;

/**
 * Données communes du site public, lues une fois par requête : paramètres, agences publiées, réseau (nombre
 * d'agences et de villes). pourScript() fournit aux scripts de la maquette (resources/js/maquette/site.js) la même
 * structure que l'ancien data.js : contact, agences, villes, faq (assistant), creditRate (taux du simulateur de crédit, grille en vigueur).
 */
class DonneesSite
{
    private ?Collection $agences = null;

    private ?Collection $produits = null;

    private ?array $tarifs = null;

    public function __construct(public readonly ParametresSite $parametres) {}

    public static function courantes(): self
    {
        return app(self::class);
    }

    /** Conditions tarifaires publiées, rangées par tableau. @return array<string, \Illuminate\Database\Eloquent\Collection> */
    public function conditionsTarifaires(): array
    {
        return $this->tarifs ??= \App\Models\ConditionTarifaire::query()->publiees()->get()->groupBy('tableau')->all();
    }

    /** @return Collection<int, Agence> */
    public function agences(): Collection
    {
        return $this->agences ??= Agence::query()->publiees()->get();
    }

    /** @return array<string, int> ville => nombre d'agences, dans l'ordre des agences */
    public function villes(): array
    {
        return $this->agences()->countBy('ville')->all();
    }

    /** Nombre annoncé dans Réglages › Paramètres du site (tant que toutes les agences ne sont pas saisies), sinon agences publiées. */
    public function nombreAgences(): int
    {
        return $this->parametres->nombre_agences ?: $this->agences()->count();
    }

    /**
     * Fiches publiées (menus de l'en-tête), dans l'ordre de l'écran Produits ; une seule requête par page.
     *
     * @return Collection<int, Produit>
     */
    public function produits(?string $rubrique = null): Collection
    {
        $this->produits ??= Produit::query()->publies()
            ->get(['id', 'slug', 'rubrique', 'icone', 'nom', 'nom_menu', 'accroche_menu', 'ordre']);

        return $rubrique === null ? $this->produits : $this->produits->where('rubrique', $rubrique)->values();
    }

    public function pourScript(): array
    {
        $p = $this->parametres;

        return [
            'contact' => [
                'tel' => $p->telephone, 'tel_href' => $p->telephoneLien(),
                'mobile' => $p->whatsapp, 'wa_href' => $p->whatsappLien(),
                'email' => $p->email_contact, 'email_clients' => $p->email_clients,
                'horaires' => $p->horairesLongs(), 'horaires_court' => $p->horairesCourts(),
                'siege' => $p->adresse_siege, 'facebook' => $p->facebook,
                'statut' => StatutAgence::maintenant($p)[1],
            ],
            'agences' => $this->agences()->map->pourScript()->values()->all(),
            'villes' => array_keys($this->villes()),
            'faq' => QuestionFaq::query()->publiees()->get()
                ->map(fn (QuestionFaq $q) => [$q->theme, $q->question, Jetons::texte((string) $q->reponse)])->all(),
            'creditRate' => GrillesEnVigueur::courantes()->tauxCredit(),
            'credit' => GrillesEnVigueur::courantes()->pourScript(),
            // Liens dans la langue courante (assistant)
            'liens' => ['faq' => url('/faq'), 'contact' => url('/contact').'#contact', 'signaler' => url('/contact').'#signaler',
                'assistant' => url('/assistant/question'), 'assistantAvis' => url('/assistant/avis')],
            // Textes écrits par les scripts (étape 6c) : seulement hors français
            'traductions' => Langues::estAnglais() ? self::traductionsScripts() : (object) [],
        ];
    }

    /** Textes des scripts (resources/js/maquette/textes.json, relevés par outils/textes-scripts.cjs) dans la langue courante. */
    public static function traductionsScripts(): array
    {
        $cles = json_decode((string) file_get_contents(resource_path('js/maquette/textes.json')), true) ?: [];

        return collect($cles)->mapWithKeys(fn (string $cle) => [$cle => __($cle)])->filter(fn ($traduction, $cle) => $traduction !== $cle)->all();
    }
}
