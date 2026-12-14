<?php

return [

    /*
     * Anciens domaines (acep-bf.com maintenu en redirection 12 mois au moins après la bascule) : toute requête reçue
     * sur l'un d'eux est renvoyée en 301 vers le domaine d'APP_URL — vers la destination de la table « redirections »
     * si l'adresse y figure, sinon vers le même chemin (App\Http\Middleware\AppliquerRedirections).
     */
    'anciens_domaines' => array_values(array_filter(array_map('trim', explode(',', (string) env('ANCIENS_DOMAINES', 'acep-bf.com,www.acep-bf.com'))))),

    /*
     * Politique de sécurité du contenu (App\Http\Middleware\EnTetesSecurite) : true = seulement signalée dans la
     * console du navigateur (Content-Security-Policy-Report-Only), pour une première mise en ligne prudente.
     */
    'csp_rapport_seul' => (bool) env('CSP_RAPPORT_SEUL', false),

];
