<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait ChecksBranchVisibility
{
    protected function canSeeRecord(User $user, Model $model): bool
    {
        if ($user->isCompanyWide()) {
            return true;
        }

        return method_exists($model, 'isVisibleTo')
            ? $model->isVisibleTo($user)
            : true;
    }
}
