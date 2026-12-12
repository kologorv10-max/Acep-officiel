<?php

namespace App\Models;

use App\Support\NettoyageHtml;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Section modèle de l'éditeur visuel (≈ « Modèles » d'Elementor) : enregistrée depuis une page (icône signet de sa
 * barre d'outils), proposée ensuite dans les blocs (« Mes sections modèles »). Chaque usage pose une copie, que l'on
 * modifie librement dans la page. Genre « page » : modèle de page entière (fenêtre « Modèles » de l'éditeur, onglet
 * « Mes modèles », « Enregistrer cette page comme modèle »). HTML et CSS nettoyés à chaque enregistrement. Écran « Site web › Sections modèles ».
 */
#[Fillable(['nom', 'genre', 'description', 'html', 'css', 'user_id'])]
class SectionModele extends Model
{
    use LogsActivity;

    public const GENRES = ['section' => 'Section', 'page' => 'Page entière'];

    protected $table = 'sections_modeles';

    protected $attributes = ['genre' => 'section'];

    protected static function booted(): void
    {
        static::saving(function (SectionModele $section): void {
            $section->html = NettoyageHtml::html((string) $section->html);
            $section->css = NettoyageHtml::css((string) $section->css);
        });
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Bloc du panneau de l'éditeur (resources/js/editeur-pages/modeles.js). */
    public function pourEditeur(): array
    {
        return [
            'id' => 'modele-'.$this->id,
            'nom' => $this->nom,
            'genre' => $this->genre,
            'description' => $this->description,
            'contenu' => ($this->css ? '<style>'.$this->css.'</style>' : '').$this->html,
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['nom', 'description'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
