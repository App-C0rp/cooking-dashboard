<?php

declare(strict_types=1);

namespace Modules\User\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    /**
     * Keeps the `+` of a phone number on its left in the Arabic dashboard.
     */
    private const string LEFT_TO_RIGHT_MARK = "\u{200E}";

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label(__('user::dashboard.fields.id')),
                TextColumn::make('name')
                    ->label(__('user::dashboard.fields.name'))
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('phone')
                    ->label(__('user::dashboard.fields.phone'))
                    ->placeholder('—')
                    ->formatStateUsing(fn (string $state): string => self::LEFT_TO_RIGHT_MARK.$state)
                    ->copyable()
                    ->searchable(query: self::searchPhone(...)),
                TextColumn::make('type')
                    ->label(__('user::dashboard.fields.type'))
                    ->state(fn (User $record): string => $record->isGuest() ? __('user::dashboard.types.guest') : __('user::dashboard.types.registered'))
                    ->badge()
                    ->color(fn (User $record): string => $record->isGuest() ? 'gray' : 'success'),
                TextColumn::make('created_at')
                    ->label(__('user::dashboard.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                TernaryFilter::make('phone')
                    ->label(__('user::dashboard.fields.type'))
                    ->placeholder(__('user::dashboard.types.all'))
                    ->trueLabel(__('user::dashboard.types.registered'))
                    ->falseLabel(__('user::dashboard.types.guest'))
                    ->nullable(),
            ]);
    }

    /**
     * Numbers are stored as `+201012345678`, so the leading zeros of a number typed as `01012345678` are dropped.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    private static function searchPhone(Builder $query, string $search): Builder
    {
        $digits = ltrim((string) preg_replace('/\D/', '', $search), '0');

        if ($digits === '') {
            return $query;
        }

        return $query->where('phone', 'like', "%{$digits}%");
    }
}
