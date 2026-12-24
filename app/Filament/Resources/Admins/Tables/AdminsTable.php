<?php

declare(strict_types=1);

namespace App\Filament\Resources\Admins\Tables;

use App\Models\Admin;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AdminsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('roles'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('dashboard.admin.fields.name'))
                    ->searchable(),
                TextColumn::make('email')
                    ->label(__('dashboard.admin.fields.email'))
                    ->searchable(),
                TextColumn::make('roles.name')
                    ->label(__('dashboard.admin.fields.roles'))
                    ->badge(),
                TextColumn::make('created_at')
                    ->label(__('dashboard.admin.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->checkIfRecordIsSelectableUsing(fn (Admin $record): bool => ! $record->isSignedIn())
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords('delete'),
                ]),
            ]);
    }
}
