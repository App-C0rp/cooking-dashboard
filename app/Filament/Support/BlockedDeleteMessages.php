<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Illuminate\Support\Number;

/**
 * The dashboard's message when a delete is refused. A module refuses to delete a record it still uses by
 * returning `false` from a `deleting` (or `forceDeleting`) listener on that record, so `delete()` returns `false`
 * and the action reports a failure. The foreign key stays as the last guard.
 */
class BlockedDeleteMessages
{
    public static function register(): void
    {
        foreach ([DeleteAction::class, ForceDeleteAction::class] as $action) {
            $action::configureUsing(fn (DeleteAction|ForceDeleteAction $action): DeleteAction|ForceDeleteAction => $action
                ->failureNotificationTitle(__('dashboard.delete_blocked.title'))
                ->failureNotificationBody(__('dashboard.delete_blocked.body')));
        }

        foreach ([DeleteBulkAction::class, ForceDeleteBulkAction::class] as $action) {
            $action::configureUsing(fn (DeleteBulkAction|ForceDeleteBulkAction $action): DeleteBulkAction|ForceDeleteBulkAction => $action
                ->missingBulkProcessingFailureNotificationMessage(fn (int $failureCount): string => trans_choice(
                    'dashboard.delete_blocked.bulk',
                    $failureCount,
                    ['count' => Number::format($failureCount)],
                )));
        }
    }
}
