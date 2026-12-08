<?php

use Illuminate\Support\Facades\Route;

// Provisoire, tant que le site public n'est pas construit (étape 2) : l'accueil mène à la maquette officielle v2
// (alias Apache /maquette de l'hôte acep-officiel.test). À remplacer par la vraie page d'accueil.
Route::redirect('/', '/maquette/', 302);
