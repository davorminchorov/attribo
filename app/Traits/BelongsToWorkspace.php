<?php

namespace App\Traits;

use App\Models\Scopes\WorkspaceScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait BelongsToWorkspace
{
    public static function bootBelongsToWorkspace(): void
    {
        static::addGlobalScope(new WorkspaceScope);

        static::creating(function (Model $model) {
            if (Auth::hasUser() && Auth::user()->workspace_id && ! $model->workspace_id) {
                $model->workspace_id = Auth::user()->workspace_id;
            }
        });
    }
}
