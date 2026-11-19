<?php

namespace App\Traits;

use App\Models\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait HasAuditAttribution
{
    /**
     * Boot audit attribution trait to record user actions.
     */
    protected static function bootHasAuditAttribution(): void
    {
        static::updated(function (Model $model) {
            if (static::class !== Audit::class && Auth::check() && optional(Auth::user())->company_id) {
                Audit::create([
                    'company_id' => Auth::user()->company_id,
                    'user_id' => Auth::id(),
                    'event' => 'updated',
                    'auditable_type' => get_class($model),
                    'auditable_id' => $model->getKey(),
                    'old_values' => json_encode($model->getOriginal()),
                    'new_values' => json_encode($model->getChanges()),
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                ]);
            }
        });

        static::deleted(function (Model $model) {
            if (static::class !== Audit::class && Auth::check() && optional(Auth::user())->company_id) {
                Audit::create([
                    'company_id' => Auth::user()->company_id,
                    'user_id' => Auth::id(),
                    'event' => 'deleted',
                    'auditable_type' => get_class($model),
                    'auditable_id' => $model->getKey(),
                    'old_values' => json_encode($model->getOriginal()),
                    'new_values' => null,
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                ]);
            }
        });
    }
}
