<?php

declare(strict_types=1);

namespace App\Filament\Resources\Admins\Schemas;

use App\Models\Admin;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;

class AdminForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('dashboard.admin.fields.name'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label(__('dashboard.admin.fields.email'))
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('password')
                    ->label(__('dashboard.admin.fields.password'))
                    ->helperText(fn (?Admin $record): ?string => $record === null ? null : __('dashboard.admin.fields.password_help'))
                    ->password()
                    ->revealable()
                    ->rule(Password::default())
                    ->required(fn (?Admin $record): bool => $record === null)
                    ->dehydrated(fn (?string $state): bool => filled($state)),
                self::rolesInput(),
            ]);
    }

    /**
     * Only a super admin sees the roles, and nobody can change their own: the field is hidden or disabled, and
     * Filament saves neither, so a crafted request can't change them either.
     */
    private static function rolesInput(): Select
    {
        return Select::make('roles')
            ->label(__('dashboard.admin.fields.roles'))
            ->relationship('roles', 'name')
            ->multiple()
            ->searchable()
            ->visible(fn (): bool => Admin::signedIn()?->isSuperAdmin() === true)
            ->disabled(fn (?Admin $record): bool => $record?->isSignedIn() === true)
            ->helperText(fn (?Admin $record): ?string => $record?->isSignedIn() === true ? __('dashboard.admin.fields.roles_own_help') : null);
    }
}
