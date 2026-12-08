<?php

use Illuminate\Support\Facades\Route;

/*
 * Site public, d'après la maquette officielle v2 (pages importées par outils/importer-maquette.mjs, puis modifiées
 * dans les vues). Pages encore statiques : elles seront branchées sur la base au fil des étapes.
 */
Route::view('/', 'pages.accueil')->name('accueil');
Route::view('/credit', 'pages.credit')->name('credit');
Route::view('/produits/credit-tpe', 'pages.credit-tpe')->name('produits.credit-tpe');
Route::view('/epargne', 'pages.epargne')->name('epargne');
Route::view('/services', 'pages.services')->name('services');
Route::view('/qui-sommes-nous', 'pages.qui-sommes-nous')->name('qui-sommes-nous');
Route::view('/agences', 'pages.agences')->name('agences');
Route::view('/actualites', 'pages.actualites')->name('actualites');
Route::view('/demande', 'pages.demande')->name('demande');
