<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait TenancyScope
{
    /**
     * Boot the tenancy scope trait for the model.
     */
    protected static function bootTenancyScope(): void
    {
        static::addGlobalScope('company_id', function (Builder $builder) {
            // Prevent infinite recursion on User model authentication queries
            if (static::class !== User::class && Auth::check() && optional(Auth::user())->company_id) {
                $builder->where($builder->getQuery()->from.'.company_id', Auth::user()->company_id);
            }
        });

        static::creating(function (Model $model) {
            if (Auth::check() && optional(Auth::user())->company_id && ! $model->company_id) {
                $model->company_id = Auth::user()->company_id;
            }
        });
    }
}
