<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Resources\Recipes\Schemas;

use App\Filament\Forms\Components\RequiredTranslatableTextInput;
use App\Filament\Forms\Components\VideoFieldset;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\SpatieTagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Recipe\Enums\ContentStatus;
use Modules\Recipe\Enums\Difficulty;
use Modules\Recipe\Enums\Unit;
use Modules\Recipe\Models\Recipe;
use Modules\Recipe\Rules\FeaturedNeedsVideo;

class RecipeForm
{
    private const int MAX_COOK_MINUTES = 65535;

    /**
     * The largest value a decimal(8,2) column holds (cost per person, quantity).
     */
    private const float MAX_DECIMAL_AMOUNT = 999999.99;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                self::detailsSection(),
                self::ingredientsSection(),
                self::stepsSection(),
                self::publishingSection(),
            ]);
    }

    private static function detailsSection(): Section
    {
        return Section::make(__('recipe::dashboard.sections.details'))
            ->columns(2)
            ->schema([
                RequiredTranslatableTextInput::make('title')
                    ->label(__('recipe::dashboard.fields.title'))
                    ->maxLength(255)
                    ->columnSpanFull(),
                Textarea::make('description')
                    ->label(__('recipe::dashboard.fields.description'))
                    ->columnSpanFull(),
                Select::make('dish_type_id')
                    ->label(__('recipe::dashboard.fields.dish_type'))
                    ->relationship('dishType', 'name', fn (Builder $query): Builder => $query->ordered())
                    ->getOptionLabelFromRecordUsing(fn (Model $dishType): string => $dishType->name)
                    ->searchable(translatedSearchColumns('name'))
                    ->forceSearchCaseInsensitive()
                    ->required(),
                Select::make('meals')
                    ->label(__('recipe::dashboard.fields.meals'))
                    ->relationship('meals', 'name', fn (Builder $query): Builder => $query->ordered())
                    ->getOptionLabelFromRecordUsing(fn (Model $meal): string => $meal->name)
                    ->multiple()
                    ->searchable(translatedSearchColumns('name'))
                    ->forceSearchCaseInsensitive()
                    ->required(),
                TextInput::make('cook_minutes')
                    ->label(__('recipe::dashboard.fields.cook_minutes'))
                    ->integer()
                    ->minValue(1)
                    ->maxValue(self::MAX_COOK_MINUTES)
                    ->required(),
                Select::make('difficulty')
                    ->label(__('recipe::dashboard.fields.difficulty'))
                    ->options(Difficulty::class)
                    ->required(),
                TextInput::make('cost_per_person')
                    ->label(__('recipe::dashboard.fields.cost_per_person'))
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(self::MAX_DECIMAL_AMOUNT)
                    ->required(),
                SpatieTagsInput::make('tags')
                    ->label(__('recipe::dashboard.fields.tags'))
                    ->helperText(__('recipe::dashboard.fields.tags_help'))
                    ->columnSpanFull(),
                SpatieMediaLibraryFileUpload::make('image')
                    ->label(__('recipe::dashboard.fields.image'))
                    ->collection(Recipe::IMAGE_COLLECTION)
                    ->image()
                    ->required()
                    ->columnSpanFull(),
                VideoFieldset::make()
                    ->columnSpanFull(),
            ]);
    }

    private static function ingredientsSection(): Section
    {
        return Section::make(__('recipe::dashboard.sections.ingredients'))
            ->schema([
                Repeater::make('ingredients')
                    ->hiddenLabel()
                    ->relationship()
                    ->orderColumn('sort_order')
                    ->columns(4)
                    ->schema([
                        RequiredTranslatableTextInput::make('text')
                            ->label(__('recipe::dashboard.fields.text'))
                            ->maxLength(255)
                            ->columnSpan(2),
                        TextInput::make('quantity')
                            ->label(__('recipe::dashboard.fields.quantity'))
                            ->numeric()
                            ->rule('gt:0')
                            ->maxValue(self::MAX_DECIMAL_AMOUNT),
                        Select::make('unit')
                            ->label(__('recipe::dashboard.fields.unit'))
                            ->options(Unit::class),
                    ]),
            ]);
    }

    private static function stepsSection(): Section
    {
        return Section::make(__('recipe::dashboard.sections.steps'))
            ->schema([
                Repeater::make('steps')
                    ->hiddenLabel()
                    ->columns(2)
                    ->schema([
                        Textarea::make('text.ar')
                            ->label(__('recipe::dashboard.fields.step_text_ar'))
                            ->required(),
                        Textarea::make('text.en')
                            ->label(__('recipe::dashboard.fields.step_text_en')),
                        TextInput::make('timer_seconds')
                            ->label(__('recipe::dashboard.fields.timer_seconds'))
                            ->integer()
                            ->minValue(1),
                    ]),
            ]);
    }

    private static function publishingSection(): Section
    {
        return Section::make(__('recipe::dashboard.sections.publishing'))
            ->columns(2)
            ->schema([
                Select::make('status')
                    ->label(__('recipe::dashboard.fields.status'))
                    ->options(ContentStatus::class)
                    ->default(ContentStatus::Draft)
                    ->required(),
                Toggle::make('is_featured')
                    ->label(__('recipe::dashboard.fields.is_featured'))
                    ->helperText(__('recipe::dashboard.fields.is_featured_help'))
                    ->rule(fn (Get $get): FeaturedNeedsVideo => new FeaturedNeedsVideo(VideoFieldset::hasVideo($get))),
                Toggle::make('is_free')
                    ->label(__('recipe::dashboard.fields.is_free'))
                    ->helperText(__('recipe::dashboard.fields.is_free_help')),
            ]);
    }
}
