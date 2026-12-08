<?php

namespace App\Support;

use App\Models\Agence;
use App\Models\QuestionFaq;
use App\Settings\ParametresSite;
use Illuminate\Support\Collection;

/**
 * Données communes du site public, lues une fois par requête : paramètres, agences publiées, réseau (nombre
 * d'agences et de villes). pourScript() fournit aux scripts de la maquette (resources/js/maquette/site.js) la même
 * structure que l'ancien data.js : contact, agences, villes, faq (assistant), creditRate (taux d'EXEMPLE).
 */
class DonneesSite
{
    private ?Collection $agences = null;

    public function __construct(public readonly ParametresSite $parametres) {}

    public static function courantes(): self
    {
        return app(self::class);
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

    public function nombreAgences(): int
    {
        return $this->agences()->count();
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
            ],
            'agences' => $this->agences()->map->pourScript()->values()->all(),
            'villes' => array_keys($this->villes()),
            'faq' => QuestionFaq::query()->publiees()->get()
                ->map(fn (QuestionFaq $q) => [$q->theme, $q->question, $q->reponse])->all(),
            'creditRate' => $p->taux_exemple_credit,
        ];
    }
}
