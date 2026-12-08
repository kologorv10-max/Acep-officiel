<?php

namespace App\Filament\Resources\QuestionFaqs\Pages;

use App\Filament\Resources\QuestionFaqs\QuestionFaqResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

class EditQuestionFaq extends EditRecord
{
    use Translatable;

    protected static string $resource = QuestionFaqResource::class;

    protected function getHeaderActions(): array
    {
        return [LocaleSwitcher::make(), DeleteAction::make()];
    }
}
