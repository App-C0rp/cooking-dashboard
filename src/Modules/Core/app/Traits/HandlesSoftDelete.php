<?php

namespace Modules\Core\Traits;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

trait HandlesSoftDelete
{
    use SoftDeletes;

    public function resolveRouteBinding($value, $field = null)
    {
        $field ??= $this->getRouteKeyName();

        $model = $this->withTrashed()
            ->where($field, $value)
            ->firstOrFail();

        if (! $model->trashed()) {
            return $model;
        }

        if ((app()->runningInConsole() && ! app()->environment('testing')) || (request()->method() !== Request::METHOD_GET && ! $this->routeAllowsTrashedAccess())) {
            throw new NotFoundHttpException('Not found ['.static::class.'].');
        }

        $user = auth()->user();

        if (! $user || ! $this->userCanAccessTrashed($user, $model)) {
            throw new AuthorizationException;
        }

        return $model;
    }

    protected function userCanAccessTrashed($user, $model)
    {
        return false;
    }

    protected function routeAllowsTrashedAccess(): bool
    {
        return Route::currentRouteNamed('*.restore')
            || Route::currentRouteNamed('*.generate-key');
    }
}
