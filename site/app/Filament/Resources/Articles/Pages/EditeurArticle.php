<?php

namespace App\Filament\Resources\Articles\Pages;

use App\Filament\EditeurContenu;
use App\Filament\Resources\Articles\ArticleResource;

/** Texte d'une actualité dans l'éditeur visuel : colonne de 920 px comme la page publique, blocs de texte et d'images. */
class EditeurArticle extends EditeurContenu
{
    protected static string $resource = ArticleResource::class;

    protected function nom(): string
    {
        return (string) $this->record->titre;
    }

    protected function enLigne(): bool
    {
        return $this->record->estVisible();
    }

    protected function routesEditeur(): array
    {
        return ['articles.enregistrer', 'articles.apercu'];
    }

    protected function cadre(): array
    {
        $id = 'article-'.$this->record->id;

        return [
            'identifiant' => $id,
            'classe' => 'page-editeur texte-riche',
            // Même colonne que actualites/article.blade.php (wrap max-w-[920px])
            'styles' => "#{$id}{max-width:920px;margin:0 auto;padding:2rem 1.25rem 4rem}",
            'familles' => ['textes', 'images', 'mise'],
            'retour' => 'Retour aux actualités',
            'reglages' => 'Réglages de l’actualité (titre, chapô, photo, catégorie, date)',
        ];
    }
}
