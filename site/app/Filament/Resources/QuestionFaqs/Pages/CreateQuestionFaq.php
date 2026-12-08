<?php

namespace App\Filament\Resources\QuestionFaqs\Pages;

use App\Filament\Resources\QuestionFaqs\QuestionFaqResource;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateQuestionFaq extends CreateRecord
{
    use Translatable;

    protected static string $resource = QuestionFaqResource::class;

    protected function getHeaderActions(): array
    {
        return [LocaleSwitcher::make()];
    }
}
