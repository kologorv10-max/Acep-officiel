<?php

namespace App\Filament\Resources\QuestionsAssistant\Pages;

use App\Filament\Resources\QuestionsAssistant\QuestionAssistantResource;
use App\Models\QuestionAssistant;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

/** Onglets : à voir (sans réponse ou pas utile, non traitées), sans réponse, pas utiles, toutes. */
class ListQuestionsAssistant extends ListRecords
{
    protected static string $resource = QuestionAssistantResource::class;

    public function getTabs(): array
    {
        return [
            'a-voir' => Tab::make('À voir')->modifyQueryUsing(fn (Builder $query) => $query->aTraiter())
                ->badge(fn () => QuestionAssistant::aTraiter()->count() ?: null)->badgeColor('warning'),
            'sans-reponse' => Tab::make('Sans réponse')->modifyQueryUsing(fn (Builder $query) => $query->whereNull('faq_question_id')),
            'pas-utiles' => Tab::make('Pas utiles')->modifyQueryUsing(fn (Builder $query) => $query->where('utile', false)),
            'toutes' => Tab::make('Toutes'),
        ];
    }
}
