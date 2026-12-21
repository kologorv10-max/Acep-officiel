<?php

use Illuminate\Support\Facades\Route;

// Back office : éditeur visuel (enregistrement en JSON, aperçus, médiathèque), fichiers privés. En français, hors /en.
// « back-office » : compte actif, avec un rôle et la double authentification si elle est exigée (comme le panneau)
Route::middleware(['auth', 'auth.session', 'back-office'])->group(function () {
    Route::post('/admin/pages/{pageSite}/contenu', [App\Http\Controllers\PageSiteController::class, 'enregistrer'])->name('pages-site.enregistrer');
    Route::get('/admin/apercu/pages/{pageSite}/{langue}', [App\Http\Controllers\PageSiteController::class, 'apercu'])->name('pages-site.apercu');
    Route::post('/admin/mediatheque/envoi', [App\Http\Controllers\ImageSiteController::class, 'envoyer'])->name('mediatheque.envoi');
    Route::get('/admin/blocs-dynamiques/apercu', [App\Http\Controllers\PageSiteController::class, 'apercuBloc'])->name('pages-site.apercu-bloc');
    Route::post('/admin/blocs-dynamiques/texte', [App\Http\Controllers\PageSiteController::class, 'modifierTexteBloc'])->name('pages-site.texte-bloc');
    Route::post('/admin/sections-modeles/enregistrer', [App\Http\Controllers\SectionModeleController::class, 'enregistrer'])->name('sections-modeles.enregistrer');
    Route::post('/admin/sections-modeles/{section}/contenu', [App\Http\Controllers\SectionModeleController::class, 'contenu'])->name('sections-modeles.contenu');
    // Actualités et fiches produits écrites dans l'éditeur (étape 4d)
    Route::post('/admin/actualites/{article:id}/contenu', [App\Http\Controllers\ContenuEditeurController::class, 'article'])->name('articles.enregistrer');
    Route::get('/admin/apercu/actualites/{article:id}/{langue}', [App\Http\Controllers\ArticleController::class, 'apercu'])->name('articles.apercu');
    Route::post('/admin/produits/{produit:id}/contenu', [App\Http\Controllers\ContenuEditeurController::class, 'produit'])->name('produits.enregistrer');
    Route::get('/admin/apercu/produits/{produit:id}/{langue}', [App\Http\Controllers\ProduitController::class, 'apercu'])->name('produits.apercu');
    // Fichiers privés des dossiers (pièces jointes, CV) : droit de consulter le dossier
    Route::get('/admin/fichiers/{media}', App\Http\Controllers\TelechargementPriveController::class)->name('fichiers.prives');
});

// Surveillance (EX 4.13.1) : état du site pour une sonde de disponibilité externe, 200 « ok » ou 503, sans détail
Route::get('/sante', App\Http\Controllers\SanteController::class)->name('sante');

// Référencement : plan du site et robots, générés (hors langue)
Route::get('/sitemap.xml', [App\Http\Controllers\ReferencementController::class, 'planDuSite'])->name('plan-du-site');
Route::get('/robots.txt', [App\Http\Controllers\ReferencementController::class, 'robots'])->name('robots');

// Site public (routes/site.php) : en anglais sous /en (déclaré d'abord : /en ne doit pas être pris pour une page de
// l'éditeur, MOTIF_SLUG l'exclut déjà), puis en français à la racine
Route::prefix('en')->name('en.')->middleware(['langue:en', 'compter'])->group(base_path('routes/site.php'));
Route::middleware(['langue:fr', 'compter'])->group(base_path('routes/site.php'));
