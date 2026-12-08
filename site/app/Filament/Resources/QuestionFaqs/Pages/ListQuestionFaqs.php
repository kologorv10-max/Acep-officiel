<?php

namespace App\Filament\Resources\QuestionFaqs\Pages;

use App\Filament\Resources\QuestionFaqs\QuestionFaqResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

class ListQuestionFaqs extends ListRecords
{
    use Translatable;

    protected static string $resource = QuestionFaqResource::class;

    protected function getHeaderActions(): array
    {
        return [LocaleSwitcher::make(), CreateAction::make()];
    }
}
