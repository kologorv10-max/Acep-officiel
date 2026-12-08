<?php

namespace App\Filament\Resources\QuestionFaqs\Schemas;

use App\Models\QuestionFaq;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class QuestionFaqForm
{
    /** Icônes du site (jeu de resources/js/maquette/site.js). */
    public const ICONES = ['arrow-right', 'chevron-down', 'clock', 'phone', 'map-pin', 'map', 'message-circle', 'message-square', 'calculator', 'file-text', 'search', 'plus', 'menu', 'x', 'quote', 'download', 'upload', 'mail', 'building', 'users', 'user', 'briefcase', 'wallet', 'landmark', 'smartphone', 'shield-check', 'graduation-cap', 'home', 'target', 'pen-line', 'check', 'alert-circle', 'info', 'send', 'globe', 'facebook', 'linkedin', 'calendar', 'bot', 'list', 'trending-up', 'store', 'wrench', 'star', 'file-search', 'phone-incoming', 'bell', 'scissors', 'sprout', 'utensils', 'truck', 'id-card', 'camera', 'receipt', 'scroll-text', 'clipboard-list', 'shopping-bag', 'hourglass', 'coins'];

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Question')->columnSpanFull()->schema([
                TextInput::make('question')->label('Question')->required()->maxLength(200),
                Textarea::make('reponse')->label('Réponse')->required()->rows(5)->maxLength(2000)
                    ->helperText('Texte simple, sans mise en forme. Reprise aussi par l’assistant du site.'),
            ]),
            Section::make('Classement')->columns(3)->columnSpanFull()->schema([
                Select::make('theme')->label('Thème')->options(QuestionFaq::THEMES)->required()->native(false),
                Select::make('icone')->label('Icône')->required()->searchable()->default('info')
                    ->options(array_combine(self::ICONES, self::ICONES)),
                Toggle::make('accueil')->label('Affichée sur l’accueil')->inline(false)
                    ->helperText('Bloc « Questions fréquentes » de l’accueil.'),
                Toggle::make('publie')->label('Publiée')->default(true)->inline(false),
            ]),
        ]);
    }
}
