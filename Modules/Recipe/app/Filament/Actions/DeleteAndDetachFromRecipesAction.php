<?php

declare(strict_types=1);

namespace Modules\Recipe\Filament\Actions;

use Filament\Actions\DeleteAction;
use Illuminate\Database\Eloquent\Model;

/**
 * Deletes a record that recipes are linked to through a pivot (a meal, a tag). The links go with it, so the
 * confirmation says how many recipes lose it, trashed ones included: a restored recipe comes back without it. The
 * record needs a `recipes()` relation.
 */
class DeleteAndDetachFromRecipesAction extends DeleteAction
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->modalDescription(fn (Model $record): string => __('recipe::dashboard.delete_detaches', [
            'count' => $record->recipes()->withTrashed()->count(),
        ]));
    }
}
