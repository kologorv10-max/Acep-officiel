<?php

namespace App\Filament\Resources\QuestionFaqs\Tables;

use Illuminate\Database\Eloquent\Builder;
use App\Models\QuestionFaq;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class QuestionFaqsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('ordre')
            ->reorderable('ordre')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('question')->label('Question')->wrap()
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereContient('question', $search)),
                TextColumn::make('theme')->label('Thème')->badge()->color('gray')
                    ->formatStateUsing(fn (string $state) => QuestionFaq::THEMES[$state] ?? $state),
                ToggleColumn::make('accueil')->label('Accueil'),
                ToggleColumn::make('publie')->label('Publiée'),
            ])
            ->filters([
                SelectFilter::make('theme')->label('Thème')->options(QuestionFaq::THEMES),
                TernaryFilter::make('accueil')->label('Sur l’accueil'),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
