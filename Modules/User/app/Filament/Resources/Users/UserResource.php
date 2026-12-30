<?php

declare(strict_types=1);

namespace Modules\User\Filament\Resources\Users;

use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\User\Filament\Resources\Users\Pages\ListUsers;
use Modules\User\Filament\Resources\Users\Tables\UsersTable;

/**
 * The app's users, to look up only: a user creates their own account in the app, and only they can confirm its phone
 * number.
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    public static function getModelLabel(): string
    {
        return __('user::dashboard.user.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('user::dashboard.user.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('dashboard.admin.navigation_group');
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
        ];
    }
}
