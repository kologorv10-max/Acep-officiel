<?php

namespace App\Support;

use Illuminate\Contracts\Translation\Loader;

/**
 * Chargeur de traductions du site : celui de Laravel (lang/*.json…), complété des textes modifiés au back office
 * (Apparence › Textes du site, App\Support\TextesSite), qui l'emportent sur les fichiers.
 */
class ChargeurTextes implements Loader
{
    public function __construct(private Loader $chargeur) {}

    public function load($locale, $group, $namespace = null)
    {
        $lignes = $this->chargeur->load($locale, $group, $namespace);

        // Textes JSON seulement (clé = texte français) ; les fichiers de groupe (validation…) restent ceux du code
        if ($group === '*' && $namespace === '*') {
            $lignes = array_merge($lignes, TextesSite::surcharges((string) $locale));
        }

        return $lignes;
    }

    public function addNamespace($namespace, $hint)
    {
        $this->chargeur->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path)
    {
        $this->chargeur->addJsonPath($path);
    }

    public function namespaces()
    {
        return $this->chargeur->namespaces();
    }
}
