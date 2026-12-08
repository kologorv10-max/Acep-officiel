<?php

use Illuminate\Support\Facades\Route;

/*
 * Site public, d'après la maquette officielle v2 (pages importées par outils/importer-maquette.mjs, puis modifiées
 * dans les vues). Pages encore statiques : elles seront branchées sur la base au fil des étapes.
 */
Route::view('/', 'pages.accueil')->name('accueil');
Route::view('/credit', 'pages.credit')->name('credit');
Route::get('/produits/{slug}', [App\Http\Controllers\ProduitController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('produits.show');
Route::view('/epargne', 'pages.epargne')->name('epargne');
Route::view('/services', 'pages.services')->name('services');
Route::view('/qui-sommes-nous', 'pages.qui-sommes-nous')->name('qui-sommes-nous');
Route::view('/agences', 'pages.agences')->name('agences');
Route::get('/actualites', [App\Http\Controllers\ArticleController::class, 'index'])->name('actualites');
Route::get('/actualites/{slug}', [App\Http\Controllers\ArticleController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('actualites.show');
Route::view('/demande', 'pages.demande')->name('demande');

// Pages absentes de la maquette, dessinées avec ses éléments
Route::view('/faq', 'pages.faq')->name('faq');
Route::view('/contact', 'pages.contact')->name('contact');
Route::view('/documents', 'pages.documents')->name('documents');
Route::get('/documents/{slug}/telecharger', [App\Http\Controllers\DocumentController::class, 'telecharger'])->where('slug', '[a-z0-9-]+')->name('documents.telecharger');
Route::view('/recrutements', 'pages.recrutements')->name('recrutements');
Route::get('/recrutements/{slug}', [App\Http\Controllers\OffreEmploiController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('recrutements.show');
Route::view('/mentions-legales', 'pages.mentions-legales')->name('mentions-legales');
Route::view('/confidentialite', 'pages.confidentialite')->name('confidentialite');
